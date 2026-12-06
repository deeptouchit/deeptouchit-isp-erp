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
</div>
@endsection

@section('content')
<section class="space-y-3.5">
    <div class="rounded-2xl bg-white border border-pink-100/90 p-4 sm:p-5 shadow-md space-y-4">
        <div class="flex items-center justify-between gap-3 pb-3 border-b border-pink-100">
            <div class="flex items-center gap-3 min-w-0">
                @if(!empty($gatewayInfo['logo_url']))
                    <img src="{{ $gatewayInfo['logo_url'] }}" alt="{{ $gatewayInfo['name'] }}" class="h-8 w-auto object-contain flex-shrink-0">
                @endif
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-slate-900 truncate">{{ $gatewayInfo['name'] ?? strtoupper($intent->gateway) }}</p>
                    <p class="text-[11px] text-slate-500">{{ __('Selected Payment Gateway') }}</p>
                </div>
            </div>
            <div class="text-right flex-shrink-0">
                <p class="text-[10.5px] text-slate-500">{{ __('Payable Amount') }}</p>
                <p class="text-lg font-extrabold font-mono text-[#c20d65]">@currency($intent->amount)</p>
            </div>
        </div>

        <div class="rounded-xl bg-pink-50/40 border border-pink-100 p-3 text-xs space-y-2">
            <p class="font-extrabold text-slate-800 flex items-center gap-1.5">
                <i class="fas fa-file-invoice text-[#d80e6e]"></i>
                <span>{{ __('Invoice Details') }}</span>
            </p>
            <dl class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-[11.5px]">
                <div>
                    <dt class="text-slate-400">{{ __('Invoice No') }}</dt>
                    <dd class="font-bold font-mono text-slate-800">{{ $invoice->invoice_no }}</dd>
                </div>
                <div class="text-right">
                    <dt class="text-slate-400">{{ __('Status') }}</dt>
                    <dd class="font-bold capitalize text-[#d80e6e]">{{ __($invoice->status_badge['label'] ?? ucfirst((string) $invoice->status)) }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">{{ __('Issue Date') }}</dt>
                    <dd class="font-semibold text-slate-700">{{ $invoice->issue_date?->format('d M Y') ?? '—' }}</dd>
                </div>
                <div class="text-right">
                    <dt class="text-slate-400">{{ __('Due Date') }}</dt>
                    <dd class="font-semibold text-slate-700">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">{{ __('Total Amount') }}</dt>
                    <dd class="font-bold font-mono text-slate-800">@currency($invoice->total_amount ?? $intent->amount)</dd>
                </div>
                <div class="text-right">
                    <dt class="text-slate-400">{{ __('Paid') }}</dt>
                    <dd class="font-bold font-mono text-emerald-700">@currency($invoice->paid_amount ?? 0)</dd>
                </div>
            </dl>
        </div>

        <form method="POST" action="{{ route('customer.portal.payment.confirm', ['tenant' => $tenant->slug, 'intent' => $intent->id]) }}" class="space-y-3.5">
            @csrf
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
                    class="w-full h-11 rounded-xl bg-gradient-to-r from-[#d80e6e] to-[#a9106b] hover:opacity-95 text-white text-xs font-extrabold shadow-sm transition cursor-pointer">
                <i class="fas fa-lock mr-1.5"></i>{{ __('Confirm & Complete Payment') }}
            </button>
        </form>
    </div>
</section>
@endsection
