<?php

namespace Tests\Unit;

use App\Services\Network\Olt\EcomCgiHttpsDriver;
use Tests\TestCase;

class EcomCgiHttpsDriverTest extends TestCase
{
    private function driver(): EcomCgiHttpsDriver { return new EcomCgiHttpsDriver($this->createMock(\App\Services\Network\OltApiService::class)); }

    public function test_device_fixture_extracts_firmware_without_guessing_identity(): void
    {
        $result = $this->driver()->parseDeviceInfo('<div>OLT Exit Version: V1.2.4_250120</div><img src="FD1108S-online.gif">');
        $this->assertSame('V1.2.4_250120', $result['firmware_version']);
        $this->assertSame('FD1108S', $result['board_identifier']);
        $this->assertNull($result['vendor']);
        $this->assertNull($result['model']);
    }

    public function test_topology_fixture_extracts_onu_mac_and_pon(): void
    {
        $result = $this->driver()->parseTopology('<div>PON0/0/2 ONU1[00:D3:9E:DA:B9:FA] PON0/0/3 ONU4[4C:F9:A7:C4:C9:A9]</div>');
        $this->assertCount(2, $result);
        $this->assertSame('0/0/2', $result[0]['pon_port']);
        $this->assertSame(1, $result[0]['onu_id']);
        $this->assertSame('00:D3:9E:DA:B9:FA', $result[0]['mac_address']);
    }

    public function test_unverified_capabilities_remain_disabled(): void
    {
        $capabilities = $this->driver()->capabilities();
        $this->assertTrue($capabilities['onu_inventory']);
        $this->assertTrue($capabilities['learned_mac']);
        $this->assertTrue($capabilities['status']);
        $this->assertFalse($capabilities['optical_signal']);
        $this->assertFalse($capabilities['distance']);
    }

    public function test_base_info_fixture_extracts_read_only_system_fields(): void
    {
        $html = '<div>Device Type: E1208ES-4G-4S-4S+ Software Version: V1.6.0_251025 Hardware Version: V1.0 Device SN: AF2102-2401000006 Inband Mac Address: E0:67:B3:7B:42:BB CPU Utilization: 9% Total memory: 487MB Free memory: 286MB Temperature: 41.8(C) Running Time: 48 day</div>';
        $result = $this->driver()->parseBaseInfo($html);
        $this->assertSame('E1208ES-4G-4S-4S+', $result['device_type']);
        $this->assertSame('V1.6.0_251025', $result['software_version']);
        $this->assertSame('V1.0', $result['hardware_version']);
        $this->assertSame('AF2102-2401000006', $result['serial_number']);
        $this->assertSame('E0:67:B3:7B:42:BB', $result['inband_mac']);
        $this->assertSame('9%', $result['cpu_utilization']);
        $this->assertSame('41.8°C', $result['temperature']);
    }

    public function test_onu_info_and_optical_fixtures_extract_verified_fields(): void
    {
        $driver = $this->driver();
        $info = $driver->parseOnuInfoTable('<table><tr><td>PON0/0/2</td><td>1</td><td>00:D3:9E:DA:B9:FA</td><td id="row_onustatus">up</td><td>123 meter</td></tr></table>');
        $optical = $driver->parseOpticalTable('<table><tr><td>PON0/0/2</td><td>1</td><td>-21.4</td><td>2.1</td><td>8.2</td><td>3.3</td><td>41.5</td></tr></table>');
        $this->assertSame('0/0/2', $info[0]['pon_port']);
        $this->assertSame('online', $info[0]['status']);
        $this->assertSame(123, $info[0]['distance_m']);
        $this->assertSame(-21.4, $optical[0]['rx_power_dbm']);
        $this->assertSame(2.1, $optical[0]['tx_power_dbm']);
    }
}
