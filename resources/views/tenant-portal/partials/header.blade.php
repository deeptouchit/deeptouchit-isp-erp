{{-- Top Navigation Bar --}}
<header class="pp-header sticky top-0 z-30 bg-white border-b border-slate-200/80 shadow-sm">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 flex items-center justify-between gap-2 sm:gap-3" style="padding-top: 10px; padding-bottom: 10px;">
        {{-- Brand Logo, Name & Tagline (Dynamic from Tenant Portal Settings) --}}
        @php
            $headerBrandLabel = trim((string) ($displayBrandBn ?? ($brandName ?? '')));
            $headerTagline = trim((string) ($portal?->tagline ?? ''));
            $rawHeaderAccent = trim((string) ($portal?->accent_color ?? ''));
            $headerAccent = preg_match('/^#[0-9a-fA-F]{3,8}$/', $rawHeaderAccent) ? $rawHeaderAccent : '#0f172a';
        @endphp
        <a href="{{ $homeUrl }}" class="flex items-center min-w-0 shrink" style="gap: 10px; text-decoration: none;">
            <img src="{{ $logoUrl ?? asset('images/tenant-portal/bnlogo.png') }}" alt="{{ $headerBrandLabel }}" class="h-9 sm:h-11 w-auto object-contain flex-shrink-0" style="max-width: 140px; border-radius: 6px;">
            @if($headerBrandLabel !== '' || $headerTagline !== '')
                <div class="min-w-0" style="display: flex; flex-direction: column; justify-content: center; gap: 0;">
                    @if($headerBrandLabel !== '')
                        <span style="font-size: 16px; font-weight: 800; color: {{ $headerAccent }}; line-height: 1.4; padding: 1px 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            {{ $headerBrandLabel }}
                        </span>
                    @endif
                    @if($headerTagline !== '')
                        <span style="font-size: 11px; font-weight: 600; color: #475569; line-height: 1.4; padding: 1px 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            {{ $headerTagline }}
                        </span>
                    @endif
                </div>
            @endif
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
            {{-- Customer Portal Login Button (Desktop only) --}}
            <a href="{{ $loginUrl }}" class="hdr-login-btn-desktop items-center justify-center bg-white hover:bg-amber-50 text-slate-900 text-xs font-semibold whitespace-nowrap transition" style="height: 34px; padding: 0 14px; gap: 6px; border-radius: 8px; border: 1px solid #fdbc1f; align-items: center; justify-content: center; text-decoration: none; color: #0f172a; background: #ffffff;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                <span>{{ __('গ্রাহক লগইন') }}</span>
            </a>

            <button id="mobile-menu-btn" type="button" aria-expanded="false" aria-controls="mobile-nav-drawer" aria-label="{{ __('Menu') }}" class="lg:hidden p-2 rounded-md text-slate-800 hover:bg-slate-100">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>

    {{-- Mobile Navigation Drawer --}}
    <div id="mobile-nav-drawer" class="hidden lg:hidden mob-nav-drawer">
        <div class="mob-nav-grid">
            <a href="{{ route('tenant.portal.home') }}" class="mob-nav-link {{ request()->routeIs('tenant.portal.home') ? 'active' : '' }}">{{ __('হোম') }}</a>
            <a href="{{ route('tenant.portal.about') }}" class="mob-nav-link {{ request()->routeIs('tenant.portal.about') ? 'active' : '' }}">{{ __('আমাদের সম্পর্কে') }}</a>
            <a href="{{ url('/payment/online') }}" class="mob-nav-link {{ request()->routeIs('public.payment.*') ? 'active' : '' }}">{{ __('বিল পেমেন্ট') }}</a>
            <a href="{{ route('tenant.portal.packages') }}" class="mob-nav-link {{ request()->routeIs('tenant.portal.packages') ? 'active' : '' }}">{{ __('প্যাকেজ') }}</a>
            <a href="{{ route('tenant.portal.services') }}" class="mob-nav-link {{ request()->routeIs('tenant.portal.services') ? 'active' : '' }}">{{ __('সার্ভিস') }}</a>
            <a href="{{ route('tenant.portal.new-connection') }}" class="mob-nav-link {{ request()->routeIs('tenant.portal.new-connection') ? 'active' : '' }}">{{ __('নতুন সংযোগ') }}</a>
            <a href="{{ route('tenant.portal.contact') }}" class="mob-nav-link span-2 {{ request()->routeIs('tenant.portal.contact') ? 'active' : '' }}">{{ __('যোগাযোগ') }}</a>
        </div>
        <div class="mob-nav-actions" style="grid-template-columns: 1fr;">
            <a href="{{ $loginUrl }}" class="mob-btn-solid" style="display: flex; align-items: center; justify-content: center; gap: 6px;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                <span>{{ __('গ্রাহক লগইন') }}</span>
            </a>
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
