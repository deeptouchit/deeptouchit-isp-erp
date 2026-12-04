<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\User;
use App\Services\Billing\CustomerPaymentPolicy;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerBillingProductionTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_billing_schema_supports_atomic_payment_workflow(): void
    {
        $this->assertTrue(Schema::hasColumns('tenant_customer_payments', [
            'tenant_id',
            'customer_id',
            'invoice_id',
            'invoice_no',
            'billing_month',
            'amount',
            'discount',
            'payment_method',
            'transaction_id',
            'request_key',
            'collected_by',
            'status',
            'paid_at',
        ]));

        $this->assertTrue(Schema::hasColumns('tenant_customer_invoices', [
            'tenant_id',
            'customer_id',
            'invoice_no',
            'billing_month',
            'amount',
            'vat_tax',
            'discount',
            'total_payable',
            'paid_amount',
            'due_amount',
            'issue_date',
            'due_date',
            'status',
            'paid_at',
        ]));

        $this->assertTrue(Schema::hasColumns('tenant_customer_payment_allocations', [
            'tenant_id',
            'payment_id',
            'invoice_id',
            'amount',
            'discount',
        ]));
    }

    public function test_partial_payment_does_not_extend_validity_or_reactivate_line(): void
    {
        $result = app(CustomerPaymentPolicy::class)->calculate(
            oldDue: 500,
            oldExpiry: Carbon::parse('2026-11-10'),
            monthlyBill: 500,
            mode: 'due',
            amountPaid: 100,
            discount: 0,
            months: 1,
            extendValidity: true,
            reactivateRequested: true,
            now: Carbon::parse('2026-11-18 12:00:00'),
        );

        $this->assertSame(400.0, $result['new_due']);
        $this->assertFalse($result['validity_extended']);
        $this->assertFalse($result['can_reactivate']);
        $this->assertSame('2026-11-10', $result['new_expiry']?->toDateString());
    }

    public function test_discount_can_settle_due_but_cannot_purchase_validity(): void
    {
        $result = app(CustomerPaymentPolicy::class)->calculate(
            oldDue: 500,
            oldExpiry: Carbon::parse('2026-11-10'),
            monthlyBill: 500,
            mode: 'due',
            amountPaid: 100,
            discount: 400,
            months: 1,
            extendValidity: true,
            reactivateRequested: true,
            now: Carbon::parse('2026-11-18 12:00:00'),
        );

        $this->assertSame(0.0, $result['new_due']);
        $this->assertFalse($result['validity_extended']);
        $this->assertFalse($result['can_reactivate']);
    }

    public function test_full_cash_payment_extends_validity_and_allows_reactivation(): void
    {
        $result = app(CustomerPaymentPolicy::class)->calculate(
            oldDue: 500,
            oldExpiry: Carbon::parse('2026-11-10'),
            monthlyBill: 500,
            mode: 'due',
            amountPaid: 500,
            discount: 0,
            months: 1,
            extendValidity: true,
            reactivateRequested: true,
            now: Carbon::parse('2026-11-18 12:00:00'),
        );

        $this->assertSame(0.0, $result['new_due']);
        $this->assertTrue($result['validity_extended']);
        $this->assertTrue($result['can_reactivate']);
        $this->assertSame('2026-12-18', $result['new_expiry']?->toDateString());
    }

    public function test_partial_payment_is_allocated_once_without_reactivation_or_expiry_extension(): void
    {
        Carbon::setTestNow('2026-11-18 12:00:00');

        $tenant = Tenant::create([
            'name' => 'Billing Test ISP',
            'company_name' => 'Billing Test ISP',
            'slug' => 'billing-test-isp',
            'status' => 'active',
        ]);
        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Billing Admin',
            'email' => 'billing-admin@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'isp_admin',
            'status' => 'active',
        ]);
        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'BT1001',
            'name' => 'Partial Payment Customer',
            'username' => 'partial-customer',
            'password' => 'pppoe-password',
            'phone' => '01700000000',
            'monthly_bill' => 500,
            'due_amount' => 500,
            'expiry_date' => '2026-11-10',
            'status' => 'suspended',
        ]);
        $invoice = TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-202611-1001',
            'billing_month' => '2026-11',
            'amount' => 500,
            'total_payable' => 500,
            'paid_amount' => 0,
            'due_amount' => 500,
            'issue_date' => '2026-11-01',
            'due_date' => '2026-11-10',
            'status' => 'unpaid',
        ]);

        $payload = [
            'payment_mode' => 'due',
            'amount' => 100,
            'discount' => 0,
            'months' => 1,
            'payment_method' => 'cash',
            'billing_month' => 'November 2026',
            'extend_validity' => true,
            'reactivate_line' => true,
            'request_key' => 'partial-payment-request-001',
        ];

        $response = $this->actingAs($user)->postJson(
            route('tenant.customers.pay-bill', $customer->id),
            $payload,
        );
        $response->assertOk()->assertJsonPath('success', true);

        $customer->refresh();
        $invoice->refresh();
        $this->assertSame(400.0, (float) $customer->due_amount);
        $this->assertSame('suspended', $customer->status);
        $this->assertSame('2026-11-10', $customer->expiry_date?->toDateString());
        $this->assertSame(100.0, (float) $invoice->paid_amount);
        $this->assertSame(400.0, (float) $invoice->due_amount);
        $this->assertSame('partially_paid', $invoice->status);
        $this->assertDatabaseCount('tenant_customer_payments', 1);
        $this->assertDatabaseHas('tenant_customer_payment_allocations', [
            'invoice_id' => $invoice->id,
            'amount' => 100,
            'discount' => 0,
        ]);

        $replay = $this->actingAs($user)->postJson(
            route('tenant.customers.pay-bill', $customer->id),
            $payload,
        );
        $replay->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('already_processed', true);
        $this->assertDatabaseCount('tenant_customer_payments', 1);
        $this->assertSame(400.0, (float) $customer->fresh()->due_amount);

        $conflictingReplay = $this->actingAs($user)->postJson(
            route('tenant.customers.pay-bill', $customer->id),
            [...$payload, 'amount' => 200],
        );
        $conflictingReplay->assertConflict()->assertJsonPath('success', false);
        $this->assertDatabaseCount('tenant_customer_payments', 1);
        $this->assertSame(400.0, (float) $customer->fresh()->due_amount);

        Carbon::setTestNow();
    }

    public function test_payment_is_allocated_to_oldest_invoices_first(): void
    {
        Carbon::setTestNow('2026-11-18 12:00:00');

        $tenant = Tenant::create([
            'name' => 'Allocation Test ISP',
            'company_name' => 'Allocation Test ISP',
            'slug' => 'allocation-test-isp',
            'status' => 'active',
        ]);
        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Allocation Admin',
            'email' => 'allocation-admin@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'isp_admin',
            'status' => 'active',
        ]);
        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'AT1001',
            'name' => 'Allocation Customer',
            'username' => 'allocation-customer',
            'password' => 'pppoe-password',
            'phone' => '01800000000',
            'monthly_bill' => 300,
            'due_amount' => 600,
            'expiry_date' => '2026-11-10',
            'status' => 'suspended',
        ]);

        $oldest = TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-202610-1001',
            'billing_month' => '2026-10',
            'amount' => 300,
            'total_payable' => 300,
            'due_amount' => 300,
            'issue_date' => '2026-10-01',
            'due_date' => '2026-10-10',
            'status' => 'overdue',
        ]);
        $newest = TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-202611-1002',
            'billing_month' => '2026-11',
            'amount' => 300,
            'total_payable' => 300,
            'due_amount' => 300,
            'issue_date' => '2026-11-01',
            'due_date' => '2026-11-10',
            'status' => 'unpaid',
        ]);

        $this->actingAs($user)->postJson(route('tenant.customers.pay-bill', $customer->id), [
            'payment_mode' => 'due',
            'amount' => 450,
            'discount' => 0,
            'months' => 1,
            'payment_method' => 'cash',
            'billing_month' => 'November 2026',
            'extend_validity' => true,
            'reactivate_line' => true,
            'request_key' => 'allocation-payment-request-001',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertSame('paid', $oldest->fresh()->status);
        $this->assertSame(0.0, (float) $oldest->fresh()->due_amount);
        $this->assertSame('partially_paid', $newest->fresh()->status);
        $this->assertSame(150.0, (float) $newest->fresh()->due_amount);
        $this->assertSame(150.0, (float) $customer->fresh()->due_amount);
        $this->assertSame('suspended', $customer->fresh()->status);
        $this->assertDatabaseCount('tenant_customer_payment_allocations', 2);

        Carbon::setTestNow();
    }

    public function test_finance_invoice_payment_is_atomic_linked_and_replay_safe(): void
    {
        Carbon::setTestNow('2026-11-18 12:00:00');

        $tenant = Tenant::create([
            'name' => 'Finance Payment ISP',
            'company_name' => 'Finance Payment ISP',
            'slug' => 'finance-payment-isp',
            'status' => 'active',
        ]);
        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Finance Admin',
            'email' => 'finance-admin@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'isp_admin',
            'status' => 'active',
        ]);
        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'FP1001',
            'name' => 'Finance Customer',
            'username' => 'finance-customer',
            'password' => 'pppoe-password',
            'phone' => '01900000000',
            'monthly_bill' => 500,
            'due_amount' => 500,
            'expiry_date' => '2026-11-10',
            'status' => 'suspended',
        ]);
        $invoice = TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-FINANCE-1001',
            'billing_month' => '2026-11',
            'amount' => 500,
            'total_payable' => 500,
            'due_amount' => 500,
            'issue_date' => '2026-11-01',
            'due_date' => '2026-11-10',
            'status' => 'overdue',
        ]);
        $payload = [
            'amount_paying' => 500,
            'discount' => 0,
            'payment_method' => 'cash',
            'request_key' => 'finance-invoice-request-001',
        ];

        $this->actingAs($user)->postJson(
            route('tenant.finance.invoices.pay', $invoice->id),
            $payload,
        )->assertOk()->assertJsonPath('success', true);

        $payment = TenantCustomerPayment::sole();
        $this->assertSame($invoice->id, $payment->invoice_id);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame(0.0, (float) $invoice->fresh()->due_amount);
        $this->assertSame(0.0, (float) $customer->fresh()->due_amount);
        $this->assertSame('active', $customer->fresh()->status);
        $this->assertSame('2026-12-18', $customer->fresh()->expiry_date?->toDateString());
        $this->assertDatabaseHas('tenant_customer_payment_allocations', [
            'payment_id' => $payment->id,
            'invoice_id' => $invoice->id,
            'amount' => 500,
        ]);

        $this->actingAs($user)->postJson(
            route('tenant.finance.invoices.pay', $invoice->id),
            $payload,
        )->assertOk()->assertJsonPath('already_processed', true);
        $this->assertDatabaseCount('tenant_customer_payments', 1);

        $this->actingAs($user)->postJson(
            route('tenant.finance.invoices.pay', $invoice->id),
            [...$payload, 'request_key' => 'paid-invoice-new-request'],
        )->assertUnprocessable();
        $this->assertDatabaseCount('tenant_customer_payments', 1);

        $secondInvoice = TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-FINANCE-1002',
            'billing_month' => '2026-12',
            'amount' => 300,
            'total_payable' => 300,
            'due_amount' => 300,
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-10',
            'status' => 'unpaid',
        ]);
        $this->actingAs($user)->postJson(
            route('tenant.finance.invoices.pay', $secondInvoice->id),
            [
                'amount_paying' => 301,
                'discount' => 0,
                'payment_method' => 'cash',
                'request_key' => 'finance-overpayment-request',
            ],
        )->assertUnprocessable();
        $this->assertSame(300.0, (float) $secondInvoice->fresh()->due_amount);
        $this->assertSame('unpaid', $secondInvoice->fresh()->status);
        $this->assertDatabaseCount('tenant_customer_payments', 1);

        Carbon::setTestNow();
    }

    public function test_due_invoices_page_computes_accurate_kpis_beyond_page_limit_and_includes_paid_stats(): void
    {
        $tenant = Tenant::create([
            'name' => 'KPI Accuracy ISP',
            'company_name' => 'KPI Accuracy ISP',
            'slug' => 'kpi-accuracy-isp',
            'status' => 'active',
        ]);
        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'KPI Admin',
            'email' => 'kpi-admin@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'isp_admin',
            'status' => 'active',
        ]);
        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'KPI1001',
            'name' => 'KPI Customer',
            'username' => 'kpi-customer',
            'password' => 'pppoe-password',
            'phone' => '01900000001',
            'monthly_bill' => 500,
            'due_amount' => 500,
            'status' => 'due',
        ]);

        for ($i = 1; $i <= 21; $i++) {
            TenantCustomerInvoice::create([
                'tenant_id' => $tenant->id,
                'customer_id' => $customer->id,
                'invoice_no' => sprintf('INV-DUE-%03d', $i),
                'billing_month' => '2026-12',
                'amount' => 500,
                'total_payable' => 500,
                'paid_amount' => 0,
                'due_amount' => 500,
                'issue_date' => '2026-12-01',
                'due_date' => '2026-12-10',
                'status' => 'unpaid',
            ]);
        }

        TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-PARTIAL-001',
            'billing_month' => '2026-12',
            'amount' => 500,
            'total_payable' => 500,
            'paid_amount' => 200,
            'due_amount' => 300,
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-10',
            'status' => 'partially_paid',
        ]);

        for ($i = 1; $i <= 3; $i++) {
            TenantCustomerInvoice::create([
                'tenant_id' => $tenant->id,
                'customer_id' => $customer->id,
                'invoice_no' => sprintf('INV-PAID-%03d', $i),
                'billing_month' => '2026-12',
                'amount' => 1000,
                'total_payable' => 1000,
                'paid_amount' => 1000,
                'due_amount' => 0,
                'issue_date' => '2026-12-01',
                'due_date' => '2026-12-10',
                'status' => 'paid',
            ]);
        }

        TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-CANCEL-001',
            'billing_month' => '2026-12',
            'amount' => 9999,
            'total_payable' => 9999,
            'paid_amount' => 0,
            'due_amount' => 9999,
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-10',
            'status' => 'cancelled',
        ]);

        // Due page KPIs must match exact due table count (22, not capped at 20, excluding paid/cancelled)
        $response = $this->actingAs($user)->get(route('tenant.finance.invoices', ['status' => 'due']));

        $response->assertOk()
            ->assertViewHas('totalInvoicesCount', 22)
            ->assertViewHas('totalBilledAmount', 11000.0)
            ->assertViewHas('totalPaidAmount', 200.0)
            ->assertViewHas('totalDueAmount', 10800.0)
            ->assertViewHas('unpaidOverdueCount', 22)
            ->assertViewHas('collectionRate', 1.8);

        $invoices = $response->viewData('invoices');
        $this->assertSame(20, $invoices->count());
        $this->assertSame(22, $invoices->total());
        $this->assertSame($invoices->total(), $response->viewData('totalInvoicesCount'));
    }
}
