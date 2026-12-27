{{-- Production Footer --}}
<footer class="border-t border-slate-800" style="background: #0f172a; color: #cbd5e1;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-6">
            {{-- Brand Info --}}
            <div class="lg:col-span-5 space-y-3 text-center sm:text-left">
                @php
                    $footerBrandLabel = trim((string) ($displayBrandBn ?? ($brandName ?? config('app.name'))));
                    $footerTagline = trim((string) ($portal?->tagline ?? ''));
                    $rawFooterAccent = trim((string) ($portal?->accent_color ?? ''));
                    $footerAccent = preg_match('/^#[0-9a-fA-F]{3,8}$/', $rawFooterAccent) ? $rawFooterAccent : '#fdbc1f';
                @endphp
                <a href="{{ $homeUrl ?? url('/') }}" class="inline-flex items-center justify-center sm:justify-start" style="gap: 10px; text-decoration: none; max-width: 100%;">
                    <img src="{{ $footerLogoUrl ?? ($logoUrl ?? asset('images/tenant-portal/bnlogo.png')) }}" alt="{{ $footerBrandLabel }}" class="h-10 w-auto object-contain flex-shrink-0" style="max-width: 140px; border-radius: 6px; background: #ffffff; padding: 2px;">
                    @if($footerBrandLabel !== '' || $footerTagline !== '')
                        <div style="display: flex; flex-direction: column; justify-content: center; gap: 0; min-width: 0; text-align: left;">
                            @if($footerBrandLabel !== '')
                                <span style="font-size: 16px; font-weight: 800; color: #ffffff; line-height: 1.4; padding: 1px 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    {{ $footerBrandLabel }}
                                </span>
                            @endif
                            @if($footerTagline !== '')
                                <span style="font-size: 11px; font-weight: 600; color: #cbd5e1; line-height: 1.4; padding: 1px 0 1px 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; border-left: 2px solid {{ $footerAccent }};">
                                    {{ $footerTagline }}
                                </span>
                            @endif
                        </div>
                    @endif
                </a>
                <p class="text-xs sm:text-sm text-slate-400 leading-relaxed max-w-sm">
                    {{ $portal?->footer_description ?: __('দ্রুতগতির ফাইবার ব্রডব্যান্ড, স্থিতিশীল সংযোগ এবং ২৪/৭ নির্ভরযোগ্য কাস্টমার সাপোর্ট।') }}
                </p>
                @if(!empty($portal?->facebook_url) || !empty($portal?->whatsapp_number) || !empty($portal?->messenger_url) || !empty($portal?->youtube_url))
                    <div class="flex items-center justify-center sm:justify-start gap-2 pt-1">
                        @if(!empty($portal?->facebook_url))
                            <a href="{{ $portal->facebook_url }}" target="_blank" rel="noopener noreferrer" style="color: #cbd5e1; background: #1e293b; border: 1px solid #334155; padding: 4px 10px; border-radius: 6px; font-size: 11px; text-decoration: none;">Facebook</a>
                        @endif
                        @if(!empty($portal?->whatsapp_number))
                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $portal->whatsapp_number) }}" target="_blank" rel="noopener noreferrer" style="color: #86efac; background: #1e293b; border: 1px solid #334155; padding: 4px 10px; border-radius: 6px; font-size: 11px; text-decoration: none;">WhatsApp</a>
                        @endif
                        @if(!empty($portal?->messenger_url))
                            <a href="{{ $portal->messenger_url }}" target="_blank" rel="noopener noreferrer" style="color: #93c5fd; background: #1e293b; border: 1px solid #334155; padding: 4px 10px; border-radius: 6px; font-size: 11px; text-decoration: none;">Messenger</a>
                        @endif
                        @if(!empty($portal?->youtube_url))
                            <a href="{{ $portal->youtube_url }}" target="_blank" rel="noopener noreferrer" style="color: #fca5a5; background: #1e293b; border: 1px solid #334155; padding: 4px 10px; border-radius: 6px; font-size: 11px; text-decoration: none;">YouTube</a>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Quick Links --}}
            <div class="lg:col-span-3 text-center sm:text-left">
                <h4 class="text-xs font-bold uppercase tracking-wider mb-3" style="color: #ffffff;">{{ __('দ্রুত লিংক') }}</h4>
                <ul class="space-y-2 text-xs sm:text-sm">
                    <li><a href="{{ route('tenant.portal.home') }}" class="hover:text-[#fdbc1f] transition">{{ __('হোম') }}</a></li>
                    <li><a href="{{ route('tenant.portal.packages') }}" class="hover:text-[#fdbc1f] transition">{{ __('প্যাকেজ') }}</a></li>
                    <li><a href="{{ url('/payment/online') }}" class="hover:text-[#fdbc1f] transition">{{ __('বিল পেমেন্ট') }}</a></li>
                    <li><a href="{{ route('tenant.portal.contact') }}" class="hover:text-[#fdbc1f] transition">{{ __('যোগাযোগ') }}</a></li>
                </ul>
            </div>

            {{-- Contact Info --}}
            <div class="lg:col-span-4 text-center sm:text-left">
                <h4 class="text-xs font-bold uppercase tracking-wider mb-3" style="color: #ffffff;">{{ __('যোগাযোগ') }}</h4>
                <ul class="space-y-2 text-xs sm:text-sm" style="color: #94a3b8;">
                    @if(!empty($portalPhone ?? $tenant->phone))
                        <li>{{ __('হেল্পলাইন') }}: <span style="color: #f8fafc; font-weight: 600;">{{ $portalPhone ?? $tenant->phone }}</span></li>
                    @endif
                    @foreach(collect($portal?->support_numbers ?? [])->filter(fn ($n) => is_array($n) && !empty($n['phone']))->take(3) as $supItem)
                        <li>{{ $supItem['label'] ?: __('সাপোর্ট') }}: <span style="color: #f8fafc; font-weight: 600;">{{ $supItem['phone'] }}</span></li>
                    @endforeach
                    @if(!empty($portalEmail ?? $tenant->email))
                        <li>{{ __('ইমেইল') }}: <span style="color: #f8fafc; font-weight: 600;">{{ $portalEmail ?? $tenant->email }}</span></li>
                    @endif
                    @if(!empty($portalAddress ?? $tenant->address))
                        <li>{{ __('ঠিকানা') }}: <span style="color: #e2e8f0;">{{ $portalAddress ?? $tenant->address }}</span></li>
                    @endif
                    @if(!empty($portal?->office_hours))
                        <li>{{ __('সময়') }}: <span style="color: #e2e8f0;">{{ $portal->office_hours }}</span></li>
                    @endif
                </ul>
            </div>
        </div>

        {{-- Copyright Bar --}}
        <div class="mt-5 pt-4 border-t border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400 text-center">
            <p>&copy; {{ date('Y') }} {{ $displayBrandBn ?? ($brandName ?? config('app.name')) }}. {{ __('সর্বস্বত্ব সংরক্ষিত।') }}</p>
            <p>{{ __('কারিগরি সহায়তায়') }} <a href="https://www.deeptouchit.com/" target="_blank" rel="noopener noreferrer" style="color: #fdbc1f; font-weight: 700;" class="hover:underline">{{ __('ডিপটাচ আইটি (DeepTouch IT)') }}</a></p>
        </div>
    </div>
</footer>
