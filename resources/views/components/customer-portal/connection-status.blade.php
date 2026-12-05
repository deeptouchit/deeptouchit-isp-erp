@props(['customer'])
@php
    $status = $customer->status_badge;
    $online = $customer->online_badge;
@endphp
<div class="rounded-lg border border-white bg-gradient-to-b from-white to-blue-50/50 p-2 shadow-md">
    <div class="flex items-center justify-between gap-2 rounded-md border border-transparent px-3 py-2 {{ $customer->effective_status === 'active' ? 'bg-gradient-to-r from-emerald-50 to-teal-50 text-green-600' : $status['class'] }}">
        <div class="flex min-w-0 items-center gap-3"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full {{ $customer->effective_status === 'active' ? 'bg-green-500 text-white' : 'bg-white/70' }}"><x-customer-portal.icon name="wifi" class="h-7 w-7"/></span><div><p class="text-[11px] text-slate-700">{{ __('Internet status') }}</p><p class="text-base font-bold">{{ $status['label'] }}</p></div></div>
        <span class="shrink-0 rounded-md border px-2 py-1 text-xs font-semibold {{ $online['class'] }}">{{ $online['label'] }}</span>
    </div>
    <div class="grid grid-cols-2 gap-2 px-2 py-3">
        <div class="flex min-w-0 items-center gap-2"><svg class="h-6 w-6 shrink-0 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 18a9 9 0 1 1 16 0M12 4v3M4 12h3M17 12h3M12 15l5-6"/><circle cx="12" cy="15" r="2"/></svg><div class="min-w-0"><p class="text-[10px] text-slate-500">{{ __('Current package') }}</p><p class="text-xs font-bold">{{ $customer->package_display_name }}</p></div></div>
        <div class="flex items-center gap-2 border-l border-slate-300 pl-2"><svg class="h-6 w-6 shrink-0 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 2v6M17 2v6M3 11h18M7 15h2M12 15h2M7 18h2"/></svg><div><p class="text-[10px] text-slate-500">{{ __('Valid until') }}</p><p class="text-xs font-bold">{{ $customer->expiry_date?->translatedFormat('d M Y') ?? __('Not set') }}</p>@if($customer->expiry_date)<p class="text-[9px] text-slate-500">{{ $customer->expiry_date->diffForHumans() }}</p>@endif</div></div>
    </div>
</div>
