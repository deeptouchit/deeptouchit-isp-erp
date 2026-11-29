@extends('owner.layouts.app')

@section('page-title', 'Automation Logs')

@section('content')
<div class="space-y-3">
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Total Runs" :value="number_format($totalRuns)" icon="fa-chart-line" theme="blue" />
        <x-owner.kpi-card title="Successful Runs" :value="number_format($successRuns)" icon="fa-circle-check" theme="emerald" />
        <x-owner.kpi-card title="Warning Runs" :value="number_format($warningRuns)" icon="fa-triangle-exclamation" theme="amber" />
        <x-owner.kpi-card title="Failed Runs" :value="number_format($failedRuns)" icon="fa-circle-xmark" theme="rose" />
        <x-owner.kpi-card title="Current Page" :value="number_format($logs->count())" icon="fa-list-ol" theme="cyan" />
        <x-owner.kpi-card title="Log Status" value="Active" icon="fa-shield-halved" theme="slate" />
    </div>

    <x-owner.filter-toolbar action="{{ route('owner.automation.logs') }}" reset-url="{{ route('owner.automation.logs') }}" form-id="owner-automation-logs-filter" :show-more-button="false" :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]"><i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-400"></i><input type="search" name="search" value="{{ request('search') }}" placeholder="Search task, trigger or summary..." class="w-full h-[34px] pl-8 pr-3 bg-slate-50 border border-slate-200 rounded-sm text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden"></div>
            <select name="per_page" aria-label="Automation logs per page" class="w-full md:w-28 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs">@foreach([15,20,30,50,100,250,500] as $size)<option value="{{ $size }}" @selected(request('per_page', 15) == $size)>{{ $size }} / page</option>@endforeach</select>
            <select name="status" aria-label="Automation status" class="w-full md:w-32 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs"><option value="">All Statuses</option><option value="success" @selected(request('status') === 'success')>Success</option><option value="warning" @selected(request('status') === 'warning')>Warning</option><option value="failed" @selected(request('status') === 'failed')>Failed</option></select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    <x-owner.table-shell :has-rows="$logs->isNotEmpty()" empty-title="No automation logs found" empty-message="No automation execution records match the current filters." empty-icon="fa-list-check">
        <x-slot:head>
            <tr class="border-b border-slate-100 bg-slate-50/40 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                <th class="w-10 text-center">#</th><th class="w-36 text-center">Timestamp</th><th class="min-w-[220px] text-center">Task Name</th><th class="min-w-[150px] text-center">Trigger</th><th class="w-24 text-center no-sort">Status</th><th class="w-24 text-center">Duration</th><th class="min-w-[260px] text-center">Summary</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($logs as $log)
                <tr>
                    <td class="w-10 text-center font-mono text-slate-500">{{ ($logs->firstItem() ?? 1) + $loop->index }}</td>
                    <td class="w-36 text-center text-slate-500">{{ $log->created_at?->format('d M, Y h:i A') ?: '—' }}</td>
                    <td class="min-w-[220px] text-left font-bold text-slate-800">{{ $log->task_name }}</td>
                    <td class="min-w-[150px] text-center text-slate-600">{{ $log->triggered_by }}</td>
                    <td class="w-24 text-center"><span class="inline-flex min-w-[62px] justify-center px-2 py-0.5 rounded-md text-[10px] font-bold {{ $log->status === 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($log->status === 'warning' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-rose-50 text-rose-700 border border-rose-200') }}">{{ strtoupper($log->status) }}</span></td>
                    <td class="w-24 text-right font-mono text-slate-500">{{ $log->duration_ms }} ms</td>
                    <td class="min-w-[260px] max-w-[420px] text-left truncate text-slate-700" title="{{ $log->output_summary }}">{{ $log->output_summary }}</td>
                </tr>
            @endforeach
        </x-slot:body>
        <x-slot:pagination>
            <div class="flex w-full flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <span class="text-[11px] text-slate-600 whitespace-nowrap">Showing <strong class="font-semibold text-slate-800">{{ $logs->firstItem() ?? 0 }}</strong> to <strong class="font-semibold text-slate-800">{{ $logs->lastItem() ?? 0 }}</strong> of <strong class="font-semibold text-slate-800">{{ $logs->total() }}</strong> results</span>
                @if($logs->hasPages())
                    <nav aria-label="Automation logs pagination" class="flex items-center gap-1">
                        @if($logs->onFirstPage())<span aria-disabled="true" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-slate-200 bg-slate-50 px-2 text-[11px] text-slate-300"><i class="fas fa-chevron-left"></i></span>@else<a href="{{ $logs->previousPageUrl() }}" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-slate-200 bg-white px-2 text-[11px] text-slate-600 hover:border-cyan-300 hover:bg-cyan-50 hover:text-cyan-700" aria-label="Previous page"><i class="fas fa-chevron-left"></i></a>@endif
                        @foreach($logs->getUrlRange(max(1, $logs->currentPage() - 2), min($logs->lastPage(), $logs->currentPage() + 2)) as $page => $url)
                            @if($page == $logs->currentPage())<span aria-current="page" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-cyan-600 bg-cyan-600 px-2 text-[11px] font-semibold text-white">{{ $page }}</span>@else<a href="{{ $url }}" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-slate-200 bg-white px-2 text-[11px] text-slate-600 hover:border-cyan-300 hover:bg-cyan-50 hover:text-cyan-700">{{ $page }}</a>@endif
                        @endforeach
                        @if($logs->hasMorePages())<a href="{{ $logs->nextPageUrl() }}" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-slate-200 bg-white px-2 text-[11px] text-slate-600 hover:border-cyan-300 hover:bg-cyan-50 hover:text-cyan-700" aria-label="Next page"><i class="fas fa-chevron-right"></i></a>@else<span aria-disabled="true" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-slate-200 bg-slate-50 px-2 text-[11px] text-slate-300"><i class="fas fa-chevron-right"></i></span>@endif
                    </nav>
                @endif
            </div>
        </x-slot:pagination>
    </x-owner.table-shell>
</div>
@endsection
