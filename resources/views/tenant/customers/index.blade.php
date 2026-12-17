@extends('tenant.layouts.app')

@php
    $isDirectRoute = request()->routeIs('tenant.customers.direct*') || ($scopeFilter ?? '') === 'isp';
    $pageTitle = $isDirectRoute ? __('ISP Direct Retail Customers') : __('All Customers (Master Database)');
    $pageIcon = $isDirectRoute ? 'fa-building-user' : 'fa-users-line';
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
            <div class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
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
            @endif

            @if($canMikrotikSync && !$isReseller)
            <button type="button"
                    @click="syncAllMikrotik()"
                    :disabled="isSyncing"
                    class="h-[32px] sm:h-[34px] px-2 sm:px-2.5 py-0 rounded-md bg-cyan-50 hover:bg-cyan-100 text-cyan-700 font-semibold text-[11px] sm:text-xs transition inline-flex items-center justify-center gap-1.5 shadow-2xs border border-cyan-200 whitespace-nowrap cursor-pointer disabled:opacity-50"
                    title="{{ __('Intelligent Two-Way Sync between MikroTik, Software DB & FreeRADIUS') }}">
                <i class="fas fa-arrows-rotate text-cyan-600 text-[11px]" :class="{'fa-spin': isSyncing}"></i>
                <span class="truncate" x-text="isSyncing ? i18n.syncing : i18n.twoWaySmartSync">{{ __('2-Way Smart Sync') }}</span>
            </button>
            @endif

            @if($canImportRouter && !$isReseller)
            <button type="button"
                    @click="openMikrotikImportModal()"
                    class="h-[32px] sm:h-[34px] px-2 sm:px-2.5 py-0 rounded-md bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold text-[11px] sm:text-xs transition inline-flex items-center justify-center gap-1.5 shadow-2xs border border-indigo-200 whitespace-nowrap cursor-pointer"
                    title="{{ __('Import / Pull existing subscriber records from MikroTik /ppp/secret') }}">
                <i class="fas fa-network-wired text-indigo-600 text-[11px]"></i>
                <span class="truncate">{{ __('Import Router') }}</span>
            </button>
            @endif

            @if($canImportCsv)
            <button type="button"
                    @click="openImportModal()"
                    class="h-[32px] sm:h-[34px] px-2 sm:px-2.5 py-0 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-700 font-semibold text-[11px] sm:text-xs transition inline-flex items-center justify-center gap-1.5 shadow-2xs border border-amber-200 whitespace-nowrap cursor-pointer"
                    title="{{ __('Bulk import subscriber records from CSV/Excel') }}">
                <i class="fas fa-file-arrow-up text-amber-600 text-[11px]"></i>
                <span>{{ __('Import CSV') }}</span>
            </button>
            @endif

            @if($canExportCustomers)
            <button type="button"
                    @click="openExportModal()"
                    class="h-[32px] sm:h-[34px] px-2 sm:px-2.5 py-0 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold text-[11px] sm:text-xs transition inline-flex items-center justify-center gap-1.5 shadow-2xs border border-emerald-200 whitespace-nowrap cursor-pointer"
                    title="{{ __('Export customer records to Excel CSV with presets and filters') }}">
                <i class="fas fa-file-arrow-down text-emerald-600 text-[11px]"></i>
                <span>{{ __('Export Data') }}</span>
            </button>
            @endif

            @if($canCreateCustomer)
            <a href="{{ route('tenant.customers.create') }}"
               class="col-span-2 sm:col-span-1 h-[32px] sm:h-[34px] px-2.5 sm:px-3.5 py-0 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-[11px] sm:text-xs shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-user-plus text-[11px]"></i>
                <span>{{ __('+ Onboard Customer') }}</span>
            </a>
            @endif
        </div>
    </div>

    <div id="customer-kpi-summary">
        @include('tenant.customers.partials._kpi_strip')
    </div>
    @if($canEditCustomer)
        <div x-show="selectedCustomerIds.length > 0" x-cloak class="flex flex-wrap items-center gap-2 bg-white rounded-md border border-cyan-200 px-2 py-1.5 shadow-2xs">
            <span class="text-xs font-semibold text-slate-700"><span x-text="selectedCustomerIds.length"></span> {{ __('selected') }}</span>
            <button type="button" @click="bulkMacLock('lock')" :disabled="isBulkMacLocking" class="h-[34px] rounded-md bg-amber-500 px-3 text-xs font-semibold text-white hover:bg-amber-600 disabled:opacity-50">{{ __('Lock MAC') }}</button>
            <button type="button" @click="bulkMacLock('unlock')" :disabled="isBulkMacLocking" class="h-[34px] rounded-md bg-emerald-600 px-3 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-50">{{ __('Unlock MAC') }}</button>
            <button type="button" @click="selectedCustomerIds = []" class="h-[34px] rounded-md border border-slate-200 px-3 text-xs font-semibold text-slate-600">{{ __('Clear') }}</button>
        </div>
    @endif
    @include('tenant.customers.partials._filter_toolbar', ['showStatusFilter' => true])
    <div id="customer-results" @click.capture="handleCustomerResultsClick($event)">
        @include('tenant.customers.partials._table', ['isOnlineRoute' => false, 'isDueRoute' => false])
    </div>
    @include('tenant.customers.partials._action_drawer')
    @include('tenant.customers.partials._modals_billing')
    @include('tenant.customers.partials._modals_diagnostics')
    @include('tenant.customers.partials._modals_import_export')
</div>
@endsection

@include('tenant.customers.partials._scripts', ['isOnlineRoute' => false])
