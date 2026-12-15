<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\TenantInternetPackage;
use App\Models\TenantReseller;
use App\Models\User;
use App\Services\Billing\CustomerPaymentPolicy;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CustomerBillingProductionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    private function createTenant(string $slug): Tenant
    {
        return Tenant::create([
            'name' => strtoupper($slug),
            'company_name' => strtoupper($slug) . ' Communications',
            'slug' => $slug,
            'status' => 'active',
        ]);
    }

    private function createAdmin(Tenant $tenant, string $email): User
    {
        return User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Test Admin',
            'email' => $email,
            'password' => bcrypt('test-password'),
            'role' => 'isp_admin',
            'is_staff' => true,
            'status' => 'active',
        ]);
    }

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

    public function test_paid_invoices_visibility_grants_all_to_admins_managers_and_only_self_collected_to_other_staff(): void
    {
        $tenant = Tenant::create([
            'name' => 'Paid Scope ISP',
            'company_name' => 'Paid Scope ISP',
            'slug' => 'paid-scope-isp',
            'status' => 'active',
        ]);
        \App\Models\TenantRole::ensureDefaultRolesForTenant($tenant->id);
        \App\Models\TenantRole::create([
            'tenant_id' => $tenant->id,
            'name' => 'field_billing_staff',
            'display_name' => 'Field Billing Staff',
            'color' => 'cyan',
            'is_system' => false,
            'status' => 'active',
            'permissions' => ['billing.invoices_access', 'billing.invoices', 'billing.collect_access', 'billing.collect'],
        ]);

        $ispAdmin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'ISP Admin',
            'email' => 'paid-admin@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'isp_admin',
            'status' => 'active',
        ]);
        $ispManager = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'ISP Manager',
            'email' => 'paid-manager@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'isp_manager',
            'status' => 'active',
        ]);
        $collectorOne = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Collector One',
            'email' => 'paid-c1@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'isp_collector',
            'status' => 'active',
        ]);
        $collectorTwo = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Collector Two',
            'email' => 'paid-c2@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'isp_collector',
            'status' => 'active',
        ]);
        $customStaff = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Field Staff',
            'email' => 'paid-field@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'field_billing_staff',
            'status' => 'active',
        ]);

        // Even if customer is assigned to Collector One, Collector Two's collection must NOT appear in Collector One's paid list
        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'assigned_collector_id' => $collectorOne->id,
            'customer_id' => 'PS1001',
            'name' => 'Paid Scope Customer',
            'username' => 'paid-scope-cust',
            'password' => 'pppoe-password',
            'phone' => '01900000009',
            'monthly_bill' => 500,
            'due_amount' => 0,
            'status' => 'active',
        ]);

        $makePaid = function (string $invNo, User $collector, ?int $resellerId = null) use ($tenant, $customer): TenantCustomerInvoice {
            $inv = TenantCustomerInvoice::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $resellerId,
                'customer_id' => $customer->id,
                'invoice_no' => $invNo,
                'billing_month' => '2026-12',
                'amount' => 500,
                'total_payable' => 500,
                'paid_amount' => 500,
                'due_amount' => 0,
                'issue_date' => '2026-12-01',
                'due_date' => '2026-12-10',
                'paid_at' => now(),
                'status' => 'paid',
            ]);
            TenantCustomerPayment::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $resellerId,
                'customer_id' => $customer->id,
                'invoice_id' => $inv->id,
                'invoice_no' => $invNo,
                'billing_month' => '2026-12',
                'amount' => 500,
                'discount' => 0,
                'payment_method' => 'cash',
                'collected_by' => $collector->id,
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            return $inv;
        };

        $invC1 = $makePaid('INV-PAID-C1', $collectorOne);
        $invC2 = $makePaid('INV-PAID-C2', $collectorTwo);
        $invField = $makePaid('INV-PAID-FIELD', $customStaff);

        // ISP Admin & Manager see all 3 paid invoices
        $this->actingAs($ispAdmin)
            ->get(route('tenant.finance.invoices', ['status' => 'paid']))
            ->assertOk()
            ->assertViewHas('totalInvoicesCount', 3)
            ->assertSee('INV-PAID-C1')
            ->assertSee('INV-PAID-C2')
            ->assertSee('INV-PAID-FIELD');

        $this->actingAs($ispManager)
            ->get(route('tenant.finance.invoices', ['status' => 'paid']))
            ->assertOk()
            ->assertViewHas('totalInvoicesCount', 3)
            ->assertSee('INV-PAID-C1')
            ->assertSee('INV-PAID-C2')
            ->assertSee('INV-PAID-FIELD');

        // Collector One sees ONLY INV-PAID-C1 (even if filtering collector_id=collectorTwo)
        $this->actingAs($collectorOne)
            ->get(route('tenant.finance.invoices', ['status' => 'paid', 'collector_id' => $collectorTwo->id]))
            ->assertOk()
            ->assertViewHas('totalInvoicesCount', 1)
            ->assertSee('INV-PAID-C1')
            ->assertDontSee('INV-PAID-C2')
            ->assertDontSee('INV-PAID-FIELD');

        $this->actingAs($collectorOne)->getJson(route('tenant.finance.invoices.show', $invC1->id))->assertOk();
        $this->actingAs($collectorOne)->getJson(route('tenant.finance.invoices.show', $invC2->id))->assertNotFound();

        // Custom non-manager staff sees ONLY INV-PAID-FIELD
        $this->actingAs($customStaff)
            ->get(route('tenant.finance.invoices', ['status' => 'paid']))
            ->assertOk()
            ->assertViewHas('totalInvoicesCount', 1)
            ->assertSee('INV-PAID-FIELD')
            ->assertDontSee('INV-PAID-C1')
            ->assertDontSee('INV-PAID-C2');

        // Reseller Admin & Reseller Manager see all paid invoices within their reseller; Reseller Collector sees only own
        $reseller = \App\Models\TenantReseller::create([
            'tenant_id' => $tenant->id,
            'name' => 'Alpha Reseller',
            'code' => 'ALPHA',
            'status' => 'active',
        ]);
        $resellerManager = User::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'name' => 'Reseller Manager',
            'email' => 'paid-rman@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'reseller_manager',
            'status' => 'active',
        ]);
        $resellerColA = User::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'name' => 'Reseller Collector A',
            'email' => 'paid-rc1@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'reseller_collector',
            'status' => 'active',
        ]);
        $resellerColB = User::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'name' => 'Reseller Collector B',
            'email' => 'paid-rc2@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'reseller_collector',
            'status' => 'active',
        ]);

        $makePaid('INV-RES-A', $resellerColA, $reseller->id);
        $makePaid('INV-RES-B', $resellerColB, $reseller->id);

        $this->actingAs($resellerManager)
            ->get(route('tenant.finance.invoices', ['status' => 'paid']))
            ->assertOk()
            ->assertViewHas('totalInvoicesCount', 2)
            ->assertSee('INV-RES-A')
            ->assertSee('INV-RES-B')
            ->assertDontSee('INV-PAID-C1');

        $this->actingAs($resellerColA)
            ->get(route('tenant.finance.invoices', ['status' => 'paid']))
            ->assertOk()
            ->assertViewHas('totalInvoicesCount', 1)
            ->assertSee('INV-RES-A')
            ->assertDontSee('INV-RES-B')
            ->assertDontSee('INV-PAID-C1');
    }

    public function test_finance_payments_store_uses_unified_policy_allocations_normalization_and_idempotency(): void
    {
        app()->setLocale('en');
        Carbon::setTestNow('2026-12-04 12:00:00');

        $tenant = Tenant::create([
            'name' => 'Unified Payment ISP',
            'company_name' => 'Unified Payment ISP',
            'slug' => 'unified-payment-isp',
            'status' => 'active',
        ]);
        $admin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Unified Admin',
            'email' => 'unified-admin@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'isp_admin',
            'status' => 'active',
        ]);
        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'UNI1001',
            'name' => 'Unified Customer',
            'username' => 'unified-cust',
            'password' => 'pppoe-password',
            'phone' => '01700000888',
            'monthly_bill' => 500,
            'due_amount' => 500,
            'expiry_date' => '2026-12-01',
            'status' => 'suspended',
        ]);
        $invoice = TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-UNI-001',
            'billing_month' => '2026-12',
            'amount' => 500,
            'total_payable' => 500,
            'due_amount' => 500,
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-05',
            'status' => 'unpaid',
        ]);

        // Both Paid and Due Invoices views exclude the removed Custom Invoice modal button
        $this->actingAs($admin)->get(route('tenant.finance.invoices', ['status' => 'paid']))
            ->assertOk()
            ->assertDontSee('@click="openCreateModal()"', false)
            ->assertDontSee('Custom Invoice');
        $this->actingAs($admin)->get(route('tenant.finance.invoices', ['status' => 'due']))
            ->assertOk()
            ->assertDontSee('@click="openCreateModal()"', false)
            ->assertDontSee('Custom Invoice');

        $payload = [
            'customer_id' => $customer->id,
            'amount' => 200,
            'discount' => 0,
            'billing_month' => '2026-12',
            'payment_method' => 'bank_transfer',
            'request_key' => 'unified-payments-store-001',
            'send_sms' => false,
        ];

        // Partial payment via /admin/finance/payments respects policy, normalizes method -> bank, and creates allocation
        $this->actingAs($admin)
            ->postJson(route('tenant.finance.payments.store'), $payload)
            ->assertOk()
            ->assertJsonPath('success', true);

        $payment = TenantCustomerPayment::sole();
        $this->assertSame('bank', $payment->payment_method);
        $this->assertSame('2026-12', $payment->billing_month);
        $this->assertSame('completed', $payment->status);
        $this->assertSame(300.0, (float) $customer->fresh()->due_amount);
        $this->assertSame('suspended', $customer->fresh()->status);
        $this->assertSame('partially_paid', $invoice->fresh()->status);
        $this->assertDatabaseHas('tenant_customer_payment_allocations', [
            'payment_id' => $payment->id,
            'invoice_id' => $invoice->id,
            'amount' => 200,
        ]);

        // Idempotent replay
        $this->actingAs($admin)
            ->postJson(route('tenant.finance.payments.store'), $payload)
            ->assertOk()
            ->assertJsonPath('already_processed', true);
        $this->assertDatabaseCount('tenant_customer_payments', 1);

        // Conflicting replay returns 409
        $this->actingAs($admin)
            ->postJson(route('tenant.finance.payments.store'), [...$payload, 'amount' => 300])
            ->assertConflict();

        Carbon::setTestNow();
    }

    public function test_change_package_enforces_same_package_guard_unpaid_due_guard_and_reseller_wallet_proration(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');
        $tenant = Tenant::create([
            'name' => 'Package Rules ISP',
            'company_name' => 'Package Rules ISP',
            'slug' => 'package-rules-isp',
            'status' => 'active',
        ]);
        $admin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'isp_admin',
            'is_staff' => true,
            'status' => 'active',
        ]);

        $pkg10 = TenantInternetPackage::create([
            'tenant_id' => $tenant->id,
            'name' => '10Mbps',
            'mikrotik_profile' => '10Mbps',
            'price' => 600,
            'status' => 'active',
        ]);
        $pkg20 = TenantInternetPackage::create([
            'tenant_id' => $tenant->id,
            'name' => '20Mbps',
            'mikrotik_profile' => '20Mbps',
            'price' => 1200,
            'status' => 'active',
        ]);

        $pkgCol = Schema::hasColumn('tenant_customers', 'package_id') ? 'package_id' : 'internet_package_id';

        // 1. Direct customer with unpaid due_amount > 0
        $directCustomer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            $pkgCol => $pkg10->id,
            'customer_id' => 'PKG101',
            'name' => 'Direct Unpaid',
            'username' => 'pkg101',
            'password' => 'secret123',
            'phone' => '01700000901',
            'monthly_bill' => 600,
            'due_amount' => 600,
            'expiry_date' => '2026-12-16',
            'status' => 'due',
        ]);

        // Same-package guard returns 422
        $this->actingAs($admin)
            ->postJson(route('tenant.customers.update-package', $directCustomer->id), [
                'package_id' => $pkg10->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Unpaid direct customer upgrade forces add_to_due (preserves expiry, adds 300.00 prorated due)
        $this->actingAs($admin)
            ->postJson(route('tenant.customers.update-package', $directCustomer->id), [
                'package_id' => $pkg20->id,
                'update_bill' => true,
                'disconnect_session' => false,
                'direct_proration_mode' => 'adjust_expiry',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('action_type', 'DIRECT_DUE_ADDED');

        $directCustomer->refresh();
        $this->assertSame(900.0, (float) $directCustomer->due_amount);
        $this->assertSame(1200.0, (float) $directCustomer->monthly_bill);
        $this->assertSame('2026-12-16', $directCustomer->expiry_date->format('Y-m-d'));

        // 2. Reseller customer upgrade atomically debits reseller wallet
        $reseller = TenantReseller::create([
            'tenant_id' => $tenant->id,
            'name' => 'Partner Net',
            'mobile' => '01700000999',
            'wallet_balance' => 1000,
            'commission_rate' => 20,
        ]);

        $resellerCustomer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            $pkgCol => $pkg10->id,
            'customer_id' => 'PKG102',
            'name' => 'Reseller Active',
            'username' => 'pkg102',
            'password' => 'secret123',
            'phone' => '01700000902',
            'monthly_bill' => 600,
            'due_amount' => 0,
            'expiry_date' => '2026-12-16',
            'status' => 'active',
        ]);

        // 15 days remaining: (1200-600)*0.8 / 30 * 15 = 240.00 wallet debit
        $this->actingAs($admin)
            ->postJson(route('tenant.customers.update-package', $resellerCustomer->id), [
                'package_id' => $pkg20->id,
                'update_bill' => true,
                'disconnect_session' => false,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('action_type', 'RESELLER_WALLET_DEBITED')
            ->assertJsonPath('wallet_deducted', 240);

        $this->assertSame(760.0, (float) $reseller->fresh()->wallet_balance);
        $this->assertDatabaseHas('tenant_reseller_wallet_transactions', [
            'reseller_id' => $reseller->id,
            'type' => 'DEBIT',
            'amount' => 240,
        ]);

        Carbon::setTestNow();
    }

    public function test_admin_can_reverse_paid_invoice_and_restore_all_related_records(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:00:00'));

        $tenant = $this->createTenant('rev-pay');
        $admin = $this->createAdmin($tenant, 'rev-admin@example.test');
        $collector = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Field Collector',
            'email' => 'rev-collector@example.test',
            'password' => bcrypt('test-password'),
            'role' => 'isp_collector',
            'status' => 'active',
        ]);

        $reseller = \App\Models\TenantReseller::create([
            'tenant_id' => $tenant->id,
            'name' => 'Partner One',
            'code' => 'P1',
            'commission_rate' => 20,
            'wallet_balance' => 1000,
            'status' => 'active',
        ]);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'customer_id' => 'REV100',
            'name' => 'Reverse Test Customer',
            'username' => 'rev100',
            'password' => 'secret123',
            'phone' => '01700001001',
            'monthly_bill' => 500,
            'due_amount' => 500,
            'expiry_date' => '2026-12-10 23:59:59',
            'status' => 'due',
        ]);

        $invoice = TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-REV-100',
            'billing_month' => '2026-12',
            'amount' => 500,
            'discount' => 0,
            'late_fee' => 0,
            'total_payable' => 500,
            'paid_amount' => 0,
            'due_amount' => 500,
            'status' => 'unpaid',
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-15',
            'created_by' => $admin->id,
        ]);

        // Collect payment first
        $this->actingAs($admin)
            ->postJson(route('tenant.finance.invoices.pay', $invoice->id), [
                'amount_paying' => 500,
                'discount' => 0,
                'payment_method' => 'cash',
                'request_key' => 'rev-test-key-1',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $invoice->refresh();
        $customer->refresh();
        $reseller->refresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertSame(500.0, (float) $invoice->paid_amount);
        $this->assertSame(0.0, (float) $customer->due_amount);
        $this->assertSame(1100.0, (float) $reseller->wallet_balance); // 20% of 500 = 100 credited

        // Non-admin collector cannot reverse
        $this->actingAs($collector)
            ->postJson(route('tenant.finance.invoices.reverse-payment', $invoice->id), [
                'reason' => 'Unauthorized attempt',
            ])
            ->assertForbidden();

        // Admin reverses payment
        $this->actingAs($admin)
            ->postJson(route('tenant.finance.invoices.reverse-payment', $invoice->id), [
                'reason' => 'Accidental payment recorded yesterday',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('reversed_amount', 500);

        $invoice->refresh();
        $customer->refresh();
        $reseller->refresh();

        $this->assertSame('unpaid', $invoice->status);
        $this->assertSame(0.0, (float) $invoice->paid_amount);
        $this->assertSame(500.0, (float) $invoice->due_amount);
        $this->assertNull($invoice->paid_at);
        $this->assertSame(0.0, (float) ($invoice->reseller_commission ?? 0));
        $this->assertSame(0.0, (float) ($invoice->isp_net_amount ?? 0));
        $this->assertSame(500.0, (float) $customer->due_amount);
        $this->assertSame(1000.0, (float) $reseller->wallet_balance);

        $this->assertDatabaseHas('tenant_customer_payments', [
            'invoice_id' => $invoice->id,
            'status' => 'void',
        ]);
        $this->assertDatabaseHas('tenant_activity_logs', [
            'tenant_id' => $tenant->id,
            'event_type' => 'INVOICE_PAYMENT_REVERSED',
        ]);

        Carbon::setTestNow();
    }
}
