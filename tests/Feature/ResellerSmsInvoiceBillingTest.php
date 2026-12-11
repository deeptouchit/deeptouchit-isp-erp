<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\Reseller\ResellerSubscriptionController;
use App\Http\Controllers\Tenant\Finance\TenantWholesaleBillingController;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantReseller;
use App\Models\TenantResellerInvoice;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ResellerSmsInvoiceBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_uses_reseller_sms_price_and_quantity(): void
    {
        Schema::table('tenant_resellers', function (Blueprint $table) {
            $table->decimal('monthly_panel_charge', 12, 2)->default(0);
        });
        Schema::table('tenant_reseller_invoices', function (Blueprint $table) {
            $table->string('payment_status')->default('UNPAID')->change();
            $table->string('type')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('vat_tax', 12, 2)->default(0);
            $table->string('payment_method')->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
        });

        $tenant = Tenant::create(['name' => 'SMS Test ISP', 'company_name' => 'SMS Test ISP', 'slug' => 'sms-test-isp', 'status' => 'active']);
        $reseller = TenantReseller::create([
            'tenant_id' => $tenant->id,
            'name' => 'SMS Partner',
            'status' => 'active',
            'monthly_panel_charge' => 500,
            'sms_charge' => 0.53,
            'sms_per_customer' => 3,
            'service_charge' => 25,
        ]);
        for ($number = 1; $number <= 2; $number++) {
            TenantCustomer::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $reseller->id,
                'customer_id' => 'SMS-' . $number,
                'name' => 'Customer ' . $number,
                'username' => 'sms-customer-' . $number,
                'password' => 'test',
                'phone' => '0171000000' . $number,
            ]);
        }
        Auth::login(User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'isp_admin', 'status' => 'active']));

        $request = Request::create('/admin/resellers/subscriptions/generate-bills', 'POST', [
            'reseller_id' => $reseller->id,
            'billing_month' => '2026-12',
        ]);
        $request->headers->set('Accept', 'application/json');

        $response = app(ResellerSubscriptionController::class)->generateMonthlyBills($request);

        $this->assertSame(200, $response->getStatusCode(), $response->getContent());
        $this->assertSame(1, $response->getData(true)['count']);
        $invoice = TenantResellerInvoice::where('reseller_id', $reseller->id)->firstOrFail();
        $this->assertSame('500.00', $invoice->software_hosting_charge);
        $this->assertSame('3.18', $invoice->sms_charge);
        $this->assertSame('25.00', $invoice->service_charge);
        $this->assertSame(2, $invoice->billed_users_count);
        $this->assertSame(6, $invoice->billed_sms_count);
        $this->assertSame('0.5300', $invoice->sms_unit_price);
        $this->assertSame('528.18', $invoice->amount);

        $print = app(TenantWholesaleBillingController::class)->printInvoice($invoice->id);
        $this->assertSame('tenant.resellers.portal.portal_invoices_print_single', $print->name());
        $html = $print->render();
        $this->assertStringContainsString('Software &amp; Hosting Charge', $html);
        $this->assertStringContainsString('SMS Charge', $html);
        $this->assertStringContainsString('Service Charge', $html);
    }
}
