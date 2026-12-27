<?php

use Illuminate\Support\Facades\Route;

// Note: GET /login is handled cleanly in routes/customer.php:
// - On tenant custom domains/subdomains: Customer Portal Login
// - On base/owner domain: Redirects to ISP Admin Login (/admin/login)

// Global Language / Locale Switcher Route
Route::get('/locale/{lang}', function (string $lang) {
    if (in_array($lang, ['bn', 'en'])) {
        session([
            'locale' => $lang,
            'locale_explicit' => true,
            'locale_explicit_at' => now()->toIso8601String(),
        ]);
    }
    return back();
})->name('locale.switch');

// Load Dedicated Platform Owner Routes
$ownerDomain = config('app.owner_domain');
if (is_string($ownerDomain) && $ownerDomain !== '') {
    Route::domain($ownerDomain)->group(function () {
        require __DIR__.'/owner-web.php';
        require __DIR__.'/owner.php';
        Route::any('/admin/{any?}', fn () => abort(404))->where('any', '.*');
    });
} else {
    require __DIR__.'/owner-web.php';
    require __DIR__.'/owner.php';
}

// Load ISP Tenant Routes (Billing, Subscriptions, Support Tickets)
require __DIR__.'/tenant.php';

// Load Tenant Portal Public Routes before /{tenant}/... customer portal routes.
require __DIR__.'/tenant-portal.php';
require __DIR__.'/customer.php';


