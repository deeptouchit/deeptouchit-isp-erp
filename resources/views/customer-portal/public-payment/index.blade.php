<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Da+2:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>{{ __('অনলাইন বিল পরিশোধ') }} - {{ $tenant->company_name ?? $tenant->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .public-payment-page { background: #f5f8fc; font-family: "Baloo Da 2", "Hind Siliguri", "Source Sans 3", system-ui, sans-serif !important; }
        .public-payment-page *, .public-payment-page button, .public-payment-page input { font-family: inherit; }
        .public-payment-page .pp-header { box-shadow: 0 8px 24px rgba(15, 46, 86, .07); }
        .public-payment-page .pp-hero { background: linear-gradient(125deg, #06285e 0%, #0b66c3 55%, #19a0e8 100%); }
        .public-payment-page .pp-hero h1 { letter-spacing: -.03em; text-shadow: 0 2px 12px rgba(0, 20, 70, .18); }
        .public-payment-page .pp-card { border-color: #dbe6f1; box-shadow: 0 16px 40px rgba(16, 54, 92, .10); }
        .public-payment-page .pp-card-header { background: linear-gradient(110deg, #0d6efd, #084ca1); }
        .public-payment-page input:focus { box-shadow: 0 0 0 4px rgba(13, 110, 253, .12); }
        @media (max-width: 640px) {
            .public-payment-page .pp-hero { padding-top: 1.25rem; padding-bottom: 2.75rem; }
            .public-payment-page .pp-hero h1 { font-size: 1.55rem; }
            .public-payment-page .pp-hero p { font-size: .72rem; }
            .public-payment-page .pp-card { border-radius: 14px; box-shadow: 0 10px 28px rgba(16, 54, 92, .09); }
            .public-payment-page .pp-card-header { padding: .8rem 1rem; }
            .public-payment-page .pp-content { padding-left: .75rem; padding-right: .75rem; }
        }
    </style>
</head>
<body class="public-payment-page min-h-screen bg-slate-50 text-slate-800 antialiased flex flex-col font-sans">
@php
    $lookupUrl = $isSlugRoute
        ? route('public.payment.slug.lookup', ['tenant' => $tenant->slug])
        : route('public.payment.lookup');
    $verifyOtpUrl = $isSlugRoute
        ? route('public.payment.slug.verify-otp', ['tenant' => $tenant->slug])
        : route('public.payment.verify-otp');
    $checkoutUrl = $isSlugRoute
        ? route('public.payment.slug.checkout', ['tenant' => $tenant->slug])
        : route('public.payment.checkout');
    $homeUrl = $isSlugRoute
        ? route('public.payment.slug.index', ['tenant' => $tenant->slug])
        : route('public.payment.index');
    $loginUrl = route('customer.portal.clean.login', ['tenant' => $tenant->slug]);
    $brandName = $tenant->company_name ?: $tenant->name;
    $logoPath = trim((string) ($tenant->logo ?? $tenant->logo_path ?? $tenant->company_logo ?? ''));
    $logoUrl = $logoPath !== '' ? asset('storage/' . ltrim($logoPath, '/')) : null;
@endphp

{{-- Top Navigation Bar --}}
<header class="pp-header sticky top-0 z-30 bg-white/90 backdrop-blur-xl border-b border-slate-200/70 shadow-sm">
    <div class="max-w-6xl mx-auto px-3 sm:px-6 h-[60px] sm:h-16 flex items-center justify-between gap-3">
        {{-- Brand Logo & Name --}}
        <a href="{{ $homeUrl }}" class="flex items-center gap-2.5 min-w-0">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-9 w-9 sm:h-10 sm:w-10 rounded-lg object-contain border border-slate-100 bg-white flex-shrink-0">
            @else
                <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-lg bg-gradient-to-br from-[#0b66c3] to-[#063b87] text-white flex items-center justify-center flex-shrink-0 shadow-xs">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M3.6 9h16.8M3.6 15h16.8"/>
                        <path d="M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>
                    </svg>
                </div>
            @endif
            <div class="min-w-0">
                <p class="text-sm sm:text-base font-extrabold text-[#0b3b78] leading-tight truncate">{{ $brandName }}</p>
                <p class="text-[11px] font-medium text-slate-500 leading-tight truncate">{{ __('অনলাইন বিলিং ও গ্রাহক সেবা') }}</p>
            </div>
        </a>

        {{-- Desktop Navigation --}}
        <nav class="hidden lg:flex items-center gap-1.5 text-sm font-semibold text-slate-700" aria-label="{{ __('Main Navigation') }}">
            <a href="{{ $homeUrl }}" class="px-3 py-1.5 rounded-full hover:bg-slate-100 flex items-center gap-1.5 transition">
                <svg class="w-4 h-4 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
                <span>{{ __('হোম') }}</span>
            </a>
            <button type="button" data-open-modal="packages-modal" class="px-3 py-1.5 rounded-full hover:bg-slate-100 flex items-center gap-1.5 transition cursor-pointer">
                <svg class="w-4 h-4 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/></svg>
                <span>{{ __('প্যাকেজ') }}</span>
            </button>
            <a href="#bill-pay-section" class="px-4 py-1.5 rounded-full bg-gradient-to-r from-[#0d6efd] to-[#084ca1] text-white shadow-sm flex items-center gap-1.5">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>
                <span>{{ __('বিল পরিশোধ') }}</span>
            </a>
            <button type="button" data-open-modal="contact-modal" class="px-3 py-1.5 rounded-full hover:bg-slate-100 flex items-center gap-1.5 transition cursor-pointer">
                <svg class="w-4 h-4 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
                <span>{{ __('সাপোর্ট') }}</span>
            </button>
            <button type="button" data-open-modal="contact-modal" class="px-3 py-1.5 rounded-full hover:bg-slate-100 flex items-center gap-1.5 transition cursor-pointer">
                <svg class="w-4 h-4 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                <span>{{ __('যোগাযোগ') }}</span>
            </button>
        </nav>

        {{-- Right Action + Mobile Menu Toggle --}}
        <div class="flex items-center gap-2 flex-shrink-0">
            <a href="{{ $loginUrl }}" class="hidden lg:flex px-4 py-2 rounded-full bg-gradient-to-r from-[#0b58b3] to-[#063b87] hover:opacity-95 text-white text-sm font-semibold shadow-sm items-center gap-1.5 whitespace-nowrap">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20a8 8 0 0 1 16 0"/></svg>
                <span>{{ __('গ্রাহক পোর্টাল') }}</span>
            </a>
            <button id="mobile-menu-btn" type="button" aria-expanded="false" aria-controls="mobile-nav-drawer" aria-label="{{ __('Menu') }}" class="lg:hidden p-2 rounded-md text-slate-800 hover:bg-slate-100">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>

    {{-- Mobile Navigation Drawer --}}
    <div id="mobile-nav-drawer" class="hidden lg:hidden border-t border-slate-100 bg-white px-4 py-3 space-y-1.5 text-sm font-semibold text-slate-700">
        <a href="{{ $homeUrl }}" class="block px-3 py-2 rounded-md hover:bg-slate-50">{{ __('হোম') }}</a>
        <button type="button" data-open-modal="packages-modal" class="w-full text-left px-3 py-2 rounded-md hover:bg-slate-50">{{ __('প্যাকেজ') }}</button>
        <a href="#bill-pay-section" class="block px-3 py-2 rounded-md bg-blue-50 text-[#0b66c3]">{{ __('বিল পরিশোধ') }}</a>
        <button type="button" data-open-modal="contact-modal" class="w-full text-left px-3 py-2 rounded-md hover:bg-slate-50">{{ __('সাপোর্ট ও যোগাযোগ') }}</button>
        <a href="{{ $loginUrl }}" class="block px-3 py-2 rounded-md bg-gradient-to-r from-[#0b58b3] to-[#063b87] text-white text-center">{{ __('গ্রাহক পোর্টাল') }}</a>
    </div>
</header>

{{-- Hero Wave Banner --}}
<section class="pp-hero relative overflow-hidden bg-gradient-to-br from-[#06285e] via-[#0b66c3] to-[#1499e8] text-white pt-6 pb-10 sm:pt-12 sm:pb-20">
    {{-- Subtle Wave Glow --}}
    <div class="pointer-events-none absolute inset-0 opacity-25" style="background: radial-gradient(circle at 78% 35%, #60a5fa, transparent 52%);"></div>

    <div class="relative max-w-6xl mx-auto px-4 sm:px-6 flex flex-row items-center justify-between gap-3 sm:gap-6">
        <div class="flex-1 min-w-0 flex items-start gap-2.5 sm:gap-4">
            <div class="hidden sm:block w-1.5 h-16 bg-amber-400 rounded-full flex-shrink-0 mt-1"></div>
            <div class="min-w-0">
                <h1 class="text-[22px] sm:text-4xl font-extrabold tracking-tight leading-tight">
                    <span>{{ __('অনলাইন বিল') }}</span>
                    <span class="text-amber-400">{{ __('পরিশোধ') }}</span>
                </h1>
                <p class="mt-2 text-[11px] sm:text-base text-blue-100 font-medium leading-snug max-w-xl">
                    {{ __('দ্রুত, নিরাপদ ও সহজে আপনার ইন্টারনেট বিল পরিশোধ করুন') }}
                </p>
            </div>
        </div>

        {{-- Laptop + Wi-Fi Router Illustration (Visible on both Mobile & Desktop) --}}
        <div class="flex justify-end flex-shrink-0">
            <svg class="w-[108px] sm:w-56 md:w-72 h-auto drop-shadow-xl opacity-95" viewBox="0 0 320 175" fill="none" aria-hidden="true">
                {{-- Leaf accent --}}
                <path d="M58 140c-22-18-26-44-12-64 16 14 26 36 22 64H58Z" fill="#22c55e" opacity=".85"/>
                <path d="M44 140c-18-10-28-28-24-48 16 8 28 24 28 48h-4Z" fill="#4ade80" opacity=".85"/>
                {{-- Laptop screen --}}
                <rect x="78" y="18" width="164" height="106" rx="10" fill="#e2e8f0"/>
                <rect x="85" y="25" width="150" height="92" rx="6" fill="url(#laptopGrad)"/>
                {{-- Laptop Wi-Fi + ISP --}}
                <path d="M135 58a35 35 0 0 1 50 0" stroke="#ffffff" stroke-width="5" stroke-linecap="round"/>
                <path d="M144 68a22 22 0 0 1 32 0" stroke="#ffffff" stroke-width="5" stroke-linecap="round"/>
                <circle cx="160" cy="77" r="3.5" fill="#ffffff"/>
                <text x="160" y="102" text-anchor="middle" fill="#ffffff" font-size="22" font-weight="800" font-family="sans-serif">ISP</text>
                {{-- Laptop base --}}
                <path d="M62 124h196l12 14H50l12-14Z" fill="#cbd5e1"/>
                <rect x="142" y="128" width="36" height="4" rx="2" fill="#94a3b8"/>
                {{-- Router --}}
                <path d="M212 120V82M276 120V74" stroke="#1e3a8a" stroke-width="6" stroke-linecap="round"/>
                <rect x="196" y="118" width="96" height="32" rx="7" fill="#0f2957"/>
                <rect x="200" y="121" width="88" height="8" rx="4" fill="#1d4ed8" opacity=".45"/>
                <circle cx="214" cy="136" r="3" fill="#4ade80"/>
                <circle cx="228" cy="136" r="3" fill="#4ade80"/>
                <circle cx="242" cy="136" r="3" fill="#4ade80"/>
                <circle cx="256" cy="136" r="3" fill="#38bdf8"/>
                <defs>
                    <linearGradient id="laptopGrad" x1="85" y1="25" x2="235" y2="117" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#38bdf8"/>
                        <stop offset="1" stop-color="#0369a1"/>
                    </linearGradient>
                </defs>
            </svg>
        </div>
    </div>

    {{-- Bottom Curved Wave --}}
    <svg class="absolute bottom-0 left-0 w-full h-7 sm:h-11 text-[#f0f6fc]" viewBox="0 0 1440 60" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
        <path d="M0,25 C360,65 1080,-10 1440,35 L1440,60 L0,60 Z"/>
    </svg>
</section>

{{-- Main Content --}}
<main id="bill-pay-section" class="pp-content flex-1 max-w-6xl w-full mx-auto px-3 sm:px-6 -mt-4 sm:-mt-8 pb-8 relative z-10 space-y-4 sm:space-y-5">
    {{-- Flash Alerts --}}
    @if(session('success'))
        <div role="status" class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-800 shadow-xs">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div role="alert" class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-xs sm:text-sm font-semibold text-rose-800 shadow-xs">
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div role="alert" class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-xs sm:text-sm font-semibold text-rose-800 shadow-xs">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">
        {{-- Left Column: Bill Lookup + Payment Methods --}}
        <div class="lg:col-span-7 space-y-5">
            {{-- Bill Payment Card --}}
            <section class="pp-card bg-white rounded-lg border border-slate-200/90 shadow-lg shadow-slate-200/60 overflow-hidden">
                <div class="pp-card-header bg-gradient-to-r from-[#0d6efd] to-[#084ca1] px-4 sm:px-5 py-3 flex items-center gap-2.5 text-white">
                    <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>
                    <h2 class="text-base sm:text-lg font-bold tracking-tight">{{ __('বিল পরিশোধ করুন') }}</h2>
                </div>

                <div class="p-4 sm:p-5 space-y-4">
                    <form id="public-lookup-form" class="space-y-3">
                        <div>
                            <label for="lookup-identifier" class="block text-xs sm:text-sm font-bold text-slate-800 mb-1.5">
                                {{ __('আপনার গ্রাহক আইডি বা মোবাইল নম্বর দিন') }} <span class="text-rose-600">*</span>
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20a8 8 0 0 1 16 0"/></svg>
                                </span>
                                <input
                                    id="lookup-identifier"
                                    type="text"
                                    name="identifier"
                                    required
                                    autocomplete="off"
                                    placeholder="{{ __('যেমন: CUS-1001 বা 017XXXXXXXX') }}"
                                    class="w-full h-11 pl-10 pr-3.5 rounded-md border border-slate-300 bg-slate-50/70 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-[#0b66c3] focus:outline-none focus:ring-2 focus:ring-[#0b66c3]/20"
                                >
                            </div>
                        </div>

                        <p id="lookup-error" role="alert" class="hidden text-xs font-semibold text-rose-600"></p>

                        <button
                            id="lookup-submit-btn"
                            type="submit"
                            class="w-full h-11 rounded-md bg-gradient-to-r from-[#0d6efd] to-[#084ca1] hover:opacity-95 text-white text-sm font-bold shadow-sm flex items-center justify-center gap-2 transition cursor-pointer disabled:opacity-60"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                            <span id="lookup-btn-label">{{ __('বিল খুঁজুন') }}</span>
                        </button>
                    </form>

                    {{-- OTP Verification Step (Revealed after lookup) --}}
                    <div id="otp-verify-box" class="hidden pt-4 border-t border-slate-200 space-y-3">
                        <div class="rounded-md bg-blue-50 border border-blue-200 px-3.5 py-2.5 text-xs font-semibold text-[#084ca1]" id="otp-sent-msg"></div>
                        <form id="public-otp-form" class="space-y-2.5">
                            <input type="hidden" id="otp-token-input" value="">
                            <div>
                                <label for="otp-code-input" class="block text-xs font-bold text-slate-800 mb-1">
                                    {{ __('৬ সংখ্যার OTP কোড দিন') }} <span class="text-rose-600">*</span>
                                </label>
                                <div class="flex gap-2">
                                    <input
                                        id="otp-code-input"
                                        type="text"
                                        inputmode="numeric"
                                        pattern="[0-9]{6}"
                                        maxlength="6"
                                        required
                                        autocomplete="one-time-code"
                                        placeholder="123456"
                                        class="flex-1 min-w-0 h-11 px-3.5 rounded-md border border-slate-300 bg-slate-50/70 text-center font-mono tracking-widest text-base font-bold text-slate-900 focus:bg-white focus:border-[#0b66c3] focus:outline-none focus:ring-2 focus:ring-[#0b66c3]/20"
                                    >
                                    <button
                                        id="otp-submit-btn"
                                        type="submit"
                                        class="h-11 px-4 rounded-md bg-[#0b66c3] hover:bg-[#084ca1] text-white text-xs sm:text-sm font-bold whitespace-nowrap transition cursor-pointer disabled:opacity-60"
                                    >
                                        {{ __('OTP যাচাই করুন') }}
                                    </button>
                                </div>
                            </div>
                            <p id="otp-error" role="alert" class="hidden text-xs font-semibold text-rose-600"></p>
                            <div class="flex items-center justify-between text-[11px] text-slate-500">
                                <span>{{ __('OTP ৫ মিনিট পর্যন্ত কার্যকর থাকবে।') }}</span>
                                <button type="button" id="otp-resend-btn" class="text-[#0b66c3] font-bold hover:underline cursor-pointer disabled:text-slate-400 disabled:no-underline disabled:cursor-not-allowed">{{ __('পুনরায় OTP পাঠান') }}</button>
                            </div>
                        </form>
                    </div>

                    {{-- Dynamic Bill Lookup Result (Revealed after OTP verification) --}}
                    <div id="bill-result-card" class="hidden pt-4 border-t border-slate-200 space-y-4">
                        <div class="rounded-md bg-slate-50 border border-slate-200 p-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p id="res-customer-name" class="text-sm font-bold text-slate-900 truncate"></p>
                                <p class="text-xs text-slate-500 font-mono truncate">
                                    <span id="res-customer-id"></span> &middot; <span id="res-customer-phone"></span>
                                </p>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <span id="res-customer-status" class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-[#084ca1]"></span>
                                <p id="res-package-name" class="text-[11px] text-slate-600 font-semibold mt-0.5"></p>
                            </div>
                        </div>

                        <div id="no-due-box" class="hidden rounded-md bg-emerald-50 border border-emerald-200 p-3 text-center text-xs sm:text-sm font-semibold text-emerald-800">
                            {{ __('আপনার অ্যাকাউন্টে কোনো বকেয়া বিল নেই।') }}
                        </div>

                        <form id="public-checkout-form" method="POST" action="{{ $checkoutUrl }}" class="hidden space-y-3.5">
                            @csrf
                            <input type="hidden" name="verified_token" id="checkout-verified-token" value="">
                            <input type="hidden" name="customer_id" id="checkout-customer-id" value="">
                            <input type="hidden" name="invoice_id" id="checkout-invoice-id" value="">
                            <input type="hidden" name="gateway" id="checkout-gateway" value="">
                            <input type="hidden" name="idempotency_key" id="checkout-idempotency-key" value="">

                            <div class="space-y-1.5">
                                <p class="text-xs font-bold text-slate-700">{{ __('বকেয়া ইনভয়েস নির্বাচন করুন') }}</p>
                                <div id="invoice-list" class="space-y-2"></div>
                            </div>

                            <div class="space-y-1.5">
                                <p class="text-xs font-bold text-slate-700">{{ __('পেমেন্ট মাধ্যম নির্বাচন করুন') }}</p>
                                <div id="gateway-list" class="grid grid-cols-2 sm:grid-cols-3 gap-2"></div>
                                <p id="no-gateway-msg" class="hidden text-xs font-semibold text-rose-600">{{ __('বর্তমানে কোনো অনলাইন পেমেন্ট গেটওয়ে সক্রিয় নেই।') }}</p>
                            </div>

                            <button
                                id="pay-now-btn"
                                type="submit"
                                class="w-full h-11 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition cursor-pointer disabled:opacity-60"
                            >
                                {{ __('নিরাপদে বিল পরিশোধ করুন') }}
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            {{-- Dynamic Payment Gateways Strip --}}
            @php
                $gwCount = count($gateways);
                $gwGridClass = match (true) {
                    $gwCount <= 1 => 'grid-cols-1 max-w-[180px] mx-auto lg:mx-0',
                    $gwCount === 2 => 'grid-cols-2',
                    $gwCount === 3 => 'grid-cols-3',
                    default => 'grid-cols-4',
                };
            @endphp
            <section class="space-y-2.5">
                <h3 class="text-sm sm:text-base font-extrabold text-slate-900 text-center lg:text-left px-0.5">{{ __('যে মাধ্যমে বিল পরিশোধ করতে পারবেন') }}</h3>
                @if($gwCount > 0)
                    <div class="grid {{ $gwGridClass }} gap-2 sm:gap-2.5">
                        @foreach($gateways as $gw)
                            <div class="bg-white rounded-lg border border-slate-200/90 shadow-xs py-2 sm:py-0 sm:h-14 px-1.5 sm:px-3 flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 text-center">
                                @if(!empty($gw['logo_url']))
                                    <img src="{{ $gw['logo_url'] }}" alt="{{ $gw['name'] }}" class="h-6 sm:h-7 w-auto max-w-full object-contain">
                                @elseif($gw['slug'] === 'bkash')
                                    <svg class="w-6 h-6 text-[#e2136e]" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L4 9l5 3-3 10 10-8-4-2 6-10z"/></svg>
                                    <span class="text-[11px] sm:text-sm font-extrabold text-[#e2136e]">{{ $gw['name'] }}</span>
                                @elseif($gw['slug'] === 'nagad')
                                    <span class="w-6 h-6 rounded-full bg-[#f26522] text-white text-xs flex items-center justify-center font-bold">ন</span>
                                    <span class="text-[11px] sm:text-sm font-extrabold text-[#f26522]">{{ $gw['name'] }}</span>
                                @elseif($gw['slug'] === 'rocket')
                                    <span class="px-2 py-1 rounded bg-[#8c3494] text-white text-[10px] sm:text-xs font-extrabold leading-tight">{{ $gw['name'] }}</span>
                                @elseif($gw['slug'] === 'card')
                                    <span class="inline-flex flex-col sm:flex-row items-center gap-1 px-2 py-1 rounded bg-[#083b7a] text-white text-[10px] sm:text-xs font-bold leading-tight">
                                        <span class="flex -space-x-1"><span class="w-2.5 h-2.5 sm:w-3 sm:h-3 rounded-full bg-rose-500"></span><span class="w-2.5 h-2.5 sm:w-3 sm:h-3 rounded-full bg-amber-400"></span></span>
                                        <span>{{ $gw['name'] }}</span>
                                    </span>
                                @else
                                    <span class="text-[11px] sm:text-xs font-bold text-slate-700">{{ $gw['name'] }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="bg-white rounded-lg border border-slate-200 p-3 text-xs text-slate-500 text-center lg:text-left">
                        {{ __('অনলাইন পেমেন্ট গেটওয়ে কনফিগার করা হয়নি।') }}
                    </div>
                @endif
            </section>
        </div>

        {{-- Right Column: Steps Card (Horizontal 4-step on Mobile, Vertical + Bill SVG on Desktop) --}}
        <aside class="lg:col-span-5">
            <div class="bg-white rounded-lg border border-slate-200/90 shadow-md p-3.5 sm:p-6 space-y-3.5 sm:space-y-4">
                <h2 class="text-sm sm:text-lg font-extrabold text-[#0b3b78] text-center lg:text-left">{{ __('বিল পরিশোধের ধাপ') }}</h2>

                {{-- Mobile Horizontal 4-Step Flow (< lg) --}}
                <div class="lg:hidden grid grid-cols-7 items-start text-center gap-0.5">
                    <div class="flex flex-col items-center">
                        <div class="w-9 h-9 rounded-full bg-[#0b66c3] text-white flex items-center justify-center shadow-xs">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20a8 8 0 0 1 16 0"/></svg>
                        </div>
                        <span class="mt-1 w-4 h-4 rounded-full bg-[#084ca1] text-white text-[10px] font-bold flex items-center justify-center">১</span>
                        <span class="mt-1 text-[10px] font-semibold text-slate-700 leading-snug">{{ __('গ্রাহক আইডি দিন') }}</span>
                    </div>
                    <div class="h-9 flex items-center justify-center text-[#0b66c3] font-bold text-base">&rsaquo;</div>
                    <div class="flex flex-col items-center">
                        <div class="w-9 h-9 rounded-full bg-[#0b66c3] text-white flex items-center justify-center shadow-xs">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6M9 12h6"/></svg>
                        </div>
                        <span class="mt-1 w-4 h-4 rounded-full bg-[#084ca1] text-white text-[10px] font-bold flex items-center justify-center">২</span>
                        <span class="mt-1 text-[10px] font-semibold text-slate-700 leading-snug">{{ __('OTP ও বিল দেখুন') }}</span>
                    </div>
                    <div class="h-9 flex items-center justify-center text-[#0b66c3] font-bold text-base">&rsaquo;</div>
                    <div class="flex flex-col items-center">
                        <div class="w-9 h-9 rounded-full bg-[#0b66c3] text-white flex items-center justify-center shadow-xs">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                        </div>
                        <span class="mt-1 w-4 h-4 rounded-full bg-[#084ca1] text-white text-[10px] font-bold flex items-center justify-center">৩</span>
                        <span class="mt-1 text-[10px] font-semibold text-slate-700 leading-snug">{{ __('পেমেন্ট করুন') }}</span>
                    </div>
                    <div class="h-9 flex items-center justify-center text-[#0b66c3] font-bold text-base">&rsaquo;</div>
                    <div class="flex flex-col items-center">
                        <div class="w-9 h-9 rounded-full bg-[#0b66c3] text-white flex items-center justify-center shadow-xs">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m5 13 4 4L19 7"/></svg>
                        </div>
                        <span class="mt-1 w-4 h-4 rounded-full bg-[#084ca1] text-white text-[10px] font-bold flex items-center justify-center">৪</span>
                        <span class="mt-1 text-[10px] font-semibold text-slate-700 leading-snug">{{ __('পরিশোধ সম্পন্ন') }}</span>
                    </div>
                </div>

                {{-- Desktop Vertical 4-Step Flow (lg+) --}}
                <div class="hidden lg:flex items-center justify-between gap-4">
                    <ol class="relative space-y-5 flex-1">
                        <div class="absolute left-3.5 top-3 bottom-3 w-0.5 bg-blue-200" aria-hidden="true"></div>

                        <li class="relative flex items-center gap-3">
                            <span class="relative z-10 w-7 h-7 rounded-full bg-[#0b66c3] text-white text-xs font-bold flex items-center justify-center flex-shrink-0 shadow-xs">1</span>
                            <span class="text-sm font-semibold text-slate-700">{{ __('গ্রাহক আইডি/অ্যাকাউন্ট নম্বর দিন') }}</span>
                        </li>
                        <li class="relative flex items-center gap-3">
                            <span class="relative z-10 w-7 h-7 rounded-full bg-[#0b66c3] text-white text-xs font-bold flex items-center justify-center flex-shrink-0 shadow-xs">2</span>
                            <span class="text-sm font-semibold text-slate-700">{{ __('আপনার বিলের তথ্য দেখুন') }}</span>
                        </li>
                        <li class="relative flex items-center gap-3">
                            <span class="relative z-10 w-7 h-7 rounded-full bg-[#0b66c3] text-white text-xs font-bold flex items-center justify-center flex-shrink-0 shadow-xs">3</span>
                            <span class="text-sm font-semibold text-slate-700">{{ __('পেমেন্ট মাধ্যম নির্বাচন করুন') }}</span>
                        </li>
                        <li class="relative flex items-center gap-3">
                            <span class="relative z-10 w-7 h-7 rounded-full bg-[#0b66c3] text-white text-xs font-bold flex items-center justify-center flex-shrink-0 shadow-xs">4</span>
                            <span class="text-sm font-semibold text-slate-700">{{ __('নিরাপদে বিল পরিশোধ সম্পন্ন করুন') }}</span>
                        </li>
                    </ol>

                    {{-- Tilted Bill Receipt SVG --}}
                    <div class="flex-shrink-0">
                        <svg class="w-28 h-auto drop-shadow-md" viewBox="0 0 120 145" fill="none" aria-hidden="true">
                            <g transform="rotate(8 60 70)">
                                <rect x="18" y="10" width="80" height="118" rx="6" fill="#ffffff" stroke="#cbd5e1" stroke-width="2"/>
                                <text x="58" y="34" text-anchor="middle" fill="#1e3a8a" font-size="14" font-weight="800" font-family="sans-serif">BILL</text>
                                <path d="M40 50a24 24 0 0 1 36 0" stroke="#0b66c3" stroke-width="3.5" stroke-linecap="round"/>
                                <path d="M46 57a15 15 0 0 1 24 0" stroke="#0b66c3" stroke-width="3.5" stroke-linecap="round"/>
                                <circle cx="58" cy="64" r="2.5" fill="#0b66c3"/>
                                <rect x="30" y="78" width="56" height="4" rx="2" fill="#cbd5e1"/>
                                <rect x="30" y="90" width="42" height="4" rx="2" fill="#cbd5e1"/>
                                <rect x="30" y="102" width="48" height="4" rx="2" fill="#cbd5e1"/>
                            </g>
                            <circle cx="90" cy="112" r="18" fill="#22c55e" stroke="#ffffff" stroke-width="3"/>
                            <path d="m82 112 5 5 11-11" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</main>

{{-- Bottom 4-Column Trust Feature Bar (Compact 4-col with dividers on Mobile, Icon+Text on Desktop) --}}
<footer class="bg-white border-t border-slate-200/80 py-3.5 sm:py-5 px-2 sm:px-6 mt-auto">
    <div class="max-w-6xl mx-auto grid grid-cols-4 divide-x divide-slate-200 lg:divide-x-0 lg:gap-4">
        <div class="flex flex-col lg:flex-row items-center lg:items-center text-center lg:text-left gap-1.5 lg:gap-3 px-1">
            <div class="w-8 h-8 lg:w-10 lg:h-10 rounded-lg bg-blue-50 text-[#0b66c3] flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 lg:w-5 lg:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
            </div>
            <div>
                <p class="text-[10.5px] sm:text-xs lg:text-sm font-bold text-[#0b3b78] leading-tight">{{ __('নিরাপদ পেমেন্ট') }}</p>
                <p class="hidden lg:block text-[11px] text-slate-500">{{ __('এনক্রিপ্টেড ও সুরক্ষিত লেনদেন') }}</p>
            </div>
        </div>
        <div class="flex flex-col lg:flex-row items-center lg:items-center text-center lg:text-left gap-1.5 lg:gap-3 px-1">
            <div class="w-8 h-8 lg:w-10 lg:h-10 rounded-lg bg-blue-50 text-[#0b66c3] flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 lg:w-5 lg:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
            </div>
            <div>
                <p class="text-[10.5px] sm:text-xs lg:text-sm font-bold text-[#0b3b78] leading-tight">{{ __('দ্রুত পরিশোধ') }}</p>
                <p class="hidden lg:block text-[11px] text-slate-500">{{ __('কয়েক মিনিটেই সম্পন্ন') }}</p>
            </div>
        </div>
        <div class="flex flex-col lg:flex-row items-center lg:items-center text-center lg:text-left gap-1.5 lg:gap-3 px-1">
            <div class="w-8 h-8 lg:w-10 lg:h-10 rounded-lg bg-blue-50 text-[#0b66c3] flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 lg:w-5 lg:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            </div>
            <div>
                <p class="text-[10.5px] sm:text-xs lg:text-sm font-bold text-[#0b3b78] leading-tight">{{ __('বিল রিমাইন্ডার') }}</p>
                <p class="hidden lg:block text-[11px] text-slate-500">{{ __('বিলের সময় নোটিফিকেশন') }}</p>
            </div>
        </div>
        <div class="flex flex-col lg:flex-row items-center lg:items-center text-center lg:text-left gap-1.5 lg:gap-3 px-1">
            <div class="w-8 h-8 lg:w-10 lg:h-10 rounded-lg bg-blue-50 text-[#0b66c3] flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 lg:w-5 lg:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
            </div>
            <div>
                <p class="text-[10.5px] sm:text-xs lg:text-sm font-bold text-[#0b3b78] leading-tight">{{ __('২৪/৭ সাপোর্ট') }}</p>
                <p class="hidden lg:block text-[11px] text-slate-500">{{ $tenant->phone ?: __('যেকোনো সময় সহায়তা') }}</p>
            </div>
        </div>
    </div>
</footer>

{{-- Dynamic Packages Modal --}}
<div id="packages-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-lg border border-slate-200 shadow-xl w-full max-w-lg max-h-[80vh] flex flex-col overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm sm:text-base font-bold text-slate-900">{{ __('ইন্টারনেট প্যাকেজসমূহ') }} - {{ $brandName }}</h3>
            <button type="button" data-close-modal class="text-slate-400 hover:text-slate-700 text-lg leading-none px-1">&times;</button>
        </div>
        <div class="p-4 overflow-y-auto space-y-2.5">
            @forelse($packages as $pkg)
                <div class="rounded-md border border-slate-200 p-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900 truncate">{{ $pkg->package_name ?: $pkg->name }}</p>
                        @if($pkg->download_speed || $pkg->upload_speed)
                            <p class="text-xs text-slate-500">{{ $pkg->download_speed ?: '—' }} / {{ $pkg->upload_speed ?: '—' }}</p>
                        @endif
                    </div>
                    <span class="text-sm font-extrabold font-mono text-[#0b66c3] whitespace-nowrap">@currency($pkg->price)</span>
                </div>
            @empty
                <p class="text-xs text-slate-500 text-center py-4">{{ __('কোনো সক্রিয় প্যাকেজ পাওয়া যায়নি।') }}</p>
            @endforelse
        </div>
    </div>
</div>

{{-- Dynamic Support & Contact Modal --}}
<div id="contact-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-lg border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm sm:text-base font-bold text-slate-900">{{ __('সাপোর্ট ও যোগাযোগ') }}</h3>
            <button type="button" data-close-modal class="text-slate-400 hover:text-slate-700 text-lg leading-none px-1">&times;</button>
        </div>
        <dl class="p-4 divide-y divide-slate-100 text-xs sm:text-sm">
            <div class="py-2 flex justify-between gap-3">
                <dt class="text-slate-500">{{ __('প্রতিষ্ঠান') }}</dt>
                <dd class="font-bold text-slate-900 text-right">{{ $brandName }}</dd>
            </div>
            <div class="py-2 flex justify-between gap-3">
                <dt class="text-slate-500">{{ __('হেল্পলাইন') }}</dt>
                <dd class="font-bold font-mono text-slate-900 text-right">{{ $tenant->phone ?: '—' }}</dd>
            </div>
            <div class="py-2 flex justify-between gap-3">
                <dt class="text-slate-500">{{ __('ইমেইল') }}</dt>
                <dd class="font-semibold text-slate-800 text-right">{{ $tenant->email ?: '—' }}</dd>
            </div>
            <div class="py-2 flex justify-between gap-3">
                <dt class="text-slate-500">{{ __('ঠিকানা') }}</dt>
                <dd class="text-slate-700 text-right">{{ $tenant->address ?: '—' }}</dd>
            </div>
        </dl>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const mobileBtn = document.getElementById('mobile-menu-btn');
    const mobileDrawer = document.getElementById('mobile-nav-drawer');
    if (mobileBtn && mobileDrawer) {
        mobileBtn.addEventListener('click', function () {
            const isHidden = mobileDrawer.classList.toggle('hidden');
            mobileBtn.setAttribute('aria-expanded', (!isHidden).toString());
        });
    }

    document.querySelectorAll('[data-open-modal]').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            const modal = document.getElementById(trigger.getAttribute('data-open-modal'));
            if (modal) {
                modal.classList.remove('hidden');
                if (mobileDrawer) mobileDrawer.classList.add('hidden');
            }
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            btn.closest('[role="dialog"]').classList.add('hidden');
        });
    });

    document.querySelectorAll('[role="dialog"]').forEach(function (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) modal.classList.add('hidden');
        });
    });

    const lookupForm = document.getElementById('public-lookup-form');
    const identifierInput = document.getElementById('lookup-identifier');
    const lookupBtn = document.getElementById('lookup-submit-btn');
    const lookupBtnLabel = document.getElementById('lookup-btn-label');
    const lookupError = document.getElementById('lookup-error');
    const otpBox = document.getElementById('otp-verify-box');
    const otpSentMsg = document.getElementById('otp-sent-msg');
    const otpForm = document.getElementById('public-otp-form');
    const otpTokenInput = document.getElementById('otp-token-input');
    const otpCodeInput = document.getElementById('otp-code-input');
    const otpSubmitBtn = document.getElementById('otp-submit-btn');
    const otpError = document.getElementById('otp-error');
    const otpResendBtn = document.getElementById('otp-resend-btn');
    const resultCard = document.getElementById('bill-result-card');
    const noDueBox = document.getElementById('no-due-box');
    const checkoutForm = document.getElementById('public-checkout-form');
    const invoiceList = document.getElementById('invoice-list');
    const gatewayList = document.getElementById('gateway-list');
    const noGatewayMsg = document.getElementById('no-gateway-msg');
    const payNowBtn = document.getElementById('pay-now-btn');

    const checkoutVerifiedToken = document.getElementById('checkout-verified-token');
    const checkoutCustomerId = document.getElementById('checkout-customer-id');
    const checkoutInvoiceId = document.getElementById('checkout-invoice-id');
    const checkoutGateway = document.getElementById('checkout-gateway');
    const checkoutIdemKey = document.getElementById('checkout-idempotency-key');
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    function generateKey() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'pub-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12);
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('[role="dialog"]').forEach(function (modal) {
                modal.classList.add('hidden');
            });
        }
    });

    let resendTimer = null;
    function startResendCountdown(seconds) {
        if (!otpResendBtn) return;
        if (resendTimer) clearInterval(resendTimer);
        let remaining = Math.max(0, parseInt(seconds, 10) || 0);
        if (remaining <= 0) {
            otpResendBtn.disabled = false;
            otpResendBtn.textContent = @json(__('পুনরায় OTP পাঠান'));
            return;
        }
        otpResendBtn.disabled = true;
        otpResendBtn.textContent = @json(__('পুনরায় OTP পাঠান')) + ` (${remaining}s)`;
        resendTimer = setInterval(function () {
            remaining -= 1;
            if (remaining <= 0) {
                clearInterval(resendTimer);
                resendTimer = null;
                otpResendBtn.disabled = false;
                otpResendBtn.textContent = @json(__('পুনরায় OTP পাঠান'));
            } else {
                otpResendBtn.textContent = @json(__('পুনরায় OTP পাঠান')) + ` (${remaining}s)`;
            }
        }, 1000);
    }

    async function requestLookupOtp() {
        const identifier = identifierInput.value.trim();
        if (!identifier) return;

        lookupError.classList.add('hidden');
        lookupError.textContent = '';
        otpError.classList.add('hidden');
        otpError.textContent = '';
        lookupBtn.disabled = true;
        lookupBtnLabel.textContent = @json(__('OTP পাঠানো হচ্ছে...'));

        try {
            const response = await fetch(@json($lookupUrl), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ identifier }),
            });

            const data = await response.json();
            if (!response.ok || !data.success) {
                if (data.retry_after) {
                    startResendCountdown(data.retry_after);
                }
                if (response.status === 429 && !otpBox.classList.contains('hidden')) {
                    otpError.textContent = data.message || @json(__('অনুগ্রহ করে কিছুক্ষণ অপেক্ষা করুন।'));
                    otpError.classList.remove('hidden');
                    return;
                }
                otpBox.classList.add('hidden');
                resultCard.classList.add('hidden');
                lookupError.textContent = data.message || @json(__('কোনো গ্রাহক বা মোবাইল নম্বর পাওয়া যায়নি।'));
                lookupError.classList.remove('hidden');
                return;
            }

            resultCard.classList.add('hidden');
            if (data.otp_required === false) {
                renderVerifiedCustomer(data);
                return;
            }
            otpTokenInput.value = data.otp_token || '';
            otpCodeInput.value = '';
            otpSentMsg.textContent = data.message || '';
            otpBox.classList.remove('hidden');
            startResendCountdown(data.retry_after || 90);
            otpCodeInput.focus();
        } catch (err) {
            lookupError.textContent = @json(__('নেটওয়ার্ক ত্রুটি হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন।'));
            lookupError.classList.remove('hidden');
        } finally {
            lookupBtn.disabled = false;
            lookupBtnLabel.textContent = @json(__('বিল খুঁজুন'));
        }
    }

    lookupForm.addEventListener('submit', function (e) {
        e.preventDefault();
        requestLookupOtp();
    });

    if (otpResendBtn) {
        otpResendBtn.addEventListener('click', function () {
            requestLookupOtp();
        });
    }

    function renderVerifiedCustomer(data) {
        otpBox.classList.add('hidden');
        document.getElementById('res-customer-name').textContent = data.customer.name;
        document.getElementById('res-customer-id').textContent = data.customer.customer_id;
        document.getElementById('res-customer-phone').textContent = data.customer.phone;
        document.getElementById('res-customer-status').textContent = data.customer.status;
        document.getElementById('res-package-name').textContent = data.customer.package_name;
        checkoutVerifiedToken.value = data.verified_token || '';
        checkoutCustomerId.value = data.customer.id;
        resultCard.classList.remove('hidden');

        if (!data.invoices || data.invoices.length === 0) {
            noDueBox.classList.remove('hidden');
            checkoutForm.classList.add('hidden');
            return;
        }

        noDueBox.classList.add('hidden');
        checkoutForm.classList.remove('hidden');
        invoiceList.innerHTML = '';
        data.invoices.forEach(function (inv, idx) {
            const label = document.createElement('label');
            label.className = 'block p-4 rounded-lg border border-slate-200 cursor-pointer hover:border-[#0b66c3] transition bg-white shadow-xs';
            label.innerHTML = `
                <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-slate-200">
                    <div class="flex items-center gap-2">
                        <input type="radio" name="invoice_radio" value="${escapeHtml(inv.id)}" ${idx === 0 ? 'checked' : ''} class="text-[#0b66c3] focus:ring-[#0b66c3]">
                        <div>
                            <span class="inline-block px-2 py-0.5 rounded border border-slate-300 text-[10px] font-bold uppercase tracking-wider text-slate-700 mb-1">CUSTOMER BILL INVOICE</span>
                            <p class="text-xs font-extrabold font-mono text-slate-900">#${escapeHtml(inv.invoice_no)}</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="inline-block px-2 py-0.5 rounded-full border border-amber-300 bg-amber-50 text-amber-700 text-[10px] font-bold uppercase">${escapeHtml(inv.status || 'UNPAID')}</span>
                        <p class="text-[11px] text-slate-500 mt-1">Billing Month: <span class="font-semibold text-slate-700">${escapeHtml(inv.billing_period_label || inv.billing_month || '—')}</span></p>
                    </div>
                </div>
                <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                    <div class="rounded-md border border-slate-200 p-2.5 space-y-1">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">BILL TO CUSTOMER</p>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Name</span><span class="font-bold text-slate-800 text-right">${escapeHtml(data.customer.name || '—')}</span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Customer ID</span><span class="font-mono font-semibold text-slate-800">${escapeHtml(data.customer.customer_id || '—')}</span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Username</span><span class="font-mono font-semibold text-slate-800">${escapeHtml(data.customer.username || '—')}</span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Phone</span><span class="font-mono text-slate-800">${escapeHtml(data.customer.phone || '—')}</span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Address</span><span class="text-slate-800 text-right">${escapeHtml(data.customer.address || '—')}</span></div>
                    </div>
                    <div class="rounded-md border border-slate-200 p-2.5 space-y-1">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">SUBSCRIPTION &amp; BILLING</p>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Package</span><span class="font-bold text-slate-800">${escapeHtml(inv.package_name || '—')}</span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Area / Zone</span><span class="font-semibold text-slate-800 text-right">${escapeHtml(data.customer.zone || '—')}</span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Issue Date</span><span class="font-mono text-slate-800">${escapeHtml(inv.issue_date || '—')}</span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Due Date</span><span class="font-mono font-semibold text-slate-800">${escapeHtml(inv.due_date || '—')}</span></div>
                    </div>
                </div>
                <div class="mt-3 rounded-md border border-slate-200 overflow-hidden">
                    <div class="grid grid-cols-12 bg-slate-50 px-3 py-1.5 text-[10px] font-bold uppercase text-slate-600 border-b border-slate-200">
                        <div class="col-span-1">#</div>
                        <div class="col-span-5">DESCRIPTION / SERVICE ITEM</div>
                        <div class="col-span-3 text-center">BILLING MONTH</div>
                        <div class="col-span-3 text-right">AMOUNT</div>
                    </div>
                    <div class="grid grid-cols-12 items-center px-3 py-2 text-xs">
                        <div class="col-span-1 font-mono text-slate-500">1</div>
                        <div class="col-span-5">
                            <p class="font-bold text-slate-800">${escapeHtml(inv.package_name || '—')}</p>
                            <p class="text-[10px] text-slate-500">Broadband internet service for ${escapeHtml(inv.billing_period_label || inv.billing_month || '—')}</p>
                        </div>
                        <div class="col-span-3 text-center text-[11px] text-slate-700">${escapeHtml(inv.billing_period_label || inv.billing_month || '—')}</div>
                        <div class="col-span-3 text-right font-mono font-bold text-slate-800">${escapeHtml(inv.formatted_amount || '0.00')}</div>
                    </div>
                </div>
                <div class="mt-2.5 flex justify-end">
                    <div class="w-full sm:w-64 rounded-md border border-slate-200 divide-y divide-slate-100 text-[11px]">
                        <div class="px-3 py-1.5 flex justify-between"><span class="text-slate-500">Subtotal</span><span class="font-mono font-semibold text-slate-800">${escapeHtml(inv.formatted_amount || '0.00')}</span></div>
                        <div class="px-3 py-1.5 flex justify-between"><span class="font-bold text-slate-800">Total Payable</span><span class="font-mono font-bold text-slate-900">${escapeHtml(inv.formatted_total_payable || inv.formatted_due || '0.00')}</span></div>
                        ${Number(inv.paid_amount || 0) > 0 ? `<div class="px-3 py-1.5 flex justify-between"><span class="text-slate-500">Paid Amount</span><span class="font-mono font-bold text-emerald-700">${escapeHtml(inv.formatted_paid || '0.00')}</span></div>` : ''}
                        <div class="px-3 py-1.5 flex justify-between bg-rose-50/50"><span class="font-bold text-slate-700">Due Amount</span><span class="font-mono font-extrabold text-rose-600">${escapeHtml(inv.formatted_due || '0.00')}</span></div>
                    </div>
                </div>
            `;
            label.querySelector('input').addEventListener('change', function () {
                checkoutInvoiceId.value = inv.id;
                checkoutIdemKey.value = generateKey();
            });
            invoiceList.appendChild(label);
        });
        checkoutInvoiceId.value = data.invoices[0].id;
        gatewayList.innerHTML = '';
        const gateways = data.gateways || [];
        noGatewayMsg.classList.toggle('hidden', gateways.length > 0);
        payNowBtn.disabled = gateways.length === 0;
        if (gateways.length > 0) {
            const defaultGw = gateways.find((g) => g.adapter) || gateways[0];
            checkoutGateway.value = defaultGw.slug;
            gateways.forEach(function (gw) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'gw-btn h-10 px-3 rounded-md border text-xs font-bold flex items-center justify-center gap-2 transition cursor-pointer border-slate-200 bg-white text-slate-700 hover:border-slate-300';
                btn.textContent = gw.name;
                btn.addEventListener('click', function () {
                    checkoutGateway.value = gw.slug;
                    gatewayList.querySelectorAll('.gw-btn').forEach((el) => el.className = 'gw-btn h-10 px-3 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-bold flex items-center justify-center gap-2 transition cursor-pointer');
                    btn.className = 'gw-btn h-10 px-3 rounded-md border border-[#0b66c3] bg-blue-50 text-[#084ca1] text-xs font-bold flex items-center justify-center gap-2 transition cursor-pointer';
                });
                gatewayList.appendChild(btn);
            });
        }
        checkoutIdemKey.value = generateKey();
    }

    otpForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        const otpToken = otpTokenInput.value.trim();
        const otp = otpCodeInput.value.trim();
        if (!otpToken || otp.length !== 6) {
            otpError.textContent = @json(__('অনুগ্রহ করে ৬ সংখ্যার সঠিক OTP কোড দিন।'));
            otpError.classList.remove('hidden');
            return;
        }

        otpError.classList.add('hidden');
        otpError.textContent = '';
        otpSubmitBtn.disabled = true;
        otpSubmitBtn.textContent = @json(__('যাচাই হচ্ছে...'));

        try {
            const response = await fetch(@json($verifyOtpUrl), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ otp_token: otpToken, otp }),
            });

            const data = await response.json();
            if (!response.ok || !data.success) {
                otpError.textContent = data.message || @json(__('OTP যাচাই করা যায়নি।'));
                otpError.classList.remove('hidden');
                return;
            }

            otpBox.classList.add('hidden');
            document.getElementById('res-customer-name').textContent = data.customer.name;
            document.getElementById('res-customer-id').textContent = data.customer.customer_id;
            document.getElementById('res-customer-phone').textContent = data.customer.phone;
            document.getElementById('res-customer-status').textContent = data.customer.status;
            document.getElementById('res-package-name').textContent = data.customer.package_name;

            checkoutVerifiedToken.value = data.verified_token || '';
            checkoutCustomerId.value = data.customer.id;
            resultCard.classList.remove('hidden');

            if (!data.invoices || data.invoices.length === 0) {
                noDueBox.classList.remove('hidden');
                checkoutForm.classList.add('hidden');
                return;
            }

            noDueBox.classList.add('hidden');
            checkoutForm.classList.remove('hidden');

            invoiceList.innerHTML = '';
            data.invoices.forEach(function (inv, idx) {
                const label = document.createElement('label');
                label.className = 'block p-4 rounded-lg border border-slate-200 cursor-pointer hover:border-[#0b66c3] transition bg-white shadow-xs';
                label.innerHTML = `
                    <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-slate-200">
                        <div class="flex items-center gap-2">
                            <input type="radio" name="invoice_radio" value="${escapeHtml(inv.id)}" ${idx === 0 ? 'checked' : ''} class="text-[#0b66c3] focus:ring-[#0b66c3]">
                            <div>
                                <span class="inline-block px-2 py-0.5 rounded border border-slate-300 text-[10px] font-bold uppercase tracking-wider text-slate-700 mb-1">CUSTOMER BILL INVOICE</span>
                                <p class="text-xs font-extrabold font-mono text-slate-900">#${escapeHtml(inv.invoice_no)}</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="inline-block px-2 py-0.5 rounded-full border border-amber-300 bg-amber-50 text-amber-700 text-[10px] font-bold uppercase">${escapeHtml(inv.status || 'UNPAID')}</span>
                            <p class="text-[11px] text-slate-500 mt-1">Billing Month: <span class="font-semibold text-slate-700">${escapeHtml(inv.billing_period_label || inv.billing_month || '—')}</span></p>
                        </div>
                    </div>
                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                        <div class="rounded-md border border-slate-200 p-2.5 space-y-1">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">BILL TO CUSTOMER</p>
                            <div class="flex justify-between gap-2"><span class="text-slate-500">Name</span><span class="font-bold text-slate-800 text-right">${escapeHtml(data.customer.name || '—')}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-slate-500">Customer ID</span><span class="font-mono font-semibold text-slate-800">${escapeHtml(data.customer.customer_id || '—')}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-slate-500">Username</span><span class="font-mono font-semibold text-slate-800">${escapeHtml(data.customer.username || '—')}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-slate-500">Phone</span><span class="font-mono text-slate-800">${escapeHtml(data.customer.phone || '—')}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-slate-500">Address</span><span class="text-slate-800 text-right">${escapeHtml(data.customer.address || '—')}</span></div>
                        </div>
                        <div class="rounded-md border border-slate-200 p-2.5 space-y-1">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">SUBSCRIPTION &amp; BILLING</p>
                            <div class="flex justify-between gap-2"><span class="text-slate-500">Package</span><span class="font-bold text-slate-800">${escapeHtml(inv.package_name || '—')}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-slate-500">Area / Zone</span><span class="font-semibold text-slate-800 text-right">${escapeHtml(data.customer.zone || '—')}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-slate-500">Issue Date</span><span class="font-mono text-slate-800">${escapeHtml(inv.issue_date || '—')}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-slate-500">Due Date</span><span class="font-mono font-semibold text-slate-800">${escapeHtml(inv.due_date || '—')}</span></div>
                        </div>
                    </div>
                    <div class="mt-3 rounded-md border border-slate-200 overflow-hidden">
                        <div class="grid grid-cols-12 bg-slate-50 px-3 py-1.5 text-[10px] font-bold uppercase text-slate-600 border-b border-slate-200">
                            <div class="col-span-1">#</div>
                            <div class="col-span-5">DESCRIPTION / SERVICE ITEM</div>
                            <div class="col-span-3 text-center">BILLING MONTH</div>
                            <div class="col-span-3 text-right">AMOUNT</div>
                        </div>
                        <div class="grid grid-cols-12 items-center px-3 py-2 text-xs">
                            <div class="col-span-1 font-mono text-slate-500">1</div>
                            <div class="col-span-5">
                                <p class="font-bold text-slate-800">${escapeHtml(inv.package_name || '—')}</p>
                                <p class="text-[10px] text-slate-500">Broadband internet service for ${escapeHtml(inv.billing_period_label || inv.billing_month || '—')}</p>
                            </div>
                            <div class="col-span-3 text-center text-[11px] text-slate-700">${escapeHtml(inv.billing_period_label || inv.billing_month || '—')}</div>
                            <div class="col-span-3 text-right font-mono font-bold text-slate-800">${escapeHtml(inv.formatted_amount || '0.00')}</div>
                        </div>
                    </div>
                    <div class="mt-2.5 flex justify-end">
                        <div class="w-full sm:w-64 rounded-md border border-slate-200 divide-y divide-slate-100 text-[11px]">
                            <div class="px-3 py-1.5 flex justify-between"><span class="text-slate-500">Subtotal</span><span class="font-mono font-semibold text-slate-800">${escapeHtml(inv.formatted_amount || '0.00')}</span></div>
                            <div class="px-3 py-1.5 flex justify-between"><span class="font-bold text-slate-800">Total Payable</span><span class="font-mono font-bold text-slate-900">${escapeHtml(inv.formatted_total_payable || inv.formatted_due || '0.00')}</span></div>
                            ${Number(inv.paid_amount || 0) > 0 ? `<div class="px-3 py-1.5 flex justify-between"><span class="text-slate-500">Paid Amount</span><span class="font-mono font-bold text-emerald-700">${escapeHtml(inv.formatted_paid || '0.00')}</span></div>` : ''}
                            <div class="px-3 py-1.5 flex justify-between bg-rose-50/50"><span class="font-bold text-slate-700">Due Amount</span><span class="font-mono font-extrabold text-rose-600">${escapeHtml(inv.formatted_due || '0.00')}</span></div>
                        </div>
                    </div>
                `;
                label.querySelector('input').addEventListener('change', function () {
                    checkoutInvoiceId.value = inv.id;
                    checkoutIdemKey.value = generateKey();
                });
                invoiceList.appendChild(label);
            });
            checkoutInvoiceId.value = data.invoices[0].id;

            gatewayList.innerHTML = '';
            const gateways = data.gateways || [];
            if (gateways.length === 0) {
                noGatewayMsg.classList.remove('hidden');
                payNowBtn.disabled = true;
            } else {
                noGatewayMsg.classList.add('hidden');
                payNowBtn.disabled = false;
                const defaultGw = gateways.find((g) => g.adapter) || gateways[0];
                checkoutGateway.value = defaultGw.slug;

                gateways.forEach(function (gw) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    const isSelected = gw.slug === checkoutGateway.value;
                    btn.className = 'gw-btn h-10 px-3 rounded-md border text-xs font-bold flex items-center justify-center gap-2 transition cursor-pointer '
                        + (isSelected ? 'border-[#0b66c3] bg-blue-50 text-[#084ca1]' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300');
                    btn.innerHTML = gw.logo_url
                        ? `<img src="${escapeHtml(gw.logo_url)}" alt="${escapeHtml(gw.name)}" class="h-5 w-auto object-contain"><span>${escapeHtml(gw.name)}</span>`
                        : `<span>${escapeHtml(gw.name)}</span>`;
                    btn.addEventListener('click', function () {
                        checkoutGateway.value = gw.slug;
                        gatewayList.querySelectorAll('.gw-btn').forEach(function (el) {
                            el.className = 'gw-btn h-10 px-3 rounded-md border border-slate-200 bg-white text-slate-700 hover:border-slate-300 text-xs font-bold flex items-center justify-center gap-2 transition cursor-pointer';
                        });
                        btn.className = 'gw-btn h-10 px-3 rounded-md border border-[#0b66c3] bg-blue-50 text-[#084ca1] text-xs font-bold flex items-center justify-center gap-2 transition cursor-pointer';
                    });
                    gatewayList.appendChild(btn);
                });
            }

            checkoutIdemKey.value = generateKey();
        } catch (err) {
            otpError.textContent = @json(__('নেটওয়ার্ক ত্রুটি হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন।'));
            otpError.classList.remove('hidden');
        } finally {
            otpSubmitBtn.disabled = false;
            otpSubmitBtn.textContent = @json(__('OTP যাচাই করুন'));
        }
    });

    checkoutForm.addEventListener('submit', function () {
        if (!checkoutIdemKey.value) {
            checkoutIdemKey.value = generateKey();
        }
        payNowBtn.disabled = true;
        payNowBtn.textContent = @json(__('পেমেন্ট পেজে নেওয়া হচ্ছে...'));
    });
});
</script>
</body>
</html>
