<?php

namespace App\Jobs;

use App\Models\Tenant;
use App\Services\WhatsApp\WhatsAppGatewayService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWhatsAppMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public array $backoff = [30, 120];
    public int $timeout = 45;

    public function __construct(
        public int $tenantId,
        public string $phone,
        public string $message,
        public string $eventType = 'general',
        public ?int $customerId = null,
    ) {
        $this->onQueue('sms');
    }

    public function handle(WhatsAppGatewayService $gateway): void
    {
        $tenant = Tenant::with('plan')->find($this->tenantId);
        if (! $tenant) {
            return;
        }

        $setting = $gateway->settingFor($tenant);
        if (! $gateway->isPlanAllowed($tenant) || ! $setting->is_enabled) {
            return;
        }

        $minDelay = max(0, min(30, (int) $setting->delay_min_sec));
        $maxDelay = max($minDelay, min(60, (int) $setting->delay_max_sec));
        if ($maxDelay > 0) {
            sleep(random_int($minDelay, $maxDelay));
        }

        $gateway->sendNow(
            $tenant,
            $this->phone,
            $this->message,
            $this->eventType,
            $this->customerId,
            false
        );
    }

    public function failed(\Throwable $exception): void
    {
        Log::warning('SendWhatsAppMessageJob failed.', [
            'tenant_id' => $this->tenantId,
            'event_type' => $this->eventType,
            'error' => $exception->getMessage(),
        ]);
    }
}
