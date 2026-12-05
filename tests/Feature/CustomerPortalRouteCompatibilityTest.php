<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerPortalRouteCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_login_bookmark_redirects_to_canonical_login(): void
    {
        $tenant = $this->tenant('route-isp');

        $this->get('/portal/' . $tenant->slug . '/login')
            ->assertRedirect(route('customer.portal.clean.login', $tenant));
    }

    public function test_legacy_unauthenticated_dashboard_redirects_to_canonical_login(): void
    {
        $tenant = $this->tenant('route-dashboard-isp');

        $this->get('/portal/' . $tenant->slug)
            ->assertRedirect(route('customer.portal.clean.login', $tenant));
    }

    public function test_canonical_resource_routes_are_registered(): void
    {
        $tenant = $this->tenant('route-resource-isp');
        $this->assertStringEndsWith('/' . $tenant->slug . '/login', route('customer.portal.clean.login', $tenant));
        $this->assertStringEndsWith('/' . $tenant->slug . '/bills', route('customer.portal.clean.invoices', $tenant));
        $this->assertStringEndsWith('/' . $tenant->slug . '/payments', route('customer.portal.clean.payments', $tenant));
        $this->assertStringEndsWith('/' . $tenant->slug . '/support', route('customer.portal.clean.tickets', $tenant));
    }

    private function tenant(string $slug): Tenant
    {
        return Tenant::create(['name' => $slug, 'company_name' => $slug, 'slug' => $slug, 'status' => 'active']);
    }
}
