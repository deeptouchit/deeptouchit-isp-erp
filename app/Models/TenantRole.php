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
                    'dashboard.access' => 'Access dashboard menu',
                    'dashboard.view' => 'View dashboard',
                    'dashboard.analytics' => 'View analytics',
                ],
            ],
            'My Subscription' => [
                'icon' => 'fa-file-invoice-dollar',
                'color' => 'blue',
                'permissions' => [
                    'subscription.access' => 'Access subscription menu',
                    'subscription.view' => 'View plan',
                    'subscription.invoices_access' => 'Access invoices menu',
                    'subscription.invoices' => 'View invoices',
                    'subscription.payments_access' => 'Access payments menu',
                    'subscription.payments' => 'View payments',
                    'subscription.pay' => 'Pay & renew plan',
                    'subscription.export' => 'Export invoices',
                ],
            ],
            'Upstream Bandwidth' => [
                'icon' => 'fa-tower-broadcast',
                'color' => 'cyan',
                'permissions' => [
                    'upstream.access' => 'Access carriers menu',
                    'upstream.view' => 'View carriers',
                    'upstream.create' => 'Create carrier',
                    'upstream.edit' => 'Edit carrier',
                    'upstream.delete' => 'Delete carrier',
                    'upstream.manage' => 'Manage links',
                    'upstream.invoices_access' => 'Access bills menu',
                    'upstream.invoices' => 'View bills',
                    'upstream.invoices_create' => 'Create bill',
                    'upstream.invoices_delete' => 'Delete bill',
                    'upstream.payments_access' => 'Access payments menu',
                    'upstream.payments' => 'View payments',
                    'upstream.payments_create' => 'Record payment',
                    'upstream.payments_delete' => 'Delete payment',
                ],
            ],
            'Network & Infra' => [
                'icon' => 'fa-network-wired',
                'color' => 'indigo',
                'permissions' => [
                    'network.routers_access' => 'Access routers menu',
                    'network.routers' => 'View routers',
                    'network.routers_create' => 'Create router',
                    'network.routers_edit' => 'Edit router',
                    'network.routers_delete' => 'Delete router',
                    'network.routers_configure' => 'Sync & backup',
                    'network.routers_reboot' => 'Reboot router',
                    'network.routers_export' => 'Export config',
                    'network.radius_access' => 'Access NAS menu',
                    'network.radius' => 'View NAS',
                    'network.radius_create' => 'Create NAS',
                    'network.radius_edit' => 'Edit NAS',
                    'network.radius_delete' => 'Delete NAS',
                    'network.radius_configure' => 'Sync RADIUS',
                    'network.radius_export' => 'Export RADIUS',
                    'network.radius_diagnose' => 'Diagnose RADIUS',
                    'network.packages_access' => 'Access packages menu',
                    'network.packages' => 'View packages',
                    'network.packages_create' => 'Create package',
                    'network.packages_edit' => 'Edit package',
                    'network.packages_delete' => 'Delete package',
                    'network.packages_configure' => 'Sync packages',
                    'network.olt_access' => 'Access OLT menu',
                    'network.olts_onus' => 'View OLTs',
                    'network.olt_create' => 'Create OLT',
                    'network.olt_edit' => 'Edit OLT',
                    'network.olt_delete' => 'Delete OLT',
                    'network.olt_configure' => 'Sync OLT',
                    'network.olt_reboot' => 'Reboot OLT',
                    'network.onu_access' => 'Access ONU menu',
                    'network.onu_view' => 'View ONUs',
                    'network.onu_edit' => 'Edit ONU',
                    'network.onu_delete' => 'Delete ONU',
                    'network.onu_configure' => 'Sync ONU',
                    'network.onu_reboot' => 'Reboot ONU',
                    'network.ip_pools_access' => 'Access IP pools menu',
                    'network.ip_pools' => 'View IP pools',
                    'network.ip_pools_create' => 'Create IP pool',
                    'network.ip_pools_edit' => 'Edit IP pool',
                    'network.ip_pools_delete' => 'Delete IP pool',
                    'network.ip_pools_configure' => 'Sync IP pools',
                    'network.queues_access' => 'Access queues menu',
                    'network.queues' => 'View queues',
                    'network.queues_create' => 'Create queue',
                    'network.queues_edit' => 'Edit queue',
                    'network.queues_delete' => 'Delete queue',
                    'network.queues_configure' => 'Sync queues',
                    'network.vlans_access' => 'Access VLANs menu',
                    'network.vlans' => 'View VLANs',
                    'network.vlans_create' => 'Create VLAN',
                    'network.vlans_edit' => 'Edit VLAN',
                    'network.vlans_delete' => 'Delete VLAN',
                    'network.vlans_configure' => 'Sync VLANs',
                    'network.map_access' => 'Access map menu',
                    'network.map' => 'View network map',
                    'network.disconnect_user' => 'Kick PPPoE user',
                ],
            ],
            'Resellers & Wholesale' => [
                'icon' => 'fa-building-shield',
                'color' => 'purple',
                'permissions' => [
                    'resellers.access' => 'Access resellers menu',
                    'resellers.view' => 'View resellers',
                    'resellers.create' => 'Create reseller',
                    'resellers.edit' => 'Edit reseller',
                    'resellers.delete' => 'Delete reseller',
                    'resellers.import_access' => 'Access import menu',
                    'resellers.import' => 'Import resellers',
                    'resellers.export' => 'Export resellers',
                    'resellers.portal' => 'Reseller portal',
                    'resellers.subscriptions_access' => 'Access licenses menu',
                    'resellers.subscriptions' => 'View licenses',
                    'resellers.subscriptions_manage' => 'Manage licenses',
                    'resellers.subscriptions_export' => 'Export licenses',
                    'resellers.bandwidth_plans_access' => 'Access rate plans menu',
                    'resellers.bandwidth_plans' => 'View rate plans',
                    'resellers.bandwidth_plans_create' => 'Create rate plan',
                    'resellers.bandwidth_plans_edit' => 'Edit rate plan',
                    'resellers.bandwidth_plans_delete' => 'Delete rate plan',
                    'resellers.bandwidth_access' => 'Access bandwidth menu',
                    'resellers.bandwidth' => 'View bandwidth',
                    'resellers.bandwidth_create' => 'Assign bandwidth',
                    'resellers.bandwidth_edit' => 'Edit bandwidth',
                    'resellers.bandwidth_delete' => 'Delete bandwidth',
                    'resellers.bandwidth_sync' => 'Sync bandwidth queue',
                    'resellers.bandwidth_bill_collect' => 'Collect bandwidth invoice payment',
                    'resellers.bandwidth_export' => 'Export bandwidth',
                    'resellers.billing_access' => 'Access invoices menu',
                    'resellers.billing' => 'View invoices',
                    'resellers.billing_manage' => 'Manage invoices',
                    'resellers.billing_export' => 'Export invoices',
                    'resellers.billing_view' => 'View invoice',
                    'resellers.billing_edit' => 'Edit invoice',
                    'resellers.billing_collect' => 'Collect payment',
                    'resellers.billing_delete' => 'Delete invoice',
                    'resellers.billing_pay' => 'Pay invoice (Reseller)',
                    'resellers.capacity_access' => 'Access capacity menu',
                    'resellers.capacity' => 'View capacity',
                    'resellers.wallet_access' => 'Access wallets menu',
                    'resellers.wallet' => 'View wallets (legacy)',
                    'resellers.wallet_adjust' => 'Adjust reseller wallet balance',
                    'resellers.wallet_credit_limit' => 'Update reseller credit limit',
                    'resellers.recharge_access' => 'Access recharge menu',
                    'resellers.recharge' => 'View recharges',
                    'resellers.recharge_create' => 'Manual deposit / Create recharge',
                    'resellers.recharge_online' => 'Online recharge',
                    'resellers.recharge_print' => 'Print recharge statement',
                    'resellers.recharge_export' => 'Export recharge CSV',
                    'resellers.recharge_approve' => 'Approve recharge',
                    'resellers.recharge_delete' => 'Delete recharge',
                    'resellers.ledger_access' => 'Access ledger menu',
                    'resellers.ledger' => 'View ledger',
                    'resellers.ledger_export' => 'Export ledger',
                    'resellers.monthly_summary_access' => 'View reseller monthly summary',
                    'resellers.monthly_summary_export' => 'Export reseller monthly summary',
                ],
            ],
            'Staff & HRM' => [
                'icon' => 'fa-user-tie',
                'color' => 'blue',
                'permissions' => [
                    'staff.access' => 'Access staff menu',
                    'staff.view' => 'View staff',
                    'staff.isp_access' => 'Access operations staff menu',
                    'staff.isp' => 'View operations staff',
                    'staff.resellers_access' => 'Access reseller staff menu',
                    'staff.resellers' => 'View reseller staff',
                    'staff.create' => 'Create staff',
                    'staff.edit' => 'Edit staff',
                    'staff.delete' => 'Delete staff',
                    'staff.export' => 'Export staff',
                    'staff.attendance_access' => 'Access attendance menu',
                    'staff.attendance' => 'View attendance',
                    'staff.attendance_manage' => 'Mark attendance',
                    'staff.attendance_export' => 'Export attendance',
                    'staff.logs_access' => 'Access logs menu',
                    'staff.logs' => 'View activity logs',
                    'staff.commissions_access' => 'Access commissions menu',
                    'staff.commissions' => 'View commissions',
                    'staff.commissions_manage' => 'Manage commissions',
                    'staff.payroll_access' => 'Access payroll menu',
                    'staff.payroll' => 'View payroll',
                    'staff.payroll_manage' => 'Manage payroll & salary profiles',
                    'staff.payroll_pay' => 'Disburse salary payments',
                    'staff.payroll_delete' => 'Delete payroll & advances',
                    'staff.payroll_export' => 'Export payroll',
                ],
            ],
            'Customers & CRM' => [
                'icon' => 'fa-users-line',
                'color' => 'blue',
                'permissions' => [
                    'customers.access' => 'Access customers menu',
                    'customers.view' => 'View customers',
                    'customers.create' => 'Create customer',
                    'customers.edit' => 'Edit customer',
                    'customers.delete' => 'Delete customer',
                    'customers.status_toggle' => 'Toggle status',
                    'customers.pppoe_edit' => 'Update PPPoE credentials',
                    'customers.package_edit' => 'Change customer package',
                    'customers.bill_edit' => 'Modify monthly bill',
                    'customers.cycle_edit' => 'Change billing cycle',
                    'customers.due_edit' => 'Update due balance',
                    'customers.transfer_reseller' => 'Transfer to reseller',
                    'customers.note_edit' => 'Edit customer note',
                    'customers.online_access' => 'Access online menu',
                    'customers.online' => 'View online',
                    'customers.bandwidth_schedules_access' => 'Access bandwidth schedules menu',
                    'customers.bandwidth_schedules' => 'View bandwidth schedules',
                    'customers.bandwidth_schedules_manage' => 'Manage bandwidth schedules',
                    'customers.bandwidth_schedules_delete' => 'Delete bandwidth schedules',
                    'customers.import' => 'Import customers',
                    'customers.export' => 'Export customers',
                    'customers.analytics_access' => 'Access analytics menu',
                    'customers.analytics' => 'View analytics',
                    'customers.bulk_payments_access' => 'Access bulk payments menu',
                    'customers.bulk_payments' => 'Process bulk payments',
                    'customers.portal' => 'Customer portal',
                    'customers.zones_access' => 'Access zones menu',
                    'customers.zones' => 'View zones',
                    'customers.zones_create' => 'Create zone',
                    'customers.zones_edit' => 'Edit zone',
                    'customers.zones_delete' => 'Delete zone',
                    'customers.zones_import' => 'Import zones',
                    'customers.mikrotik_sync' => 'Sync MikroTik',
                ],
            ],
            'Billing & Payment' => [
                'icon' => 'fa-coins',
                'color' => 'emerald',
                'permissions' => [
                    'billing.catchup_access' => 'Access catch-up menu',
                    'billing.catchup' => 'View catch-up',
                    'billing.catchup_run' => 'Run catch-up',
                    'billing.invoices_access' => 'Access invoices menu',
                    'billing.invoices' => 'View invoices',
                    'billing.invoices_create' => 'Create invoices',
                    'billing.invoices_edit' => 'Edit invoices',
                    'billing.invoices_delete' => 'Delete invoices',
                    'billing.collect_access' => 'Access collection menu',
                    'billing.collect' => 'Collect bills',
                    'billing.payments_view' => 'View payments',
                    'billing.payments_approve' => 'Approve payments',
                    'billing.payments_delete' => 'Void payments',
                    'billing.collector_reports_access' => 'Access collector menu',
                    'billing.collector_reports' => 'Collector reports',
                    'billing.cash_handover_access' => 'Access handover menu',
                    'billing.cash_handover' => 'View handover',
                    'billing.cash_handover_create' => 'Submit handover',
                    'billing.handover_approve' => 'Approve handover',
                    'billing.handover_delete' => 'Delete handover',
                    'billing.wholesale_access' => 'Access wholesale menu',
                    'billing.wholesale' => 'View wholesale',
                    'billing.wholesale_create' => 'Create wholesale',
                    'billing.wholesale_collect' => 'Collect wholesale',
                    'billing.wholesale_delete' => 'Delete wholesale',
                    'billing.gateways_access' => 'Access gateways menu',
                    'billing.gateways' => 'View gateways',
                    'billing.gateways_manage' => 'Manage gateways',
                    'billing.expenses_access' => 'Access expenses menu',
                    'billing.expenses' => 'View expenses',
                    'billing.expenses_create' => 'Create expense',
                    'billing.expenses_edit' => 'Edit expense',
                    'billing.expenses_manage' => 'Approve expense',
                    'billing.expenses_delete' => 'Delete expense',
                    'billing.expenses_categories' => 'Manage expense categories',
                    'billing.ledger_access' => 'Access ledger menu',
                    'billing.ledger' => 'View ledger',
                    'billing.export' => 'Export & print',
                ],
            ],
            'Reports & Analytics' => [
                'icon' => 'fa-chart-line',
                'color' => 'amber',
                'permissions' => [
                    'reports.revenue_access' => 'Access revenue menu',
                    'reports.revenue' => 'Revenue report',
                    'reports.collection_access' => 'Access collection menu',
                    'reports.collection' => 'Collection report',
                    'reports.mrtg_access' => 'Access MRTG menu',
                    'reports.mrtg' => 'MRTG graphs',
                    'reports.btrc_access' => 'Access BTRC menu',
                    'reports.btrc' => 'BTRC report',
                    'reports.inventory_access' => 'Access inventory menu',
                    'reports.inventory' => 'Inventory report',
                    'reports.export' => 'Export reports',
                ],
            ],
            'Helpdesk & Support' => [
                'icon' => 'fa-headset',
                'color' => 'cyan',
                'permissions' => [
                    'support.tickets_access' => 'Access tickets menu',
                    'support.tickets' => 'View tickets',
                    'support.tickets_create' => 'Create ticket',
                    'support.tickets_edit' => 'Reply/edit ticket',
                    'support.tickets_manage' => 'Manage ticket',
                    'support.tickets_delete' => 'Delete ticket',
                    'support.tickets_export' => 'Export tickets',
                    'support.field_jobs_access' => 'Access field jobs menu',
                    'support.field_jobs' => 'View field jobs',
                    'support.field_jobs_create' => 'Create field job',
                    'support.field_jobs_edit' => 'Update field job',
                    'support.field_jobs_delete' => 'Delete field job',
                    'support.installations_access' => 'Access installs menu',
                    'support.installations' => 'View installations',
                    'support.installations_create' => 'Create installation',
                    'support.installations_edit' => 'Update installation',
                    'support.installations_delete' => 'Delete installation',
                    'support.escalations_access' => 'Access escalations menu',
                    'support.escalations' => 'View escalations',
                    'support.escalations_manage' => 'Manage escalation',
                    'support.escalations_delete' => 'Delete escalation',
                    'support.sla_access' => 'Access SLA menu',
                    'support.sla' => 'View SLA',
                    'support.auto_reply_access' => 'Access auto-reply menu',
                    'support.auto_reply' => 'View auto-reply settings',
                    'support.auto_reply_manage' => 'Manage auto-reply settings',
                    'support.auto_reply_test' => 'Test AI auto-reply',
                ],
            ],
            'Settings & Admin' => [
                'icon' => 'fa-gears',
                'color' => 'slate',
                'permissions' => [
                    'settings.profile_access' => 'Access profile menu',
                    'settings.profile' => 'View profile',
                    'settings.profile_edit' => 'Edit profile',
                    'settings.portal_access' => 'Access portal settings menu',
                    'settings.portal' => 'View portal settings',
                    'settings.portal_edit' => 'Edit portal settings',
                    'settings.faqs_access' => 'Access FAQs menu',
                    'settings.faqs' => 'View FAQs',
                    'settings.faqs_manage' => 'Manage FAQs',
                    'settings.offers_access' => 'Access offers menu',
                    'settings.offers' => 'View offers',
                    'settings.offers_manage' => 'Manage offers',
                    'settings.sms_access' => 'Access SMS menu',
                    'settings.sms_gateway' => 'View SMS',
                    'settings.sms_create' => 'Create SMS',
                    'settings.sms_manage' => 'Edit SMS',
                    'settings.sms_delete' => 'Delete SMS',
                    'settings.automation_access' => 'Access automation menu',
                    'settings.automation' => 'View automation',
                    'settings.automation_manage' => 'Edit automation',
                    'settings.automation_run' => 'Run cron jobs',
                    'settings.backup_access' => 'Access backup menu',
                    'settings.backup' => 'View backups',
                    'settings.backup_create' => 'Create backup',
                    'settings.backup_restore' => 'Restore backup',
                    'settings.backup_delete' => 'Delete backup',
                    'settings.backup_download' => 'Download backup',
                ],
            ],
            'User & Access Control' => [
                'icon' => 'fa-user-shield',
                'color' => 'rose',
                'permissions' => [
                    'users.access' => 'Access users menu',
                    'users.view' => 'View users',
                    'users.create' => 'Create user',
                    'users.edit' => 'Edit user',
                    'users.delete' => 'Delete user',
                    'users.export' => 'Export users',
                    'settings.rbac' => 'Full RBAC access',
                    'settings.permissions_access' => 'Access permissions menu',
                    'settings.permissions_view' => 'View permissions',
                    'settings.permissions_create' => 'Create permission',
                    'settings.permissions_manage' => 'Edit/delete permission',
                    'settings.roles_access' => 'Access roles menu',
                    'settings.roles_view' => 'View roles',
                    'settings.roles_create' => 'Create role',
                    'settings.roles_manage' => 'Edit role',
                    'settings.roles_delete' => 'Delete role',
                    'settings.assignments_access' => 'Access matrix menu',
                    'settings.assignments_manage' => 'Assign permissions',
                    'settings.audit_access' => 'Access audit menu',
                    'settings.audit_logs' => 'View audit logs',
                    'settings.audit_export' => 'Export audit logs',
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
        $withAccess = static function (array $perms): array {
            $map = [
                'dashboard.view' => 'dashboard.access',
                'subscription.view' => 'subscription.access',
                'subscription.invoices' => 'subscription.invoices_access',
                'subscription.payments' => 'subscription.payments_access',
                'upstream.view' => 'upstream.access',
                'upstream.invoices' => 'upstream.invoices_access',
                'upstream.payments' => 'upstream.payments_access',
                'network.routers' => 'network.routers_access',
                'network.radius' => 'network.radius_access',
                'network.packages' => 'network.packages_access',
                'network.olts_onus' => 'network.olt_access',
                'network.onu_view' => 'network.onu_access',
                'network.ip_pools' => 'network.ip_pools_access',
                'network.queues' => 'network.queues_access',
                'network.vlans' => 'network.vlans_access',
                'network.map' => 'network.map_access',
                'resellers.view' => 'resellers.access',
                'resellers.import' => 'resellers.import_access',
                'resellers.subscriptions' => 'resellers.subscriptions_access',
                'resellers.bandwidth_plans' => 'resellers.bandwidth_plans_access',
                'resellers.bandwidth' => 'resellers.bandwidth_access',
                'resellers.bandwidth_sync' => 'resellers.bandwidth_access',
                'resellers.bandwidth_bill_collect' => 'resellers.billing_access',
                'resellers.billing' => 'resellers.billing_access',
                'resellers.capacity' => 'resellers.capacity_access',
                'resellers.wallet' => 'resellers.wallet_access',
                'resellers.wallet_adjust' => 'resellers.wallet_access',
                'resellers.wallet_credit_limit' => 'resellers.wallet_access',
                'resellers.recharge' => 'resellers.recharge_access',
                'resellers.ledger' => 'resellers.ledger_access',
                'resellers.monthly_summary_export' => 'resellers.monthly_summary_access',
                'staff.view' => 'staff.access',
                'staff.attendance' => 'staff.attendance_access',
                'staff.logs' => 'staff.logs_access',
                'staff.commissions' => 'staff.commissions_access',
                'staff.payroll' => 'staff.payroll_access',
                'staff.payroll_manage' => 'staff.payroll_access',
                'staff.payroll_pay' => 'staff.payroll_access',
                'staff.payroll_delete' => 'staff.payroll_access',
                'staff.payroll_export' => 'staff.payroll_access',
                'customers.view' => 'customers.access',
                'customers.zones' => 'customers.zones_access',
                'customers.online' => 'customers.online_access',
                'customers.bandwidth_schedules' => 'customers.bandwidth_schedules_access',
                'customers.bandwidth_schedules_manage' => 'customers.bandwidth_schedules_access',
                'customers.bandwidth_schedules_delete' => 'customers.bandwidth_schedules_access',
                'customers.analytics' => 'customers.analytics_access',
                'customers.bulk_payments' => 'customers.bulk_payments_access',
                'billing.catchup' => 'billing.catchup_access',
                'billing.collect' => 'billing.collect_access',
                'billing.invoices' => 'billing.invoices_access',
                'billing.collector_reports' => 'billing.collector_reports_access',
                'billing.cash_handover' => 'billing.cash_handover_access',
                'billing.wholesale' => 'billing.wholesale_access',
                'billing.gateways' => 'billing.gateways_access',
                'billing.expenses' => 'billing.expenses_access',
                'billing.ledger' => 'billing.ledger_access',
                'reports.revenue' => 'reports.revenue_access',
                'reports.collection' => 'reports.collection_access',
                'reports.mrtg' => 'reports.mrtg_access',
                'reports.btrc' => 'reports.btrc_access',
                'reports.inventory' => 'reports.inventory_access',
                'support.tickets' => 'support.tickets_access',
                'support.field_jobs' => 'support.field_jobs_access',
                'support.installations' => 'support.installations_access',
                'support.escalations' => 'support.escalations_access',
                'support.sla' => 'support.sla_access',
                'support.auto_reply' => 'support.auto_reply_access',
                'support.auto_reply_manage' => 'support.auto_reply_access',
                'support.auto_reply_test' => 'support.auto_reply_access',
                'settings.profile' => 'settings.profile_access',
                'settings.portal' => 'settings.portal_access',
                'settings.portal_edit' => 'settings.portal_access',
                'settings.faqs' => 'settings.faqs_access',
                'settings.faqs_manage' => 'settings.faqs_access',
                'settings.offers' => 'settings.offers_access',
                'settings.offers_manage' => 'settings.offers_access',
                'settings.sms_gateway' => 'settings.sms_access',
                'settings.automation' => 'settings.automation_access',
                'settings.backup' => 'settings.backup_access',
                'settings.permissions_view' => 'settings.permissions_access',
                'settings.roles_view' => 'settings.roles_access',
                'settings.assignments_manage' => 'settings.assignments_access',
                'users.view' => 'users.access',
                'settings.audit_logs' => 'settings.audit_access',
            ];
            $extra = [];
            foreach ($perms as $p) {
                if (isset($map[$p])) {
                    $extra[] = $map[$p];
                }
            }
            return array_values(array_unique(array_merge($extra, $perms)));
        };

        $roles = [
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
                    'customers.view', 'customers.create', 'customers.edit', 'customers.status_toggle', 'customers.pppoe_edit', 'customers.package_edit', 'customers.bill_edit', 'customers.cycle_edit', 'customers.due_edit', 'customers.transfer_reseller', 'customers.note_edit', 'customers.online', 'customers.bandwidth_schedules_access', 'customers.bandwidth_schedules', 'customers.bandwidth_schedules_manage', 'customers.zones', 'customers.zones_create', 'customers.zones_edit', 'customers.zones_import', 'customers.import', 'customers.export', 'customers.analytics', 'customers.bulk_payments', 'customers.mikrotik_sync',
                    'staff.view', 'staff.isp_access', 'staff.isp', 'staff.resellers_access', 'staff.resellers', 'staff.export', 'staff.attendance', 'staff.attendance_manage', 'staff.attendance_export', 'staff.logs', 'staff.commissions', 'staff.commissions_manage',
                    'billing.catchup', 'billing.catchup_run', 'billing.invoices', 'billing.invoices_create', 'billing.invoices_edit', 'billing.collect', 'billing.payments_view', 'billing.payments_approve', 'billing.collector_reports', 'billing.cash_handover', 'billing.cash_handover_create', 'billing.handover_approve', 'billing.wholesale', 'billing.wholesale_create', 'billing.wholesale_collect', 'billing.expenses', 'billing.expenses_create', 'billing.expenses_edit', 'billing.expenses_manage', 'billing.expenses_categories', 'billing.ledger', 'billing.export',
                    'resellers.view', 'resellers.create', 'resellers.edit', 'resellers.import', 'resellers.export', 'resellers.subscriptions', 'resellers.subscriptions_manage', 'resellers.subscriptions_export', 'resellers.wallet', 'resellers.recharge', 'resellers.recharge_create', 'resellers.recharge_online', 'resellers.recharge_print', 'resellers.recharge_export', 'resellers.recharge_approve', 'resellers.recharge_delete', 'resellers.ledger', 'resellers.ledger_export', 'resellers.monthly_summary_access', 'resellers.monthly_summary_export', 'resellers.billing', 'resellers.billing_manage', 'resellers.billing_export', 'resellers.bandwidth_plans', 'resellers.bandwidth_plans_create', 'resellers.bandwidth_plans_edit', 'resellers.bandwidth', 'resellers.bandwidth_create', 'resellers.bandwidth_edit', 'resellers.bandwidth_export', 'resellers.capacity',
                    'resellers.wallet_adjust', 'resellers.wallet_credit_limit', 'resellers.bandwidth_sync', 'resellers.bandwidth_bill_collect',
                    'support.tickets', 'support.tickets_create', 'support.tickets_edit', 'support.tickets_manage', 'support.tickets_export', 'support.field_jobs', 'support.field_jobs_create', 'support.field_jobs_edit', 'support.installations', 'support.installations_create', 'support.installations_edit', 'support.escalations', 'support.escalations_manage', 'support.sla',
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
                    'customers.view', 'customers.status_toggle', 'customers.online', 'customers.mikrotik_sync',
                    'network.routers', 'network.routers_create', 'network.routers_edit', 'network.routers_configure', 'network.routers_reboot', 'network.routers_export',
                    'network.radius', 'network.radius_create', 'network.radius_edit', 'network.radius_configure', 'network.radius_export', 'network.radius_diagnose',
                    'network.packages', 'network.packages_create', 'network.packages_edit', 'network.packages_configure',
                    'network.olts_onus', 'network.olt_create', 'network.olt_edit', 'network.olt_configure', 'network.olt_reboot',
                    'network.onu_view', 'network.onu_edit', 'network.onu_configure', 'network.onu_reboot',
                    'network.ip_pools', 'network.ip_pools_create', 'network.ip_pools_edit', 'network.ip_pools_configure',
                    'network.queues', 'network.queues_create', 'network.queues_edit', 'network.queues_configure',
                    'network.vlans', 'network.vlans_create', 'network.vlans_edit', 'network.vlans_configure',
                    'network.map', 'network.disconnect_user',
                    'support.tickets', 'support.tickets_edit', 'support.field_jobs', 'support.installations', 'support.escalations', 'support.escalations_manage', 'support.sla',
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
                    'customers.view', 'customers.status_toggle', 'customers.online', 'customers.bandwidth_schedules_access', 'customers.bandwidth_schedules', 'customers.bandwidth_schedules_manage', 'customers.zones', 'customers.mikrotik_sync',
                    'network.routers', 'network.routers_configure', 'network.radius', 'network.olts_onus', 'network.olt_configure', 'network.onu_view', 'network.onu_configure', 'network.packages', 'network.ip_pools', 'network.queues', 'network.vlans', 'network.map', 'network.disconnect_user',
                    'support.tickets', 'support.tickets_edit', 'support.field_jobs', 'support.field_jobs_edit', 'support.installations', 'support.installations_edit', 'support.escalations', 'support.sla',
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
                    'customers.view', 'billing.invoices', 'billing.collect', 'billing.payments_view', 'billing.collector_reports', 'billing.cash_handover', 'billing.cash_handover_create', 'billing.export', 'reports.collection',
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
                    'customers.view', 'customers.online', 'network.olts_onus', 'network.onu_view', 'support.tickets', 'support.tickets_create', 'support.tickets_edit', 'support.field_jobs', 'support.field_jobs_create', 'support.installations', 'support.installations_create', 'reports.inventory',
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
                    'customers.view', 'network.olts_onus', 'network.onu_view', 'network.map', 'support.field_jobs', 'support.field_jobs_edit', 'support.installations', 'support.installations_edit',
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
                    'customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'customers.status_toggle', 'customers.pppoe_edit', 'customers.package_edit', 'customers.bill_edit', 'customers.cycle_edit', 'customers.due_edit', 'customers.note_edit', 'customers.online', 'customers.bandwidth_schedules_access', 'customers.bandwidth_schedules', 'customers.bandwidth_schedules_manage', 'customers.zones', 'customers.zones_create', 'customers.zones_edit', 'customers.zones_delete', 'customers.export', 'customers.analytics', 'customers.bulk_payments', 'customers.portal', 'customers.mikrotik_sync',
                    'network.disconnect_user', 'network.packages',
                    'billing.invoices', 'billing.invoices_create', 'billing.invoices_edit', 'billing.collect', 'billing.payments_view', 'billing.payments_approve', 'billing.wholesale', 'billing.cash_handover', 'billing.cash_handover_create', 'billing.handover_approve', 'billing.collector_reports', 'billing.export', 'billing.expenses', 'billing.expenses_create', 'billing.expenses_edit', 'billing.expenses_manage', 'billing.expenses_categories', 'billing.ledger', 'billing.gateways',
                    'resellers.bandwidth', 'resellers.bandwidth_export', 'resellers.billing', 'resellers.billing_export', 'resellers.ledger', 'resellers.ledger_export', 'resellers.monthly_summary_access', 'resellers.monthly_summary_export', 'resellers.recharge', 'resellers.recharge_create', 'resellers.recharge_online', 'resellers.recharge_print', 'resellers.recharge_export',
                    'staff.view', 'staff.isp_access', 'staff.isp', 'staff.resellers_access', 'staff.resellers', 'staff.create', 'staff.edit', 'staff.delete', 'staff.export',
                    'support.tickets', 'support.tickets_create', 'support.tickets_edit', 'support.tickets_manage', 'support.tickets_export', 'support.escalations', 'support.escalations_manage',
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
                    'customers.view', 'customers.create', 'customers.edit', 'customers.status_toggle', 'customers.pppoe_edit', 'customers.package_edit', 'customers.note_edit', 'customers.online', 'customers.bandwidth_schedules_access', 'customers.bandwidth_schedules', 'customers.bandwidth_schedules_manage', 'customers.zones', 'customers.export',
                    'network.disconnect_user',
                    'billing.invoices', 'billing.collect', 'billing.payments_view', 'billing.cash_handover', 'billing.cash_handover_create', 'billing.export',
                    'staff.view', 'staff.isp_access', 'staff.isp', 'staff.resellers_access', 'staff.resellers', 'staff.edit',
                    'support.tickets', 'support.tickets_create', 'support.tickets_edit', 'support.tickets_manage',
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
                    'customers.view', 'customers.online', 'customers.bandwidth_schedules_access', 'customers.bandwidth_schedules', 'customers.bandwidth_schedules_manage', 'customers.zones', 'customers.export',
                    'billing.invoices', 'billing.collect', 'billing.payments_view', 'billing.cash_handover', 'billing.cash_handover_create', 'billing.export',
                    'support.tickets', 'support.tickets_create', 'support.tickets_edit',
                ],
            ],
        ];

        foreach ($roles as &$role) {
            if (($role['name'] ?? '') !== 'isp_admin') {
                $role['permissions'] = $withAccess($role['permissions'] ?? []);
            }
        }

        return $roles;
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
