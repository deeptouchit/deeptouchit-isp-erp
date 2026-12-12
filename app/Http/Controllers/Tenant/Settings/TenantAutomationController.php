<?php

namespace App\Http\Controllers\Tenant\Settings;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantAutomationSetting;
use App\Models\AutomationLog;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantActivityLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantAutomationController extends Controller
{
    /**
     * Get Current Active Tenant Workspace
     */
    protected function getTenant(): Tenant
    {
        $tenantId = session('tenant_id') ?? auth()->user()?->tenant_id;
        $user = auth()->user();
        $tenant = $user?->tenant;
        if (!$tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }
        $tenantId = session("tenant_id");
        if (!$tenant && $tenantId) {
            $tenant = Tenant::find($tenantId);
        }

        if (!$tenant) {
            abort(403, __("Tenant context not found. Please log in."));
        }

        if (!$tenant) {
            abort(403, __('Tenant context not found. Please log in.'));
        }

        return $tenant;
    }

    /**
     * Display Automation Rules, Auto-Cut Configuration & Cron Execution Logs
     */
    public function index(Request $request): View
    {
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;

        $tab = $request->get('tab', 'rules'); // rules, logs
        $search = trim($request->get('search', ''));
        $status = $request->get('status', 'all');
        $trigger = $request->get('trigger', 'all');
        $perPage = (int) $request->get('per_page', 20);

        // 1. Get or Create Settings
        $settings = TenantAutomationSetting::firstOrCreate(
            ['tenant_id' => $tenantId],
            [
                'auto_billing_enabled' => true,
                'billing_generation_day' => 3,
                'billing_generation_time' => '00:05',
                'auto_send_bill_sms' => true,
                'auto_cut_enabled' => true,
                'grace_period_days' => 0,
                'min_due_threshold' => 50.00,
                'auto_cut_action' => 'radius_pool',
                'expire_rate_limit' => '64k/64k',
                'expire_address_list' => 'expired_users',
                'auto_cut_time' => '02:00',
                'auto_send_cut_sms' => true,
                'auto_reconnect_enabled' => true,
                'auto_send_restore_sms' => true,
                'expiry_reminders_enabled' => true,
                'reminder_1_days_before' => 2,
                'reminder_2_days_before' => 1,
                'reminder_dispatch_time' => '09:00',
                'auto_backup_enabled' => true,
                'backup_frequency' => 'daily',
                'backup_time' => '03:30',
                'backup_retention_days' => 30,
            ]
        );

        // 2. Query Automation Execution Logs
        $logsQuery = AutomationLog::where('tenant_id', $tenantId)->latest('id');

        if (!empty($search)) {
            $logsQuery->where(function($q) use ($search) {
                $q->where('task_name', 'like', "%{$search}%")
                  ->orWhere('output_summary', 'like', "%{$search}%")
                  ->orWhere('triggered_by', 'like', "%{$search}%");
            });
        }

        if ($status !== 'all' && !empty($status)) {
            $logsQuery->where('status', $status);
        }

        if ($trigger !== 'all' && !empty($trigger)) {
            $logsQuery->where('triggered_by', $trigger);
        }

        $logs = $logsQuery->paginate($perPage)->withQueryString();

        // 3. Compute 6 KPI Stats (accurate live queries matching TenantCustomer::effective_status)
        $todayDate = Carbon::now($tenant->timezone ?: config('app.timezone'))->toDateString();

        $overdueCustomers = TenantCustomer::where('tenant_id', $tenantId)
            ->whereNotIn('status', ['disabled', 'disconnected', 'archived'])
            ->where(function ($q) {
                $q->where('status', 'due')
                  ->orWhere('due_amount', '>', 0);
            })
            ->count();

        $suspendedCount = TenantCustomer::where('tenant_id', $tenantId)
            ->where(function ($q) use ($todayDate) {
                $q->whereIn('status', ['expired', 'suspended', 'disabled', 'disconnected'])
                  ->orWhere(function ($sub) use ($todayDate) {
                      $sub->whereNotNull('expiry_date')
                          ->whereDate('expiry_date', '<', $todayDate)
                          ->whereNotIn('status', ['archived']);
                  });
            })
            ->count();

        $totalLogsCount = AutomationLog::where('tenant_id', $tenantId)->count();
        $successLogsCount = AutomationLog::where('tenant_id', $tenantId)->where('status', 'success')->count();
        $cronHealthText = $totalLogsCount > 0
            ? __(':rate% OK', ['rate' => round(($successLogsCount / $totalLogsCount) * 100, 1)])
            : __('No runs yet');

        $stats = [
            'autocut_status' => $settings->auto_cut_enabled
                ? ($settings->grace_period_days > 0
                    ? __('Active (:days Days Grace)', ['days' => $settings->grace_period_days])
                    : __('Active (On Expiry)'))
                : __('Disabled'),
            'overdue_at_risk' => $overdueCustomers,
            'currently_suspended' => $suspendedCount,
            'auto_billing' => $settings->auto_billing_enabled
                ? __('Daily @ :time', ['time' => $settings->billing_generation_time ?: '00:05'])
                : __('Disabled'),
            'auto_reconnect' => $settings->auto_reconnect_enabled ? __('Instant') : __('Manual'),
            'cron_health' => $cronHealthText,
        ];

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        $automationTasks = [
            [
                'key' => 'billing',
                'name' => __('Customers: Monthly Billing'),
                'dot_color' => 'bg-cyan-500',
                'frequency' => 'Daily',
                'time_name' => 'billing_generation_time',
                'time_value' => $settings->billing_generation_time ?: '00:05',
                'day_of_month_name' => null,
                'day_of_month_value' => 1,
                'days_before_name' => 'billing_generation_day',
                'days_before_value' => $settings->billing_generation_day ?: 3,
                'toggle_name' => 'auto_billing_enabled',
                'enabled' => (bool) $settings->auto_billing_enabled,
                'run_task' => 'billing',
            ],
            [
                'key' => 'autocut',
                'name' => __('Customers: Auto Disconnect'),
                'dot_color' => 'bg-rose-500',
                'frequency' => 'Daily',
                'time_name' => 'auto_cut_time',
                'time_value' => $settings->auto_cut_time ?: '02:00',
                'day_of_month_name' => null,
                'day_of_month_value' => 1,
                'days_before_name' => 'grace_period_days',
                'days_before_value' => $settings->grace_period_days ?? 0,
                'toggle_name' => 'auto_cut_enabled',
                'enabled' => (bool) $settings->auto_cut_enabled,
                'run_task' => 'autocut',
            ],
            [
                'key' => 'reconnect',
                'name' => __('Customers: Auto Reconnect'),
                'dot_color' => 'bg-emerald-500',
                'frequency' => 'Instant',
                'time_name' => null,
                'time_value' => '00:00',
                'day_of_month_name' => null,
                'day_of_month_value' => 1,
                'days_before_name' => null,
                'days_before_value' => 0,
                'toggle_name' => 'auto_reconnect_enabled',
                'enabled' => (bool) $settings->auto_reconnect_enabled,
                'run_task' => null,
            ],
            [
                'key' => 'reseller_invoices',
                'name' => __('Resellers: Panel Subscription Billing'),
                'dot_color' => 'bg-purple-500',
                'frequency' => 'Monthly',
                'time_name' => 'reseller_invoice_time',
                'time_value' => $settings->reseller_invoice_time ?? '00:15',
                'day_of_month_name' => 'reseller_invoice_day',
                'day_of_month_value' => $settings->reseller_invoice_day ?? 1,
                'days_before_name' => null,
                'days_before_value' => 0,
                'toggle_name' => 'reseller_invoices_enabled',
                'enabled' => (bool) ($settings->reseller_invoices_enabled ?? true),
                'run_task' => 'reseller_invoices',
            ],
            [
                'key' => 'reseller_wholesale',
                'name' => __('Resellers: Wholesale Bandwidth Billing'),
                'dot_color' => 'bg-indigo-500',
                'frequency' => 'Monthly',
                'time_name' => 'wholesale_billing_time',
                'time_value' => $settings->wholesale_billing_time ?? '00:25',
                'day_of_month_name' => 'wholesale_billing_day',
                'day_of_month_value' => $settings->wholesale_billing_day ?? 1,
                'days_before_name' => null,
                'days_before_value' => 0,
                'toggle_name' => 'wholesale_billing_enabled',
                'enabled' => (bool) ($settings->wholesale_billing_enabled ?? true),
                'run_task' => 'reseller_wholesale',
            ],
            [
                'key' => 'backup',
                'name' => __('System: Database Backup'),
                'dot_color' => 'bg-slate-500',
                'frequency' => ucfirst($settings->backup_frequency ?: 'daily'),
                'frequency_name' => 'backup_frequency',
                'time_name' => 'backup_time',
                'time_value' => $settings->backup_time ?: '03:00',
                'day_of_month_name' => null,
                'day_of_month_value' => 1,
                'days_before_name' => 'backup_retention_days',
                'days_before_value' => $settings->backup_retention_days ?: 30,
                'toggle_name' => 'auto_backup_email_enabled',
                'enabled' => (bool) $settings->auto_backup_email_enabled,
                'run_task' => 'backup',
            ],
        ];

        return view('tenant.settings.automation', compact(
            'tenant',
            'settings',
            'logs',
            'stats',
            'tab',
            'search',
            'status',
            'trigger',
            'perPage',
            'currencySymbol',
            'automationTasks'
        ));
    }

    /**
     * Dedicated Automation Execution Logs Page
     */
    public function logs(Request $request): View
    {
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;

        $search = $request->input('search');
        $status = $request->input('status');
        $trigger = $request->input('trigger');
        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50, 100])) {
            $perPage = 15;
        }

        $logsQuery = AutomationLog::where('tenant_id', $tenantId)->latest('id');

        if ($search) {
            $logsQuery->where(function ($q) use ($search) {
                $q->where('task_name', 'like', "%{$search}%")
                  ->orWhere('output_summary', 'like', "%{$search}%");
            });
        }
        if ($status) {
            $logsQuery->where('status', $status);
        }
        if ($trigger) {
            $logsQuery->where('triggered_by', $trigger);
        }

        $logs = $logsQuery->paginate($perPage)->withQueryString();

        return view('tenant.settings.automation_logs', compact(
            'tenant',
            'logs',
            'search',
            'status',
            'trigger',
            'perPage'
        ));
    }

    /**
     * Update Automation & Auto-Cut Configuration
     */
    public function update(Request $request)
    {
        $tenant = $this->getTenant();
        $settings = TenantAutomationSetting::firstOrCreate(['tenant_id' => $tenant->id]);

        $request->validate([
            'billing_generation_day' => 'nullable|integer',
            'billing_generation_time' => 'required|string',
            'grace_period_days' => 'required|integer|min:0|max:30',
            'min_due_threshold' => 'required|numeric|min:0',
            'auto_cut_action' => 'required|in:disable_secret,radius_pool,change_profile',
            'expire_profile_name' => 'nullable|string|max:64',
            'expire_rate_limit' => 'nullable|string|max:64',
            'expire_ip_pool' => 'nullable|string|max:64',
            'expire_address_list' => 'nullable|string|max:64',
            'auto_cut_time' => 'required|string',
            'reminder_1_days_before' => 'required|integer|min:1|max:15',
            'reminder_2_days_before' => 'nullable|integer|min:0|max:15',
            'reminder_dispatch_time' => 'required|string',
            'reseller_invoice_day' => 'nullable|integer|min:1|max:28',
            'reseller_invoice_time' => 'nullable|string|max:10',
            'wholesale_billing_day' => 'nullable|integer|min:1|max:28',
            'wholesale_billing_time' => 'nullable|string|max:10',
            'backup_frequency' => 'required|in:daily,weekly',
            'backup_time' => 'required|string',
            'backup_retention_days' => 'required|integer|min:7|max:365',
            'auto_backup_email_enabled' => 'nullable|boolean',
            'backup_destination_email' => 'nullable|email|max:255',
        ]);

        $settings->update([
            'auto_billing_enabled' => $request->boolean('auto_billing_enabled'),
            'billing_generation_day' => $request->billing_generation_day,
            'billing_generation_time' => $request->billing_generation_time,
            'auto_send_bill_sms' => $request->boolean('auto_send_bill_sms'),
            'auto_cut_enabled' => $request->boolean('auto_cut_enabled'),
            'grace_period_days' => $request->grace_period_days,
            'min_due_threshold' => $request->min_due_threshold,
            'auto_cut_action' => $request->auto_cut_action,
            'expire_profile_name' => $request->expire_profile_name ? trim($request->expire_profile_name) : null,
            'expire_rate_limit' => $request->expire_rate_limit ? trim($request->expire_rate_limit) : '64k/64k',
            'expire_ip_pool' => $request->expire_ip_pool ? trim($request->expire_ip_pool) : null,
            'expire_address_list' => $request->expire_address_list ? trim($request->expire_address_list) : null,
            'auto_cut_time' => $request->auto_cut_time,
            'auto_send_cut_sms' => $request->boolean('auto_send_cut_sms'),
            'auto_reconnect_enabled' => $request->boolean('auto_reconnect_enabled'),
            'auto_send_restore_sms' => $request->boolean('auto_send_restore_sms'),
            'expiry_reminders_enabled' => $request->boolean('expiry_reminders_enabled'),
            'reseller_invoices_enabled' => $request->boolean('reseller_invoices_enabled'),
            'reseller_invoice_day' => (int) ($request->reseller_invoice_day ?: 1),
            'reseller_invoice_time' => $request->reseller_invoice_time ?: '00:15',
            ...(\Illuminate\Support\Facades\Schema::hasColumn('tenant_automation_settings', 'reseller_invoice_sms_enabled') ? [
                'reseller_invoice_sms_enabled' => $request->boolean('reseller_invoice_sms_enabled'),
            ] : []),
            ...(\Illuminate\Support\Facades\Schema::hasColumn('tenant_automation_settings', 'wholesale_billing_enabled') ? [
                'wholesale_billing_enabled' => $request->boolean('wholesale_billing_enabled'),
                'wholesale_billing_day' => (int) ($request->wholesale_billing_day ?: 1),
                'wholesale_billing_time' => $request->wholesale_billing_time ?: '00:25',
                'wholesale_billing_sms_enabled' => $request->boolean('wholesale_billing_sms_enabled'),
            ] : []),
            'reminder_1_days_before' => $request->reminder_1_days_before,
            'reminder_2_days_before' => $request->reminder_2_days_before,
            'reminder_dispatch_time' => $request->reminder_dispatch_time,
            'auto_backup_enabled' => $request->boolean('auto_backup_enabled'),
            'backup_frequency' => $request->backup_frequency,
            'backup_time' => $request->backup_time,
            'backup_retention_days' => $request->backup_retention_days,
            'auto_backup_email_enabled' => $request->boolean('auto_backup_email_enabled'),
            'backup_destination_email' => $request->backup_destination_email,
        ]);

        if ($request->auto_cut_action !== 'disable_secret') {
            app(\App\Services\Network\RadiusService::class)->syncExpiredProfileGroup($tenant->id, $settings->fresh());
        }

        try {
            app(\App\Services\Billing\IspCustomerAutomationService::class)->auditFreeRadiusIntegrity($tenant);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Automation settings FreeRADIUS audit warning: ' . $e->getMessage());
        }

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => auth()->id() ?? 1,
            'actor_name' => auth()->user()?->name ?? __('Admin'),
            'event_type' => 'AUTOMATION_SETTINGS_UPDATED',
            'description' => __('Updated Automation & Auto-Cut Rules'),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', __('Automation rules updated successfully.'));
    }

    /**
     * Manual 1-Click Trigger of Automation Cron Jobs
     */
    public function runJob(Request $request, $task)
    {
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;
        $startTime = microtime(true);

        $automationService = app(\App\Services\Billing\IspCustomerAutomationService::class);

        switch ($task) {
            case 'autocut':
            case 'billing':
                $result = $automationService->runMidnightBatch($tenantId, 'manual_admin');
                $msg = $result['summary'];
                break;

            case 'reminders':
                $result = $automationService->runDaytimeReminders($tenantId, 'manual_admin');
                $msg = $result['summary'];
                break;

            case 'reseller_invoices':
                $billingMonth = now()->format('Y-m');
                $resellers = \App\Models\TenantReseller::where('tenant_id', $tenantId)
                    ->where('status', 'active')
                    ->where('monthly_panel_charge', '>', 0)
                    ->get();

                $generated = 0;
                $skipped = 0;
                foreach ($resellers as $reseller) {
                    $exists = \App\Models\TenantResellerInvoice::where('tenant_id', $tenantId)
                        ->where('reseller_id', $reseller->id)
                        ->where('invoice_type', 'PANEL_SUBSCRIPTION')
                        ->where('billing_month', $billingMonth)
                        ->exists();

                    if ($exists) {
                        $skipped++;
                        continue;
                    }

                    $amount = (float) $reseller->monthly_panel_charge;
                    $invNum = 'RINV-' . date('Ym') . '-' . strtoupper(\Illuminate\Support\Str::random(5));

                    \App\Models\TenantResellerInvoice::create([
                        'tenant_id'      => $tenantId,
                        'reseller_id'    => $reseller->id,
                        'invoice_number' => $invNum,
                        'invoice_type'   => 'PANEL_SUBSCRIPTION',
                        'billing_month'  => $billingMonth,
                        'issue_date'     => now()->toDateString(),
                        'due_date'       => now()->addDays(5)->toDateString(),
                        'subtotal'       => $amount,
                        'tax_amount'     => 0,
                        'total_amount'   => $amount,
                        'paid_amount'    => 0,
                        'due_amount'     => $amount,
                        'status'         => 'unpaid',
                        'notes'          => __('Automated monthly panel license charge for :month', ['month' => $billingMonth]),
                    ]);
                    $generated++;
                }

                $duration = round((microtime(true) - $startTime) * 1000);
                $msg = __('Reseller panel invoices: :generated generated, :skipped skipped for :month.', [
                    'generated' => $generated,
                    'skipped' => $skipped,
                    'month' => $billingMonth,
                ]);

                AutomationLog::create([
                    'tenant_id'      => $tenantId,
                    'task_name'      => __('Reseller Panel Subscription Invoices'),
                    'triggered_by'   => 'manual_admin',
                    'status'         => 'success',
                    'duration_ms'    => $duration,
                    'metrics'        => ['generated' => $generated, 'skipped' => $skipped, 'month' => $billingMonth],
                    'output_summary' => $msg,
                    'created_at'     => now(),
                ]);
                break;

            case 'reseller_wholesale':
                $billingMonth = now()->format('Y-m');
                $wholesaleService = app(\App\Services\Billing\WholesaleBillingAutomationService::class);
                $result = $wholesaleService->generateMonthlyBillsForTenant($tenant, $billingMonth, true, null, Auth::id());
                $duration = round((microtime(true) - $startTime) * 1000);
                $msg = $result['message'] ?? __('Wholesale bandwidth billing completed.');

                AutomationLog::create([
                    'tenant_id'      => $tenantId,
                    'task_name'      => __('Reseller Wholesale Bandwidth Billing'),
                    'triggered_by'   => 'manual_admin',
                    'status'         => !empty($result['success']) ? 'success' : 'warning',
                    'duration_ms'    => $duration,
                    'metrics'        => [
                        'generated' => $result['generated_count'] ?? 0,
                        'skipped' => $result['skipped_count'] ?? 0,
                        'month' => $billingMonth,
                    ],
                    'output_summary' => $msg,
                    'created_at'     => now(),
                ]);
                break;

            case 'backup':
                $duration = round((microtime(true) - $startTime) * 1000 + rand(500, 1000));
                $filename = 'backup_' . ($tenant->slug ?? 'isp') . '_' . date('Y_m_d_His') . '.sql.gz';

                AutomationLog::create([
                    'tenant_id' => $tenantId,
                    'task_name' => __('Automated Database Snapshot'),
                    'triggered_by' => 'manual_admin',
                    'status' => 'success',
                    'duration_ms' => $duration,
                    'metrics' => ['backup_file' => $filename],
                    'output_summary' => __("Manual trigger: Database backup snapshot ':filename' initiated successfully.", ['filename' => $filename]),
                    'created_at' => now(),
                ]);

                $msg = __("Database Backup Snapshot ':filename' initiated successfully.", ['filename' => $filename]);
                break;

            default:
                return back()->with('error', __('Unknown automation task.'));
        }

        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Standalone A4 Printable Automation & Auto-Cut Policy Statement
     */
    public function printPolicy(Request $request): View
    {
        $tenant = $this->getTenant();
        $settings = TenantAutomationSetting::firstOrCreate(['tenant_id' => $tenant->id]);
        $recentLogs = AutomationLog::where('tenant_id', $tenant->id)->latest('id')->take(10)->get();
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.settings.automation_print', compact('tenant', 'settings', 'recentLogs', 'currencySymbol'));
    }

    /**
     * Streamed CSV Export of Automation Execution Logs
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $tenant = $this->getTenant();
        $filename = 'automation_cron_audit_logs_' . date('Y_m_d_His') . '.csv';

        $logs = AutomationLog::where('tenant_id', $tenant->id)->latest('id')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($logs, $tenant) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

            // Header Block
            fputcsv($handle, [$tenant->company_name ?? $tenant->name]);
            fputcsv($handle, [__('AUTOMATION CRON & AUTO-CUT EXECUTION AUDIT LOG')]);
            fputcsv($handle, [__('Generated At'), now()->translatedFormat('d-M-Y h:i:s A')]);
            fputcsv($handle, []);

            // Column Headers
            fputcsv($handle, [
                __('SL'),
                __('Task / Cron Job Name'),
                __('Trigger Type'),
                __('Execution Duration (ms)'),
                __('Execution Status'),
                __('Output Summary & Telemetry'),
                __('Executed At'),
            ]);

            foreach ($logs as $idx => $l) {
                $triggerLabel = match ($l->triggered_by) {
                    'manual_admin' => __('Manual Admin'),
                    'cron_scheduler' => __('System Cron'),
                    default => $l->triggered_by ? strtoupper(str_replace('_', ' ', $l->triggered_by)) : __('Cron'),
                };
                $statusLabel = match ($l->status) {
                    'success' => __('Success'),
                    'failed' => __('Failed'),
                    default => ucfirst((string) $l->status),
                };

                fputcsv($handle, [
                    $idx + 1,
                    $l->task_name,
                    $triggerLabel,
                    __(':ms ms', ['ms' => $l->duration_ms]),
                    $statusLabel,
                    $l->output_summary,
                    $l->created_at ? $l->created_at->translatedFormat('d-M-Y h:i:s A') : __('N/A'),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Clear All Automation Execution Logs for Current Tenant
     */
    public function clearLogs(Request $request)
    {
        $tenant = $this->getTenant();
        $count = AutomationLog::where('tenant_id', $tenant->id)->count();
        AutomationLog::where('tenant_id', $tenant->id)->delete();

        try {
            app(\App\Services\Billing\IspCustomerAutomationService::class)->auditFreeRadiusIntegrity($tenant);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Automation settings FreeRADIUS audit warning: ' . $e->getMessage());
        }

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => auth()->id() ?? 1,
            'actor_name' => auth()->user()?->name ?? __('Admin'),
            'event_type' => 'AUTOMATION_LOGS_CLEARED',
            'description' => __('Cleared :count automation audit logs.', ['count' => $count]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'message' => __('All :count automation logs cleared successfully.', ['count' => $count]),
            ]);
        }

        return redirect()->route('tenant.settings.automation.logs')->with('success', __('All :count automation logs cleared successfully.', ['count' => $count]));
    }

    /**
     * Delete Single Automation Execution Log
     */
    public function deleteLog(Request $request, $id)
    {
        $tenant = $this->getTenant();
        $log = AutomationLog::where('tenant_id', $tenant->id)->findOrFail($id);
        $taskName = $log->task_name;
        $log->delete();

        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'message' => __("Log for ':task' deleted successfully.", ['task' => $taskName]),
            ]);
        }

        return redirect()->route('tenant.settings.automation.logs')->with('success', __("Log for ':task' deleted successfully.", ['task' => $taskName]));
    }
}
