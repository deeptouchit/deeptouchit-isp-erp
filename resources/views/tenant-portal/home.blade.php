@extends('tenant-portal.layouts.app')

@section('title', __('হোম') . ' - ' . $brandName)

@section('content')
<section class="relative overflow-hidden bg-gradient-to-br from-[#0f172a] via-[#1e293b] to-[#0f172a] text-white pt-10 pb-14 sm:pt-14 sm:pb-20">
    <div class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-[#fdbc23]/15 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-24 -left-24 w-80 h-80 rounded-full bg-amber-500/10 blur-3xl"></div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-7 text-center lg:text-left">
            <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-[#fdbc23]/15 border border-[#fdbc23]/30 text-[#fdbc23] text-xs font-bold mb-4">
                <span class="w-2 h-2 rounded-full bg-[#fdbc23] animate-pulse"></span>
                {{ __('দ্রুতগতির ফাইবার ব্রডব্যান্ড ইন্টারনেট') }}
            </span>
            <h1 class="text-2xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight">
                {{ __('নিরবচ্ছিন্ন ইন্টারনেট অভিজ্ঞতা') }}
                <span class="text-[#fdbc23]">{{ $brandName }}</span>-এর সাথে
            </h1>
            <p class="mt-3 sm:mt-4 text-sm sm:text-base text-slate-300 font-medium leading-relaxed max-w-2xl mx-auto lg:mx-0">
                {{ __('হোম ও কর্পোরেট ব্যবহারকারীদের জন্য নির্ভরযোগ্য ফাইবার অপটিক ইন্টারনেট, BDIX স্পিড এবং সহজ অনলাইন বিল পেমেন্ট সেবা।') }}
            </p>
            <div class="mt-6 flex flex-wrap items-center justify-center lg:justify-start gap-3">
                <a href="{{ route('tenant.portal.packages') }}" class="px-5 py-2.5 rounded-xl bg-[#fdbc23] hover:bg-[#f5b012] text-slate-900 text-sm font-bold shadow-[0_4px_14px_rgba(253,188,35,0.4)] transition">
                    {{ __('প্যাকেজ দেখুন') }}
                </a>
                <a href="{{ url('/payment/online') }}" class="px-5 py-2.5 rounded-xl border border-white/25 bg-white/10 hover:bg-white/15 text-white text-sm font-bold transition">
                    {{ __('বিল পেমেন্ট') }}
                </a>
                <a href="{{ route('tenant.portal.new-connection') }}" class="px-5 py-2.5 rounded-xl border border-[#fdbc23]/50 text-[#fdbc23] hover:bg-[#fdbc23]/10 text-sm font-bold transition">
                    {{ __('নতুন সংযোগ') }}
                </a>
            </div>
        </div>

        <div class="lg:col-span-5">
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('tenant.portal.packages') }}" class="rounded-2xl bg-white/5 border border-white/10 p-4 backdrop-blur-sm hover:bg-white/10 transition">
                    <h3 class="text-sm font-bold text-[#fdbc23]">{{ __('হোম ইন্টারনেট') }}</h3>
                    <p class="mt-1 text-xs text-slate-300">{{ __('বাফার-মুক্ত স্ট্রিমিং ও গেমিং') }}</p>
                </a>
                <a href="{{ route('tenant.portal.services') }}" class="rounded-2xl bg-white/5 border border-white/10 p-4 backdrop-blur-sm hover:bg-white/10 transition">
                    <h3 class="text-sm font-bold text-[#fdbc23]">{{ __('কর্পোরেট ও সার্ভিস') }}</h3>
                    <p class="mt-1 text-xs text-slate-300">{{ __('ডেডিকেটেড ব্যান্ডউইথ ও SLA') }}</p>
                </a>
                <a href="{{ route('tenant.portal.contact') }}" class="rounded-2xl bg-white/5 border border-white/10 p-4 backdrop-blur-sm hover:bg-white/10 transition">
                    <h3 class="text-sm font-bold text-[#fdbc23]">{{ __('২৪/৭ সাপোর্ট') }}</h3>
                    <p class="mt-1 text-xs text-slate-300">{{ __('তাৎক্ষণিক টেকনিক্যাল সহায়তা') }}</p>
                </a>
                <a href="{{ url('/payment/online') }}" class="rounded-2xl bg-white/5 border border-white/10 p-4 backdrop-blur-sm hover:bg-white/10 transition">
                    <h3 class="text-sm font-bold text-[#fdbc23]">{{ __('অনলাইন বিল পেমেন্ট') }}</h3>
                    <p class="mt-1 text-xs text-slate-300">{{ __('সহজ বিল পে ও রিনিউয়াল') }}</p>
                </a>
            </div>
        </div>
    </div>
</section>

@if($packages->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">{{ __('জনপ্রিয় ইন্টারনেট প্যাকেজ') }}</h2>
        <a href="{{ route('tenant.portal.packages') }}" class="text-sm font-bold text-amber-600 hover:text-amber-700">{{ __('সব প্যাকেজ দেখুন') }} →</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($packages->take(4) as $pkg)
            <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">{{ $pkg->package_name ?: $pkg->name }}</h3>
                    <p class="mt-1 text-xs font-semibold text-slate-500">{{ $pkg->download_speed ?? '-' }} Mbps</p>
                </div>
                <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-lg font-extrabold text-slate-900">@currency($pkg->price)</span>
                    <a href="{{ route('tenant.portal.new-connection') }}" class="px-3 py-1.5 rounded-lg bg-[#fdbc23] hover:bg-[#f5b012] text-slate-900 text-xs font-bold">{{ __('সংযোগ নিন') }}</a>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif
@endsection
