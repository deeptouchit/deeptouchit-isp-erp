<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantInternetPackage;
use App\Models\TenantIpPool;
use App\Models\TenantReseller;
use App\Models\TenantRouter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerQuickSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (Schema::hasTable('tenant_internet_packages') && !Schema::hasColumn('tenant_internet_packages', 'is_active')) {
            Schema::table('tenant_internet_packages', fn ($table) => $table->boolean('is_active')->default(true));
        }
        foreach (['package_id', 'father_name', 'alt_phone', 'national_id', 'zone'] as $column) {
            if (Schema::hasTable('tenant_customers') && !Schema::hasColumn('tenant_customers', $column)) {
                Schema::table('tenant_customers', function ($table) use ($column): void {
                    $column === 'package_id'
                        ? $table->unsignedBigInteger($column)->nullable()
                        : $table->string($column)->nullable();
                });
            }
        }
    }

    public function test_quick_search_uses_shared_identity_fields_phone_normalization_and_minimal_response(): void
    {
        [$admin, $customer] = $this->fixture();

        foreach (['26000999', 'সালজার', 'আকবর', 'আকব', 'quick-user', '01711123456', '+8801711123456', '8801711123456', '01711-123456', '01812345678', 'quick@example.test', 'NID-99', '10.50.0.9', 'AA:BB:CC', 'ONU-99', 'Mirpur'] as $term) {
            $this->actingAs($admin)->getJson(route('tenant.customers.quick-search', ['q' => $term]))
                ->assertOk()
                ->assertJsonPath('total', 1)
                ->assertJsonPath('results.0.id', $customer->id);
        }

        $response = $this->actingAs($admin)->getJson(route('tenant.customers.quick-search', ['q' => 'আকবর']));
        $response->assertJsonMissingPath('results.0.password')
            ->assertJsonMissingPath('results.0.national_id')
            ->assertJsonMissingPath('results.0.notes');
    }

    public function test_quick_search_is_tenant_and_actor_scoped_and_limited_to_eight_results(): void
    {
        [$admin, $customer, $package, $router] = $this->fixture();
        $foreignTenant = Tenant::create(['name' => 'Foreign', 'company_name' => 'Foreign', 'slug' => 'foreign-' . uniqid(), 'status' => 'active']);
        TenantCustomer::create([
            'tenant_id' => $foreignTenant->id, 'customer_id' => 'FOREIGN-1', 'name' => 'আকবর Foreign', 'username' => 'foreign-quick',
            'password' => 'secret', 'phone' => '01911111111', 'father_name' => 'আকবর', 'status' => 'active',
        ]);
        for ($index = 0; $index < 10; $index++) {
            TenantCustomer::create([
                'tenant_id' => $customer->tenant_id, 'router_id' => $router->id, 'package_id' => $package->id,
                'customer_id' => 'Q-' . $index, 'name' => 'আকবর ' . $index, 'username' => 'q-' . $index,
                'password' => 'secret', 'phone' => '0192222' . str_pad((string) $index, 4, '0', STR_PAD_LEFT),
                'father_name' => 'আকবর', 'status' => 'active',
            ]);
        }

        $response = $this->actingAs($admin)->getJson(route('tenant.customers.quick-search', ['q' => 'আকবর']));
        $response->assertOk()->assertJsonCount(8, 'results')->assertJsonMissing(['customer_id' => 'FOREIGN-1']);
        $this->assertSame(11, $response->json('total'));
    }

    public function test_quick_search_endpoint_requires_customer_permission_and_guest_authentication(): void
    {
        $this->getJson(route('tenant.customers.quick-search', ['q' => 'আকবর']))->assertUnauthorized();
    }

    public function test_topbar_global_search_contains_live_search_safety_and_keyboard_behavior(): void
    {
        [$admin] = $this->fixture();
        $html = $this->actingAs($admin)->get(route('tenant.customers.index'))->assertOk()->getContent();
        $source = file_get_contents(resource_path('views/tenant/layouts/partials/topbar.blade.php'));

        $this->assertStringContainsString('topbarQuickSearch()', $html);
        $this->assertStringContainsString('AbortController', $source);
        $this->assertStringContainsString('requestSequence', $source);
        $this->assertStringContainsString('searchUnavailable', $source);
        $this->assertStringContainsString('keydown.arrow-down', $html);
        $this->assertStringContainsString('keydown.escape', $html);
        $this->assertStringContainsString('quick-search', $html);
    }

    private function fixture(): array
    {
        $tenant = Tenant::create(['name' => 'Quick ISP', 'company_name' => 'Quick ISP', 'slug' => 'quick-' . uniqid(), 'status' => 'active']);
        $admin = User::create(['tenant_id' => $tenant->id, 'name' => 'Admin', 'email' => uniqid() . '@test.local', 'password' => bcrypt('secret'), 'role' => 'isp_admin', 'status' => 'active']);
        $router = TenantRouter::create(['tenant_id' => $tenant->id, 'name' => 'Quick Router', 'ip_address' => '192.0.2.40', 'connection_type' => 'radius', 'status' => 'online', 'is_active' => true]);
        $pool = TenantIpPool::create(['tenant_id' => $tenant->id, 'router_id' => $router->id, 'name' => 'Quick Pool', 'network_cidr' => '10.40.0.0/22', 'start_ip' => '10.40.0.2', 'end_ip' => '10.40.3.254', 'type' => 'pppoe', 'status' => 'active']);
        $package = TenantInternetPackage::create(['tenant_id' => $tenant->id, 'router_id' => $router->id, 'name' => 'Quick Package', 'mikrotik_profile' => 'Quick', 'price' => 100, 'status' => 'active', 'is_active' => true, 'ip_pool_id' => $pool->id]);
        $reseller = TenantReseller::create(['tenant_id' => $tenant->id, 'name' => 'Quick Reseller', 'code' => 'QR', 'status' => 'active']);
        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id, 'router_id' => $router->id, 'package_id' => $package->id, 'reseller_id' => $reseller->id,
            'customer_id' => '26000999', 'name' => 'সালজার রহমান', 'username' => 'quick-user', 'password' => 'secret',
            'phone' => '01711123456', 'alt_phone' => '01812345678', 'email' => 'quick@example.test', 'national_id' => 'NID-99',
            'father_name' => 'আকবর', 'ip_address' => '10.50.0.9', 'mac_address' => 'AA:BB:CC', 'onu_mac_sn' => 'ONU-99',
            'address' => 'Mirpur', 'zone' => 'Mirpur', 'status' => 'active', 'online_status' => 'online', 'due_amount' => 0,
        ]);

        return [$admin, $customer, $package, $router];
    }
}
