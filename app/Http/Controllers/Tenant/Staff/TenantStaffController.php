<?php

namespace App\Http\Controllers\Tenant\Staff;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesActiveTenant;
use App\Models\TenantActivityLog;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerPayment;
use App\Models\TenantReseller;
use App\Models\TenantRole;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantStaffController extends Controller
{
    use ResolvesActiveTenant;

    private const RESELLER_ROLE_LABELS = [
        'reseller_technician' => 'Field Technician',
        'reseller_collector' => 'Bill Collector',
        'reseller_operator' => 'Desk Operator',
        'reseller_manager' => 'Branch Manager',
        'reseller_admin' => 'Partner Admin',
        'reseller_owner' => 'Reseller Owner',
        'technician' => 'Field Technician',
        'collector' => 'Bill Collector',
        'operator' => 'Desk Operator',
        'manager' => 'Branch Manager',
        'admin' => 'Partner Admin',
    ];

    private function isResellerPortal(): bool
    {
        return Auth::user()?->reseller_id !== null || request()->routeIs('reseller.*');
    }

    private function getResellerData(): array
    {
        $user = Auth::user();
        $reseller = $user?->reseller;
        abort_unless($reseller && $user?->tenant_id && (int) $reseller->tenant_id === (int) $user->tenant_id, 403);

        return [$user, $reseller, $reseller->tenant];
    }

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

    protected function scopedDirectoryStaffQuery(User $actor, int $tenantId, bool $allowTeamView = false): Builder
    {
        $query = User::where('tenant_id', $tenantId)
            ->where('role', '!=', 'owner');

        if ($actor->isResellerUser()) {
            $query->where('reseller_id', (int) ($actor->reseller_id ?? 0));

            $canViewResellerTeam = $actor->isResellerAdmin()
                || $actor->hasPermission('staff.view')
                || $actor->hasPermission('staff.create')
                || $actor->hasPermission('staff.edit')
                || $allowTeamView;

            if (!$canViewResellerTeam) {
                $query->where('id', $actor->id);
            }

            return $query;
        }

        if (!$actor->isOwner() && !$actor->isIspAdmin()) {
            $query->where('role', '!=', 'isp_admin');

            $canViewTeam = $actor->hasPermission('staff.view')
                || $actor->hasPermission('staff.create')
                || $actor->hasPermission('staff.edit')
                || in_array($actor->role, ['isp_manager', 'manager', 'admin'], true)
                || $allowTeamView;

            if (!$canViewTeam) {
                $query->where('id', $actor->id);
            }
        }

        return $query;
    }

    /**
     * Display Unified Employees Directory (ISP Core + Sub-ISP Staff).
     */
    public function index(Request $request): View
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalIndex($request);
        }

        $authUser = Auth::user();
        $tenant = $this->getTenant();

        $search = $request->input('search');
        $scopeFilter = $request->input('scope'); // 'all', 'isp', 'reseller'
        $selectedResellerId = $request->input('reseller_id');
        $roleFilter = $request->input('role');
        $statusFilter = $request->input('status');

        // 1. Fetch All Resellers for dropdowns
        $allResellers = TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get();

        // 2. Query Staff Users (role-scoped)
        $baseStaffQuery = $this->scopedDirectoryStaffQuery($authUser, $tenant->id);
        $query = (clone $baseStaffQuery)->with(['reseller']);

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

        // 3. Compute 6-Card Summary Metric KPIs (role-scoped)
        $totalEmployees = (clone $baseStaffQuery)->count();
        $managersCount = (clone $baseStaffQuery)->whereIn('role', ['isp_manager', 'isp_admin', 'manager', 'admin'])->count();
        $techniciansCount = (clone $baseStaffQuery)->whereIn('role', ['isp_technician', 'isp_noc', 'technician', 'reseller_technician'])->count();
        $collectorsCount = (clone $baseStaffQuery)->whereIn('role', ['isp_collector', 'collector', 'reseller_collector'])->count();
        $ispStaffCount = (clone $baseStaffQuery)->whereNull('reseller_id')->count();
        $activeStaffCount = (clone $baseStaffQuery)->where('status', 'active')->count();

        // Available dynamic RBAC roles for assignment
        TenantRole::ensureDefaultRolesForTenant($tenant->id);
        $availableRoles = TenantRole::where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->where('name', '!=', 'owner')
            ->when(!$authUser->isOwner() && !$authUser->isIspAdmin(), fn ($q) => $q->where('name', '!=', 'isp_admin'))
            ->orderBy('is_system', 'desc')
            ->get();

        $canCreateStaff = $authUser->hasPermission('staff.create');
        $canEditStaff = $authUser->hasPermission('staff.edit');
        $canExportStaff = $authUser->hasPermission('staff.export') || $canCreateStaff || $authUser->isOwner() || $authUser->isIspAdmin();
        $canPrintStaff = $authUser->hasPermission('staff.view') || $canExportStaff;

        // 2-Tier Filter Drawer State
        $activeMoreCount = (!empty($scopeFilter) ? 1 : 0) + (!empty($selectedResellerId) ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        return view('tenant.staff.index', compact(
            'tenant',
            'employees',
            'allResellers',
            'availableRoles',
            'canCreateStaff',
            'canEditStaff',
            'canExportStaff',
            'canPrintStaff',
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
    protected function scopedIspStaffQuery(User $actor, int $tenantId): Builder
    {
        $query = User::where('tenant_id', $tenantId)
            ->where('role', '!=', 'owner')
            ->whereNull('reseller_id');

        if (!$actor->isOwner() && !$actor->isIspAdmin()) {
            $query->where('role', '!=', 'isp_admin');

            $canManageIspStaff = $actor->hasPermission('staff.view')
                || $actor->hasPermission('staff.create')
                || $actor->hasPermission('staff.edit')
                || in_array($actor->role, ['isp_manager', 'manager', 'admin'], true);

            if (!$canManageIspStaff) {
                $query->where('id', $actor->id);
            }
        }

        return $query;
    }

    /**
     * Display ISP Core Operations Staff Directory (/admin/staff/isp).
     */
    public function ispStaff(Request $request): View
    {
        $authUser = Auth::user();
        if ($authUser && $authUser->isResellerUser()) {
            return $this->resellerPortalIndex($request);
        }

        $tenant = $this->getTenant();
        $search = $request->input('search');
        $department = $request->input('department'); // 'all', 'management', 'noc', 'field', 'billing'
        $roleFilter = $request->input('role');
        $shiftFilter = $request->input('shift');
        $statusFilter = $request->input('status');

        $baseQuery = $this->scopedIspStaffQuery($authUser, $tenant->id);
        $query = clone $baseQuery;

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

        // 6 KPIs for ISP Operations (role-scoped)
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
        $availableRoles = TenantRole::where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->where('name', '!=', 'owner')
            ->when(!$authUser->isOwner() && !$authUser->isIspAdmin(), fn ($q) => $q->where('name', '!=', 'isp_admin'))
            ->orderBy('is_system', 'desc')
            ->get();

        $canCreateStaff = $authUser->hasPermission('staff.create');
        $canEditStaff = $authUser->hasPermission('staff.edit');
        $canExportStaff = $authUser->hasPermission('staff.export') || $canCreateStaff || $authUser->isOwner() || $authUser->isIspAdmin();
        $canPrintStaff = $authUser->hasPermission('staff.view') || $canExportStaff;

        // 2-Tier Filter Drawer State
        $activeMoreCount = (!empty($roleFilter) ? 1 : 0) + (!empty($shiftFilter) ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        return view('tenant.staff.isp', compact(
            'tenant',
            'employees',
            'allResellers',
            'availableRoles',
            'canCreateStaff',
            'canEditStaff',
            'canExportStaff',
            'canPrintStaff',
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

    protected function scopedResellerRosterQuery(User $actor, int $tenantId): Builder
    {
        $query = User::where('tenant_id', $tenantId)
            ->where('role', '!=', 'owner')
            ->whereNotNull('reseller_id');

        if ($actor->isResellerUser()) {
            $query->where('reseller_id', (int) ($actor->reseller_id ?? 0));

            $canManageResellerTeam = $actor->isResellerAdmin()
                || $actor->hasPermission('staff.view')
                || $actor->hasPermission('staff.create')
                || $actor->hasPermission('staff.edit');

            if (!$canManageResellerTeam) {
                $query->where('id', $actor->id);
            }

            return $query;
        }

        $canViewAllResellerStaff = $actor->isOwner()
            || $actor->isIspAdmin()
            || $actor->hasPermission('resellers.view')
            || $actor->hasPermission('staff.create')
            || $actor->hasPermission('staff.edit')
            || in_array($actor->role, ['isp_manager', 'manager', 'admin'], true);

        if (!$canViewAllResellerStaff) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    /**
     * Dedicated Reseller / Sub-ISP Staff Roster View (/admin/staff/resellers).
     */
    public function resellerRoster(Request $request): View
    {
        $authUser = Auth::user();
        $tenant = $this->getTenant();
        $search = $request->input('search');
        $selectedResellerId = $request->input('reseller_id');
        $roleFilter = $request->input('role');
        $shiftFilter = $request->input('shift');
        $statusFilter = $request->input('status');

        $allResellers = TenantReseller::where('tenant_id', $tenant->id)
            ->when($authUser && $authUser->isResellerUser(), fn ($q) => $q->where('id', (int) ($authUser->reseller_id ?? 0)))
            ->orderBy('name')
            ->get();

        if ($authUser && $authUser->isResellerUser()) {
            $selectedResellerId = $authUser->reseller_id;
        }

        $baseQuery = $this->scopedResellerRosterQuery($authUser, $tenant->id);
        $query = (clone $baseQuery)->with(['reseller']);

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

        // 6 KPIs for Sub-ISP Roster (role-scoped)
        $totalResellerStaff = (clone $baseQuery)->count();
        $partnersWithStaffCount = (clone $baseQuery)->distinct('reseller_id')->count('reseller_id');
        $techniciansCount = (clone $baseQuery)->whereIn('role', ['reseller_technician', 'technician'])->count();
        $collectorsCount = (clone $baseQuery)->whereIn('role', ['reseller_collector', 'collector'])->count();
        $managersCount = (clone $baseQuery)->whereIn('role', ['reseller_manager', 'reseller_admin'])->count();
        $activeStaffCount = (clone $baseQuery)->where('status', 'active')->count();

        $canCreateStaff = $authUser->hasPermission('staff.create');
        $canEditStaff = $authUser->hasPermission('staff.edit');

        // 2-Tier Filter Drawer State
        $activeMoreCount = (!empty($roleFilter) ? 1 : 0) + (!empty($shiftFilter) ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        return view('tenant.staff.resellers', compact(
            'tenant',
            'employees',
            'allResellers',
            'canCreateStaff',
            'canEditStaff',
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
        $authUser = Auth::user();
        $tenant = $this->getTenant();
        $selectedDate = $request->input('date', Carbon::today()->toDateString());
        $search = $request->input('search');
        $scopeFilter = $request->input('scope'); // 'all', 'isp', 'reseller'
        $selectedResellerId = $request->input('reseller_id');
        $statusFilter = $request->input('status');
        $shiftFilter = $request->input('shift');

        $canManageAttendance = $authUser->hasPermission('staff.attendance_manage')
            || $authUser->hasPermission('staff.edit')
            || $authUser->isOwner()
            || $authUser->isIspAdmin()
            || $authUser->isResellerAdmin();
        $canExportAttendance = $authUser->hasPermission('staff.attendance_export') || $canManageAttendance;

        $canViewTeamAttendance = $canManageAttendance || $authUser->hasPermission('staff.attendance');
        $staffScope = $this->scopedDirectoryStaffQuery($authUser, $tenant->id, $canViewTeamAttendance);
        $scopedUserIds = (clone $staffScope)->select('id');

        $allResellers = TenantReseller::where('tenant_id', $tenant->id)
            ->when($authUser->isResellerUser(), fn ($q) => $q->where('id', (int) ($authUser->reseller_id ?? 0)))
            ->orderBy('name')
            ->get();
        $allStaff = (clone $staffScope)->orderBy('name')->get();

        if ($authUser->isResellerUser()) {
            $scopeFilter = 'reseller';
            $selectedResellerId = $authUser->reseller_id;
        }

        // Attendance Query (role-scoped)
        $attQuery = \App\Models\TenantStaffAttendance::where('tenant_id', $tenant->id)
            ->whereIn('user_id', $scopedUserIds)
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

        // 6 KPI Cards for Daily Attendance (role-scoped)
        $totalActiveStaff = (clone $staffScope)->where('status', 'active')->count();
        $todayAttQuery = \App\Models\TenantStaffAttendance::where('tenant_id', $tenant->id)
            ->whereIn('user_id', (clone $staffScope)->select('id'))
            ->whereDate('date', Carbon::today()->toDateString());
        $presentTodayCount = (clone $todayAttQuery)->whereIn('status', ['present', 'late', 'field_duty', 'half_day'])->count();
        $fieldDutyCount = (clone $todayAttQuery)->where('status', 'field_duty')->count();
        $lateArrivalsCount = (clone $todayAttQuery)->where('status', 'late')->count();
        $halfDayCount = (clone $todayAttQuery)->where('status', 'half_day')->count();
        $absentLeaveCount = (clone $todayAttQuery)->whereIn('status', ['absent', 'on_leave'])->count();

        // 2-Tier Filter Drawer State
        $activeMoreCount = (!empty($shiftFilter) ? 1 : 0) + (!empty($selectedResellerId) && !$authUser->isResellerUser() ? 1 : 0);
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
            'canManageAttendance',
            'canExportAttendance',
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

    /**
     * Mark or Update Attendance Record manually by Admin/Manager.
     */
    public function markAttendance(Request $request): JsonResponse|RedirectResponse
    {
        $authUser = Auth::user();
        $tenant = $this->getTenant();
        $canManageAttendance = $authUser->hasPermission('staff.attendance_manage')
            || $authUser->hasPermission('staff.edit')
            || $authUser->isOwner()
            || $authUser->isIspAdmin()
            || $authUser->isResellerAdmin();

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'date' => 'required|date',
            'status' => 'required|in:present,late,field_duty,on_leave,half_day,absent',
            'punch_in_time' => 'nullable|date_format:H:i',
            'punch_out_time' => 'nullable|date_format:H:i',
            'late_reason' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:255',
        ]);

        $user = $this->scopedDirectoryStaffQuery($authUser, $tenant->id, $canManageAttendance)
            ->findOrFail($validated['user_id']);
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
        $authUser = Auth::user();
        $tenant = $this->getTenant();
        $date = $request->input('date', Carbon::today()->toDateString());
        $canManageAttendance = $authUser->hasPermission('staff.attendance_manage')
            || $authUser->hasPermission('staff.edit')
            || $authUser->isOwner()
            || $authUser->isIspAdmin()
            || $authUser->isResellerAdmin();
        abort_unless($authUser->hasPermission('staff.attendance_export') || $canManageAttendance, 403);

        $canViewTeamAttendance = $canManageAttendance || $authUser->hasPermission('staff.attendance');
        $staffScope = $this->scopedDirectoryStaffQuery($authUser, $tenant->id, $canViewTeamAttendance);

        $attendances = \App\Models\TenantStaffAttendance::where('tenant_id', $tenant->id)
            ->whereIn('user_id', (clone $staffScope)->select('id'))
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
        $authUser = Auth::user();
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

        $canManageCommissions = $authUser->hasPermission('staff.commissions_manage')
            || $authUser->hasPermission('staff.edit')
            || $authUser->isOwner()
            || $authUser->isIspAdmin()
            || $authUser->isResellerAdmin();

        $allResellers = TenantReseller::where('tenant_id', $tenant->id)
            ->when($authUser->isResellerUser(), fn ($q) => $q->where('id', (int) ($authUser->reseller_id ?? 0)))
            ->orderBy('name')
            ->get();

        if ($authUser->isResellerUser()) {
            $scopeFilter = 'reseller';
            $selectedResellerId = (string) ($authUser->reseller_id ?? '');
        }

        $query = $this->scopedDirectoryStaffQuery($authUser, $tenant->id, $canManageCommissions || $authUser->hasPermission('staff.commissions'))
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

        $activeMoreCount = ($selectedResellerId !== '' && !$authUser->isResellerUser() ? 1 : 0)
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
     * Print Staff Commission Payout Statement in a new tab.
     */
    public function printCommissionStatement(Request $request, int $id): View
    {
        $authUser = Auth::user();
        $tenant = $this->getTenant();
        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $commissionRate = (float) $request->input('rate', 2.5);
        if ($commissionRate < 0 || $commissionRate > 100) {
            $commissionRate = 2.5;
        }

        $empQuery = User::where('tenant_id', $tenant->id);
        if ($authUser->isResellerUser()) {
            $empQuery->where('reseller_id', (int) $authUser->reseller_id);
        }
        $emp = $empQuery->findOrFail($id);

        $periodLabel = __('All Time');
        $paymentQuery = \App\Models\TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where('collected_by', $emp->id)
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED', 'rejected', 'REJECTED']);

        if (preg_match('/^\d{4}-(?:0[1-9]|1[0-2])$/', (string) $selectedMonth)) {
            $start = Carbon::createFromFormat('!Y-m', $selectedMonth)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $periodLabel = $start->translatedFormat('F Y');
            $paymentQuery->where(function ($q) use ($start, $end) {
                $q->whereBetween('paid_at', [$start, $end])
                  ->orWhere(function ($sub) use ($start, $end) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$start, $end]);
                  });
            });
        }

        $collectedAmount = (float) $paymentQuery->sum('amount');
        $receiptsCount = (int) $paymentQuery->count();
        $targetAmount = (float) \App\Models\TenantCustomer::where('tenant_id', $tenant->id)
            ->where('assigned_collector_id', $emp->id)
            ->whereIn('status', ['active', 'due'])
            ->sum('monthly_bill');
        $achievePct = $targetAmount > 0 ? round(($collectedAmount / $targetAmount) * 100, 1) : ($collectedAmount > 0 ? 100.0 : 0.0);
        $earnedComm = round(($collectedAmount * $commissionRate) / 100, 2);

        return view('tenant.finance.document_voucher_print', [
            'tenant' => $tenant,
            'doc' => [
                'title' => __('Commission Payout Statement') . ' - ' . $emp->name,
                'print_label' => __('Print Payout Statement'),
                'subtitle' => __('Staff Collection & Commission Statement'),
                'doc_title' => __('Commission Payout Statement'),
                'doc_no' => 'COM-' . str_replace('-', '', (string) $selectedMonth) . '-' . str_pad((string) $emp->id, 3, '0', STR_PAD_LEFT),
                'doc_sub' => __('Period:') . ' ' . $periodLabel,
                'doc_date' => now(),
                'status_label' => $achievePct >= 100 ? __('TARGET ACHIEVED') : __('IN PROGRESS'),
                'status_class' => $achievePct >= 100 ? '' : 'warn',
                'left_title' => __('Staff / Collector'),
                'left_rows' => [
                    ['label' => __('Name'), 'value' => $emp->name],
                    ['label' => __('Role'), 'value' => ucwords(str_replace('_', ' ', (string) $emp->role))],
                    ['label' => __('Phone'), 'value' => $emp->phone ?? '—', 'mono' => true],
                ],
                'right_title' => __('Performance Metrics'),
                'right_rows' => [
                    ['label' => __('Period'), 'value' => $periodLabel],
                    ['label' => __('Total Receipts'), 'value' => number_format($receiptsCount), 'mono' => true],
                    ['label' => __('Achievement'), 'value' => $achievePct . '%', 'mono' => true],
                ],
                'columns' => [
                    ['label' => '#', 'align' => 'ctr'],
                    ['label' => __('Component'), 'align' => ''],
                    ['label' => __('Rate / Count'), 'align' => 'ctr'],
                    ['label' => __('Amount'), 'align' => 'num'],
                ],
                'items' => [
                    [
                        ['value' => '1', 'align' => 'ctr'],
                        ['value' => __('Assigned Portfolio Monthly Target')],
                        ['value' => '—', 'align' => 'ctr'],
                        ['value' => $targetAmount, 'currency' => true, 'align' => 'num'],
                    ],
                    [
                        ['value' => '2', 'align' => 'ctr'],
                        ['value' => __('Verified Bill Collection (:count receipts)', ['count' => $receiptsCount])],
                        ['value' => $achievePct . '%', 'align' => 'ctr'],
                        ['value' => $collectedAmount, 'currency' => true, 'align' => 'num'],
                    ],
                    [
                        ['value' => '3', 'align' => 'ctr'],
                        ['value' => __('Earned Staff Commission')],
                        ['value' => $commissionRate . '%', 'align' => 'ctr'],
                        ['value' => $earnedComm, 'currency' => true, 'align' => 'num', 'style' => 'font-weight:700;color:#047857;'],
                    ],
                ],
                'summary_rows' => [
                    ['label' => __('Total Collected'), 'value' => $collectedAmount, 'currency' => true],
                    ['label' => __('Commission Rate'), 'value' => $commissionRate . '%'],
                    ['label' => __('Net Commission Payable'), 'value' => $earnedComm, 'currency' => true, 'total' => true],
                ],
                'signatures' => [__('Staff / Collector'), __('Accounts / HR'), __('Approved By')],
            ],
        ]);
    }

    /**
     * Store a newly onboarded employee/staff user.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalStore($request);
        }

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
        $authUser = Auth::user();
        $tenant = $this->getTenant();

        $user = $this->scopedDirectoryStaffQuery($authUser, $tenant->id)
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
        if ($this->isResellerPortal()) {
            return $this->resellerPortalUpdate($request, $id);
        }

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
        if ($this->isResellerPortal()) {
            return $this->resellerPortalToggleStatus($request, $id);
        }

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
        if ($this->isResellerPortal()) {
            return $this->resellerPortalResetPassword($request, $id);
        }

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
        if ($this->isResellerPortal()) {
            return $this->resellerPortalDestroy($request, $id);
        }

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

    private function resellerRoleRank(string $role): int
    {
        return match ($role) {
            'reseller_technician', 'reseller_collector', 'reseller_operator', 'technician', 'collector', 'operator' => 0,
            'reseller_manager', 'manager' => 1,
            'reseller_admin', 'admin' => 2,
            'reseller_owner' => 3,
            'isp_admin', 'owner', 'super_admin' => 4,
            default => PHP_INT_MAX,
        };
    }

    private function canManageResellerStaff(User $actor, User $target): bool
    {
        return $actor->id !== $target->id && $this->resellerRoleRank($actor->role) > $this->resellerRoleRank($target->role);
    }

    private function assignableResellerRoles(User $actor): array
    {
        return array_filter(
            array_slice(self::RESELLER_ROLE_LABELS, 0, 5, true),
            fn (string $role) => $this->resellerRoleRank($actor->role) > $this->resellerRoleRank($role),
            ARRAY_FILTER_USE_KEY
        );
    }

    private function resellerStaffFilters(Request $request): array
    {
        $role = $request->string('role')->toString();
        $status = $request->string('status')->toString();

        return [
            'search' => $request->string('search')->trim()->toString(),
            'roleFilter' => array_key_exists($role, self::RESELLER_ROLE_LABELS) ? $role : 'all',
            'statusFilter' => in_array($status, ['active', 'inactive'], true) ? $status : 'all',
        ];
    }

    private function resellerStaffQuery(User $actor, array $filters): Builder
    {
        ['search' => $search, 'roleFilter' => $role, 'statusFilter' => $status] = $filters;

        return User::where('tenant_id', $actor->tenant_id)
            ->where('reseller_id', $actor->reseller_id)
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('staff_id', 'like', "%{$search}%")
                    ->orWhere('designation', 'like', "%{$search}%");
            }))
            ->when($role !== 'all', fn ($query) => $query->where('role', $role))
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->orderBy('name')
            ->orderBy('id');
    }

    private function resellerPortalIndex(Request $request): View
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        $resellerId = $reseller->id;
        $tenantId = $tenant->id;

        $filters = $this->resellerStaffFilters($request);
        $perPage = $request->integer('per_page', 20);
        $pageSizes = [10, 15, 20, 30, 50, 100, 250, 500];
        if (!in_array($perPage, $pageSizes, true)) {
            $perPage = 20;
        }

        $query = $this->resellerStaffQuery($authUser, $filters);
        if (Schema::hasColumn('tenant_customers', 'assigned_collector_id')) {
            $query->withCount(['assignedCustomers as assigned_customers_count' => fn ($q) => $q
                ->where('tenant_id', $tenantId)->where('reseller_id', $resellerId)]);
        }
        $staffMembers = $query->paginate($perPage)->withQueryString();
        $roleLabels = self::RESELLER_ROLE_LABELS;
        $assignableRoles = $this->assignableResellerRoles($authUser);
        $manageableIds = $staffMembers->getCollection()->filter(fn (User $staff) => $this->canManageResellerStaff($authUser, $staff))->modelKeys();
        $canCreateStaff = $authUser->hasPermission('staff.create') && !empty($assignableRoles);
        $canEditStaff = $authUser->hasPermission('staff.edit');
        $canExportStaff = $authUser->hasPermission('staff.export') || $authUser->hasPermission('staff.create') || $authUser->isResellerAdmin();
        $canPrintStaff = $authUser->hasPermission('staff.view') || $authUser->hasPermission('staff.export') || $authUser->isResellerAdmin();

        $baseStaffQuery = User::where('tenant_id', $tenantId)->where('reseller_id', $resellerId);
        $payments = TenantCustomerPayment::where('tenant_id', $tenantId);
        if (Schema::hasColumn('tenant_customer_payments', 'reseller_id')) {
            $payments->where('reseller_id', $resellerId);
        } else {
            $payments->whereHas('customer', fn ($q) => $q->where('tenant_id', $tenantId)->where('reseller_id', $resellerId));
        }
        $currentMonthCollections = (float) $payments->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->sum('amount');

        $stats = [
            'total_staff' => (clone $baseStaffQuery)->count(),
            'active_staff' => (clone $baseStaffQuery)->where('status', 'active')->count(),
            'technicians_count' => (clone $baseStaffQuery)->whereIn('role', ['reseller_technician', 'technician'])->count(),
            'collectors_count' => (clone $baseStaffQuery)->whereIn('role', ['reseller_collector', 'collector'])->count(),
            'total_customers' => TenantCustomer::where('tenant_id', $tenantId)->where('reseller_id', $resellerId)->count(),
            'monthly_collections' => $currentMonthCollections,
            'total_collected_amount' => $currentMonthCollections,
        ];

        $employees = $staffMembers;
        $totalEmployees = (int) ($stats['total_staff'] ?? 0);
        $managersCount = (clone $baseStaffQuery)->whereIn('role', ['manager', 'reseller_manager', 'admin'])->count();
        $techniciansCount = (int) ($stats['technicians_count'] ?? 0);
        $collectorsCount = (int) ($stats['collectors_count'] ?? 0);
        $ispStaffCount = 0;
        $activeStaffCount = (int) ($stats['active_staff'] ?? 0);
        $allResellers = collect([$reseller]);
        $availableRoles = TenantRole::where('tenant_id', $tenantId)->orderBy('name')->get();
        $scopeFilter = 'reseller';
        $selectedResellerId = $resellerId;
        $roleFilter = $request->input('role', '');
        $statusFilter = $request->input('status', '');
        $search = $request->input('search', '');
        $activeMoreCount = 0;
        $isMoreOpen = false;
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.staff.index', compact(
            'authUser',
            'reseller',
            'allResellers',
            'selectedResellerId',
            'tenant',
            'employees',
            'staffMembers',
            'stats',
            'totalEmployees',
            'managersCount',
            'techniciansCount',
            'collectorsCount',
            'ispStaffCount',
            'activeStaffCount',
            'availableRoles',
            'scopeFilter',
            'roleFilter',
            'statusFilter',
            'search',
            'activeMoreCount',
            'isMoreOpen',
            'currencySymbol',
            'perPage',
            'pageSizes',
            'roleLabels',
            'assignableRoles',
            'manageableIds',
            'canCreateStaff',
            'canEditStaff',
            'canExportStaff',
            'canPrintStaff'
        ) + $filters);
    }

    private function resellerPortalStore(Request $request): RedirectResponse|JsonResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:25'],
            'role' => ['required', 'string', Rule::in(array_keys($this->assignableResellerRoles($authUser)))],
            'password' => ['required', 'string', 'min:6'],
            'designation' => ['nullable', 'string', 'max:100'],
            'salary_amount' => ['nullable', 'numeric', 'min:0'],
            'collection_commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        DB::beginTransaction();
        try {
            $prefix = substr(strtoupper($reseller->prefix ?? substr($reseller->code ?? 'P', 0, 3)), 0, 5);

            $user = User::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $reseller->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'mobile' => $validated['phone'],
                'role' => $validated['role'],
                'password' => Hash::make($validated['password']),
                'designation' => $validated['designation'] ?? (self::RESELLER_ROLE_LABELS[$validated['role']] ?? $validated['role']),
                'salary_amount' => $validated['salary_amount'] ?? 0,
                'collection_commission_rate' => $validated['collection_commission_rate'] ?? 0,
                'address' => $validated['address'] ?? null,
                'status' => $validated['status'] ?? 'active',
                'email_verified_at' => now(),
            ]);

            $user->update(['staff_id' => 'STF-' . $prefix . '-' . str_pad((string) $user->id, 3, '0', STR_PAD_LEFT)]);

            try {
                TenantActivityLog::create([
                    'tenant_id' => $tenant->id,
                    'actor_type' => 'reseller',
                    'actor_id' => $authUser->id,
                    'actor_name' => $authUser->name ?? ($reseller->name ?? 'Reseller Partner'),
                    'event_type' => 'staff_created',
                    'description' => "Partner '{$reseller->name}' onboarded employee '{$user->name}' ({$user->staff_id}) as {$user->designation}",
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            } catch (\Throwable $e) {
                // Ignore
            }

            DB::commit();

            $msg = "স্টাফ সদস্য '{$user->name}' ({$user->staff_id}) সফলভাবে তৈরি করা হয়েছে।";
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $msg, 'user' => $user]);
            }

            return redirect()->route('tenant.staff.index')->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'স্টাফ তৈরি করতে সমস্যা হয়েছে: ' . $e->getMessage()], 500);
            }
            return back()->withInput()->with('error', 'স্টাফ তৈরি করতে সমস্যা হয়েছে: ' . $e->getMessage());
        }
    }

    private function resellerPortalUpdate(Request $request, int $id): RedirectResponse|JsonResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();

        $user = User::where('tenant_id', $tenant->id)->where('reseller_id', $reseller->id)->findOrFail($id);
        abort_unless($this->canManageResellerStaff($authUser, $user), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'string', 'max:25'],
            'role' => ['required', 'string', Rule::in(array_merge([$user->role], array_keys($this->assignableResellerRoles($authUser))))],
            'designation' => ['nullable', 'string', 'max:100'],
            'salary_amount' => ['nullable', 'numeric', 'min:0'],
            'collection_commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        DB::beginTransaction();
        try {
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'mobile' => $validated['phone'],
                'role' => $validated['role'],
                'designation' => $validated['designation'] ?? (self::RESELLER_ROLE_LABELS[$validated['role']] ?? $validated['role']),
                'salary_amount' => $validated['salary_amount'] ?? $user->salary_amount,
                'collection_commission_rate' => $validated['collection_commission_rate'] ?? $user->collection_commission_rate,
                'address' => $validated['address'] ?? $user->address,
                'status' => $validated['status'] ?? $user->status,
            ]);

            try {
                TenantActivityLog::create([
                    'tenant_id' => $tenant->id,
                    'actor_type' => 'reseller',
                    'actor_id' => $authUser->id,
                    'actor_name' => $authUser->name ?? ($reseller->name ?? 'Reseller Partner'),
                    'event_type' => 'staff_updated',
                    'description' => "Partner '{$reseller->name}' updated employee profile '{$user->name}'",
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            } catch (\Throwable $e) {
                // Ignore
            }

            DB::commit();

            $msg = "স্টাফ সদস্য '{$user->name}' সফলভাবে আপডেট করা হয়েছে।";
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $msg, 'user' => $user]);
            }

            return redirect()->route('tenant.staff.index')->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'আপডেট করতে সমস্যা হয়েছে: ' . $e->getMessage()], 500);
            }
            return back()->withInput()->with('error', 'আপডেট করতে সমস্যা হয়েছে: ' . $e->getMessage());
        }
    }

    private function resellerPortalDestroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();

        $user = User::where('tenant_id', $tenant->id)->where('reseller_id', $reseller->id)->findOrFail($id);
        abort_unless($this->canManageResellerStaff($authUser, $user), 403);

        $userName = $user->name;
        $user->delete();

        $msg = "স্টাফ সদস্য '{$userName}' মুছে ফেলা হয়েছে।";
        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->route('tenant.staff.index')->with('success', $msg);
    }

    private function resellerPortalToggleStatus(Request $request, int $id): JsonResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();

        $user = User::where('tenant_id', $tenant->id)->where('reseller_id', $reseller->id)->findOrFail($id);
        abort_unless($this->canManageResellerStaff($authUser, $user), 403);

        $user->status = ($user->status === 'active') ? 'inactive' : 'active';
        $user->save();

        $stateText = ($user->status === 'active') ? 'enabled' : 'disabled';

        return response()->json([
            'success' => true,
            'is_active' => ($user->status === 'active'),
            'status' => $user->status,
            'message' => "Staff member '{$user->name}' is now {$stateText}.",
        ]);
    }

    private function resellerPortalResetPassword(Request $request, int $id): JsonResponse
    {
        [$actor, $reseller] = $this->getResellerData();

        $target = User::where('tenant_id', $reseller->tenant_id)->where('reseller_id', $reseller->id)->findOrFail($id);
        abort_unless($this->canManageResellerStaff($actor, $target), 403);

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), function ($attribute, $value, $fail) {
                if (is_string($value) && strlen($value) > 72) {
                    $fail(__('The new password must be 72 bytes or fewer.'));
                }
            }],
        ]);

        DB::transaction(function () use ($actor, $reseller, $target, $validated, $request) {
            $accounts = User::where('tenant_id', $reseller->tenant_id)->where('reseller_id', $reseller->id)
                ->whereIn('id', [$actor->id, $target->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $currentActor = $accounts->get($actor->id);
            $currentTarget = $accounts->get($target->id);
            abort_unless($currentActor && $currentActor->status === 'active' && $currentActor->isResellerAdmin(), 403);
            abort_unless($currentTarget, 404);
            abort_unless($this->canManageResellerStaff($currentActor, $currentTarget), 403);

            if (!Hash::check($validated['current_password'], $currentActor->password)) {
                throw ValidationException::withMessages(['current_password' => __('The current password is incorrect.')]);
            }
            if (Hash::check($validated['password'], $currentTarget->password)) {
                throw ValidationException::withMessages(['password' => __('Choose a different password for this staff member.')]);
            }

            $currentTarget->forceFill([
                'password' => Hash::make($validated['password']),
                'remember_token' => Str::random(60),
            ])->save();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                    ->where('user_id', $currentTarget->id)->delete();
            }

            TenantActivityLog::create([
                'tenant_id' => $reseller->tenant_id,
                'actor_type' => 'reseller',
                'actor_id' => $currentActor->id,
                'actor_name' => $currentActor->name,
                'event_type' => 'staff_password_reset',
                'description' => "Password reset for staff account #{$currentTarget->id}.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return response()->json(['message' => __('Staff password reset successfully.')]);
    }

    protected function ispExportStaffQuery(User $actor, int $tenantId, Request $request): Builder
    {
        $search = trim((string) $request->input('search', ''));
        $scopeFilter = $request->input('scope');
        $selectedResellerId = $request->input('reseller_id');
        $roleFilter = $request->input('role');
        $statusFilter = $request->input('status');

        return $this->scopedDirectoryStaffQuery($actor, $tenantId)
            ->with(['reseller'])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('staff_id', 'like', "%{$search}%")
                    ->orWhere('designation', 'like', "%{$search}%");
            }))
            ->when($scopeFilter === 'isp', fn ($q) => $q->whereNull('reseller_id'))
            ->when($scopeFilter === 'reseller', fn ($q) => $q->whereNotNull('reseller_id'))
            ->when($selectedResellerId, fn ($q) => $q->where('reseller_id', $selectedResellerId))
            ->when($roleFilter, fn ($q) => $q->where('role', $roleFilter))
            ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter))
            ->latest('id');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        if ($this->isResellerPortal()) {
            [$authUser, $reseller, $tenant] = $this->getResellerData();
            abort_unless($authUser->hasPermission('staff.export') || $authUser->hasPermission('staff.create') || $authUser->isResellerAdmin(), 403);
            $fileName = 'reseller_staff_' . date('Ymd_His') . '.csv';
            $staff = $this->resellerStaffQuery($authUser, $this->resellerStaffFilters($request))->cursor();
        } else {
            $authUser = Auth::user();
            $tenant = $this->getTenant();
            abort_unless($authUser && ($authUser->hasPermission('staff.export') || $authUser->hasPermission('staff.create') || $authUser->isOwner() || $authUser->isIspAdmin()), 403);
            $fileName = 'isp_staff_' . date('Ymd_His') . '.csv';
            $staff = $this->ispExportStaffQuery($authUser, $tenant->id, $request)->cursor();
        }

        return response()->streamDownload(function () use ($staff) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['#', 'Staff ID', 'Name', 'Role', 'Designation', 'Phone', 'Email', 'Salary', 'Status', 'Joined Date'], escape: '');

            foreach ($staff as $index => $s) {
                $row = [
                    $index + 1,
                    $s->staff_id ?: ('ID-' . $s->id),
                    $s->name,
                    ucwords(str_replace(['reseller_', '_'], ['', ' '], $s->role)),
                    $s->designation ?: 'Staff',
                    $s->phone ?: $s->mobile,
                    $s->email,
                    $s->salary_amount,
                    strtoupper($s->status),
                    optional($s->created_at)->format('Y-m-d') ?? '',
                ];
                $row = array_map(fn ($value) => is_string($value) && preg_match('/^(?:\s*[=+@-]|[\t\r\n])/', $value) ? "'" . $value : $value, $row);
                fputcsv($handle, $row, escape: '');
            }
            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    public function printReport(Request $request): View
    {
        if ($this->isResellerPortal()) {
            [$authUser, $reseller, $tenant] = $this->getResellerData();
            abort_unless($authUser->hasPermission('staff.view') || $authUser->hasPermission('staff.export') || $authUser->isResellerAdmin(), 403);
            $staff = $this->resellerStaffQuery($authUser, $this->resellerStaffFilters($request))->get();
        } else {
            $authUser = Auth::user();
            $tenant = $this->getTenant();
            $reseller = null;
            abort_unless($authUser && ($authUser->hasPermission('staff.view') || $authUser->hasPermission('staff.export') || $authUser->isOwner() || $authUser->isIspAdmin()), 403);
            $staff = $this->ispExportStaffQuery($authUser, $tenant->id, $request)->get();
        }

        return view('tenant.staff.print', compact('authUser', 'reseller', 'tenant', 'staff') + ['roleLabels' => self::RESELLER_ROLE_LABELS]);
    }
}
