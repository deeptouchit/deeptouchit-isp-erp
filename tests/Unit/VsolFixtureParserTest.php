<?php

namespace Tests\Unit;

use App\Models\TenantOlt;
use App\Services\Network\Olt\VsolDriver;
use App\Services\Network\OltApiService;
use PHPUnit\Framework\TestCase;

class VsolFixtureParserTest extends TestCase
{
    private function olt(): TenantOlt
    {
        $olt = $this->getMockBuilder(TenantOlt::class)->onlyMethods(['getAttribute'])->getMock();
        $olt->method('getAttribute')->willReturnMap([['id', 7], ['tenant_id', 1], ['total_pon_ports', 1], ['pon_ports_count', 1]]);
        return $olt;
    }

    private function html(): array
    {
        return [
            'system' => '<td>Device Model</td><td>V1600D4</td><td>Serial Number</td><td>VS123</td><td>Firmware Version</td><td>1.2</td>',
            'mac' => '<tr><td>120</td><td>aa:bb:cc:dd:ee:ff</td><td>x</td><td>EPON0/1:3</td></tr>',
            'status' => '<tr><td>EPON0/1:3</td><td>Online</td><td>aa:11:22:33:44:55</td><td>Customer</td><td>100m</td></tr>',
            'diagnostics' => '<tr><td>EPON0/1:3</td><td>x</td><td>x</td><td>-1</td><td>100</td><td>-2</td><td>-3</td><td>-4</td><td>-20.5</td></tr>',
        ];
    }

    public function test_vsol_html_snapshot_builds_normalized_plan(): void
    {
        $driver = new VsolDriver($this->createMock(OltApiService::class)); $html = $this->html();
        $plan = $driver->buildSyncPlan($this->olt(), ['system' => $html['system'], 'mac' => $html['mac'], 'status' => [1 => $html['status']], 'diagnostics' => [1 => $html['diagnostics']]]);
        $this->assertTrue($plan['success']);
        $this->assertSame(1, $plan['total_onus']);
        $this->assertSame('AA:BB:CC:DD:EE:FF', $plan['onus'][0]['router_mac']);
        $this->assertSame(-20.5, $plan['onus'][0]['rx_power_dbm']);
    }

    public function test_vsol_incomplete_snapshot_is_not_successful(): void
    {
        $driver = new VsolDriver($this->createMock(OltApiService::class));
        $plan = $driver->buildSyncPlan($this->olt(), ['system' => null, 'mac' => null, 'status' => [1 => null], 'diagnostics' => [1 => null]]);
        $this->assertFalse($plan['success']);
    }

    public function test_vsol_summary_comparison_is_explicit(): void
    {
        $driver = new VsolDriver($this->createMock(OltApiService::class));
        $this->assertTrue($driver->compareSyncSummary(['success' => true, 'total_onus' => 1, 'online_onus' => 1, 'offline_onus' => 0], ['success' => true, 'total_onus' => 1, 'online_onus' => 1, 'offline_onus' => 0])['matches']);
    }
}
