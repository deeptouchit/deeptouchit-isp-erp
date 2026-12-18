<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckTenantSubscription;
use App\Http\Middleware\ResolveTenantFromHost;
use App\Models\SaasInvoice;
use App\Models\SaasPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\TrialRegistration;
use App\Models\User;
use App\Services\Tenant\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicTrialOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_plans_shows_only_active_plans(): void
    {
        SaasPlan::create([
            'name' => 'Active Starter',
            'slug' => 'active-starter',
            'code' => 'ACT1',
            'customer_limit' => 500,
            'monthly_price' => 1000,
            'yearly_price' => 10000,
            'is_active' => true,
        ]);

        SaasPlan::create([
            'name' => 'Hidden Plan',
            'slug' => 'hidden-plan',
            'code' => 'HID1',
            'customer_limit' => 100,
            'monthly_price' => 500,
            'is_active' => false,
        ]);

        $response = $this->get('/plans');
        $response->assertOk();
        $response->assertSee('Active Starter');
        $response->assertDontSee('Hidden Plan');
    }

    public function test_inactive_plan_is_blocked_from_trial_signup(): void
    {
        $plan = SaasPlan::create([
            'name' => 'Inactive Plan',
            'slug' => 'inactive-plan',
            'code' => 'INA1',
            'customer_limit' => 100,
            'monthly_price' => 500,
            'is_active' => false,
        ]);

        $this->get("/plans/{$plan->slug}/trial")->assertNotFound();
    }

    public function test_reserved_slug_is_rejected_on_trial_signup(): void
    {
        $plan = SaasPlan::create([
            'name' => 'Pro Plan',
            'slug' => 'pro-plan',
            'code' => 'PRO1',
            'customer_limit' => 1000,
            'monthly_price' => 2000,
            'is_active' => true,
        ]);

        $response = $this->post("/plans/{$plan->slug}/trial", [
            'company_name' => 'Test ISP',
            'admin_name' => 'Admin User',
            'email' => 'admin@testisp.com',
            'phone' => '01711111111',
            'slug' => 'owner',
            'billing_cycle' => 'monthly',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertSessionHasErrors('slug');
        $this->assertDatabaseCount('tenants', 0);
    }

    public function test_duplicate_email_or_phone_is_blocked_from_repeat_trial(): void
    {
        $plan = SaasPlan::create([
            'name' => 'Pro Plan',
            'slug' => 'pro-plan-2',
            'code' => 'PRO2',
            'customer_limit' => 1000,
            'monthly_price' => 2000,
            'is_active' => true,
        ]);

        TrialRegistration::create([
            'saas_plan_id' => $plan->id,
            'company_name' => 'First ISP',
            'admin_name' => 'First',
            'email' => 'repeat@isp.com',
            'normalized_phone' => '8801711111111',
            'slug' => 'firstisp',
            'billing_cycle' => 'monthly',
            'password_hash' => Hash::make('secret123'),
            'otp_hash' => Hash::make('123456'),
            'otp_expires_at' => now()->addMinutes(10),
            'status' => 'provisioned',
        ]);

        $response = $this->post("/plans/{$plan->slug}/trial", [
            'company_name' => 'Second ISP',
            'admin_name' => 'Second',
            'email' => 'repeat@isp.com',
            'phone' => '01711111111',
            'slug' => 'secondisp',
            'billing_cycle' => 'monthly',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_otp_verification_provisions_3_day_trial_without_fake_paid_invoice(): void
    {
        $plan = SaasPlan::create([
            'name' => 'Growth ISP',
            'slug' => 'growth-isp',
            'code' => 'GRW1',
            'customer_limit' => 1500,
            'monthly_price' => 2500,
            'yearly_price' => 25000,
            'sms_parts_per_cycle' => 500,
            'allow_radius' => true,
            'is_active' => true,
        ]);

        $otp = '654321';
        $registration = TrialRegistration::create([
            'saas_plan_id' => $plan->id,
            'company_name' => 'SpeedNet ISP',
            'admin_name' => 'Rahim',
            'email' => 'rahim@speednet.com',
            'normalized_phone' => '8801712345678',
            'slug' => 'speednet',
            'billing_cycle' => 'yearly',
            'password_hash' => Hash::make('secret123'),
            'otp_hash' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10),
            'status' => 'pending_otp',
        ]);

        $response = $this->withSession(['trial_registration_id' => $registration->id])
            ->post('/trial/verify-otp', ['otp' => $otp]);

        $response->assertRedirect(route('tenant.dashboard'));

        $tenant = Tenant::where('slug', 'speednet')->first();
        $this->assertNotNull($tenant);
        $this->assertSame('trial', $tenant->status);
        $this->assertSame($plan->id, $tenant->saas_plan_id);
        $this->assertTrue($tenant->subscription_expires_at->isFuture());
        $this->assertSame(0, SaasInvoice::where('tenant_id', $tenant->id)->count());

        $subscription = TenantSubscription::where('tenant_id', $tenant->id)->first();
        $this->assertNotNull($subscription);
        $this->assertSame('trial', $subscription->status);
        $this->assertSame('yearly', $subscription->billing_cycle);
    }

    public function test_expired_otp_is_rejected(): void
    {
        $plan = SaasPlan::create([
            'name' => 'Starter',
            'slug' => 'starter-exp',
            'code' => 'EXP1',
            'customer_limit' => 500,
            'monthly_price' => 1000,
            'is_active' => true,
        ]);

        $registration = TrialRegistration::create([
            'saas_plan_id' => $plan->id,
            'company_name' => 'Exp ISP',
            'admin_name' => 'Exp',
            'email' => 'exp@isp.com',
            'normalized_phone' => '8801799999999',
            'slug' => 'expisp',
            'billing_cycle' => 'monthly',
            'password_hash' => Hash::make('secret123'),
            'otp_hash' => Hash::make('123456'),
            'otp_expires_at' => now()->subMinute(),
            'status' => 'pending_otp',
        ]);

        $response = $this->withSession(['trial_registration_id' => $registration->id])
            ->post('/trial/verify-otp', ['otp' => '123456']);

        $response->assertRedirect(route('plans.index'));
        $this->assertDatabaseCount('tenants', 0);
    }

    public function test_host_resolution_allows_unexpired_trial_and_blocks_expired_trial(): void
    {
        config(['app.url' => 'https://tithidigital.com']);

        $plan = SaasPlan::create([
            'name' => 'Starter',
            'slug' => 'starter-host',
            'code' => 'HST1',
            'customer_limit' => 500,
            'monthly_price' => 1000,
            'is_active' => true,
        ]);

        $activeTrial = Tenant::create([
            'name' => 'Active Trial',
            'company_name' => 'Active Trial',
            'slug' => 'activetrial',
            'domain_mode' => 'platform',
            'primary_domain' => 'platform',
            'domain_status' => 'verified',
            'saas_plan_id' => $plan->id,
            'status' => 'trial',
            'subscription_expires_at' => now()->addDays(2),
        ]);

        $expiredTrial = Tenant::create([
            'name' => 'Expired Trial',
            'company_name' => 'Expired Trial',
            'slug' => 'expiredtrial',
            'domain_mode' => 'platform',
            'primary_domain' => 'platform',
            'domain_status' => 'verified',
            'saas_plan_id' => $plan->id,
            'status' => 'trial',
            'subscription_expires_at' => now()->subHour(),
        ]);

        $middleware = new ResolveTenantFromHost();

        $req1 = Request::create('https://activetrial.tithidigital.com/admin/dashboard');
        $res1 = $middleware->handle($req1, fn ($r) => response('OK', 200));
        $this->assertSame(200, $res1->getStatusCode());
        $this->assertSame($activeTrial->id, $req1->attributes->get('resolved_tenant')->id);

        $req2 = Request::create('https://expiredtrial.tithidigital.com/admin/dashboard');
        $res2 = $middleware->handle($req2, fn ($r) => response('OK', 200));
        $this->assertSame(503, $res2->getStatusCode());
    }

    public function test_activate_trial_creates_unpaid_invoice_without_duplicates(): void
    {
        $plan = SaasPlan::create([
            'name' => 'Pro Plan',
            'slug' => 'pro-act',
            'code' => 'ACTP',
            'customer_limit' => 1000,
            'monthly_price' => 2000,
            'yearly_price' => 20000,
            'is_active' => true,
        ]);

        $provisioned = app(TenantProvisioningService::class)->provision([
            'name' => 'Trial ISP',
            'company_name' => 'Trial ISP',
            'slug' => 'trialisp',
            'phone' => '8801712340000',
            'email' => 'trial@isp.com',
            'saas_plan_id' => $plan->id,
            'admin_name' => 'Admin',
            'admin_email' => 'trial@isp.com',
            'admin_password' => 'secret123',
            'billing_cycle' => 'yearly',
        ], TenantProvisioningService::MODE_TRIAL);

        $this->actingAs($provisioned['user']);

        $res1 = $this->post(route('tenant.billing.activate-trial'));
        $invoice = SaasInvoice::where('tenant_id', $provisioned['tenant']->id)->first();
        $this->assertNotNull($invoice);
        $this->assertSame('unpaid', $invoice->status);
        $this->assertEquals(20000.00, (float) $invoice->amount);
        $res1->assertRedirect(route('tenant.billing.invoice.show', $invoice));

        // Second click must reuse the same unpaid invoice
        $res2 = $this->post(route('tenant.billing.activate-trial'));
        $res2->assertRedirect(route('tenant.billing.invoice.show', $invoice));
        $this->assertSame(1, SaasInvoice::where('tenant_id', $provisioned['tenant']->id)->count());
    }

    public function test_owner_manual_provisioning_regression_creates_paid_invoice(): void
    {
        $plan = SaasPlan::create([
            'name' => 'Enterprise',
            'slug' => 'enterprise-reg',
            'code' => 'ENT1',
            'customer_limit' => 5000,
            'monthly_price' => 5000,
            'otc_charge' => 1000,
            'is_active' => true,
        ]);

        $provisioned = app(TenantProvisioningService::class)->provision([
            'name' => 'Paid ISP',
            'company_name' => 'Paid ISP',
            'slug' => 'paidisp',
            'phone' => '8801798765432',
            'email' => 'paid@isp.com',
            'saas_plan_id' => $plan->id,
            'admin_name' => 'Paid Admin',
            'admin_email' => 'paid@isp.com',
            'admin_password' => 'secret123',
            'duration_months' => 1,
        ], TenantProvisioningService::MODE_OWNER);

        $this->assertSame('active', $provisioned['tenant']->status);
        $this->assertNotNull($provisioned['invoice']);
        $this->assertSame('paid', $provisioned['invoice']->status);
        $this->assertEquals(6000.00, (float) $provisioned['invoice']->amount);
    }

    public function test_all_authoritative_tenant_statuses_are_supported(): void
    {
        $plan = SaasPlan::create([
            'name' => 'Status Plan',
            'slug' => 'status-plan',
            'code' => 'STS1',
            'customer_limit' => 500,
            'monthly_price' => 1000,
            'is_active' => true,
        ]);

        foreach (['active', 'trial', 'suspended', 'pending', 'cancelled'] as $idx => $status) {
            $tenant = Tenant::create([
                'name' => "Tenant {$status}",
                'company_name' => "Tenant {$status}",
                'slug' => "tenant-{$status}-{$idx}",
                'saas_plan_id' => $plan->id,
                'status' => $status,
            ]);
            $this->assertSame($status, $tenant->status);
        }
    }
}
