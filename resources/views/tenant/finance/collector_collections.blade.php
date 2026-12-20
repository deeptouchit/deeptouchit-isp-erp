@extends('tenant.layouts.app')

@section('title', __('Collector Collections') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
<style>
    @media print {
        body * {
            visibility: hidden;
        }
        #printableReportArea, #printableReportArea * {
            visibility: visible;
        }
        #printableReportArea {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            margin: 0;
            padding: 15px;
            background: white !important;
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
    $canExportCollections = $authUser && ($authUser->hasPermission('billing.export') || $authUser->hasPermission('billing.collector_reports_access') || $authUser->hasPermission('billing.collector_reports'));
@endphp
<div class="space-y-3" x-data="collectorCollectionsManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null" @keydown.escape.window="activeMenu = null">

    {{-- 1. TOP HEADER BAR (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200/90 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                <i class="fas fa-user-check"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">
                {{ __('Collector Summary') }}
            </h1>
        </div>

        <div class="grid {{ $canExportCollections ? 'grid-cols-2' : 'grid-cols-1' }} sm:flex sm:items-center gap-1.5 sm:gap-2">
            {{-- Print Summary Statement --}}
            <button type="button"
                    @click="window.print()"
                    class="h-[32px] sm:h-[34px] bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] sm:text-xs py-0 px-2.5 sm:px-3 rounded-lg border border-slate-200/80 transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap shadow-2xs cursor-pointer"
                    title="{{ __('Print Summary Statement') }}">
                <i class="fas fa-print text-cyan-600 text-xs"></i>
                <span class="truncate">{{ __('Print') }}</span>
            </button>

            @if($canExportCollections)
            {{-- Export CSV Stream --}}
            <a href="{{ route('tenant.finance.collector-collections.export', request()->query()) }}"
               class="h-[32px] sm:h-[34px] bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-[11px] sm:text-xs py-0 px-2.5 sm:px-3.5 rounded-lg shadow-xs transition flex sm:inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer"
               title="{{ __('Export Summary CSV') }}">
                <i class="fas fa-file-csv text-xs"></i>
                <span class="truncate">{{ __('Export CSV') }}</span>
            </a>
            @endif
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div id="collectorKpiStrip" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        {{-- Card 1: Total Collected in Scope --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Collected') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-600 leading-tight block truncate">@currency($filteredTotalAmount)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-sack-dollar"></i>
            </div>
        </div>

        {{-- Card 2: Today's Collection --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __("Today's Total") }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 leading-tight block truncate">@currency($todayCollections)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-calendar-day"></i>
            </div>
        </div>

        {{-- Card 3: This Month Total --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('This Month') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-900 leading-tight block truncate">@currency($thisMonthCollections)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-calendar-alt"></i>
            </div>
        </div>

        {{-- Card 4: Total Receipts Count --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Receipts') }}</span>
                <span class="text-[13px] font-bold font-mono text-blue-600 leading-tight block truncate">{{ number_format($filteredTotalCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-blue-200 bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-receipt"></i>
            </div>
        </div>

        {{-- Card 5: Active Collectors --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active Collectors') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-600 leading-tight block truncate">{{ number_format($activeCollectorsCount) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-users-gear"></i>
            </div>
        </div>

        {{-- Card 6: Cash Collected --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Cash Collection') }}</span>
                <span class="text-[13px] font-bold font-mono text-amber-600 leading-tight block truncate">@currency($filteredCashAmount)</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-amber-200 bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-money-bill-wave"></i>
            </div>
        </div>
    </div>

    {{-- 3. SEARCH & MULTI-FILTER TOOLBAR (Customer-Standard 2-Tier Architecture & Uniform h-[34px] - AGENTS.md Rule 2.C) --}}
    @php
        $activeMoreCount = (request()->filled('date_from') ? 1 : 0) + (request()->filled('date_to') ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;
    @endphp
    <x-owner.filter-toolbar
        :action="route('tenant.finance.collector-collections')"
        :reset-url="route('tenant.finance.collector-collections')"
        form-id="collector-collections-filter-form"
        :show-more-button="true"
        :show-more-open="$isMoreOpen ?? false"
        :active-more-count="$activeMoreCount ?? 0"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors pointer-events-none" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="search" name="search" x-model="searchQuery" autocomplete="off" aria-label="{{ __('Search') }}" placeholder="{{ __('Search collector, customer, receipt...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs">
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer p-0.5">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
            <select name="period" aria-label="{{ __('Filter by Period') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-36 flex-shrink-0">
                <option value="monthly" {{ request('period', 'monthly') === 'monthly' ? 'selected' : '' }}>{{ __('Monthly') }}</option>
                <option value="daily" {{ request('period') === 'daily' ? 'selected' : '' }}>{{ __('Daily') }}</option>
                <option value="yearly" {{ request('period') === 'yearly' ? 'selected' : '' }}>{{ __('Yearly') }}</option>
                <option value="all" {{ request('period') === 'all' ? 'selected' : '' }}>{{ __('All Time') }}</option>
            </select>
            @if(!empty($allCollectors) && $allCollectors->count() > 0)
                <select name="collector_id" aria-label="{{ __('Filter by Collector') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-44 flex-shrink-0">
                    <option value="all">{{ __('All Collectors') }}</option>
                    @foreach($allCollectors as $col)
                        <option value="{{ $col->id }}" {{ (string) request('collector_id') === (string) $col->id ? 'selected' : '' }}>{{ $col->name }}</option>
                    @endforeach
                </select>
            @endif
            <select name="per_page" aria-label="{{ __('Items per page') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-28 flex-shrink-0">
                <option value="15" {{ request('per_page', 20) == 15 ? 'selected' : '' }}>15 / {{ __('page') }}</option>
                <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                <option value="50" {{ request('per_page', 20) == 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                <option value="100" {{ request('per_page', 20) == 100 ? 'selected' : '' }}>100 / {{ __('page') }}</option>
                <option value="250" {{ request('per_page', 20) == 250 ? 'selected' : '' }}>250 / {{ __('page') }}</option>
                <option value="500" {{ request('per_page', 20) == 500 ? 'selected' : '' }}>500 / {{ __('page') }}</option>
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            @if(!empty($allResellers) && $allResellers->count() > 0)
                <select name="partner_id" aria-label="{{ __('Filter by Partner') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-44">
                    <option value="all">{{ __('All Owners (ISP + Reseller)') }}</option>
                    <option value="direct" {{ request('partner_id') === 'direct' ? 'selected' : '' }}>{{ __('ISP Own (Direct)') }}</option>
                    @foreach($allResellers as $res)
                        <option value="{{ $res->id }}" {{ (string) request('partner_id') === (string) $res->id ? 'selected' : '' }}>{{ $res->name }}</option>
                    @endforeach
                </select>
            @endif
            <input type="month" name="month" aria-label="{{ __('Month') }}" value="{{ request('month', now()->format('Y-m')) }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
            <input type="date" name="date_from" aria-label="{{ __('From Date') }}" title="{{ __('From Date') }}" value="{{ request('date_from') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
            <input type="date" name="date_to" aria-label="{{ __('To Date') }}" title="{{ __('To Date') }}" value="{{ request('date_to') }}" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- 4. MASTER COMPACT TABLE (<table class="saas-table"> Pure CSS System - AGENTS.md Rule 2.D) --}}
    <div id="printableReportArea" class="bg-white rounded-md border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center no-sort">{{ __('#') }}</th>
                        <th class="text-center font-semibold">{{ __('Collection Month') }}</th>
                        <th class="text-center font-semibold">{{ __('Code') }}</th>
                        <th class="text-center font-semibold">{{ __('Collector Name') }}</th>
                        <th class="text-center font-semibold">{{ __('Mobile') }}</th>
                        <th class="text-center font-semibold">{{ __('Assigned Areas') }}</th>
                        <th class="text-center font-semibold">{{ __('Partner') }}</th>
                        <th class="text-center font-semibold">{{ __('Total') }}</th>
                        <th class="text-center font-semibold">{{ __('Total Collected') }}</th>
                        <th class="w-24 text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr x-show="searchQuery && totalMatchingRows === 0" x-cloak class="no-record-row">
                        <td colspan="10" class="text-center py-6 text-slate-500 bg-slate-50/50">
                            <i class="fas fa-spinner fa-spin text-cyan-600 mr-1.5" x-show="isSearching"></i>
                            <i class="fas fa-search text-slate-400 mr-1.5" x-show="!isSearching"></i>
                            <span class="text-xs font-medium">{{ __('No matching collectors found for this filter scope.') }}</span>
                        </td>
                    </tr>
                    @forelse($rows as $index => $row)
                        @php
                            $rowNum = $rows->firstItem() ? ($rows->firstItem() + $index) : ($index + 1);
                            $monthName = $row->collection_month 
                                ? \Carbon\Carbon::parse($row->collection_month . '-01')->translatedFormat('F Y') 
                                : $periodLabel;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors" data-search-text="{{ strtolower($row->collector_name . ' ' . ($row->collector_code ?? '') . ' ' . $row->collector_phone . ' ' . $row->partner_name . ' ' . $monthName) }}">
                            {{-- 1. Index (#) --}}
                            <td class="w-10 text-center font-mono text-xs text-slate-500">
                                {{ $rowNum }}
                            </td>

                            {{-- 2. Month (মাসের নাম) --}}
                            <td class="text-center whitespace-nowrap text-xs font-mono font-medium text-slate-700">
                                {{ $monthName }}
                            </td>

                            {{-- 3. Code (কালেক্টর কোড) --}}
                            <td class="text-center font-mono font-bold text-cyan-800 text-xs whitespace-nowrap">
                                {{ $row->collector_code }}
                            </td>

                            {{-- 4. Collector Name (কালেক্টর নাম) --}}
                            <td class="text-left font-medium text-slate-800 text-xs whitespace-nowrap">
                                <span class="font-semibold text-slate-900">{{ $row->collector_name }}</span>
                            </td>

                            {{-- 5. Mobile (মোবাইল) --}}
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap text-xs">
                                {{ $row->collector_phone ?: '—' }}
                            </td>

                            {{-- 6. Assigned Areas (এসাইকৃত এরিয়া সংখ্যা) --}}
                            <td class="text-center whitespace-nowrap font-mono text-xs">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full {{ ($row->assigned_areas_count ?? 0) > 0 ? 'bg-cyan-50 text-cyan-800 border border-cyan-200/90 font-bold' : 'bg-slate-100 text-slate-500' }}" title="{{ __('Total Assigned Coverage Zones / Areas') }}">
                                    <i class="fas fa-map-marker-alt text-[9px] text-cyan-600"></i>
                                    <span>{{ number_format($row->assigned_areas_count ?? 0) }}</span>
                                </span>
                            </td>

                            {{-- 7. Partner (পাটনার) --}}
                            <td class="text-left whitespace-nowrap text-xs text-slate-700 font-medium">
                                @if($row->reseller_id)
                                    <span class="text-cyan-800 font-semibold" title="{{ $row->partner_name }}">
                                        {{ $row->partner_code ?: $row->partner_name }}
                                    </span>
                                @else
                                    <span class="text-slate-600">{{ __('Direct HQ') }}</span>
                                @endif
                            </td>

                            {{-- 8. Total (টোটাল) --}}
                            <td class="text-center whitespace-nowrap font-mono font-bold text-xs text-slate-800">
                                {{ number_format($row->total_count) }}
                            </td>

                            {{-- 9. Total Collected (টোটাল কালেকটেড) --}}
                            <td class="text-right whitespace-nowrap font-mono font-bold text-xs text-emerald-600">
                                @currency($row->total_amount)
                            </td>

                            {{-- 10. Action (একাশন) --}}
                            <td class="text-center whitespace-nowrap">
                                <a href="{{ route('tenant.finance.collector-collections.show', array_merge(['collector' => $row->collector_id], request()->query(), ['reseller_id' => $row->reseller_id ?: 0, 'month' => $row->collection_month ?? request('month')])) }}" 
                                   class="h-[28px] px-2.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-xs font-semibold shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                   title="{{ __('View Itemized Receipts List for this Collector') }}">
                                    <i class="fas fa-list-check text-[10px]"></i>
                                    <span>{{ __('View Details') }}</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr class="no-record-row">
                            <td colspan="10" class="text-center py-8 text-slate-400">
                                <i class="fas fa-inbox text-2xl mb-1.5 block text-slate-300"></i>
                                <span class="font-medium text-slate-600 text-xs">{{ __('No collections found for this selected period and filters.') }}</span>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ __('Try changing the period or clearing search filters to see all historical records.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($rows->hasPages())
            <div class="p-2.5 border-t border-slate-200 bg-slate-50/60 no-print">
                {{ $rows->links() }}
            </div>
        @endif
    </div>

</div>
@endsection

@push('scripts')
<script>
function collectorCollectionsManager() {
    return {
        showMoreFilters: {{ $isMoreOpen ? 'true' : 'false' }},
        searchQuery: @json($search ?? ''),
        periodType: '{{ $period }}',
        searchDebounceTimer: null,
        totalMatchingRows: null,
        isSearching: false,

        handleLiveSearch(query) {
            this.searchQuery = query;
            const q = query.trim().toLowerCase();

            // Client-side instant filter on table rows
            const rows = document.querySelectorAll('tbody tr[data-search-text]');
            let matched = 0;

            rows.forEach(row => {
                const text = row.getAttribute('data-search-text') || '';
                if (!q || text.includes(q)) {
                    row.style.display = '';
                    matched++;
                } else {
                    row.style.display = 'none';
                }
            });

            this.totalMatchingRows = matched;
        },

        submitSearchNow() {
            clearTimeout(this.searchDebounceTimer);
            this.isSearching = false;
            const form = document.getElementById('collector-collections-filter-form');
            if (form) form.submit();
        },

        clearLiveSearch() {
            this.searchQuery = '';
            const input = document.getElementById('collectorSearchInput');
            if (input) input.value = '';
            
            const rows = document.querySelectorAll('tbody tr[data-search-text]');
            rows.forEach(row => row.style.display = '');
            this.totalMatchingRows = null;

            this.$nextTick(() => {
                const form = document.getElementById('collector-collections-filter-form');
                if (form) form.submit();
            });
        }
    };
}
</script>
@endpush

