@extends('owner.layouts.app')

@section('page-title', 'Revenue & Income Report')

@section('content')
<div class="space-y-3 max-w-7xl mx-auto">
    
    <!-- Page-specific report actions; page title is provided by the global Owner header. -->
    <div class="flex justify-end items-center gap-1.5 flex-wrap">
            <a href="{{ route('owner.reports.revenue.export', request()->query()) }}" 
               class="px-2.5 py-1 rounded bg-slate-50 hover:bg-slate-100 text-slate-700 text-[10.5px] font-semibold border border-slate-200 transition flex items-center gap-1 shadow-2xs">
                <i class="fas fa-file-csv text-emerald-600 text-[10px]"></i>
                <span>Export CSV</span>
            </a>
            <button type="button" onclick="window.print()" 
                    class="px-2.5 py-1 rounded bg-slate-50 hover:bg-slate-100 text-slate-700 text-[10.5px] font-semibold border border-slate-200 transition flex items-center gap-1 shadow-2xs">
                <i class="fas fa-print text-slate-500 text-[10px]"></i>
                <span>Print Statement</span>
            </button>
    </div>

    <!-- Global KPI Cards -->
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Period Income" :value="currency($totalCollectedIncome)" icon="fa-coins" theme="emerald" :meta="$totalInvoicesCount . ' Invoices Processed'" />
        <x-owner.kpi-card title="Current MRR" :value="currency($currentMrr)" icon="fa-arrow-trend-up" theme="blue" meta="Monthly Subscription Run" />
        <x-owner.kpi-card title="Lifetime Collected" :value="currency($lifetimeIncome)" icon="fa-vault" theme="purple" meta="Gross Platform Income" />
        <x-owner.kpi-card title="Outstanding Due" :value="currency($totalOutstandingDue)" icon="fa-clock" theme="rose" meta="Unpaid & Overdue" />
        <x-owner.kpi-card title="Invoices Processed" :value="number_format($totalInvoicesCount)" icon="fa-file-invoice" theme="slate" meta="Selected period" />
        <x-owner.kpi-card title="Discount Given" :value="currency($totalDiscountGiven)" icon="fa-tag" theme="amber" meta="Selected period" />
    </div>

    <!-- Filter Control Bar -->
    <x-owner.filter-toolbar action="{{ route('owner.reports.revenue') }}" reset-url="{{ route('owner.reports.revenue') }}" form-id="owner-revenue-filter" :show-more-open="request()->filled('start_date') || request()->filled('end_date') || request()->filled('status')" :active-more-count="(request()->filled('start_date') ? 1 : 0) + (request()->filled('end_date') ? 1 : 0) + (request()->filled('status') ? 1 : 0)" :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="text" name="search" x-model="searchQuery" value="{{ request('search') }}" placeholder="Search invoice, tenant or transaction..." class="w-full h-[34px] pl-8 pr-7 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600"><i class="fas fa-times text-[10px]"></i></button>
            </div>
            <select name="per_page" aria-label="Revenue records per page" class="h-[34px] w-full md:w-28 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" @selected(request('per_page', 20) == $size)>{{ $size }} / page</option>
                @endforeach
            </select>
            <select name="date_preset" aria-label="Time period" class="h-[34px] w-full md:w-32 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                        <option value="today" {{ $preset === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="yesterday" {{ $preset === 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                        <option value="this_week" {{ $preset === 'this_week' ? 'selected' : '' }}>This Week</option>
                        <option value="this_month" {{ $preset === 'this_month' ? 'selected' : '' }}>This Month</option>
                        <option value="last_month" {{ $preset === 'last_month' ? 'selected' : '' }}>Last Month</option>
                        <option value="this_year" {{ $preset === 'this_year' ? 'selected' : '' }}>This Year</option>
                        <option value="all_time" {{ $preset === 'all_time' ? 'selected' : '' }}>All Time</option>
            </select>
            <select name="tenant_id" aria-label="ISP tenant" class="h-[34px] w-full md:w-36 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                        <option value="">All Tenants</option>
                        @foreach($tenantsList as $t)
                            <option value="{{ $t->id }}" {{ $tenantId == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                        @endforeach
            </select>
             <select name="reseller_id" aria-label="Reseller" class="h-[34px] w-full md:w-36 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                         <option value="">All Resellers</option>
                         @foreach($resellersList as $reseller)
                             <option value="{{ $reseller->id }}" {{ request('reseller_id') == $reseller->id ? 'selected' : '' }}>{{ $reseller->name }}</option>
                         @endforeach
             </select>
            <select name="payment_method" aria-label="Payment channel" class="h-[34px] w-full md:w-32 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                        <option value="">All Methods</option>
                        <option value="bkash" {{ $method === 'bkash' ? 'selected' : '' }}>bKash Online</option>
                        <option value="nagad" {{ $method === 'nagad' ? 'selected' : '' }}>Nagad Online</option>
                        <option value="rocket" {{ $method === 'rocket' ? 'selected' : '' }}>Rocket Online</option>
                        <option value="bank" {{ $method === 'bank' ? 'selected' : '' }}>Bank Transfer</option>
                        <option value="cash" {{ $method === 'cash' ? 'selected' : '' }}>Cash / Manual</option>
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <select name="status" aria-label="Payment status" class="h-[34px] w-full md:w-32 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Paid Only</option>
                <option value="unpaid" {{ $status === 'unpaid' ? 'selected' : '' }}>Unpaid / Due</option>
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Statuses</option>
            </select>
            <div>
                <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">From Date</label>
                <input type="date" name="start_date" value="{{ request('start_date', $from ? $from->format('Y-m-d') : '') }}" class="h-[34px] text-[11px] rounded-sm border border-slate-200 bg-white px-2 text-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">To Date</label>
                <input type="date" name="end_date" value="{{ request('end_date', $to ? $to->format('Y-m-d') : '') }}" class="h-[34px] text-[11px] rounded-sm border border-slate-200 bg-white px-2 text-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    <!-- Analytics Chart & Channel Breakdown (2-cols) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-stretch">
        
        <!-- Revenue Trend Chart (8 cols) -->
        <div class="lg:col-span-8 bg-white rounded-lg border border-slate-200/90 p-3 shadow-2xs flex flex-col justify-between">
            <div class="flex items-center justify-between border-b border-slate-100 pb-1.5 mb-2">
                <h3 class="font-bold text-slate-900 text-xs tracking-tight">Income Collection Trend</h3>
                <span class="text-[10px] text-slate-400 font-mono">Real-time Income Graph</span>
            </div>

            <div class="h-40 w-full relative">
                <canvas id="incomeTrendChart"></canvas>
            </div>
        </div>

        <!-- Breakdown by Payment Channels & Top Tenants (4 cols) -->
        <div class="lg:col-span-4 bg-white rounded-lg border border-slate-200/90 p-3 shadow-2xs flex flex-col justify-between space-y-2">
            <div class="border-b border-slate-100 pb-1.5">
                <h3 class="font-bold text-slate-900 text-xs tracking-tight">Payment Gateways Share</h3>
            </div>

            <div class="space-y-1.5">
                @forelse ($methodBreakdown as $mb)
                    @php
                        $percentage = $totalCollectedIncome > 0 ? round(($mb->total / $totalCollectedIncome) * 100) : 0;
                    @endphp
                    <div class="p-1.5 px-2 rounded-md bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-credit-card text-emerald-600 text-[10px]"></i>
                            <span class="font-semibold text-slate-800 text-[11px] uppercase">{{ $mb->payment_method ?: 'Manual' }}</span>
                        </div>
                        <div class="text-right font-mono">
                            <span class="font-bold text-slate-900 text-[11px]">@currency($mb->total)</span>
                            <span class="text-[9.5px] text-slate-400 block leading-none">({{ $percentage }}%)</span>
                        </div>
                    </div>
                @empty
                    <div class="py-3 text-center text-slate-400 text-xs">
                        No payment channel data for selected period.
                    </div>
                @endforelse
            </div>

            <div class="pt-1.5 border-t border-slate-100 flex items-center justify-between text-[10px]">
                <span class="text-slate-500">Active Subscriptions</span>
                <a href="{{ route('owner.subscriptions.index') }}" class="font-semibold text-blue-600 hover:underline">
                    View Subscriptions &rarr;
                </a>
            </div>
        </div>

    </div>

    <!-- Income Statement & Ledger Table -->
    <div class="bg-white rounded-lg border border-slate-200/90 overflow-hidden shadow-2xs">
        <div class="px-3.5 py-2 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div>
                <h3 class="font-bold text-slate-900 text-xs tracking-tight">Income Statement & Payment Ledger</h3>
                <p class="text-[10px] text-slate-500">Detailed list of billing transactions, invoices, and collected revenue</p>
            </div>
            <span class="text-[10px] font-semibold text-slate-500 font-mono">
                Showing {{ $invoices->firstItem() ?? 0 }} - {{ $invoices->lastItem() ?? 0 }} of {{ $invoices->total() }} Records
            </span>
        </div>

        <x-owner.table-shell
            :has-rows="$invoices->isNotEmpty()"
            empty-title="No revenue records found"
            empty-message="No revenue or invoice records match the selected filters."
            empty-icon="fa-chart-line"
        >
            <x-slot:head>
                    <tr>
                        <th class="text-center">Invoice #</th>
                        <th class="text-center">Date & Time</th>
                        <th class="text-center">ISP Tenant</th>
                        <th class="text-center">SaaS Plan</th>
                        <th class="text-center">Method / Trx</th>
                        <th class="text-center">Gross Amount</th>
                        <th class="text-center no-sort">Status</th>
                    </tr>
            </x-slot:head>
            <x-slot:body>
                    @foreach ($invoices as $row)
                        <tr class="hover:bg-slate-50/70 transition font-medium">
                            <td class="text-center font-mono font-bold text-slate-800 text-[11px]">
                                {{ $row->invoice_no ?? '#INV-' . $row->id }}
                            </td>
                            <td class="text-center text-slate-500 text-[10.5px] whitespace-nowrap">
                                {{ $row->created_at->format('d M, Y h:i A') }}
                            </td>
                            <td class="text-left">
                                <span class="font-bold text-slate-900 text-xs block truncate max-w-[150px]">
                                    {{ $row->tenant->name ?? 'N/A' }}
                                </span>
                                <span class="text-[9.5px] text-slate-400 font-mono block">{{ $row->tenant->domain ?? 'Standard' }}</span>
                            </td>
                            <td class="text-center">
                                <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-700 text-[9.5px] font-semibold border border-slate-200">
                                    {{ $row->plan->name ?? 'Standard' }}
                                </span>
                            </td>
                            <td class="text-center text-slate-700 leading-tight">
                                <span class="block font-semibold text-[10.5px] uppercase">{{ $row->payment_method ?: 'Manual' }}</span>
                                <span class="text-[9px] text-slate-400 font-mono">{{ $row->trx_id ?: 'N/A' }}</span>
                            </td>
                            <td class="text-right font-mono font-bold text-slate-900 text-xs whitespace-nowrap">
                                @currency($row->amount)
                            </td>
                            <td class="text-center">
                                @if ($row->status === 'paid')
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded-full text-[9px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fas fa-check text-[7.5px]"></i>
                                        Paid
                                    </span>
                                @elseif ($row->status === 'overdue' || ($row->due_date && $row->due_date->isPast()))
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded-full text-[9px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i class="fas fa-exclamation text-[7.5px]"></i>
                                        Overdue
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded-full text-[9px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i class="fas fa-clock text-[7.5px]"></i>
                                        Unpaid
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
            </x-slot:body>

            <x-slot:pagination>
                @if($invoices->hasPages())
                {{ $invoices->links() }}
                @endif
            </x-slot:pagination>
        </x-owner.table-shell>
    </div>

</div>

<!-- Chart.js Script for Revenue & Growth Visuals -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('incomeTrendChart').getContext('2d');
        
        const labels = @json($chartLabels);
        const data = @json($chartData);
        const currencySymbol = @json($currencySymbol ?? ($globalSettings['currency_symbol'] ?? '৳'));

        const incomeTrendChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Income ({{ $currencyCode ?? ($globalSettings['currency_code'] ?? 'BDT') }})',
                        data: data,
                        backgroundColor: '#10b981',
                        borderRadius: 3,
                        barPercentage: 0.55
                    }
                ]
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
                            label: function(context) {
                                return 'Income: ' + currencySymbol + context.raw.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 9 }, color: '#64748b' }
                    },
                    y: {
                        grid: { color: '#f1f5f9' },
                        ticks: {
                            font: { size: 9 },
                            color: '#64748b',
                            callback: function(value) {
                                return currencySymbol + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });

        incomeTrendChart.options.plugins.tooltip.callbacks.label = function(context) {
            return 'Income: ' + currencySymbol + context.raw.toLocaleString();
        };
        incomeTrendChart.options.scales.y.ticks.callback = function(value) {
            return currencySymbol + value.toLocaleString();
        };
        incomeTrendChart.update();
    });
</script>
@endsection
