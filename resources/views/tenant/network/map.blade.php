@extends('tenant.layouts.app')

@section('title', __('Network Topology & GIS Map') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css">
<style>
    .topology-canvas {
        background-color: #f8fafc;
        background-image: radial-gradient(#cbd5e1 1.2px, transparent 1.2px);
        background-size: 20px 20px;
    }
    #nmMap { height: 100%; width: 100%; border-radius: 8px; z-index: 0; }
    .nm-map-shell { position: relative; height: calc(100vh - 340px); min-height: 520px; }
    .nm-overlay { position: absolute; z-index: 500; }
    .nm-pin { border: 0; background: none; }
    .nm-pin-inner {
        display: flex; align-items: center; justify-content: center;
        border: 2.5px solid #fff; box-shadow: 0 3px 10px rgba(15,23,42,.35);
        color: #fff; transition: transform .15s;
    }
    .nm-pin-inner:hover { transform: scale(1.12); }
    .nm-pin-router  { width:38px; height:38px; border-radius:11px; background:#0f172a; font-size:19px; }
    .nm-pin-olt     { width:34px; height:34px; border-radius:10px; background:#7c3aed; font-size:17px; }
    .nm-pin-onu     {
        width:24px; height:24px; border-radius:50% 50% 50% 4px;
        transform: rotate(-45deg); background:#fff; border-color: currentColor;
        box-shadow: 0 3px 8px rgba(15,23,42,.35);
    }
    .nm-pin-onu:hover { transform: rotate(-45deg) scale(1.15); }
    .nm-pin-onu i { transform: rotate(45deg); }
    .nm-pin-pulse::after {
        content:''; position:absolute; inset:-4px; border-radius: inherit;
        border: 3px solid #dc2626; animation: nmPulse 1.8s ease-out infinite;
    }
    @keyframes nmPulse { from{opacity:.9;transform:scale(1);} to{opacity:0;transform:scale(1.8);} }
    .nm-cluster {
        background: rgba(15,23,42,.85); color:#fff; border-radius:50%;
        display:flex; align-items:center; justify-content:center;
        font-weight:800; font-size:12px; box-shadow: 0 4px 14px rgba(15,23,42,.35);
        border: 3px solid #fff;
    }
    .leaflet-popup-content-wrapper { border-radius: 12px; }
    .leaflet-popup-content { margin: 10px 14px; min-width: 200px; }
    .nm-pop h6 { font-weight: 800; font-size: 13px; margin: 0 0 2px; color: #0f172a; }
    .nm-pop .sub { font-size: 11px; color: #64748b; margin-bottom: 6px; font-family: ui-monospace, monospace; }
    .nm-pop table { font-size: 11px; width: 100%; }
    .nm-pop td { padding: 2px 0; }
    .nm-pop td:first-child { color: #64748b; width: 42%; }
    .nm-pop .acts { display:flex; gap:6px; margin-top:8px; padding-top:6px; border-top:1px solid #e2e8f0; }
    .nm-pop .acts a { background:#f1f5f9; border-radius:6px; color:#334155; font-size:10px;
                     font-weight:700; padding:4px 8px; text-decoration:none; }
    .nm-pop .acts a:hover { background:#e2e8f0; }
    .nm-basemap-btn { background:#fff; border:1px solid #e2e8f0; border-radius:8px;
                      padding:5px 9px; font-size:11px; font-weight:700; color:#334155;
                      cursor:pointer; box-shadow:0 2px 6px rgba(15,23,42,.08); }
    .nm-basemap-btn.active { background:#0891b2; color:#fff; border-color:#0891b2; }
    .nm-legend-item { cursor:pointer; user-select:none; display:flex; align-items:center; gap:5px;
                      font-size:11px; font-weight:600; color:#334155; padding:2px 4px; border-radius:4px; }
    .nm-legend-item:hover { background:rgba(99,102,241,.06); }
    .nm-legend-item.off { opacity:.35; text-decoration:line-through; }
    .nm-dot { width:9px; height:9px; border-radius:50%; display:inline-block; flex-shrink:0; }
/* Unlocated marker — ধূসর ড্যাশড */
.nm-pin-unlocated {
    width: 30px; height: 30px; border-radius: 8px;
    background: #ffffff;
    border: 2px dashed #94a3b8;
    color: #64748b;
    font-size: 12px;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 2px 6px rgba(15,23,42,.15);
    cursor: pointer;
}
.nm-pin-unlocated:hover { border-color: #f59e0b; color: #f59e0b; }

/* Crosshair when setting center */
.nm-set-center #nmMap { cursor: crosshair !important; }

/* Unlocated warning banner */
.nm-unlocated-banner {
    background: linear-gradient(110deg, #fffbeb, #fef3c7);
    border: 1px solid #fde68a;
    color: #92400e;
    border-radius: 10px;
    padding: 4px 10px;
    font-size: 11px;
    display: flex; align-items: center; gap: 6px;
    box-shadow: 0 2px 8px rgba(245,158,11,.15);
}
.nm-unlocated-banner i { color: #f59e0b; }

/* Drawer-এ unlocated badge */
.nm-badge-unlocated {
    background: #f1f5f9; color: #64748b;
    border: 1px dashed #cbd5e1;
    padding: 1px 6px; border-radius: 4px;
    font-size: 9px; font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .03em;
}
</style>
@endpush

@section('content')
<div class="space-y-3" x-data="networkMapManager()" x-init="initMapData()">

    {{-- Toast Notification --}}
    <div x-show="toast.show" x-transition
         class="fixed top-4 right-4 z-50 flex items-center gap-2 px-3.5 py-2 rounded-xl shadow-lg border text-xs font-medium"
         :class="{
             'bg-emerald-50 text-emerald-800 border-emerald-200': toast.type === 'success',
             'bg-rose-50 text-rose-800 border-rose-200': toast.type === 'error',
             'bg-cyan-50 text-cyan-800 border-cyan-200': toast.type === 'info'
         }" style="display: none;">
        <i class="fas text-sm" :class="{
            'fa-check-circle text-emerald-600': toast.type === 'success',
            'fa-exclamation-circle text-rose-600': toast.type === 'error',
            'fa-info-circle text-cyan-600': toast.type === 'info'
        }"></i>
        <span x-text="toast.message"></span>
    </div>

    {{-- 1. Header Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200/90 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs shrink-0">
                <i class="fas fa-network-wired"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-900 tracking-tight truncate">{{ __('Network Topology') }}</h1>

            {{-- Tab Switcher --}}
            <div class="ml-2 flex items-center gap-0.5 bg-slate-100 p-0.5 rounded-lg">
                <button @click="switchTab('map')"
                        :class="activeTab === 'map' ? 'bg-white text-cyan-700 shadow-sm' : 'text-slate-500 hover:text-slate-800'"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-md transition flex items-center gap-1">
                    <i class="fas fa-map-marked-alt text-[10px]"></i>
                    <span>{{ __('Map') }}</span>
                </button>
                <button @click="switchTab('tree')"
                        :class="activeTab === 'tree' ? 'bg-white text-cyan-700 shadow-sm' : 'text-slate-500 hover:text-slate-800'"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-md transition flex items-center gap-1">
                    <i class="fas fa-sitemap text-[10px]"></i>
                    <span>{{ __('Tree') }}</span>
                </button>
                <button @click="switchTab('inventory')"
                        :class="activeTab === 'inventory' ? 'bg-white text-cyan-700 shadow-sm' : 'text-slate-500 hover:text-slate-800'"
                        class="px-2.5 py-1 text-[11px] font-semibold rounded-md transition flex items-center gap-1">
                    <i class="fas fa-table-list text-[10px]"></i>
                    <span>{{ __('Inventory') }}</span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 shrink-0">
            <button type="button" @click="refreshData()"
                    class="h-[32px] sm:h-[34px] bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] sm:text-xs py-0 px-2.5 rounded-lg border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer shadow-2xs">
                <i class="fas fa-arrows-rotate text-[11px]" :class="{'fa-spin text-cyan-600': isRefreshing}"></i>
                <span class="truncate">{{ __('Refresh') }}</span>
            </button>
            <a href="{{ route('tenant.network.mikrotik') }}"
               class="h-[32px] sm:h-[34px] bg-white hover:bg-slate-50 text-slate-700 font-semibold text-[11px] sm:text-xs py-0 px-2.5 rounded-lg border border-slate-200/80 shadow-2xs transition flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-server text-blue-600 text-[10px]"></i>
                <span class="truncate">{{ __('Routers') }}</span>
            </a>
            <a href="{{ route('tenant.network.olt') }}"
               class="h-[32px] sm:h-[34px] bg-white hover:bg-slate-50 text-slate-700 font-semibold text-[11px] sm:text-xs py-0 px-2.5 rounded-lg border border-slate-200/80 shadow-2xs transition flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-ethernet text-purple-600 text-[10px]"></i>
                <span class="truncate">{{ __('OLTs') }}</span>
            </a>
            <a href="{{ route('tenant.network.onu') }}"
               class="h-[32px] sm:h-[34px] bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-[11px] sm:text-xs py-0 px-3 rounded-lg shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-users text-white text-[10px]"></i>
                <span class="truncate">{{ __('ONUs') }}</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI Summary Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Core Gateways') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-900 leading-tight block truncate">
                    {{ $onlineRouters }} <span class="text-[10px] text-slate-400 font-normal">/ {{ $totalRouters }}</span>
                </span>
            </div>
            <div class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-[10px] shrink-0"><i class="fas fa-server"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-purple-700 uppercase tracking-wider block truncate">{{ __('OLT Distribution') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-600 leading-tight block truncate">
                    {{ $onlineOlts }} <span class="text-[10px] text-purple-400 font-normal">/ {{ $totalOlts }}</span>
                </span>
            </div>
            <div class="w-6 h-6 rounded-md bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-[10px] shrink-0"><i class="fas fa-ethernet"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-indigo-700 uppercase tracking-wider block truncate">{{ __('Total PON Ports') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-600 leading-tight block truncate">{{ number_format($totalPonPorts) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-[10px] shrink-0"><i class="fas fa-network-wired"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-slate-500 uppercase tracking-wider block truncate">{{ __('Total ONUs') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-800 leading-tight block truncate">{{ number_format($totalOnus) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-slate-50 text-slate-600 border border-slate-200 flex items-center justify-center text-[10px] shrink-0"><i class="fas fa-users"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-emerald-700 uppercase tracking-wider block truncate">{{ __('Online Active') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-600 leading-tight block truncate">{{ number_format($onlineOnus) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-[10px] shrink-0"><i class="fas fa-check-circle"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="space-y-0.5 min-w-0">
                <span class="text-[9px] font-medium text-rose-700 uppercase tracking-wider block truncate">{{ __('Offline / LOS') }}</span>
                <span class="text-[13px] font-bold font-mono text-rose-600 leading-tight block truncate">{{ number_format($losOnus) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center text-[10px] shrink-0"><i class="fas fa-triangle-exclamation"></i></div>
        </div>
    </div>

    {{-- 3. Filter Toolbar --}}
    <x-owner.filter-toolbar
        :action="route('tenant.network.map')"
        :reset-url="route('tenant.network.map')"
        form-id="map-filter-form"
        :show-more-open="$isMoreOpen"
        :active-more-count="$activeMoreCount"
        :search-value="request('search', '')">
        <x-slot:primary>
            <div class="relative flex-1 min-w-[200px]">
                <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-xs transition-colors duration-200" :class="searchQuery ? 'text-cyan-600 font-bold' : 'text-slate-400'"></i>
                <input type="text" name="search" x-model="searchQuery" aria-label="{{ __('Search devices') }}" placeholder="{{ __('Search device, IP, MAC or PPPoE username...') }}" class="w-full h-[34px] pl-8 pr-7 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition" />
                <button type="button" x-show="searchQuery && searchQuery.length > 0" x-cloak @click="searchQuery = ''; $nextTick(() => $el.closest('form').submit())" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5 cursor-pointer" title="{{ __('Clear search') }}">
                    <i class="fas fa-times-circle text-xs"></i>
                </button>
            </div>
            <select name="router_id" aria-label="{{ __('Filter by Router') }}" class="h-[34px] w-full md:w-44 text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-normal shrink-0">
                <option value="">{{ __('All Core Routers') }}</option>
                @foreach($allRouters as $r)
                    <option value="{{ $r->id }}" {{ request('router_id') == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="{{ __('Filter by Status') }}" class="h-[34px] w-full md:w-36 text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-normal shrink-0">
                <option value="">{{ __('All Statuses') }}</option>
                <option value="online" {{ request('status') === 'online' ? 'selected' : '' }}>{{ __('Online') }}</option>
                <option value="offline" {{ request('status') === 'offline' ? 'selected' : '' }}>{{ __('Offline') }}</option>
            </select>
        </x-slot:primary>
        <x-slot:secondary>
            <select name="layer" aria-label="{{ __('Filter by Layer') }}" class="h-[34px] w-full sm:w-44 text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 text-slate-700 focus:bg-white focus:border-cyan-500 focus:outline-hidden font-normal">
                <option value="">{{ __('All Layers') }}</option>
                <option value="core" {{ request('layer') === 'core' ? 'selected' : '' }}>{{ __('Core Routers') }}</option>
                <option value="olt" {{ request('layer') === 'olt' ? 'selected' : '' }}>{{ __('OLTs') }}</option>
                <option value="onu" {{ request('layer') === 'onu' ? 'selected' : '' }}>{{ __('ONUs') }}</option>
            </select>
        </x-slot:secondary>
    </x-owner.filter-toolbar>

    {{-- =========================================================== --}}
    {{-- 4. MAP VIEW (NEW)                                            --}}
    {{-- =========================================================== --}}
    <div x-show="activeTab === 'map'" x-cloak class="bg-white rounded-md border border-slate-200/90 shadow-2xs overflow-hidden relative">
        <div class="px-3.5 py-2 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <span class="font-bold text-slate-800 text-[11px] uppercase tracking-wider">
                    {{ __('Geographic Network Map') }}
                </span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-slate-200 text-slate-700 font-medium"
                      x-text="mapNodeCount + ' ' + '{{ __('nodes') }}'"></span>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <div x-show="unlocatedCount > 0" x-cloak class="nm-unlocated-banner">
                    <i class="fas fa-map-pin text-[11px]"></i>
                    <span x-text="unlocatedCount + ' ' + '{{ __('nodes need coordinates') }}'"></span>
                    <button type="button" @click="toggleUnlocatedFilter()"
                            class="ml-1 underline font-bold hover:no-underline"
                            x-text="showOnlyUnlocated ? '{{ __('Show All') }}' : '{{ __('Filter') }}'"></button>
                </div>
                <button type="button" @click="toggleSetCenter()"
                        :class="setCenterMode ? 'bg-amber-500 hover:bg-amber-600 text-white' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200'"
                        class="h-[28px] px-2.5 rounded-lg text-[11px] font-semibold transition flex items-center gap-1.5">
                    <i class="fas fa-map-pin text-[10px]"></i>
                    <span x-text="setCenterMode ? '{{ __('Click Map to Set') }}' : '{{ __('Set Default Center') }}'"></span>
                </button>
                <button type="button" @click="toggleGpsPlacement()"
                        :class="gpsMode ? 'bg-rose-600 hover:bg-rose-700 text-white' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200'"
                        class="h-[28px] px-2.5 rounded-lg text-[11px] font-semibold transition flex items-center gap-1.5">
                    <i class="fas fa-crosshairs text-[10px]"></i>
                    <span x-text="gpsMode ? '{{ __('Cancel Placement') }}' : '{{ __('Place Pin') }}'"></span>
                </button>
                <button type="button" @click="toggleFullscreen()"
                        class="h-[28px] px-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold transition flex items-center gap-1.5">
                    <i class="fas fa-expand text-[10px]"></i>
                    <span>{{ __('Fullscreen') }}</span>
                </button>
            </div>
        </div>

        <div class="nm-map-shell" x-ref="mapShell">
            <div id="nmMap" x-ref="mapCanvas"></div>

            {{-- Top-Left: Map Search --}}
            <div class="nm-overlay" style="top:12px; left:12px; width:260px;">
                <div class="relative">
                    <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-[11px]"></i>
                    <input type="text" x-model="mapSearch"
                           @input.debounce.200ms="runMapSearch()"
                           placeholder="{{ __('Search nodes on map...') }}"
                           class="w-full h-9 pl-8 pr-3 bg-white border border-slate-200 rounded-lg text-xs text-slate-800 shadow-md focus:outline-hidden focus:border-cyan-500" />
                </div>
                <div x-show="mapSearchResults.length > 0"
                     class="mt-1.5 bg-white rounded-lg shadow-lg border border-slate-200 max-h-56 overflow-y-auto">
                    <template x-for="r in mapSearchResults" :key="r.type + '-' + r.id">
                        <button type="button" @click="flyToNode(r)"
                                class="w-full text-left px-3 py-2 text-xs border-b border-slate-100 last:border-0 hover:bg-slate-50 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-800 truncate" x-text="r.name"></div>
                                <div class="text-[10px] text-slate-500 font-mono truncate" x-text="r.subtitle || r.code"></div>
                            </div>
                            <span class="text-[9px] font-bold uppercase text-slate-400" x-text="r.type"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Top-Right: Basemap Switcher --}}
            <div class="nm-overlay flex gap-1" style="top:12px; right:12px;">
                <button type="button" @click="setBasemap('hybrid')"
                        :class="basemap === 'hybrid' ? 'active' : ''"
                        class="nm-basemap-btn">{{ __('🛰️ Hybrid') }}</button>
                <button type="button" @click="setBasemap('street')"
                        :class="basemap === 'street' ? 'active' : ''"
                        class="nm-basemap-btn">{{ __('Street') }}</button>
                <button type="button" @click="setBasemap('satellite')"
                        :class="basemap === 'satellite' ? 'active' : ''"
                        class="nm-basemap-btn">{{ __('Satellite') }}</button>
                <button type="button" @click="setBasemap('dark')"
                        :class="basemap === 'dark' ? 'active' : ''"
                        class="nm-basemap-btn">{{ __('Dark') }}</button>
            </div>

            {{-- Bottom-Left: Legend --}}
            <div class="nm-overlay bg-white/95 rounded-xl shadow-lg border border-slate-200 px-3 py-2.5" style="bottom:12px; left:12px;">
                <div class="text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">{{ __('Layers') }}</div>
                <div class="space-y-0.5">
                    <label class="nm-legend-item" :class="!layerVisible.router && 'off'">
                        <input type="checkbox" x-model="layerVisible.router" @change="syncLayerVisibility()" class="hidden">
                        <span class="nm-dot bg-slate-900"></span>
                        <span>{{ __('Routers') }}</span>
                    </label>
                    <label class="nm-legend-item" :class="!layerVisible.olt && 'off'">
                        <input type="checkbox" x-model="layerVisible.olt" @change="syncLayerVisibility()" class="hidden">
                        <span class="nm-dot bg-purple-600"></span>
                        <span>{{ __('OLTs') }}</span>
                    </label>
                    <label class="nm-legend-item" :class="!layerVisible.onu && 'off'">
                        <input type="checkbox" x-model="layerVisible.onu" @change="syncLayerVisibility()" class="hidden">
                        <span class="nm-dot bg-cyan-600"></span>
                        <span>{{ __('ONUs') }}</span>
                    </label>
                </div>
            </div>

            {{-- GPS Banner --}}
            <div x-show="gpsMode" x-cloak
                 class="nm-overlay bg-slate-900 text-white rounded-xl shadow-2xl px-4 py-2.5 flex items-center gap-3"
                 style="top:12px; left:50%; transform: translateX(-50%);">
                <i class="fas fa-crosshairs text-cyan-400"></i>
                <span class="text-xs" x-text="gpsTarget ? `{{ __('Click on map to place:') }} ${gpsTarget.name}` : '{{ __('Select a node type to place') }}'"></span>
                <select x-model="gpsType" @change="promptPlacement()" class="bg-white/10 text-white border border-white/20 rounded-md px-2 py-1 text-xs">
                    <option value="router">{{ __('Router') }}</option>
                    <option value="olt">{{ __('OLT') }}</option>
                    <option value="onu">{{ __('ONU') }}</option>
                </select>
            </div>
        </div>
    </div>

    {{-- =========================================================== --}}
    {{-- 5. TREE VIEW (existing — unchanged)                          --}}
    {{-- =========================================================== --}}
    <div x-show="activeTab === 'tree'" x-cloak class="bg-white rounded-md border border-slate-200/90 shadow-2xs overflow-hidden relative">
        <div class="px-3.5 py-2 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2 min-w-0">
                <span class="font-bold text-slate-800 text-[11px] uppercase tracking-wider">{{ __('Hierarchical Network Topology Graph') }}</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-slate-200 text-slate-700 font-medium">{{ __('Live Status') }}</span>
            </div>
            <div class="flex items-center gap-3 text-[11px] text-slate-600 font-normal">
                <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span><span>{{ __('Good (0 to -20 dBm)') }}</span></div>
                <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span><span>{{ __('Warning (-21 to -26 dBm)') }}</span></div>
                <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span><span>{{ __('Critical (-27 to -32 dBm)') }}</span></div>
            </div>
        </div>
        <div class="p-6 topology-canvas overflow-x-auto relative select-none">
            <div class="relative z-10 space-y-8 min-w-[700px]">
                <div class="flex justify-center">
                    <div class="px-4 py-2.5 rounded-xl bg-white text-slate-900 shadow-xs flex items-center gap-2.5 border-2 border-cyan-600">
                        <div class="w-8 h-8 rounded-lg bg-cyan-50 text-cyan-600 flex items-center justify-center text-sm border border-cyan-100"><i class="fas fa-cloud"></i></div>
                        <div>
                            <span class="text-[9px] font-medium text-cyan-600 uppercase tracking-widest block leading-tight">{{ __('Upstream Transit') }}</span>
                            <span class="text-xs font-bold font-mono text-slate-900">{{ __('ISP Internet Core Gateway') }}</span>
                        </div>
                    </div>
                </div>
                <div class="w-0.5 h-6 bg-cyan-300 mx-auto -my-4"></div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 justify-center max-w-6xl mx-auto">
                    @forelse($topology as $routerNode)
                        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-2xs hover:border-cyan-500 hover:shadow-xs transition cursor-pointer"
                             @click="inspectNode('router', {{ json_encode($routerNode) }})">
                            <div class="flex items-start justify-between gap-2 pb-2 border-b border-slate-100">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs shrink-0"><i class="fas fa-server"></i></div>
                                    <div class="min-w-0">
                                        <h4 class="text-xs font-bold text-slate-900 leading-tight truncate">{{ $routerNode['name'] }}</h4>
                                        <span class="text-[10px] text-slate-500 font-mono block truncate">{{ $routerNode['ip_address'] }}</span>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-mono font-medium {{ $routerNode['status'] === 'online' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $routerNode['status'] === 'online' ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                    <span>{{ $routerNode['status'] === 'online' ? __('ONLINE') : __('OFFLINE') }}</span>
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 mt-2 text-[10px] text-slate-700">
                                <div class="bg-slate-50 p-1.5 rounded border border-slate-200">
                                    <span class="text-slate-500 block text-[9px]">{{ __('CPU Load') }}</span>
                                    <span class="font-mono font-bold text-blue-600">{{ $routerNode['cpu_load'] }}%</span>
                                </div>
                                <div class="bg-slate-50 p-1.5 rounded border border-slate-200">
                                    <span class="text-slate-500 block text-[9px]">{{ __('Connected OLTs') }}</span>
                                    <span class="font-mono font-bold text-purple-600">{{ __(':count OLTs', ['count' => count($routerNode['olts'])]) }}</span>
                                </div>
                            </div>
                            @if(!empty($routerNode['olts']))
                                <div class="mt-3 pt-2 border-t border-slate-100 space-y-2">
                                    <span class="text-[9px] font-semibold text-slate-500 uppercase tracking-wider block">{{ __('Connected OLT Hubs:') }}</span>
                                    @foreach($routerNode['olts'] as $oltNode)
                                        <div class="bg-slate-50/90 rounded-lg p-2.5 border border-purple-200 hover:border-purple-400 transition"
                                             @click.stop="inspectNode('olt', {{ json_encode($oltNode) }})">
                                            <div class="flex items-center justify-between text-xs pb-1.5">
                                                <div class="flex items-center gap-1.5 min-w-0">
                                                    <i class="fas fa-ethernet text-purple-600 text-[11px] shrink-0"></i>
                                                    <span class="font-bold text-purple-900 text-[11px] truncate">{{ $oltNode['name'] }}</span>
                                                </div>
                                                <span class="text-[10px] text-slate-500 font-mono shrink-0">{{ $oltNode['ip_address'] }}</span>
                                            </div>
                                            <div class="flex flex-wrap gap-1 mt-1">
                                                @foreach($oltNode['pon_ports'] as $pon)
                                                    <div class="px-1.5 py-0.5 rounded bg-white text-[10px] font-mono border border-slate-200 hover:border-cyan-500 hover:bg-cyan-50/50 transition cursor-pointer flex items-center gap-1 shadow-2xs"
                                                         @click.stop="inspectNode('pon', {{ json_encode($pon) }}, {{ json_encode($oltNode) }})">
                                                        <span class="text-cyan-800 font-semibold">{{ $pon['name'] }}</span>
                                                        <span class="text-slate-500 text-[9px]">({{ $pon['total_onus'] }})</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="mt-2 text-center p-2 rounded bg-slate-50 text-[10px] text-slate-400 italic border border-slate-100">
                                    {{ __('No OLTs mapped to this gateway router.') }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="col-span-full text-center py-10 bg-white rounded-xl border border-slate-200 shadow-2xs">
                            <i class="fas fa-network-wired text-3xl text-slate-300 mb-2"></i>
                            <h3 class="text-xs font-bold text-slate-700">{{ __('No Network Devices Found') }}</h3>
                            <p class="text-[11px] text-slate-400 mt-0.5">{{ __('Please add or configure routers and OLTs to view topology.') }}</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- 6. INVENTORY VIEW (existing — unchanged) --}}
    <div x-show="activeTab === 'inventory'" x-cloak class="bg-white rounded-md border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-3.5 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">{{ __('Network Devices & Optical Status Inventory') }}</h3>
            <span class="text-[11px] text-slate-500 font-normal">{{ __('Active inventory: :count Nodes', ['count' => count($routers) + count($olts)]) }}</span>
        </div>
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table w-full">
                <thead>
                    <tr>
                        <th class="w-12 text-center font-semibold">#</th>
                        <th class="text-center font-semibold">{{ __('Device Type') }}</th>
                        <th class="text-center font-semibold">{{ __('Device Name') }}</th>
                        <th class="text-center font-semibold">{{ __('IP / MAC Address') }}</th>
                        <th class="text-center font-semibold">{{ __('Parent / Gateway') }}</th>
                        <th class="text-center font-semibold">{{ __('Metrics / Capacity') }}</th>
                        <th class="text-center font-semibold">{{ __('Status') }}</th>
                        <th class="w-24 text-center font-semibold no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($routers as $rIndex => $r)
                        <tr>
                            <td class="text-center font-mono text-slate-500">R-{{ $rIndex + 1 }}</td>
                            <td class="text-center"><span class="px-2 py-0.5 rounded text-[10px] font-medium bg-blue-50 text-blue-700 border border-blue-200 whitespace-nowrap">{{ __('Core Router') }}</span></td>
                            <td class="text-left font-semibold text-slate-900 whitespace-nowrap">{{ $r->name }}</td>
                            <td class="text-center font-mono text-slate-800 whitespace-nowrap">{{ $r->ip_address }}</td>
                            <td class="text-center text-slate-500 whitespace-nowrap">{{ __('WAN Uplink') }}</td>
                            <td class="text-right font-mono text-slate-700 whitespace-nowrap">{{ __('CPU') }}: {{ $r->cpu_load ?? 12 }}%</td>
                            <td class="text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-medium {{ $r->status === 'online' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $r->status === 'online' ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                    <span>{{ ($r->status ?? 'online') === 'online' ? __('Online') : __('Offline') }}</span>
                                </span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <a href="{{ route('tenant.network.mikrotik.show', $r->id) }}" class="px-2.5 py-1 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 transition text-[11px] font-semibold">{{ __('Inspect') }}</a>
                            </td>
                        </tr>
                    @endforeach
                    @foreach($olts as $oIndex => $o)
                        <tr>
                            <td class="text-center font-mono text-slate-500">O-{{ $oIndex + 1 }}</td>
                            <td class="text-center"><span class="px-2 py-0.5 rounded text-[10px] font-medium bg-purple-50 text-purple-700 border border-purple-200 whitespace-nowrap">{{ __('OLT Distribution') }}</span></td>
                            <td class="text-left font-semibold text-slate-900 whitespace-nowrap">{{ $o->name }}</td>
                            <td class="text-center font-mono text-slate-800 whitespace-nowrap">{{ $o->ip_address }}</td>
                            <td class="text-center text-slate-700 whitespace-nowrap">{{ $o->router?->name ?? __('Standalone Hub') }}</td>
                            <td class="text-right font-mono text-purple-700 whitespace-nowrap">{{ __(':count PON Ports', ['count' => $o->total_pon_ports ?? 8]) }}</td>
                            <td class="text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-medium {{ $o->status === 'online' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $o->status === 'online' ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                    <span>{{ ($o->status ?? 'online') === 'online' ? __('Online') : __('Offline') }}</span>
                                </span>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <a href="{{ route('tenant.network.olt.show', $o->id) }}" class="px-2.5 py-1 rounded bg-purple-50 text-purple-700 hover:bg-purple-100 border border-purple-200 transition text-[11px] font-semibold">{{ __('Inspect') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 7. Drawer (existing) — unchanged --}}
    <div x-show="drawer.open" class="fixed inset-0 z-50 overflow-hidden" style="display: none;" x-cloak @keydown.escape.window="closeDrawer()">
        <div x-show="drawer.open" x-transition @click="closeDrawer()" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
        <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
            <div x-show="drawer.open"
                 x-transition:enter="transform transition ease-in-out duration-300"
                 x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                 x-transition:leave="transform transition ease-in-out duration-300"
                 x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                 class="w-screen max-w-md sm:max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col justify-between"
                 @click.stop>
                {{-- Drawer head --}}
                <div class="p-4 bg-slate-900 text-white flex items-center justify-between border-b border-slate-800">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center text-base shadow-sm shrink-0"
                             :class="drawer.iconBg || 'bg-cyan-600 text-white'">
                            <i :class="drawer.iconClass || 'fas fa-server'"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold text-white truncate" x-text="drawer.title"></h3>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-mono font-medium"
                                      :class="drawer.status === 'online' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/20 text-rose-300 border border-rose-500/30'">
                                    <span class="w-1.5 h-1.5 rounded-full" :class="drawer.status === 'online' ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400'"></span>
                                    <span x-text="drawer.status === 'offline' ? i18n.statusOfflineUpper : i18n.statusOnlineUpper"></span>
                                </span>
                            </div>
                            <span class="text-[11px] text-slate-400 truncate block mt-0.5" x-text="drawer.subtitle || drawer.typeBadge"></span>
                        </div>
                    </div>
                    <button type="button" @click="closeDrawer()" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white transition flex items-center justify-center cursor-pointer shrink-0 ml-2">
                        <i class="fas fa-times text-sm"></i>
                    </button>
                </div>

                {{-- Drawer body --}}
                <div class="p-4 space-y-4 overflow-y-auto flex-1 bg-slate-50/50 text-xs">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <template x-for="stat in drawer.stats" :key="stat.label">
                            <div class="p-2.5 bg-white rounded-lg border border-slate-200 shadow-2xs">
                                <span class="text-[10px] font-medium text-slate-500 uppercase tracking-wider block truncate" x-text="stat.label"></span>
                                <span class="text-sm font-extrabold font-mono leading-tight block mt-0.5 truncate" :class="stat.color" x-text="stat.value"></span>
                            </div>
                        </template>
                    </div>

                    <div x-show="drawer.nodeType === 'pon' || drawer.nodeType === 'olt'" class="p-3 bg-white rounded-lg border border-slate-200 shadow-2xs space-y-1.5">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-medium text-slate-700">{{ __('Channel Efficiency & Online Ratio') }}</span>
                            <span class="font-mono font-bold" :class="drawer.onlinePercent >= 80 ? 'text-emerald-600' : 'text-amber-600'" x-text="i18n.percentOnline.replace('__PCT__', drawer.onlinePercent)"></span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden flex">
                            <div class="bg-emerald-500 h-2 transition-all duration-500" :style="`width: ${drawer.onlinePercent}%`"></div>
                            <div class="bg-rose-400 h-2 transition-all duration-500" :style="`width: ${100 - drawer.onlinePercent}%`"></div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg border border-slate-200 shadow-2xs overflow-hidden">
                        <div class="px-3 py-2 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                            <span class="text-[10px] font-bold text-slate-700 uppercase tracking-wider">{{ __('Device Technical Specs') }}</span>
                            <span class="text-[10px] text-slate-400 font-mono">{{ __('Live State') }}</span>
                        </div>
                        <div class="divide-y divide-slate-100">
                            <template x-for="(val, key) in drawer.details" :key="key">
                                <div class="px-3 py-2 flex items-center justify-between text-[11px] hover:bg-slate-50/50 transition">
                                    <span class="text-slate-500" x-text="key"></span>
                                    <div class="flex items-center gap-1.5 font-mono font-semibold text-slate-800">
                                        <span x-text="val"></span>
                                        <button type="button"
                                                x-show="(drawer.copyableKeys && drawer.copyableKeys.includes(key)) || key.includes('IP') || key.includes('MAC')"
                                                @click="copyToClipboard(val, key)"
                                                class="text-slate-400 hover:text-cyan-600 cursor-pointer"
                                                title="{{ __('Copy') }}">
                                            <i class="far fa-copy text-[10px]"></i>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div x-show="drawer.items && drawer.items.length > 0" class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="text-xs font-bold text-slate-900 leading-tight">{{ __('Connected Subscribers & ONTs') }}</h4>
                                <span class="text-[10px] text-slate-500 font-normal" x-html="formatShowingDrawerOnus()"></span>
                            </div>
                        </div>
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <div class="relative flex-1">
                                <i class="fas fa-search absolute left-2.5 top-2.5 text-slate-400 text-[10px]"></i>
                                <input type="text" x-model="drawer.searchQuery" placeholder="{{ __('Search MAC, Name, Model...') }}" class="w-full pl-7 pr-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-800" />
                            </div>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="drawer.statusFilter = 'all'"
                                        class="px-2 py-1 rounded text-[10px] font-medium transition cursor-pointer border"
                                        :class="drawer.statusFilter === 'all' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">{{ __('All') }}</button>
                                <button type="button" @click="drawer.statusFilter = 'online'"
                                        class="px-2 py-1 rounded text-[10px] font-medium transition cursor-pointer border"
                                        :class="drawer.statusFilter === 'online' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">{{ __('Online') }}</button>
                                <button type="button" @click="drawer.statusFilter = 'offline'"
                                        class="px-2 py-1 rounded text-[10px] font-medium transition cursor-pointer border"
                                        :class="drawer.statusFilter === 'offline' ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">{{ __('Offline') }}</button>
                            </div>
                        </div>
                        <div class="space-y-1.5 max-h-72 overflow-y-auto pr-0.5">
                            <template x-for="item in filteredDrawerItems" :key="item.id || item.mac_address">
                                <div class="p-2.5 rounded-lg bg-white border border-slate-200 hover:border-cyan-300 hover:shadow-xs transition space-y-1.5">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full shrink-0" :class="item.status === 'online' ? 'bg-emerald-500 animate-pulse' : 'bg-rose-400'"></span>
                                            <span class="font-bold text-slate-900 text-xs truncate" x-text="item.name"></span>
                                            <span x-show="item.pon_name" class="px-1.5 py-0.2 bg-cyan-50 text-cyan-700 rounded text-[9px] font-mono border border-cyan-200/60" x-text="item.pon_name"></span>
                                        </div>
                                        <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold border shrink-0"
                                              :class="{
                                                  'bg-emerald-50 text-emerald-700 border-emerald-200': item.rx_power_dbm !== null && item.rx_power_dbm >= -20,
                                                  'bg-amber-50 text-amber-700 border-amber-200': item.rx_power_dbm !== null && item.rx_power_dbm >= -26 && item.rx_power_dbm < -20,
                                                  'bg-rose-50 text-rose-700 border-rose-200': item.status !== 'online' || (item.rx_power_dbm !== null && item.rx_power_dbm < -26),
                                                  'bg-slate-100 text-slate-500 border-slate-200': item.rx_power_dbm === null
                                              }"
                                              x-text="item.rx_power_dbm !== null ? (item.rx_power_dbm + ' dBm') : (item.status === 'online' ? i18n.online : i18n.los)"></span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2 text-[10px] text-slate-500 font-mono pt-1 border-t border-slate-100">
                                        <div class="flex items-center gap-1 truncate"><i class="fas fa-fingerprint text-[9px] text-slate-400"></i><span class="truncate" x-text="item.mac_address || i18n.noMac"></span></div>
                                        <div class="flex items-center justify-end gap-1 text-slate-600"><i class="fas fa-ruler-horizontal text-[9px] text-slate-400"></i><span x-text="item.distance_m ? (item.distance_m + 'm') : '-'"></span></div>
                                    </div>
                                    <div x-show="item.pppoe_username || item.desc" class="flex items-center justify-between text-[10px] text-slate-600 bg-slate-50 px-2 py-1 rounded">
                                        <span class="truncate text-cyan-800 font-medium" x-text="item.pppoe_username ? (i18n.pppoePrefix + item.pppoe_username) : (item.desc || '')"></span>
                                        <a :href="`/admin/network/onu?search=${encodeURIComponent(item.mac_address || item.name)}`" class="text-cyan-600 hover:text-cyan-800 font-semibold shrink-0">{{ __('Diagnose') }} →</a>
                                    </div>
                                </div>
                            </template>
                            <div x-show="filteredDrawerItems.length === 0" class="p-6 text-center text-slate-400 bg-white rounded-lg border border-slate-200">
                                <i class="fas fa-search text-xl text-slate-300 mb-1"></i>
                                <p class="text-xs text-slate-600 font-medium">{{ __('No matching subscribers found') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-3.5 bg-white border-t border-slate-200 flex items-center justify-between gap-2">
                    <button type="button" @click="closeDrawer()" class="px-3.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-medium transition cursor-pointer">{{ __('Close') }}</button>
                    <a :href="drawer.link || '#'" class="flex-1 py-1.5 px-3 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 text-center">
                        <i class="fas fa-external-link-alt text-[10px]"></i>
                        <span x-text="drawer.linkText || i18n.configureInModule"></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
<script>
function networkMapManager() {
    return {
        i18n: {
            statusOnlineUpper: @js(__('ONLINE')),
            statusOfflineUpper: @js(__('OFFLINE')),
            percentOnline: @js(__(':pct% Online', ['pct' => '__PCT__'])),
            showingDrawerOnus: @js(__('Showing :filtered of :total ONUs', ['filtered' => '__FILTERED__', 'total' => '__TOTAL__'])),
            online: @js(__('Online')),
            los: @js(__('LOS')),
            noMac: @js(__('No MAC')),
            pppoePrefix: @js(__('PPPoE') . ': '),
            configureInModule: @js(__('Configure in Module')),
            coreGatewayRouter: @js(__('Core Gateway Router')),
            connectedOlts: @js(__('Connected OLTs')),
            totalOnus: @js(__('Total ONUs')),
            onlineActive: @js(__('Online Active')),
            cpuLoad: @js(__('CPU Load')),
            deviceName: @js(__('Device Name')),
            managementIp: @js(__('Management IP')),
            hardwareModel: @js(__('Hardware Model')),
            systemUptime: @js(__('System Uptime')),
            running: @js(__('Running')),
            devicesCount: @js(__(':count Devices', ['count' => '__COUNT__'])),
            operationalStatus: @js(__('Operational Status')),
            manageRouterInModule: @js(__('Manage Router in Module')),
            distributionTier: @js(__('Distribution Tier')),
            offlineLos: @js(__('Offline / LOS')),
            ponPorts: @js(__('PON Ports')),
            oltName: @js(__('OLT Name')),
            brandAndModel: @js(__('Brand & Model')),
            uplinkGateway: @js(__('Uplink Gateway')),
            coreRouter: @js(__('Core Router')),
            ponCapacity: @js(__('PON Capacity')),
            activePortsCount: @js(__(':count Active Ports', ['count' => '__COUNT__'])),
            inspectOltAndPons: @js(__('Inspect OLT & PONs')),
            opticalDistributionChannel: @js(__('Optical Distribution Channel')),
            ponPort: @js(__('PON Port')),
            efficiency: @js(__('Efficiency')),
            channelName: @js(__('Channel Name')),
            parentOlt: @js(__('Parent OLT')),
            oltDistribution: @js(__('OLT Distribution')),
            oltManagementIp: @js(__('OLT Management IP')),
            totalSubscribers: @js(__('Total Subscribers')),
            endpointsCount: @js(__(':count Endpoints', ['count' => '__COUNT__'])),
            activePercent: @js(__(':count Active (:pct%)', ['count' => '__COUNT__', 'pct' => '__PCT__'])),
            portTechnology: @js(__('Port Technology')),
            viewAllChannelOnus: @js(__('View All Channel ONUs')),
            valueLabel: @js(__('Value')),
            copiedToClipboard: @js(__(':label copied to clipboard!', ['label' => '__LABEL__'])),
            failedToCopy: @js(__('Failed to copy')),
            topologyRefreshed: @js(__('Network topology data refreshed.')),
            coordinatesSaved: @js(__('Coordinates saved successfully.')),
            coordsSaveFailed: @js(__('Failed to save coordinates.')),
            selectGpsType: @js(__('Select device type first')),
            mapSearch: @js(__('Search nodes on map...'))
        },

        activeTab: 'map',
        isRefreshing: false,
        searchQuery: '',

        // ===== MAP STATE =====
        map: null,
        clusterGroup: null,
        layerGroups: { router: null, olt: null, onu: null },
        mapNodesData: [],
        mapNodeCount: 0,
        basemap: 'street',
        baseLayers: {},
        layerVisible: { router: true, olt: true, onu: true },
        mapSearch: '',
        mapSearchResults: [],
        gpsMode: false,
        gpsType: 'router',
        gpsTarget: null,
        mapInitialized: false,
        setCenterMode: false,
        showOnlyUnlocated: false,
        tenantCenter: @js($mapCenter ?? ['lat' => 23.8103, 'lng' => 90.4125, 'zoom' => 13, 'source' => 'default']),

        toast: { show: false, message: '', type: 'success', timer: null },
        showToast(message, type = 'success') {
            this.toast.message = message;
            this.toast.type = type;
            this.toast.show = true;
            if (this.toast.timer) clearTimeout(this.toast.timer);
            this.toast.timer = setTimeout(() => { this.toast.show = false; }, 3500);
        },

        // ===== INIT =====
        initMapData() {
            this.mapNodesData = @js($mapNodes ?? []);
            this.mapNodeCount = this.mapNodesData.length;
            // Wait for DOM to render the tab
            this.$nextTick(() => this.initMap());
        },

        switchTab(tab) {
            this.activeTab = tab;
            if (tab === 'map') {
                this.$nextTick(() => {
                    if (!this.mapInitialized) {
                        this.initMap();
                    } else {
                        setTimeout(() => this.map.invalidateSize(), 100);
                    }
                });
            }
        },

        initMap() {
            if (this.mapInitialized) return;
            const canvas = this.$refs.mapCanvas;
            if (!canvas) return;

            // Dynamic tenant center
            this.map = L.map(canvas, {
                center: [this.tenantCenter.lat, this.tenantCenter.lng],
                zoom: this.tenantCenter.zoom,
                zoomControl: true,
            });

            // Base layers
            const GOOGLE_LAYERS = {
                hybrid:    'https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}',
                street:    'https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
                satellite: 'https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}',
            };

            this.baseLayers = {
                hybrid: L.tileLayer(GOOGLE_LAYERS.hybrid, {
                    attribution: '&copy; Google Maps',
                    maxZoom: 20,
                    subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                }),
                street: L.tileLayer(GOOGLE_LAYERS.street, {
                    attribution: '&copy; Google Maps',
                    maxZoom: 20,
                    subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                }),
                satellite: L.tileLayer(GOOGLE_LAYERS.satellite, {
                    attribution: '&copy; Google Maps',
                    maxZoom: 20,
                    subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                }),
                dark: L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
                    attribution: '&copy; CartoDB',
                    maxZoom: 19,
                }),
            };
            this.baseLayers.hybrid.addTo(this.map);
            this.basemap = 'hybrid';

            // Layer groups per type
            this.layerGroups.router = L.layerGroup().addTo(this.map);
            this.layerGroups.olt    = L.layerGroup().addTo(this.map);
            this.layerGroups.onu    = L.markerClusterGroup({
                maxClusterRadius: 60,
                iconCreateFunction: (cluster) => {
                    const n = cluster.getChildCount();
                    return L.divIcon({
                        className: '',
                        html: `<div class="nm-cluster" style="width:36px;height:36px;">${n}</div>`,
                        iconSize: [36, 36],
                    });
                },
            }).addTo(this.map);

            this.renderNodes();

            // Fit bounds to all real nodes
            this.fitToNodes();

            // Map click for GPS placement
            this.map.on('click', (e) => {
                if (this.setCenterMode) {
                    this.handleSetCenterClick(e);
                } else {
                    this.handleMapClick(e);
                }
            });

            // Invalidate on resize
            setTimeout(() => this.map.invalidateSize(), 200);

            this.mapInitialized = true;
        },

        renderNodes() {
            this.layerGroups.router.clearLayers();
            this.layerGroups.olt.clearLayers();
            this.layerGroups.onu.clearLayers();

            this.mapNodesData.forEach(node => {
                if (this.showOnlyUnlocated && node.has_real_coords) return;
                const marker = L.marker([node.lat, node.lng], {
                    icon: this.getIcon(node),
                    draggable: true,
                });
                marker.on('click', () => this.onNodeClick(node));
                marker.on('dragend', (e) => this.onMarkerDragEnd(node, e));
                marker.bindTooltip(`${node.name}`, { direction: 'top', offset: [0, -20] });

                const group = this.layerGroups[node.type];
                if (group) group.addLayer(marker);
            });
        },

        getIcon(node) {
            if (!node.has_real_coords) {
                return L.divIcon({
                    className: 'nm-pin',
                    html: `<div class="nm-pin-unlocated" title="No coordinates set"><i class="fas fa-question"></i></div>`,
                    iconSize: [30, 30],
                    iconAnchor: [15, 15],
                    popupAnchor: [0, -16],
                });
            }
            const statusColors = {
                online: '#16a34a',
                offline: '#dc2626',
                warning: '#f59e0b',
            };
            const color = statusColors[node.status] || '#94a3b8';
            const pulse = node.status === 'offline' ? 'nm-pin-pulse' : '';

            if (node.type === 'router') {
                return L.divIcon({
                    className: 'nm-pin',
                    html: `<div class="nm-pin-inner nm-pin-router ${pulse}" style="position:relative;">
                              <i class="fas fa-server"></i>
                           </div>`,
                    iconSize: [38, 38],
                    iconAnchor: [19, 19],
                    popupAnchor: [0, -20],
                });
            }
            if (node.type === 'olt') {
                return L.divIcon({
                    className: 'nm-pin',
                    html: `<div class="nm-pin-inner nm-pin-olt ${pulse}" style="position:relative;">
                              <i class="fas fa-ethernet"></i>
                           </div>`,
                    iconSize: [34, 34],
                    iconAnchor: [17, 17],
                    popupAnchor: [0, -18],
                });
            }
            return L.divIcon({
                className: 'nm-pin',
                html: `<div class="nm-pin-inner nm-pin-onu ${pulse}" style="color:${color}; position:relative;">
                          <i class="fas fa-wifi" style="font-size:11px; color:${color};"></i>
                       </div>`,
                iconSize: [24, 24],
                iconAnchor: [12, 24],
                popupAnchor: [0, -24],
            });
        },

        onNodeClick(node) {
            if (node.type === 'router' || node.type === 'olt') {
                // Reuse existing drawer for router/olt
                const topologyData = this.findInTopology(node.type, node.id);
                if (topologyData) {
                    this.inspectNode(node.type, topologyData);
                    return;
                }
            }
            // Fallback: show popup
            this.showNodePopup(node);
        },

        findInTopology(type, id) {
            const topo = @js($topology ?? []);
            for (const router of topo) {
                if (type === 'router' && router.id === id) return router;
                if (type === 'olt' && router.olts) {
                    for (const olt of router.olts) {
                        if (olt.id === id) return olt;
                    }
                }
            }
            return null;
        },

        showNodePopup(node) {
            const geo = node.geo;
            const areaHtml = geo && geo.display && geo.display !== 'Unknown area'
                ? `<tr><td>Area</td><td style="font-size:10px;line-height:1.3;">
                     ${this.escapeHtml(geo.village || geo.thana || '')}
                     ${geo.thana && geo.thana !== (geo.village || '') ? '<br>🏛️ ' + this.escapeHtml(geo.thana) : ''}
                     ${geo.district ? '<br>🗺️ ' + this.escapeHtml(geo.district) : ''}
                   </td></tr>`
                : '';

            const rx = node.rx !== null && node.rx !== undefined ? `${node.rx} dBm` : '—';
            const dist = node.distance ? `${node.distance}m` : '—';
            const html = `
                <div class="nm-pop">
                    <h6>${this.escapeHtml(node.name)}</h6>
                    <div class="sub">${this.escapeHtml(node.code || '')}</div>
                    <table>
                        <tr><td>Type</td><td>${node.type.toUpperCase()}</td></tr>
                        <tr><td>Status</td><td style="color:${node.status==='online'?'#16a34a':'#dc2626'};font-weight:700;">${node.status.toUpperCase()}</td></tr>
                        ${node.subtitle ? `<tr><td>Info</td><td>${this.escapeHtml(node.subtitle)}</td></tr>` : ''}
                        ${areaHtml}
                        ${node.type === 'onu' ? `
                            <tr><td>Rx Power</td><td>${rx}</td></tr>
                            <tr><td>Distance</td><td>${dist}</td></tr>
                        ` : ''}
                    </table>
                    <div class="acts">
                        <a href="${node.detail_url}" target="_blank">Inspect →</a>
                    </div>
                </div>
            `;
            L.popup({ maxWidth: 280 }).setLatLng([node.lat, node.lng]).setContent(html).openOn(this.map);
        },

        escapeHtml(str) {
            return String(str || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        },

        async onMarkerDragEnd(node, e) {
            const { lat, lng } = e.target.getLatLng();
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            this.showToast('🔍 ' + '{{ __("Detecting area...") }}', 'info');
            const geo = await this.reverseGeocode(lat, lng);

            const areaLine = `📍 ${geo.village || geo.thana || '?'}\n🏛️ ${geo.thana || geo.district || '?'}\n🗺️ ${geo.district || geo.division || '?'}`;
            const coordsLine = `Lat: ${lat.toFixed(5)}\nLng: ${lng.toFixed(5)}`;

            const ok = confirm(
                `${node.name}\n\n` +
                `${areaLine}\n\n` +
                `${coordsLine}\n\n` +
                '{{ __("Save this location?") }}'
            );

            if (!ok) {
                this.renderNodes();
                this.showToast('{{ __("Cancelled") }}', 'info');
                return;
            }

            fetch('{{ route('tenant.network.map.update-coordinates') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ type: node.type, id: node.id, latitude: lat, longitude: lng }),
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        node.lat = lat;
                        node.lng = lng;
                        node.has_real_coords = true;
                        node.geo = geo;
                        this.renderNodes();
                        this.showToast(`✅ ${node.name} → ${geo.display}`, 'success');
                    } else {
                        this.showToast(this.i18n.coordsSaveFailed, 'error');
                    }
                })
                .catch(() => this.showToast(this.i18n.coordsSaveFailed, 'error'));
        },

        setBasemap(name) {
            if (!this.mapInitialized) return;
            Object.keys(this.baseLayers).forEach(k => {
                if (this.map.hasLayer(this.baseLayers[k])) this.map.removeLayer(this.baseLayers[k]);
            });
            this.baseLayers[name].addTo(this.map);
            this.basemap = name;
        },

        syncLayerVisibility() {
            if (!this.mapInitialized) return;
            ['router', 'olt', 'onu'].forEach(t => {
                const group = this.layerGroups[t];
                if (this.layerVisible[t]) {
                    if (!this.map.hasLayer(group)) group.addTo(this.map);
                } else {
                    if (this.map.hasLayer(group)) this.map.removeLayer(group);
                }
            });
        },

        runMapSearch() {
            const q = (this.mapSearch || '').trim().toLowerCase();
            if (q.length < 2) { this.mapSearchResults = []; return; }
            this.mapSearchResults = this.mapNodesData
                .filter(n =>
                    (n.name && n.name.toLowerCase().includes(q)) ||
                    (n.code && n.code.toLowerCase().includes(q)) ||
                    (n.subtitle && n.subtitle.toLowerCase().includes(q))
                )
                .slice(0, 8);
        },

        flyToNode(node) {
            if (!this.mapInitialized) return;
            this.map.flyTo([node.lat, node.lng], 17, { duration: 1 });
            this.mapSearchResults = [];
            this.mapSearch = '';
            setTimeout(() => this.onNodeClick(node), 1100);
        },

        fitToNodes() {
            if (!this.mapInitialized) return;
            const realNodes = this.mapNodesData.filter(n => n.has_real_coords === true);
            if (realNodes.length === 0) {
                this.map.setView([this.tenantCenter.lat, this.tenantCenter.lng], this.tenantCenter.zoom);
                return;
            }
            const bounds = L.latLngBounds(realNodes.map(n => [n.lat, n.lng]));
            if (bounds.isValid()) {
                this.map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
            }
        },

        get unlocatedCount() {
            return this.mapNodesData.filter(n => !n.has_real_coords).length;
        },

        toggleSetCenter() {
            if (this.setCenterMode) {
                this.setCenterMode = false;
                this.$refs.mapShell?.classList.remove('nm-set-center');
                return;
            }
            this.gpsMode = false;
            this.gpsTarget = null;
            this.setCenterMode = true;
            this.$refs.mapShell?.classList.add('nm-set-center');
            this.showToast('{{ __("Click anywhere on the map to set as your default center") }}', 'info');
        },

        handleSetCenterClick(e) {
            const { lat, lng } = e.latlng;
            const zoom = this.map.getZoom();
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            fetch('{{ route('tenant.network.map.update-center') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ latitude: lat, longitude: lng, zoom: zoom }),
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        this.tenantCenter = { lat, lng, zoom, source: 'tenant' };
                        this.setCenterMode = false;
                        this.$refs.mapShell?.classList.remove('nm-set-center');
                        this.showToast('{{ __("Default center saved!") }}', 'success');
                    } else {
                        this.showToast('{{ __("Failed to save center") }}', 'error');
                    }
                })
                .catch(() => this.showToast('{{ __("Failed to save center") }}', 'error'));
        },

        toggleUnlocatedFilter() {
            this.showOnlyUnlocated = !this.showOnlyUnlocated;
            if (this.mapInitialized) {
                if (this.showOnlyUnlocated) {
                    const unlocated = this.mapNodesData.filter(n => !n.has_real_coords);
                    if (unlocated.length > 0) {
                        const bounds = L.latLngBounds(unlocated.map(n => [n.lat, n.lng]));
                        if (bounds.isValid()) {
                            this.map.fitBounds(bounds, { padding: [40, 40], maxZoom: 16 });
                        }
                    }
                } else {
                    this.fitToNodes();
                }
                this.renderNodes();
            }
        },

        toggleFullscreen() {
            const el = this.$refs.mapShell;
            if (!document.fullscreenElement) {
                el.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
            setTimeout(() => { if (this.map) this.map.invalidateSize(); }, 300);
        },

        toggleGpsPlacement() {
            if (this.gpsMode) {
                this.gpsMode = false;
                this.gpsTarget = null;
                return;
            }
            this.gpsMode = true;
            this.promptPlacement();
            // Also try GPS geolocation for current position first
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        if (this.mapInitialized) this.map.setView([pos.coords.latitude, pos.coords.longitude], 16);
                    },
                    () => {},
                    { timeout: 4000 }
                );
            }
        },

        promptPlacement() {
            const typeLabel = this.gpsType.toUpperCase();
            const candidates = this.mapNodesData.filter(n => n.type === this.gpsType);
            this.gpsTarget = candidates[0] || null;
            if (!this.gpsTarget) {
                this.showToast(`No ${typeLabel} nodes available`, 'error');
                this.gpsMode = false;
            }
        },

        async reverseGeocode(lat, lng) {
            try {
                const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=16&addressdetails=1&accept-language=bn,en`;
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) throw new Error('geocode failed');
                const data = await res.json();
                const a = data.address || {};

                const village  = a.village || a.hamlet || a.suburb || a.neighbourhood || '';
                const union    = a.city_district || a.municipality || a.county || '';
                const thana    = a.town || a.city || a.state_district || '';
                const district = a.state_district || a.state || '';
                const division = a.region || '';

                const parts = [village, union, thana, district, division].filter(Boolean);
                const shortArea = parts.slice(0, 3).join(', ');

                return {
                    village, union, thana, district, division,
                    display: shortArea || 'Unknown area',
                    full: data.display_name || '',
                };
            } catch (e) {
                return { display: 'Unknown area', village: '', union: '', thana: '', district: '', division: '' };
            }
        },

        async handleMapClick(e) {
            if (this.setCenterMode) return;
            if (!this.gpsMode || !this.gpsTarget) return;

            const { lat, lng } = e.latlng;
            const node = this.gpsTarget;
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            this.showToast('🔍 ' + '{{ __("Detecting area...") }}', 'info');
            const geo = await this.reverseGeocode(lat, lng);

            const areaLine = `📍 ${geo.village || geo.thana || '?'}\n🏛️ ${geo.thana || geo.district || '?'}\n🗺️ ${geo.district || geo.division || '?'}`;
            const coordsLine = `Lat: ${lat.toFixed(5)}\nLng: ${lng.toFixed(5)}`;

            const ok = confirm(
                `Place "${node.name}" here?\n\n` +
                `${areaLine}\n\n` +
                `${coordsLine}`
            );

            if (!ok) {
                this.showToast('{{ __("Cancelled") }}', 'info');
                return;
            }

            fetch('{{ route('tenant.network.map.update-coordinates') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ type: node.type, id: node.id, latitude: lat, longitude: lng }),
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        node.lat = lat;
                        node.lng = lng;
                        node.has_real_coords = true;
                        node.geo = geo;
                        this.renderNodes();
                        this.showToast(`✅ ${node.name} → ${geo.display}`, 'success');
                        this.gpsMode = false;
                        this.gpsTarget = null;
                    } else {
                        this.showToast(this.i18n.coordsSaveFailed, 'error');
                    }
                })
                .catch(() => this.showToast(this.i18n.coordsSaveFailed, 'error'));
        },

        // ===== EXISTING DRAWER LOGIC (unchanged) =====
        drawer: {
            open: false, title: '', subtitle: '', typeBadge: '', nodeType: '',
            status: 'online', iconBg: 'bg-cyan-600 text-white', iconClass: 'fas fa-server',
            stats: [], onlinePercent: 100, details: {}, copyableKeys: [], items: [],
            searchQuery: '', statusFilter: 'all', link: '#', linkText: '',
        },

        formatShowingDrawerOnus() {
            const filtered = `<span class="font-bold text-slate-800">${this.filteredDrawerItems.length}</span>`;
            const total = `<span class="font-bold text-slate-800">${(this.drawer.items || []).length}</span>`;
            return this.i18n.showingDrawerOnus.replace('__FILTERED__', filtered).replace('__TOTAL__', total);
        },

        get filteredDrawerItems() {
            if (!this.drawer.items || !Array.isArray(this.drawer.items)) return [];
            let list = this.drawer.items;
            if (this.drawer.statusFilter === 'online') list = list.filter(i => i.status === 'online');
            else if (this.drawer.statusFilter === 'offline') list = list.filter(i => i.status !== 'online');
            if (this.drawer.searchQuery?.trim()) {
                const q = this.drawer.searchQuery.toLowerCase().trim();
                list = list.filter(i => {
                    const fields = [i.name, i.mac_address, i.pppoe_username, i.desc, i.pon_name];
                    return fields.some(f => (f || '').toLowerCase().includes(q));
                });
            }
            return list;
        },

        inspectNode(type, data, parentData = null) {
            this.drawer.open = true;
            this.drawer.searchQuery = '';
            this.drawer.statusFilter = 'all';
            this.drawer.nodeType = type;

            if (type === 'router') {
                let allRouterOnus = [], totalOnus = 0, onlineOnus = 0;
                if (data.olts && Array.isArray(data.olts)) {
                    data.olts.forEach(olt => {
                        if (olt.pon_ports && Array.isArray(olt.pon_ports)) {
                            olt.pon_ports.forEach(pon => {
                                if (pon.onus && Array.isArray(pon.onus)) {
                                    pon.onus.forEach(onu => {
                                        allRouterOnus.push(onu); totalOnus++;
                                        if (onu.status === 'online') onlineOnus++;
                                    });
                                }
                            });
                        }
                    });
                }
                const offlineOnus = totalOnus - onlineOnus;
                const onlineRatio = totalOnus > 0 ? Math.round((onlineOnus / totalOnus) * 100) : 100;
                this.drawer.title = data.name;
                this.drawer.subtitle = this.i18n.coreGatewayRouter + ' • ' + (data.model || 'MikroTik CCR/RB');
                this.drawer.status = data.status || 'online';
                this.drawer.iconBg = 'bg-blue-600 text-white';
                this.drawer.iconClass = 'fas fa-server';
                this.drawer.onlinePercent = onlineRatio;
                this.drawer.stats = [
                    { label: this.i18n.connectedOlts, value: (data.olts ? data.olts.length : 0), color: 'text-blue-600' },
                    { label: this.i18n.totalOnus, value: totalOnus, color: 'text-slate-800' },
                    { label: this.i18n.onlineActive, value: onlineOnus, color: 'text-emerald-600' },
                    { label: this.i18n.cpuLoad, value: (data.cpu_load || 12) + '%', color: 'text-amber-600' },
                ];
                this.drawer.copyableKeys = [this.i18n.managementIp];
                this.drawer.details = {
                    [this.i18n.deviceName]: data.name,
                    [this.i18n.managementIp]: data.ip_address,
                    [this.i18n.hardwareModel]: data.model || 'MikroTik RouterOS',
                    [this.i18n.cpuLoad]: (data.cpu_load || 12) + '%',
                    [this.i18n.systemUptime]: data.uptime || this.i18n.running,
                    [this.i18n.connectedOlts]: this.i18n.devicesCount.replace('__COUNT__', (data.olts ? data.olts.length : 0)),
                    [this.i18n.operationalStatus]: (data.status === 'offline' ? this.i18n.statusOfflineUpper : this.i18n.statusOnlineUpper),
                };
                this.drawer.items = allRouterOnus;
                this.drawer.link = `/admin/network/mikrotik/${data.id}`;
                this.drawer.linkText = this.i18n.manageRouterInModule;

            } else if (type === 'olt') {
                let allOltOnus = [];
                let totalOnus = data.total_onus || 0;
                let onlineOnus = data.online_onus || 0;
                if (data.pon_ports && Array.isArray(data.pon_ports)) {
                    data.pon_ports.forEach(pon => {
                        if (pon.onus && Array.isArray(pon.onus)) pon.onus.forEach(o => allOltOnus.push(o));
                    });
                    if (totalOnus === 0) totalOnus = allOltOnus.length;
                    if (onlineOnus === 0) onlineOnus = allOltOnus.filter(o => o.status === 'online').length;
                } else if (data.onus && Array.isArray(data.onus)) {
                    allOltOnus = data.onus;
                }
                const offlineOnus = totalOnus - onlineOnus;
                const onlineRatio = totalOnus > 0 ? Math.round((onlineOnus / totalOnus) * 100) : 0;
                this.drawer.title = data.name;
                this.drawer.subtitle = (data.brand || 'OLT') + ' ' + (data.model || '') + ' • ' + this.i18n.distributionTier;
                this.drawer.status = data.status || 'online';
                this.drawer.iconBg = 'bg-purple-600 text-white';
                this.drawer.iconClass = 'fas fa-network-wired';
                this.drawer.onlinePercent = onlineRatio;
                this.drawer.stats = [
                    { label: this.i18n.totalOnus, value: totalOnus, color: 'text-slate-800' },
                    { label: this.i18n.onlineActive, value: onlineOnus, color: 'text-emerald-600' },
                    { label: this.i18n.offlineLos, value: offlineOnus, color: 'text-rose-600' },
                    { label: this.i18n.ponPorts, value: data.total_pon_ports || (data.pon_ports ? data.pon_ports.length : 8), color: 'text-purple-600' },
                ];
                this.drawer.copyableKeys = [this.i18n.managementIp];
                this.drawer.details = {
                    [this.i18n.oltName]: data.name,
                    [this.i18n.managementIp]: data.ip_address,
                    [this.i18n.brandAndModel]: (data.brand || '') + ' ' + (data.model || ''),
                    [this.i18n.uplinkGateway]: (data.router ? data.router.name : this.i18n.coreRouter),
                    [this.i18n.ponCapacity]: this.i18n.activePortsCount.replace('__COUNT__', (data.total_pon_ports || (data.pon_ports ? data.pon_ports.length : 8))),
                    [this.i18n.operationalStatus]: (data.status === 'offline' ? this.i18n.statusOfflineUpper : this.i18n.statusOnlineUpper),
                };
                this.drawer.items = allOltOnus;
                this.drawer.link = `/admin/network/olt/${data.id}`;
                this.drawer.linkText = this.i18n.inspectOltAndPons;

            } else if (type === 'pon') {
                const totalOnus = data.total_onus || (data.onus ? data.onus.length : 0);
                const onlineOnus = data.online_onus !== undefined ? data.online_onus : (data.onus ? data.onus.filter(o => o.status === 'online').length : 0);
                const offlineOnus = data.offline_onus !== undefined ? data.offline_onus : (totalOnus - onlineOnus);
                const onlineRatio = totalOnus > 0 ? Math.round((onlineOnus / totalOnus) * 100) : 0;
                this.drawer.title = (parentData?.name ? (parentData.name + ' - ') : '') + data.name;
                this.drawer.subtitle = this.i18n.opticalDistributionChannel + ' • ' + (parentData?.brand || this.i18n.ponPort);
                this.drawer.status = data.status || (onlineOnus > 0 ? 'online' : (totalOnus === 0 ? 'online' : 'offline'));
                this.drawer.iconBg = 'bg-cyan-600 text-white';
                this.drawer.iconClass = 'fas fa-ethernet';
                this.drawer.onlinePercent = onlineRatio;
                this.drawer.stats = [
                    { label: this.i18n.totalOnus, value: totalOnus, color: 'text-slate-800' },
                    { label: this.i18n.onlineActive, value: onlineOnus, color: 'text-emerald-600' },
                    { label: this.i18n.offlineLos, value: offlineOnus, color: 'text-rose-600' },
                    { label: this.i18n.efficiency, value: onlineRatio + '%', color: 'text-cyan-600' },
                ];
                this.drawer.copyableKeys = [this.i18n.oltManagementIp];
                this.drawer.details = {
                    [this.i18n.channelName]: data.name,
                    [this.i18n.parentOlt]: (parentData?.name || this.i18n.oltDistribution),
                    [this.i18n.oltManagementIp]: (parentData?.ip_address || '-'),
                    [this.i18n.totalSubscribers]: this.i18n.endpointsCount.replace('__COUNT__', totalOnus),
                    [this.i18n.onlineActive]: this.i18n.activePercent.replace('__COUNT__', onlineOnus).replace('__PCT__', onlineRatio),
                    [this.i18n.portTechnology]: (parentData?.brand?.includes('EPON') ? 'EPON 1.25G' : 'GPON 2.5G / EPON'),
                };
                this.drawer.items = data.onus || [];
                this.drawer.link = `/admin/network/onu?search=${encodeURIComponent(data.name)}`;
                this.drawer.linkText = this.i18n.viewAllChannelOnus;
            }
        },

        closeDrawer() { this.drawer.open = false; },

        copyToClipboard(text, label = null) {
            if (!text) return;
            const displayLabel = label || this.i18n.valueLabel;
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(() => {
                    this.showToast(this.i18n.copiedToClipboard.replace('__LABEL__', displayLabel), 'success');
                });
            } else {
                const t = document.createElement('textarea');
                t.value = text; t.style.position = 'fixed'; t.style.left = '-999999px';
                document.body.appendChild(t); t.focus(); t.select();
                try {
                    document.execCommand('copy');
                    this.showToast(this.i18n.copiedToClipboard.replace('__LABEL__', displayLabel), 'success');
                } catch { this.showToast(this.i18n.failedToCopy, 'error'); }
                t.remove();
            }
        },

        async refreshData() {
            this.isRefreshing = true;
            setTimeout(() => {
                this.isRefreshing = false;
                this.showToast(this.i18n.topologyRefreshed, 'success');
                window.location.reload();
            }, 700);
        },
    };
}
</script>
@endpush