<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Services\Network\OltApiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class CoreLinkDriver implements OltDriverContract
{
    public function __construct(protected OltApiService $api) {}
    public function vendorKey(): string { return 'corelink'; }
    public function supports(TenantOlt $olt): bool { $v = strtolower((string) $olt->vendor); return str_contains($v, 'corelink') || str_contains($v, 'core link'); }

    public function request(TenantOlt $olt, string $body): ?string
    {
        $ip = (string) $olt->ip_address;
        $port = (int) ($olt->web_port ?: 8084);
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $response = $this->api->sendUniMarsRequest($ip, $port, $body, 10);
            if (is_string($response) && trim($response) !== '') return $response;
            if ($attempt < 3) usleep(500000);
        }

        return null;
    }

    public function collectSnapshot(TenantOlt $olt): array
    {
        $ip = (string) $olt->ip_address; $port = (int) ($olt->web_port ?: 8084); $user = (string) ($olt->web_username ?? ''); $pass = (string) ($olt->decrypted_web_password ?? '');
        $sid = base64_encode("{$user}&{$pass}");
        $this->request($olt, 'set=login&user='.$sid);
        $system = $this->api->fetchUniMarsSystemInfo($ip, $port, $user, $pass);
        if (!$system) $system = $this->parseSystemInfoPage($this->systemInfoPage($ip, $port));
        if (isset($system['uptime']) && str_contains((string) $system['uptime'], '?')) { $parts = explode('?', (string) $system['uptime']); $system['uptime'] = trim($parts[0] ?? '0').' days '.trim($parts[1] ?? '0').' hours '.trim($parts[2] ?? '0').' minutes '.trim($parts[3] ?? '0').' seconds'; }
        return ['system' => $system, 'inventory' => $this->request($olt, 'get=onualllist&sysUnit=1')];
    }

    private function systemInfoPage(string $ip, int $port): ?string
    {
        try {
            $response = Http::withoutVerifying()->timeout(5)->get("http://{$ip}:{$port}/m/system_info.htm");
            return $response->successful() ? $response->body() : null;
        } catch (\Throwable) {
            return null;
        }
    }
    private function parseSystemInfoPage(?string $html): array { $html = (string) $html; if (preg_match('/var\s+sysInfo\s*=\s*new\s+Array\((.*?)\);/is', $html, $match)) { $values = str_getcsv($match[1], ',', '"'); $uptime = null; if (isset($values[18], $values[19], $values[20], $values[21])) $uptime = trim($values[18]).' days '.trim($values[19]).' hours '.trim($values[20]).' minutes '.trim($values[21]).' seconds'; return ['model' => $values[3] ?? null, 'version' => $values[4] ?? null, 'hw_version' => $values[6] ?? null, 'sn' => $values[7] ?? null, 'sys_mac' => $values[8] ?? null, 'cpu' => $values[10] ?? null, 'memory' => $values[11] ?? null, 'uptime' => $uptime]; } return []; }

    private function convertDistanceMeters(mixed $raw): ?int
    {
        if (!is_numeric($raw) || (float) $raw <= 0) return null;
        $distance = (float) $raw * 1.6393;
        return $distance > 157 ? (int) round($distance - 157) : 1;
    }

    public function parseInventory(?string $body): array
    {
        $rows = []; if (!$body || !preg_match_all('/<item\s+onu="([^"]+)"/i', $body, $matches)) return $rows;
        foreach ($matches[1] as $value) { $cols = array_map('trim', explode(',', $value)); $identity = $cols[0] ?? ''; $parts = explode(':', $identity); if (count($parts) < 2) continue; $rows[] = ['pon_port' => $parts[0], 'onu_id' => (int) $parts[1], 'mac_address' => $cols[2] ?? null, 'status' => strtolower($cols[3] ?? 'down') === 'up' ? 'online' : 'offline', 'distance_m' => $this->convertDistanceMeters($cols[10] ?? null), 'tx_power_dbm' => isset($cols[14]) && is_numeric($cols[14]) ? (float) $cols[14] : null, 'rx_power_dbm' => isset($cols[15]) && is_numeric($cols[15]) ? (float) $cols[15] : null]; }
        return $rows;
    }

    public function buildSyncPlan(TenantOlt $olt, array $snapshot): array
    {
        $rows = $this->parseInventory($snapshot['inventory'] ?? null);
        $complete = ($snapshot['inventory'] ?? null) !== null;
        $onus = [];
        $now = now();
        $oltModel = ($snapshot['system']['model'] ?? null) ?: ($olt->model ?: null);
        foreach ($rows as $row) {
            $routerMac = null;
            $onuMac = strtoupper(str_replace('-', ':', trim((string) ($row['mac_address'] ?? ''))));
            if ($row['status'] === 'online') {
                $clean = preg_replace('/[^0-9]/', '', substr($row['pon_port'], strrpos($row['pon_port'], '/') ?: 0));
                $pon = (int) $clean;
                $onuKey = str_replace('/', '_', $row['pon_port']).':'.$row['onu_id'];
                $macBody = $this->request($olt, "get=onumaclist&sysUnit=1&ponport={$pon}&onuid={$onuKey}");
                if ($macBody && preg_match_all('/<item\s+mac="([0-9a-fA-F:]{17})"/i', $macBody, $m)) {
                    foreach ($m[1] as $candidate) {
                        $normalized = strtoupper($candidate);
                        if ($onuMac !== '' && $normalized === $onuMac) continue;
                        $routerMac = $normalized;
                        break;
                    }
                }
            }
            $hasOptical = $row['rx_power_dbm'] !== null || $row['tx_power_dbm'] !== null || $row['distance_m'] !== null;
            $onus[] = [
                'tenant_id' => $olt->tenant_id,
                'olt_id' => $olt->id,
                'pon_port' => $row['pon_port'],
                'onu_id' => $row['onu_id'],
                'name' => "ONU {$row['pon_port']}:{$row['onu_id']}",
                'mac_address' => $row['mac_address'],
                'router_mac' => $routerMac,
                'router_mac_source' => $routerMac ? 'olt_fdb' : 'not_observed',
                'vendor' => $olt->vendor ?: 'CoreLink',
                'model' => $oltModel,
                'status' => $row['status'],
                'running_state' => $row['status'] === 'online' ? 1 : 0,
                'rx_power_dbm' => $row['rx_power_dbm'],
                'tx_power_dbm' => $row['tx_power_dbm'],
                'distance_m' => $row['distance_m'],
                'optical_observed_at' => $hasOptical ? $now : null,
            ];
        }
        $online = count(array_filter($onus, fn ($o) => $o['status'] === 'online'));
        return ['success' => $complete, 'inventory_complete' => $complete, 'total_onus' => count($onus), 'online_onus' => $online, 'offline_onus' => count($onus) - $online, 'onus' => $onus, 'system' => $snapshot['system'] ?? []];
    }

    public function syncOnus(TenantOlt $olt): array { $plan = $this->buildSyncPlan($olt, $this->collectSnapshot($olt)); if (!$plan['success']) return ['success' => false, 'message' => __('CoreLink ONU inventory response was incomplete; existing inventory was preserved.'), 'synced_count' => 0]; return $this->persistSyncPlan($olt, $plan); }
    public function persistSyncPlan(TenantOlt $olt, array $plan): array
    {
        return DB::transaction(function () use ($olt, $plan) {
            $ids = [];
            $now = now();
            foreach ($plan['onus'] as $payload) {
                $saved = TenantOnu::updateOrCreate(['olt_id' => $olt->id, 'pon_port' => $payload['pon_port'], 'onu_id' => $payload['onu_id']], $payload + NormalizedOnuRecord::provenance($this->vendorKey(), $payload) + ['control_flag' => 1, 'last_seen_at' => $payload['status'] === 'online' ? $now : null, 'last_online_at' => $payload['status'] === 'online' ? $now : null]);
                $ids[] = $saved->id;
            }
            if ($ids) TenantOnu::where('olt_id', $olt->id)->whereNotIn('id', $ids)->delete();
            $system = $plan['system'] ?? [];
            $olt->update(array_filter(['status' => 'online', 'vendor' => $system['vendor'] ?? 'CoreLink', 'model' => $system['model'] ?? $olt->model, 'serial_number' => $system['sn'] ?? null, 'hardware_version' => $system['hw_version'] ?? null, 'firmware_version' => $system['version'] ?? null, 'mac_address' => $system['sys_mac'] ?? null, 'uptime' => $system['uptime'] ?? $olt->uptime, 'total_onus_count' => $plan['total_onus'], 'online_onus_count' => $plan['online_onus'], 'offline_onus_count' => $plan['offline_onus'], 'last_sync_at' => now(), 'last_error' => null], fn ($v) => $v !== null && $v !== ''));
            $parts = explode('?', (string) ($system['memory'] ?? ''));
            $memory = (float) ($parts[0] ?? 0) > 0 ? round(((float) ($parts[1] ?? 0) / (float) $parts[0]) * 100, 2) : null;
            $olt->update(array_filter(['cpu_load' => is_numeric($system['cpu'] ?? null) ? (float) $system['cpu'] : null, 'memory_usage' => $memory], fn ($v) => $v !== null));
            \App\Models\TenantOltSyncRun::create(['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'operation_uuid' => (string) \Illuminate\Support\Str::uuid(), 'trigger' => 'manual', 'status' => 'completed', 'source' => 'unimars', 'inventory_complete' => true, 'onus_seen' => $plan['total_onus'], 'onus_online' => $plan['online_onus'], 'started_at' => now(), 'completed_at' => now()]);
            return ['success' => true, 'message' => __('ONU operation completed.'), 'total_onus' => $plan['total_onus'], 'online_onus' => $plan['online_onus'], 'offline_onus' => $plan['offline_onus'], 'synced_count' => count($ids)];
        });
    }
    public function normalizeOnu(array $raw, array $defaults = []): array { return NormalizedOnuRecord::from($raw, $this->vendorKey(), $defaults); }
    public function capabilities(): array { return ['configure' => [], 'reboot' => false, 'factory_reset' => false]; }
    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array { return $this->api->configureOnu($olt, $onu, $payload); }
}
