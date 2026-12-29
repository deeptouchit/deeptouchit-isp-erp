<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantReseller;
use App\Models\User;
use App\Services\Audit\TenantAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OwnerUserController extends Controller
{
    protected TenantAuditService $auditService;

    public function __construct(TenantAuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    /**
     * Display a listing of all system users across all tenants with KPI metrics and filtering.
     */
    public function index(Request $request)
    {
        // 1. KPI Summary Cards (Strictly 6 Cards)
        $totalUsers = User::count();
        $superAdmins = User::whereIn('role', ['owner', 'super_admin'])->count();
        $ispAdmins = User::where('role', 'isp_admin')->count();
        $ispStaff = User::whereIn('role', ['isp_manager', 'isp_noc', 'isp_support', 'isp_lineman', 'isp_technician', 'isp_collector', 'technician', 'collector'])->count();
        $resellers = User::where('role', 'like', 'reseller_%')->orWhereNotNull('reseller_id')->count();
        $activeUsers = User::where('status', 'active')->count();

        // 2. Query Builder with Multi-Filters
        $query = User::with(['tenant', 'reseller']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('tenant_id')) {
            if ($request->tenant_id === 'none') {
                $query->whereNull('tenant_id');
            } else {
                $query->where('tenant_id', $request->tenant_id);
            }
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $perPage = in_array((int) $request->get('per_page'), [15, 20, 30, 50, 100, 250, 500], true)
            ? (int) $request->get('per_page')
            : 20;

        $users = $query->latest('id')->paginate($perPage)->withQueryString();

        // Reference Data for Dropdowns and Modals
        $tenants = Tenant::orderBy('name')->get();
        $resellersList = TenantReseller::select('id', 'tenant_id', 'name', 'code', 'status')
            ->orderBy('name')
            ->get();

        $rolesList = [
            'owner' => 'Platform Owner (Super Admin)',
            'super_admin' => 'Super Admin (Legacy)',
            'isp_admin' => 'ISP Super Admin',
            'isp_manager' => 'ISP Manager',
            'isp_noc' => 'NOC Engineer',
            'isp_support' => 'Customer Support',
            'isp_lineman' => 'Fiber Technician',
            'isp_technician' => 'Field Technician',
            'technician' => 'Technician (Legacy)',
            'isp_collector' => 'Bill Collector',
            'collector' => 'Collector (Legacy)',
            'reseller_admin' => 'Sub-ISP / Reseller Admin',
            'reseller_manager' => 'Sub-ISP Manager',
            'reseller_technician' => 'Sub-ISP Technician',
            'reseller_collector' => 'Sub-ISP Collector',
        ];
        $ownerCapabilities = config('owner_capabilities', []);
        $actorIsFullOwner = Auth::user()?->owner_capabilities === null;

        return view('owner.users.index', compact(
            'users',
            'totalUsers',
            'superAdmins',
            'ispAdmins',
            'ispStaff',
            'resellers',
            'activeUsers',
            'tenants',
            'resellersList',
            'rolesList',
            'ownerCapabilities',
            'actorIsFullOwner'
        ));
    }

    /**
     * Store a newly created user.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'min:7', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'tenant_id' => ['required', 'string'],
            'reseller_id' => ['nullable', 'integer', 'exists:tenant_resellers,id'],
            'role' => ['required', Rule::in($this->allowedRoles())],
            'status' => ['required', 'in:active,inactive,suspended'],
            'password' => ['required', 'string', app(\App\Services\Security\SecurityPolicyService::class)->passwordRule()],
            'owner_capability_mode' => ['nullable', 'in:full,custom'],
            'owner_capabilities' => ['nullable', 'array'],
            'owner_capabilities.*' => ['string', Rule::in(config('owner_capabilities', []))],
        ], [
            'phone.required' => __('Phone number is required.'),
            'phone.regex' => __('Please enter a valid phone number.'),
            'tenant_id.required' => __('Please select an organization (Owner Panel or ISP).'),
        ]);

        $validator->after(function ($v) use ($request): void {
            $this->validateRoleScope($v, $request);
        });

        if ($validator->fails()) {
            return redirect()->route('owner.users.index')
                ->withErrors($validator)
                ->withInput($request->except('password'))
                ->with('user_modal', 'create');
        }

        $validated = $validator->validated();
        $isOwnerRole = in_array($validated['role'], ['owner', 'super_admin'], true);
        $isResellerRole = str_starts_with($validated['role'], 'reseller_');
        $resolvedTenantId = trim($validated['tenant_id']) === 'owner' ? null : (int) $validated['tenant_id'];

        $payload = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => trim($validated['phone']),
            'tenant_id' => $resolvedTenantId,
            'reseller_id' => $isResellerRole ? ($validated['reseller_id'] ?? null) : null,
            'role' => $validated['role'],
            'status' => $validated['status'],
            'password' => Hash::make($validated['password']),
            'password_changed_at' => now(),
            'owner_capabilities' => $this->resolveOwnerCapabilities($request, $validated['role']),
        ];

        $user = User::create($payload);

        $this->auditService->log(
            $user->tenant_id,
            'user_created',
            "Created new system user '{$user->name}' ({$user->email}) with role '{$user->role}'.",
            [
                'user_id' => $user->id,
                'role' => $user->role,
                'tenant_id' => $user->tenant_id,
                'reseller_id' => $user->reseller_id,
                'owner_capabilities_mode' => $isOwnerRole ? ($user->owner_capabilities === null ? 'full' : 'custom') : null,
            ]
        );

        return redirect()->route('owner.users.index')->with('success', "User '{$user->name}' created successfully.");
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, User $user)
    {
        $isSelf = $user->id === Auth::id();
        if ($isSelf) {
            $request->merge([
                'role' => $request->input('role', $user->role),
                'status' => $request->input('status', $user->status),
            ]);
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'string', 'min:7', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'tenant_id' => ['required', 'string'],
            'reseller_id' => ['nullable', 'integer', 'exists:tenant_resellers,id'],
            'role' => ['required', Rule::in($this->allowedRoles())],
            'status' => ['required', 'in:active,inactive,suspended'],
            'password' => ['nullable', 'string', app(\App\Services\Security\SecurityPolicyService::class)->passwordRule()],
            'owner_capability_mode' => ['nullable', 'in:full,custom'],
            'owner_capabilities' => ['nullable', 'array'],
            'owner_capabilities.*' => ['string', Rule::in(config('owner_capabilities', []))],
        ], [
            'phone.required' => __('Phone number is required.'),
            'phone.regex' => __('Please enter a valid phone number.'),
            'tenant_id.required' => __('Please select an organization (Owner Panel or ISP).'),
        ]);

        $validator->after(function ($v) use ($request, $user, $isSelf): void {
            $this->validateRoleScope($v, $request, $isSelf, $user);
        });

        if ($validator->fails()) {
            return redirect()->route('owner.users.index')
                ->withErrors($validator)
                ->withInput($request->except('password'))
                ->with('user_modal', 'edit')
                ->with('user_modal_id', $user->id);
        }

        $validated = $validator->validated();
        $newRole = $validated['role'];
        $newStatus = $validated['status'];

        if ($isSelf && ($newStatus !== 'active' || $newRole !== $user->role)) {
            return back()->with('error', 'You cannot disable or demote your own owner account.');
        }
        if ($this->isProtectedOwner($user) && $newRole !== $user->role && $this->activeOwnerCount() <= 1) {
            return back()->with('error', 'The last active super-admin cannot be demoted.');
        }
        if ($this->isProtectedOwner($user) && $newStatus !== 'active' && $this->activeOwnerCount() <= 1) {
            return back()->with('error', 'The last active super-admin cannot be disabled.');
        }

        $isOwnerRole = in_array($newRole, ['owner', 'super_admin'], true);
        $isResellerRole = str_starts_with($newRole, 'reseller_');
        $resolvedTenantId = trim($validated['tenant_id']) === 'owner' ? null : (int) $validated['tenant_id'];

        $payload = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => trim($validated['phone']),
            'tenant_id' => $resolvedTenantId,
            'reseller_id' => $isResellerRole ? ($validated['reseller_id'] ?? null) : null,
            'role' => $newRole,
            'status' => $newStatus,
            'owner_capabilities' => $this->resolveOwnerCapabilities($request, $newRole),
        ];

        $shouldRevokeSessions = $newStatus !== 'active' && $user->status === 'active';

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
            $payload['password_changed_at'] = now();
            $shouldRevokeSessions = true;
        }

        if ($shouldRevokeSessions) {
            $payload['remember_token'] = Str::random(60);
        }

        $user->update($payload);

        if ($shouldRevokeSessions && ! $isSelf) {
            $this->revokeUserSessions($user->id);
        }

        $this->auditService->log(
            $user->tenant_id,
            'user_updated',
            "Updated user profile for '{$user->name}' ({$user->email}).",
            [
                'user_id' => $user->id,
                'role' => $user->role,
                'status' => $user->status,
                'tenant_id' => $user->tenant_id,
                'reseller_id' => $user->reseller_id,
                'owner_capabilities_mode' => $isOwnerRole ? ($user->owner_capabilities === null ? 'full' : 'custom') : null,
            ]
        );

        return redirect()->route('owner.users.index')->with('success', "User '{$user->name}' updated successfully.");
    }

    /**
     * Reset the password for a specific user.
     */
    public function resetPassword(Request $request, User $user)
    {
        $validator = Validator::make($request->all(), [
            'password' => ['required', 'string', app(\App\Services\Security\SecurityPolicyService::class)->passwordRule()],
        ]);

        if ($validator->fails()) {
            if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
                return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
            }

            return redirect()->route('owner.users.index')
                ->withErrors($validator)
                ->with('user_modal', 'reset_password')
                ->with('user_modal_id', $user->id);
        }

        $user->update([
            'password' => Hash::make($request->password),
            'password_changed_at' => now(),
            'remember_token' => Str::random(60),
        ]);

        if ($user->id !== Auth::id()) {
            $this->revokeUserSessions($user->id);
        }

        $this->auditService->log(
            $user->tenant_id,
            'password_reset',
            "Platform Owner reset password for user '{$user->name}' ({$user->email}).",
            ['user_id' => $user->id]
        );

        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'message' => "Password for '{$user->name}' has been reset successfully.",
            ]);
        }

        return back()->with('success', "Password for user '{$user->name}' has been reset successfully.");
    }

    /**
     * Toggle the active/inactive status of a user.
     */
    public function toggleStatus(Request $request, User $user)
    {
        if ($user->id === Auth::id()) {
            $msg = 'You cannot disable your own active super admin account.';
            if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        if ($user->status === 'active' && $this->isProtectedOwner($user) && $this->activeOwnerCount() <= 1) {
            return back()->with('error', 'The last active super-admin cannot be disabled.');
        }

        $newStatus = $user->status === 'active' ? 'inactive' : 'active';
        $updates = ['status' => $newStatus];
        if ($newStatus !== 'active') {
            $updates['remember_token'] = Str::random(60);
        }
        $user->update($updates);

        if ($newStatus !== 'active') {
            $this->revokeUserSessions($user->id);
        }

        $this->auditService->log(
            $user->tenant_id,
            'user_status_toggled',
            "Changed status of user '{$user->name}' ({$user->email}) to '{$newStatus}'.",
            ['user_id' => $user->id, 'status' => $newStatus]
        );

        $stateText = $newStatus === 'active' ? 'activated' : 'deactivated';

        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'status' => $newStatus,
                'message' => "User '{$user->name}' has been {$stateText}.",
            ]);
        }

        return back()->with('success', "User '{$user->name}' has been {$stateText} successfully.");
    }

    /**
     * Remove the specified user.
     */
    public function destroy(Request $request, User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own active super admin account.');
        }

        if ($this->isProtectedOwner($user) && $this->activeOwnerCount() <= 1) {
            return back()->with('error', 'The last active super-admin cannot be deleted.');
        }

        $userName = $user->name;
        $userEmail = $user->email;
        $tenantId = $user->tenant_id;

        $this->revokeUserSessions($user->id);

        $this->auditService->log(
            $tenantId,
            'user_deleted',
            "Deleted user '{$userName}' ({$userEmail}).",
            ['user_id' => $user->id]
        );

        $user->delete();

        return redirect()->route('owner.users.index')->with('success', "User '{$userName}' ({$userEmail}) was removed successfully.");
    }

    /**
     * Impersonate / Direct login as any active user.
     */
    public function impersonate(User $user)
    {
        if (session()->has('impersonator_id')) {
            return back()->with('error', 'End the current impersonation session before starting another one.');
        }

        if ($user->id === Auth::id()) {
            return back()->with('info', 'You are already logged in as this user.');
        }

        if ($user->status !== 'active') {
            return back()->with('error', 'Cannot impersonate an inactive or suspended user account.');
        }

        $this->auditService->log(
            $user->tenant_id,
            'user_impersonated',
            "Super Admin impersonated user '{$user->name}' ({$user->email}, role: {$user->role}).",
            ['target_user_id' => $user->id, 'target_role' => $user->role]
        );

        session()->regenerate();

        session([
            'impersonator_id' => Auth::id(),
            'impersonation_initiator_id' => Auth::id(),
            'impersonated_user_id' => $user->id,
            'impersonated_user_name' => $user->name,
            'impersonated_tenant_id' => $user->tenant_id,
            'impersonated_target_id' => $user->id,
            'impersonated_target_type' => 'user',
            'impersonation_type' => 'user',
            'impersonation_started_at' => now()->toIso8601String(),
            'impersonation_ip' => request()->ip(),
            'impersonation_user_agent' => request()->userAgent(),
        ]);

        Auth::login($user);

        if ($user->isOwner()) {
            return redirect()->route('owner.dashboard')->with('success', "Logged in as {$user->name}.");
        }

        $roleTitle = $user->role_badge['label'] ?? $user->role;
        return redirect()->route('tenant.dashboard')->with('success', "Logged in as {$user->name} ({$roleTitle}).");
    }

    private function validateRoleScope($validator, Request $request, bool $isSelf = false, ?User $editingUser = null): void
    {
        $role = (string) $request->input('role', '');
        $rawTenant = trim((string) $request->input('tenant_id', ''));
        $resellerId = $request->input('reseller_id');
        $isOwnerRole = in_array($role, ['owner', 'super_admin'], true);
        $isResellerRole = str_starts_with($role, 'reseller_');
        $numericTenantId = null;

        if ($rawTenant === 'owner') {
            if (! $isOwnerRole && $role !== '') {
                $validator->errors()->add('tenant_id', __('Please select an ISP organization for non-owner roles.'));
            }
        } elseif ($rawTenant !== '') {
            if (! ctype_digit($rawTenant) || ! Tenant::where('id', (int) $rawTenant)->exists()) {
                $validator->errors()->add('tenant_id', __('Selected organization is invalid.'));
            } else {
                $numericTenantId = (int) $rawTenant;
            }
        }

        if ($isResellerRole) {
            if (empty($resellerId)) {
                $validator->errors()->add('reseller_id', __('Please select a Sub-ISP / Reseller for reseller roles.'));
            } elseif ($numericTenantId !== null) {
                $matches = TenantReseller::where('id', (int) $resellerId)
                    ->where('tenant_id', $numericTenantId)
                    ->exists();
                if (! $matches) {
                    $validator->errors()->add('reseller_id', __('Selected reseller does not belong to the chosen organization.'));
                }
            }
        }

        if ($isOwnerRole) {
            $mode = (string) $request->input('owner_capability_mode', 'custom');
            $caps = array_values(array_unique((array) $request->input('owner_capabilities', [])));
            $actorIsFullOwner = Auth::user()?->owner_capabilities === null;

            if ($mode === 'full' && ! $actorIsFullOwner) {
                $validator->errors()->add('owner_capability_mode', __('Only a full unrestricted Platform Owner can grant full access.'));
            }

            if ($mode === 'custom' && empty($caps)) {
                $validator->errors()->add('owner_capabilities', __('Select at least one capability when using Custom Capabilities mode.'));
            }

            if ($isSelf && $mode === 'custom' && ! in_array('users.update', $caps, true)) {
                $validator->errors()->add('owner_capabilities', __('You cannot remove users.update from your own account.'));
            }
        }
    }

    private function resolveOwnerCapabilities(Request $request, string $newRole): ?array
    {
        if (! in_array($newRole, ['owner', 'super_admin'], true)) {
            return null;
        }

        $mode = (string) $request->input('owner_capability_mode', 'custom');
        if ($mode === 'full' && Auth::user()?->owner_capabilities === null) {
            return null;
        }

        return array_values(array_unique(array_filter((array) $request->input('owner_capabilities', []))));
    }

    private function revokeUserSessions(int $userId): void
    {
        try {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $userId)->delete();
            }
        } catch (\Throwable) {
            // Silently skip if session storage is non-database
        }
    }

    private function nullableTrim(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function allowedRoles(): array
    {
        return [
            'owner', 'super_admin', 'isp_admin', 'isp_manager', 'isp_noc', 'isp_support',
            'isp_lineman', 'isp_technician', 'technician', 'isp_collector', 'collector',
            'reseller_admin', 'reseller_manager', 'reseller_technician', 'reseller_collector',
        ];
    }

    private function isProtectedOwner(User $user): bool
    {
        return in_array($user->role, ['owner', 'super_admin'], true);
    }

    private function activeOwnerCount(): int
    {
        return User::whereIn('role', ['owner', 'super_admin'])
            ->where('status', 'active')
            ->count();
    }
}
