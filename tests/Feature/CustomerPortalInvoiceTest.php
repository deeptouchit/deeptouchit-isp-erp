<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use App\Models\TenantCustomerInvoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerPortalInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_list_filters_server_side_and_detail_renders_amount(): void
    {
        [$tenant, $account] = $this->fixture();
        $paid = $this->invoice($tenant, $account, 'INV-PAID', 'paid', 0);
        $unpaid = $this->invoice($tenant, $account, 'INV-UNPAID', 'unpaid', 450);
        $this->actingAs($account, 'customer')->withSession(['customer_password_fingerprint' => $account->sessionFingerprint()]);

        $this->get(route('customer.portal.invoices', [$tenant, 'status' => 'paid']))->assertOk()->assertSee('INV-PAID')->assertDontSee('INV-UNPAID');
        $this->get(route('customer.portal.invoice', [$tenant, $unpaid]))->assertOk()->assertSee('450');
        $this->get(route('customer.portal.invoice', [$tenant, $paid]))->assertOk()->assertSee('INV-PAID');
        $receipt = $this->get(route('customer.portal.invoice.receipt', [$tenant, $unpaid, 'download' => 1]));
        $receipt->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="invoice-INV-UNPAID.html"');
        $this->assertStringContainsString('no-store', (string) $receipt->headers->get('Cache-Control'));
    }

    private function fixture(): array
    {
        $tenant = Tenant::create(['name' => 'Invoice ISP', 'company_name' => 'Invoice ISP', 'slug' => 'invoice-isp', 'status' => 'active']);
        $customer = TenantCustomer::create(['tenant_id' => $tenant->id, 'customer_id' => 'CUS-INV', 'name' => 'Invoice Customer', 'username' => 'invoice', 'password' => 'network', 'phone' => '01700000000', 'status' => 'active']);
        $account = TenantCustomerAccount::create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'login_identifier' => 'CUS-INV', 'password' => Hash::make('portal-password'), 'status' => 'active']);
        return [$tenant, $account];
    }

    private function invoice(Tenant $tenant, TenantCustomerAccount $account, string $number, string $status, int $due): TenantCustomerInvoice
    {
        return TenantCustomerInvoice::create(['tenant_id' => $tenant->id, 'customer_id' => $account->customer_id, 'invoice_no' => $number, 'billing_month' => '2026-12', 'amount' => 450, 'total_payable' => 450, 'total_amount' => 450, 'due_amount' => $due, 'status' => $status]);
    }
}
