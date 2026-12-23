<?php

namespace Tests\Unit;

use App\Models\TenantOlt;
use App\Services\Network\Olt\HsgqDriver;
use App\Services\Network\OltApiService;
use PHPUnit\Framework\TestCase;

class HsgqFixtureParserTest extends TestCase
{
    private function fixture(string $name): array
    {
        $path = dirname(__DIR__).'/Fixtures/Hsgq/'.$name.'.json';
        return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    private function olt(): TenantOlt
    {
        $olt = $this->getMockBuilder(TenantOlt::class)->onlyMethods(['getAttribute'])->getMock();
        $olt->method('getAttribute')->willReturnMap([['id', 2], ['tenant_id', 1]]);
        return $olt;
    }

    public function test_hsgq_fixtures_build_a_complete_parallel_plan(): void
    {
        $driver = new HsgqDriver($this->createMock(OltApiService::class));
        $plan = $driver->buildSyncPlan($this->olt(), [
            'system' => $this->fixture('board_system'),
            'pon' => $this->fixture('board_pon'),
            'inventory' => $this->fixture('onu_inventory'),
            'state' => $this->fixture('onu_state'),
            'learned_mac' => $driver->parseLearnedMacRows($this->fixture('pon_mac_table')['data']),
        ]);

        $this->assertTrue($plan['success']);
        $this->assertSame(3, $plan['total_onus']);
        $this->assertSame(2, $plan['online_onus']);
        $this->assertSame(1, $plan['offline_onus']);
        $this->assertSame('BB:00:00:00:00:07', $plan['onus'][0]['router_mac']);
        $this->assertSame(-17.3, $plan['onus'][0]['rx_power_dbm']);
    }

    public function test_incomplete_fixture_is_not_marked_successful(): void
    {
        $driver = new HsgqDriver($this->createMock(OltApiService::class));
        $plan = $driver->buildSyncPlan($this->olt(), [
            'inventory' => $this->fixture('onu_inventory'),
            'state' => null,
            'learned_mac' => [],
        ]);

        $this->assertFalse($plan['success']);
        $this->assertFalse($plan['inventory_complete']);
    }

    public function test_fixture_parallel_plan_matches_captured_legacy_summary(): void
    {
        $driver = new HsgqDriver($this->createMock(OltApiService::class));
        $plan = $driver->buildSyncPlan($this->olt(), [
            'pon' => $this->fixture('board_pon'),
            'inventory' => $this->fixture('onu_inventory'),
            'state' => $this->fixture('onu_state'),
            'learned_mac' => $driver->parseLearnedMacRows($this->fixture('pon_mac_table')['data']),
        ]);

        $comparison = $driver->compareSyncSummary([
            'success' => true,
            'total_onus' => 3,
            'online_onus' => 2,
            'offline_onus' => 1,
        ], $plan);

        $this->assertTrue($comparison['matches']);
        $this->assertSame([], $comparison['differences']);
    }
}
