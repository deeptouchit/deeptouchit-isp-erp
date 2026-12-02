<?php

namespace App\Http\Controllers\Tenant\Staff;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesActiveTenant;
use App\Models\TenantReseller;
use App\Models\TenantRole;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TenantStaffController extends Controller
{
    use ResolvesActiveTenant;

    protected function authorizeStaffPermission(string $permission): void
    {
        if (!Auth::user()?->hasPermission($permission)) {
            abort(403, __('Unauthorized action. Missing permission: :perm', ['perm' => $permission]));
        }
    }

    protected function activeRoleNamesForTenant(int $tenantId): array
    {
        TenantRole::ensureDefaultRolesForTenant($tenantId);

        return TenantRole::where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->pluck('name')
            ->all();
    }

    protected function ensureCanManagePrivilegedTarget(?User $targetUser = null, ?string $requestedRole = null): void
    {
        $actor = Auth::user();
        $actorIsPrivileged = $actor && ($actor->isOwner() || $actor->isIspAdmin());

        if ($targetUser && $targetUser->role === 'owner') {
            abort(403, __('Tenant owner account cannot be modified here.'));
        }

        if ($requestedRole === 'owner') {
            abort(403, __('The owner role cannot be assigned.'));
        }

        if (!$actorIsPrivileged) {
            if (($targetUser && $targetUser->role === 'isp_admin') || $requestedRole === 'isp_admin') {
                abort(403, __('Only an Owner or Super Admin can assign or manage Super Admin accounts.'));
            }
        }
    }

    protected function revokeUserSessions(User $user): void
    {
        $user->setRememberToken(Str::random(60));
        $user->save();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
    }

    /**
     * Display Unified Employees Directory (ISP Core + Sub-ISP Staff).
     */
    public function index(Request $request): View
    {
        $tenant = $this->getTenant();

        $search = $request->input('search');
        $scopeFilter = $request->input('scope'); // 'all', 'isp', 'reseller'
        $selectedResellerId = $request->input('reseller_id');
        $roleFilter = $request->input('role');
        $statusFilter = $request->input('status');

        // 1. Fetch All Resellers for dropdowns
        $allResellers = TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get();

        // 2. Query Staff Users
        $query = User::where('tenant_id', $tenant->id)
            ->where('role', '!=', 'owner')
            ->with(['reseller']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('staff_id', 'like', "%{$search}%")
                  ->orWhere('designation', 'like', "%{$search}%")
                  ->orWhereHas('reseller', function ($rq) use ($search) {
                      $rq->where('name', 'like', "%{$search}%")
                         ->orWhere('code', 'like', "%{$search}%");
                  });
            });
        }

        if ($scopeFilter === 'isp') {
            $query->whereNull('reseller_id');
        } elseif ($scopeFilter === 'reseller') {
            $query->whereNotNull('reseller_id');
        }

        if ($selectedResellerId) {
            $query->where('reseller_id', $selectedResellerId);
        }

        if ($roleFilter) {
            $query->where('role', $roleFilter);
        }

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $perPage = (int)$request->input('per_page', 20);
        if (!in_array($perPage, [15, 20, 30, 50, 100])) {
            $perPage = 20;
        }

        $employees = $query->latest('id')->paginate($perPage)->withQueryString();

        // 3. Compute 6-Card Summary Metric KPIs
        $baseStaffQuery = User::where('tenant_id', $tenant->id)->where('role', '!=', 'owner');
        $totalEmployees = (clone $baseStaffQuery)->count();
        $managersCount = (clone $baseStaffQuery)->whereIn('role', ['isp_manager', 'isp_admin', 'manager', 'admin'])->count();
        $techniciansCount = (clone $baseStaffQuery)->whereIn('role', ['isp_technician', 'isp_noc', 'technician', 'reseller_technician'])->count();
        $collectorsCount = (clone $baseStaffQuery)->whereIn('role', ['isp_collector', 'collector', 'reseller_collector'])->count();
        $ispStaffCount = (clone $baseStaffQuery)->whereNull('reseller_id')->count();
        $activeStaffCount = (clone $baseStaffQuery)->where('status', 'active')->count();

        // Available dynamic RBAC roles for assignment
        TenantRole::ensureDefaultRolesForTenant($tenant->id);
        $availableRoles = TenantRole::where('tenant_id', $tenant->id)->where('status', 'active')->orderBy('is_system', 'desc')->get();

        // 2-Tier Filter Drawer State
        $activeMoreCount = (!empty($selectedResellerId) ? 1 : 0) + (!empty($statusFilter) ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        return view('tenant.staff.index', compact(
            'tenant',
            'employees',
            'allResellers',
            'availableRoles',
            'totalEmployees',
            'managersCount',
            'techniciansCount',
            'collectorsCount',
            'ispStaffCount',
            'activeStaffCount',
            'activeMoreCount',
            'isMoreOpen',
            'search',
            'scopeFilter',
            'selectedResellerId',
            'roleFilter',
            'statusFilter',
            'perPage'
        ));
    }

    /**
     * Dedicated ISP Operations Staff View (Managers, NOC Engineers, Field Technicians, Bill Collectors).
     */
    public function ispStaff(Request $request): View
    {
        $tenant = $this->getTenant();
        $search = $request->input('search');
        $department = $request->input('department'); // 'all', 'management', 'noc', 'field', 'billing'
        $roleFilter = $request->input('role');
        $shiftFilter = $request->input('shift');
        $statusFilter = $request->input('status');

        $query = User::where('tenant_id', $tenant->id)
            ->where('role', '!=', 'owner')
            ->whereNull('reseller_id');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('staff_id', 'like', "%{$search}%")
                  ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        if ($department === 'management') {
            $query->whereIn('role', ['isp_admin', 'isp_manager', 'admin', 'manager']);
        } elseif ($department === 'noc') {
            $query->where(function ($q) {
                $q->where('role', 'isp_noc')
                  ->orWhere(function ($q2) {
                      $q2->where('role', 'isp_technician')->where('designation', 'like', '%NOC%');
                  });
            });
        } elseif ($department === 'field') {
            $query->whereIn('role', ['isp_technician', 'isp_lineman'])
                  ->where(function ($q) {
                      $q->whereNull('designation')->orWhere('designation', 'not like', '%NOC%');
                  });
        } elseif ($department === 'billing') {
            $query->whereIn('role', ['isp_collector', 'collector']);
        }

        if ($roleFilter) {
            $query->where('role', $roleFilter);
        }

        if ($shiftFilter) {
            $query->where('shift', $shiftFilter);
        }

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $perPage = (int)$request->input('per_page', 20);
        if (!in_array($perPage, [15, 20, 30, 50, 100])) {
            $perPage = 20;
        }

        $employees = $query->latest('id')->paginate($perPage)->withQueryString();

        // 6 KPIs for ISP Operations
        $baseQuery = User::where('tenant_id', $tenant->id)->where('role', '!=', 'owner')->whereNull('reseller_id');
        $totalIspStaff = (clone $baseQuery)->count();
        $managersCount = (clone $baseQuery)->whereIn('role', ['isp_admin', 'isp_manager', 'admin', 'manager'])->count();
        $nocCount = (clone $baseQuery)->where(function ($q) {
            $q->where('role', 'isp_noc')
              ->orWhere(function ($q2) {
                  $q2->where('role', 'isp_technician')->where('designation', 'like', '%NOC%');
              });
        })->count();
        $fieldTechCount = (clone $baseQuery)->whereIn('role', ['isp_technician', 'isp_noc'])->count();
        $collectorsCount = (clone $baseQuery)->whereIn('role', ['isp_collector', 'collector'])->count();
        $activeStaffCount = (clone $baseQuery)->where('status', 'active')->count();

        $allResellers = TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get();
        TenantRole::ensureDefaultRolesForTenant($tenant->id);
        $availableRoles = TenantRole::where('tenant_id', $tenant->id)->where('status', 'active')->orderBy('is_system', 'desc')->get();

        // 2-Tier Filter Drawer State
        $activeMoreCount = (!empty($shiftFilter) ? 1 : 0) + (!empty($statusFilter) ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        return view('tenant.staff.isp', compact(
            'tenant',
            'employees',
            'allResellers',
            'availableRoles',
            'totalIspStaff',
            'managersCount',
            'nocCount',
            'fieldTechCount',
            'collectorsCount',
            'activeStaffCount',
            'activeMoreCount',
            'isMoreOpen',
            'search',
            'department',
            'roleFilter',
            'shiftFilter',
            'statusFilter',
            'perPage'
        ));
    }

    /**
     * Dedicated Reseller / Sub-ISP Staff Roster View.
     */
    public function resellerRoster(Request $request): View
    {
        $tenant = $this->getTenant();
        $search = $request->input('search');
        $selectedResellerId = $request->input('reseller_id');
        $roleFilter = $request->input('role');
        $shiftFilter = $request->input('shift');
        $statusFilter = $request->input('status');

        $allResellers = TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get();

        $query = User::where('tenant_id', $tenant->id)
            ->where('role', '!=', 'owner')
            ->whereNotNull('reseller_id')
            ->with(['reseller']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('staff_id', 'like', "%{$search}%")
                  ->orWhere('designation', 'like', "%{$search}%")
                  ->orWhereHas('reseller', function ($rq) use ($search) {
                      $rq->where('name', 'like', "%{$search}%")
                         ->orWhere('code', 'like', "%{$search}%");
                  });
            });
        }

        if ($selectedResellerId) {
            $query->where('reseller_id', $selectedResellerId);
        }

        if ($roleFilter) {
            $query->where('role', $roleFilter);
        }

        if ($shiftFilter) {
            $query->where('shift', $shiftFilter);
        }

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $perPage = (int)$request->input('per_page', 20);
        if (!in_array($perPage, [15, 20, 30, 50, 100])) {
            $perPage = 20;
        }

        $employees = $query->latest('id')->paginate($perPage)->withQueryString();

        // 6 KPIs for Sub-ISP Roster
        $baseQuery = User::where('tenant_id', $tenant->id)->where('role', '!=', 'owner')->whereNotNull('reseller_id');
        $totalResellerStaff = (clone $baseQuery)->count();
        $partnersWithStaffCount = (clone $baseQuery)->distinct('reseller_id')->count('reseller_id');
        $techniciansCount = (clone $baseQuery)->whereIn('role', ['reseller_technician', 'technician'])->count();
        $collectorsCount = (clone $baseQuery)->whereIn('role', ['reseller_collector', 'collector'])->count();
        $managersCount = (clone $baseQuery)->whereIn('role', ['reseller_manager', 'reseller_admin'])->count();
        $activeStaffCount = (clone $baseQuery)->where('status', 'active')->count();

        // 2-Tier Filter Drawer State
        $activeMoreCount = (!empty($shiftFilter) ? 1 : 0) + (!empty($statusFilter) ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        return view('tenant.staff.resellers', compact(
            'tenant',
            'employees',
            'allResellers',
            'totalResellerStaff',
            'partnersWithStaffCount',
            'techniciansCount',
            'collectorsCount',
            'managersCount',
            'activeStaffCount',
            'activeMoreCount',
            'isMoreOpen',
            'search',
            'selectedResellerId',
            'roleFilter',
            'shiftFilter',
            'statusFilter',
            'perPage'
        ));
    }

    /**
     * Staff Daily Attendance Register.
     */
    public function attendance(Request $request): View
    {
        $tenant = $this->getTenant();
        $selectedDate = $request->input('date', Carbon::today()->toDateString());
        $search = $request->input('search');
        $scopeFilter = $request->input('scope'); // 'all', 'isp', 'reseller'
        $selectedResellerId = $request->input('reseller_id');
        $statusFilter = $request->input('status');
        $shiftFilter = $request->input('shift');

        $allResellers = TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get();
        $allStaff = User::where('tenant_id', $tenant->id)->where('role', '!=', 'owner')->orderBy('name')->get();

        // Attendance Query
        $attQuery = \App\Models\TenantStaffAttendance::where('tenant_id', $tenant->id)
            ->whereDate('date', $selectedDate)
            ->with(['user.reseller', 'marker']);

        if ($search) {
            $attQuery->whereHas('user', function ($uq) use ($search) {
                $uq->where('name', 'like', "%{$search}%")
                   ->orWhere('email', 'like', "%{$search}%")
                   ->orWhere('phone', 'like', "%{$search}%")
                   ->orWhere('mobile', 'like', "%{$search}%")
                   ->orWhere('staff_id', 'like', "%{$search}%")
                   ->orWhere('designation', 'like', "%{$search}%")
                   ->orWhereHas('reseller', function ($rq) use ($search) {
                       $rq->where('name', 'like', "%{$search}%")
                          ->orWhere('code', 'like', "%{$search}%");
                   });
            });
        }

        if ($scopeFilter === 'isp') {
            $attQuery->whereNull('reseller_id');
        } elseif ($scopeFilter === 'reseller') {
            $attQuery->whereNotNull('reseller_id');
        }

        if ($selectedResellerId) {
            $attQuery->where('reseller_id', $selectedResellerId);
        }

        if ($statusFilter) {
            $attQuery->where('status', $statusFilter);
        }

        if ($shiftFilter) {
            $attQuery->where('shift', $shiftFilter);
        }

        $perPage = (int)$request->input('per_page', 20);
        if (!in_array($perPage, [15, 20, 30, 50, 100])) {
            $perPage = 20;
        }

        $attendances = $attQuery->orderByDesc('punch_in_at')->paginate($perPage)->withQueryString();

        // 6 KPI Cards for Daily Attendance
        $totalActiveStaff = User::where('tenant_id', $tenant->id)->where('role', '!=', 'owner')->where('status', 'active')->count();
        $todayAttQuery = \App\Models\TenantStaffAttendance::where('tenant_id', $tenant->id)->whereDate('date', Carbon::today()->toDateString());
        $presentTodayCount = (clone $todayAttQuery)->whereIn('status', ['present', 'late', 'field_duty', 'half_day'])->count();
        $fieldDutyCount = (clone $todayAttQuery)->where('status', 'field_duty')->count();
        $lateArrivalsCount = (clone $todayAttQuery)->where('status', 'late')->count();
        $halfDayCount = (clone $todayAttQuery)->where('status', 'half_day')->count();
        $absentLeaveCount = (clone $todayAttQuery)->whereIn('status', ['absent', 'on_leave'])->count();

        // 2-Tier Filter Drawer State
        $activeMoreCount = (!empty($selectedResellerId) ? 1 : 0) + (!empty($statusFilter) ? 1 : 0) + (!empty($shiftFilter) ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        return view('tenant.staff.attendance', compact(
            'tenant',
            'selectedDate',
            'search',
            'scopeFilter',
            'selectedResellerId',
            'statusFilter',
            'shiftFilter',
            'allResellers',
            'allStaff',
            'attendances',
            'totalActiveStaff',
            'presentTodayCount',
            'fieldDutyCount',
            'lateArrivalsCount',
            'halfDayCount',
            'absentLeaveCount',
            'activeMoreCount',
            'isMoreOpen',
            'perPage'
        ));
    }

    /**
     * Staff Activity Audit Trail & Telemetry Stream.
     */
    public function activityLogs(Request $request): View
    {
        $tenant = $this->getTenant();
        $selectedDate = $request->input('date');
        $search = $request->input('search');
        $actorFilter = $request->input('actor_id');
        $eventTypeFilter = $request->input('event_type');

        $allStaff = User::where('tenant_id', $tenant->id)->where('role', '!=', 'owner')->orderBy('name')->get();

        // Activity Logs Query
        $logQuery = \App\Models\TenantActivityLog::where('tenant_id', $tenant->id);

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

        // Distinct event types for dropdown
        $distinctEvents = \App\Models\TenantActivityLog::where('tenant_id', $tenant->id)
            ->distinct('event_type')
            ->pluck('event_type')
            ->filter()
            ->values();

        // 6 KPI Metric Cards for Activity Audit Trail
        $baseLogQuery = \App\Models\TenantActivityLog::where('tenant_id', $tenant->id);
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
        $activeMoreCount = (!empty($actorFilter) ? 1 : 0) + (!empty($eventTypeFilter) ? 1 : 0);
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

    /**
     * Mark or Update Attendance Record manually by Admin/Manager.
     */
    public function markAttendance(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'date' => 'required|date',
            'status' => 'required|in:present,late,field_duty,on_leave,half_day,absent',
            'punch_in_time' => 'nullable|date_format:H:i',
            'punch_out_time' => 'nullable|date_format:H:i',
            'late_reason' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:255',
        ]);

        $user = User::where('tenant_id', $tenant->id)->findOrFail($validated['user_id']);
        $dateStr = Carbon::parse($validated['date'])->toDateString();

        $punchIn = !empty($validated['punch_in_time']) ? Carbon::parse($dateStr . ' ' . $validated['punch_in_time']) : null;
        $punchOut = !empty($validated['punch_out_time']) ? Carbon::parse($dateStr . ' ' . $validated['punch_out_time']) : null;

        $duration = 0;
        if ($punchIn && $punchOut) {
            $duration = $punchIn->diffInMinutes($punchOut);
        }

        $attendance = \App\Models\TenantStaffAttendance::updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'date' => $dateStr,
            ],
            [
                'reseller_id' => $user->reseller_id,
                'shift' => $user->shift ?: 'Morning Shift (09:00 - 18:00)',
                'punch_in_at' => $punchIn,
                'punch_out_at' => $punchOut,
                'status' => $validated['status'],
                'work_duration_minutes' => $duration,
                'punch_in_ip' => $request->ip(),
                'late_reason' => $validated['late_reason'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
                'marked_by' => Auth::id(),
            ]
        );

        $statusLabels = [
            'present' => __('Present'),
            'late' => __('Late'),
            'field_duty' => __('Field Duty'),
            'on_leave' => __('On Leave'),
            'half_day' => __('Half Day'),
            'absent' => __('Absent'),
        ];
        $statusLabel = $statusLabels[$validated['status']] ?? __(ucfirst(str_replace('_', ' ', $validated['status'])));

        // Audit Trail Log
        \App\Models\TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: $user->id,
            'actor_name' => Auth::user()?->name ?: __('System Admin'),
            'event_type' => 'ATTENDANCE_MARK',
            'description' => __("Marked attendance for ':name' as :status on :date.", [
                'name' => $user->name,
                'status' => $statusLabel,
                'date' => $dateStr,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'target_user_id' => $user->id,
                'status' => $validated['status'],
                'date' => $dateStr,
            ],
        ]);

        $msg = __("Attendance for ':name' on :date saved successfully!", [
            'name' => $user->name,
            'date' => $dateStr,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'attendance' => $attendance->load('user'),
            ]);
        }

        return redirect()->route('tenant.staff.attendance', ['date' => $dateStr])->with('success', $msg);
    }

    /**
     * Quick Punch In / Out (for self or rapid duty change).
     */
    public function quickPunch(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $userId = $request->input('user_id', Auth::id());
        $user = User::where('tenant_id', $tenant->id)->findOrFail($userId);

        $today = Carbon::today()->toDateString();
        $attendance = \App\Models\TenantStaffAttendance::firstOrNew([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'date' => $today,
        ]);

        $action = 'in';

        if (!$attendance->exists || !$attendance->punch_in_at) {
            // Punch IN
            $attendance->reseller_id = $user->reseller_id;
            $attendance->shift = $user->shift ?: 'Morning Shift (09:00 - 18:00)';
            $attendance->punch_in_at = now();
            $attendance->status = 'present';
            $attendance->punch_in_ip = $request->ip();
            $attendance->punch_in_device = substr($request->userAgent() ?? 'Web Browser', 0, 190);
            $attendance->save();
            $action = 'in';
            $msg = __('Punch-IN recorded for :name at :time!', [
                'name' => $user->name,
                'time' => now()->format('h:i A'),
            ]);
        } else {
            // Punch OUT
            $attendance->punch_out_at = now();
            if ($attendance->punch_in_at) {
                $attendance->work_duration_minutes = $attendance->punch_in_at->diffInMinutes(now());
            }
            $attendance->punch_out_ip = $request->ip();
            $attendance->save();
            $action = 'out';
            $msg = __('Punch-OUT recorded for :name at :time! Total: :duration', [
                'name' => $user->name,
                'time' => now()->format('h:i A'),
                'duration' => $attendance->duration_formatted,
            ]);
        }

        // Audit Trail Log
        \App\Models\TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => $user->id,
            'actor_name' => $user->name,
            'event_type' => ($action === 'in' ? 'STAFF_PUNCH_IN' : 'STAFF_PUNCH_OUT'),
            'description' => $msg,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'action' => $action,
                'time' => now()->toIso8601String(),
                'duration' => $attendance->duration_formatted,
            ],
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'action' => $action,
                'message' => $msg,
                'attendance' => $attendance,
            ]);
        }

        return redirect()->route('tenant.staff.attendance')->with('success', $msg);
    }

    /**
     * Export Attendance Records to CSV.
     */
    public function exportAttendanceCsv(Request $request)
    {
        $tenant = $this->getTenant();
        $date = $request->input('date', Carbon::today()->toDateString());

        $attendances = \App\Models\TenantStaffAttendance::where('tenant_id', $tenant->id)
            ->whereDate('date', $date)
            ->with(['user.reseller', 'marker'])
            ->get();

        $fileName = "attendance_report_{$tenant->company_name}_{$date}.csv";

        $headers = [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=\"{$fileName}\"",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $columns = [
            __('Staff ID'),
            __('Employee Name'),
            __('Role'),
            __('Affiliation / Sub-ISP'),
            __('Date'),
            __('Shift'),
            __('Punch In'),
            __('Punch Out'),
            __('Duration'),
            __('Status'),
            __('IP Address'),
            __('Remarks'),
        ];

        $callback = function () use ($attendances, $columns) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // UTF-8 BOM
            fputcsv($file, $columns);

            foreach ($attendances as $att) {
                fputcsv($file, [
                    $att->user?->staff_id ?? ('STF-' . str_pad($att->user_id, 4, '0', STR_PAD_LEFT)),
                    $att->user?->name ?? __('N/A'),
                    $att->user?->role_badge['label'] ?? __(ucfirst($att->user?->role ?? '')),
                    $att->reseller ? $att->reseller->name . ' (' . $att->reseller->code . ')' : __('ISP Headquarters (Core)'),
                    $att->date?->format('Y-m-d') ?? '',
                    $att->shift ? __($att->shift) : '',
                    $att->punch_in_at ? $att->punch_in_at->format('h:i A') : '--',
                    $att->punch_out_at ? $att->punch_out_at->format('h:i A') : '--',
                    $att->duration_formatted,
                    $att->status_badge['label'] ?? __(ucfirst(str_replace('_', ' ', (string) $att->status))),
                    $att->punch_in_ip ?? '--',
                    $att->remarks ?? $att->late_reason ?? '--',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Staff Target & Commission Logs (Real-Time Collection Portfolio & Commission Matrix).
     */
    public function commissions(Request $request): View
    {
        $tenant = $this->getTenant();

        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $search = trim((string) $request->input('search', ''));
        $scopeFilter = $request->input('scope', '');
        $selectedResellerId = $request->input('reseller_id', '');
        $roleFilter = $request->input('role', '');
        $commissionRate = (float) $request->input('rate', 2.5);
        if ($commissionRate < 0 || $commissionRate > 100) {
            $commissionRate = 2.5;
        }

        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [15, 20, 30, 50, 100])) {
            $perPage = 20;
        }

        try {
            $monthCarbon = Carbon::createFromFormat('Y-m', $selectedMonth);
        } catch (\Throwable $e) {
            $selectedMonth = Carbon::now()->format('Y-m');
            $monthCarbon = Carbon::now();
        }
        $monthStart = (clone $monthCarbon)->startOfMonth();
        $monthEnd = (clone $monthCarbon)->endOfMonth();
        $periodLabel = $monthCarbon->locale(app()->getLocale() === 'bn' ? 'bn' : 'en')->translatedFormat('F Y');

        $allResellers = TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get();

        $query = User::where('tenant_id', $tenant->id)
            ->where('role', '!=', 'owner')
            ->with(['reseller']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('staff_id', 'like', "%{$search}%")
                  ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        if ($scopeFilter === 'isp') {
            $query->whereNull('reseller_id');
        } elseif ($scopeFilter === 'reseller') {
            $query->whereNotNull('reseller_id');
        }

        if ($selectedResellerId !== '') {
            $query->where('reseller_id', $selectedResellerId);
        }

        if ($roleFilter !== '') {
            $query->where('role', $roleFilter);
        }

        $allMatchedStaff = (clone $query)->get();
        $staffIds = $allMatchedStaff->pluck('id')->all();

        // Assigned Portfolio Target MRR per staff
        $targetsByStaff = \App\Models\TenantCustomer::where('tenant_id', $tenant->id)
            ->whereIn('assigned_collector_id', $staffIds ?: [0])
            ->whereIn('status', ['active', 'expired', 'due'])
            ->selectRaw('assigned_collector_id, COUNT(*) as assigned_count, COALESCE(SUM(monthly_bill), 0) as target_amount')
            ->groupBy('assigned_collector_id')
            ->get()
            ->keyBy('assigned_collector_id');

        // Actual Month Collections per staff
        $collectionsByStaff = \App\Models\TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->whereIn('collected_by', $staffIds ?: [0])
            ->where('status', '!=', 'void')
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->selectRaw('collected_by, COUNT(*) as receipts_count, COALESCE(SUM(amount), 0) as collected_amount')
            ->groupBy('collected_by')
            ->get()
            ->keyBy('collected_by');

        // Compute 6-Card Global KPI Metrics for matched scope
        $totalStaffCount = $allMatchedStaff->count();
        $totalTargetAmount = (float) $targetsByStaff->sum('target_amount');
        $totalCollectedAmount = (float) $collectionsByStaff->sum('collected_amount');
        $totalReceiptsCount = (int) $collectionsByStaff->sum('receipts_count');
        $avgAchievementRate = $totalTargetAmount > 0 ? round(($totalCollectedAmount / $totalTargetAmount) * 100, 1) : 0.0;
        $totalCommissionAmount = round(($totalCollectedAmount * $commissionRate) / 100, 2);

        $employees = $query->orderBy('name')->paginate($perPage)->withQueryString();

        // Attach computed metrics to paginated items
        $employees->getCollection()->transform(function ($emp) use ($targetsByStaff, $collectionsByStaff, $commissionRate) {
            $tRow = $targetsByStaff->get($emp->id);
            $cRow = $collectionsByStaff->get($emp->id);

            $targetAmt = (float) ($tRow->target_amount ?? 0);
            $assignedCnt = (int) ($tRow->assigned_count ?? 0);
            $collectedAmt = (float) ($cRow->collected_amount ?? 0);
            $receiptsCnt = (int) ($cRow->receipts_count ?? 0);
            $achievePct = $targetAmt > 0 ? round(($collectedAmt / $targetAmt) * 100, 1) : ($collectedAmt > 0 ? 100.0 : 0.0);
            $earnedComm = round(($collectedAmt * $commissionRate) / 100, 2);

            $emp->setAttribute('assigned_customers_count', $assignedCnt);
            $emp->setAttribute('target_amount', $targetAmt);
            $emp->setAttribute('collected_amount', $collectedAmt);
            $emp->setAttribute('receipts_count', $receiptsCnt);
            $emp->setAttribute('achievement_pct', $achievePct);
            $emp->setAttribute('earned_commission', $earnedComm);
            $emp->setAttribute('commission_rate', $commissionRate);

            return $emp;
        });

        $activeMoreCount = ($selectedResellerId !== '' ? 1 : 0)
            + ($roleFilter !== '' ? 1 : 0)
            + ($request->has('rate') && (float) $request->input('rate') !== 2.5 ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.staff.commissions', compact(
            'tenant',
            'employees',
            'allResellers',
            'selectedMonth',
            'periodLabel',
            'search',
            'scopeFilter',
            'selectedResellerId',
            'roleFilter',
            'commissionRate',
            'perPage',
            'totalStaffCount',
            'totalTargetAmount',
            'totalCollectedAmount',
            'totalReceiptsCount',
            'avgAchievementRate',
            'totalCommissionAmount',
            'activeMoreCount',
            'isMoreOpen',
            'currencySymbol'
        ));
    }

    /**
     * Store a newly onboarded employee/staff user.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $this->authorizeStaffPermission('staff.create');
        $tenant = $this->getTenant();
        $allowedRoles = $this->activeRoleNamesForTenant($tenant->id);

        $this->ensureCanManagePrivilegedTarget(null, $request->input('role'));

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'email' => [
                'required',
                'email',
                'max:191',
                Rule::unique('users', 'email')->where('tenant_id', $tenant->id),
            ],
            'phone' => 'nullable|string|max:50',
            'mobile' => 'nullable|string|max:50',
            'role' => ['required', 'string', 'max:100', Rule::in($allowedRoles)],
            'reseller_id' => ['nullable', 'integer', Rule::exists('tenant_resellers', 'id')->where('tenant_id', $tenant->id)],
            'designation' => 'nullable|string|max:100',
            'department_id' => 'nullable|integer',
            'shift' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'password' => 'required|string|min:8|max:100',
        ]);

        // If reseller role, ensure reseller_id is present
        if (str_starts_with($validated['role'], 'reseller_') && empty($validated['reseller_id'])) {
            return back()->withErrors(['reseller_id' => __('Please select a Sub-ISP Partner for reseller staff role.')])->withInput();
        }

        $staffId = User::generateNextStaffId($tenant->id);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $validated['reseller_id'] ?? null,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? $validated['mobile'] ?? null,
            'mobile' => $validated['mobile'] ?? $validated['phone'] ?? null,
            'role' => $validated['role'],
            'is_staff' => true,
            'staff_id' => $staffId,
            'designation' => $validated['designation'] ?: __(ucfirst(str_replace('_', ' ', $validated['role']))),
            'department_id' => $validated['department_id'] ?? null,
            'shift' => $validated['shift'] ?? 'Morning Shift (09:00 - 18:00)',
            'address' => $validated['address'] ?? null,
            'status' => 'active',
            'password' => Hash::make($validated['password']),
        ]);

        $msg = __("Employee ':name' (:role) onboarded successfully with ID :staff_id!", [
            'name' => $user->name,
            'role' => $user->role_badge['label'],
            'staff_id' => $staffId,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'employee' => $user->load('reseller'),
            ]);
        }

        return redirect()->route('tenant.staff.index')->with('success', $msg);
    }

    /**
     * Get Employee details for JSON view/modal or Web Profile page.
     */
    public function show(Request $request, int $id): JsonResponse|View
    {
        $tenant = $this->getTenant();

        $user = User::where('tenant_id', $tenant->id)
            ->with(['reseller'])
            ->findOrFail($id);

        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'employee' => [
                    'id' => $user->id,
                    'staff_id' => $user->staff_id ?? ('STF-' . str_pad($user->id, 4, '0', STR_PAD_LEFT)),
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'mobile' => $user->mobile,
                    'role' => $user->role,
                    'role_label' => $user->role_badge['label'] ?? __(ucfirst(str_replace('_', ' ', (string) $user->role))),
                    'role_badge' => $user->role_badge,
                    'scope_badge' => $user->scope_badge,
                    'status' => $user->status,
                    'status_label' => $user->status_badge['label'] ?? __(ucfirst($user->status ?? 'active')),
                    'status_badge' => $user->status_badge,
                    'reseller_id' => $user->reseller_id,
                    'reseller_name' => $user->reseller?->name,
                    'reseller_code' => $user->reseller?->code,
                    'designation' => $user->designation,
                    'shift' => $user->shift,
                    'address' => $user->address,
                    'created_at' => $user->created_at ? $user->created_at->format('d M Y, h:i A') : __('N/A'),
                ]
            ]);
        }

        $employee = $user;
        $recentAttendances = \App\Models\TenantStaffAttendance::where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->latest('date')
            ->take(7)
            ->get();

        $stats = [
            'staff_id' => $user->staff_id ?? ('STF-' . str_pad($user->id, 4, '0', STR_PAD_LEFT)),
            'role' => $user->role_badge['label'] ?? __(ucfirst(str_replace('_', ' ', (string) $user->role))),
            'scope' => $user->reseller_id ? ($user->reseller?->name ?? __('Reseller Partner')) : __('ISP Core HQ'),
            'shift' => $user->shift ? __($user->shift) : __('Regular Shift'),
            'status' => $user->status_badge['label'] ?? __(ucfirst($user->status ?? 'active')),
            'joined_at' => $user->created_at ? $user->created_at->format('d M Y') : __('N/A'),
        ];

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.staff.show', compact('tenant', 'employee', 'stats', 'recentAttendances', 'currencySymbol'));
    }

    /**
     * Update employee record.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $this->authorizeStaffPermission('staff.edit');
        $tenant = $this->getTenant();
        $allowedRoles = $this->activeRoleNamesForTenant($tenant->id);

        $user = User::where('tenant_id', $tenant->id)->where('role', '!=', 'owner')->findOrFail($id);
        $this->ensureCanManagePrivilegedTarget($user, $request->input('role'));

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'email' => [
                'required',
                'email',
                'max:191',
                Rule::unique('users', 'email')->where('tenant_id', $tenant->id)->ignore($user->id),
            ],
            'phone' => 'nullable|string|max:50',
            'mobile' => 'nullable|string|max:50',
            'role' => ['required', 'string', 'max:100', Rule::in($allowedRoles)],
            'reseller_id' => ['nullable', 'integer', Rule::exists('tenant_resellers', 'id')->where('tenant_id', $tenant->id)],
            'designation' => 'nullable|string|max:100',
            'shift' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:8|max:100',
        ]);

        if ($user->role === 'isp_admin' && $validated['role'] !== 'isp_admin') {
            $activeAdminCount = User::where('tenant_id', $tenant->id)
                ->where('role', 'isp_admin')
                ->where('status', 'active')
                ->count();
            if ($activeAdminCount <= 1) {
                $msg = __('Cannot demote the sole active Super Admin account for this tenant.');
                return $request->wantsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 422)
                    : back()->with('error', $msg);
            }
        }

        $roleChanged = $user->role !== $validated['role'];
        $passwordChanged = !empty($validated['password']);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? $validated['mobile'] ?? $user->phone;
        $user->mobile = $validated['mobile'] ?? $validated['phone'] ?? $user->mobile;
        $user->role = $validated['role'];
        $user->reseller_id = $validated['reseller_id'] ?? null;
        $user->designation = $validated['designation'] ?: __(ucfirst(str_replace('_', ' ', $validated['role'])));
        $user->shift = $validated['shift'] ?? $user->shift;
        $user->address = $validated['address'] ?? $user->address;

        if ($passwordChanged) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        if ($roleChanged || $passwordChanged) {
            $this->revokeUserSessions($user);
        }

        $msg = __("Employee ':name' updated successfully!", ['name' => $user->name]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'employee' => $user->load('reseller'),
            ]);
        }

        return redirect()->route('tenant.staff.index')->with('success', $msg);
    }

    /**
     * Toggle status (active / suspended).
     */
    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        $this->authorizeStaffPermission('staff.edit');
        $tenant = $this->getTenant();

        $user = User::where('tenant_id', $tenant->id)->where('role', '!=', 'owner')->findOrFail($id);
        $this->ensureCanManagePrivilegedTarget($user);

        if ($user->id === Auth::id()) {
            return response()->json(['success' => false, 'message' => __('You cannot suspend your own logged-in account.')], 422);
        }

        $newStatus = $user->status === 'active' ? 'inactive' : 'active';

        if ($user->role === 'isp_admin' && $newStatus !== 'active') {
            $activeAdminCount = User::where('tenant_id', $tenant->id)
                ->where('role', 'isp_admin')
                ->where('status', 'active')
                ->count();
            if ($activeAdminCount <= 1) {
                return response()->json(['success' => false, 'message' => __('Cannot suspend the sole active Super Admin account for this tenant.')], 422);
            }
        }

        $user->update(['status' => $newStatus]);

        if ($newStatus !== 'active') {
            $this->revokeUserSessions($user);
        }

        $message = $newStatus === 'active'
            ? __("Employee ':name' status updated to Active!", ['name' => $user->name])
            : __("Employee ':name' status updated to Suspended!", ['name' => $user->name]);

        return response()->json([
            'success' => true,
            'message' => $message,
            'status' => $newStatus,
            'badge' => $user->status_badge,
        ]);
    }

    /**
     * Reset employee password.
     */
    public function resetPassword(Request $request, int $id): JsonResponse
    {
        $this->authorizeStaffPermission('staff.edit');
        $tenant = $this->getTenant();

        $validated = $request->validate([
            'password' => 'required|string|min:8|max:100',
        ]);

        $user = User::where('tenant_id', $tenant->id)->where('role', '!=', 'owner')->findOrFail($id);
        $this->ensureCanManagePrivilegedTarget($user);

        $user->password = Hash::make($validated['password']);
        $this->revokeUserSessions($user);

        return response()->json([
            'success' => true,
            'message' => __("Password for ':name' reset successfully!", ['name' => $user->name]),
        ]);
    }

    /**
     * Delete employee account.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $this->authorizeStaffPermission('staff.delete');
        $tenant = $this->getTenant();

        $user = User::where('tenant_id', $tenant->id)->where('role', '!=', 'owner')->findOrFail($id);
        $this->ensureCanManagePrivilegedTarget($user);

        if ($user->id === Auth::id()) {
            $selfDeleteMsg = __('You cannot delete your own logged-in account.');
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $selfDeleteMsg], 422);
            }
            return back()->with('error', $selfDeleteMsg);
        }

        if ($user->role === 'isp_admin') {
            $adminCount = User::where('tenant_id', $tenant->id)->where('role', 'isp_admin')->count();
            if ($adminCount <= 1) {
                $soleAdminMsg = __('Cannot delete the sole remaining Super Admin account for this tenant.');
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $soleAdminMsg], 422);
                }
                return back()->with('error', $soleAdminMsg);
            }
        }

        $name = $user->name;
        $this->revokeUserSessions($user);
        $user->delete();

        $deletedMsg = __("Employee ':name' deleted successfully!", ['name' => $name]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $deletedMsg,
            ]);
        }

        return redirect()->route('tenant.staff.index')->with('success', $deletedMsg);
    }
}
