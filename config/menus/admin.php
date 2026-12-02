<?php

/**
 * Sidebar Navigation Configuration: Master Admin / Owner / Dynamic RBAC Menu Tree
 * Applies to: owner, super_admin, isp_admin, and custom TenantRole staff (filtered by *.access permissions)
 */

return array (
  0 =>
  array (
    'title' => 'Dashboard',
    'route' => 'tenant.dashboard',
    'active' =>
    array (
      0 => 'tenant.dashboard*',
    ),
    'icon' => 'fas fa-house-chimney',
    'color' => 'blue',
    'matrix_permissions' =>
    array (
      0 => 'dashboard.access',
      1 => 'dashboard.view',
      2 => 'dashboard.analytics',
    ),
    'keywords' => 'dashboard admin',
    'permission' => 'dashboard.access',
  ),
  1 =>
  array (
    'title' => 'My Subscription',
    'icon' => 'fas fa-file-invoice-dollar',
    'color' => 'blue',
    'active' =>
    array (
      0 => 'tenant.billing*',
    ),
    'permissions' =>
    array (
      0 => 'subscription.access',
      1 => 'subscription.invoices_access',
      2 => 'subscription.payments_access',
    ),
    'keywords' => 'billing subscription invoices payments packages renewal license plan overview my subscription',
    'children' =>
    array (
      0 =>
      array (
        'title' => 'Plan Overview',
        'route' => 'tenant.billing.dashboard',
        'active' =>
        array (
          0 => 'tenant.billing.dashboard',
        ),
        'matrix_permissions' =>
        array (
          0 => 'subscription.access',
          1 => 'subscription.view',
          2 => 'subscription.pay',
        ),
        'keywords' => 'subscription status plan details expiry renewal overview license',
        'permission' => 'subscription.access',
      ),
      1 =>
      array (
        'title' => 'Invoices',
        'route' => 'tenant.billing.invoices',
        'active' =>
        array (
          0 => 'tenant.billing.invoices*',
          1 => 'tenant.billing.invoice.show*',
        ),
        'permission' => 'subscription.invoices_access',
        'matrix_permissions' =>
        array (
          0 => 'subscription.invoices_access',
          1 => 'subscription.invoices',
          2 => 'subscription.export',
        ),
        'keywords' => 'invoices bills receipts dues subscription bill software',
      ),
      2 =>
      array (
        'title' => 'Payment History',
        'route' => 'tenant.billing.payments',
        'active' =>
        array (
          0 => 'tenant.billing.payments*',
        ),
        'permission' => 'subscription.payments_access',
        'matrix_permissions' =>
        array (
          0 => 'subscription.payments_access',
          1 => 'subscription.payments',
          2 => 'subscription.export',
        ),
        'keywords' => 'payment history settlements transaction trx bkash nagad receipts',
      ),
    ),
  ),
  2 =>
  array (
    'title' => 'Upstream Bandwidth',
    'icon' => 'fas fa-tower-broadcast',
    'color' => 'blue',
    'active' =>
    array (
      0 => 'tenant.upstream*',
    ),
    'permissions' =>
    array (
      0 => 'upstream.access',
      1 => 'upstream.invoices_access',
      2 => 'upstream.payments_access',
    ),
    'keywords' => 'upstream bandwidth carrier iig itc nttn bdix capacity bills payment vouchers transmission',
    'children' =>
    array (
      0 =>
      array (
        'title' => 'Carriers & Links',
        'route' => 'tenant.upstream.index',
        'active' =>
        array (
          0 => 'tenant.upstream.index',
        ),
        'matrix_permissions' =>
        array (
          0 => 'upstream.access',
          1 => 'upstream.view',
          2 => 'upstream.create',
          3 => 'upstream.edit',
          4 => 'upstream.delete',
          5 => 'upstream.manage',
        ),
        'keywords' => 'upstream carriers links capacity iig itc nttn bdix cdn accounting',
        'permission' => 'upstream.access',
      ),
      1 =>
      array (
        'title' => 'Carrier Bills',
        'route' => 'tenant.upstream.invoices',
        'active' =>
        array (
          0 => 'tenant.upstream.invoices*',
        ),
        'permission' => 'upstream.invoices_access',
        'matrix_permissions' =>
        array (
          0 => 'upstream.invoices_access',
          1 => 'upstream.invoices',
          2 => 'upstream.invoices_create',
          3 => 'upstream.invoices_delete',
        ),
        'keywords' => 'carrier invoices bills monthly dues transmission nttn',
      ),
      2 =>
      array (
        'title' => 'Payment Vouchers',
        'route' => 'tenant.upstream.payments',
        'active' =>
        array (
          0 => 'tenant.upstream.payments*',
          1 => 'tenant.upstream.payment.voucher*',
        ),
        'permission' => 'upstream.payments_access',
        'matrix_permissions' =>
        array (
          0 => 'upstream.payments_access',
          1 => 'upstream.payments',
          2 => 'upstream.payments_create',
          3 => 'upstream.payments_delete',
        ),
        'keywords' => 'payment vouchers disbursements settlements bank transfer cheque rtgs receipts',
      ),
    ),
  ),
  3 =>
  array (
    'title' => 'Network & Infra',
    'icon' => 'fas fa-network-wired',
    'color' => 'blue',
    'active' =>
    array (
      0 => 'tenant.network*',
    ),
    'permissions' =>
    array (
      0 => 'network.routers_access',
      1 => 'network.radius_access',
      2 => 'network.packages_access',
      3 => 'network.olt_access',
      4 => 'network.onu_access',
      5 => 'network.ip_pools_access',
      6 => 'network.queues_access',
      7 => 'network.vlans_access',
      8 => 'network.map_access',
    ),
    'keywords' => 'network mikrotik olt onu ont ip pools vlans map queues radius packages',
    'children' =>
    array (
      0 =>
      array (
        'title' => 'MikroTik Routers',
        'route' => 'tenant.network.mikrotik',
        'active' =>
        array (
          0 => 'tenant.network.mikrotik*',
        ),
        'permission' => 'network.routers_access',
        'matrix_permissions' =>
        array (
          0 => 'network.routers_access',
          1 => 'network.routers',
          2 => 'network.routers_create',
          3 => 'network.routers_edit',
          4 => 'network.routers_configure',
          5 => 'network.routers_delete',
          6 => 'network.routers_reboot',
          7 => 'network.routers_export',
        ),
        'keywords' => 'mikrotik routers gateway ros rb pppoe queues',
      ),
      1 =>
      array (
        'title' => 'NAS & RADIUS',
        'route' => 'tenant.network.nas',
        'active' =>
        array (
          0 => 'tenant.network.nas*',
        ),
        'permission' => 'network.radius_access',
        'matrix_permissions' =>
        array (
          0 => 'network.radius_access',
          1 => 'network.radius',
          2 => 'network.radius_create',
          3 => 'network.radius_edit',
          4 => 'network.radius_configure',
          5 => 'network.radius_delete',
          6 => 'network.radius_export',
          7 => 'network.radius_diagnose',
        ),
        'keywords' => 'nas network access servers radius aaa coa bras gateway',
      ),
      2 =>
      array (
        'title' => 'Internet Packages',
        'route' => 'tenant.network.packages',
        'active' =>
        array (
          0 => 'tenant.network.packages*',
        ),
        'permission' => 'network.packages_access',
        'matrix_permissions' =>
        array (
          0 => 'network.packages_access',
          1 => 'network.packages',
          2 => 'network.packages_create',
          3 => 'network.packages_edit',
          4 => 'network.packages_configure',
          5 => 'network.packages_delete',
        ),
        'keywords' => 'packages internet plans bandwidth pppoe speed rate price',
      ),
      3 =>
      array (
        'title' => 'OLT Devices',
        'route' => 'tenant.network.olt',
        'active' =>
        array (
          0 => 'tenant.network.olt*',
        ),
        'permission' => 'network.olt_access',
        'matrix_permissions' =>
        array (
          0 => 'network.olt_access',
          1 => 'network.olts_onus',
          2 => 'network.olt_create',
          3 => 'network.olt_edit',
          4 => 'network.olt_configure',
          5 => 'network.olt_delete',
          6 => 'network.olt_reboot',
        ),
        'keywords' => 'olt devices optical gpon epon bdcom zte huawei',
      ),
      4 =>
      array (
        'title' => 'ONU / ONT',
        'route' => 'tenant.network.onu',
        'active' =>
        array (
          0 => 'tenant.network.onu*',
        ),
        'matrix_permissions' =>
        array (
          0 => 'network.onu_access',
          1 => 'network.onu_view',
          2 => 'network.olts_onus',
          3 => 'network.onu_edit',
          4 => 'network.onu_configure',
          5 => 'network.onu_delete',
          6 => 'network.onu_reboot',
        ),
        'keywords' => 'onu ont terminals signal optical dbm client',
        'permission' => 'network.onu_access',
      ),
      5 =>
      array (
        'title' => 'IP Pools',
        'route' => 'tenant.network.ip-pools',
        'active' =>
        array (
          0 => 'tenant.network.ip-pools*',
        ),
        'permission' => 'network.ip_pools_access',
        'matrix_permissions' =>
        array (
          0 => 'network.ip_pools_access',
          1 => 'network.ip_pools',
          2 => 'network.ip_pools_create',
          3 => 'network.ip_pools_edit',
          4 => 'network.ip_pools_configure',
          5 => 'network.ip_pools_delete',
        ),
        'keywords' => 'ip pools subnets ipv4 ipv6 cgnat dhcp',
      ),
      6 =>
      array (
        'title' => 'Simple Queues',
        'route' => 'tenant.network.queues',
        'active' =>
        array (
          0 => 'tenant.network.queues*',
        ),
        'permission' => 'network.queues_access',
        'matrix_permissions' =>
        array (
          0 => 'network.queues_access',
          1 => 'network.queues',
          2 => 'network.queues_create',
          3 => 'network.queues_edit',
          4 => 'network.queues_configure',
          5 => 'network.queues_delete',
        ),
        'keywords' => 'simple queues bandwidth qos rate limit mikrotik iig bdix',
      ),
      7 =>
      array (
        'title' => 'VLANs',
        'route' => 'tenant.network.vlans',
        'active' =>
        array (
          0 => 'tenant.network.vlans*',
        ),
        'permission' => 'network.vlans_access',
        'matrix_permissions' =>
        array (
          0 => 'network.vlans_access',
          1 => 'network.vlans',
          2 => 'network.vlans_create',
          3 => 'network.vlans_edit',
          4 => 'network.vlans_configure',
          5 => 'network.vlans_delete',
        ),
        'keywords' => 'vlans 802.1q trunk access qinq broadcast',
      ),
      8 =>
      array (
        'title' => 'Network Map',
        'route' => 'tenant.network.map',
        'active' =>
        array (
          0 => 'tenant.network.map*',
        ),
        'permission' => 'network.map_access',
        'matrix_permissions' =>
        array (
          0 => 'network.map_access',
          1 => 'network.map',
        ),
        'keywords' => 'network map topology gis fiber pop location',
      ),
    ),
  ),
  4 =>
  array (
    'title' => 'Reseller Partners',
    'icon' => 'fas fa-handshake',
    'color' => 'cyan',
    'active' =>
    array (
      0 => 'tenant.resellers.index*',
      1 => 'tenant.resellers.show*',
      2 => 'tenant.resellers.import*',
      3 => 'tenant.resellers.margins*',
      4 => 'tenant.resellers.subscriptions*',
    ),
    'permissions' =>
    array (
      0 => 'resellers.access',
      1 => 'resellers.import_access',
      2 => 'resellers.subscriptions_access',
    ),
    'keywords' => 'reseller partners directory sub-isps franchise add packages margins subscriptions licenses import excel',
    'children' =>
    array (
      0 =>
      array (
        'title' => 'Partner Directory',
        'route' => 'tenant.resellers.index',
        'active' =>
        array (
          0 => 'tenant.resellers.index*',
          1 => 'tenant.resellers.show*',
        ),
        'permission' => 'resellers.access',
        'matrix_permissions' =>
        array (
          0 => 'resellers.access',
          1 => 'resellers.view',
          2 => 'resellers.create',
          3 => 'resellers.edit',
          4 => 'resellers.delete',
          5 => 'resellers.export',
          6 => 'resellers.portal',
        ),
        'keywords' => 'reseller directory list profiles sub-isps franchise add retail',
      ),
      1 =>
      array (
        'title' => 'Import Resellers (Excel)',
        'route' => 'tenant.resellers.import',
        'active' =>
        array (
          0 => 'tenant.resellers.import*',
        ),
        'permission' => 'resellers.import_access',
        'keywords' => 'import excel csv bulk upload resellers partner sub-isps',
        'matrix_permissions' =>
        array (
          0 => 'resellers.import_access',
          1 => 'resellers.import',
        ),
      ),
      2 =>
      array (
        'title' => 'Panel Licenses',
        'route' => 'tenant.resellers.subscriptions',
        'active' =>
        array (
          0 => 'tenant.resellers.subscriptions*',
        ),
        'permission' => 'resellers.subscriptions_access',
        'matrix_permissions' =>
        array (
          0 => 'resellers.subscriptions_access',
          1 => 'resellers.subscriptions',
          2 => 'resellers.subscriptions_manage',
          3 => 'resellers.subscriptions_export',
        ),
        'keywords' => 'panel licenses software renewal status expiry reseller',
      ),
    ),
  ),
  5 =>
  array (
    'title' => 'Wholesale Bandwidth',
    'icon' => 'fas fa-network-wired',
    'color' => 'cyan',
    'active' =>
    array (
      0 => 'tenant.resellers.bandwidth*',
      1 => 'tenant.resellers.bandwidth-plans*',
      2 => 'tenant.resellers.invoices*',
      3 => 'tenant.resellers.capacity*',
    ),
    'permissions' =>
    array (
      0 => 'resellers.bandwidth_plans_access',
      1 => 'resellers.bandwidth_access',
      2 => 'resellers.billing_access',
      3 => 'resellers.capacity_access',
    ),
    'keywords' => 'wholesale bandwidth allocation rate plans tariff pricing capacity gateway mrtg traffic router core invoices bills payments collection',
    'children' =>
    array (
      0 =>
      array (
        'title' => 'Bandwidth Rate Plans',
        'route' => 'tenant.resellers.bandwidth-plans',
        'active' =>
        array (
          0 => 'tenant.resellers.bandwidth-plans*',
        ),
        'matrix_permissions' =>
        array (
          0 => 'resellers.bandwidth_plans_access',
          1 => 'resellers.bandwidth_plans',
          2 => 'resellers.bandwidth',
          3 => 'resellers.bandwidth_plans_create',
          4 => 'resellers.bandwidth_plans_edit',
          5 => 'resellers.bandwidth_plans_delete',
        ),
        'keywords' => 'bandwidth rate plans tariff pricing per mbps global bdix cdn wholesale packages',
        'permission' => 'resellers.bandwidth_plans_access',
      ),
      1 =>
      array (
        'title' => 'Bandwidth Allocation',
        'route' => 'tenant.resellers.bandwidth',
        'active' =>
        array (
          0 => 'tenant.resellers.bandwidth',
        ),
        'permission' => 'resellers.bandwidth_access',
        'matrix_permissions' =>
        array (
          0 => 'resellers.bandwidth_access',
          1 => 'resellers.bandwidth',
          2 => 'resellers.bandwidth_create',
          3 => 'resellers.bandwidth_edit',
          4 => 'resellers.bandwidth_delete',
          5 => 'resellers.bandwidth_export',
        ),
        'keywords' => 'bandwidth allocation mbps wholesale mrtg traffic usage profiles cir mir',
      ),
      2 =>
      array (
        'title' => 'Invoices & Payments',
        'route' => 'tenant.resellers.invoices',
        'active' =>
        array (
          0 => 'tenant.resellers.invoices*',
        ),
        'permission' => 'resellers.billing_access',
        'matrix_permissions' =>
        array (
          0 => 'resellers.billing_access',
          1 => 'resellers.billing',
          2 => 'resellers.billing_manage',
          3 => 'resellers.billing_export',
        ),
        'keywords' => 'wholesale invoices billing receipts money receipts bills payments dues collection',
      ),
      3 =>
      array (
        'title' => 'Gateway Capacity',
        'route' => 'tenant.resellers.capacity',
        'active' =>
        array (
          0 => 'tenant.resellers.capacity*',
        ),
        'permission' => 'resellers.capacity_access',
        'keywords' => 'gateway capacity router distribution load wholesale bandwidth throughput',
        'matrix_permissions' =>
        array (
          0 => 'resellers.capacity_access',
          1 => 'resellers.capacity',
        ),
      ),
    ),
  ),
  6 =>
  array (
    'title' => 'Reseller Accounts',
    'icon' => 'fas fa-wallet',
    'color' => 'cyan',
    'active' =>
    array (
      0 => 'tenant.resellers.recharge*',
      1 => 'tenant.resellers.wallets*',
      2 => 'tenant.resellers.ledger*',
    ),
    'permissions' =>
    array (
      0 => 'resellers.wallet_access',
      1 => 'resellers.recharge_access',
      2 => 'resellers.ledger_access',
    ),
    'keywords' => 'reseller accounts billing recharge wallets credit adjustment ledger vouchers',
    'children' =>
    array (
      0 =>
      array (
        'title' => 'Wallets & Credit',
        'route' => 'tenant.resellers.wallets',
        'active' =>
        array (
          0 => 'tenant.resellers.wallets*',
        ),
        'permission' => 'resellers.wallet_access',
        'keywords' => 'wallets balances credit limit topup balance reseller',
        'matrix_permissions' =>
        array (
          0 => 'resellers.wallet_access',
          1 => 'resellers.wallet',
        ),
      ),
      1 =>
      array (
        'title' => 'Recharge History',
        'route' => 'tenant.resellers.recharge',
        'active' =>
        array (
          0 => 'tenant.resellers.recharge*',
        ),
        'permission' => 'resellers.recharge_access',
        'matrix_permissions' =>
        array (
          0 => 'resellers.recharge_access',
          1 => 'resellers.recharge',
          2 => 'resellers.recharge_create',
          3 => 'resellers.recharge_approve',
          4 => 'resellers.wallet',
        ),
        'keywords' => 'recharge history online offline bank cash deposit gateway bkash nagad approval',
      ),
      2 =>
      array (
        'title' => 'Adjustment Ledger',
        'route' => 'tenant.resellers.ledger',
        'active' =>
        array (
          0 => 'tenant.resellers.ledger*',
        ),
        'permission' => 'resellers.ledger_access',
        'matrix_permissions' =>
        array (
          0 => 'resellers.ledger_access',
          1 => 'resellers.ledger',
          2 => 'resellers.ledger_export',
        ),
        'keywords' => 'ledger audit logs transactions voucher recharge adjustment credit debit reseller',
      ),
    ),
  ),
  7 =>
  array (
    'title' => 'Staff & HRM',
    'icon' => 'fas fa-user-tie',
    'color' => 'indigo',
    'active' =>
    array (
      0 => 'tenant.staff*',
      1 => 'tenant.hrm*',
    ),
    'permissions' =>
    array (
      0 => 'staff.access',
      1 => 'staff.attendance_access',
      2 => 'staff.logs_access',
      3 => 'staff.commissions_access',
    ),
    'keywords' => 'human resources staff hrm employees managers technicians collectors roster attendance commission',
    'children' =>
    array (
      0 =>
      array (
        'title' => 'Staff Directory',
        'route' => 'tenant.staff.index',
        'active' =>
        array (
          0 => 'tenant.staff.index',
        ),
        'permission' => 'staff.access',
        'matrix_permissions' =>
        array (
          0 => 'staff.access',
          1 => 'staff.view',
          2 => 'staff.create',
          3 => 'staff.edit',
          4 => 'staff.delete',
          5 => 'staff.export',
        ),
        'keywords' => 'all employees directory unified list staff users hrm profile',
      ),
      1 =>
      array (
        'title' => 'Operations Staff',
        'route' => 'tenant.staff.isp',
        'active' =>
        array (
          0 => 'tenant.staff.isp*',
        ),
        'permission' => 'staff.access',
        'matrix_permissions' =>
        array (
          0 => 'staff.access',
          1 => 'staff.view',
          2 => 'staff.create',
          3 => 'staff.edit',
          4 => 'staff.delete',
          5 => 'staff.export',
        ),
        'keywords' => 'isp operations staff managers noc engineers technicians collectors core',
      ),
      2 =>
      array (
        'title' => 'Reseller Staff',
        'route' => 'tenant.staff.resellers',
        'active' =>
        array (
          0 => 'tenant.staff.resellers*',
        ),
        'permission' => 'staff.access',
        'matrix_permissions' =>
        array (
          0 => 'staff.access',
          1 => 'staff.view',
          2 => 'staff.create',
          3 => 'staff.edit',
          4 => 'staff.delete',
          5 => 'staff.export',
        ),
        'keywords' => 'reseller staff roster sub-isp managers technicians collectors partner team',
      ),
      3 =>
      array (
        'title' => 'Attendance',
        'route' => 'tenant.staff.attendance',
        'active' =>
        array (
          0 => 'tenant.staff.attendance*',
        ),
        'permission' => 'staff.attendance_access',
        'matrix_permissions' =>
        array (
          0 => 'staff.attendance_access',
          1 => 'staff.attendance',
          2 => 'staff.attendance_manage',
          3 => 'staff.attendance_export',
        ),
        'keywords' => 'staff attendance daily register punch present absent late leave shift',
      ),
      4 =>
      array (
        'title' => 'Activity Logs',
        'route' => 'tenant.staff.logs',
        'active' =>
        array (
          0 => 'tenant.staff.logs*',
        ),
        'permission' => 'staff.logs_access',
        'keywords' => 'activity logs audit trail system security events telemetry history',
        'matrix_permissions' =>
        array (
          0 => 'staff.logs_access',
          1 => 'staff.logs',
        ),
      ),
      5 =>
      array (
        'title' => 'Targets & Commission',
        'route' => 'tenant.staff.commissions',
        'active' =>
        array (
          0 => 'tenant.staff.commissions*',
        ),
        'permission' => 'staff.commissions_access',
        'matrix_permissions' =>
        array (
          0 => 'staff.commissions_access',
          1 => 'staff.commissions',
          2 => 'staff.commissions_manage',
        ),
        'keywords' => 'staff target commission collector targets sales performance logs incentive',
      ),
    ),
  ),
  8 =>
  array (
    'title' => 'Customers & CRM',
    'icon' => 'fas fa-users-line',
    'color' => 'cyan',
    'active' =>
    array (
      0 => 'tenant.customers*',
    ),
    'permissions' =>
    array (
      0 => 'customers.access',
      1 => 'customers.zones_access',
      2 => 'customers.online_access',
      3 => 'customers.analytics_access',
      4 => 'billing.collect_access',
    ),
    'keywords' => 'customers crm subscribers retail users pppoe online sessions expired due zones areas disconnected master database onboard new create add',
    'children' =>
    array (
      0 =>
      array (
        'title' => 'Coverage Zones',
        'route' => 'tenant.customers.zones',
        'active' =>
        array (
          0 => 'tenant.customers.zones*',
        ),
        'permission' => 'customers.zones_access',
        'matrix_permissions' =>
        array (
          0 => 'customers.zones_access',
          1 => 'customers.zones',
          2 => 'customers.zones_create',
          3 => 'customers.zones_edit',
          4 => 'customers.zones_delete',
          5 => 'customers.zones_import',
        ),
        'keywords' => 'customer zones areas division district thana pop zone area mapping coverage location territory',
      ),
      1 =>
      array (
        'title' => 'All Customers',
        'route' => 'tenant.customers.index',
        'active' =>
        array (
          0 => 'tenant.customers.index',
          1 => 'tenant.customers.create',
          2 => 'tenant.customers.edit',
          3 => 'tenant.customers.show',
        ),
        'exclude_routes' =>
        array (
          0 => 'tenant.customers.expired*',
          1 => 'tenant.customers.due*',
          2 => 'tenant.customers.online*',
          3 => 'tenant.customers.disconnected*',
          4 => 'tenant.customers.zones*',
          5 => 'tenant.customers.bulk-payments*',
          6 => 'tenant.customers.monthly-analytics*',
        ),
        'require_no_status' => true,
        'permission' => 'customers.access',
        'matrix_permissions' =>
        array (
          0 => 'customers.access',
          1 => 'customers.view',
          2 => 'customers.create',
          3 => 'customers.edit',
          4 => 'customers.delete',
          5 => 'customers.status_toggle',
          6 => 'customers.mikrotik_sync',
          7 => 'customers.import',
          8 => 'customers.export',
          9 => 'customers.portal',
        ),
        'keywords' => 'all customers master database direct reseller subscribers list clients onboard create add',
      ),
      2 =>
      array (
        'title' => 'Online Sessions',
        'route' => 'tenant.customers.online',
        'active' =>
        array (
          0 => 'tenant.customers.online*',
        ),
        'permission' => 'customers.online_access',
        'matrix_permissions' =>
        array (
          0 => 'customers.online_access',
          1 => 'customers.online',
          2 => 'network.disconnect_user',
        ),
        'keywords' => 'online pppoe live active sessions uptime ip allocation nas radius',
      ),
      3 =>
      array (
        'title' => 'Expired Customers',
        'route' => 'tenant.customers.expired',
        'fallback_route' => 'tenant.customers.index',
        'fallback_params' =>
        array (
          'status' => 'expired',
        ),
        'active' =>
        array (
          0 => 'tenant.customers.expired*',
        ),
        'status_in' =>
        array (
          0 => 'expired',
        ),
        'active_color' => 'rose',
        'permission' => 'customers.access',
        'matrix_permissions' =>
        array (
          0 => 'customers.access',
          1 => 'customers.view',
          2 => 'customers.status_toggle',
          3 => 'billing.collect',
        ),
        'keywords' => 'expired subscribers customers list overdue validity à¦®à§‡à¦¯à¦¼à¦¾à¦¦ à¦‰à¦¤à§à¦¤à§€à¦°à§à¦£ à¦à¦•à§à¦¸à¦ªà¦¾à¦¯à¦¼à¦¾à¦°',
      ),
      4 =>
      array (
        'title' => 'Due Customers',
        'route' => 'tenant.customers.due',
        'fallback_route' => 'tenant.customers.index',
        'fallback_params' =>
        array (
          'status' => 'due',
        ),
        'active' =>
        array (
          0 => 'tenant.customers.due*',
        ),
        'status_in' =>
        array (
          0 => 'due',
        ),
        'active_color' => 'amber',
        'permission' => 'customers.access',
        'matrix_permissions' =>
        array (
          0 => 'customers.access',
          1 => 'customers.view',
          2 => 'billing.collect',
        ),
        'keywords' => 'due overdue billing suspended unpaid customers à¦¬à¦•à§‡à§Ÿà¦¾',
      ),
      5 =>
      array (
        'title' => 'Disconnected',
        'route' => 'tenant.customers.disconnected',
        'fallback_route' => 'tenant.customers.index',
        'fallback_params' =>
        array (
          'status' => 'disconnected',
        ),
        'active' =>
        array (
          0 => 'tenant.customers.disconnected*',
          1 => 'tenant.customers.expired-60*',
        ),
        'status_in' =>
        array (
          0 => 'disconnected',
          1 => 'expired_60',
        ),
        'active_color' => 'rose',
        'permission' => 'customers.access',
        'matrix_permissions' =>
        array (
          0 => 'customers.access',
          1 => 'customers.view',
          2 => 'customers.status_toggle',
          3 => 'customers.delete',
        ),
        'keywords' => 'disconnected churned closed users left equipment return onu return status inactive à¦¬à¦¨à§à¦§ à¦¡à¦¿à¦¸à¦•à¦¾à¦¨à§‡à¦•à§à¦Ÿ à§¬à§¦ à¦¦à¦¿à¦¨',
      ),
      6 =>
      array (
        'title' => 'Bulk Payments',
        'route' => 'tenant.customers.bulk-payments',
        'active' =>
        array (
          0 => 'tenant.customers.bulk-payments*',
        ),
        'permission' => 'billing.collect_access',
        'matrix_permissions' =>
        array (
          0 => 'billing.collect_access',
          1 => 'billing.collect',
          2 => 'billing.export',
        ),
        'keywords' => 'bulk payments batch bill receive pay reseller commission dues',
      ),
      7 =>
      array (
        'title' => 'Monthly Analytics',
        'route' => 'tenant.customers.monthly-analytics',
        'active' =>
        array (
          0 => 'tenant.customers.monthly-analytics*',
        ),
        'permission' => 'customers.analytics_access',
        'keywords' => 'monthly analytics growth recharge new customers report cohorts trends cohorts billing month',
        'matrix_permissions' =>
        array (
          0 => 'customers.analytics_access',
          1 => 'customers.analytics',
        ),
      ),
    ),
  ),
  9 =>
  array (
    'title' => 'Billing & Payment',
    'icon' => 'fas fa-coins',
    'color' => 'amber',
    'active' =>
    array (
      0 => 'tenant.finance*',
      1 => 'tenant.collector*',
      2 => 'tenant.accounts*',
      3 => 'tenant.erp*',
    ),
    'active_paths' =>
    array (
      0 => 'admin/collector*',
      1 => 'admin/finance*',
    ),
    'permissions' =>
    array (
      0 => 'billing.catchup_access',
      1 => 'billing.collect_access',
      2 => 'billing.invoices_access',
      3 => 'billing.collector_reports_access',
      4 => 'billing.cash_handover_access',
      5 => 'billing.wholesale_access',
      6 => 'billing.gateways_access',
      7 => 'billing.expenses_access',
      8 => 'billing.ledger_access',
    ),
    'keywords' => 'billing collection accounts erp finance invoices bills receipts payments cash handover closing collector hub due wholesale gateway bkash nagad rocket sslcommerz income expense expenses ledger trial balance profit loss statement',
    'children' =>
    array (
      0 =>
      array (
        'title' => 'Billing Catch-Up',
        'route' => 'tenant.finance.billing-catchup',
        'active' =>
        array (
          0 => 'tenant.finance.billing-catchup*',
        ),
        'permission' => 'billing.catchup_access',
        'matrix_permissions' =>
        array (
          0 => 'billing.catchup_access',
          1 => 'billing.catchup',
          2 => 'billing.catchup_run',
        ),
        'keywords' => 'billing catch up catchup uninvoiced missed invoices auto billing generate cron recovery queue audit',
      ),
      1 =>
      array (
        'title' => 'Due Collection Hub',
        'route' => 'tenant.collector.due-customers',
        'active' =>
        array (
          0 => 'tenant.collector.due-customers*',
          1 => 'tenant.collector.collect-page*',
        ),
        'permission' => 'billing.collect_access',
        'matrix_permissions' =>
        array (
          0 => 'billing.collect_access',
          1 => 'billing.collect',
          2 => 'billing.payments_view',
          3 => 'billing.export',
        ),
        'keywords' => 'collector due customers field bill collection pos receipt cash receive',
      ),
      2 =>
      array (
        'title' => 'Due Invoices',
        'route' => 'tenant.finance.invoices',
        'params' =>
        array (
          'status' => 'due',
        ),
        'active_mode' => 'due_invoices',
        'permission' => 'billing.invoices_access',
        'matrix_permissions' =>
        array (
          0 => 'billing.invoices_access',
          1 => 'billing.invoices',
          2 => 'billing.invoices_create',
          3 => 'billing.invoices_edit',
          4 => 'billing.invoices_delete',
          5 => 'billing.payments_approve',
          6 => 'billing.payments_delete',
        ),
        'keywords' => 'due invoices unpaid pending customer bills ledger',
      ),
      3 =>
      array (
        'title' => 'Paid Invoices',
        'route' => 'tenant.finance.invoices',
        'params' =>
        array (
          'status' => 'paid',
        ),
        'active_mode' => 'paid_invoices',
        'permission' => 'billing.invoices_access',
        'matrix_permissions' =>
        array (
          0 => 'billing.invoices_access',
          1 => 'billing.invoices',
          2 => 'billing.payments_view',
          3 => 'billing.payments_approve',
          4 => 'billing.payments_delete',
          5 => 'billing.export',
        ),
        'keywords' => 'paid invoices customer bills monthly billing ledger',
      ),
      4 =>
      array (
        'title' => 'Collector Collections',
        'route' => 'tenant.finance.collector-collections',
        'active' =>
        array (
          0 => 'tenant.finance.collector-collections*',
        ),
        'permission' => 'billing.collector_reports_access',
        'matrix_permissions' =>
        array (
          0 => 'billing.collector_reports_access',
          1 => 'billing.collector_reports',
          2 => 'billing.export',
        ),
        'keywords' => 'collector collections report receipts payments money summary audit',
      ),
      5 =>
      array (
        'title' => 'Cash Handover',
        'route' => 'tenant.finance.cash-handover',
        'fallback_route' => 'tenant.collector.handover',
        'active' =>
        array (
          0 => 'tenant.finance.cash-handover*',
          1 => 'tenant.collector.handover*',
        ),
        'permission' => 'billing.cash_handover_access',
        'matrix_permissions' =>
        array (
          0 => 'billing.cash_handover_access',
          1 => 'billing.cash_handover',
          2 => 'billing.cash_handover_create',
          3 => 'billing.handover_approve',
          4 => 'billing.handover_delete',
          5 => 'billing.export',
        ),
        'keywords' => 'daily cash handover closing collector manager verification cash approval vault',
      ),
      6 =>
      array (
        'title' => 'Reseller Billing',
        'route' => 'tenant.finance.wholesale-billing',
        'active' =>
        array (
          0 => 'tenant.finance.wholesale-billing*',
        ),
        'permission' => 'billing.wholesale_access',
        'matrix_permissions' =>
        array (
          0 => 'billing.wholesale_access',
          1 => 'billing.wholesale',
          2 => 'billing.wholesale_create',
          3 => 'billing.wholesale_collect',
          4 => 'billing.wholesale_delete',
          5 => 'billing.export',
        ),
        'keywords' => 'reseller wholesale billing monthly bandwidth package invoices sub-isp billing',
      ),
      7 =>
      array (
        'title' => 'Gateway Payments',
        'route' => 'tenant.finance.gateway-transactions',
        'active' =>
        array (
          0 => 'tenant.finance.gateway-transactions*',
        ),
        'permission' => 'billing.gateways_access',
        'matrix_permissions' =>
        array (
          0 => 'billing.gateways_access',
          1 => 'billing.gateways',
          2 => 'billing.gateways_manage',
          3 => 'billing.export',
        ),
        'keywords' => 'online gateway transactions bkash nagad rocket sslcommerz shurjopay pgw logs payment gateway',
      ),
      8 =>
      array (
        'title' => 'Income & Expenses',
        'route' => 'tenant.finance.expenses',
        'active' =>
        array (
          0 => 'tenant.finance.expenses*',
        ),
        'permission' => 'billing.expenses_access',
        'matrix_permissions' =>
        array (
          0 => 'billing.expenses_access',
          1 => 'billing.expenses',
          2 => 'billing.expenses_create',
          3 => 'billing.expenses_manage',
          4 => 'billing.expenses_delete',
          5 => 'billing.export',
        ),
        'keywords' => 'income expense accounts company operational office rent bandwidth cost bills voucher',
      ),
      9 =>
      array (
        'title' => 'Accounts & Ledger',
        'route' => 'tenant.finance.ledger',
        'active' =>
        array (
          0 => 'tenant.finance.ledger*',
        ),
        'permission' => 'billing.ledger_access',
        'matrix_permissions' =>
        array (
          0 => 'billing.ledger_access',
          1 => 'billing.ledger',
          2 => 'billing.export',
        ),
        'keywords' => 'financial statements ledger trial balance cash book profit loss balance sheet accounts',
      ),
    ),
  ),
  10 =>
  array (
    'title' => 'Reports & Analytics',
    'icon' => 'fas fa-chart-line',
    'color' => 'rose',
    'active' =>
    array (
      0 => 'tenant.reports*',
      1 => 'tenant.analytics*',
      2 => 'tenant.compliance*',
    ),
    'permissions' =>
    array (
      0 => 'reports.revenue_access',
      1 => 'reports.collection_access',
      2 => 'reports.mrtg_access',
      3 => 'reports.btrc_access',
      4 => 'reports.inventory_access',
    ),
    'keywords' => 'reports analytics regulatory compliance monthly revenue growth arpu new connections churn collection due breakdown bandwidth mrtg peak graph btrc govt log server subscriber list equipment inventory fiber splitters stock',
    'children' =>
    array (
      0 =>
      array (
        'title' => 'Revenue & Growth',
        'route' => 'tenant.reports.revenue',
        'active' =>
        array (
          0 => 'tenant.reports.revenue*',
        ),
        'permission' => 'reports.revenue_access',
        'matrix_permissions' =>
        array (
          0 => 'reports.revenue_access',
          1 => 'reports.revenue',
          2 => 'reports.export',
        ),
        'keywords' => 'monthly revenue growth report arpu new connections churn rate sales growth sales revenue',
      ),
      1 =>
      array (
        'title' => 'Collection & Due',
        'route' => 'tenant.reports.collection',
        'active' =>
        array (
          0 => 'tenant.reports.collection*',
        ),
        'permission' => 'reports.collection_access',
        'matrix_permissions' =>
        array (
          0 => 'reports.collection_access',
          1 => 'reports.collection',
          2 => 'reports.export',
        ),
        'keywords' => 'collection due breakdown zone collector package wise collection unpaid due report',
      ),
      2 =>
      array (
        'title' => 'Bandwidth & MRTG',
        'route' => 'tenant.reports.mrtg',
        'active' =>
        array (
          0 => 'tenant.reports.mrtg*',
        ),
        'permission' => 'reports.mrtg_access',
        'matrix_permissions' =>
        array (
          0 => 'reports.mrtg_access',
          1 => 'reports.mrtg',
          2 => 'reports.export',
        ),
        'keywords' => 'bandwidth mrtg peak graph total upstream consumption peak hours traffic analysis graph usage',
      ),
      3 =>
      array (
        'title' => 'BTRC Compliance',
        'route' => 'tenant.reports.btrc',
        'active' =>
        array (
          0 => 'tenant.reports.btrc*',
        ),
        'permission' => 'reports.btrc_access',
        'matrix_permissions' =>
        array (
          0 => 'reports.btrc_access',
          1 => 'reports.btrc',
          2 => 'reports.export',
        ),
        'keywords' => 'btrc regulatory compliance log subscriber list log server govt compliance audit regulatory',
      ),
      4 =>
      array (
        'title' => 'Equipment & Inventory',
        'route' => 'tenant.reports.inventory',
        'active' =>
        array (
          0 => 'tenant.reports.inventory*',
        ),
        'permission' => 'reports.inventory_access',
        'matrix_permissions' =>
        array (
          0 => 'reports.inventory_access',
          1 => 'reports.inventory',
          2 => 'reports.export',
        ),
        'keywords' => 'equipment inventory report fiber drum splitters onus patch cords stock hardware stock',
      ),
    ),
  ),
  11 =>
  array (
    'title' => 'Helpdesk & Support',
    'icon' => 'fas fa-headset',
    'color' => 'blue',
    'active' =>
    array (
      0 => 'tenant.tickets*',
      1 => 'tenant.helpdesk*',
      2 => 'tenant.support*',
    ),
    'permissions' =>
    array (
      0 => 'support.tickets_access',
      1 => 'support.field_jobs_access',
      2 => 'support.installations_access',
      3 => 'support.escalations_access',
      4 => 'support.sla_access',
    ),
    'keywords' => 'helpdesk support noc tickets ticketing complaints slow internet line disconnections fiber splicing onu replacement home visits field jobs new installation cable pulling reseller escalations sla performance analytics response resolution',
    'children' =>
    array (
      0 =>
      array (
        'title' => 'Support Tickets',
        'route' => 'tenant.tickets.index',
        'active' =>
        array (
          0 => 'tenant.tickets.index',
          1 => 'tenant.tickets.show',
          2 => 'tenant.tickets.create',
        ),
        'matrix_permissions' =>
        array (
          0 => 'support.tickets_access',
          1 => 'support.tickets',
          2 => 'support.tickets_create',
          3 => 'support.tickets_edit',
          4 => 'support.tickets_manage',
          5 => 'support.tickets_delete',
          6 => 'support.tickets_export',
        ),
        'keywords' => 'all support tickets customer complaints slow internet line disconnections open closed pending',
        'permission' => 'support.tickets_access',
      ),
      1 =>
      array (
        'title' => 'Field Jobs',
        'route' => 'tenant.tickets.field-jobs',
        'active' =>
        array (
          0 => 'tenant.tickets.field-jobs*',
        ),
        'permission' => 'support.field_jobs_access',
        'matrix_permissions' =>
        array (
          0 => 'support.field_jobs_access',
          1 => 'support.field_jobs',
          2 => 'support.field_jobs_create',
          3 => 'support.field_jobs_edit',
          4 => 'support.field_jobs_delete',
        ),
        'keywords' => 'assigned field jobs technician fiber splicing onu replacement home visits roster dispatch',
      ),
      2 =>
      array (
        'title' => 'Installations',
        'route' => 'tenant.tickets.installations',
        'active' =>
        array (
          0 => 'tenant.tickets.installations*',
        ),
        'permission' => 'support.installations_access',
        'matrix_permissions' =>
        array (
          0 => 'support.installations_access',
          1 => 'support.installations',
          2 => 'support.installations_create',
          3 => 'support.installations_edit',
          4 => 'support.installations_delete',
        ),
        'keywords' => 'new installation tasks pending physical connections cable pulling subscriber setup line active',
      ),
      3 =>
      array (
        'title' => 'Escalations',
        'route' => 'tenant.tickets.escalations',
        'active' =>
        array (
          0 => 'tenant.tickets.escalations*',
        ),
        'permission' => 'support.escalations_access',
        'matrix_permissions' =>
        array (
          0 => 'support.escalations_access',
          1 => 'support.escalations',
          2 => 'support.escalations_manage',
          3 => 'support.escalations_delete',
        ),
        'keywords' => 'reseller escalations complex technical issues escalated by sub-isps franchise partner support',
      ),
      4 =>
      array (
        'title' => 'SLA & Analytics',
        'route' => 'tenant.tickets.sla-analytics',
        'active' =>
        array (
          0 => 'tenant.tickets.sla-analytics*',
        ),
        'permission' => 'support.sla_access',
        'keywords' => 'sla performance analytics average response time ticket resolution rate engineer score kpi',
        'matrix_permissions' =>
        array (
          0 => 'support.sla_access',
          1 => 'support.sla',
        ),
      ),
    ),
  ),
  12 =>
  array (
    'title' => 'Settings & Admin',
    'icon' => 'fas fa-gear',
    'color' => 'slate',
    'active' =>
    array (
      0 => 'tenant.settings.profile*',
      1 => 'tenant.settings.sms*',
      2 => 'tenant.settings.payment-gateways*',
      3 => 'tenant.settings.automation*',
      4 => 'tenant.settings.backup*',
    ),
    'permissions' =>
    array (
      0 => 'settings.profile_access',
      1 => 'settings.sms_access',
      2 => 'billing.gateways_access',
      3 => 'settings.automation_access',
      4 => 'settings.backup_access',
    ),
    'keywords' => 'system settings administration company profile sms whatsapp gateway automation auto-cut backup maintenance',
    'children' =>
    array (
      0 =>
      array (
        'title' => 'Company Profile',
        'route' => 'tenant.settings.profile',
        'active' =>
        array (
          0 => 'tenant.settings.profile*',
        ),
        'permission' => 'settings.profile_access',
        'matrix_permissions' =>
        array (
          0 => 'settings.profile_access',
          1 => 'settings.profile',
          2 => 'settings.profile_edit',
        ),
        'keywords' => 'isp company profile company name logo trade license contact info branding',
      ),
      1 =>
      array (
        'title' => 'SMS & Notifications',
        'route' => 'tenant.settings.sms-gateway',
        'active' =>
        array (
          0 => 'tenant.settings.sms*',
        ),
        'permission' => 'settings.sms_access',
        'matrix_permissions' =>
        array (
          0 => 'settings.sms_access',
          1 => 'settings.sms_gateway',
          2 => 'settings.sms_create',
          3 => 'settings.sms_manage',
          4 => 'settings.sms_delete',
        ),
        'keywords' => 'sms whatsapp gateway bulk sms configuration payment expiry templates notifications',
      ),
      2 =>
      array (
        'title' => 'Payment Gateways',
        'route' => 'tenant.settings.payment-gateways',
        'active' =>
        array (
          0 => 'tenant.settings.payment-gateways*',
        ),
        'permission' => 'billing.gateways_access',
        'matrix_permissions' =>
        array (
          0 => 'billing.gateways_access',
          1 => 'billing.gateways',
          2 => 'billing.gateways_manage',
        ),
        'keywords' => 'payment gateways bkash nagad rocket merchant api bangla qr bank transfer gateway pgw',
      ),
      3 =>
      array (
        'title' => 'Automation Rules',
        'route' => 'tenant.settings.automation',
        'active' =>
        array (
          0 => 'tenant.settings.automation*',
        ),
        'permission' => 'settings.automation_access',
        'matrix_permissions' =>
        array (
          0 => 'settings.automation_access',
          1 => 'settings.automation',
          2 => 'settings.automation_manage',
          3 => 'settings.automation_run',
        ),
        'keywords' => 'automation auto-cut rules auto suspend non-paid users grace days setting cron billing',
      ),
      4 =>
      array (
        'title' => 'Backup & Restore',
        'route' => 'tenant.settings.backup',
        'active' =>
        array (
          0 => 'tenant.settings.backup*',
        ),
        'permission' => 'settings.backup_access',
        'matrix_permissions' =>
        array (
          0 => 'settings.backup_access',
          1 => 'settings.backup',
          2 => 'settings.backup_create',
          3 => 'settings.backup_restore',
          4 => 'settings.backup_delete',
          5 => 'settings.backup_download',
        ),
        'keywords' => 'system backup maintenance automated cloud local db database restore snapshot',
      ),
    ),
  ),
  13 =>
  array (
    'title' => 'User & Access Control',
    'icon' => 'fas fa-user-shield',
    'color' => 'slate',
    'active' =>
    array (
      0 => 'tenant.settings.permissions*',
      1 => 'tenant.settings.rbac*',
      2 => 'tenant.settings.audit*',
      3 => 'tenant.users*',
    ),
    'permissions' =>
    array (
      0 => 'settings.permissions_access',
      1 => 'settings.roles_access',
      2 => 'settings.assignments_access',
      3 => 'users.access',
      4 => 'settings.audit_access',
    ),
    'keywords' => 'user access management security roles permissions assignment users list staff members audit trail activity logs telemetry',
    'children' =>
    array (
      0 =>
      array (
        'title' => 'Permissions',
        'route' => 'tenant.settings.permissions',
        'active' =>
        array (
          0 => 'tenant.settings.permissions*',
        ),
        'matrix_permissions' =>
        array (
          0 => 'settings.permissions_access',
          1 => 'settings.rbac',
          2 => 'settings.permissions_view',
          3 => 'settings.permissions_manage',
          4 => 'settings.permissions_create',
        ),
        'keywords' => 'permissions catalog directory modules keys capabilities acl',
        'permission' => 'settings.permissions_access',
      ),
      1 =>
      array (
        'title' => 'Roles',
        'route' => 'tenant.settings.rbac',
        'active' =>
        array (
          0 => 'tenant.settings.rbac',
          1 => 'tenant.settings.rbac.show',
        ),
        'matrix_permissions' =>
        array (
          0 => 'settings.roles_access',
          1 => 'settings.rbac',
          2 => 'settings.roles_view',
          3 => 'settings.roles_manage',
          4 => 'settings.roles_create',
          5 => 'settings.roles_delete',
        ),
        'keywords' => 'role based access control rbac roles management status clone',
        'permission' => 'settings.roles_access',
      ),
      2 =>
      array (
        'title' => 'Role-Permission Assignment',
        'route' => 'tenant.settings.rbac.assignments',
        'active' =>
        array (
          0 => 'tenant.settings.rbac.assignments*',
        ),
        'matrix_permissions' =>
        array (
          0 => 'settings.assignments_access',
          1 => 'settings.rbac',
          2 => 'settings.assignments_manage',
        ),
        'keywords' => 'assign revoke role permissions matrix acl checkbox',
        'permission' => 'settings.assignments_access',
      ),
      3 =>
      array (
        'title' => 'Users',
        'route' => 'tenant.users.index',
        'active' =>
        array (
          0 => 'tenant.users*',
        ),
        'matrix_permissions' =>
        array (
          0 => 'users.access',
          1 => 'settings.rbac',
          2 => 'users.view',
          3 => 'users.create',
          4 => 'users.edit',
          5 => 'users.delete',
          6 => 'users.export',
        ),
        'keywords' => 'users list login accounts passwords role assignment status',
        'permission' => 'users.access',
      ),
      4 =>
      array (
        'title' => 'Activity & Audit Trail',
        'route' => 'tenant.settings.audit-logs',
        'active' =>
        array (
          0 => 'tenant.settings.audit*',
        ),
        'matrix_permissions' =>
        array (
          0 => 'settings.audit_access',
          1 => 'settings.audit_logs',
          2 => 'settings.audit_manage',
          3 => 'settings.audit_export',
        ),
        'keywords' => 'activity audit trail full audit logs admin staff actions security login logs telemetry',
        'permission' => 'settings.audit_access',
      ),
    ),
  ),
);
