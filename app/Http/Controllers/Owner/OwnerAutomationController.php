<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\AutomationLog;
use App\Models\SaasInvoice;
use App\Models\Setting;
use App\Models\TenantSubscription;
use App\Services\Audit\TenantAuditService;
use App\Services\Billing\AutomationEngineService;
use App\Services\Queue\QueueMonitorService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class OwnerAutomationController extends Controller
{
    public function __construct(
        protected AutomationEngineService $engine,
        protected QueueMonitorService $queueMonitor
    ) {}

    private function loadPolicy(): array
    {
        $policy = $this->engine->getPolicy();
        $policy['network_sync_enabled'] = Setting::get('automation_network_sync_enabled', '1') === '1';
        $policy['tenant_billing_frequency'] = (string) Setting::get('automation_tenant_billing_frequency', 'daily');
        $policy['tenant_billing_day'] = (int) Setting::get('automation_tenant_billing_day', '1');
        $policy['tenant_suspend_frequency'] = (string) Setting::get('automation_tenant_suspend_frequency', 'daily');
        $policy['tenant_suspend_time'] = (string) Setting::get('automation_tenant_suspend_time', '01:00');
        $policy['tenant_reminder_enabled'] = Setting::get('automation_tenant_reminder_enabled', '1') === '1';
        $policy['tenant_reminder_frequency'] = (string) Setting::get('automation_tenant_reminder_frequency', 'daily');
        $policy['tenant_reminder_days_before'] = (int) Setting::get('automation_tenant_reminder_days_before', '3');
        $policy['tenant_reminder_time'] = (string) Setting::get('automation_tenant_reminder_time', '09:00');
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

        return $policy;
    }

    /**
     * Display Owner Platform Automation & Queue Supervisor Hub.
     */
    public function index()
    {
        $policy = $this->loadPolicy();

        $queueHealth = $this->queueMonitor->getQueueHealth();
        $failedJobsList = $this->queueMonitor->getFailedJobs(30);

        $lastHeartbeat = Setting::get('cron_last_heartbeat_at');
        $heartbeatCarbon = $lastHeartbeat ? Carbon::parse($lastHeartbeat) : null;
        $diffMinutes = $heartbeatCarbon ? $heartbeatCarbon->diffInMinutes(now()) : 9999;

        if (! $heartbeatCarbon) {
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

        $phpCliPath = '/usr/bin/php';
        $phpBinCandidate = defined('PHP_BINDIR') ? (PHP_BINDIR . DIRECTORY_SEPARATOR . 'php') : '';
        if ($phpBinCandidate !== '' && @is_executable($phpBinCandidate)) {
            $phpCliPath = $phpBinCandidate;
        } elseif (PHP_BINARY && ! str_contains(strtolower(PHP_BINARY), 'fpm') && ! str_contains(strtolower(PHP_BINARY), 'cgi')) {
            $phpCliPath = PHP_BINARY;
        }
        $basePath = base_path();
        $cronSnippet = "* * * * * cd \"{$basePath}\" && \"{$phpCliPath}\" artisan schedule:run >> /dev/null 2>&1";
        $supervisorSnippet = "\"{$phpCliPath}\" \"{$basePath}/artisan\" queue:work database --queue=default,notifications,sms,network --sleep=3 --tries=3 --max-time=3600 --timeout=120";

        $webhookEndpoints = [];
        if (Route::has('api.webhook.bkash')) {
            $webhookEndpoints[] = ['label' => 'bKash Webhook / IPN URL', 'dot' => 'bg-pink-500', 'url' => route('api.webhook.bkash')];
        }
        if (Route::has('api.webhook.nagad')) {
            $webhookEndpoints[] = ['label' => 'Nagad Webhook / Callback URL', 'dot' => 'bg-amber-500', 'url' => route('api.webhook.nagad')];
        }
        if (Route::has('api.webhook.generic')) {
            foreach (['sslcommerz' => ['SSLCommerz IPN URL', 'bg-blue-500'], 'aamarpay' => ['Aamarpay Webhook URL', 'bg-emerald-500'], 'shurjopay' => ['ShurjoPay Webhook URL', 'bg-indigo-500']] as $gw => [$lbl, $dot]) {
                $webhookEndpoints[] = ['label' => $lbl, 'dot' => $dot, 'url' => route('api.webhook.generic', ['gateway' => $gw])];
            }
        }
        $webhookEndpoints[] = ['label' => 'GitHub Auto-Deploy Webhook URL', 'dot' => 'bg-slate-700', 'url' => url('/api/webhook/github-deploy')];

        $totalRuns = AutomationLog::count();
        $successRuns = AutomationLog::where('status', 'success')->count();
        $failedRuns = AutomationLog::where('status', 'failed')->count();
        $warningRuns = AutomationLog::where('status', 'warning')->count();
        $latestRunAt = AutomationLog::latest('created_at')->value('created_at');
        $latestRunText = $latestRunAt ? Carbon::parse($latestRunAt)->diffForHumans() : 'No runs yet';
        $successRate = $totalRuns > 0 ? round(($successRuns / $totalRuns) * 100) : 0;

        $kpiCards = [
            [
                'title' => 'Pending Jobs',
                'value' => number_format($queueHealth['pending_jobs']),
                'icon' => 'fa-layer-group',
                'theme' => $queueHealth['pending_jobs'] > 0 ? 'amber' : 'blue',
                'meta' => $queueHealth['worker_status'],
                'value_class' => '',
            ],
            [
                'title' => 'Failed Jobs',
                'value' => number_format($queueHealth['failed_jobs']),
                'icon' => 'fa-triangle-exclamation',
                'theme' => $queueHealth['failed_jobs'] > 0 ? 'rose' : 'slate',
                'meta' => $queueHealth['failed_jobs'] > 0 ? $queueHealth['failed_jobs'] . ' Action required' : 'All clear',
                'value_class' => '',
            ],
            [
                'title' => 'Host Scheduler',
                'value' => $cronStatusText,
                'icon' => 'fa-heart-pulse',
                'theme' => $cronStatus === 'healthy' ? 'emerald' : 'amber',
                'meta' => $heartbeatCarbon ? $heartbeatCarbon->diffForHumans() : 'Never',
                'value_class' => '!font-sans !text-[11px] !font-semibold',
            ],
            [
                'title' => 'Automation Runs',
                'value' => number_format($totalRuns),
                'icon' => 'fa-chart-line',
                'theme' => 'purple',
                'meta' => $latestRunText,
                'value_class' => '',
            ],
            [
                'title' => 'Successful Runs',
                'value' => number_format($successRuns),
                'icon' => 'fa-circle-check',
                'theme' => 'emerald',
                'meta' => $totalRuns > 0 ? $successRate . '% pass rate' : 'No runs yet',
                'value_class' => '',
            ],
            [
                'title' => 'Failed Runs',
                'value' => number_format($failedRuns),
                'icon' => 'fa-circle-xmark',
                'theme' => $failedRuns > 0 ? 'rose' : 'slate',
                'meta' => $failedRuns > 0 ? 'Requires review' : ($warningRuns > 0 ? $warningRuns . ' warnings' : 'All clear'),
                'value_class' => '',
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

        // Strictly Platform / Owner-level automation tasks (Customer & Reseller rules live in /admin/automation)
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
                'run_title' => 'Send Tenant Reminders?',
                'run_text' => 'Pre-expiry and overdue tenant reminders will be sent now.',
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
                'run_task' => 'backup_snapshot',
                'run_label' => 'Backup',
                'run_title' => 'Run Database Backup?',
                'run_text' => 'An Owner SQL snapshot will be created and retention applied.',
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
                'run_task' => 'prune_sms_logs',
                'run_label' => 'Prune',
                'run_title' => 'Prune Old SMS Logs?',
                'run_text' => 'Old SMS logs past retention period will be pruned now.',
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
        $allowedPerPage = [15, 20, 30, 50, 100, 250, 500];
        $requestedPerPage = (int) $request->input('per_page', 20);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 20;

        $logQuery = AutomationLog::query();
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $logQuery->where(function ($query) use ($search) {
                $query->where('task_name', 'like', "%{$search}%")
                    ->orWhere('triggered_by', 'like', "%{$search}%")
                    ->orWhere('output_summary', 'like', "%{$search}%");
            });
        }

        $status = trim((string) $request->input('status', ''));
        if (in_array($status, ['success', 'warning', 'failed'], true)) {
            $logQuery->where('status', $status);
        }

        $taskName = trim((string) $request->input('task_name', ''));
        if ($taskName !== '') {
            $logQuery->where('task_name', $taskName);
        }

        $trigger = trim((string) $request->input('triggered_by', ''));
        if ($trigger !== '') {
            $logQuery->where('triggered_by', $trigger);
        }

        if ($request->filled('start_date')) {
            try {
                $logQuery->where('created_at', '>=', Carbon::parse($request->input('start_date'))->startOfDay());
            } catch (\Throwable) {
                // Ignore malformed date
            }
        }
        if ($request->filled('end_date')) {
            try {
                $logQuery->where('created_at', '<=', Carbon::parse($request->input('end_date'))->endOfDay());
            } catch (\Throwable) {
                // Ignore malformed date
            }
        }

        $logs = $logQuery->latest()->orderByDesc('id')->paginate($perPage)->withQueryString();

        $taskNames = AutomationLog::query()
            ->whereNotNull('task_name')
            ->where('task_name', '!=', '')
            ->distinct()
            ->orderBy('task_name')
            ->pluck('task_name');

        $triggers = AutomationLog::query()
            ->whereNotNull('triggered_by')
            ->where('triggered_by', '!=', '')
            ->distinct()
            ->orderBy('triggered_by')
            ->pluck('triggered_by');

        return view('owner.automation.logs', [
            'logs' => $logs,
            'taskNames' => $taskNames,
            'triggers' => $triggers,
            'totalRuns' => AutomationLog::count(),
            'successRuns' => AutomationLog::where('status', 'success')->count(),
            'warningRuns' => AutomationLog::where('status', 'warning')->count(),
            'failedRuns' => AutomationLog::where('status', 'failed')->count(),
        ]);
    }

    /**
     * Update Owner/Platform Automation Engine Policies.
     */
    public function updatePolicy(Request $request)
    {
        $freqRule = ['sometimes', 'in:every_1m,every_2m,every_5m,every_10m,every_15m,every_30m,hourly,daily,twice_daily,weekly,monthly,disabled'];
        $validated = $request->validate([
            'automation_invoice_lead_days' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'automation_grace_period_days' => ['sometimes', 'integer', 'min:0', 'max:30'],
            'automation_auto_suspend_enabled' => ['nullable', 'boolean'],
            'automation_auto_wallet_renew_enabled' => ['nullable', 'boolean'],
            'automation_network_sync_enabled' => ['nullable', 'boolean'],
            'automation_olt_sync_enabled' => ['nullable', 'boolean'],
            'automation_onu_link_enabled' => ['nullable', 'boolean'],
            'automation_backup_enabled' => ['nullable', 'boolean'],
            'automation_sms_prune_enabled' => ['nullable', 'boolean'],
            'automation_cron_run_hour' => ['sometimes', 'date_format:H:i'],
            'automation_tenant_billing_frequency' => $freqRule,
            'automation_tenant_billing_day' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'automation_tenant_suspend_frequency' => $freqRule,
            'automation_tenant_suspend_time' => ['sometimes', 'date_format:H:i'],
            'automation_tenant_suspend_day' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'automation_tenant_reminder_enabled' => ['nullable', 'boolean'],
            'automation_tenant_reminder_frequency' => $freqRule,
            'automation_tenant_reminder_days_before' => ['sometimes', 'integer', 'min:1', 'max:15'],
            'automation_tenant_reminder_time' => ['sometimes', 'date_format:H:i'],
            'automation_tenant_reminder_day' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'automation_session_sync_interval' => $freqRule,
            'automation_session_sync_time' => ['sometimes', 'date_format:H:i'],
            'automation_session_sync_day' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'automation_session_sync_days_before' => ['sometimes', 'integer', 'min:0', 'max:365'],
            'automation_olt_sync_interval' => $freqRule,
            'automation_olt_sync_time' => ['sometimes', 'date_format:H:i'],
            'automation_olt_sync_day' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'automation_olt_sync_days_before' => ['sometimes', 'integer', 'min:0', 'max:365'],
            'automation_onu_link_interval' => $freqRule,
            'automation_onu_link_time' => ['sometimes', 'date_format:H:i'],
            'automation_onu_link_day' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'automation_onu_link_days_before' => ['sometimes', 'integer', 'min:0', 'max:365'],
            'automation_sms_prune_frequency' => $freqRule,
            'automation_sms_prune_time' => ['sometimes', 'date_format:H:i'],
            'automation_sms_prune_day' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'automation_sms_prune_days' => ['sometimes', 'integer', 'min:0', 'max:365'],
            'backup_frequency' => $freqRule,
            'automation_backup_time' => ['sometimes', 'date_format:H:i'],
            'automation_backup_day_of_month' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'automation_backup_day_of_week' => ['sometimes', 'integer', 'min:0', 'max:6'],
            'automation_backup_retention_days' => ['sometimes', 'integer', 'min:1', 'max:3650'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $keyMap = [
                'automation_invoice_lead_days' => 'invoice_generate_days_before',
                'automation_grace_period_days' => 'billing_grace_days',
                'automation_backup_retention_days' => 'backup_retention_days',
            ];

            foreach ($validated as $inputKey => $value) {
                if (in_array($inputKey, [
                    'automation_auto_suspend_enabled',
                    'automation_auto_wallet_renew_enabled',
                    'automation_tenant_reminder_enabled',
                    'automation_network_sync_enabled',
                    'automation_olt_sync_enabled',
                    'automation_onu_link_enabled',
                    'automation_backup_enabled',
                    'automation_sms_prune_enabled',
                ], true)) {
                    continue;
                }
                Setting::set($keyMap[$inputKey] ?? $inputKey, (string) $value, 'saas_policy');
            }

            $toggleMap = [
                'automation_auto_suspend_enabled' => 'auto_suspend_tenant',
                'automation_auto_wallet_renew_enabled' => 'automation_auto_wallet_renew_enabled',
                'automation_tenant_reminder_enabled' => 'automation_tenant_reminder_enabled',
                'automation_network_sync_enabled' => 'automation_network_sync_enabled',
                'automation_olt_sync_enabled' => 'automation_olt_sync_enabled',
                'automation_onu_link_enabled' => 'automation_onu_link_enabled',
                'automation_backup_enabled' => 'automation_backup_enabled',
                'automation_sms_prune_enabled' => 'automation_sms_prune_enabled',
            ];
            foreach ($toggleMap as $inputKey => $settingKey) {
                Setting::set($settingKey, $request->boolean($inputKey) ? '1' : '0', 'saas_policy');
            }

            app(TenantAuditService::class)->log(
                null,
                'owner_automation_policy_updated',
                'Owner updated platform automation schedules and policies.',
                ['updated_keys' => array_keys($validated)]
            );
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
        return back()->with($success ? 'success' : 'error', $success ? 'All failed jobs sent back to queue for retry.' : 'Failed to retry jobs.');
    }

    public function deleteFailedJob(string|int $id)
    {
        $success = $this->queueMonitor->forgetJob($id);
        return back()->with($success ? 'success' : 'error', $success ? "Failed Job #{$id} removed permanently." : 'Failed to delete job.');
    }

    public function flushAllFailedJobs()
    {
        $success = $this->queueMonitor->flushAll();
        return back()->with($success ? 'success' : 'error', $success ? 'All failed jobs flushed.' : 'Failed to flush jobs.');
    }

    /**
     * Manual Trigger for Owner/Platform Automation Tasks.
     */
    public function dispatchTask(Request $request, string $task)
    {
        $lock = Cache::lock('owner:automation:dispatch', 900);
        if (! $lock->get()) {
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
        $adminName = auth()->user()?->name ?? 'Owner';

        switch ($task) {
            case 'test_tenants_engine':
                $policy = $this->loadPolicy();
                $leadDate = Carbon::today()->addDays($policy['invoice_lead_days']);
                $graceCutoff = Carbon::today()->subDays($policy['grace_period_days']);

                $upcomingRenewals = TenantSubscription::whereIn('status', ['active', 'trial'])
                    ->whereNotNull('current_period_end')
                    ->whereDate('current_period_end', '<=', $leadDate)
                    ->count();
                $overdueSuspensions = TenantSubscription::whereIn('status', ['active', 'grace_period', 'past_due'])
                    ->whereNotNull('current_period_end')
                    ->whereDate('current_period_end', '<', $graceCutoff)
                    ->count();
                $reminderTargets = SaasInvoice::whereIn('status', ['unpaid', 'overdue', 'pending'])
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
                $policy = $this->loadPolicy();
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
                $policy = $this->loadPolicy();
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
                return back()->with('success', 'Billing reminder notifications dispatched.');

            case 'heartbeat_now':
                $success = Artisan::call('system:heartbeat') === 0;
                return back()->with($success ? 'success' : 'error', $success ? 'Heartbeat ping updated successfully.' : 'Heartbeat update failed.');

            case 'network_sessions':
                return $this->runArtisanTask('network:sync-sessions', [], 'network_sync_sessions', $adminName, 'MikroTik active PPPoE sessions synced.');

            case 'network_olts':
                return $this->runArtisanTask('network:sync-olts', [], 'network_sync_olts', $adminName, 'OLT & ONU diagnostics synced.');

            case 'auto_link_onus':
                return $this->runArtisanTask('isp:auto-link-onus', [], 'isp_auto_link_onus', $adminName, 'Customer-ONU auto-link executed.');

            case 'backup_snapshot':
                return $this->runArtisanTask('owner:backup-snapshot', [], 'owner_backup_snapshot', $adminName, 'Owner database snapshot created.');

            case 'prune_sms_logs':
                return $this->runArtisanTask('sms:prune-logs', [], 'sms_prune_logs', $adminName, 'Old SMS logs pruned.');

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
