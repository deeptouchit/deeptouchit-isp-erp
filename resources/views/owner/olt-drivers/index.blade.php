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
        <x-owner.kpi-card title="Verified" :value="0" icon="fa-circle-check" theme="emerald" />
        <x-owner.kpi-card title="Models" :value="0" icon="fa-boxes-stacked" theme="cyan" />
        <x-owner.kpi-card title="Protocols" :value="0" icon="fa-network-wired" theme="slate" />
    </div>

    <x-owner.filter-toolbar action="{{ route('owner.olt-drivers.index') }}" reset-url="{{ route('owner.olt-drivers.index') }}" form-id="olt-driver-filter" :show-more-button="false">
        <x-slot:primary>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search vendor, model or driver key..." class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:border-cyan-500 focus:outline-hidden">
        </x-slot:primary>
    </x-owner.filter-toolbar>

    <x-owner.table-shell :has-rows="$drivers->isNotEmpty()" empty-title="No OLT driver profiles configured" empty-message="Add vendor, model, port and protocol compatibility after the registry database is connected." empty-icon="fa-microchip">
        <x-slot:head><tr><th class="text-center">Vendor</th><th class="text-center">Driver Key</th><th class="text-center">Models</th><th class="text-center">Protocol</th><th class="no-sort text-center">Status</th><th class="no-sort text-center">Action</th></tr></x-slot:head>
        <x-slot:body></x-slot:body>
    </x-owner.table-shell>
</div>
@endsection
