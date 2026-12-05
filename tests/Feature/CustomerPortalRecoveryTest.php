<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomerPortalRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_customer_can_reset_once_and_revoke_old_session(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $oldHash = $account->password;
        $oldFingerprint = $account->sessionFingerprint();
        $this->post(route('customer.portal.clean.recovery.send', $tenant), ['email' => $customer->email])->assertRedirect();
        $this->assertSame($oldHash, $account->fresh()->password);
        $url = $this->lastLink();
        $response = $this->get($url)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->post($url, ['password' => 'new-secure-password', 'password_confirmation' => 'new-secure-password'])->assertRedirect(route('customer.portal.clean.login', $tenant));
        $account->refresh();
        $this->assertTrue(Hash::check('new-secure-password', $account->password));
        $this->assertNull($account->remember_token);
        $this->post($url, ['password' => 'another-secure-password', 'password_confirmation' => 'another-secure-password'])->assertForbidden();
        $this->actingAs($account, 'customer')->withSession(['customer_password_fingerprint' => $oldFingerprint]);
        $this->get(route('customer.portal.clean.dashboard', $tenant))->assertRedirect(route('customer.portal.clean.login', $tenant));
        $this->assertGuest('customer');
    }

    public function test_unknown_unverified_changed_and_other_tenant_emails_receive_same_response_without_mail(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $other = Tenant::create(['name' => 'Other', 'company_name' => 'Other', 'slug' => 'other-isp', 'status' => 'active']);
        $this->post(route('customer.portal.clean.recovery.send', $other), ['email' => $customer->email])->assertSessionHas('status', __('If the email is eligible, a password reset link will be sent.'));
        $account->update(['verified_email_fingerprint' => null]);
        $this->post(route('customer.portal.clean.recovery.send', $tenant), ['email' => $customer->email])->assertSessionHas('status', __('If the email is eligible, a password reset link will be sent.'));
        $account->update(['verified_email_fingerprint' => TenantCustomerAccount::emailFingerprint($customer->email)]);
        $customer->update(['email' => 'changed@example.com']);
        $this->post(route('customer.portal.clean.recovery.send', $tenant), ['email' => 'changed@example.com'])->assertSessionHas('status', __('If the email is eligible, a password reset link will be sent.'));
        $this->assertCount(0, Mail::mailer()->getSymfonyTransport()->messages());
    }

    public function test_link_expires_and_is_invalid_after_email_or_account_status_change(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $this->post(route('customer.portal.clean.recovery.send', $tenant), ['email' => $customer->email]);
        $url = $this->lastLink();
        $customer->update(['email' => 'changed@example.com']);
        $this->get($url)->assertForbidden();
        $customer->update(['email' => 'customer@example.com']);
        $this->get($url)->assertForbidden();
        $account->refresh()->update(['verified_at' => now(), 'verified_email_fingerprint' => TenantCustomerAccount::emailFingerprint($customer->email)]);
        $account->update(['status' => 'disabled']);
        $account->update(['status' => 'active']);
        $this->get($url)->assertForbidden();
        $this->post(route('customer.portal.clean.recovery.send', $tenant), ['email' => $customer->email]);
        $freshUrl = $this->lastLink();
        $this->travel(31)->minutes();
        $this->get($freshUrl)->assertForbidden();
    }

    public function test_delivery_failure_is_generic_and_preserves_credentials(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $oldHash = $account->password;
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('transport failed'));
        $this->post(route('customer.portal.clean.recovery.send', $tenant), ['email' => $customer->email])->assertSessionHas('status', __('If the email is eligible, a password reset link will be sent.'));
        $this->assertDatabaseHas('tenant_activity_logs', ['tenant_id' => $tenant->id, 'event_type' => 'CUSTOMER_PORTAL_RECOVERY_DELIVERY_FAILED']);
        $this->assertSame($oldHash, $account->fresh()->password);
    }

    public function test_duplicate_verified_email_does_not_select_an_arbitrary_customer(): void
    {
        [$tenant, $customer] = $this->fixture();
        $otherCustomer = TenantCustomer::create(['tenant_id' => $tenant->id, 'customer_id' => 'CUS-2', 'name' => 'Other', 'username' => 'other', 'password' => 'network-secret', 'phone' => '01800000000', 'email' => $customer->email, 'status' => 'active']);
        TenantCustomerAccount::create(['tenant_id' => $tenant->id, 'customer_id' => $otherCustomer->id, 'login_identifier' => 'CUS-2', 'password' => 'old-password', 'status' => 'active', 'verified_at' => now(), 'verified_email_fingerprint' => TenantCustomerAccount::emailFingerprint($customer->email)]);
        $this->post(route('customer.portal.clean.recovery.send', $tenant), ['email' => $customer->email])->assertSessionHas('status', __('If the email is eligible, a password reset link will be sent.'));
        $this->assertCount(0, Mail::mailer()->getSymfonyTransport()->messages());
    }

    public function test_link_rejects_tampering_and_short_password(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $this->post(route('customer.portal.clean.recovery.send', $tenant), ['email' => $customer->email]);
        $url = $this->lastLink();
        $this->get($url . '&extra=1')->assertForbidden();
        $this->post($url, ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('old-password', $account->fresh()->password));
    }

    public function test_recovery_requests_are_rate_limited(): void
    {
        [$tenant, $customer] = $this->fixture();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('customer.portal.clean.recovery.send', $tenant), ['email' => 'unknown@example.com'])->assertRedirect();
        }
        $this->post(route('customer.portal.clean.recovery.send', $tenant), ['email' => 'unknown@example.com'])->assertStatus(429);
    }

    public function test_recovery_link_uses_configured_host_not_request_host(): void
    {
        [$tenant, $customer] = $this->fixture();
        $this->withServerVariables(['HTTP_HOST' => 'untrusted.example'])
            ->post('/' . $tenant->slug . '/forgot-password', ['email' => $customer->email])->assertRedirect();
        $this->assertStringStartsWith(rtrim(config('app.url'), '/') . '/', $this->lastLink());
    }

    private function lastLink(): string
    {
        $message = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame(1, preg_match('~https?://\S+~', $message->getTextBody(), $matches));
        return $matches[0];
    }

    private function fixture(): array
    {
        $tenant = Tenant::create(['name' => 'ISP', 'company_name' => 'ISP', 'slug' => 'recovery-isp', 'status' => 'active']);
        $customer = TenantCustomer::create(['tenant_id' => $tenant->id, 'customer_id' => 'CUS-1', 'name' => 'Customer', 'username' => 'customer', 'password' => 'network-secret', 'phone' => '01700000000', 'email' => 'customer@example.com', 'status' => 'active']);
        $account = TenantCustomerAccount::create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'login_identifier' => 'CUS-1', 'password' => 'old-password', 'status' => 'active', 'force_password_change' => false, 'verified_at' => now(), 'verified_email_fingerprint' => TenantCustomerAccount::emailFingerprint($customer->email), 'remember_token' => 'old-token']);
        return [$tenant, $customer, $account];
    }
}
