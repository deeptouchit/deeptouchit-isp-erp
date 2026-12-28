<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Services\Network\OltApiService;
use Illuminate\Support\Facades\DB;

class HsgqDriver implements OltDriverContract
{
    public function __construct(protected OltApiService $api) {}

    public function vendorKey(): string { return 'hsgq'; }

    /**
     * HSGQ transport boundary. Endpoint allow-listing and HTTP mechanics stay
     * in OltApiService during the migration; HSGQ callers use this method so
     * the transport can be moved without changing sync orchestration again.
     */
    public function request(string $ip, int $port, string $username, string $password, string $endpoint): ?array
    {
        return $this->api->getHsgqEndpoint($ip, $port, $username, $password, $endpoint);
    }

    /** @return array<string, mixed> */
    public function parseSystemInfo(?array $response): array
    {
        $data = is_array($response['data'] ?? null) ? $response['data'] : [];

        return [
            'vendor' => $data['vendor'] ?? 'HSGQ',
            'model' => $data['product_name'] ?? ($data['board_type'] ?? 'HSGQ EPON/GPON OLT'),
            'pon_ports' => (int) ($data['ponports'] ?? 0),
            'hardware_version' => $data['hw_ver'] ?? ($data['board_type'] ?? null),
            'firmware_version' => $data['fw_ver'] ?? null,
            'mac_address' => $data['macaddr'] ?? ($data['system_mac'] ?? null),
            'uptime_seconds' => isset($data['running_time']) ? (int) $data['running_time'] : null,
        ];
    }

    /** @return array{online: int, total: int} */
    public function parsePonSummary(?array $response): array
    {
        $rows = is_array($response['data'] ?? null) ? $response['data'] : [];
        $online = 0;
        $total = 0;

        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $online += (int) ($row['online'] ?? 0);
            $total += (int) ($row['online'] ?? 0) + (int) ($row['offline'] ?? 0);
        }

        return ['online' => $online, 'total' => $total];
    }

    /** @return array<string, array<string, mixed>> */
    public function indexStateRows(?array $response): array
    {
        $rows = is_array($response['data'] ?? null) ? $response['data'] : [];
        $indexed = [];

        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $port = $row['port_id'] ?? ($row['pon_id'] ?? ($row['pon'] ?? ($row['PON'] ?? ($row['port'] ?? ($row['pon_port'] ?? null)))));
            $onu = $row['onu_id'] ?? ($row['ONU_ID'] ?? ($row['onu'] ?? ($row['ONU'] ?? ($row['onu_index'] ?? ($row['onu_no'] ?? null)))));
            if ($port !== null && $onu !== null) {
                $indexed[((int) $port) . ':' . ((int) $onu)] = $row;
            }
        }

        return $indexed;
    }

    /**
     * Collect the complete read-only HSGQ input snapshot for the parallel
     * driver. This deliberately performs no database writes.
     *
     * @return array{system: ?array, pon: ?array, inventory: ?array, state: ?array, learned_mac: array}
     */
    public function collectSnapshot(TenantOlt $olt): array
    {
        $ip = (string) $olt->ip_address;
        $port = (int) ($olt->web_port ?: 80);
        $username = (string) ($olt->web_username ?? '');
        $password = (string) ($olt->decrypted_web_password ?? '');

        // A browser login can invalidate the cached X-Token. Refresh once at
        // the start of a shadow/sync snapshot so all read-only requests share
        // a current HSGQ session.
        $this->api->getToken($ip, $port, $username, $password, true);

        $system = $this->request($ip, $port, $username, $password, 'board?info=system');
        $cpu = $this->request($ip, $port, $username, $password, 'board?info=cpu');
        $clock = $this->request($ip, $port, $username, $password, 'time?form=info');
        $pon = $this->request($ip, $port, $username, $password, 'board?info=pon');
        $inventory = $this->request($ip, $port, $username, $password, 'onumgmt?form=base-info');
        $uiTable = $this->request($ip, $port, $username, $password, 'onutable');
        if (is_array($uiTable['data'] ?? null) && $uiTable['data'] !== []) {
            $inventory = $uiTable;
        }
        $state = $this->request($ip, $port, $username, $password, 'onu_allow_list?t=' . now()->timestamp);
        $portRows = [];
        foreach (($pon['data'] ?? []) as $ponRow) {
            if (!is_array($ponRow)) continue;
            $portId = (int) ($ponRow['port_id'] ?? ($ponRow['pon_id'] ?? 0));
            if ($portId < 1) continue;
            $portResponse = $this->request($ip, $port, $username, $password, 'onu_allow_list?port_id='.$portId.'&t='.now()->timestamp);
            if (is_array($portResponse['data'] ?? null)) {
                $portRows = array_merge($portRows, $portResponse['data']);
            }
        }
        if ($portRows !== []) {
            $state = ['data' => $portRows];
        }
        if (is_array($uiTable['data'] ?? null) && $uiTable['data'] !== []) {
            $state = $uiTable;
        }
        $learned = $this->request($ip, $port, $username, $password, 'pon_mac_table?t=' . round(microtime(true) * 1000));

        $learnedRows = is_array($learned['data'] ?? null) ? $learned['data'] : [];
        if ($learnedRows === []) {
            $learned = $this->request($ip, $port, $username, $password, 'sw_mac_table');
            $learnedRows = is_array($learned['data'] ?? null) ? $learned['data'] : [];
        }

        return [
            'system' => $system,
            'cpu' => $cpu,
            'clock' => $clock,
            'pon' => $pon,
            'inventory' => $inventory,
            'state' => $state,
            'table_authoritative' => is_array($uiTable['data'] ?? null) && $uiTable['data'] !== [],
            'learned_mac' => $this->parseLearnedMacRows($learnedRows),
        ];
    }

    /**
     * Build a write-free normalized persistence plan from a read-only snapshot.
     * The common orchestrator may later apply this plan transactionally.
     *
     * @return array{success: bool, inventory_complete: bool, total_onus: int, online_onus: int, offline_onus: int, onus: array<int, array<string, mixed>>}
     */
    public function buildSyncPlan(TenantOlt $olt, array $snapshot): array
    {
        $inventory = is_array($snapshot['inventory']['data'] ?? null) ? $snapshot['inventory']['data'] : null;
        if ($inventory === [] && is_array($snapshot['state']['data'] ?? null) && $snapshot['state']['data'] !== []) {
            $inventory = $snapshot['state']['data'];
        }
        $stateRows = $this->indexStateRows($snapshot['state'] ?? null);
        $ponSummary = $this->parsePonSummary($snapshot['pon'] ?? null);
        $learned = is_array($snapshot['learned_mac'] ?? null) ? $snapshot['learned_mac'] : [];
        $inventoryComplete = is_array($inventory) && is_array($snapshot['state']['data'] ?? null);
        $onus = [];
        $online = 0;

        foreach ($inventory ?? [] as $raw) {
            if (!is_array($raw)) continue;
            $portId = (int) ($raw['port_id'] ?? ($raw['pon_id'] ?? ($raw['pon'] ?? ($raw['PON'] ?? 1))));
            $ponPort = "0/{$portId}";
            $normalized = $this->normalizeOnu($raw, ['pon_port' => $ponPort]);
            $onuId = (int) $normalized['onu_id'];
            if ($onuId < 1) continue;

            $state = $stateRows[$portId . ':' . $onuId] ?? (count($stateRows) === 1 ? reset($stateRows) : []);
            $rawStatus = $state['status'] ?? ($state['Status'] ?? ($state['state'] ?? ($state['RunningState'] ?? ($state['running_state'] ?? ($state['online_status'] ?? ($state['is_online'] ?? ($state['online'] ?? null)))))));
            $status = $this->statusFromValue($rawStatus);
            if ($status === 'unknown') {
                $status = $this->statusFromValue($raw['status'] ?? ($raw['state'] ?? ($raw['online'] ?? null)));
            }
            if ($status === 'unknown' && $ponSummary['online'] > 0 && !empty($snapshot['state']['data'])) {
                $status = 'online';
            }
            if ($status === 'online') $online++;

            $key = "{$ponPort}:{$onuId}";
            $learnedRow = $learned[$key] ?? [];
            $rx = $state['receive_power'] ?? $state['RxPower'] ?? $state['rx_power'] ?? $state['rx_power_dbm'] ?? null;
            $rx ??= $raw['receive_power'] ?? $raw['RxPower'] ?? $raw['rx_power'] ?? $raw['rx_power_dbm'] ?? null;
            $distance = $state['distance'] ?? $state['Distance'] ?? $state['distance_m'] ?? null;
            $distance ??= $raw['distance'] ?? $raw['Distance'] ?? $raw['distance_m'] ?? null;
            $onus[] = [
                'tenant_id' => $olt->tenant_id,
                'olt_id' => $olt->id,
                'pon_port' => $ponPort,
                'onu_id' => $onuId,
                'name' => $normalized['name'] ?: "ONU {$key}",
                'mac_address' => $normalized['mac_address'],
                'router_mac' => $learnedRow['router_mac'] ?? null,
                'router_mac_source' => !empty($learnedRow['router_mac']) ? 'olt_fdb' : 'not_observed',
                'vlan_id' => $learnedRow['vlan_id'] ?? null,
                'vendor' => $raw['vendor'] ?? 'HSGQ',
                'model' => $raw['extmodel'] ?? ($raw['sn_model'] ?? null),
                'status' => $status,
                'running_state' => $status === 'online' ? 1 : 0,
                'rx_power_dbm' => $this->numberFromValue($rx),
                'optical_observed_at' => ($rx !== null || $distance !== null) ? now() : null,
                'distance_m' => $this->integerFromValue($distance),
            ];
        }

        $tableAuthoritative = (bool) ($snapshot['table_authoritative'] ?? false);
        $total = $tableAuthoritative ? count($onus) : ($ponSummary['total'] ?: count($onus));
        $online = $tableAuthoritative ? count(array_filter($onus, fn ($onu) => ($onu['status'] ?? '') === 'online')) : ($ponSummary['online'] ?: $online);

        return [
            'success' => $inventoryComplete,
            'inventory_complete' => $inventoryComplete,
            'total_onus' => $total,
            'online_onus' => $online,
            'offline_onus' => max(0, $total - $online),
            'onus' => $onus,
            'system' => $snapshot['system']['data'] ?? [],
            'cpu' => $snapshot['cpu']['data'] ?? [],
            'uptime' => $snapshot['clock']['data']['uptime'] ?? [],
        ];
    }

    /**
     * Compare only stable sync facts. This is intentionally side-effect free
     * so the legacy production sync can remain the source of truth.
     *
     * @return array{matches: bool, differences: array<string, array{legacy: mixed, parallel: mixed}>}
     */
    public function compareSyncSummary(array $legacy, array $parallel): array
    {
        $fields = ['total_onus', 'online_onus', 'offline_onus', 'success'];
        $differences = [];

        foreach ($fields as $field) {
            $old = $legacy[$field] ?? null;
            $new = $parallel[$field] ?? null;
            if ($old !== $new) {
                $differences[$field] = ['legacy' => $old, 'parallel' => $new];
            }
        }

        return ['matches' => $differences === [], 'differences' => $differences];
    }

    /** @return array{matches: bool, differences: array<int, array<string, mixed>>} */
    public function compareOnuRecords(array $legacyOnus, array $parallelOnus): array
    {
        $index = static function (array $rows): array {
            $result = [];
            foreach ($rows as $row) {
                if (!is_array($row)) continue;
                $key = ($row['pon_port'] ?? '') . ':' . (int) ($row['onu_id'] ?? 0);
                if ($key !== ':0') $result[$key] = $row;
            }
            return $result;
        };

        $old = $index($legacyOnus);
        $new = $index($parallelOnus);
        $differences = [];

        foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $key) {
            $fields = ['status', 'rx_power_dbm', 'distance_m', 'router_mac'];
            foreach ($fields as $field) {
                $legacyValue = $old[$key][$field] ?? null;
                $parallelValue = $new[$key][$field] ?? null;
                if ((string) $legacyValue !== (string) $parallelValue) {
                    $differences[] = [
                        'identity' => $key,
                        'field' => $field,
                        'legacy' => $legacyValue,
                        'parallel' => $parallelValue,
                    ];
                }
            }
        }

        return ['matches' => $differences === [], 'differences' => $differences];
    }

    private function statusFromValue(mixed $value): string
    {
        if (is_bool($value) || is_numeric($value)) return (int) $value === 1 ? 'online' : 'offline';
        $value = strtolower(str_replace(['_', '-'], ' ', trim((string) $value)));
        if (in_array($value, ['online', 'up', 'active', 'authorized', 'working', 'ok', 'run', 'running'], true) || str_contains($value, 'online')) return 'online';
        if (in_array($value, ['offline', 'down', 'inactive', 'unauthorized', 'los', 'registered', 'initial'], true) || str_contains($value, 'offline') || str_contains($value, 'los')) return 'offline';
        return 'unknown';
    }

    private function numberFromValue(mixed $value): ?float
    {
        if (is_numeric($value)) return (float) $value;
        return preg_match('/-?\d+(?:\.\d+)?/', (string) $value, $match) ? (float) $match[0] : null;
    }

    private function integerFromValue(mixed $value): ?int
    {
        if (is_numeric($value)) return (int) $value;
        return preg_match('/\d+/', (string) $value, $match) ? (int) $match[0] : null;
    }

    public function supports(TenantOlt $olt): bool
    {
        return str_contains(strtolower((string) $olt->vendor), 'hsgq');
    }

    public function syncOnus(TenantOlt $olt): array
    {
        $snapshot = $this->collectSnapshot($olt);
        $plan = $this->buildSyncPlan($olt, $snapshot);

        if (!$plan['success']) {
            foreach ($plan['onus'] as $payload) TenantOnu::updateOrCreate(['olt_id' => $payload['olt_id'], 'pon_port' => $payload['pon_port'], 'onu_id' => $payload['onu_id']], $payload + NormalizedOnuRecord::provenance($this->vendorKey(), $payload) + ['control_flag' => 1]);
            return [
                'success' => false,
                'message' => __('HSGQ ONU inventory response was incomplete; existing inventory was preserved.'),
                'total_onus' => $plan['total_onus'],
                'online_onus' => $plan['online_onus'],
                'offline_onus' => $plan['offline_onus'],
                'synced_count' => 0,
            ];
        }

        return $this->persistSyncPlan($olt, $plan);
    }

    /**
     * Apply a verified HSGQ plan atomically. This method is not wired to the
     * existing production jobs until shadow comparison is accepted.
     */
    public function persistSyncPlan(TenantOlt $olt, array $plan): array
    {
        return DB::transaction(function () use ($olt, $plan): array {
            $savedIds = [];

            foreach ($plan['onus'] as $payload) {
                $saved = TenantOnu::updateOrCreate(
                    ['olt_id' => $olt->id, 'pon_port' => $payload['pon_port'], 'onu_id' => $payload['onu_id']],
                    $payload + NormalizedOnuRecord::provenance($this->vendorKey(), $payload) + ['control_flag' => 1, 'last_online_at' => $payload['status'] === 'online' ? now() : null]
                );
                $savedIds[] = $saved->id;
            }

            if (!empty($savedIds)) {
                TenantOnu::where('olt_id', $olt->id)->whereNotIn('id', $savedIds)->delete();
            }

            $olt->update([
                'status' => 'online',
                'total_onus_count' => $plan['total_onus'],
                'online_onus_count' => $plan['online_onus'],
                'offline_onus_count' => $plan['offline_onus'],
                'last_sync_at' => now(),
                'last_error' => null,
            ]);
            $uptime = $plan['uptime'] ?? [];
            $memory = $plan['cpu']['memory_usage'] ?? null;
            $olt->update(array_filter(['vendor' => $plan['system']['vendor'] ?? null, 'model' => $plan['system']['product_name'] ?? null, 'serial_number' => $plan['system']['sn'] ?? null, 'hardware_version' => $plan['system']['hw_ver'] ?? null, 'firmware_version' => $plan['system']['fw_ver'] ?? null, 'mac_address' => $plan['system']['macaddr'] ?? null, 'cpu_load' => $plan['cpu']['cpu_usage'] ?? null, 'memory_usage' => $memory, 'uptime' => is_array($uptime) ? (($uptime[0] ?? 0).' days '.($uptime[1] ?? 0).' hours '.($uptime[2] ?? 0).' minutes '.($uptime[3] ?? 0).' seconds') : $uptime], fn ($v) => $v !== null && $v !== ''));
            \App\Models\TenantOltSyncRun::create(['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'operation_uuid' => (string) \Illuminate\Support\Str::uuid(), 'trigger' => 'manual', 'status' => 'completed', 'source' => 'hsgq', 'inventory_complete' => true, 'onus_seen' => $plan['total_onus'], 'onus_online' => $plan['online_onus'], 'started_at' => now(), 'completed_at' => now()]);

            return [
                'success' => true,
                'message' => __('ONU operation completed.'),
                'total_onus' => $plan['total_onus'],
                'online_onus' => $plan['online_onus'],
                'offline_onus' => $plan['offline_onus'],
                'synced_count' => count($savedIds),
            ];
        });
    }

    public function normalizeOnu(array $raw, array $defaults = []): array
    {
        return NormalizedOnuRecord::from($raw, $this->vendorKey(), $defaults);
    }

    /**
     * Normalize HSGQ learned-MAC rows into the stable ONU lookup key used by
     * the sync layer. The endpoint-specific request remains in OltApiService
     * until the transport extraction is completed.
     *
     * @return array<string, array{router_mac: string, vlan_id: int}>
     */
    public function parseLearnedMacRows(array $rows): array
    {
        $learned = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $ponId = (int) ($row['port_id'] ?? ($row['pon_id'] ?? ($row['pon'] ?? ($row['port'] ?? ($row['PON'] ?? 0)))));
            $onuId = (int) ($row['onu_id'] ?? ($row['onu'] ?? ($row['onu_index'] ?? ($row['ONU'] ?? ($row['ONU_ID'] ?? 0)))));
            $mac = $row['macaddr'] ?? ($row['mac_address'] ?? ($row['mac'] ?? ($row['Mac']
                ?? ($row['MacAddress'] ?? ($row['MacAddr'] ?? ($row['learned_mac'] ?? null))))));

            if ($ponId < 1 || $onuId < 1 || empty($mac)) {
                continue;
            }

            $normalized = $this->normalizeOnu([
                'router_mac' => $mac,
            ]);
            if (empty($normalized['router_mac'])) {
                continue;
            }

            $learned["0/{$ponId}:{$onuId}"] = [
                'router_mac' => $normalized['router_mac'],
                'vlan_id' => (int) ($row['vlan_id'] ?? 1),
            ];
        }

        return $learned;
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
