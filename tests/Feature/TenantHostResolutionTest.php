<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantHostResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_custom_domain_resolves_to_the_active_tenant_login(): void
    {
        $tenant = Tenant::create([
            'name' => 'Custom ISP', 'company_name' => 'Custom ISP', 'slug' => 'custom-isp',
            'status' => 'active', 'custom_domain' => 'portal.custom-isp.test',
            'domain_status' => 'verified',
        ]);

        $this->get('http://portal.custom-isp.test/admin/login')
            ->assertOk()
            ->assertViewHas('tenant', fn ($resolved) => $resolved?->is($tenant));
    }

    public function test_unverified_custom_domain_is_not_resolved(): void
    {
        Tenant::create([
            'name' => 'Pending ISP', 'company_name' => 'Pending ISP', 'slug' => 'pending-isp',
            'status' => 'active', 'custom_domain' => 'pending.custom-isp.test',
            'domain_status' => 'pending',
        ]);

        $this->get('http://pending.custom-isp.test/admin/login')
            ->assertNotFound();
    }
}
