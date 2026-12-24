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
        return ['system' => $this->parseSystemInfoPage($this->systemInfoPage($ip, $port)), 'inventory' => $this->request($olt, 'get=onualllist&sysUnit=1')];
    }

    private function systemInfoPage(string $ip, int $port): ?string { $response = Http::withoutVerifying()->timeout(10)->get("http://{$ip}:{$port}/m/system_info.htm"); return $response->successful() ? $response->body() : null; }
    private function parseSystemInfoPage(?string $html): array { $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $html))); $value = static function (string $label) use ($text): ?string { return preg_match('/'.preg_quote($label, '/').'\s*:?\s*([^<]+?)(?=\s+(?:Firmware Version|Release Date|Hardware Version|Serial Number|System MAC|IP Address|CPU Usage|RAM Usage|Current Time|Running Time)\s*:??\s|$)/i', $text, $m) ? trim($m[1]) : null; }; $uptime = $value('Running Time'); return ['model' => $value('System Model'), 'version' => $value('Firmware Version'), 'hw_version' => $value('Hardware Version'), 'sn' => $value('Serial Number'), 'sys_mac' => $value('System MAC'), 'cpu' => $value('CPU Usage'), 'memory' => $value('RAM Usage'), 'uptime' => $uptime]; }

    public function parseInventory(?string $body): array
    {
        $rows = []; if (!$body || !preg_match_all('/<item\s+onu="([^"]+)"/i', $body, $matches)) return $rows;
        foreach ($matches[1] as $value) { $cols = array_map('trim', explode(',', $value)); $identity = $cols[0] ?? ''; $parts = explode(':', $identity); if (count($parts) < 2) continue; $rows[] = ['pon_port' => $parts[0], 'onu_id' => (int) $parts[1], 'mac_address' => $cols[2] ?? null, 'status' => strtolower($cols[3] ?? 'down') === 'up' ? 'online' : 'offline', 'distance_m' => isset($cols[10]) && is_numeric($cols[10]) ? (int) $cols[10] : null, 'tx_power_dbm' => isset($cols[14]) && is_numeric($cols[14]) ? (float) $cols[14] : null, 'rx_power_dbm' => isset($cols[15]) && is_numeric($cols[15]) ? (float) $cols[15] : null]; }
        return $rows;
    }

    public function buildSyncPlan(TenantOlt $olt, array $snapshot): array
    {
        $rows = $this->parseInventory($snapshot['inventory'] ?? null); $complete = ($snapshot['inventory'] ?? null) !== null; $onus = [];
        foreach ($rows as $row) { $routerMac = null; $clean = preg_replace('/[^0-9]/', '', substr($row['pon_port'], strrpos($row['pon_port'], '/') ?: 0)); $pon = (int) $clean; $key = str_replace('/', '_', $row['pon_port']); $macBody = $this->request($olt, "get=onumaclist&sysUnit=1&ponport={$pon}&onuid={$key}"); if ($macBody && preg_match('/<item\s+mac="([0-9a-f:]{17})"/i', $macBody, $m)) $routerMac = strtoupper($m[1]); $onus[] = ['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'pon_port' => $row['pon_port'], 'onu_id' => $row['onu_id'], 'name' => "ONU {$row['pon_port']}:{$row['onu_id']}", 'mac_address' => $row['mac_address'], 'router_mac' => $routerMac, 'router_mac_source' => $routerMac ? 'olt_fdb' : 'not_observed', 'vendor' => 'CoreLink', 'model' => 'HA7302V', 'status' => $row['status'], 'running_state' => $row['status'] === 'online' ? 1 : 0, 'rx_power_dbm' => $row['rx_power_dbm'], 'tx_power_dbm' => $row['tx_power_dbm'], 'distance_m' => $row['distance_m']]; }
        $online = count(array_filter($onus, fn ($o) => $o['status'] === 'online')); return ['success' => $complete, 'inventory_complete' => $complete, 'total_onus' => count($onus), 'online_onus' => $online, 'offline_onus' => count($onus) - $online, 'onus' => $onus, 'system' => $snapshot['system'] ?? []];
    }

    public function syncOnus(TenantOlt $olt): array { $plan = $this->buildSyncPlan($olt, $this->collectSnapshot($olt)); if (!$plan['success']) return ['success' => false, 'message' => __('CoreLink ONU inventory response was incomplete; existing inventory was preserved.'), 'synced_count' => 0]; return $this->persistSyncPlan($olt, $plan); }
    public function persistSyncPlan(TenantOlt $olt, array $plan): array { return DB::transaction(function () use ($olt, $plan) { $ids = []; foreach ($plan['onus'] as $payload) { $saved = TenantOnu::updateOrCreate(['olt_id' => $olt->id, 'pon_port' => $payload['pon_port'], 'onu_id' => $payload['onu_id']], $payload + ['control_flag' => 1, 'last_online_at' => $payload['status'] === 'online' ? now() : null]); $ids[] = $saved->id; } if ($ids) TenantOnu::where('olt_id', $olt->id)->whereNotIn('id', $ids)->delete(); $system = $plan['system'] ?? []; $olt->update(array_filter(['status' => 'online', 'vendor' => $system['vendor'] ?? 'CoreLink', 'model' => $system['model'] ?? $olt->model, 'serial_number' => $system['sn'] ?? null, 'hardware_version' => $system['hw_version'] ?? null, 'firmware_version' => $system['version'] ?? null, 'mac_address' => $system['sys_mac'] ?? null, 'uptime' => $system['uptime'] ?? $olt->uptime, 'total_onus_count' => $plan['total_onus'], 'online_onus_count' => $plan['online_onus'], 'offline_onus_count' => $plan['offline_onus'], 'last_sync_at' => now(), 'last_error' => null], fn ($v) => $v !== null && $v !== '')); return ['success' => true, 'message' => __('ONU operation completed.'), 'total_onus' => $plan['total_onus'], 'online_onus' => $plan['online_onus'], 'offline_onus' => $plan['offline_onus'], 'synced_count' => count($ids)]; }); }
    public function normalizeOnu(array $raw, array $defaults = []): array { return NormalizedOnuRecord::from($raw, $this->vendorKey(), $defaults); }
    public function capabilities(): array { return ['configure' => [], 'reboot' => false, 'factory_reset' => false]; }
    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array { return $this->api->configureOnu($olt, $onu, $payload); }
}
