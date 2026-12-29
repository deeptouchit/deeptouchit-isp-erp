@extends('owner.layouts.app')

@section('page-title', 'Automation Logs')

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
@php
    $successRate = $totalRuns > 0 ? round(($successRuns / $totalRuns) * 100) . '%' : '0%';
    $autoLogMoreCount = (request()->filled('triggered_by') ? 1 : 0)
        + (request()->filled('start_date') ? 1 : 0)
        + (request()->filled('end_date') ? 1 : 0);
@endphp
<div class="space-y-2.5"
     x-data="ownerAutomationLogsPage()"
     @scroll.window="closeMenu()"
     @resize.window="closeMenu()"
     @keydown.escape.window="closeMenu(); showDetails = false">

    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white rounded-md border border-slate-200/90 shadow-xs p-[5px] sm:px-3.5 sm:py-2 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-list-check text-xs" aria-hidden="true"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('Automation Logs') }}</h1>
        </div>
        <a href="{{ route('owner.automation.index') }}" class="h-[32px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/80 text-[11px] font-semibold inline-flex items-center gap-1.5 whitespace-nowrap">
            <i class="fas fa-sliders text-[10px]" aria-hidden="true"></i>
            <span>{{ __('Automation') }}</span>
        </a>
    </div>

    {{-- Global KPI Cards (6 Dynamic Metrics, AGENTS.md §4) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Total Runs" :value="number_format($totalRuns)" icon="fa-chart-line" theme="blue" />
        <x-owner.kpi-card title="Successful" :value="number_format($successRuns)" icon="fa-circle-check" theme="emerald" />
        <x-owner.kpi-card title="Warnings" :value="number_format($warningRuns)" icon="fa-triangle-exclamation" theme="amber" />
        <x-owner.kpi-card title="Failed" :value="number_format($failedRuns)" icon="fa-circle-xmark" theme="rose" />
        <x-owner.kpi-card title="Filtered" :value="number_format($logs->total())" icon="fa-filter" theme="cyan" />
        <x-owner.kpi-card title="Success Rate" :value="$successRate" icon="fa-gauge-high" theme="purple" />
    </div>

    {{-- 2-Tier Filter Toolbar (AGENTS.md §5) --}}
    <x-owner.filter-toolbar
        action="{{ route('owner.automation.logs') }}"
        reset-url="{{ route('owner.automation.logs') }}"
        form-id="owner-automation-logs-filter"
        :show-more-open="$autoLogMoreCount > 0"
        :active-more-count="$autoLogMoreCount"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[160px]">
                <label for="auto-logs-search" class="sr-only">Search automation logs</label>
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'" aria-hidden="true"></i>
                <input id="auto-logs-search" type="search" name="search" x-model="searchQuery" value="{{ request('search') }}"
                       placeholder="Search task, trigger or summary..."
                       class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-sm text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fas fa-times text-[10px]" aria-hidden="true"></i></button>
            </div>
            <select name="task_name" aria-label="Task name" class="w-full md:w-48 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Tasks</option>
                @foreach($taskNames as $tName)
                    <option value="{{ $tName }}" @selected(request('task_name') === $tName)>{{ $tName }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Automation status" class="w-full md:w-32 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Statuses</option>
                <option value="success" @selected(request('status') === 'success')>Success</option>
                <option value="warning" @selected(request('status') === 'warning')>Warning</option>
                <option value="failed" @selected(request('status') === 'failed')>Failed</option>
            </select>
            <select name="per_page" aria-label="Automation logs per page" class="w-full md:w-28 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 20) === $size)>{{ $size }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <select name="triggered_by" aria-label="Triggered by" class="w-full md:w-48 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Triggers</option>
                @foreach($triggers as $trig)
                    <option value="{{ $trig }}" @selected(request('triggered_by') === $trig)>{{ $trig }}</option>
                @endforeach
            </select>
            <input type="date" name="start_date" aria-label="From date" value="{{ request('start_date') }}"
                   class="w-full md:w-36 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
            <input type="date" name="end_date" aria-label="To date" value="{{ request('end_date') }}"
                   class="w-full md:w-36 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- Table Shell (compact row height, sharp 4px badges, AGENTS.md §6) --}}
    <x-owner.table-shell
        :has-rows="$logs->isNotEmpty()"
        empty-title="No automation logs found"
        empty-message="No automation execution records match the current filters."
        empty-icon="fa-list-check"
    >
        <x-slot:head>
            <tr>
                <th class="w-10 text-center no-sort">#</th>
                <th class="text-center">Timestamp</th>
                <th class="text-center">Task Name</th>
                <th class="text-center">Trigger</th>
                <th class="text-center no-sort">Status</th>
                <th class="text-center">Duration</th>
                <th class="text-center">Summary</th>
                <th class="text-center no-sort w-12">Action</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($logs as $log)
                @php
                    $detailsPayload = [
                        'id' => $log->id,
                        'task_name' => $log->task_name,
                        'triggered_by' => $log->triggered_by ?: '—',
                        'status' => $log->status ?: '—',
                        'duration_ms' => (int) ($log->duration_ms ?? 0),
                        'output_summary' => $log->output_summary ?: '—',
                        'timestamp' => $log->created_at ? platform_date($log->created_at, true) : '—',
                        'metrics' => $log->metrics ? json_encode($log->metrics, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
                    ];
                @endphp
                <tr class="whitespace-nowrap hover:bg-slate-50/80 transition">
                    <td class="text-center font-mono text-[11px] text-slate-400">{{ ($logs->firstItem() ?? 1) + $loop->index }}</td>
                    <td class="text-center font-mono text-[11px] text-slate-500">{{ $log->created_at ? platform_date($log->created_at, true) : '—' }}</td>
                    <td class="text-left font-semibold text-slate-800">{{ $log->task_name }}</td>
                    <td class="text-center text-slate-600">{{ $log->triggered_by }}</td>
                    <td class="text-center">
                        <span class="inline-flex justify-center px-2 py-0.5 rounded-sm text-[10px] font-semibold border {{ $log->status === 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($log->status === 'warning' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200') }}">{{ ucfirst($log->status) }}</span>
                    </td>
                    <td class="text-right font-mono text-slate-600">{{ number_format((int) $log->duration_ms) }} ms</td>
                    <td class="max-w-[260px] text-left truncate text-slate-700" title="{{ $log->output_summary }}">{{ $log->output_summary }}</td>
                    <td class="text-center">
                        <button type="button"
                                aria-label="View automation log details"
                                @click.stop="toggleMenu({{ \Illuminate\Support\Js::from($detailsPayload) }}, $event)"
                                class="w-5 h-5 inline-flex items-center justify-center rounded-sm bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200 transition cursor-pointer">
                            <i class="fas fa-ellipsis-vertical text-[10px]" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>
        <x-slot:pagination>
            @if($logs->hasPages() || $logs->total() > 0)
                {{ $logs->links() }}
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>

    {{-- Single Global Floating 3-Dot Action Drawer --}}
    <div id="autoLogActionDrawer"
         x-show="activeLog"
         x-cloak
         @click.outside="closeMenu()"
         class="fixed z-50 w-40 rounded-md border border-slate-200 bg-white p-1 shadow-xl text-left text-xs"
         :style="{ top: menuPos.top, bottom: menuPos.bottom, right: menuPos.right }">
        <button type="button"
                @click="openDetails()"
                class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md font-semibold text-cyan-700 hover:bg-cyan-50 cursor-pointer">
            <i class="fas fa-circle-info w-3.5 text-center text-[11px]" aria-hidden="true"></i>
            <span>{{ __('View Details') }}</span>
        </button>
    </div>

    {{-- Light Natural Details Modal (AGENTS.md §7) --}}
    <div x-show="showDetails" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs" @click.self="showDetails = false">
        <div class="w-full max-w-lg overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl max-h-[85vh] flex flex-col" role="dialog" aria-modal="true" aria-label="Automation log details">
            <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-4 py-3">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-md border border-cyan-100 bg-cyan-50 text-cyan-600">
                        <i class="fas fa-list-check text-xs" aria-hidden="true"></i>
                    </span>
                    <h2 class="text-sm font-bold text-slate-800">{{ __('Automation Log Details') }}</h2>
                </div>
                <button type="button" @click="showDetails = false" aria-label="Close" class="flex h-7 w-7 items-center justify-center rounded-md text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 cursor-pointer">
                    <i class="fas fa-times text-xs" aria-hidden="true"></i>
                </button>
            </div>
            <div class="p-4 space-y-2.5 overflow-y-auto text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2 col-span-2">
                        <span class="block text-[10px] font-semibold uppercase text-slate-400">Task Name</span>
                        <strong class="mt-0.5 block text-slate-800" x-text="selectedLog.task_name || '—'"></strong>
                    </div>
                    <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2">
                        <span class="block text-[10px] font-semibold uppercase text-slate-400">Trigger</span>
                        <strong class="mt-0.5 block text-slate-800" x-text="selectedLog.triggered_by || '—'"></strong>
                    </div>
                    <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2">
                        <span class="block text-[10px] font-semibold uppercase text-slate-400">Status</span>
                        <strong class="mt-0.5 block capitalize text-slate-800" x-text="selectedLog.status || '—'"></strong>
                    </div>
                    <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2">
                        <span class="block text-[10px] font-semibold uppercase text-slate-400">Duration</span>
                        <strong class="mt-0.5 block font-mono text-slate-800" x-text="(selectedLog.duration_ms ?? 0) + ' ms'"></strong>
                    </div>
                    <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2">
                        <span class="block text-[10px] font-semibold uppercase text-slate-400">Timestamp</span>
                        <strong class="mt-0.5 block font-mono text-slate-800" x-text="selectedLog.timestamp || '—'"></strong>
                    </div>
                </div>
                <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2.5">
                    <span class="mb-1 block text-[10px] font-semibold uppercase text-slate-400">Output Summary</span>
                    <p class="whitespace-pre-wrap break-words text-slate-800 leading-relaxed" x-text="selectedLog.output_summary || '—'"></p>
                </div>
                <template x-if="selectedLog.metrics">
                    <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2.5">
                        <span class="mb-1 block text-[10px] font-semibold uppercase text-slate-400">Metrics (JSON)</span>
                        <pre class="font-mono text-[11px] text-slate-700 whitespace-pre-wrap break-all overflow-x-auto" x-text="selectedLog.metrics"></pre>
                    </div>
                </template>
            </div>
            <div class="flex justify-end border-t border-slate-200 bg-slate-50 px-4 py-2.5">
                <button type="button" @click="showDetails = false" class="h-[32px] px-3.5 rounded-md border border-slate-200 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-700 cursor-pointer">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function ownerAutomationLogsPage() {
    return {
        showDetails: false,
        activeLog: null,
        selectedLog: {},
        menuPos: { top: '0px', right: '0px', bottom: 'auto' },
        closeMenu() {
            this.activeLog = null;
        },
        openDetails() {
            this.activeLog = null;
            this.showDetails = true;
        },
        toggleMenu(item, event) {
            if (this.activeLog && this.activeLog.id === item.id) {
                this.activeLog = null;
                return;
            }
            this.selectedLog = item;
            this.activeLog = item;
            const rect = event.currentTarget.getBoundingClientRect();
            const menuHeight = 52;
            const right = Math.max(10, window.innerWidth - rect.right);
            if (rect.bottom + menuHeight > window.innerHeight) {
                this.menuPos = { top: 'auto', bottom: `${Math.max(10, window.innerHeight - rect.top + 2)}px`, right: `${right}px` };
            } else {
                this.menuPos = { top: `${Math.round(rect.bottom) + 2}px`, bottom: 'auto', right: `${right}px` };
            }
        }
    };
}
</script>
@endpush
