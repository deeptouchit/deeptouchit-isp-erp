@extends('tenant.layouts.app')

@section('title', __('Dashboard') . ' - ' . ($tenant->company_name ?? $tenant->name ?? __('ISP Management')))

@push('styles')
<style>
    .dash-top-backdrop {
        background: linear-gradient(180deg, rgba(224, 247, 250, 0.72) 0%, rgba(236, 253, 245, 0.45) 55%, rgba(248, 250, 252, 0) 100%);
    }
    .dark .dash-top-backdrop {
        background: linear-gradient(180deg, rgba(8, 51, 68, 0.38) 0%, rgba(6, 78, 59, 0.18) 55%, rgba(15, 23, 42, 0) 100%);
    }
    .dash-network-card {
        background: linear-gradient(125deg, #6ed0d6 0%, #9ce0e6 38%, #8fd3f4 74%, #67b8e3 100%);
    }
    .dark .dash-network-card {
        background: linear-gradient(125deg, #0e4f5c 0%, #115e75 50%, #0c4a6e 100%);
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
        $kpiCards[] = [
            'label' => __('Total Customers'),
            'value' => number_format($totalCustomers),
            'trend' => $customerGrowthPct,
            'href' => $customersDashUrl,
            'icon' => 'fa-users',
            'icon_class' => 'bg-sky-50 text-sky-600 border-sky-200 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-800',
        ];
        $kpiCards[] = [
            'label' => __('Active Connections'),
            'value' => number_format($activeCustomers),
            'trend' => null,
            'href' => route('tenant.customers.index', ['status' => 'active']),
            'icon' => 'fa-wifi',
            'icon_class' => 'bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800',
        ];
        $kpiCards[] = [
            'label' => __('Inactive'),
            'value' => number_format($expiredCustomers),
            'trend' => null,
            'href' => route('tenant.customers.expired'),
            'icon' => 'fa-pause',
            'icon_class' => 'bg-rose-50 text-rose-500 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800',
        ];
    }
    if ($canViewBilling) {
        $kpiCards[] = [
            'label' => __('Monthly Revenue'),
            'amount' => $monthlyRevenue,
            'trend' => $revenueGrowthPct,
            'href' => $collectionsDashUrl,
            'icon' => 'fa-coins',
            'icon_class' => 'bg-indigo-50 text-indigo-600 border-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-300 dark:border-indigo-800',
        ];
        $kpiCards[] = [
            'label' => __('Overdue Invoices'),
            'value' => number_format($dueInvoicesCount ?? $dueCustomers),
            'trend' => null,
            'href' => $dueInvoicesDashUrl,
            'icon' => 'fa-triangle-exclamation',
            'icon_class' => 'bg-amber-50 text-amber-500 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800',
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

    // Build SVG polyline points from real 7-day daily collection bars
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
        ];
    }
    $svgLine = implode(' ', $svgPoints);
    $svgArea = !empty($svgPoints) ? "10,98 {$svgLine} 290,98" : '';
@endphp

<div class="space-y-3">
    {{-- Top Scenic Telecom Header + KPI Wrapper --}}
    <div class="dash-top-backdrop relative overflow-hidden rounded-lg p-2 sm:p-3 border border-cyan-100/80 dark:border-slate-800 space-y-2.5">
        {{-- Lightweight Telecom Hills & Tower Backdrop SVG --}}
        <svg viewBox="0 0 1200 180" preserveAspectRatio="none" aria-hidden="true" class="pointer-events-none absolute inset-0 w-full h-full opacity-45 dark:opacity-20">
            <path d="M0,150 Q220,95 480,132 T960,118 T1200,140 L1200,180 L0,180 Z" fill="#a7f3d0" opacity="0.45" />
            <path d="M0,165 Q300,120 620,148 T1200,128 L1200,180 L0,180 Z" fill="#67e8f9" opacity="0.35" />
            <g transform="translate(755, 16)" stroke="#0e7490" stroke-width="1.6" fill="none" opacity="0.55">
                <line x1="20" y1="6" x2="8" y2="70" />
                <line x1="20" y1="6" x2="32" y2="70" />
                <line x1="14" y1="26" x2="26" y2="26" />
                <line x1="11" y1="44" x2="29" y2="44" />
                <line x1="9" y1="60" x2="31" y2="60" />
                <circle cx="20" cy="6" r="2.5" fill="#06b6d4" />
                <path d="M12,12 A11,11 0 0 1 12,0" stroke-linecap="round" />
                <path d="M28,0 A11,11 0 0 1 28,12" stroke-linecap="round" />
                <path d="M7,16 A17,17 0 0 1 7,-4" stroke-linecap="round" />
                <path d="M33,-4 A17,17 0 0 1 33,16" stroke-linecap="round" />
            </g>
        </svg>

        {{-- Header Card --}}
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white/90 dark:bg-slate-900/90 p-[5px] sm:p-2.5 rounded-lg border border-white dark:border-slate-800 shadow-xs">
        <div class="flex min-w-0 items-center gap-2">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 dark:bg-cyan-950/60 text-cyan-600 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-800 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-tower-broadcast"></i>
            </div>
            <h1 class="truncate text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 tracking-tight">{{ $dashUser?->role_badge['label'] ?? __('Dashboard') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <span class="hidden md:inline-flex h-[34px] px-3 items-center gap-1.5 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 whitespace-nowrap">
                <i class="far fa-calendar text-slate-500 dark:text-slate-400 text-[11px]"></i>
                <span>{{ now()->format('D, d M Y') }}</span>
            </span>
            <form method="GET" action="{{ route('tenant.dashboard') }}" class="inline-flex">
                <select name="period" onchange="this.form.submit()" aria-label="{{ __('Period') }}" class="h-[32px] sm:h-[34px] px-2.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 w-full">
                    <option value="30d" @selected(($period ?? '30d') === '30d')>{{ __('Last 30 Days') }}</option>
                    <option value="month" @selected(($period ?? '30d') === 'month')>{{ __('This Month') }}</option>
                    <option value="7d" @selected(($period ?? '30d') === '7d')>{{ __('Last 7 Days') }}</option>
                </select>
            </form>
            @if($canViewCustomers)
                <a href="{{ $customersDashUrl }}" class="h-[32px] sm:h-[34px] px-3 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-lg text-xs font-semibold border border-slate-200/80 dark:border-slate-700 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i class="fas fa-users text-sky-600 dark:text-sky-400 text-[10px]"></i>
                    <span>{{ __('Customers') }}</span>
                </a>
            @endif
            @if($canViewBilling)
                <a href="{{ $dueInvoicesDashUrl }}" class="h-[32px] sm:h-[34px] px-3 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-xs font-semibold shadow-xs transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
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
            <div class="relative z-10 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                @foreach($kpiCards as $card)
                    <a href="{{ $card['href'] }}" class="p-3 rounded-lg bg-white/95 dark:bg-slate-900/95 border border-white dark:border-slate-800 hover:border-cyan-300 dark:hover:border-cyan-700 shadow-xs flex items-center gap-3 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                        <div class="w-9 h-9 rounded-full border {{ $card['icon_class'] }} flex items-center justify-center flex-shrink-0 text-sm">
                            <i class="fas {{ $card['icon'] }}"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-baseline gap-1.5 flex-wrap">
                                @isset($card['amount'])
                                    <span class="text-base sm:text-lg font-bold font-mono text-slate-900 dark:text-slate-100 leading-tight truncate">@currency($card['amount'])</span>
                                @else
                                    <span class="text-base sm:text-lg font-bold font-mono text-slate-900 dark:text-slate-100 leading-tight truncate">{{ $card['value'] }}</span>
                                @endisset
                                @if(isset($card['trend']) && $card['trend'] !== null)
                                    <span class="text-[10px] font-bold {{ $card['trend'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ $card['trend'] >= 0 ? '↑' : '↓' }} {{ abs($card['trend']) }}%
                                    </span>
                                @endif
                            </div>
                            <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 block truncate">{{ $card['label'] }}</span>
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
                    <div class="{{ $showTrendCard ? 'lg:col-span-7' : 'lg:col-span-12' }} dash-network-card relative overflow-hidden rounded-lg border border-cyan-300/80 dark:border-cyan-800/70 shadow-xs p-4 flex flex-col justify-between gap-3">
                        {{-- Lightweight Right-side Telecom Tower & Foliage Illustration --}}
                        <svg viewBox="0 0 260 200" aria-hidden="true" class="pointer-events-none hidden sm:block absolute right-0 bottom-0 h-full w-48 opacity-40 dark:opacity-25">
                            <path d="M90,200 Q150,150 260,165 L260,200 Z" fill="#15803d" opacity="0.45" />
                            <path d="M135,200 Q195,162 260,178 L260,200 Z" fill="#166534" opacity="0.55" />
                            <g transform="translate(182, 22)" stroke="#0f172a" stroke-width="1.8" fill="none" opacity="0.55">
                                <line x1="28" y1="6" x2="10" y2="155" />
                                <line x1="28" y1="6" x2="46" y2="155" />
                                <line x1="24" y1="32" x2="32" y2="32" />
                                <line x1="20" y1="58" x2="36" y2="58" />
                                <line x1="17" y1="86" x2="39" y2="86" />
                                <line x1="14" y1="118" x2="42" y2="118" />
                                <line x1="20" y1="58" x2="39" y2="86" />
                                <line x1="36" y1="58" x2="17" y2="86" />
                                <line x1="17" y1="86" x2="42" y2="118" />
                                <line x1="39" y1="86" x2="14" y2="118" />
                                <ellipse cx="14" cy="48" rx="9" ry="12" fill="#f8fafc" stroke="#64748b" stroke-width="1.5" />
                                <ellipse cx="42" cy="70" rx="8" ry="11" fill="#f8fafc" stroke="#64748b" stroke-width="1.5" />
                                <circle cx="28" cy="5" r="3" fill="#0284c7" stroke="none" />
                            </g>
                        </svg>
                        <div class="relative z-10 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-9 h-9 rounded-full bg-white/90 dark:bg-slate-900/90 border border-cyan-200 dark:border-cyan-800 text-cyan-600 dark:text-cyan-300 flex items-center justify-center shadow-xs flex-shrink-0">
                                    <i class="fas fa-tower-cell"></i>
                                </div>
                                <div class="min-w-0">
                                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ __('Network Overview') }}</h2>
                                    <p class="text-[11px] text-slate-600 dark:text-slate-300 truncate">{{ __('Live network status, routers & connection health.') }}</p>
                                </div>
                            </div>
                            @if(!empty($lastRouterSyncAt))
                                <span class="hidden sm:inline-flex text-[10px] font-medium text-cyan-800 dark:text-cyan-200 bg-white/75 dark:bg-slate-900/70 px-2 py-0.5 rounded border border-cyan-200/70 dark:border-cyan-800/60 whitespace-nowrap">
                                    {{ __('Synced') }}: {{ \Illuminate\Support\Carbon::parse($lastRouterSyncAt)->diffForHumans() }}
                                </span>
                            @endif
                        </div>

                        <div class="relative z-10 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                            <div class="sm:col-span-7 space-y-1.5">
                                @if($canViewRouters)
                                    <div class="bg-white/85 dark:bg-slate-900/80 rounded-md px-3 py-1.5 border border-white dark:border-slate-800 flex items-center justify-between text-xs">
                                        <span class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-200">
                                            <span class="w-2 h-2 rounded-full {{ $netDotClass }}"></span>
                                            {{ __('Core Network') }}
                                        </span>
                                        <span class="font-bold {{ $netStatusClass }}">{{ $netStatusLabel }}</span>
                                    </div>
                                    <a href="{{ route('tenant.network.mikrotik') }}" class="bg-white/85 hover:bg-white dark:bg-slate-900/80 dark:hover:bg-slate-900 rounded-md px-3 py-1.5 border border-white dark:border-slate-800 flex items-center justify-between text-xs transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                                        <span class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-200">
                                            <span class="w-2 h-2 rounded-full bg-cyan-500"></span>
                                            {{ __('MikroTik Routers') }}
                                        </span>
                                        <span class="font-mono font-bold text-slate-800 dark:text-slate-100">
                                            <span class="{{ $onlineRouters > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500' }}">{{ $onlineRouters }} {{ __('Online') }}</span>
                                            @if(($offlineRouters ?? 0) > 0)
                                                · <span class="text-rose-600 dark:text-rose-400">{{ $offlineRouters }} {{ __('Offline') }}</span>
                                            @endif
                                            / {{ $routerCount }}
                                        </span>
                                    </a>
                                @endif
                                @if($canViewOnline)
                                    <a href="{{ route('tenant.customers.online') }}" class="bg-white/85 hover:bg-white dark:bg-slate-900/80 dark:hover:bg-slate-900 rounded-md px-3 py-1.5 border border-white dark:border-slate-800 flex items-center justify-between text-xs transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                                        <span class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-200">
                                            <span class="w-2 h-2 rounded-full {{ ($hasOnlineColumn ?? false) ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            {{ __('PPPoE Sessions') }}
                                        </span>
                                        <span class="font-mono font-bold text-slate-800 dark:text-slate-100">
                                            {{ ($hasOnlineColumn ?? false) ? number_format($onlineSessionsCount ?? 0) : __('Unavailable') }}
                                        </span>
                                    </a>
                                @endif
                                @if($canViewOlts || $canViewOnus)
                                    <a href="{{ $canViewOlts ? route('tenant.network.olt') : route('tenant.network.onu') }}" class="bg-white/85 hover:bg-white dark:bg-slate-900/80 dark:hover:bg-slate-900 rounded-md px-3 py-1.5 border border-white dark:border-slate-800 flex items-center justify-between text-xs transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                                        <span class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-200">
                                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                                            {{ __('OLT / ONU') }}
                                        </span>
                                        <span class="font-mono font-bold text-slate-800 dark:text-slate-100">{{ number_format($oltCount) }} / {{ number_format($onuCount) }}</span>
                                    </a>
                                @endif
                                @if($canViewRouters)
                                    <div class="bg-white/85 dark:bg-slate-900/80 rounded-md px-3 py-1.5 border border-white dark:border-slate-800 flex items-center justify-between text-xs">
                                        <span class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-200">
                                            <i class="fas fa-gauge-high text-cyan-600 dark:text-cyan-400 text-[11px]"></i>
                                            {{ __('Total Bandwidth') }}
                                        </span>
                                        <span class="font-mono font-bold text-slate-800 dark:text-slate-100">{{ $bandwidthText }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="sm:col-span-5 flex flex-col items-center justify-center">
                                <svg viewBox="0 0 120 72" class="w-36 h-24 overflow-visible" aria-hidden="true">
                                    <path d="M 10 62 A 50 50 0 0 1 110 62" fill="none" stroke="currentColor" class="text-slate-200 dark:text-slate-700" stroke-width="11" stroke-linecap="round" />
                                    @if($gaugePercent !== null)
                                        <path d="M 10 62 A 50 50 0 0 1 110 62" fill="none" stroke="#0284c7" stroke-width="11" stroke-linecap="round" stroke-dasharray="{{ $gaugeDash }} 157" />
                                    @endif
                                </svg>
                                <div class="text-center -mt-9">
                                    <div class="text-lg font-bold font-mono text-slate-800 dark:text-slate-100">{{ $gaugePercent !== null ? $gaugePercent . '%' : __('N/A') }}</div>
                                    <div class="text-[10px] font-semibold text-cyan-700 dark:text-cyan-300">{{ $routerCount > 0 ? __('Router Availability') : __('No Routers') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                @if($showTrendCard)
                    <div x-data="{ activePoint: null }" class="{{ $showNetworkCard ? 'lg:col-span-5' : 'lg:col-span-12' }} bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-4 flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-md bg-cyan-50 dark:bg-cyan-950/60 text-cyan-600 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-800 flex items-center justify-center text-xs">
                                    <i class="fas fa-chart-area"></i>
                                </span>
                                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ __('Collection Trend (7 Days)') }}</h2>
                            </div>
                            <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">@currency($todayCollection) {{ __('Today') }}</span>
                        </div>

                        @if($hasAnyCollectionPoints)
                            <div class="relative flex-1 flex flex-col justify-center">
                                <div x-show="activePoint" x-cloak class="mb-1 text-[11px] font-semibold text-cyan-700 dark:text-cyan-300 flex items-center justify-between px-2 py-0.5 rounded bg-cyan-50/70 dark:bg-cyan-950/50 border border-cyan-200/70 dark:border-cyan-800/60">
                                    <span x-text="activePoint ? activePoint.date : ''"></span>
                                    <span class="font-mono" x-text="activePoint ? activePoint.formatted : ''"></span>
                                </div>
                                <svg viewBox="0 0 300 105" class="w-full h-36" role="img" aria-label="{{ __('7-day collection trend chart') }}">
                                    <defs>
                                        <linearGradient id="dashTrendGrad" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#0284c7" stop-opacity="0.32" />
                                            <stop offset="100%" stop-color="#10b981" stop-opacity="0.03" />
                                        </linearGradient>
                                    </defs>
                                    <line x1="10" y1="25" x2="290" y2="25" stroke="currentColor" class="text-slate-100 dark:text-slate-800" stroke-width="1" />
                                    <line x1="10" y1="60" x2="290" y2="60" stroke="currentColor" class="text-slate-100 dark:text-slate-800" stroke-width="1" />
                                    <line x1="10" y1="95" x2="290" y2="95" stroke="currentColor" class="text-slate-200 dark:text-slate-700" stroke-width="1" />
                                    <polygon points="{{ $svgArea }}" fill="url(#dashTrendGrad)" />
                                    <polyline fill="none" stroke="#0284c7" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ $svgLine }}" />
                                    @foreach($chartNodes as $node)
                                        <circle cx="{{ $node['x'] }}" cy="{{ $node['y'] }}" r="4.5" fill="#0284c7" stroke="#ffffff" stroke-width="1.5" class="cursor-pointer"
                                            tabindex="0"
                                            @mouseenter="activePoint = { date: @js($node['date']), formatted: @js(number_format($node['amount'], 2)) }"
                                            @focus="activePoint = { date: @js($node['date']), formatted: @js(number_format($node['amount'], 2)) }"
                                            @mouseleave="activePoint = null"
                                            @blur="activePoint = null" />
                                    @endforeach
                                </svg>
                                <div class="flex items-center justify-between px-2 text-[10px] font-medium text-slate-400">
                                    @foreach($dailyCollectionBars ?? [] as $bar)
                                        <span>{{ $bar['label'] }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="flex-1 flex flex-col items-center justify-center py-8 text-center text-xs text-slate-400">
                                <i class="fas fa-chart-line text-lg mb-1.5 text-slate-300 dark:text-slate-600"></i>
                                <span>{{ __('No collection records in the last 7 days.') }}</span>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        {{-- Bottom Row: Customer Summary + Billing Summary + Recent Activities --}}
        @if($canViewCustomers || $canViewBilling || $canViewTickets)
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
                @if($canViewCustomers)
                    <div class="bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-4 flex flex-col justify-between">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-users text-cyan-600 dark:text-cyan-400 text-sm"></i>
                                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ __('Customer Summary') }}</h2>
                            </div>
                            <a href="{{ $customersDashUrl }}" class="text-[11px] font-semibold text-cyan-600 dark:text-cyan-400 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 rounded">{{ __('View Customers') }} →</a>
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
                                <div class="w-15 h-15 rounded-full bg-white dark:bg-slate-900 flex flex-col items-center justify-center shadow-xs">
                                    <span class="text-xs font-bold font-mono text-slate-800 dark:text-slate-100">{{ number_format($totalCustomers) }}</span>
                                    <span class="text-[9px] text-slate-400">{{ __('Customers') }}</span>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0 space-y-1.5">
                                @forelse($packageBreakdown ?? [] as $pkg)
                                    <div class="flex items-center justify-between text-xs gap-2">
                                        <span class="flex items-center gap-1.5 min-w-0 text-slate-600 dark:text-slate-300 truncate">
                                            <span class="w-2 h-2 rounded-full flex-shrink-0" style="background-color: {{ $pkg['color'] }};"></span>
                                            <span class="truncate">{{ $pkg['name'] }}</span>
                                        </span>
                                        <span class="font-mono font-semibold text-slate-800 dark:text-slate-100 whitespace-nowrap">{{ number_format($pkg['count']) }} <span class="text-[10px] text-slate-400">({{ $pkg['percent'] }}%)</span></span>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400">{{ __('No package data yet.') }}</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endif

                @if($canViewBilling)
                    <div class="bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-800 shadow-xs p-4 flex flex-col justify-between gap-2.5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-coins text-emerald-600 dark:text-emerald-400 text-sm"></i>
                                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ __('Billing Summary') }}</h2>
                            </div>
                            <a href="{{ $collectionsDashUrl }}" class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 rounded">{{ __('View All') }} →</a>
                        </div>
                        <div class="dash-billing-hero rounded-lg border border-emerald-200/70 dark:border-emerald-800/60 p-3 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-base font-bold font-mono text-slate-900 dark:text-slate-100">@currency($monthlyRevenue)</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5 flex-wrap">
                                    <span>{{ __('Total Revenue') }}</span>
                                    @if($revenueGrowthPct !== null)
                                        <span class="font-bold {{ $revenueGrowthPct >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">{{ $revenueGrowthPct >= 0 ? '↑' : '↓' }} {{ abs($revenueGrowthPct) }}%</span>
                                    @endif
                                    @if(isset($collectionRate) && $collectionRate !== null)
                                        <span class="text-emerald-700 dark:text-emerald-300 font-semibold">· {{ $collectionRate }}% {{ __('collected') }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-end gap-1 h-9 flex-shrink-0">
                                @foreach($dailyCollectionBars ?? [] as $bar)
                                    @php $bh = max(15, (int) round(($bar['amount'] / $barMax) * 100)); @endphp
                                    <span class="w-2 rounded-t bg-emerald-400/80 dark:bg-emerald-500/70" style="height: {{ $bh }}%" title="{{ $bar['label'] }}"></span>
                                @endforeach
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div class="rounded-lg bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/60 p-2.5 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-300 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-check"></i></span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold font-mono text-slate-800 dark:text-slate-100 truncate">@currency($paidInvoicesTotal)</div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">{{ __('Paid Invoices') }}</div>
                                </div>
                            </div>
                            <a href="{{ $dueInvoicesDashUrl }}" class="rounded-lg bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-800/60 p-2.5 flex items-center gap-2 hover:border-amber-300 dark:hover:border-amber-700 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                                <span class="w-6 h-6 rounded-full bg-amber-100 dark:bg-amber-900/60 text-amber-600 dark:text-amber-300 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-exclamation"></i></span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold font-mono text-slate-800 dark:text-slate-100 truncate">@currency($totalOutstandingDue)</div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">{{ __('Due Invoices') }}</div>
                                </div>
                            </a>
                        </div>
                        @if(!empty($paymentMethodBreakdown) && $paymentMethodBreakdown->isNotEmpty())
                            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                @foreach($paymentMethodBreakdown as $pm)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-medium text-slate-600 dark:text-slate-300">
                                        <span>{{ $pm['method'] }}:</span>
                                        <span class="font-mono font-semibold text-slate-800 dark:text-slate-100">@currency($pm['total'])</span>
                                    </span>
                                @endforeach
                            </div>
                        @endif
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
                    <div class="space-y-2">
                        @forelse($recentActivities ?? [] as $act)
                            <a href="{{ $act['href'] ?? '#' }}" class="flex items-center justify-between gap-2 text-xs rounded-md p-1 -mx-1 hover:bg-slate-50 dark:hover:bg-slate-800/70 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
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
        @if($canViewSubscription || $canViewTickets || $canViewFieldJobs || $canViewInstallations || $canViewResellers || $canViewWallet)
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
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
