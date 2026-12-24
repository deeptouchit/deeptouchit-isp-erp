<?php

namespace Tests\Unit;

use App\Services\Network\Olt\EcomOpticReadOnlyParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EcomOpticReadOnlyParserTest extends TestCase
{
    private function fixture(string $name): string { return file_get_contents(dirname(__DIR__).'/Fixtures/EcomOptic/'.$name); }

    public function test_parses_summary_and_derives_offline_without_using_alarm_count(): void
    {
        $summary = EcomOpticReadOnlyParser::onuSummary($this->fixture('sys_onu_brief.json'));
        $this->assertSame(59, $summary['total_onu']);
        $this->assertSame(2, $summary['derived_offline_onu']);
        $this->assertSame(2, $summary['alarm_count']);
    }

    public function test_parses_onu_list_and_zero_timestamp_as_null(): void
    {
        $page = EcomOpticReadOnlyParser::onuList($this->fixture('onu_list_page_1.json'));
        $this->assertSame(59, $page['total']);
        $this->assertSame('0/1/1', $page['records'][0]['pon_identifier']);
        $this->assertNull($page['records'][0]['last_down_at']);
    }

    public function test_parses_optical_values_without_changing_zero_or_negative_values(): void
    {
        $page = EcomOpticReadOnlyParser::opticalList($this->fixture('ont_optical_list_page_1.json'));
        $this->assertSame(-29.59, $page['records'][1]['onu_rx_power']);
        $this->assertSame(0.0, $page['records'][0]['olt_rx_power']);
        $this->assertSame(14.2, $page['records'][1]['bias_current']);
    }

    public function test_parses_mac_table_counts_and_normalizes_mac(): void
    {
        $page = EcomOpticReadOnlyParser::macTable($this->fixture('epon_mac_address_page_1.json'));
        $this->assertSame(214, $page['total']);
        $this->assertSame('02:00:00:10:00:01', $page['records'][0]['mac_address']);
        $this->assertSame(600, $page['records'][0]['vlan_id']);
    }

    public function test_rejects_failed_response_and_invalid_pagination(): void
    {
        $this->expectException(InvalidArgumentException::class);
        EcomOpticReadOnlyParser::onuList(['code' => 0, 'data' => ['PageNumber' => 0, 'PageSize' => 20, 'PageTotal' => 1, 'list' => []]]);
    }
}
