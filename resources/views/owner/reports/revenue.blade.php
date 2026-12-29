@extends('owner.layouts.app')

@section('page-title', 'Revenue Report')

@push('styles')
<style>
    @media print {
        aside, header, .owner-filter-toolbar, .revenue-no-print, #revenueActionDrawer, .owner-table-pagination {
            display: none !important;
        }
        main {
            padding: 0 !important;
            margin: 0 !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $revenueMoreCount = (request()->filled('tenant_id') ? 1 : 0)
        + (request()->filled('payment_method') ? 1 : 0)
        + (request()->filled('start_date') ? 1 : 0)
        + (request()->filled('end_date') ? 1 : 0);
@endphp
<div class="space-y-2.5"
     @scroll.window="closeRevenueMenu()"
     @resize.window="closeRevenueMenu()"
     @keydown.escape.window="closeRevenueMenu()"
     x-data="ownerRevenueReport()">

    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white border border-slate-200/90 rounded-md shadow-xs p-[5px] sm:px-3.5 sm:py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-chart-line text-xs" aria-hidden="true"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('Revenue Report') }}</h1>
        </div>
        <div class="revenue-no-print grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('owner.reports.revenue.export', request()->query()) }}"
               class="h-[32px] px-2.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-file-csv text-[10px]" aria-hidden="true"></i>
                <span>{{ __('Export CSV') }}</span>
            </a>
            <button type="button" onclick="window.print()"
                    class="h-[32px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/80 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition cursor-pointer">
                <i class="fas fa-print text-[10px]" aria-hidden="true"></i>
                <span>{{ __('Print') }}</span>
            </button>
        </div>
    </div>

    {{-- Global KPI Cards (AGENTS.md §4) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Period Income" :value="currency($totalCollectedIncome)" icon="fa-coins" theme="emerald" :meta="number_format($totalInvoicesCount) . ' records'" />
        <x-owner.kpi-card title="Current MRR" :value="currency($currentMrr)" icon="fa-arrow-trend-up" theme="blue" meta="Active subscriptions" />
        <x-owner.kpi-card title="Lifetime Income" :value="currency($lifetimeIncome)" icon="fa-vault" theme="purple" meta="Total collected" />
        <x-owner.kpi-card title="Period Due" :value="currency($totalOutstandingDue)" icon="fa-clock" theme="rose" meta="Selected period" />
        <x-owner.kpi-card title="Lifetime Due" :value="currency($lifetimeOutstanding)" icon="fa-file-invoice-dollar" theme="amber" meta="All unpaid & partial" />
        <x-owner.kpi-card title="Discount Given" :value="currency($totalDiscountGiven)" icon="fa-tag" theme="slate" meta="Selected period" />
    </div>

    {{-- 2-Tier Filter Toolbar (AGENTS.md §5) --}}
    <x-owner.filter-toolbar
        action="{{ route('owner.revenue-report.index') }}"
        reset-url="{{ route('owner.revenue-report.index') }}"
        form-id="owner-revenue-filter"
        :show-more-open="$revenueMoreCount > 0 || $preset === 'custom'"
        :active-more-count="$revenueMoreCount"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[160px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'" aria-hidden="true"></i>
                <label for="revenue-search" class="sr-only">Search revenue records</label>
                <input id="revenue-search" type="text" name="search" x-model="searchQuery" value="{{ request('search') }}"
                       placeholder="Invoice #, trx ID, tenant..."
                       class="w-full h-[34px] pl-8 pr-7 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 focus:outline-hidden">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fas fa-times text-[10px]" aria-hidden="true"></i></button>
            </div>
            <select name="date_preset" aria-label="Time period" class="h-[34px] w-full md:w-36 px-2.5 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 focus:outline-hidden">
                <option value="today" @selected($preset === 'today')>Today</option>
                <option value="yesterday" @selected($preset === 'yesterday')>Yesterday</option>
                <option value="this_week" @selected($preset === 'this_week')>This Week</option>
                <option value="this_month" @selected($preset === 'this_month')>This Month</option>
                <option value="last_month" @selected($preset === 'last_month')>Last Month</option>
                <option value="this_year" @selected($preset === 'this_year')>This Year</option>
                <option value="all_time" @selected($preset === 'all_time')>All Time</option>
                <option value="custom" @selected($preset === 'custom')>Custom Range</option>
            </select>
            <select name="status" aria-label="Invoice status" class="h-[34px] w-full md:w-36 px-2.5 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 focus:outline-hidden">
                <option value="all" @selected($status === 'all')>All Statuses</option>
                <option value="paid" @selected($status === 'paid')>Paid</option>
                <option value="partially_paid" @selected($status === 'partially_paid')>Partially Paid</option>
                <option value="unpaid" @selected($status === 'unpaid')>Unpaid</option>
                <option value="overdue" @selected($status === 'overdue')>Overdue</option>
                <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
            </select>
            <select name="per_page" aria-label="Records per page" class="h-[34px] w-full md:w-28 px-2.5 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 focus:outline-hidden">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 20) === $size)>{{ $size }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <select name="tenant_id" aria-label="ISP tenant" class="h-[34px] w-full md:w-48 px-2.5 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 focus:outline-hidden">
                <option value="">All ISP Tenants</option>
                @foreach($tenantsList as $t)
                    <option value="{{ $t->id }}" @selected((string) $tenantId === (string) $t->id)>{{ $t->company_name ?: $t->name }}</option>
                @endforeach
            </select>
            <select name="payment_method" aria-label="Payment method" class="h-[34px] w-full md:w-40 px-2.5 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 focus:outline-hidden">
                <option value="">All Methods</option>
                <option value="bkash" @selected($method === 'bkash')>bKash</option>
                <option value="nagad" @selected($method === 'nagad')>Nagad</option>
                <option value="rocket" @selected($method === 'rocket')>Rocket</option>
                <option value="bank" @selected($method === 'bank')>Bank Transfer</option>
                <option value="card" @selected($method === 'card')>Card</option>
                <option value="cash" @selected($method === 'cash')>Cash / Manual</option>
            </select>
            <input type="date" name="start_date" aria-label="From date" value="{{ request('start_date', $from ? $from->format('Y-m-d') : '') }}"
                   class="h-[34px] w-full md:w-36 px-2 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 focus:outline-hidden">
            <input type="date" name="end_date" aria-label="To date" value="{{ request('end_date', $to ? $to->format('Y-m-d') : '') }}"
                   class="h-[34px] w-full md:w-36 px-2 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 focus:outline-hidden">
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- Analytics Strip: Trend (6) + Methods (3) + Plans (3) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-stretch">
        <div class="lg:col-span-6 bg-white rounded-md border border-slate-200/90 p-3 shadow-2xs flex flex-col">
            <div class="flex items-center justify-between border-b border-slate-100 pb-1.5 mb-2">
                <h2 class="font-semibold text-slate-800 text-xs">{{ __('Income Trend') }}</h2>
                <span class="text-[10px] text-slate-400 font-mono">{{ $currencyCode }}</span>
            </div>
            <div class="h-44 w-full relative">
                <canvas id="incomeTrendChart"></canvas>
            </div>
        </div>

        <div class="lg:col-span-3 bg-white rounded-md border border-slate-200/90 p-3 shadow-2xs flex flex-col">
            <div class="flex items-center justify-between border-b border-slate-100 pb-1.5 mb-2">
                <h2 class="font-semibold text-slate-800 text-xs">{{ __('Payment Methods') }}</h2>
                <span class="text-[10px] text-slate-400 font-mono">{{ $methodBreakdown->count() }}</span>
            </div>
            <div class="space-y-1.5 flex-1">
                @forelse($methodBreakdown as $mb)
                    @php $pct = $totalCollectedIncome > 0 ? round(($mb->total / $totalCollectedIncome) * 100) : 0; @endphp
                    <div class="px-2 py-1.5 rounded-md bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-2 text-[11px]">
                        <span class="font-semibold text-slate-700 uppercase truncate">{{ $mb->payment_method ?: 'Manual' }}</span>
                        <span class="font-mono font-semibold text-slate-900 whitespace-nowrap">@currency($mb->total) <span class="text-slate-400 text-[10px]">({{ $pct }}%)</span></span>
                    </div>
                @empty
                    <div class="py-6 text-center text-slate-400 text-xs">{{ __('No payment data.') }}</div>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-3 bg-white rounded-md border border-slate-200/90 p-3 shadow-2xs flex flex-col">
            <div class="flex items-center justify-between border-b border-slate-100 pb-1.5 mb-2">
                <h2 class="font-semibold text-slate-800 text-xs">{{ __('Plan Revenue') }}</h2>
                <a href="{{ route('owner.subscriptions.index') }}" class="text-[10px] font-semibold text-cyan-600 hover:underline revenue-no-print">{{ __('Subscriptions') }}</a>
            </div>
            <div class="space-y-1.5 flex-1">
                @forelse($planBreakdown as $pb)
                    @php $pct = $totalCollectedIncome > 0 ? round(($pb->total / $totalCollectedIncome) * 100) : 0; @endphp
                    <div class="px-2 py-1.5 rounded-md bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-2 text-[11px]">
                        <span class="font-semibold text-slate-700 truncate">{{ $pb->plan?->name ?? 'Standard' }}</span>
                        <span class="font-mono font-semibold text-slate-900 whitespace-nowrap">@currency($pb->total) <span class="text-slate-400 text-[10px]">({{ $pct }}%)</span></span>
                    </div>
                @empty
                    <div class="py-6 text-center text-slate-400 text-xs">{{ __('No plan data.') }}</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Revenue Ledger Table (Single table-shell, single-line nowrap, AGENTS.md §6) --}}
    <x-owner.table-shell
        :has-rows="$invoices->isNotEmpty()"
        empty-title="No revenue records found"
        empty-message="No invoices match the selected filters."
        empty-icon="fa-chart-line"
    >
        <x-slot:head>
            <tr>
                <th class="text-center">Invoice #</th>
                <th class="text-center">Date</th>
                <th class="text-center">ISP Tenant</th>
                <th class="text-center">Plan</th>
                <th class="text-center">Method</th>
                <th class="text-center">Trx ID</th>
                <th class="text-center">Amount</th>
                <th class="text-center">Paid</th>
                <th class="text-center no-sort">Status</th>
                <th class="text-center no-sort revenue-no-print w-12">Action</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($invoices as $row)
                @php
                    $paidVal = (float) ($row->paid_amount > 0 ? $row->paid_amount : ($row->status === 'paid' ? $row->amount : 0));
                    $isOverdue = $row->status === 'overdue' || ($row->status === 'unpaid' && $row->due_date && $row->due_date->isPast());
                    $menuPayload = [
                        'id' => $row->id,
                        'show_url' => route('owner.invoices.show', $row),
                        'print_url' => route('owner.invoices.print', $row),
                    ];
                @endphp
                <tr class="whitespace-nowrap hover:bg-slate-50/70 transition">
                    <td class="text-center font-mono font-semibold text-cyan-700">
                        <a href="{{ route('owner.invoices.show', $row) }}" class="hover:underline">{{ $row->invoice_no ?? '#INV-' . $row->id }}</a>
                    </td>
                    <td class="text-center font-mono text-[11px] text-slate-600">{{ $row->created_at?->format('d-m-Y H:i') ?? '—' }}</td>
                    <td class="text-left font-medium text-slate-800">{{ $row->tenant?->company_name ?: $row->tenant?->name ?: 'Deleted Tenant' }}</td>
                    <td class="text-center">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">{{ $row->plan?->name ?? 'Standard' }}</span>
                    </td>
                    <td class="text-center text-[11px] font-semibold uppercase text-slate-700">{{ $row->payment_method ?: 'Manual' }}</td>
                    <td class="text-center font-mono text-[11px] text-slate-600">{{ $row->trx_id ?: '—' }}</td>
                    <td class="text-right font-mono font-semibold text-slate-800">@currency($row->amount)</td>
                    <td class="text-right font-mono font-semibold text-emerald-700">@currency($paidVal)</td>
                    <td class="text-center">
                        @if($row->status === 'paid')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Paid</span>
                        @elseif($row->status === 'partially_paid')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">Partial</span>
                        @elseif($row->status === 'cancelled')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">Cancelled</span>
                        @elseif($isOverdue)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">Overdue</span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">Unpaid</span>
                        @endif
                    </td>
                    <td class="text-center revenue-no-print">
                        <button type="button"
                                aria-label="Invoice actions"
                                @click.stop="toggleRevenueMenu({{ \Illuminate\Support\Js::from($menuPayload) }}, $event)"
                                class="w-7 h-7 inline-flex items-center justify-center rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200 transition cursor-pointer">
                            <i class="fas fa-ellipsis-vertical text-[11px]" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>
        <x-slot:pagination>
            @if($invoices->hasPages() || $invoices->total() > 0)
                {{ $invoices->links() }}
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>

    {{-- Global Floating 3-Dot Action Drawer --}}
    <div id="revenueActionDrawer"
         x-show="activeMenu"
         x-cloak
         @click.outside="closeRevenueMenu()"
         class="fixed z-50 w-40 bg-white border border-slate-200 rounded-md shadow-xl p-1 text-left text-xs"
         :style="{ top: menuPos.top, bottom: menuPos.bottom, right: menuPos.right }">
        <a :href="activeMenu ? activeMenu.show_url : '#'"
           class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md font-semibold text-cyan-700 hover:bg-cyan-50">
            <i class="fas fa-file-invoice w-3.5 text-center text-[11px]" aria-hidden="true"></i>
            <span>{{ __('View Invoice') }}</span>
        </a>
        <a :href="activeMenu ? activeMenu.print_url : '#'" target="_blank" rel="noopener"
           class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md font-semibold text-slate-700 hover:bg-slate-100">
            <i class="fas fa-print w-3.5 text-center text-[11px]" aria-hidden="true"></i>
            <span>{{ __('Print Invoice') }}</span>
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
function ownerRevenueReport() {
    return {
        activeMenu: null,
        menuPos: { top: '0px', right: '0px', bottom: 'auto' },
        closeRevenueMenu() {
            this.activeMenu = null;
        },
        toggleRevenueMenu(item, event) {
            if (this.activeMenu && this.activeMenu.id === item.id) {
                this.activeMenu = null;
                return;
            }
            this.activeMenu = item;
            const rect = event.currentTarget.getBoundingClientRect();
            const menuHeight = 84;
            const right = Math.max(10, window.innerWidth - rect.right);
            if (rect.bottom + menuHeight > window.innerHeight) {
                this.menuPos = { top: 'auto', bottom: `${Math.max(10, window.innerHeight - rect.top + 2)}px`, right: `${right}px` };
            } else {
                this.menuPos = { top: `${Math.round(rect.bottom) + 2}px`, bottom: 'auto', right: `${right}px` };
            }
        }
    };
}

document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('incomeTrendChart');
    if (!canvas || typeof Chart === 'undefined') return;

    const labels = @json($chartLabels);
    const data = @json($chartData);
    const currencySymbol = @json($currencySymbol);
    const currencyCode = @json($currencyCode);

    new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Income (' + currencyCode + ')',
                data: data,
                backgroundColor: '#0891b2',
                borderRadius: 3,
                barPercentage: 0.6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0f172a',
                    titleFont: { size: 10, weight: 'bold' },
                    bodyFont: { size: 10 },
                    padding: 6,
                    cornerRadius: 4,
                    callbacks: {
                        label: (context) => currencySymbol + ' ' + Number(context.raw || 0).toLocaleString()
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 9 }, color: '#64748b' }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        font: { size: 9 },
                        color: '#64748b',
                        callback: (value) => currencySymbol + ' ' + Number(value || 0).toLocaleString()
                    }
                }
            }
        }
    });
});
</script>
@endpush
