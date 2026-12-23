<?php

namespace App\Services\Network\Olt;

use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Services\Network\OltApiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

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

    public function parseTopology(?string $html): array
    {
        $rows = [];
        if (!$html) return $rows;
        preg_match_all('/PON([0-9\/]+)\s+ONU(\d+)\[([0-9A-F:]{17})\]/i', strip_tags($html), $matches, PREG_SET_ORDER);
        foreach ($matches as $match) $rows[] = ['pon_port' => trim($match[1]), 'onu_id' => (int) $match[2], 'mac_address' => strtoupper($match[3]), 'status' => null, 'rx_power_dbm' => null, 'tx_power_dbm' => null, 'distance_m' => null];
        return $rows;
    }

    public function collectSnapshot(TenantOlt $olt): array
    {
        $cookies = [];
        if (!$this->login($olt, $cookies)) return ['device' => null, 'topology' => null];
        return ['device' => $this->request($olt, 'home.php', $cookies), 'topology' => $this->request($olt, 'home.php?isajax=1&page=ponlist', $cookies)];
    }

    public function buildSyncPlan(TenantOlt $olt, array $snapshot): array
    {
        $device = $this->parseDeviceInfo($snapshot['device'] ?? null); $rows = $this->parseTopology($snapshot['topology'] ?? null);
        $onus = array_map(fn ($row) => ['tenant_id' => $olt->tenant_id, 'olt_id' => $olt->id, 'pon_port' => $row['pon_port'], 'onu_id' => $row['onu_id'], 'name' => 'ONU '.$row['pon_port'].':'.$row['onu_id'], 'mac_address' => $row['mac_address'], 'vendor' => $device['vendor'], 'model' => $device['model'], 'status' => $row['status'], 'running_state' => null, 'rx_power_dbm' => null, 'tx_power_dbm' => null, 'distance_m' => null], $rows);
        return ['success' => ($snapshot['device'] ?? null) !== null && ($snapshot['topology'] ?? null) !== null, 'inventory_complete' => ($snapshot['topology'] ?? null) !== null, 'total_onus' => count($onus), 'online_onus' => 0, 'offline_onus' => 0, 'onus' => $onus, 'device' => $device];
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
                    ]);
                } else {
                    $updates = array_filter([
                        'name' => $payload['name'] ?? null,
                        'mac_address' => $payload['mac_address'] ?? null,
                    ], static fn ($value) => $value !== null && $value !== '');
                    if ($updates) $saved->update($updates);
                }
                $ids[] = $saved->id;
            }

            $olt->update([
                'total_onus_count' => $plan['total_onus'],
                'last_sync_at' => now(),
                'last_error' => null,
            ]);

            return ['success' => true, 'message' => __('ONU inventory synchronized successfully.'), 'total_onus' => $plan['total_onus'], 'synced_count' => count($ids)];
        });
    }
    public function normalizeOnu(array $raw, array $defaults = []): array { return NormalizedOnuRecord::from($raw, $this->vendorKey(), $defaults); }
    public function capabilities(): array { return ['onu_inventory' => true, 'learned_mac' => true, 'status' => false, 'optical_signal' => false, 'distance' => false, 'temperature' => false, 'voltage' => false, 'configure' => false, 'reboot' => false, 'factory_reset' => false]; }
    public function configureOnu(TenantOlt $olt, TenantOnu $onu, array $payload): array { return ['success' => false, 'message' => __('ECOM CGI driver is read-only.')]; }
}
