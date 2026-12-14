<?php

use App\Http\Controllers\CustomerPortal\CustomerPortalAuthController;
use App\Http\Controllers\CustomerPortal\CustomerPortalBillingController;
use App\Http\Controllers\CustomerPortal\CustomerPortalServicesController;
use App\Http\Controllers\CustomerPortal\CustomerPortalRecoveryController;
use App\Http\Controllers\CustomerPortal\CustomerPortalNotificationController;
use App\Http\Controllers\CustomerPortal\PublicOnlinePaymentController;
use App\Http\Middleware\CustomerPortalNoStore;
use App\Http\Middleware\EnsureCustomerAccount;
use App\Models\Tenant;
use Illuminate\Support\Facades\Route;

// Public QR / Direct Online Payment on Tenant Custom Domain or Subdomain (e.g. https://tithidigital.com/payment/online)
Route::prefix('payment/online')->middleware(CustomerPortalNoStore::class)->name('public.payment.')->group(function () {
    Route::get('/', [PublicOnlinePaymentController::class, 'index'])->name('index');
    Route::post('/lookup', [PublicOnlinePaymentController::class, 'lookup'])->middleware('throttle:15,1')->name('lookup');
    Route::post('/verify-otp', [PublicOnlinePaymentController::class, 'verifyOtp'])->middleware('throttle:15,1')->name('verify-otp');
    Route::post('/checkout', [PublicOnlinePaymentController::class, 'checkout'])->middleware('throttle:10,1')->name('checkout');
    Route::get('/callback/{intent}', [PublicOnlinePaymentController::class, 'callback'])->whereNumber('intent')->name('callback');
    Route::get('/receipt/{payment}', [PublicOnlinePaymentController::class, 'receipt'])->whereNumber('payment')->middleware('signed:relative')->name('receipt');
});

// Slug-based fallback for Public Online Payment (/{tenant-slug}/payment/online)
Route::prefix('{tenant:slug}/payment/online')->middleware(CustomerPortalNoStore::class)->name('public.payment.slug.')->group(function () {
    Route::get('/', [PublicOnlinePaymentController::class, 'index'])->name('index');
    Route::post('/lookup', [PublicOnlinePaymentController::class, 'lookup'])->middleware('throttle:15,1')->name('lookup');
    Route::post('/verify-otp', [PublicOnlinePaymentController::class, 'verifyOtp'])->middleware('throttle:15,1')->name('verify-otp');
    Route::post('/checkout', [PublicOnlinePaymentController::class, 'checkout'])->middleware('throttle:10,1')->name('checkout');
    Route::get('/callback/{intent}', [PublicOnlinePaymentController::class, 'callback'])->whereNumber('intent')->name('callback');
    Route::get('/receipt/{payment}', [PublicOnlinePaymentController::class, 'receipt'])->whereNumber('payment')->middleware('signed:relative')->name('receipt');
});

// Canonical customer-facing URL: /{tenant-slug}/login
Route::prefix('{tenant:slug}')->name('customer.portal.clean.')->group(function () {
    Route::get('/login', [CustomerPortalAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [CustomerPortalAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    Route::get('/forgot-password', [CustomerPortalRecoveryController::class, 'requestForm'])->middleware(CustomerPortalNoStore::class)->name('recovery.request');
    Route::post('/forgot-password', [CustomerPortalRecoveryController::class, 'send'])->middleware([CustomerPortalNoStore::class, 'throttle:5,15'])->name('recovery.send');
    Route::match(['get', 'post'], '/reset-password/{account}', [CustomerPortalRecoveryController::class, 'reset'])
        ->whereNumber('account')->middleware([CustomerPortalNoStore::class, 'signed:relative', 'throttle:5,1'])->name('recovery.reset');
    Route::match(['get', 'post'], '/activate/{account}', [CustomerPortalAuthController::class, 'activate'])
        ->whereNumber('account')->middleware(['signed', 'throttle:5,1', CustomerPortalNoStore::class])->name('activation.show');
    Route::middleware([EnsureCustomerAccount::class, CustomerPortalNoStore::class])->group(function () {
        Route::get('/password/change', [CustomerPortalAuthController::class, 'editPassword'])->name('password.edit');
        Route::post('/password/otp', [CustomerPortalAuthController::class, 'sendPasswordOtp'])->middleware('throttle:5,5')->name('password.otp');
        Route::post('/password/change', [CustomerPortalAuthController::class, 'updatePassword'])->middleware('throttle:5,1')->name('password.update');
        Route::get('/', [CustomerPortalServicesController::class, 'dashboard'])->name('dashboard');
        Route::get('/bills', [CustomerPortalBillingController::class, 'invoices'])->name('invoices');
        Route::get('/bills/{invoice}', [CustomerPortalBillingController::class, 'showInvoice'])->whereNumber('invoice')->name('invoice');
        Route::get('/bills/{invoice}/receipt', [CustomerPortalBillingController::class, 'receipt'])->whereNumber('invoice')->name('invoice.receipt');
        Route::post('/bills/{invoice}/payment-intent', [CustomerPortalBillingController::class, 'createPaymentIntent'])->middleware('throttle:5,1')->whereNumber('invoice')->name('payment-intent');
        Route::get('/bills/checkout/{intent}', [CustomerPortalBillingController::class, 'checkoutIntent'])->whereNumber('intent')->name('payment.checkout');
        Route::post('/bills/checkout/{intent}/confirm', [CustomerPortalBillingController::class, 'confirmIntent'])->middleware('throttle:10,1')->whereNumber('intent')->name('payment.confirm');
        Route::get('/bills/checkout/{intent}/callback', [CustomerPortalBillingController::class, 'paymentCallback'])->whereNumber('intent')->name('payment.callback');
        Route::get('/package', [CustomerPortalServicesController::class, 'package'])->name('package');
        Route::get('/package/live', [CustomerPortalServicesController::class, 'packageLive'])->name('package.live');
        Route::get('/traffic/history', [CustomerPortalServicesController::class, 'trafficHistory'])->name('traffic.history');
        Route::get('/package/change', [CustomerPortalServicesController::class, 'packageChange'])->name('package.change');
        Route::post('/package/change', [CustomerPortalServicesController::class, 'submitPackageChange'])->middleware('throttle:10,1')->name('package.change.submit');
        Route::get('/package/change/callback/{package}', [CustomerPortalServicesController::class, 'packageChangeCallback'])->whereNumber('package')->name('package.change.callback');
        Route::get('/payments', [CustomerPortalServicesController::class, 'payments'])->name('payments');
        Route::get('/payments/{payment}', [CustomerPortalServicesController::class, 'payment'])->whereNumber('payment')->name('payment');
        Route::get('/support', [CustomerPortalServicesController::class, 'tickets'])->name('tickets');
        Route::get('/support/live-chat', [CustomerPortalServicesController::class, 'liveChat'])->name('live-chat');
        Route::get('/faq', [CustomerPortalServicesController::class, 'faq'])->name('faq');
        Route::post('/support', [CustomerPortalServicesController::class, 'createTicket'])->middleware('throttle:5,1')->name('ticket.store');
        Route::get('/support/{ticket}', [CustomerPortalServicesController::class, 'ticket'])->whereNumber('ticket')->name('ticket');
        Route::get('/support/{ticket}/messages', [CustomerPortalServicesController::class, 'ticketMessages'])->whereNumber('ticket')->name('ticket.messages');
        Route::post('/support/{ticket}/reply', [CustomerPortalServicesController::class, 'replyTicket'])->middleware('throttle:20,1')->whereNumber('ticket')->name('ticket.reply');
        Route::get('/support/{ticket}/attachments/{attachment}', [CustomerPortalServicesController::class, 'downloadAttachment'])->whereNumber(['ticket', 'attachment'])->name('ticket.attachment');
        Route::post('/logout', [CustomerPortalAuthController::class, 'logout'])->name('logout');
        Route::get('/profile', [CustomerPortalServicesController::class, 'profile'])->name('profile');
        Route::post('/profile', [CustomerPortalServicesController::class, 'updateProfile'])->middleware('throttle:10,1')->name('profile.update');
        Route::get('/notifications', [CustomerPortalNotificationController::class, 'index'])->name('notifications');
        Route::get('/messages', [CustomerPortalServicesController::class, 'messages'])->name('messages');
        Route::get('/offers', [CustomerPortalServicesController::class, 'offers'])->name('offers');
        Route::post('/notifications/read-all', [CustomerPortalNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [CustomerPortalNotificationController::class, 'read'])->name('notifications.read');
        Route::get('/router-login', [CustomerPortalServicesController::class, 'routerLogin'])->name('router-login');
        Route::get('/about', [CustomerPortalServicesController::class, 'about'])->name('about');
    });
});

// Legacy /portal/{tenant} routes remain available for existing bookmarks.
Route::prefix('portal/{tenant:slug}')->name('customer.portal.')->group(function () {
    Route::get('/manifest.webmanifest', function (Tenant $tenant) {
        return response()->json([
            'name' => ($tenant->company_name ?? $tenant->name) . ' Customer Portal',
            'short_name' => $tenant->name,
            'start_url' => route('customer.portal.dashboard', ['tenant' => $tenant->slug]),
            'scope' => '/portal/' . $tenant->slug . '/',
            'display' => 'standalone',
            'background_color' => '#f1f5f9',
            'theme_color' => '#0891b2',
            'icons' => [],
        ])->header('Cache-Control', 'public, max-age=3600');
    })->name('manifest');
    Route::get('/login', fn (Tenant $tenant) => redirect()->route('customer.portal.clean.login', ['tenant' => $tenant->slug]))->name('login');
    Route::post('/login', [CustomerPortalAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    Route::middleware([EnsureCustomerAccount::class, CustomerPortalNoStore::class])->group(function () {
        Route::get('/', [CustomerPortalServicesController::class, 'dashboard'])->name('dashboard');
        Route::get('/bills', [CustomerPortalBillingController::class, 'invoices'])->name('invoices');
        Route::get('/bills/{invoice}', [CustomerPortalBillingController::class, 'showInvoice'])->whereNumber('invoice')->name('invoice');
        Route::get('/bills/{invoice}/receipt', [CustomerPortalBillingController::class, 'receipt'])->whereNumber('invoice')->name('invoice.receipt');
        Route::post('/bills/{invoice}/payment-intent', [CustomerPortalBillingController::class, 'createPaymentIntent'])->middleware('throttle:5,1')->whereNumber('invoice')->name('payment-intent');
        Route::get('/bills/checkout/{intent}', [CustomerPortalBillingController::class, 'checkoutIntent'])->whereNumber('intent')->name('payment.checkout');
        Route::post('/bills/checkout/{intent}/confirm', [CustomerPortalBillingController::class, 'confirmIntent'])->middleware('throttle:10,1')->whereNumber('intent')->name('payment.confirm');
        Route::get('/bills/checkout/{intent}/callback', [CustomerPortalBillingController::class, 'paymentCallback'])->whereNumber('intent')->name('payment.callback');
        Route::get('/package', [CustomerPortalServicesController::class, 'package'])->name('package');
        Route::get('/package/live', [CustomerPortalServicesController::class, 'packageLive'])->name('package.live');
        Route::get('/traffic/history', [CustomerPortalServicesController::class, 'trafficHistory'])->name('traffic.history');
        Route::get('/package/change', [CustomerPortalServicesController::class, 'packageChange'])->name('package.change');
        Route::post('/package/change', [CustomerPortalServicesController::class, 'submitPackageChange'])->middleware('throttle:10,1')->name('package.change.submit');
        Route::get('/package/change/callback/{package}', [CustomerPortalServicesController::class, 'packageChangeCallback'])->whereNumber('package')->name('package.change.callback');
        Route::get('/profile', [CustomerPortalServicesController::class, 'profile'])->name('profile');
        Route::post('/profile', [CustomerPortalServicesController::class, 'updateProfile'])->middleware('throttle:10,1')->name('profile.update');
        Route::get('/payments', [CustomerPortalServicesController::class, 'payments'])->name('payments');
        Route::get('/payments/{payment}', [CustomerPortalServicesController::class, 'payment'])->whereNumber('payment')->name('payment');
        Route::get('/support', [CustomerPortalServicesController::class, 'tickets'])->name('tickets');
        Route::get('/support/live-chat', [CustomerPortalServicesController::class, 'liveChat'])->name('live-chat');
        Route::get('/faq', [CustomerPortalServicesController::class, 'faq'])->name('faq');
        Route::post('/support', [CustomerPortalServicesController::class, 'createTicket'])->middleware('throttle:5,1')->name('ticket.store');
        Route::get('/support/{ticket}', [CustomerPortalServicesController::class, 'ticket'])->whereNumber('ticket')->name('ticket');
        Route::get('/support/{ticket}/messages', [CustomerPortalServicesController::class, 'ticketMessages'])->whereNumber('ticket')->name('ticket.messages');
        Route::post('/support/{ticket}/reply', [CustomerPortalServicesController::class, 'replyTicket'])->middleware('throttle:20,1')->whereNumber('ticket')->name('ticket.reply');
        Route::get('/support/{ticket}/attachments/{attachment}', [CustomerPortalServicesController::class, 'downloadAttachment'])->whereNumber(['ticket', 'attachment'])->name('ticket.attachment');
        Route::post('/logout', [CustomerPortalAuthController::class, 'logout'])->name('logout');
        Route::get('/notifications', [CustomerPortalNotificationController::class, 'index'])->name('notifications');
        Route::get('/messages', [CustomerPortalServicesController::class, 'messages'])->name('messages');
        Route::get('/offers', [CustomerPortalServicesController::class, 'offers'])->name('offers');
        Route::post('/notifications/read-all', [CustomerPortalNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [CustomerPortalNotificationController::class, 'read'])->name('notifications.read');
        Route::get('/router-login', [CustomerPortalServicesController::class, 'routerLogin'])->name('router-login');
        Route::get('/about', [CustomerPortalServicesController::class, 'about'])->name('about');
    });
});
