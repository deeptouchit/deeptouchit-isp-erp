@extends('layouts.base')

@section('title', 'Software Owner | SaaS Admin Console')

@push('styles')
<style>
    .owner-login-page{
        --owner-pink:#e50076; --owner-deep:#7b0055; --owner-rose:#c50067;
        min-height:100vh; background:#fbf7fb; overflow-x:hidden;
    }
    .owner-login-left{
        background:
            radial-gradient(circle at 68% 42%,rgba(255,34,142,.42) 0%,transparent 52%),
            radial-gradient(circle at 18% 18%,rgba(255,255,255,.10) 0%,transparent 30%),
            linear-gradient(150deg,#8b004f 0%,#b80063 38%,#e00874 72%,#f91584 100%);
    }
    .owner-login-floor{
        position:absolute; left:0; right:0; bottom:0; height:22%; z-index:1; pointer-events:none;
        background:
            linear-gradient(180deg,rgba(255,140,205,0) 0%,rgba(255,155,212,.22) 12%,rgba(255,80,170,.16) 28%,rgba(145,0,78,.36) 100%);
        border-top:1px solid rgba(255,205,235,.22);
    }
    .owner-login-curve{
        position:absolute; z-index:3; top:0; right:-1px; width:96px; height:100%;
        pointer-events:none;
    }
    @media(min-width:1280px){
        .owner-login-curve{ width:118px; }
    }
    .owner-login-card{
        box-shadow:0 28px 70px rgba(63,20,55,.13);
    }
    .owner-login-submit{
        background:linear-gradient(90deg,#ff1c72 0%,#e40073 52%,#b90068 100%);
        box-shadow:0 13px 25px rgba(213,0,106,.22);
    }
    .owner-login-submit:hover:not(:disabled){
        filter:brightness(.95); transform:translateY(-1px);
    }
    .owner-login-visual{
        filter:drop-shadow(0 25px 25px rgba(66,0,48,.22));
    }
    .owner-login-cloud{
        background:linear-gradient(180deg,#fff 0%,#e9e7ff 100%);
        box-shadow:0 15px 35px rgba(65,0,74,.16);
    }
    .owner-login-screen{
        background:linear-gradient(145deg,#40108a,#7d16aa 45%,#d52a9c);
        box-shadow:0 20px 35px rgba(45,0,62,.35);
    }
    .owner-login-icon-dot{
        background:linear-gradient(145deg,#fff,#f9eafa);
        box-shadow:0 8px 25px rgba(88,0,67,.18);
    }
    .owner-login-dash-card{
        background:rgba(255,255,255,.92);
        box-shadow:0 7px 18px rgba(27,0,49,.14);
    }
    .owner-login-mobile{
        background:linear-gradient(135deg,#8a005c,#e50076);
    }
    @media(min-width:1024px){
        html, body{
            height:100%; overflow:hidden !important;
        }
        .owner-login-page{
            height:100vh; min-height:100vh; max-height:100vh; overflow:hidden;
        }
    }
    @media(max-width:1023px){
        .owner-login-page{overflow-x:hidden; overflow-y:auto;}
    }
</style>
@endpush

@section('body')
<div class="owner-login-page flex flex-col lg:flex-row text-slate-800 antialiased">

    {{-- Mobile branding --}}
    <header class="owner-login-mobile lg:hidden text-white px-5 py-5">
        <div class="flex items-center justify-between gap-3 max-w-xl mx-auto">
            <div class="flex items-center gap-3 min-w-0">
                @if(!empty($globalSettings['app_logo']))
                    <img src="{{ $globalSettings['app_logo'] }}"
                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                         alt="{{ $globalSettings['app_name'] ?? 'ISP Management Software' }}"
                         class="h-10 max-w-[150px] object-contain">
                    <span style="display:none" class="w-10 h-10 rounded-xl bg-white/15 items-center justify-center">
                        <i class="fas fa-network-wired"></i>
                    </span>
                @else
                    <span class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center">
                        <i class="fas fa-network-wired"></i>
                    </span>
                @endif
                <div class="min-w-0">
                    <p class="font-extrabold truncate">{{ $globalSettings['app_name'] ?? 'ISP Management Software' }}</p>
                    <p class="text-xs text-pink-100">SaaS Admin Console</p>
                </div>
            </div>
            <span class="text-[10px] font-bold bg-white/15 border border-white/25 rounded-full px-3 py-1.5 whitespace-nowrap">Software Owner</span>
        </div>
    </header>

    {{-- LEFT --}}
    <aside class="owner-login-left hidden lg:flex relative overflow-hidden w-[54%] xl:w-[55%] lg:h-screen text-white flex-col justify-between px-[6%] xl:px-[7%] 2xl:px-[8%] pt-5 xl:pt-6 2xl:pt-10 pb-2 xl:pb-3">
        {{-- Layered Translucent Sweeping Ribbons --}}
        <svg class="absolute inset-0 w-full h-full pointer-events-none z-[1]" viewBox="0 0 800 900" preserveAspectRatio="none" aria-hidden="true">
            <path d="M-40,0 L800,0 L800,190 C560,120 310,165 -40,330 Z" fill="rgba(255,255,255,0.06)"/>
            <path d="M120,0 L800,0 L800,115 C590,75 410,110 120,210 Z" fill="rgba(255,140,210,0.08)"/>
            <path d="M-40,420 C220,310 520,260 800,340 L800,520 C520,440 220,490 -40,610 Z" fill="rgba(255,255,255,0.035)"/>
        </svg>
        {{-- Glossy Bottom Floor Glow --}}
        <div class="owner-login-floor" aria-hidden="true"></div>
        {{-- S-Curve Right Divider --}}
        <svg class="owner-login-curve" viewBox="0 0 120 1000" preserveAspectRatio="none" aria-hidden="true">
            <path d="M120,0 L84,0 C22,125 6,285 48,470 C88,650 104,820 14,1000 L120,1000 Z" fill="#fbf7fb"/>
        </svg>

        {{-- Brand --}}
        <div class="relative z-10 flex items-center gap-3.5 pb-4 2xl:pb-7 border-b border-white/20 max-w-[560px] shrink-0">
            @if(!empty($globalSettings['app_logo']))
                <img src="{{ $globalSettings['app_logo'] }}"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                     alt="{{ $globalSettings['app_name'] ?? 'ISP Management Software' }}"
                     class="h-12 xl:h-14 2xl:h-20 max-w-[220px] object-contain">
                <div style="display:none" class="h-12 xl:h-14 2xl:h-20 items-center gap-3">
                    <div class="w-12 h-12 xl:w-14 xl:h-14 2xl:w-16 2xl:h-16 rounded-full bg-white/15 flex items-center justify-center">
                        <i class="fas fa-network-wired text-xl xl:text-2xl 2xl:text-3xl"></i>
                    </div>
                </div>
            @else
                <div class="w-12 h-12 xl:w-14 xl:h-14 2xl:w-16 2xl:h-16 rounded-full bg-white/15 flex items-center justify-center">
                    <i class="fas fa-network-wired text-xl xl:text-2xl 2xl:text-3xl"></i>
                </div>
            @endif
            <div>
                <div class="text-lg xl:text-xl 2xl:text-2xl font-extrabold leading-tight">{{ $globalSettings['app_name'] ?? 'ISP Management Software' }}</div>
                <div class="text-xs xl:text-sm text-pink-100 mt-0.5">ISP Management Software</div>
            </div>
        </div>

        {{-- Copy --}}
        <div class="relative z-10 pt-3 xl:pt-4 2xl:pt-8 max-w-[610px] shrink-0">
            <span class="inline-flex bg-white text-[#7b0055] rounded-full px-5 py-1.5 2xl:px-6 2xl:py-2 text-sm xl:text-base 2xl:text-lg font-extrabold shadow-sm">
                Software Owner
            </span>
            <h1 class="mt-2.5 2xl:mt-4 text-[32px] xl:text-[40px] 2xl:text-[52px] leading-[1.06] font-extrabold tracking-tight text-[#fff0a6]">
                SaaS Admin Console
            </h1>
            <p class="mt-2.5 2xl:mt-4 text-sm xl:text-base 2xl:text-xl leading-snug 2xl:leading-relaxed text-white/95 max-w-[590px]">
                Manage your ISP SaaS platform, tenants, customers, subscriptions and system configuration from a single console.
            </p>
        </div>

        {{-- SaaS Admin Console Visual --}}
        <div class="owner-login-visual relative z-10 flex-1 min-h-0 mt-2 xl:mt-3 max-w-[620px] flex items-end justify-center lg:justify-start" aria-hidden="true">
            <img src="{{ asset('images/owner/login_lp.png') }}"
                 alt="SaaS Admin Console"
                 class="w-full max-w-[490px] xl:max-w-[540px] 2xl:max-w-[600px] max-h-[270px] xl:max-h-[320px] 2xl:max-h-[400px] object-contain select-none">
        </div>
    </aside>

    {{-- RIGHT --}}
    <main class="relative z-10 flex-1 lg:w-[46%] xl:w-[45%] min-h-[calc(100vh-80px)] lg:min-h-0 lg:h-screen lg:overflow-hidden flex items-center justify-center px-4 sm:px-8 lg:px-8 xl:px-10 py-5 lg:py-4 2xl:py-7">
        <div class="w-full max-w-[500px] 2xl:max-w-[540px]">
            <section class="owner-login-card bg-white rounded-[24px] 2xl:rounded-[28px] border border-pink-100/80 px-5 py-5 sm:px-8 sm:py-6 xl:px-9 xl:py-6 2xl:px-11 2xl:py-10">

                {{-- Header --}}
                <div class="text-center mb-4 2xl:mb-7">
                    <div class="mx-auto mb-2 2xl:mb-3 relative w-[56px] h-[60px] 2xl:w-[76px] 2xl:h-[82px] bg-gradient-to-b from-[#f01679] to-[#ad0062] text-white flex items-center justify-center"
                         style="clip-path:polygon(50% 0,92% 17%,86% 72%,50% 100%,14% 72%,8% 17%);">
                        <i class="fas fa-crown text-2xl 2xl:text-3xl"></i>
                    </div>
                    <h2 class="text-2xl xl:text-[28px] 2xl:text-[34px] leading-tight font-extrabold text-[#111326]">Software Owner</h2>
                    <p class="mt-0.5 2xl:mt-1 text-sm xl:text-base 2xl:text-xl text-slate-500 font-medium">SaaS Admin Console</p>
                </div>

                {{-- Flash messages --}}
                @if(session('error'))
                    <div role="alert" class="mb-3 2xl:mb-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs 2xl:text-sm text-rose-700">
                        <i class="fas fa-circle-exclamation mr-2"></i>{{ session('error') }}
                    </div>
                @endif
                @if(session('success'))
                    <div role="status" class="mb-3 2xl:mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs 2xl:text-sm text-emerald-700">
                        <i class="fas fa-circle-check mr-2"></i>{{ session('success') }}
                    </div>
                @endif
                @if(session('status'))
                    <div role="status" class="mb-3 2xl:mb-4 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs 2xl:text-sm text-slate-700">
                        <i class="fas fa-circle-info mr-2"></i>{{ session('status') }}
                    </div>
                @endif

                <form action="{{ route('owner.login.submit') }}" method="POST"
                      class="space-y-3 2xl:space-y-5" x-data="{ submitting:false }" @submit="submitting=true">
                    @csrf

                    <div>
                        <label for="email" class="block text-xs xl:text-sm 2xl:text-base font-extrabold text-slate-900 mb-1 2xl:mb-2">Email</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 2xl:pl-4 text-slate-500 pointer-events-none">
                                <i class="far fa-envelope text-base 2xl:text-lg"></i>
                            </span>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                                   autocomplete="email" placeholder="Enter your email"
                                   class="w-full h-11 xl:h-12 2xl:h-14 pl-10 2xl:pl-12 pr-4 rounded-xl border @error('email') border-rose-400 bg-rose-50/30 @else border-slate-300 bg-white @enderror text-sm 2xl:text-base text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-pink-500 focus:ring-4 focus:ring-pink-500/10 transition">
                        </div>
                        @error('email')
                            <p class="mt-1 text-xs font-semibold text-rose-600"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="{ showPass:false }">
                        <label for="password" class="block text-xs xl:text-sm 2xl:text-base font-extrabold text-slate-900 mb-1 2xl:mb-2">Password</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 2xl:pl-4 text-slate-500 pointer-events-none">
                                <i class="fas fa-lock text-base 2xl:text-lg"></i>
                            </span>
                            <input :type="showPass ? 'text' : 'password'" id="password" name="password" required
                                   autocomplete="current-password" placeholder="Enter your password"
                                   class="w-full h-11 xl:h-12 2xl:h-14 pl-10 2xl:pl-12 pr-11 2xl:pr-12 rounded-xl border @error('password') border-rose-400 bg-rose-50/30 @else border-slate-300 bg-white @enderror text-sm 2xl:text-base text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-pink-500 focus:ring-4 focus:ring-pink-500/10 transition">
                            <button type="button" @click="showPass=!showPass"
                                    :aria-label="showPass ? 'Hide password' : 'Show password'"
                                    :aria-pressed="showPass.toString()"
                                    class="absolute inset-y-0 right-0 px-3.5 2xl:px-4 text-slate-500 hover:text-pink-600">
                                <i class="fas text-base 2xl:text-lg" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1 text-xs font-semibold text-rose-600"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center min-h-6 2xl:min-h-7">
                        <label for="remember" class="inline-flex items-center gap-2 2xl:gap-2.5 cursor-pointer text-xs xl:text-sm 2xl:text-base font-semibold text-slate-800">
                            <input type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}
                                   class="w-4 h-4 2xl:w-5 2xl:h-5 rounded border-slate-300 accent-pink-600 focus:ring-pink-500">
                            <span>Remember me</span>
                        </label>
                    </div>

                    <button type="submit" :disabled="submitting"
                            class="owner-login-submit w-full h-[46px] xl:h-[50px] 2xl:h-[58px] rounded-xl text-white text-sm xl:text-base 2xl:text-lg font-extrabold flex items-center justify-center gap-2.5 2xl:gap-3 transition disabled:opacity-70 disabled:cursor-not-allowed">
                        <template x-if="!submitting">
                            <span class="inline-flex items-center gap-2.5 2xl:gap-3"><i class="fas fa-right-to-bracket text-base 2xl:text-xl"></i>Login to Admin Console</span>
                        </template>
                        <template x-if="submitting">
                            <span class="inline-flex items-center gap-2.5 2xl:gap-3"><i class="fas fa-circle-notch fa-spin"></i>Signing in...</span>
                        </template>
                    </button>
                </form>

                {{-- OR divider --}}
                <div class="flex items-center gap-3 my-3.5 2xl:my-6" aria-hidden="true">
                    <div class="h-px flex-1 bg-slate-200"></div>
                    <span class="w-7 h-7 2xl:w-9 2xl:h-9 rounded-full border border-slate-200 bg-white flex items-center justify-center text-xs 2xl:text-sm font-bold text-slate-500">or</span>
                    <div class="h-px flex-1 bg-slate-200"></div>
                </div>

                {{-- Feature cards --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 2xl:gap-2.5 text-center">
                    <div class="rounded-xl border border-slate-100 bg-white shadow-sm px-2 py-2 2xl:py-3">
                        <div class="w-7 h-7 2xl:w-9 2xl:h-9 mx-auto mb-1 2xl:mb-2 rounded-full bg-pink-50 text-pink-600 flex items-center justify-center text-xs 2xl:text-sm"><i class="fas fa-users"></i></div>
                        <span class="block text-[10px] 2xl:text-[11px] font-bold text-slate-700 leading-tight">Manage Tenants</span>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-white shadow-sm px-2 py-2 2xl:py-3">
                        <div class="w-7 h-7 2xl:w-9 2xl:h-9 mx-auto mb-1 2xl:mb-2 rounded-full bg-fuchsia-50 text-fuchsia-600 flex items-center justify-center text-xs 2xl:text-sm"><i class="fas fa-layer-group"></i></div>
                        <span class="block text-[10px] 2xl:text-[11px] font-bold text-slate-700 leading-tight">Subscriptions</span>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-white shadow-sm px-2 py-2 2xl:py-3">
                        <div class="w-7 h-7 2xl:w-9 2xl:h-9 mx-auto mb-1 2xl:mb-2 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs 2xl:text-sm"><i class="fas fa-gear"></i></div>
                        <span class="block text-[10px] 2xl:text-[11px] font-bold text-slate-700 leading-tight">System Settings</span>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-white shadow-sm px-2 py-2 2xl:py-3">
                        <div class="w-7 h-7 2xl:w-9 2xl:h-9 mx-auto mb-1 2xl:mb-2 rounded-full bg-orange-50 text-orange-500 flex items-center justify-center text-xs 2xl:text-sm"><i class="fas fa-chart-column"></i></div>
                        <span class="block text-[10px] 2xl:text-[11px] font-bold text-slate-700 leading-tight">Reports</span>
                    </div>
                </div>
            </section>

            <div class="mt-3 2xl:mt-4 text-center">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-xs 2xl:text-sm font-semibold text-slate-500 hover:text-pink-700 transition">
                    <i class="fas fa-arrow-left text-[11px] 2xl:text-xs"></i>Back to Main Website
                </a>
            </div>
        </div>
    </main>
</div>
@endsection
