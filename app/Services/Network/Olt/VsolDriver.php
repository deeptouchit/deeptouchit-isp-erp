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
        $result = [];
        if (!$html || !preg_match_all('/<tr>\s*<td>(\d+)<\/td>\s*<td>([0-9a-fA-F:]{17})<\/td>\s*<td>[^<]*<\/td>\s*<td>EPON0\/(\d+):(\d+)<\/td>.*?<\/tr>/is', $html, $rows, PREG_SET_ORDER)) {
            return $result;
        }
        foreach ($rows as $row) {
            $result["0/{$row[3]}:{$row[4]}"] = ['router_mac' => strtoupper($row[2]), 'vlan_id' => (int) $row[1]];
        }
        return $result;
    }

    /**
     * @return array<string, list<array{router_mac: string, vlan_id: int}>>
     */
    private function parseMacCandidates(?string $html): array
    {
        $candidates = [];
        if (!$html || !preg_match_all('/<tr>\s*<td>(\d+)<\/td>\s*<td>([0-9a-fA-F:]{17})<\/td>\s*<td>[^<]*<\/td>\s*<td>EPON0\/(\d+):(\d+)<\/td>.*?<\/tr>/is', $html, $rows, PREG_SET_ORDER)) {
            return $candidates;
        }
        foreach ($rows as $row) {
            $key = "0/{$row[3]}:{$row[4]}";
            $mac = strtoupper($row[2]);
            $candidates[$key] ??= [];
            $candidates[$key][$mac] = ['router_mac' => $mac, 'vlan_id' => (int) $row[1]];
        }
        return array_map('array_values', $candidates);
    }

    public function parseDiagnostics(?string $html): array
    {
        $rows = $this->parseTableByHeaders($html);
        $result = [];

        foreach ($rows as $row) {
            $rawId = $this->pickColumn($row, ['onu id', 'onuid']);
            if (!$rawId || !preg_match('/EPON0\/(\d+):(\d+)/i', $rawId, $m)) {
                continue;
            }

            $distanceRaw = $this->pickColumn($row, ['distance']);
            $txPowerRaw = $this->pickColumn($row, ['tx power', 'txpower']);
            $rxPowerRaw = $this->pickColumn($row, ['rx power', 'rxpower']);

            $result["0/{$m[1]}:{$m[2]}"] = [
                'distance_m' => $this->number($distanceRaw) !== null ? (int) round($this->number($distanceRaw)) : null,
                'tx_power_dbm' => $this->number($txPowerRaw),
                'rx_power_dbm' => $this->number($rxPowerRaw),
            ];
        }

        return $result;
    }

    public function parseStatus(?string $html): array
    {
        $rows = $this->parseTableByHeaders($html);
        $result = [];

        foreach ($rows as $row) {
            $rawId = $this->pickColumn($row, ['onu id', 'onuid']);
            if (!$rawId || !preg_match('/EPON0\/(\d+):(\d+)/i', $rawId, $m)) {
                continue;
            }

            $statusRaw = strtolower((string) $this->pickColumn($row, ['status']));
            $macRaw = trim((string) $this->pickColumn($row, ['mac address', 'macaddress', 'mac']));
            $descRaw = trim((string) $this->pickColumn($row, ['description', 'desc', 'name']));
            $distanceRaw = $this->pickColumn($row, ['distance']);

            $result["0/{$m[1]}:{$m[2]}"] = [
                'status' => str_contains($statusRaw, 'online') || str_contains($statusRaw, 'up') ? 'online' : 'offline',
                'mac_address' => $macRaw,
                'name' => $descRaw,
                'distance_m' => $this->number($distanceRaw) !== null ? (int) round($this->number($distanceRaw)) : null,
            ];
        }

        return $result;
    }

    /**
     * Dynamically parse HTML data tables by header labels so column reordering
     * or firmware variations never shift distance/power values.
     *
     * @return array<int, array<string, string>>
     */
    private function parseTableByHeaders(?string $html): array
    {
        if (!$html || !preg_match_all('/<table[^>]*>(.*?)<\/table>/is', $html, $tables)) {
            return [];
        }

        foreach ($tables[1] as $tableHtml) {
            if (!preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $tableHtml, $trMatches)) {
                continue;
            }

            $headers = [];
            $parsedRows = [];

            foreach ($trMatches[1] as $trHtml) {
                if (!preg_match_all('/<(?:td|th)[^>]*>(.*?)<\/(?:td|th)>/is', $trHtml, $cellMatches)) {
                    continue;
                }

                $cells = array_map(
                    static fn (string $cell): string => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($cell), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? ''),
                    $cellMatches[1]
                );

                if (empty($headers)) {
                    $joined = strtolower(implode(' ', $cells));
                    if (str_contains($joined, 'onu id') && (str_contains($joined, 'distance') || str_contains($joined, 'rx power') || str_contains($joined, 'status'))) {
                        $headers = array_map(static fn (string $h): string => strtolower($h), $cells);
                    }
                    continue;
                }

                if (count($cells) < 2) {
                    continue;
                }

                $assoc = [];
                foreach ($headers as $idx => $headerName) {
                    if ($headerName !== '') {
                        $assoc[$headerName] = $cells[$idx] ?? '';
                    }
                }
                $parsedRows[] = $assoc;
            }

            if (!empty($parsedRows)) {
                return $parsedRows;
            }
        }

        return [];
    }

    /**
     * @param array<string, string> $row
     * @param array<int, string> $needles
     */
    private function pickColumn(array $row, array $needles): ?string
    {
        foreach ($needles as $needle) {
            foreach ($row as $header => $value) {
                if (str_contains($header, $needle)) {
                    return $value;
                }
            }
        }

        return null;
    }

    public function buildSyncPlan(TenantOlt $olt, array $snapshot): array
    {
        $system = $this->parseSystem($snapshot['system'] ?? null);
        $macCandidates = $this->parseMacCandidates($snapshot['mac'] ?? null);
        $onus = [];
        foreach ($snapshot['status'] ?? [] as $port => $html) foreach ($this->parseStatus($html) as $key => $row) {
            $diag = $this->parseDiagnostics($snapshot['diagnostics'][$port] ?? null)[$key] ?? [];
            $status = $row['status'];
            $split = strrpos($key, ':');
            $onuMac = strtoupper(str_replace('-', ':', trim((string) ($row['mac_address'] ?? ''))));
            $learnedEntry = null;
            foreach ($macCandidates[$key] ?? [] as $candidate) {
                if ($onuMac !== '' && $candidate['router_mac'] === $onuMac) continue;
                $learnedEntry = $candidate;
                break;
            }
            $vlanFallback = $macCandidates[$key][0]['vlan_id'] ?? null;
            $onus[] = [
                'tenant_id' => $olt->tenant_id,
                'olt_id' => $olt->id,
                'pon_port' => substr($key, 0, $split),
                'onu_id' => (int) substr($key, $split + 1),
                'name' => $row['name'] ?: "ONU {$key}",
                'mac_address' => $row['mac_address'] ?: null,
                'router_mac' => $learnedEntry['router_mac'] ?? null,
                'router_mac_source' => $learnedEntry !== null ? 'olt_fdb' : 'not_observed',
                'vlan_id' => $learnedEntry['vlan_id'] ?? $vlanFallback,
                'vendor' => 'VSOL',
                'model' => $system['model'],
                'status' => $status,
                'running_state' => $status === 'online' ? 1 : 0,
                'rx_power_dbm' => $diag['rx_power_dbm'] ?? null,
                'tx_power_dbm' => $diag['tx_power_dbm'] ?? null,
                'distance_m' => $diag['distance_m'] ?? $row['distance_m'],
            ];
        }
        $complete = ($snapshot['system'] ?? null) !== null && count(array_filter($snapshot['status'] ?? [], fn ($html) => $html !== null)) === count($snapshot['status'] ?? []); $online = count(array_filter($onus, fn ($onu) => $onu['status'] === 'online'));
        return ['success' => $complete, 'inventory_complete' => $complete, 'total_onus' => count($onus), 'online_onus' => $online, 'offline_onus' => count($onus) - $online, 'onus' => $onus, 'system' => $system];
    }

    public function syncOnus(TenantOlt $olt): array { $plan = $this->buildSyncPlan($olt, $this->collectSnapshot($olt)); if (!$plan['success']) return ['success' => false, 'message' => __('VSOL ONU inventory response was incomplete; existing inventory was preserved.'), 'synced_count' => 0]; return $this->persistSyncPlan($olt, $plan); }

    public function persistSyncPlan(TenantOlt $olt, array $plan): array
    {
        return DB::transaction(function () use ($olt, $plan) {
            $ids = [];
            $now = now();
            foreach ($plan['onus'] as $payload) {
                $saved = TenantOnu::updateOrCreate(
                    ['olt_id' => $olt->id, 'pon_port' => $payload['pon_port'], 'onu_id' => $payload['onu_id']],
                    NormalizedOnuRecord::persistenceAttributes($this->vendorKey(), $payload, $now)
                );
                $ids[] = $saved->id;
            }
            if ($ids) TenantOnu::where('olt_id', $olt->id)->whereNotIn('id', $ids)->delete();
            $system = $plan['system'] ?? [];
            $olt->update(['status' => 'online', 'model' => $system['model'] ?? $olt->model, 'serial_number' => $system['serial_number'] ?? $olt->serial_number, 'mac_address' => $system['mac_address'] ?? $olt->mac_address, 'hardware_version' => $system['hardware_version'] ?? $olt->hardware_version, 'firmware_version' => $system['firmware_version'] ?? $olt->firmware_version, 'uptime' => $system['uptime'] ?? $olt->uptime, 'cpu_load' => $this->number($system['cpu_load'] ?? null) ?? $olt->cpu_load, 'memory_usage' => $this->number($system['memory_usage'] ?? null) ?? $olt->memory_usage, 'total_onus_count' => $plan['total_onus'], 'online_onus_count' => $plan['online_onus'], 'offline_onus_count' => $plan['offline_onus'], 'last_sync_at' => $now, 'last_error' => null]);
            TenantOltSyncRun::create(['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'operation_uuid' => (string) Str::uuid(), 'trigger' => 'manual', 'status' => 'completed', 'source' => $this->vendorKey(), 'inventory_complete' => true, 'onus_seen' => $plan['total_onus'], 'onus_online' => $plan['online_onus'], 'started_at' => $now, 'completed_at' => $now]);
            return ['success' => true, 'message' => __('ONU operation completed.'), 'total_onus' => $plan['total_onus'], 'online_onus' => $plan['online_onus'], 'offline_onus' => $plan['offline_onus'], 'synced_count' => count($ids)];
        });
    }

    public function compareSyncSummary(array $legacy, array $parallel): array { $differences = []; foreach (['total_onus', 'online_onus', 'offline_onus', 'success'] as $field) if (($legacy[$field] ?? null) !== ($parallel[$field] ?? null)) $differences[$field] = ['legacy' => $legacy[$field] ?? null, 'parallel' => $parallel[$field] ?? null]; return ['matches' => $differences === [], 'differences' => $differences]; }
    private function number(?string $value): ?float { return $value !== null && preg_match('/-?\d+(?:\.\d+)?/', $value, $m) ? (float) $m[0] : null; }
    public function normalizeOnu(array $raw, array $defaults = []): array { return NormalizedOnuRecord::from($raw, $this->vendorKey(), $defaults); }
    public function capabilities(): array { return ['configure' => [], 'reboot' => false, 'factory_reset' => false]; }
    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array { return $this->api->configureOnu($olt, $onu, $payload); }
}
