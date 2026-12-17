@extends('tenant.layouts.app')

@php
    $pageTitle = __('Expired Customers');
    $pageIcon = 'fa-triangle-exclamation';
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
            <div class="w-7 h-7 rounded-md bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center text-xs flex-shrink-0">
                <i class="fas {{ $pageIcon }}"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">{{ $pageTitle }}</h1>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-1.5 sm:gap-2 w-full sm:w-auto flex-shrink-0">
            @if($canSyncOnline)
            <button type="button"
                    @click="syncOnlineSessions()"
                    :disabled="isSyncing"
                    class="h-[32px] sm:h-[34px] px-2 sm:px-2.5 py-0 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold text-[11px] sm:text-xs transition inline-flex items-center justify-center gap-1.5 shadow-2xs border border-emerald-200 whitespace-nowrap cursor-pointer disabled:opacity-50">
                <i class="fas fa-satellite-dish text-emerald-600 text-[11px]" :class="{'fa-spin': isSyncing}"></i>
                <span class="truncate" x-text="isSyncing ? i18n.checking : i18n.refreshSessions">{{ __('Refresh Sessions') }}</span>
            </button>
            @endif

            @if($canBulkCollect)
            <a href="{{ route('tenant.customers.bulk-payments') }}"
               class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 py-0 rounded-md bg-purple-600 hover:bg-purple-700 text-white font-semibold text-[11px] sm:text-xs shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-layer-group text-[11px]"></i>
                <span>{{ __('Bulk Payments') }}</span>
            </a>
            @endif
        </div>
    </div>

    <div id="customer-kpi-summary">
        @include('tenant.customers.partials._kpi_strip')
    </div>
    @include('tenant.customers.partials._filter_toolbar', ['showStatusFilter' => false])
    <div id="customer-results" @click.capture="handleCustomerResultsClick($event)">
        @include('tenant.customers.partials._table', ['isOnlineRoute' => false, 'isDueRoute' => false])
    </div>
    @include('tenant.customers.partials._action_drawer')
    @include('tenant.customers.partials._modals_billing')
    @include('tenant.customers.partials._modals_diagnostics')
</div>
@endsection

@include('tenant.customers.partials._scripts', ['isOnlineRoute' => false])
