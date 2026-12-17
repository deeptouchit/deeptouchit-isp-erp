@extends('tenant.layouts.app')

@php
    $pageTitle = __('Live Online PPPoE Sessions');
    $pageIcon = 'fa-globe';
@endphp

@section('title', $pageTitle . ' - ' . ($tenant->company_name ?? $tenant->name))

@section('content')
<div class="space-y-3"
     x-data="customerMasterManager()"
     @scroll.window="activeMenu = null"
     @resize.window="activeMenu = null">

    @include('tenant.customers.partials._toast')

    <!-- 1. Top Header Bar (Mobile Header Card Rule) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 rounded-md bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-xs flex-shrink-0">
                <i class="fas {{ $pageIcon }}"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">{{ $pageTitle }}</h1>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-1.5 sm:gap-2 w-full sm:w-auto flex-shrink-0">
            @if($canSyncOnline)
            <button type="button"
                    @click="syncOnlineSessions()"
                    :disabled="isSyncing"
                    class="h-[32px] sm:h-[34px] px-2 sm:px-2.5 py-0 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold text-[11px] sm:text-xs transition inline-flex items-center justify-center gap-1.5 shadow-2xs border border-emerald-200 whitespace-nowrap cursor-pointer disabled:opacity-50"
                    title="{{ __('Query MikroTik and FreeRADIUS for live active PPPoE sessions') }}">
                <i class="fas fa-satellite-dish text-emerald-600 text-[11px]" :class="{'fa-spin': isSyncing}"></i>
                <span class="truncate" x-text="isSyncing ? i18n.checking : i18n.refreshSessions">{{ __('Refresh Sessions') }}</span>
            </button>

            <button type="button"
                    @click="toggleTableLiveStream()"
                    class="h-[32px] sm:h-[34px] px-2 sm:px-3 py-0 rounded-md font-semibold text-[11px] sm:text-xs transition inline-flex items-center justify-center gap-1.5 shadow-2xs border whitespace-nowrap cursor-pointer select-none"
                    :class="isTableLiveStreaming
                        ? 'bg-emerald-50 text-emerald-800 border-emerald-300 ring-2 ring-emerald-400/40 hover:bg-emerald-100'
                        : 'bg-purple-50 hover:bg-purple-100 text-purple-700 border-purple-200'"
                    title="{{ __('Click to toggle continuous real-time RX / TX bandwidth monitoring (Live 2s refresh)') }}">
                <span class="w-2 h-2 rounded-full"
                      :class="isTableLiveStreaming ? 'bg-emerald-500 animate-ping' : 'bg-purple-500'"></span>
                <i class="fas fa-chart-line text-[11px]" :class="isTableLiveStreaming ? 'text-emerald-700' : 'text-purple-600'"></i>
                <span x-text="isTableLiveStreaming ? i18n.liveRealtimeOn : i18n.checkSpeedsRxTx">{{ __('Check Speeds (RX/TX)') }}</span>
            </button>
            @endif
        </div>
    </div>

    <div id="customer-kpi-summary">
        @include('tenant.customers.partials._kpi_strip')
    </div>
    @include('tenant.customers.partials._filter_toolbar', ['showStatusFilter' => false, 'fixedOnlineScope' => true])
    <div id="customer-results" @click.capture="handleCustomerResultsClick($event)">
        @include('tenant.customers.partials._table', ['isOnlineRoute' => true, 'isDueRoute' => false])
    </div>
    @include('tenant.customers.partials._action_drawer')
    @include('tenant.customers.partials._modals_billing')
    @include('tenant.customers.partials._modals_diagnostics')
</div>
@endsection

@include('tenant.customers.partials._scripts', ['isOnlineRoute' => true])
