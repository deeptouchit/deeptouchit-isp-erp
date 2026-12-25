@extends('customer-portal.layouts.app')

@section('title', __('Payment Checkout'))

@section('hero')
<div class="flex items-center justify-between gap-3 pb-1">
    <div class="min-w-0 flex items-center gap-2.5">
        <a href="{{ route('customer.portal.clean.invoices', ['tenant' => $tenant->slug]) }}"
           aria-label="{{ __('Back') }}"
           class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 border border-white/25 text-white flex items-center justify-center transition flex-shrink-0">
            <i class="fas fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0">
            <h2 class="text-lg sm:text-xl font-extrabold text-white tracking-tight truncate">{{ __('Payment Checkout') }}</h2>
            <p class="text-[11px] text-pink-100/95 font-mono truncate">#{{ $invoice->invoice_no }}</p>
        </div>
    </div>
    <div class="text-right flex-shrink-0">
        <span class="block text-[10px] text-pink-100/90 uppercase font-bold">{{ __('Payable') }}</span>
        <span class="text-base sm:text-lg font-extrabold font-mono text-white">@currency($intent->amount)</span>
    </div>
</div>
@endsection

@section('content')
@php
    $zoneName = $customer?->zone?->name
        ?? (is_string($customer?->getRawOriginal('zone')) && $customer?->getRawOriginal('zone') !== '' ? $customer->getRawOriginal('zone') : '—');
    $packagePrice = $customer?->monthly_bill ?? ($customer?->package?->price ?? $invoice->total_payable ?? $invoice->amount ?? $intent->amount);
@endphp

<section>
    <form method="POST"
          action="{{ route('customer.portal.clean.payment.confirm', ['tenant' => $tenant->slug, 'intent' => $intent->id]) }}"
          class="rounded-2xl bg-white border border-pink-100/90 p-4 sm:p-5 shadow-md space-y-4">
        @csrf
        <input type="hidden" id="checkout-selected-gateway" name="gateway" value="{{ $intent->gateway }}">

        {{-- Invoice & Customer Summary --}}
        <div class="space-y-3">
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-pink-100">
                <p class="text-xs font-extrabold text-slate-900 flex items-center gap-1.5">
                    <i class="fas fa-file-invoice text-[#d80e6e]"></i>
                    <span>{{ __('Invoice Details') }}</span>
                </p>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-pink-50 text-[#d80e6e] border border-pink-200 capitalize">
                    {{ __($invoice->status_badge['label'] ?? ucfirst((string) $invoice->status)) }}
                </span>
            </div>

            <dl class="divide-y divide-slate-100 text-xs">
                <div class="flex items-center justify-between gap-3 py-1.5">
                    <dt class="text-slate-500">{{ __('ID') }}</dt>
                    <dd class="font-bold font-mono text-slate-800">{{ $customer?->customer_id ?? '—' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-1.5">
                    <dt class="text-slate-500">{{ __('Customer') }}</dt>
                    <dd class="font-bold text-slate-800 text-right truncate">{{ $customer?->name ?? '—' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-1.5">
                    <dt class="text-slate-500">{{ __('Mobile') }}</dt>
                    <dd class="font-bold font-mono text-slate-800">{{ $customer?->phone ?: '—' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-1.5">
                    <dt class="text-slate-500">{{ __('Reseller') }}</dt>
                    <dd class="font-semibold text-slate-800 text-right truncate">{{ $customer?->reseller?->name ?? __('Direct ISP') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-1.5">
                    <dt class="text-slate-500">{{ __('Area / Zone') }}</dt>
                    <dd class="font-semibold text-slate-800 text-right truncate">{{ $zoneName }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-1.5">
                    <dt class="text-slate-500">{{ __('Date') }}</dt>
                    <dd class="font-semibold text-slate-700">{{ $invoice->issue_date?->format('d M Y') ?? '—' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-1.5">
                    <dt class="text-slate-500">{{ __('Invoice') }}</dt>
                    <dd class="font-bold font-mono text-slate-800">#{{ $invoice->invoice_no }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-1.5">
                    <dt class="text-slate-500">{{ __('Billing Month') }}</dt>
                    <dd class="font-semibold font-mono text-slate-800">{{ $invoice->billing_month ?: ($invoice->issue_date?->format('M Y') ?? '—') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-1.5">
                    <dt class="text-slate-500">{{ __('Package') }}</dt>
                    <dd class="font-semibold text-slate-800 text-right truncate">{{ $customer?->package_display_name ?: '—' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-1.5">
                    <dt class="text-slate-500">{{ __('Price') }}</dt>
                    <dd class="font-bold font-mono text-slate-800">@currency($packagePrice)</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-1.5">
                    <dt class="text-slate-500">{{ __('Due') }}</dt>
                    <dd class="font-bold font-mono text-[#c20d65]">@currency($invoice->due_amount ?? $intent->amount)</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-1.5">
                    <dt class="text-slate-500">{{ __('Subtotal') }}</dt>
                    <dd class="font-bold font-mono text-slate-800">@currency($invoice->amount ?? $invoice->total_payable ?? $intent->amount)</dd>
                </div>
                <div class="flex items-center justify-between gap-3 pt-2">
                    <dt class="font-extrabold text-slate-900">{{ __('Total Amount') }}</dt>
                    <dd class="font-extrabold font-mono text-[#c20d65] text-sm">@currency($invoice->total_payable ?? $intent->amount)</dd>
                </div>
            </dl>
        </div>

        {{-- Select Payment Method --}}
        @if(!empty($gateways))
            <div class="space-y-2 pt-2 border-t border-pink-100">
                <p class="text-xs font-extrabold text-slate-800">{{ __('Select Payment Method') }}</p>
                <div class="grid grid-cols-3 gap-2" id="checkout-gateway-grid">
                    @foreach($gateways as $gwSlug => $gw)
                        @php($isSelected = strtolower((string) $gwSlug) === strtolower((string) $intent->gateway))
                        <button type="button"
                                data-checkout-gw="{{ $gwSlug }}"
                                class="checkout-gw-btn relative rounded-xl px-1.5 py-2 flex flex-col items-center justify-center gap-1 text-[10.5px] font-bold transition cursor-pointer {{ $isSelected ? 'bg-[#fff5fa] border-2 border-[#ec0075] text-slate-900 shadow-xs' : 'bg-white border border-pink-100 text-slate-700 hover:border-pink-200' }}">
                            @if(!empty($gw['logo_url']))
                                <img src="{{ $gw['logo_url'] }}" alt="{{ $gw['name'] }}" class="h-6 w-auto object-contain">
                            @endif
                            <span class="truncate max-w-full">{{ $gw['name'] ?? strtoupper($gwSlug) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <button type="submit"
                class="w-full h-11 rounded-xl bg-gradient-to-r from-[#d80e6e] to-[#a9106b] hover:opacity-95 text-white text-xs sm:text-sm font-extrabold shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
            <i class="fas fa-paper-plane text-xs"></i>
            <span>{{ __('Pay Now') }} (@currency($intent->amount))</span>
        </button>
    </form>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var hiddenInput = document.getElementById('checkout-selected-gateway');
    var buttons = document.querySelectorAll('.checkout-gw-btn');
    if (!hiddenInput || !buttons.length) return;

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var gw = btn.getAttribute('data-checkout-gw');
            if (!gw) return;
            hiddenInput.value = gw;
            buttons.forEach(function (other) {
                var active = other === btn;
                other.classList.toggle('bg-[#fff5fa]', active);
                other.classList.toggle('border-2', active);
                other.classList.toggle('border-[#ec0075]', active);
                other.classList.toggle('text-slate-900', active);
                other.classList.toggle('shadow-xs', active);
                other.classList.toggle('bg-white', !active);
                other.classList.toggle('border', !active);
                other.classList.toggle('border-pink-100', !active);
                other.classList.toggle('text-slate-700', !active);
            });
        });
    });
});
</script>
@endpush
