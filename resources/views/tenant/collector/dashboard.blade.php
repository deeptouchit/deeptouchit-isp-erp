@extends('tenant.layouts.app')

@section('title', __('Dashboard') . ' - ' . ($tenant->company_name ?? $tenant->name ?? __('ISP Portal')))

@section('content')
@php
    $authUser = $authUser ?? auth()->user();
    $isResellerCollector = $isResellerCollector ?? ($authUser && method_exists($authUser, 'isResellerCollector') && $authUser->isResellerCollector());
    $canCollect = $authUser && ($authUser->hasPermission('billing.collect') || $authUser->hasPermission('billing.collect_access'));
    $canCashHandover = $authUser && ($authUser->hasPermission('billing.cash_handover') || $authUser->hasPermission('billing.cash_handover_access') || $authUser->hasPermission('billing.cash_handover_create'));
    $canViewPayments = $authUser && ($authUser->hasPermission('billing.payments_view') || $authUser->hasPermission('billing.invoices') || $authUser->hasPermission('billing.collect_access'));
    $canViewCustomers = $authUser && ($authUser->hasPermission('customers.view') || $authUser->hasPermission('customers.access'));

    $collectHomeUrl = $isResellerCollector
        ? route('tenant.customers.index', ['status' => 'due'])
        : route('tenant.collector.collect-index', ['return_to' => 'dashboard']);
    $dueListUrl = $isResellerCollector
        ? route('tenant.customers.index', ['status' => 'due'])
        : route('tenant.collector.due-customers');
    $headerButtonsCount = ($canCollect ? 1 : 0) + ($canCashHandover ? 1 : 0);
    $headerGridCols = $headerButtonsCount >= 2 ? 'grid-cols-2' : 'grid-cols-1';
@endphp

<div class="space-y-3">
    {{-- 1. TOP HEADER BAR (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-md border border-slate-200 bg-white p-[5px] sm:p-3 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-md bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-xs flex-shrink-0">
                <i class="fas fa-hand-holding-dollar" aria-hidden="true"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate whitespace-nowrap">{{ __('Dashboard') }}</h1>
        </div>

        @if($headerButtonsCount > 0)
            <div class="grid {{ $headerGridCols }} sm:flex sm:items-center gap-1.5 sm:gap-2">
                @if($canCollect)
                    <a href="{{ $collectHomeUrl }}"
                       class="h-[32px] sm:h-[34px] px-2.5 sm:px-3.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-xs font-semibold text-white inline-flex items-center justify-center gap-1.5 whitespace-nowrap shadow-2xs transition cursor-pointer">
                        <i class="fas fa-cash-register text-[11px]" aria-hidden="true"></i>
                        <span class="truncate">{{ $isResellerCollector ? __('Due Customers') : __('Collect Bill') }}</span>
                    </a>
                @endif

                @if($canCashHandover)
                    <a href="{{ route('tenant.finance.cash-handover') }}"
                       class="h-[32px] sm:h-[34px] px-2.5 sm:px-3.5 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition cursor-pointer">
                        <i class="fas fa-vault text-cyan-600 text-[11px]" aria-hidden="true"></i>
                        <span class="truncate">{{ __('Cash Handover') }}</span>
                    </a>
                @endif
            </div>
        @endif
    </div>

    {{-- 2. GLOBAL KPI STRIP (Strictly 6 Cards) --}}
    @include('tenant.collector.kpis', ['cards' => [
        ['Assigned Customers', 'customers', 'fa-users', false],
        ['Due Customers', 'due', 'fa-user-clock', false],
        ['Online Customers', 'online', 'fa-wifi', false],
        ['Today Collection', 'today', 'fa-coins', true],
        ['Cash to Hand Over', 'cash', 'fa-money-bill-wave', true],
        ['Pending Handovers', 'handovers', 'fa-vault', false],
    ]])

    {{-- 3. COLLECTOR WORKBENCH GRID --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        {{-- Left Column: Priority Due Customers Table --}}
        <section class="lg:col-span-2 bg-white rounded-md border border-slate-200 shadow-2xs overflow-hidden flex flex-col">
            <div class="px-3 py-2 flex items-center justify-between border-b border-slate-100 gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <i class="fas fa-user-clock text-rose-600 text-xs flex-shrink-0" aria-hidden="true"></i>
                    <h2 class="text-xs font-bold text-slate-800 truncate whitespace-nowrap">{{ __('Due Customers') }}</h2>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap">
                        @currency($stats['total_due_amount'] ?? 0)
                    </span>
                </div>
                <a href="{{ $dueListUrl }}" class="text-[11px] font-semibold text-cyan-700 hover:underline whitespace-nowrap flex-shrink-0">
                    {{ __('View All') }}
                </a>
            </div>

            <div class="m-[3px] overflow-x-auto">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="text-center no-sort">#</th>
                            <th class="text-center">{{ __('Customer') }}</th>
                            <th class="text-center">{{ __('Username') }}</th>
                            <th class="text-center">{{ __('Mobile') }}</th>
                            <th class="text-center">{{ __('Package') }}</th>
                            <th class="text-center">{{ __('Due Amount') }}</th>
                            <th class="text-center no-sort">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customers ?? [] as $idx => $cust)
                            @php
                                $collectTargetUrl = $isResellerCollector
                                    ? route('tenant.customers.show', $cust->id)
                                    : route('tenant.collector.collect-page', ['customer' => $cust->id, 'return_to' => 'dashboard']);
                            @endphp
                            <tr>
                                <td class="text-center font-mono text-slate-500 whitespace-nowrap">{{ $idx + 1 }}</td>
                                <td class="text-left font-semibold text-slate-900 whitespace-nowrap">{{ $cust->name }}</td>
                                <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ $cust->username ?: ($cust->customer_id ?: '—') }}</td>
                                <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ $cust->phone ?: '—' }}</td>
                                <td class="text-left text-slate-700 whitespace-nowrap">{{ $cust->package?->name ?: ($cust->package_name ?: '—') }}</td>
                                <td class="text-right font-mono font-bold text-rose-600 whitespace-nowrap">@currency($cust->due_amount)</td>
                                <td class="text-center whitespace-nowrap">
                                    @if($canCollect)
                                        <a href="{{ $collectTargetUrl }}"
                                           class="px-2.5 py-1 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-[11px] font-semibold whitespace-nowrap inline-flex items-center gap-1 transition">
                                            <i class="fas fa-hand-holding-dollar text-[10px]" aria-hidden="true"></i>
                                            <span>{{ __('Collect') }}</span>
                                        </a>
                                    @else
                                        <span class="text-slate-400 text-[11px]">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-6 text-slate-400 text-xs">{{ __('No due customers assigned.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Right Column: Collection Summary + Quick Actions + Recent Receipts --}}
        <div class="space-y-3">
            {{-- Collection Summary & Quick Actions --}}
            <section class="bg-white rounded-md border border-slate-200 shadow-2xs p-3 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <i class="fas fa-chart-pie text-emerald-600 text-xs flex-shrink-0" aria-hidden="true"></i>
                        <h2 class="text-xs font-bold text-slate-800 truncate whitespace-nowrap">{{ __('Collection Summary') }}</h2>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
                        {{ __('Today Receipts') }}: {{ number_format($stats['receipts'] ?? 0) }}
                    </span>
                </div>

                <div class="space-y-1.5 text-xs">
                    <div class="p-2 rounded-md bg-emerald-50/70 border border-emerald-100 flex items-center justify-between">
                        <span class="text-slate-700 font-medium">{{ __('Today Collection') }}</span>
                        <span class="font-bold font-mono text-emerald-700">@currency($stats['today'] ?? 0)</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">{{ __('This Month Collections') }}</span>
                        <span class="font-bold font-mono text-slate-800">@currency($stats['this_month'] ?? 0)</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">{{ __('Cash to Hand Over') }}</span>
                        <span class="font-bold font-mono text-amber-700">@currency($stats['cash'] ?? 0)</span>
                    </div>
                    <div class="flex items-center justify-between py-1">
                        <span class="text-slate-500">{{ __('Active Customers') }}</span>
                        <span class="font-bold font-mono text-slate-800">{{ number_format($stats['active_customers'] ?? 0) }}</span>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100 grid grid-cols-2 gap-2">
                    @if($canCollect)
                        <a href="{{ $collectHomeUrl }}"
                           class="rounded-md border border-slate-200 bg-slate-50 hover:border-cyan-300 hover:text-cyan-700 p-2 text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5 whitespace-nowrap transition">
                            <i class="fas fa-cash-register text-cyan-600 text-[11px]" aria-hidden="true"></i>
                            <span class="truncate">{{ __('Collect Bill') }}</span>
                        </a>
                        <a href="{{ $dueListUrl }}"
                           class="rounded-md border border-slate-200 bg-slate-50 hover:border-cyan-300 hover:text-cyan-700 p-2 text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5 whitespace-nowrap transition">
                            <i class="fas fa-user-clock text-rose-600 text-[11px]" aria-hidden="true"></i>
                            <span class="truncate">{{ __('Due Customers') }}</span>
                        </a>
                    @elseif($canViewCustomers)
                        <a href="{{ route('tenant.customers.index') }}"
                           class="rounded-md border border-slate-200 bg-slate-50 hover:border-cyan-300 hover:text-cyan-700 p-2 text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5 whitespace-nowrap transition">
                            <i class="fas fa-users text-cyan-600 text-[11px]" aria-hidden="true"></i>
                            <span class="truncate">{{ __('Customers') }}</span>
                        </a>
                    @endif

                    @if($canViewPayments)
                        <a href="{{ route('tenant.finance.payments') }}"
                           class="rounded-md border border-slate-200 bg-slate-50 hover:border-cyan-300 hover:text-cyan-700 p-2 text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5 whitespace-nowrap transition">
                            <i class="fas fa-receipt text-cyan-600 text-[11px]" aria-hidden="true"></i>
                            <span class="truncate">{{ __('Payment Receipts') }}</span>
                        </a>
                    @endif

                    @if($canCashHandover)
                        <a href="{{ route('tenant.finance.cash-handover') }}"
                           class="rounded-md border border-slate-200 bg-slate-50 hover:border-cyan-300 hover:text-cyan-700 p-2 text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5 whitespace-nowrap transition">
                            <i class="fas fa-vault text-amber-600 text-[11px]" aria-hidden="true"></i>
                            <span class="truncate">{{ __('Cash Handover') }}</span>
                        </a>
                    @endif
                </div>
            </section>

            {{-- Recent Collections Card --}}
            <section class="bg-white rounded-md border border-slate-200 shadow-2xs overflow-hidden">
                <div class="px-3 py-2 flex items-center justify-between border-b border-slate-100 gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <i class="fas fa-receipt text-cyan-600 text-xs flex-shrink-0" aria-hidden="true"></i>
                        <h2 class="text-xs font-bold text-slate-800 truncate whitespace-nowrap">{{ __('Recent Collections') }}</h2>
                    </div>
                    @if($canViewPayments)
                        <a href="{{ route('tenant.finance.payments') }}" class="text-[11px] font-semibold text-cyan-700 hover:underline whitespace-nowrap flex-shrink-0">
                            {{ __('View All') }}
                        </a>
                    @endif
                </div>

                <div class="m-[3px] overflow-x-auto">
                    <table class="saas-table">
                        <thead>
                            <tr>
                                <th class="text-center">{{ __('Customer') }}</th>
                                <th class="text-center">{{ __('Date') }}</th>
                                <th class="text-center">{{ __('Amount') }}</th>
                                <th class="text-center no-sort">{{ __('Receipt') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentPayments ?? [] as $payment)
                                @php
                                    $receiptUrl = $isResellerCollector
                                        ? route('tenant.customers.payments.receipt', $payment->id)
                                        : route('tenant.collector.receipt', $payment->id);
                                @endphp
                                <tr>
                                    <td class="text-left font-medium text-slate-800 whitespace-nowrap">
                                        {{ $payment->customer?->name ?: ($payment->customer?->username ?: ('#' . $payment->customer_id)) }}
                                    </td>
                                    <td class="text-center font-mono text-slate-500 whitespace-nowrap">
                                        {{ ($payment->paid_at ?? $payment->created_at)?->format('d M, h:i A') ?? '—' }}
                                    </td>
                                    <td class="text-right font-mono font-bold text-emerald-700 whitespace-nowrap">
                                        @currency($payment->amount)
                                    </td>
                                    <td class="text-center whitespace-nowrap">
                                        <a href="{{ $receiptUrl }}"
                                           target="_blank"
                                           class="text-[11px] text-cyan-700 font-semibold hover:underline inline-flex items-center gap-1">
                                            <i class="fas fa-print text-[10px]" aria-hidden="true"></i>
                                            <span>{{ __('Receipt') }}</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-slate-400 text-xs">{{ __('No collections yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
