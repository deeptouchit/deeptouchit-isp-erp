<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\TenantOltSyncRun;
use App\Models\TenantOnu;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Read-only GoAhead-Webs driver for BDCOM P3310D OLT 8. */
final class GoAheadP3310DDriver implements OltDriverContract
{
    public function __construct(private \App\Services\Network\OltApiService $api) {}
    public function vendorKey(): string { return 'goahead_p3310d'; }
    public function supports(TenantOlt $olt): bool { return (string) $olt->ip_address === '103.74.11.4' && (int) $olt->web_port === 5678 && str_contains(strtolower((string) $olt->model), 'p3310d'); }
    private function get(TenantOlt $olt, string $path, int $timeout): ?string { try { $url = "http://{$olt->ip_address}:{$olt->web_port}/{$path}"; $r = Http::withBasicAuth($olt->web_username, $olt->decrypted_web_password)->withHeaders(['Referer' => "http://{$olt->ip_address}:{$olt->web_port}/", 'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'])->withOptions(['http_version' => '1.0'])->connectTimeout(10)->timeout($timeout)->get($url); return $r->successful() ? $r->body() : null; } catch (\Throwable) { return null; } }
    private function vars(string $html): array { $out = []; preg_match_all('/var\s+([A-Za-z][A-Za-z0-9_]*)\s*=\s*["\']([^"\']*)["\']\s*;/i', $html, $m, PREG_SET_ORDER); foreach ($m as $row) $out[$row[1]] = $row[2]; return $out; }
    private function arrayValues(string $html, string $name): array { $out = []; preg_match_all('/'.preg_quote($name, '/').'\s*\[\s*(\d+)\s*\]\s*=\s*["\']([^"\']*)["\']\s*;/i', $html, $m, PREG_SET_ORDER); foreach ($m as $row) $out[(int) $row[1]] = $row[2]; ksort($out); return array_values($out); }
    private function interfaceParts(string $value): ?array { if (!preg_match('/^epon0\/(\d+):(\d+)$/i', trim($value), $m)) return null; return ['pon' => 'epon0/'.(int) $m[1], 'onu' => (int) $m[2]]; }
    private function status(string $value): array { $value = strtolower(trim(preg_replace('/\s+/', ' ', $value))); return match ($value) { 'up' => ['online', 1], 'down' => ['offline', 0], default => ['unregistered', null] }; }
    public function syncOnus(TenantOlt $olt): array
    {
        if (!$this->supports($olt)) return ['success' => false, 'message' => 'Unsupported P3310D device.'];
        try {
            $systemHtml = $this->get($olt, 'systemstate.asp', 15);
            $inventoryHtml = $this->get($olt, 'onuintfstate.asp', 30);
            if (!$systemHtml || !$inventoryHtml) return ['success' => false, 'message' => 'P3310D response incomplete; existing inventory preserved.'];
            $system = $this->vars($systemHtml);
            $ponInterfaces = [];
            $opticalByKey = [];
            $names = $this->arrayValues($inventoryHtml, 'intfName'); $macs = $this->arrayValues($inventoryHtml, 'MACAddress'); $states = $this->arrayValues($inventoryHtml, 'intfproto'); $configStates = $this->arrayValues($inventoryHtml, 'intfStatus'); $totalRecords = 0; if (preg_match('/var\s+totalrecs\s*=\s*(\d+)/i', $inventoryHtml, $totalMatch)) $totalRecords = (int) $totalMatch[1]; if ($names === [] || ($totalRecords > 0 && count($names) !== $totalRecords) || count($states) < count($names)) return ['success' => false, 'message' => 'P3310D ONU inventory is incomplete; existing inventory preserved.'];
            $onus = []; foreach ($names as $index => $name) { $parts = $this->interfaceParts($name); if (!$parts) continue; [$state, $running] = $this->status((string) ($states[$index] ?? '')); $key = strtolower($parts['pon'].':'.$parts['onu']); $onus[] = ['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'pon_port' => $parts['pon'], 'onu_id' => $parts['onu'], 'name' => 'ONU '.$name, 'mac_address' => $macs[$index] ?? null, 'status' => $state, 'running_state' => $running, 'configuration_state' => $configStates[$index] ?? null, 'rx_power_dbm' => $opticalByKey[$key]['rx_power_dbm'] ?? null]; }
            $interfaces = []; foreach ($names as $name) { $parts = $this->interfaceParts($name); if ($parts) $interfaces[$parts['pon']] = true; }
            $onus = []; foreach ($names as $index => $name) { $parts = $this->interfaceParts($name); if (!$parts) continue; [$state, $running] = $this->status((string) ($states[$index] ?? '')); $onus[] = ['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'pon_port' => $parts['pon'], 'onu_id' => $parts['onu'], 'name' => 'ONU '.$name, 'mac_address' => $macs[$index] ?? null, 'status' => $state, 'running_state' => $running, 'configuration_state' => $configStates[$index] ?? null]; }
            if ($onus === []) return ['success' => false, 'message' => 'P3310D ONU inventory could not be parsed; existing inventory preserved.'];
            $result = DB::transaction(function () use ($olt, $system, $onus, $ponInterfaces): array { $run = TenantOltSyncRun::create(['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'operation_uuid' => (string) Str::uuid(), 'trigger' => 'manual', 'status' => 'running', 'source' => 'goahead_p3310d', 'started_at' => now()]); $ids = []; foreach ($onus as $row) { $saved = TenantOnu::updateOrCreate(['olt_id' => $olt->id, 'pon_port' => $row['pon_port'], 'onu_id' => $row['onu_id']], $row + ['control_flag' => 1, 'last_sync_at' => now(), 'sync_run_id' => $run->id]); $ids[] = $saved->id; } $online = count(array_filter($onus, fn ($row) => $row['status'] === 'online')); $offline = count(array_filter($onus, fn ($row) => $row['status'] === 'offline')); $unknown = count($onus) - $online - $offline; $olt->update(['status' => 'online', 'model' => $system['devicetype'] ?? $olt->model, 'serial_number' => $system['deviceSerial'] ?? null, 'mac_address' => $system['macaddr'] ?? null, 'firmware_version' => $system['bootStrapVersion'] ?? null, 'hardware_version' => $system['iosVersion'] ?? null, 'cpu_load' => $this->number($system['cpuUsage'] ?? null), 'memory_usage' => $this->number($system['memUsage'] ?? null), 'uptime' => $system['runTime'] ?? null, 'total_pon_ports' => count($ponInterfaces) ?: $olt->total_pon_ports, 'total_onus_count' => count($onus), 'online_onus_count' => $online, 'offline_onus_count' => $offline, 'last_sync_at' => now(), 'last_error' => null]); $run->update(['status' => 'completed', 'inventory_complete' => true, 'onus_seen' => count($onus), 'onus_online' => $online, 'metadata' => ['unknown_onus' => $unknown, 'optical_status' => 'pending'], 'completed_at' => now()]); return ['success' => true, 'run_id' => $run->id, 'message' => 'P3310D core sync completed; optical collection is independent.', 'total_onus' => count($onus), 'online_onus' => $online, 'offline_onus' => $offline, 'unknown_onus' => $unknown, 'synced_count' => count($ids)]; });
            foreach (array_keys($interfaces) as $interface) { $html = $this->get($olt, 'onuopticaldiagnosis.asp?intfName='.rawurlencode($interface), 90); if (!$html) continue; $opticalNames = $this->arrayValues($html, 'portName'); $rx = $this->arrayValues($html, 'RxPower'); foreach ($opticalNames as $i => $opticalName) { $parts = $this->interfaceParts($opticalName); if ($parts && isset($rx[$i]) && is_numeric($rx[$i])) $opticalByKey[strtolower($parts['pon'].':'.$parts['onu'])] = (float) $rx[$i]; } }
            if ($opticalByKey !== []) foreach ($onus as $row) { $key = strtolower($row['pon_port'].':'.$row['onu_id']); if (array_key_exists($key, $opticalByKey)) TenantOnu::where('olt_id', $olt->id)->where('pon_port', $row['pon_port'])->where('onu_id', $row['onu_id'])->update(['rx_power_dbm' => $opticalByKey[$key], 'optical_observed_at' => now()]); }
            return $result + ['optical_status' => $opticalByKey !== [] ? 'partial_or_completed' : 'unavailable'];
        } catch (\Throwable) { return ['success' => false, 'message' => 'P3310D request failed; existing inventory preserved.']; }
    }
    private function number(?string $value): ?float { return $value !== null && preg_match('/-?\d+(?:\.\d+)?/', $value, $m) ? (float) $m[0] : null; }
    public function normalizeOnu(array $raw, array $defaults = []): array { return $raw + $defaults; }
    public function capabilities(): array { return ['device_info' => true, 'onu_inventory' => true, 'optical_signal' => true, 'configure' => false, 'reboot' => false, 'factory_reset' => false]; }
    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array { return ['success' => false, 'message' => 'P3310D driver is read-only.']; }
}
