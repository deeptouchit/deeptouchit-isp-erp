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
    {{-- 1. Invoice Details Summary --}}
    <div class="rounded-2xl bg-white border border-pink-100/90 p-4 shadow-md space-y-2.5">
        <div class="flex items-center justify-between gap-2 pb-2 border-b border-pink-100">
            <p class="text-xs font-extrabold text-slate-900 flex items-center gap-1.5">
                <i class="fas fa-file-invoice text-[#d80e6e]"></i>
                <span>{{ __('Invoice Details') }}</span>
            </p>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-pink-50 text-[#d80e6e] border border-pink-200 capitalize">
                {{ __($invoice->status_badge['label'] ?? ucfirst((string) $invoice->status)) }}
            </span>
        </div>

        <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
            <div>
                <dt class="text-[10.5px] text-slate-400">{{ __('Invoice No') }}</dt>
                <dd class="font-bold font-mono text-slate-800">{{ $invoice->invoice_no }}</dd>
            </div>
            <div class="text-right">
                <dt class="text-[10.5px] text-slate-400">{{ __('Due Date') }}</dt>
                <dd class="font-bold text-slate-800">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-[10.5px] text-slate-400">{{ __('Total Amount') }}</dt>
                <dd class="font-bold font-mono text-slate-800">@currency($invoice->total_amount ?? $intent->amount)</dd>
            </div>
            <div class="text-right">
                <dt class="text-[10.5px] text-slate-400">{{ __('Paid') }}</dt>
                <dd class="font-bold font-mono text-emerald-700">@currency($invoice->paid_amount ?? 0)</dd>
            </div>
        </dl>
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
