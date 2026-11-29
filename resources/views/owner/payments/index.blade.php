@extends('owner.layouts.app')

@section('page-title', 'Payment Settlements & Revenue Ledger')

@push('styles')
<style>.owner-finance-table.saas-table td { white-space: nowrap; } .owner-finance-filter select, .owner-finance-filter input, .owner-finance-filter button { height: 34px; } .owner-finance-filter > div:first-child { flex: 1 1 220px; min-width: 200px; } .owner-finance-filter > div:not(:first-child) { flex: 0 0 auto; } .owner-finance-filter select { width: auto !important; min-width: 130px; }</style>
@endpush

@section('content')
<div class="space-y-4">

    <!-- Global KPI Cards -->
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="All-time Settled" :value="currency($totalPaidAmount)" icon="fa-sack-dollar" theme="emerald" meta="Total Realized Revenue" />
        <x-owner.kpi-card title="This Month" :value="currency($thisMonthPaidAmount)" icon="fa-calendar-check" theme="blue" :meta="date('F Y') . ' Total'" />
        <x-owner.kpi-card title="Today's Collection" :value="currency($todayPaidAmount)" icon="fa-receipt" theme="purple" :meta="date('d M, Y')" />
        <x-owner.kpi-card title="Paid Receipts" :value="$totalPaidCount" icon="fa-file-invoice" theme="slate" meta="Settled Invoices" />
        <x-owner.kpi-card title="This Month Receipts" :value="$thisMonthPaidCount" icon="fa-chart-column" theme="cyan" meta="Settled Invoices" />
        <x-owner.kpi-card title="Average Payment" :value="currency($averagePaidAmount)" icon="fa-scale-balanced" theme="amber" meta="Per settled invoice" />
    </div>

    <!-- Filters -->
    <x-owner.filter-toolbar action="{{ route('owner.payments.index') }}" reset-url="{{ route('owner.payments.index') }}" form-id="owner-payments-filter" :show-more-open="request()->filled('from_date') || request()->filled('to_date')" :active-more-count="request()->filled('from_date') || request()->filled('to_date') ? 2 : 0" :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <div class="relative"><i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i><input type="text" name="search" x-model="searchQuery" value="{{ request('search') }}" placeholder="Invoice #, Trx ID, Tenant name, Phone..." class="w-full h-[34px] pl-8 pr-7 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500"><button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600"><i class="fas fa-times text-[10px]"></i></button></div>
            </div>
                <select name="tenant_id" aria-label="ISP tenant" class="h-[34px] w-full md:w-36 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:ring-1 focus:ring-blue-500">
                    <option value="">All ISP Tenants</option>
                    @foreach($tenants as $t)
                        <option value="{{ $t->id }}" {{ request('tenant_id') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                    @endforeach
                </select>
                <select name="payment_method" aria-label="Payment method" class="h-[34px] w-full md:w-32 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:ring-1 focus:ring-blue-500">
                    <option value="">All Methods</option>
                    <option value="bkash" {{ request('payment_method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                    <option value="nagad" {{ request('payment_method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                    <option value="bank" {{ request('payment_method') === 'bank' ? 'selected' : '' }}>Bank Wire</option>
                    <option value="cash" {{ request('payment_method') === 'cash' ? 'selected' : '' }}>Cash / Manual</option>
                    <option value="online" {{ request('payment_method') === 'online' ? 'selected' : '' }}>Online PGW</option>
                </select>
                <select name="date_preset" aria-label="Payment date" class="h-[34px] w-full md:w-32 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:ring-1 focus:ring-blue-500">
                    <option value="">All Dates</option>
                    <option value="today" {{ request('date_preset') === 'today' ? 'selected' : '' }}>Today</option>
                    <option value="this_month" {{ request('date_preset') === 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="last_month" {{ request('date_preset') === 'last_month' ? 'selected' : '' }}>Last Month</option>
                </select>
                <select name="per_page" aria-label="Payments per page" class="h-[34px] w-full md:w-28 px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:ring-1 focus:ring-blue-500">
                    @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                        <option value="{{ $size }}" {{ request('per_page', 15) == $size ? 'selected' : '' }}>{{ $size }} / page</option>
                    @endforeach
                </select>
        </x-slot:primary>
        <x-slot:secondary>
            <input type="date" name="from_date" value="{{ request('from_date') }}" aria-label="From date" class="h-[34px] px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs">
            <input type="date" name="to_date" value="{{ request('to_date') }}" aria-label="To date" class="h-[34px] px-2.5 py-0 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs">
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    <!-- Payments Table -->
    <x-owner.table-shell
        :has-rows="$payments->isNotEmpty()"
        empty-title="No settled payments found"
        empty-message="Successful payment transactions will appear here."
        empty-icon="fa-money-check-dollar"
    >
        <x-slot:head>
                    <tr>
                        <th class="text-center">Settlement Date</th>
                        <th class="text-center">Invoice #</th>
                        <th class="text-center">ISP Tenant</th>
                        <th class="text-center">Gateway</th>
                        <th class="text-center">Transaction Reference</th>
                        <th class="text-center">Settled Amount</th>
                        <th class="text-center no-sort">Status</th>
                    </tr>
        </x-slot:head>
        <x-slot:body>
                    @foreach($payments as $p)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="font-mono text-[10.5px] text-slate-600 text-center">
                                {{ $p->paid_at ? \Carbon\Carbon::parse($p->paid_at)->format('d M, Y (h:i A)') : ($p->created_at ? $p->created_at->format('d M, Y') : '—') }}
                            </td>
                            <td class="font-mono font-bold text-blue-700 text-center">
                                <a href="{{ $p->invoice ? route('owner.invoices.show', $p->invoice) : route('owner.transactions.index', ['search' => $p->transaction_reference]) }}" class="hover:underline">
                                    {{ $p->invoice?->invoice_no ?: 'Unlinked' }}
                                </a>
                            </td>
                            <td class="font-bold text-slate-900 text-left">
                                @if($p->tenant)
                                    <a href="{{ route('owner.tenants.show', $p->tenant) }}" class="hover:text-blue-600 transition">
                                        {{ $p->tenant->name }}
                                    </a>
                                @else
                                    <span class="text-slate-400 italic">Deleted Tenant</span>
                                @endif
                            </td>
                            <td class="text-center uppercase font-bold text-slate-700">
                                {{ $p->gateway ?: ($p->payment_method ?: 'Online') }}
                            </td>
                            <td class="font-mono text-[10.5px] text-slate-600 text-center">
                                {{ $p->trx_id ?: '—' }}
                            </td>
                            <td class="font-mono font-extrabold text-emerald-700 text-right">
                                @currency($p->amount)
                            </td>
                            <td class="text-center">
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[10px] border border-emerald-200">
                                    SETTLED
                                </span>
                            </td>
                        </tr>
                    @endforeach

        </x-slot:body>
        <x-slot:pagination>
            <div>Showing {{ $payments->firstItem() ?? 0 }} to {{ $payments->lastItem() ?? 0 }} of {{ $payments->total() }} Records</div>
            <div>{{ $payments->links() }}</div>
        </x-slot:pagination>
    </x-owner.table-shell>

</div>
@endsection
