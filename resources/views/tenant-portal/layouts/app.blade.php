<!doctype html>
@php
    $portal = $portal ?? (isset($tenant) ? ($tenant->portalSetting ?? null) : null);
    $brandName = $brandName ?? (isset($tenant) ? ($tenant->company_name ?: $tenant->name) : config('app.name'));
    $displayBrandBn = $displayBrandBn ?? (trim((string) ($portal?->brand_name_bn ?? '')) ?: $brandName);
    $portalLogoPath = trim((string) ($portal?->portal_logo ?? ''));
    $footerLogoPath = trim((string) ($portal?->footer_logo ?? ''));
    $faviconPath = trim((string) ($portal?->favicon ?? ''));
    $logoUrl = $logoUrl ?? ($portalLogoPath !== '' ? asset('storage/' . ltrim($portalLogoPath, '/')) : asset('images/tenant-portal/bnlogo.png'));
    $footerLogoUrl = $footerLogoUrl ?? ($footerLogoPath !== '' ? asset('storage/' . ltrim($footerLogoPath, '/')) : $logoUrl);
    $faviconUrl = $faviconUrl ?? ($faviconPath !== '' ? asset('storage/' . ltrim($faviconPath, '/')) : null);
    $portalPhone = $portalPhone ?? trim((string) ($portal?->portal_phone ?: ($tenant->phone ?? '')));
    $portalEmail = $portalEmail ?? trim((string) ($portal?->portal_email ?: ($tenant->email ?? '')));
    $portalAddress = $portalAddress ?? trim((string) ($portal?->portal_address ?: ($tenant->address ?? '')));
@endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Da+2:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>@yield('title', ($portal?->meta_title ?: $displayBrandBn))</title>
    @if(!empty($portal?->meta_description))
        <meta name="description" content="{{ $portal->meta_description }}">
    @endif
    @if(!empty($faviconUrl))
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    <style>
        .mob-nav-drawer {
            background: #ffffff;
            border-top: 1px solid #f1f5f9;
            box-shadow: 0 12px 24px -8px rgba(15, 23, 42, 0.12);
            padding: 12px;
        }
        .mob-nav-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .mob-nav-link {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 9px 10px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            text-decoration: none;
            white-space: nowrap;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }
        .mob-nav-link:hover {
            background: #fffbeb;
            border-color: #fde68a;
            color: #0f172a;
        }
        .mob-nav-link.active {
            background: #fff8e1;
            border-color: #fdbc1f;
            color: #0f172a;
        }
        .mob-nav-link.span-2 {
            grid-column: span 2 / span 2;
        }
        .mob-nav-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #f1f5f9;
        }
        .mob-btn-outline,
        .mob-btn-solid {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 9px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }
        .mob-btn-outline {
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #fdbc1f;
        }
        .mob-btn-solid {
            background: #fdbc1f;
            color: #1a1a1a;
            border: 1px solid #fdbc1f;
            box-shadow: 0 4px 12px rgba(253, 188, 31, 0.35);
        }
        .hdr-login-btn-desktop {
            display: none;
        }
        @media (min-width: 1024px) {
            .hdr-login-btn-desktop {
                display: inline-flex;
            }
        }

        /* Speed Finder (#speed-matcher) */
        .sf-section {
            position: relative;
            overflow: hidden;
            padding: 56px 16px 64px 16px;
            border-top: 1px solid #fef3c7;
            background: linear-gradient(180deg, #ffffff 0%, #fffdf8 50%, #ffffff 100%);
        }
        .sf-header {
            text-align: center;
            max-width: 560px;
            margin: 0 auto 32px auto;
        }
        .sf-badge {
            display: inline-flex;
            align-items: center;
            padding: 5px 14px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.6px;
            color: #b45309;
            background: rgba(253, 188, 31, 0.14);
            border: 1px solid rgba(253, 188, 31, 0.35);
            margin-bottom: 12px;
        }
        .sf-title {
            font-size: 30px;
            font-weight: 800;
            line-height: 1.2;
            color: #1a1a1a;
            margin: 0 0 8px 0;
        }
        .sf-subtitle {
            font-size: 14px;
            line-height: 1.6;
            color: #525252;
            margin: 0 auto;
            max-width: 460px;
        }
        .sf-card {
            position: relative;
            z-index: 2;
            max-width: 896px;
            margin: 0 auto;
            padding: 20px;
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(226, 232, 240, 0.85);
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.14);
            display: flex;
            flex-direction: column;
            gap: 24px;
            box-sizing: border-box;
        }
        @media (min-width: 640px) {
            .sf-card {
                padding: 28px;
                border-radius: 32px;
            }
        }
        .sf-step-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 16px;
            font-weight: 800;
            color: #1a1a1a;
            margin: 0 0 10px 0;
        }
        .sf-step-title svg {
            width: 17px;
            height: 17px;
            color: #fdbc1f;
            flex-shrink: 0;
        }
        .sf-devices-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
        }
        @media (min-width: 640px) {
            .sf-devices-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        .sf-device-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 12px 10px;
            border-radius: 14px;
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            color: #525252;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: center;
        }
        .sf-device-btn:hover {
            background: #f8fafc;
            border-color: #fde68a;
        }
        .sf-device-btn.active {
            background: #fdbc1f;
            border-color: #fdbc1f;
            color: #1a1a1a;
            transform: scale(1.02);
            box-shadow: 0 6px 14px -2px rgba(253, 188, 31, 0.35);
        }
        .sf-device-label {
            font-size: 13px;
            font-weight: 800;
            line-height: 1.2;
        }
        .sf-device-sub {
            font-size: 10px;
            font-weight: 700;
            margin-top: 4px;
            opacity: 0.8;
        }
        .sf-bottom-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            align-items: start;
        }
        @media (min-width: 900px) {
            .sf-bottom-grid {
                grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
                gap: 24px;
            }
        }
        .sf-activities-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
        }
        @media (min-width: 480px) {
            .sf-activities-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .sf-activity-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 12px;
            border-radius: 14px;
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            color: #525252;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: left;
        }
        .sf-activity-btn:hover {
            background: #f8fafc;
            border-color: #fde68a;
        }
        .sf-activity-btn.active {
            background: rgba(253, 188, 31, 0.12);
            border-color: #fdbc1f;
            color: #1a1a1a;
        }
        .sf-activity-icon {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            background: #f1f5f9;
            color: #525252;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .sf-activity-btn.active .sf-activity-icon {
            background: rgba(253, 188, 31, 0.24);
            color: #d97706;
        }
        .sf-result-card {
            position: relative;
            overflow: hidden;
            padding: 20px;
            border-radius: 16px;
            background: linear-gradient(135deg, rgba(253, 188, 31, 0.14) 0%, rgba(253, 188, 31, 0.04) 55%, rgba(249, 115, 22, 0.06) 100%);
            border: 1px solid rgba(253, 188, 31, 0.35);
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
            box-sizing: border-box;
        }
        .sf-match-badge {
            position: absolute;
            top: 0;
            right: 0;
            padding: 3px 10px;
            border-radius: 0 0 0 14px;
            background: #fdbc1f;
            color: #1a1a1a;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.3px;
        }
        .sf-result-head {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 8px;
        }
        .sf-ring-wrap {
            position: relative;
            width: 48px;
            height: 48px;
            flex-shrink: 0;
        }
        .sf-ring-wrap > svg {
            width: 48px;
            height: 48px;
            transform: rotate(-90deg);
        }
        .sf-ring-progress {
            transition: stroke-dashoffset 0.5s ease-out;
        }
        .sf-ring-icon {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #f59e0b;
        }
        .sf-ring-icon svg {
            width: 15px;
            height: 15px;
            transform: none;
        }
        .sf-rec-label {
            font-size: 10px;
            font-weight: 800;
            color: #d97706;
            letter-spacing: 0.5px;
        }
        .sf-rec-speed {
            font-size: 24px;
            font-weight: 900;
            line-height: 1.15;
            color: #1a1a1a;
            margin: 0;
        }
        .sf-rec-desc {
            font-size: 12px;
            color: #525252;
            margin: 0 0 10px 0;
            font-weight: 600;
        }
        .sf-price-box {
            display: flex;
            align-items: baseline;
            gap: 6px;
            padding: 8px 12px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.72);
            border: 1px solid rgba(226, 232, 240, 0.7);
            margin-bottom: 12px;
        }
        .sf-price-label {
            font-size: 12px;
            color: #525252;
            font-weight: 500;
        }
        .sf-price-val {
            font-size: 22px;
            font-weight: 900;
            color: #1a1a1a;
        }
        .sf-price-unit {
            font-size: 11px;
            color: #525252;
        }
        .sf-bullets {
            list-style: none;
            padding: 0;
            margin: 0 0 14px 0;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .sf-bullets li {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
        }
        .sf-bullet-check {
            width: 15px;
            height: 15px;
            border-radius: 9999px;
            background: rgba(253, 188, 31, 0.22);
            color: #d97706;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 9px;
            font-weight: 800;
            flex-shrink: 0;
        }
        .sf-cta {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
            height: 38px;
            border-radius: 12px;
            background: #fdbc1f;
            color: #1a1a1a;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(253, 188, 31, 0.35);
            transition: background-color 0.15s ease, transform 0.15s ease;
        }
        .sf-cta:hover {
            background: #f5b012;
            transform: translateY(-1px);
        }
        .sf-disclaimer {
            max-width: 896px;
            margin: 18px auto 0 auto;
            padding: 12px 16px;
            border-radius: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 12px;
            color: #525252;
            text-align: center;
            line-height: 1.5;
        }
        @media (max-width: 639px) {
            .sf-section { padding: 40px 12px 48px 12px; }
            .sf-title { font-size: 24px; }
        }
    </style>
</head>
<body class="public-payment-page min-h-screen bg-slate-50 text-slate-800 antialiased flex flex-col font-sans">
    @include('tenant-portal.partials.header')

    @yield('content')

    @include('tenant-portal.partials.footer')

    @stack('scripts')
</body>
</html>
