{{-- Top Navigation Bar --}}
<header class="pp-header sticky top-0 z-30 bg-white border-b border-slate-200 shadow-sm">
    <div class="max-w-6xl mx-auto px-3 sm:px-6 h-[60px] sm:h-16 flex items-center justify-between gap-3">
        {{-- Brand Logo (Dynamic) --}}
        <a href="{{ $homeUrl }}" class="flex items-center min-w-0">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-10 sm:h-11 w-auto max-w-[180px] object-contain flex-shrink-0">
            @else
                <span class="text-sm sm:text-base font-extrabold text-[#0b3b78] leading-tight truncate">{{ $brandName }}</span>
            @endif
        </a>

        {{-- Desktop Navigation --}}
        <nav class="hidden lg:flex items-center gap-1.5 text-sm font-semibold text-slate-700" aria-label="{{ __('Main Navigation') }}">
            <a href="{{ $homeUrl }}" class="px-3 py-1.5 rounded-full hover:bg-slate-100 flex items-center gap-1.5 transition">
                <svg class="w-4 h-4 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
                <span>{{ __('হোম') }}</span>
            </a>
            <button type="button" data-open-modal="packages-modal" class="px-3 py-1.5 rounded-full hover:bg-slate-100 flex items-center gap-1.5 transition cursor-pointer">
                <svg class="w-4 h-4 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/></svg>
                <span>{{ __('প্যাকেজ') }}</span>
            </button>
            <a href="#bill-pay-section" class="px-4 py-1.5 rounded-full bg-gradient-to-r from-[#0d6efd] to-[#084ca1] text-white shadow-sm flex items-center gap-1.5">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>
                <span>{{ __('বিল পরিশোধ') }}</span>
            </a>
            <button type="button" data-open-modal="contact-modal" class="px-3 py-1.5 rounded-full hover:bg-slate-100 flex items-center gap-1.5 transition cursor-pointer">
                <svg class="w-4 h-4 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
                <span>{{ __('সাপোর্ট') }}</span>
            </button>
            <button type="button" data-open-modal="contact-modal" class="px-3 py-1.5 rounded-full hover:bg-slate-100 flex items-center gap-1.5 transition cursor-pointer">
                <svg class="w-4 h-4 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                <span>{{ __('যোগাযোগ') }}</span>
            </button>
        </nav>

        {{-- Right Action + Mobile Menu Toggle --}}
        <div class="flex items-center gap-2 flex-shrink-0">
            <a href="{{ $loginUrl }}" class="hidden lg:flex px-4 py-2 rounded-full bg-gradient-to-r from-[#0b58b3] to-[#063b87] hover:opacity-95 text-white text-sm font-semibold shadow-sm items-center gap-1.5 whitespace-nowrap">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20a8 8 0 0 1 16 0"/></svg>
                <span>{{ __('গ্রাহক পোর্টাল') }}</span>
            </a>
            <button id="mobile-menu-btn" type="button" aria-expanded="false" aria-controls="mobile-nav-drawer" aria-label="{{ __('Menu') }}" class="lg:hidden p-2 rounded-md text-slate-800 hover:bg-slate-100">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>

    {{-- Mobile Navigation Drawer --}}
    <div id="mobile-nav-drawer" class="hidden lg:hidden border-t border-slate-100 bg-white px-4 py-3 space-y-1.5 text-sm font-semibold text-slate-700">
        <a href="{{ $homeUrl }}" class="block py-1.5">{{ __('হোম') }}</a>
        <button type="button" data-open-modal="packages-modal" class="block w-full text-left py-1.5">{{ __('প্যাকেজ') }}</button>
        <a href="#bill-pay-section" class="block py-1.5 text-[#084ca1]">{{ __('বিল পরিশোধ') }}</a>
        <button type="button" data-open-modal="contact-modal" class="block w-full text-left py-1.5">{{ __('সাপোর্ট / যোগাযোগ') }}</button>
        <a href="{{ $loginUrl }}" class="inline-flex mt-1 px-4 py-2 rounded-md bg-[#084ca1] text-white text-xs font-bold">{{ __('গ্রাহক পোর্টাল') }}</a>
    </div>
</header>
