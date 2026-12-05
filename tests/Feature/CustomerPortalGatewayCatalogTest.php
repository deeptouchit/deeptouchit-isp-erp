<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\Tenant;
use App\Services\Payment\CustomerPortalGatewayCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerPortalGatewayCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_respects_tenant_enabled_provider_and_adapter_availability(): void
    {
        $tenant = Tenant::create(['name' => 'Gateway ISP', 'company_name' => 'Gateway ISP', 'slug' => 'gateway-isp', 'status' => 'active']);
        Setting::set('bkash_enabled', '0', 'payment', $tenant->id);
        Setting::set('nagad_enabled', '1', 'payment', $tenant->id);
        $catalog = app(CustomerPortalGatewayCatalog::class)->forTenant($tenant);

        $this->assertFalse($catalog['bkash']['enabled']);
        $this->assertTrue($catalog['nagad']['enabled']);
        $this->assertTrue($catalog['bkash']['adapter']);
        $this->assertFalse($catalog['nagad']['adapter']);
    }
}
