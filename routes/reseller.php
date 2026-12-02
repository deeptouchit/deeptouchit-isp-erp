<?php

use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Tenant\Network\InternetPackageController;
use App\Http\Controllers\Tenant\Reseller\ResellerBandwidthController;
use App\Http\Controllers\Tenant\Reseller\ResellerDirectoryController;
use App\Http\Controllers\Tenant\Reseller\ResellerInvoiceController;
use App\Http\Controllers\Tenant\Reseller\ResellerLedgerController;
use App\Http\Controllers\Tenant\Reseller\ResellerRechargeController;
use App\Http\Controllers\Tenant\Settings\TenantProfileController;
use App\Http\Controllers\Tenant\Staff\TenantStaffController;
use App\Http\Controllers\Tenant\TenantTicketController;
use App\Http\Controllers\Tenant\Auth\TenantAuthController;
use App\Http\Controllers\Tenant\TenantDashboardController;
use App\Http\Controllers\Tenant\Customer\TenantCoverageZoneController;
use App\Http\Controllers\Tenant\Customer\TenantCustomerController;
use App\Http\Controllers\Tenant\Finance\TenantCashHandoverController;
use App\Http\Controllers\Tenant\Finance\TenantCustomerInvoiceController;
use App\Http\Controllers\Tenant\Finance\TenantCustomerPaymentReceiptController;
use App\Http\Controllers\Tenant\Finance\TenantGatewayTransactionController;
use App\Http\Controllers\Tenant\Finance\TenantExpenseAccountController;
use App\Http\Controllers\Tenant\Finance\TenantFinancialLedgerController;
use App\Http\Middleware\EnsureResellerAdmin;
use App\Http\Middleware\EnsureResellerUser;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ISP Reseller / Sub-ISP Partner Portal Routes
|--------------------------------------------------------------------------
| Access: Sub-ISP Partners, Reseller Admins, Reseller Staff & Field Technicians
| Prefix / URL: /reseller/*
*/

Route::middleware(['web'])->group(function () {

    // 1. Reseller Guest Authentication (Redirect to Single Unified Portal Login)
    Route::middleware('guest')->group(function () {
        Route::get('/reseller/login', fn() => redirect()->route('tenant.login'))->name('reseller.login');
        Route::get('/r/{code}/login', fn() => redirect()->route('tenant.login'))->name('reseller.code.login');
    });

    // 2. Authenticated Reseller Portal Routes (All Reseller Roles)
    Route::middleware(['auth', EnsureResellerUser::class])->group(function () {

        // Logout
        Route::post('/reseller/logout', [TenantAuthController::class, 'logout'])->name('reseller.logout');

        // Landing Dashboard (Unified with TenantDashboardController)
        Route::get('/reseller/dashboard', [TenantDashboardController::class, 'index'])->name('reseller.dashboard');
        Route::get('/reseller', fn() => redirect()->route('reseller.dashboard'))->name('reseller.index');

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
