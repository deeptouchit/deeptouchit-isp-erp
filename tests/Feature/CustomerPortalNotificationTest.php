<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerPortalNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_view_notifications_page_on_legacy_portal_route(): void
    {
        $tenant = Tenant::create([
            'name' => 'SpeedNet ISP',
            'company_name' => 'SpeedNet ISP',
            'slug' => 'speednet',
            'email' => 'owner@speednet.test',
            'status' => 'active',
        ]);

        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'customer_id' => 'CUS-9001',
            'name' => 'Test Customer',
            'phone' => '01700000001',
            'email' => 'cust@example.com',
            'username' => 'cust-user',
            'password' => 'pppoe-secret',
            'status' => 'active',
        ]);

        $account = TenantCustomerAccount::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'login_identifier' => 'CUS-9001',
            'password' => Hash::make('secret123'),
            'status' => 'active',
            'force_password_change' => false,
        ]);

        $this->post(route('customer.portal.clean.login.submit', ['tenant' => $tenant->slug]), [
            'login_identifier' => 'CUS-9001',
            'password' => 'secret123',
        ])->assertRedirect(route('customer.portal.clean.dashboard', ['tenant' => $tenant->slug]));

        $response = $this->get('/portal/speednet/notifications');

        $response->assertStatus(200);

        $this->get('/portal/speednet/messages')->assertStatus(200);
        $this->get('/portal/speednet/offers')->assertStatus(200);
    }
}
