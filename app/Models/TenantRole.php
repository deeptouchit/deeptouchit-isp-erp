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

            static::$activePermissionCache[$cacheKey] = is_array($role?->permissions) ? $role->permissions : [];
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
     * Master ISP Granular Permission Definitions
     */
    public static function getPermissionCatalog(): array
    {
        return [
            'Subscriber Management (CRM)' => [
                'icon' => 'fa-users',
                'color' => 'blue',
                'permissions' => [
                    'customers.view' => 'View Subscribers & Detailed Profiles',
                    'customers.create' => 'Register & Onboard New Subscribers',
                    'customers.edit' => 'Modify Customer Info & Assigned Packages',
                    'customers.delete' => 'Delete & Archive Subscriber Accounts',
                    'customers.status_toggle' => 'Change Account Status (Active/Suspended/Due)',
                    'customers.export' => 'Export Customer Master Directory to CSV',
                ],
            ],
            'Network, MikroTik & FreeRADIUS' => [
                'icon' => 'fa-network-wired',
                'color' => 'indigo',
                'permissions' => [
                    'network.routers' => 'Manage MikroTik Routers & Sync Secrets',
                    'network.radius' => 'FreeRADIUS Authentication & NAS Config',
                    'network.radius_export' => 'Export RADIUS client secrets',
                    'network.radius_diagnose' => 'Run RADIUS client diagnostics',
                    'network.olts_onus' => 'OLT PON Ports & ONU Device Telemetry',
                    'network.packages' => 'Internet Bandwidth & Profile Speed Tiers',
                    'network.ip_pools' => 'IPv4 / IPv6 Subnet Pools & Static Routing',
                    'network.delete' => 'Delete Network Devices',
                    'network.reboot' => 'Restart Network Devices',
                    'network.configure' => 'Change Network Settings',
                    'network.disconnect_user' => 'Kill Active PPPoE Session / Kick Subscriber',
                ],
            ],
            'Billing, Invoices & Financials' => [
                'icon' => 'fa-file-invoice-dollar',
                'color' => 'emerald',
                'permissions' => [
                    'billing.invoices' => 'Generate & Manage Monthly Subscriber Bills',
                    'billing.collect' => 'Collect Payments & Issue POS/A4 Receipts',
                    'billing.cash_handover' => 'Daily Cash Closing & Collection Handover',
                    'billing.wholesale' => 'Reseller Wholesale Billing & CIR Bandwidth',
                    'billing.gateways' => 'Online Payment Gateways (bKash/Nagad/Cards)',
                    'billing.expenses' => 'Operating Expenses (OPEX) & Debit Vouchers',
                    'billing.ledger' => 'General Ledger & Real-Time Profit & Loss',
                ],
            ],
            'Upstream Carrier Accounting' => [
                'icon' => 'fa-tower-broadcast',
                'color' => 'cyan',
                'permissions' => [
                    'upstream.view' => 'View upstream providers, links and accounting dashboards',
                    'upstream.manage' => 'Manage upstream providers and network links',
                    'upstream.invoices' => 'Create and manage upstream carrier invoices',
                    'upstream.payments' => 'Record, reverse and audit upstream payments',
                ],
            ],
            'Sub-ISP & Reseller Network' => [
                'icon' => 'fa-building-shield',
                'color' => 'purple',
                'permissions' => [
                    'resellers.view' => 'View Sub-ISP Partner Directory & Portals',
                    'resellers.create' => 'Onboard New Sub-ISP Franchise Partner',
                    'resellers.edit' => 'Configure Bandwidth Quotas & Reseller Pricing',
                    'resellers.wallet' => 'Top-up / Adjust Reseller Prepaid Wallet Balance',
                    'resellers.portal' => 'Provision & Reset Reseller Portal Accounts',
                    'resellers.billing' => 'Manage Reseller Subscription & Wholesale Billing',
                    'resellers.bandwidth' => 'Manage Reseller Bandwidth Allocations & Plans',
                    'resellers.delete' => 'Archive or Delete Reseller Partner Records',
                ],
            ],
            'Staff & Operations' => [
                'icon' => 'fa-user-tie',
                'color' => 'blue',
                'permissions' => [
                    'staff.view' => 'View ISP staff, attendance, activity logs and commissions',
                    'staff.create' => 'Create and onboard new ISP or reseller staff accounts',
                    'staff.edit' => 'Edit staff profiles, designations, roles, status and passwords',
                    'staff.delete' => 'Delete ISP or reseller staff accounts',
                    'staff.attendance' => 'Mark daily attendance, punch shifts and export attendance logs',
                ],
            ],
            'Helpdesk & Field Operations' => [
                'icon' => 'fa-headset',
                'color' => 'cyan',
                'permissions' => [
                    'support.tickets' => 'Manage Customer Support Tickets & Live Replies',
                    'support.field_jobs' => 'Dispatch Field Technicians & Fiber Splicing',
                    'support.installations' => 'New Customer Provisioning & Wiring Pipeline',
                    'support.escalations' => 'Sub-ISP Wholesale Technical Escalations',
                    'support.sla' => 'NOC & Field SLA Performance Scorecards',
                ],
            ],
            'Reports & Regulatory Compliance' => [
                'icon' => 'fa-chart-pie',
                'color' => 'amber',
                'permissions' => [
                    'reports.revenue' => 'Revenue & Business Growth Analytics',
                    'reports.collection' => 'Collection Efficiency & Aging Dues Breakdown',
                    'reports.mrtg' => 'Bandwidth MRTG Utilization Real-Time Graphs',
                    'reports.btrc' => 'BTRC Statutory Regulatory Subscriber Registry',
                    'reports.inventory' => 'Hardware Inventory & Stock Valuation Ledger',
                ],
            ],
            'System Administration & Security' => [
                'icon' => 'fa-gears',
                'color' => 'rose',
                'permissions' => [
                    'settings.profile' => 'ISP Corporate Profile & Official Branding',
                    'settings.sms_gateway' => 'SMS / WhatsApp Gateway & Alert Templates',
                    'settings.automation' => 'Auto-Cut Rules, Auto-Billing & Cron Engine',
                    'settings.rbac' => 'Permissions, Roles, Role-Permission Assignments & User Accounts',
                    'settings.backup' => 'Automated Database Snapshot & Cloud Backup',
                    'settings.audit_logs' => 'Full Administrative Activity & Audit Trail',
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
     * Ensure standard ISP default roles exist for a given tenant.
     */
    public static function ensureDefaultRolesForTenant(int $tenantId): void
    {
        if (static::where('tenant_id', $tenantId)->count() > 0) {
            return;
        }

        $defaults = [
            [
                'tenant_id' => $tenantId,
                'name' => 'isp_admin',
                'display_name' => 'ISP Super Admin',
                'description' => 'Unrestricted full administrative access to all subscriber management, MikroTik/RADIUS network, billing, reports, and security settings.',
                'color' => 'purple',
                'icon' => 'fa-shield-halved',
                'is_system' => true,
                'status' => 'active',
                'permissions' => static::allPermissionKeys(),
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'isp_manager',
                'display_name' => 'ISP Operations Manager',
                'description' => 'Comprehensive operational management covering subscriber accounts, packages, customer billing, support tickets, and field technician dispatch.',
                'color' => 'blue',
                'icon' => 'fa-user-tie',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'customers.view', 'customers.create', 'customers.edit', 'customers.status_toggle', 'customers.export',
                    'staff.view', 'staff.attendance',
                    'billing.invoices', 'billing.collect', 'billing.cash_handover', 'billing.wholesale', 'billing.expenses', 'billing.ledger',
                    'resellers.view', 'resellers.create', 'resellers.edit', 'resellers.wallet', 'resellers.billing', 'resellers.bandwidth',
                    'support.tickets', 'support.field_jobs', 'support.installations', 'support.escalations', 'support.sla',
                    'reports.revenue', 'reports.collection', 'reports.inventory',
                ],
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'isp_noc',
                'display_name' => 'NOC & Network Engineer',
                'description' => 'Dedicated network engineering role for MikroTik routers, FreeRADIUS auth, OLT/ONU provisioning, IP pool routing, and MRTG telemetry.',
                'color' => 'indigo',
                'icon' => 'fa-network-wired',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'customers.view', 'customers.status_toggle',
                    'network.routers', 'network.radius', 'network.olts_onus', 'network.packages', 'network.ip_pools', 'network.disconnect_user',
                    'support.tickets', 'support.field_jobs', 'support.installations', 'support.escalations', 'support.sla',
                    'reports.mrtg', 'reports.inventory', 'reports.btrc',
                ],
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'isp_technician',
                'display_name' => 'NOC & Field Technician',
                'description' => 'Field and NOC technician role for OLT/ONU diagnostics, fiber installations, IP pools, and support tickets.',
                'color' => 'indigo',
                'icon' => 'fa-screwdriver-wrench',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'customers.view', 'customers.status_toggle',
                    'network.routers', 'network.radius', 'network.olts_onus', 'network.packages', 'network.ip_pools', 'network.disconnect_user',
                    'support.tickets', 'support.field_jobs', 'support.installations', 'support.escalations', 'support.sla',
                    'reports.mrtg', 'reports.inventory',
                ],
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'isp_collector',
                'display_name' => 'Billing & Cash Collector',
                'description' => 'Field and counter billing collector role for searching subscribers, collecting bill payments, issuing POS/A4 money receipts, and daily cash closing.',
                'color' => 'amber',
                'icon' => 'fa-money-bill-wave',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'customers.view', 'billing.invoices', 'billing.collect', 'billing.cash_handover', 'reports.collection',
                ],
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'isp_support',
                'display_name' => 'Customer Support & Helpdesk',
                'description' => 'Front-desk customer service role for handling customer support inquiries, opening tickets, checking optical signal, and technician booking.',
                'color' => 'cyan',
                'icon' => 'fa-headset',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'customers.view', 'network.olts_onus', 'support.tickets', 'support.field_jobs', 'support.installations', 'reports.inventory',
                ],
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'isp_lineman',
                'display_name' => 'Field Lineman & Fiber Splicer',
                'description' => 'Field technician role for fiber drop cable pulling, core splicing, ONU optical power check, and executing assigned field work orders.',
                'color' => 'emerald',
                'icon' => 'fa-wrench',
                'is_system' => false,
                'status' => 'active',
                'permissions' => [
                    'customers.view', 'network.olts_onus', 'support.field_jobs', 'support.installations',
                ],
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'reseller_admin',
                'display_name' => 'Sub-ISP Reseller Admin',
                'description' => 'Partner sub-ISP role with dedicated wholesale account portal, sub-customer management, and bandwidth recharge controls.',
                'color' => 'rose',
                'icon' => 'fa-building-shield',
                'is_system' => true,
                'status' => 'active',
                'permissions' => [
                    'customers.view', 'customers.create', 'customers.edit', 'customers.status_toggle',
                    'billing.invoices', 'billing.collect', 'billing.wholesale',
                    'support.tickets', 'support.escalations',
                ],
            ],
        ];

        foreach ($defaults as $roleData) {
            static::create($roleData);
        }
    }
}
