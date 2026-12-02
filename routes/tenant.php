<?php

use App\Http\Controllers\Tenant\Auth\TenantAuthController;
use App\Http\Controllers\Tenant\TenantBillingController;
use App\Http\Controllers\Tenant\TenantDashboardController;
use App\Http\Controllers\Tenant\TenantTicketController;
use App\Http\Controllers\Tenant\Upstream\TenantUpstreamController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Tenant\Network\MikrotikController;
use App\Http\Controllers\Tenant\Network\NasController;
use App\Http\Controllers\Tenant\Network\InternetPackageController;
use App\Http\Controllers\Tenant\Network\OltController;
use App\Http\Controllers\Tenant\Network\OnuController;
use App\Http\Controllers\Tenant\Network\IpPoolController;
use App\Http\Controllers\Tenant\Network\VlanController;
use App\Http\Controllers\Tenant\Network\NetworkMapController;
use App\Http\Controllers\Tenant\Reseller\ResellerDirectoryController;
use App\Http\Controllers\Tenant\Reseller\ResellerSubscriptionController;
use App\Http\Controllers\Tenant\Reseller\ResellerInvoiceController;
use App\Http\Controllers\Tenant\Reseller\ResellerWalletController;
use App\Http\Controllers\Tenant\Reseller\ResellerLedgerController;
use App\Http\Controllers\Tenant\Reseller\ResellerRechargeController;
use App\Http\Controllers\Tenant\Reseller\ResellerBandwidthController;
use App\Http\Controllers\Tenant\Reseller\ResellerBandwidthPlanController;
use App\Http\Controllers\Tenant\Staff\TenantStaffController;
use App\Http\Controllers\Tenant\Collector\TenantCollectorDashboardController;
use App\Http\Controllers\Tenant\Collector\TenantCollectorPaymentController;
use App\Http\Controllers\Tenant\Customer\TenantCustomerController;
use App\Http\Controllers\Tenant\Customer\TenantCustomerPaymentController;
use App\Http\Controllers\Tenant\Customer\TenantCoverageZoneController;
use App\Http\Controllers\Tenant\Finance\TenantCustomerInvoiceController;
use App\Http\Controllers\Tenant\Finance\TenantCustomerPaymentReceiptController;
use App\Http\Controllers\Tenant\Finance\TenantCollectorCollectionReportController;
use App\Http\Controllers\Tenant\Finance\TenantCashHandoverController;
use App\Http\Controllers\Tenant\Finance\TenantWholesaleBillingController;
use App\Http\Controllers\Tenant\Finance\TenantGatewayTransactionController;
use App\Http\Controllers\Tenant\Finance\TenantExpenseAccountController;
use App\Http\Controllers\Tenant\Finance\TenantFinancialLedgerController;
use App\Http\Controllers\Tenant\Report\TenantRevenueReportController;
use App\Http\Controllers\Tenant\Report\TenantCollectionReportController;
use App\Http\Controllers\Tenant\Report\TenantMrtgReportController;
use App\Http\Controllers\Tenant\Report\TenantBtrcReportController;
use App\Http\Controllers\Tenant\Report\TenantInventoryReportController;
use App\Http\Controllers\Tenant\Helpdesk\TenantFieldJobController;
use App\Http\Controllers\Tenant\Helpdesk\TenantInstallationTaskController;
use App\Http\Controllers\Tenant\Helpdesk\TenantResellerEscalationController;
use App\Http\Controllers\Tenant\Helpdesk\TenantSlaAnalyticsController;
use App\Http\Controllers\Tenant\Settings\TenantProfileController;
use App\Http\Controllers\Tenant\Settings\TenantSmsGatewayController;
use App\Http\Controllers\Tenant\Settings\TenantAutomationController;
use App\Http\Controllers\Tenant\Settings\TenantRbacController;
use App\Http\Controllers\Tenant\Settings\TenantBackupController;
use App\Http\Controllers\Tenant\Settings\TenantAuditLogController;
use App\Http\Controllers\Tenant\Settings\TenantPaymentGatewayController;
use App\Http\Middleware\EnsureTenantUser;
use App\Http\Middleware\EnsureResellerAdmin;
use App\Http\Middleware\EnsureResellerUser;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ISP Tenant Platform Routes
|--------------------------------------------------------------------------
| Access: ISP Tenant Administrators & Staff
| Modules: Authentication, Portal Dashboard, Subscription, Billing & Support
*/

Route::middleware(['web'])->group(function () {

    // Friendly alias for the ISP tenant portal entry point.
    Route::get('/tenant', fn() => redirect('/admin'))->name('tenant.alias');

    // 1. Guest Authentication Routes
    Route::middleware('guest')->group(function () {
        Route::get('/reseller-portal/setup/{user}', [ResellerDirectoryController::class, 'showPortalSetup'])->middleware(['signed', 'throttle:10,1'])->name('tenant.resellers.portal.setup');
        Route::post('/reseller-portal/setup/{user}', [ResellerDirectoryController::class, 'completePortalSetup'])->middleware(['signed', 'throttle:10,1']);
        Route::get('/admin/login', [TenantAuthController::class, 'showLoginForm'])->name('tenant.login');
        Route::post('/admin/login', [TenantAuthController::class, 'login'])->name('tenant.login.submit');
        Route::get('/t/{slug}/login', [TenantAuthController::class, 'showLoginForm'])->name('tenant.slug.login');
    });

    // 2. Authenticated ISP Tenant Portal Routes
    Route::middleware(['auth', EnsureTenantUser::class])->group(function () {

        // Logout
        Route::post('/admin/logout', [TenantAuthController::class, 'logout'])->name('tenant.logout');

        // Landing Dashboard (https://somitysoft.com/admin/dashboard)
        Route::get('/admin/dashboard', [TenantDashboardController::class, 'index'])->name('tenant.dashboard');
        Route::get('/admin', fn() => redirect()->route('tenant.dashboard'))->name('tenant.dashboard.base');

        // Live Header Notifications
        Route::get('/admin/notifications', [NotificationController::class, 'unreadList'])->name('tenant.notifications.unread');
        Route::post('/admin/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('tenant.notifications.read');
        Route::post('/admin/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('tenant.notifications.mark-all-read');

        // Staff / User Profile (https://somitysoft.com/admin/profile)
        Route::get('/admin/profile', [TenantProfileController::class, 'userProfile'])->name('tenant.profile');
        Route::put('/admin/profile', [TenantProfileController::class, 'updateUserProfile'])->name('tenant.profile.update');
        Route::post('/admin/profile/password', [TenantProfileController::class, 'updatePassword'])->name('tenant.profile.password');

        // Network Infrastructure & Engine Management (Prefix: admin/network)
        Route::prefix('admin/network')->name('tenant.network.')->group(function () {
            // MikroTik Routers Fleet Management
            Route::get('/mikrotik', [MikrotikController::class, 'index'])->middleware('permission:network.routers')->name('mikrotik');
            Route::get('/mikrotik/create', [MikrotikController::class, 'create'])->middleware('permission:network.routers')->middleware('permission:network.configure,network.create')->name('mikrotik.create');
            Route::post('/mikrotik', [MikrotikController::class, 'store'])->middleware('permission:network.routers')->middleware('permission:network.configure,network.create')->name('mikrotik.store');
            Route::post('/mikrotik/test-connection', [MikrotikController::class, 'testConnection'])->middleware(['permission:network.routers', 'throttle:10,1'])->name('mikrotik.test');
            Route::get('/mikrotik/{router}', [MikrotikController::class, 'show'])->middleware('permission:network.routers')->name('mikrotik.show');
            Route::get('/mikrotik/{router}/edit', [MikrotikController::class, 'edit'])->middleware('permission:network.routers')->middleware('permission:network.configure,network.edit')->name('mikrotik.edit');
            Route::put('/mikrotik/{router}', [MikrotikController::class, 'update'])->middleware('permission:network.routers')->middleware('permission:network.configure,network.edit')->name('mikrotik.update');
            Route::delete('/mikrotik/{router}', [MikrotikController::class, 'destroy'])->middleware('permission:network.routers')->middleware('permission:network.delete')->name('mikrotik.destroy');
            Route::post('/mikrotik/{router}/sync', [MikrotikController::class, 'sync'])->middleware(['permission:network.routers', 'permission:network.configure', 'throttle:20,1,mikrotik_sync'])->name('mikrotik.sync');
            Route::get('/mikrotik/{router}/interfaces', [MikrotikController::class, 'interfaces'])->middleware('permission:network.routers')->name('mikrotik.interfaces');
            Route::get('/mikrotik/{router}/sessions', [MikrotikController::class, 'sessions'])->middleware('permission:network.routers')->name('mikrotik.sessions');
            Route::post('/mikrotik/{router}/reboot', [MikrotikController::class, 'reboot'])->middleware(['permission:network.routers', 'permission:network.reboot', 'throttle:3,1,mikrotik_reboot'])->name('mikrotik.reboot');
            Route::post('/mikrotik/{router}/shutdown', [MikrotikController::class, 'shutdown'])->middleware(['permission:network.routers', 'permission:network.reboot', 'throttle:3,1,mikrotik_shutdown'])->name('mikrotik.shutdown');
            Route::patch('/mikrotik/{router}/toggle-status', [MikrotikController::class, 'toggleStatus'])->middleware('permission:network.routers')->middleware('permission:network.configure,network.edit')->name('mikrotik.toggle-status');
            Route::get('/mikrotik/{router}/traffic-stream', [MikrotikController::class, 'trafficStream'])->middleware(['permission:network.routers', 'throttle:20,1'])->name('mikrotik.traffic-stream');
            Route::get('/mikrotik/{router}/telemetry', [MikrotikController::class, 'telemetry'])->middleware('permission:network.routers')->name('mikrotik.telemetry');
            Route::get('/mikrotik/{router}/overview', [MikrotikController::class, 'overviewSnapshot'])->middleware('permission:network.routers')->name('mikrotik.overview');
            Route::post('/mikrotik/{router}/backup', [MikrotikController::class, 'backup'])->middleware(['permission:network.routers', 'permission:network.configure', 'throttle:5,1,mikrotik_backup'])->name('mikrotik.backup');
            Route::get('/mikrotik/{router}/export-config', [MikrotikController::class, 'exportConfig'])->middleware(['permission:network.routers', 'permission:network.configure', 'throttle:10,1,mikrotik_export'])->name('mikrotik.export-config');

            // NAS & FreeRADIUS Management
            Route::get('/nas', [NasController::class, 'index'])->middleware('permission:network.radius')->name('nas');
            Route::get('/nas/create', [NasController::class, 'create'])->middleware('permission:network.radius')->middleware('permission:network.configure,network.create')->name('nas.create');
            Route::post('/nas', [NasController::class, 'store'])->middleware('permission:network.radius')->middleware('permission:network.configure,network.create')->name('nas.store');
            Route::get('/nas/freeradius-config', [NasController::class, 'downloadClientsConf'])->middleware('permission:network.radius')->middleware(['permission:network.radius_export', 'throttle:6,1'])->name('nas.config');
            Route::get('/nas/{nas}', [NasController::class, 'show'])->whereNumber('nas')->middleware('permission:network.radius')->name('nas.show');
            Route::get('/nas/{nas}/edit', [NasController::class, 'edit'])->middleware('permission:network.radius')->middleware('permission:network.configure,network.edit')->name('nas.edit');
            Route::put('/nas/{nas}', [NasController::class, 'update'])->middleware('permission:network.radius')->middleware('permission:network.configure,network.edit')->name('nas.update');
            Route::delete('/nas/{nas}', [NasController::class, 'destroy'])->middleware('permission:network.radius')->middleware('permission:network.delete')->name('nas.destroy');
            Route::patch('/nas/{nas}/toggle-status', [NasController::class, 'toggleStatus'])->middleware('permission:network.radius')->middleware('permission:network.configure,network.edit')->name('nas.toggle-status');
            Route::post('/nas/{nas}/test-coa', [NasController::class, 'testCoA'])->middleware('permission:network.radius')->middleware(['permission:network.radius_diagnose', 'throttle:6,1'])->name('nas.test-coa');

            // Bandwidth & Internet Packages Management
            Route::get('/packages', [InternetPackageController::class, 'index'])->middleware('permission:network.packages')->name('packages');
            Route::get('/packages/create', [InternetPackageController::class, 'create'])->middleware('permission:network.packages')->middleware('permission:network.configure,network.create')->name('packages.create');
            Route::post('/packages', [InternetPackageController::class, 'store'])->middleware('permission:network.packages')->middleware('permission:network.configure,network.create')->name('packages.store');
            Route::post('/packages/import-mikrotik', [InternetPackageController::class, 'importFromMikrotik'])->middleware('permission:network.packages')->middleware('permission:network.configure,network.create')->name('packages.import-mikrotik');
            Route::get('/packages/router-pools/{routerId}', [InternetPackageController::class, 'getRouterIpPools'])->middleware('permission:network.packages')->name('packages.router-pools');
            Route::get('/packages/{package}/edit', [InternetPackageController::class, 'edit'])->middleware('permission:network.packages')->middleware('permission:network.configure,network.edit')->name('packages.edit');
            Route::put('/packages/{package}', [InternetPackageController::class, 'update'])->middleware('permission:network.packages')->middleware('permission:network.configure,network.edit')->name('packages.update');
            Route::delete('/packages/{package}', [InternetPackageController::class, 'destroy'])->middleware('permission:network.packages')->middleware('permission:network.delete')->name('packages.destroy');
            Route::patch('/packages/{package}/toggle-status', [InternetPackageController::class, 'toggleStatus'])->middleware('permission:network.packages')->middleware('permission:network.configure,network.edit')->name('packages.toggle-status');
            Route::post('/packages/{package}/sync', [InternetPackageController::class, 'syncMikrotik'])->middleware('permission:network.packages')->middleware('permission:network.configure')->name('packages.sync');

            // OLT & Optical Network Infrastructure
            Route::get('/olt', [OltController::class, 'index'])->middleware('permission:network.olts_onus')->name('olt');
            Route::get('/olt/create', [OltController::class, 'create'])->middleware('permission:network.olts_onus')->middleware('permission:network.configure,network.create')->name('olt.create');
            Route::post('/olt', [OltController::class, 'store'])->middleware('permission:network.olts_onus')->middleware('permission:network.configure,network.create')->name('olt.store');
            Route::post('/olt/test-connection', [OltController::class, 'testConnection'])->middleware('permission:network.olts_onus')->name('olt.test');
            Route::get('/olt/{olt}', [OltController::class, 'show'])->middleware('permission:network.olts_onus')->name('olt.show');
            Route::get('/olt/{olt}/edit', [OltController::class, 'edit'])->middleware('permission:network.olts_onus')->middleware('permission:network.configure,network.edit')->name('olt.edit');
            Route::put('/olt/{olt}', [OltController::class, 'update'])->middleware('permission:network.olts_onus')->middleware('permission:network.configure,network.edit')->name('olt.update');
            Route::delete('/olt/{olt}', [OltController::class, 'destroy'])->middleware('permission:network.olts_onus')->middleware('permission:network.delete')->name('olt.destroy');
            Route::post('/olt/{olt}/sync', [OltController::class, 'sync'])->middleware('permission:network.olts_onus')->middleware('permission:network.configure')->name('olt.sync');
            Route::post('/olt/{olt}/reboot-onu', [OltController::class, 'rebootOnu'])->middleware('permission:network.olts_onus')->middleware('permission:network.reboot')->name('olt.reboot-onu');
            Route::get('/olt/{olt}/autofind', [OltController::class, 'autofind'])->middleware('permission:network.olts_onus')->name('olt.autofind');
            Route::get('/olt/{olt}/telemetry', [OltController::class, 'telemetry'])->middleware('permission:network.olts_onus')->name('olt.telemetry');
            Route::get('/olt/{olt}/port-stats', [OltController::class, 'portStats'])->middleware('permission:network.olts_onus')->name('olt.port-stats');
            Route::post('/olt/{olt}/port-stats/reset', [OltController::class, 'resetPortStats'])->middleware('permission:network.olts_onus')->middleware('permission:network.configure')->name('olt.port-stats.reset');
            Route::get('/onu', [OnuController::class, 'index'])->middleware('permission:network.olts_onus')->name('onu');
            Route::get('/onu/operations/{operation}', [OnuController::class, 'operationStatus'])->middleware('permission:network.olts_onus')->name('onu.operation-status');
            Route::post('/onu/sync-all', [OnuController::class, 'syncAll'])->middleware('permission:network.olts_onus')->middleware('permission:network.configure')->name('onu.sync-all');
            Route::post('/onu/auto-link', [OnuController::class, 'autoLink'])->middleware('permission:network.olts_onus')->middleware('permission:network.configure')->name('onu.auto-link');
            Route::delete('/onu/bulk-delete-offline', [OnuController::class, 'bulkDeleteOffline'])->middleware('permission:network.olts_onus')->middleware('permission:network.delete')->name('onu.bulk-delete-offline');
            Route::get('/onu/{onu}', [OnuController::class, 'show'])->middleware('permission:network.olts_onus')->name('onu.show');
            Route::put('/onu/{onu}', [OnuController::class, 'update'])->middleware(['permission:network.olts_onus', 'permission:network.configure,network.edit', 'throttle:20,1'])->name('onu.update');
            Route::post('/onu/{onu}/reboot', [OnuController::class, 'reboot'])->middleware(['permission:network.olts_onus', 'permission:network.reboot', 'throttle:6,1'])->name('onu.reboot');
            Route::post('/onu/{onu}/factory-reset', [OnuController::class, 'factoryReset'])->middleware(['permission:network.olts_onus', 'permission:network.configure', 'throttle:3,1'])->name('onu.factory-reset');
            Route::get('/onu/{onu}/optical', [OnuController::class, 'optical'])->middleware(['permission:network.olts_onus', 'throttle:20,1'])->name('onu.optical');

            // IP Pools
            Route::get('/ip-pools', [IpPoolController::class, 'index'])->middleware('permission:network.ip_pools')->name('ip-pools');
            Route::get('/ip-pools/create', [IpPoolController::class, 'create'])->middleware('permission:network.ip_pools')->middleware('permission:network.configure,network.create')->name('ip-pools.create');
            Route::post('/ip-pools', [IpPoolController::class, 'store'])->middleware('permission:network.ip_pools')->middleware('permission:network.configure,network.create')->name('ip-pools.store');
            Route::post('/ip-pools/import-mikrotik', [IpPoolController::class, 'importFromMikrotik'])->middleware('permission:network.ip_pools')->middleware('permission:network.configure,network.create')->name('ip-pools.import-mikrotik');
            Route::get('/ip-pools/{ipPool}', [IpPoolController::class, 'show'])->middleware('permission:network.ip_pools')->name('ip-pools.show');
            Route::get('/ip-pools/{ipPool}/edit', [IpPoolController::class, 'edit'])->middleware('permission:network.ip_pools')->middleware('permission:network.configure,network.edit')->name('ip-pools.edit');
            Route::put('/ip-pools/{ipPool}', [IpPoolController::class, 'update'])->middleware('permission:network.ip_pools')->middleware('permission:network.configure,network.edit')->name('ip-pools.update');
            Route::delete('/ip-pools/{ipPool}', [IpPoolController::class, 'destroy'])->middleware('permission:network.ip_pools')->middleware('permission:network.delete')->name('ip-pools.destroy');
            Route::patch('/ip-pools/{ipPool}/toggle-status', [IpPoolController::class, 'toggleStatus'])->middleware('permission:network.ip_pools')->middleware('permission:network.configure,network.edit')->name('ip-pools.toggle-status');
            Route::post('/ip-pools/{ipPool}/sync', [IpPoolController::class, 'syncMikrotik'])->middleware('permission:network.ip_pools')->middleware('permission:network.configure')->name('ip-pools.sync');

            // Simple Queues
            Route::get('/queues',                        [\App\Http\Controllers\Tenant\Network\SimpleQueueController::class, 'index'])            ->middleware('permission:network.queues')->name('queues');
            Route::post('/queues',                       [\App\Http\Controllers\Tenant\Network\SimpleQueueController::class, 'store'])            ->middleware('permission:network.queues')->middleware('permission:network.configure,network.create')->name('queues.store');
            Route::put('/queues/{simpleQueue}',          [\App\Http\Controllers\Tenant\Network\SimpleQueueController::class, 'update'])           ->middleware('permission:network.queues')->middleware('permission:network.configure,network.edit')->name('queues.update');
            Route::delete('/queues/{simpleQueue}',       [\App\Http\Controllers\Tenant\Network\SimpleQueueController::class, 'destroy'])          ->middleware('permission:network.queues')->middleware('permission:network.delete')->name('queues.destroy');
            Route::post('/queues/{simpleQueue}/sync',    [\App\Http\Controllers\Tenant\Network\SimpleQueueController::class, 'sync'])             ->middleware('permission:network.queues')->middleware('permission:network.configure')->name('queues.sync');
            Route::patch('/queues/{simpleQueue}/toggle', [\App\Http\Controllers\Tenant\Network\SimpleQueueController::class, 'toggleStatus'])     ->middleware('permission:network.queues')->middleware('permission:network.configure,network.edit')->name('queues.toggle');
            Route::post('/queues/import-mikrotik',       [\App\Http\Controllers\Tenant\Network\SimpleQueueController::class, 'importFromMikrotik'])->middleware('permission:network.queues')->middleware('permission:network.configure,network.create')->name('queues.import-mikrotik');
            Route::post('/queues/sync-all',              [\App\Http\Controllers\Tenant\Network\SimpleQueueController::class, 'syncAll'])             ->middleware('permission:network.queues')->middleware('permission:network.configure')->name('queues.sync-all');
            Route::get('/queues/queue-types/{router}',   [\App\Http\Controllers\Tenant\Network\SimpleQueueController::class, 'queueTypes'])->middleware('permission:network.queues')->name('queues.queue-types');

            // VLANs & Network Map
            Route::get('/vlans', [VlanController::class, 'index'])->middleware('permission:network.vlans')->name('vlans');
            Route::get('/vlans/create', [VlanController::class, 'create'])->middleware('permission:network.vlans')->middleware('permission:network.configure,network.create')->name('vlans.create');
            Route::post('/vlans', [VlanController::class, 'store'])->middleware('permission:network.vlans')->middleware('permission:network.configure,network.create')->name('vlans.store');
            Route::post('/vlans/import-mikrotik', [VlanController::class, 'importFromMikrotik'])->middleware('permission:network.vlans')->middleware('permission:network.configure,network.create')->name('vlans.import-mikrotik');
            Route::get('/vlans/router-interfaces/{router}', [VlanController::class, 'getRouterInterfaces'])->middleware('permission:network.vlans')->name('vlans.router-interfaces');
            Route::get('/vlans/{vlan}/edit', [VlanController::class, 'edit'])->middleware('permission:network.vlans')->middleware('permission:network.configure,network.edit')->name('vlans.edit');
            Route::get('/vlans/{vlan}', [VlanController::class, 'show'])->middleware('permission:network.vlans')->name('vlans.show');
            Route::put('/vlans/{vlan}', [VlanController::class, 'update'])->middleware('permission:network.vlans')->middleware('permission:network.configure,network.edit')->name('vlans.update');
            Route::delete('/vlans/{vlan}', [VlanController::class, 'destroy'])->middleware('permission:network.vlans')->middleware('permission:network.delete')->name('vlans.destroy');
            Route::patch('/vlans/{vlan}/toggle-status', [VlanController::class, 'toggleStatus'])->middleware('permission:network.vlans')->middleware('permission:network.configure,network.edit')->name('vlans.toggle-status');
            Route::post('/vlans/{vlan}/sync', [VlanController::class, 'syncMikrotik'])->middleware('permission:network.vlans')->middleware('permission:network.configure')->name('vlans.sync');
            Route::get('/map', [NetworkMapController::class, 'index'])->middleware('permission:network.map')->name('map');
        });

        // Reseller Network Management (Prefix: admin/resellers)
        Route::prefix('admin/resellers')->name('tenant.resellers.')->group(function () {
            // 2. Subscriptions & Billing (Panel Licenses & Renewals)
            Route::get('/subscriptions', [ResellerSubscriptionController::class, 'index'])->middleware('permission:resellers.subscriptions')->name('subscriptions');
            Route::post('/subscriptions/renew', [ResellerSubscriptionController::class, 'renew'])->middleware('permission:resellers.subscriptions,resellers.billing')->name('subscriptions.renew');
            Route::post('/subscriptions/generate-bills', [ResellerSubscriptionController::class, 'generateMonthlyBills'])->middleware('permission:resellers.subscriptions,resellers.billing')->name('subscriptions.generate-bills');
            Route::post('/subscriptions/update-charge', [ResellerSubscriptionController::class, 'updatePanelCharge'])->middleware('permission:resellers.subscriptions,resellers.billing')->name('subscriptions.update-charge');
            Route::post('/subscriptions/{id}/toggle-status', [ResellerSubscriptionController::class, 'togglePanelStatus'])->whereNumber('id')->middleware('permission:resellers.subscriptions,resellers.billing')->name('subscriptions.toggle-status');

            // 3. Invoices & Receipts (Subscription & Bandwidth Invoices)
            Route::get('/invoices', [ResellerInvoiceController::class, 'index'])->middleware('permission:resellers.billing')->name('invoices');
            Route::post('/invoices/{id}/pay', [ResellerInvoiceController::class, 'recordPayment'])->whereNumber('id')->middleware('permission:resellers.billing')->name('invoices.pay');
            Route::delete('/invoices/{id}', [ResellerInvoiceController::class, 'destroy'])->whereNumber('id')->middleware('permission:resellers.billing')->name('invoices.destroy');

            // 4. Wallets & Balances (Prepaid Balances, Credit Limits & Overdrafts)
            Route::get('/wallets', [ResellerWalletController::class, 'index'])->middleware('permission:resellers.wallet')->name('wallets');
            Route::post('/wallets/adjust', [ResellerWalletController::class, 'adjustBalance'])->middleware('permission:resellers.wallet')->name('wallets.adjust');
            Route::post('/wallets/credit-limit', [ResellerWalletController::class, 'updateCreditLimit'])->middleware('permission:resellers.wallet')->name('wallets.credit-limit');

            // 5. Recharge & Adjustment Ledger (Audit Logs & Transaction Vouchers)
            Route::get('/ledger', [ResellerLedgerController::class, 'index'])->middleware('permission:resellers.ledger')->name('ledger');

            // 6. Recharge History & Payment Requests (Online PGW, Bank & Cash Top-ups)
            Route::get('/recharge', [ResellerRechargeController::class, 'index'])->middleware('permission:resellers.recharge')->name('recharge');
            Route::post('/recharge', [ResellerRechargeController::class, 'store'])->middleware('permission:resellers.recharge,resellers.wallet')->name('recharge.store');
            Route::post('/recharge/{id}/approve', [ResellerRechargeController::class, 'approve'])->whereNumber('id')->middleware('permission:resellers.recharge,resellers.wallet')->name('recharge.approve');
            Route::post('/recharge/{id}/reject', [ResellerRechargeController::class, 'reject'])->whereNumber('id')->middleware('permission:resellers.recharge,resellers.wallet')->name('recharge.reject');
            Route::get('/recharge/{id}/receipt', [ResellerRechargeController::class, 'receipt'])->whereNumber('id')->middleware('permission:resellers.recharge,resellers.wallet')->name('recharge.receipt');

            // 7. Bandwidth Allocation & Wholesale MRTG (Committed CIR, Burstable MIR, VLAN & Router Simple Queues)
            Route::get('/bandwidth', [ResellerBandwidthController::class, 'index'])->middleware('permission:resellers.bandwidth')->name('bandwidth');
            Route::get('/capacity', [ResellerBandwidthController::class, 'capacity'])->middleware('permission:resellers.capacity')->name('capacity');
            Route::post('/bandwidth', [ResellerBandwidthController::class, 'saveAllocation'])->middleware('permission:resellers.bandwidth')->name('bandwidth.save');
            Route::post('/bandwidth/{id}/sync', [ResellerBandwidthController::class, 'syncMikrotik'])->whereNumber('id')->middleware('permission:resellers.bandwidth')->name('bandwidth.sync');
            Route::post('/bandwidth/{id}/toggle-status', [ResellerBandwidthController::class, 'toggleStatus'])->whereNumber('id')->middleware('permission:resellers.bandwidth')->name('bandwidth.toggle-status');
            Route::delete('/bandwidth/{id}', [ResellerBandwidthController::class, 'deleteAllocation'])->whereNumber('id')->middleware('permission:resellers.bandwidth')->name('bandwidth.delete');
            Route::post('/bandwidth/generate-bills', [ResellerBandwidthController::class, 'generateMonthlyBills'])->middleware('permission:resellers.billing')->name('bandwidth.generate-bills');
            Route::get('/bandwidth/invoices/{id}', [ResellerBandwidthController::class, 'showInvoice'])->whereNumber('id')->middleware('permission:resellers.billing')->name('bandwidth.invoice.show');
            Route::post('/bandwidth/invoices/{id}/pay', [ResellerBandwidthController::class, 'collectPayment'])->whereNumber('id')->middleware('permission:resellers.billing')->name('bandwidth.invoice.pay');
            Route::get('/bandwidth/invoices/{id}/receipt', [ResellerBandwidthController::class, 'printReceipt'])->whereNumber('id')->middleware('permission:resellers.billing')->name('bandwidth.invoice.receipt');

            // 7b. Wholesale Bandwidth Rate Plans / Tariff Cards
            Route::get('/bandwidth-plans', [ResellerBandwidthPlanController::class, 'index'])->middleware('permission:resellers.bandwidth')->name('bandwidth-plans');
            Route::post('/bandwidth-plans', [ResellerBandwidthPlanController::class, 'store'])->middleware('permission:resellers.bandwidth')->name('bandwidth-plans.store');
            Route::post('/bandwidth-plans/{id}', [ResellerBandwidthPlanController::class, 'update'])->whereNumber('id')->middleware('permission:resellers.bandwidth')->name('bandwidth-plans.update');
            Route::post('/bandwidth-plans/{id}/toggle-status', [ResellerBandwidthPlanController::class, 'toggleStatus'])->whereNumber('id')->middleware('permission:resellers.bandwidth')->name('bandwidth-plans.toggle-status');
            Route::delete('/bandwidth-plans/{id}', [ResellerBandwidthPlanController::class, 'destroy'])->whereNumber('id')->middleware('permission:resellers.bandwidth')->name('bandwidth-plans.destroy');

            // 1. Reseller Directory & Onboarding (All Resellers List, Contact Details & Profiles)
            Route::get('/', [ResellerDirectoryController::class, 'index'])->middleware('permission:resellers.view')->name('index');
            Route::get('/import', [ResellerDirectoryController::class, 'importView'])->middleware('permission:resellers.import,resellers.create')->name('import');
            Route::post('/import', [ResellerDirectoryController::class, 'importProcess'])->middleware('permission:resellers.import,resellers.create')->name('import.process');
            Route::get('/import-template', [ResellerDirectoryController::class, 'downloadSampleTemplate'])->middleware('permission:resellers.import,resellers.create')->name('import-template');
            Route::post('/', [ResellerDirectoryController::class, 'store'])->middleware('permission:resellers.create')->name('store');
            Route::get('/{reseller}', [ResellerDirectoryController::class, 'show'])->whereNumber('reseller')->middleware('permission:resellers.view')->name('show');
            Route::put('/{reseller}', [ResellerDirectoryController::class, 'update'])->whereNumber('reseller')->middleware('permission:resellers.edit')->name('update');
            Route::delete('/{reseller}', [ResellerDirectoryController::class, 'destroy'])->whereNumber('reseller')->middleware('permission:resellers.delete')->name('destroy');
            Route::post('/{reseller}/toggle-status', [ResellerDirectoryController::class, 'toggleStatus'])->whereNumber('reseller')->middleware('permission:resellers.edit')->name('toggle-status');
            Route::post('/{reseller}/adjust-wallet', [ResellerDirectoryController::class, 'adjustWallet'])->whereNumber('reseller')->middleware('permission:resellers.wallet')->name('adjust-wallet');
            Route::post('/{reseller}/portal-login', [ResellerDirectoryController::class, 'portalLogin'])->whereNumber('reseller')->middleware('permission:resellers.portal')->name('portal-login');
            Route::post('/{reseller}/portal-invitation', [ResellerDirectoryController::class, 'portalInvitation'])->whereNumber('reseller')->middleware(['permission:resellers.portal', 'throttle:6,1'])->name('portal-invitation');
        });

        // 10. System Users & Login Accounts (Prefix: admin/users)
        Route::prefix('admin/users')->name('tenant.users.')->group(function () {
            Route::middleware('permission:settings.rbac,users.view')->group(function () {
                Route::get('/', [\App\Http\Controllers\Tenant\Settings\TenantUserController::class, 'index'])->name('index');
                Route::get('/export', [\App\Http\Controllers\Tenant\Settings\TenantUserController::class, 'exportCsv'])->name('export');
                Route::get('/print', [\App\Http\Controllers\Tenant\Settings\TenantUserController::class, 'printReport'])->name('print');
                Route::get('/{id}', [\App\Http\Controllers\Tenant\Settings\TenantUserController::class, 'show'])->whereNumber('id')->name('show');
            });
            Route::post('/', [\App\Http\Controllers\Tenant\Settings\TenantUserController::class, 'store'])->middleware('permission:settings.rbac,users.create')->name('store');
            Route::middleware('permission:settings.rbac,users.edit')->group(function () {
                Route::put('/{id}', [\App\Http\Controllers\Tenant\Settings\TenantUserController::class, 'update'])->whereNumber('id')->name('update');
                Route::post('/{id}/toggle-status', [\App\Http\Controllers\Tenant\Settings\TenantUserController::class, 'toggleStatus'])->whereNumber('id')->name('toggle-status');
                Route::post('/{id}/reset-password', [\App\Http\Controllers\Tenant\Settings\TenantUserController::class, 'resetPassword'])->whereNumber('id')->name('reset-password');
            });
            Route::delete('/{id}', [\App\Http\Controllers\Tenant\Settings\TenantUserController::class, 'destroy'])->whereNumber('id')->middleware('permission:settings.rbac,users.delete')->name('destroy');
        });

        // 4. Staff Management & HRM Routes (Prefix: admin/staff)
        Route::prefix('admin/staff')->name('tenant.staff.')->group(function () {
            Route::middleware('permission:staff.view')->group(function () {
                Route::get('/', [TenantStaffController::class, 'index'])->name('index');
                Route::get('/isp', [TenantStaffController::class, 'ispStaff'])->name('isp');
                Route::get('/resellers', [TenantStaffController::class, 'resellerRoster'])->name('resellers');
                Route::get('/{staff}', [TenantStaffController::class, 'show'])->whereNumber('staff')->name('show');
            });

            Route::get('/logs', [TenantStaffController::class, 'activityLogs'])->middleware('permission:staff.logs')->name('logs');
            Route::get('/commissions', [TenantStaffController::class, 'commissions'])->middleware('permission:staff.commissions')->name('commissions');

            Route::middleware('permission:staff.attendance')->group(function () {
                Route::get('/attendance', [TenantStaffController::class, 'attendance'])->name('attendance');
                Route::post('/attendance/mark', [TenantStaffController::class, 'markAttendance'])->name('attendance.mark');
                Route::post('/attendance/punch', [TenantStaffController::class, 'quickPunch'])->name('attendance.punch');
                Route::get('/attendance/export', [TenantStaffController::class, 'exportAttendanceCsv'])->name('attendance.export');
            });

            Route::post('/', [TenantStaffController::class, 'store'])->middleware('permission:staff.create')->name('store');

            Route::middleware('permission:staff.edit')->group(function () {
                Route::put('/{staff}', [TenantStaffController::class, 'update'])->whereNumber('staff')->name('update');
                Route::post('/{staff}/toggle-status', [TenantStaffController::class, 'toggleStatus'])->whereNumber('staff')->name('toggle-status');
                Route::post('/{staff}/reset-password', [TenantStaffController::class, 'resetPassword'])->whereNumber('staff')->name('reset-password');
            });

            Route::delete('/{staff}', [TenantStaffController::class, 'destroy'])->whereNumber('staff')->middleware('permission:staff.delete')->name('destroy');
        });

        // 4b. Field Bill Collector Hub Routes (Prefix: admin/collector)
        Route::prefix('admin/collector')->name('tenant.collector.')->middleware('permission:billing.collect,billing.cash_handover,billing.handover_approve')->group(function () {
            Route::get('/dashboard', fn() => redirect()->route('tenant.dashboard'))->name('dashboard');
            Route::middleware('permission:billing.collect')->group(function () {
                Route::get('/due-customers', [TenantCollectorDashboardController::class, 'dueCustomers'])->name('due-customers');
                Route::get('/due-customers/print', [TenantCollectorDashboardController::class, 'printDueSheet'])->name('due-customers.print');
                Route::get('/collect/{customer}', [TenantCollectorDashboardController::class, 'showCollectPage'])->whereNumber('customer')->name('collect-page');
                Route::get('/receipt/{payment}', [TenantCollectorDashboardController::class, 'showThermalReceipt'])->whereNumber('payment')->name('receipt');
                Route::post('/collect', [TenantCollectorPaymentController::class, 'collectBill'])->name('collect');
                Route::post('/collect-bill', [TenantCollectorPaymentController::class, 'collectBill'])->name('collect-bill');
            });

            Route::middleware('permission:billing.cash_handover')->group(function () {
                Route::get('/handover', [TenantCollectorDashboardController::class, 'handover'])->name('handover');
                Route::post('/handover', [TenantCollectorDashboardController::class, 'submitHandover'])->name('handover.submit');
                Route::post('/handover/store', [TenantCollectorDashboardController::class, 'submitHandover'])->name('handover.store');
                Route::get('/handover/{id}', [TenantCollectorDashboardController::class, 'showHandover'])->whereNumber('id')->name('handover.show');
            });

            Route::middleware('permission:billing.handover_approve')->group(function () {
                Route::post('/handover/{id}/approve', [TenantCollectorDashboardController::class, 'approveHandover'])->whereNumber('id')->name('handover.approve');
                Route::post('/handover/{id}/update', [TenantCollectorDashboardController::class, 'updateHandover'])->whereNumber('id')->name('handover.update');
                Route::post('/handover/{id}/delete', [TenantCollectorDashboardController::class, 'deleteHandover'])->whereNumber('id')->name('handover.delete');
            });
        });

        // 4c. Direct Collector Handover Aliases (Prefix: collector)
        Route::prefix('collector')->middleware('permission:billing.cash_handover,billing.handover_approve')->group(function () {
            Route::middleware('permission:billing.cash_handover')->group(function () {
                Route::get('/handover', [TenantCollectorDashboardController::class, 'handover']);
                Route::post('/handover', [TenantCollectorDashboardController::class, 'submitHandover']);
                Route::post('/handover/store', [TenantCollectorDashboardController::class, 'submitHandover']);
                Route::get('/handover/{id}', [TenantCollectorDashboardController::class, 'showHandover'])->whereNumber('id');
            });
            Route::middleware('permission:billing.handover_approve')->group(function () {
                Route::post('/handover/{id}/approve', [TenantCollectorDashboardController::class, 'approveHandover'])->whereNumber('id');
                Route::post('/handover/{id}/update', [TenantCollectorDashboardController::class, 'updateHandover'])->whereNumber('id');
                Route::post('/handover/{id}/delete', [TenantCollectorDashboardController::class, 'deleteHandover'])->whereNumber('id');
            });
        });

        // 5. Customer Management (CRM & Subscribers) Routes (Prefix: admin/customers)
        Route::prefix('admin/customers')->name('tenant.customers.')->group(function () {
            Route::middleware('permission:customers.view')->group(function () {
                Route::get('/', [TenantCustomerController::class, 'index'])->name('index');
                Route::get('/direct', [TenantCustomerController::class, 'index'])->defaults('scope', 'isp')->name('direct');
                Route::get('/due', [TenantCustomerController::class, 'index'])->defaults('status', 'due')->name('due');
                Route::get('/expired', [TenantCustomerController::class, 'index'])->defaults('status', 'expired')->name('expired');
                Route::get('/expired-60-days', [TenantCustomerController::class, 'index'])->defaults('status', 'expired_60')->name('expired-60');
                Route::get('/disconnected', [TenantCustomerController::class, 'index'])->defaults('status', 'disconnected')->name('disconnected');
                Route::get('/quick-search', [TenantCustomerController::class, 'quickSearch'])->name('quick-search');
                Route::get('/{customer}', [TenantCustomerController::class, 'show'])->whereNumber('customer')->name('show');
            });

            // Coverage Zones & Areas Dedicated Routes
            Route::middleware('permission:customers.zones')->group(function () {
                Route::get('/zones', [TenantCoverageZoneController::class, 'index'])->name('zones');
                Route::get('/zones/import-template', [TenantCoverageZoneController::class, 'downloadSampleTemplate'])->name('zones.import-template');
                Route::post('/zones/import', [TenantCoverageZoneController::class, 'importProcess'])->name('zones.import');
                Route::post('/zones', [TenantCoverageZoneController::class, 'store'])->name('zones.store');
                Route::put('/zones/{id}', [TenantCoverageZoneController::class, 'update'])->whereNumber('id')->name('zones.update');
                Route::delete('/zones/{id}', [TenantCoverageZoneController::class, 'destroy'])->whereNumber('id')->name('zones.destroy');
                Route::post('/zones/{id}/toggle-status', [TenantCoverageZoneController::class, 'toggleStatus'])->whereNumber('id')->name('zones.toggle-status');
                Route::post('/zones/{id}/sub-areas', [TenantCoverageZoneController::class, 'updateSubAreas'])->whereNumber('id')->name('zones.sub-areas');
            });

            // Live Online Sessions & Traffic
            Route::middleware('permission:customers.online')->group(function () {
                Route::get('/online', [TenantCustomerController::class, 'index'])->defaults('online_status', 'online')->name('online');
                Route::post('/sync-online-sessions', [TenantCustomerController::class, 'syncOnlineSessions'])->name('sync-online');
            });
            Route::middleware('permission:customers.view,customers.online')->group(function () {
                Route::post('/{customer}/ping', [TenantCustomerController::class, 'pingCustomer'])->whereNumber('customer')->name('ping');
                Route::post('/batch-traffic', [TenantCustomerController::class, 'getBatchTraffic'])->name('batch-traffic');
                Route::get('/{customer}/traffic', [TenantCustomerController::class, 'getTraffic'])->whereNumber('customer')->name('traffic');
                Route::get('/{customer}/usage-history', [TenantCustomerController::class, 'getUsageHistory'])->whereNumber('customer')->name('usage-history');
            });
            Route::post('/{customer}/kick-session', [TenantCustomerController::class, 'kickSession'])->middleware('permission:network.disconnect_user,customers.online')->whereNumber('customer')->name('kick-session');

            // Create / Import / Export / Analytics / Portal
            Route::middleware('permission:customers.create')->group(function () {
                Route::get('/create', [TenantCustomerController::class, 'create'])->name('create');
                Route::post('/', [TenantCustomerController::class, 'store'])->name('store');
            });
            Route::middleware('permission:customers.import,customers.create')->group(function () {
                Route::get('/import-template', [TenantCustomerController::class, 'downloadSampleTemplate'])->name('import-template');
                Route::post('/import', [TenantCustomerController::class, 'importCsv'])->name('import');
                Route::get('/mikrotik-import-preview', [TenantCustomerController::class, 'previewMikrotikImport'])->name('mikrotik-import-preview');
                Route::post('/import-from-mikrotik', [TenantCustomerController::class, 'importFromMikrotik'])->name('import-from-mikrotik');
            });
            Route::get('/export', [TenantCustomerController::class, 'exportCsv'])->middleware('permission:customers.export')->name('export');
            Route::get('/monthly-analytics', [TenantCustomerController::class, 'monthlyAnalytics'])->middleware('permission:customers.analytics')->name('monthly-analytics');
            Route::middleware('permission:customers.portal')->group(function () {
                Route::post('/{customer}/portal-password/reset', [TenantCustomerController::class, 'resetPortalPassword'])->whereNumber('customer')->name('portal-password.reset');
                Route::post('/{customer}/portal-login', [TenantCustomerController::class, 'portalLogin'])->whereNumber('customer')->name('portal-login');
            });

            // Edit / Status / Delete
            Route::middleware('permission:customers.edit')->group(function () {
                Route::get('/{customer}/edit', [TenantCustomerController::class, 'edit'])->whereNumber('customer')->name('edit');
                Route::put('/{customer}', [TenantCustomerController::class, 'update'])->whereNumber('customer')->name('update');
                Route::post('/{customer}/renew', [TenantCustomerController::class, 'renewSubscription'])->whereNumber('customer')->name('renew');
                Route::post('/{customer}/sync-mikrotik', [TenantCustomerController::class, 'syncMikrotik'])->whereNumber('customer')->name('sync-mikrotik');
                Route::post('/sync-all-mikrotik', [TenantCustomerController::class, 'syncAllMikrotik'])->name('sync-all-mikrotik');
                Route::post('/two-way-sync', [TenantCustomerController::class, 'twoWaySmartSync'])->name('two-way-sync');
                Route::post('/{customer}/update-pppoe', [TenantCustomerController::class, 'updatePppoe'])->whereNumber('customer')->name('update-pppoe');
                Route::post('/{customer}/update-package', [TenantCustomerController::class, 'updatePackage'])->whereNumber('customer')->name('update-package');
                Route::post('/{customer}/transfer-reseller', [TenantCustomerController::class, 'transferReseller'])->whereNumber('customer')->name('transfer-reseller');
                Route::post('/{customer}/update-note', [TenantCustomerController::class, 'updateNote'])->whereNumber('customer')->name('update-note');
            });
            Route::middleware('permission:customers.status_toggle,customers.edit')->group(function () {
                Route::post('/{customer}/toggle-status', [TenantCustomerController::class, 'toggleStatus'])->whereNumber('customer')->name('toggle-status');
                Route::post('/{customer}/toggle-mikrotik', [TenantCustomerController::class, 'toggleMikrotikSecret'])->whereNumber('customer')->name('toggle-mikrotik');
                Route::post('/{customer}/update-status', [TenantCustomerController::class, 'updateStatus'])->whereNumber('customer')->name('update-status');
            });
            Route::delete('/{customer}', [TenantCustomerController::class, 'destroy'])->middleware('permission:customers.delete')->whereNumber('customer')->name('destroy');

            // Financial & Collection Actions on Customers
            Route::post('/{customer}/update-monthly-bill', [TenantCustomerController::class, 'updateMonthlyBill'])->middleware('permission:billing.invoices')->whereNumber('customer')->name('update-monthly-bill');
            Route::post('/{customer}/update-billing-cycle', [TenantCustomerController::class, 'updateBillingCycle'])->middleware('permission:billing.invoices')->whereNumber('customer')->name('update-billing-cycle');
            Route::post('/{customer}/update-balance', [TenantCustomerController::class, 'updateBalance'])->middleware('permission:billing.invoices')->whereNumber('customer')->name('update-balance');
            Route::get('/bulk-payments', [TenantCustomerPaymentController::class, 'bulkPaymentPage'])->middleware('permission:billing.collect')->name('bulk-payments');
            Route::get('/bulk-payments/print', [TenantCustomerPaymentController::class, 'printBulkPayments'])->middleware('permission:billing.collect,billing.export')->name('bulk-payments.print');
            Route::post('/bulk-payments/process', [TenantCustomerPaymentController::class, 'processBulkPayment'])->middleware('permission:billing.collect')->name('bulk-payments.process');
            Route::post('/bulk-pay-bills', [TenantCustomerPaymentController::class, 'processBulkPayment'])->middleware('permission:billing.collect')->name('bulk-pay-bills');
            Route::post('/{customer}/pay-bill', [TenantCustomerPaymentController::class, 'receivePayment'])->middleware('permission:billing.collect')->whereNumber('customer')->name('pay-bill');
            Route::get('/payments/{payment}/receipt', [TenantCustomerPaymentController::class, 'printReceipt'])->middleware('permission:customers.view,billing.collect')->whereNumber('payment')->name('payments.receipt');
            Route::get('/{customer}/payments', [TenantCustomerPaymentController::class, 'history'])->middleware('permission:customers.view,billing.collect')->whereNumber('customer')->name('payments.history');
        });

        // Billing & Finance (Prefix: admin/finance)
        Route::prefix('admin/finance')->name('tenant.finance.')->group(function () {
            // 1. Customer Invoices & Billing Catch-Up
            Route::middleware('permission:billing.catchup')->group(function () {
                Route::get('/billing-catchup', [TenantCustomerInvoiceController::class, 'billingCatchUp'])->name('billing-catchup');
                Route::post('/billing-catchup/execute', [TenantCustomerInvoiceController::class, 'executeBillingCatchUp'])->name('billing-catchup.execute');
            });
            Route::middleware('permission:billing.invoices')->group(function () {
                Route::get('/invoices', [TenantCustomerInvoiceController::class, 'index'])->name('invoices');
                Route::get('/invoices/{id}', [TenantCustomerInvoiceController::class, 'show'])->whereNumber('id')->name('invoices.show');
            });
            Route::middleware('permission:billing.invoices_create')->group(function () {
                Route::post('/invoices', [TenantCustomerInvoiceController::class, 'store'])->name('invoices.store');
                Route::post('/invoices/generate-monthly', [TenantCustomerInvoiceController::class, 'generateMonthlyInvoices'])->name('invoices.generate-monthly');
            });
            Route::post('/invoices/{id}/pay', [TenantCustomerInvoiceController::class, 'recordPayment'])->middleware('permission:billing.collect')->whereNumber('id')->name('invoices.pay');
            Route::middleware('permission:billing.invoices_delete')->group(function () {
                Route::post('/invoices/{id}/cancel', [TenantCustomerInvoiceController::class, 'cancel'])->whereNumber('id')->name('invoices.cancel');
                Route::delete('/invoices/{id}', [TenantCustomerInvoiceController::class, 'destroy'])->whereNumber('id')->name('invoices.destroy');
            });

            // 2. Payment Collections & Receipts
            Route::get('/payments', [TenantCustomerPaymentReceiptController::class, 'index'])->middleware('permission:billing.invoices,billing.collect')->name('payments');
            Route::post('/payments', [TenantCustomerPaymentReceiptController::class, 'store'])->middleware('permission:billing.collect')->name('payments.store');
            Route::get('/payments/export', [TenantCustomerPaymentReceiptController::class, 'exportCsv'])->middleware('permission:billing.export,billing.collect')->name('payments.export');
            Route::get('/payments/{id}', [TenantCustomerPaymentReceiptController::class, 'show'])->middleware('permission:billing.invoices,billing.collect')->whereNumber('id')->name('payments.show');
            Route::middleware('permission:billing.payments_approve')->group(function () {
                Route::post('/payments/{id}/sms', [TenantCustomerPaymentReceiptController::class, 'sendSms'])->whereNumber('id')->name('payments.sms');
                Route::post('/payments/{id}/void', [TenantCustomerPaymentReceiptController::class, 'voidPayment'])->whereNumber('id')->name('payments.void');
                Route::post('/payments/{id}/approve', [TenantCustomerPaymentReceiptController::class, 'approvePayment'])->whereNumber('id')->name('payments.approve');
                Route::post('/payments/{id}/reject', [TenantCustomerPaymentReceiptController::class, 'rejectPayment'])->whereNumber('id')->name('payments.reject');
            });

            // 2b. Collector Collections Summary & Receipts Audit
            Route::middleware('permission:billing.collector_reports')->group(function () {
                Route::get('/collector-collections', [TenantCollectorCollectionReportController::class, 'index'])->name('collector-collections');
                Route::get('/collector-collections/export', [TenantCollectorCollectionReportController::class, 'exportCsv'])->name('collector-collections.export');
                Route::get('/collector-collections/{collector}', [TenantCollectorCollectionReportController::class, 'showDetails'])->name('collector-collections.show');
            });

            // 3. Daily Cash Handover & Closing
            Route::middleware('permission:billing.cash_handover')->group(function () {
                Route::get('/cash-handover', [TenantCashHandoverController::class, 'index'])->name('cash-handover');
                Route::post('/cash-handover', [TenantCashHandoverController::class, 'store'])->name('cash-handover.store');
                Route::get('/cash-handover/collector-cash', [TenantCashHandoverController::class, 'getCollectorPendingCash'])->name('cash-handover.collector-cash');
                Route::get('/cash-handover/{id}', [TenantCashHandoverController::class, 'show'])->whereNumber('id')->name('cash-handover.show');
            });
            Route::get('/cash-handover/export', [TenantCashHandoverController::class, 'exportCsv'])->middleware('permission:billing.export,billing.cash_handover')->name('cash-handover.export');
            Route::middleware('permission:billing.handover_approve')->group(function () {
                Route::post('/cash-handover/{id}/approve', [TenantCashHandoverController::class, 'approve'])->whereNumber('id')->name('cash-handover.approve');
                Route::post('/cash-handover/{id}/reject', [TenantCashHandoverController::class, 'reject'])->whereNumber('id')->name('cash-handover.reject');
            });

            // 3b. Collector Portal & Hub
            Route::middleware('permission:billing.collect')->group(function () {
                Route::get('/collector/dashboard', [TenantCollectorDashboardController::class, 'index'])->name('collector.dashboard');
                Route::get('/collector/due-customers', [TenantCollectorDashboardController::class, 'dueCustomers'])->name('collector.due-customers');
                Route::get('/collector/due-customers/print', [TenantCollectorDashboardController::class, 'printDueSheet'])->name('collector.due-customers.print');
                Route::get('/collector/collect/{customer}', [TenantCollectorDashboardController::class, 'showCollectPage'])->whereNumber('customer')->name('collector.collect-page');
                Route::get('/collector/receipt/{payment}', [TenantCollectorDashboardController::class, 'showThermalReceipt'])->whereNumber('payment')->name('collector.receipt');
                Route::post('/collector/collect', [TenantCollectorPaymentController::class, 'collectBill'])->name('collector.collect');
                Route::post('/collector/collect-bill', [TenantCollectorPaymentController::class, 'collectBill'])->name('collector.collect-bill');
            });
            Route::middleware('permission:billing.cash_handover')->group(function () {
                Route::get('/collector/handover', [TenantCollectorDashboardController::class, 'handover'])->name('collector.handover');
                Route::post('/collector/handover', [TenantCollectorDashboardController::class, 'submitHandover'])->name('collector.handover.submit');
                Route::get('/collector/handover/{id}', [TenantCollectorDashboardController::class, 'showHandover'])->whereNumber('id')->name('collector.handover.show');
            });
            Route::middleware('permission:billing.handover_approve')->group(function () {
                Route::post('/collector/handover/{id}/approve', [TenantCollectorDashboardController::class, 'approveHandover'])->whereNumber('id')->name('collector.handover.approve');
                Route::post('/collector/handover/{id}/update', [TenantCollectorDashboardController::class, 'updateHandover'])->whereNumber('id')->name('collector.handover.update');
                Route::post('/collector/handover/{id}/delete', [TenantCollectorDashboardController::class, 'deleteHandover'])->whereNumber('id')->name('collector.handover.delete');
                Route::delete('/collector/handover/{id}', [TenantCollectorDashboardController::class, 'deleteHandover'])->whereNumber('id')->name('collector.handover.destroy');
            });

            // 4. Reseller Wholesale Billing
            Route::middleware('permission:billing.wholesale')->group(function () {
                Route::get('/wholesale-billing', [TenantWholesaleBillingController::class, 'index'])->name('wholesale-billing');
                Route::post('/wholesale-billing', [TenantWholesaleBillingController::class, 'store'])->name('wholesale-billing.store');
                Route::post('/wholesale-billing/generate-monthly', [TenantWholesaleBillingController::class, 'generateMonthlyBills'])->name('wholesale-billing.generate-monthly');
                Route::get('/wholesale-billing/export', [TenantWholesaleBillingController::class, 'exportCsv'])->name('wholesale-billing.export');
                Route::get('/wholesale-billing/{id}', [TenantWholesaleBillingController::class, 'show'])->whereNumber('id')->name('wholesale-billing.show');
                Route::post('/wholesale-billing/{id}/pay', [TenantWholesaleBillingController::class, 'recordPayment'])->whereNumber('id')->name('wholesale-billing.pay');
                Route::post('/wholesale-billing/{id}/cancel', [TenantWholesaleBillingController::class, 'cancel'])->whereNumber('id')->name('wholesale-billing.cancel');
                Route::delete('/wholesale-billing/{id}', [TenantWholesaleBillingController::class, 'destroy'])->whereNumber('id')->name('wholesale-billing.destroy');
            });

            // 5. Online Gateway Transactions
            Route::middleware('permission:billing.gateways')->group(function () {
                Route::get('/gateway-transactions', [TenantGatewayTransactionController::class, 'index'])->name('gateway-transactions');
                Route::get('/gateway-transactions/{id}', [TenantGatewayTransactionController::class, 'show'])->whereNumber('id')->name('gateway-transactions.show');
            });
            Route::get('/gateway-transactions/export', [TenantGatewayTransactionController::class, 'exportCsv'])->middleware('permission:billing.export,billing.gateways')->name('gateway-transactions.export');
            Route::middleware('permission:billing.gateways_manage')->group(function () {
                Route::post('/gateway-transactions/{id}/verify', [TenantGatewayTransactionController::class, 'verifyStatus'])->whereNumber('id')->name('gateway-transactions.verify');
                Route::post('/gateway-transactions/{id}/refund', [TenantGatewayTransactionController::class, 'refund'])->whereNumber('id')->name('gateway-transactions.refund');
            });

            // 6. Income & Expense Accounts
            Route::middleware('permission:billing.expenses')->group(function () {
                Route::get('/expenses', [TenantExpenseAccountController::class, 'index'])->name('expenses');
                Route::get('/expenses/{id}', [TenantExpenseAccountController::class, 'show'])->whereNumber('id')->name('expenses.show');
            });
            Route::get('/expenses/export', [TenantExpenseAccountController::class, 'exportCsv'])->middleware('permission:billing.export,billing.expenses')->name('expenses.export');
            Route::middleware('permission:billing.expenses_manage')->group(function () {
                Route::post('/expenses', [TenantExpenseAccountController::class, 'store'])->name('expenses.store');
                Route::post('/expenses/category', [TenantExpenseAccountController::class, 'storeCategory'])->name('expenses.category');
                Route::post('/expenses/{id}/approve', [TenantExpenseAccountController::class, 'approve'])->whereNumber('id')->name('expenses.approve');
                Route::post('/expenses/{id}/reject', [TenantExpenseAccountController::class, 'reject'])->whereNumber('id')->name('expenses.reject');
                Route::delete('/expenses/{id}', [TenantExpenseAccountController::class, 'destroy'])->whereNumber('id')->name('expenses.destroy');
            });

            // 7. Financial Statements & General Ledger
            Route::get('/ledger', [TenantFinancialLedgerController::class, 'index'])->middleware('permission:billing.ledger')->name('ledger');
            Route::middleware('permission:billing.export,billing.ledger')->group(function () {
                Route::get('/ledger/export', [TenantFinancialLedgerController::class, 'exportCsv'])->name('ledger.export');
                Route::get('/ledger/print', [TenantFinancialLedgerController::class, 'printStatement'])->name('ledger.print');
            });
        });

        // 7. Reports & Analytics Routes (Prefix: admin/reports)
        Route::prefix('admin/reports')->name('tenant.reports.')->group(function () {
            Route::get('/revenue', [TenantRevenueReportController::class, 'index'])->middleware('permission:reports.revenue')->name('revenue');
            Route::get('/revenue/export', [TenantRevenueReportController::class, 'exportCsv'])->middleware('permission:reports.export,reports.revenue')->name('revenue.export');
            Route::get('/revenue/print', [TenantRevenueReportController::class, 'printReport'])->middleware('permission:reports.export,reports.revenue')->name('revenue.print');

            Route::get('/collection', [TenantCollectionReportController::class, 'index'])->middleware('permission:reports.collection')->name('collection');
            Route::get('/collection/export', [TenantCollectionReportController::class, 'exportCsv'])->middleware('permission:reports.export,reports.collection')->name('collection.export');
            Route::get('/collection/print', [TenantCollectionReportController::class, 'printReport'])->middleware('permission:reports.export,reports.collection')->name('collection.print');

            Route::get('/mrtg', [TenantMrtgReportController::class, 'index'])->middleware('permission:reports.mrtg')->name('mrtg');
            Route::get('/mrtg/live', [TenantMrtgReportController::class, 'liveData'])->middleware('permission:reports.mrtg')->name('mrtg.live');
            Route::get('/mrtg/export', [TenantMrtgReportController::class, 'exportCsv'])->middleware('permission:reports.export,reports.mrtg')->name('mrtg.export');
            Route::get('/mrtg/print', [TenantMrtgReportController::class, 'printReport'])->middleware('permission:reports.export,reports.mrtg')->name('mrtg.print');

            Route::get('/btrc', [TenantBtrcReportController::class, 'index'])->middleware('permission:reports.btrc')->name('btrc');
            Route::get('/btrc/export', [TenantBtrcReportController::class, 'exportCsv'])->middleware('permission:reports.export,reports.btrc')->name('btrc.export');
            Route::get('/btrc/print', [TenantBtrcReportController::class, 'printReport'])->middleware('permission:reports.export,reports.btrc')->name('btrc.print');

            Route::get('/inventory', [TenantInventoryReportController::class, 'index'])->middleware('permission:reports.inventory')->name('inventory');
            Route::get('/inventory/export', [TenantInventoryReportController::class, 'exportCsv'])->middleware('permission:reports.export,reports.inventory')->name('inventory.export');
            Route::get('/inventory/print', [TenantInventoryReportController::class, 'printReport'])->middleware('permission:reports.export,reports.inventory')->name('inventory.print');
        });

        // Subscription & Billing Routes (Prefix: admin/billing)
        Route::prefix('admin/billing')->name('tenant.billing.')->group(function () {
            Route::get('/', [TenantBillingController::class, 'dashboard'])->middleware('permission:subscription.view')->name('dashboard');
            Route::get('/invoices', [TenantBillingController::class, 'invoices'])->middleware('permission:subscription.invoices')->name('invoices');
            Route::get('/payments', [TenantBillingController::class, 'payments'])->middleware('permission:subscription.payments')->name('payments');
            Route::get('/invoices/{invoice}', [TenantBillingController::class, 'showInvoice'])->middleware('permission:subscription.invoices')->name('invoice.show');
            Route::post('/invoices/{invoice}/pay', [TenantBillingController::class, 'initiatePayment'])->middleware('permission:subscription.pay')->name('pay');
            Route::get('/payment/callback', [TenantBillingController::class, 'paymentCallback'])->name('payment.callback');
            Route::get('/suspended', [TenantBillingController::class, 'suspended'])->name('suspended');
        });

        // Upstream Bandwidth & Carrier Accounting (Prefix: admin/upstream)
        Route::prefix('admin/upstream')->name('tenant.upstream.')->group(function () {
            Route::get('/', [TenantUpstreamController::class, 'index'])->middleware('permission:upstream.view,upstream.manage')->name('index');
            Route::post('/providers', [TenantUpstreamController::class, 'storeProvider'])->middleware('permission:upstream.create,upstream.manage')->name('provider.store');
            Route::put('/providers/{id}', [TenantUpstreamController::class, 'updateProvider'])->middleware('permission:upstream.edit,upstream.manage')->whereNumber('id')->name('provider.update');
            Route::post('/providers/{id}/toggle-status', [TenantUpstreamController::class, 'toggleStatus'])->middleware('permission:upstream.edit,upstream.manage')->whereNumber('id')->name('provider.toggle-status');
            Route::delete('/providers/{id}', [TenantUpstreamController::class, 'destroyProvider'])->middleware('permission:upstream.delete,upstream.manage')->whereNumber('id')->name('provider.destroy');

            // Invoices & Bills
            Route::get('/invoices', [TenantUpstreamController::class, 'invoices'])->middleware('permission:upstream.invoices')->name('invoices');
            Route::post('/invoices', [TenantUpstreamController::class, 'storeInvoice'])->middleware('permission:upstream.invoices')->name('invoice.store');
            Route::delete('/invoices/{id}', [TenantUpstreamController::class, 'destroyInvoice'])->middleware('permission:upstream.delete,upstream.invoices')->whereNumber('id')->name('invoice.destroy');

            // Payments & Vouchers
            Route::get('/payments', [TenantUpstreamController::class, 'payments'])->middleware('permission:upstream.payments')->name('payments');
            Route::post('/payments', [TenantUpstreamController::class, 'storePayment'])->middleware('permission:upstream.payments')->name('payment.store');
            Route::get('/payments/{id}/voucher', [TenantUpstreamController::class, 'voucher'])->middleware('permission:upstream.payments')->whereNumber('id')->name('payment.voucher');
            Route::post('/payments/{id}/reverse', [TenantUpstreamController::class, 'reversePayment'])->middleware('permission:upstream.payments')->whereNumber('id')->name('payment.reverse');
            Route::delete('/payments/{id}', [TenantUpstreamController::class, 'destroyPayment'])->middleware('permission:upstream.delete,upstream.payments')->whereNumber('id')->name('payment.destroy');
        });

        // Helpdesk & Support Tickets Routes (Prefix: admin/support)
        Route::prefix('admin/support')->name('tenant.tickets.')->group(function () {
            // Support Tickets
            Route::middleware('permission:support.tickets')->group(function () {
                Route::get('/', [TenantTicketController::class, 'index'])->name('index');
                Route::get('/{ticket}', [TenantTicketController::class, 'show'])->whereNumber('ticket')->name('show');
                Route::get('/{ticket}/attachments/{attachment}', [TenantTicketController::class, 'downloadAttachment'])
                    ->whereNumber(['ticket', 'attachment'])->name('attachments.download');
                Route::post('/{ticket}/reply', [TenantTicketController::class, 'reply'])->whereNumber('ticket')->name('reply');
            });
            Route::middleware('permission:support.tickets_create')->group(function () {
                Route::get('/create', [TenantTicketController::class, 'create'])->name('create');
                Route::post('/', [TenantTicketController::class, 'store'])->name('store');
            });
            Route::middleware('permission:support.tickets_manage')->group(function () {
                Route::post('/{id}/close', [TenantTicketController::class, 'closeTicket'])->whereNumber('id')->name('close');
                Route::post('/{id}/reopen', [TenantTicketController::class, 'reopenTicket'])->whereNumber('id')->name('reopen');
                Route::delete('/{ticket}', [TenantTicketController::class, 'destroy'])->whereNumber('ticket')->name('destroy');
            });

            // 2. Assigned Field Jobs & Dispatch Roster
            Route::middleware('permission:support.field_jobs')->group(function () {
                Route::get('/field-jobs', [TenantFieldJobController::class, 'index'])->name('field-jobs');
                Route::post('/field-jobs', [TenantFieldJobController::class, 'store'])->name('field-jobs.store');
                Route::post('/field-jobs/{id}/status', [TenantFieldJobController::class, 'updateStatus'])->whereNumber('id')->name('field-jobs.status');
                Route::get('/field-jobs/{id}/print', [TenantFieldJobController::class, 'printJobSheet'])->whereNumber('id')->name('field-jobs.print');
                Route::get('/field-jobs/export', [TenantFieldJobController::class, 'exportCsv'])->name('field-jobs.export');
            });
            Route::delete('/field-jobs/{id}', [TenantFieldJobController::class, 'destroy'])->middleware('permission:support.delete')->whereNumber('id')->name('field-jobs.destroy');

            // 3. New Installation Tasks & Provisioning Pipeline
            Route::middleware('permission:support.installations')->group(function () {
                Route::get('/installations', [TenantInstallationTaskController::class, 'index'])->name('installations');
                Route::post('/installations', [TenantInstallationTaskController::class, 'store'])->name('installations.store');
                Route::post('/installations/{id}/step', [TenantInstallationTaskController::class, 'updateStage'])->whereNumber('id')->name('installations.step');
                Route::get('/installations/{id}/print', [TenantInstallationTaskController::class, 'printActivationSlip'])->whereNumber('id')->name('installations.print');
                Route::get('/installations/export', [TenantInstallationTaskController::class, 'exportCsv'])->name('installations.export');
            });
            Route::delete('/installations/{id}', [TenantInstallationTaskController::class, 'destroy'])->middleware('permission:support.delete')->whereNumber('id')->name('installations.destroy');

            // 4. Sub-ISP & Reseller Technical Escalations
            Route::middleware('permission:support.escalations')->group(function () {
                Route::get('/escalations', [TenantResellerEscalationController::class, 'index'])->name('escalations');
                Route::post('/escalations', [TenantResellerEscalationController::class, 'store'])->name('escalations.store');
                Route::post('/escalations/{id}/status', [TenantResellerEscalationController::class, 'updateStatus'])->whereNumber('id')->name('escalations.status');
                Route::get('/escalations/{id}/print', [TenantResellerEscalationController::class, 'printReport'])->whereNumber('id')->name('escalations.print');
                Route::get('/escalations/export', [TenantResellerEscalationController::class, 'exportCsv'])->name('escalations.export');
            });
            Route::delete('/escalations/{id}', [TenantResellerEscalationController::class, 'destroy'])->middleware('permission:support.delete')->whereNumber('id')->name('escalations.destroy');

            // 5. Helpdesk, NOC & Field SLA Analytics & Performance Scorecard
            Route::middleware('permission:support.sla')->group(function () {
                Route::get('/sla-analytics', [TenantSlaAnalyticsController::class, 'index'])->name('sla-analytics');
                Route::get('/sla-analytics/export', [TenantSlaAnalyticsController::class, 'exportCsv'])->name('sla-analytics.export');
                Route::get('/sla-analytics/print', [TenantSlaAnalyticsController::class, 'printReport'])->name('sla-analytics.print');
            });
        });

        // 9. System Settings & Administration Routes (Prefix: admin/settings)
        Route::get('/admin/settings', fn() => redirect()->route('tenant.settings.payment-gateways'));
        Route::prefix('admin/settings')->name('tenant.settings.')->group(function () {
            // 1. ISP Company Profile & Branding
            Route::middleware('permission:settings.profile')->group(function () {
                Route::get('/profile', [TenantProfileController::class, 'index'])->name('profile');
                Route::get('/profile/print', [TenantProfileController::class, 'printCertificate'])->name('profile.print');
            });
            Route::middleware('permission:settings.profile_edit')->group(function () {
                Route::post('/profile', [TenantProfileController::class, 'update'])->name('profile.update');
                Route::post('/profile/test-email', [TenantProfileController::class, 'testEmailConnection'])->name('profile.test-email');
            });

            // 2. SMS & Notification Templates, Gateways & Delivery Logs
            Route::middleware('permission:settings.sms_gateway')->group(function () {
                Route::get('/sms-gateway', [TenantSmsGatewayController::class, 'index'])->name('sms-gateway');
                Route::get('/sms-gateway/export', [TenantSmsGatewayController::class, 'exportCsv'])->name('sms-gateway.export');
                Route::get('/sms-gateway/print', [TenantSmsGatewayController::class, 'printReport'])->name('sms-gateway.print');
            });
            Route::middleware('permission:settings.sms_manage')->group(function () {
                Route::post('/sms-gateway/gateways', [TenantSmsGatewayController::class, 'storeGateway'])->name('sms-gateway.gateways.store');
                Route::put('/sms-gateway/gateways/{id}', [TenantSmsGatewayController::class, 'updateGateway'])->whereNumber('id')->name('sms-gateway.gateways.update');
                Route::post('/sms-gateway/gateways/{id}/toggle-status', [TenantSmsGatewayController::class, 'toggleGatewayStatus'])->whereNumber('id')->name('sms-gateway.gateways.toggle-status');
                Route::delete('/sms-gateway/gateways/{id}', [TenantSmsGatewayController::class, 'destroyGateway'])->whereNumber('id')->name('sms-gateway.gateways.delete');
                Route::put('/sms-gateway/templates/{id}', [TenantSmsGatewayController::class, 'updateTemplate'])->whereNumber('id')->name('sms-gateway.templates.update');
                Route::post('/sms-gateway/templates/{id}/toggle-status', [TenantSmsGatewayController::class, 'toggleTemplateStatus'])->whereNumber('id')->name('sms-gateway.templates.toggle-status');
                Route::post('/sms-gateway/test', [TenantSmsGatewayController::class, 'testDispatch'])->name('sms-gateway.test');
                Route::delete('/sms-gateway/logs/clear', [TenantSmsGatewayController::class, 'clearLogs'])->name('sms-gateway.logs.clear');
                Route::delete('/sms-gateway/logs/{id}', [TenantSmsGatewayController::class, 'deleteLog'])->whereNumber('id')->name('sms-gateway.logs.delete');
            });

            // 3. Automation & Auto-Cut Rules
            Route::middleware('permission:settings.automation')->group(function () {
                Route::get('/automation', [TenantAutomationController::class, 'index'])->name('automation');
                Route::get('/automation/export', [TenantAutomationController::class, 'exportCsv'])->name('automation.export');
                Route::get('/automation/print', [TenantAutomationController::class, 'printPolicy'])->name('automation.print');
            });
            Route::middleware('permission:settings.automation_manage')->group(function () {
                Route::post('/automation', [TenantAutomationController::class, 'update'])->name('automation.update');
                Route::post('/automation/run/{task}', [TenantAutomationController::class, 'runJob'])->name('automation.run');
                Route::delete('/automation/logs/clear', [TenantAutomationController::class, 'clearLogs'])->name('automation.logs.clear');
                Route::delete('/automation/logs/{id}', [TenantAutomationController::class, 'deleteLog'])->whereNumber('id')->name('automation.logs.delete');
            });

            // 4. Role-Based Access Control (RBAC) & Permissions
            Route::get('/permissions', [TenantRbacController::class, 'permissionsIndex'])->middleware('permission:settings.rbac,settings.permissions_view,settings.permissions_manage')->name('permissions');
            Route::middleware('permission:settings.rbac,settings.permissions_manage')->group(function () {
                Route::post('/permissions', [TenantRbacController::class, 'storePermission'])->name('permissions.store');
                Route::put('/permissions/{id}', [TenantRbacController::class, 'updatePermission'])->whereNumber('id')->name('permissions.update');
                Route::delete('/permissions/{id}', [TenantRbacController::class, 'destroyPermission'])->whereNumber('id')->name('permissions.destroy');
            });

            Route::middleware('permission:settings.rbac,settings.roles_view,settings.roles_manage')->group(function () {
                Route::get('/rbac', [TenantRbacController::class, 'index'])->name('rbac');
                Route::get('/rbac/export', [TenantRbacController::class, 'exportCsv'])->name('rbac.export');
                Route::get('/rbac/print', [TenantRbacController::class, 'printReport'])->name('rbac.print');
                Route::get('/rbac/{id}', [TenantRbacController::class, 'show'])->whereNumber('id')->name('rbac.show');
            });
            Route::middleware('permission:settings.rbac,settings.roles_manage')->group(function () {
                Route::post('/rbac', [TenantRbacController::class, 'store'])->name('rbac.store');
                Route::put('/rbac/{id}', [TenantRbacController::class, 'update'])->whereNumber('id')->name('rbac.update');
                Route::delete('/rbac/{id}', [TenantRbacController::class, 'destroy'])->whereNumber('id')->name('rbac.destroy');
                Route::post('/rbac/{id}/clone', [TenantRbacController::class, 'cloneRole'])->whereNumber('id')->name('rbac.clone');
                Route::post('/rbac/{id}/toggle-status', [TenantRbacController::class, 'toggleStatus'])->whereNumber('id')->name('rbac.toggle-status');
            });

            Route::middleware('permission:settings.rbac,settings.assignments_manage')->group(function () {
                Route::get('/rbac/assignments', [TenantRbacController::class, 'assignments'])->name('rbac.assignments');
                Route::put('/rbac/{id}/permissions', [TenantRbacController::class, 'updateAssignments'])->whereNumber('id')->name('rbac.assignments.update');
            });

            // 5. System Backup & Maintenance
            Route::middleware('permission:settings.backup')->group(function () {
                Route::get('/backup', [TenantBackupController::class, 'index'])->name('backup');
                Route::post('/backup/{id}/verify', [TenantBackupController::class, 'verifySnapshot'])->whereNumber('id')->name('backup.verify');
                Route::get('/backup/{id}/download', [TenantBackupController::class, 'download'])->whereNumber('id')->name('backup.download');
                Route::get('/backup/export', [TenantBackupController::class, 'exportCsv'])->name('backup.export');
                Route::get('/backup/print', [TenantBackupController::class, 'printReport'])->name('backup.print');
            });
            Route::middleware('permission:settings.backup_manage')->group(function () {
                Route::post('/backup/snapshot', [TenantBackupController::class, 'createSnapshot'])->name('backup.snapshot');
                Route::post('/backup/{id}/restore', [TenantBackupController::class, 'restore'])->whereNumber('id')->name('backup.restore');
                Route::delete('/backup/{id}', [TenantBackupController::class, 'destroy'])->whereNumber('id')->name('backup.destroy');
                Route::post('/backup/maintenance/{action}', [TenantBackupController::class, 'runMaintenance'])->name('backup.maintenance');
            });

            // 6. Activity & Audit Trail
            Route::middleware('permission:settings.audit_logs')->group(function () {
                Route::get('/audit-logs', [TenantAuditLogController::class, 'index'])->name('audit-logs');
                Route::get('/audit-logs/export', [TenantAuditLogController::class, 'exportCsv'])->name('audit-logs.export');
                Route::get('/audit-logs/print', [TenantAuditLogController::class, 'printReport'])->name('audit-logs.print');
                Route::get('/audit-logs/{id}', [TenantAuditLogController::class, 'show'])->whereNumber('id')->name('audit-logs.show');
            });
            Route::middleware('permission:settings.audit_manage')->group(function () {
                Route::delete('/audit-logs/{id}', [TenantAuditLogController::class, 'destroy'])->whereNumber('id')->name('audit-logs.destroy');
                Route::post('/audit-logs/purge', [TenantAuditLogController::class, 'purge'])->name('audit-logs.purge');
            });

            // 7. Payment Gateways (bKash & Nagad Merchant API)
            Route::get('/payment-gateways', [TenantPaymentGatewayController::class, 'index'])->middleware('permission:billing.gateways')->name('payment-gateways');
            Route::middleware('permission:billing.gateways_manage')->group(function () {
                Route::post('/payment-gateways/bkash', [TenantPaymentGatewayController::class, 'updateBkash'])->name('payment-gateways.bkash');
                Route::post('/payment-gateways/nagad', [TenantPaymentGatewayController::class, 'updateNagad'])->name('payment-gateways.nagad');
                Route::post('/payment-gateways/bank-qr', [TenantPaymentGatewayController::class, 'updateBankQr'])->name('payment-gateways.bank-qr');
                Route::post('/payment-gateways/toggle/{slug}', [TenantPaymentGatewayController::class, 'toggleGateway'])->name('payment-gateways.toggle');
                Route::post('/payment-gateways/test/bkash', [TenantPaymentGatewayController::class, 'testBkash'])->name('payment-gateways.test.bkash');
                Route::post('/payment-gateways/test/nagad', [TenantPaymentGatewayController::class, 'testNagad'])->name('payment-gateways.test.nagad');
            });
            Route::get('/gateways', fn() => redirect()->route('tenant.settings.payment-gateways'));
        });

    });

});

/*
|--------------------------------------------------------------------------
| ISP Reseller / Sub-ISP Partner Portal Routes (Merged into tenant.php)
|--------------------------------------------------------------------------
*/
Route::middleware(['web'])->group(function () {

    // 1. Reseller Guest Authentication (Redirect to Single Unified Portal Login)
    Route::middleware('guest')->group(function () {
        Route::get('/reseller/login', fn () => redirect()->route('tenant.login'))->name('reseller.login');
        Route::get('/r/{code}/login', fn () => redirect()->route('tenant.login'))->name('reseller.code.login');
    });

    // 2. Authenticated Reseller Portal Routes (All Reseller Roles)
    Route::middleware(['auth', EnsureResellerUser::class])->group(function () {

        // Logout
        Route::post('/reseller/logout', [TenantAuthController::class, 'logout'])->name('reseller.logout');

        // Landing Dashboard (Unified with TenantDashboardController)
        Route::get('/reseller/dashboard', [TenantDashboardController::class, 'index'])->name('reseller.dashboard');
        Route::get('/reseller', fn () => redirect()->route('reseller.dashboard'))->name('reseller.index');

        // Live Header Notifications
        Route::get('/reseller/notifications', [NotificationController::class, 'unreadList'])->name('reseller.notifications.unread');
        Route::post('/reseller/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('reseller.notifications.read');
        Route::post('/reseller/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('reseller.notifications.mark-all-read');

        // Customer Management (Collectors & Techs have access to view, search & collect)
        Route::get('/reseller/customers', [TenantCustomerController::class, 'index'])->name('reseller.customers.index');
        Route::prefix('reseller/customers/zones')->name('reseller.customers.zones')->controller(TenantCoverageZoneController::class)->group(function () {
            Route::get('/', 'index')->name('');
            Route::middleware(EnsureResellerAdmin::class)->group(function () {
                Route::get('/import-template', 'downloadSampleTemplate')->name('.import-template');
                Route::post('/import', 'importProcess')->name('.import');
                Route::post('/', 'store')->name('.store');
                Route::put('/{id}', 'update')->whereNumber('id')->name('.update');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('.destroy');
                Route::post('/{id}/toggle-status', 'toggleStatus')->whereNumber('id')->name('.toggle-status');
                Route::post('/{id}/sub-areas', 'updateSubAreas')->whereNumber('id')->name('.sub-areas');
            });
        });
        Route::get('/reseller/customers/create', [TenantCustomerController::class, 'create'])->name('reseller.customers.create');
        Route::post('/reseller/customers', [TenantCustomerController::class, 'store'])->name('reseller.customers.store');
        Route::get('/reseller/customers/bulk-payments', [TenantCustomerController::class, 'bulkPaymentPage'])->name('reseller.customers.bulk-payments');
        Route::get('/reseller/customers/bulk-payments/print', [TenantCustomerController::class, 'printBulkPayments'])->name('reseller.customers.bulk-payments.print');
        Route::post('/reseller/customers/bulk-payments/process', [TenantCustomerController::class, 'processBulkPayment'])->name('reseller.customers.bulk-payments.process');
        Route::get('/reseller/customers/export', [TenantCustomerController::class, 'exportCsv'])->name('reseller.customers.export');
        Route::get('/reseller/customers/print', [TenantCustomerController::class, 'printReport'])->name('reseller.customers.print');
        Route::get('/reseller/customers/{id}', [TenantCustomerController::class, 'show'])->whereNumber('id')->name('reseller.customers.show');
        Route::post('/reseller/customers/{id}/portal-password/reset', [TenantCustomerController::class, 'resetPortalPassword'])->whereNumber('id')->name('reseller.customers.portal-password.reset');
        Route::post('/reseller/customers/{id}/portal-login', [TenantCustomerController::class, 'portalLogin'])->whereNumber('id')->name('reseller.customers.portal-login');
        Route::get('/reseller/customers/{id}/edit', [TenantCustomerController::class, 'edit'])->whereNumber('id')->name('reseller.customers.edit');
        Route::put('/reseller/customers/{id}', [TenantCustomerController::class, 'update'])->whereNumber('id')->name('reseller.customers.update');
        Route::post('/reseller/customers/{id}/toggle-status', [TenantCustomerController::class, 'toggleStatus'])->whereNumber('id')->name('reseller.customers.toggle-status');
        Route::post('/reseller/customers/{id}/toggle-mikrotik', [TenantCustomerController::class, 'toggleMikrotikSecret'])->whereNumber('id')->name('reseller.customers.toggle-mikrotik');
        Route::post('/reseller/customers/{id}/renew', [TenantCustomerController::class, 'renewSubscription'])->whereNumber('id')->name('reseller.customers.renew');
        Route::post('/reseller/customers/{id}/sync-mikrotik', [TenantCustomerController::class, 'syncMikrotik'])->whereNumber('id')->name('reseller.customers.sync-mikrotik');
        Route::post('/reseller/customers/{id}/ping', [TenantCustomerController::class, 'pingCustomer'])->whereNumber('id')->name('reseller.customers.ping');
        Route::post('/reseller/customers/{id}/pay-bill', [TenantCustomerController::class, 'payBill'])->whereNumber('id')->name('reseller.customers.pay-bill');
        Route::post('/reseller/customers/{id}/payment', [TenantCustomerController::class, 'payBill'])->whereNumber('id')->name('reseller.customers.payment');
        Route::get('/reseller/customers/{id}/bangla-qr', [TenantCustomerController::class, 'showBanglaQrPage'])->whereNumber('id')->name('reseller.customers.bangla-qr');
        Route::get('/reseller/customers/{id}/bkash/callback', [TenantCustomerController::class, 'handleBkashPaymentCallback'])->whereNumber('id')->name('reseller.customers.bkash.callback');
        Route::post('/reseller/customers/{id}/disconnect', [TenantCustomerController::class, 'disconnectSession'])->whereNumber('id')->name('reseller.customers.disconnect');
        Route::post('/reseller/customers/{id}/kick-session', [TenantCustomerController::class, 'disconnectSession'])->whereNumber('id')->name('reseller.customers.kick-session');
        Route::post('/reseller/customers/{id}/update-pppoe', [TenantCustomerController::class, 'updatePppoe'])->whereNumber('id')->name('reseller.customers.update-pppoe');
        Route::post('/reseller/customers/{id}/update-status', [TenantCustomerController::class, 'updateStatus'])->whereNumber('id')->name('reseller.customers.update-status');
        Route::post('/reseller/customers/{id}/update-package', [TenantCustomerController::class, 'updatePackage'])->whereNumber('id')->name('reseller.customers.update-package');
        Route::post('/reseller/customers/sync-online-sessions', [TenantCustomerController::class, 'syncOnlineSessions'])->name('reseller.customers.sync-online');
        Route::get('/reseller/customers/{id}/traffic', [TenantCustomerController::class, 'getTraffic'])->whereNumber('id')->name('reseller.customers.traffic');
        Route::get('/reseller/customers/{id}/usage-history', [TenantCustomerController::class, 'getUsageHistory'])->whereNumber('id')->name('reseller.customers.usage-history');

        Route::prefix('reseller/finance/cash-handover')->name('reseller.finance.cash-handover')->controller(TenantCashHandoverController::class)->group(function () {
            Route::get('/', 'index')->name('');
            Route::post('/', 'store')->name('.store');
            Route::get('/collector-cash', 'getCollectorPendingCash')->name('.collector-cash');
            Route::get('/export', 'exportCsv')->name('.export');
            Route::get('/{id}', 'show')->whereNumber('id')->name('.show');
            Route::post('/{id}/approve', 'approve')->whereNumber('id')->name('.approve');
            Route::post('/{id}/reject', 'reject')->whereNumber('id')->name('.reject');
        });

        // Collection Reports & Money Receipts (Unified with TenantCustomerPaymentReceiptController)
        Route::get('/reseller/collections', [TenantCustomerPaymentReceiptController::class, 'index'])->name('reseller.collections.index');
        Route::get('/reseller/collections/{id}/receipt', [TenantCustomerPaymentReceiptController::class, 'show'])->whereNumber('id')->name('reseller.collections.receipt');
        Route::post('/reseller/collections/{id}/approve', [TenantCustomerPaymentReceiptController::class, 'approvePayment'])->whereNumber('id')->middleware(EnsureResellerAdmin::class)->name('reseller.collections.approve');
        Route::post('/reseller/collections/{id}/reject', [TenantCustomerPaymentReceiptController::class, 'rejectPayment'])->whereNumber('id')->middleware(EnsureResellerAdmin::class)->name('reseller.collections.reject');
        Route::get('/reseller/collections/export', [TenantCustomerPaymentReceiptController::class, 'exportCsv'])->name('reseller.collections.export');
        Route::get('/reseller/collections/print', [TenantCustomerPaymentReceiptController::class, 'printReport'])->name('reseller.collections.print');

        // Support & Tickets (All Roles)
        Route::get('/reseller/tickets', [TenantTicketController::class, 'index'])->name('reseller.tickets.index');
        Route::get('/reseller/tickets/topbar-messages', [TenantTicketController::class, 'getTopbarMessages'])->name('reseller.tickets.topbar-messages');
        Route::post('/reseller/tickets', [TenantTicketController::class, 'store'])->name('reseller.tickets.store');
        Route::get('/reseller/tickets/export', [TenantTicketController::class, 'exportCsv'])->name('reseller.tickets.export');
        Route::get('/reseller/tickets/print', [TenantTicketController::class, 'printReport'])->name('reseller.tickets.print');
        Route::get('/reseller/tickets/{id}', [TenantTicketController::class, 'show'])->whereNumber('id')->name('reseller.tickets.show');
        Route::get('/reseller/tickets/{id}/attachments/{attachment}', [TenantTicketController::class, 'downloadAttachment'])
            ->whereNumber(['id', 'attachment'])->name('reseller.tickets.attachments.download');
        Route::post('/reseller/tickets/{id}/reply', [TenantTicketController::class, 'reply'])->whereNumber('id')->name('reseller.tickets.reply');
        Route::post('/reseller/tickets/{id}/close', [TenantTicketController::class, 'closeTicket'])->whereNumber('id')->name('reseller.tickets.close');

        // Partner Profile & Settings (All Roles)
        Route::get('/reseller/profile', [TenantProfileController::class, 'index'])->name('reseller.profile');
        Route::put('/reseller/profile', [TenantProfileController::class, 'update'])->name('reseller.profile.update');
        Route::post('/reseller/profile/password', [TenantProfileController::class, 'updatePassword'])->name('reseller.profile.password');
        Route::get('/reseller/profile/export', [TenantProfileController::class, 'exportProfileCsv'])->name('reseller.profile.export');
        Route::get('/reseller/profile/certificate', [TenantProfileController::class, 'printCertificate'])->name('reseller.profile.certificate');

        // Bandwidth & MRTG Telemetry (Admin & Technicians)
        Route::get('/reseller/bandwidth', [ResellerBandwidthController::class, 'index'])->name('reseller.bandwidth.index');
        Route::get('/reseller/bandwidth/traffic', [ResellerBandwidthController::class, 'trafficTelemetry'])->name('reseller.bandwidth.traffic');
        Route::post('/reseller/bandwidth/request-upgrade', [ResellerBandwidthController::class, 'requestUpgrade'])->name('reseller.bandwidth.request-upgrade');
        Route::get('/reseller/bandwidth/export', [ResellerBandwidthController::class, 'exportCsv'])->name('reseller.bandwidth.export');
        Route::get('/reseller/bandwidth/print', [ResellerBandwidthController::class, 'printReport'])->name('reseller.bandwidth.print');

        // 3. Reseller Admin ONLY Protected Routes (Financials, Packages, Staff & Margins)
        Route::middleware([EnsureResellerAdmin::class])->group(function () {
            Route::post('/reseller/customers/{id}/assign-collector', [TenantCustomerController::class, 'assignCollector'])
                ->whereNumber('id')->name('reseller.customers.assign-collector');
            Route::prefix('reseller/finance/expenses')->name('reseller.finance.expenses')->controller(TenantExpenseAccountController::class)->group(function () {
                Route::get('/', 'index')->name('');
                Route::post('/', 'store')->name('.store');
                Route::post('/category', 'storeCategory')->name('.category');
                Route::get('/export', 'exportCsv')->name('.export');
                Route::get('/{id}', 'show')->whereNumber('id')->name('.show');
                Route::post('/{id}/approve', 'approve')->whereNumber('id')->name('.approve');
                Route::post('/{id}/reject', 'reject')->whereNumber('id')->name('.reject');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('.destroy');
            });

            Route::prefix('reseller/finance/ledger')->name('reseller.finance.ledger')->controller(TenantFinancialLedgerController::class)->group(function () {
                Route::get('/', 'index')->name('');
                Route::get('/export', 'exportCsv')->name('.export');
                Route::get('/print', 'printStatement')->name('.print');
            });

            Route::prefix('reseller/finance/gateway-transactions')->name('reseller.finance.gateway-transactions')->controller(TenantGatewayTransactionController::class)->group(function () {
                Route::get('/', 'index')->name('');
                Route::get('/export', 'exportCsv')->name('.export');
                Route::get('/{id}', 'show')->whereNumber('id')->name('.show');
            });

            Route::get('/reseller/customers/monthly-analytics', [TenantCustomerController::class, 'monthlyAnalytics'])
                ->name('reseller.customers.monthly-analytics');
            // Customer Deletion
            Route::delete('/reseller/customers/{id}', [TenantCustomerController::class, 'destroy'])->whereNumber('id')->name('reseller.customers.destroy');

            // Assigned Packages & Wholesale Rates
            Route::get('/reseller/packages', [InternetPackageController::class, 'index'])->name('reseller.packages.index');
            Route::get('/reseller/packages/export', [InternetPackageController::class, 'exportCsv'])->name('reseller.packages.export');
            Route::get('/reseller/packages/print', [InternetPackageController::class, 'printReport'])->name('reseller.packages.print');
            Route::get('/reseller/packages/{id}', [InternetPackageController::class, 'show'])->whereNumber('id')->name('reseller.packages.show');

            // Margin & Profit Rates
            Route::get('/reseller/margins', [ResellerDirectoryController::class, 'marginsIndex'])->name('reseller.margins.index');
            Route::get('/reseller/margins/export', [ResellerDirectoryController::class, 'marginsExportCsv'])->name('reseller.margins.export');
            Route::get('/reseller/margins/print', [ResellerDirectoryController::class, 'marginsPrintReport'])->name('reseller.margins.print');
            Route::get('/reseller/margins/{id}', [ResellerDirectoryController::class, 'marginsShow'])->whereNumber('id')->name('reseller.margins.show');

            // Wallet Recharge & Top-up Ledger
            Route::get('/reseller/recharge', [ResellerRechargeController::class, 'index'])->name('reseller.recharge.index');
            Route::post('/reseller/recharge', [ResellerRechargeController::class, 'store'])->name('reseller.recharge.store');
            Route::post('/reseller/recharge/online', [ResellerRechargeController::class, 'onlineRecharge'])->name('reseller.recharge.online');
            Route::post('/reseller/recharge/bkash/initiate', [ResellerRechargeController::class, 'initiateBkashCheckout'])->name('reseller.recharge.bkash.initiate');
            Route::get('/reseller/recharge/bkash/callback', [ResellerRechargeController::class, 'handleBkashCallback'])->name('reseller.recharge.bkash.callback');
            Route::get('/reseller/recharge/{id}/receipt', [ResellerRechargeController::class, 'receipt'])->whereNumber('id')->name('reseller.recharge.receipt');
            Route::get('/reseller/recharge/export', [ResellerRechargeController::class, 'exportCsv'])->name('reseller.recharge.export');
            Route::get('/reseller/recharge/print', [ResellerRechargeController::class, 'printReport'])->name('reseller.recharge.print');

            // Wholesale Invoices & Billing
            Route::get('/reseller/invoices', [ResellerInvoiceController::class, 'index'])->name('reseller.invoices.index');
            Route::get('/reseller/invoices/{id}', [ResellerInvoiceController::class, 'show'])->whereNumber('id')->name('reseller.invoices.show');
            Route::post('/reseller/invoices/{id}/pay-wallet', [ResellerInvoiceController::class, 'payWithWallet'])->whereNumber('id')->name('reseller.invoices.pay-wallet');
            Route::get('/reseller/invoices/export', [ResellerInvoiceController::class, 'exportCsv'])->name('reseller.invoices.export');
            Route::get('/reseller/invoices/print-report', [ResellerInvoiceController::class, 'printReport'])->name('reseller.invoices.print-report');
            Route::get('/reseller/invoices/{id}/print', [ResellerInvoiceController::class, 'printInvoice'])->whereNumber('id')->name('reseller.invoices.print');

            // Customer Invoices (Unified with TenantCustomerInvoiceController)
            Route::get('/reseller/customer-invoices', [TenantCustomerInvoiceController::class, 'index'])->name('reseller.customer-invoices.index');
            Route::get('/reseller/customer-invoices/export', [TenantCustomerInvoiceController::class, 'exportCsv'])->name('reseller.customer-invoices.export');
            Route::get('/reseller/customer-invoices/print-report', [TenantCustomerInvoiceController::class, 'printReport'])->name('reseller.customer-invoices.print-report');
            Route::get('/reseller/customer-invoices/{id}', [TenantCustomerInvoiceController::class, 'show'])->whereNumber('id')->name('reseller.customer-invoices.show');
            Route::post('/reseller/customer-invoices/{id}/pay', [TenantCustomerInvoiceController::class, 'recordPayment'])->whereNumber('id')->name('reseller.customer-invoices.pay');
            Route::get('/reseller/customer-invoices/{id}/print', [TenantCustomerInvoiceController::class, 'printInvoice'])->whereNumber('id')->name('reseller.customer-invoices.print');

            // Wallet Transaction Ledger
            Route::get('/reseller/ledger', [ResellerLedgerController::class, 'index'])->name('reseller.ledger.index');
            Route::get('/reseller/ledger/{id}', [ResellerLedgerController::class, 'show'])->whereNumber('id')->name('reseller.ledger.show');
            Route::get('/reseller/ledger/export', [ResellerLedgerController::class, 'exportCsv'])->name('reseller.ledger.export');
            Route::get('/reseller/ledger/print', [ResellerLedgerController::class, 'printReport'])->name('reseller.ledger.print');

            // Staff & Collectors Directory
            Route::get('/reseller/staff', [TenantStaffController::class, 'index'])->name('reseller.staff.index');
            Route::post('/reseller/staff', [TenantStaffController::class, 'store'])->name('reseller.staff.store');
            Route::put('/reseller/staff/{id}', [TenantStaffController::class, 'update'])->whereNumber('id')->name('reseller.staff.update');
            Route::delete('/reseller/staff/{id}', [TenantStaffController::class, 'destroy'])->whereNumber('id')->name('reseller.staff.destroy');
            Route::post('/reseller/staff/{id}/toggle-status', [TenantStaffController::class, 'toggleStatus'])->whereNumber('id')->name('reseller.staff.toggle-status');
            Route::post('/reseller/staff/{id}/reset-password', [TenantStaffController::class, 'resetPassword'])
                ->whereNumber('id')->middleware('throttle:6,1')->name('reseller.staff.reset-password');
            Route::get('/reseller/staff/export', [TenantStaffController::class, 'exportCsv'])->name('reseller.staff.export');
            Route::get('/reseller/staff/print', [TenantStaffController::class, 'printReport'])->name('reseller.staff.print');
        });

    });

});

