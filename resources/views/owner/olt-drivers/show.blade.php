@extends('owner.layouts.app')

@section('page-title', 'OLT Driver Details')

@section('content')
@php
    $endpoint = data_get($driver->endpoint_patterns, 'pattern');
    $capabilityLabels = [
        'onu_inventory' => 'ONU Inventory',
        'status' => 'ONU Status',
        'optical_signal' => 'Optical Signal',
        'distance' => 'Distance',
        'learned_mac' => 'Learned MAC',
        'reboot' => 'Reboot',
        'configure' => 'Configuration',
    ];
@endphp
<div class="space-y-2.5">
    {{-- Compact Header Card --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between rounded-md border border-slate-200/90 bg-white p-[5px] sm:px-3.5 sm:py-2 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-microchip text-xs" aria-hidden="true"></i>
            </span>
            <h1 class="truncate text-sm font-bold text-slate-800">{{ $driver->name }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <form action="{{ route('owner.olt-drivers.test', $driver->id) }}" method="POST" class="contents sm:block">
                @csrf
                <button type="submit" class="h-[32px] px-2.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-plug text-[10px]" aria-hidden="true"></i>
                    <span>{{ __('Runtime Check') }}</span>
                </button>
            </form>
            <a href="{{ route('owner.olt-drivers.index') }}" class="h-[32px] px-3 rounded-md border border-slate-200 bg-slate-100 hover:bg-slate-200 text-[11px] font-semibold text-slate-700 inline-flex items-center justify-center whitespace-nowrap">
                {{ __('Back') }}
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs text-emerald-800 flex items-center gap-2">
            <i class="fas fa-circle-check" aria-hidden="true"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs text-rose-800 flex items-center gap-2">
            <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Driver Overview --}}
    <section class="rounded-md border border-slate-200/90 bg-white p-3 shadow-xs space-y-2">
        <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700">{{ __('Driver Overview') }}</h2>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            @foreach([
                ['Vendor', $driver->vendor?->name],
                ['Driver Key', $driver->driver_key],
                ['Protocol', $driver->management_protocol],
                ['OLT Type', $driver->olt_type],
                ['Runtime Contract', $driver->runtime_registered ? 'Ready (OltDriverContract)' : 'Missing / Invalid'],
                ['Verified At', $driver->verified_at ? $driver->verified_at->format('d M Y, h:i A') : null],
                ['Endpoint / Pattern', $endpoint],
                ['Status', $driver->is_active ? 'Active' : 'Inactive'],
            ] as [$label, $value])
                <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2">
                    <span class="block text-[10px] uppercase tracking-wide text-slate-400">{{ $label }}</span>
                    <strong class="mt-0.5 block truncate text-[11px] font-semibold text-slate-800">{{ filled($value) ? $value : '—' }}</strong>
                </div>
            @endforeach
        </div>
        @if(filled($driver->verification_notes))
            <div class="rounded-md border border-slate-200/80 bg-slate-50 px-2.5 py-2 text-[11px] text-slate-700">
                <span class="font-semibold text-slate-500 mr-1">Notes:</span>{{ $driver->verification_notes }}
            </div>
        @endif
    </section>

    {{-- Supported Models --}}
    <section class="rounded-md border border-slate-200/90 bg-white shadow-xs overflow-hidden">
        <div class="px-3 py-2 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <h2 class="text-xs font-bold text-slate-700">{{ __('Supported Models') }}</h2>
            <span class="rounded-sm bg-cyan-50 border border-cyan-200 px-2 py-0.5 text-[10px] font-semibold text-cyan-700">{{ $driver->models->count() }} {{ $driver->models->count() === 1 ? 'Model' : 'Models' }}</span>
        </div>
        <div class="overflow-x-auto m-[3px]">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="text-center">Brand</th>
                        <th class="text-center">Model Identifier</th>
                        <th class="text-center">PON Type</th>
                        <th class="text-center">PON Ports</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($driver->models as $model)
                        <tr class="whitespace-nowrap">
                            <td class="text-left text-slate-700">{{ $model->brand_name ?: '—' }}</td>
                            <td class="text-left font-semibold text-slate-800">{{ $model->model_name }}</td>
                            <td class="text-center"><span class="inline-flex rounded-sm bg-slate-100 border border-slate-200 px-2 py-0.5 text-[10px] font-semibold text-slate-600">{{ $model->pon_type ?: '—' }}</span></td>
                            <td class="text-center font-mono">{{ $model->pon_port_count ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-xs text-slate-500">No supported models configured for this driver.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Compatibility Rules --}}
    @if($driver->compatibilities->isNotEmpty())
        <section class="rounded-md border border-slate-200/90 bg-white shadow-xs overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <h2 class="text-xs font-bold text-slate-700">{{ __('Compatibility Rules') }}</h2>
                <span class="rounded-sm bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">{{ $driver->compatibilities->count() }}</span>
            </div>
            <div class="overflow-x-auto m-[3px]">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th class="text-center">Model</th>
                            <th class="text-center">Firmware</th>
                            <th class="text-center">Hardware</th>
                            <th class="text-center no-sort">Verified</th>
                            <th class="text-center">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($driver->compatibilities as $compat)
                            <tr class="whitespace-nowrap">
                                <td class="text-left font-medium">{{ $compat->model?->model_name ?: '—' }}</td>
                                <td class="text-center font-mono">{{ $compat->firmware_pattern ?: '—' }}</td>
                                <td class="text-center font-mono">{{ $compat->hardware_pattern ?: '—' }}</td>
                                <td class="text-center"><span class="inline-flex rounded-sm px-2 py-0.5 text-[10px] font-semibold border {{ $compat->is_verified ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">{{ $compat->is_verified ? 'Verified' : 'Unverified' }}</span></td>
                                <td class="text-left text-slate-600">{{ $compat->notes ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- Connected OLTs --}}
    <section class="rounded-md border border-slate-200/90 bg-white shadow-xs overflow-hidden">
        <div class="px-3 py-2 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <h2 class="text-xs font-bold text-slate-700">{{ __('Connected OLTs') }}</h2>
            <span class="rounded-sm bg-slate-100 border border-slate-200 px-2 py-0.5 text-[10px] font-semibold text-slate-700">{{ $driver->tenantOlts->count() }}</span>
        </div>
        <div class="overflow-x-auto m-[3px]">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="text-center">OLT Name</th>
                        <th class="text-center">ISP Tenant</th>
                        <th class="text-center">Model</th>
                        <th class="text-center">Port</th>
                        <th class="text-center no-sort">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($driver->tenantOlts as $olt)
                        <tr class="whitespace-nowrap">
                            <td class="text-left font-semibold text-slate-800">{{ $olt->name }}</td>
                            <td class="text-left text-slate-700">{{ $olt->tenant?->company_name ?: $olt->tenant?->name ?: '—' }}</td>
                            <td class="text-center font-mono text-[11px]">{{ $olt->model ?: '—' }}</td>
                            <td class="text-center font-mono">{{ $olt->web_port ?: '—' }}</td>
                            <td class="text-center"><span class="inline-flex rounded-sm px-2 py-0.5 text-[10px] font-semibold border {{ $olt->status === 'online' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">{{ ucfirst($olt->status ?: 'unknown') }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-center text-xs text-slate-500">No tenant OLTs are currently linked to this driver.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Driver Capabilities --}}
    <section class="rounded-md border border-slate-200/90 bg-white p-3 shadow-xs">
        <h2 class="mb-2 text-xs font-bold text-slate-700">{{ __('Driver Capabilities') }}</h2>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
            @foreach($capabilityLabels as $key => $label)
                @php($enabled = (bool) data_get($driver->capabilities, $key, false))
                <div class="flex items-center justify-between rounded-md border border-slate-200/80 bg-slate-50 px-2.5 py-2">
                    <span class="text-[11px] font-semibold text-slate-700">{{ $label }}</span>
                    <span class="text-[10px] font-semibold {{ $enabled ? 'text-emerald-600' : 'text-slate-400' }}">{{ $enabled ? '✓ Yes' : '— No' }}</span>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
