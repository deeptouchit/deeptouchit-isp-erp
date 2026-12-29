@extends('owner.layouts.app')

@section('page-title', 'Mail Test Logs')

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
    $canManageMail = auth()->user()?->owner_capabilities === null
        || in_array('mail.manage', auth()->user()->owner_capabilities, true);
    $showClearBtn = $canManageMail && $mailHealth['total'] > 0;
@endphp
<div class="space-y-2.5">
    {{-- Compact Page Header Card (AGENTS.md §3) --}}
    <div class="bg-white rounded-md border border-slate-200/90 shadow-xs p-[5px] sm:px-3.5 sm:py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-envelope-circle-check text-xs" aria-hidden="true"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('Mail Test Logs') }}</h1>
        </div>
        <div class="grid {{ $showClearBtn ? 'grid-cols-3' : 'grid-cols-2' }} sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('owner.mail-settings.index') }}"
               class="h-[32px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/80 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-sliders-h text-[10px]" aria-hidden="true"></i>
                <span>{{ __('Mail Settings') }}</span>
            </a>
            <a href="{{ route('owner.mail-settings.test-history.export', request()->only(['search', 'test_status'])) }}"
               class="h-[32px] px-2.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-file-csv text-[10px]" aria-hidden="true"></i>
                <span>{{ __('Export CSV') }}</span>
            </a>
            @if($showClearBtn)
                <form id="clear-mail-logs-form" method="POST" action="{{ route('owner.mail-settings.test-history.clear') }}" class="contents sm:block">
                    @csrf
                    @method('DELETE')
                    <button type="button" onclick="confirmClearMailLogs({{ (int) $mailHealth['total'] }})"
                            class="h-[32px] px-2.5 rounded-md bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition cursor-pointer">
                        <i class="fas fa-trash-can text-[10px]" aria-hidden="true"></i>
                        <span>{{ __('Clear History') }}</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs text-emerald-800 flex items-center gap-2">
            <i class="fas fa-circle-check" aria-hidden="true"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Global KPI Cards (AGENTS.md §4) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Total Checks" :value="number_format($mailHealth['total'])" icon="fa-heart-pulse" theme="slate" />
        <x-owner.kpi-card title="Passed" :value="number_format($mailHealth['passed'])" icon="fa-circle-check" theme="emerald" />
        <x-owner.kpi-card title="Failed" :value="number_format($mailHealth['failed'])" icon="fa-circle-xmark" theme="rose" />
        <x-owner.kpi-card title="Last Host" :value="$mailHealth['last']?->host ?? '—'" icon="fa-server" theme="blue" value-class="!font-sans !text-[11px] !font-semibold" />
        <x-owner.kpi-card title="Last Latency" :value="$mailHealth['last']?->latency_ms ? $mailHealth['last']->latency_ms . ' ms' : '—'" icon="fa-gauge-high" theme="cyan" />
        <x-owner.kpi-card title="Last Tested" :value="$mailHealth['last']?->tested_at ? \Carbon\Carbon::parse($mailHealth['last']->tested_at)->format('d M, h:i A') : '—'" icon="fa-clock" theme="amber" value-class="!font-sans !text-[11px] !font-semibold" />
    </div>

    {{-- Filter Toolbar (AGENTS.md §5 — <= 4 controls, no More Filters needed) --}}
    <x-owner.filter-toolbar
        action="{{ route('owner.mail-test-logs.index') }}"
        reset-url="{{ route('owner.mail-test-logs.index') }}"
        form-id="owner-mail-test-logs-filter"
        :show-more-button="false"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[160px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'" aria-hidden="true"></i>
                <label for="mail-test-search" class="sr-only">Search mail test logs</label>
                <input id="mail-test-search" type="search" name="search" x-model="searchQuery" value="{{ request('search') }}"
                       placeholder="Recipient, SMTP host, IP..."
                       class="w-full h-[34px] pl-8 pr-7 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 focus:outline-hidden">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fas fa-times text-[10px]" aria-hidden="true"></i></button>
            </div>
            <select name="test_status" aria-label="Test result status" class="h-[34px] w-full md:w-36 px-2.5 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 focus:outline-hidden">
                <option value="">All Results</option>
                <option value="passed" @selected(request('test_status') === 'passed')>Passed</option>
                <option value="failed" @selected(request('test_status') === 'failed')>Failed</option>
            </select>
            <select name="per_page" aria-label="Logs per page" class="h-[34px] w-full md:w-28 px-2 rounded-sm bg-slate-50 border border-slate-200 text-slate-800 text-xs focus:bg-white focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 focus:outline-hidden">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 20) === $size)>{{ $size }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    {{-- Single Clean Table Shell (NO double card, compact row height, AGENTS.md §6) --}}
    <x-owner.table-shell
        :has-rows="$mailTestLogs->isNotEmpty()"
        empty-title="No SMTP test logs found"
        empty-message="Run a live test email from Mail Settings to verify delivery."
        empty-icon="fa-envelope-circle-check"
    >
        <x-slot:head>
            <tr>
                <th class="text-center w-10 no-sort">#</th>
                <th class="text-center">Recipient</th>
                <th class="text-center">Host</th>
                <th class="text-center">Port</th>
                <th class="text-center">Enc.</th>
                <th class="text-center">Latency</th>
                <th class="text-center">IP Address</th>
                <th class="text-center no-sort">Status</th>
                <th class="text-center">Tested At</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($mailTestLogs as $log)
                <tr class="whitespace-nowrap hover:bg-slate-50/80 transition">
                    <td class="text-center font-mono text-[11px] text-slate-400">{{ ($mailTestLogs->firstItem() ?? 1) + $loop->index }}</td>
                    <td class="text-left font-medium text-slate-800">{{ $log->recipient }}</td>
                    <td class="text-left text-slate-700">{{ $log->host }}</td>
                    <td class="text-center font-mono text-slate-700">{{ $log->port }}</td>
                    <td class="text-center uppercase text-[11px] text-slate-600">{{ $log->encryption }}</td>
                    <td class="text-right font-mono text-slate-700">{{ $log->latency_ms ? number_format((int) $log->latency_ms) . ' ms' : '—' }}</td>
                    <td class="text-center font-mono text-[11px] text-slate-600">{{ $log->ip_address ?: '—' }}</td>
                    <td class="text-center">
                        @if($log->success)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold">Passed</span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-semibold">Failed</span>
                        @endif
                    </td>
                    <td class="text-center font-mono text-[11px] text-slate-500">{{ $log->tested_at ? \Carbon\Carbon::parse($log->tested_at)->format('d M Y, h:i A') : '—' }}</td>
                </tr>
            @endforeach
        </x-slot:body>
        <x-slot:pagination>
            @if($mailTestLogs->hasPages() || $mailTestLogs->total() > 0)
                {{ $mailTestLogs->links() }}
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>
</div>
@endsection

@push('scripts')
<script>
function confirmClearMailLogs(totalCount) {
    const form = document.getElementById('clear-mail-logs-form');
    if (!form) return;
    const countLabel = Number(totalCount || 0).toLocaleString();
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: `Clear ${countLabel} test logs?`,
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
    } else if (confirm(`Clear all ${countLabel} SMTP test logs?`)) {
        form.submit();
    }
}
</script>
@endpush
