@extends('customer-portal.layouts.app')
@section('title', __('Bill & Payment'))
@push('styles')
<style>
    body:has(.portal-billing) { background: linear-gradient(180deg,#f8fbff 0%,#f7fafc 70%,#eff6ff 100%); }
    body:has(.portal-billing)>div>header, body:has(.portal-billing)>div>nav { display:none; }
    body:has(.portal-billing) #portal-content { padding-top:0; }
    .portal-billing { color:#101b32; }
    .billing-brand { background:linear-gradient(145deg,#e6eeff,#f7fbff 80%); }
    .billing-current { background:linear-gradient(120deg,#edf7ff,#e3f1ff); }
    .billing-pay { background:linear-gradient(170deg,#1765cf,#003092 70%,#062480); }
    .billing-surface { box-shadow:0 2px 8px rgb(30 64 114 / 6%); }
    body:has(.portal-billing)>nav { background:#f9fbff; border-color:#e2e8f0; }
    body:has(.portal-billing)>nav>div { gap:3px; padding-top:5px; }
    body:has(.portal-billing)>nav a { font-size:11px; color:#334155; min-height:58px; }
    body:has(.portal-billing)>nav a[aria-current=page] { background:#dce9ff; color:#073e9c; }
    .billing-invoice-list:not([open])>summary { cursor:pointer; }
    @media(max-width:359px) { .billing-current { padding:10px; } .billing-current .billing-date { gap:4px; } .billing-current .billing-date svg { display:none; } }
</style>
@endpush
@section('content')
<section class="portal-billing space-y-3" aria-labelledby="bills-title">
    <div class="billing-brand relative -mx-3 flex items-center justify-between gap-2 overflow-hidden px-3 py-4 sm:mx-0 sm:rounded-lg sm:px-5">
        <svg class="pointer-events-none absolute inset-0 h-full w-full text-white/60" viewBox="0 0 400 80" preserveAspectRatio="none" aria-hidden="true"><path fill="currentColor" d="M400 0v80H0c110 0 146 0 205-45S320 0 400 0Z"/></svg>
        <div class="relative flex min-w-0 items-center gap-2.5"><x-customer-portal.icon name="wifi" class="h-11 w-11 shrink-0 text-blue-700"/><div class="min-w-0"><p class="truncate text-lg font-extrabold leading-tight text-blue-950">{{ $tenant->company_name ?: $tenant->name }}</p><p class="text-xs font-medium text-blue-950">{{ __('Customer Portal') }}</p></div></div>
        <div class="relative flex shrink-0 items-center gap-2"><a href="{{ route('customer.portal.clean.notifications', $tenant->slug) }}" class="relative flex size-10 items-center justify-center text-slate-800" aria-label="{{ __('Notifications') }}"><x-customer-portal.icon name="bell" class="size-6"/>@if($unreadCustomerNotifications > 0)<span class="absolute right-2 top-1 size-2.5 rounded-full bg-red-600" aria-hidden="true"></span>@endif</a><a href="{{ route('customer.portal.clean.profile', $tenant->slug) }}" class="flex size-10 items-center justify-center rounded-full bg-blue-100 text-blue-900" aria-label="{{ __('Profile') }}"><x-customer-portal.icon name="user" class="size-6"/></a></div>
    </div>
    <div class="flex items-center gap-3 py-2"><span class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-white to-blue-100 text-slate-800"><x-customer-portal.icon name="bill" class="size-7"/></span><div class="min-w-0"><h2 id="bills-title" class="text-[23px] font-extrabold leading-tight sm:text-3xl">{{ __('Bill & Payment') }}</h2><p class="mt-0.5 text-xs text-slate-600">{{ __('View bills and check payment history.') }}</p></div></div>

    @unless($hasFilters)
        <div class="billing-current relative overflow-hidden rounded-lg border border-blue-100 p-4">
            <svg class="pointer-events-none absolute bottom-0 right-0 h-28 w-full text-blue-200/45" viewBox="0 0 400 100" preserveAspectRatio="none" aria-hidden="true"><path fill="currentColor" d="M0 100V60C90 78 125 12 198 36S270 72 400 5v95Z"/><path fill="currentColor" opacity=".65" d="M0 100V76c82 4 130-18 200-46S302 85 400 13v87Z"/></svg>
            <div class="relative flex items-start justify-between gap-2"><h3 class="text-lg font-bold">{{ __('Current Bill') }}</h3>@if($currentInvoice)<span class="flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $currentInvoice->status_badge['class'] }}"><span class="size-2 rounded-full {{ $currentInvoice->status_badge['dot'] }}" aria-hidden="true"></span>{{ $currentInvoice->status_badge['label'] }}</span>@endif</div>
            <div class="relative mt-1 text-[34px] font-extrabold leading-tight tracking-tight tabular-nums sm:text-[44px]">@if($currentInvoice)@currency($currentInvoice->due_amount)@else<span class="text-xl">{{ __('No bills found') }}</span>@endif</div>
            <div class="relative mt-5 grid grid-cols-2 divide-x divide-blue-200/70">
                <div class="billing-date flex min-w-0 items-center gap-2 pr-2"><x-customer-portal.icon name="calendar" class="size-5 shrink-0 text-blue-950"/><div class="min-w-0"><p class="text-xs text-slate-600">{{ __('Due Date') }}</p><p class="text-xs font-bold {{ $currentInvoice && $currentInvoice->due_amount > 0 ? 'text-red-700' : 'text-slate-800' }}">{{ $currentInvoice?->due_date?->translatedFormat('d M, Y') ?? __('Not set') }}</p></div></div>
                <div class="billing-date flex min-w-0 items-center gap-2 pl-3"><x-customer-portal.icon name="calendar" class="size-5 shrink-0 text-blue-950"/><div class="min-w-0"><p class="text-xs text-slate-600">{{ __('Billing Period') }}</p><p class="text-xs font-semibold">{{ $billingPeriod ?? $currentInvoice?->formatted_month ?? __('Not set') }}</p></div></div>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2.5">
            @php($payable = $currentInvoice && $currentInvoice->due_amount > 0 && !in_array($currentInvoice->status, ['paid','cancelled'], true))
            @if($payable)<a href="#billing-methods" class="billing-pay flex min-h-11 items-center justify-center gap-1.5 rounded-lg px-2 py-2 text-sm font-bold text-white"><x-customer-portal.icon name="card" class="size-5 shrink-0"/>{{ __('Pay Now') }}</a>@else<button type="button" disabled class="billing-pay flex min-h-11 items-center justify-center gap-1.5 rounded-lg px-2 py-2 text-sm font-bold text-white opacity-50"><x-customer-portal.icon name="card" class="size-5 shrink-0"/>{{ __('Pay Now') }}</button>@endif
            @if($currentInvoice)<a href="{{ route('customer.portal.clean.invoice.receipt', [$tenant, $currentInvoice, 'download' => 1]) }}" class="flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-2 py-2 text-sm font-bold text-blue-950"><x-customer-portal.icon name="download" class="size-5 shrink-0"/>{{ __('Download Bill') }}</a>@else<button type="button" disabled class="flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-2 py-2 text-sm font-bold text-blue-950 opacity-50"><x-customer-portal.icon name="download" class="size-5 shrink-0"/>{{ __('Download Bill') }}</button>@endif
        </div>
        <section id="billing-methods" class="scroll-mt-4 rounded-lg border border-blue-100 bg-gradient-to-r from-slate-50 to-blue-50 p-2.5" aria-labelledby="billing-methods-title">
            <div class="flex items-center gap-2"><h3 id="billing-methods-title" class="shrink-0 text-sm font-bold">{{ __('Pay with') }}</h3><div class="grid min-w-0 flex-1 grid-cols-3 gap-1.5">
                @forelse($gateways as $slug => $gateway)
                    <div class="billing-surface flex min-w-0 flex-col items-center justify-center gap-1 rounded-lg border border-slate-100 bg-white px-1 py-2 text-center"><x-customer-portal.icon name="wallet" class="size-6 {{ match($slug) {'bkash'=>'text-pink-600','nagad'=>'text-orange-600','sslcommerz'=>'text-blue-600',default=>'text-violet-600'} }}"/><span class="break-words text-[11px] font-semibold">{{ $gateway['name'] }}</span></div>
                @empty<p class="col-span-3 text-xs text-slate-500">{{ __('No payment methods available') }}</p>@endforelse
            </div></div>
            @if($payable)<p class="mt-2 text-[11px] text-slate-600" role="status">{{ __('Online payment is not available') }}</p>@endif
        </section>
        <section class="space-y-2 border-t border-slate-200 pt-3" aria-labelledby="billing-history-title">
            <div class="flex items-center justify-between gap-2"><div class="flex items-center gap-2"><x-customer-portal.icon name="history" class="size-6 text-blue-700"/><h3 id="billing-history-title" class="text-lg font-bold">{{ __('Payment History') }}</h3></div><a href="{{ route('customer.portal.clean.payments', $tenant->slug) }}" class="flex min-h-10 items-center gap-1 text-xs font-semibold text-blue-800">{{ __('View All') }}<x-customer-portal.icon name="chevron" class="size-4"/></a></div>
            <div class="billing-surface divide-y divide-slate-100 rounded-lg border border-slate-100 bg-white">
                @forelse($recentPayments as $payment)
                    @php($paid = in_array(strtolower($payment->status ?? 'paid'), ['paid','completed','approved'], true))
                    <a href="{{ route('customer.portal.clean.payment', [$tenant, $payment]) }}" class="flex min-w-0 items-center gap-2.5 px-3 py-3"><span class="flex size-7 shrink-0 items-center justify-center rounded-full {{ $paid ? 'bg-green-600 text-white' : 'bg-slate-100 text-slate-500' }}"><x-customer-portal.icon :name="$paid ? 'check' : 'history'" class="size-4"/></span><div class="min-w-0 flex-1"><p class="text-base font-extrabold leading-tight tabular-nums">@currency($payment->amount)</p><p class="mt-0.5 text-xs text-slate-600">{{ $payment->paid_at?->translatedFormat('d M, Y') ?? __('Pending') }}</p></div><span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $payment->status_badge['class'] }}">{{ $paid ? __('Paid') : $payment->status_badge['label'] }}</span><x-customer-portal.icon name="bill" class="size-5 shrink-0 text-slate-700"/></a>
                @empty<p class="p-4 text-center text-xs text-slate-500">{{ __('No payment history found.') }}</p>@endforelse
            </div>
        </section>
    @endunless
    <details class="billing-invoice-list rounded-lg border border-slate-200 bg-white p-3" @if($hasFilters || $invoices->currentPage() > 1) open @endif>
    <summary class="text-sm font-bold text-blue-900">{{ __('All bills') }}</summary>
    <div class="mt-3 space-y-2">
    <form method="GET" class="grid grid-cols-1 gap-2 rounded-lg border border-slate-200 bg-white p-3 shadow-sm sm:grid-cols-[1fr_140px_auto_auto]"><label class="sr-only" for="invoice-search">{{ __('Search invoice') }}</label><input id="invoice-search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search invoice number') }}" class="h-9 rounded-md border border-slate-300 px-3 text-xs focus:border-cyan-600 focus:outline-none focus:ring-2 focus:ring-cyan-500/30"><label class="sr-only" for="invoice-status">{{ __('Status') }}</label><select id="invoice-status" name="status" class="h-9 rounded-md border border-slate-300 px-2 text-xs focus:border-cyan-600 focus:outline-none focus:ring-2 focus:ring-cyan-500/30"><option value="">{{ __('All statuses') }}</option>@foreach(['paid','partially_paid','unpaid','overdue','cancelled'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __($status === 'partially_paid' ? 'Partial' : ucfirst($status)) }}</option>@endforeach</select><button class="h-9 rounded-md bg-cyan-700 px-3 text-xs font-semibold text-white focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2">{{ __('Filter') }}</button><a href="{{ route('customer.portal.invoices', ['tenant' => $tenant->slug]) }}" class="flex h-9 items-center justify-center rounded-md border border-slate-300 px-3 text-xs font-semibold text-slate-600">{{ __('Reset') }}</a></form>
    @forelse($invoices as $invoice)<a href="{{ route('customer.portal.invoice', ['tenant' => $tenant->slug, 'invoice' => $invoice->id]) }}" class="block rounded-lg border border-slate-200 bg-white p-3 shadow-sm hover:border-cyan-300"><div class="flex items-center justify-between gap-3"><div><p class="text-xs font-bold text-slate-900">{{ $invoice->invoice_no }}</p><p class="mt-1 text-[11px] text-slate-500">{{ __('Due') }} {{ $invoice->due_date?->format('d M Y') ?? '—' }}</p></div><span class="rounded-md px-2 py-1 text-[10px] font-semibold {{ $invoice->status_badge['class'] }}">{{ $invoice->status_badge['label'] }}</span></div><div class="mt-3 flex items-end justify-between"><span class="text-xs text-slate-500">{{ __('Amount due') }}</span><span class="text-lg font-bold font-mono">@currency($invoice->due_amount)</span></div></a>@empty<div class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500"><i class="fas fa-receipt text-cyan-500"></i><p class="mt-2 font-semibold">{{ __('No bills found') }}</p><p class="mt-1 text-xs">{{ __('Try changing your filters.') }}</p></div>@endforelse
    @if($invoices->hasPages())<div>{{ $invoices->links() }}</div>@endif
    </div>
    </details>
</section>
@endsection
