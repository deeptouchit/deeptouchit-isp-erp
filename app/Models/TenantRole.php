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
            'Dashboard & Overview' => [
                'icon' => 'fa-house-chimney',
                'color' => 'blue',
                'permissions' => [
                    'dashboard.view' => 'View workspace overview dashboard & summary widgets',
                    'dashboard.analytics' => 'View live revenue, collection & network telemetry charts',
                ],
            ],
            'My Subscription (SaaS)' => [
                'icon' => 'fa-file-invoice-dollar',
                'color' => 'blue',
                'permissions' => [
                    'subscription.view' => 'View SaaS subscription plan overview & quota status',
                    'subscription.invoices' => 'View & download SaaS subscription invoices',
                    'subscription.payments' => 'View SaaS subscription payment history & receipts',
                    'subscription.pay' => 'Renew plan & pay SaaS subscription invoices online',
                ],
            ],
            'Upstream Carrier Accounting' => [
                'icon' => 'fa-tower-broadcast',
                'color' => 'cyan',
                'permissions' => [
                    'upstream.view' => 'View upstream providers, links & capacity summary',
                    'upstream.create' => 'Add new upstream bandwidth carriers & links',
                    'upstream.edit' => 'Edit upstream carriers, links & active status',
                    'upstream.delete' => 'Delete upstream carriers, bills & payment vouchers',
                    'upstream.manage' => 'Manage upstream providers & network links',
                    'upstream.invoices' => 'View & create upstream carrier bills & invoices',
                    'upstream.payments' => 'Record, print vouchers & reverse upstream payments',
                ],
            ],
            'Network, MikroTik & FreeRADIUS' => [
                'icon' => 'fa-network-wired',
                'color' => 'indigo',
                'permissions' => [
                    'network.routers' => 'View MikroTik routers fleet, interfaces & telemetry',
                    'network.radius' => 'View & monitor NAS clients & FreeRADIUS status',
                    'network.radius_export' => 'Export FreeRADIUS clients.conf & secrets',
                    'network.radius_diagnose' => 'Run CoA & RADIUS client diagnostics',
                    'network.packages' => 'View internet bandwidth packages & profile speed tiers',
                    'network.olts_onus' => 'View OLT PON ports, optical telemetry & ONU terminals',
                    'network.ip_pools' => 'View IPv4 / IPv6 IP pools & static subnets',
                    'network.queues' => 'View & monitor MikroTik Simple Queues',
                    'network.vlans' => 'View & monitor 802.1Q VLAN interfaces',
                    'network.map' => 'View GIS network topology & optical fiber map',
                    'network.create' => 'Add new routers, NAS, packages, OLTs, pools, queues & VLANs',
                    'network.edit' => 'Edit network devices, packages, pools, queues & VLANs',
                    'network.configure' => 'Sync MikroTik/OLT/queues, backup configs & update network settings',
                    'network.delete' => 'Delete network devices, packages, pools, queues, VLANs & offline ONUs',
                    'network.reboot' => 'Restart or shutdown MikroTik routers & ONU devices',
                    'network.disconnect_user' => 'Kill active PPPoE session / kick subscriber',
                ],
            ],
            'Sub-ISP & Reseller Network' => [
                'icon' => 'fa-building-shield',
                'color' => 'purple',
                'permissions' => [
                    'resellers.view' => 'View Sub-ISP partner directory & reseller profiles',
                    'resellers.create' => 'Create & onboard new Sub-ISP franchise partners',
                    'resellers.edit' => 'Edit reseller profiles, margins & active status',
                    'resellers.delete' => 'Archive or delete reseller partner records',
                    'resellers.import' => 'Import resellers via Excel/CSV & download template',
                    'resellers.subscriptions' => 'View & manage reseller panel licenses & renewals',
                    'resellers.bandwidth' => 'Manage bandwidth rate plans & reseller bandwidth allocations',
                    'resellers.capacity' => 'View wholesale router & gateway bandwidth capacity',
                    'resellers.billing' => 'Generate & collect reseller wholesale invoices & payments',
                    'resellers.wallet' => 'Top-up / adjust prepaid wallet balances & credit limits',
                    'resellers.recharge' => 'View, record & approve/reject reseller wallet recharges',
                    'resellers.ledger' => 'View reseller adjustment ledger & transaction vouchers',
                    'resellers.portal' => 'Provision portal credentials & impersonate reseller portal',
                ],
            ],
            'Staff & HRM' => [
                'icon' => 'fa-user-tie',
                'color' => 'blue',
                'permissions' => [
                    'staff.view' => 'View ISP/reseller staff directory, roster & profiles',
                    'staff.create' => 'Create and onboard new ISP or reseller staff accounts',
                    'staff.edit' => 'Edit staff profiles, designations, roles, status & passwords',
                    'staff.delete' => 'Delete ISP or reseller staff accounts',
                    'staff.attendance' => 'Mark daily attendance, punch shifts & export attendance logs',
                    'staff.logs' => 'View staff operational activity & event logs',
                    'staff.commissions' => 'View & manage staff targets & commission statements',
                ],
            ],
            'Subscriber Management (CRM)' => [
                'icon' => 'fa-users-line',
                'color' => 'blue',
                'permissions' => [
                    'customers.view' => 'View subscribers, profiles & status lists (All/Due/Expired/Disconnected)',
                    'customers.create' => 'Register & onboard new PPPoE/Static subscribers',
                    'customers.edit' => 'Modify subscriber profiles, packages, PPPoE & billing notes',
                    'customers.delete' => 'Delete & archive subscriber accounts',
                    'customers.status_toggle' => 'Change subscriber status & toggle MikroTik secret',
                    'customers.online' => 'View live PPPoE online sessions, traffic & ping diagnostics',
                    'customers.zones' => 'View, create, edit, delete & import coverage zones & sub-areas',
                    'customers.import' => 'Bulk import subscribers from CSV/Excel or MikroTik routers',
                    'customers.export' => 'Export subscriber master directory & bulk payment sheets',
                    'customers.analytics' => 'View monthly subscriber growth & cohort analytics',
                    'customers.portal' => 'Reset subscriber portal password & impersonate portal',
                ],
            ],
            'Billing, Invoices & Financials' => [
                'icon' => 'fa-coins',
                'color' => 'emerald',
                'permissions' => [
                    'billing.catchup' => 'View & execute billing catch-up for uninvoiced cycles',
                    'billing.invoices' => 'View due & paid subscriber invoices and billing ledger',
                    'billing.invoices_create' => 'Create manual & generate monthly subscriber invoices',
                    'billing.invoices_delete' => 'Cancel & delete subscriber invoices',
                    'billing.collect' => 'Collect subscriber bills, bulk payments & issue POS/A4 receipts',
                    'billing.payments_approve' => 'Approve, reject, void & send SMS for payment receipts',
                    'billing.collector_reports' => 'View collector collection summary & receipt audits',
                    'billing.cash_handover' => 'Submit & view daily cash closing & collection handover',
                    'billing.handover_approve' => 'Approve, edit, reject or delete collector cash handovers',
                    'billing.wholesale' => 'View & manage reseller wholesale billing & CIR invoices',
                    'billing.gateways' => 'View online gateway transactions & payment gateway status',
                    'billing.gateways_manage' => 'Configure bKash/Nagad/QR gateways, verify & refund transactions',
                    'billing.expenses' => 'View income, operating expenses (OPEX) & debit vouchers',
                    'billing.expenses_manage' => 'Create, approve, reject & delete expenses & categories',
                    'billing.ledger' => 'General Ledger, trial balance & real-time profit & loss',
                    'billing.export' => 'Export & print invoices, payments, handovers & ledger statements',
                ],
            ],
            'Reports & Regulatory Compliance' => [
                'icon' => 'fa-chart-line',
                'color' => 'amber',
                'permissions' => [
                    'reports.revenue' => 'Revenue & Business Growth Analytics',
                    'reports.collection' => 'Collection Efficiency & Aging Dues Breakdown',
                    'reports.mrtg' => 'Bandwidth MRTG Utilization Real-Time Graphs',
                    'reports.btrc' => 'BTRC Statutory Regulatory Subscriber Registry',
                    'reports.inventory' => 'Hardware Inventory & Stock Valuation Ledger',
                    'reports.export' => 'Export CSV & print analytics & compliance reports',
                ],
            ],
            'Helpdesk & Field Operations' => [
                'icon' => 'fa-headset',
                'color' => 'cyan',
                'permissions' => [
                    'support.tickets' => 'View & reply to customer support tickets',
                    'support.tickets_create' => 'Create new customer support tickets',
                    'support.tickets_manage' => 'Close, reopen & delete customer support tickets',
                    'support.field_jobs' => 'Dispatch field technicians, update status & print job sheets',
                    'support.installations' => 'Manage new customer provisioning & wiring pipeline',
                    'support.escalations' => 'Manage Sub-ISP wholesale technical escalations',
                    'support.sla' => 'NOC & Field SLA performance scorecards & exports',
                    'support.delete' => 'Delete field jobs, installation tasks & escalation records',
                ],
            ],
            'Settings & Administration' => [
                'icon' => 'fa-gears',
                'color' => 'slate',
                'permissions' => [
                    'settings.profile' => 'View ISP company profile, branding & SMTP settings',
                    'settings.profile_edit' => 'Update ISP company profile, branding & test SMTP email',
                    'settings.sms_gateway' => 'View SMS / WhatsApp gateways, templates & delivery logs',
                    'settings.sms_manage' => 'Create, edit & delete SMS gateways, templates & clear logs',
                    'settings.automation' => 'View automation rules, auto-billing schedule & cron logs',
                    'settings.automation_manage' => 'Update automation rules, run cron jobs & clear logs',
                    'settings.backup' => 'View system backups, verify integrity & download snapshots',
                    'settings.backup_manage' => 'Create/restore/delete backups & run maintenance tasks',
                ],
            ],
            'Users & Access Control' => [
                'icon' => 'fa-user-shield',
                'color' => 'rose',
                'permissions' => [
                    'users.view' => 'View system user login accounts, export CSV & print list',
                    'users.create' => 'Create new user login accounts & assign active roles',
                    'users.edit' => 'Edit user accounts, change role, toggle status & reset passwords',
                    'users.delete' => 'Delete system user login accounts',
                    'settings.rbac' => 'Full Access Control Management (Permissions, Roles, Matrix & Users)',
                    'settings.permissions_view' => 'View master system permissions catalog',
                    'settings.permissions_manage' => 'Create, edit & delete custom permission keys',
                    'settings.roles_view' => 'View RBAC roles directory & role details',
                    'settings.roles_manage' => 'Create, edit, clone, toggle status & delete RBAC roles',
                    'settings.assignments_manage' => 'Assign & revoke module permissions for roles',
                    'settings.audit_logs' => 'View activity & security audit trail, export & print logs',
                    'settings.audit_manage' => 'Delete or purge administrative audit trail entries',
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
