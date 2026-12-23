<?php

namespace Tests\Unit;

use App\Models\TenantOlt;
use App\Services\Network\Olt\LegacyCgiDriver;
use App\Services\Network\OltApiService;
use PHPUnit\Framework\TestCase;

class LegacyCgiDriverTest extends TestCase
{
    public function test_legacy_html_inventory_is_normalized(): void
    {
        $driver = new LegacyCgiDriver($this->createMock(OltApiService::class));
        $rows = $driver->parseInventory('<tr><td>EPON0/1:7</td><td>x</td><td>Online</td><td>AA-BB-CC-DD-EE-FF</td><td>V601</td><td>V1</td><td>V2</td><td>100</td><td>200</td></tr>');
        $this->assertCount(1, $rows);
        $this->assertSame('0/1', $rows[0]['pon_port']);
        $this->assertSame('online', $rows[0]['status']);
        $this->assertSame('AA:BB:CC:DD:EE:FF', $rows[0]['mac_address']);
    }

    public function test_legacy_support_is_limited_to_legacy_identity(): void
    {
        $olt = $this->getMockBuilder(TenantOlt::class)->onlyMethods(['getAttribute'])->getMock();
        $olt->method('getAttribute')->willReturnMap([['web_port', 8085], ['vendor', 'EPON OLT'], ['model', 'EPON OLT']]);
        $this->assertTrue((new LegacyCgiDriver($this->createMock(OltApiService::class)))->supports($olt));
    }
}
