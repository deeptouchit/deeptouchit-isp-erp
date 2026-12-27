@php
    $portal = $tenant->portalSetting ?? null;
    $brandNameEn = trim((string) ($tenant->company_name ?: $tenant->name));
    $brandName = trim((string) ($portal?->brand_name_bn ?? '')) ?: $brandNameEn;
    $tagline = trim((string) ($portal?->tagline ?? '')) ?: __('দ্রুতগতির ফাইবার ব্রডব্যান্ড ও নির্ভরযোগ্য ইন্টারনেট সেবা');
    $portalLogoPath = trim((string) ($portal?->portal_logo ?? ''));
    $fallbackLogoPath = trim((string) ($tenant->logo ?? $tenant->logo_path ?? $tenant->company_logo ?? ''));
    $logoUrl = $portalLogoPath !== ''
        ? asset('storage/' . ltrim($portalLogoPath, '/'))
        : ($fallbackLogoPath !== '' ? asset('storage/' . ltrim($fallbackLogoPath, '/')) : null);
    $faviconPath = trim((string) ($portal?->favicon ?? ''));
    $faviconUrl = $faviconPath !== '' ? asset('storage/' . ltrim($faviconPath, '/')) : null;
    $rawAccent = trim((string) ($portal?->accent_color ?? ''));
    $accentColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', $rawAccent) ? $rawAccent : '#0284c7';
    $supportPhone = trim((string) ($portal?->portal_phone ?: ($tenant->phone ?? '')));
    $supportEmail = trim((string) ($portal?->portal_email ?: ($tenant->email ?? '')));
    $portalHomeUrl = url('/');
    $onlinePayUrl = url('/payment/online');
    $initialChar = mb_substr($brandName, 0, 1, 'UTF-8');
    $hasIdentifierErr = $errors->has('login_identifier');
    $hasPasswordErr = $errors->has('password');
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('গ্রাহক পোর্টাল লগইন') }} - {{ $brandName }}</title>
    @if($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Da+2:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            font-family: "Baloo Da 2", "Inter", system-ui, -apple-system, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
        }
        .cp-auth-page {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
            background:
                radial-gradient(circle at 12% 18%, rgba(2, 132, 199, 0.10), transparent 42%),
                radial-gradient(circle at 88% 82%, rgba(15, 23, 42, 0.08), transparent 45%),
                linear-gradient(135deg, #f8fafc 0%, #eef2f7 100%);
        }
        .cp-auth-shell {
            width: 100%;
            max-width: 960px;
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 20px 50px -18px rgba(15, 23, 42, 0.18), 0 4px 14px -4px rgba(15, 23, 42, 0.06);
            overflow: hidden;
            display: grid;
            grid-template-columns: 44% 56%;
        }

        /* Left Brand Panel */
        .cp-brand-panel {
            position: relative;
            background: linear-gradient(155deg, #07192f 0%, #0b2c52 55%, #0e4376 100%);
            color: #ffffff;
            padding: 36px 32px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }
        .cp-brand-panel::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.04) 1px, transparent 1px);
            background-size: 32px 32px;
            pointer-events: none;
        }
        .cp-brand-panel::after {
            content: "";
            position: absolute;
            width: 260px;
            height: 260px;
            border-radius: 9999px;
            right: -90px;
            bottom: -90px;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.25), transparent 70%);
            pointer-events: none;
        }
        .cp-brand-top, .cp-brand-features, .cp-brand-footer {
            position: relative;
            z-index: 1;
        }
        .cp-logo-box {
            width: 58px;
            height: 58px;
            border-radius: 14px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 6px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.22);
            margin-bottom: 18px;
            flex-shrink: 0;
        }
        .cp-logo-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .cp-logo-fallback {
            font-size: 24px;
            font-weight: 800;
            color: {{ $accentColor }};
            line-height: 1;
        }
        .cp-brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #bae6fd;
            background: rgba(56, 189, 248, 0.14);
            border: 1px solid rgba(125, 211, 252, 0.28);
            padding: 3px 10px;
            border-radius: 9999px;
            margin-bottom: 10px;
        }
        .cp-brand-dot {
            width: 6px;
            height: 6px;
            border-radius: 9999px;
            background: #38bdf8;
        }
        .cp-brand-name {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            line-height: 1.35;
            color: #ffffff;
        }
        .cp-brand-tagline {
            margin: 6px 0 0 0;
            font-size: 13.5px;
            line-height: 1.5;
            color: #cbd5e1;
        }
        .cp-brand-features {
            list-style: none;
            margin: 28px 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 13px;
        }
        .cp-feature-item {
            display: flex;
            align-items: center;
            gap: 11px;
            font-size: 13.5px;
            color: #e2e8f0;
            line-height: 1.4;
        }
        .cp-feature-icon {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            background: rgba(56, 189, 248, 0.16);
            border: 1px solid rgba(125, 211, 252, 0.22);
            color: #7dd3fc;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .cp-brand-footer {
            padding-top: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 12.5px;
            color: #cbd5e1;
        }
        .cp-support-link {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: #ffffff;
            text-decoration: none;
            font-weight: 600;
            font-family: "Inter", "Baloo Da 2", sans-serif;
            transition: color 0.15s ease;
        }
        .cp-support-link:hover {
            color: #7dd3fc;
        }

        /* Right Form Panel */
        .cp-form-panel {
            padding: 40px 38px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: #ffffff;
        }
        .cp-form-header {
            margin-bottom: 24px;
        }
        .cp-form-title {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.35;
        }
        .cp-form-subtitle {
            margin: 4px 0 0 0;
            font-size: 13.5px;
            color: #64748b;
            line-height: 1.5;
        }
        .cp-alert-status {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            padding: 10px 12px;
            margin-bottom: 18px;
            border-radius: 10px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 13px;
            line-height: 1.45;
            font-weight: 600;
        }
        .cp-field {
            margin-bottom: 16px;
        }
        .cp-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 6px;
            line-height: 1.3;
        }
        .cp-req {
            color: #e11d48;
            margin-left: 2px;
        }
        .cp-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .cp-input-icon {
            position: absolute;
            left: 12px;
            color: #64748b;
            display: flex;
            align-items: center;
            pointer-events: none;
        }
        .cp-input {
            width: 100%;
            height: 44px;
            padding: 0 14px 0 40px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            font-size: 14.5px;
            font-family: "Inter", "Baloo Da 2", sans-serif;
            transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }
        .cp-input.has-toggle {
            padding-right: 44px;
        }
        .cp-input::placeholder {
            color: #94a3b8;
            font-family: "Baloo Da 2", "Inter", sans-serif;
            font-size: 13.5px;
        }
        .cp-input:focus {
            outline: none;
            background: #ffffff;
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.16);
        }
        .cp-input.is-invalid {
            border-color: #e11d48;
            background: #fff1f2;
        }
        .cp-input.is-invalid:focus {
            border-color: #e11d48;
            box-shadow: 0 0 0 3px rgba(225, 29, 72, 0.14);
        }
        .cp-pw-toggle {
            position: absolute;
            right: 6px;
            width: 34px;
            height: 34px;
            border: 0;
            background: transparent;
            color: #64748b;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: color 0.15s ease, background-color 0.15s ease;
        }
        .cp-pw-toggle:hover {
            color: #0f172a;
            background: #e2e8f0;
        }
        .cp-error-msg {
            margin: 5px 0 0 0;
            font-size: 12px;
            font-weight: 600;
            color: #e11d48;
            line-height: 1.4;
        }
        .cp-options-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin: 6px 0 20px 0;
            font-size: 13px;
        }
        .cp-remember {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: #334155;
            font-weight: 600;
            cursor: pointer;
            user-select: none;
        }
        .cp-remember input {
            width: 16px;
            height: 16px;
            accent-color: #0284c7;
            cursor: pointer;
        }
        .cp-forgot-link {
            color: #0369a1;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: color 0.15s ease;
        }
        .cp-forgot-link:hover {
            color: #075985;
            text-decoration: underline;
        }
        .cp-submit-btn {
            width: 100%;
            height: 46px;
            border: 0;
            border-radius: 10px;
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #ffffff;
            font-size: 15.5px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 8px 18px -6px rgba(2, 132, 199, 0.55);
            transition: transform 0.12s ease, box-shadow 0.15s ease, opacity 0.15s ease;
        }
        .cp-submit-btn:hover {
            box-shadow: 0 10px 22px -6px rgba(2, 132, 199, 0.65);
            transform: translateY(-1px);
        }
        .cp-submit-btn:active {
            transform: translateY(0);
        }
        .cp-submit-btn:disabled {
            opacity: 0.72;
            cursor: not-allowed;
            transform: none;
        }
        .cp-divider {
            height: 1px;
            background: #e2e8f0;
            margin: 22px 0 16px 0;
        }
        .cp-quick-links {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .cp-quick-link {
            height: 38px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #334155;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            white-space: nowrap;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }
        .cp-quick-link:hover {
            background: #f0f9ff;
            border-color: #bae6fd;
            color: #0369a1;
        }
        .cp-mobile-support {
            display: none;
        }
        .cp-page-footer {
            margin-top: 14px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
            line-height: 1.5;
        }
        .cp-spinner {
            display: none;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #ffffff;
            border-radius: 9999px;
            animation: cp-spin 0.7s linear infinite;
        }
        .cp-submit-btn.is-loading .cp-spinner {
            display: inline-block;
        }
        @keyframes cp-spin {
            to { transform: rotate(360deg); }
        }

        /* Responsive Mobile & Tablet */
        @media (max-width: 860px) {
            .cp-auth-page {
                padding: 14px 12px 24px 12px;
                justify-content: flex-start;
            }
            .cp-auth-shell {
                max-width: 440px;
                grid-template-columns: 1fr;
                border-radius: 14px;
                margin-top: 8px;
            }
            .cp-brand-panel {
                padding: 20px 20px 18px 20px;
            }
            .cp-brand-top {
                display: flex;
                align-items: center;
                gap: 12px;
            }
            .cp-logo-box {
                width: 48px;
                height: 48px;
                border-radius: 12px;
                margin-bottom: 0;
                padding: 5px;
            }
            .cp-brand-badge {
                margin-bottom: 3px;
                font-size: 10px;
                padding: 2px 8px;
            }
            .cp-brand-name {
                font-size: 18px;
                line-height: 1.3;
            }
            .cp-brand-tagline {
                font-size: 12px;
                margin-top: 2px;
            }
            .cp-brand-features,
            .cp-brand-footer {
                display: none;
            }
            .cp-form-panel {
                padding: 22px 20px 20px 20px;
            }
            .cp-form-header {
                margin-bottom: 18px;
            }
            .cp-form-title {
                font-size: 20px;
            }
            .cp-form-subtitle {
                font-size: 12.5px;
            }
            .cp-input {
                font-size: 16px;
                height: 44px;
            }
            .cp-mobile-support {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                margin-top: 14px;
                padding-top: 12px;
                border-top: 1px dashed #e2e8f0;
                font-size: 12.5px;
                color: #475569;
            }
            .cp-mobile-support a {
                color: #0369a1;
                font-weight: 700;
                text-decoration: none;
                font-family: "Inter", "Baloo Da 2", sans-serif;
            }
        }
        @media (max-width: 380px) {
            .cp-quick-links {
                grid-template-columns: 1fr;
            }
            .cp-options-row {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
<div class="cp-auth-page">
    <main class="cp-auth-shell" aria-labelledby="login-heading">
        {{-- Brand Panel --}}
        <section class="cp-brand-panel" aria-label="{{ $brandName }}">
            <div class="cp-brand-top">
                <div class="cp-logo-box">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $brandName }}">
                    @else
                        <span class="cp-logo-fallback">{{ $initialChar }}</span>
                    @endif
                </div>
                <div style="min-width: 0;">
                    <span class="cp-brand-badge">
                        <span class="cp-brand-dot" aria-hidden="true"></span>
                        {{ __('Customer Portal') }}
                    </span>
                    <h2 class="cp-brand-name">{{ $brandName }}</h2>
                    <p class="cp-brand-tagline">{{ $tagline }}</p>
                </div>
            </div>

            <ul class="cp-brand-features">
                <li class="cp-feature-item">
                    <span class="cp-feature-icon" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    </span>
                    <span>{{ __('মাসিক বিল, ইনভয়েস ও পেমেন্ট হিস্ট্রি দেখুন') }}</span>
                </li>
                <li class="cp-feature-item">
                    <span class="cp-feature-icon" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                    </span>
                    <span>{{ __('bKash, Nagad, Rocket ও কার্ডে তাৎক্ষণিক পেমেন্ট') }}</span>
                </li>
                <li class="cp-feature-item">
                    <span class="cp-feature-icon" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
                    </span>
                    <span>{{ __('সংযোগ স্ট্যাটাস, প্যাকেজ ও মেয়াদ রিয়েল-টাইমে জানুন') }}</span>
                </li>
                <li class="cp-feature-item">
                    <span class="cp-feature-icon" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </span>
                    <span>{{ __('যেকোনো সমস্যায় সরাসরি সাপোর্ট টিকিট করুন') }}</span>
                </li>
            </ul>

            @if($supportPhone !== '' || $supportEmail !== '')
                <div class="cp-brand-footer">
                    <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8;">{{ __('সহায়তা প্রয়োজন?') }}</span>
                    @if($supportPhone !== '')
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $supportPhone) }}" class="cp-support-link">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            <span>{{ $supportPhone }}</span>
                        </a>
                    @endif
                    @if($supportEmail !== '')
                        <a href="mailto:{{ $supportEmail }}" class="cp-support-link" style="font-weight: 500; color: #e2e8f0; font-size: 12px;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                            <span>{{ $supportEmail }}</span>
                        </a>
                    @endif
                </div>
            @endif
        </section>

        {{-- Login Form Panel --}}
        <section class="cp-form-panel">
            <div class="cp-form-header">
                <h1 id="login-heading" class="cp-form-title">{{ __('গ্রাহক পোর্টাল লগইন') }}</h1>
                <p class="cp-form-subtitle">{{ __('আপনার কাস্টমার আইডি বা ইমেইল এবং পাসওয়ার্ড দিয়ে লগইন করুন।') }}</p>
            </div>

            @if(session('status'))
                <div role="status" class="cp-alert-status">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0; margin-top: 1px;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <form id="customerLoginForm" method="POST" action="{{ route('customer.portal.clean.login.submit', ['tenant' => $tenant->slug]) }}" novalidate>
                @csrf

                <div class="cp-field">
                    <label for="login_identifier" class="cp-label">
                        {{ __('কাস্টমার আইডি অথবা ইমেইল') }}<span class="cp-req" aria-hidden="true">*</span>
                    </label>
                    <div class="cp-input-wrap">
                        <span class="cp-input-icon" aria-hidden="true">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </span>
                        <input
                            id="login_identifier"
                            name="login_identifier"
                            type="text"
                            value="{{ old('login_identifier') }}"
                            required
                            aria-required="true"
                            autocomplete="username"
                            placeholder="{{ __('উদাঃ CID-1001 বা email@example.com') }}"
                            aria-invalid="{{ $hasIdentifierErr ? 'true' : 'false' }}"
                            @if($hasIdentifierErr) aria-describedby="login_identifier_error" @endif
                            class="cp-input @if($hasIdentifierErr) is-invalid @endif"
                        >
                    </div>
                    @error('login_identifier')
                        <p id="login_identifier_error" role="alert" class="cp-error-msg">{{ $message }}</p>
                    @enderror
                </div>

                <div class="cp-field">
                    <label for="password" class="cp-label">
                        {{ __('পোর্টাল পাসওয়ার্ড') }}<span class="cp-req" aria-hidden="true">*</span>
                    </label>
                    <div class="cp-input-wrap">
                        <span class="cp-input-icon" aria-hidden="true">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </span>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            aria-required="true"
                            autocomplete="current-password"
                            placeholder="{{ __('আপনার পাসওয়ার্ড লিখুন') }}"
                            aria-invalid="{{ $hasPasswordErr ? 'true' : 'false' }}"
                            @if($hasPasswordErr) aria-describedby="password_error" @endif
                            class="cp-input has-toggle @if($hasPasswordErr) is-invalid @endif"
                        >
                        <button type="button" id="togglePasswordBtn" class="cp-pw-toggle" aria-label="{{ __('পাসওয়ার্ড দেখুন') }}" aria-pressed="false">
                            <svg id="eyeOpenIcon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg id="eyeClosedIcon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                    @error('password')
                        <p id="password_error" role="alert" class="cp-error-msg">{{ $message }}</p>
                    @enderror
                </div>

                <div class="cp-options-row">
                    <label class="cp-remember">
                        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                        <span>{{ __('লগইন মনে রাখুন') }}</span>
                    </label>
                    <a href="{{ route('customer.portal.clean.recovery.request', ['tenant' => $tenant->slug]) }}" class="cp-forgot-link">
                        {{ __('পাসওয়ার্ড ভুলে গেছেন?') }}
                    </a>
                </div>

                <button type="submit" id="loginSubmitBtn" class="cp-submit-btn">
                    <span class="cp-spinner" aria-hidden="true"></span>
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="cp-btn-icon"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                    <span id="loginSubmitLabel">{{ __('লগইন করুন') }}</span>
                </button>
            </form>

            <div class="cp-divider"></div>

            <div class="cp-quick-links">
                <a href="{{ $onlinePayUrl }}" class="cp-quick-link">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                    <span>{{ __('অনলাইন বিল পেমেন্ট') }}</span>
                </a>
                <a href="{{ $portalHomeUrl }}" class="cp-quick-link">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <span>{{ __('হোম পেজে ফিরুন') }}</span>
                </a>
            </div>

            @if($supportPhone !== '')
                <div class="cp-mobile-support">
                    <span>{{ __('হেল্পলাইন:') }}</span>
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $supportPhone) }}">{{ $supportPhone }}</a>
                </div>
            @endif
        </section>
    </main>

    <footer class="cp-page-footer">
        &copy; {{ date('Y') }} {{ $brandName }} — {{ __('সুরক্ষিত গ্রাহক পোর্টাল') }}
    </footer>
</div>

<script>
(function () {
    const form = document.getElementById('customerLoginForm');
    const pwInput = document.getElementById('password');
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const eyeOpen = document.getElementById('eyeOpenIcon');
    const eyeClosed = document.getElementById('eyeClosedIcon');
    const submitBtn = document.getElementById('loginSubmitBtn');
    const submitLabel = document.getElementById('loginSubmitLabel');

    if (toggleBtn && pwInput) {
        toggleBtn.addEventListener('click', function () {
            const isPassword = pwInput.getAttribute('type') === 'password';
            pwInput.setAttribute('type', isPassword ? 'text' : 'password');
            toggleBtn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
            toggleBtn.setAttribute('aria-label', isPassword ? @js(__('পাসওয়ার্ড লুকান')) : @js(__('পাসওয়ার্ড দেখুন')));
            if (eyeOpen && eyeClosed) {
                eyeOpen.style.display = isPassword ? 'none' : '';
                eyeClosed.style.display = isPassword ? '' : 'none';
            }
        });
    }

    if (form) {
        const firstInvalid = form.querySelector('.is-invalid');
        if (firstInvalid) {
            firstInvalid.focus();
        }

        form.querySelectorAll('.cp-input').forEach(function (input) {
            input.addEventListener('input', function () {
                if (input.classList.contains('is-invalid')) {
                    input.classList.remove('is-invalid');
                    input.setAttribute('aria-invalid', 'false');
                    const errId = input.getAttribute('aria-describedby');
                    if (errId) {
                        const errEl = document.getElementById(errId);
                        if (errEl) {
                            errEl.remove();
                        }
                        input.removeAttribute('aria-describedby');
                    }
                }
            });
        });

        form.addEventListener('submit', function () {
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('is-loading');
                const icon = submitBtn.querySelector('.cp-btn-icon');
                if (icon) {
                    icon.style.display = 'none';
                }
            }
            if (submitLabel) {
                submitLabel.textContent = @js(__('লগইন হচ্ছে...'));
            }
        });
    }
})();
</script>
</body>
</html>
