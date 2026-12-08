<?php

use App\Models\Setting;
use App\Services\Backup\OwnerBackupService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

$appTimezone = config('app.timezone', 'Asia/Dhaka');

$safeSetting = static function (string $key, string $default): string {
    try {
        return (string) Setting::get($key, $default);
    } catch (\Throwable) {
        return $default;
    }
};

$masterRunHour = $safeSetting('automation_cron_run_hour', '00:05');
if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $masterRunHour)) {
    $masterRunHour = '00:05';
}

Artisan::command('owner:backup-snapshot', function (OwnerBackupService $backups): int {
    try {
        $archive = $backups->create();
        $this->info("Local snapshot created: {$archive['filename']}");
        if (! $archive['offsite_succeeded']) {
            $this->error('Offsite upload failed. Retention was skipped.');

            return 1;
        }

        $days = (int) Setting::get('backup_retention_days', '30');
        $deleted = $backups->pruneExpired($archive['filename'], max(1, min(3650, $days)));
        $this->info("Expired archives removed: $deleted");

        return 0;
    } catch (\Throwable $exception) {
        report($exception);
        $this->error('Owner backup could not be completed.');

        return 1;
    }
})->purpose('Create an Owner SQL snapshot and apply archive retention');

Schedule::command('owner:backup-snapshot')
    ->name('owner-backup-morning')
    ->timezone($appTimezone)
    ->dailyAt('03:00')
    ->when(fn () => match ($safeSetting('backup_frequency', 'disabled')) {
        'daily', 'twice_daily' => true,
        'weekly' => now()->isSunday(),
        default => false,
    })
    ->withoutOverlapping(30)
    ->onFailure(fn () => Log::error('Scheduled task failed: owner-backup-morning'));

Schedule::command('owner:backup-snapshot')
    ->name('owner-backup-afternoon')
    ->timezone($appTimezone)
    ->dailyAt('15:00')
    ->when(fn () => $safeSetting('backup_frequency', 'disabled') === 'twice_daily')
    ->withoutOverlapping(30)
    ->onFailure(fn () => Log::error('Scheduled task failed: owner-backup-afternoon'));

/*
|--------------------------------------------------------------------------
| Console Tasks & Master Automation Scheduler (Tenants, Resellers, Customers)
|--------------------------------------------------------------------------
| Controlled centrally from /owner/automation.
| Staggered cron offsets prevent simultaneous process spikes on any host.
*/

// 1. Live Cron Heartbeat Monitor (Every Minute)
Schedule::command('system:heartbeat')
    ->everyMinute()
    ->withoutOverlapping(2)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: system:heartbeat'));

// 1b. Queue Workers (Default/SMS/Notifications + Network)
Schedule::command('queue:work database --queue=default,notifications,sms --stop-when-empty --max-time=50 --timeout=120 --tries=3')
    ->name('queue-worker-default')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: queue-worker-default'));

Schedule::command('queue:work network --queue=network --stop-when-empty --max-time=50 --timeout=600 --tries=1')
    ->name('queue-worker-network')
    ->everyMinute()
    ->withoutOverlapping(20)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: queue-worker-network'));

// 2. Tenants: Master SaaS Subscription Billing Engine (Dynamic Hour from /owner/automation)
Schedule::command('billing:process-subscriptions --triggered-by=cron')
    ->timezone($appTimezone)
    ->dailyAt($masterRunHour)
    ->withoutOverlapping(60)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: billing:process-subscriptions (cron)'));

// 2b. Tenants: Staged Multi-Channel Reminder Dispatcher (Daily at 09:00 AM)
Schedule::command('billing:process-subscriptions --triggered-by=cron_reminder')
    ->timezone($appTimezone)
    ->dailyAt('09:00')
    ->withoutOverlapping(30)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: billing:process-subscriptions (cron_reminder)'));

// 3. Resellers: Master Wholesale Reseller Billing Engine (Monthly on 1st at 00:10 AM)
Schedule::command('billing:process-wholesale')
    ->timezone($appTimezone)
    ->monthlyOn(1, '00:10')
    ->when(fn () => $safeSetting('automation_wholesale_enabled', '1') === '1')
    ->withoutOverlapping(60)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: billing:process-wholesale'));

// 4. Customers: ISP Master Subscriber Automation Engine (Dynamic UI-Driven Scheduler)
Schedule::command('isp:process-subscribers --mode=auto')
    ->timezone($appTimezone)
    ->everyMinute()
    ->when(fn () => $safeSetting('automation_subscriber_engine_enabled', '1') === '1')
    ->withoutOverlapping(15)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: isp:process-subscribers --mode=auto'));

// 5. Network & Subscribers: Staggered Session, OLT & ONU Sync
Schedule::command('network:sync-sessions')
    ->everyTwoMinutes()
    ->when(fn () => $safeSetting('automation_network_sync_enabled', '1') === '1')
    ->withoutOverlapping(10)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: network:sync-sessions'));

Schedule::command('network:sync-olts')
    ->cron('1-59/5 * * * *')
    ->when(fn () => $safeSetting('automation_network_sync_enabled', '1') === '1')
    ->withoutOverlapping(10)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: network:sync-olts'));

Schedule::command('isp:auto-link-onus')
    ->cron('3-59/10 * * * *')
    ->when(fn () => $safeSetting('automation_network_sync_enabled', '1') === '1')
    ->withoutOverlapping(10)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: isp:auto-link-onus'));

// 6. Health & Housekeeping
Schedule::command('mail:check-health')
    ->cron('7,37 * * * *')
    ->withoutOverlapping(10)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: mail:check-health'));

Schedule::command('sms:prune-logs')
    ->timezone($appTimezone)
    ->dailyAt('03:30')
    ->withoutOverlapping(30)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: sms:prune-logs'));

Schedule::command('queue:prune-failed --hours=168')
    ->timezone($appTimezone)
    ->weekly()
    ->withoutOverlapping(30)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: queue:prune-failed'));
