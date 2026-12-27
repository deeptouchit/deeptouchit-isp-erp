<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0b2c52">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="{{ route('customer.portal.manifest') }}">
    @php
        $portal = $tenant->portalSetting ?? null;
        $portalBrand = trim((string) ($portal?->brand_name_bn ?? '')) ?: ($tenant->company_name ?? $tenant->name);
        $portalTagline = trim((string) ($portal?->tagline ?? ''));
        $rawPortalAccent = trim((string) ($portal?->accent_color ?? ''));
        $portalAccent = preg_match('/^#[0-9a-fA-F]{3,8}$/', $rawPortalAccent) ? $rawPortalAccent : '#0b2c52';
        $portalLogoPath = trim((string) ($portal?->portal_logo ?? ''));
        $fallbackTenantLogo = trim((string) ($tenant->logo ?? ''));
        $portalLogoUrl = $portalLogoPath !== ''
            ? asset('storage/' . ltrim($portalLogoPath, '/'))
            : ($fallbackTenantLogo !== '' ? (str_starts_with($fallbackTenantLogo, 'http') ? $fallbackTenantLogo : \Illuminate\Support\Facades\Storage::disk('public')->url($fallbackTenantLogo)) : null);
        $portalFaviconPath = trim((string) ($portal?->favicon ?? ''));
        $portalFaviconUrl = $portalFaviconPath !== '' ? asset('storage/' . ltrim($portalFaviconPath, '/')) : null;
    @endphp
    <title>@yield('title', __('গ্রাহক পোর্টাল')) · {{ $portalBrand }}</title>
    @if($portalFaviconUrl)
        <link rel="icon" href="{{ $portalFaviconUrl }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Da+2:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        *, *::before, *::after {
            -webkit-tap-highlight-color: transparent;
        }
        html {
            scrollbar-gutter: stable;
            scroll-behavior: smooth;
        }
        body {
            margin: 0;
            padding-bottom: env(safe-area-inset-bottom);
            background-color: #eef3f8;
            color: #0f172a;
            font-family: "Baloo Da 2", "Inter", system-ui, -apple-system, sans-serif;
            overscroll-behavior-y: contain;
            -webkit-font-smoothing: antialiased;
        }
        .safe-bottom {
            padding-bottom: max(0.5rem, env(safe-area-inset-bottom));
        }
        .portal-focus:focus-visible {
            outline: 2px solid #0284c7;
            outline-offset: 2px;
        }
        .cp-app-topbar {
            position: sticky;
            top: 0;
            z-index: 30;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 2px 12px -4px rgba(15, 23, 42, 0.08);
        }
        .cp-app-icon-btn {
            position: relative;
            width: 36px;
            height: 36px;
            border-radius: 9999px;
            background: #f0f9ff;
            border: 1px solid #e0f2fe;
            color: #0369a1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.15s ease, transform 0.1s ease;
            user-select: none;
        }
        .cp-app-icon-btn:hover {
            background: #e0f2fe;
        }
        .cp-app-icon-btn:active {
            transform: scale(0.93);
        }
        .cp-notif-badge {
            position: absolute;
            top: -2px;
            right: -2px;
            min-width: 17px;
            height: 17px;
            padding: 0 4px;
            border-radius: 9999px;
            background: #e11d48;
            color: #ffffff;
            font-size: 9.5px;
            font-weight: 800;
            font-family: "Inter", sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 6px rgba(225, 29, 72, 0.4);
            border: 2px solid #ffffff;
        }
        .cp-more-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 8px);
            width: 215px;
            border-radius: 14px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 18px 36px -10px rgba(15, 23, 42, 0.2);
            padding: 6px 0;
            z-index: 50;
            font-size: 13px;
        }
        .cp-more-item {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            padding: 9px 14px;
            color: #1e293b;
            text-decoration: none;
            background: transparent;
            border: 0;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-align: left;
            transition: background-color 0.12s ease, color 0.12s ease;
        }
        .cp-more-item:hover {
            background: #f0f9ff;
            color: #0369a1;
        }
        .cp-more-item.danger {
            color: #e11d48;
        }
        .cp-more-item.danger:hover {
            background: #fff1f2;
            color: #be123c;
        }
        .cp-desktop-nav {
            display: none;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
        }
        .cp-desktop-nav-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 34px;
            padding: 0 12px;
            border-radius: 9px;
            font-size: 12.5px;
            font-weight: 700;
            color: #475569;
            text-decoration: none;
            white-space: nowrap;
            border: 1px solid transparent;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .cp-desktop-nav-link:hover {
            background: #f0f9ff;
            color: #0369a1;
        }
        .cp-desktop-nav-link.active {
            background: #e0f2fe;
            color: #0369a1;
            border-color: #bae6fd;
        }
        .portal-magenta-hero {
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 88% 12%, rgba(56, 189, 248, 0.28), transparent 46%),
                radial-gradient(circle at 12% 85%, rgba(14, 165, 233, 0.18), transparent 50%),
                linear-gradient(145deg, #07192f 0%, #0b2c52 55%, #0e4376 100%);
            border-bottom-left-radius: 26px;
            border-bottom-right-radius: 26px;
            box-shadow: 0 12px 28px -12px rgba(7, 25, 47, 0.42);
        }
        .portal-magenta-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.035) 1px, transparent 1px);
            background-size: 28px 28px;
            pointer-events: none;
        }
        /* Native Mobile 5-Tab Bottom App Bar */
        .cp-bottom-nav {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 40;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-top: 1px solid #e2e8f0;
            box-shadow: 0 -6px 22px -6px rgba(15, 23, 42, 0.12);
            user-select: none;
        }
        .cp-bottom-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            max-width: 640px;
            margin: 0 auto;
        }
        .cp-bottom-tab {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            gap: 3px;
            height: 58px;
            padding-bottom: 6px;
            font-size: 10.5px;
            font-weight: 600;
            color: #64748b;
            text-decoration: none;
            transition: color 0.15s ease, transform 0.1s ease;
        }
        .cp-bottom-tab:active {
            transform: scale(0.92);
        }
        .cp-bottom-tab.active {
            color: #0369a1;
            font-weight: 800;
        }
        .cp-tab-icon-wrap {
            width: 26px;
            height: 26px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            transition: all 0.18s ease;
        }
        .cp-bottom-tab.active .cp-tab-icon-wrap {
            width: 42px;
            height: 42px;
            margin-top: -20px;
            background: linear-gradient(135deg, #0284c7 0%, #0b2c52 100%);
            color: #ffffff;
            box-shadow: 0 8px 18px -4px rgba(2, 132, 199, 0.55);
            border: 4px solid #eef3f8;
        }
        .cp-desktop-footer {
            display: none;
        }
        .cp-main-container {
            max-width: 672px;
            margin: 0 auto;
            padding: 0 12px 92px 12px;
        }
        @media (min-width: 640px) {
            .cp-desktop-nav {
                display: block;
            }
            .cp-bottom-nav {
                display: none;
            }
            .cp-desktop-footer {
                display: block;
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                z-index: 30;
                background: rgba(255, 255, 255, 0.95);
                backdrop-filter: blur(10px);
                border-top: 1px solid #e2e8f0;
            }
            .cp-main-container {
                padding: 0 16px 72px 16px;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    @php
        $unreadCustomerNotifications = 0;
        try {
            $unreadCustomerNotifications = auth('customer')->user()?->unreadNotifications()->count() ?? 0;
        } catch (\Throwable) {
            $unreadCustomerNotifications = 0;
        }
        $navItems = [
            ['হোম', 'home', ['customer.portal.dashboard'], 'customer.portal.dashboard'],
            ['ইন্টারনেট', 'internet', ['customer.portal.package', 'customer.portal.package.*'], 'customer.portal.package'],
            ['বিল', 'billing', ['customer.portal.invoices', 'customer.portal.invoice', 'customer.portal.payments', 'customer.portal.payment', 'customer.portal.payment.*'], 'customer.portal.invoices'],
            ['সাপোর্ট', 'support', ['customer.portal.tickets', 'customer.portal.ticket', 'customer.portal.live-chat', 'customer.portal.faq'], 'customer.portal.tickets'],
            ['অ্যাকাউন্ট', 'account', ['customer.portal.profile', 'customer.portal.password.*', 'customer.portal.about'], 'customer.portal.profile'],
        ];
    @endphp

    <div style="min-height: 100vh;">
        {{-- Sticky Native-Style App Top Bar --}}
        <header class="cp-app-topbar">
            <div style="max-width: 672px; margin: 0 auto; padding: 9px 14px; display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                <a href="{{ route('customer.portal.dashboard') }}" class="portal-focus" style="display: flex; align-items: center; gap: 9px; min-width: 0; text-decoration: none;">
                    @if($portalLogoUrl)
                        <img src="{{ $portalLogoUrl }}"
                             alt="{{ $portalBrand }}"
                             style="height: 36px; width: auto; max-width: 110px; object-fit: contain; flex-shrink: 0; border-radius: 7px;">
                    @else
                        <div style="width: 36px; height: 36px; border-radius: 10px; background: linear-gradient(135deg, #0284c7 0%, #0b2c52 100%); color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 14px; flex-shrink: 0;">
                            <i class="fas fa-wifi" style="font-size: 13px;"></i>
                        </div>
                    @endif
                    <div style="min-width: 0; display: flex; flex-direction: column; justify-content: center;">
                        <span style="font-size: 14.5px; font-weight: 800; color: {{ $portalAccent }}; line-height: 1.38; padding: 1px 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            {{ $portalBrand }}
                        </span>
                        @if($portalTagline !== '')
                            <span style="font-size: 10px; font-weight: 600; color: #64748b; line-height: 1.35; padding: 0 0 1px 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                {{ $portalTagline }}
                            </span>
                        @endif
                    </div>
                </a>

                <div style="display: flex; align-items: center; gap: 6px; flex-shrink: 0;">
                    <a href="{{ route('customer.portal.notifications') }}" aria-label="{{ __('নোটিফিকেশন') }}" class="cp-app-icon-btn portal-focus">
                        <i class="fas fa-bell" style="font-size: 13px;" aria-hidden="true"></i>
                        @if($unreadCustomerNotifications > 0)
                            <span class="cp-notif-badge">{{ min($unreadCustomerNotifications, 99) }}</span>
                        @endif
                    </a>

                    <a href="{{ route('customer.portal.messages') }}" aria-label="{{ __('মেসেজ') }}" class="cp-app-icon-btn portal-focus">
                        <i class="fas fa-comment-dots" style="font-size: 13px;" aria-hidden="true"></i>
                    </a>

                    <div style="position: relative;" id="portal-more-menu-wrap">
                        <button type="button" id="portal-more-menu-btn" aria-expanded="false" aria-controls="portal-more-menu" aria-label="{{ __('আরও অপশন') }}" class="cp-app-icon-btn portal-focus">
                            <i class="fas fa-ellipsis-vertical" style="font-size: 13px;" aria-hidden="true"></i>
                        </button>

                        <div id="portal-more-menu" class="cp-more-menu" style="display: none;">
                            <a href="{{ route('locale.switch', ['lang' => app()->getLocale() === 'bn' ? 'en' : 'bn']) }}" class="cp-more-item" style="justify-content: space-between;">
                                <span style="display: inline-flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-language" style="width: 16px; text-align: center; color: #0284c7;"></i>
                                    <span>{{ __('ভাষা') }}</span>
                                </span>
                                <span style="border-radius: 9999px; background: #e0f2fe; padding: 2px 8px; font-size: 10px; font-weight: 800; color: #0369a1;">
                                    {{ app()->getLocale() === 'bn' ? 'EN' : 'বাংলা' }}
                                </span>
                            </a>
                            <a href="{{ route('customer.portal.profile') }}" class="cp-more-item">
                                <i class="fas fa-user" style="width: 16px; text-align: center; color: #0284c7;"></i>
                                <span>{{ __('প্রোফাইল') }}</span>
                            </a>
                            <a href="{{ route('customer.portal.password.edit') }}" class="cp-more-item">
                                <i class="fas fa-key" style="width: 16px; text-align: center; color: #0284c7;"></i>
                                <span>{{ __('পাসওয়ার্ড পরিবর্তন') }}</span>
                            </a>
                            <a href="{{ route('customer.portal.about') }}" class="cp-more-item">
                                <i class="fas fa-circle-info" style="width: 16px; text-align: center; color: #0284c7;"></i>
                                <span>{{ __('আমাদের সম্পর্কে') }}</span>
                            </a>
                            <div style="height: 1px; background: #f1f5f9; margin: 5px 0;"></div>
                            <form method="POST" action="{{ route('customer.portal.logout') }}" style="margin: 0;">
                                @csrf
                                <button type="submit" class="cp-more-item danger">
                                    <i class="fas fa-arrow-right-from-bracket" style="width: 16px; text-align: center;"></i>
                                    <span>{{ __('লগআউট') }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- Desktop Navigation Strip --}}
        <nav aria-label="{{ __('Customer portal navigation') }}" class="cp-desktop-nav">
            <div style="max-width: 672px; margin: 0 auto; padding: 7px 14px; display: flex; align-items: center; justify-content: space-between; gap: 6px; overflow-x: auto;">
                @foreach($navItems as [$label, $icon, $patterns, $routeName])
                    @php($isActive = request()->routeIs(...$patterns))
                    <a href="{{ route($routeName) }}" class="cp-desktop-nav-link {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif>
                        @switch($icon)
                            @case('home') <i class="fas fa-house" style="font-size: 12px;"></i> @break
                            @case('internet') <i class="fas fa-wifi" style="font-size: 12px;"></i> @break
                            @case('billing') <i class="fas fa-file-invoice" style="font-size: 12px;"></i> @break
                            @case('support') <i class="fas fa-headset" style="font-size: 12px;"></i> @break
                            @case('account') <i class="fas fa-circle-user" style="font-size: 12px;"></i> @break
                        @endswitch
                        <span>{{ $label }}</span>
                    </a>
                @endforeach
            </div>
        </nav>

        @hasSection('hero')
            <div class="portal-magenta-hero" style="color: #ffffff;">
                <div style="position: relative; z-index: 1; max-width: 672px; margin: 0 auto; padding: 14px 16px 36px 16px;">
                    @yield('hero')
                </div>
            </div>
        @endif

        {{-- Main Content --}}
        <main id="portal-content" tabindex="-1" class="cp-main-container" style="@hasSection('hero') margin-top: -24px; position: relative; z-index: 10; @else padding-top: 14px; @endif">
            @if(session('success'))
                <div role="status" style="margin-bottom: 12px; border-radius: 12px; border: 1px solid #a7f3d0; background: #ecfdf5; padding: 10px 13px; font-size: 12.5px; font-weight: 600; color: #065f46; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-circle-check" style="color: #059669;"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div role="alert" style="margin-bottom: 12px; border-radius: 12px; border: 1px solid #fecdd3; background: #fff1f2; padding: 10px 13px; font-size: 12.5px; font-weight: 600; color: #9f1239; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-circle-exclamation" style="color: #e11d48;"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @if($errors->any())
                <div role="alert" tabindex="-1" style="margin-bottom: 12px; border-radius: 12px; border: 1px solid #fecdd3; background: #fff1f2; padding: 10px 13px; font-size: 12px; color: #9f1239;">
                    <p style="margin: 0; font-weight: 700;">{{ __('দয়া করে নিচের তথ্যগুলো যাচাই করুন।') }}</p>
                    <ul style="margin: 4px 0 0 0; padding-left: 18px;">
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>

        <footer class="cp-desktop-footer">
            <div style="max-width: 672px; margin: 0 auto; padding: 9px 16px; display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: 11px; color: #64748b;">
                <span>&copy; {{ date('Y') }} {{ $portalBrand }}</span>
                <span style="font-family: monospace; color: #94a3b8;">{{ __('সুরক্ষিত গ্রাহক পোর্টাল') }}</span>
            </div>
        </footer>
    </div>

    {{-- Mobile Native 5-Tab Bottom App Navigation --}}
    <nav aria-label="{{ __('Customer portal navigation') }}" class="cp-bottom-nav safe-bottom">
        <div class="cp-bottom-grid">
            @foreach($navItems as [$label, $icon, $patterns, $routeName])
                @php($isActive = request()->routeIs(...$patterns))
                <a href="{{ route($routeName) }}" class="cp-bottom-tab portal-focus {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif>
                    <span class="cp-tab-icon-wrap">
                        @switch($icon)
                            @case('home')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="{{ $isActive ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="{{ $isActive ? '1.6' : '2' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V19a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9.5"/></svg>
                                @break
                            @case('internet')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 8.82a15 15 0 0 1 20 0"/><path d="M5 12.86a10 10 0 0 1 14 0"/><path d="M8.5 16.43a5 5 0 0 1 7 0"/><circle cx="12" cy="20" r="1.3" fill="currentColor" stroke="none"/></svg>
                                @break
                            @case('billing')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 3h16v18l-3-2-2.5 2-2.5-2-2.5 2-2.5-2-3 2V3Z"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/></svg>
                                @break
                            @case('support')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 14v-3a9 9 0 0 1 18 0v3"/><path d="M21 15a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3Z"/><path d="M3 15a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3Z"/><path d="M18 17v1a3 3 0 0 1-3 3h-3"/></svg>
                                @break
                            @case('account')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="9.5" r="2.75"/><path d="M7 18.2a5.5 5.5 0 0 1 10 0"/></svg>
                                @break
                        @endswitch
                    </span>
                    <span style="max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $label }}</span>
                </a>
            @endforeach
        </div>
    </nav>

    @stack('scripts')
    <script>
        (function () {
            const wrap = document.getElementById('portal-more-menu-wrap');
            const btn = document.getElementById('portal-more-menu-btn');
            const menu = document.getElementById('portal-more-menu');
            if (!wrap || !btn || !menu) return;

            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const isHidden = menu.style.display === 'none';
                menu.style.display = isHidden ? 'block' : 'none';
                btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            });

            document.addEventListener('click', (e) => {
                if (!wrap.contains(e.target) && menu.style.display !== 'none') {
                    menu.style.display = 'none';
                    btn.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && menu.style.display !== 'none') {
                    menu.style.display = 'none';
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
        })();
    </script>
    <script>
        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || form.dataset.loading === 'true' || form.dataset.noGlobalLoading === 'true') return;
            form.dataset.loading = 'true';
            form.setAttribute('aria-busy', 'true');
            form.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => {
                button.disabled = true;
                button.style.opacity = '0.7';
            });
        });
    </script>
    <script>if ('serviceWorker' in navigator) { window.addEventListener('load', () => navigator.serviceWorker.register('/customer-portal-sw.js', { scope: '/customer/' }).catch(() => {})); }</script>
</body>
</html>
