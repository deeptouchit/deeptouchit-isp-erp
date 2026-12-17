<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantInternetPackage;
use App\Models\TenantRouter;
use App\Models\User;
use App\Services\Network\MikrotikApiService;
use App\Services\Network\RadiusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerPackageRadiusTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_customer_radius_sync_reports_service_failure(): void
    {
        [$admin, $customer] = $this->fixture();

        $this->mock(RadiusService::class, function ($mock): void {
            $mock->shouldReceive('syncCustomerSubscriber')->once()->andReturn([
                'success' => false,
                'message' => 'Pool is not configured.',
            ]);
        });

        $this->actingAs($admin)
            ->postJson(route('tenant.customers.sync-radius', $customer->id))
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Pool is not configured.',
                'customer_id' => $customer->id,
            ]);
    }

    public function test_single_customer_radius_sync_reports_success_only_after_service_success(): void
    {
        [$admin, $customer] = $this->fixture();

        $this->mock(RadiusService::class, function ($mock): void {
            $mock->shouldReceive('syncCustomerSubscriber')->once()->andReturn([
                'success' => true,
                'message' => 'Subscriber synchronized.',
            ]);
        });

        $this->actingAs($admin)
            ->postJson(route('tenant.customers.sync-radius', $customer->id))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Customer synchronized with RADIUS successfully.',
                'customer_id' => $customer->id,
            ]);
    }

    public function test_package_change_commits_policy_before_disconnect_observes_new_state(): void
    {
        [$admin, $customer, $old, $new] = $this->fixture();
        $group = RadiusService::getGroupName($new);
        $events = [];

        $this->mock(RadiusService::class, function ($mock) use ($group, $new, &$events): void {
            $mock->shouldReceive('syncCustomerSubscriber')->once()->andReturnUsing(function ($subscriber) use ($group, $new, &$events): array {
                $events[] = 'radius';
                DB::table('radgroupreply')->insert(['groupname' => $group, 'attribute' => 'Framed-Pool', 'op' => ':=', 'value' => 'pool-new', 'tenant_id' => $subscriber->tenant_id]);
                DB::table('radusergroup')->insert(['username' => $subscriber->username, 'groupname' => $group, 'priority' => 1, 'tenant_id' => $subscriber->tenant_id]);
                return ['success' => true];
            });
        });
        $this->mock(MikrotikApiService::class, function ($mock) use ($customer, $new, &$events): void {
            $mock->shouldReceive('terminateActiveSession')->once()->andReturnUsing(function () use ($customer, $new, &$events): array {
                $events[] = 'disconnect';
                $this->assertSame($new->id, $customer->fresh()->getAttribute('package_id') ?: $customer->fresh()->getAttribute('internet_package_id'));
                $this->assertDatabaseHas('radgroupreply', ['attribute' => 'Framed-Pool', 'value' => 'pool-new']);
                return ['success' => true, 'message' => 'Disconnected'];
            });
        });

        $this->actingAs($admin)->postJson(route('tenant.customers.update-package', $customer->id), [
            'package_id' => $new->id,
            'update_bill' => false,
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertSame(['radius', 'disconnect'], $events);
        $this->assertSame($new->id, $customer->fresh()->getAttribute('package_id') ?: $customer->fresh()->getAttribute('internet_package_id'));
        $this->assertDatabaseHas('radusergroup', ['username' => $customer->username, 'groupname' => $group]);
        $this->assertDatabaseHas('radgroupreply', ['groupname' => $group, 'attribute' => 'Framed-Pool', 'value' => 'pool-new']);
    }

    public function test_radius_failure_rolls_back_package_policy_and_disconnect(): void
    {
        [$admin, $customer, $old, $new] = $this->fixture();
        $oldGroup = RadiusService::getGroupName($old);
        DB::table('radgroupreply')->insert(['groupname' => $oldGroup, 'attribute' => 'Framed-Pool', 'op' => ':=', 'value' => 'pool-old', 'tenant_id' => $customer->tenant_id]);
        $this->mock(RadiusService::class, function ($mock): void {
            $mock->shouldReceive('syncCustomerSubscriber')->once()->andReturn(['success' => false, 'message' => 'intentional failure']);
        });
        $mikrotik = $this->mock(MikrotikApiService::class);
        $mikrotik->shouldNotReceive('terminateActiveSession');

        $this->actingAs($admin)->postJson(route('tenant.customers.update-package', $customer->id), [
            'package_id' => $new->id,
            'update_bill' => false,
        ])->assertServerError();

        $this->assertSame($old->id, $customer->fresh()->getAttribute('package_id') ?: $customer->fresh()->getAttribute('internet_package_id'));
        $this->assertDatabaseHas('radgroupreply', ['groupname' => $oldGroup, 'value' => 'pool-old']);
        $this->assertDatabaseMissing('radgroupreply', ['groupname' => RadiusService::getGroupName($new)]);
    }

    public function test_disconnect_failure_preserves_committed_state_and_reports_failure(): void
    {
        [$admin, $customer, $old, $new] = $this->fixture();
        $group = RadiusService::getGroupName($new);
        $this->mock(RadiusService::class, function ($mock) use ($group): void {
            $mock->shouldReceive('syncCustomerSubscriber')->once()->andReturnUsing(function ($subscriber) use ($group): array {
                DB::table('radgroupreply')->insert(['groupname' => $group, 'attribute' => 'Framed-Pool', 'op' => ':=', 'value' => 'pool-new', 'tenant_id' => $subscriber->tenant_id]);
                return ['success' => true];
            });
        });
        $this->mock(MikrotikApiService::class, function ($mock): void {
            $mock->shouldReceive('terminateActiveSession')->once()->andReturn(['success' => false, 'message' => 'intentional disconnect failure']);
        });

        $response = $this->actingAs($admin)->postJson(route('tenant.customers.update-package', $customer->id), [
            'package_id' => $new->id,
            'update_bill' => false,
        ])->assertOk();

        $response->assertJsonPath('success', true)->assertJsonPath('disconnect_session', false);
        $this->assertSame($new->id, $customer->fresh()->getAttribute('package_id') ?: $customer->fresh()->getAttribute('internet_package_id'));
        $this->assertDatabaseHas('radgroupreply', ['groupname' => $group, 'value' => 'pool-new']);
    }

    private function fixture(): array
    {
        $tenant = Tenant::create(['name' => 'Tx ISP', 'company_name' => 'Tx ISP', 'slug' => 'tx-' . uniqid(), 'status' => 'active']);
        $admin = User::create(['tenant_id' => $tenant->id, 'name' => 'Admin', 'email' => uniqid() . '@test.local', 'password' => bcrypt('secret'), 'role' => 'isp_admin', 'status' => 'active']);
        $router = TenantRouter::create(['tenant_id' => $tenant->id, 'name' => 'Radius Router', 'ip_address' => '192.0.2.20', 'connection_type' => 'radius', 'status' => 'online', 'is_active' => true]);
        $old = TenantInternetPackage::create(['tenant_id' => $tenant->id, 'name' => 'Old', 'mikrotik_profile' => 'old', 'price' => 100, 'status' => 'active']);
        $new = TenantInternetPackage::create(['tenant_id' => $tenant->id, 'name' => 'New', 'mikrotik_profile' => 'new', 'price' => 200, 'status' => 'active']);
        $customer = TenantCustomer::create(['tenant_id' => $tenant->id, 'router_id' => $router->id, 'package_id' => $old->id, 'internet_package_id' => $old->id, 'customer_id' => 'TX-1', 'name' => 'Tx Customer', 'username' => 'tx-user', 'password' => 'secret', 'phone' => '01700000000', 'status' => 'active', 'monthly_bill' => 100]);
        $customer->update(['package_id' => $old->id, 'internet_package_id' => $old->id]);
        return [$admin, $customer, $old, $new];
    }
}
