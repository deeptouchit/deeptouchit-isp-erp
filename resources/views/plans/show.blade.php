@extends('layouts.base')

@section('title', $plan->name.' | সাবস্ক্রিপশন প্ল্যান')

@section('body')
@php
    $brandName = trim((string) ($globalSettings['app_name'] ?? 'SomitySoft')) ?: 'SomitySoft';
    $supportEmail = trim((string) ($globalSettings['support_email'] ?? 'support@ispsoftware.com')) ?: 'support@ispsoftware.com';
    $supportPhone = trim((string) ($globalSettings['support_phone'] ?? '+880 1712-345678')) ?: '+880 1712-345678';
    $planFeatures = is_array($plan->features) && count($plan->features) > 0
        ? $plan->features
        : array_values(array_filter([
            $plan->customer_limit ? 'সর্বোচ্চ '.number_format((int) $plan->customer_limit).' গ্রাহক' : 'আনলিমিটেড গ্রাহক',
            $plan->sms_parts_per_cycle ? number_format((int) $plan->sms_parts_per_cycle).' ফ্রি SMS / সাইকেল' : 'SMS ও ইমেইল নোটিফিকেশন',
            $plan->allow_radius ? 'MikroTik + RADIUS অটোমেশন' : 'MikroTik ইন্টিগ্রেশন',
            $plan->allow_snmp_monitoring ? 'OLT / SNMP মনিটরিং' : 'অনলাইন পেমেন্ট ও বিলিং',
        ]));
@endphp

<div class="min-h-screen bg-[#f8fafc] text-slate-800 antialiased flex flex-col">
    {{-- Top Navigation --}}
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/80">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 shrink-0">
                @if(!empty($globalSettings['app_logo']))
                    <img src="{{ $globalSettings['app_logo'] }}" alt="{{ $brandName }}" class="h-9 max-w-[170px] object-contain">
                @else
                    <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-600 to-cyan-500 text-white flex items-center justify-center font-black text-base shadow-sm">
                        <i class="fas fa-network-wired"></i>
                    </span>
                    <span class="text-sm sm:text-base font-extrabold text-slate-900">{{ $brandName }}</span>
                @endif
            </a>

            <div class="flex items-center gap-2.5">
                <a href="{{ route('plans.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs sm:text-sm font-semibold hover:border-blue-500 hover:text-blue-600 transition">
                    <i class="fas fa-arrow-left text-xs"></i>
                    <span>সব প্ল্যান</span>
                </a>
                <a href="{{ route('tenant.login') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 text-white text-xs sm:text-sm font-bold hover:bg-blue-700 transition">
                    <i class="far fa-user text-xs"></i>
                    <span>Login</span>
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 py-10 sm:py-14">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">

            <div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-6 sm:p-8 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-gradient-to-r from-blue-50/70 to-white">
                    <div>
                        <div class="flex items-center gap-2 mb-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 text-[11px] font-bold">প্ল্যান ডিটেইলস</span>
                            @if($plan->is_popular)
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">জনপ্রিয় প্ল্যান</span>
                            @endif
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $plan->name }}</h1>
                        <p class="mt-1 text-xs sm:text-sm text-slate-600">
                            {{ $plan->customer_limit ? 'সর্বোচ্চ '.number_format((int) $plan->customer_limit).' গ্রাহক পরিচালনা সুবিধা' : 'আনলিমিটেড গ্রাহক পরিচালনা সুবিধা' }}
                        </p>
                    </div>

                    <div class="sm:text-right">
                        <div class="text-3xl sm:text-4xl font-extrabold text-blue-700">@currency($plan->monthly_price)</div>
                        <div class="text-xs text-slate-500">প্রতি মাস</div>
                    </div>
                </div>

                <div class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-8">
                    {{-- Features --}}
                    <div class="md:col-span-7">
                        <h2 class="text-base font-extrabold text-slate-900 mb-4">এই প্ল্যানে যা যা থাকছে</h2>
                        <ul class="space-y-3 text-sm text-slate-700">
                            @foreach($planFeatures as $f)
                                <li class="flex items-start gap-2.5">
                                    <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] mt-0.5 shrink-0">
                                        <i class="fas fa-check"></i>
                                    </span>
                                    <span>{{ is_string($f) ? $f : '' }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-6 grid grid-cols-2 sm:grid-cols-3 gap-3 pt-5 border-t border-slate-100">
                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="text-[11px] text-slate-500">গ্রাহক সীমা</p>
                                <p class="text-sm font-extrabold text-slate-900 mt-0.5">{{ $plan->customer_limit ? number_format((int) $plan->customer_limit) : 'আনলিমিটেড' }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="text-[11px] text-slate-500">ফ্রি SMS / সাইকেল</p>
                                <p class="text-sm font-extrabold text-slate-900 mt-0.5">{{ number_format((int) ($plan->sms_parts_per_cycle ?? 0)) }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="text-[11px] text-slate-500">নেটওয়ার্ক অটোমেশন</p>
                                <p class="text-sm font-extrabold text-slate-900 mt-0.5">{{ $plan->allow_radius ? 'RADIUS + MikroTik' : 'MikroTik' }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- Pricing & Action --}}
                    <div class="md:col-span-5">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5 space-y-4">
                            <h3 class="text-sm font-extrabold text-slate-900">প্ল্যান সামারি</h3>

                            <div class="space-y-2 text-xs sm:text-sm">
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500">মাসিক চার্জ</span>
                                    <span class="font-bold text-slate-900">@currency($plan->monthly_price)</span>
                                </div>
                                @if(!empty($plan->yearly_price) && (float) $plan->yearly_price > 0)
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-500">বাৎসরিক চার্জ</span>
                                        <span class="font-bold text-slate-900">@currency($plan->yearly_price)</span>
                                    </div>
                                @endif
                                @if(!empty($plan->otc_charge) && (float) $plan->otc_charge > 0)
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-500">এককালীন সেটআপ চার্জ (OTC)</span>
                                        <span class="font-bold text-slate-900">@currency($plan->otc_charge)</span>
                                    </div>
                                @endif
                            </div>

                            <div class="pt-3 border-t border-slate-200 space-y-2.5">
                                <a href="{{ route('plans.trial', $plan->slug ?: $plan->id) }}" class="block w-full text-center py-3 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700 transition shadow-sm">
                                    Start 3-Day Free Trial
                                </a>
                                <a href="{{ route('tenant.login') }}" class="block w-full text-center py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-bold hover:border-blue-500 hover:text-blue-600 transition">
                                    ইতিমধ্যে অ্যাকাউন্ট আছে? Login করুন
                                </a>
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supportPhone) }}" class="block w-full text-center py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-bold hover:border-blue-500 hover:text-blue-600 transition">
                                    <i class="fas fa-phone mr-1.5"></i>কল করুন: {{ $supportPhone }}
                                </a>
                                <p class="text-[11px] text-center text-slate-500">সাপোর্ট ইমেইল: {{ $supportEmail }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>
@endsection
