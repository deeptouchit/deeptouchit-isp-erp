@extends('owner.layouts.app')

@section('page-title', 'SMS Delivery & Cost Logs')

@section('content')
<div class="space-y-3" x-data="{ searchQuery: @js(request('search', '')), showDetails: false, activeMenu: null, menuRect: null, menuPos: {}, selectedLog: {}, menuTrigger: null, closeDetails() { this.showDetails = false; this.$nextTick(() => this.menuTrigger?.focus()); }, openDetails(log) { if (this.activeMenu === log.id) { this.activeMenu = null; return; } this.selectedLog = log; const rect = this.menuRect; if (!rect) return; this.menuPos = { right: Math.max(10, window.innerWidth - rect.right) + 'px', left: 'auto', top: rect.bottom + 70 > window.innerHeight ? 'auto' : Math.round(rect.bottom) + 2 + 'px', bottom: rect.bottom + 70 > window.innerHeight ? Math.max(10, window.innerHeight - rect.top + 2) + 'px' : 'auto' }; this.activeMenu = log.id; } }" @click.capture="if ($event.target.closest('td button')) { menuTrigger = $event.target.closest('button'); menuRect = menuTrigger.getBoundingClientRect(); }" @keydown.escape.window="if (showDetails) closeDetails(); activeMenu = null" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">

    <!-- Page-specific SMS log actions; page title is provided by the global Owner header. -->
    <div class="flex justify-end items-center gap-2 flex-wrap">
            <a href="{{ route('owner.sms-gateways.index') }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold transition border border-slate-200 flex items-center gap-1.5">
                <i class="fas fa-sliders-h text-[10px]"></i>
                <span>SMS Gateway Settings</span>
            </a>
            <a href="{{ route('owner.sms-logs.index') }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold transition shadow-xs flex items-center gap-1.5">
                <i class="fas fa-arrows-rotate text-[10px]"></i>
                <span>Refresh Logs</span>
            </a>
    </div>

    <!-- Global KPI Cards -->
    <div class="owner-kpi-grid">
        <x-owner.kpi-card :title="__('Total Log Entries')" :value="number_format($totalSmsCount)" icon="fa-list" theme="blue" />
        <x-owner.kpi-card :title="__('Accepted')" :value="number_format($acceptedSmsCount)" icon="fa-paper-plane" theme="cyan" />
        <x-owner.kpi-card :title="__('Unverified')" :value="number_format($unverifiedSmsCount)" icon="fa-circle-question" theme="amber" />
        <x-owner.kpi-card title="Total Incurred Cost" :value="currency($totalSmsCost)" icon="fa-coins" theme="emerald" />
        <x-owner.kpi-card title="Delivered SMS" :value="number_format($deliveredSmsCount)" icon="fa-check-double" theme="emerald" />
        <x-owner.kpi-card title="Failed / Errors" :value="number_format($failedSmsCount)" icon="fa-circle-exclamation" theme="rose" />
    </div>

    <!-- Filters Strip -->
    <x-owner.filter-toolbar action="{{ route('owner.sms-logs.index') }}" reset-url="{{ route('owner.sms-logs.index') }}" form-id="owner-sms-logs-filter" :show-more-button="false" :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]"><i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i><input x-model="searchQuery" type="search" name="search" value="{{ request('search') }}" placeholder="Search phone, gateway..." class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-sm text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden"></div>
            <select name="per_page" aria-label="SMS logs per page" class="w-full md:w-28 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs">@foreach([15,20,30,50,100,250,500] as $size)<option value="{{ $size }}" @selected(request('per_page', 15) == $size)>{{ $size }} / page</option>@endforeach</select>
            <select name="tenant_id" aria-label="ISP tenant" class="w-full md:w-36 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:ring-1 focus:ring-emerald-500">
                    <option value="">All ISP Tenants</option>
                    @foreach($tenants as $t)
                        <option value="{{ $t->id }}" {{ request('tenant_id') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                    @endforeach
                </select>
                <select name="status" aria-label="SMS status" class="w-full md:w-32 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:ring-1 focus:ring-emerald-500">
                    <option value="">All Statuses</option>
                    <option value="delivered" {{ request('status') == 'delivered' ? 'selected' : '' }}>Delivered</option>
                    <option value="sent" {{ request('status') == 'sent' ? 'selected' : '' }}>Sent</option>
                    <option value="pending" @selected(request('status') === 'pending')>Unverified</option>
                    <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                </select>
                <select name="sms_type" aria-label="SMS type" class="w-full md:w-32 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:ring-1 focus:ring-emerald-500">
                    <option value="">All Types</option>
                    @foreach($smsTypes as $type)
                        <option value="{{ $type }}" @selected(request('sms_type') === $type)>{{ ucfirst(str_replace('_', ' ', $type)) }}</option>
                    @endforeach
                </select>
        </x-slot:primary>
    </x-owner.filter-toolbar>

    <form id="sms-bulk-delete" method="POST" action="{{ route('owner.sms-logs.bulk-destroy') }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="rounded-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">Delete selected logs</button>
    </form>
    <!-- Logs Table -->
    <x-owner.table-shell
        :has-rows="$logs->isNotEmpty()"
        empty-title="No SMS logs found"
        empty-message="No SMS transmission logs match the current filters."
        empty-icon="fa-comment-sms"
    >
        <div class="p-3.5 flex items-center justify-between bg-slate-50/50">
            <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                <i class="fas fa-list-check text-emerald-600"></i>
                SMS Transmission History Ledger
            </span>
            <span class="text-[10px] text-slate-400 font-mono">{{ $logs->total() }} Records Found</span>
        </div>

        <div class="overflow-x-auto">
            <table class="saas-table">
                <x-slot:head>
                    <tr class="border-b border-slate-100 bg-slate-50/40 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="text-center no-sort"><input type="checkbox" id="sms-select-all" aria-label="Select all logs on this page"> #</th><th class="text-center">Recipient</th><th class="text-center">Message</th><th class="text-center">SMS Count</th><th class="text-center">SMS Rate</th><th class="text-center no-sort">Status</th><th class="text-center no-sort">Action</th>
                    </tr>
                </x-slot:head>
                <x-slot:body>
                    @foreach($logs as $log)
                    <tr>
                        <td class="text-center"><input type="checkbox" name="ids[]" value="{{ $log->id }}" form="sms-bulk-delete" aria-label="Select SMS log {{ $log->id }}"> {{ ($logs->firstItem() ?? 1) + $loop->index }}</td>
                        <td class="text-center font-bold text-slate-900">{{ $log->recipient_phone }}</td>
                        <td class="text-left font-sans max-w-[260px] truncate" title="{{ $log->message_body }}">{{ $log->message_body }}</td>
                        <td class="text-center">{{ number_format((int) ($log->parts_count ?: 1)) }}</td>
                        <td class="text-right">@currency($log->cost_per_part)</td>
                        <td class="text-center">
                            @if($log->status === 'delivered')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[9.5px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i class="fas fa-check-circle text-[8px] mr-1"></i> Delivered
                                </span>
                            @elseif($log->status === 'sent')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[9.5px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                    <i class="fas fa-paper-plane text-[8px] mr-1"></i> Sent
                                </span>
                            @elseif($log->status === 'failed')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[9.5px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                    <i class="fas fa-times-circle text-[8px] mr-1"></i> Failed
                                </span>
                            @else
                                <span class="inline-flex rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-[9.5px] font-semibold text-amber-800">Unverified</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <button type="button" @click="openDetails(@js(['id' => $log->id, 'sender' => $log->sender_id ?: $log->gateway_name, 'recipient' => $log->recipient_phone, 'message' => $log->message_body, 'gateway' => $log->gateway_name, 'type' => $log->sms_type, 'parts' => (int) ($log->parts_count ?: 1), 'rate' => $log->cost_per_part, 'total' => $log->total_cost, 'status' => $log->status, 'source' => $log->source ?? null, 'ip' => $log->ip_address ?? null, 'created_at' => optional($log->created_at)->format('d M, Y h:i A')]))" class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-500 hover:border-cyan-300 hover:bg-cyan-50 hover:text-cyan-700" aria-label="View SMS log details"><i class="fas fa-ellipsis-vertical text-[10px]"></i></button>
                        </td>
                    </tr>
                    @endforeach
                </x-slot:body>
            </table>
        </div>

        <x-slot:pagination>
            @if($logs->hasPages())
                {{ $logs->links() }}
            @endif
        </x-slot:pagination>
    </x-owner.table-shell>

    <template x-teleport="body">
        <div x-show="activeMenu !== null" x-cloak :style="menuPos" @click.outside="activeMenu = null" class="fixed z-50 w-40 rounded-md border border-slate-200 bg-white p-1 shadow-lg" role="menu" aria-label="SMS log actions">
            <button type="button" role="menuitem" @click="activeMenu = null; showDetails = true; $nextTick(() => document.getElementById('sms-details-close')?.focus())" class="flex w-full items-center gap-2 rounded-sm px-3 py-2 text-left text-[11px] text-slate-700 hover:bg-slate-50 focus:bg-slate-50"><i class="fas fa-circle-info text-blue-600"></i><span>View Details</span></button>
        </div>
    </template>

    <template x-teleport="body">
    <div x-show="showDetails" x-cloak class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/20 p-4" @click.self="closeDetails()">
        <div class="w-full max-w-xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl" role="dialog" aria-modal="true" aria-label="SMS log details">
            <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50/80 px-4 py-3"><div class="flex items-center gap-2"><span class="flex h-7 w-7 items-center justify-center rounded-lg border border-cyan-100 bg-cyan-50 text-cyan-700"><i class="fas fa-message text-xs"></i></span><h2 class="text-xs font-semibold text-slate-800">SMS Log Details</h2></div><button type="button" id="sms-details-close" @keydown.shift.tab.prevent="document.getElementById('sms-details-footer-close')?.focus()" aria-label="{{ __('Close') }}" @click="closeDetails()" class="flex h-6 w-6 items-center justify-center rounded-md text-slate-400 hover:bg-slate-200 hover:text-slate-700"><i class="fas fa-xmark text-xs"></i></button></div>
            <div class="grid grid-cols-2 gap-2 p-4 text-[11px] sm:grid-cols-3"><div class="rounded-lg border border-slate-200 bg-slate-50 p-2"><span class="block text-slate-500">Sender</span><strong class="mt-0.5 block truncate text-slate-800" x-text="selectedLog.sender || '—'"></strong></div><div class="rounded-lg border border-slate-200 bg-slate-50 p-2"><span class="block text-slate-500">Recipient</span><strong class="mt-0.5 block truncate text-slate-800" x-text="selectedLog.recipient || '—'"></strong></div><div class="rounded-lg border border-slate-200 bg-slate-50 p-2"><span class="block text-slate-500">Gateway</span><strong class="mt-0.5 block truncate text-slate-800" x-text="selectedLog.gateway || '—'"></strong></div><div class="rounded-lg border border-slate-200 bg-slate-50 p-2"><span class="block text-slate-500">SMS Type</span><strong class="mt-0.5 block truncate text-slate-800" x-text="selectedLog.type || '—'"></strong></div><div class="rounded-lg border border-slate-200 bg-slate-50 p-2"><span class="block text-slate-500">Status</span><strong class="mt-0.5 block capitalize text-slate-800" x-text="selectedLog.status || '—'"></strong></div><div class="rounded-lg border border-slate-200 bg-slate-50 p-2"><span class="block text-slate-500">Sent At</span><strong class="mt-0.5 block truncate text-slate-800" x-text="selectedLog.created_at || '—'"></strong></div></div>
            <div class="space-y-2 px-4 pb-4 text-[11px]"><div class="rounded-lg border border-slate-200 bg-slate-50 p-2"><span class="mb-1 block text-slate-500">Message</span><p class="whitespace-pre-wrap break-words text-slate-800" x-text="selectedLog.message || '—'"></p></div><div class="grid grid-cols-2 gap-2 sm:grid-cols-4"><div><span class="block text-slate-500">SMS Count</span><strong x-text="selectedLog.parts || 1"></strong></div><div><span class="block text-slate-500">SMS Rate</span><strong x-text="selectedLog.rate ?? '—'"></strong></div><div><span class="block text-slate-500">Total Cost</span><strong x-text="selectedLog.total ?? '—'"></strong></div><div><span class="block text-slate-500">IP Address</span><strong class="truncate" x-text="selectedLog.ip || '—'"></strong></div></div></div>
            <div class="flex justify-end border-t border-slate-200 bg-slate-50/80 px-4 py-2.5"><button type="button" id="sms-details-footer-close" @keydown.tab="if (!$event.shiftKey) { $event.preventDefault(); document.getElementById('sms-details-close')?.focus(); }" @click="closeDetails()" class="rounded-lg border border-slate-300 px-3.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Close</button></div>
        </div>
    </div>
    </template>

</div>
@endsection

@push('scripts')
<script>
document.getElementById('sms-select-all')?.addEventListener('change', function () {
    document.querySelectorAll('input[form="sms-bulk-delete"]').forEach(input => { input.checked = this.checked; });
});
document.getElementById('sms-bulk-delete')?.addEventListener('submit', async function (event) {
    event.preventDefault();
    const count = document.querySelectorAll('input[form="sms-bulk-delete"]:checked').length;
    if (!window.Swal) return;
    if (!count) {
        await Swal.fire({ icon: 'info', title: 'Select logs first', text: 'Choose the SMS logs you want to delete.' });
        return;
    }
    const result = await Swal.fire({ icon: 'warning', title: 'Delete selected logs?', text: `${count} SMS logs will be permanently deleted.`, showCancelButton: true, confirmButtonText: 'Delete logs', cancelButtonText: 'Cancel', confirmButtonColor: '#e11d48', reverseButtons: true });
    if (result.isConfirmed) {
        this.querySelector('button[type="submit"]').disabled = true;
        this.submit();
    }
});
</script>
@endpush
