@extends('layouts.base')

@section('title', ($globalSettings['login_screen_title'] ?? 'SaaS Admin Console') . ' | ' . ($globalSettings['app_name'] ?? 'SomitySoft SaaS'))

@push('styles')
<style>
    .owner-login-left-panel {
        background: linear-gradient(135deg, #4a044e 0%, #831843 38%, #be185d 75%, #9d174d 100%);
    }

    .owner-login-mobile-header {
        background: linear-gradient(135deg, #581c87 0%, #9d174d 55%, #be185d 100%);
    }

    .owner-login-right-bg {
        background:
            radial-gradient(circle at top right, rgba(236, 72, 153, 0.08), transparent 45%),
            radial-gradient(circle at bottom left, rgba(168, 85, 247, 0.06), transparent 45%),
            #fdf8fb;
    }

    .owner-login-glow-1 {
        background: radial-gradient(circle, rgba(244, 114, 182, 0.34) 0%, rgba(244, 114, 182, 0) 70%);
    }

    .owner-login-glow-2 {
        background: radial-gradient(circle, rgba(192, 132, 252, 0.28) 0%, rgba(192, 132, 252, 0) 70%);
    }

    .owner-login-console-glass {
        background: rgba(255, 255, 255, 0.11);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 24px 48px -12px rgba(45, 5, 36, 0.42);
    }

    .owner-login-bubble {
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.26);
        box-shadow: 0 12px 24px -8px rgba(45, 5, 36, 0.35);
    }

    .owner-login-submit-btn {
        background: linear-gradient(135deg, #a21caf 0%, #db2777 55%, #e11d48 100%);
        box-shadow: 0 10px 24px -6px rgba(190, 24, 93, 0.45);
    }

    .owner-login-submit-btn:hover:not(:disabled) {
        background: linear-gradient(135deg, #86198f 0%, #be185d 55%, #be123c 100%);
        box-shadow: 0 14px 28px -6px rgba(190, 24, 93, 0.55);
    }

    @keyframes ownerLoginFloat {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-5px); }
    }

    .owner-login-float-slow {
        animation: ownerLoginFloat 5.5s ease-in-out infinite;
    }

    .owner-login-float-delay {
        animation: ownerLoginFloat 6.2s ease-in-out 1.2s infinite;
    }

    @media (prefers-reduced-motion: reduce) {
        .owner-login-float-slow,
        .owner-login-float-delay {
            animation: none;
        }
    }
</style>
@endpush

@section('body')
<div class="min-h-screen w-full flex flex-col lg:flex-row overflow-x-hidden owner-login-right-bg text-slate-800 antialiased selection:bg-pink-600 selection:text-white">

    {{-- Mobile Compact Branded Header (< lg) --}}
    <div class="lg:hidden owner-login-mobile-header relative overflow-hidden px-5 pt-6 pb-8 text-white">
        <div class="absolute -top-12 -right-10 w-40 h-40 rounded-full owner-login-glow-1 pointer-events-none" aria-hidden="true"></div>
        <div class="relative z-10 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                @if(!empty($globalSettings['app_logo']))
                    <div class="bg-white/95 rounded-xl px-2.5 py-1.5 shadow-sm shrink-0">
                        <img src="{{ $globalSettings['app_logo'] }}" alt="{{ $globalSettings['app_name'] ?? 'SomitySoft' }}" class="h-7 max-w-[130px] object-contain">
                    </div>
                @else
                    <div class="w-10 h-10 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                        <i class="fas fa-crown text-amber-300 text-base" aria-hidden="true"></i>
                    </div>
                @endif
                <div class="min-w-0">
                    <p class="text-sm font-bold tracking-tight truncate">{{ $globalSettings['app_name'] ?? 'SomitySoft' }}</p>
                    <p class="text-[11px] text-pink-100/90 truncate">{{ $globalSettings['login_screen_title'] ?? 'SaaS Admin Console' }}</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-white/15 border border-white/25 text-white shrink-0">
                <i class="fas fa-shield-halved text-[10px] text-pink-200" aria-hidden="true"></i>
                Software Owner
            </span>
        </div>
    </div>

    {{-- Desktop / Tablet Left Visual Panel (55-58% on xl) --}}
    <aside class="hidden lg:flex lg:w-[50%] xl:w-[57%] relative overflow-hidden owner-login-left-panel flex-col justify-between p-8 xl:p-12 text-white">
        {{-- Abstract Decorative Glows & Curved Waves --}}
        <div class="absolute -top-24 -left-20 w-96 h-96 rounded-full owner-login-glow-1 pointer-events-none" aria-hidden="true"></div>
        <div class="absolute top-1/3 -right-24 w-[420px] h-[420px] rounded-full owner-login-glow-2 pointer-events-none" aria-hidden="true"></div>
        <svg class="absolute bottom-0 left-0 w-full h-44 text-white/[0.06] pointer-events-none" viewBox="0 0 1440 320" preserveAspectRatio="none" aria-hidden="true">
            <path fill="currentColor" d="M0,192L60,181.3C120,171,240,149,360,160C480,171,600,213,720,218.7C840,224,960,192,1080,165.3C1200,139,1320,117,1380,106.7L1440,96L1440,320L1380,320C1320,320,1200,320,1080,320C960,320,840,320,720,320C600,320,480,320,360,320C240,320,120,320,60,320L0,320Z"></path>
        </svg>

        {{-- Top-Left Dynamic Branding --}}
        <div class="relative z-10 flex items-center gap-3.5">
            @if(!empty($globalSettings['app_logo']))
                <div class="bg-white/95 rounded-xl px-3.5 py-2 shadow-sm">
                    <img src="{{ $globalSettings['app_logo'] }}" alt="{{ $globalSettings['app_name'] ?? 'SomitySoft' }}" class="h-8 max-w-[170px] object-contain">
                </div>
            @else
                <div class="w-11 h-11 rounded-xl bg-white/15 border border-white/25 flex items-center justify-center shadow-sm">
                    <i class="fas fa-crown text-amber-300 text-lg" aria-hidden="true"></i>
                </div>
            @endif
            <div>
                <p class="text-base font-bold tracking-tight text-white leading-tight">{{ $globalSettings['app_name'] ?? 'SomitySoft' }}</p>
                <p class="text-[11px] font-medium text-pink-100/80">ISP SaaS Platform</p>
            </div>
        </div>

        {{-- Hero Copy --}}
        <div class="relative z-10 my-6 xl:my-8 max-w-xl">
            <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs font-semibold bg-white/15 border border-white/25 text-pink-50 backdrop-blur-xs mb-4">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-300"></span>
                Software Owner
            </span>

            <h1 class="text-3xl xl:text-4xl font-extrabold tracking-tight text-white leading-tight">
                {{ $globalSettings['login_screen_title'] ?? 'SaaS Admin Console' }}
            </h1>

            <p class="mt-3 text-sm xl:text-[15px] text-pink-100/90 leading-relaxed max-w-lg">
                {{ $globalSettings['app_tagline'] ?? 'Manage your ISP SaaS platform, tenants, customers, subscriptions and system configuration from a single console.' }}
            </p>
        </div>

        {{-- SaaS / ISP Management Visual Composition --}}
        <div class="relative z-10 pt-2 pb-1" aria-hidden="true">
            <div class="relative max-w-lg mx-auto lg:mx-0">
                {{-- Subtle Server / Cloud Backdrop Nodes --}}
                <div class="hidden xl:flex items-center gap-2 absolute -top-5 right-10 px-3 py-1.5 rounded-full owner-login-bubble text-[11px] font-semibold text-white/95 owner-login-float-delay">
                    <i class="fas fa-cloud text-pink-200" aria-hidden="true"></i>
                    <span>Multi-Tenant Cloud</span>
                </div>

                {{-- Floating Icon Bubbles --}}
                <div class="hidden sm:flex items-center gap-2 absolute -left-3 top-10 px-3 py-2 rounded-xl owner-login-bubble text-xs font-semibold text-white owner-login-float-slow z-20">
                    <span class="w-7 h-7 rounded-lg bg-pink-500/40 flex items-center justify-center">
                        <i class="fas fa-users text-[11px]" aria-hidden="true"></i>
                    </span>
                    <span class="text-[11px]">Tenants</span>
                </div>

                <div class="hidden sm:flex items-center gap-2 absolute -right-2 bottom-10 px-3 py-2 rounded-xl owner-login-bubble text-xs font-semibold text-white owner-login-float-delay z-20">
                    <span class="w-7 h-7 rounded-lg bg-purple-500/40 flex items-center justify-center">
                        <i class="fas fa-chart-line text-[11px]" aria-hidden="true"></i>
                    </span>
                    <span class="text-[11px]">Analytics</span>
                </div>

                {{-- Central Dashboard / Laptop Mockup Card --}}
                <div class="owner-login-console-glass rounded-2xl p-4 xl:p-5 mx-3 sm:mx-6">
                    {{-- Window Top Chrome --}}
                    <div class="flex items-center justify-between pb-3 mb-3.5 border-b border-white/15">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-300/80"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-300/80"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-300/80"></span>
                        </div>
                        <div class="flex items-center gap-1.5 text-[10px] font-medium text-pink-100/85">
                            <i class="fas fa-server text-[10px]" aria-hidden="true"></i>
                            <span>Control Plane</span>
                        </div>
                    </div>

                    {{-- Mini Dashboard Tiles --}}
                    <div class="grid grid-cols-3 gap-2.5 mb-3.5">
                        <div class="rounded-xl bg-white/10 border border-white/15 p-2.5">
                            <div class="flex items-center justify-between text-pink-200 mb-1">
                                <i class="fas fa-building text-xs" aria-hidden="true"></i>
                                <span class="text-[9px] font-semibold text-emerald-200">Active</span>
                            </div>
                            <div class="h-2 w-12 rounded-full bg-white/40 mb-1.5"></div>
                            <div class="h-1.5 w-8 rounded-full bg-white/20"></div>
                        </div>
                        <div class="rounded-xl bg-white/10 border border-white/15 p-2.5">
                            <div class="flex items-center justify-between text-pink-200 mb-1">
                                <i class="fas fa-layer-group text-xs" aria-hidden="true"></i>
                                <span class="text-[9px] font-semibold text-pink-100">Plans</span>
                            </div>
                            <div class="h-2 w-14 rounded-full bg-white/40 mb-1.5"></div>
                            <div class="h-1.5 w-9 rounded-full bg-white/20"></div>
                        </div>
                        <div class="rounded-xl bg-white/10 border border-white/15 p-2.5">
                            <div class="flex items-center justify-between text-pink-200 mb-1">
                                <i class="fas fa-gear text-xs" aria-hidden="true"></i>
                                <span class="text-[9px] font-semibold text-purple-100">System</span>
                            </div>
                            <div class="h-2 w-10 rounded-full bg-white/40 mb-1.5"></div>
                            <div class="h-1.5 w-7 rounded-full bg-white/20"></div>
                        </div>
                    </div>

                    {{-- Bottom Status / Activity Bar --}}
                    <div class="rounded-xl bg-white/[0.08] border border-white/15 p-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-pink-400/40 to-purple-400/40 border border-white/20 flex items-center justify-center shrink-0">
                                <i class="fas fa-shield-halved text-xs text-white" aria-hidden="true"></i>
                            </div>
                            <div class="space-y-1.5 min-w-0">
                                <div class="h-2 w-28 rounded-full bg-white/45"></div>
                                <div class="h-1.5 w-20 rounded-full bg-white/25"></div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-400/20 border border-emerald-300/30 text-[10px] font-semibold text-emerald-100 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-300"></span>
                            Online
                        </div>
                    </div>
                </div>

                {{-- Laptop Base Lip --}}
                <div class="h-2.5 mx-0 sm:mx-2 rounded-b-xl bg-white/20 border-x border-b border-white/20 backdrop-blur-xs"></div>
            </div>
        </div>
    </aside>

    {{-- Right Login Area (42-45% on xl) --}}
    <main class="flex-1 lg:w-[50%] xl:w-[43%] flex flex-col items-center justify-center px-4 py-6 sm:p-8 lg:p-10 -mt-4 lg:mt-0">
        <div class="w-full max-w-[460px]">

            {{-- Login Card --}}
            <div class="bg-white rounded-2xl border border-pink-100/90 shadow-[0_20px_50px_-12px_rgba(157,23,77,0.12)] p-5 sm:p-8">

                {{-- Card Header --}}
                <div class="text-center mb-6">
                    <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-br from-fuchsia-600 via-pink-600 to-rose-600 text-white shadow-lg shadow-pink-600/25 mb-3.5">
                        <i class="fas fa-user-shield text-xl" aria-hidden="true"></i>
                    </div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-pink-600">
                        Software Owner
                    </p>
                    <h2 class="mt-0.5 text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                        {{ $globalSettings['login_screen_title'] ?? 'SaaS Admin Console' }}
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Sign in to manage tenants, subscriptions &amp; system settings
                    </p>
                </div>

                {{-- Explicit Flash / Status Messages (Global toast is suppressed on login routes) --}}
                @if(session('error'))
                    <div role="alert" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700 flex items-start gap-2.5">
                        <i class="fas fa-circle-exclamation text-rose-500 mt-0.5 shrink-0" aria-hidden="true"></i>
                        <span class="font-medium leading-snug">{{ session('error') }}</span>
                    </div>
                @endif

                @if(session('success'))
                    <div role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-700 flex items-start gap-2.5">
                        <i class="fas fa-circle-check text-emerald-500 mt-0.5 shrink-0" aria-hidden="true"></i>
                        <span class="font-medium leading-snug">{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('status'))
                    <div role="status" class="mb-4 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-700 flex items-start gap-2.5">
                        <i class="fas fa-circle-info text-slate-500 mt-0.5 shrink-0" aria-hidden="true"></i>
                        <span class="font-medium leading-snug">{{ session('status') }}</span>
                    </div>
                @endif

                {{-- Login Form --}}
                <form action="{{ route('owner.login.submit') }}"
                      method="POST"
                      class="space-y-4"
                      x-data="{ submitting: false }"
                      @submit="submitting = true">
                    @csrf

                    {{-- Email Field --}}
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Email
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <i class="fas fa-envelope text-sm" aria-hidden="true"></i>
                            </span>
                            <input type="email"
                                   id="email"
                                   name="email"
                                   value="{{ old('email') }}"
                                   required
                                   autofocus
                                   autocomplete="email"
                                   placeholder="owner@somitysoft.com"
                                   class="w-full h-12 pl-10 pr-3.5 rounded-xl border @error('email') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/60 @enderror text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-pink-500 focus:ring-4 focus:ring-pink-500/15 transition">
                        </div>
                        @error('email')
                            <p class="mt-1.5 text-[11px] font-semibold text-rose-600 flex items-center gap-1">
                                <i class="fas fa-circle-exclamation text-[10px]" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- Password Field --}}
                    <div x-data="{ showPass: false }">
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Password
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <i class="fas fa-lock text-sm" aria-hidden="true"></i>
                            </span>
                            <input :type="showPass ? 'text' : 'password'"
                                   id="password"
                                   name="password"
                                   required
                                   autocomplete="current-password"
                                   placeholder="••••••••"
                                   class="w-full h-12 pl-10 pr-11 rounded-xl border @error('password') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/60 @enderror text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-pink-500 focus:ring-4 focus:ring-pink-500/15 transition">
                            <button type="button"
                                    @click="showPass = !showPass"
                                    :aria-label="showPass ? 'Hide password' : 'Show password'"
                                    :aria-pressed="showPass.toString()"
                                    class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 hover:text-pink-600 focus:outline-none focus:text-pink-600 transition cursor-pointer">
                                <i class="fas text-sm" :class="showPass ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-[11px] font-semibold text-rose-600 flex items-center gap-1">
                                <i class="fas fa-circle-exclamation text-[10px]" aria-hidden="true"></i>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- Remember Me Row (No fake Forgot Password link) --}}
                    <div class="flex items-center justify-between pt-0.5">
                        <label for="remember" class="inline-flex items-center gap-2 cursor-pointer select-none text-xs font-medium text-slate-600 hover:text-slate-800">
                            <input type="checkbox"
                                   id="remember"
                                   name="remember"
                                   {{ old('remember') ? 'checked' : '' }}
                                   class="w-4 h-4 rounded border-slate-300 text-pink-600 accent-pink-600 focus:ring-2 focus:ring-pink-500/30">
                            <span>Remember me</span>
                        </label>
                    </div>

                    {{-- Submit Button --}}
                    <button type="submit"
                            :disabled="submitting"
                            class="owner-login-submit-btn w-full h-[50px] px-4 rounded-xl text-white font-bold text-sm transition duration-200 flex items-center justify-center gap-2 focus:outline-none focus:ring-4 focus:ring-pink-500/30 disabled:opacity-75 disabled:cursor-not-allowed cursor-pointer">
                        <template x-if="!submitting">
                            <span class="inline-flex items-center gap-2">
                                <i class="fas fa-right-to-bracket text-sm" aria-hidden="true"></i>
                                <span>Login to Admin Console</span>
                            </span>
                        </template>
                        <template x-if="submitting">
                            <span class="inline-flex items-center gap-2">
                                <i class="fas fa-circle-notch fa-spin text-sm" aria-hidden="true"></i>
                                <span>Signing in...</span>
                            </span>
                        </template>
                    </button>
                </form>

                {{-- Informational Feature Row --}}
                <div class="mt-6 pt-5 border-t border-slate-100">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                        <div class="rounded-xl bg-slate-50/80 border border-slate-100 px-2 py-2">
                            <i class="fas fa-users text-pink-600 text-xs mb-1 block" aria-hidden="true"></i>
                            <span class="block text-[10px] font-semibold text-slate-600 leading-tight">Manage Tenants</span>
                        </div>
                        <div class="rounded-xl bg-slate-50/80 border border-slate-100 px-2 py-2">
                            <i class="fas fa-layer-group text-pink-600 text-xs mb-1 block" aria-hidden="true"></i>
                            <span class="block text-[10px] font-semibold text-slate-600 leading-tight">Subscriptions</span>
                        </div>
                        <div class="rounded-xl bg-slate-50/80 border border-slate-100 px-2 py-2">
                            <i class="fas fa-gear text-pink-600 text-xs mb-1 block" aria-hidden="true"></i>
                            <span class="block text-[10px] font-semibold text-slate-600 leading-tight">System Settings</span>
                        </div>
                        <div class="rounded-xl bg-slate-50/80 border border-slate-100 px-2 py-2">
                            <i class="fas fa-chart-line text-pink-600 text-xs mb-1 block" aria-hidden="true"></i>
                            <span class="block text-[10px] font-semibold text-slate-600 leading-tight">Reports</span>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Back to Main Website --}}
            <div class="mt-5 text-center">
                <a href="{{ url('/') }}"
                   class="inline-flex items-center justify-center gap-1.5 text-xs font-medium text-slate-500 hover:text-pink-700 transition">
                    <i class="fas fa-arrow-left text-[11px]" aria-hidden="true"></i>
                    <span>Back to Main Website</span>
                </a>
            </div>

        </div>
    </main>

</div>
@endsection
