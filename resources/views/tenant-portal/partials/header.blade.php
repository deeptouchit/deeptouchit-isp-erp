{{-- Top Navigation Bar --}}
<header class="pp-header sticky top-0 z-30 bg-white border-b border-slate-200/80 shadow-sm">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 flex items-center justify-between gap-2 sm:gap-3" style="padding-top: 10px; padding-bottom: 10px;">
        {{-- Brand Logo (Static) --}}
        <a href="{{ $homeUrl }}" class="flex items-center min-w-0 shrink-0">
            <img src="{{ asset('images/tenant-portal/bnlogo.png') }}" alt="{{ $brandName }}" class="h-9 sm:h-11 w-auto max-w-[160px] sm:max-w-[200px] object-contain flex-shrink-0">
        </a>

        {{-- Desktop Navigation (Pill Container) --}}
        <nav class="hidden lg:flex items-center bg-[#f1f5f9] border border-slate-200/80 rounded-full p-1 shadow-inner text-[13px] font-extrabold text-slate-700" aria-label="{{ __('Main Navigation') }}">
            <a href="{{ route('tenant.portal.home') }}" class="px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ request()->routeIs('tenant.portal.home') ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900 hover:bg-white/60' }}">
                {{ __('হোম') }}
            </a>
            <a href="{{ route('tenant.portal.about') }}" class="px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ request()->routeIs('tenant.portal.about') ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900 hover:bg-white/60' }}">
                {{ __('আমাদের সম্পর্কে') }}
            </a>
            <a href="{{ url('/payment/online') }}" class="px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ request()->routeIs('public.payment.*') ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900 hover:bg-white/60' }}">
                {{ __('বিল পেমেন্ট') }}
            </a>
            <a href="{{ route('tenant.portal.packages') }}" class="px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ request()->routeIs('tenant.portal.packages') ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900 hover:bg-white/60' }}">
                {{ __('প্যাকেজ') }}
            </a>
            <a href="{{ route('tenant.portal.services') }}" class="px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ request()->routeIs('tenant.portal.services') ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900 hover:bg-white/60' }}">
                {{ __('সার্ভিস') }}
            </a>
            <a href="{{ route('tenant.portal.new-connection') }}" class="px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ request()->routeIs('tenant.portal.new-connection') ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900 hover:bg-white/60' }}">
                {{ __('নতুন সংযোগ') }}
            </a>
            <a href="{{ route('tenant.portal.contact') }}" class="px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ request()->routeIs('tenant.portal.contact') ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900 hover:bg-white/60' }}">
                {{ __('যোগাযোগ') }}
            </a>
        </nav>

        {{-- Right Actions + Mobile Menu Toggle --}}
        <div class="flex items-center gap-2 flex-shrink-0">
            {{-- Self Care Button (Desktop only) --}}
            <a href="{{ $loginUrl }}" class="hidden lg:inline-flex items-center justify-center bg-white hover:bg-amber-50 text-slate-900 text-xs font-semibold whitespace-nowrap transition" style="height: 32px; padding: 0 12px; border-radius: 8px; border: 1px solid #fdbc1f;">
                {{ __('সেলফ কেয়ার') }}
            </a>

            {{-- Offers Button (Desktop only) --}}
            <a href="{{ route('tenant.portal.packages') }}" class="hidden lg:inline-flex relative items-center justify-center text-xs font-semibold whitespace-nowrap transition" style="height: 32px; padding: 0 12px; border-radius: 8px; background: #fdbc1f; color: #1a1a1a; box-shadow: 0 4px 14px rgba(253,188,35,0.4);">
                <span class="absolute -top-0.5 -left-0.5 w-3 h-3 border-t-[3px] border-l-[3px] border-rose-500 rounded-tl-lg pointer-events-none"></span>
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mobileBtn = document.getElementById('mobile-menu-btn');
    const mobileDrawer = document.getElementById('mobile-nav-drawer');
    if (mobileBtn && mobileDrawer && !mobileBtn.dataset.bound) {
        mobileBtn.dataset.bound = '1';
        mobileBtn.addEventListener('click', function () {
            const isHidden = mobileDrawer.classList.toggle('hidden');
            mobileBtn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
        });
    }
});
</script>
@endpush
