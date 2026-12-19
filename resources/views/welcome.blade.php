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
<section class="py-12 sm:py-16 bg-white border-t border-slate-200/70">
    <div class="public-container">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            <div class="lg:col-span-5">
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-rose-50 text-rose-600 text-[11px] font-semibold uppercase tracking-wider mb-3">
                    <i class="fas fa-desktop text-[10px]" aria-hidden="true"></i>
                    WEB & MOBILE PORTAL
                </span>
                <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 leading-snug">
                    অ্যাডমিন প্যানেল ও গ্রাহক পোর্টাল—সবকিছু হাতের মুঠোয়
                </h2>
                <p class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed">
                    মাসিক বিলিং ও আদায়ের গ্রাফ, সক্রিয় গ্রাহক স্ট্যাটাস, MikroTik/OLT নিয়ন্ত্রণ এবং গ্রাহকদের জন্য সহজ মোবাইল-বান্ধব সেলফ-সার্ভিস পোর্টাল ও OTP বিল পেমেন্ট।
                </p>
                <ul class="mt-4 space-y-2 text-xs sm:text-sm text-slate-700">
                    <li class="flex items-center gap-2">
                        <i class="fas fa-circle-check text-rose-600 text-xs" aria-hidden="true"></i>
                        <span>রিয়েল-টাইম মাসিক বিলিং ও আদায় বিশ্লেষণ</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <i class="fas fa-circle-check text-rose-600 text-xs" aria-hidden="true"></i>
                        <span>গ্রাহকের প্যাকেজ, বিল পরিশোধ ও সাপোর্ট টিকেট</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <i class="fas fa-circle-check text-rose-600 text-xs" aria-hidden="true"></i>
                        <span>ডেস্কটপ, ট্যাবলেট ও মোবাইলে সম্পূর্ণ রেসপনসিভ</span>
                    </li>
                </ul>
                <div class="mt-6">
                    <a href="{{ route('plans.index') }}" class="inline-flex items-center gap-2 px-5 h-10 rounded-full bg-gradient-to-r from-rose-600 to-pink-500 hover:from-rose-700 hover:to-pink-600 text-white text-xs sm:text-sm font-semibold shadow-sm transition-all">
                        <span>৩ দিনের ফ্রি ট্রায়াল শুরু করুন</span>
                        <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <div class="lg:col-span-7 flex justify-center lg:justify-end">
                <img src="{{ asset('images/landing/system-showcase.png') }}" alt="ISP Management Admin Panel and Customer Mobile Portal" class="w-full max-w-[640px] h-auto object-contain block">
            </div>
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
