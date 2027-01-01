<?php

namespace App\Http\Controllers\Tenant\Settings;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesActiveTenant;
use App\Models\TenantPortalSetting;
use App\Services\Billing\PlanQuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TenantPortalSettingController extends Controller
{
    use ResolvesActiveTenant;

    public function index(): View
    {
        abort_if(auth()->user()?->reseller_id !== null, 403, __('Reseller accounts cannot access ISP Tenant Portal Settings.'));

        $tenant = $this->getTenant();
        $setting = TenantPortalSetting::firstOrNew(
            ['tenant_id' => $tenant->id],
            [
                'accent_color' => '#fdbc1f',
                'show_ftp' => true,
                'show_live_tv' => true,
                'show_music' => true,
                'show_newspaper' => true,
                'show_islamic_video' => true,
                'show_islamic_books' => true,
            ]
        );

        $canUseTvSubdomain = PlanQuotaService::hasFeature($tenant, 'live_tv_subdomain');
        $tvSubdomainLockedMsg = $canUseTvSubdomain ? '' : PlanQuotaService::featureLockedMessage($tenant, 'live_tv_subdomain');
        $serverIp = (string) config('app.server_ip', '103.59.177.138');
        $canEditPortal = (bool) (auth()->user()?->hasPermission('settings.portal_edit'));

        return view('tenant.settings.portal', compact('tenant', 'setting', 'canUseTvSubdomain', 'tvSubdomainLockedMsg', 'serverIp', 'canEditPortal'));
    }

    public function update(Request $request): RedirectResponse
    {
        abort_if(auth()->user()?->reseller_id !== null, 403, __('Reseller accounts cannot access ISP Tenant Portal Settings.'));

        $tenant = $this->getTenant();
        $setting = TenantPortalSetting::firstOrNew(['tenant_id' => $tenant->id]);

        $validated = $request->validate([
            'brand_name_bn' => ['nullable', 'string', 'max:200'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'portal_logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'footer_logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'remove_portal_logo' => ['nullable', 'boolean'],
            'remove_footer_logo' => ['nullable', 'boolean'],

            'hero_slides' => ['nullable', 'array', 'max:10'],
            'hero_slides.*.badge' => ['nullable', 'string', 'max:80'],
            'hero_slides.*.title_line1' => ['nullable', 'string', 'max:200'],
            'hero_slides.*.title_highlight' => ['nullable', 'string', 'max:200'],
            'hero_slides.*.description' => ['nullable', 'string', 'max:600'],
            'hero_slides.*.primary_btn_text' => ['nullable', 'string', 'max:80'],
            'hero_slides.*.primary_btn_url' => ['nullable', 'string', 'max:500'],
            'hero_slides.*.secondary_btn_text' => ['nullable', 'string', 'max:80'],
            'hero_slides.*.secondary_btn_url' => ['nullable', 'string', 'max:500'],
            'hero_slides.*.existing_image' => ['nullable', 'string', 'max:500'],
            'hero_slides.*.remove_image' => ['nullable', 'boolean'],
            'hero_slides.*.is_active' => ['nullable', 'boolean'],
            'hero_slides.*.image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],

            'portal_phone' => ['nullable', 'string', 'max:50'],
            'support_numbers' => ['nullable', 'array', 'max:15'],
            'support_numbers.*.label' => ['nullable', 'string', 'max:100'],
            'support_numbers.*.phone' => ['nullable', 'string', 'max:40'],
            'portal_email' => ['nullable', 'email', 'max:255'],
            'portal_address' => ['nullable', 'string', 'max:500'],
            'footer_description' => ['nullable', 'string', 'max:1000'],

            'facebook_url' => ['nullable', 'url', 'max:500'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'messenger_url' => ['nullable', 'url', 'max:500'],
            'youtube_url' => ['nullable', 'url', 'max:500'],
            'google_map_embed_url' => ['nullable', 'url', 'max:1000'],
            'office_hours' => ['nullable', 'string', 'max:255'],
            'notice_enabled' => ['nullable', 'boolean'],
            'notice_text' => ['nullable', 'string', 'max:500'],

            'meta_title' => ['nullable', 'string', 'max:200'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'favicon' => ['nullable', 'file', 'mimes:ico,png,jpg,jpeg,webp,svg', 'max:1024'],
            'remove_favicon' => ['nullable', 'boolean'],

            'founded_year' => ['nullable', 'string', 'max:20'],
            'about_badge' => ['nullable', 'string', 'max:255'],
            'about_title' => ['nullable', 'string', 'max:255'],
            'about_description' => ['nullable', 'string', 'max:3000'],

            'ftp_api_url' => ['nullable', 'url', 'max:500'],
            'ftp_custom_servers' => ['nullable', 'array', 'max:30'],
            'ftp_custom_servers.*.name' => ['nullable', 'string', 'max:120'],
            'ftp_custom_servers.*.url' => ['nullable', 'url', 'max:500'],
            'ftp_custom_servers.*.category' => ['nullable', 'in:ftp,tv'],
            'ftp_custom_servers.*.badge' => ['nullable', 'string', 'max:30'],

            'live_tv_servers' => ['nullable', 'array', 'max:10'],
            'live_tv_servers.*.label' => ['nullable', 'string', 'max:80'],
            'live_tv_servers.*.base_url' => ['nullable', 'url', 'max:500'],
            'live_tv_open_mode' => ['nullable', 'in:portal,subdomain'],
            'live_tv_portal_url' => ['nullable', 'url', 'max:500'],

            'youtube_channel_name' => ['nullable', 'string', 'max:150'],
            'youtube_channel_url' => ['nullable', 'url', 'max:500'],
            'youtube_playlist_id' => ['nullable', 'string', 'max:100'],
        ]);

        $data = [
            'tenant_id' => $tenant->id,
            'brand_name_bn' => $validated['brand_name_bn'] ?? null,
            'tagline' => $validated['tagline'] ?? null,
            'accent_color' => $validated['accent_color'] ?? '#fdbc1f',
            'portal_phone' => $validated['portal_phone'] ?? null,
            'portal_email' => $validated['portal_email'] ?? null,
            'portal_address' => $validated['portal_address'] ?? null,
            'footer_description' => $validated['footer_description'] ?? null,
            'facebook_url' => $validated['facebook_url'] ?? null,
            'whatsapp_number' => $validated['whatsapp_number'] ?? null,
            'messenger_url' => $validated['messenger_url'] ?? null,
            'youtube_url' => $validated['youtube_url'] ?? null,
            'google_map_embed_url' => $validated['google_map_embed_url'] ?? null,
            'office_hours' => $validated['office_hours'] ?? null,
            'notice_enabled' => $request->boolean('notice_enabled'),
            'notice_text' => $validated['notice_text'] ?? null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'founded_year' => $validated['founded_year'] ?? null,
            'about_badge' => $validated['about_badge'] ?? null,
            'about_title' => $validated['about_title'] ?? null,
            'about_description' => $validated['about_description'] ?? null,
            'ftp_api_url' => $validated['ftp_api_url'] ?? null,
            'youtube_channel_name' => $validated['youtube_channel_name'] ?? null,
            'youtube_channel_url' => $validated['youtube_channel_url'] ?? null,
            'youtube_playlist_id' => $validated['youtube_playlist_id'] ?? null,
            'show_ftp' => $request->boolean('show_ftp'),
            'show_live_tv' => $request->boolean('show_live_tv'),
            'show_music' => $request->boolean('show_music'),
            'show_newspaper' => $request->boolean('show_newspaper'),
            'show_islamic_video' => $request->boolean('show_islamic_video'),
            'show_islamic_books' => $request->boolean('show_islamic_books'),
        ];

        // Clean custom FTP server rows
        $ftpRows = [];
        foreach (($validated['ftp_custom_servers'] ?? []) as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $url = trim((string) ($row['url'] ?? ''));
            if ($name === '' || $url === '') {
                continue;
            }
            $category = ($row['category'] ?? 'ftp') === 'tv' ? 'tv' : 'ftp';
            $ftpRows[] = [
                'name' => $name,
                'url' => $url,
                'category' => $category,
                'badge' => trim((string) ($row['badge'] ?? '')) ?: ($category === 'tv' ? 'LIVE TV' : 'FTP'),
            ];
        }
        $data['ftp_custom_servers'] = $ftpRows;

        // Clean named support/helpline phone numbers
        $supportNumberRows = [];
        foreach (($validated['support_numbers'] ?? []) as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $phone = trim((string) ($row['phone'] ?? ''));
            if ($phone === '') {
                continue;
            }
            $supportNumberRows[] = [
                'label' => $label !== '' ? $label : 'Support',
                'phone' => $phone,
            ];
        }
        $data['support_numbers'] = $supportNumberRows;

        // Clean Live TV server rows
        $tvRows = [];
        foreach (($validated['live_tv_servers'] ?? []) as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $baseUrl = rtrim(trim((string) ($row['base_url'] ?? '')), '/');
            if ($baseUrl === '') {
                continue;
            }
            $tvRows[] = [
                'label' => $label !== '' ? $label : 'Server '.(count($tvRows) + 1),
                'base_url' => $baseUrl,
            ];
        }
        $data['live_tv_servers'] = $tvRows;

        // Server-side plan guard for Dedicated BDIX Live TV Subdomain
        if (PlanQuotaService::hasFeature($tenant, 'live_tv_subdomain')) {
            $tvOpenMode = ($validated['live_tv_open_mode'] ?? 'portal') === 'subdomain' ? 'subdomain' : 'portal';
            $tvPortalUrl = trim((string) ($validated['live_tv_portal_url'] ?? ''));
            if ($tvPortalUrl !== '' && ! preg_match('#^https?://#i', $tvPortalUrl)) {
                return back()->withErrors(['live_tv_portal_url' => __('Live TV Subdomain URL must start with http:// or https://.')])->withInput();
            }
            $tvPortalUrl = $tvPortalUrl !== '' ? rtrim($tvPortalUrl, '/') : null;

            $data['live_tv_open_mode'] = $tvOpenMode;
            $data['live_tv_portal_url'] = $tvPortalUrl;

            if ((string) ($setting->live_tv_portal_url ?? '') !== (string) ($tvPortalUrl ?? '')) {
                $data['live_tv_dns_status'] = 'pending';
                $data['live_tv_dns_verified_at'] = null;
            }
        } else {
            $data['live_tv_open_mode'] = 'portal';
        }

        // Handle Header / Bengali Logo upload or removal
        if ($request->boolean('remove_portal_logo') && $setting->portal_logo) {
            Storage::disk('public')->delete($setting->portal_logo);
            $data['portal_logo'] = null;
        }
        if ($request->hasFile('portal_logo')) {
            if ($setting->portal_logo) {
                Storage::disk('public')->delete($setting->portal_logo);
            }
            $data['portal_logo'] = $request->file('portal_logo')->store('tenants/portal', 'public');
        }

        // Handle Footer Logo upload or removal
        if ($request->boolean('remove_footer_logo') && $setting->footer_logo) {
            Storage::disk('public')->delete($setting->footer_logo);
            $data['footer_logo'] = null;
        }
        if ($request->hasFile('footer_logo')) {
            if ($setting->footer_logo) {
                Storage::disk('public')->delete($setting->footer_logo);
            }
            $data['footer_logo'] = $request->file('footer_logo')->store('tenants/portal', 'public');
        }

        // Handle Favicon upload or removal
        if ($request->boolean('remove_favicon') && $setting->favicon) {
            Storage::disk('public')->delete($setting->favicon);
            $data['favicon'] = null;
        }
        if ($request->hasFile('favicon')) {
            if ($setting->favicon) {
                Storage::disk('public')->delete($setting->favicon);
            }
            $data['favicon'] = $request->file('favicon')->store('tenants/portal', 'public');
        }

        // Handle Homepage Hero Slides (preserve existing images, handle uploads & cleanup)
        $oldSlideImages = [];
        foreach (($setting->hero_slides ?? []) as $oldSlide) {
            if (!empty($oldSlide['image']) && is_string($oldSlide['image']) && str_starts_with($oldSlide['image'], 'tenants/portal/slides/')) {
                $oldSlideImages[] = $oldSlide['image'];
            }
        }

        $keptSlideImages = [];
        $heroSlides = [];
        $submittedSlides = $request->input('hero_slides', []);
        if (is_array($submittedSlides)) {
            foreach ($submittedSlides as $idx => $slide) {
                $badge = trim((string) ($slide['badge'] ?? ''));
                $titleLine1 = trim((string) ($slide['title_line1'] ?? ''));
                $titleHighlight = trim((string) ($slide['title_highlight'] ?? ''));
                $description = trim((string) ($slide['description'] ?? ''));
                $primaryBtnText = trim((string) ($slide['primary_btn_text'] ?? ''));
                $primaryBtnUrl = trim((string) ($slide['primary_btn_url'] ?? ''));
                $secondaryBtnText = trim((string) ($slide['secondary_btn_text'] ?? ''));
                $secondaryBtnUrl = trim((string) ($slide['secondary_btn_url'] ?? ''));
                $existingImage = trim((string) ($slide['existing_image'] ?? ''));
                $removeImage = !empty($slide['remove_image']);
                $isActive = !empty($slide['is_active']);

                $imagePath = ($existingImage !== '' && in_array($existingImage, $oldSlideImages, true))
                    ? $existingImage
                    : null;
                if ($removeImage) {
                    $imagePath = null;
                }
                if ($request->hasFile("hero_slides.$idx.image")) {
                    $imagePath = $request->file("hero_slides.$idx.image")->store('tenants/portal/slides', 'public');
                }

                // Skip completely empty slide rows
                if (
                    $titleLine1 === '' &&
                    $titleHighlight === '' &&
                    $description === '' &&
                    $imagePath === null
                ) {
                    continue;
                }

                if ($imagePath !== null && str_starts_with($imagePath, 'tenants/portal/slides/')) {
                    $keptSlideImages[] = $imagePath;
                }

                $heroSlides[] = [
                    'badge' => $badge,
                    'title_line1' => $titleLine1,
                    'title_highlight' => $titleHighlight,
                    'description' => $description,
                    'primary_btn_text' => $primaryBtnText,
                    'primary_btn_url' => $primaryBtnUrl,
                    'secondary_btn_text' => $secondaryBtnText,
                    'secondary_btn_url' => $secondaryBtnUrl,
                    'image' => $imagePath,
                    'is_active' => $isActive,
                ];
            }
        }

        // Delete removed/replaced uploaded slide images
        foreach (array_diff($oldSlideImages, $keptSlideImages) as $orphanPath) {
            Storage::disk('public')->delete($orphanPath);
        }

        $data['hero_slides'] = $heroSlides;

        $setting->fill($data)->save();

        // Clear tenant-scoped caches
        Cache::forget('tenant_ftp_cards_'.$tenant->id);
        Cache::forget('tenant_live_tv_channels_'.$tenant->id);
        Cache::forget('flixhub_ftp_cards_v1');
        Cache::forget('bdix_live_tv_channels_v1');

        return redirect()
            ->route('tenant.settings.portal')
            ->with('success', __('Tenant portal settings saved successfully.'));
    }
}
