<?php

namespace App\Services\Network;

use App\Models\IpConnectionLog;
use App\Models\TenantCustomer;
use App\Models\TenantRouter;
use Carbon\Carbon;

class IpLogParserService
{
    private const PATTERN = '/^(?:<\d+>)?(?:(\d{4}-\d{2}-\d{2}\S+)\s+)?(?:firewall,\S+\s+)?([^:\s]+):\s+(?:\S+\s+)?\S+:\s+in:<pppoe-([^>]+)>.*?(?:connection-state:([a-zA-Z0-9,_-]+)\s+)?proto\s+(TCP|UDP|ICMP)\b.*?NAT\s+\(([0-9.]+):(\d+)->([0-9.]+):(\d+)\)->([0-9.]+):(\d+)/i';

    /**
     * Parse a raw MikroTik NAT/firewall syslog line into structured fields.
     */
    public function parse(string $rawLine): ?array
    {
        $line = trim($rawLine);
        if ($line === '' || ! preg_match(self::PATTERN, $line, $m)) {
            return null;
        }

        try {
            $loggedAt = $m[1] !== '' ? Carbon::parse($m[1])->utc() : now()->utc();
        } catch (\Throwable) {
            $loggedAt = now()->utc();
        }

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
     * Resolve router, check tenant ip_log_enabled, and store log safely.
     */
    public function ingest(string $rawLine, ?string $sourceIp = null): bool
    {
        $parsed = $this->parse($rawLine);
        if ($parsed === null) {
            return false;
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
