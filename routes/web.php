<?php

use Illuminate\Support\Facades\Route;

// Top-level generic /login redirecting to ISP Tenant Portal Login
Route::get('/login', fn() => redirect()->route('tenant.login'))->name('login');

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

// Load Customer Portal Routes last so /{tenant}/... cannot shadow fixed platform routes.
require __DIR__.'/customer.php';
require __DIR__.'/tenant-portal.php';


