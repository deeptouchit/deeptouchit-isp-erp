<?php

use App\Models\Setting;
use App\Services\Backup\OwnerBackupService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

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
    ->dailyAt('03:00')
    ->when(fn () => match (Setting::get('backup_frequency', 'disabled')) {
        'daily', 'twice_daily' => true,
        'weekly' => now()->isSunday(),
        default => false,
    })
    ->withoutOverlapping();

Schedule::command('owner:backup-snapshot')
    ->name('owner-backup-afternoon')
    ->dailyAt('15:00')
    ->when(fn () => Setting::get('backup_frequency', 'disabled') === 'twice_daily')
    ->withoutOverlapping();

/*
|--------------------------------------------------------------------------
| Console Tasks & Master Automation Scheduler
|--------------------------------------------------------------------------
| Formulated as:
| Scheduler → Dispatcher → Queue → Job → Idempotent Service → DB Transaction → Audit Ledger → Monitoring/Alerting
*/

// 1. Live Cron Heartbeat Monitor (Every Minute)
Schedule::command('system:heartbeat')
    ->everyMinute()
    ->runInBackground();

Schedule::command('mail:check-health')
    ->everyThirtyMinutes()
    ->withoutOverlapping(10)
    ->runInBackground();

// 2. Master SaaS Subscription Billing Engine (Daily at 00:05 AM)
// Evaluates upcoming renewals, generates itemized invoices, executes wallet auto-settlements,
// enforces grace periods, and applies non-destructive safe suspensions.
Schedule::command('billing:process-subscriptions --triggered-by=cron')
    ->dailyAt('00:05')
    ->withoutOverlapping(60)
    ->runInBackground();

// 2b. Master Wholesale Reseller Billing Engine (Monthly on 1st at 00:10 AM)
// Evaluates dedicated bandwidth CIR trunks & SaaS panel maintenance fees for all Sub-ISPs,
// auto-generates itemized wholesale invoices, and executes prepaid wallet settlements.
Schedule::command('billing:process-wholesale')
    ->monthlyOn(1, '00:10')
    ->withoutOverlapping(60)
    ->runInBackground();

// 3. Staged Multi-Channel Reminder Dispatcher (Daily at 09:00 AM)
// Sends email & SMS notifications for upcoming, due today, and past due invoices.
Schedule::command('billing:process-subscriptions --triggered-by=cron_reminder')
    ->dailyAt('09:00')
    ->withoutOverlapping(30)
    ->runInBackground();

// 4. Failed Jobs & Log Housekeeping (Weekly)
Schedule::command('queue:prune-failed --hours=168')
    ->weekly()
    ->runInBackground();

// 4b. SMS audit-log retention (configurable from Owner settings).
Schedule::command('sms:prune-logs')
    ->dailyAt('03:30')
    ->withoutOverlapping(30)
    ->runInBackground();

// 5. Automated Core OLT Fleet & ONU Diagnostics Sync (Every 5 Minutes)
Schedule::command('queue:work network --queue=network --stop-when-empty --max-time=50 --timeout=600 --tries=1')
    ->everyMinute()->withoutOverlapping(20)->runInBackground();

Schedule::command('network:sync-olts')
    ->everyFiveMinutes()
    ->withoutOverlapping(10)
    ->runInBackground();

// 5b. Automated Customer-ONU Auto-Link Engine (Every 10 Minutes)
Schedule::command('isp:auto-link-onus --force')
    ->everyTenMinutes()
    ->withoutOverlapping(10)
    ->runInBackground();

// 6. ISP Master Subscriber Automation Engine (Dynamic UI-Driven Scheduler)
// Continuously evaluates and executes the exact rules configured on admin/settings/automation:
// - Monthly Billing Generation Time (e.g. 12:05 AM)
// - Auto-Cut Expiry & MikroTik/RADIUS Disconnection Time (e.g. 02:00 AM)
// - Pre-Expiry Multi-Stage SMS Reminder Dispatch Time (e.g. 10:00 AM)
Schedule::command('isp:process-subscribers --mode=auto')
    ->everyMinute()
    ->withoutOverlapping(15)
    ->runInBackground();

// 7. Automated MikroTik Active PPPoE & Live Sessions Sync (Every 2 Minutes)
Schedule::command('network:sync-sessions')
    ->everyTwoMinutes()
    ->withoutOverlapping(10)
    ->runInBackground();


