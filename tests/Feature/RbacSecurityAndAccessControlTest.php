<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantPermission;
use App\Models\TenantReseller;
use App\Models\TenantRole;
use App\Models\User;
use App\Services\SidebarMenuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RbacSecurityAndAccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function createTenant(string $slug = 'rbac-isp'): Tenant
    {
        return Tenant::create([
            'name' => ucfirst($slug),
            'company_name' => ucfirst($slug) . ' Ltd',
            'slug' => $slug,
            'status' => 'active',
        ]);
    }

    private function createUser(Tenant $tenant, string $role, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'tenant_id' => $tenant->id,
            'role' => $role,
            'is_staff' => true,
            'status' => 'active',
        ], $overrides));
    }

    private function createCustomRole(Tenant $tenant, string $name, array $permissions): TenantRole
    {
        return TenantRole::create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'display_name' => ucwords(str_replace('_', ' ', $name)),
            'color' => 'cyan',
            'icon' => 'fa-shield-halved',
            'is_system' => false,
            'status' => 'active',
            'permissions' => $permissions,
        ]);
    }

    public function test_staff_view_user_cannot_mutate_or_manage_staff_accounts(): void
    {
        $tenant = $this->createTenant('staff-perm-isp');
        TenantRole::ensureDefaultRolesForTenant($tenant->id);
        $this->createCustomRole($tenant, 'hr_viewer', ['staff.view']);

        $viewer = $this->createUser($tenant, 'hr_viewer');
        $target = $this->createUser($tenant, 'isp_support', ['email' => 'target@staff.test']);

        $this->actingAs($viewer)->get(route('tenant.staff.index'))->assertOk();
        $this->actingAs($viewer)->getJson(route('tenant.staff.show', $target->id))->assertOk();

        $this->actingAs($viewer)->postJson(route('tenant.staff.store'), [
            'name' => 'Unauthorized Staff',
            'email' => 'unauth@staff.test',
            'role' => 'isp_support',
            'password' => 'StrongPass123',
        ])->assertForbidden();

        $this->actingAs($viewer)->putJson(route('tenant.staff.update', $target->id), [
            'name' => 'Hacked Name',
            'email' => $target->email,
            'role' => 'isp_admin',
        ])->assertForbidden();

        $this->actingAs($viewer)->postJson(route('tenant.staff.toggle-status', $target->id))->assertForbidden();
        $this->actingAs($viewer)->postJson(route('tenant.staff.reset-password', $target->id), [
            'password' => 'NewPass1234',
        ])->assertForbidden();
        $this->actingAs($viewer)->deleteJson(route('tenant.staff.destroy', $target->id))->assertForbidden();
        $this->actingAs($viewer)->getJson(route('tenant.staff.attendance'))->assertForbidden();
    }

    public function test_staff_attendance_permission_works_independently_of_staff_view(): void
    {
        $tenant = $this->createTenant('attendance-only');
        $this->createCustomRole($tenant, 'shift_marker', ['staff.attendance']);
        $user = $this->createUser($tenant, 'shift_marker');

        $this->actingAs($user)->get(route('tenant.staff.attendance'))->assertOk();
        $this->actingAs($user)->getJson(route('tenant.staff.index'))->assertForbidden();
        $this->actingAs($user)->get(route('tenant.staff.index'))->assertRedirect(route('tenant.dashboard'));
    }

    public function test_staff_and_user_endpoints_validate_role_whitelist_reseller_scope_and_privilege_escalation(): void
    {
        $tenantA = $this->createTenant('tenant-a');
        $tenantB = $this->createTenant('tenant-b');
        TenantRole::ensureDefaultRolesForTenant($tenantA->id);

        $resellerB = TenantReseller::create([
            'tenant_id' => $tenantB->id,
            'name' => 'Other Tenant Reseller',
            'code' => 'RES-B1',
            'status' => 'active',
        ]);

        // Manager with staff.create + settings.rbac (NOT isp_admin/owner)
        $this->createCustomRole($tenantA, 'delegated_manager', [
            'staff.view', 'staff.create', 'staff.edit', 'staff.delete', 'settings.rbac',
        ]);
        $manager = $this->createUser($tenantA, 'delegated_manager');
        $adminA = $this->createUser($tenantA, 'isp_admin', ['email' => 'admina@tenant-a.test']);

        // 1. Unknown/arbitrary role fails validation
        $this->actingAs($manager)->post(route('tenant.staff.store'), [
            'name' => 'Bad Role Staff',
            'email' => 'badrole@tenant-a.test',
            'role' => 'non_existent_role',
            'password' => 'ValidPass123',
        ])->assertSessionHasErrors('role');

        $this->actingAs($manager)->post(route('tenant.users.store'), [
            'name' => 'Bad Role User',
            'email' => 'baduser@tenant-a.test',
            'role' => 'non_existent_role',
            'status' => 'active',
            'password' => 'ValidPass123',
        ])->assertSessionHasErrors('role');

        // 2. Non-isp_admin cannot assign isp_admin or mutate isp_admin
        $this->actingAs($manager)->postJson(route('tenant.staff.store'), [
            'name' => 'Escalated Admin',
            'email' => 'esc@tenant-a.test',
            'role' => 'isp_admin',
            'password' => 'ValidPass123',
        ])->assertForbidden();

        $this->actingAs($manager)->putJson(route('tenant.staff.update', $adminA->id), [
            'name' => 'Tampered Admin',
            'email' => $adminA->email,
            'role' => 'isp_support',
        ])->assertForbidden();

        $this->actingAs($manager)->post(route('tenant.users.reset-password', $adminA->id), [
            'new_password' => 'TamperedPass123',
        ])->assertForbidden();

        // 3. Cross-tenant reseller_id rejected
        $this->actingAs($manager)->post(route('tenant.staff.store'), [
            'name' => 'Cross Tenant Reseller Staff',
            'email' => 'cross@tenant-a.test',
            'role' => 'reseller_admin',
            'reseller_id' => $resellerB->id,
            'password' => 'ValidPass123',
        ])->assertSessionHasErrors('reseller_id');

        // 4. Role change & password reset rotate remember_token
        $support = $this->createUser($tenantA, 'isp_support', [
            'email' => 'support@tenant-a.test',
            'remember_token' => 'initial-token-123',
        ]);

        $this->actingAs($manager)->put(route('tenant.users.update', $support->id), [
            'name' => $support->name,
            'email' => $support->email,
            'role' => 'isp_noc',
            'status' => 'active',
        ])->assertRedirect();

        $support->refresh();
        $this->assertSame('isp_noc', $support->role);
        $this->assertNotSame('initial-token-123', $support->remember_token);
    }

    public function test_settings_modules_enforce_strict_per_module_permissions_without_or_leak(): void
    {
        $tenant = $this->createTenant('strict-settings');
        TenantRole::ensureDefaultRolesForTenant($tenant->id);
        $this->createCustomRole($tenant, 'profile_editor', ['settings.profile']);
        $user = $this->createUser($tenant, 'profile_editor');

        $this->actingAs($user)->get(route('tenant.settings.profile'))->assertOk();
        $this->actingAs($user)->getJson(route('tenant.settings.rbac'))->assertForbidden();
        $this->actingAs($user)->getJson(route('tenant.settings.permissions'))->assertForbidden();
        $this->actingAs($user)->getJson(route('tenant.settings.rbac.assignments'))->assertForbidden();
        $this->actingAs($user)->getJson(route('tenant.settings.backup'))->assertForbidden();
        $this->actingAs($user)->getJson(route('tenant.settings.audit-logs'))->assertForbidden();
        $this->actingAs($user)->getJson(route('tenant.users.index'))->assertForbidden();
    }

    public function test_revoked_permissions_take_immediate_effect_for_collector_and_technician_and_noc_aliases(): void
    {
        app()->setLocale('en');
        $tenant = $this->createTenant('revoked-perms');
        TenantRole::ensureDefaultRolesForTenant($tenant->id);

        // Revoke everything from isp_collector and isp_technician
        TenantRole::where('tenant_id', $tenant->id)
            ->whereIn('name', ['isp_collector', 'isp_technician'])
            ->get()
            ->each(fn (TenantRole $r) => $r->update(['permissions' => []]));

        $collector = $this->createUser($tenant, 'isp_collector');
        $technician = $this->createUser($tenant, 'isp_technician');
        $noc = $this->createUser($tenant, 'isp_noc');

        $this->assertFalse($collector->hasPermission('customers.view'));
        $this->assertFalse($collector->hasPermission('billing.collect'));
        $this->assertFalse($technician->hasPermission('network.routers'));
        $this->assertTrue($noc->hasPermission('network.routers'));
        $this->assertSame('NOC Engineer', $noc->role_badge['label']);

        $this->actingAs($collector)->getJson(route('tenant.collector.due-customers'))->assertForbidden();
        $this->actingAs($technician)->getJson(route('tenant.network.mikrotik'))->assertForbidden();
    }

    public function test_unified_sidebar_menu_renders_strictly_by_permissions_for_non_reseller_roles(): void
    {
        $tenant = $this->createTenant('sidebar-rbac');
        TenantRole::ensureDefaultRolesForTenant($tenant->id);

        // Collector given customers.access + customers.view + settings.profile_access + settings.profile should see Customers & Company Profile, NOT Billing/Staff
        TenantRole::where('tenant_id', $tenant->id)
            ->where('name', 'isp_collector')
            ->firstOrFail()
            ->update(['permissions' => ['dashboard.access', 'customers.access', 'customers.view', 'settings.profile_access', 'settings.profile']]);

        $collector = $this->createUser($tenant, 'isp_collector');
        $menus = SidebarMenuService::resolveForUser($collector);
        $titles = collect($menus)->pluck('title')->all();

        $this->assertContains('Dashboard', $titles);
        $this->assertContains('Customers & CRM', $titles);
        $this->assertContains('Settings & Admin', $titles);
        $this->assertNotContains('Billing & Payment', $titles);
        $this->assertNotContains('Staff & HRM', $titles);

        $settingsMenu = collect($menus)->firstWhere('title', 'Settings & Admin');
        $settingsChildren = collect($settingsMenu['children'])->pluck('title')->all();
        $this->assertSame(['Company Profile'], $settingsChildren);

        // Revoking billing.invoices from isp_manager hides My Subscription even though it is isp_manager
        $managerRole = TenantRole::where('tenant_id', $tenant->id)->where('name', 'isp_manager')->firstOrFail();
        $managerRole->update(['permissions' => ['customers.view']]);
        $manager = $this->createUser($tenant, 'isp_manager');
        $managerTitles = collect(SidebarMenuService::resolveForUser($manager))->pluck('title')->all();
        $this->assertNotContains('My Subscription', $managerTitles);
        $this->assertNotContains('Staff & HRM', $managerTitles);
    }

    public function test_four_separated_access_control_pages_work_end_to_end(): void
    {
        app()->setLocale('en');
        $tenant = $this->createTenant('four-pages');
        TenantRole::ensureDefaultRolesForTenant($tenant->id);
        $admin = $this->createUser($tenant, 'isp_admin');

        // 1. Permissions Catalog page (filterable + full list)
        $this->actingAs($admin)
            ->get(route('tenant.settings.permissions', ['module' => 'staff', 'per_page' => 100]))
            ->assertOk()
            ->assertSee('staff.view');

        $this->actingAs($admin)
            ->get(route('tenant.settings.permissions', ['module' => 'settings', 'per_page' => 100]))
            ->assertOk()
            ->assertSee('settings.rbac');

        // 2. Roles page
        $this->actingAs($admin)
            ->get(route('tenant.settings.rbac'))
            ->assertOk()
            ->assertSee('Operations Manager')
            ->assertSee('Field Technician')
            ->assertSee('Reseller Manager');

        // Create custom role rejects invalid permission key
        $this->actingAs($admin)
            ->post(route('tenant.settings.rbac.store'), [
                'display_name' => 'Custom Auditor',
                'color' => 'cyan',
                'status' => 'active',
                'permissions' => ['invalid.permission.key'],
            ])
            ->assertSessionHasErrors('permissions.0');

        // 3. Role-Permission Assignment page & PUT update
        $managerRole = TenantRole::where('tenant_id', $tenant->id)->where('name', 'isp_manager')->firstOrFail();
        $adminRole = TenantRole::where('tenant_id', $tenant->id)->where('name', 'isp_admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('tenant.settings.rbac.assignments', ['role_id' => $managerRole->id]))
            ->assertOk()
            ->assertSee('Role–Permission Assignment')
            ->assertSee($managerRole->display_name)
            ->assertDontSee($managerRole->display_name . ' (' . $managerRole->name . ')', false);

        $this->actingAs($admin)
            ->put(route('tenant.settings.rbac.assignments.update', $managerRole->id), [
                'permissions' => ['customers.view', 'staff.view'],
            ])
            ->assertRedirect(route('tenant.settings.rbac.assignments', ['role_id' => $managerRole->id]));

        $this->assertEqualsCanonicalizing(['customers.view', 'staff.view'], $managerRole->fresh()->permissions);

        // AJAX JSON update returns saved permissions without redirect
        $this->actingAs($admin)
            ->postJson(route('tenant.settings.rbac.assignments.update', $managerRole->id), [
                '_method' => 'PUT',
                'permissions' => ['customers.view', 'staff.view', 'billing.invoices'],
                'active_menu' => '9_2',
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'permissions' => ['customers.view', 'staff.view', 'billing.invoices'],
            ]);

        $this->assertEqualsCanonicalizing(['customers.view', 'staff.view', 'billing.invoices'], $managerRole->fresh()->permissions);

        // isp_admin cannot have permissions restricted
        $this->actingAs($admin)
            ->putJson(route('tenant.settings.rbac.assignments.update', $adminRole->id), [
                'permissions' => ['customers.view'],
            ])
            ->assertForbidden();

        // 4. Users page + create + password reset check
        $this->actingAs($admin)
            ->get(route('tenant.users.index'))
            ->assertOk()
            ->assertSee($admin->email);

        $this->actingAs($admin)
            ->post(route('tenant.users.store'), [
                'name' => 'NOC User',
                'email' => 'noc@fourpages.test',
                'role' => 'isp_noc',
                'status' => 'active',
                'password' => 'StrongPass#123',
            ])
            ->assertRedirect();

        $created = User::where('email', 'noc@fourpages.test')->firstOrFail();
        $this->assertTrue(Hash::check('StrongPass#123', $created->password));
        $this->assertSame('isp_noc', $created->role);
    }

    public function test_permission_crud_and_split_panel_matrix_with_tenant_isolation(): void
    {
        app()->setLocale('en');
        $tenantA = $this->createTenant('perm-crud-a');
        $tenantB = $this->createTenant('perm-crud-b');

        TenantRole::ensureDefaultRolesForTenant($tenantA->id);
        TenantPermission::ensureDefaultPermissionsForTenant($tenantA->id);
        TenantPermission::ensureDefaultPermissionsForTenant($tenantB->id);

        $adminA = $this->createUser($tenantA, 'isp_admin');

        // 1. Store custom permission with module prefix auto-resolution
        $this->actingAs($adminA)
            ->post(route('tenant.settings.permissions.store'), [
                'module' => 'inventory',
                'custom_module' => 'inventory',
                'name' => 'audit_stock',
                'description' => 'Audit hardware warehouse stock',
            ]); // validate custom requires module=custom OR prefix directly; test custom below

        $this->actingAs($adminA)
            ->post(route('tenant.settings.permissions.store'), [
                'module' => 'custom',
                'custom_module' => 'warehouse',
                'name' => 'audit_stock',
                'description' => 'Audit hardware warehouse stock',
            ])
            ->assertRedirect(route('tenant.settings.permissions'));

        $customPerm = TenantPermission::where('tenant_id', $tenantA->id)
            ->where('name', 'warehouse.audit_stock')
            ->firstOrFail();

        $this->assertFalse($customPerm->is_system);
        $this->assertSame('warehouse', $customPerm->module);

        // Tenant B must not see Tenant A's custom permission
        $this->assertDatabaseMissing('tenant_permissions', [
            'tenant_id' => $tenantB->id,
            'name' => 'warehouse.audit_stock',
        ]);

        // 2. Custom permission appears in Split-Panel Matrix and can be assigned to a role
        $managerRole = TenantRole::where('tenant_id', $tenantA->id)->where('name', 'isp_manager')->firstOrFail();
        $this->actingAs($adminA)
            ->get(route('tenant.settings.rbac.assignments', ['role_id' => $managerRole->id]))
            ->assertOk()
            ->assertSee('warehouse.audit_stock')
            ->assertSee('Customers & CRM');

        $this->actingAs($adminA)
            ->put(route('tenant.settings.rbac.assignments.update', $managerRole->id), [
                'permissions' => ['customers.view', 'warehouse.audit_stock'],
            ])
            ->assertRedirect();

        $managerUser = $this->createUser($tenantA, 'isp_manager');
        $this->assertTrue($managerUser->hasPermission('warehouse.audit_stock'));

        // 3. Updating custom permission renames key across roles too
        $this->actingAs($adminA)
            ->put(route('tenant.settings.permissions.update', $customPerm->id), [
                'name' => 'warehouse.verify_stock',
                'group_name' => $customPerm->group_name,
                'description' => 'Updated stock audit',
            ])
            ->assertRedirect(route('tenant.settings.permissions'));

        $this->assertContains('warehouse.verify_stock', $managerRole->fresh()->permissions);

        // 4. Built-in system permission cannot be deleted, custom permission can be deleted (and stripped from roles)
        $systemPerm = TenantPermission::where('tenant_id', $tenantA->id)->where('is_system', true)->firstOrFail();
        $this->actingAs($adminA)
            ->delete(route('tenant.settings.permissions.destroy', $systemPerm->id))
            ->assertSessionHas('error');

        $this->actingAs($adminA)
            ->delete(route('tenant.settings.permissions.destroy', $customPerm->id))
            ->assertRedirect(route('tenant.settings.permissions'));

        $this->assertDatabaseMissing('tenant_permissions', ['id' => $customPerm->id]);
        $this->assertNotContains('warehouse.verify_stock', $managerRole->fresh()->permissions);
    }

    public function test_zero_permission_isp_manager_sees_no_modules_no_dashboard_data_and_no_superadmin_bypass(): void
    {
        app()->setLocale('en');
        $tenant = $this->createTenant('zero-perm-manager');
        TenantRole::ensureDefaultRolesForTenant($tenant->id);

        $managerRole = TenantRole::where('tenant_id', $tenant->id)->where('name', 'isp_manager')->firstOrFail();
        $managerRole->update(['permissions' => []]);

        // Even with legacy default admin_role = 'Super Administrator', isp_manager has zero privileges
        $manager = $this->createUser($tenant, 'isp_manager', ['admin_role' => 'Super Administrator']);

        $this->assertFalse($manager->isSuperAdmin());
        $this->assertFalse($manager->canDeleteTickets());
        $this->assertFalse($manager->isResellerAdmin());
        $this->assertFalse($manager->hasPermission('customers.view'));
        $this->assertFalse($manager->hasPermission('settings.rbac'));

        $this->actingAs($manager)
            ->get(route('tenant.dashboard'))
            ->assertOk()
            ->assertSee('Limited Workspace Access')
            ->assertDontSee('Recent Customers')
            ->assertDontSee('Recent Collections')
            ->assertDontSee('Monthly Revenue');

        $this->actingAs($manager)->getJson(route('tenant.collector.handover'))->assertForbidden();
        $this->actingAs($manager)->getJson(route('tenant.customers.index'))->assertForbidden();
        $this->actingAs($manager)->getJson(route('tenant.settings.rbac'))->assertForbidden();
    }

    public function test_full_sidebar_module_and_crud_permissions_catalog_is_seeded_and_enforced(): void
    {
        app()->setLocale('en');
        $tenant = $this->createTenant('full-perm-catalog');
        TenantPermission::syncCatalogForTenant($tenant->id);
        TenantRole::ensureDefaultRolesForTenant($tenant->id);

        $admin = $this->createUser($tenant, 'isp_admin');

        $expectedModules = [
            'dashboard',
            'subscription',
            'upstream',
            'network',
            'resellers',
            'staff',
            'customers',
            'billing',
            'reports',
            'support',
            'settings',
            'users',
        ];

        $seededModules = TenantPermission::where('tenant_id', $tenant->id)
            ->pluck('module')
            ->unique()
            ->values()
            ->all();

        foreach ($expectedModules as $mod) {
            $this->assertContains($mod, $seededModules);
        }

        // Verify CRUD and submenu permission keys exist on Permissions directory & Split-Panel Assignments
        $this->actingAs($admin)
            ->get(route('tenant.settings.permissions', ['module' => 'users', 'per_page' => 100]))
            ->assertOk()
            ->assertSee('users.view')
            ->assertSee('users.create')
            ->assertSee('users.edit')
            ->assertSee('users.delete');

        $managerRole = TenantRole::where('tenant_id', $tenant->id)->where('name', 'isp_manager')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('tenant.settings.rbac.assignments', ['role_id' => $managerRole->id]))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('ONU / ONT')
            ->assertSee('Bandwidth Allocation')
            ->assertSee('Paid Invoices')
            ->assertSee('Payment Gateways')
            ->assertSee('dashboard.view')
            ->assertSee('subscription.view')
            ->assertSee('network.queues')
            ->assertSee('users.create')
            ->assertSee('customers.zones');

        // Subscriber viewer cannot create, edit, delete, or open Coverage Zones
        $this->createCustomRole($tenant, 'crm_viewer', ['customers.view']);
        $crmViewer = $this->createUser($tenant, 'crm_viewer');
        $this->actingAs($crmViewer)->get(route('tenant.customers.index'))->assertOk();
        $this->actingAs($crmViewer)->getJson(route('tenant.customers.create'))->assertForbidden();
        $this->actingAs($crmViewer)->getJson(route('tenant.customers.zones'))->assertForbidden();
        $this->actingAs($crmViewer)->postJson(route('tenant.customers.store'), [])->assertForbidden();

        // Users viewer can read /admin/users but cannot create/edit/delete/reset users
        $this->createCustomRole($tenant, 'user_auditor', ['users.view']);
        $userAuditor = $this->createUser($tenant, 'user_auditor');
        $this->actingAs($userAuditor)->get(route('tenant.users.index'))->assertOk();
        $this->actingAs($userAuditor)->postJson(route('tenant.users.store'), [
            'name' => 'Blocked',
            'email' => 'blocked@user.test',
            'role' => 'isp_support',
            'status' => 'active',
            'password' => 'Pass12345',
        ])->assertForbidden();

        // Collector with billing.invoices + billing.collect cannot access SaaS My Subscription
        $collector = $this->createUser($tenant, 'isp_collector');
        $collectorMenus = collect(SidebarMenuService::resolveForUser($collector))->pluck('title')->all();
        $this->assertNotContains('My Subscription', $collectorMenus);
        $this->actingAs($collector)->getJson(route('tenant.billing.dashboard'))->assertForbidden();
        $this->actingAs($collector)->getJson(route('tenant.billing.invoices'))->assertForbidden();
    }

    public function test_customer_profile_header_actions_and_routes_enforce_granular_permissions(): void
    {
        app()->setLocale('en');
        $tenant = $this->createTenant('cust-perms');
        TenantPermission::syncCatalogForTenant($tenant->id);
        TenantRole::ensureDefaultRolesForTenant($tenant->id);

        $admin = $this->createUser($tenant, 'isp_admin');
        $collector = $this->createUser($tenant, 'isp_collector');

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'assigned_collector_id' => $collector->id,
            'customer_id' => 'CUST802',
            'name' => 'Header Perms Subscriber',
            'username' => 'cust802',
            'password' => 'secret123',
            'phone' => '01700000802',
            'monthly_bill' => 500,
            'due_amount' => 500,
            'status' => 'active',
        ]);

        // 1. RBAC assignments matrix includes all new granular customer action permissions
        $managerRole = TenantRole::where('tenant_id', $tenant->id)->where('name', 'isp_manager')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('tenant.settings.rbac.assignments', ['role_id' => $managerRole->id]))
            ->assertOk()
            ->assertSee('customers.pppoe_edit')
            ->assertSee('customers.package_edit')
            ->assertSee('customers.bill_edit')
            ->assertSee('customers.cycle_edit')
            ->assertSee('customers.due_edit')
            ->assertSee('customers.transfer_reseller')
            ->assertSee('customers.note_edit');

        // 2. Collector (with billing.invoices + billing.collect + customers.view) cannot see or invoke bill/cycle/due/package/pppoe/transfer/note actions
        $this->actingAs($collector)
            ->get(route('tenant.customers.show', $customer->id))
            ->assertOk()
            ->assertSee('@click="openRxtxModal()"', false)
            ->assertSee(route('tenant.collector.collect-page', ['customer' => $customer->id, 'return_to' => 'customer']))
            ->assertDontSee('Update Profile')
            ->assertDontSee('Change Credentials')
            ->assertDontSee('Diagnose Optical Line')
            ->assertDontSee('@click="openModifyBillModal()"', false)
            ->assertDontSee('@click="openBillingCycleModal()"', false)
            ->assertDontSee('@click="openDueModal()"', false)
            ->assertDontSee('@click="openPppoeModal()"', false)
            ->assertDontSee('@click="openPackageModal()"', false)
            ->assertDontSee('@click="openTransferModal()"', false)
            ->assertDontSee('@click="openNoteModal()"', false);

        $this->actingAs($collector)->postJson(route('tenant.customers.update-monthly-bill', $customer->id), ['monthly_bill' => 100])->assertForbidden();
        $this->actingAs($collector)->postJson(route('tenant.customers.update-billing-cycle', $customer->id), ['expiry_date' => '2027-01-01'])->assertForbidden();
        $this->actingAs($collector)->postJson(route('tenant.customers.update-due-balance', $customer->id), ['due_amount' => 0])->assertForbidden();
        $this->actingAs($collector)->postJson(route('tenant.customers.update-pppoe', $customer->id), ['username' => 'hacked'])->assertForbidden();
        $this->actingAs($collector)->postJson(route('tenant.customers.update-package', $customer->id), ['package_id' => 1])->assertForbidden();
        $this->actingAs($collector)->postJson(route('tenant.customers.transfer-reseller', $customer->id), ['target_type' => 'isp'])->assertForbidden();
        $this->actingAs($collector)->postJson(route('tenant.customers.update-note', $customer->id), ['remarks' => 'test'])->assertForbidden();

        // 3. Custom role with ONLY customers.view + customers.bill_edit sees only Modify Monthly Bill (plus Live RX/TX), not Due/Cycle/Transfer
        $this->createCustomRole($tenant, 'bill_editor_only', ['customers.access', 'customers.view', 'customers.bill_edit']);
        $billEditor = $this->createUser($tenant, 'bill_editor_only');

        $this->actingAs($billEditor)
            ->get(route('tenant.customers.show', $customer->id))
            ->assertOk()
            ->assertSee('@click="openModifyBillModal()"', false)
            ->assertSee('@click="openRxtxModal()"', false)
            ->assertDontSee('@click="openDueModal()"', false)
            ->assertDontSee('@click="openBillingCycleModal()"', false)
            ->assertDontSee('@click="openTransferModal()"', false);

        $this->actingAs($billEditor)
            ->postJson(route('tenant.customers.update-monthly-bill', $customer->id), ['monthly_bill' => 650])
            ->assertOk();
        $this->assertSame(650.0, (float) $customer->fresh()->monthly_bill);
        $this->actingAs($billEditor)->postJson(route('tenant.customers.update-due-balance', $customer->id), ['due_amount' => 0])->assertForbidden();

        // 4. customers.edit alone must NOT bypass customers.status_toggle
        $this->createCustomRole($tenant, 'profile_editor_no_toggle', ['customers.access', 'customers.view', 'customers.edit']);
        $editorNoToggle = $this->createUser($tenant, 'profile_editor_no_toggle');

        $this->actingAs($editorNoToggle)
            ->get(route('tenant.customers.show', $customer->id))
            ->assertOk()
            ->assertDontSee('@click="openStatusModal()"', false);
        $this->actingAs($editorNoToggle)->postJson(route('tenant.customers.toggle-status', $customer->id))->assertForbidden();
        $this->actingAs($editorNoToggle)->postJson(route('tenant.customers.update-status', $customer->id), ['status' => 'suspended'])->assertForbidden();
    }
}
