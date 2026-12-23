<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\Billing\IspCustomerAutomationService;
use Illuminate\Console\Command;

class IspSubscriberAutomationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'isp:process-subscribers 
                            {--mode=auto : Running mode: auto (dynamic from UI settings), midnight, reminder, autocut, billing, audit, or all}
                            {--tenant= : Optional specific Tenant ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Master ISP Subscriber Automation Engine (Driven dynamically by admin/settings/automation rules)';

    /**
     * Execute the console command.
     */
    public function handle(IspCustomerAutomationService $service): int
    {
        $mode = $this->option('mode') ?: 'auto';
        $tenantId = $this->option('tenant') ? (int) $this->option('tenant') : null;

        $this->info("🚀 Starting ISP Subscriber Automation Engine (Mode: [{$mode}])...");

        if ($mode === 'auto') {
            $results = $service->runDynamicSchedule($tenantId);
            if (!empty($results)) {
                foreach ($results as $res) {
                    $this->info("✅ " . ($res['summary'] ?? 'Task finished.'));
                }
            } else {
                $this->line("ℹ️ Dynamic Scheduler checked UI settings: No tasks scheduled for current minute.");
            }
        } elseif ($mode === 'midnight' || $mode === 'all') {
            $this->line("⏳ Running Midnight Batch (Invoice Generation & Auto-Cut Expiry Enforcement)...");
            $result = $service->runMidnightBatch($tenantId);
            $this->info("✅ " . $result['summary']);

            if ($mode === 'all') {
                $this->line("🔍 Running FreeRADIUS AAA Integrity Audit...");
                $tenants = $tenantId ? Tenant::where('id', $tenantId)->get() : Tenant::all();
                foreach ($tenants as $t) {
                    $auditRes = $service->auditFreeRadiusIntegrity($t);
                    $this->info("✅ [Tenant: {$t->name}] " . $auditRes['summary']);
                }
            }
        } elseif ($mode === 'reminder') {
            $this->line("⏳ Running Daytime Reminders Batch (SMS Dispatcher)...");
            $result = $service->runDaytimeReminders($tenantId);
            $this->info("✅ " . $result['summary']);
        } elseif ($mode === 'billing') {
            $this->line('Running Customer Billing Invoice Generation...');
            $tenants = $tenantId ? Tenant::where('id', $tenantId)->get() : Tenant::all();
            foreach ($tenants as $tenant) {
                $settings = \App\Models\TenantAutomationSetting::firstOrCreate(['tenant_id' => $tenant->id]);
                $result = $service->generateInvoicesForTenant($tenant, $settings, 'manual_command');
                $this->info("[Tenant: {$tenant->name}] " . $result['summary']);
            }
        } elseif ($mode === 'autocut') {
            $this->line('Running Auto-Cut Batch (Line Disconnection)...');
            $tenants = $tenantId ? Tenant::where('id', $tenantId)->get() : Tenant::all();
            foreach ($tenants as $tenant) {
                $settings = \App\Models\TenantAutomationSetting::firstOrCreate(['tenant_id' => $tenant->id]);
                $result = $service->enforceAutoCutForTenant($tenant, $settings, 'manual_command');
                $this->info("[Tenant: {$tenant->name}] " . $result['summary']);
            }
        } elseif ($mode === 'audit' || $mode === 'radius-audit') {
            $this->line("🔍 Running FreeRADIUS AAA Integrity Audit & Self-Healing...");
            $tenants = $tenantId ? Tenant::where('id', $tenantId)->get() : Tenant::all();
            foreach ($tenants as $t) {
                $result = $service->auditFreeRadiusIntegrity($t);
                $this->info("✅ [Tenant: {$t->name}] " . $result['summary']);
            }
        }

        $this->info("🎉 ISP Subscriber Automation finished successfully.");

        return Command::SUCCESS;
    }
}
