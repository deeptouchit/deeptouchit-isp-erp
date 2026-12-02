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
            'customers' => 'Subscribers & CRM',
            'network' => 'Network, MikroTik & RADIUS',
            'billing' => 'Billing & Financials',
            'upstream' => 'Upstream Carrier Accounting',
            'resellers' => 'Sub-ISP & Resellers',
            'staff' => 'Staff & Operations',
            'support' => 'Helpdesk & Field Support',
            'reports' => 'Reports & Compliance',
            'settings' => 'Settings & Access Control',
        ];
    }

    /**
     * Module prefix -> default Permission Group mapping.
     */
    public static function moduleGroupMap(): array
    {
        return [
            'customers' => 'Subscriber Management (CRM)',
            'network' => 'Network, MikroTik & FreeRADIUS',
            'billing' => 'Billing, Invoices & Financials',
            'upstream' => 'Upstream Carrier Accounting',
            'resellers' => 'Sub-ISP & Reseller Network',
            'staff' => 'Staff & Operations',
            'support' => 'Helpdesk & Field Operations',
            'reports' => 'Reports & Regulatory Compliance',
            'settings' => 'System Administration & Security',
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
}
