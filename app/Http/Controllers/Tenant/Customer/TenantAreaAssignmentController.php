<?php

namespace App\Http\Controllers\Tenant\Customer;

use App\Http\Controllers\Controller;
use App\Models\TenantCoverageZone;
use App\Models\TenantReseller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TenantAreaAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $tenant = $user?->tenant;
        if (!$tenant) {
            abort(404, __('ISP Tenant record not found.'));
        }

        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $userResellerId = $isResellerUser ? (int) $user->reseller_id : null;

        $allResellers = $isResellerUser
            ? collect()
            : TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get(['id', 'name', 'code']);

        $staffMembers = User::where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->whereNotIn('role', ['owner'])
            ->when($isResellerUser, fn ($q) => $q->where('reseller_id', $userResellerId))
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'reseller_id']);

        $query = TenantCoverageZone::where('tenant_id', $tenant->id)
            ->with(['reseller', 'assignedStaffMembers', 'assignedStaff'])
            ->withCount('customers');

        if ($isResellerUser) {
            $query->where('reseller_id', $userResellerId);
        } elseif (($resellerFilter = $request->input('reseller_id')) && $resellerFilter !== 'all') {
            if ($resellerFilter === 'direct') {
                $query->whereNull('reseller_id');
            } else {
                $query->where('reseller_id', (int) $resellerFilter);
            }
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('assignedStaffMembers', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($staffFilter = $request->input('staff_id')) {
            if ($staffFilter === 'unassigned') {
                $query->whereNull('staff_id')->whereDoesntHave('assignedStaffMembers');
            } elseif ($staffFilter !== 'all') {
                $query->assignedToUser((int) $staffFilter);
            }
        }

        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 25;
        }

        $zones = $query->orderBy('name')->paginate($perPage)->withQueryString();

        $baseStatsQuery = TenantCoverageZone::where('tenant_id', $tenant->id)
            ->when($isResellerUser, fn ($q) => $q->where('reseller_id', $userResellerId));

        $totalZones = (clone $baseStatsQuery)->count();
        $assignedZones = (clone $baseStatsQuery)->where(function ($q) {
            $q->whereNotNull('staff_id')->orWhereHas('assignedStaffMembers');
        })->count();
        $unassignedZones = max(0, $totalZones - $assignedZones);

        return view('tenant.customers.area_assignments', compact(
            'tenant',
            'zones',
            'allResellers',
            'staffMembers',
            'isResellerUser',
            'totalZones',
            'assignedZones',
            'unassignedZones'
        ));
    }

    public function update(Request $request, TenantCoverageZone $zone)
    {
        $user = Auth::user();
        $tenant = $user?->tenant;
        if (!$tenant || (int) $zone->tenant_id !== (int) $tenant->id) {
            abort(404);
        }

        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        if ($isResellerUser && (int) $zone->reseller_id !== (int) $user->reseller_id) {
            abort(403, __('Unauthorized'));
        }

        $validated = $request->validate([
            'staff_ids' => 'nullable|array',
            'staff_ids.*' => 'integer|distinct|exists:users,id',
        ]);

        $staffIds = array_values(array_unique(array_filter(array_map('intval', $validated['staff_ids'] ?? []))));

        if (!empty($staffIds)) {
            $staffQuery = User::where('tenant_id', $tenant->id)
                ->whereIn('id', $staffIds)
                ->where('status', 'active');

            if (!empty($zone->reseller_id)) {
                $staffQuery->where('reseller_id', (int) $zone->reseller_id);
            } else {
                $staffQuery->whereNull('reseller_id');
            }

            $validIds = $staffQuery->pluck('id')->all();
            if (count($validIds) !== count($staffIds)) {
                return response()->json([
                    'success' => false,
                    'message' => !empty($zone->reseller_id)
                        ? __('Reseller areas can only be assigned to that reseller\'s own staff.')
                        : __('ISP direct areas can only be assigned to ISP direct staff.'),
                ], 422);
            }
        }

        DB::transaction(function () use ($zone, $staffIds) {
            $zone->assignedStaffMembers()->sync($staffIds);
            $zone->update([
                'staff_id' => $staffIds[0] ?? null,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => __('Area staff assignment updated successfully.'),
        ]);
    }
}
