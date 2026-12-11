<?php

namespace App\Http\Controllers\Tenant\Reseller;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\TenantActivityLog;
use App\Models\TenantBandwidthPlan;
use App\Models\TenantReseller;
use App\Models\TenantResellerBandwidth;
use App\Models\TenantResellerInvoice;
use App\Models\TenantRouter;
use App\Models\TicketMessage;
use App\Models\User;
use App\Notifications\TicketActivityNotification;
use App\Services\Network\MikrotikApiService;
use App\Services\Network\ResellerSessionTraffic;
use App\Services\Audit\FinancialAuditService;
use App\Services\NotificationScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResellerBandwidthController extends Controller
{
    private function isResellerPortal(): bool
    {
        return Auth::user()?->reseller_id !== null || request()->routeIs('reseller.*');
    }

    private function getResellerData(): array
    {
        $user = Auth::user();
        $reseller = $user->reseller;
        abort_unless($reseller && (int) $reseller->tenant_id === (int) $user->tenant_id, 403);

        return [$user, $reseller, $reseller->tenant];
    }

    /**
     * Display Wholesale Bandwidth Allocation & Real-Time Capacity Management.
     */
    public function index(Request $request): View
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalIndex();
        }

        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(404, __('Tenant record not found.'));
        }

        $search = $request->input('search');
        $selectedRouterId = $request->input('router_id');
        $selectedPlanId = $request->input('bandwidth_plan_id');
        $selectedType = $request->input('allocation_type');
        $selectedStatus = $request->input('status');
        $activeTab = $request->input('tab', 'allocations');

        // 1. Fetch Core Routers & All Resellers for dropdowns
        $routers = TenantRouter::where('tenant_id', $tenant->id)->orderBy('name')->get();
        $allResellers = TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get();

        // 2. Query Resellers with Bandwidth Allocation
        $query = TenantReseller::where('tenant_id', $tenant->id)
            ->whereHas('bandwidthAllocation')
            ->with([
                'bandwidthAllocation.router', 
                'bandwidthAllocation.bandwidthPlan',
                'latestBandwidthInvoice'
            ]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('prefix', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhereHas('bandwidthAllocation', function ($bq) use ($search) {
                      $bq->where('interface_name', 'like', "%{$search}%")
                         ->orWhere('mikrotik_queue_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($selectedRouterId) {
            $query->whereHas('bandwidthAllocation', function ($bq) use ($selectedRouterId) {
                $bq->where('router_id', $selectedRouterId);
            });
        }

        if ($selectedPlanId) {
            $query->whereHas('bandwidthAllocation', function ($bq) use ($selectedPlanId) {
                $bq->where('bandwidth_plan_id', $selectedPlanId);
            });
        }

        if ($selectedType) {
            $query->whereHas('bandwidthAllocation', function ($bq) use ($selectedType) {
                $bq->where('allocation_type', $selectedType);
            });
        }

        if ($selectedStatus) {
            $query->whereHas('bandwidthAllocation', function ($bq) use ($selectedStatus) {
                $bq->where('status', $selectedStatus);
            });
        }

        $activeMoreCount = ($request->filled('bandwidth_plan_id') ? 1 : 0) + ($request->filled('allocation_type') ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        $perPage = (int) $request->input('per_page', 20);
        if ($perPage <= 0 || $perPage > 500) {
            $perPage = 20;
        }

        $resellers = $query->orderBy('name')->paginate($perPage)->withQueryString();

        // 3. Compute 6-Card Metric KPIs
        $allocations = TenantResellerBandwidth::where('tenant_id', $tenant->id)->get();

        $totalAllocatedMbps = (float) $allocations->sum('total_bandwidth_mbps');
        $totalGlobalMbps = (float) $allocations->sum('global_bandwidth_mbps');
        $totalBdixCdnMbps = (float) (
            $allocations->sum('bdix_bandwidth_mbps') + 
            $allocations->sum('cdn_bandwidth_mbps') +
            $allocations->sum('ggc_bandwidth_mbps') +
            $allocations->sum('fna_bandwidth_mbps') +
            $allocations->sum('other_bandwidth_mbps')
        );
        $totalBandwidthMRR = (float) $allocations->sum('monthly_bill_amount');

        $totalCurrentUsage = (float) $allocations->sum('current_usage_mbps');
        $avgUtilization = $totalAllocatedMbps > 0 ? round(($totalCurrentUsage / $totalAllocatedMbps) * 100, 1) : 0.0;

        $congestedCount = $allocations->filter(function ($item) {
            return $item->utilization_percent >= 85.0;
        })->count();

        // 4. Group by Routers for Distribution
        $routerDistributions = $routers->map(function ($router) use ($allocations) {
            $routerAllocations = $allocations->where('router_id', $router->id);
            $allocated = (float) $routerAllocations->sum('total_bandwidth_mbps');
            $usage = (float) $routerAllocations->sum('current_usage_mbps');
            $mrr = (float) $routerAllocations->sum('monthly_bill_amount');
            $count = $routerAllocations->count();
            return [
                'router' => $router,
                'count' => $count,
                'total_allocated' => $allocated,
                'current_usage' => $usage,
                'utilization' => $allocated > 0 ? round(($usage / $allocated) * 100, 1) : 0,
                'mrr' => $mrr,
            ];
        });

        $bandwidthPlans = TenantBandwidthPlan::where('tenant_id', $tenant->id)->where('is_active', true)->orderBy('name')->get();
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.resellers.bandwidth.bandwidth', compact(
            'tenant',
            'resellers',
            'allResellers',
            'routers',
            'allocations',
            'bandwidthPlans',
            'currencySymbol',
            'totalAllocatedMbps',
            'totalGlobalMbps',
            'totalBdixCdnMbps',
            'totalBandwidthMRR',
            'avgUtilization',
            'congestedCount',
            'search',
            'selectedRouterId',
            'selectedPlanId',
            'selectedType',
            'selectedStatus',
            'activeMoreCount',
            'isMoreOpen',
            'perPage'
        ));
    }

    /**
     * Display Core Router / Gateway Capacity & Distribution Dashboard.
     */
    public function capacity(Request $request): View
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(404, __('Tenant record not found.'));
        }

        $search = $request->input('search');
        $status = $request->input('status');
        $load = $request->input('load');
        $perPage = (int) $request->input('per_page', 20);
        if ($perPage <= 0 || $perPage > 500) {
            $perPage = 20;
        }

        $activeMoreCount = !empty($load) ? 1 : 0;
        $isMoreOpen = $activeMoreCount > 0;

        $routerQuery = TenantRouter::where('tenant_id', $tenant->id);

        if ($search) {
            $routerQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhere('model', 'like', "%{$search}%");
            });
        }

        if ($status) {
            $routerQuery->where('status', $status);
        }

        $routers = $routerQuery->orderBy('name')->paginate($perPage)->withQueryString();

        $allAllocations = TenantResellerBandwidth::where('tenant_id', $tenant->id)
            ->with(['reseller', 'router'])
            ->get();

        $totalAllocatedMbps = (float) $allAllocations->sum('total_bandwidth_mbps');
        $totalCurrentUsage = (float) $allAllocations->sum('current_usage_mbps');
        $totalWholesaleMRR = (float) $allAllocations->sum('monthly_bill_amount');
        $totalRoutersCount = TenantRouter::where('tenant_id', $tenant->id)->count();
        $onlineRoutersCount = TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->count();
        $avgUtilization = $totalAllocatedMbps > 0 ? round(($totalCurrentUsage / $totalAllocatedMbps) * 100, 1) : 0.0;

        // Router metrics map
        $routerMetrics = [];
        foreach ($routers as $rtr) {
            $rtrAllocations = $allAllocations->where('router_id', $rtr->id);
            $allocated = (float) $rtrAllocations->sum('total_bandwidth_mbps');
            $usage = (float) $rtrAllocations->sum('current_usage_mbps');
            $mrr = (float) $rtrAllocations->sum('monthly_bill_amount');
            $count = $rtrAllocations->count();
            $util = $allocated > 0 ? round(($usage / $allocated) * 100, 1) : 0;
            $routerMetrics[$rtr->id] = [
                'reseller_count' => $count,
                'total_allocated' => $allocated,
                'current_usage' => $usage,
                'utilization' => $util,
                'mrr' => $mrr,
                'resellers' => $rtrAllocations,
            ];
        }

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.resellers.bandwidth.capacity', compact(
            'tenant',
            'routers',
            'routerMetrics',
            'currencySymbol',
            'totalAllocatedMbps',
            'totalCurrentUsage',
            'totalWholesaleMRR',
            'totalRoutersCount',
            'onlineRoutersCount',
            'avgUtilization',
            'search',
            'status',
            'load',
            'activeMoreCount',
            'isMoreOpen',
            'perPage'
        ));
    }

    /**
     * Save or Update Reseller Bandwidth Allocation Profile.
     */
    public function saveAllocation(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $validated = $request->validate([
            'reseller_id' => ['required', Rule::exists('tenant_resellers', 'id')->where('tenant_id', $tenant->id)],
            'router_id' => ['nullable', Rule::exists('tenant_routers', 'id')->where('tenant_id', $tenant->id)],
            'bandwidth_plan_id' => ['required', Rule::exists('tenant_bandwidth_plans', 'id')->where('tenant_id', $tenant->id)],
            'interface_name' => 'nullable|string|max:100',
            'vlan_id' => 'nullable|string|max:150',
            'global_bandwidth_mbps' => 'required|numeric|min:0',
            'cdn_bandwidth_mbps' => 'nullable|numeric|min:0',
            'bdix_bandwidth_mbps' => 'nullable|numeric|min:0',
            'ggc_bandwidth_mbps' => 'nullable|numeric|min:0',
            'fna_bandwidth_mbps' => 'nullable|numeric|min:0',
            'other_bandwidth_mbps' => 'nullable|numeric|min:0',
            'mikrotik_queue_name' => 'nullable|string|max:100',
            'mikrotik_queue_target' => ['nullable', 'string', 'max:50', function ($attribute, $value, $fail) {
                [$ip, $prefix] = array_pad(explode('/', (string) $value, 2), 2, null);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false ||
                    ($prefix !== null && (! ctype_digit($prefix) || (int) $prefix > 32))) {
                    $fail(__('Enter a valid IPv4 address or subnet for the queue target.'));
                }
            }],
            'status' => 'nullable|in:ACTIVE,THROTTLED,SUSPENDED',
            'notes' => 'nullable|string|max:255',
        ], [], [
            'reseller_id' => __('Reseller Partner'),
            'router_id' => __('Core Gateway Router'),
            'bandwidth_plan_id' => __('Bandwidth Rate Plan'),
            'vlan_id' => __('VLAN IDs / Tags'),
            'global_bandwidth_mbps' => __('Global Internet'),
            'cdn_bandwidth_mbps' => __('CDN Cache'),
            'bdix_bandwidth_mbps' => __('BDIX Peering'),
            'ggc_bandwidth_mbps' => __('GGC Google'),
            'fna_bandwidth_mbps' => __('FNA Facebook'),
            'other_bandwidth_mbps' => __('Other Cache'),
            'mikrotik_queue_name' => __('MikroTik Simple Queue Name'),
            'status' => __('Line Status'),
            'notes' => __('Notes'),
        ]);

        $reseller = TenantReseller::where('tenant_id', $tenant->id)->findOrFail($validated['reseller_id']);
        $plan = TenantBandwidthPlan::where('tenant_id', $tenant->id)->findOrFail($validated['bandwidth_plan_id']);
        $existing = TenantResellerBandwidth::where('tenant_id', $tenant->id)
            ->where('reseller_id', $reseller->id)->first();
        abort_unless(Auth::user()->hasPermission($existing ? 'resellers.bandwidth_edit' : 'resellers.bandwidth_create'), 403);
        if (!$plan->is_active && (!$existing || $existing->bandwidth_plan_id !== $plan->id)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['bandwidth_plan_id' => __('Select an active rate plan.')]);
        }
        
        $global = (float) $validated['global_bandwidth_mbps'];
        $cdn = (float) ($validated['cdn_bandwidth_mbps'] ?? 0);
        $bdix = (float) ($validated['bdix_bandwidth_mbps'] ?? 0);
        $ggc = (float) ($validated['ggc_bandwidth_mbps'] ?? 0);
        $fna = (float) ($validated['fna_bandwidth_mbps'] ?? 0);
        $other = (float) ($validated['other_bandwidth_mbps'] ?? 0);
        $total = $global + $cdn + $bdix + $ggc + $fna + $other;
        if ($total < (float) $plan->min_bandwidth_mbps ||
            ($plan->max_bandwidth_mbps !== null && $total > (float) $plan->max_bandwidth_mbps)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['bandwidth_plan_id' => __('Bandwidth must be within the selected plan range.')]);
        }

        $globalRate = (float) $plan->global_rate_per_mbps;
        $cdnRate = (float) $plan->cdn_rate_per_mbps;
        $bdixRate = (float) $plan->bdix_rate_per_mbps;
        $ggcRate = (float) $plan->ggc_rate_per_mbps;
        $fnaRate = (float) $plan->fna_rate_per_mbps;
        $othersRate = (float) $plan->others_rate_per_mbps;

        $monthlyBill = $plan->calculateMonthlyBill($global, $cdn, $bdix, $ggc, $fna, $other);

        // Auto generate queue name if empty
        $queueName = ($validated['mikrotik_queue_name'] ?? null) ?: ("subisp_" . ($reseller->prefix ?: strtolower($reseller->code)) . "_limit");

        // Keep or simulate initial usage
        $currentUsage = $existing?->current_usage_mbps ?? 0;
        $peakUsage = $existing?->peak_usage_mbps ?? 0;

        $bandwidth = TenantResellerBandwidth::updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'reseller_id' => $reseller->id,
            ],
            [
                'router_id' => $validated['router_id'] ?? null,
                'bandwidth_plan_id' => $plan->id,
                'interface_name' => $validated['interface_name'] ?? null,
                'vlan_id' => $validated['vlan_id'] ?? null,
                'global_bandwidth_mbps' => $global,
                'cdn_bandwidth_mbps' => $cdn,
                'bdix_bandwidth_mbps' => $bdix,
                'ggc_bandwidth_mbps' => $ggc,
                'fna_bandwidth_mbps' => $fna,
                'other_bandwidth_mbps' => $other,
                'total_bandwidth_mbps' => $total,
                'allocation_type' => 'DEDICATED_CIR',
                'rate_per_mbps' => 0,
                'global_rate_per_mbps' => $globalRate,
                'cdn_rate_per_mbps' => $cdnRate,
                'bdix_rate_per_mbps' => $bdixRate,
                'ggc_rate_per_mbps' => $ggcRate,
                'fna_rate_per_mbps' => $fnaRate,
                'others_rate_per_mbps' => $othersRate,
                'monthly_bill_amount' => round($monthlyBill, 2),
                'mikrotik_queue_name' => $queueName,
                'mikrotik_queue_target' => $validated['mikrotik_queue_target'] ?? null,
                'current_usage_mbps' => $currentUsage,
                'peak_usage_mbps' => $peakUsage,
                'status' => $validated['status'] ?? ($existing ? $existing->status : 'ACTIVE'),
                'notes' => $validated['notes'] ?? null,
                'last_sync_at' => $existing?->last_sync_at,
            ]
        );

        $msg = __("Bandwidth allocation of :bandwidth for ':reseller' configured successfully!", [
            'bandwidth' => $bandwidth->formatted_total_bandwidth,
            'reseller' => $reseller->name,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'bandwidth' => $bandwidth,
            ]);
        }

        return redirect()->route('tenant.resellers.bandwidth')->with('success', $msg);
    }

    /**
     * Toggle status (Active / Throttled / Suspended).
     */
    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $bandwidth = TenantResellerBandwidth::where('tenant_id', $tenant->id)->findOrFail($id);
        $newStatus = $request->input('status');

        if (!in_array($newStatus, ['ACTIVE', 'THROTTLED', 'SUSPENDED'])) {
            return response()->json(['success' => false, 'message' => __('Invalid status option.')], 422);
        }

        $bandwidth->update(['status' => $newStatus]);

        $partnerName = $bandwidth->reseller?->name ?? __('Reseller');
        $message = match ($newStatus) {
            'ACTIVE' => __("Bandwidth line for ':reseller' is now Active!", ['reseller' => $partnerName]),
            'THROTTLED' => __("Bandwidth line for ':reseller' is now Throttled!", ['reseller' => $partnerName]),
            default => __("Bandwidth line for ':reseller' is now Suspended!", ['reseller' => $partnerName]),
        };

        return response()->json([
            'success' => true,
            'message' => $message,
            'status' => $newStatus,
            'badge' => $bandwidth->status_badge,
        ]);
    }

    /**
     * Sync with Core MikroTik Simple Queue.
     */
    public function syncMikrotik(Request $request, int $id, MikrotikApiService $api): JsonResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $bandwidth = TenantResellerBandwidth::where('tenant_id', $tenant->id)
            ->with(['reseller', 'router'])
            ->findOrFail($id);

        if (!$bandwidth->router?->is_active || !$bandwidth->mikrotik_queue_target || !$bandwidth->mikrotik_queue_name ||
            $bandwidth->status === 'THROTTLED' || (float) $bandwidth->total_bandwidth_mbps <= 0) {
            return response()->json(['success' => false, 'message' => __('An active router, valid queue target and bandwidth are required for sync.')], 422);
        }
        if (TenantResellerBandwidth::where('router_id', $bandwidth->router_id)
            ->where('mikrotik_queue_name', $bandwidth->mikrotik_queue_name)->where('id', '!=', $bandwidth->id)->exists()) {
            return response()->json(['success' => false, 'message' => __('This queue name is assigned to another allocation.')], 422);
        }

        $limit = rtrim(rtrim(number_format((float) $bandwidth->total_bandwidth_mbps, 2, '.', ''), '0'), '.') . 'M';
        try {
            $result = $api->pushSimpleQueue(
                $bandwidth->router, $bandwidth->mikrotik_queue_name, $bandwidth->mikrotik_queue_target,
                $limit, $limit, disabled: $bandwidth->status === 'SUSPENDED',
                comment: "Reseller bandwidth allocation #{$bandwidth->id}"
            );
        } catch (\Throwable $exception) {
            report($exception);
            return response()->json(['success' => false, 'message' => __('Router sync failed.')], 503);
        }
        if (!($result['success'] ?? false)) {
            return response()->json(['success' => false, 'message' => $result['message'] ?? __('Router sync failed.')], 503);
        }
        $bandwidth->update(['last_sync_at' => now()]);

        return response()->json(['success' => true, 'message' => __('MikroTik queue synchronized.'), 'last_sync' => $bandwidth->last_sync_at->format('d M, h:i A')]);
    }

    /**
     * Get Real-time traffic points for MRTG Graph Preview.
     */
    public function trafficStats(int $id, MikrotikApiService $api): JsonResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $bandwidth = TenantResellerBandwidth::where('tenant_id', $tenant->id)
            ->with(['reseller', 'router'])
            ->findOrFail($id);

        if (!$bandwidth->router?->is_active || !$bandwidth->mikrotik_queue_name || $bandwidth->status === 'SUSPENDED') {
            return response()->json(['success' => false, 'message' => __('A live router queue is required for traffic measurement.')], 422);
        }

        $key = $this->telemetryKey($bandwidth) . ':admin';
        try {
            $bytes = $api->getSimpleQueueBytes($bandwidth->router, $bandwidth->mikrotik_queue_name);
        } catch (\Throwable $exception) {
            report($exception);
            $bytes = null;
        }
        if ($bytes === null) {
            return response()->json(['success' => false, 'message' => __('Router traffic counters are unavailable.')], 503);
        }

        $previous = Cache::get($key, []);
        $now = microtime(true);
        $points = $previous['points'] ?? [];
        $seconds = $now - ($previous['time'] ?? 0);
        if ($previous && $seconds >= 1 && $seconds <= 300
            && $bytes['download'] >= $previous['download'] && $bytes['upload'] >= $previous['upload']) {
            $points[] = [
                'time' => now()->format('H:i'),
                'download' => round(($bytes['download'] - $previous['download']) * 8 / $seconds / 1000000, 2),
                'upload' => round(($bytes['upload'] - $previous['upload']) * 8 / $seconds / 1000000, 2),
            ];
            $points = array_slice($points, -12);
        }
        Cache::put($key, ['time' => $now, 'download' => $bytes['download'], 'upload' => $bytes['upload'], 'points' => $points], 600);

        return response()->json([
            'success' => true,
            'state' => count($points) ? 'live' : 'sampling',
            'partner_name' => $bandwidth->reseller?->name,
            'total_bandwidth' => $bandwidth->formatted_total_bandwidth,
            'current_usage' => count($points) ? end($points)['download'] . ' ' . __('Mbps') : __('Sampling'),
            'peak_usage' => count($points) ? max(array_column($points, 'download')) . ' ' . __('Mbps') : __('Sampling'),
            'utilization' => count($points) && (float) $bandwidth->total_bandwidth_mbps > 0
                ? round(end($points)['download'] / (float) $bandwidth->total_bandwidth_mbps * 100, 1) . '%' : __('N/A'),
            'points' => $points,
        ])->header('Cache-Control', 'private, no-store');
    }

    /**
     * Delete Reseller Bandwidth Allocation Profile.
     */
    public function deleteAllocation(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $bandwidth = TenantResellerBandwidth::where('tenant_id', $tenant->id)
            ->with('reseller')
            ->findOrFail($id);

        $partnerName = $bandwidth->reseller?->name ?? __('Reseller');
        $bandwidth->delete();

        $msg = __("Bandwidth allocation for ':reseller' deleted successfully.", ['reseller' => $partnerName]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        }

        return redirect()->route('tenant.resellers.bandwidth')->with('success', $msg);
    }

    /**
     * 1-Click Monthly Wholesale Bandwidth Bill Generation.
     */
    public function generateMonthlyBills(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $billingMonthInput = $request->input('billing_month', now()->format('Y-m'));
        $billingMonthDate = Carbon::parse($billingMonthInput . '-01')->startOfMonth();
        $billingMonthStr = $billingMonthDate->toDateString();

        $allocations = TenantResellerBandwidth::where('tenant_id', $tenant->id)
            ->where('status', '!=', 'SUSPENDED')
            ->where('monthly_bill_amount', '>', 0)
            ->with(['reseller', 'bandwidthPlan', 'router'])
            ->get();

        $generatedCount = 0;
        $skippedCount = 0;
        $totalBilled = 0;

        foreach ($allocations as $bw) {
            if (!$bw->reseller) {
                continue;
            }

            // Check if invoice already exists for this billing month
            $exists = TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->where('reseller_id', $bw->reseller_id)
                ->where('type', 'BANDWIDTH_WHOLESALE')
                ->whereDate('billing_month', $billingMonthStr)
                ->exists();

            if ($exists) {
                $skippedCount++;
                continue;
            }

            $subtotal = (float) $bw->monthly_bill_amount;

            $itemDetails = [
                'type' => 'BANDWIDTH_WHOLESALE',
                'plan_name' => $bw->bandwidthPlan?->name ?? __('Custom Rate'),
                'router_name' => $bw->router?->name ?? __('Standalone'),
                'vlan_id' => $bw->vlan_id,
                'total_bandwidth_mbps' => (float) $bw->total_bandwidth_mbps,
                'global' => [
                    'mbps' => (float) $bw->global_bandwidth_mbps,
                    'rate' => (float) $bw->global_rate_per_mbps,
                    'amount' => round((float)$bw->global_bandwidth_mbps * (float)$bw->global_rate_per_mbps, 2),
                ],
                'bdix' => [
                    'mbps' => (float) $bw->bdix_bandwidth_mbps,
                    'rate' => (float) $bw->bdix_rate_per_mbps,
                    'amount' => round((float)$bw->bdix_bandwidth_mbps * (float)$bw->bdix_rate_per_mbps, 2),
                ],
                'cdn' => [
                    'mbps' => (float) $bw->cdn_bandwidth_mbps,
                    'rate' => (float) $bw->cdn_rate_per_mbps,
                    'amount' => round((float)$bw->cdn_bandwidth_mbps * (float)$bw->cdn_rate_per_mbps, 2),
                ],
                'ggc' => [
                    'mbps' => (float) $bw->ggc_bandwidth_mbps,
                    'rate' => (float) $bw->ggc_rate_per_mbps,
                    'amount' => round((float)$bw->ggc_bandwidth_mbps * (float)$bw->ggc_rate_per_mbps, 2),
                ],
                'fna' => [
                    'mbps' => (float) $bw->fna_bandwidth_mbps,
                    'rate' => (float) $bw->fna_rate_per_mbps,
                    'amount' => round((float)$bw->fna_bandwidth_mbps * (float)$bw->fna_rate_per_mbps, 2),
                ],
                'other' => [
                    'mbps' => (float) $bw->other_bandwidth_mbps,
                    'rate' => (float) $bw->others_rate_per_mbps,
                    'amount' => round((float)$bw->other_bandwidth_mbps * (float)$bw->others_rate_per_mbps, 2),
                ],
            ];

            TenantResellerInvoice::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $bw->reseller_id,
                'invoice_no' => TenantResellerInvoice::generateInvoiceNo($tenant->id),
                'billing_month' => $billingMonthStr,
                'type' => 'BANDWIDTH_WHOLESALE',
                'subtotal' => $subtotal,
                'amount' => $subtotal,
                'discount' => 0.00,
                'vat_tax' => 0.00,
                'paid_amount' => 0.00,
                'due_amount' => $subtotal,
                'payment_status' => 'UNPAID',
                'period_start' => (clone $billingMonthDate)->startOfMonth()->toDateString(),
                'period_end' => (clone $billingMonthDate)->endOfMonth()->toDateString(),
                'due_date' => (clone $billingMonthDate)->startOfMonth()->addDays(10)->toDateString(),
                'item_details' => $itemDetails,
                'notes' => __('Wholesale Bandwidth Allocation Bill for :month', ['month' => $billingMonthDate->format('F Y')]),
                'created_by' => Auth::id(),
            ]);

            $generatedCount++;
            $totalBilled += $subtotal;
        }

        $formattedMonth = $billingMonthDate->format('M Y');
        $msg = $skippedCount > 0
            ? __('Generated :count wholesale bandwidth invoices for :month (:skipped already existed / skipped).', [
                'count' => $generatedCount,
                'month' => $formattedMonth,
                'skipped' => $skippedCount,
            ])
            : __('Generated :count wholesale bandwidth invoices for :month.', [
                'count' => $generatedCount,
                'month' => $formattedMonth,
            ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'generated' => $generatedCount,
                'skipped' => $skippedCount,
                'total_billed' => $totalBilled,
            ]);
        }

        return redirect()->route('tenant.resellers.bandwidth')->with('success', $msg);
    }

    /**
     * Show Invoice details (JSON for modal / details view).
     */
    public function showInvoice(Request $request, int $id): JsonResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->where('type', 'BANDWIDTH_WHOLESALE')
            ->with(['reseller.bandwidthAllocation.bandwidthPlan', 'reseller.bandwidthAllocation.router', 'creator'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'invoice' => $invoice,
        ]);
    }

    /**
     * Record wholesale invoice payment collection.
     */
    public function collectPayment(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $validated = $request->validate([
            'paid_amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|in:CASH,BANK_TRANSFER,BKASH,NAGAD,ROCKET,CHEQUE,OTHER',
            'discount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ], [], [
            'paid_amount' => __('Received Amount'),
            'payment_method' => __('Payment Method'),
            'discount' => __('Discount / Waiver'),
            'notes' => __('Transaction Ref / Notes'),
        ]);

        $addPaid = (float) $validated['paid_amount'];
        $addDiscount = (float) ($validated['discount'] ?? 0);
        $invoice = DB::transaction(function () use ($tenant, $id, $validated, $addPaid, $addDiscount, $request) {
            $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->where('type', 'BANDWIDTH_WHOLESALE')->lockForUpdate()->findOrFail($id);
            abort_if($invoice->payment_status === 'CANCELLED', 422, __('Cancelled invoices cannot receive payments.'));
            $due = round((float) $invoice->amount - (float) $invoice->discount - (float) $invoice->paid_amount, 2);
            abort_if($due <= 0 || round($addPaid + $addDiscount, 2) > $due, 422, __('Payment and discount exceed the outstanding balance.'));

            $newDue = round($due - $addPaid - $addDiscount, 2);
            $invoice->update([
                'discount' => round((float) $invoice->discount + $addDiscount, 2),
                'paid_amount' => round((float) $invoice->paid_amount + $addPaid, 2),
                'due_amount' => $newDue,
                'payment_status' => $newDue <= 0 ? 'PAID' : 'PARTIAL',
                'payment_method' => $validated['payment_method'],
                'paid_at' => now(),
                'notes' => $validated['notes'] ?? $invoice->notes,
            ]);
            app(FinancialAuditService::class)->record($tenant, 'BANDWIDTH_INVOICE_PAYMENT_COLLECTED', __('Bandwidth invoice payment collected.'), [
                'invoice_id' => $invoice->id, 'reseller_id' => $invoice->reseller_id,
                'paid_amount' => $addPaid, 'discount' => $addDiscount, 'due_after' => $newDue,
            ], $request);

            return $invoice;
        });

        $currency = $tenant->currency_symbol ?? '৳';
        $msg = __('Payment of :amount received for Invoice #:invoice!', [
            'amount' => $currency . ' ' . number_format($addPaid, 2),
            'invoice' => $invoice->invoice_no,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'invoice' => $invoice,
            ]);
        }

        return redirect()->route('tenant.resellers.bandwidth')->with('success', $msg);
    }

    /**
     * Print wholesale money receipt / invoice statement.
     */
    public function printReceipt(Request $request, int $id): View
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->where('type', 'BANDWIDTH_WHOLESALE')
            ->with(['reseller.bandwidthAllocation.bandwidthPlan', 'reseller.bandwidthAllocation.router', 'tenant', 'creator'])
            ->findOrFail($id);

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.resellers.bandwidth.bandwidth_receipt', compact('tenant', 'invoice', 'currencySymbol'));
    }

    private function allocation(TenantReseller $reseller): ?TenantResellerBandwidth
    {
        return TenantResellerBandwidth::where('tenant_id', $reseller->tenant_id)
            ->where('reseller_id', $reseller->id)
            ->with(['router' => fn ($query) => $query->where('tenant_id', $reseller->tenant_id)])
            ->where(function ($query) {
                $query->whereNull('notes')->orWhere('notes', '!=', 'Baseline dedicated wholesale pipeline')
                    ->orWhere('interface_name', '!=', 'ether1-wan')->orWhere('vlan_id', '!=', '100')
                    ->orWhere('total_bandwidth_mbps', '!=', 500);
            })
            ->orderByDesc('id')
            ->first();
    }

    private function isWholesale(TenantReseller $reseller, ?TenantResellerBandwidth $allocation): bool
    {
        return match ($reseller->billing_type) {
            'BANDWIDTH_WHOLESALE' => true,
            'PREPAID_WALLET', 'POSTPAID_MONTHLY' => false,
            default => $allocation !== null,
        };
    }

    private function sessionTelemetryKey(TenantReseller $reseller): string
    {
        return "reseller-session-telemetry:{$reseller->tenant_id}:{$reseller->id}";
    }

    private function resellerPortalIndex(): View
    {
        [, $reseller, $tenant] = $this->getResellerData();
        $bandwidth = $this->allocation($reseller);
        $wholesale = $this->isWholesale($reseller, $bandwidth);
        $bandwidth = $wholesale ? $bandwidth : null;
        $pipelines = $this->pipelines($bandwidth);

        return view('tenant.resellers.bandwidth.reseller_bandwidth', compact('reseller', 'tenant', 'bandwidth', 'pipelines', 'wholesale'));
    }

    public function trafficTelemetry(MikrotikApiService $api, ResellerSessionTraffic $sessionTraffic): JsonResponse
    {
        [, $reseller] = $this->getResellerData();
        $allocation = $this->allocation($reseller);
        if (!$this->isWholesale($reseller, $allocation)) {
            $sample = $sessionTraffic->measure($reseller);
            Cache::put($this->sessionTelemetryKey($reseller), $sample, 120);

            return $this->telemetryResponse($sample['state'], $sample['point'], sessions: $sample['sessions']);
        }

        $state = 'unconfigured';
        $point = null;

        if ($allocation?->router?->is_active && filled($allocation->mikrotik_queue_name) && $allocation->status !== 'SUSPENDED'
            && !TenantResellerBandwidth::where('router_id', $allocation->router_id)
                ->where('mikrotik_queue_name', $allocation->mikrotik_queue_name)
                ->where('id', '!=', $allocation->id)->exists()) {
            $key = $this->telemetryKey($allocation);
            $cache = Cache::get($key, []);
            if (($cache['checked_at'] ?? 0) > microtime(true) - 5) {
                $state = $cache['state'];
                $point = $cache['point'] ?? null;
            } else {
                $sample = Cache::lock("$key:lock", 25)->get(function () use ($key, $api, $allocation) {
                    $record = Cache::get($key, []);
                    if (($record['checked_at'] ?? 0) > microtime(true) - 5) {
                        return $record;
                    }

                    try {
                        $bytes = $api->getSimpleQueueBytes($allocation->router, $allocation->mikrotik_queue_name);
                    } catch (\Throwable $exception) {
                        report($exception);
                        $bytes = null;
                    }

                    $now = microtime(true);
                    $previous = $record['counter'] ?? null;
                    $entry = ['checked_at' => $now, 'state' => $bytes === null ? 'unavailable' : 'sampling', 'latest' => $record['latest'] ?? null];
                    if ($bytes !== null) {
                        $entry['counter'] = $bytes + ['time' => $now];
                        $seconds = $now - ($previous['time'] ?? 0);
                        if ($previous && $seconds >= 1 && $seconds <= 60
                            && $bytes['download'] >= $previous['download'] && $bytes['upload'] >= $previous['upload']) {
                            $entry['point'] = [
                                'download' => round(($bytes['download'] - $previous['download']) * 8 / $seconds / 1000000, 2),
                                'upload' => round(($bytes['upload'] - $previous['upload']) * 8 / $seconds / 1000000, 2),
                                'timestamp' => now()->toIso8601String(),
                            ];
                            $entry['latest'] = $entry['point'];
                            $entry['state'] = 'live';
                        }
                    }
                    Cache::put($key, $entry, 120);

                    return $entry;
                });
                $state = $sample['state'] ?? 'sampling';
                $point = $sample['point'] ?? null;
            }
        }

        return $this->telemetryResponse($state, $point, (float) ($allocation?->total_bandwidth_mbps ?? 0));
    }

    private function telemetryResponse(string $state, ?array $point, float $capacity = 0, ?int $sessions = null): JsonResponse
    {
        return response()->json([
            'state' => $state,
            'active_sessions' => $sessions,
            'current_download' => $point['download'] ?? null,
            'current_upload' => $point['upload'] ?? null,
            'utilization_percent' => $point && $capacity > 0 ? round($point['download'] / $capacity * 100, 1) : null,
            'timestamp' => $point['timestamp'] ?? null,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function telemetryKey(TenantResellerBandwidth $allocation): string
    {
        return 'reseller-bandwidth:' . hash('sha256', implode(':', [
            $allocation->tenant_id, $allocation->reseller_id, $allocation->id, $allocation->router_id, $allocation->mikrotik_queue_name,
        ]));
    }

    private function pipelines(?TenantResellerBandwidth $bandwidth): array
    {
        if (!$bandwidth) {
            return [];
        }

        return [
            'Global Internet' => (float) $bandwidth->global_bandwidth_mbps,
            'BDIX' => (float) $bandwidth->bdix_bandwidth_mbps,
            'CDN' => (float) $bandwidth->cdn_bandwidth_mbps,
            'GGC' => (float) $bandwidth->ggc_bandwidth_mbps,
            'FNA' => (float) $bandwidth->fna_bandwidth_mbps,
            'Other' => (float) $bandwidth->other_bandwidth_mbps,
        ];
    }

    public function requestUpgrade(Request $request): JsonResponse|RedirectResponse
    {
        [$user, $reseller, $tenant] = $this->getResellerData();
        abort_unless($this->isWholesale($reseller, $this->allocation($reseller)), 403);

        $validated = $request->validate([
            'upgrade_type' => ['required', 'string', 'in:additional_capacity,change_cir_ratio,emergency_boost,temporary_addon'],
            'requested_mbps' => ['required', 'numeric', 'min:5', 'max:50000'],
            'target_pipeline' => ['required', 'string', 'in:global_internet,bdix_local,cdn_cache,total_pool'],
            'effective_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::beginTransaction();
        try {
            $ticketNumber = 'TIC-BW-' . strtoupper(Str::random(3)) . '-' . rand(100, 999);
            $typeName = match ($validated['upgrade_type']) {
                'additional_capacity' => 'Permanent Capacity Upgrade',
                'emergency_boost' => 'Emergency 24h Bandwidth Boost',
                'change_cir_ratio' => 'CIR 1:1 Ratio Enhancement',
                'temporary_addon' => 'Temporary Festive Add-On',
                default => 'Bandwidth Upgrade',
            };

            $subject = "Bandwidth Request: {$typeName} (+{$validated['requested_mbps']} Mbps)";
            $messageBody = "Sub-ISP Partner '{$reseller->name}' ({$reseller->code}) has requested a bandwidth upgrade.\n\n" .
                "• Request Type: {$typeName}\n" .
                "• Requested Addition: +{$validated['requested_mbps']} Mbps\n" .
                "• Target Pipeline: " . strtoupper(str_replace('_', ' ', $validated['target_pipeline'])) . "\n" .
                "• Preferred Date: " . (($validated['effective_date'] ?? null) ?: 'Immediate / ASAP') . "\n" .
                "• Partner Notes: " . (($validated['notes'] ?? null) ?: 'No additional comments.');

            $ticket = SupportTicket::create([
                'ticket_number' => $ticketNumber,
                'tenant_id' => $tenant->id,
                'reseller_id' => $reseller->id,
                'user_id' => $user->id,
                'department' => 'network',
                'priority' => 'high',
                'status' => 'open',
                'subject' => $subject,
                'last_reply_by' => 'tenant',
                'last_reply_at' => now(),
            ]);

            TicketMessage::create([
                'support_ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'sender_type' => 'tenant',
                'message' => $messageBody,
                'is_internal_note' => false,
            ]);

            try {
                TenantActivityLog::create([
                    'tenant_id' => $tenant->id,
                    'actor_type' => 'reseller',
                    'actor_id' => $user->id,
                    'actor_name' => $user->name ?? ($reseller->name ?? 'Reseller Partner'),
                    'event_type' => 'bandwidth_upgrade_request',
                    'description' => "Reseller requested {$validated['requested_mbps']} Mbps bandwidth upgrade (Ticket #{$ticketNumber})",
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            } catch (\Throwable $e) {
                // Ignore
            }

            $tenantAdmins = User::where('tenant_id', $tenant->id)
                ->where(fn ($q) => $q->whereNull('reseller_id')->orWhere('reseller_id', 0))
                ->get();
            $tenantAdmins = app(NotificationScopeService::class)->filterRecipients($tenantAdmins, 'ticket_activity');

            if ($tenantAdmins->isNotEmpty()) {
                try {
                    Notification::send($tenantAdmins, new TicketActivityNotification(
                        $ticket,
                        "Bandwidth Request (+{$validated['requested_mbps']} Mbps)",
                        "Partner '{$reseller->name}' requested +{$validated['requested_mbps']} Mbps bandwidth.",
                        'ticket_created',
                        $user->name ?? 'Reseller Partner'
                    ));
                } catch (\Throwable $ne) {
                    // Graceful
                }
            }

            DB::commit();

            $successMsg = "ব্যান্ডউইথ আপগ্রেড অনুরোধ (+{$validated['requested_mbps']} Mbps) সফলভাবে পাঠানো হয়েছে (টিকেট #{$ticketNumber})।";
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMsg,
                    'ticket_id' => $ticket->id,
                    'ticket_number' => $ticketNumber,
                ]);
            }

            return redirect()->route('tenant.resellers.bandwidth')->with('success', $successMsg);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'অনুরোধ পাঠাতে ত্রুটি হয়েছে: ' . $e->getMessage()], 500);
            }
            return back()->withInput()->with('error', 'অনুরোধ পাঠাতে ত্রুটি হয়েছে: ' . $e->getMessage());
        }
    }

    public function exportCsv(): StreamedResponse
    {
        [, $reseller] = $this->getResellerData();
        $bandwidth = $this->allocation($reseller);
        $wholesale = $this->isWholesale($reseller, $bandwidth);
        $bandwidth = $wholesale ? $bandwidth : null;
        $pipelines = $this->pipelines($bandwidth);
        $sessionSample = !$wholesale ? Cache::get($this->sessionTelemetryKey($reseller)) : null;
        $sample = $bandwidth
            ? (Cache::get($this->telemetryKey($bandwidth))['latest'] ?? null)
            : ($sessionSample['point'] ?? null);

        return response()->streamDownload(function () use ($pipelines, $sample, $bandwidth, $wholesale, $sessionSample) {
            $handle = fopen('php://output', 'w');
            if ($wholesale) {
                fputcsv($handle, ['Pipeline', 'Allocated Mbps'], escape: '');
            } else {
                fputcsv($handle, ['Telemetry source', 'Measurement state', 'Active PPPoE sessions'], escape: '');
                fputcsv($handle, ['Customer PPPoE sessions', $sessionSample['state'] ?? 'unavailable', $sessionSample['sessions'] ?? null], escape: '');
            }
            foreach ($pipelines as $pipeline => $capacity) {
                fputcsv($handle, [$pipeline, $capacity], escape: '');
            }
            if ($bandwidth) {
                fputcsv($handle, ['Total', $bandwidth->total_bandwidth_mbps], escape: '');
            }
            if ($sample) {
                fputcsv($handle, [], escape: '');
                fputcsv($handle, ['Measured at', 'Download Mbps', 'Upload Mbps'], escape: '');
                fputcsv($handle, [$sample['timestamp'], $sample['download'], $sample['upload']], escape: '');
            }
            fclose($handle);
        }, 'reseller_bandwidth_' . now()->format('Ymd_His') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function printReport(): View
    {
        [, $reseller, $tenant] = $this->getResellerData();
        $bandwidth = $this->allocation($reseller);
        $wholesale = $this->isWholesale($reseller, $bandwidth);
        $bandwidth = $wholesale ? $bandwidth : null;
        $pipelines = $this->pipelines($bandwidth);
        $sessionSample = !$wholesale ? Cache::get($this->sessionTelemetryKey($reseller)) : null;
        $sample = $bandwidth
            ? (Cache::get($this->telemetryKey($bandwidth))['latest'] ?? null)
            : ($sessionSample['point'] ?? null);

        return view('tenant.resellers.bandwidth.reseller_bandwidth_print', compact('reseller', 'tenant', 'bandwidth', 'pipelines', 'sample', 'wholesale', 'sessionSample'));
    }
}
