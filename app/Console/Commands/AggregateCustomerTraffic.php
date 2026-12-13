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
        $query->selectRaw('tenant_id, customer_id, billing_month, SUM(rx_bytes) rx_bytes, SUM(tx_bytes) tx_bytes, MAX(rx_bps) peak_rx_bps, MAX(tx_bps) peak_tx_bps, COUNT(*) sample_count')->groupBy('tenant_id', 'customer_id', 'billing_month')->chunk(500, function ($rows): void {
            foreach ($rows as $row) {
                TenantCustomerTrafficMonthly::updateOrCreate(
                    ['customer_id' => $row->customer_id, 'billing_month' => $row->billing_month],
                    ['tenant_id' => $row->tenant_id, 'rx_bytes' => $row->rx_bytes, 'tx_bytes' => $row->tx_bytes, 'peak_rx_bps' => $row->peak_rx_bps, 'peak_tx_bps' => $row->peak_tx_bps, 'sample_count' => $row->sample_count, 'aggregated_at' => now()]
                );
            }
        });
        $prune = TenantCustomerTrafficSample::where('sampled_at', '<', now()->subDays(31));
        if ($this->option('tenant')) $prune->where('tenant_id', (int) $this->option('tenant'));
        $prune->delete();
        return self::SUCCESS;
    }
}
