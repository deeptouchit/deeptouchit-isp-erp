<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0b2c52">
    @php
        $path = request()->path();
        if (str_starts_with($path, 'owner')) {
            $loginUrl = \Illuminate\Support\Facades\Route::has('owner.login') ? route('owner.login') : url('/owner/login');
            $homeUrl = \Illuminate\Support\Facades\Route::has('owner.dashboard') ? route('owner.dashboard') : url('/owner');
        } elseif (str_starts_with($path, 'admin') || str_starts_with($path, 'tenant')) {
            $loginUrl = \Illuminate\Support\Facades\Route::has('tenant.login') ? route('tenant.login') : url('/admin/login');
            $homeUrl = \Illuminate\Support\Facades\Route::has('tenant.dashboard') ? route('tenant.dashboard') : url('/admin');
        } else {
            $loginUrl = \Illuminate\Support\Facades\Route::has('customer.portal.login') ? route('customer.portal.login') : url('/login');
            $homeUrl = \Illuminate\Support\Facades\Route::has('customer.portal.dashboard') ? route('customer.portal.dashboard') : url('/customer');
        }
    @endphp
    <title>419 - {{ __('সেশনের মেয়াদ শেষ হয়েছে') }} | {{ config('app.name', 'ISP Portal') }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            min-height: 100dvh;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .wrap {
            width: 100%;
            max-width: 400px;
            padding: 16px;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 28px 22px;
            text-align: center;
            box-shadow: 0 12px 30px -12px rgba(15, 23, 42, 0.14);
        }
        .icon {
            width: 56px;
            height: 56px;
            margin: 0 auto 14px;
            border-radius: 12px;
            background: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .code {
            display: inline-block;
            margin-bottom: 6px;
            padding: 2px 8px;
            border-radius: 6px;
            background: #f1f5f9;
            color: #475569;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        h1 {
            margin: 0 0 8px;
            font-size: 19px;
            font-weight: 700;
            color: #0f172a;
        }
        p {
            margin: 0 0 20px;
            font-size: 13.5px;
            line-height: 1.6;
            color: #475569;
        }
        .actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            height: 40px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-primary {
            background: #0b2c52;
            color: #ffffff;
        }
        .btn-secondary {
            background: #f8fafc;
            color: #334155;
            border-color: #cbd5e1;
        }
        .btn:active { opacity: 0.9; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card">
            <div class="icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="12 6 12 12 16 14"/>
                </svg>
            </div>
            <div class="code">ERROR 419</div>
            <h1>{{ __('সেশনের মেয়াদ শেষ হয়েছে') }}</h1>
            <p>{{ __('নিরাপত্তার কারণে এই পৃষ্ঠার সেশন শেষ হয়ে গেছে। অনুগ্রহ করে পৃষ্ঠাটি রিলোড করুন অথবা পুনরায় লগইন করুন।') }}</p>
            <div class="actions">
                <button type="button" class="btn btn-primary" onclick="window.location.reload()">{{ __('পৃষ্ঠা রিলোড করুন') }}</button>
                <a href="{{ $loginUrl }}" class="btn btn-secondary">{{ __('লগইন পেজে যান') }}</a>
                <a href="{{ $homeUrl }}" class="btn btn-secondary">{{ __('হোম পেজে ফিরুন') }}</a>
            </div>
        </div>
    </div>
</body>
</html>
