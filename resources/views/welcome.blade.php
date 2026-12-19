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
                ->take(4)
                ->get();
        }
    } catch (\Throwable $e) {
        $plans = collect();
    }
@endphp

{{-- Hero Section (Reference Composition: 45% Left / 55% Right) --}}
<section class="bg-white border-b border-slate-200/70">
    <div class="public-container pt-6 sm:pt-8 lg:pt-10 pb-8 sm:pb-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            <div class="lg:col-span-5">
                <span class="inline-block px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 text-[11px] font-semibold uppercase tracking-wider mb-3">
                    ISP MANAGEMENT SAAS
                </span>
                <h2 class="text-[24px] sm:text-3xl lg:text-[30px] xl:text-[32px] font-bold text-slate-900 leading-[1.3]">
                    আধুনিক ও সম্পূর্ণ অটোমেটেড ISP ম্যানেজমেন্ট ও বিলিং প্ল্যাটফর্ম
                </h2>
                <p class="mt-3.5 text-sm sm:text-base text-slate-600 leading-relaxed">
                    গ্রাহক ব্যবস্থাপনা, স্বয়ংক্রিয় বিলিং, MikroTik/OLT ইন্টিগ্রেশন এবং অনলাইন পেমেন্ট সংগ্রহ—সবকিছু একটি নির্ভরযোগ্য প্ল্যাটফর্মে।
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="{{ route('plans.index') }}" class="public-btn-primary h-11 px-5 text-sm">
                        <span>Start Free Trial</span>
                        <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('plans.index') }}" class="public-btn-outline h-11 px-5 text-sm">
                        View Plans
                    </a>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium text-slate-700">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fas fa-check text-blue-600 text-[11px]" aria-hidden="true"></i>
                        সাবস্ক্রিপশন ভিত্তিক
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fas fa-check text-blue-600 text-[11px]" aria-hidden="true"></i>
                        দ্রুত সেটআপ
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fas fa-check text-blue-600 text-[11px]" aria-hidden="true"></i>
                        নির্ভরযোগ্য ও নিরাপদ
                    </span>
                </div>
            </div>

            {{-- Product Visual --}}
            <div class="lg:col-span-7 flex justify-center lg:justify-end">
                <img src="{{ asset('images/landing/hero-dashboard.png') }}" alt="ISP Dashboard Preview" class="w-full max-w-[600px] h-auto object-contain block">
            </div>
        </div>
    </div>
</section>

{{-- Core Features (3x2 Card Grid) --}}
<section class="py-12 sm:py-16 bg-gradient-to-b from-pink-50/40 via-white to-pink-50/50">
    <div class="public-container">
        <div class="text-center max-w-2xl mx-auto mb-9 sm:mb-11">
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full border border-pink-200 bg-white text-[#db2777] text-[11px] font-semibold uppercase tracking-wider mb-3">
                <i class="fas fa-layer-group text-[10px]" aria-hidden="true"></i>
                CAPABILITIES
            </span>
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">মূল বৈশিষ্ট্যসমূহ</h2>
            <div class="w-12 h-1 rounded-full bg-gradient-to-r from-pink-500 to-rose-400 mx-auto my-2.5"></div>
            <p class="text-xs sm:text-sm text-slate-600">আপনার ISP ব্যবসা পরিচালনার জন্য প্রয়োজনীয় সবকিছু এক জায়গায়</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
            @foreach([
                ['icon' => 'fa-users', 'title' => 'গ্রাহক ও এরিয়া ব্যবস্থাপনা', 'desc' => 'গ্রাহকের প্রোফাইল, সংযোগ স্ট্যাটাস, প্যাকেজ ও কভারেজ এরিয়া এক জায়গা থেকে পরিচালনা।'],
                ['icon' => 'fa-wifi', 'title' => 'MikroTik ও OLT/ONU অটোমেশন', 'desc' => 'PPPoE, Simple Queue, MikroTik এবং OLT/PON/ONU নেটওয়ার্ক ব্যবস্থাপনা ও সিঙ্ক সহজে নিয়ন্ত্রণ।'],
                ['icon' => 'fa-file-invoice-dollar', 'title' => 'স্বয়ংক্রিয় বিলিং ও ইনভয়েস', 'desc' => 'মাসিক বিল, বকেয়া, ইনভয়েস, রিসিট ও বিলিং কার্যক্রম স্বয়ংক্রিয়ভাবে পরিচালনা।'],
                ['icon' => 'fa-credit-card', 'title' => 'অনলাইন পেমেন্ট ও Quick Pay', 'desc' => 'bKash, SSLCommerz ও কার্ড পেমেন্টের পাশাপাশি লগইন ছাড়াই OTP দিয়ে অনলাইনে বিল পরিশোধ।'],
                ['icon' => 'fa-sitemap', 'title' => 'রিসেলার ও কালেক্টর ব্যবস্থাপনা', 'desc' => 'রিসেলার ওয়ালেট, রিচার্জ, কমিশন, কালেকশন ও ক্যাশ হ্যান্ডওভার সহজে পরিচালনা ও ট্র্যাক করুন।'],
                ['icon' => 'fa-chart-line', 'title' => 'রিপোর্ট, সাপোর্ট ও নোটিফিকেশন', 'desc' => 'Collection, Revenue, BTRC ও MRTG রিপোর্টের পাশাপাশি Support Ticket এবং SMS/Email নোটিফিকেশন।'],
            ] as $feature)
                <div class="relative overflow-hidden bg-white rounded-xl border border-pink-100/90 p-5 sm:p-6 shadow-[0_2px_12px_rgba(219,39,119,0.04)] hover:shadow-[0_6px_20px_rgba(219,39,119,0.08)] transition-shadow">
                    <span class="pointer-events-none absolute -bottom-5 -right-5 w-16 h-16 rounded-full bg-pink-100/60" aria-hidden="true"></span>
                    <div class="relative flex items-start gap-3.5">
                        <span class="w-12 h-12 rounded-xl bg-pink-50 text-[#db2777] flex items-center justify-center text-lg shrink-0">
                            <i class="fas {{ $feature['icon'] }}" aria-hidden="true"></i>
                        </span>
                        <span class="w-px h-10 bg-pink-200/80 shrink-0 mt-1" aria-hidden="true"></span>
                        <div class="min-w-0">
                            <h3 class="text-[15px] font-bold text-slate-900 leading-snug">{{ $feature['title'] }}</h3>
                            <p class="mt-1.5 text-xs text-slate-600 leading-relaxed">{{ $feature['desc'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Featured Plans --}}
<section class="py-12 sm:py-16 bg-gradient-to-b from-slate-50/80 via-white to-blue-50/30 border-t border-slate-200/80">
    <div class="public-container">
        <div class="text-center max-w-2xl mx-auto mb-10 sm:mb-12">
            <span class="inline-flex items-center gap-1.5 px-4 py-1 rounded-full bg-gradient-to-r from-blue-600 to-blue-500 text-white text-[11px] font-semibold uppercase tracking-wider mb-3 shadow-sm">
                <i class="fas fa-layer-group text-[10px]" aria-hidden="true"></i>
                PRICING PLANS
            </span>
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">সাবস্ক্রিপশন প্ল্যান</h2>
            <p class="mt-1.5 text-xs sm:text-sm text-slate-600">আপনার ISP ব্যবসার প্রয়োজন অনুযায়ী বেছে নিন উপযুক্ত প্ল্যান</p>
            <div class="w-12 h-1 rounded-full bg-gradient-to-r from-blue-600 to-sky-400 mx-auto mt-3"></div>
        </div>

        @if($plans->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 items-stretch">
                @foreach($plans as $idx => $plan)
                    <x-public.plan-card :plan="$plan" :index="$idx" />
                @endforeach
            </div>
            <div class="mt-8 text-center">
                <a href="{{ route('plans.index') }}" class="public-btn-outline h-9 px-5 text-xs inline-flex items-center gap-2">
                    <span>সবগুলো প্ল্যান দেখুন</span>
                    <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
                </a>
            </div>
        @endif
    </div>
</section>

{{-- Final CTA --}}
<section class="py-10 sm:py-12 bg-white border-t border-slate-200/80">
    <div class="public-container flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-lg sm:text-xl font-semibold text-slate-900">৩ দিনের ফ্রি ট্রায়াল দিয়ে আজই শুরু করুন</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">আপনার পছন্দের প্ল্যান বেছে নিয়ে মোবাইল OTP ভেরিফিকেশনের মাধ্যমে তাৎক্ষণিক অ্যাক্সেস নিন।</p>
        </div>
        <a href="{{ route('plans.index') }}" class="public-btn-primary h-11 px-5 text-sm shrink-0 self-start sm:self-auto">
            Start Free Trial
        </a>
    </div>
</section>
@endsection
