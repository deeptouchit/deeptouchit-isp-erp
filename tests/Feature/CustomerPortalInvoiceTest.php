<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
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

    public function test_invoice_statuses_render_and_foreign_invoice_is_hidden(): void
    {
        [$tenant, $account] = $this->fixture();
        foreach (['paid', 'partially_paid', 'unpaid', 'overdue', 'cancelled'] as $index => $status) {
            $this->invoice($tenant, $account, 'INV-' . strtoupper($status), $status, $index === 0 ? 0 : 100);
        }
        [$otherTenant, $otherAccount] = $this->fixture('other-invoice-isp', 'CUS-OTHER');
        $foreign = $this->invoice($otherTenant, $otherAccount, 'INV-FOREIGN', 'unpaid', 100);

        $this->actingAs($account, 'customer')->withSession(['customer_password_fingerprint' => $account->sessionFingerprint()]);
        $this->get(route('customer.portal.invoices', $tenant))->assertOk()->assertSee('INV-PAID')->assertSee('INV-OVERDUE')->assertDontSee('INV-FOREIGN');
        $this->get(route('customer.portal.invoice', [$tenant, $foreign]))->assertNotFound();
    }

    public function test_billing_overview_shows_current_bill_and_only_own_recent_payments(): void
    {
        [$tenant, $account] = $this->fixture();
        $current = $this->invoice($tenant, $account, 'INV-CURRENT', 'unpaid', 450);
        $current->update(['due_date' => '2026-12-10']);
        [$otherTenant, $otherAccount] = $this->fixture('foreign-billing-isp', 'CUS-FOREIGN');
        $payment = TenantCustomerPayment::create(['tenant_id' => $tenant->id, 'customer_id' => $account->customer_id, 'invoice_no' => 'REC-OWN', 'amount' => 125, 'status' => 'completed', 'paid_at' => now()]);
        $foreign = TenantCustomerPayment::create(['tenant_id' => $otherTenant->id, 'customer_id' => $otherAccount->customer_id, 'invoice_no' => 'REC-FOREIGN', 'amount' => 98765, 'status' => 'completed', 'paid_at' => now()]);

        $this->actingAs($account, 'customer')->withSession(['customer_password_fingerprint' => $account->sessionFingerprint()]);
        $this->get(route('customer.portal.clean.invoices', $tenant))->assertOk()
            ->assertViewHas('currentInvoice', fn ($invoice) => $invoice->is($current))
            ->assertViewHas('recentPayments', fn ($payments) => $payments->contains($payment) && !$payments->contains($foreign))
            ->assertSee('Current Bill')->assertSee('Payment History')->assertSee('450');
    }

    private function fixture(string $slug = 'invoice-isp', string $customerId = 'CUS-INV'): array
    {
        $tenant = Tenant::create(['name' => $slug, 'company_name' => $slug, 'slug' => $slug, 'status' => 'active']);
        $customer = TenantCustomer::create(['tenant_id' => $tenant->id, 'customer_id' => $customerId, 'name' => 'Invoice Customer', 'username' => strtolower($customerId), 'password' => 'network', 'phone' => '01700000000', 'status' => 'active']);
        $account = TenantCustomerAccount::create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'login_identifier' => $customerId, 'password' => Hash::make('portal-password'), 'status' => 'active']);
        return [$tenant, $account];
    }

    private function invoice(Tenant $tenant, TenantCustomerAccount $account, string $number, string $status, int $due): TenantCustomerInvoice
    {
        return TenantCustomerInvoice::create(['tenant_id' => $tenant->id, 'customer_id' => $account->customer_id, 'invoice_no' => $number, 'billing_month' => '2026-12', 'amount' => 450, 'total_payable' => 450, 'total_amount' => 450, 'due_amount' => $due, 'status' => $status]);
    }
}
