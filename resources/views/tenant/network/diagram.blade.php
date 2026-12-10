@extends('tenant.layouts.app')
@section('title', __('Network Diagram'))

@section('content')
<div x-data="networkDiagram(@js($data))" class="space-y-2">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white border border-slate-200 rounded-md p-[5px] sm:p-2.5">
        <h1 class="flex items-center gap-2 font-semibold text-sm text-slate-800 whitespace-nowrap"><i class="fas fa-project-diagram text-cyan-600"></i>{{ __('Network Diagram') }}</h1>
        <div class="grid grid-cols-2 sm:flex gap-2">
            <button type="button" @click="reload()" :disabled="busy" class="h-[34px] px-3 rounded-md bg-cyan-600 text-white text-xs whitespace-nowrap"><i class="fas fa-sync" :class="{'fa-spin': busy}"></i> {{ __('Refresh') }}</button>
            <a href="{{ route('tenant.network.map') }}" class="h-[34px] px-3 rounded-md border border-slate-200 flex items-center justify-center text-xs whitespace-nowrap">{{ __('Network Map') }}</a>
        </div>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        @foreach(['routers' => ['Routers','fa-server'], 'olts' => ['OLTs','fa-ethernet'], 'ports' => ['Detected PON Ports','fa-network-wired'], 'online' => ['Online ONUs','fa-check-circle'], 'offline' => ['Offline / LOS','fa-exclamation-circle'], 'customers' => ['Bound Customers','fa-users']] as $key => [$label, $icon])
            <div class="bg-white rounded-lg border border-slate-200 p-2 flex items-center justify-between gap-2"><div class="min-w-0"><div class="uppercase text-[10px] text-slate-500 truncate">{{ __($label) }}</div><div class="font-bold font-mono text-sm" x-text="metrics.{{ $key }}"></div></div><span class="w-7 h-7 shrink-0 rounded-md bg-cyan-50 text-cyan-700 flex items-center justify-center"><i class="fas {{ $icon }}"></i></span></div>
        @endforeach
    </div>
    <div class="bg-white border rounded-md border-slate-200 p-2 flex flex-wrap items-center gap-2">
        <input type="search" x-model="query" @input="selectFirst()" aria-label="{{ __('Search') }}" placeholder="{{ __('Search device, customer or PPPoE') }}" class="flex-1 min-w-0 h-[34px] rounded-md border border-slate-300 px-2 text-xs">
        <label class="flex items-center gap-2 text-xs whitespace-nowrap"><input type="checkbox" x-model="problems" @change="selectFirst()"> {{ __('Problems only') }}</label>
        <span class="text-xs text-slate-500" x-text="updated"></span>
    </div>
    <p x-show="failed" x-cloak role="alert" class="text-xs text-rose-700">{{ __('Failed to refresh network data.') }}</p>
    <section x-ref="diagramViewport" class="relative overflow-auto bg-white border border-slate-400 rounded-md p-2 min-h-[440px]" @pointerdown="startPan($event)" @pointermove="movePan($event)" @pointerup="endPan()" @pointercancel="endPan()" @pointerleave="endPan()">
        <div class="flex justify-end gap-1 mb-1" @pointerdown.stop>
            <button type="button" class="diagram-tool" @click="zoomOut()" aria-label="{{ __('Zoom out') }}">−</button><span class="min-w-10 text-center text-[10px]" x-text="`${Math.round(zoom * 100)}%`"></span><button type="button" class="diagram-tool" @click="zoomIn()" aria-label="{{ __('Zoom in') }}">+</button><button type="button" class="diagram-tool" @click="resetView()">{{ __('Reset') }}</button><button type="button" class="diagram-tool" @click="toggleFullscreen()">{{ __('Fullscreen') }}</button>
        </div>
        <div x-ref="diagramSurface" class="relative w-full min-w-[1020px] min-h-[380px] origin-top-left" :style="`transform: translate(${panX}px, ${panY}px) scale(${zoom});`">
            <svg x-ref="connectionSvg" x-html="lineMarkup()" class="absolute inset-0 w-full h-full pointer-events-none z-0" aria-hidden="true"></svg>
            <div class="relative z-10 grid grid-cols-[140px_170px_200px_minmax(380px,1fr)] gap-8 items-start py-3 px-3">
                <div class="diagram-tree-column self-center flex flex-col justify-center gap-2">
                    <template x-for="(item, index) in visibleRouters" :key="item.id ?? item.name">
                        <button type="button" :data-node-id="`router-${item.id ?? 'unassigned'}`" @click="choose('routers', item)" :aria-pressed="selectedRouter === item" :class="[selectedRouter === item ? 'ring-2 ring-cyan-500' : '', nodeToneClass(item.status)]" class="network-node reference-router">
                            <div class="reference-header">
                                <span x-text="String(index + 1).padStart(2, '0')"></span>
                                <span class="truncate" x-text="item.name || labels.unknown"></span>
                            </div>
                            <div class="reference-body">
                                <div class="reference-dot-cell"><span class="status-dot" :class="statusDot(item.status)"></span></div>
                                <div class="reference-img-cell"><img src="{{ asset('images/mikrotik-hex-router.png') }}" alt="{{ __('MikroTik Router') }}"></div>
                            </div>
                        </button>
                    </template>
                    <p x-show="!visibleRouters.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p>
                </div>
                <div class="diagram-tree-column">
                    <div class="sr-only">{{ __('OLTs') }}</div>
                    <div class="space-y-1.5">
                        <template x-for="(item, index) in visibleOlts" :key="item.id">
                            <button type="button" :data-node-id="`olt-${item.id}`" :data-parent-id="`router-${selectedRouter?.id ?? 'unassigned'}`" @click="choose('olts', item)" :aria-pressed="selectedOlt === item" :class="[selectedOlt === item ? 'ring-2 ring-cyan-500' : '', nodeToneClass(item.status)]" class="network-node reference-olt">
                                <div class="reference-header">
                                    <span x-text="String(index + 1).padStart(2, '0')"></span>
                                    <span class="truncate" x-text="item.name || labels.unknown"></span>
                                </div>
                                <div class="reference-body">
                                    <div class="reference-dot-cell"><span class="status-dot" :class="statusDot(item.status)"></span></div>
                                    <div class="reference-img-cell"><img src="{{ asset('images/network-olt.png') }}" alt="{{ __('OLT') }}"></div>
                                </div>
                            </button>
                        </template>
                        <p x-show="!visibleOlts.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p>
                    </div>
                </div>
                <div class="diagram-tree-column">
                    <div class="sr-only">{{ __('PON Ports') }}</div>
                    <div class="space-y-1.5">
                        <template x-for="item in visiblePorts" :key="item.name">
                            <button type="button" :data-node-id="`pon-${item.name}`" :data-parent-id="`olt-${selectedOlt?.id}`" @click="choose('ports', item)" :aria-pressed="selectedPort === item" :class="[selectedPort === item ? 'ring-2 ring-cyan-500' : '', portToneClass(item)]" class="network-node reference-pon">
                                <div class="reference-pon-icon">
                                    <img src="{{ asset('images/network-pon.png') }}" alt="{{ __('PON') }}">
                                </div>
                                <div class="reference-pon-bar">
                                    <span class="font-semibold text-[10px]" x-text="item.name"></span>
                                    <span class="font-semibold text-[10px]" x-text="`${item.online}/${item.total}`"></span>
                                </div>
                            </button>
                        </template>
                        <p x-show="!visiblePorts.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p>
                    </div>
                </div>
                <div class="diagram-tree-column">
                    <div class="sr-only">{{ __('ONUs / Customers') }}</div>
                    <div x-ref="onuScroll" @scroll="recalculateLines()" class="max-h-[360px] overflow-y-auto pr-1.5 space-y-2 diagram-onu-scroll">
                        <template x-for="(item, index) in visibleOnus" :key="item.id">
                            <button type="button" :data-node-id="`onu-${item.id}`" :data-parent-id="`pon-${selectedPort?.name}`" @click="openOnu(item)" :class="nodeToneClass(item.status)" class="network-node reference-onu">
                                <span class="reference-onu-index" x-text="String(index + 1).padStart(2, '0')"></span>
                                <img src="{{ asset('images/network-onu.png') }}" alt="{{ __('ONU') }}">
                                <span class="reference-onu-cell font-mono text-slate-600" :title="item.customer_code || labels.notAvailable" x-text="item.customer_code || labels.notAvailable"></span>
                                <span class="reference-onu-cell font-semibold text-slate-800 uppercase" :title="item.customer_name || labels.unmapped" x-text="item.customer_name || labels.unmapped"></span>
                                <span class="reference-onu-cell text-slate-600" :title="item.customer_area || labels.notAvailable" x-text="item.customer_area || labels.notAvailable"></span>
                                <span class="reference-onu-cell font-mono text-slate-700 text-center" :title="item.distance_m != null ? `${item.distance_m} m` : labels.notAvailable" x-text="item.distance_m != null ? `${item.distance_m} m` : labels.notAvailable"></span>
                                <span class="reference-rx" :class="rxBadgeClass(item)" x-text="item.rx_power_dbm == null ? labels.notAvailable : `${item.rx_power_dbm} dBm`"></span>
                            </button>
                        </template>
                        <p x-show="!visibleOnus.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div x-show="onuModalOpen" x-cloak @keydown.escape.window="closeOnuModal()" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-[1px] p-4" role="dialog" aria-modal="true" aria-labelledby="onu-detail-modal-title">
        <div @click.outside="closeOnuModal()" class="w-full max-w-lg rounded-xl bg-white shadow-xl border border-slate-200 overflow-hidden">
            <div class="flex items-center justify-between px-4 py-3 border-b border-slate-200 bg-slate-50">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0" :class="statusDot(onuDetail?.status)"></span>
                    <h3 id="onu-detail-modal-title" class="text-sm font-semibold text-slate-800 truncate" x-text="onuTitle(onuDetail)"></h3>
                </div>
                <button type="button" @click="closeOnuModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-md" aria-label="{{ __('Close') }}">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="p-4 space-y-3 text-xs">
                <div x-show="onuLoading" class="flex items-center gap-2 text-slate-500 py-2">
                    <i class="fas fa-spinner fa-spin"></i>
                    <span>{{ __('Loading...') }}</span>
                </div>
                <div x-show="onuError" class="rounded-md bg-rose-50 border border-rose-200 text-rose-700 px-3 py-2">
                    {{ __('Failed to load live ONU details. Showing cached diagram data.') }}
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-md border border-slate-200 p-2.5 bg-slate-50/50">
                        <div class="text-[10px] uppercase text-slate-400 font-semibold">{{ __('Status') }}</div>
                        <div class="mt-0.5 font-semibold" :class="statusTone(onuDetail?.status)" x-text="statusLabel(onuDetail?.status)"></div>
                    </div>
                    <div class="rounded-md border border-slate-200 p-2.5 bg-slate-50/50">
                        <div class="text-[10px] uppercase text-slate-400 font-semibold">{{ __('RX Power') }}</div>
                        <div class="mt-0.5 font-mono font-semibold text-slate-800" x-text="(onuDetail?.rx_power_dbm ?? onuDetail?.rx_power) != null ? `${onuDetail?.rx_power_dbm ?? onuDetail?.rx_power} dBm` : labels.notAvailable"></div>
                    </div>
                    <div class="rounded-md border border-slate-200 p-2.5 bg-slate-50/50">
                        <div class="text-[10px] uppercase text-slate-400 font-semibold">{{ __('Customer') }}</div>
                        <div class="mt-0.5 font-medium text-slate-800 truncate" x-text="onuDetail?.customer_name || labels.unmapped"></div>
                    </div>
                    <div class="rounded-md border border-slate-200 p-2.5 bg-slate-50/50">
                        <div class="text-[10px] uppercase text-slate-400 font-semibold">{{ __('Area / Zone') }}</div>
                        <div class="mt-0.5 font-medium text-slate-800 truncate" x-text="onuDetail?.customer_area || labels.notAvailable"></div>
                    </div>
                    <div class="rounded-md border border-slate-200 p-2.5 bg-slate-50/50">
                        <div class="text-[10px] uppercase text-slate-400 font-semibold">{{ __('PPPoE Username') }}</div>
                        <div class="mt-0.5 font-mono text-slate-800 truncate" x-text="onuDetail?.pppoe_username || labels.notAvailable"></div>
                    </div>
                    <div class="rounded-md border border-slate-200 p-2.5 bg-slate-50/50">
                        <div class="text-[10px] uppercase text-slate-400 font-semibold">{{ __('MAC / Serial') }}</div>
                        <div class="mt-0.5 font-mono text-slate-800 truncate" x-text="onuDetail?.mac_address || onuDetail?.serial_number || labels.notAvailable"></div>
                    </div>
                    <div class="rounded-md border border-slate-200 p-2.5 bg-slate-50/50">
                        <div class="text-[10px] uppercase text-slate-400 font-semibold">{{ __('PON Port / ONU ID') }}</div>
                        <div class="mt-0.5 font-mono text-slate-800 truncate" x-text="`${selectedPort?.name || labels.notAvailable} / ${onuDetail?.onu_index ?? onuDetail?.onu_id ?? onuDetail?.id ?? labels.notAvailable}`"></div>
                    </div>
                    <div class="rounded-md border border-slate-200 p-2.5 bg-slate-50/50">
                        <div class="text-[10px] uppercase text-slate-400 font-semibold">{{ __('Distance') }}</div>
                        <div class="mt-0.5 font-mono text-slate-800" x-text="(onuDetail?.distance_m ?? onuDetail?.distance) != null ? `${onuDetail?.distance_m ?? onuDetail?.distance} m` : labels.notAvailable"></div>
                    </div>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 px-4 py-2.5 border-t border-slate-200 bg-slate-50">
                <button type="button" @click="closeOnuModal()" class="h-[34px] px-3 rounded-md border border-slate-300 bg-white text-slate-700 text-xs font-medium hover:bg-slate-100">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .diagram-tree-column { min-width: 0; }
    .reference-router, .reference-olt, .reference-pon, .reference-onu { border: 1px solid #009b63; background: #fff; display: block; width: 100%; text-align: left; padding: 0; }
    .reference-header { background: #009b63; color: #fff; min-height: 20px; padding: 1px 6px; display: flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 700; }
    .reference-body { height: 34px; display: grid; grid-template-columns: 28px minmax(0, 1fr); align-items: stretch; }
    .reference-dot-cell { display: flex; align-items: center; justify-content: center; border-right: 1px solid #86efac; }
    .reference-img-cell { overflow: hidden; display: flex; align-items: center; justify-content: center; padding: 1px 3px; }
    .reference-router .reference-img-cell img { width: 100%; height: 32px; object-fit: contain; transform: scale(1.35); }
    .reference-olt .reference-img-cell img { width: 100%; height: 32px; object-fit: cover; object-position: center; }
    .reference-pon { min-height: 40px; display: grid; grid-template-columns: 44px minmax(0, 1fr); align-items: stretch; }
    .reference-pon-icon { display: flex; align-items: center; justify-content: center; padding: 2px; background: #fff; overflow: hidden; }
    .reference-pon-icon img { width: 34px; height: 32px; object-fit: contain; transform: scale(1.25); }
    .reference-pon-bar { background: #009b63; color: #fff; display: flex; align-items: center; justify-content: space-between; padding: 0 10px; gap: 6px; font-size: 11px; }
    .reference-onu { min-height: 36px; display: grid; grid-template-columns: 34px 52px 68px minmax(110px, 1.2fr) minmax(85px, 1fr) 62px 82px; align-items: center; }
    .reference-onu img { width: 44px; height: 26px; object-fit: contain; transform: scale(1.25); justify-self: center; }
    .reference-onu-cell { border-left: 1px solid #e2e8f0; height: 100%; min-height: 36px; display: flex; align-items: center; padding: 0 6px; font-size: 10px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .reference-onu-index, .reference-rx { background: #009b63; color: #fff; height: 100%; min-height: 36px; display: flex; align-items: center; justify-content: center; padding: 0 8px; font-size: 11px; font-weight: 600; }
    .reference-rx { justify-content: flex-end; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11px; padding: 0 10px; }
    .network-node.node-offline { border-color: #dc2626; }
    .network-node.node-offline .reference-header, .network-node.node-offline .reference-pon-bar, .network-node.node-offline .reference-onu-index, .network-node.node-offline .reference-rx { background: #dc2626; }
    .network-node.node-offline .reference-dot-cell { border-right-color: #fca5a5; }
    .network-node.node-warning { border-color: #f59e0b; }
    .network-node.node-warning .reference-header, .network-node.node-warning .reference-pon-bar, .network-node.node-warning .reference-onu-index, .network-node.node-warning .reference-rx { background: #f59e0b; }
    .network-node.node-warning .reference-dot-cell { border-right-color: #fcd34d; }
    .network-node.node-unknown { border-color: #64748b; }
    .network-node.node-unknown .reference-header, .network-node.node-unknown .reference-pon-bar, .network-node.node-unknown .reference-onu-index, .network-node.node-unknown .reference-rx { background: #64748b; }
    .reference-rx.rx-good { background: #009b63 !important; color: #fff; }
    .reference-rx.rx-warning { background: #f59e0b !important; color: #fff; }
    .reference-rx.rx-critical { background: #dc2626 !important; color: #fff; }
    .reference-rx.rx-unknown { background: #64748b !important; color: #fff; }
    .network-node.node-unknown .reference-dot-cell { border-right-color: #cbd5e1; }
    .diagram-onu-scroll::-webkit-scrollbar { width: 6px; }
    .diagram-onu-scroll::-webkit-scrollbar-track { background: #f1f5f9; }
    .diagram-onu-scroll::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 3px; }
    .diagram-tool { border: 1px solid #cbd5e1; background: #fff; padding: 2px 6px; font-size: 10px; color: #334155; }
    .diagram-tool:hover { background: #f1f5f9; }
    .status-dot { width: 18px; height: 18px; border-radius: 9999px; display: inline-block; flex: 0 0 auto; }
    .status-dot-online { background: #00a65a; }
    .status-dot-offline { background: #e11d48; }
    .status-dot-warning { background: #f59e0b; }
    .status-dot-unknown { background: #94a3b8; }
</style>
@endpush

@push('scripts')
<script>
function networkDiagram(data) {
    return {
        routers: data.routers, metrics: data.metrics, query: '', problems: false, busy: false, failed: false, updated: '', timer: null,
        selectedRouter: null, selectedOlt: null, selectedPort: null, lines: [], zoom: 1, panX: 0, panY: 0, dragging: false, dragStart: null, resizeObserver: null, resizeHandler: null,
        onuModalOpen: false, onuLoading: false, onuError: false, onuDetail: null,
        detailUrlTemplate: @js(route('tenant.network.onu.show', ['onu' => '__ONU_ID__'])),
        signalThresholds: {goodMin: @js((float) config('onu.signal.good_min_dbm', -20)), warningMin: @js((float) config('onu.signal.warning_min_dbm', -26))},
        labels: {online: @js(__('Online')), offline: @js(__('Offline')), los: @js(__('LOS')), unknown: @js(__('Not checked')), notAvailable: @js(__('N/A')), unmapped: @js(__('Unmapped ONU'))},
        init() { this.selectFirst(); this.timer = setInterval(() => { if (!document.hidden) this.reload(); }, 60000); this.$nextTick(() => { this.resizeObserver = new ResizeObserver(() => this.recalculateLines()); this.resizeObserver.observe(this.$refs.diagramSurface); this.resizeHandler = () => this.recalculateLines(); window.addEventListener('resize', this.resizeHandler); }); },
        destroy() { clearInterval(this.timer); this.resizeObserver?.disconnect(); if (this.resizeHandler) window.removeEventListener('resize', this.resizeHandler); },
        statusLabel(status) { return this.labels[status] || status || this.labels.unknown; },
        statusTone(status) { return ['online'].includes(status) ? 'text-emerald-700' : ['offline', 'los', 'error', 'disconnected'].includes(status) ? 'text-rose-700' : ['unregistered', 'warning'].includes(status) ? 'text-amber-700' : 'text-slate-500'; },
        statusDot(status) { const s = String(status || '').toLowerCase().trim(); return ['online'].includes(s) ? 'status-dot-online' : ['offline', 'los', 'error', 'disconnected'].includes(s) ? 'status-dot-offline' : ['unregistered', 'warning'].includes(s) ? 'status-dot-warning' : 'status-dot-unknown'; },
        nodeToneClass(status) { const s = String(status || '').toLowerCase().trim(); return ['online'].includes(s) ? '' : ['offline', 'los', 'error', 'disconnected'].includes(s) ? 'node-offline' : ['unregistered', 'warning'].includes(s) ? 'node-warning' : 'node-unknown'; },
        rxBadgeClass(item) { const rx = item?.rx_power_dbm; if (rx === null || rx === undefined || Number(rx) === 0 || Number.isNaN(Number(rx))) return 'rx-unknown'; const val = Number(rx); if (val >= this.signalThresholds.goodMin) return 'rx-good'; if (val >= this.signalThresholds.warningMin) return 'rx-warning'; return 'rx-critical'; },
        onuTitle(item) { if (!item?.customer_name) return this.labels.unmapped; return item.customer_area ? `${item.customer_name} (${item.customer_area})` : item.customer_name; },
        portToneClass(port) { if (!port) return ''; if (port.total > 0 && port.online === 0) return 'node-offline'; if (port.total === 0) return 'node-unknown'; return ''; },
        lineColor(status) { const s = String(status || '').toLowerCase().trim(); return ['online'].includes(s) ? '#16a34a' : ['offline', 'los', 'error', 'disconnected'].includes(s) ? '#dc2626' : ['unregistered', 'warning'].includes(s) ? '#f59e0b' : '#94a3b8'; },
        matches(item) { const q = this.query.trim().toLowerCase(); return !q || Object.values(item || {}).some(v => typeof v === 'string' && v.toLowerCase().includes(q)); },
        isProblem(item) { return ['offline', 'los', 'unregistered', 'error', 'disconnected'].includes(item.status); },
        get visibleRouters() { return this.routers.filter(r => (!this.problems || this.isProblem(r) || r.olts.some(o => this.isProblem(o) || o.ports.some(p => p.onus.some(u => this.isProblem(u))))) && (this.matches(r) || r.olts.some(o => this.matches(o) || o.ports.some(p => this.matches(p) || p.onus.some(u => this.matches(u)))))); },
        get visibleOlts() { return (this.selectedRouter?.olts || []).filter(o => (!this.problems || this.isProblem(this.selectedRouter) || this.isProblem(o) || o.ports.some(p => p.onus.some(u => this.isProblem(u)))) && (this.matches(this.selectedRouter) || this.matches(o) || o.ports.some(p => this.matches(p) || p.onus.some(u => this.matches(u))))); },
        get visiblePorts() { return (this.selectedOlt?.ports || []).filter(p => (!this.problems || this.isProblem(this.selectedRouter) || this.isProblem(this.selectedOlt) || p.onus.some(u => this.isProblem(u))) && (this.matches(this.selectedRouter) || this.matches(this.selectedOlt) || this.matches(p) || p.onus.some(u => this.matches(u)))); },
        get visibleOnus() { return (this.selectedPort?.onus || []).filter(u => (!this.problems || this.isProblem(u)) && (this.matches(u) || this.matches(this.selectedPort) || this.matches(this.selectedOlt) || this.matches(this.selectedRouter))); },
        selectFirst() { this.choose('routers', this.visibleRouters[0] || null); },
        choose(level, item) { if (level === 'routers') { this.selectedRouter = item; this.selectedOlt = item ? (item.olts || [])[0] || null : null; this.selectedPort = this.selectedOlt ? (this.selectedOlt.ports || [])[0] || null : null; } else if (level === 'olts') { this.selectedOlt = item; this.selectedPort = item ? (item.ports || [])[0] || null : null; } else { this.selectedPort = item; } this.$nextTick(() => this.recalculateLines()); },
        node(kind, id) { return Array.from(this.$refs.diagramSurface?.querySelectorAll('[data-node-id]') || []).find(el => el.dataset.nodeId === `${kind}-${id}`); },
        lineMarkup() { return this.lines.map(line => `<path d="${line.path}" stroke="${line.color}" stroke-width="1.5" fill="none" stroke-linecap="round" stroke-linejoin="round"></path>`).join(''); },
        recalculateLines() { const surface = this.$refs.diagramSurface; if (!surface) return; const base = surface.getBoundingClientRect(); const scale = this.zoom || 1; const onuBox = this.$refs.onuScroll?.getBoundingClientRect(); const lines = []; const add = (parentKind, parentId, children, childKind) => { const parent = this.node(parentKind, parentId); if (!parent) return; const p = parent.getBoundingClientRect(); const x1 = (p.right - base.left) / scale; const y1 = (p.top - base.top + p.height / 2) / scale; children.forEach(child => { const childId = childKind === 'onu' ? child.id : childKind === 'pon' ? child.name : child.id; const el = this.node(childKind, childId); if (!el) return; const c = el.getBoundingClientRect(); if (childKind === 'onu' && onuBox && (c.bottom < onuBox.top || c.top > onuBox.bottom)) return; const x2 = (c.left - base.left) / scale; const y2 = (c.top - base.top + c.height / 2) / scale; const mid = x1 + Math.max(10, (x2 - x1) / 2); const stroke = childKind === 'pon' ? (child.online > 0 || child.total === 0 ? '#16a34a' : '#dc2626') : this.lineColor(child.status); lines.push({key: `${parentKind}-${parentId}-${childKind}-${childId}`, path: `M ${x1} ${y1} H ${mid} V ${y2} H ${x2}`, color: stroke}); }); }; if (this.selectedRouter) add('router', this.selectedRouter.id ?? 'unassigned', this.visibleOlts, 'olt'); if (this.selectedOlt) add('olt', this.selectedOlt.id, this.visiblePorts, 'pon'); if (this.selectedPort) add('pon', this.selectedPort.name, this.visibleOnus, 'onu'); this.lines = lines; },
        async openOnu(item) {
            if (!item?.id) return;
            this.onuDetail = { ...item };
            this.onuError = false;
            this.onuLoading = true;
            this.onuModalOpen = true;
            try {
                const response = await fetch(this.detailUrlTemplate.replace('__ONU_ID__', item.id), { headers: { 'Accept': 'application/json' } });
                if (!response.ok) throw new Error();
                const payload = await response.json();
                const remote = payload?.onu || payload?.data || payload;
                if (remote && typeof remote === 'object') {
                    this.onuDetail = { ...this.onuDetail, ...remote };
                }
            } catch {
                this.onuError = true;
            } finally {
                this.onuLoading = false;
            }
        },
        closeOnuModal() { this.onuModalOpen = false; },
        zoomIn() { this.zoom = Math.min(1.8, +(this.zoom + 0.1).toFixed(2)); this.$nextTick(() => this.recalculateLines()); },
        zoomOut() { this.zoom = Math.max(0.6, +(this.zoom - 0.1).toFixed(2)); this.$nextTick(() => this.recalculateLines()); },
        resetView() { this.zoom = 1; this.panX = 0; this.panY = 0; this.$nextTick(() => this.recalculateLines()); },
        toggleFullscreen() { const target = this.$refs.diagramViewport; document.fullscreenElement ? document.exitFullscreen() : target?.requestFullscreen(); },
        startPan(event) { if (event.target.closest('button')) return; this.dragging = true; this.dragStart = {x: event.clientX - this.panX, y: event.clientY - this.panY}; this.$refs.diagramViewport?.setPointerCapture?.(event.pointerId); },
        movePan(event) { if (!this.dragging || !this.dragStart) return; this.panX = event.clientX - this.dragStart.x; this.panY = event.clientY - this.dragStart.y; },
        endPan() { this.dragging = false; this.dragStart = null; },
        async reload() { if(this.busy) return; this.busy = true; this.failed = false; try { const response = await fetch(@js(route('tenant.network.diagram')), {headers: {'Accept':'application/json'}}); if(!response.ok) throw new Error(); const next = await response.json(); const r = this.selectedRouter?.id, o = this.selectedOlt?.id, p = this.selectedPort?.name; this.routers = next.routers; this.metrics = next.metrics; this.choose('routers', this.visibleRouters.find(v => v.id === r) || this.visibleRouters[0] || null); if (this.selectedRouter) this.choose('olts', this.selectedRouter.olts.find(v => v.id === o) || this.selectedRouter.olts[0] || null); if (this.selectedOlt) this.choose('ports', this.selectedOlt.ports.find(v => v.name === p) || this.selectedOlt.ports[0] || null); this.updated = new Date().toLocaleTimeString(); } catch {this.failed = true;} finally {this.busy = false;} }
    };
}
</script>
@endpush
