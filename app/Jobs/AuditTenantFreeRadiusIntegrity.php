<?php

namespace App\Jobs;

use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Services\Billing\IspCustomerAutomationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuditTenantFreeRadiusIntegrity implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 900;
    public int $uniqueFor = 1800;

    public function __construct(public int $tenantId)
    {
        $this->onConnection('database')->onQueue('network');
    }

    public function uniqueId(): string
    {
        return "tenant-radius-integrity:{$this->tenantId}";
    }

    public function handle(IspCustomerAutomationService $automation): void
    {
        $tenant = Tenant::find($this->tenantId);

        if (! $tenant) {
            Log::warning('Skipping FreeRADIUS integrity audit for missing tenant.', [
                'tenant_id' => $this->tenantId,
            ]);

            return;
        }

        $result = $automation->auditFreeRadiusIntegrity($tenant);

        TenantActivityLog::create([
            'tenant_id' => $this->tenantId,
            'actor_type' => self::class,
            'actor_id' => null,
            'actor_name' => 'FreeRADIUS Audit Worker',
            'event_type' => 'AUTOMATION_RADIUS_AUDIT_QUEUED_COMPLETED',
            'description' => $result['summary'] ?? 'FreeRADIUS integrity audit completed.',
            'metadata' => [
                'audited_count' => $result['audited_count'] ?? 0,
                'repaired_count' => $result['repaired_count'] ?? 0,
                'errors' => $result['errors'] ?? [],
            ],
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Queued FreeRADIUS integrity audit failed.', [
            'tenant_id' => $this->tenantId,
            'exception' => $exception ? get_class($exception) : null,
        ]);

        TenantActivityLog::create([
            'tenant_id' => $this->tenantId,
            'actor_type' => self::class,
            'actor_id' => null,
            'actor_name' => 'FreeRADIUS Audit Worker',
            'event_type' => 'AUTOMATION_RADIUS_AUDIT_QUEUED_FAILED',
            'description' => 'Queued FreeRADIUS integrity audit failed.',
            'metadata' => [
                'error' => $exception?->getMessage(),
            ],
        ]);
    }
}
