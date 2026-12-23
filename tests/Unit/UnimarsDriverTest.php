<?php

namespace Tests\Unit;

use App\Models\TenantOlt;
use App\Services\Network\Olt\UnimarsDriver;
use App\Services\Network\OltApiService;
use PHPUnit\Framework\TestCase;

class UnimarsDriverTest extends TestCase
{
    public function test_unimars_identity_is_separate_from_corelink(): void
    {
        $olt = $this->getMockBuilder(TenantOlt::class)->onlyMethods(['getAttribute'])->getMock();
        $olt->method('getAttribute')->willReturnMap([['vendor', 'UniMars'], ['model', 'HA7302V']]);
        $driver = new UnimarsDriver($this->createMock(OltApiService::class));
        $this->assertTrue($driver->supports($olt));
        $this->assertSame('unimars', $driver->vendorKey());
    }
}
