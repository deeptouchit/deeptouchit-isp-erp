<?php

namespace App\Services\Network\Olt;

use InvalidArgumentException;

/** Read-only parsers for the verified ECOM /cgi-bin/h.cgi JSON contracts. */
final class EcomOpticReadOnlyParser
{
    public static function response(array|string $payload): array
    {
        $response = is_string($payload) ? json_decode($payload, true) : $payload;
        if (!is_array($response)) throw new InvalidArgumentException('ECOM response must be valid JSON.');
        if (($response['code'] ?? null) !== 0) throw new InvalidArgumentException('ECOM response was not successful.');
        if (!array_key_exists('data', $response)) throw new InvalidArgumentException('ECOM response is missing data.');
        return $response;
    }

    public static function onuSummary(array|string $payload): array
    {
        $data = self::response($payload)['data'];
        if (!is_array($data)) throw new InvalidArgumentException('ECOM ONU summary data must be an object.');
        $total = self::nonNegativeInt($data['Total'] ?? null);
        $registered = self::nonNegativeInt($data['Register'] ?? null);
        $online = self::nonNegativeInt($data['Online'] ?? null);
        $active = self::nonNegativeInt($data['Active'] ?? null);
        if ($total === null || $registered === null || $online === null || $active === null) {
            throw new InvalidArgumentException('ECOM ONU summary is missing valid counts.');
        }
        if ($registered > $total || $online > $registered || $active > $registered) {
            throw new InvalidArgumentException('ECOM ONU summary contains inconsistent counts.');
        }
        return ['total_onu' => $total, 'registered_onu' => $registered, 'online_onu' => $online, 'active_onu' => $active, 'alarm_count' => self::nonNegativeInt($data['OnuAlarm'] ?? null) ?? 0, 'derived_offline_onu' => $registered - $online];
    }

    public static function pagedList(array|string $payload, string $listKey = 'list'): array
    {
        $data = self::response($payload)['data'];
        if (!is_array($data) || !is_array($data[$listKey] ?? null)) throw new InvalidArgumentException('ECOM paged response is missing its list.');
        $page = self::positiveInt($data['PageNumber'] ?? null);
        $size = self::positiveInt($data['PageSize'] ?? null);
        $total = self::nonNegativeInt($data['PageTotal'] ?? null);
        if ($page === null || $size === null || $total === null) throw new InvalidArgumentException('ECOM pagination metadata is invalid.');
        return ['page' => $page, 'page_size' => $size, 'total' => $total, 'records' => $data[$listKey]];
    }

    public static function onuList(array|string $payload): array
    {
        $page = self::pagedList($payload);
        $page['records'] = array_map(fn (array $row): array => [
            'pon_identifier' => self::string($row['PonId'] ?? null), 'onu_id' => self::positiveInt($row['OnuId'] ?? null),
            'name' => self::string($row['OnuName'] ?? null), 'description' => self::string($row['OnuDesc'] ?? null),
            'vendor' => self::string($row['OnuVendor'] ?? null), 'equipment_model' => self::string($row['EquipId'] ?? null),
            'mac_address' => self::mac($row['Mac'] ?? null), 'firmware_version' => self::string($row['SwVersion'] ?? null),
            'hardware_version' => self::string($row['HwVersion'] ?? null), 'raw_running_state' => $row['RunningState'] ?? null,
            'raw_last_down_cause' => $row['LastDownCause'] ?? null, 'last_down_at' => self::timestamp($row['LastDownTime'] ?? null),
            'last_up_at' => self::timestamp($row['LastUpTime'] ?? null), 'raw_online_duration' => $row['OnlineTime'] ?? null,
            'configuration_state' => $row['ConfigState'] ?? null, 'raw_type' => $row['Type'] ?? null,
            'raw' => $row,
        ], array_values(array_filter($page['records'], 'is_array')));
        return $page;
    }

    public static function opticalList(array|string $payload): array
    {
        $page = self::pagedList($payload);
        $page['records'] = array_map(fn (array $row): array => [
            'pon_identifier' => self::string($row['PonId'] ?? null), 'onu_id' => self::positiveInt($row['OnuId'] ?? null),
            'mac_address' => self::mac($row['Mac'] ?? null), 'distance' => self::number($row['Range'] ?? null),
            'onu_tx_power' => self::number($row['TxPower'] ?? null), 'onu_rx_power' => self::number($row['RxPower'] ?? null),
            'olt_rx_power' => self::number($row['OltRxPower'] ?? null), 'bias_current' => self::number($row['BiasCurrent'] ?? null),
            'voltage' => self::number($row['Voltage'] ?? null), 'temperature' => self::number($row['Temperature'] ?? null),
            'observed_at' => null, 'raw' => $row,
        ], array_values(array_filter($page['records'], 'is_array')));
        return $page;
    }

    public static function macTable(array|string $payload): array
    {
        $response = self::response($payload); $data = $response['data'];
        if (!is_array($data) || !is_array($data['MacArray'] ?? null)) throw new InvalidArgumentException('ECOM MAC response is missing MacArray.');
        $page = self::pagedList(['code' => 0, 'data' => array_merge($data, ['list' => $data['MacArray']])]);
        $page['records'] = array_map(fn (array $row): array => ['mac_type' => $row['MacType'] ?? null, 'mac_address' => self::mac($row['MacAddress'] ?? null), 'port_index' => self::string($row['PortIndex'] ?? null), 'onu_id' => self::positiveInt($row['OnuId'] ?? null), 'vlan_id' => self::nonNegativeInt($row['Vlan'] ?? null), 'onu_description' => self::string($row['OnuDescription'] ?? null), 'raw' => $row], array_values(array_filter($page['records'], 'is_array')));
        $page['counts'] = ['total' => self::nonNegativeInt($data['TotalNum'] ?? null), 'dynamic' => self::nonNegativeInt($data['Dynamic'] ?? null), 'static' => self::nonNegativeInt($data['Static'] ?? null), 'blackhole' => self::nonNegativeInt($data['BlackHole'] ?? null)];
        return $page;
    }

    private static function string(mixed $value): ?string { return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null; }
    private static function mac(mixed $value): ?string { $v = self::string($value); if (!$v) return null; $hex = preg_replace('/[^a-f0-9]/i', '', $v); return strlen($hex) === 12 ? strtoupper(implode(':', str_split($hex, 2))) : null; }
    private static function number(mixed $value): ?float { return is_numeric($value) ? (float) $value : null; }
    private static function positiveInt(mixed $value): ?int { return is_numeric($value) && (int) $value > 0 ? (int) $value : null; }
    private static function nonNegativeInt(mixed $value): ?int { return is_numeric($value) && (int) $value >= 0 ? (int) $value : null; }
    private static function timestamp(mixed $value): mixed { return $value === null || $value === '' || $value === 0 || $value === '0' ? null : $value; }
}
