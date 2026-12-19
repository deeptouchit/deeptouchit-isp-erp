@php
    $brandName = trim((string) ($globalSettings['app_name'] ?? 'Deeptouch IT')) ?: 'Deeptouch IT';
    $supportEmail = trim((string) ($globalSettings['support_email'] ?? 'support@ispsoftware.com')) ?: 'support@ispsoftware.com';
    $supportPhone = trim((string) ($globalSettings['support_phone'] ?? '+880 1712-345678')) ?: '+880 1712-345678';
    $companyAddress = trim((string) ($globalSettings['company_address'] ?? 'Bogura, Bangladesh')) ?: 'Bogura, Bangladesh';
    $telHref = 'tel:'.preg_replace('/[^0-9+]/', '', $supportPhone);
@endphp

<footer class="relative overflow-hidden bg-gradient-to-b from-[#f8fbff] via-[#f4f8ff] to-[#eef5ff] border-t border-slate-200/80 text-slate-600">
    {{-- Subtle pale-blue wave & curve backdrop --}}
    <svg class="pointer-events-none absolute inset-x-0 bottom-0 w-full h-32 text-blue-100/70" viewBox="0 0 1440 160" preserveAspectRatio="none" aria-hidden="true">
        <path fill="currentColor" d="M0,96 C320,150 640,40 960,96 C1200,138 1350,80 1440,64 L1440,160 L0,160 Z"></path>
    </svg>
    <div class="pointer-events-none absolute -top-16 right-0 w-80 h-80 rounded-full bg-blue-100/40 blur-2xl" aria-hidden="true"></div>

    <div class="public-container relative z-10">
        {{-- Level 1: Main Footer --}}
        <div class="py-10 sm:py-12 lg:py-14 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10">
            {{-- Brand (4 cols) --}}
            <div class="lg:col-span-4 pb-6 border-b border-slate-200/80 lg:pb-0 lg:border-b-0 lg:border-r lg:border-slate-200/70 lg:pr-8">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 mb-3">
                    @if(!empty($globalSettings['app_logo']))
                        <img src="{{ $globalSettings['app_logo'] }}" alt="{{ $brandName }}" class="h-10 max-w-[180px] object-contain">
                    @else
                        <span class="text-base font-bold text-slate-900">{{ $brandName }}</span>
                    @endif
                </a>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-xs">
                    ISP ব্যবসার জন্য আধুনিক ও অটোমেটেড ম্যানেজমেন্ট, বিলিং এবং নেটওয়ার্ক পরিচালনা প্ল্যাটফর্ম।
                </p>
                <div class="mt-3.5">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-blue-100 text-[11px] font-medium text-slate-700 shadow-xs">
                        <i class="fas fa-layer-group text-blue-600 text-[10px]" aria-hidden="true"></i>
                        ISP Management SaaS Platform
                    </span>
                </div>
            </div>

            {{-- Product & Company (2+2 cols on desktop, 2-col side-by-side on mobile) --}}
            <div class="grid grid-cols-2 gap-6 lg:col-span-4 lg:border-r lg:border-slate-200/70 lg:pr-8">
                <div class="lg:border-r lg:border-slate-200/70 lg:pr-6">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900">PRODUCT</h4>
                    <div class="w-6 h-0.5 bg-blue-600 rounded-full mt-1.5 mb-3.5"></div>
                    <ul class="space-y-2.5 text-xs sm:text-[13px] font-medium">
                        <li>
                            <a href="{{ route('public.features') }}" class="text-slate-700 hover:text-blue-600 transition-colors inline-flex items-center justify-between gap-4 min-w-[105px] group">
                                <span>Features</span>
                                <i class="fas fa-chevron-right text-[10px] text-blue-600 group-hover:translate-x-0.5 transition-transform" aria-hidden="true"></i>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('plans.index') }}" class="text-slate-700 hover:text-blue-600 transition-colors inline-flex items-center justify-between gap-4 min-w-[105px] group">
                                <span>Plans</span>
                                <i class="fas fa-chevron-right text-[10px] text-blue-600 group-hover:translate-x-0.5 transition-transform" aria-hidden="true"></i>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('public.solutions') }}" class="text-slate-700 hover:text-blue-600 transition-colors inline-flex items-center justify-between gap-4 min-w-[105px] group">
                                <span>Solutions</span>
                                <i class="fas fa-chevron-right text-[10px] text-blue-600 group-hover:translate-x-0.5 transition-transform" aria-hidden="true"></i>
                            </a>
                        </li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900">COMPANY</h4>
                    <div class="w-6 h-0.5 bg-blue-600 rounded-full mt-1.5 mb-3.5"></div>
                    <ul class="space-y-2.5 text-xs sm:text-[13px] font-medium">
                        <li>
                            <a href="{{ route('public.about') }}" class="text-slate-700 hover:text-blue-600 transition-colors inline-flex items-center justify-between gap-4 min-w-[115px] group">
                                <span>About Us</span>
                                <i class="fas fa-chevron-right text-[10px] text-blue-600 group-hover:translate-x-0.5 transition-transform" aria-hidden="true"></i>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('public.contact') }}" class="text-slate-700 hover:text-blue-600 transition-colors inline-flex items-center justify-between gap-4 min-w-[115px] group">
                                <span>Contact</span>
                                <i class="fas fa-chevron-right text-[10px] text-blue-600 group-hover:translate-x-0.5 transition-transform" aria-hidden="true"></i>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('plans.index') }}" class="text-slate-700 hover:text-blue-600 transition-colors inline-flex items-center justify-between gap-4 min-w-[115px] group">
                                <span>Start Free Trial</span>
                                <i class="fas fa-chevron-right text-[10px] text-blue-600 group-hover:translate-x-0.5 transition-transform" aria-hidden="true"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- Contact (4 cols) --}}
            <div class="lg:col-span-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900">CONTACT</h4>
                <div class="w-6 h-0.5 bg-blue-600 rounded-full mt-1.5 mb-3.5"></div>
                <ul class="space-y-2.5 text-xs sm:text-[13px] text-slate-700">
                    <li class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-full bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center text-[11px] shrink-0">
                            <i class="fas fa-phone" aria-hidden="true"></i>
                        </span>
                        <a href="{{ $telHref }}" class="hover:text-blue-600 transition-colors">{{ $supportPhone }}</a>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-full bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center text-[11px] shrink-0">
                            <i class="fas fa-envelope" aria-hidden="true"></i>
                        </span>
                        <a href="mailto:{{ $supportEmail }}" class="hover:text-blue-600 transition-colors break-all">{{ $supportEmail }}</a>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-7 h-7 rounded-full bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center text-[11px] shrink-0 mt-0.5">
                            <i class="fas fa-location-dot" aria-hidden="true"></i>
                        </span>
                        <span class="leading-relaxed">{{ $companyAddress }}</span>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Level 2: Bottom Bar --}}
        <div class="py-5 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-600 text-center sm:text-left">
            <span>&copy; {{ date('Y') }} {{ $brandName }}. All Rights Reserved.</span>
            <span class="text-xs text-slate-600">ISP Management SaaS</span>
        </div>
    </div>
</footer>
