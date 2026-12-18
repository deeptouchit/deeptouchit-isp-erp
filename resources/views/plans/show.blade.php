@extends('layouts.public')

@section('title', $plan->name.' | সাবস্ক্রিপশন প্ল্যান')

@section('content')
@php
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

<section class="py-10 sm:py-14">
    <div class="public-container">
        <div class="mb-6">
            <a href="{{ route('plans.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">
                <i class="fas fa-arrow-left text-[11px]" aria-hidden="true"></i>
                <span>সবগুলো প্ল্যানে ফিরে যান</span>
            </a>
        </div>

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
                <div class="md:col-span-7">
                    <h2 class="text-base font-extrabold text-slate-900 mb-4">এই প্ল্যানে যা যা থাকছে</h2>
                    <ul class="space-y-3 text-sm text-slate-700">
                        @foreach($planFeatures as $f)
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] mt-0.5 shrink-0">
                                    <i class="fas fa-check" aria-hidden="true"></i>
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
                            <a href="{{ route('plans.trial', $plan->slug ?: $plan->id) }}" class="public-btn-primary w-full py-3 text-sm shadow-sm">
                                Start 3-Day Free Trial
                            </a>
                            <a href="{{ route('tenant.login') }}" class="public-btn-outline w-full py-2.5 text-xs">
                                ইতিমধ্যে অ্যাকাউন্ট আছে? Login করুন
                            </a>
                            <p class="text-[11px] text-center text-slate-500">সাপোর্ট: {{ $supportPhone }} | {{ $supportEmail }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
