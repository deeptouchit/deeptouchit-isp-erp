<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\PaymentTransaction;
use App\Models\SaasInvoice;
use App\Models\Tenant;
use App\Models\User;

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

    public function test_successful_tenant_payment_appears_in_owner_settlements(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'status' => 'active',
            'owner_capabilities' => ['payments.view'],
        ]);
        $tenant = Tenant::create([
            'name' => 'Cross Panel ISP',
            'company_name' => 'Cross Panel ISP Ltd',
            'slug' => 'cross-panel-isp',
            'status' => 'active',
        ]);
        $invoice = SaasInvoice::create([
            'tenant_id' => $tenant->id,
            'invoice_no' => 'CROSS-PANEL-001',
            'amount' => 500,
            'paid_amount' => 500,
            'due_amount' => 0,
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $successful = PaymentTransaction::create([
            'tenant_id' => $tenant->id,
            'saas_invoice_id' => $invoice->id,
            'payment_method' => 'bkash',
            'gateway' => 'bkash',
            'transaction_reference' => 'CROSS-TRX-001',
            'amount' => 500,
            'currency' => 'BDT',
            'status' => PaymentTransaction::STATUS_SUCCESSFUL,
            'initiated_at' => now(),
            'completed_at' => now(),
        ]);
        PaymentTransaction::create([
            'tenant_id' => $tenant->id,
            'saas_invoice_id' => $invoice->id,
            'payment_method' => 'bkash',
            'gateway' => 'bkash',
            'transaction_reference' => 'CROSS-TRX-PENDING',
            'amount' => 500,
            'currency' => 'BDT',
            'status' => PaymentTransaction::STATUS_PENDING,
            'initiated_at' => now(),
        ]);

        $response = $this->actingAs($owner)->get(route('owner.payments.index'));

        $response->assertOk()
            ->assertSee($successful->transaction_reference)
            ->assertSee($invoice->invoice_no)
            ->assertDontSee('CROSS-TRX-PENDING');
    }

    public function test_reversing_manual_settlement_removes_it_from_successful_payments(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'status' => 'active',
            'owner_capabilities' => ['billing.manage'],
        ]);
        $tenant = Tenant::create([
            'name' => 'Manual Settlement ISP',
            'company_name' => 'Manual Settlement ISP',
            'slug' => 'manual-settlement-isp',
            'status' => 'active',
        ]);
        $invoice = SaasInvoice::create([
            'tenant_id' => $tenant->id,
            'invoice_no' => 'MANUAL-REVERSAL-001',
            'amount' => 500,
            'paid_amount' => 0,
            'due_amount' => 500,
            'status' => 'unpaid',
        ]);

        $this->actingAs($owner)->post(route('owner.billing.toggle-status', $invoice))->assertRedirect();
        $payment = PaymentTransaction::where('saas_invoice_id', $invoice->id)->firstOrFail();
        $this->assertSame(PaymentTransaction::STATUS_SUCCESSFUL, $payment->status);

        $this->post(route('owner.billing.toggle-status', $invoice))->assertRedirect();
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertSame(PaymentTransaction::STATUS_REVERSED, $payment->fresh()->status);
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
