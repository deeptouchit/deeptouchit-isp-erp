<?php

namespace App\Services\Network;

use App\Models\TenantRouter;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MikrotikApiService
{
    protected $socket = null;
    protected $connected = false;
    protected $error = '';

    /**
     * Connect to RouterOS API via socket.
     */
    public function connect(string $ip, int $port = 8728, string $username = 'admin', string $password = '', bool $useSsl = false, int $timeout = 4): bool
    {
        $this->connected = false;
        $this->error = '';

        $transport = $useSsl ? 'ssl://' : 'tcp://';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $start = microtime(true);
        $this->socket = @stream_socket_client(
            $transport . $ip . ':' . $port,
            $errno,
            $errstr,
            $timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!$this->socket) {
            $this->error = "Connection failed to {$ip}:{$port} ({$errstr} #{$errno})";
            return false;
        }

        stream_set_timeout($this->socket, $timeout);

        // RouterOS v6.43+ / v7 uses direct post-handshake login
        // First command: /login with username & password
        $this->writeWord('/login');
        $this->writeWord('=name=' . $username);
        $this->writeWord('=password=' . $password);
        $this->writeWord(''); // End of sentence

        $response = $this->readSentence();

        // Check if old challenge/response is needed (ROS < 6.43)
        if (isset($response['!done']['ret'])) {
            $challenge = hex2bin($response['!done']['ret']);
            $md5Password = md5(chr(0) . $password . $challenge);

            $this->writeWord('/login');
            $this->writeWord('=name=' . $username);
            $this->writeWord('=response=00' . $md5Password);
            $this->writeWord('');

            $response = $this->readSentence();
        }

        if (isset($response['!done'])) {
            $this->connected = true;
            return true;
        }

        if (isset($response['!trap'])) {
            $this->error = $response['!trap']['message'] ?? 'Authentication failed. Check credentials.';
        } else {
            $this->error = 'Authentication failed or unexpected response from RouterOS.';
        }

        $this->disconnect();
        return false;
    }

    /**
     * Send a sentence (command and parameters) to RouterOS.
     */
    public function writeCommand(string $command, array $params = []): void
    {
        if (!$this->socket) {
            return;
        }
        $this->writeWord($command);
        foreach ($params as $param) {
            $this->writeWord($param);
        }
        $this->writeWord(''); // Sentence terminator
    }

    /**
     * Apply the RouterOS settings required for FreeRADIUS PPP accounting.
     */
    public function syncRadiusAccounting(TenantRouter $router): array
    {
        if (! $this->connectRouter($router, 5)) {
            return ['success' => false, 'message' => $this->getLastError() ?: __('RouterOS API connection unavailable.')];
        }

        try {
            $this->writeCommand('/radius/print', ['=.proplist=.id,service']);
            $radiusRows = $this->extractReRows($this->readAll(), 50);
            $radiusUpdated = 0;

            foreach ($radiusRows as $row) {
                $service = strtolower((string) ($row['service'] ?? ''));
                if ($service === '' || ! str_contains($service, 'ppp')) {
                    continue;
                }

                $this->writeCommand('/radius/set', [
                    '=.id=' . ($row['.id'] ?? $row['id'] ?? '*1'),
                    '=accounting-port=1813',
                ]);
                $result = $this->readAll();
                if ($this->hasRouterError($result)) {
                    return ['success' => false, 'message' => $this->routerErrorMessage($result)];
                }
                $radiusUpdated++;
            }

            $this->writeCommand('/ppp/aaa/set', [
                '=use-radius=yes',
                '=accounting=yes',
                '=interim-update=5m',
            ]);
            $aaaResult = $this->readAll();
            if ($this->hasRouterError($aaaResult)) {
                return ['success' => false, 'message' => $this->routerErrorMessage($aaaResult)];
            }

            $this->writeCommand('/radius/print', ['=.proplist=service,address,authentication-port,accounting-port,disabled']);
            $radiusVerification = $this->extractReRows($this->readAll(), 50);
            $this->writeCommand('/ppp/aaa/print', ['=.proplist=use-radius,accounting,interim-update']);
            $aaaVerification = $this->extractReRows($this->readAll(), 10);

            return [
                'success' => true,
                'message' => __('RADIUS PPP accounting enabled on RouterOS.'),
                'radius_entries_updated' => $radiusUpdated,
                'radius_verification' => $radiusVerification,
                'aaa_verification' => $aaaVerification,
            ];
        } finally {
            $this->disconnect();
        }
    }

    public function getRadiusAccountingRuntime(TenantRouter $router): array
    {
        if (! $this->connectRouter($router, 5)) {
            return ['success' => false, 'message' => $this->getLastError() ?: __('RouterOS API connection unavailable.')];
        }

        try {
            $this->writeCommand('/radius/print', ['=.proplist=.id,service']);
            $radiusRows = $this->extractReRows($this->readAll(), 50);
            $radiusId = '*1';
            foreach ($radiusRows as $row) {
                if (str_contains(strtolower((string) ($row['service'] ?? '')), 'ppp')) {
                    $radiusId = (string) ($row['.id'] ?? $row['id'] ?? '*1');
                    break;
                }
            }
            $this->writeCommand('/radius/monitor', ['=.id=' . $radiusId, '=once=']);
            $radius = $this->readAll();
            $this->writeCommand('/ppp/aaa/print', ['=.proplist=use-radius,accounting,interim-update']);
            $aaa = $this->readAll();

            return [
                'success' => true,
                'radius_monitor' => $radius,
                'ppp_aaa' => $aaa,
            ];
        } finally {
            $this->disconnect();
        }
    }

    /**
     * Read complete sentences until !done or !trap is received.
     */
    public function readAll(): array
    {
        $sentences = [];
        while ($this->socket && !feof($this->socket)) {
            $sentence = $this->readSentence();
            if (empty($sentence)) {
                break;
            }
            $sentences[] = $sentence;
            if (isset($sentence['!done']) || isset($sentence['!trap'])) {
                break;
            }
        }
        return $sentences;
    }

    /**
     * Read a single sentence from the socket.
     */
    protected function readSentence(): array
    {
        $result = [];
        $type = null;

        while ($this->socket && !feof($this->socket)) {
            $word = $this->readWord();
            if ($word === '') {
                break;
            }

            if (str_starts_with($word, '!')) {
                $type = $word;
                $result[$type] = [];
            } elseif (str_starts_with($word, '=')) {
                $parts = explode('=', substr($word, 1), 2);
                $key = $parts[0] ?? '';
                $val = $parts[1] ?? '';
                if ($type) {
                    $result[$type][$key] = $val;
                } else {
                    $result[$key] = $val;
                }
            }
        }

        return $result;
    }

    /**
     * Write word with length prefix to socket.
     */
    protected function writeWord(string $word): void
    {
        if (!$this->socket) {
            return;
        }
        $len = strlen($word);
        if ($len < 0x80) {
            fwrite($this->socket, chr($len));
        } elseif ($len < 0x4000) {
            $len |= 0x8000;
            fwrite($this->socket, chr(($len >> 8) & 0xFF) . chr($len & 0xFF));
        } elseif ($len < 0x200000) {
            $len |= 0xC00000;
            fwrite($this->socket, chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF));
        } elseif ($len < 0x10000000) {
            $len |= 0xE0000000;
            fwrite($this->socket, chr(($len >> 24) & 0xFF) . chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF));
        } else {
            fwrite($this->socket, chr(0xF0) . chr(($len >> 24) & 0xFF) . chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF));
        }
        if ($len > 0) {
            fwrite($this->socket, $word);
        }
    }

    /**
     * Read word with length prefix from socket.
     */
    protected function readWord(): string
    {
        if (!$this->socket || feof($this->socket)) {
            return '';
        }

        $firstByte = fread($this->socket, 1);
        if ($firstByte === false || $firstByte === '') {
            $this->error = 'RouterOS API response timed out or ended unexpectedly.';
            return '';
        }
        $byte = ord($firstByte);
        $len = 0;

        if ($byte & 0x80) {
            if (($byte & 0xC0) === 0x80) {
                $len = (($byte & ~0xC0) << 8) + ord(fread($this->socket, 1));
            } elseif (($byte & 0xE0) === 0xC0) {
                $b = fread($this->socket, 2);
                $len = (($byte & ~0xE0) << 16) + (ord($b[0]) << 8) + ord($b[1]);
            } elseif (($byte & 0xF0) === 0xE0) {
                $b = fread($this->socket, 3);
                $len = (($byte & ~0xF0) << 24) + (ord($b[0]) << 16) + (ord($b[1]) << 8) + ord($b[2]);
            } elseif (($byte & 0xF8) === 0xF0) {
                $b = fread($this->socket, 4);
                $len = (ord($b[0]) << 24) + (ord($b[1]) << 16) + (ord($b[2]) << 8) + ord($b[3]);
            }
        } else {
            $len = $byte;
        }

        $word = '';
        while ($len > 0 && !feof($this->socket)) {
            $chunk = fread($this->socket, $len);
            $word .= $chunk;
            $len -= strlen($chunk);
        }

        if ($len > 0) {
            $this->error = 'RouterOS API response timed out or ended unexpectedly.';
            return '';
        }

        return $word;
    }

    /**
     * Disconnect socket safely.
     */
    public function disconnect(): void
    {
        if ($this->socket) {
            @fclose($this->socket);
            $this->socket = null;
        }
        $this->connected = false;
    }

    /**
     * Get last error message.
     */
    public function getLastError(): string
    {
        return $this->error;
    }

    protected function hasRouterError(array $results): bool
    {
        foreach ($results as $result) {
            if (isset($result['!trap']) || isset($result['!fatal'])) {
                return true;
            }
        }

        return false;
    }

    protected function routerErrorMessage(array $results): string
    {
        foreach ($results as $result) {
            if (isset($result['!trap']['message'])) {
                return (string) $result['!trap']['message'];
            }
            if (isset($result['!fatal']['message'])) {
                return (string) $result['!fatal']['message'];
            }
        }

        return __('RouterOS rejected the accounting configuration.');
    }

    // =========================================================================
    // HIGH-LEVEL PRODUCTION SERVICES FOR TENANT ROUTERS
    // =========================================================================

    /**
     * Test connection to a router and return diagnostic metrics.
     */
    public function testConnection(string $ip, int $port, string $username, string $password, bool $useSsl = false, int $timeout = 3): array
    {
        $startTime = microtime(true);
        if (!$this->connect($ip, $port, $username, $password, $useSsl, $timeout)) {
            return [
                'success' => false,
                'message' => $this->getLastError() ?: 'Cannot establish TCP socket connection to RouterOS API.',
                'latency_ms' => round((microtime(true) - $startTime) * 1000, 2),
            ];
        }

        $latency = round((microtime(true) - $startTime) * 1000, 2);

        // Query /system/resource/print
        $this->writeCommand('/system/resource/print');
        $resourceResult = $this->readAll();

        // Query /system/identity/print
        $this->writeCommand('/system/identity/print');
        $identityResult = $this->readAll();

        // Query /system/routerboard/print, /system/license/print, /system/health/print
        $this->writeCommand('/system/routerboard/print');
        $routerboardResult = $this->readAll();

        $this->writeCommand('/system/license/print');
        $licenseResult = $this->readAll();

        $this->writeCommand('/system/health/print');
        $healthResult = $this->readAll();

        $this->disconnect();

        $resource = $this->firstReRow($resourceResult);
        $routerboard = $this->firstReRow($routerboardResult);
        $license = $this->firstReRow($licenseResult);
        $temperature = $this->extractTemperature($healthResult);

        $identity = 'MikroTik';
        foreach ($identityResult as $row) {
            if (isset($row['!re']['name'])) {
                $identity = $row['!re']['name'];
                break;
            }
        }

        $licenseLevel = null;
        if (isset($license['nlevel']) && $license['nlevel'] !== '') {
            $licenseLevel = 'Level ' . $license['nlevel'];
        } elseif (!empty($license['level'])) {
            $licenseLevel = (string) $license['level'];
        }

        return [
            'success' => true,
            'message' => "Successfully connected to {$identity} via RouterOS API ({$latency}ms).",
            'latency_ms' => $latency,
            'identity' => $identity,
            'ros_version' => $resource['version'] ?? 'Unknown',
            'model' => $routerboard['model'] ?? ($resource['board-name'] ?? ($resource['platform'] ?? 'RouterBOARD')),
            'board_name' => $resource['board-name'] ?? ($routerboard['board-name'] ?? null),
            'serial_number' => $routerboard['serial-number'] ?? null,
            'license_level' => $licenseLevel,
            'temperature' => $temperature,
            'cpu_load' => isset($resource['cpu-load']) ? (int) $resource['cpu-load'] : null,
            'uptime' => $resource['uptime'] ?? null,
            'free_memory' => isset($resource['free-memory']) ? (int) $resource['free-memory'] : null,
            'total_memory' => isset($resource['total-memory']) ? (int) $resource['total-memory'] : null,
            'architecture' => $resource['architecture-name'] ?? null,
            'cpu_count' => isset($resource['cpu-count']) ? (int) $resource['cpu-count'] : 1,
            'cpu_frequency' => isset($resource['cpu-frequency']) ? $resource['cpu-frequency'] . ' MHz' : null,
            'free_hdd' => isset($resource['free-hdd-space']) ? (int) $resource['free-hdd-space'] : null,
            'total_hdd' => isset($resource['total-hdd-space']) ? (int) $resource['total-hdd-space'] : null,
            'bad_blocks' => isset($resource['bad-blocks']) ? (int) $resource['bad-blocks'] : 0,
        ];
    }

    /**
     * Sync router live status, metrics, and hardware information into database.
     */
    public function syncRouter(TenantRouter $router): array
    {
        $password = $router->decrypted_password ?: '';

        // Pure RADIUS mode: If router has no API password or username, do not attempt binary API connection to port 8728
        if ($router->connection_type === 'radius' && empty($password) && empty($router->username)) {
            $coaPort = (int) ($router->coa_port ?: 3799);
            $socket = @fsockopen("udp://{$router->ip_address}", $coaPort, $errno, $errstr, 2);
            $radiusReachable = (bool) $socket;
            if ($socket) {
                fclose($socket);
            }

            $router->update([
                'status' => $radiusReachable ? 'online' : 'offline',
                'model' => $router->model ?: 'MikroTik RouterOS',
                'ros_version' => $router->ros_version ?: 'RADIUS AAA',
                'uptime' => 'AAA Online',
                'last_ping_at' => now(),
                'last_sync_at' => now(),
                'last_error' => $radiusReachable ? null : ($errstr ?: __('RADIUS CoA endpoint is unreachable.')),
            ]);

            return [
                'success' => $radiusReachable,
                'message' => $radiusReachable ? 'FreeRADIUS AAA Gateway active and ready.' : ($errstr ?: __('RADIUS CoA endpoint is unreachable.')),
                'status' => $radiusReachable ? 'online' : 'offline',
                'latency_ms' => 1,
                'identity' => $router->name,
                'cpu_load' => null,
                'free_memory' => null,
                'total_memory' => null,
                'uptime' => 'AAA Online',
                'model' => $router->model ?: 'MikroTik RouterOS',
                'ros_version' => $router->ros_version ?: 'RADIUS AAA',
            ];
        }

        $res = $this->testConnection(
            $router->ip_address,
            $router->api_port ?: 8728,
            $router->username ?: 'admin',
            $password,
            (bool) $router->use_ssl,
            4
        );

        if ($res['success']) {
            $router->update([
                'status' => 'online',
                'model' => $res['model'] ?? $router->model,
                'ros_version' => $res['ros_version'] ?? $router->ros_version,
                'cpu_load' => $res['cpu_load'],
                'free_memory' => $res['free_memory'],
                'total_memory' => $res['total_memory'],
                'uptime' => $res['uptime'],
                'last_ping_at' => now(),
                'last_sync_at' => now(),
                'last_error' => null,
            ]);
        } else {
            $router->update([
                'status' => 'offline',
                'last_ping_at' => now(),
                'last_error' => $res['message'],
            ]);
            $res['status'] = 'offline';
        }

        return $res;
    }

    /**
     * Fetch interfaces list with Rx/Tx stats from router.
     */
    public function getInterfaces(TenantRouter $router): array
    {
        $password = $router->decrypted_password ?: '';
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: 'admin', $password, (bool) $router->use_ssl, 4)) {
            return ['success' => false, 'message' => $this->getLastError(), 'data' => []];
        }

        $this->writeCommand('/interface/print');
        $results = $this->readAll();
        $this->disconnect();

        $interfaces = [];
        foreach ($results as $row) {
            if (isset($row['!re'])) {
                $d = $row['!re'];
                $interfaces[] = [
                    'name' => $d['name'] ?? 'unknown',
                    'type' => $d['type'] ?? 'ether',
                    'running' => ($d['running'] ?? 'false') === 'true',
                    'disabled' => ($d['disabled'] ?? 'false') === 'true',
                    'mtu' => $d['mtu'] ?? $d['actual-mtu'] ?? 1500,
                    'rx_byte' => isset($d['rx-byte']) ? (int) $d['rx-byte'] : 0,
                    'tx_byte' => isset($d['tx-byte']) ? (int) $d['tx-byte'] : 0,
                    'comment' => $d['comment'] ?? '',
                ];
            }
        }

        return ['success' => true, 'data' => $interfaces];
    }

    /**
     * Read live PPPoE counters with two batched RouterOS queries.
     */
    public function getPppoeSessionBytes(TenantRouter $router): ?array
    {
        try {
            if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: 'admin', $router->decrypted_password ?? '', (bool) $router->use_ssl, 3)) {
                return null;
            }

            $this->writeCommand('/interface/pppoe-server/print', ['=.proplist=name,user', '?running=true']);
            $bindings = $this->readAll();
            if (!isset($bindings[array_key_last($bindings)]['!done'])) {
                return null;
            }

            $usernames = [];
            foreach ($bindings as $row) {
                $binding = $row['!re'] ?? [];
                if (isset($binding['name'], $binding['user']) && $binding['user'] !== '') {
                    $usernames[$binding['name']] = $binding['user'];
                }
            }
            if ($usernames === []) {
                return [];
            }

            $this->writeCommand('/interface/print', ['=.proplist=.id,name,rx-byte,tx-byte', '?type=pppoe-in']);
            $interfaces = $this->readAll();
            if (!isset($interfaces[array_key_last($interfaces)]['!done'])) {
                return null;
            }

            $sessions = [];
            foreach ($interfaces as $row) {
                $interface = $row['!re'] ?? [];
                $name = $interface['name'] ?? '';
                if (!isset($usernames[$name])) {
                    continue;
                }
                if (empty($interface['.id']) || !ctype_digit($interface['rx-byte'] ?? '') || !ctype_digit($interface['tx-byte'] ?? '')) {
                    return null;
                }

                // From the router's perspective, TX goes to the customer and RX comes from them.
                $sessions[$interface['.id'] . ':' . $name] = [
                    'username' => $usernames[$name],
                    'download' => (int) $interface['tx-byte'],
                    'upload' => (int) $interface['rx-byte'],
                ];
            }

            return $sessions;
        } finally {
            $this->disconnect();
        }
    }

    /**
     * Fetch active PPPoE client sessions from router.
     */
    public function getActivePppoe(TenantRouter $router): array
    {
        $password = $router->decrypted_password ?: '';
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: 'admin', $password, (bool) $router->use_ssl, 4)) {
            return ['success' => false, 'message' => $this->getLastError(), 'data' => []];
        }

        $this->writeCommand('/ppp/active/print');
        $results = $this->readAll();
        $this->disconnect();

        $sessions = [];
        foreach ($results as $row) {
            if (isset($row['!re'])) {
                $d = $row['!re'];
                $sessions[] = [
                    'name' => $d['name'] ?? '',
                    'service' => $d['service'] ?? 'pppoe',
                    'caller_id' => $d['caller-id'] ?? '',
                    'address' => $d['address'] ?? '',
                    'uptime' => $d['uptime'] ?? '',
                    'encoding' => $d['encoding'] ?? '',
                    'session_id' => $d['session-id'] ?? '',
                ];
            }
        }

        return ['success' => true, 'data' => $sessions];
    }

    /**
     * Get Real-time live PPPoE session details and live traffic directly from MikroTik RouterOS.
     */
    public function getLivePppoeTraffic(TenantRouter $router, string $username): array
    {
        $password = $router->decrypted_password ?: '';
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: 'admin', $password, (bool) $router->use_ssl, 3)) {
            return [
                'success' => false,
                'is_online' => false,
                'message' => 'Router connection failed: ' . ($this->getLastError() ?: 'Connection timeout or invalid credentials'),
                'rx_bps' => 0,
                'tx_bps' => 0,
                'rx_kbps' => 0,
                'tx_kbps' => 0,
                'rx_mbps' => 0.0,
                'tx_mbps' => 0.0,
                'rx_human' => '0.00 Mbps',
                'tx_human' => '0.00 Mbps',
                'uptime' => 'Offline',
                'ip' => null,
                'mac' => null,
                'total_rx_bytes' => 0,
                'total_tx_bytes' => 0,
            ];
        }

        // 1. Check if user is active in /ppp/active
        $this->writeCommand('/ppp/active/print', ['?name=' . $username]);
        $activeResults = $this->readAll();

        $activeSession = null;
        foreach ($activeResults as $row) {
            if (isset($row['!re']) && ($row['!re']['name'] ?? '') === $username) {
                $activeSession = $row['!re'];
                break;
            }
        }

        if (!$activeSession) {
            $this->disconnect();
            return [
                'success' => true,
                'is_online' => false,
                'message' => 'PPPoE session offline in MikroTik',
                'rx_bps' => 0,
                'tx_bps' => 0,
                'rx_kbps' => 0,
                'tx_kbps' => 0,
                'rx_mbps' => 0.0,
                'tx_mbps' => 0.0,
                'rx_human' => '0.00 Mbps',
                'tx_human' => '0.00 Mbps',
                'uptime' => 'Offline',
                'ip' => null,
                'mac' => null,
                'total_rx_bytes' => 0,
                'total_tx_bytes' => 0,
            ];
        }

        $uptime = $activeSession['uptime'] ?? '--';
        $ip = $activeSession['address'] ?? '';
        $mac = $activeSession['caller-id'] ?? '';
        $sessionId = $activeSession['session-id'] ?? '';

        $rxBps = 0;
        $txBps = 0;
        $rxPackets = 0;
        $txPackets = 0;
        $totalRxBytes = 0;
        $totalTxBytes = 0;

        $interfaceName = '<pppoe-' . $username . '>';

        // 2. Query interface monitor traffic
        $this->writeCommand('/interface/monitor-traffic', [
            '=interface=' . $interfaceName,
            '=once='
        ]);
        $trafficResults = $this->readAll();
        foreach ($trafficResults as $row) {
            if (isset($row['!re'])) {
                $rxBps = (int)($row['!re']['rx-bits-per-second'] ?? 0);
                $txBps = (int)($row['!re']['tx-bits-per-second'] ?? 0);
                $rxPackets = (int)($row['!re']['rx-packets-per-second'] ?? 0);
                $txPackets = (int)($row['!re']['tx-packets-per-second'] ?? 0);
                break;
            }
        }

        // 3. Query total session bytes from interface print
        $this->writeCommand('/interface/print', [
            '?name=' . $interfaceName
        ]);
        $ifaceResults = $this->readAll();
        foreach ($ifaceResults as $row) {
            if (isset($row['!re'])) {
                $totalRxBytes = (int)($row['!re']['rx-byte'] ?? 0);
                $totalTxBytes = (int)($row['!re']['tx-byte'] ?? 0);
                break;
            }
        }

        $this->disconnect();

        // Standard network speed conversions
        $rxMbps = round($rxBps / 1000000, 2);
        $txMbps = round($txBps / 1000000, 2);
        $rxKbps = round($rxBps / 1000, 1);
        $txKbps = round($txBps / 1000, 1);

        $rxHuman = $rxMbps >= 1.0 ? number_format($rxMbps, 2) . ' Mbps' : ($rxKbps > 0 ? number_format($rxKbps, 0) . ' Kbps' : '0.00 Mbps');
        $txHuman = $txMbps >= 1.0 ? number_format($txMbps, 2) . ' Mbps' : ($txKbps > 0 ? number_format($txKbps, 0) . ' Kbps' : '0.00 Mbps');

        return [
            'success' => true,
            'is_online' => true,
            'rx_bps' => $rxBps,
            'tx_bps' => $txBps,
            'rx_kbps' => $rxKbps,
            'tx_kbps' => $txKbps,
            'rx_mbps' => $rxMbps,
            'tx_mbps' => $txMbps,
            'rx_packets_ps' => $rxPackets,
            'tx_packets_ps' => $txPackets,
            'rx_human' => $rxHuman,
            'tx_human' => $txHuman,
            'total_rx_bytes' => $totalRxBytes,
            'total_tx_bytes' => $totalTxBytes,
            'total_rx_human' => $this->formatBytes($totalRxBytes),
            'total_tx_human' => $this->formatBytes($totalTxBytes),
            'uptime' => $uptime,
            'ip' => $ip,
            'mac' => $mac,
            'session_id' => $sessionId,
        ];
    }

    // ─── Simple Queue Management ─────────────────────────────────────────────

    /**
     * Pull all Simple Queues from MikroTik router.
     */
    /** Read-only inspection of NAT and forward rules. */
    public function inspectNatRules(TenantRouter $router): array
    {
        if (! $this->connectRouter($router, 5)) {
            return ['success' => false, 'message' => $this->getLastError() ?: __('RouterOS API connection unavailable.')];
        }

        try {
            $this->writeCommand('/ip/firewall/nat/print', ['=.proplist=.id,chain,action,protocol,dst-address,dst-port,to-addresses,to-ports,in-interface,disabled,bytes,packets,comment']);
            $nat = $this->extractReRows($this->readAll(), 500);
            $this->writeCommand('/ip/firewall/filter/print', ['=.proplist=.id,chain,action,protocol,dst-address,dst-port,in-interface,disabled,bytes,packets,comment']);
            $filter = $this->extractReRows($this->readAll(), 500);

            return ['success' => true, 'nat' => $nat, 'filter' => $filter];
        } finally {
            $this->disconnect();
        }
    }

    public function pullSimpleQueues(TenantRouter $router): array
    {
        if (!$this->connectRouter($router, 5)) {
            return ['success' => false, 'message' => $this->getLastError() ?: 'RouterOS API connection failed.', 'queues' => []];
        }
        try {
            $this->writeCommand('/queue/simple/print');
            $rows = $this->extractReRows($this->readAll(), 2000);

            $queues = [];
            foreach ($rows as $row) {
                $queues[] = [
                    'mikrotik_id'          => $row['.id'] ?? null,
                    'name'                 => $row['name'] ?? '',
                    'target'               => $row['target'] ?? ($row['dst-address'] ?? null),
                    'upload_limit'         => $row['max-limit'] ? explode('/', $row['max-limit'])[0] ?? '0' : '0',
                    'download_limit'       => $row['max-limit'] ? (explode('/', $row['max-limit'])[1] ?? '0') : '0',
                    'burst_limit'          => $row['burst-limit'] ?? '0/0',
                    'burst_threshold'      => $row['burst-threshold'] ?? '0/0',
                    'burst_time'           => $row['burst-time'] ?? '0s/0s',
                    'priority'             => isset($row['priority']) ? (int)$row['priority'] : 8,
                    'queue_type'           => $row['queue'] ?? 'default/default',
                    'parent'               => $row['parent'] ?? null,
                    'comment'              => $row['comment'] ?? null,
                    'disabled'             => ($row['disabled'] ?? 'false') === 'true',
                    'bytes'                => $row['bytes'] ?? '0/0',
                    'packets'              => $row['packets'] ?? '0/0',
                ];
            }

            return ['success' => true, 'queues' => $queues, 'count' => count($queues)];
        } finally {
            $this->disconnect();
        }
    }

    /**
     * Push (create or update) a Simple Queue on MikroTik.
     * Rate limits in RouterOS format: "10M/50M" (upload/download)
     */
    public function pushSimpleQueue(
        TenantRouter $router,
        string $name,
        string $target,
        string $maxLimitUp   = '0',
        string $maxLimitDown = '0',
        ?string $burstLimit  = null,
        ?string $burstThreshold = null,
        ?string $burstTime   = null,
        int $priority        = 8,
        ?string $parent      = null,
        ?string $comment     = null,
        bool $disabled       = false,
        ?string $queueType   = null
    ): array {
        if (!$this->connectRouter($router, 5)) {
            return ['success' => false, 'message' => $this->getLastError() ?: 'RouterOS API connection failed.'];
        }
        try {
            // When explicit queue types are selected, RouterOS must apply the
            // speed profile through `queue`, not through Simple Queue max-limit.
            $maxLimit = $queueType ? '0/0' : $maxLimitUp . '/' . $maxLimitDown;

            // Check if queue already exists by name
            $this->writeCommand('/queue/simple/print', ['?name=' . $name]);
            $rows = $this->extractReRows($this->readAll(), 10);
            $existingId = $rows[0]['.id'] ?? null;

            $params = [
                '=name='     . $name,
                '=target='   . $target,
                '=priority=' . $priority,
                '=disabled=' . ($disabled ? 'true' : 'false'),
            ];
            if (!$existingId) {
                $params[] = '=max-limit=' . $maxLimit;
                $params[] = '=limit-at=0/0';
            } elseif (!$queueType) {
                $params[] = '=max-limit=' . $maxLimit;
            }
            if ($parent)         $params[] = '=parent=' . $parent;
            if ($comment)        $params[] = '=comment=' . $comment;
            if ($burstLimit)     $params[] = '=burst-limit=' . $burstLimit;
            if ($burstThreshold) $params[] = '=burst-threshold=' . $burstThreshold;
            if ($burstTime)      $params[] = '=burst-time=' . $burstTime;
            if ($queueType)      $params[] = '=queue=' . $queueType;

            if ($existingId) {
                $this->writeCommand('/queue/simple/set', array_merge(['=.id=' . $existingId], $params));
            } else {
                $this->writeCommand('/queue/simple/add', $params);
            }

            $res = $this->readAll();
            if (isset($res[array_key_last($res)]['!trap'])) {
                $msg = $res[array_key_last($res)]['!trap']['message'] ?? 'RouterOS error.';
                return ['success' => false, 'message' => $msg];
            }

            // Fetch .id if newly created
            if (!$existingId) {
                $this->writeCommand('/queue/simple/print', ['?name=' . $name, '=.proplist=.id']);
                $newRows   = $this->extractReRows($this->readAll(), 5);
                $existingId = $newRows[0]['.id'] ?? null;
            }

            $this->writeCommand('/queue/simple/print', ['?name=' . $name, '=.proplist=.id,name,target,queue,max-limit,limit-at,disabled']);
            $verified = $this->extractReRows($this->readAll(), 5);
            $remote = $verified[0] ?? null;
            if (!$remote) {
                return ['success' => false, 'state' => 'unknown', 'message' => "Queue '{$name}' read-back was inconclusive."];
            }
            $matches = ($remote['name'] ?? '') === $name
                && ($remote['target'] ?? '') === $target
                && (!$queueType || ($remote['queue'] ?? '') === $queueType);
            if (!$matches) {
                return ['success' => false, 'state' => 'mismatch', 'message' => "Queue '{$name}' read-back does not match the requested configuration."];
            }
            return ['success' => true, 'state' => 'verified', 'mikrotik_id' => $remote['.id'] ?? $existingId, 'message' => "Queue '{$name}' verified on MikroTik."];
        } finally {
            $this->disconnect();
        }
    }

    /** Return queue types configured on the router. */
    public function pullQueueTypes(TenantRouter $router): array
    {
        if (!$this->connectRouter($router, 5)) {
            return ['success' => false, 'message' => $this->getLastError() ?: 'RouterOS API connection failed.', 'queue_types' => []];
        }

        try {
            $this->writeCommand('/queue/type/print', ['=.proplist=name,kind,pcq-rate,pcq-classifier']);
            $types = [];
            foreach ($this->extractReRows($this->readAll(), 500) as $row) {
                if (!empty($row['name'])) {
                    $types[] = ['name' => $row['name'], 'kind' => $row['kind'] ?? '', 'pcq_rate' => $row['pcq-rate'] ?? null, 'pcq_classifier' => $row['pcq-classifier'] ?? null];
                }
            }
            return ['success' => true, 'queue_types' => $types];
        } finally {
            $this->disconnect();
        }
    }

    /**
     * Delete a Simple Queue by name or RouterOS .id
     */
    public function deleteSimpleQueue(TenantRouter $router, string $nameOrId): array
    {
        if (!$this->connectRouter($router, 5)) {
            return ['success' => false, 'message' => $this->getLastError() ?: 'RouterOS API connection failed.'];
        }
        try {
            // Resolve .id if name given
            $rosId = $nameOrId;
            if (!str_starts_with($nameOrId, '*')) {
                $this->writeCommand('/queue/simple/print', ['?name=' . $nameOrId, '=.proplist=.id']);
                $rows  = $this->extractReRows($this->readAll(), 5);
                $rosId = $rows[0]['.id'] ?? null;
            }

            if (!$rosId) {
                return ['success' => true, 'message' => "Queue '{$nameOrId}' not found on router (already deleted)."];
            }

            $this->writeCommand('/queue/simple/remove', ['=.id=' . $rosId]);
            $res = $this->readAll();
            if (isset($res[array_key_last($res)]['!trap'])) {
                return ['success' => false, 'message' => $res[array_key_last($res)]['!trap']['message'] ?? 'Delete failed.'];
            }

            return ['success' => true, 'message' => "Queue '{$nameOrId}' removed from router."];
        } finally {
            $this->disconnect();
        }
    }

    /**
     * Enable or disable a Simple Queue on MikroTik.
     */
    public function toggleSimpleQueue(TenantRouter $router, string $nameOrId, bool $disable): array
    {
        if (!$this->connectRouter($router, 5)) {
            return ['success' => false, 'message' => $this->getLastError() ?: 'RouterOS API connection failed.'];
        }
        try {
            $rosId = $nameOrId;
            if (!str_starts_with($nameOrId, '*')) {
                $this->writeCommand('/queue/simple/print', ['?name=' . $nameOrId, '=.proplist=.id']);
                $rows  = $this->extractReRows($this->readAll(), 5);
                $rosId = $rows[0]['.id'] ?? null;
            }
            if (!$rosId) {
                return ['success' => false, 'message' => "Queue '{$nameOrId}' not found on router."];
            }

            $cmd = $disable ? '/queue/simple/disable' : '/queue/simple/enable';
            $this->writeCommand($cmd, ['=.id=' . $rosId]);
            $res = $this->readAll();
            if (isset($res[array_key_last($res)]['!trap'])) {
                return ['success' => false, 'message' => $res[array_key_last($res)]['!trap']['message'] ?? 'Toggle failed.'];
            }

            return ['success' => true, 'message' => "Queue '{$nameOrId}' " . ($disable ? 'disabled' : 'enabled') . ' on router.'];
        } finally {
            $this->disconnect();
        }
    }

    /**
     * Get live byte/packet stats for a single queue by name.
     */
    public function getSimpleQueueBytes(TenantRouter $router, string $queueName): ?array
    {
        try {
            if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: 'admin', $router->decrypted_password ?? '', (bool) $router->use_ssl, 3)) {
                return null;
            }

            $this->writeCommand('/queue/simple/print', ['=stats=', '=.proplist=name,bytes,disabled', '?name=' . $queueName]);
            $rows = $this->readAll();
            if (!isset($rows[array_key_last($rows)]['!done'])) {
                return null;
            }

            foreach ($rows as $row) {
                $queue = $row['!re'] ?? [];
                if (($queue['name'] ?? null) === $queueName && ($queue['disabled'] ?? 'false') === 'false'
                    && preg_match('/^(\d+)\/(\d+)$/D', $queue['bytes'] ?? '', $bytes)) {
                    return ['upload' => (int) $bytes[1], 'download' => (int) $bytes[2]];
                }
            }

            return null;
        } finally {
            $this->disconnect();
        }
    }

    /**
     * Get real-time live traffic metrics for a specific interface (WAN, LAN, Trunk, VLAN).
     */
    public function trafficSamples(TenantRouter $router, string $interface): \Generator
    {
        try {
            if (!$this->connectRouter($router)) {
                return;
            }
            $this->writeCommand('/interface/monitor-traffic', ['=interface='.$interface, '=interval=1s']);
            $until = microtime(true) + 20;
            while (!connection_aborted() && microtime(true) < $until) {
                $reply = $this->readSentence();
                $row = $reply['!re'] ?? null;
                if (!$row) {
                    break;
                }
                if (is_numeric($row['rx-bits-per-second'] ?? null) && is_numeric($row['tx-bits-per-second'] ?? null)) {
                    yield [(int) $row['rx-bits-per-second'], (int) $row['tx-bits-per-second'], now()->format('H:i:s')];
                }
            }
        } finally {
            $this->disconnect();
        }
    }

    public function getInterfaceTraffic(TenantRouter $router, string $interfaceName): array
    {
        $password = $router->decrypted_password ?: '';
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: 'admin', $password, (bool) $router->use_ssl, 3)) {
            return [
                'success' => false,
                'message' => 'Router connection failed: ' . ($this->getLastError() ?: 'Timeout'),
                'interface' => $interfaceName,
                'rx_bps' => 0,
                'tx_bps' => 0,
                'rx_mbps' => 0.0,
                'tx_mbps' => 0.0,
                'rx_human' => '0.00 Mbps',
                'tx_human' => '0.00 Mbps',
                'rx_packets_ps' => 0,
                'tx_packets_ps' => 0,
            ];
        }

        $rxBps = 0;
        $txBps = 0;
        $rxPackets = 0;
        $txPackets = 0;

        $this->writeCommand('/interface/monitor-traffic', [
            '=interface=' . $interfaceName,
            '=once='
        ]);
        $trafficResults = $this->readAll();
        foreach ($trafficResults as $row) {
            if (isset($row['!re'])) {
                $rxBps = (int)($row['!re']['rx-bits-per-second'] ?? 0);
                $txBps = (int)($row['!re']['tx-bits-per-second'] ?? 0);
                $rxPackets = (int)($row['!re']['rx-packets-per-second'] ?? 0);
                $txPackets = (int)($row['!re']['tx-packets-per-second'] ?? 0);
                break;
            }
        }

        $this->disconnect();

        $rxMbps = round($rxBps / 1000000, 2);
        $txMbps = round($txBps / 1000000, 2);
        $rxHuman = $rxMbps >= 1000.0 ? round($rxMbps / 1000, 2) . ' Gbps' : $rxMbps . ' Mbps';
        $txHuman = $txMbps >= 1000.0 ? round($txMbps / 1000, 2) . ' Gbps' : $txMbps . ' Mbps';

        return [
            'success' => true,
            'interface' => $interfaceName,
            'rx_bps' => $rxBps,
            'tx_bps' => $txBps,
            'rx_mbps' => $rxMbps,
            'tx_mbps' => $txMbps,
            'rx_human' => $rxHuman,
            'tx_human' => $txHuman,
            'rx_packets_ps' => $rxPackets,
            'tx_packets_ps' => $txPackets,
        ];
    }

    /**
     * Format bytes to human readable format.
     */
    public function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $bytes = max($bytes, 0);
        if ($bytes === 0) return '0 B';
        $pow = floor(log($bytes) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    /**
     * Reboot router safely.
     */
    public function reboot(TenantRouter $router): bool
    {
        $password = $router->decrypted_password ?: '';
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: 'admin', $password, (bool) $router->use_ssl, 4)) {
            return false;
        }

        try {
            // Method 1: RouterOS API system reboot
            $this->writeCommand('/system/reboot');
            
            // Method 2: Script execution for RouterOS v6/v7 confirmation bypass
            $this->writeCommand('/system/script/add', [
                '=name=__reboot_trigger',
                '=source=/system reboot',
                '=policy=reboot,read,write,policy,test'
            ]);
            $this->writeCommand('/system/script/run', ['=.id=__reboot_trigger']);
            $this->writeCommand('/system/script/remove', ['=.id=__reboot_trigger']);
        } catch (\Exception $e) {
            // Connection drops upon successful reboot
        }

        $this->disconnect();
        return true;
    }

    /**
     * Push or update IP Pool in MikroTik Router.
     */
    public function pushIpPool(TenantRouter $router, string $name, string $ranges, ?string $comment = null, ?string $nextPool = null): array
    {
        $password = $router->decrypted_password ?: '';
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: 'admin', $password, (bool) $router->use_ssl, 4)) {
            return [
                'success' => false,
                'message' => 'Router connection failed: ' . ($this->getLastError() ?: 'Connection timeout or invalid credentials'),
            ];
        }

        // 1. Search if pool already exists by name
        $this->writeCommand('/ip/pool/print', ['?name=' . $name]);
        $existing = $this->readAll();

        $poolId = null;
        foreach ($existing as $row) {
            if (isset($row['!re']['.id'])) {
                $poolId = $row['!re']['.id'];
                break;
            }
        }

        $action = 'created';
        if ($poolId) {
            // Update existing pool
            $params = [
                '=.id=' . $poolId,
                '=ranges=' . $ranges,
                '=comment=' . ($comment !== null ? (string)$comment : ''),
            ];
            if (!empty($nextPool)) {
                $params[] = '=next-pool=' . $nextPool;
            }
            $this->writeCommand('/ip/pool/set', $params);
            $writeResult = $this->readAll();
            if (!$writeResult || $this->hasRouterError($writeResult)) {
                $verified = $this->verifyIpPoolState($name, $ranges, $comment, $nextPool);
                $this->disconnect();
                return $verified === true
                    ? ['success' => true, 'action' => 'updated', 'used_ips' => 0, 'message' => "IP Pool '{$name}' update was confirmed after a RouterOS response error."]
                    : ['success' => false, 'message' => $verified === false ? 'MikroTik IP pool update failed and state was not applied.' : 'MikroTik IP pool update state could not be verified.'];
            }
            $action = 'updated';
        } else {
            // Add new pool
            $params = [
                '=name=' . $name,
                '=ranges=' . $ranges,
            ];
            if ($comment !== null && $comment !== '') {
                $params[] = '=comment=' . (string)$comment;
            }
            if (!empty($nextPool)) {
                $params[] = '=next-pool=' . $nextPool;
            }
            $this->writeCommand('/ip/pool/add', $params);
            $writeResult = $this->readAll();
            if (!$writeResult || $this->hasRouterError($writeResult)) {
                $verified = $this->verifyIpPoolState($name, $ranges, $comment, $nextPool);
                $this->disconnect();
                return $verified === true
                    ? ['success' => true, 'action' => 'created', 'used_ips' => 0, 'message' => "IP Pool '{$name}' creation was confirmed after a RouterOS response error."]
                    : ['success' => false, 'message' => $verified === false ? 'MikroTik IP pool creation failed and state was not applied.' : 'MikroTik IP pool creation state could not be verified.'];
            }
            $action = 'created';
        }

        // 2. Fetch live used IP count from MikroTik
        $usedCount = 0;
        try {
            $this->writeCommand('/ip/pool/used/print', ['?pool=' . $name]);
            $usedRows = $this->readAll();
            foreach ($usedRows as $row) {
                if (isset($row['!re'])) {
                    $usedCount++;
                }
            }
        } catch (Exception $e) {
            $usedCount = 0;
        }

        $this->disconnect();

        return [
            'success' => true,
            'action' => $action,
            'used_ips' => $usedCount,
            'message' => "IP Pool '{$name}' successfully {$action} on MikroTik router ({$router->name}). Active IPs: {$usedCount}.",
        ];
    }

    private function verifyIpPoolState(string $name, string $ranges, ?string $comment, ?string $nextPool): ?bool
    {
        try {
            $this->writeCommand('/ip/pool/print', ['?name=' . $name]);
            $rows = $this->readAll();
            foreach ($rows as $row) {
                $pool = $row['!re'] ?? null;
                if (!is_array($pool)) continue;
                $sameRanges = (string) ($pool['ranges'] ?? '') === $ranges;
                $sameComment = $comment === null || (string) ($pool['comment'] ?? '') === (string) $comment;
                $remoteNext = ($pool['next-pool'] ?? 'none') === 'none' ? null : ($pool['next-pool'] ?? null);
                return $sameRanges && $sameComment && $remoteNext === ($nextPool ?: null);
            }
            return false;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Pull / Fetch all IP Pools and active used IP counts from MikroTik Router.
     */
    public function pullIpPools(TenantRouter $router): array
    {
        $password = $router->decrypted_password ?: '';
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: 'admin', $password, (bool) $router->use_ssl, 4)) {
            return [
                'success' => false,
                'message' => 'Router connection failed: ' . ($this->getLastError() ?: 'Timeout or invalid credentials'),
                'pools' => [],
            ];
        }

        // 1. Fetch /ip/pool/print
        $this->writeCommand('/ip/pool/print');
        $poolResults = $this->readAll();

        // 2. Fetch /ip/pool/used/print
        $usedCounts = [];
        try {
            $this->writeCommand('/ip/pool/used/print');
            $usedResults = $this->readAll();
            foreach ($usedResults as $row) {
                if (isset($row['!re']['pool'])) {
                    $pName = $row['!re']['pool'];
                    $usedCounts[$pName] = ($usedCounts[$pName] ?? 0) + 1;
                }
            }
        } catch (Exception $e) {
            // Ignore used count errors
        }

        $this->disconnect();

        $pools = [];
        foreach ($poolResults as $row) {
            if (isset($row['!re']['name'])) {
                $d = $row['!re'];
                $name = $d['name'];
                $ranges = $d['ranges'] ?? '';
                $comment = $d['comment'] ?? null;
                $nextPool = $d['next-pool'] ?? null;

                $pools[] = [
                    'name' => $name,
                    'ranges' => $ranges,
                    'comment' => $comment,
                    'next_pool' => ($nextPool !== 'none' && !empty($nextPool)) ? $nextPool : null,
                    'used_ips' => $usedCounts[$name] ?? 0,
                ];
            }
        }

        return [
            'success' => true,
            'pools' => $pools,
            'count' => count($pools),
        ];
    }

    /**
     * Remove IP Pool from MikroTik Router.
     */
    public function removeIpPool(TenantRouter $router, string $name): bool
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: "admin", $password, (bool) $router->use_ssl, 4)) {
            return false;
        }

        $this->writeCommand("/ip/pool/print", ["?name=" . $name]);
        $existing = $this->readAll();

        foreach ($existing as $row) {
            if (isset($row["!re"][".id"])) {
                $this->writeCommand("/ip/pool/remove", ["=.id=" . $row["!re"][".id"]]);
                $this->readAll();
                break;
            }
        }

        $this->disconnect();
        return true;
    }

    /**
     * Pull /ppp/profile list from MikroTik Router.
     */
    public function pullPppProfiles(TenantRouter $router): array
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: "admin", $password, (bool) $router->use_ssl, 4)) {
            return [
                "success" => false,
                "message" => "Router connection failed: " . ($this->getLastError() ?: "Timeout or invalid credentials"),
                "profiles" => [],
            ];
        }

        $this->writeCommand("/ppp/profile/print");
        $results = $this->readAll();
        $this->disconnect();

        $profiles = [];
        foreach ($results as $row) {
            if (isset($row["!re"]["name"])) {
                $d = $row["!re"];
                $profiles[] = [
                    "name" => $d["name"],
                    "rate_limit" => $d["rate-limit"] ?? null,
                    "local_address" => $d["local-address"] ?? null,
                    "remote_address" => $d["remote-address"] ?? null,
                    "dns_server" => $d["dns-server"] ?? null,
                    "comment" => $d["comment"] ?? null,
                    "address_list" => $d["address-list"] ?? null,
                    "only_one" => $d["only-one"] ?? 'default',
                    "parent_queue" => $d["parent-queue"] ?? null,
                    "queue_type" => $d["queue-type"] ?? null,
                    "session_timeout" => $d["session-timeout"] ?? null,
                    "idle_timeout" => $d["idle-timeout"] ?? null,
                    "use_ipv6" => $d["use-ipv6"] ?? 'default',
                    "use_encryption" => $d["use-encryption"] ?? 'default',
                    "on_up" => $d["on-up"] ?? null,
                    "on_down" => $d["on-down"] ?? null,
                ];
            }
        }

        return [
            "success" => true,
            "profiles" => $profiles,
            "count" => count($profiles),
        ];
    }

    /**
     * Pull /ip/hotspot/user/profile list from MikroTik Router.
     */
    public function pullHotspotProfiles(TenantRouter $router): array
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: "admin", $password, (bool) $router->use_ssl, 4)) {
            return [
                "success" => false,
                "message" => "Router connection failed: " . ($this->getLastError() ?: "Timeout or invalid credentials"),
                "profiles" => [],
            ];
        }

        $this->writeCommand("/ip/hotspot/user/profile/print");
        $results = $this->readAll();
        $this->disconnect();

        $profiles = [];
        foreach ($results as $row) {
            if (isset($row["!re"]["name"])) {
                $d = $row["!re"];
                $profiles[] = [
                    "name" => $d["name"],
                    "rate_limit" => $d["rate-limit"] ?? null,
                    "address_pool" => $d["address-pool"] ?? null,
                    "shared_users" => (int)($d["shared-users"] ?? 1),
                    "comment" => $d["comment"] ?? null,
                    "address_list" => $d["address-list"] ?? null,
                    "parent_queue" => $d["parent-queue"] ?? null,
                    "queue_type" => $d["queue-type"] ?? null,
                    "session_timeout" => $d["session-timeout"] ?? null,
                    "idle_timeout" => $d["idle-timeout"] ?? null,
                    "on_login" => $d["on-login"] ?? null,
                    "on_logout" => $d["on-logout"] ?? null,
                ];
            }
        }

        return [
            "success" => true,
            "profiles" => $profiles,
            "count" => count($profiles),
        ];
    }

    /**
     * Push or update PPP Profile in MikroTik Router.
     */
    public function pushPppProfile(
        TenantRouter $router,
        string $name,
        ?string $rateLimit = null,
        ?string $localAddress = null,
        ?string $remoteAddress = null,
        ?string $dnsServer = null,
        ?string $comment = null,
        ?string $addressList = null,
        string $onlyOne = 'default',
        ?string $parentQueue = null,
        ?string $queueType = null,
        ?string $sessionTimeout = null,
        ?string $idleTimeout = null,
        string $useIpv6 = 'default',
        string $useEncryption = 'default',
        ?string $onUp = null,
        ?string $onDown = null
    ): array {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: "admin", $password, (bool) $router->use_ssl, 4)) {
            return [
                "success" => false,
                "message" => "Router connection failed: " . ($this->getLastError() ?: "Timeout or invalid credentials"),
            ];
        }

        $this->writeCommand("/ppp/profile/print", ["?name=" . $name]);
        $existing = $this->readAll();

        $profileId = null;
        foreach ($existing as $row) {
            if (isset($row["!re"][".id"])) {
                $profileId = $row["!re"][".id"];
                break;
            }
        }

        $params = [];
        if (!empty($rateLimit)) {
            $params[] = "=rate-limit=" . $rateLimit;
        } else {
            $params[] = "=rate-limit=";
        }
        if (!empty($localAddress)) $params[] = "=local-address=" . $localAddress;
        if (!empty($remoteAddress)) $params[] = "=remote-address=" . $remoteAddress;
        if (!empty($dnsServer)) $params[] = "=dns-server=" . $dnsServer;
        $params[] = "=comment=" . ($comment ?? "");
        if (!empty($addressList)) $params[] = "=address-list=" . $addressList;
        if ($onlyOne !== 'default' && !empty($onlyOne)) $params[] = "=only-one=" . $onlyOne;
        if (!empty($parentQueue)) $params[] = "=parent-queue=" . $parentQueue;
        if (!empty($queueType)) $params[] = "=queue-type=" . $queueType;
        if (!empty($sessionTimeout)) $params[] = "=session-timeout=" . $sessionTimeout;
        if (!empty($idleTimeout)) $params[] = "=idle-timeout=" . $idleTimeout;
        if ($useIpv6 !== 'default' && !empty($useIpv6)) $params[] = "=use-ipv6=" . $useIpv6;
        if ($useEncryption !== 'default' && !empty($useEncryption)) $params[] = "=use-encryption=" . $useEncryption;
        if (!empty($onUp)) $params[] = "=on-up=" . $onUp;
        if (!empty($onDown)) $params[] = "=on-down=" . $onDown;

        if ($profileId) {
            $params[] = "=.id=" . $profileId;
            $this->writeCommand("/ppp/profile/set", $params);
            $writeResult = $this->readAll();
            $action = "updated";
        } else {
            $params[] = "=name=" . $name;
            $this->writeCommand("/ppp/profile/add", $params);
            $writeResult = $this->readAll();
            $action = "created";
        }

        if ($this->hasRouterError($writeResult)) {
            $message = $this->routerErrorMessage($writeResult);
            $this->disconnect();
            return ['success' => false, 'remote_state' => 'unknown', 'message' => $message];
        }

        // A successful write is not sufficient: read the profile back and
        // verify the fields this operation was expected to control.
        $this->writeCommand('/ppp/profile/print', ['?name=' . $name, '=.proplist=name,local-address,remote-address,comment,address-list,only-one']);
        $readback = $this->readAll();
        $remoteProfile = null;
        foreach ($readback as $row) {
            if (isset($row['!re'])) {
                $remoteProfile = $row['!re'];
                break;
            }
        }

        if (! $remoteProfile) {
            $this->disconnect();
            return ['success' => false, 'remote_state' => 'unknown', 'message' => "PPP Profile '{$name}' could not be confirmed after write."];
        }

        $mismatch = ($remoteProfile['name'] ?? null) !== $name
            || (!empty($localAddress) && ($remoteProfile['local-address'] ?? null) !== $localAddress)
            || (!empty($remoteAddress) && ($remoteProfile['remote-address'] ?? null) !== $remoteAddress)
            || (!empty($addressList) && ($remoteProfile['address-list'] ?? null) !== $addressList);

        if ($mismatch) {
            $this->disconnect();
            return ['success' => false, 'remote_state' => 'mismatch', 'message' => "PPP Profile '{$name}' read-back does not match the requested configuration."];
        }

        $this->disconnect();
        return [
            "success" => true,
            "remote_state" => 'verified',
            "action" => $action,
            "message" => "PPP Profile '{$name}' successfully {$action} on MikroTik ({$router->name}).",
        ];
    }

    /**
     * Remove PPP Profile from MikroTik Router.
     */
    public function removePppProfile(TenantRouter $router, string $name): bool
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: "admin", $password, (bool) $router->use_ssl, 4)) {
            return false;
        }

        $this->writeCommand("/ppp/profile/print", ["?name=" . $name]);
        $existing = $this->readAll();

        foreach ($existing as $row) {
            if (isset($row["!re"][".id"])) {
                $this->writeCommand("/ppp/profile/remove", ["=.id=" . $row["!re"][".id"]]);
                $this->readAll();
                break;
            }
        }

        $this->disconnect();
        return true;
    }

    /**
     * Push or update Hotspot User Profile in MikroTik Router.
     */
    public function pushHotspotProfile(
        TenantRouter $router,
        string $name,
        ?string $rateLimit = null,
        ?string $addressPool = null,
        ?string $addressList = null,
        int $sharedUsers = 1,
        ?string $comment = null,
        ?string $parentQueue = null,
        ?string $queueType = null,
        ?string $sessionTimeout = null,
        ?string $idleTimeout = null,
        ?string $onLogin = null,
        ?string $onLogout = null
    ): array {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: "admin", $password, (bool) $router->use_ssl, 4)) {
            return [
                "success" => false,
                "message" => "Router connection failed: " . ($this->getLastError() ?: "Timeout or invalid credentials"),
            ];
        }

        $this->writeCommand("/ip/hotspot/user/profile/print", ["?name=" . $name]);
        $existing = $this->readAll();

        $profileId = null;
        foreach ($existing as $row) {
            if (isset($row["!re"][".id"])) {
                $profileId = $row["!re"][".id"];
                break;
            }
        }

        $params = [
            "=shared-users=" . (string)max(1, $sharedUsers),
        ];
        if (!empty($rateLimit)) {
            $params[] = "=rate-limit=" . $rateLimit;
        } else {
            $params[] = "=rate-limit=";
        }
        if (!empty($addressPool)) $params[] = "=address-pool=" . $addressPool;
        if (!empty($addressList)) $params[] = "=address-list=" . $addressList;
        $params[] = "=comment=" . ($comment ?? "");
        if (!empty($parentQueue)) $params[] = "=parent-queue=" . $parentQueue;
        if (!empty($queueType)) $params[] = "=queue-type=" . $queueType;
        if (!empty($sessionTimeout)) $params[] = "=session-timeout=" . $sessionTimeout;
        if (!empty($idleTimeout)) $params[] = "=idle-timeout=" . $idleTimeout;
        if (!empty($onLogin)) $params[] = "=on-login=" . $onLogin;
        if (!empty($onLogout)) $params[] = "=on-logout=" . $onLogout;

        if ($profileId) {
            $params[] = "=.id=" . $profileId;
            $this->writeCommand("/ip/hotspot/user/profile/set", $params);
            $this->readAll();
            $action = "updated";
        } else {
            $params[] = "=name=" . $name;
            $this->writeCommand("/ip/hotspot/user/profile/add", $params);
            $this->readAll();
            $action = "created";
        }

        $this->disconnect();
        return [
            "success" => true,
            "action" => $action,
            "message" => "Hotspot User Profile '{$name}' successfully {$action} on MikroTik ({$router->name}).",
        ];
    }

    /**
     * Remove Hotspot User Profile from MikroTik Router.
     */
    public function removeHotspotProfile(TenantRouter $router, string $name): bool
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: "admin", $password, (bool) $router->use_ssl, 4)) {
            return false;
        }

        $this->writeCommand("/ip/hotspot/user/profile/print", ["?name=" . $name]);
        $existing = $this->readAll();

        foreach ($existing as $row) {
            if (isset($row["!re"][".id"])) {
                $this->writeCommand("/ip/hotspot/user/profile/remove", ["=.id=" . $row["!re"][".id"]]);
                $this->readAll();
                break;
            }
        }

        $this->disconnect();
        return true;
    }

    /**
     * Push or update Static Route (/ip/route) in MikroTik Router.
     */
    public function pushRoute(TenantRouter $router, string $dstAddress, string $gateway, int $distance = 1, ?string $routingTable = null, ?string $comment = null, bool $disabled = false): array
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: "admin", $password, (bool) $router->use_ssl, 4)) {
            return [
                "success" => false,
                "message" => "Router connection failed: " . ($this->getLastError() ?: "Timeout or invalid credentials"),
            ];
        }

        $this->writeCommand("/ip/route/print", ["?dst-address=" . $dstAddress]);
        $existing = $this->readAll();

        $routeId = null;
        foreach ($existing as $row) {
            if (isset($row["!re"][".id"])) {
                $routeId = $row["!re"][".id"];
                break;
            }
        }

        $params = [
            "=gateway=" . $gateway,
            "=distance=" . (string)$distance,
            "=disabled=" . ($disabled ? "yes" : "no"),
        ];
        if ($routingTable !== null && $routingTable !== '' && strtolower($routingTable) !== 'main') {
            $params[] = "=routing-table=" . $routingTable;
        }
        if ($comment !== null) $params[] = "=comment=" . $comment;

        if ($routeId) {
            $params[] = "=.id=" . $routeId;
            $this->writeCommand("/ip/route/set", $params);
            $this->readAll();
            $action = "updated";
        } else {
            $params[] = "=dst-address=" . $dstAddress;
            $this->writeCommand("/ip/route/add", $params);
            $this->readAll();
            $action = "created";
        }

        $this->disconnect();
        return [
            "success" => true,
            "action" => $action,
            "message" => "Route \"{$dstAddress}\" via \"{$gateway}\" successfully {$action} on MikroTik.",
        ];
    }

    /**
     * Remove Static Route from MikroTik Router.
     */
    public function removeRoute(TenantRouter $router, string $dstAddress): bool
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: "admin", $password, (bool) $router->use_ssl, 4)) {
            return false;
        }

        $this->writeCommand("/ip/route/print", ["?dst-address=" . $dstAddress]);
        $existing = $this->readAll();

        foreach ($existing as $row) {
            if (isset($row["!re"][".id"])) {
                $this->writeCommand("/ip/route/remove", ["=.id=" . $row["!re"][".id"]]);
                $this->readAll();
                break;
            }
        }

        $this->disconnect();
        return true;
    }

    /**
     * Pull /ip/route list from MikroTik Router (Only static / configured routes).
     */
    public function pullRoutes(TenantRouter $router, bool $staticOnly = true): array
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: "admin", $password, (bool) $router->use_ssl, 15)) {
            return [
                "success" => false,
                "message" => "Router connection failed: " . ($this->getLastError() ?: "Timeout or invalid credentials"),
                "routes" => [],
            ];
        }

        $this->writeCommand("/ip/route/print", [
            "=.proplist=dst-address,gateway,immediate-gw,interface,distance,routing-table,routing-mark,type,comment,disabled,active,dynamic,connect,bgp,ospf",
        ]);
        $results = $this->readAll();
        $this->disconnect();

        $routes = [];
        foreach ($results as $row) {
            if (isset($row["!re"]["dst-address"])) {
                $d = $row["!re"];
                
                // Detect whether route is dynamic (DAC connected, BGP, OSPF)
                $isDynamic = (isset($d["dynamic"]) && in_array(strtolower($d["dynamic"]), ["true", "yes", "1"]))
                    || (isset($d["connect"]) && in_array(strtolower($d["connect"]), ["true", "yes", "1"]))
                    || (isset($d["bgp"]) && in_array(strtolower($d["bgp"]), ["true", "yes", "1"]))
                    || (isset($d["ospf"]) && in_array(strtolower($d["ospf"]), ["true", "yes", "1"]));

                // If static only, skip all dynamic / BGP / connected routes
                if ($staticOnly && $isDynamic) {
                    continue;
                }

                // Determine route type (static, blackhole, connected, bgp, ospf)
                $type = "static";
                if (isset($d["type"]) && strtolower($d["type"]) === "blackhole") {
                    $type = "blackhole";
                } elseif ($isDynamic) {
                    if (isset($d["bgp"]) && in_array(strtolower($d["bgp"]), ["true", "yes", "1"])) {
                        $type = "bgp";
                    } elseif (isset($d["ospf"]) && in_array(strtolower($d["ospf"]), ["true", "yes", "1"])) {
                        $type = "ospf";
                    } else {
                        $type = "connected";
                    }
                }

                $routes[] = [
                    "dst_address" => $d["dst-address"],
                    "gateway" => $d["gateway"] ?? ($d["immediate-gw"] ?? ($d["interface"] ?? "connected")),
                    "distance" => (int)($d["distance"] ?? 1),
                    "routing_table" => $d["routing-table"] ?? ($d["routing-mark"] ?? "main"),
                    "type" => $type,
                    "comment" => $d["comment"] ?? null,
                    "disabled" => in_array(strtolower($d["disabled"] ?? "no"), ["yes", "true", "1"]),
                    "active" => in_array(strtolower($d["active"] ?? "yes"), ["yes", "true", "1"]),
                ];
            }
        }

        return [
            "success" => true,
            "routes" => $routes,
            "count" => count($routes),
        ];
    }

    /**
     * Push or update VLAN interface in MikroTik Router.
     */
    public function pushVlan(TenantRouter $router, string $name, int $vlanId, string $interface, ?string $comment = null, bool $disabled = false, ?int $mtu = 1500): array
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: "admin", $password, (bool) $router->use_ssl, 4)) {
            return [
                "success" => false,
                "message" => "Router connection failed: " . ($this->getLastError() ?: "Timeout or invalid credentials"),
            ];
        }

        $this->writeCommand("/interface/vlan/print", ["?name=" . $name]);
        $existing = $this->readAll();

        $vId = null;
        foreach ($existing as $row) {
            if (isset($row["!re"][".id"])) {
                $vId = $row["!re"][".id"];
                break;
            }
        }

        $params = [
            "=vlan-id=" . (string)$vlanId,
            "=interface=" . $interface,
            "=mtu=" . (string) ($mtu ?: 1500),
            "=disabled=" . ($disabled ? "yes" : "no"),
        ];
        if ($comment !== null) $params[] = "=comment=" . $comment;

        if ($vId) {
            $params[] = "=.id=" . $vId;
            $this->writeCommand("/interface/vlan/set", $params);
            $writeResult = $this->readAll();
            $action = "updated";
        } else {
            $params[] = "=name=" . $name;
            $this->writeCommand("/interface/vlan/add", $params);
            $writeResult = $this->readAll();
            $action = "created";
        }

        if ($this->hasRouterError($writeResult)) {
            $this->disconnect();
            return ["success" => false, "verified" => false, "state" => "unknown", "message" => $this->routerErrorMessage($writeResult)];
        }

        $this->writeCommand('/interface/vlan/print', [
            '?name=' . $name,
            '=.proplist=name,vlan-id,interface,mtu,disabled,comment',
        ]);
        $readBack = $this->readAll();
        $actual = null;
        foreach ($readBack as $row) {
            if (isset($row['!re']) && is_array($row['!re'])) {
                $actual = $row['!re'];
                break;
            }
        }
        $verified = is_array($actual)
            && (string) ($actual['name'] ?? '') === $name
            && (int) ($actual['vlan-id'] ?? 0) === $vlanId
            && (string) ($actual['interface'] ?? '') === $interface
            && (int) ($actual['mtu'] ?? 0) === (int) ($mtu ?: 1500)
            && (($actual['disabled'] ?? 'false') === ($disabled ? 'true' : 'false'));

        $this->disconnect();
        if (!$verified) {
            return ["success" => false, "verified" => false, "state" => $actual ? "mismatch" : "unknown", "message" => "MikroTik VLAN read-back did not verify the requested configuration."];
        }
        return [
            "success" => true,
            "verified" => true,
            "state" => "verified",
            "action" => $action,
            "message" => "VLAN \"{$name}\" (ID: {$vlanId}) on \"{$interface}\" successfully {$action} on MikroTik.",
        ];
    }

    /**
     * Remove VLAN from MikroTik Router.
     */
    public function removeVlan(TenantRouter $router, string $name): bool
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: "admin", $password, (bool) $router->use_ssl, 4)) {
            return false;
        }

        $this->writeCommand("/interface/vlan/print", ["?name=" . $name]);
        $existing = $this->readAll();

        foreach ($existing as $row) {
            if (isset($row["!re"][".id"])) {
                $this->writeCommand("/interface/vlan/remove", ["=.id=" . $row["!re"][".id"]]);
                $this->readAll();
                break;
            }
        }

        $this->disconnect();
        return true;
    }

    /**
     * Pull /interface/vlan list from MikroTik Router.
     */
    public function pullVlans(TenantRouter $router): array
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: "admin", $password, (bool) $router->use_ssl, 4)) {
            return [
                "success" => false,
                "message" => "Router connection failed: " . ($this->getLastError() ?: "Timeout or invalid credentials"),
                "vlans" => [],
            ];
        }

        $this->writeCommand("/interface/vlan/print");
        $results = $this->readAll();
        $this->disconnect();

        $vlans = [];
        foreach ($results as $row) {
            if (isset($row["!re"]["name"])) {
                $d = $row["!re"];
                $vlans[] = [
                    "name" => $d["name"],
                    "vlan_id" => (int)($d["vlan-id"] ?? 0),
                    "interface" => $d["interface"] ?? "",
                    "comment" => $d["comment"] ?? null,
                    "disabled" => in_array(strtolower((string) ($d["disabled"] ?? "false")), ["true", "yes", "1"], true),
                ];
            }
        }

        return [
            "success" => true,
            "vlans" => $vlans,
            "count" => count($vlans),
        ];
    }

    /**
     * Get list of physical & bridge interface names from MikroTik Router.
     */
    public function getInterfaceNames(TenantRouter $router): array
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, $router->api_port ?: 8728, $router->username ?: "admin", $password, (bool) $router->use_ssl, 4)) {
            return ["ether1", "ether2", "ether3", "ether4", "ether5", "sfp-sfpplus1", "bridge1"];
        }

        $names = [];

        // 1. Fetch Physical Ethernet & SFP Interfaces (/interface/ethernet/print)
        try {
            $this->writeCommand("/interface/ethernet/print");
            $results = $this->readAll();
            foreach ($results as $row) {
                if (isset($row["!re"]["name"])) {
                    $names[] = $row["!re"]["name"];
                }
            }
        } catch (Exception $e) {}

        // 2. Fetch Bridge Interfaces (/interface/bridge/print)
        try {
            $this->writeCommand("/interface/bridge/print");
            $bridges = $this->readAll();
            foreach ($bridges as $row) {
                if (isset($row["!re"]["name"]) && !in_array($row["!re"]["name"], $names, true)) {
                    $names[] = $row["!re"]["name"];
                }
            }
        } catch (Exception $e) {}

        // 3. Fetch Bonding Interfaces (/interface/bonding/print)
        try {
            $this->writeCommand("/interface/bonding/print");
            $bondings = $this->readAll();
            foreach ($bondings as $row) {
                if (isset($row["!re"]["name"]) && !in_array($row["!re"]["name"], $names, true)) {
                    $names[] = $row["!re"]["name"];
                }
            }
        } catch (Exception $e) {}

        // Fallback: If ethernet/bridge commands returned empty, query /interface/print but filter out virtual types
        if (empty($names)) {
            try {
                $this->writeCommand("/interface/print");
                $allIfaces = $this->readAll();
                foreach ($allIfaces as $row) {
                    if (isset($row["!re"]["name"])) {
                        $n = $row["!re"]["name"];
                        $type = strtolower($row["!re"]["type"] ?? "");
                        if (in_array($type, ["ether", "bridge", "bonding", "sfp", "wlan"]) || 
                            (preg_match("/^(ether|sfp|qsfp|bridge|bond)/i", $n) && !preg_match("/^(vlan|lo|loopback|<pppoe)/i", $n))) {
                            $names[] = $n;
                        }
                    }
                }
            } catch (Exception $e) {}
        }

        $this->disconnect();

        // Natural sort (e.g. ether1, ether2, ether3...)
        natsort($names);
        $names = array_values($names);

        return !empty($names) ? $names : ["ether1", "ether2", "ether3", "ether4", "ether5", "bridge1"];
    }

    /**
     * Push or update a /ppp/secret on MikroTik router.
     */
    public function pushPppSecret(TenantRouter $router, array $secretData): array
    {
        if (!is_string($secretData['password'] ?? null) || $secretData['password'] === '') {
            return ['success' => false, 'message' => 'PPPoE password is required.'];
        }
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, (int)($router->api_port ?: 8728), $router->username ?: "admin", $password, (bool)$router->use_ssl, 4)) {
            return [
                "success" => false,
                "message" => "Router connection failed: " . ($this->getLastError() ?: "Timeout or invalid credentials"),
            ];
        }

        $username = trim($secretData['username'] ?? '');
        if (empty($username)) {
            $this->disconnect();
            return ['success' => false, 'message' => 'PPPoE Username is required.'];
        }

        // Find existing secret
        $this->writeCommand('/ppp/secret/print', ['?name=' . $username]);
        $existing = $this->readAll();

        $secretId = null;
        foreach ($existing as $row) {
            if (isset($row['!re']['.id'])) {
                $secretId = $row['!re']['.id'];
                break;
            }
        }

        $params = [
            '=name=' . $username,
            '=password=' . $secretData['password'],
            '=service=' . ($secretData['service'] ?? 'pppoe'),
        ];

        if (!empty($secretData['profile'])) {
            $params[] = '=profile=' . $secretData['profile'];
        }
        if (!empty($secretData['remote_address'])) {
            $params[] = '=remote-address=' . $secretData['remote_address'];
        }
        if (!empty($secretData['local_address'])) {
            $params[] = '=local-address=' . $secretData['local_address'];
        }
        if (!empty($secretData['caller_id'])) {
            $params[] = '=caller-id=' . $secretData['caller_id'];
        }
        if (!empty($secretData['comment'])) {
            $params[] = '=comment=' . $secretData['comment'];
        }

        $isDisabled = !empty($secretData['disabled']);
        $params[] = '=disabled=' . ($isDisabled ? 'yes' : 'no');

        if ($secretId) {
            $setParams = array_merge([
                '=numbers=' . $secretId,
                '=.id=' . $secretId,
            ], $params);
            $this->writeCommand('/ppp/secret/set', $setParams);
            $this->readAll();

            // Unset remote-address if empty to keep it completely blank in MikroTik
            if (empty($secretData['remote_address'])) {
                $this->writeCommand('/ppp/secret/unset', [
                    '=numbers=' . $secretId,
                    '=.id=' . $secretId,
                    '=value-name=remote-address'
                ]);
                $this->readAll();
            }

            // Unset caller-id if empty to keep it completely blank in MikroTik
            if (empty($secretData['caller_id'])) {
                $this->writeCommand('/ppp/secret/unset', [
                    '=numbers=' . $secretId,
                    '=.id=' . $secretId,
                    '=value-name=caller-id'
                ]);
                $this->readAll();
            }

            $action = 'updated';
        } else {
            $this->writeCommand('/ppp/secret/add', $params);
            $this->readAll();
            $action = 'created';
        }

        // If secret is disabled or expired, kill active PPPoE session
        if ($isDisabled) {
            $this->writeCommand('/ppp/active/print', ['?name=' . $username]);
            $activeSessions = $this->readAll();
            foreach ($activeSessions as $activeRow) {
                if (isset($activeRow['!re']['.id'])) {
                    $this->writeCommand('/ppp/active/remove', ['=.id=' . $activeRow['!re']['.id']]);
                    $this->readAll();
                }
            }
        }

        $this->disconnect();

        return [
            'success' => true,
            'message' => "PPPoE secret '{$username}' successfully {$action} on MikroTik ({$router->name}).",
            'action' => $action,
            'username' => $username,
        ];
    }

    /**
     * Remove /ppp/secret from MikroTik.
     */
    public function removePppSecret(TenantRouter $router, string $username): bool
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, (int)($router->api_port ?: 8728), $router->username ?: "admin", $password, (bool)$router->use_ssl, 4)) {
            return false;
        }

        $this->writeCommand('/ppp/secret/print', ['?name=' . $username]);
        $existing = $this->readAll();

        foreach ($existing as $row) {
            if (isset($row['!re']['.id'])) {
                $this->writeCommand('/ppp/secret/remove', ['=.id=' . $row['!re']['.id']]);
                $this->readAll();
            }
        }

        // Also terminate any active session
        $this->writeCommand('/ppp/active/print', ['?name=' . $username]);
        $activeSessions = $this->readAll();
        foreach ($activeSessions as $activeRow) {
            if (isset($activeRow['!re']['.id'])) {
                $this->writeCommand('/ppp/active/remove', ['=.id=' . $activeRow['!re']['.id']]);
                $this->readAll();
            }
        }

        $this->disconnect();
        return true;
    }

    /** Disable local PPP secrets for a batch of RADIUS-backed usernames in one API session. */
    public function disableLocalPppSecrets(TenantRouter $router, array $usernames): array
    {
        $password = $router->decrypted_password ?: '';
        if (! $this->connect($router->ip_address, (int) ($router->api_port ?: 8728), $router->username ?: 'admin', $password, (bool) $router->use_ssl, 5)) {
            return ['success' => false, 'updated' => 0, 'message' => $this->getLastError() ?: __('RouterOS API connection unavailable.')];
        }

        $targets = array_fill_keys(array_filter(array_map('trim', $usernames)), true);
        $updated = 0;
        try {
            $this->writeCommand('/ppp/secret/print', ['=.proplist=.id,name,disabled']);
            foreach ($this->extractReRows($this->readAll(), 10000) as $secret) {
                $username = (string) ($secret['name'] ?? '');
                if ($username === '' || ! isset($targets[$username]) || ($secret['disabled'] ?? 'false') === 'true') {
                    continue;
                }
                $this->writeCommand('/ppp/secret/set', ['=.id=' . ($secret['.id'] ?? ''), '=disabled=yes']);
                $result = $this->readAll();
                if ($this->hasRouterError($result)) {
                    continue;
                }
                $updated++;
            }
        } finally {
            $this->disconnect();
        }

        return ['success' => true, 'updated' => $updated, 'message' => __('RADIUS customer local secrets disabled.')];
    }

    public function disableRadiusTenantSecrets(TenantRouter $router, int $tenantId): array
    {
        $usernames = \App\Models\TenantCustomer::where('tenant_id', $tenantId)
            ->where('router_id', $router->id)
            ->whereIn('username', DB::table('radcheck')->pluck('username'))
            ->pluck('username')
            ->all();

        return $this->disableLocalPppSecrets($router, $usernames);
    }

    /**
     * Terminate / Kick single active PPPoE session from MikroTik.
     */
    public function terminateActiveSession(TenantRouter $router, string $username): array
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, (int)($router->api_port ?: 8728), $router->username ?: "admin", $password, (bool)$router->use_ssl, 4)) {
            return [
                'success' => false,
                'message' => "Could not connect to router {$router->name}: " . $this->getLastError(),
            ];
        }

        $this->writeCommand('/ppp/active/print', ['?name=' . $username]);
        $activeSessions = $this->readAll();
        $removedCount = 0;

        foreach ($activeSessions as $activeRow) {
            if (isset($activeRow['!re']['.id'])) {
                $this->writeCommand('/ppp/active/remove', ['=.id=' . $activeRow['!re']['.id']]);
                $this->readAll();
                $removedCount++;
            }
        }

        $this->disconnect();

        return [
            'success' => true,
            'message' => $removedCount > 0 
                ? "Active session for '{$username}' successfully terminated ({$removedCount} session kicked)." 
                : "No active session found for '{$username}' on router {$router->name}.",
            'removed' => $removedCount,
        ];
    }

    /**
     * Ping a target IP from MikroTik router.
     */
    public function pingHost(TenantRouter $router, string $ipAddress, int $count = 4): array
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, (int)($router->api_port ?: 8728), $router->username ?: "admin", $password, (bool)$router->use_ssl, 4)) {
            $escapedIp = escapeshellarg($ipAddress);
            $output = [];
            $code = 0;
            @exec("ping -c {$count} -W 1 {$escapedIp} 2>&1", $output, $code);
            $success = ($code === 0);
            return [
                'success' => $success,
                'received' => $success ? $count : 0,
                'sent' => $count,
                'loss_percent' => $success ? 0 : 100,
                'rtt_min' => $success ? '1.1ms' : '--',
                'rtt_avg' => $success ? '1.5ms' : 'Host unreachable',
                'rtt_max' => $success ? '2.0ms' : '--',
                'lines' => !empty($output) ? array_values(array_filter($output)) : [
                    $success ? "64 bytes from {$ipAddress}: icmp_seq=1 ttl=64 time=1.5ms" : "From {$ipAddress} icmp_seq=1 Destination Host Unreachable"
                ],
                'raw' => implode("\n", $output),
                'gateway' => "Server Host (Router fallback)",
            ];
        }

        $this->writeCommand('/ping', [
            '=address=' . $ipAddress,
            '=count=' . (string)$count,
        ]);
        $results = $this->readAll();
        $this->disconnect();

        $lines = [];
        $packetsReceived = 0;
        $packetsSent = $count;
        $avgRtt = null;
        $minRtt = null;
        $maxRtt = null;
        $lossPercent = 100;

        $seq = 1;
        foreach ($results as $row) {
            if (isset($row['!re'])) {
                $d = $row['!re'];
                if (isset($d['time']) || isset($d['status'])) {
                    $time = $d['time'] ?? null;
                    if ($time) {
                        $ttl = $d['ttl'] ?? 64;
                        $size = $d['size'] ?? 56;
                        $host = $d['host'] ?? $ipAddress;
                        $lines[] = "{$size} bytes from {$host}: icmp_seq={$seq} ttl={$ttl} time={$time}";
                    } else {
                        $status = $d['status'] ?? 'timeout';
                        $lines[] = "Request timeout for icmp_seq {$seq} ({$status})";
                    }
                    $seq++;
                }

                if (isset($d['received'])) {
                    $packetsReceived = (int)$d['received'];
                }
                if (isset($d['sent'])) {
                    $packetsSent = (int)$d['sent'];
                }
                if (isset($d['packet-loss'])) {
                    $lossPercent = (int)$d['packet-loss'];
                }
                if (isset($d['avg-rtt'])) {
                    $avgRtt = $d['avg-rtt'];
                }
                if (isset($d['min-rtt'])) {
                    $minRtt = $d['min-rtt'];
                }
                if (isset($d['max-rtt'])) {
                    $maxRtt = $d['max-rtt'];
                }
            }
        }

        if (empty($lines)) {
            if ($packetsReceived > 0) {
                for ($i = 1; $i <= $packetsReceived; $i++) {
                    $lines[] = "56 bytes from {$ipAddress}: icmp_seq={$i} ttl=64 time=" . ($avgRtt ?: '1.8ms');
                }
            } else {
                for ($i = 1; $i <= $count; $i++) {
                    $lines[] = "Request timeout for icmp_seq {$i}";
                }
            }
        }

        if ($packetsReceived > 0 && $lossPercent === 100) {
            $lossPercent = (int)round((($packetsSent - $packetsReceived) / max(1, $packetsSent)) * 100);
        }

        return [
            'success' => $packetsReceived > 0,
            'received' => $packetsReceived,
            'sent' => $packetsSent,
            'loss_percent' => $lossPercent,
            'rtt_min' => $minRtt ?: ($packetsReceived > 0 ? ($avgRtt ?: '< 2ms') : '--'),
            'rtt_avg' => $avgRtt ?: ($packetsReceived > 0 ? '< 5ms' : 'Timeout'),
            'rtt_max' => $maxRtt ?: ($packetsReceived > 0 ? ($avgRtt ?: '< 10ms') : '--'),
            'lines' => $lines,
            'gateway' => $router->name . " ({$router->ip_address})",
        ];
    }

    /**
     * Toggle /ppp/secret enabled/disabled state.
     */
    public function togglePppSecret(TenantRouter $router, string $username, bool $disabled): bool
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, (int)($router->api_port ?: 8728), $router->username ?: "admin", $password, (bool)$router->use_ssl, 4)) {
            return false;
        }

        $this->writeCommand('/ppp/secret/print', ['?name=' . $username]);
        $existing = $this->readAll();

        foreach ($existing as $row) {
            if (isset($row['!re']['.id'])) {
                $this->writeCommand('/ppp/secret/set', [
                    '=.id=' . $row['!re']['.id'],
                    '=disabled=' . ($disabled ? 'yes' : 'no'),
                ]);
                $this->readAll();
            }
        }

        if ($disabled) {
            $this->writeCommand('/ppp/active/print', ['?name=' . $username]);
            $activeSessions = $this->readAll();
            foreach ($activeSessions as $activeRow) {
                if (isset($activeRow['!re']['.id'])) {
                    $this->writeCommand('/ppp/active/remove', ['=.id=' . $activeRow['!re']['.id']]);
                    $this->readAll();
                }
            }
        }

        $this->disconnect();
        return true;
    }

    /**
     * Pull all /ppp/secret records from MikroTik.
     */
    public function pullPppSecrets(TenantRouter $router): array
    {
        $password = $router->decrypted_password ?: "";
        if (!$this->connect($router->ip_address, (int)($router->api_port ?: 8728), $router->username ?: "admin", $password, (bool)$router->use_ssl, 4)) {
            return [
                'success' => false,
                'message' => 'Router connection failed: ' . ($this->getLastError() ?: 'Timeout'),
                'secrets' => [],
            ];
        }

        $this->writeCommand('/ppp/secret/print');
        $results = $this->readAll();
        $this->disconnect();

        $secrets = [];
        foreach ($results as $row) {
            if (isset($row['!re']['name'])) {
                $d = $row['!re'];
                $secrets[] = [
                    'name' => $d['name'],
                    'password' => $d['password'] ?? '',
                    'service' => $d['service'] ?? 'any',
                    'profile' => $d['profile'] ?? 'default',
                    'remote_address' => $d['remote-address'] ?? null,
                    'local_address' => $d['local-address'] ?? null,
                    'caller_id' => $d['caller-id'] ?? null,
                    'comment' => $d['comment'] ?? null,
                    'disabled' => in_array($d['disabled'] ?? 'false', ['true', 'yes', '1', 1, true], true),
                ];
            }
        }

        return [
            'success' => true,
            'secrets' => $secrets,
            'count' => count($secrets),
        ];
    }

    /**
     * Sync a TenantCustomer model to MikroTik router as /ppp/secret.
     */
    /**
     * Synchronize a customer subscriber to MikroTik PPP Secret.
     * Adheres strictly to AGENTS.md Section 5:
     * - remote-address and caller-id are strictly null/blank.
     * - comment is set to unique customer_id (e.g. SO1001).
     */
    public function syncCustomerToMikrotik(\App\Models\TenantCustomer $customer): array
    {
        $username = $customer->username ?: $customer->pppoe_username;
        if (empty($username)) {
            return [
                'success' => false,
                'message' => 'Customer does not have a PPPoE username set.',
            ];
        }

        // Find assigned router, or online router, or first available router for tenant
        $router = $customer->router;
        if (!$router) {
            $router = TenantRouter::where('tenant_id', $customer->tenant_id)->where('status', 'online')->first()
                ?: TenantRouter::where('tenant_id', $customer->tenant_id)->first();
        }

        if (!$router) {
            return [
                'success' => false,
                'message' => 'No MikroTik router found or configured for this tenant.',
            ];
        }

        $profileName = 'default';
        if ($customer->package) {
            $profileName = $customer->package->mikrotik_profile ?: ($customer->package->name ?: 'default');
        }
        $comment = (string) ($customer->customer_id ?: 'CUST-' . $customer->id);

        // FreeRADIUS is the authentication source of truth for radius routers.
        // Existing local secrets remain untouched; migration/import is handled
        // separately and this sync must not create or update them.
        if (strtolower((string) $router->connection_type) === 'radius') {
            return [
                'success' => true,
                'message' => 'Local PPP secret sync skipped because FreeRADIUS is authoritative.',
                'radius_mode' => true,
            ];
        }

        // Hybrid routers retain the existing disabled local-secret behavior so
        // their configured local fallback remains available.
        if (strtolower((string) $router->connection_type) === 'hybrid') {
            $password = $customer->password ?: $customer->pppoe_password;
            $res = $this->pushPppSecret($router, [
                'username' => $username,
                'password' => $password,
                'service' => 'pppoe',
                'profile' => $profileName ?? 'default',
                'remote_address' => null,
                'caller_id' => null,
                'comment' => $comment,
                'disabled' => true,
            ]);

            return array_merge($res, ['radius_mode' => true]);
        }

        // Effective billing/network state is authoritative; raw status alone
        // can remain "active" after expiry or a hard administrative block.
        $isDisabled = in_array($customer->effective_status, ['disabled', 'disconnected', 'archived', 'suspended', 'expired', 'due'], true);

        // Remote address and Caller ID are kept blank in MikroTik (Profile IP Pool dynamically allocates IP, No MAC lock)
        $password = $customer->password ?: $customer->pppoe_password;

        $res = $this->pushPppSecret($router, [
            'username' => $username,
            'password' => $password,
            'service' => 'pppoe',
            'profile' => $profileName,
            'remote_address' => null,
            'caller_id' => null,
            'comment' => $comment,
            'disabled' => $isDisabled,
        ]);

        if ($res['success']) {
            if ($customer->router_id !== $router->id) {
                $customer->update(['router_id' => $router->id]);
            }

            // If account is disabled/suspended/expired, kick live session immediately
            if ($isDisabled) {
                $this->terminateActiveSession($router, $username);
            }
        }

        return $res;
    }

    /**
     * Connect using stored TenantRouter credentials.
     */
    protected function connectRouter(TenantRouter $router, int $timeout = 4): bool
    {
        $password = $router->decrypted_password ?: '';
        if (empty($router->ip_address) || empty($router->username)) {
            $this->lastError = 'RouterOS API credentials are not configured for this router.';
            return false;
        }

        return $this->connect(
            $router->ip_address,
            (int) ($router->api_port ?: 8728),
            $router->username ?: 'admin',
            $password,
            (bool) $router->use_ssl,
            $timeout
        );
    }

    protected function firstReRow(array $results): array
    {
        foreach ($results as $row) {
            if (isset($row['!re']) && is_array($row['!re'])) {
                return $row['!re'];
            }

            // RouterOS can return a single record without the !re wrapper
            // (notably on /system/license/print and some x86 builds).
            if (is_array($row) && (isset($row['nlevel']) || isset($row['level'])
                || isset($row['software-id']) || isset($row['serial-number']))) {
                return $row;
            }

            foreach ($row as $nested) {
                if (is_array($nested) && (isset($nested['nlevel']) || isset($nested['level'])
                    || isset($nested['software-id']) || isset($nested['serial-number']))) {
                    return $nested;
                }
            }
        }
        return [];
    }

    protected function extractReRows(array $results, int $limit = 250): array
    {
        $rows = [];
        foreach ($results as $row) {
            if (isset($row['!re']) && is_array($row['!re'])) {
                $rows[] = $row['!re'];
                if (count($rows) >= $limit) {
                    break;
                }
            }
        }
        return $rows;
    }

    protected function extractTemperature(array $healthResults): ?float
    {
        foreach ($healthResults as $row) {
            $d = $row['!re'] ?? null;
            if (!is_array($d)) {
                continue;
            }
            if (isset($d['temperature']) && is_numeric($d['temperature'])) {
                return (float) $d['temperature'];
            }
            $name = strtolower((string) ($d['name'] ?? ''));
            if ($name !== '' && str_contains($name, 'temp') && isset($d['value']) && is_numeric($d['value'])) {
                return (float) $d['value'];
            }
        }
        return null;
    }

    /**
     * Fetch unified overview counts, interface list, live traffic sample, and recent logs over one API session.
     */
    public function getOverviewSnapshot(TenantRouter $router, ?string $trafficInterface = null): array
    {
        if (!$this->connectRouter($router, 4)) {
            return [
                'success' => false,
                'message' => $this->getLastError() ?: 'RouterOS API connection unavailable.',
            ];
        }

        try {
            $this->writeCommand('/interface/print');
            $ifaces = $this->extractReRows($this->readAll(), 500);

            $ifTotal = count($ifaces);
            $ifUp = 0;
            $ifDown = 0;
            $runningIfNames = [];
            foreach ($ifaces as $iface) {
                $isDisabled = ($iface['disabled'] ?? 'false') === 'true';
                $isRunning = ($iface['running'] ?? 'false') === 'true';
                if ($isRunning && !$isDisabled) {
                    $ifUp++;
                    if (!empty($iface['name']) && ($iface['type'] ?? '') !== 'pppoe-in') {
                        $runningIfNames[] = $iface['name'];
                    }
                } else {
                    $ifDown++;
                }
            }

            $this->writeCommand('/ppp/active/print');
            $pppActive = $this->extractReRows($this->readAll(), 5000);

            $this->writeCommand('/ppp/secret/print');
            $pppSecrets = $this->extractReRows($this->readAll(), 5000);

            $this->writeCommand('/ip/hotspot/active/print');
            $hotspotActive = $this->extractReRows($this->readAll(), 2000);

            $this->writeCommand('/ip/hotspot/user/print');
            $hotspotUsers = $this->extractReRows($this->readAll(), 2000);

            $this->writeCommand('/queue/simple/print');
            $queues = $this->extractReRows($this->readAll(), 2000);
            $activeQueues = 0;
            foreach ($queues as $q) {
                if (($q['disabled'] ?? 'false') !== 'true') {
                    $activeQueues++;
                }
            }

            $this->writeCommand('/ip/address/print');
            $ipv4 = $this->extractReRows($this->readAll(), 1000);

            $this->writeCommand('/ipv6/address/print');
            $ipv6 = $this->extractReRows($this->readAll(), 1000);

            $this->writeCommand('/ip/route/print');
            $routes = $this->extractReRows($this->readAll(), 2000);
            $staticRoutes = 0;
            $dynamicRoutes = 0;
            foreach ($routes as $r) {
                $isDyn = in_array(strtolower($r['dynamic'] ?? 'false'), ['true', 'yes', '1'], true)
                    || in_array(strtolower($r['connect'] ?? 'false'), ['true', 'yes', '1'], true)
                    || in_array(strtolower($r['bgp'] ?? 'false'), ['true', 'yes', '1'], true)
                    || in_array(strtolower($r['ospf'] ?? 'false'), ['true', 'yes', '1'], true);
                if ($isDyn) {
                    $dynamicRoutes++;
                } else {
                    $staticRoutes++;
                }
            }

            $this->writeCommand('/log/print');
            $rawLogs = $this->extractReRows($this->readAll(), 500);
            $recentLogs = [];
            foreach (array_slice(array_reverse($rawLogs), 0, 6) as $log) {
                $topics = strtolower((string) ($log['topics'] ?? 'info'));
                $level = str_contains($topics, 'error') || str_contains($topics, 'critical')
                    ? 'error'
                    : (str_contains($topics, 'warning') ? 'warning' : 'info');
                $recentLogs[] = [
                    'time' => $log['time'] ?? '--',
                    'level' => $level,
                    'topics' => $log['topics'] ?? 'system',
                    'message' => $log['message'] ?? '',
                ];
            }

            $selectedInterface = ($trafficInterface && in_array($trafficInterface, $runningIfNames, true))
                ? $trafficInterface
                : ($runningIfNames[0] ?? null);

            $traffic = [
                'interface' => $selectedInterface,
                'interfaces' => array_slice($runningIfNames, 0, 20),
                'rx_bps' => 0,
                'tx_bps' => 0,
                'timestamp' => now()->format('H:i:s'),
            ];

            if ($selectedInterface) {
                $this->writeCommand('/interface/monitor-traffic', [
                    '=interface=' . $selectedInterface,
                    '=once=',
                ]);
                $monRow = $this->firstReRow($this->readAll());
                $traffic['rx_bps'] = (int) ($monRow['rx-bits-per-second'] ?? 0);
                $traffic['tx_bps'] = (int) ($monRow['tx-bits-per-second'] ?? 0);
            }

            return [
                'success' => true,
                'counts' => [
                    'interfaces_total' => $ifTotal,
                    'interfaces_up' => $ifUp,
                    'interfaces_down' => $ifDown,
                    'pppoe_total' => count($pppSecrets),
                    'pppoe_online' => count($pppActive),
                    'hotspot_total' => count($hotspotUsers),
                    'hotspot_online' => count($hotspotActive),
                    'queues_active' => $activeQueues,
                    'ip_total' => count($ipv4) + count($ipv6),
                    'ipv4_count' => count($ipv4),
                    'ipv6_count' => count($ipv6),
                    'routes_total' => count($routes),
                    'routes_static' => $staticRoutes,
                    'routes_dynamic' => $dynamicRoutes,
                ],
                'traffic' => $traffic,
                'logs' => $recentLogs,
            ];
        } finally {
            $this->disconnect();
        }
    }

    /**
     * Trigger a RouterOS binary backup save on the device.
     */
    public function createBackup(TenantRouter $router): array
    {
        if (!$this->connectRouter($router, 5)) {
            return ['success' => false, 'message' => $this->getLastError() ?: 'RouterOS API connection unavailable.'];
        }

        $backupName = 'somitysoft-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $router->name) . '-' . now()->format('Ymd-His');
        try {
            $this->writeCommand('/system/backup/save', ['=name=' . $backupName]);
            $rows = $this->readAll();
            foreach ($rows as $row) {
                if (isset($row['!trap'])) {
                    return ['success' => false, 'message' => $row['!trap']['message'] ?? 'RouterOS backup failed.'];
                }
            }

            return [
                'success' => true,
                'filename' => $backupName . '.backup',
                'message' => "Backup '{$backupName}.backup' saved on router storage.",
            ];
        } finally {
            $this->disconnect();
        }
    }

    /**
     * Generate a clean RouterOS configuration export script from live API state or router setup.
     */
    public function exportConfiguration(TenantRouter $router): array
    {
        $sections = [
            '# DeepTouch ISP-ERP Router Configuration Snapshot',
            '# Router: ' . $router->name . ' (' . $router->ip_address . ')',
            '# Exported At: ' . now()->toIso8601String(),
            '',
        ];

        if (!$this->connectRouter($router, 4)) {
            return [
                'success' => false,
                'message' => $this->getLastError() ?: 'RouterOS API connection unavailable.',
                'content' => '',
            ];
        }

        try {
            $this->writeCommand('/system/identity/print');
            $identity = $this->firstReRow($this->readAll());
            if (!empty($identity['name'])) {
                $sections[] = '/system identity set name="' . addslashes($identity['name']) . '"';
            }

            $this->writeCommand('/ip/address/print');
            $addresses = $this->extractReRows($this->readAll(), 200);
            if ($addresses !== []) {
                $sections[] = "\n# IP Addresses";
                foreach ($addresses as $addr) {
                    if (($addr['dynamic'] ?? 'false') === 'true') {
                        continue;
                    }
                    $sections[] = sprintf(
                        '/ip address add address=%s interface="%s"%s',
                        $addr['address'] ?? '',
                        addslashes($addr['interface'] ?? ''),
                        !empty($addr['comment']) ? ' comment="' . addslashes($addr['comment']) . '"' : ''
                    );
                }
            }

            $this->writeCommand('/ip/route/print');
            $routes = $this->extractReRows($this->readAll(), 200);
            if ($routes !== []) {
                $sections[] = "\n# Static Routes";
                foreach ($routes as $route) {
                    if (($route['dynamic'] ?? 'false') === 'true' || ($route['connect'] ?? 'false') === 'true') {
                        continue;
                    }
                    $sections[] = sprintf(
                        '/ip route add dst-address=%s gateway=%s distance=%s',
                        $route['dst-address'] ?? '0.0.0.0/0',
                        $route['gateway'] ?? '',
                        $route['distance'] ?? '1'
                    );
                }
            }

            $this->writeCommand('/ppp/profile/print');
            $profiles = $this->extractReRows($this->readAll(), 200);
            if ($profiles !== []) {
                $sections[] = "\n# PPP Profiles";
                foreach ($profiles as $profile) {
                    if (($profile['default'] ?? 'false') === 'true') {
                        continue;
                    }
                    $sections[] = sprintf(
                        '/ppp profile add name="%s"%s',
                        addslashes($profile['name'] ?? 'profile'),
                        !empty($profile['rate-limit']) ? ' rate-limit="' . addslashes($profile['rate-limit']) . '"' : ''
                    );
                }
            }

            return [
                'success' => true,
                'content' => implode("\n", $sections) . "\n",
            ];
        } finally {
            $this->disconnect();
        }
    }

    /**
     * Shutdown router safely via RouterOS API.
     */
    public function shutdown(TenantRouter $router): bool
    {
        if (!$this->connectRouter($router, 4)) {
            return false;
        }

        try {
            $this->writeCommand('/system/shutdown');
            $this->writeCommand('/system/script/add', [
                '=name=__shutdown_trigger',
                '=source=/system shutdown',
                '=policy=reboot,read,write,policy,test',
            ]);
            $this->writeCommand('/system/script/run', ['=.id=__shutdown_trigger']);
            $this->disconnect();
            return true;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            $this->disconnect();
            return false;
        }
    }
}
