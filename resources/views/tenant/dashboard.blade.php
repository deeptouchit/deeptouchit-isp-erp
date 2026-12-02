@extends('tenant.layouts.app')

@section('title', __('Dashboard') . ' - ' . ($tenant->company_name ?? $tenant->name ?? __('ISP Management')))

@push('styles')
<style>
    .dash-network-card {
        background: linear-gradient(135deg, #e0f7fa 0%, #e0f2fe 52%, #cffafe 100%);
    }
    .dash-billing-hero {
        background: linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 100%);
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
        $kpiCards[] = [
            'label' => __('Total Customers'),
            'value' => number_format($totalCustomers),
            'trend' => $customerGrowthPct,
            'icon' => 'fa-users',
            'icon_class' => 'bg-sky-50 text-sky-600 border-sky-200',
        ];
        $kpiCards[] = [
            'label' => __('Active Connections'),
            'value' => number_format($activeCustomers),
            'trend' => null,
            'icon' => 'fa-wifi',
            'icon_class' => 'bg-emerald-50 text-emerald-600 border-emerald-200',
        ];
        $kpiCards[] = [
            'label' => __('Inactive'),
            'value' => number_format($expiredCustomers),
            'trend' => null,
            'icon' => 'fa-pause',
            'icon_class' => 'bg-rose-50 text-rose-500 border-rose-200',
        ];
    }
    if ($canViewBilling) {
        $kpiCards[] = [
            'label' => __('Monthly Revenue'),
            'amount' => $monthlyRevenue,
            'trend' => $revenueGrowthPct,
            'icon' => 'fa-coins',
            'icon_class' => 'bg-indigo-50 text-indigo-600 border-indigo-200',
        ];
        $kpiCards[] = [
            'label' => __('Overdue Invoices'),
            'value' => number_format($dueInvoicesCount ?? $dueCustomers),
            'trend' => null,
            'icon' => 'fa-triangle-exclamation',
            'icon_class' => 'bg-amber-50 text-amber-500 border-amber-200',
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

    $gaugePercent = $routerCount > 0
        ? (int) round(($onlineRouters / max(1, $routerCount)) * 100)
        : ($totalCustomers > 0 ? (int) round(($activeCustomers / max(1, $totalCustomers)) * 100) : 0);
    $gaugeDash = round(($gaugePercent / 100) * 157, 1);

    $bandwidthText = ($totalBandwidthMbps ?? 0) >= 1000
        ? number_format($totalBandwidthMbps / 1000, 2) . ' Gbps'
        : (($totalBandwidthMbps ?? 0) > 0 ? number_format($totalBandwidthMbps, 0) . ' Mbps' : __('N/A'));

    // Build SVG polyline points from real 7-day daily collection bars
    $barMax = max(1, collect($dailyCollectionBars ?? [])->max('amount') ?? 1);
    $svgPoints = [];
    $barList = $dailyCollectionBars ?? [];
    $barCount = count($barList);
    foreach ($barList as $idx => $b) {
        $x = $barCount > 1 ? round(($idx / ($barCount - 1)) * 280 + 10, 1) : 150;
        $y = round(92 - (($b['amount'] / $barMax) * 70), 1);
        $svgPoints[] = "{$x},{$y}";
    }
    $svgLine = implode(' ', $svgPoints);
    $svgArea = !empty($svgPoints) ? "10,98 {$svgLine} 290,98" : '';
@endphp

<div class="space-y-3">
    {{-- Header Card --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-lg border border-slate-200 shadow-xs">
        <div class="flex min-w-0 items-center gap-2">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-tower-broadcast"></i>
            </div>
            <h1 class="truncate text-xs sm:text-sm font-bold text-slate-800 tracking-tight">{{ $dashUser?->role_badge['label'] ?? __('Dashboard') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <span class="hidden md:inline-flex h-[34px] px-3 items-center gap-1.5 rounded-lg bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 whitespace-nowrap">
                <i class="far fa-calendar text-slate-500 text-[11px]"></i>
                <span>{{ now()->format('D, d M Y') }}</span>
            </span>
            <form method="GET" action="{{ route('tenant.dashboard') }}" class="inline-flex">
                <select name="period" onchange="this.form.submit()" aria-label="{{ __('Period') }}" class="h-[32px] sm:h-[34px] px-2.5 rounded-lg bg-white border border-slate-200 text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-cyan-500/30 w-full">
                    <option value="30d" @selected(($period ?? '30d') === '30d')>{{ __('Last 30 Days') }}</option>
                    <option value="month" @selected(($period ?? '30d') === 'month')>{{ __('This Month') }}</option>
                    <option value="7d" @selected(($period ?? '30d') === '7d')>{{ __('Last 7 Days') }}</option>
                </select>
            </form>
            @if($canViewCustomers)
                <a href="{{ $customersDashUrl }}" class="h-[32px] sm:h-[34px] px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold border border-slate-200/80 transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i class="fas fa-users text-sky-600 text-[10px]"></i>
                    <span>{{ __('Customers') }}</span>
                </a>
            @endif
            @if($canViewBilling)
                <a href="{{ $dueInvoicesDashUrl }}" class="h-[32px] sm:h-[34px] px-3 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-xs font-semibold shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i class="fas fa-file-invoice text-[10px]"></i>
                    <span>{{ __('Billing') }}</span>
                </a>
            @endif
        </div>
    </div>

    @if(!$hasAnyDashboardModule)
        <div class="bg-white rounded-lg border border-slate-200 shadow-xs p-6 text-center space-y-2">
            <div class="w-10 h-10 rounded-full bg-amber-50 border border-amber-200 text-amber-600 mx-auto flex items-center justify-center">
                <i class="fas fa-shield-halved text-sm"></i>
            </div>
            <h2 class="text-sm font-bold text-slate-800">{{ __('Limited Workspace Access') }}</h2>
            <p class="text-xs text-slate-500 max-w-md mx-auto">
                {{ __('Your current role has no module permissions enabled. Please contact your Super Admin to assign permissions for your account.') }}
            </p>
        </div>
    @else
        {{-- Top Colorful KPI Strip --}}
        @if(!empty($kpiCards))
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                @foreach($kpiCards as $card)
                    <div class="p-3 rounded-lg bg-white border border-slate-200/90 shadow-xs flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full border {{ $card['icon_class'] }} flex items-center justify-center flex-shrink-0 text-sm">
                            <i class="fas {{ $card['icon'] }}"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-baseline gap-1.5 flex-wrap">
                                @isset($card['amount'])
                                    <span class="text-base sm:text-lg font-bold font-mono text-slate-900 leading-tight truncate">@currency($card['amount'])</span>
                                @else
                                    <span class="text-base sm:text-lg font-bold font-mono text-slate-900 leading-tight truncate">{{ $card['value'] }}</span>
                                @endisset
                                @if(isset($card['trend']) && $card['trend'] !== null)
                                    <span class="text-[10px] font-bold {{ $card['trend'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $card['trend'] >= 0 ? '↑' : '↓' }} {{ abs($card['trend']) }}%
                                    </span>
                                @endif
                            </div>
                            <span class="text-[11px] font-medium text-slate-500 block truncate">{{ $card['label'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Middle Row: Network Overview Banner + Collection Trend Chart --}}
        @if($showNetworkCard || $showTrendCard)
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
                @if($showNetworkCard)
                    <div class="{{ $showTrendCard ? 'lg:col-span-7' : 'lg:col-span-12' }} dash-network-card rounded-lg border border-cyan-200/80 shadow-xs p-4 flex flex-col justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-full bg-white/90 border border-cyan-200 text-cyan-600 flex items-center justify-center shadow-xs flex-shrink-0">
                                <i class="fas fa-tower-cell"></i>
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-sm font-bold text-slate-800">{{ __('Network Overview') }}</h2>
                                <p class="text-[11px] text-slate-600 truncate">{{ __('Live network status, routers & connection health.') }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                            <div class="sm:col-span-7 space-y-1.5">
                                @if($canViewRouters)
                                    <div class="bg-white/85 rounded-md px-3 py-1.5 border border-white flex items-center justify-between text-xs">
                                        <span class="flex items-center gap-2 font-semibold text-slate-700">
                                            <span class="w-2 h-2 rounded-full {{ $onlineRouters > 0 ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            {{ __('Core Network') }}
                                        </span>
                                        <span class="font-bold {{ $onlineRouters > 0 ? 'text-emerald-600' : 'text-slate-500' }}">{{ $onlineRouters > 0 ? __('Online') : __('Offline') }}</span>
                                    </div>
                                    <a href="{{ route('tenant.network.mikrotik') }}" class="bg-white/85 hover:bg-white rounded-md px-3 py-1.5 border border-white flex items-center justify-between text-xs transition">
                                        <span class="flex items-center gap-2 font-semibold text-slate-700">
                                            <span class="w-2 h-2 rounded-full bg-cyan-500"></span>
                                            {{ __('MikroTik Routers') }}
                                        </span>
                                        <span class="font-mono font-bold text-slate-800"><span class="text-emerald-600">{{ $onlineRouters }} {{ __('Online') }}</span> / {{ $routerCount }}</span>
                                    </a>
                                @endif
                                @if($canViewOnline)
                                    <a href="{{ route('tenant.customers.online') }}" class="bg-white/85 hover:bg-white rounded-md px-3 py-1.5 border border-white flex items-center justify-between text-xs transition">
                                        <span class="flex items-center gap-2 font-semibold text-slate-700">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                            {{ __('PPPoE Sessions') }}
                                        </span>
                                        <span class="font-mono font-bold text-slate-800">{{ number_format($onlineSessionsCount ?? 0) }}</span>
                                    </a>
                                @endif
                                @if($canViewOlts || $canViewOnus)
                                    <a href="{{ $canViewOlts ? route('tenant.network.olt') : route('tenant.network.onu') }}" class="bg-white/85 hover:bg-white rounded-md px-3 py-1.5 border border-white flex items-center justify-between text-xs transition">
                                        <span class="flex items-center gap-2 font-semibold text-slate-700">
                                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                                            {{ __('OLT / ONU') }}
                                        </span>
                                        <span class="font-mono font-bold text-slate-800">{{ number_format($oltCount) }} / {{ number_format($onuCount) }}</span>
                                    </a>
                                @endif
                                @if($canViewRouters)
                                    <div class="bg-white/85 rounded-md px-3 py-1.5 border border-white flex items-center justify-between text-xs">
                                        <span class="flex items-center gap-2 font-semibold text-slate-700">
                                            <i class="fas fa-gauge-high text-cyan-600 text-[11px]"></i>
                                            {{ __('Total Bandwidth') }}
                                        </span>
                                        <span class="font-mono font-bold text-slate-800">{{ $bandwidthText }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="sm:col-span-5 flex flex-col items-center justify-center">
                                <svg viewBox="0 0 120 72" class="w-36 h-24 overflow-visible">
                                    <path d="M 10 62 A 50 50 0 0 1 110 62" fill="none" stroke="#e2e8f0" stroke-width="11" stroke-linecap="round" />
                                    <path d="M 10 62 A 50 50 0 0 1 110 62" fill="none" stroke="#0284c7" stroke-width="11" stroke-linecap="round" stroke-dasharray="{{ $gaugeDash }} 157" />
                                </svg>
                                <div class="text-center -mt-9">
                                    <div class="text-lg font-bold font-mono text-slate-800">{{ $gaugePercent }}%</div>
                                    <div class="text-[10px] font-semibold text-cyan-700">{{ $routerCount > 0 ? __('Router Uptime') : __('Active Ratio') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                @if($showTrendCard)
                    <div class="{{ $showNetworkCard ? 'lg:col-span-5' : 'lg:col-span-12' }} bg-white rounded-lg border border-slate-200 shadow-xs p-4 flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center text-xs">
                                    <i class="fas fa-chart-area"></i>
                                </span>
                                <h2 class="text-sm font-bold text-slate-800">{{ __('Collection Trend (7 Days)') }}</h2>
                            </div>
                            <span class="text-[11px] font-semibold text-emerald-600">@currency($todayCollection) {{ __('Today') }}</span>
                        </div>

                        <div class="flex-1 flex flex-col justify-center">
                            <svg viewBox="0 0 300 105" class="w-full h-36">
                                <defs>
                                    <linearGradient id="dashTrendGrad" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#0284c7" stop-opacity="0.32" />
                                        <stop offset="100%" stop-color="#10b981" stop-opacity="0.03" />
                                    </linearGradient>
                                </defs>
                                <line x1="10" y1="25" x2="290" y2="25" stroke="#f1f5f9" stroke-width="1" />
                                <line x1="10" y1="60" x2="290" y2="60" stroke="#f1f5f9" stroke-width="1" />
                                <line x1="10" y1="95" x2="290" y2="95" stroke="#e2e8f0" stroke-width="1" />
                                @if($svgArea !== '')
                                    <polygon points="{{ $svgArea }}" fill="url(#dashTrendGrad)" />
                                    <polyline fill="none" stroke="#0284c7" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ $svgLine }}" />
                                @endif
                            </svg>
                            <div class="flex items-center justify-between px-2 text-[10px] font-medium text-slate-400">
                                @foreach($dailyCollectionBars ?? [] as $bar)
                                    <span>{{ $bar['label'] }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Bottom Row: Customer Summary + Billing Summary + Recent Activities --}}
        @if($canViewCustomers || $canViewBilling || $canViewTickets)
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
                @if($canViewCustomers)
                    <div class="bg-white rounded-lg border border-slate-200 shadow-xs p-4 flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-users text-cyan-600 text-sm"></i>
                                <h2 class="text-sm font-bold text-slate-800">{{ __('Customer Summary') }}</h2>
                            </div>
                            <a href="{{ $customersDashUrl }}" class="text-[11px] font-semibold text-cyan-600 hover:underline">{{ __('View Customers') }} →</a>
                        </div>
                        <div class="flex items-center gap-4">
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
                            <div class="relative w-24 h-24 rounded-full flex-shrink-0 flex items-center justify-center" style="background: conic-gradient({{ $donutGradient }});">
                                <div class="w-15 h-15 rounded-full bg-white flex flex-col items-center justify-center shadow-xs">
                                    <span class="text-xs font-bold font-mono text-slate-800">{{ number_format($totalCustomers) }}</span>
                                    <span class="text-[9px] text-slate-400">{{ __('Customers') }}</span>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0 space-y-1.5">
                                @forelse($packageBreakdown ?? [] as $pkg)
                                    <div class="flex items-center justify-between text-xs gap-2">
                                        <span class="flex items-center gap-1.5 min-w-0 text-slate-600 truncate">
                                            <span class="w-2 h-2 rounded-full flex-shrink-0" style="background-color: {{ $pkg['color'] }};"></span>
                                            <span class="truncate">{{ $pkg['name'] }}</span>
                                        </span>
                                        <span class="font-mono font-semibold text-slate-800 whitespace-nowrap">{{ number_format($pkg['count']) }} <span class="text-[10px] text-slate-400">({{ $pkg['percent'] }}%)</span></span>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400">{{ __('No package data yet.') }}</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endif

                @if($canViewBilling)
                    <div class="bg-white rounded-lg border border-slate-200 shadow-xs p-4 flex flex-col justify-between gap-2.5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-coins text-emerald-600 text-sm"></i>
                                <h2 class="text-sm font-bold text-slate-800">{{ __('Billing Summary') }}</h2>
                            </div>
                            <a href="{{ $collectionsDashUrl }}" class="text-[11px] font-semibold text-emerald-600 hover:underline">{{ __('View All') }} →</a>
                        </div>
                        <div class="dash-billing-hero rounded-lg border border-emerald-200/70 p-3 flex items-center justify-between gap-2">
                            <div>
                                <div class="text-base font-bold font-mono text-slate-900">@currency($monthlyRevenue)</div>
                                <div class="text-[11px] text-slate-500 flex items-center gap-1.5">
                                    <span>{{ __('Total Revenue') }}</span>
                                    @if($revenueGrowthPct !== null)
                                        <span class="font-bold {{ $revenueGrowthPct >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $revenueGrowthPct >= 0 ? '↑' : '↓' }} {{ abs($revenueGrowthPct) }}%</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-end gap-1 h-9">
                                @foreach($dailyCollectionBars ?? [] as $bar)
                                    @php $bh = max(15, (int) round(($bar['amount'] / $barMax) * 100)); @endphp
                                    <span class="w-2 rounded-t bg-emerald-400/80" style="height: {{ $bh }}%" title="{{ $bar['label'] }}"></span>
                                @endforeach
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div class="rounded-lg bg-emerald-50/70 border border-emerald-200/70 p-2.5 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-check"></i></span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold font-mono text-slate-800 truncate">@currency($paidInvoicesTotal)</div>
                                    <div class="text-[10px] text-slate-500 truncate">{{ __('Paid Invoices') }}</div>
                                </div>
                            </div>
                            <a href="{{ $dueInvoicesDashUrl }}" class="rounded-lg bg-amber-50/70 border border-amber-200/70 p-2.5 flex items-center gap-2 hover:border-amber-300 transition">
                                <span class="w-6 h-6 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-exclamation"></i></span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold font-mono text-slate-800 truncate">@currency($totalOutstandingDue)</div>
                                    <div class="text-[10px] text-slate-500 truncate">{{ __('Due Invoices') }}</div>
                                </div>
                            </a>
                        </div>
                    </div>
                @endif

                <div class="bg-white rounded-lg border border-slate-200 shadow-xs p-4 flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-2.5">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-wave-square text-sky-600 text-sm"></i>
                            <h2 class="text-sm font-bold text-slate-800">{{ __('Recent Activities') }}</h2>
                        </div>
                        @if($canViewTickets)
                            <a href="{{ $ticketsDashUrl }}" class="text-[11px] font-semibold text-cyan-600 hover:underline">{{ __('View All') }} →</a>
                        @endif
                    </div>
                    <div class="space-y-2">
                        @forelse($recentActivities ?? [] as $act)
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-6 h-6 rounded-md border {{ $act['bg'] }} flex items-center justify-center text-[10px] flex-shrink-0">
                                        <i class="fas {{ $act['icon'] }}"></i>
                                    </span>
                                    <span class="truncate text-slate-700 font-medium">
                                        {{ $act['title'] }}
                                        @isset($act['amount'])
                                            <span class="font-mono font-bold text-emerald-700">@currency($act['amount'])</span>
                                        @endisset
                                    </span>
                                </div>
                                <div class="flex items-center gap-1.5 flex-shrink-0">
                                    <span class="text-[10px] text-slate-400 whitespace-nowrap">{{ optional($act['time'])->diffForHumans() }}</span>
                                    <span class="w-2 h-2 rounded-full {{ $act['dot'] }}"></span>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-6">{{ __('No recent activities found.') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif

        {{-- Secondary Role-Scoped Cards (Subscription, Tickets, Field Jobs, Installations, Resellers, Wallet) --}}
        @if($canViewSubscription || $canViewTickets || $canViewFieldJobs || $canViewInstallations || $canViewResellers || $canViewWallet)
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                @if($canViewSubscription)
                    <div class="bg-white rounded-lg border border-slate-200 shadow-xs p-3">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-semibold uppercase text-slate-500">{{ __('Subscription') }}</span>
                            <i class="fas fa-calendar-check text-indigo-600 text-xs"></i>
                        </div>
                        <div class="text-base font-bold font-mono {{ ($daysRemaining !== null && $daysRemaining < 15) ? 'text-rose-600' : 'text-slate-800' }}">
                            {{ $daysRemaining === null ? __('Lifetime') : max(0, $daysRemaining) . ' ' . __('days') }}
                        </div>
                    </div>
                @endif
                @if($canViewResellers)
                    <a href="{{ route('tenant.resellers.index') }}" class="bg-white rounded-lg border border-slate-200 shadow-xs p-3 hover:border-indigo-300 transition">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-semibold uppercase text-slate-500">{{ __('Resellers') }}</span>
                            <i class="fas fa-handshake text-indigo-600 text-xs"></i>
                        </div>
                        <div class="text-base font-bold font-mono text-indigo-700">{{ number_format($resellerCount ?? 0) }}</div>
                    </a>
                @endif
                @if($canViewWallet)
                    <a href="{{ route('tenant.resellers.recharge') }}" class="bg-white rounded-lg border border-slate-200 shadow-xs p-3 hover:border-purple-300 transition">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-semibold uppercase text-slate-500">{{ __('Wallet Balance') }}</span>
                            <i class="fas fa-wallet text-purple-600 text-xs"></i>
                        </div>
                        <div class="text-base font-bold font-mono text-purple-700">@currency($availableBalance)</div>
                    </a>
                @endif
                @if($canViewTickets)
                    <a href="{{ $ticketsDashUrl }}" class="bg-white rounded-lg border border-slate-200 shadow-xs p-3 hover:border-amber-300 transition">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-semibold uppercase text-slate-500">{{ __('Open Tickets') }}</span>
                            <i class="fas fa-headset text-amber-600 text-xs"></i>
                        </div>
                        <div class="text-base font-bold font-mono text-amber-700">{{ number_format($openTicketsCount) }}</div>
                    </a>
                @endif
                @if($canViewFieldJobs)
                    <a href="{{ route('tenant.tickets.field-jobs') }}" class="bg-white rounded-lg border border-slate-200 shadow-xs p-3 hover:border-cyan-300 transition">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-semibold uppercase text-slate-500">{{ __('Field Jobs') }}</span>
                            <i class="fas fa-screwdriver-wrench text-cyan-600 text-xs"></i>
                        </div>
                        <div class="text-base font-bold font-mono text-cyan-700">{{ number_format($pendingFieldJobsCount) }}</div>
                    </a>
                @endif
                @if($canViewInstallations)
                    <a href="{{ route('tenant.tickets.installations') }}" class="bg-white rounded-lg border border-slate-200 shadow-xs p-3 hover:border-emerald-300 transition">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-semibold uppercase text-slate-500">{{ __('Installations') }}</span>
                            <i class="fas fa-plug text-emerald-600 text-xs"></i>
                        </div>
                        <div class="text-base font-bold font-mono text-emerald-700">{{ number_format($pendingInstallationsCount ?? 0) }}</div>
                    </a>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection
