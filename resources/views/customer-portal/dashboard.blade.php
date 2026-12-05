@extends('customer-portal.layouts.app')

@section('title', __('Home'))

@section('hero')
<div class="flex items-center gap-3 pb-3">
    <div class="w-12 h-12 rounded-full bg-white/20 border-2 border-white/60 text-white flex items-center justify-center font-bold text-base shadow-sm flex-shrink-0">
        {{ strtoupper(substr($customer->name ?? 'C', 0, 1)) }}
    </div>
    <div class="min-w-0">
        <p class="text-[11px] text-pink-100/95 leading-tight">{{ __('Welcome back,') }}</p>
        <h2 id="dashboard-title" class="text-base sm:text-lg font-bold text-white truncate leading-snug">{{ $customer->name }}</h2>
        <p class="text-[11px] text-pink-100/90 font-mono">{{ __('Customer ID') }}: {{ $customer->customer_id }}</p>
    </div>
</div>
@endsection

@section('content')
@php
    $isOnline = strtolower((string) ($customer->online_status ?? '')) === 'online';
    $statusLabel = ucfirst((string) ($customer->effective_status ?? 'active'));
    $isActiveStatus = strtolower((string) ($customer->effective_status ?? '')) === 'active';
    $pkgSpeed = $customer->package ? ($customer->package->download_speed . '/' . $customer->package->upload_speed . ' Mbps') : null;
@endphp

<section class="space-y-3.5" aria-labelledby="dashboard-title">
    {{-- 1. Floating Balance & Connection Card --}}
    <div class="rounded-2xl bg-white p-4 shadow-md border border-pink-100/80 grid grid-cols-1 sm:grid-cols-[1fr_auto] gap-3.5 items-center">
        <div class="space-y-1.5">
            <p class="text-[11px] font-semibold text-slate-500">{{ __('Current Balance') }}</p>
            <p class="text-2xl font-extrabold font-mono text-[#c20d65] tracking-tight">@currency($customer->wallet_balance ?? 0)</p>
            <p class="text-[11px] text-slate-500">{{ __('Pay bills on time to keep your connection active') }}</p>
            <div class="pt-1">
                <a href="{{ route('customer.portal.invoices', ['tenant' => $tenant->slug]) }}"
                   class="inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-[#d80e6e] to-[#a9106b] hover:opacity-95 text-white text-xs font-bold px-4 py-1.5 shadow-sm transition">
                    <span>{{ __('Pay Bill') }}</span>
                    <i class="fas fa-arrow-right text-[10px]"></i>
                </a>
            </div>
        </div>

        <div class="flex sm:flex-col items-center sm:items-end justify-between gap-2 pt-3 sm:pt-0 border-t sm:border-t-0 sm:border-l border-slate-100 sm:pl-4">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl {{ $isActiveStatus ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }} flex items-center justify-center">
                    <i class="fas fa-wifi text-sm"></i>
                </span>
                <div class="text-left sm:text-right">
                    <p class="text-[11px] font-bold text-slate-800">
                        {{ __('Connection') }}:
                        <span class="{{ $isActiveStatus ? 'text-emerald-600' : 'text-rose-600' }}">{{ __($statusLabel) }}</span>
                    </p>
                    <p class="text-[10.5px] text-slate-500 flex items-center sm:justify-end gap-1">
                        <span class="w-2 h-2 rounded-full {{ $isOnline ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                        <span>{{ $isOnline ? __('Online') : __('Offline') }}</span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Four Quick Action Tiles --}}
    <div class="grid grid-cols-4 gap-2">
        <a href="{{ route('customer.portal.invoices', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-pink-50/90 hover:bg-pink-100/80 border border-pink-100 p-2.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-2xs">
            <span class="w-9 h-9 rounded-xl bg-white text-[#d80e6e] flex items-center justify-center shadow-2xs">
                <i class="fas fa-wallet text-sm"></i>
            </span>
            <span class="text-[10.5px] font-bold text-slate-700 leading-tight">{{ __('Pay Bill') }}</span>
        </a>

        <a href="{{ route('customer.portal.package', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-amber-50/90 hover:bg-amber-100/80 border border-amber-100 p-2.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-2xs">
            <span class="w-9 h-9 rounded-xl bg-white text-amber-600 flex items-center justify-center shadow-2xs">
                <i class="fas fa-arrow-right-arrow-left text-sm"></i>
            </span>
            <span class="text-[10.5px] font-bold text-slate-700 leading-tight">{{ __('My Internet') }}</span>
        </a>

        <a href="{{ route('customer.portal.payments', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-purple-50/90 hover:bg-purple-100/80 border border-purple-100 p-2.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-2xs">
            <span class="w-9 h-9 rounded-xl bg-white text-purple-600 flex items-center justify-center shadow-2xs">
                <i class="fas fa-receipt text-sm"></i>
            </span>
            <span class="text-[10.5px] font-bold text-slate-700 leading-tight">{{ __('Payments') }}</span>
        </a>

        <a href="{{ route('customer.portal.tickets', ['tenant' => $tenant->slug]) }}"
           class="rounded-2xl bg-rose-50/90 hover:bg-rose-100/80 border border-rose-100 p-2.5 flex flex-col items-center justify-center gap-1.5 text-center transition shadow-2xs">
            <span class="w-9 h-9 rounded-xl bg-white text-rose-600 flex items-center justify-center shadow-2xs">
                <i class="fas fa-headset text-sm"></i>
            </span>
            <span class="text-[10.5px] font-bold text-slate-700 leading-tight">{{ __('Support') }}</span>
        </a>
    </div>

    {{-- 3. Two-Column Current Package & Due Bill --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        <div class="rounded-2xl portal-magenta-hero text-white p-4 shadow-sm flex flex-col justify-between gap-3">
            <div>
                <p class="text-[11px] text-pink-100 flex items-center gap-1.5">
                    <i class="fas fa-cube text-[10px]"></i>
                    <span>{{ __('Current Package') }}</span>
                </p>
                <h3 class="mt-1 text-base font-extrabold truncate">{{ $customer->package_display_name ?: __('Not set') }}</h3>
                <p class="text-[11px] text-pink-100/90 font-mono">
                    {{ $pkgSpeed ?: ($customer->bandwidth ?: __('Unlimited')) }}
                </p>
            </div>
            <a href="{{ route('customer.portal.package', ['tenant' => $tenant->slug]) }}"
               class="inline-flex items-center justify-center gap-1.5 rounded-full bg-white/20 hover:bg-white/30 border border-white/30 px-3 py-1.5 text-[11px] font-bold text-white transition">
                <span>{{ __('Package Details') }}</span>
                <i class="fas fa-arrow-right text-[9px]"></i>
            </a>
        </div>

        <div class="rounded-2xl bg-white border border-pink-100/80 p-4 shadow-sm flex flex-col justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold text-slate-500 flex items-center gap-1.5">
                    <i class="fas fa-file-invoice text-[#d80e6e] text-[10px]"></i>
                    <span>{{ __('Due Bill') }}</span>
                </p>
                <p class="mt-1 text-xl font-extrabold font-mono text-[#c20d65]">@currency($customer->due_amount)</p>
                <p class="mt-0.5 text-[11px] text-slate-500 flex items-center gap-1">
                    <i class="far fa-clock text-[10px]"></i>
                    <span>{{ __('Expiry') }}: {{ $customer->expiry_date?->format('d M Y') ?? __('Not set') }}</span>
                </p>
            </div>
            <a href="{{ route('customer.portal.invoices', ['tenant' => $tenant->slug]) }}"
               class="inline-flex items-center justify-center gap-1.5 rounded-full bg-gradient-to-r from-[#d80e6e] to-[#a9106b] hover:opacity-95 px-3 py-1.5 text-[11px] font-bold text-white shadow-xs transition">
                <span>{{ __('Pay Now') }}</span>
                <i class="fas fa-arrow-right text-[9px]"></i>
            </a>
        </div>
    </div>

    {{-- 4. Recent Payments --}}
    <div class="rounded-2xl border border-pink-100/80 bg-white p-4 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <h3 class="text-xs sm:text-sm font-bold text-slate-900 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-pink-50 text-[#d80e6e] flex items-center justify-center text-[10px]">
                    <i class="fas fa-clock-rotate-left"></i>
                </span>
                <span>{{ __('Recent payments') }}</span>
            </h3>
            <a href="{{ route('customer.portal.payments', ['tenant' => $tenant->slug]) }}" class="text-[11px] font-bold text-[#d80e6e] hover:underline">
                {{ __('View all') }} &rsaquo;
            </a>
        </div>
        @forelse($recentPayments as $payment)
            <a href="{{ route('customer.portal.payment', [$tenant, $payment]) }}"
               class="flex items-center justify-between gap-3 border-t border-slate-100 py-2.5 text-xs hover:bg-pink-50/30 rounded-lg px-1 transition">
                <div class="min-w-0">
                    <p class="font-semibold text-slate-800 truncate">{{ $payment->invoice_no ?? __('Payment #:id', ['id' => $payment->id]) }}</p>
                    <p class="text-[10.5px] text-slate-500">{{ $payment->paid_at?->format('d M Y, h:i A') ?? __('Pending') }}</p>
                </div>
                <span class="font-mono font-bold text-emerald-700 flex-shrink-0">@currency($payment->amount)</span>
            </a>
        @empty
            <p class="border-t border-slate-100 pt-3 text-xs text-slate-500">{{ __('No payment history found.') }}</p>
        @endforelse
    </div>

    {{-- 5. Recent Support Tickets --}}
    <div class="rounded-2xl border border-pink-100/80 bg-white p-4 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <h3 class="text-xs sm:text-sm font-bold text-slate-900 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-[10px]">
                    <i class="fas fa-ticket"></i>
                </span>
                <span>{{ __('Recent support tickets') }}</span>
            </h3>
            <a href="{{ route('customer.portal.tickets', ['tenant' => $tenant->slug]) }}" class="text-[11px] font-bold text-[#d80e6e] hover:underline">
                {{ __('View all') }} &rsaquo;
            </a>
        </div>
        @forelse($recentTickets as $ticket)
            <a href="{{ route('customer.portal.ticket', ['tenant' => $tenant->slug, 'ticket' => $ticket->id]) }}"
               class="flex items-center justify-between gap-3 border-t border-slate-100 py-2.5 text-xs hover:bg-pink-50/30 rounded-lg px-1 transition">
                <span class="font-semibold text-slate-800 truncate">{{ $ticket->subject }}</span>
                <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[10px] font-semibold capitalize flex-shrink-0">{{ $ticket->status }}</span>
            </a>
        @empty
            <p class="border-t border-slate-100 pt-3 text-xs text-slate-500">{{ __('No support tickets found.') }}</p>
        @endforelse
    </div>
</section>
@endsection
