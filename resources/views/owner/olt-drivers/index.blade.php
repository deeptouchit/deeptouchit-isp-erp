@extends('owner.layouts.app')

@section('page-title', 'OLT Driver Management')

@section('content')
<div class="space-y-3">
    <div class="flex justify-end">
        <a href="{{ route('owner.olt-drivers.create') }}" class="h-[34px] inline-flex items-center gap-1.5 px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold">
            <i class="fas fa-plus text-[10px]"></i><span>Add Driver Profile</span>
        </a>
    </div>

    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Total Drivers" :value="$drivers->count()" icon="fa-microchip" theme="blue" />
        <x-owner.kpi-card title="Verified" :value="$verifiedDriversCount" icon="fa-circle-check" theme="emerald" />
        <x-owner.kpi-card title="Models" :value="$modelsCount" icon="fa-boxes-stacked" theme="cyan" />
        <x-owner.kpi-card title="Protocols" :value="$protocolsCount" icon="fa-network-wired" theme="slate" />
    </div>

    <x-owner.filter-toolbar action="{{ route('owner.olt-drivers.index') }}" reset-url="{{ route('owner.olt-drivers.index') }}" form-id="olt-driver-filter" :show-more-button="false">
        <x-slot:primary>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search vendor, model or driver key..." class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:border-cyan-500 focus:outline-hidden">
        </x-slot:primary>
    </x-owner.filter-toolbar>

    <x-owner.table-shell :has-rows="$drivers->isNotEmpty()" empty-title="No OLT driver profiles configured" empty-message="Add vendor, model, port and protocol compatibility from the Driver Management form." empty-icon="fa-microchip">
        <x-slot:head><tr><th class="text-center">Vendor</th><th class="text-center">Driver Key</th><th class="text-center">Models</th><th class="text-center">Protocol</th><th class="no-sort text-center">Status</th><th class="no-sort text-center">Action</th></tr></x-slot:head>
        <x-slot:body>
            @foreach($drivers as $driver)
                <tr class="hover:bg-slate-50 transition">
                    <td class="text-left font-semibold text-slate-800">{{ $driver->vendor?->name ?? '—' }}</td>
                    <td class="text-center font-mono text-xs text-slate-700">{{ $driver->driver_key }}</td>
                    <td class="text-left text-xs text-slate-700">{{ $driver->models->pluck('model_name')->join(', ') ?: 'All registered models' }}</td>
                    <td class="text-center text-xs text-slate-700">{{ $driver->management_protocol }}</td>
                    <td class="text-center"><span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $driver->is_active && $driver->is_verified ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $driver->is_active && $driver->is_verified ? 'Verified / Active' : 'Inactive' }}</span></td>
                    <td class="text-center"><a href="{{ route('owner.olt-drivers.show', $driver->id) }}" class="text-cyan-700 hover:text-cyan-900 text-xs font-semibold">View</a></td>
                </tr>
            @endforeach
        </x-slot:body>
    </x-owner.table-shell>
</div>
@endsection
