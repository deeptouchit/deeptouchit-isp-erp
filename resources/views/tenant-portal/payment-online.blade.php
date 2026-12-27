@extends('tenant-portal.layouts.app')

@section('title', __('অনলাইন বিল পরিশোধ') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    <style>
        .public-payment-page { background: #fffdf8; font-family: "Baloo Da 2", "Hind Siliguri", "Source Sans 3", system-ui, sans-serif !important; }
        .public-payment-page *, .public-payment-page button, .public-payment-page input { font-family: inherit; }
        .public-payment-page .pp-header { box-shadow: 0 8px 24px rgba(15, 23, 42, .06); }
        .public-payment-page .pp-hero {
            position: relative;
            overflow: hidden;
            background: linear-gradient(180deg, #5CBEFF 0%, #92D1FC 55%, #B4E0FD 100%);
            color: #0f172a;
            border-bottom: 1px solid #bae6fd;
            height: clamp(230px, 20vw, 300px);
            display: flex;
            align-items: center;
        }
        .public-payment-page .pp-hero-bg-img {
            position: absolute;
            right: 0;
            bottom: 0;
            height: 100%;
            width: auto;
            max-width: none;
            pointer-events: none;
            user-select: none;
            -webkit-mask-image: linear-gradient(to right, transparent 0%, #000 18%, #000 100%);
            mask-image: linear-gradient(to right, transparent 0%, #000 18%, #000 100%);
        }
        .public-payment-page .pp-hero-overlay {
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: linear-gradient(90deg, rgba(224, 242, 254, 0.55) 0%, rgba(224, 242, 254, 0.18) 42%, rgba(224, 242, 254, 0) 68%);
        }
        .public-payment-page .pp-hero h1 { letter-spacing: -.03em; text-shadow: 0 1px 2px rgba(255,255,255,0.65); }
        .public-payment-page .pp-card { border-color: #fde68a; box-shadow: 0 16px 40px rgba(253, 188, 35, .12); }
        .public-payment-page .pp-card-header { background: linear-gradient(90deg, #fdbc1f, #f97316); color: #0f172a; }
        .public-payment-page input:focus { box-shadow: 0 0 0 4px rgba(253, 188, 31, .2); border-color: #f59e0b; }
        @media (max-width: 1023px) {
            .public-payment-page .pp-hero { height: 210px; }
        }
        @media (max-width: 640px) {
            .public-payment-page .pp-hero {
                height: 155px;
                padding: 0;
            }
            .public-payment-page .pp-hero-bg-img {
                height: 100%;
                right: -8px;
                opacity: 0.92;
            }
            .public-payment-page .pp-hero-overlay {
                background: linear-gradient(90deg, rgba(224, 242, 254, 0.90) 0%, rgba(224, 242, 254, 0.62) 52%, rgba(224, 242, 254, 0.08) 100%);
            }
            .public-payment-page .pp-hero h1 { font-size: 1.45rem; }
            .public-payment-page .pp-hero p { font-size: .78rem; }
            .public-payment-page .pp-card { border-radius: 14px; box-shadow: 0 10px 28px rgba(16, 54, 92, .09); }
            .public-payment-page .pp-card-header { padding: .8rem 1rem; }
            .public-payment-page .pp-content { padding-left: .75rem; padding-right: .75rem; }
        }
    </style>
@endpush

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
    $portal = $portal ?? ($tenant->portalSetting ?? null);
    $brandName = $tenant->company_name ?: $tenant->name;
    $displayBrandBn = trim((string) ($portal?->brand_name_bn ?? '')) ?: $brandName;
    $logoPath = trim((string) ($tenant->logo ?? $tenant->logo_path ?? $tenant->company_logo ?? ''));
    $portalLogoPath = trim((string) ($portal?->portal_logo ?? ''));
    $footerLogoPath = trim((string) ($portal?->footer_logo ?? ''));
    $logoUrl = $portalLogoPath !== ''
        ? asset('storage/' . ltrim($portalLogoPath, '/'))
        : ($logoPath !== '' ? asset('storage/' . ltrim($logoPath, '/')) : asset('images/tenant-portal/bnlogo.png'));
    $footerLogoUrl = $footerLogoPath !== ''
        ? asset('storage/' . ltrim($footerLogoPath, '/'))
        : $logoUrl;
@endphp

@section('content')

{{-- Hero Banner --}}
<section class="pp-hero">
    <img src="{{ asset('images/tenant-portal/payment-hero-bg.jpg') }}" alt="" aria-hidden="true" class="pp-hero-bg-img">
    <div class="pp-hero-overlay" aria-hidden="true"></div>

    <div class="relative z-10 w-full max-w-6xl mx-auto px-4 sm:px-6 flex items-center">
        <div class="flex items-start gap-2.5 sm:gap-4" style="max-width: 520px;">
            <div class="hidden sm:block w-1.5 h-16 rounded-full flex-shrink-0 mt-1" style="background: #0284c7;"></div>
            <div class="min-w-0 text-left">
                <h1 class="text-[22px] sm:text-4xl font-extrabold tracking-tight leading-tight text-slate-900" style="line-height: 1.3;">
                    <span>{{ __('অনলাইন বিল') }}</span>
                    <span style="color: #0369a1;">{{ __('পরিশোধ') }}</span>
                </h1>
                <p class="mt-1 sm:mt-2 text-[12px] sm:text-base text-slate-800 font-semibold leading-snug">
                    {{ __('দ্রুত, নিরাপদ ও সহজে আপনার ইন্টারনেট বিল পরিশোধ করুন') }}
                </p>
            </div>
        </div>
    </div>
</section>

{{-- Main Content --}}
<main id="bill-pay-section" class="pp-content flex-1 max-w-6xl w-full mx-auto px-3 sm:px-6 mt-4 sm:mt-6 pb-8 relative z-10 space-y-4 sm:space-y-5">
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
                <div class="bg-slate-50 border-b border-slate-200 px-4 sm:px-5 py-2.5 flex items-center gap-2 text-slate-800">
                    <svg class="w-4 h-4 text-slate-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>
                    <h2 class="text-sm sm:text-base font-bold tracking-tight">{{ __('বিল পরিশোধ করুন') }}</h2>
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
                            class="w-full h-9 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold flex items-center justify-center gap-2 transition cursor-pointer disabled:opacity-60"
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

                        <div id="no-due-box" class="hidden rounded-md bg-emerald-50 border border-emerald-200 p-3 text-center text-xs sm:text-sm font-semibold text-emerald-800">
                            {{ __('আপনার অ্যাকাউন্টে কোনো বকেয়া বিল নেই।') }}
                        </div>

                        <form id="public-checkout-form" method="POST" action="{{ $checkoutUrl }}" class="hidden space-y-3.5">
                            @csrf
                            <input type="hidden" name="verified_token" id="checkout-verified-token" value="">
                            <input type="hidden" name="customer_id" id="checkout-customer-id" value="">
                            <input type="hidden" name="invoice_id" id="checkout-invoice-id" value="">
                            <input type="hidden" name="months" id="checkout-months" value="1">
                            <input type="hidden" name="gateway" id="checkout-gateway" value="">
                            <input type="hidden" name="idempotency_key" id="checkout-idempotency-key" value="">

                            <div id="invoice-section" class="space-y-1.5">
                                <p class="text-xs font-bold text-slate-700">{{ __('বকেয়া ইনভয়েস নির্বাচন করুন') }}</p>
                                <div id="invoice-list" class="space-y-2"></div>
                            </div>

                            <div id="advance-recharge-box" class="hidden rounded-lg border border-slate-200 bg-slate-50/70 p-3 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-bold text-slate-800">{{ __('অ্যাডভান্স রিচার্জ করুন') }}</p>
                                        <p id="advance-customer-label" class="text-[11px] text-slate-500"></p>
                                    </div>
                                    <span id="advance-total-label" class="text-xs font-extrabold font-mono text-cyan-700"></span>
                                </div>
                                <div id="advance-month-list" class="grid grid-cols-3 gap-2"></div>
                            </div>

                            <div class="space-y-1.5">
                                <p class="text-xs font-bold text-slate-700">{{ __('পেমেন্ট মাধ্যম নির্বাচন করুন') }}</p>
                                <div id="gateway-list" class="grid grid-cols-2 sm:grid-cols-3 gap-2"></div>
                                <p id="no-gateway-msg" class="hidden text-xs font-semibold text-rose-600">{{ __('বর্তমানে কোনো অনলাইন পেমেন্ট গেটওয়ে সক্রিয় নেই।') }}</p>
                            </div>

                            <button
                                id="pay-now-btn"
                                type="submit"
                                class="w-full h-9 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold transition cursor-pointer disabled:opacity-60"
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
        </div>

        {{-- Right Column: Detailed Bangladesh Online Payment Gateway Steps (Responsive Mobile + Desktop) --}}
        <aside class="lg:col-span-5">
            <div style="background: linear-gradient(180deg, #eaf3ff 0%, #dfeeff 100%); border: 1px solid #c6defe; border-radius: 16px; padding: 20px; box-shadow: 0 10px 26px rgba(15, 76, 156, 0.08);">
                {{-- Shield Header --}}
                <div style="display: flex; align-items: center; gap: 14px; padding-bottom: 14px; border-bottom: 1px solid #b6d3fc;">
                    <svg width="46" height="52" viewBox="0 0 48 54" fill="none" aria-hidden="true" style="flex-shrink: 0;">
                        <defs>
                            <linearGradient id="shieldGrad" x1="0" y1="0" x2="48" y2="54" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#1976d2"/>
                                <stop offset="1" stop-color="#0a3a82"/>
                            </linearGradient>
                        </defs>
                        <path d="M24 2L4 10v14c0 13.5 8.5 25.1 20 28 11.5-2.9 20-14.5 20-28V10L24 2Z" fill="url(#shieldGrad)"/>
                        <path d="M24 5.5L8 12v12c0 11.3 7.1 21.1 16 23.8V5.5Z" fill="#2196f3" fill-opacity="0.22"/>
                        <rect x="15" y="23" width="18" height="14" rx="3" fill="#ffffff"/>
                        <path d="M18.5 23v-4a5.5 5.5 0 0 1 11 0v4" stroke="#ffffff" stroke-width="3" stroke-linecap="round"/>
                        <circle cx="24" cy="29.5" r="2" fill="#0a3a82"/>
                        <path d="M24 31v3" stroke="#0a3a82" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                    <div style="min-width: 0;">
                        <h2 style="font-size: 18px; font-weight: 800; color: #0a3a82; line-height: 1.35; margin: 0;">
                            {{ __('অনলাইন বিল পরিশোধের নিয়মাবলি') }}
                        </h2>
                    </div>
                </div>

                {{-- Steps List with Green Circular Checkmarks --}}
                <ol style="list-style: none; margin: 16px 0; padding: 0; display: flex; flex-direction: column; gap: 13px;">
                    <li style="display: flex; align-items: flex-start; gap: 10px;">
                        <span style="width: 24px; height: 24px; border-radius: 9999px; background: linear-gradient(135deg, #16a34a, #15803d); color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px; box-shadow: 0 2px 6px rgba(21, 128, 61, 0.25);">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        </span>
                        <div style="min-width: 0;">
                            <p style="font-size: 13.5px; font-weight: 800; color: #0b2d5c; line-height: 1.35; margin: 0 0 2px 0;">{{ __('গ্রাহক তথ্য যাচাই করুন') }}</p>
                            <p style="font-size: 12px; color: #1e3a5f; line-height: 1.5; margin: 0;">{{ __('আপনার গ্রাহক আইডি, নিবন্ধিত মোবাইল নম্বর অথবা ইনভয়েস নম্বর দিয়ে "বিল খুঁজুন" বাটনে ক্লিক করুন।') }}</p>
                        </div>
                    </li>
                    <li style="display: flex; align-items: flex-start; gap: 10px;">
                        <span style="width: 24px; height: 24px; border-radius: 9999px; background: linear-gradient(135deg, #16a34a, #15803d); color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px; box-shadow: 0 2px 6px rgba(21, 128, 61, 0.25);">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        </span>
                        <div style="min-width: 0;">
                            <p style="font-size: 13.5px; font-weight: 800; color: #0b2d5c; line-height: 1.35; margin: 0 0 2px 0;">{{ __('বকেয়া বিল বা অ্যাডভান্স নির্বাচন করুন') }}</p>
                            <p style="font-size: 12px; color: #1e3a5f; line-height: 1.5; margin: 0;">{{ __('বকেয়া ইনভয়েস থাকলে তা নির্বাচন করুন; বকেয়া না থাকলে অ্যাডভান্স রিচার্জের জন্য মাস (১–৩ মাস) নির্বাচন করুন।') }}</p>
                        </div>
                    </li>
                    <li style="display: flex; align-items: flex-start; gap: 10px;">
                        <span style="width: 24px; height: 24px; border-radius: 9999px; background: linear-gradient(135deg, #16a34a, #15803d); color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px; box-shadow: 0 2px 6px rgba(21, 128, 61, 0.25);">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        </span>
                        <div style="min-width: 0;">
                            <p style="font-size: 13.5px; font-weight: 800; color: #0b2d5c; line-height: 1.35; margin: 0 0 2px 0;">{{ __('পেমেন্ট গেটওয়ে ও OTP/PIN ভেরিফিকেশন') }}</p>
                            <p style="font-size: 12px; color: #1e3a5f; line-height: 1.5; margin: 0;">{{ __('আপনার পছন্দের মাধ্যম (bKash, Nagad, Rocket, Card বা Bangla QR) বেছে নিয়ে গেটওয়ে পেজে অ্যাকাউন্ট নম্বর, OTP ও PIN দিয়ে পেমেন্ট সম্পন্ন করুন।') }}</p>
                        </div>
                    </li>
                    <li style="display: flex; align-items: flex-start; gap: 10px;">
                        <span style="width: 24px; height: 24px; border-radius: 9999px; background: linear-gradient(135deg, #16a34a, #15803d); color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px; box-shadow: 0 2px 6px rgba(21, 128, 61, 0.25);">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        </span>
                        <div style="min-width: 0;">
                            <p style="font-size: 13.5px; font-weight: 800; color: #0b2d5c; line-height: 1.35; margin: 0 0 2px 0;">{{ __('তাৎক্ষণিক সংযোগ সচল ও ডিজিটাল রিসিট') }}</p>
                            <p style="font-size: 12px; color: #1e3a5f; line-height: 1.5; margin: 0;">{{ __('পেমেন্ট সফল হওয়ার সাথে সাথে আপনার ইন্টারনেট সংযোগ স্বয়ংক্রিয়ভাবে সচল/মেয়াদ বৃদ্ধি হবে এবং পেমেন্ট রিসিট ডাউনলোড করতে পারবেন।') }}</p>
                        </div>
                    </li>
                </ol>

                {{-- Bottom Royal Blue Highlight Banner with Receipt Icon --}}
                <div style="background: linear-gradient(135deg, #0b57c4 0%, #08409a 100%); border-radius: 12px; padding: 12px 14px; display: flex; align-items: flex-start; gap: 12px; box-shadow: 0 6px 16px rgba(8, 64, 154, 0.22);">
                    <svg width="46" height="46" viewBox="0 0 56 56" fill="none" aria-hidden="true" style="flex-shrink: 0; margin-top: 2px;">
                        <g transform="rotate(-7 24 28)">
                            <path d="M12 6h26v40l-4-2.5-4.5 2.5-4.5-2.5-4.5 2.5-4.5-2.5L12 46V6Z" fill="#ffffff" stroke="#0b3d91" stroke-width="2.2" stroke-linejoin="round"/>
                            <path d="M18 15h14M18 22h14M18 29h9" stroke="#1d6ce0" stroke-width="2.6" stroke-linecap="round"/>
                        </g>
                        <circle cx="40" cy="40" r="11" fill="#06b6d4" stroke="#ffffff" stroke-width="2"/>
                        <path d="M35 40.5l3.2 3.2 6.8-7" stroke="#facc15" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <div style="min-width: 0; font-size: 11.5px; line-height: 1.5; color: #eff6ff;">
                        <p style="font-size: 13px; font-weight: 800; color: #facc15; margin: 0 0 3px 0;">{{ __('গুরুত্বপূর্ণ নির্দেশনা:') }}</p>
                        <p style="margin: 0 0 2px 0;">{{ __('• পেমেন্ট সম্পন্ন না হওয়া পর্যন্ত ব্রাউজার বা ট্যাব বন্ধ করবেন না।') }}</p>
                        <p style="margin: 0;">{{ __('• টাকা কেটে নিলে কিন্তু রিসিট না পেলে হটলাইনে ট্রানজেকশন আইডি (TrxID) সহ যোগাযোগ করুন।') }}</p>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</main>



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

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mobileDrawer = document.getElementById('mobile-nav-drawer');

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

    function gatewayVisual(slug) {
        const s = String(slug || '').toLowerCase();
        if (s.includes('bkash')) return '<span style="background-color:#E2136E;color:#fff;" class="w-6 h-6 rounded-md flex items-center justify-center text-[10px] font-black shrink-0">bK</span>';
        if (s.includes('nagad')) return '<span style="background-color:#F6921E;color:#fff;" class="w-6 h-6 rounded-md flex items-center justify-center text-[10px] font-black shrink-0">N</span>';
        if (s.includes('rocket')) return '<span style="background-color:#8C3494;color:#fff;" class="w-6 h-6 rounded-md flex items-center justify-center text-[10px] font-black shrink-0">R</span>';
        if (s.includes('bangla') || s.includes('qr')) return '<span style="background-color:#059669;color:#fff;" class="w-6 h-6 rounded-md flex items-center justify-center text-[11px] shrink-0"><i class="fas fa-qrcode"></i></span>';
        if (s.includes('card') || s.includes('ssl')) return '<span style="background-color:#0b66c3;color:#fff;" class="w-6 h-6 rounded-md flex items-center justify-center text-[11px] shrink-0"><i class="fas fa-credit-card"></i></span>';
        return '<span style="background-color:#334155;color:#fff;" class="w-6 h-6 rounded-md flex items-center justify-center text-[11px] shrink-0"><i class="fas fa-wallet"></i></span>';
    }

    function setupAdvanceRecharge(data) {
        const advBox = document.getElementById('advance-recharge-box');
        const invSection = document.getElementById('invoice-section');
        const advList = document.getElementById('advance-month-list');
        const advLabel = document.getElementById('advance-customer-label');
        const advTotal = document.getElementById('advance-total-label');
        const monthsInput = document.getElementById('checkout-months');
        const rate = Number(data.customer?.monthly_bill || 0);
        const symbol = data.customer?.currency_symbol || '৳';

        invSection.classList.add('hidden');
        advBox.classList.remove('hidden');
        checkoutInvoiceId.value = '';
        monthsInput.value = '1';
        advLabel.textContent = `${data.customer?.name || ''} (${data.customer?.package_name || ''})`;
        advTotal.textContent = `${symbol}${(rate * 1).toFixed(2)}`;

        advList.innerHTML = '';
        [1, 2, 3].forEach(function (m) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = m === 1
                ? 'adv-btn h-9 px-2 rounded-md border border-slate-800 bg-slate-100 text-slate-900 text-xs font-semibold transition cursor-pointer'
                : 'adv-btn h-9 px-2 rounded-md border border-slate-200 bg-white text-slate-700 hover:border-slate-300 text-xs font-medium transition cursor-pointer';
            btn.textContent = `${m} ${m === 1 ? 'Month' : 'Months'}`;
            btn.addEventListener('click', function () {
                monthsInput.value = String(m);
                advTotal.textContent = `${symbol}${(rate * m).toFixed(2)}`;
                checkoutIdemKey.value = generateKey();
                advList.querySelectorAll('.adv-btn').forEach((el) => el.className = 'adv-btn h-9 px-2 rounded-md border border-slate-200 bg-white text-slate-700 hover:border-slate-300 text-xs font-medium transition cursor-pointer');
                btn.className = 'adv-btn h-9 px-2 rounded-md border border-slate-800 bg-slate-100 text-slate-900 text-xs font-semibold transition cursor-pointer';
            });
            advList.appendChild(btn);
        });
    }

    function renderVerifiedCustomer(data) {
        otpBox.classList.add('hidden');
        checkoutVerifiedToken.value = data.verified_token || '';
        checkoutCustomerId.value = data.customer.id;
        resultCard.classList.remove('hidden');
        checkoutForm.classList.remove('hidden');

        if (!data.invoices || data.invoices.length === 0) {
            noDueBox.classList.remove('hidden');
            setupAdvanceRecharge(data);
        } else {
            noDueBox.classList.add('hidden');
            document.getElementById('advance-recharge-box').classList.add('hidden');
            document.getElementById('invoice-section').classList.remove('hidden');
            invoiceList.innerHTML = '';
        data.invoices.forEach(function (inv, idx) {
            const label = document.createElement('label');
            label.className = 'block p-4 rounded-lg border border-slate-200 cursor-pointer hover:border-[#0b66c3] transition bg-white shadow-xs';
            label.innerHTML = `
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-200">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <input type="radio" name="invoice_radio" value="${escapeHtml(inv.id)}" ${idx === 0 ? 'checked' : ''} class="text-[#0b66c3] focus:ring-[#0b66c3] shrink-0">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold font-mono text-slate-900">#${escapeHtml(inv.invoice_no)}</p>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="inline-block px-2.5 py-0.5 rounded-full border border-amber-300 bg-amber-50 text-amber-700 text-[10px] font-bold uppercase">${escapeHtml(inv.status || 'UNPAID')}</span>
                        <p class="text-[11px] text-slate-500 mt-1">Billing Month: <span class="font-semibold text-slate-700">${escapeHtml(inv.billing_period_label || inv.billing_month || '—')}</span></p>
                    </div>
                </div>
                <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                    <div class="rounded-md border border-slate-200 p-2.5 space-y-1">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">BILL TO CUSTOMER</p>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Name</span><span class="font-bold text-slate-800 text-right">${escapeHtml(data.customer.name || '—')}</span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Customer ID</span><span class="font-mono font-semibold text-slate-800">${escapeHtml(data.customer.customer_id || '—')}</span></div>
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
        }
        gatewayList.innerHTML = '';
        const gateways = data.gateways || [];
        noGatewayMsg.classList.toggle('hidden', gateways.length > 0);
        payNowBtn.disabled = gateways.length === 0;
        if (gateways.length > 0) {
            const defaultGw = gateways.find((g) => g.adapter) || gateways[0];
            checkoutGateway.value = defaultGw.slug;
            gateways.forEach(function (gw) {
                const isSelected = gw.slug === defaultGw.slug;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = isSelected
                    ? 'gw-btn h-9 px-2.5 rounded-md border border-slate-800 bg-slate-100 text-slate-900 text-xs font-semibold flex items-center justify-center gap-2 transition cursor-pointer'
                    : 'gw-btn h-9 px-2.5 rounded-md border border-slate-200 bg-white text-slate-700 hover:border-slate-300 text-xs font-medium flex items-center justify-center gap-2 transition cursor-pointer';
                btn.innerHTML = gw.logo_url
                    ? `<img src="${escapeHtml(gw.logo_url)}" alt="${escapeHtml(gw.name)}" class="h-5 w-auto object-contain shrink-0"><span>${escapeHtml(gw.name)}</span>`
                    : `${gatewayVisual(gw.slug)}<span>${escapeHtml(gw.name)}</span>`;
                btn.addEventListener('click', function () {
                    checkoutGateway.value = gw.slug;
                    gatewayList.querySelectorAll('.gw-btn').forEach((el) => el.className = 'gw-btn h-9 px-2.5 rounded-md border border-slate-200 bg-white text-slate-700 hover:border-slate-300 text-xs font-medium flex items-center justify-center gap-2 transition cursor-pointer');
                    btn.className = 'gw-btn h-9 px-2.5 rounded-md border border-slate-800 bg-slate-100 text-slate-900 text-xs font-semibold flex items-center justify-center gap-2 transition cursor-pointer';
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

            checkoutVerifiedToken.value = data.verified_token || '';
            checkoutCustomerId.value = data.customer.id;
            resultCard.classList.remove('hidden');

            checkoutForm.classList.remove('hidden');

            if (!data.invoices || data.invoices.length === 0) {
                noDueBox.classList.remove('hidden');
                setupAdvanceRecharge(data);
            } else {
                noDueBox.classList.add('hidden');
                document.getElementById('advance-recharge-box').classList.add('hidden');
                document.getElementById('invoice-section').classList.remove('hidden');

                invoiceList.innerHTML = '';
            data.invoices.forEach(function (inv, idx) {
                const label = document.createElement('label');
                label.className = 'block p-4 rounded-lg border border-slate-200 cursor-pointer hover:border-[#0b66c3] transition bg-white shadow-xs';
                label.innerHTML = `
                    <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-200">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <input type="radio" name="invoice_radio" value="${escapeHtml(inv.id)}" ${idx === 0 ? 'checked' : ''} class="text-[#0b66c3] focus:ring-[#0b66c3] shrink-0">
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold font-mono text-slate-900">#${escapeHtml(inv.invoice_no)}</p>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-block px-2.5 py-0.5 rounded-full border border-amber-300 bg-amber-50 text-amber-700 text-[10px] font-bold uppercase">${escapeHtml(inv.status || 'UNPAID')}</span>
                            <p class="text-[11px] text-slate-500 mt-1">Billing Month: <span class="font-semibold text-slate-700">${escapeHtml(inv.billing_period_label || inv.billing_month || '—')}</span></p>
                        </div>
                    </div>
                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                        <div class="rounded-md border border-slate-200 p-2.5 space-y-1">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">BILL TO CUSTOMER</p>
                            <div class="flex justify-between gap-2"><span class="text-slate-500">Name</span><span class="font-bold text-slate-800 text-right">${escapeHtml(data.customer.name || '—')}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-slate-500">Customer ID</span><span class="font-mono font-semibold text-slate-800">${escapeHtml(data.customer.customer_id || '—')}</span></div>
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
            }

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
@endpush
