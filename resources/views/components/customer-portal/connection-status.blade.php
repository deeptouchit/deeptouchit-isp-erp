@props(['customer'])
@php
    $status = $customer->status_badge;
    $online = $customer->online_badge;
@endphp
<div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
    <div class="flex items-center justify-between gap-2 rounded-md border p-3 {{ $status['class'] }}">
        <div class="flex min-w-0 items-center gap-3"><x-customer-portal.icon name="wifi" class="h-8 w-8 shrink-0"/><div><p class="text-xs">{{ __('Internet status') }}</p><p class="text-lg font-bold">{{ $status['label'] }}</p></div></div>
        <span class="shrink-0 rounded-md border px-2 py-1 text-xs font-semibold {{ $online['class'] }}">{{ $online['label'] }}</span>
    </div>
    <div class="mt-4 grid grid-cols-2 gap-3">
        <div class="min-w-0"><p class="text-xs text-slate-500">{{ __('Current package') }}</p><p class="mt-1 font-semibold">{{ $customer->package_display_name }}</p></div>
        <div class="border-l border-slate-200 pl-3"><p class="text-xs text-slate-500">{{ __('Valid until') }}</p><p class="mt-1 text-sm font-semibold">{{ $customer->expiry_date?->translatedFormat('d M Y') ?? __('Not set') }}</p>@if($customer->expiry_date)<p class="mt-1 text-xs text-slate-500">{{ $customer->expiry_date->diffForHumans() }}</p>@endif</div>
    </div>
</div>
