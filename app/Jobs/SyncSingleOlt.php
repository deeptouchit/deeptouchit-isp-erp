<?php

namespace App\Jobs;

use App\Models\TenantOlt;
use App\Services\Network\OltApiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncSingleOlt implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 660;
    public int $tries = 3;

    public function __construct(public int $oltId, public string $trigger = 'manual_retry')
    {
        $this->onConnection('network')->onQueue('network');
    }

    public function handle(OltApiService $api): void
    {
        $olt = TenantOlt::find($this->oltId);
        if (!$olt) {
            return;
        }

        $result = $api->syncOlt($olt, $this->trigger);
        if (empty($result['success'])) {
            Log::warning('Queued OLT sync failed', [
                'olt_id' => $olt->id,
                'message' => $result['message'] ?? 'Unknown sync failure',
            ]);
        }
    }

    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Queued OLT sync job failed', [
            'olt_id' => $this->oltId,
            'exception' => $exception ? get_class($exception) : null,
        ]);
    }
}
