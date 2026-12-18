@php
    $brandName = trim((string) ($globalSettings['app_name'] ?? 'SomitySoft')) ?: 'SomitySoft';
    $supportEmail = trim((string) ($globalSettings['support_email'] ?? 'support@ispsoftware.com')) ?: 'support@ispsoftware.com';
    $supportPhone = trim((string) ($globalSettings['support_phone'] ?? '+880 1712-345678')) ?: '+880 1712-345678';
    $companyAddress = trim((string) ($globalSettings['company_address'] ?? 'Bogura, Bangladesh')) ?: 'Bogura, Bangladesh';
    $footerText = trim((string) ($globalSettings['footer_copyright_text'] ?? 'ISP Management Software. All rights reserved.')) ?: 'ISP Management Software. All rights reserved.';
@endphp

<footer id="contact" class="public-footer-bg text-white">
    <div class="public-container py-10 sm:py-12">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            <div>
                <div class="flex items-center gap-2.5 mb-3">
                    @if(!empty($globalSettings['app_logo']))
                        <img src="{{ $globalSettings['app_logo'] }}" alt="{{ $brandName }}" class="h-8 max-w-[160px] object-contain brightness-0 invert">
                    @else
                        <span class="text-lg font-extrabold">{{ $brandName }}</span>
                    @endif
                </div>
                <p class="text-xs text-blue-100/80 leading-relaxed">
                    ISP ব্যবসার জন্য একটি আধুনিক, নিরাপদ এবং সম্পূর্ণ অটোমেটেড ম্যানেজমেন্ট ও বিলিং সমাধান।
                </p>
            </div>

            <div>
                <h4 class="text-sm font-bold mb-3">Product</h4>
                <ul class="space-y-2 text-xs text-blue-100/80">
                    <li><a href="{{ route('public.features') }}" class="hover:text-white transition">Features</a></li>
                    <li><a href="{{ route('plans.index') }}" class="hover:text-white transition">Plans</a></li>
                    <li><a href="{{ route('public.solutions') }}" class="hover:text-white transition">Solutions</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-sm font-bold mb-3">Company</h4>
                <ul class="space-y-2 text-xs text-blue-100/80">
                    <li><a href="{{ route('public.about') }}" class="hover:text-white transition">About Us</a></li>
                    <li><a href="{{ route('public.contact') }}" class="hover:text-white transition">Contact</a></li>
                    <li><a href="{{ route('plans.index') }}" class="hover:text-white transition">Start Free Trial</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-sm font-bold mb-3">Contact</h4>
                <ul class="space-y-2 text-xs text-blue-100/80">
                    <li class="flex items-center gap-2"><i class="fas fa-phone text-blue-300" aria-hidden="true"></i><span>{{ $supportPhone }}</span></li>
                    <li class="flex items-center gap-2"><i class="fas fa-envelope text-blue-300" aria-hidden="true"></i><span>{{ $supportEmail }}</span></li>
                    <li class="flex items-center gap-2"><i class="fas fa-location-dot text-blue-300" aria-hidden="true"></i><span>{{ $companyAddress }}</span></li>
                </ul>
            </div>
        </div>

        <div class="mt-8 pt-6 border-t border-white/15 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-blue-100/75">
            <span>&copy; {{ date('Y') }} {{ $brandName }}. {{ $footerText }}</span>
            <span>A Complete Solution for ISP Business</span>
        </div>
    </div>
</footer>
