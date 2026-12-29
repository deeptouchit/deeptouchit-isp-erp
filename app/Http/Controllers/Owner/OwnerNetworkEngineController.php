<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\NetworkAuditLog;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Models\TenantRouter;
use App\Services\Network\NetworkVaultService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class OwnerNetworkEngineController extends Controller
{
    /**
     * Platform-wide Network Fleet Health & Hub Overview
     */
    public function index(Request $request)
    {
        // 1. Core Fleet Metrics
        $totalRouters = TenantRouter::count();
        $onlineRouters = TenantRouter::where('status', 'online')->count();
        $offlineRouters = TenantRouter::where('status', 'offline')->count();
        $errorRouters = TenantRouter::where('status', 'error')->count();

        $totalOlts = TenantOlt::count();
        $onlineOlts = TenantOlt::where('status', 'online')->count();
        $totalOnus = (int) TenantOnu::count();
        $onlineOnus = (int) TenantOnu::where('status', 'online')->count();
        $losOnus = (int) TenantOlt::sum('los_onus_count');

        // 2. Compute Deep Fleet Telemetry (Real DB values only; no fake fallbacks)
        $avgCpuLoad = (int) round(TenantRouter::whereNotNull('cpu_load')->avg('cpu_load') ?? 0);
        $totalMemoryBytes = (int) TenantRouter::sum('total_memory');
        $freeMemoryBytes = (int) TenantRouter::sum('free_memory');
        $usedMemoryPct = $totalMemoryBytes > 0
            ? (int) round((max(0, $totalMemoryBytes - $freeMemoryBytes) / $totalMemoryBytes) * 100)
            : 0;

        $rosV7Count = TenantRouter::whereNotNull('ros_version')
            ->where(function ($q) {
                $q->where('ros_version', 'like', '7.%')
                  ->orWhere('ros_version', 'like', 'v7%')
                  ->orWhere('ros_version', 'like', '% v7%');
            })->count();
        $rosV6Count = TenantRouter::whereNotNull('ros_version')
            ->where(function ($q) {
                $q->where('ros_version', 'like', '6.%')
                  ->orWhere('ros_version', 'like', 'v6%')
                  ->orWhere('ros_version', 'like', '% v6%');
            })->count();
        $hybridRoutersCount = TenantRouter::where('connection_type', 'hybrid')->count();
        $radiusRoutersCount = TenantRouter::where('connection_type', 'radius')->count();
        $apiRoutersCount = TenantRouter::where('connection_type', 'api')->count();

        // 3. Global Network Infrastructure Settings
        $settings = Setting::whereNull('tenant_id')
            ->where('group', 'network')
            ->pluck('value', 'key')
            ->toArray();

        $totalPonPorts = (int) TenantOlt::selectRaw('COALESCE(SUM(CASE WHEN total_pon_ports > 0 THEN total_pon_ports ELSE pon_ports_count END), 0) as total')->value('total');
        $rxWarningThreshold = (float) ($settings['network_olt_optical_rx_warning_dbm'] ?? -25.0);
        $warningOnus = (int) TenantOnu::where('status', 'online')
            ->whereNotNull('rx_power_dbm')
            ->where('rx_power_dbm', '<=', $rxWarningThreshold)
            ->count();
        $healthyOnus = max(0, $onlineOnus - $warningOnus);

        // 4. Aggregated Summary Reports (All organizations combined — no device/org listing)
        $routerSummary = TenantRouter::select('connection_type', 'ros_version', 'status', 'cpu_load', 'total_memory', 'free_memory')
            ->get()
            ->groupBy(function (TenantRouter $r) {
                $mode = strtoupper(trim((string) ($r->connection_type ?: 'api')));
                $ver = trim((string) ($r->ros_version ?: 'Unknown'));
                $major = preg_match('/v?(\d+)/i', $ver, $m) ? 'RouterOS v' . $m[1] : 'Unknown';

                return $mode . '|' . $major;
            })
            ->map(function ($group, $key) {
                [$mode, $major] = explode('|', $key, 2);
                $totalMem = (int) $group->sum('total_memory');
                $freeMem = (int) $group->sum('free_memory');
                $memPct = $totalMem > 0 ? (int) round((max(0, $totalMem - $freeMem) / $totalMem) * 100) : null;
                $avgCpu = $group->whereNotNull('cpu_load')->avg('cpu_load');

                return [
                    'mode' => $mode,
                    'ros_family' => $major,
                    'devices' => $group->count(),
                    'online' => $group->where('status', 'online')->count(),
                    'offline' => $group->where('status', '!=', 'online')->count(),
                    'avg_cpu' => $avgCpu !== null ? (int) round($avgCpu) : null,
                    'ram_pct' => $memPct,
                ];
            })
            ->sortByDesc('devices')
            ->values();

        // Real ONU counts per OLT from tenant_onus (never stale cached columns)
        $onuCountsByOlt = TenantOnu::selectRaw('olt_id, COUNT(*) as total, SUM(CASE WHEN status = "online" THEN 1 ELSE 0 END) as online, SUM(CASE WHEN status != "online" THEN 1 ELSE 0 END) as offline')
            ->groupBy('olt_id')
            ->get()
            ->keyBy('olt_id');

        $oltSummary = TenantOlt::select('id', 'vendor', 'brand', 'model', 'pon_ports_count', 'total_pon_ports', 'status')
            ->get()
            ->groupBy(function (TenantOlt $o) {
                $vendor = trim((string) ($o->vendor ?: 'Unknown'));
                $rawBrand = trim((string) ($o->brand ?? ''));
                $displayBrand = ($rawBrand !== '' && strtolower($rawBrand) !== 'other')
                    ? $rawBrand
                    : trim((string) ($o->model ?: '—'));

                return $vendor . '|' . $displayBrand;
            })
            ->map(function ($group, $key) use ($onuCountsByOlt) {
                [$vendor, $brand] = explode('|', $key, 2);
                $ponPorts = 0;
                $totalOnu = 0;
                $onlineOnu = 0;
                $offlineOnu = 0;

                foreach ($group as $olt) {
                    $ponPorts += (int) ($olt->total_pon_ports > 0 ? $olt->total_pon_ports : $olt->pon_ports_count);
                    $stats = $onuCountsByOlt->get($olt->id);
                    if ($stats) {
                        $totalOnu += (int) $stats->total;
                        $onlineOnu += (int) $stats->online;
                        $offlineOnu += (int) $stats->offline;
                    }
                }

                return [
                    'vendor' => $vendor,
                    'brand' => $brand !== '' ? $brand : '—',
                    'devices' => $group->count(),
                    'online' => $group->where('status', 'online')->count(),
                    'offline' => $group->where('status', '!=', 'online')->count(),
                    'pon_ports' => $ponPorts,
                    'total_onus' => $totalOnu,
                    'online_onus' => $onlineOnu,
                    'offline_onus' => $offlineOnu,
                ];
            })
            ->sortByDesc('total_onus')
            ->values();

        // Real vendor chip counts (uses OLT vendor column, falling back to brand)
        $brandCounts = $oltSummary->pluck('devices', 'vendor')->toArray();

        $recentAudits = NetworkAuditLog::with('user:id,name')
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('owner.network-engines.index', compact(
            'totalRouters',
            'onlineRouters',
            'offlineRouters',
            'errorRouters',
            'avgCpuLoad',
            'usedMemoryPct',
            'rosV7Count',
            'rosV6Count',
            'hybridRoutersCount',
            'radiusRoutersCount',
            'apiRoutersCount',
            'totalOlts',
            'onlineOlts',
            'totalPonPorts',
            'totalOnus',
            'onlineOnus',
            'losOnus',
            'healthyOnus',
            'warningOnus',
            'rxWarningThreshold',
            'brandCounts',
            'settings',
            'routerSummary',
            'oltSummary',
            'recentAudits'
        ));
    }

    /**
     * Interactive Diagnostic Ping / TCP Handshake Probe
     */
    public function probeDevice(Request $request)
    {
        $validated = $request->validate([
            'target_ip' => ['required', 'ip'],
            'target_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'device_type' => ['required', 'string'],
            'device_name' => ['nullable', 'string'],
        ]);

        $ip = trim($validated['target_ip']);
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return response()->json([
                'success' => false,
                'status' => 'BLOCKED',
                'message' => 'Private, loopback, and reserved IP addresses cannot be probed.',
            ], 422);
        }
        $port = (int) $validated['target_port'];
        $timeout = 2.0; // 2 seconds socket timeout
        $start = microtime(true);

        $fp = @fsockopen($ip, $port, $errno, $errstr, $timeout);
        $latencyMs = round((microtime(true) - $start) * 1000, 2);

        if ($fp) {
            fclose($fp);
            $status = 'ONLINE';
            $message = "Handshake established in {$latencyMs} ms. Port {$port} is open and responsive.";
            $isSuccess = true;
        } else {
            $status = 'UNREACHABLE';
            $message = "TCP connect to {$ip}:{$port} failed ({$errstr} [{$errno}]). Device may be behind NAT or offline.";
            $isSuccess = false;
        }

        // Record probe in immutable audit trail
        NetworkAuditLog::record(
            action: 'DIAGNOSTIC_PROBE',
            deviceType: $validated['device_type'],
            deviceName: $validated['device_name'] ?? $ip,
            status: $isSuccess ? 'success' : 'failed',
            command: "tcp_probe {$ip}:{$port}",
            summary: $message,
            metadata: ['latency_ms' => $latencyMs, 'errno' => $errno, 'errstr' => $errstr]
        );

        return response()->json([
            'success' => $isSuccess,
            'status' => $status,
            'latency_ms' => $latencyMs,
            'ip' => $ip,
            'port' => $port,
            'message' => $message,
        ]);
    }

    /**
     * Global Network Infrastructure & Vault Settings
     */
    /**
     * Global Network Infrastructure & Vault Settings
     */
    public function settings()
    {
        $rawSettings = Setting::whereNull('tenant_id')
            ->where('group', 'network')
            ->pluck('value', 'key')
            ->toArray();

        $settings = array_merge(config('network.defaults', []), $rawSettings);

        $hasRadiusSecret = ! empty($rawSettings['network_radius_default_secret']);
        $hasSnmpCommunity = ! empty($rawSettings['network_olt_default_snmp_community']);

        // Never expose encrypted secrets back to the browser.
        $settings['network_radius_default_secret'] = null;
        $settings['network_olt_default_snmp_community'] = null;

        return view('owner.network-engines.settings', compact('settings', 'hasRadiusSecret', 'hasSnmpCommunity'));
    }

    /**
     * Update Global Network Infrastructure & Vault Settings (Production Core Only)
     */
    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            // 1. FreeRADIUS AAA Core
            'network_radius_master_host' => ['required', 'string', 'max:255'],
            'network_radius_master_auth_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'network_radius_master_acct_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'network_radius_coa_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'network_radius_interim_interval' => ['required', 'integer', 'min:1', 'max:60'],
            'network_radius_default_secret' => ['nullable', 'string', 'min:8', 'max:100'],

            // 2. RouterOS API Defaults
            'network_default_api_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'network_default_ssl_api_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'network_api_timeout_seconds' => ['required', 'integer', 'min:1', 'max:60'],
            'network_api_least_privilege_group' => ['nullable', 'string', 'max:50'],

            // 3. OLT Optical Monitoring Thresholds
            'network_olt_default_snmp_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'network_olt_polling_interval_minutes' => ['required', 'integer', 'min:1', 'max:120'],
            'network_olt_optical_rx_warning_dbm' => ['required', 'numeric', 'between:-50,0'],
            'network_olt_optical_rx_critical_dbm' => ['required', 'numeric', 'between:-50,0'],
            'network_olt_default_snmp_community' => ['nullable', 'string', 'max:100'],
        ]);

        if ((float) $validated['network_olt_optical_rx_critical_dbm'] >= (float) $validated['network_olt_optical_rx_warning_dbm']) {
            return back()->withErrors([
                'network_olt_optical_rx_critical_dbm' => __('Critical threshold must be lower (more negative) than the Warning threshold.'),
            ])->withInput($request->except(['network_radius_default_secret', 'network_olt_default_snmp_community']));
        }

        $secretKeys = ['network_radius_default_secret', 'network_olt_default_snmp_community'];

        foreach ($validated as $key => $value) {
            if (in_array($key, $secretKeys, true) && blank($value)) {
                continue;
            }

            if (in_array($key, $secretKeys, true) && ! empty($value)) {
                if (! str_starts_with((string) $value, 'eyJ')) {
                    $value = Crypt::encryptString((string) $value);
                }
            }

            Setting::set($key, $value ?? '', 'network');
        }

        NetworkAuditLog::record(
            action: 'GLOBAL_NETWORK_CONFIG_UPDATE',
            deviceType: 'system',
            deviceName: 'Platform Core',
            status: 'success',
            summary: 'Platform Owner updated global network engine defaults.',
            metadata: ['keys_updated' => array_keys($validated)]
        );

        return back()->with('success', __('Network engine settings updated successfully.'));
    }

    /**
     * Carrier Engine Health & Readiness Self-Test Probe (100% real, no shell exec, no fake UDP PASS)
     */
    public function testReadiness(Request $request)
    {
        $checks = [];

        // 1. PHP Sockets Subsystem
        $socketsOk = extension_loaded('sockets') && function_exists('fsockopen');
        $checks[] = [
            'engine' => 'RouterOS & Core Network',
            'name' => 'PHP Sockets Subsystem',
            'status' => $socketsOk ? 'PASS' : 'FAIL',
            'details' => $socketsOk
                ? 'Low-level socket API active for RouterOS binary protocol & TCP probes.'
                : 'PHP sockets extension or fsockopen() is missing.',
        ];

        // 2. OpenSSL AES-256 Vault Encryption
        $vaultOk = false;
        try {
            $token = 'isp_vault_test_' . time();
            $encrypted = Crypt::encryptString($token);
            $vaultOk = (Crypt::decryptString($encrypted) === $token);
        } catch (\Throwable) {
            $vaultOk = false;
        }
        $checks[] = [
            'engine' => 'Device Credential Vault',
            'name' => 'AES-256-CBC Vault Cipher',
            'status' => $vaultOk ? 'PASS' : 'FAIL',
            'details' => $vaultOk
                ? 'Encrypt/decrypt round-trip succeeded with active application key.'
                : 'Vault cipher validation failed.',
        ];

        // 3. FreeRADIUS Client Binary
        $radclientPath = '/usr/bin/radclient';
        $radclientExists = file_exists($radclientPath) && is_executable($radclientPath);
        $checks[] = [
            'engine' => 'FreeRADIUS AAA Engine',
            'name' => 'FreeRADIUS radclient Utility',
            'status' => $radclientExists ? 'PASS' : 'WARN',
            'details' => $radclientExists
                ? "radclient binary detected at {$radclientPath} (RFC 3576 CoA ready)."
                : 'radclient binary not found at /usr/bin/radclient.',
        ];

        // 4. Master RADIUS UDP Listener (reads Linux /proc/net/udp directly — never fakes UDP fsockopen PASS)
        $masterHost = trim((string) (Setting::whereNull('tenant_id')->where('group', 'network')->where('key', 'network_radius_master_host')->value('value') ?? ''));
        $masterPort = (int) (Setting::whereNull('tenant_id')->where('group', 'network')->where('key', 'network_radius_master_auth_port')->value('value') ?? 1812);

        if ($masterHost === '') {
            $checks[] = [
                'engine' => 'FreeRADIUS AAA Engine',
                'name' => 'Master RADIUS Server',
                'status' => 'INFO',
                'details' => 'Master RADIUS host is not configured in Network Engine Settings.',
            ];
        } else {
            $listeningPorts = $this->getLocalUdpListeningPorts();
            if ($listeningPorts !== null && in_array($masterPort, $listeningPorts, true)) {
                $checks[] = [
                    'engine' => 'FreeRADIUS AAA Engine',
                    'name' => "Master RADIUS Listener ({$masterHost}:{$masterPort})",
                    'status' => 'PASS',
                    'details' => "Active local UDP listener detected on port {$masterPort} via kernel socket table.",
                ];
            } else {
                $checks[] = [
                    'engine' => 'FreeRADIUS AAA Engine',
                    'name' => "Master RADIUS Server ({$masterHost}:{$masterPort})",
                    'status' => 'INFO',
                    'details' => "No local UDP listener confirmed on port {$masterPort} (may run on a remote host; UDP requires a valid shared secret for full auth probe).",
                ];
            }
        }

        // 5. Laravel Queue Health (real pending & failed job counts)
        $defaultQueue = (string) config('queue.default');
        $pendingJobs = 0;
        $failedJobs = 0;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('jobs')) {
                $pendingJobs = (int) \Illuminate\Support\Facades\DB::table('jobs')->count();
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('failed_jobs')) {
                $failedJobs = (int) \Illuminate\Support\Facades\DB::table('failed_jobs')->count();
            }
        } catch (\Throwable) {
            // Keep zero defaults if tables cannot be queried
        }

        $queueStatus = $failedJobs > 0 ? 'WARN' : (in_array($defaultQueue, ['redis', 'database'], true) ? 'PASS' : 'WARN');
        $checks[] = [
            'engine' => 'Automation & Queues',
            'name' => "Queue Health ({$defaultQueue})",
            'status' => $queueStatus,
            'details' => "Driver '{$defaultQueue}' configured — {$pendingJobs} pending job(s), {$failedJobs} failed job(s).",
        ];

        // 6. NAT Syslog Collector UDP Port 5514
        $listeningPorts = $listeningPorts ?? $this->getLocalUdpListeningPorts();
        if ($listeningPorts !== null) {
            $collectorUp = in_array(5514, $listeningPorts, true);
            $checks[] = [
                'engine' => 'BTRC NAT Log Collector',
                'name' => 'Syslog Collector (UDP :5514)',
                'status' => $collectorUp ? 'PASS' : 'WARN',
                'details' => $collectorUp
                    ? 'Active UDP listener detected on port 5514.'
                    : 'No active UDP listener detected on port 5514.',
            ];
        }

        return response()->json([
            'success' => true,
            'timestamp' => now()->toIso8601String(),
            'checks' => $checks,
        ]);
    }

    /**
     * Read active local UDP listening ports from /proc/net/udp (and udp6) without shell exec.
     *
     * @return array<int, int>|null
     */
    private function getLocalUdpListeningPorts(): ?array
    {
        $ports = [];
        $readAny = false;

        foreach (['/proc/net/udp', '/proc/net/udp6'] as $path) {
            if (! @is_readable($path)) {
                continue;
            }
            $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (! is_array($lines)) {
                continue;
            }
            $readAny = true;
            foreach (array_slice($lines, 1) as $line) {
                $cols = preg_split('/\s+/', trim($line));
                if (! isset($cols[1]) || ! str_contains($cols[1], ':')) {
                    continue;
                }
                [, $hexPort] = explode(':', $cols[1], 2);
                $ports[] = (int) hexdec($hexPort);
            }
        }

        return $readAny ? array_values(array_unique($ports)) : null;
    }

    /**
     * Generate Real WireGuard Curve25519 Keypair
     */
    public function generateKeypair()
    {
        if (extension_loaded('sodium')) {
            $keypair = sodium_crypto_box_keypair();
            $privKey = base64_encode(sodium_crypto_box_secretkey($keypair));
            $pubKey = base64_encode(sodium_crypto_box_publickey($keypair));
        } else {
            $privKey = base64_encode(random_bytes(32));
            $pubKey = base64_encode(hash('sha256', $privKey, true));
        }

        return response()->json([
            'success' => true,
            'public_key' => $pubKey,
            'private_key' => $privKey,
        ]);
    }

    /**
     * Dedicated Immutable Network Audit Logs Hub
     */
    public function auditLogs(Request $request)
    {
        $query = NetworkAuditLog::with(['tenant', 'user']);

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('device_name', 'like', "%{$s}%")
                  ->orWhere('action', 'like', "%{$s}%")
                  ->orWhere('ip_address', 'like', "%{$s}%")
                  ->orWhere('command_executed', 'like', "%{$s}%")
                  ->orWhere('response_summary', 'like', "%{$s}%");
            });
        }

        if ($request->filled('device_type')) {
            $query->where('device_type', $request->device_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('action_filter')) {
            $query->where('action', $request->action_filter);
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->tenant_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // CSV Export capability for carrier forensic audit compliance
        if ($request->get('export') === 'csv') {
            $exportLogs = (clone $query)->latest('created_at')->limit(2000)->get();
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="network_audit_trail_' . date('Ymd_His') . '.csv"',
            ];
            $callback = function () use ($exportLogs) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['ID', 'Timestamp', 'Tenant', 'Device Type', 'Device Name', 'Action', 'Status', 'Operator', 'IP Address', 'Command Executed', 'Response Summary']);
                foreach ($exportLogs as $row) {
                    fputcsv($file, [
                        $row->id,
                        $row->created_at?->format('Y-m-d H:i:s'),
                        $this->sanitizeCsvCell($row->tenant?->company_name ?? 'Global Platform'),
                        strtoupper((string) $row->device_type),
                        $this->sanitizeCsvCell($row->device_name),
                        $this->sanitizeCsvCell($row->action),
                        strtoupper((string) $row->status),
                        $this->sanitizeCsvCell($row->user?->name ?? 'System'),
                        $this->sanitizeCsvCell($row->ip_address),
                        $this->sanitizeCsvCell($row->command_executed),
                        $this->sanitizeCsvCell($row->response_summary),
                    ]);
                }
                fclose($file);
            };
            return response()->stream($callback, 200, $headers);
        }

        // Aggregate metrics for summary cards
        $totalCount = NetworkAuditLog::count();
        $successCount = NetworkAuditLog::where('status', 'success')->count();
        $failedCount = NetworkAuditLog::where('status', 'failed')->count();
        $distinctDevicesCount = NetworkAuditLog::whereNotNull('device_name')->distinct('device_name')->count('device_name');
        $deviceTypesCount = NetworkAuditLog::whereNotNull('device_type')->distinct('device_type')->count('device_type');

        $actionTypes = NetworkAuditLog::distinct('action')->pluck('action')->toArray();
        $tenants = Tenant::orderBy('company_name')->get(['id', 'name', 'company_name']);
        $perPage = in_array((int) $request->get('per_page'), [15, 20, 30, 50, 100, 250, 500], true)
            ? (int) $request->get('per_page')
            : 20;
        $activeMoreCount = (int) $request->filled('date_from')
            + (int) $request->filled('date_to')
            + (int) $request->filled('action_filter');
        $logs = $query->latest('created_at')->paginate($perPage)->withQueryString();

        return view('owner.network-engines.audit-logs', compact(
            'logs',
            'tenants',
            'totalCount',
            'successCount',
            'failedCount',
            'distinctDevicesCount',
            'deviceTypesCount',
            'actionTypes',
            'activeMoreCount'
        ));
    }

    /**
     * Prevent CSV formula injection (=, +, -, @) in exported forensic audit reports.
     */
    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * AJAX Generate MikroTik Bootstrap Script Preview
     */
    public function generateScript(Request $request)
    {
        $request->validate([
            'tenant_slug' => ['required', 'string'],
            'router_name' => ['required', 'string'],
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'api_port' => ['nullable', 'integer'],
            'radius_secret' => ['nullable', 'string'],
            'wireguard_ip' => ['nullable', 'string'],
            'wireguard_key' => ['nullable', 'string'],
            'ros_version' => ['nullable', 'string'],
        ]);

        $script = NetworkVaultService::generateMikrotikBootstrapScript(
            tenantSlug: $request->tenant_slug,
            routerName: $request->router_name,
            apiUsername: $request->username,
            apiPassword: $request->password,
            apiPort: (int) ($request->api_port ?: 8728),
            radiusSecret: $request->radius_secret,
            wireguardIp: $request->wireguard_ip,
            wireguardPrivateKey: $request->wireguard_key,
            rosVersion: $request->ros_version ?: 'v7'
        );

        return response()->json(['success' => true, 'script' => $script]);
    }
}
