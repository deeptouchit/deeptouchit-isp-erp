@extends('layouts.public')

@section('title', ($globalSettings['app_name'] ?? 'SomitySoft').' | ISP Management Software')

@push('public_styles')
<style>
    .landing-hero-bg {
        background-color: #eef6ff;
        background-image:
            linear-gradient(90deg, rgba(240, 247, 255, 0.96) 0%, rgba(240, 247, 255, 0.85) 34%, rgba(240, 247, 255, 0) 50%),
            url('{{ asset('images/landing/hero-bg.jpg') }}');
        background-size: cover;
        background-position: right center;
        background-repeat: no-repeat;
    }

    @media (max-width: 1023px) {
        .landing-hero-bg {
            background-image: linear-gradient(180deg, #eff6ff 0%, #f8fbff 100%);
        }
    }
</style>
@endpush

@section('content')
@php
    $plans = collect();
    try {
        if (class_exists(\App\Models\SaasPlan::class)) {
            $plans = \App\Models\SaasPlan::where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->orderBy('customer_limit', 'asc')
                ->take(3)
                ->get();
        }
    } catch (\Throwable $e) {
        $plans = collect();
    }
@endphp

{{-- Hero Section --}}
<section id="hero" class="landing-hero-bg relative border-b border-blue-100/70">
    <div class="public-container py-10 sm:py-14 lg:py-20">
        <div class="max-w-xl">
            <h1 class="text-2xl sm:text-4xl lg:text-[42px] font-extrabold text-slate-900 leading-[1.2] tracking-tight">
                আধুনিক ও সম্পূর্ণ অটোমেটেড
                <span class="text-blue-700">ISP ম্যানেজমেন্ট ও বিলিং</span>
                প্ল্যাটফর্ম
            </h1>

            <p class="mt-4 text-sm sm:text-base text-slate-600 leading-relaxed">
                ISP ব্যবসা পরিচালনা, গ্রাহক ব্যবস্থাপনা, বিলিং, নেটওয়ার্ক মনিটরিং এবং পেমেন্ট সংগ্রহ—সবকিছু এক প্ল্যাটফর্মে, আরও সহজ, দ্রুত ও স্মার্টভাবে।
            </p>

            <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs sm:text-sm font-semibold text-slate-700">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] shrink-0"><i class="fas fa-check" aria-hidden="true"></i></span>
                    <span>স্বয়ংক্রিয় বিলিং ও সংগ্রহ</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] shrink-0"><i class="fas fa-check" aria-hidden="true"></i></span>
                    <span>MikroTik ও OLT ইন্টিগ্রেশন</span>
                </div>
                <div class="flex items-center gap-2 sm:col-span-2">
                    <span class="w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] shrink-0"><i class="fas fa-check" aria-hidden="true"></i></span>
                    <span>গ্রাহক পোর্টাল ও অনলাইন পেমেন্ট</span>
                </div>
            </div>

            <div class="mt-7 flex flex-wrap items-center gap-3">
                <a href="{{ route('plans.index') }}" class="public-btn-primary px-6 py-3 text-sm shadow-md shadow-blue-600/20">
                    <span>Start Free Trial</span>
                    <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
                <a href="{{ route('plans.index') }}" class="public-btn-outline px-5 py-3 text-sm shadow-xs">
                    <span>View Plans</span>
                </a>
            </div>
        </div>

        <div class="mt-8 lg:hidden rounded-2xl overflow-hidden border border-blue-100 shadow-lg">
            <img src="{{ asset('images/landing/hero-bg.jpg') }}" alt="ISP Dashboard Preview" class="w-full h-auto object-cover">
        </div>
    </div>
</section>

{{-- Core Features --}}
<section id="features" class="py-12 sm:py-16 bg-white">
    <div class="public-container">
        <div class="text-center max-w-2xl mx-auto mb-10">
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">মূল বৈশিষ্ট্যসমূহ</h2>
            <p class="mt-1.5 text-xs sm:text-sm text-slate-500">একটি সম্পূর্ণ ISP পরিচালনা প্ল্যাটফর্মে আপনার প্রয়োজনীয় সব কিছু</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
            @foreach([
                ['icon' => 'fa-users', 'color' => 'bg-blue-50 text-blue-600', 'title' => 'গ্রাহক ব্যবস্থাপনা', 'desc' => 'গ্রাহক যোগ, সম্পাদনা, সংযোগ নিয়ন্ত্রণ ও ইতিহাস'],
                ['icon' => 'fa-file-invoice-dollar', 'color' => 'bg-indigo-50 text-indigo-600', 'title' => 'স্বয়ংক্রিয় বিলিং', 'desc' => 'মাসিক বিল তৈরি, SMS ও ইমেইল নোটিফিকেশন'],
                ['icon' => 'fa-wifi', 'color' => 'bg-purple-50 text-purple-600', 'title' => 'MikroTik ইন্টিগ্রেশন', 'desc' => 'PPP, Hotspot, Queue ম্যানেজমেন্ট'],
                ['icon' => 'fa-sitemap', 'color' => 'bg-emerald-50 text-emerald-600', 'title' => 'OLT ও ONU ব্যবস্থাপনা', 'desc' => 'OLT, PON ও ONU মনিটরিং ও নিয়ন্ত্রণ'],
                ['icon' => 'fa-credit-card', 'color' => 'bg-sky-50 text-sky-600', 'title' => 'অনলাইন পেমেন্ট', 'desc' => 'bKash, Nagad, Rocket ও কার্ড পেমেন্ট'],
                ['icon' => 'fa-chart-column', 'color' => 'bg-cyan-50 text-cyan-600', 'title' => 'রিপোর্ট ও বিশ্লেষণ', 'desc' => 'আয়-ব্যয়, গ্রাহক, সংযোগ ও ব্যবহারের বিস্তারিত রিপোর্ট'],
            ] as $feature)
                <div class="rounded-xl border border-slate-200/80 bg-white p-4 text-center shadow-xs hover:shadow-md hover:border-blue-200 transition">
                    <div class="w-11 h-11 mx-auto mb-3 rounded-xl {{ $feature['color'] }} flex items-center justify-center text-lg">
                        <i class="fas {{ $feature['icon'] }}" aria-hidden="true"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">{{ $feature['title'] }}</h3>
                    <p class="mt-1.5 text-[11px] text-slate-500 leading-relaxed">{{ $feature['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Subscription Plans + FAQ --}}
<section id="plans" class="py-12 sm:py-16 bg-slate-50/70 border-t border-slate-200/70">
    <div class="public-container">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            <div class="lg:col-span-7">
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-6 text-center sm:text-left">
                    <div>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">সাবস্ক্রিপশন প্ল্যান</h2>
                        <p class="mt-1 text-xs sm:text-sm text-slate-500">আপনার ব্যবসার আকার অনুযায়ী বেছে নিন উপযুক্ত প্ল্যান</p>
                    </div>
                    <a href="{{ route('plans.index') }}" class="public-btn-outline px-4 py-2 text-xs shrink-0 self-center sm:self-auto">
                        <span>View All Plans</span>
                        <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </div>

                @if($plans->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        @foreach($plans as $idx => $plan)
                            <x-public.plan-card :plan="$plan" :index="$idx" />
                        @endforeach
                    </div>
                @else
                    <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center">
                        <p class="text-sm font-bold text-slate-700">বর্তমানে কোনো সক্রিয় প্ল্যান পাওয়া যায়নি</p>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-5" x-data="{ openFaq: 0 }">
                <div class="mb-6 text-center lg:text-left">
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">সাধারণ প্রশ্ন (FAQ)</h2>
                </div>

                <div class="space-y-2.5">
                    @foreach([
                        ['q' => 'এই সফটওয়্যারটি কার জন্য?', 'a' => 'যেকোনো ছোট, মাঝারি বা বড় ISP, রিসেলার ও ব্রডব্যান্ড সার্ভিস প্রোভাইডারের জন্য এটি তৈরি।'],
                        ['q' => 'MikroTik ও OLT কি সমর্থিত?', 'a' => 'হ্যাঁ, MikroTik RouterOS (PPP/Hotspot/Queue) এবং জনপ্রিয় EPON/GPON OLT সরাসরি ইন্টিগ্রেটেড।'],
                        ['q' => 'অনলাইন পেমেন্টে কি কি আছে?', 'a' => 'bKash, Nagad, Rocket এবং SSLCommerz/কার্ড পেমেন্ট গেটওয়ে সাপোর্ট করে।'],
                        ['q' => '৩ দিনের ফ্রি ট্রায়াল কীভাবে কাজ করে?', 'a' => 'পছন্দের প্ল্যান নির্বাচন করে মোবাইল OTP ভেরিফাই করলেই ৩ দিনের জন্য পূর্ণ ফিচারসহ প্যানেল চালু হয়ে যাবে।'],
                        ['q' => 'প্ল্যান পরিবর্তন করা যাবে কি?', 'a' => 'হ্যাঁ, আপনার ব্যবসার চাহিদা বাড়লে যেকোনো সময় প্ল্যান আপগ্রেড করতে পারবেন।'],
                    ] as $i => $faq)
                        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                            <button type="button" @click="openFaq = openFaq === {{ $i }} ? null : {{ $i }}" class="w-full px-4 py-3 text-left flex items-center justify-between gap-3 text-xs sm:text-sm font-bold text-slate-800 hover:bg-slate-50 transition">
                                <span>{{ $faq['q'] }}</span>
                                <i class="fas text-slate-400 text-xs" :class="openFaq === {{ $i }} ? 'fa-minus' : 'fa-plus'" aria-hidden="true"></i>
                            </button>
                            <div x-show="openFaq === {{ $i }}" x-collapse x-cloak class="px-4 pb-3 text-xs text-slate-600 leading-relaxed border-t border-slate-100 pt-2">
                                {{ $faq['a'] }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
</section>
@endsection
