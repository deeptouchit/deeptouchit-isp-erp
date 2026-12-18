<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/plans', function () {
    $plans = \App\Models\SaasPlan::where('is_active', true)
        ->orderBy('sort_order', 'asc')
        ->orderBy('customer_limit', 'asc')
        ->get();

    return view('plans.index', compact('plans'));
})->name('plans.index');

Route::get('/plans/{plan}', function (string $plan) {
    $planModel = \App\Models\SaasPlan::where('is_active', true)
        ->where(function ($query) use ($plan) {
            $query->where('slug', $plan);
            if (is_numeric($plan)) {
                $query->orWhere('id', (int) $plan);
            }
        })
        ->firstOrFail();

    $otherPlans = \App\Models\SaasPlan::where('is_active', true)
        ->where('id', '!=', $planModel->id)
        ->orderBy('sort_order', 'asc')
        ->orderBy('customer_limit', 'asc')
        ->take(3)
        ->get();

    return view('plans.show', ['plan' => $planModel, 'otherPlans' => $otherPlans]);
})->name('plans.show');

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
require __DIR__.'/owner.php';

// Load ISP Tenant Routes (Billing, Subscriptions, Support Tickets)
require __DIR__.'/tenant.php';

// Load Customer Portal Routes last so /{tenant}/... cannot shadow fixed platform routes.
require __DIR__.'/customer.php';


