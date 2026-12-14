<?php

namespace App\Jobs;

use App\Models\TenantActivityLog;
use App\Models\TenantCustomer;
use App\Services\Network\MikrotikApiService;
use App\Services\Network\RadiusService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncCustomerNetworkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public array $backoff = [30, 120, 600, 1800];
    public int $timeout = 120;

    public function __construct(
        public int $tenantId,
        public int $customerId,
        public ?int $paymentId = null,
        public string $reason = 'customer_provisioning',
    ) {
        $this->onQueue('network');
    }

    public function handle(RadiusService $radius, MikrotikApiService $mikrotik): void
    {
        $customer = TenantCustomer::where('tenant_id', $this->tenantId)
            ->with('router')
            ->find($this->customerId);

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

        TenantActivityLog::create([
            'tenant_id' => $this->tenantId,
            'actor_type' => self::class,
            'actor_id' => null,
            'actor_name' => 'Network Retry Worker',
            'event_type' => 'CUSTOMER_NETWORK_SYNC_RETRIED',
            'description' => "Customer {$customer->customer_id} network provisioning completed after retry.",
            'metadata' => [
                'customer_id' => $customer->id,
                'payment_id' => $this->paymentId,
                'reason' => $this->reason,
                'mikrotik' => true,
                'radius' => true,
            ],
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Customer network synchronization failed permanently.', [
            'tenant_id' => $this->tenantId,
            'customer_id' => $this->customerId,
            'payment_id' => $this->paymentId,
            'reason' => $this->reason,
            'error' => $exception->getMessage(),
        ]);

        TenantActivityLog::create([
            'tenant_id' => $this->tenantId,
            'actor_type' => self::class,
            'actor_id' => null,
            'actor_name' => 'Network Retry Worker',
            'event_type' => 'CUSTOMER_NETWORK_SYNC_FAILED',
            'description' => "Customer {$this->customerId} network provisioning failed after retries.",
            'metadata' => [
                'customer_id' => $this->customerId,
                'payment_id' => $this->paymentId,
                'reason' => $this->reason,
                'error' => $exception->getMessage(),
            ],
        ]);
    }
}
