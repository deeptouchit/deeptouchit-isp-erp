<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use App\Services\CustomerPortal\CustomerPortalInvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CustomerPortalInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_invitation_is_single_use_and_bound_to_tenant_and_email(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $service = app(CustomerPortalInvitationService::class);
        $service->send($tenant, $customer);
        $this->assertDatabaseHas('tenant_activity_logs', ['tenant_id' => $tenant->id, 'event_type' => 'CUSTOMER_PORTAL_INVITATION_SENT']);
        $account->refresh();
        $this->assertSame('pending', $account->status);
        $message = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame($customer->email, $message->getTo()[0]->getAddress());
        $this->assertSame(1, preg_match('~https?://\S+~', $message->getTextBody(), $matches));
        $url = $matches[0];
        $this->get($url)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
        $this->post($url, ['password' => 'a-secure-password', 'password_confirmation' => 'a-secure-password'])->assertRedirect(route('customer.portal.clean.login', $tenant));
        $account->refresh();
        $this->assertSame('active', $account->status);
        $this->assertTrue(Hash::check('a-secure-password', $account->password));
        $this->assertNotNull($account->verified_at);
        $this->assertDatabaseHas('tenant_activity_logs', ['tenant_id' => $tenant->id, 'event_type' => 'CUSTOMER_PORTAL_ACTIVATED']);
        $this->assertTrue($account->hasVerifiedRecoveryEmail($customer->email));
        $this->post($url, ['password' => 'another-secure-password', 'password_confirmation' => 'another-secure-password'])->assertForbidden();
        $this->get(str_replace($tenant->slug, 'wrong-tenant', $url))->assertNotFound();
    }

    public function test_resending_revokes_the_previous_link(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $service = app(CustomerPortalInvitationService::class);
        $service->send($tenant, $customer);
        $account->refresh();
        $url = URL::temporarySignedRoute('customer.portal.clean.activation.show', now()->addMinutes(30), ['tenant' => $tenant->slug, 'account' => $account->id, 'version' => $service->version($account, $customer->email)]);
        $service->send($tenant, $customer);
        $this->get($url)->assertForbidden();
    }

    public function test_password_reset_invalidates_an_existing_customer_session(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $fingerprint = $account->sessionFingerprint();
        $this->actingAs($account, 'customer')->withSession(['customer_password_fingerprint' => $fingerprint]);
        $service = app(CustomerPortalInvitationService::class);
        $service->send($tenant, $customer);
        $account->refresh();
        $url = URL::temporarySignedRoute('customer.portal.clean.activation.show', now()->addMinutes(30), ['tenant' => $tenant->slug, 'account' => $account->id, 'version' => $service->version($account, $customer->email)]);
        $this->post($url, ['password' => 'a-secure-password', 'password_confirmation' => 'a-secure-password'])->assertRedirect();
        $account->refresh();
        $this->get(route('customer.portal.clean.dashboard', $tenant))->assertRedirect(route('customer.portal.clean.login', $tenant));
        $this->assertGuest('customer');
    }

    public function test_expired_and_changed_email_links_cannot_activate(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $service = app(CustomerPortalInvitationService::class);
        $service->send($tenant, $customer);
        $account->refresh();
        $params = ['tenant' => $tenant->slug, 'account' => $account->id, 'version' => $service->version($account, $customer->email)];
        $expired = URL::temporarySignedRoute('customer.portal.clean.activation.show', now()->subMinute(), $params);
        $this->get($expired)->assertForbidden();
        $url = URL::temporarySignedRoute('customer.portal.clean.activation.show', now()->addMinutes(30), $params);
        $customer->update(['email' => 'changed@example.com']);
        $this->get($url)->assertForbidden();
    }

    public function test_failed_delivery_rolls_back_existing_credentials(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $original = $account->password;
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('transport failed'));
        try {
            app(CustomerPortalInvitationService::class)->send($tenant, $customer);
            $this->fail('Delivery failure should be reported.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('transport failed', $exception->getMessage());
        }
        $account->refresh();
        $this->assertSame('active', $account->status);
        $this->assertSame($original, $account->password);
    }

    public function test_missing_email_cannot_start_invitation(): void
    {
        [$tenant, $customer] = $this->fixture();
        $customer->update(['email' => null]);
        $this->expectException(ValidationException::class);
        app(CustomerPortalInvitationService::class)->send($tenant, $customer);
    }

    private function fixture(): array
    {
        $tenant = Tenant::create(['name' => 'ISP', 'company_name' => 'ISP', 'slug' => 'invite-isp', 'status' => 'active']);
        $customer = TenantCustomer::create(['tenant_id' => $tenant->id, 'customer_id' => 'CUS-1', 'name' => 'Customer', 'username' => 'customer', 'password' => 'network-password', 'phone' => '01700000000', 'email' => 'customer@example.com', 'status' => 'active']);
        $account = TenantCustomerAccount::create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'login_identifier' => 'CUS-1', 'password' => 'old-password', 'status' => 'active', 'force_password_change' => false]);
        return [$tenant, $customer, $account];
    }
}
