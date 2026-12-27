<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\TenantPortalSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class TithiPortalSettingSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::query()
            ->where('custom_domain', 'like', '%tithidigital%')
            ->orWhere('domain', 'like', '%tithidigital%')
            ->orWhere('slug', 'like', '%tithi%')
            ->orderBy('id')
            ->first();

        if (! $tenant) {
            $this->command?->warn('Tithi Digital tenant not found.');
            return;
        }

        // Copy existing static logo and slide images into public storage so admin previews work immediately
        $logoTarget = 'tenants/portal/bnlogo.png';
        $logoSource = public_path('images/tenant-portal/bnlogo.png');
        if (File::exists($logoSource)) {
            Storage::disk('public')->put($logoTarget, File::get($logoSource));
        }

        $slideFiles = ['01.png', '02.png', '03.png', '04.png', '05.png'];
        $slidePaths = [];
        foreach ($slideFiles as $file) {
            $source = public_path('images/tenant-portal/' . $file);
            $target = 'tenants/portal/slides/' . $file;
            if (File::exists($source)) {
                Storage::disk('public')->put($target, File::get($source));
                $slidePaths[$file] = $target;
            } else {
                $slidePaths[$file] = null;
            }
        }

        $heroSlides = [
            [
                'badge' => 'রেফারেল অফার',
                'title_line1' => 'বন্ধুদের রেফার করুন',
                'title_highlight' => '২০০ টাকা ক্যাশ পান',
                'description' => 'আপনার বন্ধুদের তিথি ডিজিটাল কমিউনিকেশন-এ আমন্ত্রণ জানান। আপনার রেফার করা বন্ধু যুক্ত হলে আপনি পাবেন ২০০ টাকা ক্যাশ রিওয়ার্ড!',
                'primary_btn_text' => 'বন্ধুকে রেফার করুন',
                'primary_btn_url' => '/new-connection',
                'secondary_btn_text' => 'কীভাবে কাজ করে',
                'secondary_btn_url' => '/about',
                'image' => $slidePaths['01.png'],
                'is_active' => true,
            ],
            [
                'badge' => 'হোম ইন্টারনেট',
                'title_line1' => 'অত্যন্ত দ্রুত এবং নির্ভরযোগ্য',
                'title_highlight' => 'হোম ইন্টারনেট',
                'description' => 'আপনার বাড়ির জন্য উচ্চ-গতির ফাইবার ইন্টারনেট উপভোগ করুন। ঝামেলাহীন ব্রাউজিং, বাফারলেস ভিডিও স্ট্রিমিং এবং অনলাইন ক্লাসের জন্য উপযুক্ত।',
                'primary_btn_text' => 'প্যাকেজসমূহ দেখুন',
                'primary_btn_url' => '/packages',
                'secondary_btn_text' => '',
                'secondary_btn_url' => '',
                'image' => $slidePaths['02.png'],
                'is_active' => true,
            ],
            [
                'badge' => 'গেমিং ইন্টারনেট',
                'title_line1' => 'ল্যাগ ছাড়াই গেম খেলুন',
                'title_highlight' => 'গেমিং ইন্টারনেট',
                'description' => 'গেম সার্ভারগুলোতে আল্ট্রা-লো পিং, জিরো প্যাকেট লস এবং অত্যন্ত দ্রুত কানেকশন পান। কোনো ল্যাগ বা বিঘ্ন ছাড়াই গেমিং উপভোগ করুন।',
                'primary_btn_text' => 'প্যাকেজসমূহ দেখুন',
                'primary_btn_url' => '/packages',
                'secondary_btn_text' => '',
                'secondary_btn_url' => '',
                'image' => $slidePaths['03.png'],
                'is_active' => true,
            ],
            [
                'badge' => 'কর্পোরেট ইন্টারনেট',
                'title_line1' => 'ব্যবসার জন্য নির্ভরযোগ্য',
                'title_highlight' => 'কর্পোরেট ইন্টারনেট',
                'description' => 'অফিস ও কর্পোরেট প্রতিষ্ঠানের জন্য ডেডিকেটেড ব্যান্ডউইথ, রিয়েল আইপি এবং ৯৯.৯% আপটাইম গ্যারান্টি।',
                'primary_btn_text' => 'সার্ভিসসমূহ দেখুন',
                'primary_btn_url' => '/services',
                'secondary_btn_text' => 'যোগাযোগ করুন',
                'secondary_btn_url' => '/contact',
                'image' => $slidePaths['04.png'],
                'is_active' => true,
            ],
            [
                'badge' => 'সেলফ কেয়ার ও বিল পেমেন্ট',
                'title_line1' => 'দ্রুত ও সহজ',
                'title_highlight' => 'অনলাইন বিল পেমেন্ট',
                'description' => 'ঘরে বসেই নিরাপদ পেমেন্ট গেটওয়ের মাধ্যমে আপনার ইন্টারনেট বিল পরিশোধ করুন এবং তাৎক্ষণিক অটো-রিনিউয়াল সুবিধা নিন।',
                'primary_btn_text' => 'বিল পেমেন্ট করুন',
                'primary_btn_url' => '/payment/online',
                'secondary_btn_text' => '',
                'secondary_btn_url' => '',
                'image' => $slidePaths['05.png'],
                'is_active' => true,
            ],
        ];

        $existing = TenantPortalSetting::where('tenant_id', $tenant->id)->first();

        TenantPortalSetting::updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'brand_name_bn' => 'তিথি ডিজিটাল কমিউনিকেশন',
                'tagline' => 'দ্রুতগতির ফাইবার ব্রডব্যান্ড ইন্টারনেট',
                'accent_color' => '#fdbc1f',
                'portal_logo' => File::exists($logoSource) ? $logoTarget : $existing?->portal_logo,
                'footer_logo' => File::exists($logoSource) ? $logoTarget : $existing?->footer_logo,
                'hero_slides' => $heroSlides,
                'portal_phone' => $tenant->phone ?: $existing?->portal_phone,
                'portal_email' => $tenant->email ?: $existing?->portal_email,
                'portal_address' => $tenant->address ?: $existing?->portal_address,
                'footer_description' => 'দ্রুতগতির ফাইবার ব্রডব্যান্ড, স্থিতিশীল সংযোগ এবং ২৪/৭ নির্ভরযোগ্য কাস্টমার সাপোর্ট।',
                'meta_title' => 'তিথি ডিজিটাল কমিউনিকেশন — দ্রুতগতির ফাইবার ইন্টারনেট',
                'meta_description' => 'দ্রুতগতির ফাইবার ব্রডব্যান্ড, স্থিতিশীল সংযোগ এবং ২৪/৭ নির্ভরযোগ্য কাস্টমার সাপোর্ট।',
                'founded_year' => '২০০৫',
                'about_badge' => '২০০৫ সাল থেকে ঐতিহ্যবাহী দুর্গাহাটায় বিশ্বস্ত সেবা',
                'about_title' => 'এক ছাদের নিচে সকল ডিজিটাল সমাধান',
                'about_description' => '২০০৫ সাল থেকে ঐতিহ্যবাহী দুর্গাহাটায় তিথি ডিজিটাল কমিউনিকেশন নিরবচ্ছিন্নভাবে আইটি সাপোর্ট ও ডিজিটাল সেবা দিয়ে আসছে। কেবল নেটওয়ার্কের পাশাপাশি উচ্চ-গতির ফাইবার ইন্টারনেট, ডিজিটাল স্টুডিও, কম্পিউটার কম্পোজ এবং ফটোকপি সেবার মাধ্যমে আমরা এলাকার মানুষের দৈনন্দিন ডিজিটাল চাহিদা পূরণ করে যাচ্ছি।',
                'ftp_api_url' => 'https://ftp.flixhub.net/api/cards',
                'ftp_custom_servers' => $existing?->ftp_custom_servers ?? [],
                'live_tv_servers' => [
                    ['label' => 'Server 1', 'base_url' => 'http://10.99.99.99'],
                    ['label' => 'Server 2', 'base_url' => 'http://172.20.5.50'],
                ],
                'live_tv_portal_url' => $existing?->live_tv_portal_url ?: 'http://tv.tithidigital.com',
                'live_tv_open_mode' => $existing?->live_tv_open_mode ?: 'portal',
                'youtube_channel_name' => 'Hezbut Tawheed',
                'youtube_playlist_id' => 'UUSCJ8zB-CPD0H5P3R67HzCw',
                'show_ftp' => true,
                'show_live_tv' => true,
                'show_music' => true,
                'show_newspaper' => true,
                'show_islamic_video' => true,
                'show_islamic_books' => true,
            ]
        );

        Cache::forget('tenant_ftp_cards_' . $tenant->id);
        Cache::forget('tenant_live_tv_channels_' . $tenant->id);

        $this->command?->info("Seeded tenant portal settings for tenant #{$tenant->id} ({$tenant->name}).");
    }
}
