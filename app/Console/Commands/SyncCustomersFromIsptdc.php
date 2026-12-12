<?php

namespace App\Console\Commands;

use App\Models\TenantCustomer;
use App\Services\Network\RadiusService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SyncCustomersFromIsptdc extends Command
{
    protected $signature = 'customers:sync-isptdc
                            {--tenant= : Target tenant ID (auto-selected if only one tenant exists)}
                            {--file=database/seeders/data/isptdc_customers_export.json : Path to exported JSON file}
                            {--dry-run : Preview changes without modifying the database}
                            {--skip-radius : Skip syncing subscribers to FreeRADIUS radcheck/radreply}';

    protected $description = 'Safely sync (update + insert) customers with full package, zone, reseller, router, OLT, billing_cycle, and status mappings from isptdc export';

    public function handle(): int
    {
        $filePath = $this->option('file');
        if (!str_starts_with($filePath, '/') && !preg_match('/^[A-Za-z]:[\\\\\\/]/', $filePath)) {
            $filePath = base_path($filePath);
        }

        if (!is_file($filePath)) {
            $this->error("Export file not found: {$filePath}");
            return self::FAILURE;
        }

        $payload = json_decode(file_get_contents($filePath), true);
        if (!is_array($payload) || empty($payload['customers'])) {
            $this->error('Invalid or empty export JSON file.');
            return self::FAILURE;
        }

        $tenantId = $this->resolveTenantId();
        if ($tenantId === null) {
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');

        $zoneColumn = Schema::hasColumn('tenant_customers', 'zone_id') ? 'zone_id' : 'coverage_zone_id';
        $hasZoneText = Schema::hasColumn('tenant_customers', 'zone');
        $packageColumn = Schema::hasColumn('tenant_customers', 'package_id') ? 'package_id' : 'internet_package_id';
        $hasPackageName = Schema::hasColumn('tenant_customers', 'package_name');
        $hasBillingCycleDate = Schema::hasColumn('tenant_customers', 'billing_cycle_date');
        $hasMikrotikStatus = Schema::hasColumn('tenant_customers', 'mikrotik_status');
        $hasWalletBalance = Schema::hasColumn('tenant_customers', 'wallet_balance');
        $hasFatherName = Schema::hasColumn('tenant_customers', 'father_name');
        $hasNationalId = Schema::hasColumn('tenant_customers', 'national_id');
        $noteColumn = Schema::hasColumn('tenant_customers', 'notes') ? 'notes' : (Schema::hasColumn('tenant_customers', 'note') ? 'note' : (Schema::hasColumn('tenant_customers', 'remarks') ? 'remarks' : null));

        $this->info("Target Tenant ID: {$tenantId}");
        $this->info('Mode: ' . ($dryRun ? 'DRY-RUN (no DB changes)' : 'LIVE EXECUTION'));

        // Build area lookup (id -> zone_id & name)
        $existingZonesById = [];
        $existingZonesByName = [];
        foreach (DB::table('tenant_coverage_zones')->where('tenant_id', $tenantId)->select('id', 'name')->get() as $z) {
            $existingZonesById[(int) $z->id] = trim((string) $z->name);
            $existingZonesByName[mb_strtolower(trim((string) $z->name))] = (int) $z->id;
        }

        $areaToZoneMap = [];
        $areaIdToName = [];
        foreach ($payload['areas'] ?? [] as $area) {
            $aid = (int) $area['id'];
            $aname = trim((string) $area['name']);
            $normName = mb_strtolower($aname);
            if (isset($existingZonesById[$aid])) {
                $areaToZoneMap[$aid] = $aid;
                $areaIdToName[$aid] = $existingZonesById[$aid];
            } elseif (isset($existingZonesByName[$normName])) {
                $zid = $existingZonesByName[$normName];
                $areaToZoneMap[$aid] = $zid;
                $areaIdToName[$aid] = $existingZonesById[$zid] ?? $aname;
            }
        }

        // Build package lookup (isptdc package_id -> live package_id & name)
        $livePackagesById = [];
        $livePackagesByName = [];
        foreach (DB::table('tenant_internet_packages')->where('tenant_id', $tenantId)->select('id', 'name')->get() as $p) {
            $livePackagesById[(int) $p->id] = trim((string) $p->name);
            $norm = preg_replace('/[^a-z0-9]/', '', strtolower((string) $p->name));
            $livePackagesByName[$norm] = (int) $p->id;
        }

        $packageMap = [];
        foreach ($payload['packages'] ?? [] as $pkg) {
            $srcId = (int) $pkg['id'];
            $srcName = trim((string) $pkg['name']);
            $norm = preg_replace('/[^a-z0-9]/', '', strtolower($srcName));
            if (isset($livePackagesByName[$norm])) {
                $packageMap[$srcId] = $livePackagesByName[$norm];
            } elseif (isset($livePackagesById[$srcId])) {
                $packageMap[$srcId] = $srcId;
            }
        }

        // Reseller mapping: 1 -> 1, 2 -> 2, 4 (main ISP) -> null
        $validResellers = DB::table('tenant_resellers')->where('tenant_id', $tenantId)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $resellerMap = [];
        foreach ($validResellers as $rid) {
            $resellerMap[$rid] = $rid;
        }

        // Router mapping: isptdc mikrotik_id 1 -> live router_id 2 (same IP 103.59.177.136)
        $defaultRouterId = DB::table('tenant_routers')->where('tenant_id', $tenantId)->where('ip_address', '103.59.177.136')->value('id')
            ?? DB::table('tenant_routers')->where('tenant_id', $tenantId)->value('id');

        // OLT mapping: isptdc 2->1 (VSOL-1G), 3->5 (WOCLK_1G), 4->2 (HSGQ-1G), 5->3 (DN-10G)
        $validOlts = DB::table('tenant_olts')->where('tenant_id', $tenantId)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $oltMap = array_filter([
            2 => 1,
            3 => 5,
            4 => 2,
            5 => 3,
        ], fn ($targetOltId) => in_array($targetOltId, $validOlts, true));

        // Preload existing customers
        $existingByUsername = [];
        $existingByCustomerId = [];
        $existingStatuses = [];
        foreach (DB::table('tenant_customers')->where('tenant_id', $tenantId)->select('id', 'username', 'customer_id', 'status')->get() as $ec) {
            $existingStatuses[(int) $ec->id] = strtolower(trim((string) ($ec->status ?? '')));
            if (!empty($ec->username)) {
                $existingByUsername[mb_strtolower(trim((string) $ec->username))] = (int) $ec->id;
            }
            if (!empty($ec->customer_id)) {
                $existingByCustomerId[trim((string) $ec->customer_id)] = (int) $ec->id;
            }
        }

        $stats = [
            'updated' => 0,
            'inserted' => 0,
            'skipped' => 0,
            'invalid_billing_cycle' => 0,
        ];

        $run = function () use (
            $payload,
            $tenantId,
            $dryRun,
            $zoneColumn,
            $hasZoneText,
            $packageColumn,
            $hasPackageName,
            $hasBillingCycleDate,
            $hasMikrotikStatus,
            $hasWalletBalance,
            $hasFatherName,
            $hasNationalId,
            $noteColumn,
            $areaToZoneMap,
            $areaIdToName,
            $packageMap,
            $livePackagesById,
            $resellerMap,
            $defaultRouterId,
            $oltMap,
            &$existingByUsername,
            &$existingByCustomerId,
            $existingStatuses,
            &$stats
        ) {
            foreach ($payload['customers'] as $row) {
                $username = trim((string) ($row['pppoe_name'] ?? ''));
                $customerCode = trim((string) ($row['customer_id'] ?? ''));

                if ($username === '' && $customerCode === '') {
                    $stats['skipped']++;
                    continue;
                }

                $targetId = null;
                if ($username !== '' && isset($existingByUsername[mb_strtolower($username)])) {
                    $targetId = $existingByUsername[mb_strtolower($username)];
                } elseif ($customerCode !== '' && isset($existingByCustomerId[$customerCode])) {
                    $targetId = $existingByCustomerId[$customerCode];
                }

                $expiryDate = null;
                $billingCycleDate = null;
                $rawCycle = trim((string) ($row['billing_cycle'] ?? ''));
                if ($rawCycle !== '') {
                    try {
                        $parsed = Carbon::parse($rawCycle);
                        $expiryDate = $parsed->format('Y-m-d');
                        if ($hasBillingCycleDate) {
                            $day = min($parsed->day, Carbon::now()->daysInMonth);
                            $billingCycleDate = Carbon::now()->setDay($day)->format('Y-m-d');
                        }
                    } catch (\Throwable $e) {
                        $stats['invalid_billing_cycle']++;
                    }
                }

                $sourceAreaId = isset($row['area_id']) ? (int) $row['area_id'] : null;
                $mappedZoneId = ($sourceAreaId && isset($areaToZoneMap[$sourceAreaId])) ? $areaToZoneMap[$sourceAreaId] : null;
                $mappedZoneName = ($sourceAreaId && isset($areaIdToName[$sourceAreaId])) ? $areaIdToName[$sourceAreaId] : null;

                $sourcePkgId = isset($row['package_id']) ? (int) $row['package_id'] : null;
                $mappedPkgId = ($sourcePkgId && isset($packageMap[$sourcePkgId])) ? $packageMap[$sourcePkgId] : null;
                $mappedPkgName = ($mappedPkgId && isset($livePackagesById[$mappedPkgId])) ? $livePackagesById[$mappedPkgId] : null;

                $sourceResellerId = isset($row['reseller_id']) ? (int) $row['reseller_id'] : null;
                $mappedResellerId = ($sourceResellerId && isset($resellerMap[$sourceResellerId])) ? $resellerMap[$sourceResellerId] : null;

                $sourceOltId = isset($row['olt_id']) ? (int) $row['olt_id'] : null;
                $mappedOltId = ($sourceOltId && isset($oltMap[$sourceOltId])) ? $oltMap[$sourceOltId] : null;

                $rawStatus = strtolower(trim((string) ($row['status'] ?? 'enabled')));
                $mikrotikStatus = ($rawStatus === 'disabled' || $rawStatus === 'inactive') ? 'disabled' : 'enabled';
                $isExpiredByDate = $expiryDate !== null && Carbon::parse($expiryDate)->lt(Carbon::today());
                $resolvedStatus = $isExpiredByDate ? 'expired' : ($mikrotikStatus === 'disabled' ? 'suspended' : 'active');

                $commonData = [
                    'reseller_id' => $mappedResellerId,
                    $zoneColumn => $mappedZoneId,
                    $packageColumn => $mappedPkgId,
                    'monthly_bill' => (float) ($row['monthly_bill'] ?? 0),
                    'due_amount' => (float) ($row['due_balance'] ?? 0),
                    'router_id' => $defaultRouterId,
                    'olt_id' => $mappedOltId,
                    'billing_type' => strtolower((string) ($row['bill_type'] ?? 'prepaid')) === 'postpaid' ? 'postpaid' : 'prepaid',
                    'expiry_date' => $expiryDate,
                    'status' => $resolvedStatus,
                    'updated_at' => now(),
                ];

                if ($hasZoneText && $mappedZoneName !== null) {
                    $commonData['zone'] = $mappedZoneName;
                }
                if ($hasPackageName && $mappedPkgName !== null) {
                    $commonData['package_name'] = $mappedPkgName;
                }
                if ($hasBillingCycleDate && $billingCycleDate !== null) {
                    $commonData['billing_cycle_date'] = $billingCycleDate;
                }
                if ($hasMikrotikStatus) {
                    $commonData['mikrotik_status'] = $mikrotikStatus;
                }
                if ($hasWalletBalance) {
                    $commonData['wallet_balance'] = (float) ($row['balance'] ?? 0);
                }
                if ($hasFatherName && !empty($row['guardian_name'])) {
                    $commonData['father_name'] = trim((string) $row['guardian_name']);
                }
                if ($hasNationalId && !empty($row['national_identity_card_no'])) {
                    $commonData['national_id'] = trim((string) $row['national_identity_card_no']);
                }

                if ($targetId !== null) {
                    if (!$dryRun) {
                        $updateData = $commonData;
                        if (in_array($existingStatuses[$targetId] ?? '', ['disconnected', 'archived'], true)) {
                            unset($updateData['status']);
                        }
                        DB::table('tenant_customers')->where('id', $targetId)->update($updateData);
                    }
                    $stats['updated']++;
                } else {
                    $insertData = array_merge($commonData, [
                        'tenant_id' => $tenantId,
                        'customer_id' => $customerCode !== '' ? $customerCode : ('CUST-' . Str::upper(Str::random(6))),
                        'name' => trim((string) ($row['name'] ?? 'Unknown')),
                        'username' => $username !== '' ? $username : $customerCode,
                        'password' => !empty($row['pppoe_password']) ? (string) $row['pppoe_password'] : Str::random(10),
                        'connection_type' => 'pppoe',
                        'phone' => trim((string) ($row['mobile'] ?? '00000000000')) ?: '00000000000',
                        'email' => !empty($row['email']) ? trim((string) $row['email']) : null,
                        'address' => !empty($row['address']) ? trim((string) $row['address']) : null,
                        'created_at' => $row['created_at'] ?? now(),
                    ]);

                    if ($noteColumn !== null) {
                        $noteVal = !empty($row['note']) ? trim((string) $row['note']) : (!empty($row['comment']) ? trim((string) $row['comment']) : null);
                        if ($noteVal !== null) {
                            $insertData[$noteColumn] = $noteVal;
                        }
                    }

                    if (!$dryRun) {
                        $newId = DB::table('tenant_customers')->insertGetId($insertData);
                        if ($username !== '') {
                            $existingByUsername[mb_strtolower($username)] = $newId;
                        }
                        if ($customerCode !== '') {
                            $existingByCustomerId[$customerCode] = $newId;
                        }
                    }
                    $stats['inserted']++;
                }
            }
        };

        if ($dryRun) {
            $run();
        } else {
            DB::transaction($run);

            if (!$this->option('skip-radius') && Schema::hasTable('radcheck')) {
                $radiusService = app(RadiusService::class);
                $radiusSynced = 0;
                $radiusFailed = 0;
                TenantCustomer::where('tenant_id', $tenantId)
                    ->orderBy('id')
                    ->chunkById(200, function ($customers) use ($radiusService, &$radiusSynced, &$radiusFailed) {
                        foreach ($customers as $customer) {
                            $res = $radiusService->syncCustomerSubscriber($customer);
                            if (!empty($res['success'])) {
                                $radiusSynced++;
                            } else {
                                $radiusFailed++;
                            }
                        }
                    });
                $this->info("RADIUS synced: {$radiusSynced} | failed: {$radiusFailed}");
            }
        }

        $this->newLine();
        $this->table(
            ['Metric', 'Count'],
            [
                ['Matched & Updated', $stats['updated']],
                ['Inserted (New)', $stats['inserted']],
                ['Skipped (No username/id)', $stats['skipped']],
                ['Invalid billing_cycle', $stats['invalid_billing_cycle']],
            ]
        );

        return self::SUCCESS;
    }

    private function resolveTenantId(): ?int
    {
        $opt = $this->option('tenant');
        if ($opt !== null && $opt !== '') {
            $exists = DB::table('tenants')->where('id', (int) $opt)->exists();
            if (!$exists) {
                $this->error("Tenant ID {$opt} not found.");
                return null;
            }
            return (int) $opt;
        }

        $tenants = DB::table('tenants')->select('id', 'name')->get();
        if ($tenants->count() === 1) {
            return (int) $tenants->first()->id;
        }

        if ($tenants->isEmpty()) {
            $this->error('No tenants found in `tenants` table.');
            return null;
        }

        $this->error('Multiple tenants found. Please pass --tenant=<id>:');
        foreach ($tenants as $t) {
            $this->line("  {$t->id}: {$t->name}");
        }
        return null;
    }
}
