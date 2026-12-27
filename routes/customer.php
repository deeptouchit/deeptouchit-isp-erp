<?php

use App\Http\Controllers\CustomerPortal\CustomerPortalAuthController;
use App\Http\Controllers\CustomerPortal\CustomerPortalBillingController;
use App\Http\Controllers\CustomerPortal\CustomerPortalNotificationController;
use App\Http\Controllers\CustomerPortal\CustomerPortalRecoveryController;
use App\Http\Controllers\CustomerPortal\CustomerPortalServicesController;
use App\Http\Middleware\CustomerPortalNoStore;
use App\Http\Middleware\EnsureCustomerAccount;
use App\Models\CustomerPaymentIntent;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\TenantInternetPackage;
use App\Models\TicketAttachment;
use App\Services\Billing\CustomerPaymentService;
use App\Services\CustomerPortal\CustomerPackageChangeService;
use App\Services\Payment\CustomerPortalGatewayCatalog;
use App\Services\CustomerPortal\CustomerPortalInvitationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$resolveHostTenant = static function (Request $request): ?Tenant {
    $tenant = $request->attributes->get('resolved_tenant');
    if ($tenant instanceof Tenant) {
        return $tenant;
    }

    $host = strtolower(trim((string) $request->getHost()));
    $ownerHost = strtolower(trim((string) config('app.owner_domain')));
    if ($ownerHost !== '' && $host === $ownerHost) {
        return null;
    }

    $account = auth('customer')->user();
    if ($account && $account->tenant_id) {
        return Tenant::find($account->tenant_id);
    }

    if ($host !== '') {
        $matched = Tenant::query()
            ->where(function ($query) use ($host): void {
                $query->whereRaw('LOWER(custom_domain) = ?', [$host])
                    ->orWhereRaw('LOWER(domain) = ?', [$host]);
            })->first();
        if ($matched instanceof Tenant) {
            return $matched;
        }
    }

    return Tenant::query()->where('status', 'active')->first() ?: Tenant::query()->first();
};

$requireHostTenant = static function (Request $request) use ($resolveHostTenant): Tenant {
    $tenant = $resolveHostTenant($request);
    abort_unless($tenant instanceof Tenant, 404);
    return $tenant;
};

// Canonical clean customer-facing URLs (resolved from tenant custom domain / subdomain)
Route::name('customer.portal.')->group(function () use ($resolveHostTenant, $requireHostTenant) {
    Route::get('/manifest.webmanifest', function (Request $request) use ($requireHostTenant) {
        $tenant = $requireHostTenant($request);
        return response()->json([
            'name' => ($tenant->company_name ?? $tenant->name) . ' Customer Portal',
            'short_name' => $tenant->name,
            'start_url' => route('customer.portal.dashboard'),
            'scope' => '/customer/',
            'display' => 'standalone',
            'background_color' => '#f1f5f9',
            'theme_color' => '#0891b2',
            'icons' => [],
        ])->header('Cache-Control', 'public, max-age=3600');
    })->name('manifest');

    Route::get('/login', function (Request $request, CustomerPortalAuthController $controller) use ($resolveHostTenant) {
        $tenant = $resolveHostTenant($request);
        if (! $tenant) {
            return redirect()->route('tenant.login');
        }
        return $controller->showLogin($tenant);
    })->name('login');

    Route::post('/login', function (Request $request, CustomerPortalAuthController $controller) use ($requireHostTenant) {
        return $controller->login($request, $requireHostTenant($request));
    })->middleware('throttle:5,1')->name('login.submit');

    Route::get('/forgot-password', function (Request $request, CustomerPortalRecoveryController $controller) use ($requireHostTenant) {
        return $controller->requestForm($requireHostTenant($request));
    })->middleware(CustomerPortalNoStore::class)->name('recovery.request');

    Route::post('/forgot-password', function (Request $request, CustomerPortalRecoveryController $controller) use ($requireHostTenant) {
        return $controller->send($request, $requireHostTenant($request));
    })->middleware([CustomerPortalNoStore::class, 'throttle:5,15'])->name('recovery.send');

    Route::match(['get', 'post'], '/reset-password/{account}', function (Request $request, int $account, CustomerPortalRecoveryController $controller) use ($requireHostTenant) {
        return $controller->reset($request, $requireHostTenant($request), $account);
    })->whereNumber('account')->middleware([CustomerPortalNoStore::class, 'signed:relative', 'throttle:5,1'])->name('recovery.reset');

    Route::match(['get', 'post'], '/activate/{account}', function (Request $request, int $account, CustomerPortalAuthController $controller, CustomerPortalInvitationService $invitations) use ($requireHostTenant) {
        return $controller->activate($request, $requireHostTenant($request), $account, $invitations);
    })->whereNumber('account')->middleware(['signed', 'throttle:5,1', CustomerPortalNoStore::class])->name('activation.show');

    // Authenticated Customer Portal Area (/customer/*)
    Route::prefix('customer')->middleware([EnsureCustomerAccount::class, CustomerPortalNoStore::class])->group(function () use ($requireHostTenant) {
        Route::get('/password/change', fn (Request $r, CustomerPortalAuthController $c) => $c->editPassword($requireHostTenant($r)))->name('password.edit');
        Route::post('/password/otp', fn (Request $r, CustomerPortalAuthController $c) => $c->sendPasswordOtp($r, $requireHostTenant($r)))->middleware('throttle:5,5')->name('password.otp');
        Route::post('/password/change', fn (Request $r, CustomerPortalAuthController $c) => $c->updatePassword($r, $requireHostTenant($r)))->middleware('throttle:5,1')->name('password.update');
        Route::get('/', fn (Request $r, CustomerPortalServicesController $c) => $c->dashboard($requireHostTenant($r)))->name('dashboard');
        Route::get('/bills', fn (Request $r, CustomerPortalBillingController $c, CustomerPortalGatewayCatalog $catalog) => $c->invoices($r, $requireHostTenant($r), $catalog))->name('invoices');
        Route::get('/bills/{invoice}', fn (Request $r, TenantCustomerInvoice $invoice, CustomerPortalBillingController $c) => $c->showInvoice($requireHostTenant($r), $invoice))->whereNumber('invoice')->name('invoice');
        Route::get('/bills/{invoice}/receipt', fn (Request $r, TenantCustomerInvoice $invoice, CustomerPortalBillingController $c) => $c->receipt($r, $requireHostTenant($r), $invoice))->whereNumber('invoice')->name('invoice.receipt');
        Route::post('/bills/{invoice}/payment-intent', fn (Request $r, TenantCustomerInvoice $invoice, CustomerPortalBillingController $c, CustomerPortalGatewayCatalog $catalog) => $c->createPaymentIntent($r, $requireHostTenant($r), $invoice, $catalog))->middleware('throttle:5,1')->whereNumber('invoice')->name('payment-intent');
        Route::post('/bills/advance-payment-intent', fn (Request $r, CustomerPortalBillingController $c, CustomerPortalGatewayCatalog $catalog) => $c->createAdvancePaymentIntent($r, $requireHostTenant($r), $catalog))->middleware('throttle:5,1')->name('advance-payment-intent');
        Route::get('/bills/checkout/{intent}', fn (Request $r, CustomerPaymentIntent $intent, CustomerPortalBillingController $c, CustomerPortalGatewayCatalog $catalog) => $c->checkoutIntent($requireHostTenant($r), $intent, $catalog))->whereNumber('intent')->name('payment.checkout');
        Route::post('/bills/checkout/{intent}/confirm', fn (Request $r, CustomerPaymentIntent $intent, CustomerPortalBillingController $c) => $c->confirmIntent($r, $requireHostTenant($r), $intent))->middleware('throttle:10,1')->whereNumber('intent')->name('payment.confirm');
        Route::get('/bills/checkout/{intent}/callback', fn (Request $r, CustomerPaymentIntent $intent, CustomerPortalBillingController $c, CustomerPaymentService $ps) => $c->paymentCallback($r, $requireHostTenant($r), $intent, $ps))->whereNumber('intent')->name('payment.callback');
        Route::get('/package', fn (Request $r, CustomerPortalServicesController $c) => $c->package($requireHostTenant($r)))->name('package');
        Route::get('/package/live', fn (Request $r, CustomerPortalServicesController $c) => $c->packageLive($requireHostTenant($r)))->name('package.live');
        Route::get('/traffic/history', fn (Request $r, CustomerPortalServicesController $c) => $c->trafficHistory($requireHostTenant($r)))->name('traffic.history');
        Route::get('/package/change', fn (Request $r, CustomerPortalServicesController $c, CustomerPackageChangeService $ps) => $c->packageChange($requireHostTenant($r), $ps))->name('package.change');
        Route::post('/package/change', fn (Request $r, CustomerPortalServicesController $c, CustomerPackageChangeService $ps) => $c->submitPackageChange($r, $requireHostTenant($r), $ps))->middleware('throttle:10,1')->name('package.change.submit');
        Route::get('/package/change/callback/{package}', fn (Request $r, TenantInternetPackage $package, CustomerPortalServicesController $c, CustomerPackageChangeService $ps) => $c->packageChangeCallback($r, $requireHostTenant($r), $package, $ps))->whereNumber('package')->name('package.change.callback');
        Route::get('/payments', fn (Request $r, CustomerPortalServicesController $c) => $c->payments($requireHostTenant($r)))->name('payments');
        Route::get('/payments/{payment}', fn (Request $r, TenantCustomerPayment $payment, CustomerPortalServicesController $c) => $c->payment($requireHostTenant($r), $payment))->whereNumber('payment')->name('payment');
        Route::get('/support', fn (Request $r, CustomerPortalServicesController $c) => $c->tickets($requireHostTenant($r)))->name('tickets');
        Route::get('/support/live-chat', fn (Request $r, CustomerPortalServicesController $c) => $c->liveChat($requireHostTenant($r)))->name('live-chat');
        Route::get('/faq', fn (Request $r, CustomerPortalServicesController $c) => $c->faq($requireHostTenant($r)))->name('faq');
        Route::post('/support', fn (Request $r, CustomerPortalServicesController $c) => $c->createTicket($r, $requireHostTenant($r)))->middleware('throttle:5,1')->name('ticket.store');
        Route::get('/support/{ticket}', fn (Request $r, SupportTicket $ticket, CustomerPortalServicesController $c) => $c->ticket($requireHostTenant($r), $ticket))->whereNumber('ticket')->name('ticket');
        Route::get('/support/{ticket}/messages', fn (Request $r, SupportTicket $ticket, CustomerPortalServicesController $c) => $c->ticketMessages($r, $requireHostTenant($r), $ticket))->whereNumber('ticket')->name('ticket.messages');
        Route::post('/support/{ticket}/reply', fn (Request $r, SupportTicket $ticket, CustomerPortalServicesController $c) => $c->replyTicket($r, $requireHostTenant($r), $ticket))->middleware('throttle:20,1')->whereNumber('ticket')->name('ticket.reply');
        Route::get('/support/{ticket}/attachments/{attachment}', fn (Request $r, SupportTicket $ticket, TicketAttachment $attachment, CustomerPortalServicesController $c) => $c->downloadAttachment($requireHostTenant($r), $ticket, $attachment))->whereNumber(['ticket', 'attachment'])->name('ticket.attachment');
        Route::post('/logout', fn (Request $r, CustomerPortalAuthController $c) => $c->logout($r, $requireHostTenant($r)))->name('logout');
        Route::get('/profile', fn (Request $r, CustomerPortalServicesController $c) => $c->profile($requireHostTenant($r)))->name('profile');
        Route::post('/profile', fn (Request $r, CustomerPortalServicesController $c) => $c->updateProfile($r, $requireHostTenant($r)))->middleware('throttle:10,1')->name('profile.update');
        Route::get('/notifications', fn (Request $r, CustomerPortalNotificationController $c) => $c->index($requireHostTenant($r)))->name('notifications');
        Route::get('/messages', fn (Request $r, CustomerPortalServicesController $c) => $c->messages($requireHostTenant($r)))->name('messages');
        Route::get('/offers', fn (Request $r, CustomerPortalServicesController $c) => $c->offers($requireHostTenant($r)))->name('offers');
        Route::post('/notifications/read-all', fn (Request $r, CustomerPortalNotificationController $c) => $c->readAll($r, $requireHostTenant($r)))->name('notifications.read-all');
        Route::post('/notifications/{id}/read', fn (Request $r, string $id, CustomerPortalNotificationController $c) => $c->read($r, $requireHostTenant($r), $id))->name('notifications.read');
        Route::get('/router-login', fn (Request $r, CustomerPortalServicesController $c) => $c->routerLogin($requireHostTenant($r)))->name('router-login');
        Route::get('/about', fn (Request $r, CustomerPortalServicesController $c) => $c->about($requireHostTenant($r)))->name('about');
    });
});

// Keep named `login` route alias pointing cleanly to customer.portal.login
// (Redirects to /admin/login on base/owner domain, renders customer login on tenant domains)
Route::get('/auth/login', fn () => redirect()->route('customer.portal.login'))->name('login');

// Legacy /{tenant:slug}/* routes: keep signed reset/activate links working, 301 redirect everything else.
Route::prefix('{tenant:slug}')->name('customer.portal.clean.')->group(function () {
    Route::get('/manifest.webmanifest', fn () => redirect('/manifest.webmanifest', 301))->name('manifest');
    Route::get('/login', fn (Request $request) => redirect('/login' . ($request->getQueryString() ? '?' . $request->getQueryString() : ''), 301))->name('login');
    Route::post('/login', [CustomerPortalAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    Route::get('/forgot-password', fn () => redirect('/forgot-password', 301))->name('recovery.request');
    Route::match(['get', 'post'], '/reset-password/{account}', [CustomerPortalRecoveryController::class, 'reset'])
        ->whereNumber('account')->middleware([CustomerPortalNoStore::class, 'signed:relative', 'throttle:5,1'])->name('recovery.reset');
    Route::match(['get', 'post'], '/activate/{account}', [CustomerPortalAuthController::class, 'activate'])
        ->whereNumber('account')->middleware(['signed', 'throttle:5,1', CustomerPortalNoStore::class])->name('activation.show');
    Route::get('/', fn () => redirect('/customer', 301))->name('dashboard');
    Route::get('/{any}', function (Tenant $tenant, string $any) {
        return redirect('/customer/' . ltrim($any, '/'), 301);
    })->where('any', 'bills.*|package.*|traffic.*|payments.*|support.*|faq|password.*|profile|notifications.*|messages|offers|router-login|about');
});

// Legacy /portal/{tenant} redirect for existing bookmarks.
Route::get('/portal/{tenant:slug}/{any?}', function (Tenant $tenant, ?string $any = null) {
    $trimmed = ltrim((string) $any, '/');
    if ($trimmed === 'login') {
        return redirect('/login', 301);
    }
    if ($trimmed === 'forgot-password') {
        return redirect('/forgot-password', 301);
    }
    return redirect('/customer' . ($trimmed !== '' ? '/' . $trimmed : ''), 301);
})->where('any', '.*');
