@extends('customer-portal.layouts.app')
@section('title', __('Dashboard'))
@section('content')
<section class="space-y-4" aria-labelledby="dashboard-title">
    <div class="portal-dashboard-hero relative -mx-3 overflow-hidden bg-gradient-to-br from-blue-700 via-blue-600 to-sky-400 px-5 pb-12 pt-4 text-white sm:mx-0 sm:rounded-lg">
        <div class="relative z-10 mb-6 flex items-center justify-between gap-2">
            <a href="{{ route('customer.portal.clean.profile', $tenant->slug) }}" aria-label="{{ __('Menu') }}" class="flex h-11 w-11 shrink-0 items-center justify-center"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg></a>
            <div class="flex min-w-0 flex-1 items-center gap-2"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-xl font-bold text-blue-600">{{ mb_substr($tenant->company_name ?: $tenant->name,0,1) }}</span><div class="min-w-0"><p class="truncate text-sm font-bold">{{ $tenant->company_name ?: $tenant->name }}</p><p class="text-[10px] text-blue-100">{{ __('Customer Portal') }}</p></div></div>
            <a href="{{ route('customer.portal.clean.notifications', $tenant->slug) }}" class="flex h-11 w-11 shrink-0 items-center justify-center" aria-label="{{ __('Notifications') }}"><x-customer-portal.icon name="bell"/></a>
            <a href="{{ route('customer.portal.clean.profile', $tenant->slug) }}" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/25" aria-label="{{ __('Profile') }}"><x-customer-portal.icon name="user"/></a>
        </div>
        <svg class="pointer-events-none absolute bottom-0 right-0 h-28 w-36 text-white/20" viewBox="0 0 150 120" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m70 115 22-80 22 80M80 80h24M75 100h35M85 60h15M70 115l34-35M114 115 80 80M78 20a20 20 0 0 0 0 30M106 20a20 20 0 0 1 0 30M70 12a31 31 0 0 0 0 46M114 12a31 31 0 0 1 0 46"/><path d="M0 116V95h15v21h8V85h16v31h15V99h14v17" stroke-width="8"/></svg>
        <p class="relative text-sm text-blue-100">{{ __('Welcome back') }}</p>
        <div class="relative mt-2 flex items-center gap-3">
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full border-2 border-white/70 bg-white/15 text-xl font-bold">{{ mb_substr($customer->name, 0, 1) }}</span>
            <div class="min-w-0"><h2 id="dashboard-title" class="text-xl font-bold leading-snug">{{ $customer->name }}</h2><p class="mt-1 text-xs text-blue-100">{{ __('Customer ID') }}: {{ $customer->customer_id }}</p></div>
        </div>
    </div>
    <div class="relative !-mt-8"><x-customer-portal.connection-status :customer="$customer"/></div>
    <div class="grid grid-cols-2 gap-3">
        <div class="rounded-lg border border-slate-200 bg-white p-4"><p class="text-xs text-slate-500">{{ __('Outstanding due') }}</p><p class="mt-2 break-words font-mono text-xl font-bold {{ $customer->due_amount > 0 ? 'text-red-600' : 'text-green-600' }}">@currency($customer->due_amount)</p><a class="mt-3 flex min-h-11 items-center justify-center rounded-md bg-blue-600 px-3 text-sm font-semibold text-white" href="{{ route('customer.portal.clean.invoices', $tenant->slug) }}">{{ $customer->due_amount > 0 ? __('Pay Now') : __('View bills') }}</a></div>
        <div class="rounded-lg border border-slate-200 bg-white p-4"><p class="text-xs text-slate-500">{{ __('Next bill') }}</p>@if($nextInvoice)<p class="mt-2 break-words font-mono text-xl font-bold">@currency($nextInvoice->due_amount)</p><p class="mt-3 text-xs text-slate-500">{{ $nextInvoice->due_date?->translatedFormat('d M Y') ?? __('Not set') }}</p>@else<p class="mt-3 text-sm font-semibold">{{ __('No upcoming bill') }}</p>@endif</div>
    </div>
    <div id="dashboard-usage" class="rounded-lg border border-slate-200 bg-white p-4">
        <div class="flex items-center justify-between gap-2"><h3 class="font-bold">{{ __('This month usage') }}</h3><x-customer-portal.icon name="wifi" class="h-5 w-5 text-teal-600"/></div>
        <div class="mt-4 flex items-center gap-4"><div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full border-[6px] border-slate-100 text-xl font-bold text-slate-400" aria-hidden="true">—</div><div><p class="text-sm font-medium">{{ __('Usage data is currently unavailable.') }}</p><div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500"><span>{{ __('Download') }} —</span><span>{{ __('Upload') }} —</span></div></div></div>
    </div>
    <section aria-labelledby="quick-actions-title"><h3 id="quick-actions-title" class="mb-3 font-bold">{{ __('Quick actions') }}</h3><div class="grid grid-cols-4 gap-2">
        @foreach([['Pay bill','bill','invoices'],['My Internet','wifi','package'],['Payment history','bill','payments'],['Support','support','tickets'],['Bills & invoices','bill','invoices'],['Notifications','bell','notifications'],['Profile','user','profile']] as [$label,$icon,$page])
        <a href="{{ route('customer.portal.clean.'.$page, $tenant->slug) }}" class="flex min-h-24 min-w-0 flex-col items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-1 py-3 text-center text-[11px] font-medium"><x-customer-portal.icon :name="$icon" class="h-6 w-6 text-blue-600"/><span>{{ __($label) }}</span></a>
        @endforeach
        <a href="#dashboard-usage" class="flex min-h-24 flex-col items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-1 py-3 text-center text-[11px] font-medium"><x-customer-portal.icon name="wifi" class="h-6 w-6 text-teal-600"/>{{ __('Usage') }}</a>
    </div></section>
    <div class="rounded-lg border border-slate-200 bg-white p-4"><h3 class="mb-3 font-bold">{{ __('Recent payments') }}</h3>@forelse($recentPayments as $payment)<a class="flex min-h-11 items-center justify-between gap-3 border-t border-slate-100 py-2 text-sm" href="{{ route('customer.portal.clean.payment', ['tenant'=>$tenant->slug,'payment'=>$payment->id]) }}"><span>{{ $payment->paid_at?->format('d M Y') ?? __('Payment') }}</span><span class="font-mono font-semibold">@currency($payment->amount)</span></a>@empty<p class="text-sm text-slate-500">{{ __('No payment history found.') }}</p>@endforelse</div>
    <div class="rounded-lg border border-slate-200 bg-white p-4"><h3 class="mb-3 font-bold">{{ __('Recent support tickets') }}</h3>@forelse($recentTickets as $ticket)<a class="flex min-h-11 items-center justify-between gap-3 border-t border-slate-100 py-2 text-sm" href="{{ route('customer.portal.clean.ticket', ['tenant'=>$tenant->slug,'ticket'=>$ticket->id]) }}"><span class="min-w-0 truncate">{{ $ticket->subject }}</span><span class="text-xs text-slate-500">{{ __(ucfirst($ticket->status)) }}</span></a>@empty<p class="text-sm text-slate-500">{{ __('No support tickets found.') }}</p>@endforelse</div>
</section>
@endsection
