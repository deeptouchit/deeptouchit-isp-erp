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
        $policy['tenant_billing_frequency'] = (string) Setting::get('automation_tenant_billing_frequency', 'daily');
        $policy['tenant_billing_day'] = (int) Setting::get('automation_tenant_billing_day', '1');
        $policy['tenant_suspend_frequency'] = (string) Setting::get('automation_tenant_suspend_frequency', 'daily');
        $policy['tenant_suspend_time'] = (string) Setting::get('automation_tenant_suspend_time', '01:00');
        $policy['tenant_reminder_enabled'] = Setting::get('automation_tenant_reminder_enabled', '1') === '1';
        $policy['tenant_reminder_frequency'] = (string) Setting::get('automation_tenant_reminder_frequency', 'daily');
        $policy['tenant_reminder_days_before'] = (int) Setting::get('automation_tenant_reminder_days_before', '3');
        $policy['tenant_reminder_time'] = (string) Setting::get('automation_tenant_reminder_time', '09:00');
        $policy['customer_billing_frequency'] = (string) Setting::get('automation_customer_billing_frequency', 'daily');
        $policy['customer_billing_day'] = (int) Setting::get('automation_customer_billing_day', '1');
        $policy['customer_billing_time'] = (string) Setting::get('automation_customer_billing_time', '00:05');
        $policy['customer_lead_days'] = (int) Setting::get('automation_customer_lead_days', '3');
        $policy['customer_grace_days'] = (int) Setting::get('automation_customer_grace_days', '0');
        $policy['customer_autocut_frequency'] = (string) Setting::get('automation_customer_autocut_frequency', 'daily');
        $policy['customer_autocut_time'] = (string) Setting::get('automation_customer_autocut_time', '02:00');
        $policy['customer_autocut_enabled'] = Setting::get('automation_customer_autocut_enabled', '1') === '1';
        $policy['customer_sms_enabled'] = Setting::get('automation_customer_sms_enabled', '1') === '1';
        $policy['customer_sms_frequency'] = (string) Setting::get('automation_customer_sms_frequency', 'daily');
        $policy['customer_sms_time'] = (string) Setting::get('automation_customer_sms_time', '10:00');
        $policy['customer_sms_days_before'] = (int) Setting::get('automation_customer_sms_days_before', '3');
        $policy['wholesale_frequency'] = (string) Setting::get('automation_wholesale_frequency', 'monthly');
        $policy['wholesale_day_of_month'] = (int) Setting::get('automation_wholesale_day_of_month', '1');
        $policy['wholesale_day_of_week'] = (int) Setting::get('automation_wholesale_day_of_week', '0');
        $policy['wholesale_run_time'] = (string) Setting::get('automation_wholesale_run_time', '00:10');
        $policy['session_sync_interval'] = (string) Setting::get('automation_session_sync_interval', 'every_2m');
        $policy['session_sync_time'] = (string) Setting::get('automation_session_sync_time', '00:00');
        $policy['olt_sync_interval'] = (string) Setting::get('automation_olt_sync_interval', 'every_5m');
        $policy['olt_sync_time'] = (string) Setting::get('automation_olt_sync_time', '00:01');
        $policy['onu_link_interval'] = (string) Setting::get('automation_onu_link_interval', 'every_10m');
        $policy['onu_link_time'] = (string) Setting::get('automation_onu_link_time', '00:03');
        $policy['sms_prune_frequency'] = (string) Setting::get('automation_sms_prune_frequency', 'daily');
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

        // Server crontab & supervisor snippets (always resolve PHP CLI binary, never php-fpm)
        $phpCliPath = '/usr/bin/php';
        $phpBinCandidate = defined('PHP_BINDIR') ? (PHP_BINDIR . DIRECTORY_SEPARATOR . 'php') : '';
        if ($phpBinCandidate !== '' && @is_executable($phpBinCandidate)) {
            $phpCliPath = $phpBinCandidate;
        } elseif (PHP_BINARY && !str_contains(strtolower(PHP_BINARY), 'fpm') && !str_contains(strtolower(PHP_BINARY), 'cgi')) {
            $phpCliPath = PHP_BINARY;
        }
        $basePath = base_path();
        $cronSnippet = "* * * * * cd \"{$basePath}\" && \"{$phpCliPath}\" artisan schedule:run >> /dev/null 2>&1";
        $supervisorSnippet = "\"{$phpCliPath}\" \"{$basePath}/artisan\" queue:work database --queue=default,notifications,sms,network --sleep=3 --tries=3 --max-time=3600 --timeout=120";

        $webhookEndpoints = [];
        if (\Illuminate\Support\Facades\Route::has('api.webhook.bkash')) {
            $webhookEndpoints[] = ['label' => 'bKash Webhook / IPN URL', 'dot' => 'bg-pink-500', 'url' => route('api.webhook.bkash')];
        }
        if (\Illuminate\Support\Facades\Route::has('api.webhook.nagad')) {
            $webhookEndpoints[] = ['label' => 'Nagad Webhook / Callback URL', 'dot' => 'bg-amber-500', 'url' => route('api.webhook.nagad')];
        }
        if (\Illuminate\Support\Facades\Route::has('api.webhook.generic')) {
            foreach (['sslcommerz' => ['SSLCommerz IPN URL', 'bg-blue-500'], 'aamarpay' => ['Aamarpay Webhook URL', 'bg-emerald-500'], 'shurjopay' => ['ShurjoPay Webhook URL', 'bg-indigo-500']] as $gw => [$lbl, $dot]) {
                $webhookEndpoints[] = ['label' => $lbl, 'dot' => $dot, 'url' => route('api.webhook.generic', ['gateway' => $gw])];
            }
        }
        $webhookEndpoints[] = ['label' => 'GitHub Auto-Deploy Webhook URL', 'dot' => 'bg-slate-700', 'url' => url('/api/webhook/github-deploy')];

        // Metrics Summary
        $totalRuns = AutomationLog::count();
        $successRuns = AutomationLog::where('status', 'success')->count();
        $failedRuns = AutomationLog::where('status', 'failed')->count();
        $warningRuns = AutomationLog::where('status', 'warning')->count();
        $latestRunAt = AutomationLog::latest('created_at')->value('created_at');
        $latestRunText = $latestRunAt ? \Carbon\Carbon::parse($latestRunAt)->diffForHumans() : 'No runs yet';
        $successRate = $totalRuns > 0 ? round(($successRuns / $totalRuns) * 100) : 0;

        $kpiCards = [
            [
                'title' => 'Pending Jobs',
                'value' => number_format($queueHealth['pending_jobs']),
                'icon' => 'fa-layer-group',
                'theme' => $queueHealth['pending_jobs'] > 0 ? 'amber' : 'blue',
                'meta' => $queueHealth['worker_status'],
            ],
            [
                'title' => 'Failed Jobs',
                'value' => number_format($queueHealth['failed_jobs']),
                'icon' => 'fa-triangle-exclamation',
                'theme' => $queueHealth['failed_jobs'] > 0 ? 'rose' : 'slate',
                'meta' => $queueHealth['failed_jobs'] > 0 ? $queueHealth['failed_jobs'] . ' Action required' : 'All clear',
            ],
            [
                'title' => 'Host Scheduler',
                'value' => $cronStatusText,
                'icon' => 'fa-heart-pulse',
                'theme' => $cronStatus === 'healthy' ? 'emerald' : 'amber',
                'meta' => $heartbeatCarbon ? $heartbeatCarbon->diffForHumans() : 'Never',
            ],
            [
                'title' => 'Automation Runs',
                'value' => number_format($totalRuns),
                'icon' => 'fa-chart-line',
                'theme' => 'purple',
                'meta' => $latestRunText,
            ],
            [
                'title' => 'Successful Runs',
                'value' => number_format($successRuns),
                'icon' => 'fa-circle-check',
                'theme' => 'emerald',
                'meta' => $totalRuns > 0 ? $successRate . '% pass rate' : 'No runs yet',
            ],
            [
                'title' => 'Failed Runs',
                'value' => number_format($failedRuns),
                'icon' => 'fa-circle-xmark',
                'theme' => $failedRuns > 0 ? 'rose' : 'slate',
                'meta' => $failedRuns > 0 ? 'Requires review' : ($warningRuns > 0 ? $warningRuns . ' warnings' : 'All clear'),
            ],
        ];

        $frequencyOptions = [
            'every_1m' => 'Every 1m',
            'every_2m' => 'Every 2m',
            'every_5m' => 'Every 5m',
            'every_10m' => 'Every 10m',
            'every_15m' => 'Every 15m',
            'every_30m' => 'Every 30m',
            'hourly' => 'Hourly',
            'daily' => 'Daily',
            'twice_daily' => 'Twice Daily',
            'weekly' => 'Weekly',
            'monthly' => 'Monthly',
            'disabled' => 'Disabled',
        ];

        $automationTasks = [
            [
                'name' => 'Tenants: Monthly Billing',
                'dot' => 'bg-blue-500',
                'freq_field' => 'automation_tenant_billing_frequency',
                'freq_val' => $policy['tenant_billing_frequency'],
                'time_field' => 'automation_cron_run_hour',
                'time_val' => $policy['cron_run_hour'],
                'day_field' => 'automation_tenant_billing_day',
                'day_val' => $policy['tenant_billing_day'],
                'days_field' => 'automation_invoice_lead_days',
                'days_val' => $policy['invoice_lead_days'],
                'status_field' => 'automation_auto_wallet_renew_enabled',
                'status_val' => $policy['auto_wallet_renew_enabled'],
                'test_task' => 'test_tenants_engine',
                'run_task' => 'invoices_only',
                'run_label' => 'Run',
                'run_color' => 'bg-blue-600 hover:bg-blue-700',
                'run_title' => 'Generate Tenant Bills?',
                'run_text' => 'Upcoming SaaS tenant invoices will be generated now.',
            ],
            [
                'name' => 'Tenants: Auto Suspend',
                'dot' => 'bg-rose-500',
                'freq_field' => 'automation_tenant_suspend_frequency',
                'freq_val' => $policy['tenant_suspend_frequency'],
                'time_field' => 'automation_tenant_suspend_time',
                'time_val' => $policy['tenant_suspend_time'],
                'day_field' => 'automation_tenant_suspend_day',
                'day_val' => (int) Setting::get('automation_tenant_suspend_day', '1'),
                'days_field' => 'automation_grace_period_days',
                'days_val' => $policy['grace_period_days'],
                'status_field' => 'automation_auto_suspend_enabled',
                'status_val' => $policy['auto_suspend_enabled'],
                'test_task' => null,
                'run_task' => 'suspensions_only',
                'run_label' => 'Run',
                'run_color' => 'bg-rose-600 hover:bg-rose-700',
                'run_title' => 'Enforce Tenant Suspensions?',
                'run_text' => 'Overdue tenant accounts past grace period will be suspended.',
            ],
            [
                'name' => 'Tenants: SMS & Email Alert',
                'dot' => 'bg-amber-500',
                'freq_field' => 'automation_tenant_reminder_frequency',
                'freq_val' => $policy['tenant_reminder_frequency'],
                'time_field' => 'automation_tenant_reminder_time',
                'time_val' => $policy['tenant_reminder_time'],
                'day_field' => 'automation_tenant_reminder_day',
                'day_val' => (int) Setting::get('automation_tenant_reminder_day', '1'),
                'days_field' => 'automation_tenant_reminder_days_before',
                'days_val' => $policy['tenant_reminder_days_before'],
                'status_field' => 'automation_tenant_reminder_enabled',
                'status_val' => $policy['tenant_reminder_enabled'],
                'test_task' => null,
                'run_task' => 'reminders_only',
                'run_label' => 'Send',
                'run_color' => 'bg-amber-600 hover:bg-amber-700',
                'run_title' => 'Send Tenant Reminders?',
                'run_text' => 'Pre-expiry and overdue tenant reminders will be sent now.',
            ],
            [
                'name' => 'Resellers: Monthly Billing',
                'dot' => 'bg-purple-500',
                'freq_field' => 'automation_wholesale_frequency',
                'freq_val' => $policy['wholesale_frequency'],
                'time_field' => 'automation_wholesale_run_time',
                'time_val' => $policy['wholesale_run_time'],
                'day_field' => 'automation_wholesale_day_of_month',
                'day_val' => $policy['wholesale_day_of_month'],
                'days_field' => 'automation_wholesale_days_before',
                'days_val' => (int) Setting::get('automation_wholesale_days_before', '0'),
                'status_field' => 'automation_wholesale_enabled',
                'status_val' => $policy['wholesale_enabled'],
                'test_task' => null,
                'run_task' => 'wholesale_billing',
                'run_label' => 'Run',
                'run_color' => 'bg-purple-600 hover:bg-purple-700',
                'run_title' => 'Run Reseller Wholesale Billing?',
                'run_text' => 'Monthly reseller wholesale invoices will be generated now.',
            ],
            [
                'name' => 'Customers: Monthly Billing',
                'dot' => 'bg-cyan-500',
                'freq_field' => 'automation_customer_billing_frequency',
                'freq_val' => $policy['customer_billing_frequency'],
                'time_field' => 'automation_customer_billing_time',
                'time_val' => $policy['customer_billing_time'],
                'day_field' => 'automation_customer_billing_day',
                'day_val' => $policy['customer_billing_day'],
                'days_field' => 'automation_customer_lead_days',
                'days_val' => $policy['customer_lead_days'],
                'status_field' => 'automation_subscriber_engine_enabled',
                'status_val' => $policy['subscriber_engine_enabled'],
                'test_task' => 'test_customers_engine',
                'run_task' => 'subscriber_billing',
                'run_label' => 'Run',
                'run_color' => 'bg-cyan-600 hover:bg-cyan-700',
                'run_title' => 'Generate Customer Bills?',
                'run_text' => 'Customer monthly billing generation will run now.',
            ],
            [
                'name' => 'Customers: Auto Disconnect',
                'dot' => 'bg-rose-500',
                'freq_field' => 'automation_customer_autocut_frequency',
                'freq_val' => $policy['customer_autocut_frequency'],
                'time_field' => 'automation_customer_autocut_time',
                'time_val' => $policy['customer_autocut_time'],
                'day_field' => 'automation_customer_autocut_day',
                'day_val' => (int) Setting::get('automation_customer_autocut_day', '1'),
                'days_field' => 'automation_customer_grace_days',
                'days_val' => $policy['customer_grace_days'],
                'status_field' => 'automation_customer_autocut_enabled',
                'status_val' => $policy['customer_autocut_enabled'],
                'test_task' => null,
                'run_task' => 'subscriber_autocut',
                'run_label' => 'Run',
                'run_color' => 'bg-rose-600 hover:bg-rose-700',
                'run_title' => 'Run Customer Auto-Cut?',
                'run_text' => 'Expired subscribers will be disconnected on MikroTik & RADIUS.',
            ],
            [
                'name' => 'Customers: Expiry SMS Alert',
                'dot' => 'bg-amber-500',
                'freq_field' => 'automation_customer_sms_frequency',
                'freq_val' => $policy['customer_sms_frequency'],
                'time_field' => 'automation_customer_sms_time',
                'time_val' => $policy['customer_sms_time'],
                'day_field' => 'automation_customer_sms_day',
                'day_val' => (int) Setting::get('automation_customer_sms_day', '1'),
                'days_field' => 'automation_customer_sms_days_before',
                'days_val' => $policy['customer_sms_days_before'],
                'status_field' => 'automation_customer_sms_enabled',
                'status_val' => $policy['customer_sms_enabled'],
                'test_task' => null,
                'run_task' => 'subscriber_reminders',
                'run_label' => 'Send',
                'run_color' => 'bg-amber-600 hover:bg-amber-700',
                'run_title' => 'Send Customer SMS?',
                'run_text' => 'Pre-expiry customer SMS reminders will be sent now.',
            ],
            [
                'name' => 'Network: Online User Sync',
                'dot' => 'bg-emerald-500',
                'freq_field' => 'automation_session_sync_interval',
                'freq_val' => $policy['session_sync_interval'],
                'time_field' => 'automation_session_sync_time',
                'time_val' => $policy['session_sync_time'],
                'day_field' => 'automation_session_sync_day',
                'day_val' => (int) Setting::get('automation_session_sync_day', '1'),
                'days_field' => 'automation_session_sync_days_before',
                'days_val' => (int) Setting::get('automation_session_sync_days_before', '0'),
                'status_field' => 'automation_network_sync_enabled',
                'status_val' => $policy['network_sync_enabled'],
                'test_task' => null,
                'run_task' => 'network_sessions',
                'run_label' => 'Sync',
                'run_color' => 'bg-emerald-600 hover:bg-emerald-700',
                'run_title' => 'Sync PPPoE Sessions?',
                'run_text' => 'Active MikroTik PPPoE sessions will be synced now.',
            ],
            [
                'name' => 'Network: OLT & ONU Check',
                'dot' => 'bg-indigo-500',
                'freq_field' => 'automation_olt_sync_interval',
                'freq_val' => $policy['olt_sync_interval'],
                'time_field' => 'automation_olt_sync_time',
                'time_val' => $policy['olt_sync_time'],
                'day_field' => 'automation_olt_sync_day',
                'day_val' => (int) Setting::get('automation_olt_sync_day', '1'),
                'days_field' => 'automation_olt_sync_days_before',
                'days_val' => (int) Setting::get('automation_olt_sync_days_before', '0'),
                'status_field' => 'automation_olt_sync_enabled',
                'status_val' => Setting::get('automation_olt_sync_enabled', '1') === '1',
                'test_task' => null,
                'run_task' => 'network_olts',
                'run_label' => 'Sync',
                'run_color' => 'bg-indigo-600 hover:bg-indigo-700',
                'run_title' => 'Sync OLT & ONUs?',
                'run_text' => 'OLT diagnostics will run now.',
            ],
            [
                'name' => 'Network: ONU Auto-Link',
                'dot' => 'bg-slate-700',
                'freq_field' => 'automation_onu_link_interval',
                'freq_val' => $policy['onu_link_interval'],
                'time_field' => 'automation_onu_link_time',
                'time_val' => $policy['onu_link_time'],
                'day_field' => 'automation_onu_link_day',
                'day_val' => (int) Setting::get('automation_onu_link_day', '1'),
                'days_field' => 'automation_onu_link_days_before',
                'days_val' => (int) Setting::get('automation_onu_link_days_before', '0'),
                'status_field' => 'automation_onu_link_enabled',
                'status_val' => Setting::get('automation_onu_link_enabled', '1') === '1',
                'test_task' => null,
                'run_task' => 'auto_link_onus',
                'run_label' => 'Run',
                'run_color' => 'bg-slate-700 hover:bg-slate-800',
                'run_title' => 'Auto-Link ONUs?',
                'run_text' => 'Unlinked ONUs will be matched to customers.',
            ],
            [
                'name' => 'System: Database Backup',
                'dot' => 'bg-slate-500',
                'freq_field' => 'backup_frequency',
                'freq_val' => $policy['backup_frequency'],
                'time_field' => 'automation_backup_time',
                'time_val' => $policy['backup_time'],
                'day_field' => 'automation_backup_day_of_month',
                'day_val' => (int) Setting::get('automation_backup_day_of_month', '1'),
                'days_field' => 'automation_backup_retention_days',
                'days_val' => (int) Setting::get('backup_retention_days', '30'),
                'status_field' => 'automation_backup_enabled',
                'status_val' => Setting::get('automation_backup_enabled', '1') === '1',
                'test_task' => null,
                'run_task' => 'heartbeat_now',
                'run_label' => 'Ping',
                'run_color' => 'bg-slate-600 hover:bg-slate-700',
                'run_title' => 'Ping Scheduler Heartbeat?',
                'run_text' => 'Check scheduler heartbeat now.',
            ],
            [
                'name' => 'System: Clean Old SMS Logs',
                'dot' => 'bg-slate-400',
                'freq_field' => 'automation_sms_prune_frequency',
                'freq_val' => $policy['sms_prune_frequency'],
                'time_field' => 'automation_sms_prune_time',
                'time_val' => $policy['sms_prune_time'],
                'day_field' => 'automation_sms_prune_day',
                'day_val' => (int) Setting::get('automation_sms_prune_day', '1'),
                'days_field' => 'automation_sms_prune_days',
                'days_val' => (int) Setting::get('automation_sms_prune_days', '30'),
                'status_field' => 'automation_sms_prune_enabled',
                'status_val' => Setting::get('automation_sms_prune_enabled', '1') === '1',
                'test_task' => null,
                'run_task' => 'heartbeat_now',
                'run_label' => 'Ping',
                'run_color' => 'bg-slate-600 hover:bg-slate-700',
                'run_title' => 'Ping Scheduler Heartbeat?',
                'run_text' => 'Check scheduler heartbeat now.',
            ],
        ];

        return view('owner.automation.index', compact(
            'policy',
            'frequencyOptions',
            'automationTasks',
            'cronStatus',
            'cronStatusText',
            'heartbeatCarbon',
            'cronSnippet',
            'supervisorSnippet',
            'webhookEndpoints',
            'queueHealth',
            'failedJobsList',
            'totalRuns',
            'successRuns',
            'failedRuns',
            'kpiCards'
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
        $freqRule = ['sometimes', 'in:every_1m,every_2m,every_5m,every_10m,every_15m,every_30m,hourly,daily,twice_daily,weekly,monthly,disabled'];
        $validated = $request->validate([
            'automation_invoice_lead_days' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'automation_grace_period_days' => ['sometimes', 'integer', 'min:0', 'max:30'],
            'automation_auto_suspend_enabled' => ['nullable', 'boolean'],
            'automation_auto_wallet_renew_enabled' => ['nullable', 'boolean'],
            'automation_wholesale_enabled' => ['nullable', 'boolean'],
            'automation_subscriber_engine_enabled' => ['nullable', 'boolean'],
            'automation_network_sync_enabled' => ['nullable', 'boolean'],
            'automation_cron_run_hour' => ['sometimes', 'date_format:H:i'],
            'automation_tenant_billing_frequency' => $freqRule,
            'automation_tenant_billing_day' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'automation_tenant_suspend_frequency' => $freqRule,
            'automation_tenant_suspend_time' => ['sometimes', 'date_format:H:i'],
            'automation_tenant_reminder_enabled' => ['nullable', 'boolean'],
            'automation_tenant_reminder_frequency' => $freqRule,
            'automation_tenant_reminder_days_before' => ['sometimes', 'integer', 'min:1', 'max:15'],
            'automation_tenant_reminder_time' => ['sometimes', 'date_format:H:i'],
            'automation_customer_billing_frequency' => $freqRule,
            'automation_customer_billing_day' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'automation_customer_billing_time' => ['sometimes', 'date_format:H:i'],
            'automation_customer_lead_days' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'automation_customer_grace_days' => ['sometimes', 'integer', 'min:0', 'max:30'],
            'automation_customer_autocut_frequency' => $freqRule,
            'automation_customer_autocut_time' => ['sometimes', 'date_format:H:i'],
            'automation_customer_autocut_enabled' => ['nullable', 'boolean'],
            'automation_customer_sms_enabled' => ['nullable', 'boolean'],
            'automation_customer_sms_frequency' => $freqRule,
            'automation_customer_sms_time' => ['sometimes', 'date_format:H:i'],
            'automation_customer_sms_days_before' => ['sometimes', 'integer', 'min:1', 'max:15'],
            'automation_wholesale_frequency' => $freqRule,
            'automation_wholesale_day_of_month' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'automation_wholesale_day_of_week' => ['sometimes', 'integer', 'min:0', 'max:6'],
            'automation_wholesale_run_time' => ['sometimes', 'date_format:H:i'],
            'automation_session_sync_interval' => $freqRule,
            'automation_session_sync_time' => ['sometimes', 'date_format:H:i'],
            'automation_olt_sync_interval' => $freqRule,
            'automation_olt_sync_time' => ['sometimes', 'date_format:H:i'],
            'automation_onu_link_interval' => $freqRule,
            'automation_onu_link_time' => ['sometimes', 'date_format:H:i'],
            'automation_sms_prune_frequency' => $freqRule,
            'automation_sms_prune_time' => ['sometimes', 'date_format:H:i'],
            'backup_frequency' => $freqRule,
            'automation_backup_time' => ['sometimes', 'date_format:H:i'],
            'automation_backup_day_of_week' => ['sometimes', 'integer', 'min:0', 'max:6'],
        ]);

        $scope = $request->input('policy_scope', 'all');

        \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $request, $scope): void {
            if ($scope === 'all' || $scope === 'tenants') {
                if (isset($validated['automation_invoice_lead_days'])) {
                    Setting::set('invoice_generate_days_before', (string) $validated['automation_invoice_lead_days'], 'saas_policy');
                }
                if (isset($validated['automation_grace_period_days'])) {
                    Setting::set('billing_grace_days', (string) $validated['automation_grace_period_days'], 'saas_policy');
                }
                Setting::set('auto_suspend_tenant', $request->boolean('automation_auto_suspend_enabled') ? '1' : '0', 'saas_policy');
                Setting::set('automation_auto_wallet_renew_enabled', $request->boolean('automation_auto_wallet_renew_enabled') ? '1' : '0');
                if (isset($validated['automation_cron_run_hour'])) {
                    Setting::set('automation_cron_run_hour', $validated['automation_cron_run_hour']);
                }
                if (isset($validated['automation_tenant_billing_frequency'])) {
                    Setting::set('automation_tenant_billing_frequency', $validated['automation_tenant_billing_frequency'], 'saas_policy');
                }
                if (isset($validated['automation_tenant_billing_day'])) {
                    Setting::set('automation_tenant_billing_day', (string) $validated['automation_tenant_billing_day'], 'saas_policy');
                }
                if (isset($validated['automation_tenant_suspend_frequency'])) {
                    Setting::set('automation_tenant_suspend_frequency', $validated['automation_tenant_suspend_frequency'], 'saas_policy');
                }
                if (isset($validated['automation_tenant_suspend_time'])) {
                    Setting::set('automation_tenant_suspend_time', $validated['automation_tenant_suspend_time'], 'saas_policy');
                }
                if (isset($validated['automation_tenant_reminder_frequency'])) {
                    Setting::set('automation_tenant_reminder_frequency', $validated['automation_tenant_reminder_frequency'], 'saas_policy');
                }
                Setting::set('automation_tenant_reminder_enabled', $request->boolean('automation_tenant_reminder_enabled') ? '1' : '0', 'saas_policy');
                if (isset($validated['automation_tenant_reminder_days_before'])) {
                    Setting::set('automation_tenant_reminder_days_before', (string) $validated['automation_tenant_reminder_days_before'], 'saas_policy');
                }
                if (isset($validated['automation_tenant_reminder_time'])) {
                    Setting::set('automation_tenant_reminder_time', $validated['automation_tenant_reminder_time'], 'saas_policy');
                }
            }

            if ($scope === 'all' || $scope === 'customers') {
                Setting::set('automation_subscriber_engine_enabled', $request->boolean('automation_subscriber_engine_enabled') ? '1' : '0', 'saas_policy');
                Setting::set('automation_customer_autocut_enabled', $request->boolean('automation_customer_autocut_enabled') ? '1' : '0', 'saas_policy');
                Setting::set('automation_customer_sms_enabled', $request->boolean('automation_customer_sms_enabled') ? '1' : '0', 'saas_policy');
                if (isset($validated['automation_customer_billing_frequency'])) {
                    Setting::set('automation_customer_billing_frequency', $validated['automation_customer_billing_frequency'], 'saas_policy');
                }
                if (isset($validated['automation_customer_billing_day'])) {
                    Setting::set('automation_customer_billing_day', (string) $validated['automation_customer_billing_day'], 'saas_policy');
                }
                if (isset($validated['automation_customer_billing_time'])) {
                    Setting::set('automation_customer_billing_time', $validated['automation_customer_billing_time'], 'saas_policy');
                }
                if (isset($validated['automation_customer_lead_days'])) {
                    Setting::set('automation_customer_lead_days', (string) $validated['automation_customer_lead_days'], 'saas_policy');
                }
                if (isset($validated['automation_customer_grace_days'])) {
                    Setting::set('automation_customer_grace_days', (string) $validated['automation_customer_grace_days'], 'saas_policy');
                }
                if (isset($validated['automation_customer_autocut_frequency'])) {
                    Setting::set('automation_customer_autocut_frequency', $validated['automation_customer_autocut_frequency'], 'saas_policy');
                }
                if (isset($validated['automation_customer_autocut_time'])) {
                    Setting::set('automation_customer_autocut_time', $validated['automation_customer_autocut_time'], 'saas_policy');
                }
                if (isset($validated['automation_customer_sms_frequency'])) {
                    Setting::set('automation_customer_sms_frequency', $validated['automation_customer_sms_frequency'], 'saas_policy');
                }
                if (isset($validated['automation_customer_sms_time'])) {
                    Setting::set('automation_customer_sms_time', $validated['automation_customer_sms_time'], 'saas_policy');
                }
                if (isset($validated['automation_customer_sms_days_before'])) {
                    Setting::set('automation_customer_sms_days_before', (string) $validated['automation_customer_sms_days_before'], 'saas_policy');
                }
            }

            if ($scope === 'all' || $scope === 'platform') {
                Setting::set('automation_wholesale_enabled', $request->boolean('automation_wholesale_enabled') ? '1' : '0', 'saas_policy');
                Setting::set('automation_subscriber_engine_enabled', $request->boolean('automation_subscriber_engine_enabled') ? '1' : '0', 'saas_policy');
                Setting::set('automation_network_sync_enabled', $request->boolean('automation_network_sync_enabled') ? '1' : '0', 'saas_policy');
                if (isset($validated['automation_wholesale_frequency'])) {
                    Setting::set('automation_wholesale_frequency', $validated['automation_wholesale_frequency'], 'saas_policy');
                }
                if (isset($validated['automation_wholesale_day_of_month'])) {
                    Setting::set('automation_wholesale_day_of_month', (string) $validated['automation_wholesale_day_of_month'], 'saas_policy');
                }
                if (isset($validated['automation_wholesale_day_of_week'])) {
                    Setting::set('automation_wholesale_day_of_week', (string) $validated['automation_wholesale_day_of_week'], 'saas_policy');
                }
                if (isset($validated['automation_wholesale_run_time'])) {
                    Setting::set('automation_wholesale_run_time', $validated['automation_wholesale_run_time'], 'saas_policy');
                }
                if (isset($validated['automation_session_sync_interval'])) {
                    Setting::set('automation_session_sync_interval', (string) $validated['automation_session_sync_interval'], 'saas_policy');
                }
                if (isset($validated['automation_session_sync_time'])) {
                    Setting::set('automation_session_sync_time', $validated['automation_session_sync_time'], 'saas_policy');
                }
                if (isset($validated['automation_olt_sync_interval'])) {
                    Setting::set('automation_olt_sync_interval', (string) $validated['automation_olt_sync_interval'], 'saas_policy');
                }
                if (isset($validated['automation_olt_sync_time'])) {
                    Setting::set('automation_olt_sync_time', $validated['automation_olt_sync_time'], 'saas_policy');
                }
                if (isset($validated['automation_onu_link_interval'])) {
                    Setting::set('automation_onu_link_interval', (string) $validated['automation_onu_link_interval'], 'saas_policy');
                }
                if (isset($validated['automation_onu_link_time'])) {
                    Setting::set('automation_onu_link_time', $validated['automation_onu_link_time'], 'saas_policy');
                }
                if (isset($validated['automation_sms_prune_frequency'])) {
                    Setting::set('automation_sms_prune_frequency', (string) $validated['automation_sms_prune_frequency'], 'saas_policy');
                }
                if (isset($validated['automation_sms_prune_time'])) {
                    Setting::set('automation_sms_prune_time', $validated['automation_sms_prune_time'], 'saas_policy');
                }
                if (isset($validated['backup_frequency'])) {
                    Setting::set('backup_frequency', $validated['backup_frequency'], 'saas_policy');
                }
                if (isset($validated['automation_backup_time'])) {
                    Setting::set('automation_backup_time', $validated['automation_backup_time'], 'saas_policy');
                }
                if (isset($validated['automation_backup_day_of_week'])) {
                    Setting::set('automation_backup_day_of_week', (string) $validated['automation_backup_day_of_week'], 'saas_policy');
                }
            }

            // Persist any dynamic Day of Month, Days Before, and Status fields submitted from the table
            $extraDayFields = [
                'automation_tenant_suspend_day',
                'automation_tenant_reminder_day',
                'automation_customer_autocut_day',
                'automation_customer_sms_day',
                'automation_session_sync_day',
                'automation_olt_sync_day',
                'automation_onu_link_day',
                'automation_backup_day_of_month',
                'automation_sms_prune_day',
            ];
            foreach ($extraDayFields as $df) {
                if ($request->filled($df)) {
                    $val = max(1, min(28, (int) $request->input($df)));
                    Setting::set($df, (string) $val, 'saas_policy');
                }
            }

            $extraDaysBeforeFields = [
                'automation_wholesale_days_before',
                'automation_session_sync_days_before',
                'automation_olt_sync_days_before',
                'automation_onu_link_days_before',
                'automation_sms_prune_days',
            ];
            foreach ($extraDaysBeforeFields as $dbf) {
                if ($request->has($dbf)) {
                    $val = max(0, min(365, (int) $request->input($dbf)));
                    Setting::set($dbf, (string) $val, 'saas_policy');
                }
            }
            if ($request->has('automation_backup_retention_days')) {
                $retVal = max(1, min(3650, (int) $request->input('automation_backup_retention_days')));
                Setting::set('backup_retention_days', (string) $retVal, 'saas_policy');
            }

            foreach (['automation_olt_sync_enabled', 'automation_onu_link_enabled', 'automation_backup_enabled', 'automation_sms_prune_enabled'] as $toggleKey) {
                Setting::set($toggleKey, $request->boolean($toggleKey) ? '1' : '0', 'saas_policy');
            }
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
            case 'test_tenants_engine':
                $policy = $this->engine->getPolicy();
                $leadDate = Carbon::today()->addDays($policy['invoice_lead_days']);
                $graceCutoff = Carbon::today()->subDays($policy['grace_period_days']);

                $upcomingRenewals = \App\Models\TenantSubscription::whereIn('status', ['active', 'trial'])
                    ->whereNotNull('ends_at')
                    ->whereDate('ends_at', '<=', $leadDate)
                    ->count();
                $overdueSuspensions = \App\Models\TenantSubscription::whereIn('status', ['active', 'grace_period', 'past_due'])
                    ->whereNotNull('ends_at')
                    ->whereDate('ends_at', '<', $graceCutoff)
                    ->count();
                $reminderTargets = \App\Models\SaasInvoice::whereIn('status', ['unpaid', 'overdue', 'pending'])
                    ->count();

                $summary = "Dry-Run Test (No DB changes): {$upcomingRenewals} upcoming renewals, {$overdueSuspensions} suspension candidates, {$reminderTargets} unpaid/overdue invoices for SMS/Email reminders.";
                AutomationLog::create([
                    'task_name' => 'tenants_dry_run_test',
                    'triggered_by' => "test ({$adminName})",
                    'status' => 'success',
                    'duration_ms' => 45,
                    'metrics' => [
                        'upcoming_renewals' => $upcomingRenewals,
                        'suspension_candidates' => $overdueSuspensions,
                        'reminder_targets' => $reminderTargets,
                    ],
                    'output_summary' => $summary,
                ]);
                return back()->with('success', $summary);

            case 'full_engine':
                $result = $this->engine->runFullEngine("manual ({$adminName})");
                return back()->with($result['status'] === 'success' ? 'success' : 'error', $result['summary']);

            case 'invoices_only':
                $policy = $this->engine->getPolicy();
        $policy['wholesale_enabled'] = Setting::get('automation_wholesale_enabled', '1') === '1';
        $policy['subscriber_engine_enabled'] = Setting::get('automation_subscriber_engine_enabled', '1') === '1';
        $policy['network_sync_enabled'] = Setting::get('automation_network_sync_enabled', '1') === '1';
        $policy['tenant_billing_frequency'] = (string) Setting::get('automation_tenant_billing_frequency', 'daily');
        $policy['tenant_billing_day'] = (int) Setting::get('automation_tenant_billing_day', '1');
        $policy['tenant_suspend_frequency'] = (string) Setting::get('automation_tenant_suspend_frequency', 'daily');
        $policy['tenant_suspend_time'] = (string) Setting::get('automation_tenant_suspend_time', '01:00');
        $policy['tenant_reminder_enabled'] = Setting::get('automation_tenant_reminder_enabled', '1') === '1';
        $policy['tenant_reminder_frequency'] = (string) Setting::get('automation_tenant_reminder_frequency', 'daily');
        $policy['tenant_reminder_days_before'] = (int) Setting::get('automation_tenant_reminder_days_before', '3');
        $policy['tenant_reminder_time'] = (string) Setting::get('automation_tenant_reminder_time', '09:00');
        $policy['customer_billing_frequency'] = (string) Setting::get('automation_customer_billing_frequency', 'daily');
        $policy['customer_billing_day'] = (int) Setting::get('automation_customer_billing_day', '1');
        $policy['customer_billing_time'] = (string) Setting::get('automation_customer_billing_time', '00:05');
        $policy['customer_lead_days'] = (int) Setting::get('automation_customer_lead_days', '3');
        $policy['customer_grace_days'] = (int) Setting::get('automation_customer_grace_days', '0');
        $policy['customer_autocut_frequency'] = (string) Setting::get('automation_customer_autocut_frequency', 'daily');
        $policy['customer_autocut_time'] = (string) Setting::get('automation_customer_autocut_time', '02:00');
        $policy['customer_autocut_enabled'] = Setting::get('automation_customer_autocut_enabled', '1') === '1';
        $policy['customer_sms_enabled'] = Setting::get('automation_customer_sms_enabled', '1') === '1';
        $policy['customer_sms_frequency'] = (string) Setting::get('automation_customer_sms_frequency', 'daily');
        $policy['customer_sms_time'] = (string) Setting::get('automation_customer_sms_time', '10:00');
        $policy['customer_sms_days_before'] = (int) Setting::get('automation_customer_sms_days_before', '3');
        $policy['wholesale_frequency'] = (string) Setting::get('automation_wholesale_frequency', 'monthly');
        $policy['wholesale_day_of_month'] = (int) Setting::get('automation_wholesale_day_of_month', '1');
        $policy['wholesale_day_of_week'] = (int) Setting::get('automation_wholesale_day_of_week', '0');
        $policy['wholesale_run_time'] = (string) Setting::get('automation_wholesale_run_time', '00:10');
        $policy['session_sync_interval'] = (string) Setting::get('automation_session_sync_interval', 'every_2m');
        $policy['session_sync_time'] = (string) Setting::get('automation_session_sync_time', '00:00');
        $policy['olt_sync_interval'] = (string) Setting::get('automation_olt_sync_interval', 'every_5m');
        $policy['olt_sync_time'] = (string) Setting::get('automation_olt_sync_time', '00:01');
        $policy['onu_link_interval'] = (string) Setting::get('automation_onu_link_interval', 'every_10m');
        $policy['onu_link_time'] = (string) Setting::get('automation_onu_link_time', '00:03');
        $policy['sms_prune_frequency'] = (string) Setting::get('automation_sms_prune_frequency', 'daily');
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
        $policy['tenant_billing_frequency'] = (string) Setting::get('automation_tenant_billing_frequency', 'daily');
        $policy['tenant_billing_day'] = (int) Setting::get('automation_tenant_billing_day', '1');
        $policy['tenant_suspend_frequency'] = (string) Setting::get('automation_tenant_suspend_frequency', 'daily');
        $policy['tenant_suspend_time'] = (string) Setting::get('automation_tenant_suspend_time', '01:00');
        $policy['tenant_reminder_enabled'] = Setting::get('automation_tenant_reminder_enabled', '1') === '1';
        $policy['tenant_reminder_frequency'] = (string) Setting::get('automation_tenant_reminder_frequency', 'daily');
        $policy['tenant_reminder_days_before'] = (int) Setting::get('automation_tenant_reminder_days_before', '3');
        $policy['tenant_reminder_time'] = (string) Setting::get('automation_tenant_reminder_time', '09:00');
        $policy['customer_billing_frequency'] = (string) Setting::get('automation_customer_billing_frequency', 'daily');
        $policy['customer_billing_day'] = (int) Setting::get('automation_customer_billing_day', '1');
        $policy['customer_billing_time'] = (string) Setting::get('automation_customer_billing_time', '00:05');
        $policy['customer_lead_days'] = (int) Setting::get('automation_customer_lead_days', '3');
        $policy['customer_grace_days'] = (int) Setting::get('automation_customer_grace_days', '0');
        $policy['customer_autocut_frequency'] = (string) Setting::get('automation_customer_autocut_frequency', 'daily');
        $policy['customer_autocut_time'] = (string) Setting::get('automation_customer_autocut_time', '02:00');
        $policy['customer_autocut_enabled'] = Setting::get('automation_customer_autocut_enabled', '1') === '1';
        $policy['customer_sms_enabled'] = Setting::get('automation_customer_sms_enabled', '1') === '1';
        $policy['customer_sms_frequency'] = (string) Setting::get('automation_customer_sms_frequency', 'daily');
        $policy['customer_sms_time'] = (string) Setting::get('automation_customer_sms_time', '10:00');
        $policy['customer_sms_days_before'] = (int) Setting::get('automation_customer_sms_days_before', '3');
        $policy['wholesale_frequency'] = (string) Setting::get('automation_wholesale_frequency', 'monthly');
        $policy['wholesale_day_of_month'] = (int) Setting::get('automation_wholesale_day_of_month', '1');
        $policy['wholesale_day_of_week'] = (int) Setting::get('automation_wholesale_day_of_week', '0');
        $policy['wholesale_run_time'] = (string) Setting::get('automation_wholesale_run_time', '00:10');
        $policy['session_sync_interval'] = (string) Setting::get('automation_session_sync_interval', 'every_2m');
        $policy['session_sync_time'] = (string) Setting::get('automation_session_sync_time', '00:00');
        $policy['olt_sync_interval'] = (string) Setting::get('automation_olt_sync_interval', 'every_5m');
        $policy['olt_sync_time'] = (string) Setting::get('automation_olt_sync_time', '00:01');
        $policy['onu_link_interval'] = (string) Setting::get('automation_onu_link_interval', 'every_10m');
        $policy['onu_link_time'] = (string) Setting::get('automation_onu_link_time', '00:03');
        $policy['sms_prune_frequency'] = (string) Setting::get('automation_sms_prune_frequency', 'daily');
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

            case 'test_customers_engine':
                $leadDays = (int) Setting::get('automation_customer_lead_days', '3');
                $smsDays = (int) Setting::get('automation_customer_sms_days_before', '3');
                $leadDate = Carbon::today()->addDays($leadDays);
                $cutoff30 = Carbon::today()->subDays(30);

                $uninvoicedCustomers = \App\Models\TenantCustomer::whereIn('status', ['active', 'due', 'suspended', 'expired'])
                    ->whereNotNull('expiry_date')
                    ->whereDate('expiry_date', '>=', $cutoff30)
                    ->whereDate('expiry_date', '<=', $leadDate)
                    ->count();
                $autocutCandidates = \App\Models\TenantCustomer::whereIn('status', ['active', 'due'])
                    ->whereNotNull('expiry_date')
                    ->whereDate('expiry_date', '<', Carbon::today())
                    ->count();
                $smsCandidates = \App\Models\TenantCustomer::whereIn('status', ['active', 'due'])
                    ->whereNotNull('expiry_date')
                    ->whereDate('expiry_date', '>=', Carbon::today())
                    ->whereDate('expiry_date', '<=', Carbon::today()->addDays($smsDays))
                    ->count();

                $summary = "Customer Dry-Run Test (No DB changes): {$uninvoicedCustomers} billing targets, {$autocutCandidates} auto-cut candidates, {$smsCandidates} pre-expiry SMS targets.";
                AutomationLog::create([
                    'task_name' => 'customers_dry_run_test',
                    'triggered_by' => "test ({$adminName})",
                    'status' => 'success',
                    'duration_ms' => 40,
                    'metrics' => [
                        'billing_targets' => $uninvoicedCustomers,
                        'autocut_candidates' => $autocutCandidates,
                        'sms_targets' => $smsCandidates,
                    ],
                    'output_summary' => $summary,
                ]);
                return back()->with('success', $summary);

            case 'subscriber_auto':
                return $this->runArtisanTask('isp:process-subscribers', ['--mode' => 'auto'], 'subscriber_auto_engine', $adminName, 'Full customer automation engine executed.');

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
