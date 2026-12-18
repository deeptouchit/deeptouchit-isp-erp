<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantInternetPackage;
use App\Models\TenantReseller;
use App\Models\TenantResellerWalletTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResellerUnifiedPaymentRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_collector_allocation_persists_invoice_commission_split(): void
    {
        [$tenant, $reseller, $resellerAdmin, , $package525] = $this->setupFixture(walletBalance: 1000.00, commissionRate: 30.0);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'package_id' => $package525->id,
            'customer_id' => 'RES-INVOICE-SPLIT',
            'name' => 'Invoice Split Customer',
            'username' => 'invoice-split-customer',
            'password' => 'secret123',
            'phone' => '01711111112',
            'monthly_bill' => 525.00,
            'due_amount' => 525.00,
            'status' => 'due',
            'expiry_date' => now()->subDay(),
        ]);

        $invoice = TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'customer_id' => $customer->id,
            'package_id' => $package525->id,
            'invoice_no' => 'INV-SPLIT-TEST-525',
            'billing_month' => now()->format('Y-m'),
            'amount' => 525.00,
            'total_payable' => 525.00,
            'paid_amount' => 0.00,
            'due_amount' => 525.00,
            'status' => 'unpaid',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->toDateString(),
        ]);

        $this->actingAs($resellerAdmin)
            ->postJson(route('tenant.collector.collect'), [
                'customer_id' => $customer->id,
                'amount' => 525.00,
                'payment_method' => 'cash',
                'payment_mode' => 'due',
                'send_sms' => 0,
                'extend_validity' => 0,
                'reactivate_line' => 0,
                'request_key' => (string) Str::uuid(),
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $invoice->refresh();

        $this->assertSame(150.00, (float) $invoice->reseller_commission);
        $this->assertSame(375.00, (float) $invoice->isp_net_amount);
        $this->assertSame(525.00, (float) $invoice->paid_amount);
    }

    public function test_isp_admin_cannot_reduce_reseller_customer_collection_amount(): void
    {
        [$tenant, $reseller, , , $package525, $ispAdmin] = $this->setupFixture(walletBalance: 1000.00, commissionRate: 30.0);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'package_id' => $package525->id,
            'customer_id' => 'RES-LOCKED-AMOUNT',
            'name' => 'Locked Amount Customer',
            'username' => 'locked-amount-customer',
            'password' => 'secret123',
            'phone' => '01711111113',
            'monthly_bill' => 525.00,
            'due_amount' => 525.00,
            'status' => 'due',
            'expiry_date' => now()->subDay(),
        ]);

        $this->actingAs($ispAdmin)
            ->postJson(route('tenant.collector.collect'), [
                'customer_id' => $customer->id,
                'amount' => 1.00,
                'payment_method' => 'cash',
                'payment_mode' => 'due',
                'extend_validity' => 0,
                'reactivate_line' => 0,
                'send_sms' => 0,
                'request_key' => (string) Str::uuid(),
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('tenant_customer_payments', [
            'customer_id' => $customer->id,
            'amount' => 525.00,
            'reseller_commission' => 150.00,
            'isp_net_amount' => 375.00,
        ]);
    }

    public function test_reseller_payment_above_500_excludes_five_percent_vat_from_commission(): void
    {
        [$tenant, $reseller, $resellerAdmin, , $package525] = $this->setupFixture(walletBalance: 1000.00, commissionRate: 30.0);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'package_id' => $package525->id,
            'customer_id' => 'RES-VAT-525',
            'name' => 'VAT Subscriber',
            'username' => 'vat525',
            'password' => 'secret123',
            'phone' => '01711111111',
            'monthly_bill' => 525.00,
            'due_amount' => 525.00,
            'status' => 'expired',
            'expiry_date' => now()->subDays(2),
        ]);

        $response = $this->actingAs($resellerAdmin)->postJson(route('tenant.collector.collect'), [
            'customer_id' => $customer->id,
            'amount' => 525.00,
            'payment_method' => 'cash',
            'payment_mode' => 'due',
            'reactivate_line' => 1,
            'extend_validity' => 1,
            'send_sms' => 0,
            'request_key' => (string) Str::uuid(),
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        // 525 / 1.05 = 500 commissionable; 30% of 500 = 150 commission; reseller cost = 525 - 150 = 375.
        $this->assertEquals(625.00, (float) $reseller->refresh()->wallet_balance);
        $this->assertSame('active', $customer->refresh()->status);
        $this->assertEquals(0.00, (float) $customer->due_amount);

        $trx = TenantResellerWalletTransaction::where('reseller_id', $reseller->id)->firstOrFail();
        $this->assertSame('DEBIT', $trx->type);
        $this->assertEquals(375.00, (float) $trx->amount);
        $this->assertEquals(1000.00, (float) $trx->balance_before);
        $this->assertEquals(625.00, (float) $trx->balance_after);
    }

    public function test_reseller_multi_month_payment_for_package_500_or_less_does_not_exclude_vat(): void
    {
        [$tenant, $reseller, $resellerAdmin, $package400] = $this->setupFixture(walletBalance: 1000.00, commissionRate: 30.0);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'package_id' => $package400->id,
            'customer_id' => 'RES-NOVAT-400',
            'name' => 'No VAT Subscriber',
            'username' => 'novat400',
            'password' => 'secret123',
            'phone' => '01722222222',
            'monthly_bill' => 400.00,
            'due_amount' => 0.00,
            'status' => 'active',
            'expiry_date' => now()->addDays(5),
        ]);

        $this->actingAs($resellerAdmin)->postJson(route('tenant.collector.collect'), [
            'customer_id' => $customer->id,
            'amount' => 800.00,
            'payment_method' => 'cash',
            'payment_mode' => 'advance',
            'months' => 2,
            'extend_validity' => 1,
            'send_sms' => 0,
            'request_key' => (string) Str::uuid(),
        ])->assertOk()->assertJsonPath('success', true);

        // Monthly rate is 400 <= 500, so 800 * 30% = 240 commission; reseller cost = 560.
        $this->assertEquals(440.00, (float) $reseller->refresh()->wallet_balance);
        $trx = TenantResellerWalletTransaction::where('reseller_id', $reseller->id)->firstOrFail();
        $this->assertSame('DEBIT', $trx->type);
        $this->assertEquals(560.00, (float) $trx->amount);
    }

    public function test_reseller_insufficient_wallet_blocks_payment_and_reactivation(): void
    {
        [$tenant, $reseller, $resellerAdmin, , $package525] = $this->setupFixture(walletBalance: 300.00, commissionRate: 30.0);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'package_id' => $package525->id,
            'customer_id' => 'RES-LOW-525',
            'name' => 'Blocked Subscriber',
            'username' => 'blocked525',
            'password' => 'secret123',
            'phone' => '01733333333',
            'monthly_bill' => 525.00,
            'due_amount' => 525.00,
            'status' => 'expired',
            'expiry_date' => now()->subDays(3),
        ]);

        $this->actingAs($resellerAdmin)->postJson(route('tenant.collector.collect'), [
            'customer_id' => $customer->id,
            'amount' => 525.00,
            'payment_method' => 'cash',
            'payment_mode' => 'due',
            'reactivate_line' => 1,
            'extend_validity' => 1,
            'send_sms' => 0,
            'request_key' => (string) Str::uuid(),
        ])->assertUnprocessable();

        $this->assertEquals(300.00, (float) $reseller->refresh()->wallet_balance);
        $this->assertSame('expired', $customer->refresh()->status);
        $this->assertEquals(525.00, (float) $customer->due_amount);
        $this->assertDatabaseCount('tenant_customer_payments', 0);
        $this->assertDatabaseCount('tenant_reseller_wallet_transactions', 0);
    }

    public function test_isp_admin_direct_collection_credits_vat_excluded_commission_to_reseller_wallet(): void
    {
        [$tenant, $reseller, , , $package525, $ispAdmin] = $this->setupFixture(walletBalance: 0.00, commissionRate: 30.0);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'package_id' => $package525->id,
            'customer_id' => 'ISP-DIR-525',
            'name' => 'Direct ISP Subscriber',
            'username' => 'direct525',
            'password' => 'secret123',
            'phone' => '01744444444',
            'monthly_bill' => 525.00,
            'due_amount' => 525.00,
            'status' => 'expired',
            'expiry_date' => now()->subDays(1),
        ]);

        $this->actingAs($ispAdmin)->postJson(route('tenant.collector.collect'), [
            'customer_id' => $customer->id,
            'amount' => 525.00,
            'payment_method' => 'cash',
            'payment_mode' => 'due',
            'reactivate_line' => 1,
            'extend_validity' => 1,
            'send_sms' => 0,
            'request_key' => (string) Str::uuid(),
        ])->assertOk()->assertJsonPath('success', true);

        // Reseller wallet was 0, ISP collected directly => credited 150.00 commission (30% of 500 ex-VAT).
        $this->assertEquals(150.00, (float) $reseller->refresh()->wallet_balance);
        $this->assertSame('active', $customer->refresh()->status);

        $trx = TenantResellerWalletTransaction::where('reseller_id', $reseller->id)->firstOrFail();
        $this->assertSame('CREDIT', $trx->type);
        $this->assertEquals(150.00, (float) $trx->amount);
        $this->assertEquals(0.00, (float) $trx->balance_before);
        $this->assertEquals(150.00, (float) $trx->balance_after);
    }

    public function test_isp_admin_vat_settings_and_per_reseller_toggle_control_vat_deduction(): void
    {
        [$tenant, $reseller, $resellerAdmin, , $package525, $ispAdmin] = $this->setupFixture(walletBalance: 2000.00, commissionRate: 30.0);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'package_id' => $package525->id,
            'customer_id' => 'RES-TOG-525',
            'name' => 'Toggle VAT Subscriber',
            'username' => 'togglevat525',
            'password' => 'secret123',
            'phone' => '01755555555',
            'monthly_bill' => 525.00,
            'due_amount' => 525.00,
            'status' => 'expired',
            'expiry_date' => now()->subDays(1),
        ]);

        // 1. Disable VAT deduction for this specific reseller via /admin/resellers/{id}/toggle-vat
        $this->actingAs($ispAdmin)->postJson(route('tenant.resellers.toggle-vat', $reseller), [
            'exclude_vat_from_commission' => false,
        ])->assertOk()->assertJsonPath('exclude_vat_from_commission', false);

        $this->actingAs($resellerAdmin)->postJson(route('tenant.collector.collect'), [
            'customer_id' => $customer->id,
            'amount' => 525.00,
            'payment_method' => 'cash',
            'payment_mode' => 'due',
            'send_sms' => 0,
            'request_key' => (string) Str::uuid(),
        ])->assertOk();

        // Full 30% of 525 = 157.50 commission => reseller cost = 367.50 => balance = 1632.50
        $this->assertEquals(1632.50, (float) $reseller->refresh()->wallet_balance);

        // 2. Re-enable for reseller, then disable master switch at /admin/resellers/vat-settings
        $this->actingAs($ispAdmin)->postJson(route('tenant.resellers.toggle-vat', $reseller), [
            'exclude_vat_from_commission' => true,
        ])->assertOk()->assertJsonPath('exclude_vat_from_commission', true);

        $this->actingAs($ispAdmin)->postJson(route('tenant.resellers.vat-settings'), [
            'reseller_vat_exclusion_enabled' => false,
            'reseller_vat_rate' => 5.00,
            'reseller_vat_threshold' => 500.00,
            'apply_to_all' => 'none',
        ])->assertOk()->assertJsonPath('success', true);

        $this->actingAs($resellerAdmin)->postJson(route('tenant.collector.collect'), [
            'customer_id' => $customer->id,
            'amount' => 525.00,
            'payment_method' => 'cash',
            'payment_mode' => 'advance',
            'months' => 1,
            'send_sms' => 0,
            'request_key' => (string) Str::uuid(),
        ])->assertOk();

        // Master switch OFF => again full 30% (367.50 cost) => 1632.50 - 367.50 = 1265.00
        $this->assertEquals(1265.00, (float) $reseller->refresh()->wallet_balance);
    }

    private function setupFixture(float $walletBalance, float $commissionRate): array
    {
        $tenant = Tenant::create([
            'name' => 'Unified Payment ISP',
            'company_name' => 'Unified Payment ISP',
            'slug' => 'unified-payment-isp-' . Str::lower(Str::random(6)),
            'status' => 'active',
        ]);

        $reseller = TenantReseller::create([
            'tenant_id' => $tenant->id,
            'name' => 'Partner One',
            'company_name' => 'Partner One Network',
            'mobile' => '01710000099',
            'wallet_balance' => $walletBalance,
            'credit_limit' => 0,
            'commission_rate' => $commissionRate,
            'status' => 'active',
        ]);

        $resellerAdmin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'role' => 'reseller_admin',
            'status' => 'active',
        ]);

        $ispAdmin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'reseller_id' => null,
            'role' => 'isp_admin',
            'status' => 'active',
        ]);

        $package400 = TenantInternetPackage::create([
            'tenant_id' => $tenant->id,
            'name' => '10Mbps',
            'mikrotik_profile' => '10Mbps',
            'price' => 400.00,
            'status' => 'active',
        ]);

        $package525 = TenantInternetPackage::create([
            'tenant_id' => $tenant->id,
            'name' => '15Mbps',
            'mikrotik_profile' => '15Mbps',
            'price' => 525.00,
            'status' => 'active',
        ]);

        return [$tenant, $reseller, $resellerAdmin, $package400, $package525, $ispAdmin];
    }
}
