<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Services\Network\OltApiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Read-only ECOM E08EP adapter. Its legacy TLS compatibility is restricted to
 * the approved OLT 7 address and port; no other device can use this transport.
 */
final class EcomOpticDriver implements OltDriverContract
{
    public function __construct(private OltApiService $api) {}
    public function vendorKey(): string { return 'ecom_optic'; }
    public function supports(TenantOlt $olt): bool { return trim((string) $olt->ip_address) === '103.74.11.64' && (int) $olt->web_port === 1237 && str_contains(strtolower((string) $olt->vendor), 'ecom') && (string) $olt->model === 'E08EP-4S+'; }
    public function syncOnus(TenantOlt $olt): array
    {
        if (!$this->supports($olt)) return ['success' => false, 'message' => 'ECOM optic driver does not support this device.', 'reason' => 'UNSUPPORTED_DEVICE'];
        try {
            $token = $this->login($olt);
            $summary = EcomOpticReadOnlyParser::onuSummary($this->get($olt, 'sys_onu_brief', $token));
            $inventory = $this->allPages($olt, 'onu_list_get', 'list', $token);
            $optical = $this->allPages($olt, 'ont_optical_list_get', 'list', $token);
            $macs = $this->allPages($olt, 'epon_mac_address_get', 'MacArray', $token);
            $opticalByKey = [];
            foreach ($optical['records'] as $row) $opticalByKey[$this->key($row)] = $row;
            $saved = 0;
            DB::transaction(function () use ($olt, $inventory, $opticalByKey, $summary, &$saved): void {
                foreach ($inventory['records'] as $raw) {
                    $row = $this->normalizeOnu($raw);
                    if (!$row['pon_port'] || $row['onu_id'] < 1) continue;
                    $opt = $opticalByKey[$row['pon_port'].':'.$row['onu_id']] ?? null;
                    $payload = ['name' => $row['name'] ?: 'ONU '.$row['pon_port'].':'.$row['onu_id'], 'mac_address' => $row['mac_address'], 'vendor' => $row['vendor'], 'model' => $row['model'], 'status' => $row['status'] === 'unknown' ? null : $row['status'], 'running_state' => $row['status'] === 'online' ? 1 : ($row['status'] === 'offline' ? 0 : null)];
                    if ($opt) $payload += ['rx_power_dbm' => $opt['onu_rx_power'], 'tx_power_dbm' => $opt['onu_tx_power'], 'distance_m' => $opt['distance']];
                    $onu = TenantOnu::where('tenant_id', $olt->tenant_id)->where('olt_id', $olt->id)->where('pon_port', $row['pon_port'])->where('onu_id', $row['onu_id'])->first();
                    if ($onu) { $onu->update(array_filter($payload, static fn ($v) => $v !== null && $v !== '')); $saved++; }
                }
                $olt->update(['status' => 'online', 'total_onus_count' => $summary['total_onu'], 'online_onus_count' => $summary['online_onu'], 'offline_onus_count' => $summary['derived_offline_onu'], 'last_sync_at' => now(), 'last_error' => null]);
            });
            return ['success' => true, 'message' => 'ECOM OLT read-only sync completed.', 'total_onus' => $summary['total_onu'], 'online_onus' => $summary['online_onu'], 'offline_onus' => $summary['derived_offline_onu'], 'updated_onus' => $saved];
        } catch (\Throwable $e) { $olt->update(['status' => 'error', 'last_error' => 'ECOM read-only sync failed: '.$e->getMessage()]); return ['success' => false, 'message' => 'ECOM read-only sync failed.', 'reason' => 'SYNC_FAILED']; }
    }
    public function normalizeOnu(array $raw, array $defaults = []): array { return NormalizedOnuRecord::from($raw, $this->vendorKey(), $defaults); }
    public function capabilities(): array { return ['device_info' => true, 'onu_inventory' => true, 'optical_signal' => true, 'learned_mac' => true, 'status' => false, 'distance' => true, 'onu_temperature' => true, 'onu_voltage' => true, 'configure' => false, 'reboot' => false, 'factory_reset' => false]; }
    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array { return ['success' => false, 'message' => 'ECOM optic driver is read-only.']; }

    private function login(TenantOlt $olt): string
    {
        $request = EcomOpticAuthenticationAdapter::loginRequest((string) $olt->web_username, (string) $olt->decrypted_web_password);
        $response = $this->transport($olt)->withHeaders($request['headers'])->post($this->url($request['module']), $request['json']);
        if (!$response->successful()) throw new \RuntimeException('ECOM authentication HTTP failure.');
        $parsed = EcomOpticAuthenticationParser::parse($response->body());
        $raw = json_decode($response->body(), true); $token = $raw['data']['token'] ?? null;
        if (!is_string($token) || $token === '') throw new \RuntimeException('ECOM authentication token missing.');
        return $token;
    }
    private function get(TenantOlt $olt, string $module, string $token, array $query = []): string { $response = $this->transport($olt)->withHeaders(EcomOpticAuthenticationAdapter::authenticatedHeaders($token))->get($this->url($module), $query); if (!$response->successful()) throw new \RuntimeException('ECOM API HTTP failure.'); return $response->body(); }
    private function allPages(TenantOlt $olt, string $module, string $listKey, string $token): array { $page = 1; $all = []; $total = null; do { $body = $this->get($olt, $module, $token, ['PageSize' => 100, 'PageNumber' => $page]); $parsed = $module === 'epon_mac_address_get' ? EcomOpticReadOnlyParser::macTable($body) : ($module === 'onu_list_get' ? EcomOpticReadOnlyParser::onuList($body) : EcomOpticReadOnlyParser::opticalList($body)); $total ??= $parsed['total']; $all = array_merge($all, $parsed['records']); $page++; } while (count($all) < $total && $page <= 100); if (count($all) < $total) throw new \RuntimeException('ECOM pagination incomplete.'); $parsed['records'] = $all; return $parsed; }
    private function transport(TenantOlt $olt): \Illuminate\Http\Client\PendingRequest { if (!$this->supports($olt)) throw new \RuntimeException('ECOM TLS policy is not valid for this device.'); return Http::withoutVerifying()->withOptions(['allow_redirects' => false])->timeout(12); }
    private function url(string $module): string { if (!in_array($module, ['sys_login', 'sys_onu_brief', 'onu_list_get', 'ont_optical_list_get', 'epon_mac_address_get'], true)) throw new \RuntimeException('ECOM endpoint is not allowlisted.'); return 'https://103.74.11.64:1237/cgi-bin/h.cgi?module='.$module; }
    private function key(array $row): string { return (string) ($row['pon_identifier'] ?? '').':'.(string) ($row['onu_id'] ?? 0); }
}
