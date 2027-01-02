<?php

use Illuminate\Support\Facades\Route;

// Note: GET /login is handled cleanly in routes/customer.php:
// - On tenant custom domains/subdomains: Customer Portal Login
// - On base/owner domain: Redirects to ISP Admin Login (/admin/login)

// Global Public Legal & App Store Compliance Pages (Privacy Policy, Terms, Account Deletion)
Route::view('/privacy-policy', 'public.legal', ['page' => 'privacy', 'title' => 'Privacy Policy'])->name('legal.privacy');
Route::view('/terms', 'public.legal', ['page' => 'terms', 'title' => 'Terms & Conditions'])->name('legal.terms');
Route::view('/account-deletion', 'public.legal', ['page' => 'deletion', 'title' => 'Account Deletion'])->name('legal.account-deletion');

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

// Security: 2FA Challenge & Password Expiry Routes (shared across Owner & Tenant portals)
Route::middleware('auth')->prefix('security')->name('security.')->group(function () {
    Route::get('/2fa/challenge', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'showChallenge'])->name('2fa.challenge');
    Route::post('/2fa/verify', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'verify'])->middleware('throttle:10,1')->name('2fa.verify');
    Route::post('/2fa/resend', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'resend'])->middleware('throttle:5,1')->name('2fa.resend');
    Route::get('/password-expired', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'showPasswordExpired'])->name('password.expired');
    Route::post('/password-expired', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'updateExpiredPassword'])->middleware('throttle:5,1')->name('password.expired.update');
});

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


