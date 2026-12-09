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
    <section x-ref="diagramViewport" class="relative overflow-auto bg-white border border-slate-200 rounded-md p-2 sm:p-3 min-h-[420px]" @pointerdown="startPan($event)" @pointermove="movePan($event)" @pointerup="endPan()" @pointercancel="endPan()" @pointerleave="endPan()">
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-[10px] text-slate-500" x-text="selectedPort ? `${selectedOlt?.name || labels.unknown} / ${selectedPort.name}` : labels.unknown"></span>
            <div class="flex items-center gap-1" @pointerdown.stop>
                <button type="button" class="diagram-tool" @click="zoomOut()" aria-label="{{ __('Zoom out') }}">−</button><span class="min-w-10 text-center text-[10px]" x-text="`${Math.round(zoom * 100)}%`"></span><button type="button" class="diagram-tool" @click="zoomIn()" aria-label="{{ __('Zoom in') }}">+</button><button type="button" class="diagram-tool" @click="resetView()">{{ __('Reset') }}</button><button type="button" class="diagram-tool" @click="toggleFullscreen()">{{ __('Fullscreen') }}</button>
            </div>
        </div>
        <div x-ref="diagramSurface" class="relative min-w-[980px] min-h-[360px] origin-top-left" :style="`transform: translate(${panX}px, ${panY}px) scale(${zoom}); width: 100%;`">
            <svg x-ref="connectionSvg" x-html="lineMarkup()" class="absolute inset-0 w-full h-full pointer-events-none z-0" aria-hidden="true"></svg>
            <div class="relative z-10 grid grid-cols-[180px_250px_220px_minmax(300px,1fr)] gap-8 items-start">
                <div class="diagram-tree-column">
                    <h2 class="diagram-column-title">{{ __('MikroTik Router') }}</h2>
                    <template x-for="item in visibleRouters" :key="item.id ?? item.name">
                        <button type="button" :data-node-id="`router-${item.id ?? 'unassigned'}`" @click="choose('routers', item)" :aria-pressed="selectedRouter === item" :class="selectedRouter === item ? 'border-cyan-600 bg-cyan-50' : 'border-slate-200 bg-white'" class="network-node mt-12 w-full border p-2 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-cyan-600"><div class="text-[10px] font-bold text-slate-900 truncate" x-text="item.name || labels.unknown"></div><div class="text-[9px] text-slate-500 font-mono truncate" x-text="item.serial_number || labels.notAvailable"></div><div class="mt-2 flex items-center gap-2"><img src="{{ asset('images/mikrotik-hex-router.png') }}" alt="{{ __('MikroTik Router') }}" class="w-20 h-12 object-contain"><span class="status-dot" :class="statusDot(item.status)"></span><span class="text-[9px]" :class="statusTone(item.status)" x-text="statusLabel(item.status)"></span></div></button>
                    </template>
                    <p x-show="!visibleRouters.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p>
                </div>
                <div class="diagram-tree-column"><h2 class="diagram-column-title">{{ __('OLTs') }}</h2><div class="space-y-2 mt-8"><template x-for="item in visibleOlts" :key="item.id"><button type="button" :data-node-id="`olt-${item.id}`" :data-parent-id="`router-${selectedRouter?.id ?? 'unassigned'}`" @click="choose('olts', item)" :aria-pressed="selectedOlt === item" :class="selectedOlt === item ? 'border-cyan-600 bg-cyan-50' : 'border-slate-200 bg-white'" class="network-node w-full border p-2 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-cyan-600"><div class="flex items-center gap-2"><img src="{{ asset('images/network-olt.png') }}" alt="{{ __('OLT') }}" class="w-16 h-9 object-contain"><span class="truncate text-[10px] font-bold" x-text="item.name || labels.unknown"></span></div><div class="mt-1 flex justify-between text-[9px]"><span class="font-mono truncate" x-text="item.serial_number || labels.notAvailable"></span><span class="flex items-center gap-1" :class="statusTone(item.status)"><span class="status-dot" :class="statusDot(item.status)"></span><span x-text="statusLabel(item.status)"></span></span></div></button></template><p x-show="!visibleOlts.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p></div></div>
                <div class="diagram-tree-column"><h2 class="diagram-column-title">{{ __('PON Ports') }}</h2><div class="space-y-2 mt-8"><template x-for="item in visiblePorts" :key="item.name"><button type="button" :data-node-id="`pon-${item.name}`" :data-parent-id="`olt-${selectedOlt?.id}`" @click="choose('ports', item)" :aria-pressed="selectedPort === item" :class="selectedPort === item ? 'border-cyan-600 bg-cyan-50' : 'border-slate-200 bg-white'" class="network-node w-full border p-2 text-left flex items-center gap-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-cyan-600"><img src="{{ asset('images/network-pon.png') }}" alt="{{ __('PON') }}" class="w-10 h-10 object-contain"><span class="truncate text-[10px] font-bold" x-text="item.name"></span><span class="ml-auto text-[9px] font-mono" x-text="`${item.online}/${item.total}`"></span></button></template><p x-show="!visiblePorts.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p></div></div>
                <div class="diagram-tree-column"><h2 class="diagram-column-title">{{ __('ONUs / Customers') }}</h2><div class="space-y-2 mt-8"><template x-for="(item, index) in visibleOnus" :key="item.id"><button type="button" :data-node-id="`onu-${item.id}`" :data-parent-id="`pon-${selectedPort?.name}`" @click="openOnu(item)" class="network-node w-full border border-slate-200 bg-white p-2 text-left grid grid-cols-[24px_42px_minmax(0,1fr)_auto] items-center gap-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-cyan-600"><span class="text-[10px] text-slate-500" x-text="String(index + 1).padStart(2, '0')"></span><img src="{{ asset('images/network-onu.png') }}" alt="{{ __('ONU') }}" class="w-10 h-7 object-contain"><span class="truncate text-[10px] font-bold" x-text="item.customer_name || labels.unmapped"></span><span class="font-mono text-[9px]" x-text="item.rx_power_dbm == null ? labels.notAvailable : `${item.rx_power_dbm} dBm`"></span></button></template><p x-show="!visibleOnus.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p></div></div>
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
    .diagram-column-title { background: #059669; color: #fff; padding: 3px 6px; font-size: 10px; font-weight: 700; text-transform: uppercase; }
    .diagram-tool { border: 1px solid #cbd5e1; background: #fff; padding: 2px 6px; font-size: 10px; color: #334155; }
    .diagram-tool:hover { background: #f1f5f9; }
    .status-dot { width: 7px; height: 7px; border-radius: 9999px; display: inline-block; flex: 0 0 auto; }
    .status-dot-online { background: #16a34a; }
    .status-dot-offline { background: #dc2626; }
    .status-dot-warning { background: #f59e0b; }
    .status-dot-unknown { background: #94a3b8; }
    @media (min-width: 768px) {
        .diagram-tree-column:not(:first-child) { position: relative; }
        .diagram-tree-column:not(:first-child)::before { content: ''; position: absolute; top: 50%; left: -32px; width: 30px; border-top: 1px solid #16a34a; }
    }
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
        recalculateLines() { const surface = this.$refs.diagramSurface; if (!surface) return; const base = surface.getBoundingClientRect(); const lines = []; const add = (parentKind, parentId, children, childKind) => { const parent = this.node(parentKind, parentId); if (!parent) return; const p = parent.getBoundingClientRect(); const x1 = p.right - base.left; const y1 = p.top - base.top + p.height / 2; children.forEach(child => { const childId = childKind === 'onu' ? child.id : childKind === 'pon' ? child.name : child.id; const el = this.node(childKind, childId); if (!el) return; const c = el.getBoundingClientRect(); const x2 = c.left - base.left; const y2 = c.top - base.top + c.height / 2; const mid = x1 + Math.max(12, (x2 - x1) / 2); lines.push({key: `${parentKind}-${parentId}-${childKind}-${childId}`, path: `M ${x1} ${y1} H ${mid} V ${y2} H ${x2}`, color: this.lineColor(child.status)}); }); }; if (this.selectedRouter) add('router', this.selectedRouter.id ?? 'unassigned', this.visibleOlts, 'olt'); if (this.selectedOlt) add('olt', this.selectedOlt.id, this.visiblePorts, 'pon'); if (this.selectedPort) add('pon', this.selectedPort.name, this.visibleOnus, 'onu'); this.lines = lines; },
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
