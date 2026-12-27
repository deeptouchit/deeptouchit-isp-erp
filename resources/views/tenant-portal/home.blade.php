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
</style>
@endpush

@section('content')
@php
    $displayBrandBn = $displayBrandBn ?? (str_contains(strtolower($brandName), 'tithi') ? 'তিথি ডিজিটাল কমিউনিকেশন' : $brandName);
    $dynamicSlides = collect($portal?->hero_slides ?? [])
        ->filter(fn ($s) => is_array($s) && !isset($s['is_active']) ? true : !empty($s['is_active']))
        ->values();
@endphp
<section id="hero-slider" class="relative overflow-hidden border-b border-amber-100/80 pt-8 pb-6 sm:pt-10 sm:pb-8" style="background: linear-gradient(135deg, #fffdf8 0%, #fff8e7 50%, #ffffff 100%);">
    <canvas id="hero-network-canvas" class="absolute inset-0 z-0 pointer-events-none w-full h-full"></canvas>
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6">
        <div class="relative overflow-hidden">
            <div id="hero-slides-track" class="flex transition-transform duration-500 ease-out">
                @if($dynamicSlides->isNotEmpty())
                    @foreach($dynamicSlides as $sIdx => $slide)
                        @php
                            $sImg = !empty($slide['image']) ? asset('storage/' . ltrim($slide['image'], '/')) : '';
                            $sBtn1Url = trim((string) ($slide['primary_btn_url'] ?? ''));
                            $sBtn2Url = trim((string) ($slide['secondary_btn_url'] ?? ''));
                        @endphp
                        <div class="w-full shrink-0 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                            <div class="lg:col-span-6 text-center lg:text-left">
                                @if(!empty($slide['badge']))
                                    <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-amber-100/80 border border-amber-200 text-amber-800 text-xs font-bold mb-4">
                                        {{ $slide['badge'] }}
                                    </span>
                                @endif
                                @if($sIdx === 0)
                                    <h1 class="text-2xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight leading-tight text-slate-900">
                                        {{ $slide['title_line1'] ?? '' }}
                                        @if(!empty($slide['title_highlight']))<br><span style="color:#f59e0b;">{{ $slide['title_highlight'] }}</span>@endif
                                    </h1>
                                @else
                                    <h2 class="text-2xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight leading-tight text-slate-900">
                                        {{ $slide['title_line1'] ?? '' }}
                                        @if(!empty($slide['title_highlight']))<br><span style="color:#f59e0b;">{{ $slide['title_highlight'] }}</span>@endif
                                    </h2>
                                @endif
                                @if(!empty($slide['description']))
                                    <p class="mt-4 text-sm sm:text-base text-slate-600 font-medium leading-relaxed max-w-xl mx-auto lg:mx-0">
                                        {{ $slide['description'] }}
                                    </p>
                                @endif
                                @if(!empty($slide['primary_btn_text']) || !empty($slide['secondary_btn_text']))
                                    <div class="mt-6 flex flex-wrap items-center justify-center lg:justify-start gap-3">
                                        @if(!empty($slide['primary_btn_text']))
                                            <a href="{{ $sBtn1Url !== '' ? $sBtn1Url : '#' }}" class="px-5 py-3 rounded-xl text-white text-sm font-bold shadow-md transition" style="background: linear-gradient(90deg, #fdbc23, #f97316);">
                                                {{ $slide['primary_btn_text'] }} →
                                            </a>
                                        @endif
                                        @if(!empty($slide['secondary_btn_text']))
                                            <a href="{{ $sBtn2Url !== '' ? $sBtn2Url : '#' }}" class="px-5 py-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-sm font-bold shadow-sm transition">
                                                {{ $slide['secondary_btn_text'] }}
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <div class="lg:col-span-6 flex justify-center">
                                @if($sImg !== '')
                                    <img src="{{ $sImg }}" alt="{{ $slide['title_line1'] ?? $displayBrandBn }}" class="w-full max-w-lg h-auto object-contain rounded-2xl">
                                @endif
                            </div>
                        </div>
                    @endforeach
                @else
                {{-- Slide 1: Refer & Earn (Fallback) --}}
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
                @endif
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
@endif

@include('tenant-portal.partials.speed-finder')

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
});
</script>
@endpush
