<?php

namespace Tests\Feature\Owner;

use App\Models\SaasPlan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OwnerTenantCreateTest extends TestCase
{
    use RefreshDatabase;

    private function createOwnerAndPlan(): array
    {
        $owner = User::factory()->create([
            'role' => 'super_admin',
            'tenant_id' => null,
        ]);

        $plan = SaasPlan::create([
            'name' => 'Starter Plan',
            'slug' => 'starter-plan',
            'monthly_price' => 1500,
            'customer_limit' => 500,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        return [$owner, $plan];
    }

    public function test_custom_domain_tenant_creation_persists_all_fields_and_admin(): void
    {
        [$owner, $plan] = $this->createOwnerAndPlan();

        $response = $this->actingAs($owner)->post(route('owner.tenants.store'), [
            'saas_plan_id' => $plan->id,
            'duration_months' => '1',
            'platform_sms_enabled' => '1',
            'name' => 'Alpha ISP',
            'company_name' => 'Alpha Broadband Ltd.',
            'domain_mode' => 'custom',
            'custom_domain' => 'alpha-isp.example.com',
            'phone' => '01711000001',
            'alt_phone' => '01811000002',
            'email' => 'alpha@example.com',
            'address' => 'House 10, Dhaka',
            'admin_name' => 'Alpha Admin',
            'admin_email' => 'admin@alpha-isp.example.com',
            'admin_password' => 'Secret123!',
        ]);

        $response->assertRedirect(route('owner.tenants.index'));

        $tenant = Tenant::where('email', 'alpha@example.com')->first();
        $this->assertNotNull($tenant);
        $this->assertSame('Alpha ISP', $tenant->name);
        $this->assertSame('Alpha Broadband Ltd.', $tenant->company_name);
        $this->assertSame('custom', $tenant->domain_mode);
        $this->assertSame('alpha-isp.example.com', $tenant->custom_domain);
        $this->assertNotEmpty($tenant->slug);
        $this->assertSame('01711000001', $tenant->phone);
        $this->assertSame('01811000002', $tenant->alt_phone);
        $this->assertSame('House 10, Dhaka', $tenant->address);
        $this->assertSame($plan->id, $tenant->saas_plan_id);
        $this->assertTrue((bool) $tenant->platform_sms_enabled);

        $admin = User::where('email', 'admin@alpha-isp.example.com')->first();
        $this->assertNotNull($admin);
        $this->assertSame($tenant->id, $admin->tenant_id);
        $this->assertSame('Alpha Admin', $admin->name);
        $this->assertTrue(Hash::check('Secret123!', $admin->password));
        $this->assertNotSame('Secret123!', $admin->password);
    }

    public function test_platform_domain_tenant_creation_persists_slug(): void
    {
        [$owner, $plan] = $this->createOwnerAndPlan();

        $response = $this->actingAs($owner)->post(route('owner.tenants.store'), [
            'saas_plan_id' => $plan->id,
            'duration_months' => 'trial',
            'platform_sms_enabled' => '0',
            'name' => 'Beta ISP',
            'company_name' => 'Beta Net Ltd.',
            'domain_mode' => 'platform',
            'slug' => 'beta-isp',
            'phone' => '01722000001',
            'alt_phone' => '01822000002',
            'email' => 'beta@example.com',
            'address' => 'Chattogram',
            'admin_name' => 'Beta Admin',
            'admin_email' => 'admin@beta.example.com',
            'admin_password' => 'Secret123!',
        ]);

        $response->assertRedirect(route('owner.tenants.index'));

        $tenant = Tenant::where('email', 'beta@example.com')->first();
        $this->assertNotNull($tenant);
        $this->assertSame('platform', $tenant->domain_mode);
        $this->assertSame('beta-isp', $tenant->slug);
        $this->assertFalse((bool) $tenant->platform_sms_enabled);
    }

    public function test_duplicate_domain_and_email_are_rejected(): void
    {
        [$owner, $plan] = $this->createOwnerAndPlan();

        $this->actingAs($owner)->post(route('owner.tenants.store'), [
            'saas_plan_id' => $plan->id,
            'duration_months' => '1',
            'name' => 'Gamma ISP',
            'company_name' => 'Gamma Ltd.',
            'domain_mode' => 'custom',
            'custom_domain' => 'gamma.example.com',
            'phone' => '01733000001',
            'alt_phone' => '01833000002',
            'email' => 'gamma@example.com',
            'address' => 'Sylhet',
            'admin_name' => 'Gamma Admin',
            'admin_email' => 'admin@gamma.example.com',
            'admin_password' => 'Secret123!',
        ])->assertRedirect(route('owner.tenants.index'));

        $this->actingAs($owner)->post(route('owner.tenants.store'), [
            'saas_plan_id' => $plan->id,
            'duration_months' => '1',
            'name' => 'Gamma 2',
            'company_name' => 'Gamma 2 Ltd.',
            'domain_mode' => 'custom',
            'custom_domain' => 'gamma.example.com',
            'phone' => '01733000009',
            'alt_phone' => '01833000009',
            'email' => 'gamma@example.com',
            'address' => 'Sylhet',
            'admin_name' => 'Gamma Admin 2',
            'admin_email' => 'admin@gamma.example.com',
            'admin_password' => 'Secret123!',
        ])->assertSessionHasErrors(['custom_domain', 'email', 'admin_email']);
    }

    public function test_edit_form_loads_existing_data_and_updates_persisted_fields(): void
    {
        [$owner, $plan] = $this->createOwnerAndPlan();

        $this->actingAs($owner)->post(route('owner.tenants.store'), [
            'saas_plan_id' => $plan->id,
            'duration_months' => '1',
            'platform_sms_enabled' => '1',
            'name' => 'Delta ISP',
            'company_name' => 'Delta Ltd.',
            'domain_mode' => 'custom',
            'custom_domain' => 'delta.example.com',
            'phone' => '01744000001',
            'alt_phone' => '01844000002',
            'email' => 'delta@example.com',
            'address' => 'Old Address',
            'admin_name' => 'Delta Admin',
            'admin_email' => 'admin@delta.example.com',
            'admin_password' => 'Secret123!',
        ])->assertRedirect(route('owner.tenants.index'));

        $tenant = Tenant::where('email', 'delta@example.com')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('owner.tenants.edit', $tenant))
            ->assertOk()
            ->assertSee('Delta ISP')
            ->assertSee('01844000002');

        $this->actingAs($owner)->put(route('owner.tenants.update', $tenant), [
            'saas_plan_id' => $plan->id,
            'status' => 'active',
            'platform_sms_enabled' => '1',
            'name' => 'Delta ISP Updated',
            'company_name' => 'Delta Ltd.',
            'domain_mode' => 'custom',
            'custom_domain' => 'delta.example.com',
            'phone' => '01744000001',
            'alt_phone' => '01844000099',
            'email' => 'delta@example.com',
            'address' => 'New Address, Dhaka',
        ])->assertRedirect();

        $tenant->refresh();
        $this->assertSame('Delta ISP Updated', $tenant->name);
        $this->assertSame('01844000099', $tenant->alt_phone);
        $this->assertSame('New Address, Dhaka', $tenant->address);
        $this->assertSame('01744000001', $tenant->phone);
        $this->assertSame('delta.example.com', $tenant->custom_domain);
    }

    public function test_show_page_renders_correct_domain_for_platform_and_both_modes(): void
    {
        [$owner, $plan] = $this->createOwnerAndPlan();
        config(['app.owner_domain' => 'isp.deeptouchit.com']);

        $platformTenant = Tenant::create([
            'name' => 'Platform ISP',
            'company_name' => 'Platform ISP Ltd.',
            'slug' => 'plat-isp',
            'domain_mode' => 'platform',
            'phone' => '01755000001',
            'alt_phone' => '01855000002',
            'email' => 'plat@example.com',
            'address' => 'Dhaka',
            'saas_plan_id' => $plan->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner)
            ->get('http://isp.deeptouchit.com/owner/tenants/' . $platformTenant->id)
            ->assertOk()
            ->assertSee('plat-isp.isp.deeptouchit.com')
            ->assertDontSee('somitysoft.com')
            ->assertDontSee('Prepaid Wallet');

        $bothTenant = Tenant::create([
            'name' => 'Both ISP',
            'company_name' => 'Both ISP Ltd.',
            'slug' => 'both-isp',
            'domain' => 'both.example.com',
            'custom_domain' => 'both.example.com',
            'domain_mode' => 'both',
            'phone' => '01766000001',
            'alt_phone' => '01866000002',
            'email' => 'both@example.com',
            'address' => 'Dhaka',
            'saas_plan_id' => $plan->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner)
            ->get('http://isp.deeptouchit.com/owner/tenants/' . $bothTenant->id)
            ->assertOk()
            ->assertSee('both.example.com')
            ->assertSee('https://both.example.com')
            ->assertDontSee('somitysoft.com')
            ->assertDontSee('Prepaid Wallet');
    }
}
