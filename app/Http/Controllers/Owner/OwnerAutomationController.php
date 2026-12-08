<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\AutomationLog;
use App\Models\Setting;
use App\Services\Billing\AutomationEngineService;
use App\Services\Queue\QueueMonitorService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class OwnerAutomationController extends Controller
{
    protected AutomationEngineService $engine;
    protected QueueMonitorService $queueMonitor;

    public function __construct(AutomationEngineService $engine, QueueMonitorService $queueMonitor)
    {
        $this->engine = $engine;
        $this->queueMonitor = $queueMonitor;
    }

    /**
     * Display Automation & Cron Control Hub.
     */
    public function index()
    {
        $policy = $this->engine->getPolicy();
        $policy['wholesale_enabled'] = Setting::get('automation_wholesale_enabled', '1') === '1';
        $policy['subscriber_engine_enabled'] = Setting::get('automation_subscriber_engine_enabled', '1') === '1';
        $policy['network_sync_enabled'] = Setting::get('automation_network_sync_enabled', '1') === '1';
        $policy['tenant_reminder_time'] = (string) Setting::get('automation_tenant_reminder_time', '09:00');
        $policy['wholesale_frequency'] = (string) Setting::get('automation_wholesale_frequency', 'monthly');
        $policy['wholesale_day_of_month'] = (int) Setting::get('automation_wholesale_day_of_month', '1');
        $policy['wholesale_day_of_week'] = (int) Setting::get('automation_wholesale_day_of_week', '0');
        $policy['wholesale_run_time'] = (string) Setting::get('automation_wholesale_run_time', '00:10');
        $policy['session_sync_interval'] = (int) Setting::get('automation_session_sync_interval', '2');
        $policy['olt_sync_interval'] = (int) Setting::get('automation_olt_sync_interval', '5');
        $policy['onu_link_interval'] = (int) Setting::get('automation_onu_link_interval', '10');
        $policy['sms_prune_time'] = (string) Setting::get('automation_sms_prune_time', '03:30');
        $policy['backup_frequency'] = (string) Setting::get('backup_frequency', 'disabled');
        $policy['backup_time'] = (string) Setting::get('automation_backup_time', '03:00');
        $policy['backup_day_of_week'] = (int) Setting::get('automation_backup_day_of_week', '0');

        // Calculate Cron Heartbeat Status
        $queueHealth = $this->queueMonitor->getQueueHealth();
        $failedJobsList = $this->queueMonitor->getFailedJobs(30);

        $lastHeartbeat = Setting::get('cron_last_heartbeat_at');
        $heartbeatCarbon = $lastHeartbeat ? Carbon::parse($lastHeartbeat) : null;
        $diffMinutes = $heartbeatCarbon ? $heartbeatCarbon->diffInMinutes(now()) : 9999;

        if (!$heartbeatCarbon) {
            $cronStatus = 'unconfigured';
            $cronStatusText = 'Never Detected';
        } elseif ($diffMinutes <= 3) {
            $cronStatus = 'healthy';
            $cronStatusText = 'Active & Healthy';
        } elseif ($diffMinutes <= 15) {
            $cronStatus = 'warning';
            $cronStatusText = 'Delayed (' . round($diffMinutes) . 'm ago)';
        } else {
            $cronStatus = 'down';
            $cronStatusText = 'Offline (' . round($diffMinutes) . 'm ago)';
        }

        // Server crontab code snippet
        $phpPath = PHP_BINARY ?: '/usr/bin/php';
        $basePath = base_path();
        $cronSnippet = "* * * * * cd {$basePath} && {$phpPath} artisan schedule:run >> /dev/null 2>&1";
        $supervisorSnippet = "php {$basePath}/artisan queue:work --sleep=3 --tries=3 --max-time=3600 --timeout=90";

        // Metrics Summary
        $totalRuns = AutomationLog::count();
        $successRuns = AutomationLog::where('status', 'success')->count();
        $failedRuns = AutomationLog::where('status', 'failed')->count();

        return view('owner.automation.index', compact(
            'policy',
            'cronStatus',
            'cronStatusText',
            'heartbeatCarbon',
            'cronSnippet',
            'supervisorSnippet',
            'queueHealth',
            'failedJobsList',
            'totalRuns',
            'successRuns',
            'failedRuns'
        ));
    }

    /**
     * Display the searchable automation execution ledger.
     */
    public function logs(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:success,warning,failed'],
            'per_page' => ['nullable', 'integer', 'in:15,20,30,50,100,250,500'],
        ]);

        $logQuery = AutomationLog::query();
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $logQuery->where(function ($query) use ($search) {
                $query->where('task_name', 'like', "%{$search}%")
                    ->orWhere('triggered_by', 'like', "%{$search}%")
                    ->orWhere('output_summary', 'like', "%{$search}%");
            });
        }
        if ($request->filled('status')) {
            $logQuery->where('status', $request->string('status')->toString());
        }

        $logs = $logQuery->latest()->paginate($request->integer('per_page', 15))->withQueryString();

        return view('owner.automation.logs', [
            'logs' => $logs,
            'totalRuns' => AutomationLog::count(),
            'successRuns' => AutomationLog::where('status', 'success')->count(),
            'warningRuns' => AutomationLog::where('status', 'warning')->count(),
            'failedRuns' => AutomationLog::where('status', 'failed')->count(),
        ]);
    }

    /**
     * Update Automation Engine Policies.
     */
    public function updatePolicy(Request $request)
    {
        $validated = $request->validate([
            'automation_invoice_lead_days' => ['required', 'integer', 'min:1', 'max:30'],
            'automation_grace_period_days' => ['required', 'integer', 'min:0', 'max:30'],
            'automation_auto_suspend_enabled' => ['nullable', 'boolean'],
            'automation_auto_wallet_renew_enabled' => ['nullable', 'boolean'],
            'automation_wholesale_enabled' => ['nullable', 'boolean'],
            'automation_subscriber_engine_enabled' => ['nullable', 'boolean'],
            'automation_network_sync_enabled' => ['nullable', 'boolean'],
            'automation_cron_run_hour' => ['required', 'date_format:H:i'],
            'automation_tenant_reminder_time' => ['required', 'date_format:H:i'],
            'automation_wholesale_frequency' => ['required', 'in:daily,weekly,monthly'],
            'automation_wholesale_day_of_month' => ['required', 'integer', 'min:1', 'max:28'],
            'automation_wholesale_day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'automation_wholesale_run_time' => ['required', 'date_format:H:i'],
            'automation_session_sync_interval' => ['required', 'integer', 'in:1,2,5,10'],
            'automation_olt_sync_interval' => ['required', 'integer', 'in:5,10,15,30'],
            'automation_onu_link_interval' => ['required', 'integer', 'in:10,15,30,60'],
            'automation_sms_prune_time' => ['required', 'date_format:H:i'],
            'backup_frequency' => ['required', 'in:disabled,daily,twice_daily,weekly'],
            'automation_backup_time' => ['required', 'date_format:H:i'],
            'automation_backup_day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $request): void {
            Setting::set('invoice_generate_days_before', (string) $validated['automation_invoice_lead_days'], 'saas_policy');
            Setting::set('billing_grace_days', (string) $validated['automation_grace_period_days'], 'saas_policy');
            Setting::set('auto_suspend_tenant', $request->boolean('automation_auto_suspend_enabled') ? '1' : '0', 'saas_policy');
            Setting::set('automation_auto_wallet_renew_enabled', $request->boolean('automation_auto_wallet_renew_enabled') ? '1' : '0');
            Setting::set('automation_wholesale_enabled', $request->boolean('automation_wholesale_enabled') ? '1' : '0', 'saas_policy');
            Setting::set('automation_subscriber_engine_enabled', $request->boolean('automation_subscriber_engine_enabled') ? '1' : '0', 'saas_policy');
            Setting::set('automation_network_sync_enabled', $request->boolean('automation_network_sync_enabled') ? '1' : '0', 'saas_policy');
            Setting::set('automation_cron_run_hour', $validated['automation_cron_run_hour']);
            Setting::set('automation_tenant_reminder_time', $validated['automation_tenant_reminder_time'], 'saas_policy');
            Setting::set('automation_wholesale_frequency', $validated['automation_wholesale_frequency'], 'saas_policy');
            Setting::set('automation_wholesale_day_of_month', (string) $validated['automation_wholesale_day_of_month'], 'saas_policy');
            Setting::set('automation_wholesale_day_of_week', (string) $validated['automation_wholesale_day_of_week'], 'saas_policy');
            Setting::set('automation_wholesale_run_time', $validated['automation_wholesale_run_time'], 'saas_policy');
            Setting::set('automation_session_sync_interval', (string) $validated['automation_session_sync_interval'], 'saas_policy');
            Setting::set('automation_olt_sync_interval', (string) $validated['automation_olt_sync_interval'], 'saas_policy');
            Setting::set('automation_onu_link_interval', (string) $validated['automation_onu_link_interval'], 'saas_policy');
            Setting::set('automation_sms_prune_time', $validated['automation_sms_prune_time'], 'saas_policy');
            Setting::set('backup_frequency', $validated['backup_frequency'], 'saas_policy');
            Setting::set('automation_backup_time', $validated['automation_backup_time'], 'saas_policy');
            Setting::set('automation_backup_day_of_week', (string) $validated['automation_backup_day_of_week'], 'saas_policy');
        });

        return back()->with('success', 'Automation policies updated successfully.');
    }

    /**
     * Failed Jobs Operations (Retry, Retry All, Delete, Flush).
     */
    public function retryFailedJob(string|int $id)
    {
        $success = $this->queueMonitor->retryJob($id);
        return back()->with($success ? 'success' : 'error', $success ? "Failed Job #{$id} queued for retry." : "Failed to retry Job #{$id}.");
    }

    public function retryAllFailedJobs()
    {
        $success = $this->queueMonitor->retryAll();
        return back()->with($success ? 'success' : 'error', $success ? "All failed jobs sent back to queue for retry." : "Failed to retry jobs.");
    }

    public function deleteFailedJob(string|int $id)
    {
        $success = $this->queueMonitor->forgetJob($id);
        return back()->with($success ? 'success' : 'error', $success ? "Failed Job #{$id} removed permanently." : "Failed to delete job.");
    }

    public function flushAllFailedJobs()
    {
        $success = $this->queueMonitor->flushAll();
        return back()->with($success ? 'success' : 'error', $success ? "All failed jobs flushed." : "Failed to flush jobs.");
    }

    /**
     * Manual Trigger for Automation Tasks.
     */
    public function dispatchTask(Request $request, string $task)
    {
        $lock = \Illuminate\Support\Facades\Cache::lock('owner:automation:dispatch', 900);
        if (!$lock->get()) {
            return back()->with('error', __('An automation action is already running.'));
        }

        try {
            return $this->runManualTask($task);
        } finally {
            $lock->release();
        }
    }

    private function runManualTask(string $task)
    {
        $adminName = auth()->user()->name ?? 'Owner';

        switch ($task) {
            case 'full_engine':
                $result = $this->engine->runFullEngine("manual ({$adminName})");
                return back()->with($result['status'] === 'success' ? 'success' : 'error', $result['summary']);

            case 'invoices_only':
                $policy = $this->engine->getPolicy();
        $policy['wholesale_enabled'] = Setting::get('automation_wholesale_enabled', '1') === '1';
        $policy['subscriber_engine_enabled'] = Setting::get('automation_subscriber_engine_enabled', '1') === '1';
        $policy['network_sync_enabled'] = Setting::get('automation_network_sync_enabled', '1') === '1';
        $policy['tenant_reminder_time'] = (string) Setting::get('automation_tenant_reminder_time', '09:00');
        $policy['wholesale_frequency'] = (string) Setting::get('automation_wholesale_frequency', 'monthly');
        $policy['wholesale_day_of_month'] = (int) Setting::get('automation_wholesale_day_of_month', '1');
        $policy['wholesale_day_of_week'] = (int) Setting::get('automation_wholesale_day_of_week', '0');
        $policy['wholesale_run_time'] = (string) Setting::get('automation_wholesale_run_time', '00:10');
        $policy['session_sync_interval'] = (int) Setting::get('automation_session_sync_interval', '2');
        $policy['olt_sync_interval'] = (int) Setting::get('automation_olt_sync_interval', '5');
        $policy['onu_link_interval'] = (int) Setting::get('automation_onu_link_interval', '10');
        $policy['sms_prune_time'] = (string) Setting::get('automation_sms_prune_time', '03:30');
        $policy['backup_frequency'] = (string) Setting::get('backup_frequency', 'disabled');
        $policy['backup_time'] = (string) Setting::get('automation_backup_time', '03:00');
        $policy['backup_day_of_week'] = (int) Setting::get('automation_backup_day_of_week', '0');
                $count = $this->engine->generateUpcomingInvoices($policy['invoice_lead_days']);
                AutomationLog::create([
                    'task_name' => 'invoices_generation_only',
                    'triggered_by' => "manual ({$adminName})",
                    'status' => 'success',
                    'duration_ms' => 150,
                    'metrics' => ['invoices_generated' => $count],
                    'output_summary' => "Manually generated {$count} upcoming invoices.",
                ]);
                return back()->with('success', "Invoice generation completed. {$count} upcoming invoices generated.");

            case 'suspensions_only':
                $policy = $this->engine->getPolicy();
        $policy['wholesale_enabled'] = Setting::get('automation_wholesale_enabled', '1') === '1';
        $policy['subscriber_engine_enabled'] = Setting::get('automation_subscriber_engine_enabled', '1') === '1';
        $policy['network_sync_enabled'] = Setting::get('automation_network_sync_enabled', '1') === '1';
        $policy['tenant_reminder_time'] = (string) Setting::get('automation_tenant_reminder_time', '09:00');
        $policy['wholesale_frequency'] = (string) Setting::get('automation_wholesale_frequency', 'monthly');
        $policy['wholesale_day_of_month'] = (int) Setting::get('automation_wholesale_day_of_month', '1');
        $policy['wholesale_day_of_week'] = (int) Setting::get('automation_wholesale_day_of_week', '0');
        $policy['wholesale_run_time'] = (string) Setting::get('automation_wholesale_run_time', '00:10');
        $policy['session_sync_interval'] = (int) Setting::get('automation_session_sync_interval', '2');
        $policy['olt_sync_interval'] = (int) Setting::get('automation_olt_sync_interval', '5');
        $policy['onu_link_interval'] = (int) Setting::get('automation_onu_link_interval', '10');
        $policy['sms_prune_time'] = (string) Setting::get('automation_sms_prune_time', '03:30');
        $policy['backup_frequency'] = (string) Setting::get('backup_frequency', 'disabled');
        $policy['backup_time'] = (string) Setting::get('automation_backup_time', '03:00');
        $policy['backup_day_of_week'] = (int) Setting::get('automation_backup_day_of_week', '0');
                $res = $this->engine->enforceGraceAndSuspensionPolicy($policy['grace_period_days'], $policy['auto_suspend_enabled']);
                AutomationLog::create([
                    'task_name' => 'suspensions_check_only',
                    'triggered_by' => "manual ({$adminName})",
                    'status' => 'success',
                    'duration_ms' => 120,
                    'metrics' => $res,
                    'output_summary' => "Manually enforced {$res['grace_periods']} grace periods and {$res['suspensions']} suspensions.",
                ]);
                return back()->with('success', "Suspension policy checked. Applied {$res['grace_periods']} grace warnings and {$res['suspensions']} suspensions.");

            case 'reminders_only':
                $count = $this->engine->dispatchReminders();
                AutomationLog::create([
                    'task_name' => 'reminders_dispatch_only',
                    'triggered_by' => "manual ({$adminName})",
                    'status' => 'success',
                    'duration_ms' => 100,
                    'metrics' => ['active_subscriptions' => $count],
                    'output_summary' => "Manually dispatched reminders for {$count} active/due subscriptions.",
                ]);
                return back()->with('success', "Billing reminder notifications dispatched.");

            case 'heartbeat_now':
                $success = Artisan::call('system:heartbeat') === 0;

                return back()->with($success ? 'success' : 'error', $success ? 'Heartbeat ping updated successfully.' : 'Heartbeat update failed.');

            case 'wholesale_billing':
                return $this->runArtisanTask('billing:process-wholesale', [], 'reseller_wholesale_billing', $adminName, 'Reseller wholesale billing executed.');

            case 'subscriber_billing':
                return $this->runArtisanTask('isp:process-subscribers', ['--mode' => 'billing'], 'subscriber_billing', $adminName, 'Customer monthly billing generation executed.');

            case 'subscriber_autocut':
                return $this->runArtisanTask('isp:process-subscribers', ['--mode' => 'autocut'], 'subscriber_autocut', $adminName, 'Customer expiry & auto-cut enforcement executed.');

            case 'subscriber_reminders':
                return $this->runArtisanTask('isp:process-subscribers', ['--mode' => 'reminders'], 'subscriber_reminders', $adminName, 'Customer pre-expiry SMS reminders dispatched.');

            case 'network_sessions':
                return $this->runArtisanTask('network:sync-sessions', [], 'network_sync_sessions', $adminName, 'MikroTik active PPPoE sessions synced.');

            case 'network_olts':
                return $this->runArtisanTask('network:sync-olts', [], 'network_sync_olts', $adminName, 'OLT & ONU diagnostics synced.');

            case 'auto_link_onus':
                return $this->runArtisanTask('isp:auto-link-onus', [], 'isp_auto_link_onus', $adminName, 'Customer-ONU auto-link executed.');

            default:
                return back()->with('error', 'Unknown automation task.');
        }
    }

    private function runArtisanTask(string $command, array $params, string $taskName, string $adminName, string $successMsg)
    {
        $started = microtime(true);
        $exitCode = Artisan::call($command, $params);
        $durationMs = (int) round((microtime(true) - $started) * 1000);
        $ok = $exitCode === 0;

        AutomationLog::create([
            'task_name' => $taskName,
            'triggered_by' => "manual ({$adminName})",
            'status' => $ok ? 'success' : 'failed',
            'duration_ms' => $durationMs,
            'metrics' => ['exit_code' => $exitCode],
            'output_summary' => $ok ? $successMsg : (trim(Artisan::output()) ?: "Command {$command} failed with exit code {$exitCode}."),
        ]);

        return back()->with($ok ? 'success' : 'error', $ok ? $successMsg : "Task {$taskName} failed.");
    }
}
