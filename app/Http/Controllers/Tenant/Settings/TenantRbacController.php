<?php

namespace App\Http\Controllers\Tenant\Settings;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesActiveTenant;
use App\Models\TenantActivityLog;
use App\Models\TenantRole;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantRbacController extends Controller
{
    use ResolvesActiveTenant;

    protected function authorizeRbacAccess(): void
    {
        if (!Auth::user()?->hasPermission('settings.rbac')) {
            abort(403, __('Unauthorized action. Missing permission: settings.rbac'));
        }
    }

    /**
     * Display Role-Based Access Control (RBAC) Dashboard & Matrix
     */
    public function index(Request $request): View
    {
        $this->authorizeRbacAccess();
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        // Auto-seed default standard ISP roles if none exist for this tenant
        $this->ensureDefaultRolesExist($tenantId);

        $search = $request->input('search');
        $typeFilter = $request->input('type'); // 'all', 'system', 'custom'
        $statusFilter = $request->input('status'); // 'all', 'active', 'disabled'
        $scopeFilter = $request->input('scope', 'all'); // 'all', 'customers', 'network', 'billing', 'support', 'settings'
        $perPage = (int)$request->input('per_page', 20);
        if (!in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        // Active more filters counter for 2-Tier Filter System
        $activeMoreCount = 0;
        if ($scopeFilter !== 'all' && !empty($scopeFilter)) $activeMoreCount++;
        $isMoreOpen = $activeMoreCount > 0;

        $query = TenantRole::where('tenant_id', $tenantId);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('display_name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($typeFilter === 'system') {
            $query->where('is_system', true);
        } elseif ($typeFilter === 'custom') {
            $query->where('is_system', false);
        }

        if ($statusFilter && $statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if ($scopeFilter && $scopeFilter !== 'all') {
            $query->where(function ($q) use ($scopeFilter) {
                $q->where('name', 'isp_admin')
                  ->orWhere('permissions', 'like', "%\"{$scopeFilter}.%");
            });
        }

        $roles = $query->orderBy('is_system', 'desc')->orderBy('id', 'asc')->paginate($perPage)->withQueryString();

        // 6 Summary Metric Cards (AGENTS.md Rule 2.B)
        $allRoles = TenantRole::where('tenant_id', $tenantId)->get();
        $totalRoles = $allRoles->count();
        $systemRolesCount = $allRoles->where('is_system', true)->count();
        $customRolesCount = $allRoles->where('is_system', false)->count();
        
        $assignedStaffCount = User::where('tenant_id', $tenantId)
            ->where('role', '!=', 'owner')
            ->count();

        $permissionCatalog = TenantRole::getPermissionCatalog();
        $totalPermissions = 0;
        foreach ($permissionCatalog as $group) {
            $totalPermissions += count($group['permissions']);
        }

        $activeRolesCount = $allRoles->where('status', 'active')->count();

        $stats = [
            'total_roles' => $totalRoles,
            'system_roles' => $systemRolesCount,
            'custom_roles' => $customRolesCount,
            'assigned_staff' => $assignedStaffCount,
            'total_permissions' => $totalPermissions,
            'active_roles' => $activeRolesCount,
        ];

        return view('tenant.settings.rbac', compact(
            'tenant',
            'currencySymbol',
            'roles',
            'permissionCatalog',
            'stats',
            'search',
            'typeFilter',
            'statusFilter',
            'scopeFilter',
            'perPage',
            'activeMoreCount',
            'isMoreOpen'
        ));
    }

    /**
     * Display Master System Permissions Directory
     */
    public function permissionsIndex(Request $request): View
    {
        $this->authorizeRbacAccess();
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        TenantRole::ensureDefaultRolesForTenant($tenantId);

        $search = trim((string) $request->input('search', ''));
        $moduleFilter = (string) $request->input('module', 'all');
        $scopeFilter = (string) $request->input('scope', 'all');
        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $catalog = TenantRole::getPermissionCatalog();
        $allRoles = TenantRole::where('tenant_id', $tenantId)->get();
        $allEntries = collect(TenantRole::permissionMetadata())->map(function (array $item) use ($allRoles) {
            $rolesWithPerm = $allRoles->filter(function (TenantRole $role) use ($item) {
                return $role->name === 'isp_admin' || in_array($item['key'], $role->permissions ?? [], true);
            });
            $item['roles_count'] = $rolesWithPerm->count();
            $item['role_names'] = $rolesWithPerm->pluck('display_name')->values()->all();
            return $item;
        });

        $filtered = $allEntries->filter(function (array $item) use ($search, $moduleFilter, $scopeFilter) {
            if ($moduleFilter !== 'all' && $moduleFilter !== '' && $item['module'] !== $moduleFilter) {
                return false;
            }
            if ($scopeFilter !== 'all' && $scopeFilter !== '' && $item['scope'] !== $scopeFilter) {
                return false;
            }
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower($item['key'] . ' ' . $item['description'] . ' ' . __($item['description']) . ' ' . $item['module'] . ' ' . __($item['module']));
                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }
            return true;
        })->values();

        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $permissions = new LengthAwarePaginator(
            $filtered->forPage($currentPage, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $modules = array_keys($catalog);
        $scopes = $allEntries->pluck('scope')->unique()->values()->all();
        $assignedKeys = $allRoles->flatMap(fn (TenantRole $r) => $r->name === 'isp_admin' ? TenantRole::allPermissionKeys() : ($r->permissions ?? []))->unique()->count();

        $stats = [
            'total_permissions' => $allEntries->count(),
            'total_modules' => count($modules),
            'active_roles' => $allRoles->where('status', 'active')->count(),
            'assigned_permissions' => $assignedKeys,
            'system_roles' => $allRoles->where('is_system', true)->count(),
            'custom_roles' => $allRoles->where('is_system', false)->count(),
        ];

        return view('tenant.settings.permissions', compact(
            'tenant',
            'currencySymbol',
            'permissions',
            'modules',
            'scopes',
            'stats',
            'search',
            'moduleFilter',
            'scopeFilter',
            'perPage'
        ));
    }

    /**
     * Display Dedicated Role-Permission Assignment Matrix Page
     */
    public function assignments(Request $request): View
    {
        $this->authorizeRbacAccess();
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        TenantRole::ensureDefaultRolesForTenant($tenantId);

        $roles = TenantRole::where('tenant_id', $tenantId)
            ->orderBy('is_system', 'desc')
            ->orderBy('id', 'asc')
            ->get();

        $selectedRoleId = (int) $request->input('role_id', 0);
        $selectedRole = $selectedRoleId > 0
            ? $roles->firstWhere('id', $selectedRoleId)
            : ($roles->firstWhere('name', 'isp_manager') ?? $roles->first());

        if (!$selectedRole && $roles->isNotEmpty()) {
            $selectedRole = $roles->first();
        }

        $permissionCatalog = TenantRole::getPermissionCatalog();
        $allKeys = TenantRole::allPermissionKeys();
        $selectedPermissions = $selectedRole
            ? ($selectedRole->name === 'isp_admin' ? $allKeys : ($selectedRole->permissions ?? []))
            : [];

        $selectedRoleStaffCount = $selectedRole
            ? User::where('tenant_id', $tenantId)->where('role', $selectedRole->name)->count()
            : 0;

        $stats = [
            'total_roles' => $roles->count(),
            'active_roles' => $roles->where('status', 'active')->count(),
            'total_catalog_permissions' => count($allKeys),
            'selected_permissions' => count($selectedPermissions),
            'selected_staff' => $selectedRoleStaffCount,
            'custom_roles' => $roles->where('is_system', false)->count(),
        ];

        return view('tenant.settings.rbac_assignments', compact(
            'tenant',
            'currencySymbol',
            'roles',
            'selectedRole',
            'permissionCatalog',
            'selectedPermissions',
            'stats'
        ));
    }

    /**
     * Save Role-Permission Assignments for a specific role
     */
    public function updateAssignments(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $this->authorizeRbacAccess();
        $tenant = $this->getTenant();
        $role = TenantRole::where('tenant_id', $tenant->id)->findOrFail($id);

        if ($role->name === 'isp_admin') {
            $msg = __('Primary ISP Super Admin role always retains full system permissions and cannot be altered.');
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            return redirect()->route('tenant.settings.rbac.assignments', ['role_id' => $role->id])->with('error', $msg);
        }

        $allowedPermissionKeys = TenantRole::allPermissionKeys();

        $validated = $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in($allowedPermissionKeys)],
        ]);

        $newPermissions = array_values(array_unique($validated['permissions'] ?? []));
        $role->update(['permissions' => $newPermissions]);
        TenantRole::clearPermissionCache();

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => Auth::id() ?? 1,
            'actor_name' => Auth::user()?->name ?? __('Admin'),
            'event_type' => 'RBAC_PERMISSIONS_ASSIGNED',
            'description' => __('Updated permission assignments for role \':display_name\' (:name): :count permissions enabled.', [
                'display_name' => $role->display_name,
                'name' => $role->name,
                'count' => count($newPermissions),
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $msg = __('Permissions for \':name\' updated successfully (:count enabled).', [
            'name' => __($role->display_name),
            'count' => count($newPermissions),
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg, 'permissions' => $newPermissions]);
        }

        return redirect()->route('tenant.settings.rbac.assignments', ['role_id' => $role->id])->with('success', $msg);
    }

    /**
     * Display standalone dedicated page to create a new role
     */
    public function create(Request $request): View
    {
        $this->authorizeRbacAccess();
        $tenant = $this->getTenant();
        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $permissionCatalog = TenantRole::getPermissionCatalog();

        $totalPermissions = 0;
        foreach ($permissionCatalog as $group) {
            $totalPermissions += count($group['permissions']);
        }

        return view('tenant.settings.rbac_create', compact(
            'tenant',
            'currencySymbol',
            'permissionCatalog',
            'totalPermissions'
        ));
    }

    /**
     * Display standalone dedicated page to edit an existing role
     */
    public function edit($id): View
    {
        $this->authorizeRbacAccess();
        $tenant = $this->getTenant();
        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $role = TenantRole::where('tenant_id', $tenant->id)->findOrFail($id);
        $permissionCatalog = TenantRole::getPermissionCatalog();

        $totalPermissions = 0;
        foreach ($permissionCatalog as $group) {
            $totalPermissions += count($group['permissions']);
        }

        $assignedStaff = User::where('tenant_id', $tenant->id)
            ->where('role', $role->name)
            ->select('id', 'name', 'email', 'phone', 'mobile', 'staff_id', 'designation', 'status')
            ->get();

        return view('tenant.settings.rbac_edit', compact(
            'tenant',
            'currencySymbol',
            'role',
            'permissionCatalog',
            'totalPermissions',
            'assignedStaff'
        ));
    }

    /**
     * Store a newly created custom role
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeRbacAccess();
        $tenant = $this->getTenant();
        $allowedPermissionKeys = TenantRole::allPermissionKeys();

        $request->validate([
            'display_name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'color' => 'required|string|in:purple,blue,indigo,emerald,amber,cyan,rose,sky,slate',
            'icon' => 'nullable|string|max:50',
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in($allowedPermissionKeys)],
            'status' => 'required|in:active,disabled',
        ]);

        $baseSlug = Str::slug($request->display_name, '_');
        if (empty($baseSlug) || in_array($baseSlug, ['owner', 'isp_admin'], true)) {
            $baseSlug = ($baseSlug ?: 'custom_role') . '_custom';
        }
        $slug = $baseSlug;
        $counter = 1;
        while (TenantRole::where('tenant_id', $tenant->id)->where('name', $slug)->exists()) {
            $slug = "{$baseSlug}_{$counter}";
            $counter++;
        }

        $permissions = array_values(array_unique($request->input('permissions', [])));

        $role = TenantRole::create([
            'tenant_id' => $tenant->id,
            'name' => $slug,
            'display_name' => $request->display_name,
            'description' => $request->description,
            'color' => $request->color,
            'icon' => $request->icon ?: 'fa-shield-halved',
            'is_system' => false,
            'permissions' => $permissions,
            'status' => $request->status,
        ]);

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => Auth::id() ?? 1,
            'actor_name' => Auth::user()?->name ?? __('Admin'),
            'event_type' => 'RBAC_ROLE_CREATED',
            'description' => __('Created custom RBAC role \':display_name\' (:name) with :count permissions.', [
                'display_name' => $role->display_name,
                'name' => $role->name,
                'count' => count($role->permissions ?? []),
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('tenant.settings.rbac')->with('success', __('Role \':name\' created successfully.', ['name' => __($role->display_name)]));
    }

    /**
     * Fetch Single Role details for AJAX Modal / Edit
     */
    public function show($id): JsonResponse
    {
        $this->authorizeRbacAccess();
        $tenant = $this->getTenant();
        $role = TenantRole::where('tenant_id', $tenant->id)->findOrFail($id);

        $assignedStaff = User::where('tenant_id', $tenant->id)
            ->where('role', $role->name)
            ->select('id', 'name', 'email', 'phone', 'mobile', 'staff_id', 'designation', 'status')
            ->get();

        $badge = $role->badge;
        $badge['label'] = __($badge['label']);

        return response()->json([
            'success' => true,
            'role' => $role,
            'assigned_staff' => $assignedStaff,
            'badge' => $badge,
        ]);
    }

    /**
     * Update an existing role and its permissions
     */
    public function update(Request $request, $id): RedirectResponse
    {
        $this->authorizeRbacAccess();
        $tenant = $this->getTenant();
        $role = TenantRole::where('tenant_id', $tenant->id)->findOrFail($id);

        if ($role->name === 'isp_admin') {
            return back()->with('error', __('Primary ISP Super Admin role cannot be modified or disabled.'));
        }

        $allowedPermissionKeys = TenantRole::allPermissionKeys();

        $request->validate([
            'display_name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'color' => 'required|string|in:purple,blue,indigo,emerald,amber,cyan,rose,sky,slate',
            'icon' => 'nullable|string|max:50',
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in($allowedPermissionKeys)],
            'status' => 'required|in:active,disabled',
        ]);

        $permissions = $request->has('permissions')
            ? array_values(array_unique($request->input('permissions', [])))
            : ($role->permissions ?? []);

        $role->update([
            'display_name' => $request->display_name,
            'description' => $request->description,
            'color' => $request->color,
            'icon' => $request->icon ?: $role->icon,
            'permissions' => $permissions,
            'status' => $request->status,
        ]);

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => Auth::id() ?? 1,
            'actor_name' => Auth::user()?->name ?? __('Admin'),
            'event_type' => 'RBAC_ROLE_UPDATED',
            'description' => __('Updated RBAC role \':display_name\' (:name) permissions matrix (:count capabilities).', [
                'display_name' => $role->display_name,
                'name' => $role->name,
                'count' => count($role->permissions ?? []),
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('tenant.settings.rbac')->with('success', __('Role \':name\' updated successfully.', ['name' => __($role->display_name)]));
    }

    /**
     * Clone an existing role into a new custom role
     */
    public function cloneRole(Request $request, $id): RedirectResponse
    {
        $this->authorizeRbacAccess();
        $tenant = $this->getTenant();
        $sourceRole = TenantRole::where('tenant_id', $tenant->id)->findOrFail($id);

        $newName = __(':name (Copy)', ['name' => __($sourceRole->display_name)]);
        $baseSlug = Str::slug($sourceRole->name . '_copy', '_');
        $slug = $baseSlug;
        $counter = 1;
        while (TenantRole::where('tenant_id', $tenant->id)->where('name', $slug)->exists()) {
            $slug = "{$baseSlug}_{$counter}";
            $counter++;
        }

        $cloned = TenantRole::create([
            'tenant_id' => $tenant->id,
            'name' => $slug,
            'display_name' => $newName,
            'description' => trim(__('Cloned from \':name\'.', ['name' => __($sourceRole->display_name)]) . ($sourceRole->description ? ' ' . __($sourceRole->description) : '')),
            'color' => $sourceRole->color,
            'icon' => $sourceRole->icon,
            'is_system' => false,
            'permissions' => $sourceRole->permissions ?? [],
            'status' => 'active',
        ]);

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => Auth::id() ?? 1,
            'actor_name' => Auth::user()?->name ?? __('Admin'),
            'event_type' => 'RBAC_ROLE_CLONED',
            'description' => __('Cloned RBAC role \':source\' into \':target\'.', [
                'source' => $sourceRole->display_name,
                'target' => $cloned->display_name,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', __('Role \':source\' successfully duplicated as \':target\'.', [
            'source' => __($sourceRole->display_name),
            'target' => $cloned->display_name,
        ]));
    }

    /**
     * Toggle Role Active Status (AGENTS.md Section 5 Standard)
     */
    public function toggleStatus(Request $request, $id)
    {
        $this->authorizeRbacAccess();
        $tenant = $this->getTenant();
        $role = TenantRole::where('tenant_id', $tenant->id)->findOrFail($id);

        if ($role->is_system && $role->name === 'isp_admin') {
            if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
                return response()->json([
                    'success' => false,
                    'message' => __('The ISP Super Admin system role cannot be disabled.'),
                ], 422);
            }
            return back()->with('error', __('The ISP Super Admin system role cannot be disabled.'));
        }

        $role->status = $role->status === 'active' ? 'disabled' : 'active';
        $role->save();

        $logMessage = $role->status === 'active'
            ? __('Role \':name\' is now enabled.', ['name' => __($role->display_name)])
            : __('Role \':name\' is now disabled.', ['name' => __($role->display_name)]);

        $flashMessage = $role->status === 'active'
            ? __('Role \':name\' has been enabled successfully.', ['name' => __($role->display_name)])
            : __('Role \':name\' has been disabled successfully.', ['name' => __($role->display_name)]);

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => Auth::id() ?? 1,
            'actor_name' => Auth::user()?->name ?? __('Admin'),
            'event_type' => 'RBAC_ROLE_STATUS_TOGGLED',
            'description' => $logMessage,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'status' => $role->status,
                'message' => $logMessage,
            ]);
        }

        return back()->with('success', $flashMessage);
    }

    /**
     * Delete Custom Role
     */
    public function destroy(Request $request, $id): RedirectResponse
    {
        $this->authorizeRbacAccess();
        $tenant = $this->getTenant();
        $role = TenantRole::where('tenant_id', $tenant->id)->findOrFail($id);

        if ($role->name === 'isp_admin') {
            return back()->with('error', __('Primary ISP Super Admin (\':name\') role is protected and cannot be deleted.', ['name' => __($role->display_name)]));
        }

        $staffCount = User::where('tenant_id', $tenant->id)->where('role', $role->name)->count();
        if ($staffCount > 0) {
            return back()->with('error', __('Cannot delete role \':name\' because :count active employees are currently assigned to it. Please reassign them first.', [
                'name' => __($role->display_name),
                'count' => $staffCount,
            ]));
        }

        $roleName = $role->display_name;
        $role->delete();

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => Auth::id() ?? 1,
            'actor_name' => Auth::user()?->name ?? __('Admin'),
            'event_type' => 'RBAC_ROLE_DELETED',
            'description' => __('Deleted custom RBAC role \':name\'.', ['name' => $roleName]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', __('Custom role \':name\' deleted successfully.', ['name' => __($roleName)]));
    }

    /**
     * Dedicated A4 Printable Role-Based Access Control Matrix Statement
     */
    public function printReport(Request $request): View
    {
        $this->authorizeRbacAccess();
        $tenant = $this->getTenant();
        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $roles = TenantRole::where('tenant_id', $tenant->id)->orderBy('is_system', 'desc')->get();
        $permissionCatalog = TenantRole::getPermissionCatalog();

        $stats = [
            'total_roles' => $roles->count(),
            'system_roles' => $roles->where('is_system', true)->count(),
            'custom_roles' => $roles->where('is_system', false)->count(),
            'assigned_staff' => User::where('tenant_id', $tenant->id)->where('role', '!=', 'owner')->count(),
        ];

        return view('tenant.settings.rbac_print', compact('tenant', 'currencySymbol', 'roles', 'permissionCatalog', 'stats'));
    }

    /**
     * Streamed CSV Export of Roles & Permission Matrix
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorizeRbacAccess();
        $tenant = $this->getTenant();
        $filename = 'isp_rbac_roles_matrix_' . date('Y_m_d_His') . '.csv';

        $roles = TenantRole::where('tenant_id', $tenant->id)->orderBy('is_system', 'desc')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($roles, $tenant) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

            // Header Block
            fputcsv($handle, [$tenant->company_name ?? $tenant->name]);
            fputcsv($handle, [__('ROLE-BASED ACCESS CONTROL (RBAC) & PERMISSIONS AUDIT MATRIX')]);
            fputcsv($handle, [__('Generated At'), now()->translatedFormat('d-M-Y h:i:s A')]);
            fputcsv($handle, []);

            // Columns
            fputcsv($handle, [
                __('SL'),
                __('Role Display Name'),
                __('System Key / Slug'),
                __('Classification'),
                __('Assigned Staff Count'),
                __('Total Permissions'),
                __('Status'),
                __('Role Description'),
                __('Assigned Capabilities / Permissions'),
            ]);

            foreach ($roles as $idx => $r) {
                fputcsv($handle, [
                    $idx + 1,
                    __($r->badge['label']),
                    $r->name,
                    $r->is_system ? __('System Preset') : __('Custom Defined'),
                    $r->staff_count,
                    count($r->permissions ?? []),
                    $r->status === 'active' ? __('ACTIVE') : ($r->status === 'disabled' ? __('DISABLED') : strtoupper($r->status)),
                    $r->description ? __($r->description) : '',
                    implode(', ', $r->permissions ?? []),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Ensure default ISP standard roles exist for tenant
     */
    protected function ensureDefaultRolesExist(int $tenantId): void
    {
        TenantRole::ensureDefaultRolesForTenant($tenantId);
    }
}
