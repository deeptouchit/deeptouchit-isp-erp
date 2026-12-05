@extends('customer-portal.layouts.app')

@section('title', __('My Internet'))

@section('hero')
<div class="flex items-center justify-between gap-3 pb-3">
    <div class="min-w-0">
        <h2 class="text-lg sm:text-xl font-extrabold text-white tracking-tight">{{ __('My Internet') }}</h2>
        <p class="text-[11px] text-pink-100/95">{{ __('Manage your connection, package and usage') }}</p>
    </div>
    <div class="w-12 h-12 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center text-white flex-shrink-0 shadow-sm">
        <i class="fas fa-router text-lg"></i>
    </div>
</div>
@endsection

@section('content')
@php
    $isOnline = strtolower((string) ($customer->online_status ?? '')) === 'online';
    $isActive = strtolower((string) ($customer->effective_status ?? '')) === 'active';
    $download = $customer->package?->download_speed ?? null;
    $upload = $customer->package?->upload_speed ?? null;
    $daysLeft = $customer->expiry_date ? max(0, (int) \Carbon\Carbon::today()->diffInDays($customer->expiry_date, false)) : null;
    $validityPct = $daysLeft !== null ? min(100, max(5, (int) round(($daysLeft / 30) * 100))) : 0;
@endphp

<section class="space-y-3.5">
    {{-- 1. Connection & Speed Gauge Card --}}
    <div class="rounded-2xl bg-white border border-pink-100/80 p-4 shadow-md grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
        <div class="space-y-2.5">
            <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold {{ $isActive ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                <span class="w-2 h-2 rounded-full {{ $isOnline ? 'bg-emerald-500 animate-pulse' : ($isActive ? 'bg-emerald-500' : 'bg-rose-500') }}"></span>
                <span>{{ $isActive ? __('Connected') : ucfirst((string) $customer->effective_status) }}</span>
            </span>
            <p class="text-xs text-slate-600 leading-relaxed">
                {{ $isActive ? __('Your internet connection is active and ready to use.') : __('Your connection requires attention or bill settlement.') }}
            </p>
            <div class="flex items-center gap-2 text-[11px] text-slate-500">
                <i class="far fa-clock text-[#d80e6e]"></i>
                <span>{{ __('Connection') }}: <strong class="uppercase text-slate-700">{{ $customer->connection_type ?: 'PPPoE' }}</strong> · {{ $customer->zone?->name ?? '—' }}</span>
            </div>
        </div>

        <div class="flex flex-col items-center justify-center border-t sm:border-t-0 sm:border-l border-slate-100 pt-3 sm:pt-0 sm:pl-4">
            <div class="relative w-36 h-20 flex items-end justify-center">
                <svg viewBox="0 0 120 70" class="w-full h-full">
                    <path d="M 15 60 A 45 45 0 0 1 105 60" fill="none" stroke="#f3e8f0" stroke-width="10" stroke-linecap="round" />
                    <path d="M 15 60 A 45 45 0 0 1 96 28" fill="none" stroke="url(#speedGrad)" stroke-width="10" stroke-linecap="round" />
                    <defs>
                        <linearGradient id="speedGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#d80e6e" />
                            <stop offset="100%" stop-color="#9333ea" />
                        </linearGradient>
                    </defs>
                </svg>
                <div class="absolute bottom-0 text-center">
                    <p class="text-lg font-extrabold text-slate-900 font-mono leading-none">
                        {{ $download ? ($download . ' Mbps') : ($customer->bandwidth ?: __('N/A')) }}
                    </p>
                    <p class="text-[10px] text-slate-500 mt-0.5">{{ __('Package Speed') }}</p>
                </div>
            </div>

            <div class="mt-3 grid grid-cols-2 gap-3 w-full text-center">
                <div class="rounded-xl bg-pink-50/70 px-2.5 py-1.5">
                    <p class="text-[10px] text-slate-500"><i class="fas fa-arrow-down text-[#d80e6e] mr-1"></i>{{ __('Download') }}</p>
                    <p class="text-xs font-bold text-slate-800 font-mono">{{ $download ? ($download . ' Mbps') : '—' }}</p>
                </div>
                <div class="rounded-xl bg-purple-50/70 px-2.5 py-1.5">
                    <p class="text-[10px] text-slate-500"><i class="fas fa-arrow-up text-purple-600 mr-1"></i>{{ __('Upload') }}</p>
                    <p class="text-xs font-bold text-slate-800 font-mono">{{ $upload ? ($upload . ' Mbps') : '—' }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Active Package Banner --}}
    <div class="rounded-2xl portal-magenta-hero text-white p-4 shadow-sm flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[11px] text-pink-100 flex items-center gap-1.5">
                <i class="fas fa-cube text-[10px]"></i>
                <span>{{ __('Active Package') }}</span>
            </p>
            <h3 class="mt-1 text-lg font-extrabold truncate">{{ $customer->package_display_name ?: __('Not set') }}</h3>
            <p class="text-xs text-pink-100 font-mono mt-0.5">
                @currency($customer->monthly_bill) / {{ __('month') }} · {{ __('Unlimited') }}
            </p>
        </div>
        <span class="px-3 py-1 rounded-full bg-white text-emerald-700 text-[11px] font-bold flex-shrink-0 shadow-xs">
            <i class="fas fa-circle-check mr-1"></i>{{ ucfirst((string) $customer->effective_status) }}
        </span>
    </div>

    {{-- 3. Data & Validity Cards --}}
    <div class="grid grid-cols-2 gap-2.5">
        <div class="rounded-2xl bg-white border border-pink-100/80 p-3.5 shadow-sm flex items-center gap-3">
            <div class="w-11 h-11 rounded-full border-4 border-[#d80e6e] bg-pink-50 text-[#d80e6e] flex items-center justify-center font-bold text-base flex-shrink-0">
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

    {{-- 4. Quick Actions --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        <a href="{{ route('customer.portal.invoices', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-pink-50/90 hover:bg-pink-100 border border-pink-100 p-3 flex flex-col items-center justify-center gap-1.5 text-center transition">
            <i class="fas fa-calendar-check text-[#d80e6e] text-sm"></i>
            <span class="text-[11px] font-bold text-slate-700">{{ __('Pay / Extend') }}</span>
        </a>
        <a href="{{ route('customer.portal.payments', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-purple-50/90 hover:bg-purple-100 border border-purple-100 p-3 flex flex-col items-center justify-center gap-1.5 text-center transition">
            <i class="fas fa-receipt text-purple-600 text-sm"></i>
            <span class="text-[11px] font-bold text-slate-700">{{ __('Payment History') }}</span>
        </a>
        <a href="{{ route('customer.portal.tickets', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-amber-50/90 hover:bg-amber-100 border border-amber-100 p-3 flex flex-col items-center justify-center gap-1.5 text-center transition">
            <i class="fas fa-headset text-amber-600 text-sm"></i>
            <span class="text-[11px] font-bold text-slate-700">{{ __('Support') }}</span>
        </a>
        <a href="{{ route('customer.portal.profile', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-slate-100 hover:bg-slate-200 border border-slate-200 p-3 flex flex-col items-center justify-center gap-1.5 text-center transition">
            <i class="fas fa-user text-slate-700 text-sm"></i>
            <span class="text-[11px] font-bold text-slate-700">{{ __('My Account') }}</span>
        </a>
    </div>
</section>
@endsection
