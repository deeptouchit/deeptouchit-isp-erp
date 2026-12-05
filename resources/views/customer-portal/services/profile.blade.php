@extends('customer-portal.layouts.app')

@section('title', __('My Account'))

@section('hero')
<div class="flex items-center justify-between gap-3 pb-3">
    <div class="min-w-0">
        <h2 id="profile-title" class="text-lg sm:text-xl font-extrabold text-white tracking-tight">{{ __('My Account') }}</h2>
        <p class="text-[11px] text-pink-100/95">{{ __('Manage your profile, settings and more') }}</p>
    </div>
    <div class="w-12 h-12 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center text-white flex-shrink-0 shadow-sm">
        <i class="fas fa-user-shield text-lg"></i>
    </div>
</div>
@endsection

@section('content')
@php
    $daysLeft = $customer->expiry_date ? max(0, (int) \Carbon\Carbon::today()->diffInDays($customer->expiry_date, false)) : null;
    $isActiveStatus = strtolower((string) ($customer->effective_status ?? '')) === 'active';
@endphp

<section class="space-y-3.5" aria-labelledby="profile-title">
    {{-- 1. Floating Profile Card --}}
    <div class="rounded-2xl bg-white border border-pink-100/80 p-4 shadow-md flex items-center gap-3.5">
        <div class="w-14 h-14 rounded-full bg-gradient-to-br from-[#d80e6e] to-[#841268] text-white flex items-center justify-center font-extrabold text-lg flex-shrink-0 shadow-sm">
            {{ strtoupper(substr($customer->name ?? 'C', 0, 1)) }}
        </div>
        <div class="min-w-0 flex-1">
            <h3 class="text-base font-extrabold text-slate-900 truncate">{{ $customer->name }}</h3>
            <p class="text-xs text-slate-500 font-mono truncate">{{ __('Customer ID') }}: {{ $customer->customer_id }}</p>
            <span class="mt-1.5 inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $isActiveStatus ? 'bg-[#d80e6e] text-white' : 'bg-rose-100 text-rose-700' }}">
                <i class="fas fa-circle text-[6px]"></i>
                <span class="capitalize">{{ $customer->effective_status }}</span>
            </span>
        </div>
    </div>

    {{-- 2. Three-Column Summary Strip --}}
    <div class="rounded-2xl bg-white border border-pink-100/80 p-3.5 shadow-sm grid grid-cols-3 divide-x divide-slate-100 text-center">
        <div class="px-1.5">
            <span class="w-7 h-7 rounded-lg bg-pink-50 text-[#d80e6e] inline-flex items-center justify-center text-xs mb-1">
                <i class="fas fa-wifi"></i>
            </span>
            <p class="text-[10px] text-slate-500">{{ __('My Package') }}</p>
            <p class="text-xs font-extrabold text-slate-900 truncate">{{ $customer->package_display_name ?: '—' }}</p>
        </div>

        <div class="px-1.5">
            <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 inline-flex items-center justify-center text-xs mb-1">
                <i class="far fa-calendar"></i>
            </span>
            <p class="text-[10px] text-slate-500">{{ __('Validity') }}</p>
            <p class="text-xs font-extrabold text-slate-900 truncate">{{ $customer->expiry_date?->format('d M Y') ?? '—' }}</p>
            @if($daysLeft !== null)
                <p class="text-[9.5px] text-slate-400">({{ __(':count days left', ['count' => $daysLeft]) }})</p>
            @endif
        </div>

        <div class="px-1.5">
            <span class="w-7 h-7 rounded-lg bg-purple-50 text-purple-600 inline-flex items-center justify-center text-xs mb-1">
                <i class="fas fa-file-invoice-dollar"></i>
            </span>
            <p class="text-[10px] text-slate-500">{{ __('Due Bill') }}</p>
            <p class="text-xs font-extrabold font-mono text-[#c20d65]">@currency($customer->due_amount)</p>
        </div>
    </div>

    {{-- 3. Personal Information --}}
    <div class="rounded-2xl bg-white border border-pink-100/80 shadow-sm overflow-hidden">
        <div class="px-4 py-2.5 bg-pink-50/40 border-b border-pink-100 flex items-center gap-2">
            <span class="w-6 h-6 rounded-lg bg-white text-[#d80e6e] flex items-center justify-center text-[10px] shadow-2xs">
                <i class="fas fa-user"></i>
            </span>
            <span class="text-xs font-bold text-slate-800">{{ __('Personal Information') }}</span>
        </div>
        <dl class="divide-y divide-slate-100 px-4 text-xs">
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500">{{ __('Customer ID') }}</dt>
                <dd class="font-bold font-mono text-slate-800">{{ $customer->customer_id }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500">{{ __('Email') }}</dt>
                <dd class="font-semibold text-slate-800 truncate">{{ $customer->email ?: '—' }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500">{{ __('Phone') }}</dt>
                <dd class="font-semibold font-mono text-slate-800">{{ $customer->phone ?: '—' }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500">{{ __('Zone') }}</dt>
                <dd class="font-semibold text-slate-800 truncate">{{ $customer->zone?->name ?? '—' }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500">{{ __('Service status') }}</dt>
                <dd class="font-bold capitalize text-emerald-700">{{ $customer->effective_status }}</dd>
            </div>
        </dl>
    </div>

    {{-- 4. Navigation Menu List --}}
    <div class="rounded-2xl bg-white border border-pink-100/80 shadow-sm divide-y divide-slate-100 overflow-hidden">
        <a href="{{ route('customer.portal.payments', ['tenant' => $tenant->slug]) }}"
           class="flex items-center justify-between px-4 py-3 hover:bg-pink-50/40 transition">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xs">
                    <i class="fas fa-credit-card"></i>
                </span>
                <div>
                    <p class="text-xs font-bold text-slate-800">{{ __('Payment History') }}</p>
                    <p class="text-[10.5px] text-slate-500">{{ __('View past transactions and receipts') }}</p>
                </div>
            </div>
            <i class="fas fa-chevron-right text-[10px] text-slate-400"></i>
        </a>

        <a href="{{ route('customer.portal.clean.password.edit', ['tenant' => $tenant->slug]) }}"
           class="flex items-center justify-between px-4 py-3 hover:bg-pink-50/40 transition">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-pink-50 text-[#d80e6e] flex items-center justify-center text-xs">
                    <i class="fas fa-shield-halved"></i>
                </span>
                <div>
                    <p class="text-xs font-bold text-slate-800">{{ __('Change password') }}</p>
                    <p class="text-[10.5px] text-slate-500">{{ __('Update your portal login password') }}</p>
                </div>
            </div>
            <i class="fas fa-chevron-right text-[10px] text-slate-400"></i>
        </a>
    </div>

    {{-- 5. Logout Button --}}
    <form method="POST" action="{{ route('customer.portal.logout', ['tenant' => $tenant->slug]) }}">
        @csrf
        <button type="submit"
                class="w-full h-11 rounded-2xl bg-pink-50 hover:bg-pink-100 border border-pink-200 text-[#d80e6e] text-xs font-extrabold flex items-center justify-center gap-2 transition cursor-pointer">
            <i class="fas fa-arrow-right-from-bracket"></i>
            <span>{{ __('Logout') }}</span>
        </button>
    </form>
</section>
@endsection
