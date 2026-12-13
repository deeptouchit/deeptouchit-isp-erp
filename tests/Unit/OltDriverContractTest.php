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

    public function test_all_drivers_normalize_common_vendor_fields(): void
    {
        $api = $this->createMock(OltApiService::class);
        $raw = [
            'PortIndex' => 'EPON0/2/4',
            'OnuId' => '35',
            'OnuName' => 'customer-35',
            'MacAddress' => '18:09:D2:09:D7:81',
            'RunningState' => 1,
            'RxPower' => '-23.4 dBm',
            'Distance' => '540m',
        ];

        foreach ([
            new FastCgiDriver($api),
            new HsgqDriver($api),
            new LegacyCgiDriver($api),
            new VsolDriver($api),
        ] as $driver) {
            $record = $driver->normalizeOnu($raw);
            $this->assertSame('EPON0/2/4', $record['pon_port']);
            $this->assertSame(35, $record['onu_id']);
            $this->assertSame('18:09:D2:09:D7:81', $record['mac_address']);
            $this->assertSame('online', $record['status']);
        }
    }
}
