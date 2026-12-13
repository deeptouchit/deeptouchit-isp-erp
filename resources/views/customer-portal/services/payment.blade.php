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
@endphp
<section class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('customer.portal.payments', $tenant) }}" class="text-xs font-semibold text-cyan-700 hover:text-cyan-800">← {{ __('Back to payments') }}</a>
        <button type="button" onclick="window.print()" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 print:hidden">{{ __('Print receipt') }}</button>
    </div>
    <article class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm print:border-0 print:shadow-none">
        <header class="border-b border-slate-200 bg-slate-50 px-4 py-4 sm:px-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-cyan-700">{{ $tenant->name ?? __('ISP Management') }}</p>
                    <h1 class="mt-1 text-xl font-bold text-slate-900">{{ __('Payment receipt') }}</h1>
                    <p class="mt-1 text-xs text-slate-500">{{ __('Receipt no.') }}: <span class="font-mono font-semibold text-slate-700">{{ $payment->reference_no ?: 'PAY-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT) }}</span></p>
                </div>
                <span class="rounded-md px-2.5 py-1.5 text-[10px] font-bold {{ $payment->status_badge['class'] }}">{{ $payment->status_badge['label'] }}</span>
            </div>
        </header>
        <div class="grid gap-4 px-4 py-5 sm:grid-cols-2 sm:px-6">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Received from') }}</p>
                <p class="mt-1 text-sm font-bold text-slate-900">{{ $customer->name ?? __('Customer') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $customer->customer_id ?? $customer->username ?? '—' }}</p>
                @if($customer->phone)<p class="text-xs text-slate-500">{{ $customer->phone }}</p>@endif
            </div>
            <div class="sm:text-right">
                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Payment date') }}</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $payment->paid_at?->format('d M Y, h:i A') ?? __('Pending') }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ __('Method') }}: {{ $payment->payment_method_name }}</p>
            </div>
        </div>
        <div class="mx-4 overflow-x-auto border-y border-slate-200 sm:mx-6">
            <table class="w-full min-w-[520px] text-sm">
                <thead class="text-left text-[10px] uppercase tracking-wide text-slate-400"><tr><th class="py-2 font-bold">{{ __('Description') }}</th><th class="py-2 text-right font-bold">{{ __('Amount') }}</th></tr></thead>
                <tbody><tr class="border-t border-slate-100"><td class="py-3 text-slate-700">{{ $invoice?->invoice_no ? __('Invoice :invoice', ['invoice' => $invoice->invoice_no]) : __('Internet service payment') }}</td><td class="py-3 text-right font-mono font-bold text-slate-900">@currency($payment->amount)</td></tr></tbody>
            </table>
        </div>
        <div class="grid gap-4 px-4 py-5 sm:grid-cols-2 sm:px-6">
            <div class="space-y-2 text-xs text-slate-500">
                @if($invoice)
                    <p>{{ __('Billing period') }}: <span class="font-semibold text-slate-700">{{ $billingPeriod }}</span></p>
                    <p>{{ __('Reference') }}: <span class="font-mono font-semibold text-slate-700">{{ $payment->reference_no ?: '—' }}</span></p>
                @endif
            </div>
            <dl class="space-y-2 text-sm sm:text-right">
                @if($invoice)
                    <div class="flex justify-between gap-4 sm:justify-end"><dt class="text-slate-500">{{ __('Invoice total') }}</dt><dd class="font-mono font-semibold">@currency($invoice->total_payable)</dd></div>
                    <div class="flex justify-between gap-4 sm:justify-end"><dt class="text-slate-500">{{ __('Paid to date') }}</dt><dd class="font-mono font-semibold">@currency($invoicePaid ?: $payment->amount)</dd></div>
                @endif
                <div class="flex justify-between gap-4 border-t border-slate-200 pt-2 text-base font-bold sm:justify-end"><dt>{{ __('Paid amount') }}</dt><dd class="font-mono text-cyan-700">@currency($payment->amount)</dd></div>
            </dl>
        </div>
        @if($isPending)
            <div role="status" class="border-t border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 sm:px-6">{{ __('This gateway transaction is still pending. Please retry later or contact support if it does not update.') }}</div>
        @else
            <footer class="border-t border-slate-100 px-4 py-3 text-center text-[11px] text-slate-400 sm:px-6">{{ __('Thank you for your payment.') }}</footer>
        @endif
    </article>
</section>
@push('styles')
<style>@media print { body { background: #fff !important; } nav, aside, header:not(article header) { display: none !important; } }</style>
@endpush
@endsection
