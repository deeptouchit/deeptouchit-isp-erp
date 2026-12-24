<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Services\Network\OltApiService;

/**
 * Production-inactive ECOM E08EP adapter skeleton.
 * Authentication transport and persistence remain disabled until TLS and
 * password transformation are independently approved.
 */
final class EcomOpticDriver implements OltDriverContract
{
    public function __construct(private OltApiService $api) {}
    public function vendorKey(): string { return 'ecom_optic'; }
    public function supports(TenantOlt $olt): bool { return strtolower((string) $olt->vendor) === 'ecom' && (string) $olt->model === 'E08EP-4S+'; }
    public function syncOnus(TenantOlt $olt): array { return ['success' => false, 'message' => 'ECOM optic driver is not production-active.', 'reason' => 'DRIVER_INACTIVE']; }
    public function normalizeOnu(array $raw, array $defaults = []): array { return NormalizedOnuRecord::from($raw, $this->vendorKey(), $defaults); }
    public function capabilities(): array { return ['device_info' => true, 'onu_inventory' => true, 'optical_signal' => true, 'learned_mac' => true, 'status' => false, 'distance' => true, 'onu_temperature' => true, 'onu_voltage' => true, 'configure' => false, 'reboot' => false, 'factory_reset' => false]; }
    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array { return ['success' => false, 'message' => 'ECOM optic driver is read-only.']; }
}
