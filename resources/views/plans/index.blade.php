@extends('layouts.base')

@section('title', 'সাবস্ক্রিপশন প্ল্যান | '.($globalSettings['app_name'] ?? 'SomitySoft'))

@section('body')
@php
    $brandName = trim((string) ($globalSettings['app_name'] ?? 'SomitySoft')) ?: 'SomitySoft';
    $shortName = trim((string) ($globalSettings['app_short_name'] ?? 'ISP Management Software')) ?: 'ISP Management Software';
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
                    <span class="leading-tight">
                        <span class="block text-sm sm:text-base font-extrabold text-slate-900">{{ $brandName }}</span>
                        <span class="block text-[10px] font-semibold text-blue-600">{{ $shortName }}</span>
                    </span>
                @endif
            </a>

            <div class="flex items-center gap-2.5">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs sm:text-sm font-semibold hover:border-blue-500 hover:text-blue-600 transition">
                    <i class="fas fa-arrow-left text-xs"></i>
                    <span>হোম</span>
                </a>
                <a href="{{ route('tenant.login') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 text-white text-xs sm:text-sm font-bold hover:bg-blue-700 transition">
                    <i class="far fa-user text-xs"></i>
                    <span>Login</span>
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold mb-3">
                    <i class="fas fa-layer-group"></i>
                    <span>SaaS Subscription Plans</span>
                </span>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900">সাবস্ক্রিপশন প্ল্যানসমূহ</h1>
                <p class="mt-2 text-sm text-slate-500">আপনার ISP ব্যবসার আকার ও প্রয়োজন অনুযায়ী সঠিক প্ল্যান নির্বাচন করুন</p>
            </div>

            @if($plans->isEmpty())
                <div class="max-w-md mx-auto rounded-2xl border border-slate-200 bg-white p-8 text-center">
                    <i class="fas fa-box-open text-3xl text-slate-300 mb-3"></i>
                    <p class="text-sm font-bold text-slate-700">বর্তমানে কোনো সক্রিয় প্ল্যান পাওয়া যায়নি</p>
                    <a href="{{ url('/') }}" class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 hover:underline">হোম পেজে ফিরে যান</a>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($plans as $idx => $plan)
                        @php
                            $isPopular = (bool) ($plan->is_popular ?? false);
                            $planFeatures = is_array($plan->features) && count($plan->features) > 0
                                ? $plan->features
                                : array_values(array_filter([
                                    $plan->customer_limit ? 'সর্বোচ্চ '.number_format((int) $plan->customer_limit).' গ্রাহক' : 'আনলিমিটেড গ্রাহক',
                                    $plan->sms_parts_per_cycle ? number_format((int) $plan->sms_parts_per_cycle).' ফ্রি SMS / সাইকেল' : 'SMS ও ইমেইল নোটিফিকেশন',
                                    $plan->allow_radius ? 'MikroTik + RADIUS অটোমেশন' : 'MikroTik ইন্টিগ্রেশন',
                                    $plan->allow_snmp_monitoring ? 'OLT / SNMP মনিটরিং' : 'অনলাইন পেমেন্ট ও বিলিং',
                                ]));
                        @endphp
                        <div class="relative rounded-2xl bg-white p-6 flex flex-col justify-between {{ $isPopular ? 'border-2 border-blue-600 shadow-lg shadow-blue-600/10' : 'border border-slate-200 shadow-xs' }}">
                            @if($isPopular)
                                <span class="absolute -top-3 right-5 px-3 py-0.5 rounded-full bg-blue-600 text-white text-[11px] font-bold">জনপ্রিয়</span>
                            @endif
                            <div>
                                <div class="flex items-center gap-3 mb-4">
                                    <span class="w-10 h-10 rounded-full {{ $isPopular ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-600' }} flex items-center justify-center">
                                        <i class="fas {{ $isPopular ? 'fa-crown' : ($idx === 0 ? 'fa-user' : 'fa-users') }}"></i>
                                    </span>
                                    <div>
                                        <h2 class="text-lg font-extrabold text-slate-900">{{ $plan->name }}</h2>
                                        <p class="text-xs text-slate-500">{{ $plan->customer_limit ? 'সর্বোচ্চ '.number_format((int) $plan->customer_limit).' গ্রাহক' : 'আনলিমিটেড গ্রাহক' }}</p>
                                    </div>
                                </div>

                                <div class="mb-5 pb-4 border-b border-slate-100">
                                    <span class="text-3xl font-extrabold text-slate-900">@currency($plan->monthly_price)</span>
                                    <span class="text-xs text-slate-500">/ মাস</span>
                                    @if(!empty($plan->yearly_price) && (float) $plan->yearly_price > 0)
                                        <p class="mt-1 text-xs text-slate-500">বাৎসরিক: <span class="font-bold text-slate-700">@currency($plan->yearly_price)</span> / বছর</p>
                                    @endif
                                </div>

                                <ul class="space-y-2.5 text-xs sm:text-sm text-slate-600 mb-6">
                                    @foreach($planFeatures as $f)
                                        <li class="flex items-start gap-2">
                                            <i class="fas fa-check text-emerald-500 text-xs mt-0.5"></i>
                                            <span>{{ is_string($f) ? $f : '' }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <a href="{{ route('plans.show', $plan->slug ?: $plan->id) }}"
                               class="block w-full text-center py-2.5 rounded-xl text-xs sm:text-sm font-bold transition {{ $isPopular ? 'bg-blue-600 text-white hover:bg-blue-700' : 'border border-slate-300 text-slate-700 hover:border-blue-600 hover:text-blue-600' }}">
                                এই প্ল্যানটি নিন
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </main>
</div>
@endsection
