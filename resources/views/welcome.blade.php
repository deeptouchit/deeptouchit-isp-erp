@extends('layouts.base')

@section('title', ($globalSettings['app_name'] ?? 'SomitySoft').' | ISP Management Software')

@push('styles')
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

    .landing-footer-bg {
        background: linear-gradient(135deg, #0b3366 0%, #07244a 100%);
    }
</style>
@endpush

@section('body')
@php
    $brandName = trim((string) ($globalSettings['app_name'] ?? 'SomitySoft')) ?: 'SomitySoft';
    $shortName = trim((string) ($globalSettings['app_short_name'] ?? 'ISP Management Software')) ?: 'ISP Management Software';
    $supportEmail = trim((string) ($globalSettings['support_email'] ?? 'support@ispsoftware.com')) ?: 'support@ispsoftware.com';
    $supportPhone = trim((string) ($globalSettings['support_phone'] ?? '+880 1712-345678')) ?: '+880 1712-345678';
    $companyAddress = trim((string) ($globalSettings['company_address'] ?? 'Bogura, Bangladesh')) ?: 'Bogura, Bangladesh';
    $footerText = trim((string) ($globalSettings['footer_copyright_text'] ?? 'ISP Management Software. All rights reserved.')) ?: 'ISP Management Software. All rights reserved.';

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

<div class="min-h-screen bg-[#f8fafc] text-slate-800 antialiased overflow-x-hidden" x-data="{ mobileMenu: false }">

    {{-- Top Navigation --}}
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/80">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 h-16 sm:h-[72px] flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 shrink-0">
                @if(!empty($globalSettings['app_logo']))
                    <img src="{{ $globalSettings['app_logo'] }}" alt="{{ $brandName }}" class="h-9 sm:h-10 max-w-[170px] object-contain">
                @else
                    <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-600 to-cyan-500 text-white flex items-center justify-center font-black text-base shadow-sm">
                        <i class="fas fa-network-wired"></i>
                    </span>
                    <span class="leading-tight">
                        <span class="block text-sm sm:text-base font-extrabold text-slate-900">{{ $brandName }}</span>
                        <span class="block text-[10px] font-semibold text-blue-600">{{ $shortName }}</span>
                    </span>
                @endif
            </a>

            <nav class="hidden md:flex items-center gap-7 text-sm font-semibold text-slate-600" aria-label="Primary navigation">
                <a href="#hero" class="text-blue-600 border-b-2 border-blue-600 pb-0.5">Home</a>
                <a href="#features" class="hover:text-blue-600 transition">Features</a>
                <a href="#plans" class="hover:text-blue-600 transition">Plans</a>
                <a href="#contact" class="hover:text-blue-600 transition">Contact</a>
            </nav>

            <div class="hidden md:flex items-center gap-2.5">
                <a href="{{ route('tenant.login') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs sm:text-sm font-bold hover:border-blue-500 hover:text-blue-600 transition">
                    <i class="far fa-user text-xs"></i>
                    <span>Login</span>
                </a>
                <a href="#plans" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 text-white text-xs sm:text-sm font-bold shadow-sm hover:from-blue-700 hover:to-blue-800 transition">
                    <span>Get Started</span>
                    <i class="fas fa-arrow-right text-[11px]"></i>
                </a>
            </div>

            <button type="button" @click="mobileMenu = !mobileMenu" class="md:hidden p-2 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50" aria-label="Toggle Menu">
                <i class="fas" :class="mobileMenu ? 'fa-times' : 'fa-bars'"></i>
            </button>
        </div>

        {{-- Mobile Nav Drawer --}}
        <div x-show="mobileMenu" x-cloak x-transition class="md:hidden border-t border-slate-100 bg-white px-4 py-3 space-y-2">
            <a href="#hero" @click="mobileMenu = false" class="block py-1.5 text-sm font-semibold text-blue-600">Home</a>
            <a href="#features" @click="mobileMenu = false" class="block py-1.5 text-sm font-semibold text-slate-700">Features</a>
            <a href="#plans" @click="mobileMenu = false" class="block py-1.5 text-sm font-semibold text-slate-700">Plans</a>
            <a href="#contact" @click="mobileMenu = false" class="block py-1.5 text-sm font-semibold text-slate-700">Contact</a>
            <div class="pt-2 flex items-center gap-2">
                <a href="{{ route('tenant.login') }}" class="flex-1 text-center py-2 rounded-lg border border-slate-300 text-xs font-bold text-slate-700">Login</a>
                <a href="#plans" @click="mobileMenu = false" class="flex-1 text-center py-2 rounded-lg bg-blue-600 text-xs font-bold text-white">Get Started</a>
            </div>
        </div>
    </header>

    {{-- Hero Section (2nd Image as Background) --}}
    <section id="hero" class="landing-hero-bg relative border-b border-blue-100/70">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10 sm:py-14 lg:py-20">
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
                        <span class="w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] shrink-0"><i class="fas fa-check"></i></span>
                        <span>স্বয়ংক্রিয় বিলিং ও সংগ্রহ</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] shrink-0"><i class="fas fa-check"></i></span>
                        <span>MikroTik ও OLT ইন্টিগ্রেশন</span>
                    </div>
                    <div class="flex items-center gap-2 sm:col-span-2">
                        <span class="w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] shrink-0"><i class="fas fa-check"></i></span>
                        <span>গ্রাহক পোর্টাল ও অনলাইন পেমেন্ট</span>
                    </div>
                </div>

                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="#plans" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 text-white text-sm font-bold shadow-md shadow-blue-600/20 hover:from-blue-700 hover:to-blue-800 transition">
                        <span>Get Started</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                    <a href="{{ route('tenant.login') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white border border-slate-300 text-slate-700 text-sm font-bold shadow-xs hover:border-blue-500 hover:text-blue-600 transition">
                        <i class="far fa-circle-play text-blue-600"></i>
                        <span>Live Demo</span>
                    </a>
                </div>
            </div>

            {{-- Mobile Hero Image Preview --}}
            <div class="mt-8 lg:hidden rounded-2xl overflow-hidden border border-blue-100 shadow-lg">
                <img src="{{ asset('images/landing/hero-bg.jpg') }}" alt="ISP Dashboard Preview" class="w-full h-auto object-cover">
            </div>
        </div>
    </section>

    {{-- Core Features (মূল বৈশিষ্ট্যসমূহ) --}}
    <section id="features" class="py-12 sm:py-16 bg-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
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
                            <i class="fas {{ $feature['icon'] }}"></i>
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
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                {{-- Left: Subscription Plans --}}
                <div class="lg:col-span-7">
                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-6 text-center sm:text-left">
                        <div>
                            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">সাবস্ক্রিপশন প্ল্যান</h2>
                            <p class="mt-1 text-xs sm:text-sm text-slate-500">আপনার ব্যবসার আকার অনুযায়ী বেছে নিন উপযুক্ত প্ল্যান</p>
                        </div>
                        <a href="{{ route('plans.index') }}" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg border border-blue-200 bg-white text-blue-700 text-xs font-bold hover:bg-blue-50 transition shrink-0 self-center sm:self-auto">
                            <span>View All</span>
                            <i class="fas fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        @if($plans->isNotEmpty())
                            @foreach($plans as $idx => $plan)
                                @php
                                    $isPopular = (bool) ($plan->is_popular ?? ($idx === 1));
                                    $planFeatures = is_array($plan->features) && count($plan->features) > 0
                                        ? array_slice($plan->features, 0, 4)
                                        : array_values(array_filter([
                                            $plan->customer_limit ? 'সর্বোচ্চ '.number_format((int) $plan->customer_limit).' গ্রাহক' : 'আনলিমিটেড গ্রাহক',
                                            $plan->sms_parts_per_cycle ? number_format((int) $plan->sms_parts_per_cycle).' ফ্রি SMS / সাইকেল' : 'SMS ও ইমেইল নোটিফিকেশন',
                                            $plan->allow_radius ? 'MikroTik + RADIUS অটোমেশন' : 'MikroTik ইন্টিগ্রেশন',
                                            $plan->allow_snmp_monitoring ? 'OLT / SNMP মনিটরিং' : 'অনলাইন পেমেন্ট ও বিলিং',
                                        ]));
                                @endphp
                                <div class="relative rounded-2xl bg-white p-5 flex flex-col justify-between {{ $isPopular ? 'border-2 border-blue-600 shadow-lg shadow-blue-600/10' : 'border border-slate-200 shadow-xs' }}">
                                    @if($isPopular)
                                        <span class="absolute -top-3 right-4 px-3 py-0.5 rounded-full bg-blue-600 text-white text-[10px] font-bold">জনপ্রিয়</span>
                                    @endif
                                    <div>
                                        <div class="flex items-center gap-2.5 mb-3">
                                            <span class="w-9 h-9 rounded-full {{ $isPopular ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-600' }} flex items-center justify-center text-sm">
                                                <i class="fas {{ $isPopular ? 'fa-crown' : ($idx === 0 ? 'fa-user' : 'fa-users') }}"></i>
                                            </span>
                                            <div>
                                                <h3 class="text-base font-extrabold text-slate-900">{{ $plan->name }}</h3>
                                                <p class="text-[11px] text-slate-500">{{ $plan->customer_limit ? 'সর্বোচ্চ '.number_format((int) $plan->customer_limit).' গ্রাহক' : 'আনলিমিটেড গ্রাহক' }}</p>
                                            </div>
                                        </div>
                                        <div class="mb-4 pb-3 border-b border-slate-100">
                                            <span class="text-2xl font-extrabold text-slate-900">@currency($plan->monthly_price)</span>
                                            <span class="text-xs text-slate-500">/ মাস</span>
                                        </div>
                                        <ul class="space-y-2 text-xs text-slate-600 mb-5">
                                            @foreach($planFeatures as $f)
                                                <li class="flex items-center gap-2"><i class="fas fa-check text-emerald-500 text-[10px]"></i><span>{{ is_string($f) ? $f : '' }}</span></li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <a href="{{ route('plans.show', $plan->slug ?: $plan->id) }}" class="block w-full text-center py-2.5 rounded-lg text-xs font-bold transition {{ $isPopular ? 'bg-blue-600 text-white hover:bg-blue-700' : 'border border-slate-300 text-slate-700 hover:border-blue-600 hover:text-blue-600' }}">
                                        এই প্ল্যানটি নিন
                                    </a>
                                </div>
                            @endforeach
                        @else
                            @foreach([
                                ['name' => 'Starter', 'sub' => 'ছোট ISP-এর জন্য উপযুক্ত', 'price' => 1500, 'popular' => false, 'icon' => 'fa-user', 'features' => ['সর্বোচ্চ ১,০০০ গ্রাহক', 'বেসিক বিলিং ও সংগ্রহ', 'MikroTik ইন্টিগ্রেশন', 'ইমেইল ও SMS নোটিফিকেশন']],
                                ['name' => 'Professional', 'sub' => 'মাঝারি ISP-এর জন্য সেরা', 'price' => 3000, 'popular' => true, 'icon' => 'fa-crown', 'features' => ['সর্বোচ্চ ৫,০০০ গ্রাহক', 'উন্নত বিলিং ও পেমেন্ট', 'MikroTik + OLT ব্যবস্থাপনা', 'গ্রাহক পোর্টাল ও সাপোর্ট সিস্টেম']],
                                ['name' => 'Business', 'sub' => 'বড় ISP ও একাধিক ব্রাঞ্চের জন্য', 'price' => 5000, 'popular' => false, 'icon' => 'fa-users', 'features' => ['সর্বোচ্চ ১৫,০০০ গ্রাহক', 'হাই-স্পিড বিলিং ও অটোমেশন', 'পূর্ণ নেটওয়ার্ক ব্যবস্থাপনা', 'অগ্রাধিকার ভিত্তিক সাপোর্ট']],
                            ] as $plan)
                                <div class="relative rounded-2xl bg-white p-5 flex flex-col justify-between {{ $plan['popular'] ? 'border-2 border-blue-600 shadow-lg shadow-blue-600/10' : 'border border-slate-200 shadow-xs' }}">
                                    @if($plan['popular'])
                                        <span class="absolute -top-3 right-4 px-3 py-0.5 rounded-full bg-blue-600 text-white text-[10px] font-bold">জনপ্রিয়</span>
                                    @endif
                                    <div>
                                        <div class="flex items-center gap-2.5 mb-3">
                                            <span class="w-9 h-9 rounded-full {{ $plan['popular'] ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-600' }} flex items-center justify-center text-sm">
                                                <i class="fas {{ $plan['icon'] }}"></i>
                                            </span>
                                            <div>
                                                <h3 class="text-base font-extrabold text-slate-900">{{ $plan['name'] }}</h3>
                                                <p class="text-[11px] text-slate-500">{{ $plan['sub'] }}</p>
                                            </div>
                                        </div>
                                        <div class="mb-4 pb-3 border-b border-slate-100">
                                            <span class="text-2xl font-extrabold text-slate-900">@currency($plan['price'])</span>
                                            <span class="text-xs text-slate-500">/ মাস</span>
                                        </div>
                                        <ul class="space-y-2 text-xs text-slate-600 mb-5">
                                            @foreach($plan['features'] as $f)
                                                <li class="flex items-center gap-2"><i class="fas fa-check text-emerald-500 text-[10px]"></i><span>{{ $f }}</span></li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <a href="{{ route('tenant.login') }}" class="block w-full text-center py-2.5 rounded-lg text-xs font-bold transition {{ $plan['popular'] ? 'bg-blue-600 text-white hover:bg-blue-700' : 'border border-slate-300 text-slate-700 hover:border-blue-600 hover:text-blue-600' }}">
                                        এই প্ল্যানটি নিন
                                    </a>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>

                {{-- Right: FAQ Accordion --}}
                <div class="lg:col-span-5" x-data="{ openFaq: 0 }">
                    <div class="mb-6 text-center lg:text-left">
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">সাধারণ প্রশ্ন (FAQ)</h2>
                    </div>

                    <div class="space-y-2.5">
                        @foreach([
                            ['q' => 'এই সফটওয়্যারটি কার জন্য?', 'a' => 'যেকোনো ছোট, মাঝারি বা বড় ISP, রিসেলার ও ব্রডব্যান্ড সার্ভিস প্রোভাইডারের জন্য এটি তৈরি।'],
                            ['q' => 'MikroTik ও OLT কি সমর্থিত?', 'a' => 'হ্যাঁ, MikroTik RouterOS (PPP/Hotspot/Queue) এবং জনপ্রিয় EPON/GPON OLT সরাসরি ইন্টিগ্রেটেড।'],
                            ['q' => 'অনলাইন পেমেন্টে কি কি আছে?', 'a' => 'bKash, Nagad, Rocket এবং SSLCommerz/কার্ড পেমেন্ট গেটওয়ে সাপোর্ট করে।'],
                            ['q' => 'ডেমো কি ব্যবহার করা যাবে?', 'a' => 'হ্যাঁ, উপরের Live Demo বাটনে ক্লিক করে অথবা আমাদের সাপোর্টে যোগাযোগ করে ডেমো দেখতে পারবেন।'],
                            ['q' => 'প্ল্যান পরিবর্তন করা যাবে কি?', 'a' => 'হ্যাঁ, আপনার ব্যবসার চাহিদা বাড়লে যেকোনো সময় প্ল্যান আপগ্রেড করতে পারবেন।'],
                        ] as $i => $faq)
                            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                                <button type="button" @click="openFaq = openFaq === {{ $i }} ? null : {{ $i }}" class="w-full px-4 py-3 text-left flex items-center justify-between gap-3 text-xs sm:text-sm font-bold text-slate-800 hover:bg-slate-50 transition">
                                    <span>{{ $faq['q'] }}</span>
                                    <i class="fas text-slate-400 text-xs" :class="openFaq === {{ $i }} ? 'fa-minus' : 'fa-plus'"></i>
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

    {{-- Footer --}}
    <footer id="contact" class="landing-footer-bg text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                <div>
                    <div class="flex items-center gap-2.5 mb-3">
                        @if(!empty($globalSettings['app_logo']))
                            <img src="{{ $globalSettings['app_logo'] }}" alt="{{ $brandName }}" class="h-8 max-w-[160px] object-contain brightness-0 invert">
                        @else
                            <span class="text-lg font-extrabold">{{ $brandName }}</span>
                        @endif
                    </div>
                    <p class="text-xs text-blue-100/80 leading-relaxed">
                        ISP ব্যবসার জন্য একটি আধুনিক, নিরাপদ এবং সম্পূর্ণ অটোমেটেড ম্যানেজমেন্ট ও বিলিং সমাধান।
                    </p>
                </div>

                <div>
                    <h4 class="text-sm font-bold mb-3">গুরুত্বপূর্ণ লিংক</h4>
                    <ul class="space-y-2 text-xs text-blue-100/80">
                        <li><a href="#hero" class="hover:text-white transition">Home</a></li>
                        <li><a href="#features" class="hover:text-white transition">Features</a></li>
                        <li><a href="#plans" class="hover:text-white transition">Plans</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-sm font-bold mb-3">সাপোর্ট</h4>
                    <ul class="space-y-2 text-xs text-blue-100/80">
                        <li><a href="#contact" class="hover:text-white transition">Contact</a></li>
                        <li><a href="{{ route('tenant.login') }}" class="hover:text-white transition">Tenant Login</a></li>
                        <li><a href="{{ route('owner.login') }}" class="hover:text-white transition">Owner Console</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-sm font-bold mb-3">যোগাযোগ করুন</h4>
                    <ul class="space-y-2 text-xs text-blue-100/80">
                        <li class="flex items-center gap-2"><i class="fas fa-phone text-blue-300"></i><span>{{ $supportPhone }}</span></li>
                        <li class="flex items-center gap-2"><i class="fas fa-envelope text-blue-300"></i><span>{{ $supportEmail }}</span></li>
                        <li class="flex items-center gap-2"><i class="fas fa-location-dot text-blue-300"></i><span>{{ $companyAddress }}</span></li>
                    </ul>
                </div>
            </div>

            <div class="mt-8 pt-6 border-t border-white/15 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-blue-100/75">
                <span>&copy; {{ date('Y') }} {{ $brandName }}. {{ $footerText }}</span>
                <span>A Complete Solution for ISP Business</span>
            </div>
        </div>
    </footer>

</div>
@endsection
