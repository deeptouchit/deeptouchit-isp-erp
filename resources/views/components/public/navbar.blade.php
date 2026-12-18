@php
    $brandName = trim((string) ($globalSettings['app_name'] ?? 'SomitySoft')) ?: 'SomitySoft';
    $shortName = trim((string) ($globalSettings['app_short_name'] ?? 'ISP Management Software')) ?: 'ISP Management Software';
    $isHome = request()->is('/');
    $isFeatures = request()->routeIs('public.features');
    $isPlans = request()->routeIs('plans.*');
    $isSolutions = request()->routeIs('public.solutions');
    $isAbout = request()->routeIs('public.about');
    $isContact = request()->routeIs('public.contact');
@endphp

<header class="sticky top-0 z-50 bg-white/95 backdrop-blur-xs border-b border-slate-200" x-data="{ mobileMenu: false }">
    <div class="public-container h-12 lg:h-[52px] flex items-center justify-between gap-4">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5 shrink-0">
            @if(!empty($globalSettings['app_logo']))
                <img src="{{ $globalSettings['app_logo'] }}" alt="{{ $brandName }}" class="h-7 lg:h-8 max-w-[170px] object-contain">
            @else
                <span class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center text-xs font-bold">
                    <i class="fas fa-network-wired" aria-hidden="true"></i>
                </span>
                <span class="text-sm font-bold text-slate-900 tracking-tight">{{ $brandName }}</span>
            @endif
        </a>

        <nav class="hidden lg:flex items-center gap-7 text-[13px] font-medium text-slate-600" aria-label="Primary navigation">
            <a href="{{ url('/') }}" class="{{ $isHome ? 'text-blue-600 font-semibold border-b-2 border-blue-600 pb-0.5' : 'hover:text-slate-900 transition' }}">Home</a>
            <a href="{{ route('public.features') }}" class="{{ $isFeatures ? 'text-blue-600 font-semibold border-b-2 border-blue-600 pb-0.5' : 'hover:text-slate-900 transition' }}">Features</a>
            <a href="{{ route('plans.index') }}" class="{{ $isPlans ? 'text-blue-600 font-semibold border-b-2 border-blue-600 pb-0.5' : 'hover:text-slate-900 transition' }}">Plans</a>
            <a href="{{ route('public.solutions') }}" class="{{ $isSolutions ? 'text-blue-600 font-semibold border-b-2 border-blue-600 pb-0.5' : 'hover:text-slate-900 transition' }}">Solutions</a>
            <a href="{{ route('public.about') }}" class="{{ $isAbout ? 'text-blue-600 font-semibold border-b-2 border-blue-600 pb-0.5' : 'hover:text-slate-900 transition' }}">About Us</a>
            <a href="{{ route('public.contact') }}" class="{{ $isContact ? 'text-blue-600 font-semibold border-b-2 border-blue-600 pb-0.5' : 'hover:text-slate-900 transition' }}">Contact</a>
        </nav>

        <div class="hidden lg:flex items-center">
            <a href="{{ route('plans.index') }}" class="public-btn-primary !h-8 !px-3 !text-xs !rounded-md">
                Start Free Trial
            </a>
        </div>

        <button type="button" @click="mobileMenu = !mobileMenu" class="lg:hidden w-10 h-10 -mr-2 flex items-center justify-center rounded-lg text-slate-700 hover:bg-slate-100" aria-label="Toggle Menu" :aria-expanded="mobileMenu.toString()">
            <i class="fas text-base" :class="mobileMenu ? 'fa-times' : 'fa-bars'" aria-hidden="true"></i>
        </button>
    </div>

    <div x-show="mobileMenu" x-cloak x-transition class="lg:hidden border-t border-slate-200 bg-white">
        <div class="public-container py-3 space-y-1">
            <a href="{{ url('/') }}" @click="mobileMenu = false" class="block py-2 text-sm {{ $isHome ? 'text-blue-600 font-semibold' : 'text-slate-700 font-medium' }}">Home</a>
            <a href="{{ route('public.features') }}" @click="mobileMenu = false" class="block py-2 text-sm {{ $isFeatures ? 'text-blue-600 font-semibold' : 'text-slate-700 font-medium' }}">Features</a>
            <a href="{{ route('plans.index') }}" @click="mobileMenu = false" class="block py-2 text-sm {{ $isPlans ? 'text-blue-600 font-semibold' : 'text-slate-700 font-medium' }}">Plans</a>
            <a href="{{ route('public.solutions') }}" @click="mobileMenu = false" class="block py-2 text-sm {{ $isSolutions ? 'text-blue-600 font-semibold' : 'text-slate-700 font-medium' }}">Solutions</a>
            <a href="{{ route('public.about') }}" @click="mobileMenu = false" class="block py-2 text-sm {{ $isAbout ? 'text-blue-600 font-semibold' : 'text-slate-700 font-medium' }}">About Us</a>
            <a href="{{ route('public.contact') }}" @click="mobileMenu = false" class="block py-2 text-sm {{ $isContact ? 'text-blue-600 font-semibold' : 'text-slate-700 font-medium' }}">Contact</a>
            <div class="pt-2.5 mt-2 border-t border-slate-100">
                <a href="{{ route('plans.index') }}" @click="mobileMenu = false" class="public-btn-primary w-full h-10 text-sm">Start Free Trial</a>
            </div>
        </div>
    </div>
</header>
