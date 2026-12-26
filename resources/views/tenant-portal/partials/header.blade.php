{{-- Top Navigation Bar --}}
<header class="pp-header sticky top-0 z-30 bg-white border-b border-slate-200/80 shadow-sm">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 h-[64px] sm:h-[70px] flex items-center justify-between gap-3">
        {{-- Brand Logo (Dynamic) --}}
        <a href="{{ $homeUrl }}" class="flex items-center min-w-0 shrink-0">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-10 sm:h-11 w-auto max-w-[180px] object-contain flex-shrink-0">
            @else
                <span class="text-sm sm:text-base font-extrabold text-[#0b3b78] leading-tight truncate">{{ $brandName }}</span>
            @endif
        </a>

        {{-- Desktop Navigation (Pill Container) --}}
        <nav class="hidden lg:flex items-center bg-[#f1f5f9] border border-slate-200/80 rounded-full p-1 shadow-inner text-[13px] font-bold text-slate-700" aria-label="{{ __('Main Navigation') }}">
            <a href="{{ $homeUrl }}" class="px-4 py-1.5 rounded-full bg-white text-slate-900 shadow-sm whitespace-nowrap transition">
                {{ __('হোমপেজ') }}
            </a>
            <button type="button" data-open-modal="packages-modal" class="px-3.5 py-1.5 rounded-full hover:text-slate-900 hover:bg-white/60 whitespace-nowrap transition cursor-pointer">
                {{ __('হোম ইন্টারনেট') }}
            </button>
            <button type="button" data-open-modal="contact-modal" class="px-3.5 py-1.5 rounded-full hover:text-slate-900 hover:bg-white/60 whitespace-nowrap transition cursor-pointer">
                {{ __('কর্পোরেট') }}
            </button>
            <button type="button" data-open-modal="contact-modal" class="px-3.5 py-1.5 rounded-full hover:text-slate-900 hover:bg-white/60 whitespace-nowrap transition cursor-pointer">
                {{ __('কভারেজ') }}
            </button>
            <a href="#bill-pay-section" class="px-3.5 py-1.5 rounded-full hover:text-slate-900 hover:bg-white/60 whitespace-nowrap transition">
                {{ __('বিল পেমেন্ট') }}
            </a>
            <button type="button" data-open-modal="contact-modal" class="px-3.5 py-1.5 rounded-full hover:text-slate-900 hover:bg-white/60 whitespace-nowrap transition cursor-pointer">
                {{ __('ক্যারিয়ার') }}
            </button>
            <button type="button" data-open-modal="contact-modal" class="px-3.5 py-1.5 rounded-full hover:text-slate-900 hover:bg-white/60 whitespace-nowrap transition cursor-pointer">
                {{ __('নতুন সংযোগ') }}
            </button>
        </nav>

        {{-- Right Actions + Mobile Menu Toggle --}}
        <div class="flex items-center gap-2.5 flex-shrink-0">
            {{-- Language Switcher Pill --}}
            <div class="hidden sm:inline-flex items-center bg-[#f1f5f9] border border-slate-200/80 rounded-full p-1 text-xs font-bold">
                <a href="?lang=en" class="px-3 py-1 rounded-full text-slate-700 hover:text-slate-900 transition">EN</a>
                <a href="?lang=bn" class="px-3.5 py-1 rounded-full bg-[#fdbc23] text-slate-900 shadow-sm transition">বাংলা</a>
            </div>

            {{-- Self Care Button --}}
            <a href="{{ $loginUrl }}" class="hidden lg:inline-flex items-center justify-center px-4 py-2 rounded-xl border border-[#fdbc23] bg-white hover:bg-amber-50 text-slate-900 text-[13px] font-bold whitespace-nowrap transition">
                {{ __('সেলফ কেয়ার') }}
            </a>

            {{-- Offers Button --}}
            <button type="button" data-open-modal="packages-modal" class="hidden lg:inline-flex relative items-center justify-center px-4 py-2 rounded-xl bg-[#fdbc23] hover:bg-[#f5b012] text-slate-900 text-[13px] font-bold whitespace-nowrap shadow-[0_4px_14px_rgba(253,188,35,0.45)] transition cursor-pointer">
                <span class="absolute -top-0.5 -left-0.5 w-3.5 h-3.5 border-t-[3px] border-l-[3px] border-rose-500 rounded-tl-xl pointer-events-none"></span>
                {{ __('অফারসমূহ') }}
            </button>

            <button id="mobile-menu-btn" type="button" aria-expanded="false" aria-controls="mobile-nav-drawer" aria-label="{{ __('Menu') }}" class="lg:hidden p-2 rounded-md text-slate-800 hover:bg-slate-100">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>

    {{-- Mobile Navigation Drawer --}}
    <div id="mobile-nav-drawer" class="hidden lg:hidden border-t border-slate-100 bg-white px-4 py-3 space-y-1.5 text-sm font-semibold text-slate-700">
        <a href="{{ $homeUrl }}" class="block py-1.5 text-slate-900 font-bold">{{ __('হোমপেজ') }}</a>
        <button type="button" data-open-modal="packages-modal" class="block w-full text-left py-1.5">{{ __('হোম ইন্টারনেট') }}</button>
        <button type="button" data-open-modal="contact-modal" class="block w-full text-left py-1.5">{{ __('কর্পোরেট') }}</button>
        <button type="button" data-open-modal="contact-modal" class="block w-full text-left py-1.5">{{ __('কভারেজ') }}</button>
        <a href="#bill-pay-section" class="block py-1.5 text-[#084ca1]">{{ __('বিল পেমেন্ট') }}</a>
        <button type="button" data-open-modal="contact-modal" class="block w-full text-left py-1.5">{{ __('ক্যারিয়ার') }}</button>
        <button type="button" data-open-modal="contact-modal" class="block w-full text-left py-1.5">{{ __('নতুন সংযোগ') }}</button>
        <div class="pt-2 flex flex-wrap items-center gap-2">
            <a href="{{ $loginUrl }}" class="inline-flex px-4 py-2 rounded-xl border border-[#fdbc23] bg-white text-slate-900 text-xs font-bold">{{ __('সেলফ কেয়ার') }}</a>
            <button type="button" data-open-modal="packages-modal" class="inline-flex px-4 py-2 rounded-xl bg-[#fdbc23] text-slate-900 text-xs font-bold">{{ __('অফারসমূহ') }}</button>
        </div>
    </div>
</header>
