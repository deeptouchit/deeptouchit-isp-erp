<?php

namespace App\Http\Controllers\Tenant\Report;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantRouter;
use App\Models\TenantUpstreamLink;
use App\Models\TenantUpstreamMrtgSample;
use App\Services\Network\MikrotikApiService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantMrtgReportController extends Controller
{
    protected function getTenant(): Tenant
    {
        $user = auth()->user();
        abort_if($user?->reseller_id !== null, 403, __('Reseller accounts cannot access ISP Upstream MRTG reports.'));

        $tenant = $user?->tenant;
        if (! $tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }
        $tenantId = session('tenant_id');
        if (! $tenant && $tenantId) {
            $tenant = Tenant::find($tenantId);
        }

        if (! $tenant) {
            abort(403, __('Tenant context not found. Please log in.'));
        }

        return $tenant;
    }

    public function index(Request $request): View
    {
        $tenant = $this->getTenant();
        $timescale = strtolower((string) $request->input('timescale', 'daily'));
        if (! in_array($timescale, ['live', 'daily', 'weekly', 'monthly', 'yearly'], true)) {
            $timescale = 'daily';
        }

        $upstreamLinks = TenantUpstreamLink::query()
            ->with(['router:id,name,ip_address,status,is_active', 'provider:id,name'])
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('total_mbps')
            ->orderBy('link_name')
            ->get();

        $activeLinks = $upstreamLinks->filter(fn ($l) => in_array(strtoupper((string) $l->status), ['ACTIVE', 'UP'], true))->values();
        $contractedTotalMbps = (float) $activeLinks->sum('total_mbps');

        $selectedLinkId = (int) $request->input('link_id', 0);
        $selectedLink = $selectedLinkId > 0
            ? $upstreamLinks->firstWhere('id', $selectedLinkId)
            : ($activeLinks->first() ?? $upstreamLinks->first());

        $hasSampleTable = Schema::hasTable('tenant_upstream_mrtg_samples');

        // Build per-link real metrics from the latest samples (zero fake fallbacks).
        $linkMetrics = [];
        foreach ($upstreamLinks as $link) {
            $latest = null;
            $peakRx = null;
            $peakTx = null;
            $p95Rx = null;
            $sampleCount = 0;

            if ($hasSampleTable && ! empty($link->interface_port)) {
                $base = TenantUpstreamMrtgSample::query()
                    ->where('tenant_id', $tenant->id)
                    ->where('upstream_link_id', $link->id)
                    ->where('is_counter_reset', false)
                    ->whereNotNull('elapsed_seconds');

                $last24h = (clone $base)->where('sampled_at', '>=', Carbon::now()->subHours(24));
                $sampleCount = (clone $last24h)->count();
                $latest = (clone $base)->orderByDesc('sampled_at')->orderByDesc('id')->first();

                if ($sampleCount > 0) {
                    $peakRx = round(((float) (clone $last24h)->max('rx_bps')) / 1_000_000, 2);
                    $peakTx = round(((float) (clone $last24h)->max('tx_bps')) / 1_000_000, 2);
                    $p95Rx = $this->calculatePercentile(
                        (clone $last24h)->pluck('rx_bps')->map(fn ($v) => (float) $v / 1_000_000)->all(),
                        95
                    );
                }
            }

            $curRx = $latest ? round(((float) $latest->rx_bps) / 1_000_000, 2) : null;
            $curTx = $latest ? round(((float) $latest->tx_bps) / 1_000_000, 2) : null;
            $contracted = (float) ($link->total_mbps ?? 0);
            $loadPct = ($curRx !== null && $contracted > 0)
                ? round(min(100, (max($curRx, $curTx ?? 0) / $contracted) * 100), 1)
                : null;

            $linkMetrics[$link->id] = [
                'current_rx_mbps' => $curRx,
                'current_tx_mbps' => $curTx,
                'peak_rx_mbps' => $peakRx,
                'peak_tx_mbps' => $peakTx,
                'p95_rx_mbps' => $p95Rx,
                'load_pct' => $loadPct,
                'sample_count' => $sampleCount,
                'last_sampled_at' => $latest?->sampled_at,
            ];
        }

        // Build graph series for the selected upstream link.
        $graphData = $hasSampleTable && $selectedLink && ! empty($selectedLink->interface_port)
            ? $this->buildGraphSeries($tenant->id, $selectedLink, $timescale)
            : $this->emptyGraphSeries();

        $selectedMetrics = $selectedLink ? ($linkMetrics[$selectedLink->id] ?? null) : null;

        // Fetch live interface list per router (for mapping upstream link interface_port cleanly).
        $routerInterfaces = [];
        $routerIds = $upstreamLinks->pluck('router_id')->filter()->unique()->values();
        if ($routerIds->isNotEmpty()) {
            $mikrotik = app(MikrotikApiService::class);
            $routers = TenantRouter::where('tenant_id', $tenant->id)
                ->whereIn('id', $routerIds)
                ->where('is_active', true)
                ->get();

            foreach ($routers as $router) {
                try {
                    $res = $mikrotik->getInterfaces($router);
                    if (! empty($res['success']) && ! empty($res['data']) && is_array($res['data'])) {
                        $routerInterfaces[$router->id] = collect($res['data'])
                            ->filter(fn ($iface) => ! empty($iface['name']))
                            ->map(fn ($iface) => [
                                'name' => (string) $iface['name'],
                                'running' => ! empty($iface['running']),
                                'disabled' => ! empty($iface['disabled']),
                                'type' => (string) ($iface['type'] ?? ''),
                            ])
                            ->sortBy('name')
                            ->values()
                            ->all();
                    }
                } catch (\Throwable $e) {
                    Log::warning("MRTG interface list failed for router {$router->name}: {$e->getMessage()}");
                }
            }
        }

        $capacityBreakdown = $selectedLink ? [
            ['label' => 'Global / IIG', 'mbps' => (float) ($selectedLink->global_mbps ?? 0), 'color' => 'bg-indigo-500'],
            ['label' => 'GGC (Google)', 'mbps' => (float) ($selectedLink->ggc_mbps ?? 0), 'color' => 'bg-emerald-500'],
            ['label' => 'FNA (Meta)', 'mbps' => (float) ($selectedLink->fna_mbps ?? 0), 'color' => 'bg-blue-500'],
            ['label' => 'BDIX Peering', 'mbps' => (float) ($selectedLink->bdix_mbps ?? 0), 'color' => 'bg-cyan-500'],
            ['label' => 'CDN / Cache', 'mbps' => (float) ($selectedLink->cdn_mbps ?? 0), 'color' => 'bg-amber-500'],
            ['label' => 'Other', 'mbps' => (float) ($selectedLink->other_mbps ?? 0), 'color' => 'bg-slate-400'],
        ] : [];
        $capacityBreakdown = array_values(array_filter($capacityBreakdown, fn ($item) => $item['mbps'] > 0));

        $kpis = [
            'contracted_mbps' => $selectedLink ? (float) $selectedLink->total_mbps : $contractedTotalMbps,
            'current_rx_mbps' => $graphData['stats']['current_rx'] ?? ($selectedMetrics['current_rx_mbps'] ?? null),
            'current_tx_mbps' => $graphData['stats']['current_tx'] ?? ($selectedMetrics['current_tx_mbps'] ?? null),
            'peak_rx_mbps' => $graphData['stats']['maximum_rx'] ?? ($selectedMetrics['peak_rx_mbps'] ?? null),
            'peak_tx_mbps' => $graphData['stats']['maximum_tx'] ?? ($selectedMetrics['peak_tx_mbps'] ?? null),
            'p95_rx_mbps' => $graphData['stats']['p95_rx'] ?? ($selectedMetrics['p95_rx_mbps'] ?? null),
            'load_pct' => $selectedMetrics['load_pct'] ?? null,
        ];

        return view('tenant.reports.mrtg', compact(
            'tenant',
            'timescale',
            'upstreamLinks',
            'selectedLink',
            'linkMetrics',
            'graphData',
            'kpis',
            'routerInterfaces',
            'capacityBreakdown',
            'contractedTotalMbps'
        ));
    }

    public function updateLinkInterface(Request $request, int $id): RedirectResponse
    {
        $tenant = $this->getTenant();
        $link = TenantUpstreamLink::where('tenant_id', $tenant->id)->findOrFail($id);

        $validated = $request->validate([
            'interface_port' => ['required', 'string', 'max:120'],
        ]);

        $port = trim($validated['interface_port']);
        $link->update(['interface_port' => $port]);

        // Take an immediate baseline sample so subsequent 5-minute runs produce delta Mbps right away.
        try {
            Artisan::call('network:sample-upstream-mrtg', ['--tenant' => $tenant->id]);
        } catch (\Throwable $e) {
            Log::warning("Initial upstream MRTG baseline sample failed: {$e->getMessage()}");
        }

        return redirect()
            ->route('tenant.reports.mrtg', ['link_id' => $link->id])
            ->with('success', __('Upstream interface mapped to :port. Counter-delta samples will accumulate every 5 minutes.', ['port' => $port]));
    }

    public function liveData(Request $request): JsonResponse
    {
        $tenant = $this->getTenant();
        $linkId = (int) $request->input('link_id', 0);
        $routerId = (int) $request->input('router_id', 0);
        $interface = trim((string) $request->input('interface', ''));

        $router = null;
        if ($linkId > 0) {
            $link = TenantUpstreamLink::where('tenant_id', $tenant->id)->find($linkId);
            if ($link) {
                $router = $link->router_id ? TenantRouter::where('tenant_id', $tenant->id)->find($link->router_id) : null;
                if ($interface === '' && ! empty($link->interface_port)) {
                    $interface = trim((string) $link->interface_port);
                }
            }
        } elseif ($routerId > 0) {
            $router = TenantRouter::where('tenant_id', $tenant->id)->find($routerId);
        }

        if (! $router || $interface === '') {
            return response()->json([
                'success' => false,
                'source' => 'unconfigured',
                'message' => __('Select an upstream link with a configured router interface.'),
            ], 422);
        }

        try {
            $mikrotik = app(MikrotikApiService::class);
            $traffic = $mikrotik->getInterfaceTraffic($router, $interface);

            if (! empty($traffic['success'])) {
                $rxMbps = round((float) ($traffic['rx_mbps'] ?? 0), 2);
                $txMbps = round((float) ($traffic['tx_mbps'] ?? 0), 2);

                return response()->json([
                    'success' => true,
                    'source' => 'mikrotik_live',
                    'timestamp' => Carbon::now()->format('H:i:s'),
                    'rx_mbps' => $rxMbps,
                    'tx_mbps' => $txMbps,
                    'rx_formatted' => $this->formatMbps($rxMbps),
                    'tx_formatted' => $this->formatMbps($txMbps),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning("MRTG live polling failed for {$router->name}/{$interface}: {$e->getMessage()}");
        }

        return response()->json([
            'success' => false,
            'source' => 'offline',
            'message' => __('Could not read live traffic from the router interface.'),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $tenant = $this->getTenant();
        $linkId = (int) $request->input('link_id', 0);
        $timescale = strtolower((string) $request->input('timescale', 'daily'));

        $link = $linkId > 0
            ? TenantUpstreamLink::with('router:id,name')->where('tenant_id', $tenant->id)->find($linkId)
            : TenantUpstreamLink::with('router:id,name')->where('tenant_id', $tenant->id)->orderByDesc('total_mbps')->first();

        $series = ($link && Schema::hasTable('tenant_upstream_mrtg_samples') && ! empty($link->interface_port))
            ? $this->buildGraphSeries($tenant->id, $link, in_array($timescale, ['daily', 'weekly', 'monthly', 'yearly'], true) ? $timescale : 'daily')
            : $this->emptyGraphSeries();

        $filename = 'upstream_mrtg_' . date('Y_m_d_His') . '.csv';

        return response()->streamDownload(function () use ($tenant, $link, $timescale, $series) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [__('Upstream MRTG Report') . ' - ' . ($tenant->company_name ?? $tenant->name)]);
            fputcsv($handle, [__('Link'), $link?->link_name ?? '--', __('Router'), $link?->router?->name ?? '--', __('Interface'), $link?->interface_port ?? '--', __('Timescale'), strtoupper($timescale)]);
            fputcsv($handle, []);
            fputcsv($handle, [__('Time'), __('Download RX (Mbps)'), __('Upload TX (Mbps)')]);

            foreach ($series['labels'] as $i => $label) {
                fputcsv($handle, [
                    $label,
                    $series['rx_series'][$i] ?? 0,
                    $series['tx_series'][$i] ?? 0,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function printReport(Request $request): View
    {
        $tenant = $this->getTenant();
        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $upstreamLinks = TenantUpstreamLink::with(['router:id,name,ip_address,status'])
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('total_mbps')
            ->get();

        $activeLinks = $upstreamLinks->filter(fn ($l) => in_array(strtoupper((string) $l->status), ['ACTIVE', 'UP'], true));
        $contractedUpstreamCapacityMbps = (float) $activeLinks->sum('total_mbps');
        $hasSampleTable = Schema::hasTable('tenant_upstream_mrtg_samples');

        $interfacesMatrix = [];
        $peakDownloadMbps = 0.0;
        $peakUploadMbps = 0.0;

        foreach ($upstreamLinks as $link) {
            $latest = null;
            $peakRx = 0.0;
            $peakTx = 0.0;
            if ($hasSampleTable && ! empty($link->interface_port)) {
                $base = TenantUpstreamMrtgSample::where('tenant_id', $tenant->id)
                    ->where('upstream_link_id', $link->id)
                    ->where('is_counter_reset', false)
                    ->whereNotNull('elapsed_seconds');
                $latest = (clone $base)->orderByDesc('sampled_at')->first();
                $peakRx = round(((float) (clone $base)->where('sampled_at', '>=', Carbon::now()->subHours(24))->max('rx_bps')) / 1_000_000, 2);
                $peakTx = round(((float) (clone $base)->where('sampled_at', '>=', Carbon::now()->subHours(24))->max('tx_bps')) / 1_000_000, 2);
            }

            $peakDownloadMbps = max($peakDownloadMbps, $peakRx);
            $peakUploadMbps = max($peakUploadMbps, $peakTx);
            $curRx = $latest ? round(((float) $latest->rx_bps) / 1_000_000, 2) : 0.0;
            $curTx = $latest ? round(((float) $latest->tx_bps) / 1_000_000, 2) : 0.0;
            $cap = (float) $link->total_mbps;

            $interfacesMatrix[] = [
                'router_name' => $link->router?->name ?? '--',
                'name' => $link->interface_port ?: '--',
                'type_label' => $link->link_name,
                'capacity_label' => $this->formatMbps($cap),
                'rx_mbps' => $curRx,
                'tx_mbps' => $curTx,
                'peak_rx_mbps' => $peakRx,
                'peak_tx_mbps' => $peakTx,
                'load_pct' => $cap > 0 ? round(min(100, (max($curRx, $curTx) / $cap) * 100), 1) : 0,
                'status' => strtoupper((string) $link->status),
                'status_label' => strtoupper((string) $link->status),
            ];
        }

        $selectedRouter = $upstreamLinks->first()?->router;
        $allRouters = $upstreamLinks->pluck('router')->filter()->unique('id')->values();
        $totalSubscribedBandwidthMbps = $contractedUpstreamCapacityMbps;
        $bdixPeakMbps = 0.0;
        $upstreamUtilizationPct = $contractedUpstreamCapacityMbps > 0
            ? round(min(100, ($peakDownloadMbps / $contractedUpstreamCapacityMbps) * 100), 1)
            : 0.0;

        return view('tenant.reports.mrtg_print', compact(
            'tenant',
            'currencySymbol',
            'allRouters',
            'selectedRouter',
            'totalSubscribedBandwidthMbps',
            'contractedUpstreamCapacityMbps',
            'peakDownloadMbps',
            'peakUploadMbps',
            'bdixPeakMbps',
            'upstreamUtilizationPct',
            'interfacesMatrix'
        ));
    }

    protected function buildGraphSeries(int $tenantId, TenantUpstreamLink $link, string $timescale): array
    {
        $base = TenantUpstreamMrtgSample::query()
            ->where('tenant_id', $tenantId)
            ->where('upstream_link_id', $link->id)
            ->where('is_counter_reset', false)
            ->whereNotNull('elapsed_seconds');

        $rows = collect();
        $labels = [];
        $rxSeries = [];
        $txSeries = [];

        if ($timescale === 'live') {
            $samples = (clone $base)
                ->where('sampled_at', '>=', Carbon::now()->subHours(2))
                ->orderByDesc('sampled_at')
                ->limit(24)
                ->get()
                ->reverse()
                ->values();

            foreach ($samples as $s) {
                $labels[] = $s->sampled_at->format('H:i:s');
                $rxSeries[] = round($s->rx_bps / 1_000_000, 2);
                $txSeries[] = round($s->tx_bps / 1_000_000, 2);
            }
        } elseif ($timescale === 'weekly') {
            $samples = (clone $base)
                ->where('sampled_at', '>=', Carbon::now()->subDays(7))
                ->orderBy('sampled_at')
                ->get()
                ->groupBy(fn ($s) => $s->sampled_at->format('Y-m-d H:00'));

            foreach ($samples as $bucket => $group) {
                $labels[] = Carbon::createFromFormat('Y-m-d H:i', $bucket)->format('D H:i');
                $rxSeries[] = round($group->avg('rx_bps') / 1_000_000, 2);
                $txSeries[] = round($group->avg('tx_bps') / 1_000_000, 2);
            }
        } elseif ($timescale === 'monthly') {
            $samples = (clone $base)
                ->where('sampled_at', '>=', Carbon::now()->subDays(30))
                ->orderBy('sampled_at')
                ->get()
                ->groupBy(fn ($s) => $s->sampled_at->format('Y-m-d'));

            foreach ($samples as $bucket => $group) {
                $labels[] = Carbon::createFromFormat('Y-m-d', $bucket)->format('d M');
                $rxSeries[] = round($group->max('rx_bps') / 1_000_000, 2);
                $txSeries[] = round($group->max('tx_bps') / 1_000_000, 2);
            }
        } elseif ($timescale === 'yearly') {
            $samples = (clone $base)
                ->where('sampled_at', '>=', Carbon::now()->subMonths(12))
                ->orderBy('sampled_at')
                ->get()
                ->groupBy(fn ($s) => $s->sampled_at->format('Y-m'));

            foreach ($samples as $bucket => $group) {
                $labels[] = Carbon::createFromFormat('Y-m', $bucket)->format('M Y');
                $rxSeries[] = round($group->max('rx_bps') / 1_000_000, 2);
                $txSeries[] = round($group->max('tx_bps') / 1_000_000, 2);
            }
        } else {
            // daily (24h raw 5-minute counter-delta points)
            $samples = (clone $base)
                ->where('sampled_at', '>=', Carbon::now()->subHours(24))
                ->orderBy('sampled_at')
                ->get();

            foreach ($samples as $s) {
                $labels[] = $s->sampled_at->format('H:i');
                $rxSeries[] = round($s->rx_bps / 1_000_000, 2);
                $txSeries[] = round($s->tx_bps / 1_000_000, 2);
            }
        }

        if (empty($rxSeries)) {
            return $this->emptyGraphSeries();
        }

        return [
            'labels' => $labels,
            'rx_series' => $rxSeries,
            'tx_series' => $txSeries,
            'stats' => [
                'current_rx' => end($rxSeries),
                'current_tx' => end($txSeries),
                'average_rx' => round(array_sum($rxSeries) / count($rxSeries), 2),
                'average_tx' => round(array_sum($txSeries) / count($txSeries), 2),
                'maximum_rx' => max($rxSeries),
                'maximum_tx' => max($txSeries),
                'p95_rx' => $this->calculatePercentile($rxSeries, 95),
                'p95_tx' => $this->calculatePercentile($txSeries, 95),
            ],
        ];
    }

    protected function emptyGraphSeries(): array
    {
        return [
            'labels' => [],
            'rx_series' => [],
            'tx_series' => [],
            'stats' => [
                'current_rx' => null,
                'current_tx' => null,
                'average_rx' => null,
                'average_tx' => null,
                'maximum_rx' => null,
                'maximum_tx' => null,
                'p95_rx' => null,
                'p95_tx' => null,
            ],
        ];
    }

    protected function calculatePercentile(array $values, int $percentile): ?float
    {
        if (empty($values)) {
            return null;
        }
        sort($values, SORT_NUMERIC);
        $index = (int) ceil(($percentile / 100) * count($values)) - 1;
        $index = max(0, min(count($values) - 1, $index));

        return round((float) $values[$index], 2);
    }

    protected function formatMbps(float $mbps): string
    {
        return $mbps >= 1000
            ? round($mbps / 1000, 2) . ' Gbps'
            : round($mbps, 1) . ' Mbps';
    }
}
