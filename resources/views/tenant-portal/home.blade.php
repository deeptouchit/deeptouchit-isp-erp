@extends('tenant-portal.layouts.app')

@section('title', __('হোম') . ' - ' . $brandName)

@push('styles')
<style>
    html, body {
        overflow-x: hidden;
        max-width: 100%;
    }
    .pkg-slide {
        flex: 0 0 100%;
        min-width: 0;
        padding: 14px 4px;
        box-sizing: border-box;
    }
    @media (min-width: 640px) {
        .pkg-slide {
            flex: 0 0 50%;
            padding: 14px 8px;
        }
    }
    @media (min-width: 1024px) {
        .pkg-slide {
            flex: 0 0 25%;
            padding: 14px 10px;
        }
    }
    .pkg-card {
        border-radius: 24px;
        transition: transform 0.22s ease-out, border-color 0.22s ease-out, box-shadow 0.22s ease-out;
    }
    .pkg-card:hover {
        transform: translateY(-6px) scale(1.01);
        border-color: rgba(251, 191, 36, 0.75) !important;
        box-shadow: 0 20px 44px -8px rgba(254, 199, 65, 0.28) !important;
        z-index: 20;
    }
    .pkg-nav-btn {
        opacity: 0;
        transform: translateY(-50%) scale(0.85);
        transition: opacity 0.25s ease, transform 0.25s ease, background-color 0.2s ease;
    }
    .pkg-carousel-wrap:hover .pkg-nav-btn {
        opacity: 1;
        transform: translateY(-50%) scale(1.08);
    }
    @media (max-width: 1023px) {
        .pkg-nav-btn {
            opacity: 0.92;
            transform: translateY(-50%) scale(1);
        }
        #pkg-prev { left: 4px !important; }
        #pkg-next { right: 4px !important; }
    }
    .feature-card {
        border-radius: 16px;
        background: rgba(255, 253, 245, 0.92);
        border: 1px solid #fef3c7;
        transition: transform 0.22s ease-out, border-color 0.22s ease-out, box-shadow 0.22s ease-out;
    }
    .feature-card:hover {
        transform: translateY(-6px);
        border-color: rgba(251, 191, 36, 0.75);
        box-shadow: 0 18px 38px -8px rgba(253, 188, 35, 0.25);
    }

    /* Speed Finder (#speed-matcher) */
    .sf-section {
        position: relative;
        overflow: hidden;
        padding: 56px 16px 64px 16px;
        border-top: 1px solid #fef3c7;
        background: linear-gradient(180deg, #ffffff 0%, #fffdf8 50%, #ffffff 100%);
    }
    .sf-header {
        text-align: center;
        max-width: 560px;
        margin: 0 auto 32px auto;
    }
    .sf-badge {
        display: inline-flex;
        align-items: center;
        padding: 5px 14px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.6px;
        color: #b45309;
        background: rgba(253, 188, 31, 0.14);
        border: 1px solid rgba(253, 188, 31, 0.35);
        margin-bottom: 12px;
    }
    .sf-title {
        font-size: 30px;
        font-weight: 800;
        line-height: 1.2;
        color: #1a1a1a;
        margin: 0 0 8px 0;
    }
    .sf-subtitle {
        font-size: 14px;
        line-height: 1.6;
        color: #525252;
        margin: 0 auto;
        max-width: 460px;
    }
    .sf-card {
        position: relative;
        z-index: 2;
        max-width: 896px;
        margin: 0 auto;
        padding: 20px;
        border-radius: 24px;
        background: rgba(255, 255, 255, 0.92);
        border: 1px solid rgba(226, 232, 240, 0.85);
        box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.14);
        display: flex;
        flex-direction: column;
        gap: 24px;
        box-sizing: border-box;
    }
    @media (min-width: 640px) {
        .sf-card {
            padding: 28px;
            border-radius: 32px;
        }
    }
    .sf-step-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 16px;
        font-weight: 800;
        color: #1a1a1a;
        margin: 0 0 10px 0;
    }
    .sf-step-title svg {
        width: 17px;
        height: 17px;
        color: #fdbc1f;
        flex-shrink: 0;
    }
    .sf-devices-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 8px;
    }
    @media (min-width: 640px) {
        .sf-devices-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    .sf-device-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 12px 10px;
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.9);
        color: #525252;
        cursor: pointer;
        transition: all 0.2s ease;
        text-align: center;
    }
    .sf-device-btn:hover {
        background: #f8fafc;
        border-color: #fde68a;
    }
    .sf-device-btn.active {
        background: #fdbc1f;
        border-color: #fdbc1f;
        color: #1a1a1a;
        transform: scale(1.02);
        box-shadow: 0 6px 14px -2px rgba(253, 188, 31, 0.35);
    }
    .sf-device-label {
        font-size: 13px;
        font-weight: 800;
        line-height: 1.2;
    }
    .sf-device-sub {
        font-size: 10px;
        font-weight: 700;
        margin-top: 4px;
        opacity: 0.8;
    }
    .sf-bottom-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
        align-items: start;
    }
    @media (min-width: 900px) {
        .sf-bottom-grid {
            grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
            gap: 24px;
        }
    }
    .sf-activities-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 8px;
    }
    @media (min-width: 480px) {
        .sf-activities-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    .sf-activity-btn {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 12px;
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.9);
        color: #525252;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s ease;
        text-align: left;
    }
    .sf-activity-btn:hover {
        background: #f8fafc;
        border-color: #fde68a;
    }
    .sf-activity-btn.active {
        background: rgba(253, 188, 31, 0.12);
        border-color: #fdbc1f;
        color: #1a1a1a;
    }
    .sf-activity-icon {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        background: #f1f5f9;
        color: #525252;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .sf-activity-btn.active .sf-activity-icon {
        background: rgba(253, 188, 31, 0.24);
        color: #d97706;
    }
    .sf-result-card {
        position: relative;
        overflow: hidden;
        padding: 20px;
        border-radius: 16px;
        background: linear-gradient(135deg, rgba(253, 188, 31, 0.14) 0%, rgba(253, 188, 31, 0.04) 55%, rgba(249, 115, 22, 0.06) 100%);
        border: 1px solid rgba(253, 188, 31, 0.35);
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
        box-sizing: border-box;
    }
    .sf-match-badge {
        position: absolute;
        top: 0;
        right: 0;
        padding: 3px 10px;
        border-radius: 0 0 0 14px;
        background: #fdbc1f;
        color: #1a1a1a;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.3px;
    }
    .sf-result-head {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 8px;
    }
    .sf-ring-wrap {
        position: relative;
        width: 48px;
        height: 48px;
        flex-shrink: 0;
    }
    .sf-ring-wrap svg {
        width: 48px;
        height: 48px;
        transform: rotate(-90deg);
    }
    .sf-ring-progress {
        transition: stroke-dashoffset 0.5s ease-out;
    }
    .sf-ring-icon {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #f59e0b;
    }
    .sf-rec-label {
        font-size: 10px;
        font-weight: 800;
        color: #d97706;
        letter-spacing: 0.5px;
    }
    .sf-rec-speed {
        font-size: 24px;
        font-weight: 900;
        line-height: 1.15;
        color: #1a1a1a;
        margin: 0;
    }
    .sf-rec-desc {
        font-size: 12px;
        color: #525252;
        margin: 0 0 10px 0;
        font-weight: 600;
    }
    .sf-price-box {
        display: flex;
        align-items: baseline;
        gap: 6px;
        padding: 8px 12px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.72);
        border: 1px solid rgba(226, 232, 240, 0.7);
        margin-bottom: 12px;
    }
    .sf-price-label {
        font-size: 12px;
        color: #525252;
        font-weight: 500;
    }
    .sf-price-val {
        font-size: 22px;
        font-weight: 900;
        color: #1a1a1a;
    }
    .sf-price-unit {
        font-size: 11px;
        color: #525252;
    }
    .sf-bullets {
        list-style: none;
        padding: 0;
        margin: 0 0 14px 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .sf-bullets li {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 12px;
        font-weight: 600;
        color: #334155;
    }
    .sf-bullet-check {
        width: 15px;
        height: 15px;
        border-radius: 9999px;
        background: rgba(253, 188, 31, 0.22);
        color: #d97706;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 9px;
        font-weight: 800;
        flex-shrink: 0;
    }
    .sf-cta {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 100%;
        height: 38px;
        border-radius: 12px;
        background: #fdbc1f;
        color: #1a1a1a;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 4px 12px rgba(253, 188, 31, 0.35);
        transition: background-color 0.15s ease, transform 0.15s ease;
    }
    .sf-cta:hover {
        background: #f5b012;
        transform: translateY(-1px);
    }
    .sf-disclaimer {
        max-width: 896px;
        margin: 18px auto 0 auto;
        padding: 12px 16px;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 12px;
        color: #525252;
        text-align: center;
        line-height: 1.5;
    }
    @media (max-width: 639px) {
        .sf-section { padding: 40px 12px 48px 12px; }
        .sf-title { font-size: 24px; }
    }
</style>
@endpush

@section('content')
@php
    $displayBrandBn = str_contains(strtolower($brandName), 'tithi') ? 'তিথি ডিজিটাল কমিউনিকেশন' : $brandName;
@endphp
<section id="hero-slider" class="relative overflow-hidden border-b border-amber-100/80 pt-8 pb-6 sm:pt-10 sm:pb-8" style="background: linear-gradient(135deg, #fffdf8 0%, #fff8e7 50%, #ffffff 100%);">
    <canvas id="hero-network-canvas" class="absolute inset-0 z-0 pointer-events-none w-full h-full"></canvas>
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6">
        <div class="relative overflow-hidden">
            <div id="hero-slides-track" class="flex transition-transform duration-500 ease-out">
                {{-- Slide 1: Refer & Earn --}}
                <div class="w-full shrink-0 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-6 text-center lg:text-left">
                        <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-amber-100/80 border border-amber-200 text-amber-800 text-xs font-bold mb-4">
                            {{ __('রেফারেল অফার') }}
                        </span>
                        <h1 class="text-2xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight leading-tight text-slate-900">
                            {{ __('বন্ধুদের রেফার করুন') }}<br>
                            <span style="color:#f59e0b;">{{ __('২০০ টাকা ক্যাশ পান') }}</span>
                        </h1>
                        <p class="mt-4 text-sm sm:text-base text-slate-600 font-medium leading-relaxed max-w-xl mx-auto lg:mx-0">
                            {{ __('আপনার বন্ধুদের') }} {{ $displayBrandBn }}-{{ __('এ আমন্ত্রণ জানান। আপনার রেফার করা বন্ধু যুক্ত হলে আপনি পাবেন ২০০ টাকা ক্যাশ রিওয়ার্ড!') }}
                        </p>
                        <div class="mt-6 flex flex-wrap items-center justify-center lg:justify-start gap-3">
                            <a href="{{ route('tenant.portal.new-connection') }}" class="px-5 py-3 rounded-xl text-white text-sm font-bold shadow-md transition" style="background: linear-gradient(90deg, #fdbc23, #f97316);">
                                {{ __('বন্ধুকে রেফার করুন') }} →
                            </a>
                            <a href="{{ route('tenant.portal.about') }}" class="px-5 py-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-sm font-bold shadow-sm transition">
                                {{ __('কীভাবে কাজ করে') }}
                            </a>
                        </div>
                    </div>
                    <div class="lg:col-span-6 flex justify-center">
                        <img src="{{ asset('images/tenant-portal/01.png') }}" alt="{{ __('বন্ধুদের রেফার করুন') }}" class="w-full max-w-lg h-auto object-contain rounded-2xl">
                    </div>
                </div>

                {{-- Slide 2: Home Internet --}}
                <div class="w-full shrink-0 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-6 text-center lg:text-left">
                        <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold mb-4">
                            {{ __('হোম ইন্টারনেট') }}
                        </span>
                        <h2 class="text-2xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight leading-tight text-slate-900">
                            {{ __('অত্যন্ত দ্রুত এবং নির্ভরযোগ্য') }}<br>
                            <span style="color:#f59e0b;">{{ __('হোম ইন্টারনেট') }}</span>
                        </h2>
                        <p class="mt-4 text-sm sm:text-base text-slate-600 font-medium leading-relaxed max-w-xl mx-auto lg:mx-0">
                            {{ __('আপনার বাড়ির জন্য উচ্চ-গতির ফাইবার ইন্টারনেট উপভোগ করুন। ঝামেলাহীন ব্রাউজিং, বাফারলেস ভিডিও স্ট্রিমিং এবং অনলাইন ক্লাসের জন্য উপযুক্ত।') }}
                        </p>
                        <div class="mt-6 flex flex-wrap items-center justify-center lg:justify-start gap-3">
                            <a href="{{ route('tenant.portal.packages') }}" class="px-6 py-3 rounded-xl text-white text-sm font-bold shadow-md transition" style="background: linear-gradient(90deg, #9333ea, #ec4899);">
                                {{ __('প্যাকেজসমূহ দেখুন') }} →
                            </a>
                        </div>
                    </div>
                    <div class="lg:col-span-6 flex justify-center">
                        <img src="{{ asset('images/tenant-portal/02.png') }}" alt="{{ __('হোম ইন্টারনেট') }}" class="w-full max-w-lg h-auto object-contain rounded-2xl">
                    </div>
                </div>

                {{-- Slide 3: Gaming Internet --}}
                <div class="w-full shrink-0 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-6 text-center lg:text-left">
                        <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-700 text-xs font-bold mb-4">
                            {{ __('গেমিং ইন্টারনেট') }}
                        </span>
                        <h2 class="text-2xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight leading-tight text-slate-900">
                            {{ __('ল্যাগ ছাড়াই গেম খেলুন') }}<br>
                            <span style="color:#f59e0b;">{{ __('গেমিং ইন্টারনেট') }}</span>
                        </h2>
                        <p class="mt-4 text-sm sm:text-base text-slate-600 font-medium leading-relaxed max-w-xl mx-auto lg:mx-0">
                            {{ __('গেম সার্ভারগুলোতে আল্ট্রা-লো পিং, জিরো প্যাকেট লস এবং অত্যন্ত দ্রুত কানেকশন পান। কোনো ল্যাগ বা বিঘ্ন ছাড়াই গেমিং উপভোগ করুন।') }}
                        </p>
                        <div class="mt-6 flex flex-wrap items-center justify-center lg:justify-start gap-3">
                            <a href="{{ route('tenant.portal.packages') }}" class="px-6 py-3 rounded-xl text-white text-sm font-bold shadow-md transition" style="background: linear-gradient(90deg, #9333ea, #ec4899);">
                                {{ __('প্যাকেজসমূহ দেখুন') }} →
                            </a>
                        </div>
                    </div>
                    <div class="lg:col-span-6 flex justify-center">
                        <img src="{{ asset('images/tenant-portal/03.png') }}" alt="{{ __('গেমিং ইন্টারনেট') }}" class="w-full max-w-lg h-auto object-contain rounded-2xl">
                    </div>
                </div>

                {{-- Slide 4: Corporate Internet --}}
                <div class="w-full shrink-0 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-6 text-center lg:text-left">
                        <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-sky-50 border border-sky-200 text-sky-700 text-xs font-bold mb-4">
                            {{ __('কর্পোরেট ইন্টারনেট') }}
                        </span>
                        <h2 class="text-2xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight leading-tight text-slate-900">
                            {{ __('ব্যবসার জন্য নির্ভরযোগ্য') }}<br>
                            <span style="color:#0284c7;">{{ __('কর্পোরেট ইন্টারনেট') }}</span>
                        </h2>
                        <p class="mt-4 text-sm sm:text-base text-slate-600 font-medium leading-relaxed max-w-xl mx-auto lg:mx-0">
                            {{ __('অফিস ও কর্পোরেট প্রতিষ্ঠানের জন্য ডেডিকেটেড ব্যান্ডউইথ, রিয়েল আইপি এবং ৯৯.৯% আপটাইম গ্যারান্টি।') }}
                        </p>
                        <div class="mt-6 flex flex-wrap items-center justify-center lg:justify-start gap-3">
                            <a href="{{ route('tenant.portal.services') }}" class="px-6 py-3 rounded-xl text-white text-sm font-bold shadow-md transition" style="background: linear-gradient(90deg, #0284c7, #2563eb);">
                                {{ __('সার্ভিসসমূহ দেখুন') }} →
                            </a>
                            <a href="{{ route('tenant.portal.contact') }}" class="px-5 py-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-sm font-bold shadow-sm transition">
                                {{ __('যোগাযোগ করুন') }}
                            </a>
                        </div>
                    </div>
                    <div class="lg:col-span-6 flex justify-center">
                        <img src="{{ asset('images/tenant-portal/04.png') }}" alt="{{ __('কর্পোরেট ইন্টারনেট') }}" class="w-full max-w-lg h-auto object-contain rounded-2xl">
                    </div>
                </div>

                {{-- Slide 5: Online Bill Payment --}}
                <div class="w-full shrink-0 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-6 text-center lg:text-left">
                        <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold mb-4">
                            {{ __('সেলফ কেয়ার ও বিল পেমেন্ট') }}
                        </span>
                        <h2 class="text-2xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight leading-tight text-slate-900">
                            {{ __('দ্রুত ও সহজ') }}<br>
                            <span style="color:#f59e0b;">{{ __('অনলাইন বিল পেমেন্ট') }}</span>
                        </h2>
                        <p class="mt-4 text-sm sm:text-base text-slate-600 font-medium leading-relaxed max-w-xl mx-auto lg:mx-0">
                            {{ __('ঘরে বসেই নিরাপদ পেমেন্ট গেটওয়ের মাধ্যমে আপনার ইন্টারনেট বিল পরিশোধ করুন এবং তাৎক্ষণিক অটো-রিনিউয়াল সুবিধা নিন।') }}
                        </p>
                        <div class="mt-6 flex flex-wrap items-center justify-center lg:justify-start gap-3">
                            <a href="{{ url('/payment/online') }}" class="px-6 py-3 rounded-xl text-white text-sm font-bold shadow-md transition" style="background: linear-gradient(90deg, #fdbc23, #f97316);">
                                {{ __('বিল পেমেন্ট করুন') }} →
                            </a>
                        </div>
                    </div>
                    <div class="lg:col-span-6 flex justify-center">
                        <img src="{{ asset('images/tenant-portal/05.png') }}" alt="{{ __('অনলাইন বিল পেমেন্ট') }}" class="w-full max-w-lg h-auto object-contain rounded-2xl">
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@if($packages->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-10 sm:mt-14 pt-6 pb-12" style="width: 100%; overflow: hidden;">
    <div class="text-center max-w-3xl mx-auto mb-10">
        <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-bold mb-4 shadow-sm" style="background: #fef9c3; border: 1px solid #fde68a; color: #1e293b;">
            {{ __('ইন্টারনেট প্যাকেজসমূহ') }}
        </span>
        <h2 class="text-3xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight text-slate-900 leading-tight">
            {{ __('সহজ এবং স্বচ্ছ') }}
            <span style="background: linear-gradient(90deg, #fdbc23, #f97316); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">{{ __('প্যাকেজসমূহ') }}</span>
        </h2>
        <p class="mt-3 text-sm sm:text-base text-slate-600 font-medium leading-relaxed">
            {{ __('তিথি ডিজিটাল কমিউনিকেশন হলো ইন্টারনেট প্রদানকারী একটি নির্ভরযোগ্য ইন্টারনেট সেবাদাতা (ISP)। কোনো অতিরিক্ত চার্জ ছাড়া আপনার জন্য উপযুক্ত প্যাকেজটি বেছে নিন। সেবা প্রাপ্যতা টেকনিক্যাল সম্ভাব্যতা যাচাইয়ের ওপর নির্ভরশীল।') }}
        </p>
    </div>
    <div class="pkg-carousel-wrap relative">
        <button type="button" id="pkg-prev" aria-label="Previous slide" class="pkg-nav-btn flex absolute z-30 w-10 h-10 rounded-full bg-white border border-slate-200 shadow-lg items-center justify-center text-slate-700 hover:bg-amber-50 cursor-pointer" style="left: -42px; top: 50%;">‹</button>
        <button type="button" id="pkg-next" aria-label="Next slide" class="pkg-nav-btn flex absolute z-30 w-10 h-10 rounded-full bg-white border border-slate-200 shadow-lg items-center justify-center text-slate-700 hover:bg-amber-50 cursor-pointer" style="right: -42px; top: 50%;">›</button>

        <div id="packages-viewport" style="overflow: hidden; width: 100%;">
            <div id="packages-scroll-track" class="flex" style="transition: transform 0.5s ease-out;">
                @foreach($packages as $idx => $pkg)
                    @php $isFeatured = $idx === 0 || $idx === 3; @endphp
                    <div class="pkg-slide">
                        <div class="pkg-card relative h-full p-5 sm:p-6 flex flex-col justify-between"
                             style="{{ $isFeatured ? 'background: linear-gradient(180deg, rgba(254,199,65,0.08) 0%, #ffffff 50%, #ffffff 100%); border: 2px solid #fdbc1f; box-shadow: 0 0 0 1px rgba(254,199,65,0.4), 0 16px 48px -8px rgba(254,199,65,0.45);' : 'background: #ffffff; border: 1px solid rgba(226,232,240,0.9); box-shadow: 0 4px 20px -4px rgba(0,0,0,0.06), 0 10px 25px -5px rgba(0,0,0,0.04);' }}">
                    {{-- Top Floating Badge --}}
                    <span class="absolute -top-3 left-1/2 -translate-x-1/2 px-3.5 py-1 rounded-full text-[11px] font-bold whitespace-nowrap shadow-sm"
                          style="{{ $isFeatured ? 'background: #fdbc1f; color: #1a1a1a;' : 'background: #ffffff; border: 1px solid #e2e8f0; color: #475569;' }}">
                        {{ $isFeatured ? '🔥 ' . __('সবচেয়ে জনপ্রিয়') : '⚡ ' . __('ফাইবার প্যাকেজ') }}
                    </span>

                    <div>
                        <div class="mt-2 flex items-baseline gap-1.5">
                            <span class="text-3xl font-extrabold text-slate-900">{{ $pkg->download_speed ?? '-' }}</span>
                            <span class="text-base font-extrabold" style="color: #f59e0b;">Mbps ⚡</span>
                        </div>
                        <div class="mt-2 h-1 w-full rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full" style="width: {{ $isFeatured ? '85%' : '55%' }}; background: {{ $isFeatured ? '#f59e0b' : '#cbd5e1' }};"></div>
                        </div>

                        <p class="mt-3 text-xs font-bold text-slate-600 truncate">{{ $pkg->package_name ?: $pkg->name }}</p>

                        <div class="mt-3 flex items-baseline gap-1">
                            <span class="text-2xl font-extrabold text-slate-900">@currency($pkg->price)</span>
                            <span class="text-xs font-semibold text-slate-500">/{{ __('মাস') }}</span>
                        </div>

                        <ul class="mt-4 space-y-2 text-xs text-slate-600 font-medium">
                            <li class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>{{ __('ডাউনলোড') }}: {{ $pkg->download_speed ?? '-' }} Mbps</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>{{ __('আপলোড') }}: {{ $pkg->upload_speed ?? '-' }} Mbps</span>
                            </li>
                            @if(!empty($pkg->facebook_speed))
                            <li class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>{{ __('ফেসবুক') }}: {{ $pkg->facebook_speed }}</span>
                            </li>
                            @endif
                            @if(!empty($pkg->youtube_speed))
                            <li class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>{{ __('ইউটিউব') }}: {{ $pkg->youtube_speed }}</span>
                            </li>
                            @endif
                            @if(!empty($pkg->bdix_speed))
                            <li class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>{{ __('বিডিআইএক্স') }}: {{ $pkg->bdix_speed }}</span>
                            </li>
                            @endif
                            <li class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-[10px] font-bold">✓</span>
                                <span>{{ __('২৪/৭ কাস্টমার সাপোর্ট') }}</span>
                            </li>
                        </ul>
                    </div>

                    <a href="{{ route('tenant.portal.new-connection') }}"
                       class="mt-6 w-full py-2.5 rounded-xl text-center text-xs font-bold transition block"
                       style="{{ $isFeatured ? 'background: linear-gradient(90deg, #fdbc1f, #f97316); color: #0f172a;' : 'background: #0f172a; color: #ffffff;' }}">
                        {{ $isFeatured ? __('বেছে নিন') : __('সংযোগ নিন') }} →
                    </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- Speed Finder Section (#speed-matcher) --}}
@php
    $currencyCode = config('app.currency', 'BDT');
    $sfPackages = $packages->sortBy(fn ($p) => (int) ($p->download_speed ?? 0))->values()->map(function ($p) {
        return [
            'id' => $p->id,
            'name' => $p->package_name ?: $p->name,
            'speed' => (int) ($p->download_speed ?? 0),
            'upload' => (int) ($p->upload_speed ?? 0),
            'facebook' => $p->facebook_speed ? (string) $p->facebook_speed : '',
            'youtube' => $p->youtube_speed ? (string) $p->youtube_speed : '',
            'bdix' => $p->bdix_speed ? (string) $p->bdix_speed : '',
            'price' => (float) $p->price,
            'formattedPrice' => number_format((float) $p->price, 2),
        ];
    });
@endphp
<section id="speed-matcher" class="sf-section">
    <div class="sf-header">
        <span class="sf-badge">{{ __('স্পিড ফাইন্ডার') }}</span>
        <h2 class="sf-title">{{ __('আপনার পারফেক্ট স্পিড খুঁজুন') }}</h2>
        <p class="sf-subtitle">{{ __('আপনার পরিবারের জন্য প্রস্তাবিত ইন্টারনেটের গতি দেখতে নিচে সংযুক্ত ডিভাইসের সংখ্যা এবং ব্যবহারের ধরন নির্বাচন করুন।') }}</p>
    </div>

    <div class="sf-card">
        {{-- Step 1: Devices --}}
        <div>
            <h3 class="sf-step-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>{{ __('১. সংযুক্ত ডিভাইসসমূহ') }}</span>
            </h3>
            <div class="sf-devices-grid" id="sf-devices">
                <button type="button" class="sf-device-btn active" data-device="low">
                    <span class="sf-device-label">{{ __('১-৩টি ডিভাইস') }}</span>
                    <span class="sf-device-sub">{{ __('হালকা ব্যবহার') }}</span>
                </button>
                <button type="button" class="sf-device-btn" data-device="mid">
                    <span class="sf-device-label">{{ __('৪-৬টি ডিভাইস') }}</span>
                    <span class="sf-device-sub">{{ __('সাধারণ পরিবার') }}</span>
                </button>
                <button type="button" class="sf-device-btn" data-device="high">
                    <span class="sf-device-label">{{ __('৭+ ডিভাইস') }}</span>
                    <span class="sf-device-sub">{{ __('পাওয়ার ইউজার') }}</span>
                </button>
            </div>
        </div>

        {{-- Step 2 + Recommendation Card --}}
        <div class="sf-bottom-grid">
            <div>
                <h3 class="sf-step-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                    <span>{{ __('২. মূল কার্যক্রম') }}</span>
                </h3>
                <div class="sf-activities-grid" id="sf-activities">
                    <button type="button" class="sf-activity-btn" data-activity="browsing">
                        <span class="sf-activity-icon">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                        </span>
                        <span>{{ __('ব্রাউজিং ও ইমেইল') }}</span>
                    </button>
                    <button type="button" class="sf-activity-btn" data-activity="hd">
                        <span class="sf-activity-icon">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="15" rx="2"/><polyline points="17 2 12 7 7 2"/></svg>
                        </span>
                        <span>{{ __('HD স্ট্রিমিং') }}</span>
                    </button>
                    <button type="button" class="sf-activity-btn" data-activity="4k">
                        <span class="sf-activity-icon">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/></svg>
                        </span>
                        <span>{{ __('4K স্ট্রিমিং') }}</span>
                    </button>
                    <button type="button" class="sf-activity-btn active" data-activity="gaming">
                        <span class="sf-activity-icon">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="4"/><path d="M6 12h4M8 10v4M15 11h.01M18 13h.01"/></svg>
                        </span>
                        <span>{{ __('অনলাইন গেমিং') }}</span>
                    </button>
                </div>
            </div>

            {{-- Recommendation Card --}}
            <div class="sf-result-card">
                <span class="sf-match-badge">{{ __('পারফেক্ট ম্যাচ') }}</span>
                <div class="sf-result-head">
                    <div class="sf-ring-wrap">
                        <svg viewBox="0 0 48 48">
                            <circle cx="24" cy="24" r="18" fill="none" stroke="#e2e8f0" stroke-width="3.5"></circle>
                            <circle id="sf-ring-progress" class="sf-ring-progress" cx="24" cy="24" r="18" fill="none" stroke="#fdbc1f" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="113" stroke-dashoffset="84"></circle>
                        </svg>
                        <div class="sf-ring-icon">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                        </div>
                    </div>
                    <div>
                        <div class="sf-rec-label">{{ __('প্রস্তাবিত প্যাকেজ') }}</div>
                        <h4 id="sf-rec-speed" class="sf-rec-speed">- Mbps</h4>
                    </div>
                </div>

                <p id="sf-rec-desc" class="sf-rec-desc">-</p>

                <div class="sf-price-box">
                    <span class="sf-price-label">{{ __('সাবস্ক্রিপশন:') }}</span>
                    <span id="sf-rec-price" class="sf-price-val">{{ $currencyCode }} 0.00</span>
                    <span class="sf-price-unit">/{{ __('মাস') }}</span>
                </div>

                <ul id="sf-rec-bullets" class="sf-bullets"></ul>

                <a id="sf-rec-cta" href="{{ route('tenant.portal.new-connection') }}" class="sf-cta">
                    <span>{{ __('এই প্ল্যানটি বেছে নিন') }}</span>
                    <span>→</span>
                </a>
            </div>
        </div>
    </div>

    <div class="sf-disclaimer">
        {{ __('প্যাকেজের প্রস্তাবনা আপনার নির্বাচিত ডিভাইস সংখ্যা ও ব্যবহারের ধরনের ওপর ভিত্তি করে আমাদের সক্রিয় প্যাকেজগুলো থেকে স্বয়ংক্রিয়ভাবে দেখানো হচ্ছে।') }}
    </div>
</section>
@endif

{{-- Services / Why Choose Us Section --}}
<section class="border-t border-amber-100/80" style="background: linear-gradient(180deg, #fffdf8 0%, #ffffff 100%); padding-top: 48px; padding-bottom: 48px;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="text-center max-w-3xl mx-auto mb-10">
            <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-bold mb-4 shadow-sm" style="background: #fef9c3; border: 1px solid #fde68a; color: #1e293b;">
                {{ __('মূল সুবিধাসমূহ') }}
            </span>
            <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 leading-tight">
                {{ __('কেন') }}
                <span style="background: linear-gradient(90deg, #fdbc23, #f97316); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">{{ $displayBrandBn }}</span>
                {{ __('বেছে নেবেন?') }}
            </h2>
            <p class="mt-3 text-sm sm:text-base text-slate-600 font-medium">
                {{ __('আমরা আধুনিক প্রযুক্তি এবং অসাধারণ কাস্টমার সার্ভিসের মাধ্যমে সেরা ইন্টারনেট অভিজ্ঞতা দিতে প্রতিশ্রুতিবদ্ধ।') }}
            </p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="feature-card p-5 text-center">
                <div class="w-10 h-10 rounded-xl bg-amber-100/80 text-amber-600 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
                </div>
                <h3 class="text-sm font-extrabold text-slate-900">{{ __('২৪/৭ কাস্টমার সাপোর্ট') }}</h3>
                <p class="mt-2 text-xs text-slate-600 leading-relaxed">{{ __('আমাদের কাস্টমার সাপোর্ট টিম আপনার যেকোনো সহায়তায় দিন বা রাত সবসময় প্রস্তুত।') }}</p>
            </div>

            <div class="feature-card p-5 text-center">
                <div class="w-10 h-10 rounded-xl bg-amber-100/80 text-amber-600 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                </div>
                <h3 class="text-sm font-extrabold text-slate-900">{{ __('ল্যাগ-মুক্ত গেমিং') }}</h3>
                <p class="mt-2 text-xs text-slate-600 leading-relaxed">{{ __('মসৃণ এবং ল্যাগ-হীন অনলাইন গেমিং অভিজ্ঞতা নিশ্চিত করতে বিশেষ গেম-বান্ধব রাউটিং।') }}</p>
            </div>

            <div class="feature-card p-5 text-center">
                <div class="w-10 h-10 rounded-xl bg-amber-100/80 text-amber-600 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="4"/><path d="M6 12h4M8 10v4M15 11h.01M18 13h.01"/></svg>
                </div>
                <h3 class="text-sm font-extrabold text-slate-900">{{ __('অত্যন্ত স্থিতিশীল সংযোগ') }}</h3>
                <p class="mt-2 text-xs text-slate-600 leading-relaxed">{{ __('খুব কম পিং এবং কোনো ল্যাগ ছাড়াই মসৃণ ব্রাউজিং উপভোগ করুন।') }}</p>
            </div>

            <div class="feature-card p-5 text-center">
                <div class="w-10 h-10 rounded-xl bg-amber-100/80 text-amber-600 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/></svg>
                </div>
                <h3 class="text-sm font-extrabold text-slate-900">{{ __('শক্তিশালী ইন্টারনেট') }}</h3>
                <p class="mt-2 text-xs text-slate-600 leading-relaxed">{{ __('আপনার কাজ, পড়াশোনা এবং পারিবারিক প্রয়োজনের জন্য তৈরি উচ্চ-গতির ফাইবার ইন্টারনেট।') }}</p>
            </div>

            <div class="feature-card p-5 text-center">
                <div class="w-10 h-10 rounded-xl bg-amber-100/80 text-amber-600 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <h3 class="text-sm font-extrabold text-slate-900">{{ __('নিরাপদ ও সুরক্ষিত ব্রাউজিং') }}</h3>
                <p class="mt-2 text-xs text-slate-600 leading-relaxed">{{ __('আপনার ব্যক্তিগত তথ্য এবং পরিবারকে অনলাইনে সুরক্ষিত রাখতে উন্নত নেটওয়ার্ক নিরাপত্তা।') }}</p>
            </div>

            <div class="feature-card p-5 text-center">
                <div class="w-10 h-10 rounded-xl bg-amber-100/80 text-amber-600 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </div>
                <h3 class="text-sm font-extrabold text-slate-900">{{ __('দেশের বৃহত্তম এফটিপি সার্ভার') }}</h3>
                <p class="mt-2 text-xs text-slate-600 leading-relaxed">{{ __('মুভি, গেম এবং সফটওয়্যারের দেশের বৃহত্তম লাইব্রেরিতে আনলিমিটেড অ্যাক্সেস পান।') }}</p>
            </div>
        </div>
    </div>
</section>

{{-- CTA Section --}}
<section class="border-t border-amber-100" style="background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 100%); padding-top: 48px; padding-bottom: 48px;">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center">
        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $displayBrandBn }}-{{ __('এ সংযুক্ত হতে প্রস্তুত?') }}</h2>
        <p class="mt-3 text-sm sm:text-base text-slate-600">{{ __('আজই আপনার পছন্দের ইন্টারনেট প্যাকেজটি বেছে নিন অথবা নতুন সংযোগের জন্য যোগাযোগ করুন।') }}</p>
        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('tenant.portal.packages') }}" class="text-slate-900 font-bold shadow-sm transition" style="background: #fdbc1f; border-radius: 8px; padding: 9px 18px; font-size: 13px;">
                {{ __('প্যাকেজ দেখুন') }} →
            </a>
            <a href="{{ route('tenant.portal.contact') }}" class="border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-bold transition" style="border-radius: 8px; padding: 9px 18px; font-size: 13px;">
                {{ __('যোগাযোগ করুন') }}
            </a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const track = document.getElementById('hero-slides-track');
    const dots = Array.from(document.querySelectorAll('#hero-slider-dots button'));
    const prevBtn = document.getElementById('hero-prev');
    const nextBtn = document.getElementById('hero-next');
    const slider = document.getElementById('hero-slider');
    if (track && track.children.length > 0) {
        let current = 0;
        const total = track.children.length;

        function goTo(index) {
            current = (index + total) % total;
            track.style.transform = `translateX(-${current * 100}%)`;
        }

        let timer = setInterval(() => goTo(current + 1), 5000);
        function resetTimer() {
            clearInterval(timer);
            timer = setInterval(() => goTo(current + 1), 5000);
        }

        if (prevBtn) prevBtn.addEventListener('click', () => { goTo(current - 1); resetTimer(); });
        if (nextBtn) nextBtn.addEventListener('click', () => { goTo(current + 1); resetTimer(); });
        if (slider) {
            slider.addEventListener('mouseenter', () => clearInterval(timer));
            slider.addEventListener('mouseleave', resetTimer);
        }
    }

    const canvas = document.getElementById('hero-network-canvas');
    if (canvas && canvas.getContext) {
        const ctx = canvas.getContext('2d');
        let particles = [];
        const count = 42;

        function resizeCanvas() {
            canvas.width = canvas.offsetWidth || window.innerWidth;
            canvas.height = canvas.offsetHeight || 520;
        }
        resizeCanvas();
        window.addEventListener('resize', resizeCanvas);

        for (let i = 0; i < count; i++) {
            particles.push({
                x: Math.random() * canvas.width,
                y: Math.random() * canvas.height,
                vx: (Math.random() - 0.5) * 0.45,
                vy: (Math.random() - 0.5) * 0.45,
                r: Math.random() * 2 + 1.2,
                amber: i % 3 === 0
            });
        }

        function drawNetwork() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            for (let i = 0; i < particles.length; i++) {
                const p = particles[i];
                p.x += p.vx;
                p.y += p.vy;
                if (p.x < 0 || p.x > canvas.width) p.vx *= -1;
                if (p.y < 0 || p.y > canvas.height) p.vy *= -1;

                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fillStyle = p.amber ? 'rgba(245, 158, 11, 0.35)' : 'rgba(148, 163, 184, 0.3)';
                ctx.fill();

                for (let j = i + 1; j < particles.length; j++) {
                    const q = particles[j];
                    const dx = p.x - q.x;
                    const dy = p.y - q.y;
                    const dist = Math.sqrt(dx * dx + dy * dy);
                    if (dist < 140) {
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y);
                        ctx.lineTo(q.x, q.y);
                        ctx.strokeStyle = p.amber
                            ? `rgba(245, 158, 11, ${0.18 * (1 - dist / 140)})`
                            : `rgba(148, 163, 184, ${0.16 * (1 - dist / 140)})`;
                        ctx.lineWidth = 0.8;
                        ctx.stroke();
                    }
                }
            }
            requestAnimationFrame(drawNetwork);
        }
        drawNetwork();
    }
    const pkgTrack = document.getElementById('packages-scroll-track');
    const pkgPrev = document.getElementById('pkg-prev');
    const pkgNext = document.getElementById('pkg-next');
    if (pkgTrack) {
        const pkgSlides = pkgTrack.querySelectorAll('.pkg-slide');
        let pkgIndex = 0;
        function visibleCount() {
            return window.innerWidth >= 1024 ? 4 : (window.innerWidth >= 640 ? 2 : 1);
        }
        function updatePkgTransform() {
            const maxIdx = Math.max(0, pkgSlides.length - visibleCount());
            if (pkgIndex > maxIdx) pkgIndex = 0;
            if (pkgIndex < 0) pkgIndex = maxIdx;
            pkgTrack.style.transform = `translateX(-${pkgIndex * (100 / visibleCount())}%)`;
        }
        let pkgTimer = setInterval(() => { pkgIndex++; updatePkgTransform(); }, 3500);
        function resetPkgTimer() {
            clearInterval(pkgTimer);
            pkgTimer = setInterval(() => { pkgIndex++; updatePkgTransform(); }, 3500);
        }
        if (pkgPrev) pkgPrev.addEventListener('click', () => { pkgIndex--; updatePkgTransform(); resetPkgTimer(); });
        if (pkgNext) pkgNext.addEventListener('click', () => { pkgIndex++; updatePkgTransform(); resetPkgTimer(); });
        pkgTrack.addEventListener('mouseenter', () => clearInterval(pkgTimer));
        pkgTrack.addEventListener('mouseleave', resetPkgTimer);
        window.addEventListener('resize', updatePkgTransform);
    }

    // Dynamic Speed Finder (#speed-matcher)
    const sfPackages = @json($sfPackages);
    const sfDeviceBtns = document.querySelectorAll('#sf-devices .sf-device-btn');
    const sfActivityBtns = document.querySelectorAll('#sf-activities .sf-activity-btn');
    const sfSpeedEl = document.getElementById('sf-rec-speed');
    const sfDescEl = document.getElementById('sf-rec-desc');
    const sfPriceEl = document.getElementById('sf-rec-price');
    const sfBulletsEl = document.getElementById('sf-rec-bullets');
    const sfRingEl = document.getElementById('sf-ring-progress');
    const sfCtaEl = document.getElementById('sf-rec-cta');
    const sfBaseUrl = @json(route('tenant.portal.new-connection'));
    const sfCurrency = @json(config('app.currency', 'BDT'));

    if (sfPackages.length > 0 && sfSpeedEl && sfPriceEl && sfBulletsEl) {
        let selectedDevice = 'low';
        let selectedActivity = 'gaming';

        const deviceScore = { low: 0, mid: 2, high: 4 };
        const activityScore = { browsing: 0, hd: 1, '4k': 2, gaming: 1 };

        function pickPackage() {
            const maxIdx = sfPackages.length - 1;
            const totalScore = (deviceScore[selectedDevice] || 0) + (activityScore[selectedActivity] || 0);
            const ratio = Math.min(1, totalScore / 6);
            const idx = Math.min(maxIdx, Math.round(ratio * maxIdx));
            return { pkg: sfPackages[idx], ratio: Math.max(0.25, (idx + 1) / sfPackages.length) };
        }

        function renderRecommendation() {
            const { pkg, ratio } = pickPackage();
            sfSpeedEl.textContent = (pkg.speed > 0 ? pkg.speed : '-') + ' Mbps';
            sfDescEl.textContent = pkg.name;
            sfPriceEl.textContent = sfCurrency + ' ' + pkg.formattedPrice;

            if (sfRingEl) {
                const offset = Math.round(113 * (1 - ratio) * 100) / 100;
                sfRingEl.setAttribute('stroke-dashoffset', String(offset));
            }

            const items = [];
            if (pkg.upload > 0) items.push('আপলোড স্পিড: ' + pkg.upload + ' Mbps');
            if (pkg.facebook) items.push('ফেসবুক: ' + pkg.facebook);
            if (pkg.youtube) items.push('ইউটিউব: ' + pkg.youtube);
            if (pkg.bdix) items.push('বিডিআইএক্স: ' + pkg.bdix);
            if (items.length === 0) items.push('২৪/৭ কাস্টমার সাপোর্ট');

            sfBulletsEl.innerHTML = items.slice(0, 3).map(function (text) {
                return '<li><span class="sf-bullet-check">✓</span><span>' + text + '</span></li>';
            }).join('');

            if (sfCtaEl) {
                sfCtaEl.href = sfBaseUrl + '?package=' + encodeURIComponent(pkg.name);
            }
        }

        sfDeviceBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                sfDeviceBtns.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                selectedDevice = btn.getAttribute('data-device') || 'low';
                renderRecommendation();
            });
        });

        sfActivityBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                sfActivityBtns.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                selectedActivity = btn.getAttribute('data-activity') || 'gaming';
                renderRecommendation();
            });
        });

        renderRecommendation();
    }
});
</script>
@endpush
