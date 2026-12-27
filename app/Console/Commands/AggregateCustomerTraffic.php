<?php

namespace App\Console\Commands;

use App\Models\TenantCustomerTrafficMonthly;
use App\Models\TenantCustomerTrafficSample;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AggregateCustomerTraffic extends Command
{
    protected $signature = 'network:aggregate-customer-traffic {--tenant=} {--backfill-null-deltas : Persist computed deltas for legacy NULL rows}';
    protected $description = 'Aggregate monthly customer traffic and prune raw samples older than 31 days.';

    public function handle(): int
    {
        $tenantId = $this->option('tenant') ? (int) $this->option('tenant') : null;
        $backfill = (bool) $this->option('backfill-null-deltas');
        $table = (new TenantCustomerTrafficSample)->getTable();
        $now = now();

        // Fast SQL aggregation: avoids loading millions of raw sample rows into PHP RAM.
        $summaryQuery = DB::table($table)
            ->select([
                'tenant_id',
                'customer_id',
                'billing_month',
                DB::raw('SUM(COALESCE(rx_delta_bytes, 0)) as rx_bytes'),
                DB::raw('SUM(COALESCE(tx_delta_bytes, 0)) as tx_bytes'),
                DB::raw('MAX(rx_bps) as peak_rx_bps'),
                DB::raw('MAX(tx_bps) as peak_tx_bps'),
                DB::raw('COUNT(*) as sample_count'),
                DB::raw('SUM(CASE WHEN rx_delta_bytes IS NULL OR tx_delta_bytes IS NULL THEN 1 ELSE 0 END) as null_delta_count'),
            ])
            ->groupBy('tenant_id', 'customer_id', 'billing_month');

        if ($tenantId) {
            $summaryQuery->where('tenant_id', $tenantId);
        }

        $processed = 0;
        $fallbackGroups = 0;
        $backfilledRows = 0;

        foreach ($summaryQuery->cursor() as $row) {
            $rxBytes = (int) $row->rx_bytes;
            $txBytes = (int) $row->tx_bytes;

            // Only stream raw rows for a single customer+month if legacy null deltas exist.
            if ((int) $row->null_delta_count > 0) {
                $fallbackGroups++;
                $rxBytes = 0;
                $txBytes = 0;
                $previous = [];

                $groupCursor = DB::table($table)
                    ->select(['id', 'router_id', 'rx_bytes', 'tx_bytes', 'rx_delta_bytes', 'tx_delta_bytes'])
                    ->where('tenant_id', $row->tenant_id)
                    ->where('customer_id', $row->customer_id)
                    ->where('billing_month', $row->billing_month)
                    ->orderBy('router_id')
                    ->orderBy('sampled_at')
                    ->cursor();

                foreach ($groupCursor as $sample) {
                    $routerKey = (string) $sample->router_id;
                    $previousRx = $previous[$routerKey]['rx'] ?? null;
                    $previousTx = $previous[$routerKey]['tx'] ?? null;
                    $currentRx = (int) $sample->rx_bytes;
                    $currentTx = (int) $sample->tx_bytes;

                    $rxDelta = $sample->rx_delta_bytes !== null
                        ? (int) $sample->rx_delta_bytes
                        : ($previousRx !== null && $currentRx >= $previousRx ? $currentRx - $previousRx : $currentRx);

                    $txDelta = $sample->tx_delta_bytes !== null
                        ? (int) $sample->tx_delta_bytes
                        : ($previousTx !== null && $currentTx >= $previousTx ? $currentTx - $previousTx : $currentTx);

                    if ($backfill && ($sample->rx_delta_bytes === null || $sample->tx_delta_bytes === null)) {
                        DB::table($table)
                            ->where('id', $sample->id)
                            ->update([
                                'rx_delta_bytes' => $rxDelta,
                                'tx_delta_bytes' => $txDelta,
                            ]);
                        $backfilledRows++;
                    }

                    $rxBytes += $rxDelta;
                    $txBytes += $txDelta;
                    $previous[$routerKey] = ['rx' => $currentRx, 'tx' => $currentTx];
                }
            }

            TenantCustomerTrafficMonthly::updateOrCreate(
                ['customer_id' => $row->customer_id, 'billing_month' => $row->billing_month],
                [
                    'tenant_id' => $row->tenant_id,
                    'rx_bytes' => $rxBytes,
                    'tx_bytes' => $txBytes,
                    'peak_rx_bps' => $row->peak_rx_bps,
                    'peak_tx_bps' => $row->peak_tx_bps,
                    'sample_count' => (int) $row->sample_count,
                    'aggregated_at' => $now,
                ]
            );

            $processed++;
        }

        // Batch-prune raw samples older than 31 days to avoid large table locks.
        $cutoff = now()->subDays(31);
        $pruned = 0;

        do {
            $pruneQuery = DB::table($table)
                ->where('sampled_at', '<', $cutoff)
                ->limit(5000);

            if ($tenantId) {
                $pruneQuery->where('tenant_id', $tenantId);
            }

            $deleted = $pruneQuery->delete();
            $pruned += $deleted;
        } while ($deleted === 5000);

        $peakMb = round(memory_get_peak_usage(true) / 1048576, 1);
        $this->info("Aggregated {$processed} groups (fallback: {$fallbackGroups}, backfilled: {$backfilledRows}), pruned {$pruned} samples. Peak RAM: {$peakMb} MB");

        return self::SUCCESS;
    }
}
