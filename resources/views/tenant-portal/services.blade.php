@extends('tenant-portal.layouts.app')

@section('title', __('আমাদের ডিজিটাল সেবাসমূহ') . ' - ' . $brandName)

@push('styles')
<style>
    .svc-hero {
        border-bottom: 1px solid #fef3c7;
        background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 52%, #ffffff 100%);
        padding: 48px 16px 40px 16px;
        text-align: center;
    }
    .svc-badge {
        display: inline-flex;
        align-items: center;
        padding: 6px 16px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 700;
        color: #1e293b;
        background: #fef9c3;
        border: 1px solid #fde68a;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
        margin-bottom: 16px;
    }
    .svc-title {
        font-size: 30px;
        font-weight: 800;
        line-height: 1.2;
        color: #0f172a;
        margin: 0;
    }
    @media (min-width: 640px) {
        .svc-title { font-size: 40px; }
    }
    .svc-title-accent {
        background: linear-gradient(90deg, #fdbc23, #f97316);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .svc-subtitle {
        max-width: 640px;
        margin: 12px auto 0 auto;
        font-size: 14px;
        line-height: 1.65;
        color: #475569;
        font-weight: 500;
    }
    .svc-container {
        width: 100%;
        max-width: 1280px;
        margin: 0 auto;
        padding: 44px 16px;
        box-sizing: border-box;
    }
    .svc-grid-3 {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
    }
    @media (min-width: 640px) {
        .svc-grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1024px) {
        .svc-grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    .svc-grid-4 {
        display: grid;
        grid-template-columns: 1fr;
        gap: 18px;
    }
    @media (min-width: 640px) {
        .svc-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1024px) {
        .svc-grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }
    .svc-card {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 22px 20px;
        border-radius: 18px;
        background: rgba(255, 253, 245, 0.94);
        border: 1px solid #fef3c7;
        box-shadow: 0 4px 16px -4px rgba(15, 23, 42, 0.05);
        transition: transform 0.22s ease-out, border-color 0.22s ease-out, box-shadow 0.22s ease-out;
        box-sizing: border-box;
    }
    .svc-card:hover {
        transform: translateY(-5px);
        border-color: rgba(251, 191, 36, 0.75);
        box-shadow: 0 18px 36px -8px rgba(253, 188, 35, 0.25);
    }
    .svc-icon {
        width: 50px;
        height: 50px;
        border-radius: 14px;
        background: rgba(253, 188, 31, 0.16);
        color: #d97706;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .svc-card-title {
        font-size: 16px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 4px 0;
        line-height: 1.3;
    }
    .svc-card-desc {
        font-size: 13px;
        font-weight: 600;
        color: #64748b;
        margin: 0;
        line-height: 1.4;
    }
    .svc-info-section {
        border-top: 1px solid #fef3c7;
        background: #ffffff;
        padding: 48px 16px;
    }
    .svc-info-card {
        padding: 24px 20px;
        border-radius: 16px;
        background: rgba(255, 253, 245, 0.94);
        border: 1px solid #fef3c7;
        text-align: center;
        transition: transform 0.22s ease-out, border-color 0.22s ease-out, box-shadow 0.22s ease-out;
        box-sizing: border-box;
    }
    .svc-info-card:hover {
        transform: translateY(-5px);
        border-color: rgba(251, 191, 36, 0.75);
        box-shadow: 0 18px 36px -8px rgba(253, 188, 35, 0.25);
    }
    .svc-info-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: rgba(253, 188, 31, 0.16);
        color: #d97706;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 14px auto;
    }
    .svc-cta-section {
        border-top: 1px solid #fef3c7;
        background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 100%);
        padding: 48px 16px;
        text-align: center;
    }
    .svc-cta-actions {
        margin-top: 24px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 12px;
    }
    .svc-btn-primary {
        background: #fdbc1f;
        color: #0f172a;
        border-radius: 8px;
        padding: 9px 18px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 4px 12px rgba(253, 188, 31, 0.35);
    }
    .svc-btn-outline {
        background: #ffffff;
        color: #1e293b;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 9px 18px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }
</style>
@endpush

@section('content')
@php
    $displayBrandBn = str_contains(strtolower($brandName), 'tithi') ? 'তিথি ডিজিটাল কমিউনিকেশন' : $brandName;
@endphp

{{-- Hero Header --}}
<section class="svc-hero">
    <div style="max-width: 820px; margin: 0 auto;">
        <span class="svc-badge">{{ __('আমাদের ডিজিটাল সেবাসমূহ') }}</span>
        <h1 class="svc-title">
            {{ __('আমাদের ডিজিটাল') }}
            <span class="svc-title-accent">{{ __('সেবাসমূহ') }}</span>
        </h1>
        <p class="svc-subtitle">
            {{ __('আপনার বিনোদন এবং দৈনন্দিন প্রয়োজন মেটাতে আমাদের উন্নত ডিজিটাল সেবা।') }}
        </p>
    </div>
</section>

{{-- 6 Digital Services Grid (Dynamic Visibility & BDIX TV Subdomain Link) --}}
<section class="svc-container">
    <div class="svc-grid-3">
        @if(!$portal || $portal->show_ftp)
        {{-- 1. FTP Server --}}
        <a href="{{ route('tenant.portal.services.ftp') }}" class="svc-card" style="text-decoration: none;">
            <div class="svc-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>
            </div>
            <div>
                <h3 class="svc-card-title">{{ __('এফটিপি সার্ভার') }}</h3>
                <p class="svc-card-desc">{{ __('হাই-স্পিড ডাউনলোড') }}</p>
            </div>
        </a>
        @endif

        @if(!$portal || $portal->show_live_tv)
        {{-- 2. Live TV --}}
        <a href="{{ $liveTvLink ?? route('tenant.portal.services.live-tv') }}" @if(!empty($liveTvExternal)) target="_blank" rel="noopener noreferrer" @endif class="svc-card" style="text-decoration: none;">
            <div class="svc-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="15" rx="2"/><polyline points="17 2 12 7 7 2"/></svg>
            </div>
            <div>
                <h3 class="svc-card-title">{{ __('লাইভ টিভি') }}</h3>
                <p class="svc-card-desc">{{ __('জনপ্রিয় সব চ্যানেল') }}</p>
            </div>
        </a>
        @endif

        @if(!$portal || $portal->show_music)
        {{-- 3. Music --}}
        <a href="{{ route('tenant.portal.services.music') }}" class="svc-card" style="text-decoration: none;">
            <div class="svc-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
            </div>
            <div>
                <h3 class="svc-card-title">{{ __('গান ও মিউজিক') }}</h3>
                <p class="svc-card-desc">{{ __('লেটেস্ট কালেকশন') }}</p>
            </div>
        </a>
        @endif

        @if(!$portal || $portal->show_newspaper)
        {{-- 4. Newspaper --}}
        <a href="{{ route('tenant.portal.services.newspaper') }}" class="svc-card" style="text-decoration: none;">
            <div class="svc-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>
            </div>
            <div>
                <h3 class="svc-card-title">{{ __('খবরের কাগজ') }}</h3>
                <p class="svc-card-desc">{{ __('সব পত্রিকা একসাথে') }}</p>
            </div>
        </a>
        @endif

        @if(!$portal || $portal->show_islamic_video)
        {{-- 5. Islamic Video --}}
        <a href="{{ route('tenant.portal.services.islamic-video') }}" class="svc-card" style="text-decoration: none;">
            <div class="svc-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg>
            </div>
            <div>
                <h3 class="svc-card-title">{{ __('ইসলামী ভিডিও') }}</h3>
                <p class="svc-card-desc">{{ __('দ্বীনি আলোচনা') }}</p>
            </div>
        </a>
        @endif

        @if(!$portal || $portal->show_islamic_books)
        {{-- 6. Islamic Books --}}
        <a href="{{ route('tenant.portal.services.islamic-books') }}" class="svc-card" style="text-decoration: none;">
            <div class="svc-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            </div>
            <div>
                <h3 class="svc-card-title">{{ __('ইসলামী বই') }}</h3>
                <p class="svc-card-desc">{{ __('পিডিএফ লাইব্রেরি') }}</p>
            </div>
        </a>
        @endif
    </div>
</section>

{{-- Local IT & Digital Support Section --}}
<section class="svc-info-section">
    <div style="max-width: 1280px; margin: 0 auto;">
        <div style="text-align: center; max-width: 760px; margin: 0 auto 36px auto;">
            <span class="svc-badge">{{ __('সমন্বিত আইটি ও ডিজিটাল সাপোর্ট') }}</span>
            <h2 style="font-size: 28px; font-weight: 800; color: #0f172a; margin: 0 0 12px 0;">
                {{ $displayBrandBn }}
            </h2>
            <p style="font-size: 14px; line-height: 1.7; color: #475569; margin: 0; font-weight: 500;">
                {{ __('নিরবচ্ছিন্নভাবে আইটি সাপোর্ট ও ডিজিটাল সেবা দিয়ে আসছে। কেবল নেটওয়ার্কের পাশাপাশি উচ্চ-গতির ফাইবার ইন্টারনেট, ডিজিটাল স্টুডিও, কম্পিউটার কম্পোজ এবং ফটোকপি সেবার মাধ্যমে আমরা এলাকার মানুষের দৈনন্দিন ডিজিটাল চাহিদা পূরণ করে যাচ্ছি।') }}
            </p>
        </div>

        <div class="svc-grid-4">
            <div class="svc-info-card">
                <div class="svc-info-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/></svg>
                </div>
                <h3 class="svc-card-title">{{ __('কেবল ও ফাইবার ইন্টারনেট') }}</h3>
                <p class="svc-card-desc">{{ __('উচ্চ-গতির ও স্থিতিশীল ব্রডব্যান্ড সংযোগ') }}</p>
            </div>

            <div class="svc-info-card">
                <div class="svc-info-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                </div>
                <h3 class="svc-card-title">{{ __('আইটি সাপোর্ট') }}</h3>
                <p class="svc-card-desc">{{ __('নিরবচ্ছিন্ন কারিগরি ও ডিজিটাল সহায়তা') }}</p>
            </div>

            <div class="svc-info-card">
                <div class="svc-info-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                </div>
                <h3 class="svc-card-title">{{ __('ডিজিটাল স্টুডিও') }}</h3>
                <p class="svc-card-desc">{{ __('ছবি তোলা, এডিটিং ও প্রিন্টিং সেবা') }}</p>
            </div>

            <div class="svc-info-card">
                <div class="svc-info-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                </div>
                <h3 class="svc-card-title">{{ __('কম্পিউটার কম্পোজ ও ফটোকপি') }}</h3>
                <p class="svc-card-desc">{{ __('দ্রুতগতির কম্পোজ, প্রিন্ট ও ফটোকপি') }}</p>
            </div>
        </div>
    </div>
</section>

{{-- Compact CTA Section --}}
<section class="svc-cta-section">
    <div style="max-width: 720px; margin: 0 auto;">
        <h2 style="font-size: 26px; font-weight: 800; color: #0f172a; margin: 0;">
            {{ $displayBrandBn }}-{{ __('এর সাথে সংযুক্ত হোন') }}
        </h2>
        <p style="margin: 10px 0 0 0; font-size: 14px; color: #475569;">
            {{ __('আমাদের ইন্টারনেট প্যাকেজ বা যেকোনো ডিজিটাল সেবার জন্য আজই যোগাযোগ করুন।') }}
        </p>
        <div class="svc-cta-actions">
            <a href="{{ route('tenant.portal.packages') }}" class="svc-btn-primary">{{ __('প্যাকেজ দেখুন') }} →</a>
            <a href="{{ route('tenant.portal.contact') }}" class="svc-btn-outline">{{ __('যোগাযোগ করুন') }}</a>
        </div>
    </div>
</section>
@endsection
