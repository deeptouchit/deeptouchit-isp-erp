@extends('customer-portal.layouts.app')
@section('title', __('Payments'))
@section('content')
<section class="space-y-3" aria-labelledby="payments-title">
<div><p class="text-xs font-semibold text-cyan-600">{{ __('Billing') }}</p><h2 id="payments-title" class="text-xl font-bold">{{ __('Payment history') }}</h2></div>
@forelse($payments as $payment)
<a href="{{ route('customer.portal.payment', [$tenant, $payment]) }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white p-3 shadow-sm hover:border-cyan-300"><div><p class="text-xs font-bold">{{ $payment->invoice_no ?? __('Payment #:id', ['id' => $payment->id]) }}</p><p class="mt-1 text-[11px] text-slate-500">{{ $payment->paid_at?->format('d M Y, h:i A') ?? __('Pending') }} · {{ $payment->payment_method_name }}</p></div><div class="text-right"><p class="font-bold font-mono">@currency($payment->amount)</p><span class="text-[10px] font-semibold {{ $payment->status_badge['class'] }}">{{ $payment->status_badge['label'] }}</span></div></a>
@empty
<div class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">{{ __('No payment history found.') }}</div>
@endforelse
@if($payments->hasPages())<div>{{ $payments->links() }}</div>@endif
</section>
@endsection
