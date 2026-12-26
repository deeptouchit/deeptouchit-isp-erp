{{-- Top Navigation Bar --}}
<header class="pp-header sticky top-0 z-30 bg-white border-b border-slate-200/80 shadow-sm">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 py-2.5 sm:py-3 flex items-center justify-between gap-2 sm:gap-3">
        {{-- Brand Logo (Dynamic) --}}
        <a href="{{ $homeUrl }}" class="flex items-center min-w-0 shrink-0">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-9 sm:h-11 w-auto max-w-[150px] sm:max-w-[180px] object-contain flex-shrink-0">
            @else
                <span class="text-sm sm:text-base font-extrabold text-[#0b3b78] leading-tight truncate">{{ $brandName }}</span>
            @endif
        </a>

        {{-- Desktop Navigation (Pill Container) --}}
        <nav class="hidden lg:flex items-center bg-[#f1f5f9] border border-slate-200/80 rounded-full p-1 shadow-inner text-xs xl:text-[13px] font-bold text-slate-700" aria-label="{{ __('Main Navigation') }}">
            <a href="{{ route('tenant.portal.home') }}" class="px-3 xl:px-4 py-1.5 rounded-full whitespace-nowrap transition {{ request()->routeIs('tenant.portal.home') ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900 hover:bg-white/60' }}">
                {{ __('হোম') }}
            </a>
            <a href="{{ route('tenant.portal.about') }}" class="px-2.5 xl:px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ request()->routeIs('tenant.portal.about') ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900 hover:bg-white/60' }}">
                {{ __('আমাদের সম্পর্কে') }}
            </a>
            <a href="{{ url('/payment/online') }}" class="px-2.5 xl:px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ request()->routeIs('public.payment.*') ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900 hover:bg-white/60' }}">
                {{ __('বিল পেমেন্ট') }}
            </a>
            <a href="{{ route('tenant.portal.packages') }}" class="px-2.5 xl:px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ request()->routeIs('tenant.portal.packages') ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900 hover:bg-white/60' }}">
                {{ __('প্যাকেজ') }}
            </a>
            <a href="{{ route('tenant.portal.services') }}" class="px-2.5 xl:px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ request()->routeIs('tenant.portal.services') ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900 hover:bg-white/60' }}">
                {{ __('সার্ভিস') }}
            </a>
            <a href="{{ route('tenant.portal.new-connection') }}" class="px-2.5 xl:px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ request()->routeIs('tenant.portal.new-connection') ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900 hover:bg-white/60' }}">
                {{ __('নতুন সংযোগ') }}
            </a>
            <a href="{{ route('tenant.portal.contact') }}" class="px-2.5 xl:px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ request()->routeIs('tenant.portal.contact') ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900 hover:bg-white/60' }}">
                {{ __('যোগাযোগ') }}
            </a>
        </nav>

        {{-- Right Actions + Mobile Menu Toggle --}}
        <div class="flex items-center gap-2 flex-shrink-0">
            {{-- Self Care Button --}}
            <a href="{{ $loginUrl }}" class="hidden sm:inline-flex items-center justify-center px-3.5 xl:px-4 py-1.5 sm:py-2 rounded-xl border border-[#fdbc23] bg-white hover:bg-amber-50 text-slate-900 text-xs xl:text-[13px] font-bold whitespace-nowrap transition">
                {{ __('সেলফ কেয়ার') }}
            </a>

            {{-- Offers Button (Visible on Mobile & Desktop) --}}
            <a href="{{ route('tenant.portal.packages') }}" class="inline-flex relative items-center justify-center px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl bg-[#fdbc23] hover:bg-[#f5b012] text-slate-900 text-xs xl:text-[13px] font-bold whitespace-nowrap shadow-[0_4px_14px_rgba(253,188,35,0.45)] transition">
                <span class="absolute -top-0.5 -left-0.5 w-3 h-3 border-t-[3px] border-l-[3px] border-rose-500 rounded-tl-xl pointer-events-none"></span>
                {{ __('অফারসমূহ') }}
            </a>

            <button id="mobile-menu-btn" type="button" aria-expanded="false" aria-controls="mobile-nav-drawer" aria-label="{{ __('Menu') }}" class="lg:hidden p-2 rounded-md text-slate-800 hover:bg-slate-100">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>

    {{-- Mobile Navigation Drawer --}}
    <div id="mobile-nav-drawer" class="hidden lg:hidden border-t border-slate-100 bg-white px-4 py-3 space-y-1.5 text-sm font-semibold text-slate-700">
        <a href="{{ route('tenant.portal.home') }}" class="block py-1.5 {{ request()->routeIs('tenant.portal.home') ? 'text-slate-900 font-bold' : '' }}">{{ __('হোম') }}</a>
        <a href="{{ route('tenant.portal.about') }}" class="block py-1.5 {{ request()->routeIs('tenant.portal.about') ? 'text-slate-900 font-bold' : '' }}">{{ __('আমাদের সম্পর্কে') }}</a>
        <a href="{{ url('/payment/online') }}" class="block py-1.5 text-[#084ca1]">{{ __('বিল পেমেন্ট') }}</a>
        <a href="{{ route('tenant.portal.packages') }}" class="block py-1.5 {{ request()->routeIs('tenant.portal.packages') ? 'text-slate-900 font-bold' : '' }}">{{ __('প্যাকেজ') }}</a>
        <a href="{{ route('tenant.portal.services') }}" class="block py-1.5 {{ request()->routeIs('tenant.portal.services') ? 'text-slate-900 font-bold' : '' }}">{{ __('সার্ভিস') }}</a>
        <a href="{{ route('tenant.portal.new-connection') }}" class="block py-1.5 {{ request()->routeIs('tenant.portal.new-connection') ? 'text-slate-900 font-bold' : '' }}">{{ __('নতুন সংযোগ') }}</a>
        <a href="{{ route('tenant.portal.contact') }}" class="block py-1.5 {{ request()->routeIs('tenant.portal.contact') ? 'text-slate-900 font-bold' : '' }}">{{ __('যোগাযোগ') }}</a>
        <div class="pt-2 flex flex-wrap items-center gap-2">
            <a href="{{ $loginUrl }}" class="inline-flex px-4 py-2 rounded-xl border border-[#fdbc23] bg-white text-slate-900 text-xs font-bold">{{ __('সেলফ কেয়ার') }}</a>
            <a href="{{ route('tenant.portal.packages') }}" class="inline-flex px-4 py-2 rounded-xl bg-[#fdbc23] text-slate-900 text-xs font-bold">{{ __('অফারসমূহ') }}</a>
        </div>
    </div>
</header>
