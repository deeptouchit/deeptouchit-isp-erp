<?php

/**
 * Sidebar Navigation Configuration: Master Admin / Owner / Dynamic RBAC Menu Tree
 * Applies to: owner, super_admin, isp_admin, and custom TenantRole staff (filtered by permissions)
 */

return [
    // 1. Standalone Top Main Menu: Overview Dashboard
    [
        'title'              => 'Dashboard',
        'exclude_reseller' => true,
        'route'              => 'tenant.dashboard',
        'active'             => ['tenant.dashboard*'],
        'icon'               => 'fas fa-house-chimney',
        'color'              => 'blue',
        'matrix_permissions' => ['dashboard.view', 'dashboard.analytics'],
        'keywords'           => 'dashboard overview stats home analytics admin',
    ],

    // 2. My Subscription
    [
        'title'       => 'My Subscription',
        'exclude_reseller' => true,
        'icon'        => 'fas fa-file-invoice-dollar',
        'color'       => 'blue',
        'active'      => ['tenant.billing*'],
        'permissions' => ['subscription.view', 'subscription.invoices', 'subscription.payments', 'subscription.pay'],
        'keywords'    => 'billing subscription invoices payments packages renewal license plan overview my subscription',
        'children'    => [
            [
                'title'              => 'Plan Overview',
                'route'              => 'tenant.billing.dashboard',
                'active'             => ['tenant.billing.dashboard'],
                'permissions'        => ['subscription.view', 'subscription.pay'],
                'matrix_permissions' => ['subscription.view', 'subscription.pay'],
                'keywords'           => 'subscription status plan details expiry renewal overview license',
            ],
            [
                'title'      => 'Invoices',
                'route'      => 'tenant.billing.invoices',
                'active'     => ['tenant.billing.invoices*', 'tenant.billing.invoice.show*'],
                'permission' => 'subscription.invoices',
                'keywords'   => 'invoices bills receipts dues subscription bill software',
            ],
            [
                'title'      => 'Payment History',
                'route'      => 'tenant.billing.payments',
                'active'     => ['tenant.billing.payments*'],
                'permission' => 'subscription.payments',
                'keywords'   => 'payment history settlements transaction trx bkash nagad receipts',
            ],
        ],
    ],

    // 3. Upstream Bandwidth
    [
        'title'       => 'Upstream Bandwidth',
        'exclude_reseller' => true,
        'icon'        => 'fas fa-tower-broadcast',
        'color'       => 'blue',
        'active'      => ['tenant.upstream*'],
        'permissions' => ['upstream.view', 'upstream.create', 'upstream.edit', 'upstream.delete', 'upstream.manage', 'upstream.invoices', 'upstream.payments'],
        'keywords'    => 'upstream bandwidth carrier iig itc nttn bdix capacity bills payment vouchers transmission',
        'children'    => [
            [
                'title'              => 'Carriers & Links',
                'route'              => 'tenant.upstream.index',
                'active'             => ['tenant.upstream.index'],
                'permissions'        => ['upstream.view', 'upstream.create', 'upstream.edit', 'upstream.delete', 'upstream.manage'],
                'matrix_permissions' => ['upstream.view', 'upstream.create', 'upstream.edit', 'upstream.delete', 'upstream.manage'],
                'keywords'           => 'upstream carriers links capacity iig itc nttn bdix cdn accounting',
            ],
            [
                'title'              => 'Carrier Bills',
                'route'              => 'tenant.upstream.invoices',
                'active'             => ['tenant.upstream.invoices*'],
                'permission'         => 'upstream.invoices',
                'matrix_permissions' => ['upstream.invoices', 'upstream.delete'],
                'keywords'           => 'carrier invoices bills monthly dues transmission nttn',
            ],
            [
                'title'              => 'Payment Vouchers',
                'route'              => 'tenant.upstream.payments',
                'active'             => ['tenant.upstream.payments*', 'tenant.upstream.payment.voucher*'],
                'permission'         => 'upstream.payments',
                'matrix_permissions' => ['upstream.payments', 'upstream.delete'],
                'keywords'           => 'payment vouchers disbursements settlements bank transfer cheque rtgs receipts',
            ],
        ],
    ],

    // 4. Network & Infra
    [
        'title'       => 'Network & Infra',
        'exclude_reseller' => true,
        'icon'        => 'fas fa-network-wired',
        'color'       => 'blue',
        'active'      => ['tenant.network*'],
        'permissions' => ['network.routers', 'network.radius', 'network.packages', 'network.olts_onus', 'network.ip_pools', 'network.queues', 'network.vlans', 'network.map'],
        'keywords'    => 'network mikrotik olt onu ont ip pools vlans map queues radius packages',
        'children'    => [
            ['title' => 'MikroTik Routers',  'route' => 'tenant.network.mikrotik', 'active' => ['tenant.network.mikrotik*'], 'permission' => 'network.routers',  'matrix_permissions' => ['network.routers', 'network.create', 'network.edit', 'network.configure', 'network.delete', 'network.reboot'], 'keywords' => 'mikrotik routers gateway ros rb pppoe queues'],
            ['title' => 'NAS & RADIUS',      'route' => 'tenant.network.nas',      'active' => ['tenant.network.nas*'],      'permission' => 'network.radius',   'matrix_permissions' => ['network.radius', 'network.create', 'network.edit', 'network.configure', 'network.delete', 'network.radius_export', 'network.radius_diagnose'], 'keywords' => 'nas network access servers radius aaa coa bras gateway'],
            ['title' => 'Internet Packages', 'route' => 'tenant.network.packages', 'active' => ['tenant.network.packages*'], 'permission' => 'network.packages', 'matrix_permissions' => ['network.packages', 'network.create', 'network.edit', 'network.configure', 'network.delete'], 'keywords' => 'packages internet plans bandwidth pppoe speed rate price'],
            ['title' => 'OLT Devices',       'route' => 'tenant.network.olt',      'active' => ['tenant.network.olt*'],      'permission' => 'network.olts_onus','matrix_permissions' => ['network.olts_onus', 'network.create', 'network.edit', 'network.configure', 'network.delete', 'network.reboot'], 'keywords' => 'olt devices optical gpon epon bdcom zte huawei'],
            ['title' => 'ONU / ONT',         'route' => 'tenant.network.onu',      'active' => ['tenant.network.onu*'],      'permission' => 'network.olts_onus','matrix_permissions' => ['network.olts_onus', 'network.edit', 'network.configure', 'network.delete', 'network.reboot'], 'keywords' => 'onu ont terminals signal optical dbm client'],
            ['title' => 'IP Pools',          'route' => 'tenant.network.ip-pools', 'active' => ['tenant.network.ip-pools*'], 'permission' => 'network.ip_pools', 'matrix_permissions' => ['network.ip_pools', 'network.create', 'network.edit', 'network.configure', 'network.delete'], 'keywords' => 'ip pools subnets ipv4 ipv6 cgnat dhcp'],
            ['title' => 'Simple Queues',     'route' => 'tenant.network.queues',   'active' => ['tenant.network.queues*'],   'permission' => 'network.queues',   'matrix_permissions' => ['network.queues', 'network.create', 'network.edit', 'network.configure', 'network.delete'], 'keywords' => 'simple queues bandwidth qos rate limit mikrotik iig bdix'],
            ['title' => 'VLANs',             'route' => 'tenant.network.vlans',    'active' => ['tenant.network.vlans*'],    'permission' => 'network.vlans',    'matrix_permissions' => ['network.vlans', 'network.create', 'network.edit', 'network.configure', 'network.delete'], 'keywords' => 'vlans 802.1q trunk access qinq broadcast'],
            ['title' => 'Network Map',       'route' => 'tenant.network.map',      'active' => ['tenant.network.map*'],      'permission' => 'network.map',      'matrix_permissions' => ['network.map'], 'keywords' => 'network map topology gis fiber pop location'],
        ],
    ],

    // 5. Reseller Partners
    [
        'title'       => 'Reseller Partners',
        'exclude_reseller' => true,
        'icon'        => 'fas fa-handshake',
        'color'       => 'cyan',
        'active'      => ['tenant.resellers.index*', 'tenant.resellers.show*', 'tenant.resellers.import*', 'tenant.resellers.margins*', 'tenant.resellers.subscriptions*'],
        'permissions' => ['resellers.view', 'resellers.create', 'resellers.edit', 'resellers.delete', 'resellers.import', 'resellers.subscriptions', 'resellers.portal'],
        'keywords'    => 'reseller partners directory sub-isps franchise add packages margins subscriptions licenses import excel',
        'children'    => [
            [
                'title'              => 'Partner Directory',
                'route'              => 'tenant.resellers.index',
                'active'             => ['tenant.resellers.index*', 'tenant.resellers.show*'],
                'permission'         => 'resellers.view',
                'matrix_permissions' => ['resellers.view', 'resellers.create', 'resellers.edit', 'resellers.delete', 'resellers.portal'],
                'keywords'           => 'reseller directory list profiles sub-isps franchise add retail',
            ],
            [
                'title'      => 'Import Resellers (Excel)',
                'route'      => 'tenant.resellers.import',
                'active'     => ['tenant.resellers.import*'],
                'permission' => 'resellers.import',
                'keywords'   => 'import excel csv bulk upload resellers partner sub-isps',
            ],
            [
                'title'              => 'Panel Licenses',
                'route'              => 'tenant.resellers.subscriptions',
                'active'             => ['tenant.resellers.subscriptions*'],
                'permission'         => 'resellers.subscriptions',
                'matrix_permissions' => ['resellers.subscriptions', 'resellers.billing'],
                'keywords'           => 'panel licenses software renewal status expiry reseller',
            ],
        ],
    ],

    // 6. Wholesale Bandwidth
    [
        'title'       => 'Wholesale Bandwidth',
        'exclude_reseller' => true,
        'icon'        => 'fas fa-network-wired',
        'color'       => 'cyan',
        'active'      => ['tenant.resellers.bandwidth*', 'tenant.resellers.bandwidth-plans*', 'tenant.resellers.invoices*', 'tenant.resellers.capacity*'],
        'permissions' => ['resellers.bandwidth', 'resellers.billing', 'resellers.capacity'],
        'keywords'    => 'wholesale bandwidth allocation rate plans tariff pricing capacity gateway mrtg traffic router core invoices bills payments collection',
        'children'    => [
            [
                'title'      => 'Bandwidth Rate Plans',
                'route'      => 'tenant.resellers.bandwidth-plans',
                'active'     => ['tenant.resellers.bandwidth-plans*'],
                'permission' => 'resellers.bandwidth',
                'keywords'   => 'bandwidth rate plans tariff pricing per mbps global bdix cdn wholesale packages',
            ],
            [
                'title'      => 'Bandwidth Allocation',
                'route'      => 'tenant.resellers.bandwidth',
                'active'     => ['tenant.resellers.bandwidth'],
                'permission' => 'resellers.bandwidth',
                'keywords'   => 'bandwidth allocation mbps wholesale mrtg traffic usage profiles cir mir',
            ],
            [
                'title'      => 'Invoices & Payments',
                'route'      => 'tenant.resellers.invoices',
                'active'     => ['tenant.resellers.invoices*'],
                'permission' => 'resellers.billing',
                'keywords'   => 'wholesale invoices billing receipts money receipts bills payments dues collection',
            ],
            [
                'title'      => 'Gateway Capacity',
                'route'      => 'tenant.resellers.capacity',
                'active'     => ['tenant.resellers.capacity*'],
                'permission' => 'resellers.capacity',
                'keywords'   => 'gateway capacity router distribution load wholesale bandwidth throughput',
            ],
        ],
    ],

    // 7. Reseller Accounts
    [
        'title'       => 'Reseller Accounts',
        'exclude_reseller' => true,
        'icon'        => 'fas fa-wallet',
        'color'       => 'cyan',
        'active'      => ['tenant.resellers.recharge*', 'tenant.resellers.wallets*', 'tenant.resellers.ledger*'],
        'permissions' => ['resellers.wallet', 'resellers.recharge', 'resellers.ledger'],
        'keywords'    => 'reseller accounts billing recharge wallets credit adjustment ledger vouchers',
        'children'    => [
            [
                'title'      => 'Wallets & Credit',
                'route'      => 'tenant.resellers.wallets',
                'active'     => ['tenant.resellers.wallets*'],
                'permission' => 'resellers.wallet',
                'keywords'   => 'wallets balances credit limit topup balance reseller',
            ],
            [
                'title'              => 'Recharge History',
                'route'              => 'tenant.resellers.recharge',
                'active'             => ['tenant.resellers.recharge*'],
                'permission'         => 'resellers.recharge',
                'matrix_permissions' => ['resellers.recharge', 'resellers.wallet'],
                'keywords'           => 'recharge history online offline bank cash deposit gateway bkash nagad approval',
            ],
            [
                'title'      => 'Adjustment Ledger',
                'route'      => 'tenant.resellers.ledger',
                'active'     => ['tenant.resellers.ledger*'],
                'permission' => 'resellers.ledger',
                'keywords'   => 'ledger audit logs transactions voucher recharge adjustment credit debit reseller',
            ],
        ],
    ],

    // 8. Staff & HRM
    [
        'title'       => 'Staff & HRM',
        'exclude_reseller' => true,
        'icon'        => 'fas fa-user-tie',
        'color'       => 'indigo',
        'active'      => ['tenant.staff*', 'tenant.hrm*'],
        'permissions' => ['staff.view', 'staff.create', 'staff.edit', 'staff.delete', 'staff.attendance', 'staff.logs', 'staff.commissions'],
        'keywords'    => 'human resources staff hrm employees managers technicians collectors roster attendance commission',
        'children'    => [
            ['title' => 'Staff Directory',      'route' => 'tenant.staff.index',       'active' => ['tenant.staff.index'],       'permission' => 'staff.view',        'matrix_permissions' => ['staff.view', 'staff.create', 'staff.edit', 'staff.delete'], 'keywords' => 'all employees directory unified list staff users hrm profile'],
            ['title' => 'Operations Staff',     'route' => 'tenant.staff.isp',         'active' => ['tenant.staff.isp*'],        'permission' => 'staff.view',        'matrix_permissions' => ['staff.view', 'staff.create', 'staff.edit', 'staff.delete'], 'keywords' => 'isp operations staff managers noc engineers technicians collectors core'],
            ['title' => 'Reseller Staff',       'route' => 'tenant.staff.resellers',   'active' => ['tenant.staff.resellers*'],  'permission' => 'staff.view',        'matrix_permissions' => ['staff.view', 'staff.create', 'staff.edit', 'staff.delete'], 'keywords' => 'reseller staff roster sub-isp managers technicians collectors partner team'],
            ['title' => 'Attendance',           'route' => 'tenant.staff.attendance',  'active' => ['tenant.staff.attendance*'], 'permission' => 'staff.attendance',  'keywords' => 'staff attendance daily register punch present absent late leave shift'],
            ['title' => 'Activity Logs',        'route' => 'tenant.staff.logs',        'active' => ['tenant.staff.logs*'],       'permission' => 'staff.logs',        'keywords' => 'activity logs audit trail system security events telemetry history'],
            ['title' => 'Targets & Commission', 'route' => 'tenant.staff.commissions', 'active' => ['tenant.staff.commissions*'],'permission' => 'staff.commissions', 'keywords' => 'staff target commission collector targets sales performance logs incentive'],
        ],
    ],

    // 9. Customers & CRM
    [
        'title'       => 'Customers & CRM',
        'exclude_reseller' => true,
        'icon'        => 'fas fa-users-line',
        'color'       => 'cyan',
        'active'      => ['tenant.customers*'],
        'permissions' => ['customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'customers.zones', 'customers.online', 'customers.analytics', 'billing.collect'],
        'keywords'    => 'customers crm subscribers retail users pppoe online sessions expired due zones areas disconnected master database onboard new create add',
        'children'    => [
            [
                'title'      => 'Coverage Zones',
                'route'      => 'tenant.customers.zones',
                'active'     => ['tenant.customers.zones*'],
                'permission' => 'customers.zones',
                'keywords'   => 'customer zones areas division district thana pop zone area mapping coverage location territory',
            ],
            [
                'title'              => 'All Customers',
                'route'              => 'tenant.customers.index',
                'active'             => ['tenant.customers.index', 'tenant.customers.create', 'tenant.customers.edit', 'tenant.customers.show'],
                'exclude_routes'     => ['tenant.customers.expired*', 'tenant.customers.due*', 'tenant.customers.online*', 'tenant.customers.disconnected*', 'tenant.customers.zones*', 'tenant.customers.bulk-payments*', 'tenant.customers.monthly-analytics*'],
                'require_no_status'  => true,
                'permission'         => 'customers.view',
                'matrix_permissions' => ['customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'customers.status_toggle', 'customers.import', 'customers.export', 'customers.portal'],
                'keywords'           => 'all customers master database direct reseller subscribers list clients onboard create add',
            ],
            [
                'title'              => 'Online Sessions',
                'route'              => 'tenant.customers.online',
                'active'             => ['tenant.customers.online*'],
                'permission'         => 'customers.online',
                'matrix_permissions' => ['customers.online', 'network.disconnect_user'],
                'keywords'           => 'online pppoe live active sessions uptime ip allocation nas radius',
            ],
            [
                'title'              => 'Expired Customers',
                'route'              => 'tenant.customers.expired',
                'fallback_route'     => 'tenant.customers.index',
                'fallback_params'    => ['status' => 'expired'],
                'active'             => ['tenant.customers.expired*'],
                'status_in'          => ['expired'],
                'active_color'       => 'rose',
                'permission'         => 'customers.view',
                'matrix_permissions' => ['customers.view', 'customers.status_toggle', 'billing.collect'],
                'keywords'           => 'expired subscribers customers list overdue validity à¦®à§‡à¦¯à¦¼à¦¾à¦¦ à¦‰à¦¤à§à¦¤à§€à¦°à§à¦£ à¦à¦•à§à¦¸à¦ªà¦¾à¦¯à¦¼à¦¾à¦°',
            ],
            [
                'title'              => 'Due Customers',
                'route'              => 'tenant.customers.due',
                'fallback_route'     => 'tenant.customers.index',
                'fallback_params'    => ['status' => 'due'],
                'active'             => ['tenant.customers.due*'],
                'status_in'          => ['due'],
                'active_color'       => 'amber',
                'permission'         => 'customers.view',
                'matrix_permissions' => ['customers.view', 'billing.collect'],
                'keywords'           => 'due overdue billing suspended unpaid customers à¦¬à¦•à§‡à§Ÿà¦¾',
            ],
            [
                'title'              => 'Disconnected',
                'route'              => 'tenant.customers.disconnected',
                'fallback_route'     => 'tenant.customers.index',
                'fallback_params'    => ['status' => 'disconnected'],
                'active'             => ['tenant.customers.disconnected*', 'tenant.customers.expired-60*'],
                'status_in'          => ['disconnected', 'expired_60'],
                'active_color'       => 'rose',
                'permission'         => 'customers.view',
                'matrix_permissions' => ['customers.view', 'customers.status_toggle', 'customers.delete'],
                'keywords'           => 'disconnected churned closed users left equipment return onu return status inactive à¦¬à¦¨à§à¦§ à¦¡à¦¿à¦¸à¦•à¦¾à¦¨à§‡à¦•à§à¦Ÿ à§¬à§¦ à¦¦à¦¿à¦¨',
            ],
            [
                'title'              => 'Bulk Payments',
                'route'              => 'tenant.customers.bulk-payments',
                'active'             => ['tenant.customers.bulk-payments*'],
                'permission'         => 'billing.collect',
                'matrix_permissions' => ['billing.collect', 'billing.export'],
                'keywords'           => 'bulk payments batch bill receive pay reseller commission dues',
            ],
            [
                'title'      => 'Monthly Analytics',
                'route'      => 'tenant.customers.monthly-analytics',
                'active'     => ['tenant.customers.monthly-analytics*'],
                'permission' => 'customers.analytics',
                'keywords'   => 'monthly analytics growth recharge new customers report cohorts trends cohorts billing month',
            ],
        ],
    ],

    // 10. Billing & Payment
    [
        'title'       => 'Billing & Payment',
        'exclude_reseller' => true,
        'icon'        => 'fas fa-coins',
        'color'       => 'amber',
        'active'      => ['tenant.finance*', 'tenant.collector*', 'tenant.accounts*', 'tenant.erp*'],
        'active_paths'=> ['admin/collector*', 'admin/finance*'],
        'permissions' => ['billing.catchup', 'billing.invoices', 'billing.collect', 'billing.collector_reports', 'billing.cash_handover', 'billing.wholesale', 'billing.gateways', 'billing.expenses', 'billing.ledger'],
        'keywords'    => 'billing collection accounts erp finance invoices bills receipts payments cash handover closing collector hub due wholesale gateway bkash nagad rocket sslcommerz income expense expenses ledger trial balance profit loss statement',
        'children'    => [
            [
                'title'      => 'Billing Catch-Up',
                'route'      => 'tenant.finance.billing-catchup',
                'active'     => ['tenant.finance.billing-catchup*'],
                'permission' => 'billing.catchup',
                'keywords'   => 'billing catch up catchup uninvoiced missed invoices auto billing generate cron recovery queue audit',
            ],
            [
                'title'              => 'Due Collection Hub',
                'route'              => 'tenant.collector.due-customers',
                'active'             => ['tenant.collector.due-customers*', 'tenant.collector.collect-page*'],
                'permission'         => 'billing.collect',
                'matrix_permissions' => ['billing.collect', 'billing.export'],
                'keywords'           => 'collector due customers field bill collection pos receipt cash receive',
            ],
            [
                'title'              => 'Due Invoices',
                'route'              => 'tenant.finance.invoices',
                'params'             => ['status' => 'due'],
                'active_mode'        => 'due_invoices',
                'permission'         => 'billing.invoices',
                'matrix_permissions' => ['billing.invoices', 'billing.invoices_create', 'billing.invoices_delete', 'billing.payments_approve'],
                'keywords'           => 'due invoices unpaid pending customer bills ledger',
            ],
            [
                'title'              => 'Paid Invoices',
                'route'              => 'tenant.finance.invoices',
                'params'             => ['status' => 'paid'],
                'active_mode'        => 'paid_invoices',
                'permission'         => 'billing.invoices',
                'matrix_permissions' => ['billing.invoices', 'billing.payments_approve', 'billing.export'],
                'keywords'           => 'paid invoices customer bills monthly billing ledger',
            ],
            [
                'title'      => 'Collector Collections',
                'route'      => 'tenant.finance.collector-collections',
                'active'     => ['tenant.finance.collector-collections*'],
                'permission' => 'billing.collector_reports',
                'keywords'   => 'collector collections report receipts payments money summary audit',
            ],
            [
                'title'              => 'Cash Handover',
                'route'              => 'tenant.finance.cash-handover',
                'fallback_route'     => 'tenant.collector.handover',
                'active'             => ['tenant.finance.cash-handover*', 'tenant.collector.handover*'],
                'permission'         => 'billing.cash_handover',
                'matrix_permissions' => ['billing.cash_handover', 'billing.handover_approve', 'billing.export'],
                'keywords'           => 'daily cash handover closing collector manager verification cash approval vault',
            ],
            [
                'title'      => 'Reseller Billing',
                'route'      => 'tenant.finance.wholesale-billing',
                'active'     => ['tenant.finance.wholesale-billing*'],
                'permission' => 'billing.wholesale',
                'keywords'   => 'reseller wholesale billing monthly bandwidth package invoices sub-isp billing',
            ],
            [
                'title'              => 'Gateway Payments',
                'route'              => 'tenant.finance.gateway-transactions',
                'active'             => ['tenant.finance.gateway-transactions*'],
                'permission'         => 'billing.gateways',
                'matrix_permissions' => ['billing.gateways', 'billing.gateways_manage', 'billing.export'],
                'keywords'           => 'online gateway transactions bkash nagad rocket sslcommerz shurjopay pgw logs payment gateway',
            ],
            [
                'title'              => 'Income & Expenses',
                'route'              => 'tenant.finance.expenses',
                'active'             => ['tenant.finance.expenses*'],
                'permission'         => 'billing.expenses',
                'matrix_permissions' => ['billing.expenses', 'billing.expenses_manage', 'billing.export'],
                'keywords'           => 'income expense accounts company operational office rent bandwidth cost bills voucher',
            ],
            [
                'title'              => 'Accounts & Ledger',
                'route'              => 'tenant.finance.ledger',
                'active'             => ['tenant.finance.ledger*'],
                'permission'         => 'billing.ledger',
                'matrix_permissions' => ['billing.ledger', 'billing.export'],
                'keywords'           => 'financial statements ledger trial balance cash book profit loss balance sheet accounts',
            ],
        ],
    ],

    // 11. Reports & Analytics
    [
        'title'       => 'Reports & Analytics',
        'exclude_reseller' => true,
        'icon'        => 'fas fa-chart-line',
        'color'       => 'rose',
        'active'      => ['tenant.reports*', 'tenant.analytics*', 'tenant.compliance*'],
        'permissions' => ['reports.revenue', 'reports.collection', 'reports.mrtg', 'reports.btrc', 'reports.inventory'],
        'keywords'    => 'reports analytics regulatory compliance monthly revenue growth arpu new connections churn collection due breakdown bandwidth mrtg peak graph btrc govt log server subscriber list equipment inventory fiber splitters stock',
        'children'    => [
            ['title' => 'Revenue & Growth',      'route' => 'tenant.reports.revenue',    'active' => ['tenant.reports.revenue*'],    'permission' => 'reports.revenue',    'matrix_permissions' => ['reports.revenue', 'reports.export'],    'keywords' => 'monthly revenue growth report arpu new connections churn rate sales growth sales revenue'],
            ['title' => 'Collection & Due',      'route' => 'tenant.reports.collection', 'active' => ['tenant.reports.collection*'], 'permission' => 'reports.collection', 'matrix_permissions' => ['reports.collection', 'reports.export'], 'keywords' => 'collection due breakdown zone collector package wise collection unpaid due report'],
            ['title' => 'Bandwidth & MRTG',      'route' => 'tenant.reports.mrtg',       'active' => ['tenant.reports.mrtg*'],       'permission' => 'reports.mrtg',       'matrix_permissions' => ['reports.mrtg', 'reports.export'],       'keywords' => 'bandwidth mrtg peak graph total upstream consumption peak hours traffic analysis graph usage'],
            ['title' => 'BTRC Compliance',       'route' => 'tenant.reports.btrc',       'active' => ['tenant.reports.btrc*'],       'permission' => 'reports.btrc',       'matrix_permissions' => ['reports.btrc', 'reports.export'],       'keywords' => 'btrc regulatory compliance log subscriber list log server govt compliance audit regulatory'],
            ['title' => 'Equipment & Inventory', 'route' => 'tenant.reports.inventory',  'active' => ['tenant.reports.inventory*'],  'permission' => 'reports.inventory',  'matrix_permissions' => ['reports.inventory', 'reports.export'],  'keywords' => 'equipment inventory report fiber drum splitters onus patch cords stock hardware stock'],
        ],
    ],

    // 12. Helpdesk & Support
    [
        'title'       => 'Helpdesk & Support',
        'exclude_reseller' => true,
        'icon'        => 'fas fa-headset',
        'color'       => 'blue',
        'active'      => ['tenant.tickets*', 'tenant.helpdesk*', 'tenant.support*'],
        'permissions' => ['support.tickets', 'support.tickets_create', 'support.tickets_manage', 'support.field_jobs', 'support.installations', 'support.escalations', 'support.sla'],
        'keywords'    => 'helpdesk support noc tickets ticketing complaints slow internet line disconnections fiber splicing onu replacement home visits field jobs new installation cable pulling reseller escalations sla performance analytics response resolution',
        'children'    => [
            ['title' => 'Support Tickets', 'route' => 'tenant.tickets.index',         'active' => ['tenant.tickets.index', 'tenant.tickets.show', 'tenant.tickets.create'], 'permissions' => ['support.tickets', 'support.tickets_create', 'support.tickets_manage'], 'matrix_permissions' => ['support.tickets', 'support.tickets_create', 'support.tickets_manage'], 'keywords' => 'all support tickets customer complaints slow internet line disconnections open closed pending'],
            ['title' => 'Field Jobs',      'route' => 'tenant.tickets.field-jobs',    'active' => ['tenant.tickets.field-jobs*'],                                             'permission'  => 'support.field_jobs',    'matrix_permissions' => ['support.field_jobs', 'support.delete'],    'keywords' => 'assigned field jobs technician fiber splicing onu replacement home visits roster dispatch'],
            ['title' => 'Installations',   'route' => 'tenant.tickets.installations', 'active' => ['tenant.tickets.installations*'],                                          'permission'  => 'support.installations', 'matrix_permissions' => ['support.installations', 'support.delete'], 'keywords' => 'new installation tasks pending physical connections cable pulling subscriber setup line active'],
            ['title' => 'Escalations',     'route' => 'tenant.tickets.escalations',   'active' => ['tenant.tickets.escalations*'],                                            'permission'  => 'support.escalations',   'matrix_permissions' => ['support.escalations', 'support.delete'],   'keywords' => 'reseller escalations complex technical issues escalated by sub-isps franchise partner support'],
            ['title' => 'SLA & Analytics', 'route' => 'tenant.tickets.sla-analytics', 'active' => ['tenant.tickets.sla-analytics*'],                                          'permission'  => 'support.sla',           'keywords' => 'sla performance analytics average response time ticket resolution rate engineer score kpi'],
        ],
    ],

    // 13. Settings & Admin
    [
        'title'       => 'Settings & Admin',
        'exclude_reseller' => true,
        'icon'        => 'fas fa-gear',
        'color'       => 'slate',
        'active'      => ['tenant.settings.profile*', 'tenant.settings.sms*', 'tenant.settings.payment-gateways*', 'tenant.settings.automation*', 'tenant.settings.backup*'],
        'permissions' => ['settings.profile', 'settings.sms_gateway', 'settings.automation', 'settings.backup', 'billing.gateways'],
        'keywords'    => 'system settings administration company profile sms whatsapp gateway automation auto-cut backup maintenance',
        'children'    => [
            ['title' => 'Company Profile',     'route' => 'tenant.settings.profile',          'active' => ['tenant.settings.profile*'],          'permission' => 'settings.profile',     'matrix_permissions' => ['settings.profile', 'settings.profile_edit'], 'keywords' => 'isp company profile company name logo trade license contact info branding'],
            ['title' => 'SMS & Notifications', 'route' => 'tenant.settings.sms-gateway',      'active' => ['tenant.settings.sms*'],              'permission' => 'settings.sms_gateway', 'matrix_permissions' => ['settings.sms_gateway', 'settings.sms_manage'], 'keywords' => 'sms whatsapp gateway bulk sms configuration payment expiry templates notifications'],
            ['title' => 'Payment Gateways',    'route' => 'tenant.settings.payment-gateways', 'active' => ['tenant.settings.payment-gateways*'], 'permission' => 'billing.gateways',     'matrix_permissions' => ['billing.gateways', 'billing.gateways_manage'], 'keywords' => 'payment gateways bkash nagad rocket merchant api bangla qr bank transfer gateway pgw'],
            ['title' => 'Automation Rules',    'route' => 'tenant.settings.automation',       'active' => ['tenant.settings.automation*'],       'permission' => 'settings.automation',  'matrix_permissions' => ['settings.automation', 'settings.automation_manage'], 'keywords' => 'automation auto-cut rules auto suspend non-paid users grace days setting cron billing'],
            ['title' => 'Backup & Restore',    'route' => 'tenant.settings.backup',           'active' => ['tenant.settings.backup*'],           'permission' => 'settings.backup',      'matrix_permissions' => ['settings.backup', 'settings.backup_manage'], 'keywords' => 'system backup maintenance automated cloud local db database restore snapshot'],
        ],
    ],

    // 14. User & Access Control (Separated Canonical Pages: Permissions, Roles, Role-Permission Assignment, Users)
    [
        'title'       => 'User & Access Control',
        'exclude_reseller' => true,
        'icon'        => 'fas fa-user-shield',
        'color'       => 'slate',
        'active'      => ['tenant.settings.permissions*', 'tenant.settings.rbac*', 'tenant.settings.audit*', 'tenant.users*'],
        'permissions' => ['settings.rbac', 'settings.permissions_view', 'settings.permissions_manage', 'settings.roles_view', 'settings.roles_manage', 'settings.assignments_manage', 'users.view', 'users.create', 'users.edit', 'users.delete', 'settings.audit_logs', 'settings.audit_manage'],
        'keywords'    => 'user access management security roles permissions assignment users list staff members audit trail activity logs telemetry',
        'children'    => [
            ['title' => 'Permissions',                'route' => 'tenant.settings.permissions',      'active' => ['tenant.settings.permissions*'],                      'permissions' => ['settings.rbac', 'settings.permissions_view', 'settings.permissions_manage'], 'matrix_permissions' => ['settings.rbac', 'settings.permissions_view', 'settings.permissions_manage'], 'keywords' => 'permissions catalog directory modules keys capabilities acl'],
            ['title' => 'Roles',                      'route' => 'tenant.settings.rbac',             'active' => ['tenant.settings.rbac', 'tenant.settings.rbac.show'], 'permissions' => ['settings.rbac', 'settings.roles_view', 'settings.roles_manage'],             'matrix_permissions' => ['settings.roles_view', 'settings.roles_manage'],                              'keywords' => 'role based access control rbac roles management status clone'],
            ['title' => 'Role-Permission Assignment', 'route' => 'tenant.settings.rbac.assignments', 'active' => ['tenant.settings.rbac.assignments*'],                 'permissions' => ['settings.rbac', 'settings.assignments_manage'],                              'matrix_permissions' => ['settings.assignments_manage'],                                                'keywords' => 'assign revoke role permissions matrix acl checkbox'],
            ['title' => 'Users',                      'route' => 'tenant.users.index',               'active' => ['tenant.users*'],                                     'permissions' => ['settings.rbac', 'users.view', 'users.create', 'users.edit', 'users.delete'], 'matrix_permissions' => ['users.view', 'users.create', 'users.edit', 'users.delete'],                  'keywords' => 'users list login accounts passwords role assignment status'],
            ['title' => 'Activity & Audit Trail',     'route' => 'tenant.settings.audit-logs',       'active' => ['tenant.settings.audit*'],                            'permissions' => ['settings.audit_logs', 'settings.audit_manage'],                              'matrix_permissions' => ['settings.audit_logs', 'settings.audit_manage'],                              'keywords' => 'activity audit trail full audit logs admin staff actions security login logs telemetry'],
        ],
    ],

    // =========================================================================
    // Sub-ISP Reseller and Reseller Collector Menus (Unified Config)
    // =========================================================================
    array (
      'title' => 'Dashboard',
      'route' => 'reseller.dashboard',
      'active' =>
      array (
        0 => 'reseller.dashboard*',
      ),
      'icon' => 'fas fa-chart-pie',
      'color' => 'purple',
      'roles' =>
      array (
        0 => 'reseller_admin',
        1 => 'reseller_owner',
        2 => 'reseller_manager',
        3 => 'reseller_collector',
        4 => 'reseller_technician',
        5 => 'admin',
        6 => 'manager',
        7 => 'collector',
        8 => 'technician',
      ),
      'keywords' => 'dashboard home overview metrics analytics',
      'reseller_only' => true,
      'reseller_collector_only' => false,
    ),
    array (
      'title' => 'Customers & CRM',
      'icon' => 'fas fa-users-line',
      'color' => 'cyan',
      'active' =>
      array (
        0 => 'reseller.customers*',
      ),
      'roles' =>
      array (
        0 => 'reseller_admin',
        1 => 'reseller_owner',
        2 => 'reseller_manager',
        3 => 'reseller_collector',
        4 => 'reseller_technician',
        5 => 'admin',
        6 => 'manager',
        7 => 'collector',
        8 => 'technician',
      ),
      'keywords' => 'customers crm subscribers retail users pppoe online sessions expired due zones areas disconnected master database onboard new create add',
      'children' =>
      array (
        0 =>
        array (
          'title' => 'Coverage Zones',
          'route' => 'reseller.customers.zones',
          'active' =>
          array (
            0 => 'reseller.customers.zones*',
          ),
          'roles' =>
          array (
            0 => 'reseller_admin',
            1 => 'reseller_owner',
            2 => 'reseller_manager',
            3 => 'admin',
            4 => 'manager',
          ),
          'keywords' => 'customer zones areas division district thana pop zone area mapping coverage location territory',
        ),
        1 =>
        array (
          'title' => 'All Customers',
          'route' => 'reseller.customers.index',
          'active' =>
          array (
            0 => 'reseller.customers.index',
            1 => 'reseller.customers.create',
            2 => 'reseller.customers.edit',
            3 => 'reseller.customers.show',
          ),
          'exclude_routes' =>
          array (
            0 => 'reseller.customers.expired*',
            1 => 'reseller.customers.due*',
            2 => 'reseller.customers.online*',
            3 => 'reseller.customers.disconnected*',
            4 => 'reseller.customers.zones*',
            5 => 'reseller.customers.bulk-payments*',
            6 => 'reseller.customers.monthly-analytics*',
          ),
          'require_no_status' => true,
          'require_no_params' =>
          array (
            0 => 'online_status',
          ),
          'keywords' => 'all customers master database direct reseller subscribers list clients onboard create add',
        ),
        2 =>
        array (
          'title' => 'Online Sessions',
          'route' => 'reseller.customers.online',
          'fallback_route' => 'reseller.customers.index',
          'fallback_params' =>
          array (
            'online_status' => 'online',
          ),
          'params_match' =>
          array (
            'online_status' => 'online',
          ),
          'active' =>
          array (
            0 => 'reseller.customers.online*',
            1 => 'reseller.customers.index',
          ),
          'keywords' => 'online pppoe live active sessions uptime ip allocation nas radius',
        ),
        3 =>
        array (
          'title' => 'Expired Customers',
          'route' => 'reseller.customers.expired',
          'fallback_route' => 'reseller.customers.index',
          'fallback_params' =>
          array (
            'status' => 'expired',
          ),
          'active' =>
          array (
            0 => 'reseller.customers.expired*',
          ),
          'status_in' =>
          array (
            0 => 'expired',
          ),
          'active_color' => 'rose',
          'keywords' => 'expired subscribers customers list overdue validity à¦®à§‡à¦¯à¦¼à¦¾à¦¦ à¦‰à¦¤à§à¦¤à§€à¦°à§à¦£ à¦à¦•à§à¦¸à¦ªà¦¾à¦¯à¦¼à¦¾à¦°',
        ),
        4 =>
        array (
          'title' => 'Due Customers',
          'roles' =>
          array (
            0 => 'reseller_admin',
            1 => 'reseller_owner',
            2 => 'reseller_manager',
            3 => 'reseller_collector',
            4 => 'admin',
            5 => 'manager',
            6 => 'collector',
          ),
          'route' => 'reseller.customers.due',
          'fallback_route' => 'reseller.customers.index',
          'fallback_params' =>
          array (
            'status' => 'due',
          ),
          'active' =>
          array (
            0 => 'reseller.customers.due*',
          ),
          'status_in' =>
          array (
            0 => 'due',
          ),
          'active_color' => 'amber',
          'keywords' => 'due overdue billing suspended unpaid customers à¦¬à¦•à§‡à§Ÿà¦¾',
        ),
        5 =>
        array (
          'title' => 'Disconnected',
          'route' => 'reseller.customers.disconnected',
          'fallback_route' => 'reseller.customers.index',
          'fallback_params' =>
          array (
            'status' => 'disconnected',
          ),
          'active' =>
          array (
            0 => 'reseller.customers.disconnected*',
            1 => 'reseller.customers.expired-60*',
          ),
          'status_in' =>
          array (
            0 => 'disconnected',
            1 => 'expired_60',
          ),
          'active_color' => 'rose',
          'keywords' => 'disconnected churned closed users left equipment return onu return status inactive à¦¬à¦¨à§à¦§ à¦¡à¦¿à¦¸à¦•à¦¾à¦¨à§‡à¦•à§à¦Ÿ à§¬à§¦ à¦¦à¦¿à¦¨',
        ),
        6 =>
        array (
          'title' => 'Bulk Payments',
          'roles' =>
          array (
            0 => 'reseller_admin',
            1 => 'reseller_owner',
            2 => 'reseller_manager',
            3 => 'admin',
            4 => 'manager',
          ),
          'route' => 'reseller.customers.bulk-payments',
          'active' =>
          array (
            0 => 'reseller.customers.bulk-payments*',
          ),
          'keywords' => 'bulk payments batch bill receive pay reseller commission dues',
        ),
        7 =>
        array (
          'title' => 'Monthly Analytics',
          'route' => 'reseller.customers.monthly-analytics',
          'roles' =>
          array (
            0 => 'reseller_admin',
            1 => 'reseller_owner',
            2 => 'reseller_manager',
            3 => 'admin',
            4 => 'manager',
          ),
          'active' =>
          array (
            0 => 'reseller.customers.monthly-analytics*',
          ),
          'keywords' => 'monthly analytics growth recharge new customers report cohorts trends cohorts billing month',
        ),
      ),
      'reseller_only' => true,
      'reseller_collector_only' => false,
    ),
    array (
      'title' => 'Billing & Payment',
      'icon' => 'fas fa-coins',
      'color' => 'amber',
      'active' =>
      array (
        0 => 'reseller.customer-invoices*',
        1 => 'reseller.collections*',
        2 => 'reseller.invoices*',
        3 => 'reseller.finance.cash-handover*',
        4 => 'reseller.finance.gateway-transactions*',
        5 => 'reseller.finance.expenses*',
        6 => 'reseller.finance.ledger*',
      ),
      'roles' =>
      array (
        0 => 'reseller_admin',
        1 => 'reseller_owner',
        2 => 'reseller_manager',
        3 => 'admin',
        4 => 'manager',
      ),
      'keywords' => 'billing invoices payments collections wholesale',
      'children' =>
      array (
        0 =>
        array (
          'title' => 'Due Invoices',
          'route' => 'reseller.customer-invoices.index',
          'params' =>
          array (
            'status' => 'due',
          ),
          'active' =>
          array (
            0 => 'reseller.customer-invoices.index',
          ),
          'not_status_in' =>
          array (
            0 => 'paid',
          ),
          'keywords' => 'due unpaid overdue partial customer invoices',
        ),
        1 =>
        array (
          'title' => 'Paid Invoices',
          'route' => 'reseller.customer-invoices.index',
          'params' =>
          array (
            'status' => 'paid',
          ),
          'params_match' =>
          array (
            'status' => 'paid',
          ),
          'active' =>
          array (
            0 => 'reseller.customer-invoices.index',
          ),
          'keywords' => 'paid settled customer invoices receipts',
        ),
        2 =>
        array (
          'title' => 'Collector Collections',
          'route' => 'reseller.collections.index',
          'active' =>
          array (
            0 => 'reseller.collections*',
          ),
        ),
        3 =>
        array (
          'title' => 'Cash Handover',
          'route' => 'reseller.finance.cash-handover',
          'active' =>
          array (
            0 => 'reseller.finance.cash-handover*',
          ),
        ),
        4 =>
        array (
          'title' => 'Wholesale Invoices',
          'route' => 'reseller.invoices.index',
          'active' =>
          array (
            0 => 'reseller.invoices*',
          ),
        ),
        5 =>
        array (
          'title' => 'Gateway Payments',
          'route' => 'reseller.finance.gateway-transactions',
          'active' =>
          array (
            0 => 'reseller.finance.gateway-transactions*',
          ),
        ),
        6 =>
        array (
          'title' => 'Income & Expenses',
          'route' => 'reseller.finance.expenses',
          'active' =>
          array (
            0 => 'reseller.finance.expenses*',
          ),
        ),
        7 =>
        array (
          'title' => 'Accounts & Ledger',
          'route' => 'reseller.finance.ledger',
          'active' =>
          array (
            0 => 'reseller.finance.ledger*',
          ),
        ),
      ),
      'reseller_only' => true,
      'reseller_collector_only' => false,
    ),
    array (
      'title' => 'Collections',
      'route' => 'reseller.collections.index',
      'active' =>
      array (
        0 => 'reseller.collections*',
      ),
      'icon' => 'fas fa-receipt',
      'color' => 'blue',
      'roles' =>
      array (
        0 => 'reseller_collector',
        1 => 'collector',
      ),
      'reseller_only' => true,
      'reseller_collector_only' => false,
    ),
    array (
      'title' => 'Cash Handover',
      'route' => 'reseller.finance.cash-handover',
      'active' =>
      array (
        0 => 'reseller.finance.cash-handover*',
      ),
      'icon' => 'fas fa-vault',
      'color' => 'amber',
      'roles' =>
      array (
        0 => 'reseller_collector',
        1 => 'collector',
      ),
      'reseller_only' => true,
      'reseller_collector_only' => false,
    ),
    array (
      'title' => 'Wallet & Balance',
      'icon' => 'fas fa-wallet',
      'color' => 'emerald',
      'active' =>
      array (
        0 => 'reseller.recharge*',
        1 => 'reseller.ledger*',
      ),
      'roles' =>
      array (
        0 => 'reseller_admin',
        1 => 'reseller_owner',
        2 => 'reseller_manager',
        3 => 'admin',
        4 => 'manager',
      ),
      'children' =>
      array (
        0 =>
        array (
          'title' => 'Balance Recharge',
          'route' => 'reseller.recharge.index',
          'active' =>
          array (
            0 => 'reseller.recharge*',
          ),
        ),
        1 =>
        array (
          'title' => 'Balance Deductions',
          'route' => 'reseller.ledger.index',
          'params' =>
          array (
            'type' => 'DEBIT',
          ),
          'active' =>
          array (
            0 => 'reseller.ledger*',
          ),
          'params_match' =>
          array (
            'type' => 'DEBIT',
          ),
        ),
        2 =>
        array (
          'title' => 'Transaction Ledger',
          'route' => 'reseller.ledger.index',
          'active' =>
          array (
            0 => 'reseller.ledger*',
          ),
          'exclude_params' =>
          array (
            'type' => 'DEBIT',
          ),
        ),
      ),
      'reseller_only' => true,
      'reseller_collector_only' => false,
    ),
    array (
      'title' => 'Packages & Rates',
      'icon' => 'fas fa-boxes-stacked',
      'color' => 'cyan',
      'active' =>
      array (
        0 => 'reseller.packages*',
        1 => 'reseller.margins*',
      ),
      'roles' =>
      array (
        0 => 'reseller_admin',
        1 => 'reseller_owner',
        2 => 'reseller_manager',
        3 => 'admin',
        4 => 'manager',
      ),
      'children' =>
      array (
        0 =>
        array (
          'title' => 'Available Packages',
          'route' => 'reseller.packages.index',
          'active' =>
          array (
            0 => 'reseller.packages*',
          ),
          'roles' =>
          array (
            0 => 'reseller_admin',
            1 => 'reseller_owner',
            2 => 'reseller_manager',
            3 => 'admin',
            4 => 'manager',
          ),
        ),
        1 =>
        array (
          'title' => 'Margin & Profit Rates',
          'route' => 'reseller.margins.index',
          'active' =>
          array (
            0 => 'reseller.margins*',
          ),
          'roles' =>
          array (
            0 => 'reseller_admin',
            1 => 'reseller_owner',
            2 => 'admin',
          ),
        ),
      ),
      'reseller_only' => true,
      'reseller_collector_only' => false,
    ),
    array (
      'title' => 'Staff & Team',
      'icon' => 'fas fa-users-gear',
      'color' => 'cyan',
      'active' =>
      array (
        0 => 'reseller.staff*',
      ),
      'roles' =>
      array (
        0 => 'reseller_admin',
        1 => 'reseller_owner',
        2 => 'reseller_manager',
        3 => 'admin',
        4 => 'manager',
      ),
      'children' =>
      array (
        0 =>
        array (
          'title' => 'Staff Directory',
          'route' => 'reseller.staff.index',
          'active' =>
          array (
            0 => 'reseller.staff*',
          ),
        ),
      ),
      'reseller_only' => true,
      'reseller_collector_only' => false,
    ),
    array (
      'title' => 'Bandwidth Usage',
      'route' => 'reseller.bandwidth.index',
      'active' =>
      array (
        0 => 'reseller.bandwidth*',
      ),
      'icon' => 'fas fa-chart-line',
      'color' => 'purple',
      'roles' =>
      array (
        0 => 'reseller_admin',
        1 => 'reseller_owner',
        2 => 'reseller_manager',
        3 => 'reseller_technician',
        4 => 'admin',
        5 => 'manager',
        6 => 'technician',
      ),
      'reseller_only' => true,
      'reseller_collector_only' => false,
    ),
    array (
      'title' => 'Support & Tickets',
      'route' => 'reseller.tickets.index',
      'active' =>
      array (
        0 => 'reseller.tickets*',
      ),
      'icon' => 'fas fa-headset',
      'color' => 'purple',
      'roles' =>
      array (
        0 => 'reseller_admin',
        1 => 'reseller_owner',
        2 => 'reseller_manager',
        3 => 'reseller_collector',
        4 => 'reseller_technician',
        5 => 'admin',
        6 => 'manager',
        7 => 'collector',
        8 => 'technician',
      ),
      'reseller_only' => true,
      'reseller_collector_only' => false,
    ),
    array (
      'title' => 'My Profile',
      'route' => 'reseller.profile',
      'active' =>
      array (
        0 => 'reseller.profile*',
      ),
      'icon' => 'fas fa-id-card',
      'color' => 'purple',
      'roles' =>
      array (
        0 => 'reseller_admin',
        1 => 'reseller_owner',
        2 => 'reseller_manager',
        3 => 'reseller_collector',
        4 => 'reseller_technician',
        5 => 'admin',
        6 => 'manager',
        7 => 'collector',
        8 => 'technician',
      ),
      'reseller_only' => true,
      'reseller_collector_only' => false,
    ),
    array (
      'title' => 'Dashboard',
      'route' => 'reseller.dashboard',
      'active' =>
      array (
        0 => 'reseller.dashboard',
      ),
      'icon' => 'fas fa-chart-pie',
      'color' => 'cyan',
      'reseller_only' => true,
      'reseller_collector_only' => true,
    ),
    array (
      'title' => 'Assigned Customers',
      'route' => 'reseller.customers.index',
      'active' =>
      array (
        0 => 'reseller.customers.index',
        1 => 'reseller.customers.show',
      ),
      'not_status_in' =>
      array (
        0 => 'due',
      ),
      'icon' => 'fas fa-users',
      'color' => 'cyan',
      'reseller_only' => true,
      'reseller_collector_only' => true,
    ),
    array (
      'title' => 'Due Customers',
      'route' => 'reseller.customers.index',
      'active' =>
      array (
        0 => 'reseller.customers.index',
      ),
      'params' =>
      array (
        'status' => 'due',
      ),
      'params_match' =>
      array (
        'status' => 'due',
      ),
      'icon' => 'fas fa-file-invoice-dollar',
      'color' => 'amber',
      'reseller_only' => true,
      'reseller_collector_only' => true,
    ),
    array (
      'title' => 'My Collections',
      'route' => 'reseller.collections.index',
      'active' =>
      array (
        0 => 'reseller.collections*',
      ),
      'icon' => 'fas fa-receipt',
      'color' => 'emerald',
      'reseller_only' => true,
      'reseller_collector_only' => true,
    ),
    array (
      'title' => 'Cash Handover',
      'route' => 'reseller.finance.cash-handover',
      'active' =>
      array (
        0 => 'reseller.finance.cash-handover*',
      ),
      'icon' => 'fas fa-vault',
      'color' => 'amber',
      'reseller_only' => true,
      'reseller_collector_only' => true,
    ),
    array (
      'title' => 'Support & Tickets',
      'route' => 'reseller.tickets.index',
      'active' =>
      array (
        0 => 'reseller.tickets*',
      ),
      'icon' => 'fas fa-headset',
      'color' => 'cyan',
      'reseller_only' => true,
      'reseller_collector_only' => true,
    ),
    array (
      'title' => 'My Profile',
      'route' => 'reseller.profile',
      'active' =>
      array (
        0 => 'reseller.profile*',
      ),
      'icon' => 'fas fa-id-card',
      'color' => 'cyan',
      'reseller_only' => true,
      'reseller_collector_only' => true,
    ),
];
