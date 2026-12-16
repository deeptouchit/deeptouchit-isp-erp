<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Services\Network\OltApiService;

class VsolDriver implements OltDriverContract
{
    public function __construct(protected OltApiService $api) {}

    public function vendorKey(): string { return 'vsol'; }

    public function supports(TenantOlt $olt): bool
    {
        return str_contains(strtolower((string) $olt->vendor), 'vsol');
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
        return ['configure' => [], 'reboot' => false, 'factory_reset' => false];
    }

    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array
    {
        return $this->api->configureOnu($olt, $onu, $payload);
    }
}
