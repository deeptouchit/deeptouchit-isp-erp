{{-- Production Footer --}}
<footer class="border-t border-slate-800" style="background: #0f172a; color: #cbd5e1;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-6">
            {{-- Brand Info --}}
            <div class="lg:col-span-5 space-y-3 text-center sm:text-left">
                <a href="{{ $homeUrl ?? url('/') }}" class="inline-flex items-center">
                    <img src="{{ asset('images/tenant-portal/bnlogo.png') }}" alt="{{ $brandName ?? config('app.name') }}" class="h-9 w-auto object-contain">
                </a>
                <p class="text-xs sm:text-sm text-slate-400 leading-relaxed max-w-sm mx-auto sm:mx-0">
                    {{ __('দ্রুতগতির ফাইবার ব্রডব্যান্ড, স্থিতিশীল সংযোগ এবং ২৪/৭ নির্ভরযোগ্য কাস্টমার সাপোর্ট।') }}
                </p>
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
                    @if(!empty($tenant->phone))
                        <li>{{ __('হেল্পলাইন') }}: <span style="color: #f8fafc; font-weight: 600;">{{ $tenant->phone }}</span></li>
                    @endif
                    @if(!empty($tenant->email))
                        <li>{{ __('ইমেইল') }}: <span style="color: #f8fafc; font-weight: 600;">{{ $tenant->email }}</span></li>
                    @endif
                    @if(!empty($tenant->address))
                        <li>{{ __('ঠিকানা') }}: <span style="color: #e2e8f0;">{{ $tenant->address }}</span></li>
                    @endif
                </ul>
            </div>
        </div>

        {{-- Copyright Bar --}}
        <div class="mt-5 pt-4 border-t border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400 text-center">
            <p>&copy; {{ date('Y') }} {{ $brandName ?? config('app.name') }}. {{ __('সর্বস্বত্ব সংরক্ষিত।') }}</p>
            <p>{{ __('কারিগরি সহায়তায়') }} <a href="https://www.deeptouchit.com/" target="_blank" rel="noopener noreferrer" style="color: #fdbc1f; font-weight: 700;" class="hover:underline">{{ __('ডিপটাচ আইটি (DeepTouch IT)') }}</a></p>
        </div>
    </div>
</footer>
