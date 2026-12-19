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

        <nav class="hidden lg:flex items-center gap-2 text-[13px] font-medium" aria-label="Primary navigation">
            @foreach([
                ['url' => url('/'), 'active' => $isHome, 'icon' => 'fa-house', 'label' => 'Home'],
                ['url' => route('public.features'), 'active' => $isFeatures, 'icon' => 'fa-layer-group', 'label' => 'Features'],
                ['url' => route('plans.index'), 'active' => $isPlans, 'icon' => 'fa-tag', 'label' => 'Plans'],
                ['url' => route('public.solutions'), 'active' => $isSolutions, 'icon' => 'fa-table-cells-large', 'label' => 'Solutions'],
                ['url' => route('public.about'), 'active' => $isAbout, 'icon' => 'fa-users', 'label' => 'About Us'],
                ['url' => route('public.contact'), 'active' => $isContact, 'icon' => 'fa-envelope', 'label' => 'Contact'],
            ] as $nav)
                <a href="{{ $nav['url'] }}" class="relative inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border transition-colors {{ $nav['active'] ? 'bg-pink-50 text-rose-600 border-pink-200/80 font-semibold' : 'bg-white hover:bg-slate-50 text-slate-800 border-slate-100' }}">
                    <i class="fas {{ $nav['icon'] }} text-[11px] {{ $nav['active'] ? 'text-rose-600' : 'text-slate-600' }}" aria-hidden="true"></i>
                    <span>{{ $nav['label'] }}</span>
                    @if($nav['active'])
                        <span class="absolute -bottom-px inset-x-3 h-0.5 rounded-full bg-rose-600" aria-hidden="true"></span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="hidden lg:flex items-center">
            <a href="{{ route('plans.index') }}" class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full bg-gradient-to-r from-rose-600 to-pink-500 hover:from-rose-700 hover:to-pink-600 text-white text-xs font-semibold shadow-sm transition-all">
                <i class="fas fa-rocket text-[11px]" aria-hidden="true"></i>
                <span>Start Free Trial</span>
                <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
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
