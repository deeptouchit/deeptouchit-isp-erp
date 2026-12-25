<?php

use App\Http\Controllers\TenantPortal\PublicOnlinePaymentController;
use App\Http\Middleware\CustomerPortalNoStore;
use Illuminate\Support\Facades\Route;

// Tenant Portal Root (e.g. https://tithidigital.com/)
Route::get('/', [PublicOnlinePaymentController::class, 'index'])->middleware(CustomerPortalNoStore::class)->name('tenant.portal.home');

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
