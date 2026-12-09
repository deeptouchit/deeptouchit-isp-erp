@extends('tenant.layouts.app')
@section('title', __('Network Diagram'))

@push('styles')
<style>
    .topology-stage { background: radial-gradient(circle at 4% 18%, #e8e7ff 0, transparent 31%), radial-gradient(circle at 88% 20%, #def8f2 0, transparent 35%), #f8fbfd; }
    .topology-card { transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease; }
    .topology-card:hover { transform: translateY(-1px); }
    .topology-card[aria-pressed="true"] { box-shadow: 0 0 0 2px rgba(8, 145, 178, .16), 0 8px 20px rgba(15, 23, 42, .06); }
    .topology-list { max-height: 420px; overflow-y: auto; scrollbar-width: thin; }
</style>
@endpush

@section('content')
<div x-data="networkDiagram(@js($data))" @resize.window="scheduleConnections()" class="space-y-2">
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
    <div x-ref="stage" @scroll.capture="scheduleConnections()" class="topology-stage relative isolate rounded-md border border-slate-200 p-2 sm:p-3">
        <svg x-show="connections.length" x-cloak class="pointer-events-none absolute inset-0 z-0 hidden lg:block" width="100%" height="100%" :viewBox="`0 0 ${connectionsSize.width} ${connectionsSize.height}`" preserveAspectRatio="none" aria-hidden="true">
            <template x-for="(line, index) in connections" :key="index"><path :d="line.path" :stroke="line.color" stroke-width="2" stroke-dasharray="2 7" stroke-linecap="round" fill="none" /></template>
        </svg>
        <div class="mb-3 flex flex-col sm:flex-row sm:items-center gap-2">
            <input type="search" x-model="query" @input="selectFirst()" aria-label="{{ __('Search') }}" placeholder="{{ __('Search device, customer or PPPoE') }}" class="w-full sm:max-w-sm h-[34px] rounded-md border border-slate-300 bg-white px-2.5 text-xs focus:ring-2 focus:ring-cyan-500">
            <label class="flex items-center gap-2 text-xs whitespace-nowrap"><input type="checkbox" x-model="problems" @change="selectFirst()"> {{ __('Problems only') }}</label>
            <span class="sm:ml-auto text-xs text-slate-500" x-text="updated"></span>
        </div>
        <p x-show="busy" x-cloak role="status" class="mb-2 text-xs text-cyan-700">{{ __('Loading...') }}</p>
        <p x-show="failed" x-cloak role="alert" class="mb-2 text-xs text-rose-700">{{ __('Failed to refresh network data.') }}</p>

        <div class="relative z-10 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-[72px_184px_210px_minmax(0,1fr)] 2xl:grid-cols-[72px_184px_210px_minmax(0,1fr)_220px] gap-2 lg:gap-3 items-start">
            <section class="hidden lg:flex items-center justify-center self-center" aria-label="{{ __('Internet') }}">
                <div x-ref="internetNode" class="w-[70px] h-[70px] rounded-full border-[5px] border-violet-200 bg-violet-600 shadow-lg shadow-violet-200/70 text-white flex flex-col items-center justify-center text-[10px] font-semibold">
                    <i class="fas fa-globe text-lg"></i><span>{{ __('Internet') }}</span>
                </div>
            </section>

            <section class="min-w-0" aria-label="{{ __('Routers') }}">
                <h2 class="mb-2 px-1 text-[10px] font-bold uppercase tracking-widest text-slate-500">{{ __('Routers') }}</h2>
                <div class="topology-list space-y-2 pr-4">
                    <template x-for="router in visibleRouters" :key="router.id ?? 'unassigned'">
                        <button type="button" @click="choose('routers', router)" :aria-pressed="selectedRouter === router" :data-diagram-router="router.id ?? 'unassigned'" class="topology-card relative w-full min-w-0 rounded-lg border bg-white p-2.5 text-left shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500" :class="toneBorder(router.status)">
                            <span class="flex items-center gap-2 min-w-0">
                                <span class="w-8 h-8 shrink-0 rounded-md flex items-center justify-center" :class="toneIcon(router.status)"><i class="fas fa-router text-xs"></i></span>
                                <span class="min-w-0 flex-1"><span class="block truncate text-xs font-bold text-slate-800" x-text="router.name"></span><span class="block truncate text-[10px] text-slate-500" x-text="format(labels.routerSummary, {count: router.olts.length, customers: routerCustomers(router)})"></span></span>
                            </span>
                            <span class="mt-1.5 ml-10 flex items-center gap-1 text-[10px] font-semibold" :class="toneText(router.status)"><span class="w-1.5 h-1.5 rounded-full bg-current"></span><span x-text="statusLabel(router.status)"></span></span>
                        </button>
                    </template>
                    <p x-show="!visibleRouters.length" x-cloak class="rounded-md border border-dashed border-slate-300 bg-white p-3 text-xs text-slate-500">{{ __('No routers found') }}</p>
                </div>
            </section>

            <section class="min-w-0" aria-label="{{ __('OLTs') }}">
                <h2 class="mb-2 px-1 text-[10px] font-bold uppercase tracking-widest text-slate-500">{{ __('OLTs') }} <span class="normal-case tracking-normal text-slate-700" x-text="selectedRouter ? labels.onDevice + ' ' + selectedRouter.name : ''"></span></h2>
                <div class="topology-list space-y-2 pr-4">
                    <template x-for="olt in visibleOlts" :key="olt.id">
                        <button type="button" @click="choose('olts', olt)" :aria-pressed="selectedOlt === olt" :data-diagram-olt="olt.id" class="topology-card relative w-full min-w-0 rounded-lg border bg-white p-2.5 text-left shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500" :class="toneBorder(olt.status)">
                            <span class="flex items-center gap-2 min-w-0">
                                <span class="w-9 h-9 shrink-0 rounded-full border-4 flex items-center justify-center text-[10px] font-bold" :class="toneIcon(olt.status)" x-text="oltOnlineShare(olt) === null ? '—' : oltOnlineShare(olt) + '%' "></span>
                                <span class="min-w-0 flex-1"><span class="block truncate text-xs font-bold text-slate-800" x-text="olt.name"></span><span class="block truncate text-[10px] text-slate-500" x-text="format(labels.oltSummary, {online: oltOnus(olt).filter(onu => isOnline(onu.status)).length, offline: oltOnus(olt).filter(onu => isProblem(onu)).length, customers: oltCustomers(olt)})"></span></span>
                            </span>
                            <span class="mt-1.5 ml-11 flex items-center gap-1 text-[10px] font-semibold" :class="toneText(olt.status)"><span class="w-1.5 h-1.5 rounded-full bg-current"></span><span x-text="statusLabel(olt.status)"></span><span x-show="olt.last_sync_at" class="ml-auto truncate font-normal text-slate-500" :title="olt.last_sync_at" x-text="labels.lastSync + ': ' + olt.last_sync_at"></span></span>
                        </button>
                    </template>
                    <p x-show="!visibleOlts.length" x-cloak class="rounded-md border border-dashed border-slate-300 bg-white p-3 text-xs text-slate-500" x-text="selectedRouter ? labels.noOlts : labels.selectRouter"></p>
                </div>
            </section>

            <section class="min-w-0" aria-label="{{ __('PON Ports') }}">
                <h2 class="mb-2 px-1 text-[10px] font-bold uppercase tracking-widest text-slate-500">{{ __('PON Ports') }} <span class="normal-case tracking-normal text-slate-700" x-text="selectedOlt ? labels.onDevice + ' ' + selectedOlt.name : ''"></span></h2>
                <div class="mb-2 flex items-center gap-2 text-[10px] text-slate-500"><span>{{ __('Router') }}</span><span class="min-w-0 flex-1 truncate rounded-md border border-slate-200 bg-white px-2 py-1 text-slate-700" x-text="selectedRouter?.name || labels.unknown"></span></div>
                <div class="topology-list grid grid-cols-2 sm:grid-cols-3 content-start gap-2 rounded-lg border border-emerald-500 bg-emerald-50/40 p-2 lg:min-h-[360px]">
                    <template x-for="port in visiblePorts" :key="port.name">
                        <button type="button" @click="choose('ports', port)" :aria-pressed="selectedPort === port" data-diagram-port class="topology-card topology-port relative w-full min-w-0 rounded-lg border border-slate-200 bg-white p-2 text-left shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                            <span class="flex items-center justify-between gap-2"><span class="truncate text-xs font-bold text-slate-800" x-text="port.name"></span><span class="shrink-0 text-[10px] font-semibold text-slate-500" x-text="labels.unknown" :title="labels.portHealthUnavailable"></span></span>
                            <span class="mt-1 flex items-end justify-between"><span class="font-mono text-sm font-bold text-slate-800" x-text="port.online + '/' + port.total"></span><span class="text-[10px]" :class="portOffline(port) ? 'text-rose-600' : 'text-slate-500'" x-text="portOffline(port) ? format(labels.portOfflineShort, {count: portOffline(port)}) : labels.onlineShare"></span></span>
                            <span class="mt-1 block h-1.5 rounded-full bg-slate-100 overflow-hidden"><span class="block h-full rounded-full bg-emerald-500" :style="{width: port.total ? Math.round(port.online / port.total * 100) + '%' : '0%'}"></span></span>
                        </button>
                    </template>
                    <p x-show="!visiblePorts.length" x-cloak class="col-span-full rounded-md border border-dashed border-slate-300 bg-white p-3 text-xs text-slate-500" x-text="selectedOlt ? labels.noPorts : labels.selectOlt"></p>
                </div>
            </section>

            <aside class="min-w-0 md:col-span-2 lg:col-start-2 lg:col-span-3 2xl:col-start-auto 2xl:col-span-1 rounded-md border border-slate-200 bg-white/80 p-2" aria-label="{{ __('Needs Attention') }}">
                <div class="mb-2 flex items-center justify-between gap-2 border-b border-slate-200 pb-2"><div><h2 class="text-xs font-bold text-slate-800"><i class="fas fa-triangle-exclamation mr-1 text-rose-500"></i>{{ __('Needs Attention') }}</h2><p class="text-[10px] text-slate-500">{{ __('Select an item to inspect') }}</p></div><span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700" x-text="attentionItems.length"></span></div>
                <div class="topology-list space-y-1.5">
                    <template x-for="(issue, index) in attentionItems" :key="issue.type + '-' + index">
                        <button type="button" @click="jumpTo(issue)" class="w-full rounded-md border-l-[3px] border-rose-500 bg-rose-50 p-2 text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500"><span class="block truncate text-[11px] font-semibold text-slate-800" x-text="issue.title"></span><span class="block truncate text-[10px] text-slate-500" x-text="issue.detail"></span></button>
                    </template>
                    <p x-show="!attentionItems.length" x-cloak class="rounded-md bg-emerald-50 p-3 text-xs text-emerald-700">{{ __('No network issues detected') }}</p>
                </div>
            </aside>
        </div>
        <div class="relative z-10 mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-slate-200 pt-2 text-[10px] text-slate-600">
            <span><span class="mr-1 inline-block h-1.5 w-1.5 rounded-full bg-emerald-500"></span>{{ __('Online') }}</span>
            <span><span class="mr-1 inline-block h-1.5 w-1.5 rounded-full bg-rose-500"></span>{{ __('Offline') }}</span>
            <span><span class="mr-1 inline-block h-1.5 w-1.5 rounded-full bg-slate-400"></span>{{ __('Not checked') }}</span>
            <span class="ml-auto">{{ __('Port health requires device telemetry') }}</span>
        </div>
    </div>
    <section class="bg-white rounded-md border border-slate-200">
        <h2 class="p-2 text-xs font-semibold">{{ __('ONUs') }} <span x-text="selectedPort?.name || ''"></span></h2>
        <div class="overflow-x-auto m-[3px]">
            <table class="saas-table w-full whitespace-nowrap text-xs">
                <thead><tr>@foreach(['ONU ID','Customer','PPPoE Username','MAC Address','Status','RX Power','Distance','Last Seen'] as $label)<th class="text-center">{{ __($label) }}</th>@endforeach</tr></thead>
                <tbody><template x-for="onu in visibleOnus" :key="onu.id"><tr><td x-text="onu.onu_id ?? labels.notAvailable"></td><td x-text="onu.customer_name ? `${onu.customer_name} (${onu.customer_code})` : labels.notAvailable"></td><td x-text="onu.pppoe_username || labels.notAvailable"></td><td x-text="onu.mac_address || labels.notAvailable"></td><td class="text-center" x-text="statusLabel(onu.status)"></td><td class="font-mono text-right" x-text="onu.rx_power_dbm == null ? labels.notAvailable : `${onu.rx_power_dbm} dBm`"></td><td class="text-right" x-text="onu.distance_m == null ? labels.notAvailable : `${onu.distance_m} m`"></td><td x-text="onu.last_sync_at || labels.notAvailable"></td></tr></template>
                <tr x-show="!visibleOnus.length"><td colspan="8" class="text-center text-slate-500">{{ __('No records found for this module.') }}</td></tr></tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function networkDiagram(data) {
    return {
        routers: data.routers, metrics: data.metrics, query: '', problems: false, busy: false, failed: false, updated: '', timer: null,
        selectedRouter: null, selectedOlt: null, selectedPort: null, connections: [], connectionsSize: {width: 1, height: 1}, connectionFrame: null,
        labels: {
            online: @js(__('Online')), offline: @js(__('Offline')), los: @js(__('LOS')), unknown: @js(__('Not checked')), notAvailable: @js(__('N/A')),
            routerSummary: @js(__(':count OLTs · :customers customers')), oltSummary: @js(__(':online online · :offline offline · :customers customers')),
            routerDisconnected: @js(__('Router is not connected')), oltDisconnected: @js(__('OLT is not connected')),
            portOffline: @js(__(':count of :total ONUs offline')), selectRouter: @js(__('Select a router')),
            selectOlt: @js(__('Select an OLT')), noOlts: @js(__('No OLTs found')), noPorts: @js(__('No PON ports found')),
            onlineShare: @js(__('Online share')), portOfflineShort: @js(__(':count offline')), onDevice: @js(__('on')),
            portHealthUnavailable: @js(__('Port health requires device telemetry')), lastSync: @js(__('Last sync')),
        },
        init() { this.selectFirst(); this.timer = setInterval(() => { if (!document.hidden) this.reload(); }, 60000); },
        destroy() { clearInterval(this.timer); if (this.connectionFrame) cancelAnimationFrame(this.connectionFrame); },
        scheduleConnections() { if (this.connectionFrame) cancelAnimationFrame(this.connectionFrame); this.$nextTick(() => { this.connectionFrame = requestAnimationFrame(() => { this.drawConnections(); this.connectionFrame = null; }); }); },
        drawConnections() {
            const stage = this.$refs.stage;
            if (!stage || window.innerWidth < 1024) { this.connections = []; return; }
            const bounds = stage.getBoundingClientRect();
            this.connectionsSize = {width: bounds.width, height: bounds.height};
            const lines = [];
            const connect = (source, target, color) => {
                if (!source || !target) return;
                const viewport = target.closest('.topology-list')?.getBoundingClientRect();
                const from = source.getBoundingClientRect(), to = target.getBoundingClientRect();
                if (viewport && (to.bottom < viewport.top || to.top > viewport.bottom)) return;
                const x1 = from.right - bounds.left, y1 = from.top + from.height / 2 - bounds.top;
                const x2 = to.left - bounds.left, y2 = to.top + to.height / 2 - bounds.top;
                if (x2 <= x1) return;
                const bend = Math.max(8, (x2 - x1) / 2);
                lines.push({path: `M ${x1} ${y1} C ${x1 + bend} ${y1}, ${x2 - bend} ${y2}, ${x2} ${y2}`, color});
            };
            const internet = this.$refs.internetNode;
            stage.querySelectorAll('[data-diagram-router]').forEach(router => connect(internet, router, router.classList.contains('border-rose-400') ? '#f43f5e' : '#14b8a6'));
            const router = stage.querySelector('[data-diagram-router][aria-pressed="true"]');
            const olt = stage.querySelector('[data-diagram-olt][aria-pressed="true"]');
            const port = stage.querySelector('[data-diagram-port][aria-pressed="true"]');
            connect(router, olt, '#14b8a6');
            connect(olt, port, '#14b8a6');
            this.connections = lines;
        },
        format(template, values) { return Object.entries(values).reduce((text, [key, value]) => text.replace(':' + key, value), template); },
        isOnline(status) { return ['online', 'up', 'connected', 'active'].includes(String(status || '').toLowerCase()); },
        isProblem(item) { return ['offline', 'los', 'down', 'inactive', 'unregistered', 'error', 'disconnected', 'unreachable'].includes(String(item?.status || '').toLowerCase()); },
        statusLabel(status) { return String(status || '').toLowerCase() === 'los' ? this.labels.los : this.isOnline(status) ? this.labels.online : this.isProblem({status}) ? this.labels.offline : this.labels.unknown; },
        toneBorder(status) { return this.isOnline(status) ? 'border-emerald-400' : this.isProblem({status}) ? 'border-rose-400' : 'border-slate-200'; },
        toneIcon(status) { return this.isOnline(status) ? 'bg-emerald-50 text-emerald-700 border-emerald-500' : this.isProblem({status}) ? 'bg-rose-50 text-rose-600 border-rose-400' : 'bg-slate-100 text-slate-500 border-slate-300'; },
        toneText(status) { return this.isOnline(status) ? 'text-emerald-700' : this.isProblem({status}) ? 'text-rose-600' : 'text-slate-500'; },
        oltOnus(olt) { return (olt?.ports || []).flatMap(port => port.onus || []); },
        oltCustomers(olt) { return new Set(this.oltOnus(olt).map(onu => onu.bound_customer_id).filter(Boolean)).size; },
        routerCustomers(router) { return new Set((router?.olts || []).flatMap(olt => this.oltOnus(olt)).map(onu => onu.bound_customer_id).filter(Boolean)).size; },
        oltOnlineShare(olt) { const onus = this.oltOnus(olt); return onus.length ? Math.round(onus.filter(onu => this.isOnline(onu.status)).length / onus.length * 100) : null; },
        portOffline(port) { return (port?.onus || []).filter(onu => this.isProblem(onu)).length; },
        matches(item) { const q = this.query.trim().toLowerCase(); return !q || Object.values(item || {}).some(value => typeof value === 'string' && value.toLowerCase().includes(q)); },
        get visibleRouters() { return this.routers.filter(router => (!this.problems || this.isProblem(router) || router.olts.some(olt => this.isProblem(olt) || olt.ports.some(port => this.portOffline(port)))) && (this.matches(router) || router.olts.some(olt => this.matches(olt) || olt.ports.some(port => this.matches(port) || port.onus.some(onu => this.matches(onu)))))); },
        get visibleOlts() { return (this.selectedRouter?.olts || []).filter(olt => (!this.problems || this.isProblem(this.selectedRouter) || this.isProblem(olt) || olt.ports.some(port => this.portOffline(port))) && (this.matches(this.selectedRouter) || this.matches(olt) || olt.ports.some(port => this.matches(port) || port.onus.some(onu => this.matches(onu))))); },
        get visiblePorts() { return (this.selectedOlt?.ports || []).filter(port => (!this.problems || this.isProblem(this.selectedRouter) || this.isProblem(this.selectedOlt) || this.portOffline(port)) && (this.matches(this.selectedRouter) || this.matches(this.selectedOlt) || this.matches(port) || port.onus.some(onu => this.matches(onu)))); },
        get visibleOnus() { return (this.selectedPort?.onus || []).filter(onu => (!this.problems || this.isProblem(this.selectedRouter) || this.isProblem(this.selectedOlt) || this.isProblem(onu)) && (this.matches(onu) || this.matches(this.selectedPort) || this.matches(this.selectedOlt) || this.matches(this.selectedRouter))); },
        get attentionItems() {
            const issues = [];
            this.routers.forEach(router => {
                if (router.id !== null && this.isProblem(router)) issues.push({type: 'router', router, title: router.name, detail: this.labels.routerDisconnected});
                router.olts.forEach(olt => {
                    if (this.isProblem(olt)) issues.push({type: 'olt', router, olt, title: olt.name, detail: this.labels.oltDisconnected});
                    olt.ports.forEach(port => {
                        const offline = this.portOffline(port);
                        if (offline) issues.push({type: 'port', router, olt, port, title: olt.name + ' → ' + port.name, detail: this.format(this.labels.portOffline, {count: offline, total: port.total})});
                    });
                });
            });
            return issues;
        },
        jumpTo(issue) { this.query = ''; this.problems = false; this.choose('routers', issue.router); if (issue.olt) this.choose('olts', issue.olt); if (issue.port) this.choose('ports', issue.port); },
        selectFirst() { this.choose('routers', this.visibleRouters[0] || null); },
        choose(level, item) { if (level === 'routers') {this.selectedRouter = item; this.selectedOlt = this.visibleOlts[0] || null; this.selectedPort = this.visiblePorts[0] || null;} else if(level === 'olts') {this.selectedOlt = item; this.selectedPort = this.visiblePorts[0] || null;} else this.selectedPort = item; this.scheduleConnections(); },
        async reload() { if (this.busy) return; this.busy = true; this.failed = false; try { const response = await fetch(@js(route('tenant.network.diagram')), {headers: {'Accept':'application/json'}}); if (!response.ok) throw new Error(); const next = await response.json(); const routerId = this.selectedRouter?.id, oltId = this.selectedOlt?.id, portName = this.selectedPort?.name; this.routers = next.routers; this.metrics = next.metrics; this.choose('routers', this.visibleRouters.find(router => router.id === routerId) || this.visibleRouters[0] || null); this.choose('olts', this.visibleOlts.find(olt => olt.id === oltId) || this.visibleOlts[0] || null); this.choose('ports', this.visiblePorts.find(port => port.name === portName) || this.visiblePorts[0] || null); this.updated = new Date().toLocaleTimeString(); } catch { this.failed = true; } finally { this.busy = false; } }
    };
}
</script>
@endpush
