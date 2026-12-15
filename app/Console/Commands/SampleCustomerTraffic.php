<?php

namespace App\Console\Commands;

use App\Models\TenantCustomer;
use App\Models\TenantCustomerTrafficSample;
use App\Models\TenantRouter;
use App\Services\Network\MikrotikApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class SampleCustomerTraffic extends Command
{
    protected $signature = 'network:sample-customer-traffic {--tenant= : Limit sampling to one tenant}';
    protected $description = 'Persist billing-cycle scoped customer traffic samples from active MikroTik sessions.';

    public function handle(MikrotikApiService $api): int
    {
        $query = TenantRouter::query()->where('is_active', true);
        if ($this->option('tenant')) $query->where('tenant_id', (int) $this->option('tenant'));

        $sampledAt = now()->startOfMinute();
        $billingMonth = $sampledAt->copy()->startOfMonth()->toDateString();
        $count = 0;

        foreach ($query->get() as $router) {
            $active = $api->getActivePppoe($router);
            if (empty($active['success'])) continue;
            foreach (($active['data'] ?? []) as $session) {
                $username = trim((string) ($session['name'] ?? ''));
                if ($username === '') continue;
                $customer = TenantCustomer::where('tenant_id', $router->tenant_id)->where('username', $username)->first();
                if (!$customer) continue;

                try {
                    $live = $api->getLivePppoeTraffic($router, $username);
                    $rxBytes = max(0, (int) ($live['total_rx_bytes'] ?? 0));
                    $txBytes = max(0, (int) ($live['total_tx_bytes'] ?? 0));
                    $previous = TenantCustomerTrafficSample::query()
                        ->where('customer_id', $customer->id)
                        ->where('router_id', $router->id)
                        ->where('sampled_at', '<', $sampledAt)
                        ->latest('sampled_at')
                        ->first();

                    $rxDelta = $previous && $rxBytes >= (int) $previous->rx_bytes
                        ? $rxBytes - (int) $previous->rx_bytes
                        : $rxBytes;
                    $txDelta = $previous && $txBytes >= (int) $previous->tx_bytes
                        ? $txBytes - (int) $previous->tx_bytes
                        : $txBytes;

                    TenantCustomerTrafficSample::updateOrCreate(
                        ['customer_id' => $customer->id, 'sampled_at' => $sampledAt],
                        [
                            'tenant_id' => $router->tenant_id,
                            'router_id' => $router->id,
                            'billing_month' => $billingMonth,
                            'rx_bps' => max(0, (int) ($live['rx_bps'] ?? 0)),
                            'tx_bps' => max(0, (int) ($live['tx_bps'] ?? 0)),
                            'rx_bytes' => $rxBytes,
                            'tx_bytes' => $txBytes,
                            'rx_delta_bytes' => $rxDelta,
                            'tx_delta_bytes' => $txDelta,
                            'source' => 'mikrotik',
                            'status' => !empty($live['is_online']) ? 'online' : 'offline',
                        ]
                    );
                    $count++;
                } catch (\Throwable $e) {
                    Log::warning('Customer traffic sample failed.', ['customer_id' => $customer->id, 'exception' => get_class($e)]);
                }
            }
        }

        $this->info("Stored {$count} customer traffic samples.");
        return self::SUCCESS;
    }
}
