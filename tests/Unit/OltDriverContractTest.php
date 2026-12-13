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
}
