@extends('owner.layouts.app')

@section('page-title', 'Activity Logs')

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
    $canManageLogs = auth()->user()?->owner_capabilities === null
        || in_array('activity-logs.manage', auth()->user()->owner_capabilities, true);
    $activityMoreCount = (request()->filled('actor_name') ? 1 : 0)
        + (request()->filled('actor_type') ? 1 : 0)
        + (request()->filled('start_date') ? 1 : 0)
        + (request()->filled('end_date') ? 1 : 0);
@endphp
<div class="space-y-2.5"
     @scroll.window="closeLogMenu()"
     @resize.window="closeLogMenu()"
     @keydown.escape.window="closeLogMenu(); detailsModalOpen = false"
     x-data="ownerActivityLogsPage()">

    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white border border-slate-200/90 rounded-md shadow-xs p-[5px] sm:px-3.5 sm:py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-clock-rotate-left text-xs" aria-hidden="true"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('Activity Logs') }}</h1>
        </div>
        <div class="grid {{ $canManageLogs ? 'grid-cols-3' : 'grid-cols-2' }} sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('owner.activity-logs.index') }}"
               class="h-[32px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/80 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-arrows-rotate text-[10px]" aria-hidden="true"></i>
                <span>{{ __('Refresh') }}</span>
            </a>
            <a href="{{ route('owner.activity-logs.export', request()->only(['search', 'event_type', 'actor_name', 'actor_type', 'tenant_id', 'start_date', 'end_date'])) }}"
               class="h-[32px] px-2.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-file-csv text-[10px]" aria-hidden="true"></i>
                <span>{{ __('Export CSV') }}</span>
            </a>
            @if($canManageLogs)
                <form method="POST" action="{{ route('owner.activity-logs.clear') }}" onsubmit="return confirmActivityLogClear(event, this, {{ (int) $totalLogsCount }})" class="contents sm:block">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="h-[32px] px-2.5 rounded-md bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition cursor-pointer">
                        <i class="fas fa-trash-can text-[10px]" aria-hidden="true"></i>
                        <span>{{ __('Clear Logs') }}</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Global KPI Cards (6 Dynamic Metrics, AGENTS.md §4) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Total Events" :value="number_format($totalLogsCount)" icon="fa-list-check" theme="purple" />
        <x-owner.kpi-card title="Today" :value="number_format($todayLogsCount)" icon="fa-calendar-day" theme="blue" />
        <x-owner.kpi-card title="Filtered" :value="number_format($logs->total())" icon="fa-filter" theme="cyan" />
        <x-owner.kpi-card title="Event Types" :value="number_format($eventTypes->count())" icon="fa-tags" theme="amber" />
        <x-owner.kpi-card title="Platform Logs" :value="number_format($platformLogsCount)" icon="fa-shield-halved" theme="slate" />
        <x-owner.kpi-card title="ISP Tenants" :value="number_format($tenants->count())" icon="fa-building" theme="emerald" />
    </div>

    {{-- 2-Tier Filter Toolbar (AGENTS.md §5) --}}
    <x-owner.filter-toolbar
        action="{{ route('owner.activity-logs.index') }}"
        reset-url="{{ route('owner.activity-logs.index') }}"
        form-id="owner-activity-filter"
        :show-more-open="$activityMoreCount > 0"
        :active-more-count="$activityMoreCount"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[160px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'" aria-hidden="true"></i>
                <label for="activity-search" class="sr-only">Search activity logs</label>
                <input id="activity-search" type="search" name="search" x-model="searchQuery" value="{{ request('search') }}"
                       placeholder="Event, description, actor, IP..."
                       class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-sm text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fas fa-times text-[10px]" aria-hidden="true"></i></button>
            </div>
            <select name="event_type" aria-label="Event type" class="w-full md:w-44 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Event Types</option>
                @foreach($eventTypes as $evType)
                    <option value="{{ $evType }}" @selected(request('event_type') === $evType)>{{ $evType }}</option>
                @endforeach
            </select>
            <select name="tenant_id" aria-label="ISP tenant" class="w-full md:w-40 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Tenants</option>
                <option value="system" @selected(request('tenant_id') === 'system')>System Platform</option>
                @foreach($tenants as $t)
                    <option value="{{ $t->id }}" @selected((string) request('tenant_id') === (string) $t->id)>{{ $t->company_name ?: $t->name }}</option>
                @endforeach
            </select>
            <select name="per_page" aria-label="Activity logs per page" class="w-full md:w-28 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 20) === $size)>{{ $size }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <select name="actor_name" aria-label="User or actor" class="w-full md:w-48 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Users / Actors</option>
                @foreach($actorNames as $aName)
                    <option value="{{ $aName }}" @selected(request('actor_name') === $aName)>{{ $aName }}</option>
                @endforeach
            </select>
            <select name="actor_type" aria-label="Actor type" class="w-full md:w-48 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Actor Types</option>
                @foreach($actorTypes as $aType)
                    <option value="{{ $aType }}" @selected(request('actor_type') === $aType)>{{ class_basename($aType) }}</option>
                @endforeach
            </select>
            <input type="date" name="start_date" aria-label="From date" value="{{ request('start_date') }}"
                   class="w-full md:w-36 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
            <input type="date" name="end_date" aria-label="To date" value="{{ request('end_date') }}"
                   class="w-full md:w-36 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- Single Clean Table Shell (NO nested table, single-line nowrap, AGENTS.md §6) --}}
    <x-owner.table-shell
        :has-rows="$logs->isNotEmpty()"
        empty-title="No activity logs found"
        empty-message="No activity logs match the current filters."
        empty-icon="fa-clock-rotate-left"
    >
        <x-slot:head>
            <tr>
                <th class="w-12 text-center no-sort">#</th>
                <th class="text-center">Event</th>
                <th class="text-center">Description</th>
                <th class="text-center">ISP Tenant</th>
                <th class="text-center">Actor</th>
                <th class="text-center">IP Address</th>
                <th class="text-center">Timestamp</th>
                <th class="text-center no-sort w-12">Action</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($logs as $log)
                @php
                    $tenantLabel = $log->tenant ? ($log->tenant->company_name ?: $log->tenant->name) : 'System Platform';
                    $detailsPayload = [
                        'id' => $log->id,
                        'event_type' => $log->event_type,
                        'description' => $log->description ?: '—',
                        'tenant' => $tenantLabel,
                        'actor_name' => $log->actor_name ?: 'System',
                        'actor_type' => $log->actor_type ?: '—',
                        'ip_address' => $log->ip_address ?: 'Unknown',
                        'user_agent' => $log->user_agent ?: '—',
                        'timestamp' => $log->created_at ? platform_date($log->created_at, true) : '—',
                        'metadata' => $log->metadata ? json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
                    ];
                @endphp
                <tr class="whitespace-nowrap hover:bg-slate-50/80 transition">
                    <td class="text-center font-mono text-[11px] text-slate-400">{{ $logs->firstItem() + $loop->index }}</td>
                    <td class="text-left font-mono text-[11px] font-semibold text-slate-800">{{ $log->event_type }}</td>
                    <td class="text-left text-slate-700 max-w-[260px] truncate">{{ $log->description ?: '—' }}</td>
                    <td class="text-left font-medium text-slate-800">
                        @if($log->tenant)
                            <a href="{{ route('owner.tenants.show', $log->tenant) }}" class="text-cyan-700 hover:underline">{{ $tenantLabel }}</a>
                        @else
                            <span class="text-slate-400">System Platform</span>
                        @endif
                    </td>
                    <td class="text-left text-slate-800 font-medium">{{ $log->actor_name ?: 'System' }}</td>
                    <td class="text-center font-mono text-[11px] text-slate-600">{{ $log->ip_address ?: '—' }}</td>
                    <td class="text-center font-mono text-[11px] text-slate-500">{{ $log->created_at ? platform_date($log->created_at, true) : '—' }}</td>
                    <td class="text-center">
                        <button type="button"
                                aria-label="View log details"
                                @click.stop="toggleLogMenu({{ \Illuminate\Support\Js::from($detailsPayload) }}, $event)"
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

    {{-- Global Floating 3-Dot Action Drawer --}}
    <div id="activityActionDrawer"
         x-show="activeLog"
         x-cloak
         @click.outside="closeLogMenu()"
         class="fixed z-50 w-40 bg-white border border-slate-200 rounded-md shadow-xl p-1 text-left text-xs"
         :style="{ top: menuPos.top, bottom: menuPos.bottom, right: menuPos.right }">
        <button type="button"
                @click="const item = activeLog; closeLogMenu(); openDetailsModal(item);"
                class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-md font-semibold text-cyan-700 hover:bg-cyan-50 cursor-pointer">
            <i class="fas fa-eye w-3.5 text-center text-[11px]" aria-hidden="true"></i>
            <span>{{ __('View Details') }}</span>
        </button>
    </div>

    {{-- Light Natural Details Modal (AGENTS.md §7) --}}
    <div x-show="detailsModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
        <div @click.outside="detailsModalOpen = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden max-h-[85vh] flex flex-col">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                        <i class="fas fa-circle-info text-xs" aria-hidden="true"></i>
                    </span>
                    <h2 class="text-sm font-bold text-slate-800 truncate">{{ __('Activity Log Details') }}</h2>
                </div>
                <button type="button" @click="detailsModalOpen = false" class="w-7 h-7 rounded-md hover:bg-slate-200/70 text-slate-500 flex items-center justify-center cursor-pointer" aria-label="Close">
                    <i class="fas fa-times text-xs" aria-hidden="true"></i>
                </button>
            </div>
            <template x-if="selectedLog">
                <div class="p-4 space-y-2.5 overflow-y-auto text-xs">
                    <div class="grid grid-cols-2 gap-2">
                        <div class="p-2 rounded-md bg-slate-50 border border-slate-200/80">
                            <span class="block text-[10px] font-semibold uppercase text-slate-400">Event</span>
                            <span class="font-mono font-semibold text-slate-800 break-all" x-text="selectedLog.event_type"></span>
                        </div>
                        <div class="p-2 rounded-md bg-slate-50 border border-slate-200/80">
                            <span class="block text-[10px] font-semibold uppercase text-slate-400">Timestamp</span>
                            <span class="font-mono text-slate-800" x-text="selectedLog.timestamp"></span>
                        </div>
                        <div class="p-2 rounded-md bg-slate-50 border border-slate-200/80">
                            <span class="block text-[10px] font-semibold uppercase text-slate-400">Actor</span>
                            <span class="font-semibold text-slate-800" x-text="selectedLog.actor_name"></span>
                        </div>
                        <div class="p-2 rounded-md bg-slate-50 border border-slate-200/80">
                            <span class="block text-[10px] font-semibold uppercase text-slate-400">Actor Type</span>
                            <span class="font-mono text-slate-700 break-all" x-text="selectedLog.actor_type"></span>
                        </div>
                        <div class="p-2 rounded-md bg-slate-50 border border-slate-200/80">
                            <span class="block text-[10px] font-semibold uppercase text-slate-400">Tenant</span>
                            <span class="font-medium text-slate-800" x-text="selectedLog.tenant"></span>
                        </div>
                        <div class="p-2 rounded-md bg-slate-50 border border-slate-200/80">
                            <span class="block text-[10px] font-semibold uppercase text-slate-400">IP Address</span>
                            <span class="font-mono text-slate-800" x-text="selectedLog.ip_address"></span>
                        </div>
                    </div>
                    <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200/80">
                        <span class="block text-[10px] font-semibold uppercase text-slate-400 mb-1">Description</span>
                        <p class="text-slate-700 leading-relaxed break-words" x-text="selectedLog.description"></p>
                    </div>
                    <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200/80">
                        <span class="block text-[10px] font-semibold uppercase text-slate-400 mb-1">User Agent</span>
                        <p class="font-mono text-[11px] text-slate-600 break-all" x-text="selectedLog.user_agent"></p>
                    </div>
                    <template x-if="selectedLog.metadata">
                        <div class="p-2.5 rounded-md bg-slate-50 border border-slate-200/80">
                            <span class="block text-[10px] font-semibold uppercase text-slate-400 mb-1">Metadata (JSON)</span>
                            <pre class="font-mono text-[11px] text-slate-700 whitespace-pre-wrap break-all overflow-x-auto" x-text="selectedLog.metadata"></pre>
                        </div>
                    </template>
                </div>
            </template>
            <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex justify-end">
                <button type="button" @click="detailsModalOpen = false" class="h-[32px] px-3.5 rounded-md bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function ownerActivityLogsPage() {
    return {
        activeLog: null,
        selectedLog: null,
        detailsModalOpen: false,
        menuPos: { top: '0px', right: '0px', bottom: 'auto' },
        closeLogMenu() {
            this.activeLog = null;
        },
        openDetailsModal(item) {
            this.selectedLog = item;
            this.detailsModalOpen = true;
        },
        toggleLogMenu(item, event) {
            if (this.activeLog && this.activeLog.id === item.id) {
                this.activeLog = null;
                return;
            }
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

function confirmActivityLogClear(event, form, totalCount) {
    event.preventDefault();
    const countLabel = Number(totalCount || 0).toLocaleString();
    const submit = () => form.submit();
    if (window.Swal) {
        Swal.fire({
            title: `Clear ${countLabel} activity logs?`,
            text: 'This permanently removes activity entries and preserves log-clearing audit records.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, clear logs',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) submit();
        });
    } else if (window.confirm(`Clear ${countLabel} activity logs permanently?`)) {
        submit();
    }
    return false;
}
</script>
@endpush
