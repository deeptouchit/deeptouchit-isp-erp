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
                <span class="inline-block px-3.5 py-1 rounded-full bg-pink-100/80 text-rose-600 text-[11px] font-semibold uppercase tracking-wider mb-3">
                    ISP MANAGEMENT SAAS
                </span>
                <h2 class="text-[24px] sm:text-3xl lg:text-[30px] xl:text-[32px] font-bold text-slate-900 leading-[1.3]">
                    আধুনিক ও সম্পূর্ণ অটোমেটেড <span class="text-rose-600">ISP</span> ম্যানেজমেন্ট ও বিলিং <span class="text-rose-600 underline decoration-rose-500 decoration-2 underline-offset-4">প্ল্যাটফর্ম</span>
                </h2>
                <p class="mt-3.5 text-sm sm:text-base text-slate-600 leading-relaxed">
                    গ্রাহক ব্যবস্থাপনা, স্বয়ংক্রিয় বিলিং, MikroTik/OLT ইন্টিগ্রেশন এবং অনলাইন পেমেন্ট সংগ্রহ—সবকিছু একটি নির্ভরযোগ্য প্ল্যাটফর্মে।
                </p>

                <div class="mt-6 grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5 sm:gap-3">
                    <a href="{{ route('plans.index') }}" class="inline-flex items-center justify-center gap-1.5 sm:gap-2 h-10 sm:h-11 px-3 sm:px-6 rounded-xl bg-gradient-to-r from-rose-600 to-pink-500 hover:from-rose-700 hover:to-pink-600 text-white text-xs sm:text-sm font-semibold shadow-sm transition-all whitespace-nowrap">
                        <span>Start Free Trial</span>
                        <i class="fas fa-arrow-right text-[11px] sm:text-xs" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('plans.index') }}" class="inline-flex items-center justify-center h-10 sm:h-11 px-3 sm:px-6 rounded-xl bg-white border border-pink-200 hover:border-pink-300 text-slate-900 text-xs sm:text-sm font-semibold transition-colors whitespace-nowrap">
                        View Plans
                    </a>
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-1.5 sm:gap-2.5 text-[11px] sm:text-xs font-medium text-slate-700">
                    <span class="inline-flex items-center gap-1 sm:gap-1.5 px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-full bg-emerald-50 text-slate-700 whitespace-nowrap">
                        <i class="fas fa-circle-check text-emerald-600 text-[11px] sm:text-xs" aria-hidden="true"></i>
                        সাবস্ক্রিপশন বিলিং
                    </span>
                    <span class="inline-flex items-center gap-1 sm:gap-1.5 px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-full bg-violet-50 text-slate-700 whitespace-nowrap">
                        <i class="fas fa-circle-check text-violet-600 text-[11px] sm:text-xs" aria-hidden="true"></i>
                        দ্রুত সেটআপ
                    </span>
                    <span class="inline-flex items-center gap-1 sm:gap-1.5 px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-full bg-amber-50 text-slate-700 whitespace-nowrap">
                        <i class="fas fa-circle-check text-amber-600 text-[11px] sm:text-xs" aria-hidden="true"></i>
                        নির্ভরযোগ্য ও নিরাপদ
                    </span>
                </div>
            </div>

            {{-- Product Visual --}}
            <div class="lg:col-span-7 flex justify-center lg:justify-end">
                <img src="{{ asset('images/landing/hero-dashboard.png') }}?v=2" alt="ISP Dashboard Preview" class="w-full max-w-[600px] h-auto object-contain block">
            </div>
        </div>
    </div>
</section>

{{-- Core Features (3x3 Admin-Verified Card Grid) --}}
<section class="py-12 sm:py-16 bg-gradient-to-b from-pink-50/40 via-white to-slate-50/60">
    <div class="public-container">
        <div class="text-center max-w-2xl mx-auto mb-9 sm:mb-11">
            <span class="inline-flex items-center gap-1.5 px-4 py-1 rounded-full bg-gradient-to-r from-rose-600 to-pink-500 text-white text-[11px] font-semibold uppercase tracking-wider mb-3 shadow-sm">
                <i class="fas fa-layer-group text-[10px]" aria-hidden="true"></i>
                CORE FEATURES
            </span>
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">আমাদের মূল বৈশিষ্ট্যসমূহ</h2>
            <p class="mt-1.5 text-xs sm:text-sm text-slate-600">আপনার ISP ব্যবসাকে আরও সহজ ও স্বয়ংক্রিয় করতে আমাদের পূর্ণাঙ্গ সমাধান</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            @foreach([
                [
                    'icon' => 'fa-chart-pie',
                    'panelBg' => 'bg-gradient-to-br from-violet-50 to-purple-100/80 border-r border-violet-100',
                    'iconBg' => 'bg-gradient-to-br from-violet-500 to-purple-600',
                    'check' => 'text-violet-600',
                    'corner' => 'bg-violet-100/60',
                    'title' => 'স্মার্ট ড্যাশবোর্ড',
                    'items' => ['বিজনেস ও রেভিনিউ ওভারভিউ', 'NOC ও কালেক্টর ড্যাশবোর্ড', 'লাইভ সেশন ও বিলিং সামারি'],
                ],
                [
                    'icon' => 'fa-users',
                    'panelBg' => 'bg-gradient-to-br from-pink-50 to-rose-100/80 border-r border-pink-100',
                    'iconBg' => 'bg-gradient-to-br from-pink-500 to-rose-600',
                    'check' => 'text-pink-600',
                    'corner' => 'bg-pink-100/60',
                    'title' => 'গ্রাহক ও CRM সেবা',
                    'items' => ['গ্রাহক প্রোফাইল ও সংযোগ নিয়ন্ত্রণ', 'এরিয়া ও কভারেজ জোন ম্যানেজমেন্ট', 'গ্রাহক পোর্টাল ও OTP Quick Pay', 'সাপোর্ট টিকেট ও ফিল্ড জব'],
                ],
                [
                    'icon' => 'fa-file-invoice-dollar',
                    'panelBg' => 'bg-gradient-to-br from-amber-50 to-orange-100/80 border-r border-amber-100',
                    'iconBg' => 'bg-gradient-to-br from-amber-500 to-orange-500',
                    'check' => 'text-amber-600',
                    'corner' => 'bg-amber-100/60',
                    'title' => 'স্বয়ংক্রিয় বিলিং ও হিসাব',
                    'items' => ['অটোমেটিক মাসিক বিলিং ইঞ্জিন', 'ইনভয়েস ও ডিজিটাল রিসিট', 'খরচ ও ফিন্যান্সিয়াল লেজার', 'হোলসেল বিলিং ম্যানেজমেন্ট'],
                ],
                [
                    'icon' => 'fa-network-wired',
                    'panelBg' => 'bg-gradient-to-br from-sky-50 to-blue-100/80 border-r border-sky-100',
                    'iconBg' => 'bg-gradient-to-br from-sky-500 to-blue-600',
                    'check' => 'text-blue-600',
                    'corner' => 'bg-blue-100/60',
                    'title' => 'নেটওয়ার্ক ও MikroTik',
                    'items' => ['MikroTik API ও PPPoE/Hotspot', 'Simple Queue, NAS ও IP Pool', 'নেটওয়ার্ক ম্যাপ ও টপোলজি'],
                ],
                [
                    'icon' => 'fa-server',
                    'panelBg' => 'bg-gradient-to-br from-indigo-50 to-purple-100/80 border-r border-indigo-100',
                    'iconBg' => 'bg-gradient-to-br from-indigo-500 to-purple-600',
                    'check' => 'text-indigo-600',
                    'corner' => 'bg-indigo-100/60',
                    'title' => 'OLT ও ONU অটোমেশন',
                    'items' => ['OLT ও PON পোর্ট ম্যানেজমেন্ট', 'ONU সিঙ্ক ও অটো-লিঙ্কিং', 'অপটিক্যাল পাওয়ার, MAC ও স্ট্যাটাস'],
                ],
                [
                    'icon' => 'fa-sitemap',
                    'panelBg' => 'bg-gradient-to-br from-emerald-50 to-green-100/80 border-r border-emerald-100',
                    'iconBg' => 'bg-gradient-to-br from-emerald-500 to-green-600',
                    'check' => 'text-emerald-600',
                    'corner' => 'bg-emerald-100/60',
                    'title' => 'রিসেলার ও কালেক্টর',
                    'items' => ['রিসেলার ডিরেক্টরি ও ওয়ালেট', 'রিচার্জ, কমিশন ও লেজার', 'ফিল্ড কালেকশন ও ক্যাশ হ্যান্ডওভার'],
                ],
                [
                    'icon' => 'fa-user-tie',
                    'panelBg' => 'bg-gradient-to-br from-rose-50 to-pink-100/80 border-r border-rose-100',
                    'iconBg' => 'bg-gradient-to-br from-rose-500 to-pink-600',
                    'check' => 'text-rose-600',
                    'corner' => 'bg-rose-100/60',
                    'title' => 'স্টাফ ও HRM ম্যানেজমেন্ট',
                    'items' => ['স্টাফ ও এমপ্লয়ি প্রোফাইল', 'দৈনিক হাজিরা (Attendance)', 'স্টাফ কমিশন ও অ্যাক্টিভিটি লগ'],
                ],
                [
                    'icon' => 'fa-chart-line',
                    'panelBg' => 'bg-gradient-to-br from-teal-50 to-cyan-100/80 border-r border-teal-100',
                    'iconBg' => 'bg-gradient-to-br from-teal-500 to-cyan-600',
                    'check' => 'text-teal-600',
                    'corner' => 'bg-teal-100/60',
                    'title' => 'রিপোর্ট ও অ্যানালিটিক্স',
                    'items' => ['কালেকশন ও রেভিনিউ রিপোর্ট', 'BTRC ও MRTG ট্রাফিক রিপোর্ট', 'কালেক্টর ও ইনভেন্টরি রিপোর্ট'],
                ],
                [
                    'icon' => 'fa-shield-halved',
                    'panelBg' => 'bg-gradient-to-br from-blue-50 to-indigo-100/80 border-r border-blue-100',
                    'iconBg' => 'bg-gradient-to-br from-blue-500 to-indigo-600',
                    'check' => 'text-blue-600',
                    'corner' => 'bg-blue-100/60',
                    'title' => 'গেটওয়ে, SMS ও নিরাপত্তা',
                    'items' => ['bKash, SSLCommerz ও Stripe', 'SMS গেটওয়ে ও ইমেইল অ্যালার্ট', 'ইউজার, RBAC রোল ও অডিট লগ'],
                ],
            ] as $feature)
                <div class="relative overflow-hidden bg-white rounded-2xl border border-slate-200/80 flex items-stretch shadow-[0_2px_14px_rgba(15,23,42,0.04)] hover:shadow-[0_6px_20px_rgba(15,23,42,0.08)] transition-shadow">
                    <div class="w-20 sm:w-24 shrink-0 {{ $feature['panelBg'] }} flex items-center justify-center p-3">
                        <span class="w-12 h-12 rounded-2xl {{ $feature['iconBg'] }} text-white flex items-center justify-center text-lg shadow-md">
                            <i class="fas {{ $feature['icon'] }}" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div class="relative flex-1 p-4 sm:p-5 min-w-0">
                        <span class="pointer-events-none absolute -bottom-5 -right-5 w-16 h-16 rounded-full {{ $feature['corner'] }}" aria-hidden="true"></span>
                        <h3 class="relative text-[15px] font-bold text-slate-900 leading-snug mb-2">{{ $feature['title'] }}</h3>
                        <ul class="relative space-y-1">
                            @foreach($feature['items'] as $item)
                                <li class="flex items-start gap-1.5 text-xs text-slate-600 leading-relaxed">
                                    <i class="fas fa-check {{ $feature['check'] }} text-[10px] mt-1 shrink-0" aria-hidden="true"></i>
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- System & Customer Portal Showcase --}}
<section class="py-12 sm:py-16 bg-gradient-to-b from-white via-pink-50/30 to-white border-t border-slate-200/70">
    <div class="public-container">
        <div class="text-center max-w-3xl mx-auto mb-10">
            <span class="inline-flex items-center gap-1.5 px-4 py-1 rounded-full bg-gradient-to-r from-rose-600 to-pink-500 text-white text-[11px] font-semibold tracking-wide mb-3 shadow-sm">
                <i class="fas fa-desktop text-[10px]" aria-hidden="true"></i>
                Accessible Web Portal &amp; Apps
            </span>
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-900">প্রতিটি ব্যবহারকারীর জন্য আলাদা স্মার্ট পোর্টাল</h2>
            <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">
                একটি একীভূত প্ল্যাটফর্মে ISP ব্যবসার সবকিছু সহজ ও কার্যকরভাবে পরিচালনা করুন।<br class="hidden sm:inline">
                অ্যাডমিন, NOC, স্টাফ, রিসেলার ও গ্রাহক—প্রত্যেকের জন্য রয়েছে নিজস্ব ও নিরাপদ অ্যাক্সেস।
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            {{-- Left: 6 Portal Cards --}}
            <div class="lg:col-span-5 space-y-2.5">
                @foreach([
                    ['icon' => 'fa-desktop', 'bg' => 'bg-gradient-to-br from-rose-500 to-pink-600', 'titleColor' => 'text-rose-700', 'title' => 'ISP Admin Portal', 'desc' => 'সম্পূর্ণ ISP পরিচালনা, গ্রাহক, বিলিং, পেমেন্ট, নেটওয়ার্ক ও রিপোর্ট।'],
                    ['icon' => 'fa-sitemap', 'bg' => 'bg-gradient-to-br from-emerald-500 to-green-600', 'titleColor' => 'text-rose-700', 'title' => 'NOC & Network Portal', 'desc' => 'MikroTik, OLT/PON/ONU, নেটওয়ার্ক মনিটরিং ও অপারেশন।'],
                    ['icon' => 'fa-users', 'bg' => 'bg-gradient-to-br from-sky-500 to-blue-600', 'titleColor' => 'text-rose-700', 'title' => 'Staff & Collector Portal', 'desc' => 'স্টাফের দায়িত্ব, বিল সংগ্রহ, পেমেন্ট ও ক্যাশ হ্যান্ডওভার।'],
                    ['icon' => 'fa-layer-group', 'bg' => 'bg-gradient-to-br from-amber-500 to-orange-500', 'titleColor' => 'text-rose-700', 'title' => 'Reseller Portal', 'desc' => 'রিসেলার ওয়ালেট, রিচার্জ, কমিশন, গ্রাহক ও বিলিং কার্যক্রম।'],
                    ['icon' => 'fa-user', 'bg' => 'bg-gradient-to-br from-violet-500 to-purple-600', 'titleColor' => 'text-rose-700', 'title' => 'Customer Self-Service Portal', 'desc' => 'নিজের প্যাকেজ ও ইনভয়েস দেখা, অনলাইন পেমেন্ট এবং সাপোর্ট টিকেট।'],
                    ['icon' => 'fa-credit-card', 'bg' => 'bg-gradient-to-br from-teal-500 to-cyan-600', 'titleColor' => 'text-rose-700', 'title' => 'Quick Pay Portal', 'desc' => 'লগইন ছাড়াই OTP যাচাইয়ের মাধ্যমে দ্রুত অনলাইন বিল পরিশোধ।'],
                ] as $portal)
                    <div class="relative overflow-hidden flex items-center gap-3.5 bg-white rounded-2xl border border-pink-100 px-4 py-2.5 shadow-[0_2px_12px_rgba(219,39,119,0.05)]">
                        <span class="pointer-events-none absolute -bottom-4 -right-3 w-14 h-14 rounded-full bg-pink-100/70" aria-hidden="true"></span>
                        <span class="relative w-11 h-11 rounded-full {{ $portal['bg'] }} text-white flex items-center justify-center text-base shrink-0 shadow-md ring-2 ring-white">
                            <i class="fas {{ $portal['icon'] }}" aria-hidden="true"></i>
                        </span>
                        <div class="relative min-w-0 pr-2">
                            <h3 class="text-sm font-bold text-[#9d174d] leading-snug">{{ $portal['title'] }}</h3>
                            <p class="text-[11px] sm:text-xs text-slate-600 leading-snug mt-0.5">{{ $portal['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Right: Mockup + 6 Bottom Mini Portal Icons --}}
            <div class="lg:col-span-7 flex flex-col items-center">
                <img src="{{ asset('images/landing/system-showcase.png') }}" alt="ISP Management Admin Panel and Customer Mobile Portal" class="w-full max-w-[680px] h-auto object-contain block">

                <div class="grid grid-cols-3 sm:grid-cols-6 gap-2.5 w-full max-w-[620px] mt-4">
                    @foreach([
                        ['icon' => 'fa-desktop', 'color' => 'text-rose-600', 'label' => 'Admin'],
                        ['icon' => 'fa-sitemap', 'color' => 'text-emerald-600', 'label' => 'NOC'],
                        ['icon' => 'fa-users', 'color' => 'text-blue-600', 'label' => 'Staff'],
                        ['icon' => 'fa-handshake', 'color' => 'text-amber-500', 'label' => 'Reseller'],
                        ['icon' => 'fa-user', 'color' => 'text-purple-600', 'label' => 'Customer'],
                        ['icon' => 'fa-credit-card', 'color' => 'text-teal-600', 'label' => 'Quick Pay'],
                    ] as $mini)
                        <div class="bg-white rounded-[20px] border border-pink-100 py-3 px-2 flex flex-col items-center justify-center shadow-[3px_4px_0_0_#ec4899]">
                            <i class="fas {{ $mini['icon'] }} {{ $mini['color'] }} text-2xl mb-1" aria-hidden="true"></i>
                            <span class="text-xs font-bold text-slate-900">{{ $mini['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Custom ISP Solution (Product-Showcase Composition) --}}
<section class="py-12 sm:py-16 lg:py-20 bg-slate-50/70 border-t border-slate-200/80">
    <div class="public-container">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            {{-- Left: Text & CTA (42%) --}}
            <div class="lg:col-span-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-600 mb-2">
                    CUSTOM ISP SOLUTION
                </p>
                <h2 class="text-2xl sm:text-3xl lg:text-[32px] font-bold text-slate-900 leading-[1.3]">
                    আপনার ISP-এর জন্য<br class="hidden sm:inline"> বিশেষ সমাধান প্রয়োজন?
                </h2>
                <p class="mt-2.5 text-sm sm:text-base font-medium text-slate-800 leading-relaxed">
                    আপনার প্রয়োজন অনুযায়ী একটি নমনীয় ও কনফিগারযোগ্য ISP Management Platform
                </p>
                <p class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed max-w-lg">
                    প্রতিটি ISP ব্যবসার বিলিং, নেটওয়ার্ক, রিসেলার এবং গ্রাহক পরিচালনার ধরন আলাদা হতে পারে। আপনার বিদ্যমান অপারেশন অনুযায়ী আমাদের প্ল্যাটফর্মের মডিউল, গেটওয়ে ও ওয়ার্কফ্লো কীভাবে সাজানো যায় তা জানতে আমাদের সাথে যোগাযোগ করুন।
                </p>
                <div class="mt-6">
                    <a href="{{ route('public.contact') }}" class="public-btn-primary h-11 px-5 text-sm inline-flex items-center gap-2">
                        <span>আপনার প্রয়োজন জানান</span>
                        <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>
            </div>

            {{-- Right: Authentic Product Visual (58%) --}}
            <div class="lg:col-span-7 relative flex justify-center lg:justify-end">
                <div class="pointer-events-none absolute inset-6 sm:inset-10 rounded-full bg-blue-100/50 blur-2xl" aria-hidden="true"></div>
                <img src="{{ asset('images/landing/custom-solution-dashboard.jpg') }}?v=2" alt="Configurable ISP Management Platform" class="relative z-10 w-full max-w-[640px] h-auto object-contain block rounded-lg border border-slate-200/80 shadow-[0_12px_36px_rgba(15,23,42,0.08)]">
            </div>
        </div>

        {{-- Bottom: 4 Compact Supporting Capabilities --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 lg:gap-0 lg:divide-x lg:divide-slate-200/80 pt-8 sm:pt-10 mt-8 sm:mt-10 border-t border-slate-200/80">
            @foreach([
                ['icon' => 'fa-sliders', 'title' => 'মডিউল ও ওয়ার্কফ্লো', 'desc' => 'বিলিং, এরিয়া, রিসেলার ও রোল কনফিগারেশন'],
                ['icon' => 'fa-network-wired', 'title' => 'নেটওয়ার্ক ইন্টিগ্রেশন', 'desc' => 'MikroTik, PPPoE ও OLT/PON/ONU'],
                ['icon' => 'fa-chart-pie', 'title' => 'ISP অপারেশন', 'desc' => 'গ্রাহক, বিলিং, কালেকশন ও রিপোর্ট'],
                ['icon' => 'fa-headset', 'title' => 'সেটআপ ও ইন্টিগ্রেশন', 'desc' => 'Payment, SMS Gateway ও অনবোর্ডিং সহায়তা'],
            ] as $cap)
                <div class="flex items-start gap-3.5 lg:px-5 first:lg:pl-0 last:lg:pr-0">
                    <span class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shrink-0">
                        <i class="fas {{ $cap['icon'] }}" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold text-slate-900 leading-snug">{{ $cap['title'] }}</h3>
                        <p class="mt-1 text-xs text-slate-600 leading-relaxed">{{ $cap['desc'] }}</p>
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
<section class="py-8 sm:py-10 bg-gradient-to-r from-[#f4f8ff] via-[#eef5ff] to-[#e6f0ff] border-t border-slate-200/80">
    <div class="public-container">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
            <div class="lg:col-span-6">
                <div class="flex items-center gap-3 mb-2.5">
                    <span class="w-10 h-10 rounded-xl bg-white border border-slate-200/80 shadow-sm flex items-center justify-center text-rose-600 text-lg shrink-0">
                        <i class="fas fa-gift" aria-hidden="true"></i>
                    </span>
                    <h2 class="text-xl sm:text-2xl lg:text-3xl font-bold text-slate-900 leading-snug">
                        ৩ দিনের <span class="text-rose-600">ফ্রি ট্রায়াল</span> দিয়ে আজই শুরু করুন
                    </h2>
                </div>
                <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed max-w-2xl">
                    আপনার পছন্দের প্ল্যান বেছে নিয়ে মোবাইল OTP ভেরিফিকেশনের মাধ্যমে তাৎক্ষণিক অ্যাক্সেস নিন।
                </p>

                <div class="mt-5 flex flex-wrap items-center gap-4 sm:gap-6 text-xs sm:text-sm font-medium text-slate-700">
                    <span class="inline-flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-white border border-slate-200/80 flex items-center justify-center text-rose-600 text-xs shadow-sm">
                            <i class="fas fa-bolt" aria-hidden="true"></i>
                        </span>
                        দ্রুত সেটআপ
                    </span>
                    <span class="hidden sm:inline-block w-px h-5 bg-slate-300" aria-hidden="true"></span>
                    <span class="inline-flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-white border border-slate-200/80 flex items-center justify-center text-blue-600 text-xs shadow-sm">
                            <i class="fas fa-layer-group" aria-hidden="true"></i>
                        </span>
                        মূল ফিচার ব্যবহার
                    </span>
                    <span class="hidden sm:inline-block w-px h-5 bg-slate-300" aria-hidden="true"></span>
                    <span class="inline-flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-white border border-slate-200/80 flex items-center justify-center text-sky-600 text-xs shadow-sm">
                            <i class="fas fa-shield-halved" aria-hidden="true"></i>
                        </span>
                        কোনো বাধ্যবাধকতা নেই
                    </span>
                </div>
            </div>

            <div class="lg:col-span-3 flex justify-center">
                <img src="{{ asset('images/landing/trial-cta-mockup.png') }}?v=3" alt="Start 3-Day Free Trial" class="w-full max-w-[230px] h-auto object-contain block">
            </div>

            <div class="lg:col-span-3 flex justify-center lg:justify-end">
                <a href="{{ route('plans.index') }}" class="inline-flex items-center justify-center gap-2 px-6 h-11 rounded-lg bg-gradient-to-r from-rose-600 to-pink-500 hover:from-rose-700 hover:to-pink-600 text-white text-sm font-semibold shadow-sm transition-all whitespace-nowrap">
                    <span>Start Free Trial</span>
                    <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
