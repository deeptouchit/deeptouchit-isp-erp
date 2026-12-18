@extends('layouts.public')

@section('title', 'Features | '.($globalSettings['app_name'] ?? 'SomitySoft'))

@section('content')
<x-public.page-header
    eyebrow="Platform Features"
    title="ISP ব্যবসার জন্য পূর্ণাঙ্গ ফিচার"
    description="গ্রাহক ব্যবস্থাপনা, স্বয়ংক্রিয় বিলিং, MikroTik/OLT ইন্টিগ্রেশন এবং অনলাইন পেমেন্ট—সবকিছু এক প্ল্যাটফর্মে।"
/>

<section class="py-10 sm:py-12">
    <div class="public-container">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-7">
            @foreach([
                ['icon' => 'fa-users', 'title' => 'গ্রাহক ও রিসেলার ব্যবস্থাপনা', 'desc' => 'গ্রাহক প্রোফাইল, প্যাকেজ অ্যাসাইনমেন্ট, রিসেলার ওয়ালেট ও কমিশন সেটেলমেন্ট।'],
                ['icon' => 'fa-file-invoice-dollar', 'title' => 'স্বয়ংক্রিয় বিলিং ও ইনভয়েস', 'desc' => 'মাসিক বিল তৈরি, পেমেন্ট কালেকশন, রিসিপ্ট এবং SMS/ইমেইল রিমাইন্ডার।'],
                ['icon' => 'fa-wifi', 'title' => 'MikroTik ও RADIUS ইন্টিগ্রেশন', 'desc' => 'PPP Secret, Hotspot, Queue এবং অটোমেটিক কানেকশন সাসপেনশন/রি-অ্যাক্টিভেশন।'],
                ['icon' => 'fa-sitemap', 'title' => 'OLT ও ONU মনিটরিং', 'desc' => 'OLT, PON পোর্ট এবং ONU স্ট্যাটাস ও পাওয়ার মনিটরিং।'],
                ['icon' => 'fa-credit-card', 'title' => 'অনলাইন পেমেন্ট গেটওয়ে', 'desc' => 'bKash, Nagad এবং গেটওয়ে কলব্যাকের মাধ্যমে অটোমেটিক বিল পরিশোধ।'],
                ['icon' => 'fa-chart-column', 'title' => 'রিপোর্ট ও অডিট লগ', 'desc' => 'আয়-ব্যয়, কালেকশন, SMS লগ এবং সিস্টেম অ্যাক্টিভিটি অডিট।'],
            ] as $item)
                <div class="flex items-start gap-3.5">
                    <span class="w-9 h-9 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-xs shrink-0 mt-0.5">
                        <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">{{ $item['title'] }}</h2>
                        <p class="mt-1 text-xs text-slate-600 leading-relaxed">{{ $item['desc'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
