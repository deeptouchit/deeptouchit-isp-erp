<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class MacVendorLookup
{
    /**
     * Common CPE / Wi-Fi router OUI prefixes (6 uppercase hex chars).
     *
     * @var array<string, string>
     */
    private const OUI_VENDORS = [
        // TP-Link
        'ECB931' => 'TP-Link',
        '14CC20' => 'TP-Link',
        '18A6F7' => 'TP-Link',
        '1C3BF3' => 'TP-Link',
        '30B5C2' => 'TP-Link',
        '50C7BF' => 'TP-Link',
        '54E6FC' => 'TP-Link',
        '60E327' => 'TP-Link',
        '647002' => 'TP-Link',
        '74DA38' => 'TP-Link',
        '8416F9' => 'TP-Link',
        '98DAC4' => 'TP-Link',
        'A42BB0' => 'TP-Link',
        'B04E26' => 'TP-Link',
        'C025E9' => 'TP-Link',
        'C4E984' => 'TP-Link',
        'D80D17' => 'TP-Link',
        'E8DE27' => 'TP-Link',
        'F4F26D' => 'TP-Link',
        'F81A67' => 'TP-Link',

        // Mercusys
        '0C8063' => 'Mercusys',
        '3C846A' => 'Mercusys',
        '9C216A' => 'Mercusys',
        'B09575' => 'Mercusys',

        // Tenda
        'C83A35' => 'Tenda',
        'CC2D21' => 'Tenda',
        'D83214' => 'Tenda',
        'E865D4' => 'Tenda',
        '0495E6' => 'Tenda',
        '500FF5' => 'Tenda',
        'B40F3B' => 'Tenda',

        // Netis
        '048D38' => 'Netis',
        'E4BEED' => 'Netis',

        // Cudy
        '581122' => 'Cudy',
        'C46E1F' => 'Cudy',

        // D-Link
        '001B11' => 'D-Link',
        '1C7EE5' => 'D-Link',
        '28107B' => 'D-Link',
        'B8A386' => 'D-Link',
        'C8BE19' => 'D-Link',
        'F07D68' => 'D-Link',

        // Totolink
        '784476' => 'Totolink',
        'F42853' => 'Totolink',

        // Ruijie / Reyee
        '00749C' => 'Ruijie / Reyee',
        '300D9E' => 'Ruijie / Reyee',
        '58696C' => 'Ruijie / Reyee',
        '800588' => 'Ruijie / Reyee',

        // Huawei
        '00E0FC' => 'Huawei',
        '286ED4' => 'Huawei',
        '4846FB' => 'Huawei',
        '70723C' => 'Huawei',
        'C8D15E' => 'Huawei',

        // ZTE
        '0019C6' => 'ZTE',
        '2C957F' => 'ZTE',
        '5422F8' => 'ZTE',
        'B4B362' => 'ZTE',

        // Xiaomi / Redmi
        '286C07' => 'Xiaomi',
        '34CE00' => 'Xiaomi',
        '50642B' => 'Xiaomi',
        '7811DC' => 'Xiaomi',
        'F0B429' => 'Xiaomi',

        // MikroTik
        '000C42' => 'MikroTik',
        '18FD74' => 'MikroTik',
        '2CC81B' => 'MikroTik',
        '488F5A' => 'MikroTik',
        '4C5E0C' => 'MikroTik',
        '64D154' => 'MikroTik',
        '744D28' => 'MikroTik',
        'B869F4' => 'MikroTik',
        'CC2DE0' => 'MikroTik',
        'D4CA6D' => 'MikroTik',
        'DC2C6E' => 'MikroTik',
        'E48D8C' => 'MikroTik',

        // Ubiquiti
        '002722' => 'Ubiquiti',
        '18E829' => 'Ubiquiti',
        '24A43C' => 'Ubiquiti',
        '44D9E7' => 'Ubiquiti',
        '7483C2' => 'Ubiquiti',
        '802AA8' => 'Ubiquiti',
        'F09FC2' => 'Ubiquiti',

        // ASUS
        '049226' => 'ASUS',
        '10C37B' => 'ASUS',
        '2C4D54' => 'ASUS',
        '38D547' => 'ASUS',
        'AC9E17' => 'ASUS',
    ];

    public static function resolve(?string $mac): ?string
    {
        if (empty($mac)) {
            return null;
        }

        $hex = strtoupper((string) preg_replace('/[^0-9A-Fa-f]/', '', $mac));
        if (strlen($hex) < 6) {
            return null;
        }

        if (isset(self::OUI_VENDORS[$oui = substr($hex, 0, 6)])) {
            return self::OUI_VENDORS[$oui];
        }

        return Cache::rememberForever("mac_vendor_{$oui}", function () use ($oui) {
            $company = self::lookupLocalOuiFile($oui);
            if ($company === null && !app()->runningUnitTests()) {
                $company = self::lookupRemoteApi($oui);
            }

            return $company !== null ? self::normalizeVendorName($company) : null;
        });
    }

    private static function lookupLocalOuiFile(string $oui): ?string
    {
        $path = '/usr/share/ieee-data/oui.txt';
        if (!is_readable($path)) {
            return null;
        }

        $needle = substr($oui, 0, 2) . '-' . substr($oui, 2, 2) . '-' . substr($oui, 4, 2);
        $handle = @fopen($path, 'r');
        if (!$handle) {
            return null;
        }

        try {
            while (($line = fgets($handle)) !== false) {
                if (str_starts_with($line, $needle) && str_contains($line, '(hex)')) {
                    $parts = explode('(hex)', $line, 2);
                    $vendor = trim($parts[1] ?? '');

                    return $vendor !== '' ? $vendor : null;
                }
            }
        } finally {
            fclose($handle);
        }

        return null;
    }

    private static function lookupRemoteApi(string $oui): ?string
    {
        try {
            $response = Http::timeout(2)->acceptJson()->get("https://api.maclookup.app/v2/macs/{$oui}");
            if ($response->successful()) {
                $company = trim((string) $response->json('company', ''));

                return $company !== '' ? $company : null;
            }
        } catch (\Throwable) {
            // Non-blocking fallback
        }

        return null;
    }

    private static function normalizeVendorName(string $company): string
    {
        $map = [
            'tp-link' => 'TP-Link',
            'mercusys' => 'Mercusys',
            'mercury communication' => 'Mercusys',
            'tenda' => 'Tenda',
            'netis' => 'Netis',
            'cudy' => 'Cudy',
            'd-link' => 'D-Link',
            'totolink' => 'Totolink',
            'zioncom' => 'Totolink',
            'ruijie' => 'Ruijie / Reyee',
            'huawei' => 'Huawei',
            'zte' => 'ZTE',
            'xiaomi' => 'Xiaomi',
            'mikrotik' => 'MikroTik',
            'ubiquiti' => 'Ubiquiti',
            'asus' => 'ASUS',
            'linksys' => 'Linksys',
            'netgear' => 'NETGEAR',
            'bdcom' => 'BDCOM',
        ];

        $lower = strtolower($company);
        foreach ($map as $needle => $label) {
            if (str_contains($lower, $needle)) {
                return $label;
            }
        }

        return $company;
    }
}
