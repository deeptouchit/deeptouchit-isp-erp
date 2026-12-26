<?php

namespace App\Console\Commands;

use App\Models\IpConnectionLog;
use Illuminate\Console\Command;

class IpLogPruneCommand extends Command
{
    protected $signature = 'ip-log:prune {--days=180}';

    protected $description = 'Delete IP connection logs older than the configured retention period.';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->utc()->subDays($days);
        $deletedTotal = 0;

        do {
            $deleted = IpConnectionLog::where('logged_at', '<', $cutoff)
                ->limit(5000)
                ->delete();
            $deletedTotal += $deleted;
        } while ($deleted > 0);

        $this->info("Pruned {$deletedTotal} IP connection logs older than {$days} days.");

        return self::SUCCESS;
    }
}
