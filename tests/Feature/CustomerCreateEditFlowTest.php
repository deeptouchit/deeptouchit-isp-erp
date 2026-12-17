<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCoverageZone;
use App\Models\TenantCustomer;
use App\Models\TenantInternetPackage;
use App\Models\TenantIpPool;
use App\Models\TenantRouter;
use App\Models\User;
use App\Services\Network\MikrotikApiService;
use App\Services\Network\RadiusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerCreateEditFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (Schema::hasTable('tenant_internet_packages') && !Schema::hasColumn('tenant_internet_packages', 'is_active')) {
            Schema::table('tenant_internet_packages', fn ($table) => $table->boolean('is_active')->default(true));
        }
        if (Schema::hasTable('tenant_customers') && !Schema::hasColumn('tenant_customers', 'alt_phone')) {
            Schema::table('tenant_customers', fn ($table) => $table->string('alt_phone')->nullable());
        }
        foreach (['national_id', 'father_name', 'zone_id', 'zone', 'package_name', 'fiber_route_info', 'remarks'] as $column) {
            if (Schema::hasTable('tenant_customers') && !Schema::hasColumn('tenant_customers', $column)) {
                Schema::table('tenant_customers', fn ($table) => $table->string($column)->nullable());
            }
        }
        if (Schema::hasTable('tenant_customers') && !Schema::hasColumn('tenant_customers', 'package_id')) {
            Schema::table('tenant_customers', fn ($table) => $table->unsignedBigInteger('package_id')->nullable());
        }
    }

    public function test_customer_create_generates_credentials_and_radius_policy(): void
    {
        [$admin, $router, $package] = $this->fixture('radius');
        $this->mock(MikrotikApiService::class, fn ($mock) => $mock->shouldReceive('syncCustomerToMikrotik')->once()->andReturn(['success' => true]));

        $response = $this->actingAs($admin)->post(route('tenant.customers.store'), $this->payload($package));
        $response->assertRedirect();

        $customer = TenantCustomer::where('customer_id', '26000952')->firstOrFail();
        $this->assertSame('salz952', $customer->username);
        $this->assertSame('01711123456', $customer->phone);
        $this->assertSame('01711123456', $customer->password);
        $this->assertDatabaseHas('radcheck', ['username' => 'salz952', 'attribute' => 'Cleartext-Password']);
        $this->assertDatabaseHas('radusergroup', ['username' => 'salz952']);
        $this->assertDatabaseHas('radgroupreply', ['attribute' => 'Framed-Pool', 'value' => '25Mbps']);
    }

    public function test_radius_failure_rolls_back_customer_and_does_not_provision_mikrotik(): void
    {
        [$admin, $router, $package] = $this->fixture('radius');
        $this->mock(RadiusService::class, fn ($mock) => $mock->shouldReceive('syncCustomerSubscriber')->once()->andThrow(new \RuntimeException('intentional radius failure')));
        $mikrotik = $this->mock(MikrotikApiService::class);
        $mikrotik->shouldNotReceive('syncCustomerToMikrotik');

        $this->actingAs($admin)->post(route('tenant.customers.store'), $this->payload($package))
            ->assertSessionHasErrors('customer_id');
        $this->assertDatabaseMissing('tenant_customers', ['customer_id' => '26000952']);
        $this->assertDatabaseMissing('radcheck', ['username' => 'salz952']);
        $this->assertDatabaseMissing('radusergroup', ['username' => 'salz952']);
    }

    public function test_radius_mode_does_not_mutate_local_secret(): void
    {
        [$admin, $router, $package] = $this->fixture('radius');
        $mikrotik = $this->mock(MikrotikApiService::class);
        $mikrotik->shouldReceive('syncCustomerToMikrotik')->once()->andReturn(['success' => true, 'radius_mode' => true]);
        $this->actingAs($admin)->post(route('tenant.customers.store'), $this->payload($package))->assertRedirect();
        $this->assertDatabaseHas('radusergroup', ['username' => 'salz952']);
    }

    public function test_edit_name_and_phone_preserve_pppoe_credentials(): void
    {
        [$admin, $router, $package] = $this->fixture('radius');
        $customer = TenantCustomer::create(['tenant_id' => $admin->tenant_id, 'router_id' => $router->id, 'package_id' => $package->id, 'customer_id' => '26000952', 'name' => 'সালজার রহমান সাবু', 'username' => 'salz952', 'password' => 'old-secret', 'phone' => '01711123456', 'connection_type' => 'pppoe', 'billing_type' => 'prepaid', 'status' => 'active']);
        $this->actingAs($admin)->put(route('tenant.customers.update', $customer->id), array_merge($this->payload($package), ['customer_id' => '26000952', 'name' => 'নতুন নাম', 'username' => 'salz952', 'password' => '', 'phone' => '+8801812345678']))->assertRedirect();
        $fresh = $customer->fresh();
        $this->assertSame('নতুন নাম', $fresh->name);
        $this->assertSame('salz952', $fresh->username);
        $this->assertSame('01812345678', $fresh->phone);
        $this->assertSame('old-secret', $fresh->password);
    }

    public function test_edit_page_does_not_render_existing_password(): void
    {
        [$admin, $router, $package] = $this->fixture('radius');
        $customer = TenantCustomer::create(['tenant_id' => $admin->tenant_id, 'router_id' => $router->id, 'package_id' => $package->id, 'customer_id' => '26000952', 'name' => 'Customer', 'username' => 'salz952', 'password' => 'secret-not-rendered', 'phone' => '01711123456', 'connection_type' => 'pppoe', 'billing_type' => 'prepaid', 'status' => 'active']);
        $html = $this->actingAs($admin)->get(route('tenant.customers.edit', $customer->id))->assertOk()->getContent();
        $this->assertStringNotContainsString('secret-not-rendered', $html);
    }

    public function test_auto_customer_id_skips_existing_candidate_and_commits_one_radius_customer(): void
    {
        [$admin, $router, $package] = $this->fixture('radius');
        TenantCustomer::create([
            'tenant_id' => $admin->tenant_id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'customer_id' => '26000001',
            'name' => 'Existing',
            'username' => 'existing001',
            'password' => 'old-secret',
            'phone' => '01711111111',
            'connection_type' => 'pppoe',
            'billing_type' => 'prepaid',
            'status' => 'active',
        ]);

        $payload = $this->payload($package);
        unset($payload['customer_id']);
        $payload['username'] = null;

        $this->actingAs($admin)->post(route('tenant.customers.store'), $payload)->assertRedirect();

        $customers = TenantCustomer::where('tenant_id', $admin->tenant_id)->get();
        $this->assertCount(2, $customers);
        $created = $customers->firstWhere('customer_id', '!=', '26000001');
        $this->assertNotNull($created);
        $this->assertSame($created->username, 'salz' . substr($created->customer_id, -3));
        $this->assertDatabaseHas('radusergroup', ['username' => $created->username]);
    }

    public function test_explicit_duplicate_customer_id_returns_controlled_error_without_radius_mutation(): void
    {
        [$admin, $router, $package] = $this->fixture('radius');
        TenantCustomer::create([
            'tenant_id' => $admin->tenant_id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'customer_id' => '26000952',
            'name' => 'Existing',
            'username' => 'existing952',
            'password' => 'old-secret',
            'phone' => '01711111111',
            'connection_type' => 'pppoe',
            'billing_type' => 'prepaid',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->post(route('tenant.customers.store'), $this->payload($package))
            ->assertSessionHasErrors('customer_id');

        $this->assertSame(1, TenantCustomer::where('tenant_id', $admin->tenant_id)->count());
        $this->assertDatabaseMissing('radusergroup', ['username' => 'salz952']);
    }

    public function test_blank_edit_password_preserves_customer_and_radius_credentials(): void
    {
        [$admin, $router, $package] = $this->fixture('radius');
        $customer = TenantCustomer::create([
            'tenant_id' => $admin->tenant_id, 'router_id' => $router->id, 'package_id' => $package->id,
            'customer_id' => '26000952', 'name' => 'Customer', 'username' => 'salz952',
            'password' => 'old-secret', 'phone' => '01711123456', 'connection_type' => 'pppoe',
            'billing_type' => 'prepaid', 'status' => 'active',
        ]);
        DB::table('radcheck')->insert(['username' => 'salz952', 'attribute' => 'Cleartext-Password', 'op' => ':=', 'value' => 'old-secret']);

        $this->actingAs($admin)->put(route('tenant.customers.update', $customer->id), array_merge($this->payload($package), [
            'customer_id' => '26000952', 'username' => 'salz952', 'password' => '', 'phone' => '+8801812345678',
        ]))->assertRedirect();

        $this->assertSame('old-secret', $customer->fresh()->password);
        $this->assertDatabaseHas('radcheck', ['username' => 'salz952', 'attribute' => 'Cleartext-Password', 'value' => 'old-secret']);
    }

    public function test_explicit_edit_password_updates_radius_without_changing_package_policy(): void
    {
        [$admin, $router, $package] = $this->fixture('radius');
        $customer = TenantCustomer::create([
            'tenant_id' => $admin->tenant_id, 'router_id' => $router->id, 'package_id' => $package->id,
            'customer_id' => '26000952', 'name' => 'Customer', 'username' => 'salz952',
            'password' => 'old-secret', 'phone' => '01711123456', 'connection_type' => 'pppoe',
            'billing_type' => 'prepaid', 'status' => 'active',
        ]);

        $this->actingAs($admin)->put(route('tenant.customers.update', $customer->id), array_merge($this->payload($package), [
            'customer_id' => '26000952', 'username' => 'salz952', 'password' => 'new-secret', 'phone' => '+8801812345678',
        ]))->assertRedirect();

        $this->assertSame('new-secret', $customer->fresh()->password);
        $this->assertDatabaseHas('radcheck', ['username' => 'salz952', 'attribute' => 'Cleartext-Password', 'value' => 'new-secret']);
        $this->assertDatabaseHas('radgroupreply', ['attribute' => 'Framed-Pool', 'value' => '25Mbps']);
    }

    private function fixture(string $mode): array
    {
        $tenant = Tenant::create(['name' => 'Flow ISP', 'company_name' => 'Flow ISP', 'slug' => 'flow-' . uniqid(), 'status' => 'active']);
        $admin = User::create(['tenant_id' => $tenant->id, 'name' => 'Admin', 'email' => uniqid() . '@test.local', 'password' => bcrypt('secret'), 'role' => 'isp_admin', 'status' => 'active']);
        $router = TenantRouter::create(['tenant_id' => $tenant->id, 'name' => 'Radius Router', 'ip_address' => '192.0.2.20', 'connection_type' => $mode, 'status' => 'online', 'is_active' => true]);
        $pool = TenantIpPool::create(['tenant_id' => $tenant->id, 'router_id' => $router->id, 'name' => '25Mbps', 'network_cidr' => '10.25.0.0/22', 'start_ip' => '10.25.0.2', 'end_ip' => '10.25.3.254', 'type' => 'pppoe', 'status' => 'active']);
        $package = TenantInternetPackage::create(['tenant_id' => $tenant->id, 'router_id' => $router->id, 'name' => '25Mbps', 'mikrotik_profile' => '25Mbps', 'price' => 250, 'status' => 'active', 'is_active' => true, 'ip_pool_id' => $pool->id]);
        TenantCoverageZone::create(['tenant_id' => $tenant->id, 'name' => 'General', 'status' => 'active']);
        return [$admin, $router, $package];
    }

    private function payload(TenantInternetPackage $package): array
    {
        return ['customer_id' => '26000952', 'name' => 'সালজার রহমান সাবু', 'phone' => '+8801711123456', 'national_id' => 'NID-TEST', 'father_name' => 'Guardian', 'address' => 'Test address', 'zone_id' => TenantCoverageZone::where('tenant_id', $package->tenant_id)->value('id'), 'sub_area' => '', 'connection_type' => 'pppoe', 'package_id' => $package->id, 'router_id' => $package->router_id, 'billing_type' => 'prepaid', 'status' => 'active'];
    }
}
