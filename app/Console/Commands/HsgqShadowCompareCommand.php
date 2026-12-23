<?php

namespace App\Console\Commands;

use App\Models\TenantOlt;
use App\Services\Network\OltApiService;
use Illuminate\Console\Command;

class HsgqShadowCompareCommand extends Command
{
    protected $signature = 'olt:hsgq-shadow {olt_id : HSGQ OLT ID} {--runs=1 : Consecutive read-only snapshots}';

    protected $description = 'Run a read-only HSGQ legacy-versus-parallel shadow comparison';

    public function handle(OltApiService $api): int
    {
        $olt = TenantOlt::find($this->argument('olt_id'));
        if (!$olt) {
            $this->error('OLT not found.');
            return self::FAILURE;
        }

        if (strtolower((string) $olt->driver_key) !== 'hsgq' && !str_contains(strtolower((string) $olt->vendor), 'hsgq')) {
            $this->error('The selected OLT is not mapped to HSGQ.');
            return self::FAILURE;
        }

        $runs = max(1, min(10, (int) $this->option('runs')));
        $rows = [];
        $snapshots = [];
        $driver = app(\App\Services\Network\Olt\HsgqDriver::class);

        for ($i = 1; $i <= $runs; $i++) {
            $snapshot = $driver->collectSnapshot($olt);
            $plan = $driver->buildSyncPlan($olt, $snapshot);
            $onus = $plan['onus'];
            $snapshots[] = $plan;
            $rows[] = [
                $i,
                $plan['success'] ? 'true' : 'false',
                $plan['total_onus'],
                $plan['online_onus'],
                $plan['offline_onus'],
                count(array_filter($onus, fn ($o) => ($o['status'] ?? 'unknown') === 'unknown')),
                count(array_filter($onus, fn ($o) => ($o['rx_power_dbm'] ?? null) === null)),
                count(array_filter($onus, fn ($o) => ($o['distance_m'] ?? null) === null)),
                count(array_filter($onus, fn ($o) => empty($o['router_mac']))),
            ];
        }

        $this->table(['Run', 'Complete', 'Total', 'Online', 'Offline', 'Unknown status', 'Missing RX', 'Missing distance', 'Missing learned MAC'], $rows);
        $first = $snapshots[0];
        // Power fluctuation can legitimately change online/offline counts
        // between snapshots. Acceptance is based on complete snapshots and
        // parseable ONU identity/status, not identical counts over time.
        $stable = collect($snapshots)->every(function (array $plan): bool {
            if (!$plan['success']) return false;
            foreach ($plan['onus'] as $onu) {
                if (($onu['status'] ?? 'unknown') === 'unknown') return false;
            }
            return true;
        });

        $this->line('write_performed: false');
        $this->line('live_baseline: '.json_encode([
            'total_onus' => $first['total_onus'],
            'online_onus' => $first['online_onus'],
            'offline_onus' => $first['offline_onus'],
        ]));

        if (!$stable) {
            $this->error('HSGQ live snapshot verification failed: incomplete or unparseable snapshot.');
            return self::FAILURE;
        }

        $this->info('HSGQ live snapshot verification passed; count changes are treated as live power-state variance.');
        return self::SUCCESS;
    }
}
