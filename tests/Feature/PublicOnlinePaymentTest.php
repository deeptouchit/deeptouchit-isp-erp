<?php

namespace Tests\Feature;

use App\Jobs\SendPaymentSmsJob;
use App\Models\CustomerPaymentIntent;
use App\Models\SaasPlan;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\TenantReseller;
use App\Models\TenantSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PublicOnlinePaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_domain_resolves_tenant_on_public_payment_online_page(): void
    {
        $this->createVerifiedCustomDomainTenant('tithidigital.com', 'Tithi Digital');

        // Single-tenant primary APP_URL host resolves the sole active tenant
        $baseUrl = rtrim((string) config('app.url', 'http://localhost'), '/');
        $this->get($baseUrl . '/payment/online')
            ->assertOk()
            ->assertSee('Tithi Digital');

        // Multi-tenant SaaS: base app host without resolved tenant returns 404, while custom domain resolves
        $this->createVerifiedCustomDomainTenant('secondisp.com', 'Second ISP');

        $this->get('http://tithidigital.com/payment/online')
            ->assertOk()
            ->assertSee('Tithi Digital')
            ->assertSee('বিল খুঁজুন')
            ->assertSee('বিল পরিশোধের ধাপ');

        $this->get($baseUrl . '/payment/online')->assertNotFound();
    }

    public function test_lookup_requires_otp_and_is_tenant_isolated(): void
    {
        $tenantA = $this->createVerifiedCustomDomainTenant('tithidigital.com', 'Tithi Digital', withSmsQuota: true);
        $tenantB = $this->createVerifiedCustomDomainTenant('otherisp.com', 'Other ISP', withSmsQuota: true);

        Setting::set('sms_provider', 'greenweb');
        Setting::set('sms_api_key', 'test_token');

        $sentOtp = null;
        Http::fake([
            'https://api.greenweb.com.bd/*' => function ($request) use (&$sentOtp) {
                $body = (string) ($request->data()['message'] ?? '');
                if (preg_match('/\b(\d{6})\b/', $body, $m)) {
                    $sentOtp = $m[1];
                }

                return Http::response('Ok: SMS Sent', 200);
            },
        ]);

        $customerA = TenantCustomer::create([
            'tenant_id' => $tenantA->id,
            'customer_id' => 'TD-1001',
            'name' => 'Rahim Uddin',
            'username' => 'rahim_pppoe',
            'password' => 'secret123',
            'phone' => '01711223344',
            'monthly_bill' => 800,
            'due_amount' => 800,
            'status' => 'due',
        ]);

        TenantCustomerInvoice::create([
            'tenant_id' => $tenantA->id,
            'customer_id' => $customerA->id,
            'invoice_no' => 'INV-TD-001',
            'billing_month' => '2026-12',
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-15',
            'amount' => 800,
            'total_payable' => 800,
            'total_amount' => 800,
            'due_amount' => 800,
            'status' => 'unpaid',
        ]);

        TenantCustomer::create([
            'tenant_id' => $tenantB->id,
            'customer_id' => 'OTH-999',
            'name' => 'Other Customer',
            'username' => 'other_user',
            'password' => 'secret',
            'phone' => '01899887766',
            'status' => 'active',
        ]);

        $lookupResponse = $this->postJson('http://tithidigital.com/payment/online/lookup', [
            'identifier' => '01711223344',
        ]);

        $lookupResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('otp_required', true)
            ->assertJsonPath('retry_after', 90)
            ->assertDontSee('INV-TD-001')
            ->assertDontSee('Rahim Uddin')
            ->assertDontSee('01711223344');

        // Immediate repeat OTP request for same customer must be rate-limited (429)
        $this->postJson('http://tithidigital.com/payment/online/lookup', [
            'identifier' => '01711223344',
        ])->assertStatus(429);

        $this->assertNotNull($sentOtp);
        $otpToken = (string) $lookupResponse->json('otp_token');

        // Wrong OTP must fail
        $this->postJson('http://tithidigital.com/payment/online/verify-otp', [
            'otp_token' => $otpToken,
            'otp' => '000000',
        ])->assertStatus(422);

        // Correct OTP reveals customer & payable invoice with verified_token
        $verifyResponse = $this->postJson('http://tithidigital.com/payment/online/verify-otp', [
            'otp_token' => $otpToken,
            'otp' => $sentOtp,
        ]);

        $verifyResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('customer.customer_id', 'TD-1001')
            ->assertJsonPath('invoices.0.invoice_no', 'INV-TD-001');

        $this->assertNotEmpty($verifyResponse->json('verified_token'));

        // Cross-tenant customer must not be found on tithidigital.com
        $this->postJson('http://tithidigital.com/payment/online/lookup', [
            'identifier' => 'OTH-999',
        ])->assertNotFound();
    }

    public function test_public_bkash_checkout_and_callback_settle_invoice_reseller_commission_and_sms(): void
    {
        Queue::fake();

        $tenant = $this->createVerifiedCustomDomainTenant('tithidigital.com', 'Tithi Digital');
        Setting::set('bkash_enabled', '1', $tenant->id);
        Setting::set('bkash_app_key', 'test_app_key', $tenant->id);
        Setting::set('bkash_app_secret', 'test_app_secret', $tenant->id);
        Setting::set('bkash_username', 'test_user', $tenant->id);
        Setting::set('bkash_password', 'test_pass', $tenant->id);
        Setting::set('bkash_mode', 'sandbox', $tenant->id);

        $reseller = TenantReseller::create([
            'tenant_id' => $tenant->id,
            'name' => 'Partner One',
            'phone' => '01700000001',
            'commission_rate' => 20,
            'wallet_balance' => 100,
            'status' => 'active',
        ]);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'customer_id' => 'TD-2002',
            'name' => 'Karim Mia',
            'username' => 'karim_net',
            'password' => 'netpass',
            'phone' => '01755667788',
            'monthly_bill' => 500,
            'due_amount' => 500,
            'status' => 'due',
            'expiry_date' => now()->subDays(2)->toDateString(),
        ]);

        $invoice = TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'reseller_id' => $reseller->id,
            'invoice_no' => 'INV-TD-2002',
            'billing_month' => '2026-12',
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-15',
            'amount' => 500,
            'total_payable' => 500,
            'total_amount' => 500,
            'due_amount' => 500,
            'status' => 'unpaid',
        ]);

        Http::fake([
            '*/tokenized/checkout/token/grant' => Http::response([
                'statusCode' => '0000',
                'id_token' => 'fake_id_token',
            ], 200),
            '*/tokenized/checkout/create' => Http::response([
                'statusCode' => '0000',
                'paymentID' => 'PAY-BKASH-123',
                'bkashURL' => 'https://sandbox.bka.sh/checkout/PAY-BKASH-123',
            ], 200),
            '*/tokenized/checkout/execute' => Http::response([
                'statusCode' => '0000',
                'paymentID' => 'PAY-BKASH-123',
                'trxID' => 'TRX-BKASH-999',
                'amount' => '500.00',
            ], 200),
        ]);

        $verifiedToken = 'verified-tok-2002';
        Cache::put("pub_pay_verified:{$tenant->id}:{$verifiedToken}", [
            'customer_id' => $customer->id,
        ], now()->addMinutes(15));

        // Checkout without valid verified_token must be blocked
        $this->post('http://tithidigital.com/payment/online/checkout', [
            'verified_token' => 'invalid-token',
            'customer_id' => $customer->id,
            'invoice_id' => $invoice->id,
            'gateway' => 'bkash',
            'idempotency_key' => 'pub-idem-bad',
        ])->assertSessionHas('error');

        $checkoutResponse = $this->post('http://tithidigital.com/payment/online/checkout', [
            'verified_token' => $verifiedToken,
            'customer_id' => $customer->id,
            'invoice_id' => $invoice->id,
            'gateway' => 'bkash',
            'idempotency_key' => 'pub-idem-2002',
        ]);

        $checkoutResponse->assertRedirect('https://sandbox.bka.sh/checkout/PAY-BKASH-123');

        $intent = CustomerPaymentIntent::where('idempotency_key', 'pub-idem-2002')->firstOrFail();
        $this->assertSame('pending', $intent->status);

        $callbackResponse = $this->get("http://tithidigital.com/payment/online/callback/{$intent->id}?status=success&paymentID=PAY-BKASH-123");

        $payment = TenantCustomerPayment::where('invoice_id', $invoice->id)->firstOrFail();
        $expectedReceiptPath = URL::signedRoute('public.payment.receipt', ['payment' => $payment->id], absolute: false);
        $callbackResponse->assertRedirect($expectedReceiptPath);

        $this->get('http://tithidigital.com' . $expectedReceiptPath)
            ->assertOk()
            ->assertSee('TRX-BKASH-999')
            ->assertSee($payment->invoice_no);

        // Unsigned receipt URL must be rejected
        $this->get("http://tithidigital.com/payment/online/receipt/{$payment->id}")
            ->assertForbidden();

        $invoice->refresh();
        $customer->refresh();
        $reseller->refresh();
        $intent->refresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertSame(0.0, (float) $invoice->due_amount);
        $this->assertSame('active', $customer->status);
        $this->assertSame(0.0, (float) $customer->due_amount);
        $this->assertSame('completed', $intent->status);

        // Reseller commission (20% of 500 = 100) credited to wallet
        $this->assertSame(200.0, (float) $reseller->wallet_balance);
        $this->assertDatabaseHas('tenant_reseller_wallet_transactions', [
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'type' => 'CREDIT',
            'amount' => 100,
            'reference_id' => $payment->id,
        ]);

        Queue::assertPushed(SendPaymentSmsJob::class);
    }

    private function createVerifiedCustomDomainTenant(string $domain, string $name, bool $withSmsQuota = false): Tenant
    {
        $planId = null;
        if ($withSmsQuota) {
            $plan = SaasPlan::create([
                'name' => 'SMS Plan ' . $name,
                'slug' => 'sms-plan-' . str($domain)->before('.')->slug()->value(),
                'monthly_price' => 1000,
                'sms_parts_per_cycle' => 100,
                'is_active' => true,
            ]);
            $planId = $plan->id;
        }

        $tenant = Tenant::create([
            'name' => $name,
            'company_name' => $name,
            'slug' => str($domain)->before('.')->slug()->value(),
            'custom_domain' => $domain,
            'domain_status' => 'verified',
            'status' => 'active',
            'saas_plan_id' => $planId,
            'platform_sms_enabled' => $withSmsQuota,
        ]);

        if ($withSmsQuota && $planId) {
            TenantSubscription::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $planId,
                'status' => 'active',
                'current_period_start' => now()->subDay()->toDateString(),
                'current_period_end' => now()->addDays(29)->toDateString(),
            ]);
        }

        return $tenant;
    }
}
