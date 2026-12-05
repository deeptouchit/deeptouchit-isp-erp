@extends('customer-portal.layouts.app')

@section('title', __('Dashboard'))

@section('content')
@php
    $statusBadge = $customer->status_badge;
    $onlineBadge = $customer->online_badge;
    $quickActions = [
        ['label' => __('Pay bill'), 'icon' => 'fa-wallet', 'class' => 'text-violet-600 bg-violet-50', 'route' => 'customer.portal.clean.invoices'],
        ['label' => __('My package'), 'icon' => 'fa-layer-group', 'class' => 'text-blue-600 bg-blue-50', 'route' => 'customer.portal.clean.package'],
        ['label' => __('Usage'), 'icon' => 'fa-chart-column', 'class' => 'text-emerald-600 bg-emerald-50', 'route' => 'customer.portal.clean.package'],
        ['label' => __('Support'), 'icon' => 'fa-headset', 'class' => 'text-amber-600 bg-amber-50', 'route' => 'customer.portal.clean.tickets'],
        ['label' => __('Payment history'), 'icon' => 'fa-clock-rotate-left', 'class' => 'text-violet-600 bg-violet-50', 'route' => 'customer.portal.clean.payments'],
        ['label' => __('Bills & invoices'), 'icon' => 'fa-file-invoice', 'class' => 'text-pink-600 bg-pink-50', 'route' => 'customer.portal.clean.invoices'],
        ['label' => __('Notifications'), 'icon' => 'fa-bell', 'class' => 'text-cyan-600 bg-cyan-50', 'route' => 'customer.portal.clean.notifications'],
        ['label' => __('Profile'), 'icon' => 'fa-user', 'class' => 'text-indigo-600 bg-indigo-50', 'route' => 'customer.portal.clean.profile'],
    ];
@endphp

<section class="mx-auto max-w-sm space-y-2.5" aria-labelledby="dashboard-title">
    <div class="relative overflow-hidden rounded-lg bg-gradient-to-br from-blue-700 via-blue-600 to-sky-400 px-4 pb-5 pt-3 text-white shadow-sm">
        <div class="mb-5 flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-full bg-white text-lg font-black italic text-blue-600">D</span><div><p class="text-sm font-bold leading-none">{{ $tenant->name }}</p><p class="text-[9px] text-blue-100">{{ __('Customer Portal') }}</p></div></div>
        <div class="flex items-start justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full border-2 border-white bg-white/20 text-2xl font-bold shadow-lg" aria-hidden="true">{{ strtoupper(mb_substr($customer->name, 0, 1)) }}</div>
                <div class="min-w-0"><p class="text-xs text-blue-100">{{ __('Welcome back') }},</p><h2 id="dashboard-title" class="truncate text-xl font-bold">{{ $customer->name }}</h2><p class="mt-0.5 truncate text-xs text-blue-100">{{ __('Customer ID') }}: {{ $customer->customer_id }}</p></div>
            </div>
            <a href="{{ route('customer.portal.clean.notifications', ['tenant' => $tenant->slug]) }}" class="rounded-md p-2 text-white/90 hover:bg-white/15" aria-label="{{ __('Notifications') }}"><i class="fa-solid fa-bell"></i></a>
        </div>
    </div>

    <div class="-mt-5 relative rounded-lg border border-slate-200 bg-white p-3 shadow-md">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-emerald-50/70 pb-3"><div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-emerald-500 text-white"><i class="fa-solid fa-wifi text-xl"></i></span><div><p class="text-xs text-slate-500">{{ __('Internet status') }}</p><p class="inline-flex items-center gap-1 text-lg font-bold text-emerald-600"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>{{ $statusBadge['label'] }}</p></div></div><span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700"><span class="h-1.5 w-1.5 rounded-full {{ $onlineBadge['dot'] }}"></span>{{ $onlineBadge['label'] }}</span></div>
        <div class="grid grid-cols-2 gap-3 pt-3"><div><p class="text-xs text-slate-500">{{ __('Current package') }}</p><p class="mt-1 truncate font-semibold">{{ $customer->package_display_name }}</p></div><div class="border-l border-slate-200 pl-3"><p class="text-xs text-slate-500">{{ __('Valid until') }}</p><p class="mt-1 font-semibold">{{ $customer->expiry_date?->format('d M Y') ?? __('Not set') }}</p></div></div>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><div class="flex items-center justify-between"><h3 class="text-base font-bold">{{ __('This month usage') }}</h3><a href="{{ route('customer.portal.clean.package', ['tenant' => $tenant->slug]) }}" class="text-xs font-semibold text-blue-700">{{ __('View details') }} <i class="fa-solid fa-chevron-right"></i></a></div><div class="mt-4 flex items-center justify-center rounded-md border border-dashed border-slate-200 px-3 py-7 text-center text-xs text-slate-500"><span><i class="fa-solid fa-chart-column mb-2 block text-2xl text-blue-400"></i>{{ __('Usage data is currently unavailable.') }}</span></div></div>

    <div class="grid grid-cols-2 gap-2"><div class="rounded-lg border border-rose-100 bg-rose-50 p-3"><p class="text-xs text-slate-600">{{ __('Outstanding due') }}</p><p class="mt-1 text-lg font-bold font-mono text-rose-700">@currency($customer->due_amount)</p><a href="{{ route('customer.portal.clean.invoices', ['tenant' => $tenant->slug]) }}" class="mt-1 inline-block text-xs font-semibold text-rose-700">{{ __('View bills') }} <i class="fa-solid fa-arrow-right"></i></a></div><div class="rounded-lg border border-blue-100 bg-blue-50 p-3"><p class="text-xs text-slate-600">{{ __('Next bill') }}</p><p class="mt-1 text-lg font-bold font-mono text-slate-900">@currency($nextInvoice?->due_amount ?? $nextInvoice?->total_payable ?? 0)</p><p class="mt-1 text-xs text-slate-600">{{ $nextInvoice?->due_date?->format('d M Y') ?? __('No upcoming bill') }}</p></div></div>

    <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm"><div class="flex items-center justify-between"><h3 class="text-base font-bold">{{ __('Quick actions') }}</h3><a href="{{ route('customer.portal.clean.profile', ['tenant' => $tenant->slug]) }}" class="text-xs font-semibold text-blue-700">{{ __('More') }} <i class="fa-solid fa-chevron-right"></i></a></div><div class="mt-3 grid grid-cols-4 gap-2">@foreach($quickActions as $action)<a href="{{ route($action['route'], ['tenant' => $tenant->slug]) }}" class="flex min-w-0 flex-col items-center gap-1 rounded-lg border border-slate-100 p-2 text-center text-[11px] font-medium text-slate-700 hover:border-blue-200 hover:bg-slate-50"><span class="flex h-9 w-9 items-center justify-center rounded-md {{ $action['class'] }}"><i class="fa-solid {{ $action['icon'] }}"></i></span><span class="max-w-full truncate">{{ $action['label'] }}</span></a>@endforeach</div></div>

    <div class="grid gap-3 sm:grid-cols-2">
        <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm"><div class="flex items-center justify-between"><h3 class="text-sm font-bold">{{ __('Recent payments') }}</h3><a href="{{ route('customer.portal.clean.payments', ['tenant' => $tenant->slug]) }}" class="text-xs font-semibold text-blue-700">{{ __('View all') }}</a></div>@forelse($recentPayments as $payment)<div class="flex items-center justify-between gap-2 border-t border-slate-100 py-2 text-xs"><span class="truncate">{{ $payment->invoice_no ?? __('Payment #:id', ['id' => $payment->id]) }}</span><span class="font-mono font-semibold">@currency($payment->amount)</span></div>@empty<p class="border-t border-slate-100 pt-2 text-xs text-slate-500">{{ __('No payment history found.') }}</p>@endforelse</div>
        <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm"><div class="flex items-center justify-between"><h3 class="text-sm font-bold">{{ __('Recent support tickets') }}</h3><a href="{{ route('customer.portal.clean.tickets', ['tenant' => $tenant->slug]) }}" class="text-xs font-semibold text-blue-700">{{ __('View all') }}</a></div>@forelse($recentTickets as $ticket)<a href="{{ route('customer.portal.clean.ticket', ['tenant' => $tenant->slug, 'ticket' => $ticket->id]) }}" class="flex items-center justify-between gap-2 border-t border-slate-100 py-2 text-xs"><span class="truncate">{{ $ticket->subject }}</span><span class="text-slate-500">{{ $ticket->status }}</span></a>@empty<p class="border-t border-slate-100 pt-2 text-xs text-slate-500">{{ __('No support tickets found.') }}</p>@endforelse</div>
    </div>
</section>
@endsection
