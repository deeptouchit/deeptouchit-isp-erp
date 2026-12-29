@extends('owner.layouts.app')

@section('page-title', 'Payments')

@section('content')
<div class="space-y-3">
    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white border border-slate-200 rounded-md shadow-xs p-[5px] sm:px-3.5 sm:py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-money-check-dollar text-xs"></i>
            </span>
            <h1 class="text-sm font-semibold text-slate-800 whitespace-nowrap truncate">Payments</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('owner.billing.index') }}"
               class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-file-invoice text-[10px]"></i>
                <span>Invoices</span>
            </a>
            <a href="{{ route('owner.transactions.index') }}"
               class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-arrow-right-arrow-left text-[10px]"></i>
                <span>Transactions</span>
            </a>
        </div>
    </div>

    {{-- Global KPI Cards (6 Cards, @currency) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="All-Time Paid" :value="currency($totalPaidAmount)" icon="fa-sack-dollar" theme="emerald" meta="Settled revenue" />
        <x-owner.kpi-card title="This Month" :value="currency($thisMonthPaidAmount)" icon="fa-calendar-check" theme="blue" :meta="date('M Y')" />
        <x-owner.kpi-card title="Today" :value="currency($todayPaidAmount)" icon="fa-receipt" theme="purple" :meta="date('d M, Y')" />
        <x-owner.kpi-card title="Paid Receipts" :value="number_format($totalPaidCount)" icon="fa-file-invoice" theme="slate" meta="Total settled" />
        <x-owner.kpi-card title="Month Receipts" :value="number_format($thisMonthPaidCount)" icon="fa-chart-column" theme="cyan" meta="This month" />
        <x-owner.kpi-card title="Average Payment" :value="currency($averagePaidAmount)" icon="fa-scale-balanced" theme="amber" meta="Per payment" />
    </div>

    {{-- Filter Toolbar (AGENTS.md §5) --}}
    <x-owner.filter-toolbar
        action="{{ route('owner.payments.index') }}"
        reset-url="{{ route('owner.payments.index') }}"
        form-id="owner-payments-filter"
        :show-more-open="request()->filled('from_date') || request()->filled('to_date') || $errors->hasAny(['from_date', 'to_date'])"
        :active-more-count="(int) request()->filled('from_date') + (int) request()->filled('to_date')"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'"></i>
                <label for="payments-search" class="sr-only">Search payments</label>
                <input id="payments-search" type="text" name="search" x-model="searchQuery" value="{{ request('search') }}"
                       placeholder="Invoice #, reference, tenant, phone..."
                       class="w-full h-[34px] pl-8 pr-7 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fas fa-times text-[10px]"></i></button>
            </div>
            <select name="tenant_id" aria-label="ISP tenant" class="h-[34px] w-full md:w-40 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">All ISP Tenants</option>
                @foreach($tenants as $t)
                    <option value="{{ $t->id }}" @selected((string) request('tenant_id') === (string) $t->id)>{{ $t->company_name ?: $t->name }}</option>
                @endforeach
            </select>
            <select name="payment_method" aria-label="Payment method" class="h-[34px] w-full md:w-36 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">All Methods</option>
                <option value="bkash" @selected(request('payment_method') === 'bkash')>bKash</option>
                <option value="nagad" @selected(request('payment_method') === 'nagad')>Nagad</option>
                <option value="bank" @selected(request('payment_method') === 'bank')>Bank Transfer</option>
                <option value="cash" @selected(request('payment_method') === 'cash')>Cash / Manual</option>
                <option value="online" @selected(request('payment_method') === 'online')>Online PGW</option>
            </select>
            <select name="date_preset" aria-label="Payment date preset" class="h-[34px] w-full md:w-32 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">All Dates</option>
                <option value="today" @selected(request('date_preset') === 'today')>Today</option>
                <option value="this_month" @selected(request('date_preset') === 'this_month')>This Month</option>
                <option value="last_month" @selected(request('date_preset') === 'last_month')>Last Month</option>
            </select>
            <select name="per_page" aria-label="Payments per page" class="h-[34px] w-full md:w-28 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 15) === $size)>{{ $size }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <div class="flex flex-col">
                <input type="date" name="from_date" value="{{ request('from_date') }}" aria-label="From date"
                       class="h-[34px] px-2.5 rounded-md bg-slate-50 border {{ $errors->has('from_date') ? 'border-rose-500' : 'border-slate-200' }} text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('from_date') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="flex flex-col">
                <input type="date" name="to_date" value="{{ request('to_date') }}" aria-label="To date"
                       class="h-[34px] px-2.5 rounded-md bg-slate-50 border {{ $errors->has('to_date') ? 'border-rose-500' : 'border-slate-200' }} text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @error('to_date') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
            </div>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- Payments Table (Single-line nowrap, real completed_at & transaction_reference columns) --}}
    <x-owner.table-shell
        :has-rows="$payments->isNotEmpty()"
        empty-title="No payments found"
        empty-message="Successful SaaS invoice payments will appear here."
        empty-icon="fa-money-check-dollar"
    >
        <x-slot:head>
            <tr>
                <th class="text-center">Date</th>
                <th class="text-center">Invoice #</th>
                <th class="text-center">ISP Tenant</th>
                <th class="text-center">Gateway</th>
                <th class="text-center">Transaction Reference</th>
                <th class="text-center">Amount</th>
                <th class="text-center no-sort">Status</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($payments as $p)
                @php
                    $gwPayload = is_array($p->gateway_response) ? $p->gateway_response : (json_decode((string) $p->gateway_response, true) ?: []);
                    $displayRef = $gwPayload['trx_id'] ?? $p->transaction_reference ?: '—';
                @endphp
                <tr class="hover:bg-slate-50 transition">
                    <td class="font-mono text-[11px] text-slate-600 text-center whitespace-nowrap">
                        {{ $p->completed_at ? \Carbon\Carbon::parse($p->completed_at)->format('d-m-Y H:i') : ($p->created_at?->format('d-m-Y H:i') ?? '—') }}
                    </td>
                    <td class="font-mono font-semibold text-cyan-700 text-center whitespace-nowrap">
                        <a href="{{ $p->invoice ? route('owner.invoices.show', $p->invoice) : route('owner.transactions.index', ['search' => $p->transaction_reference]) }}" class="hover:underline">
                            {{ $p->invoice?->invoice_no ?: 'Unlinked' }}
                        </a>
                    </td>
                    <td class="font-semibold text-slate-800 text-left whitespace-nowrap">
                        @if($p->tenant)
                            <a href="{{ route('owner.tenants.show', $p->tenant) }}" class="hover:text-cyan-700 transition">{{ $p->tenant->company_name ?: $p->tenant->name }}</a>
                        @else
                            <span class="text-slate-400 italic">Deleted Tenant</span>
                        @endif
                    </td>
                    <td class="text-center uppercase font-mono text-[11px] text-slate-700 whitespace-nowrap">
                        {{ $p->gateway ?: ($p->payment_method ?: '—') }}
                    </td>
                    <td class="font-mono text-[11px] text-slate-600 text-center whitespace-nowrap">
                        {{ $displayRef }}
                    </td>
                    <td class="font-mono font-semibold text-emerald-700 text-right whitespace-nowrap">
                        @currency($p->amount)
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-[10px] border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>PAID
                        </span>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>
        <x-slot:pagination>
            @if($payments->hasPages() || $payments->total() > 0)
                {{ $payments->links() }}
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>
</div>
@endsection
