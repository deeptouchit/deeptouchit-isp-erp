<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\TenantOltSyncRun;
use App\Models\TenantOnu;
use App\Services\Network\OltApiService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Production-inactive ECOM E08EP adapter skeleton.
 * Authentication transport and persistence remain disabled until TLS and
 * password transformation are independently approved.
 */
final class EcomOpticDriver implements OltDriverContract
{
    public function __construct(private OltApiService $api) {}
    public function vendorKey(): string { return 'ecom_optic'; }
    public function supports(TenantOlt $olt): bool { return (string) $olt->ip_address === '103.74.11.64' && (int) $olt->web_port === 1237 && str_contains(strtolower((string) $olt->vendor), 'ecom') && (string) $olt->model === 'E08EP-4S+'; }
    public function syncOnus(TenantOlt $olt): array
    {
        if (!$this->supports($olt)) return ['success' => false, 'message' => 'Unsupported ECOM device.'];
        try {
            $run = TenantOltSyncRun::create(['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'operation_uuid' => (string) Str::uuid(), 'trigger' => 'manual', 'status' => 'running', 'source' => 'ecom_optic', 'started_at' => now()]);
            $identity = $this->request($olt, 'sys_dev_info');
            $deviceStatus = $this->request($olt, 'sys_dev_status');
            $deviceManagement = $this->request($olt, 'sys_dev_mng');
            $summaryData = $this->request($olt, 'sys_onu_brief');
            $summary = EcomOpticReadOnlyParser::onuSummary(['code' => 0, 'data' => $summaryData]);
            $records = $this->paged($olt, 'onu_list_get', 'onuList');
            $optical = $this->paged($olt, 'ont_optical_list_get', 'opticalList');
            if (!$identity || !$records || !$optical) { $run->update(['status' => 'failed', 'completed_at' => now(), 'error_summary' => 'ECOM response incomplete']); return ['success' => false, 'message' => 'ECOM response incomplete; existing inventory preserved.']; }
            $opticalByKey = collect($optical)->keyBy(fn (array $row) => ($row['pon_identifier'] ?? '').':'.($row['onu_id'] ?? ''));
            foreach ($records as $row) {
                $pon = $row['pon_identifier'] ?? null; $id = $row['onu_id'] ?? null; if (!$pon || !$id) continue;
                $update = array_filter(['name' => $row['name'] ?? null, 'mac_address' => $row['mac_address'] ?? null, 'vendor' => $row['vendor'] ?? null, 'model' => $row['equipment_model'] ?? null], fn ($v) => $v !== null && $v !== '');
                $opt = $opticalByKey->get($pon.':'.$id);
                if ($opt) $update += array_filter(['rx_power_dbm' => $opt['onu_rx_power'], 'tx_power_dbm' => $opt['onu_tx_power'], 'distance_m' => $opt['distance'], 'optical_observed_at' => now()], fn ($v) => $v !== null);
                $update += ['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'pon_port' => $pon, 'onu_id' => $id, 'status' => in_array((int) ($row['raw']['RunningState'] ?? 0), [1, 2], true) ? 'online' : 'offline', 'last_sync_at' => now(), 'last_seen_at' => now(), 'data_source' => 'ecom_optic', 'data_confidence' => 'verified', 'control_flag' => 1, 'sync_run_id' => $run->id];
                TenantOnu::updateOrCreate(['olt_id' => $olt->id, 'pon_port' => $pon, 'onu_id' => $id], $update);
            }
            $olt->update(array_filter(['status' => 'online', 'total_onus_count' => $summary['total_onu'], 'online_onus_count' => $summary['online_onu'], 'offline_onus_count' => $summary['derived_offline_onu'], 'name' => $identity['SysName'] ?? null, 'vendor' => $identity['Vendor'] ?? null, 'model' => $identity['Model'] ?? null, 'cpu_load' => $deviceManagement['CpuUsage'] ?? null, 'memory_usage' => $deviceManagement['RamUsage'] ?? null, 'temperature' => $deviceManagement['Temp']['Temperature'] ?? null, 'firmware_version' => $identity['Firmware'] ?? $identity['FirmwareVersion'] ?? $identity['Version'] ?? null, 'hardware_version' => $identity['Hardware'] ?? $identity['HardwareVersion'] ?? null, 'serial_number' => $identity['SnNum'] ?? $identity['SerialNumber'] ?? $identity['Serial'] ?? null, 'mac_address' => $identity['DevMacAddr'] ?? $identity['MacAddress'] ?? $identity['Mac'] ?? null, 'uptime' => $deviceStatus['UpTime'] ?? $identity['Uptime'] ?? null, 'last_sync_at' => now(), 'last_error' => null], fn ($value) => $value !== null));
            $run->update(['status' => 'completed', 'inventory_complete' => true, 'onus_seen' => count($records), 'onus_online' => $summary['online_onu'], 'duration_ms' => abs((int) now()->diffInMilliseconds($run->started_at)), 'completed_at' => now()]);
            return ['success' => true, 'message' => 'ECOM read-only sync completed.', 'total_onus' => $summary['total_onu'], 'online_onus' => $summary['online_onu'], 'offline_onus' => $summary['derived_offline_onu']];
        } catch (Throwable $e) {
            Log::error('ECOM optic sync failed', ['olt_id' => $olt->id, 'exception' => $e->getMessage()]);
            if (isset($run)) $run->update(['status' => 'failed', 'completed_at' => now(), 'error_summary' => 'ECOM sync failed']);
            return ['success' => false, 'message' => 'ECOM response incomplete; existing inventory preserved.'];
        }
    }
    private function request(TenantOlt $olt, string $module): ?array { return $this->api->getModule($olt->ip_address, 1237, $olt->web_username, $olt->decrypted_web_password, $module); }
    private function paged(TenantOlt $olt, string $module, string $parser): array { $all = []; $page = 1; $total = null; do { $data = $this->request($olt, $module.'&PageSize=20&PageNumber='.$page); if (!is_array($data)) break; $parsed = EcomOpticReadOnlyParser::$parser(['code' => 0, 'data' => $data]); $all = array_merge($all, $parsed['records']); $total = $parsed['total']; $page++; } while (count($all) < $total && $page <= 100); return $total !== null && count($all) >= $total ? array_slice($all, 0, $total) : []; }
    public function normalizeOnu(array $raw, array $defaults = []): array { return NormalizedOnuRecord::from($raw, $this->vendorKey(), $defaults); }
    public function capabilities(): array { return ['device_info' => true, 'onu_inventory' => true, 'optical_signal' => true, 'learned_mac' => true, 'status' => false, 'distance' => true, 'onu_temperature' => true, 'onu_voltage' => true, 'configure' => false, 'reboot' => false, 'factory_reset' => false]; }
    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array { return ['success' => false, 'message' => 'ECOM optic driver is read-only.']; }
}
