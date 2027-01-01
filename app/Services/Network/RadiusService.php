<?php

namespace App\Services\Network;

use App\Models\Tenant;
use App\Models\TenantAutomationSetting;
use App\Models\TenantInternetPackage;
use App\Models\TenantIpPool;
use App\Models\TenantNas;
use App\Models\TenantRouter;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RadiusService
{
    /** Repair active RADIUS-backed subscribers whose local-secret state was mistaken for a RADIUS reject. */
    public function repairActiveRadiusSubscribers(): array
    {
        $fixed = 0;
        $failed = 0;
        \App\Models\TenantCustomer::where('status', 'active')
            ->where('mikrotik_status', 'disabled')
            ->whereHas('router', fn ($query) => $query->whereIn('connection_type', ['radius', 'hybrid']))
            ->chunkById(100, function ($customers) use (&$fixed, &$failed): void {
                foreach ($customers as $customer) {
                    $result = $this->syncCustomerSubscriber($customer);
                    $result['success'] ? $fixed++ : $failed++;
                }
            });

        return ['fixed' => $fixed, 'failed' => $failed];
    }

    /**
     * Get sanitized, unique RADIUS Group Name for a package.
     * Format: pkg_{tenant_id}_{sanitized_code_or_id}
     */
    public static function getGroupName(TenantInternetPackage $package): string
    {
        $base = $package->code ?: ('plan_' . $package->id);
        $clean = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($base));
        return "t{$package->tenant_id}_{$clean}";
    }

    /**
     * Synchronize a package's rate limits, IP pool, and attributes into FreeRADIUS radgroupreply and radgroupcheck.
     */
    public function syncPackageGroup(TenantInternetPackage $package): bool
    {
        try {
            $groupName = self::getGroupName($package);
            $tenantId = $package->tenant_id;

            DB::transaction(function () use ($package, $groupName, $tenantId) {
                // 1. Clear existing group attributes
                DB::table('radgroupreply')
                    ->where('tenant_id', $tenantId)
                    ->where('groupname', $groupName)
                    ->delete();

                DB::table('radgroupcheck')
                    ->where('tenant_id', $tenantId)
                    ->where('groupname', $groupName)
                    ->delete();

                // If package is disabled, do not re-add reply attributes
                if (!$package->is_active) {
                    return;
                }

                // 2. Insert radgroupreply attributes
                $replies = [];

                // Framed-Pool (Dynamic IP Assignment from MikroTik IP Pool)
                $pool = $this->resolvePackagePool($package);
                if ($pool) {
                    $replies[] = [
                        'groupname' => $groupName,
                        'attribute' => 'Framed-Pool',
                        'op' => ':=',
                        'value' => $pool->name,
                        'tenant_id' => $tenantId,
                    ];
                }

                // Mikrotik-Address-List (For Firewall / Walled Garden / Traffic Shaping)
                if (!empty($package->address_list)) {
                    $replies[] = [
                        'groupname' => $groupName,
                        'attribute' => 'Mikrotik-Address-List',
                        'op' => ':=',
                        'value' => $package->address_list,
                        'tenant_id' => $tenantId,
                    ];
                }

                // Port-Limit (Single Session Policy)
                $replies[] = [
                    'groupname' => $groupName,
                    'attribute' => 'Port-Limit',
                    'op' => ':=',
                    'value' => '1',
                    'tenant_id' => $tenantId,
                ];

                // Session Timeout (if validity is in hours)
                if ($package->validity_unit === 'hours' && $package->validity_days > 0) {
                    $replies[] = [
                        'groupname' => $groupName,
                        'attribute' => 'Session-Timeout',
                        'op' => ':=',
                        'value' => (string) ($package->validity_days * 3600),
                        'tenant_id' => $tenantId,
                    ];
                }

                DB::table('radgroupreply')->insert($replies);

                // 3. Insert radgroupcheck attributes (Simultaneous-Use := 1)
                DB::table('radgroupcheck')->insert([
                    'groupname' => $groupName,
                    'attribute' => 'Simultaneous-Use',
                    'op' => ':=',
                    'value' => '1',
                    'tenant_id' => $tenantId,
                ]);
            });

            Log::info("FreeRADIUS: Package #{$package->id} ('{$package->name}') synchronized to RADIUS group '{$groupName}'.");
            return true;

        } catch (Exception $e) {
            Log::error("FreeRADIUS: Failed to sync package group #{$package->id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Synchronize only the package's Framed-Pool attribute.
     * Existing group attributes and customer membership are preserved.
     */
    public function syncPackageFramedPool(TenantInternetPackage $package): bool
    {
        try {
            $groupName = self::getGroupName($package);
            $pool = $this->resolvePackagePool($package);

            DB::transaction(function () use ($groupName, $pool, $package): void {
                $query = DB::table('radgroupreply')
                    ->where('tenant_id', $package->tenant_id)
                    ->where('groupname', $groupName)
                    ->where('attribute', 'Framed-Pool');

                $values = [
                    'op' => ':=',
                    'value' => $pool->name,
                ];

                if ($query->exists()) {
                    $query->update($values);
                } else {
                    DB::table('radgroupreply')->insert(array_merge($values, [
                        'tenant_id' => $package->tenant_id,
                        'groupname' => $groupName,
                        'attribute' => 'Framed-Pool',
                    ]));
                }
            });

            return true;
        } catch (Exception $e) {
            Log::error("FreeRADIUS: Failed to sync Framed-Pool for package #{$package->id}: ".$e->getMessage());
            return false;
        }
    }

    /** Resolve the explicitly assigned pool for a RADIUS-backed package. */
    protected function resolvePackagePool(TenantInternetPackage $package): ?TenantIpPool
    {
        if (!$package->ip_pool_id) {
            throw new Exception("Package '{$package->name}' must have an IP pool assigned for RADIUS authentication.");
        }

        $pool = TenantIpPool::where('tenant_id', $package->tenant_id)
            ->whereKey($package->ip_pool_id)
            ->where('status', 'active')
            ->first();

        if (!$pool || trim((string) $pool->name) === '') {
            throw new Exception("Package '{$package->name}' has an invalid or disabled IP pool assignment.");
        }

        if ($package->router_id && $pool->router_id && (int) $package->router_id !== (int) $pool->router_id) {
            throw new Exception("Package '{$package->name}' and its IP pool belong to different MikroTik routers.");
        }

        return $pool;
    }

    /**
     * Remove a package group from FreeRADIUS tables.
     */
    public function deletePackageGroup(TenantInternetPackage $package): bool
    {
        try {
            $groupName = self::getGroupName($package);
            $tenantId = $package->tenant_id;

            DB::table('radgroupreply')
                ->where('tenant_id', $tenantId)
                ->where('groupname', $groupName)
                ->delete();

            DB::table('radgroupcheck')
                ->where('tenant_id', $tenantId)
                ->where('groupname', $groupName)
                ->delete();

            return true;
        } catch (Exception $e) {
            Log::error("FreeRADIUS: Failed to delete package group #{$package->id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Synchronize all NAS clients (Routers & Dedicated NAS) for a tenant into the `nas` table.
     */
    public function syncNasClients(Tenant $tenant): int
    {
        try {
            return $this->reconcileNasClients($tenant);
        } catch (\Illuminate\Database\QueryException $failure) {
            // Query exceptions may contain bound RADIUS credentials.
            Log::error('RADIUS client database operation failed', ['tenant_id' => $tenant->id, 'sqlstate' => $failure->getCode()]);
            throw new \RuntimeException('RADIUS client database operation failed.');
        }
    }

    private function reconcileNasClients(Tenant $tenant): int
    {
        return DB::transaction(function () use ($tenant) {
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $clients = [];
            $explicit = TenantNas::where('tenant_id', $tenant->id)->get();
            $routers = TenantRouter::where('tenant_id', $tenant->id)
                ->where('is_active', true)->whereIn('connection_type', ['radius', 'hybrid'])
                ->whereNotIn('id', $explicit->pluck('router_id')->filter())
                ->whereNotIn('ip_address', $explicit->pluck('nasname'))->get();

            foreach ($routers as $router) {
                if ($secret = $router->decrypted_radius_secret) {
                    $clients[$router->ip_address] = [
                        'shortname' => substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $router->name), 0, 32),
                        'type' => 'mikrotik', 'ports' => 1812, 'secret' => $secret,
                        'description' => $router->name,
                    ];
                }
            }
            foreach ($explicit->where('is_active', true) as $client) {
                $secret = $client->decrypted_secret;
                if (!$secret) {
                    throw new \RuntimeException('NAS shared secret unavailable.');
                }
                $clients[$client->nasname] = [
                    'shortname' => $client->shortname, 'type' => $client->type,
                    'ports' => $client->ports, 'secret' => $secret,
                    'description' => $client->description, 'server' => $client->server,
                    'community' => $client->community,
                ];
            }

            foreach ($clients as $address => $values) {
                DB::table('nas')->updateOrInsert(
                    ['tenant_id' => $tenant->id, 'nasname' => $address], $values
                );
            }
            DB::table('nas')->where('tenant_id', $tenant->id)
                ->whereNotIn('nasname', array_keys($clients))->delete();

            return count($clients);
        }, 3);
    }

    /**
     * Fetch Live Active Accounting Sessions for a tenant from `radacct`.
     */
    public function getActiveSessions(int $tenantId, ?string $search = null, int $perPage = 25)
    {
        $query = DB::table('radacct')
            ->where('tenant_id', $tenantId)
            ->whereNull('acctstoptime')
            ->orderByDesc('acctstarttime');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('framedipaddress', 'like', "%{$search}%")
                  ->orWhere('callingstationid', 'like', "%{$search}%")
                  ->orWhere('nasipaddress', 'like', "%{$search}%");
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Send Disconnect-Request (PoD / CoA) to NAS Router to immediately terminate subscriber session.
     */
    public function disconnectUser(string $username, string $nasIp, string $secret, int $port = 3799): array
    {
        // Check if radclient binary is available
        $radclient = shell_exec('which radclient 2>/dev/null');
        $radclient = $radclient ? trim($radclient) : '/usr/bin/radclient';

        if (file_exists($radclient) && is_executable($radclient)) {
            $input = "User-Name = \"{$username}\",Framed-IP-Address = 0.0.0.0";
            $cmd = "echo " . escapeshellarg($input) . " | {$radclient} -r 2 -t 3 " . escapeshellarg("{$nasIp}:{$port}") . " disconnect " . escapeshellarg($secret) . " 2>&1";
            $output = shell_exec($cmd);

            if (str_contains($output, 'Disconnect-ACK') || str_contains($output, 'Received-ACK') || str_contains($output, 'CoA-ACK')) {
                return ['success' => true, 'message' => "Session disconnected successfully via RADIUS CoA."];
            }

            return ['success' => false, 'message' => "RADIUS CoA Response: " . trim($output)];
        }

        return ['success' => false, 'message' => 'RADIUS CoA client is not installed on the server.'];
    }

    /**
     * Resolve the FreeRADIUS group name for expired/suspended subscribers.
     */
    public function getExpiredGroupName(int $tenantId, ?TenantAutomationSetting $settings = null): string
    {
        $settings ??= TenantAutomationSetting::where('tenant_id', $tenantId)->first();
        if ($settings) {
            return $settings->getExpireGroupName();
        }

        return "t{$tenantId}_expired";
    }

    /**
     * Synchronize a tenant's Expire Profile (Walled Garden / Rate-Limit / IP Pool) into FreeRADIUS radgroupreply & radgroupcheck.
     */
    public function syncExpiredProfileGroup(int $tenantId, ?TenantAutomationSetting $settings = null): bool
    {
        try {
            $settings ??= TenantAutomationSetting::where('tenant_id', $tenantId)->first();
            $groupName = $this->getExpiredGroupName($tenantId, $settings);
            $ipPool = trim((string) ($settings?->expire_ip_pool ?? ''));
            $addressList = trim((string) ($settings?->expire_address_list ?: 'expired_users'));

            DB::transaction(function () use ($tenantId, $groupName, $ipPool, $addressList) {
                DB::table('radgroupreply')
                    ->where('tenant_id', $tenantId)
                    ->where('groupname', $groupName)
                    ->delete();

                DB::table('radgroupcheck')
                    ->where('tenant_id', $tenantId)
                    ->where('groupname', $groupName)
                    ->delete();

                $replies = [
                    [
                        'groupname' => $groupName,
                        'attribute' => 'Port-Limit',
                        'op' => ':=',
                        'value' => '1',
                        'tenant_id' => $tenantId,
                    ],
                ];

                if ($ipPool !== '') {
                    $replies[] = [
                        'groupname' => $groupName,
                        'attribute' => 'Framed-Pool',
                        'op' => ':=',
                        'value' => $ipPool,
                        'tenant_id' => $tenantId,
                    ];
                }

                if ($addressList !== '') {
                    $replies[] = [
                        'groupname' => $groupName,
                        'attribute' => 'Mikrotik-Address-List',
                        'op' => ':=',
                        'value' => $addressList,
                        'tenant_id' => $tenantId,
                    ];
                }

                DB::table('radgroupreply')->insert($replies);

                DB::table('radgroupcheck')->insert([
                    'groupname' => $groupName,
                    'attribute' => 'Simultaneous-Use',
                    'op' => ':=',
                    'value' => '1',
                    'tenant_id' => $tenantId,
                ]);
            });

            Log::info("FreeRADIUS: Expire profile group '{$groupName}' synchronized for tenant #{$tenantId}.");
            return true;
        } catch (Exception $e) {
            Log::error("FreeRADIUS: Failed to sync expire profile group for tenant #{$tenantId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Synchronize a customer subscriber's credentials, group, and static attributes to FreeRADIUS.
     */
    public function syncCustomerSubscriber(\App\Models\TenantCustomer $customer): array
    {
        $username = $customer->username ?: $customer->pppoe_username;
        if (empty($username)) {
            return ['success' => false, 'message' => 'Subscriber has no username configured.'];
        }

        $tenantId = (int) $customer->tenant_id;
        $effectiveStatus = $customer->effective_status;
        $rawStatus = strtolower((string) ($customer->status ?? 'active'));
        $isExpiredOrSuspended = in_array($effectiveStatus, ['expired', 'suspended'], true)
            || in_array($rawStatus, ['expired', 'suspended'], true);
        $isRadiusBacked = in_array(strtolower((string) $customer->router?->connection_type), ['radius', 'hybrid'], true);
        $isHardDisabled = in_array($effectiveStatus, ['disabled', 'disconnected', 'archived', 'suspended'], true)
            || (!$isExpiredOrSuspended && ! $isRadiusBacked && strtolower((string) ($customer->mikrotik_status ?? '')) === 'disabled');

        $settings = $isExpiredOrSuspended
            ? TenantAutomationSetting::where('tenant_id', $tenantId)->first()
            : null;
        $autoCutEnabled = $settings ? (bool) $settings->auto_cut_enabled : true;
        // Expired/suspended subscribers must not be able to authenticate. A pool or
        // disabled-secret action may control traffic policy, but it must never allow
        // a fresh PPP session to be established after Auto-Cut.
        $useReject = $isHardDisabled || $isExpiredOrSuspended;
        $useExpireProfile = $isExpiredOrSuspended && $autoCutEnabled && !$useReject;

        try {
            if ($isRadiusBacked && !$useReject && !$useExpireProfile && !$customer->package) {
                throw new Exception('RADIUS subscriber must have an active package with an explicit IP pool.');
            }

            DB::transaction(function () use ($customer, $username, $tenantId, $useReject, $useExpireProfile, $settings) {
                // 1. Clean previous check and reply entries
                DB::table('radcheck')->where('tenant_id', $tenantId)->where('username', $username)->delete();
                DB::table('radreply')->where('tenant_id', $tenantId)->where('username', $username)->delete();
                DB::table('radusergroup')->where('tenant_id', $tenantId)->where('username', $username)->delete();

                // 2. Authentication Check Entry (Cleartext-Password or Reject)
                if ($useReject) {
                    DB::table('radcheck')->insert([
                        'username' => $username,
                        'attribute' => 'Auth-Type',
                        'op' => ':=',
                        'value' => 'Reject',
                        'tenant_id' => $tenantId,
                    ]);
                } else {
                    $password = $customer->password ?: $customer->pppoe_password;
                    if (empty($password)) {
                        throw new Exception("Subscriber '{$username}' has no password configured.");
                    }
                    DB::table('radcheck')->insert([
                        'username' => $username,
                        'attribute' => 'Cleartext-Password',
                        'op' => ':=',
                        'value' => $password,
                        'tenant_id' => $tenantId,
                    ]);

                    // MAC Lock / Calling-Station-Id if provided
                    if ($customer->mac_lock_enabled && !empty($customer->mac_address)) {
                        DB::table('radcheck')->insert([
                            'username' => $username,
                            'attribute' => 'Calling-Station-Id',
                            'op' => '==',
                            'value' => strtoupper($customer->mac_address),
                            'tenant_id' => $tenantId,
                        ]);
                    }
                }

                // 3. User Group Affiliation (Expire Profile or Package Profile)
                if ($useExpireProfile) {
                    $this->syncExpiredProfileGroup($tenantId, $settings);
                    $expiredGroup = $this->getExpiredGroupName($tenantId, $settings);

                    DB::table('radusergroup')->insert([
                        'username' => $username,
                        'groupname' => $expiredGroup,
                        'priority' => 1,
                        'tenant_id' => $tenantId,
                    ]);
                } elseif (!$useReject && $customer->package) {
                    if (!$this->syncPackageGroup($customer->package)) {
                        throw new Exception('Package RADIUS policy could not be synchronized.');
                    }
                    $groupName = self::getGroupName($customer->package);

                    DB::table('radusergroup')->insert([
                        'username' => $username,
                        'groupname' => $groupName,
                        'priority' => 1,
                        'tenant_id' => $tenantId,
                    ]);
                }

                // 4. Subscriber Reply Attributes.
                // A package-backed pool is authoritative for PPPoE subscribers. The
                // customer ip_address field is also used for the last observed live
                // session address, so emitting it here would turn a dynamic pool
                // assignment into an unintended static Framed-IP-Address override.
                if (!$useReject && !$useExpireProfile && $customer->package) {
                    $this->resolvePackagePool($customer->package);

                    // If subscriber has an active Peak/Off-Peak schedule, assign the
                    // scheduled package's RADIUS group directly so radgroupreply `:=`
                    // always matches the current time window.
                    if (\Illuminate\Support\Facades\Schema::hasTable('tenant_customer_bandwidth_schedules')) {
                        $activeSchedule = \App\Models\TenantCustomerBandwidthSchedule::where('tenant_id', $tenantId)
                            ->where('customer_id', $customer->id)
                            ->where('is_active', true)
                            ->with(['peakPackage', 'offPeakPackage'])
                            ->first();
                        if ($activeSchedule) {
                            $bwService = app(\App\Services\Network\BandwidthScheduleService::class);
                            if ($bwService->isCustomerEligible($customer)) {
                                $targetMode = $activeSchedule->resolveTargetMode();
                                $targetPkg = $activeSchedule->packageForMode($targetMode);
                                if ($targetPkg && $this->syncPackageGroup($targetPkg)) {
                                    DB::table('radusergroup')
                                        ->where('tenant_id', $tenantId)
                                        ->where('username', $username)
                                        ->delete();
                                    DB::table('radusergroup')->insert([
                                        'username' => $username,
                                        'groupname' => self::getGroupName($targetPkg),
                                        'priority' => 1,
                                        'tenant_id' => $tenantId,
                                    ]);
                                }
                            }
                        }
                    }
                }
            });

            Log::info("FreeRADIUS: Subscriber '{$username}' (Tenant #{$tenantId}) synchronized. Status: {$effectiveStatus}, Mode: " . ($useReject ? 'reject' : ($useExpireProfile ? 'expire_profile' : 'active')));
            return ['success' => true, 'message' => "FreeRADIUS subscriber '{$username}' synced."];

        } catch (Exception $e) {
            Log::error("FreeRADIUS: Failed to sync subscriber '{$username}': " . $e->getMessage());
            return ['success' => false, 'message' => "FreeRADIUS sync failed: " . $e->getMessage()];
        }
    }

    /**
     * Disconnect an active subscriber session via RADIUS CoA (port 3799) with MikroTik API fallback.
     */
    public function disconnectSubscriberWithFallback(\App\Models\TenantCustomer $customer, ?MikrotikApiService $mikrotikApi = null): array
    {
        $username = $customer->username ?: $customer->pppoe_username;
        if (empty($username)) {
            return ['success' => false, 'method' => 'none', 'message' => 'Subscriber has no username configured.'];
        }

        $tenantId = (int) $customer->tenant_id;
        $activeSession = DB::table('radacct')
            ->where('tenant_id', $tenantId)
            ->where('username', $username)
            ->whereNull('acctstoptime')
            ->orderByDesc('acctstarttime')
            ->first();

        $nasIp = $activeSession?->nasipaddress ?: $customer->router?->ip_address;
        if (!empty($nasIp)) {
            $nas = DB::table('nas')
                ->where('tenant_id', $tenantId)
                ->where('nasname', $nasIp)
                ->first();
            $nasSecret = $nas?->secret ?: ($customer->router?->decrypted_radius_secret ?: 'radiussecret');
            $coaRes = $this->disconnectUser($username, $nasIp, $nasSecret, 3799);
            if (!empty($coaRes['success'])) {
                if ($customer->router && $customer->router->is_active) {
                    $api = $mikrotikApi ?? app(MikrotikApiService::class);
                    $apiRes = $api->terminateActiveSession($customer->router, $username);
                    if (!empty($apiRes['success'])) {
                        return ['success' => true, 'method' => 'coa+mikrotik_api', 'message' => $apiRes['message']];
                    }
                }

                return ['success' => true, 'method' => 'coa', 'message' => $coaRes['message']];
            }
        }

        if ($customer->router && $customer->router->is_active) {
            $api = $mikrotikApi ?? app(MikrotikApiService::class);
            $apiRes = $api->terminateActiveSession($customer->router, $username);
            if (!empty($apiRes['success'])) {
                return ['success' => true, 'method' => 'mikrotik_api', 'message' => $apiRes['message'] ?? 'Session terminated via MikroTik API.'];
            }

            return ['success' => false, 'method' => 'mikrotik_api', 'message' => $apiRes['message'] ?? 'Failed to terminate session.'];
        }

        return ['success' => false, 'method' => 'coa', 'message' => 'RADIUS CoA failed and no active MikroTik router fallback available.'];
    }

    /**
     * Remove subscriber credentials completely from FreeRADIUS.
     */
    public function removeCustomerSubscriber(\App\Models\TenantCustomer $customer): bool
    {
        $username = $customer->username ?: $customer->pppoe_username;
        if (empty($username)) {
            return false;
        }

        try {
            $tenantId = (int) $customer->tenant_id;
            DB::table('radcheck')->where('tenant_id', $tenantId)->where('username', $username)->delete();
            DB::table('radreply')->where('tenant_id', $tenantId)->where('username', $username)->delete();
            DB::table('radusergroup')->where('tenant_id', $tenantId)->where('username', $username)->delete();
            return true;
        } catch (Exception $e) {
            Log::error("FreeRADIUS: Failed to delete subscriber '{$username}': " . $e->getMessage());
            return false;
        }
    }
}
