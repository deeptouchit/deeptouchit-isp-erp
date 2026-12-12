<?php

namespace App\Http\Controllers\Tenant\Settings;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesActiveTenant;
use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Models\TenantRole;
use App\Models\User;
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
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantUserController extends Controller
{
    use ResolvesActiveTenant;

    protected function authorizeRbacAccess(string|array $permissions = []): void
    {
        $user = Auth::user();
        $required = array_values(array_unique((array) $permissions));

        foreach ($required as $perm) {
            if ($user?->hasPermission($perm)) {
                return;
            }
        }

        abort(403, __('Unauthorized action. Missing user management permission.'));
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
     * Display a listing of system user accounts & logins for the active tenant.
     */
    public function index(Request $request): View
    {
        $this->authorizeRbacAccess('users.view');
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;
        TenantRole::ensureDefaultRolesForTenant($tenantId);

        $search = trim($request->input('search', ''));
        $roleFilter = $request->input('role', 'all');
        $statusFilter = $request->input('status', 'all');
        $scopeFilter = $request->input('scope', 'all'); // 'all', 'isp', 'reseller'
        $perPage = (int)$request->input('per_page', 20);
        if (!in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        // Active more filters counter for 2-Tier Filter System
        $activeMoreCount = 0;
        if ($scopeFilter !== 'all' && !empty($scopeFilter)) $activeMoreCount++;
        $isMoreOpen = $activeMoreCount > 0;

        // Base Query
        $query = User::where('tenant_id', $tenantId)
            ->where('role', '!=', 'owner')
            ->with(['reseller']);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('staff_id', 'like', "%{$search}%");
            });
        }

        if ($roleFilter !== 'all' && !empty($roleFilter)) {
            $query->where('role', $roleFilter);
        }

        if ($statusFilter !== 'all' && !empty($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        if ($scopeFilter === 'isp') {
            $query->whereNull('reseller_id');
        } elseif ($scopeFilter === 'reseller') {
            $query->whereNotNull('reseller_id');
        }

        $users = $query->orderBy('id', 'desc')->paginate($perPage)->withQueryString();

        // 6 Summary Metric Cards (AGENTS.md Rule 2.B)
        $allTenantUsers = User::where('tenant_id', $tenantId)->where('role', '!=', 'owner')->get();
        $totalUsers = $allTenantUsers->count();
        $adminUsers = $allTenantUsers->where('role', 'isp_admin')->count();
        $staffUsers = $totalUsers - $adminUsers;
        $activeUsers = $allTenantUsers->where('status', 'active')->count();
        $suspendedUsers = $allTenantUsers->whereIn('status', ['suspended', 'inactive', 'disabled'])->count();
        $assignedRolesCount = $allTenantUsers->pluck('role')->unique()->filter()->count();

        $stats = [
            'total_users' => $totalUsers,
            'admin_users' => $adminUsers,
            'staff_users' => $staffUsers,
            'active_users' => $activeUsers,
            'suspended_users' => $suspendedUsers,
            'assigned_roles' => $assignedRolesCount,
        ];

        // Available active roles for dropdowns
        $availableRoles = TenantRole::where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->orderBy('is_system', 'desc')
            ->orderBy('display_name', 'asc')
            ->get();

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        $canCreate = (bool) Auth::user()?->hasPermission('users.create');
        $canEdit = (bool) Auth::user()?->hasPermission('users.edit');
        $canDelete = (bool) Auth::user()?->hasPermission('users.delete');
        $canExport = (bool) Auth::user()?->hasPermission('users.export');

        return view('tenant.users.index', compact(
            'tenant',
            'currencySymbol',
            'users',
            'stats',
            'availableRoles',
            'search',
            'roleFilter',
            'statusFilter',
            'scopeFilter',
            'perPage',
            'activeMoreCount',
            'isMoreOpen', 'canCreate', 'canEdit', 'canDelete', 'canExport'
        ));
    }

    /**
     * Store a newly created user account.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeRbacAccess('users.create');
        $tenant = $this->getTenant();
        $allowedRoles = $this->activeRoleNamesForTenant($tenant->id);
        $this->ensureCanManagePrivilegedTarget(null, $request->input('role'));

        $request->validate([
            'name' => 'required|string|max:100',
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->where(fn ($q) => $q->where('tenant_id', $tenant->id)),
            ],
            'phone' => 'nullable|string|max:30',
            'role' => ['required', 'string', 'max:50', Rule::in($allowedRoles)],
            'password' => 'required|string|min:8|max:100',
            'status' => 'required|in:active,suspended,inactive',
            'designation' => 'nullable|string|max:100',
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $request->name,
            'email' => strtolower(trim($request->email)),
            'phone' => $request->phone,
            'role' => $request->role,
            'password' => Hash::make($request->password),
            'status' => $request->status,
            'designation' => $request->designation,
            'staff_id' => User::generateNextStaffId($tenant->id),
        ]);

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => Auth::id() ?? 1,
            'actor_name' => Auth::user()?->name ?? __('Admin'),
            'event_type' => 'USER_ACCOUNT_CREATED',
            'description' => __("Created system user login account ':name' (:email) with role ':role'.", [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', __("User account ':name' created successfully.", ['name' => $user->name]));
    }

    /**
     * Fetch Single User account details for AJAX Modal / Edit
     */
    public function show($id): JsonResponse
    {
        $this->authorizeRbacAccess('users.view');
        $tenant = $this->getTenant();
        $user = User::where('tenant_id', $tenant->id)
            ->where('role', '!=', 'owner')
            ->with(['reseller'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'user' => $user,
            'role_badge' => $user->role_badge,
            'status_badge' => $user->status_badge,
            'scope_badge' => $user->scope_badge,
        ]);
    }

    /**
     * Update an existing user account.
     */
    public function update(Request $request, $id): RedirectResponse
    {
        $this->authorizeRbacAccess('users.edit');
        $tenant = $this->getTenant();
        $allowedRoles = $this->activeRoleNamesForTenant($tenant->id);
        $user = User::where('tenant_id', $tenant->id)
            ->where('role', '!=', 'owner')
            ->findOrFail($id);

        $this->ensureCanManagePrivilegedTarget($user, $request->input('role'));

        $request->validate([
            'name' => 'required|string|max:100',
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')
                    ->where(fn ($q) => $q->where('tenant_id', $tenant->id))
                    ->ignore($user->id),
            ],
            'phone' => 'nullable|string|max:30',
            'role' => ['required', 'string', 'max:50', Rule::in($allowedRoles)],
            'password' => 'nullable|string|min:8|max:100',
            'status' => 'required|in:active,suspended,inactive',
            'designation' => 'nullable|string|max:100',
        ]);

        // Safety: Do not allow logged-in user to suspend their own account
        if (Auth::id() === $user->id && $request->status !== 'active') {
            return back()->with('error', __('You cannot suspend or deactivate your currently logged-in account.'));
        }

        if ($user->role === 'isp_admin' && ($request->role !== 'isp_admin' || $request->status !== 'active')) {
            $activeAdminCount = User::where('tenant_id', $tenant->id)
                ->where('role', 'isp_admin')
                ->where('status', 'active')
                ->count();
            if ($activeAdminCount <= 1) {
                return back()->with('error', __('Cannot demote or suspend the sole active Super Admin account for this tenant.'));
            }
        }

        $roleChanged = $user->role !== $request->role;
        $passwordChanged = $request->filled('password');
        $deactivated = $request->status !== 'active' && $user->status === 'active';

        $userData = [
            'name' => $request->name,
            'email' => strtolower(trim($request->email)),
            'phone' => $request->phone,
            'role' => $request->role,
            'status' => $request->status,
            'designation' => $request->designation,
        ];

        if ($passwordChanged) {
            $userData['password'] = Hash::make($request->password);
        }

        $user->update($userData);

        if ($roleChanged || $passwordChanged || $deactivated) {
            $this->revokeUserSessions($user);
        }

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => Auth::id() ?? 1,
            'actor_name' => Auth::user()?->name ?? __('Admin'),
            'event_type' => 'USER_ACCOUNT_UPDATED',
            'description' => __("Updated system user login account ':name' (:email).", [
                'name' => $user->name,
                'email' => $user->email,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', __("User account ':name' updated successfully.", ['name' => $user->name]));
    }

    /**
     * Toggle User Account Status (Active / Suspended)
     */
    public function toggleStatus(Request $request, $id): RedirectResponse|JsonResponse
    {
        $this->authorizeRbacAccess('users.edit');
        $tenant = $this->getTenant();
        $user = User::where('tenant_id', $tenant->id)
            ->where('role', '!=', 'owner')
            ->findOrFail($id);

        $this->ensureCanManagePrivilegedTarget($user);

        if (Auth::id() === $user->id) {
            $msg = __('You cannot suspend your own logged-in user account.');
            return $request->wantsJson() ? response()->json(['success' => false, 'message' => $msg], 422) : back()->with('error', $msg);
        }

        $nextStatus = $user->status === 'active' ? 'suspended' : 'active';

        if ($user->role === 'isp_admin' && $nextStatus !== 'active') {
            $activeAdminCount = User::where('tenant_id', $tenant->id)
                ->where('role', 'isp_admin')
                ->where('status', 'active')
                ->count();
            if ($activeAdminCount <= 1) {
                $msg = __('Cannot suspend the sole active Super Admin account for this tenant.');
                return $request->wantsJson() ? response()->json(['success' => false, 'message' => $msg], 422) : back()->with('error', $msg);
            }
        }

        $user->status = $nextStatus;
        $user->save();

        if ($nextStatus !== 'active') {
            $this->revokeUserSessions($user);
        }

        $isActivated = $user->status === 'active';
        $activityDescription = $isActivated
            ? __("User account ':name' (:email) is now activated.", ['name' => $user->name, 'email' => $user->email])
            : __("User account ':name' (:email) is now suspended.", ['name' => $user->name, 'email' => $user->email]);
        $jsonMessage = $isActivated
            ? __("User account ':name' is now activated.", ['name' => $user->name])
            : __("User account ':name' is now suspended.", ['name' => $user->name]);
        $flashMessage = $isActivated
            ? __("User account ':name' has been activated successfully.", ['name' => $user->name])
            : __("User account ':name' has been suspended successfully.", ['name' => $user->name]);

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => Auth::id() ?? 1,
            'actor_name' => Auth::user()?->name ?? __('Admin'),
            'event_type' => 'USER_STATUS_TOGGLED',
            'description' => $activityDescription,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $user->status,
                'message' => $jsonMessage,
            ]);
        }

        return back()->with('success', $flashMessage);
    }

    /**
     * Reset User Password directly
     */
    public function resetPassword(Request $request, $id): RedirectResponse
    {
        $this->authorizeRbacAccess('users.edit');
        $tenant = $this->getTenant();
        $user = User::where('tenant_id', $tenant->id)
            ->where('role', '!=', 'owner')
            ->findOrFail($id);

        $this->ensureCanManagePrivilegedTarget($user);

        $request->validate([
            'new_password' => 'required|string|min:8|max:100',
        ]);

        $user->password = Hash::make($request->new_password);
        $this->revokeUserSessions($user);

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => Auth::id() ?? 1,
            'actor_name' => Auth::user()?->name ?? __('Admin'),
            'event_type' => 'USER_PASSWORD_RESET',
            'description' => __("Reset password for user account ':name' (:email).", [
                'name' => $user->name,
                'email' => $user->email,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', __("Password for user ':name' has been updated successfully.", ['name' => $user->name]));
    }

    /**
     * Delete User Account
     */
    public function destroy(Request $request, $id): RedirectResponse
    {
        $this->authorizeRbacAccess('users.delete');
        $tenant = $this->getTenant();
        $user = User::where('tenant_id', $tenant->id)
            ->where('role', '!=', 'owner')
            ->findOrFail($id);

        $this->ensureCanManagePrivilegedTarget($user);

        if (Auth::id() === $user->id) {
            return back()->with('error', __('You cannot delete your own logged-in user account.'));
        }

        if ($user->role === 'isp_admin') {
            $adminCount = User::where('tenant_id', $tenant->id)->where('role', 'isp_admin')->count();
            if ($adminCount <= 1) {
                return back()->with('error', __('Cannot delete the sole remaining Super Admin account for this tenant.'));
            }
        }

        $userName = $user->name;
        $userEmail = $user->email;
        $this->revokeUserSessions($user);
        $user->delete();

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => Auth::id() ?? 1,
            'actor_name' => Auth::user()?->name ?? __('Admin'),
            'event_type' => 'USER_ACCOUNT_DELETED',
            'description' => __("Deleted user login account ':name' (:email).", [
                'name' => $userName,
                'email' => $userEmail,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', __("User account ':name' deleted successfully.", ['name' => $userName]));
    }

    /**
     * Streamed CSV Export of User Accounts
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorizeRbacAccess('users.export');
        $tenant = $this->getTenant();
        $filename = 'users_directory_' . date('Y_m_d_His') . '.csv';

        $users = User::where('tenant_id', $tenant->id)
            ->where('role', '!=', 'owner')
            ->with(['reseller'])
            ->orderBy('id', 'desc')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($users, $tenant) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

            // Company Title
            fputcsv($handle, [$tenant->company_name ?? $tenant->name]);
            fputcsv($handle, [__('SYSTEM USER ACCOUNTS & LOGIN DIRECTORY')]);
            fputcsv($handle, [__('Exported At'), now()->translatedFormat('d-M-Y h:i:s A')]);
            fputcsv($handle, []);

            // Column Headers
            fputcsv($handle, [
                __('SL'),
                __('Staff / User ID'),
                __('Full Name'),
                __('Email / Login ID'),
                __('Phone'),
                __('Assigned Role'),
                __('Designation'),
                __('Account Status'),
                __('Scope Affiliation'),
                __('Created At'),
            ]);

            foreach ($users as $index => $u) {
                fputcsv($handle, [
                    $index + 1,
                    $u->staff_id ?? ('USR-' . str_pad($u->id, 4, '0', STR_PAD_LEFT)),
                    $u->name,
                    $u->email,
                    $u->phone ?? $u->mobile ?? __('N/A'),
                    __($u->role_badge['label'] ?? $u->role),
                    $u->designation ?? __('N/A'),
                    __($u->status_badge['label'] ?? ucfirst($u->status ?? 'active')),
                    __($u->scope_badge['label'] ?? 'ISP Core'),
                    $u->created_at ? $u->created_at->translatedFormat('d-M-Y h:i A') : __('N/A'),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Printable A4 Statement of User Directory
     */
    public function printReport(Request $request): View
    {
        $this->authorizeRbacAccess('users.export');
        $tenant = $this->getTenant();
        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $users = User::where('tenant_id', $tenant->id)
            ->where('role', '!=', 'owner')
            ->with(['reseller'])
            ->orderBy('id', 'desc')
            ->get();

        return view('tenant.users.print', compact('tenant', 'currencySymbol', 'users'));
    }
}

