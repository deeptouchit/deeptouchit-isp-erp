@extends('owner.layouts.app')

@section('page-title', 'OLT Driver Management')

@section('content')
<div class="space-y-3" x-data="{ activeMenu: null, menuPos: {}, toggleMenu(id, event) { if (this.activeMenu === id) { this.activeMenu = null; return; } const rect = event.currentTarget.getBoundingClientRect(); const top = Math.round(rect.bottom) + 2; const above = top + 190 > window.innerHeight; this.menuPos = { top: above ? 'auto' : top + 'px', bottom: above ? Math.max(10, window.innerHeight - Math.round(rect.top) + 2) + 'px' : 'auto', right: Math.max(10, window.innerWidth - rect.right) + 'px', left: 'auto' }; this.activeMenu = id; } }" @scroll.window="activeMenu = null" @resize.window="activeMenu = null" @keydown.escape.window="activeMenu = null">
    <div class="flex justify-end">
        <a href="{{ route('owner.olt-drivers.create') }}" class="h-[34px] inline-flex items-center gap-1.5 px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold">
            <i class="fas fa-plus text-[10px]"></i><span>Add Driver Profile</span>
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 w-full">
        <x-owner.kpi-card title="Total Drivers" :value="$catalogTotals['drivers']" icon="fa-microchip" theme="blue" />
        <x-owner.kpi-card title="Verified" :value="$catalogTotals['verified']" icon="fa-circle-check" theme="emerald" />
        <x-owner.kpi-card title="Models" :value="$catalogTotals['models']" icon="fa-boxes-stacked" theme="cyan" />
        <x-owner.kpi-card title="Protocols" :value="$catalogTotals['protocols']" icon="fa-network-wired" theme="slate" />
    </div>

    <x-owner.filter-toolbar action="{{ route('owner.olt-drivers.index') }}" reset-url="{{ route('owner.olt-drivers.index') }}" form-id="olt-driver-filter" :show-more-button="false">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <label for="olt-driver-search" class="sr-only">Search OLT drivers</label>
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i>
                <input id="olt-driver-search" type="text" name="search" value="{{ request('search', '') }}" placeholder="Search vendor, model or driver key..." class="w-full h-[34px] pl-8 pr-2.5 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
            </div>
            <select name="vendor" aria-label="Filter by vendor" class="w-full md:w-40 h-[34px] px-2.5 py-0 rounded-sm border border-slate-200 bg-slate-50 text-xs text-slate-700">
                <option value="">All Vendors</option>
                @foreach($vendors as $vendor)
                    <option value="{{ $vendor->id }}" @selected((string) request('vendor') === (string) $vendor->id)>{{ $vendor->name }}</option>
                @endforeach
            </select>
            <select name="protocol" aria-label="Filter by protocol" class="w-full md:w-36 h-[34px] px-2.5 py-0 rounded-sm border border-slate-200 bg-slate-50 text-xs text-slate-700">
                <option value="">All Protocols</option>
                @foreach($protocols as $protocol)
                    <option value="{{ $protocol }}" @selected(request('protocol') === $protocol)>{{ $protocol }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Filter by driver status" class="w-full md:w-32 h-[34px] px-2.5 py-0 rounded-sm border border-slate-200 bg-slate-50 text-xs text-slate-700">
                <option value="">All Status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    <x-owner.table-shell :has-rows="$drivers->isNotEmpty()" empty-title="No OLT driver profiles configured" empty-message="Add vendor, model, port and protocol compatibility from the Driver Management form." empty-icon="fa-microchip">
        <x-slot:head><tr><th class="no-sort text-center w-12">#</th><th class="text-center">Vendor</th><th class="text-center">Driver Key</th><th class="text-center">Models</th><th class="text-center">Protocol</th><th class="no-sort text-center">Runtime</th><th class="no-sort text-center">Verified</th><th class="no-sort text-center">Status</th><th class="no-sort text-center">Action</th></tr></x-slot:head>
        <x-slot:body>
            @foreach($drivers as $index => $driver)
                <tr class="hover:bg-slate-50 transition">
                    <td class="text-center font-mono font-bold text-slate-500">{{ $index + 1 }}</td>
                    <td class="text-left font-semibold text-slate-800">{{ $driver->vendor?->name ?? '—' }}</td>
                    <td class="text-center font-mono text-xs text-slate-700">{{ $driver->driver_key }}</td>
                    <td class="text-left text-xs text-slate-700">{{ $driver->models->pluck('model_name')->join(', ') ?: 'All registered models' }}</td>
                    <td class="text-center text-xs text-slate-700">{{ $driver->management_protocol }}</td>
                    <td class="text-center"><span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $driver->runtime_registered ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $driver->runtime_registered ? 'Registered' : 'Missing' }}</span></td>
                    <td class="text-center"><span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $driver->is_verified ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $driver->is_verified ? 'Verified' : 'Unverified' }}</span></td>
                    <td class="text-center"><span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $driver->is_active ? 'bg-cyan-50 text-cyan-700' : 'bg-slate-100 text-slate-600' }}">{{ $driver->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="text-center">
                        <button type="button" @click="toggleMenu({{ $driver->id }}, $event)" class="w-7 h-7 rounded-md border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 inline-flex items-center justify-center" aria-label="Actions for {{ $driver->name }}"><i class="fas fa-ellipsis-v text-[10px]"></i></button>
                        <template x-teleport="body">
                            <div x-show="activeMenu === {{ $driver->id }}" x-cloak :style="menuPos" @click.outside="activeMenu = null" class="fixed z-50 w-48 rounded-lg border border-slate-200 bg-white p-1 text-xs shadow-lg">
                                <a href="{{ route('owner.olt-drivers.show', $driver->id) }}" class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-slate-50"><i class="fas fa-eye fa-fw"></i> View Details</a>
                                <a href="{{ route('owner.olt-drivers.edit', $driver->id) }}" class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-slate-50"><i class="fas fa-edit fa-fw"></i> Edit Driver</a>
                                <form action="{{ route('owner.olt-drivers.test', $driver->id) }}" method="POST">@csrf<button type="submit" class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-cyan-700 hover:bg-cyan-50"><i class="fas fa-plug fa-fw"></i> Test Driver</button></form>
                                <form id="delete-driver-{{ $driver->id }}" action="{{ route('owner.olt-drivers.destroy', $driver->id) }}" method="POST">@csrf @method('DELETE')<button type="button" @click="activeMenu = null; confirmDeleteDriver({{ $driver->id }}, @js($driver->name))" class="flex w-full items-center gap-2 rounded-md border-t border-slate-100 px-2 py-1.5 text-rose-700 hover:bg-rose-50"><i class="fas fa-trash-alt fa-fw"></i> Delete Driver</button></form>
                            </div>
                        </template>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>
    </x-owner.table-shell>
</div>
@endsection

@push('scripts')
<script>
function confirmDeleteDriver(id, name) {
    Swal.fire({
        title: 'Delete driver profile?',
        html: `You are about to delete <strong>${name}</strong>. This action cannot be undone.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, delete driver',
        cancelButtonText: 'Cancel',
        reverseButtons: true,
    }).then((result) => {
        if (result.isConfirmed) document.getElementById(`delete-driver-${id}`).submit();
    });
}
</script>
@endpush
