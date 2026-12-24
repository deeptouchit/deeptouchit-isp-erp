<?php

namespace App\Services\Network\Olt;

use InvalidArgumentException;

/**
 * Parses the verified, read-only ECOM sys_dev_info response.
 *
 * This parser deliberately does not authenticate, resolve a driver, or expose
 * ONU/PON capabilities. It is safe to use for offline identity verification.
 */
final class EcomOpticIdentityParser
{
    /** @return array<string, int|string|null> */
    public static function parse(array|string $payload): array
    {
        $response = is_string($payload) ? json_decode($payload, true) : $payload;

        if (!is_array($response)) {
            throw new InvalidArgumentException('ECOM identity response must be valid JSON.');
        }

        if (($response['code'] ?? null) !== 0) {
            throw new InvalidArgumentException('ECOM identity response was not successful.');
        }

        $data = $response['data'] ?? null;
        if (!is_array($data)) {
            throw new InvalidArgumentException('ECOM identity response is missing data.');
        }

        return [
            'vendor' => self::nullableString($data['Vendor'] ?? null),
            'model' => self::nullableString($data['Model'] ?? $data['SysName'] ?? null),
            'device_type' => self::nullableString($data['DevType'] ?? null),
            'serial_number' => self::nullableString($data['SnNum'] ?? null),
            'mac_address' => self::nullableString($data['DevMacAddr'] ?? null),
            'management_mac' => self::nullableString($data['MgmtMacAddr'] ?? null),
            'hardware_version' => self::nullableString($data['Hardware'] ?? null),
            'firmware_version' => self::nullableString($data['Firmware'] ?? null),
            'web_version' => self::nullableString($data['WebVersion'] ?? null),
            'boot_version' => self::nullableString($data['BootVersion'] ?? null),
            'uptime' => self::nullableInteger($data['Uptime'] ?? null),
            'application_code' => (int) $response['code'],
        ];
    }

    private static function nullableString(mixed $value): ?string
    {
        return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
    }

    private static function nullableInteger(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
