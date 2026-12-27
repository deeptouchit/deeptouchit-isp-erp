<?php

use App\Http\Controllers\TenantPortal\PublicOnlinePaymentController;
use App\Http\Controllers\TenantPortal\PublicPortalPageController;
use App\Http\Middleware\CustomerPortalNoStore;
use Illuminate\Support\Facades\Route;

// Tenant Portal Public Pages (e.g. https://tithidigital.com/)
Route::middleware(CustomerPortalNoStore::class)->group(function () {
    Route::get('/', [PublicPortalPageController::class, 'home'])->name('tenant.portal.home');
    Route::get('/about', [PublicPortalPageController::class, 'about'])->name('tenant.portal.about');
    Route::get('/packages', [PublicPortalPageController::class, 'packages'])->name('tenant.portal.packages');
    Route::get('/services', [PublicPortalPageController::class, 'services'])->name('tenant.portal.services');
    Route::get('/services/ftp', [PublicPortalPageController::class, 'serviceFtp'])->name('tenant.portal.services.ftp');
    Route::get('/services/live-tv', [PublicPortalPageController::class, 'serviceLiveTv'])->name('tenant.portal.services.live-tv');
    Route::get('/services/live-tv/logo/{server}/{file}', [PublicPortalPageController::class, 'serviceLiveTvLogo'])
        ->whereIn('server', ['s1', 's2'])
        ->where('file', '[a-zA-Z0-9._-]+')
        ->name('tenant.portal.services.live-tv.logo');
    Route::get('/_tv_auth', [PublicPortalPageController::class, 'tvAuth'])->name('tenant.portal.services.live-tv.auth');
    Route::get('/services/music', [PublicPortalPageController::class, 'serviceMusic'])->name('tenant.portal.services.music');
    Route::get('/services/newspaper', [PublicPortalPageController::class, 'serviceNewspaper'])->name('tenant.portal.services.newspaper');
    Route::get('/services/islamic-video', [PublicPortalPageController::class, 'serviceIslamicVideo'])->name('tenant.portal.services.islamic-video');
    Route::get('/services/islamic-books', [PublicPortalPageController::class, 'serviceIslamicBooks'])->name('tenant.portal.services.islamic-books');
    Route::get('/new-connection', [PublicPortalPageController::class, 'newConnection'])->name('tenant.portal.new-connection');
    Route::post('/new-connection', [PublicPortalPageController::class, 'storeNewConnection'])
        ->middleware('throttle:5,1')
        ->name('tenant.portal.new-connection.store');
    Route::get('/contact', [PublicPortalPageController::class, 'contact'])->name('tenant.portal.contact');
});

// Public QR / Direct Online Payment on Tenant Custom Domain or Subdomain (e.g. https://tithidigital.com/payment/online)
Route::prefix('payment/online')->middleware(CustomerPortalNoStore::class)->name('public.payment.')->group(function () {
    Route::get('/', [PublicOnlinePaymentController::class, 'index'])->name('index');
    Route::post('/lookup', [PublicOnlinePaymentController::class, 'lookup'])->middleware('throttle:5,1')->name('lookup');
    Route::post('/verify-otp', [PublicOnlinePaymentController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('verify-otp');
    Route::post('/checkout', [PublicOnlinePaymentController::class, 'checkout'])->middleware('throttle:10,1')->name('checkout');
    Route::get('/callback/{intent}', [PublicOnlinePaymentController::class, 'callback'])->whereNumber('intent')->name('callback');
    Route::get('/receipt/{payment}', [PublicOnlinePaymentController::class, 'receipt'])->whereNumber('payment')->middleware('signed:relative')->name('receipt');
});

// Slug-based fallback for Public Online Payment (/{tenant-slug}/payment/online)
Route::prefix('{tenant:slug}/payment/online')->middleware(CustomerPortalNoStore::class)->name('public.payment.slug.')->group(function () {
    Route::get('/', [PublicOnlinePaymentController::class, 'index'])->name('index');
    Route::post('/lookup', [PublicOnlinePaymentController::class, 'lookup'])->middleware('throttle:5,1')->name('lookup');
    Route::post('/verify-otp', [PublicOnlinePaymentController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('verify-otp');
    Route::post('/checkout', [PublicOnlinePaymentController::class, 'checkout'])->middleware('throttle:10,1')->name('checkout');
    Route::get('/callback/{intent}', [PublicOnlinePaymentController::class, 'callback'])->whereNumber('intent')->name('callback');
    Route::get('/receipt/{payment}', [PublicOnlinePaymentController::class, 'receipt'])->whereNumber('payment')->middleware('signed:relative')->name('receipt');
});
