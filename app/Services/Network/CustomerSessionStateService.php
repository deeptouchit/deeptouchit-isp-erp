<?php

namespace App\Services\Network;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantRouter;
use App\Models\TenantNas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerSessionStateService
{
    public function __construct(private readonly MikrotikApiService $mikrotikApi)
    {
    }

    /**
     * Synchronize authoritative session sources without destroying the last known
     * state when every source is unavailable.
     *
     * @return array{success: bool, degraded: bool, status: string, active_count: int, online_usernames: array, successful_sources: int, failed_sources: int, errors: array}
     */
    public function syncTenant(Tenant $tenant): array
    {
        $routers = TenantRouter::where('tenant_id', $tenant->id)->where('is_active', true)->get();
        if ($routers->isEmpty()) {
            $routers = TenantRouter::where('tenant_id', $tenant->id)->get();
        }

        $activeUsernames = [];
        $successfulSources = 0;
        $failedSources = 0;
        $errors = [];

        foreach ($routers as $router) {
            // RADIUS-only routers do not expose live sessions through RouterOS API.
            // Polling them creates false API failures and can hide healthy sessions.
            if (strtolower((string) ($router->connection_type ?: 'radius')) === 'radius') {
                continue;
            }
            try {
                $result = $this->mikrotikApi->getActivePppoe($router);
                if (empty($result['success'])) {
                    $failedSources++;
                    $errors[] = "MikroTik {$router->name}: " . ($result['message'] ?? 'poll failed');
                    continue;
                }

                $successfulSources++;
                foreach (($result['data'] ?? []) as $session) {
                    $username = trim((string) ($session['name'] ?? ''));
                    if ($username !== '') {
                        $activeUsernames[$username] = true;
                    }
                }
            } catch (\Throwable $error) {
                $failedSources++;
                $errors[] = "MikroTik {$router->name}: {$error->getMessage()}";
            }
        }

        $hasRadiusSource = $routers->contains(fn (TenantRouter $router) => in_array(
            strtolower((string) ($router->connection_type ?: 'radius')), ['radius', 'hybrid'], true
        ));
        if ($hasRadiusSource) {
            try {
                $radiusNasIps = $routers
                    ->filter(fn (TenantRouter $router) => in_array(
                        strtolower((string) ($router->connection_type ?: 'radius')), ['radius', 'hybrid'], true
                    ))
                    ->pluck('ip_address')
                    ->map(fn ($ip) => trim((string) $ip))
                    ->filter()
                    ->values();
                $radiusNasIps = $radiusNasIps
                    ->merge(TenantNas::where('tenant_id', $tenant->id)->pluck('nasname'))
                    ->map(fn ($ip) => trim((string) $ip))
                    ->filter()
                    ->unique()
                    ->values();
                $radiusSessions = DB::table('radacct')
                    ->when($radiusNasIps->isNotEmpty(), fn ($query) => $query->whereIn('nasipaddress', $radiusNasIps->all()))
                    ->when($radiusNasIps->isEmpty(), fn ($query) => $query->whereRaw('1 = 0'))
                    ->whereNull('acctstoptime')
                    ->pluck('username');
                $successfulSources++;
                foreach ($radiusSessions as $username) {
                    $username = trim((string) $username);
                    if ($username !== '') {
                        $activeUsernames[$username] = true;
                    }
                }
            } catch (\Throwable $error) {
                $failedSources++;
                $errors[] = 'FreeRADIUS: ' . $error->getMessage();
            }
        }

        $onlineList = array_values(array_keys($activeUsernames));
        if ($successfulSources === 0) {
            return [
                'success' => false,
                'degraded' => true,
                'status' => 'failed',
                'active_count' => 0,
                'online_usernames' => [],
                'successful_sources' => 0,
                'failed_sources' => $failedSources,
                'errors' => $errors,
            ];
        }

        $syncedAt = now();
        $customerUsernameColumns = ['username'];
        if (Schema::hasColumn('tenant_customers', 'pppoe_username')) {
            $customerUsernameColumns[] = 'pppoe_username';
        }
        TenantCustomer::where('tenant_id', $tenant->id)->update([
            'online_status' => 'offline',
            'last_sync_at' => $syncedAt,
        ]);
        foreach (array_chunk(array_map('strval', $onlineList), 500) as $chunk) {
            TenantCustomer::where('tenant_id', $tenant->id)
                ->where(function ($query) use ($chunk, $customerUsernameColumns) {
                    $query->whereIn('username', $chunk);
                    if (in_array('pppoe_username', $customerUsernameColumns, true)) {
                        $query->orWhereIn('pppoe_username', $chunk);
                    }
                })
                ->update([
                    'online_status' => 'online',
                    'last_online_at' => $syncedAt,
                    'last_sync_at' => $syncedAt,
                ]);
        }

        return [
            'success' => true,
            'degraded' => $failedSources > 0,
            'status' => $failedSources > 0 ? 'degraded' : 'healthy',
            'active_count' => count($onlineList),
            'online_usernames' => $onlineList,
            'successful_sources' => $successfulSources,
            'failed_sources' => $failedSources,
            'errors' => $errors,
        ];
    }
}
