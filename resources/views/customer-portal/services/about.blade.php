@extends('customer-portal.layouts.app')

@section('title', __('About App'))

@section('hero')
<div class="flex items-center gap-3 pb-4">
    <div class="w-12 h-12 rounded-full bg-white/20 border-2 border-white/70 text-white flex items-center justify-center text-lg shadow-sm flex-shrink-0">
        <i class="fas fa-circle-info"></i>
    </div>
    <div class="min-w-0">
        <p class="text-[11px] text-pink-100/95 leading-tight">{{ $tenant->company_name ?: $tenant->name }}</p>
        <h2 id="about-title" class="text-base sm:text-lg font-extrabold text-white truncate leading-snug">{{ __('About App') }}</h2>
        <p class="text-[11px] text-pink-100/90">{{ __('Customer Self-Care Portal') }}</p>
    </div>
</div>
@endsection

@section('content')
@php
    $appName = $globalSettings['app_name'] ?? ($globalSettings['app_short_name'] ?? config('app.name', 'SomitySoft'));
    $appVersion = $globalSettings['app_version'] ?? 'v3.2 Enterprise';
    $developedBy = $globalSettings['footer_developed_by'] ?? 'DeepTouch IT';
    $developerUrl = $globalSettings['footer_developer_url'] ?? 'https://www.deeptouchit.com';
    $copyrightText = $globalSettings['footer_copyright_text'] ?? ('© ' . date('Y') . ' DeepTouch IT. All Rights Reserved.');
@endphp

<section class="space-y-3" aria-labelledby="about-title">
    {{-- 1. Platform & Branding Card --}}
    <div class="rounded-2xl bg-white p-4 shadow-md border border-pink-100/80 space-y-3">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-10 h-10 rounded-xl bg-pink-50 text-[#c20d65] flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-shield-halved text-base"></i>
                </span>
                <div class="min-w-0">
                    <h3 class="text-sm font-extrabold text-slate-800 truncate">{{ $appName }}</h3>
                    <p class="text-[11px] text-slate-500 font-mono">{{ $appVersion }}</p>
                </div>
            </div>

            <a href="{{ route('customer.portal.dashboard', ['tenant' => $tenant->slug]) }}"
               class="inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-[#e10b72] to-[#b50966] hover:opacity-95 text-white text-[11px] font-bold px-3.5 py-1.5 shadow-sm transition whitespace-nowrap">
                <i class="fas fa-home text-[10px]"></i>
                <span>{{ __('Home') }}</span>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs pt-1">
            <div class="rounded-xl border border-pink-100 bg-pink-50/30 p-3">
                <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">{{ __('Customer ID') }}</div>
                <div class="font-bold font-mono text-slate-900 mt-0.5">{{ $customer->customer_id }}</div>
            </div>

            <div class="rounded-xl border border-pink-100 bg-pink-50/30 p-3">
                <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">{{ __('Developed By') }}</div>
                <div class="mt-0.5">
                    <a href="{{ $developerUrl }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#c20d65] hover:underline">
                        {{ $developedBy }}
                    </a>
                </div>
            </div>

            @if (!empty($tenant->phone))
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3">
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">{{ __('Helpline') }}</div>
                    <div class="font-bold text-slate-900 mt-0.5">{{ $tenant->phone }}</div>
                </div>
            @endif

            @if (!empty($tenant->email))
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3">
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">{{ __('Support Email') }}</div>
                    <div class="font-bold text-slate-900 mt-0.5 truncate">{{ $tenant->email }}</div>
                </div>
            @endif

            @if (!empty($tenant->address))
                <div class="sm:col-span-2 rounded-xl border border-slate-200/80 bg-slate-50/60 p-3">
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">{{ __('Office Address') }}</div>
                    <div class="font-medium text-slate-800 mt-0.5">{{ $tenant->address }}</div>
                </div>
            @endif
        </div>
    </div>

    {{-- 2. Available Services Card --}}
    <div class="rounded-2xl bg-white p-4 shadow-sm border border-pink-100/80">
        <div class="flex items-center gap-2 mb-2.5">
            <span class="w-7 h-7 rounded-lg bg-pink-50 text-[#c20d65] flex items-center justify-center flex-shrink-0">
                <i class="fas fa-bolt text-xs"></i>
            </span>
            <h3 class="text-xs font-extrabold uppercase tracking-wide text-slate-800">{{ __('Available Services') }}</h3>
        </div>
        <ul class="text-xs text-slate-600 space-y-2">
            <li class="flex items-start gap-2">
                <i class="fas fa-check-circle text-emerald-500 mt-0.5 text-[11px]"></i>
                <span>{{ __('Online bill payment, invoice download, and payment history tracking.') }}</span>
            </li>
            <li class="flex items-start gap-2">
                <i class="fas fa-check-circle text-emerald-500 mt-0.5 text-[11px]"></i>
                <span>{{ __('Instant package upgrade or downgrade with automatic validity calculation.') }}</span>
            </li>
            <li class="flex items-start gap-2">
                <i class="fas fa-check-circle text-emerald-500 mt-0.5 text-[11px]"></i>
                <span>{{ __('Real-time internet usage monitoring, router login shortcut, and 24/7 support tickets.') }}</span>
            </li>
        </ul>
    </div>

    {{-- 3. Official Copyright Note --}}
    <div class="rounded-2xl bg-white p-3.5 shadow-sm border border-slate-200/80 text-center text-[11px] text-slate-500">
        {{ $copyrightText }}
    </div>
</section>
@endsection
