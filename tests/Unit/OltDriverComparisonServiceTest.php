<?php

namespace Tests\Unit;

use App\Services\Network\Olt\OltDriverComparisonService;
use PHPUnit\Framework\TestCase;

class OltDriverComparisonServiceTest extends TestCase
{
    public function test_comparison_reports_telemetry_mismatch_and_stale_rows(): void
    {
        $result = (new OltDriverComparisonService())->compare(
            ['success' => true, 'total_onus' => 2, 'online_onus' => 1, 'offline_onus' => 1, 'onus' => [['pon_port' => '0/1', 'onu_id' => 1, 'status' => 'online', 'rx_power_dbm' => -20], ['pon_port' => '0/1', 'onu_id' => 2, 'status' => 'offline']]],
            ['success' => true, 'total_onus' => 1, 'online_onus' => 1, 'offline_onus' => 0, 'onus' => [['pon_port' => '0/1', 'onu_id' => 1, 'status' => 'online', 'rx_power_dbm' => -21]]]
        );
        $this->assertFalse($result['matches']);
        $this->assertSame(['0/1:2'], $result['stale_in_legacy']);
        $this->assertSame('rx_power_dbm', $result['onu_differences'][0]['field']);
    }
}
