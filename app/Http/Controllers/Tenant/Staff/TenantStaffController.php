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
use Illuminate\Support\Facades\Storage;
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
            'department_id' => ['nullable', 'integer', Rule::exists('support_departments', 'id')],
            'shift' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'father_name' => 'nullable|string|max:191',
            'mother_name' => 'nullable|string|max:191',
            'date_of_birth' => 'nullable|date',
            'nid_number' => 'nullable|string|max:50',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'password' => 'required|string|min:8|max:100',
        ]);

        // If reseller role, ensure reseller_id is present
        if (str_starts_with($validated['role'], 'reseller_') && empty($validated['reseller_id'])) {
            return back()->withErrors(['reseller_id' => __('Please select a Sub-ISP Partner for reseller staff role.')])->withInput();
        }

        $staffId = User::generateNextStaffId($tenant->id);
        $avatarPath = $request->hasFile('avatar')
            ? $request->file('avatar')->store('avatars', 'public')
            : null;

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
            'father_name' => $validated['father_name'] ?? null,
            'mother_name' => $validated['mother_name'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'nid_number' => $validated['nid_number'] ?? null,
            'avatar' => $avatarPath,
            'status' => 'active',
            'password' => Hash::make($validated['password']),
        ]);

        try {
            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => User::class,
                'actor_id' => Auth::id(),
                'actor_name' => Auth::user()?->name ?? __('Admin'),
                'event_type' => 'STAFF_CREATED',
                'description' => __('Created staff member :name (:staff_id).', ['name' => $user->name, 'staff_id' => $staffId]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['staff_user_id' => $user->id, 'role' => $user->role, 'reseller_id' => $user->reseller_id],
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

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
                    'father_name' => $user->father_name,
                    'mother_name' => $user->mother_name,
                    'date_of_birth' => $user->date_of_birth?->format('Y-m-d'),
                    'nid_number' => $user->nid_number,
                    'avatar_url' => $user->avatar_url,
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
            'department_id' => ['nullable', 'integer', Rule::exists('support_departments', 'id')],
            'shift' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'father_name' => 'nullable|string|max:191',
            'mother_name' => 'nullable|string|max:191',
            'date_of_birth' => 'nullable|date',
            'nid_number' => 'nullable|string|max:50',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'password' => 'nullable|string|min:8|max:100',
        ]);

        if (str_starts_with($validated['role'], 'reseller_') && empty($validated['reseller_id'])) {
            return back()->withErrors(['reseller_id' => __('Please select a Sub-ISP Partner for reseller staff role.')])->withInput();
        }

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
        $user->department_id = $validated['department_id'] ?? $user->department_id;
        $user->shift = $validated['shift'] ?? $user->shift;
        $user->address = $validated['address'] ?? $user->address;
        $user->father_name = $validated['father_name'] ?? $user->father_name;
        $user->mother_name = $validated['mother_name'] ?? $user->mother_name;
        $user->date_of_birth = $validated['date_of_birth'] ?? $user->date_of_birth;
        $user->nid_number = $validated['nid_number'] ?? $user->nid_number;

        if ($request->hasFile('avatar')) {
            $oldAvatar = $user->avatar;
            $user->avatar = $request->file('avatar')->store('avatars', 'public');
            if ($oldAvatar && !str_starts_with($oldAvatar, 'http://') && !str_starts_with($oldAvatar, 'https://')) {
                Storage::disk('public')->delete($oldAvatar);
            }
        }

        if ($passwordChanged) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        try {
            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => User::class,
                'actor_id' => Auth::id(),
                'actor_name' => Auth::user()?->name ?? __('Admin'),
                'event_type' => 'STAFF_UPDATED',
                'description' => __('Updated staff member :name (:staff_id).', ['name' => $user->name, 'staff_id' => $user->staff_id]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['staff_user_id' => $user->id, 'role' => $user->role, 'reseller_id' => $user->reseller_id],
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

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
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->where('tenant_id', $tenant->id)],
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
