<?php

use App\Http\Controllers\Owner\OwnerActivityLogController;
use App\Http\Controllers\Owner\OwnerAuthController;
use App\Http\Controllers\Owner\OwnerAutomationController;
use App\Http\Controllers\Owner\OwnerBillingController;
use App\Http\Controllers\Owner\OwnerDashboardController;
use App\Http\Controllers\Owner\OwnerMailSettingController;
use App\Http\Controllers\Owner\OwnerNetworkEngineController;
use App\Http\Controllers\Owner\OwnerOltDriverController;
use App\Http\Controllers\Owner\OwnerNotificationController;
use App\Http\Controllers\Owner\OwnerPaymentController;
use App\Http\Controllers\Owner\OwnerPaymentGatewayController;
use App\Http\Controllers\Owner\OwnerPlanController;
use App\Http\Controllers\Owner\OwnerPrintTemplateController;
use App\Http\Controllers\Owner\OwnerProfileController;
use App\Http\Controllers\Owner\OwnerRevenueReportController;
use App\Http\Controllers\Owner\OwnerSecurityBackupController;
use App\Http\Controllers\Owner\OwnerSettingController;
use App\Http\Controllers\Owner\OwnerSmsGatewayController;
use App\Http\Controllers\Owner\OwnerSmsLogController;
use App\Http\Controllers\Owner\OwnerWhatsAppLogController;
use App\Http\Controllers\Owner\OwnerSubscriptionController;
use App\Http\Controllers\Owner\OwnerSystemToolsController;
use App\Http\Controllers\Owner\OwnerDomainController;
use App\Http\Controllers\Owner\OwnerTenantController;
use App\Http\Controllers\Owner\OwnerTicketController;
use App\Http\Controllers\Owner\OwnerTransactionController;
use App\Http\Controllers\Owner\OwnerUserController;
use App\Http\Controllers\Owner\OwnerWalletController;
use App\Http\Middleware\OwnerMiddleware;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Platform Owner (SaaS Super Admin) Routes
|--------------------------------------------------------------------------
| Prefix: owner
| Domain / URL: https://somitysoft.com/owner/*
*/

Route::get('/owner', fn() => redirect()->route('owner.login'))->name('owner.index');

Route::prefix('owner')->name('owner.')->group(function () {
    
    // Guest Owner Authentication Routes
    Route::middleware('guest')->group(function () {
        Route::get('/login', [OwnerAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [OwnerAuthController::class, 'login'])->name('login.submit');
    });

    // Authenticated Owner Routes
    Route::middleware([OwnerMiddleware::class])->group(function () {
        Route::post('/logout', [OwnerAuthController::class, 'logout'])->name('logout');
        
        // 1. Dashboard Overview
        Route::get('/dashboard', [OwnerDashboardController::class, 'index'])
            ->middleware('owner.capability:dashboard.view')
            ->name('dashboard');

        // 1b. Owner Account Profile, Email Verification, Password & 2FA
        Route::get('/profile', [OwnerProfileController::class, 'edit'])
            ->name('profile.edit');
        Route::put('/profile', [OwnerProfileController::class, 'update'])
            ->middleware('throttle:15,1')
            ->name('profile.update');
        Route::put('/profile/password', [OwnerProfileController::class, 'updatePassword'])
            ->middleware('throttle:10,1')
            ->name('profile.password');
        Route::post('/profile/email/verify-send', [OwnerProfileController::class, 'sendEmailVerification'])
            ->middleware('throttle:5,1')
            ->name('profile.email.verify.send');
        Route::get('/profile/email/verify/{id}/{hash}', [OwnerProfileController::class, 'verifyEmail'])
            ->middleware(['signed', 'throttle:10,1'])
            ->name('profile.email.verify');
        Route::post('/profile/2fa/start', [OwnerProfileController::class, 'startTwoFactorSetup'])
            ->middleware('throttle:10,1')
            ->name('profile.2fa.start');
        Route::post('/profile/2fa/confirm', [OwnerProfileController::class, 'confirmTwoFactorSetup'])
            ->middleware('throttle:10,1')
            ->name('profile.2fa.confirm');
        Route::post('/profile/2fa/cancel', [OwnerProfileController::class, 'cancelTwoFactorSetup'])
            ->middleware('throttle:10,1')
            ->name('profile.2fa.cancel');
        Route::post('/profile/2fa/disable', [OwnerProfileController::class, 'disableTwoFactor'])
            ->middleware('throttle:10,1')
            ->name('profile.2fa.disable');

        // 2. SaaS Subscription Plans
        Route::get('/plans', [OwnerPlanController::class, 'index'])->middleware('owner.capability:plans.view')
            ->name('plans.index');
        Route::get('/plans/create', [OwnerPlanController::class, 'create'])->middleware('owner.capability:plans.manage')
            ->name('plans.create');
        Route::post('/plans', [OwnerPlanController::class, 'store'])->middleware('owner.capability:plans.manage')
            ->name('plans.store');
        Route::post('/plans/seed-defaults', [OwnerPlanController::class, 'seedDefaults'])->middleware('owner.capability:plans.manage')
            ->name('plans.seed-defaults');
        Route::get('/plans/{plan}', [OwnerPlanController::class, 'show'])->middleware('owner.capability:plans.view')
            ->name('plans.show');
        Route::get('/plans/{plan}/edit', [OwnerPlanController::class, 'edit'])->middleware('owner.capability:plans.manage')
            ->name('plans.edit');
        Route::put('/plans/{plan}', [OwnerPlanController::class, 'update'])->middleware('owner.capability:plans.manage')
            ->name('plans.update');
        Route::delete('/plans/{plan}', [OwnerPlanController::class, 'destroy'])
              ->middleware('owner.capability:plans.manage')
            ->name('plans.destroy');
        Route::post('/plans/{plan}/toggle', [OwnerPlanController::class, 'toggle'])->middleware('owner.capability:plans.manage')
            ->name('plans.toggle');

        // 3. Tenant Management
        Route::get('/domains', [OwnerDomainController::class, 'index'])
            ->middleware('owner.capability:tenants.view')
            ->name('domains.index');
        Route::post('/domains/{tenant}/verify-dns', [OwnerDomainController::class, 'verifyDns'])
            ->middleware(['owner.capability:tenants.update', 'throttle:10,1'])
            ->name('domains.verify-dns');
        Route::post('/domains/{tenant}/verify-live-tv-dns', [OwnerDomainController::class, 'verifyLiveTvDns'])
            ->middleware(['owner.capability:tenants.update', 'throttle:10,1'])
            ->name('domains.verify-live-tv-dns');
        Route::post('/domains/{tenant}/live-tv-subdomain', [OwnerDomainController::class, 'updateLiveTvSubdomain'])
            ->middleware(['owner.capability:tenants.update', 'throttle:20,1'])
            ->name('domains.update-live-tv-subdomain');
        Route::post('/domains/{tenant}/issue-ssl', [OwnerDomainController::class, 'issueSsl'])
            ->middleware(['owner.capability:tenants.update', 'throttle:5,1'])
            ->name('domains.issue-ssl');

        Route::get('/tenants/create', [OwnerTenantController::class, 'create'])
            ->middleware('owner.capability:tenants.create')
            ->name('tenants.create');
        Route::get('/trials', [OwnerTenantController::class, 'trials'])
            ->middleware('owner.capability:tenants.view')
            ->name('trials.index');
        Route::resource('tenants', OwnerTenantController::class)
            ->except(['destroy', 'create', 'store', 'edit', 'update'])
            ->middleware('owner.capability:tenants.view');
        Route::post('/tenants', [OwnerTenantController::class, 'store'])
            ->middleware('owner.capability:tenants.create')
            ->name('tenants.store');
        Route::get('/tenants/{tenant}/edit', [OwnerTenantController::class, 'edit'])
            ->middleware('owner.capability:tenants.update')
            ->name('tenants.edit');
        Route::put('/tenants/{tenant}', [OwnerTenantController::class, 'update'])
            ->middleware('owner.capability:tenants.update')
            ->name('tenants.update');
        Route::post('/tenants/{tenant}/verify-domain', [OwnerTenantController::class, 'verifyDomain'])
            ->middleware(['owner.capability:tenants.update', 'throttle:10,1'])
            ->name('tenants.verify-domain');
        Route::delete('/tenants/{tenant}', [OwnerTenantController::class, 'destroy'])
            ->middleware('owner.capability:tenants.delete')
            ->name('tenants.destroy');
        Route::post('/tenants/{tenant}/toggle-status', [OwnerTenantController::class, 'toggleStatus'])
            ->middleware('owner.capability:tenants.update')
            ->name('tenants.toggle-status');
        Route::post('/tenants/{tenant}/toggle-sms-access', [OwnerTenantController::class, 'toggleSmsAccess'])
            ->middleware('owner.capability:tenants.update')
            ->name('tenants.toggle-sms-access');
        Route::post('/tenants/{tenant}/toggle-ip-log', [OwnerTenantController::class, 'toggleIpLog'])
            ->middleware('owner.capability:tenants.update')
            ->name('tenants.toggle-ip-log');
        Route::post('/tenants/{tenant}/ip-log-settings', [OwnerTenantController::class, 'updateIpLogSettings'])
            ->middleware('owner.capability:tenants.update')
            ->name('tenants.ip-log-settings');
        Route::post('/tenants/{tenant}/extend-subscription', [OwnerTenantController::class, 'extendSubscription'])
            ->middleware('owner.capability:subscriptions.manage')
            ->name('tenants.extend-subscription');
        Route::post('/tenants/{tenant}/impersonate', [OwnerTenantController::class, 'impersonate'])
            ->middleware(['owner.capability:tenants.impersonate', 'throttle:10,1'])
            ->name('tenants.impersonate');

        // 3.1 Global User Management & Password Control
        Route::get('/users', [OwnerUserController::class, 'index'])->middleware('owner.capability:users.view')
            ->name('users.index');
        Route::post('/users', [OwnerUserController::class, 'store'])->middleware('owner.capability:users.create')
            ->name('users.store');
        Route::put('/users/{user}', [OwnerUserController::class, 'update'])->middleware('owner.capability:users.update')
            ->name('users.update');
        Route::delete('/users/{user}', [OwnerUserController::class, 'destroy'])
            ->middleware('owner.capability:users.delete')
            ->name('users.destroy');
        Route::post('/users/{user}/toggle-status', [OwnerUserController::class, 'toggleStatus'])->middleware('owner.capability:users.update')
            ->name('users.toggle-status');
        Route::post('/users/{user}/reset-password', [OwnerUserController::class, 'resetPassword'])
            ->middleware(['owner.capability:users.reset-password', 'throttle:10,1'])
            ->name('users.reset-password');
        Route::post('/users/{user}/impersonate', [OwnerUserController::class, 'impersonate'])
            ->middleware(['owner.capability:users.impersonate', 'throttle:10,1'])
            ->name('users.impersonate');

        // 4. Invoices & Billing
        Route::get('/billing', [OwnerBillingController::class, 'index'])
            ->middleware('owner.capability:billing.view')->name('billing.index');
        Route::get('/invoices', [OwnerBillingController::class, 'index'])
            ->middleware('owner.capability:billing.view')->name('invoices.index');
        Route::get('/invoices/{invoice}', [OwnerBillingController::class, 'show'])
            ->middleware('owner.capability:billing.view')->name('invoices.show');
        Route::get('/invoices/{invoice}/print', [OwnerBillingController::class, 'printInvoice'])
            ->middleware('owner.capability:billing.view')->name('invoices.print');
        Route::post('/invoices/{invoice}/send-email', [OwnerBillingController::class, 'sendInvoiceEmail'])
            ->middleware(['owner.capability:billing.manage', 'throttle:10,1'])->name('invoices.send-email');
        Route::post('/billing/invoices', [OwnerBillingController::class, 'store'])
            ->middleware('owner.capability:billing.manage')->name('billing.store');
        Route::put('/billing/invoices/{invoice}', [OwnerBillingController::class, 'update'])
            ->middleware('owner.capability:billing.manage')->name('billing.update');
        Route::post('/billing/invoices/{invoice}/toggle-status', [OwnerBillingController::class, 'toggleStatus'])
            ->middleware('owner.capability:billing.manage')->name('billing.toggle-status');
        Route::delete('/billing/invoices/{invoice}', [OwnerBillingController::class, 'destroy'])
            ->middleware('owner.capability:billing.manage')
            ->name('billing.destroy');

        // 5. Dedicated Tenant Subscriptions
        Route::get('/subscriptions', [OwnerSubscriptionController::class, 'index'])
            ->middleware('owner.capability:subscriptions.view')->name('subscriptions.index');
        Route::post('/subscriptions', [OwnerSubscriptionController::class, 'store'])
            ->middleware('owner.capability:subscriptions.manage')->name('subscriptions.store');
        Route::post('/subscriptions/{subscription}/renew', [OwnerSubscriptionController::class, 'renew'])
            ->middleware('owner.capability:subscriptions.manage')->name('subscriptions.renew');
        Route::post('/subscriptions/{subscription}/status', [OwnerSubscriptionController::class, 'updateStatus'])
            ->middleware('owner.capability:subscriptions.manage')->name('subscriptions.status');
        Route::post('/billing/subscriptions/{subscription}/renew', [OwnerSubscriptionController::class, 'renew'])
            ->middleware('owner.capability:subscriptions.manage')->name('billing.subscriptions.renew');
        Route::post('/billing/subscriptions/{subscription}/status', [OwnerSubscriptionController::class, 'updateStatus'])
            ->middleware('owner.capability:subscriptions.manage')->name('billing.subscriptions.status');

        // 6. Dedicated Settled Payments
        Route::get('/payments', [OwnerPaymentController::class, 'index'])
            ->middleware('owner.capability:payments.view')->name('payments.index');

        // 7. Gateway Transactions (Retired from Owner menu: redirect bookmarks cleanly to Payments)
        Route::get('/transactions', fn() => redirect()->route('owner.payments.index'))
            ->name('transactions.index');

        // 8. Tenant Wallets (Retired: redirect bookmarks cleanly to Billing & Invoices)
        Route::get('/wallets', fn() => redirect()->route('owner.billing.index'))
            ->name('wallets.index');

        // 9. Dedicated Automation & Cron Control Hub
        Route::get('/automation', [OwnerAutomationController::class, 'index'])->name('automation.index');
        Route::get('/automation/logs', [OwnerAutomationController::class, 'logs'])->name('automation.logs');
        Route::post('/automation/policy', [OwnerAutomationController::class, 'updatePolicy'])
            ->middleware('owner.capability:settings.manage')->name('automation.policy.update');
        Route::post('/automation/dispatch/{task}', [OwnerAutomationController::class, 'dispatchTask'])
            ->middleware(['owner.capability:automation.dispatch', 'throttle:10,1'])
            ->name('automation.dispatch');
        Route::post('/automation/failed-jobs/{id}/retry', [OwnerAutomationController::class, 'retryFailedJob'])->middleware('owner.capability:automation.dispatch')
            ->name('automation.failed-jobs.retry');
        Route::post('/automation/failed-jobs/retry-all', [OwnerAutomationController::class, 'retryAllFailedJobs'])->middleware('owner.capability:automation.dispatch')
            ->name('automation.failed-jobs.retry-all');
        Route::delete('/automation/failed-jobs/{id}', [OwnerAutomationController::class, 'deleteFailedJob'])
            ->middleware('owner.capability:automation.dispatch')
            ->name('automation.failed-jobs.delete');
        Route::post('/automation/failed-jobs/flush', [OwnerAutomationController::class, 'flushAllFailedJobs'])
            ->middleware(['owner.capability:automation.dispatch', 'throttle:10,1'])
            ->name('automation.failed-jobs.flush');

        // OLT Driver Catalog is a read-only verified runtime registry.
        Route::prefix('olt-drivers')->name('olt-drivers.')->middleware('owner.capability:settings.manage')->group(function () {
            Route::get('/', [OwnerOltDriverController::class, 'index'])->name('index');
            Route::post('/{driver}/test', [OwnerOltDriverController::class, 'test'])->whereNumber('driver')->name('test');
            Route::get('/{driver}', [OwnerOltDriverController::class, 'show'])->whereNumber('driver')->name('show');
        });

        // 10. Payment Gateways (PGW) - Dedicated Menu
        Route::get('/payment-gateways', [OwnerPaymentGatewayController::class, 'index'])
            ->middleware('owner.capability:gateways.view')->name('payment-gateways.index');
        Route::post('/payment-gateways', [OwnerPaymentGatewayController::class, 'update'])
            ->middleware('owner.capability:gateways.manage')->name('payment-gateways.update');
        Route::post('/payment-gateways/registry', [OwnerPaymentGatewayController::class, 'saveRegistryGateway'])
            ->middleware('owner.capability:gateways.manage')->name('payment-gateways.registry.store');
        Route::post('/payment-gateways/registry/{gateway}/toggle', [OwnerPaymentGatewayController::class, 'toggleRegistryGateway'])
            ->middleware('owner.capability:gateways.manage')->name('payment-gateways.registry.toggle');
        Route::delete('/payment-gateways/registry/{gateway}', [OwnerPaymentGatewayController::class, 'deleteRegistryGateway'])
            ->middleware('owner.capability:gateways.manage')->name('payment-gateways.registry.delete');
        Route::post('/payment-gateways/test', [OwnerPaymentGatewayController::class, 'test'])
            ->middleware(['owner.capability:gateways.test', 'throttle:10,1'])
            ->name('payment-gateways.test');

        // 11. SMS Gateways - Dedicated Menu
        Route::get('/sms-gateways', [OwnerSmsGatewayController::class, 'index'])
            ->middleware('owner.capability:sms.view')->name('sms-gateways.index');
        Route::post('/sms-gateways/store', [OwnerSmsGatewayController::class, 'storeGateway'])
            ->middleware('owner.capability:sms.manage')->name('sms-gateways.store');
        Route::put('/sms-gateways/store', [OwnerSmsGatewayController::class, 'storeGateway'])
            ->middleware('owner.capability:sms.manage');
        Route::put('/sms-gateways/{gateway}', [OwnerSmsGatewayController::class, 'updateGateway'])
            ->middleware('owner.capability:sms.manage')->name('sms-gateways.gateway.update');
        Route::post('/sms-gateways/{gateway}/activate', [OwnerSmsGatewayController::class, 'activateGateway'])
            ->middleware('owner.capability:sms.manage')->name('sms-gateways.gateway.activate');
        Route::post('/sms-gateways/{gateway}/deactivate', [OwnerSmsGatewayController::class, 'deactivateGateway'])
            ->middleware('owner.capability:sms.manage')->name('sms-gateways.gateway.deactivate');
        Route::delete('/sms-gateways/{gateway}', [OwnerSmsGatewayController::class, 'destroyGateway'])
            ->middleware('owner.capability:sms.manage')->name('sms-gateways.gateway.delete');
        Route::post('/sms-gateways', [OwnerSmsGatewayController::class, 'update'])
            ->middleware('owner.capability:sms.manage')->name('sms-gateways.update');
        Route::post('/sms-gateways/test', [OwnerSmsGatewayController::class, 'test'])
            ->middleware(['owner.capability:sms.test', 'throttle:10,1'])
            ->name('sms-gateways.test');
        Route::get('/sms-gateways/balance', [OwnerSmsGatewayController::class, 'checkBalance'])
            ->middleware(['owner.capability:sms.test', 'throttle:10,1'])->name('sms-gateways.balance');

        // 12. Mail & SMTP - Dedicated Menu
        Route::get('/mail-settings', [OwnerMailSettingController::class, 'index'])
            ->middleware('owner.capability:mail.view')->name('mail-settings.index');
        Route::post('/mail-settings', [OwnerMailSettingController::class, 'update'])
            ->middleware('owner.capability:mail.manage')->name('mail-settings.update');
        Route::post('/mail-settings/configs', [OwnerMailSettingController::class, 'storeConfig'])
            ->middleware('owner.capability:mail.manage')->name('mail-settings.configs.store');
        Route::put('/mail-settings/configs', [OwnerMailSettingController::class, 'bulkUpdateConfigs'])
            ->middleware('owner.capability:mail.manage')->name('mail-settings.configs.bulk-update');
        Route::put('/mail-settings/configs/{mailConfig}', [OwnerMailSettingController::class, 'updateConfig'])
            ->middleware('owner.capability:mail.manage')->name('mail-settings.configs.update');
        Route::post('/mail-settings/configs/{mailConfig}/activate', [OwnerMailSettingController::class, 'activateConfig'])
            ->middleware('owner.capability:mail.manage')->name('mail-settings.configs.activate');
        Route::delete('/mail-settings/configs/{mailConfig}', [OwnerMailSettingController::class, 'destroyConfig'])
            ->middleware('owner.capability:mail.manage')->name('mail-settings.configs.delete');
        Route::post('/mail-settings/test', [OwnerMailSettingController::class, 'test'])
            ->middleware(['owner.capability:mail.test', 'throttle:5,1'])->name('mail-settings.test');
        Route::get('/mail-logs', [OwnerMailSettingController::class, 'testHistory'])
            ->middleware('owner.capability:mail.view')->name('mail-logs.index');
        Route::get('/mail-logs/export', [OwnerMailSettingController::class, 'exportTestLogs'])
            ->middleware('owner.capability:mail.view')->name('mail-logs.export');
        Route::delete('/mail-logs', [OwnerMailSettingController::class, 'clearTestLogs'])
            ->middleware('owner.capability:mail.manage')->name('mail-logs.clear');
        Route::redirect('/mail-test-logs', '/owner/mail-logs', 301);

        // 13. Security & Backup - Dedicated Menu
        Route::get('/security', [OwnerSecurityBackupController::class, 'index'])
            ->middleware('owner.capability:security.view')->name('security.index');
        Route::get('/backup', [OwnerSecurityBackupController::class, 'backupSettings'])
            ->middleware('owner.capability:backups.view')->name('backup.index');
        Route::post('/backup', [OwnerSecurityBackupController::class, 'updateBackupSettings'])
            ->middleware('owner.capability:backups.manage')->name('backup.update');
        Route::get('/security/archives', [OwnerSecurityBackupController::class, 'archives'])
            ->middleware('owner.capability:backups.view')->name('security.archives');
        Route::get('/security/audit-logs', [OwnerSecurityBackupController::class, 'auditLogs'])
            ->middleware('owner.capability:security.view')->name('security.audit-logs');
        Route::delete('/security/audit-logs/clear', [OwnerSecurityBackupController::class, 'clearAuditLogs'])
            ->middleware(['owner.capability:security.manage', 'throttle:10,1'])->name('security.audit-logs.clear');
        Route::get('/security-backup', [OwnerSecurityBackupController::class, 'index'])
            ->middleware('owner.capability:security.view')->name('security-backup.index');
        Route::post('/security-backup', [OwnerSecurityBackupController::class, 'update'])
            ->middleware('owner.capability:security.manage')->name('security-backup.update');
        Route::get('/security-backup/archives', [OwnerSecurityBackupController::class, 'archives'])
            ->middleware('owner.capability:backups.view')->name('security-backup.archives');
        Route::get('/security-backup/audit-logs', [OwnerSecurityBackupController::class, 'auditLogs'])
            ->middleware('owner.capability:security.view')->name('security-backup.audit-logs');
        Route::post('/security-backup/trigger', [OwnerSecurityBackupController::class, 'triggerBackup'])
            ->middleware(['owner.capability:backups.manage', 'throttle:5,1'])
            ->name('security-backup.trigger');
        Route::post('/security-backup/test-restore/{filename}', [OwnerSecurityBackupController::class, 'testRestore'])
            ->middleware(['owner.capability:backups.manage', 'throttle:5,1'])
            ->name('security-backup.test-restore');
        Route::post('/security-backup/upload-offsite/{filename}', [OwnerSecurityBackupController::class, 'uploadOffsite'])
            ->middleware(['owner.capability:backups.manage', 'throttle:5,1'])
            ->name('security-backup.upload-offsite');
        Route::get('/security-backup/download/{filename}', [OwnerSecurityBackupController::class, 'downloadBackup'])
            ->middleware('owner.capability:backups.view')
            ->name('security-backup.download');
        Route::post('/security-backup/delete/{filename}', [OwnerSecurityBackupController::class, 'deleteBackup'])
            ->middleware(['owner.capability:backups.manage', 'throttle:5,1'])
            ->name('security-backup.delete');
        Route::post('/security-backup/delete-bulk', [OwnerSecurityBackupController::class, 'deleteBulkBackups'])
            ->middleware(['owner.capability:backups.manage', 'throttle:10,1'])
            ->name('security-backup.delete-bulk');

        // 14. Carrier Network Engines & Infrastructure Hub
        Route::prefix('network-engines')->name('network-engines.')->group(function () {
            Route::get('/', [OwnerNetworkEngineController::class, 'index'])
                ->middleware('owner.capability:network.view')->name('index');
            Route::get('/settings', [OwnerNetworkEngineController::class, 'settings'])
                ->middleware('owner.capability:network.view')->name('settings');
            Route::post('/settings', [OwnerNetworkEngineController::class, 'updateSettings'])
                ->middleware(['owner.capability:network.manage', 'throttle:10,1'])->name('settings.update');
            Route::get('/audit-logs', [OwnerNetworkEngineController::class, 'auditLogs'])
                ->middleware('owner.capability:network.view')->name('audit-logs');
            Route::post('/generate-script', [OwnerNetworkEngineController::class, 'generateScript'])
                ->middleware(['owner.capability:network.manage', 'throttle:5,1'])->name('generate-script');
            Route::post('/probe-device', [OwnerNetworkEngineController::class, 'probeDevice'])
                ->middleware(['owner.capability:network.manage', 'throttle:10,1'])->name('probe-device');
            Route::post('/test-readiness', [OwnerNetworkEngineController::class, 'testReadiness'])
                ->middleware(['owner.capability:network.view', 'throttle:5,1'])->name('test-readiness');
            Route::post('/generate-keypair', [OwnerNetworkEngineController::class, 'generateKeypair'])
                ->middleware(['owner.capability:network.manage', 'throttle:5,1'])->name('generate-keypair');
        });

        // 14. Financial Revenue & Income Report
        Route::get('/revenue-report', [OwnerRevenueReportController::class, 'index'])->name('revenue-report.index');
        Route::get('/revenue-report/export', [OwnerRevenueReportController::class, 'exportCsv'])->name('reports.revenue.export');
        Route::get('/reports/revenue', [OwnerRevenueReportController::class, 'index'])->name('reports.revenue');

        // 15. Tenant Activity & Audit Logs
        Route::get('/activity-logs', [OwnerActivityLogController::class, 'index'])
            ->middleware('owner.capability:activity-logs.view')->name('activity-logs.index');
        Route::delete('/activity-logs', [OwnerActivityLogController::class, 'clear'])
            ->middleware(['owner.capability:activity-logs.manage', 'throttle:5,1'])->name('activity-logs.clear');
        Route::get('/activity-logs/export', [OwnerActivityLogController::class, 'export'])
            ->middleware(['owner.capability:activity-logs.view', 'throttle:10,1'])->name('activity-logs.export');

        // 16. SMS Consumption & Delivery Logs
        Route::get('/sms-logs', [OwnerSmsLogController::class, 'index'])
            ->middleware('owner.capability:sms.view')->name('sms-logs.index');
        Route::delete('/sms-logs/bulk', [OwnerSmsLogController::class, 'bulkDestroy'])
            ->middleware(['owner.capability:sms.manage', 'throttle:10,1'])->name('sms-logs.bulk-destroy');

        // 16b. WhatsApp Delivery Logs
        Route::get('/whatsapp-logs', [OwnerWhatsAppLogController::class, 'index'])
            ->middleware('owner.capability:sms.view')->name('whatsapp-logs.index');
        Route::delete('/whatsapp-logs/bulk', [OwnerWhatsAppLogController::class, 'bulkDestroy'])
            ->middleware(['owner.capability:sms.manage', 'throttle:10,1'])->name('whatsapp-logs.bulk-destroy');

        // 16. General Platform Settings
        Route::get('/settings', [OwnerSettingController::class, 'index'])->name('settings.index');
        Route::get('/settings/branding', [OwnerSettingController::class, 'index'])->defaults('section', 'branding')->name('settings.branding');
        Route::get('/settings/localization', [OwnerSettingController::class, 'index'])->defaults('section', 'localization')->name('settings.localization');
        Route::get('/settings/footer', [OwnerSettingController::class, 'index'])->defaults('section', 'footer')->name('settings.footer');
        Route::get('/settings/saas-policy', [OwnerSettingController::class, 'index'])->defaults('section', 'saas_policy')->name('settings.saas-policy');
        Route::get('/settings/support', [OwnerSettingController::class, 'index'])->defaults('section', 'support')->name('settings.support');
        Route::get('/settings/system-notice', [OwnerSettingController::class, 'index'])->defaults('section', 'system_notice')->name('settings.system-notice');
        Route::post('/settings/{section}', [OwnerSettingController::class, 'update'])
            ->whereIn('section', ['branding', 'footer', 'saas-policy', 'support', 'system-notice'])
            ->middleware('owner.capability:settings.manage')->name('settings.update');
        Route::post('/settings/localization', [OwnerSettingController::class, 'updateLocalization'])
            ->middleware('owner.capability:settings.manage')->name('settings.localization.update');

        // 16b. Dynamic Invoice & Print Templates (Platform Settings)
        Route::prefix('settings/print-templates')
            ->name('settings.print-templates')
            ->middleware('owner.capability:settings.manage')
            ->controller(OwnerPrintTemplateController::class)
            ->group(function () {
                Route::get('/', 'index');
                Route::get('/create', 'create')->name('.create');
                Route::post('/', 'store')->name('.store');
                Route::post('/preview', 'preview')->name('.preview');
                Route::post('/seed-defaults', 'seedDefaults')->name('.seed-defaults');
                Route::get('/{printTemplate}/edit', 'edit')->name('.edit');
                Route::put('/{printTemplate}', 'update')->name('.update');
                Route::get('/{printTemplate}/preview', 'previewSaved')->name('.preview-saved');
                Route::post('/{printTemplate}/toggle-status', 'toggleStatus')->name('.toggle-status');
                Route::post('/{printTemplate}/set-default', 'setDefault')->name('.set-default');
                Route::post('/{printTemplate}/duplicate', 'duplicate')->name('.duplicate');
                Route::delete('/{printTemplate}', 'destroy')->name('.destroy');
            });

        // 16. System Cache, Diagnostic Commands & Storage Logs
        Route::get('/cache-management', [OwnerSystemToolsController::class, 'cacheIndex'])
            ->middleware('owner.capability:system-tools.view')->name('cache-management.index');
        Route::post('/cache-management/clear', [OwnerSystemToolsController::class, 'clearCache'])
            ->middleware(['owner.capability:system-tools.manage', 'throttle:10,1'])->name('cache-management.clear');
        Route::get('/terminal-logs', [OwnerSystemToolsController::class, 'terminalIndex'])
            ->middleware('owner.capability:system-tools.view')->name('terminal-logs.index');
        Route::post('/terminal-logs/command', [OwnerSystemToolsController::class, 'runDiagnostic'])
            ->middleware(['owner.capability:system-tools.manage', 'throttle:10,1'])->name('terminal-logs.command');
        Route::post('/terminal-logs/clear', [OwnerSystemToolsController::class, 'clearLog'])
            ->middleware(['owner.capability:system-tools.manage', 'throttle:10,1'])->name('terminal-logs.clear');
        Route::get('/terminal-logs/download', [OwnerSystemToolsController::class, 'downloadLog'])
            ->middleware('owner.capability:system-tools.view')->name('terminal-logs.download');

        // 17. Helpdesk & Support Tickets
        Route::get('/tickets', [OwnerTicketController::class, 'index'])
            ->middleware('owner.capability:tickets.view')->name('tickets.index');
        Route::get('/tickets/{ticket}', [OwnerTicketController::class, 'show'])
            ->middleware('owner.capability:tickets.view')->name('tickets.show');
        Route::get('/tickets/{ticket}/attachments/{attachment}', [OwnerTicketController::class, 'downloadAttachment'])
            ->middleware('owner.capability:tickets.view')->name('tickets.attachments.download');
        Route::post('/tickets/{ticket}/reply', [OwnerTicketController::class, 'reply'])
            ->middleware(['owner.capability:tickets.manage', 'throttle:20,1'])->name('tickets.reply');
        Route::post('/tickets/{ticket}/status', [OwnerTicketController::class, 'updateStatus'])
            ->middleware('owner.capability:tickets.manage')->name('tickets.status');
        Route::post('/tickets/{ticket}/priority', [OwnerTicketController::class, 'updatePriority'])
            ->middleware('owner.capability:tickets.manage')->name('tickets.priority');
        Route::delete('/tickets/{ticket}', [OwnerTicketController::class, 'destroy'])
            ->middleware('owner.capability:tickets.manage')
            ->name('tickets.destroy');

        // 18. Live Header Notifications
        Route::get('/notifications', [OwnerNotificationController::class, 'unreadList'])->name('notifications.index');
        Route::post('/notifications/{id}/read', [OwnerNotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/mark-all-read', [OwnerNotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    });

    // Leave Impersonation
    Route::post('/leave-impersonation', [OwnerTenantController::class, 'leaveImpersonation'])
        ->middleware('throttle:10,1')
        ->name('impersonate.leave');
});
