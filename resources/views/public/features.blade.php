@extends('layouts.public')

@section('title', 'Features | '.($globalSettings['app_name'] ?? 'SomitySoft'))

@section('content')
<section class="py-10 sm:py-14">
    <div class="public-container">
        <div class="max-w-2xl mb-10">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold mb-3">Platform Features</span>
            <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900">ISP ব্যবসার জন্য পূর্ণাঙ্গ ফিচার</h1>
            <p class="mt-2 text-sm text-slate-600">গ্রাহক ব্যবস্থাপনা, স্বয়ংক্রিয় বিলিং, MikroTik/OLT ইন্টিগ্রেশন এবং অনলাইন পেমেন্ট—সবকিছু এক প্ল্যাটফর্মে।</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach([
                ['icon' => 'fa-users', 'title' => 'গ্রাহক ও রিসেলার ব্যবস্থাপনা', 'desc' => 'গ্রাহক প্রোফাইল, প্যাকেজ অ্যাসাইনমেন্ট, রিসেলার ওয়ালেট ও কমিশন সেটেলমেন্ট।'],
                ['icon' => 'fa-file-invoice-dollar', 'title' => 'স্বয়ংক্রিয় বিলিং ও ইনভয়েস', 'desc' => 'মাসিক বিল তৈরি, পেমেন্ট কালেকশন, রিসিপ্ট এবং SMS/ইমেইল রিমাইন্ডার।'],
                ['icon' => 'fa-wifi', 'title' => 'MikroTik ও RADIUS ইন্টিগ্রেশন', 'desc' => 'PPP Secret, Hotspot, Queue এবং অটোমেটিক কানেকশন সাসপেনশন/রি-অ্যাক্টিভেশন।'],
                ['icon' => 'fa-sitemap', 'title' => 'OLT ও ONU মনিটরিং', 'desc' => 'OLT, PON পোর্ট এবং ONU স্ট্যাটাস ও পাওয়ার মনিটরিং।'],
                ['icon' => 'fa-credit-card', 'title' => 'অনলাইন পেমেন্ট গেটওয়ে', 'desc' => 'bKash, Nagad এবং গেটওয়ে কলব্যাকের মাধ্যমে অটোমেটিক বিল পরিশোধ।'],
                ['icon' => 'fa-chart-column', 'title' => 'রিপোর্ট ও অডিট লগ', 'desc' => 'আয়-ব্যয়, কালেকশন, SMS লগ এবং সিস্টেম অ্যাক্টিভিটি অডিট।'],
            ] as $item)
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg mb-4">
                        <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
                    </div>
                    <h2 class="text-base font-extrabold text-slate-900">{{ $item['title'] }}</h2>
                    <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $item['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
