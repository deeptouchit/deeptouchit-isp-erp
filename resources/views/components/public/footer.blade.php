@php
    $brandName = trim((string) ($globalSettings['app_name'] ?? 'SomitySoft')) ?: 'SomitySoft';
    $supportEmail = trim((string) ($globalSettings['support_email'] ?? 'support@ispsoftware.com')) ?: 'support@ispsoftware.com';
    $supportPhone = trim((string) ($globalSettings['support_phone'] ?? '+880 1712-345678')) ?: '+880 1712-345678';
    $companyAddress = trim((string) ($globalSettings['company_address'] ?? 'Bogura, Bangladesh')) ?: 'Bogura, Bangladesh';
    $footerText = trim((string) ($globalSettings['footer_copyright_text'] ?? 'All rights reserved.')) ?: 'All rights reserved.';
@endphp

<footer class="bg-[#fafafa] border-t border-slate-200/80 text-slate-600">
    <div class="public-container py-8 sm:py-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8">
            <div class="lg:col-span-4">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 mb-2">
                    @if(!empty($globalSettings['app_logo']))
                        <img src="{{ $globalSettings['app_logo'] }}" alt="{{ $brandName }}" class="h-8 max-w-[160px] object-contain">
                    @else
                        <span class="text-sm font-bold text-slate-900">{{ $brandName }}</span>
                    @endif
                </a>
                <p class="text-xs text-slate-500 leading-relaxed max-w-xs">
                    ISP ব্যবসার জন্য আধুনিক ও অটোমেটেড ম্যানেজমেন্ট, বিলিং এবং নেটওয়ার্ক পরিচালনা প্ল্যাটফর্ম।
                </p>
            </div>

            {{-- 2-column compact link grid on mobile, separate columns on desktop --}}
            <div class="grid grid-cols-2 gap-6 lg:col-span-4">
                <div>
                    <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-900 mb-2.5">Product</h4>
                    <ul class="space-y-1.5 text-xs">
                        <li><a href="{{ route('public.features') }}" class="hover:text-slate-900 transition">Features</a></li>
                        <li><a href="{{ route('plans.index') }}" class="hover:text-slate-900 transition">Plans</a></li>
                        <li><a href="{{ route('public.solutions') }}" class="hover:text-slate-900 transition">Solutions</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-900 mb-2.5">Company</h4>
                    <ul class="space-y-1.5 text-xs">
                        <li><a href="{{ route('public.about') }}" class="hover:text-slate-900 transition">About Us</a></li>
                        <li><a href="{{ route('public.contact') }}" class="hover:text-slate-900 transition">Contact</a></li>
                        <li><a href="{{ route('plans.index') }}" class="hover:text-slate-900 transition">Start Free Trial</a></li>
                    </ul>
                </div>
            </div>

            <div class="lg:col-span-4">
                <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-900 mb-2.5">Contact</h4>
                <ul class="space-y-1.5 text-xs text-slate-500">
                    <li>{{ $supportPhone }}</li>
                    <li>{{ $supportEmail }}</li>
                    <li>{{ $companyAddress }}</li>
                </ul>
            </div>
        </div>

        <div class="mt-6 pt-5 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-slate-500">
            <span>&copy; {{ date('Y') }} {{ $brandName }}. {{ $footerText }}</span>
            <span>ISP Management SaaS Platform</span>
        </div>
    </div>
</footer>
