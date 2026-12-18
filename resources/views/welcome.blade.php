@extends('layouts.public')

@section('title', ($globalSettings['app_name'] ?? 'SomitySoft').' | ISP Management Software')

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

{{-- Hero Section (Minimal Neutral SaaS) --}}
<section class="bg-slate-50/70 border-b border-slate-200">
    <div class="public-container py-10 sm:py-14 lg:py-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            <div class="lg:col-span-6">
                <p class="text-xs font-semibold uppercase tracking-wider text-blue-600 mb-2.5">ISP Management SaaS</p>
                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-slate-900 leading-snug tracking-tight">
                    আধুনিক ও সম্পূর্ণ অটোমেটেড ISP ম্যানেজমেন্ট ও বিলিং প্ল্যাটফর্ম
                </h1>
                <p class="mt-3 text-sm sm:text-base text-slate-600 leading-relaxed">
                    গ্রাহক ব্যবস্থাপনা, স্বয়ংক্রিয় বিলিং, MikroTik/OLT ইন্টিগ্রেশন এবং অনলাইন পেমেন্ট সংগ্রহ—সবকিছু এক প্ল্যাটফর্মে।
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="{{ route('plans.index') }}" class="public-btn-primary h-10 px-5 text-sm">
                        <span>Start Free Trial</span>
                        <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('plans.index') }}" class="public-btn-outline h-10 px-5 text-sm">
                        View Plans
                    </a>
                </div>
            </div>

            <div class="lg:col-span-6">
                <div class="rounded-xl overflow-hidden border border-slate-200 bg-white">
                    <img src="{{ asset('images/landing/hero-bg.jpg') }}" alt="ISP Dashboard Preview" class="w-full h-auto object-cover">
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Key Capabilities --}}
<section class="py-10 sm:py-14 bg-white">
    <div class="public-container">
        <div class="max-w-xl mb-8">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">মূল বৈশিষ্ট্যসমূহ</h2>
            <p class="mt-1 text-xs sm:text-sm text-slate-500">একটি সম্পূর্ণ ISP পরিচালনা প্ল্যাটফর্মে আপনার প্রয়োজনীয় সব কিছু</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            @foreach([
                ['title' => 'গ্রাহক ব্যবস্থাপনা', 'desc' => 'গ্রাহক যোগ, সম্পাদনা, সংযোগ নিয়ন্ত্রণ ও ইতিহাস।'],
                ['title' => 'স্বয়ংক্রিয় বিলিং', 'desc' => 'মাসিক বিল তৈরি, SMS ও ইমেইল নোটিফিকেশন।'],
                ['title' => 'MikroTik ইন্টিগ্রেশন', 'desc' => 'PPP, Hotspot ও Queue ম্যানেজমেন্ট।'],
                ['title' => 'OLT ও ONU ব্যবস্থাপনা', 'desc' => 'OLT, PON ও ONU মনিটরিং ও নিয়ন্ত্রণ।'],
                ['title' => 'অনলাইন পেমেন্ট', 'desc' => 'bKash, Nagad, Rocket ও কার্ড পেমেন্ট।'],
                ['title' => 'রিপোর্ট ও বিশ্লেষণ', 'desc' => 'আয়-ব্যয়, গ্রাহক, সংযোগ ও ব্যবহারের বিস্তারিত রিপোর্ট।'],
            ] as $feature)
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h3 class="text-sm font-bold text-slate-900">{{ $feature['title'] }}</h3>
                    <p class="mt-1.5 text-xs text-slate-600 leading-relaxed">{{ $feature['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Featured Plans + FAQ --}}
<section class="py-10 sm:py-14 bg-slate-50/70 border-t border-slate-200">
    <div class="public-container">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-7">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900">সাবস্ক্রিপশন প্ল্যান</h2>
                <p class="mt-1 text-xs sm:text-sm text-slate-500">আপনার ব্যবসার আকার অনুযায়ী বেছে নিন উপযুক্ত প্ল্যান</p>
            </div>
            <a href="{{ route('plans.index') }}" class="public-btn-outline h-9 px-4 text-xs self-start sm:self-auto">
                <span>View All Plans</span>
                <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
            </a>
        </div>

        @if($plans->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($plans as $idx => $plan)
                    <x-public.plan-card :plan="$plan" :index="$idx" />
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
