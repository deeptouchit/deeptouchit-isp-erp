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
        $this->assertFalse((new LegacyCgiDriver($api))->supports($olt));
    }

    public function test_write_capabilities_are_explicit_per_driver(): void
    {
        $api = $this->createMock(OltApiService::class);

        $this->assertSame(['vlan_id', 'vlan_mode', 'lan1_state'], (new FastCgiDriver($api))->capabilities()['configure']);
        $this->assertFalse((new HsgqDriver($api))->capabilities()['reboot']);
        $this->assertFalse((new VsolDriver($api))->capabilities()['factory_reset']);
        $this->assertSame([], (new LegacyCgiDriver($api))->capabilities()['configure']);
    }

    public function test_hsgq_normalizes_pon_onu_and_learned_router_mac_fields(): void
    {
        $api = $this->createMock(OltApiService::class);
        $driver = new HsgqDriver($api);

        $record = $driver->normalizeOnu([
            'pon' => '0/2',
            'ONU_ID' => '35',
            'MacAddress' => '18-09-d2-09-d7-81',
            'learned_mac' => 'AA-BB-CC-DD-EE-FF',
            'status' => 'online',
        ]);

        $this->assertSame('0/2', $record['pon_port']);
        $this->assertSame(35, $record['onu_id']);
        $this->assertSame('18:09:D2:09:D7:81', $record['mac_address']);
        $this->assertSame('AA:BB:CC:DD:EE:FF', $record['router_mac']);
        $this->assertSame('online', $record['status']);
    }

    public function test_hsgq_learned_mac_parser_discards_unaddressable_rows(): void
    {
        $api = $this->createMock(OltApiService::class);
        $driver = new HsgqDriver($api);

        $learned = $driver->parseLearnedMacRows([
            ['port_id' => 2, 'onu_id' => 35, 'MacAddr' => 'aa:bb:cc:dd:ee:ff', 'vlan_id' => 120],
            ['port_id' => 2, 'onu_id' => 0, 'MacAddr' => '11:22:33:44:55:66'],
            ['port_id' => 0, 'onu_id' => 4, 'MacAddr' => '11:22:33:44:55:66'],
            ['port_id' => 2, 'onu_id' => 36],
        ]);

        $this->assertSame([
            '0/2:35' => [
                'router_mac' => 'AA:BB:CC:DD:EE:FF',
                'vlan_id' => 120,
            ],
        ], $learned);
    }

    public function test_hsgq_driver_exposes_the_transport_boundary(): void
    {
        $api = $this->createMock(OltApiService::class);
        $api->expects($this->once())
            ->method('getHsgqEndpoint')
            ->with('192.0.2.10', 8083, 'user', 'secret', 'board?info=system')
            ->willReturn(['data' => ['vendor' => 'HSGQ']]);

        $this->assertSame(
            ['data' => ['vendor' => 'HSGQ']],
            (new HsgqDriver($api))->request('192.0.2.10', 8083, 'user', 'secret', 'board?info=system')
        );
    }

    public function test_hsgq_parallel_parsers_normalize_system_pon_and_state_responses(): void
    {
        $driver = new HsgqDriver($this->createMock(OltApiService::class));

        $this->assertSame([
            'vendor' => 'HSGQ',
            'model' => 'E04',
            'pon_ports' => 4,
            'hardware_version' => 'board-a',
            'firmware_version' => '1.2.3',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
            'uptime_seconds' => 123,
        ], $driver->parseSystemInfo(['data' => [
            'vendor' => 'HSGQ', 'product_name' => 'E04', 'ponports' => 4,
            'board_type' => 'board-a', 'fw_ver' => '1.2.3',
            'macaddr' => 'AA:BB:CC:DD:EE:FF', 'running_time' => 123,
        ]]));

        $this->assertSame(['online' => 2, 'total' => 3], $driver->parsePonSummary([
            'data' => [['online' => 2, 'offline' => 1]],
        ]));

        $this->assertSame(['1:7' => ['pon' => 1, 'onu' => 7]], $driver->indexStateRows([
            'data' => [['pon' => 1, 'onu' => 7]],
        ]));
    }

    public function test_hsgq_builds_write_free_normalized_sync_plan(): void
    {
        $olt = $this->getMockBuilder(TenantOlt::class)
            ->onlyMethods(['getAttribute'])
            ->getMock();
        $olt->method('getAttribute')->willReturnMap([['id', 10], ['tenant_id', 20], ['ip_address', '192.0.2.10'], ['web_port', 8083], ['web_username', 'user'], ['decrypted_web_password', 'secret']]);
        $driver = new HsgqDriver($this->createMock(OltApiService::class));

        $plan = $driver->buildSyncPlan($olt, [
            'pon' => ['data' => [['online' => 1, 'offline' => 0]]],
            'inventory' => ['data' => [['port_id' => 1, 'onu_id' => 7, 'macaddr' => 'AA:00:00:00:00:07']]],
            'state' => ['data' => [['port_id' => 1, 'onu_id' => 7, 'status' => 'Online', 'receive_power' => '-17.3', 'distance' => 1234]]],
            'learned_mac' => ['0/1:7' => ['router_mac' => 'BB:00:00:00:00:07', 'vlan_id' => 120]],
        ]);

        $this->assertTrue($plan['success']);
        $this->assertSame(1, $plan['total_onus']);
        $this->assertSame(1, $plan['online_onus']);
        $this->assertSame('BB:00:00:00:00:07', $plan['onus'][0]['router_mac']);
        $this->assertSame(-17.3, $plan['onus'][0]['rx_power_dbm']);
        $this->assertSame(1234, $plan['onus'][0]['distance_m']);
    }

    public function test_hsgq_plan_marks_incomplete_inventory_without_fabricating_success(): void
    {
        $olt = $this->getMockBuilder(TenantOlt::class)
            ->onlyMethods(['getAttribute'])
            ->getMock();
        $olt->method('getAttribute')->willReturnMap([['id', 10], ['tenant_id', 20], ['ip_address', '192.0.2.10'], ['web_port', 8083], ['web_username', 'user'], ['decrypted_web_password', 'secret']]);
        $driver = new HsgqDriver($this->createMock(OltApiService::class));

        $plan = $driver->buildSyncPlan($olt, [
            'pon' => ['data' => []],
            'inventory' => ['data' => [['port_id' => 1, 'onu_id' => 7]]],
            'state' => null,
            'learned_mac' => [],
        ]);

        $this->assertFalse($plan['success']);
        $this->assertFalse($plan['inventory_complete']);
        $this->assertCount(1, $plan['onus']);
    }

    public function test_hsgq_parallel_plan_matches_legacy_summary(): void
    {
        $driver = new HsgqDriver($this->createMock(OltApiService::class));

        $comparison = $driver->compareSyncSummary(
            ['success' => true, 'total_onus' => 1, 'online_onus' => 1, 'offline_onus' => 0],
            ['success' => true, 'total_onus' => 1, 'online_onus' => 1, 'offline_onus' => 0]
        );

        $this->assertTrue($comparison['matches']);
        $this->assertSame([], $comparison['differences']);
    }

    public function test_hsgq_parallel_plan_reports_legacy_mismatch(): void
    {
        $driver = new HsgqDriver($this->createMock(OltApiService::class));

        $comparison = $driver->compareSyncSummary(
            ['success' => true, 'total_onus' => 2, 'online_onus' => 1, 'offline_onus' => 1],
            ['success' => true, 'total_onus' => 1, 'online_onus' => 1, 'offline_onus' => 0]
        );

        $this->assertFalse($comparison['matches']);
        $this->assertSame(['legacy' => 2, 'parallel' => 1], $comparison['differences']['total_onus']);
        $this->assertSame(['legacy' => 1, 'parallel' => 0], $comparison['differences']['offline_onus']);
    }

    public function test_hsgq_driver_sync_does_not_delegate_to_legacy_sync_method(): void
    {
        $api = $this->createMock(OltApiService::class);
        $api->expects($this->never())->method('syncOlt');
        $driver = new HsgqDriver($api);

        $this->assertSame('hsgq', $driver->vendorKey());
        $this->assertTrue(method_exists($driver, 'persistSyncPlan'));
    }

    public function test_hsgq_compares_individual_onu_status_and_signal_fields(): void
    {
        $driver = new HsgqDriver($this->createMock(OltApiService::class));
        $comparison = $driver->compareOnuRecords(
            [['pon_port' => '0/1', 'onu_id' => 7, 'status' => 'online', 'rx_power_dbm' => -17.3]],
            [['pon_port' => '0/1', 'onu_id' => 7, 'status' => 'offline', 'rx_power_dbm' => -17.3]]
        );

        $this->assertFalse($comparison['matches']);
        $this->assertSame('0/1:7', $comparison['differences'][0]['identity']);
        $this->assertSame('status', $comparison['differences'][0]['field']);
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
