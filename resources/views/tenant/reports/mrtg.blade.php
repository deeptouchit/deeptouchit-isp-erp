@extends('tenant.layouts.app')

@section('title', __('Upstream MRTG') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
@endpush

@section('content')
@php
    $fmtMbps = static function (?float $val): string {
        if ($val === null) return '--';
        return $val >= 1000 ? round($val / 1000, 2) . ' Gbps' : round($val, 1) . ' Mbps';
    };
    $hasSelectedPort = $selectedLink && !empty($selectedLink->interface_port);
    $hasSeriesData = !empty($graphData['labels']);
@endphp

<div class="space-y-3" x-data="upstreamMrtgPage()" x-init="init()" @beforeunload.window="stopLive()">

    {{-- 1. Compact Header Card (Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-chart-area"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Upstream MRTG') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('tenant.reports.mrtg.print', ['link_id' => $selectedLink?->id, 'timescale' => $timescale]) }}"
               target="_blank" rel="noopener"
               class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-[11px] sm:text-xs rounded-md inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-print text-cyan-600 text-[11px]"></i>
                <span>{{ __('Print') }}</span>
            </a>
            <a href="{{ route('tenant.reports.mrtg.export', ['link_id' => $selectedLink?->id, 'timescale' => $timescale]) }}"
               class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px] sm:text-xs rounded-md inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-file-csv text-[11px]"></i>
                <span>{{ __('Export CSV') }}</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI Summary Strip (Strictly Real Metrics, Zero Fakes) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Contracted') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 block truncate">{{ $fmtMbps($kpis['contracted_mbps']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-network-wired"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Current RX') }}</span>
                <span id="kpiCurRx" class="text-[13px] font-bold font-mono text-emerald-700 block truncate">{{ $fmtMbps($kpis['current_rx_mbps']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-arrow-down"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Current TX') }}</span>
                <span id="kpiCurTx" class="text-[13px] font-bold font-mono text-cyan-700 block truncate">{{ $fmtMbps($kpis['current_tx_mbps']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-cyan-50 border border-cyan-100 text-cyan-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-arrow-up"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Peak RX') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-800 block truncate">{{ $fmtMbps($kpis['peak_rx_mbps']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-emerald-50 border border-emerald-100 text-emerald-700 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-arrow-trend-up"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('95th Pct RX') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 block truncate">{{ $fmtMbps($kpis['p95_rx_mbps']) }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-purple-50 border border-purple-100 text-purple-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-chart-simple"></i></div>
        </div>
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Trunk Load') }}</span>
                <span class="text-[13px] font-bold font-mono text-amber-700 block truncate">{{ $kpis['load_pct'] !== null ? $kpis['load_pct'] . '%' : '--' }}</span>
            </div>
            <div class="w-6 h-6 rounded-md bg-amber-50 border border-amber-100 text-amber-600 flex items-center justify-center text-[10px] flex-shrink-0"><i class="fas fa-gauge-high"></i></div>
        </div>
    </div>

    {{-- 3. Minimal Filter Bar --}}
    <form method="GET" action="{{ route('tenant.reports.mrtg') }}" class="bg-white p-2.5 rounded-md border border-slate-200 shadow-xs flex flex-col sm:flex-row sm:items-center gap-2">
        <select name="link_id" onchange="this.form.submit()" aria-label="{{ __('Upstream Link') }}" class="h-[34px] flex-1 bg-slate-50 border border-slate-200 rounded-md px-2.5 text-xs font-medium focus:bg-white focus:border-cyan-500 focus:outline-none">
            @forelse($upstreamLinks as $link)
                <option value="{{ $link->id }}" @selected($selectedLink && (int)$selectedLink->id === (int)$link->id)>
                    {{ $link->link_name }} — {{ $fmtMbps((float)$link->total_mbps) }} ({{ $link->interface_port ?: __('Unmapped') }})
                </option>
            @empty
                <option value="">{{ __('No upstream links found') }}</option>
            @endforelse
        </select>
        <select name="timescale" onchange="this.form.submit()" aria-label="{{ __('Timescale') }}" class="h-[34px] sm:w-44 bg-slate-50 border border-slate-200 rounded-md px-2.5 text-xs font-medium focus:bg-white focus:border-cyan-500 focus:outline-none">
            <option value="daily" @selected($timescale === 'daily')>{{ __('Daily (24h)') }}</option>
            <option value="weekly" @selected($timescale === 'weekly')>{{ __('Weekly (7d)') }}</option>
            <option value="monthly" @selected($timescale === 'monthly')>{{ __('Monthly (30d)') }}</option>
            <option value="yearly" @selected($timescale === 'yearly')>{{ __('Yearly (12m)') }}</option>
            <option value="live" @selected($timescale === 'live')>{{ __('Live Polling (5s)') }}</option>
        </select>
        <div class="flex items-center gap-1.5">
            <button type="submit" class="h-[34px] px-3.5 bg-cyan-600 hover:bg-cyan-700 text-white rounded-md text-xs font-semibold transition whitespace-nowrap cursor-pointer">{{ __('Filter') }}</button>
            <a href="{{ route('tenant.reports.mrtg') }}" class="h-[34px] px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 rounded-md text-xs font-semibold inline-flex items-center transition whitespace-nowrap">{{ __('Reset') }}</a>
        </div>
    </form>

    {{-- 4. Clean MRTG Graph Card --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs p-3.5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
            <div class="min-w-0">
                <h2 class="text-xs font-bold text-slate-800 uppercase tracking-wide flex items-center gap-2">
                    <i class="fas fa-chart-line text-cyan-600"></i>
                    <span>{{ $selectedLink ? $selectedLink->link_name : __('Upstream Link') }}</span>
                    @if($timescale === 'live' && $hasSelectedPort)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            LIVE
                        </span>
                    @endif
                </h2>
                <p class="text-[11px] font-mono text-slate-500 mt-0.5">
                    {{ $selectedLink?->router?->name ?? '--' }} / {{ $selectedLink?->interface_port ?: __('Interface not mapped') }}
                    <span id="liveStatusText" class="ml-2 text-slate-400"></span>
                </p>
            </div>
            <div class="flex items-center gap-3 text-[11px] font-medium">
                <span class="inline-flex items-center gap-1.5 text-emerald-700"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-500"></span>{{ __('In (RX)') }}</span>
                <span class="inline-flex items-center gap-1.5 text-cyan-700"><span class="w-2.5 h-2.5 rounded-xs bg-cyan-500"></span>{{ __('Out (TX)') }}</span>
            </div>
        </div>

        @if(!$hasSelectedPort)
            <div class="py-10 text-center space-y-1.5">
                <div class="w-10 h-10 rounded-lg bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center mx-auto text-sm">
                    <i class="fas fa-plug-circle-exclamation"></i>
                </div>
                <p class="text-xs font-semibold text-slate-700">{{ __('Upstream interface is not configured yet') }}</p>
                <p class="text-[11px] text-slate-500">{{ __('Select the real router interface in the Upstream Links table below to start true 5-minute counter-delta MRTG sampling.') }}</p>
            </div>
        @elseif(!$hasSeriesData && $timescale !== 'live')
            <div class="py-10 text-center space-y-1.5">
                <div class="w-10 h-10 rounded-lg bg-cyan-50 border border-cyan-200 text-cyan-600 flex items-center justify-center mx-auto text-sm">
                    <i class="fas fa-clock"></i>
                </div>
                <p class="text-xs font-semibold text-slate-700">{{ __('Waiting for 5-minute counter-delta samples') }}</p>
                <p class="text-[11px] text-slate-500">{{ __('At least two 5-minute polls are needed to plot true Mbps throughput. Switch to Live Polling to watch real-time speed right now.') }}</p>
            </div>
        @else
            <div class="h-64 sm:h-72 relative">
                <canvas id="upstreamMrtgChart"></canvas>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 border-t border-slate-100 text-[11px] font-mono">
                <div class="bg-slate-50 rounded-md px-2.5 py-1.5 flex justify-between">
                    <span class="text-slate-500 font-sans">{{ __('Avg RX') }}</span>
                    <span class="font-semibold text-emerald-700">{{ $fmtMbps($graphData['stats']['average_rx'] ?? null) }}</span>
                </div>
                <div class="bg-slate-50 rounded-md px-2.5 py-1.5 flex justify-between">
                    <span class="text-slate-500 font-sans">{{ __('Avg TX') }}</span>
                    <span class="font-semibold text-cyan-700">{{ $fmtMbps($graphData['stats']['average_tx'] ?? null) }}</span>
                </div>
                <div class="bg-slate-50 rounded-md px-2.5 py-1.5 flex justify-between">
                    <span class="text-slate-500 font-sans">{{ __('Peak RX') }}</span>
                    <span class="font-semibold text-emerald-800">{{ $fmtMbps($graphData['stats']['maximum_rx'] ?? null) }}</span>
                </div>
                <div class="bg-slate-50 rounded-md px-2.5 py-1.5 flex justify-between">
                    <span class="text-slate-500 font-sans">{{ __('Peak TX') }}</span>
                    <span class="font-semibold text-cyan-800">{{ $fmtMbps($graphData['stats']['maximum_tx'] ?? null) }}</span>
                </div>
            </div>
        @endif
    </div>

    {{-- 5. Contracted Upstream Capacity Breakdown --}}
    @if(!empty($capacityBreakdown) && $selectedLink && (float)$selectedLink->total_mbps > 0)
        <div class="bg-white rounded-md border border-slate-200 shadow-xs p-3.5 space-y-2.5">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">{{ __('Contracted Capacity Breakdown') }}</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
                @foreach($capacityBreakdown as $part)
                    @php $pct = round(($part['mbps'] / max(1, (float)$selectedLink->total_mbps)) * 100, 1); @endphp
                    <div class="bg-slate-50 border border-slate-200/80 rounded-md p-2 space-y-1">
                        <div class="flex items-center justify-between text-[10.5px]">
                            <span class="font-semibold text-slate-700 truncate">{{ $part['label'] }}</span>
                            <span class="font-mono text-slate-500">{{ $pct }}%</span>
                        </div>
                        <div class="text-xs font-bold font-mono text-slate-900">{{ $fmtMbps($part['mbps']) }}</div>
                        <div class="h-1.5 bg-slate-200 rounded-full overflow-hidden">
                            <div class="h-full {{ $part['color'] }}" style="width: {{ min(100, $pct) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- 6. Upstream Links & Interface Mapping Table --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-3.5 py-2.5 bg-slate-50/70 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">{{ __('Upstream Links & Interfaces') }}</h3>
            <span class="text-[11px] font-mono text-slate-500">{{ __('Total') }}: {{ $upstreamLinks->count() }}</span>
        </div>
        <div class="m-[3px] overflow-x-auto">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th class="w-9 text-center no-sort">#</th>
                        <th class="text-center">{{ __('Link Name') }}</th>
                        <th class="text-center">{{ __('Router') }}</th>
                        <th class="text-center no-sort">{{ __('Interface Port') }}</th>
                        <th class="text-center">{{ __('Contracted') }}</th>
                        <th class="text-center">{{ __('Current RX') }}</th>
                        <th class="text-center">{{ __('Current TX') }}</th>
                        <th class="text-center">{{ __('Peak RX (24h)') }}</th>
                        <th class="text-center">{{ __('Load') }}</th>
                        <th class="text-center no-sort">{{ __('Status') }}</th>
                        <th class="text-center">{{ __('Last Sampled') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($upstreamLinks as $i => $link)
                        @php
                            $m = $linkMetrics[$link->id] ?? [];
                            $rIfaces = $routerInterfaces[$link->router_id] ?? [];
                            $isUp = in_array(strtoupper((string)$link->status), ['ACTIVE', 'UP'], true);
                        @endphp
                        <tr>
                            <td class="text-center font-mono text-slate-500 whitespace-nowrap">{{ $i + 1 }}</td>
                            <td class="text-left font-semibold text-slate-800 whitespace-nowrap">
                                <a href="{{ route('tenant.reports.mrtg', ['link_id' => $link->id, 'timescale' => $timescale]) }}" class="hover:text-cyan-700 hover:underline">{{ $link->link_name }}</a>
                            </td>
                            <td class="text-left text-slate-600 whitespace-nowrap">{{ $link->router?->name ?? '--' }}</td>
                            <td class="text-center whitespace-nowrap">
                                <form method="POST" action="{{ route('tenant.reports.mrtg.link-interface', $link->id) }}" class="inline-flex items-center gap-1 m-0">
                                    @csrf
                                    @if(!empty($rIfaces))
                                        <select name="interface_port" class="h-[28px] bg-slate-50 border border-slate-200 rounded px-2 text-[11px] font-mono focus:bg-white focus:border-cyan-500 focus:outline-none">
                                            <option value="">{{ __('Select interface...') }}</option>
                                            @foreach($rIfaces as $ri)
                                                <option value="{{ $ri['name'] }}" @selected($link->interface_port === $ri['name'])>
                                                    {{ $ri['name'] }}{{ $ri['running'] ? '' : ' (down)' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input type="text" name="interface_port" value="{{ $link->interface_port }}" placeholder="sfp-sfpplus1" class="h-[28px] w-32 bg-slate-50 border border-slate-200 rounded px-2 text-[11px] font-mono focus:bg-white focus:border-cyan-500 focus:outline-none">
                                    @endif
                                    <button type="submit" class="h-[28px] px-2 bg-cyan-600 hover:bg-cyan-700 text-white rounded text-[10.5px] font-semibold cursor-pointer">{{ __('Save') }}</button>
                                </form>
                            </td>
                            <td class="text-right font-mono font-semibold text-indigo-700 whitespace-nowrap">{{ $fmtMbps((float)$link->total_mbps) }}</td>
                            <td class="text-right font-mono text-emerald-700 whitespace-nowrap">{{ $fmtMbps($m['current_rx_mbps'] ?? null) }}</td>
                            <td class="text-right font-mono text-cyan-700 whitespace-nowrap">{{ $fmtMbps($m['current_tx_mbps'] ?? null) }}</td>
                            <td class="text-right font-mono text-slate-800 whitespace-nowrap">{{ $fmtMbps($m['peak_rx_mbps'] ?? null) }}</td>
                            <td class="text-center font-mono whitespace-nowrap">{{ isset($m['load_pct']) && $m['load_pct'] !== null ? $m['load_pct'] . '%' : '--' }}</td>
                            <td class="text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $isUp ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                    {{ strtoupper((string)$link->status) }}
                                </span>
                            </td>
                            <td class="text-center font-mono text-slate-600 whitespace-nowrap">
                                {{ !empty($m['last_sampled_at']) ? $m['last_sampled_at']->format('d M y, H:i') : '--' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-8 text-slate-400 text-xs">{{ __('No upstream links found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function upstreamMrtgPage() {
    let chart = null;
    let timer = null;
    const isLive = @js($timescale === 'live');
    const selectedLinkId = @js($selectedLink?->id);
    const hasPort = @js($hasSelectedPort);
    const initialGraph = @js($graphData);
    const liveUrl = @js(route('tenant.reports.mrtg.live'));

    return {
        init() {
            this.renderChart();
            if (isLive && selectedLinkId && hasPort) {
                this.pollLive();
                timer = setInterval(() => this.pollLive(), 5000);
            }
        },
        stopLive() {
            if (timer) {
                clearInterval(timer);
                timer = null;
            }
        },
        renderChart() {
            const canvas = document.getElementById('upstreamMrtgChart');
            if (!canvas) return;
            if (chart) chart.destroy();
            chart = new Chart(canvas, {
                type: 'line',
                data: {
                    labels: [...(initialGraph.labels || [])],
                    datasets: [
                        {
                            label: @js(__('In (RX)')),
                            data: [...(initialGraph.rx_series || [])],
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.14)',
                            fill: true,
                            tension: 0.25,
                            borderWidth: 2,
                            pointRadius: isLive ? 2 : 1.5,
                        },
                        {
                            label: @js(__('Out (TX)')),
                            data: [...(initialGraph.tx_series || [])],
                            borderColor: '#06b6d4',
                            backgroundColor: 'rgba(6, 182, 212, 0.10)',
                            fill: true,
                            tension: 0.25,
                            borderWidth: 2,
                            pointRadius: isLive ? 2 : 1.5,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 8,
                            callbacks: {
                                label: (ctx) => `${ctx.dataset.label}: ${Number(ctx.parsed.y).toFixed(2)} Mbps`
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { color: '#f1f5f9' },
                            ticks: { font: { size: 10, family: 'monospace' }, color: '#64748b', maxTicksLimit: 14 }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: '#e2e8f0' },
                            ticks: {
                                font: { size: 10, family: 'monospace' },
                                color: '#64748b',
                                callback: (v) => v >= 1000 ? `${(v / 1000).toFixed(1)} Gbps` : `${v} Mbps`
                            }
                        }
                    }
                }
            });
        },
        async pollLive() {
            const statusEl = document.getElementById('liveStatusText');
            try {
                const res = await fetch(`${liveUrl}?link_id=${encodeURIComponent(selectedLinkId)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!data.success) {
                    if (statusEl) statusEl.textContent = data.message || @js(__('Router offline'));
                    return;
                }
                if (statusEl) statusEl.textContent = `@ ${data.timestamp}`;
                const rxEl = document.getElementById('kpiCurRx');
                const txEl = document.getElementById('kpiCurTx');
                if (rxEl) rxEl.textContent = data.rx_formatted;
                if (txEl) txEl.textContent = data.tx_formatted;

                if (chart) {
                    chart.data.labels.push(data.timestamp);
                    chart.data.datasets[0].data.push(data.rx_mbps);
                    chart.data.datasets[1].data.push(data.tx_mbps);
                    if (chart.data.labels.length > 40) {
                        chart.data.labels.shift();
                        chart.data.datasets[0].data.shift();
                        chart.data.datasets[1].data.shift();
                    }
                    chart.update('none');
                }
            } catch (e) {
                if (statusEl) statusEl.textContent = @js(__('Poll error'));
            }
        }
    };
}
</script>
@endpush
