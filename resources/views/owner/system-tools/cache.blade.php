@extends('owner.layouts.app')

@section('page-title', 'Cache Management')

@push('styles')
<style>
    .cache-mgmt-table .saas-table thead th {
        padding: 6px 8px;
        font-size: 10px;
        white-space: nowrap;
    }
    .cache-mgmt-table .saas-table tbody td {
        padding: 3px 8px;
        font-size: 11px;
        line-height: 1.35;
        white-space: nowrap;
        vertical-align: middle;
    }
    @media (max-width: 639.98px) {
        .cache-mgmt-header {
            padding: 5px;
        }
    }
</style>
@endpush

@section('content')
<div class="space-y-3" x-data="{ running: false }">
    {{-- Compact Header Card (Mobile Header Card Rule) --}}
    <div class="cache-mgmt-header bg-white border border-slate-200/90 rounded-lg shadow-2xs sm:px-3 sm:py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3">
        <div class="flex min-w-0 items-center gap-2">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 inline-flex items-center justify-center flex-shrink-0">
                <i class="fas fa-broom text-[11px]"></i>
            </span>
            <h1 class="text-sm font-semibold text-slate-800 truncate whitespace-nowrap">Cache Management</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <form method="POST" action="{{ route('owner.cache-management.clear') }}" @submit="running = true" class="contents sm:block">
                @csrf
                <input type="hidden" name="action" value="optimize_all">
                <button type="submit" :disabled="running" class="h-[34px] px-3 rounded-md bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap w-full sm:w-auto">
                    <i class="fas fa-bolt text-[10px]"></i><span>Optimize All</span>
                </button>
            </form>
            <form method="POST" action="{{ route('owner.cache-management.clear') }}" onsubmit="return confirmCacheAction(event, this, 'Clear all application caches?', 'Config, route, view, event and application caches will be cleared.')" class="contents sm:block">
                @csrf
                <input type="hidden" name="action" value="all">
                <button type="submit" :disabled="running" class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 disabled:opacity-60 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap w-full sm:w-auto">
                    <i class="fas fa-broom text-[10px]"></i><span>Clear All</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Dynamic Uniform KPI Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Config Cache" :value="$configCached ? 'Cached' : 'Not Cached'" icon="fa-gear" :theme="$configCached ? 'emerald' : 'amber'" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="Route Cache" :value="$routesCached ? 'Cached' : 'Not Cached'" icon="fa-route" :theme="$routesCached ? 'emerald' : 'amber'" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="View Cache" :value="$viewsSummary" icon="fa-file-code" theme="purple" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="Event Cache" :value="$eventsCached ? 'Cached' : 'Not Cached'" icon="fa-bolt" :theme="$eventsCached ? 'emerald' : 'amber'" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="App Cache" :value="$appCacheSummary" icon="fa-database" theme="blue" value-class="!font-sans !text-xs !font-bold" />
        <x-owner.kpi-card title="Storage Logs" :value="$logsSummary" icon="fa-file-lines" theme="slate" value-class="!font-sans !text-xs !font-bold" />
    </div>

    {{-- Cache Optimize & Clear Commands Table --}}
    <section class="cache-mgmt-table bg-white border border-slate-200/90 rounded-md shadow-2xs overflow-hidden">
        <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
            <span class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-700 border border-cyan-100 inline-flex items-center justify-center flex-shrink-0">
                <i class="fas fa-layer-group text-[10px]"></i>
            </span>
            <h2 class="text-xs font-semibold text-slate-800 truncate">Production Cache Commands</h2>
        </div>

        <x-owner.table-shell :has-rows="!empty($optimizeCommands) || !empty($maintenanceCommands)" empty-title="No commands configured" empty-message="Add commands in config/system_tools.php." empty-icon="fa-terminal">
            <x-slot:head>
                <tr>
                    <th class="text-center no-sort w-10">#</th>
                    <th class="text-center">Type</th>
                    <th class="text-center">Command</th>
                    <th class="text-center">Description</th>
                    <th class="text-center no-sort w-28">Action</th>
                </tr>
            </x-slot:head>
            <x-slot:body>
                @php($rowNum = 0)
                @foreach($optimizeCommands as $command => $description)
                    @php($rowNum++)
                    <tr>
                        <td class="text-center font-mono text-slate-500">{{ $rowNum }}</td>
                        <td class="text-center">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-[4px] border border-emerald-200 bg-emerald-50 text-emerald-700 text-[10px] font-semibold">Optimize</span>
                        </td>
                        <td class="text-left font-mono font-semibold text-emerald-700">{{ $command }}</td>
                        <td class="text-left text-slate-600">{{ $description }}</td>
                        <td class="text-center">
                            <form method="POST" action="{{ route('owner.cache-management.clear') }}" @submit="running = true">
                                @csrf
                                <input type="hidden" name="action" value="{{ $command }}">
                                <button type="submit" :disabled="running" class="h-[26px] min-w-[78px] px-2.5 rounded-md bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-[10px] font-semibold inline-flex items-center justify-center gap-1">
                                    <i class="fas fa-bolt text-[9px]"></i><span>Run</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                @foreach($maintenanceCommands as $command => $description)
                    @php($rowNum++)
                    <tr>
                        <td class="text-center font-mono text-slate-500">{{ $rowNum }}</td>
                        <td class="text-center">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-[4px] border border-rose-200 bg-rose-50 text-rose-700 text-[10px] font-semibold">Clear</span>
                        </td>
                        <td class="text-left font-mono font-semibold text-rose-600">{{ $command }}</td>
                        <td class="text-left text-slate-600">{{ $description }}</td>
                        <td class="text-center">
                            <form method="POST" action="{{ route('owner.cache-management.clear') }}" onsubmit="return confirmCacheAction(event, this, 'Run {{ $command }}?', 'This will clear the selected Laravel cache.')">
                                @csrf
                                <input type="hidden" name="action" value="{{ $command }}">
                                <button type="submit" :disabled="running" class="h-[26px] min-w-[78px] px-2.5 rounded-md bg-amber-400 hover:bg-amber-500 disabled:opacity-60 text-slate-900 text-[10px] font-semibold inline-flex items-center justify-center gap-1">
                                    <i class="fas fa-play text-[9px]"></i><span>Run</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-slot:body>
        </x-owner.table-shell>
    </section>

    @include('owner.system-tools.partials.terminal-console')
</div>
@endsection

@push('scripts')
<script>
    function confirmCacheAction(event, form, title, text) {
        event.preventDefault();
        if (typeof Swal === 'undefined') {
            if (window.confirm(`${title}\n\n${text}`)) form.submit();
            return false;
        }
        Swal.fire({
            title: title,
            text: text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Proceed',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#0891b2',
            reverseButtons: true,
        }).then((result) => {
            if (result.isConfirmed) form.submit();
        });
        return false;
    }
</script>
@endpush
