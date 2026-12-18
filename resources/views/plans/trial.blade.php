@extends('layouts.base')

@section('title', 'Start 3-Day Free Trial - '.$plan->name)

@section('body')
@php
    $brandName = trim((string) ($globalSettings['app_name'] ?? 'SomitySoft')) ?: 'SomitySoft';
    $baseHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'tithidigital.com';
@endphp

<div class="min-h-screen bg-[#f8fafc] text-slate-800 antialiased flex flex-col">
    <header class="bg-white border-b border-slate-200/80">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                @if(!empty($globalSettings['app_logo']))
                    <img src="{{ $globalSettings['app_logo'] }}" alt="{{ $brandName }}" class="h-9 max-w-[160px] object-contain">
                @else
                    <span class="text-base font-extrabold text-slate-900">{{ $brandName }}</span>
                @endif
            </a>
            <a href="{{ route('plans.show', $plan->slug ?: $plan->id) }}" class="text-xs font-bold text-slate-600 hover:text-blue-600">
                <i class="fas fa-arrow-left mr-1"></i>প্ল্যান ডিটেইলস
            </a>
        </div>
    </header>

    <main class="flex-1 py-8 sm:py-12">
        <div class="mx-auto max-w-2xl px-4 sm:px-6">
            <div class="rounded-2xl bg-white border border-slate-200 shadow-sm p-6 sm:p-8">
                <div class="mb-6 pb-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold mb-1.5">
                            <i class="fas fa-gift"></i> ৩ দিনের ফ্রি ট্রায়াল
                        </span>
                        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">{{ $plan->name }} — ফ্রি ট্রায়াল শুরু করুন</h1>
                        <p class="text-xs text-slate-500 mt-0.5">কোনো পেমেন্ট ছাড়াই ৩ দিন পূর্ণ ফিচার ব্যবহার করুন</p>
                    </div>
                    <div class="sm:text-right">
                        <div class="text-xl font-extrabold text-blue-700">@currency($plan->monthly_price)</div>
                        <div class="text-[11px] text-slate-500">ট্রায়ালের পর / মাস</div>
                    </div>
                </div>

                <form action="{{ route('plans.trial.send-otp', $plan->slug ?: $plan->id) }}"
                      method="POST"
                      class="space-y-4"
                      x-data="{ slug: '{{ old('slug') }}', submitting: false }"
                      @submit="submitting = true">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="company_name" class="block text-xs font-bold text-slate-700 mb-1">ISP / কোম্পানির নাম *</label>
                            <input type="text" id="company_name" name="company_name" value="{{ old('company_name') }}" required
                                   placeholder="যেমন: SpeedNet ISP"
                                   class="w-full h-10 px-3 rounded-lg border @error('company_name') border-rose-400 @else border-slate-300 @enderror text-sm focus:outline-none focus:border-blue-500">
                            @error('company_name') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="admin_name" class="block text-xs font-bold text-slate-700 mb-1">আপনার নাম (Admin) *</label>
                            <input type="text" id="admin_name" name="admin_name" value="{{ old('admin_name') }}" required
                                   placeholder="যেমন: Md. Rahim"
                                   class="w-full h-10 px-3 rounded-lg border @error('admin_name') border-rose-400 @else border-slate-300 @enderror text-sm focus:outline-none focus:border-blue-500">
                            @error('admin_name') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="email" class="block text-xs font-bold text-slate-700 mb-1">ইমেইল *</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required
                                   placeholder="owner@company.com"
                                   class="w-full h-10 px-3 rounded-lg border @error('email') border-rose-400 @else border-slate-300 @enderror text-sm focus:outline-none focus:border-blue-500">
                            @error('email') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="phone" class="block text-xs font-bold text-slate-700 mb-1">মোবাইল নম্বর (OTP ভেরিফিকেশন) *</label>
                            <input type="text" id="phone" name="phone" value="{{ old('phone') }}" required
                                   placeholder="017XXXXXXXX"
                                   class="w-full h-10 px-3 rounded-lg border @error('phone') border-rose-400 @else border-slate-300 @enderror text-sm focus:outline-none focus:border-blue-500">
                            @error('phone') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="slug" class="block text-xs font-bold text-slate-700 mb-1">সাবডোমেইন (Slug) *</label>
                            <input type="text" id="slug" name="slug" x-model="slug" required
                                   placeholder="speednet"
                                   class="w-full h-10 px-3 rounded-lg border @error('slug') border-rose-400 @else border-slate-300 @enderror text-sm focus:outline-none focus:border-blue-500">
                            <p class="mt-1 text-[11px] text-slate-500">
                                প্যানেল URL: <span class="font-semibold text-blue-600" x-text="(slug ? slug.toLowerCase() : 'yourisp') + '.{{ $baseHost }}'"></span>
                            </p>
                            @error('slug') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="billing_cycle" class="block text-xs font-bold text-slate-700 mb-1">ট্রায়াল পরবর্তী বিলিং সাইকেল *</label>
                            <select id="billing_cycle" name="billing_cycle" class="w-full h-10 px-3 rounded-lg border border-slate-300 text-sm focus:outline-none focus:border-blue-500">
                                <option value="monthly" {{ old('billing_cycle') === 'monthly' ? 'selected' : '' }}>মাসিক (Monthly)</option>
                                <option value="yearly" {{ old('billing_cycle') === 'yearly' ? 'selected' : '' }}>বাৎসরিক (Yearly)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block text-xs font-bold text-slate-700 mb-1">পাসওয়ার্ড *</label>
                            <input type="password" id="password" name="password" required minlength="6"
                                   placeholder="কমপক্ষে ৬ অক্ষর"
                                   class="w-full h-10 px-3 rounded-lg border @error('password') border-rose-400 @else border-slate-300 @enderror text-sm focus:outline-none focus:border-blue-500">
                            @error('password') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1">পাসওয়ার্ড নিশ্চিত করুন *</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="6"
                                   placeholder="পুনরায় পাসওয়ার্ড দিন"
                                   class="w-full h-10 px-3 rounded-lg border border-slate-300 text-sm focus:outline-none focus:border-blue-500">
                        </div>
                    </div>

                    <button type="submit" :disabled="submitting"
                            class="w-full h-11 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition flex items-center justify-center gap-2 disabled:opacity-70">
                        <span x-show="!submitting">OTP পাঠিয়ে ভেরিফাই করুন <i class="fas fa-arrow-right text-xs"></i></span>
                        <span x-show="submitting" x-cloak><i class="fas fa-circle-notch fa-spin"></i> OTP পাঠানো হচ্ছে...</span>
                    </button>
                </form>
            </div>
        </div>
    </main>
</div>
@endsection
