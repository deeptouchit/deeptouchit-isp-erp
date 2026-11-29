<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OwnerPlatformSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Platform Settings Owner',
            'email' => 'owner-settings@example.test',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'status' => 'active',
        ]);
    }

    public function test_each_platform_settings_section_has_a_dedicated_route(): void
    {
        $this->actingAs($this->owner);

        foreach ([
            'branding' => 'owner.settings.branding',
            'localization' => 'owner.settings.localization',
            'footer' => 'owner.settings.footer',
            'saas_policy' => 'owner.settings.saas-policy',
            'support' => 'owner.settings.support',
            'system_notice' => 'owner.settings.system-notice',
        ] as $section => $route) {
            $response = $this->get(route($route));

            $response->assertOk()->assertViewIs('owner.settings.index');
            $response->assertViewHas('section', $section);
        }
    }

    public function test_branding_update_does_not_modify_another_settings_section(): void
    {
        $this->actingAs($this->owner);
        Setting::set('support_email', 'before@example.test', 'support');

        $response = $this->post(route('owner.settings.update', ['section' => 'branding']), [
            'app_name' => 'Updated ISP Platform',
            'app_short_name' => 'Updated ISP',
            'app_tagline' => 'Reliable connectivity',
            'app_website_url' => 'https://example.test',
            'login_screen_title' => 'Sign in',
        ]);

        $response->assertRedirect(route('owner.settings.branding'));
        $this->assertSame('Updated ISP Platform', Setting::get('app_name'));
        $this->assertSame('before@example.test', Setting::get('support_email'));
        $this->assertSame('branding', Setting::where('key', 'app_name')->value('group'));
    }

    public function test_branding_assets_are_stored_on_the_public_disk(): void
    {
        Storage::fake('public');
        $this->actingAs($this->owner);

        $response = $this->post(route('owner.settings.update', ['section' => 'branding']), [
            'app_name' => 'Updated ISP Platform',
            'app_short_name' => 'Updated ISP',
            'app_logo' => UploadedFile::fake()->create('logo.png', 10, 'image/png'),
            'app_favicon' => UploadedFile::fake()->create('favicon.png', 10, 'image/png'),
        ]);

        $response->assertRedirect(route('owner.settings.branding'));
        $logoUrl = Setting::get('app_logo');
        $faviconUrl = Setting::get('app_favicon');
        $this->assertStringContainsString('/storage/branding/', $logoUrl);
        $this->assertStringContainsString('/storage/branding/', $faviconUrl);
        $logoPath = ltrim(str_replace('/storage/', '', (string) parse_url($logoUrl, PHP_URL_PATH)), '/');
        Storage::disk('public')->assertExists($logoPath);
    }

    public function test_localization_update_validates_and_persists_global_values(): void
    {
        $this->actingAs($this->owner);

        $response = $this->post(route('owner.settings.localization.update'), [
            'app_timezone' => 'Asia/Dhaka',
            'app_locale' => 'bn',
            'date_format' => 'd M Y',
            'time_format' => 'H:i',
            'currency_code' => 'BDT',
            'currency_symbol' => '৳',
            'currency_position' => 'left',
            'currency_decimals' => 2,
            'thousand_separator' => ',',
            'decimal_separator' => '.',
        ]);

        $response->assertRedirect(route('owner.settings.localization'));
        $this->assertSame('Asia/Dhaka', Setting::get('app_timezone'));
        $this->assertSame('bn', Setting::get('app_locale'));
        $this->assertSame('localization', Setting::where('key', 'currency_code')->value('group'));
    }

    public function test_guest_cannot_access_or_update_platform_settings(): void
    {
        $this->get(route('owner.settings.branding'))->assertRedirect('/owner/login');
        $this->post(route('owner.settings.localization.update'), [])->assertRedirect('/owner/login');
    }
}
