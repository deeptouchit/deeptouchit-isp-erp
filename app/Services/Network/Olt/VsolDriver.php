<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Models\TenantOltSyncRun;
use App\Services\Network\OltApiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VsolDriver implements OltDriverContract
{
    public function __construct(protected OltApiService $api) {}
    public function vendorKey(): string { return 'vsol'; }
    public function supports(TenantOlt $olt): bool { return str_contains(strtolower((string) $olt->vendor), 'vsol'); }

    public function request(TenantOlt $olt, string $page, array $postData = []): ?string
    {
        return $this->api->fetchVsolHtmlPage((string) $olt->ip_address, (int) ($olt->web_port ?: 8082), (string) ($olt->web_username ?? ''), (string) ($olt->decrypted_web_password ?? ''), $page, $postData);
    }

    public function collectSnapshot(TenantOlt $olt): array
    {
        $ports = max(1, (int) ($olt->total_pon_ports ?: $olt->pon_ports_count)); $diagnostics = $status = [];
        for ($port = 1; $port <= $ports; $port++) {
            $diagnostics[$port] = $this->request($olt, 'onuopmdiag.html', ['select' => (string) $port]);
            $status[$port] = $this->request($olt, 'onustatusinfo.html', ['select' => (string) $port]);
        }
        return ['system' => $this->request($olt, 'systeminfo.html'), 'mac' => $this->request($olt, 'macinfo.html'), 'diagnostics' => $diagnostics, 'status' => $status];
    }

    public function parseSystem(?string $html): array
    {
        $read = static function (?string $source, string $label): ?string { return $source && preg_match('/'.preg_quote($label, '/').'.*?<\/td>\s*<td[^>]*>([^<]+)/is', $source, $m) ? trim(strip_tags($m[1])) : null; };
        return ['serial_number' => $read($html, 'Serial Number'), 'hardware_version' => $read($html, 'Hardware Version'), 'firmware_version' => $read($html, 'Firmware Version'), 'mac_address' => $read($html, 'MAC Address'), 'model' => $read($html, 'Device Model'), 'uptime' => $read($html, 'Running Time') ?: $read($html, 'System Up Time'), 'cpu_load' => $read($html, 'CPU Usage'), 'memory_usage' => $read($html, 'Memory Usage')];
    }

    public function parseMac(?string $html): array
    {
        $result = []; if (!$html || !preg_match_all('/<tr>\s*<td>(\d+)<\/td>\s*<td>([0-9a-f:]{17})<\/td>\s*<td>[^<]*<\/td>\s*<td>EPON0\/(\d+):(\d+)<\/td>.*?<\/tr>/is', $html, $rows, PREG_SET_ORDER)) return $result;
        foreach ($rows as $row) $result["0/{$row[3]}:{$row[4]}"] = ['router_mac' => strtoupper($row[2]), 'vlan_id' => (int) $row[1]]; return $result;
    }

    public function parseDiagnostics(?string $html): array
    {
        $result = []; if (!$html || !preg_match_all('/<tr>\s*<td[^>]*>EPON0\/(\d+):(\d+)<\/td>\s*<td[^>]*>[^<]*<\/td>\s*<td[^>]*>[^<]*<\/td>\s*<td[^>]*>([-\d.]+)<\/td>\s*<td[^>]*>([-\d.]+)<\/td>\s*<td[^>]*>([-\d.]+)<\/td>\s*<td[^>]*>([-\d.]+)<\/td>\s*<td[^>]*>([-\d.]+)<\/td>\s*<td[^>]*>([-\d.]+)<\/td>/is', $html, $rows, PREG_SET_ORDER)) return $result;
        foreach ($rows as $row) { $last = count($row) - 1; $result["0/{$row[1]}:{$row[2]}"] = ['distance_m' => (int) $row[5], 'tx_power_dbm' => (float) $row[$last - 1], 'rx_power_dbm' => (float) $row[$last]]; } return $result;
    }

    public function parseStatus(?string $html): array
    {
        $result = []; if (!$html || !preg_match_all('/<tr>\s*<td[^>]*>EPON0\/(\d+):(\d+)<\/td>\s*<td[^>]*>(.*?)<\/td>\s*<td[^>]*>([^<]*)<\/td>\s*<td[^>]*>([^<]*)<\/td>\s*<td[^>]*>([^<]*)<\/td>/is', $html, $rows, PREG_SET_ORDER)) return $result;
        foreach ($rows as $row) { $raw = strtolower(trim(strip_tags($row[3]))); $result["0/{$row[1]}:{$row[2]}"] = ['status' => str_contains($raw, 'online') || str_contains($raw, 'up') ? 'online' : 'offline', 'mac_address' => trim($row[4]), 'name' => trim($row[5]), 'distance_m' => is_numeric(str_replace('m', '', trim($row[6]))) ? (int) str_replace('m', '', trim($row[6])) : null]; } return $result;
    }

    public function buildSyncPlan(TenantOlt $olt, array $snapshot): array
    {
        $system = $this->parseSystem($snapshot['system'] ?? null); $macs = $this->parseMac($snapshot['mac'] ?? null); $onus = [];
        foreach ($snapshot['status'] ?? [] as $port => $html) foreach ($this->parseStatus($html) as $key => $row) {
            $diag = $this->parseDiagnostics($snapshot['diagnostics'][$port] ?? null)[$key] ?? []; $status = $row['status']; $split = strrpos($key, ':');
            $onus[] = ['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'pon_port' => substr($key, 0, $split), 'onu_id' => (int) substr($key, $split + 1), 'name' => $row['name'] ?: "ONU {$key}", 'mac_address' => $row['mac_address'] ?: null, 'router_mac' => $macs[$key]['router_mac'] ?? null, 'router_mac_source' => isset($macs[$key]) ? 'olt_fdb' : 'not_observed', 'vlan_id' => $macs[$key]['vlan_id'] ?? null, 'vendor' => 'VSOL', 'model' => $system['model'], 'status' => $status, 'running_state' => $status === 'online' ? 1 : 0, 'rx_power_dbm' => $diag['rx_power_dbm'] ?? null, 'tx_power_dbm' => $diag['tx_power_dbm'] ?? null, 'distance_m' => $diag['distance_m'] ?? $row['distance_m']];
        }
        $complete = ($snapshot['system'] ?? null) !== null && count(array_filter($snapshot['status'] ?? [], fn ($html) => $html !== null)) === count($snapshot['status'] ?? []); $online = count(array_filter($onus, fn ($onu) => $onu['status'] === 'online'));
        return ['success' => $complete, 'inventory_complete' => $complete, 'total_onus' => count($onus), 'online_onus' => $online, 'offline_onus' => count($onus) - $online, 'onus' => $onus, 'system' => $system];
    }

    public function syncOnus(TenantOlt $olt): array { $plan = $this->buildSyncPlan($olt, $this->collectSnapshot($olt)); if (!$plan['success']) return ['success' => false, 'message' => __('VSOL ONU inventory response was incomplete; existing inventory was preserved.'), 'synced_count' => 0]; return $this->persistSyncPlan($olt, $plan); }

    public function persistSyncPlan(TenantOlt $olt, array $plan): array
    {
        return DB::transaction(function () use ($olt, $plan) { $ids = []; foreach ($plan['onus'] as $payload) { $saved = TenantOnu::updateOrCreate(['olt_id' => $olt->id, 'pon_port' => $payload['pon_port'], 'onu_id' => $payload['onu_id']], $payload + NormalizedOnuRecord::provenance($this->vendorKey(), $payload) + ['control_flag' => 1, 'last_online_at' => $payload['status'] === 'online' ? now() : null]); $ids[] = $saved->id; } if ($ids) TenantOnu::where('olt_id', $olt->id)->whereNotIn('id', $ids)->delete(); $system = $plan['system'] ?? []; $olt->update(['status' => 'online', 'model' => $system['model'] ?? $olt->model, 'serial_number' => $system['serial_number'] ?? $olt->serial_number, 'mac_address' => $system['mac_address'] ?? $olt->mac_address, 'hardware_version' => $system['hardware_version'] ?? $olt->hardware_version, 'firmware_version' => $system['firmware_version'] ?? $olt->firmware_version, 'uptime' => $system['uptime'] ?? $olt->uptime, 'cpu_load' => $this->number($system['cpu_load'] ?? null) ?? $olt->cpu_load, 'memory_usage' => $this->number($system['memory_usage'] ?? null) ?? $olt->memory_usage, 'total_onus_count' => $plan['total_onus'], 'online_onus_count' => $plan['online_onus'], 'offline_onus_count' => $plan['offline_onus'], 'last_sync_at' => now(), 'last_error' => null]); TenantOltSyncRun::create(['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'operation_uuid' => (string) Str::uuid(), 'trigger' => 'manual', 'status' => 'completed', 'source' => $this->vendorKey(), 'inventory_complete' => true, 'onus_seen' => $plan['total_onus'], 'onus_online' => $plan['online_onus'], 'started_at' => now(), 'completed_at' => now()]); return ['success' => true, 'message' => __('ONU operation completed.'), 'total_onus' => $plan['total_onus'], 'online_onus' => $plan['online_onus'], 'offline_onus' => $plan['offline_onus'], 'synced_count' => count($ids)]; });
    }

    public function compareSyncSummary(array $legacy, array $parallel): array { $differences = []; foreach (['total_onus', 'online_onus', 'offline_onus', 'success'] as $field) if (($legacy[$field] ?? null) !== ($parallel[$field] ?? null)) $differences[$field] = ['legacy' => $legacy[$field] ?? null, 'parallel' => $parallel[$field] ?? null]; return ['matches' => $differences === [], 'differences' => $differences]; }
    private function number(?string $value): ?float { return $value !== null && preg_match('/-?\d+(?:\.\d+)?/', $value, $m) ? (float) $m[0] : null; }
    public function normalizeOnu(array $raw, array $defaults = []): array { return NormalizedOnuRecord::from($raw, $this->vendorKey(), $defaults); }
    public function capabilities(): array { return ['configure' => [], 'reboot' => false, 'factory_reset' => false]; }
    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array { return $this->api->configureOnu($olt, $onu, $payload); }
}
