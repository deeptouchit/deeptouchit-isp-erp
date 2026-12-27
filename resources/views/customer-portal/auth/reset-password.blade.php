@php
    $activeTenant = $tenant ?? (app()->bound('current_tenant') ? app('current_tenant') : null);
    $portal = $activeTenant?->portalSetting;
    $brandName = $portal?->brand_name_bn ?: ($portal?->brand_name ?: ($activeTenant?->company_name ?: ($activeTenant?->name ?: config('app.name'))));
    $tagline = $portal?->tagline ?: __('দ্রুতগতির ফাইবার ব্রডব্যান্ড ইন্টারনেট');
    $logoPath = $portal?->portal_logo ?: $portal?->footer_logo;
    $logoUrl = $logoPath
        ? (\Illuminate\Support\Str::startsWith($logoPath, ['http://', 'https://']) ? $logoPath : asset('storage/' . ltrim($logoPath, '/')))
        : null;
    $hasPwErr = $errors->has('password');
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="referrer" content="no-referrer">
    <title>{{ __('নতুন পাসওয়ার্ড সেট করুন') }} — {{ $brandName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            font-family: 'Hind Siliguri', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: radial-gradient(circle at 15% 10%, #e0f2fe 0%, #f1f5f9 45%, #e2e8f0 100%);
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .cpa-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 16px;
            box-shadow: 0 22px 48px -20px rgba(7, 25, 47, 0.28);
            overflow: hidden;
        }
        .cpa-head {
            background: linear-gradient(135deg, #07192f 0%, #0b2c52 55%, #0e4376 100%);
            padding: 20px 22px;
            color: #ffffff;
        }
        .cpa-brand { display: flex; align-items: center; gap: 12px; }
        .cpa-logo-box {
            width: 44px; height: 44px; border-radius: 12px; background: #ffffff;
            padding: 4px; display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
        }
        .cpa-logo-box img { max-width: 100%; max-height: 100%; object-fit: contain; }
        .cpa-brand-text { min-width: 0; }
        .cpa-brand-name { margin: 0; font-size: 16px; font-weight: 700; color: #ffffff; line-height: 1.4; padding: 1px 0; }
        .cpa-brand-tag { margin: 1px 0 0 0; font-size: 11.5px; color: #bae6fd; line-height: 1.4; }
        .cpa-body { padding: 22px; }
        .cpa-title-wrap { text-align: center; margin-bottom: 18px; }
        .cpa-icon-badge {
            width: 46px; height: 46px; margin: 0 auto 10px auto; border-radius: 13px;
            background: #f0f9ff; border: 1px solid #bae6fd; color: #0284c7;
            display: flex; align-items: center; justify-content: center;
        }
        .cpa-title { margin: 0; font-size: 20px; font-weight: 700; color: #0f172a; line-height: 1.4; }
        .cpa-sub { margin: 4px 0 0 0; font-size: 13px; color: #64748b; line-height: 1.45; }
        .cpa-field { margin-bottom: 15px; }
        .cpa-label { display: block; font-size: 13.5px; font-weight: 600; color: #1e293b; margin-bottom: 6px; line-height: 1.4; }
        .cpa-req { color: #e11d48; margin-left: 2px; }
        .cpa-input-wrap { position: relative; display: flex; align-items: center; }
        .cpa-icon-left { position: absolute; left: 13px; color: #64748b; display: flex; pointer-events: none; }
        .cpa-input {
            width: 100%; height: 46px; padding: 0 42px 0 40px; border-radius: 10px;
            border: 1px solid #cbd5e1; background: #f8fafc; color: #0f172a;
            font-family: inherit; font-size: 15px; outline: none;
            transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }
        .cpa-input:focus { background: #ffffff; border-color: #0284c7; box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.16); }
        .cpa-input.is-invalid { border-color: #e11d48; background: #fff1f2; }
        .cpa-input.is-invalid:focus { box-shadow: 0 0 0 3px rgba(225, 29, 72, 0.15); }
        .cpa-toggle-btn {
            position: absolute; right: 6px; width: 34px; height: 34px; border: 0;
            background: transparent; color: #64748b; border-radius: 8px;
            display: flex; align-items: center; justify-content: center; cursor: pointer;
        }
        .cpa-toggle-btn:hover { color: #0f172a; background: #e2e8f0; }
        .cpa-hint { margin: 4px 0 0 0; font-size: 11.5px; color: #64748b; line-height: 1.4; }
        .cpa-error { margin: 5px 0 0 0; font-size: 12px; font-weight: 600; color: #e11d48; line-height: 1.4; }
        .cpa-submit {
            width: 100%; height: 46px; border: 0; border-radius: 10px;
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #ffffff; font-family: inherit; font-size: 15px; font-weight: 700;
            cursor: pointer; display: inline-flex; align-items: center; justify-content: center;
            gap: 8px; box-shadow: 0 10px 20px -8px rgba(2, 132, 199, 0.55);
            margin-top: 4px;
        }
        .cpa-submit:disabled { opacity: 0.65; cursor: not-allowed; }
        .cpa-spinner {
            display: none; width: 16px; height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.35); border-top-color: #ffffff;
            border-radius: 9999px; animation: cpa-spin 0.7s linear infinite;
        }
        .cpa-submit.is-loading .cpa-spinner { display: inline-block; }
        @keyframes cpa-spin { to { transform: rotate(360deg); } }
        @media (max-width: 480px) {
            body { padding: 12px; }
            .cpa-head { padding: 16px 18px; }
            .cpa-body { padding: 18px; }
            .cpa-input { font-size: 16px; }
        }
    </style>
</head>
<body>
<main class="cpa-card">
    <div class="cpa-head">
        <div class="cpa-brand">
            <div class="cpa-logo-box">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $brandName }}">
                @else
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#0b2c52" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
                @endif
            </div>
            <div class="cpa-brand-text">
                <p class="cpa-brand-name">{{ $brandName }}</p>
                <p class="cpa-brand-tag">{{ $tagline }}</p>
            </div>
        </div>
    </div>

    <div class="cpa-body">
        <div class="cpa-title-wrap">
            <div class="cpa-icon-badge" aria-hidden="true">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
            </div>
            <h1 class="cpa-title">{{ __('নতুন পাসওয়ার্ড সেট করুন') }}</h1>
            <p class="cpa-sub">{{ __('আপনার গ্রাহক পোর্টালের জন্য একটি নিরাপদ নতুন পাসওয়ার্ড দিন।') }}</p>
        </div>

        <form id="resetForm" method="POST" action="{{ request()->fullUrl() }}" novalidate>
            @csrf
            <div class="cpa-field">
                <label for="password" class="cpa-label">
                    {{ __('নতুন পাসওয়ার্ড') }}<span class="cpa-req" aria-hidden="true">*</span>
                </label>
                <div class="cpa-input-wrap">
                    <span class="cpa-icon-left" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    </span>
                    <input id="password"
                           name="password"
                           type="password"
                           autocomplete="new-password"
                           placeholder="{{ __('কমপক্ষে ১২ অক্ষরের পাসওয়ার্ড দিন') }}"
                           aria-required="true"
                           aria-invalid="{{ $hasPwErr ? 'true' : 'false' }}"
                           @if($hasPwErr) aria-describedby="password_error" @endif
                           class="cpa-input @if($hasPwErr) is-invalid @endif">
                    <button type="button" class="cpa-toggle-btn" data-toggle-pw="password" aria-label="{{ __('পাসওয়ার্ড দেখুন') }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
                <p class="cpa-hint">{{ __('কমপক্ষে ১২ অক্ষর ব্যবহার করা নিরাপদ।') }}</p>
                @error('password')
                    <p id="password_error" role="alert" class="cpa-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="cpa-field">
                <label for="password_confirmation" class="cpa-label">
                    {{ __('পাসওয়ার্ড নিশ্চিত করুন') }}<span class="cpa-req" aria-hidden="true">*</span>
                </label>
                <div class="cpa-input-wrap">
                    <span class="cpa-icon-left" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    </span>
                    <input id="password_confirmation"
                           name="password_confirmation"
                           type="password"
                           autocomplete="new-password"
                           placeholder="{{ __('নতুন পাসওয়ার্ডটি আবার লিখুন') }}"
                           aria-required="true"
                           class="cpa-input">
                    <button type="button" class="cpa-toggle-btn" data-toggle-pw="password_confirmation" aria-label="{{ __('পাসওয়ার্ড দেখুন') }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <button type="submit" id="resetSubmitBtn" class="cpa-submit">
                <span class="cpa-spinner" aria-hidden="true"></span>
                <span id="resetSubmitText">{{ __('পাসওয়ার্ড সংরক্ষণ করুন') }}</span>
            </button>
        </form>
    </div>
</main>
<script>
(function () {
    document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.getAttribute('data-toggle-pw'));
            if (!input) return;
            const isPw = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPw ? 'text' : 'password');
            btn.setAttribute('aria-label', isPw ? @js(__('পাসওয়ার্ড লুকান')) : @js(__('পাসওয়ার্ড দেখুন')));
        });
    });
    const form = document.getElementById('resetForm');
    if (!form) return;
    const firstInvalid = form.querySelector('.is-invalid');
    if (firstInvalid) firstInvalid.focus();
    form.querySelectorAll('.cpa-input').forEach(function (input) {
        input.addEventListener('input', function () {
            if (input.classList.contains('is-invalid')) {
                input.classList.remove('is-invalid');
                input.setAttribute('aria-invalid', 'false');
                const errId = input.getAttribute('aria-describedby');
                if (errId) {
                    const errEl = document.getElementById(errId);
                    if (errEl) errEl.remove();
                    input.removeAttribute('aria-describedby');
                }
            }
        });
    });
    form.addEventListener('submit', function () {
        const btn = document.getElementById('resetSubmitBtn');
        const label = document.getElementById('resetSubmitText');
        if (btn && !btn.disabled) {
            btn.disabled = true;
            btn.classList.add('is-loading');
        }
        if (label) label.textContent = @js(__('সংরক্ষণ হচ্ছে...'));
    });
})();
</script>
</body>
</html>
