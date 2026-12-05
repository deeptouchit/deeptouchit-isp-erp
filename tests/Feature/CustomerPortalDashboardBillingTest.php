<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerPortalDashboardBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_real_customer_billing_and_service_context(): void
    {
        $tenant = Tenant::create(['name' => 'Billing ISP', 'company_name' => 'Billing ISP', 'slug' => 'billing-dashboard', 'status' => 'active']);
        $customer = TenantCustomer::create(['tenant_id' => $tenant->id, 'customer_id' => 'CUS-BILL', 'name' => 'Billing Customer', 'username' => 'billing', 'password' => 'network', 'phone' => '01700000000', 'status' => 'active', 'due_amount' => 750, 'expiry_date' => now()->addDays(10)]);
        $account = TenantCustomerAccount::create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'login_identifier' => 'CUS-BILL', 'password' => Hash::make('portal-password'), 'status' => 'active', 'force_password_change' => false]);

        $this->actingAs($account, 'customer')->withSession(['customer_password_fingerprint' => $account->sessionFingerprint()]);
        $this->get(route('customer.portal.clean.dashboard', $tenant))->assertOk()->assertSee('Billing Customer')->assertSee('750')->assertSee('Recent payments')->assertSee('Recent support tickets');
    }
}
