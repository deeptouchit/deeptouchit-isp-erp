<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use App\Services\CustomerPortal\CustomerPortalAuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomerPortalAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_password_change_events_never_store_credentials_or_identifiers(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $this->post(route('customer.portal.clean.login.submit', $tenant), ['login_identifier' => $customer->email, 'password' => 'incorrect-secret'])->assertSessionHasErrors('login_identifier');
        $this->post(route('customer.portal.clean.login.submit', $tenant), ['login_identifier' => $customer->email, 'password' => 'original-secret'])->assertRedirect(route('customer.portal.clean.dashboard', $tenant));
        $this->post(route('customer.portal.clean.password.update', $tenant), ['current_password' => 'original-secret', 'password' => 'replacement-secret', 'password_confirmation' => 'replacement-secret'])->assertRedirect();
        $this->post(route('customer.portal.logout', $tenant))->assertRedirect();
        foreach (['CUSTOMER_PORTAL_LOGIN_FAILED', 'CUSTOMER_PORTAL_LOGIN_SUCCEEDED', 'CUSTOMER_PORTAL_PASSWORD_CHANGED', 'CUSTOMER_PORTAL_LOGOUT'] as $event) {
            $this->assertDatabaseHas('tenant_activity_logs', ['tenant_id' => $tenant->id, 'event_type' => $event]);
        }
        $auditData = TenantActivityLog::where('tenant_id', $tenant->id)->get()->toJson();
        foreach (['incorrect-secret', 'original-secret', 'replacement-secret', $customer->email, $account->password] as $secret) {
            $this->assertStringNotContainsString($secret, $auditData);
        }
    }

    public function test_recovery_events_are_redacted_and_successful_reset_is_audited(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $this->post(route('customer.portal.clean.recovery.send', $tenant), ['email' => $customer->email])->assertRedirect();
        $message = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        preg_match('~https?://\S+~', $message->getTextBody(), $matches);
        $this->post($matches[0], ['password' => 'replacement-secret', 'password_confirmation' => 'replacement-secret'])->assertRedirect();
        $this->assertDatabaseHas('tenant_activity_logs', ['tenant_id' => $tenant->id, 'event_type' => 'CUSTOMER_PORTAL_RECOVERY_REQUESTED']);
        $this->assertDatabaseHas('tenant_activity_logs', ['tenant_id' => $tenant->id, 'event_type' => 'CUSTOMER_PORTAL_PASSWORD_RESET']);
        $data = TenantActivityLog::where('tenant_id', $tenant->id)->get()->toJson();
        $this->assertStringNotContainsString($customer->email, $data);
        $this->assertStringNotContainsString('replacement-secret', $data);
        $this->assertStringNotContainsString(parse_url($matches[0], PHP_URL_QUERY), $data);
    }

    public function test_password_change_rolls_back_if_audit_fails(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $this->actingAs($account, 'customer')->withSession(['customer_password_fingerprint' => $account->sessionFingerprint()]);
        $this->mock(CustomerPortalAuditService::class)->shouldReceive('record')->once()->andThrow(new \RuntimeException('audit unavailable'));
        $this->post(route('customer.portal.clean.password.update', $tenant), ['current_password' => 'original-secret', 'password' => 'replacement-secret', 'password_confirmation' => 'replacement-secret'])->assertStatus(500);
        $this->assertTrue(Hash::check('original-secret', $account->fresh()->password));
    }

    private function fixture(): array
    {
        $tenant = Tenant::create(['name' => 'ISP', 'company_name' => 'ISP', 'slug' => 'audit-isp', 'status' => 'active']);
        $customer = TenantCustomer::create(['tenant_id' => $tenant->id, 'customer_id' => 'CUS-1', 'name' => 'Customer', 'username' => 'customer', 'password' => 'network-secret', 'phone' => '01700000000', 'email' => 'private@example.com', 'status' => 'active']);
        $account = TenantCustomerAccount::create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'login_identifier' => 'CUS-1', 'password' => 'original-secret', 'status' => 'active', 'force_password_change' => false, 'verified_at' => now(), 'verified_email_fingerprint' => TenantCustomerAccount::emailFingerprint($customer->email)]);
        return [$tenant, $customer, $account];
    }
}
