@extends('tenant-portal.layouts.app')

@section('title', __('হোম') . ' - ' . $brandName)

@section('content')
<section class="relative overflow-hidden bg-gradient-to-br from-white via-[#fffdf5] to-[#fef3c7]/50 text-slate-900 pt-10 pb-14 sm:pt-14 sm:pb-20 border-b border-amber-100/80">
    <div class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-[#fdbc23]/15 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-24 -left-24 w-80 h-80 rounded-full bg-amber-200/20 blur-3xl"></div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-6 text-center lg:text-left">
            <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold mb-4">
                {{ __('হোম ইন্টারনেট') }}
            </span>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight text-slate-900">
                {{ __('অত্যন্ত দ্রুত এবং') }}<br>
                {{ __('নির্ভরযোগ্য') }}<br>
                <span class="text-[#f59e0b]">{{ __('হোম ইন্টারনেট') }}</span>
            </h1>
            <p class="mt-4 text-sm sm:text-base text-slate-600 font-medium leading-relaxed max-w-xl mx-auto lg:mx-0">
                {{ __('আপনার বাড়ির জন্য উচ্চ-গতির ফাইবার ইন্টারনেট উপভোগ করুন। ঝামেলাহীন ব্রাউজিং, বাফারলেস ভিডিও স্ট্রিমিং এবং অনলাইন ক্লাসের জন্য উপযুক্ত।') }}
            </p>
            <div class="mt-6 flex flex-wrap items-center justify-center lg:justify-start gap-3">
                <a href="{{ route('tenant.portal.packages') }}" class="px-6 py-3 rounded-xl bg-gradient-to-r from-[#fdbc23] to-[#f97316] hover:opacity-95 text-white text-sm font-bold shadow-[0_6px_18px_rgba(249,115,22,0.3)] transition">
                    {{ __('প্যাকেজসমূহ দেখুন') }} →
                </a>
                <a href="{{ route('tenant.portal.new-connection') }}" class="px-6 py-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-sm font-bold shadow-sm transition">
                    {{ __('নতুন সংযোগ নিন') }}
                </a>
            </div>

            <div class="mt-8 grid grid-cols-3 gap-4 max-w-md mx-auto lg:mx-0 pt-2">
                <div>
                    <div class="text-xl sm:text-2xl font-extrabold text-slate-900">১০০M+</div>
                    <div class="text-xs font-bold text-slate-700">{{ __('সর্বোচ্চ গতিসীমা') }}</div>
                    <div class="text-[11px] font-bold text-[#f59e0b]">{{ __('বাফারলেস') }}</div>
                </div>
                <div>
                    <div class="text-xl sm:text-2xl font-extrabold text-slate-900">২৪/৭</div>
                    <div class="text-xs font-bold text-slate-700">{{ __('কাস্টমার সাপোর্ট') }}</div>
                    <div class="text-[11px] font-bold text-[#f59e0b]">{{ __('সবসময় অনলাইন') }}</div>
                </div>
                <div>
                    <div class="text-xl sm:text-2xl font-extrabold text-slate-900">{{ __('ফ্রি') }}</div>
                    <div class="text-xs font-bold text-slate-700">{{ __('সংযোগ চার্জ') }}</div>
                    <div class="text-[11px] font-bold text-[#f59e0b]">{{ __('নির্দিষ্ট প্ল্যানে') }}</div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-6 flex justify-center">
            <div class="w-full max-w-lg rounded-3xl bg-white/80 border border-amber-100 p-6 sm:p-8 shadow-[0_20px_50px_rgba(245,158,11,0.12)] backdrop-blur-sm">
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center">
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/></svg>
                        </div>
                        <div>
                            <div class="text-sm font-extrabold text-slate-900">{{ $brandName }}</div>
                            <div class="text-xs text-slate-500 font-semibold">{{ __('ফাইবার অপটিক ব্রডব্যান্ড') }}</div>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold">{{ __('সক্রিয় নেটওয়ার্ক') }}</span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <a href="{{ url('/payment/online') }}" class="rounded-2xl bg-amber-50/70 border border-amber-200/70 p-4 hover:bg-amber-100/60 transition">
                        <div class="text-sm font-extrabold text-slate-900">{{ __('বিল পেমেন্ট') }}</div>
                        <div class="mt-1 text-xs text-slate-600">{{ __('দ্রুত অনলাইন পেমেন্ট') }}</div>
                    </a>
                    <a href="{{ route('tenant.portal.services') }}" class="rounded-2xl bg-slate-50 border border-slate-200/80 p-4 hover:bg-slate-100 transition">
                        <div class="text-sm font-extrabold text-slate-900">{{ __('সার্ভিসসমূহ') }}</div>
                        <div class="mt-1 text-xs text-slate-600">{{ __('হোম ও কর্পোরেট') }}</div>
                    </a>
                </div>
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
