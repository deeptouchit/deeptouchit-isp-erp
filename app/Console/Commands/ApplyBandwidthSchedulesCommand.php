<?php

namespace App\Console\Commands;

use App\Models\TenantCustomerBandwidthSchedule;
use App\Services\Network\BandwidthScheduleService;
use Illuminate\Console\Command;

class ApplyBandwidthSchedulesCommand extends Command
{
    protected $signature = 'network:apply-bandwidth-schedules {--tenant= : Optional tenant ID} {--force : Force re-apply even when mode has not changed}';

    protected $description = 'Apply active customer peak/off-peak Framed-Pool bandwidth schedules via FreeRADIUS and PoD disconnect';

    public function handle(BandwidthScheduleService $service): int
    {
        $query = TenantCustomerBandwidthSchedule::where('is_active', true)
            ->with(['customer.router', 'customer.package', 'peakPackage', 'offPeakPackage']);

        if ($this->option('tenant')) {
            $query->where('tenant_id', (int) $this->option('tenant'));
        }

        $force = (bool) $this->option('force');
        $applied = 0;
        $skipped = 0;
        $failed = 0;

        $query->chunkById(100, function ($schedules) use ($service, $force, &$applied, &$skipped, &$failed): void {
            foreach ($schedules as $schedule) {
                $result = $service->applySchedule($schedule, $force);
                if (!$result['success']) {
                    $failed++;
                } elseif (!empty($result['changed'])) {
                    $applied++;
                } else {
                    $skipped++;
                }
            }
        });

        $this->info("Bandwidth schedules processed: applied={$applied}, skipped={$skipped}, failed={$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
