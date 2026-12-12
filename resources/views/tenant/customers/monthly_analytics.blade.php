@extends('tenant.layouts.app')

@section('title', __('Monthly Analytics') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')
@php
    $customerRoutePrefix = $resellerPortal ? 'tenant.customers.' : 'tenant.customers.';
    $drilldownFilters = $resellerPortal ? ['zone' => $zone] : ['scope' => $scope, 'reseller_id' => $resellerId, 'zone' => $zone];
    $currSym = $currencySymbol ?? 'Ã Â§Â³';
    $currPos = $currencyPosition ?? 'left';
    $currDec = (int)($currencyDecimals ?? 2);
    $thSep = $thousandSeparator ?? ',';
    $decSep = $decimalSeparator ?? '.';

    $formatCurrency = static function (float $amount) use ($currSym, $currPos, $currDec, $thSep, $decSep): string {
        $amt = number_format($amount, $currDec, $decSep, $thSep);
        return $currPos === 'right' ? "{$amt} {$currSym}" : "{$currSym} {$amt}";
    };

    $activeMoreCount = collect([
        !$isResellerUser ? ($resellerId ?? null) : null,
        $rateTier ?? null,
        $activityFilter ?? null,
        ($sortOrder ?? 'newest') !== 'newest' ? $sortOrder : null,
    ])->filter(fn ($v) => $v !== null && $v !== '')->count();
    $isMoreOpen = $activeMoreCount > 0;
@endphp

<div class="space-y-3"
     x-data="monthlyAnalyticsManager()"
     @scroll.window="activeMenu = null"
     @resize.window="activeMenu = null">

    <!-- 1. Top Header Bar (Mobile Header Card Rule) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200/90 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                <i class="fas fa-chart-column"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">{{ __('Monthly Analytics') }}</h1>
        </div>

        @php
            $maAuth = auth()->user();
            $maCanExport = $maAuth && ($maAuth->hasPermission('customers.export') || $maAuth->hasPermission('customers.analytics') || $maAuth->hasPermission('customers.analytics_access'));
            $maCanBulk = $maAuth && ($maAuth->hasPermission('billing.collect_access') || $maAuth->hasPermission('billing.collect'));
            $maCanCustomers = $maAuth && ($maAuth->hasPermission('customers.access') || $maAuth->hasPermission('customers.view'));
            $maBtnCount = ($maCanExport ? 1 : 0) + ($maCanBulk ? 1 : 0) + ($maCanCustomers ? 1 : 0);
            $maGridClass = $maBtnCount === 3 ? 'grid-cols-3' : ($maBtnCount === 2 ? 'grid-cols-2' : 'grid-cols-1');
        @endphp
        @if($maBtnCount > 0)
            <div class="grid {{ $maGridClass }} sm:flex sm:items-center gap-1.5 sm:gap-2">
                @if($maCanExport)
                <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"
                   class="h-[32px] sm:h-[34px] px-2 sm:px-3 py-0 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold text-[11px] sm:text-xs border border-emerald-200 transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap shadow-2xs cursor-pointer"
                   title="{{ __('Export Monthly Report as CSV') }}">
                    <i class="fas fa-file-excel text-[11px]"></i>
                    <span class="truncate">{{ __('Export CSV') }}</span>
                </a>
                @endif

                @if($maCanBulk)
                <a href="{{ route($customerRoutePrefix . 'bulk-payments') }}"
                   class="h-[32px] sm:h-[34px] px-2 sm:px-3 py-0 rounded-lg bg-cyan-50 hover:bg-cyan-100 text-cyan-700 font-semibold text-[11px] sm:text-xs border border-cyan-200 transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap shadow-2xs cursor-pointer">
                    <i class="fas fa-layer-group text-[10px]"></i>
                    <span class="truncate">{{ __('Bulk Payments') }}</span>
                </a>
                @endif

                @if($maCanCustomers)
                <a href="{{ route($customerRoutePrefix . 'index') }}"
                   class="h-[32px] sm:h-[34px] px-2 sm:px-3 py-0 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] sm:text-xs border border-slate-200/80 transition flex sm:inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-users text-[10px]"></i>
                    <span class="truncate">{{ __('All Customers') }}</span>
                </a>
                @endif
            </div>
        @endif
    </div>

    <!-- 2. KPI Summary Strip (Strictly 6 Cards) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Active Base') }}</span>
                <span class="text-[13px] font-bold text-slate-900 font-mono leading-tight block">{{ number_format($kpis['total_subscribers']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-600 flex items-center justify-center text-[10px] border border-cyan-100 flex-shrink-0">
                <i class="fas fa-users"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-purple-700 uppercase tracking-wider block truncate">{{ __(':year Added', ['year' => $selectedYear]) }}</span>
                <span class="text-[13px] font-bold text-purple-700 font-mono leading-tight block">+{{ number_format($kpis['year_new']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-purple-50 text-purple-600 flex items-center justify-center text-[10px] border border-purple-100 flex-shrink-0">
                <i class="fas fa-user-plus"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-indigo-700 uppercase tracking-wider block truncate">{{ __(':year Collection', ['year' => $selectedYear]) }}</span>
                <span class="text-[13px] font-bold text-indigo-700 font-mono leading-tight block">@currency($kpis['year_collection'])</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-600 flex items-center justify-center text-[10px] border border-indigo-100 flex-shrink-0">
                <i class="fas fa-coins"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-emerald-700 uppercase tracking-wider block truncate">{{ $isCurrentYear ? __('This Mo. Paid') : __('Last Mo. Paid') }}</span>
                <span class="text-[13px] font-bold text-emerald-600 font-mono leading-tight block">{{ number_format($kpis['ref_recharged']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] border border-emerald-100 flex-shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-rose-700 uppercase tracking-wider block truncate">{{ $isCurrentYear ? __('This Mo. Unpaid') : __('Last Mo. Unpaid') }}</span>
                <span class="text-[13px] font-bold text-rose-600 font-mono leading-tight block">{{ number_format($kpis['ref_non_recharged']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-rose-50 text-rose-600 flex items-center justify-center text-[10px] border border-rose-100 flex-shrink-0">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium text-amber-700 uppercase tracking-wider block truncate">{{ $isCurrentYear ? __('This Mo. Collect') : __('Avg. Recharge Rate') }}</span>
                <span class="text-[13px] font-bold text-amber-700 font-mono leading-tight block">
                    @if($isCurrentYear)
                        @currency($kpis['ref_collection'])
                    @else
                        {{ $kpis['avg_recharge_rate'] }}%
                    @endif
                </span>
            </div>
            <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center text-[10px] border border-amber-100 flex-shrink-0">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
        </div>
    </div>

    <!-- 3. Search & Multi-Filter Toolbar (Customer-Standard 2-Tier System, Uniform h-[34px]) -->
    @php
        $isResellerUser = auth()->user()?->isResellerUser() || !empty(auth()->user()?->reseller_id);
        $activeMoreCount = (request('reseller_id') ? 1 : 0)
            + (request('rate_tier') ? 1 : 0)
            + (request('activity_filter') ? 1 : 0)
            + (request('sort_order', 'newest') !== 'newest' ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;
    @endphp
    <x-owner.filter-toolbar
        :action="route('tenant.customers.monthly-analytics')"
        :reset-url="route('tenant.customers.monthly-analytics')"
        form-id="monthly-analytics-filter-form"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors pointer-events-none" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="search" name="search" x-model="searchQuery" autocomplete="off" aria-label="{{ __('Search Month') }}" placeholder="{{ __('Search month (e.g. January, Dec 2026)...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs">
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 text-xs cursor-pointer p-0.5">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
            <select name="year" aria-label="{{ __('Filter by Year') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-28 flex-shrink-0">
                @foreach(($availableYears ?? [$selectedYear]) as $yr)
                    <option value="{{ $yr }}" {{ (int) $selectedYear === (int) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                @endforeach
            </select>
            @if(!$isResellerUser)
            <select name="scope" aria-label="{{ __('Filter by Scope') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36 flex-shrink-0">
                <option value="all" {{ request('scope', 'all') === 'all' ? 'selected' : '' }}>{{ __('All Customers') }}</option>
                <option value="isp" {{ request('scope') === 'isp' ? 'selected' : '' }}>{{ __('ISP Direct') }}</option>
                <option value="reseller" {{ request('scope') === 'reseller' ? 'selected' : '' }}>{{ __('Resellers Only') }}</option>
            </select>
            @endif
            <select name="zone" aria-label="{{ __('Filter by Zone') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36 flex-shrink-0">
                <option value="">{{ __('All Zones') }}</option>
                @foreach(($zones ?? []) as $z)
                    @php $zVal = is_object($z) ? ($z->name ?? $z->id) : $z; @endphp
                    <option value="{{ $zVal }}" {{ request('zone') == $zVal ? 'selected' : '' }}>{{ $zVal }}</option>
                @endforeach
            </select>
            <select name="per_page" aria-label="{{ __('Items per page') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full md:w-28 flex-shrink-0">
                <option value="12" {{ request('per_page', 12) == 12 ? 'selected' : '' }}>12 / {{ __('page') }}</option>
                <option value="20" {{ request('per_page', 12) == 20 ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                <option value="50" {{ request('per_page', 12) == 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            @if(!$isResellerUser)
            <select name="reseller_id" aria-label="{{ __('Filter by Reseller') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-44">
                <option value="">{{ __('All Resellers') }}</option>
                @foreach(($resellers ?? []) as $res)
                    <option value="{{ $res->id }}" {{ (string) request('reseller_id') === (string) $res->id ? 'selected' : '' }}>{{ $res->name }}</option>
                @endforeach
            </select>
            @endif
            <select name="rate_tier" aria-label="{{ __('Filter by Recharge Rate') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-40">
                <option value="">{{ __('All Recharge Rates') }}</option>
                <option value="high" {{ request('rate_tier') === 'high' ? 'selected' : '' }}>{{ __('High (â‰¥ 80%)') }}</option>
                <option value="medium" {{ request('rate_tier') === 'medium' ? 'selected' : '' }}>{{ __('Medium (50%â€“79%)') }}</option>
                <option value="low" {{ request('rate_tier') === 'low' ? 'selected' : '' }}>{{ __('Low (< 50%)') }}</option>
            </select>
            <select name="activity_filter" aria-label="{{ __('Filter by Activity') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-40">
                <option value="">{{ __('All Months') }}</option>
                <option value="with_new" {{ request('activity_filter') === 'with_new' ? 'selected' : '' }}>{{ __('With New Added') }}</option>
                <option value="has_unpaid" {{ request('activity_filter') === 'has_unpaid' ? 'selected' : '' }}>{{ __('Has Unpaid Due') }}</option>
            </select>
            <select name="sort_order" aria-label="{{ __('Sort Order') }}" onchange="this.form.submit()" class="h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition shadow-2xs w-full sm:w-36">
                <option value="newest" {{ request('sort_order', 'newest') === 'newest' ? 'selected' : '' }}>{{ __('Newest First') }}</option>
                <option value="oldest" {{ request('sort_order') === 'oldest' ? 'selected' : '' }}>{{ __('Oldest First') }}</option>
            </select>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    <!-- 4. Master Table (<table class="saas-table"> - 7 Minimal Core Columns, Natural Height, Strict Alignment) -->
    <div class="bg-white rounded-md border border-slate-200 overflow-hidden shadow-2xs">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-36 text-center font-semibold">{{ __('Month & Year') }}</th>
                        <th class="w-24 text-center font-semibold">{{ __('New Added') }}</th>
                        <th class="w-24 text-center font-semibold">{{ __('All Total') }}</th>
                        <th class="w-24 text-center font-semibold">{{ __('Disconnected') }}</th>
                        <th class="w-28 text-center font-semibold">{{ __('Active Total') }}</th>
                        <th class="w-28 text-center font-semibold">{{ __('Paid (Recharged)') }}</th>
                        <th class="w-28 text-center font-semibold">{{ __('Unpaid (Due)') }}</th>
                        <th class="w-36 text-center font-semibold">{{ __('Total Collection') }}</th>
                        <th class="w-28 text-center font-semibold">{{ __('Recharge Rate') }}</th>
                        <th class="w-14 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $r)
                        @php
                            $rate = $r['recharge_rate'];
                            $rateBadgeClass = $rate >= 85
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : ($rate >= 60 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200');

                            $rowPayload = array_merge($r, [
                                'collection_formatted' => $formatCurrency((float) $r['collection']),
                                'details_url' => route($customerRoutePrefix . 'monthly-analytics.show', ['month' => $r['month_key']] + $drilldownFilters),
                                'new_url' => route($customerRoutePrefix . 'index', $drilldownFilters + ['created_month' => $r['month_key']]),
                                'recharged_url' => route($customerRoutePrefix . 'index', $drilldownFilters + ['recharged_month' => $r['month_key']]),
                                'unpaid_url' => route($customerRoutePrefix . 'index', $drilldownFilters + ['unpaid_month' => $r['month_key']]),
                            ]);
                        @endphp
                        <tr>
                            <!-- 1. Month Label (Left Align, Strictly Single Datum, Chronological Sort Key) -->
                            <td class="text-left font-semibold text-slate-900" data-sort-value="{{ $r['month_key'] }}">
                                {{ $r['month_label'] }}
                            </td>

                            <!-- 2. New Customers Added (Center Align) -->
                            <td class="text-center font-mono font-bold {{ $r['new_customers'] > 0 ? 'text-purple-700' : 'text-slate-400' }}"
                                data-sort-value="{{ $r['new_customers'] }}">
                                {{ $r['new_customers'] > 0 ? '+' . number_format($r['new_customers']) : '0' }}
                            </td>

                            @php
                                $rowAllCustomers = (int) ($r['all_customers'] ?? 0);
                                $rowDisconnectedCustomers = (int) ($r['disconnected_customers'] ?? 0);
                                $rowTotalCustomers = (int) ($r['base_customers'] ?? 0);
                            @endphp
                            <td class="text-center font-mono font-semibold text-slate-700"
                                data-sort-value="{{ $rowAllCustomers }}">
                                {{ number_format($rowAllCustomers) }}
                            </td>

                            <td class="text-center font-mono font-semibold {{ $rowDisconnectedCustomers > 0 ? 'text-rose-600' : 'text-slate-400' }}"
                                data-sort-value="{{ $rowDisconnectedCustomers }}">
                                {{ number_format($rowDisconnectedCustomers) }}
                            </td>

                            <td class="text-center font-mono font-bold text-slate-900"
                                data-sort-value="{{ $rowTotalCustomers }}">
                                {{ number_format($rowTotalCustomers) }}
                            </td>

                            <!-- 3. Recharged / Paid (Center Align) -->
                            <td class="text-center font-mono font-bold {{ $r['recharged_customers'] > 0 ? 'text-emerald-700' : 'text-slate-400' }}"
                                data-sort-value="{{ $r['recharged_customers'] }}">
                                {{ number_format($r['recharged_customers']) }}
                            </td>

                            <!-- 4. Unpaid / Non-Recharged (Center Align) -->
                            <td class="text-center font-mono font-bold {{ $r['non_recharged_customers'] > 0 ? 'text-rose-600' : 'text-slate-400' }}"
                                data-sort-value="{{ $r['non_recharged_customers'] }}">
                                {{ number_format($r['non_recharged_customers']) }}
                            </td>

                            <!-- 5. Total Collection (Right Align Accounting Standard) -->
                            <td class="text-right font-mono font-bold text-slate-900"
                                data-sort-value="{{ (float) $r['collection'] }}">
                                @currency($r['collection'])
                            </td>

                            <!-- 6. Recharge Rate (Center Align) -->
                            <td class="text-center font-mono" data-sort-value="{{ $rate }}">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10.5px] font-bold {{ $rateBadgeClass }}">
                                    {{ $rate }}%
                                </span>
                            </td>

                            <!-- 7. Action (Global Floating 3-Dot Menu) -->
                            <td class="text-center">
                                <button type="button"
                                        @click="toggleMenu({{ Js::from($rowPayload) }}, $event)"
                                        class="w-6 h-6 rounded-md hover:bg-slate-100 text-slate-400 hover:text-slate-700 transition cursor-pointer inline-flex items-center justify-center">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 px-4 text-center bg-slate-50/40">
                                <div class="max-w-sm mx-auto flex flex-col items-center gap-2.5">
                                    <div class="w-11 h-11 rounded-xl bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-base shadow-2xs">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                    <div class="space-y-0.5">
                                        <p class="text-xs font-bold text-slate-800">{{ __('No analytics records match your filters.') }}</p>
                                        <p class="text-[11px] text-slate-500 whitespace-normal">{{ __('Try adjusting the selected year, partner, zone, or filter criteria.') }}</p>
                                    </div>
                                    <div class="pt-1">
                                        <a href="{{ route($customerRoutePrefix . 'monthly-analytics') }}"
                                           class="px-3 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer">
                                            <i class="fas fa-rotate-left text-[10px]"></i>
                                            <span>{{ __('Reset Filters') }}</span>
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 5. Global Floating 3-Dot Action Menu -->
    <div x-show="activeMenu !== null"
         x-cloak
         @click.outside="activeMenu = null"
         :style="{ top: menuPos.top, bottom: menuPos.bottom, right: menuPos.right, left: menuPos.left }"
         class="fixed z-50 w-48 bg-white rounded-xl shadow-2xl border border-slate-200 py-1 text-left text-xs divide-y divide-slate-100"
         style="display: none;">

        <div class="py-1">
            <a :href="activeMenu?.details_url || '#'"
               class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-eye text-cyan-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('View Details') }}</span>
            </a>

            <a :href="activeMenu?.new_url || '#'"
               target="_blank"
               class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-user-plus text-purple-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('View New Added') }}</span>
            </a>

            <a :href="activeMenu?.recharged_url || '#'"
               target="_blank"
               class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-circle-check text-emerald-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('View Recharged') }}</span>
            </a>

            <a :href="activeMenu?.unpaid_url || '#'"
               target="_blank"
               class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-triangle-exclamation text-rose-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('View Unpaid') }}</span>
            </a>
        </div>

        <div class="py-1">
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"
               class="w-full px-3 py-1.5 hover:bg-emerald-50 text-emerald-700 flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-file-excel text-emerald-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('Export Year CSV') }}</span>
            </a>
        </div>
    </div>


</div>
@endsection

@push('scripts')
<script>
function monthlyAnalyticsManager() {
    return {
        activeMenu: null,
        menuPos: { top: 'auto', bottom: 'auto', right: '10px', left: 'auto' },

        toggleMenu(item, event) {
            if (this.activeMenu?.month_key === item.month_key) {
                this.activeMenu = null;
                return;
            }
            this.activeMenu = item;
            const rect = event.currentTarget.getBoundingClientRect();
            const dropdownHeight = 200;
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
