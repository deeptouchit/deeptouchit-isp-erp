<?php

namespace Tests\Unit;

use App\Models\TenantOlt;
use App\Services\Network\Olt\DnOpticDriver;
use App\Services\Network\OltApiService;
use PHPUnit\Framework\TestCase;

class DnOpticDriverTest extends TestCase
{
    public function test_dn08ep_is_not_classified_as_bdcom(): void
    {
        $olt = $this->getMockBuilder(TenantOlt::class)->onlyMethods(['getAttribute'])->getMock();
        $olt->method('getAttribute')->willReturnMap([['vendor', 'EPON OLT'], ['model', 'DN08EP-EX-4S+']]);
        $driver = new DnOpticDriver($this->createMock(OltApiService::class));
        $this->assertTrue($driver->supports($olt));
        $this->assertSame('dn_optic', $driver->vendorKey());
    }
}
