<?php

namespace Tests\Unit;

use App\Models\TenantOlt;
use App\Services\Network\Olt\FastCgiDriver;
use App\Services\Network\OltApiService;
use PHPUnit\Framework\TestCase;

class FastCgiFixtureParserTest extends TestCase
{
    private function olt(): TenantOlt
    {
        $olt = $this->getMockBuilder(TenantOlt::class)->onlyMethods(['getAttribute'])->getMock();
        $olt->method('getAttribute')->willReturnMap([['id', 8], ['tenant_id', 1], ['vendor', 'CoreLink'], ['model', 'HA7302V']]);
        return $olt;
    }

    public function test_fastcgi_plan_normalizes_inventory_optical_and_learned_mac(): void
    {
        $driver = new FastCgiDriver($this->createMock(OltApiService::class));
        $plan = $driver->buildSyncPlan($this->olt(), [
            'system' => ['DevType' => 'CoreLink'],
            'mac' => ['MacArray' => [['PonPort' => '0/1/1', 'OnuId' => 4, 'MacAddress' => 'aa-bb-cc-dd-ee-ff', 'Vlan' => 120]]],
            'ports' => [
                '0/1/1' => [
                    'inventory' => ['list' => [['OnuId' => 4, 'MacAddress' => '11:22:33:44:55:66', 'RunningState' => 1, 'OnuName' => 'Test ONU']]],
                    'optical' => [['OnuId' => 4, 'RxPower' => '-20.5', 'TxPower' => '2.1', 'Range' => 321]],
                ],
            ],
        ]);
        $this->assertTrue($plan['success']);
        $this->assertSame(1, $plan['total_onus']);
        $this->assertSame('AA:BB:CC:DD:EE:FF', $plan['onus'][0]['router_mac']);
        $this->assertSame(321, $plan['onus'][0]['distance_m']);
    }

    public function test_fastcgi_incomplete_inventory_is_not_successful(): void
    {
        $driver = new FastCgiDriver($this->createMock(OltApiService::class));
        $plan = $driver->buildSyncPlan($this->olt(), ['system' => null, 'mac' => [], 'ports' => ['0/1/1' => ['inventory' => null, 'optical' => null]]]);
        $this->assertFalse($plan['success']);
    }
}
