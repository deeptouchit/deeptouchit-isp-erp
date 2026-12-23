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
        $this->assertFalse($capabilities['status']);
        $this->assertFalse($capabilities['optical_signal']);
        $this->assertFalse($capabilities['distance']);
    }
}
