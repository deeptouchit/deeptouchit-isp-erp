<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PDO;

class SyncStaffFromIsptdc extends Command
{
    protected $signature = 'staff:sync-isptdc
                            {--tenant= : Target tenant ID (auto-selected if only one tenant exists)}
                            {--db=isptdc : Source MySQL database name}
                            {--include-resellers : Also sync reseller owner accounts}
                            {--dry-run : Preview changes without modifying the database}';

    protected $description = 'Sync root admin, managers, collectors, and technicians from local isptdc MySQL database into users table';

    public function handle(): int
    {
        $tenantId = $this->resolveTenantId();
        if ($tenantId === null) {
            return self::FAILURE;
        }

        $sourceDb = (string) $this->option('db');
        $dryRun = (bool) $this->option('dry-run');
        $includeResellers = (bool) $this->option('include-resellers');

        try {
            $pdo = new PDO(
                'mysql:host=' . env('DB_HOST', '127.0.0.1') . ';port=' . env('DB_PORT', '3306') . ";dbname={$sourceDb};charset=utf8mb4",
                env('DB_USERNAME', 'root'),
                env('DB_PASSWORD', '')
            );
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (\Throwable $e) {
            $this->error("Failed to connect to source database '{$sourceDb}': " . $e->getMessage());
            return self::FAILURE;
        }

        $this->info("Target Tenant ID: {$tenantId}");
        $this->info("Source DB: {$sourceDb}");
        $this->info('Mode: ' . ($dryRun ? 'DRY-RUN (no DB changes)' : 'LIVE EXECUTION'));

        // Build source reseller user_id -> target tenant_resellers.id map
        $targetResellers = DB::table('tenant_resellers')
            ->where('tenant_id', $tenantId)
            ->get(['id', 'name'])
            ->keyBy(fn ($r) => mb_strtolower(trim((string) $r->name)));

        $sourceParentToResellerId = [];
        try {
            $srcResellers = $pdo->query('SELECT id, user_id, name, is_main_isp FROM resellers')->fetchAll(PDO::FETCH_ASSOC);
            foreach ($srcResellers as $sr) {
                $parentUserId = (int) ($sr['user_id'] ?? 0);
                if ($parentUserId <= 0) {
                    continue;
                }
                if (!empty($sr['is_main_isp'])) {
                    $sourceParentToResellerId[$parentUserId] = null;
                    continue;
                }
                $key = mb_strtolower(trim((string) ($sr['name'] ?? '')));
                if ($key !== '' && isset($targetResellers[$key])) {
                    $sourceParentToResellerId[$parentUserId] = (int) $targetResellers[$key]->id;
                } elseif (DB::table('tenant_resellers')->where('tenant_id', $tenantId)->where('id', (int) $sr['id'])->exists()) {
                    $sourceParentToResellerId[$parentUserId] = (int) $sr['id'];
                }
            }
        } catch (\Throwable $e) {
            // Fallback mapping if resellers table differs
            $sourceParentToResellerId[4] = null;
        }

        // Known fallback for Tithi Digital (user_id 4 = main ISP)
        if (!array_key_exists(4, $sourceParentToResellerId)) {
            $sourceParentToResellerId[4] = null;
        }

        $sql = "SELECT u.id, u.parent_id, u.name, u.username, u.email, u.phone, u.address, u.password, u.status, u.created_at, r.name as role_name
                FROM users u
                LEFT JOIN model_has_roles mhr ON mhr.model_id = u.id
                LEFT JOIN roles r ON r.id = mhr.role_id
                WHERE u.deleted_at IS NULL
                ORDER BY u.id ASC";
        $sourceUsers = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $roleBySlug = Schema::hasTable('tenant_roles')
            ? DB::table('tenant_roles')->where('tenant_id', $tenantId)->pluck('id', 'slug')->all()
            : [];
        $hasUserRolesTable = Schema::hasTable('tenant_user_roles');

        $stats = ['inserted' => 0, 'updated' => 0, 'skipped' => 0];

        foreach ($sourceUsers as $su) {
            $srcRole = strtolower(trim((string) ($su['role_name'] ?? '')));
            if ($srcRole === 'reseller' && !$includeResellers) {
                $stats['skipped']++;
                continue;
            }

            $parentId = isset($su['parent_id']) ? (int) $su['parent_id'] : 0;
            $mappedResellerId = ($parentId > 0 && array_key_exists($parentId, $sourceParentToResellerId))
                ? $sourceParentToResellerId[$parentId]
                : null;

            $targetRole = match ($srcRole) {
                'admin' => 'isp_admin',
                'manager' => $mappedResellerId ? 'reseller_manager' : 'isp_manager',
                'collector' => $mappedResellerId ? 'reseller_collector' : 'isp_collector',
                'technician' => $mappedResellerId ? 'reseller_technician' : 'isp_technician',
                'reseller' => 'reseller_owner',
                default => 'isp_collector',
            };

            $email = strtolower(trim((string) ($su['email'] ?? '')));
            $phone = trim((string) ($su['phone'] ?? ''));
            if ($email === '' && $phone === '') {
                $stats['skipped']++;
                continue;
            }
            if ($email === '') {
                $email = 'staff_' . (int) $su['id'] . '@system.local';
            }

            $existing = DB::table('users')
                ->where('tenant_id', $tenantId)
                ->where(function ($q) use ($email, $phone) {
                    $q->whereRaw('LOWER(email) = ?', [$email]);
                    if ($phone !== '') {
                        $q->orWhere('phone', $phone);
                    }
                })
                ->first(['id', 'staff_id']);

            $statusVal = ((int) ($su['status'] ?? 1)) === 1 ? 'active' : 'inactive';
            $isStaff = $targetRole !== 'reseller_owner';

            $payload = [
                'tenant_id' => $tenantId,
                'reseller_id' => $mappedResellerId,
                'name' => trim((string) ($su['name'] ?? 'Staff')),
                'email' => $email,
                'phone' => $phone !== '' ? $phone : null,
                'address' => $su['address'] ?? null,
                'role' => $targetRole,
                'is_staff' => $isStaff ? 1 : 0,
                'status' => $statusVal,
                'updated_at' => now(),
            ];

            if ($existing) {
                $stats['updated']++;
                $this->line("[UPDATE] {$payload['name']} ({$email}) -> {$targetRole}" . ($mappedResellerId ? " [Reseller #{$mappedResellerId}]" : ' [ISP]'));
                if (!$dryRun) {
                    DB::table('users')->where('id', $existing->id)->update($payload);
                    $this->syncUserRole($hasUserRolesTable, $roleBySlug, $tenantId, (int) $existing->id, $targetRole);
                }
            } else {
                $stats['inserted']++;
                $this->line("[INSERT] {$payload['name']} ({$email}) -> {$targetRole}" . ($mappedResellerId ? " [Reseller #{$mappedResellerId}]" : ' [ISP]'));
                if (!$dryRun) {
                    $payload['staff_id'] = 'STF-' . str_pad((string) $su['id'], 4, '0', STR_PAD_LEFT);
                    $payload['password'] = !empty($su['password']) ? $su['password'] : Hash::make(Str::random(16));
                    $payload['created_at'] = $su['created_at'] ?? now();
                    $newId = DB::table('users')->insertGetId($payload);
                    $this->syncUserRole($hasUserRolesTable, $roleBySlug, $tenantId, (int) $newId, $targetRole);
                }
            }
        }

        $this->newLine();
        $this->table(['Metric', 'Count'], [
            ['Inserted', $stats['inserted']],
            ['Updated', $stats['updated']],
            ['Skipped (Reseller Owners/Empty)', $stats['skipped']],
        ]);

        return self::SUCCESS;
    }

    private function syncUserRole(bool $hasTable, array $roleBySlug, int $tenantId, int $userId, string $roleSlug): void
    {
        if (!$hasTable || !isset($roleBySlug[$roleSlug])) {
            return;
        }
        $roleId = (int) $roleBySlug[$roleSlug];
        $exists = DB::table('tenant_user_roles')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('role_id', $roleId)
            ->exists();
        if (!$exists) {
            DB::table('tenant_user_roles')->insert([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'role_id' => $roleId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function resolveTenantId(): ?int
    {
        $opt = $this->option('tenant');
        if ($opt !== null && $opt !== '') {
            $id = (int) $opt;
            if (!DB::table('tenants')->where('id', $id)->exists()) {
                $this->error("Tenant ID {$id} not found.");
                return null;
            }
            return $id;
        }

        $tenants = DB::table('tenants')->pluck('id');
        if ($tenants->count() === 1) {
            return (int) $tenants->first();
        }

        $this->error('Multiple or zero tenants found. Pass --tenant=ID explicitly.');
        return null;
    }
}
