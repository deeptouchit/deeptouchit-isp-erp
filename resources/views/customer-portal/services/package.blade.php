@extends('customer-portal.layouts.app')

@section('title', __('My Internet'))

@section('hero')
<div class="flex items-center justify-between gap-3 pb-3">
    <div class="min-w-0">
        <h2 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight">{{ __('My Internet') }}</h2>
        <p class="text-[11px] text-pink-100/95">{{ __('Manage your connection, package and usage') }}</p>
    </div>
    {{-- White Wi-Fi Router + Arcs Hero Illustration --}}
    <svg viewBox="0 0 88 64" class="w-20 h-14 flex-shrink-0 drop-shadow-sm" aria-hidden="true">
        <path d="M24 22a28 28 0 0 1 40 0" fill="none" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round" stroke-opacity="0.95"/>
        <path d="M31 29a19 19 0 0 1 26 0" fill="none" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round" stroke-opacity="0.95"/>
        <path d="M38 35a10 10 0 0 1 12 0" fill="none" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round"/>
        <rect x="22" y="29" width="3.5" height="17" rx="1.75" fill="#ffffff" fill-opacity="0.92"/>
        <rect x="62.5" y="29" width="3.5" height="17" rx="1.75" fill="#ffffff" fill-opacity="0.92"/>
        <rect x="14" y="43" width="60" height="14" rx="7" fill="#ffffff"/>
        <circle cx="24" cy="50" r="1.6" fill="#ec4899"/>
        <circle cx="30" cy="50" r="1.6" fill="#f59e0b"/>
        <circle cx="36" cy="50" r="1.6" fill="#ec4899"/>
        <rect x="52" y="49" width="12" height="2" rx="1" fill="#a855f7" fill-opacity="0.6"/>
    </svg>
</div>
@endsection

@section('content')
@php
    $isOnline = (bool) ($usageSummary['is_online'] ?? (strtolower((string) ($customer->online_status ?? '')) === 'online'));
    $isActive = strtolower((string) ($customer->effective_status ?? '')) === 'active';
    $download = (int) ($customer->package?->download_speed ?? 0);
    $upload = (int) ($customer->package?->upload_speed ?? 0);
    $daysLeft = $customer->expiry_date ? max(0, (int) \Carbon\Carbon::today()->diffInDays($customer->expiry_date, false)) : null;
    $validityPct = $daysLeft !== null ? min(100, max(5, (int) round(($daysLeft / 30) * 100))) : 0;
    $currentSpeedMbps = (float) ($usageSummary['current_speed_mbps'] ?? 0);
    $downloadHuman = (string) ($usageSummary['download_human'] ?? ($download > 0 ? ($download . ' Mbps') : '0.00 Mbps'));
    $uploadHuman = (string) ($usageSummary['upload_human'] ?? ($upload > 0 ? ($upload . ' Mbps') : '0.00 Mbps'));
    $needleAngle = (int) ($usageSummary['needle_angle'] ?? -120);
    $connectedSince = (string) ($usageSummary['connected_since'] ?? ($isOnline ? __('Online') : __('Offline')));
    $downloadGb = (float) ($usageSummary['download_gb'] ?? 0);
    $uploadGb = (float) ($usageSummary['upload_gb'] ?? 0);
    $usedGb = (float) ($usageSummary['used_gb'] ?? 0);
    $monthStart = now()->startOfMonth()->translatedFormat('d M');
    $monthEnd = now()->endOfMonth()->translatedFormat('d M');
    $pkgSpeedText = $download > 0 ? ($download . ' Mbps') : ($customer->bandwidth ?: __('Unlimited'));
@endphp

<section class="space-y-3" data-live-url="{{ route('customer.portal.package.live', ['tenant' => $tenant->slug]) }}">
    {{-- 1. Floating Connection & Real-Time Speedometer Card (Compact & Zero Truncation) --}}
    <div class="rounded-2xl bg-white border border-pink-100/80 p-3 shadow-md grid grid-cols-[0.82fr_1.18fr] gap-2 items-stretch">
        <div class="flex flex-col justify-between gap-2 pr-1.5 border-r border-slate-100/80">
            <div class="space-y-2">
                <span id="live-status-pill" class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-extrabold {{ $isOnline ? 'bg-emerald-100/80 text-emerald-700' : ($isActive ? 'bg-amber-100/80 text-amber-700' : 'bg-rose-100/80 text-rose-700') }}">
                    <span id="live-status-dot" class="w-2 h-2 rounded-full {{ $isOnline ? 'bg-emerald-500 animate-pulse' : ($isActive ? 'bg-amber-500' : 'bg-rose-500') }}"></span>
                    <span id="live-status-text">{{ $isOnline ? __('Connected') : ($isActive ? __('Offline') : ucfirst((string) $customer->effective_status)) }}</span>
                </span>
                <p class="text-[10.5px] text-slate-700 leading-snug">
                    {{ $isOnline ? __('Your internet is online and working properly.') : __('Your connection is currently offline or awaiting session.') }}
                </p>
            </div>
            <div class="flex items-start gap-1.5 text-slate-600">
                <i class="far fa-clock text-[11px] text-purple-600 mt-0.5 flex-shrink-0"></i>
                <div class="min-w-0 leading-tight">
                    <p class="text-[9px] text-slate-500">{{ __('Connected since') }}</p>
                    <p id="live-connected-since" class="text-[10.5px] font-bold text-slate-900 whitespace-nowrap">{{ $connectedSince }}</p>
                </div>
            </div>
        </div>

        <div class="flex flex-col items-center justify-between pl-0.5">
            {{-- 240-Degree Horseshoe Speedometer Gauge (Clean Clearance) --}}
            <div class="relative w-40 h-[108px] flex items-end justify-center">
                <svg viewBox="0 0 160 108" class="w-full h-full overflow-visible" aria-hidden="true">
                    <defs>
                        <linearGradient id="liveSpeedArc" x1="0%" y1="100%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#ec0075" />
                            <stop offset="55%" stop-color="#d946ef" />
                            <stop offset="100%" stop-color="#9333ea" />
                        </linearGradient>
                    </defs>
                    {{-- 240° Horseshoe Arc centered at (80, 46), R=44 --}}
                    <path d="M 41.9 68 A 44 44 0 1 1 118.1 68" fill="none" stroke="#f3e8f0" stroke-width="7" stroke-linecap="round" />
                    <path d="M 41.9 68 A 44 44 0 1 1 118.1 68" fill="none" stroke="url(#liveSpeedArc)" stroke-width="7" stroke-linecap="round" />
                    {{-- Crisp Radial Tick Marks (-120° to +120°) --}}
                    @foreach(range(-120, 120, 20) as $deg)
                        <line x1="80" y1="9" x2="80" y2="{{ $deg % 40 === 0 ? 15 : 12.5 }}"
                              stroke="#db2777" stroke-opacity="{{ $deg % 40 === 0 ? '0.85' : '0.45' }}"
                              stroke-width="{{ $deg % 40 === 0 ? '1.5' : '1' }}" stroke-linecap="round"
                              transform="rotate({{ $deg }} 80 46)" />
                    @endforeach
                    {{-- Needle centered at (80, 46) via CSS transform-origin --}}
                    <g id="live-speed-needle"
                       data-angle="{{ $needleAngle }}"
                       style="transform-origin: 80px 46px; transform: rotate({{ $needleAngle }}deg); transition: transform 0.8s cubic-bezier(0.22, 1, 0.36, 1);">
                        <polygon points="78.2,46 80,16 81.8,46" fill="#db2777" />
                        <circle cx="80" cy="46" r="4" fill="#ffffff" stroke="#db2777" stroke-width="2.2" />
                    </g>
                </svg>
                <div class="absolute inset-x-0 bottom-0 text-center pointer-events-none">
                    <p id="live-current-speed" class="text-[15px] sm:text-base font-extrabold text-slate-900 font-mono leading-none">
                        {{ number_format($currentSpeedMbps, 2) }} Mbps
                    </p>
                    <p class="text-[9px] font-medium text-slate-500 mt-0.5">{{ __('Current Speed') }}</p>
                </div>
            </div>

            {{-- Live Download / Upload Speed (No Truncation) --}}
            <div class="mt-2 grid grid-cols-2 gap-1.5 w-full border-t border-slate-100 pt-1.5">
                <div class="flex items-center justify-center gap-1.5 min-w-0">
                    <span class="w-5 h-5 rounded-md bg-pink-50 text-[#ec0075] flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-arrow-down text-[9px]"></i>
                    </span>
                    <div class="leading-tight">
                        <p id="live-download-speed" class="text-[10.5px] font-extrabold text-slate-900 font-mono whitespace-nowrap">{{ $downloadHuman }}</p>
                        <p class="text-[8.5px] text-slate-500">{{ __('Download') }}</p>
                    </div>
                </div>
                <div class="flex items-center justify-center gap-1.5 min-w-0 pl-1.5 border-l border-slate-100">
                    <span class="w-5 h-5 rounded-md bg-pink-50 text-[#ec0075] flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-arrow-up text-[9px]"></i>
                    </span>
                    <div class="leading-tight">
                        <p id="live-upload-speed" class="text-[10.5px] font-extrabold text-slate-900 font-mono whitespace-nowrap">{{ $uploadHuman }}</p>
                        <p class="text-[8.5px] text-slate-500">{{ __('Upload') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Active Package Banner --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#ec0075] via-[#bd1075] to-[#841268] text-white p-4 shadow-sm flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[11px] text-pink-100 flex items-center gap-1.5">
                <i class="fas fa-cube text-[10px]"></i>
                <span>{{ __('Active Package') }}</span>
            </p>
            <h3 class="mt-1 text-lg font-extrabold truncate">{{ $customer->package_display_name ?: __('Not set') }}</h3>
            <p class="text-xs text-pink-100 font-mono mt-0.5">
                {{ $pkgSpeedText }} | {{ __('Unlimited') }}
            </p>
        </div>
        <span class="px-3 py-1 rounded-full bg-white text-emerald-700 text-[11px] font-bold flex-shrink-0 shadow-xs">
            <i class="fas fa-circle-check mr-1"></i>{{ __(ucfirst((string) $customer->effective_status)) }}
        </span>
    </div>

    {{-- 3. Data & Validity Cards --}}
    <div class="grid grid-cols-2 gap-2.5">
        <div class="rounded-2xl bg-white border border-pink-100/80 p-3.5 shadow-sm flex items-center gap-3">
            <div class="w-11 h-11 rounded-full border-4 border-[#ec0075] bg-pink-50 text-[#ec0075] flex items-center justify-center font-bold text-base flex-shrink-0">
                ∞
            </div>
            <div class="min-w-0">
                <p class="text-[10.5px] text-slate-500">{{ __('Internet Data') }}</p>
                <p class="text-sm font-extrabold text-slate-900">{{ __('Unlimited') }}</p>
                <p class="text-[10px] text-slate-400 truncate">{{ __('No Fair Usage Limit') }}</p>
            </div>
        </div>

        <div class="rounded-2xl bg-white border border-pink-100/80 p-3.5 shadow-sm flex items-center gap-3">
            <div class="w-11 h-11 rounded-full border-4 border-purple-600 bg-purple-50 text-purple-700 flex items-center justify-center font-extrabold text-[11px] font-mono flex-shrink-0">
                {{ $validityPct }}%
            </div>
            <div class="min-w-0">
                <p class="text-[10.5px] text-slate-500">{{ __('Validity') }}</p>
                <p class="text-sm font-extrabold text-slate-900 truncate">
                    {{ $daysLeft !== null ? __(':count Days Left', ['count' => $daysLeft]) : __('N/A') }}
                </p>
                <p class="text-[10px] text-slate-400 truncate">{{ $customer->expiry_date?->format('d M Y') ?? '—' }}</p>
            </div>
        </div>
    </div>

    {{-- 4. This Month's Usage (Real-Time) --}}
    <div class="rounded-2xl bg-white border border-pink-100/80 p-3.5 shadow-sm space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <p class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                <i class="fas fa-chart-simple text-[#ec0075] text-xs"></i>
                <span>{{ __("This Month's Usage") }}</span>
            </p>
            <span class="text-[10.5px] font-semibold text-slate-500">{{ $monthStart }} – {{ $monthEnd }}</span>
        </div>
        <div class="grid grid-cols-3 gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-7 h-7 rounded-lg bg-pink-50 text-[#ec0075] flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-arrow-down text-[11px]"></i>
                </span>
                <div class="min-w-0">
                    <p id="live-month-dl" class="text-xs font-extrabold font-mono text-slate-900 truncate">{{ number_format($downloadGb, 2) }} GB</p>
                    <p class="text-[9.5px] text-slate-500">{{ __('Downloaded') }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2 min-w-0 border-l border-slate-100 pl-2">
                <span class="w-7 h-7 rounded-lg bg-pink-50 text-[#ec0075] flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-arrow-up text-[11px]"></i>
                </span>
                <div class="min-w-0">
                    <p id="live-month-ul" class="text-xs font-extrabold font-mono text-slate-900 truncate">{{ number_format($uploadGb, 2) }} GB</p>
                    <p class="text-[9.5px] text-slate-500">{{ __('Uploaded') }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2 min-w-0 border-l border-slate-100 pl-2">
                <span class="w-7 h-7 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-layer-group text-[11px]"></i>
                </span>
                <div class="min-w-0">
                    <p id="live-month-total" class="text-xs font-extrabold font-mono text-slate-900 truncate">{{ number_format($usedGb, 2) }} GB</p>
                    <p class="text-[9.5px] text-slate-500">{{ __('Total Usage') }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- 5. Quick Actions --}}
    <div class="grid grid-cols-4 gap-2">
        <a href="{{ route('customer.portal.invoices', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-pink-50/90 hover:bg-pink-100 border border-pink-100 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition">
            <i class="fas fa-calendar-check text-[#d80e6e] text-sm"></i>
            <span class="text-[10px] font-bold text-slate-700 leading-tight">{{ __('Pay / Extend') }}</span>
        </a>
        <a href="{{ route('customer.portal.payments', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-purple-50/90 hover:bg-purple-100 border border-purple-100 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition">
            <i class="fas fa-receipt text-purple-600 text-sm"></i>
            <span class="text-[10px] font-bold text-slate-700 leading-tight">{{ __('Payment History') }}</span>
        </a>
        <a href="{{ route('customer.portal.tickets', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-amber-50/90 hover:bg-amber-100 border border-amber-100 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition">
            <i class="fas fa-headset text-amber-600 text-sm"></i>
            <span class="text-[10px] font-bold text-slate-700 leading-tight">{{ __('Support') }}</span>
        </a>
        <a href="{{ route('customer.portal.profile', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-slate-100 hover:bg-slate-200 border border-slate-200 py-2.5 px-1.5 flex flex-col items-center justify-center gap-1.5 text-center transition">
            <i class="fas fa-user text-slate-700 text-sm"></i>
            <span class="text-[10px] font-bold text-slate-700 leading-tight">{{ __('My Account') }}</span>
        </a>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const section = document.querySelector('[data-live-url]');
    if (!section) return;
    const url = section.dataset.liveUrl;
    const poll = async () => {
        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) return;
            const d = await res.json();
            const speedEl = document.getElementById('live-current-speed');
            const dlEl = document.getElementById('live-download-speed');
            const ulEl = document.getElementById('live-upload-speed');
            const needleEl = document.getElementById('live-speed-needle');
            const sinceEl = document.getElementById('live-connected-since');
            const mDl = document.getElementById('live-month-dl');
            const mUl = document.getElementById('live-month-ul');
            const mTot = document.getElementById('live-month-total');
            if (speedEl && typeof d.current_speed_mbps === 'number') speedEl.textContent = d.current_speed_mbps.toFixed(2) + ' Mbps';
            if (dlEl && d.download_human) dlEl.textContent = d.download_human;
            if (ulEl && d.upload_human) ulEl.textContent = d.upload_human;
            if (needleEl && typeof d.needle_angle === 'number') {
                const prev = parseFloat(needleEl.dataset.angle || '-120');
                const next = Math.round(prev * 0.45 + d.needle_angle * 0.55);
                needleEl.dataset.angle = String(next);
                needleEl.style.transform = `rotate(${next}deg)`;
            }
            if (sinceEl && d.connected_since) sinceEl.textContent = d.connected_since;
            if (mDl && typeof d.download_gb === 'number') mDl.textContent = d.download_gb.toFixed(2) + ' GB';
            if (mUl && typeof d.upload_gb === 'number') mUl.textContent = d.upload_gb.toFixed(2) + ' GB';
            if (mTot && typeof d.used_gb === 'number') mTot.textContent = d.used_gb.toFixed(2) + ' GB';
        } catch (e) {}
    };
    setInterval(poll, 4000);
});
</script>
@endpush
