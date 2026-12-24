<?php

namespace Tests\Unit;

use App\Services\Network\Olt\GoAheadP3310DDriver;
use App\Services\Network\OltApiService;
use Tests\TestCase;

class GoAheadP3310DDriverTest extends TestCase
{
    public function test_mac_table_parser_normalizes_and_filters_entries(): void
    {
        $driver = new GoAheadP3310DDriver($this->createMock(OltApiService::class));
        $rows = $driver->parseMacTable(<<<'HTML'
<script>
vlan[0]="2001"; macaddr[0]="50d4.f7bc.924d"; type[0]="DYNAMIC"; port[0]="epon0/1:15";
vlan[1]="1"; macaddr[1]="ff:ff:ff:ff:ff:ff"; type[1]="DYNAMIC"; port[1]="g0/1";
vlan[2]="2001"; macaddr[2]="50d4.f7bc.924e"; type[2]="STATIC"; port[2]="epon0/1:16";
</script>
HTML);

        $this->assertSame([[
            'mac' => '50:D4:F7:BC:92:4D',
            'vlan_id' => '2001',
            'type' => 'dynamic',
            'pon_port' => 'epon0/1',
            'onu_id' => 15,
        ]], $rows);
    }
}
