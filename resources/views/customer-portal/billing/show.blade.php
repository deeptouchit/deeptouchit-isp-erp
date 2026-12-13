@extends('customer-portal.layouts.app')

@section('title', __('Invoice') . ' ' . $invoice->invoice_no)

@section('content')
@php
    $customer = $invoice->customer;
    $billingMonth = $invoice->billing_month;
    $billingPeriod = $billingMonth
        ? ($billingMonth instanceof \DateTimeInterface ? $billingMonth->format('F Y') : \Illuminate\Support\Carbon::parse($billingMonth)->format('F Y'))
        : '—';
    $isPaid = strtolower((string) $invoice->status) === 'paid' || (float) ($invoice->due_amount ?? 0) <= 0;
@endphp

<section class="space-y-3 pb-6">
    {{-- Top Action Bar --}}
    <div class="flex items-center justify-between gap-2 print:hidden">
        <a href="{{ route('customer.portal.invoices', ['tenant' => $tenant->slug]) }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-pink-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#c20d65] shadow-2xs transition hover:bg-pink-50">
            <i class="fas fa-arrow-left text-[11px]"></i>
            <span>{{ __('Back to bills') }}</span>
        </a>
        <div class="flex items-center gap-2">
            <a href="{{ route('customer.portal.invoice.receipt', [$tenant, $invoice, 'download' => 1]) }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-pink-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#c20d65] shadow-2xs transition hover:bg-pink-50">
                <i class="fas fa-download text-[11px]"></i>
                <span>{{ __('Download receipt') }}</span>
            </a>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-[#c20d65] px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#a30954] cursor-pointer">
                <i class="fas fa-print text-[11px]"></i>
                <span>{{ __('Print') }}</span>
            </button>
        </div>
    </div>

    {{-- Invoice Card --}}
    <article class="overflow-hidden rounded-xl border border-pink-100 bg-white shadow-sm print:border-0 print:shadow-none">
        {{-- Magenta Header --}}
        <header class="px-4 py-4 text-white sm:px-6"
                style="background: linear-gradient(135deg, #9d0a4e 0%, #c80e62 60%, #a20c52 100%);">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-pink-100">
                        {{ $tenant->company_name ?? $tenant->name ?? __('ISP Management') }}
                    </p>
                    <h1 class="mt-0.5 text-lg font-extrabold tracking-tight sm:text-xl">{{ __('Invoice') }}</h1>
                    <p class="mt-1 text-xs text-pink-100">
                        {{ __('Invoice no.') }}:
                        <span class="font-mono font-bold text-white">{{ $invoice->invoice_no }}</span>
                    </p>
                </div>
                <span class="rounded-full bg-white/95 px-3 py-1 text-[11px] font-bold shadow-2xs {{ $isPaid ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ $invoice->status_badge['label'] }}
                </span>
            </div>
        </header>

        {{-- Customer & Invoice Metadata --}}
        <div class="grid gap-3 border-b border-pink-100/80 bg-pink-50/30 px-4 py-4 sm:grid-cols-2 sm:px-6">
            <div class="rounded-lg border border-pink-100 bg-white p-3">
                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Billed to') }}</p>
                <p class="mt-1 text-sm font-bold text-slate-900">{{ $customer->name ?? __('Customer') }}</p>
                <p class="mt-0.5 text-xs font-mono text-slate-500">ID: {{ $customer->customer_id ?? $customer->username ?? '—' }}</p>
                @if(!empty($customer->phone))
                    <p class="mt-0.5 text-xs font-mono text-slate-500">{{ $customer->phone }}</p>
                @endif
            </div>

            <div class="rounded-lg border border-pink-100 bg-white p-3 sm:text-right">
                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Invoice details') }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ __('Billing period') }}: <span class="font-bold text-slate-900">{{ $billingPeriod }}</span></p>
                <p class="mt-0.5 text-xs text-slate-500">{{ __('Issue date') }}: <span class="font-semibold text-slate-700">{{ $invoice->issue_date?->format('d M Y') ?? '—' }}</span></p>
                <p class="mt-0.5 text-xs text-slate-500">{{ __('Due date') }}: <span class="font-semibold text-slate-700">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</span></p>
            </div>
        </div>

        {{-- Totals Summary --}}
        <div class="bg-slate-50/60 px-4 py-4 sm:px-6">
            <dl class="ml-auto max-w-xs space-y-1.5 text-xs sm:text-sm">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-500">{{ __('Invoice total') }}</dt>
                    <dd class="font-mono font-semibold text-slate-800">@currency($invoice->total_payable ?? $invoice->amount ?? 0)</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-500">{{ __('Paid amount') }}</dt>
                    <dd class="font-mono font-semibold text-emerald-700">@currency($invoice->paid_amount ?? 0)</dd>
                </div>
                <div class="flex items-center justify-between gap-4 border-t border-pink-200/80 pt-2 text-sm font-extrabold sm:text-base">
                    <dt class="text-slate-900">{{ __('Amount due') }}</dt>
                    <dd class="font-mono text-[#c20d65]">@currency($invoice->due_amount ?? 0)</dd>
                </div>
            </dl>
        </div>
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
