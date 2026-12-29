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
@endphp
<div class="space-y-2.5">
    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white rounded-md border border-slate-200/90 shadow-xs p-[5px] sm:px-3.5 sm:py-2 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-list-check text-xs" aria-hidden="true"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('Automation Logs') }}</h1>
        </div>
        <a href="{{ route('owner.automation.index') }}" class="h-[32px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/80 text-[11px] font-semibold inline-flex items-center gap-1.5 whitespace-nowrap">
            <i class="fas fa-arrow-left text-[10px]" aria-hidden="true"></i>
            <span>{{ __('Back') }}</span>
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

    {{-- Filter Toolbar (AGENTS.md §5) --}}
    <x-owner.filter-toolbar
        action="{{ route('owner.automation.logs') }}"
        reset-url="{{ route('owner.automation.logs') }}"
        form-id="owner-automation-logs-filter"
        :show-more-button="false"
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
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($logs as $log)
                <tr class="whitespace-nowrap hover:bg-slate-50/80 transition">
                    <td class="text-center font-mono text-[11px] text-slate-400">{{ ($logs->firstItem() ?? 1) + $loop->index }}</td>
                    <td class="text-center font-mono text-[11px] text-slate-500">{{ $log->created_at ? platform_date($log->created_at, true) : '—' }}</td>
                    <td class="text-left font-semibold text-slate-800">{{ $log->task_name }}</td>
                    <td class="text-center text-slate-600">{{ $log->triggered_by }}</td>
                    <td class="text-center">
                        <span class="inline-flex justify-center px-2 py-0.5 rounded-sm text-[10px] font-semibold border {{ $log->status === 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($log->status === 'warning' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200') }}">{{ ucfirst($log->status) }}</span>
                    </td>
                    <td class="text-right font-mono text-slate-600">{{ $log->duration_ms }} ms</td>
                    <td class="max-w-[300px] text-left truncate text-slate-700" title="{{ $log->output_summary }}">{{ $log->output_summary }}</td>
                </tr>
            @endforeach
        </x-slot:body>
        <x-slot:pagination>
            @if($logs->hasPages() || $logs->total() > 0)
                {{ $logs->links() }}
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>
</div>
@endsection
