<?php

namespace Tests\Unit;

use App\Models\TenantOlt;
use App\Services\Network\Olt\FastCgiDriver;
use App\Services\Network\Olt\HsgqDriver;
use App\Services\Network\Olt\OltDriverManager;
use App\Services\Network\OltApiService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class OltDriverManagerTest extends TestCase
{
    public function test_known_device_identity_resolves_to_its_driver(): void
    {
        $manager = new OltDriverManager($this->createMock(OltApiService::class));

        $hsgq = $this->olt(['vendor' => 'HSGQ', 'model' => 'EPON-4P']);
        $cdata = $this->olt(['vendor' => 'C-DATA', 'model' => 'FD1104S']);

        $this->assertSame('hsgq', $manager->driverKey($hsgq));
        $this->assertInstanceOf(HsgqDriver::class, $manager->resolve($hsgq));
        $this->assertSame('dn_optic', $manager->driverKey($cdata));
        $this->assertInstanceOf(FastCgiDriver::class, $manager->resolve($cdata));
    }

    public function test_unknown_device_is_not_silently_assigned_a_generic_driver(): void
    {
        $manager = new OltDriverManager($this->createMock(OltApiService::class));
        $olt = $this->olt(['vendor' => 'Unknown OEM', 'model' => 'X-9000']);

        $this->assertNull($manager->driverKey($olt));
        $this->expectException(RuntimeException::class);
        $manager->resolve($olt);
    }

    public function test_explicit_driver_key_has_precedence_over_free_text_identity(): void
    {
        $manager = new OltDriverManager($this->createMock(OltApiService::class));
        $olt = $this->olt([
            'driver_key' => 'hsgq',
            'vendor' => 'VSOL',
            'model' => 'V1600D4',
        ]);

        $this->assertSame('hsgq', $manager->driverKey($olt));
        $this->assertInstanceOf(HsgqDriver::class, $manager->resolve($olt));
    }

    public function test_hsgq_identity_cannot_use_incompatible_fastcgi_key(): void
    {
        $manager = new OltDriverManager($this->createMock(OltApiService::class));
        $olt = $this->olt(['driver_key' => 'fastcgi', 'vendor' => 'HSGQ', 'model' => 'HSGQ-E04']);

        $this->assertSame('hsgq', $manager->driverKey($olt));
        $this->assertInstanceOf(HsgqDriver::class, $manager->resolve($olt));
    }

    public function test_known_production_ports_and_models_resolve_deterministically(): void
    {
        $manager = new OltDriverManager($this->createMock(OltApiService::class));

        $legacy = $this->olt(['vendor' => 'EPON OLT', 'model' => 'EPON OLT', 'web_port' => 8085]);
        $coreLink = $this->olt(['vendor' => 'Core Link', 'model' => 'HA7302V', 'web_port' => 8084]);
        $dn10g = $this->olt(['vendor' => 'EPON OLT', 'model' => 'DN08EP-EX-4S+', 'web_port' => 8081]);

        $this->assertSame('legacy_cgi', $manager->driverKey($legacy));
        $this->assertSame('corelink', $manager->driverKey($coreLink));
        $this->assertSame('dn_optic', $manager->driverKey($dn10g));
    }

    private function olt(array $attributes): TenantOlt
    {
        $olt = $this->getMockBuilder(TenantOlt::class)
            ->onlyMethods(['getAttribute'])
            ->getMock();
        $olt->method('getAttribute')->willReturnCallback(
            fn (string $key) => $attributes[$key] ?? null
        );

        return $olt;
    }
}
