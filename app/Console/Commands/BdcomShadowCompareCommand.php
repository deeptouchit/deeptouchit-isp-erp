<?php

namespace App\Console\Commands;

use App\Models\TenantOlt;
use App\Services\Network\Olt\BdcomDriver;
use Illuminate\Console\Command;

class BdcomShadowCompareCommand extends Command
{
    protected $signature = 'olt:bdcom-shadow {olt_id : BDCOM OLT ID} {--runs=1 : Consecutive read-only snapshots}';
    protected $description = 'Run a read-only BDCOM parallel-driver verification';

    public function handle(BdcomDriver $driver): int
    {
        $olt = TenantOlt::find($this->argument('olt_id'));
        if (!$olt || !$driver->supports($olt)) { $this->error('The selected OLT is not mapped to BDCOM.'); return self::FAILURE; }
        for ($run = 1; $run <= max(1, min(10, (int) $this->option('runs'))); $run++) {
            $plan = $driver->buildSyncPlan($olt, $driver->collectSnapshot($olt));
            $unknown = count(array_filter($plan['onus'], fn ($o) => ($o['status'] ?? 'unknown') === 'unknown'));
            $missingRx = count(array_filter($plan['onus'], fn ($o) => ($o['rx_power_dbm'] ?? null) === null));
            $missingDistance = count(array_filter($plan['onus'], fn ($o) => ($o['distance_m'] ?? null) === null));
            $missingMac = count(array_filter($plan['onus'], fn ($o) => empty($o['router_mac'])));
            $this->line(sprintf('Run %d: complete=%s total=%d online=%d offline=%d unknown=%d missing_rx=%d missing_distance=%d missing_mac=%d', $run, $plan['success'] ? 'true' : 'false', $plan['total_onus'], $plan['online_onus'], $plan['offline_onus'], $unknown, $missingRx, $missingDistance, $missingMac));
            if (!$plan['success'] || $unknown) { $this->error('BDCOM live snapshot verification failed.'); return self::FAILURE; }
        }
        $this->line('write_performed: false'); $this->info('BDCOM live snapshot verification passed; no production write was performed.'); return self::SUCCESS;
    }
}
