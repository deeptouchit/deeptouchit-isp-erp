@extends('tenant.layouts.app')

@section('title', __('Dashboard') . ' - ' . ($tenant->company_name ?? $tenant->name ?? __('ISP Management')))

@section('content')
@php
    $dashUser = auth()->user();
    $isResellerDash = $dashUser?->isResellerUser() ?? false;
    $canViewCustomers = ($dashUser?->hasPermission('customers.view') ?? false)
        || ($dashUser?->hasPermission('customers.access') ?? false);
    $canViewOnline = ($dashUser?->hasPermission('customers.online') ?? false)
        || ($dashUser?->hasPermission('customers.online_access') ?? false);
    $canViewBilling = ($dashUser?->hasPermission('billing.invoices') ?? false)
        || ($dashUser?->hasPermission('billing.collect') ?? false)
        || ($dashUser?->hasPermission('billing.payments_view') ?? false)
        || ($dashUser?->hasPermission('billing.cash_handover') ?? false)
        || ($dashUser?->hasPermission('reports.collection') ?? false);
    $canViewSubscription = !$isResellerDash && (
        ($dashUser?->hasPermission('subscription.view') ?? false)
        || ($dashUser?->hasPermission('subscription.access') ?? false)
        || ($dashUser?->hasPermission('subscription.invoices') ?? false)
    );
    $canViewRouters = !$isResellerDash && (
        ($dashUser?->hasPermission('network.routers') ?? false)
        || ($dashUser?->hasPermission('network.routers_access') ?? false)
    );
    $canViewOlts = !$isResellerDash && (
        ($dashUser?->hasPermission('network.olts_onus') ?? false)
        || ($dashUser?->hasPermission('network.olt_access') ?? false)
    );
    $canViewOnus = !$isResellerDash && (
        ($dashUser?->hasPermission('network.onu_view') ?? false)
        || ($dashUser?->hasPermission('network.onu_access') ?? false)
        || ($dashUser?->hasPermission('network.olts_onus') ?? false)
    );
    $canViewResellers = !$isResellerDash && (
        ($dashUser?->hasPermission('resellers.view') ?? false)
        || ($dashUser?->hasPermission('resellers.access') ?? false)
    );
    $canViewTickets = ($dashUser?->hasPermission('support.tickets') ?? false)
        || ($dashUser?->hasPermission('support.tickets_access') ?? false);
    $canViewFieldJobs = !$isResellerDash && (
        ($dashUser?->hasPermission('support.field_jobs') ?? false)
        || ($dashUser?->hasPermission('support.field_jobs_access') ?? false)
    );
    $canViewInstallations = !$isResellerDash && (
        ($dashUser?->hasPermission('support.installations') ?? false)
        || ($dashUser?->hasPermission('support.installations_access') ?? false)
    );
    $canViewWallet = $isResellerDash && isset($availableBalance) && (
        ($dashUser?->hasPermission('resellers.recharge') ?? false)
        || ($dashUser?->hasPermission('resellers.wallet') ?? false)
        || ($dashUser?->hasPermission('resellers.ledger') ?? false)
    );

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
        $kpiCards[] = ['label' => __('Customers'), 'value' => number_format($totalCustomers), 'value_class' => 'text-blue-700', 'icon' => 'fa-users', 'icon_class' => 'border-blue-200 bg-blue-50 text-blue-600'];
        $kpiCards[] = ['label' => __('Active'), 'value' => number_format($activeCustomers), 'value_class' => 'text-emerald-700', 'icon' => 'fa-circle-check', 'icon_class' => 'border-emerald-200 bg-emerald-50 text-emerald-600'];
        $kpiCards[] = ['label' => __('Due Customers'), 'value' => number_format($dueCustomers), 'value_class' => 'text-amber-700', 'icon' => 'fa-clock', 'icon_class' => 'border-amber-200 bg-amber-50 text-amber-600'];
    }
    if ($canViewBilling) {
        $kpiCards[] = ['label' => __('Today Collection'), 'amount' => $todayCollection, 'value_class' => 'text-cyan-700', 'icon' => 'fa-money-bill-wave', 'icon_class' => 'border-cyan-200 bg-cyan-50 text-cyan-600'];
        $kpiCards[] = ['label' => __('Monthly Revenue'), 'amount' => $monthlyRevenue, 'value_class' => 'text-indigo-700', 'icon' => 'fa-chart-column', 'icon_class' => 'border-indigo-200 bg-indigo-50 text-indigo-600'];
        $kpiCards[] = ['label' => __('Outstanding Due'), 'amount' => $totalOutstandingDue, 'value_class' => 'text-rose-700', 'icon' => 'fa-triangle-exclamation', 'icon_class' => 'border-rose-200 bg-rose-50 text-rose-600'];
    }

    $healthCards = [];
    if ($canViewOnline) {
        $healthCards[] = ['label' => __('Online Sessions'), 'value' => number_format($onlineSessionsCount ?? 0), 'href' => route('tenant.customers.online'), 'icon' => 'fa-signal', 'link_class' => 'hover:border-emerald-300', 'icon_class' => 'text-emerald-600'];
    }
    if ($canViewRouters) {
        $healthCards[] = ['label' => __('Online Routers'), 'value' => $onlineRouters . ' / ' . $routerCount, 'href' => route('tenant.network.mikrotik'), 'icon' => 'fa-router', 'link_class' => 'hover:border-cyan-300', 'icon_class' => 'text-cyan-600'];
    }
    if ($canViewOlts) {
        $healthCards[] = ['label' => __('OLT Devices'), 'value' => number_format($oltCount), 'href' => route('tenant.network.olt'), 'icon' => 'fa-tower-broadcast', 'link_class' => 'hover:border-blue-300', 'icon_class' => 'text-blue-600'];
    }
    if ($canViewOnus) {
        $healthCards[] = ['label' => __('ONU / ONT'), 'value' => number_format($onuCount), 'href' => route('tenant.network.onu'), 'icon' => 'fa-server', 'link_class' => 'hover:border-purple-300', 'icon_class' => 'text-purple-600'];
    }
    if ($canViewResellers) {
        $healthCards[] = ['label' => __('Resellers'), 'value' => number_format($resellerCount ?? 0), 'href' => route('tenant.resellers.index'), 'icon' => 'fa-handshake', 'link_class' => 'hover:border-indigo-300', 'icon_class' => 'text-indigo-600'];
    }
    if ($canViewTickets) {
        $healthCards[] = ['label' => __('Open Tickets'), 'value' => number_format($openTicketsCount), 'href' => $ticketsDashUrl, 'icon' => 'fa-headset', 'link_class' => 'hover:border-amber-300', 'icon_class' => 'text-amber-600'];
    }
    if ($canViewWallet) {
        $healthCards[] = ['label' => __('Wallet Balance'), 'amount' => (float) $availableBalance, 'href' => route('tenant.resellers.recharge'), 'icon' => 'fa-wallet', 'link_class' => 'hover:border-purple-300', 'icon_class' => 'text-purple-600'];
    }

    $hasAnyDashboardModule = !empty($kpiCards) || !empty($healthCards) || $canViewSubscription || $canViewFieldJobs || $canViewInstallations;
@endphp

<div class="space-y-3" x-data="{ activeMenu: null }" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">
    {{-- Top header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex min-w-0 items-center gap-2">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-chart-line"></i>
            </div>
            <h1 class="truncate text-xs sm:text-sm font-bold text-slate-800 tracking-tight">{{ $dashUser?->role_badge['label'] ?? __('Dashboard') }}</h1>
        </div>
        @if($canViewCustomers || $canViewBilling)
            <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
                @if($canViewCustomers)
                    <a href="{{ $customersDashUrl }}" aria-label="{{ __('Customers') }}" class="h-[32px] sm:h-[34px] px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold border border-slate-200/80 transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <i class="fas fa-users text-blue-600 text-[10px]"></i>
                        <span>{{ __('Customers') }}</span>
                    </a>
                @endif
                @if($canViewBilling)
                    <a href="{{ $dueInvoicesDashUrl }}" aria-label="{{ __('Billing') }}" class="h-[32px] sm:h-[34px] px-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <i class="fas fa-file-invoice text-[10px]"></i>
                        <span>{{ __('Billing') }}</span>
                    </a>
                @endif
            </div>
        @endif
    </div>

    @if(!$hasAnyDashboardModule)
        <div class="bg-white rounded-md border border-slate-200 shadow-xs p-6 text-center space-y-2">
            <div class="w-10 h-10 rounded-full bg-amber-50 border border-amber-200 text-amber-600 mx-auto flex items-center justify-center">
                <i class="fas fa-shield-halved text-sm"></i>
            </div>
            <h2 class="text-sm font-bold text-slate-800">{{ __('Limited Workspace Access') }}</h2>
            <p class="text-xs text-slate-500 max-w-md mx-auto">
                {{ __('Your current role has no module permissions enabled. Please contact your Super Admin to assign permissions for your account.') }}
            </p>
        </div>
    @else
        {{-- KPI summary --}}
        @if(!empty($kpiCards))
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
                @foreach($kpiCards as $card)
                    <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
                        <div class="min-w-0 pr-1">
                            <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ $card['label'] }}</span>
                            @isset($card['amount'])
                                <span class="text-[13px] font-bold font-mono {{ $card['value_class'] }} leading-tight block truncate">@currency($card['amount'])</span>
                            @else
                                <span class="text-[13px] font-bold font-mono {{ $card['value_class'] }} leading-tight block truncate">{{ $card['value'] }}</span>
                            @endif
                        </div>
                        <div class="w-6 h-6 rounded-md text-[10px] border {{ $card['icon_class'] }} flex items-center justify-center flex-shrink-0">
                            <i class="fas {{ $card['icon'] }}"></i>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Operational health --}}
        @if(!empty($healthCards))
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach($healthCards as $health)
                    <a href="{{ $health['href'] }}" class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-xs flex items-center justify-between {{ $health['link_class'] }} transition">
                        <div class="min-w-0">
                            <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ $health['label'] }}</span>
                            @isset($health['amount'])
                                <span class="text-sm font-bold font-mono text-slate-800 block mt-0.5">@currency($health['amount'])</span>
                            @else
                                <span class="text-sm font-bold font-mono text-slate-800 block mt-0.5">{{ $health['value'] }}</span>
                            @endisset
                        </div>
                        <i class="fas {{ $health['icon'] }} {{ $health['icon_class'] }} text-sm"></i>
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Recent activity --}}
        @if($canViewCustomers || $canViewBilling)
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-3">
                @if($canViewCustomers)
                    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
                        <div class="px-3.5 py-2.5 border-b border-slate-100 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-users text-blue-600 text-xs"></i>
                                <h2 class="text-xs font-bold text-slate-800">{{ __('Recent Customers') }}</h2>
                            </div>
                            <a href="{{ $customersDashUrl }}" class="text-[10px] font-semibold text-blue-600 hover:underline">{{ __('View All') }}</a>
                        </div>
                        <div class="m-[3px] overflow-x-auto">
                            <table class="saas-table">
                                <thead>
                                    <tr>
                                        <th class="text-center">{{ __('Customer') }}</th>
                                        <th class="text-center">{{ __('Package') }}</th>
                                        <th class="text-center">{{ __('Status') }}</th>
                                        <th class="text-center">{{ __('Due') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentCustomers as $customer)
                                        <tr>
                                            <td class="text-left">{{ $customer->name ?? $customer->username ?? __('Unknown') }}</td>
                                            <td class="text-left">{{ $customer->package_display_name ?? __('Not Set') }}</td>
                                            <td class="text-center"><span class="px-1.5 py-0.5 rounded border text-[9px] font-semibold {{ $customer->status === 'active' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">{{ __($customer->status ?? 'Unknown') }}</span></td>
                                            <td class="text-right font-mono">@currency($customer->due_amount ?? 0)</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center py-6 text-slate-400">{{ __('No customers found.') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @if($canViewBilling)
                    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
                        <div class="px-3.5 py-2.5 border-b border-slate-100 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-money-bill-wave text-emerald-600 text-xs"></i>
                                <h2 class="text-xs font-bold text-slate-800">{{ __('Recent Collections') }}</h2>
                            </div>
                            <a href="{{ $collectionsDashUrl }}" class="text-[10px] font-semibold text-emerald-600 hover:underline">{{ __('View All') }}</a>
                        </div>
                        <div class="m-[3px] overflow-x-auto">
                            <table class="saas-table">
                                <thead>
                                    <tr>
                                        <th class="text-center">{{ __('Receipt') }}</th>
                                        <th class="text-center">{{ __('Customer') }}</th>
                                        <th class="text-center">{{ __('Date') }}</th>
                                        <th class="text-center">{{ __('Amount') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentPayments as $payment)
                                        <tr>
                                            <td class="text-center font-mono">{{ $payment->invoice_no ?? ('#' . $payment->id) }}</td>
                                            <td class="text-left">{{ $payment->customer?->name ?? __('Unknown') }}</td>
                                            <td class="text-center">{{ optional($payment->created_at)->format('d M Y') }}</td>
                                            <td class="text-right font-mono font-semibold text-emerald-700">@currency($payment->amount)</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center py-6 text-slate-400">{{ __('No collections found.') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Subscription and support status --}}
        @if($canViewSubscription || $canViewTickets || $canViewFieldJobs || $canViewInstallations)
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @if($canViewSubscription)
                    <div class="bg-white rounded-lg border border-slate-200 shadow-xs p-3">
                        <div class="flex items-center justify-between mb-2">
                            <h2 class="text-xs font-bold text-slate-800">{{ __('Subscription') }}</h2>
                            <i class="fas fa-calendar-check text-indigo-600 text-xs"></i>
                        </div>
                        <div class="flex items-end justify-between">
                            <span class="text-xl font-bold font-mono {{ ($daysRemaining !== null && $daysRemaining < 15) ? 'text-rose-600' : 'text-slate-800' }}">{{ $daysRemaining === null ? __('Lifetime') : max(0, $daysRemaining) }}</span>
                            @if($daysRemaining !== null)
                                <span class="text-[10px] text-slate-500">{{ __('days remaining') }}</span>
                            @endif
                        </div>
                    </div>
                @endif
                @if($canViewTickets)
                    <a href="{{ $ticketsDashUrl }}" class="bg-white rounded-lg border border-slate-200 shadow-xs p-3 hover:border-amber-300 transition">
                        <div class="flex items-center justify-between mb-2">
                            <h2 class="text-xs font-bold text-slate-800">{{ __('Support Queue') }}</h2>
                            <i class="fas fa-headset text-amber-600 text-xs"></i>
                        </div>
                        <span class="text-xl font-bold font-mono text-amber-700">{{ number_format($openTicketsCount) }}</span>
                        <span class="text-[10px] text-slate-500 block">{{ __('open tickets') }}</span>
                    </a>
                @endif
                @if($canViewFieldJobs)
                    <a href="{{ route('tenant.tickets.field-jobs') }}" class="bg-white rounded-lg border border-slate-200 shadow-xs p-3 hover:border-cyan-300 transition">
                        <div class="flex items-center justify-between mb-2">
                            <h2 class="text-xs font-bold text-slate-800">{{ __('Field Jobs') }}</h2>
                            <i class="fas fa-screwdriver-wrench text-cyan-600 text-xs"></i>
                        </div>
                        <span class="text-xl font-bold font-mono text-cyan-700">{{ number_format($pendingFieldJobsCount) }}</span>
                        <span class="text-[10px] text-slate-500 block">{{ __('pending jobs') }}</span>
                    </a>
                @endif
                @if($canViewInstallations)
                    <a href="{{ route('tenant.tickets.installations') }}" class="bg-white rounded-lg border border-slate-200 shadow-xs p-3 hover:border-emerald-300 transition">
                        <div class="flex items-center justify-between mb-2">
                            <h2 class="text-xs font-bold text-slate-800">{{ __('Installations') }}</h2>
                            <i class="fas fa-plug text-emerald-600 text-xs"></i>
                        </div>
                        <span class="text-xl font-bold font-mono text-emerald-700">{{ number_format($pendingInstallationsCount ?? 0) }}</span>
                        <span class="text-[10px] text-slate-500 block">{{ __('pending installations') }}</span>
                    </a>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection
