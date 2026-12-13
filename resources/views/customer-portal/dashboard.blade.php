@extends('customer-portal.layouts.app')

@section('title', __('Home'))

@section('hero')
<div class="flex items-center gap-3 pb-4">
    <div class="w-12 h-12 rounded-full bg-white/20 border-2 border-white/70 text-white flex items-center justify-center font-bold text-base shadow-sm flex-shrink-0">
        {{ mb_strtoupper(mb_substr($customer->name ?? 'C', 0, 1, 'UTF-8'), 'UTF-8') }}
    </div>
    <div class="min-w-0">
        <p class="text-[11px] text-pink-100/95 leading-tight">{{ __('Welcome back,') }}</p>
        <h2 id="dashboard-title" class="text-base sm:text-lg font-extrabold text-white truncate leading-snug">{{ $customer->name }}</h2>
        <p class="text-[11px] text-pink-100/90 font-mono">{{ __('Customer ID') }}: {{ $customer->customer_id }}</p>
    </div>
</div>
@endsection

@section('content')
@php
    $isOnline = isset($usageSummary['is_online'])
        ? (bool) $usageSummary['is_online']
        : strtolower((string) ($customer->online_status ?? '')) === 'online';
    $statusLabel = ucfirst((string) ($customer->effective_status ?? 'active'));
    $isActiveStatus = strtolower((string) ($customer->effective_status ?? '')) === 'active';
    $downloadMbps = (int) ($customer->package?->download_speed ?? 0);
    $pkgSpeed = $downloadMbps > 0 ? ($downloadMbps . ' Mbps') : ($customer->bandwidth ?: __('Unlimited'));
    $monthStart = now()->startOfMonth()->translatedFormat('d M');
    $monthEnd = now()->endOfMonth()->translatedFormat('d M');
    $usedGb = isset($usageSummary['used_gb'])
        ? (float) $usageSummary['used_gb']
        : round((float) (($customer->used_mb ?? 0) / 1024), 2);
    $downloadGb = isset($usageSummary['download_gb']) ? (float) $usageSummary['download_gb'] : $usedGb;
    $uploadGb = isset($usageSummary['upload_gb']) ? (float) $usageSummary['upload_gb'] : 0.0;
    $quotaGb = (float) ($customer->package?->data_limit_gb ?? 0);
    $usedPct = $quotaGb > 0
        ? min(100, max(0, (int) round(($usedGb / $quotaGb) * 100)))
        : (int) ($usageSummary['download_pct'] ?? 0);
    $remainingGb = $quotaGb > 0 ? max(0, round($quotaGb - $usedGb, 2)) : null;
    $ringCircumference = 2 * pi() * 34;
    $ringOffset = $ringCircumference - (($usedPct / 100) * $ringCircumference);
@endphp

<section class="space-y-3" aria-labelledby="dashboard-title">
    {{-- 1. Floating Balance & Connection Card (Always 2-column side-by-side) --}}
    <div class="relative overflow-hidden rounded-2xl bg-white p-3.5 shadow-md border border-pink-100/80 grid grid-cols-2 gap-3 items-stretch">
        {{-- Soft Pink-Lavender Wave Backdrop on Right Half --}}
        <svg viewBox="0 0 220 140" preserveAspectRatio="none" aria-hidden="true"
             class="pointer-events-none absolute inset-y-0 right-0 h-full w-[56%] opacity-90">
            <defs>
                <linearGradient id="portalCardWave" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#ffffff" stop-opacity="0"/>
                    <stop offset="45%" stop-color="#fce7f3" stop-opacity="0.75"/>
                    <stop offset="100%" stop-color="#f3e8ff" stop-opacity="0.9"/>
                </linearGradient>
            </defs>
            <path d="M25,140 C65,92 120,62 220,38 L220,140 Z" fill="url(#portalCardWave)"/>
            <path d="M85,140 C125,105 168,85 220,74 L220,140 Z" fill="#f5d0fe" fill-opacity="0.35"/>
        </svg>

        <div class="relative z-10 pr-2.5 border-r border-slate-100 flex flex-col justify-between gap-1.5">
            <div class="space-y-1">
                <p class="text-[11px] font-bold text-slate-700">{{ __('Current Balance') }}</p>
                <p class="text-xl sm:text-2xl font-extrabold font-mono text-[#c20d65] tracking-tight leading-none">@currency($customer->wallet_balance ?? 0)</p>
                <p class="text-[10px] text-slate-600 leading-tight">{{ __('Recharge to keep your connection active') }}</p>
            </div>
            <div class="pt-1">
                <a href="{{ route('customer.portal.invoices', ['tenant' => $tenant->slug]) }}"
                   class="w-full inline-flex items-center justify-center gap-1.5 rounded-full bg-gradient-to-r from-[#e10b72] to-[#b50966] hover:opacity-95 text-white text-[11px] font-bold px-3.5 py-2 shadow-sm transition whitespace-nowrap">
                    <span>{{ __('Pay Bill') }}</span>
                    <i class="fas fa-arrow-right text-[9.5px]"></i>
                </a>
            </div>
        </div>

        <div class="relative z-10 pl-0.5 flex flex-col justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="w-9 h-9 rounded-xl {{ $isActiveStatus ? 'bg-emerald-100/80 text-emerald-600' : 'bg-rose-100/80 text-rose-600' }} flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-wifi text-base"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold text-slate-800 leading-tight truncate">
                        {{ __('Connection') }}:
                        <span class="{{ $isActiveStatus ? 'text-emerald-600' : 'text-rose-600' }}">{{ __($statusLabel) }}</span>
                    </p>
                    <p class="text-[10.5px] text-slate-600 flex items-center gap-1 mt-0.5">
                        <span class="w-2 h-2 rounded-full {{ $isOnline ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                        <span>{{ $isOnline ? __('Online') : __('Offline') }}</span>
                    </p>
                </div>
            </div>

            {{-- 3D Isometric White Wi-Fi Router Illustration --}}
            <div class="flex justify-end items-end pt-0.5">
                <svg viewBox="0 0 110 64" class="w-24 h-12 drop-shadow-sm" aria-hidden="true">
                    <defs>
                        <linearGradient id="routerTop" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#ffffff"/>
                            <stop offset="100%" stop-color="#f8fafc"/>
                        </linearGradient>
                        <linearGradient id="routerFront" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#fdf2f8"/>
                            <stop offset="100%" stop-color="#e9d5ff"/>
                        </linearGradient>
                        <linearGradient id="antennaGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                            <stop offset="0%" stop-color="#c7d2fe"/>
                            <stop offset="100%" stop-color="#e2e8f0"/>
                        </linearGradient>
                    </defs>
                    {{-- Soft Ground Shadow --}}
                    <ellipse cx="56" cy="57" rx="40" ry="5" fill="#d8b4fe" fill-opacity="0.38"/>
                    {{-- Antennas --}}
                    <path d="M35,34 L31,10 C31,8.5 34,8.5 34.5,10 L39,34 Z" fill="url(#antennaGrad)" stroke="#cbd5e1" stroke-width="0.6"/>
                    <path d="M84,36 L90,8 C90.5,6.5 93.5,7 93,8.5 L88,36 Z" fill="url(#antennaGrad)" stroke="#cbd5e1" stroke-width="0.6"/>
                    {{-- 3D Router Top Face --}}
                    <polygon points="18,41 44,30 94,35 72,47" fill="url(#routerTop)" stroke="#e2e8f0" stroke-width="0.8"/>
                    {{-- 3D Router Front Face --}}
                    <path d="M18,41 L72,47 L72,54 C72,55.5 70,56.5 68,56 L21,50 C19,49.5 18,48.5 18,47 Z" fill="url(#routerFront)" stroke="#f3e8ff" stroke-width="0.8"/>
                    {{-- 3D Router Right Side Face --}}
                    <path d="M72,47 L94,35 L94,42 C94,43.5 93,44.5 91,45.5 L72,54 Z" fill="#e9d5ff" stroke="#d8b4fe" stroke-width="0.7"/>
                    {{-- Front Glowing LED Dots --}}
                    <circle cx="31" cy="46.8" r="1.4" fill="#ec4899"/>
                    <circle cx="38" cy="47.6" r="1.4" fill="#ec4899"/>
                    <circle cx="45" cy="48.4" r="1.4" fill="#ec4899"/>
                    <circle cx="52" cy="49.2" r="1.4" fill="#f472b6"/>
                </svg>
            </div>
        </div>
    </div>

    {{-- 2. Four Quick Action Tiles --}}
    <div class="grid grid-cols-4 gap-2">
        <a href="{{ route('customer.portal.invoices', ['tenant' => $tenant->slug]) }}"
           class="rounded-xl bg-[#ffe6f3] hover:bg-[#ffd9ed] border border-pink-200/70 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-2xs">
            <svg viewBox="0 0 24 24" class="w-6 h-6 text-[#e10b72]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0 0 4h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5"/>
                <path d="M17 12h4v4h-4a2 2 0 0 1 0-4z"/>
            </svg>
            <span class="text-[10.5px] font-bold text-slate-800 leading-tight">{{ __('Pay Bill') }}</span>
        </a>

        <a href="{{ route('customer.portal.package', ['tenant' => $tenant->slug]) }}"
           class="rounded-xl bg-[#fff1e3] hover:bg-[#ffe5cc] border border-amber-200/70 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-2xs">
            <svg viewBox="0 0 24 24" class="w-6 h-6 text-[#ea580c]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 8h13m0 0-3.5-3.5M18 8l-3.5 3.5"/>
                <path d="M19 16H6m0 0 3.5-3.5M6 16l3.5 3.5"/>
            </svg>
            <span class="text-[10.5px] font-bold text-slate-800 leading-tight">{{ __('My Internet') }}</span>
        </a>

        <a href="{{ route('customer.portal.payments', ['tenant' => $tenant->slug]) }}"
           class="rounded-xl bg-[#eee5ff] hover:bg-[#e3d4ff] border border-purple-200/70 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-2xs">
            <svg viewBox="0 0 24 24" class="w-6 h-6 text-[#7c3aed]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/>
                <path d="M14 3v5h5"/>
                <path d="M9 12h6M9 16h4"/>
            </svg>
            <span class="text-[10.5px] font-bold text-slate-800 leading-tight">{{ __('Payments') }}</span>
        </a>

        <a href="{{ route('customer.portal.tickets', ['tenant' => $tenant->slug]) }}"
           class="rounded-xl bg-[#ffe6ef] hover:bg-[#ffd6e5] border border-rose-200/70 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-2xs">
            <svg viewBox="0 0 24 24" class="w-6 h-6 text-[#e11d74]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 14v-2a8 8 0 0 1 16 0v2"/>
                <rect x="2.5" y="13" width="3.5" height="5" rx="1.5"/>
                <rect x="18" y="13" width="3.5" height="5" rx="1.5"/>
                <path d="M20 18v1a3 3 0 0 1-3 3h-4"/>
            </svg>
            <span class="text-[10.5px] font-bold text-slate-800 leading-tight">{{ __('Support') }}</span>
        </a>

        <a href="{{ route('customer.portal.notifications', ['tenant' => $tenant->slug]) }}"
           class="rounded-xl bg-[#e0f2fe] hover:bg-[#bae6fd] border border-sky-200/70 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-2xs">
            <svg viewBox="0 0 24 24" class="w-6 h-6 text-[#0284c7]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
            </svg>
            <span class="text-[10.5px] font-bold text-slate-800 leading-tight">{{ __('Notifications') }}</span>
        </a>

        <a href="{{ route('customer.portal.messages', ['tenant' => $tenant->slug]) }}"
           class="rounded-xl bg-[#dcfce7] hover:bg-[#bbf7d0] border border-emerald-200/70 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-2xs">
            <svg viewBox="0 0 24 24" class="w-6 h-6 text-[#059669]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                <path d="M8 9h8M8 13h5"/>
            </svg>
            <span class="text-[10.5px] font-bold text-slate-800 leading-tight">{{ __('Messages') }}</span>
        </a>

        <a href="{{ route('customer.portal.router-login', ['tenant' => $tenant->slug]) }}"
           class="rounded-xl bg-[#e0e7ff] hover:bg-[#c7d2fe] border border-indigo-200/70 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-2xs">
            <svg viewBox="0 0 24 24" class="w-6 h-6 text-[#4f46e5]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="14" width="18" height="6" rx="2"/>
                <path d="M7 17h.01M11 17h.01"/>
                <path d="M12 10v4M8.5 7.5a5 5 0 0 1 7 0M6 5a8.5 8.5 0 0 1 12 0"/>
            </svg>
            <span class="text-[10.5px] font-bold text-slate-800 leading-tight">{{ __('Router Login') }}</span>
        </a>

        <a href="{{ route('customer.portal.about', ['tenant' => $tenant->slug]) }}"
           class="rounded-xl bg-[#f1f5f9] hover:bg-[#e2e8f0] border border-slate-200/80 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-2xs">
            <svg viewBox="0 0 24 24" class="w-6 h-6 text-[#475569]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 16v-4"/>
                <path d="M12 8h.01"/>
            </svg>
            <span class="text-[10.5px] font-bold text-slate-800 leading-tight">{{ __('About App') }}</span>
        </a>
    </div>

    {{-- 3. Monthly Internet Usage Card --}}
    <div class="rounded-2xl bg-white border border-pink-100/80 p-3.5 shadow-sm space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <p class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                <i class="fas fa-chart-simple text-[#d80e6e] text-xs"></i>
                <span>{{ __('Monthly Internet Usage') }}</span>
            </p>
            <span class="rounded-full bg-pink-50 border border-pink-100 px-2.5 py-0.5 text-[10px] font-semibold text-slate-600 whitespace-nowrap">
                <i class="far fa-calendar text-[#d80e6e] mr-1"></i>{{ $monthStart }} – {{ $monthEnd }}
            </span>
        </div>

        <div class="grid grid-cols-[auto_1fr_auto] gap-3 items-center">
            @php
                $displayRingOffset = ($quotaGb > 0 || $usedGb > 0) ? $ringOffset : ($ringCircumference * 0.25);
            @endphp
            <div class="relative w-20 h-20 flex items-center justify-center">
                <svg viewBox="0 0 84 84" class="w-full h-full -rotate-90">
                    <circle cx="42" cy="42" r="34" fill="none" stroke="#f3e8f0" stroke-width="8" />
                    <circle cx="42" cy="42" r="34" fill="none" stroke="#ec0075" stroke-width="8"
                            stroke-linecap="round"
                            stroke-dasharray="{{ number_format($ringCircumference, 2, '.', '') }}"
                            stroke-dashoffset="{{ number_format($displayRingOffset, 2, '.', '') }}" />
                </svg>
                <div class="absolute text-center">
                    <p class="text-base font-extrabold text-slate-900 font-mono leading-none">{{ $usedPct }}%</p>
                    <p class="text-[9.5px] font-medium text-slate-500 mt-0.5">{{ $quotaGb > 0 ? __('Used') : __('Download') }}</p>
                </div>
            </div>

            <div class="space-y-2 text-[11px] min-w-0">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#ec0075] flex-shrink-0"></span>
                    <div>
                        <p class="text-[10px] text-slate-500 leading-none">{{ $quotaGb > 0 ? __('Used') : __('Downloaded') }}</p>
                        <p class="font-extrabold font-mono text-slate-900 mt-0.5">{{ number_format($quotaGb > 0 ? $usedGb : $downloadGb, 2) }} GB</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#ead7eb] flex-shrink-0"></span>
                    <div>
                        <p class="text-[10px] text-slate-500 leading-none">{{ $quotaGb > 0 ? __('Remaining') : __('Uploaded') }}</p>
                        <p class="font-extrabold font-mono text-slate-900 mt-0.5">{{ $quotaGb > 0 ? number_format($remainingGb, 2) . ' GB' : number_format($uploadGb, 2) . ' GB' }}</p>
                    </div>
                </div>
            </div>

            <div class="pl-3 border-l border-slate-100 flex items-center gap-2 text-left">
                <svg viewBox="0 0 24 24" class="w-6 h-6 text-[#ec0075] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <ellipse cx="12" cy="6" rx="7" ry="3"/>
                    <path d="M5 6v6c0 1.66 3.13 3 7 3s7-1.34 7-3V6"/>
                    <path d="M5 12v6c0 1.66 3.13 3 7 3s7-1.34 7-3v-6"/>
                </svg>
                <div>
                    <p class="text-[10px] text-slate-500 leading-tight">{{ $quotaGb > 0 ? __('Total Data') : __('Total Used') }}</p>
                    <p class="text-xs font-extrabold font-mono text-slate-900 leading-tight mt-0.5">{{ $quotaGb > 0 ? number_format($quotaGb, 0) . ' GB' : number_format($usedGb, 2) . ' GB' }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Two-Column Current Package & Due Bill (Always 2-column side-by-side) --}}
    @php
        $pkgSubline = $downloadMbps > 0
            ? ($downloadMbps . ' Mbps (' . __('Unlimited') . ')')
            : (!empty($customer->bandwidth) ? ($customer->bandwidth . ' (' . __('Unlimited') . ')') : __('Unlimited'));
    @endphp
    <div class="grid grid-cols-2 gap-2.5">
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#6d1b9c] via-[#a31072] to-[#db0d6f] text-white p-3.5 shadow-sm flex flex-col justify-between gap-2.5">
            {{-- Decorative Translucent Wi-Fi Waves on Right --}}
            <svg viewBox="0 0 80 80" aria-hidden="true"
                 class="pointer-events-none absolute right-2 top-6 w-16 h-16 text-white/20">
                <path d="M12 34a36 36 0 0 1 56 0" fill="none" stroke="currentColor" stroke-width="5.5" stroke-linecap="round"/>
                <path d="M22 45a23 23 0 0 1 36 0" fill="none" stroke="currentColor" stroke-width="5.5" stroke-linecap="round"/>
                <path d="M32 56a11 11 0 0 1 16 0" fill="none" stroke="currentColor" stroke-width="5.5" stroke-linecap="round"/>
                <circle cx="40" cy="66" r="3.5" fill="currentColor"/>
            </svg>

            <div class="relative z-10">
                <p class="text-[11px] font-medium text-pink-100 flex items-center gap-1.5">
                    <svg viewBox="0 0 24 24" class="w-4 h-4 text-white/90 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/>
                        <path d="M12 12l8-4.5M12 12v9M12 12L4 7.5"/>
                    </svg>
                    <span>{{ __('Current Package') }}</span>
                </p>
                <h3 class="mt-1.5 text-base sm:text-lg font-extrabold leading-tight truncate">{{ $customer->package_display_name ?: __('Not set') }}</h3>
                <p class="mt-0.5 text-[11px] text-pink-100/95 font-medium truncate">{{ $pkgSubline }}</p>
            </div>
            <a href="{{ route('customer.portal.package', ['tenant' => $tenant->slug]) }}"
               class="relative z-10 inline-flex items-center justify-center gap-1.5 rounded-full bg-white/15 hover:bg-white/25 border border-white/55 px-3 py-1.5 text-[10.5px] font-bold text-white transition whitespace-nowrap">
                <span>{{ __('Package Details') }}</span>
                <i class="fas fa-arrow-right text-[8.5px]"></i>
            </a>
        </div>

        <div class="rounded-2xl bg-gradient-to-br from-white via-white to-pink-50/90 border border-pink-100/90 p-3.5 shadow-sm flex flex-col justify-between gap-2.5">
            <div>
                <p class="text-[11px] font-bold text-slate-800 flex items-center gap-1.5">
                    <svg viewBox="0 0 24 24" class="w-4 h-4 text-[#ec0075] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/>
                        <path d="M14 3v5h5"/>
                        <path d="M9 13h6M9 17h4"/>
                    </svg>
                    <span>{{ __('Due Bill') }}</span>
                </p>
                <p class="mt-1 text-lg sm:text-xl font-extrabold font-mono text-[#c20d65] tracking-tight truncate">@currency($customer->due_amount)</p>
                <div class="mt-1 flex items-start gap-1.5 text-slate-600">
                    <i class="far fa-clock text-[11px] text-slate-500 mt-0.5 flex-shrink-0"></i>
                    <div class="min-w-0 leading-tight">
                        <p class="text-[9.5px] text-slate-500">{{ __('Due Date') }}</p>
                        <p class="text-[10.5px] font-bold text-slate-800 truncate">{{ $customer->expiry_date?->format('d M, Y') ?? __('Not set') }}</p>
                    </div>
                </div>
            </div>
            <a href="{{ route('customer.portal.invoices', ['tenant' => $tenant->slug]) }}"
               class="inline-flex items-center justify-center gap-1.5 rounded-full bg-gradient-to-r from-[#e10b72] to-[#b50966] hover:opacity-95 px-3 py-1.5 text-[10.5px] font-bold text-white shadow-xs transition whitespace-nowrap">
                <span>{{ __('Pay Now') }}</span>
                <i class="fas fa-arrow-right text-[8.5px]"></i>
            </a>
        </div>
    </div>

    {{-- 5. Special Offer Banner --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#fff5fa] via-[#fdf2f8] to-[#fbcfe8]/80 border border-pink-200/80 p-3.5 shadow-sm flex items-center justify-between gap-2.5">
        {{-- Subtle Pink Wave + Confetti Dots on Right --}}
        <svg viewBox="0 0 180 80" preserveAspectRatio="none" aria-hidden="true"
             class="pointer-events-none absolute inset-y-0 right-0 h-full w-[45%] opacity-75">
            <path d="M35,80 C65,42 105,18 180,0 L180,80 Z" fill="#f9a8d4" fill-opacity="0.28"/>
            <circle cx="152" cy="14" r="3" fill="#ec4899" fill-opacity="0.35"/>
            <circle cx="164" cy="24" r="2.2" fill="#f472b6" fill-opacity="0.45"/>
            <circle cx="144" cy="28" r="2" fill="#ec4899" fill-opacity="0.3"/>
        </svg>

        <div class="relative z-10 flex items-center gap-2.5 min-w-0">
            {{-- 3D Pink Gift Box Illustration --}}
            <svg viewBox="0 0 64 64" class="w-12 h-12 flex-shrink-0 drop-shadow-xs" aria-hidden="true">
                {{-- Confetti Sparks --}}
                <line x1="8" y1="18" x2="14" y2="23" stroke="#f59e0b" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="6" y1="30" x2="12" y2="30" stroke="#fbbf24" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="10" y1="42" x2="15" y2="39" stroke="#ec4899" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="50" y1="16" x2="45" y2="21" stroke="#f59e0b" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="53" y1="27" x2="47" y2="28" stroke="#fbbf24" stroke-width="2.5" stroke-linecap="round"/>
                {{-- Shadow --}}
                <ellipse cx="32" cy="55" rx="16" ry="3.5" fill="#f472b6" fill-opacity="0.3"/>
                {{-- Gift Box Body --}}
                <rect x="17" y="29" width="30" height="23" rx="3" fill="#f9a8d4"/>
                <rect x="33" y="29" width="14" height="23" rx="2" fill="#f472b6"/>
                {{-- Lid --}}
                <rect x="15" y="23" width="34" height="8" rx="2.5" fill="#fbcfe8" stroke="#f472b6" stroke-width="0.8"/>
                {{-- Ribbon --}}
                <rect x="29" y="23" width="6" height="29" fill="#db2777"/>
                <path d="M32,23 C26,14 19,16 22,22 C24,25 32,23 32,23 Z" fill="#ec4899"/>
                <path d="M32,23 C38,14 45,16 42,22 C40,25 32,23 32,23 Z" fill="#db2777"/>
            </svg>
            <div class="min-w-0">
                <p class="text-sm font-extrabold text-[#c20d65] leading-tight">{{ __('Special Offer!') }}</p>
                <p class="text-[11px] text-slate-700 leading-snug mt-0.5">{{ __('Upgrade or renew early for uninterrupted speed') }}</p>
            </div>
        </div>
        <a href="{{ route('customer.portal.offers', ['tenant' => $tenant->slug]) }}"
           class="relative z-10 rounded-full bg-white border border-pink-300 px-3.5 py-1.5 text-[11px] font-bold text-[#c20d65] hover:bg-pink-50 transition whitespace-nowrap flex-shrink-0 shadow-2xs">
            {{ __('View Offers') }} &rarr;
        </a>
    </div>
    <section class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm" aria-labelledby="portal-traffic-title">
        <div class="flex items-center justify-between mb-2">
            <h3 id="portal-traffic-title" class="text-sm font-bold text-slate-800">{{ __('Monthly Traffic') }}</h3>
            <span id="portal-traffic-month" class="text-[10px] text-slate-500 font-mono">{{ now()->format('Y-m') }}</span>
        </div>
        <canvas id="portalTrafficChart" height="100" aria-label="{{ __('Monthly traffic chart') }}"></canvas>
        <p id="portal-traffic-empty" class="hidden text-center text-xs text-slate-500 py-4">{{ __('No stored traffic samples for this month.') }}</p>
    </section>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const canvas = document.getElementById('portalTrafficChart');
    if (!canvas) return;
    try {
        const response = await fetch(@json(route('customer.portal.clean.traffic.history', ['tenant' => $tenant->slug])), {headers: {'Accept': 'application/json'}});
        const payload = await response.json();
        const rows = payload.samples || [];
        if (!rows.length) { canvas.classList.add('hidden'); document.getElementById('portal-traffic-empty')?.classList.remove('hidden'); return; }
        const ctx = canvas.getContext('2d'), w = canvas.width = canvas.clientWidth * devicePixelRatio, h = canvas.height = 100 * devicePixelRatio;
        ctx.scale(devicePixelRatio, devicePixelRatio); const cw = canvas.clientWidth, ch = 100;
        const max = Math.max(1, ...rows.map(r => Math.max(Number(r.rx_bps || 0), Number(r.tx_bps || 0))));
        ctx.lineWidth = 2; [['#16a34a','rx_bps'],['#2563eb','tx_bps']].forEach(([color,key]) => { ctx.strokeStyle=color; ctx.beginPath(); rows.forEach((r,i) => { const x=i*Math.max(1,cw/(rows.length-1)); const y=ch-(Number(r[key]||0)/max)*(ch-8)-4; i?ctx.lineTo(x,y):ctx.moveTo(x,y); }); ctx.stroke(); });
    } catch (e) { canvas.classList.add('hidden'); document.getElementById('portal-traffic-empty')?.classList.remove('hidden'); }
});
</script>
@endpush
