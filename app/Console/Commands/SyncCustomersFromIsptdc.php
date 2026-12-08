<?php

namespace App\Console\Commands;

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
                            {--create-missing-zones : Create missing zones in tenant_coverage_zones if not found}';

    protected $description = 'Safely sync (update + insert) customers, billing_cycle/expiry_date, and area/zone IDs from isptdc export';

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
        $createMissingZones = (bool) $this->option('create-missing-zones');

        $zoneColumn = Schema::hasColumn('tenant_customers', 'zone_id') ? 'zone_id' : 'coverage_zone_id';
        $hasBillingCycleDate = Schema::hasColumn('tenant_customers', 'billing_cycle_date');
        $hasMikrotikStatus = Schema::hasColumn('tenant_customers', 'mikrotik_status');
        $noteColumn = Schema::hasColumn('tenant_customers', 'notes') ? 'notes' : (Schema::hasColumn('tenant_customers', 'note') ? 'note' : null);

        $this->info("Target Tenant ID: {$tenantId}");
        $this->info("Zone Column: {$zoneColumn} | billing_cycle_date column: " . ($hasBillingCycleDate ? 'YES' : 'NO'));
        $this->info('Mode: ' . ($dryRun ? 'DRY-RUN (no DB changes)' : 'LIVE EXECUTION'));

        // Build area lookup from export
        $sourceAreas = [];
        foreach ($payload['areas'] ?? [] as $area) {
            $sourceAreas[(int) $area['id']] = trim((string) $area['name']);
        }

        // Load existing tenant_coverage_zones
        $existingZonesById = [];
        $existingZonesByName = [];
        $zones = DB::table('tenant_coverage_zones')
            ->where('tenant_id', $tenantId)
            ->select('id', 'name')
            ->get();

        foreach ($zones as $z) {
            $existingZonesById[(int) $z->id] = $z->name;
            $existingZonesByName[mb_strtolower(trim((string) $z->name))] = (int) $z->id;
        }

        // Map source area_id -> target zone_id
        $areaToZoneMap = [];
        $unmappedAreas = [];
        foreach ($sourceAreas as $areaId => $areaName) {
            $normName = mb_strtolower($areaName);
            if (isset($existingZonesByName[$normName])) {
                $areaToZoneMap[$areaId] = $existingZonesByName[$normName];
            } elseif (isset($existingZonesById[$areaId])) {
                $areaToZoneMap[$areaId] = $areaId;
            } elseif ($createMissingZones && !$dryRun) {
                $newZoneId = DB::table('tenant_coverage_zones')->insertGetId([
                    'tenant_id' => $tenantId,
                    'name' => $areaName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $areaToZoneMap[$areaId] = $newZoneId;
                $existingZonesByName[$normName] = $newZoneId;
            } else {
                $unmappedAreas[$areaId] = $areaName;
            }
        }

        if (!empty($unmappedAreas)) {
            $this->warn('Unmapped areas (' . count($unmappedAreas) . '):');
            foreach ($unmappedAreas as $aid => $aname) {
                $this->line("  - area_id {$aid}: {$aname}");
            }
        }

        // Preload existing customers for this tenant
        $existingByUsername = [];
        $existingByCustomerId = [];
        $existingCustomers = DB::table('tenant_customers')
            ->where('tenant_id', $tenantId)
            ->select('id', 'username', 'customer_id')
            ->get();

        foreach ($existingCustomers as $ec) {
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
            $hasBillingCycleDate,
            $hasMikrotikStatus,
            $noteColumn,
            $areaToZoneMap,
            &$existingByUsername,
            &$existingByCustomerId,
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

                $rawStatus = strtolower(trim((string) ($row['status'] ?? 'enabled')));
                $mikrotikStatus = ($rawStatus === 'disabled' || $rawStatus === 'inactive') ? 'disabled' : 'enabled';
                $isExpiredByDate = $expiryDate !== null && Carbon::parse($expiryDate)->lt(Carbon::today());
                $resolvedStatus = $isExpiredByDate ? 'expired' : 'active';

                if ($targetId !== null) {
                    $updateData = ['updated_at' => now()];
                    if ($expiryDate !== null) {
                        $updateData['expiry_date'] = $expiryDate;
                    }
                    if ($hasBillingCycleDate && $billingCycleDate !== null) {
                        $updateData['billing_cycle_date'] = $billingCycleDate;
                    }
                    if ($mappedZoneId !== null) {
                        $updateData[$zoneColumn] = $mappedZoneId;
                    }
                    $updateData['status'] = $resolvedStatus;
                    if ($hasMikrotikStatus) {
                        $updateData['mikrotik_status'] = $mikrotikStatus;
                    }

                    if (!$dryRun) {
                        DB::table('tenant_customers')->where('id', $targetId)->update($updateData);
                    }
                    $stats['updated']++;
                } else {
                    $insertData = [
                        'tenant_id' => $tenantId,
                        $zoneColumn => $mappedZoneId,
                        'customer_id' => $customerCode !== '' ? $customerCode : ('CUST-' . Str::upper(Str::random(6))),
                        'name' => trim((string) ($row['name'] ?? 'Unknown')),
                        'username' => $username !== '' ? $username : $customerCode,
                        'password' => (string) ($row['pppoe_password'] ?? '123456'),
                        'connection_type' => 'pppoe',
                        'phone' => trim((string) ($row['mobile'] ?? '00000000000')) ?: '00000000000',
                        'email' => !empty($row['email']) ? trim((string) $row['email']) : null,
                        'address' => !empty($row['address']) ? trim((string) $row['address']) : null,
                        'billing_type' => strtolower((string) ($row['bill_type'] ?? 'prepaid')) === 'postpaid' ? 'postpaid' : 'prepaid',
                        'expiry_date' => $expiryDate,
                        'status' => $resolvedStatus,
                        'created_at' => $row['created_at'] ?? now(),
                        'updated_at' => now(),
                    ];

                    if ($hasMikrotikStatus) {
                        $insertData['mikrotik_status'] = $mikrotikStatus;
                    }

                    if ($noteColumn !== null) {
                        $noteVal = !empty($row['note']) ? trim((string) $row['note']) : (!empty($row['comment']) ? trim((string) $row['comment']) : null);
                        if ($noteVal !== null) {
                            $insertData[$noteColumn] = $noteVal;
                        }
                    }

                    if ($hasBillingCycleDate && $billingCycleDate !== null) {
                        $insertData['billing_cycle_date'] = $billingCycleDate;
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
        }

        $this->newLine();
        $this->table(
            ['Metric', 'Count'],
            [
                ['Matched & Updated', $stats['updated']],
                ['Inserted (New)', $stats['inserted']],
                ['Skipped (No username/id)', $stats['skipped']],
                ['Invalid billing_cycle', $stats['invalid_billing_cycle']],
                ['Unmapped Areas', count($unmappedAreas)],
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

    private function mapStatus(string $status): string
    {
        return match (strtolower(trim($status))) {
            'active' => 'active',
            'expired' => 'expired',
            'suspended', 'inactive', 'disabled' => 'suspended',
            'pending' => 'pending',
            default => 'active',
        };
    }
}
