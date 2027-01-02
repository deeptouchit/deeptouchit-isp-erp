@extends('layouts.base')

@push('styles')
<style>
    /* Global Owner Panel Unified Typography Contract */
    .owner-panel,
    .owner-panel *:not(.fa):not(.fas):not(.far):not(.fab):not(.fa-solid):not(.fa-regular):not(.fa-brands):not(code):not(pre),
    .owner-panel .font-sans,
    .owner-panel .font-serif,
    .owner-panel .font-mono {
        font-family: var(--app-font, "Baloo Da 2", "Hind Siliguri", "Source Sans 3", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif) !important;
    }

    .owner-panel .font-mono,
    .owner-panel .owner-kpi-value,
    .owner-panel .num-tabular {
        font-variant-numeric: tabular-nums;
    }

    .owner-panel .owner-kpi-card {
        font-family: var(--app-font, "Baloo Da 2", system-ui, sans-serif) !important;
    }

    .owner-panel .owner-kpi-label {
        font-size: 10px !important;
        font-weight: 600 !important;
        letter-spacing: 0.03em !important;
        line-height: 1.2 !important;
    }

    .owner-panel .owner-kpi-value {
        font-size: 14px !important;
        font-weight: 700 !important;
        line-height: 1.2 !important;
    }

    .owner-panel .owner-kpi-meta {
        font-size: 10px !important;
        font-weight: 500 !important;
        line-height: 1.2 !important;
    }

    /* Standard Compact Owner Page Header Card (Uniform across all owner views) */
    .owner-panel main div.bg-white:has(> div > h1) {
        padding: 5px !important;
        border-radius: 6px !important;
        gap: 6px !important;
    }

    .owner-panel main div.bg-white:has(> div > h1) > div:first-child > span:first-child,
    .owner-panel main div.bg-white:has(> div > h1) > div:first-child > div:first-child {
        width: 28px !important;
        height: 28px !important;
        border-radius: 6px !important;
        flex-shrink: 0 !important;
        font-size: 11px !important;
    }

    .owner-panel main div.bg-white:has(> div > h1) h1 {
        font-size: 13.5px !important;
        font-weight: 700 !important;
        line-height: 1.2 !important;
        white-space: nowrap !important;
    }

    .owner-panel main div.bg-white:has(> div > h1) a,
    .owner-panel main div.bg-white:has(> div > h1) button {
        height: 32px !important;
        min-height: 32px !important;
        font-size: 11.5px !important;
        border-radius: 6px !important;
    }

    @media (min-width: 640px) {
        .owner-panel main div.bg-white:has(> div > h1) {
            padding: 6px 12px !important;
            min-height: 46px;
            gap: 10px !important;
        }
    }
</style>
@endpush

@section('body')
@php
    app()->setLocale('en');
    $ownerUser = auth()->user();
    $globalSettings = \App\Models\Setting::whereNull('tenant_id')->pluck('value', 'key')->toArray();
    $appLogo = $globalSettings['app_logo'] ?? null;
    $appName = $globalSettings['app_name'] ?? 'SomitySoft SaaS';
    $appShortName = $globalSettings['app_short_name'] ?? 'SomitySoft';
    $unreadNotifsCount = $ownerUser
        ? app(\App\Services\NotificationScopeService::class)->ownerUnreadCount($ownerUser)
        : 0;
@endphp

<div class="owner-panel min-h-screen min-h-[100dvh] flex flex-col bg-slate-100/70 text-slate-800 text-xs antialiased"
     x-data="{ 
        mobileSidebar: false, 
        filterQuery: '' 
     }">

    <!-- Left Sidebar Partial -->
    @include('owner.layouts.partials.sidebar')

    <!-- Main Content Wrapper (Offset with 60 on Desktop) -->
    <div class="lg:pl-60 flex flex-col flex-1 min-h-screen min-h-[100dvh]">
        
        <!-- Professional Sticky Topbar Partial -->
        @include('owner.layouts.partials.topbar')

        <!-- Main Body Canvas -->
        <main class="flex-1 p-2.5 sm:p-3 bg-slate-100/70 pb-16 lg:pb-4">
            <div class="max-w-6xl mx-auto space-y-3">
                @yield('content')
            </div>
        </main>

        <!-- Compact Clean Dynamic Footer -->
        <footer class="bg-white border-t border-slate-200 px-4 sm:px-6 py-2.5 flex flex-col sm:flex-row items-center justify-between gap-1.5 text-[11px] text-slate-500">
            <div>
                {{ $globalSettings['footer_copyright_text'] ?? ('© ' . date('Y') . ' DeepTouch IT. All rights reserved.') }}
                @if(($globalSettings['show_developer_credit'] ?? '1') == '1' && !empty($globalSettings['footer_developed_by']))
                    <span class="mx-1 text-slate-300">|</span>
                    <a href="{{ $globalSettings['footer_developer_url'] ?? 'https://deeptouchit.com' }}" target="_blank" class="hover:text-blue-600 transition font-medium">
                        {{ $globalSettings['footer_developed_by'] }}
                    </a>
                @endif
            </div>
            <div class="text-[10.5px] font-mono text-slate-400">
                {{ $globalSettings['app_version'] ?? 'v3.2 Enterprise' }}
            </div>
        </footer>

    </div>

    <!-- Mobile Bottom App Bar (Compact) -->
    <nav class="lg:hidden fixed bottom-0 left-0 right-0 z-40 h-14 bg-white/95 backdrop-blur-md border-t border-slate-200 flex items-center justify-around px-2 safe-bottom">
        <a href="{{ route('owner.dashboard') }}" class="flex flex-col items-center gap-0.5 py-1 px-2 text-[10px] font-medium {{ request()->routeIs('owner.dashboard') ? 'text-blue-600 font-bold' : 'text-slate-500' }}">
            <i class="fas fa-chart-pie text-sm"></i>
            <span>Home</span>
        </a>
        <a href="{{ route('owner.tenants.index') }}" class="flex flex-col items-center gap-0.5 py-1 px-2 text-[10px] font-medium {{ request()->routeIs('owner.tenants*') ? 'text-blue-600 font-bold' : 'text-slate-500' }}">
            <i class="fas fa-building text-sm"></i>
            <span>Tenants</span>
        </a>
        <a href="{{ route('owner.domains.index') }}" class="flex flex-col items-center gap-0.5 py-1 px-2 text-[10px] font-medium {{ request()->routeIs('owner.domains*') ? 'text-blue-600 font-bold' : 'text-slate-500' }}">
            <i class="fas fa-globe text-sm"></i>
            <span>Domains</span>
        </a>
        <a href="{{ route('owner.payment-gateways.index') }}" class="flex flex-col items-center gap-0.5 py-1 px-2 text-[10px] font-medium {{ request()->routeIs('owner.payment-gateways*') ? 'text-blue-600 font-bold' : 'text-slate-500' }}">
            <i class="fas fa-credit-card text-sm"></i>
            <span>PGW</span>
        </a>
        <a href="{{ route('owner.sms-gateways.index') }}" class="flex flex-col items-center gap-0.5 py-1 px-2 text-[10px] font-medium {{ request()->routeIs('owner.sms-gateways*') ? 'text-blue-600 font-bold' : 'text-slate-500' }}">
            <i class="fas fa-comment-dots text-sm"></i>
            <span>SMS</span>
        </a>
        <button type="button" @click="mobileSidebar = true" class="flex flex-col items-center gap-0.5 py-1 px-2 text-[10px] font-medium text-slate-500">
            <i class="fas fa-bars text-sm"></i>
            <span>Menu</span>
        </button>
    </nav>

</div>
@endsection
