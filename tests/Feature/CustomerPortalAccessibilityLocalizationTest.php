<?php

namespace Tests\Feature;

use Tests\TestCase;

class CustomerPortalAccessibilityLocalizationTest extends TestCase
{
    public function test_customer_portal_views_use_local_assets_and_accessible_form_contracts(): void
    {
        $files = iterator_to_array(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views/customer-portal'), \FilesystemIterator::SKIP_DOTS)));
        $files = array_values(array_filter($files, static fn ($file) => $file->getExtension() === 'php' && str_ends_with($file->getFilename(), '.blade.php')));
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $contents = file_get_contents($file->getPathname());
            $this->assertStringNotContainsString('cdn.tailwindcss.com', $contents, $file->getPathname());
        }

        $login = file_get_contents(resource_path('views/customer-portal/auth/login.blade.php'));
        $this->assertStringContainsString("@vite(['resources/css/app.css', 'resources/js/app.js'])", $login);
        $this->assertStringContainsString('aria-invalid=', $login);
        $this->assertStringContainsString('focus:ring-2', $login);

        $layout = file_get_contents(resource_path('views/customer-portal/layouts/app.blade.php'));
        $this->assertStringContainsString('aria-label="{{ __(\'Customer portal navigation\') }}"', $layout);
        $this->assertStringContainsString('aria-current="page"', $layout);
        $this->assertStringContainsString('portal-focus:focus-visible', $layout);
    }
}
