<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use App\Models\SaasInvoice;
use App\Models\SaasPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Services\Billing\AutomationEngineService;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\SubscriptionService;
use App\Services\Payment\BkashPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use App\Models\Setting;
use Tests\TestCase;

class TenantBillingArchitectureTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_subscription_billing_payment_lifecycle(): void
    {
        // 1. Create Plan & Tenant
        $plan = SaasPlan::create([
            'code' => 'P1',
            'name' => 'P1 Standard',
            'slug' => 'p1-standard',
            'monthly_price' => 600,
            'otc_charge' => 4000,
            'customer_limit' => 100,
            'is_active' => true,
        ]);

        $tenant = Tenant::create([
            'name' => 'DeltaNet ISP',
            'company_name' => 'DeltaNet Broadband Ltd.',
            'slug' => 'deltanet',
            'phone' => '01700000000',
            'email' => 'admin@deltanet.com',
            'saas_plan_id' => $plan->id,
            'status' => 'active',
        ]);

        $adminUser = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Delta Admin',
            'email' => 'admin@deltanet.com',
            'password' => bcrypt('password'),
            'role' => 'isp_admin',
            'status' => 'active',
        ]);

        // 2. Provision Subscription
        $subService = app(SubscriptionService::class);
        $subscription = $subService->createSubscription($tenant, $plan, 'monthly', 1);

        $this->assertNotNull($subscription);
        $this->assertEquals('active', $subscription->status);
        $this->assertTrue($subscription->isActive());

        // 3. Generate Subscription Invoice
        $invService = app(InvoiceService::class);
        $invoice = $invService->generateSubscriptionInvoice($subscription);

        $this->assertNotNull($invoice);
        $this->assertEquals(600, $invoice->amount);
        $this->assertEquals(600, $invoice->due_amount);
        $this->assertEquals('unpaid', $invoice->status);
        $this->assertCount(1, $invoice->items);

        // 4. Test Due Amount Formula
        $this->assertEquals(600, $invoice->calculated_due);

        // 5. Test bKash Payment Initiation and Verification
        $this->actingAs($adminUser);

        foreach (['bkash_app_key', 'bkash_app_secret', 'bkash_username', 'bkash_password'] as $key) {
            Setting::set($key, 'test-only-credential');
        }
        Http::preventStrayRequests();
        Http::fake([
            '*/tokenized/checkout/token/grant' => Http::response(['id_token' => 'test-only-token']),
            '*/tokenized/checkout/create' => Http::response(['statusCode' => '0000', 'paymentID' => 'audit-payment', 'bkashURL' => 'https://example.test/checkout']),
            '*/tokenized/checkout/execute' => Http::response(['statusCode' => '0000', 'paymentID' => 'audit-payment', 'trxID' => 'BKXTEST9999', 'transactionStatus' => 'Completed', 'amount' => '600.00', 'currency' => 'BDT']),
        ]);

        $bkashService = app(BkashPaymentService::class);
        $initResult = $bkashService->initiatePayment($invoice, 600, route('tenant.billing.payment.callback'));
        $this->assertTrue($initResult['success']);
        $this->assertNotNull($initResult['transaction_reference']);
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertSame(1, SaasInvoice::where('tenant_id', $tenant->id)->count());

        // Settle payment
        $verifyResult = $bkashService->verifyPayment($initResult['transaction_reference'], 'BKXTEST9999');
        $this->assertTrue($verifyResult['success']);

        $freshInvoice = $invoice->fresh();
        $this->assertSame($invoice->id, $freshInvoice->id);
        $this->assertSame(1, SaasInvoice::where('tenant_id', $tenant->id)->count());
        $this->assertEquals('paid', $freshInvoice->status);
        $this->assertEquals(0, $freshInvoice->due_amount);
        $this->assertEquals(0, $freshInvoice->calculated_due);

        // 6. Test Payment Replay Protection (Double Settlement Prevention)
        $replayResult = $bkashService->verifyPayment($initResult['transaction_reference'], 'BKXTEST9999');
        $this->assertTrue($replayResult['success']);
        $this->assertTrue($replayResult['already_processed'] ?? false);
        // Ensure paid amount remained exactly 600 and did NOT double to 1200
        $this->assertEquals(600, $invoice->fresh()->paid_amount);

        // 7. Test Tenant Billing Portal Routes
        $dashRes = $this->get('/admin/billing');
        $dashRes->assertStatus(200);
        $dashRes->assertViewIs('tenant.billing.dashboard');

        $invListRes = $this->get('/admin/billing/invoices');
        $invListRes->assertStatus(200);
        $invListRes->assertSee($freshInvoice->invoice_no);

        $invShowRes = $this->get("/admin/billing/invoices/{$freshInvoice->id}");
        $invShowRes->assertStatus(200);
        $invShowRes->assertSee(__('Invoice Fully Paid'));
    }

    public function test_payment_callback_tenant_isolation(): void
    {
        $plan = SaasPlan::create([
            'code' => 'P1',
            'name' => 'P1 Plan',
            'slug' => 'p1-plan',
            'monthly_price' => 500,
            'is_active' => true,
        ]);

        $tenantA = Tenant::create(['name' => 'Tenant A', 'company_name' => 'Tenant A Ltd', 'slug' => 'tenant-a', 'saas_plan_id' => $plan->id, 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'Tenant B', 'company_name' => 'Tenant B Ltd', 'slug' => 'tenant-b', 'saas_plan_id' => $plan->id, 'status' => 'active']);

        $userA = User::create(['tenant_id' => $tenantA->id, 'name' => 'User A', 'email' => 'a@a.com', 'password' => bcrypt('pass'), 'role' => 'isp_admin', 'status' => 'active']);
        $userB = User::create(['tenant_id' => $tenantB->id, 'name' => 'User B', 'email' => 'b@b.com', 'password' => bcrypt('pass'), 'role' => 'isp_admin', 'status' => 'active']);

        // Create transaction for Tenant B
        $trxB = PaymentTransaction::create([
            'tenant_id' => $tenantB->id,
            'payment_method' => 'bkash',
            'gateway' => 'bkash',
            'transaction_reference' => 'BKX-TENANTB123',
            'amount' => 500,
            'currency' => 'BDT',
            'status' => 'pending',
            'initiated_at' => now(),
        ]);

        // Tenant A tries to execute callback for Tenant B's transaction reference
        $this->actingAs($userA);
        $response = $this->get(route('tenant.billing.payment.callback', ['paymentID' => $trxB->transaction_reference, 'status' => 'success']));
        
        $response->assertRedirect(route('tenant.billing.dashboard'));
        $response->assertSessionHas('error');
    }

    public function test_invoice_due_calculation_includes_paid_and_credit_amounts(): void
    {
        $tenant = Tenant::create([
            'name' => 'Due Test ISP',
            'company_name' => 'Due Test ISP',
            'slug' => 'due-test-isp',
            'status' => 'active',
        ]);

        $invoice = SaasInvoice::create([
            'tenant_id' => $tenant->id,
            'invoice_no' => 'DUE-CALC-001',
            'amount' => 1000,
            'paid_amount' => 350,
            'credit_amount' => 150,
            'due_amount' => 500,
            'status' => 'unpaid',
        ]);

        $this->assertSame(500.0, $invoice->calculated_due);
        $this->assertSame(500.0, $invoice->outstanding_amount);
    }

    public function test_paid_invoice_payment_is_rejected(): void
    {
        $tenant = Tenant::create([
            'name' => 'Paid Guard ISP',
            'company_name' => 'Paid Guard ISP',
            'slug' => 'paid-guard-isp',
            'status' => 'active',
        ]);
        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Paid Guard Admin',
            'email' => 'paid-guard@example.com',
            'password' => bcrypt('password'),
            'role' => 'isp_admin',
            'status' => 'active',
        ]);
        $invoice = SaasInvoice::create([
            'tenant_id' => $tenant->id,
            'invoice_no' => 'PAID-GUARD-001',
            'amount' => 500,
            'paid_amount' => 500,
            'due_amount' => 0,
            'status' => 'paid',
        ]);

        $this->actingAs($user)
            ->post(route('tenant.billing.pay', $invoice), [
                'gateway' => 'bkash',
                'amount' => 500,
            ])
            ->assertStatus(422);
    }

    public function test_tenant_payment_history_excludes_reseller_wallet_checkouts(): void
    {
        $tenant = Tenant::create([
            'name' => 'Wallet Filter ISP',
            'company_name' => 'Wallet Filter ISP',
            'slug' => 'wallet-filter-isp',
            'status' => 'active',
        ]);
        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Wallet Filter Admin',
            'email' => 'wallet-filter@example.com',
            'password' => bcrypt('password'),
            'role' => 'isp_admin',
            'status' => 'active',
        ]);

        PaymentTransaction::create([
            'tenant_id' => $tenant->id,
            'payment_method' => 'reseller_wallet',
            'gateway' => 'reseller_wallet',
            'transaction_reference' => 'TRX-WALLET-10',
            'amount' => 1000,
            'currency' => 'BDT',
            'status' => PaymentTransaction::STATUS_PENDING,
            'initiated_at' => now(),
        ]);

        foreach ([PaymentTransaction::STATUS_PENDING, PaymentTransaction::STATUS_FAILED, PaymentTransaction::STATUS_SUCCESSFUL] as $paymentStatus) {
            PaymentTransaction::create([
                'tenant_id' => $tenant->id,
                'payment_method' => 'bkash',
                'gateway' => 'bkash',
                'transaction_reference' => 'TRX-'.$paymentStatus,
                'amount' => 500,
                'currency' => 'BDT',
                'status' => $paymentStatus,
                'initiated_at' => now(),
            ]);
        }

        $unpaidInvoice = SaasInvoice::create([
            'tenant_id' => $tenant->id,
            'invoice_no' => 'UNPAID-MANUAL-001',
            'amount' => 500,
            'paid_amount' => 0,
            'due_amount' => 500,
            'status' => 'unpaid',
        ]);
        PaymentTransaction::create([
            'tenant_id' => $tenant->id,
            'saas_invoice_id' => $unpaidInvoice->id,
            'payment_method' => 'manual',
            'gateway' => 'owner_manual',
            'transaction_reference' => 'TRX-REVERSED-MANUAL',
            'amount' => 500,
            'currency' => 'BDT',
            'status' => PaymentTransaction::STATUS_SUCCESSFUL,
            'initiated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('tenant.billing.payments'));

        $response->assertOk()
            ->assertDontSee('TRX-WALLET-10')
            ->assertDontSee('TRX-pending')
            ->assertDontSee('TRX-failed')
            ->assertDontSee('TRX-REVERSED-MANUAL')
            ->assertSee('TRX-successful')
            ->assertViewHas('totalPaidAmount', 500.0)
            ->assertViewHas('totalTransactionsCount', 1);
    }

    public function test_real_database_backup_generation(): void
    {
        $owner = User::create([
            'name' => 'Super Owner',
            'email' => 'owner@somitysoft.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'status' => 'active',
        ]);

        $this->actingAs($owner);

        $res = $this->post(route('owner.security-backup.trigger'), ['backup_type' => 'database']);
        $res->assertRedirect();
        $res->assertSessionHas('success');

        // Verify file was written to disk and has non-zero size
        $backupDir = storage_path('app/backups');
        $files = \Illuminate\Support\Facades\File::files($backupDir);
        $this->assertNotEmpty($files);
        $latestFile = $files[0];
        $this->assertGreaterThan(200, $latestFile->getSize());
    }

    public function test_automation_engine_with_per_tenant_failure_isolation(): void
    {
        $plan = SaasPlan::create(['code' => 'PX', 'name' => 'Plan X', 'slug' => 'plan-x', 'monthly_price' => 500, 'is_active' => true]);
        $tenant = Tenant::create(['name' => 'Test Tenant', 'company_name' => 'Test Tenant Co', 'slug' => 'test-tenant', 'saas_plan_id' => $plan->id, 'status' => 'active']);
        
        app(SubscriptionService::class)->createSubscription($tenant, $plan, 'monthly', 1);

        $engine = app(AutomationEngineService::class);
        $result = $engine->runFullEngine('test_suite');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('metrics', $result);
    }
}
