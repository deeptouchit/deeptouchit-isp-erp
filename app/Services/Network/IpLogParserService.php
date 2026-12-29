<?php

namespace App\Services\Network;

use App\Models\IpConnectionLog;
use App\Models\TenantCustomer;
use App\Models\TenantRouter;
use Carbon\Carbon;

class IpLogParserService
{
    private const PATTERN = '/^(?:<\d+>)?(?:(?:\d{1,3}\s+)?(\d{4}-\d{2}-\d{2}[T\s]\S+|[A-Z][a-z]{2}\s+\d{1,2}\s+\d{2}:\d{2}:\d{2}|[a-z]{3}\/\d{1,2}(?:\/\d{4})?\s+\d{2}:\d{2}:\d{2})\s+)?(?:firewall,\S+\s+|(?![^:\s]+:\s+)\S+\s+)?([^:\s]+):\s+(?:\S+\s+)?\S+:\s+in:<pppoe-([^>]+)>.*?(?:connection-state:([a-zA-Z0-9,_-]+)\s+)?proto\s+(TCP|UDP|ICMP)\b.*?NAT\s+\(([0-9.]+):(\d+)->([0-9.]+):(\d+)\)->([0-9.]+):(\d+)/i';

    /** @var array<string, int> Recent NAT mapping timestamps to suppress UDP/scan floods */
    private array $recentMappings = [];
    private int $lastPruneAt = 0;

    /**
     * Parse a raw MikroTik NAT/firewall syslog line into structured fields.
     */
    public function parse(string $rawLine): ?array
    {
        $line = trim($rawLine);
        if ($line === '' || ! preg_match(self::PATTERN, $line, $m)) {
            return null;
        }

        $loggedAt = $this->parseRouterTimestamp($m[1] ?? '');

        return [
            'logged_at' => $loggedAt,
            'router_prefix' => $m[2],
            'pppoe_username' => $m[3],
            'connection_state' => $m[4] !== '' ? strtolower($m[4]) : null,
            'protocol' => strtoupper($m[5]),
            'private_ip' => $m[6],
            'private_port' => (int) $m[7],
            'public_ip' => $m[8],
            'public_port' => (int) $m[9],
            'dst_ip' => $m[10],
            'dst_port' => (int) $m[11],
            'raw_hash' => hash('sha256', $line),
            'raw_message' => $line,
        ];
    }

    /**
     * Parse ISO-8601, RFC 3164 (BSD syslog), or MikroTik date/time stamps.
     */
    private function parseRouterTimestamp(string $raw): Carbon
    {
        $raw = trim($raw);
        if ($raw === '') {
            return now()->utc();
        }

        // BSD syslog format e.g. "Dec 29 16:52:32" (no year, router local time Asia/Dhaka)
        if (preg_match('/^[A-Za-z]{3}\s+\d{1,2}\s+\d{2}:\d{2}:\d{2}$/', $raw)) {
            try {
                $nowLocal = now('Asia/Dhaka');
                $parsed = Carbon::createFromFormat('M j H:i:s', preg_replace('/\s+/', ' ', $raw), 'Asia/Dhaka')
                    ->year($nowLocal->year);
                if ($parsed->greaterThan($nowLocal->copy()->addDay())) {
                    $parsed->subYear();
                }

                return $parsed->utc();
            } catch (\Throwable) {
                return now()->utc();
            }
        }

        // MikroTik short date e.g. "dec/29 16:52:32" or "dec/29/2026 16:52:32"
        if (preg_match('/^([a-z]{3})\/(\d{1,2})(?:\/(\d{4}))?\s+(\d{2}:\d{2}:\d{2})$/i', $raw, $dm)) {
            try {
                $year = ! empty($dm[3]) ? (int) $dm[3] : now('Asia/Dhaka')->year;
                $parsed = Carbon::createFromFormat('M/j/Y H:i:s', ucfirst(strtolower($dm[1])) . '/' . (int) $dm[2] . '/' . $year . ' ' . $dm[4], 'Asia/Dhaka');

                return $parsed->utc();
            } catch (\Throwable) {
                return now()->utc();
            }
        }

        // ISO-8601 / RFC 5424 timestamp (e.g. "2026-12-29T16:52:32+06:00" or "2026-12-29T10:52:32Z")
        try {
            $hasExplicitTz = (bool) preg_match('/(?:Z|[+\-]\d{2}:?\d{2})$/i', $raw);

            return Carbon::parse($raw, $hasExplicitTz ? null : 'Asia/Dhaka')->utc();
        } catch (\Throwable) {
            return now()->utc();
        }
    }

    /**
     * Resolve router, check tenant ip_log_enabled, and store log safely.
     */
    public function ingest(string $rawLine, ?string $sourceIp = null): bool
    {
        $parsed = $this->parse($rawLine);
        if ($parsed === null) {
            return false;
        }

        // Business-grade CGNAT logging: persist only new connection starts
        // (drop noisy established/related/invalid duplicates when connection-state is present).
        $connState = $parsed['connection_state'];
        if ($connState !== null && $connState !== '') {
            $states = array_map('trim', explode(',', strtolower($connState)));
            if (! in_array('new', $states, true)) {
                return false;
            }
        }

        // Suppress UDP/P2P port-scan floods on identical NAT source mapping within 10 seconds
        // (preserves BTRC public_ip:public_port -> private_ip:private_port attribution cleanly).
        if ($parsed['protocol'] === 'UDP') {
            $nowTs = time();
            if ($nowTs - $this->lastPruneAt >= 30 || count($this->recentMappings) > 20000) {
                $cutoff = $nowTs - 10;
                foreach ($this->recentMappings as $k => $ts) {
                    if ($ts < $cutoff) {
                        unset($this->recentMappings[$k]);
                    }
                }
                $this->lastPruneAt = $nowTs;
            }
            $mapKey = "{$parsed['router_prefix']}|{$parsed['pppoe_username']}|{$parsed['private_ip']}:{$parsed['private_port']}|{$parsed['public_ip']}:{$parsed['public_port']}";
            if (isset($this->recentMappings[$mapKey]) && ($nowTs - $this->recentMappings[$mapKey]) < 10) {
                return false;
            }
            $this->recentMappings[$mapKey] = $nowTs;
        }

        $router = TenantRouter::with('tenant')
            ->where('is_active', true)
            ->when($sourceIp, fn ($q) => $q->where('ip_address', $sourceIp))
            ->first();

        if (! $router && $parsed['router_prefix'] !== '') {
            $router = TenantRouter::with('tenant')
                ->where('is_active', true)
                ->where('name', $parsed['router_prefix'])
                ->first();
        }

        if (! $router || ! $router->tenant || ! $router->tenant->ip_log_enabled) {
            return false;
        }

        $customerId = TenantCustomer::where('tenant_id', $router->tenant_id)
            ->where('username', $parsed['pppoe_username'])
            ->value('id');

        IpConnectionLog::insertOrIgnore([
            'tenant_id' => $router->tenant_id,
            'router_id' => $router->id,
            'customer_id' => $customerId,
            'pppoe_username' => $parsed['pppoe_username'],
            'protocol' => $parsed['protocol'],
            'private_ip' => $parsed['private_ip'],
            'private_port' => $parsed['private_port'],
            'public_ip' => $parsed['public_ip'],
            'public_port' => $parsed['public_port'],
            'dst_ip' => $parsed['dst_ip'],
            'dst_port' => $parsed['dst_port'],
            'connection_state' => $parsed['connection_state'],
            'logged_at' => $parsed['logged_at']->format('Y-m-d H:i:s'),
            'raw_hash' => $parsed['raw_hash'],
            'raw_message' => $parsed['raw_message'],
            'created_at' => now()->utc()->format('Y-m-d H:i:s'),
        ]);

        return true;
    }
}
