@extends('owner.layouts.app')

@section('page-title', 'WhatsApp Logs')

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
    $canManage = auth()->user()?->owner_capabilities === null
        || in_array('sms.manage', auth()->user()->owner_capabilities, true);
    $waMoreCount = (request()->filled('event_type') ? 1 : 0)
        + (request()->filled('start_date') ? 1 : 0)
        + (request()->filled('end_date') ? 1 : 0);
@endphp
<div class="space-y-2.5"
     x-data="ownerWhatsAppLogsPage()"
     @keydown.escape.window="if (showDetails) closeDetails(); closeMenu();"
     @scroll.window="closeMenu()"
     @resize.window="closeMenu()">

    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white border border-slate-200/90 rounded-md shadow-xs p-[5px] sm:px-3.5 sm:py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                <i class="fab fa-whatsapp text-sm" aria-hidden="true"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('WhatsApp Logs') }}</h1>
        </div>
        <div class="grid {{ $canManage ? 'grid-cols-2' : 'grid-cols-1' }} sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('owner.whatsapp-logs.index') }}"
               class="h-[32px] px-2.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-arrows-rotate text-[10px]" aria-hidden="true"></i>
                <span>{{ __('Refresh') }}</span>
            </a>
            @if($canManage)
                <form id="wa-bulk-delete" method="POST" action="{{ route('owner.whatsapp-logs.bulk-destroy') }}" class="contents sm:block">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="h-[32px] px-2.5 rounded-md bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition cursor-pointer">
                        <i class="fas fa-trash-can text-[10px]" aria-hidden="true"></i>
                        <span>{{ __('Delete Selected') }}</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Global KPI Cards (AGENTS.md §4) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card :title="__('Total Messages')" :value="number_format($totalCount)" icon="fa-list" theme="blue" />
        <x-owner.kpi-card :title="__('Sent / Delivered')" :value="number_format($sentCount)" icon="fa-check-double" theme="emerald" />
        <x-owner.kpi-card :title="__('Pending')" :value="number_format($pendingCount)" icon="fa-clock" theme="amber" />
        <x-owner.kpi-card :title="__('Failed')" :value="number_format($failedCount)" icon="fa-circle-exclamation" theme="rose" />
        <x-owner.kpi-card :title="__('Today')" :value="number_format($todayCount)" icon="fa-calendar-day" theme="cyan" />
        <x-owner.kpi-card :title="__('Active Gateways')" :value="number_format($connectedTenantsCount)" icon="fa-plug" theme="purple" />
    </div>

    {{-- 2-Tier Filter Toolbar (AGENTS.md §5) --}}
    <x-owner.filter-toolbar
        action="{{ route('owner.whatsapp-logs.index') }}"
        reset-url="{{ route('owner.whatsapp-logs.index') }}"
        form-id="owner-wa-logs-filter"
        :show-more-open="$waMoreCount > 0"
        :active-more-count="$waMoreCount"
        :search-value="request('search', '')"
    >
        <x-slot:primary>
            <div class="relative flex-1 min-w-[160px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'" aria-hidden="true"></i>
                <label for="wa-logs-search" class="sr-only">Search WhatsApp logs</label>
                <input id="wa-logs-search" x-model="searchQuery" type="search" name="search" value="{{ request('search') }}"
                       placeholder="Phone, message, event, error..."
                       class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-sm text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" aria-label="Clear search" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fas fa-times text-[10px]" aria-hidden="true"></i></button>
            </div>
            <select name="status" aria-label="Message status" class="w-full md:w-32 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <select name="tenant_id" aria-label="ISP tenant" class="w-full md:w-40 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Tenants</option>
                @foreach($tenants as $t)
                    <option value="{{ $t->id }}" @selected((string) request('tenant_id') === (string) $t->id)>{{ $t->company_name ?: $t->name }}</option>
                @endforeach
            </select>
            <select name="per_page" aria-label="Logs per page" class="w-full md:w-28 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                @foreach([15, 20, 30, 50, 100, 250, 500] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 20) === $size)>{{ $size }} / page</option>
                @endforeach
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <select name="event_type" aria-label="Event type" class="w-full md:w-44 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
                <option value="">All Event Types</option>
                @foreach($eventTypes as $evType)
                    <option value="{{ $evType }}" @selected(request('event_type') === $evType)>{{ ucfirst(str_replace('_', ' ', $evType)) }}</option>
                @endforeach
            </select>
            <input type="date" name="start_date" aria-label="From date" value="{{ request('start_date') }}"
                   class="w-full md:w-36 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
            <input type="date" name="end_date" aria-label="To date" value="{{ request('end_date') }}"
                   class="w-full md:w-36 h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-hidden">
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- Single Clean Table Shell (compact row height, sharp 4px badges, AGENTS.md §6) --}}
    <x-owner.table-shell
        :has-rows="$logs->isNotEmpty()"
        empty-title="No WhatsApp logs found"
        empty-message="No WhatsApp messages match the current filters."
        empty-icon="fa-comments"
    >
        <x-slot:head>
            <tr>
                <th class="text-center no-sort w-16">
                    <span class="inline-flex items-center justify-center gap-1.5">
                        @if($canManage)
                            <input type="checkbox" id="wa-select-all" aria-label="Select all logs on this page" class="h-3.5 w-3.5 rounded-sm border-slate-300 accent-cyan-600 cursor-pointer">
                        @endif
                        <span>#</span>
                    </span>
                </th>
                <th class="text-center">Phone</th>
                <th class="text-center">ISP Tenant</th>
                <th class="text-center">Event</th>
                <th class="text-center">Message</th>
                <th class="text-center">Chars</th>
                <th class="text-center no-sort">Status</th>
                <th class="text-center">Sent At</th>
                <th class="text-center no-sort w-12">Action</th>
            </tr>
        </x-slot:head>
        <x-slot:body>
            @foreach($logs as $log)
                @php
                    $charCount = mb_strlen((string) $log->message);
                    $tenantLabel = $log->tenant ? ($log->tenant->company_name ?: $log->tenant->name) : 'Platform';
                    $displayDate = $log->sent_at ?? $log->created_at;
                    $detailsPayload = [
                        'id' => $log->id,
                        'phone' => $log->phone,
                        'tenant' => $tenantLabel,
                        'customer' => $log->customer?->name ?? $log->customer?->username ?? null,
                        'event_type' => $log->event_type ?: '—',
                        'message' => $log->message ?: '—',
                        'chars' => $charCount,
                        'status' => $log->status ?: '—',
                        'provider_message_id' => $log->provider_message_id,
                        'error_message' => $log->error_message,
                        'sent_at' => $displayDate ? platform_date($displayDate, true) : '—',
                    ];
                @endphp
                <tr class="whitespace-nowrap hover:bg-slate-50/80 transition">
                    <td class="text-center font-mono text-[11px] text-slate-400">
                        <span class="inline-flex items-center justify-center gap-1.5">
                            @if($canManage)
                                <input type="checkbox" name="ids[]" value="{{ $log->id }}" form="wa-bulk-delete" aria-label="Select WhatsApp log {{ $log->id }}" class="h-3.5 w-3.5 rounded-sm border-slate-300 accent-cyan-600 cursor-pointer">
                            @endif
                            <span>{{ ($logs->firstItem() ?? 1) + $loop->index }}</span>
                        </span>
                    </td>
                    <td class="text-center font-mono font-semibold text-slate-800">{{ $log->phone }}</td>
                    <td class="text-left font-medium text-slate-800">{{ $tenantLabel }}</td>
                    <td class="text-left text-[11px] text-slate-700">{{ $log->event_type ?: '—' }}</td>
                    <td class="text-left max-w-[260px] truncate text-slate-700" title="{{ $log->message }}">{{ $log->message ?: '—' }}</td>
                    <td class="text-center font-mono text-slate-600">{{ number_format($charCount) }}</td>
                    <td class="text-center">
                        @if(in_array($log->status, ['sent', 'delivered'], true))
                            <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">{{ ucfirst($log->status) }}</span>
                        @elseif($log->status === 'failed')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">Failed</span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">{{ ucfirst($log->status ?: 'pending') }}</span>
                        @endif
                    </td>
                    <td class="text-center font-mono text-[11px] text-slate-500">{{ $displayDate ? platform_date($displayDate, true) : '—' }}</td>
                    <td class="text-center">
                        <button type="button"
                                aria-label="View WhatsApp log details"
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

    {{-- Global Floating 3-Dot Action Drawer --}}
    <div id="waLogActionDrawer"
         x-show="activeMenu"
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
    <div x-show="showDetails" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs" @click.self="closeDetails()">
        <div class="w-full max-w-xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl max-h-[85vh] flex flex-col" role="dialog" aria-modal="true" aria-label="WhatsApp log details">
            <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-4 py-3">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-md border border-emerald-100 bg-emerald-50 text-emerald-600">
                        <i class="fab fa-whatsapp text-sm" aria-hidden="true"></i>
                    </span>
                    <h2 class="text-sm font-bold text-slate-800">{{ __('WhatsApp Log Details') }}</h2>
                </div>
                <button type="button" id="wa-details-close" aria-label="{{ __('Close') }}" @click="closeDetails()" class="flex h-7 w-7 items-center justify-center rounded-md text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 cursor-pointer">
                    <i class="fas fa-times text-xs" aria-hidden="true"></i>
                </button>
            </div>
            <div class="p-4 space-y-2.5 overflow-y-auto text-xs">
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2">
                        <span class="block text-[10px] font-semibold uppercase text-slate-400">Phone</span>
                        <strong class="mt-0.5 block truncate font-mono text-slate-800" x-text="selectedLog.phone || '—'"></strong>
                    </div>
                    <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2">
                        <span class="block text-[10px] font-semibold uppercase text-slate-400">Tenant</span>
                        <strong class="mt-0.5 block truncate text-slate-800" x-text="selectedLog.tenant || '—'"></strong>
                    </div>
                    <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2">
                        <span class="block text-[10px] font-semibold uppercase text-slate-400">Event</span>
                        <strong class="mt-0.5 block truncate text-slate-800" x-text="selectedLog.event_type || '—'"></strong>
                    </div>
                    <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2">
                        <span class="block text-[10px] font-semibold uppercase text-slate-400">Status</span>
                        <strong class="mt-0.5 block capitalize text-slate-800" x-text="selectedLog.status || '—'"></strong>
                    </div>
                    <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2">
                        <span class="block text-[10px] font-semibold uppercase text-slate-400">Characters</span>
                        <strong class="mt-0.5 block font-mono text-slate-800" x-text="selectedLog.chars ?? 0"></strong>
                    </div>
                    <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2">
                        <span class="block text-[10px] font-semibold uppercase text-slate-400">Sent At</span>
                        <strong class="mt-0.5 block truncate font-mono text-[10px] text-slate-800" x-text="selectedLog.sent_at || '—'"></strong>
                    </div>
                </div>
                <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2.5">
                    <span class="mb-1 block text-[10px] font-semibold uppercase text-slate-400">Message</span>
                    <p class="whitespace-pre-wrap break-words text-slate-800 leading-relaxed" x-text="selectedLog.message || '—'"></p>
                </div>
                <template x-if="selectedLog.provider_message_id">
                    <div class="rounded-md border border-slate-200/80 bg-slate-50 p-2">
                        <span class="block text-[10px] font-semibold uppercase text-slate-400">Provider Message ID</span>
                        <strong class="font-mono text-[11px] text-slate-700 break-all" x-text="selectedLog.provider_message_id"></strong>
                    </div>
                </template>
                <template x-if="selectedLog.error_message">
                    <div class="rounded-md border border-rose-200 bg-rose-50 p-2.5">
                        <span class="mb-1 block text-[10px] font-semibold uppercase text-rose-600">Error Response</span>
                        <pre class="font-mono text-[11px] text-rose-800 whitespace-pre-wrap break-all" x-text="selectedLog.error_message"></pre>
                    </div>
                </template>
            </div>
            <div class="flex justify-end border-t border-slate-200 bg-slate-50 px-4 py-2.5">
                <button type="button" @click="closeDetails()" class="h-[32px] px-3.5 rounded-md border border-slate-200 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-700 cursor-pointer">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function ownerWhatsAppLogsPage() {
    return {
        showDetails: false,
        activeMenu: null,
        selectedLog: {},
        menuPos: { top: '0px', right: '0px', bottom: 'auto' },
        closeMenu() {
            this.activeMenu = null;
        },
        openDetails() {
            this.activeMenu = null;
            this.showDetails = true;
            this.$nextTick(() => document.getElementById('wa-details-close')?.focus());
        },
        closeDetails() {
            this.showDetails = false;
        },
        toggleMenu(log, event) {
            if (this.activeMenu === log.id) {
                this.activeMenu = null;
                return;
            }
            this.selectedLog = log;
            this.activeMenu = log.id;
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

document.getElementById('wa-select-all')?.addEventListener('change', function () {
    document.querySelectorAll('input[form="wa-bulk-delete"]').forEach((input) => {
        input.checked = this.checked;
    });
});

document.getElementById('wa-bulk-delete')?.addEventListener('submit', async function (event) {
    event.preventDefault();
    const count = document.querySelectorAll('input[form="wa-bulk-delete"]:checked').length;
    if (!count) {
        if (window.Swal) {
            await Swal.fire({ icon: 'info', title: 'Select logs first', text: 'Choose the WhatsApp logs you want to delete.' });
        } else {
            alert('Select logs first.');
        }
        return;
    }
    const confirmed = window.Swal
        ? (await Swal.fire({
            icon: 'warning',
            title: `Delete ${count} selected logs?`,
            text: `${count} WhatsApp logs will be permanently deleted.`,
            showCancelButton: true,
            confirmButtonText: 'Delete logs',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#e11d48',
            reverseButtons: true
        })).isConfirmed
        : confirm(`Delete ${count} WhatsApp logs?`);

    if (confirmed) {
        const btn = this.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;
        this.submit();
    }
});
</script>
@endpush
