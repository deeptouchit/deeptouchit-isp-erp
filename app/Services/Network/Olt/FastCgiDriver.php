<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Services\Network\OltApiService;
use Illuminate\Support\Facades\DB;

class FastCgiDriver implements OltDriverContract
{
    public function __construct(protected OltApiService $api) {}
    public function vendorKey(): string { return 'fastcgi'; }
    public function supports(TenantOlt $olt): bool { $v = strtolower((string) $olt->vendor); return str_contains($v, 'corelink') || str_contains($v, 'bdcom') || str_contains($v, 'c-data') || str_contains($v, 'dn optic'); }

    public function request(TenantOlt $olt, string $module): ?array
    {
        return $this->api->getModule((string) $olt->ip_address, (int) ($olt->web_port ?: 8081), (string) ($olt->web_username ?? ''), (string) ($olt->decrypted_web_password ?? ''), $module);
    }

    public function collectSnapshot(TenantOlt $olt): array
    {
        $map = $olt->pon_port_map ?: [];
        if (!$map) for ($i = 1; $i <= (int) ($olt->total_pon_ports ?: $olt->pon_ports_count ?: 0); $i++) { $slot = (int) ceil($i / 4); $sub = (($i - 1) % 4) + 1; $map["0/{$slot}/{$sub}"] = ($slot << 24) + (1 << 20) + $sub; }
        $ports = [];
        foreach ($map as $pon => $index) $ports[(string) $pon] = ['index' => $index, 'optical' => $this->api->getOpticalList((string) $olt->ip_address, (int) ($olt->web_port ?: 8081), (string) ($olt->web_username ?? ''), (string) ($olt->decrypted_web_password ?? ''), (string) $pon), 'inventory' => $this->request($olt, 'onu_list_get&PonId='.$pon)];
        $mac = $this->request($olt, 'epon_mac_address_get&PortIndex='.implode(',', array_values($map)).'&MacType=&OnuId=&MacAddr=&Vlan=&PageNumber=1&PageSize=500&Lag=0&CPU=0');
        if (is_array($mac) && is_array($mac['MacArray'] ?? null) && (int) ($mac['PageTotal'] ?? count($mac['MacArray'])) > count($mac['MacArray'])) {
            $allMacs = $mac['MacArray']; $pages = (int) ceil((int) $mac['PageTotal'] / max(1, (int) ($mac['PageSize'] ?? 20)));
            for ($page = 2; $page <= $pages; $page++) { $next = $this->request($olt, 'epon_mac_address_get&PortIndex='.implode(',', array_values($map)).'&MacType=&OnuId=&MacAddr=&Vlan=&PageNumber='.$page.'&PageSize=500&Lag=0&CPU=0'); if (is_array($next['MacArray'] ?? null)) $allMacs = array_merge($allMacs, $next['MacArray']); }
            $mac['MacArray'] = $allMacs;
        }
        return ['system' => $this->request($olt, 'sys_dev_info') ?: $this->request($olt, 'sys_info'), 'ports' => $ports, 'mac' => $mac];
    }

    public function parseLearnedMac(array $response): array
    {
        $rows = $response['MacArray'] ?? ($response['data']['MacArray'] ?? ($response['data'] ?? ($response['list'] ?? $response)));
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (!is_array($row)) continue;
            $port = trim((string) ($row['PonPort'] ?? ($row['PON'] ?? ($row['port'] ?? $row['PortIndex'] ?? ''))));
            $id = (int) ($row['OnuId'] ?? ($row['OntId'] ?? ($row['ONUId'] ?? ($row['onu_id'] ?? 0))));
            $mac = strtoupper(str_replace('-', ':', (string) ($row['MacAddress'] ?? ($row['Mac'] ?? ($row['mac_address'] ?? ($row['MacAddr'] ?? ''))))));
            $port = preg_replace('/^epon\s+/i', '', $port) ?? $port;
            if ($id > 0 && preg_match('/(\d+\/\d+\/\d+)$/', $port, $m) && $mac !== '') {
                $out[$m[1].':'.$id] = ['router_mac' => $mac, 'vlan_id' => (int) ($row['Vlan'] ?? 1)];
            }
        }
        return $out;
    }

    /**
     * Collect all learned FDB entries per ONU so the ONU's own MAC can be excluded.
     *
     * @return array<string, list<array{router_mac: string, vlan_id: int}>>
     */
    private function collectLearnedMacCandidates(array $response, array $ports = []): array
    {
        $rows = $response['MacArray'] ?? ($response['data']['MacArray'] ?? ($response['data'] ?? ($response['list'] ?? $response)));
        $indexToPon = [];
        foreach ($ports as $pon => $port) {
            if (isset($port['index'])) $indexToPon[(string) $port['index']] = (string) $pon;
        }

        $candidates = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (!is_array($row)) continue;
            $rawPort = trim((string) ($row['PonPort'] ?? ($row['PON'] ?? ($row['port'] ?? $row['PortIndex'] ?? ''))));
            $id = (int) ($row['OnuId'] ?? ($row['OntId'] ?? ($row['ONUId'] ?? ($row['onu_id'] ?? 0))));
            $mac = strtoupper(str_replace('-', ':', trim((string) ($row['MacAddress'] ?? ($row['Mac'] ?? ($row['mac_address'] ?? ($row['MacAddr'] ?? '')))))));
            if ($id < 1 || $mac === '') continue;

            $pon = null;
            if (isset($indexToPon[$rawPort])) {
                $pon = $indexToPon[$rawPort];
            } else {
                $normalized = preg_replace('/^epon\s+/i', '', $rawPort) ?? $rawPort;
                if (preg_match('/(\d+\/\d+\/\d+)$/', $normalized, $m)) $pon = $m[1];
            }
            if ($pon === null) continue;

            $key = $pon.':'.$id;
            $candidates[$key] ??= [];
            $candidates[$key][$mac] = ['router_mac' => $mac, 'vlan_id' => (int) ($row['Vlan'] ?? 1)];
        }

        return array_map('array_values', $candidates);
    }

    public function buildSyncPlan(TenantOlt $olt, array $snapshot): array
    {
        $macCandidates = $this->collectLearnedMacCandidates(is_array($snapshot['mac'] ?? null) ? $snapshot['mac'] : [], is_array($snapshot['ports'] ?? null) ? $snapshot['ports'] : []);
        $onus = [];
        $complete = ($snapshot['system'] ?? null) !== null;
        foreach ($snapshot['ports'] ?? [] as $pon => $port) {
            $list = $port['inventory']['list'] ?? (is_array($port['inventory']) && array_is_list($port['inventory']) ? $port['inventory'] : null);
            if (!is_array($list)) { $complete = false; continue; }
            foreach ($list as $raw) {
                if (!is_array($raw)) continue;
                $n = $this->normalizeOnu($raw, ['pon_port' => $pon]);
                if ($n['onu_id'] < 1) continue;
                $key = $pon.':'.$n['onu_id'];
                $onuMac = strtoupper(str_replace('-', ':', trim((string) ($n['mac_address'] ?? ''))));
                $learnedEntry = null;
                foreach ($macCandidates[$key] ?? [] as $candidate) {
                    if ($onuMac !== '' && $candidate['router_mac'] === $onuMac) continue;
                    $learnedEntry = $candidate;
                    break;
                }
                $vlanFallback = $macCandidates[$key][0]['vlan_id'] ?? null;
                $opt = [];
                foreach ($port['optical'] ?? [] as $row) if ((int) ($row['OnuId'] ?? ($row['OntId'] ?? ($row['onu_id'] ?? 0))) === $n['onu_id']) { $opt = $row; break; }
                $rx = $this->number($opt['RxPower'] ?? ($opt['rx_power'] ?? null));
                $tx = $this->number($opt['TxPower'] ?? ($opt['tx_power'] ?? null));
                $dist = $this->integer($opt['Range'] ?? ($opt['distance'] ?? ($raw['Distance'] ?? null)));
                $onus[] = [
                    'tenant_id' => $olt->tenant_id,
                    'olt_id' => $olt->id,
                    'pon_port' => $pon,
                    'onu_id' => $n['onu_id'],
                    'name' => $n['name'] ?: "ONU {$key}",
                    'mac_address' => $n['mac_address'],
                    'router_mac' => $learnedEntry['router_mac'] ?? null,
                    'router_mac_source' => $learnedEntry !== null ? 'olt_fdb' : 'not_observed',
                    'vlan_id' => $learnedEntry['vlan_id'] ?? $vlanFallback,
                    'vendor' => $olt->vendor ?: 'CoreLink/BDCOM',
                    'model' => $raw['EquipId'] ?? ($raw['OnuVendor'] ?? null),
                    'status' => $n['status'],
                    'running_state' => $n['status'] === 'online' ? 1 : 0,
                    'rx_power_dbm' => $rx,
                    'tx_power_dbm' => $tx,
                    'distance_m' => $dist,
                    'optical_observed_at' => ($rx !== null || $tx !== null || $dist !== null) ? now() : null,
                ];
            }
        }
        $online = count(array_filter($onus, fn ($o) => $o['status'] === 'online'));
        return ['success' => $complete, 'inventory_complete' => $complete, 'total_onus' => count($onus), 'online_onus' => $online, 'offline_onus' => count($onus) - $online, 'onus' => $onus, 'uptime' => $snapshot['system']['Uptime'] ?? ($snapshot['system']['uptime'] ?? null)];
    }

    private function number(mixed $value): ?float { return ($value !== null && $value !== '' && is_numeric($value)) ? (float) $value : (preg_match('/-?\d+(?:\.\d+)?/', (string) $value, $m) ? (float) $m[0] : null); }
    private function integer(mixed $value): ?int { return ($value !== null && $value !== '' && is_numeric($value)) ? (int) $value : (preg_match('/\d+/', (string) $value, $m) ? (int) $m[0] : null); }
    public function syncOnus(TenantOlt $olt): array { $plan = $this->buildSyncPlan($olt, $this->collectSnapshot($olt)); if (!$plan['success']) { $this->persistPartialPlan($plan); return ['success' => false, 'message' => __('FastCGI ONU inventory response was incomplete; existing inventory was preserved.'), 'synced_count' => 0]; } return $this->persistSyncPlan($olt, $plan); }
    private function persistPartialPlan(array $plan): void
    {
        $now = now();
        foreach ($plan['onus'] as $payload) {
            TenantOnu::updateOrCreate(
                ['olt_id' => $payload['olt_id'], 'pon_port' => $payload['pon_port'], 'onu_id' => $payload['onu_id']],
                NormalizedOnuRecord::persistenceAttributes($this->vendorKey(), $payload, $now)
            );
        }
    }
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
            $olt->update(['status' => 'online', 'total_onus_count' => $plan['total_onus'], 'online_onus_count' => $plan['online_onus'], 'offline_onus_count' => $plan['offline_onus'], 'uptime' => $plan['uptime'] ?? $olt->uptime, 'last_sync_at' => $now, 'last_error' => null]);
            \App\Models\TenantOltSyncRun::create(['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'operation_uuid' => (string) \Illuminate\Support\Str::uuid(), 'trigger' => 'manual', 'status' => 'completed', 'source' => $this->vendorKey(), 'inventory_complete' => true, 'onus_seen' => $plan['total_onus'], 'onus_online' => $plan['online_onus'], 'started_at' => $now, 'completed_at' => $now]);
            return ['success' => true, 'message' => __('ONU operation completed.'), 'total_onus' => $plan['total_onus'], 'online_onus' => $plan['online_onus'], 'offline_onus' => $plan['offline_onus'], 'synced_count' => count($ids)];
        });
    }
    public function compareSyncSummary(array $legacy, array $parallel): array { $d = []; foreach (['total_onus', 'online_onus', 'offline_onus', 'success'] as $f) if (($legacy[$f] ?? null) !== ($parallel[$f] ?? null)) $d[$f] = ['legacy' => $legacy[$f] ?? null, 'parallel' => $parallel[$f] ?? null]; return ['matches' => $d === [], 'differences' => $d]; }
    public function normalizeOnu(array $raw, array $defaults = []): array { return NormalizedOnuRecord::from($raw, $this->vendorKey(), $defaults); }
    public function capabilities(): array { return ['configure' => ['vlan_id', 'vlan_mode', 'lan1_state'], 'reboot' => true, 'factory_reset' => true]; }
    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array { return $this->api->configureOnu($olt, $onu, $payload); }
}
