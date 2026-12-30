@extends('tenant.layouts.app')

@section('title', __('Activity & Audit Trail') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
<style>
    /* SaaS Table Overrides for Audit Logs */
    .saas-table th {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .json-key { color: #38bdf8; }
    .json-string { color: #a5f3fc; }
    .json-number { color: #fde047; }
    .json-boolean { color: #f472b6; }
    .json-null { color: #94a3b8; }
</style>
@endpush

@section('content')
<div class="space-y-3" x-data="auditTrailManager()" @scroll.window="activeMenu = null" @resize.window="activeMenu = null">

    {{-- 1. TOP HEADER BAR (AGENTS.md Rule 2.A & Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-700 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-shield-halved"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Audit Trail') }}</h1>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-1.5">
            @if($canManage)<button type="button"
                    @click="showPurgeModal = true" 
                    class="h-[32px] sm:h-[34px] px-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-rose-200 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer shadow-2xs">
                <i class="fas fa-trash-can text-rose-600 text-[10px]"></i>
                <span class="truncate">{{ __('Purge Logs') }}</span>
            </button>@endif
            <a href="{{ route('tenant.settings.audit-logs.export', request()->query()) }}" 
               class="h-[32px] sm:h-[34px] px-2.5 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200 transition flex items-center justify-center gap-1.5 whitespace-nowrap shadow-2xs">
                <i class="fas fa-file-csv text-emerald-600 text-[10px]"></i>
                <span class="truncate">{{ __('Export CSV') }}</span>
            </a>
            <a href="{{ route('tenant.settings.audit-logs.print', request()->query()) }}" 
               target="_blank" 
               class="h-[32px] sm:h-[34px] px-2.5 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200 transition flex items-center justify-center gap-1.5 whitespace-nowrap shadow-2xs">
                <i class="fas fa-print text-slate-600 text-[10px]"></i>
                <span class="truncate">{{ __('Print Trail') }}</span>
            </a>
            <a href="{{ route('tenant.settings.audit-logs') }}" 
               class="h-[32px] sm:h-[34px] px-2.5 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-cyan-200 transition flex items-center justify-center gap-1.5 whitespace-nowrap shadow-2xs">
                <i class="fas fa-rotate text-cyan-600 text-[10px]"></i>
                <span class="truncate">{{ __('Live Refresh') }}</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (AGENTS.md Rule 2.B: Strictly 6 Cards) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        {{-- Card 1: Total Audit Events --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Events') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-800 leading-tight block">
                    {{ $stats['total_events'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-list-check"></i>
            </div>
        </div>

        {{-- Card 2: Today's Telemetry --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __("Today's Logs") }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 leading-tight block">
                    {{ $stats['today_events'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-bolt"></i>
            </div>
        </div>

        {{-- Card 3: Security & Auth --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Auth & Security') }}</span>
                <span class="text-[13px] font-bold font-mono text-blue-700 leading-tight block">
                    {{ $stats['security_events'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-blue-200 bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-key"></i>
            </div>
        </div>

        {{-- Card 4: Billing & Finance --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Billing Events') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-700 leading-tight block">
                    {{ $stats['finance_events'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
        </div>

        {{-- Card 5: Network & MikroTik --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Network Sync') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 leading-tight block">
                    {{ $stats['network_events'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-network-wired"></i>
            </div>
        </div>

        {{-- Card 6: System & Admin --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('System & Admin') }}</span>
                <span class="text-[13px] font-bold font-mono text-amber-600 leading-tight block">
                    {{ $stats['system_events'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-amber-200 bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-sliders"></i>
            </div>
        </div>
    </div>

    {{-- 3. SEARCH & MULTI-FILTER TOOLBAR (AGENTS.md Rule 2.C) --}}
    <x-owner.filter-toolbar
        :action="route('tenant.settings.audit-logs')"
        :reset-url="route('tenant.settings.audit-logs')"
        :search-placeholder="__('Search actor, description, IP, event...')"
        :search-value="$search"
        :active-more-count="$activeMoreCount"
        :show-more-open="$isMoreOpen"
        :per-page="$perPage"
        :per-page-options="[10, 20, 50, 100]"
    >
        <x-slot:primary>
            <select name="category" aria-label="{{ __('Category') }}" class="w-full md:w-40 h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <option value="all" {{ $categoryFilter === 'all' || !$categoryFilter ? 'selected' : '' }}>{{ __('All Categories') }}</option>
                <option value="security" {{ $categoryFilter === 'security' ? 'selected' : '' }}>{{ __('Security & Auth') }}</option>
                <option value="finance" {{ $categoryFilter === 'finance' ? 'selected' : '' }}>{{ __('Billing & Finance') }}</option>
                <option value="network" {{ $categoryFilter === 'network' ? 'selected' : '' }}>{{ __('Network & MikroTik') }}</option>
                <option value="system" {{ $categoryFilter === 'system' ? 'selected' : '' }}>{{ __('System & Admin') }}</option>
            </select>

            <select name="actor_type" aria-label="{{ __('Actor Role') }}" class="w-full md:w-40 h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <option value="all" {{ $actorFilter === 'all' || !$actorFilter ? 'selected' : '' }}>{{ __('All Actor Roles') }}</option>
                <option value="tenant" {{ $actorFilter === 'tenant' ? 'selected' : '' }}>{{ __('ISP Admin') }}</option>
                <option value="owner" {{ $actorFilter === 'owner' ? 'selected' : '' }}>{{ __('Super Admin') }}</option>
                <option value="staff" {{ $actorFilter === 'staff' ? 'selected' : '' }}>{{ __('Staff / Technician') }}</option>
                <option value="reseller" {{ $actorFilter === 'reseller' ? 'selected' : '' }}>{{ __('Reseller') }}</option>
                <option value="customer" {{ $actorFilter === 'customer' ? 'selected' : '' }}>{{ __('Customer') }}</option>
                <option value="system" {{ $actorFilter === 'system' ? 'selected' : '' }}>{{ __('System Daemon') }}</option>
            </select>

            <select name="event_type" aria-label="{{ __('Event Type') }}" class="w-full md:w-44 h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                <option value="all" {{ $eventFilter === 'all' ? 'selected' : '' }}>{{ __('All Events') }}</option>
                @foreach($distinctEvents as $event)
                    <option value="{{ $event }}" {{ $eventFilter === $event ? 'selected' : '' }}>{{ $event }}</option>
                @endforeach
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <label class="flex items-center gap-1.5 text-xs text-slate-600">
                <span class="whitespace-nowrap">{{ __('From') }}</span>
                <input type="date" name="date_from" value="{{ $dateFrom }}" aria-label="{{ __('Filter From Date') }}" class="w-full md:w-36 h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
            </label>
            <label class="flex items-center gap-1.5 text-xs text-slate-600">
                <span class="whitespace-nowrap">{{ __('To') }}</span>
                <input type="date" name="date_to" value="{{ $dateTo }}" aria-label="{{ __('Filter To Date') }}" class="w-full md:w-36 h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-2.5 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
            </label>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- 4. MASTER COMPACT TABLE (<table class="saas-table"> - AGENTS.md Rule 2.D) --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center no-sort">#</th>
                        <th class="w-36 text-center">{{ __('Time') }}</th>
                        <th class="w-36 text-center">{{ __('Actor') }}</th>
                        <th class="w-36 text-center">{{ __('Event') }}</th>
                        <th class="text-center">{{ __('Activity Summary') }}</th>
                        <th class="w-28 text-center font-mono">{{ __('IP Address') }}</th>
                        <th class="w-12 text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $index => $log)
                        @php
                            $actorBadge = $log->actor_badge;
                            $eventBadge = $log->event_type_badge;
                        @endphp
                        <tr>
                            {{-- Index --}}
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">
                                {{ $logs->firstItem() + $index }}
                            </td>

                            {{-- Compact Time --}}
                            <td class="text-center font-mono text-slate-700 whitespace-nowrap">
                                {{ $log->created_at ? $log->created_at->translatedFormat('d M Y, h:i A') : __('N/A') }}
                            </td>

                            {{-- Actor Name --}}
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                {{ $log->actor_name ?? __('System') }}
                            </td>

                            {{-- Event Type Badge --}}
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border inline-flex items-center gap-1 {{ $eventBadge['class'] }}">
                                    <i class="fas {{ $eventBadge['icon'] }} text-[8.5px]"></i>
                                    <span>{{ __($eventBadge['label']) }}</span>
                                </span>
                            </td>

                            {{-- Activity Summary (Short compact single-line preview) --}}
                            <td class="text-left text-slate-700 whitespace-nowrap max-w-[300px] truncate" title="{{ $log->description }}">
                                <span class="cursor-pointer hover:text-cyan-700 hover:underline"
                                      @click="viewLogTelemetry({{ $log->id }})">
                                    {{ $log->description }}
                                </span>
                            </td>

                            {{-- IP Address --}}
                            <td class="text-center font-mono text-slate-600 whitespace-nowrap">
                                {{ $log->ip_address ?? '127.0.0.1' }}
                            </td>

                            {{-- Action 3-Dot Menu --}}
                            <td class="text-center whitespace-nowrap">
                                <button type="button"
                                        @click="toggleMenu({{ json_encode($log) }}, $event)"
                                        class="w-6 h-6 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition inline-flex items-center justify-center cursor-pointer"
                                        aria-label="{{ __('Action') }}">
                                    <i class="fas fa-ellipsis-v text-[10px]"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-400">
                                <i class="fas fa-shield-halved text-3xl mb-2 text-slate-300 block"></i>
                                <span class="text-xs font-semibold">{{ __('No audit logs found matching your filter criteria.') }}</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($logs->hasPages())
            <div class="px-4 py-2.5 border-t border-slate-200 bg-slate-50/50">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

    {{-- 5. FLOATING 3-DOT ACTION MENU (AGENTS.md Rule 2.E) --}}
    <div x-show="activeMenu" 
         x-cloak 
         @click.away="activeMenu = null"
         :style="`top: ${menuPos.top}; bottom: ${menuPos.bottom}; right: ${menuPos.right}; left: ${menuPos.left};`"
         class="fixed z-50 w-52 bg-white rounded-lg shadow-xl border border-slate-200/90 py-1.5 text-xs animate-in fade-in zoom-in-95 duration-100"
         style="display: none;">
        
        <div class="px-3 py-1.5 border-b border-slate-100 bg-slate-50/70">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">{{ __('Audit Record') }}</span>
            <span class="text-[11px] font-bold text-slate-700 truncate block font-mono" x-text="@js(__('Log #:id', ['id' => '__ID__'])).replace('__ID__', activeMenu?.id ?? '')"></span>
        </div>

        <div class="p-1 space-y-0.5">
            {{-- View Details --}}
            <button type="button"
                    @click="viewLogTelemetry(activeMenu.id); activeMenu = null;" 
                    class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-cyan-50 hover:text-cyan-700 text-slate-700 font-medium flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-circle-info text-cyan-600 text-[11px] w-4 text-center"></i>
                <span>{{ __('View Telemetry Details') }}</span>
            </button>

            {{-- Filter by this Actor --}}
            <a :href="`{{ route('tenant.settings.audit-logs') }}?search=${encodeURIComponent(activeMenu?.actor_name || '')}`" 
               class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-slate-50 hover:text-slate-900 text-slate-700 font-medium flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-user-filter text-indigo-500 text-[11px] w-4 text-center"></i>
                <span>{{ __('Filter by this Actor') }}</span>
            </a>

            {{-- Filter by Event Type --}}
            <a :href="`{{ route('tenant.settings.audit-logs') }}?event_type=${encodeURIComponent(activeMenu?.event_type || '')}`" 
               class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-slate-50 hover:text-slate-900 text-slate-700 font-medium flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-filter text-amber-500 text-[11px] w-4 text-center"></i>
                <span>{{ __('Filter by Event Type') }}</span>
            </a>

            {{-- Trace IP --}}
            <a :href="`{{ route('tenant.settings.audit-logs') }}?search=${encodeURIComponent(activeMenu?.ip_address || '')}`" 
               class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-slate-50 hover:text-slate-900 text-slate-700 font-medium flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-network-wired text-purple-500 text-[11px] w-4 text-center"></i>
                <span>{{ __('Trace IP Address') }}</span>
            </a>

            <div class="border-t border-slate-100 my-1"></div>

            @if($canManage)
                <button type="button" x-show="['PAYMENT_SMS_FAILED', 'NOTIFICATION_SMS_FAILED', 'CUSTOMER_NETWORK_SYNC_FAILED'].includes(activeMenu?.event_type)"
                        @click="retryLogAction(activeMenu); activeMenu = null;"
                        class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-emerald-50 hover:text-emerald-700 text-emerald-700 font-medium flex items-center gap-2 transition cursor-pointer">
                    <i class="fas fa-rotate text-emerald-600 text-[11px] w-4 text-center"></i>
                    <span>{{ __('Retry Operation') }}</span>
                </button>
            @endif

            {{-- Delete Log Entry --}}
            @if($canManage)<button type="button"
                    @click="deleteLogAction(activeMenu); activeMenu = null;" 
                    class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-rose-50 text-rose-600 font-medium flex items-center gap-2 transition cursor-pointer">
                <i class="fas fa-trash-can text-rose-500 text-[11px] w-4 text-center"></i>
                <span>{{ __('Delete Log Entry') }}</span>
            </button>@endif
        </div>
    </div>

    {{-- 6. PRODUCTION-GRADE NATURAL MODALS (AGENTS.md Rule 3) --}}

    {{-- MODAL 1: VIEW TELEMETRY & METADATA DETAILS --}}
    <div x-show="showDetailsModal" 
         x-cloak 
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
        <div @click.away="showDetailsModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-xl overflow-hidden my-6 flex flex-col animate-in fade-in zoom-in-95 duration-150">
            
            {{-- Modal Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-shield-halved"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Security Audit Telemetry & Metadata') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal" x-text="@js(__('Record ID: #:id • :date', ['id' => '__ID__', 'date' => '__DATE__'])).replace('__ID__', selectedLog?.id ?? '').replace('__DATE__', selectedLog?.created_at ?? '')"></p>
                    </div>
                </div>
                <button type="button" @click="showDetailsModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-5 space-y-3.5 text-xs max-h-[75vh] overflow-y-auto" x-show="selectedLog">
                {{-- Key Attributes Grid --}}
                <div class="grid grid-cols-2 gap-2 p-3 bg-slate-50 rounded-lg border border-slate-200">
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-500 block">{{ __('Actor / User') }}</span>
                        <span class="font-semibold text-slate-800 text-xs" x-text="selectedLog?.actor_name"></span>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-500 block">{{ __('Role Scope') }}</span>
                        <span class="font-mono text-xs text-indigo-700 font-bold" x-text="selectedLog?.actor_badge?.label || selectedLog?.actor_type"></span>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-500 block">{{ __('Event Identifier') }}</span>
                        <span class="font-mono text-xs text-cyan-800 font-bold" x-text="selectedLog?.event_type"></span>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-500 block">{{ __('Relative Timestamp') }}</span>
                        <span class="font-mono text-xs text-slate-700" x-text="selectedLog?.relative_time"></span>
                    </div>
                </div>

                {{-- Full Activity Description --}}
                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-500 mb-1">{{ __('Activity Log Description') }}</label>
                    <p class="text-slate-700 text-xs p-3 bg-slate-50 rounded-lg border border-slate-200/80 leading-relaxed" x-text="selectedLog?.description"></p>
                </div>

                {{-- IP & User-Agent Telemetry --}}
                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] uppercase font-bold text-slate-500">{{ __('Client IP Address:') }}</span>
                        <span class="font-mono text-xs font-bold text-slate-800" x-text="selectedLog?.ip_address"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] uppercase font-bold text-slate-500">{{ __('Client Platform:') }}</span>
                        <span class="text-xs text-slate-700" x-text="selectedLog?.device?.platform"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] uppercase font-bold text-slate-500">{{ __('Browser / Agent:') }}</span>
                        <span class="text-xs text-slate-700" x-text="selectedLog?.device?.browser"></span>
                    </div>
                    <div class="pt-1 border-t border-slate-200/80">
                        <span class="text-[9.5px] font-mono text-slate-500 break-all" x-text="selectedLog?.user_agent"></span>
                    </div>
                </div>

                {{-- Metadata JSON Payload --}}
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-[10px] uppercase font-bold text-slate-500">{{ __('Parsed Metadata Payload (JSON)') }}</label>
                        <button type="button" @click="copyJsonPayload()" class="text-xs font-semibold text-cyan-600 hover:text-cyan-700 flex items-center gap-1 cursor-pointer">
                            <i class="fas fa-copy text-[10px]"></i>
                            <span>{{ __('Copy JSON') }}</span>
                        </button>
                    </div>
                    <pre class="bg-slate-900 text-cyan-300 font-mono text-[11px] p-3.5 rounded-lg border border-slate-800 overflow-x-auto max-h-48" x-html="formatJsonOutput(selectedLog?.metadata)"></pre>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2 flex-shrink-0">
                <button type="button" @click="showDetailsModal = false" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-4 py-1.5 rounded-lg cursor-pointer transition">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL 2: PURGE OLD LOGS --}}
    <div x-show="showPurgeModal" 
         x-cloak 
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
        <div @click.away="showPurgeModal = false" 
             class="bg-white rounded-xl border border-slate-200/90 shadow-2xl w-full max-w-md overflow-hidden my-6 flex flex-col animate-in fade-in zoom-in-95 duration-150">
            
            {{-- Header --}}
            <div class="bg-slate-50/80 border-b border-slate-200 px-4 py-3 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-trash-can"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold text-slate-800">{{ __('Purge Legacy Audit Logs') }}</h3>
                        <p class="text-[10.5px] text-slate-500 font-normal">{{ __('Free up database space and optimize indexes') }}</p>
                    </div>
                </div>
                <button type="button" @click="showPurgeModal = false" class="w-6 h-6 rounded-md hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            {{-- Body --}}
            <form @submit.prevent="executePurgeLogs()">
                <div class="p-5 space-y-3.5 text-xs">
                    <div class="p-3 bg-rose-50/50 rounded-lg border border-rose-200 text-rose-800 space-y-1">
                        <div class="font-bold flex items-center gap-1 text-[11.5px]">
                            <i class="fas fa-triangle-exclamation"></i>
                            <span>{{ __('Irreversible Log Deletion') }}</span>
                        </div>
                        <p class="text-[10.5px] leading-relaxed text-rose-700">
                            {{ __('Purging historical audit entries permanently removes them from the database. A summary record of this action will be kept in the audit stream.') }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('Retention Cutoff Period') }}</label>
                        <select x-model="purgeDays" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 py-2 focus:bg-white focus:border-cyan-500 focus:outline-none">
                            <option value="30">{{ __('Delete logs older than :days Days', ['days' => 30]) }}</option>
                            <option value="60">{{ __('Delete logs older than :days Days', ['days' => 60]) }}</option>
                            <option value="90" selected>{{ __('Delete logs older than :days Days (Recommended)', ['days' => 90]) }}</option>
                            <option value="180">{{ __('Delete logs older than :days Days (6 Months)', ['days' => 180]) }}</option>
                            <option value="365">{{ __('Delete logs older than :days Days (1 Year)', ['days' => 365]) }}</option>
                        </select>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200 flex items-center justify-end gap-2 flex-shrink-0">
                    <button type="button" @click="showPurgeModal = false" class="border border-slate-300 hover:bg-slate-100 text-slate-700 font-medium text-xs px-3.5 py-1.5 rounded-lg cursor-pointer transition">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white font-medium text-xs px-4 py-1.5 rounded-lg shadow-xs cursor-pointer transition flex items-center gap-1.5">
                        <i class="fas fa-trash-can text-xs"></i>
                        <span>{{ __('Confirm Purge') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function auditTrailManager() {
    return {
        activeMenu: null,
        menuPos: { top: '0px', bottom: 'auto', right: '0px', left: 'auto' },
        showDetailsModal: false,
        showPurgeModal: false,
        selectedLog: null,
        purgeDays: 90,

        // Toggle 3-Dot Menu with strict 2px offset & boundary checking (AGENTS.md Rule 2.E)
        toggleMenu(item, event) {
            if (this.activeMenu?.id === item.id) {
                this.activeMenu = null;
                return;
            }
            this.activeMenu = item;
            const rect = event.currentTarget.getBoundingClientRect();
            const dropdownHeight = 220;
            const right = Math.max(10, window.innerWidth - rect.right);
            let top = Math.round(rect.bottom) + 2;
            let bottom = 'auto';

            if (top + dropdownHeight > window.innerHeight) {
                top = 'auto';
                bottom = Math.max(10, window.innerHeight - Math.round(rect.top) + 2) + 'px';
            } else {
                top = `${top}px`;
            }

            this.menuPos = {
                top: top,
                bottom: bottom,
                right: `${right}px`,
                left: 'auto'
            };
        },

        // Fetch single log telemetry via AJAX
        async viewLogTelemetry(logId) {
            try {
                const response = await fetch(@js(route('tenant.settings.audit-logs.show', ['id' => '__LOG_ID__'])).replace('__LOG_ID__', encodeURIComponent(logId)), {
                    headers: { 'Accept': 'application/json' }
                });
                const result = await response.json();
                if (result.success) {
                    this.selectedLog = result.log;
                    this.showDetailsModal = true;
                }
            } catch (err) {
                console.error(err);
            }
        },

        // Delete Single Log Entry
        deleteLogAction(log) {
            Swal.fire({
                title: @js(__('Delete Audit Record?')),
                text: @js(__('Permanently delete log entry #:id (:event)?', ['id' => '__ID__', 'event' => '__EVENT__'])).replace('__ID__', log.id).replace('__EVENT__', log.event_type),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: @js(__('Yes, Delete')),
                cancelButtonText: @js(__('Cancel'))
            }).then(async (result) => {
                if (result.isConfirmed) {
                    try {
                        const response = await fetch(@js(route('tenant.settings.audit-logs.destroy', ['id' => '__LOG_ID__'])).replace('__LOG_ID__', encodeURIComponent(log.id)), {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            }
                        });
                        const res = await response.json();
                        if (res.success) {
                            Swal.fire({
                                icon: 'success',
                                title: @js(__('Deleted!')),
                                text: res.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.reload();
                            });
                        }
                    } catch (err) {
                        Swal.fire(@js(__('Error')), @js(__('Failed to delete record.')), 'error');
                    }
                }
            });
        },

        async retryLogAction(log) {
            const response = await fetch(@js(route('tenant.settings.audit-logs.retry', ['id' => '__LOG_ID__'])).replace('__LOG_ID__', encodeURIComponent(log.id)), {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json'},
            });
            const data = await response.json();
            await Swal.fire(data.success ? @js(__('Queued')) : @js(__('Error')), data.message || @js(__('Retry could not be queued.')), data.success ? 'success' : 'error');
        },

        // Execute Purge Logs
        async executePurgeLogs() {
            Swal.fire({
                title: @js(__('Purging Legacy Logs...')),
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            try {
                const response = await fetch(@js(route('tenant.settings.audit-logs.purge')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ days: this.purgeDays })
                });
                const result = await response.json();
                this.showPurgeModal = false;

                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: @js(__('Purge Complete')),
                        text: result.message,
                        confirmButtonColor: '#0891b2'
                    }).then(() => {
                        window.location.reload();
                    });
                }
            } catch (err) {
                Swal.fire(@js(__('Error')), @js(__('Failed to purge legacy logs.')), 'error');
            }
        },

        // Format JSON syntax highlighting
        formatJsonOutput(obj) {
            if (!obj || Object.keys(obj).length === 0) {
                return '<span class="text-slate-500">// ' + @js(__('No additional metadata attached')) + '</span>';
            }
            const json = JSON.stringify(obj, null, 2);
            return json.replace(/("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g, function (match) {
                let cls = 'json-number';
                if (/^"/.test(match)) {
                    if (/:$/.test(match)) {
                        cls = 'json-key';
                    } else {
                        cls = 'json-string';
                    }
                } else if (/true|false/.test(match)) {
                    cls = 'json-boolean';
                } else if (/null/.test(match)) {
                    cls = 'json-null';
                }
                return '<span class="' + cls + '">' + match + '</span>';
            });
        },

        // Copy raw JSON to clipboard
        copyJsonPayload() {
            if (!this.selectedLog || !this.selectedLog.metadata) return;
            navigator.clipboard.writeText(JSON.stringify(this.selectedLog.metadata, null, 2));
            Swal.fire({
                icon: 'success',
                title: @js(__('Copied!')),
                text: @js(__('Metadata payload copied to clipboard')),
                timer: 1200,
                showConfirmButton: false
            });
        }
    };
}
</script>
@endpush
