@extends('customer-portal.layouts.app')
@section('title', __('Dashboard'))
@section('content')
<section class="space-y-4" aria-labelledby="dashboard-title">
    <div class="rounded-lg bg-blue-600 p-5 text-white">
        <p class="text-sm text-blue-100">{{ __('Welcome back') }}</p>
        <div class="mt-3 flex items-center gap-3">
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full border-2 border-white/70 bg-white/15 text-xl font-bold">{{ mb_substr($customer->name, 0, 1) }}</span>
            <div class="min-w-0"><h2 id="dashboard-title" class="text-xl font-bold leading-snug">{{ $customer->name }}</h2><p class="mt-1 text-xs text-blue-100">{{ __('Customer ID') }}: {{ $customer->customer_id }}</p></div>
        </div>
    </div>
    <x-customer-portal.connection-status :customer="$customer"/>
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
