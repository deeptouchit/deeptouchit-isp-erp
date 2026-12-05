@extends('customer-portal.layouts.app')

@section('title', __('Profile'))

@section('content')
<section class="space-y-3" aria-labelledby="profile-title">
    <div class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-cyan-100 text-sm font-bold text-cyan-700">{{ strtoupper(substr($customer->name, 0, 1)) }}</div>
        <div class="min-w-0"><h2 id="profile-title" class="truncate text-base font-bold text-slate-900">{{ $customer->name }}</h2><p class="truncate text-xs text-slate-500">{{ $account->login_identifier }}</p></div>
    </div>
    <dl class="divide-y divide-slate-100 rounded-lg border border-slate-200 bg-white px-3 shadow-sm">
        <div class="flex items-center justify-between gap-3 py-3"><dt class="text-xs text-slate-500">{{ __('Customer ID') }}</dt><dd class="text-right text-xs font-semibold text-slate-800">{{ $customer->customer_id }}</dd></div>
        <div class="flex items-center justify-between gap-3 py-3"><dt class="text-xs text-slate-500">{{ __('Email') }}</dt><dd class="truncate text-right text-xs font-semibold text-slate-800">{{ $customer->email ?: '—' }}</dd></div>
        <div class="flex items-center justify-between gap-3 py-3"><dt class="text-xs text-slate-500">{{ __('Phone') }}</dt><dd class="text-right text-xs font-semibold text-slate-800">{{ $customer->phone ?: '—' }}</dd></div>
        <div class="flex items-center justify-between gap-3 py-3"><dt class="text-xs text-slate-500">{{ __('Service status') }}</dt><dd class="text-right text-xs font-semibold capitalize text-emerald-700">{{ $customer->effective_status }}</dd></div>
    </dl>
    <a href="{{ route('customer.portal.clean.password.edit', ['tenant' => $tenant->slug]) }}" class="block rounded-md border border-slate-200 bg-white px-3 py-2.5 text-center text-xs font-semibold text-cyan-700 shadow-sm hover:border-cyan-300">{{ __('Change password') }}</a>
</section>
@endsection
