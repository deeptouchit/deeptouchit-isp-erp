<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Services\Network\OltApiService;
use Illuminate\Support\Facades\DB;

class LegacyCgiDriver implements OltDriverContract
{
    public function __construct(protected OltApiService $api) {}
    public function vendorKey(): string { return 'legacy_cgi'; }
    public function supports(TenantOlt $olt): bool { return (int) ($olt->web_port ?: 80) === 8085 || str_contains(strtolower($olt->vendor.' '.$olt->model), 'legacy'); }
    public function request(TenantOlt $olt, string $path): ?string { return $this->api->fetchLegacyCgiPage((string) $olt->ip_address, (int) ($olt->web_port ?: 8085), (string) ($olt->web_username ?? ''), (string) ($olt->decrypted_web_password ?? ''), $path); }
    public function collectSnapshot(TenantOlt $olt): array { return ['inventory' => $this->request($olt, 'index.php?page=bpon&isajax=1&tab=onulist&runtab=1&random='.round(microtime(true) * 1000)), 'mac' => $this->request($olt, 'index.php?page=bpon&isajax=1&tab=onumaclist&runtab=1&random='.round(microtime(true) * 1000)), 'base_info' => $this->request($olt, 'index.php?page=main&isajax=1&tab=gene&runtab=1&random='.round(microtime(true) * 1000))]; }
    public function parseInventory(?string $html): array
    {
        $rows = []; if (!$html || !preg_match_all('/<tr>\s*<td[^>]*>EPON0\/(\d+):(\d+)<\/td>\s*<td[^>]*>(.*?)<\/td>\s*<td[^>]*>(.*?)<\/td>\s*<td[^>]*>(.*?)<\/td>\s*<td[^>]*>(.*?)<\/td>\s*<td[^>]*>(.*?)<\/td>\s*<td[^>]*>(.*?)<\/td>\s*<td[^>]*>(.*?)<\/td>/is', $html, $matches, PREG_SET_ORDER)) return $rows;
        foreach ($matches as $m) { $clean = array_map(fn ($v) => trim(strip_tags(html_entity_decode($v))), array_slice($m, 1)); $statusText = strtolower(implode(' ', array_slice($clean, 1, 4))); $mac = null; foreach ($clean as $value) if (preg_match('/(?:[0-9a-f]{2}[:-]){5}[0-9a-f]{2}/i', $value, $macMatch)) { $mac = strtoupper(str_replace('-', ':', $macMatch[0])); break; } $rows[] = ['pon_port' => "0/{$clean[0]}", 'onu_id' => (int) $clean[1], 'status' => str_contains($statusText, 'online') ? 'online' : 'offline', 'mac_address' => $mac, 'rx_power_dbm' => is_numeric($clean[7] ?? null) ? (float) $clean[7] : null, 'tx_power_dbm' => is_numeric($clean[8] ?? null) ? (float) $clean[8] : null]; }
        return $rows;
    }
    public function buildSyncPlan(TenantOlt $olt, array $snapshot): array { $rows = $this->parseInventory($snapshot['inventory'] ?? null); $complete = ($snapshot['inventory'] ?? null) !== null; $onus = []; foreach ($rows as $row) $onus[] = ['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'pon_port' => $row['pon_port'], 'onu_id' => $row['onu_id'], 'name' => "ONU {$row['pon_port']}:{$row['onu_id']}", 'mac_address' => $row['mac_address'], 'vendor' => 'Legacy CGI', 'status' => $row['status'], 'running_state' => $row['status'] === 'online' ? 1 : 0, 'rx_power_dbm' => $row['rx_power_dbm'], 'tx_power_dbm' => $row['tx_power_dbm']]; $online = count(array_filter($onus, fn ($o) => $o['status'] === 'online')); $baseInfo = strip_tags((string) ($snapshot['base_info'] ?? '')); preg_match('/Operating\s+Times\s*:\s*(\d+\s+days?\s+\d+\s+hours?\s+\d+\s+minutes?\s+\d+\s+seconds?)/i', $baseInfo, $match); return ['success' => $complete, 'inventory_complete' => $complete, 'total_onus' => count($onus), 'online_onus' => $online, 'offline_onus' => count($onus) - $online, 'onus' => $onus, 'uptime' => $match[1] ?? null]; }
    public function syncOnus(TenantOlt $olt): array { $plan = $this->buildSyncPlan($olt, $this->collectSnapshot($olt)); if (!$plan['success']) return ['success' => false, 'message' => __('Legacy CGI ONU inventory response was incomplete; existing inventory was preserved.'), 'synced_count' => 0]; return $this->persistSyncPlan($olt, $plan); }
    public function persistSyncPlan(TenantOlt $olt, array $plan): array { return DB::transaction(function () use ($olt, $plan) { $ids = []; foreach ($plan['onus'] as $payload) { $saved = TenantOnu::updateOrCreate(['olt_id' => $olt->id, 'pon_port' => $payload['pon_port'], 'onu_id' => $payload['onu_id']], $payload + NormalizedOnuRecord::provenance($this->vendorKey(), $payload) + ['control_flag' => 1, 'last_online_at' => $payload['status'] === 'online' ? now() : null]); $ids[] = $saved->id; } if ($ids) TenantOnu::where('olt_id', $olt->id)->whereNotIn('id', $ids)->delete(); $olt->update(['status' => 'online', 'total_onus_count' => $plan['total_onus'], 'online_onus_count' => $plan['online_onus'], 'offline_onus_count' => $plan['offline_onus'], 'uptime' => $plan['uptime'] ?? $olt->uptime, 'last_sync_at' => now(), 'last_error' => null]); return ['success' => true, 'message' => __('ONU operation completed.'), 'total_onus' => $plan['total_onus'], 'online_onus' => $plan['online_onus'], 'offline_onus' => $plan['offline_onus'], 'synced_count' => count($ids)]; }); }
    public function normalizeOnu(array $raw, array $defaults = []): array { return NormalizedOnuRecord::from($raw, $this->vendorKey(), $defaults); }
    public function capabilities(): array { return ['configure' => [], 'reboot' => false, 'factory_reset' => false]; }
    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array { return $this->api->configureOnu($olt, $onu, $payload); }
}
