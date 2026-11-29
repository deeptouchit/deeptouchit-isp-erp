<?php

namespace Tests\Feature;

use App\Models\SaasPlan;
use App\Models\Tenant;
use App\Services\Billing\RenewalService;
use App\Services\Sms\TenantSmsQuota;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TenantSmsQuotaTest extends TestCase
{
    use RefreshDatabase;

    public function test_quota_is_enforced_and_resets_when_the_renewed_cycle_starts(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 15)->startOfDay());
        Http::preventStrayRequests();
        $plan = SaasPlan::create(['code' => 'Q1', 'slug' => 'quota-plan', 'name' => 'Quota', 'customer_limit' => 100, 'monthly_price' => 100]);
        $tenant = Tenant::create(['name' => 'Quota ISP', 'company_name' => 'Quota ISP', 'slug' => 'quota-isp', 'status' => 'active', 'saas_plan_id' => $plan->id]);
        $subscription = $tenant->subscriptions()->create([
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'current_period_start' => '2026-11-01',
            'current_period_end' => '2026-11-30',
        ]);
        $quota = app(TenantSmsQuota::class);

        $this->assertSame('blocked', SmsService::send('01712345678', 'Test', 'greenweb', $tenant->id)['status']);
        $tenant->update(['platform_sms_enabled' => true]);
        $this->assertNull($quota->reserve($tenant->id, -1));
        $this->assertSame('2026-11-01', $quota->reserve($tenant->id, 249));
        $this->assertSame('blocked', SmsService::send(['01712345678', '01812345678'], str_repeat('a', 161), 'greenweb', $tenant->id)['status']);
        Http::assertNothingSent();

        app(RenewalService::class)->renewSubscription($subscription);
        $this->assertSame('2026-11-01', $quota->reserve($tenant->id, 1));
        $this->assertNull($quota->reserve($tenant->id, 1));
        $quota->release($tenant->id, '2026-11-01', 1);
        $this->assertSame(1, $quota->snapshot($tenant->fresh())['remaining']);

        $this->travelTo(now()->setDate(2026, 12, 1));
        $this->assertSame(250, $quota->snapshot($tenant->fresh())['remaining']);
        $this->assertSame('2026-12-01', $quota->reserve($tenant->id, 250));
        $this->travelTo(now()->setDate(2027, 1, 1));
        $this->assertNull($quota->reserve($tenant->id, 1));
    }
}
