@extends('layouts.base')

@section('title', (($isTenantSpecific ?? false) && $tenant?->company_name ? $tenant->company_name : ($globalSettings['app_name'] ?? 'ISP Management System')) . ' | Portal Login')

@section('body')
<div class="min-h-screen bg-[#eef8ff] text-slate-800 antialiased selection:bg-blue-600 selection:text-white">
    <div class="min-h-screen flex items-center justify-center p-3 sm:p-6 lg:p-8 relative overflow-hidden">
        <div class="absolute inset-0 hidden bg-cover bg-center lg:block" style="background-image: url('{{ asset('images/login-hero-reference.png.png') }}');"></div>
        <div class="absolute inset-0 bg-cover bg-center lg:hidden" style="background-image: url('{{ asset('images/mobile-login.png') }}');"></div>
        <div class="absolute inset-0 bg-white/10"></div>

    <div class="relative w-full max-w-[1500px] min-h-[680px] grid lg:grid-cols-[1.08fr_0.92fr]" x-data="{
        email: '{{ old('email', '') }}',
        password: '',
        showPass: false,
    }">
        
        <!-- Brand Header Logo & Title -->
        <section class="hidden lg:flex flex-col justify-between px-12 py-8 xl:pl-32 xl:pr-8 xl:py-10 text-slate-900">
            <div>
            @php
                $loginLogo = (($isTenantSpecific ?? false) && $tenant?->logo) ? $tenant->logo : ($globalSettings['app_logo'] ?? null);
                if ($loginLogo && !str_starts_with($loginLogo, '/') && !str_starts_with($loginLogo, 'http://') && !str_starts_with($loginLogo, 'https://')) {
                    $loginLogo = asset('storage/' . ltrim($loginLogo, '/'));
                }
            @endphp
            @if($loginLogo)
                <div class="mb-3 flex justify-start">
                    <img src="{{ $loginLogo }}" alt="{{ (($isTenantSpecific ?? false) && $tenant?->company_name) ? $tenant->company_name : ($globalSettings['app_name'] ?? 'ISP Management System') }}" class="h-24 max-w-[360px] object-contain object-left" onerror="this.closest('div').replaceChildren(Object.assign(document.createElement('i'), {className: 'fas fa-network-wired text-cyan-600 text-4xl'}));">
                </div>
            @else
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-cyan-600 shadow-lg mb-4 text-white">
                    <i class="fas fa-network-wired text-white text-2xl"></i>
                </div>
            @endif

            <h1 class="text-2xl xl:text-3xl font-black text-slate-950 tracking-tight leading-tight">
                আইএসপি ম্যানেজমেন্ট সফটওয়্যার
            </h1>
            <div class="mt-3 h-1 w-20 rounded-full bg-cyan-500"></div>
            <p class="text-sm xl:text-base text-slate-600 mt-3 max-w-lg leading-relaxed">
                আপনার ইন্টারনেট সেবার গ্রাহক, নেটওয়ার্ক, বিলিং ও অপারেশন পরিচালনার জন্য একটি সম্পূর্ণ সমাধান।
            </p>
            <div class="mt-5 grid grid-cols-5 gap-1.5 max-w-[760px]">
                <div class="rounded-xl bg-white/80 border border-white px-2.5 py-2 shadow-sm min-h-[72px]"><i class="fas fa-users text-xl text-blue-600"></i><span class="mt-1 block text-[11px] font-bold leading-tight">গ্রাহক ব্যবস্থাপনা</span></div>
                <div class="rounded-xl bg-white/80 border border-white px-2.5 py-2 shadow-sm min-h-[72px]"><i class="fas fa-diagram-project text-xl text-violet-600"></i><span class="mt-1 block text-[11px] font-bold leading-tight">নেটওয়ার্ক মনিটরিং</span></div>
                <div class="rounded-xl bg-white/80 border border-white px-2.5 py-2 shadow-sm min-h-[72px]"><i class="fas fa-file-invoice-dollar text-xl text-emerald-600"></i><span class="mt-1 block text-[11px] font-bold leading-tight">বিলিং ও পেমেন্ট</span></div>
                <div class="rounded-xl bg-white/80 border border-white px-2.5 py-2 shadow-sm min-h-[72px]"><i class="fas fa-headset text-xl text-orange-500"></i><span class="mt-1 block text-[11px] font-bold leading-tight">সাপোর্ট ব্যবস্থাপনা</span></div>
                <div class="rounded-xl bg-white/80 border border-white px-2.5 py-2 shadow-sm min-h-[72px]"><i class="fas fa-chart-column text-xl text-pink-600"></i><span class="mt-1 block text-[11px] font-bold leading-tight">রিপোর্ট ও বিশ্লেষণ</span></div>
            </div>
            </div>
        </section>

        <section class="flex flex-col items-center justify-start pt-0 px-3 pb-3 sm:p-6 lg:items-center lg:justify-center lg:p-10 lg:pr-16">
        <div class="w-full max-w-md">
            <div class="text-center mb-3 lg:hidden">
                @if($loginLogo)
                    <img src="{{ $loginLogo }}" alt="{{ (($isTenantSpecific ?? false) && $tenant?->company_name) ? $tenant->company_name : ($globalSettings['app_name'] ?? 'ISP Management System') }}" class="mx-auto h-20 max-w-[260px] object-contain">
                @else
                <div class="inline-flex items-center justify-center w-14 h-14 overflow-hidden"><img src="{{ asset('images/blue-network-globe-logo.png') }}" alt="ISP Management" class="h-full w-full object-contain"></div>
                @endif
                <h1 class="mt-2 text-base font-black text-slate-950">আইএসপি ম্যানেজমেন্ট সফটওয়্যার</h1>
                <p class="text-[10px] text-slate-500 mt-1">আপনার ইন্টারনেট সেবা পরিচালনার সম্পূর্ণ সমাধান</p>
            </div>

        <!-- Login Card -->
        <div class="w-full rounded-[24px] bg-transparent border border-transparent shadow-none lg:bg-white/95 lg:border-white lg:shadow-xl p-4 sm:p-8 space-y-4 sm:space-y-5">
            <div class="text-center">
                <div class="mx-auto flex h-28 w-full items-center justify-center overflow-hidden lg:hidden"><img src="{{ asset('images/glossy-laptop-wi-fi-router.png') }}" alt="Wi-Fi router" class="h-full w-full object-contain"></div>
                <div class="mx-auto hidden h-24 w-32 items-center justify-center overflow-hidden lg:flex"><img src="{{ asset('images/blue-network-globe-logo.png') }}" alt="ISP Management" class="h-full w-full object-contain"></div>
                <h2 class="mt-2 text-xl sm:text-2xl font-black text-slate-900"><span class="lg:hidden">অ্যাকাউন্ট লগইন করুন</span><span class="hidden lg:inline">সিস্টেমে লগইন করুন</span></h2>
                <p class="mt-1 text-sm text-slate-500">আইএসপি ম্যানেজমেন্ট সিস্টেমে প্রবেশের জন্য আপনার তথ্য দিন</p>
            </div>
            
            <!-- Success / Flash Messages -->
            @if(session('success'))
                <div class="p-2.5 bg-emerald-50 border border-emerald-200 rounded-lg text-emerald-800 text-[11px] flex items-center gap-1.5 shadow-2xs">
                    <i class="fas fa-check-circle text-emerald-600 text-xs"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('warning'))
                <div class="p-2.5 bg-amber-50 border border-amber-200 rounded-lg text-amber-800 text-[11px] flex items-center gap-1.5 shadow-2xs">
                    <i class="fas fa-triangle-exclamation text-amber-600 text-xs"></i>
                    <span>{{ session('warning') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="p-2.5 bg-rose-50 border border-rose-200 rounded-lg text-rose-800 text-[11px] space-y-0.5 shadow-2xs">
                    <div class="font-bold flex items-center gap-1">
                        <i class="fas fa-circle-exclamation text-rose-600 text-xs"></i>
                        <span>Authentication Failed</span>
                    </div>
                    <p class="text-[10.5px] text-rose-700">{{ $errors->first() }}</p>
                </div>
            @endif

            <form action="{{ route('tenant.login.submit') }}" method="POST" class="space-y-3.5">
                @csrf

                <!-- Email, Phone, Mobile or Username -->
                <div>
                    <label for="email" class="block text-[11px] font-semibold text-slate-700 mb-1">
                        ব্যবহারকারীর নাম (ইউজারনেম)
                    </label>
                    <div class="relative">
                        <i class="fas fa-user absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="text" 
                               id="email" 
                               name="email" 
                               x-model="email"
                               autocomplete="username"
                               required 
                               autofocus
                               placeholder="ইউজারনেম, ইমেইল বা মোবাইল"
                               class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-800 text-xs focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 transition placeholder:text-slate-400 shadow-2xs">
                    </div>
                </div>

                <!-- Password with Show/Hide Eye Toggle -->
                <div>
                    <label for="password" class="block text-[11px] font-semibold text-slate-700 mb-1">
                        পাসওয়ার্ড
                    </label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input :type="showPass ? 'text' : 'password'" 
                               id="password" 
                               name="password" 
                               x-model="password"
                               autocomplete="current-password"
                               required 
                               placeholder="আপনার পাসওয়ার্ড লিখুন"
                               class="w-full pl-8 pr-8 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-800 text-xs focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500 transition placeholder:text-slate-400 shadow-2xs">
                        <button type="button" @click="showPass = !showPass" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition cursor-pointer">
                            <i class="fas text-[11px]" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between pt-0.5 text-[11px]">
                    <label class="flex items-center gap-1.5 cursor-pointer text-slate-600">
                        <input type="checkbox" name="remember" class="w-3.5 h-3.5 rounded border-slate-300 bg-slate-50 text-cyan-600 focus:ring-0">
                        <span>আমাকে মনে রাখুন</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="w-full py-2 px-3 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fas fa-sign-in-alt text-[11px]"></i>
                    <span>লগইন করুন</span>
                </button>

            </form>

            @if(false)
            <!-- Development-only demo accounts are intentionally disabled in production. -->
            <div class="pt-3 border-t border-slate-100 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1">
                        <i class="fas fa-bolt text-amber-500 text-[10px]"></i> Quick Role Accounts
                    </span>
                    <div class="flex items-center gap-1 bg-slate-100 p-0.5 rounded-md text-[10px] font-semibold">
                        <button type="button" 
                                @click="activeTab = 'isp'" 
                                :class="activeTab === 'isp' ? 'bg-white text-cyan-700 shadow-2xs' : 'text-slate-500 hover:text-slate-700'" 
                                class="px-2 py-0.5 rounded transition cursor-pointer">
                            ISP HQ
                        </button>
                        <button type="button" 
                                @click="activeTab = 'reseller'" 
                                :class="activeTab === 'reseller' ? 'bg-white text-purple-700 shadow-2xs' : 'text-slate-500 hover:text-slate-700'" 
                                class="px-2 py-0.5 rounded transition cursor-pointer">
                            Reseller
                        </button>
                    </div>
                </div>

                <!-- ISP Role Accounts -->
                <div x-show="activeTab === 'isp'" class="grid grid-cols-2 gap-1.5 text-[10.5px]">
                    <button type="button" 
                            @click="fillDemo('admin@speednet.com')" 
                            :class="email === 'admin@speednet.com' ? 'border-cyan-500 bg-cyan-50/70 text-cyan-800' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100 text-slate-700'"
                            class="p-1.5 rounded-lg border text-left transition flex items-center gap-1.5 cursor-pointer">
                        <span class="w-5 h-5 rounded bg-cyan-600 text-white flex items-center justify-center text-[9px] font-bold shrink-0">AD</span>
                        <div class="truncate leading-tight">
                            <span class="font-bold block truncate">ISP Admin</span>
                            <span class="text-[9px] text-slate-400 truncate block">admin@speednet.com</span>
                        </div>
                    </button>

                    <button type="button" 
                            @click="fillDemo('mahmud.manager@somitysoft.com')" 
                            :class="email === 'mahmud.manager@somitysoft.com' ? 'border-blue-500 bg-blue-50/70 text-blue-800' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100 text-slate-700'"
                            class="p-1.5 rounded-lg border text-left transition flex items-center gap-1.5 cursor-pointer">
                        <span class="w-5 h-5 rounded bg-blue-600 text-white flex items-center justify-center text-[9px] font-bold shrink-0">MG</span>
                        <div class="truncate leading-tight">
                            <span class="font-bold block truncate">ISP Manager</span>
                            <span class="text-[9px] text-slate-400 truncate block">mahmud.manager</span>
                        </div>
                    </button>

                    <button type="button" 
                            @click="fillDemo('saiful.collector@somitysoft.com')" 
                            :class="email === 'saiful.collector@somitysoft.com' ? 'border-emerald-500 bg-emerald-50/70 text-emerald-800' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100 text-slate-700'"
                            class="p-1.5 rounded-lg border text-left transition flex items-center gap-1.5 cursor-pointer">
                        <span class="w-5 h-5 rounded bg-emerald-600 text-white flex items-center justify-center text-[9px] font-bold shrink-0">CL</span>
                        <div class="truncate leading-tight">
                            <span class="font-bold block truncate">ISP Collector</span>
                            <span class="text-[9px] text-slate-400 truncate block">saiful.collector</span>
                        </div>
                    </button>

                    <button type="button" 
                            @click="fillDemo('kamrul.tech@somitysoft.com')" 
                            :class="email === 'kamrul.tech@somitysoft.com' ? 'border-indigo-500 bg-indigo-50/70 text-indigo-800' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100 text-slate-700'"
                            class="p-1.5 rounded-lg border text-left transition flex items-center gap-1.5 cursor-pointer">
                        <span class="w-5 h-5 rounded bg-indigo-600 text-white flex items-center justify-center text-[9px] font-bold shrink-0">NC</span>
                        <div class="truncate leading-tight">
                            <span class="font-bold block truncate">ISP NOC/Tech</span>
                            <span class="text-[9px] text-slate-400 truncate block">kamrul.tech</span>
                        </div>
                    </button>
                </div>

                <!-- Reseller Role Accounts -->
                <div x-show="activeTab === 'reseller'" class="grid grid-cols-2 gap-1.5 text-[10.5px]" style="display: none;">
                    <button type="button" 
                            @click="fillDemo('partner@reseller.com')" 
                            :class="email === 'partner@reseller.com' ? 'border-purple-500 bg-purple-50/70 text-purple-800' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100 text-slate-700'"
                            class="p-1.5 rounded-lg border text-left transition flex items-center gap-1.5 cursor-pointer col-span-2">
                        <span class="w-5 h-5 rounded bg-purple-600 text-white flex items-center justify-center text-[9px] font-bold shrink-0">RS</span>
                        <div class="truncate leading-tight">
                            <span class="font-bold block truncate">Reseller Admin (Chittagong Cyber)</span>
                            <span class="text-[9px] text-slate-400 truncate block">partner@reseller.com</span>
                        </div>
                    </button>

                    <button type="button" 
                            @click="fillDemo('alamin.ctg@somitysoft.com')" 
                            :class="email === 'alamin.ctg@somitysoft.com' ? 'border-amber-500 bg-amber-50/70 text-amber-800' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100 text-slate-700'"
                            class="p-1.5 rounded-lg border text-left transition flex items-center gap-1.5 cursor-pointer">
                        <span class="w-5 h-5 rounded bg-amber-600 text-white flex items-center justify-center text-[9px] font-bold shrink-0">RC</span>
                        <div class="truncate leading-tight">
                            <span class="font-bold block truncate">Reseller Collector</span>
                            <span class="text-[9px] text-slate-400 truncate block">alamin.ctg</span>
                        </div>
                    </button>

                    <button type="button" 
                            @click="fillDemo('monir.ctg@somitysoft.com')" 
                            :class="email === 'monir.ctg@somitysoft.com' ? 'border-teal-500 bg-teal-50/70 text-teal-800' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100 text-slate-700'"
                            class="p-1.5 rounded-lg border text-left transition flex items-center gap-1.5 cursor-pointer">
                        <span class="w-5 h-5 rounded bg-teal-600 text-white flex items-center justify-center text-[9px] font-bold shrink-0">RT</span>
                        <div class="truncate leading-tight">
                            <span class="font-bold block truncate">Reseller Tech</span>
                            <span class="text-[9px] text-slate-400 truncate block">monir.ctg</span>
                        </div>
                    </button>
                </div>
            </div>
            @endif

            <!-- Footer Links -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-[10.5px] text-slate-400">
                <a href="{{ route('owner.login') }}" class="hover:text-slate-600 transition flex items-center gap-1 font-medium">
                    <i class="fas fa-crown text-[9px] text-amber-500"></i>
                    <span>SaaS Admin Console</span>
                </a>
            </div>

        </div>

        @if(($globalSettings['show_developer_credit'] ?? '1') === '1')
            <a href="{{ $globalSettings['footer_developer_url'] ?? 'https://somitysoft.com' }}" target="_blank" rel="noopener noreferrer" class="mt-4 block text-center text-[10.5px] text-slate-400 hover:text-blue-600 transition">
                {{ $globalSettings['footer_developed_by'] ?? 'Developed with care by SomitySoft Technologies' }}
            </a>
        @endif

    </div>
        </section>
    </div>

</div>
@endsection
