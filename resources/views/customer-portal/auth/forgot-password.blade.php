@php
    $activeTenant = $tenant ?? (app()->bound('current_tenant') ? app('current_tenant') : null);
    $portal = $activeTenant?->portalSetting;
    $brandName = $portal?->brand_name_bn ?: ($portal?->brand_name ?: ($activeTenant?->company_name ?: ($activeTenant?->name ?: config('app.name'))));
    $tagline = $portal?->tagline ?: __('দ্রুতগতির ফাইবার ব্রডব্যান্ড ইন্টারনেট');
    $logoPath = $portal?->portal_logo ?: $portal?->footer_logo;
    $logoUrl = $logoPath
        ? (\Illuminate\Support\Str::startsWith($logoPath, ['http://', 'https://']) ? $logoPath : asset('storage/' . ltrim($logoPath, '/')))
        : null;
    $hasEmailErr = $errors->has('email');
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('পাসওয়ার্ড রিসেট') }} — {{ $brandName }}</title>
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
        .cpa-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .cpa-logo-box {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: #ffffff;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
        }
        .cpa-logo-box img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        .cpa-brand-text { min-width: 0; }
        .cpa-brand-name {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.4;
            padding: 1px 0;
        }
        .cpa-brand-tag {
            margin: 1px 0 0 0;
            font-size: 11.5px;
            color: #bae6fd;
            line-height: 1.4;
        }
        .cpa-body { padding: 22px; }
        .cpa-title-wrap {
            text-align: center;
            margin-bottom: 18px;
        }
        .cpa-icon-badge {
            width: 46px;
            height: 46px;
            margin: 0 auto 10px auto;
            border-radius: 13px;
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            color: #0284c7;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .cpa-title {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.4;
        }
        .cpa-sub {
            margin: 4px 0 0 0;
            font-size: 13px;
            color: #64748b;
            line-height: 1.45;
        }
        .cpa-status {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            padding: 11px 13px;
            margin-bottom: 16px;
            border-radius: 10px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.45;
        }
        .cpa-field { margin-bottom: 16px; }
        .cpa-label {
            display: block;
            font-size: 13.5px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 6px;
            line-height: 1.4;
        }
        .cpa-req { color: #e11d48; margin-left: 2px; }
        .cpa-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .cpa-icon-left {
            position: absolute;
            left: 13px;
            color: #64748b;
            display: flex;
            pointer-events: none;
        }
        .cpa-input {
            width: 100%;
            height: 46px;
            padding: 0 14px 0 40px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            font-family: inherit;
            font-size: 15px;
            outline: none;
            transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }
        .cpa-input:focus {
            background: #ffffff;
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.16);
        }
        .cpa-input.is-invalid {
            border-color: #e11d48;
            background: #fff1f2;
        }
        .cpa-input.is-invalid:focus {
            box-shadow: 0 0 0 3px rgba(225, 29, 72, 0.15);
        }
        .cpa-error {
            margin: 5px 0 0 0;
            font-size: 12px;
            font-weight: 600;
            color: #e11d48;
            line-height: 1.4;
        }
        .cpa-submit {
            width: 100%;
            height: 46px;
            border: 0;
            border-radius: 10px;
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #ffffff;
            font-family: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 10px 20px -8px rgba(2, 132, 199, 0.55);
            transition: opacity 0.15s ease, transform 0.1s ease;
        }
        .cpa-submit:hover { opacity: 0.96; }
        .cpa-submit:active { transform: scale(0.99); }
        .cpa-submit:disabled { opacity: 0.65; cursor: not-allowed; }
        .cpa-spinner {
            display: none;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #ffffff;
            border-radius: 9999px;
            animation: cpa-spin 0.7s linear infinite;
        }
        .cpa-submit.is-loading .cpa-spinner { display: inline-block; }
        @keyframes cpa-spin { to { transform: rotate(360deg); } }
        .cpa-footer {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
        }
        .cpa-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13.5px;
            font-weight: 600;
            color: #0369a1;
            text-decoration: none;
        }
        .cpa-back:hover { text-decoration: underline; }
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
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>
            <h1 class="cpa-title">{{ __('পাসওয়ার্ড ভুলে গেছেন?') }}</h1>
            <p class="cpa-sub">{{ __('রিসেট লিংক পেতে আপনার নিবন্ধিত ইমেইল ঠিকানা লিখুন।') }}</p>
        </div>

        @if(session('status'))
            <div role="status" class="cpa-status">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:2px;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <form id="forgotForm" method="POST" action="{{ route('customer.portal.recovery.send') }}" novalidate>
            @csrf
            <div class="cpa-field">
                <label for="email" class="cpa-label">
                    {{ __('ইমেইল ঠিকানা') }}<span class="cpa-req" aria-hidden="true">*</span>
                </label>
                <div class="cpa-input-wrap">
                    <span class="cpa-icon-left" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    </span>
                    <input id="email"
                           name="email"
                           type="email"
                           value="{{ old('email') }}"
                           maxlength="190"
                           autocomplete="email"
                           placeholder="name@example.com"
                           aria-required="true"
                           aria-invalid="{{ $hasEmailErr ? 'true' : 'false' }}"
                           @if($hasEmailErr) aria-describedby="email_error" @endif
                           class="cpa-input @if($hasEmailErr) is-invalid @endif">
                </div>
                @error('email')
                    <p id="email_error" role="alert" class="cpa-error">{{ $message }}</p>
                @enderror
            </div>

            <div style="margin-bottom:14px;">
                <x-security.captcha-widget context="password_reset" />
            </div>

            <button type="submit" id="forgotSubmitBtn" class="cpa-submit">
                <span class="cpa-spinner" aria-hidden="true"></span>
                <span id="forgotSubmitText">{{ __('রিসেট লিংক পাঠান') }}</span>
            </button>
        </form>

        <div class="cpa-footer">
            <a href="{{ route('customer.portal.login') }}" class="cpa-back">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                <span>{{ __('লগইন পেজে ফিরে যান') }}</span>
            </a>
        </div>
    </div>
</main>
<script>
(function () {
    const form = document.getElementById('forgotForm');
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
        const btn = document.getElementById('forgotSubmitBtn');
        const label = document.getElementById('forgotSubmitText');
        if (btn && !btn.disabled) {
            btn.disabled = true;
            btn.classList.add('is-loading');
        }
        if (label) label.textContent = @js(__('পাঠানো হচ্ছে...'));
    });
})();
</script>
</body>
</html>
