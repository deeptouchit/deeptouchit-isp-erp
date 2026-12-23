<?php

namespace Tests\Unit;

use App\Models\TenantOlt;
use App\Services\Network\Olt\BdcomDriver;
use App\Services\Network\OltApiService;
use PHPUnit\Framework\TestCase;

class BdcomDriverTest extends TestCase
{
    public function test_dn10g_is_resolved_as_bdcom_without_using_corelink_identity(): void
    {
        $olt = $this->getMockBuilder(TenantOlt::class)->onlyMethods(['getAttribute'])->getMock();
        $olt->method('getAttribute')->willReturnMap([['vendor', 'EPON OLT'], ['model', 'DN08EP-EX-4S+']]);
        $driver = new BdcomDriver($this->createMock(OltApiService::class));
        $this->assertTrue($driver->supports($olt));
        $this->assertSame('bdcom', $driver->vendorKey());
    }
}
