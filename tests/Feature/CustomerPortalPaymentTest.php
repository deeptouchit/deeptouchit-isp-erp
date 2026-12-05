<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use App\Models\TenantCustomerPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerPortalPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_history_and_transaction_detail_are_customer_scoped(): void
    {
        [$tenant, $account] = $this->fixture();
        $payment = TenantCustomerPayment::create(['tenant_id' => $tenant->id, 'customer_id' => $account->customer_id, 'invoice_no' => 'REC-1001', 'amount' => 300, 'status' => 'completed', 'payment_method' => 'bkash', 'transaction_id' => 'TX-1', 'paid_at' => now()]);
        $this->actingAs($account, 'customer')->withSession(['customer_password_fingerprint' => $account->sessionFingerprint()]);
        $this->get(route('customer.portal.payments', $tenant))->assertOk()->assertSee('REC-1001');
        $this->get(route('customer.portal.payment', [$tenant, $payment]))->assertOk()->assertSee('REC-1001')->assertSee('300');
    }

    private function fixture(): array
    {
        $tenant = Tenant::create(['name' => 'Payment ISP', 'company_name' => 'Payment ISP', 'slug' => 'payment-isp', 'status' => 'active']);
        $customer = TenantCustomer::create(['tenant_id' => $tenant->id, 'customer_id' => 'CUS-PAY', 'name' => 'Payment Customer', 'username' => 'payment', 'password' => 'network', 'phone' => '01700000000', 'status' => 'active']);
        $account = TenantCustomerAccount::create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'login_identifier' => 'CUS-PAY', 'password' => Hash::make('portal-password'), 'status' => 'active']);
        return [$tenant, $account];
    }
}
