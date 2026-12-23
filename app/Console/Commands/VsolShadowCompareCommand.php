<?php

namespace App\Console\Commands;

use App\Models\TenantOlt;
use App\Services\Network\Olt\VsolDriver;
use Illuminate\Console\Command;

class VsolShadowCompareCommand extends Command
{
    protected $signature = 'olt:vsol-shadow {olt_id : VSOL OLT ID} {--runs=1 : Consecutive read-only snapshots}';
    protected $description = 'Run a read-only VSOL parallel-driver verification';

    public function handle(VsolDriver $driver): int
    {
        $olt = TenantOlt::find($this->argument('olt_id'));
        if (!$olt || (!$driver->supports($olt) && strtolower((string) $olt->driver_key) !== 'vsol_https')) { $this->error('The selected OLT is not mapped to VSOL.'); return self::FAILURE; }
        $plans = [];
        for ($run = 1; $run <= max(1, min(10, (int) $this->option('runs'))); $run++) {
            $plan = $driver->buildSyncPlan($olt, $driver->collectSnapshot($olt)); $plans[] = $plan;
            $unknown = count(array_filter($plan['onus'], fn ($o) => ($o['status'] ?? 'unknown') === 'unknown'));
            $missingRx = count(array_filter($plan['onus'], fn ($o) => ($o['rx_power_dbm'] ?? null) === null));
            $missingDistance = count(array_filter($plan['onus'], fn ($o) => ($o['distance_m'] ?? null) === null));
            $missingMac = count(array_filter($plan['onus'], fn ($o) => empty($o['router_mac'])));
            $this->line(sprintf('Run %d: complete=%s total=%d online=%d offline=%d unknown=%d missing_rx=%d missing_distance=%d missing_mac=%d', $run, $plan['success'] ? 'true' : 'false', $plan['total_onus'], $plan['online_onus'], $plan['offline_onus'], $unknown, $missingRx, $missingDistance, $missingMac));
        }
        $pass = collect($plans)->every(fn (array $plan) => $plan['success'] && !collect($plan['onus'])->contains(fn ($onu) => ($onu['status'] ?? 'unknown') === 'unknown'));
        $this->line('write_performed: false');
        if (!$pass) { $this->error('VSOL live snapshot verification failed.'); return self::FAILURE; }
        $this->info('VSOL live snapshot verification passed; no production write was performed.');
        return self::SUCCESS;
    }
}
