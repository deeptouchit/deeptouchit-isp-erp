<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\OltDriver;
use App\Services\Network\OltApiService;
use RuntimeException;

/**
 * Resolves an OLT driver from explicit device identity.
 *
 * Network operations must not silently select a protocol by trying arbitrary
 * endpoints. The resolver is intentionally strict: unknown devices remain
 * unverified until an explicit driver is selected or registered.
 */
class OltDriverManager
{
    public function __construct(private OltApiService $api) {}

    public function resolve(TenantOlt $olt): OltDriverContract
    {
        return $this->resolveKey($this->driverKey($olt));
    }

    public function resolveKey(?string $key): OltDriverContract
    {
        return match ($key) {
            'dn_optic' => new DnOpticDriver($this->api),
            'unimars' => new UnimarsDriver($this->api),
            'bdcom' => new BdcomDriver($this->api),
            'corelink' => new CoreLinkDriver($this->api),
            'fastcgi' => new FastCgiDriver($this->api),
            'hsgq' => new HsgqDriver($this->api),
            'vsol_https' => new VsolDriver($this->api),
            'legacy_cgi' => new LegacyCgiDriver($this->api),
            'ecom_cgi_https' => new EcomCgiHttpsDriver($this->api),
            'ecom_optic' => new EcomOpticDriver($this->api),
            'goahead_p3310d' => new GoAheadP3310DDriver($this->api),
            'c_data_epon' => new CDataEponDriver($this->api),
            default => throw new RuntimeException('No verified OLT driver is registered for this device.'),
        };
    }

    public function driverKey(TenantOlt $olt): ?string
    {
        if ($olt->olt_driver_id) {
            $catalogDriver = OltDriver::whereKey($olt->olt_driver_id)->where('is_active', true)->first();
            if ($catalogDriver?->driver_key) {
                return strtolower((string) $catalogDriver->driver_key);
            }
            return null;
        }
        $explicit = strtolower(trim((string) $olt->driver_key));
        if (in_array($explicit, ['fastcgi', 'bdcom', 'dn_optic', 'corelink', 'unimars', 'hsgq', 'vsol_https', 'legacy_cgi', 'ecom_cgi_https', 'ecom_optic', 'goahead_p3310d', 'c_data_epon'], true)) {
            if ($explicit === 'fastcgi' && str_contains(strtolower((string) $olt->model), 'dn08ep')) return 'dn_optic';
            if ($explicit === 'fastcgi' && str_contains(strtolower((string) $olt->vendor), 'core')) return 'corelink';
            if ($explicit === 'fastcgi' && str_contains(strtolower((string) $olt->vendor), 'hsgq')) {
                return 'hsgq';
            }
            return $explicit;
        }


        $port = (int) ($olt->web_port ?: 80);
        if (function_exists('app') && app()->bound('cache')) {
            $cached = strtolower(trim((string) app('cache')->get('olt_driver_'.(string) $olt->ip_address.'_'.$port)));
            if (in_array($cached, ['fastcgi', 'bdcom', 'dn_optic', 'corelink', 'unimars', 'hsgq', 'vsol_https', 'legacy_cgi', 'ecom_cgi_https', 'ecom_optic', 'goahead_p3310d', 'c_data_epon'], true)) return $cached;
        }
        if ($port === 8085) {
            return 'legacy_cgi';
        }
        $identity = strtolower(trim(implode(' ', array_filter([
            $olt->vendor,
            $olt->model,
        ]))));

        if ($identity === '') {
            return $port === 8081 ? 'fastcgi' : null;
        }

        return match (true) {
            str_contains($identity, 'hsgq') => 'hsgq',
            str_contains($identity, 'vsol') => 'vsol_https',
            str_contains($identity, 'legacy') || str_contains($identity, 'cgi') => 'legacy_cgi',
            str_contains($identity, 'corelink') || str_contains($identity, 'core link') || str_contains($identity, 'ha7302') => 'corelink',
            str_contains($identity, 'unimars') || str_contains($identity, 'uni mars') => 'unimars',
            str_contains($identity, 'p3310d') => 'goahead_p3310d',
            str_contains($identity, 'bdcom') => 'bdcom',
            str_contains($identity, 'e1208es') => 'ecom_cgi_https',
            str_contains($identity, 'e08ep') || str_contains($identity, 'ecom') => 'ecom_optic',
            str_contains($identity, 'c-data') || str_contains($identity, 'cdata') || str_contains($identity, 'c data') || str_contains($identity, 'fd1304') => 'c_data_epon',
            str_contains($identity, 'dn08ep') || str_contains($identity, 'dn-10g') || str_contains($identity, 'dn optic') => 'dn_optic',
            default => null,
        };
    }
}
