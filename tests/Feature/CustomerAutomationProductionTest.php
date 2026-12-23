<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\AutomationLog;
use App\Models\TenantAutomationSetting;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Services\Billing\IspCustomerAutomationService;
use App\Services\Network\RadiusService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CustomerAutomationProductionTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_generation_uses_tenant_date_rate_and_cycle_idempotency(): void
    {
        Carbon::setTestNow('2026-11-18 19:30:00 UTC');
        $tenant = Tenant::create([
            'name' => 'Timezone ISP',
            'company_name' => 'Timezone ISP',
            'slug' => 'timezone-automation-isp',
            'timezone' => 'Asia/Dhaka',
            'status' => 'active',
        ]);
        $settings = TenantAutomationSetting::create([
            'tenant_id' => $tenant->id,
            'billing_generation_day' => 3,
        ]);
        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'AUTO1001',
            'name' => 'Automation Customer',
            'username' => 'automation-customer',
            'password' => 'password',
            'phone' => '01700000001',
            'monthly_bill' => 350,
            'due_amount' => 0,
            'expiry_date' => '2026-11-21',
            'status' => 'active',
        ]);

        $this->mock(RadiusService::class)
            ->shouldReceive('syncCustomerSubscriber')
            ->once()
            ->andReturn(['success' => true]);
        $service = app(IspCustomerAutomationService::class);

        $first = $service->generateInvoicesForTenant($tenant, $settings, 'test');
        $second = $service->generateInvoicesForTenant($tenant, $settings, 'test-replay');

        $this->assertSame(1, $first['invoices_generated']);
        $this->assertSame(0, $second['invoices_generated']);
        $this->assertDatabaseCount('tenant_customer_invoices', 1);
        $invoice = TenantCustomerInvoice::sole();
        $this->assertSame('expiry:2026-11-21', $invoice->cycle_key);
        $this->assertSame(350.0, (float) $invoice->amount);
        $this->assertSame(350.0, (float) $customer->fresh()->due_amount);

        Carbon::setTestNow();
    }

    public function test_partial_automation_settlement_does_not_extend_or_reactivate(): void
    {
        Carbon::setTestNow('2026-11-18 12:00:00 Asia/Dhaka');
        $tenant = Tenant::create([
            'name' => 'Settlement ISP',
            'company_name' => 'Settlement ISP',
            'slug' => 'settlement-automation-isp',
            'timezone' => 'Asia/Dhaka',
            'status' => 'active',
        ]);
        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'AUTO2001',
            'name' => 'Partial Automation Customer',
            'username' => 'partial-automation',
            'password' => 'password',
            'phone' => '01700000002',
            'monthly_bill' => 500,
            'due_amount' => 500,
            'expiry_date' => '2026-11-10',
            'status' => 'suspended',
        ]);
        $invoice = TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-AUTO-PARTIAL',
            'billing_month' => '2026-11',
            'cycle_key' => 'expiry:2026-11-10',
            'amount' => 500,
            'total_payable' => 500,
            'due_amount' => 500,
            'due_date' => '2026-11-10',
            'status' => 'overdue',
        ]);

        $result = app(IspCustomerAutomationService::class)
            ->settleAndReactivate($customer, 100, 'cash');

        $this->assertSame('suspended', $result['status']);
        $this->assertSame('2026-11-10', $result['new_expiry_date']);
        $this->assertSame(400.0, (float) $customer->fresh()->due_amount);
        $this->assertSame(400.0, (float) $invoice->fresh()->due_amount);
        $this->assertSame('partially_paid', $invoice->fresh()->status);

        Carbon::setTestNow();
    }

    public function test_dynamic_billing_catches_up_after_configured_minute_once_per_day(): void
    {
        Carbon::setTestNow('2026-12-23 08:25:30 Asia/Dhaka');
        $tenant = Tenant::create([
            'name' => 'Catch-up ISP',
            'company_name' => 'Catch-up ISP',
            'slug' => 'catchup-automation-isp',
            'timezone' => 'Asia/Dhaka',
            'status' => 'active',
        ]);
        $settings = TenantAutomationSetting::create([
            'tenant_id' => $tenant->id,
            'auto_billing_enabled' => true,
            'billing_generation_time' => '08:25',
            'billing_generation_day' => 0,
        ]);
        AutomationLog::create([
            'tenant_id' => $tenant->id,
            'task_name' => 'Expiry Billing Invoice Generator',
            'triggered_by' => 'cron_dynamic',
            'status' => 'warning',
            'created_at' => '2026-12-23 02:00:00', // 08:00 in tenant timezone
        ]);

        $service = app(IspCustomerAutomationService::class);
        $first = $service->runDynamicSchedule($tenant->id);
        $second = $service->runDynamicSchedule($tenant->id);

        $this->assertCount(1, $first);
        $this->assertSame('billing', $first[0]['task']);
        $this->assertSame([], $second);
        $this->assertDatabaseHas('automation_logs', [
            'tenant_id' => $tenant->id,
            'task_name' => 'Monthly Billing Invoice Generator',
            'triggered_by' => 'cron_dynamic',
        ]);

        Carbon::setTestNow();
    }

    public function test_expiry_billing_dispatches_invoice_sms_job_from_notification_template_flow(): void
    {
        Carbon::setTestNow('2026-12-23 21:10:00 Asia/Dhaka');
        config(['billing.expiry_engine.enabled' => true]);
        Queue::fake();

        $tenant = Tenant::create([
            'name' => 'Expiry SMS ISP',
            'company_name' => 'Expiry SMS ISP',
            'slug' => 'expiry-sms-isp',
            'timezone' => 'Asia/Dhaka',
            'status' => 'active',
        ]);
        $settings = TenantAutomationSetting::create([
            'tenant_id' => $tenant->id,
            'auto_billing_enabled' => true,
            'auto_send_bill_sms' => true,
            'billing_generation_time' => '21:10',
            'billing_generation_day' => 0,
        ]);
        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'EXP-SMS-1001',
            'name' => 'Expired SMS Customer',
            'username' => 'expired-sms-customer',
            'password' => 'password',
            'phone' => '01700000003',
            'monthly_bill' => 500,
            'due_amount' => 0,
            'expiry_date' => '2026-12-23',
            'status' => 'expired',
        ]);

        $result = app(IspCustomerAutomationService::class)
            ->generateInvoicesForTenant($tenant, $settings, 'test');

        $this->assertSame(1, $result['invoices_generated']);
        Queue::assertPushed(\App\Jobs\SendNotificationSmsJob::class, function ($job) use ($tenant, $customer): bool {
            return $job->tenantId === $tenant->id
                && $job->customerId === $customer->id
                && $job->eventType === 'invoice_generated';
        });

        Carbon::setTestNow();
    }
}
