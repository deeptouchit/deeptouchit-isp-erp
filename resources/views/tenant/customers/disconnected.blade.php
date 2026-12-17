@extends('tenant.layouts.app')

@php
    $pageTitle = __('Disconnected Subscribers');
    $pageIcon = 'fa-plug-circle-xmark';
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
            <div class="w-7 h-7 rounded-md bg-slate-100 text-slate-600 border border-slate-200 flex items-center justify-center text-xs flex-shrink-0">
                <i class="fas {{ $pageIcon }}"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">{{ $pageTitle }}</h1>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-1.5 sm:gap-2 w-full sm:w-auto flex-shrink-0">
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
        @include('tenant.customers.partials._table', ['isOnlineRoute' => false, 'isDueRoute' => false, 'isDisconnectedRoute' => true])
    </div>
    @include('tenant.customers.partials._action_drawer')
    @include('tenant.customers.partials._modals_billing')
    @include('tenant.customers.partials._modals_diagnostics')
</div>
@endsection

@include('tenant.customers.partials._scripts', ['isOnlineRoute' => false])
