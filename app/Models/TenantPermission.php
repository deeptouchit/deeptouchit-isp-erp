<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class TenantPermission extends Model
{
    protected $fillable = [
        'tenant_id',
        'name',
        'module',
        'group_name',
        'description',
        'guard_name',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Authoritative module prefix -> display label mapping.
     */
    public static function moduleOptions(): array
    {
        return [
            'dashboard' => 'Dashboard & Overview',
            'subscription' => 'My Subscription (SaaS)',
            'upstream' => 'Upstream Carrier Accounting',
            'network' => 'Network, MikroTik & RADIUS',
            'resellers' => 'Sub-ISP & Resellers',
            'staff' => 'Staff & HRM',
            'customers' => 'Subscribers & CRM',
            'billing' => 'Billing, Invoices & Financials',
            'reports' => 'Reports & Compliance',
            'support' => 'Helpdesk & Field Support',
            'settings' => 'Settings & Administration',
            'users' => 'Users & Access Control',
        ];
    }

    /**
     * Module prefix -> default Permission Group mapping.
     */
    public static function moduleGroupMap(): array
    {
        return [
            'dashboard' => 'Dashboard & Overview',
            'subscription' => 'My Subscription (SaaS)',
            'upstream' => 'Upstream Carrier Accounting',
            'network' => 'Network, MikroTik & FreeRADIUS',
            'resellers' => 'Sub-ISP & Reseller Network',
            'staff' => 'Staff & HRM',
            'customers' => 'Subscriber Management (CRM)',
            'billing' => 'Billing, Invoices & Financials',
            'reports' => 'Reports & Regulatory Compliance',
            'support' => 'Helpdesk & Field Operations',
            'settings' => 'Settings & Administration',
            'users' => 'Users & Access Control',
        ];
    }

    /**
     * Resolve default group label from a dot-separated permission key.
     */
    public static function defaultGroupForPermission(string $permissionName): string
    {
        $prefix = strtolower(trim(strstr($permissionName, '.', true) ?: $permissionName));
        $map = static::moduleGroupMap();

        if (isset($map[$prefix])) {
            return $map[$prefix];
        }

        return $prefix !== '' ? ucwords(str_replace(['_', '-'], ' ', $prefix)) : 'Custom Permissions';
    }

    /**
     * Sync built-in catalog permissions into tenant_permissions for a tenant.
     */
    public static function ensureDefaultPermissionsForTenant(int $tenantId): void
    {
        if (!Schema::hasTable('tenant_permissions')) {
            return;
        }

        $existing = static::where('tenant_id', $tenantId)
            ->pluck('name')
            ->flip()
            ->all();

        $now = now();
        $rows = [];

        foreach (TenantRole::getPermissionCatalog() as $groupName => $group) {
            foreach ($group['permissions'] as $key => $description) {
                if (isset($existing[$key])) {
                    continue;
                }

                $module = strtolower(strstr($key, '.', true) ?: $key);
                $rows[] = [
                    'tenant_id' => $tenantId,
                    'name' => $key,
                    'module' => $module,
                    'group_name' => $groupName,
                    'description' => $description,
                    'guard_name' => 'web',
                    'is_system' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (!empty($rows)) {
            static::insert($rows);
        }
    }

    /**
     * Synchronize built-in system permissions (inserts missing keys and updates built-in catalog metadata).
     */
    public static function syncCatalogForTenant(int $tenantId): void
    {
        if (!Schema::hasTable('tenant_permissions')) {
            return;
        }

        static::ensureDefaultPermissionsForTenant($tenantId);

        $now = now();
        foreach (TenantRole::getPermissionCatalog() as $groupName => $group) {
            foreach ($group['permissions'] as $key => $description) {
                $module = strtolower(strstr($key, '.', true) ?: $key);
                static::where('tenant_id', $tenantId)
                    ->where('name', $key)
                    ->where('is_system', true)
                    ->update([
                        'module' => $module,
                        'group_name' => $groupName,
                        'description' => $description,
                        'updated_at' => $now,
                    ]);
            }
        }
    }
}
