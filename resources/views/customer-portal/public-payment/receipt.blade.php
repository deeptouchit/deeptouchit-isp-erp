<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Payment Receipt') }} - {{ $tenant->company_name ?? $tenant->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased flex items-center justify-center p-3 sm:p-6">
@php
    $payAgainUrl = $isSlugRoute
        ? route('public.payment.slug.index', ['tenant' => $tenant->slug])
        : route('public.payment.index');
@endphp

<main class="w-full max-w-md bg-white rounded-lg border border-slate-200 shadow-sm p-5 space-y-4">
    <div class="text-center space-y-1 pb-3 border-b border-slate-100">
        <div class="w-11 h-11 mx-auto rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg font-bold">
            &#10003;
        </div>
        <h1 class="text-base font-bold text-slate-900">{{ __('Payment Successful') }}</h1>
        <p class="text-xs text-slate-500">{{ $tenant->company_name ?? $tenant->name }}</p>
    </div>

    <dl class="divide-y divide-slate-100 text-xs">
        <div class="flex items-center justify-between py-2">
            <dt class="text-slate-500">{{ __('Receipt No') }}</dt>
            <dd class="font-bold font-mono text-slate-900">{{ $payment->invoice_no }}</dd>
        </div>
        <div class="flex items-center justify-between py-2">
            <dt class="text-slate-500">{{ __('Invoice No') }}</dt>
            <dd class="font-semibold font-mono text-slate-800">{{ $payment->invoice?->invoice_no ?? '—' }}</dd>
        </div>
        <div class="flex items-center justify-between py-2">
            <dt class="text-slate-500">{{ __('Customer ID') }}</dt>
            <dd class="font-semibold font-mono text-slate-800">{{ $payment->customer?->customer_id ?? '—' }}</dd>
        </div>
        <div class="flex items-center justify-between py-2">
            <dt class="text-slate-500">{{ __('Package') }}</dt>
            <dd class="font-semibold text-slate-800">{{ $payment->customer?->package?->name ?? '—' }}</dd>
        </div>
        <div class="flex items-center justify-between py-2">
            <dt class="text-slate-500">{{ __('Payment Method') }}</dt>
            <dd class="font-semibold uppercase text-slate-800">{{ $payment->payment_method }}</dd>
        </div>
        <div class="flex items-center justify-between py-2">
            <dt class="text-slate-500">{{ __('Transaction ID') }}</dt>
            <dd class="font-mono text-slate-800">{{ $payment->transaction_id ?: '—' }}</dd>
        </div>
        <div class="flex items-center justify-between py-2">
            <dt class="text-slate-500">{{ __('Paid At') }}</dt>
            <dd class="text-slate-700">{{ $payment->paid_at?->format('d M Y, h:i A') ?? now()->format('d M Y, h:i A') }}</dd>
        </div>
        <div class="flex items-center justify-between py-2.5">
            <dt class="text-slate-700 font-semibold">{{ __('Paid Amount') }}</dt>
            <dd class="text-sm font-extrabold font-mono text-emerald-700">@currency($payment->amount)</dd>
        </div>
    </dl>

    <div class="grid grid-cols-2 gap-2 pt-2 print:hidden">
        <button type="button" onclick="window.print()" class="h-9 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
            {{ __('Print Receipt') }}
        </button>
        <a href="{{ $payAgainUrl }}" class="h-9 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold flex items-center justify-center">
            {{ __('Pay Another Bill') }}
        </a>
    </div>
</main>
</body>
</html>
