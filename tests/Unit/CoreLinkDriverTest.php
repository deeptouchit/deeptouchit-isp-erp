<?php

namespace Tests\Unit;

use App\Models\TenantOlt;
use App\Services\Network\Olt\CoreLinkDriver;
use App\Services\Network\OltApiService;
use PHPUnit\Framework\TestCase;

class CoreLinkDriverTest extends TestCase
{
    private function olt(): TenantOlt
    {
        $olt = $this->getMockBuilder(TenantOlt::class)->onlyMethods(['getAttribute'])->getMock();
        $olt->method('getAttribute')->willReturnMap([['id', 4], ['tenant_id', 1], ['vendor', 'Core Link'], ['model', 'HA7302V']]);
        return $olt;
    }

    public function test_corelink_inventory_xml_builds_plan(): void
    {
        $driver = new CoreLinkDriver($this->createMock(OltApiService::class));
        $plan = $driver->buildSyncPlan($this->olt(), ['system' => ['product_name' => 'HA7302V'], 'inventory' => '<xml><item onu="1/2:7,xx,aa:bb:cc:dd:ee:ff,up,x,x,x,x,x,x,180,x,x,x,2.1,-19.5"/></xml>']);
        $this->assertTrue($plan['success']);
        $this->assertSame(1, $plan['total_onus']);
        $this->assertSame('1/2', $plan['onus'][0]['pon_port']);
        $this->assertSame(-19.5, $plan['onus'][0]['rx_power_dbm']);
    }

    public function test_incomplete_corelink_inventory_is_not_successful(): void
    {
        $driver = new CoreLinkDriver($this->createMock(OltApiService::class));
        $plan = $driver->buildSyncPlan($this->olt(), ['system' => null, 'inventory' => null]);
        $this->assertFalse($plan['success']);
    }
}
