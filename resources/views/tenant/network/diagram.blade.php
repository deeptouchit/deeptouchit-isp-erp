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
    <section class="bg-white border border-slate-200 rounded-md p-2 sm:p-3">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-2 items-stretch">
            <div class="network-tree-column relative min-w-0 rounded-md border border-violet-200 bg-violet-50/50 p-2.5">
                <h2 class="text-xs font-semibold text-slate-700 uppercase">{{ __('MikroTik Router') }}</h2>
                <template x-for="item in visibleRouters" :key="item.id ?? item.name">
                    <button type="button" @click="choose('routers', item)" :aria-pressed="selectedRouter === item" :class="selectedRouter === item ? 'border-cyan-500 bg-cyan-50' : 'border-slate-200 bg-white'" class="mt-2 w-full rounded-md border p-2 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-cyan-600">
                        <div class="flex justify-center"><div class="w-24 h-24 rounded-full border-2 border-violet-300 bg-white shadow-sm flex flex-col items-center justify-center gap-1 p-2"><span class="w-full truncate text-center text-[10px] font-semibold text-violet-900" x-text="item.name || labels.unknown"></span><img src="{{ asset('images/mikrotik-hex-router.png') }}" alt="{{ __('MikroTik Router') }}" class="w-16 h-11 object-contain"></div></div>
                        <div class="mt-2 space-y-0.5 text-[10px]"><div class="flex justify-between gap-2"><span>{{ __('Serial') }}</span><span class="font-mono truncate" x-text="item.serial_number || labels.notAvailable"></span></div><div class="flex justify-between gap-2"><span>{{ __('Status') }}</span><span :class="statusTone(item.status)" x-text="statusLabel(item.status)"></span></div></div>
                    </button>
                </template>
                <p x-show="!visibleRouters.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p>
            </div>
            <div class="network-tree-column relative min-w-0 rounded-md border border-sky-200 bg-sky-50/50 p-2.5">
                <h2 class="text-xs font-semibold text-slate-700 uppercase">{{ __('OLTs') }}</h2>
                <div class="mt-2 space-y-1.5 max-h-80 overflow-y-auto">
                    <template x-for="item in visibleOlts" :key="item.id">
                        <button type="button" @click="choose('olts', item)" :aria-pressed="selectedOlt === item" :class="selectedOlt === item ? 'border-cyan-500 bg-cyan-50' : 'border-slate-200 bg-white'" class="w-full rounded-md border p-2 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-cyan-600"><div class="flex items-center gap-2"><img src="{{ asset('images/network-olt.png') }}" alt="{{ __('OLT') }}" class="w-16 h-10 object-contain shrink-0"><span class="min-w-0 truncate font-semibold text-xs" x-text="item.name || labels.unknown"></span></div><div class="mt-1 flex justify-between gap-2 text-[10px]"><span class="font-mono truncate" x-text="item.serial_number || labels.notAvailable"></span><span :class="statusTone(item.status)" x-text="statusLabel(item.status)"></span></div></button>
                    </template>
                    <p x-show="!visibleOlts.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p>
                </div>
            </div>
            <div class="network-tree-column relative min-w-0 rounded-md border border-emerald-200 bg-emerald-50/50 p-2.5">
                <h2 class="text-xs font-semibold text-slate-700 uppercase">{{ __('PON Ports') }}</h2>
                <div class="mt-2 space-y-1.5 max-h-80 overflow-y-auto">
                    <template x-for="item in visiblePorts" :key="item.name">
                        <button type="button" @click="choose('ports', item)" :aria-pressed="selectedPort === item" :class="selectedPort === item ? 'border-cyan-500 bg-cyan-50' : 'border-slate-200 bg-white'" class="w-full rounded-md border p-2 text-left flex items-center gap-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-cyan-600"><img src="{{ asset('images/network-pon.png') }}" alt="{{ __('PON') }}" class="w-10 h-10 object-contain shrink-0"><span class="min-w-0 truncate font-semibold text-xs" x-text="item.name"></span><span class="ml-auto text-[10px]" x-text="`${item.online}/${item.total}`"></span></button>
                    </template>
                    <p x-show="!visiblePorts.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p>
                </div>
            </div>
            <div class="network-tree-column relative min-w-0 rounded-md border border-fuchsia-200 bg-fuchsia-50/50 p-2.5">
                <h2 class="text-xs font-semibold text-slate-700 uppercase">{{ __('ONUs / Customers') }}</h2>
                <div class="mt-2 space-y-1.5 max-h-80 overflow-y-auto">
                    <template x-for="(item, index) in visibleOnus" :key="item.id">
                        <div class="rounded-md border border-slate-200 bg-white p-2 text-xs grid grid-cols-[24px_34px_minmax(0,1fr)_auto] items-center gap-1.5"><span class="text-slate-500" x-text="String(index + 1).padStart(2, '0')"></span><img src="{{ asset('images/network-onu.png') }}" alt="{{ __('ONU') }}" class="w-8 h-7 object-contain"><span class="truncate font-semibold" x-text="item.customer_name || item.onu_id || labels.notAvailable"></span><span class="font-mono text-[10px]" x-text="item.rx_power_dbm == null ? labels.notAvailable : `${item.rx_power_dbm} dBm`"></span></div>
                    </template>
                    <p x-show="!visibleOnus.length" class="text-xs text-slate-500 py-2">{{ __('No records found for this module.') }}</p>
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
    @media (min-width: 768px) {
        .network-tree-column:not(:first-child)::before { content: ''; position: absolute; top: 50%; left: -9px; width: 8px; border-top: 2px solid #94a3b8; }
    }
</style>
@endpush

@push('scripts')
<script>
function networkDiagram(data) {
    return {
        routers: data.routers, metrics: data.metrics, query: '', problems: false, busy: false, failed: false, updated: '', timer: null,
        selectedRouter: null, selectedOlt: null, selectedPort: null,
        labels: {online: @js(__('Online')), offline: @js(__('Offline')), los: @js(__('LOS')), unknown: @js(__('Not checked')), notAvailable: @js(__('N/A'))},
        init() { this.selectFirst(); this.timer = setInterval(() => { if (!document.hidden) this.reload(); }, 60000); },
        destroy() { clearInterval(this.timer); },
        statusLabel(status) { return this.labels[status] || status || this.labels.unknown; },
        statusTone(status) { return ['online'].includes(status) ? 'text-emerald-700' : ['offline', 'los', 'error', 'disconnected'].includes(status) ? 'text-rose-700' : ['unregistered', 'warning'].includes(status) ? 'text-amber-700' : 'text-slate-500'; },
        matches(item) { const q = this.query.trim().toLowerCase(); return !q || Object.values(item || {}).some(v => typeof v === 'string' && v.toLowerCase().includes(q)); },
        isProblem(item) { return ['offline', 'los', 'unregistered', 'error', 'disconnected'].includes(item.status); },
        get visibleRouters() { return this.routers.filter(r => (!this.problems || this.isProblem(r) || r.olts.some(o => this.isProblem(o) || o.ports.some(p => p.onus.some(u => this.isProblem(u))))) && (this.matches(r) || r.olts.some(o => this.matches(o) || o.ports.some(p => this.matches(p) || p.onus.some(u => this.matches(u)))))); },
        get visibleOlts() { return (this.selectedRouter?.olts || []).filter(o => (!this.problems || this.isProblem(this.selectedRouter) || this.isProblem(o) || o.ports.some(p => p.onus.some(u => this.isProblem(u)))) && (this.matches(this.selectedRouter) || this.matches(o) || o.ports.some(p => this.matches(p) || p.onus.some(u => this.matches(u))))); },
        get visiblePorts() { return (this.selectedOlt?.ports || []).filter(p => (!this.problems || this.isProblem(this.selectedRouter) || this.isProblem(this.selectedOlt) || p.onus.some(u => this.isProblem(u))) && (this.matches(this.selectedRouter) || this.matches(this.selectedOlt) || this.matches(p) || p.onus.some(u => this.matches(u)))); },
        get visibleOnus() { return (this.selectedPort?.onus || []).filter(u => (!this.problems || this.isProblem(u)) && (this.matches(u) || this.matches(this.selectedPort) || this.matches(this.selectedOlt) || this.matches(this.selectedRouter))); },
        selectFirst() { this.choose('routers', this.visibleRouters[0] || null); },
        choose(level, item) { if (level === 'routers') {this.selectedRouter = item; this.selectedOlt = this.visibleOlts[0] || null; this.selectedPort = this.visiblePorts[0] || null;} else if(level === 'olts') {this.selectedOlt = item; this.selectedPort = this.visiblePorts[0] || null;} else this.selectedPort = item; },
        async reload() { if(this.busy) return; this.busy = true; this.failed = false; try { const response = await fetch(@js(route('tenant.network.diagram')), {headers: {'Accept':'application/json'}}); if(!response.ok) throw new Error(); const next = await response.json(); const r = this.selectedRouter?.id, o = this.selectedOlt?.id, p = this.selectedPort?.name; this.routers = next.routers; this.metrics = next.metrics; this.choose('routers', this.visibleRouters.find(v => v.id === r) || this.visibleRouters[0] || null); this.choose('olts', this.selectedRouter?.olts.find(v => v.id === o) || this.selectedRouter?.olts[0] || null); this.choose('ports', this.selectedOlt?.ports.find(v => v.name === p) || this.selectedOlt?.ports[0] || null); this.updated = new Date().toLocaleTimeString(); } catch {this.failed = true;} finally {this.busy = false;} }
    };
}
</script>
@endpush
