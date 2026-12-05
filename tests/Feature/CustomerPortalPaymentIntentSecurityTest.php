<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use App\Models\TenantCustomerInvoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerPortalPaymentIntentSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_amount_is_server_derived_and_paid_invoice_cannot_create_intent(): void
    {
        [$tenant, $account] = $this->fixture();
        $invoice = TenantCustomerInvoice::create(['tenant_id' => $tenant->id, 'customer_id' => $account->customer_id, 'invoice_no' => 'INV-LOCK', 'billing_month' => '2026-12', 'issue_date' => '2026-12-01', 'due_date' => '2026-12-15', 'amount' => 500, 'total_payable' => 500, 'total_amount' => 500, 'due_amount' => 500, 'status' => 'unpaid']);
        $this->actingAs($account, 'customer')->withSession(['customer_password_fingerprint' => $account->sessionFingerprint()]);
        $response = $this->withHeader('Idempotency-Key', 'server-amount-1')->postJson(route('customer.portal.payment-intent', [$tenant, $invoice]), ['gateway' => 'bkash', 'amount' => 1]);
        $response->assertCreated()->assertJsonPath('amount', '500.0000');
        $this->assertDatabaseHas('customer_payment_intents', ['invoice_id' => $invoice->id, 'amount' => 500]);

        $invoice->update(['status' => 'paid', 'due_amount' => 0]);
        $this->withHeader('Idempotency-Key', 'server-amount-2')->postJson(route('customer.portal.payment-intent', [$tenant, $invoice]), ['gateway' => 'bkash'])->assertStatus(422);
    }

    private function fixture(): array
    {
        $tenant = Tenant::create(['name' => 'Intent ISP', 'company_name' => 'Intent ISP', 'slug' => 'intent-isp', 'status' => 'active']);
        $customer = TenantCustomer::create(['tenant_id' => $tenant->id, 'customer_id' => 'CUS-INTENT', 'name' => 'Intent Customer', 'username' => 'intent', 'password' => 'network', 'phone' => '01700000000', 'status' => 'active']);
        $account = TenantCustomerAccount::create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'login_identifier' => 'CUS-INTENT', 'password' => Hash::make('portal-password'), 'status' => 'active']);
        return [$tenant, $account];
    }
}
