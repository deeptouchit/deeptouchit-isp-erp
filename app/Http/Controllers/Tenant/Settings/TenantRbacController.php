<?php

namespace App\Http\Controllers\Tenant\Settings;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesActiveTenant;
use App\Models\TenantActivityLog;
use App\Models\TenantPermission;
use App\Models\TenantRole;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantRbacController extends Controller
{
    use ResolvesActiveTenant;

    protected function authorizeRbacAccess(string|array $permissions = 'settings.rbac'): void
    {
        $user = Auth::user();
        $required = array_values(array_unique(array_merge(['settings.rbac'], (array) $permissions)));

        foreach ($required as $perm) {
            if ($user?->hasPermission($perm)) {
                return;
            }
        }

        abort(403, __('Unauthorized action. Missing permission: settings.rbac'));
    }

    /**
     * Display Role-Based Access Control (RBAC) Dashboard & Matrix
     */
    public function index(Request $request): View
    {
        $this->authorizeRbacAccess(['settings.roles_view', 'settings.roles_manage']);
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        // Auto-seed default standard ISP roles if none exist for this tenant
        $this->ensureDefaultRolesExist($tenantId);

        $search = $request->input('search');
        $typeFilter = $request->input('type'); // 'all', 'system', 'custom'
        $statusFilter = $request->input('status'); // 'all', 'active', 'disabled'
        $scopeFilter = $request->input('scope', 'all'); // 'all', 'customers', 'network', 'billing', 'support', 'settings'
        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        // Active more filters counter for 2-Tier Filter System
        $activeMoreCount = 0;
        if ($scopeFilter !== 'all' && ! empty($scopeFilter)) {
            $activeMoreCount++;
        }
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
     * Display Master System Permissions Directory (Dynamic + CRUD)
     */
    public function permissionsIndex(Request $request): View
    {
        $this->authorizeRbacAccess(['settings.permissions_view', 'settings.permissions_manage']);
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        TenantRole::ensureDefaultRolesForTenant($tenantId);
        TenantPermission::ensureDefaultPermissionsForTenant($tenantId);

        $search = trim((string) $request->input('search', ''));
        $groupFilter = trim((string) $request->input('group_name', 'all'));
        $moduleFilter = trim((string) $request->input('module', 'all'));
        $perPage = (int) $request->input('per_page', 15);
        if (! in_array($perPage, [15, 20, 50, 100, 200], true)) {
            $perPage = 15;
        }

        $allRoles = TenantRole::where('tenant_id', $tenantId)->get();
        $allPermissions = TenantPermission::where('tenant_id', $tenantId)
            ->orderBy('group_name', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        $query = TenantPermission::where('tenant_id', $tenantId);

        if ($groupFilter !== 'all' && $groupFilter !== '') {
            $query->where('group_name', $groupFilter);
        }

        if ($moduleFilter !== 'all' && $moduleFilter !== '') {
            $query->where('module', $moduleFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('group_name', 'like', "%{$search}%")
                    ->orWhere('module', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $permissions = $query->orderBy('group_name', 'asc')
            ->orderBy('name', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        $permissions->getCollection()->transform(function (TenantPermission $perm) use ($allRoles) {
            $rolesWithPerm = $allRoles->filter(function (TenantRole $role) use ($perm) {
                return $role->name === 'isp_admin' || in_array($perm->name, $role->permissions ?? [], true);
            });
            $perm->setAttribute('roles_count', $rolesWithPerm->count());
            $perm->setAttribute('role_names', $rolesWithPerm->pluck('display_name')->values()->all());

            return $perm;
        });

        $groupOptions = [];
        foreach (TenantPermission::moduleGroupMap() as $groupTitle) {
            $groupOptions[$groupTitle] = $groupTitle;
        }
        foreach ($allPermissions->pluck('group_name')->unique()->filter() as $dbGroup) {
            if (! isset($groupOptions[$dbGroup])) {
                $groupOptions[$dbGroup] = $dbGroup;
            }
        }

        $moduleOptions = TenantPermission::moduleOptions();
        $moduleGroupMap = TenantPermission::moduleGroupMap();

        $assignedKeysCount = $allRoles
            ->flatMap(fn (TenantRole $r) => $r->name === 'isp_admin'
                ? $allPermissions->pluck('name')->all()
                : ($r->permissions ?? []))
            ->unique()
            ->count();

        $stats = [
            'total_permissions' => $allPermissions->count(),
            'total_modules' => count($groupOptions),
            'custom_permissions' => $allPermissions->where('is_system', false)->count(),
            'assigned_permissions' => $assignedKeysCount,
            'active_roles' => $allRoles->where('status', 'active')->count(),
            'custom_roles' => $allRoles->where('is_system', false)->count(),
        ];

        return view('tenant.settings.permissions', compact(
            'tenant',
            'currencySymbol',
            'permissions',
            'groupOptions',
            'moduleOptions',
            'moduleGroupMap',
            'stats',
            'search',
            'groupFilter',
            'moduleFilter',
            'perPage'
        ));
    }

    /**
     * Store a newly created tenant permission key.
     */
    public function storePermission(Request $request): RedirectResponse
    {
        $this->authorizeRbacAccess('settings.permissions_manage');
        $tenant = $this->getTenant();
        TenantPermission::ensureDefaultPermissionsForTenant($tenant->id);

        $resolved = $this->resolvePermissionInput($request);
        $request->merge($resolved);

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-z0-9][a-z0-9._-]*$/',
                Rule::unique('tenant_permissions', 'name')->where('tenant_id', $tenant->id),
            ],
            'module' => 'required|string|max:60|regex:/^[a-z0-9][a-z0-9_-]*$/',
            'group_name' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
        ]);

        $perm = TenantPermission::create([
            'tenant_id' => $tenant->id,
            'name' => $resolved['name'],
            'module' => $resolved['module'],
            'group_name' => $resolved['group_name'],
            'description' => $request->input('description') ?: __('Custom permission :key', ['key' => $resolved['name']]),
            'guard_name' => 'web',
            'is_system' => false,
        ]);

        TenantRole::clearPermissionCache();

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => Auth::id() ?? 1,
            'actor_name' => Auth::user()?->name ?? __('Admin'),
            'event_type' => 'RBAC_PERMISSION_CREATED',
            'description' => __('Created permission key \':name\' in group \':group\'.', [
                'name' => $perm->name,
                'group' => $perm->group_name,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('tenant.settings.permissions')
            ->with('success', __("Permission key ':name' created successfully.", ['name' => $perm->name]));
    }

    /**
     * Update an existing permission key / metadata.
     */
    public function updatePermission(Request $request, int $id): RedirectResponse
    {
        $this->authorizeRbacAccess('settings.permissions_manage');
        $tenant = $this->getTenant();
        $perm = TenantPermission::where('tenant_id', $tenant->id)->findOrFail($id);

        $resolved = $this->resolvePermissionInput($request);
        if ($perm->is_system) {
            $resolved['name'] = $perm->name;
            $resolved['module'] = $perm->module;
        }
        $request->merge($resolved);

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-z0-9][a-z0-9._-]*$/',
                Rule::unique('tenant_permissions', 'name')
                    ->where('tenant_id', $tenant->id)
                    ->ignore($perm->id),
            ],
            'module' => 'required|string|max:60',
            'group_name' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
        ]);

        $oldName = $perm->name;

        $perm->update([
            'name' => $resolved['name'],
            'module' => $resolved['module'],
            'group_name' => $resolved['group_name'],
            'description' => $request->input('description') ?: $perm->description,
        ]);

        // Keep existing role assignments aligned if custom key was renamed
        if (! $perm->is_system && $oldName !== $resolved['name']) {
            TenantRole::where('tenant_id', $tenant->id)->get()->each(function (TenantRole $role) use ($oldName, $resolved) {
                $perms = $role->permissions ?? [];
                if (in_array($oldName, $perms, true)) {
                    $updated = array_values(array_unique(array_map(
                        fn ($p) => $p === $oldName ? $resolved['name'] : $p,
                        $perms
                    )));
                    $role->update(['permissions' => $updated]);
                }
            });
        }

        TenantRole::clearPermissionCache();

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => Auth::id() ?? 1,
            'actor_name' => Auth::user()?->name ?? __('Admin'),
            'event_type' => 'RBAC_PERMISSION_UPDATED',
            'description' => __('Updated permission key \':name\' in group \':group\'.', [
                'name' => $perm->name,
                'group' => $perm->group_name,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('tenant.settings.permissions')
            ->with('success', __("Permission key ':name' updated successfully.", ['name' => $perm->name]));
    }

    /**
     * Delete a custom permission key.
     */
    public function destroyPermission(Request $request, int $id): RedirectResponse
    {
        $this->authorizeRbacAccess('settings.permissions_manage');
        $tenant = $this->getTenant();
        $perm = TenantPermission::where('tenant_id', $tenant->id)->findOrFail($id);

        if ($perm->is_system) {
            return redirect()->route('tenant.settings.permissions')
                ->with('error', __('Built-in system permission keys cannot be deleted.'));
        }

        $deletedName = $perm->name;
        $perm->delete();

        // Remove deleted key from any tenant roles
        TenantRole::where('tenant_id', $tenant->id)->get()->each(function (TenantRole $role) use ($deletedName) {
            $perms = $role->permissions ?? [];
            if (in_array($deletedName, $perms, true)) {
                $role->update([
                    'permissions' => array_values(array_filter($perms, fn ($p) => $p !== $deletedName)),
                ]);
            }
        });

        TenantRole::clearPermissionCache();

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => Auth::id() ?? 1,
            'actor_name' => Auth::user()?->name ?? __('Admin'),
            'event_type' => 'RBAC_PERMISSION_DELETED',
            'description' => __('Deleted custom permission key \':name\'.', ['name' => $deletedName]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('tenant.settings.permissions')
            ->with('success', __("Permission key ':name' deleted successfully.", ['name' => $deletedName]));
    }

    /**
     * Normalize module prefix, dot-separated key name, and target group_name.
     */
    protected function resolvePermissionInput(Request $request): array
    {
        $module = strtolower(trim((string) $request->input('module', '')));
        if ($module === 'custom' && $request->filled('custom_module')) {
            $module = strtolower(trim((string) $request->input('custom_module')));
        }
        $module = preg_replace('/[^a-z0-9_-]/', '', $module) ?: '';

        $rawName = strtolower(trim((string) $request->input('name', '')));
        $fullName = ($module !== '' && ! str_contains($rawName, '.'))
            ? $module.'.'.$rawName
            : $rawName;

        $resolvedModule = strtolower(strstr($fullName, '.', true) ?: ($module ?: 'custom'));

        $groupName = trim((string) $request->input('group_name', ''));
        if ($groupName === '') {
            $groupName = TenantPermission::defaultGroupForPermission($fullName);
        }

        return [
            'name' => $fullName,
            'module' => $resolvedModule,
            'group_name' => $groupName,
        ];
    }

    /**
     * Display Dedicated Sidebar-Mapped Split-Panel Role-Permission Assignment Matrix
     */
    public function assignments(Request $request): View
    {
        $this->authorizeRbacAccess('settings.assignments_manage');
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        TenantRole::ensureDefaultRolesForTenant($tenantId);
        TenantPermission::ensureDefaultPermissionsForTenant($tenantId);

        $roles = TenantRole::where('tenant_id', $tenantId)
            ->orderBy('is_system', 'desc')
            ->orderBy('id', 'asc')
            ->get();

        $selectedRoleId = (int) $request->input('role_id', 0);
        $selectedRole = $selectedRoleId > 0
            ? $roles->firstWhere('id', $selectedRoleId)
            : ($roles->firstWhere('name', 'isp_manager') ?? $roles->first());

        if (! $selectedRole && $roles->isNotEmpty()) {
            $selectedRole = $roles->first();
        }

        $allPermissionRecords = TenantPermission::where('tenant_id', $tenantId)
            ->orderBy('group_name', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        $permLookup = $allPermissionRecords->keyBy('name');
        $allKeys = $allPermissionRecords->pluck('name')->all();

        $selectedPermissions = $selectedRole
            ? ($selectedRole->name === 'isp_admin' ? $allKeys : ($selectedRole->permissions ?? []))
            : [];

        // Build authoritative Sidebar-Mapped Matrix Sections (matching config/menus/admin.php)
        $navSections = [];
        $mappedKeys = [];

        foreach (config('menus.admin', []) as $menuGroup) {
            if (empty($menuGroup['children']) || ! is_array($menuGroup['children'])) {
                $topPerms = array_values(array_unique(array_filter(
                    array_merge(
                        ! empty($menuGroup['permission']) ? [$menuGroup['permission']] : [],
                        is_array($menuGroup['permissions'] ?? null) ? $menuGroup['permissions'] : [],
                        is_array($menuGroup['matrix_permissions'] ?? null) ? $menuGroup['matrix_permissions'] : []
                    ),
                    fn ($p) => $permLookup->has($p) && ! isset($mappedKeys[$p])
                )));

                if (! empty($topPerms)) {
                    foreach ($topPerms as $p) {
                        $mappedKeys[$p] = true;
                    }
                    $navSections[] = [
                        'title' => $menuGroup['title'],
                        'icon' => $menuGroup['icon'] ?? 'fas fa-circle',
                        'items' => [
                            [
                                'label' => ($menuGroup['title'] ?? 'Module').' — Overview',
                                'permissions' => $topPerms,
                            ],
                        ],
                    ];
                }

                continue;
            }

            $items = [];
            $groupExplicitPerms = [];

            foreach ($menuGroup['children'] as $child) {
                $childPerms = [];
                if (! empty($child['permission'])) {
                    $childPerms[] = $child['permission'];
                }
                if (! empty($child['permissions']) && is_array($child['permissions'])) {
                    $childPerms = array_merge($childPerms, $child['permissions']);
                }
                if (! empty($child['matrix_permissions']) && is_array($child['matrix_permissions'])) {
                    $childPerms = array_merge($childPerms, $child['matrix_permissions']);
                }
                $childPerms = array_values(array_unique(array_filter(
                    $childPerms,
                    fn ($p) => $permLookup->has($p) && ! isset($mappedKeys[$p])
                )));

                if (empty($childPerms)) {
                    continue;
                }

                foreach ($childPerms as $p) {
                    $mappedKeys[$p] = true;
                    $groupExplicitPerms[$p] = true;
                }

                $items[] = [
                    'label' => $child['title'],
                    'permissions' => $childPerms,
                ];
            }

            // Include granular action permissions sharing prefixes from this menu group (e.g. network.create/edit/delete/reboot)
            $prefixes = [];
            $parentPerms = $menuGroup['permissions'] ?? [];
            foreach (array_merge(array_keys($groupExplicitPerms), $parentPerms) as $pk) {
                $pref = strstr((string) $pk, '.', true);
                if ($pref) {
                    $prefixes[$pref] = true;
                }
            }

            $extraGroupPerms = [];
            foreach ($allKeys as $k) {
                if (isset($mappedKeys[$k])) {
                    continue;
                }
                $kPref = strstr($k, '.', true);
                if ($kPref && isset($prefixes[$kPref])) {
                    if (in_array($k, ['settings.rbac', 'settings.permissions_view', 'settings.permissions_manage', 'settings.roles_view', 'settings.roles_manage', 'settings.assignments_manage', 'settings.audit_logs', 'settings.audit_manage'], true)
                        && ($menuGroup['title'] ?? '') !== 'User & Access Control') {
                        continue;
                    }
                    if (in_array($kPref, ['billing', 'resellers'], true)
                        && in_array($menuGroup['title'] ?? '', ['Settings & Admin', 'Customers & CRM', 'Reseller Partners', 'Wholesale Bandwidth'], true)) {
                        continue;
                    }
                    $extraGroupPerms[] = $k;
                    $mappedKeys[$k] = true;
                }
            }

            if (! empty($extraGroupPerms)) {
                $items[] = [
                    'label' => ($menuGroup['title'] ?? 'Module').' — Actions & Operations',
                    'permissions' => $extraGroupPerms,
                ];
            }

            if (! empty($items)) {
                $navSections[] = [
                    'title' => $menuGroup['title'],
                    'icon' => $menuGroup['icon'] ?? 'fas fa-folder',
                    'items' => $items,
                ];
            }
        }

        // Catch-all for any unmapped or custom permissions grouped by their group_name
        $remainingPerms = $allPermissionRecords->filter(fn (TenantPermission $p) => ! isset($mappedKeys[$p->name]));
        if ($remainingPerms->isNotEmpty()) {
            $customItems = [];
            foreach ($remainingPerms->groupBy('group_name') as $gName => $gPerms) {
                $customItems[] = [
                    'label' => $gName,
                    'permissions' => $gPerms->pluck('name')->values()->all(),
                ];
            }
            $navSections[] = [
                'title' => 'Extended & Custom Permissions',
                'icon' => 'fas fa-puzzle-piece',
                'items' => $customItems,
            ];
        }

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
            'navSections',
            'permLookup',
            'selectedPermissions',
            'stats'
        ));
    }

    /**
     * Save Role-Permission Assignments for a specific role
     */
    public function updateAssignments(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $this->authorizeRbacAccess('settings.assignments_manage');
        $tenant = $this->getTenant();
        TenantPermission::ensureDefaultPermissionsForTenant($tenant->id);
        $role = TenantRole::where('tenant_id', $tenant->id)->findOrFail($id);

        if ($role->name === 'isp_admin') {
            $msg = __('Primary ISP Super Admin role always retains full system permissions and cannot be altered.');
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }

            return redirect()->route('tenant.settings.rbac.assignments', ['role_id' => $role->id])->with('error', $msg);
        }

        $allowedPermissionKeys = TenantRole::allPermissionKeys($tenant->id);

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
     * Store a newly created custom role
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeRbacAccess('settings.roles_manage');
        $tenant = $this->getTenant();
        TenantPermission::ensureDefaultPermissionsForTenant($tenant->id);
        $allowedPermissionKeys = TenantRole::allPermissionKeys($tenant->id);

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
            $baseSlug = ($baseSlug ?: 'custom_role').'_custom';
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
        $this->authorizeRbacAccess(['settings.roles_view', 'settings.roles_manage']);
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
        $this->authorizeRbacAccess('settings.roles_manage');
        $tenant = $this->getTenant();
        $role = TenantRole::where('tenant_id', $tenant->id)->findOrFail($id);

        if ($role->name === 'isp_admin') {
            return back()->with('error', __('Primary ISP Super Admin role cannot be modified or disabled.'));
        }

        TenantPermission::ensureDefaultPermissionsForTenant($tenant->id);
        $allowedPermissionKeys = TenantRole::allPermissionKeys($tenant->id);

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
        $this->authorizeRbacAccess('settings.roles_manage');
        $tenant = $this->getTenant();
        $sourceRole = TenantRole::where('tenant_id', $tenant->id)->findOrFail($id);

        $newName = __(':name (Copy)', ['name' => __($sourceRole->display_name)]);
        $baseSlug = Str::slug($sourceRole->name.'_copy', '_');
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
            'description' => trim(__('Cloned from \':name\'.', ['name' => __($sourceRole->display_name)]).($sourceRole->description ? ' '.__($sourceRole->description) : '')),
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
        $this->authorizeRbacAccess('settings.roles_manage');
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
        $this->authorizeRbacAccess('settings.roles_manage');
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
        $this->authorizeRbacAccess(['settings.roles_view', 'settings.roles_manage']);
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
        $this->authorizeRbacAccess(['settings.roles_view', 'settings.roles_manage']);
        $tenant = $this->getTenant();
        $filename = 'isp_rbac_roles_matrix_'.date('Y_m_d_His').'.csv';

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
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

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
