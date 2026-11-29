@extends('tenant.layouts.app')

@section('title', ($router->name ?? __('MikroTik Gateway')) . ' - ' . __('Overview'))

@push('styles')
<style>
    .mikrotik-tabs-scroll::-webkit-scrollbar { height: 4px; }
    .mikrotik-tabs-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
</style>
@endpush

@section('content')
<div class="space-y-3" x-data="mikrotikShowManager()" x-init="init()">

    <!-- Toast Notification -->
    <div x-show="toast.show"
         x-cloak
         x-transition:enter="transition ease-out duration-200 transform"
         x-transition:enter-start="opacity-0 translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150 transform"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-1"
         class="fixed bottom-4 right-4 z-50 flex items-center gap-2 px-3.5 py-2 rounded-lg shadow-lg border text-xs font-semibold"
         :class="toast.type === 'success' ? 'bg-slate-900 text-emerald-400 border-slate-700' : (toast.type === 'info' ? 'bg-slate-900 text-sky-400 border-slate-700' : 'bg-slate-900 text-rose-400 border-slate-700')">
        <i class="fas" :class="toast.type === 'success' ? 'fa-check-circle' : (toast.type === 'info' ? 'fa-info-circle' : 'fa-exclamation-circle')"></i>
        <span x-text="toast.message" class="text-white"></span>
    </div>

    <!-- 1. Router Header Card -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs px-4 py-3">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <div class="flex items-start sm:items-center gap-3 min-w-0">
                <!-- Router Hardware Illustration -->
                <div class="w-16 h-12 rounded-lg bg-slate-50 border border-slate-200/80 flex items-center justify-center flex-shrink-0 p-1.5" title="{{ $router->model ?: 'MikroTik RouterBoard' }}">
                    <svg viewBox="0 0 80 48" class="w-full h-full" aria-hidden="true">
                        <rect x="6" y="14" width="68" height="22" rx="4" fill="#f1f5f9" stroke="#cbd5e1" stroke-width="1.5"/>
                        <rect x="10" y="17" width="60" height="8" rx="2" fill="#e2e8f0"/>
                        <text x="40" y="22.5" text-anchor="middle" font-size="6.5" font-weight="700" fill="#475569" font-family="sans-serif">MikroTik</text>
                        <rect x="14" y="28" width="6" height="5" rx="1" fill="#334155"/>
                        <rect x="23" y="28" width="6" height="5" rx="1" fill="#334155"/>
                        <rect x="32" y="28" width="6" height="5" rx="1" fill="#334155"/>
                        <rect x="41" y="28" width="6" height="5" rx="1" fill="#334155"/>
                        <rect x="50" y="28" width="6" height="5" rx="1" fill="#334155"/>
                        <circle cx="63" cy="30.5" r="2" fill="#10b981"/>
                    </svg>
                </div>

                <div class="min-w-0 space-y-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-base font-extrabold text-slate-900 tracking-tight truncate">
                            {{ __('MikroTik Router') }} #{{ $router->id }} – {{ $router->name }}
                        </h1>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                              :class="status === 'online' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (status === 'disabled' ? 'bg-slate-100 text-slate-600 border-slate-200' : 'bg-rose-50 text-rose-700 border-rose-200')">
                            <span class="w-1.5 h-1.5 rounded-full" :class="status === 'online' ? 'bg-emerald-500 animate-pulse' : (status === 'disabled' ? 'bg-slate-400' : 'bg-rose-500')"></span>
                            <span x-text="formatStatusLabel(status)"></span>
                        </span>
                    </div>

                    <div class="flex items-center gap-2 text-[11.5px] text-slate-500 flex-wrap">
                        <span class="inline-flex items-center gap-1.5 font-medium text-slate-600">
                            <i class="fas fa-microchip text-slate-400 text-[10px]"></i>
                            <span>{{ __('MikroTik RouterOS') }}</span>
                            <span class="font-semibold text-slate-700" x-text="rosVersion ? ('v' + rosVersion) : '{{ $router->ros_version ? 'v' . $router->ros_version : strtoupper($router->connection_type ?: 'RADIUS') }}'"></span>
                        </span>
                    </div>

                    <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
                        <span class="px-2 py-0.5 rounded-md text-[10.5px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                            {{ __('ID') }}: {{ $router->id }}
                        </span>
                        <span class="px-2 py-0.5 rounded-md text-[10.5px] font-semibold bg-sky-50 text-sky-700 border border-sky-200/80">
                            {{ __('Mode') }}: {{ __($router->connection_badge['label']) }}
                        </span>
                        <span class="px-2 py-0.5 rounded-md text-[10.5px] font-semibold bg-purple-50 text-purple-700 border border-purple-200/80 font-mono">
                            {{ __('Host') }}: {{ $router->ip_address }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Right Action Buttons -->
            <div class="flex items-center gap-2 flex-wrap">
                <button type="button"
                        @click="syncAll(true)"
                        :disabled="isPolling || status === 'disabled'"
                        class="h-[34px] px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                    <i class="fas fa-sync-alt text-sky-600 text-[11px]" :class="{ 'fa-spin': isPolling }"></i>
                    <span x-text="isPolling ? i18n.syncing : i18n.syncNow"></span>
                </button>

                @if(auth()->user()->hasPermission('network.configure'))
                    <button type="button"
                            @click="openTerminalModal()"
                            class="h-[34px] px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold transition inline-flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-terminal text-slate-600 text-[11px]"></i>
                        <span>{{ __('Terminal') }}</span>
                    </button>
                @endif

                @if(auth()->user()->hasPermission('network.reboot'))
                    <button type="button"
                            @click="confirmReboot()"
                            :disabled="status === 'disabled'"
                            class="h-[34px] px-3 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-semibold transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                        <i class="fas fa-rotate-right text-amber-600 text-[11px]"></i>
                        <span>{{ __('Reboot') }}</span>
                    </button>

                    <button type="button"
                            @click="confirmShutdown()"
                            :disabled="status === 'disabled'"
                            class="h-[34px] px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                        <i class="fas fa-power-off text-[11px]"></i>
                        <span>{{ __('Shutdown') }}</span>
                    </button>
                @endif

                <!-- More Actions 3-dot Menu -->
                <div class="relative" @click.outside="moreMenuOpen = false">
                    <button type="button"
                            @click="moreMenuOpen = !moreMenuOpen"
                            aria-label="{{ __('More actions') }}"
                            class="w-[34px] h-[34px] rounded-lg bg-white hover:bg-slate-50 text-slate-600 border border-slate-200 flex items-center justify-center transition cursor-pointer">
                        <i class="fas fa-ellipsis-vertical text-xs"></i>
                    </button>

                    <div x-show="moreMenuOpen"
                         x-cloak
                         x-transition
                         class="absolute right-0 mt-1.5 w-48 bg-white rounded-lg border border-slate-200 shadow-lg py-1 z-50 text-xs">
                        <button type="button"
                                @click="toggleLiveStream(); moreMenuOpen = false"
                                class="w-full px-3 py-2 text-left hover:bg-slate-50 flex items-center justify-between text-slate-700 cursor-pointer">
                            <span class="flex items-center gap-2">
                                <i class="fas fa-wave-square text-[11px] text-emerald-600"></i>
                                <span x-text="autoRefresh ? i18n.pauseLiveStream : i18n.resumeLiveStream"></span>
                            </span>
                            <span class="w-2 h-2 rounded-full" :class="autoRefresh ? 'bg-emerald-500' : 'bg-slate-300'"></span>
                        </button>

                        @if(auth()->user()->hasPermission('network.configure'))
                            <a href="{{ route('tenant.network.mikrotik.edit', $router->id) }}"
                               class="w-full px-3 py-2 text-left hover:bg-slate-50 flex items-center gap-2 text-slate-700">
                                <i class="fas fa-pen-to-square text-[11px] text-indigo-600"></i>
                                <span>{{ __('Edit Router') }}</span>
                            </a>

                            <form action="{{ route('tenant.network.mikrotik.toggle-status', $router->id) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="w-full px-3 py-2 text-left hover:bg-slate-50 flex items-center gap-2 text-slate-700 cursor-pointer">
                                    <i class="fas fa-toggle-{{ $router->is_active ? 'off' : 'on' }} text-[11px] text-amber-600"></i>
                                    <span>{{ $router->is_active ? __('Disable Router') : __('Enable Router') }}</span>
                                </button>
                            </form>
                        @endif

                        <div class="border-t border-slate-100 my-1"></div>
                        <a href="{{ route('tenant.network.mikrotik') }}"
                           class="w-full px-3 py-2 text-left hover:bg-slate-50 flex items-center gap-2 text-slate-600">
                            <i class="fas fa-arrow-left text-[11px]"></i>
                            <span>{{ __('Routers Fleet') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Top 5-Card Hardware Metric Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
        <!-- Card 1: Status & Uptime -->
        <div class="rounded-lg border p-3 shadow-2xs transition-colors"
             :class="status === 'online' ? 'bg-emerald-50/45 border-emerald-200/80' : (status === 'disabled' ? 'bg-slate-50 border-slate-200' : 'bg-rose-50/45 border-rose-200/80')">
            <div class="flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs flex-shrink-0 border"
                     :class="status === 'online' ? 'bg-emerald-100 text-emerald-600 border-emerald-200' : (status === 'disabled' ? 'bg-slate-200 text-slate-600 border-slate-300' : 'bg-rose-100 text-rose-600 border-rose-200')">
                    <i class="fas" :class="status === 'online' ? 'fa-circle-check' : 'fa-circle-exclamation'"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[11px] font-medium text-slate-500 truncate" title="{{ __('Status / Latency') }}">{{ __('Status') }}</span>
                        <span class="text-[10px] font-mono text-slate-400" x-show="status === 'online' && latency > 0" x-text="latency + ' ms'"></span>
                    </div>
                    <div class="text-base font-extrabold leading-tight mt-0.5"
                         :class="status === 'online' ? 'text-emerald-700' : (status === 'disabled' ? 'text-slate-600' : 'text-rose-700')"
                         x-text="formatStatusLabel(status)"></div>
                    <div class="text-[11px] text-slate-500 mt-1 truncate">
                        <span>{{ __('Uptime') }}:</span>
                        <span class="font-medium text-slate-700" x-text="status === 'online' && uptimeStr ? formatCompactUptime(uptimeStr) : '--'"></span>
                    </div>
                </div>
            </div>
            <span class="sr-only">{{ __('Status / Latency') }}</span>
        </div>

        <!-- Card 2: CPU -->
        <div class="rounded-lg bg-white border border-slate-200/90 p-3 shadow-2xs">
            <div class="flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center text-xs flex-shrink-0">
                    <i class="fas fa-microchip"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[11px] font-medium text-slate-500 block truncate">{{ __('CPU') }}</span>
                    <div class="text-base font-extrabold text-slate-900 font-mono leading-tight mt-0.5"
                         x-text="status === 'online' && cpuLoad !== null ? (cpuLoad + '%') : '--'"></div>
                    <div class="w-full bg-slate-100 rounded-full h-1.5 mt-2 overflow-hidden">
                        <div class="h-1.5 rounded-full transition-all duration-500"
                             :class="cpuLoad > 80 ? 'bg-rose-500' : (cpuLoad > 50 ? 'bg-amber-500' : 'bg-sky-500')"
                             :style="'width: ' + (status === 'online' && cpuLoad !== null ? cpuLoad : 0) + '%'"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Memory -->
        <div class="rounded-lg bg-white border border-slate-200/90 p-3 shadow-2xs">
            <div class="flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-xs flex-shrink-0">
                    <i class="fas fa-memory"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[11px] font-medium text-slate-500 truncate">{{ __('Memory') }}</span>
                        <span class="text-[10px] font-mono text-slate-400 truncate" x-show="status === 'online' && freeMemory > 0" x-text="formatBytes(freeMemory)"></span>
                    </div>
                    <div class="text-base font-extrabold text-slate-900 font-mono leading-tight mt-0.5"
                         x-text="status === 'online' && totalMemory > 0 ? (calcUsedMemPercent() + '%') : '--'"></div>
                    <div class="w-full bg-slate-100 rounded-full h-1.5 mt-2 overflow-hidden">
                        <div class="h-1.5 rounded-full bg-purple-500 transition-all duration-500"
                             :style="'width: ' + (status === 'online' ? calcUsedMemPercent() : 0) + '%'"></div>
                    </div>
                </div>
            </div>
            <span class="sr-only">{{ __('RAM Free') }}</span>
        </div>

        <!-- Card 4: Disk -->
        <div class="rounded-lg bg-white border border-slate-200/90 p-3 shadow-2xs">
            <div class="flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs flex-shrink-0">
                    <i class="fas fa-hard-drive"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[11px] font-medium text-slate-500 block truncate">{{ __('Disk') }}</span>
                    <div class="text-base font-extrabold text-slate-900 font-mono leading-tight mt-0.5"
                         x-text="status === 'online' && totalHdd > 0 ? (calcUsedHddPercent() + '%') : '--'"></div>
                    <div class="w-full bg-slate-100 rounded-full h-1.5 mt-1.5 overflow-hidden">
                        <div class="h-1.5 rounded-full bg-blue-500 transition-all duration-500"
                             :style="'width: ' + (status === 'online' ? calcUsedHddPercent() : 0) + '%'"></div>
                    </div>
                    <div class="text-[10.5px] text-slate-500 font-mono mt-1 truncate"
                         x-text="status === 'online' && totalHdd > 0 ? (formatBytes(totalHdd - freeHdd) + ' / ' + formatBytes(totalHdd)) : '--'"></div>
                </div>
            </div>
        </div>

        <!-- Card 5: Temperature -->
        <div class="rounded-lg bg-emerald-50/45 border border-emerald-200/80 p-3 shadow-2xs col-span-2 sm:col-span-1">
            <div class="flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 border border-emerald-200 flex items-center justify-center text-xs flex-shrink-0">
                    <i class="fas fa-temperature-half"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[11px] font-medium text-slate-500 block truncate">{{ __('Temperature') }}</span>
                    <div class="text-base font-extrabold text-emerald-700 font-mono leading-tight mt-0.5"
                         x-text="status === 'online' && temperature !== null ? (temperature + ' °C') : '--'"></div>
                    <div class="text-[10.5px] text-slate-500 mt-1 truncate"
                         x-text="status === 'online' && temperature !== null ? i18n.sensorNominal : i18n.sensorUnavailable"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Tab Navigation Strip -->
    <nav aria-label="{{ __('Router Modules') }}" class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-1.5 flex items-center gap-1 overflow-x-auto mikrotik-tabs-scroll">
        @php
            $tabs = [
                'overview'   => ['label' => 'Overview',    'icon' => 'fa-house'],
                'interfaces' => ['label' => 'Interfaces',  'icon' => 'fa-ethernet'],
                'sessions'   => ['label' => 'PPPoE',       'icon' => 'fa-users'],
                'hotspot'    => ['label' => 'Hotspot',     'icon' => 'fa-wifi'],
                'dhcp'       => ['label' => 'DHCP',        'icon' => 'fa-network-wired'],
                'firewall'   => ['label' => 'Firewall',    'icon' => 'fa-shield-halved'],
                'queues'     => ['label' => 'Queues',      'icon' => 'fa-layer-group'],
                'ip_routes'  => ['label' => 'IP / Routes', 'icon' => 'fa-route'],
                'logs'       => ['label' => 'Logs',        'icon' => 'fa-file-lines'],
                'settings'   => ['label' => 'Settings',    'icon' => 'fa-gear'],
            ];
        @endphp
        @foreach($tabs as $key => $tab)
            <button type="button"
                    @click="openPanel('{{ $key }}')"
                    :aria-pressed="panel === '{{ $key }}'"
                    :class="panel === '{{ $key }}' ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap inline-flex items-center gap-1.5 transition cursor-pointer flex-shrink-0">
                <i class="fas {{ $tab['icon'] }} text-[11px]"></i>
                <span>{{ __($tab['label']) }}</span>
            </button>
        @endforeach
    </nav>

    <!-- 4. Dynamic Tab Panel View (Interfaces, PPPoE, Hotspot, DHCP, Firewall, Queues, IP/Routes, Logs) -->
    <section x-show="panel !== 'overview' && panel !== 'settings'" x-cloak class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3.5 space-y-3" aria-live="polite">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <h2 class="text-xs font-bold text-slate-800" x-text="panelTitle()"></h2>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 font-mono" x-text="filteredRows().length"></span>
                <span x-show="panelSource" class="px-2 py-0.5 rounded text-[10px] font-semibold bg-sky-50 text-sky-700 border border-sky-200" x-text="panelSource === 'router_api' ? i18n.liveRouterApi : i18n.databaseRecords"></span>
            </div>

            <div class="flex items-center gap-2">
                <div class="relative">
                    <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-[10px]"></i>
                    <input type="text"
                           x-model="panelSearch"
                           placeholder="{{ __('Search records...') }}"
                           class="h-[34px] pl-7 pr-3 rounded-lg border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/30 focus:border-cyan-500">
                </div>
                <button type="button"
                        @click="openPanel(panel, true)"
                        :disabled="panelState === 'loading'"
                        class="h-[34px] px-3 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer disabled:opacity-50">
                    <i class="fas fa-rotate text-[10px]" :class="{ 'fa-spin': panelState === 'loading' }"></i>
                    <span>{{ __('Refresh') }}</span>
                </button>
            </div>
        </div>

        <div x-show="panelState === 'loading'" class="py-6 text-center text-xs text-slate-500">
            <i class="fas fa-spinner fa-spin text-indigo-500 mr-1.5"></i>
            <span>{{ __('Fetching live data from MikroTik RouterOS...') }}</span>
        </div>

        <div x-show="panelState === 'error'" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-700 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <i class="fas fa-circle-exclamation text-rose-600"></i>
                <span x-text="panelError || i18n.panelLoadFailed"></span>
            </div>
            <button type="button" @click="openPanel(panel, true)" class="px-2.5 py-1 rounded bg-rose-600 text-white text-[11px] font-semibold cursor-pointer">{{ __('Retry') }}</button>
        </div>

        <div x-show="panelState === 'ready' && filteredRows().length === 0" class="py-6 text-center text-xs text-slate-500">
            <i class="fas fa-inbox text-slate-300 text-lg block mb-1"></i>
            <span>{{ __('No records found for this module.') }}</span>
        </div>

        <div x-show="panelState === 'ready' && filteredRows().length > 0" class="overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="text-center w-10">#</th>
                        <template x-for="col in panelColumns()" :key="col.key">
                            <th class="text-center" :class="col.noSort ? 'no-sort' : ''" x-text="col.label"></th>
                        </template>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(row, idx) in filteredRows()" :key="idx">
                        <tr>
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap" x-text="idx + 1"></td>
                            <template x-for="col in panelColumns()" :key="col.key">
                                <td class="whitespace-nowrap"
                                    :class="col.align === 'center' ? 'text-center' : (col.align === 'right' ? 'text-right font-mono' : 'text-left')">
                                    <template x-if="col.badge">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                              :class="badgeClass(row[col.key])"
                                              x-text="row[col.key] || '—'"></span>
                                    </template>
                                    <template x-if="!col.badge">
                                        <span :class="col.mono ? 'font-mono' : ''" x-text="row[col.key] ?? '—'"></span>
                                    </template>
                                </td>
                            </template>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>

    <!-- 5. Settings Tab View -->
    <section x-show="panel === 'settings'" x-cloak class="space-y-3">
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-xs font-bold text-slate-800">{{ __('Gateway Configuration & Credentials') }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    {{ __('Manage API port, FreeRADIUS shared secret, CoA port, and gateway activation status.') }}
                </p>
            </div>
            @if(auth()->user()->hasPermission('network.configure'))
                <a href="{{ route('tenant.network.mikrotik.edit', $router->id) }}"
                   class="h-[34px] px-3.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition flex-shrink-0">
                    <i class="fas fa-pen-to-square text-[11px]"></i>
                    <span>{{ __('Edit Router Settings') }}</span>
                </a>
            @endif
        </div>

        @if(auth()->user()->hasPermission('network.configure') && !empty($radiusCliScript))
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fas fa-terminal text-cyan-600 text-xs"></i>
                        <span>{{ __('FreeRADIUS Terminal Setup Script') }}</span>
                    </span>
                    <button type="button"
                            @click="copyToClipboard(radiusScript, i18n.radiusTerminalScript)"
                            class="px-2.5 py-1 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-[11px] transition inline-flex items-center gap-1 cursor-pointer">
                        <i class="fas fa-copy text-[10px]"></i>
                        <span>{{ __('Copy') }}</span>
                    </button>
                </div>
                <div class="p-3 bg-slate-900">
                    <pre class="text-[11px] font-mono text-cyan-200 whitespace-pre-wrap leading-relaxed overflow-y-auto max-h-48 p-2.5 bg-slate-950 rounded-lg border border-slate-800" x-text="radiusScript"></pre>
                </div>
                <div class="px-4 py-2 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500 font-mono">
                    <span>{{ __('AAA Service:') }} <strong class="text-slate-700">{{ __('PPP & Hotspot') }}</strong></span>
                    <span>{{ __('CoA Listen:') }} <strong class="text-emerald-700">{{ __('Port') }} {{ $router->coa_port ?: 3799 }}</strong></span>
                </div>
            </div>
        @endif
    </section>

    <!-- 6. Overview Main Content -->
    <div x-show="panel === 'overview'" class="space-y-3">

        <!-- Middle 3-Column Row: Router Information + Traffic (Live) + Quick Actions -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">

            <!-- Left 3 Cols: Router Information -->
            <section class="lg:col-span-3 bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3.5 flex flex-col">
                <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                    <h2 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fas fa-circle-info text-slate-400"></i>
                        <span>{{ __('Router Information') }}</span>
                    </h2>
                    @if(auth()->user()->hasPermission('network.configure'))
                        <a href="{{ route('tenant.network.mikrotik.edit', $router->id) }}"
                           class="w-7 h-7 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-500 hover:text-slate-700 flex items-center justify-center transition"
                           title="{{ __('Edit Router') }}">
                            <i class="fas fa-pen text-[10px]"></i>
                        </a>
                    @endif
                </div>

                <dl class="divide-y divide-slate-100 text-xs mt-1">
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Name') }}</dt>
                        <dd class="font-semibold text-slate-900 text-right truncate">{{ $router->name }}</dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Model') }}</dt>
                        <dd class="font-semibold text-slate-900 text-right truncate" x-text="model || '—'"></dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Serial') }}</dt>
                        <dd class="font-semibold font-mono text-slate-900 text-right truncate" x-text="serialNumber || '—'"></dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('RouterOS') }}</dt>
                        <dd class="font-semibold text-slate-900 text-right truncate" x-text="rosVersion ? ('v' + rosVersion) : '—'"></dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Architecture') }}</dt>
                        <dd class="font-semibold text-slate-900 text-right truncate" x-text="archName || '—'"></dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('License') }}</dt>
                        <dd class="text-right">
                            <span x-show="licenseLevel" class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10.5px] font-bold" x-text="licenseLevel"></span>
                            <span x-show="!licenseLevel" class="font-semibold text-slate-400">—</span>
                        </dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Board Name') }}</dt>
                        <dd class="font-semibold font-mono text-slate-900 text-right truncate" x-text="boardName || model || '—'"></dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Identity') }}</dt>
                        <dd class="font-semibold text-slate-900 text-right truncate" x-text="identity || '{{ $router->name }}'"></dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Management IP') }}</dt>
                        <dd class="font-semibold font-mono text-slate-900 text-right truncate">{{ $router->ip_address }}</dd>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Connection') }}</dt>
                        <dd class="font-semibold text-slate-900 text-right truncate">{{ __($router->connection_badge['label']) }}</dd>
                    </div>
                </dl>
            </section>

            <!-- Center 6 Cols: Traffic (Live) -->
            <section class="lg:col-span-6 bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3.5 flex flex-col justify-between">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-chart-column text-slate-500 text-xs"></i>
                        <h2 class="text-xs font-bold text-slate-800">{{ __('Traffic (Live)') }}</h2>
                        <span x-show="trafficInterface" class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[10px]" x-text="trafficInterface"></span>
                    </div>

                    <div class="flex items-center gap-2">
                        <select x-model="trafficInterface"
                                @change="pollTelemetry(false)"
                                aria-label="{{ __('Select Interface') }}"
                                class="h-[30px] px-2.5 rounded-lg border border-slate-200 bg-white text-[11px] font-semibold text-slate-700 focus:outline-none focus:border-indigo-500">
                            <template x-if="trafficInterfaces.length === 0">
                                <option value="">{{ __('Auto Interface') }}</option>
                            </template>
                            <template x-for="iface in trafficInterfaces" :key="iface">
                                <option :value="iface" x-text="iface"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <!-- Legend -->
                <div class="flex items-center justify-end gap-4 py-2 text-[11px] font-semibold text-slate-600">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                        <span>{{ __('Download') }}:</span>
                        <span class="font-mono text-slate-900" x-text="latestRxLabel()"></span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span>{{ __('Upload') }}:</span>
                        <span class="font-mono text-slate-900" x-text="latestTxLabel()"></span>
                    </div>
                </div>

                <!-- Live SVG Area Chart -->
                <div class="relative w-full h-52 bg-slate-50/40 rounded-lg border border-slate-100 p-2">
                    <template x-if="trafficSeries.length < 2">
                        <div class="h-full flex flex-col items-center justify-center text-center text-xs text-slate-400 px-4">
                            <i class="fas fa-chart-area text-2xl text-slate-300 mb-2"></i>
                            <span x-text="status === 'online' ? i18n.collectingTraffic : i18n.trafficUnavailable"></span>
                        </div>
                    </template>

                    <template x-if="trafficSeries.length >= 2">
                        <svg viewBox="0 0 600 190" class="w-full h-full overflow-visible" preserveAspectRatio="none">
                            <defs>
                                <linearGradient id="rxAreaGrad" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.22"/>
                                    <stop offset="100%" stop-color="#3b82f6" stop-opacity="0.01"/>
                                </linearGradient>
                                <linearGradient id="txAreaGrad" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#10b981" stop-opacity="0.25"/>
                                    <stop offset="100%" stop-color="#10b981" stop-opacity="0.02"/>
                                </linearGradient>
                            </defs>

                            <!-- Horizontal Grid Lines & Y-Axis Labels -->
                            <template x-for="tick in chartTicks()" :key="tick.y">
                                <g>
                                    <line x1="52" :y1="tick.y" x2="590" :y2="tick.y" stroke="#e2e8f0" stroke-width="1"/>
                                    <text x="46" :y="tick.y + 3" text-anchor="end" font-size="9.5" fill="#64748b" x-text="tick.label"></text>
                                </g>
                            </template>

                            <!-- Download Area + Line -->
                            <path :d="areaPath('rx')" fill="url(#rxAreaGrad)"/>
                            <path :d="linePath('rx')" fill="none" stroke="#2563eb" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>

                            <!-- Upload Area + Line -->
                            <path :d="areaPath('tx')" fill="url(#txAreaGrad)"/>
                            <path :d="linePath('tx')" fill="none" stroke="#10b981" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>

                            <!-- X-Axis Time Labels -->
                            <template x-for="lbl in xAxisLabels()" :key="lbl.x">
                                <text :x="lbl.x" y="183" text-anchor="middle" font-size="9.5" fill="#64748b" x-text="lbl.label"></text>
                            </template>
                        </svg>
                    </template>
                </div>

                <div class="pt-2 flex items-center justify-between text-[10.5px] text-slate-400">
                    <span>{{ __('Sampled:') }} <strong class="text-slate-600 font-mono" x-text="lastSyncAt"></strong></span>
                    <span x-show="lastError && status !== 'online'" class="text-rose-600 font-mono truncate max-w-[65%]" x-text="lastError"></span>
                </div>
            </section>

            <!-- Right 3 Cols: Quick Actions -->
            <section class="lg:col-span-3 bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3.5 flex flex-col">
                <div class="pb-2.5 border-b border-slate-100">
                    <h2 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fas fa-bolt text-slate-500"></i>
                        <span>{{ __('Quick Actions') }}</span>
                    </h2>
                </div>

                <div class="grid grid-cols-2 gap-2.5 mt-3 flex-1">
                    <button type="button"
                            @click="syncAll(true)"
                            :disabled="isPolling || status === 'disabled'"
                            class="rounded-lg bg-sky-50/80 hover:bg-sky-100/90 border border-sky-100 p-3 flex flex-col items-center justify-center gap-1.5 text-center transition cursor-pointer disabled:opacity-50">
                        <i class="fas fa-rotate text-sky-600 text-base" :class="{ 'fa-spin': isPolling }"></i>
                        <span class="text-[11.5px] font-semibold text-slate-800">{{ __('Sync Config') }}</span>
                    </button>

                    @if(auth()->user()->hasPermission('network.configure'))
                        <button type="button"
                                @click="triggerBackup()"
                                :disabled="isBackingUp || status === 'disabled'"
                                class="rounded-lg bg-indigo-50/80 hover:bg-indigo-100/90 border border-indigo-100 p-3 flex flex-col items-center justify-center gap-1.5 text-center transition cursor-pointer disabled:opacity-50">
                            <i class="fas fa-cloud-arrow-up text-indigo-600 text-base"></i>
                            <span class="text-[11.5px] font-semibold text-slate-800" x-text="isBackingUp ? i18n.backingUp : i18n.backup"></span>
                        </button>

                        <button type="button"
                                @click="showRestoreModal = true"
                                class="rounded-lg bg-amber-50/80 hover:bg-amber-100/90 border border-amber-100 p-3 flex flex-col items-center justify-center gap-1.5 text-center transition cursor-pointer">
                            <i class="fas fa-upload text-amber-600 text-base"></i>
                            <span class="text-[11.5px] font-semibold text-slate-800">{{ __('Restore') }}</span>
                        </button>

                        <a href="{{ route('tenant.network.mikrotik.export-config', $router->id) }}"
                           class="rounded-lg bg-emerald-50/80 hover:bg-emerald-100/90 border border-emerald-100 p-3 flex flex-col items-center justify-center gap-1.5 text-center transition">
                            <i class="fas fa-file-export text-emerald-600 text-base"></i>
                            <span class="text-[11.5px] font-semibold text-slate-800">{{ __('Export Config') }}</span>
                        </a>
                    @else
                        <button type="button"
                                @click="openPanel('interfaces')"
                                class="rounded-lg bg-indigo-50/80 hover:bg-indigo-100/90 border border-indigo-100 p-3 flex flex-col items-center justify-center gap-1.5 text-center transition cursor-pointer">
                            <i class="fas fa-ethernet text-indigo-600 text-base"></i>
                            <span class="text-[11.5px] font-semibold text-slate-800">{{ __('Interfaces') }}</span>
                        </button>

                        <button type="button"
                                @click="openPanel('ip_routes')"
                                class="rounded-lg bg-amber-50/80 hover:bg-amber-100/90 border border-amber-100 p-3 flex flex-col items-center justify-center gap-1.5 text-center transition cursor-pointer">
                            <i class="fas fa-route text-amber-600 text-base"></i>
                            <span class="text-[11.5px] font-semibold text-slate-800">{{ __('IP / Routes') }}</span>
                        </button>

                        <button type="button"
                                @click="openPanel('logs')"
                                class="rounded-lg bg-emerald-50/80 hover:bg-emerald-100/90 border border-emerald-100 p-3 flex flex-col items-center justify-center gap-1.5 text-center transition cursor-pointer">
                            <i class="fas fa-file-lines text-emerald-600 text-base"></i>
                            <span class="text-[11.5px] font-semibold text-slate-800">{{ __('Logs') }}</span>
                        </button>
                    @endif

                    <button type="button"
                            @click="openPanel('sessions')"
                            class="rounded-lg bg-blue-50/80 hover:bg-blue-100/90 border border-blue-100 p-3 flex flex-col items-center justify-center gap-1.5 text-center transition cursor-pointer">
                        <i class="fas fa-users text-blue-600 text-base"></i>
                        <span class="text-[11.5px] font-semibold text-slate-800">{{ __('Users (PPPoE)') }}</span>
                    </button>

                    <button type="button"
                            @click="openPanel('queues')"
                            class="rounded-lg bg-purple-50/80 hover:bg-purple-100/90 border border-purple-100 p-3 flex flex-col items-center justify-center gap-1.5 text-center transition cursor-pointer">
                        <i class="fas fa-layer-group text-purple-600 text-base"></i>
                        <span class="text-[11.5px] font-semibold text-slate-800">{{ __('Queues') }}</span>
                    </button>
                </div>
            </section>
        </div>

        <!-- 7. Secondary 6-Card Operational Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2.5">
            <!-- Interfaces -->
            <button type="button" @click="openPanel('interfaces')" class="text-left rounded-lg bg-white border border-slate-200/90 p-3 shadow-2xs hover:border-sky-300 transition cursor-pointer">
                <div class="flex items-start gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-ethernet"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="text-[11px] font-medium text-slate-500 block truncate">{{ __('Interfaces') }}</span>
                        <div class="text-base font-extrabold text-slate-900 font-mono leading-tight mt-0.5"
                             x-text="counts.interfaces_total !== null ? counts.interfaces_total : '--'"></div>
                        <div class="text-[10.5px] mt-1 truncate">
                            <span class="text-emerald-600 font-semibold" x-text="(counts.interfaces_up ?? 0) + ' ' + i18n.up"></span>
                            <span class="text-slate-300 mx-0.5">/</span>
                            <span class="text-rose-500 font-semibold" x-text="(counts.interfaces_down ?? 0) + ' ' + i18n.down"></span>
                        </div>
                    </div>
                </div>
            </button>

            <!-- PPPoE Users -->
            <button type="button" @click="openPanel('sessions')" class="text-left rounded-lg bg-white border border-slate-200/90 p-3 shadow-2xs hover:border-blue-300 transition cursor-pointer">
                <div class="flex items-start gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="text-[11px] font-medium text-slate-500 block truncate">{{ __('PPPoE Users') }}</span>
                        <div class="text-base font-extrabold text-slate-900 font-mono leading-tight mt-0.5"
                             x-text="formatNumber(counts.pppoe_total)"></div>
                        <div class="text-[10.5px] text-emerald-600 font-semibold mt-1 flex items-center gap-1 truncate">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span x-text="formatNumber(counts.pppoe_online) + ' ' + i18n.online"></span>
                        </div>
                    </div>
                </div>
            </button>

            <!-- Hotspot Users -->
            <button type="button" @click="openPanel('hotspot')" class="text-left rounded-lg bg-white border border-slate-200/90 p-3 shadow-2xs hover:border-purple-300 transition cursor-pointer">
                <div class="flex items-start gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-wifi"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="text-[11px] font-medium text-slate-500 block truncate">{{ __('Hotspot Users') }}</span>
                        <div class="text-base font-extrabold text-slate-900 font-mono leading-tight mt-0.5"
                             x-text="formatNumber(counts.hotspot_total)"></div>
                        <div class="text-[10.5px] text-emerald-600 font-semibold mt-1 flex items-center gap-1 truncate">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span x-text="formatNumber(counts.hotspot_online) + ' ' + i18n.online"></span>
                        </div>
                    </div>
                </div>
            </button>

            <!-- Queues -->
            <button type="button" @click="openPanel('queues')" class="text-left rounded-lg bg-white border border-slate-200/90 p-3 shadow-2xs hover:border-indigo-300 transition cursor-pointer">
                <div class="flex items-start gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="text-[11px] font-medium text-slate-500 block truncate">{{ __('Queues') }}</span>
                        <div class="text-base font-extrabold text-slate-900 font-mono leading-tight mt-0.5"
                             x-text="counts.queues_active !== null ? formatNumber(counts.queues_active) : '--'"></div>
                        <div class="text-[10.5px] text-slate-500 font-medium mt-1 truncate">{{ __('Active') }}</div>
                    </div>
                </div>
            </button>

            <!-- IP Addresses -->
            <button type="button" @click="openPanel('ip_routes')" class="text-left rounded-lg bg-white border border-slate-200/90 p-3 shadow-2xs hover:border-sky-300 transition cursor-pointer">
                <div class="flex items-start gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center text-xs font-extrabold flex-shrink-0">
                        IP
                    </div>
                    <div class="min-w-0">
                        <span class="text-[11px] font-medium text-slate-500 block truncate">{{ __('IP Addresses') }}</span>
                        <div class="text-base font-extrabold text-slate-900 font-mono leading-tight mt-0.5"
                             x-text="counts.ip_total !== null ? formatNumber(counts.ip_total) : '--'"></div>
                        <div class="text-[10.5px] text-slate-500 mt-1 truncate"
                             x-text="'IPv4: ' + (counts.ipv4_count ?? '--') + '  IPv6: ' + (counts.ipv6_count ?? '--')"></div>
                    </div>
                </div>
            </button>

            <!-- Routes -->
            <button type="button" @click="openPanel('ip_routes')" class="text-left rounded-lg bg-white border border-slate-200/90 p-3 shadow-2xs hover:border-indigo-300 transition cursor-pointer">
                <div class="flex items-start gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fas fa-right-left"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="text-[11px] font-medium text-slate-500 block truncate">{{ __('Routes') }}</span>
                        <div class="text-base font-extrabold text-slate-900 font-mono leading-tight mt-0.5"
                             x-text="formatNumber(counts.routes_total)"></div>
                        <div class="text-[10.5px] text-slate-500 mt-1 truncate"
                             x-text="'Static: ' + (counts.routes_static ?? 0) + '  Dynamic: ' + (counts.routes_dynamic ?? 0)"></div>
                    </div>
                </div>
            </button>
        </div>

        <!-- 8. Bottom Row: Resource Usage + Recent Log -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">

            <!-- Resource Usage (Hardware Telemetry) -->
            <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3.5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                        <h2 class="text-xs font-bold text-slate-800">{{ __('Resource Usage') }}</h2>
                        <span class="text-[10.5px] font-medium text-slate-400">{{ __('Hardware Telemetry') }}</span>
                    </div>

                    <!-- Pure RADIUS AAA mode info if no API CPU telemetry -->
                    <template x-if="status === 'online' && cpuLoad === null">
                        <div class="mt-3 p-3 rounded-lg bg-emerald-50/60 border border-emerald-200/80 text-xs space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-emerald-800 flex items-center gap-1.5">
                                    <i class="fas fa-shield-halved text-emerald-600"></i>
                                    <span>{{ __('FreeRADIUS AAA Gateway Active') }}</span>
                                </span>
                                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">AAA</span>
                            </div>
                            <div class="grid grid-cols-3 gap-2 text-[11px] font-mono text-slate-700">
                                <div class="bg-white rounded p-1.5 border border-emerald-100">{{ __('Auth') }}: <strong>1812</strong></div>
                                <div class="bg-white rounded p-1.5 border border-emerald-100">{{ __('Acct') }}: <strong>1813</strong></div>
                                <div class="bg-white rounded p-1.5 border border-emerald-100">{{ __('CoA') }}: <strong>{{ $router->coa_port ?: 3799 }}</strong></div>
                            </div>
                        </div>
                    </template>

                    <!-- Resource Progress Rows -->
                    <div class="mt-3 space-y-3.5 text-xs">
                        <div class="grid grid-cols-12 items-center gap-2">
                            <span class="col-span-3 font-medium text-slate-600 truncate" title="{{ __('CPU Utilization') }}">{{ __('CPU') }}</span>
                            <div class="col-span-5 bg-slate-100 rounded-full h-2.5 overflow-hidden">
                                <div class="h-2.5 rounded-full bg-gradient-to-r from-blue-500 to-sky-400 transition-all duration-500"
                                     :style="'width: ' + (status === 'online' && cpuLoad !== null ? cpuLoad : 0) + '%'"></div>
                            </div>
                            <span class="col-span-4 text-right font-bold font-mono text-slate-800 truncate"
                                  x-text="status === 'online' && cpuLoad !== null ? (cpuLoad + '%') : '--'"></span>
                        </div>

                        <div class="grid grid-cols-12 items-center gap-2">
                            <span class="col-span-3 font-medium text-slate-600 truncate">{{ __('Memory') }}</span>
                            <div class="col-span-5 bg-slate-100 rounded-full h-2.5 overflow-hidden">
                                <div class="h-2.5 rounded-full bg-gradient-to-r from-indigo-500 to-purple-500 transition-all duration-500"
                                     :style="'width: ' + (status === 'online' ? calcUsedMemPercent() : 0) + '%'"></div>
                            </div>
                            <span class="col-span-4 text-right font-bold font-mono text-slate-800 truncate"
                                  x-text="status === 'online' && totalMemory > 0 ? (calcUsedMemPercent() + '% (' + formatBytes(totalMemory - freeMemory) + ' / ' + formatBytes(totalMemory) + ')') : '--'"></span>
                        </div>

                        <div class="grid grid-cols-12 items-center gap-2">
                            <span class="col-span-3 font-medium text-slate-600 truncate">{{ __('Disk') }}</span>
                            <div class="col-span-5 bg-slate-100 rounded-full h-2.5 overflow-hidden">
                                <div class="h-2.5 rounded-full bg-gradient-to-r from-emerald-500 to-green-400 transition-all duration-500"
                                     :style="'width: ' + (status === 'online' ? calcUsedHddPercent() : 0) + '%'"></div>
                            </div>
                            <span class="col-span-4 text-right font-bold font-mono text-slate-800 truncate"
                                  x-text="status === 'online' && totalHdd > 0 ? (calcUsedHddPercent() + '% (' + formatBytes(totalHdd - freeHdd) + ' / ' + formatBytes(totalHdd) + ')') : '--'"></span>
                        </div>
                    </div>
                    <span class="sr-only">{{ __('CPU Utilization') }}</span>
                </div>
            </section>

            <!-- Recent Log -->
            <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3.5">
                <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                    <h2 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fas fa-file-lines text-slate-500"></i>
                        <span>{{ __('Recent Log') }}</span>
                    </h2>
                    <button type="button"
                            @click="openPanel('logs')"
                            class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 cursor-pointer">
                        {{ __('View All') }}
                    </button>
                </div>

                <div class="mt-2.5 overflow-x-auto">
                    <table class="saas-table">
                        <thead>
                            <tr>
                                <th class="text-center">{{ __('Time') }}</th>
                                <th class="text-center no-sort">{{ __('Level') }}</th>
                                <th class="text-center">{{ __('Message') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-if="recentLogs.length === 0">
                                <tr>
                                    <td colspan="3" class="text-center text-slate-400 py-4">{{ __('No recent router logs recorded.') }}</td>
                                </tr>
                            </template>
                            <template x-for="(log, i) in recentLogs" :key="i">
                                <tr>
                                    <td class="text-center font-mono text-slate-600 whitespace-nowrap" x-text="log.time"></td>
                                    <td class="text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold"
                                              :class="logLevelBadge(log.level)"
                                              x-text="log.level"></span>
                                    </td>
                                    <td class="text-left text-slate-800 whitespace-nowrap" x-text="log.message"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <!-- 9. Light Natural Modal: Allowlisted Diagnostic Terminal -->
    <div x-show="showTerminalModal"
         x-cloak
         @keydown.escape.window="showTerminalModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-[1px] p-4"
         role="dialog"
         aria-modal="true"
         aria-label="{{ __('RouterOS Diagnostic Terminal') }}">
        <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-2xl overflow-hidden" @click.outside="showTerminalModal = false">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fas fa-terminal text-indigo-600 text-xs"></i>
                    <h3 class="text-xs font-bold text-slate-900">{{ __('RouterOS Diagnostic Terminal (Allowlisted)') }}</h3>
                </div>
                <button type="button" @click="showTerminalModal = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="p-4 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                    <div class="sm:col-span-7">
                        <label class="block text-[10.5px] font-semibold text-slate-600 mb-1">{{ __('Allowed Diagnostic Command') }}</label>
                        <select x-model="terminalSelected"
                                class="w-full h-[34px] px-2.5 rounded-lg border border-slate-200 text-xs font-mono text-slate-800 focus:outline-none focus:border-cyan-500">
                            @foreach($terminalAllowlist as $cmd => $desc)
                                <option value="{{ $cmd }}">{{ $cmd }} — {{ __($desc) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3" x-show="terminalSelected === '/ping'">
                        <label class="block text-[10.5px] font-semibold text-slate-600 mb-1">{{ __('Target IP') }}</label>
                        <input type="text"
                               x-model="terminalPingIp"
                               placeholder="8.8.8.8"
                               class="w-full h-[34px] px-2.5 rounded-lg border border-slate-200 text-xs font-mono focus:outline-none focus:border-cyan-500">
                    </div>
                    <div class="flex items-end" :class="terminalSelected === '/ping' ? 'sm:col-span-2' : 'sm:col-span-5'">
                        <button type="button"
                                @click="runTerminalCommand()"
                                :disabled="terminalRunning"
                                class="w-full h-[34px] px-3 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition cursor-pointer disabled:opacity-50">
                            <i class="fas fa-play text-[10px]" :class="{ 'fa-spin fa-spinner': terminalRunning }"></i>
                            <span x-text="terminalRunning ? i18n.running : i18n.runCommand"></span>
                        </button>
                    </div>
                </div>

                <div class="rounded-lg bg-slate-950 border border-slate-800 p-3 max-h-72 overflow-y-auto">
                    <pre class="text-[11px] font-mono text-emerald-300 whitespace-pre-wrap leading-relaxed" x-text="terminalOutput || i18n.terminalReadyHint"></pre>
                </div>
            </div>

            <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-[11px] text-slate-500">
                <span>{{ __('Read-only allowlisted commands are logged in Network Audit Log.') }}</span>
                <button type="button" @click="showTerminalModal = false" class="px-3 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-100 cursor-pointer">{{ __('Close') }}</button>
            </div>
        </div>
    </div>

    <!-- 10. Light Natural Modal: Restore / Configuration Guide -->
    <div x-show="showRestoreModal"
         x-cloak
         @keydown.escape.window="showRestoreModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-[1px] p-4"
         role="dialog"
         aria-modal="true"
         aria-label="{{ __('Backup & Restore Guide') }}">
        <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-lg overflow-hidden" @click.outside="showRestoreModal = false">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fas fa-upload text-amber-600 text-xs"></i>
                    <h3 class="text-xs font-bold text-slate-900">{{ __('Router Backup & Restore') }}</h3>
                </div>
                <button type="button" @click="showRestoreModal = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="p-4 space-y-3 text-xs text-slate-600 leading-relaxed">
                <p>{{ __('For safety, full binary router restore requires explicit confirmation directly on the MikroTik Winbox/CLI console to prevent accidental network lockout.') }}</p>
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 font-mono text-[11px] text-slate-800">
                    /system backup load name=somitysoft-backup.backup
                </div>
                <div class="flex items-center gap-2 pt-1">
                    @if(auth()->user()->hasPermission('network.configure'))
                        <button type="button" @click="triggerBackup(); showRestoreModal = false" class="h-[34px] px-3 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                            <i class="fas fa-cloud-arrow-up text-[11px]"></i>
                            <span>{{ __('Create Backup Now') }}</span>
                        </button>
                        <a href="{{ route('tenant.network.mikrotik.export-config', $router->id) }}" class="h-[34px] px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold inline-flex items-center gap-1.5">
                            <i class="fas fa-file-export text-[11px]"></i>
                            <span>{{ __('Download .rsc Export') }}</span>
                        </a>
                    @endif
                </div>
            </div>

            <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex justify-end">
                <button type="button" @click="showRestoreModal = false" class="px-3 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-100 cursor-pointer">{{ __('Close') }}</button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function mikrotikShowManager() {
    return {
        status: '{{ !$router->is_active ? "disabled" : ($router->status ?: "pending") }}',
        cpuLoad: {{ $router->status === 'online' && $router->cpu_load !== null ? (int) $router->cpu_load : 'null' }},
        freeMemory: {{ $router->status === 'online' && $router->free_memory ? (int) $router->free_memory : 0 }},
        totalMemory: {{ $router->status === 'online' && $router->total_memory ? (int) $router->total_memory : 0 }},
        rosVersion: @js($router->ros_version ?: ''),
        model: @js($router->model ?: ''),
        boardName: @js($router->model ?: ''),
        serialNumber: null,
        licenseLevel: null,
        identity: @js($router->name),
        temperature: null,
        cpuCount: 1,
        archName: null,
        freeHdd: 0,
        totalHdd: 0,
        latency: 0,
        uptimeStr: @js($router->status === 'online' ? ($router->uptime ?: '') : ''),
        lastSyncAt: @js($router->last_sync_at ? $router->last_sync_at->diffForHumans() : __('Never synced')),
        lastError: @js($router->last_error ?: ''),
        isPolling: false,
        isBackingUp: false,
        autoRefresh: {{ $router->is_active && $router->connection_type !== 'radius' ? 'true' : 'false' }},
        pollInterval: null,
        moreMenuOpen: false,
        showTerminalModal: false,
        showRestoreModal: false,
        terminalSelected: @js(array_key_first($terminalAllowlist) ?: '/system/resource/print'),
        terminalPingIp: '',
        terminalRunning: false,
        terminalOutput: '',
        radiusScript: @js(auth()->user()->hasPermission('network.configure') ? $radiusCliScript : ''),

        panel: 'overview',
        panelState: 'ready',
        panelSource: '',
        panelError: '',
        panelSearch: '',
        rows: [],
        panelRequest: 0,

        counts: {
            interfaces_total: null,
            interfaces_up: null,
            interfaces_down: null,
            pppoe_total: {{ (int) ($dbCounts['pppoe_total'] ?? 0) }},
            pppoe_online: {{ (int) ($dbCounts['pppoe_online'] ?? 0) }},
            hotspot_total: {{ (int) ($dbCounts['hotspot_total'] ?? 0) }},
            hotspot_online: {{ (int) ($dbCounts['hotspot_online'] ?? 0) }},
            queues_active: null,
            ip_total: {{ (int) ($dbCounts['ip_pools'] ?? 0) }},
            ipv4_count: {{ (int) ($dbCounts['ip_pools'] ?? 0) }},
            ipv6_count: 0,
            routes_total: {{ (int) ($dbCounts['routes_static'] ?? 0) }},
            routes_static: {{ (int) ($dbCounts['routes_static'] ?? 0) }},
            routes_dynamic: 0,
        },

        trafficInterface: '',
        trafficInterfaces: [],
        trafficSeries: [],
        recentLogs: @json($recentLogs),
        toast: { show: false, message: '', type: 'success' },

        i18n: {
            online: @js(__('Online')),
            offline: @js(__('Offline')),
            disabled: @js(__('Disabled')),
            pending: @js(__('Pending')),
            syncNow: @js(__('Sync Now')),
            syncing: @js(__('Syncing...')),
            backup: @js(__('Backup')),
            backingUp: @js(__('Backing up...')),
            up: @js(__('Up')),
            down: @js(__('Down')),
            pauseLiveStream: @js(__('Pause Live Stream')),
            resumeLiveStream: @js(__('Resume Live Stream')),
            liveMonitoringStarted: @js(__('Real-time live monitoring started.')),
            liveStreamPausedToast: @js(__('Real-time live stream paused.')),
            sensorNominal: @js(__('Within normal operating range')),
            sensorUnavailable: @js(__('Sensor telemetry unavailable')),
            collectingTraffic: @js(__('Sampling live interface traffic...')),
            trafficUnavailable: @js(__('Live traffic graph requires active RouterOS API telemetry.')),
            liveRouterApi: @js(__('Live RouterOS API')),
            databaseRecords: @js(__('Database Audit Log')),
            panelLoadFailed: @js(__('Unable to load router module data.')),
            radiusTerminalScript: @js(__('FreeRADIUS Terminal Script')),
            copiedToClipboard: @js(__('copied to clipboard!')),
            copyFailed: @js(__('Could not copy to clipboard.')),
            telemetrySynced: @js(__('Live telemetry synchronized successfully!')),
            routerUnreachableApi: @js(__('Router unreachable via API.')),
            routerProbeFailed: @js(__('Router probe failed.')),
            networkCommError: @js(__('Network communication error with server.')),
            runCommand: @js(__('Run')),
            running: @js(__('Running...')),
            terminalReadyHint: @js(__('Select a read-only RouterOS diagnostic command above and click Run.')),
            rebootConfirmTitle: @js(__('Reboot MikroTik Router?')),
            rebootConfirmPrefix: @js(__('Are you sure you want to reboot router')),
            rebootConfirmWarning: @js(__('All active subscriber sessions (PPP & Hotspot) will momentarily disconnect.')),
            rebootConfirmBtn: @js(__('Yes, Reboot Gateway')),
            shutdownConfirmTitle: @js(__('Shutdown MikroTik Router?')),
            shutdownConfirmWarning: @js(__('The router will power off and become unreachable until physically powered back on.')),
            shutdownConfirmBtn: @js(__('Yes, Shutdown Router')),
            cancelBtn: @js(__('Cancel')),
            sendingRebootTitle: @js(__('Sending Reboot Signal...')),
            sendingShutdownTitle: @js(__('Sending Shutdown Signal...')),
            rebootInitiatedTitle: @js(__('Reboot Initiated!')),
            shutdownInitiatedTitle: @js(__('Shutdown Initiated!')),
            rebootFailedTitle: @js(__('Reboot Failed')),
            shutdownFailedTitle: @js(__('Shutdown Failed')),
        },

        init: function() {
            if (this.status !== 'disabled') {
                this.fetchOverviewSnapshot();
                if (this.autoRefresh) {
                    this.pollTelemetry(false);
                    this.startStream();
                }
            }
        },

        formatStatusLabel: function(st) {
            if (st === 'online') return this.i18n.online;
            if (st === 'disabled') return this.i18n.disabled;
            if (st === 'pending') return this.i18n.pending;
            return this.i18n.offline;
        },

        formatNumber: function(val) {
            if (val === null || val === undefined) return '--';
            return Number(val).toLocaleString();
        },

        formatCompactUptime: function(raw) {
            if (!raw || raw === 'Live' || raw === 'null') return this.i18n.online;
            var str = String(raw).trim();
            var w = (str.match(/(\d+)\s*w/i) || [])[1];
            var d = (str.match(/(\d+)\s*d/i) || [])[1];
            var h = (str.match(/(\d+)\s*h/i) || [])[1];
            var m = (str.match(/(\d+)\s*m(?!s)/i) || [])[1];
            var days = (w ? parseInt(w, 10) * 7 : 0) + (d ? parseInt(d, 10) : 0);
            var parts = [];
            if (days > 0) parts.push(days + 'd');
            if (h) parts.push(String(h).padStart(2, '0') + 'h');
            if (m) parts.push(String(m).padStart(2, '0') + 'm');
            return parts.length > 0 ? parts.join(' ') : str;
        },

        calcUsedMemPercent: function() {
            if (this.totalMemory > 0 && this.freeMemory >= 0) {
                var used = this.totalMemory - this.freeMemory;
                return Math.min(100, Math.max(0, Math.round((used / this.totalMemory) * 100)));
            }
            return 0;
        },

        calcUsedHddPercent: function() {
            if (this.totalHdd > 0 && this.freeHdd >= 0) {
                var used = this.totalHdd - this.freeHdd;
                return Math.min(100, Math.max(0, Math.round((used / this.totalHdd) * 100)));
            }
            return 0;
        },

        formatBytes: function(bytes) {
            if (!bytes || bytes <= 0) return '0 MB';
            var k = 1024;
            var sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
            var i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        },

        formatBps: function(bps) {
            var num = Number(bps || 0);
            if (num >= 1000000000) return (num / 1000000000).toFixed(2) + ' Gbps';
            if (num >= 1000000) return (num / 1000000).toFixed(1) + ' Mbps';
            if (num >= 1000) return (num / 1000).toFixed(1) + ' Kbps';
            return num + ' bps';
        },

        latestRxLabel: function() {
            if (!this.trafficSeries.length) return '--';
            return this.formatBps(this.trafficSeries[this.trafficSeries.length - 1].rx);
        },

        latestTxLabel: function() {
            if (!this.trafficSeries.length) return '--';
            return this.formatBps(this.trafficSeries[this.trafficSeries.length - 1].tx);
        },

        pushTrafficPoint: function(rx, tx, timestamp) {
            this.trafficSeries.push({
                rx: Math.max(0, Number(rx || 0)),
                tx: Math.max(0, Number(tx || 0)),
                t: timestamp || new Date().toTimeString().slice(0, 8),
            });
            if (this.trafficSeries.length > 24) {
                this.trafficSeries.shift();
            }
        },

        chartMaxBps: function() {
            var maxVal = 100000;
            this.trafficSeries.forEach(function(pt) {
                if (pt.rx > maxVal) maxVal = pt.rx;
                if (pt.tx > maxVal) maxVal = pt.tx;
            });
            return maxVal * 1.15;
        },

        chartTicks: function() {
            var max = this.chartMaxBps();
            var self = this;
            return [0, 0.25, 0.5, 0.75, 1].map(function(ratio) {
                var y = 165 - (ratio * 145);
                return { y: Math.round(y), label: self.formatBps(Math.round(max * ratio)) };
            });
        },

        xAxisLabels: function() {
            var len = this.trafficSeries.length;
            if (len < 2) return [];
            var indices = [0, Math.floor((len - 1) / 2), len - 1];
            var self = this;
            return indices.map(function(idx) {
                var x = 55 + (idx / Math.max(1, len - 1)) * 530;
                return { x: Math.round(x), label: self.trafficSeries[idx].t.slice(0, 5) };
            });
        },

        linePath: function(key) {
            var pts = this.trafficSeries;
            if (pts.length < 2) return '';
            var max = this.chartMaxBps();
            var coords = pts.map(function(pt, idx) {
                var x = 55 + (idx / (pts.length - 1)) * 530;
                var y = 165 - (Math.min(pt[key], max) / max) * 145;
                return [x.toFixed(1), y.toFixed(1)];
            });
            return 'M ' + coords.map(function(c) { return c[0] + ' ' + c[1]; }).join(' L ');
        },

        areaPath: function(key) {
            var line = this.linePath(key);
            if (!line) return '';
            return line + ' L 585 165 L 55 165 Z';
        },

        startStream: function() {
            var self = this;
            if (self.pollInterval) clearInterval(self.pollInterval);
            self.pollInterval = setInterval(function() {
                if (self.autoRefresh && self.status !== 'disabled') {
                    self.pollTelemetry(false);
                }
            }, 5000);
        },

        toggleLiveStream: function() {
            this.autoRefresh = !this.autoRefresh;
            if (this.autoRefresh) {
                this.showToast(this.i18n.liveMonitoringStarted, 'success');
                this.pollTelemetry(false);
                this.startStream();
            } else {
                if (this.pollInterval) clearInterval(this.pollInterval);
                this.showToast(this.i18n.liveStreamPausedToast, 'info');
            }
        },

        syncAll: async function(manual) {
            await this.pollTelemetry(manual);
            await this.fetchOverviewSnapshot();
        },

        fetchOverviewSnapshot: async function() {
            try {
                var url = @js(route('tenant.network.mikrotik.panel', ['router' => $router->id, 'panel' => 'overview']));
                if (this.trafficInterface) {
                    url += '?interface=' + encodeURIComponent(this.trafficInterface);
                }
                var response = await fetch(url, { headers: { Accept: 'application/json' } });
                var data = await response.json();
                if (data.success) {
                    if (data.counts) {
                        this.counts = Object.assign({}, this.counts, data.counts);
                    }
                    if (data.traffic) {
                        if (Array.isArray(data.traffic.interfaces) && data.traffic.interfaces.length > 0) {
                            this.trafficInterfaces = data.traffic.interfaces;
                        }
                        if (!this.trafficInterface && data.traffic.interface) {
                            this.trafficInterface = data.traffic.interface;
                        }
                        if (data.traffic.interface) {
                            this.pushTrafficPoint(data.traffic.rx_bps, data.traffic.tx_bps, data.traffic.timestamp);
                        }
                    }
                    if (Array.isArray(data.logs)) {
                        this.recentLogs = data.logs;
                    }
                } else if (Array.isArray(data.logs) && data.logs.length > 0) {
                    this.recentLogs = data.logs;
                }
            } catch (e) {
                console.error('Overview snapshot error:', e);
            }
        },

        pollTelemetry: async function(manual) {
            if (this.isPolling) return;
            this.isPolling = true;
            try {
                var url = @js(route('tenant.network.mikrotik.telemetry', $router->id));
                if (this.trafficInterface) {
                    url += '?traffic_interface=' + encodeURIComponent(this.trafficInterface);
                }
                var response = await fetch(url, { headers: { Accept: 'application/json' } });
                var data = await response.json();
                if (data.success) {
                    this.status = 'online';
                    if (data.cpu_load !== null && data.cpu_load !== undefined) this.cpuLoad = data.cpu_load;
                    if (data.free_memory !== null && data.free_memory !== undefined) this.freeMemory = data.free_memory;
                    if (data.total_memory !== null && data.total_memory !== undefined) this.totalMemory = data.total_memory;
                    if (data.ros_version) this.rosVersion = data.ros_version;
                    if (data.model) this.model = data.model;
                    if (data.board_name) this.boardName = data.board_name;
                    if (data.serial_number) this.serialNumber = data.serial_number;
                    if (data.license_level) this.licenseLevel = data.license_level;
                    if (data.identity) this.identity = data.identity;
                    if (data.temperature !== null && data.temperature !== undefined) this.temperature = data.temperature;
                    if (data.cpu_count) this.cpuCount = data.cpu_count;
                    if (data.architecture) this.archName = data.architecture;
                    if (data.free_hdd !== null && data.free_hdd !== undefined) this.freeHdd = data.free_hdd;
                    if (data.total_hdd !== null && data.total_hdd !== undefined) this.totalHdd = data.total_hdd;
                    if (data.latency_ms !== undefined) this.latency = data.latency_ms;
                    if (data.uptime) this.uptimeStr = data.uptime;
                    if (data.last_sync_at) this.lastSyncAt = data.last_sync_at;
                    if (data.traffic) {
                        this.pushTrafficPoint(data.traffic.rx_bps, data.traffic.tx_bps, data.traffic.timestamp);
                    }
                    this.lastError = '';
                    if (manual) this.showToast(this.i18n.telemetrySynced, 'success');
                } else {
                    this.status = data.status || 'offline';
                    this.lastError = data.message || this.i18n.routerUnreachableApi;
                    if (data.last_sync_at) this.lastSyncAt = data.last_sync_at;
                    if (manual) this.showToast(data.message || this.i18n.routerProbeFailed, 'error');
                }
            } catch (e) {
                this.status = 'offline';
                this.lastError = this.i18n.networkCommError;
            } finally {
                this.isPolling = false;
            }
        },

        openPanel: async function(panelName) {
            var requestId = ++this.panelRequest;
            this.panel = panelName;
            this.panelSearch = '';
            this.panelError = '';
            this.panelSource = '';
            this.rows = [];

            if (panelName === 'overview' || panelName === 'settings') {
                return;
            }

            this.panelState = 'loading';
            try {
                var base = @js(route('tenant.network.mikrotik.panel', ['router' => $router->id, 'panel' => '__PANEL__']));
                var url = base.replace('__PANEL__', encodeURIComponent(panelName));
                var response = await fetch(url, { headers: { Accept: 'application/json' } });
                var result = await response.json();
                if (!response.ok || !result.success || !Array.isArray(result.data)) {
                    throw new Error(result.message || this.i18n.panelLoadFailed);
                }
                if (requestId === this.panelRequest) {
                    this.rows = result.data;
                    this.panelSource = result.source || 'router_api';
                    this.panelState = 'ready';
                }
            } catch (err) {
                if (requestId === this.panelRequest) {
                    this.panelError = err.message || this.i18n.panelLoadFailed;
                    this.panelState = 'error';
                }
            }
        },

        panelTitle: function() {
            var map = {
                interfaces: @js(__('Interfaces')),
                sessions: @js(__('Active PPPoE Sessions')),
                hotspot: @js(__('Active Hotspot Users')),
                dhcp: @js(__('DHCP Server Leases')),
                firewall: @js(__('Firewall Filter Rules')),
                queues: @js(__('Simple Bandwidth Queues')),
                ip_routes: @js(__('IP Addresses & Routes')),
                logs: @js(__('Router System Logs')),
            };
            return map[this.panel] || this.panel;
        },

        panelColumns: function() {
            var schemas = {
                interfaces: [
                    { key: 'name', label: @js(__('Name')), align: 'left', mono: true },
                    { key: 'type', label: @js(__('Type')), align: 'center' },
                    { key: 'mac_address', label: @js(__('MAC Address')), align: 'center', mono: true },
                    { key: 'mtu', label: @js(__('MTU')), align: 'center', mono: true },
                    { key: 'rx_bytes', label: @js(__('RX')), align: 'right', mono: true },
                    { key: 'tx_bytes', label: @js(__('TX')), align: 'right', mono: true },
                    { key: 'status', label: @js(__('Status')), align: 'center', badge: true, noSort: true },
                ],
                sessions: [
                    { key: 'name', label: @js(__('Username')), align: 'left', mono: true },
                    { key: 'service', label: @js(__('Service')), align: 'center' },
                    { key: 'address', label: @js(__('IP Address')), align: 'center', mono: true },
                    { key: 'caller_id', label: @js(__('Caller ID / MAC')), align: 'center', mono: true },
                    { key: 'uptime', label: @js(__('Uptime')), align: 'center', mono: true },
                    { key: 'status', label: @js(__('Status')), align: 'center', badge: true, noSort: true },
                ],
                hotspot: [
                    { key: 'user', label: @js(__('User')), align: 'left', mono: true },
                    { key: 'address', label: @js(__('IP Address')), align: 'center', mono: true },
                    { key: 'mac_address', label: @js(__('MAC Address')), align: 'center', mono: true },
                    { key: 'uptime', label: @js(__('Uptime')), align: 'center', mono: true },
                    { key: 'rx_tx', label: @js(__('Traffic (In / Out)')), align: 'right', mono: true },
                    { key: 'status', label: @js(__('Status')), align: 'center', badge: true, noSort: true },
                ],
                dhcp: [
                    { key: 'address', label: @js(__('IP Address')), align: 'center', mono: true },
                    { key: 'mac_address', label: @js(__('MAC Address')), align: 'center', mono: true },
                    { key: 'host_name', label: @js(__('Host / Comment')), align: 'left' },
                    { key: 'server', label: @js(__('Server')), align: 'center' },
                    { key: 'expires_after', label: @js(__('Expires')), align: 'center', mono: true },
                    { key: 'status', label: @js(__('Status')), align: 'center', badge: true, noSort: true },
                ],
                firewall: [
                    { key: 'chain', label: @js(__('Chain')), align: 'center', mono: true },
                    { key: 'action', label: @js(__('Action')), align: 'center', mono: true },
                    { key: 'protocol', label: @js(__('Protocol')), align: 'center' },
                    { key: 'src_dst', label: @js(__('Source -> Dest')), align: 'left', mono: true },
                    { key: 'comment', label: @js(__('Comment')), align: 'left' },
                    { key: 'status', label: @js(__('Status')), align: 'center', badge: true, noSort: true },
                ],
                queues: [
                    { key: 'name', label: @js(__('Queue Name')), align: 'left', mono: true },
                    { key: 'target', label: @js(__('Target')), align: 'center', mono: true },
                    { key: 'max_limit', label: @js(__('Max Limit')), align: 'center', mono: true },
                    { key: 'rate', label: @js(__('Current Rate')), align: 'right', mono: true },
                    { key: 'bytes', label: @js(__('Bytes')), align: 'right', mono: true },
                    { key: 'status', label: @js(__('Status')), align: 'center', badge: true, noSort: true },
                ],
                ip_routes: [
                    { key: 'kind', label: @js(__('Type')), align: 'center' },
                    { key: 'target', label: @js(__('Address / Destination')), align: 'left', mono: true },
                    { key: 'gateway', label: @js(__('Network / Gateway')), align: 'center', mono: true },
                    { key: 'interface', label: @js(__('Interface / Table')), align: 'center', mono: true },
                    { key: 'comment', label: @js(__('Comment')), align: 'left' },
                    { key: 'status', label: @js(__('Status')), align: 'center', badge: true, noSort: true },
                ],
                logs: [
                    { key: 'time', label: @js(__('Time')), align: 'center', mono: true },
                    { key: 'level', label: @js(__('Level')), align: 'center', badge: true, noSort: true },
                    { key: 'topics', label: @js(__('Topics')), align: 'center', mono: true },
                    { key: 'message', label: @js(__('Message')), align: 'left' },
                ],
            };
            return schemas[this.panel] || [];
        },

        filteredRows: function() {
            if (!this.panelSearch.trim()) return this.rows;
            var q = this.panelSearch.trim().toLowerCase();
            return this.rows.filter(function(row) {
                return Object.values(row).some(function(val) {
                    return String(val ?? '').toLowerCase().includes(q);
                });
            });
        },

        badgeClass: function(val) {
            var v = String(val || '').toLowerCase();
            if (['online', 'up', 'active', 'bound', 'info'].includes(v)) {
                return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
            }
            if (['warning'].includes(v)) {
                return 'bg-amber-50 text-amber-700 border border-amber-200';
            }
            if (['down', 'offline', 'error', 'inactive'].includes(v)) {
                return 'bg-rose-50 text-rose-700 border border-rose-200';
            }
            return 'bg-slate-100 text-slate-600 border border-slate-200';
        },

        logLevelBadge: function(level) {
            if (level === 'error') return 'bg-rose-50 text-rose-700 border border-rose-200';
            if (level === 'warning') return 'bg-amber-50 text-amber-700 border border-amber-200';
            return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
        },

        openTerminalModal: function() {
            this.showTerminalModal = true;
        },

        runTerminalCommand: async function() {
            if (this.terminalRunning) return;
            var command = this.terminalSelected === '/ping'
                ? ('/ping ' + this.terminalPingIp.trim())
                : this.terminalSelected;

            this.terminalRunning = true;
            try {
                var response = await fetch(@js(route('tenant.network.mikrotik.terminal', $router->id)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token()),
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ command: command }),
                });
                var data = await response.json();
                this.terminalOutput = data.output || data.message || 'Done.';
            } catch (e) {
                this.terminalOutput = this.i18n.networkCommError;
            } finally {
                this.terminalRunning = false;
            }
        },

        triggerBackup: async function() {
            if (this.isBackingUp) return;
            this.isBackingUp = true;
            try {
                var response = await fetch(@js(route('tenant.network.mikrotik.backup', $router->id)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token()),
                        'Accept': 'application/json',
                    },
                });
                var data = await response.json();
                this.showToast(data.message || (data.success ? 'Backup completed.' : 'Backup failed.'), data.success ? 'success' : 'error');
            } catch (e) {
                this.showToast(this.i18n.networkCommError, 'error');
            } finally {
                this.isBackingUp = false;
            }
        },

        showToast: function(message, type) {
            this.toast.message = message;
            this.toast.type = type || 'success';
            this.toast.show = true;
            var self = this;
            setTimeout(function() {
                self.toast.show = false;
            }, 3200);
        },

        copyToClipboard: function(text, label) {
            if (!text) return;
            var self = this;
            navigator.clipboard.writeText(text).then(function() {
                self.showToast((label || 'Script') + ' ' + self.i18n.copiedToClipboard, 'success');
            }).catch(function() {
                self.showToast(self.i18n.copyFailed, 'error');
            });
        },

        confirmPowerAction: function(actionUrl, title, warning, confirmBtn, sendingTitle, doneTitle, failTitle) {
            var self = this;
            var routerName = @js($router->name);
            var execute = async function() {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ title: sendingTitle, allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });
                }
                try {
                    var response = await fetch(actionUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': @js(csrf_token()),
                            'Accept': 'application/json',
                        },
                    });
                    var data = await response.json();
                    if (data.success) {
                        self.status = 'offline';
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'success', title: doneTitle, text: data.message, timer: 4000, confirmButtonColor: '#0891b2' });
                        } else {
                            self.showToast(data.message, 'success');
                        }
                    } else {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'error', title: failTitle, text: data.message, confirmButtonColor: '#e11d48' });
                        } else {
                            self.showToast(data.message, 'error');
                        }
                    }
                } catch (e) {
                    self.showToast(self.i18n.networkCommError, 'error');
                }
            };

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: title,
                    html: "<div class='text-xs text-slate-600 mt-1'>" + self.i18n.rebootConfirmPrefix + " <strong>" + routerName + "</strong>?<br><span class='text-rose-600 font-medium'>" + warning + "</span></div>",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: confirmBtn,
                    cancelButtonText: self.i18n.cancelBtn,
                    reverseButtons: true,
                }).then(function(result) {
                    if (result.isConfirmed) execute();
                });
            } else if (confirm(title + ' ' + routerName + '?')) {
                execute();
            }
        },

        confirmReboot: function() {
            this.confirmPowerAction(
                @js(route('tenant.network.mikrotik.reboot', $router->id)),
                this.i18n.rebootConfirmTitle,
                this.i18n.rebootConfirmWarning,
                this.i18n.rebootConfirmBtn,
                this.i18n.sendingRebootTitle,
                this.i18n.rebootInitiatedTitle,
                this.i18n.rebootFailedTitle
            );
        },

        confirmShutdown: function() {
            this.confirmPowerAction(
                @js(route('tenant.network.mikrotik.shutdown', $router->id)),
                this.i18n.shutdownConfirmTitle,
                this.i18n.shutdownConfirmWarning,
                this.i18n.shutdownConfirmBtn,
                this.i18n.sendingShutdownTitle,
                this.i18n.shutdownInitiatedTitle,
                this.i18n.shutdownFailedTitle
            );
        },
    };
}
</script>
@endpush
