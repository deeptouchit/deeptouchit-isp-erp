@extends('owner.layouts.app')
@section('page-title', 'OLT Driver Profile Details')
@section('content')
@php
    $firmware = $driver->compatibilities->pluck('firmware_pattern')->filter()->join(', ');
    $endpoint = data_get($driver->endpoint_patterns, 'pattern');
    $capabilityLabels = ['onu_inventory' => 'ONU Inventory', 'status' => 'ONU Status', 'optical_signal' => 'Optical Signal', 'distance' => 'Distance', 'reboot' => 'Reboot', 'configure' => 'Configuration', 'learned_mac' => 'Learned MAC'];
@endphp
<div class="space-y-3">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between rounded-md border border-slate-200 bg-white p-[5px] sm:p-3 shadow-xs">
        <div class="min-w-0"><h1 class="truncate text-sm font-bold text-slate-900">{{ $driver->name }}</h1><p class="mt-0.5 text-[11px] text-slate-500"><span>{{ $driver->vendor?->name ?: '—' }}</span><span class="mx-1 text-slate-300">•</span><span class="font-mono">{{ $driver->driver_key }}</span></p></div>
        <div class="flex items-center gap-1.5"><span class="rounded-md px-2 py-1 text-[10px] font-semibold {{ $driver->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $driver->is_active ? 'Active' : 'Inactive' }}</span><a href="{{ route('owner.olt-drivers.edit', $driver) }}" class="h-[32px] inline-flex items-center rounded-md bg-cyan-600 px-3 text-[11px] font-semibold text-white">Edit Driver</a><a href="{{ route('owner.olt-drivers.index') }}" class="h-[32px] inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-3 text-[11px] font-semibold text-slate-600">Back</a></div>
    </div>

    <section class="rounded-md border border-slate-200 bg-white p-3 shadow-xs">
        <h2 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-700">Driver Overview</h2>
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
            @foreach([['Vendor', $driver->vendor?->name], ['Driver Key', $driver->driver_key], ['Management Protocol', $driver->management_protocol], ['OLT Type', $driver->olt_type], ['Firmware Compatibility', $firmware], ['Endpoint Pattern', $endpoint], ['Status', $driver->is_active ? 'Active' : 'Inactive'] ] as [$label, $value])
                <div class="rounded-md border border-slate-200 bg-slate-50 p-2"><span class="block text-[10px] uppercase tracking-wide text-slate-400">{{ $label }}</span><strong class="mt-0.5 block truncate text-xs font-semibold text-slate-700">{{ filled($value) ? $value : '—' }}</strong></div>
            @endforeach
        </div>
    </section>

    <section class="rounded-md border border-slate-200 bg-white p-3 shadow-xs">
        <div class="mb-2 flex items-center justify-between"><h2 class="text-xs font-bold text-slate-700">Supported Models</h2><span class="rounded-md bg-cyan-50 px-2 py-1 text-[10px] font-semibold text-cyan-700">{{ $driver->models->count() }} {{ $driver->models->count() === 1 ? 'Model' : 'Models' }}</span></div>
        <div class="overflow-x-auto"><table class="saas-table"><thead><tr><th>Model Identifier</th><th>PON Type</th><th class="text-right">PON Ports</th></tr></thead><tbody>@forelse($driver->models as $model)<tr><td class="font-medium">{{ $model->model_name }}</td><td><span class="rounded-md bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-600">{{ $model->pon_type ?: '—' }}</span></td><td class="text-right font-mono">{{ $model->pon_port_count ?: '—' }}</td></tr>@empty<tr><td colspan="3" class="py-4 text-center text-xs text-slate-500">No supported models have been configured for this driver.</td></tr>@endforelse</tbody></table></div>
    </section>

    <section class="rounded-md border border-slate-200 bg-white p-3 shadow-xs">
        <h2 class="mb-2 text-xs font-bold text-slate-700">Driver Capabilities</h2>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
            @foreach($capabilityLabels as $key => $label)
                @php($enabled = (bool) data_get($driver->capabilities, $key, false))
                <div class="flex items-center justify-between rounded-md border border-slate-200 bg-slate-50 px-2.5 py-2"><span class="text-[11px] font-semibold text-slate-700">{{ $label }}</span><span class="text-[10px] font-semibold {{ $enabled ? 'text-emerald-600' : 'text-slate-400' }}">{{ $enabled ? '✓ Supported' : '— Not Supported' }}</span></div>
            @endforeach
        </div>
    </section>
</div>
@endsection
