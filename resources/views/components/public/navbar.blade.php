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

<header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/80" x-data="{ mobileMenu: false }">
    <div class="public-container h-16 sm:h-[72px] flex items-center justify-between gap-4">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5 shrink-0">
            @if(!empty($globalSettings['app_logo']))
                <img src="{{ $globalSettings['app_logo'] }}" alt="{{ $brandName }}" class="h-9 sm:h-10 max-w-[170px] object-contain">
            @else
                <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-600 to-cyan-500 text-white flex items-center justify-center font-black text-base shadow-sm">
                    <i class="fas fa-network-wired" aria-hidden="true"></i>
                </span>
                <span class="leading-tight">
                    <span class="block text-sm sm:text-base font-extrabold text-slate-900">{{ $brandName }}</span>
                    <span class="block text-[10px] font-semibold text-blue-600">{{ $shortName }}</span>
                </span>
            @endif
        </a>

        <nav class="hidden lg:flex items-center gap-6 text-sm font-semibold text-slate-600" aria-label="Primary navigation">
            <a href="{{ url('/') }}" class="{{ $isHome ? 'text-blue-600 border-b-2 border-blue-600 pb-0.5' : 'hover:text-blue-600 transition' }}">Home</a>
            <a href="{{ route('public.features') }}" class="{{ $isFeatures ? 'text-blue-600 border-b-2 border-blue-600 pb-0.5' : 'hover:text-blue-600 transition' }}">Features</a>
            <a href="{{ route('plans.index') }}" class="{{ $isPlans ? 'text-blue-600 border-b-2 border-blue-600 pb-0.5' : 'hover:text-blue-600 transition' }}">Plans</a>
            <a href="{{ route('public.solutions') }}" class="{{ $isSolutions ? 'text-blue-600 border-b-2 border-blue-600 pb-0.5' : 'hover:text-blue-600 transition' }}">Solutions</a>
            <a href="{{ route('public.about') }}" class="{{ $isAbout ? 'text-blue-600 border-b-2 border-blue-600 pb-0.5' : 'hover:text-blue-600 transition' }}">About Us</a>
            <a href="{{ route('public.contact') }}" class="{{ $isContact ? 'text-blue-600 border-b-2 border-blue-600 pb-0.5' : 'hover:text-blue-600 transition' }}">Contact</a>
        </nav>

        <div class="hidden lg:flex items-center">
            <a href="{{ route('plans.index') }}" class="public-btn-primary px-4 py-2 text-xs sm:text-sm shadow-sm">
                <span>Start Free Trial</span>
                <i class="fas fa-arrow-right text-[11px]" aria-hidden="true"></i>
            </a>
        </div>

        <button type="button" @click="mobileMenu = !mobileMenu" class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50" aria-label="Toggle Menu" :aria-expanded="mobileMenu.toString()">
            <i class="fas" :class="mobileMenu ? 'fa-times' : 'fa-bars'" aria-hidden="true"></i>
        </button>
    </div>

    <div x-show="mobileMenu" x-cloak x-transition class="lg:hidden border-t border-slate-100 bg-white">
        <div class="public-container py-3 space-y-1.5">
            <a href="{{ url('/') }}" @click="mobileMenu = false" class="block py-1.5 text-sm font-semibold {{ $isHome ? 'text-blue-600' : 'text-slate-700' }}">Home</a>
            <a href="{{ route('public.features') }}" @click="mobileMenu = false" class="block py-1.5 text-sm font-semibold {{ $isFeatures ? 'text-blue-600' : 'text-slate-700' }}">Features</a>
            <a href="{{ route('plans.index') }}" @click="mobileMenu = false" class="block py-1.5 text-sm font-semibold {{ $isPlans ? 'text-blue-600' : 'text-slate-700' }}">Plans</a>
            <a href="{{ route('public.solutions') }}" @click="mobileMenu = false" class="block py-1.5 text-sm font-semibold {{ $isSolutions ? 'text-blue-600' : 'text-slate-700' }}">Solutions</a>
            <a href="{{ route('public.about') }}" @click="mobileMenu = false" class="block py-1.5 text-sm font-semibold {{ $isAbout ? 'text-blue-600' : 'text-slate-700' }}">About Us</a>
            <a href="{{ route('public.contact') }}" @click="mobileMenu = false" class="block py-1.5 text-sm font-semibold {{ $isContact ? 'text-blue-600' : 'text-slate-700' }}">Contact</a>
            <div class="pt-2">
                <a href="{{ route('plans.index') }}" @click="mobileMenu = false" class="public-btn-primary w-full py-2.5 text-xs">Start Free Trial</a>
            </div>
        </div>
    </div>
</header>
