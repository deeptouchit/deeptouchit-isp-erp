<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use App\Services\Network\MikrotikApiService;

class IpPoolOrderingTest extends TestCase
{
    #[DataProvider('poolNames')]
    public function test_operational_ordering_key(string $name, int $bucket, int $speed): void
    {
        $this->assertSame([$bucket, $speed], $this->orderingKey($name));
    }

    public function test_speed_pools_sort_before_system_pools(): void
    {
        $names = ['expired_pool', '50Mbps', 'INCOM_IT', '10Mbps', '18Mbps', '15Mbps'];
        usort($names, fn (string $a, string $b) => $this->orderingKey($a) <=> $this->orderingKey($b) ?: $a <=> $b);

        $this->assertSame(['10Mbps', '15Mbps', '18Mbps', '50Mbps', 'INCOM_IT', 'expired_pool'], $names);
    }

    public function test_router_pool_state_readback_matches_expected_configuration(): void
    {
        $service = $this->getMockBuilder(MikrotikApiService::class)->onlyMethods(['writeCommand', 'readAll'])->getMock();
        $service->expects($this->once())->method('writeCommand')->with('/ip/pool/print', ['?name=15Mbps']);
        $service->method('readAll')->willReturn([
            ['!re' => ['name' => '15Mbps', 'ranges' => '10.15.0.0/22', 'comment' => 'PPPoE', 'next-pool' => 'none']],
            ['!done' => []],
        ]);
        $method = new \ReflectionMethod($service, 'verifyIpPoolState');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($service, '15Mbps', '10.15.0.0/22', 'PPPoE', null));
    }

    public function test_router_pool_state_readback_unknown_is_not_success(): void
    {
        $service = $this->getMockBuilder(MikrotikApiService::class)->onlyMethods(['writeCommand', 'readAll'])->getMock();
        $service->method('writeCommand')->willThrowException(new \RuntimeException('timeout'));
        $method = new \ReflectionMethod($service, 'verifyIpPoolState');
        $method->setAccessible(true);

        $this->assertNull($method->invoke($service, '15Mbps', '10.15.0.0/22', null, null));
    }

    public static function poolNames(): array
    {
        return [
            '10Mbps' => ['10Mbps', 1, 10],
            '18Mbps' => ['18Mbps', 1, 18],
            'system' => ['INCOM_IT', 2, 999999],
            'expired' => ['expired_pool', 3, 999999],
            'other' => ['static-public', 2, 999999],
        ];
    }

    private function orderingKey(string $name): array
    {
        $lower = strtolower($name);
        if ($lower === 'expired_pool') return [3, 999999];
        if ($lower === 'incom_it') return [2, 999999];
        if (preg_match('/^(\d+)\s*Mbps$/i', $name, $match)) return [1, (int) $match[1]];
        return [2, 999999];
    }
}
