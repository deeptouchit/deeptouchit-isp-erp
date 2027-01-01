<?php

use App\Models\Setting;
use App\Services\Backup\OwnerBackupService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

// Dynamic monthly auto-generation of reseller panel subscription invoices per tenant settings
Schedule::call(function () {
    $now = now();
    $currentDay = (int) $now->day;
    $currentTime = $now->format('H:i');
    $monthDate = $now->copy()->startOfMonth();

    $settingsList = \App\Models\TenantAutomationSetting::where('reseller_invoices_enabled', true)
        ->where('reseller_invoice_day', $currentDay)
        ->get();

    foreach ($settingsList as $setting) {
        $targetTime = substr((string) ($setting->reseller_invoice_time ?: '00:15'), 0, 5);
        if ($currentTime !== $targetTime) {
            continue;
        }

        $tenant = \App\Models\Tenant::find($setting->tenant_id);
        if (!$tenant) {
            continue;
        }
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        \Illuminate\Support\Facades\DB::transaction(function () use ($setting, $monthDate, $now, $currencySymbol): void {
            $resellers = \App\Models\TenantReseller::where('tenant_id', $setting->tenant_id)
                ->where('status', 'active')
                ->where('monthly_panel_charge', '>', 0)
                ->lockForUpdate()
                ->get();

            foreach ($resellers as $reseller) {
                $exists = \App\Models\TenantResellerInvoice::where('tenant_id', $setting->tenant_id)
                    ->where('reseller_id', $reseller->id)
                    ->where('type', 'PANEL_SOFTWARE_FEE')
                    ->whereDate('billing_month', $monthDate->toDateString())
                    ->exists();

                if ($exists) {
                    continue;
                }

                $softwareHostingCharge = (float) $reseller->monthly_panel_charge;
                $userCount = \App\Models\TenantCustomer::where('tenant_id', $setting->tenant_id)
                    ->where('reseller_id', $reseller->id)
                    ->count();
                $billedSmsCount = $userCount * (int) ($reseller->sms_per_customer ?? 0);
                $smsUnitPrice = (float) ($reseller->sms_charge ?? 0);
                $smsCharge = round($billedSmsCount * $smsUnitPrice, 2);
                $serviceCharge = (float) ($reseller->service_charge ?? 0);
                $amount = round($softwareHostingCharge + $smsCharge + $serviceCharge, 2);
                $invoiceNo = \App\Models\TenantResellerInvoice::generateInvoiceNo($setting->tenant_id);

                $invoice = \App\Models\TenantResellerInvoice::create([
                    'tenant_id' => $setting->tenant_id,
                    'reseller_id' => $reseller->id,
                    'invoice_no' => $invoiceNo,
                    'type' => 'PANEL_SOFTWARE_FEE',
                    'billing_month' => $monthDate->toDateString(),
                    'subtotal' => $amount,
                    'amount' => $amount,
                    'software_hosting_charge' => $softwareHostingCharge,
                    'sms_charge' => $smsCharge,
                    'service_charge' => $serviceCharge,
                    'billed_users_count' => $userCount,
                    'billed_sms_count' => $billedSmsCount,
                    'sms_unit_price' => $smsUnitPrice,
                    'vat_tax' => 0,
                    'paid_amount' => 0,
                    'due_amount' => $amount,
                    'payment_status' => 'UNPAID',
                    'period_start' => $monthDate->toDateString(),
                    'period_end' => $monthDate->copy()->endOfMonth()->toDateString(),
                    'due_date' => $now->copy()->addDays(1)->toDateString(),
                    'notes' => 'Automated monthly panel license charge for ' . $monthDate->format('F Y'),
                ]);

                \App\Models\TenantActivityLog::create([
                    'tenant_id' => $setting->tenant_id,
                    'actor_type' => 'system',
                    'actor_id' => null,
                    'actor_name' => 'Automation Scheduler',
                    'event_type' => 'reseller.subscription.auto_invoice',
                    'description' => "Auto-generated panel invoice {$invoiceNo} for {$reseller->name} ({$amount})",
                    'metadata' => ['reseller_id' => $reseller->id, 'invoice_id' => $invoice->id, 'amount' => $amount],
                ]);

                if (!empty($reseller->mobile)) {
                    try {
                        \App\Services\Sms\SmsService::send(
                            $reseller->mobile,
                            "Dear {$reseller->name}, your monthly reseller panel invoice ({$invoiceNo}) of {$currencySymbol}" . number_format($amount, 2) . " for {$monthDate->format('F Y')} has been generated. Please pay before due date.",
                            tenantId: $setting->tenant_id
                        );
                    } catch (\Throwable $e) {
                        Log::warning('Reseller invoice SMS failed: ' . $e->getMessage());
                    }
                }
            }
        });
    }
})->timezone(config('app.timezone', 'Asia/Dhaka'))->everyMinute()->name('resellers:generate-panel-invoices')->withoutOverlapping();

// Enforce 1-day grace period and auto-expire overdue reseller panel licenses (only when an unpaid invoice exists)
Schedule::call(function () {
    $today = \Carbon\Carbon::today();

    \App\Models\TenantReseller::whereNotNull('panel_expiry_date')
        ->whereIn('panel_billing_status', ['ACTIVE', 'GRACE_PERIOD'])
        ->chunkById(100, function ($resellers) use ($today): void {
            foreach ($resellers as $reseller) {
                $expiry = \Carbon\Carbon::parse($reseller->panel_expiry_date)->startOfDay();
                $graceEnd = $expiry->copy()->addDay(); // 1-day grace period
                $currentStatus = strtoupper((string) $reseller->panel_billing_status);

                if ($today->lte($expiry)) {
                    continue;
                }

                $hasUnpaidPanelInvoice = \App\Models\TenantResellerInvoice::where('tenant_id', $reseller->tenant_id)
                    ->where('reseller_id', $reseller->id)
                    ->where('type', 'PANEL_SOFTWARE_FEE')
                    ->whereIn('payment_status', ['UNPAID', 'PARTIAL', 'PARTIALLY_PAID', 'DUE', 'OVERDUE', 'PENDING'])
                    ->where('due_amount', '>', 0)
                    ->exists();

                if (!$hasUnpaidPanelInvoice) {
                    continue;
                }

                if ($today->gt($graceEnd) && $currentStatus !== 'EXPIRED') {
                    $reseller->update(['panel_billing_status' => 'EXPIRED']);
                    \App\Models\TenantActivityLog::create([
                        'tenant_id' => $reseller->tenant_id,
                        'actor_type' => 'system',
                        'actor_id' => null,
                        'actor_name' => 'Automation Scheduler',
                        'event_type' => 'reseller.subscription.auto_expired',
                        'description' => "Reseller {$reseller->name} panel auto-expired after 1-day grace period (expiry: {$expiry->toDateString()})",
                        'metadata' => ['reseller_id' => $reseller->id, 'expiry' => $expiry->toDateString()],
                    ]);
                } elseif ($today->gt($expiry) && $today->lte($graceEnd) && $currentStatus === 'ACTIVE') {
                    $reseller->update(['panel_billing_status' => 'GRACE_PERIOD']);
                    \App\Models\TenantActivityLog::create([
                        'tenant_id' => $reseller->tenant_id,
                        'actor_type' => 'system',
                        'actor_id' => null,
                        'actor_name' => 'Automation Scheduler',
                        'event_type' => 'reseller.subscription.grace_period',
                        'description' => "Reseller {$reseller->name} entered 1-day grace period (expiry: {$expiry->toDateString()})",
                        'metadata' => ['reseller_id' => $reseller->id, 'expiry' => $expiry->toDateString()],
                    ]);
                }
            }
        });
})->timezone(config('app.timezone', 'Asia/Dhaka'))->hourly()->name('resellers:sync-panel-status')->withoutOverlapping();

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
$applyFreq = static function ($event, string $freq, string $time = '00:05', int $dom = 1, int $dow = 0, string $offset = '0') use ($appTimezone) {
    $event->timezone($appTimezone);
    return match ($freq) {
        'every_1m', '1' => $event->everyMinute(),
        'every_2m', '2' => $event->everyTwoMinutes(),
        'every_5m', '5' => $event->cron("{$offset}-59/5 * * * *"),
        'every_10m', '10' => $event->cron("{$offset}-59/10 * * * *"),
        'every_15m', '15' => $event->cron("{$offset}-59/15 * * * *"),
        'every_30m', '30' => $event->cron("{$offset},30 * * * *"),
        'hourly', '60' => $event->cron("{$offset} * * * *"),
        'weekly' => $event->weeklyOn($dow, $time),
        'monthly' => $event->monthlyOn($dom, $time),
        default => $event->dailyAt($time),
    };
};

$sessionFreq = $safeSetting('automation_session_sync_interval', 'every_2m');
$sessionTime = $validTime($safeSetting('automation_session_sync_time', '00:00'), '00:00');
$oltFreq = $safeSetting('automation_olt_sync_interval', 'every_5m');
$oltTime = $validTime($safeSetting('automation_olt_sync_time', '00:01'), '00:01');
$onuFreq = $safeSetting('automation_onu_link_interval', 'every_10m');
$onuTime = $validTime($safeSetting('automation_onu_link_time', '00:03'), '00:03');
$smsPruneFreq = $safeSetting('automation_sms_prune_frequency', 'daily');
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
    ->when(fn () => $safeSetting('automation_backup_enabled', '1') === '1' && match ($safeSetting('backup_frequency', 'disabled')) {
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
    ->when(fn () => $safeSetting('automation_backup_enabled', '1') === '1' && $safeSetting('backup_frequency', 'disabled') === 'twice_daily')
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
$applyFreq(Schedule::command('network:sync-sessions'), $sessionFreq, $sessionTime)
    ->when(fn () => $safeSetting('automation_network_sync_enabled', '1') === '1' && $sessionFreq !== 'disabled')
    ->withoutOverlapping(10)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: network:sync-sessions'));

$applyFreq(Schedule::command('network:sync-olts'), $oltFreq, $oltTime, 1, 0, '1')
    ->when(fn () => $safeSetting('automation_network_sync_enabled', '1') === '1' && $safeSetting('automation_olt_sync_enabled', '1') === '1' && $oltFreq !== 'disabled')
    ->withoutOverlapping(10)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: network:sync-olts'));

$applyFreq(Schedule::command('isp:auto-link-onus'), $onuFreq, $onuTime, 1, 0, '3')
    ->when(fn () => $safeSetting('automation_network_sync_enabled', '1') === '1' && $safeSetting('automation_onu_link_enabled', '1') === '1' && $onuFreq !== 'disabled')
    ->withoutOverlapping(10)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: isp:auto-link-onus'));

// Apply customer Peak/Off-Peak Framed-Pool bandwidth schedules (switches only on mode change).
Schedule::command('network:apply-bandwidth-schedules')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: network:apply-bandwidth-schedules'));

// Collect 5-minute counter-delta MRTG samples for configured upstream router interfaces.
Schedule::command('network:sample-upstream-mrtg')
    ->everyFiveMinutes()
    ->withoutOverlapping(10)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: network:sample-upstream-mrtg'));

// Persist customer traffic inside the active monthly billing cycle.
Schedule::command('network:sample-customer-traffic')
    ->everyFiveMinutes()
    ->withoutOverlapping(10)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: network:sample-customer-traffic'));

Schedule::command('network:aggregate-customer-traffic')
    ->dailyAt('00:20')
    ->withoutOverlapping(30)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: network:aggregate-customer-traffic'));

// 6. Health & Housekeeping
Schedule::command('mail:check-health')
    ->cron('7,37 * * * *')
    ->withoutOverlapping(10)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: mail:check-health'));

$applyFreq(Schedule::command('sms:prune-logs'), $smsPruneFreq, $smsPruneTime)
    ->when(fn () => $safeSetting('automation_sms_prune_enabled', '1') === '1' && $smsPruneFreq !== 'disabled')
    ->withoutOverlapping(30)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: sms:prune-logs'));

Schedule::command('ip-log:archive --keep-days=2')
    ->timezone('Asia/Dhaka')
    ->dailyAt('02:15')
    ->withoutOverlapping(60)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: ip-log:archive'));

Schedule::command('queue:prune-failed --hours=168')
    ->timezone($appTimezone)
    ->weekly()
    ->withoutOverlapping(30)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: queue:prune-failed'));

Artisan::command('radius:prune-postauth {--days=7 : Days of RADIUS post-auth logs to retain}', function (): int {
    $days = max(1, min(365, (int) $this->option('days')));
    $cutoff = now()->subDays($days);
    $totalDeleted = 0;

    try {
        do {
            $deleted = \Illuminate\Support\Facades\DB::table('radpostauth')
                ->where('authdate', '<', $cutoff)
                ->limit(5000)
                ->delete();
            $totalDeleted += $deleted;
        } while ($deleted === 5000);

        $this->info("Pruned {$totalDeleted} radpostauth row(s) older than {$days} day(s) (before {$cutoff->toDateTimeString()}).");
        Log::info("radius:prune-postauth completed: deleted {$totalDeleted} rows older than {$days} days.");

        return 0;
    } catch (\Throwable $e) {
        report($e);
        $this->error('Failed to prune radpostauth: ' . $e->getMessage());

        return 1;
    }
})->purpose('Delete old FreeRADIUS post-auth log rows while keeping recent days for debugging');

Schedule::command('radius:prune-postauth --days=7')
    ->name('radius-prune-postauth')
    ->timezone($appTimezone)
    ->dailyAt('04:15')
    ->withoutOverlapping(15)
    ->runInBackground()
    ->onFailure(fn () => Log::error('Scheduled task failed: radius:prune-postauth'));
