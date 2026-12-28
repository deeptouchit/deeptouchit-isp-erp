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
    <div class="dash-top-backdrop relative overflow-hidden rounded-lg p-[5px] sm:px-3 sm:pt-4 sm:pb-3 space-y-2 sm:space-y-3">
        {{-- Compact Floating Header Controls (center left open for hill & telecom tower) --}}
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-start justify-between gap-1.5 sm:gap-2">
            <div class="flex w-full items-center justify-between gap-2 sm:w-auto">
                <div class="inline-flex min-w-0 items-center gap-2 bg-white/90 dark:bg-slate-900/90 backdrop-blur-xs px-2.5 py-1.5 rounded-lg border border-white/90 dark:border-slate-800 shadow-xs w-fit max-w-full">
                <div class="w-6 h-6 rounded-md bg-cyan-50 dark:bg-cyan-950/60 text-cyan-600 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-800 flex items-center justify-center text-xs flex-shrink-0">
                    <i class="fas fa-tower-broadcast"></i>
                </div>
                <h1 class="truncate text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 tracking-tight whitespace-nowrap">{{ $dashUser?->role_badge['label'] ?? __('Dashboard') }}</h1>
                </div>
            </div>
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
                    <a href="{{ $card['href'] }}" class="h-full min-h-[66px] overflow-hidden rounded-lg bg-white/95 dark:bg-slate-900/95 border border-slate-200/80 dark:border-slate-800 hover:border-cyan-300 dark:hover:border-cyan-700 shadow-sm flex items-stretch transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="w-10 {{ $card['icon_class'] }} flex items-center justify-center flex-shrink-0 text-sm sm:text-base">
                            <i class="fas {{ $card['icon'] }}"></i>
                        </div>
                        <div class="min-w-0 flex-1 px-2 py-2 flex flex-col justify-center gap-0.5">
                            <span class="text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 block truncate">{{ $card['label'] }}</span>
                            @isset($card['amount'])
                                <span class="text-[12.5px] xl:text-[13px] font-bold font-mono text-slate-900 dark:text-slate-100 leading-tight whitespace-nowrap">@currency($card['amount'])</span>
                            @else
                                <span class="text-sm font-bold font-mono text-slate-900 dark:text-slate-100 leading-tight whitespace-nowrap">{{ $card['value'] }}</span>
                            @endisset
                            @if(!empty($card['badge']))
                                <span class="text-[10.5px] font-bold whitespace-nowrap {{ $card['badge_class'] }}">
                                    {{ $card['badge'] }}
                                </span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Secondary Role-Scoped Cards (Matching Top KPI Strip Design) --}}
        @if($canViewCustomers || $canViewSubscription || $canViewTickets || $canViewFieldJobs || $canViewInstallations || $canViewResellers || $canViewWallet)
            <div id="dashboard-secondary-cards" class="relative z-10 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
                @if($canViewCustomers)
                    <a href="{{ $customersDashUrl }}" class="h-full min-h-[66px] overflow-hidden rounded-lg bg-white/95 dark:bg-slate-900/95 border border-slate-200/80 dark:border-slate-800 hover:border-cyan-300 dark:hover:border-cyan-700 shadow-sm flex items-stretch transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="w-10 bg-teal-600 text-white flex items-center justify-center flex-shrink-0 text-sm sm:text-base">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <div class="min-w-0 flex-1 px-2 py-2 flex flex-col justify-center gap-0.5">
                            <span class="text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 block truncate">{{ __('New Customers (Month)') }}</span>
                            <span class="text-sm font-bold font-mono text-slate-900 dark:text-slate-100 leading-tight whitespace-nowrap">{{ number_format($newConnectionsThisMonth ?? 0) }}</span>
                        </div>
                    </a>
                @endif
                @if($canViewSubscription)
                    <a href="{{ route('tenant.billing.dashboard') }}" class="h-full min-h-[66px] overflow-hidden rounded-lg bg-white/95 dark:bg-slate-900/95 border border-slate-200/80 dark:border-slate-800 hover:border-cyan-300 dark:hover:border-cyan-700 shadow-sm flex items-stretch transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="w-10 {{ ($daysRemaining !== null && $daysRemaining < 15) ? 'bg-rose-600' : 'bg-indigo-600' }} text-white flex items-center justify-center flex-shrink-0 text-sm sm:text-base">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="min-w-0 flex-1 px-2 py-2 flex flex-col justify-center gap-0.5">
                            <span class="text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 block truncate">{{ __('Subscription') }}</span>
                            <span class="text-sm font-bold font-mono leading-tight whitespace-nowrap {{ ($daysRemaining !== null && $daysRemaining < 15) ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-slate-100' }}">
                                {{ $daysRemaining === null ? __('Lifetime') : max(0, $daysRemaining) . ' ' . __('days') }}
                            </span>
                        </div>
                    </a>
                @endif
                @if($canViewResellers)
                    <a href="{{ route('tenant.resellers.index') }}" class="h-full min-h-[66px] overflow-hidden rounded-lg bg-white/95 dark:bg-slate-900/95 border border-slate-200/80 dark:border-slate-800 hover:border-cyan-300 dark:hover:border-cyan-700 shadow-sm flex items-stretch transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="w-10 bg-indigo-600 text-white flex items-center justify-center flex-shrink-0 text-sm sm:text-base">
                            <i class="fas fa-handshake"></i>
                        </div>
                        <div class="min-w-0 flex-1 px-2 py-2 flex flex-col justify-center gap-0.5">
                            <span class="text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 block truncate">{{ __('Resellers') }}</span>
                            <span class="text-sm font-bold font-mono text-slate-900 dark:text-slate-100 leading-tight whitespace-nowrap">{{ number_format($resellerCount ?? 0) }}</span>
                        </div>
                    </a>
                @endif
                @if($canViewWallet)
                    <a href="{{ route('tenant.resellers.recharge') }}" class="h-full min-h-[66px] overflow-hidden rounded-lg bg-white/95 dark:bg-slate-900/95 border border-slate-200/80 dark:border-slate-800 hover:border-cyan-300 dark:hover:border-cyan-700 shadow-sm flex items-stretch transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="w-10 bg-purple-600 text-white flex items-center justify-center flex-shrink-0 text-sm sm:text-base">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <div class="min-w-0 flex-1 px-2 py-2 flex flex-col justify-center gap-0.5">
                            <span class="text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 block truncate">{{ __('Wallet Balance') }}</span>
                            <span class="text-[12.5px] xl:text-[13px] font-bold font-mono text-slate-900 dark:text-slate-100 leading-tight whitespace-nowrap">@currency($availableBalance)</span>
                        </div>
                    </a>
                @endif
                @if($canViewTickets)
                    <a href="{{ $ticketsDashUrl }}" class="h-full min-h-[66px] overflow-hidden rounded-lg bg-white/95 dark:bg-slate-900/95 border border-slate-200/80 dark:border-slate-800 hover:border-cyan-300 dark:hover:border-cyan-700 shadow-sm flex items-stretch transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="w-10 bg-amber-500 text-white flex items-center justify-center flex-shrink-0 text-sm sm:text-base">
                            <i class="fas fa-headset"></i>
                        </div>
                        <div class="min-w-0 flex-1 px-2 py-2 flex flex-col justify-center gap-0.5">
                            <span class="text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 block truncate">{{ __('Open Tickets') }}</span>
                            <span class="text-sm font-bold font-mono text-slate-900 dark:text-slate-100 leading-tight whitespace-nowrap">{{ number_format($openTicketsCount) }}</span>
                        </div>
                    </a>
                @endif
                @if($canViewFieldJobs)
                    <a href="{{ route('tenant.tickets.field-jobs') }}" class="h-full min-h-[66px] overflow-hidden rounded-lg bg-white/95 dark:bg-slate-900/95 border border-slate-200/80 dark:border-slate-800 hover:border-cyan-300 dark:hover:border-cyan-700 shadow-sm flex items-stretch transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="w-10 bg-cyan-600 text-white flex items-center justify-center flex-shrink-0 text-sm sm:text-base">
                            <i class="fas fa-screwdriver-wrench"></i>
                        </div>
                        <div class="min-w-0 flex-1 px-2 py-2 flex flex-col justify-center gap-0.5">
                            <span class="text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 block truncate">{{ __('Field Jobs') }}</span>
                            <span class="text-sm font-bold font-mono text-slate-900 dark:text-slate-100 leading-tight whitespace-nowrap">{{ number_format($pendingFieldJobsCount) }}</span>
                        </div>
                    </a>
                @endif
                @if($canViewInstallations)
                    <a href="{{ route('tenant.tickets.installations') }}" class="h-full min-h-[66px] overflow-hidden rounded-lg bg-white/95 dark:bg-slate-900/95 border border-slate-200/80 dark:border-slate-800 hover:border-cyan-300 dark:hover:border-cyan-700 shadow-sm flex items-stretch transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="w-10 bg-emerald-600 text-white flex items-center justify-center flex-shrink-0 text-sm sm:text-base">
                            <i class="fas fa-plug"></i>
                        </div>
                        <div class="min-w-0 flex-1 px-2 py-2 flex flex-col justify-center gap-0.5">
                            <span class="text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 block truncate">{{ __('Installations') }}</span>
                            <span class="text-sm font-bold font-mono text-slate-900 dark:text-slate-100 leading-tight whitespace-nowrap">{{ number_format($pendingInstallationsCount ?? 0) }}</span>
                        </div>
                    </a>
                @endif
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
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-xs flex items-center justify-center text-xs flex-shrink-0">
                                    <i class="fas fa-chart-area"></i>
                                </span>
                                <div class="min-w-0">
                                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate">{{ $trendTitle }}</h2>
                                    <div class="flex items-center gap-2.5 mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">
                                        <span class="inline-flex items-center gap-1"><i class="w-1.5 h-1.5 rounded-full bg-sky-500"></i>{{ __('Collection') }}</span>
                                        <span class="inline-flex items-center gap-1"><i class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></i>{{ __('Live') }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 text-[10.5px] font-mono">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/80 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 font-bold whitespace-nowrap">
                                    <span x-text="todayFormatted">@currency($todayCollection)</span> <span class="font-sans font-medium text-[10px]">{{ __('Today') }}</span>
                                </span>
                                <span class="hidden sm:inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-sky-50 dark:bg-sky-950/50 border border-sky-200/80 dark:border-sky-800/60 text-sky-700 dark:text-sky-300 font-semibold whitespace-nowrap">
                                    <span class="font-sans font-normal text-sky-500">{{ __('Peak') }}:</span>
                                    <span x-text="peakFormatted"></span>
                                </span>
                                <span class="hidden xl:inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold whitespace-nowrap">
                                    <span class="font-sans font-normal text-slate-400">{{ __('Avg') }}:</span>
                                    <span x-text="avgFormatted"></span>
                                </span>
                            </div>
                        </div>

                        <div class="relative flex-1 min-h-[195px]">
                            <div x-show="hasData" class="w-full h-[195px] sm:h-[210px]">
                                <canvas x-ref="trendCanvas" class="w-full h-full"></canvas>
                            </div>
                            <div x-show="!hasData" class="h-full flex flex-col items-center justify-center py-8 text-center text-xs text-slate-400">
                                <i class="fas fa-chart-line text-lg mb-1.5 text-slate-300 dark:text-slate-600"></i>
                                <span>{{ __('No collection records in this period.') }}</span>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Bottom Row: Customer Summary + Billing Summary + Recent Activities --}}
        @if($canViewCustomers || $canViewBilling || $canViewTickets)
            <div id="dashboard-summary-cards" class="grid grid-cols-1 lg:grid-cols-12 gap-3">
                @if($canViewCustomers)
                    <div class="lg:col-span-3 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-3 flex flex-col gap-2.5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-users text-cyan-600 dark:text-cyan-400 text-sm"></i>
                                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ __('Customer Summary') }}</h2>
                            </div>
                            <a href="{{ $customersDashUrl }}" class="text-[11px] font-semibold text-cyan-600 dark:text-cyan-400 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 rounded">{{ __('View Customers') }} →</a>
                        </div>
                        <div class="flex-1 flex flex-col sm:flex-row lg:flex-col items-center gap-2.5">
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
                            <div class="relative w-20 h-20 rounded-full flex-shrink-0 flex items-center justify-center" style="background: conic-gradient({{ $donutGradient }});">
                                <div class="w-14 h-14 rounded-full bg-white dark:bg-slate-900 flex flex-col items-center justify-center shadow-xs">
                                    <span class="text-xs font-bold font-mono text-slate-800 dark:text-slate-100">{{ number_format($totalCustomers) }}</span>
                                    <span class="text-[8.5px] text-slate-400">{{ __('Customers') }}</span>
                                </div>
                            </div>
                            <div class="w-full min-w-0 space-y-1.5">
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
                    <div class="lg:col-span-6 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-4 flex flex-col gap-3">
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
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <a href="{{ $collectionsDashUrl }}" class="rounded-lg bg-emerald-50/60 dark:bg-emerald-950/30 border border-emerald-100/80 dark:border-emerald-800/60 p-2.5 flex items-center gap-2 hover:border-emerald-300 dark:hover:border-emerald-700 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                                <span class="w-7 h-7 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-300 flex items-center justify-center text-[11px] flex-shrink-0"><i class="fas fa-check"></i></span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold font-mono text-slate-800 dark:text-slate-100 whitespace-nowrap">@currency($paidInvoicesTotal)</div>
                                    <div class="text-[10.5px] text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ __('Paid Invoices') }}</div>
                                </div>
                            </a>
                            <a href="{{ route('tenant.customers.expired') }}" class="rounded-lg bg-amber-50/60 dark:bg-amber-950/30 border border-amber-100/80 dark:border-amber-800/60 p-2.5 flex items-center gap-2 hover:border-amber-300 dark:hover:border-amber-700 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                                <span class="w-7 h-7 rounded-full bg-amber-100 dark:bg-amber-900/60 text-amber-600 dark:text-amber-300 flex items-center justify-center text-[11px] flex-shrink-0"><i class="fas fa-user-clock"></i></span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold font-mono text-slate-800 dark:text-slate-100 whitespace-nowrap">@currency($expiredDueAmount ?? 0)</div>
                                    <div class="text-[10.5px] text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ __('Expired') }} ({{ number_format($expiredOnlyCount ?? 0) }})</div>
                                </div>
                            </a>
                            <a href="{{ route('tenant.customers.due') }}" class="rounded-lg bg-rose-50/60 dark:bg-rose-950/30 border border-rose-100/80 dark:border-rose-800/60 p-2.5 flex items-center gap-2 hover:border-rose-300 dark:hover:border-rose-700 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                                <span class="w-7 h-7 rounded-full bg-rose-100 dark:bg-rose-900/60 text-rose-600 dark:text-rose-300 flex items-center justify-center text-[11px] flex-shrink-0"><i class="fas fa-exclamation"></i></span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold font-mono text-slate-800 dark:text-slate-100 whitespace-nowrap">@currency($totalOutstandingDue)</div>
                                    <div class="text-[10.5px] text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ __('Due Customers') }} ({{ number_format($dueCustomers ?? 0) }})</div>
                                </div>
                            </a>
                        </div>
                    </div>
                @endif

                <div class="lg:col-span-3 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-3 flex flex-col justify-between">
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
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        chartInstance: null,
        timer: null,
        init() {
            this.$nextTick(() => this.renderChart());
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
                this.$nextTick(() => this.renderChart());
            } catch (error) {}
        },
        get hasData() {
            return this.bars.some((bar) => Number(bar.amount || 0) > 0);
        },
        formatCompact(val) {
            const n = Number(val || 0);
            if (n >= 1000000) return (n / 1000000).toFixed(1) + 'M';
            if (n >= 1000) return (n >= 10000 ? Math.round(n / 1000) : (n / 1000).toFixed(1)) + 'k';
            return String(Math.round(n));
        },
        get peakFormatted() {
            const max = Math.max(0, ...this.bars.map(b => Number(b.amount || 0)));
            return this.formatCompact(max);
        },
        get avgFormatted() {
            if (!this.bars.length) return '0';
            const sum = this.bars.reduce((s, b) => s + Number(b.amount || 0), 0);
            return this.formatCompact(sum / this.bars.length);
        },
        renderChart() {
            const canvas = this.$refs.trendCanvas;
            if (!canvas || !this.hasData || typeof Chart === 'undefined') return;
            const ctx = canvas.getContext('2d');
            const isDark = document.documentElement.classList.contains('dark');
            const labels = this.bars.map(b => b.label || '');
            const values = this.bars.map(b => Number(b.amount || 0));
            const formatted = this.bars.map(b => b.formatted || String(b.amount || 0));
            const dates = this.bars.map(b => b.date || b.label || '');

            if (this.chartInstance) {
                this.chartInstance.data.labels = labels;
                this.chartInstance.data.datasets[0].data = values;
                this.chartInstance.data.datasets[1].data = values;
                this.chartInstance.update('none');
                return;
            }

            const barGrad = ctx.createLinearGradient(0, 0, 0, 200);
            barGrad.addColorStop(0, 'rgba(14, 165, 233, 0.36)');
            barGrad.addColorStop(1, 'rgba(14, 165, 233, 0.04)');

            const lineGrad = ctx.createLinearGradient(0, 0, 0, 200);
            lineGrad.addColorStop(0, 'rgba(2, 132, 199, 0.18)');
            lineGrad.addColorStop(1, 'rgba(16, 185, 129, 0.01)');

            this.chartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {
                            type: 'bar',
                            label: @js(__('Collection')),
                            data: values,
                            backgroundColor: barGrad,
                            hoverBackgroundColor: 'rgba(2, 132, 199, 0.55)',
                            borderRadius: 4,
                            borderSkipped: 'bottom',
                            maxBarThickness: 18,
                            order: 2,
                        },
                        {
                            type: 'line',
                            label: @js(__('Trend')),
                            data: values,
                            borderColor: '#0284c7',
                            backgroundColor: lineGrad,
                            borderWidth: 2.2,
                            tension: 0.38,
                            fill: true,
                            pointRadius: 0,
                            pointHoverRadius: 5,
                            pointHoverBackgroundColor: '#0284c7',
                            pointHoverBorderColor: '#ffffff',
                            pointHoverBorderWidth: 2,
                            order: 1,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(15, 23, 42, 0.94)',
                            titleColor: '#94a3b8',
                            bodyColor: '#6ee7b7',
                            titleFont: { size: 11, weight: '600' },
                            bodyFont: { size: 12, weight: '700', family: 'ui-monospace, SFMono-Regular, Menlo, monospace' },
                            padding: 10,
                            cornerRadius: 8,
                            displayColors: false,
                            callbacks: {
                                title: (items) => dates[items[0]?.dataIndex] || '',
                                label: (item) => item.datasetIndex === 1 ? (formatted[item.dataIndex] || '') : null,
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: {
                                color: isDark ? '#64748b' : '#94a3b8',
                                font: { size: 10, family: 'ui-monospace, SFMono-Regular, Menlo, monospace' },
                                maxRotation: 0,
                                autoSkip: true,
                                maxTicksLimit: 10,
                            }
                        },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: {
                                color: isDark ? 'rgba(51, 65, 85, 0.5)' : 'rgba(226, 232, 240, 0.8)',
                                borderDash: [3, 4],
                            },
                            ticks: {
                                color: isDark ? '#64748b' : '#94a3b8',
                                font: { size: 10, family: 'ui-monospace, SFMono-Regular, Menlo, monospace' },
                                maxTicksLimit: 5,
                                callback: (val) => this.formatCompact(val),
                            }
                        }
                    }
                }
            });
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
