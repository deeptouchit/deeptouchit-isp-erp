@extends('tenant-portal.layouts.app')

@section('title', __('আমাদের সম্পর্কে') . ' - ' . $brandName)

@push('styles')
<style>
    .about-card {
        border-radius: 16px;
        background: rgba(255, 253, 245, 0.94);
        border: 1px solid #fef3c7;
        transition: transform 0.22s ease-out, border-color 0.22s ease-out, box-shadow 0.22s ease-out;
    }
    .about-card:hover {
        transform: translateY(-5px);
        border-color: rgba(251, 191, 36, 0.75);
        box-shadow: 0 18px 38px -8px rgba(253, 188, 35, 0.25);
    }
</style>
@endpush

@section('content')
@php
    $displayBrandBn = $displayBrandBn ?? (str_contains(strtolower($brandName), 'tithi') ? 'তিথি ডিজিটাল কমিউনিকেশন' : $brandName);
    $foundedYear = $portal?->founded_year ?: '২০০৫';
    $aboutBadge = $portal?->about_badge ?: __('২০০৫ সাল থেকে ঐতিহ্যবাহী দুর্গাহাটায় বিশ্বস্ত সেবা');
    $aboutDesc = $portal?->about_description ?: __('২০০৫ সাল থেকে ঐতিহ্যবাহী দুর্গাহাটায় তিথি ডিজিটাল কমিউনিকেশন নিরবচ্ছিন্নভাবে আইটি সাপোর্ট ও ডিজিটাল সেবা দিয়ে আসছে। কেবল নেটওয়ার্কের পাশাপাশি উচ্চ-গতির ফাইবার ইন্টারনেট, ডিজিটাল স্টুডিও, কম্পিউটার কম্পোজ এবং ফটোকপি সেবার মাধ্যমে আমরা এলাকার মানুষের দৈনন্দিন ডিজিটাল চাহিদা পূরণ করে যাচ্ছি।');
    $aboutTitle = $portal?->about_title ?: __('এক ছাদের নিচে সকল ডিজিটাল সমাধান');
@endphp

{{-- About Hero Section --}}
<section class="border-b border-amber-100/80" style="background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 52%, #ffffff 100%); padding-top: 48px; padding-bottom: 48px;">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 text-center">
        <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-bold mb-4 shadow-sm" style="background: #fef9c3; border: 1px solid #fde68a; color: #1e293b;">
            {{ $aboutBadge }}
        </span>
        <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight text-slate-900 leading-tight">
            {{ __('আমাদের সম্পর্কে —') }}
            <span style="background: linear-gradient(90deg, #fdbc23, #f97316); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">{{ $displayBrandBn }}</span>
        </h1>
        <p class="mt-4 text-sm sm:text-base text-slate-600 font-medium leading-relaxed max-w-3xl mx-auto">
            {{ $aboutDesc }}
        </p>

        {{-- Milestone Strip --}}
        <div class="mt-8 grid grid-cols-3 gap-4 max-w-xl mx-auto pt-4 border-t border-amber-200/60">
            <div>
                <div class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $foundedYear }}</div>
                <div class="text-xs font-bold text-slate-600">{{ __('পথচলার শুরু') }}</div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-extrabold" style="color: #f59e0b;">২০+ {{ __('বছর') }}</div>
                <div class="text-xs font-bold text-slate-600">{{ __('সেবার অভিজ্ঞতা') }}</div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-extrabold text-slate-900">২৪/৭</div>
                <div class="text-xs font-bold text-slate-600">{{ __('আইটি ও নেটওয়ার্ক সাপোর্ট') }}</div>
            </div>
        </div>
    </div>
</section>

{{-- Core Services & Heritage --}}
<section class="bg-white" style="padding-top: 48px; padding-bottom: 48px;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="text-center max-w-2xl mx-auto mb-10">
            <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-bold mb-3 shadow-sm" style="background: #fef9c3; border: 1px solid #fde68a; color: #1e293b;">
                {{ __('আমাদের মূল কার্যক্রম') }}
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $aboutTitle }}</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="about-card p-6 text-center">
                <div class="w-11 h-11 rounded-xl bg-amber-100/80 text-amber-600 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/></svg>
                </div>
                <h3 class="text-base font-extrabold text-slate-900">{{ __('কেবল ও ফাইবার ইন্টারনেট') }}</h3>
                <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">{{ __('কেবল নেটওয়ার্কের পাশাপাশি হোম ও কর্পোরেট গ্রাহকদের জন্য দ্রুতগতির ফাইবার ব্রডব্যান্ড ইন্টারনেট সেবা।') }}</p>
            </div>

            <div class="about-card p-6 text-center">
                <div class="w-11 h-11 rounded-xl bg-amber-100/80 text-amber-600 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                </div>
                <h3 class="text-base font-extrabold text-slate-900">{{ __('আইটি সাপোর্ট ও ডিজিটাল সেবা') }}</h3>
                <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">{{ __('দীর্ঘদিন ধরে বিশ্বস্ততার সাথে কম্পিউটার, নেটওয়ার্কিং ও সকল ধরনের আইটি সংক্রান্ত ডিজিটাল সাপোর্ট।') }}</p>
            </div>

            <div class="about-card p-6 text-center">
                <div class="w-11 h-11 rounded-xl bg-amber-100/80 text-amber-600 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                </div>
                <h3 class="text-base font-extrabold text-slate-900">{{ __('ডিজিটাল স্টুডিও') }}</h3>
                <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">{{ __('আধুনিক ডিজিটাল স্টুডিওতে পাসপোর্ট/স্ট্যাম্প সাইজ ছবি তোলা, এডিটিং ও প্রিন্টিং সেবা।') }}</p>
            </div>

            <div class="about-card p-6 text-center">
                <div class="w-11 h-11 rounded-xl bg-amber-100/80 text-amber-600 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                </div>
                <h3 class="text-base font-extrabold text-slate-900">{{ __('কম্পিউটার কম্পোজ ও ফটোকপি') }}</h3>
                <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">{{ __('বাংলা-ইংরেজি কম্পিউটার কম্পোজ, প্রিন্টিং, স্ক্যানিং ও দ্রুতগতির ফটোকপি সেবা।') }}</p>
            </div>
        </div>
    </div>
</section>

{{-- CTA Section --}}
<section class="border-t border-amber-100" style="background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 100%); padding-top: 48px; padding-bottom: 48px;">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center">
        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $displayBrandBn }}-{{ __('এর সাথে সংযুক্ত হোন') }}</h2>
        <p class="mt-3 text-sm sm:text-base text-slate-600">{{ __('ইন্টারনেট প্যাকেজ, নতুন সংযোগ কিংবা যেকোনো আইটি সেবার জন্য আজই আমাদের সাথে যোগাযোগ করুন।') }}</p>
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
