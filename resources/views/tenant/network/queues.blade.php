@extends('tenant.layouts.app')

@section('title', __('Simple Queues') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')

<div class="space-y-3"
     x-data="queueManager()"
     @scroll.window="activeMenuQueue = null"
     @resize.window="activeMenuQueue = null"
     @keydown.escape.window="activeMenuQueue = null">

    {{-- ── Toast ─────────────────────────────────────────────────────────── --}}
    <div x-show="toast.show" x-cloak
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="fixed top-4 right-4 z-50 flex items-center gap-2 px-4 py-2.5 rounded-xl shadow-lg border text-xs font-medium"
         :class="{
             'bg-emerald-50 text-emerald-800 border-emerald-200': toast.type === 'success',
             'bg-rose-50 text-rose-800 border-rose-200':          toast.type === 'error',
             'bg-blue-50 text-blue-800 border-blue-200':          toast.type === 'info'
         }">
        <i class="fas text-sm" :class="{
            'fa-check-circle text-emerald-600': toast.type === 'success',
            'fa-times-circle text-rose-600':    toast.type === 'error',
            'fa-info-circle text-blue-600':     toast.type === 'info'
        }"></i>
        <span x-text="toast.message"></span>
    </div>

    {{-- ── 1. Page Header ─────────────────────────────────────────────────── --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-md bg-cyan-100 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-sliders-h text-cyan-700 text-xs sm:text-sm"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-semibold text-slate-800 leading-tight truncate">{{ __('Simple Queues') }}</h1>
        </div>
        <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <button @click="openImportModal()"
                    class="h-[32px] sm:h-[34px] px-1.5 sm:px-3 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold text-[11px] sm:text-xs shadow-2xs transition inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-cloud-download-alt text-slate-400 text-[11px]"></i>
                <span class="sm:hidden">{{ __('Import') }}</span>
                <span class="hidden sm:inline">{{ __('Import from MikroTik') }}</span>
            </button>
            <button @click="syncAll()"
                    class="h-[32px] sm:h-[34px] px-1.5 sm:px-3 rounded-md border border-cyan-200 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 font-semibold text-[11px] sm:text-xs shadow-2xs transition inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-sync text-cyan-500 text-[11px]" :class="syncing && 'fa-spin'"></i>
                <span class="sm:hidden">{{ __('Sync All') }}</span>
                <span class="hidden sm:inline">{{ __('Sync All to MikroTik') }}</span>
            </button>
            <button @click="openCreateModal()"
                    class="h-[32px] sm:h-[34px] px-1.5 sm:px-3.5 rounded-md text-white font-semibold text-[11px] sm:text-xs shadow-xs transition inline-flex items-center justify-center gap-1 sm:gap-1.5 whitespace-nowrap cursor-pointer bg-cyan-600 hover:bg-cyan-700">
                <i class="fas fa-plus text-[10px]"></i>
                <span>{{ __('Add Queue') }}</span>
            </button>
        </div>
    </div>

    {{-- ── 2. KPI Strip ──────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        @foreach([
            ['label' => 'Total Queues',  'value' => $totalCount,  'icon' => 'fas fa-list',          'color' => 'blue'],
            ['label' => 'Active',        'value' => $activeCount, 'icon' => 'fas fa-check-circle',  'color' => 'emerald'],
            ['label' => 'Synced to MT',  'value' => $syncCount,   'icon' => 'fas fa-sync',          'color' => 'cyan'],
            ['label' => 'MT Disabled',   'value' => $disabledMt,  'icon' => 'fas fa-ban',           'color' => 'rose'],
        ] as $kpi)
        <div class="bg-white rounded-lg border border-slate-200 shadow-xs p-2.5 sm:p-3 flex items-center gap-2.5 sm:gap-3">
            <div class="w-8 h-8 rounded-md bg-{{ $kpi['color'] }}-100 flex items-center justify-center flex-shrink-0">
                <i class="{{ $kpi['icon'] }} text-{{ $kpi['color'] }}-600 text-xs sm:text-sm"></i>
            </div>
            <div class="min-w-0">
                <p class="text-[9px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __($kpi['label']) }}</p>
                <p class="text-base sm:text-lg font-bold text-slate-800 leading-none font-mono mt-0.5">{{ number_format($kpi['value']) }}</p>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── 3. Filter Toolbar (AGENTS.md — 2-Tier + Mobile More Filters) ────── --}}
    @php
        $activeMoreCount = request()->filled('is_sync') ? 1 : 0;
        $isMoreOpen = $activeMoreCount > 0;
    @endphp
    <x-owner.filter-toolbar
        :action="route('tenant.network.queues')"
        :reset-url="route('tenant.network.queues')"
        form-id="queues-filter-form"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[180px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors" :class="searchQuery ? 'text-cyan-600' : 'text-slate-400'"></i>
                <input type="text" name="search" x-model="searchQuery" aria-label="{{ __('Search queues') }}" placeholder="{{ __('Search name, target, comment�') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden transition" />
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer" title="{{ __('Clear search') }}">
                    <i class="fas fa-xmark text-xs"></i>
                </button>
            </div>
            <div class="w-full md:w-44 flex-shrink-0">
                <select name="router_id" aria-label="{{ __('Filter by Router') }}" onchange="this.form.submit()" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="">{{ __('All Routers') }}</option>
                    @foreach($routers as $r)
                        <option value="{{ $r->id }}" {{ (string)request('router_id') === (string)$r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-full md:w-36 flex-shrink-0">
                <select name="is_active" aria-label="{{ __('Filter by Status') }}" onchange="this.form.submit()" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>{{ __('Active Only') }}</option>
                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>{{ __('Disabled Only') }}</option>
                </select>
            </div>
            <div class="w-full md:w-28 flex-shrink-0">
                @php $perPageVal = (int)request('per_page', 25); @endphp
                <select name="per_page" aria-label="{{ __('Items per page') }}" onchange="this.form.submit()" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="15" {{ $perPageVal === 15 ? 'selected' : '' }}>15 / {{ __('page') }}</option>
                    <option value="25" {{ $perPageVal === 25 ? 'selected' : '' }}>25 / {{ __('page') }}</option>
                    <option value="50" {{ $perPageVal === 50 ? 'selected' : '' }}>50 / {{ __('page') }}</option>
                    <option value="100" {{ $perPageVal === 100 ? 'selected' : '' }}>100 / {{ __('page') }}</option>
                </select>
            </div>
        </x-slot:primary>
        <x-slot:secondary>
            <div class="w-full sm:w-44">
                <select name="is_sync" aria-label="{{ __('Filter by Sync') }}" onchange="this.form.submit()" class="w-full h-[34px] px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <option value="">{{ __('All Sync States') }}</option>
                    <option value="1" {{ request('is_sync') === '1' ? 'selected' : '' }}>{{ __('Synced') }}</option>
                    <option value="0" {{ request('is_sync') === '0' ? 'selected' : '' }}>{{ __('Pending Sync') }}</option>
                </select>
            </div>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- ── 4. Table ──────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden"><div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-10 text-center font-semibold">#</th>
                        <th class="text-center font-semibold" data-sort="name">{{ __('Queue Name') }}</th>
                        <th class="text-center font-semibold">{{ __('Target / Subnet') }}</th>
                        <th class="text-center font-semibold">{{ __('Router') }}</th>
                        <th class="text-center font-semibold">{{ __('Upload Queue Type') }}</th>
                        <th class="text-center font-semibold">{{ __('Download Queue Type') }}</th>
                        <th class="text-center font-semibold no-sort">{{ __('MT Sync') }}</th>
                        <th class="text-center font-semibold no-sort">{{ __('Status') }}</th>
                        <th class="w-12 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($queues as $i => $queue)
                    <tr>
                        <td class="text-center text-slate-400 text-xs whitespace-nowrap">{{ $queues->firstItem() + $i }}</td>
                        <td class="text-left whitespace-nowrap">
                            <span class="font-medium text-slate-800 text-xs" @if($queue->comment) title="{{ $queue->comment }}" @endif>{{ $queue->name }}</span>
                        </td>
                        <td class="text-center font-mono text-xs text-slate-600 whitespace-nowrap">{{ $queue->target ?: '—' }}</td>
                        <td class="text-center text-xs text-slate-600 whitespace-nowrap">{{ $queue->router?->name ?? '—' }}</td>
                        @php($queueTypeParts = array_pad(explode('/', (string) $queue->queue_type, 2), 2, ''))
                        <td class="text-center font-mono text-xs text-blue-700 font-semibold whitespace-nowrap">{{ trim($queueTypeParts[0]) ?: '—' }}</td>
                        <td class="text-center font-mono text-xs text-emerald-700 font-semibold whitespace-nowrap">{{ trim($queueTypeParts[1]) ?: '—' }}</td>
                        <td class="text-center whitespace-nowrap">
                            @if($queue->is_sync_mikrotik)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-700">
                                    <i class="fas fa-check text-[9px]"></i>Synced
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-700">
                                    <i class="fas fa-exclamation text-[9px]"></i>Pending
                                </span>
                            @endif
                        </td>
                        <td class="text-center whitespace-nowrap">
                            @if(!$queue->is_active)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-700">{{ __('Disabled') }}</span>
                            @elseif($queue->is_disabled_on_mikrotik)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-orange-100 text-orange-700">{{ __('MT Off') }}</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-700">{{ __('Active') }}</span>
                            @endif
                        </td>
                        <td class="text-center whitespace-nowrap">
                            <div class="inline-block">
                                <button @click.stop="toggleQueueMenu({{ Js::from(array_merge($queue->toArray(), ['queue_type' => $queue->queue_type])) }}, $event)"
                                        class="w-7 h-7 rounded flex items-center justify-center hover:bg-slate-100 text-slate-500 hover:text-slate-700 transition cursor-pointer">
                                    <i class="fas fa-ellipsis-v text-xs"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="py-8 text-center">
                            <i class="fas fa-sliders-h text-2xl text-slate-200 mb-2 block"></i>
                            <p class="text-xs text-slate-500 font-medium">{{ __('No queues found.') }}</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($queues->hasPages())
        <div class="px-4 py-3 border-t border-slate-100">{{ $queues->links() }}</div>
        @endif
    </div>

    <div x-show="activeMenuQueue !== null" x-cloak @click.away="activeMenuQueue = null"
         x-transition
         :style="{ top: menuPosQueue.top, bottom: menuPosQueue.bottom, right: menuPosQueue.right, left: menuPosQueue.left }"
         class="fixed z-50 w-48 bg-white rounded-lg border border-slate-200 shadow-xl py-0.5 text-xs divide-y divide-slate-100"
         style="display: none;">
        <button @click="editQueueFromMenu()" class="flex items-center gap-2 w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 cursor-pointer">
            <i class="fas fa-edit w-4 text-slate-400"></i> {{ __('Edit') }}
        </button>
        <button @click="syncQueueFromMenu()" class="flex items-center gap-2 w-full px-3 py-1.5 hover:bg-cyan-50 text-cyan-700 cursor-pointer">
            <i class="fas fa-sync w-4 text-cyan-400"></i> {{ __('Sync to MikroTik') }}
        </button>
        <button @click="toggleQueueFromMenu()" class="flex items-center gap-2 w-full px-3 py-1.5 hover:bg-slate-50 text-slate-700 cursor-pointer">
            <i class="fas fa-toggle-on w-4"></i>
            <span x-text="activeMenuQueue?.is_active ? '{{ __('Disable') }}' : '{{ __('Enable') }}'"></span>
        </button>
        <div class="border-t border-slate-100 my-1"></div>
        <button @click="deleteQueueFromMenu()" class="flex items-center gap-2 w-full px-3 py-1.5 hover:bg-rose-50 text-rose-600 cursor-pointer">
            <i class="fas fa-trash w-4"></i> {{ __('Delete') }}
        </button>
    </div>

    {{-- ── Create / Edit Modal ─────────────────────────────────────────────── --}}
    <div x-show="showModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4"
         @keydown.escape.window="showModal = false">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showModal = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg overflow-y-auto max-h-[92vh]" @click.stop>
            <div class="flex items-center justify-between px-3 py-2.5 sm:px-5 sm:py-3.5 border-b border-slate-100 bg-slate-50/70">
                <h3 class="font-semibold text-slate-800 text-xs sm:text-sm truncate"
                    x-text="editingId ? '{{ __('Edit Queue') }}' : '{{ __('Add Simple Queue') }}'"></h3>
                <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 w-6 h-6 flex items-center justify-center rounded cursor-pointer">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>
            <form @submit.prevent="saveQueue" class="p-3 sm:p-5 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('Queue Name') }} <span class="text-rose-500">*</span></label>
                        <input type="text" x-model="form.name" required maxlength="100" placeholder="IIG_10M"
                               class="w-full h-[34px] px-3 border border-slate-200 rounded-lg text-xs sm:text-sm bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('Router') }} <span class="text-rose-500">*</span></label>
                        <select x-model="form.router_id" @change="loadQueueTypes()" required
                                class="w-full h-[34px] px-2 border border-slate-200 rounded-lg text-xs sm:text-sm bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            <option value="">{{ __('Select Router') }}</option>
                            @foreach($routers as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('Target (IP/Subnet)') }} <span class="text-rose-500">*</span></label>
                    <input type="text" x-model="form.target" required maxlength="200" placeholder="10.10.0.0/16"
                           class="w-full h-[34px] px-3 border border-slate-200 rounded-lg text-xs sm:text-sm font-mono bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <p class="text-[11px] text-slate-400 mt-0.5">{{ __('Pool subnet (10.10.0.0/16) or single IP (192.168.1.5/32)') }}</p>
                </div>

                {{-- Queue Type (from MikroTik) → auto-fills speed --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                            {{ __('Upload Queue Type') }} <span class="text-rose-500">*</span>
                        </label>
                        <div x-show="queueTypesLoading" class="h-[34px] flex items-center px-3 text-xs text-slate-400 bg-slate-50 border border-slate-200 rounded-lg">
                            <i class="fas fa-spinner fa-spin mr-1.5 text-cyan-500"></i> {{ __('Loading…') }}
                        </div>
                        <select x-show="!queueTypesLoading" x-cloak
                                x-model="form.queue_type_up"
                                @change="applyQueueType('up')"
                                required
                                class="w-full h-[34px] px-2 border border-slate-200 rounded-lg text-xs sm:text-sm bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            <option value="">{{ __('— select type —') }}</option>
                            <template x-for="qt in queueTypes" :key="qt.name">
                                <option :value="qt.name" :selected="qt.name === form.queue_type_up" x-text="qt.name + (qt.kind ? ' (' + qt.kind + ')' : '')"></option>
                            </template>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-0.5"
                           x-text="form.upload_limit_kbps > 0 ? '→ ' + kbpsToHuman(form.upload_limit_kbps) + ' (' + form.upload_limit_kbps + ' Kbps)' : '{{ __('Select router first') }}'"></p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                            {{ __('Download Queue Type') }} <span class="text-rose-500">*</span>
                        </label>
                        <div x-show="queueTypesLoading" class="h-[34px] flex items-center px-3 text-xs text-slate-400 bg-slate-50 border border-slate-200 rounded-lg">
                            <i class="fas fa-spinner fa-spin mr-1.5 text-cyan-500"></i> {{ __('Loading…') }}
                        </div>
                        <select x-show="!queueTypesLoading" x-cloak
                                x-model="form.queue_type_down"
                                @change="applyQueueType('down')"
                                required
                                class="w-full h-[34px] px-2 border border-slate-200 rounded-lg text-xs sm:text-sm bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            <option value="">{{ __('— select type —') }}</option>
                            <template x-for="qt in queueTypes" :key="qt.name">
                                <option :value="qt.name" :selected="qt.name === form.queue_type_down" x-text="qt.name + (qt.kind ? ' (' + qt.kind + ')' : '')"></option>
                            </template>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-0.5"
                           x-text="form.download_limit_kbps > 0 ? '→ ' + kbpsToHuman(form.download_limit_kbps) + ' (' + form.download_limit_kbps + ' Kbps)' : '{{ __('Select router first') }}'"></p>
                    </div>
                </div>
                {{-- Manual override Kbps (editable fallback) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-1">{{ __('Upload Limit (Kbps)') }} <span class="text-rose-400 text-[10px]">{{ __('manual override') }}</span></label>
                        <input type="number" x-model="form.upload_limit_kbps" min="0" required placeholder="10240"
                               class="w-full h-9 px-3 border border-slate-200 rounded-lg text-sm font-mono bg-slate-50 focus:bg-white focus:border-cyan-400 focus:outline-hidden transition">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-1">{{ __('Download Limit (Kbps)') }} <span class="text-rose-400 text-[10px]">{{ __('manual override') }}</span></label>
                        <input type="number" x-model="form.download_limit_kbps" min="0" required placeholder="51200"
                               class="w-full h-9 px-3 border border-slate-200 rounded-lg text-sm font-mono bg-slate-50 focus:bg-white focus:border-cyan-400 focus:outline-hidden transition">
                    </div>
                </div>

                {{-- Burst settings collapsible --}}
                <details class="border border-slate-200 rounded-lg">
                    <summary class="px-3 py-2 text-[11px] font-semibold text-slate-600 cursor-pointer select-none hover:bg-slate-50">
                        {{ __('Burst Settings') }} <span class="text-slate-400 font-normal">({{ __('optional') }})</span>
                    </summary>
                    <div class="p-2.5 sm:p-3 grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3 border-t border-slate-100">
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">{{ __('Burst Limit Up (Kbps)') }}</label>
                            <input type="number" x-model="form.burst_limit_up_kbps" min="0"
                                   class="w-full h-[34px] px-3 border border-slate-200 rounded-lg text-xs sm:text-sm bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">{{ __('Burst Limit Down (Kbps)') }}</label>
                            <input type="number" x-model="form.burst_limit_down_kbps" min="0"
                                   class="w-full h-[34px] px-3 border border-slate-200 rounded-lg text-xs sm:text-sm bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">{{ __('Threshold Up (Kbps)') }}</label>
                            <input type="number" x-model="form.burst_threshold_up_kbps" min="0"
                                   class="w-full h-[34px] px-3 border border-slate-200 rounded-lg text-xs sm:text-sm bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">{{ __('Threshold Down (Kbps)') }}</label>
                            <input type="number" x-model="form.burst_threshold_down_kbps" min="0"
                                   class="w-full h-[34px] px-3 border border-slate-200 rounded-lg text-xs sm:text-sm bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">{{ __('Burst Time (sec)') }}</label>
                            <input type="number" x-model="form.burst_time_seconds" min="0"
                                   class="w-full h-[34px] px-3 border border-slate-200 rounded-lg text-xs sm:text-sm bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-500 mb-1">{{ __('Priority (1=high, 8=low)') }}</label>
                            <input type="number" x-model="form.priority" min="1" max="8"
                                   class="w-full h-[34px] px-3 border border-slate-200 rounded-lg text-xs sm:text-sm bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        </div>
                    </div>
                </details>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('IP Pool (optional)') }}</label>
                        <select x-model="form.ip_pool_id"
                                class="w-full h-[34px] px-2 border border-slate-200 rounded-lg text-xs sm:text-sm bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                            <option value="">{{ __('None') }}</option>
                            @foreach($ipPools as $pool)
                            <option value="{{ $pool->id }}">{{ $pool->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('Parent Queue') }}</label>
                        <input type="text" x-model="form.parent_queue" maxlength="100" placeholder="none"
                               class="w-full h-[34px] px-3 border border-slate-200 rounded-lg text-xs sm:text-sm font-mono bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('Comment') }}</label>
                    <input type="text" x-model="form.comment" maxlength="255"
                           class="w-full h-[34px] px-3 border border-slate-200 rounded-lg text-xs sm:text-sm bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                </div>

                <div x-show="formError" class="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2" x-text="formError"></div>
                <div x-show="formSuccess" class="text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2" x-text="formSuccess"></div>

                <div class="grid grid-cols-2 sm:flex sm:justify-end gap-2 pt-2.5 border-t border-slate-100">
                    <button type="button" @click="showModal = false"
                            class="h-[34px] px-3 sm:px-4 rounded-md border border-slate-200 text-xs sm:text-sm text-slate-600 hover:bg-slate-50 inline-flex items-center justify-center whitespace-nowrap transition cursor-pointer">{{ __('Cancel') }}</button>
                    <button type="submit" :disabled="saving"
                            class="h-[34px] px-3 sm:px-5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs sm:text-sm font-semibold transition disabled:opacity-60 inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                        <i class="fas fa-spinner fa-spin text-xs" x-show="saving"></i>
                        <span x-text="saving ? '{{ __('Saving…') }}' : (editingId ? '{{ __('Update') }}' : '{{ __('Save') }}')"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Import Modal ─────────────────────────────────────────────────────── --}}
    <div x-show="showImport" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4"
         @keydown.escape.window="showImport = false">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showImport = false"></div>
        <div class="relative bg-white rounded-xl shadow-xl w-full max-w-sm overflow-hidden" @click.stop>
            <div class="flex items-center justify-between px-3 py-2.5 sm:px-5 sm:py-3.5 border-b border-slate-100 bg-slate-50/70">
                <h3 class="font-semibold text-slate-800 text-xs sm:text-sm truncate">{{ __('Import Queues from MikroTik') }}</h3>
                <button @click="showImport = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>
            <div class="p-3 sm:p-5 space-y-3">
                <p class="text-xs text-slate-500">{{ __('Pull all Simple Queues from the selected MikroTik router and sync them into the database.') }}</p>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('Select Router') }} <span class="text-rose-500">*</span></label>
                    <select x-model="importRouterId"
                            class="w-full h-[34px] px-2 border border-slate-200 rounded-lg text-xs sm:text-sm bg-slate-50 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                        <option value="">{{ __('Choose router…') }}</option>
                        @foreach($routers as $r)
                        <option value="{{ $r->id }}">{{ $r->name }} — {{ $r->ip_address }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="importError"   class="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2" x-text="importError"></div>
                <div x-show="importSuccess" class="text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2" x-text="importSuccess"></div>
                <div class="grid grid-cols-2 sm:flex sm:justify-end gap-2 pt-2 border-t border-slate-100">
                    <button @click="showImport = false"
                            class="h-[34px] px-3 sm:px-4 rounded-md border border-slate-200 text-xs sm:text-sm text-slate-600 hover:bg-slate-50 inline-flex items-center justify-center whitespace-nowrap transition cursor-pointer">{{ __('Cancel') }}</button>
                    <button @click="runImport()"
                            :disabled="importing || !importRouterId"
                            class="h-[34px] px-3 sm:px-5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs sm:text-sm font-semibold transition disabled:opacity-60 inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                        <i class="fas fa-spinner fa-spin text-xs" x-show="importing"></i>
                        <i class="fas fa-cloud-download-alt text-xs" x-show="!importing"></i>
                        <span>{{ __('Import') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function queueManager() {
    return {
        // State
        activeMenuQueue: null,
        menuPosQueue: { top: '0px', bottom: 'auto', right: '0px', left: 'auto' },
        showModal:     false,
        showImport:    false,
        editingId:     null,
        saving:        false,
        syncing:       false,
        importing:     false,
        queueTypes:    [],
        queueTypesLoading: false,
        importRouterId:'',
        formError:     '',
        formSuccess:   '',
        importError:   '',
        importSuccess: '',
        toast:         { show: false, type: 'success', message: '' },
        form: {
            name: '', router_id: '', ip_pool_id: '', target: '',
            upload_limit_kbps: 0, download_limit_kbps: 0,
            burst_limit_up_kbps: 0, burst_limit_down_kbps: 0,
            burst_threshold_up_kbps: 0, burst_threshold_down_kbps: 0,
            burst_time_seconds: 0, priority: 8, parent_queue: '', comment: '',
            queue_type_up: '', queue_type_down: '',
        },
        queueTypes: [],

        toggleQueueMenu(queue, event) {
            if (this.activeMenuQueue && this.activeMenuQueue.id === queue.id) {
                this.activeMenuQueue = null;
                return;
            }
            this.activeMenuQueue = queue;
            const targetEl = event.currentTarget || event.target.closest('button');
            if (!targetEl) return;
            const rect = targetEl.getBoundingClientRect();
            const dropdownHeight = 160;
            const spaceBelow = window.innerHeight - rect.bottom;
            const right = Math.max(10, window.innerWidth - rect.right);
            this.menuPosQueue = spaceBelow >= dropdownHeight
                ? { top: `${Math.round(rect.bottom) + 2}px`, bottom: 'auto', right: `${right}px`, left: 'auto' }
                : { top: 'auto', bottom: `${Math.round(window.innerHeight - rect.top) + 2}px`, right: `${right}px`, left: 'auto' };
        },

        editQueueFromMenu() {
            if (!this.activeMenuQueue) return;
            const queue = this.activeMenuQueue;
            this.activeMenuQueue = null;
            this.openEditModal(queue);
        },

        syncQueueFromMenu() {
            if (!this.activeMenuQueue) return;
            const queue = this.activeMenuQueue;
            this.activeMenuQueue = null;
            this.syncQueue(queue.id, queue.name);
        },

        toggleQueueFromMenu() {
            if (!this.activeMenuQueue) return;
            const queue = this.activeMenuQueue;
            this.activeMenuQueue = null;
            this.toggleQueue(queue.id, queue.is_active, queue.name);
        },

        deleteQueueFromMenu() {
            if (!this.activeMenuQueue) return;
            const queue = this.activeMenuQueue;
            this.activeMenuQueue = null;
            this.deleteQueue(queue.id, queue.name);
        },

        showToast(type, message) {
            this.toast = { show: true, type, message };
            setTimeout(() => this.toast.show = false, 3500);
        },

        csrfToken() {
            return document.querySelector('meta[name="csrf-token"]').content;
        },

        // Convert Kbps integer to human string: 10240 → "10M", 512 → "512k"
        kbpsToHuman(kbps) {
            kbps = parseInt(kbps) || 0;
            if (kbps <= 0) return '0';
            if (kbps >= 1024 && kbps % 1024 === 0) return (kbps / 1024) + 'M';
            return kbps + 'k';
        },

        // ─── Modals ─────────────────────────────────────────────────────────
        openCreateModal() {
            this.editingId   = null;
            this.formError   = '';
            this.formSuccess = '';
            this.form = { name:'', router_id:'', ip_pool_id:'', target:'',
                upload_limit_kbps:0, download_limit_kbps:0,
                burst_limit_up_kbps:0, burst_limit_down_kbps:0,
                burst_threshold_up_kbps:0, burst_threshold_down_kbps:0,
                burst_time_seconds:0, priority:8, parent_queue:'', comment:'',
                queue_type_up:'', queue_type_down:'' };
            this.queueTypes = [];
            window.location.href = '{{ route('tenant.network.queues.create') }}';
        },

        openEditModal(queue) {
            window.location.href = `/admin/network/queues/${queue.id}/edit`;
            return;
            this.editingId   = queue.id;
            this.formError   = '';
            this.formSuccess = '';
            // Parse saved queue_type string "pcq-up/pcq-down" into two halves
            const qParts = String(queue.queue_type ?? '').split('/');
            this.form = {
                name:                     queue.name ?? '',
                router_id:                queue.router_id ?? '',
                ip_pool_id:               queue.ip_pool_id ?? '',
                target:                   queue.target ?? '',
                upload_limit_kbps:        queue.upload_limit_kbps ?? 0,
                download_limit_kbps:      queue.download_limit_kbps ?? 0,
                burst_limit_up_kbps:      queue.burst_limit_up_kbps ?? 0,
                burst_limit_down_kbps:    queue.burst_limit_down_kbps ?? 0,
                burst_threshold_up_kbps:  queue.burst_threshold_up_kbps ?? 0,
                burst_threshold_down_kbps:queue.burst_threshold_down_kbps ?? 0,
                burst_time_seconds:       queue.burst_time_seconds ?? 0,
                priority:                 queue.priority ?? 8,
                parent_queue:             queue.parent_queue ?? '',
                comment:                  queue.comment ?? '',
                queue_type_up:            (qParts[0] ?? '').trim(),
                queue_type_down:          (qParts[1] ?? '').trim(),
            };
            // Load queue types from MikroTik then pre-select saved values
            this.loadQueueTypes();
            this.showModal = true;
        },

        async loadQueueTypes() {
            const selectedUpload   = this.form.queue_type_up;
            const selectedDownload = this.form.queue_type_down;
            this.queueTypes = [];
            if (!this.form.router_id) return;
            this.queueTypesLoading = true;
            try {
                const response = await fetch(`/admin/network/queues/queue-types/${this.form.router_id}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await response.json();
                if (data.success) {
                    this.queueTypes = data.queue_types || [];
                    // Ensure saved values appear even if MikroTik list differs
                    this.ensureSelectedQueueTypes(selectedUpload, selectedDownload);
                    this.queueTypesLoading = false;
                    await this.$nextTick();
                    // Pre-select the saved queue types (case-insensitive match)
                    this.form.queue_type_up   = this.matchQueueType(selectedUpload)   || selectedUpload;
                    this.form.queue_type_down = this.matchQueueType(selectedDownload) || selectedDownload;
                } else {
                    this.ensureSelectedQueueTypes(selectedUpload, selectedDownload);
                    this.form.queue_type_up   = selectedUpload;
                    this.form.queue_type_down = selectedDownload;
                }
            } catch (error) {
                this.ensureSelectedQueueTypes(selectedUpload, selectedDownload);
                this.form.queue_type_up   = selectedUpload;
                this.form.queue_type_down = selectedDownload;
            }
            this.queueTypesLoading = false;
        },

        ensureSelectedQueueTypes(upload, download) {
            [upload, download].forEach(name => {
                const value = String(name || '').trim();
                if (value && !this.queueTypes.some(type => String(type.name || '').toLowerCase() === value.toLowerCase())) {
                    this.queueTypes.push({ name: value, kind: '{{ __('Saved') }}' });
                }
            });
        },

        matchQueueType(value) {
            const requested = String(value || '').trim();
            if (!requested) return '';
            const match = this.queueTypes.find(type =>
                String(type.name || '').trim().toLowerCase() === requested.toLowerCase()
            );
            return match ? String(match.name) : '';
        },

        applyQueueType(direction) {
            const name = direction === 'up' ? this.form.queue_type_up : this.form.queue_type_down;
            const match = String(name || '').match(/(?:^|[_-])(\d+(?:\.\d+)?)([KMG])(?:BPS)?$/i);
            if (!match) return;
            const multiplier = { k: 1, m: 1024, g: 1024 * 1024 }[match[2].toLowerCase()];
            const kbps = Math.round(Number(match[1]) * multiplier);
            if (direction === 'up') this.form.upload_limit_kbps = kbps;
            else this.form.download_limit_kbps = kbps;
        },

        openImportModal() {
            this.importRouterId = '';
            this.importError    = '';
            this.importSuccess  = '';
            this.showImport     = true;
        },

        // ─── CRUD ────────────────────────────────────────────────────────────
        async saveQueue() {
            this.saving      = true;
            this.formError   = '';
            this.formSuccess = '';
            // Build queue_type from selected up/down types
            if (this.form.queue_type_up && this.form.queue_type_down) {
                this.form.queue_type = `${this.form.queue_type_up}/${this.form.queue_type_down}`;
            } else {
                this.form.queue_type = this.form.queue_type_up || this.form.queue_type_down || null;
            }
            const url    = this.editingId ? `/admin/network/queues/${this.editingId}` : `/admin/network/queues`;
            const method = this.editingId ? 'PUT' : 'POST';
            try {
                const r    = await fetch(url, {
                    method,
                    headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN': this.csrfToken(), 'Accept':'application/json' },
                    body: JSON.stringify(this.form),
                });
                const data = await r.json();
                if (data.success) {
                    this.formSuccess = data.message;
                    setTimeout(() => { this.showModal = false; location.reload(); }, 1200);
                } else {
                    this.formError = data.message || Object.values(data.errors ?? {}).flat().join(' ');
                }
            } catch (e) {
                this.formError = 'Request failed. Please try again.';
            }
            this.saving = false;
        },

        async syncQueue(id, name) {
            const confirmed = await Swal.fire({
                icon: 'question',
                title: `{{ __('Sync to MikroTik?') }}`,
                text: `"${name}" {{ __('will be pushed to the router.') }}`,
                showCancelButton: true,
                confirmButtonColor: '#0891b2',
                confirmButtonText: '{{ __('Sync Now') }}',
                cancelButtonText: '{{ __('Cancel') }}',
            });
            if (!confirmed.isConfirmed) return;

            const r    = await fetch(`/admin/network/queues/${id}/sync`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': this.csrfToken(), 'Accept': 'application/json' },
            });
            const data = await r.json();
            this.showToast(data.success ? 'success' : 'error', data.message);
            if (data.success) setTimeout(() => location.reload(), 2000);
        },

        async syncAll() {
            if (this.syncing) return;
            const confirmed = await Swal.fire({
                icon: 'question',
                title: '{{ __('Sync All Queues?') }}',
                text: '{{ __('All unsynced queues will be pushed to their respective MikroTik routers.') }}',
                showCancelButton: true,
                confirmButtonColor: '#0891b2',
                confirmButtonText: '{{ __('Sync All') }}',
                cancelButtonText: '{{ __('Cancel') }}',
            });
            if (!confirmed.isConfirmed) return;

            this.syncing = true;
            try {
                const r    = await fetch('/admin/network/queues/sync-all', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': this.csrfToken(), 'Accept': 'application/json' },
                });
                const data = await r.json();
                this.showToast(data.success ? 'success' : 'error', data.message);
                if (data.success) setTimeout(() => location.reload(), 2000);
            } catch(e) {
                this.showToast('error', 'Sync failed. Please try again.');
            }
            this.syncing = false;
        },

        async toggleQueue(id, isActive, name) {
            const r    = await fetch(`/admin/network/queues/${id}/toggle`, {
                method: 'PATCH',
                headers: { 'X-CSRF-TOKEN': this.csrfToken(), 'Accept': 'application/json' },
            });
            const data = await r.json();
            this.showToast(data.success ? 'success' : 'error', data.message);
            if (data.success) setTimeout(() => location.reload(), 1500);
        },

        async deleteQueue(id, name) {
            const confirmed = await Swal.fire({
                icon: 'warning',
                title: `{{ __('Delete') }} "${name}"?`,
                text: '{{ __('This will also remove it from MikroTik if synced.') }}',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                confirmButtonText: '{{ __('Yes, Delete') }}',
                cancelButtonText: '{{ __('Cancel') }}',
            });
            if (!confirmed.isConfirmed) return;

            const r    = await fetch(`/admin/network/queues/${id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': this.csrfToken(), 'Accept': 'application/json' },
            });
            const data = await r.json();
            if (data.success) {
                this.showToast('success', data.message);
                setTimeout(() => location.reload(), 1500);
            } else {
                Swal.fire({ icon: 'error', title: data.message });
            }
        },

        async runImport() {
            this.importing    = true;
            this.importError  = '';
            this.importSuccess= '';
            try {
                const r    = await fetch('/admin/network/queues/import-mikrotik', {
                    method: 'POST',
                    headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN': this.csrfToken(), 'Accept':'application/json' },
                    body: JSON.stringify({ router_id: this.importRouterId }),
                });
                const data = await r.json();
                if (data.success) {
                    this.importSuccess = data.message;
                    setTimeout(() => { this.showImport = false; location.reload(); }, 1500);
                } else {
                    this.importError = data.message || 'Import failed.';
                }
            } catch(e) {
                this.importError = 'Request failed.';
            }
            this.importing = false;
        },
    };
}

// In-memory table sorting
document.addEventListener('DOMContentLoaded', () => {
    const table = document.querySelector('.saas-table');
    if (!table) return;
    table.querySelectorAll('th[data-sort]').forEach(th => {
        th.style.cursor = 'pointer';
        const icon = document.createElement('i');
        icon.className = 'fas fa-sort text-slate-300 ml-1 text-[9px]';
        th.appendChild(icon);
        th.addEventListener('click', () => {
            const col  = [...th.parentNode.children].indexOf(th);
            const tbody= table.querySelector('tbody');
            const rows = [...tbody.querySelectorAll('tr')].filter(r => r.cells.length > 1);
            const asc  = th.dataset.dir !== 'asc';
            table.querySelectorAll('th[data-sort] i').forEach(i => i.className = 'fas fa-sort text-slate-300 ml-1 text-[9px]');
            icon.className = `fas fa-sort-${asc ? 'up' : 'down'} text-cyan-600 ml-1 text-[9px]`;
            th.dataset.dir = asc ? 'asc' : 'desc';
            rows.sort((a, b) => {
                const av = a.cells[col]?.innerText.trim() ?? '';
                const bv = b.cells[col]?.innerText.trim() ?? '';
                return asc ? av.localeCompare(bv, undefined, {numeric:true}) : bv.localeCompare(av, undefined, {numeric:true});
            });
            rows.forEach(r => tbody.appendChild(r));
        });
    });
});
</script>
@endpush
