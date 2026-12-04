<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CustomerPortalSessionRevocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_disable_and_reenable_revokes_old_sessions_and_remember_tokens(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $oldFingerprint = $account->sessionFingerprint();
        $oldToken = $account->remember_token;
        $account->update(['status' => 'disabled']);
        $account->update(['status' => 'active']);
        $this->assertNull($account->fresh()->remember_token);
        $this->assertNull(Auth::createUserProvider('customer_accounts')->retrieveByToken($account->id, $oldToken));
        $this->actingAs($account->fresh(), 'customer')->withSession(['customer_password_fingerprint' => $oldFingerprint]);
        $this->get(route('customer.portal.clean.dashboard', $tenant))->assertRedirect(route('customer.portal.clean.login', $tenant));
        $this->assertGuest('customer');
    }

    public function test_disabling_and_reenabling_customer_revokes_old_session_without_an_intervening_request(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $fingerprint = $account->sessionFingerprint();
        $token = $account->remember_token;
        $customer->update(['status' => 'disabled']);
        $customer->update(['status' => 'active']);
        $account->refresh();
        $this->assertNull($account->remember_token);
        $this->assertNull(Auth::createUserProvider('customer_accounts')->retrieveByToken($account->id, $token));
        $this->actingAs($account, 'customer')->withSession(['customer_password_fingerprint' => $fingerprint]);
        $this->get(route('customer.portal.clean.dashboard', $tenant))->assertRedirect(route('customer.portal.clean.login', $tenant));
    }

    public function test_archived_customer_is_blocked_and_invalidates_existing_credentials(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $customer->update(['status' => 'archived']);
        $account->refresh();
        $this->assertFalse($account->isActive());
        $this->assertNull($account->remember_token);
        $this->post(route('customer.portal.clean.login.submit', $tenant), ['login_identifier' => 'customer', 'password' => 'valid-password'])->assertSessionHasErrors('login_identifier');
    }

    public function test_password_change_keeps_current_session_but_invalidates_old_session_and_remember_token(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $fingerprint = $account->sessionFingerprint();
        $oldToken = $account->remember_token;
        $this->actingAs($account, 'customer')->withSession(['customer_password_fingerprint' => $fingerprint]);
        $this->post(route('customer.portal.clean.password.update', $tenant), ['current_password' => 'valid-password', 'password' => 'new-valid-password', 'password_confirmation' => 'new-valid-password'])->assertRedirect(route('customer.portal.clean.dashboard', $tenant));
        $this->get(route('customer.portal.clean.dashboard', $tenant))->assertOk();
        $this->assertNull(Auth::createUserProvider('customer_accounts')->retrieveByToken($account->id, $oldToken));
        $this->withSession(['customer_password_fingerprint' => $fingerprint]);
        $this->get(route('customer.portal.clean.dashboard', $tenant))->assertRedirect(route('customer.portal.clean.login', $tenant));
    }

    public function test_invalidated_session_does_not_rotate_another_devices_new_remember_token(): void
    {
        [$tenant, $customer, $account] = $this->fixture();
        $oldFingerprint = $account->sessionFingerprint();
        $account->update(['password' => 'new-valid-password', 'remember_token' => 'new-token']);
        $this->actingAs($account, 'customer')->withSession(['customer_password_fingerprint' => $oldFingerprint]);
        $this->get(route('customer.portal.clean.dashboard', $tenant))->assertRedirect(route('customer.portal.clean.login', $tenant));
        $this->assertSame('new-token', $account->fresh()->remember_token);
    }

    public function test_valid_remember_cookie_can_restore_a_session(): void
    {
        [$tenant] = $this->fixture();
        $response = $this->post(route('customer.portal.clean.login.submit', $tenant), [
            'login_identifier' => 'customer', 'password' => 'valid-password', 'remember' => true,
        ]);
        $response->assertRedirect(route('customer.portal.clean.dashboard', $tenant));
        $cookieName = Auth::guard('customer')->getRecallerName();
        $cookie = collect($response->headers->getCookies())->first(fn ($item) => $item->getName() === $cookieName);
        $this->assertNotNull($cookie);
        $this->flushSession();
        Auth::forgetGuards();
        $this->withUnencryptedCookie($cookieName, $cookie->getValue());
        $this->get(route('customer.portal.clean.dashboard', $tenant))->assertOk();
    }

    public function test_database_session_rejects_changed_password(): void
    {
        $this->assertPasswordRevocationWithSessionDriver('database');
    }

    public function test_file_session_rejects_changed_password(): void
    {
        $this->assertPasswordRevocationWithSessionDriver('file');
    }

    private function assertPasswordRevocationWithSessionDriver(string $driver): void
    {
        config(['session.driver' => $driver]);
        app('session')->forgetDrivers();
        [$tenant, $customer, $account] = $this->fixture();
        $this->post(route('customer.portal.clean.login.submit', $tenant), ['login_identifier' => 'customer', 'password' => 'valid-password'])->assertRedirect(route('customer.portal.clean.dashboard', $tenant));
        $this->get(route('customer.portal.clean.dashboard', $tenant))->assertOk();
        $account->update(['password' => 'new-valid-password', 'remember_token' => null]);
        Auth::forgetGuards();
        $this->get(route('customer.portal.clean.dashboard', $tenant))->assertRedirect(route('customer.portal.clean.login', $tenant));
    }

    private function fixture(): array
    {
        $tenant = Tenant::create(['name' => 'ISP', 'company_name' => 'ISP', 'slug' => 'session-isp', 'status' => 'active']);
        $customer = TenantCustomer::create(['tenant_id' => $tenant->id, 'customer_id' => 'C-1', 'name' => 'Customer', 'username' => 'customer', 'password' => 'network-secret', 'phone' => '01700000000', 'status' => 'active']);
        $account = TenantCustomerAccount::create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'login_identifier' => 'customer', 'password' => 'valid-password', 'status' => 'active', 'force_password_change' => false, 'remember_token' => 'old-token']);
        return [$tenant, $customer, $account];
    }
}
