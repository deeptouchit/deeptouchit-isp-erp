<?php

namespace App\Services\Network\Olt;

/**
 * Vendor-neutral ONU record. Driver parsers may accept vendor-specific keys,
 * but the sync layer receives this stable shape.
 */
final class NormalizedOnuRecord
{
    public static function from(array $raw, string $source, array $defaults = []): array
    {
        $record = [
            'source' => $source,
            'pon_port' => self::value($raw, ['pon_port', 'PonPort', 'PortIndex', 'port_id', 'PON', 'pon', 'port'], $defaults['pon_port'] ?? null),
            'onu_id' => (int) self::value($raw, ['onu_id', 'OnuId', 'OntId', 'ONUId', 'ONU_ID', 'ONU', 'OnuIndex', 'onu_index'], $defaults['onu_id'] ?? 0),
            'name' => self::value($raw, ['name', 'OnuName', 'onu_name', 'ONUName'], $defaults['name'] ?? null),
            'mac_address' => self::mac(self::value($raw, ['mac_address', 'MacAddress', 'Mac', 'MacAddr', 'macaddr', 'macaddr_sn'])),
            'router_mac' => self::mac(self::value($raw, ['router_mac', 'RouterMac', 'RouterMAC', 'learned_mac'])),
            'status' => self::status(self::value($raw, ['status', 'Status', 'state', 'RunningState', 'online_status', 'running_state']), $defaults['status'] ?? 'unknown'),
            'rx_power_dbm' => self::number(self::value($raw, ['rx_power_dbm', 'RxPower', 'receive_power', 'rx_power'])),
            'tx_power_dbm' => self::number(self::value($raw, ['tx_power_dbm', 'TxPower', 'transmit_power', 'tx_power'])),
            'distance_m' => self::integer(self::value($raw, ['distance_m', 'Distance', 'distance', 'Range'])),
            'vlan_id' => self::integer(self::value($raw, ['vlan_id', 'Vlan', 'vlan'])),
            'vendor' => self::value($raw, ['vendor', 'Vendor', 'OnuVendor'], $defaults['vendor'] ?? null),
            'model' => self::value($raw, ['model', 'Model', 'EquipId', 'extmodel'], $defaults['model'] ?? null),
            'hardware_version' => self::value($raw, ['hardware_version', 'HwVersion', 'HardVer']),
            'software_version' => self::value($raw, ['software_version', 'SwVersion', 'SoftVer']),
        ];

        $record['running_state'] = $record['status'] === 'online' ? 1 : 0;
        return $record;
    }

    /**
     * Dynamically derive provenance confidence from observed ONU fields.
     */
    public static function confidence(array $payload): string
    {
        $hasMac = !empty(trim((string) ($payload['mac_address'] ?? '')));
        $status = strtolower(trim((string) ($payload['status'] ?? '')));
        $hasStatus = in_array($status, ['online', 'offline'], true);
        $hasOptical = ($payload['rx_power_dbm'] ?? null) !== null
            || ($payload['tx_power_dbm'] ?? null) !== null
            || ($payload['distance_m'] ?? null) !== null;

        if ($hasMac && $hasStatus && $hasOptical) {
            return 'verified';
        }

        if ($hasMac || $hasStatus || $hasOptical) {
            return 'partial';
        }

        return 'inferred';
    }

    /**
     * Build dynamic data_source and data_confidence attributes for persistence.
     *
     * @return array{data_source: string, data_confidence: string}
     */
    public static function provenance(string $source, array $payload): array
    {
        return [
            'data_source' => trim($source) !== '' ? trim($source) : 'unknown',
            'data_confidence' => self::confidence($payload),
        ];
    }

    /**
     * Enforce shared persistence invariants across all OLT drivers:
     * - Normalize MAC addresses and never persist an ONU's own MAC as router_mac.
     * - Record last_seen_at / last_online_at when status is online.
     * - Record optical_observed_at when real optical/distance telemetry exists.
     * - Attach dynamic data_source, data_confidence, and control_flag.
     *
     * @return array<string, mixed>
     */
    public static function persistenceAttributes(string $source, array $payload, mixed $observedAt = null): array
    {
        $now = $observedAt ?: now();
        $onuMac = self::mac($payload['mac_address'] ?? null);
        $routerMac = self::mac($payload['router_mac'] ?? null);
        $isOnline = strtolower(trim((string) ($payload['status'] ?? ''))) === 'online';
        $hasOptical = ($payload['rx_power_dbm'] ?? null) !== null
            || ($payload['tx_power_dbm'] ?? null) !== null
            || ($payload['distance_m'] ?? null) !== null;

        if ($onuMac !== null && $routerMac !== null && $onuMac === $routerMac) {
            $routerMac = null;
        }

        $attributes = array_merge($payload, self::provenance($source, $payload), [
            'mac_address' => $onuMac,
            'router_mac' => $routerMac,
            'router_mac_source' => $routerMac !== null
                ? ($payload['router_mac_source'] ?? 'olt_fdb')
                : 'not_observed',
            'control_flag' => 1,
            'last_seen_at' => $isOnline ? $now : null,
            'last_online_at' => $isOnline ? $now : null,
            'optical_observed_at' => $hasOptical ? ($payload['optical_observed_at'] ?? $now) : null,
        ]);

        return $attributes;
    }

    private static function value(array $raw, array $keys, mixed $default = null): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $raw) && $raw[$key] !== null && $raw[$key] !== '') {
                return $raw[$key];
            }
        }
        return $default;
    }

    private static function mac(mixed $value): ?string
    {
        $value = trim((string) $value);
        $hex = preg_replace('/[^a-fA-F0-9]/', '', $value);
        return strlen($hex) === 12 ? strtoupper(implode(':', str_split($hex, 2))) : ($value !== '' ? strtoupper($value) : null);
    }

    private static function number(mixed $value): ?float
    {
        if (is_numeric($value)) return (float) $value;
        return preg_match('/-?\d+(?:\.\d+)?/', (string) $value, $match) ? (float) $match[0] : null;
    }

    private static function integer(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : (preg_match('/\d+/', (string) $value, $match) ? (int) $match[0] : null);
    }

    private static function status(mixed $value, string $default): string
    {
        if (is_bool($value) || is_numeric($value)) return (int) $value === 1 ? 'online' : 'offline';
        $value = strtolower(str_replace(['_', '-'], ' ', trim((string) $value)));
        if (str_contains($value, 'online') || in_array($value, ['up', 'active', 'working', 'authorized', 'running'], true)) return 'online';
        if (str_contains($value, 'offline') || str_contains($value, 'los') || in_array($value, ['down', 'inactive', 'unauthorized'], true)) return 'offline';
        return $default;
    }
}
