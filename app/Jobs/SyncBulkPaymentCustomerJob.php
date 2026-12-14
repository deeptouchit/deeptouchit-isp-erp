<?php

namespace App\Jobs;

use App\Models\TenantCustomer;
use App\Services\Network\MikrotikApiService;
use App\Services\Network\RadiusService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncBulkPaymentCustomerJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120, 600];
    public int $timeout = 120;

    public function __construct(public int $customerId, public int $tenantId, public int $paymentId)
    {
        $this->onQueue('network');
    }

    public function handle(RadiusService $radius, MikrotikApiService $mikrotik): void
    {
        $customer = TenantCustomer::where('tenant_id', $this->tenantId)->find($this->customerId);
        if (! $customer) {
            return;
        }

        $radiusResult = $radius->syncCustomerSubscriber($customer);
        if (empty($radiusResult['success'])) {
            throw new \RuntimeException('FreeRADIUS synchronization was not confirmed.');
        }

        $mikrotikResult = $mikrotik->syncCustomerToMikrotik($customer);
        if (empty($mikrotikResult['success'])) {
            throw new \RuntimeException('MikroTik synchronization was not confirmed.');
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Bulk payment network sync failed permanently.', [
            'tenant_id' => $this->tenantId,
            'customer_id' => $this->customerId,
            'payment_id' => $this->paymentId,
            'error' => $exception->getMessage(),
        ]);
    }
}
