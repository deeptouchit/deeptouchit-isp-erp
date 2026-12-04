<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollectorPartialPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_zero_due_renewal_with_partial_amount_records_remaining_due_and_partially_paid_invoice(): void
    {
        Carbon::setTestNow('2026-12-02 12:00:00');
        [$tenant, $collector, $customer] = $this->fixture(0, 525);

        $payload = [
            'customer_id' => $customer->id,
            'amount' => 500,
            'discount' => 0,
            'months' => 1,
            'extend_validity' => '1',
            'reactivate_line' => '0',
            'send_sms' => '0',
            'payment_method' => 'cash',
            'request_key' => 'collector-partial-500-001',
        ];

        $this->actingAs($collector)
            ->postJson(route('tenant.collector.collect-bill'), $payload)
            ->assertOk()
            ->assertJsonPath('success', true);

        $customer->refresh();
        $this->assertSame(25.0, (float) $customer->due_amount);
        $this->assertSame('2027-01-02', $customer->expiry_date?->toDateString());

        $invoice = TenantCustomerInvoice::sole();
        $this->assertSame(525.0, (float) $invoice->amount);
        $this->assertSame(500.0, (float) $invoice->paid_amount);
        $this->assertSame(25.0, (float) $invoice->due_amount);
        $this->assertSame('partially_paid', $invoice->status);

        $payment = TenantCustomerPayment::sole();
        $this->assertSame(500.0, (float) $payment->amount);

        // Idempotent replay with same request_key must not create duplicate payment or due
        $this->actingAs($collector)
            ->postJson(route('tenant.collector.collect-bill'), $payload)
            ->assertOk()
            ->assertJsonPath('already_processed', true);

        $this->assertDatabaseCount('tenant_customer_payments', 1);
        $this->assertSame(25.0, (float) $customer->fresh()->due_amount);

        Carbon::setTestNow();
    }

    public function test_zero_due_renewal_with_discount_waiver_settles_invoice_completely(): void
    {
        Carbon::setTestNow('2026-12-02 12:00:00');
        [$tenant, $collector, $customer] = $this->fixture(0, 525);

        $this->actingAs($collector)
            ->postJson(route('tenant.collector.collect-bill'), [
                'customer_id' => $customer->id,
                'amount' => 500,
                'discount' => 25,
                'months' => 1,
                'extend_validity' => '1',
                'reactivate_line' => '0',
                'send_sms' => '0',
                'payment_method' => 'cash',
                'request_key' => 'collector-discount-001',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $customer->refresh();
        $this->assertSame(0.0, (float) $customer->due_amount);
        $this->assertSame('active', $customer->status);

        $invoice = TenantCustomerInvoice::sole();
        $this->assertSame(525.0, (float) $invoice->amount);
        $this->assertSame(25.0, (float) $invoice->discount);
        $this->assertSame(500.0, (float) $invoice->total_payable);
        $this->assertSame(500.0, (float) $invoice->paid_amount);
        $this->assertSame(0.0, (float) $invoice->due_amount);
        $this->assertSame('paid', $invoice->status);

        Carbon::setTestNow();
    }

    public function test_zero_due_renewal_with_overpayment_credits_advance_balance(): void
    {
        Carbon::setTestNow('2026-12-02 12:00:00');
        [$tenant, $collector, $customer] = $this->fixture(0, 525);

        $this->actingAs($collector)
            ->postJson(route('tenant.collector.collect-bill'), [
                'customer_id' => $customer->id,
                'amount' => 600,
                'discount' => 0,
                'months' => 1,
                'extend_validity' => '1',
                'reactivate_line' => '0',
                'send_sms' => '0',
                'payment_method' => 'cash',
                'request_key' => 'collector-overpay-001',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $customer->refresh();
        $this->assertSame(0.0, (float) $customer->due_amount);
        $this->assertSame(75.0, (float) $customer->advance_amount);

        $invoice = TenantCustomerInvoice::sole();
        $this->assertSame(525.0, (float) $invoice->paid_amount);
        $this->assertSame(0.0, (float) $invoice->due_amount);
        $this->assertSame('paid', $invoice->status);

        Carbon::setTestNow();
    }

    public function test_collector_collect_page_renders_without_server_error(): void
    {
        app()->setLocale('en');
        [$tenant, $collector, $customer] = $this->fixture(500, 525);

        $this->actingAs($collector)
            ->get(route('tenant.collector.collect-page', $customer->id))
            ->assertOk()
            ->assertSee('Payment Entry')
            ->assertSee('COL103')
            ->assertSee('billingTerminal()');
    }

    private function fixture(float $dueAmount, float $monthlyBill): array
    {
        $tenant = Tenant::create([
            'name' => 'Collector Billing ISP',
            'company_name' => 'Collector Billing ISP',
            'slug' => 'collector-billing-isp',
            'status' => 'active',
        ]);

        $collector = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'isp_admin',
            'is_staff' => true,
            'status' => 'active',
        ]);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'COL103',
            'name' => 'Test Subscriber',
            'username' => 'sub103',
            'password' => 'secret123',
            'phone' => '01700000103',
            'monthly_bill' => $monthlyBill,
            'due_amount' => $dueAmount,
            'advance_amount' => 0,
            'status' => 'expired',
        ]);

        return [$tenant, $collector, $customer];
    }
}
