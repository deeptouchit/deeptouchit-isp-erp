<?php

namespace App\Console\Commands;

use App\Models\TenantOlt;
use App\Services\Network\Olt\LegacyCgiDriver;
use Illuminate\Console\Command;

class LegacyCgiShadowCompareCommand extends Command
{
    protected $signature = 'olt:legacy-shadow {olt_id : Legacy CGI OLT ID}';
    protected $description = 'Run a read-only Legacy CGI parallel-driver verification';
    public function handle(LegacyCgiDriver $driver): int
    {
        $olt = TenantOlt::find($this->argument('olt_id')); if (!$olt || !$driver->supports($olt)) { $this->error('The selected OLT is not mapped to Legacy CGI.'); return self::FAILURE; }
        $plan = $driver->buildSyncPlan($olt, $driver->collectSnapshot($olt)); $this->line(sprintf('complete=%s total=%d online=%d offline=%d unknown=%d', $plan['success'] ? 'true' : 'false', $plan['total_onus'], $plan['online_onus'], $plan['offline_onus'], count(array_filter($plan['onus'], fn ($o) => ($o['status'] ?? 'unknown') === 'unknown')))); $this->line('write_performed: false'); if (!$plan['success']) { $this->error('Legacy CGI live snapshot verification failed.'); return self::FAILURE; } $this->info('Legacy CGI live snapshot verification passed; no production write was performed.'); return self::SUCCESS;
    }
}
