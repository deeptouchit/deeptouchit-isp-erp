<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerPortalProfileEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_update_name_email_phone_and_avatar_on_profile(): void
    {
        Storage::fake('public');

        $tenant = Tenant::create([
            'name' => 'SpeedNet ISP',
            'company_name' => 'SpeedNet ISP',
            'slug' => 'speednet-profile',
            'email' => 'owner@speednet.test',
            'status' => 'active',
        ]);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'CUS-9001',
            'name' => 'Old Name',
            'phone' => '01700000001',
            'email' => 'old@example.com',
            'username' => 'old-user',
            'password' => 'pppoe-secret',
            'status' => 'active',
        ]);

        $account = TenantCustomerAccount::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'login_identifier' => 'CUS-9001',
            'password' => Hash::make('portal-secret-123'),
            'status' => 'active',
            'force_password_change' => false,
        ]);

        $this->post(route('customer.portal.clean.login.submit', ['tenant' => $tenant->slug]), [
            'login_identifier' => 'CUS-9001',
            'password' => 'portal-secret-123',
        ])->assertRedirect(route('customer.portal.clean.dashboard', ['tenant' => $tenant->slug]));

        $this->get(route('customer.portal.clean.profile', ['tenant' => $tenant->slug]))
            ->assertOk()
            ->assertSee('Old Name')
            ->assertSee(route('customer.portal.clean.password.edit', ['tenant' => $tenant->slug]));

        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $file = UploadedFile::fake()->createWithContent('avatar.png', $pngBinary);

        $this->post(route('customer.portal.clean.profile.update', ['tenant' => $tenant->slug]), [
                'name' => 'New Customer Name',
                'email' => 'new@example.com',
                'phone' => '01811223344',
                'avatar' => $file,
            ])
            ->assertRedirect(route('customer.portal.clean.profile', ['tenant' => $tenant->slug]))
            ->assertSessionHas('success');

        $customer->refresh();

        $this->assertSame('New Customer Name', $customer->name);
        $this->assertSame('new@example.com', $customer->email);
        $this->assertSame('01811223344', $customer->phone);
        $this->assertNotNull($customer->photo);
        $this->assertNotNull($customer->avatar_path);
        $this->assertTrue(file_exists(public_path($customer->photo)));

        @unlink(public_path($customer->photo));
        @rmdir(dirname(public_path($customer->photo)));
    }

    public function test_customer_can_open_security_password_change_page(): void
    {
        $tenant = Tenant::create([
            'name' => 'SpeedNet ISP',
            'company_name' => 'SpeedNet ISP',
            'slug' => 'speednet-security',
            'email' => 'owner2@speednet.test',
            'status' => 'active',
        ]);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'CUS-9002',
            'name' => 'Security User',
            'phone' => '01700000002',
            'email' => 'sec@example.com',
            'username' => 'sec-user',
            'password' => 'pppoe-secret',
            'status' => 'active',
        ]);

        $account = TenantCustomerAccount::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'login_identifier' => 'CUS-9002',
            'password' => Hash::make('portal-secret-123'),
            'status' => 'active',
            'force_password_change' => false,
        ]);

        $this->post(route('customer.portal.clean.login.submit', ['tenant' => $tenant->slug]), [
            'login_identifier' => 'CUS-9002',
            'password' => 'portal-secret-123',
        ])->assertRedirect(route('customer.portal.clean.dashboard', ['tenant' => $tenant->slug]));

        $this->get(route('customer.portal.clean.password.edit', ['tenant' => $tenant->slug]))
            ->assertOk()
            ->assertSee('sec@example.com')
            ->assertSee('current_password')
            ->assertSee('password_confirmation')
            ->assertSee('minlength="6"', false)
            ->assertSee('data-toggle-password="password"', false)
            ->assertSee('name="otp"', false);
    }

    public function test_customer_must_verify_email_otp_before_changing_password(): void
    {
        Mail::fake();

        $tenant = Tenant::create([
            'name' => 'SpeedNet ISP',
            'company_name' => 'SpeedNet ISP',
            'slug' => 'speednet-otp',
            'email' => 'owner3@speednet.test',
            'status' => 'active',
        ]);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'CUS-9003',
            'name' => 'OTP User',
            'phone' => '01700000003',
            'email' => 'otp-user@example.com',
            'username' => 'otp-user',
            'password' => 'pppoe-secret',
            'status' => 'active',
        ]);

        TenantCustomerAccount::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'login_identifier' => 'CUS-9003',
            'password' => Hash::make('portal-secret-123'),
            'status' => 'active',
            'force_password_change' => false,
        ]);

        $this->post(route('customer.portal.clean.login.submit', ['tenant' => $tenant->slug]), [
            'login_identifier' => 'CUS-9003',
            'password' => 'portal-secret-123',
        ])->assertRedirect(route('customer.portal.clean.dashboard', ['tenant' => $tenant->slug]));

        $this->post(route('customer.portal.clean.password.otp', ['tenant' => $tenant->slug]))
            ->assertRedirect()
            ->assertSessionHas('otp_status');

        $sentBody = '';
        Mail::assertSent(\Illuminate\Mail\Mailable::class, 0);
        // Verify raw mail was dispatched by inspecting session + testing wrong OTP rejection
        $this->post(route('customer.portal.clean.password.update', ['tenant' => $tenant->slug]), [
            'otp' => '000000',
            'current_password' => 'portal-secret-123',
            'password' => 'new-strong-password-123',
            'password_confirmation' => 'new-strong-password-123',
        ])->assertSessionHasErrors('otp');
    }

    public function test_customer_can_open_support_page_with_tickets(): void
    {
        $tenant = Tenant::create([
            'name' => 'SpeedNet ISP',
            'company_name' => 'SpeedNet ISP',
            'slug' => 'speednet-support',
            'email' => 'owner4@speednet.test',
            'status' => 'active',
        ]);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'CUS-9004',
            'name' => 'Support User',
            'phone' => '01700000004',
            'email' => 'support-user@example.com',
            'username' => 'support-user',
            'password' => 'pppoe-secret',
            'status' => 'active',
        ]);

        TenantCustomerAccount::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'login_identifier' => 'CUS-9004',
            'password' => Hash::make('portal-secret-123'),
            'status' => 'active',
            'force_password_change' => false,
        ]);

        \App\Models\SupportTicket::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'ticket_number' => 'CUS-26-TEST01',
            'subject' => 'Slow Internet',
            'department' => 'technical',
            'priority' => 'medium',
            'status' => 'open',
            'last_reply_by' => 'customer',
            'last_reply_at' => now(),
        ]);

        $this->post(route('customer.portal.clean.login.submit', ['tenant' => $tenant->slug]), [
            'login_identifier' => 'CUS-9004',
            'password' => 'portal-secret-123',
        ])->assertRedirect(route('customer.portal.clean.dashboard', ['tenant' => $tenant->slug]));

        $this->get(route('customer.portal.tickets', ['tenant' => $tenant->slug]))
            ->assertOk()
            ->assertSee('CUS-26-TEST01');

        $this->followingRedirects()
            ->post(route('customer.portal.ticket.store', ['tenant' => $tenant->slug]), [
                'subject' => 'Internet Not Working',
                'department' => 'technical',
                'priority' => 'high',
                'message' => 'Red LOS light is blinking on ONU.',
            ])
            ->assertOk()
            ->assertSee('Internet Not Working');
    }

    public function test_customer_can_confirm_checkout_payment(): void
    {
        $tenant = Tenant::create([
            'name' => 'SpeedNet ISP',
            'company_name' => 'SpeedNet ISP',
            'slug' => 'speednet-pay',
            'email' => 'owner5@speednet.test',
            'status' => 'active',
        ]);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'CUS-9005',
            'name' => 'Pay User',
            'phone' => '01700000005',
            'email' => 'pay-user@example.com',
            'username' => 'pay-user',
            'password' => 'pppoe-secret',
            'status' => 'active',
            'due_amount' => 500,
        ]);

        TenantCustomerAccount::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'login_identifier' => 'CUS-9005',
            'password' => Hash::make('portal-secret-123'),
            'status' => 'active',
            'force_password_change' => false,
        ]);

        $invoice = \App\Models\TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-202612-0001',
            'billing_month' => '2026-12',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'total_amount' => 500,
            'paid_amount' => 0,
            'due_amount' => 500,
            'status' => 'unpaid',
        ]);

        $intent = \App\Models\CustomerPaymentIntent::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'invoice_id' => $invoice->id,
            'idempotency_key' => 'test-idem-key-1',
            'amount' => 500,
            'currency' => 'BDT',
            'gateway' => 'bkash',
            'status' => 'pending',
        ]);

        $this->post(route('customer.portal.clean.login.submit', ['tenant' => $tenant->slug]), [
            'login_identifier' => 'CUS-9005',
            'password' => 'portal-secret-123',
        ])->assertRedirect(route('customer.portal.clean.dashboard', ['tenant' => $tenant->slug]));

        $this->post(route('customer.portal.payment.confirm', ['tenant' => $tenant->slug, 'intent' => $intent->id]), [
            'gateway' => 'bkash',
        ])->assertRedirect();
    }

    public function test_customer_can_downgrade_with_extended_validity_and_upgrade_with_adjusted_validity(): void
    {
        $tenant = Tenant::create([
            'name' => 'SpeedNet ISP',
            'company_name' => 'SpeedNet ISP',
            'slug' => 'speednet-pkg-change',
            'email' => 'owner6@speednet.test',
            'status' => 'active',
        ]);

        $pkg500 = \App\Models\TenantInternetPackage::create([
            'tenant_id' => $tenant->id,
            'name' => '10Mbps',
            'price' => 500,
            'download_speed' => 10,
            'upload_speed' => 10,
            'is_active' => true,
        ]);

        $pkg250 = \App\Models\TenantInternetPackage::create([
            'tenant_id' => $tenant->id,
            'name' => '5Mbps',
            'price' => 250,
            'download_speed' => 5,
            'upload_speed' => 5,
            'is_active' => true,
        ]);

        $pkg1000 = \App\Models\TenantInternetPackage::create([
            'tenant_id' => $tenant->id,
            'name' => '20Mbps',
            'price' => 1000,
            'download_speed' => 20,
            'upload_speed' => 20,
            'is_active' => true,
        ]);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'CUS-9006',
            'name' => 'Pkg User',
            'phone' => '01700000006',
            'email' => 'pkg@example.com',
            'username' => 'pkg-user',
            'password' => 'pppoe-secret',
            'package_id' => $pkg500->id,
            'monthly_bill' => 500,
            'expiry_date' => now()->addDays(10)->toDateString(),
            'status' => 'active',
        ]);

        TenantCustomerAccount::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'login_identifier' => 'CUS-9006',
            'password' => Hash::make('portal-secret-123'),
            'status' => 'active',
            'force_password_change' => false,
        ]);

        $this->post(route('customer.portal.clean.login.submit', ['tenant' => $tenant->slug]), [
            'login_identifier' => 'CUS-9006',
            'password' => 'portal-secret-123',
        ])->assertRedirect(route('customer.portal.clean.dashboard', ['tenant' => $tenant->slug]));

        $this->get(route('customer.portal.package.change', ['tenant' => $tenant->slug]))
            ->assertOk()
            ->assertSee('5Mbps')
            ->assertSee('20Mbps');

        // Downgrade 500 -> 250 with 10 days left => 20 days validity
        $this->post(route('customer.portal.package.change.submit', ['tenant' => $tenant->slug]), [
            'package_id' => $pkg250->id,
        ])->assertRedirect(route('customer.portal.package', ['tenant' => $tenant->slug]));

        $customer->refresh();
        $this->assertSame($pkg250->id, $customer->package_id);
        $this->assertSame(now()->addDays(20)->toDateString(), $customer->expiry_date->toDateString());

        // Upgrade 250 -> 1000 with 20 days left (adjust_expiry) => 5 days validity
        $this->post(route('customer.portal.package.change.submit', ['tenant' => $tenant->slug]), [
            'package_id' => $pkg1000->id,
            'upgrade_mode' => 'adjust_expiry',
        ])->assertRedirect(route('customer.portal.package', ['tenant' => $tenant->slug]));

        $customer->refresh();
        $this->assertSame($pkg1000->id, $customer->package_id);
        $this->assertSame(now()->addDays(5)->toDateString(), $customer->expiry_date->toDateString());
    }
}
