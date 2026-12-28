<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\TenantOltSyncRun;
use App\Models\TenantOnu;
use App\Services\Network\OltApiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Read-only adapter for the ECOM CGI-over-HTTPS interface used by OLT 6. */
class EcomCgiHttpsDriver implements OltDriverContract
{
    public function __construct(protected OltApiService $api) {}

    public function vendorKey(): string { return 'ecom_cgi_https'; }

    public function supports(TenantOlt $olt): bool
    {
        return (int) ($olt->web_port ?: 0) === 1234 && str_contains(strtolower((string) $olt->model), 'e1208');
    }

    public function request(TenantOlt $olt, string $path, ?array &$cookies = null): ?string
    {
        $ip = preg_replace('/:\\d+$/', '', (string) $olt->ip_address);
        $base = 'https://'.$ip.':'.(int) ($olt->web_port ?: 1234);
        $cookies ??= [];
        $response = Http::withoutVerifying()->timeout(12)->withHeaders(['User-Agent' => 'Mozilla/5.0'])->withCookies($cookies, $ip)->get($base.'/cgi/'.$path);
        if ($response->status() === 302 || $response->status() === 301) return null;
        return $response->successful() ? $response->body() : null;
    }

    protected function postRequest(TenantOlt $olt, string $path, array &$cookies): ?string
    {
        $ip = preg_replace('/:\d+$/', '', (string) $olt->ip_address);
        $base = 'https://'.$ip.':'.(int) ($olt->web_port ?: 1234);
        $response = Http::withoutVerifying()->timeout(12)->withHeaders(['User-Agent' => 'Mozilla/5.0'])->withCookies($cookies, $ip)->post($base.'/cgi/'.$path, []);
        return $response->successful() ? $response->body() : null;
    }

    protected function login(TenantOlt $olt, array &$cookies): bool
    {
        $ip = preg_replace('/:\\d+$/', '', (string) $olt->ip_address);
        $base = 'https://'.$ip.':'.(int) ($olt->web_port ?: 1234);
        $response = Http::withoutVerifying()->timeout(12)->withHeaders(['User-Agent' => 'Mozilla/5.0'])->asForm()->post($base.'/cgi/login.php', [
            'username' => base64_encode((string) $olt->web_username),
            'passwd' => base64_encode((string) $olt->decrypted_web_password),
            'language' => 'en',
        ]);
        foreach ($response->cookies()->toArray() as $cookie) $cookies[$cookie['Name']] = $cookie['Value'];
        return $response->successful();
    }

    public function parseDeviceInfo(?string $html): array
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $html)));
        preg_match('/OLT Exit Version:\s*([^\s]+)/i', $text, $firmware);
        preg_match('/FD1108S/i', (string) $html, $board);
        return ['firmware_version' => $firmware[1] ?? null, 'hardware_version' => null, 'vendor' => null, 'model' => null, 'board_identifier' => $board[0] ?? null];
    }

    public function parseBaseInfo(?string $html): array
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $html)));
        $value = static function (string $label) use ($text): ?string {
            $pattern = '/'.preg_quote($label, '/').'\s*:?\s*(.+?)(?=\s+(?:Device Type|Host Name|Software Version|Hardware Version|Device SN|Inband Mac Address|Outband Mac Address|Outbound Mac Address|Vendor Name|CPU Utilization|Total memory|Free memory|Temperature|Running Time)\s*:|$)/i';
            return preg_match($pattern, $text, $match) ? trim($match[1]) : null;
        };

        $temperature = $value('Temperature');
        if ($temperature !== null && preg_match('/-?\d+(?:\.\d+)?/', $temperature, $temperatureMatch)) $temperature = $temperatureMatch[0].'°C';

        return [
            'device_type' => $value('Device Type'),
            'vendor_name' => $value('Vendor Name'),
            'software_version' => $value('Software Version'),
            'hardware_version' => $value('Hardware Version'),
            'serial_number' => $value('Device SN'),
            'inband_mac' => $value('Inband Mac Address'),
            'outband_mac' => $value('Outband Mac Address') ?: $value('Outbound Mac Address'),
            'cpu_utilization' => $value('CPU Utilization'),
            'total_memory' => $value('Total memory'),
            'free_memory' => $value('Free memory'),
            'temperature' => $temperature,
            'uptime' => $value('Running Time'),
        ];
    }

    public function parseTopology(?string $html): array
    {
        $rows = [];
        if (!$html) return $rows;
        preg_match_all('/PON([0-9\/]+)\s+ONU(\d+)\[([0-9A-F:]{17})\]/i', strip_tags($html), $matches, PREG_SET_ORDER);
        foreach ($matches as $match) $rows[] = ['pon_port' => trim($match[1]), 'onu_id' => (int) $match[2], 'mac_address' => strtoupper($match[3]), 'status' => null, 'rx_power_dbm' => null, 'tx_power_dbm' => null, 'distance_m' => null];
        return $rows;
    }

    public function parseOnuInfoTable(?string $html): array
    {
        $rows = [];
        preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', (string) $html, $matches);
        foreach ($matches[1] as $rowHtml) {
            preg_match_all('/<td[^>]*>(.*?)<\/td>/is', $rowHtml, $cells);
            $values = array_values(array_filter(array_map(static fn ($cell) => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($cell)))), $cells[1] ?? []), static fn ($v) => $v !== ''));
            $joined = $values ? implode(' ', $values) : trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($rowHtml))));
            if (!preg_match('/(PON[0-9\/]+)\s+([0-9]+).*?([0-9A-F]{2}(?::[0-9A-F]{2}){5})/i', $joined, $identity)) continue;
            preg_match('/id=["\'](\d+)_onudesc["\']/i', $rowHtml, $internal);
            $status = null;
            if (preg_match('/<(?:td|div)[^>]*(?:id|class)=["\'][^"\']*_onustatus[^"\']*["\'][^>]*>(.*?)<\/(?:td|div)>/is', $rowHtml, $statusMatch)) {
                $statusText = strtolower(trim(strip_tags($statusMatch[1])));
                $status = in_array($statusText, ['up', 'online'], true) ? 'online' : (in_array($statusText, ['down', 'offline'], true) ? 'offline' : null);
            }
            $distance = null;
            if (preg_match('/(\d+)\s*(?:m|meter)/i', $joined, $distanceMatch)) $distance = (int) $distanceMatch[1];
            $rows[] = ['internal_id' => $internal[1] ?? null, 'pon_port' => preg_replace('/^PON/i', '', strtoupper($identity[1])), 'onu_id' => (int) $identity[2], 'mac_address' => strtoupper($identity[3]), 'status' => $status, 'distance_m' => $distance];
        }
        return $rows;
    }

    public function parseAjaxOnuInfo(?string $body): array
    {
        $rows = json_decode((string) $body, true);
        if (!is_array($rows)) return [];
        $parsed = [];
        foreach ($rows as $row) {
            if (!is_array($row) || empty($row[1])) continue;
            $parsed[(string) $row[1]] = ['description' => $row[2] ?? null, 'model' => $row[26] ?? null, 'vendor' => $row[25] ?? null, 'software_version' => $row[13] ?? null, 'hardware_version' => $row[27] ?? null, 'distance_m' => isset($row[15]) ? (int) filter_var($row[15], FILTER_SANITIZE_NUMBER_INT) : null, 'registration_duration' => isset($row[18]) ? (int) filter_var($row[18], FILTER_SANITIZE_NUMBER_INT) : null];
        }
        return $parsed;
    }

    public function parseAjaxCapabilities(?string $body): array
    {
        $rows = json_decode((string) $body, true); $parsed = [];
        foreach ((array) $rows as $row) if (is_array($row) && !empty($row[1])) $parsed[(string) $row[1]] = ['ge_port_count' => (int) ($row[2] ?? 0), 'fe_port_count' => (int) ($row[4] ?? 0)];
        return $parsed;
    }

    public function parseAjaxRegInfo(?string $body): array
    {
        $rows = json_decode((string) $body, true); $parsed = [];
        foreach ((array) $rows as $row) if (is_array($row) && !empty($row[0])) $parsed[(string) $row[0]] = ['offline_reason' => $row[7] ?? null];
        return $parsed;
    }

    public function parseOpticalTable(?string $html, ?string $ponPort = null): array
    {
        $rows = [];
        preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', (string) $html, $matches);
        foreach ($matches[1] as $rowHtml) {
            preg_match_all('/<td[^>]*>(.*?)<\/td>/is', $rowHtml, $cells);
            $values = array_values(array_filter(array_map(static fn ($cell) => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($cell)))), $cells[1] ?? []), static fn ($v) => $v !== ''));
            $joined = implode(' ', $values);
            $identity = [];
            if (!preg_match('/(PON[0-9\/]+)\s+([0-9]+)/i', $joined, $identity)) {
                if ($ponPort === null || !preg_match('/^\d+$/', trim($values[0] ?? ''))) continue;
                $identity = ['', trim($values[0])];
            }
            $numbers = [];
            preg_match_all('/-?\d+(?:\.\d+)?/', $joined, $numberMatches);
            foreach ($numberMatches[0] ?? [] as $number) $numbers[] = (float) $number;
            $rows[] = ['pon_port' => $ponPort ?: preg_replace('/^PON/i', '', strtoupper($identity[1])), 'onu_id' => (int) ($identity[2] ?? $identity[1]), 'rx_power_dbm' => $ponPort ? ($numbers[1] ?? null) : ($numbers[4] ?? null), 'tx_power_dbm' => $ponPort ? ($numbers[2] ?? null) : ($numbers[5] ?? null), 'bias_current_ma' => $ponPort ? ($numbers[3] ?? null) : ($numbers[6] ?? null), 'voltage_v' => $ponPort ? ($numbers[4] ?? null) : ($numbers[7] ?? null), 'temperature_c' => $ponPort ? ($numbers[5] ?? null) : ($numbers[8] ?? null)];
        }
        return $rows;
    }

    public function collectSnapshot(TenantOlt $olt): array
    {
        $cookies = [];
        if (!$this->login($olt, $cookies)) return ['device' => null, 'topology' => null];
        $opticalTables = [];
        for ($port = 1; $port <= (int) ($olt->total_pon_ports ?: 8); $port++) {
            $opticalTables['0/0/'.$port] = $this->request($olt, 'home.php?isajax=1&runtab=1&fun=pon&page=pononuOpticalParameterTable&pageSize=64&portIndex=1.0.'.($port + 12).'&random='.time(), $cookies);
        }

        return [
            'device' => $this->request($olt, 'home.php', $cookies),
            'base_info' => $this->request($olt, 'home.php?fun=system&page=baseInfo&isajax=1&runtab=1', $cookies),
            'onu_mac_table' => $this->request($olt, 'home.php?isajax=1&runtab=1&fun=pon&page=onuMacAddressTable&random='.time(), $cookies),
            'onu_info' => $this->request($olt, 'home.php?isajax=1&runtab=1&fun=pon&page=pononuInfoTable&random='.time(), $cookies),
            'optical' => $this->request($olt, 'home.php?isajax=1&runtab=1&fun=pon&page=pononuOpticalParameterTable&random='.time(), $cookies),
            'optical_tables' => $opticalTables,
            'ajax_onu_info' => $this->postRequest($olt, 'home.php?fun=ajax&function=getonuinfo', $cookies),
            'ajax_capabilities' => $this->postRequest($olt, 'home.php?fun=ajax&function=getonucapabilities', $cookies),
            'ajax_reg_info' => $this->postRequest($olt, 'home.php?fun=ajax&function=getonureginfo', $cookies),
            'topology' => $this->request($olt, 'home.php?isajax=1&page=ponlist', $cookies),
        ];
    }

    public function buildSyncPlan(TenantOlt $olt, array $snapshot): array
    {
        $device = array_merge($this->parseDeviceInfo($snapshot['device'] ?? null), $this->parseBaseInfo($snapshot['base_info'] ?? null));
        $info = collect($this->parseOnuInfoTable($snapshot['onu_info'] ?? null))->keyBy(fn ($row) => $row['pon_port'].'/'.$row['onu_id']);
        $optical = collect($this->parseOpticalTable($snapshot['optical'] ?? null))->keyBy(fn ($row) => $row['pon_port'].'/'.$row['onu_id']);
        foreach (($snapshot['optical_tables'] ?? []) as $ponPort => $html) {
            foreach ($this->parseOpticalTable($html, $ponPort) as $row) $optical->put($ponPort.'/'.$row['onu_id'], $row);
        }
        $ajaxInfo = $this->parseAjaxOnuInfo($snapshot['ajax_onu_info'] ?? null);
        $ajaxCapabilities = $this->parseAjaxCapabilities($snapshot['ajax_capabilities'] ?? null);
        $ajaxReg = $this->parseAjaxRegInfo($snapshot['ajax_reg_info'] ?? null);
        $rows = $info->isNotEmpty() ? $info->values()->all() : $this->parseTopology($snapshot['topology'] ?? null);
        $topology = collect($this->parseTopology($snapshot['topology'] ?? null))->keyBy(fn ($row) => $row['pon_port'].'/'.$row['onu_id']);
        foreach ($rows as &$row) {
            $key = $row['pon_port'].'/'.$row['onu_id'];
            $row = array_merge($topology->get($key, []), $row, $optical->get($key, []), $ajaxInfo[$row['internal_id'] ?? ''] ?? [], $ajaxCapabilities[$row['internal_id'] ?? ''] ?? [], $ajaxReg[$row['internal_id'] ?? ''] ?? []);
        }
        unset($row);
        $onus = array_map(fn ($row) => ['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'pon_port' => $row['pon_port'], 'onu_id' => $row['onu_id'], 'name' => ($row['description'] ?? null) ?: 'ONU '.$row['pon_port'].':'.$row['onu_id'], 'mac_address' => $row['mac_address'], 'vendor' => $row['vendor'] ?? $device['vendor'], 'model' => $row['model'] ?? $device['model'], 'status' => $row['status'] ?? null, 'running_state' => isset($row['status']) ? ($row['status'] === 'online' ? 1 : 0) : null, 'rx_power_dbm' => $row['rx_power_dbm'] ?? null, 'tx_power_dbm' => $row['tx_power_dbm'] ?? null, 'distance_m' => $row['distance_m'] ?? null], $rows);
        $online = count(array_filter($onus, static fn ($onu) => $onu['status'] === 'online'));
        $offline = count(array_filter($onus, static fn ($onu) => $onu['status'] === 'offline'));
        $inventoryResponse = $snapshot['onu_info'] ?? $snapshot['topology'] ?? null;
        return ['success' => ($snapshot['device'] ?? null) !== null && $inventoryResponse !== null && count($onus) > 0, 'inventory_complete' => $inventoryResponse !== null && count($onus) > 0, 'total_onus' => count($onus), 'online_onus' => $online, 'offline_onus' => $offline, 'onus' => $onus, 'device' => $device];
    }

    public function syncOnus(TenantOlt $olt): array
    {
        $plan = $this->buildSyncPlan($olt, $this->collectSnapshot($olt));
        if (!$plan['success']) {
            return ['success' => false, 'message' => __('ECOM CGI ONU inventory response was incomplete; existing inventory was preserved.'), 'synced_count' => 0];
        }

        return $this->persistSyncPlan($olt, $plan);
    }

    public function persistSyncPlan(TenantOlt $olt, array $plan): array
    {
        return DB::transaction(function () use ($olt, $plan) {
            $run = TenantOltSyncRun::create(['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'operation_uuid' => (string) Str::uuid(), 'trigger' => 'manual', 'status' => 'running', 'source' => 'ecom_cgi_https', 'started_at' => now()]);
            $ids = [];
            foreach ($plan['onus'] as $payload) {
                $saved = TenantOnu::where('tenant_id', $olt->tenant_id)
                    ->where('olt_id', $olt->id)
                    ->where('pon_port', $payload['pon_port'])
                    ->where('onu_id', $payload['onu_id'])
                    ->first();

                if (!$saved) {
                    $saved = TenantOnu::create([
                        'tenant_id' => $olt->tenant_id,
                        'olt_id' => $olt->id,
                        'pon_port' => $payload['pon_port'],
                        'onu_id' => $payload['onu_id'],
                        'name' => $payload['name'],
                        'mac_address' => $payload['mac_address'],
                        'status' => $payload['status'],
                        'running_state' => $payload['running_state'],
                        'rx_power_dbm' => $payload['rx_power_dbm'],
                        'tx_power_dbm' => $payload['tx_power_dbm'],
                        'distance_m' => $payload['distance_m'],
                        ...NormalizedOnuRecord::provenance($this->vendorKey(), $payload),
                    ]);
                } else {
                    $updates = array_filter([
                        'name' => $payload['name'] ?? null,
                        'mac_address' => $payload['mac_address'] ?? null,
                        'vendor' => $payload['vendor'] ?? null,
                        'model' => $payload['model'] ?? null,
                        'status' => $payload['status'] ?? null,
                        'running_state' => $payload['running_state'] ?? null,
                        'rx_power_dbm' => $payload['rx_power_dbm'] ?? null,
                        'tx_power_dbm' => $payload['tx_power_dbm'] ?? null,
                        'distance_m' => $payload['distance_m'] ?? null,
                        ...NormalizedOnuRecord::provenance($this->vendorKey(), $payload),
                    ], static fn ($value) => $value !== null && $value !== '');
                    if ($updates) $saved->update($updates);
                }
                $ids[] = $saved->id;
            }

            $device = $plan['device'] ?? [];
            $olt->update(array_filter([
                'status' => 'online',
                'total_onus_count' => $plan['total_onus'],
                'online_onus_count' => $plan['online_onus'],
                'offline_onus_count' => $plan['offline_onus'],
                'vendor' => $device['vendor_name'] ?? $device['vendor'] ?? null,
                'firmware_version' => $device['software_version'] ?? $device['firmware_version'] ?? null,
                'hardware_version' => $device['hardware_version'] ?? null,
                'serial_number' => $device['serial_number'] ?? null,
                'mac_address' => $device['inband_mac'] ?? $device['outband_mac'] ?? null,
                'cpu_load' => $this->numericValue($device['cpu_utilization'] ?? null),
                'temperature' => $this->numericValue($device['temperature'] ?? null),
                'uptime' => $device['uptime'] ?? null,
                'last_sync_at' => now(),
                'last_error' => null,
            ], static fn ($value) => $value !== null && $value !== ''));
            $run->update(['status' => 'completed', 'inventory_complete' => true, 'onus_seen' => count($plan['onus']), 'onus_online' => $plan['online_onus'], 'duration_ms' => 0, 'completed_at' => now()]);

            return ['success' => true, 'message' => __('ONU inventory synchronized successfully.'), 'total_onus' => $plan['total_onus'], 'synced_count' => count($ids)];
        });
    }
    private function numericValue(mixed $value): ?float { if ($value === null) return null; return is_numeric($value) ? (float) $value : (preg_match('/-?\d+(?:\.\d+)?/', (string) $value, $m) ? (float) $m[0] : null); }
    public function normalizeOnu(array $raw, array $defaults = []): array { return NormalizedOnuRecord::from($raw, $this->vendorKey(), $defaults); }
    public function capabilities(): array { return ['device_info' => true, 'onu_inventory' => true, 'learned_mac' => true, 'status' => true, 'optical_signal' => true, 'distance' => false, 'onu_temperature' => false, 'onu_voltage' => false, 'configure' => false, 'reboot' => false, 'factory_reset' => false]; }
    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array { return ['success' => false, 'message' => __('ECOM CGI driver is read-only.')]; }
}
