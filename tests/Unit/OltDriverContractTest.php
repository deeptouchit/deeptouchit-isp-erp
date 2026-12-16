<?php

namespace Tests\Unit;

use App\Models\TenantOlt;
use App\Services\Network\Olt\FastCgiDriver;
use App\Services\Network\Olt\HsgqDriver;
use App\Services\Network\Olt\LegacyCgiDriver;
use App\Services\Network\Olt\OltDriverContract;
use App\Services\Network\Olt\VsolDriver;
use App\Services\Network\OltApiService;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class OltDriverContractTest extends TestCase
{
    public function test_vendor_drivers_implement_the_shared_contract(): void
    {
        $api = $this->createMock(OltApiService::class);

        foreach ([
            new FastCgiDriver($api),
            new HsgqDriver($api),
            new LegacyCgiDriver($api),
            new VsolDriver($api),
        ] as $driver) {
            $this->assertInstanceOf(OltDriverContract::class, $driver);
            $this->assertNotSame('', $driver->vendorKey());
        }
    }

    public function test_driver_support_detection_is_vendor_specific(): void
    {
        $olt = $this->getMockBuilder(TenantOlt::class)
            ->onlyMethods(['getAttribute'])
            ->getMock();
        $olt->method('getAttribute')->willReturnMap([
            ['vendor', 'HSGQ-1G'],
            ['model', 'EPON'],
        ]);
        $api = $this->createMock(OltApiService::class);

        $this->assertTrue((new HsgqDriver($api))->supports($olt));
        $this->assertFalse((new VsolDriver($api))->supports($olt));
        $this->assertFalse((new FastCgiDriver($api))->supports($olt));
        $this->assertTrue((new LegacyCgiDriver($api))->supports($olt));
    }

    public function test_write_capabilities_are_explicit_per_driver(): void
    {
        $api = $this->createMock(OltApiService::class);

        $this->assertSame(['vlan_id', 'vlan_mode', 'lan1_state'], (new FastCgiDriver($api))->capabilities()['configure']);
        $this->assertFalse((new HsgqDriver($api))->capabilities()['reboot']);
        $this->assertFalse((new VsolDriver($api))->capabilities()['factory_reset']);
        $this->assertSame([], (new LegacyCgiDriver($api))->capabilities()['configure']);
    }

    #[DataProvider('vendorOnuFixtures')]
    public function test_all_drivers_normalize_vendor_specific_fields(string $driverClass, string $source, array $raw): void
    {
        $api = $this->createMock(OltApiService::class);
        $driver = new $driverClass($api);
        $record = $driver->normalizeOnu($raw);

        $this->assertSame($source, $record['source']);
        $this->assertSame(35, $record['onu_id']);
        $this->assertSame('18:09:D2:09:D7:81', $record['mac_address']);
        $this->assertSame('online', $record['status']);
    }

    public static function vendorOnuFixtures(): array
    {
        return [
            'fastcgi' => [FastCgiDriver::class, 'fastcgi', ['PortIndex' => 'EPON0/2/4', 'OnuId' => 35, 'MacAddress' => '18:09:D2:09:D7:81', 'RunningState' => 1]],
            'hsgq' => [HsgqDriver::class, 'hsgq', ['port_id' => 2, 'onu_id' => 35, 'macaddr' => '18:09:D2:09:D7:81', 'status' => 'online']],
            'vsol' => [VsolDriver::class, 'vsol', ['pon_port' => '0/2', 'onu_id' => 35, 'mac_address' => '18:09:D2:09:D7:81', 'state' => 'authorized']],
            'legacy' => [LegacyCgiDriver::class, 'legacy_cgi', ['PON' => '0/2', 'OntId' => 35, 'MacAddr' => '18:09:D2:09:D7:81', 'Status' => 'online']],
        ];
    }
}
