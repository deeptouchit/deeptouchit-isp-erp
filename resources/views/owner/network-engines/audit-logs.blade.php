@extends('owner.layouts.app')

@section('page-title', 'Network Audit Trail')

@section('content')
<div class="space-y-3" x-data="networkAuditLogsPage()" @keydown.escape.window="payloadModal = false">
    {{-- Compact Header Card (AGENTS.md §3 — zero duplicate buttons) --}}
    <div class="bg-white border border-slate-200 rounded-md shadow-xs p-[5px] sm:px-3.5 sm:py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-shield-halved text-xs"></i>
            </span>
            <h1 class="text-sm font-semibold text-slate-800 whitespace-nowrap truncate">Network Audit Trail</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('owner.network-engines.index') }}"
               class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>Overview</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"
               class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-file-csv text-[10px] text-slate-500"></i>
                <span>Export CSV</span>
            </a>
            <a href="{{ route('owner.network-engines.settings') }}"
               class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap shadow-xs transition">
                <i class="fas fa-sliders text-[10px]"></i>
                <span>Settings</span>
            </a>
        </div>
    </div>

    {{-- 6 Unique KPI Cards (Zero Duplication, Accurate Labels) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="Total Entries" :value="number_format($totalCount)" icon="fa-shield-halved" theme="blue" meta="Audit ledger" />
        <x-owner.kpi-card title="Success" :value="number_format($successCount)" icon="fa-check-circle" theme="emerald" meta="Completed" />
        <x-owner.kpi-card title="Failed" :value="number_format($failedCount)" icon="fa-circle-xmark" theme="rose" meta="Errors &amp; refusals" />
        <x-owner.kpi-card title="Success Rate" :value="($totalCount > 0 ? number_format(($successCount / $totalCount) * 100, 1) : '0.0') . '%'" icon="fa-chart-line" theme="cyan" meta="Pass ratio" />
        <x-owner.kpi-card title="Targeted Devices" :value="number_format($distinctDevicesCount)" icon="fa-server" theme="purple" meta="Unique names" />
        <x-owner.kpi-card title="Action Types" :value="count($actionTypes)" icon="fa-layer-group" theme="slate" :meta="$deviceTypesCount . ' device type' . ($deviceTypesCount === 1 ? '' : 's')" />
    </div>

    {{-- Shared Filter Toolbar --}}
    <x-owner.filter-toolbar
        action="{{ route('owner.network-engines.audit-logs') }}"
        reset-url="{{ route('owner.network-engines.audit-logs') }}"
        form-id="owner-network-audit-filter"
        :show-more-open="request()->filled('date_from') || request()->filled('date_to') || request()->filled('action_filter')"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[220px]">
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <label for="network-audit-search" class="sr-only">Search audit events</label>
                <input id="network-audit-search" type="text" name="search" value="{{ request('search') }}" placeholder="Search device, event, IP, command..." class="w-full h-[34px] pl-8 pr-3 text-xs rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
            </div>
            <select name="device_type" aria-label="Device type" class="h-[34px] w-full md:w-36 px-2.5 text-xs rounded-md border border-slate-200 bg-slate-50 text-slate-700 focus:border-cyan-500">
                <option value="">All Device Types</option>
                <option value="router" @selected(request('device_type') === 'router')>MikroTik Router</option>
                <option value="olt" @selected(request('device_type') === 'olt')>OLT Device</option>
                <option value="onu" @selected(request('device_type') === 'onu')>Client ONU</option>
                <option value="radius" @selected(request('device_type') === 'radius')>FreeRADIUS AAA</option>
                <option value="system" @selected(request('device_type') === 'system')>Platform Core</option>
            </select>
            <select name="status" aria-label="Audit status" class="h-[34px] w-full md:w-32 px-2.5 text-xs rounded-md border border-slate-200 bg-slate-50 text-slate-700 focus:border-cyan-500">
                <option value="">All Statuses</option>
                <option value="success" @selected(request('status') === 'success')>Success</option>
                <option value="failed" @selected(request('status') === 'failed')>Failed</option>
                <option value="pending" @selected(request('status') === 'pending')>Pending</option>
            </select>
            <select name="tenant_id" aria-label="Tenant" class="h-[34px] w-full md:w-36 px-2.5 text-xs rounded-md border border-slate-200 bg-slate-50 text-slate-700 focus:border-cyan-500">
                <option value="">All Tenants</option>
                @foreach($tenants as $t)
                    <option value="{{ $t->id }}" @selected((string) request('tenant_id') === (string) $t->id)>{{ $t->company_name ?: $t->name }}</option>
                @endforeach
            </select>
            <select name="per_page" aria-label="Audit events per page" class="h-[34px] w-full md:w-28 px-2.5 text-xs rounded-md border border-slate-200 bg-slate-50 text-slate-700">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 20) === $size)>{{ $size }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <span class="text-[11px] font-semibold text-slate-500">Date Range:</span>
            <input type="date" name="date_from" aria-label="Audit date from" value="{{ request('date_from') }}" class="h-[34px] px-2 rounded-md border border-slate-200 text-xs text-slate-700 bg-slate-50">
            <span class="text-slate-400">to</span>
            <input type="date" name="date_to" aria-label="Audit date to" value="{{ request('date_to') }}" class="h-[34px] px-2 rounded-md border border-slate-200 text-xs text-slate-700 bg-slate-50">
            @if(!empty($actionTypes))
                <select name="action_filter" aria-label="Audit event type" class="h-[34px] px-2 text-xs rounded-md border border-slate-200 bg-slate-50 text-slate-700">
                    <option value="">All Event Types</option>
                    @foreach($actionTypes as $act)
                        <option value="{{ $act }}" @selected(request('action_filter') === $act)>{{ $act }}</option>
                    @endforeach
                </select>
            @endif
        </x-slot:secondary>
        <x-slot:actions>
            <button type="submit" form="owner-network-audit-filter" class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs transition cursor-pointer flex items-center gap-1.5">
                <i class="fas fa-filter text-[10px]"></i><span>Filter</span>
            </button>
            <a href="{{ route('owner.network-engines.audit-logs') }}" class="h-[34px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition border border-slate-200 flex items-center gap-1">
                <i class="fas fa-rotate-left text-[10px]"></i><span>Reset</span>
            </a>
        </x-slot:actions>
    </x-owner.filter-toolbar>

    {{-- Audit Logs Table --}}
    <x-owner.table-shell
        :has-rows="$logs->isNotEmpty()"
        empty-title="No audit events found"
        empty-message="No network audit entries match the current filters."
        empty-icon="fa-shield-halved"
    >
        <x-slot:head>
            <tr>
                <th class="no-sort text-center w-10">#</th>
                <th class="text-center">Date &amp; Time</th>
                <th class="text-center">Target</th>
                <th class="text-center">Event</th>
                <th class="no-sort text-center">Status</th>
                <th class="text-center">Operator</th>
                <th class="no-sort text-center">Details</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($logs as $log)
                @php
                    $payload = [
                        'id' => $log->id,
                        'action' => $log->action,
                        'device_type' => $log->device_type,
                        'device_name' => $log->device_name,
                        'tenant' => $log->tenant?->company_name ?: ($log->tenant?->name ?: 'Global Platform'),
                        'operator' => $log->user?->name ?: 'System',
                        'ip' => $log->ip_address ?: '—',
                        'status' => $log->status,
                        'command' => $log->command_executed,
                        'summary' => $log->response_summary,
                        'metadata' => $log->metadata,
                        'timestamp' => $log->created_at ? ($log->created_at->format('d-m-Y H:i:s') . ' (' . $log->created_at->diffForHumans() . ')') : '—',
                    ];
                    $badgeClass = match ($log->device_type) {
                        'router' => 'bg-blue-50 text-blue-700 border-blue-200',
                        'olt' => 'bg-purple-50 text-purple-700 border-purple-200',
                        'onu' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                        'radius' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                    };
                @endphp
                <tr class="hover:bg-slate-50/80 transition">
                    <td class="text-center font-mono text-slate-500 text-[11px] whitespace-nowrap">{{ $logs->firstItem() + $loop->index }}</td>
                    <td class="text-center font-mono text-slate-700 whitespace-nowrap">{{ $log->created_at?->format('d-m-Y H:i') ?? '—' }}</td>
                    <td class="text-left whitespace-nowrap">
                        <span class="inline-block px-1.5 py-0.5 rounded-full text-[9.5px] font-bold uppercase font-mono border mr-1 {{ $badgeClass }}">{{ $log->device_type }}</span>
                        <span class="text-slate-800">{{ $log->device_name ?: 'Platform Core' }}</span>
                    </td>
                    <td class="text-center font-mono font-semibold text-cyan-700 text-[11px] whitespace-nowrap">{{ $log->action }}</td>
                    <td class="text-center whitespace-nowrap">
                        @if($log->status === 'success')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>SUCCESS
                            </span>
                        @elseif($log->status === 'failed')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>FAILED
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>{{ strtoupper($log->status) }}
                            </span>
                        @endif
                    </td>
                    <td class="text-left whitespace-nowrap text-slate-700">{{ $log->user?->name ?: 'System' }}</td>
                    <td class="text-center whitespace-nowrap">
                        <button type="button" @click="openDetails({{ \Illuminate\Support\Js::from($payload) }})"
                                class="px-2.5 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10.5px] font-semibold transition border border-slate-200 inline-flex items-center gap-1 cursor-pointer">
                            <i class="fas fa-file-code text-[10px] text-slate-500"></i>
                            <span>View</span>
                        </button>
                    </td>
                </tr>
            @endforeach
        </x-slot:body>

        <x-slot:pagination>
            @if($logs->hasPages())
                {{ $logs->links() }}
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>

    {{-- Audit Trace Inspector Modal (AGENTS.md §7) --}}
    <div x-show="payloadModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-xl w-full overflow-hidden" @click.away="payloadModal = false">
            <div class="bg-slate-50 border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center text-xs"><i class="fas fa-shield-halved"></i></span>
                    <h3 class="text-xs font-bold text-slate-800">Network Audit Trace <span class="font-mono text-slate-500" x-text="selectedPayload ? '#' + selectedPayload.id : ''"></span></h3>
                </div>
                <button type="button" @click="payloadModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer" aria-label="Close modal">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <template x-if="selectedPayload">
                <div class="p-4 space-y-3 text-xs">
                    <div class="grid grid-cols-2 gap-2">
                        <div class="p-2.5 bg-slate-50 rounded-md border border-slate-200">
                            <span class="text-[9.5px] text-slate-400 uppercase tracking-wider block">Event</span>
                            <span class="font-mono font-semibold text-cyan-700" x-text="selectedPayload.action"></span>
                        </div>
                        <div class="p-2.5 bg-slate-50 rounded-md border border-slate-200">
                            <span class="text-[9.5px] text-slate-400 uppercase tracking-wider block">Status</span>
                            <span class="font-mono font-semibold uppercase" :class="selectedPayload.status === 'success' ? 'text-emerald-700' : 'text-rose-700'" x-text="selectedPayload.status"></span>
                        </div>
                        <div class="p-2.5 bg-slate-50 rounded-md border border-slate-200">
                            <span class="text-[9.5px] text-slate-400 uppercase tracking-wider block">Target Device</span>
                            <span class="font-semibold text-slate-800" x-text="(selectedPayload.device_name || 'Platform Core') + ' (' + selectedPayload.device_type + ')'"></span>
                        </div>
                        <div class="p-2.5 bg-slate-50 rounded-md border border-slate-200">
                            <span class="text-[9.5px] text-slate-400 uppercase tracking-wider block">Organization</span>
                            <span class="font-semibold text-slate-800" x-text="selectedPayload.tenant"></span>
                        </div>
                        <div class="p-2.5 bg-slate-50 rounded-md border border-slate-200">
                            <span class="text-[9.5px] text-slate-400 uppercase tracking-wider block">Operator</span>
                            <span class="font-mono text-slate-700" x-text="selectedPayload.operator + ' [' + selectedPayload.ip + ']'"></span>
                        </div>
                        <div class="p-2.5 bg-slate-50 rounded-md border border-slate-200">
                            <span class="text-[9.5px] text-slate-400 uppercase tracking-wider block">Timestamp</span>
                            <span class="font-mono text-slate-700" x-text="selectedPayload.timestamp"></span>
                        </div>
                    </div>

                    <div x-show="selectedPayload.command">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10.5px] font-semibold text-slate-700">Command Executed</span>
                            <button type="button" @click="copyToClipboard(selectedPayload.command, 'cmd')" class="text-[10px] font-semibold text-cyan-600 hover:text-cyan-700 cursor-pointer">
                                <i class="fas fa-copy mr-0.5"></i><span x-text="copiedKey === 'cmd' ? 'Copied' : 'Copy'"></span>
                            </button>
                        </div>
                        <pre class="p-2.5 bg-slate-900 text-amber-300 font-mono text-[10.5px] rounded-md overflow-x-auto select-all" x-text="selectedPayload.command"></pre>
                    </div>

                    <div x-show="selectedPayload.summary">
                        <span class="text-[10.5px] font-semibold text-slate-700 block mb-1">Summary</span>
                        <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-md text-slate-700 text-[11px]" x-text="selectedPayload.summary"></div>
                    </div>

                    <div x-show="selectedPayload.metadata && Object.keys(selectedPayload.metadata).length > 0">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10.5px] font-semibold text-slate-700">Metadata (JSON)</span>
                            <button type="button" @click="copyToClipboard(JSON.stringify(selectedPayload.metadata, null, 2), 'meta')" class="text-[10px] font-semibold text-cyan-600 hover:text-cyan-700 cursor-pointer">
                                <i class="fas fa-copy mr-0.5"></i><span x-text="copiedKey === 'meta' ? 'Copied' : 'Copy'"></span>
                            </button>
                        </div>
                        <pre class="p-2.5 bg-slate-900 text-emerald-300 font-mono text-[10.5px] rounded-md overflow-x-auto max-h-48 select-all" x-text="JSON.stringify(selectedPayload.metadata, null, 2)"></pre>
                    </div>
                </div>
            </template>

            <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex justify-end">
                <button type="button" @click="payloadModal = false" class="h-[34px] px-3.5 rounded-md border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold transition cursor-pointer">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function networkAuditLogsPage() {
    return {
        payloadModal: false,
        selectedPayload: null,
        copiedKey: '',

        openDetails(payload) {
            this.selectedPayload = payload;
            this.payloadModal = true;
        },

        copyToClipboard(text, key) {
            if (!navigator.clipboard) return;
            navigator.clipboard.writeText(text)
                .then(() => {
                    this.copiedKey = key;
                    setTimeout(() => { this.copiedKey = ''; }, 1800);
                })
                .catch(() => {});
        }
    };
}
</script>
@endpush
