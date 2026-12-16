<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Services\Network\OltApiService;

class FastCgiDriver implements OltDriverContract
{
    public function __construct(protected OltApiService $api) {}

    public function vendorKey(): string { return 'fastcgi'; }

    public function supports(TenantOlt $olt): bool
    {
        return str_contains(strtolower((string) $olt->vendor), 'corelink')
            || str_contains(strtolower((string) $olt->vendor), 'bdcom');
    }

    public function syncOnus(TenantOlt $olt): array
    {
        return $this->api->syncOlt($olt);
    }

    public function normalizeOnu(array $raw, array $defaults = []): array
    {
        return NormalizedOnuRecord::from($raw, $this->vendorKey(), $defaults);
    }

    public function capabilities(): array
    {
        return [
            'configure' => ['vlan_id', 'vlan_mode', 'lan1_state'],
            'reboot' => true,
            'factory_reset' => true,
        ];
    }

    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array
    {
        return $this->api->configureOnu($olt, $onu, $payload);
    }
}
