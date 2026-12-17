<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantInternetPackage;
use App\Models\TenantIpPool;
use App\Models\TenantRouter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerIndexFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (Schema::hasTable('tenant_internet_packages') && ! Schema::hasColumn('tenant_internet_packages', 'is_active')) {
            Schema::table('tenant_internet_packages', fn ($table) => $table->boolean('is_active')->default(true));
        }
        foreach (['package_id', 'alt_phone', 'father_name'] as $column) {
            if (Schema::hasTable('tenant_customers') && ! Schema::hasColumn('tenant_customers', $column)) {
                Schema::table('tenant_customers', fn ($table) => $column === 'package_id'
                    ? $table->unsignedBigInteger($column)->nullable()
                    : $table->string($column)->nullable());
            }
        }
    }

    public function test_server_search_matches_customer_id_username_name_and_phone(): void
    {
        [$admin, $customer] = $this->fixture();

        foreach ([$customer->customer_id, $customer->username, $customer->name, $customer->phone, '+8801711123456', 'আকবর', 'আকব'] as $term) {
            $this->actingAs($admin)->get(route('tenant.customers.index', ['search' => $term]))
                ->assertOk()
                ->assertSee($customer->name);
        }
    }

    public function test_search_matches_alt_phone_and_combines_with_package_status_and_router(): void
    {
        [$admin, $customer, $package, $router] = $this->fixture();

        $this->actingAs($admin)->get(route('tenant.customers.index', [
            'search' => '01812345678',
            'package_id' => $package->id,
            'status' => 'active',
            'router_id' => $router->id,
        ]))->assertOk()->assertSee($customer->name);
    }

    public function test_customer_index_is_tenant_scoped_for_search(): void
    {
        [$admin, $customer] = $this->fixture();
        $foreignTenant = Tenant::create(['name' => 'Foreign ISP', 'company_name' => 'Foreign ISP', 'slug' => 'foreign-' . uniqid(), 'status' => 'active']);
        TenantCustomer::create([
            'tenant_id' => $foreignTenant->id, 'customer_id' => 'FOREIGN-1', 'name' => 'Foreign Customer',
            'username' => 'foreign-user', 'password' => 'secret', 'phone' => '01700000000', 'father_name' => 'আকবর', 'status' => 'active',
        ]);

        $this->actingAs($admin)->get(route('tenant.customers.index', ['search' => 'Foreign Customer']))
            ->assertOk()->assertDontSee('>Foreign Customer<', false);
        $this->actingAs($admin)->get(route('tenant.customers.index', ['search' => 'আকবর']))
            ->assertOk()->assertDontSee('Foreign Customer');
        $this->assertDatabaseHas('tenant_customers', ['id' => $customer->id]);
    }

    public function test_search_pagination_preserves_filters_and_starts_at_first_page_when_submitted(): void
    {
        [$admin, $customer, $package] = $this->fixture();

        $response = $this->actingAs($admin)->get(route('tenant.customers.index', [
            'search' => $customer->username,
            'package_id' => $package->id,
            'status' => 'active',
            'page' => 1,
        ]));

        $response->assertOk()->assertSee($customer->name);
        $this->assertStringContainsString('search=', $response->viewData('customers')->url(1));
        $this->assertStringContainsString('package_id=', $response->viewData('customers')->url(1));
        $this->assertStringContainsString('status=', $response->viewData('customers')->url(1));
    }

    public function test_rendered_customer_filter_uses_debounced_server_search_and_correct_form_id(): void
    {
        [$admin] = $this->fixture();

        $html = $this->actingAs($admin)->get(route('tenant.customers.index'))->assertOk()->getContent();
        $this->assertStringContainsString('id="customers-filter-form"', $html);
        $this->assertStringContainsString('@input="handleLiveSearch($event.target.value)"', $html);
        $this->assertStringContainsString('setTimeout(() => this.submitSearchNow(), 400)', $html);
        $this->assertStringContainsString("getElementById('customers-filter-form')", $html);
        $this->assertStringNotContainsString("getElementById('customerFilterForm')", $html);
        $this->assertStringNotContainsString('filterRowsOnly', $html);
    }

    public function test_ajax_results_return_only_server_rendered_customer_results_partial(): void
    {
        [$admin, $customer] = $this->fixture();

        $response = $this->actingAs($admin)
            ->withHeaders(['X-Customer-Results' => '1', 'X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('tenant.customers.index', ['search' => $customer->username]));

        $response->assertOk()
            ->assertSee($customer->name)
            ->assertSee('data-customer-kpi-fragment')
            ->assertSee('data-customer-results-fragment')
            ->assertDontSee('customers-filter-form')
            ->assertDontSee('id="customer-results"');
    }

    public function test_rendered_customer_results_use_ajax_debounce_abort_and_pagination_handlers(): void
    {
        [$admin] = $this->fixture();

        $html = $this->actingAs($admin)->get(route('tenant.customers.index'))->assertOk()->getContent();

        $this->assertStringContainsString('id="customer-results"', $html);
        $this->assertStringContainsString('id="customer-kpi-summary"', $html);
        $this->assertStringContainsString('setTimeout(() => this.submitSearchNow(), 400)', $html);
        $this->assertStringContainsString('new AbortController()', $html);
        $this->assertStringContainsString("'X-Customer-Results': '1'", $html);
        $this->assertStringContainsString('DOMParser()', $html);
        $this->assertStringContainsString('handleCustomerResultsClick($event)', $html);
        $this->assertStringContainsString('params.delete(\'page\')', $html);
        $this->assertStringNotContainsString('form.action = action.pathname', $html);
    }

    public function test_kpi_counts_follow_search_package_online_due_and_expired_filters(): void
    {
        [$admin, $customer, $package, $router] = $this->fixture();
        $secondPackage = TenantInternetPackage::create([
            'tenant_id' => $customer->tenant_id, 'router_id' => $router->id, 'name' => 'Second Package',
            'mikrotik_profile' => 'Second', 'price' => 200, 'status' => 'active', 'is_active' => true,
            'ip_pool_id' => $package->ip_pool_id,
        ]);
        TenantCustomer::create([
            'tenant_id' => $customer->tenant_id, 'router_id' => $router->id, 'package_id' => $secondPackage->id,
            'customer_id' => 'FILTER-2', 'name' => 'Second Customer', 'username' => 'second-user',
            'password' => 'secret', 'phone' => '01800000000', 'status' => 'due', 'online_status' => 'online',
            'billing_type' => 'prepaid', 'connection_type' => 'pppoe', 'due_amount' => 100,
            'expiry_date' => now()->subDay(),
        ]);

        $this->actingAs($admin)->get(route('tenant.customers.index'))
            ->assertViewHas('totalCustomers', 2)
            ->assertViewHas('onlineSessionsCount', 1)
            ->assertViewHas('dueAccountsCount', 1)
            ->assertViewHas('expiredAccountsCount', 1);
        $this->actingAs($admin)->get(route('tenant.customers.index', ['search' => 'Second Customer']))
            ->assertViewHas('totalCustomers', 1)
            ->assertViewHas('onlineSessionsCount', 1);
        $this->actingAs($admin)->get(route('tenant.customers.index', ['package_id' => $secondPackage->id]))
            ->assertViewHas('totalCustomers', 1)
            ->assertViewHas('dueAccountsCount', 1);
    }

    public function test_specialized_customer_routes_preserve_fixed_scope_in_html_and_ajax(): void
    {
        [$admin, $customer, $package, $router] = $this->fixture();
        TenantCustomer::create([
            'tenant_id' => $customer->tenant_id, 'router_id' => $router->id, 'package_id' => $package->id,
            'customer_id' => 'ONLINE-1', 'name' => 'Online Customer', 'username' => 'online-user',
            'password' => 'secret', 'phone' => '01800000001', 'father_name' => 'আকবর', 'status' => 'active', 'online_status' => 'online',
            'connection_type' => 'pppoe', 'due_amount' => 0,
        ]);
        TenantCustomer::create([
            'tenant_id' => $customer->tenant_id, 'router_id' => $router->id, 'package_id' => $package->id,
            'customer_id' => 'EXPIRED-1', 'name' => 'Expired Customer', 'username' => 'expired-user',
            'password' => 'secret', 'phone' => '01800000002', 'father_name' => 'আকবর', 'status' => 'expired', 'online_status' => 'offline',
            'connection_type' => 'pppoe', 'expiry_date' => now()->subDay(), 'due_amount' => 0,
        ]);
        TenantCustomer::create([
            'tenant_id' => $customer->tenant_id, 'router_id' => $router->id, 'package_id' => $package->id,
            'customer_id' => 'DUE-1', 'name' => 'Due Customer', 'username' => 'due-user',
            'password' => 'secret', 'phone' => '01800000003', 'father_name' => 'আকবর', 'status' => 'due', 'online_status' => 'offline',
            'connection_type' => 'pppoe', 'due_amount' => 100,
        ]);
        TenantCustomer::create([
            'tenant_id' => $customer->tenant_id, 'router_id' => $router->id, 'package_id' => $package->id,
            'customer_id' => 'DISC-1', 'name' => 'Disconnected Customer', 'username' => 'disc-user',
            'password' => 'secret', 'phone' => '01800000004', 'father_name' => 'আকবর', 'status' => 'disconnected', 'online_status' => 'offline',
            'connection_type' => 'pppoe', 'due_amount' => 0,
        ]);

        $routes = [
            'tenant.customers.online' => ['Online Customer', 'Expired Customer'],
            'tenant.customers.expired' => ['Expired Customer', 'Online Customer'],
            'tenant.customers.due' => ['Due Customer', 'Online Customer'],
            'tenant.customers.disconnected' => ['Disconnected Customer', 'Online Customer'],
        ];
        foreach ($routes as $route => [$included, $excluded]) {
            $url = route($route);
            $this->actingAs($admin)->get($url)->assertOk()->assertSee($included)->assertDontSee($excluded);
            $this->actingAs($admin)->withHeaders(['X-Customer-Results' => '1'])
                ->get($url, ['search' => $included])
                ->assertOk()->assertSee('data-customer-kpi-fragment')->assertSee('data-customer-results-fragment');
            $this->actingAs($admin)->withHeaders(['X-Customer-Results' => '1'])
                ->get($url, ['search' => 'আকব'])
                ->assertOk()->assertSee($included)->assertSee('data-customer-kpi-fragment');
        }

        $this->actingAs($admin)->get(route('tenant.customers.online'))
            ->assertDontSee('name="online_status"');
    }

    private function fixture(): array
    {
        $tenant = Tenant::create(['name' => 'Filter ISP', 'company_name' => 'Filter ISP', 'slug' => 'filter-' . uniqid(), 'status' => 'active']);
        $admin = User::create(['tenant_id' => $tenant->id, 'name' => 'Admin', 'email' => uniqid() . '@test.local', 'password' => bcrypt('secret'), 'role' => 'isp_admin', 'status' => 'active']);
        $router = TenantRouter::create(['tenant_id' => $tenant->id, 'name' => 'Filter Router', 'ip_address' => '192.0.2.30', 'connection_type' => 'radius', 'status' => 'online', 'is_active' => true]);
        $pool = TenantIpPool::create(['tenant_id' => $tenant->id, 'router_id' => $router->id, 'name' => 'Filter Pool', 'network_cidr' => '10.30.0.0/22', 'start_ip' => '10.30.0.2', 'end_ip' => '10.30.3.254', 'type' => 'pppoe', 'status' => 'active']);
        $package = TenantInternetPackage::create(['tenant_id' => $tenant->id, 'router_id' => $router->id, 'name' => 'Filter Package', 'mikrotik_profile' => 'Filter', 'price' => 100, 'status' => 'active', 'is_active' => true, 'ip_pool_id' => $pool->id]);
        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id, 'router_id' => $router->id, 'package_id' => $package->id,
            'customer_id' => 'FILTER-1', 'name' => 'সালজার ফিল্টার', 'username' => 'salzfilter',
            'password' => 'secret', 'phone' => '01711123456', 'alt_phone' => '01812345678', 'father_name' => 'আকবর',
            'status' => 'active', 'online_status' => 'offline', 'billing_type' => 'prepaid',
            'connection_type' => 'pppoe', 'due_amount' => 0,
        ]);

        return [$admin, $customer, $package, $router];
    }
}
