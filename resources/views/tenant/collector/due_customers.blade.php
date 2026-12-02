@extends('tenant.layouts.app')

@section('title', __('Due & Expired Customers') . ' - ' . ($tenant->company_name ?? $tenant->name ?? 'ISP Management'))

@push('styles')
    <style>
        @media print {
            .no-print { display: none !important; }
        }
    </style>
@endpush

@section('content')
<div class="space-y-3"
     x-data="dueCustomersManager()"
     @scroll.window="activeMenuCustomer = null"
     @resize.window="activeMenuCustomer = null"
     @keydown.escape.window="activeMenuCustomer = null; detailsCustomer = null">

    {{-- 1. COMPACT TOP HEADER BAR (AGENTS.md Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-lg border border-slate-200/90 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <a href="{{ route('tenant.collector.dashboard') }}"
               class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-xs transition flex-shrink-0"
               title="{{ __('Back to Collector Hub') }}">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate whitespace-nowrap">
                {{ __('Due & Expired Customers') }}
            </h1>
        </div>

        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ Route::has('tenant.collector.due-customers.print') ? route('tenant.collector.due-customers.print', request()->query()) : url('/admin/collector/due-customers/print?' . http_build_query(request()->query())) }}"
               target="_blank"
               class="h-[30px] sm:h-[32px] px-2 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-print text-cyan-600 text-[10px]"></i>
                <span>{{ __('Print Sheet') }}</span>
            </a>

            <a href="{{ route('tenant.collector.handover') }}"
               class="h-[30px] sm:h-[32px] px-2 sm:px-3 bg-amber-50 hover:bg-amber-100 text-amber-800 rounded-lg text-[11px] sm:text-xs font-semibold border border-amber-200/90 transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-hand-holding-dollar text-amber-600 text-[10px]"></i>
                <span>{{ __('Handover') }}</span>
            </a>

            <a href="{{ route('tenant.collector.dashboard') }}"
               class="h-[30px] sm:h-[32px] px-2 sm:px-3 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold transition inline-flex items-center justify-center gap-1.5 shadow-xs whitespace-nowrap">
                <i class="fas fa-gauge-high text-[10px]"></i>
                <span>{{ __('Hub') }}</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (6 Cards - AGENTS.md Rule 4) --}}
    <div id="dueCustomersKpiStrip" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Due & Expired') }}</span>
                <span class="text-[13px] font-bold font-mono text-rose-600 leading-tight block truncate">{{ number_format($stats['total_due_customers']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-rose-200 bg-rose-50 text-rose-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-users-slash"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Due') }}</span>
                <span class="text-[13px] font-bold font-mono text-rose-700 leading-tight block truncate">@currency($stats['total_due_amount'])</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-rose-200 bg-rose-50 text-rose-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-hand-holding-dollar"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-emerald-700 block truncate">{{ __('Today Collected') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-600 leading-tight block truncate">@currency($stats['today_collected'])</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-money-bill-wave"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-amber-700 block truncate">{{ __('Cash In Hand') }}</span>
                <span class="text-[13px] font-bold font-mono text-amber-600 leading-tight block truncate">@currency($stats['cash_in_hand'])</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-amber-200 bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-wallet"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Expired / Cut') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-700 leading-tight block truncate">{{ number_format($stats['expired_customers']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-plug-circle-xmark"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-cyan-700 block truncate">{{ __('Active (Due)') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 leading-tight block truncate">{{ number_format($stats['active_subscribers']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-signal"></i>
            </div>
        </div>
    </div>

    {{-- 3. SEARCH & MULTI-FILTER TOOLBAR (AGENTS.md Rule 5 + Mobile Filter Toolbar Rule) --}}
    @php
        $activeMoreCount = collect([
            $packageFilter !== 'all' ? $packageFilter : null,
            ($collectorFilter ?? 'all') !== 'all' ? $collectorFilter : null,
            ($resellerFilter ?? 'all') !== 'all' ? $resellerFilter : null,
        ])->filter()->count();
        $isMoreOpen = $activeMoreCount > 0;
    @endphp
    <div class="bg-white p-2.5 rounded-lg border border-slate-200/90 shadow-2xs">
        <form method="GET"
              action="{{ route('tenant.collector.due-customers') }}"
              id="dueFilterForm"
              @submit.prevent="submitSearchNow()"
              class="flex flex-col md:flex-row md:flex-wrap md:items-center gap-2">

            {{-- Search Box (Always Visible) --}}
            <div class="relative w-full md:flex-1 md:min-w-[200px] md:order-1">
                <i class="fas fa-spinner fa-spin absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-cyan-600 pointer-events-none"
                   x-show="isSearching" x-cloak></i>
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs pointer-events-none transition-colors"
                   :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"
                   x-show="!isSearching"></i>
                <input type="text"
                       name="search"
                       id="dueSearchInput"
                       aria-label="{{ __('Search due customers') }}"
                       x-model="searchQuery"
                       @input="handleLiveSearch($event.target.value)"
                       @keydown.enter.prevent="submitSearchNow()"
                       placeholder="{{ __('Search ID, Name, Phone, Username, Area...') }}"
                       class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition placeholder:text-slate-400 font-medium"
                       autocomplete="off">
                <button type="button"
                        x-show="searchQuery && searchQuery.length > 0"
                        x-cloak
                        @click="clearLiveSearch()"
                        class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 p-0.5 text-xs transition cursor-pointer"
                        title="{{ __('Clear Search') }}">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>

            {{-- Primary Filters (Desktop Tier 1; on Mobile hidden until More Filters opens above buttons) --}}
            <div class="md:contents md:order-2"
                 :class="showMoreFilters ? 'grid grid-cols-1 sm:grid-cols-3 gap-2 w-full' : 'hidden md:contents'">
                <div class="w-full md:w-40 flex-shrink-0">
                    <select name="zone_id"
                            aria-label="{{ __('Zone') }}"
                            onchange="this.form.submit()"
                            class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-medium text-slate-700">
                        <option value="all">{{ __('All Zones') }}</option>
                        @foreach($zones as $z)
                            <option value="{{ $z->id }}" {{ (string)$zoneFilter === (string)$z->id ? 'selected' : '' }}>
                                {{ $z->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full md:w-36 flex-shrink-0">
                    <select name="due_status"
                            aria-label="{{ __('Due Status') }}"
                            onchange="this.form.submit()"
                            class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-medium text-slate-700">
                        <option value="all_due" {{ $dueStatusFilter === 'all_due' ? 'selected' : '' }}>{{ __('All Dues & Expired') }}</option>
                        <option value="due_only" {{ $dueStatusFilter === 'due_only' ? 'selected' : '' }}>{{ __('Active (Due)') }}</option>
                        <option value="expired_only" {{ $dueStatusFilter === 'expired_only' ? 'selected' : '' }}>{{ __('Expired Lines') }}</option>
                        <option value="high_due" {{ $dueStatusFilter === 'high_due' ? 'selected' : '' }}>{{ __('High Due (1000+)') }}</option>
                    </select>
                </div>

                <div class="w-full md:w-28 flex-shrink-0">
                    <select name="per_page"
                            aria-label="{{ __('Per Page') }}"
                            onchange="this.form.submit()"
                            class="w-full h-[34px] px-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-medium text-slate-700">
                        <option value="15" {{ request('per_page', $perPage) == 15 ? 'selected' : '' }}>15 / {{ __('page') }}</option>
                        <option value="20" {{ request('per_page', $perPage) == 20 ? 'selected' : '' }}>20 / {{ __('page') }}</option>
                        <option value="30" {{ request('per_page', $perPage) == 30 ? 'selected' : '' }}>30 / {{ __('page') }}</option>
                        <option value="50" {{ request('per_page', $perPage) == 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                        <option value="100" {{ request('per_page', $perPage) == 100 ? 'selected' : '' }}>100 / {{ __('page') }}</option>
                        <option value="250" {{ request('per_page', $perPage) == 250 ? 'selected' : '' }}>250 / {{ __('page') }}</option>
                        <option value="all" {{ request('per_page', $perPage) === 'all' ? 'selected' : '' }}>{{ __('All') }}</option>
                    </select>
                </div>
            </div>

            {{-- Secondary Filters Drawer (Above buttons on Mobile, Tier 2 on Desktop) --}}
            <div id="dueMoreFiltersDrawer"
                 x-show="showMoreFilters"
                 x-cloak
                 class="w-full pt-2 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 md:flex md:flex-wrap items-center gap-2 order-3 md:order-4">
                <div class="w-full md:w-48 flex-shrink-0">
                    <select name="package_id"
                            aria-label="{{ __('Package') }}"
                            onchange="this.form.submit()"
                            class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-medium text-slate-700">
                        <option value="all">{{ __('All Packages') }}</option>
                        @foreach($packages as $p)
                            <option value="{{ $p->id }}" {{ (string)$packageFilter === (string)$p->id ? 'selected' : '' }}>
                                {{ $p->name }} (@currency($p->price))
                            </option>
                        @endforeach
                    </select>
                </div>

                @if(isset($resellers) && count($resellers) > 0)
                    <div class="w-full md:w-48 flex-shrink-0">
                        <select name="reseller_id"
                                aria-label="{{ __('Partner / Reseller') }}"
                                onchange="this.form.submit()"
                                class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-medium text-slate-700">
                            <option value="all">{{ __('All Partners') }}</option>
                            <option value="direct" {{ ($resellerFilter ?? '') === 'direct' ? 'selected' : '' }}>{{ __('Direct (No Partner)') }}</option>
                            @foreach($resellers as $reseller)
                                <option value="{{ $reseller->id }}" {{ (string)($resellerFilter ?? '') === (string)$reseller->id ? 'selected' : '' }}>
                                    {{ $reseller->name }} ({{ $reseller->code ?: 'Reseller' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if(!$isCollector && count($collectors) > 0)
                    <div class="w-full md:w-52 flex-shrink-0">
                        <select name="collector_id"
                                aria-label="{{ __('Field Collector') }}"
                                onchange="this.form.submit()"
                                class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-medium text-slate-700">
                            <option value="all">{{ __('All Collectors') }}</option>
                            @foreach($collectors as $c)
                                <option value="{{ $c->id }}" {{ (string)($collectorFilter ?? '') === (string)$c->id ? 'selected' : '' }}>
                                    {{ $c->name }} ({{ $c->phone ?: 'Staff' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            {{-- Action Row: [More Filters] [Filter] [Reset] (Always 1 line on Mobile) --}}
            <div class="grid grid-cols-3 md:flex md:items-center gap-1.5 order-4 md:order-3 md:ml-auto flex-shrink-0">
                <button type="button"
                        @click="showMoreFilters = !showMoreFilters"
                        :aria-expanded="showMoreFilters.toString()"
                        aria-controls="dueMoreFiltersDrawer"
                        :class="showMoreFilters || {{ $activeMoreCount }} > 0 ? 'bg-cyan-50 text-cyan-700 border-cyan-300 ring-1 ring-cyan-200' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200'"
                        class="h-[34px] px-2.5 rounded-lg border text-xs font-medium transition inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                    <i class="fas fa-sliders-h text-[10px]"></i>
                    <span>{{ __('More Filters') }}</span>
                    @if($activeMoreCount > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-cyan-600 text-white leading-none">{{ $activeMoreCount }}</span>
                    @endif
                </button>

                <button type="submit"
                        class="h-[34px] bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs px-3 rounded-lg shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                    <i class="fas fa-filter text-[10px]"></i>
                    <span>{{ __('Filter') }}</span>
                </button>

                <a href="{{ route('tenant.collector.due-customers') }}"
                   class="h-[34px] bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs px-2.5 rounded-lg border border-slate-200/80 transition inline-flex items-center justify-center gap-1 whitespace-nowrap">
                    <i class="fas fa-rotate-left text-[10px]"></i>
                    <span>{{ __('Reset') }}</span>
                </a>
            </div>
        </form>
    </div>

    {{-- 4. STANDARD COMPACT TABLE (AGENTS.md Rule 6: 7 Core Columns, rounded-md, m-[3px]) --}}
    <div id="dueCustomersTableCard" class="bg-white rounded-md border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto m-[3px]">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center no-sort">#</th>
                        <th class="text-center font-semibold">{{ __('Customer ID') }}</th>
                        <th class="text-center font-semibold">{{ __('Customer Name') }}</th>
                        <th class="text-center font-semibold">{{ __('Mobile') }}</th>
                        <th class="text-center font-semibold no-sort">{{ __('Status') }}</th>
                        <th class="text-center font-semibold">{{ __('Due Amount') }}</th>
                        <th class="w-16 text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr x-show="searchQuery && totalMatchingRows === 0" x-cloak class="no-record-row">
                        <td colspan="7" class="text-center py-5 text-slate-500 bg-slate-50/50">
                            <i class="fas fa-search text-slate-400 mr-1.5"></i>
                            <span class="text-xs font-medium">{{ __('No matching subscribers found on this page.') }}</span>
                        </td>
                    </tr>
                    @forelse($customers as $index => $customer)
                        @php
                            $dueAmt = (float)($customer->due_amount ?? 0);
                            $monthlyAmt = (float)($customer->monthly_bill ?? ($customer->package?->price ?? 0));
                            $cleanPhone = preg_replace('/[^0-9]/', '', $customer->phone ?? '');
                            $intlPhone = str_starts_with($cleanPhone, '0') ? '88' . $cleanPhone : $cleanPhone;
                            $waAmount = $dueAmt > 0 ? $dueAmt : $monthlyAmt;
                            $waMessage = rawurlencode("Dear Customer ({$customer->username}), your internet bill is Tk " . number_format($waAmount, 2) . ". Please pay your bill to keep your internet connection active. Thank you - " . ($tenant->company_name ?? 'ISP'));

                            $rawStatus = strtolower($customer->status ?? '');
                            $isExpired = in_array($rawStatus, ['expired', 'suspended'])
                                || ($customer->expiry_date && \Carbon\Carbon::parse($customer->expiry_date)->endOfDay()->isPast());
                            $hasDue = $dueAmt > 0 || $rawStatus === 'due';

                            $areaName = (is_object($customer->zone) ? ($customer->zone->name ?? '') : $customer->zone)
                                ?: ($customer->coverageZone?->name ?: ($customer->address ?: '—'));
                            $partnerName = $customer->reseller
                                ? ($customer->reseller->code ?: $customer->reseller->name)
                                : __('Direct');

                            $rowPayload = [
                                'id' => $customer->id,
                                'customer_code' => $customer->customer_id ?: $customer->username,
                                'name' => $customer->name ?: $customer->username,
                                'username' => $customer->username,
                                'father_name' => $customer->father_name ?: '—',
                                'phone' => $customer->phone ?: '',
                                'area' => $areaName,
                                'partner' => $partnerName,
                                'package' => $customer->package_display_name ?: '—',
                                'monthly_bill' => number_format($monthlyAmt, 2),
                                'due_amount' => number_format($dueAmt, 2),
                                'expiry_date' => $customer->expiry_date ? \Carbon\Carbon::parse($customer->expiry_date)->format('d M Y') : '—',
                                'status_label' => ($isExpired && $hasDue) ? __('Expired & Due') : ($isExpired ? __('Expired') : ($hasDue ? __('Due') : __('Active'))),
                                'collect_url' => route('tenant.collector.collect-page', $customer->id),
                                'wa_url' => $intlPhone ? "https://wa.me/{$intlPhone}?text={$waMessage}" : '',
                            ];
                            $searchBlob = strtolower(implode(' ', [
                                $rowPayload['customer_code'],
                                $rowPayload['name'],
                                $rowPayload['username'],
                                $rowPayload['phone'],
                                $rowPayload['area'],
                                $rowPayload['package'],
                                $rowPayload['father_name'],
                            ]));
                        @endphp
                        <tr data-search="{{ $searchBlob }}">
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">{{ $customers->firstItem() + $index }}</td>

                            <td class="text-center font-mono font-bold text-slate-800 text-xs whitespace-nowrap">
                                {{ $rowPayload['customer_code'] }}
                            </td>

                            <td class="text-left font-medium text-slate-900 text-xs whitespace-nowrap">
                                {{ $rowPayload['name'] }}
                            </td>

                            <td class="text-center font-mono text-xs whitespace-nowrap">
                                @if(!empty($customer->phone))
                                    <a href="tel:{{ $customer->phone }}"
                                       class="inline-flex items-center gap-1 text-slate-700 hover:text-cyan-700 font-semibold">
                                        <i class="fas fa-phone text-emerald-600 text-[10px]"></i>
                                        <span>{{ $customer->phone }}</span>
                                    </a>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="text-center whitespace-nowrap">
                                @if($isExpired && $hasDue)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        <span>{{ __('Expired & Due') }}</span>
                                    </span>
                                @elseif($isExpired)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        <span>{{ __('Expired') }}</span>
                                    </span>
                                @elseif($hasDue)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>{{ __('Due') }}</span>
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>{{ __('Active') }}</span>
                                    </span>
                                @endif
                            </td>

                            <td class="text-right font-mono font-bold text-xs whitespace-nowrap {{ $dueAmt > 0 ? 'text-rose-600' : 'text-slate-500' }}">
                                @currency($dueAmt)
                            </td>

                            <td class="text-center whitespace-nowrap">
                                <button type="button"
                                        @click='toggleMenu(@json($rowPayload), $event)'
                                        class="w-7 h-7 rounded-md bg-slate-50 hover:bg-slate-100 text-slate-600 hover:text-cyan-700 border border-slate-200 inline-flex items-center justify-center transition cursor-pointer"
                                        aria-label="{{ __('Row Actions') }}">
                                    <i class="fas fa-ellipsis-vertical text-xs"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr class="no-record-row">
                            <td colspan="7" class="text-center py-6 text-slate-400">
                                <i class="fas fa-circle-check text-xl mb-1 block text-emerald-500"></i>
                                <span class="font-medium text-slate-600 text-xs">{{ __('No due or expired customers found in the selected scope.') }}</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Standard Pagination --}}
        @if($customers->hasPages())
            <div class="p-2.5 border-t border-slate-200 bg-slate-50/60">
                {{ $customers->links() }}
            </div>
        @endif
    </div>

    {{-- 5. GLOBAL FLOATING 3-DOT ACTION DRAWER (AGENTS.md Rule 6: outside table, fixed z-50) --}}
    <div x-show="activeMenuCustomer !== null"
         @click.away="activeMenuCustomer = null"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="transform opacity-0 scale-95"
         x-transition:enter-end="transform opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="transform opacity-100 scale-100"
         x-transition:leave-end="transform opacity-0 scale-95"
         :style="{
             top: menuPos.top,
             bottom: menuPos.bottom,
             right: menuPos.right,
             left: menuPos.left
         }"
         class="fixed z-50 w-44 bg-white rounded-lg shadow-xl border border-slate-200 py-1 text-xs divide-y divide-slate-100"
         style="display: none;">
        <div class="py-0.5">
            <a :href="activeMenuCustomer?.collect_url"
               class="w-full px-3 py-1.5 hover:bg-cyan-50 text-cyan-700 font-semibold flex items-center gap-2 transition text-left">
                <i class="fas fa-cash-register w-3.5 text-center text-[11px]"></i>
                <span>{{ __('Collect Bill') }}</span>
            </a>
            <button type="button"
                    @click="openDetailsFromMenu()"
                    class="w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 font-medium flex items-center gap-2 transition text-left cursor-pointer">
                <i class="fas fa-eye text-slate-500 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('View Details') }}</span>
            </button>
        </div>
        <div class="py-0.5" x-show="activeMenuCustomer?.phone">
            <a :href="'tel:' + (activeMenuCustomer?.phone || '')"
               class="w-full px-3 py-1.5 hover:bg-emerald-50 text-slate-700 hover:text-emerald-700 font-medium flex items-center gap-2 transition text-left">
                <i class="fas fa-phone text-emerald-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('Call Customer') }}</span>
            </a>
            <a :href="activeMenuCustomer?.wa_url"
               target="_blank"
               x-show="activeMenuCustomer?.wa_url"
               class="w-full px-3 py-1.5 hover:bg-emerald-50 text-slate-700 hover:text-emerald-700 font-medium flex items-center gap-2 transition text-left">
                <i class="fab fa-whatsapp text-emerald-600 w-3.5 text-center text-[11px]"></i>
                <span>{{ __('WhatsApp Reminder') }}</span>
            </a>
        </div>
    </div>

    {{-- 6. LIGHT NATURAL VIEW DETAILS MODAL (AGENTS.md Rule 7) --}}
    <div x-show="detailsCustomer !== null"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-3 bg-slate-900/40 backdrop-blur-[1px]">
        <div @click.away="detailsCustomer = null"
             class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-2xl overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-slate-800 truncate" x-text="detailsCustomer?.name"></h3>
                        <p class="text-[11px] font-mono text-slate-500 truncate" x-text="detailsCustomer?.customer_code"></p>
                    </div>
                </div>
                <button type="button"
                        @click="detailsCustomer = null"
                        class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="p-4 grid grid-cols-2 gap-2.5 text-xs">
                <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/70">
                    <span class="text-[10px] uppercase text-slate-500 block">{{ __('Mobile') }}</span>
                    <span class="font-mono font-semibold text-slate-800" x-text="detailsCustomer?.phone || '—'"></span>
                </div>
                <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/70">
                    <span class="text-[10px] uppercase text-slate-500 block">{{ __('Status') }}</span>
                    <span class="font-semibold text-slate-800" x-text="detailsCustomer?.status_label"></span>
                </div>
                <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/70">
                    <span class="text-[10px] uppercase text-slate-500 block">{{ __('Package') }}</span>
                    <span class="font-semibold text-slate-800" x-text="detailsCustomer?.package"></span>
                </div>
                <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/70">
                    <span class="text-[10px] uppercase text-slate-500 block">{{ __('Area') }}</span>
                    <span class="font-semibold text-slate-800 truncate block" x-text="detailsCustomer?.area"></span>
                </div>
                <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/70">
                    <span class="text-[10px] uppercase text-slate-500 block">{{ __('Guardian Name') }}</span>
                    <span class="font-semibold text-slate-800 truncate block" x-text="detailsCustomer?.father_name"></span>
                </div>
                <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/70">
                    <span class="text-[10px] uppercase text-slate-500 block">{{ __('Partner') }}</span>
                    <span class="font-semibold text-slate-800 truncate block" x-text="detailsCustomer?.partner"></span>
                </div>
                <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/70">
                    <span class="text-[10px] uppercase text-slate-500 block">{{ __('Monthly Bill') }}</span>
                    <span class="font-mono font-bold text-slate-800" x-text="currencySymbol + ' ' + (detailsCustomer?.monthly_bill || '0.00')"></span>
                </div>
                <div class="p-2 rounded-lg bg-rose-50/70 border border-rose-200/80">
                    <span class="text-[10px] uppercase text-rose-600 block">{{ __('Due Amount') }}</span>
                    <span class="font-mono font-bold text-rose-700" x-text="currencySymbol + ' ' + (detailsCustomer?.due_amount || '0.00')"></span>
                </div>
            </div>

            <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                <button type="button"
                        @click="detailsCustomer = null"
                        class="h-[34px] px-3 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">
                    {{ __('Close') }}
                </button>
                <a :href="detailsCustomer?.collect_url"
                   class="h-[34px] px-4 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold inline-flex items-center gap-1.5">
                    <i class="fas fa-cash-register text-[11px]"></i>
                    <span>{{ __('Collect Bill') }}</span>
                </a>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function dueCustomersManager() {
    return {
        activeMenuCustomer: null,
        detailsCustomer: null,
        menuPos: { top: 'auto', bottom: 'auto', right: 'auto', left: 'auto' },
        currencySymbol: @js($currencySymbol ?? 'BDT'),
        showMoreFilters: {{ $isMoreOpen ? 'true' : 'false' }},
        searchQuery: @json($search ?? ''),
        searchDebounceTimer: null,
        totalMatchingRows: null,
        isSearching: false,

        init() {
            if (this.searchQuery) {
                this.$nextTick(() => {
                    this.filterRowsOnly(this.searchQuery);
                    const input = document.getElementById('dueSearchInput');
                    if (input) {
                        input.focus();
                        input.setSelectionRange(input.value.length, input.value.length);
                    }
                });
            }
        },

        toggleMenu(customer, event) {
            if (this.activeMenuCustomer && this.activeMenuCustomer.id === customer.id) {
                this.activeMenuCustomer = null;
                return;
            }
            this.activeMenuCustomer = customer;

            const targetEl = event.currentTarget || event.target.closest('button');
            if (!targetEl) return;

            const rect = targetEl.getBoundingClientRect();
            const dropdownHeight = 148;
            const spaceBelow = window.innerHeight - rect.bottom;
            const right = Math.max(10, window.innerWidth - rect.right);

            if (spaceBelow >= dropdownHeight) {
                this.menuPos = {
                    top: `${Math.round(rect.bottom) + 2}px`,
                    bottom: 'auto',
                    right: `${right}px`,
                    left: 'auto'
                };
            } else {
                this.menuPos = {
                    top: 'auto',
                    bottom: `${Math.round(window.innerHeight - rect.top) + 2}px`,
                    right: `${right}px`,
                    left: 'auto'
                };
            }
        },

        openDetailsFromMenu() {
            if (!this.activeMenuCustomer) return;
            this.detailsCustomer = this.activeMenuCustomer;
            this.activeMenuCustomer = null;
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
                const text = (row.dataset.search || row.innerText || '').toLowerCase();
                const matches = !term || text.includes(term);
                row.style.display = matches ? '' : 'none';
                if (matches) matchCount++;
            });
            this.totalMatchingRows = term ? matchCount : null;
        },

        async fetchData() {
            const form = document.getElementById('dueFilterForm');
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

                    const newTable = doc.querySelector('#dueCustomersTableCard');
                    const curTable = document.querySelector('#dueCustomersTableCard');
                    if (newTable && curTable) {
                        curTable.innerHTML = newTable.innerHTML;
                    }

                    const newKpi = doc.querySelector('#dueCustomersKpiStrip');
                    const curKpi = document.querySelector('#dueCustomersKpiStrip');
                    if (newKpi && curKpi) {
                        curKpi.innerHTML = newKpi.innerHTML;
                    }

                    this.filterRowsOnly(this.searchQuery);
                    window.history.replaceState({}, '', url);
                }
            } catch (err) {
                console.error('Live search error:', err);
            } finally {
                this.isSearching = false;
            }
        },

        clearLiveSearch() {
            this.searchQuery = '';
            clearTimeout(this.searchDebounceTimer);
            const input = document.getElementById('dueSearchInput');
            if (input) input.value = '';
            this.filterRowsOnly('');
            this.fetchData();
        },

        submitSearchNow() {
            clearTimeout(this.searchDebounceTimer);
            this.fetchData();
        }
    };
}
</script>
@endpush
