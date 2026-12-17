<?php

namespace Tests\Unit;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantInternetPackage;
use App\Models\TenantRouter;
use App\Services\Network\MikrotikApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MikrotikAuthenticationModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_radius_mode_skips_local_secret_and_leaves_existing_secret_untouched(): void
    {
        [$customer, $router] = $this->customerOnRouter('radius');
        $service = $this->partialServiceExpectingNoSecretMutation();

        $result = $service->syncCustomerToMikrotik($customer);

        $this->assertTrue($result['success']);
        $this->assertTrue($result['radius_mode']);
    }

    public function test_hybrid_mode_uses_existing_disabled_secret_path(): void
    {
        [$customer] = $this->customerOnRouter('hybrid');
        $service = $this->partialServiceExpectingSecretMutation(true);

        $result = $service->syncCustomerToMikrotik($customer);

        $this->assertTrue($result['success']);
        $this->assertTrue($result['radius_mode']);
    }

    public function test_api_mode_uses_existing_local_secret_path(): void
    {
        [$customer] = $this->customerOnRouter('api');
        $service = $this->partialServiceExpectingSecretMutation(false);

        $result = $service->syncCustomerToMikrotik($customer);

        $this->assertTrue($result['success']);
        $this->assertArrayNotHasKey('radius_mode', $result);
    }

    private function partialServiceExpectingNoSecretMutation(): MikrotikApiService
    {
        return $this->partialMock(MikrotikApiService::class, function ($mock): void {
            $mock->shouldAllowMockingProtectedMethods();
            $mock->shouldNotReceive('pushPppSecret');
            $mock->shouldNotReceive('removePppSecret');
            $mock->shouldNotReceive('togglePppSecret');
        });
    }

    private function partialServiceExpectingSecretMutation(bool $hybrid): MikrotikApiService
    {
        return $this->partialMock(MikrotikApiService::class, function ($mock): void {
            $mock->shouldAllowMockingProtectedMethods();
            $mock->shouldReceive('pushPppSecret')->once()->andReturn(['success' => true, 'message' => 'stubbed']);
        });
    }

    private function customerOnRouter(string $mode): array
    {
        $tenant = Tenant::create([
            'name' => 'Mode ISP', 'company_name' => 'Mode ISP',
            'slug' => 'mode-' . $mode . '-' . uniqid(), 'status' => 'active',
        ]);
        $router = TenantRouter::create([
            'tenant_id' => $tenant->id, 'name' => strtoupper($mode),
            'ip_address' => '192.0.2.10', 'connection_type' => $mode,
            'status' => 'online', 'is_active' => true,
        ]);
        $package = TenantInternetPackage::create([
            'tenant_id' => $tenant->id, 'name' => 'Test Plan',
            'mikrotik_profile' => 'test-profile', 'price' => 100, 'status' => 'active',
        ]);
        $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id, 'router_id' => $router->id,
            'package_id' => $package->id, 'customer_id' => 'MODE-' . strtoupper($mode),
            'name' => 'Mode Customer', 'username' => 'mode-' . $mode,
            'password' => 'secret', 'phone' => '01700000000', 'status' => 'active',
        ]);

        return [$customer->load(['router', 'package']), $router];
    }
}
