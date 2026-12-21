<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCoverageZone;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\TenantInternetPackage;
use App\Models\TenantRole;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CollectorPartialPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \Mockery::mock('overload:App\\Services\\Network\\RadiusService')
            ->shouldReceive('syncCustomerSubscriber')
            ->andReturn(['success' => true]);
        \Mockery::mock('overload:App\\Services\\Network\\MikrotikApiService')
            ->shouldReceive('syncCustomerToMikrotik')
            ->andReturn(['success' => true]);
        \Illuminate\Support\Facades\Queue::fake();
    }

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
            'request_key' => '11111111-1111-4111-8111-111111111111',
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
                'request_key' => '22222222-2222-4222-8222-222222222222',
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
                'request_key' => '33333333-3333-4333-8333-333333333333',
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

    public function test_unified_collect_index_renders_subscriber_picker_with_return_link(): void
    {
        app()->setLocale('en');
        [$tenant, $collector, $customer] = $this->fixture(500, 525);
        $zone = TenantCoverageZone::create([
            'tenant_id' => $tenant->id,
            'name' => 'Sector 7',
            'code' => 'SEC7',
        ]);
        $package = TenantInternetPackage::create([
            'tenant_id' => $tenant->id,
            'name' => '15Mbps Fiber',
            'mikrotik_profile' => '15Mbps-Fiber',
            'price' => 525,
            'status' => 'active',
        ]);

        $updates = [];
        if (Schema::hasColumn('tenant_customers', 'coverage_zone_id')) {
            $updates['coverage_zone_id'] = $zone->id;
        }
        if (Schema::hasColumn('tenant_customers', 'zone_id')) {
            $updates['zone_id'] = $zone->id;
        }
        if (Schema::hasColumn('tenant_customers', 'internet_package_id')) {
            $updates['internet_package_id'] = $package->id;
        }
        if (Schema::hasColumn('tenant_customers', 'package_id')) {
            $updates['package_id'] = $package->id;
        }
        $customer->update($updates);

        $this->actingAs($collector)
            ->get(route('tenant.collector.collect-index', ['return_to' => 'payments']))
            ->assertOk()
            ->assertSee('collectCustomerPicker')
            ->assertSee('saas-table')
            ->assertSee(route('tenant.finance.payments'))
            ->assertSee('COL103')
            ->assertSee('Test Subscriber')
            ->assertSee('01700000103')
            ->assertSee('Sector 7')
            ->assertSee('15Mbps Fiber')
            ->assertSee('500.00')
            ->assertDontSee('sub103');
    }

    public function test_unified_collect_page_targets_specific_invoice_and_settles_it(): void
    {
        Carbon::setTestNow('2026-12-03 10:00:00');
        app()->setLocale('en');
        [$tenant, $collector, $customer] = $this->fixture(525, 525);

        $invoice = TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-202612-7777',
            'billing_month' => '2026-12',
            'amount' => 525,
            'discount' => 0,
            'vat_tax' => 0,
            'total_payable' => 525,
            'paid_amount' => 0,
            'due_amount' => 525,
            'due_date' => '2026-12-10',
            'status' => 'unpaid',
            'created_by' => $collector->id,
        ]);

        $this->actingAs($collector)
            ->get(route('tenant.collector.collect-page', [
                'customer' => $customer->id,
                'invoice_id' => $invoice->id,
                'return_to' => 'invoices',
            ]))
            ->assertOk()
            ->assertSee('#INV-202612-7777')
            ->assertSee(route('tenant.finance.invoices', ['status' => 'due']))
            ->assertSee('name="invoice_id"', false);

        $this->actingAs($collector)
            ->postJson(route('tenant.collector.collect-bill'), [
                'customer_id' => $customer->id,
                'invoice_id' => $invoice->id,
                'return_to' => 'invoices',
                'amount' => 525,
                'discount' => 0,
                'payment_method' => 'cash',
                'request_key' => '44444444-4444-4444-8444-444444444444',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame(525.0, (float) $invoice->paid_amount);
        $this->assertSame(0.0, (float) $invoice->due_amount);

        Carbon::setTestNow();
    }

    public function test_billing_views_link_to_unified_collect_interface_without_duplicate_modals(): void
    {
        app()->setLocale('en');
        [$tenant, $collector, $customer] = $this->fixture(500, 525);

        $this->actingAs($collector)
            ->get(route('tenant.finance.invoices', ['status' => 'due']))
            ->assertOk()
            ->assertSee(url('admin/collector/collect'))
            ->assertDontSee('openPayModal');

        $this->actingAs($collector)
            ->get(route('tenant.finance.payments'))
            ->assertOk()
            ->assertSee(route('tenant.collector.collect-index', ['return_to' => 'payments']))
            ->assertDontSee('openCollectModal');

        $this->actingAs($collector)
            ->get(route('tenant.customers.index'))
            ->assertOk()
            ->assertSee(url('admin/collector/collect'))
            ->assertDontSee('openSinglePayModal');

        $this->actingAs($collector)
            ->get(route('tenant.customers.show', $customer->id))
            ->assertOk()
            ->assertSee(route('tenant.collector.collect-page', ['customer' => $customer->id, 'return_to' => 'customer']))
            ->assertDontSee('openPayModal');
    }

    public function test_isp_collector_dashboard_renders_scoped_metrics_unified_collect_links_and_recent_receipts(): void
    {
        app()->setLocale('en');
        [$tenant, , ] = $this->fixture(500, 525);
        TenantRole::ensureDefaultRolesForTenant($tenant->id);

        $collectorOne = User::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Field Collector One',
            'role' => 'isp_collector',
            'is_staff' => true,
            'status' => 'active',
        ]);
        $collectorTwo = User::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Field Collector Two',
            'role' => 'isp_collector',
            'is_staff' => true,
            'status' => 'active',
        ]);

        $ownDue = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'assigned_collector_id' => $collectorOne->id,
            'customer_id' => 'OWN201',
            'name' => 'Own Due Subscriber',
            'username' => 'owndue201',
            'password' => 'secret123',
            'phone' => '01700000201',
            'monthly_bill' => 525,
            'due_amount' => 525,
            'status' => 'expired',
        ]);

        $otherDue = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'assigned_collector_id' => $collectorTwo->id,
            'customer_id' => 'OTH202',
            'name' => 'Other Collector Subscriber',
            'username' => 'other202',
            'password' => 'secret123',
            'phone' => '01700000202',
            'monthly_bill' => 700,
            'due_amount' => 700,
            'status' => 'expired',
        ]);

        $ownPayment = TenantCustomerPayment::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $ownDue->id,
            'invoice_no' => 'REC-COL-9001',
            'billing_month' => '2026-12',
            'amount' => 350,
            'payment_method' => 'cash',
            'collected_by' => $collectorOne->id,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $otherPayment = TenantCustomerPayment::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $otherDue->id,
            'invoice_no' => 'REC-COL-9002',
            'billing_month' => '2026-12',
            'amount' => 999,
            'payment_method' => 'cash',
            'collected_by' => $collectorTwo->id,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($collectorOne)
            ->get(route('tenant.collector.dashboard'))
            ->assertRedirect(route('tenant.dashboard'));

        $this->actingAs($collectorOne)
            ->get(route('tenant.dashboard'))
            ->assertOk()
            ->assertSee('Collected')
            ->assertSee('Due')
            ->assertSee('Cash in Hand')
            ->assertSee('Due Customers')
            ->assertSee('350.00')
            ->assertSee($ownDue->name)
            ->assertDontSee($otherDue->name)
            ->assertDontSee('999.00')
            ->assertSee(route('tenant.collector.collect-index', ['return_to' => 'dashboard']))
            ->assertSee(route('tenant.collector.collect-page', $ownDue->id))
            ->assertDontSee('openCollectModal');
    }

    public function test_expiry_engine_creates_and_settles_three_advance_period_invoices(): void
    {
        config(['billing.expiry_engine.enabled' => true]);
        [$tenant, $collector, $customer] = $this->fixture(0, 500);
        $customer->status = 'active';
        $customer->expiry_date = '2026-12-31';
        $customer->save();

        $this->actingAs($collector)->postJson(route('tenant.collector.collect'), [
            'customer_id' => $customer->id,
            'amount' => 1500,
            'payment_method' => 'cash',
            'payment_mode' => 'advance',
            'months' => 3,
            'request_key' => '55555555-5555-4555-8555-555555555555',
            'send_sms' => 0,
            'reactivate_line' => 0,
        ])->assertOk()->assertJsonPath('success', true);

        $invoices = TenantCustomerInvoice::where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->where('invoice_type', 'advance')
            ->get();
        self::assertCount(3, $invoices);
        self::assertSame(3, $invoices->where('status', 'paid')->count());
        self::assertSame('2027-03-31', $customer->fresh()->expiry_date?->toDateString());
    }

    public function test_expired_payment_replaces_unused_renewal_and_settles_new_invoice(): void
    {
        config(['billing.expiry_engine.enabled' => true]);
        [$tenant, $collector, $customer] = $this->fixture(0, 500);
        $customer->expiry_date = '2026-11-30';
        $customer->save();
        $old = TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id, 'customer_id' => $customer->id,
            'invoice_no' => 'OLD-RENEWAL-1', 'billing_month' => '2026-11',
            'service_period_start' => '2026-11-01', 'service_period_end' => '2026-11-30',
            'invoice_type' => 'renewal', 'amount' => 500, 'total_payable' => 500,
            'total_amount' => 500, 'due_amount' => 500, 'status' => 'unpaid',
            'auto_generated' => true,
        ]);

        $this->actingAs($collector)->postJson(route('tenant.collector.collect'), [
            'customer_id' => $customer->id, 'amount' => 500, 'payment_method' => 'cash',
            'payment_mode' => 'due', 'request_key' => '66666666-6666-4666-8666-666666666666',
            'send_sms' => 0,
        ])->assertOk()->assertJsonPath('success', true);

        self::assertSame('non_payable', $old->fresh()->status);
        self::assertSame(1, TenantCustomerInvoice::where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)->where('invoice_type', 'renewal')
            ->where('status', 'paid')->count());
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
