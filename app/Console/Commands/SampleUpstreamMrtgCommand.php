<?php

namespace App\Console\Commands;

use App\Models\TenantRouter;
use App\Models\TenantUpstreamLink;
use App\Models\TenantUpstreamMrtgSample;
use App\Services\Network\MikrotikApiService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SampleUpstreamMrtgCommand extends Command
{
    protected $signature = 'network:sample-upstream-mrtg {--tenant= : Sample a single tenant ID} {--retention-days=45 : Delete raw samples older than this many days}';

    protected $description = 'Collect 5-minute counter-delta MRTG traffic samples for configured upstream router interfaces.';

    public function handle(MikrotikApiService $mikrotik): int
    {
        if (! Schema::hasTable('tenant_upstream_mrtg_samples') || ! Schema::hasTable('tenant_upstream_links')) {
            $this->warn('Upstream MRTG tables are not migrated yet.');
            return self::SUCCESS;
        }

        $tenantFilter = $this->option('tenant');
        $links = TenantUpstreamLink::query()
            ->whereIn(DB::raw('UPPER(status)'), ['ACTIVE', 'UP'])
            ->whereNotNull('router_id')
            ->whereNotNull('interface_port')
            ->where('interface_port', '!=', '')
            ->when($tenantFilter, fn ($q) => $q->where('tenant_id', (int) $tenantFilter))
            ->get();

        if ($links->isEmpty()) {
            $this->info('No active upstream links have a router interface_port configured.');
            return self::SUCCESS;
        }

        $sampledAt = Carbon::now();
        $saved = 0;
        $skipped = 0;
        $byRouter = $links->groupBy('router_id');

        foreach ($byRouter as $routerId => $routerLinks) {
            $router = TenantRouter::where('is_active', true)->find($routerId);
            if (! $router) {
                $skipped += $routerLinks->count();
                continue;
            }

            try {
                $ifaceResult = $mikrotik->getInterfaces($router);
            } catch (\Throwable $e) {
                Log::warning("Upstream MRTG poll failed for router {$router->name}: {$e->getMessage()}");
                $skipped += $routerLinks->count();
                continue;
            }

            if (empty($ifaceResult['success']) || empty($ifaceResult['data']) || ! is_array($ifaceResult['data'])) {
                $skipped += $routerLinks->count();
                continue;
            }

            $ifaceMap = [];
            foreach ($ifaceResult['data'] as $iface) {
                $name = trim((string) ($iface['name'] ?? ''));
                if ($name !== '') {
                    $ifaceMap[strtolower($name)] = $iface;
                }
            }

            foreach ($routerLinks as $link) {
                $portName = trim((string) $link->interface_port);
                $iface = $ifaceMap[strtolower($portName)] ?? null;
                if (! $iface) {
                    $skipped++;
                    continue;
                }

                $rxBytes = max(0, (int) ($iface['rx_byte'] ?? 0));
                $txBytes = max(0, (int) ($iface['tx_byte'] ?? 0));

                $prev = TenantUpstreamMrtgSample::query()
                    ->where('tenant_id', $link->tenant_id)
                    ->where('router_id', $router->id)
                    ->where('interface_name', $portName)
                    ->orderByDesc('sampled_at')
                    ->orderByDesc('id')
                    ->first();

                $rxBps = 0;
                $txBps = 0;
                $elapsed = null;
                $isReset = false;

                if ($prev) {
                    $elapsed = max(1, (int) $prev->sampled_at->diffInSeconds($sampledAt));
                    if ($rxBytes < (int) $prev->rx_bytes || $txBytes < (int) $prev->tx_bytes) {
                        // Router rebooted or 32/64-bit counter wrapped; do not inject fake spike.
                        $isReset = true;
                    } else {
                        $rxBps = (int) round((($rxBytes - (int) $prev->rx_bytes) * 8) / $elapsed);
                        $txBps = (int) round((($txBytes - (int) $prev->tx_bytes) * 8) / $elapsed);
                    }
                }

                TenantUpstreamMrtgSample::create([
                    'tenant_id' => $link->tenant_id,
                    'upstream_link_id' => $link->id,
                    'router_id' => $router->id,
                    'interface_name' => $portName,
                    'sampled_at' => $sampledAt,
                    'rx_bytes' => $rxBytes,
                    'tx_bytes' => $txBytes,
                    'rx_bps' => $rxBps,
                    'tx_bps' => $txBps,
                    'elapsed_seconds' => $elapsed,
                    'is_counter_reset' => $isReset,
                    'source' => 'mikrotik',
                ]);
                $saved++;
            }
        }

        $retentionDays = max(7, (int) $this->option('retention-days'));
        $cutoff = Carbon::now()->subDays($retentionDays);
        $pruned = TenantUpstreamMrtgSample::where('sampled_at', '<', $cutoff)->delete();

        $this->info("Upstream MRTG sampled: {$saved}, skipped: {$skipped}, pruned: {$pruned}.");

        return self::SUCCESS;
    }
}
