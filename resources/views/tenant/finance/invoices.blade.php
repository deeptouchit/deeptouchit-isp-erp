@extends('tenant.layouts.app')

@section('title', __('Customer Invoices & Bills') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
<style>
@media print {
    body * {
        visibility: hidden !important;
    }
    #printableInvoiceArea, #printableInvoiceArea * {
        visibility: visible !important;
    }
    #printableInvoiceArea {
        position: fixed !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 20px !important;
        background: #fff !important;
        z-index: 999999 !important;
    }
    .no-print {
        display: none !important;
    }
}
</style>
@endpush

@section('content')
@php
    $authUser = Auth::user();
    $canCreateInvoice = $authUser && ($authUser->hasPermission('billing.invoices_create') || $authUser->hasPermission('billing.invoices'));
    $canCollectPayment = $authUser && ($authUser->hasPermission('billing.collect') || $authUser->hasPermission('billing.collect_access'));
    $canDeleteInvoice = $authUser && ($authUser->hasPermission('billing.invoices_delete') || $authUser->hasPermission('billing.invoices'));
    $canReversePayment = $authUser && ($authUser->isOwner() || $authUser->isIspAdmin() || $authUser->isResellerAdmin() || $authUser->hasPermission('billing.payments_approve'));
    $showCatchUpBtn = auth()->user()?->canAny(['billing.catchup_access', 'billing.catchup']) && isset($uninvoicedQueueCount) && $uninvoicedQueueCount > 0;
@endphp
<div class="space-y-3"
     x-data="invoiceManager()"
     @scroll.window="activeMenu = null"
     @resize.window="activeMenu = null"
     @keydown.escape.window="activeMenu = null; viewModal.open = false">

    <!-- Toast Notification Banner -->
    <div x-show="toast.show" 
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="fixed top-4 right-4 z-50 flex items-center gap-2 px-4 py-2.5 rounded-xl shadow-lg border text-xs font-medium"
         :class="{
             'bg-emerald-50 text-emerald-800 border-emerald-200': toast.type === 'success',
             'bg-rose-50 text-rose-800 border-rose-200': toast.type === 'error',
             'bg-blue-50 text-blue-800 border-blue-200': toast.type === 'info'
         }"
         style="display: none;">
        <i class="fas text-sm" :class="{
            'fa-check-circle text-emerald-600': toast.type === 'success',
            'fa-exclamation-circle text-rose-600': toast.type === 'error',
            'fa-info-circle text-blue-600': toast.type === 'info'
        }"></i>
        <span x-text="toast.message"></span>
    </div>

    <!-- 1. Top Header Bar (Mobile Header Card Rule) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200/90 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">
                @if(($statusFilter ?? '') === 'due')
                    {{ __('Due Invoices') }}
                @elseif(($statusFilter ?? '') === 'paid')
                    {{ __('Paid Invoices') }}
                @else
                    {{ __('Customer Invoices') }}
                @endif
            </h1>
        </div>

        @if($showCatchUpBtn && ($statusFilter ?? '') !== 'paid')
        <div class="grid grid-cols-1 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <!-- Billing Catch-Up Queue Quick Link -->
            <a href="{{ route('tenant.finance.billing-catchup') }}"
               class="h-[32px] sm:h-[34px] py-0 px-2.5 sm:px-3 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 font-semibold text-[11px] sm:text-xs shadow-2xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer"
               title="{{ __(':count uninvoiced subscribers in catch-up queue', ['count' => $uninvoicedQueueCount]) }}">
                <i class="fas fa-bolt text-amber-600 text-[11px]"></i>
                <span class="truncate">{{ __('Catch-Up Queue') }}</span>
                <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-amber-600 text-white font-mono leading-none">{{ $uninvoicedQueueCount }}</span>
            </a>
        </div>
        @endif
    </div>

    <!-- 2. KPI Summary Strip (Strictly 6 Cards) -->
    <div id="invoicesKpiStrip" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <!-- Metric 1: Total Invoices -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Total Invoices') }}</span>
                <span class="text-[13px] font-bold text-slate-900 font-mono leading-tight block">{{ number_format($totalInvoicesCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-slate-50 text-slate-600 flex items-center justify-center text-[10px] border border-slate-200 flex-shrink-0">
                <i class="fas fa-receipt"></i>
            </div>
        </div>

        <!-- Metric 2: Total Billed Amount -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Billed Amount') }}</span>
                <span class="text-[13px] font-bold text-slate-900 font-mono leading-tight block truncate">@currency($totalBilledAmount)</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-600 flex items-center justify-center text-[10px] border border-cyan-100 flex-shrink-0">
                <i class="fas fa-file-invoice"></i>
            </div>
        </div>

        <!-- Metric 3: Total Collected Amount -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Collected Paid') }}</span>
                <span class="text-[13px] font-bold text-emerald-600 font-mono leading-tight block truncate">@currency($totalPaidAmount)</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] border border-emerald-100 flex-shrink-0">
                <i class="fas fa-hand-holding-dollar"></i>
            </div>
        </div>

        @if($statusFilter === 'paid' && $canViewCommissionNet)
        <!-- Metric 4: Reseller Commission -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Reseller Comm.') }}</span>
                <span class="text-[13px] font-bold text-amber-600 font-mono leading-tight block truncate">@currency($totalResellerCommission ?? 0)</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center text-[10px] border border-amber-100 flex-shrink-0">
                <i class="fas fa-handshake"></i>
            </div>
        </div>

        <!-- Metric 5: ISP Net Income -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('ISP Net') }}</span>
                <span class="text-[13px] font-bold text-cyan-700 font-mono leading-tight block truncate">@currency($totalIspNetAmount ?? ($totalPaidAmount - ($totalResellerCommission ?? 0)))</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-700 flex items-center justify-center text-[10px] border border-cyan-100 flex-shrink-0">
                <i class="fas fa-sack-dollar"></i>
            </div>
        </div>
        @else
        <!-- Metric 4: Outstanding Due -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Outstanding Due') }}</span>
                <span class="text-[13px] font-bold text-amber-600 font-mono leading-tight block truncate">@currency($totalDueAmount)</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center text-[10px] border border-amber-100 flex-shrink-0">
                <i class="fas fa-clock"></i>
            </div>
        </div>

        <!-- Metric 5: Unpaid & Overdue Count -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Unpaid Invoices') }}</span>
                <span class="text-[13px] font-bold text-rose-600 font-mono leading-tight block">{{ number_format($unpaidOverdueCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-rose-50 text-rose-600 flex items-center justify-center text-[10px] border border-rose-100 flex-shrink-0">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
        </div>
        @endif

        <!-- Metric 6: Collection Efficiency -->
        <div class="px-2.5 py-1.5 rounded-md bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Collection Rate') }}</span>
                <span class="text-[13px] font-bold text-purple-600 font-mono leading-tight block">{{ $collectionRate }}%</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-purple-50 text-purple-600 flex items-center justify-center text-[10px] border border-purple-100 flex-shrink-0">
                <i class="fas fa-chart-pie"></i>
            </div>
        </div>
    </div>

    <!-- 3. Search & Multi-Filter Toolbar (AGENTS.md Section 5 - Standard 2-Tier Architecture & Uniform h-[34px]) -->
    @php
        $activeMoreCount = collect([
            request('package_id') && request('package_id') !== 'all' ? request('package_id') : null,
            request('collector_id') && request('collector_id') !== 'all' ? request('collector_id') : null,
            request('date_from'),
            request('date_to'),
        ])->filter()->count();
        $isMoreOpen = $activeMoreCount > 0;
        $totalFilterControls = 3; // search, period, per_page
        $totalFilterControls += !empty($allResellers) && $allResellers->count() > 0 ? 1 : 0;
        $totalFilterControls += !empty($availableMonths) && count($availableMonths) > 0 ? 1 : 0;
        $totalFilterControls += !empty($allPackages) && $allPackages->count() > 0 ? 1 : 0;
        $totalFilterControls += !empty($allCollectors) && $allCollectors->count() > 0 ? 1 : 0;
        // Date range controls (date_from, date_to) are always rendered in the secondary tier.
        $totalFilterControls += 2;
    @endphp
    <x-owner.filter-toolbar
        :action="route('tenant.finance.invoices')"
        :reset-url="request()->filled('status') ? route('tenant.finance.invoices', ['status' => request('status')]) : route('tenant.finance.invoices')"
        form-id="finance-invoices-filter-form"
        :show-more-button="$totalFilterControls > 4"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[130px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors pointer-events-none" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="search" name="search" x-model="searchQuery" autocomplete="off" aria-label="{{ __('Search') }}" placeholder="{{ __('Search invoice #, customer, mobile...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:outline-none transition shadow-2xs">
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="{{ __('Clear Search') }}" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer p-0.5 rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500/40">
                    <i class="fas fa-times-circle" aria-hidden="true"></i>
                </button>
            </div>
            @if(request()->filled('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            @if(!empty($allResellers) && $allResellers->count() > 0)
                <select name="reseller_id" aria-label="{{ __('Filter by Owner / Reseller') }}" class="h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:outline-none transition shadow-2xs w-full md:w-36 xl:w-40 flex-shrink-0">
                    <option value="all">{{ __('All Owners (ISP + Reseller)') }}</option>
                    <option value="isp" {{ request('reseller_id') === 'isp' ? 'selected' : '' }}>{{ __('ISP Own Customers') }}</option>
                    @foreach($allResellers as $res)
                        <option value="{{ $res->id }}" {{ (string) request('reseller_id') === (string) $res->id ? 'selected' : '' }}>{{ $res->name }}</option>
                    @endforeach
                </select>
            @endif
            @if(!empty($availableMonths) && count($availableMonths) > 0)
                <select name="month" aria-label="{{ __('Filter by Billing Month') }}" class="h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:outline-none transition shadow-2xs w-full md:w-28 xl:w-32 flex-shrink-0">
                    <option value="all">{{ __('All Months') }}</option>
                    @foreach($availableMonths as $m)
                        @php
                            try {
                                $mLabel = \Carbon\Carbon::createFromFormat('Y-m', $m)->translatedFormat('M Y');
                            } catch (\Throwable $e) {
                                $mLabel = $m;
                            }
                        @endphp
                        <option value="{{ $m }}" {{ request('month', 'all') === $m ? 'selected' : '' }}>{{ $mLabel }}</option>
                    @endforeach
                </select>
            @endif
            <select name="period" aria-label="{{ __('Filter by Period') }}" class="h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:outline-none transition shadow-2xs w-full md:w-28 flex-shrink-0">
                <option value="all" {{ request('period', 'all') === 'all' ? 'selected' : '' }}>{{ __('All Time') }}</option>
                <option value="today" {{ request('period') === 'today' ? 'selected' : '' }}>{{ __('Today') }}</option>
                <option value="yesterday" {{ request('period') === 'yesterday' ? 'selected' : '' }}>{{ __('Yesterday') }}</option>
                <option value="this_week" {{ request('period') === 'this_week' ? 'selected' : '' }}>{{ __('This Week') }}</option>
                <option value="this_month" {{ request('period') === 'this_month' ? 'selected' : '' }}>{{ __('This Month') }}</option>
                <option value="last_month" {{ request('period') === 'last_month' ? 'selected' : '' }}>{{ __('Last Month') }}</option>
            </select>
            <select name="per_page" aria-label="{{ __('Items per page') }}" onchange="this.form.submit()" class="h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:outline-none transition shadow-2xs w-full md:w-24 flex-shrink-0">
                <option value="15" {{ request('per_page', 20) == 15 ? 'selected' : '' }}>15 / {{ __('page') }}</option>
                <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                <option value="50" {{ request('per_page', 20) == 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                <option value="100" {{ request('per_page', 20) == 100 ? 'selected' : '' }}>100 / {{ __('page') }}</option>
                <option value="250" {{ request('per_page', 20) == 250 ? 'selected' : '' }}>250 / {{ __('page') }}</option>
                <option value="500" {{ request('per_page', 20) == 500 ? 'selected' : '' }}>500 / {{ __('page') }}</option>
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            @if(!empty($allPackages) && $allPackages->count() > 0)
                <select name="package_id" aria-label="{{ __('Filter by Package') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:outline-none transition shadow-2xs w-full sm:w-44">
                    <option value="all">{{ __('All Packages') }}</option>
                    @foreach($allPackages as $pkg)
                        <option value="{{ $pkg->id }}" {{ (string) request('package_id') === (string) $pkg->id ? 'selected' : '' }}>{{ $pkg->name }}</option>
                    @endforeach
                </select>
            @endif
            @if(!empty($allCollectors) && $allCollectors->count() > 0)
                <select name="collector_id" aria-label="{{ __('Filter by Collector') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:outline-none transition shadow-2xs w-full sm:w-44">
                    <option value="all">{{ __('All Collectors') }}</option>
                    @foreach($allCollectors as $col)
                        <option value="{{ $col->id }}" {{ (string) request('collector_id') === (string) $col->id ? 'selected' : '' }}>{{ $col->name }}</option>
                    @endforeach
                </select>
            @endif
            <input type="date" name="date_from" aria-label="{{ __('From Date') }}" title="{{ __('From Date') }}" value="{{ request('date_from') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:outline-none transition shadow-2xs w-full sm:w-36">
            <input type="date" name="date_to" aria-label="{{ __('To Date') }}" title="{{ __('To Date') }}" value="{{ request('date_to') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:outline-none transition shadow-2xs w-full sm:w-36">
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    @php
        $isDueOnly = in_array(request('status'), ['due', 'unpaid', 'overdue']);
        $isPaidOnly = request('status') === 'paid';
    @endphp
    <!-- 4. Master Table (<table class="saas-table"> Pure CSS System) -->
    <div id="invoicesTableCard" class="bg-white rounded-md border border-slate-200/90 overflow-hidden shadow-2xs">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center no-sort">#</th>
                        @if(!$isDueOnly)
                            <th class="text-center font-semibold">{{ __('Paid') }}</th>
                        @endif
                        <th class="text-center font-semibold">{{ __('Inv #') }}</th>
                        <th class="text-center font-semibold">{{ __('Month') }}</th>
                        <th class="text-center font-semibold">{{ __('Cust ID') }}</th>
                        <th class="text-center font-semibold">{{ __('Cust') }}</th>
                        <th class="text-center font-semibold">{{ __('Area') }}</th>
                        <th class="text-center font-semibold">{{ __('Partner') }}</th>
                        <th class="text-center font-semibold">{{ __('Pkg') }}</th>
                        <th class="text-center font-semibold">{{ __('Bill') }}</th>
                        <th class="text-center font-semibold">{{ __('Paid') }}</th>
                        @if($isDueOnly)
                            <th class="text-center font-semibold">{{ __('Due') }}</th>
                        @endif
                        @if(!$isDueOnly)
                            @if($canViewCommissionNet)
                                <th class="text-center font-semibold">{{ __('Comm.') }}</th>
                                <th class="text-center font-semibold">{{ __('Net') }}</th>
                            @endif
                            <th class="text-center font-semibold">{{ __('Collector') }}</th>
                        @endif
                        @if(!$isPaidOnly)
                            <th class="text-center font-semibold no-sort">{{ __('Status') }}</th>
                        @endif
                        <th class="w-14 text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr x-show="searchQuery && totalMatchingRows === 0" x-cloak class="no-record-row">
                        <td colspan="{{ $isDueOnly ? 13 : ($isPaidOnly ? 15 : 16) }}" class="text-center py-6 text-slate-500 bg-slate-50/50">
                            <i class="fas fa-spinner fa-spin text-cyan-600 mr-1.5" x-show="isSearching"></i>
                            <i class="fas fa-search text-slate-400 mr-1.5" x-show="!isSearching"></i>
                            <span class="text-xs font-medium">{{ __('No matching invoices found on this page. Searching entire database...') }}</span>
                        </td>
                    </tr>
                    @forelse($invoices as $inv)
                        @php
                            $statusBadge = $inv->status_badge;
                            $invData = [
                                'id' => $inv->id,
                                'invoice_no' => $inv->invoice_no,
                                'billing_month' => $inv->billing_month,
                                'formatted_month' => $inv->formatted_month,
                                'customer_id' => $inv->customer_id,
                                'customer_name' => $inv->customer?->name ?? __('Unknown'),
                                'customer_username' => $inv->customer?->username ?? '--',
                                'customer_phone' => $inv->customer?->phone ?? '--',
                                'package_name' => $inv->mikrotik_package_name,
                                'commercial_package' => $inv->package_name ?: ($inv->package?->package_name ?? $inv->mikrotik_package_name),
                                'total_payable' => (float) $inv->total_payable,
                                'paid_amount' => (float) $inv->paid_amount,
                                'due_amount' => (float) $inv->due_amount,
                                'due_date' => $inv->due_date ? $inv->due_date->format('Y-m-d') : '',
                                'status' => $inv->status,
                            ];
                        @endphp
                        <tr>
                            <!-- 1. Index -->
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">
                                {{ $invoices->firstItem() + $loop->index }}
                            </td>

                            @if(!$isDueOnly)
                            <!-- Paid At -->
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap text-xs">
                                @if($inv->paid_at)
                                    <span class="inline-flex items-center gap-1 text-slate-700">
                                        <i class="fas fa-clock text-emerald-600 text-[10px]"></i>
                                        <span>{{ \Carbon\Carbon::parse($inv->paid_at)->translatedFormat('d M Y, h:i A') }}</span>
                                    </span>
                                @else
                                    <span class="text-slate-400 font-sans">—</span>
                                @endif
                            </td>
                            @endif

                            <!-- 2. Invoice # (Clickable -> Unified Print Invoice in New Tab) -->
                            <td class="text-left font-mono text-cyan-800 font-bold whitespace-nowrap">
                                <a href="{{ route('tenant.finance.invoices.print', $inv->id) }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="hover:underline hover:text-cyan-600 cursor-pointer inline-flex items-center gap-1"
                                   title="{{ __('Open & print customer bill invoice') }}">
                                    <i class="fas fa-file-invoice text-[10px] text-cyan-600"></i>
                                    <span>{{ substr((string) $inv->invoice_no, -5) }}</span>
                                </a>
                            </td>

                            <!-- Billing Month -->
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap text-xs">
                                @if($inv->billing_month)
                                    {{ \Carbon\Carbon::createFromFormat('Y-m', $inv->billing_month)->translatedFormat('M Y') }}
                                @else
                                    —
                                @endif
                            </td>

                            <!-- 3. Cust ID -->
                            <td class="text-center font-mono font-bold text-slate-800 text-xs whitespace-nowrap">
                                {{ $inv->customer?->customer_id ?: ($inv->customer?->username ?? '—') }}
                            </td>

                            <!-- 4. Customer -->
                            <td class="font-medium text-slate-900 whitespace-nowrap text-xs">
                                @if($inv->customer)
                                    <a href="{{ route('tenant.customers.show', $inv->customer->id) }}" class="hover:underline hover:text-cyan-700">
                                        {{ $inv->customer->name ?: $inv->customer->username }}
                                    </a>
                                @else
                                    <span class="text-slate-400 font-sans">{{ __('Deleted Subscriber') }}</span>
                                @endif
                            </td>

                            <!-- 6. Area -->
                            <td class="text-slate-700 whitespace-nowrap text-xs">
                                {{ (is_object($inv->customer?->zone) ? ($inv->customer->zone->name ?? '') : $inv->customer?->zone) ?: ($inv->customer?->coverageZone?->name ?: ($inv->customer?->address ?: '—')) }}
                            </td>

                            <!-- 7. Partner -->
                            <td class="text-center font-mono whitespace-nowrap text-xs">
                                @if($inv->reseller)
                                    <span class="inline-flex items-center gap-1 text-cyan-800 font-semibold" title="{{ $inv->reseller->name }}">
                                        <i class="fas fa-handshake text-cyan-600 text-[10px]"></i>
                                        <span>{{ $inv->reseller->code ?: $inv->reseller->name }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-slate-600 font-medium" title="{{ __('HQ Direct Retail') }}">
                                        <i class="fas fa-building text-slate-400 text-[10px]"></i>
                                        <span>{{ __('Direct') }}</span>
                                    </span>
                                @endif
                            </td>

                            <!-- 8. Package -->
                            <td class="font-medium text-slate-800 whitespace-nowrap text-xs">
                                {{ $inv->mikrotik_package_name }}
                            </td>

                            <!-- 9. Total Payable -->
                            <td class="text-right font-mono font-semibold text-slate-800 whitespace-nowrap text-xs">
                                @currency($inv->total_payable)
                            </td>

                            <!-- 10. Paid -->
                            <td class="text-right font-mono font-semibold text-emerald-600 whitespace-nowrap text-xs">
                                @currency($inv->paid_amount)
                            </td>

                            @if($isDueOnly)
                                <!-- 10a. Outstanding Due -->
                                <td class="text-right font-mono font-semibold text-amber-700 whitespace-nowrap text-xs">
                                    @currency($inv->due_amount)
                                </td>
                            @endif

                            @if(!$isDueOnly)
                            @if($canViewCommissionNet)
                                <!-- 10b. Reseller Commission -->
                                <td class="text-right font-mono font-semibold {{ ($inv->reseller_commission ?? 0) > 0 ? 'text-amber-700' : 'text-slate-400' }} whitespace-nowrap text-xs">
                                    @currency($inv->reseller_commission ?? 0)
                                </td>

                                <!-- 10c. ISP Net -->
                                <td class="text-right font-mono font-semibold text-cyan-700 whitespace-nowrap text-xs">
                                    @currency($inv->reseller_id ? ($inv->isp_net_amount ?? max(0, (float) $inv->paid_amount - (float) ($inv->reseller_commission ?? 0))) : $inv->paid_amount)
                                </td>
                            @endif

                            <!-- 11. Collector (Visible for Paid and All Invoices) -->
                            <td class="text-center whitespace-nowrap text-xs">
                                @php
                                    $collectedBy = $inv->payments->first()?->collector_display_name
                                        ?: ($inv->creator?->name ?: __('Direct / System'));
                                @endphp
                                <span class="inline-flex items-center gap-1 font-medium text-slate-800">
                                    <i class="fas fa-user-check text-[10px] text-cyan-600"></i>
                                    <span>{{ $collectedBy }}</span>
                                </span>
                            </td>
                            @endif

                            @if(!$isPaidOnly)
                            <!-- 12. Status -->
                            <td class="text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold border {{ $statusBadge['class'] }} shadow-2xs">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                                    <span>{{ $statusBadge['label'] }}</span>
                                </span>
                            </td>
                            @endif

                            <!-- Action -->
                            <td class="text-center whitespace-nowrap">
                                <button type="button" 
                                        @click="toggleMenu({{ Js::from($invData) }}, $event)" 
                                        class="w-6 h-6 rounded-md hover:bg-slate-100 text-slate-400 hover:text-slate-700 transition cursor-pointer inline-flex items-center justify-center">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr class="no-record-row">
                        <td colspan="{{ $isDueOnly ? 13 : ($isPaidOnly ? 15 : 16) }}" class="text-center py-10 text-slate-400">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 mx-auto flex items-center justify-center text-base border border-amber-100 shadow-2xs">
                                        <i class="fas fa-file-invoice"></i>
                                    </div>
                                    <h3 class="text-xs font-semibold text-slate-800">{{ __('No Invoices Found') }}</h3>
                                    <p class="text-[11px] text-slate-500">{{ __('No customer invoices matched your selected filters.') }}</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($invoices->hasPages())
            <div class="px-3 py-2 border-t border-slate-200 bg-slate-50/50">
                {{ $invoices->links() }}
            </div>
        @endif
    </div>

    <!-- 5. Floating Action Dropdown Menu -->
    <div x-show="activeMenu !== null"
         x-cloak
         @click.outside="activeMenu = null"
         :style="{ top: menuPos.top, bottom: menuPos.bottom, right: menuPos.right, left: menuPos.left }"
         class="fixed z-50 w-48 bg-white rounded-lg shadow-2xl border border-slate-200 py-1 text-left text-xs divide-y divide-slate-100"
         style="display: none;">

        <div class="py-1">
            <!-- View Invoice Details -->
            <button type="button"
                    @click="const item = activeMenu; activeMenu = null; openViewModal(item.id)"
                    class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-eye text-cyan-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('View Bill Details') }}</span>
            </button>
            <!-- Print Invoice (New Tab) -->
            <button type="button"
                    @click="const item = activeMenu; activeMenu = null; window.open(`{{ url('/admin/finance/invoices') }}/${item.id}/print`, '_blank', 'noopener')"
                    class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-print text-cyan-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('Print Invoice') }}</span>
            </button>

            @if($canCollectPayment)
            <!-- Receive Payment (if due exists — Unified Collect Interface) -->
            <template x-if="activeMenu && activeMenu.due_amount > 0 && activeMenu.customer_id">
                <a :href="'{{ url('admin/collector/collect') }}/' + activeMenu.customer_id + '?invoice_id=' + activeMenu.id + '&return_to=invoices'"
                   @click="activeMenu = null"
                   class="w-full px-3 py-1.5 hover:bg-slate-50 text-emerald-700 font-semibold flex items-center gap-2 transition text-left cursor-pointer">
                    <i class="fas fa-hand-holding-dollar text-emerald-600 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Receive Payment') }}</span>
                </a>
            </template>
            @endif
        </div>

        @if($canReversePayment)
        <div class="py-1" x-show="activeMenu && Number(activeMenu.paid_amount) > 0 && activeMenu.status !== 'cancelled'">
            <button type="button"
                    @click="const item = activeMenu; activeMenu = null; reverseInvoicePayment(item)"
                    class="w-full px-3 py-1.5 hover:bg-rose-50 text-rose-600 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-rotate-left text-rose-500 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('Reverse / Unpay Payment') }}</span>
            </button>
        </div>
        @endif

        @if($canDeleteInvoice)
        <div class="py-1" x-show="activeMenu && activeMenu.paid_amount == 0">
            <!-- Cancel Invoice -->
            <template x-if="activeMenu && activeMenu.status !== 'cancelled' && activeMenu.paid_amount == 0">
                <button type="button"
                        @click="const item = activeMenu; activeMenu = null; cancelInvoice(item.id, item.invoice_no)"
                        class="w-full px-3 py-1.5 hover:bg-slate-50 text-amber-700 flex items-center gap-2 transition text-left cursor-pointer">
                    <i class="fas fa-ban text-amber-500 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Cancel Invoice') }}</span>
                </button>
            </template>

            <!-- Delete Invoice (Unpaid Only) -->
            <template x-if="activeMenu && activeMenu.paid_amount == 0">
                <button type="button"
                        @click="const item = activeMenu; activeMenu = null; deleteInvoice(item.id, item.invoice_no)"
                        class="w-full px-3 py-1.5 hover:bg-rose-50 text-rose-600 flex items-center gap-2 transition text-left cursor-pointer">
                    <i class="fas fa-trash-can text-rose-500 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Delete Invoice') }}</span>
                </button>
            </template>
        </div>
        @endif
    </div>

    <!-- 9. Production-Grade Natural Modal: Full Printable Invoice & POS Receipt Modal -->
    <div x-show="viewModal.open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4 bg-slate-900/40 backdrop-blur-xs"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         style="display: none;">
        
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-2xl overflow-hidden"
             @click.away="viewModal.open = false"
             x-transition:enter="transition ease-out duration-200 transform"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150 transform"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            
            <!-- Soft Header -->
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between no-print">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0 shadow-2xs">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800" x-text="i18n.invoiceLabel.replace(':invoice', viewModal.invoice?.invoice_no || '')"></h3>
                        <p class="text-[10.5px] text-slate-500 font-normal" x-text="viewModal.invoice?.formatted_month || ''"></p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" 
                            @click="if(viewModal.invoice?.id) window.open(`{{ url('/admin/finance/invoices') }}/${viewModal.invoice.id}/print`, '_blank', 'noopener')"
                            class="px-2.5 py-1 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-[11px] font-medium shadow-2xs transition inline-flex items-center gap-1 cursor-pointer">
                        <i class="fas fa-print text-[10px]"></i>
                        <span>{{ __('Print Invoice') }}</span>
                    </button>
                    <button type="button" 
                            @click="viewModal.open = false" 
                            class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>
            </div>

            <!-- Invoice Printable Document Area -->
            <div id="printableInvoiceArea" class="p-3.5 sm:p-6 text-xs max-h-[75vh] overflow-y-auto space-y-4 bg-white">

                <!-- Invoice Top Branding & Meta -->
                <div class="flex flex-col sm:flex-row justify-between items-start gap-3 border-b border-slate-200 pb-3 sm:pb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 tracking-tight" x-text="viewModal.invoice?.company_name"></h2>
                        <p class="text-[11px] text-slate-500" x-text="viewModal.invoice?.company_address || i18n.ispFallback"></p>
                        <p class="text-[11px] text-slate-500" x-text="i18n.hotlineLabel.replace(':phone', viewModal.invoice?.company_phone || '--')"></p>
                    </div>
                    <div class="sm:text-right space-y-0.5">
                        <span class="inline-block px-2.5 py-0.5 rounded text-[10.5px] font-bold uppercase tracking-wider mb-1 border"
                              :class="viewModal.invoice?.status_badge?.class"
                              x-text="viewModal.invoice?.status_badge?.label">
                        </span>
                        <p class="font-mono text-xs font-bold text-slate-900" x-text="i18n.invLabel.replace(':invoice', viewModal.invoice?.invoice_no || '')"></p>
                        <p class="text-[11px] text-slate-500" x-text="i18n.issueDateLabel.replace(':date', viewModal.invoice?.issue_date || '--')"></p>
                        <p class="text-[11px] text-slate-500" x-text="i18n.dueDateLabel.replace(':date', viewModal.invoice?.due_date || '--')"></p>
                    </div>
                </div>

                <!-- Billed To Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 p-3 bg-slate-50 rounded-lg border border-slate-200/80">
                    <div class="space-y-0.5">
                        <span class="text-[9.5px] uppercase font-bold text-slate-400 block tracking-wider">{{ __('Billed To (Subscriber)') }}</span>
                        <p class="text-xs font-bold text-slate-900" x-text="viewModal.invoice?.customer_name"></p>
                        <p class="font-mono text-[11px] text-slate-700" x-text="i18n.userIdLabel.replace(':code', viewModal.invoice?.customer_code || '').replace(':username', viewModal.invoice?.customer_username || '')"></p>
                        <p class="font-mono text-[11px] text-slate-600" x-text="i18n.mobileLabel.replace(':phone', viewModal.invoice?.customer_phone || '--')"></p>
                    </div>

                    <div class="space-y-0.5 sm:text-right">
                        <span class="text-[9.5px] uppercase font-bold text-slate-400 block tracking-wider">{{ __('Service Scope & Area') }}</span>
                        <p class="text-xs font-semibold text-slate-800" x-text="viewModal.invoice?.reseller_name"></p>
                        <p class="text-[11px] text-slate-600" x-text="i18n.zoneLabel.replace(':zone', viewModal.invoice?.customer_zone || '--')"></p>
                        <p class="text-[11px] text-slate-500" x-text="viewModal.invoice?.customer_address || ''"></p>
                    </div>
                </div>

                <!-- Invoice Line Items Table -->
                <div class="border border-slate-200 rounded-lg overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-700">
                            <tr>
                                <th class="p-2.5 font-semibold">{{ __('Service Description') }}</th>
                                <th class="p-2.5 font-semibold text-center">{{ __('Billing Period') }}</th>
                                <th class="p-2.5 font-semibold text-right">{{ __('Amount (:currency)', ['currency' => $currencySymbol ?? '৳']) }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-800">
                            <tr>
                                <td class="p-2.5">
                                    <span class="font-semibold text-slate-900 block" x-text="viewModal.invoice?.package_name"></span>
                                    <span class="text-[10.5px] text-slate-500 block">{{ __('Monthly Broadband Internet Subscription Fee') }}</span>
                                </td>
                                <td class="p-2.5 text-center font-mono" x-text="viewModal.invoice?.formatted_month"></td>
                                <td class="p-2.5 text-right font-mono font-semibold" x-text="Number(viewModal.invoice?.amount || 0).toFixed(2)"></td>
                            </tr>
                            <template x-if="Number(viewModal.invoice?.vat_tax || 0) > 0">
                                <tr>
                                    <td colspan="2" class="p-2 text-right text-slate-600">{{ __('VAT / Tax:') }}</td>
                                    <td class="p-2 text-right font-mono text-slate-700" x-text="'+ ' + Number(viewModal.invoice?.vat_tax || 0).toFixed(2)"></td>
                                </tr>
                            </template>
                            <template x-if="Number(viewModal.invoice?.discount || 0) > 0">
                                <tr>
                                    <td colspan="2" class="p-2 text-right text-slate-600">{{ __('Special Discount / Waiver:') }}</td>
                                    <td class="p-2 text-right font-mono text-emerald-600" x-text="'- ' + Number(viewModal.invoice?.discount || 0).toFixed(2)"></td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot class="border-t-2 border-slate-200 bg-slate-50/70 font-semibold text-slate-900">
                            <tr>
                                <td colspan="2" class="p-2.5 text-right uppercase tracking-wider text-[10.5px]">{{ __('Total Net Payable:') }}</td>
                                <td class="p-2.5 text-right font-mono text-sm font-bold text-cyan-900" x-text="currencySymbol + ' ' + Number(viewModal.invoice?.total_payable || 0).toFixed(2)"></td>
                            </tr>
                            <tr>
                                <td colspan="2" class="p-2 text-right text-emerald-700">{{ __('Total Paid:') }}</td>
                                <td class="p-2 text-right font-mono text-emerald-700" x-text="currencySymbol + ' ' + Number(viewModal.invoice?.paid_amount || 0).toFixed(2)"></td>
                            </tr>
                            <tr class="bg-amber-50/50">
                                <td colspan="2" class="p-2.5 text-right text-amber-900 font-bold uppercase tracking-wider text-[10.5px]">{{ __('Remaining Due Balance:') }}</td>
                                <td class="p-2.5 text-right font-mono text-sm font-bold text-amber-700" x-text="currencySymbol + ' ' + Number(viewModal.invoice?.due_amount || 0).toFixed(2)"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Payment Details (if paid) -->
                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200/80 text-[11px] text-slate-600 space-y-1" x-show="viewModal.invoice?.paid_amount > 0">
                    <p><span class="font-semibold text-slate-800">{{ __('Payment Channel:') }}</span> <span x-text="viewModal.invoice?.payment_method || i18n.cashFallback"></span></p>
                    <p><span class="font-semibold text-slate-800">{{ __('Payment Recorded:') }}</span> <span x-text="viewModal.invoice?.paid_at || '--'"></span></p>
                </div>

                <!-- Footer Signatures -->
                <div class="pt-6 flex justify-between items-end text-slate-400 text-[10.5px]">
                    <div>
                        <div class="w-32 border-b border-slate-300 mb-1"></div>
                        <p>{{ __('Customer Signature') }}</p>
                    </div>
                    <div class="text-right">
                        <div class="w-36 border-b border-slate-300 mb-1"></div>
                        <p>{{ __('Authorized Officer Signature') }}</p>
                    </div>
                </div>

            </div>

            <!-- Modal Footer (No Print) -->
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 grid grid-cols-2 sm:flex sm:items-center sm:justify-between gap-2 no-print">
                <button type="button"
                        @click="viewModal.open = false"
                        class="h-[36px] border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 rounded-lg transition shadow-2xs inline-flex items-center justify-center cursor-pointer whitespace-nowrap">
                    {{ __('Close') }}
                </button>

                <button type="button"
                        @click="if(viewModal.invoice?.id) window.open(`{{ url('/admin/finance/invoices') }}/${viewModal.invoice.id}/print`, '_blank', 'noopener')"
                        class="h-[36px] bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs px-4 rounded-lg transition inline-flex items-center justify-center gap-1.5 shadow-xs cursor-pointer whitespace-nowrap">
                    <i class="fas fa-print text-[11px]"></i>
                    <span>{{ __('Print Bill') }}</span>
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function invoiceManager() {
    return {
        activeMenu: null,
        menuPos: { top: 'auto', bottom: 'auto', right: '10px', left: 'auto' },
        currencySymbol: @json($currencySymbol ?? '৳'),
        i18n: {
            ispFallback: @json(__('Internet Service Provider')),
            hotlineLabel: @json(__('Hotline: :phone')),
            invLabel: @json(__('INV: :invoice')),
            issueDateLabel: @json(__('Issue Date: :date')),
            dueDateLabel: @json(__('Due Date: :date')),
            userIdLabel: @json(__('User ID: :code (:username)')),
            mobileLabel: @json(__('Mobile: :phone')),
            zoneLabel: @json(__('Zone: :zone')),
            cashFallback: @json(__('Cash')),
            failedLoadDetails: @json(__('Failed to load invoice details.')),
            networkErrorLoading: @json(__('Network error loading invoice.')),
            cancelInvoiceTitle: @json(__('Cancel Invoice?')),
            cancelInvoiceText: @json(__('Are you sure you want to cancel invoice #:invoice?')),
            yesCancelInvoice: @json(__('Yes, Cancel Invoice')),
            noKeep: @json(__('No, Keep')),
            invoiceCancelledTitle: @json(__('Invoice Cancelled')),
            failedCancelInvoice: @json(__('Failed to cancel invoice.')),
            networkErrorCancelling: @json(__('Network error cancelling invoice.')),
            deleteInvoiceTitle: @json(__('Delete Invoice?')),
            deleteInvoiceText: @json(__('Are you sure you want to permanently delete invoice #:invoice? This action cannot be undone.')),
            yesDeletePermanently: @json(__('Yes, Delete Permanently')),
            cancelBtn: @json(__('Cancel')),
            invoiceDeletedTitle: @json(__('Invoice Deleted')),
            failedDeleteInvoice: @json(__('Failed to delete invoice.')),
            networkErrorDeleting: @json(__('Network error deleting invoice.')),
            reversePaymentTitle: @js(__('Reverse Payment & Mark Unpaid?')),
            reversePaymentText: @js(__('This will void collected payment(s) for invoice #:invoice (:amount), restore customer due, revert reseller wallet/commission, and record an audit log.')),
            reverseReasonLabel: @js(__('Reason for reversal (required)')),
            reverseReasonPlaceholder: @js(__('e.g., Accidental payment recorded yesterday')),
            reverseReasonRequired: @js(__('Please enter a reason (at least 3 characters).')),
            yesReversePayment: @js(__('Yes, Reverse Payment')),
            paymentReversedTitle: @js(__('Payment Reversed')),
            failedReversePayment: @js(__('Failed to reverse payment.')),
            networkErrorReversing: @js(__('Network error reversing payment.'))
        },

        isReversing: false,

        showMoreFilters: {{ $isMoreOpen ? 'true' : 'false' }},
        searchQuery: @json($search ?? ''),
        searchDebounceTimer: null,
        totalMatchingRows: null,
        isSearching: false,

        init() {
            if (this.searchQuery) {
                this.$nextTick(() => {
                    this.filterRowsOnly(this.searchQuery);
                    const input = document.getElementById('invoiceSearchInput');
                    if (input) {
                        input.focus();
                        input.setSelectionRange(input.value.length, input.value.length);
                    }
                });
            }
        },

        handleLiveSearch(val) {
            this.searchQuery = val;
            this.filterRowsOnly(val);
        },

        filterRowsOnly(val) {
            const term = (val || '').trim().toLowerCase();
            const rows = document.querySelectorAll('.saas-table tbody tr:not(.no-record-row)');
            let matchCount = 0;
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                const matches = !term || text.includes(term);
                row.style.display = matches ? '' : 'none';
                if (matches) matchCount++;
            });
            this.totalMatchingRows = term ? matchCount : null;
        },

        async fetchData() {
            const form = document.getElementById('invoiceFilterForm');
            if (!form) return;
            const formData = new FormData(form);
            const params = new URLSearchParams(formData);
            const url = `${form.action}?${params.toString()}`;

            this.isSearching = true;
            try {
                const res = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (res.ok) {
                    const html = await res.text();
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');

                    // Smoothly replace Table Card without page reload
                    const newTable = doc.querySelector('#invoicesTableCard');
                    const curTable = document.querySelector('#invoicesTableCard');
                    if (newTable && curTable) {
                        curTable.innerHTML = newTable.innerHTML;
                    }

                    // Smoothly update KPI Stats Strip
                    const newKpi = doc.querySelector('#invoicesKpiStrip');
                    const curKpi = document.querySelector('#invoicesKpiStrip');
                    if (newKpi && curKpi) {
                        curKpi.innerHTML = newKpi.innerHTML;
                    }

                    this.filterRowsOnly(this.searchQuery);
                    window.history.replaceState({}, '', url);
                }
            } catch (err) {
                console.error('Invoice live search error:', err);
            } finally {
                this.isSearching = false;
            }
        },

        clearLiveSearch() {
            this.searchQuery = '';
            clearTimeout(this.searchDebounceTimer);
            const input = document.getElementById('invoiceSearchInput');
            if (input) input.value = '';
            this.filterRowsOnly('');
            this.fetchData();
        },

        submitSearchNow() {
            clearTimeout(this.searchDebounceTimer);
            this.fetchData();
        },

        toast: {
            show: false,
            message: '',
            type: 'success',
            timeout: null
        },

        showToast(message, type = 'success') {
            const iconType = (type === 'error' || type === 'danger') ? 'error' : (type === 'warning' ? 'warning' : 'success');
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: iconType,
                    title: message,
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                    customClass: {
                        popup: 'rounded-xl text-xs font-sans shadow-lg'
                    }
                });
            } else {
                this.toast.message = message;
                this.toast.type = type;
                this.toast.show = true;
                if (this.toast.timeout) clearTimeout(this.toast.timeout);
                this.toast.timeout = setTimeout(() => {
                    this.toast.show = false;
                }, 3500);
            }
        },

        viewModal: {
            open: false,
            loading: false,
            invoice: null
        },

        async openViewModal(id) {
            this.viewModal.loading = true;
            try {
                const res = await fetch(`{{ url('admin/finance/invoices') }}/${id}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.viewModal.invoice = data.invoice;
                    this.viewModal.open = true;
                } else {
                    this.showToast(this.i18n.failedLoadDetails, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.networkErrorLoading, 'error');
            } finally {
                this.viewModal.loading = false;
            }
        },

        async cancelInvoice(id, invNo) {
            const result = await Swal.fire({
                title: this.i18n.cancelInvoiceTitle,
                text: this.i18n.cancelInvoiceText.replace(':invoice', invNo),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: this.i18n.yesCancelInvoice,
                cancelButtonText: this.i18n.noKeep,
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-2xl text-xs font-sans shadow-2xl border border-slate-200',
                    title: 'text-sm font-bold text-slate-800',
                    confirmButton: 'px-4 py-2 text-xs font-medium rounded-lg shadow-xs cursor-pointer',
                    cancelButton: 'px-4 py-2 text-xs font-medium rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-100 cursor-pointer'
                }
            });

            if (!result.isConfirmed) return;

            try {
                const res = await fetch(`{{ url('admin/finance/invoices') }}/${id}/cancel`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: this.i18n.invoiceCancelledTitle,
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                    setTimeout(() => window.location.reload(), 1200);
                } else {
                    this.showToast(data.message || this.i18n.failedCancelInvoice, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.networkErrorCancelling, 'error');
            }
        },

        async deleteInvoice(id, invNo) {
            const result = await Swal.fire({
                title: this.i18n.deleteInvoiceTitle,
                text: this.i18n.deleteInvoiceText.replace(':invoice', invNo),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: this.i18n.yesDeletePermanently,
                cancelButtonText: this.i18n.cancelBtn,
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-2xl text-xs font-sans shadow-2xl border border-slate-200',
                    title: 'text-sm font-bold text-slate-800',
                    confirmButton: 'px-4 py-2 text-xs font-medium rounded-lg shadow-xs cursor-pointer',
                    cancelButton: 'px-4 py-2 text-xs font-medium rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-100 cursor-pointer'
                }
            });

            if (!result.isConfirmed) return;

            try {
                const res = await fetch(`{{ url('admin/finance/invoices') }}/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: this.i18n.invoiceDeletedTitle,
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                    setTimeout(() => window.location.reload(), 1200);
                } else {
                    this.showToast(data.message || this.i18n.failedDeleteInvoice, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.networkErrorDeleting, 'error');
            }
        },

        async reverseInvoicePayment(item) {
            if (!item || this.isReversing) return;

            const formattedAmount = `${this.currencySymbol}${Number(item.paid_amount || 0).toFixed(2)}`;
            const result = await Swal.fire({
                title: this.i18n.reversePaymentTitle,
                text: this.i18n.reversePaymentText
                    .replace(':invoice', item.invoice_no)
                    .replace(':amount', formattedAmount),
                icon: 'warning',
                input: 'textarea',
                inputLabel: this.i18n.reverseReasonLabel,
                inputPlaceholder: this.i18n.reverseReasonPlaceholder,
                inputAttributes: {
                    'aria-label': this.i18n.reverseReasonLabel,
                    maxlength: 500
                },
                inputValidator: (value) => {
                    if (!value || value.trim().length < 3) {
                        return this.i18n.reverseReasonRequired;
                    }
                },
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: this.i18n.yesReversePayment,
                cancelButtonText: this.i18n.cancelBtn,
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-2xl text-xs font-sans shadow-2xl border border-slate-200',
                    title: 'text-sm font-bold text-slate-800',
                    confirmButton: 'px-4 py-2 text-xs font-medium rounded-lg shadow-xs cursor-pointer',
                    cancelButton: 'px-4 py-2 text-xs font-medium rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-100 cursor-pointer'
                }
            });

            if (!result.isConfirmed) return;

            this.isReversing = true;
            try {
                const res = await fetch(`{{ url('admin/finance/invoices') }}/${item.id}/reverse-payment`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        reason: (result.value || '').trim()
                    })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: this.i18n.paymentReversedTitle,
                        text: data.message,
                        timer: 1600,
                        showConfirmButton: false
                    });
                    setTimeout(() => window.location.reload(), 1200);
                } else {
                    this.showToast(data.message || this.i18n.failedReversePayment, 'error');
                }
            } catch (err) {
                this.showToast(this.i18n.networkErrorReversing, 'error');
            } finally {
                this.isReversing = false;
            }
        },

        toggleMenu(item, event) {
            if (this.activeMenu?.id === item.id) {
                this.activeMenu = null;
                return;
            }
            this.activeMenu = item;
            const rect = event.currentTarget.getBoundingClientRect();
            const dropdownHeight = 180;
            const right = Math.max(10, window.innerWidth - rect.right);
            let top = Math.round(rect.bottom) + 2;
            let bottom = 'auto';

            if (top + dropdownHeight > window.innerHeight) {
                top = 'auto';
                bottom = Math.max(10, window.innerHeight - Math.round(rect.top) + 2) + 'px';
            } else {
                top = `${top}px`;
            }

            this.menuPos = {
                top: top,
                bottom: bottom,
                right: `${right}px`,
                left: 'auto'
            };
        }
    };
}
</script>
@endpush
