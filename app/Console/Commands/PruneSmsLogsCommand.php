<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\SmsLog;
use Illuminate\Console\Command;

class PruneSmsLogsCommand extends Command
{
    protected $signature = 'sms:prune-logs
        {--days= : Override the configured retention period for this run}';

    protected $description = 'Remove SMS logs older than the configured retention period';

    public function handle(): int
    {
        $configuredDays = (int) Setting::get('sms_log_retention_days', 365);
        $days = (int) ($this->option('days') ?: $configuredDays);
        $days = max(30, min(3650, $days));
        $cutoff = now()->subDays($days);
        $deleted = 0;

        SmsLog::query()
            ->where('created_at', '<', $cutoff)
            ->chunkById(500, function ($logs) use (&$deleted): void {
                $ids = $logs->pluck('id');
                $deleted += SmsLog::query()->whereIn('id', $ids)->delete();
            });

        $this->info("SMS logs older than {$days} days removed: {$deleted}");

        return self::SUCCESS;
    }
}
