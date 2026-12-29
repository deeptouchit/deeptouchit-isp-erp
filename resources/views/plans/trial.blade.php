@extends('layouts.public')

@section('title', 'Start 3-Day Free Trial - '.$plan->name)

@section('content')
@php
    $baseHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'tithidigital.com';
    $planFeatures = is_array($plan->features) && count($plan->features) > 0
        ? array_slice($plan->features, 0, 4)
        : array_values(array_filter([
            $plan->customer_limit ? 'সর্বোচ্চ '.number_format((int) $plan->customer_limit).' গ্রাহক' : 'আনলিমিটেড গ্রাহক',
            $plan->sms_parts_per_cycle ? number_format((int) $plan->sms_parts_per_cycle).' ফ্রি SMS / সাইকেল' : 'SMS ও ইমেইল নোটিফিকেশন',
            $plan->allow_radius ? 'MikroTik + RADIUS অটোমেশন' : 'MikroTik ইন্টিগ্রেশন',
            $plan->allow_snmp_monitoring ? 'OLT / SNMP মনিটরিং' : 'অনলাইন পেমেন্ট ও বিলিং',
        ]));
@endphp

<section class="py-10 sm:py-14">
    <div class="public-container">
        <div class="mb-6">
            <a href="{{ route('plans.show', $plan->slug ?: $plan->id) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">
                <i class="fas fa-arrow-left text-[11px]" aria-hidden="true"></i>
                <span>প্ল্যান ডিটেইলসে ফিরে যান</span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- LEFT: Registration Form --}}
            <div class="lg:col-span-7 rounded-2xl bg-white border border-slate-200 shadow-sm p-6 sm:p-8">
                <div class="mb-6 pb-4 border-b border-slate-100">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold mb-2">
                        <i class="fas fa-gift" aria-hidden="true"></i> ৩ দিনের ফ্রি ট্রায়াল
                    </span>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">{{ $plan->name }} — ফ্রি ট্রায়াল রেজিস্ট্রেশন</h1>
                    <p class="text-xs text-slate-500 mt-1">কোনো পেমেন্ট ছাড়াই ৩ দিন আপনার নির্বাচিত প্ল্যানের সব ফিচার ব্যবহার করুন</p>
                </div>

                <form action="{{ route('plans.trial.send-otp', $plan->slug ?: $plan->id) }}"
                      method="POST"
                      class="space-y-4"
                      x-data="{ slug: '{{ old('slug') }}', submitting: false }"
                      @submit="submitting = true">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="company_name" class="block text-xs font-bold text-slate-700 mb-1.5">ISP / কোম্পানির নাম *</label>
                            <input type="text" id="company_name" name="company_name" value="{{ old('company_name') }}" required
                                   placeholder="যেমন: SpeedNet ISP"
                                   class="public-input @error('company_name') !border-rose-400 @enderror">
                            @error('company_name') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="admin_name" class="block text-xs font-bold text-slate-700 mb-1.5">আপনার নাম (Admin) *</label>
                            <input type="text" id="admin_name" name="admin_name" value="{{ old('admin_name') }}" required
                                   placeholder="যেমন: Md. Rahim"
                                   class="public-input @error('admin_name') !border-rose-400 @enderror">
                            @error('admin_name') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">ইমেইল *</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required
                                   placeholder="owner@company.com"
                                   class="public-input @error('email') !border-rose-400 @enderror">
                            @error('email') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="phone" class="block text-xs font-bold text-slate-700 mb-1.5">মোবাইল নম্বর (OTP) *</label>
                            <input type="text" id="phone" name="phone" value="{{ old('phone') }}" required
                                   placeholder="017XXXXXXXX"
                                   class="public-input @error('phone') !border-rose-400 @enderror">
                            @error('phone') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="slug" class="block text-xs font-bold text-slate-700 mb-1.5">সাবডোমেইন (Slug) *</label>
                            <input type="text" id="slug" name="slug" x-model="slug" required
                                   placeholder="speednet"
                                   class="public-input @error('slug') !border-rose-400 @enderror">
                            <p class="mt-1 text-[11px] text-slate-500">
                                প্যানেল URL: <span class="font-semibold text-blue-600" x-text="(slug ? slug.toLowerCase() : 'yourisp') + '.{{ $baseHost }}'"></span>
                            </p>
                            @error('slug') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="billing_cycle" class="block text-xs font-bold text-slate-700 mb-1.5">ট্রায়াল পরবর্তী বিলিং সাইকেল *</label>
                            <select id="billing_cycle" name="billing_cycle" class="public-input">
                                <option value="monthly" {{ old('billing_cycle') === 'monthly' ? 'selected' : '' }}>মাসিক (Monthly)</option>
                                <option value="yearly" {{ old('billing_cycle') === 'yearly' ? 'selected' : '' }}>বাৎসরিক (Yearly)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">পাসওয়ার্ড *</label>
                            <input type="password" id="password" name="password" required minlength="6"
                                   placeholder="কমপক্ষে ৬ অক্ষর"
                                   class="public-input @error('password') !border-rose-400 @enderror">
                            @error('password') <p class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5">পাসওয়ার্ড নিশ্চিত করুন *</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="6"
                                   placeholder="পুনরায় পাসওয়ার্ড দিন"
                                   class="public-input">
                        </div>
                    </div>

                    <x-security.captcha-widget context="register" />

                    <button type="submit" :disabled="submitting" class="public-btn-primary w-full h-11 text-sm disabled:opacity-70">
                        <span x-show="!submitting">OTP পাঠিয়ে ভেরিফাই করুন <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></span>
                        <span x-show="submitting" x-cloak><i class="fas fa-circle-notch fa-spin" aria-hidden="true"></i> OTP পাঠানো হচ্ছে...</span>
                    </button>
                </form>
            </div>

            {{-- RIGHT: Authoritative Selected Plan Summary --}}
            <aside class="lg:col-span-5 rounded-2xl bg-white border border-slate-200 shadow-sm p-6 sm:p-7 space-y-5">
                <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-blue-600">Selected Plan</p>
                        <h2 class="text-xl font-extrabold text-slate-900">{{ $plan->name }}</h2>
                    </div>
                    <div class="text-right">
                        <div class="text-2xl font-extrabold text-blue-700">@currency($plan->monthly_price)</div>
                        <div class="text-[11px] text-slate-500">/ মাস (ট্রায়ালের পর)</div>
                    </div>
                </div>

                <ul class="space-y-2.5 text-xs sm:text-sm text-slate-700">
                    @foreach($planFeatures as $f)
                        <li class="flex items-start gap-2">
                            <i class="fas fa-check text-emerald-500 text-xs mt-1 shrink-0" aria-hidden="true"></i>
                            <span>{{ is_string($f) ? $f : '' }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="rounded-xl bg-blue-50/70 border border-blue-100 p-4 text-xs text-slate-700 space-y-1.5">
                    <p class="font-bold text-blue-900"><i class="fas fa-circle-info mr-1.5" aria-hidden="true"></i>ফ্রি ট্রায়াল নিয়মাবলি:</p>
                    <p>• ৩ দিনের জন্য নির্বাচিত প্ল্যানের পূর্ণ অ্যাক্সেস পাবেন।</p>
                    <p>• ট্রায়াল শেষে পেমেন্ট করে সহজেই সাবস্ক্রিপশন অ্যাক্টিভ করতে পারবেন।</p>
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection
