<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantRole extends Model
{
    use HasFactory;

    protected $table = 'tenant_roles';

    protected $guarded = ['id'];

    protected $casts = [
        'is_system' => 'boolean',
        'permissions' => 'array',
    ];

    /**
     * Request-scoped cache for active tenant role permissions.
     * Cleared automatically whenever any TenantRole record is saved or deleted.
     */
    protected static array $activePermissionCache = [];

    protected static function booted(): void
    {
        static::saved(function (TenantRole $role): void {
            unset(static::$activePermissionCache["{$role->tenant_id}:{$role->name}"]);
        });

        static::deleted(function (TenantRole $role): void {
            unset(static::$activePermissionCache["{$role->tenant_id}:{$role->name}"]);
        });
    }

    public static function clearPermissionCache(): void
    {
        static::$activePermissionCache = [];
    }

    /**
     * Resolve active permission keys strictly from the tenant_roles table.
     */
    public static function getActivePermissionsFor(int $tenantId, string $roleName): array
    {
        $cacheKey = "{$tenantId}:{$roleName}";
        if (!array_key_exists($cacheKey, static::$activePermissionCache)) {
            $role = static::where('tenant_id', $tenantId)
                ->where('name', $roleName)
                ->where('status', 'active')
                ->first();

            if ($role && is_array($role->permissions)) {
                static::$activePermissionCache[$cacheKey] = $role->permissions;
            } else {
                $defaultRole = collect(static::defaultRoleDefinitions($tenantId))
                    ->firstWhere('name', $roleName === 'reseller_owner' ? 'reseller_admin' : $roleName);
                static::$activePermissionCache[$cacheKey] = is_array($defaultRole['permissions'] ?? null)
                    ? $defaultRole['permissions']
                    : [];
            }
        }

        return static::$activePermissionCache[$cacheKey];
    }

    /**
     * Tenant Relationship
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Count staff assigned to this role
     */
    public function getStaffCountAttribute(): int
    {
        return User::where('tenant_id', $this->tenant_id)
            ->where('role', $this->name)
            ->count();
    }

    /**
     * Check if role has a given permission
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->name === 'isp_admin' || $this->name === 'owner') {
            return true;
        }

        $permissions = $this->permissions ?? [];
        return in_array($permission, $permissions, true);
    }

    /**
     * Visual Role Badge Configuration
     */
    public function getBadgeAttribute(): array
    {
        $color = $this->color ?: 'purple';

        $colorMap = [
            'purple' => ['bg' => 'bg-purple-50', 'text' => 'text-purple-700', 'border' => 'border-purple-200'],
            'blue' => ['bg' => 'bg-blue-50', 'text' => 'text-blue-700', 'border' => 'border-blue-200'],
            'indigo' => ['bg' => 'bg-indigo-50', 'text' => 'text-indigo-700', 'border' => 'border-indigo-200'],
            'emerald' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'border' => 'border-emerald-200'],
            'amber' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'border' => 'border-amber-200'],
            'cyan' => ['bg' => 'bg-cyan-50', 'text' => 'text-cyan-700', 'border' => 'border-cyan-200'],
            'rose' => ['bg' => 'bg-rose-50', 'text' => 'text-rose-700', 'border' => 'border-rose-200'],
            'sky' => ['bg' => 'bg-sky-50', 'text' => 'text-sky-700', 'border' => 'border-sky-200'],
            'slate' => ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'border' => 'border-slate-200'],
        ];

        $classes = $colorMap[$color] ?? $colorMap['purple'];

        return [
            'label' => $this->display_name ?: ucfirst(str_replace('_', ' ', $this->name)),
            'class' => "{$classes['bg']} {$classes['text']} {$classes['border']}",
            'icon' => $this->icon ?: 'fa-shield-halved',
            'color' => $color,
        ];
    }

    /**
     * Master ISP Granular Permission Definitions (Aligned with Sidebar Modules, Sub-Menus & CRUD)
     */
    public static function getPermissionCatalog(): array
    {
        return [
            'Dashboard' => [
                'icon' => 'fa-house-chimney',
                'color' => 'blue',
                'permissions' => [
                    'dashboard.view' => 'View dashboard',
                    'dashboard.analytics' => 'View analytics charts',
                ],
            ],
            'My Subscription' => [
                'icon' => 'fa-file-invoice-dollar',
                'color' => 'blue',
                'permissions' => [
                    'subscription.view' => 'View plan',
                    'subscription.invoices' => 'View invoices',
                    'subscription.payments' => 'View payments',
                    'subscription.pay' => 'Pay & renew plan',
                ],
            ],
            'Upstream Bandwidth' => [
                'icon' => 'fa-tower-broadcast',
                'color' => 'cyan',
                'permissions' => [
                    'upstream.view' => 'View carriers',
                    'upstream.create' => 'Create carrier',
                    'upstream.edit' => 'Edit carrier',
                    'upstream.delete' => 'Delete carrier/bill',
                    'upstream.manage' => 'Manage links',
                    'upstream.invoices' => 'Manage bills',
                    'upstream.payments' => 'Manage payments',
                ],
            ],
            'Network & Infra' => [
                'icon' => 'fa-network-wired',
                'color' => 'indigo',
                'permissions' => [
                    'network.routers' => 'View routers',
                    'network.radius' => 'View NAS & RADIUS',
                    'network.radius_export' => 'Export RADIUS config',
                    'network.radius_diagnose' => 'Diagnose RADIUS',
                    'network.packages' => 'View packages',
                    'network.olts_onus' => 'View OLT & ONU',
                    'network.ip_pools' => 'View IP pools',
                    'network.queues' => 'View queues',
                    'network.vlans' => 'View VLANs',
                    'network.map' => 'View network map',
                    'network.create' => 'Create network item',
                    'network.edit' => 'Edit network item',
                    'network.configure' => 'Configure & sync',
                    'network.delete' => 'Delete network item',
                    'network.reboot' => 'Reboot router/ONU',
                    'network.disconnect_user' => 'Kick PPPoE session',
                ],
            ],
            'Resellers & Wholesale' => [
                'icon' => 'fa-building-shield',
                'color' => 'purple',
                'permissions' => [
                    'resellers.view' => 'View resellers',
                    'resellers.create' => 'Create reseller',
                    'resellers.edit' => 'Edit reseller',
                    'resellers.delete' => 'Delete reseller',
                    'resellers.import' => 'Import resellers',
                    'resellers.subscriptions' => 'Manage licenses',
                    'resellers.bandwidth' => 'Manage bandwidth',
                    'resellers.capacity' => 'View capacity',
                    'resellers.billing' => 'Manage billing',
                    'resellers.wallet' => 'Manage wallets',
                    'resellers.recharge' => 'Manage recharges',
                    'resellers.ledger' => 'View ledger',
                    'resellers.portal' => 'Reseller portal',
                ],
            ],
            'Staff & HRM' => [
                'icon' => 'fa-user-tie',
                'color' => 'blue',
                'permissions' => [
                    'staff.view' => 'View staff',
                    'staff.create' => 'Create staff',
                    'staff.edit' => 'Edit staff',
                    'staff.delete' => 'Delete staff',
                    'staff.attendance' => 'Manage attendance',
                    'staff.logs' => 'View activity logs',
                    'staff.commissions' => 'Manage commissions',
                ],
            ],
            'Customers & CRM' => [
                'icon' => 'fa-users-line',
                'color' => 'blue',
                'permissions' => [
                    'customers.view' => 'View customers',
                    'customers.create' => 'Create customer',
                    'customers.edit' => 'Edit customer',
                    'customers.delete' => 'Delete customer',
                    'customers.status_toggle' => 'Toggle status',
                    'customers.online' => 'View online sessions',
                    'customers.zones' => 'Manage zones',
                    'customers.import' => 'Import customers',
                    'customers.export' => 'Export customers',
                    'customers.analytics' => 'View analytics',
                    'customers.portal' => 'Customer portal',
                ],
            ],
            'Billing & Payment' => [
                'icon' => 'fa-coins',
                'color' => 'emerald',
                'permissions' => [
                    'billing.catchup' => 'Run billing catch-up',
                    'billing.invoices' => 'View invoices',
                    'billing.invoices_create' => 'Create invoices',
                    'billing.invoices_delete' => 'Delete invoices',
                    'billing.collect' => 'Collect bills',
                    'billing.payments_approve' => 'Approve payments',
                    'billing.collector_reports' => 'Collector reports',
                    'billing.cash_handover' => 'Submit handover',
                    'billing.handover_approve' => 'Approve handover',
                    'billing.wholesale' => 'Reseller billing',
                    'billing.gateways' => 'View gateways',
                    'billing.gateways_manage' => 'Manage gateways',
                    'billing.expenses' => 'View expenses',
                    'billing.expenses_manage' => 'Manage expenses',
                    'billing.ledger' => 'View ledger',
                    'billing.export' => 'Export & print',
                ],
            ],
            'Reports & Analytics' => [
                'icon' => 'fa-chart-line',
                'color' => 'amber',
                'permissions' => [
                    'reports.revenue' => 'Revenue report',
                    'reports.collection' => 'Collection report',
                    'reports.mrtg' => 'MRTG graphs',
                    'reports.btrc' => 'BTRC report',
                    'reports.inventory' => 'Inventory report',
                    'reports.export' => 'Export reports',
                ],
            ],
            'Helpdesk & Support' => [
                'icon' => 'fa-headset',
                'color' => 'cyan',
                'permissions' => [
                    'support.tickets' => 'View & reply tickets',
                    'support.tickets_create' => 'Create tickets',
                    'support.tickets_manage' => 'Manage tickets',
                    'support.field_jobs' => 'Manage field jobs',
                    'support.installations' => 'Manage installations',
                    'support.escalations' => 'Manage escalations',
                    'support.sla' => 'View SLA analytics',
                    'support.delete' => 'Delete support items',
                ],
            ],
            'Settings & Admin' => [
                'icon' => 'fa-gears',
                'color' => 'slate',
                'permissions' => [
                    'settings.profile' => 'View company profile',
                    'settings.profile_edit' => 'Edit company profile',
                    'settings.sms_gateway' => 'View SMS gateway',
                    'settings.sms_manage' => 'Manage SMS gateway',
                    'settings.automation' => 'View automation',
                    'settings.automation_manage' => 'Manage automation',
                    'settings.backup' => 'View backups',
                    'settings.backup_manage' => 'Manage backups',
                ],
            ],
            'User & Access Control' => [
                'icon' => 'fa-user-shield',
                'color' => 'rose',
                'permissions' => [
                    'users.view' => 'View users',
                    'users.create' => 'Create user',
                    'users.edit' => 'Edit user',
                    'users.delete' => 'Delete user',
                    'settings.rbac' => 'Full RBAC access',
                    'settings.permissions_view' => 'View permissions',
                    'settings.permissions_manage' => 'Manage permissions',
                    'settings.roles_view' => 'View roles',
                    'settings.roles_manage' => 'Manage roles',
                    'settings.assignments_manage' => 'Assign permissions',
                    'settings.audit_logs' => 'View audit logs',
                    'settings.audit_manage' => 'Purge audit logs',
                ],
            ],
        ];
    }

    /**
     * Return all valid permission keys defined in the catalog (plus custom DB keys for tenant).
     */
    public static function allPermissionKeys(?int $tenantId = null): array
    {
        $keys = [];
        foreach (static::getPermissionCatalog() as $group) {
            foreach (array_keys($group['permissions']) as $key) {
                $keys[] = $key;
            }
        }

        if ($tenantId !== null && \Illuminate\Support\Facades\Schema::hasTable('tenant_permissions')) {
            $dbKeys = TenantPermission::where('tenant_id', $tenantId)->pluck('name')->all();
            $keys = array_values(array_unique(array_merge($keys, $dbKeys)));
        }

        return $keys;
    }

    /**
     * Return flattened permission catalog entries for the Permissions Directory page.
     */
    public static function permissionMetadata(): array
    {
        $items = [];
        foreach (static::getPermissionCatalog() as $module => $group) {
            foreach ($group['permissions'] as $key => $description) {
                $items[] = [
                    'key' => $key,
                    'module' => $module,
                    'scope' => strstr($key, '.', true) ?: $key,
                    'description' => $description,
                    'icon' => $group['icon'] ?? 'fa-key',
                    'color' => $group['color'] ?? 'slate',
                ];
            }
        }
        return $items;
    }

    /**
     * Authoritative standard ISP role definitions for a tenant.
     */
    public static function defaultRoleDefinitions(int $tenantId): array
    {
        return [
            [
                'tenant_id' => $tenantId,
                'name' => 'isp_admin',
                'display_name' => 'Super Admin',
                'description' => 'Full administrative control over subscribers, MikroTik/RADIUS network, billing, reports, and security.',
                'color' => 'purple',
                'icon' => 'fa-shield-halved',
                'is_system' => true,
                'status' => 'active',
                'permissions' => static::allPermissionKeys($tenantId),
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'isp_manager',
                'display_name' => 'Operations Manager',
                'description' => 'Manages subscriber accounts, staff operations, billing collections, resellers, and field tickets.',
                'color' => 'blue',
                'icon' => 'fa-user-tie',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'dashboard.view', 'dashboard.analytics',
                    'customers.view', 'customers.create', 'customers.edit', 'customers.status_toggle', 'customers.online', 'customers.zones', 'customers.import', 'customers.export', 'customers.analytics',
                    'staff.view', 'staff.attendance', 'staff.logs', 'staff.commissions',
                    'billing.catchup', 'billing.invoices', 'billing.invoices_create', 'billing.collect', 'billing.payments_approve', 'billing.collector_reports', 'billing.cash_handover', 'billing.handover_approve', 'billing.wholesale', 'billing.expenses', 'billing.expenses_manage', 'billing.ledger', 'billing.export',
                    'resellers.view', 'resellers.create', 'resellers.edit', 'resellers.import', 'resellers.subscriptions', 'resellers.wallet', 'resellers.recharge', 'resellers.ledger', 'resellers.billing', 'resellers.bandwidth', 'resellers.capacity',
                    'support.tickets', 'support.tickets_create', 'support.tickets_manage', 'support.field_jobs', 'support.installations', 'support.escalations', 'support.sla',
                    'reports.revenue', 'reports.collection', 'reports.inventory', 'reports.export',
                ],
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'isp_noc',
                'display_name' => 'NOC Engineer',
                'description' => 'Handles MikroTik routers, FreeRADIUS, OLT/ONU provisioning, IP pools, and MRTG monitoring.',
                'color' => 'indigo',
                'icon' => 'fa-network-wired',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'dashboard.view',
                    'customers.view', 'customers.status_toggle', 'customers.online',
                    'network.routers', 'network.radius', 'network.radius_export', 'network.radius_diagnose', 'network.olts_onus', 'network.packages', 'network.ip_pools', 'network.queues', 'network.vlans', 'network.map', 'network.create', 'network.edit', 'network.configure', 'network.reboot', 'network.disconnect_user',
                    'support.tickets', 'support.field_jobs', 'support.installations', 'support.escalations', 'support.sla',
                    'reports.mrtg', 'reports.inventory', 'reports.btrc',
                ],
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'isp_technician',
                'display_name' => 'Field Technician',
                'description' => 'Handles field installations, ONU optical diagnostics, IP pools, and assigned support tickets.',
                'color' => 'teal',
                'icon' => 'fa-screwdriver-wrench',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'dashboard.view',
                    'customers.view', 'customers.status_toggle', 'customers.online', 'customers.zones',
                    'network.routers', 'network.radius', 'network.olts_onus', 'network.packages', 'network.ip_pools', 'network.queues', 'network.vlans', 'network.map', 'network.configure', 'network.disconnect_user',
                    'support.tickets', 'support.field_jobs', 'support.installations', 'support.escalations', 'support.sla',
                    'reports.mrtg', 'reports.inventory',
                ],
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'isp_collector',
                'display_name' => 'Bill Collector',
                'description' => 'Collects subscriber payments, issues receipts, and submits daily cash handover.',
                'color' => 'amber',
                'icon' => 'fa-money-bill-wave',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'dashboard.view',
                    'customers.view', 'billing.invoices', 'billing.collect', 'billing.collector_reports', 'billing.cash_handover', 'billing.export', 'reports.collection',
                ],
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'isp_support',
                'display_name' => 'Customer Support',
                'description' => 'Handles customer inquiries, support tickets, optical signal checks, and technician scheduling.',
                'color' => 'cyan',
                'icon' => 'fa-headset',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'dashboard.view',
                    'customers.view', 'customers.online', 'network.olts_onus', 'support.tickets', 'support.tickets_create', 'support.field_jobs', 'support.installations', 'reports.inventory',
                ],
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'isp_lineman',
                'display_name' => 'Fiber Technician',
                'description' => 'Handles fiber cable pulling, splicing, ONU power checks, and field work orders.',
                'color' => 'emerald',
                'icon' => 'fa-wrench',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'dashboard.view',
                    'customers.view', 'network.olts_onus', 'network.map', 'support.field_jobs', 'support.installations',
                ],
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'reseller_admin',
                'display_name' => 'Reseller Admin',
                'description' => 'Sub-ISP partner administrator managing retail subscribers, billing, and wallet recharges.',
                'color' => 'rose',
                'icon' => 'fa-building-shield',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'dashboard.view',
                    'customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'customers.status_toggle', 'customers.online', 'customers.zones', 'customers.export', 'customers.analytics', 'customers.portal',
                    'network.disconnect_user', 'network.packages',
                    'billing.invoices', 'billing.invoices_create', 'billing.collect', 'billing.wholesale', 'billing.cash_handover', 'billing.handover_approve', 'billing.collector_reports', 'billing.export', 'billing.expenses', 'billing.expenses_manage', 'billing.ledger', 'billing.gateways', 'billing.payments_approve',
                    'resellers.bandwidth', 'resellers.billing', 'resellers.ledger', 'resellers.recharge',
                    'staff.view', 'staff.create', 'staff.edit', 'staff.delete',
                    'support.tickets', 'support.tickets_create', 'support.tickets_manage', 'support.escalations',
                ],
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'reseller_manager',
                'display_name' => 'Reseller Manager',
                'description' => 'Sub-ISP branch manager handling subscriber operations, collections, and tickets.',
                'color' => 'sky',
                'icon' => 'fa-user-gear',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'dashboard.view',
                    'customers.view', 'customers.create', 'customers.edit', 'customers.status_toggle', 'customers.online', 'customers.zones', 'customers.export',
                    'network.disconnect_user',
                    'billing.invoices', 'billing.collect', 'billing.cash_handover', 'billing.export',
                    'staff.view', 'staff.edit',
                    'support.tickets', 'support.tickets_create', 'support.tickets_manage',
                ],
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'reseller_collector',
                'display_name' => 'Reseller Collector',
                'description' => 'Sub-ISP field collector handling due collections and daily cash handover.',
                'color' => 'slate',
                'icon' => 'fa-hand-holding-dollar',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'dashboard.view',
                    'customers.view', 'customers.online', 'customers.zones', 'customers.export',
                    'billing.invoices', 'billing.collect', 'billing.cash_handover', 'billing.export',
                    'support.tickets', 'support.tickets_create',
                ],
            ],
        ];
    }

    /**
     * Ensure standard ISP default roles exist for a given tenant (initial seed only).
     */
    public static function ensureDefaultRolesForTenant(int $tenantId): void
    {
        if (static::where('tenant_id', $tenantId)->count() > 0) {
            return;
        }

        foreach (static::defaultRoleDefinitions($tenantId) as $roleData) {
            static::create($roleData);
        }
    }

    /**
     * Standardize legacy system role names and backfill missing default roles for an existing tenant.
     */
    public static function syncStandardRolesForTenant(int $tenantId): void
    {
        $legacyDisplayNames = [
            'ISP Super Admin',
            'ISP Operations Manager',
            'NOC & Network Engineer',
            'NOC & Field Technician',
            'Billing & Cash Collector',
            'Customer Support & Helpdesk',
            'Field Lineman & Fiber Splicer',
            'Sub-ISP Reseller Admin',
        ];

        foreach (static::defaultRoleDefinitions($tenantId) as $def) {
            $existing = static::where('tenant_id', $tenantId)->where('name', $def['name'])->first();
            if (!$existing) {
                static::create($def);
                continue;
            }

            if ($existing->name === 'isp_admin') {
                $existing->permissions = static::allPermissionKeys($tenantId);
            }

            if (in_array($existing->display_name, $legacyDisplayNames, true) || empty($existing->display_name)) {
                $existing->display_name = $def['display_name'];
                $existing->description = $def['description'];
            }
            if ($def['is_system'] && !$existing->is_system) {
                $existing->is_system = true;
            }
            $existing->save();
        }
    }
}
