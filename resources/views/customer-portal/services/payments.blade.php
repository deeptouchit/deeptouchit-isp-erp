@extends('customer-portal.layouts.app')

@section('title', __('Payments'))

@section('hero')
<div class="flex items-center gap-3 pb-4">
    <div class="w-12 h-12 rounded-full bg-white/20 border-2 border-white/70 text-white flex items-center justify-center text-lg shadow-sm flex-shrink-0">
        <i class="fas fa-receipt"></i>
    </div>
    <div class="min-w-0">
        <p class="text-[11px] text-pink-100/95 leading-tight">{{ __('Billing & Transactions') }}</p>
        <h2 id="payments-title" class="text-base sm:text-lg font-extrabold text-white truncate leading-snug">{{ __('Payment History') }}</h2>
        <p class="text-[11px] text-pink-100/90">{{ __('View all your completed and pending payments') }}</p>
    </div>
</div>
@endsection

@section('content')
<section class="space-y-3" aria-labelledby="payments-title">
    <div class="rounded-2xl bg-white p-3.5 shadow-md border border-pink-100/80 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-bold text-slate-800">{{ __('All Payments') }}</p>
            <p class="text-[11px] text-slate-500">{{ __(':count records found', ['count' => $payments->total()]) }}</p>
        </div>

        <a href="{{ route('customer.portal.clean.invoices', ['tenant' => $tenant->slug]) }}"
           class="inline-flex items-center justify-center gap-1.5 rounded-full bg-gradient-to-r from-[#e10b72] to-[#b50966] hover:opacity-95 text-white text-[11px] font-bold px-3.5 py-2 shadow-sm transition whitespace-nowrap">
            <i class="fas fa-file-invoice text-[10px]"></i>
            <span>{{ __('Pay Bill') }}</span>
        </a>
    </div>

    @forelse($payments as $payment)
        <a href="{{ route('customer.portal.clean.payment', [$tenant, $payment]) }}"
           class="flex items-center justify-between gap-3 rounded-2xl border border-pink-100/80 bg-white p-3.5 shadow-sm hover:border-pink-300 transition">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-pink-50 text-[#c20d65] flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-wallet text-sm"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-800 truncate">
                        {{ $payment->invoice_no ?? __('Payment #:id', ['id' => $payment->id]) }}
                    </p>
                    <p class="mt-0.5 text-[11px] text-slate-500 truncate">
                        {{ $payment->paid_at?->format('d M Y, h:i A') ?? __('Pending') }} · {{ $payment->payment_method_name }}
                    </p>
                </div>
            </div>

            <div class="text-right flex-shrink-0">
                <p class="text-sm font-extrabold font-mono text-[#c20d65]">@currency($payment->amount)</p>
                <span class="inline-block mt-0.5 text-[10px] font-semibold {{ $payment->status_badge['class'] }}">
                    {{ $payment->status_badge['label'] }}
                </span>
            </div>
        </a>
    @empty
        <div class="rounded-2xl bg-white border border-dashed border-pink-200 p-8 text-center shadow-sm">
            <div class="w-12 h-12 rounded-2xl bg-pink-50 text-[#c20d65] flex items-center justify-center mx-auto mb-3">
                <i class="fas fa-receipt text-lg"></i>
            </div>
            <p class="text-sm font-bold text-slate-700">{{ __('No payment history found.') }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ __('Your completed bill payments will appear here.') }}</p>
        </div>
    @endforelse

    @if($payments->hasPages())
        <div class="pt-1">
            {{ $payments->links() }}
        </div>
    @endif
</section>
@endsection
