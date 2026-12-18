@extends('layouts.public')

@section('title', 'Solutions | '.($globalSettings['app_name'] ?? 'SomitySoft'))

@section('content')
<x-public.page-header
    eyebrow="ISP Solutions"
    title="সকল আকারের ISP-এর জন্য সমাধান"
    description="ছোট লোকাল ব্রডব্যান্ড থেকে শুরু করে মাল্টি-রিসেলার ISP অপারেশন পরিচালনা করুন সহজেই।"
/>

<section class="py-10 sm:py-12">
    <div class="public-container">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach([
                ['title' => 'ISP Management & Billing', 'desc' => 'গ্রাহক অনবোর্ডিং, মাসিক অটো-বিলিং, ডু-ডেট রিমাইন্ডার এবং অনলাইন পেমেন্ট কালেকশন।'],
                ['title' => 'Network Operations (MikroTik & OLT)', 'desc' => 'PPPoE/Hotspot ম্যানেজমেন্ট, RADIUS সিঙ্ক এবং OLT/ONU মনিটরিং।'],
                ['title' => 'Reseller & Commission Management', 'desc' => 'রিসেলার প্যানেল, ওয়ালেট রিচার্জ, কমিশন স্প্লিট এবং হোলসেল ইনভয়েসিং।'],
                ['title' => 'SMS & Customer Self-Care', 'desc' => 'OTP ভেরিফিকেশন, বিল রিমাইন্ডার SMS এবং গ্রাহকদের জন্য অনলাইন বিল পেমেন্ট পোর্টাল।'],
            ] as $sol)
                <div class="rounded-xl border border-slate-200 bg-white p-6">
                    <h2 class="text-base font-semibold text-slate-900">{{ $sol['title'] }}</h2>
                    <p class="mt-1.5 text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $sol['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
