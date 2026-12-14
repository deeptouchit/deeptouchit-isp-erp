@extends('tenant.layouts.app')

@section('title', __('Dashboard') . ' - ' . ($tenant->company_name ?? $tenant->name ?? __('ISP Management')))

@push('styles')
<style>
    .dash-top-backdrop {
        background-image:
            linear-gradient(180deg, rgba(248, 250, 252, 0.05) 0%, rgba(248, 250, 252, 0.15) 55%, rgba(248, 250, 252, 0.92) 100%),
            url('{{ asset('images/dashboard/top-hills-bg.jpg') }}');
        background-size: cover;
        background-position: center 58%;
    }
    .dark .dash-top-backdrop {
        background-image:
            linear-gradient(180deg, rgba(15, 23, 42, 0.45) 0%, rgba(15, 23, 42, 0.72) 60%, rgba(15, 23, 42, 0.96) 100%),
            url('{{ asset('images/dashboard/top-hills-bg.jpg') }}');
        background-position: center 58%;
    }
    .dash-network-card {
        background-image:
            linear-gradient(95deg, rgba(110, 208, 214, 0.92) 0%, rgba(156, 224, 230, 0.72) 48%, rgba(125, 211, 252, 0.18) 100%),
            url('{{ asset('images/dashboard/network-overview-bg.jpg') }}');
        background-size: cover;
        background-position: right center;
    }
    .dark .dash-network-card {
        background-image:
            linear-gradient(95deg, rgba(14, 79, 92, 0.92) 0%, rgba(17, 94, 117, 0.82) 52%, rgba(12, 74, 110, 0.65) 100%),
            url('{{ asset('images/dashboard/network-overview-bg.jpg') }}');
    }
    .dash-billing-hero {
        background: linear-gradient(135deg, #e6faf1 0%, #d9f7ea 100%);
    }
    .dark .dash-billing-hero {
        background: linear-gradient(135deg, rgba(6, 78, 59, 0.45) 0%, rgba(20, 83, 45, 0.35) 100%);
    }
</style>
@endpush

@section('content')
@php
    $dashUser = $user ?? auth()->user();
    $customersDashUrl = route('tenant.customers.index');
    $dueInvoicesDashUrl = (($dashUser?->hasPermission('billing.invoices') ?? false) || ($dashUser?->hasPermission('billing.invoices_access') ?? false))
        ? route('tenant.finance.invoices', ['status' => 'due'])
        : (($dashUser?->hasPermission('billing.collect') ?? false)
            ? route('tenant.collector.due-customers')
            : route('tenant.finance.cash-handover'));
    $ticketsDashUrl = route('tenant.tickets.index');
    $collectionsDashUrl = (($dashUser?->hasPermission('billing.invoices') ?? false) || ($dashUser?->hasPermission('billing.payments_view') ?? false))
        ? route('tenant.finance.payments')
        : route('tenant.collector.due-customers');

    $kpiCards = [];
    if ($canViewCustomers) {
        $activeSharePct = $totalCustomers > 0 ? round(($activeCustomers / $totalCustomers) * 100, 1) : null;
        $inactiveSharePct = $totalCustomers > 0 ? round(($expiredCustomers / $totalCustomers) * 100, 1) : null;
        $kpiCards[] = [
            'label' => __('Total Customers'),
            'value' => number_format($totalCustomers),
            'badge' => $customerGrowthPct !== null ? (($customerGrowthPct >= 0 ? '↑ +' : '↓ ') . abs($customerGrowthPct) . '%') : null,
            'badge_class' => ($customerGrowthPct ?? 0) >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400',
            'href' => $customersDashUrl,
            'icon' => 'fa-users',
            'icon_class' => 'bg-sky-600 text-white',
        ];
        $kpiCards[] = [
            'label' => __('Active Connections'),
            'value' => number_format($activeCustomers),
            'badge' => $activeSharePct !== null ? ($activeSharePct . '%') : null,
            'badge_class' => 'text-emerald-600 dark:text-emerald-400',
            'href' => route('tenant.customers.index', ['status' => 'active']),
            'icon' => 'fa-wifi',
            'icon_class' => 'bg-emerald-600 text-white',
        ];
        $kpiCards[] = [
            'label' => __('Inactive'),
            'value' => number_format($expiredCustomers),
            'badge' => $inactiveSharePct !== null ? ($inactiveSharePct . '%') : null,
            'badge_class' => 'text-rose-600 dark:text-rose-400',
            'href' => route('tenant.customers.expired'),
            'icon' => 'fa-circle-pause',
            'icon_class' => 'bg-rose-600 text-white',
        ];
    }
    if ($canViewBilling) {
        $kpiCards[] = [
            'label' => __('This Month Collection'),
            'amount' => $thisMonthCollection ?? $monthlyRevenue,
            'badge' => null,
            'href' => $collectionsDashUrl,
            'icon' => 'fa-hand-holding-dollar',
            'icon_class' => 'bg-cyan-600 text-white',
        ];
        $kpiCards[] = [
            'label' => __('Monthly Revenue'),
            'amount' => $monthlyRevenue,
            'badge' => $revenueGrowthPct !== null ? (($revenueGrowthPct >= 0 ? '↑ +' : '↓ ') . abs($revenueGrowthPct) . '%') : null,
            'badge_class' => ($revenueGrowthPct ?? 0) >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400',
            'href' => $collectionsDashUrl,
            'icon' => 'fa-coins',
            'icon_class' => 'bg-violet-600 text-white',
        ];
        $kpiCards[] = [
            'label' => __('Overdue Invoices'),
            'value' => number_format($dueInvoicesCount ?? $dueCustomers),
            'badge' => $collectionRate !== null ? ($collectionRate . '% ' . __('paid')) : null,
            'badge_class' => 'text-amber-600 dark:text-amber-400',
            'href' => $dueInvoicesDashUrl,
            'icon' => 'fa-triangle-exclamation',
            'icon_class' => 'bg-amber-500 text-white',
        ];
    }

    $showNetworkCard = $canViewRouters || $canViewOnline || $canViewOlts || $canViewOnus;
    $showTrendCard = $canViewBilling;
    $hasAnyDashboardModule = !empty($kpiCards)
        || $showNetworkCard
        || $canViewTickets
        || $canViewSubscription
        || $canViewFieldJobs
        || $canViewInstallations
        || $canViewResellers
        || $canViewWallet;

    // Semantic network status (never claim Online when 0 routers exist)
    if ($routerCount <= 0) {
        $netStatusLabel = __('Not Configured');
        $netStatusClass = 'text-slate-500 dark:text-slate-400';
        $netDotClass = 'bg-slate-400';
    } elseif ($onlineRouters === $routerCount) {
        $netStatusLabel = __('Online');
        $netStatusClass = 'text-emerald-600 dark:text-emerald-400';
        $netDotClass = 'bg-emerald-500';
    } elseif ($onlineRouters > 0) {
        $netStatusLabel = __('Degraded');
        $netStatusClass = 'text-amber-600 dark:text-amber-400';
        $netDotClass = 'bg-amber-500';
    } else {
        $netStatusLabel = __('Offline');
        $netStatusClass = 'text-rose-600 dark:text-rose-400';
        $netDotClass = 'bg-rose-500';
    }

    $gaugePercent = $routerCount > 0
        ? (int) round(($onlineRouters / max(1, $routerCount)) * 100)
        : null;
    $gaugeDash = $gaugePercent !== null ? round(($gaugePercent / 100) * 157, 1) : 0;

    $bandwidthText = ($totalBandwidthMbps ?? 0) >= 1000
        ? number_format($totalBandwidthMbps / 1000, 2) . ' Gbps'
        : (($totalBandwidthMbps ?? 0) > 0 ? number_format($totalBandwidthMbps, 0) . ' Mbps' : __('Unavailable'));

    // Build the initial SVG data from the real, tenant-scoped 7-day collection series.
    $barMax = max(1, collect($dailyCollectionBars ?? [])->max('amount') ?? 1);
    $hasAnyCollectionPoints = collect($dailyCollectionBars ?? [])->sum('amount') > 0;
    $svgPoints = [];
    $chartNodes = [];
    $barList = $dailyCollectionBars ?? [];
    $barCount = count($barList);
    foreach ($barList as $idx => $b) {
        $x = $barCount > 1 ? round(($idx / ($barCount - 1)) * 280 + 10, 1) : 150;
        $y = round(92 - (($b['amount'] / $barMax) * 70), 1);
        $svgPoints[] = "{$x},{$y}";
        $chartNodes[] = [
            'x' => $x,
            'y' => $y,
            'label' => $b['label'],
            'date' => $b['date'] ?? $b['label'],
            'amount' => $b['amount'],
            'formatted' => currency($b['amount']),
        ];
    }
    $svgLine = implode(' ', $svgPoints);
    $svgArea = !empty($svgPoints) ? "10,98 {$svgLine} 290,98" : '';
@endphp

<div class="space-y-3">
    {{-- Top Scenic Telecom Header + KPI Wrapper --}}
    @php
        $mobileActionCount = 1 + ($canViewCustomers ? 1 : 0) + ($canViewBilling ? 1 : 0);
        $mobileActionGridClass = $mobileActionCount === 3 ? 'grid-cols-3' : ($mobileActionCount === 2 ? 'grid-cols-2' : 'grid-cols-1');
    @endphp
    <div x-data="dashboardCustomerSearch({ endpoint: @js(route('tenant.customers.quick-search')), indexUrl: @js($customersDashUrl) })" class="dash-top-backdrop relative overflow-hidden rounded-lg p-[5px] sm:px-3 sm:pt-4 sm:pb-3 space-y-2 sm:space-y-3">
        {{-- Compact Floating Header Controls (center left open for hill & telecom tower) --}}
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-start justify-between gap-1.5 sm:gap-2">
            <div class="flex w-full items-center justify-between gap-2 sm:w-auto">
                <div class="inline-flex min-w-0 items-center gap-2 bg-white/90 dark:bg-slate-900/90 backdrop-blur-xs px-2.5 py-1.5 rounded-lg border border-white/90 dark:border-slate-800 shadow-xs w-fit max-w-full">
                <div class="w-6 h-6 rounded-md bg-cyan-50 dark:bg-cyan-950/60 text-cyan-600 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-800 flex items-center justify-center text-xs flex-shrink-0">
                    <i class="fas fa-tower-broadcast"></i>
                </div>
                <h1 class="truncate text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 tracking-tight whitespace-nowrap">{{ $dashUser?->role_badge['label'] ?? __('Dashboard') }}</h1>
                </div>
                @if($isReseller && $canViewCustomers)
                    <button type="button" @click="toggleSearch()" :aria-expanded="searchOpen.toString()" aria-controls="dashboardCustomerSearch" aria-label="{{ __('Search customers') }}" class="h-[32px] w-[32px] sm:h-[34px] sm:w-[34px] inline-flex items-center justify-center rounded-lg border border-slate-200/80 bg-white/95 text-slate-700 shadow-xs transition hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 dark:border-slate-700 dark:bg-slate-900/90 dark:text-slate-200">
                        <i class="fas fa-search text-[11px]" aria-hidden="true"></i>
                    </button>
                @endif
            </div>
            @if($isReseller && $canViewCustomers)
                <form id="dashboardCustomerSearch" method="GET" action="{{ $customersDashUrl }}" @submit.prevent="submitSearch()" x-show="searchOpen" x-cloak class="relative z-20 order-3 flex w-full items-center rounded-lg border border-slate-200/80 bg-white/95 p-1 shadow-sm dark:border-slate-700 dark:bg-slate-900/95 sm:order-none sm:mt-0 sm:max-w-[300px]">
                    <label for="dashboard-customer-search" class="sr-only">{{ __('Search customers') }}</label>
                    <i class="fas fa-search px-1 text-[10px] text-slate-400" :class="loading ? 'fa-circle-notch fa-spin text-cyan-600' : ''" aria-hidden="true"></i>
                    <input x-ref="customerSearch" id="dashboard-customer-search" type="search" name="search" x-model="query" @input="onInput()" @keydown.escape.prevent="closeSearch()" autocomplete="off" placeholder="{{ __('Search customer...') }}" aria-label="{{ __('Search customers') }}" class="h-[30px] min-w-0 w-full rounded-md border-0 bg-transparent px-1 text-[11px] text-slate-800 outline-none placeholder:text-slate-400 focus:ring-2 focus:ring-cyan-500/30 dark:text-slate-100">
                    <button type="button" x-show="query" x-cloak @click="clearSearch()" aria-label="{{ __('Clear customer search') }}" class="grid h-[30px] w-[24px] shrink-0 place-items-center text-slate-400 hover:text-rose-500"><i class="fas fa-times text-[10px]" aria-hidden="true"></i></button>
                </form>
                <div x-show="searchOpen && query.trim()" x-cloak class="relative z-30 order-4 w-full overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900 sm:absolute sm:right-0 sm:top-[42px] sm:w-[360px]"><div class="max-h-64 overflow-y-auto"><template x-if="loading && results.length === 0"><div class="p-4 text-center text-xs text-slate-400">{{ __('Searching...') }}</div></template><template x-if="!loading && results.length === 0 && query.trim()"><div class="p-4 text-center text-xs text-slate-400">{{ __('No matching customers found') }}</div></template><template x-for="result in results" :key="result.id"><a :href="result.url" class="flex items-center justify-between gap-3 border-b border-slate-100 px-3 py-2.5 text-xs transition hover:bg-cyan-50 dark:border-slate-800 dark:hover:bg-slate-800"><span class="min-w-0"><span class="block truncate font-semibold text-slate-700 dark:text-slate-200" x-text="result.name"></span><span class="block truncate text-[10px] text-slate-400" x-text="result.customer_id + ' · ' + (result.phone || '')"></span></span><span class="shrink-0 text-[10px] font-semibold text-cyan-600" x-text="result.status"></span></a></template></div></div>
            @endif
            <div class="grid {{ $mobileActionGridClass }} sm:flex sm:items-center gap-1.5 sm:gap-2">
                <span class="hidden md:inline-flex h-[34px] px-3 items-center gap-1.5 rounded-lg bg-white/95 dark:bg-slate-900/90 border border-slate-200/80 dark:border-slate-700 shadow-xs text-xs font-medium text-slate-700 dark:text-slate-200 whitespace-nowrap">
                    <i class="far fa-calendar text-slate-500 dark:text-slate-400 text-[11px]"></i>
                    <span>{{ now()->format('D, d M Y') }}</span>
                </span>
            </div>
            <div class="grid {{ $mobileActionGridClass }} sm:flex sm:items-center gap-1.5 sm:gap-2">
                <form method="GET" action="{{ route('tenant.dashboard') }}" class="inline-flex w-full sm:w-auto">
                    <select name="period" onchange="this.form.submit()" aria-label="{{ __('Period') }}" class="h-[32px] sm:h-[34px] px-1.5 sm:px-2.5 rounded-lg bg-white/95 dark:bg-slate-900/90 border border-slate-200/80 dark:border-slate-700 shadow-xs text-[11px] sm:text-xs font-medium text-slate-700 dark:text-slate-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 w-full">
                        <option value="30d" @selected(($period ?? '30d') === '30d')>{{ __('Last 30 Days') }}</option>
                        <option value="month" @selected(($period ?? '30d') === 'month')>{{ __('This Month') }}</option>
                        <option value="7d" @selected(($period ?? '30d') === '7d')>{{ __('Last 7 Days') }}</option>
                    </select>
                </form>
                @if($canViewCustomers)
                    <a href="{{ $customersDashUrl }}" class="h-[32px] sm:h-[34px] px-1.5 sm:px-3 bg-white/95 hover:bg-white dark:bg-slate-900/90 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 dark:border-slate-700 shadow-xs transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap">
                        <i class="fas fa-users text-sky-600 dark:text-sky-400 text-[10px]"></i>
                        <span>{{ __('Customers') }}</span>
                    </a>
                @endif
                @if($canViewBilling)
                    <a href="{{ $dueInvoicesDashUrl }}" class="h-[32px] sm:h-[34px] px-1.5 sm:px-3 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap">
                        <i class="fas fa-file-invoice text-[10px]"></i>
                        <span>{{ __('Billing') }}</span>
                    </a>
                @endif
            </div>
        </div>
    @if(!$hasAnyDashboardModule)
        <div class="relative z-10 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-6 text-center space-y-2">
            <div class="w-10 h-10 rounded-full bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 text-amber-600 dark:text-amber-300 mx-auto flex items-center justify-center">
                <i class="fas fa-shield-halved text-sm"></i>
            </div>
            <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ __('Limited Workspace Access') }}</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                {{ __('Your current role has no module permissions enabled. Please contact your Super Admin to assign permissions for your account.') }}
            </p>
        </div>
    @else
        {{-- Top Colorful KPI Strip --}}
        @if(!empty($kpiCards))
            <div id="dashboard-kpi-strip" class="relative z-10 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
                @foreach($kpiCards as $card)
                    <a href="{{ $card['href'] }}" class="overflow-hidden rounded-lg bg-white/95 dark:bg-slate-900/95 border border-slate-200/80 dark:border-slate-800 hover:border-cyan-300 dark:hover:border-cyan-700 shadow-sm flex items-stretch transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="w-11 sm:w-12 {{ $card['icon_class'] }} flex items-center justify-center flex-shrink-0 text-base sm:text-lg">
                            <i class="fas {{ $card['icon'] }}"></i>
                        </div>
                        <div class="min-w-0 flex-1 px-2.5 sm:px-3 py-2.5 flex flex-col justify-center gap-0.5">
                            <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 block truncate">{{ $card['label'] }}</span>
                            @isset($card['amount'])
                                <span class="text-sm sm:text-base font-bold font-mono text-slate-900 dark:text-slate-100 leading-tight truncate">@currency($card['amount'])</span>
                            @else
                                <span class="text-sm sm:text-base font-bold font-mono text-slate-900 dark:text-slate-100 leading-tight truncate">{{ $card['value'] }}</span>
                            @endisset
                            @if(!empty($card['badge']))
                                <span class="text-[11px] font-bold whitespace-nowrap {{ $card['badge_class'] }}">
                                    {{ $card['badge'] }}
                                </span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

        {{-- Middle Row: Network Overview Banner + Interactive Collection Trend Chart --}}
        @if($showNetworkCard || $showTrendCard)
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
                @if($showNetworkCard)
                    @php
                        $initOnlineRouters = $cachedNetworkLive['online_routers'] ?? $onlineRouters;
                        $initTotalRouters = $cachedNetworkLive['total_routers'] ?? $routerCount;
                        $initSessions = $cachedNetworkLive['pppoe_sessions'] ?? ($onlineSessionsCount ?? 0);
                        $initUsageMbps = $cachedNetworkLive['current_usage_mbps'] ?? null;
                        $initCapMbps = ($cachedNetworkLive['total_bandwidth_mbps'] ?? $totalBandwidthMbps) ?: 0;
                        $initUtilPct = $cachedNetworkLive['utilization_percent'] ?? $gaugePercent;
                    @endphp
                    <div x-data="dashboardNetworkOverview({
                            endpoint: @js(route('tenant.dashboard.network-live')),
                            onlineRouters: {{ (int) $initOnlineRouters }},
                            totalRouters: {{ (int) $initTotalRouters }},
                            pppoeSessions: {{ (int) $initSessions }},
                            hasOnlineColumn: {{ ($hasOnlineColumn ?? false) ? 'true' : 'false' }},
                            currentUsageMbps: {{ $initUsageMbps !== null ? (float) $initUsageMbps : 'null' }},
                            totalBandwidthMbps: {{ (float) $initCapMbps }},
                            utilizationPercent: {{ $initUtilPct !== null ? (int) $initUtilPct : 'null' }}
                        })"
                        class="{{ $showTrendCard ? 'lg:col-span-7' : 'lg:col-span-12' }} dash-network-card relative overflow-hidden rounded-lg border border-cyan-300/80 dark:border-cyan-800/70 shadow-xs p-4 flex flex-col justify-between gap-3">
                        <div class="relative z-10 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-9 h-9 rounded-full bg-white/95 dark:bg-slate-900/90 border border-cyan-200 dark:border-cyan-800 text-cyan-600 dark:text-cyan-300 flex items-center justify-center shadow-xs flex-shrink-0">
                                    <i class="fas fa-tower-cell"></i>
                                </div>
                                <div class="min-w-0">
                                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ __('Network Overview') }}</h2>
                                    <p class="text-[11px] text-slate-700/85 dark:text-slate-300 truncate">{{ __('Live network status, bandwidth usage and connection health.') }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="relative z-10 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                            <div class="sm:col-span-6 space-y-1.5">
                                @if($canViewRouters)
                                    <div class="bg-white/92 dark:bg-slate-900/85 rounded-xl px-3.5 py-1.5 shadow-xs flex items-center justify-between text-xs">
                                        <span class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-200">
                                            <span class="w-2.5 h-2.5 rounded-full" :class="statusDotClass"></span>
                                            {{ __('Core Network') }}
                                        </span>
                                        <span class="font-bold" :class="statusTextClass" x-text="statusLabel">{{ $netStatusLabel }}</span>
                                    </div>
                                    <a href="{{ route('tenant.network.mikrotik') }}" class="bg-white/92 hover:bg-white dark:bg-slate-900/85 dark:hover:bg-slate-900 rounded-xl px-3.5 py-1.5 shadow-xs flex items-center justify-between text-xs transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                                        <span class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-200">
                                            <span class="w-2.5 h-2.5 rounded-full" :class="onlineRouters > 0 ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                            {{ __('MikroTik Routers') }}
                                        </span>
                                        <span class="font-mono font-bold text-slate-800 dark:text-slate-100">
                                            <span :class="onlineRouters > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500'" x-text="onlineRouters + ' {{ __('Online') }}'">{{ $initOnlineRouters }} {{ __('Online') }}</span>
                                            <span> / </span>
                                            <span x-text="totalRouters">{{ $initTotalRouters }}</span>
                                        </span>
                                    </a>
                                @endif
                                @if($canViewOnline)
                                    <a href="{{ route('tenant.customers.online') }}" class="bg-white/92 hover:bg-white dark:bg-slate-900/85 dark:hover:bg-slate-900 rounded-xl px-3.5 py-1.5 shadow-xs flex items-center justify-between text-xs transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                                        <span class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-200">
                                            <span class="w-2.5 h-2.5 rounded-full" :class="(pppoeSessions > 0 || hasOnlineColumn) ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                            {{ __('PPPoE Sessions') }}
                                        </span>
                                        <span class="font-mono font-bold text-slate-800 dark:text-slate-100" x-text="formattedSessions">
                                            {{ ($hasOnlineColumn ?? false) ? number_format($initSessions) : __('Unavailable') }}
                                        </span>
                                    </a>
                                @endif
                                @if($canViewRouters)
                                    <div class="bg-white/92 dark:bg-slate-900/85 rounded-xl px-3.5 py-1.5 shadow-xs flex items-center justify-between text-xs">
                                        <span class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-200">
                                            <i class="fas fa-gauge-high text-cyan-600 dark:text-cyan-400 text-[11px]"></i>
                                            {{ __('Total Bandwidth') }}
                                        </span>
                                        <span class="font-mono font-bold text-slate-800 dark:text-slate-100" x-text="formattedCapacity">{{ $bandwidthText }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="sm:col-span-4 flex flex-col items-center justify-center">
                                <svg viewBox="0 0 120 72" class="w-40 h-26 overflow-visible" aria-hidden="true">
                                    <path d="M 10 62 A 50 50 0 0 1 110 62" fill="none" stroke="currentColor" class="text-white/85 dark:text-slate-700" stroke-width="11" stroke-linecap="round" />
                                    <path d="M 10 62 A 50 50 0 0 1 110 62" fill="none" stroke="#0284c7" stroke-width="11" stroke-linecap="round" :stroke-dasharray="gaugeDash + ' 157'" stroke-dasharray="{{ $gaugeDash }} 157" />
                                </svg>
                                <div class="text-center -mt-10">
                                    <div class="text-lg font-bold font-mono text-slate-900 dark:text-slate-100" x-text="formattedUsage">{{ $initUsageMbps !== null ? number_format($initUsageMbps, 2) . ' Mbps' : ($gaugePercent !== null ? $gaugePercent . '%' : __('N/A')) }}</div>
                                    <div class="text-[10px] font-semibold text-slate-700 dark:text-slate-300" x-text="currentUsageMbps !== null ? '{{ __('Current Usage') }}' : '{{ $routerCount > 0 ? __('Router Availability') : __('No Routers') }}'">{{ $initUsageMbps !== null ? __('Current Usage') : ($routerCount > 0 ? __('Router Availability') : __('No Routers')) }}</div>
                                    <div class="text-[10px] font-bold text-cyan-800 dark:text-cyan-300 mt-0.5" x-show="utilizationSubtext" x-text="utilizationSubtext"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                @if($showTrendCard)
                    @php
                        $trendTitle = ($period ?? '30d') === '7d'
                            ? __('Collection Trend (7 Days)')
                            : (($period ?? '30d') === 'month' ? __('Collection Trend (This Month)') : __('Collection Trend (30 Days)'));
                    @endphp
                    <div x-data="dashboardCollectionTrend({
                        endpoint: @js(route('tenant.dashboard.collection-trend-live', ['period' => $period ?? '30d'])),
                        bars: @js($chartNodes),
                        todayFormatted: @js(currency($todayCollection)),
                        axisLabels: @js([currency($barMax), currency($barMax * 0.5), currency(0)])
                    })" class="{{ $showNetworkCard ? 'lg:col-span-5' : 'lg:col-span-12' }} bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-3 sm:p-4 flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-md bg-cyan-50 dark:bg-cyan-950/60 text-cyan-600 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-800 flex items-center justify-center text-xs">
                                    <i class="fas fa-chart-area"></i>
                                </span>
                                <div>
                                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $trendTitle }}</h2>
                                    <div class="flex items-center gap-3 mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">
                                        <span class="inline-flex items-center gap-1"><i class="w-1.5 h-1.5 rounded-full bg-sky-500"></i>{{ __('Collection') }}</span>
                                        <span class="inline-flex items-center gap-1"><i class="w-1.5 h-1.5 rounded-full bg-emerald-400"></i>{{ __('Live') }}</span>
                                    </div>
                                </div>
                            </div>
                            <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 whitespace-nowrap"><span x-text="todayFormatted">@currency($todayCollection)</span> {{ __('Today') }}</span>
                        </div>

                        <div class="relative flex-1 min-h-[142px]">
                            <div x-show="activePoint" x-cloak class="absolute z-10 top-0 left-9 right-1 text-[11px] font-semibold text-cyan-700 dark:text-cyan-300 flex items-center justify-between px-2 py-0.5 rounded-md bg-cyan-50/95 dark:bg-cyan-950/95 border border-cyan-200/70 dark:border-cyan-800/60">
                                    <span x-text="activePoint ? activePoint.date : ''"></span>
                                    <span class="font-mono" x-text="activePoint ? activePoint.formatted : ''"></span>
                            </div>
                            <div x-show="hasData" class="h-full pt-2">
                                <svg viewBox="0 0 300 112" class="w-full h-36" role="img" aria-label="{{ __('7-day collection trend chart') }}">
                                    <defs>
                                        <linearGradient id="dashTrendGrad" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#0284c7" stop-opacity="0.32" />
                                            <stop offset="100%" stop-color="#10b981" stop-opacity="0.03" />
                                        </linearGradient>
                                    </defs>
                                    <template x-for="(label, index) in axisLabels" :key="index">
                                        <g>
                                            <line x1="42" :y1="24 + (index * 33)" x2="292" :y2="24 + (index * 33)" stroke="currentColor" class="text-slate-100 dark:text-slate-800" stroke-width="1" />
                                            <text x="0" :y="27 + (index * 33)" class="fill-slate-400 dark:fill-slate-500" font-size="8" x-text="label"></text>
                                        </g>
                                    </template>
                                    <polygon :points="areaPoints" fill="url(#dashTrendGrad)" />
                                    <polyline fill="none" stroke="#0284c7" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" :points="linePoints" />
                                    <template x-for="(point, index) in points" :key="point.date">
                                        <circle :cx="point.x" :cy="point.y" r="3.5" fill="#0284c7" stroke="#ffffff" stroke-width="1.5" class="cursor-pointer"
                                            tabindex="0" @mouseenter="activePoint = point" @focus="activePoint = point" @mouseleave="activePoint = null" @blur="activePoint = null" />
                                    </template>
                                </svg>
                                <div class="ml-[42px] flex items-center justify-between pr-2 text-[10px] font-medium text-slate-400">
                                    <template x-for="(bar, index) in bars" :key="bar.date">
                                        <span x-show="bars.length <= 10 || index === 0 || index === bars.length - 1 || index % 5 === 0" x-text="bar.label"></span>
                                    </template>
                                </div>
                            </div>
                            <div x-show="!hasData" class="h-full flex flex-col items-center justify-center py-8 text-center text-xs text-slate-400">
                                <i class="fas fa-chart-line text-lg mb-1.5 text-slate-300 dark:text-slate-600"></i>
                                <span>{{ __('No collection records in the last 7 days.') }}</span>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Bottom Row: Customer Summary + Billing Summary + Recent Activities --}}
        @if($canViewCustomers || $canViewBilling || $canViewTickets)
            <div id="dashboard-summary-cards" class="grid grid-cols-1 lg:grid-cols-3 gap-3">
                @if($canViewCustomers)
                    <div class="bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-4 flex flex-col gap-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-users text-cyan-600 dark:text-cyan-400 text-sm"></i>
                                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ __('Customer Summary') }}</h2>
                            </div>
                            <a href="{{ $customersDashUrl }}" class="text-[11px] font-semibold text-cyan-600 dark:text-cyan-400 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 rounded">{{ __('View Customers') }} →</a>
                        </div>
                        <div class="flex-1 flex items-center gap-4">
                            @php
                                $donutStops = [];
                                $acc = 0.0;
                                foreach ($packageBreakdown ?? [] as $pkg) {
                                    $next = min(100.0, $acc + (float) $pkg['percent']);
                                    $donutStops[] = "{$pkg['color']} {$acc}% {$next}%";
                                    $acc = $next;
                                }
                                if ($acc < 100.0) {
                                    $donutStops[] = "#e2e8f0 {$acc}% 100%";
                                }
                                $donutGradient = !empty($donutStops) ? implode(', ', $donutStops) : '#e2e8f0 0% 100%';
                            @endphp
                            <div class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-full flex-shrink-0 flex items-center justify-center" style="background: conic-gradient({{ $donutGradient }});">
                                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white dark:bg-slate-900 flex flex-col items-center justify-center shadow-xs">
                                    <span class="text-xs font-bold font-mono text-slate-800 dark:text-slate-100">{{ number_format($totalCustomers) }}</span>
                                    <span class="text-[9px] text-slate-400">{{ __('Customers') }}</span>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0 space-y-2">
                                @forelse($packageBreakdown ?? [] as $pkg)
                                    <div class="grid grid-cols-[minmax(0,1fr)_auto_3.25rem] items-center gap-x-2 text-xs tabular-nums">
                                        <span class="flex items-center gap-2 min-w-0 text-slate-600 dark:text-slate-300">
                                            <span class="w-2 h-2 rounded-full flex-shrink-0" style="background-color: {{ $pkg['color'] }};"></span>
                                            <span class="truncate font-medium">{{ $pkg['name'] }}</span>
                                        </span>
                                        <span class="font-mono font-bold text-slate-800 dark:text-slate-100 text-right whitespace-nowrap">{{ number_format($pkg['count']) }}</span>
                                        <span class="font-mono text-[11px] text-slate-400 text-right whitespace-nowrap">({{ number_format((float) $pkg['percent'], 1) }}%)</span>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400">{{ __('No package data yet.') }}</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endif

                @if($canViewBilling)
                    <div class="bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-4 flex flex-col gap-3">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-coins text-teal-600 dark:text-teal-400 text-sm"></i>
                                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ __('Billing Summary') }}</h2>
                            </div>
                            <form method="GET" action="{{ route('tenant.dashboard') }}" class="inline-flex">
                                <select name="period" onchange="this.form.submit()" aria-label="{{ __('Billing Summary Period') }}" class="h-[26px] px-2 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[11px] font-medium text-slate-600 dark:text-slate-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                                    <option value="30d" @selected(($period ?? '30d') === '30d')>{{ __('Last 30 Days') }}</option>
                                    <option value="month" @selected(($period ?? '30d') === 'month')>{{ __('This Month') }}</option>
                                    <option value="7d" @selected(($period ?? '30d') === '7d')>{{ __('Last 7 Days') }}</option>
                                </select>
                            </form>
                        </div>
                        <div class="dash-billing-hero rounded-lg border border-emerald-100 dark:border-emerald-800/60 px-3 py-3.5 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                <span class="w-9 h-9 rounded-lg bg-emerald-100/90 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-300 flex items-center justify-center text-sm flex-shrink-0">
                                    <i class="fas fa-file-invoice-dollar"></i>
                                </span>
                                <div class="min-w-0">
                                    <div class="text-base sm:text-lg font-bold font-mono text-slate-900 dark:text-slate-100 leading-tight whitespace-nowrap">@currency($monthlyRevenue)</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5 whitespace-nowrap">
                                        <span>{{ __('Total Revenue') }}</span>
                                        @if($revenueGrowthPct !== null)
                                            <span class="font-bold {{ $revenueGrowthPct >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">{{ $revenueGrowthPct >= 0 ? '↑ +' : '↓ ' }}{{ abs($revenueGrowthPct) }}%</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @php $miniBars = array_slice($dailyCollectionBars ?? [], -8); @endphp
                            <div class="flex items-end gap-1 h-10 flex-shrink-0">
                                @foreach($miniBars as $bar)
                                    @php $bh = max(18, (int) round(($bar['amount'] / $barMax) * 100)); @endphp
                                    <span class="w-1.5 rounded-t-sm bg-emerald-400/75 dark:bg-emerald-500/70" style="height: {{ $bh }}%" title="{{ $bar['label'] }}"></span>
                                @endforeach
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <a href="{{ $collectionsDashUrl }}" class="rounded-lg bg-emerald-50/60 dark:bg-emerald-950/30 border border-emerald-100/80 dark:border-emerald-800/60 p-2.5 flex items-center gap-2.5 hover:border-emerald-300 dark:hover:border-emerald-700 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                                <span class="w-7 h-7 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-300 flex items-center justify-center text-[11px] flex-shrink-0"><i class="fas fa-check"></i></span>
                                <div class="min-w-0">
                                    <div class="text-xs sm:text-sm font-bold font-mono text-slate-800 dark:text-slate-100 truncate">@currency($paidInvoicesTotal)</div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">{{ __('Paid Invoices') }}</div>
                                </div>
                            </a>
                            <a href="{{ $dueInvoicesDashUrl }}" class="rounded-lg bg-amber-50/60 dark:bg-amber-950/30 border border-amber-100/80 dark:border-amber-800/60 p-2.5 flex items-center gap-2.5 hover:border-amber-300 dark:hover:border-amber-700 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                                <span class="w-7 h-7 rounded-full bg-amber-100 dark:bg-amber-900/60 text-amber-600 dark:text-amber-300 flex items-center justify-center text-[11px] flex-shrink-0"><i class="fas fa-exclamation"></i></span>
                                <div class="min-w-0">
                                    <div class="text-xs sm:text-sm font-bold font-mono text-slate-800 dark:text-slate-100 truncate">@currency($totalOutstandingDue)</div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">{{ __('Due Invoices') }}</div>
                                </div>
                            </a>
                        </div>
                    </div>
                @endif

                <div class="bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-4 flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-2.5">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-wave-square text-sky-600 dark:text-sky-400 text-sm"></i>
                            <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ __('Recent Activities') }}</h2>
                        </div>
                        @if($canViewTickets)
                            <a href="{{ $ticketsDashUrl }}" class="text-[11px] font-semibold text-cyan-600 dark:text-cyan-400 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 rounded">{{ __('View All') }} →</a>
                        @endif
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($recentActivities ?? [] as $act)
                            <a href="{{ $act['href'] ?? '#' }}" class="flex items-center justify-between gap-2 text-xs rounded-md py-1.5 hover:bg-slate-50 dark:hover:bg-slate-800/70 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-6 h-6 rounded-md border {{ $act['bg'] }} flex items-center justify-center text-[10px] flex-shrink-0">
                                        <i class="fas {{ $act['icon'] }}"></i>
                                    </span>
                                    <span class="truncate text-slate-700 dark:text-slate-200 font-medium">
                                        {{ $act['title'] }}
                                        @isset($act['amount'])
                                            <span class="font-mono font-bold text-emerald-700 dark:text-emerald-400">@currency($act['amount'])</span>
                                        @endisset
                                    </span>
                                </div>
                                <div class="flex items-center gap-1.5 flex-shrink-0">
                                    <span class="text-[10px] text-slate-400 whitespace-nowrap">{{ optional($act['time'])->diffForHumans() }}</span>
                                    <span class="w-2 h-2 rounded-full {{ $act['dot'] }}"></span>
                                </div>
                            </a>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-6">{{ __('No recent activities found.') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif

        {{-- Secondary Role-Scoped Cards --}}
        @if($canViewCustomers || $canViewSubscription || $canViewTickets || $canViewFieldJobs || $canViewInstallations || $canViewResellers || $canViewWallet)
            <div id="dashboard-secondary-cards" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                @if($canViewCustomers)
                    <a href="{{ $customersDashUrl }}" class="bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-3 hover:border-teal-300 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-semibold uppercase text-slate-500 dark:text-slate-400 truncate">{{ __('New Customers (Month)') }}</span>
                            <i class="fas fa-user-plus text-teal-600 dark:text-teal-400 text-xs"></i>
                        </div>
                        <div class="text-base font-bold font-mono text-teal-700 dark:text-teal-300">{{ number_format($newConnectionsThisMonth ?? 0) }}</div>
                    </a>
                @endif
                @if($canViewSubscription)
                    <a href="{{ route('tenant.billing.dashboard') }}" class="bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 hover:border-indigo-300 shadow-xs p-3 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-semibold uppercase text-slate-500 dark:text-slate-400">{{ __('Subscription') }}</span>
                            <i class="fas fa-calendar-check text-indigo-600 dark:text-indigo-400 text-xs"></i>
                        </div>
                        <div class="text-base font-bold font-mono {{ ($daysRemaining !== null && $daysRemaining < 15) ? 'text-rose-600 dark:text-rose-400' : 'text-slate-800 dark:text-slate-100' }}">
                            {{ $daysRemaining === null ? __('Lifetime') : max(0, $daysRemaining) . ' ' . __('days') }}
                        </div>
                    </a>
                @endif
                @if($canViewResellers)
                    <a href="{{ route('tenant.resellers.index') }}" class="bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-3 hover:border-indigo-300 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-semibold uppercase text-slate-500 dark:text-slate-400">{{ __('Resellers') }}</span>
                            <i class="fas fa-handshake text-indigo-600 dark:text-indigo-400 text-xs"></i>
                        </div>
                        <div class="text-base font-bold font-mono text-indigo-700 dark:text-indigo-300">{{ number_format($resellerCount ?? 0) }}</div>
                    </a>
                @endif
                @if($canViewWallet)
                    <a href="{{ route('tenant.resellers.recharge') }}" class="bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-3 hover:border-purple-300 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-semibold uppercase text-slate-500 dark:text-slate-400">{{ __('Wallet Balance') }}</span>
                            <i class="fas fa-wallet text-purple-600 dark:text-purple-400 text-xs"></i>
                        </div>
                        <div class="text-base font-bold font-mono text-purple-700 dark:text-purple-300">@currency($availableBalance)</div>
                    </a>
                @endif
                @if($canViewTickets)
                    <a href="{{ $ticketsDashUrl }}" class="bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-3 hover:border-amber-300 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-semibold uppercase text-slate-500 dark:text-slate-400">{{ __('Open Tickets') }}</span>
                            <i class="fas fa-headset text-amber-600 dark:text-amber-400 text-xs"></i>
                        </div>
                        <div class="text-base font-bold font-mono text-amber-700 dark:text-amber-300">{{ number_format($openTicketsCount) }}</div>
                    </a>
                @endif
                @if($canViewFieldJobs)
                    <a href="{{ route('tenant.tickets.field-jobs') }}" class="bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-3 hover:border-cyan-300 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-semibold uppercase text-slate-500 dark:text-slate-400">{{ __('Field Jobs') }}</span>
                            <i class="fas fa-screwdriver-wrench text-cyan-600 dark:text-cyan-400 text-xs"></i>
                        </div>
                        <div class="text-base font-bold font-mono text-cyan-700 dark:text-cyan-300">{{ number_format($pendingFieldJobsCount) }}</div>
                    </a>
                @endif
                @if($canViewInstallations)
                    <a href="{{ route('tenant.tickets.installations') }}" class="bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-3 hover:border-emerald-300 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-semibold uppercase text-slate-500 dark:text-slate-400">{{ __('Installations') }}</span>
                            <i class="fas fa-plug text-emerald-600 dark:text-emerald-400 text-xs"></i>
                        </div>
                        <div class="text-base font-bold font-mono text-emerald-700 dark:text-emerald-300">{{ number_format($pendingInstallationsCount ?? 0) }}</div>
                    </a>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection

@push('scripts')
<script>
    window.dashboardCustomerSearch = function (config) {
        return {
            searchOpen: false,
            query: '',
            results: [],
            loading: false,
            timer: null,
            abortController: null,
            endpoint: config.endpoint,
            indexUrl: config.indexUrl,
            toggleSearch() {
                this.searchOpen = !this.searchOpen;
                if (this.searchOpen) this.$nextTick(() => this.$refs.customerSearch?.focus());
            },
            onInput() {
                clearTimeout(this.timer);
                const query = this.query.trim();
                if (!query) { this.results = []; this.loading = false; return; }
                this.loading = true;
                this.timer = setTimeout(() => this.fetchResults(), 220);
            },
            async fetchResults() {
                if (this.abortController) this.abortController.abort();
                this.abortController = new AbortController();
                try {
                    const response = await fetch(this.endpoint + '?q=' + encodeURIComponent(this.query.trim()), { headers: { Accept: 'application/json' }, signal: this.abortController.signal });
                    if (!response.ok) throw new Error('Search request failed');
                    const payload = await response.json();
                    this.results = payload.results || [];
                } catch (error) {
                    if (error.name !== 'AbortError') this.results = [];
                } finally { this.loading = false; }
            },
            submitSearch() {
                if (this.query.trim()) window.location.href = this.indexUrl + '?search=' + encodeURIComponent(this.query.trim());
            },
            clearSearch() {
                this.query = '';
                this.results = [];
                this.$nextTick(() => this.$refs.customerSearch?.focus());
            },
            closeSearch() { this.searchOpen = false; this.query = ''; this.results = []; }
        };
    };
</script>
@endpush

@push('scripts')
<script>
(() => {
    const refreshSummary = async () => {
        const kpis = document.getElementById('dashboard-kpi-strip');
        const current = document.getElementById('dashboard-summary-cards');
        const secondary = document.getElementById('dashboard-secondary-cards');
        if ((!kpis && !current && !secondary) || document.hidden) return;
        if ((kpis && kpis.contains(document.activeElement)) || (current && current.contains(document.activeElement)) || (secondary && secondary.contains(document.activeElement))) return;

        try {
            const response = await fetch(window.location.href, { headers: { 'Accept': 'text/html' }, cache: 'no-store' });
            if (!response.ok || response.redirected) throw new Error('Dashboard refresh failed');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (kpis) {
                const updatedKpis = page.getElementById('dashboard-kpi-strip');
                if (updatedKpis) kpis.replaceWith(updatedKpis);
            }
            if (current) {
                const updated = page.getElementById('dashboard-summary-cards');
                if (updated) current.replaceWith(updated);
            }
            if (secondary) {
                const updatedSecondary = page.getElementById('dashboard-secondary-cards');
                if (updatedSecondary) secondary.replaceWith(updatedSecondary);
            }
        } catch (error) {
            console.warn('Dashboard summary refresh failed:', error);
        }
    };

    setInterval(refreshSummary, 10000);
})();

function dashboardCollectionTrend(config) {
    return {
        endpoint: config.endpoint,
        bars: config.bars || [],
        todayFormatted: config.todayFormatted || '',
        axisLabels: config.axisLabels || [],
        activePoint: null,
        timer: null,
        init() {
            this.fetchLive();
            this.timer = setInterval(() => this.fetchLive(), 30000);
        },
        async fetchLive() {
            if (!this.endpoint || document.hidden) return;
            try {
                const response = await fetch(this.endpoint, { headers: { 'Accept': 'application/json' } });
                if (!response.ok) return;
                const data = await response.json();
                if (!data.success) return;
                this.bars = Array.isArray(data.bars) ? data.bars : this.bars;
                this.todayFormatted = data.today_formatted || this.todayFormatted;
                this.axisLabels = Array.isArray(data.axis_labels) ? data.axis_labels : this.axisLabels;
                this.activePoint = null;
            } catch (error) {}
        },
        get hasData() {
            return this.bars.some((bar) => Number(bar.amount || 0) > 0);
        },
        get maxAmount() {
            return Math.max(1, ...this.bars.map((bar) => Number(bar.amount || 0)));
        },
        get points() {
            const count = this.bars.length;
            return this.bars.map((bar, index) => ({
                ...bar,
                x: count > 1 ? 42 + ((index / (count - 1)) * 250) : 167,
                y: 90 - ((Number(bar.amount || 0) / this.maxAmount) * 66),
                formatted: bar.formatted || ''
            }));
        },
        get linePoints() {
            return this.points.map((point) => `${point.x},${point.y}`).join(' ');
        },
        get areaPoints() {
            return this.points.length ? `42,90 ${this.linePoints} 292,90` : '';
        }
    };
}

function dashboardNetworkOverview(config) {
    return {
        endpoint: config.endpoint,
        onlineRouters: config.onlineRouters || 0,
        totalRouters: config.totalRouters || 0,
        pppoeSessions: config.pppoeSessions || 0,
        hasOnlineColumn: !!config.hasOnlineColumn,
        currentUsageMbps: config.currentUsageMbps,
        totalBandwidthMbps: config.totalBandwidthMbps || 0,
        utilizationPercent: config.utilizationPercent,
        timer: null,
        init() {
            this.fetchLive();
            this.timer = setInterval(() => this.fetchLive(), 5000);
        },
        async fetchLive() {
            if (!this.endpoint || document.hidden) return;
            try {
                const res = await fetch(this.endpoint, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (!data.success) return;
                this.onlineRouters = data.online_routers ?? this.onlineRouters;
                this.totalRouters = data.total_routers ?? this.totalRouters;
                if (data.has_live_traffic || this.hasOnlineColumn) {
                    this.pppoeSessions = data.pppoe_sessions ?? this.pppoeSessions;
                }
                this.currentUsageMbps = data.current_usage_mbps;
                this.totalBandwidthMbps = data.total_bandwidth_mbps ?? this.totalBandwidthMbps;
                this.utilizationPercent = data.utilization_percent ?? this.utilizationPercent;
            } catch (e) {}
        },
        get statusLabel() {
            if (this.totalRouters <= 0) return @js(__('Not Configured'));
            if (this.onlineRouters >= this.totalRouters) return @js(__('Online'));
            if (this.onlineRouters > 0) return @js(__('Degraded'));
            return @js(__('Offline'));
        },
        get statusTextClass() {
            if (this.totalRouters <= 0) return 'text-slate-500';
            if (this.onlineRouters >= this.totalRouters) return 'text-emerald-600 dark:text-emerald-400';
            if (this.onlineRouters > 0) return 'text-amber-600 dark:text-amber-400';
            return 'text-rose-600 dark:text-rose-400';
        },
        get statusDotClass() {
            if (this.totalRouters <= 0) return 'bg-slate-400';
            if (this.onlineRouters >= this.totalRouters) return 'bg-emerald-500';
            if (this.onlineRouters > 0) return 'bg-amber-500';
            return 'bg-rose-500';
        },
        get formattedSessions() {
            if (!this.hasOnlineColumn && this.currentUsageMbps === null && this.pppoeSessions === 0) {
                return @js(__('Unavailable'));
            }
            return Number(this.pppoeSessions || 0).toLocaleString();
        },
        formatBw(mbps) {
            if (!mbps || mbps <= 0) return @js(__('Unavailable'));
            if (mbps >= 1000) return (mbps / 1000).toFixed(2) + ' Gbps';
            return Number(mbps).toFixed(mbps >= 100 ? 0 : 2) + ' Mbps';
        },
        get formattedCapacity() {
            return this.formatBw(this.totalBandwidthMbps);
        },
        get formattedUsage() {
            if (this.currentUsageMbps !== null) return this.formatBw(this.currentUsageMbps);
            if (this.utilizationPercent !== null) return this.utilizationPercent + '%';
            return @js(__('N/A'));
        },
        get utilizationSubtext() {
            if (this.currentUsageMbps !== null && this.totalBandwidthMbps > 0 && this.utilizationPercent !== null) {
                return this.utilizationPercent + '% of ' + this.formatBw(this.totalBandwidthMbps);
            }
            return '';
        },
        get gaugeDash() {
            const pct = this.utilizationPercent !== null ? Math.max(0, Math.min(100, this.utilizationPercent)) : 0;
            return ((pct / 100) * 157).toFixed(1);
        }
    };
}
</script>
@endpush
