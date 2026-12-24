<?php

namespace Tests\Unit;

use App\Models\TenantOlt;
use App\Services\Network\Olt\CDataEponDriver;
use App\Services\Network\OltApiService;
use Tests\TestCase;

class CDataEponDriverTest extends TestCase
{
    public function test_olt_9_uses_the_c_data_driver_scope(): void
    {
        $driver = new CDataEponDriver($this->createMock(OltApiService::class));
        $olt = new TenantOlt(['ip_address' => '103.166.47.244', 'web_port' => 874, 'model' => 'FD1304E-B1']);

        $this->assertSame('c_data_epon', $driver->vendorKey());
        $this->assertTrue($driver->supports($olt));
    }
}
