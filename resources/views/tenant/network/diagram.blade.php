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
        <div x-ref="diagramSurface" class="relative min-w-[1040px] min-h-[420px] origin-top-left" :style="`transform: translate(${panX}px, ${panY}px) scale(${zoom}); width: 1040px;`">
            <svg x-ref="connectionSvg" x-html="lineMarkup()" class="absolute inset-0 w-full h-full pointer-events-none z-0" aria-hidden="true"></svg>
            <div class="relative z-10 grid grid-cols-[135px_185px_190px_480px] gap-6 items-center py-4 px-3">
                <div class="diagram-tree-column flex flex-col justify-center gap-3">
                    <template x-for="(item, index) in visibleRouters" :key="item.id ?? item.name">
                        <button type="button" :data-node-id="`router-${item.id ?? 'unassigned'}`" @click="choose('routers', item)" :aria-pressed="selectedRouter === item" :class="selectedRouter === item ? 'ring-2 ring-cyan-500' : ''" class="network-node reference-router">
                            <div class="reference-header">
                                <span x-text="String(index + 1).padStart(2, '0')"></span>
                                <span class="truncate" x-text="item.name || labels.unknown"></span>
                            </div>
                            <div class="reference-body">
                                <span class="status-dot" :class="statusDot(item.status)"></span>
                                <img src="{{ asset('images/mikrotik-hex-router.png') }}" alt="{{ __('MikroTik Router') }}">
                            </div>
                        </button>
                    </template>
                    <p x-show="!visibleRouters.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p>
                </div>
                <div class="diagram-tree-column">
                    <div class="sr-only">{{ __('OLTs') }}</div>
                    <div class="space-y-2.5">
                        <template x-for="(item, index) in visibleOlts" :key="item.id">
                            <button type="button" :data-node-id="`olt-${item.id}`" :data-parent-id="`router-${selectedRouter?.id ?? 'unassigned'}`" @click="choose('olts', item)" :aria-pressed="selectedOlt === item" :class="selectedOlt === item ? 'ring-2 ring-cyan-500' : ''" class="network-node reference-olt">
                                <div class="reference-header">
                                    <span x-text="String(index + 1).padStart(2, '0')"></span>
                                    <span class="truncate" x-text="item.name || labels.unknown"></span>
                                </div>
                                <div class="reference-body">
                                    <span class="status-dot" :class="statusDot(item.status)"></span>
                                    <img src="{{ asset('images/network-olt.png') }}" alt="{{ __('OLT') }}">
                                </div>
                            </button>
                        </template>
                        <p x-show="!visibleOlts.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p>
                    </div>
                </div>
                <div class="diagram-tree-column">
                    <div class="sr-only">{{ __('PON Ports') }}</div>
                    <div class="space-y-2.5">
                        <template x-for="item in visiblePorts" :key="item.name">
                            <button type="button" :data-node-id="`pon-${item.name}`" :data-parent-id="`olt-${selectedOlt?.id}`" @click="choose('ports', item)" :aria-pressed="selectedPort === item" :class="selectedPort === item ? 'ring-2 ring-cyan-500' : ''" class="network-node reference-pon">
                                <div class="reference-pon-icon">
                                    <img src="{{ asset('images/network-pon.png') }}" alt="{{ __('PON') }}">
                                </div>
                                <div class="reference-pon-bar">
                                    <span class="font-semibold text-[11px]" x-text="item.name"></span>
                                    <span class="font-semibold text-[11px]" x-text="`${item.online}/${item.total}`"></span>
                                </div>
                            </button>
                        </template>
                        <p x-show="!visiblePorts.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p>
                    </div>
                </div>
                <div class="diagram-tree-column">
                    <div class="sr-only">{{ __('ONUs / Customers') }}</div>
                    <div x-ref="onuScroll" @scroll="recalculateLines()" class="max-h-[380px] overflow-y-auto pr-1.5 space-y-2 diagram-onu-scroll">
                        <template x-for="(item, index) in visibleOnus" :key="item.id">
                            <button type="button" :data-node-id="`onu-${item.id}`" :data-parent-id="`pon-${selectedPort?.name}`" @click="openOnu(item)" class="network-node reference-onu">
                                <span class="reference-onu-index" x-text="String(index + 1).padStart(2, '0')"></span>
                                <img src="{{ asset('images/network-onu.png') }}" alt="{{ __('ONU') }}">
                                <span class="truncate px-2 text-[11px] font-semibold text-slate-800 uppercase" x-text="item.customer_name || labels.unmapped"></span>
                                <span class="reference-rx" x-text="item.rx_power_dbm == null ? labels.notAvailable : `${item.rx_power_dbm} dBm`"></span>
                            </button>
                        </template>
                        <p x-show="!visibleOnus.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="bg-white rounded-md border border-slate-200">
        <h2 class="p-2 text-xs font-semibold">{{ __('ONUs') }} <span x-text="selectedPort?.name || ''"></span></h2>
        <div class="overflow-x-auto m-[3px]">
            <table class="saas-table w-full whitespace-nowrap text-xs">
                <thead><tr>@foreach(['ONU ID','Customer','PPPoE Username','MAC Address','Status','RX Power','Distance','Last Sync'] as $label)<th class="text-center">{{ __($label) }}</th>@endforeach</tr></thead>
                <tbody><template x-for="onu in visibleOnus" :key="onu.id"><tr><td x-text="onu.onu_id ?? labels.notAvailable"></td><td x-text="onu.customer_name ? `${onu.customer_name} (${onu.customer_code})` : labels.notAvailable"></td><td x-text="onu.pppoe_username || labels.notAvailable"></td><td x-text="onu.mac_address || labels.notAvailable"></td><td class="text-center" x-text="statusLabel(onu.status)"></td><td class="font-mono text-right" x-text="onu.rx_power_dbm == null ? labels.notAvailable : `${onu.rx_power_dbm} dBm`"></td><td class="text-right" x-text="onu.distance_m == null ? labels.notAvailable : `${onu.distance_m} m`"></td><td x-text="onu.last_sync_at || labels.notAvailable"></td></tr></template>
                <tr x-show="!visibleOnus.length"><td colspan="8" class="text-center text-slate-500">{{ __('No records found for this module.') }}</td></tr></tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('styles')
<style>
    .diagram-tree-column { min-width: 0; }
    .reference-router, .reference-olt, .reference-pon, .reference-onu { border: 1px solid #94a3b8; background: #fff; display: block; width: 100%; text-align: left; padding: 0; }
    .reference-header { background: #009b63; color: #fff; min-height: 20px; padding: 2px 6px; display: flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 700; }
    .reference-body { min-height: 44px; padding: 4px 8px; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .reference-router .reference-body img { width: 82px; height: 34px; object-fit: contain; }
    .reference-olt .reference-body img { width: 120px; height: 34px; object-fit: contain; }
    .reference-pon { min-height: 42px; display: grid; grid-template-columns: 44px minmax(0, 1fr); align-items: stretch; }
    .reference-pon-icon { display: flex; align-items: center; justify-content: center; padding: 3px; background: #fff; }
    .reference-pon-icon img { width: 34px; height: 30px; object-fit: contain; }
    .reference-pon-bar { background: #009b63; color: #fff; display: flex; align-items: center; justify-content: space-between; padding: 0 10px; gap: 8px; }
    .reference-onu { min-height: 38px; display: grid; grid-template-columns: 34px 56px minmax(0, 1fr) 84px; align-items: center; }
    .reference-onu img { width: 48px; height: 28px; object-fit: contain; justify-self: center; }
    .reference-onu-index, .reference-rx { background: #009b63; color: #fff; height: 100%; min-height: 38px; display: flex; align-items: center; justify-content: center; padding: 0 6px; font-size: 11px; font-weight: 600; }
    .reference-rx { justify-content: flex-end; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 10px; padding: 0 8px; }
    .diagram-onu-scroll::-webkit-scrollbar { width: 6px; }
    .diagram-onu-scroll::-webkit-scrollbar-track { background: #f1f5f9; }
    .diagram-onu-scroll::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 3px; }
    .diagram-tool { border: 1px solid #cbd5e1; background: #fff; padding: 2px 6px; font-size: 10px; color: #334155; }
    .diagram-tool:hover { background: #f1f5f9; }
    .status-dot { width: 16px; height: 16px; border-radius: 9999px; display: inline-block; flex: 0 0 auto; }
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
        detailUrlTemplate: @js(route('tenant.network.onu.show', ['onu' => '__ONU_ID__'])),
        labels: {online: @js(__('Online')), offline: @js(__('Offline')), los: @js(__('LOS')), unknown: @js(__('Not checked')), notAvailable: @js(__('N/A')), unmapped: @js(__('Unmapped ONU'))},
        init() { this.selectFirst(); this.timer = setInterval(() => { if (!document.hidden) this.reload(); }, 60000); this.$nextTick(() => { this.resizeObserver = new ResizeObserver(() => this.recalculateLines()); this.resizeObserver.observe(this.$refs.diagramSurface); this.resizeHandler = () => this.recalculateLines(); window.addEventListener('resize', this.resizeHandler); }); },
        destroy() { clearInterval(this.timer); this.resizeObserver?.disconnect(); if (this.resizeHandler) window.removeEventListener('resize', this.resizeHandler); },
        statusLabel(status) { return this.labels[status] || status || this.labels.unknown; },
        statusTone(status) { return ['online'].includes(status) ? 'text-emerald-700' : ['offline', 'los', 'error', 'disconnected'].includes(status) ? 'text-rose-700' : ['unregistered', 'warning'].includes(status) ? 'text-amber-700' : 'text-slate-500'; },
        statusDot(status) { return ['online'].includes(status) ? 'status-dot-online' : ['offline', 'los', 'error', 'disconnected'].includes(status) ? 'status-dot-offline' : ['unregistered', 'warning'].includes(status) ? 'status-dot-warning' : 'status-dot-unknown'; },
        lineColor(status) { return ['online'].includes(status) ? '#16a34a' : ['offline', 'los', 'error', 'disconnected'].includes(status) ? '#dc2626' : ['unregistered', 'warning'].includes(status) ? '#f59e0b' : '#94a3b8'; },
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
        recalculateLines() { const surface = this.$refs.diagramSurface; if (!surface) return; const base = surface.getBoundingClientRect(); const scale = this.zoom || 1; const onuBox = this.$refs.onuScroll?.getBoundingClientRect(); const lines = []; const add = (parentKind, parentId, children, childKind) => { const parent = this.node(parentKind, parentId); if (!parent) return; const p = parent.getBoundingClientRect(); const x1 = (p.right - base.left) / scale; const y1 = (p.top - base.top + p.height / 2) / scale; children.forEach(child => { const childId = childKind === 'onu' ? child.id : childKind === 'pon' ? child.name : child.id; const el = this.node(childKind, childId); if (!el) return; const c = el.getBoundingClientRect(); if (childKind === 'onu' && onuBox && (c.bottom < onuBox.top || c.top > onuBox.bottom)) return; const x2 = (c.left - base.left) / scale; const y2 = (c.top - base.top + c.height / 2) / scale; const mid = x1 + Math.max(10, (x2 - x1) / 2); lines.push({key: `${parentKind}-${parentId}-${childKind}-${childId}`, path: `M ${x1} ${y1} H ${mid} V ${y2} H ${x2}`, color: this.lineColor(child.status)}); }); }; if (this.selectedRouter) add('router', this.selectedRouter.id ?? 'unassigned', this.visibleOlts, 'olt'); if (this.selectedOlt) add('olt', this.selectedOlt.id, this.visiblePorts, 'pon'); if (this.selectedPort) add('pon', this.selectedPort.name, this.visibleOnus, 'onu'); this.lines = lines; },
        openOnu(item) { if (item?.id) window.location.href = this.detailUrlTemplate.replace('__ONU_ID__', item.id); },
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
