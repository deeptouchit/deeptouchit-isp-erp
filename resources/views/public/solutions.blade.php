@extends('layouts.public')

@section('title', 'Solutions | '.($globalSettings['app_name'] ?? 'SomitySoft'))

@section('content')
<section class="py-10 sm:py-14">
    <div class="public-container">
        <div class="max-w-2xl mb-10">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold mb-3">ISP Solutions</span>
            <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900">সকল আকারের ISP-এর জন্য সমাধান</h1>
            <p class="mt-2 text-sm text-slate-600">ছোট লোকাল ব্রডব্যান্ড থেকে শুরু করে মাল্টি-রিসেলার ISP অপারেশন পরিচালনা করুন সহজেই।</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach([
                ['title' => 'ISP Management & Billing', 'desc' => 'গ্রাহক অনবোর্ডিং, মাসিক অটো-বিলিং, ডু-ডেট রিমাইন্ডার এবং অনলাইন পেমেন্ট কালেকশন।'],
                ['title' => 'Network Operations (MikroTik & OLT)', 'desc' => 'PPPoE/Hotspot ম্যানেজমেন্ট, RADIUS সিঙ্ক এবং OLT/ONU মনিটরিং।'],
                ['title' => 'Reseller & Commission Management', 'desc' => 'রিসেলার প্যানেল, ওয়ালেট রিচার্জ, কমিশন স্প্লিট এবং হোলসেল ইনভয়েসিং।'],
                ['title' => 'SMS & Customer Self-Care', 'desc' => 'OTP ভেরিফিকেশন, বিল রিমাইন্ডার SMS এবং গ্রাহকদের জন্য অনলাইন বিল পেমেন্ট পোর্টাল।'],
            ] as $sol)
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-lg font-extrabold text-slate-900">{{ $sol['title'] }}</h2>
                    <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $sol['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
