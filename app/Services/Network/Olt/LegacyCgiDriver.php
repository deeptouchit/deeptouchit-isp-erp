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
    public function collectSnapshot(TenantOlt $olt): array
    {
        $ts = round(microtime(true) * 1000);
        $inventory = $this->request($olt, "index.php?page=bpon&isajax=1&tab=onulist&runtab=1&random={$ts}");
        $mac = $this->request($olt, "index.php?page=bpon&isajax=1&tab=onumaclist&runtab=1&random={$ts}");
        $baseInfo = $this->request($olt, "index.php?page=main&isajax=1&tab=gene&runtab=1&random={$ts}");

        $details = [];
        foreach ($this->parseInventory($inventory) as $row) {
            if ($row['status'] !== 'online') {
                continue;
            }
            $ponParts = explode('/', $row['pon_port']);
            $ponNum = (int) end($ponParts);
            if ($ponNum < 1 || $row['onu_id'] < 1) {
                continue;
            }
            $key = "{$row['pon_port']}:{$row['onu_id']}";
            $details[$key] = $this->request(
                $olt,
                "index.php?page=onu&isajax=1&tab=gene&id={$ponNum}&oid={$row['onu_id']}&runtab=1"
            );
        }

        return [
            'inventory' => $inventory,
            'mac' => $mac,
            'base_info' => $baseInfo,
            'details' => $details,
        ];
    }

    /**
     * Convert Legacy CGI raw 0.1 µW optical register value into dBm.
     * Matches the OLT firmware formula: 10 * log10(raw) - 40.
     */
    private function rawPowerToDbm(mixed $raw): ?float
    {
        $value = trim((string) $raw);
        if ($value === '' || !is_numeric($value)) {
            return null;
        }
        $floatVal = (float) $value;
        if ($floatVal <= 0) {
            return null;
        }
        // Values already formatted as negative dBm pass through directly.
        if ($floatVal < 0) {
            return round($floatVal, 2);
        }
        return round((10 * log10($floatVal)) - 40, 2);
    }

    private function cleanMetaValue(mixed $value): ?string
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '' || in_array($trimmed, ['0', '*', '--', '-', '>', 'N/A'], true)) {
            return null;
        }
        return $trimmed;
    }

    public function parseInventory(?string $html): array
    {
        $rows = [];
        if (!$html || !preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $html, $trMatches)) {
            return $rows;
        }

        foreach ($trMatches[1] as $trContent) {
            if (!preg_match_all('/<td[^>]*>(.*?)<\/td>/is', $trContent, $tdMatches)) {
                continue;
            }
            $cells = array_map(
                static fn (string $v): string => trim(strip_tags(html_entity_decode($v, ENT_QUOTES | ENT_HTML5))),
                $tdMatches[1]
            );
            if (count($cells) < 3) {
                continue;
            }
            if (!preg_match('/EPON0\/(\d+):(\d+)/i', $cells[0], $idMatch)) {
                continue;
            }

            $statusText = strtolower($cells[1] ?? '');
            $mac = null;
            if (isset($cells[2]) && preg_match('/(?:[0-9a-f]{2}[:-]){5}[0-9a-f]{2}/i', $cells[2], $macMatch)) {
                $mac = strtoupper(str_replace('-', ':', $macMatch[0]));
            }

            $rows[] = [
                'pon_port' => "0/{$idMatch[1]}",
                'onu_id' => (int) $idMatch[2],
                'status' => str_contains($statusText, 'online') ? 'online' : 'offline',
                'mac_address' => $mac,
                'model' => $this->cleanMetaValue($cells[3] ?? null),
                'hardware_version' => $this->cleanMetaValue($cells[4] ?? null),
                'software_version' => $this->cleanMetaValue($cells[5] ?? null),
                'rx_power_dbm' => $this->rawPowerToDbm($cells[6] ?? null),
                'tx_power_dbm' => $this->rawPowerToDbm($cells[7] ?? null),
            ];
        }

        return $rows;
    }

    /**
     * Parse global `tab=onumaclist` HTML into PON:ONU => router_mac / vlan_id.
     *
     * @return array<string, array{router_mac: string, vlan_id: int|null}>
     */
    public function parseMacTable(?string $html): array
    {
        $map = [];
        if (!$html || !preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $html, $trMatches)) {
            return $map;
        }

        foreach ($trMatches[1] as $trContent) {
            if (!preg_match_all('/<td[^>]*>(.*?)<\/td>/is', $trContent, $tdMatches)) {
                continue;
            }
            $cells = array_map(
                static fn (string $v): string => trim(strip_tags(html_entity_decode($v, ENT_QUOTES | ENT_HTML5))),
                $tdMatches[1]
            );
            if (count($cells) < 3) {
                continue;
            }
            if (!preg_match('/EPON0\/(\d+):(\d+)/i', $cells[1], $idMatch)) {
                continue;
            }
            if (!preg_match('/(?:[0-9a-f]{2}[:-]){5}[0-9a-f]{2}/i', $cells[2], $macMatch)) {
                continue;
            }

            $key = "0/{$idMatch[1]}:" . (int) $idMatch[2];
            $routerMac = strtoupper(str_replace('-', ':', $macMatch[0]));
            $vlanId = (isset($cells[3]) && is_numeric($cells[3]) && (int) $cells[3] > 0) ? (int) $cells[3] : null;
            $map[$key] = ['router_mac' => $routerMac, 'vlan_id' => $vlanId];
        }

        return $map;
    }

    /**
     * Parse per-ONU `tab=gene` detail HTML for LinkRangeValue(m) and onu_name.
     *
     * @return array{distance_m: int|null, name: string|null}
     */
    public function parseBaseInfoDetail(?string $html): array
    {
        if (!$html) {
            return ['distance_m' => null, 'name' => null];
        }

        $distance = null;
        $plain = strip_tags(html_entity_decode($html, ENT_QUOTES | ENT_HTML5));
        if (preg_match('/LinkRangeValue\s*\(m\)\s*:\s*(\d+)/i', $plain, $distMatch)) {
            $parsed = (int) $distMatch[1];
            $distance = $parsed >= 0 ? $parsed : null;
        }

        $name = null;
        if (preg_match('/name=["\']onu_name["\'][^>]*value=["\']([^"\']*)["\']/i', $html, $nameMatch)) {
            $trimmed = trim(html_entity_decode($nameMatch[1], ENT_QUOTES | ENT_HTML5));
            $name = $trimmed !== '' ? $trimmed : null;
        }

        return ['distance_m' => $distance, 'name' => $name];
    }

    public function buildSyncPlan(TenantOlt $olt, array $snapshot): array
    {
        $rows = $this->parseInventory($snapshot['inventory'] ?? null);
        $macTable = $this->parseMacTable($snapshot['mac'] ?? null);
        $detailsMap = is_array($snapshot['details'] ?? null) ? $snapshot['details'] : [];
        $complete = ($snapshot['inventory'] ?? null) !== null;

        $onus = [];
        foreach ($rows as $row) {
            $key = "{$row['pon_port']}:{$row['onu_id']}";
            $detail = $this->parseBaseInfoDetail($detailsMap[$key] ?? null);
            $learned = $macTable[$key] ?? null;

            $onus[] = [
                'tenant_id' => $olt->tenant_id,
                'olt_id' => $olt->id,
                'pon_port' => $row['pon_port'],
                'onu_id' => $row['onu_id'],
                'name' => $detail['name'] ?: "ONU {$key}",
                'mac_address' => $row['mac_address'],
                'router_mac' => $learned['router_mac'] ?? null,
                'router_mac_source' => $learned ? 'olt_fdb' : 'not_observed',
                'vlan_id' => $learned['vlan_id'] ?? null,
                'vendor' => 'Legacy CGI',
                'model' => $row['model'],
                'hardware_version' => $row['hardware_version'],
                'software_version' => $row['software_version'],
                'status' => $row['status'],
                'running_state' => $row['status'] === 'online' ? 1 : 0,
                'rx_power_dbm' => $row['rx_power_dbm'],
                'tx_power_dbm' => $row['tx_power_dbm'],
                'distance_m' => $detail['distance_m'],
            ];
        }

        $online = count(array_filter($onus, fn ($o) => $o['status'] === 'online'));
        $baseInfo = strip_tags((string) ($snapshot['base_info'] ?? ''));
        preg_match('/Operating\s+Times\s*:\s*(\d+\s+days?\s+\d+\s+hours?\s+\d+\s+minutes?\s+\d+\s+seconds?)/i', $baseInfo, $match);

        return [
            'success' => $complete,
            'inventory_complete' => $complete,
            'total_onus' => count($onus),
            'online_onus' => $online,
            'offline_onus' => count($onus) - $online,
            'onus' => $onus,
            'uptime' => $match[1] ?? null,
        ];
    }

    public function syncOnus(TenantOlt $olt): array { $plan = $this->buildSyncPlan($olt, $this->collectSnapshot($olt)); if (!$plan['success']) return ['success' => false, 'message' => __('Legacy CGI ONU inventory response was incomplete; existing inventory was preserved.'), 'synced_count' => 0]; return $this->persistSyncPlan($olt, $plan); }

    public function persistSyncPlan(TenantOlt $olt, array $plan): array
    {
        return DB::transaction(function () use ($olt, $plan) {
            $ids = [];
            $now = now();
            foreach ($plan['onus'] as $payload) {
                $extra = [
                    'control_flag' => 1,
                    'last_sync_at' => $now,
                    'last_seen_at' => $now,
                    'last_online_at' => $payload['status'] === 'online' ? $now : null,
                ];
                if (!empty($payload['router_mac'])) {
                    $extra['router_mac_observed_at'] = $now;
                }
                if ($payload['rx_power_dbm'] !== null || $payload['tx_power_dbm'] !== null || $payload['distance_m'] !== null) {
                    $extra['optical_observed_at'] = $now;
                }

                $saved = TenantOnu::updateOrCreate(
                    ['olt_id' => $olt->id, 'pon_port' => $payload['pon_port'], 'onu_id' => $payload['onu_id']],
                    $payload + NormalizedOnuRecord::provenance($this->vendorKey(), $payload) + $extra
                );
                $ids[] = $saved->id;
            }
            if ($ids) {
                TenantOnu::where('olt_id', $olt->id)->whereNotIn('id', $ids)->delete();
            }
            $olt->update([
                'status' => 'online',
                'total_onus_count' => $plan['total_onus'],
                'online_onus_count' => $plan['online_onus'],
                'offline_onus_count' => $plan['offline_onus'],
                'uptime' => $plan['uptime'] ?? $olt->uptime,
                'last_sync_at' => $now,
                'last_error' => null,
            ]);

            return [
                'success' => true,
                'message' => __('ONU operation completed.'),
                'total_onus' => $plan['total_onus'],
                'online_onus' => $plan['online_onus'],
                'offline_onus' => $plan['offline_onus'],
                'synced_count' => count($ids),
            ];
        });
    }
    public function normalizeOnu(array $raw, array $defaults = []): array { return NormalizedOnuRecord::from($raw, $this->vendorKey(), $defaults); }
    public function capabilities(): array { return ['configure' => [], 'reboot' => false, 'factory_reset' => false]; }
    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array { return $this->api->configureOnu($olt, $onu, $payload); }
}
