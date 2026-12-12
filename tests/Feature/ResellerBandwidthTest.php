<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantReseller;
use App\Models\TenantResellerBandwidth;
use App\Models\TenantResellerInvoice;
use App\Models\TenantBandwidthPlan;
use App\Models\TenantRouter;
use App\Models\TenantRole;
use App\Http\Controllers\Tenant\Finance\TenantWholesaleBillingController;
use App\Models\User;
use App\Services\Network\MikrotikApiService;
use App\Services\Billing\WholesaleBillingAutomationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ResellerBandwidthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    public function test_router_interface_counters_are_mapped_from_router_to_customer_direction(): void
    {
        $router = new TenantRouter(['ip_address' => '192.0.2.5']);
        $api = \Mockery::mock(MikrotikApiService::class)->makePartial();
        $api->shouldReceive('connect')->once()->andReturnTrue();
        $api->shouldReceive('writeCommand')->once()->with('/interface/pppoe-server/print', ['=.proplist=name,user', '?running=true'])->ordered();
        $api->shouldReceive('writeCommand')->once()->with('/interface/print', ['=.proplist=.id,name,rx-byte,tx-byte', '?type=pppoe-in'])->ordered();
        $api->shouldReceive('readAll')->twice()->andReturn(
            [['!re' => ['name' => 'static-binding', 'user' => 'customer']], ['!done' => []]],
            [
                ['!re' => ['.id' => '*1', 'name' => 'static-binding', 'rx-byte' => '250', 'tx-byte' => '900']],
                ['!re' => ['.id' => '*2', 'name' => 'other-interface', 'rx-byte' => '500', 'tx-byte' => '700']],
                ['!done' => []],
            ]
        );
        $api->shouldReceive('disconnect')->once();

        $this->assertSame([
            '*1:static-binding' => ['username' => 'customer', 'download' => 900, 'upload' => 250],
        ], $api->getPppoeSessionBytes($router));
    }

    public function test_it_only_displays_provisioned_reseller_bandwidth(): void
    {
        [$tenant, $reseller, $user] = $this->resellerAccount();
        $this->actingAs($user)->withSession(['locale' => 'en']);

        $this->get(route('tenant.resellers.bandwidth'))
            ->assertOk()
            ->assertSee('No bandwidth allocation configured.')
            ->assertDontSee('Subscriber Name');
        $this->assertDatabaseCount('tenant_reseller_bandwidth', 0);
        $this->getJson(route('tenant.resellers.bandwidth.traffic'))
            ->assertOk()->assertJsonPath('state', 'unconfigured')->assertJsonPath('current_download', null);

        TenantResellerBandwidth::create([
            'tenant_id' => $tenant->id, 'reseller_id' => $reseller->id, 'notes' => 'Baseline dedicated wholesale pipeline',
            'interface_name' => 'ether1-wan', 'vlan_id' => 100, 'total_bandwidth_mbps' => 500,
        ]);
        $this->get(route('tenant.resellers.bandwidth.print'))->assertOk()->assertSee('No bandwidth allocation configured.');

        $this->actingAs(User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'isp_admin', 'status' => 'active']));
        $this->getJson(route('tenant.resellers.bandwidth.traffic'))->assertForbidden();
    }

    public function test_it_measures_only_the_assigned_queue_and_does_not_fake_missing_samples(): void
    {
        [$tenant, $reseller, $user] = $this->resellerAccount();
        $router = TenantRouter::create(['tenant_id' => $tenant->id, 'name' => 'Test Router', 'ip_address' => '192.0.2.5', 'is_active' => true]);
        $allocation = TenantResellerBandwidth::create([
            'tenant_id' => $tenant->id, 'reseller_id' => $reseller->id, 'router_id' => $router->id,
            'mikrotik_queue_name' => 'partner-queue', 'total_bandwidth_mbps' => 100,
        ]);
        $key = 'reseller-bandwidth:' . hash('sha256', implode(':', [$tenant->id, $reseller->id, $allocation->id, $router->id, 'partner-queue']));
        $this->mock(MikrotikApiService::class, function ($mock) use ($router) {
            $mock->shouldReceive('getSimpleQueueBytes')
                ->withArgs(fn (TenantRouter $selected, string $queue) => $selected->is($router) && $queue === 'partner-queue')
                ->times(3)
                ->andReturn(['upload' => 200, 'download' => 300], ['upload' => 200, 'download' => 75000300], null);
        });

        $url = route('tenant.resellers.bandwidth.traffic');
        $this->actingAs($user)->getJson($url)->assertOk()->assertJsonPath('state', 'sampling');
        $this->getJson($url)->assertOk()->assertJsonPath('current_download', null);
        $record = Cache::get($key);
        $record['checked_at'] -= 6;
        $record['counter']['time'] -= 6;
        Cache::put($key, $record, 120);

        $response = $this->getJson($url)->assertOk()->assertJsonPath('state', 'live')->assertJsonPath('current_upload', 0);
        $this->assertGreaterThan(90, $response->json('current_download'));
        $this->assertLessThanOrEqual(100, $response->json('current_download'));
        $this->assertEquals(round($response->json('current_download'), 1), $response->json('utilization_percent'));
        $this->withSession(['locale' => 'en'])->get(route('tenant.resellers.bandwidth.print'))->assertOk()->assertSee('Latest Bandwidth Measurement');
        $csv = $this->get(route('tenant.resellers.bandwidth.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Download Mbps', $csv);
        $this->assertStringNotContainsString('Subscriber Name', $csv);

        $record = Cache::get($key);
        $record['checked_at'] -= 6;
        Cache::put($key, $record, 120);
        $this->getJson($url)->assertOk()->assertJsonPath('state', 'unavailable')->assertJsonPath('current_download', null);
    }

    public function test_package_mode_totals_reseller_pppoe_sessions_across_routers(): void
    {
        [$tenant, $reseller, $user] = $this->resellerAccount('POSTPAID_MONTHLY');
        $other = TenantReseller::create(['tenant_id' => $tenant->id, 'name' => 'Other Partner', 'mobile' => '01710000212']);
        $first = TenantRouter::create(['tenant_id' => $tenant->id, 'name' => 'First Router', 'ip_address' => '192.0.2.5', 'is_active' => true]);
        $second = TenantRouter::create(['tenant_id' => $tenant->id, 'name' => 'Second Router', 'ip_address' => '192.0.2.6', 'is_active' => true]);
        foreach ([
            ['scope-one', $reseller->id, $first->id],
            ['scope-two', $reseller->id, $second->id],
            ['other-user', $other->id, $first->id],
        ] as [$username, $resellerId, $routerId]) {
            TenantCustomer::create([
                'tenant_id' => $tenant->id, 'reseller_id' => $resellerId, 'router_id' => $routerId,
                'name' => $username, 'username' => $username, 'customer_id' => $username,
                'phone' => '01810000025', 'password' => 'test', 'status' => 'active', 'connection_type' => 'pppoe',
            ]);
        }

        TenantResellerBandwidth::create([
            'tenant_id' => $tenant->id, 'reseller_id' => $reseller->id, 'router_id' => $first->id,
            'mikrotik_queue_name' => 'old-queue', 'total_bandwidth_mbps' => 100,
        ]);

        $session = fn ($username, $download, $upload) => compact('username', 'download', 'upload');
        $this->mock(MikrotikApiService::class, function ($mock) use ($first, $second, $session) {
            $mock->shouldReceive('getSimpleQueueBytes')->never();
            $mock->shouldReceive('getPppoeSessionBytes')->withArgs(fn ($router) => $router->is($first))->times(3)->andReturn(
                ['1' => $session('scope-one', 0, 0), '2' => $session('other-user', 0, 0)],
                ['1' => $session('scope-one', 15000000, 7500000), '2' => $session('other-user', 90000000, 90000000)],
                null,
            );
            $mock->shouldReceive('getPppoeSessionBytes')->withArgs(fn ($router) => $router->is($second))->times(3)->andReturn(
                ['1' => $session('scope-two', 0, 0)],
                ['1' => $session('scope-two', 22500000, 11250000)],
                ['1' => $session('scope-two', 45000000, 22500000)],
            );
        });

        $url = route('tenant.resellers.bandwidth.traffic');
        $this->actingAs($user)->withSession(['locale' => 'en']);
        $this->get(route('tenant.resellers.bandwidth'))->assertOk()
            ->assertSee('Active PPPoE Sessions')
            ->assertSee('function bandwidthMonitor()', false)
            ->assertSee('return value == null ?', false)
            ->assertSee('return complete.length ? Math.max', false)
            ->assertDontSee('No bandwidth allocation configured.')->assertDontSee('scope-one');
        $this->getJson($url)->assertOk()->assertJsonPath('state', 'sampling')->assertJsonPath('active_sessions', 2)
            ->assertJsonPath('current_download', null);

        $ageSamples = function () use ($tenant, $first, $second) {
            foreach ([$first, $second] as $router) {
                $key = "reseller-pppoe-router:{$tenant->id}:{$router->id}";
                $entry = Cache::get($key);
                $entry['checked_at'] -= 6;
                Cache::put($key, $entry, 120);
            }
        };
        $ageSamples();

        $result = $this->getJson($url)->assertOk()->assertJsonPath('state', 'live')
            ->assertJsonPath('active_sessions', 2)->assertJsonPath('utilization_percent', null)
            ->assertDontSee('other-user')->assertDontSee('scope-one');
        $this->assertEqualsWithDelta(50, $result->json('current_download'), 4);
        $this->assertEqualsWithDelta(25, $result->json('current_upload'), 2);

        $ageSamples();
        $this->getJson($url)->assertOk()->assertJsonPath('state', 'partial')->assertJsonPath('active_sessions', 1);
        $this->get(route('tenant.resellers.bandwidth.print'))->assertOk()
            ->assertSee('Partial traffic measurement')->assertDontSee('scope-two');
        $this->postJson(route('tenant.resellers.bandwidth.request-upgrade'))->assertForbidden();
    }

    public function test_monthly_wholesale_invoice_snapshots_six_rates_and_skips_duplicate_cycle(): void
    {
        [$tenant, $reseller] = $this->resellerAccount();
        $reseller->update(['status' => 'active']);
        TenantResellerBandwidth::create([
            'tenant_id' => $tenant->id, 'reseller_id' => $reseller->id,
            'global_bandwidth_mbps' => 10, 'global_rate_per_mbps' => 25,
            'cdn_bandwidth_mbps' => 5, 'cdn_rate_per_mbps' => 8,
            'bdix_bandwidth_mbps' => 3, 'bdix_rate_per_mbps' => 4,
            'total_bandwidth_mbps' => 18, 'monthly_bill_amount' => 302,
            'status' => 'ACTIVE',
        ]);

        $service = app(WholesaleBillingAutomationService::class);
        $first = $service->generateMonthlyBillsForTenant($tenant, '2026-12', false);
        $this->assertTrue($first['success'], $first['message']);
        $this->assertSame(1, $first['generated_count']);
        $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame('302.00', $invoice->amount);
        $this->assertCount(3, $invoice->item_details);
        $this->assertEquals(250, $invoice->item_details[0]['total']);
        $this->assertEquals(40, $invoice->item_details[1]['total']);
        $this->assertEquals(12, $invoice->item_details[2]['total']);
        $this->assertSame('bandwidth:' . $tenant->id . ':' . $reseller->id . ':2026-12', $invoice->billing_cycle_key);
        $this->actingAs(User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'isp_admin', 'status' => 'active']));
        $printed = app(TenantWholesaleBillingController::class)->printInvoice($invoice->id)->render();
        $this->assertStringContainsString('Global Internet bandwidth', $printed);
        $this->assertStringContainsString('CDN Cache bandwidth', $printed);
        $this->assertStringContainsString('BDIX bandwidth', $printed);

        $second = $service->generateMonthlyBillsForTenant($tenant, '2026-12', false);
        $this->assertTrue($second['success'], $second['message']);
        $this->assertSame(0, $second['generated_count']);
        $this->assertDatabaseCount('tenant_reseller_invoices', 1);
    }

    public function test_bandwidth_payment_rejects_overpayment_and_other_invoice_types(): void
    {
        [$tenant, $reseller] = $this->resellerAccount();
        $admin = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'isp_admin', 'status' => 'active']);
        $this->actingAs($admin);

        $invoice = TenantResellerInvoice::create([
            'tenant_id' => $tenant->id, 'reseller_id' => $reseller->id,
            'invoice_no' => 'BANDWIDTH-TEST-1', 'billing_month' => '2026-12-01',
            'type' => 'BANDWIDTH_WHOLESALE', 'subtotal' => 100, 'amount' => 100,
            'paid_amount' => 0, 'due_amount' => 100, 'payment_status' => 'UNPAID',
        ]);
        $other = TenantResellerInvoice::create([
            'tenant_id' => $tenant->id, 'reseller_id' => $reseller->id,
            'invoice_no' => 'PANEL-TEST-1', 'billing_month' => '2026-12-01',
            'type' => 'PANEL_SOFTWARE_FEE', 'subtotal' => 100, 'amount' => 100,
            'paid_amount' => 0, 'due_amount' => 100, 'payment_status' => 'UNPAID',
        ]);

        $payload = ['paid_amount' => 80, 'discount' => 30, 'payment_method' => 'CASH'];
        $this->postJson(route('tenant.resellers.bandwidth.invoice.pay', $invoice->id), $payload)->assertStatus(422);
        $this->assertSame('0.00', $invoice->fresh()->paid_amount);
        $this->postJson(route('tenant.resellers.bandwidth.invoice.pay', $other->id), ['paid_amount' => 10, 'payment_method' => 'CASH'])
            ->assertNotFound();
        $this->postJson(route('tenant.resellers.bandwidth.invoice.pay', $invoice->id), [
            'paid_amount' => 80, 'discount' => 20, 'payment_method' => 'CASH',
        ])->assertOk();
        $this->assertSame('PAID', $invoice->fresh()->payment_status);
        $this->assertSame('0.00', $invoice->fresh()->due_amount);
        $this->assertDatabaseHas('tenant_activity_logs', ['tenant_id' => $tenant->id, 'event_type' => 'BANDWIDTH_INVOICE_PAYMENT_COLLECTED']);
    }

    public function test_bandwidth_and_finance_view_permissions_do_not_allow_write_actions(): void
    {
        [$tenant, $reseller] = $this->resellerAccount();
        TenantRole::create([
            'tenant_id' => $tenant->id, 'name' => 'bandwidth_viewer',
            'display_name' => 'Bandwidth Viewer', 'is_active' => true,
            'permissions' => [
                'resellers.bandwidth_access', 'resellers.bandwidth',
                'resellers.bandwidth_plans_access', 'resellers.bandwidth_plans',
                'resellers.billing_access', 'resellers.billing',
                'billing.wholesale_access', 'billing.wholesale',
            ],
        ]);
        $viewer = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'bandwidth_viewer', 'status' => 'active']);

        $this->actingAs($viewer)->get(route('tenant.resellers.bandwidth'))->assertOk()
            ->assertDontSee('Generate Bills')->assertDontSee('Gateway Capacity</span>', false);
        $this->postJson(route('tenant.resellers.bandwidth.save'), ['reseller_id' => $reseller->id])->assertForbidden();
        $this->postJson(route('tenant.resellers.bandwidth-plans.store'), ['name' => 'Unauthorized'])->assertForbidden();
        $this->postJson(route('tenant.finance.wholesale-billing.generate-monthly'), [])->assertForbidden();
        $this->postJson(route('tenant.finance.wholesale-billing.pay', 1), [])->assertForbidden();
    }

    public function test_queue_sync_requires_target_and_calls_router_before_recording_success(): void
    {
        [$tenant, $reseller] = $this->resellerAccount();
        $router = TenantRouter::create(['tenant_id' => $tenant->id, 'name' => 'Core', 'ip_address' => '192.0.2.5', 'is_active' => true]);
        $allocation = TenantResellerBandwidth::create([
            'tenant_id' => $tenant->id, 'reseller_id' => $reseller->id, 'router_id' => $router->id,
            'mikrotik_queue_name' => 'partner-queue', 'total_bandwidth_mbps' => 50, 'status' => 'ACTIVE',
        ]);
        $admin = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'isp_admin', 'status' => 'active']);
        $this->actingAs($admin);
        $url = route('tenant.resellers.bandwidth.sync', $allocation->id);
        $this->postJson($url)->assertStatus(422);
        $this->assertNull($allocation->fresh()->last_sync_at);

        $allocation->update(['mikrotik_queue_target' => '192.0.2.0/24']);
        $this->mock(MikrotikApiService::class, function ($mock) use ($router) {
            $mock->shouldReceive('pullSimpleQueues')->once()->withArgs(fn ($selected) => $selected->is($router))
                ->andReturn(['success' => true, 'queues' => []]);
            $mock->shouldReceive('pushSimpleQueue')->once()->andReturn(['success' => true]);
        });
        $this->postJson($url)->assertOk()->assertJsonPath('success', true);
        $this->assertNotNull($allocation->fresh()->last_sync_at);
    }

    public function test_finance_wholesale_payment_uses_remaining_due_and_rejects_excess(): void
    {
        [$tenant, $reseller] = $this->resellerAccount();
        $admin = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'isp_admin', 'status' => 'active']);
        $this->actingAs($admin);
        $invoice = TenantResellerInvoice::create([
            'tenant_id' => $tenant->id, 'reseller_id' => $reseller->id,
            'invoice_no' => 'WHOLESALE-TEST-1', 'billing_month' => '2026-12-01',
            'type' => 'BANDWIDTH_WHOLESALE', 'subtotal' => 100, 'amount' => 100,
            'discount' => 20, 'paid_amount' => 0, 'due_amount' => 80, 'payment_status' => 'UNPAID',
        ]);
        $url = route('tenant.finance.wholesale-billing.pay', $invoice->id);
        $this->postJson($url, ['amount' => 90, 'payment_method' => 'CASH'])->assertStatus(422);
        $this->assertSame('0.00', $invoice->fresh()->paid_amount);
        $this->postJson($url, ['amount' => 80, 'payment_method' => 'CASH'])->assertOk();
        $this->assertSame('0.00', $invoice->fresh()->due_amount);
        $this->assertSame('PAID', $invoice->fresh()->payment_status);
        $this->assertDatabaseHas('tenant_activity_logs', ['tenant_id' => $tenant->id, 'event_type' => 'WHOLESALE_INVOICE_PAYMENT_COLLECTED']);
    }

    public function test_manual_wholesale_invoice_accepts_optional_fields_and_keeps_item_snapshot(): void
    {
        [$tenant, $reseller] = $this->resellerAccount();
        $admin = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'isp_admin', 'status' => 'active']);
        $this->actingAs($admin);
        $this->postJson(route('tenant.finance.wholesale-billing.store'), [
            'reseller_id' => $reseller->id, 'type' => 'MANUAL_CHARGE',
            'billing_month' => '2026-12', 'payment_action' => 'DUE',
            'items' => [['description' => 'Installation', 'qty' => 1, 'unit_price' => 75]],
        ])->assertOk();
        $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame('75.00', $invoice->amount);
        $this->assertSame('75.00', $invoice->due_amount);
        $this->assertSame('Installation', $invoice->item_details[0]['description']);
        $this->assertDatabaseHas('tenant_activity_logs', ['tenant_id' => $tenant->id, 'event_type' => 'WHOLESALE_INVOICE_CREATED']);
    }

    public function test_bandwidth_permission_migration_grants_manager_write_without_reseller_grants(): void
    {
        [$tenant] = $this->resellerAccount();
        $manager = TenantRole::create([
            'tenant_id' => $tenant->id, 'name' => 'isp_manager', 'display_name' => 'Manager',
            'permissions' => ['resellers.bandwidth_edit', 'resellers.billing_manage'], 'is_active' => true,
        ]);
        $partner = TenantRole::create([
            'tenant_id' => $tenant->id, 'name' => 'reseller_manager', 'display_name' => 'Partner Manager',
            'permissions' => ['resellers.bandwidth_edit', 'resellers.billing_manage'], 'is_active' => true,
        ]);

        (require database_path('migrations/2026_12_11_100001_grant_bandwidth_write_permissions.php'))->up();

        $this->assertContains('resellers.bandwidth_sync', $manager->fresh()->permissions);
        $this->assertContains('resellers.bandwidth_bill_collect', $manager->fresh()->permissions);
        $this->assertNotContains('resellers.bandwidth_sync', $partner->fresh()->permissions);
        $this->assertNotContains('resellers.bandwidth_bill_collect', $partner->fresh()->permissions);
    }

    public function test_allocation_rejects_inactive_plan_and_out_of_range_capacity(): void
    {
        [$tenant, $reseller] = $this->resellerAccount();
        $admin = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'isp_admin', 'status' => 'active']);
        $this->actingAs($admin);
        $plan = TenantBandwidthPlan::create([
            'tenant_id' => $tenant->id, 'name' => 'Limited', 'code' => 'LIMITED',
            'min_bandwidth_mbps' => 10, 'max_bandwidth_mbps' => 20,
            'global_rate_per_mbps' => 5, 'is_active' => false,
        ]);
        $payload = ['reseller_id' => $reseller->id, 'bandwidth_plan_id' => $plan->id, 'global_bandwidth_mbps' => 15];
        $this->postJson(route('tenant.resellers.bandwidth.save'), $payload)->assertUnprocessable();
        $plan->update(['is_active' => true]);
        $this->postJson(route('tenant.resellers.bandwidth.save'), [...$payload, 'global_bandwidth_mbps' => 25])->assertUnprocessable();
        $this->assertDatabaseCount('tenant_reseller_bandwidth', 0);
    }

    private function resellerAccount(string $billingType = 'BANDWIDTH_WHOLESALE'): array
    {
        $tenant = Tenant::create(['name' => 'Bandwidth ISP', 'company_name' => 'Bandwidth ISP', 'slug' => 'bandwidth-isp', 'status' => 'active']);
        if (!Schema::hasColumn('tenant_resellers', 'billing_type')) {
            Schema::table('tenant_resellers', fn (Blueprint $table) => $table->string('billing_type')->nullable());
        }
        $reseller = TenantReseller::create([
            'tenant_id' => $tenant->id, 'name' => 'Bandwidth Partner', 'mobile' => '01710000211', 'billing_type' => $billingType,
        ]);
        $user = User::factory()->create([
            'tenant_id' => $tenant->id, 'reseller_id' => $reseller->id, 'role' => 'reseller_admin', 'status' => 'active',
        ]);

        return [$tenant, $reseller, $user];
    }
}
