@extends('customer-portal.layouts.app')

@section('title', __('About App'))
@section('page_title', __('About App'))

@section('content')
<div class="space-y-4">
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs p-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">{{ $tenant->company_name ?: $tenant->name }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('Customer Self-Care Portal') }}</p>
            </div>
            <a href="{{ route('customer.portal.dashboard', ['tenant' => $tenant->slug]) }}"
               class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition">
                {{ __('Back') }}
            </a>
        </div>

        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
            <div class="rounded-lg border border-slate-200/70 bg-slate-50/70 p-3">
                <div class="text-[11px] font-semibold uppercase text-slate-500">{{ __('Customer ID') }}</div>
                <div class="font-bold font-mono text-slate-900 mt-0.5">{{ $customer->customer_id }}</div>
            </div>
            <div class="rounded-lg border border-slate-200/70 bg-slate-50/70 p-3">
                <div class="text-[11px] font-semibold uppercase text-slate-500">{{ __('Portal Version') }}</div>
                <div class="font-bold font-mono text-slate-900 mt-0.5">v2.0</div>
            </div>
            @if (!empty($tenant->phone))
                <div class="rounded-lg border border-slate-200/70 bg-slate-50/70 p-3">
                    <div class="text-[11px] font-semibold uppercase text-slate-500">{{ __('Helpline') }}</div>
                    <div class="font-bold text-slate-900 mt-0.5">{{ $tenant->phone }}</div>
                </div>
            @endif
            @if (!empty($tenant->email))
                <div class="rounded-lg border border-slate-200/70 bg-slate-50/70 p-3">
                    <div class="text-[11px] font-semibold uppercase text-slate-500">{{ __('Support Email') }}</div>
                    <div class="font-bold text-slate-900 mt-0.5">{{ $tenant->email }}</div>
                </div>
            @endif
            @if (!empty($tenant->address))
                <div class="sm:col-span-2 rounded-lg border border-slate-200/70 bg-slate-50/70 p-3">
                    <div class="text-[11px] font-semibold uppercase text-slate-500">{{ __('Office Address') }}</div>
                    <div class="font-medium text-slate-800 mt-0.5">{{ $tenant->address }}</div>
                </div>
            @endif
        </div>
    </div>

    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs p-4">
        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-700 mb-2">{{ __('Available Services') }}</h3>
        <ul class="text-xs text-slate-600 space-y-1.5 list-disc pl-4">
            <li>{{ __('Online bill payment, invoice download, and payment history tracking.') }}</li>
            <li>{{ __('Instant package upgrade or downgrade with automatic validity calculation.') }}</li>
            <li>{{ __('Real-time internet usage monitoring, router login shortcut, and 24/7 support tickets.') }}</li>
        </ul>
    </div>
</div>
@endsection
