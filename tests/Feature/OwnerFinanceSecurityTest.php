<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerFinanceSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_read_routes_have_view_capabilities(): void
    {
        $this->assertRouteMiddleware('owner.billing.index', 'owner.capability:billing.view');
        $this->assertRouteMiddleware('owner.subscriptions.index', 'owner.capability:subscriptions.view');
        $this->assertRouteMiddleware('owner.payments.index', 'owner.capability:payments.view');
        $this->assertRouteMiddleware('owner.transactions.index', 'owner.capability:transactions.view');
        $this->assertRouteMiddleware('owner.wallets.index', 'owner.capability:wallets.view');
    }

    public function test_finance_mutation_routes_have_manage_capabilities(): void
    {
        $this->assertRouteMiddleware('owner.billing.store', 'owner.capability:billing.manage');
        $this->assertRouteMiddleware('owner.billing.update', 'owner.capability:billing.manage');
        $this->assertRouteMiddleware('owner.subscriptions.store', 'owner.capability:subscriptions.manage');
        $this->assertRouteMiddleware('owner.subscriptions.renew', 'owner.capability:subscriptions.manage');
        $this->assertRouteMiddleware('owner.subscriptions.status', 'owner.capability:subscriptions.manage');
        $this->assertRouteMiddleware('owner.wallets.adjust', 'owner.capability:wallets.manage');
        $this->assertRouteMiddleware('owner.billing.wallets.adjust', 'owner.capability:wallets.manage');
    }

    public function test_owner_mutation_routes_are_capability_protected(): void
    {
        $this->assertRouteMiddleware('owner.plans.store', 'owner.capability:plans.manage');
        $this->assertRouteMiddleware('owner.plans.update', 'owner.capability:plans.manage');
        $this->assertRouteMiddleware('owner.plans.toggle', 'owner.capability:plans.manage');
        $this->assertRouteMiddleware('owner.users.store', 'owner.capability:users.create');
        $this->assertRouteMiddleware('owner.users.update', 'owner.capability:users.update');
        $this->assertRouteMiddleware('owner.users.destroy', 'owner.capability:users.delete');
        $this->assertRouteMiddleware('owner.automation.dispatch', 'owner.capability:automation.dispatch');
        $this->assertRouteMiddleware('owner.automation.failed-jobs.retry', 'owner.capability:automation.dispatch');
        $this->assertRouteMiddleware('owner.automation.failed-jobs.flush', 'owner.capability:automation.dispatch');
    }

    public function test_owner_without_capability_cannot_mutate_plans(): void
    {
        $owner = \App\Models\User::factory()->create([
            'role' => 'owner',
            'status' => 'active',
            'owner_capabilities' => ['plans.view'],
        ]);

        $this->actingAs($owner)
            ->post(route('owner.plans.store'), [])
            ->assertForbidden();
    }

    public function test_sidebar_hides_modules_without_capability(): void
    {
        $owner = \App\Models\User::factory()->create([
            'role' => 'owner',
            'status' => 'active',
            'owner_capabilities' => ['dashboard.view'],
        ]);

        $this->actingAs($owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertDontSee(route('owner.plans.index'))
            ->assertDontSee(route('owner.network-engines.index'))
            ->assertDontSee(route('owner.settings.branding'));
    }

    public function test_plan_status_change_creates_audit_entry(): void
    {
        $owner = \App\Models\User::factory()->create([
            'role' => 'owner',
            'status' => 'active',
        ]);
        $plan = \App\Models\SaasPlan::create([
            'code' => 'AUDIT-1',
            'slug' => 'audit-plan',
            'name' => 'Audit Plan',
            'customer_limit' => 100,
            'monthly_price' => 500,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->post(route('owner.plans.toggle', $plan))
            ->assertRedirect();

        $this->assertDatabaseHas('tenant_activity_logs', [
            'event_type' => 'plan_status_toggled',
            'actor_id' => $owner->id,
        ]);
    }

    public function test_plan_sms_limit_is_saved_and_updated(): void
    {
        $owner = \App\Models\User::factory()->create(['role' => 'owner', 'status' => 'active']);

        $this->actingAs($owner)->post(route('owner.plans.store'), [
            'name' => 'SMS Limit Plan',
            'customer_limit' => 100,
            'sms_parts_per_cycle' => 275,
            'otc_charge' => 0,
            'monthly_price' => 1000,
            'olt_limit' => 1,
            'mikrotik_limit' => 1,
            'reseller_limit' => 0,
        ])->assertRedirect();

        $plan = \App\Models\SaasPlan::where('name', 'SMS Limit Plan')->firstOrFail();
        $this->assertSame(275, $plan->sms_parts_per_cycle);

        $this->actingAs($owner)->put(route('owner.plans.update', $plan), [
            'name' => $plan->name,
            'customer_limit' => 100,
            'sms_parts_per_cycle' => 400,
            'otc_charge' => 0,
            'monthly_price' => 1000,
            'olt_limit' => 1,
            'mikrotik_limit' => 1,
            'reseller_limit' => 0,
        ])->assertRedirect();

        $this->assertSame(400, $plan->fresh()->sms_parts_per_cycle);
    }

    public function test_owner_can_toggle_tenant_sms_service_and_audit_it(): void
    {
        $owner = \App\Models\User::factory()->create(['role' => 'owner', 'status' => 'active']);
        $tenant = \App\Models\Tenant::create([
            'name' => 'SMS Toggle ISP', 'company_name' => 'SMS Toggle ISP Ltd',
            'slug' => 'sms-toggle-isp', 'status' => 'active', 'platform_sms_enabled' => false,
        ]);

        $this->actingAs($owner)->post(route('owner.tenants.toggle-sms-access', $tenant))->assertRedirect();

        $this->assertTrue((bool) $tenant->fresh()->platform_sms_enabled);
        $this->assertDatabaseHas('tenant_activity_logs', [
            'tenant_id' => $tenant->id,
            'event_type' => 'tenant_sms_access_toggled',
        ]);
    }

    private function assertRouteMiddleware(string $name, string $expected): void
    {
        $route = Route::getRoutes()->getByName($name);
        $this->assertNotNull($route, "Route {$name} must exist.");
        $this->assertContains($expected, $route->middleware(), "Route {$name} must use {$expected}.");
    }
}
