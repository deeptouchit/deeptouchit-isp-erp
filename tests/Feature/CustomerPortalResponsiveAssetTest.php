<?php

namespace Tests\Feature;

use Tests\TestCase;

class CustomerPortalResponsiveAssetTest extends TestCase
{
    public function test_customer_portal_layout_has_production_asset_and_responsive_contract(): void
    {
        $layout = file_get_contents(resource_path('views/customer-portal/layouts/app.blade.php'));
        $this->assertStringContainsString('viewport-fit=cover', $layout);
        $this->assertStringContainsString("@vite(['resources/css/app.css', 'resources/js/app.js'])", $layout);
        $this->assertStringContainsString('sm:hidden', $layout);
        $this->assertStringContainsString('sm:block', $layout);
        $this->assertStringContainsString('safe-bottom', $layout);

        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath);
        $manifest = json_decode(file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        $this->assertNotEmpty($manifest['resources/css/app.css']['file'] ?? null);
        $this->assertNotEmpty($manifest['resources/js/app.js']['file'] ?? null);
    }
}
