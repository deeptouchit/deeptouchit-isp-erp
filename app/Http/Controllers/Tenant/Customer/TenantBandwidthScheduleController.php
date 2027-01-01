<?php

namespace App\Http\Controllers\Tenant\Customer;

use App\Http\Controllers\Controller;
use App\Models\TenantActivityLog;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerBandwidthSchedule;
use App\Models\TenantInternetPackage;
use App\Models\TenantReseller;
use App\Services\Network\BandwidthScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TenantBandwidthScheduleController extends Controller
{
    public function __construct(protected BandwidthScheduleService $scheduleService) {}

    private function activeResellerId(): ?int
    {
        $user = Auth::user();
        return ($user && method_exists($user, 'isResellerUser') && $user->isResellerUser() && $user->reseller_id)
            ? (int) $user->reseller_id
            : null;
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $tenant = $user?->tenant;
        abort_unless($tenant, 403);

        $resellerId = $this->activeResellerId();
        $search = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status', '');
        $modeFilter = (string) $request->query('mode', '');
        $packageFilter = $request->integer('package_id') ?: null;
        $partnerFilter = $resellerId ? (string) $resellerId : (string) $request->query('reseller_id', '');
        $perPage = (int) $request->query('per_page', 20);
        if (!in_array($perPage, [15, 20, 30, 50, 100], true)) {
            $perPage = 20;
        }

        $baseQuery = TenantCustomerBandwidthSchedule::where('tenant_id', $tenant->id)
            ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId));

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)->where('is_active', true)->count(),
            'inactive' => (clone $baseQuery)->where('is_active', false)->count(),
            'peak' => (clone $baseQuery)->where('is_active', true)->where('current_mode', 'peak')->count(),
            'off_peak' => (clone $baseQuery)->where('is_active', true)->where('current_mode', 'off_peak')->count(),
            'errors' => (clone $baseQuery)->whereNotNull('last_error')->where('last_error', '!=', '')->count(),
        ];

        $query = (clone $baseQuery)
            ->with([
                'customer:id,customer_id,username,name,phone,status,expiry_date,package_id,reseller_id',
                'customer.package:id,name,mikrotik_profile',
                'peakPackage:id,name,mikrotik_profile,ip_pool_id',
                'offPeakPackage:id,name,mikrotik_profile,ip_pool_id',
                'reseller:id,name,code',
            ])
            ->latest('id');

        if ($search !== '') {
            $query->whereHas('customer', function ($cq) use ($search) {
                $cq->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('customer_id', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        } elseif ($statusFilter === 'error') {
            $query->whereNotNull('last_error')->where('last_error', '!=', '');
        }

        if (in_array($modeFilter, ['peak', 'off_peak'], true)) {
            $query->where('current_mode', $modeFilter);
        }

        if ($packageFilter) {
            $query->where(function ($q) use ($packageFilter) {
                $q->where('peak_package_id', $packageFilter)
                    ->orWhere('off_peak_package_id', $packageFilter);
            });
        }

        if (!$resellerId && $partnerFilter !== '') {
            if ($partnerFilter === 'direct') {
                $query->whereNull('reseller_id');
            } elseif (is_numeric($partnerFilter)) {
                $query->where('reseller_id', (int) $partnerFilter);
            }
        }

        $schedules = $query->paginate($perPage)->withQueryString();

        $packages = TenantInternetPackage::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'mikrotik_profile', 'ip_pool_id']);

        $customers = TenantCustomer::where('tenant_id', $tenant->id)
            ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId))
            ->where('status', 'active')
            ->orderBy('username')
            ->get(['id', 'customer_id', 'username', 'name', 'reseller_id', 'package_id']);

        $resellers = $resellerId
            ? collect()
            : TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get(['id', 'name', 'code']);

        return view('tenant.customers.bandwidth_schedules', compact(
            'tenant',
            'schedules',
            'stats',
            'packages',
            'customers',
            'resellers',
            'perPage',
            'resellerId'
        ));
    }

    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();
        $tenant = $user?->tenant;
        abort_unless($tenant, 403);
        $resellerId = $this->activeResellerId();

        $validated = $request->validate([
            'customer_ids' => ['required', 'array', 'min:1', 'max:200'],
            'customer_ids.*' => ['integer', 'distinct'],
            'peak_package_id' => ['required', 'integer', 'exists:tenant_internet_packages,id'],
            'off_peak_package_id' => ['required', 'integer', 'exists:tenant_internet_packages,id'],
            'peak_start_time' => ['required', 'date_format:H:i'],
            'peak_end_time' => ['required', 'date_format:H:i'],
            'days_of_week' => ['nullable', 'array'],
            'days_of_week.*' => ['integer', 'between:1,7'],
            'notes' => ['nullable', 'string', 'max:255'],
            'apply_immediately' => ['nullable', 'boolean'],
        ]);

        // Verify packages belong to this tenant
        $peakPkg = TenantInternetPackage::where('tenant_id', $tenant->id)->findOrFail($validated['peak_package_id']);
        $offPeakPkg = TenantInternetPackage::where('tenant_id', $tenant->id)->findOrFail($validated['off_peak_package_id']);

        $customerQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->whereIn('id', $validated['customer_ids']);
        if ($resellerId) {
            $customerQuery->where('reseller_id', $resellerId);
        }
        $customers = $customerQuery->get();

        if ($customers->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => __('No eligible subscribers found.'),
                'errors' => ['customer_ids' => [__('Please select at least one valid subscriber.')]],
            ], 422);
        }

        $applyNow = (bool) ($validated['apply_immediately'] ?? true);
        $savedSchedules = [];

        DB::transaction(function () use ($customers, $tenant, $peakPkg, $offPeakPkg, $validated, $user, &$savedSchedules): void {
            foreach ($customers as $customer) {
                $savedSchedules[] = TenantCustomerBandwidthSchedule::updateOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'customer_id' => $customer->id,
                    ],
                    [
                        'reseller_id' => $customer->reseller_id,
                        'peak_package_id' => $peakPkg->id,
                        'off_peak_package_id' => $offPeakPkg->id,
                        'peak_start_time' => $validated['peak_start_time'],
                        'peak_end_time' => $validated['peak_end_time'],
                        'days_of_week' => !empty($validated['days_of_week']) ? array_values(array_unique(array_map('intval', $validated['days_of_week']))) : null,
                        'is_active' => true,
                        'notes' => $validated['notes'] ?? null,
                        'last_error' => null,
                        'created_by' => $user->id,
                    ]
                );
            }
        });

        $appliedCount = 0;
        if ($applyNow) {
            foreach ($savedSchedules as $schedule) {
                $res = $this->scheduleService->applySchedule($schedule, true);
                if (!empty($res['changed'])) {
                    $appliedCount++;
                }
            }
        }

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => \App\Models\User::class,
            'actor_id' => $user->id,
            'actor_name' => $user->name,
            'event_type' => 'bandwidth_schedule.saved',
            'description' => 'Saved peak/off-peak bandwidth schedule for ' . count($savedSchedules) . ' subscriber(s)',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'count' => count($savedSchedules),
                'peak_package_id' => $peakPkg->id,
                'off_peak_package_id' => $offPeakPkg->id,
                'applied_now' => $appliedCount,
            ],
        ]);

        return response()->json([
            'success' => true,
            'message' => trans_choice(
                'Bandwidth schedule saved for :count subscriber.|Bandwidth schedules saved for :count subscribers.',
                count($savedSchedules),
                ['count' => count($savedSchedules)]
            ),
        ]);
    }

    public function update(Request $request, int $schedule): JsonResponse
    {
        $user = Auth::user();
        $tenant = $user?->tenant;
        abort_unless($tenant, 403);
        $resellerId = $this->activeResellerId();

        $record = TenantCustomerBandwidthSchedule::where('tenant_id', $tenant->id)
            ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId))
            ->findOrFail($schedule);

        $validated = $request->validate([
            'peak_package_id' => ['required', 'integer', 'exists:tenant_internet_packages,id'],
            'off_peak_package_id' => ['required', 'integer', 'exists:tenant_internet_packages,id'],
            'peak_start_time' => ['required', 'date_format:H:i'],
            'peak_end_time' => ['required', 'date_format:H:i'],
            'days_of_week' => ['nullable', 'array'],
            'days_of_week.*' => ['integer', 'between:1,7'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        TenantInternetPackage::where('tenant_id', $tenant->id)->findOrFail($validated['peak_package_id']);
        TenantInternetPackage::where('tenant_id', $tenant->id)->findOrFail($validated['off_peak_package_id']);

        $record->update([
            'peak_package_id' => $validated['peak_package_id'],
            'off_peak_package_id' => $validated['off_peak_package_id'],
            'peak_start_time' => $validated['peak_start_time'],
            'peak_end_time' => $validated['peak_end_time'],
            'days_of_week' => !empty($validated['days_of_week']) ? array_values(array_unique(array_map('intval', $validated['days_of_week']))) : null,
            'notes' => $validated['notes'] ?? null,
            'last_error' => null,
        ]);

        if ($record->is_active) {
            $this->scheduleService->applySchedule($record->fresh(), true);
        }

        return response()->json([
            'success' => true,
            'message' => __('Bandwidth schedule updated successfully.'),
        ]);
    }

    public function toggle(Request $request, int $schedule): JsonResponse
    {
        $user = Auth::user();
        $tenant = $user?->tenant;
        abort_unless($tenant, 403);
        $resellerId = $this->activeResellerId();

        $record = TenantCustomerBandwidthSchedule::where('tenant_id', $tenant->id)
            ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId))
            ->findOrFail($schedule);

        $newState = !$record->is_active;
        $record->update(['is_active' => $newState, 'last_error' => null]);

        if ($newState) {
            $this->scheduleService->applySchedule($record->fresh(), true);
        } else {
            $this->scheduleService->clearScheduleOverride($record->fresh(), true);
        }

        return response()->json([
            'success' => true,
            'is_active' => $newState,
            'message' => $newState
                ? __('Bandwidth schedule enabled and applied.')
                : __('Bandwidth schedule disabled and subscriber restored to base package.'),
        ]);
    }

    public function applyNow(Request $request, int $schedule): JsonResponse
    {
        $user = Auth::user();
        $tenant = $user?->tenant;
        abort_unless($tenant, 403);
        $resellerId = $this->activeResellerId();

        $record = TenantCustomerBandwidthSchedule::where('tenant_id', $tenant->id)
            ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId))
            ->findOrFail($schedule);

        $result = $this->scheduleService->applySchedule($record, true);

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    public function destroy(Request $request, int $schedule): JsonResponse
    {
        $user = Auth::user();
        $tenant = $user?->tenant;
        abort_unless($tenant, 403);
        $resellerId = $this->activeResellerId();

        $record = TenantCustomerBandwidthSchedule::where('tenant_id', $tenant->id)
            ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId))
            ->findOrFail($schedule);

        $customerId = $record->customer_id;
        $this->scheduleService->clearScheduleOverride($record, true);
        $record->delete();

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => \App\Models\User::class,
            'actor_id' => $user->id,
            'actor_name' => $user->name,
            'event_type' => 'bandwidth_schedule.deleted',
            'description' => "Deleted bandwidth schedule #{$schedule} (customer #{$customerId})",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => __('Bandwidth schedule deleted and subscriber restored to base package.'),
        ]);
    }
}
