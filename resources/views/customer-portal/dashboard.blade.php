@extends('customer-portal.layouts.app')
@section('title', __('Dashboard'))
@push('styles')
<style>
    body:has(.portal-dashboard) { background: #f0f5fc; }
    .portal-dashboard { color: #111b36; }
    .portal-dashboard-hero { background: linear-gradient(125deg, #174fce 0%, #147be4 58%, #35b8f4 100%); }
    .portal-surface { box-shadow: 0 4px 12px rgb(30 64 114 / 8%); }
    .portal-usage-ring { width: 82px; height: 82px; }
    body:has(.portal-dashboard) > nav { inset-inline: 8px; bottom: max(6px, env(safe-area-inset-bottom)); border: 1px solid #fff; border-radius: 8px; box-shadow: 0 4px 18px rgb(30 64 114 / 12%); }
    body:has(.portal-dashboard) > nav a[aria-current="page"] { background: transparent; color: #155bd7; }
    body:has(.portal-dashboard) > nav a[aria-current="page"] svg { fill: currentColor; }
    @media (min-width: 640px) {
        .portal-dashboard-hero { padding-inline: 24px; padding-bottom: 52px; }
        .portal-usage-ring { width: 100px; height: 100px; }
        body:has(.portal-dashboard) > nav { max-width: 640px; margin-inline: auto; }
    }
    @media (max-width: 359px) {
        .portal-dashboard .portal-surface { padding-inline: 6px; }
        .portal-dashboard .portal-usage-ring { width: 64px; height: 64px; }
    }
</style>
@endpush
@section('content')
<section class="portal-dashboard space-y-3" aria-labelledby="dashboard-title">
    <div class="portal-dashboard-hero relative -mx-3 overflow-hidden bg-gradient-to-br from-blue-700 via-blue-600 to-sky-400 px-4 pb-12 pt-3 text-white sm:mx-0 sm:rounded-lg">
        <svg class="pointer-events-none absolute inset-0 h-full w-full text-white/10" viewBox="0 0 400 180" preserveAspectRatio="none" aria-hidden="true"><path fill="currentColor" d="M90 0h170l140 140v40H270Z"/><path fill="white" fill-opacity=".3" d="M0 170Q170 205 400 155v25H0Z"/></svg>
        <div class="relative z-10 mb-3 flex items-center justify-between gap-1">
            <a href="{{ route('customer.portal.clean.profile', $tenant->slug) }}" aria-label="{{ __('Menu') }}" class="flex h-11 w-11 shrink-0 items-center justify-center"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg></a>
            <div class="flex min-w-0 flex-1 items-center gap-2"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-xl font-bold text-blue-600">{{ mb_substr($tenant->company_name ?: $tenant->name,0,1) }}</span><div class="min-w-0"><p class="truncate text-sm font-bold">{{ $tenant->company_name ?: $tenant->name }}</p><p class="text-[10px] text-blue-100">{{ __('Customer Portal') }}</p></div></div>
            <a href="{{ route('customer.portal.clean.notifications', $tenant->slug) }}" class="relative flex h-11 w-11 shrink-0 items-center justify-center" aria-label="{{ __('Notifications') }}"><x-customer-portal.icon name="bell"/>@if($unreadCustomerNotifications > 0)<span class="absolute right-2 top-2 size-2.5 rounded-full bg-red-400" aria-hidden="true"></span>@endif</a>
            <a href="{{ route('customer.portal.clean.profile', $tenant->slug) }}" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/25" aria-label="{{ __('Profile') }}"><x-customer-portal.icon name="user"/></a>
        </div>
        <svg class="pointer-events-none absolute bottom-0 right-0 h-28 w-36 text-white/20" viewBox="0 0 150 120" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m70 115 22-80 22 80M80 80h24M75 100h35M85 60h15M70 115l34-35M114 115 80 80M78 20a20 20 0 0 0 0 30M106 20a20 20 0 0 1 0 30M70 12a31 31 0 0 0 0 46M114 12a31 31 0 0 1 0 46"/><path d="M0 116V95h15v21h8V85h16v31h15V99h14v17" stroke-width="8"/></svg>
        <div class="relative flex items-center gap-3">
            <span class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-full border-2 border-white bg-blue-100" aria-hidden="true"><svg class="h-full w-full" viewBox="0 0 64 64"><path fill="#dbeafe" d="M0 0h64v64H0z"/><path fill="#0284c7" d="M5 64V53c0-10 14-15 27-15s27 5 27 15v11"/><path fill="#fbbf74" d="M25 33h14v14c-4 5-10 5-14 0Z"/><ellipse fill="#fed7aa" cx="32" cy="25" rx="14" ry="18"/><path fill="#1e293b" d="M18 25c-4-20 7-23 14-20 10 4 17-1 17-1 1 15-3 20-5 22V15c-13 5-20-4-23 2v12Z"/></svg></span>
            <div class="min-w-0"><p class="text-xs text-blue-100">{{ __('Welcome back') }}</p><h2 id="dashboard-title" class="text-lg font-bold leading-snug">{{ $customer->name }}</h2><p class="mt-1 text-[10px] text-blue-100">{{ __('Customer ID') }}: {{ $customer->customer_id }}</p></div>
        </div>
    </div>
    <div class="relative !-mt-8"><x-customer-portal.connection-status :customer="$customer"/></div>
    <div id="dashboard-usage" class="portal-surface rounded-lg border border-white bg-white p-3">
        <div class="flex items-center justify-between gap-2"><h3 class="text-base font-bold">{{ __('This month usage') }}</h3><x-customer-portal.icon name="usage" class="h-5 w-5 text-blue-600"/></div>
        <div class="mt-3 flex items-center gap-4">
            <div class="portal-usage-ring flex shrink-0 items-center justify-center rounded-full border-[9px] border-blue-100 text-xl font-bold text-slate-400" aria-hidden="true">—</div>
            <div class="min-w-0 flex-1"><p class="text-sm font-medium">{{ __('Usage data is currently unavailable.') }}</p><div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500"><span>{{ __('Download') }} —</span><span>{{ __('Upload') }} —</span></div><div class="mt-3 h-2 rounded-full bg-slate-200" aria-hidden="true"></div></div>
        </div>
    </div>
    <div class="grid grid-cols-2 gap-2.5">
        <a href="{{ route('customer.portal.clean.invoices', $tenant->slug) }}" class="portal-surface flex min-w-0 items-start gap-2 rounded-lg border border-white bg-rose-50 p-3">
            <x-customer-portal.icon name="bill" class="mt-1 h-6 w-6 shrink-0 text-rose-500"/>
            <div class="min-w-0"><p class="text-xs font-semibold">{{ __('Outstanding due') }}</p><p class="mt-1 break-words font-mono text-lg font-bold text-red-700">@currency($customer->due_amount)</p><span class="mt-1 flex items-center gap-1 text-[11px] font-medium {{ $customer->due_amount > 0 ? 'text-red-700' : 'text-green-700' }}">@if($customer->due_amount <= 0)<x-customer-portal.icon name="check" class="h-3.5 w-3.5 shrink-0"/>{{ __('No outstanding due') }}@else{{ __('Pay Now') }}@endif</span></div>
        </a>
        <a href="{{ route('customer.portal.clean.invoices', $tenant->slug) }}" class="portal-surface flex min-w-0 items-start gap-2 rounded-lg border border-white bg-blue-50 p-3">
            <x-customer-portal.icon name="calendar" class="mt-1 h-6 w-6 shrink-0 text-blue-600"/>
            <div class="min-w-0"><p class="text-xs font-semibold">{{ __('Next bill') }}</p>@if($nextInvoice)<p class="mt-1 break-words font-mono text-lg font-bold">@currency($nextInvoice->due_amount)</p><p class="mt-1 text-[11px] text-slate-600">{{ $nextInvoice->due_date?->translatedFormat('d M Y') ?? __('Not set') }}</p>@else<p class="mt-1 text-xs font-semibold">{{ __('No upcoming bill') }}</p>@endif</div>
        </a>
    </div>
    <section id="quick-actions" aria-labelledby="quick-actions-title"><h3 id="quick-actions-title" class="mb-2 text-base font-bold">{{ __('Quick actions') }}</h3><div class="grid grid-cols-4 gap-2">
        @foreach([['Pay bill','wallet','invoices','text-violet-600'],['My Internet','layers','package','text-sky-500'],['Usage','usage',null,'text-emerald-500'],['Support','ticket','tickets','text-amber-500'],['Payment history','history','payments','text-violet-600'],['Bills & invoices','bill','invoices','text-pink-500'],['Notifications','bell','notifications','text-blue-600'],['Profile','user','profile','text-indigo-500']] as [$label,$icon,$page,$color])
        <a href="{{ $page ? route('customer.portal.clean.'.$page, $tenant->slug) : '#dashboard-usage' }}" class="portal-surface flex min-h-[76px] min-w-0 flex-col items-center justify-center gap-1.5 rounded-lg border border-white bg-white px-1 py-2 text-center text-[11px] font-semibold leading-tight"><x-customer-portal.icon :name="$icon" class="h-7 w-7 {{ $color }}"/><span>{{ __($label) }}</span></a>
        @endforeach
    </div></section>
    <div class="rounded-lg border border-slate-200 bg-white p-4"><h3 class="mb-3 font-bold">{{ __('Recent payments') }}</h3>@forelse($recentPayments as $payment)<a class="flex min-h-11 items-center justify-between gap-3 border-t border-slate-100 py-2 text-sm" href="{{ route('customer.portal.clean.payment', ['tenant'=>$tenant->slug,'payment'=>$payment->id]) }}"><span>{{ $payment->paid_at?->format('d M Y') ?? __('Payment') }}</span><span class="font-mono font-semibold">@currency($payment->amount)</span></a>@empty<p class="text-sm text-slate-500">{{ __('No payment history found.') }}</p>@endforelse</div>
    <div class="rounded-lg border border-slate-200 bg-white p-4"><h3 class="mb-3 font-bold">{{ __('Recent support tickets') }}</h3>@forelse($recentTickets as $ticket)<a class="flex min-h-11 items-center justify-between gap-3 border-t border-slate-100 py-2 text-sm" href="{{ route('customer.portal.clean.ticket', ['tenant'=>$tenant->slug,'ticket'=>$ticket->id]) }}"><span class="min-w-0 truncate">{{ $ticket->subject }}</span><span class="text-xs text-slate-500">{{ __(ucfirst($ticket->status)) }}</span></a>@empty<p class="text-sm text-slate-500">{{ __('No support tickets found.') }}</p>@endforelse</div>
</section>
@endsection
