@php
    $brandName = trim((string) ($globalSettings['app_name'] ?? 'Deeptouch IT')) ?: 'Deeptouch IT';
    $supportEmail = trim((string) ($globalSettings['support_email'] ?? 'support@ispsoftware.com')) ?: 'support@ispsoftware.com';
    $supportPhone = trim((string) ($globalSettings['support_phone'] ?? '+880 1712-345678')) ?: '+880 1712-345678';
    $companyAddress = trim((string) ($globalSettings['company_address'] ?? 'Bogura, Bangladesh')) ?: 'Bogura, Bangladesh';
    $telHref = 'tel:'.preg_replace('/[^0-9+]/', '', $supportPhone);
@endphp

<footer class="bg-slate-50/80 border-t border-slate-200/80 text-slate-600">
    <div class="public-container">
        {{-- Level 1: Main Footer --}}
        <div class="py-10 sm:py-12 lg:py-14 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10">
            {{-- Brand (4 cols) --}}
            <div class="lg:col-span-4 pb-6 border-b border-slate-200/80 lg:pb-0 lg:border-b-0">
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
                <p class="mt-2.5 text-[11px] font-medium text-slate-500">
                    ISP Management SaaS Platform
                </p>
            </div>

            {{-- Product & Company (2+2 cols on desktop, 2-col side-by-side on mobile) --}}
            <div class="grid grid-cols-2 gap-6 lg:col-span-4">
                <div>
                    <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-900 mb-3">PRODUCT</h4>
                    <ul class="space-y-2 text-xs sm:text-[13px] font-medium">
                        <li>
                            <a href="{{ route('public.features') }}" class="text-slate-600 hover:text-blue-600 transition-colors inline-flex items-center gap-1 group">
                                <span>Features</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('plans.index') }}" class="text-slate-600 hover:text-blue-600 transition-colors inline-flex items-center gap-1 group">
                                <span>Plans</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('public.solutions') }}" class="text-slate-600 hover:text-blue-600 transition-colors inline-flex items-center gap-1 group">
                                <span>Solutions</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-900 mb-3">COMPANY</h4>
                    <ul class="space-y-2 text-xs sm:text-[13px] font-medium">
                        <li>
                            <a href="{{ route('public.about') }}" class="text-slate-600 hover:text-blue-600 transition-colors inline-flex items-center gap-1 group">
                                <span>About Us</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('public.contact') }}" class="text-slate-600 hover:text-blue-600 transition-colors inline-flex items-center gap-1 group">
                                <span>Contact</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('plans.index') }}" class="text-slate-600 hover:text-blue-600 transition-colors inline-flex items-center gap-1 group">
                                <span>Start Free Trial</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- Contact (4 cols) --}}
            <div class="lg:col-span-4">
                <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-900 mb-3">CONTACT</h4>
                <ul class="space-y-2.5 text-xs sm:text-[13px] text-slate-600">
                    <li class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-white border border-slate-200/80 text-blue-600 flex items-center justify-center text-[11px] shrink-0">
                            <i class="fas fa-phone" aria-hidden="true"></i>
                        </span>
                        <a href="{{ $telHref }}" class="hover:text-blue-600 transition-colors">{{ $supportPhone }}</a>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-white border border-slate-200/80 text-blue-600 flex items-center justify-center text-[11px] shrink-0">
                            <i class="fas fa-envelope" aria-hidden="true"></i>
                        </span>
                        <a href="mailto:{{ $supportEmail }}" class="hover:text-blue-600 transition-colors break-all">{{ $supportEmail }}</a>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-white border border-slate-200/80 text-blue-600 flex items-center justify-center text-[11px] shrink-0 mt-0.5">
                            <i class="fas fa-location-dot" aria-hidden="true"></i>
                        </span>
                        <span class="leading-relaxed">{{ $companyAddress }}</span>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Level 2: Bottom Bar --}}
        <div class="py-5 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500 text-center sm:text-left">
            <span>&copy; {{ date('Y') }} {{ $brandName }}. All Rights Reserved.</span>
            <span class="text-[11px] text-slate-400">ISP Management SaaS</span>
        </div>
    </div>
</footer>
