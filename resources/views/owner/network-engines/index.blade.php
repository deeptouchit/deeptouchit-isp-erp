@extends('owner.layouts.app')

@section('page-title', 'Network Engines')

@section('content')
<div class="space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-md bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center"><i class="fas fa-network-wired text-xs"></i></span>
            <h1 class="text-sm font-semibold text-slate-800">Network Overview</h1>
        </div>
        <div class="flex items-center gap-1.5">
            <a href="{{ route('owner.network-engines.audit-logs') }}" class="h-[34px] px-3 rounded-sm border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5"><i class="fas fa-list-check text-[10px]"></i><span>Audit Logs</span></a>
            <a href="{{ route('owner.network-engines.settings') }}" class="h-[34px] px-3 rounded-sm bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-xs"><i class="fas fa-sliders text-[10px]"></i><span>Network Settings</span></a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-2.5 bg-emerald-50 border border-emerald-200 rounded-md text-emerald-800 text-xs flex items-center gap-2"><i class="fas fa-check-circle text-emerald-600"></i><span>{{ session('success') }}</span></div>
    @endif

    <div class="owner-kpi-grid">
        <x-owner.kpi-card title="MikroTik Routers" :value="number_format($totalRouters)" icon="fa-server" theme="blue" :meta="$onlineRouters . ' online · ' . $offlineRouters . ' offline'" />
        <x-owner.kpi-card title="OLT Devices" :value="number_format($totalOlts)" icon="fa-microchip" theme="purple" :meta="$onlineOlts . ' online · ' . max(0, $totalOlts - $onlineOlts) . ' offline'" />
        <x-owner.kpi-card title="Total ONUs" :value="number_format($totalOnus)" icon="fa-sitemap" theme="cyan" :meta="number_format($onlineOnus) . ' online'" />
        <x-owner.kpi-card title="Online ONUs" :value="number_format($onlineOnus)" icon="fa-wifi" theme="emerald" :meta="number_format($healthyOnus) . ' healthy'" />
        <x-owner.kpi-card title="LOS Alerts" :value="number_format($losOnus)" icon="fa-triangle-exclamation" theme="rose" meta="Needs attention" />
        <x-owner.kpi-card title="PON Ports" :value="number_format($totalPonPorts)" icon="fa-ethernet" theme="amber" meta="OLT capacity" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
        <section class="bg-white border border-slate-200 rounded-md shadow-xs overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-200 flex items-center justify-between"><div class="flex items-center gap-2"><i class="fas fa-heart-pulse text-emerald-600 text-xs"></i><h2 class="text-xs font-semibold text-slate-800">Fleet Health</h2></div><span class="text-[10px] text-slate-500">Live summary</span></div>
            <div class="p-3 grid grid-cols-2 sm:grid-cols-4 gap-2">
                <div class="p-2 bg-slate-50 border border-slate-200 rounded-sm"><span class="block text-[9px] uppercase tracking-wider text-slate-500">Router online</span><strong class="block mt-1 text-sm font-bold text-emerald-600">{{ number_format($onlineRouters) }}</strong></div>
                <div class="p-2 bg-slate-50 border border-slate-200 rounded-sm"><span class="block text-[9px] uppercase tracking-wider text-slate-500">OLT online</span><strong class="block mt-1 text-sm font-bold text-emerald-600">{{ number_format($onlineOlts) }}</strong></div>
                <div class="p-2 bg-slate-50 border border-slate-200 rounded-sm"><span class="block text-[9px] uppercase tracking-wider text-slate-500">CPU average</span><strong class="block mt-1 text-sm font-bold text-slate-800">{{ $avgCpuLoad }}%</strong></div>
                <div class="p-2 bg-slate-50 border border-slate-200 rounded-sm"><span class="block text-[9px] uppercase tracking-wider text-slate-500">Memory used</span><strong class="block mt-1 text-sm font-bold text-slate-800">{{ $usedMemoryPct }}%</strong></div>
            </div>
        </section>

        <section class="bg-white border border-slate-200 rounded-md shadow-xs overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-200 flex items-center justify-between"><div class="flex items-center gap-2"><i class="fas fa-triangle-exclamation text-rose-600 text-xs"></i><h2 class="text-xs font-semibold text-slate-800">Attention Required</h2></div><span class="text-[10px] text-slate-500">Current signals</span></div>
            <div class="p-3 space-y-2">
                <div class="flex items-center justify-between gap-2 text-xs"><span class="text-slate-600">Offline routers</span><strong class="font-mono {{ $offlineRouters > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ number_format($offlineRouters) }}</strong></div>
                <div class="flex items-center justify-between gap-2 text-xs"><span class="text-slate-600">OLT synchronization issues</span><strong class="font-mono {{ ($totalOlts - $onlineOlts) > 0 ? 'text-amber-600' : 'text-emerald-600' }}">{{ number_format(max(0, $totalOlts - $onlineOlts)) }}</strong></div>
                <div class="flex items-center justify-between gap-2 text-xs"><span class="text-slate-600">ONU LOS alerts</span><strong class="font-mono {{ $losOnus > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ number_format($losOnus) }}</strong></div>
            </div>
        </section>
    </div>

    <section class="bg-white border border-slate-200 rounded-md shadow-xs overflow-hidden">
        <div class="px-3 py-2 border-b border-slate-200 flex items-center gap-2"><i class="fas fa-bolt text-cyan-600 text-xs"></i><h2 class="text-xs font-semibold text-slate-800">Quick Access</h2></div>
        <div class="p-3 grid grid-cols-1 sm:grid-cols-3 gap-2">
            <a href="{{ route('owner.network-engines.audit-logs') }}" class="p-2.5 rounded-sm border border-slate-200 hover:border-cyan-300 hover:bg-cyan-50/40 transition flex items-center gap-2"><i class="fas fa-list-check w-6 text-center text-cyan-600"></i><span class="text-xs font-semibold text-slate-700">Network Audit Logs</span></a>
            <a href="{{ route('owner.network-engines.settings') }}" class="p-2.5 rounded-sm border border-slate-200 hover:border-cyan-300 hover:bg-cyan-50/40 transition flex items-center gap-2"><i class="fas fa-sliders w-6 text-center text-cyan-600"></i><span class="text-xs font-semibold text-slate-700">Engine Settings</span></a>
            <div class="p-2.5 rounded-sm border border-slate-200 bg-slate-50 flex items-center gap-2"><i class="fas fa-shield-halved w-6 text-center text-emerald-600"></i><span class="text-xs font-semibold text-slate-700">{{ $settings['network_radius_master_host'] ?? 'RADIUS not configured' }}</span></div>
        </div>
    </section>
</div>
@endsection
