@extends('customer-portal.layouts.app')

@section('title', __('Bill & Payment'))

@section('hero')
<div class="flex items-center justify-between gap-3 pb-3">
    <div class="min-w-0">
        <h2 class="text-lg sm:text-xl font-extrabold text-white tracking-tight">{{ __('Billing') }}</h2>
        <p class="text-[11px] text-pink-100/95">{{ __('Your bills, payments and invoices in one place') }}</p>
    </div>
    <div class="w-12 h-12 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center text-white flex-shrink-0 shadow-sm">
        <i class="fas fa-file-invoice-dollar text-lg"></i>
    </div>
</div>
@endsection

@section('content')
<section class="space-y-3.5">
    {{-- 1. Floating Current / Outstanding Bill Card --}}
    @if(!($hasFilters ?? false))
    <div class="rounded-2xl bg-white border border-pink-100/80 p-4 shadow-md space-y-3">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold text-slate-500 flex items-center gap-1.5">
                    <span class="w-5 h-5 rounded-md bg-pink-50 text-[#d80e6e] inline-flex items-center justify-center text-[10px]">
                        <i class="fas fa-exclamation"></i>
                    </span>
                    <span>{{ __('Current Bill') }}</span>
                    <span class="sr-only">Current Bill</span>
                </p>
                <p class="mt-1 text-2xl font-extrabold font-mono text-[#c20d65]">
                    @currency($currentInvoice ? $currentInvoice->due_amount : 0)
                </p>
                @if($currentInvoice)
                    <p class="text-[11px] text-slate-500 font-mono">
                        {{ __('Invoice') }} #{{ $currentInvoice->invoice_no }}
                    </p>
                @endif
            </div>

            <div class="text-right">
                <p class="text-[10.5px] text-slate-500"><i class="far fa-calendar mr-1 text-[#d80e6e]"></i>{{ __('Due Date') }}</p>
                <p class="text-xs font-bold text-slate-800 mt-0.5">{{ $currentInvoice?->due_date?->format('d M, Y') ?? '—' }}</p>
                @if($currentInvoice)
                    <span class="mt-1 inline-block rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $currentInvoice->status_badge['class'] }}">
                        {{ $currentInvoice->status_badge['label'] }}
                    </span>
                @endif
            </div>
        </div>

        @if($currentInvoice && (float) $currentInvoice->due_amount > 0 && !in_array($currentInvoice->status, ['paid', 'cancelled'], true))
            <a href="{{ route('customer.portal.invoice', ['tenant' => $tenant->slug, 'invoice' => $currentInvoice->id]) }}"
               class="w-full h-10 rounded-full bg-gradient-to-r from-[#d80e6e] to-[#a9106b] hover:opacity-95 text-white text-xs font-bold shadow-sm transition flex items-center justify-center gap-2">
                <i class="fas fa-paper-plane text-[11px]"></i>
                <span>{{ __('Pay Now') }}</span>
                <i class="fas fa-chevron-right text-[10px]"></i>
            </a>
        @endif
    </div>
    @endif

    {{-- 2. Four Quick Action Tiles --}}
    <div class="grid grid-cols-4 gap-2">
        <a href="{{ route('customer.portal.invoices', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-pink-50/90 hover:bg-pink-100 border border-pink-100 p-2.5 flex flex-col items-center justify-center gap-1.5 text-center transition">
            <span class="w-8 h-8 rounded-xl bg-white text-[#d80e6e] flex items-center justify-center shadow-2xs">
                <i class="fas fa-file-invoice text-xs"></i>
            </span>
            <span class="text-[10.5px] font-bold text-slate-700 leading-tight">{{ __('All Invoices') }}</span>
        </a>

        <a href="{{ route('customer.portal.payments', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-amber-50/90 hover:bg-amber-100 border border-amber-100 p-2.5 flex flex-col items-center justify-center gap-1.5 text-center transition">
            <span class="w-8 h-8 rounded-xl bg-white text-amber-600 flex items-center justify-center shadow-2xs">
                <i class="fas fa-credit-card text-xs"></i>
            </span>
            <span class="text-[10.5px] font-bold text-slate-700 leading-tight">{{ __('Payment History') }}</span>
            <span class="sr-only">Payment History</span>
        </a>

        @if(!empty($currentInvoice))
        <a href="{{ route('customer.portal.invoice.receipt', [$tenant, $currentInvoice, 'download' => 1]) }}"
           class="rounded-2xl bg-purple-50/90 hover:bg-purple-100 border border-purple-100 p-2.5 flex flex-col items-center justify-center gap-1.5 text-center transition">
            <span class="w-8 h-8 rounded-xl bg-white text-purple-600 flex items-center justify-center shadow-2xs">
                <i class="fas fa-download text-xs"></i>
            </span>
            <span class="text-[10.5px] font-bold text-slate-700 leading-tight">{{ __('Download Invoice') }}</span>
        </a>
        @else
        <a href="{{ route('customer.portal.package', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-purple-50/90 hover:bg-purple-100 border border-purple-100 p-2.5 flex flex-col items-center justify-center gap-1.5 text-center transition">
            <span class="w-8 h-8 rounded-xl bg-white text-purple-600 flex items-center justify-center shadow-2xs">
                <i class="fas fa-wifi text-xs"></i>
            </span>
            <span class="text-[10.5px] font-bold text-slate-700 leading-tight">{{ __('My Internet') }}</span>
        </a>
        @endif

        <a href="{{ route('customer.portal.tickets', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-rose-50/90 hover:bg-rose-100 border border-rose-100 p-2.5 flex flex-col items-center justify-center gap-1.5 text-center transition">
            <span class="w-8 h-8 rounded-xl bg-white text-rose-600 flex items-center justify-center shadow-2xs">
                <i class="fas fa-headset text-xs"></i>
            </span>
            <span class="text-[10.5px] font-bold text-slate-700 leading-tight">{{ __('Support') }}</span>
        </a>
    </div>

    {{-- 3. Available Payment Gateways --}}
    @if(!empty($gateways))
    <div class="rounded-2xl bg-white border border-pink-100/80 p-3.5 shadow-sm space-y-2">
        <p class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
            <i class="fas fa-wallet text-[#d80e6e] text-xs"></i>
            <span>{{ __('Pay with') }}</span>
        </p>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            @foreach($gateways as $gw)
                <div class="rounded-xl border border-pink-200/80 bg-pink-50/40 px-3 py-2 text-center text-xs font-bold text-slate-800">
                    {{ $gw['label'] ?? ucfirst((string) ($gw['key'] ?? 'Gateway')) }}
                </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- 4. Filter Bar --}}
    <form method="GET" class="grid grid-cols-1 gap-2 rounded-2xl border border-pink-100/80 bg-white p-3 shadow-sm sm:grid-cols-[1fr_140px_auto_auto]">
        <label class="sr-only" for="invoice-search">{{ __('Search invoice') }}</label>
        <input id="invoice-search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search invoice number') }}"
               class="h-9 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs focus:bg-white focus:border-[#d80e6e] focus:outline-none">
        <label class="sr-only" for="invoice-status">{{ __('Status') }}</label>
        <select id="invoice-status" name="status" class="h-9 rounded-lg border border-slate-200 bg-slate-50 px-2 text-xs focus:bg-white focus:border-[#d80e6e] focus:outline-none">
            <option value="">{{ __('All statuses') }}</option>
            @foreach(['paid','partially_paid','unpaid','overdue','cancelled'] as $status)
                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __($status === 'partially_paid' ? 'Partial' : ucfirst($status)) }}</option>
            @endforeach
        </select>
        <button class="h-9 rounded-lg bg-[#d80e6e] hover:bg-[#b80b5d] px-4 text-xs font-bold text-white transition cursor-pointer">{{ __('Filter') }}</button>
        <a href="{{ route('customer.portal.invoices', ['tenant' => $tenant->slug]) }}" class="flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-slate-100 hover:bg-slate-200 px-3 text-xs font-semibold text-slate-700">{{ __('Reset') }}</a>
    </form>

    {{-- 5. Invoice List --}}
    <div class="space-y-2.5">
        @forelse($invoices as $invoice)
            <a href="{{ route('customer.portal.invoice', ['tenant' => $tenant->slug, 'invoice' => $invoice->id]) }}"
               class="block rounded-2xl border border-pink-100/80 bg-white p-3.5 shadow-sm hover:border-[#d80e6e]/50 transition">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold text-slate-900 font-mono">{{ $invoice->invoice_no }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">{{ __('Due') }}: {{ $invoice->due_date?->format('d M Y') ?? '—' }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $invoice->status_badge['class'] }}">
                        {{ $invoice->status_badge['label'] }}
                    </span>
                </div>
                <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-[11px] text-slate-500">{{ __('Amount due') }}</span>
                    <span class="text-base font-extrabold font-mono text-[#c20d65]">@currency($invoice->due_amount)</span>
                </div>
            </a>
        @empty
            <div class="rounded-2xl border border-dashed border-pink-200 bg-white p-6 text-center text-sm text-slate-500">
                <i class="fas fa-receipt text-[#d80e6e] text-lg"></i>
                <p class="mt-2 font-semibold text-slate-700">{{ __('No bills found') }}</p>
                <p class="mt-1 text-xs">{{ __('Try changing your filters.') }}</p>
            </div>
        @endforelse
    </div>

    @if($invoices->hasPages())
        <div>{{ $invoices->links() }}</div>
    @endif

    {{-- 6. Recent Transactions --}}
    @if(!($hasFilters ?? false) && $recentPayments->isNotEmpty())
    <div class="rounded-2xl border border-pink-100/80 bg-white p-4 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <h3 class="text-xs sm:text-sm font-bold text-slate-900">{{ __('Recent Transactions') }}</h3>
            <a href="{{ route('customer.portal.payments', ['tenant' => $tenant->slug]) }}" class="text-[11px] font-bold text-[#d80e6e] hover:underline">{{ __('View all') }} &rsaquo;</a>
        </div>
        @foreach($recentPayments as $payment)
            <a href="{{ route('customer.portal.payment', [$tenant, $payment]) }}" class="flex items-center justify-between gap-3 border-t border-slate-100 py-2.5 text-xs">
                <div class="min-w-0">
                    <p class="font-semibold text-slate-800 truncate">{{ $payment->invoice_no ?? __('Payment #:id', ['id' => $payment->id]) }}</p>
                    <p class="text-[10.5px] text-slate-500">{{ $payment->payment_method_name }} · {{ $payment->paid_at?->format('d M, Y h:i A') ?? __('Pending') }}</p>
                </div>
                <span class="font-mono font-bold text-emerald-700 flex-shrink-0">@currency($payment->amount)</span>
            </a>
        @endforeach
    </div>
    @endif
</section>
@endsection
