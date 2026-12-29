<?php

namespace App\Http\Middleware;

use App\Services\Security\SecurityLogService;
use App\Services\Security\SecurityPolicyService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceSecurityPolicy
{
    public function __construct(
        protected SecurityPolicyService $policy,
        protected SecurityLogService $securityLogService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $this->policy->applySessionLifetime();
        } catch (\Throwable) {
            // Keep request running if settings table is unavailable during bootstrap.
        }

        if ($request->is('up')) {
            return $next($request);
        }

        $clientIp = $request->ip();

        // 1. Global IP Blacklist (applies to all web routes except health check)
        try {
            if ($this->policy->isIpBanned($clientIp)) {
                $this->safeLog($request->path(), 'Blocked by banned_ip_list policy.');

                return $this->deny($request, 'Access denied from your IP address.');
            }
        } catch (\Throwable) {
            // Fail-open on DB read failure to prevent total outage.
        }

        // 2. Owner Console IP Whitelist (when configured)
        if ($request->is('owner', 'owner/*') || $request->routeIs('owner.*')) {
            try {
                if (!$this->policy->isOwnerIpAllowed($clientIp)) {
                    $this->safeLog($request->path(), 'Owner Console access denied by owner_ip_whitelist policy.');

                    return $this->deny($request, 'Owner Console access is restricted to whitelisted IP addresses.');
                }
            } catch (\Throwable) {
                // Fail-open on DB read failure to prevent total outage.
            }
        }

        return $next($request);
    }

    private function safeLog(string $path, string $reason): void
    {
        try {
            $this->securityLogService->logSuspiciousAccess($path, $reason);
        } catch (\Throwable) {
            // Non-blocking audit log.
        }
    }

    private function deny(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        return response()->view('errors.403', [], 403);
    }
}
