<?php

namespace Tests\Unit;

use App\Models\Tenant;
use App\Models\TenantInternetPackage;
use App\Models\TenantIpPool;
use App\Models\TenantRouter;
use App\Services\Network\RadiusService;
use App\Services\Network\MikrotikApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RadiusPackageMappingTest extends TestCase
{
    use RefreshDatabase;

    public function test_explicit_pool_is_written_as_framed_pool_and_simultaneous_use_is_a_check(): void
    {
        [$package, $pool] = $this->packageWithPool();

        $this->assertTrue(app(RadiusService::class)->syncPackageGroup($package));
        $group = RadiusService::getGroupName($package);

        $this->assertDatabaseHas('radgroupreply', ['groupname' => $group, 'attribute' => 'Framed-Pool', 'value' => $pool->name]);
        $this->assertDatabaseHas('radgroupcheck', ['groupname' => $group, 'attribute' => 'Simultaneous-Use', 'op' => ':=', 'value' => '1']);
        $this->assertDatabaseMissing('radgroupreply', ['attribute' => 'Simultaneous-Use']);
        $this->assertDatabaseMissing('radgroupreply', ['attribute' => 'Mikrotik-Rate-Limit']);
        $this->assertDatabaseMissing('radgroupreply', ['attribute' => 'Mikrotik-Group']);
    }

    public function test_missing_inactive_wrong_tenant_and_wrong_router_pool_fail_without_fuzzy_matching(): void
    {
        [$package] = $this->packageWithPool();
        $package->ip_pool_id = null;
        $this->assertFalse(app(RadiusService::class)->syncPackageGroup($package));

        [$package, $pool] = $this->packageWithPool();
        $pool->status = 'inactive';
        $pool->save();
        $this->assertFalse(app(RadiusService::class)->syncPackageGroup($package));

        [$package, $pool] = $this->packageWithPool();
        $otherTenant = $this->tenant('Other ISP');
        $pool->tenant_id = $otherTenant->id;
        $pool->save();
        $this->assertFalse(app(RadiusService::class)->syncPackageGroup($package));

        [$package, $pool] = $this->packageWithPool();
        $routerA = TenantRouter::create(['tenant_id' => $package->tenant_id, 'name' => 'A', 'ip_address' => '192.0.2.1', 'connection_type' => 'api']);
        $routerB = TenantRouter::create(['tenant_id' => $package->tenant_id, 'name' => 'B', 'ip_address' => '192.0.2.2', 'connection_type' => 'api']);
        $package->router_id = $routerA->id;
        $pool->router_id = $routerB->id;
        $pool->save();
        $this->assertFalse(app(RadiusService::class)->syncPackageGroup($package));

        [$package] = $this->packageWithPool('pool-20M', null);
        $package->mikrotik_profile = 'pool-20M';
        $package->ip_pool_id = null;
        $this->assertFalse(app(RadiusService::class)->syncPackageGroup($package));
    }

    public function test_radius_package_sync_does_not_mutate_simple_queues_or_queue_types(): void
    {
        [$package] = $this->packageWithPool();
        $this->mock(MikrotikApiService::class, function ($mock): void {
            foreach (['pushSimpleQueue', 'deleteSimpleQueue', 'toggleSimpleQueue', 'pushQueueType', 'deleteQueueType'] as $method) {
                $mock->shouldNotReceive($method);
            }
        });

        $this->assertTrue(app(RadiusService::class)->syncPackageGroup($package));
    }

    private function packageWithPool(string $poolName = 'pool-20M', ?int $routerId = null): array
    {
        $tenant = $this->tenant('Mapping ISP');
        $pool = TenantIpPool::create([
            'tenant_id' => $tenant->id,
            'router_id' => $routerId,
            'name' => $poolName,
            'network_cidr' => '10.20.0.0/22',
            'start_ip' => '10.20.0.2',
            'end_ip' => '10.20.3.254',
            'status' => 'active',
        ]);
        $package = TenantInternetPackage::create([
            'tenant_id' => $tenant->id,
            'name' => '20Mbps',
            'mikrotik_profile' => 'different-profile',
            'ip_pool_id' => $pool->id,
            'price' => 100,
            'status' => 'active',
        ]);
        // Legacy SQLite schema has no is_active column; production has it.
        $package->is_active = true;

        return [$package, $pool];
    }

    private function tenant(string $name): Tenant
    {
        return Tenant::create([
            'name' => $name,
            'company_name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)) . '-' . uniqid(),
            'status' => 'active',
        ]);
    }
}
