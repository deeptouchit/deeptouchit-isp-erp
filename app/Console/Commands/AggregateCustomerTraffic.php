<?php

namespace App\Console\Commands;

use App\Models\TenantCustomerTrafficMonthly;
use App\Models\TenantCustomerTrafficSample;
use Illuminate\Console\Command;

class AggregateCustomerTraffic extends Command
{
    protected $signature = 'network:aggregate-customer-traffic {--tenant=}';
    protected $description = 'Aggregate monthly customer traffic and prune raw samples older than 31 days.';

    public function handle(): int
    {
        $query = TenantCustomerTrafficSample::query();
        if ($this->option('tenant')) $query->where('tenant_id', (int) $this->option('tenant'));
        $samples = $query->orderBy('customer_id')->orderBy('router_id')->orderBy('billing_month')->orderBy('sampled_at')->get();
        $rows = $samples->groupBy(fn ($sample) => $sample->tenant_id.'|'.$sample->customer_id.'|'.$sample->billing_month)
            ->map(function ($group) {
                $previous = [];
                $rxBytes = 0;
                $txBytes = 0;
                foreach ($group as $sample) {
                    $routerKey = (string) $sample->router_id;
                    $previousRx = $previous[$routerKey]['rx'] ?? null;
                    $previousTx = $previous[$routerKey]['tx'] ?? null;
                    $rxBytes += $sample->rx_delta_bytes !== null
                        ? (int) $sample->rx_delta_bytes
                        : ($previousRx !== null && (int) $sample->rx_bytes >= $previousRx ? (int) $sample->rx_bytes - $previousRx : (int) $sample->rx_bytes);
                    $txBytes += $sample->tx_delta_bytes !== null
                        ? (int) $sample->tx_delta_bytes
                        : ($previousTx !== null && (int) $sample->tx_bytes >= $previousTx ? (int) $sample->tx_bytes - $previousTx : (int) $sample->tx_bytes);
                    $previous[$routerKey] = ['rx' => (int) $sample->rx_bytes, 'tx' => (int) $sample->tx_bytes];
                }
                $first = $group->first();
                return (object) [
                    'tenant_id' => $first->tenant_id,
                    'customer_id' => $first->customer_id,
                    'billing_month' => $first->billing_month,
                    'rx_bytes' => $rxBytes,
                    'tx_bytes' => $txBytes,
                    'peak_rx_bps' => $group->max('rx_bps'),
                    'peak_tx_bps' => $group->max('tx_bps'),
                    'sample_count' => $group->count(),
                ];
            });
        foreach ($rows as $row) {
                TenantCustomerTrafficMonthly::updateOrCreate(
                    ['customer_id' => $row->customer_id, 'billing_month' => $row->billing_month],
                    ['tenant_id' => $row->tenant_id, 'rx_bytes' => $row->rx_bytes, 'tx_bytes' => $row->tx_bytes, 'peak_rx_bps' => $row->peak_rx_bps, 'peak_tx_bps' => $row->peak_tx_bps, 'sample_count' => $row->sample_count, 'aggregated_at' => now()]
                );
        }
        $prune = TenantCustomerTrafficSample::where('sampled_at', '<', now()->subDays(31));
        if ($this->option('tenant')) $prune->where('tenant_id', (int) $this->option('tenant'));
        $prune->delete();
        return self::SUCCESS;
    }
}
