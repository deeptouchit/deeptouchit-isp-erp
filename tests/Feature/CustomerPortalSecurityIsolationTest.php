<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use App\Models\TenantCustomerInvoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerPortalSecurityIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_account_cannot_cross_tenant_or_customer_boundaries(): void
    {
        [$tenant, $customer, $account] = $this->fixture('alpha-isp', 'CUS-A');
        [$otherTenant, $otherCustomer] = $this->fixture('beta-isp', 'CUS-B');
        $invoice = TenantCustomerInvoice::create([
            'tenant_id' => $otherTenant->id,
            'customer_id' => $otherCustomer->id,
            'invoice_no' => 'INV-OTHER',
            'billing_month' => '2026-12',
            'amount' => 100,
            'total_payable' => 100,
            'total_amount' => 100,
            'due_amount' => 100,
            'status' => 'unpaid',
        ]);
        $ticket = SupportTicket::create([
            'tenant_id' => $otherTenant->id,
            'customer_id' => $otherCustomer->id,
            'ticket_number' => 'CUS-OTHER-1',
            'subject' => 'Private ticket',
            'department' => 'general',
            'priority' => 'low',
            'status' => 'open',
            'last_reply_by' => 'customer',
        ]);

        $this->actingAs($account, 'customer')->withSession([
            'customer_password_fingerprint' => $account->sessionFingerprint(),
        ]);

        $this->get(route('customer.portal.dashboard', $otherTenant))->assertForbidden();
        $this->get(route('customer.portal.invoice', [$tenant, $invoice]))->assertNotFound();
        $this->get(route('customer.portal.ticket', [$tenant, $ticket]))->assertNotFound();
        $this->assertAuthenticated('customer');
    }

    public function test_inactive_account_cannot_login_and_existing_session_is_revoked(): void
    {
        [$tenant, $customer, $account] = $this->fixture('inactive-isp', 'CUS-INACTIVE');
        $fingerprint = $account->sessionFingerprint();
        $account->update(['status' => 'disabled', 'remember_token' => 'old-token']);

        $this->post(route('customer.portal.clean.login.submit', $tenant), [
            'login_identifier' => $account->login_identifier,
            'password' => 'valid-password',
        ])->assertSessionHasErrors('login_identifier');

        $this->actingAs($account->fresh(), 'customer')->withSession(['customer_password_fingerprint' => $fingerprint]);
        $this->get(route('customer.portal.clean.dashboard', $tenant))
            ->assertRedirect(route('customer.portal.clean.login', $tenant));
        $this->assertGuest('customer');
        $this->assertNull($account->fresh()->remember_token);
    }

    public function test_recovery_link_is_tenant_and_account_bound(): void
    {
        [$tenant, $customer] = $this->fixture('recovery-alpha', 'CUS-R1');
        [$otherTenant, $otherCustomer] = $this->fixture('recovery-beta', 'CUS-R2');
        $this->post(route('customer.portal.clean.recovery.send', $tenant), ['email' => $customer->email]);
        $link = $this->lastLink();
        $this->get(str_replace('/' . $tenant->slug . '/', '/' . $otherTenant->slug . '/', $link))->assertForbidden();
        $this->get(route('customer.portal.clean.recovery.reset', [$tenant, $otherCustomer->id]) . '?' . parse_url($link, PHP_URL_QUERY))->assertForbidden();
    }

    private function lastLink(): string
    {
        $message = \Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        preg_match('~https?://\S+~', $message->getTextBody(), $matches);
        return $matches[0];
    }

    private function fixture(string $slug, string $customerId): array
    {
        $tenant = Tenant::create(['name' => $slug, 'company_name' => $slug, 'slug' => $slug, 'status' => 'active']);
        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id, 'customer_id' => $customerId, 'name' => 'Customer',
            'username' => strtolower($customerId), 'password' => 'network-secret',
            'phone' => '017' . random_int(10000000, 99999999), 'email' => strtolower($customerId) . '@example.com', 'status' => 'active',
        ]);
        $account = TenantCustomerAccount::create([
            'tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'login_identifier' => $customerId,
            'password' => Hash::make('valid-password'), 'status' => 'active', 'force_password_change' => false,
            'verified_at' => now(), 'verified_email_fingerprint' => TenantCustomerAccount::emailFingerprint($customer->email),
        ]);
        return [$tenant, $customer, $account];
    }
}
