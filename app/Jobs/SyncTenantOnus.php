<?php

namespace App\Jobs;

use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Models\TenantCustomer;
use App\Models\TenantRouter;
use App\Services\Network\OltApiService;
use App\Services\Network\MikrotikApiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncTenantOnus implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $tries = 1;

    public function __construct(public int $tenantId, public string $operationId, public bool $linkOnly = false, public ?int $oltId = null)
    {
        $this->onConnection('network')->onQueue('network');
    }

    public function handle(OltApiService $api, ?MikrotikApiService $mikrotik = null): void
    {
        $mikrotik ??= app(MikrotikApiService::class);
        if (Cache::get('onu-operation-pending:'.$this->tenantId) !== $this->operationId) {
            $this->failed(new \RuntimeException('This queued operation has expired.'));
            return;
        }
        $lock = Cache::lock('onu-operation:'.$this->tenantId, 660);
        if (! $lock->get()) {
            $this->failed(new \RuntimeException('Another operation is running.'));

            return;
        }
        try {
            $this->status([
                'state' => 'running',
                'success' => true,
                'started_at' => now()->toIso8601String(),
            ]);
            $failed = 0;
            $failedDevices = [];
            $this->refreshActiveCallerIds($mikrotik);
            if (! $this->linkOnly) {
                $oltQuery = TenantOlt::where('tenant_id', $this->tenantId);
                if ($this->oltId) {
                    $oltQuery->whereKey($this->oltId);
                }
                foreach ($oltQuery->get() as $olt) {
                    try {
                        $result = $api->syncOlt($olt, 'bulk');
                        if (empty($result['success'])) {
                            $failed++;
                            $failedDevices[] = [
                                'id' => $olt->id,
                                'name' => $olt->name,
                                'message' => $result['message'] ?? __('Synchronization failed.'),
                            ];
                        }
                    } catch (Throwable $e) {
                        $failed++;
                        $failedDevices[] = [
                            'id' => $olt->id,
                            'name' => $olt->name,
                            'message' => __('Unexpected synchronization error.'),
                        ];
                        Log::warning('OLT sync failed', [
                            'olt_id' => $olt->id,
                            'exception' => get_class($e),
                        ]);
                    }
                }
            }
            $exit = Artisan::call('isp:auto-link-onus', array_filter(['--tenant' => $this->tenantId, '--olt' => $this->oltId]));
            $query = TenantOnu::where('tenant_id', $this->tenantId);
            if ($this->oltId) {
                $query->where('olt_id', $this->oltId);
            }
            $this->status([
                'state' => $failed || $exit ? 'partial' : 'completed',
                'success' => ! $failed && ! $exit,
                'message' => $failed || $exit
                    ? ($failed
                        ? __('Some devices could not be synchronized.')
                        : __('ONU auto-link operation failed.'))
                    : __('ONU operation completed.'),
                'failed_devices' => $failedDevices,
                'total_onus' => (clone $query)->count(),
                'online_onus' => (clone $query)->where('status', 'online')->count(),
                'linked_onus' => (clone $query)->whereNotNull('customer_id')->count(),
            ]);
        } finally {
            $lock->release();
            $this->clearPending();
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->status(['state' => 'failed', 'success' => false, 'message' => __('ONU operation failed. Please try again.')]);
        $this->clearPending();
    }

    private function clearPending(): void
    {
        $key = 'onu-operation-pending:'.$this->tenantId;
        if (Cache::get($key) === $this->operationId) {
            Cache::forget($key);
        }
    }

    /** Refresh only live caller-id values before deterministic ONU linking. */
    private function refreshActiveCallerIds(MikrotikApiService $mikrotik): int
    {
        $updated = 0;
        foreach (TenantRouter::where('tenant_id', $this->tenantId)->where('is_active', true)->get() as $router) {
            try {
                $result = $mikrotik->getActivePppoe($router);
                foreach (($result['data'] ?? []) as $session) {
                    $username = trim((string) ($session['name'] ?? ''));
                    $callerId = trim((string) ($session['caller_id'] ?? ''));
                    if ($username === '' || $callerId === '') continue;
                    $updated += TenantCustomer::where('tenant_id', $this->tenantId)
                        ->where('username', $username)
                        ->update([
                            'mac_address' => $callerId,
                            'online_status' => 'online',
                            'ip_address' => !empty($session['address']) ? $session['address'] : \Illuminate\Database\Query\Expression::raw('ip_address'),
                        ]);
                }
            } catch (Throwable $e) {
                Log::warning('Active caller-id refresh failed during ONU operation.', [
                    'tenant_id' => $this->tenantId,
                    'router_id' => $router->id,
                    'exception' => get_class($e),
                ]);
            }
        }
        return $updated;
    }

    private function status(array $status): void
    {
        Cache::put('onu-operation-status:'.$this->tenantId.':'.$this->operationId, $status, now()->addHour());
    }
}
