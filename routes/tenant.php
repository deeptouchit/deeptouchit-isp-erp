<?php

use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Tenant\Auth\TenantAuthController;
use App\Http\Controllers\Tenant\Collector\TenantCollectorDashboardController;
use App\Http\Controllers\Tenant\Collector\TenantCollectorPaymentController;
use App\Http\Controllers\Tenant\Customer\TenantCoverageZoneController;
use App\Http\Controllers\Tenant\Customer\TenantCustomerController;
use App\Http\Controllers\Tenant\Customer\TenantCustomerPaymentController;
use App\Http\Controllers\Tenant\Finance\TenantCashHandoverController;
use App\Http\Controllers\Tenant\Finance\TenantCollectorCollectionReportController;
use App\Http\Controllers\Tenant\Finance\TenantCustomerInvoiceController;
use App\Http\Controllers\Tenant\Finance\TenantCustomerPaymentReceiptController;
use App\Http\Controllers\Tenant\Finance\TenantExpenseAccountController;
use App\Http\Controllers\Tenant\Finance\TenantFinancialLedgerController;
use App\Http\Controllers\Tenant\Finance\TenantGatewayTransactionController;
use App\Http\Controllers\Tenant\Finance\TenantWholesaleBillingController;
use App\Http\Controllers\Tenant\Helpdesk\TenantFieldJobController;
use App\Http\Controllers\Tenant\Helpdesk\TenantInstallationTaskController;
use App\Http\Controllers\Tenant\Helpdesk\TenantResellerEscalationController;
use App\Http\Controllers\Tenant\Helpdesk\TenantSlaAnalyticsController;
use App\Http\Controllers\Tenant\Network\InternetPackageController;
use App\Http\Controllers\Tenant\Network\IpPoolController;
use App\Http\Controllers\Tenant\Network\MikrotikController;
use App\Http\Controllers\Tenant\Network\NasController;
use App\Http\Controllers\Tenant\Network\NetworkMapController;
use App\Http\Controllers\Tenant\Network\NetworkDiagramController;
use App\Http\Controllers\Tenant\Network\OltController;
use App\Http\Controllers\Tenant\Network\OnuController;
use App\Http\Controllers\Tenant\Network\SimpleQueueController;
use App\Http\Controllers\Tenant\Network\VlanController;
use App\Http\Controllers\Tenant\Report\TenantBtrcReportController;
use App\Http\Controllers\Tenant\Report\TenantCollectionReportController;
use App\Http\Controllers\Tenant\Report\TenantInventoryReportController;
use App\Http\Controllers\Tenant\Report\TenantMrtgReportController;
use App\Http\Controllers\Tenant\Report\TenantRevenueReportController;
use App\Http\Controllers\Tenant\Reseller\ResellerBandwidthController;
use App\Http\Controllers\Tenant\Reseller\ResellerBandwidthPlanController;
use App\Http\Controllers\Tenant\Reseller\ResellerDirectoryController;
use App\Http\Controllers\Tenant\Reseller\ResellerInvoiceController;
use App\Http\Controllers\Tenant\Reseller\ResellerLedgerController;
use App\Http\Controllers\Tenant\Reseller\ResellerRechargeController;
use App\Http\Controllers\Tenant\Reseller\ResellerSubscriptionController;
use App\Http\Controllers\Tenant\Reseller\ResellerWalletController;
use App\Http\Controllers\Tenant\Settings\TenantAuditLogController;
use App\Http\Controllers\Tenant\Settings\TenantAutomationController;
use App\Http\Controllers\Tenant\Settings\TenantFaqController;
use App\Http\Controllers\Tenant\Settings\TenantPaymentGatewayController;
use App\Http\Controllers\Tenant\Settings\TenantPortalSettingController;
use App\Http\Controllers\Tenant\Settings\TenantProfileController;
use App\Http\Controllers\Tenant\Settings\TenantRbacController;
use App\Http\Controllers\Tenant\Settings\TenantMessageLogController;
use App\Http\Controllers\Tenant\Settings\TenantSmsGatewayController;
use App\Http\Controllers\Tenant\Settings\TenantWhatsAppController;
use App\Http\Controllers\Tenant\Settings\TenantUserController;
use App\Http\Controllers\Tenant\Staff\TenantStaffAttendanceController;
use App\Http\Controllers\Tenant\Staff\TenantStaffCommissionController;
use App\Http\Controllers\Tenant\Staff\TenantStaffController;
use App\Http\Controllers\Tenant\Staff\TenantStaffLogController;
use App\Http\Controllers\Tenant\Staff\TenantStaffPayrollController;
use App\Http\Controllers\Tenant\TenantBillingController;
use App\Http\Controllers\Tenant\TenantDashboardController;
use App\Http\Controllers\Tenant\TenantTicketController;
use App\Http\Controllers\Tenant\Upstream\TenantUpstreamController;
use App\Http\Middleware\EnsureTenantUser;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ISP Tenant Platform Routes
|--------------------------------------------------------------------------
| Access: ISP Tenant Administrators & Staff
| Modules: Authentication, Portal Dashboard, Subscription, Billing & Support
*/


// Friendly alias for the ISP tenant portal entry point.
Route::get('/tenant', fn () => redirect('/admin'))->name('tenant.alias');

// 1. Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/reseller-portal/setup/{user}', [ResellerDirectoryController::class, 'showPortalSetup'])->middleware(['signed', 'throttle:10,1'])->name('tenant.resellers.portal.setup');
    Route::post('/reseller-portal/setup/{user}', [ResellerDirectoryController::class, 'completePortalSetup'])->middleware(['signed', 'throttle:10,1']);
    Route::controller(TenantAuthController::class)->group(function () {
        Route::get('/admin/login', 'showLoginForm')->name('tenant.login');
        Route::post('/admin/login', 'login')->name('tenant.login.submit');
        Route::get('/t/{slug}/login', 'showLoginForm')->name('tenant.slug.login');
        Route::post('/t/{slug}/login', 'login')->name('tenant.slug.login.submit');
    });
});

// 2. Authenticated ISP Tenant Portal Routes
Route::middleware(['auth', EnsureTenantUser::class])->prefix('admin')->name('tenant.')->group(function () {

    // Logout
    Route::post('/logout', [TenantAuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [TenantDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/network-live', [TenantDashboardController::class, 'networkLive'])
        ->middleware('permission:network.routers_access,network.routers,customers.online_access,customers.online')
        ->name('dashboard.network-live');
    Route::get('/dashboard/collection-trend-live', [TenantDashboardController::class, 'collectionTrendLive'])
        ->name('dashboard.collection-trend-live');
    Route::get('/', fn () => redirect()->route('tenant.dashboard'))->name('dashboard.base');

    // Live Header Notifications
    Route::controller(NotificationController::class)->group(function () {
        Route::get('/notifications', 'unreadList')->name('notifications.unread');
        Route::post('/notifications/{id}/read', 'markAsRead')->name('notifications.read');
        Route::post('/notifications/mark-all-read', 'markAllAsRead')->name('notifications.mark-all-read');
    });

    // Staff / User Profile
    Route::controller(TenantProfileController::class)->group(function () {
        Route::get('/profile', 'userProfile')->name('profile');
        Route::put('/profile', 'updateUserProfile')->name('profile.update');
        Route::post('/profile/password', 'updatePassword')->name('profile.password');
        Route::get('/profile/export', 'exportProfileCsv')->name('profile.export');
        Route::get('/profile/certificate', 'printCertificate')->name('profile.certificate');
    });

    // Network Infrastructure & Engine Management (Prefix: admin/network)
    Route::prefix('network')->name('network.')->group(function () {
        // MikroTik Routers Fleet Management
        Route::controller(MikrotikController::class)->group(function () {
            Route::get('/mikrotik', 'index')->middleware('permission:network.routers_access,network.routers')->name('mikrotik');
            Route::get('/mikrotik/create', 'create')->middleware('permission:network.routers_access,network.routers')->middleware('permission:network.routers_create,network.create')->name('mikrotik.create');
            Route::post('/mikrotik', 'store')->middleware('permission:network.routers_access,network.routers')->middleware('permission:network.routers_create,network.create')->name('mikrotik.store');
            Route::post('/mikrotik/test-connection', 'testConnection')->middleware(['permission:network.routers_access,network.routers', 'throttle:10,1'])->name('mikrotik.test');
            Route::post('/mikrotik/test-radius', 'testRadiusConnection')->middleware(['permission:network.routers_access,network.routers', 'throttle:10,1'])->name('mikrotik.test-radius');
            Route::get('/mikrotik/{router}', 'show')->middleware('permission:network.routers_access,network.routers')->name('mikrotik.show');
            Route::get('/mikrotik/{router}/edit', 'edit')->middleware('permission:network.routers_access,network.routers')->middleware('permission:network.routers_edit,network.edit')->name('mikrotik.edit');
            Route::put('/mikrotik/{router}', 'update')->middleware('permission:network.routers_access,network.routers')->middleware('permission:network.routers_edit,network.edit')->name('mikrotik.update');
            Route::delete('/mikrotik/{router}', 'destroy')->middleware('permission:network.routers_access,network.routers')->middleware('permission:network.routers_delete,network.delete')->name('mikrotik.destroy');
            Route::post('/mikrotik/{router}/sync', 'sync')->middleware(['permission:network.routers_access,network.routers', 'permission:network.routers_configure,network.configure', 'throttle:20,1,mikrotik_sync'])->name('mikrotik.sync');
            Route::get('/mikrotik/{router}/interfaces', 'interfaces')->middleware('permission:network.routers_access,network.routers')->name('mikrotik.interfaces');
            Route::get('/mikrotik/{router}/sessions', 'sessions')->middleware('permission:network.routers_access,network.routers')->name('mikrotik.sessions');
            Route::post('/mikrotik/{router}/reboot', 'reboot')->middleware(['permission:network.routers_access,network.routers', 'permission:network.routers_reboot,network.reboot', 'throttle:3,1,mikrotik_reboot'])->name('mikrotik.reboot');
            Route::post('/mikrotik/{router}/shutdown', 'shutdown')->middleware(['permission:network.routers_access,network.routers', 'permission:network.routers_reboot,network.reboot', 'throttle:3,1,mikrotik_shutdown'])->name('mikrotik.shutdown');
            Route::patch('/mikrotik/{router}/toggle-status', 'toggleStatus')->middleware('permission:network.routers_access,network.routers')->middleware('permission:network.routers_edit,network.edit')->name('mikrotik.toggle-status');
            Route::get('/mikrotik/{router}/traffic-stream', 'trafficStream')->middleware(['permission:network.routers_access,network.routers', 'throttle:20,1'])->name('mikrotik.traffic-stream');
            Route::get('/mikrotik/{router}/telemetry', 'telemetry')->middleware('permission:network.routers_access,network.routers')->name('mikrotik.telemetry');
            Route::get('/mikrotik/{router}/overview', 'overviewSnapshot')->middleware('permission:network.routers_access,network.routers')->name('mikrotik.overview');
            Route::post('/mikrotik/{router}/backup', 'backup')->middleware(['permission:network.routers_access,network.routers', 'permission:network.routers_export,network.routers_configure,network.configure', 'throttle:5,1,mikrotik_backup'])->name('mikrotik.backup');
            Route::get('/mikrotik/{router}/export-config', 'exportConfig')->middleware(['permission:network.routers_export,network.routers_access,network.routers', 'permission:network.routers_export,network.routers_configure,network.configure', 'throttle:10,1,mikrotik_export'])->name('mikrotik.export-config');
        });

        // NAS & FreeRADIUS Management
        Route::controller(NasController::class)->middleware('permission:network.radius_access,network.radius')->group(function () {
            Route::get('/nas', 'index')->name('nas');
            Route::get('/nas/create', 'create')->middleware('permission:network.radius_create,network.create')->name('nas.create');
            Route::post('/nas', 'store')->middleware('permission:network.radius_create,network.create')->name('nas.store');
            Route::get('/nas/freeradius-config', 'downloadClientsConf')->middleware(['permission:network.radius_export', 'throttle:6,1'])->name('nas.config');
            Route::get('/nas/{nas}', 'show')->whereNumber('nas')->name('nas.show');
            Route::get('/nas/{nas}/edit', 'edit')->middleware('permission:network.radius_edit,network.edit')->name('nas.edit');
            Route::put('/nas/{nas}', 'update')->middleware('permission:network.radius_edit,network.edit')->name('nas.update');
            Route::delete('/nas/{nas}', 'destroy')->middleware('permission:network.radius_delete,network.delete')->name('nas.destroy');
            Route::patch('/nas/{nas}/toggle-status', 'toggleStatus')->middleware('permission:network.radius_edit,network.edit')->name('nas.toggle-status');
            Route::post('/nas/{nas}/test-coa', 'testCoA')->middleware(['permission:network.radius_diagnose', 'throttle:6,1'])->name('nas.test-coa');
        });

        // Bandwidth & Internet Packages Management
        Route::controller(InternetPackageController::class)->middleware('permission:network.packages_access,network.packages')->group(function () {
            Route::get('/packages', 'index')->name('packages');
            Route::get('/packages/export', 'exportCsv')->name('packages.export');
            Route::get('/packages/print', 'printReport')->name('packages.print');
            Route::get('/packages/create', 'create')->middleware('permission:network.packages_create,network.create')->name('packages.create');
            Route::post('/packages', 'store')->middleware('permission:network.packages_create,network.create')->name('packages.store');
            Route::post('/packages/import-mikrotik', 'importFromMikrotik')->middleware('permission:network.packages_create,network.create')->name('packages.import-mikrotik');
            Route::get('/packages/router-pools/{routerId}', 'getRouterIpPools')->name('packages.router-pools');
            Route::get('/packages/{id}', 'show')->whereNumber('id')->name('packages.show');
            Route::get('/packages/{package}/edit', 'edit')->middleware('permission:network.packages_edit,network.edit')->name('packages.edit');
            Route::put('/packages/{package}', 'update')->middleware('permission:network.packages_edit,network.edit')->name('packages.update');
            Route::delete('/packages/{package}', 'destroy')->middleware('permission:network.packages_delete,network.delete')->name('packages.destroy');
            Route::patch('/packages/{package}/toggle-status', 'toggleStatus')->middleware('permission:network.packages_edit,network.edit')->name('packages.toggle-status');
            Route::post('/packages/{package}/sync', 'syncMikrotik')->middleware('permission:network.packages_configure,network.configure')->name('packages.sync');
        });

        // OLT & Optical Network Infrastructure
        Route::controller(OltController::class)->middleware('permission:network.olt_access,network.olts_onus')->group(function () {
            Route::get('/olt', 'index')->name('olt');
            Route::get('/olt/create', 'create')->middleware('permission:network.olt_create,network.create')->name('olt.create');
            Route::post('/olt', 'store')->middleware('permission:network.olt_create,network.create')->name('olt.store');
            Route::post('/olt/test-connection', 'testConnection')->name('olt.test');
            Route::get('/olt/{olt}', 'show')->name('olt.show');
            Route::get('/olt/{olt}/edit', 'edit')->middleware('permission:network.olt_edit,network.edit')->name('olt.edit');
            Route::put('/olt/{olt}', 'update')->middleware('permission:network.olt_edit,network.edit')->name('olt.update');
            Route::delete('/olt/{olt}', 'destroy')->middleware('permission:network.olt_delete,network.delete')->name('olt.destroy');
            Route::post('/olt/{olt}/sync', 'sync')->middleware('permission:network.olt_configure,network.configure')->name('olt.sync');
            Route::post('/olt/{olt}/sync/retry', 'retrySync')->middleware('permission:network.olt_configure,network.configure')->name('olt.sync.retry');
            Route::post('/olt/{olt}/reboot-onu', 'rebootOnu')->middleware('permission:network.olt_reboot,network.reboot')->name('olt.reboot-onu');
            Route::get('/olt/{olt}/autofind', 'autofind')->name('olt.autofind');
            Route::get('/olt/{olt}/telemetry', 'telemetry')->name('olt.telemetry');
            Route::get('/olt/{olt}/port-stats', 'portStats')->name('olt.port-stats');
            Route::post('/olt/{olt}/port-stats/reset', 'resetPortStats')->middleware('permission:network.olt_configure,network.configure')->name('olt.port-stats.reset');
        });
        Route::controller(OnuController::class)->group(function () {
            Route::get('/onu', 'index')->middleware('permission:network.onu_access,network.onu_view,network.olt_access,network.olts_onus')->name('onu');
            Route::get('/onu/operations/{operation}', 'operationStatus')->middleware('permission:network.onu_access,network.onu_view,network.olt_access,network.olts_onus')->name('onu.operation-status');
            Route::post('/onu/sync-all', 'syncAll')->middleware(['permission:network.onu_access,network.onu_view', 'permission:network.onu_configure,network.configure'])->name('onu.sync-all');
            Route::post('/onu/auto-link', 'autoLink')->middleware(['permission:network.onu_access,network.onu_view', 'permission:network.onu_configure,network.configure'])->name('onu.auto-link');
            Route::delete('/onu/bulk-delete-offline', 'bulkDeleteOffline')->middleware(['permission:network.onu_access,network.onu_view', 'permission:network.onu_delete,network.delete'])->name('onu.bulk-delete-offline');
        Route::delete('/onu/bulk-delete', 'bulkDelete')->middleware(['permission:network.onu_access,network.onu_view', 'permission:network.onu_delete,network.delete', 'throttle:10,1'])->name('onu.bulk-delete');
            Route::get('/onu/{onu}', 'show')->middleware('permission:network.onu_access,network.onu_view,network.olt_access,network.olts_onus')->name('onu.show');
        });
        Route::controller(OnuController::class)->middleware('permission:network.onu_access,network.onu_view')->group(function () {
            Route::put('/onu/{onu}', 'update')->middleware(['permission:network.onu_edit,network.edit', 'throttle:20,1'])->name('onu.update');
            Route::post('/onu/{onu}/reboot', 'reboot')->middleware(['permission:network.onu_reboot,network.reboot', 'throttle:6,1'])->name('onu.reboot');
            Route::post('/onu/{onu}/factory-reset', 'factoryReset')->middleware(['permission:network.onu_configure,network.configure', 'throttle:3,1'])->name('onu.factory-reset');
            Route::get('/onu/{onu}/optical', 'optical')->middleware('throttle:20,1')->name('onu.optical');
        });

        // IP Pools
        Route::controller(IpPoolController::class)->middleware('permission:network.ip_pools_access,network.ip_pools')->group(function () {
            Route::get('/ip-pools', 'index')->name('ip-pools');
            Route::get('/ip-pools/create', 'create')->middleware('permission:network.ip_pools_create,network.create')->name('ip-pools.create');
            Route::post('/ip-pools', 'store')->middleware('permission:network.ip_pools_create,network.create')->name('ip-pools.store');
            Route::post('/ip-pools/import-mikrotik', 'importFromMikrotik')->middleware('permission:network.ip_pools_create,network.create')->name('ip-pools.import-mikrotik');
            Route::get('/ip-pools/{ipPool}', 'show')->name('ip-pools.show');
            Route::get('/ip-pools/{ipPool}/edit', 'edit')->middleware('permission:network.ip_pools_edit,network.edit')->name('ip-pools.edit');
            Route::put('/ip-pools/{ipPool}', 'update')->middleware('permission:network.ip_pools_edit,network.edit')->name('ip-pools.update');
            Route::delete('/ip-pools/{ipPool}', 'destroy')->middleware('permission:network.ip_pools_delete,network.delete')->name('ip-pools.destroy');
            Route::patch('/ip-pools/{ipPool}/toggle-status', 'toggleStatus')->middleware('permission:network.ip_pools_edit,network.edit')->name('ip-pools.toggle-status');
            Route::post('/ip-pools/{ipPool}/sync', 'syncMikrotik')->middleware('permission:network.ip_pools_configure,network.configure')->name('ip-pools.sync');
        });

        // Simple Queues
        Route::controller(SimpleQueueController::class)->middleware('permission:network.queues_access,network.queues')->group(function () {
            Route::get('/queues', 'index')->name('queues');
            Route::get('/queues/create', 'create')->middleware('permission:network.queues_create,network.create')->name('queues.create');
            Route::get('/queues/{simpleQueue}/edit', 'edit')->middleware('permission:network.queues_edit,network.edit')->name('queues.edit');
            Route::post('/queues', 'store')->middleware('permission:network.queues_create,network.create')->name('queues.store');
            Route::put('/queues/{simpleQueue}', 'update')->middleware('permission:network.queues_edit,network.edit')->name('queues.update');
            Route::delete('/queues/{simpleQueue}', 'destroy')->middleware('permission:network.queues_delete,network.delete')->name('queues.destroy');
            Route::post('/queues/{simpleQueue}/sync', 'sync')->middleware('permission:network.queues_configure,network.configure')->name('queues.sync');
            Route::patch('/queues/{simpleQueue}/toggle', 'toggleStatus')->middleware('permission:network.queues_edit,network.edit')->name('queues.toggle');
            Route::post('/queues/import-mikrotik', 'importFromMikrotik')->middleware('permission:network.queues_create,network.create')->name('queues.import-mikrotik');
            Route::post('/queues/sync-all', 'syncAll')->middleware('permission:network.queues_configure,network.configure')->name('queues.sync-all');
            Route::get('/queues/queue-types/{router}', 'queueTypes')->name('queues.queue-types');
        });

        // VLANs & Network Map
        Route::controller(VlanController::class)->middleware('permission:network.vlans_access,network.vlans')->group(function () {
            Route::get('/vlans', 'index')->name('vlans');
            Route::get('/vlans/create', 'create')->middleware('permission:network.vlans_create,network.create')->name('vlans.create');
            Route::post('/vlans', 'store')->middleware('permission:network.vlans_create,network.create')->name('vlans.store');
            Route::post('/vlans/import-mikrotik', 'importFromMikrotik')->middleware('permission:network.vlans_create,network.create')->name('vlans.import-mikrotik');
            Route::get('/vlans/router-interfaces/{router}', 'getRouterInterfaces')->name('vlans.router-interfaces');
            Route::get('/vlans/{vlan}/edit', 'edit')->middleware('permission:network.vlans_edit,network.edit')->name('vlans.edit');
            Route::get('/vlans/{vlan}', 'show')->name('vlans.show');
            Route::put('/vlans/{vlan}', 'update')->middleware('permission:network.vlans_edit,network.edit')->name('vlans.update');
            Route::delete('/vlans/{vlan}', 'destroy')->middleware('permission:network.vlans_delete,network.delete')->name('vlans.destroy');
            Route::patch('/vlans/{vlan}/toggle-status', 'toggleStatus')->middleware('permission:network.vlans_edit,network.edit')->name('vlans.toggle-status');
            Route::post('/vlans/{vlan}/sync', 'syncMikrotik')->middleware('permission:network.vlans_configure,network.configure')->name('vlans.sync');
        });
        Route::get('/map', [NetworkMapController::class, 'index'])->middleware('permission:network.map_access,network.map')->name('map');
        Route::post('/map/coordinates', [NetworkMapController::class, 'updateCoordinates'])->middleware('permission:network.map_access,network.map')->name('map.update-coordinates');
        Route::post('/map/center', [NetworkMapController::class, 'updateMapCenter'])->middleware('permission:network.map_access,network.map')->name('map.update-center');
        Route::get('/diagram', [NetworkDiagramController::class, 'index'])->middleware('permission:network.map_access,network.map')->name('diagram');
    });

    // Reseller Network Management (Prefix: admin/resellers)
    Route::prefix('resellers')->name('resellers.')->group(function () {
        // 2. Subscriptions & Billing (Panel Licenses & Renewals)
        Route::controller(ResellerSubscriptionController::class)->group(function () {
            Route::middleware('permission:resellers.subscriptions_access,resellers.subscriptions')->group(function () {
                Route::get('/subscriptions', 'index')->name('subscriptions');
                Route::get('/subscriptions/{id}/details', 'details')->whereNumber('id')->name('subscriptions.details');
            });
            Route::middleware('permission:resellers.subscriptions_manage')->group(function () {
                Route::post('/subscriptions/renew', 'renew')->name('subscriptions.renew');
                Route::post('/subscriptions/generate-bills', 'generateMonthlyBills')->name('subscriptions.generate-bills');
                Route::post('/subscriptions/update-charge', 'updatePanelCharge')->name('subscriptions.update-charge');
                Route::post('/subscriptions/{id}/toggle-status', 'togglePanelStatus')->whereNumber('id')->name('subscriptions.toggle-status');
                Route::delete('/subscriptions/invoices/{id}', 'destroyInvoice')->whereNumber('id')->name('subscriptions.invoices.destroy');
            });
        });

        // 3. Invoices & Receipts (Subscription & Bandwidth Invoices)
        Route::controller(ResellerInvoiceController::class)->group(function () {
            Route::get('/renew', 'renewPage')->name('renew');
            Route::post('/renew/online-initiate', 'initiateOnlineRenewal')->name('renew.online.initiate');
            Route::get('/renew/bkash/callback', 'handleBkashRenewalCallback')->name('renew.bkash.callback');
            Route::get('/invoices', 'index')->middleware('permission:resellers.billing_access,resellers.billing,billing.wholesale_access,billing.wholesale')->name('invoices');
            Route::get('/invoices/export', 'exportCsv')->middleware('permission:resellers.billing_export,resellers.billing_access,resellers.billing,billing.wholesale_access,billing.wholesale')->name('invoices.export');
            Route::get('/invoices/print-report', 'printReport')->middleware('permission:resellers.billing_export,resellers.billing_access,resellers.billing,billing.wholesale_access,billing.wholesale')->name('invoices.print-report');
            Route::get('/invoices/{id}', 'show')->whereNumber('id')->middleware('permission:resellers.billing_access,resellers.billing,billing.wholesale_access,billing.wholesale')->name('invoices.show');
            Route::post('/invoices/{id}/pay', 'recordPayment')->whereNumber('id')->middleware('permission:resellers.billing_collect')->name('invoices.pay');
            Route::post('/invoices/{id}/pay-wallet', 'payWithWallet')->whereNumber('id')->middleware('permission:resellers.billing_pay')->name('invoices.pay-wallet');
            Route::get('/invoices/{id}/print', 'printInvoice')->whereNumber('id')->middleware('permission:resellers.billing_access,resellers.billing,billing.wholesale_access,billing.wholesale')->name('invoices.print');
            Route::put('/invoices/{id}', 'update')->whereNumber('id')->middleware('permission:resellers.billing_edit')->name('invoices.update');
            Route::delete('/invoices/{id}', 'destroy')->whereNumber('id')->middleware('permission:resellers.billing_delete')->name('invoices.destroy');
        });

        // 3b. Reseller Margin & Profit Rates
        Route::controller(ResellerDirectoryController::class)->group(function () {
            Route::get('/margins', 'marginsIndex')->middleware('permission:resellers.billing_access,resellers.billing,billing.wholesale_access,billing.wholesale')->name('margins');
            Route::get('/margins/export', 'marginsExportCsv')->middleware('permission:resellers.billing_export,resellers.billing_access,resellers.billing,billing.wholesale_access,billing.wholesale')->name('margins.export');
            Route::get('/margins/print', 'marginsPrintReport')->middleware('permission:resellers.billing_export,resellers.billing_access,resellers.billing,billing.wholesale_access,billing.wholesale')->name('margins.print');
            Route::get('/margins/{id}', 'marginsShow')->whereNumber('id')->middleware('permission:resellers.billing_access,resellers.billing,billing.wholesale_access,billing.wholesale')->name('margins.show');
        });

        // 4. Wallets & Balances (Prepaid Balances, Credit Limits & Overdrafts)
        Route::controller(ResellerWalletController::class)->group(function () {
            Route::get('/wallets', 'index')->middleware('permission:resellers.wallet_access,resellers.wallet')->name('wallets');
            Route::post('/wallets/adjust', 'adjustBalance')->middleware('permission:resellers.wallet_adjust')->name('wallets.adjust');
            Route::post('/wallets/credit-limit', 'updateCreditLimit')->middleware('permission:resellers.wallet_credit_limit')->name('wallets.credit-limit');
        });

        // 5. Recharge & Adjustment Ledger (Audit Logs & Transaction Vouchers)
        Route::controller(ResellerLedgerController::class)->group(function () {
            Route::get('/ledger', 'index')->middleware('permission:resellers.ledger_access,resellers.ledger')->name('ledger');
            Route::get('/monthly-summary', 'monthlySummary')->middleware('permission:resellers.monthly_summary_access')->name('monthly-summary');
            Route::get('/ledger/export', 'exportCsv')->middleware('permission:resellers.ledger_export,resellers.ledger_access,resellers.ledger')->name('ledger.export');
            Route::get('/ledger/print', 'printReport')->middleware('permission:resellers.ledger_export,resellers.ledger_access,resellers.ledger')->name('ledger.print');
            Route::get('/ledger/{id}/voucher', 'printVoucher')->whereNumber('id')->middleware('permission:resellers.ledger_access,resellers.ledger')->name('ledger.voucher');
            Route::get('/ledger/{id}', 'show')->whereNumber('id')->middleware('permission:resellers.ledger_access,resellers.ledger')->name('ledger.show');
        });

        // 6. Recharge History & Payment Requests (Online PGW, Bank & Cash Top-ups)
        Route::controller(ResellerRechargeController::class)->group(function () {
            Route::get('/recharge', 'index')->middleware('permission:resellers.recharge_access,resellers.recharge')->name('recharge');
            Route::get('/recharge/online', 'onlineRechargePage')->middleware('permission:resellers.recharge_online,resellers.recharge_access,resellers.recharge')->name('recharge.online.page');
            Route::post('/recharge', 'store')->middleware('permission:resellers.recharge_create')->name('recharge.store');
            Route::post('/recharge/online', 'onlineRecharge')->middleware('permission:resellers.recharge_online')->name('recharge.online');
            Route::post('/recharge/bkash/initiate', 'initiateBkashCheckout')->middleware('permission:resellers.recharge_online')->name('recharge.bkash.initiate');
            Route::get('/recharge/bkash/callback', 'handleBkashCallback')->middleware('permission:resellers.recharge_online,resellers.recharge_create')->name('recharge.bkash.callback');
            Route::get('/recharge/export', 'exportCsv')->middleware('permission:resellers.recharge_export')->name('recharge.export');
            Route::get('/recharge/print', 'printReport')->middleware('permission:resellers.recharge_print')->name('recharge.print');
            Route::post('/recharge/{id}/approve', 'approve')->whereNumber('id')->middleware('permission:resellers.recharge_approve')->name('recharge.approve');
            Route::post('/recharge/{id}/reject', 'reject')->whereNumber('id')->middleware('permission:resellers.recharge_approve')->name('recharge.reject');
            Route::get('/recharge/{id}/receipt', 'receipt')->whereNumber('id')->middleware('permission:resellers.recharge_access,resellers.recharge')->name('recharge.receipt');
            Route::get('/recharge/{id}/print', 'printReceipt')->whereNumber('id')->middleware('permission:resellers.recharge_access,resellers.recharge')->name('recharge.receipt.print');
            Route::delete('/recharge/{id}', 'destroy')->whereNumber('id')->middleware('permission:resellers.recharge_delete')->name('recharge.destroy');
        });

        // 7. Bandwidth Allocation & Wholesale MRTG (Committed CIR, Burstable MIR, VLAN & Router Simple Queues)
        Route::controller(ResellerBandwidthController::class)->group(function () {
            Route::get('/bandwidth', 'index')->middleware('permission:resellers.bandwidth_access,resellers.bandwidth')->name('bandwidth');
            Route::get('/bandwidth/traffic', 'trafficTelemetry')->middleware('permission:resellers.bandwidth_access,resellers.bandwidth')->name('bandwidth.traffic');
            Route::get('/bandwidth/{id}/traffic', 'trafficStats')->whereNumber('id')->middleware('permission:resellers.bandwidth_access,resellers.bandwidth')->name('bandwidth.traffic-stats');
            Route::post('/bandwidth/request-upgrade', 'requestUpgrade')->middleware('permission:resellers.bandwidth_access,resellers.bandwidth')->name('bandwidth.request-upgrade');
            Route::get('/bandwidth/export', 'exportCsv')->middleware('permission:resellers.bandwidth_export,resellers.bandwidth_access,resellers.bandwidth')->name('bandwidth.export');
            Route::get('/bandwidth/print', 'printReport')->middleware('permission:resellers.bandwidth_export,resellers.bandwidth_access,resellers.bandwidth')->name('bandwidth.print');
            Route::get('/capacity', 'capacity')->middleware('permission:resellers.capacity_access,resellers.capacity')->name('capacity');
            Route::post('/bandwidth', 'saveAllocation')->middleware('permission:resellers.bandwidth_create,resellers.bandwidth_edit')->name('bandwidth.save');
            Route::post('/bandwidth/{id}/sync', 'syncMikrotik')->whereNumber('id')->middleware('permission:resellers.bandwidth_sync')->name('bandwidth.sync');
            Route::post('/bandwidth/{id}/toggle-status', 'toggleStatus')->whereNumber('id')->middleware('permission:resellers.bandwidth_edit')->name('bandwidth.toggle-status');
            Route::delete('/bandwidth/{id}', 'deleteAllocation')->whereNumber('id')->middleware('permission:resellers.bandwidth_delete')->name('bandwidth.delete');
            Route::get('/bandwidth/invoices/{id}', 'showInvoice')->whereNumber('id')->middleware('permission:resellers.billing_access,resellers.billing')->name('bandwidth.invoice.show');
            Route::post('/bandwidth/invoices/{id}/pay', 'collectPayment')->whereNumber('id')->middleware('permission:resellers.bandwidth_bill_collect')->name('bandwidth.invoice.pay');
            Route::get('/bandwidth/invoices/{id}/receipt', 'printReceipt')->whereNumber('id')->middleware('permission:resellers.billing_access,resellers.billing')->name('bandwidth.invoice.receipt');
        });

        // 7b. Wholesale Bandwidth Rate Plans / Tariff Cards
        Route::controller(ResellerBandwidthPlanController::class)->group(function () {
            Route::get('/bandwidth-plans', 'index')->middleware('permission:resellers.bandwidth_plans_access,resellers.bandwidth_plans,resellers.bandwidth_access,resellers.bandwidth')->name('bandwidth-plans');
            Route::post('/bandwidth-plans', 'store')->middleware('permission:resellers.bandwidth_plans_create')->name('bandwidth-plans.store');
            Route::post('/bandwidth-plans/{id}', 'update')->whereNumber('id')->middleware('permission:resellers.bandwidth_plans_edit')->name('bandwidth-plans.update');
            Route::post('/bandwidth-plans/{id}/toggle-status', 'toggleStatus')->whereNumber('id')->middleware('permission:resellers.bandwidth_plans_edit')->name('bandwidth-plans.toggle-status');
            Route::delete('/bandwidth-plans/{id}', 'destroy')->whereNumber('id')->middleware('permission:resellers.bandwidth_plans_delete')->name('bandwidth-plans.destroy');
        });

        // 1. Reseller Directory & Onboarding (All Resellers List, Contact Details & Profiles)
        Route::controller(ResellerDirectoryController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:resellers.access,resellers.view')->name('index');
            Route::get('/create', 'create')->middleware('permission:resellers.create')->name('create');
            Route::post('/', 'store')->middleware('permission:resellers.create')->name('store');
            Route::get('/{reseller}', 'show')->whereNumber('reseller')->middleware('permission:resellers.access,resellers.view')->name('show');
            Route::get('/{reseller}/edit', 'edit')->whereNumber('reseller')->middleware('permission:resellers.edit')->name('edit');
            Route::put('/{reseller}', 'update')->whereNumber('reseller')->middleware('permission:resellers.edit')->name('update');
            Route::delete('/{reseller}', 'destroy')->whereNumber('reseller')->middleware('permission:resellers.delete')->name('destroy');
            Route::post('/{reseller}/toggle-status', 'toggleStatus')->whereNumber('reseller')->middleware('permission:resellers.edit')->name('toggle-status');
            Route::post('/vat-settings', 'updateVatSettings')->middleware('permission:resellers.edit')->name('vat-settings');
            Route::post('/{reseller}/toggle-vat', 'toggleVat')->whereNumber('reseller')->middleware('permission:resellers.edit')->name('toggle-vat');
            Route::post('/{reseller}/adjust-wallet', 'adjustWallet')->whereNumber('reseller')->middleware('permission:resellers.wallet_adjust')->name('adjust-wallet');
            Route::post('/{reseller}/portal-login', 'portalLogin')->whereNumber('reseller')->middleware('permission:resellers.portal')->name('portal-login');
            Route::post('/{reseller}/portal-invitation', 'portalInvitation')->whereNumber('reseller')->middleware(['permission:resellers.portal', 'throttle:6,1'])->name('portal-invitation');
        });
    });

    // 10. System Users & Login Accounts (Prefix: admin/users)
    Route::prefix('users')->name('users.')->group(function () {
        Route::middleware('permission:users.view')->group(function () {
            Route::controller(TenantUserController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/export', 'exportCsv')->middleware('permission:users.export')->name('export');
                Route::get('/print', 'printReport')->middleware('permission:users.export')->name('print');
                Route::get('/{id}', 'show')->whereNumber('id')->name('show');
            });
        });
        Route::post('/', [TenantUserController::class, 'store'])->middleware('permission:users.create')->name('store');
        Route::middleware('permission:users.edit')->group(function () {
            Route::controller(TenantUserController::class)->group(function () {
                Route::put('/{id}', 'update')->whereNumber('id')->name('update');
                Route::post('/{id}/toggle-status', 'toggleStatus')->whereNumber('id')->name('toggle-status');
                Route::post('/{id}/reset-password', 'resetPassword')->whereNumber('id')->name('reset-password');
            });
        });
        Route::delete('/{id}', [TenantUserController::class, 'destroy'])->whereNumber('id')->middleware('permission:users.delete')->name('destroy');
    });

    // 4. Staff Management & HRM Routes (Prefix: admin/staff)
    Route::prefix('staff')->name('staff.')->group(function () {
        Route::middleware('permission:staff.access,staff.view')->group(function () {
            Route::controller(TenantStaffController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/isp', 'ispStaff')->middleware('permission:staff.isp_access,staff.isp')->name('isp');
                Route::get('/resellers', 'resellerRoster')->middleware('permission:staff.resellers_access,staff.resellers')->name('resellers');
                Route::get('/export', 'exportCsv')->name('export');
                Route::get('/print', 'printReport')->name('print');
                Route::get('/{staff}', 'show')->whereNumber('staff')->name('show');
            });
        });

        Route::get('/logs', [TenantStaffLogController::class, 'activityLogs'])->middleware('permission:staff.logs_access,staff.logs')->name('logs');
        Route::delete('/logs/clear', [TenantStaffLogController::class, 'clearLogs'])->middleware('permission:staff.logs_access,staff.logs')->name('logs.clear');
        Route::get('/commissions', [TenantStaffCommissionController::class, 'commissions'])->middleware('permission:staff.commissions_access,staff.commissions')->name('commissions');
        Route::get('/commissions/{id}/print', [TenantStaffCommissionController::class, 'printCommissionStatement'])->whereNumber('id')->middleware('permission:staff.commissions_access,staff.commissions')->name('commissions.print');

        Route::prefix('payroll')->name('payroll.')->controller(TenantStaffPayrollController::class)->group(function () {
            Route::middleware('permission:staff.payroll_access,staff.payroll')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{id}/payslip', 'payslip')->whereNumber('id')->name('payslip');
            });
            Route::middleware('permission:staff.payroll_export')->group(function () {
                Route::get('/export', 'exportCsv')->name('export');
            });
            Route::middleware('permission:staff.payroll_manage')->group(function () {
                Route::post('/profile', 'saveSalaryProfile')->name('profile');
                Route::post('/generate', 'generate')->name('generate');
                Route::post('/store', 'storePayroll')->name('store');
                Route::put('/{id}', 'updatePayroll')->whereNumber('id')->name('update');
                Route::post('/advance', 'storeAdvance')->name('advance');
                Route::put('/advance/{id}', 'updateAdvance')->whereNumber('id')->name('advance.update');
            });
            Route::middleware('permission:staff.payroll_pay')->group(function () {
                Route::post('/{id}/pay', 'pay')->whereNumber('id')->name('pay');
            });
            Route::middleware('permission:staff.payroll_delete')->group(function () {
                Route::delete('/{id}', 'destroyPayroll')->whereNumber('id')->name('destroy');
                Route::delete('/advance/{id}', 'destroyAdvance')->whereNumber('id')->name('advance.destroy');
            });
        });

        Route::middleware('permission:staff.attendance_access,staff.attendance')->group(function () {
            Route::controller(TenantStaffAttendanceController::class)->group(function () {
                Route::get('/attendance', 'attendance')->name('attendance');
                Route::post('/attendance/mark', 'markAttendance')->name('attendance.mark');
                Route::post('/attendance/punch', 'quickPunch')->name('attendance.punch');
                Route::get('/attendance/export', 'exportAttendanceCsv')->name('attendance.export');
            });
        });

        Route::post('/', [TenantStaffController::class, 'store'])->middleware('permission:staff.create')->name('store');

        Route::middleware('permission:staff.edit')->group(function () {
            Route::controller(TenantStaffController::class)->group(function () {
                Route::put('/{staff}', 'update')->whereNumber('staff')->name('update');
                Route::post('/{staff}/toggle-status', 'toggleStatus')->whereNumber('staff')->name('toggle-status');
                Route::post('/{staff}/reset-password', 'resetPassword')->whereNumber('staff')->name('reset-password');
            });
        });

        Route::delete('/{staff}', [TenantStaffController::class, 'destroy'])->whereNumber('staff')->middleware('permission:staff.delete')->name('destroy');
    });

    // 4b. Field Bill Collector Hub Routes (Prefix: admin/collector)
    Route::prefix('collector')->name('collector.')->middleware('permission:billing.collect_access,billing.collect,billing.cash_handover_access,billing.cash_handover,billing.handover_approve')->group(function () {
        Route::get('/dashboard', fn () => redirect()->route('tenant.dashboard'))->name('dashboard');
        Route::middleware('permission:billing.collect_access,billing.collect,billing.payments_view')->group(function () {
            Route::controller(TenantCollectorDashboardController::class)->group(function () {
                Route::get('/due-customers', 'dueCustomers')->name('due-customers');
                Route::get('/receipt/{payment}', 'showThermalReceipt')->whereNumber('payment')->name('receipt');
            });
        });
        Route::get('/due-customers/print', [TenantCollectorDashboardController::class, 'printDueSheet'])->middleware('permission:billing.export,billing.collect_access,billing.collect')->name('due-customers.print');
        Route::middleware('permission:billing.collect,billing.collect_access')->group(function () {
            Route::get('/collect', [TenantCollectorDashboardController::class, 'showCollectIndex'])->name('collect-index');
            Route::get('/collect/{customer}', [TenantCollectorDashboardController::class, 'showCollectPage'])->whereNumber('customer')->name('collect-page');
            Route::post('/collect', [TenantCollectorPaymentController::class, 'collectBill'])->name('collect');
            Route::post('/collect-bill', [TenantCollectorPaymentController::class, 'collectBill'])->name('collect-bill');
        });

        Route::middleware('permission:billing.cash_handover_access,billing.cash_handover,billing.handover_approve')->group(function () {
            Route::controller(TenantCollectorDashboardController::class)->group(function () {
                Route::get('/handover', 'handover')->name('handover');
                Route::get('/handover/{id}', 'showHandover')->whereNumber('id')->name('handover.show');
            });
        });
        Route::middleware('permission:billing.cash_handover_create,billing.cash_handover')->group(function () {
            Route::post('/handover', [TenantCollectorDashboardController::class, 'submitHandover'])->name('handover.submit');
            Route::post('/handover/store', [TenantCollectorDashboardController::class, 'submitHandover'])->name('handover.store');
        });

        Route::middleware('permission:billing.handover_approve')->group(function () {
            Route::controller(TenantCollectorDashboardController::class)->group(function () {
                Route::post('/handover/{id}/approve', 'approveHandover')->whereNumber('id')->name('handover.approve');
                Route::post('/handover/{id}/update', 'updateHandover')->whereNumber('id')->name('handover.update');
            });
        });
        Route::post('/handover/{id}/delete', [TenantCollectorDashboardController::class, 'deleteHandover'])->middleware('permission:billing.handover_delete,billing.handover_approve')->whereNumber('id')->name('handover.delete');
    });


    // 5. Customer Management (CRM & Subscribers) Routes (Prefix: admin/customers)
    Route::prefix('customers')->name('customers.')->group(function () {
        Route::middleware('permission:customers.access,customers.view')->group(function () {
            Route::controller(TenantCustomerController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/direct', 'index')->defaults('scope', 'isp')->name('direct');
                Route::get('/due', 'due')->name('due');
                Route::get('/expired', 'expired')->name('expired');
                Route::get('/expired-60-days', 'disconnected')->defaults('status', 'expired_60')->name('expired-60');
                Route::get('/disconnected', 'disconnected')->name('disconnected');
                Route::get('/quick-search', 'quickSearch')->name('quick-search');
                Route::get('/{customer}', 'show')->whereNumber('customer')->name('show');
            });
        });

        // Coverage Zones & Areas Dedicated Routes
        Route::controller(TenantCoverageZoneController::class)->group(function () {
            Route::get('/zones', 'index')->middleware('permission:customers.zones_access,customers.zones')->name('zones');
            Route::get('/zones/import-template', 'downloadSampleTemplate')->middleware('permission:customers.zones_import,customers.zones')->name('zones.import-template');
            Route::post('/zones/import', 'importProcess')->middleware('permission:customers.zones_import,customers.zones')->name('zones.import');
            Route::post('/zones', 'store')->middleware('permission:customers.zones_create,customers.zones')->name('zones.store');
            Route::put('/zones/{id}', 'update')->whereNumber('id')->middleware('permission:customers.zones_edit,customers.zones')->name('zones.update');
            Route::delete('/zones/{id}', 'destroy')->whereNumber('id')->middleware('permission:customers.zones_delete,customers.zones')->name('zones.destroy');
            Route::post('/zones/{id}/toggle-status', 'toggleStatus')->whereNumber('id')->middleware('permission:customers.zones_edit,customers.zones')->name('zones.toggle-status');
            Route::post('/zones/{id}/sub-areas', 'updateSubAreas')->whereNumber('id')->middleware('permission:customers.zones_edit,customers.zones')->name('zones.sub-areas');
            Route::post('/zones/bulk-assign-staff', 'bulkAssignStaff')->middleware('permission:customers.zones_edit,customers.zones')->name('zones.bulk-assign-staff');
        });
        Route::controller(\App\Http\Controllers\Tenant\Customer\TenantAreaAssignmentController::class)->group(function () {
            Route::get('/area-assignments', 'index')->middleware('permission:customers.zones_access,customers.zones')->name('area-assignments');
            Route::put('/area-assignments/{zone}', 'update')->whereNumber('zone')->middleware('permission:customers.zones_edit,customers.zones')->name('area-assignments.update');
        });

        // Live Online Sessions & Traffic
        Route::middleware('permission:customers.online_access,customers.online')->group(function () {
            Route::get('/online', [TenantCustomerController::class, 'online'])->name('online');
            Route::post('/sync-online-sessions', [TenantCustomerController::class, 'syncOnlineSessions'])->name('sync-online');
        });
        Route::middleware('permission:customers.view,customers.online')->group(function () {
            Route::controller(TenantCustomerController::class)->group(function () {
                Route::post('/{customer}/ping', 'pingCustomer')->whereNumber('customer')->name('ping');
                Route::post('/batch-traffic', 'getBatchTraffic')->name('batch-traffic');
                Route::get('/{customer}/traffic', 'getTraffic')->whereNumber('customer')->name('traffic');
                Route::get('/{customer}/usage-history', 'getUsageHistory')->whereNumber('customer')->name('usage-history');
            });
        });
        Route::post('/{customer}/kick-session', [TenantCustomerController::class, 'kickSession'])->middleware('permission:network.disconnect_user,customers.online_access,customers.online')->whereNumber('customer')->name('kick-session');

        // Peak / Off-Peak Bandwidth Schedules (RADIUS Framed-Pool + PoD)
        Route::controller(\App\Http\Controllers\Tenant\Customer\TenantBandwidthScheduleController::class)
            ->prefix('bandwidth-schedules')
            ->name('bandwidth-schedules')
            ->group(function () {
                Route::get('/', 'index')->middleware('permission:customers.bandwidth_schedules_access,customers.bandwidth_schedules');
                Route::post('/', 'store')->middleware('permission:customers.bandwidth_schedules_manage,customers.bandwidth_schedules')->name('.store');
                Route::put('/{schedule}', 'update')->whereNumber('schedule')->middleware('permission:customers.bandwidth_schedules_manage,customers.bandwidth_schedules')->name('.update');
                Route::post('/{schedule}/toggle', 'toggle')->whereNumber('schedule')->middleware('permission:customers.bandwidth_schedules_manage,customers.bandwidth_schedules')->name('.toggle');
                Route::post('/{schedule}/apply', 'applyNow')->whereNumber('schedule')->middleware('permission:customers.bandwidth_schedules_manage,customers.bandwidth_schedules')->name('.apply');
                Route::delete('/{schedule}', 'destroy')->whereNumber('schedule')->middleware('permission:customers.bandwidth_schedules_delete,customers.bandwidth_schedules_manage')->name('.destroy');
            });

        // Create / Import / Export / Analytics / Portal
        Route::middleware('permission:customers.create')->group(function () {
            Route::get('/create', [TenantCustomerController::class, 'create'])->name('create');
            Route::post('/', [TenantCustomerController::class, 'store'])->name('store');
        });
        Route::middleware('permission:customers.import,customers.create')->group(function () {
            Route::controller(TenantCustomerController::class)->group(function () {
                Route::get('/import-template', 'downloadSampleTemplate')->name('import-template');
                Route::post('/import', 'importCsv')->name('import');
                Route::get('/mikrotik-import-preview', 'previewMikrotikImport')->name('mikrotik-import-preview');
                Route::post('/import-from-mikrotik', 'importFromMikrotik')->name('import-from-mikrotik');
            });
        });
        Route::get('/export', [TenantCustomerController::class, 'exportCsv'])->middleware('permission:customers.export')->name('export');
        Route::get('/monthly-analytics', [TenantCustomerController::class, 'monthlyAnalytics'])->middleware('permission:customers.analytics_access,customers.analytics')->name('monthly-analytics');
        Route::get('/monthly-analytics/{month}', [TenantCustomerController::class, 'monthlyAnalyticsShow'])->where('month', '\d{4}-\d{2}')->middleware('permission:customers.analytics_access,customers.analytics')->name('monthly-analytics.show');
        Route::middleware('permission:customers.portal')->group(function () {
            Route::post('/{customer}/portal-password/reset', [TenantCustomerController::class, 'resetPortalPassword'])->middleware('throttle:5,1')->whereNumber('customer')->name('portal-password.reset');
            Route::post('/{customer}/portal-login', [TenantCustomerController::class, 'portalLogin'])->whereNumber('customer')->name('portal-login');
        });

        // Edit / Status / Delete
        Route::middleware('permission:customers.edit')->group(function () {
            Route::controller(TenantCustomerController::class)->group(function () {
                Route::post('/bulk-mac-lock', 'bulkMacLock')->name('bulk-mac-lock');
                Route::get('/{customer}/edit', 'edit')->whereNumber('customer')->name('edit');
                Route::put('/{customer}', 'update')->whereNumber('customer')->name('update');
                Route::post('/{customer}/renew', 'renewSubscription')->whereNumber('customer')->name('renew');
                Route::post('/{customer}/assign-collector', 'assignCollector')->whereNumber('customer')->name('assign-collector');
            });
        });
        Route::controller(TenantCustomerController::class)->group(function () {
            Route::post('/{customer}/update-pppoe', 'updatePppoe')->middleware('permission:customers.pppoe_edit')->whereNumber('customer')->name('update-pppoe');
            Route::post('/{customer}/sync-radius', 'syncRadius')->middleware('permission:customers.pppoe_edit')->whereNumber('customer')->name('sync-radius');
            Route::post('/{customer}/sync-onu', 'syncOnu')->middleware('permission:network.onu_access,network.onu_view')->whereNumber('customer')->name('sync-onu');
            Route::post('/{customer}/update-package', 'updatePackage')->middleware('permission:customers.package_edit')->whereNumber('customer')->name('update-package');
            Route::post('/{customer}/transfer-reseller', 'transferReseller')->middleware('permission:customers.transfer_reseller')->whereNumber('customer')->name('transfer-reseller');
            Route::post('/{customer}/update-note', 'updateNote')->middleware('permission:customers.note_edit')->whereNumber('customer')->name('update-note');
        });
        Route::middleware('permission:customers.mikrotik_sync,customers.edit')->group(function () {
            Route::controller(TenantCustomerController::class)->group(function () {
                Route::post('/{customer}/sync-mikrotik', 'syncMikrotik')->whereNumber('customer')->name('sync-mikrotik');
                Route::post('/sync-all-mikrotik', 'syncAllMikrotik')->name('sync-all-mikrotik');
                Route::post('/two-way-sync', 'twoWaySmartSync')->name('two-way-sync');
            });
        });
        Route::middleware('permission:customers.status_toggle')->group(function () {
            Route::controller(TenantCustomerController::class)->group(function () {
                Route::post('/{customer}/toggle-status', 'toggleStatus')->whereNumber('customer')->name('toggle-status');
                Route::post('/{customer}/toggle-mikrotik', 'toggleMikrotikSecret')->whereNumber('customer')->name('toggle-mikrotik');
                Route::post('/{customer}/update-status', 'updateStatus')->whereNumber('customer')->name('update-status');
            });
        });
        Route::delete('/{customer}', [TenantCustomerController::class, 'destroy'])->middleware('permission:customers.delete')->whereNumber('customer')->name('destroy');

        // Financial & Collection Actions on Customers
        Route::controller(TenantCustomerController::class)->group(function () {
            Route::get('/print', 'printReport')->middleware('permission:customers.access,customers.view,customers.export')->name('print');
            Route::post('/{customer}/update-monthly-bill', 'updateMonthlyBill')->middleware('permission:customers.bill_edit')->whereNumber('customer')->name('update-monthly-bill');
            Route::post('/{customer}/update-billing-cycle', 'updateBillingCycle')->middleware('permission:customers.cycle_edit')->whereNumber('customer')->name('update-billing-cycle');
            Route::post('/{customer}/update-balance', 'updateBalance')->middleware('permission:customers.due_edit')->whereNumber('customer')->name('update-balance');
            Route::post('/{customer}/update-due-balance', 'updateDueBalance')->middleware('permission:customers.due_edit')->whereNumber('customer')->name('update-due-balance');
        });
        Route::controller(TenantCustomerPaymentController::class)->group(function () {
            Route::get('/bulk-payments', 'bulkPaymentPage')->middleware('permission:customers.bulk_payments_access,customers.bulk_payments')->name('bulk-payments');
            Route::get('/bulk-payments/search', 'bulkPaymentSearch')->middleware('permission:customers.bulk_payments_access,customers.bulk_payments')->name('bulk-payments.search');
            Route::get('/bulk-payments/print', 'printBulkPayments')->middleware('permission:customers.bulk_payments_access,customers.bulk_payments,billing.export')->name('bulk-payments.print');
            Route::post('/bulk-payments/process', 'processBulkPayment')->middleware('permission:customers.bulk_payments_access,customers.bulk_payments')->name('bulk-payments.process');
            Route::post('/bulk-pay-bills', 'processBulkPayment')->middleware('permission:customers.bulk_payments_access,customers.bulk_payments')->name('bulk-pay-bills');
            Route::post('/{customer}/pay-bill', 'receivePayment')->middleware('permission:billing.collect_access,billing.collect')->whereNumber('customer')->name('pay-bill');
            Route::post('/{customer}/payment', 'receivePayment')->middleware('permission:billing.collect_access,billing.collect')->whereNumber('customer')->name('payment');
        });
        Route::get('/{customer}/bangla-qr', [TenantCustomerController::class, 'showBanglaQrPage'])->middleware('permission:customers.access,customers.view,billing.collect_access,billing.collect')->whereNumber('customer')->name('bangla-qr');
        Route::get('/{customer}/bkash/callback', [TenantCustomerController::class, 'handleBkashPaymentCallback'])->middleware('permission:customers.access,customers.view,billing.collect_access,billing.collect')->whereNumber('customer')->name('bkash.callback');
        Route::get('/payments/{payment}/receipt', [TenantCustomerPaymentController::class, 'printReceipt'])->middleware('permission:customers.access,customers.view,billing.collect_access,billing.collect')->whereNumber('payment')->name('payments.receipt');
        Route::get('/{customer}/payments', [TenantCustomerPaymentController::class, 'history'])->middleware('permission:customers.access,customers.view,billing.collect_access,billing.collect')->whereNumber('customer')->name('payments.history');
    });

    // Billing & Finance (Prefix: admin/finance)
    Route::prefix('finance')->name('finance.')->group(function () {
        // 1. Customer Invoices & Billing Catch-Up
        Route::get('/billing-catchup', [TenantCustomerInvoiceController::class, 'billingCatchUp'])->middleware('permission:billing.catchup_access,billing.catchup')->name('billing-catchup');
        Route::post('/billing-catchup/execute', [TenantCustomerInvoiceController::class, 'executeBillingCatchUp'])->middleware('permission:billing.catchup_run')->name('billing-catchup.execute');
        Route::middleware('permission:billing.invoices_access,billing.invoices,billing.payments_view')->group(function () {
            Route::controller(TenantCustomerInvoiceController::class)->group(function () {
                Route::get('/invoices', 'index')->name('invoices');
                Route::get('/invoices/{id}', 'show')->whereNumber('id')->name('invoices.show');
                Route::get('/invoices/{id}/print', 'printInvoice')->whereNumber('id')->name('invoices.print');
            });
        });
        Route::middleware('permission:billing.export,billing.invoices_access,billing.invoices')->group(function () {
            Route::get('/invoices/export', [TenantCustomerInvoiceController::class, 'exportCsv'])->name('invoices.export');
            Route::get('/invoices/print-report', [TenantCustomerInvoiceController::class, 'printReport'])->name('invoices.print-report');
        });
        Route::middleware('permission:billing.invoices_create,billing.invoices')->group(function () {
            Route::post('/invoices', [TenantCustomerInvoiceController::class, 'store'])->name('invoices.store');
            Route::post('/invoices/generate-monthly', [TenantCustomerInvoiceController::class, 'generateMonthlyInvoices'])->name('invoices.generate-monthly');
        });
        Route::post('/invoices/{id}/pay', [TenantCustomerInvoiceController::class, 'recordPayment'])->middleware('permission:billing.collect_access,billing.collect')->whereNumber('id')->name('invoices.pay');
        Route::post('/invoices/{id}/reverse-payment', [TenantCustomerInvoiceController::class, 'reversePayment'])->middleware('permission:billing.payments_approve,billing.invoices')->whereNumber('id')->name('invoices.reverse-payment');
        Route::middleware('permission:billing.invoices_delete,billing.invoices')->group(function () {
            Route::post('/invoices/{id}/cancel', [TenantCustomerInvoiceController::class, 'cancel'])->whereNumber('id')->name('invoices.cancel');
            Route::delete('/invoices/{id}', [TenantCustomerInvoiceController::class, 'destroy'])->whereNumber('id')->name('invoices.destroy');
        });

        // 2. Payment Collections & Receipts
        Route::controller(TenantCustomerPaymentReceiptController::class)->group(function () {
            Route::get('/payments', 'index')->middleware('permission:billing.payments_view,billing.invoices_access,billing.invoices,billing.collect_access,billing.collect')->name('payments');
            Route::post('/payments', 'store')->middleware('permission:billing.collect_access,billing.collect')->name('payments.store');
            Route::get('/payments/export', 'exportCsv')->middleware('permission:billing.export,billing.collect_access,billing.collect')->name('payments.export');
            Route::get('/payments/print', 'printReport')->middleware('permission:billing.export,billing.collect_access,billing.collect')->name('payments.print');
            Route::get('/payments/{id}', 'show')->middleware('permission:billing.payments_view,billing.invoices_access,billing.invoices,billing.collect_access,billing.collect')->whereNumber('id')->name('payments.show');
        });
        Route::middleware('permission:billing.payments_approve')->group(function () {
            Route::controller(TenantCustomerPaymentReceiptController::class)->group(function () {
                Route::post('/payments/{id}/sms', 'sendSms')->whereNumber('id')->name('payments.sms');
                Route::post('/payments/{id}/void', 'voidPayment')->whereNumber('id')->name('payments.void');
                Route::post('/payments/{id}/approve', 'approvePayment')->whereNumber('id')->name('payments.approve');
                Route::post('/payments/{id}/reject', 'rejectPayment')->whereNumber('id')->name('payments.reject');
            });
        });

        // 2b. Collector Collections Summary & Receipts Audit
        Route::get('/collector-collections/export', [TenantCollectorCollectionReportController::class, 'exportCsv'])->middleware('permission:billing.export,billing.collector_reports_access,billing.collector_reports')->name('collector-collections.export');
        Route::middleware('permission:billing.collector_reports_access,billing.collector_reports')->group(function () {
            Route::controller(TenantCollectorCollectionReportController::class)->group(function () {
                Route::get('/collector-collections', 'index')->name('collector-collections');
                Route::get('/collector-collections/{collector}', 'showDetails')->name('collector-collections.show');
            });
        });

        // 3. Daily Cash Handover & Closing
        Route::middleware('permission:billing.cash_handover_access,billing.cash_handover,billing.handover_approve')->group(function () {
            Route::controller(TenantCashHandoverController::class)->group(function () {
                Route::get('/cash-handover', 'index')->name('cash-handover');
                Route::get('/cash-handover/collector-cash', 'getCollectorPendingCash')->name('cash-handover.collector-cash');
                Route::get('/cash-handover/{id}', 'show')->whereNumber('id')->name('cash-handover.show');
                Route::get('/cash-handover/{id}/print', 'printVoucher')->whereNumber('id')->name('cash-handover.print');
            });
        });
        Route::post('/cash-handover', [TenantCashHandoverController::class, 'store'])->middleware('permission:billing.cash_handover_create,billing.cash_handover')->name('cash-handover.store');
        Route::get('/cash-handover/export', [TenantCashHandoverController::class, 'exportCsv'])->middleware('permission:billing.export,billing.cash_handover_access,billing.cash_handover')->name('cash-handover.export');
        Route::middleware('permission:billing.handover_approve')->group(function () {
            Route::post('/cash-handover/{id}/approve', [TenantCashHandoverController::class, 'approve'])->whereNumber('id')->name('cash-handover.approve');
            Route::post('/cash-handover/{id}/reject', [TenantCashHandoverController::class, 'reject'])->whereNumber('id')->name('cash-handover.reject');
        });

        // 4. Reseller Wholesale Billing
        Route::middleware('permission:billing.wholesale_access,billing.wholesale')->group(function () {
            Route::get('/wholesale-billing', [TenantWholesaleBillingController::class, 'index'])->name('wholesale-billing');
            Route::get('/wholesale-billing/{id}', [TenantWholesaleBillingController::class, 'show'])->whereNumber('id')->name('wholesale-billing.show');
            Route::get('/wholesale-billing/{id}/print', [TenantWholesaleBillingController::class, 'printInvoice'])->whereNumber('id')->name('wholesale-billing.print');
        });
        Route::get('/wholesale-billing/export', [TenantWholesaleBillingController::class, 'exportCsv'])->middleware('permission:billing.export,billing.wholesale_access,billing.wholesale')->name('wholesale-billing.export');
        Route::middleware('permission:billing.wholesale_create')->group(function () {
            Route::post('/wholesale-billing', [TenantWholesaleBillingController::class, 'store'])->name('wholesale-billing.store');
            Route::post('/wholesale-billing/generate-monthly', [TenantWholesaleBillingController::class, 'generateMonthlyBills'])->name('wholesale-billing.generate-monthly');
        });
        Route::post('/wholesale-billing/{id}/pay', [TenantWholesaleBillingController::class, 'recordPayment'])->middleware('permission:billing.wholesale_collect')->whereNumber('id')->name('wholesale-billing.pay');
        Route::middleware('permission:billing.wholesale_delete')->group(function () {
            Route::post('/wholesale-billing/{id}/cancel', [TenantWholesaleBillingController::class, 'cancel'])->whereNumber('id')->name('wholesale-billing.cancel');
            Route::delete('/wholesale-billing/{id}', [TenantWholesaleBillingController::class, 'destroy'])->whereNumber('id')->name('wholesale-billing.destroy');
        });

        // 5. Online Gateway Transactions
        Route::middleware('permission:billing.gateways_access,billing.gateways')->group(function () {
            Route::get('/gateway-transactions', [TenantGatewayTransactionController::class, 'index'])->name('gateway-transactions');
            Route::get('/gateway-transactions/{id}', [TenantGatewayTransactionController::class, 'show'])->whereNumber('id')->name('gateway-transactions.show');
        });
        Route::get('/gateway-transactions/export', [TenantGatewayTransactionController::class, 'exportCsv'])->middleware('permission:billing.export,billing.gateways_access,billing.gateways')->name('gateway-transactions.export');
        Route::middleware('permission:billing.gateways_manage')->group(function () {
            Route::post('/gateway-transactions/{id}/verify', [TenantGatewayTransactionController::class, 'verifyStatus'])->whereNumber('id')->name('gateway-transactions.verify');
            Route::post('/gateway-transactions/{id}/refund', [TenantGatewayTransactionController::class, 'refund'])->whereNumber('id')->name('gateway-transactions.refund');
        });

        // 6. Income & Expense Accounts
        Route::middleware('permission:billing.expenses_access,billing.expenses')->group(function () {
            Route::get('/expenses', [TenantExpenseAccountController::class, 'index'])->name('expenses');
            Route::get('/expenses/{id}', [TenantExpenseAccountController::class, 'show'])->whereNumber('id')->name('expenses.show');
        });
        Route::get('/expenses/export', [TenantExpenseAccountController::class, 'exportCsv'])->middleware('permission:billing.export')->name('expenses.export');
        Route::post('/expenses', [TenantExpenseAccountController::class, 'store'])->middleware('permission:billing.expenses_create')->name('expenses.store');
        Route::put('/expenses/{id}', [TenantExpenseAccountController::class, 'update'])->middleware('permission:billing.expenses_edit')->whereNumber('id')->name('expenses.update');
        Route::middleware('permission:billing.expenses_categories')->group(function () {
            Route::post('/expenses/category', [TenantExpenseAccountController::class, 'storeCategory'])->name('expenses.category');
            Route::put('/expenses/category/{id}', [TenantExpenseAccountController::class, 'updateCategory'])->whereNumber('id')->name('expenses.category.update');
            Route::delete('/expenses/category/{id}', [TenantExpenseAccountController::class, 'destroyCategory'])->whereNumber('id')->name('expenses.category.destroy');
        });
        Route::middleware('permission:billing.expenses_manage')->group(function () {
            Route::post('/expenses/{id}/approve', [TenantExpenseAccountController::class, 'approve'])->whereNumber('id')->name('expenses.approve');
            Route::post('/expenses/{id}/reject', [TenantExpenseAccountController::class, 'reject'])->whereNumber('id')->name('expenses.reject');
        });
        Route::delete('/expenses/{id}', [TenantExpenseAccountController::class, 'destroy'])->middleware('permission:billing.expenses_delete')->whereNumber('id')->name('expenses.destroy');

        // 7. Financial Statements & General Ledger
        Route::get('/ledger', [TenantFinancialLedgerController::class, 'index'])->middleware('permission:billing.ledger_access,billing.ledger')->name('ledger');
        Route::middleware('permission:billing.export,billing.ledger')->group(function () {
            Route::get('/ledger/export', [TenantFinancialLedgerController::class, 'exportCsv'])->name('ledger.export');
            Route::get('/ledger/print', [TenantFinancialLedgerController::class, 'printStatement'])->name('ledger.print');
        });
    });

    // 7. Reports & Analytics Routes (Prefix: admin/reports)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::controller(TenantRevenueReportController::class)->group(function () {
            Route::get('/revenue', 'index')->middleware('permission:reports.revenue_access,reports.revenue')->name('revenue');
            Route::get('/revenue/export', 'exportCsv')->middleware('permission:reports.export,reports.revenue')->name('revenue.export');
            Route::get('/revenue/print', 'printReport')->middleware('permission:reports.export,reports.revenue')->name('revenue.print');
        });

        Route::controller(TenantCollectionReportController::class)->group(function () {
            Route::get('/collection', 'index')->middleware('permission:reports.collection_access,reports.collection')->name('collection');
            Route::get('/collection/export', 'exportCsv')->middleware('permission:reports.export,reports.collection')->name('collection.export');
            Route::get('/collection/print', 'printReport')->middleware('permission:reports.export,reports.collection')->name('collection.print');
        });

        Route::controller(TenantMrtgReportController::class)->group(function () {
            Route::get('/mrtg', 'index')->middleware('permission:reports.mrtg_access,reports.mrtg')->name('mrtg');
            Route::get('/mrtg/live', 'liveData')->middleware('permission:reports.mrtg_access,reports.mrtg')->name('mrtg.live');
            Route::post('/mrtg/upstream-links/{id}/interface', 'updateLinkInterface')->whereNumber('id')->middleware('permission:reports.mrtg_access,reports.mrtg')->name('mrtg.link-interface');
            Route::get('/mrtg/export', 'exportCsv')->middleware('permission:reports.export,reports.mrtg_access,reports.mrtg')->name('mrtg.export');
            Route::get('/mrtg/print', 'printReport')->middleware('permission:reports.export,reports.mrtg_access,reports.mrtg')->name('mrtg.print');
        });

        Route::controller(TenantBtrcReportController::class)->group(function () {
            Route::get('/btrc', 'index')->middleware('permission:reports.btrc_access,reports.btrc')->name('btrc');
            Route::get('/btrc/export', 'exportCsv')->middleware('permission:reports.export,reports.btrc_access,reports.btrc')->name('btrc.export');
            Route::get('/btrc/print', 'printReport')->middleware('permission:reports.export,reports.btrc_access,reports.btrc')->name('btrc.print');
            Route::post('/btrc/nat-logs/bulk-delete', 'bulkDeleteNatLogs')->middleware('permission:reports.btrc_access,reports.btrc')->name('btrc.nat-logs.bulk-delete');
        });

        Route::controller(TenantInventoryReportController::class)->group(function () {
            Route::get('/inventory', 'index')->middleware('permission:reports.inventory_access,reports.inventory')->name('inventory');
            Route::post('/inventory/assets', 'store')->middleware('permission:reports.inventory_access,reports.inventory')->name('inventory.assets.store');
            Route::put('/inventory/assets/{id}', 'update')->whereNumber('id')->middleware('permission:reports.inventory_access,reports.inventory')->name('inventory.assets.update');
            Route::delete('/inventory/assets/{id}', 'destroy')->whereNumber('id')->middleware('permission:reports.inventory_access,reports.inventory')->name('inventory.assets.destroy');
            Route::get('/inventory/export', 'exportCsv')->middleware('permission:reports.export,reports.inventory_access,reports.inventory')->name('inventory.export');
            Route::get('/inventory/print', 'printReport')->middleware('permission:reports.export,reports.inventory_access,reports.inventory')->name('inventory.print');
        });
    });

    // Subscription & Billing Routes (Prefix: admin/billing)
    Route::prefix('billing')->name('billing.')->group(function () {
        Route::controller(TenantBillingController::class)->group(function () {
            Route::get('/', 'dashboard')->middleware('permission:subscription.access,subscription.view')->name('dashboard');
            Route::get('/invoices', 'invoices')->middleware('permission:subscription.invoices_access,subscription.invoices')->name('invoices');
            Route::get('/payments', 'payments')->middleware('permission:subscription.payments_access,subscription.payments')->name('payments');
            Route::get('/invoices/{invoice}', 'showInvoice')->middleware('permission:subscription.invoices_access,subscription.invoices')->name('invoice.show');
            Route::post('/invoices/{invoice}/pay', 'initiatePayment')->middleware('permission:subscription.pay')->name('pay');
            Route::get('/payment/callback', 'paymentCallback')->name('payment.callback');
            Route::post('/activate-trial', 'activateTrial')->name('activate-trial');
            Route::get('/suspended', 'suspended')->name('suspended');
        });
    });

    // Upstream Bandwidth & Carrier Accounting (Prefix: admin/upstream)
    Route::prefix('upstream')->name('upstream.')->group(function () {
        Route::controller(TenantUpstreamController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:upstream.access,upstream.view,upstream.manage')->name('index');
            Route::post('/providers', 'storeProvider')->middleware('permission:upstream.create,upstream.manage')->name('provider.store');
            Route::put('/providers/{id}', 'updateProvider')->middleware('permission:upstream.edit,upstream.manage')->whereNumber('id')->name('provider.update');
            Route::post('/providers/{id}/toggle-status', 'toggleStatus')->middleware('permission:upstream.edit,upstream.manage')->whereNumber('id')->name('provider.toggle-status');
            Route::delete('/providers/{id}', 'destroyProvider')->middleware('permission:upstream.delete,upstream.manage')->whereNumber('id')->name('provider.destroy');
        });

        // Invoices & Bills
        Route::controller(TenantUpstreamController::class)->group(function () {
            Route::get('/invoices', 'invoices')->middleware('permission:upstream.invoices_access,upstream.invoices')->name('invoices');
            Route::post('/invoices', 'storeInvoice')->middleware('permission:upstream.invoices_create,upstream.invoices_access,upstream.invoices')->name('invoice.store');
            Route::delete('/invoices/{id}', 'destroyInvoice')->middleware('permission:upstream.invoices_delete,upstream.delete,upstream.invoices_access,upstream.invoices')->whereNumber('id')->name('invoice.destroy');
        });

        // Payments & Vouchers
        Route::controller(TenantUpstreamController::class)->group(function () {
            Route::get('/payments', 'payments')->middleware('permission:upstream.payments_access,upstream.payments')->name('payments');
            Route::post('/payments', 'storePayment')->middleware('permission:upstream.payments_create,upstream.payments_access,upstream.payments')->name('payment.store');
            Route::get('/payments/{id}/voucher', 'voucher')->middleware('permission:upstream.payments_access,upstream.payments')->whereNumber('id')->name('payment.voucher');
            Route::put('/payments/{id}', 'updatePayment')->whereNumber('id')->name('payment.update');
            Route::post('/payments/{id}/reverse', 'reversePayment')->middleware('permission:upstream.payments_access,upstream.payments')->whereNumber('id')->name('payment.reverse');
            Route::delete('/payments/{id}', 'destroyPayment')->middleware('permission:upstream.payments_delete,upstream.delete,upstream.payments_access,upstream.payments')->whereNumber('id')->name('payment.destroy');
        });
    });

    // Helpdesk & Support Tickets Routes (Prefix: admin/support)
    Route::prefix('support')->name('tickets.')->group(function () {
        // Support Tickets
        Route::middleware('permission:support.tickets_access,support.tickets')->group(function () {
            Route::controller(TenantTicketController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/topbar-messages', 'getTopbarMessages')->name('topbar-messages');
                Route::get('/{ticket}', 'show')->whereNumber('ticket')->name('show');
            });
            Route::get('/{ticket}/attachments/{attachment}', [TenantTicketController::class, 'downloadAttachment'])
                ->whereNumber(['ticket', 'attachment'])->name('attachments.download');
            Route::post('/{ticket}/reply', [TenantTicketController::class, 'reply'])->whereNumber('ticket')->name('reply');
        });
        Route::middleware('permission:support.tickets_export,support.tickets')->group(function () {
            Route::get('/export', [TenantTicketController::class, 'exportCsv'])->name('export');
            Route::get('/print', [TenantTicketController::class, 'printReport'])->name('print');
        });
        Route::middleware('permission:support.tickets_create')->group(function () {
            Route::get('/create', [TenantTicketController::class, 'create'])->name('create');
            Route::post('/', [TenantTicketController::class, 'store'])->name('store');
        });
        Route::middleware('permission:support.tickets_manage')->group(function () {
            Route::controller(TenantTicketController::class)->group(function () {
                Route::post('/{id}/close', 'closeTicket')->whereNumber('id')->name('close');
                Route::post('/{id}/reopen', 'reopenTicket')->whereNumber('id')->name('reopen');
            });
        });
        Route::delete('/{ticket}', [TenantTicketController::class, 'destroy'])
            ->middleware('permission:support.tickets_delete,support.tickets_manage')
            ->whereNumber('ticket')
            ->name('destroy');

        // 2. Assigned Field Jobs & Dispatch Roster
        Route::controller(TenantFieldJobController::class)->group(function () {
            Route::middleware('permission:support.field_jobs_access,support.field_jobs')->group(function () {
                Route::get('/field-jobs', 'index')->name('field-jobs');
                Route::get('/field-jobs/{id}/print', 'printJobSheet')->whereNumber('id')->name('field-jobs.print');
                Route::get('/field-jobs/export', 'exportCsv')->name('field-jobs.export');
            });
            Route::post('/field-jobs', 'store')->middleware('permission:support.field_jobs_create,support.field_jobs')->name('field-jobs.store');
            Route::post('/field-jobs/{id}/status', 'updateStatus')->middleware('permission:support.field_jobs_edit,support.field_jobs')->whereNumber('id')->name('field-jobs.status');
        });
        Route::delete('/field-jobs/{id}', [TenantFieldJobController::class, 'destroy'])->middleware('permission:support.field_jobs_delete,support.delete')->whereNumber('id')->name('field-jobs.destroy');

        // 3. New Installation Tasks & Provisioning Pipeline
        Route::middleware('permission:support.installations')->group(function () {
            Route::controller(TenantInstallationTaskController::class)->group(function () {
                Route::get('/installations', 'index')->name('installations');
                Route::post('/installations', 'store')->name('installations.store');
                Route::post('/installations/{id}/step', 'updateStage')->whereNumber('id')->name('installations.step');
                Route::get('/installations/{id}/print', 'printActivationSlip')->whereNumber('id')->name('installations.print');
                Route::get('/installations/export', 'exportCsv')->name('installations.export');
            });
        });
        Route::delete('/installations/{id}', [TenantInstallationTaskController::class, 'destroy'])->middleware('permission:support.installations_delete,support.delete')->whereNumber('id')->name('installations.destroy');

        // 4. Sub-ISP & Reseller Technical Escalations
        Route::middleware('permission:support.escalations')->group(function () {
            Route::controller(TenantResellerEscalationController::class)->group(function () {
                Route::get('/escalations', 'index')->name('escalations');
                Route::post('/escalations', 'store')->name('escalations.store');
                Route::post('/escalations/{id}/status', 'updateStatus')->whereNumber('id')->name('escalations.status');
                Route::get('/escalations/{id}/print', 'printReport')->whereNumber('id')->name('escalations.print');
                Route::get('/escalations/export', 'exportCsv')->name('escalations.export');
            });
        });
        Route::delete('/escalations/{id}', [TenantResellerEscalationController::class, 'destroy'])->middleware('permission:support.escalations_delete,support.delete')->whereNumber('id')->name('escalations.destroy');

        // 5. Helpdesk, NOC & Field SLA Analytics & Performance Scorecard
        Route::middleware('permission:support.sla')->group(function () {
            Route::controller(TenantSlaAnalyticsController::class)->group(function () {
                Route::get('/sla-analytics', 'index')->name('sla-analytics');
                Route::get('/sla-analytics/export', 'exportCsv')->name('sla-analytics.export');
                Route::get('/sla-analytics/print', 'printReport')->name('sla-analytics.print');
            });
        });

        // 6. Live Chat Hybrid Auto-Reply (Welcome + Keywords + Gemini/Groq Free Tier)
        Route::middleware('permission:support.auto_reply_access,support.auto_reply')->group(function () {
            Route::get('/auto-reply', [\App\Http\Controllers\Tenant\Support\TenantSupportAutoReplyController::class, 'index'])->name('auto-reply');
        });
        Route::middleware('permission:support.auto_reply_manage')->group(function () {
            Route::post('/auto-reply', [\App\Http\Controllers\Tenant\Support\TenantSupportAutoReplyController::class, 'update'])->name('auto-reply.update');
        });
        Route::middleware(['permission:support.auto_reply_test', 'throttle:10,1'])->group(function () {
            Route::post('/auto-reply/test', [\App\Http\Controllers\Tenant\Support\TenantSupportAutoReplyController::class, 'testAi'])
                ->name('auto-reply.test');
        });
    });

    // 9. System Settings & Administration Routes (Prefix: settings)
    Route::get('/settings', fn () => redirect()->route('tenant.settings.payment-gateways'))->name('settings.base');
    Route::prefix('settings')->name('settings.')->group(function () {
        // 1. ISP Company Profile & Branding
        Route::middleware('permission:settings.profile_access,settings.profile')->group(function () {
            Route::get('/profile', [TenantProfileController::class, 'index'])->name('profile');
            Route::get('/profile/print', [TenantProfileController::class, 'printCertificate'])->name('profile.print');
        });
        Route::middleware('permission:settings.profile_edit,settings.profile')->group(function () {
            Route::post('/profile', [TenantProfileController::class, 'update'])->name('profile.update');
        });

        // 1.B Tenant Public Portal Settings
        Route::middleware('permission:settings.portal_access,settings.portal')->group(function () {
            Route::get('/portal', [TenantPortalSettingController::class, 'index'])->name('portal');
        });
        Route::middleware('permission:settings.portal_edit')->group(function () {
            Route::post('/portal', [TenantPortalSettingController::class, 'update'])->name('portal.update');
        });
        // Customer Portal FAQs
        Route::middleware('permission:settings.faqs_access,settings.faqs')->group(function () {
            Route::get('/faqs', [TenantFaqController::class, 'index'])->name('faqs.index');
        });
        Route::middleware('permission:settings.faqs_manage')->group(function () {
            Route::post('/faqs/public-payment-otp', [TenantFaqController::class, 'updatePublicPaymentOtp'])->name('faqs.public-payment-otp');
            Route::post('/faqs/import', [TenantFaqController::class, 'importDefaults'])->name('faqs.import');
            Route::post('/faqs', [TenantFaqController::class, 'store'])->name('faqs.store');
            Route::put('/faqs/{faq}', [TenantFaqController::class, 'update'])->name('faqs.update');
            Route::post('/faqs/{faq}/toggle', [TenantFaqController::class, 'toggleStatus'])->name('faqs.toggle');
            Route::delete('/faqs/{faq}', [TenantFaqController::class, 'destroy'])->name('faqs.destroy');
        });

        // 2. SMS & Notification Templates
        Route::middleware('permission:settings.sms_gateway')->group(function () {
            Route::get('/sms-templates', [TenantSmsGatewayController::class, 'index'])->name('sms-gateway');
            Route::get('/sms-gateway', fn () => redirect()->route('tenant.settings.sms-gateway', [], 301));
        });
        Route::middleware('permission:settings.sms_manage')->group(function () {
            Route::controller(TenantSmsGatewayController::class)->group(function () {
                Route::put('/sms-templates/templates/{id}', 'updateTemplate')->whereNumber('id')->name('sms-gateway.templates.update');
                Route::post('/sms-templates/templates/{id}/toggle-status', 'toggleTemplateStatus')->whereNumber('id')->name('sms-gateway.templates.toggle-status');
                Route::post('/sms-templates/templates/{id}/test', 'sendTemplateTest')->whereNumber('id')->middleware('throttle:3,1')->name('sms-gateway.templates.test');
            });
        });

        // 2b. Self-Hosted WhatsApp Gateway (Baileys) & Message Logs
        Route::middleware('permission:settings.sms_gateway')->group(function () {
            Route::get('/sms-logs', [TenantMessageLogController::class, 'smsLogs'])->name('sms-logs');
            Route::get('/whatsapp-logs', [TenantMessageLogController::class, 'whatsappLogs'])->name('whatsapp-logs');
            Route::controller(TenantWhatsAppController::class)->prefix('whatsapp')->name('whatsapp.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/status', 'status')->name('status');
                Route::get('/qr', 'qr')->name('qr');
            });
        });
        Route::middleware('permission:settings.sms_manage')->group(function () {
            Route::controller(TenantWhatsAppController::class)->prefix('whatsapp')->name('whatsapp.')->group(function () {
                Route::post('/settings', 'updateSettings')->name('settings.update');
                Route::post('/connect', 'connect')->middleware('throttle:6,1')->name('connect');
                Route::post('/disconnect', 'disconnect')->middleware('throttle:6,1')->name('disconnect');
                Route::post('/test', 'sendTest')->middleware('throttle:5,1')->name('test');
            });
        });

        // 3. Automation & Auto-Cut Rules
        Route::middleware('permission:settings.automation')->group(function () {
            Route::controller(TenantAutomationController::class)->group(function () {
                Route::get('/automation', 'index')->name('automation');
                Route::get('/automation/logs', 'logs')->name('automation.logs');
                Route::get('/automation/export', 'exportCsv')->name('automation.export');
                Route::get('/automation/print', 'printPolicy')->name('automation.print');
            });
        });
        Route::middleware('permission:settings.automation_manage')->group(function () {
            Route::controller(TenantAutomationController::class)->group(function () {
                Route::post('/automation', 'update')->name('automation.update');
                Route::post('/automation/run/{task}', 'runJob')->name('automation.run');
                Route::delete('/automation/logs/clear', 'clearLogs')->name('automation.logs.clear');
                Route::delete('/automation/logs/{id}', 'deleteLog')->whereNumber('id')->name('automation.logs.delete');
            });
        });

        // 4. Role-Based Access Control (RBAC) & Permissions
        Route::get('/permissions', [TenantRbacController::class, 'permissionsIndex'])->middleware('permission:settings.permissions_access,settings.permissions_view,settings.permissions_manage')->name('permissions');
        Route::middleware('permission:settings.permissions_manage')->group(function () {
            Route::controller(TenantRbacController::class)->group(function () {
                Route::post('/permissions', 'storePermission')->name('permissions.store');
                Route::put('/permissions/{id}', 'updatePermission')->whereNumber('id')->name('permissions.update');
                Route::delete('/permissions/{id}', 'destroyPermission')->whereNumber('id')->name('permissions.destroy');
            });
        });

        Route::middleware('permission:settings.roles_view,settings.roles_manage')->group(function () {
            Route::controller(TenantRbacController::class)->group(function () {
                Route::get('/rbac', 'index')->name('rbac');
                Route::get('/rbac/export', 'exportCsv')->name('rbac.export');
                Route::get('/rbac/print', 'printReport')->name('rbac.print');
                Route::get('/rbac/{id}', 'show')->whereNumber('id')->name('rbac.show');
            });
        });
        Route::middleware('permission:settings.roles_manage')->group(function () {
            Route::controller(TenantRbacController::class)->group(function () {
                Route::post('/rbac', 'store')->name('rbac.store');
                Route::put('/rbac/{id}', 'update')->whereNumber('id')->name('rbac.update');
                Route::delete('/rbac/{id}', 'destroy')->whereNumber('id')->name('rbac.destroy');
                Route::post('/rbac/{id}/clone', 'cloneRole')->whereNumber('id')->name('rbac.clone');
                Route::post('/rbac/{id}/toggle-status', 'toggleStatus')->whereNumber('id')->name('rbac.toggle-status');
            });
        });

        Route::get('/rbac/assignments', [TenantRbacController::class, 'assignments'])
            ->middleware('permission:settings.assignments_access,settings.assignments_manage')
            ->name('rbac.assignments');
        Route::put('/rbac/{id}/permissions', [TenantRbacController::class, 'updateAssignments'])
            ->middleware('permission:settings.assignments_manage')
            ->whereNumber('id')
            ->name('rbac.assignments.update');

        // System Backup & Maintenance removed from tenant panel (managed exclusively in Owner panel).

        // 6. Activity & Audit Trail
        Route::middleware('permission:settings.audit_logs')->group(function () {
            Route::controller(TenantAuditLogController::class)->group(function () {
                Route::get('/audit-logs', 'index')->name('audit-logs');
                Route::get('/audit-logs/export', 'exportCsv')->name('audit-logs.export');
                Route::get('/audit-logs/print', 'printReport')->name('audit-logs.print');
                Route::get('/audit-logs/{id}', 'show')->whereNumber('id')->name('audit-logs.show');
            });
        });
        Route::middleware('permission:settings.audit_manage')->group(function () {
            Route::delete('/audit-logs/{id}', [TenantAuditLogController::class, 'destroy'])->whereNumber('id')->name('audit-logs.destroy');
            Route::post('/audit-logs/purge', [TenantAuditLogController::class, 'purge'])->name('audit-logs.purge');
            Route::post('/audit-logs/{id}/retry', [TenantAuditLogController::class, 'retry'])->whereNumber('id')->name('audit-logs.retry');
        });

        // 7. Payment Gateways (bKash & Nagad Merchant API)
        Route::get('/payment-gateways', [TenantPaymentGatewayController::class, 'index'])->middleware('permission:billing.gateways_access,billing.gateways')->name('payment-gateways');
        Route::middleware('permission:billing.gateways_manage')->group(function () {
            Route::controller(TenantPaymentGatewayController::class)->group(function () {
                Route::post('/payment-gateways/bkash', 'updateBkash')->name('payment-gateways.bkash');
                Route::post('/payment-gateways/nagad', 'updateNagad')->name('payment-gateways.nagad');
                Route::post('/payment-gateways/rocket', 'updateRocket')->name('payment-gateways.rocket');
                Route::post('/payment-gateways/card', 'updateCard')->name('payment-gateways.card');
                Route::post('/payment-gateways/bank-qr', 'updateBankQr')->name('payment-gateways.bank-qr');
                Route::post('/payment-gateways/store', 'storeGateway')->name('payment-gateways.store');
                Route::post('/payment-gateways/toggle/{slug}', 'toggleGateway')->name('payment-gateways.toggle');
                Route::post('/payment-gateways/test/bkash', 'testBkash')->name('payment-gateways.test.bkash');
                Route::post('/payment-gateways/test/nagad', 'testNagad')->name('payment-gateways.test.nagad');
            });
        });
        Route::get('/gateways', fn () => redirect()->route('tenant.settings.payment-gateways'));

        // Customer Portal Special Offers
        Route::middleware('permission:settings.offers_access,settings.offers')->group(function () {
            Route::get('/offers', [\App\Http\Controllers\Tenant\TenantOfferController::class, 'index'])->name('offers.index');
        });
        Route::middleware('permission:settings.offers_manage')->group(function () {
            Route::post('/offers', [\App\Http\Controllers\Tenant\TenantOfferController::class, 'store'])->name('offers.store');
            Route::put('/offers/{offer}', [\App\Http\Controllers\Tenant\TenantOfferController::class, 'update'])->name('offers.update');
            Route::patch('/offers/{offer}/toggle', [\App\Http\Controllers\Tenant\TenantOfferController::class, 'toggle'])->name('offers.toggle');
            Route::delete('/offers/{offer}', [\App\Http\Controllers\Tenant\TenantOfferController::class, 'destroy'])->name('offers.destroy');
        });
    });

    // Mobile App / WebView FCM Push Device Tokens (Admin / Staff / Reseller)
    Route::post('/device-tokens', [\App\Http\Controllers\Api\DeviceTokenController::class, 'store'])->middleware('throttle:20,1')->name('device-tokens.store');
    Route::delete('/device-tokens', [\App\Http\Controllers\Api\DeviceTokenController::class, 'destroy'])->middleware('throttle:20,1')->name('device-tokens.destroy');

});


// Legacy /reseller entry points -> unified Tenant Portal
Route::get('/reseller/login', fn () => redirect()->route('tenant.login'))->name('reseller.login');
Route::get('/r/{code}/login', fn () => redirect()->route('tenant.login'))->name('reseller.code.login');
Route::get('/reseller', fn () => redirect()->route('tenant.dashboard'));
