<?php

namespace App\Console\Commands;

use App\Models\TenantOlt;
use App\Services\Network\Olt\UnimarsDriver;
use Illuminate\Console\Command;

class UnimarsShadowCompareCommand extends Command
{
    protected $signature = 'olt:unimars-shadow {olt_id : UniMars OLT ID}';
    protected $description = 'Run a read-only UniMars parallel-driver verification';

    public function handle(UnimarsDriver $driver): int
    {
        $olt = TenantOlt::find($this->argument('olt_id'));
        if (!$olt || !$driver->supports($olt)) { $this->error('The selected OLT is not mapped to UniMars.'); return self::FAILURE; }
        $plan = $driver->buildSyncPlan($olt, $driver->collectSnapshot($olt));
        $unknown = count(array_filter($plan['onus'], fn ($o) => ($o['status'] ?? 'unknown') === 'unknown'));
        $this->line(sprintf('complete=%s total=%d online=%d offline=%d unknown=%d', $plan['success'] ? 'true' : 'false', $plan['total_onus'], $plan['online_onus'], $plan['offline_onus'], $unknown));
        $this->line('write_performed: false');
        if (!$plan['success'] || $unknown) { $this->error('UniMars live snapshot verification failed.'); return self::FAILURE; }
        $this->info('UniMars live snapshot verification passed; no production write was performed.'); return self::SUCCESS;
    }
}
