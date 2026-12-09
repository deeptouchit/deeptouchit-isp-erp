@extends('owner.layouts.app')

@section('page-title', 'Mail Test Logs')

@section('content')
<div class="space-y-3" x-data="{ searchQuery: @js(request('search', '')) }">
    <!-- Compact Page Header Card -->
    <div class="bg-white rounded-lg border border-slate-200/90 shadow-xs p-[5px] sm:px-4 sm:py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-envelope-circle-check text-xs"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('Mail Test Logs') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('owner.mail-settings.test-history.export') }}" class="h-[34px] px-2.5 sm:px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-file-csv text-[11px]"></i>
                <span>{{ __('Export CSV') }}</span>
            </a>
            @if($mailHealth['total'] > 0)
                <form id="clear-mail-logs-form" method="POST" action="{{ route('owner.mail-settings.test-history.clear') }}">
                    @csrf
                    @method('DELETE')
                    <button type="button" onclick="confirmClearMailLogs()" class="w-full h-[34px] px-2.5 sm:px-3 rounded-md bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                        <i class="fas fa-trash-can text-[11px]"></i>
                        <span>{{ __('Clear History') }}</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800 flex items-center gap-2">
            <i class="fas fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- KPI Strip -->
    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="Total Checks" :value="$mailHealth['total']" icon="fa-heart-pulse" theme="slate" />
        <x-owner.kpi-card title="Passed" :value="$mailHealth['passed']" icon="fa-circle-check" theme="emerald" />
        <x-owner.kpi-card title="Failed" :value="$mailHealth['failed']" icon="fa-circle-xmark" theme="rose" />
        <x-owner.kpi-card title="Last Host" :value="$mailHealth['last']?->host ?? '—'" icon="fa-server" theme="blue" />
        <x-owner.kpi-card title="Last Latency" :value="$mailHealth['last']?->latency_ms ? $mailHealth['last']->latency_ms . ' ms' : '—'" icon="fa-gauge-high" theme="cyan" />
        <x-owner.kpi-card title="Last Tested" :value="$mailHealth['last']?->tested_at ? \Carbon\Carbon::parse($mailHealth['last']->tested_at)->format('d M, h:i A') : '—'" icon="fa-clock" theme="amber" />
    </div>

    <!-- Filter Toolbar -->
    <x-owner.filter-toolbar action="{{ route('owner.mail-test-logs.index') }}" reset-url="{{ route('owner.mail-test-logs.index') }}" form-id="owner-mail-test-logs-filter" :show-more-button="false" :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="text" name="search" x-model="searchQuery" value="{{ request('search') }}" placeholder="Search recipient or SMTP host..." class="w-full h-[34px] pl-8 pr-7 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600"><i class="fas fa-times text-[10px]"></i></button>
            </div>
            <select name="test_status" aria-label="Test status" class="h-[34px] w-full md:w-40 px-2.5 py-0 rounded-md bg-slate-50 border border-slate-200 text-slate-800 text-xs">
                <option value="">All Test Results</option>
                <option value="passed" {{ request('test_status') === 'passed' ? 'selected' : '' }}>Passed</option>
                <option value="failed" {{ request('test_status') === 'failed' ? 'selected' : '' }}>Failed</option>
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    <!-- SMTP Test History Table -->
    <section class="bg-white rounded-md border border-slate-200/90 shadow-xs overflow-hidden">
        <x-owner.table-shell
            :has-rows="$mailTestLogs->isNotEmpty()"
            empty-title="No SMTP test logs found"
            empty-message="Run a live test email from Mail & SMTP Settings to verify delivery."
            empty-icon="fa-envelope-circle-check"
        >
            <x-slot:head>
                <tr>
                    <th class="text-center w-10 no-sort">#</th>
                    <th class="text-center">Recipient</th>
                    <th class="text-center">Host</th>
                    <th class="text-center">Port</th>
                    <th class="text-center">Encryption</th>
                    <th class="text-center">Latency</th>
                    <th class="text-center no-sort">Status</th>
                    <th class="text-center">Tested At</th>
                </tr>
            </x-slot:head>
            <x-slot:body>
                @foreach($mailTestLogs as $log)
                    <tr class="whitespace-nowrap">
                        <td class="text-center font-mono text-xs text-slate-400">{{ ($mailTestLogs->currentPage() - 1) * $mailTestLogs->perPage() + $loop->iteration }}</td>
                        <td class="text-left font-mono text-xs font-semibold text-slate-800">{{ $log->recipient }}</td>
                        <td class="text-left font-mono text-xs">{{ $log->host }}</td>
                        <td class="text-center font-mono text-xs">{{ $log->port }}</td>
                        <td class="text-center uppercase text-xs">{{ $log->encryption }}</td>
                        <td class="text-right font-mono text-xs">{{ $log->latency_ms ? $log->latency_ms . ' ms' : '—' }}</td>
                        <td class="text-center">
                            @if($log->success)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold">Passed</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-semibold">Failed</span>
                            @endif
                        </td>
                        <td class="text-center font-mono text-xs text-slate-500">{{ $log->tested_at ? \Carbon\Carbon::parse($log->tested_at)->format('d M Y, h:i A') : '—' }}</td>
                    </tr>
                @endforeach
            </x-slot:body>
        </x-owner.table-shell>
        @if($mailTestLogs->hasPages())
            <div class="px-4 py-2.5 border-t border-slate-100">
                {{ $mailTestLogs->links() }}
            </div>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
function confirmClearMailLogs() {
    const form = document.getElementById('clear-mail-logs-form');
    if (!form) return;
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Clear SMTP Test History?',
            text: 'All SMTP diagnostic test logs will be permanently deleted.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, Clear All',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) form.submit();
        });
    } else if (confirm('Clear all SMTP test history?')) {
        form.submit();
    }
}
</script>
@endpush
