<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerPortalCredentialRemediationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_counts_only_matching_passwords_without_modifying_accounts(): void
    {
        $tenant = $this->tenant('remediate-one');
        $weak = $this->account($tenant, 'weak', '01712345678', '345678');
        $strong = $this->account($tenant, 'strong', '01712345679', 'a-long-secure-password');
        $unknown = $this->account($tenant, 'unknown', '123', 'other-password');
        $before = $weak->password;

        $this->artisan('customers:remediate-portal-credentials', ['tenant' => $tenant->id])
            ->expectsOutput('Active accounts scanned: 3')
            ->expectsOutput('Confirmed mobile-suffix matches: 1')
            ->expectsOutput('Not checkable with current customer phone: 1')
            ->assertSuccessful();
        $this->assertSame($before, $weak->fresh()->password);
        $this->assertSame('active', $strong->fresh()->status);
        $this->assertSame('active', $unknown->fresh()->status);
        $this->assertDatabaseCount('tenant_activity_logs', 0);
    }

    public function test_apply_changes_only_confirmed_matches_and_is_idempotent(): void
    {
        $tenant = $this->tenant('remediate-one');
        $other = $this->tenant('remediate-two');
        $weak = $this->account($tenant, 'weak', '01712345678', '345678');
        $strong = $this->account($tenant, 'strong', '01712345679', 'a-long-secure-password');
        $foreign = $this->account($other, 'foreign', '01712345678', '345678');
        $disabled = $this->account($tenant, 'disabled', '01712345678', '345678', 'disabled');
        $strongHash = $strong->password;

        $this->artisan('customers:remediate-portal-credentials', ['tenant' => $tenant->id, '--apply' => true])
            ->expectsConfirmation("Rotate confirmed matching credentials for tenant {$tenant->id}? Customers must activate by email.", 'yes')
            ->expectsOutput('Accounts moved to pending activation: 1')->assertSuccessful();
        $weak->refresh();
        $this->assertSame('pending', $weak->status);
        $this->assertTrue($weak->force_password_change);
        $this->assertFalse(Hash::check('345678', $weak->password));
        $this->assertNull($weak->remember_token);
        $this->assertSame($strongHash, $strong->fresh()->password);
        $this->assertSame('active', $foreign->fresh()->status);
        $this->assertSame('disabled', $disabled->fresh()->status);
        $this->assertDatabaseHas('tenant_activity_logs', ['tenant_id' => $tenant->id, 'event_type' => 'CUSTOMER_PORTAL_CREDENTIAL_REMEDIATED']);

        $this->artisan('customers:remediate-portal-credentials', ['tenant' => $tenant->id, '--apply' => true])
            ->expectsConfirmation("Rotate confirmed matching credentials for tenant {$tenant->id}? Customers must activate by email.", 'yes')
            ->expectsOutput('Accounts moved to pending activation: 0')->assertSuccessful();
        $this->assertDatabaseCount('tenant_activity_logs', 1);
    }

    public function test_apply_requires_confirmation_and_valid_tenant(): void
    {
        $tenant = $this->tenant('remediate-one');
        $account = $this->account($tenant, 'weak', '01712345678', '345678');
        $this->artisan('customers:remediate-portal-credentials', ['tenant' => $tenant->id, '--apply' => true])
            ->expectsConfirmation("Rotate confirmed matching credentials for tenant {$tenant->id}? Customers must activate by email.", 'no')
            ->assertFailed();
        $this->assertSame('active', $account->fresh()->status);
        $this->artisan('customers:remediate-portal-credentials', ['tenant' => 999999])->assertFailed();
    }

    private function tenant(string $slug): Tenant
    {
        return Tenant::create(['name' => 'ISP', 'company_name' => 'ISP', 'slug' => $slug, 'status' => 'active']);
    }

    private function account(Tenant $tenant, string $id, string $phone, string $password, string $status = 'active'): TenantCustomerAccount
    {
        $customer = TenantCustomer::create(['tenant_id' => $tenant->id, 'customer_id' => $id, 'name' => 'Customer', 'username' => $id, 'password' => 'network-secret', 'phone' => $phone, 'status' => 'active']);
        return TenantCustomerAccount::create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'login_identifier' => $id, 'password' => $password, 'status' => $status, 'force_password_change' => true, 'remember_token' => 'old-token']);
    }
}
