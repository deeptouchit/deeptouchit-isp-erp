@extends('owner.layouts.app')

@section('page-title', 'OLT Drivers')

@push('styles')
<style>
    .owner-table-shell .saas-table thead th {
        padding-top: 6px !important;
        padding-bottom: 6px !important;
    }
    .owner-table-shell .saas-table tbody td {
        padding-top: 3px !important;
        padding-bottom: 3px !important;
        line-height: 1.2 !important;
    }
</style>
@endpush

@section('content')
<div class="space-y-2.5"
     x-data="ownerOltDriversPage()"
     @scroll.window="closeMenu()"
     @resize.window="closeMenu()"
     @keydown.escape.window="closeMenu()">

    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white rounded-md border border-slate-200/90 shadow-xs p-[5px] sm:px-3.5 sm:py-2 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-microchip text-xs" aria-hidden="true"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('OLT Drivers') }}</h1>
        </div>
        <span class="text-[11px] font-mono text-slate-500 whitespace-nowrap">{{ $catalogTotals['runtime_ready'] }}/{{ $catalogTotals['drivers'] }} ready</span>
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

    {{-- Global KPI Cards (6 Metrics, AGENTS.md §4) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Total Drivers" :value="number_format($catalogTotals['drivers'])" icon="fa-microchip" theme="blue" />
        <x-owner.kpi-card title="Runtime Ready" :value="number_format($catalogTotals['runtime_ready'])" icon="fa-bolt" theme="emerald" />
        <x-owner.kpi-card title="Verified" :value="number_format($catalogTotals['verified'])" icon="fa-circle-check" theme="cyan" />
        <x-owner.kpi-card title="Vendors" :value="number_format($catalogTotals['vendors'])" icon="fa-industry" theme="slate" />
        <x-owner.kpi-card title="Models" :value="number_format($catalogTotals['models'])" icon="fa-boxes-stacked" theme="purple" />
        <x-owner.kpi-card title="Connected OLTs" :value="number_format($catalogTotals['connected_olts'])" icon="fa-network-wired" theme="amber" />
    </div>

    {{-- Filter Toolbar (AGENTS.md §5 — <= 4 controls) --}}
    <x-owner.filter-toolbar
        action="{{ route('owner.olt-drivers.index') }}"
        reset-url="{{ route('owner.olt-drivers.index') }}"
        form-id="olt-driver-filter"
        :show-more-button="false"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[160px]">
                <label for="olt-driver-search" class="sr-only">Search OLT drivers</label>
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'" aria-hidden="true"></i>
                <input id="olt-driver-search" type="search" name="search" x-model="searchQuery" value="{{ request('search', '') }}"
                       placeholder="Vendor, model or driver key..."
                       class="w-full h-[34px] pl-8 pr-7 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fas fa-times text-[10px]" aria-hidden="true"></i></button>
            </div>
            <select name="vendor" aria-label="Filter by vendor" class="w-full md:w-40 h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs text-slate-700 focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Vendors</option>
                @foreach($vendors as $vendor)
                    <option value="{{ $vendor->id }}" @selected((string) request('vendor') === (string) $vendor->id)>{{ $vendor->name }}</option>
                @endforeach
            </select>
            <select name="protocol" aria-label="Filter by protocol" class="w-full md:w-32 h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs text-slate-700 focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Protocols</option>
                @foreach($protocols as $protocol)
                    <option value="{{ $protocol }}" @selected(request('protocol') === $protocol)>{{ $protocol }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Filter by driver status" class="w-full md:w-28 h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs text-slate-700 focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    {{-- Hidden global test form --}}
    <form id="oltDriverTestForm" method="POST" class="hidden">@csrf</form>

    {{-- Single Clean Table Shell (AGENTS.md §6) --}}
    <x-owner.table-shell
        :has-rows="$drivers->isNotEmpty()"
        empty-title="No OLT driver profiles found"
        empty-message="No driver profiles match the current filters."
        empty-icon="fa-microchip"
    >
        <x-slot:head>
            <tr>
                <th class="no-sort text-center w-10">#</th>
                <th class="text-center">Vendor</th>
                <th class="text-center">Driver Key</th>
                <th class="text-center">Models</th>
                <th class="text-center">Protocol</th>
                <th class="text-center">OLTs</th>
                <th class="no-sort text-center">Runtime</th>
                <th class="no-sort text-center">Verified</th>
                <th class="no-sort text-center">Status</th>
                <th class="no-sort text-center w-12">Action</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($drivers as $index => $driver)
                @php
                    $menuPayload = [
                        'id' => $driver->id,
                        'name' => $driver->name,
                        'show_url' => route('owner.olt-drivers.show', $driver->id),
                        'test_url' => route('owner.olt-drivers.test', $driver->id),
                    ];
                @endphp
                <tr class="whitespace-nowrap hover:bg-slate-50/80 transition">
                    <td class="text-center font-mono text-[11px] text-slate-400">{{ $index + 1 }}</td>
                    <td class="text-left font-semibold text-slate-800">{{ $driver->vendor?->name ?? '—' }}</td>
                    <td class="text-center font-mono text-[11px] text-slate-700">{{ $driver->driver_key }}</td>
                    <td class="text-left text-[11px] text-slate-700 max-w-[240px] truncate" title="{{ $driver->models->pluck('model_name')->join(', ') }}">{{ $driver->models->pluck('model_name')->join(', ') ?: '—' }}</td>
                    <td class="text-center text-[11px] text-slate-700">{{ $driver->management_protocol }}</td>
                    <td class="text-center font-mono font-semibold {{ $driver->tenant_olts_count > 0 ? 'text-cyan-700' : 'text-slate-400' }}">{{ $driver->tenant_olts_count }}</td>
                    <td class="text-center">
                        <span class="inline-flex px-2 py-0.5 rounded-sm text-[10px] font-semibold border {{ $driver->runtime_registered ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                            {{ $driver->runtime_registered ? 'Ready' : 'Missing' }}
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="inline-flex px-2 py-0.5 rounded-sm text-[10px] font-semibold border {{ $driver->is_verified ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                            {{ $driver->is_verified ? 'Verified' : 'Unverified' }}
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="inline-flex px-2 py-0.5 rounded-sm text-[10px] font-semibold border {{ $driver->is_active ? 'bg-cyan-50 text-cyan-700 border-cyan-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                            {{ $driver->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="text-center">
                        <button type="button"
                                @click.stop="toggleMenu({{ \Illuminate\Support\Js::from($menuPayload) }}, $event)"
                                class="w-5 h-5 rounded-sm border border-slate-200 bg-slate-100 text-slate-600 hover:bg-slate-200 inline-flex items-center justify-center cursor-pointer"
                                aria-label="Actions for {{ $driver->name }}">
                            <i class="fas fa-ellipsis-vertical text-[10px]" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>
    </x-owner.table-shell>

    {{-- Single Global Floating 3-Dot Action Drawer (AGENTS.md §6) --}}
    <div id="oltDriverActionDrawer"
         x-show="activeDriver"
         x-cloak
         @click.outside="closeMenu()"
         class="fixed z-50 w-44 rounded-md border border-slate-200 bg-white p-1 text-xs shadow-xl text-left"
         :style="{ top: menuPos.top, bottom: menuPos.bottom, right: menuPos.right }">
        <a :href="activeDriver ? activeDriver.show_url : '#'"
           class="flex items-center gap-2 rounded-md px-2.5 py-1.5 font-semibold text-slate-700 hover:bg-slate-100">
            <i class="fas fa-eye w-3.5 text-center text-[11px] text-slate-500" aria-hidden="true"></i>
            <span>View Details</span>
        </a>
        <button type="button"
                @click="runDriverTest()"
                class="flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 font-semibold text-cyan-700 hover:bg-cyan-50 cursor-pointer">
            <i class="fas fa-plug w-3.5 text-center text-[11px]" aria-hidden="true"></i>
            <span>Run Runtime Check</span>
        </button>
    </div>
</div>
@endsection

@push('scripts')
<script>
function ownerOltDriversPage() {
    return {
        activeDriver: null,
        menuPos: { top: '0px', right: '0px', bottom: 'auto' },
        closeMenu() {
            this.activeDriver = null;
        },
        toggleMenu(driver, event) {
            if (this.activeDriver && this.activeDriver.id === driver.id) {
                this.activeDriver = null;
                return;
            }
            this.activeDriver = driver;
            const rect = event.currentTarget.getBoundingClientRect();
            const menuHeight = 84;
            const right = Math.max(10, window.innerWidth - rect.right);
            if (rect.bottom + menuHeight > window.innerHeight) {
                this.menuPos = { top: 'auto', bottom: `${Math.max(10, window.innerHeight - rect.top + 2)}px`, right: `${right}px` };
            } else {
                this.menuPos = { top: `${Math.round(rect.bottom) + 2}px`, bottom: 'auto', right: `${right}px` };
            }
        },
        runDriverTest() {
            if (!this.activeDriver) return;
            const form = document.getElementById('oltDriverTestForm');
            if (!form) return;
            form.action = this.activeDriver.test_url;
            this.closeMenu();
            form.submit();
        }
    };
}
</script>
@endpush
