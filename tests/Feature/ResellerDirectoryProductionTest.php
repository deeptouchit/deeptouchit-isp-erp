<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantReseller;
use App\Models\TenantRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResellerDirectoryProductionTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_only_user_cannot_mutate_reseller_or_wallet(): void
    {
        $tenant = Tenant::create(['name' => 'Reseller Test ISP', 'company_name' => 'Reseller Test ISP', 'slug' => 'reseller-test-isp', 'status' => 'active']);
        $role = TenantRole::create([
            'tenant_id' => $tenant->id,
            'name' => 'reseller_viewer',
            'display_name' => 'Reseller Viewer',
            'status' => 'active',
            'permissions' => ['resellers.view'],
        ]);
        $viewer = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'reseller_viewer', 'is_staff' => true, 'status' => 'active']);
        $reseller = TenantReseller::create(['tenant_id' => $tenant->id, 'name' => 'Partner One', 'mobile' => '01710000010', 'wallet_balance' => 100]);

        $this->actingAs($viewer)->withSession(['tenant_id' => $tenant->id]);

        $this->postJson(route('tenant.resellers.store'), ['name' => 'Blocked', 'mobile' => '01710000011'])->assertForbidden();
        $this->postJson(route('tenant.resellers.adjust-wallet', $reseller->id), ['type' => 'credit', 'amount' => 50])->assertForbidden();
        $this->deleteJson(route('tenant.resellers.destroy', $reseller->id))->assertForbidden();
    }

    public function test_cross_tenant_reseller_access_returns_404(): void
    {
        $tenantA = Tenant::create(['name' => 'ISP A', 'company_name' => 'ISP A', 'slug' => 'isp-a', 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'ISP B', 'company_name' => 'ISP B', 'slug' => 'isp-b', 'status' => 'active']);
        $adminA = User::factory()->create(['tenant_id' => $tenantA->id, 'role' => 'isp_admin', 'status' => 'active']);
        $resellerB = TenantReseller::create(['tenant_id' => $tenantB->id, 'name' => 'Partner B', 'mobile' => '01710000020']);

        $this->actingAs($adminA);
        $this->get(route('tenant.resellers.show', $resellerB->id))->assertNotFound();
        $this->postJson(route('tenant.resellers.adjust-wallet', $resellerB->id), ['type' => 'credit', 'amount' => 50])->assertNotFound();
    }
}
