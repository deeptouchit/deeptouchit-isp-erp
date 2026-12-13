@extends('customer-portal.layouts.app')

@section('title', __('Payment receipt'))

@section('content')
@php
    $invoice = $payment->invoice;
    $customer = $payment->customer;
    $status = strtolower((string) $payment->status);
    $isPending = in_array($status, ['pending', 'initiated'], true);
    $invoicePayments = $invoice?->payments?->where('status', 'completed') ?? collect();
    $invoicePaid = $invoicePayments->sum('amount');
    $billingMonth = $invoice?->billing_month;
    $billingPeriod = $billingMonth
        ? ($billingMonth instanceof \DateTimeInterface ? $billingMonth->format('F Y') : \Illuminate\Support\Carbon::parse($billingMonth)->format('F Y'))
        : '—';
    $receiptNo = $payment->receipt_no ?: ($payment->reference_no ?: 'PAY-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT));
@endphp

<section class="space-y-3 pb-6">
    {{-- Top Action Bar --}}
    <div class="flex items-center justify-between gap-2 print:hidden">
        <a href="{{ route('customer.portal.payments', $tenant) }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-pink-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#c20d65] shadow-2xs transition hover:bg-pink-50">
            <i class="fas fa-arrow-left text-[11px]"></i>
            <span>{{ __('Back to payments') }}</span>
        </a>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 rounded-lg bg-[#c20d65] px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#a30954] cursor-pointer">
            <i class="fas fa-print text-[11px]"></i>
            <span>{{ __('Print receipt') }}</span>
        </button>
    </div>

    {{-- Invoice / Receipt Card --}}
    <article class="overflow-hidden rounded-xl border border-pink-100 bg-white shadow-sm print:border-0 print:shadow-none">
        {{-- Magenta Header --}}
        <header class="px-4 py-4 text-white sm:px-6"
                style="background: linear-gradient(135deg, #9d0a4e 0%, #c80e62 60%, #a20c52 100%);">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-pink-100">
                        {{ $tenant->company_name ?? $tenant->name ?? __('ISP Management') }}
                    </p>
                    <h1 class="mt-0.5 text-lg font-extrabold tracking-tight sm:text-xl">{{ __('Payment receipt') }}</h1>
                    <p class="mt-1 text-xs text-pink-100">
                        {{ __('Receipt no.') }}:
                        <span class="font-mono font-bold text-white">{{ $receiptNo }}</span>
                    </p>
                </div>
                <span class="rounded-full bg-white/95 px-3 py-1 text-[11px] font-bold shadow-2xs {{ $isPending ? 'text-amber-700' : 'text-emerald-700' }}">
                    {{ $payment->status_badge['label'] }}
                </span>
            </div>
        </header>

        {{-- Customer & Payment Metadata --}}
        <div class="grid gap-3 border-b border-pink-100/80 bg-pink-50/30 px-4 py-4 sm:grid-cols-2 sm:px-6">
            <div class="rounded-lg border border-pink-100 bg-white p-3">
                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Received from') }}</p>
                <p class="mt-1 text-sm font-bold text-slate-900">{{ $customer->name ?? __('Customer') }}</p>
                <p class="mt-0.5 text-xs font-mono text-slate-500">ID: {{ $customer->customer_id ?? $customer->username ?? '—' }}</p>
                @if(!empty($customer->phone))
                    <p class="mt-0.5 text-xs font-mono text-slate-500">{{ $customer->phone }}</p>
                @endif
            </div>

            <div class="rounded-lg border border-pink-100 bg-white p-3 sm:text-right">
                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Payment date') }}</p>
                <p class="mt-1 text-sm font-bold text-slate-900">{{ $payment->paid_at?->format('d M Y, h:i A') ?? __('Pending') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ __('Method') }}: <span class="font-semibold text-slate-700">{{ $payment->payment_method_name }}</span></p>
                @if($invoice)
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('Billing period') }}: <span class="font-semibold text-slate-700">{{ $billingPeriod }}</span></p>
                @endif
            </div>
        </div>

        {{-- Line Items --}}
        <div class="px-4 py-4 sm:px-6">
            <div class="overflow-hidden rounded-lg border border-slate-200">
                <table class="w-full text-xs sm:text-sm">
                    <thead class="bg-slate-50 text-left text-[10px] uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5 font-bold">{{ __('Description') }}</th>
                            <th class="px-3 py-2.5 text-right font-bold">{{ __('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="px-3 py-3 text-slate-700">
                                <div class="font-semibold text-slate-900">
                                    {{ $invoice?->invoice_no ? __('Invoice :invoice', ['invoice' => $invoice->invoice_no]) : __('Internet service payment') }}
                                </div>
                                @if(!empty($payment->reference_no))
                                    <div class="mt-0.5 text-[11px] font-mono text-slate-400">{{ __('Reference') }}: {{ $payment->reference_no }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-right font-mono font-bold text-slate-900">
                                @currency($payment->amount)
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Totals Summary --}}
        <div class="border-t border-slate-100 bg-slate-50/60 px-4 py-4 sm:px-6">
            <dl class="ml-auto max-w-xs space-y-1.5 text-xs sm:text-sm">
                @if($invoice)
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">{{ __('Invoice total') }}</dt>
                        <dd class="font-mono font-semibold text-slate-800">@currency($invoice->total_payable)</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">{{ __('Paid to date') }}</dt>
                        <dd class="font-mono font-semibold text-slate-800">@currency($invoicePaid ?: $payment->amount)</dd>
                    </div>
                @endif
                <div class="flex items-center justify-between gap-4 border-t border-pink-200/80 pt-2 text-sm font-extrabold sm:text-base">
                    <dt class="text-slate-900">{{ __('Paid amount') }}</dt>
                    <dd class="font-mono text-[#c20d65]">@currency($payment->amount)</dd>
                </div>
            </dl>
        </div>

        @if($isPending)
            <div role="status" class="border-t border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 sm:px-6">
                {{ __('This gateway transaction is still pending. Please retry later or contact support if it does not update.') }}
            </div>
        @else
            <div class="border-t border-pink-100 bg-white px-4 py-3 text-center text-[11px] text-slate-400 sm:px-6">
                {{ __('Thank you for your payment.') }}
            </div>
        @endif
    </article>
</section>

@push('styles')
<style>
@media print {
    body { background: #fff !important; }
    nav, aside, footer, header:not(article header) { display: none !important; }
}
</style>
@endpush
@endsection
