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

$validTime = static function (string $val, string $fallback): string {
    return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $val) ? $val : $fallback;
};

$masterRunHour = $validTime($safeSetting('automation_cron_run_hour', '00:05'), '00:05');
$tenantBillingFreq = $safeSetting('automation_tenant_billing_frequency', 'daily');
$tenantBillingDay = max(1, min(28, (int) $safeSetting('automation_tenant_billing_day', '1')));
$tenantReminderFreq = $safeSetting('automation_tenant_reminder_frequency', 'daily');
$tenantReminderTime = $validTime($safeSetting('automation_tenant_reminder_time', '09:00'), '09:00');
$wholesaleFreq = $safeSetting('automation_wholesale_frequency', 'monthly');
$wholesaleDom = max(1, min(28, (int) $safeSetting('automation_wholesale_day_of_month', '1')));
$wholesaleDow = max(0, min(6, (int) $safeSetting('automation_wholesale_day_of_week', '0')));
$wholesaleTime = $validTime($safeSetting('automation_wholesale_run_time', '00:10'), '00:10');
$sessionInterval = in_array((int) $safeSetting('automation_session_sync_interval', '2'), [1, 2, 5, 10], true)
    ? (int) $safeSetting('automation_session_sync_interval', '2') : 2;
$oltInterval = in_array((int) $safeSetting('automation_olt_sync_interval', '5'), [5, 10, 15, 30], true)
    ? (int) $safeSetting('automation_olt_sync_interval', '5') : 5;
$onuInterval = in_array((int) $safeSetting('automation_onu_link_interval', '10'), [10, 15, 30, 60], true)
    ? (int) $safeSetting('automation_onu_link_interval', '10') : 10;
$smsPruneTime = $validTime($safeSetting('automation_sms_prune_time', '03:30'), '03:30');
$backupTime = $validTime($safeSetting('automation_backup_time', '03:00'), '03:00');
$backupDow = max(0, min(6, (int) $safeSetting('automation_backup_day_of_week', '0')));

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
    ->dailyAt($backupTime)
    ->when(fn () => match ($safeSetting('backup_frequency', 'disabled')) {
        'daily', 'twice_daily' => true,
        'weekly' => now($appTimezone)->dayOfWeek === $backupDow,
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
| Controlled dynamically from /owner/automation.
*/

// 1. Live Cron Heartbeat Monitor & Queue Workers (Every Minute)
Schedule::command('system:heartbeat')
    ->everyMinute()
    ->withoutOverlapping(2)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: system:heartbeat'));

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

// 2. Tenants: Master SaaS Subscription Billing & Reminders
$tenantBillingEvent = Schedule::command('billing:process-subscriptions --triggered-by=cron')->timezone($appTimezone);
if ($tenantBillingFreq === 'monthly') {
    $tenantBillingEvent->monthlyOn($tenantBillingDay, $masterRunHour);
} elseif ($tenantBillingFreq === 'weekly') {
    $tenantBillingEvent->weeklyOn(0, $masterRunHour);
} else {
    $tenantBillingEvent->dailyAt($masterRunHour);
}
$tenantBillingEvent
    ->when(fn () => $tenantBillingFreq !== 'disabled')
    ->withoutOverlapping(60)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: billing:process-subscriptions (cron)'));

$tenantReminderEvent = Schedule::command('billing:process-subscriptions --triggered-by=cron_reminder')->timezone($appTimezone);
if ($tenantReminderFreq === 'monthly') {
    $tenantReminderEvent->monthlyOn($tenantBillingDay, $tenantReminderTime);
} elseif ($tenantReminderFreq === 'weekly') {
    $tenantReminderEvent->weeklyOn(0, $tenantReminderTime);
} else {
    $tenantReminderEvent->dailyAt($tenantReminderTime);
}
$tenantReminderEvent
    ->when(fn () => $safeSetting('automation_tenant_reminder_enabled', '1') === '1' && $tenantReminderFreq !== 'disabled')
    ->withoutOverlapping(30)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: billing:process-subscriptions (cron_reminder)'));

// 3. Resellers: Dynamic Wholesale Billing Engine (Daily / Weekly / Monthly)
$wholesaleEvent = Schedule::command('billing:process-wholesale')->timezone($appTimezone);
if ($wholesaleFreq === 'daily') {
    $wholesaleEvent->dailyAt($wholesaleTime);
} elseif ($wholesaleFreq === 'weekly') {
    $wholesaleEvent->weeklyOn($wholesaleDow, $wholesaleTime);
} else {
    $wholesaleEvent->monthlyOn($wholesaleDom, $wholesaleTime);
}
$wholesaleEvent
    ->when(fn () => $safeSetting('automation_wholesale_enabled', '1') === '1')
    ->withoutOverlapping(60)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: billing:process-wholesale'));

// 4. Customers: ISP Master Subscriber Automation Engine
Schedule::command('isp:process-subscribers --mode=auto')
    ->timezone($appTimezone)
    ->everyMinute()
    ->when(fn () => $safeSetting('automation_subscriber_engine_enabled', '1') === '1')
    ->withoutOverlapping(15)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: isp:process-subscribers --mode=auto'));

// 5. Network & Subscribers: Staggered Session, OLT & ONU Sync
Schedule::command('network:sync-sessions')
    ->cron($sessionInterval === 1 ? '* * * * *' : "*/{$sessionInterval} * * * *")
    ->when(fn () => $safeSetting('automation_network_sync_enabled', '1') === '1')
    ->withoutOverlapping(10)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: network:sync-sessions'));

Schedule::command('network:sync-olts')
    ->cron("1-59/{$oltInterval} * * * *")
    ->when(fn () => $safeSetting('automation_network_sync_enabled', '1') === '1')
    ->withoutOverlapping(10)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: network:sync-olts'));

Schedule::command('isp:auto-link-onus')
    ->cron($onuInterval === 60 ? '3 * * * *' : "3-59/{$onuInterval} * * * *")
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
    ->dailyAt($smsPruneTime)
    ->withoutOverlapping(30)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: sms:prune-logs'));

Schedule::command('queue:prune-failed --hours=168')
    ->timezone($appTimezone)
    ->weekly()
    ->withoutOverlapping(30)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: queue:prune-failed'));
