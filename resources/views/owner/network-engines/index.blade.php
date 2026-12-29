@extends('owner.layouts.app')

@section('page-title', 'Network Engines')

@section('content')
<div class="space-y-3">
    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white border border-slate-200 rounded-md shadow-xs p-[5px] sm:px-3.5 sm:py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-200 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-network-wired text-xs"></i>
            </span>
            <h1 class="text-sm font-semibold text-slate-800 whitespace-nowrap truncate">Network Engines</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('owner.network-engines.audit-logs') }}"
               class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-list-check text-[10px]"></i>
                <span>Audit Logs</span>
            </a>
            <a href="{{ route('owner.network-engines.settings') }}"
               class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap shadow-xs transition">
                <i class="fas fa-sliders text-[10px]"></i>
                <span>Engine Settings</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-2.5 bg-emerald-50 border border-emerald-200 rounded-md text-emerald-800 text-xs flex items-center gap-2">
            <i class="fas fa-check-circle text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- 6 Unique KPI Cards (Zero Duplication) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="MikroTik Routers" :value="number_format($totalRouters)" icon="fa-server" theme="blue" :meta="$onlineRouters . ' online · ' . $offlineRouters . ' offline'" />
        <x-owner.kpi-card title="OLT Devices" :value="number_format($totalOlts)" icon="fa-microchip" theme="purple" :meta="$onlineOlts . ' online · ' . number_format($totalPonPorts) . ' PON'" />
        <x-owner.kpi-card title="Total ONUs" :value="number_format($totalOnus)" icon="fa-sitemap" theme="cyan" :meta="number_format($healthyOnus) . ' healthy'" />
        <x-owner.kpi-card title="Weak Optical" :value="number_format($warningOnus)" icon="fa-wave-square" theme="amber" :meta="'≤ ' . $rxWarningThreshold . ' dBm'" />
        <x-owner.kpi-card title="LOS Alerts" :value="number_format($losOnus)" icon="fa-triangle-exclamation" theme="rose" :meta="number_format(max(0, $totalOnus - $onlineOnus)) . ' offline'" />
        <x-owner.kpi-card title="Avg CPU Load" :value="$avgCpuLoad . '%'" icon="fa-gauge-high" theme="emerald" :meta="'RAM ' . $usedMemoryPct . '% used'" />
    </div>

    {{-- 2-Column Analytics Strip (Non-Duplicated Distributions & Policies) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
        {{-- Left: Router Modes & ROS Distribution --}}
        <section class="bg-white border border-slate-200 rounded-md shadow-xs overflow-hidden">
            <div class="px-3.5 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fas fa-diagram-project text-cyan-600 text-xs"></i>
                    <h2 class="text-xs font-semibold text-slate-800">Router Mode &amp; Version</h2>
                </div>
                <div class="flex items-center gap-1.5 text-[10px] font-mono">
                    <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">v7: {{ $rosV7Count }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200">v6: {{ $rosV6Count }}</span>
                </div>
            </div>
            @php
                $modeTotal = max(1, $totalRouters);
                $modes = [
                    ['label' => 'Hybrid (API + RADIUS)', 'count' => $hybridRoutersCount, 'bar' => 'bg-cyan-500', 'text' => 'text-cyan-700'],
                    ['label' => 'RADIUS Only', 'count' => $radiusRoutersCount, 'bar' => 'bg-indigo-500', 'text' => 'text-indigo-700'],
                    ['label' => 'RouterOS API Only', 'count' => $apiRoutersCount, 'bar' => 'bg-emerald-500', 'text' => 'text-emerald-700'],
                ];
            @endphp
            <div class="p-3.5 space-y-2.5">
                @foreach($modes as $mode)
                    @php $pct = $totalRouters > 0 ? round(($mode['count'] / $modeTotal) * 100) : 0; @endphp
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-600 font-medium">{{ $mode['label'] }}</span>
                            <span class="font-mono font-semibold {{ $mode['text'] }}">{{ $mode['count'] }} <span class="text-slate-400 font-normal">({{ $pct }}%)</span></span>
                        </div>
                        <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full {{ $mode['bar'] }} rounded-full transition-all" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Right: OLT Brands & Global Policy Snapshot --}}
        <section class="bg-white border border-slate-200 rounded-md shadow-xs overflow-hidden">
            <div class="px-3.5 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fas fa-shield-halved text-purple-600 text-xs"></i>
                    <h2 class="text-xs font-semibold text-slate-800">OLT Vendors &amp; Core Policy</h2>
                </div>
                <span class="text-[10px] font-mono px-2 py-0.5 rounded-full {{ ($settings['network_wireguard_enabled'] ?? '0') === '1' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
                    WireGuard: {{ ($settings['network_wireguard_enabled'] ?? '0') === '1' ? 'ON' : 'OFF' }}
                </span>
            </div>
            <div class="p-3.5 space-y-3">
                <div class="flex flex-wrap gap-1.5">
                    @forelse($brandCounts as $brand => $cnt)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                            <span>{{ strtoupper($brand ?: 'Unknown') }}</span>
                            <strong class="font-mono text-purple-700">{{ $cnt }}</strong>
                        </span>
                    @empty
                        <span class="text-xs text-slate-400">No OLT vendors recorded.</span>
                    @endforelse
                </div>

                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100">
                    <div class="p-2 rounded-md bg-slate-50 border border-slate-200">
                        <span class="text-[9.5px] uppercase tracking-wider text-slate-500 block">RADIUS Host</span>
                        <span class="text-xs font-mono font-semibold text-slate-800 block truncate">{{ $settings['network_radius_master_host'] ?? 'Not configured' }}</span>
                    </div>
                    <div class="p-2 rounded-md bg-slate-50 border border-slate-200">
                        <span class="text-[9.5px] uppercase tracking-wider text-slate-500 block">CoA / Auth Port</span>
                        <span class="text-xs font-mono font-semibold text-slate-800 block truncate">{{ $settings['network_radius_coa_port'] ?? '—' }} / {{ $settings['network_radius_master_auth_port'] ?? '—' }}</span>
                    </div>
                    <div class="p-2 rounded-md bg-slate-50 border border-slate-200">
                        <span class="text-[9.5px] uppercase tracking-wider text-slate-500 block">SNMP Poll Interval</span>
                        <span class="text-xs font-mono font-semibold text-slate-800 block truncate">{{ $settings['network_olt_polling_interval_minutes'] ?? '—' }} min</span>
                    </div>
                    <div class="p-2 rounded-md bg-slate-50 border border-slate-200">
                        <span class="text-[9.5px] uppercase tracking-wider text-slate-500 block">Auto CoA / Restore</span>
                        <span class="text-xs font-mono font-semibold text-slate-800 block truncate">
                            {{ ($settings['network_auto_coa_on_due_expired'] ?? '0') === '1' ? 'ON' : 'OFF' }} / {{ ($settings['network_auto_restore_on_payment'] ?? '0') === '1' ? 'ON' : 'OFF' }}
                        </span>
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- Live Managed MikroTik Routers Table --}}
    <section class="bg-white border border-slate-200 rounded-md shadow-xs overflow-hidden">
        <div class="px-3.5 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fas fa-server text-blue-600 text-xs"></i>
                <h2 class="text-xs font-semibold text-slate-800">Managed MikroTik Routers</h2>
            </div>
            <span class="text-[10px] font-mono text-slate-500">{{ $routers->count() }} device{{ $routers->count() === 1 ? '' : 's' }}</span>
        </div>
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="text-center">Router Name</th>
                        <th class="text-center">Organization</th>
                        <th class="text-center">Host : API Port</th>
                        <th class="text-center">Mode</th>
                        <th class="text-center">RouterOS</th>
                        <th class="text-center">CPU</th>
                        <th class="text-center">RAM Used</th>
                        <th class="text-center no-sort">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($routers as $router)
                        @php
                            $rMemPct = ($router->total_memory > 0)
                                ? (int) round((max(0, $router->total_memory - (int) $router->free_memory) / $router->total_memory) * 100)
                                : null;
                            $rOnline = strtolower((string) $router->status) === 'online';
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap font-semibold text-slate-800">{{ $router->name }}</td>
                            <td class="whitespace-nowrap text-slate-600">{{ $router->tenant?->company_name ?: ($router->tenant?->name ?: '—') }}</td>
                            <td class="whitespace-nowrap text-center font-mono text-slate-700">{{ $router->ip_address }}:{{ $router->api_port }}</td>
                            <td class="whitespace-nowrap text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-cyan-50 text-cyan-700 border border-cyan-200 uppercase">{{ $router->connection_type ?: 'api' }}</span>
                            </td>
                            <td class="whitespace-nowrap text-center font-mono text-slate-700">{{ $router->ros_version ?: '—' }}</td>
                            <td class="whitespace-nowrap text-center font-mono text-slate-700">{{ $router->cpu_load !== null ? $router->cpu_load . '%' : '—' }}</td>
                            <td class="whitespace-nowrap text-center font-mono text-slate-700">{{ $rMemPct !== null ? $rMemPct . '%' : '—' }}</td>
                            <td class="whitespace-nowrap text-center">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $rOnline ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $rOnline ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                    {{ strtoupper($router->status ?: 'unknown') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-xs text-slate-400">No MikroTik routers registered.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Live Managed OLT Devices Table --}}
    <section class="bg-white border border-slate-200 rounded-md shadow-xs overflow-hidden">
        <div class="px-3.5 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fas fa-microchip text-purple-600 text-xs"></i>
                <h2 class="text-xs font-semibold text-slate-800">Managed OLT Fleet</h2>
            </div>
            <span class="text-[10px] font-mono text-slate-500">{{ $olts->count() }} device{{ $olts->count() === 1 ? '' : 's' }}</span>
        </div>
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="text-center">OLT Name</th>
                        <th class="text-center">Organization</th>
                        <th class="text-center">Vendor / Brand</th>
                        <th class="text-center">PON Ports</th>
                        <th class="text-center">Total ONUs</th>
                        <th class="text-center">Online</th>
                        <th class="text-center">LOS</th>
                        <th class="text-center no-sort">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($olts as $olt)
                        @php $oOnline = strtolower((string) $olt->status) === 'online'; @endphp
                        <tr>
                            <td class="whitespace-nowrap font-semibold text-slate-800">{{ $olt->name }}</td>
                            <td class="whitespace-nowrap text-slate-600">{{ $olt->tenant?->company_name ?: ($olt->tenant?->name ?: '—') }}</td>
                            <td class="whitespace-nowrap text-center font-mono uppercase text-slate-700">{{ $olt->brand ?: '—' }}</td>
                            <td class="whitespace-nowrap text-center font-mono text-slate-700">{{ (int) $olt->pon_ports_count }}</td>
                            <td class="whitespace-nowrap text-center font-mono text-slate-700">{{ (int) $olt->total_onus_count }}</td>
                            <td class="whitespace-nowrap text-center font-mono text-emerald-700 font-semibold">{{ (int) $olt->online_onus_count }}</td>
                            <td class="whitespace-nowrap text-center font-mono {{ (int) $olt->los_onus_count > 0 ? 'text-rose-600 font-semibold' : 'text-slate-500' }}">{{ (int) $olt->los_onus_count }}</td>
                            <td class="whitespace-nowrap text-center">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $oOnline ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $oOnline ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                    {{ strtoupper($olt->status ?: 'unknown') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-xs text-slate-400">No OLT devices registered.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Recent Network Audit Events --}}
    <section class="bg-white border border-slate-200 rounded-md shadow-xs overflow-hidden">
        <div class="px-3.5 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fas fa-clock-rotate-left text-slate-600 text-xs"></i>
                <h2 class="text-xs font-semibold text-slate-800">Recent Network Events</h2>
            </div>
            <a href="{{ route('owner.network-engines.audit-logs') }}" class="text-[11px] font-semibold text-cyan-600 hover:text-cyan-700 whitespace-nowrap">View All &rarr;</a>
        </div>
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="text-center">Time</th>
                        <th class="text-center">Device</th>
                        <th class="text-center">Action</th>
                        <th class="text-center">Operator</th>
                        <th class="text-center no-sort">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentAudits as $audit)
                        @php $aOk = strtolower((string) $audit->status) === 'success'; @endphp
                        <tr>
                            <td class="whitespace-nowrap text-center font-mono text-slate-600">{{ $audit->created_at?->format('d-m-Y H:i') ?? '—' }}</td>
                            <td class="whitespace-nowrap font-medium text-slate-800">{{ $audit->device_name ?: 'System' }}</td>
                            <td class="whitespace-nowrap text-center font-mono text-slate-700">{{ $audit->action }}</td>
                            <td class="whitespace-nowrap text-center text-slate-600">{{ $audit->user?->name ?: 'System' }}</td>
                            <td class="whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $aOk ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                    {{ strtoupper($audit->status ?: 'info') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-xs text-slate-400">No network audit events recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
