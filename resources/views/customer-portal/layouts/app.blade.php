<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#d80e6e">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="{{ route('customer.portal.manifest') }}">
    @php
        $portal = $tenant->portalSetting ?? null;
        $portalBrand = trim((string) ($portal?->brand_name_bn ?? '')) ?: ($tenant->company_name ?? $tenant->name);
        $portalTagline = trim((string) ($portal?->tagline ?? ''));
        $rawPortalAccent = trim((string) ($portal?->accent_color ?? ''));
        $portalAccent = preg_match('/^#[0-9a-fA-F]{3,8}$/', $rawPortalAccent) ? $rawPortalAccent : '#0f172a';
        $portalLogoPath = trim((string) ($portal?->portal_logo ?? ''));
        $fallbackTenantLogo = trim((string) ($tenant->logo ?? ''));
        $portalLogoUrl = $portalLogoPath !== ''
            ? asset('storage/' . ltrim($portalLogoPath, '/'))
            : ($fallbackTenantLogo !== '' ? (str_starts_with($fallbackTenantLogo, 'http') ? $fallbackTenantLogo : \Illuminate\Support\Facades\Storage::disk('public')->url($fallbackTenantLogo)) : null);
        $portalFaviconPath = trim((string) ($portal?->favicon ?? ''));
        $portalFaviconUrl = $portalFaviconPath !== '' ? asset('storage/' . ltrim($portalFaviconPath, '/')) : null;
    @endphp
    <title>@yield('title', __('Customer Portal')) · {{ $portalBrand }}</title>
    @if($portalFaviconUrl)
        <link rel="icon" href="{{ $portalFaviconUrl }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { padding-bottom: env(safe-area-inset-bottom); background-color: #fdf7fb; }
        .safe-bottom { padding-bottom: max(.65rem, env(safe-area-inset-bottom)); }
        .portal-focus:focus-visible { outline: 2px solid #d80e6e; outline-offset: 2px; }
        .portal-magenta-hero {
            background: radial-gradient(circle at 90% 10%, rgba(255, 102, 178, 0.35), transparent 45%),
                        linear-gradient(135deg, #d80e6e 0%, #bd1075 55%, #841268 100%);
        }
    </style>
    @stack('styles')
    <style>html { scrollbar-gutter: stable; }</style>
</head>
<body class="min-h-screen bg-[#fdf7fb] text-slate-800 antialiased">
    <a href="#portal-content" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2 focus:text-xs">{{ __('Skip to content') }}</a>
    @php
        $unreadCustomerNotifications = 0;
        try {
            $unreadCustomerNotifications = auth('customer')->user()?->unreadNotifications()->count() ?? 0;
        } catch (\Throwable) {
            $unreadCustomerNotifications = 0;
        }
        $navItems = [
            ['Home', 'home', ['customer.portal.dashboard', 'customer.portal.dashboard'], 'customer.portal.dashboard'],
            ['My Internet', 'internet', ['customer.portal.package'], 'customer.portal.package'],
            ['Billing', 'billing', ['customer.portal.invoices', 'customer.portal.invoice', 'customer.portal.payments', 'customer.portal.payment'], 'customer.portal.invoices'],
            ['Support', 'support', ['customer.portal.tickets', 'customer.portal.ticket'], 'customer.portal.tickets'],
            ['Account', 'account', ['customer.portal.profile', 'customer.portal.profile', 'customer.portal.password.*'], 'customer.portal.profile'],
        ];
    @endphp

    <div class="min-h-screen pb-24 sm:pb-8">
        {{-- Sticky White Top App Bar --}}
        <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-pink-100/80 shadow-[0_1px_10px_rgba(216,14,110,0.04)]">
            <div class="max-w-2xl mx-auto px-3.5 sm:px-4 py-2.5">
                <div class="flex items-center justify-between gap-2.5">
                    <a href="{{ route('customer.portal.dashboard') }}" class="portal-focus min-w-0 flex items-center rounded-xl pr-1" style="gap: 10px; text-decoration: none;">
                        @if($portalLogoUrl)
                            <img src="{{ $portalLogoUrl }}"
                                 alt="{{ $portalBrand }}"
                                 style="height: 38px; width: auto; max-width: 120px; object-fit: contain; flex-shrink: 0; border-radius: 6px;">
                        @else
                            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#e11d74] via-[#d80e6e] to-[#841268] text-white flex items-center justify-center font-extrabold text-sm shadow-[0_3px_10px_rgba(216,14,110,0.22)] ring-1 ring-white/25 flex-shrink-0">
                                <i class="fas fa-wifi text-xs"></i>
                            </div>
                        @endif
                        <div class="min-w-0" style="display: flex; flex-direction: column; justify-content: center; gap: 0;">
                            <span style="font-size: 15px; font-weight: 800; color: {{ $portalAccent }}; line-height: 1.4; padding: 1px 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                {{ $portalBrand }}
                            </span>
                            @if($portalTagline !== '')
                                <span style="font-size: 10.5px; font-weight: 600; color: #475569; line-height: 1.4; padding: 1px 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    {{ $portalTagline }}
                                </span>
                            @endif
                        </div>
                    </a>

                    <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
                        <a href="{{ \Illuminate\Support\Facades\Route::has('customer.portal.notifications') ? route('customer.portal.notifications') : route('customer.portal.dashboard') }}"
                           aria-label="{{ __('Notifications') }}"
                           title="{{ __('Notifications') }}"
                           class="portal-focus relative w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-[#fdf0f6] hover:bg-pink-100 border border-pink-100 text-[#c20d65] flex items-center justify-center transition active:scale-95">
                            <i class="fas fa-bell text-xs" aria-hidden="true"></i>
                            @if($unreadCustomerNotifications > 0)
                                <span aria-label="{{ trans_choice(':count unread notifications|:count unread notifications', $unreadCustomerNotifications, ['count' => $unreadCustomerNotifications]) }}"
                                      class="absolute -top-0.5 -right-0.5 min-w-4 h-4 px-1 rounded-full bg-[#d80e6e] text-white text-[9px] font-extrabold flex items-center justify-center shadow-xs ring-2 ring-white">
                                    {{ min($unreadCustomerNotifications, 99) }}
                                </span>
                            @endif
                        </a>

                        <a href="{{ \Illuminate\Support\Facades\Route::has('customer.portal.messages') ? route('customer.portal.messages') : route('customer.portal.dashboard') }}"
                           aria-label="{{ __('Messages') }}"
                           title="{{ __('Messages') }}"
                           class="portal-focus w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-[#fdf0f6] hover:bg-pink-100 border border-pink-100 text-[#c20d65] flex items-center justify-center transition active:scale-95">
                            <i class="fas fa-comment-dots text-xs" aria-hidden="true"></i>
                        </a>

                        <div class="relative" id="portal-more-menu-wrap">
                            <button type="button"
                                    id="portal-more-menu-btn"
                                    aria-expanded="false"
                                    aria-controls="portal-more-menu"
                                    aria-label="{{ __('More options') }}"
                                    title="{{ __('More options') }}"
                                    class="portal-focus w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-[#fdf0f6] hover:bg-pink-100 border border-pink-100 text-[#c20d65] flex items-center justify-center transition active:scale-95 cursor-pointer">
                                <i class="fas fa-ellipsis-vertical text-xs" aria-hidden="true"></i>
                            </button>

                            <div id="portal-more-menu"
                                 class="hidden absolute right-0 mt-2 w-52 rounded-2xl bg-white border border-pink-100 shadow-xl py-1.5 z-50 text-xs">
                                <a href="{{ route('locale.switch', ['lang' => app()->getLocale() === 'bn' ? 'en' : 'bn']) }}"
                                   class="flex items-center justify-between px-3.5 py-2 text-slate-700 hover:bg-pink-50/70 hover:text-[#c20d65] transition">
                                    <span class="flex items-center gap-2.5">
                                        <i class="fas fa-language w-4 text-center text-[#c20d65]"></i>
                                        <span>{{ __('Language') }}</span>
                                    </span>
                                    <span class="rounded-full bg-pink-50 px-2 py-0.5 text-[10px] font-bold text-[#c20d65]">
                                        {{ app()->getLocale() === 'bn' ? 'EN' : 'বাংলা' }}
                                    </span>
                                </a>

                                <a href="{{ route('customer.portal.profile') }}"
                                   class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-pink-50/70 hover:text-[#c20d65] transition">
                                    <i class="fas fa-user w-4 text-center text-[#c20d65]"></i>
                                    <span>{{ __('Profile') }}</span>
                                </a>

                                <a href="{{ route('customer.portal.password.edit') }}"
                                   class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-pink-50/70 hover:text-[#c20d65] transition">
                                    <i class="fas fa-key w-4 text-center text-[#c20d65]"></i>
                                    <span>{{ __('Change Password') }}</span>
                                </a>

                                <a href="{{ route('customer.portal.about') }}"
                                   class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-pink-50/70 hover:text-[#c20d65] transition">
                                    <i class="fas fa-circle-info w-4 text-center text-[#c20d65]"></i>
                                    <span>{{ __('About App') }}</span>
                                </a>

                                <div class="my-1 border-t border-slate-100"></div>

                                <form method="POST" action="{{ route('customer.portal.logout') }}">
                                    @csrf
                                    <button type="submit"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2 text-rose-600 hover:bg-rose-50 font-semibold transition cursor-pointer">
                                        <i class="fas fa-arrow-right-from-bracket w-4 text-center"></i>
                                        <span>{{ __('Logout') }}</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- Desktop Navigation Strip (Above Hero so floating card never overlaps nav) --}}
        <nav aria-label="{{ __('Customer portal navigation') }}" class="hidden sm:block border-b border-pink-100 bg-white/95 backdrop-blur">
            <div class="mx-auto flex max-w-2xl items-center justify-between gap-1.5 overflow-x-auto px-4 py-2">
                @foreach($navItems as [$label, $icon, $patterns, $routeName])
                    @php($isActive = request()->routeIs(...$patterns))
                    <a href="{{ route($routeName) }}"
                       class="flex min-h-8 items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $isActive ? 'bg-pink-50 text-[#d80e6e] border border-pink-200/80' : 'text-slate-600 hover:bg-pink-50/40 hover:text-[#d80e6e]' }}"
                       @if($isActive) aria-current="page" @endif>
                        @switch($icon)
                            @case('home')
                                <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V19a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9.5"/><path d="M9.5 21v-6a2.5 2.5 0 0 1 5 0v6"/></svg>
                                @break
                            @case('internet')
                                <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 8.82a15 15 0 0 1 20 0"/><path d="M5 12.86a10 10 0 0 1 14 0"/><path d="M8.5 16.43a5 5 0 0 1 7 0"/><circle cx="12" cy="20" r="1" fill="currentColor" stroke="none"/></svg>
                                @break
                            @case('billing')
                                <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 3h16v18l-3-2-2.5 2-2.5-2-2.5 2-2.5-2-3 2V3Z"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/></svg>
                                @break
                            @case('support')
                                <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 14v-3a9 9 0 0 1 18 0v3"/><path d="M21 15a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3Z"/><path d="M3 15a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3Z"/><path d="M18 17v1a3 3 0 0 1-3 3h-3"/></svg>
                                @break
                            @case('account')
                                <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="9.5" r="2.75"/><path d="M7 18.2a5.5 5.5 0 0 1 10 0"/></svg>
                                @break
                        @endswitch
                        <span>{{ __($label) }}</span>
                    </a>
                @endforeach
            </div>
        </nav>

        @hasSection('hero')
            <div class="portal-magenta-hero text-white rounded-b-[26px] shadow-md">
                <div class="max-w-2xl mx-auto px-4 pt-3.5 pb-8">
                    @yield('hero')
                </div>
            </div>
        @endif

        {{-- Main Content --}}
        <main id="portal-content" tabindex="-1" class="max-w-2xl mx-auto px-3.5 sm:px-4 pb-4 sm:pb-16 @hasSection('hero') -mt-6 @else pt-4 @endif">
            @if(session('success'))
                <div role="status" class="mb-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800 shadow-xs">
                    <i class="fas fa-circle-check mr-1.5 text-emerald-600"></i>{{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div role="alert" class="mb-3 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800 shadow-xs">
                    <i class="fas fa-circle-exclamation mr-1.5 text-rose-600"></i>{{ session('error') }}
                    <button type="button" onclick="window.location.reload()" class="ml-2 font-semibold underline">{{ __('Retry') }}</button>
                </div>
            @endif
            @if($errors->any())
                <div role="alert" tabindex="-1" class="mb-3 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800 shadow-xs">
                    <p class="font-semibold">{{ __('Please check the highlighted fields.') }}</p>
                    <ul class="mt-1 list-disc pl-4">
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>

        <footer class="hidden sm:block sm:fixed sm:bottom-0 sm:inset-x-0 z-30 border-t border-pink-100/80 bg-white/95 backdrop-blur-md">
            <div class="mx-auto max-w-2xl px-4 py-2.5 flex flex-col sm:flex-row items-center justify-between gap-1 text-[11px] text-slate-500 text-center sm:text-left">
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-x-1.5 gap-y-0.5 leading-snug">
                    <span>{{ $globalSettings['footer_copyright_text'] ?? ('© ' . date('Y') . ' SomitySoft SaaS. All rights reserved.') }}</span>
                    @if(($globalSettings['show_developer_credit'] ?? '1') == '1' && !empty($globalSettings['footer_developed_by']))
                        <span class="hidden sm:inline text-slate-300">|</span>
                        <a href="{{ $globalSettings['footer_developer_url'] ?? 'https://www.deeptouchit.com' }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#c20d65] hover:underline">
                            {{ $globalSettings['footer_developed_by'] }}
                        </a>
                    @endif
                </div>
                <div class="text-[10.5px] font-mono text-slate-400 flex-shrink-0">
                    {{ $globalSettings['app_version'] ?? 'v3.2 Enterprise' }}
                </div>
            </div>
        </footer>
    </div>

    {{-- Mobile 5-Tab Bottom App Navigation --}}
    <nav aria-label="{{ __('Customer portal navigation') }}" class="fixed bottom-0 inset-x-0 z-40 bg-white border-t border-slate-200/80 safe-bottom sm:hidden shadow-[0_-4px_16px_rgba(15,23,42,0.05)]">
        <div class="grid grid-cols-5">
            @foreach($navItems as [$label, $icon, $patterns, $routeName])
                @php($isActive = request()->routeIs(...$patterns))
                <a href="{{ route($routeName) }}"
                   class="portal-focus relative flex flex-col items-center justify-end gap-1 h-14 pb-1.5 text-[11px] leading-none transition active:scale-95 {{ $isActive ? 'text-[#e10b72] font-semibold' : 'text-slate-500 font-medium hover:text-slate-800' }}"
                   @if($isActive) aria-current="page" @endif>
                    <span class="flex items-center justify-center transition {{ $isActive ? 'w-10 h-10 -mt-5 rounded-full bg-white shadow-md ring-4 ring-pink-50/90 text-[#e10b72]' : 'w-6 h-6' }}">
                    @switch($icon)
                        @case('home')
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="{{ $isActive ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="{{ $isActive ? '1.5' : '1.9' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V19a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9.5"/><path d="M9.5 21v-6a2.5 2.5 0 0 1 5 0v6"/></svg>
                            @break
                        @case('internet')
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 8.82a15 15 0 0 1 20 0"/><path d="M5 12.86a10 10 0 0 1 14 0"/><path d="M8.5 16.43a5 5 0 0 1 7 0"/><circle cx="12" cy="20" r="1.25" fill="currentColor" stroke="none"/></svg>
                            @break
                        @case('billing')
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="{{ $isActive ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="{{ $isActive ? '1.5' : '1.9' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 3h16v18l-3-2-2.5 2-2.5-2-2.5 2-2.5-2-3 2V3Z"/><path d="M8 8h8" stroke="{{ $isActive ? '#ffffff' : 'currentColor' }}"/><path d="M8 12h8" stroke="{{ $isActive ? '#ffffff' : 'currentColor' }}"/><path d="M8 16h5" stroke="{{ $isActive ? '#ffffff' : 'currentColor' }}"/></svg>
                            @break
                        @case('support')
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 14v-3a9 9 0 0 1 18 0v3"/><path d="M21 15a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3Z"/><path d="M3 15a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3Z"/><path d="M18 17v1a3 3 0 0 1-3 3h-3"/></svg>
                            @break
                        @case('account')
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="{{ $isActive ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="{{ $isActive ? '1.5' : '1.9' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="9.5" r="2.75" stroke="{{ $isActive ? '#ffffff' : 'currentColor' }}"/><path d="M7 18.2a5.5 5.5 0 0 1 10 0" stroke="{{ $isActive ? '#ffffff' : 'currentColor' }}"/></svg>
                            @break
                    @endswitch
                    </span>
                    <span class="truncate max-w-full px-0.5">{{ __($label) }}</span>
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
                const isHidden = menu.classList.toggle('hidden');
                btn.setAttribute('aria-expanded', (!isHidden).toString());
            });

            document.addEventListener('click', (e) => {
                if (!wrap.contains(e.target) && !menu.classList.contains('hidden')) {
                    menu.classList.add('hidden');
                    btn.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !menu.classList.contains('hidden')) {
                    menu.classList.add('hidden');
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
                button.classList.add('opacity-70', 'cursor-wait');
                button.dataset.originalLabel = button.textContent;
                button.textContent = '{{ __('Processing...') }}';
            });
        });
    </script>
    <script>if ('serviceWorker' in navigator) { window.addEventListener('load', () => navigator.serviceWorker.register('/customer-portal-sw.js', { scope: '/portal/' }).catch(() => {})); }</script>
</body>
</html>
