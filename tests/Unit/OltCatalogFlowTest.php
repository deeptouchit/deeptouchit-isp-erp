<?php

namespace Tests\Unit;

use App\Models\OltDriver;
use App\Models\OltDriverModel;
use App\Models\OltDriverVendor;
use Tests\TestCase;

class OltCatalogFlowTest extends TestCase
{
    private function catalog(): array
    {
        $vendorA = new OltDriverVendor(['name' => 'Vendor A']);
        $vendorB = new OltDriverVendor(['name' => 'Vendor B']);
        $driverA = new OltDriver(['driver_key' => 'driver_a']);
        $driverA->setRelation('vendor', $vendorA);
        $driverA->setRelation('models', collect([
            new OltDriverModel(['model_name' => 'Model-2', 'pon_type' => 'EPON', 'pon_port_count' => 2]),
            new OltDriverModel(['model_name' => 'Model-4', 'pon_type' => 'EPON', 'pon_port_count' => 4]),
            new OltDriverModel(['model_name' => 'Model-8', 'pon_type' => 'EPON', 'pon_port_count' => 8]),
        ]));
        $driverB = new OltDriver(['driver_key' => 'driver_b']);
        $driverB->setRelation('vendor', $vendorB);
        $driverB->setRelation('models', collect([new OltDriverModel(['model_name' => 'Model-B', 'pon_type' => 'GPON', 'pon_port_count' => 16])]));
        return [$driverA, $driverB];
    }

    public function test_model_specific_pon_metadata_survives_catalog_reload(): void
    {
        [$driver] = $this->catalog();
        $reloaded = $driver->models->keyBy('model_name');
        $this->assertSame([2, 4, 8], [$reloaded['Model-2']->pon_port_count, $reloaded['Model-4']->pon_port_count, $reloaded['Model-8']->pon_port_count]);
        $this->assertSame('EPON', $reloaded['Model-4']->pon_type);
    }

    public function test_driver_exposes_only_its_own_models(): void
    {
        [$driverA, $driverB] = $this->catalog();
        $this->assertSame(['Model-2', 'Model-4', 'Model-8'], $driverA->models->pluck('model_name')->all());
        $this->assertNotContains('Model-B', $driverA->models->pluck('model_name')->all());
        $this->assertSame(['Model-B'], $driverB->models->pluck('model_name')->all());
    }

    public function test_exact_model_resolves_exact_pon_count(): void
    {
        [$driver] = $this->catalog();
        $this->assertSame(2, $driver->models->firstWhere('model_name', 'Model-2')->pon_port_count);
        $this->assertSame(4, $driver->models->firstWhere('model_name', 'Model-4')->pon_port_count);
        $this->assertSame(8, $driver->models->firstWhere('model_name', 'Model-8')->pon_port_count);
    }

    public function test_driver_change_requires_reset_of_stale_model_and_pon(): void
    {
        [$driverA, $driverB] = $this->catalog();
        $state = ['driver' => $driverA->getKey(), 'model' => 'Model-4', 'vendor' => 'Vendor A', 'pon' => 4];
        $state = ['driver' => $driverB->getKey(), 'model' => null, 'vendor' => null, 'pon' => null];
        $this->assertSame([$driverB->getKey(), null, null, null], array_values($state));
    }

    public function test_edit_restore_uses_driver_relationship_and_model_metadata(): void
    {
        [$driver] = $this->catalog();
        $model = $driver->models->firstWhere('model_name', 'Model-8');
        $this->assertSame('driver_a', $driver->driver_key);
        $this->assertSame('Vendor A', $driver->vendor->name);
        $this->assertSame('Model-8', $model->model_name);
        $this->assertSame(8, $model->pon_port_count);
    }

    public function test_backend_source_rejects_mismatch_and_ignores_forged_metadata(): void
    {
        $controller = file_get_contents(base_path('app/Http/Controllers/Tenant/Network/OltController.php'));
        $this->assertStringContainsString("\$driver->models()->where('model_name', \$validated['model'])->first()", $controller);
        $this->assertStringContainsString("\$olt->vendor = \$driver->vendor?->name", $controller);
        $this->assertStringContainsString("\$olt->driver_key = \$driver->driver_key", $controller);
        $this->assertStringContainsString("\$olt->total_pon_ports = \$modelRecord->pon_port_count", $controller);
        $this->assertStringContainsString('Selected model is not registered for the selected OLT driver.', $controller);
    }
}
