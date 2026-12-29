@extends('owner.layouts.app')

@section('page-title', 'Transactions')

@section('content')
<div class="space-y-3" x-data="ownerTransactionsPage()" @keydown.escape.window="payloadModalOpen = false">
    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white border border-slate-200 rounded-md shadow-xs p-[5px] sm:px-3.5 sm:py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-arrow-right-arrow-left text-xs"></i>
            </span>
            <h1 class="text-sm font-semibold text-slate-800 whitespace-nowrap truncate">Transactions</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('owner.billing.index') }}"
               class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-file-invoice text-[10px]"></i>
                <span>Invoices</span>
            </a>
            <a href="{{ route('owner.payments.index') }}"
               class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-money-check-dollar text-[10px]"></i>
                <span>Payments</span>
            </a>
        </div>
    </div>

    {{-- Global KPI Cards (6 Unique Cards) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Total Attempts" :value="number_format($totalTransactions)" icon="fa-network-wired" theme="blue" meta="Gateway logs" />
        <x-owner.kpi-card title="Successful" :value="number_format($successfulCount)" icon="fa-check-double" theme="emerald" meta="Completed" />
        <x-owner.kpi-card title="Pending" :value="number_format($pendingCount)" icon="fa-spinner" theme="amber" meta="Awaiting verify" />
        <x-owner.kpi-card title="Failed" :value="number_format($failedCount)" icon="fa-triangle-exclamation" theme="rose" meta="Aborted" />
        <x-owner.kpi-card title="Total Volume" :value="currency($totalVolume)" icon="fa-coins" theme="slate" meta="All attempts" />
        <x-owner.kpi-card title="Settled Volume" :value="currency($successfulVolume)" icon="fa-sack-dollar" theme="cyan" meta="Successful only" />
    </div>

    {{-- Filter Toolbar (AGENTS.md §5) --}}
    <x-owner.filter-toolbar action="{{ route('owner.transactions.index') }}" reset-url="{{ route('owner.transactions.index') }}" form-id="owner-transactions-filter" :show-more-button="false" :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'"></i>
                <label for="transactions-search" class="sr-only">Search transactions</label>
                <input id="transactions-search" type="text" name="search" x-model="searchQuery" value="{{ request('search') }}"
                       placeholder="Reference, invoice #, gateway, tenant..."
                       class="w-full h-[34px] pl-8 pr-7 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fas fa-times text-[10px]"></i></button>
            </div>
            <select name="tenant_id" aria-label="ISP tenant" class="h-[34px] w-full md:w-40 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">All ISP Tenants</option>
                @foreach($tenants as $t)
                    <option value="{{ $t->id }}" @selected((string) request('tenant_id') === (string) $t->id)>{{ $t->company_name ?: $t->name }}</option>
                @endforeach
            </select>
            <select name="gateway" aria-label="Payment gateway" class="h-[34px] w-full md:w-36 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">All Gateways</option>
                <option value="bkash" @selected(request('gateway') === 'bkash')>bKash</option>
                <option value="nagad" @selected(request('gateway') === 'nagad')>Nagad</option>
                <option value="sslcommerz" @selected(request('gateway') === 'sslcommerz')>SSLCommerz</option>
                <option value="bank" @selected(request('gateway') === 'bank')>Bank Transfer</option>
                <option value="owner_manual" @selected(request('gateway') === 'owner_manual')>Manual Settlement</option>
            </select>
            <select name="status" aria-label="Transaction status" class="h-[34px] w-full md:w-32 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                <option value="">All Statuses</option>
                <option value="successful" @selected(request('status') === 'successful')>Successful</option>
                <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                <option value="initiated" @selected(request('status') === 'initiated')>Initiated</option>
                <option value="failed" @selected(request('status') === 'failed')>Failed</option>
                <option value="reversed" @selected(request('status') === 'reversed')>Reversed</option>
            </select>
            <select name="per_page" aria-label="Transactions per page" class="h-[34px] w-full md:w-28 px-2.5 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 15) === $size)>{{ $size }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    {{-- Transactions Table (Single-line nowrap) --}}
    <x-owner.table-shell
        :has-rows="$transactions->isNotEmpty()"
        empty-title="No transactions found"
        empty-message="Gateway payment attempts will appear here."
        empty-icon="fa-right-left"
    >
        <x-slot:head>
            <tr>
                <th class="text-center">Date &amp; Time</th>
                <th class="text-center">Invoice #</th>
                <th class="text-center">ISP Tenant</th>
                <th class="text-center">Gateway</th>
                <th class="text-center">Reference</th>
                <th class="text-center">Amount</th>
                <th class="text-center no-sort">Status</th>
                <th class="text-center no-sort w-16">Details</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($transactions as $trx)
                @php
                    $stClass = match ($trx->status) {
                        'successful' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'pending', 'initiated' => 'bg-amber-50 text-amber-700 border-amber-200',
                        default => 'bg-rose-50 text-rose-700 border-rose-200',
                    };
                @endphp
                <tr class="hover:bg-slate-50 transition">
                    <td class="font-mono text-[11px] text-slate-600 text-center whitespace-nowrap">
                        {{ $trx->created_at?->format('d-m-Y H:i') ?? '—' }}
                    </td>
                    <td class="font-mono font-semibold text-cyan-700 text-center whitespace-nowrap">
                        @if($trx->invoice)
                            <a href="{{ route('owner.invoices.show', $trx->invoice) }}" class="hover:underline">{{ $trx->invoice->invoice_no }}</a>
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="font-semibold text-slate-800 text-left whitespace-nowrap">
                        @if($trx->tenant)
                            <a href="{{ route('owner.tenants.show', $trx->tenant) }}" class="hover:text-cyan-700 transition">{{ $trx->tenant->company_name ?: $trx->tenant->name }}</a>
                        @else
                            <span class="text-slate-400 italic">Deleted Tenant</span>
                        @endif
                    </td>
                    <td class="text-center uppercase font-mono text-[11px] text-slate-700 whitespace-nowrap">
                        {{ $trx->gateway ?: ($trx->payment_method ?: '—') }}
                    </td>
                    <td class="font-mono text-[11px] text-slate-700 text-center whitespace-nowrap">
                        {{ $trx->transaction_reference ?: '—' }}
                    </td>
                    <td class="font-mono font-semibold text-emerald-700 text-right whitespace-nowrap">
                        @currency($trx->amount)
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full font-semibold text-[10px] border {{ $stClass }}">{{ strtoupper($trx->status) }}</span>
                    </td>
                    <td class="text-center whitespace-nowrap">
                        <button type="button"
                                @click="viewPayload(@js($trx->transaction_reference ?: ('#' . $trx->id)), @js($trx->gateway_response ?? ['status' => $trx->status, 'ref' => $trx->transaction_reference]))"
                                class="px-2.5 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10.5px] font-semibold border border-slate-200 inline-flex items-center gap-1 transition cursor-pointer">
                            <i class="fas fa-file-code text-[10px] text-slate-500"></i>
                            <span>View</span>
                        </button>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>
        <x-slot:pagination>
            @if($transactions->hasPages() || $transactions->total() > 0)
                {{ $transactions->links() }}
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>

    {{-- Gateway Payload Modal (Light natural, rounded-xl, AGENTS.md §7) --}}
    <div x-show="payloadModalOpen" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-lg w-full overflow-hidden text-xs" @click.away="payloadModalOpen = false">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center text-xs flex-shrink-0"><i class="fas fa-code"></i></span>
                    <h3 class="font-semibold text-slate-800 text-xs truncate">Gateway Payload — <span class="font-mono text-slate-500" x-text="selectedRef"></span></h3>
                </div>
                <button type="button" @click="payloadModalOpen = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer" aria-label="Close"><i class="fas fa-times text-xs"></i></button>
            </div>
            <div class="p-4 space-y-2">
                <div class="flex justify-end">
                    <button type="button" @click="copyPayload()" class="text-[10.5px] font-semibold text-cyan-600 hover:text-cyan-700 cursor-pointer">
                        <i class="fas fa-copy mr-1"></i><span x-text="copied ? 'Copied' : 'Copy JSON'"></span>
                    </button>
                </div>
                <pre class="p-3 bg-slate-900 text-emerald-300 font-mono text-[11px] rounded-md overflow-x-auto max-h-96 select-all" x-text="selectedPayload"></pre>
            </div>
            <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex justify-end">
                <button type="button" @click="payloadModalOpen = false" class="h-[34px] px-3.5 rounded-md border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-xs transition cursor-pointer">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function ownerTransactionsPage() {
    return {
        payloadModalOpen: false,
        selectedPayload: '',
        selectedRef: '',
        copied: false,

        viewPayload(ref, payload) {
            this.selectedRef = ref;
            this.selectedPayload = typeof payload === 'object' ? JSON.stringify(payload, null, 2) : String(payload ?? '');
            this.copied = false;
            this.payloadModalOpen = true;
        },

        copyPayload() {
            if (!navigator.clipboard) return;
            navigator.clipboard.writeText(this.selectedPayload).then(() => {
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 1800);
            }).catch(() => {});
        }
    };
}
</script>
@endpush
