<?php

namespace App\Http\Controllers\Tenant\Staff;

use App\Models\TenantActivityLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TenantStaffLogController extends TenantStaffController
{
    public function activityLogs(Request $request): View
    {
        $authUser = Auth::user();
        $tenant = $this->getTenant();
        $selectedDate = $request->input('date');
        $search = $request->input('search');
        $actorFilter = $request->input('actor_id');
        $eventTypeFilter = $request->input('event_type');

        $staffScope = $this->scopedDirectoryStaffQuery($authUser, $tenant->id, $authUser->hasPermission('staff.logs'));
        $allStaff = (clone $staffScope)->orderBy('name')->get();

        // Activity Logs Query (role-scoped)
        $baseLogQuery = \App\Models\TenantActivityLog::where('tenant_id', $tenant->id);
        if ($authUser->isResellerUser() || (!$authUser->isOwner() && !$authUser->isIspAdmin())) {
            $baseLogQuery->whereIn('actor_id', (clone $staffScope)->select('id'));
        }
        $logQuery = clone $baseLogQuery;

        if ($selectedDate) {
            $logQuery->whereDate('created_at', $selectedDate);
        }

        if ($search) {
            $logQuery->where(function ($lq) use ($search) {
                $lq->where('actor_name', 'like', "%{$search}%")
                   ->orWhere('description', 'like', "%{$search}%")
                   ->orWhere('ip_address', 'like', "%{$search}%")
                   ->orWhere('event_type', 'like', "%{$search}%");
            });
        }

        if ($actorFilter) {
            $logQuery->where('actor_id', $actorFilter);
        }

        if ($eventTypeFilter) {
            $logQuery->where('event_type', $eventTypeFilter);
        }

        $perPage = (int)$request->input('per_page', 20);
        if (!in_array($perPage, [15, 20, 30, 50, 100])) {
            $perPage = 20;
        }

        $activityLogs = $logQuery->latest()->paginate($perPage)->withQueryString();

        // Distinct event types for dropdown (role-scoped)
        $distinctEvents = (clone $baseLogQuery)
            ->distinct('event_type')
            ->pluck('event_type')
            ->filter()
            ->values();

        // 6 KPI Metric Cards for Activity Audit Trail (role-scoped)
        $todayLogsCount = (clone $baseLogQuery)->whereDate('created_at', Carbon::today()->toDateString())->count();
        $authEventsCount = (clone $baseLogQuery)->where('event_type', 'like', '%AUTH%')->count();
        $networkEventsCount = (clone $baseLogQuery)->where(function($q) {
            $q->where('event_type', 'like', '%ONU%')->orWhere('event_type', 'like', '%NETWORK%')->orWhere('event_type', 'like', '%ROUTER%');
        })->count();
        $billingEventsCount = (clone $baseLogQuery)->where(function($q) {
            $q->where('event_type', 'like', '%BILL%')->orWhere('event_type', 'like', '%RECHARGE%')->orWhere('event_type', 'like', '%WALLET%');
        })->count();
        $supportEventsCount = (clone $baseLogQuery)->where(function($q) {
            $q->where('event_type', 'like', '%TICKET%')->orWhere('event_type', 'like', '%SUPPORT%');
        })->count();
        $attendanceEventsCount = (clone $baseLogQuery)->where(function($q) {
            $q->where('event_type', 'like', '%ATTENDANCE%')->orWhere('event_type', 'like', '%PUNCH%');
        })->count();

        // 2-Tier Filter Drawer State
        $activeMoreCount = (!empty($actorFilter) ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        return view('tenant.staff.logs', compact(
            'tenant',
            'selectedDate',
            'search',
            'actorFilter',
            'eventTypeFilter',
            'allStaff',
            'activityLogs',
            'distinctEvents',
            'todayLogsCount',
            'authEventsCount',
            'networkEventsCount',
            'billingEventsCount',
            'supportEventsCount',
            'attendanceEventsCount',
            'activeMoreCount',
            'isMoreOpen',
            'perPage'
        ));
    }

    public function clearLogs(Request $request): JsonResponse
    {
        $this->authorizeStaffPermission('staff.logs');
        $actor = Auth::user();
        if (!$actor || $actor->isResellerUser()) {
            abort(403, __('Unauthorized.'));
        }
        $tenant = $this->getTenant();
        $deleted = TenantActivityLog::where('tenant_id', $tenant->id)->delete();

        return response()->json([
            'success' => true,
            'message' => __('Cleared :count activity log(s).', ['count' => $deleted]),
        ]);
    }
}
