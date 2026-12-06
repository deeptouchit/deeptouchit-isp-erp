@extends('customer-portal.layouts.app')

@section('title', __('Payment Checkout'))

@section('hero')
<div class="flex items-center justify-between gap-3 pb-1">
    <div class="min-w-0 flex items-center gap-2.5">
        <a href="{{ route('customer.portal.invoices', ['tenant' => $tenant->slug]) }}"
           aria-label="{{ __('Back') }}"
           class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 border border-white/25 text-white flex items-center justify-center transition flex-shrink-0">
            <i class="fas fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0">
            <h2 class="text-lg sm:text-xl font-extrabold text-white tracking-tight truncate">{{ __('Payment Checkout') }}</h2>
            <p class="text-[11px] text-pink-100/95 font-mono truncate">{{ __('Invoice') }} #{{ $invoice->invoice_no }}</p>
        </div>
    </div>
    <div class="text-right flex-shrink-0">
        <span class="block text-[10px] text-pink-100/90 uppercase font-bold">{{ __('Payable') }}</span>
        <span class="text-base sm:text-lg font-extrabold font-mono text-white">@currency($intent->amount)</span>
    </div>
</div>
@endsection

@section('content')
<section class="space-y-3.5">
    {{-- 1. Professional Invoice Details Summary --}}
    <div class="rounded-2xl bg-white border border-pink-100/90 p-4 shadow-md space-y-3">
        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-pink-100">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-pink-50 text-[#d80e6e] flex items-center justify-center text-xs">
                    <i class="fas fa-file-invoice"></i>
                </span>
                <div>
                    <p class="text-xs font-extrabold text-slate-900 leading-tight">{{ __('Invoice Details') }}</p>
                    <p class="text-[10.5px] text-slate-500 font-mono">#{{ $invoice->invoice_no }}</p>
                </div>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-pink-50 text-[#d80e6e] border border-pink-200 capitalize">
                {{ __($invoice->status_badge['label'] ?? ucfirst((string) $invoice->status)) }}
            </span>
        </div>

        <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
            @if(!empty($customer))
                <div>
                    <dt class="text-[10px] text-slate-400 uppercase font-semibold">{{ __('Customer') }}</dt>
                    <dd class="font-bold text-slate-800 truncate">{{ $customer->name }}</dd>
                </div>
                <div class="text-right">
                    <dt class="text-[10px] text-slate-400 uppercase font-semibold">{{ __('Customer ID') }}</dt>
                    <dd class="font-bold font-mono text-slate-800">{{ $customer->customer_id }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] text-slate-400 uppercase font-semibold">{{ __('Package') }}</dt>
                    <dd class="font-semibold text-slate-800 truncate">{{ $customer->package_display_name ?: '—' }}</dd>
                </div>
                <div class="text-right">
                    <dt class="text-[10px] text-slate-400 uppercase font-semibold">{{ __('Billing Month') }}</dt>
                    <dd class="font-semibold font-mono text-slate-800">{{ $invoice->billing_month ?: ($invoice->issue_date?->format('M Y') ?? '—') }}</dd>
                </div>
            @endif
            <div>
                <dt class="text-[10px] text-slate-400 uppercase font-semibold">{{ __('Issue Date') }}</dt>
                <dd class="font-semibold text-slate-700">{{ $invoice->issue_date?->format('d M Y') ?? '—' }}</dd>
            </div>
            <div class="text-right">
                <dt class="text-[10px] text-slate-400 uppercase font-semibold">{{ __('Due Date') }}</dt>
                <dd class="font-bold text-slate-800">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</dd>
            </div>
        </dl>

        <div class="rounded-xl bg-slate-50/80 border border-slate-200/70 p-3 space-y-1.5 text-xs">
            <div class="flex items-center justify-between">
                <span class="text-slate-500">{{ __('Subtotal') }}</span>
                <span class="font-semibold font-mono text-slate-800">@currency($invoice->subtotal ?? $invoice->total_amount ?? $intent->amount)</span>
            </div>
            @if((float) ($invoice->discount_amount ?? 0) > 0)
                <div class="flex items-center justify-between">
                    <span class="text-slate-500">{{ __('Discount') }}</span>
                    <span class="font-semibold font-mono text-emerald-700">-@currency($invoice->discount_amount)</span>
                </div>
            @endif
            @if((float) ($invoice->vat_amount ?? 0) > 0)
                <div class="flex items-center justify-between">
                    <span class="text-slate-500">{{ __('VAT / Tax') }}</span>
                    <span class="font-semibold font-mono text-slate-800">+@currency($invoice->vat_amount)</span>
                </div>
            @endif
            <div class="flex items-center justify-between pt-1.5 border-t border-slate-200/80">
                <span class="font-bold text-slate-700">{{ __('Total Amount') }}</span>
                <span class="font-bold font-mono text-slate-900">@currency($invoice->total_amount ?? $intent->amount)</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-500">{{ __('Paid') }}</span>
                <span class="font-bold font-mono text-emerald-700">@currency($invoice->paid_amount ?? 0)</span>
            </div>
            <div class="flex items-center justify-between pt-1.5 border-t border-pink-200/80">
                <span class="font-extrabold text-slate-900">{{ __('Amount Due') }}</span>
                <span class="font-extrabold font-mono text-[#c20d65] text-sm">@currency($invoice->due_amount ?? $intent->amount)</span>
            </div>
        </div>
    </div>

    {{-- 2. Gateway Selection & Payment Confirmation --}}
    <form method="POST" action="{{ route('customer.portal.payment.confirm', ['tenant' => $tenant->slug, 'intent' => $intent->id]) }}" class="rounded-2xl bg-white border border-pink-100/90 p-4 shadow-sm space-y-4">
        @csrf
        <input type="hidden" id="checkout-selected-gateway" name="gateway" value="{{ $intent->gateway }}">

        @if(!empty($gateways))
            <div class="space-y-2">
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

        <div>
            <label for="transaction_reference" class="block text-xs font-bold text-slate-700 mb-1">
                {{ __('Transaction ID / Reference (Optional)') }}
            </label>
            <input id="transaction_reference"
                   name="transaction_reference"
                   type="text"
                   maxlength="100"
                   placeholder="{{ __('Enter TrxID if already paid, or leave blank to auto-generate') }}"
                   class="w-full h-10 px-3 rounded-xl border border-slate-200 focus:border-[#d80e6e] focus:ring-2 focus:ring-pink-100 text-xs font-mono text-slate-900 outline-none" />
        </div>

        <button type="submit"
                class="w-full h-11 rounded-xl bg-gradient-to-r from-[#d80e6e] to-[#a9106b] hover:opacity-95 text-white text-xs sm:text-sm font-extrabold shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
            <i class="fas fa-lock text-xs"></i>
            <span>{{ __('Confirm & Complete Payment') }} (@currency($intent->amount))</span>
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
