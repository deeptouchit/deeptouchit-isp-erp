@extends('owner.layouts.app')

@section('page-title', 'Security Audit Logs')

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
    $securityMoreCount = (request()->filled('event_type') ? 1 : 0)
        + (request()->filled('actor_type') ? 1 : 0)
        + (request()->filled('start_date') ? 1 : 0)
        + (request()->filled('end_date') ? 1 : 0);
@endphp
<div x-data="securityAuditLogsPage()"
     @scroll.window="closeMenu()"
     @resize.window="closeMenu()"
     @keydown.escape.window="closeMenu(); detailsOpen = false"
     class="space-y-2.5">

    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white border border-slate-200/90 rounded-md shadow-xs p-[5px] sm:px-3.5 sm:py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-shield-halved text-xs" aria-hidden="true"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('Security Audit Logs') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('owner.security.index') }}"
               class="h-[32px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/80 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-sliders text-[10px]" aria-hidden="true"></i>
                <span>{{ __('Security Settings') }}</span>
            </a>
            <a href="{{ route('owner.security.audit-logs') }}"
               class="h-[32px] px-2.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-arrows-rotate text-[10px]" aria-hidden="true"></i>
                <span>{{ __('Refresh') }}</span>
            </a>
        </div>
    </div>

    {{-- Global KPI Cards (AGENTS.md §4) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Audit Events" :value="number_format($totalLogsCount)" icon="fa-list-check" theme="blue" />
        <x-owner.kpi-card title="Warnings" :value="number_format($warningCount)" icon="fa-triangle-exclamation" theme="amber" />
        <x-owner.kpi-card title="Critical / Alert" :value="number_format($criticalCount)" icon="fa-radiation" theme="rose" />
        <x-owner.kpi-card title="Blocked" :value="number_format($blockedCount)" icon="fa-ban" theme="purple" />
        <x-owner.kpi-card title="Event Types" :value="number_format($eventTypes->count())" icon="fa-tags" theme="cyan" />
        <x-owner.kpi-card title="Filtered" :value="number_format($auditLogs->total())" icon="fa-filter" theme="slate" />
    </div>

    {{-- 2-Tier Filter Toolbar (AGENTS.md §5) --}}
    <x-owner.filter-toolbar
        action="{{ route('owner.security.audit-logs') }}"
        reset-url="{{ route('owner.security.audit-logs') }}"
        form-id="owner-security-audit-filter"
        :show-more-open="$securityMoreCount > 0"
        :active-more-count="$securityMoreCount"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[160px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'" aria-hidden="true"></i>
                <label for="security-audit-search" class="sr-only">Search security audit logs</label>
                <input id="security-audit-search" x-model="searchQuery" type="search" name="search" value="{{ request('search') }}"
                       placeholder="Event, actor, IP, URL..."
                       class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-sm text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fas fa-times text-[10px]" aria-hidden="true"></i></button>
            </div>
            <select name="severity" aria-label="Severity" class="w-full md:w-32 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Severity</option>
                @foreach(['info', 'warning', 'critical', 'alert'] as $level)
                    <option value="{{ $level }}" @selected(request('severity') === $level)>{{ ucfirst($level) }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Status" class="w-full md:w-32 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Status</option>
                @foreach(['logged', 'resolved', 'alerted', 'blocked'] as $state)
                    <option value="{{ $state }}" @selected(request('status') === $state)>{{ ucfirst($state) }}</option>
                @endforeach
            </select>
            <select name="per_page" aria-label="Rows per page" class="w-full md:w-28 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 15) === $size)>{{ $size }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>

        <x-slot:secondary>
            <select name="event_type" aria-label="Event type" class="w-full md:w-48 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Event Types</option>
                @foreach($eventTypes as $eventType)
                    <option value="{{ $eventType }}" @selected(request('event_type') === $eventType)>{{ $eventType }}</option>
                @endforeach
            </select>
            <select name="actor_type" aria-label="Actor type" class="w-full md:w-40 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Actors</option>
                @foreach($actorTypes as $actorType)
                    <option value="{{ $actorType }}" @selected(request('actor_type') === $actorType)>{{ ucfirst($actorType) }}</option>
                @endforeach
            </select>
            <input type="date" name="start_date" aria-label="From date" value="{{ request('start_date') }}"
                   class="w-full md:w-36 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
            <input type="date" name="end_date" aria-label="To date" value="{{ request('end_date') }}"
                   class="w-full md:w-36 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- Compact Table Shell (matching activity_logs & sms_logs, AGENTS.md §6) --}}
    <x-owner.table-shell
        :has-rows="$auditLogs->isNotEmpty()"
        empty-title="No security audit logs found"
        empty-message="No security events match the current filters."
        empty-icon="fa-shield-halved"
    >
        <x-slot:head>
            <tr>
                <th class="w-12 text-center no-sort">#</th>
                <th class="text-center">Severity</th>
                <th class="text-center">Event</th>
                <th class="text-center">Actor</th>
                <th class="text-center">Method</th>
                <th class="text-center">IP Address</th>
                <th class="text-center no-sort">Status</th>
                <th class="text-center">Timestamp</th>
                <th class="text-center no-sort w-12">Action</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($auditLogs as $log)
                @php
                    $severity = strtolower($log->severity ?: 'info');
                    $status = strtolower($log->status ?: 'logged');
                    $actorDisplay = $log->actor_name ?: ucfirst($log->actor_type ?: 'System');
                    $rowPayload = [
                        'id' => $log->id,
                        'event_type' => $log->event_type,
                        'severity' => strtoupper($severity),
                        'status' => ucfirst($status),
                        'actor' => $actorDisplay,
                        'actor_type' => $log->actor_type ?: '—',
                        'ip_address' => $log->ip_address ?: '—',
                        'request_method' => $log->request_method ?: '—',
                        'request_url' => $log->request_url ?: '—',
                        'user_agent' => $log->user_agent ?: '—',
                        'description' => $log->description ?: '—',
                        'details' => $log->details ? json_encode($log->details, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '{}',
                        'created_at' => $log->created_at ? platform_date($log->created_at, true) : '—',
                    ];
                @endphp
                <tr class="whitespace-nowrap hover:bg-slate-50/80 transition">
                    <td class="text-center font-mono text-[11px] text-slate-400">{{ ($auditLogs->firstItem() ?? 1) + $loop->index }}</td>
                    <td class="text-center">
                        @if(in_array($severity, ['critical', 'alert'], true))
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">{{ ucfirst($severity) }}</span>
                        @elseif($severity === 'warning')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">Warning</span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">Info</span>
                        @endif
                    </td>
                    <td class="text-left font-mono text-[11px] font-semibold text-slate-800" title="{{ $log->description }}">{{ $log->event_type }}</td>
                    <td class="text-left text-slate-800 font-medium max-w-[200px] truncate">{{ $actorDisplay }}</td>
                    <td class="text-center font-mono text-[11px] text-slate-600">{{ $log->request_method ?: '—' }}</td>
                    <td class="text-center font-mono text-[11px] text-slate-600">{{ $log->ip_address ?: '—' }}</td>
                    <td class="text-center">
                        @if(in_array($status, ['blocked', 'alerted', 'failed'], true))
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">{{ ucfirst($status) }}</span>
                        @elseif($status === 'resolved')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Resolved</span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">{{ ucfirst($status) }}</span>
                        @endif
                    </td>
                    <td class="text-center font-mono text-[11px] text-slate-500">{{ $log->created_at ? platform_date($log->created_at, true) : '—' }}</td>
                    <td class="text-center">
                        <button type="button"
                                aria-label="View security log details"
                                @click.stop="openMenu($event, {{ \Illuminate\Support\Js::from($rowPayload) }})"
                                class="w-5 h-5 inline-flex items-center justify-center rounded-sm bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200 transition cursor-pointer">
                            <i class="fas fa-ellipsis-vertical text-[10px]" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>
        <x-slot:pagination>
            @if($auditLogs->hasPages() || $auditLogs->total() > 0)
                {{ $auditLogs->links() }}
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>

    {{-- Single Global Floating Action Drawer (AGENTS.md §6) --}}
    <div x-show="menuOpen"
         x-cloak
         @click.outside="closeMenu()"
         :style="`top:${menuPos.top}px; right:${menuPos.right}px;`"
         class="fixed z-50 w-40 bg-white rounded-md border border-slate-200 shadow-lg py-1 text-xs">
        <button type="button"
                @click="openDetails()"
                class="w-full px-3 py-1.5 text-left text-slate-700 hover:bg-slate-50 flex items-center gap-2 cursor-pointer">
            <i class="fas fa-eye text-[10px] text-cyan-600 w-3.5" aria-hidden="true"></i>
            <span>{{ __('View Details') }}</span>
        </button>
    </div>

    {{-- Details Modal (Light Natural Design, AGENTS.md §7) --}}
    <div x-show="detailsOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-[1px]">
        <div @click.outside="detailsOpen = false" class="w-full max-w-xl bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2 min-w-0">
                    <i class="fas fa-shield-halved text-cyan-600 text-xs" aria-hidden="true"></i>
                    <h2 class="text-xs font-bold text-slate-800 truncate" x-text="selected ? ('#' + selected.id + ' — ' + selected.event_type) : ''"></h2>
                </div>
                <button type="button" @click="detailsOpen = false" aria-label="Close" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-500 flex items-center justify-center cursor-pointer">
                    <i class="fas fa-xmark text-xs" aria-hidden="true"></i>
                </button>
            </div>
            <div class="p-4 space-y-3 text-xs max-h-[75vh] overflow-y-auto" x-show="selected">
                <div class="grid grid-cols-2 gap-2.5 text-[11px]">
                    <div class="p-2 rounded-md bg-slate-50 border border-slate-200">
                        <span class="block text-[10px] uppercase text-slate-400 font-semibold">Severity / Status</span>
                        <span class="font-bold text-slate-800" x-text="selected ? (selected.severity + ' / ' + selected.status) : ''"></span>
                    </div>
                    <div class="p-2 rounded-md bg-slate-50 border border-slate-200">
                        <span class="block text-[10px] uppercase text-slate-400 font-semibold">Timestamp</span>
                        <span class="font-mono text-slate-800" x-text="selected?.created_at"></span>
                    </div>
                    <div class="p-2 rounded-md bg-slate-50 border border-slate-200">
                        <span class="block text-[10px] uppercase text-slate-400 font-semibold">Actor</span>
                        <span class="font-semibold text-slate-800" x-text="selected ? (selected.actor + ' (' + selected.actor_type + ')') : ''"></span>
                    </div>
                    <div class="p-2 rounded-md bg-slate-50 border border-slate-200">
                        <span class="block text-[10px] uppercase text-slate-400 font-semibold">IP / Method</span>
                        <span class="font-mono text-slate-800" x-text="selected ? (selected.ip_address + ' (' + selected.request_method + ')') : ''"></span>
                    </div>
                </div>
                <div>
                    <span class="block text-[10px] uppercase text-slate-400 font-semibold mb-1">Description</span>
                    <p class="p-2 rounded-md bg-slate-50 border border-slate-200 text-slate-700" x-text="selected?.description"></p>
                </div>
                <div>
                    <span class="block text-[10px] uppercase text-slate-400 font-semibold mb-1">Request URL</span>
                    <p class="p-2 rounded-md bg-slate-50 border border-slate-200 font-mono text-[11px] text-slate-700 break-all" x-text="selected?.request_url"></p>
                </div>
                <div>
                    <span class="block text-[10px] uppercase text-slate-400 font-semibold mb-1">User Agent</span>
                    <p class="p-2 rounded-md bg-slate-50 border border-slate-200 font-mono text-[10.5px] text-slate-600 break-all" x-text="selected?.user_agent"></p>
                </div>
                <div>
                    <span class="block text-[10px] uppercase text-slate-400 font-semibold mb-1">Details JSON</span>
                    <pre class="p-2.5 rounded-md bg-slate-900 text-emerald-300 font-mono text-[10.5px] overflow-x-auto" x-text="selected?.details"></pre>
                </div>
            </div>
            <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex justify-end">
                <button type="button" @click="detailsOpen = false" class="h-[32px] px-3.5 rounded-md bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold cursor-pointer">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function securityAuditLogsPage() {
    return {
        searchQuery: @js(request('search', '')),
        menuOpen: false,
        detailsOpen: false,
        selected: null,
        menuPos: { top: 0, right: 0 },
        openMenu(event, payload) {
            const rect = event.currentTarget.getBoundingClientRect();
            this.selected = payload;
            this.menuPos = {
                top: Math.min(rect.bottom + 4, window.innerHeight - 60),
                right: Math.max(window.innerWidth - rect.right, 8),
            };
            this.menuOpen = true;
        },
        closeMenu() {
            this.menuOpen = false;
        },
        openDetails() {
            this.menuOpen = false;
            this.detailsOpen = true;
        },
    };
}
</script>
@endpush
