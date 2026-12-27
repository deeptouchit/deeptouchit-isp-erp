@extends('tenant.layouts.app')

@section('title', __('Tenant Portal Settings') . ' - ' . ($tenant->company_name ?? $tenant->name))

@section('content')
<div class="space-y-3">
    {{-- Page Header Card (AGENTS.md Mobile Header Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-globe"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Tenant Portal Settings') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <a href="{{ url('/') }}" target="_blank" rel="noopener noreferrer" class="h-[32px] sm:h-[34px] px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-external-link-alt text-slate-500 text-[11px]"></i>
                <span>{{ __('View Portal') }}</span>
            </a>
            <button type="submit" form="portalSettingsForm" class="h-[32px] sm:h-[34px] px-3 sm:px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-floppy-disk text-[11px]"></i>
                <span>{{ __('Save Settings') }}</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="px-3 py-2 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold flex items-center gap-2">
            <i class="fas fa-check-circle"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <form id="portalSettingsForm" action="{{ route('tenant.settings.portal.update') }}" method="POST" enctype="multipart/form-data" novalidate class="space-y-3">
        @csrf

        {{-- 1. Branding & Appearance --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
                <i class="fas fa-palette text-cyan-600 text-xs"></i>
                <h2 class="text-xs font-bold text-slate-800">{{ __('ব্র্যান্ডিং ও অ্যাপিয়ারেন্স') }}</h2>
            </div>
            <div class="p-3 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                <div>
                    <label for="brand_name_bn" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('বাংলা প্রতিষ্ঠানের নাম') }}</label>
                    <input type="text" id="brand_name_bn" name="brand_name_bn" value="{{ old('brand_name_bn', $setting->brand_name_bn) }}" placeholder="{{ __('যেমন: তিথি ডিজিটাল কমিউনিকেশন') }}" class="w-full h-[34px] px-2.5 rounded-md border @error('brand_name_bn') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('brand_name_bn') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tagline" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('ট্যাগলাইন') }}</label>
                    <input type="text" id="tagline" name="tagline" value="{{ old('tagline', $setting->tagline) }}" placeholder="{{ __('দ্রুতগতির ফাইবার ব্রডব্যান্ড ইন্টারনেট') }}" class="w-full h-[34px] px-2.5 rounded-md border @error('tagline') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('tagline') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="accent_color" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('প্রাইমারি অ্যাকসেন্ট কালার') }}</label>
                    <div class="flex items-center gap-2">
                        <input type="color" id="accent_color_picker" value="{{ old('accent_color', $setting->accent_color ?: '#fdbc1f') }}" class="h-[34px] w-11 p-0.5 rounded-md border border-slate-300 bg-white cursor-pointer">
                        <input type="text" id="accent_color" name="accent_color" value="{{ old('accent_color', $setting->accent_color ?: '#fdbc1f') }}" placeholder="#fdbc1f" class="flex-1 h-[34px] px-2.5 rounded-md border @error('accent_color') border-rose-500 @else border-slate-300 @enderror text-xs font-mono focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    </div>
                    @error('accent_color') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                {{-- Header / Bengali Logo --}}
                <div>
                    <label for="portal_logo" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('হেডার / বাংলা লোগো') }}</label>
                    <input type="file" id="portal_logo" name="portal_logo" accept="image/*" class="w-full text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border file:border-slate-300 file:text-[11px] file:font-semibold file:bg-slate-50 file:text-slate-700 hover:file:bg-slate-100">
                    @error('portal_logo') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    @if($setting->portal_logo)
                        <div class="mt-2 flex items-center gap-2">
                            <img src="{{ asset('storage/' . $setting->portal_logo) }}" alt="Portal Logo" class="h-8 w-auto rounded border border-slate-200 bg-slate-50 p-0.5">
                            <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 cursor-pointer">
                                <input type="checkbox" name="remove_portal_logo" value="1" class="rounded border-slate-300">
                                <span>{{ __('মুছে ফেলুন') }}</span>
                            </label>
                        </div>
                    @endif
                </div>

                {{-- Footer Logo --}}
                <div>
                    <label for="footer_logo" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('ফুটার লোগো (ঐচ্ছিক)') }}</label>
                    <input type="file" id="footer_logo" name="footer_logo" accept="image/*" class="w-full text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border file:border-slate-300 file:text-[11px] file:font-semibold file:bg-slate-50 file:text-slate-700 hover:file:bg-slate-100">
                    @error('footer_logo') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    @if($setting->footer_logo)
                        <div class="mt-2 flex items-center gap-2">
                            <img src="{{ asset('storage/' . $setting->footer_logo) }}" alt="Footer Logo" class="h-8 w-auto rounded border border-slate-200 bg-slate-900 p-0.5">
                            <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 cursor-pointer">
                                <input type="checkbox" name="remove_footer_logo" value="1" class="rounded border-slate-300">
                                <span>{{ __('মুছে ফেলুন') }}</span>
                            </label>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- 2. Homepage Hero Slider --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <i class="fas fa-images text-cyan-600 text-xs"></i>
                    <h2 class="text-xs font-bold text-slate-800">{{ __('হোমপেজ স্লাইডার (Hero Slider)') }}</h2>
                </div>
                <button type="button" id="addSlideRowBtn" class="h-[28px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 text-[11px] font-semibold cursor-pointer">
                    + {{ __('স্লাইড যোগ করুন') }}
                </button>
            </div>
            <div class="p-3 space-y-3">
                @php
                    $heroSlides = old('hero_slides', $setting->hero_slides ?: []);
                    if (empty($heroSlides)) {
                        $heroSlides = [[
                            'badge' => '',
                            'title_line1' => '',
                            'title_highlight' => '',
                            'description' => '',
                            'primary_btn_text' => '',
                            'primary_btn_url' => '',
                            'secondary_btn_text' => '',
                            'secondary_btn_url' => '',
                            'image' => '',
                            'is_active' => true,
                        ]];
                    }
                @endphp
                <div id="heroSlidesWrap" class="space-y-3">
                    @foreach($heroSlides as $i => $slide)
                        @php
                            $slideImage = $slide['image'] ?? ($slide['existing_image'] ?? '');
                        @endphp
                        <div class="slide-row p-3 rounded-md border border-slate-200 bg-slate-50/40 space-y-2.5">
                            <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200/80">
                                <span class="slide-number text-[11px] font-bold text-slate-700">{{ __('স্লাইড') }} #{{ $i + 1 }}</span>
                                <div class="flex items-center gap-3">
                                    <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 cursor-pointer">
                                        <input type="checkbox" name="hero_slides[{{ $i }}][is_active]" value="1" {{ !isset($slide['is_active']) || $slide['is_active'] ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                                        <span>{{ __('সক্রিয়') }}</span>
                                    </label>
                                    <button type="button" class="remove-slide-btn h-[26px] px-2 rounded-md border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 text-[11px] font-semibold cursor-pointer">
                                        {{ __('মুছুন') }}
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('ব্যাজ টেক্সট') }}</label>
                                    <input type="text" name="hero_slides[{{ $i }}][badge]" value="{{ $slide['badge'] ?? '' }}" placeholder="{{ __('যেমন: রেফারেল অফার') }}" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 bg-white text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('শিরোনাম (১ম লাইন)') }}</label>
                                    <input type="text" name="hero_slides[{{ $i }}][title_line1]" value="{{ $slide['title_line1'] ?? '' }}" placeholder="{{ __('যেমন: বন্ধুদের রেফার করুন') }}" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 bg-white text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('হাইলাইট শিরোনাম (রঙিন লাইন)') }}</label>
                                    <input type="text" name="hero_slides[{{ $i }}][title_highlight]" value="{{ $slide['title_highlight'] ?? '' }}" placeholder="{{ __('যেমন: ২০০ টাকা ক্যাশ পান') }}" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 bg-white text-xs">
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('সংক্ষিপ্ত বিবরণ') }}</label>
                                <textarea name="hero_slides[{{ $i }}][description]" rows="2" placeholder="{{ __('স্লাইডের সংক্ষিপ্ত বিবরণ লিখুন...') }}" class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 bg-white text-xs">{{ $slide['description'] ?? '' }}</textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('প্রাইমারি বাটন টেক্সট') }}</label>
                                    <input type="text" name="hero_slides[{{ $i }}][primary_btn_text]" value="{{ $slide['primary_btn_text'] ?? '' }}" placeholder="{{ __('যেমন: সংযোগ নিন') }}" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 bg-white text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('প্রাইমারি বাটন লিংক') }}</label>
                                    <input type="text" name="hero_slides[{{ $i }}][primary_btn_url]" value="{{ $slide['primary_btn_url'] ?? '' }}" placeholder="/new-connection" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 bg-white text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('সেকেন্ডারি বাটন টেক্সট') }}</label>
                                    <input type="text" name="hero_slides[{{ $i }}][secondary_btn_text]" value="{{ $slide['secondary_btn_text'] ?? '' }}" placeholder="{{ __('ঐচ্ছিক') }}" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 bg-white text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('সেকেন্ডারি বাটন লিংক') }}</label>
                                    <input type="text" name="hero_slides[{{ $i }}][secondary_btn_url]" value="{{ $slide['secondary_btn_url'] ?? '' }}" placeholder="/packages" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 bg-white text-xs font-mono">
                                </div>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 pt-1">
                                <div class="flex-1">
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('স্লাইড ছবি (JPG/PNG/WebP, সর্বোচ্চ ৪MB)') }}</label>
                                    <input type="file" name="hero_slides[{{ $i }}][image]" accept="image/*" class="w-full text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border file:border-slate-300 file:text-[11px] file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100">
                                    <input type="hidden" name="hero_slides[{{ $i }}][existing_image]" value="{{ $slideImage }}">
                                    @error("hero_slides.$i.image") <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                </div>
                                @if(!empty($slideImage))
                                    <div class="flex items-center gap-2 flex-shrink-0">
                                        <img src="{{ asset('storage/' . $slideImage) }}" alt="Slide {{ $i + 1 }}" class="h-12 w-auto rounded border border-slate-200 bg-white p-0.5 object-contain">
                                        <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 cursor-pointer whitespace-nowrap">
                                            <input type="checkbox" name="hero_slides[{{ $i }}][remove_image]" value="1" class="rounded border-slate-300">
                                            <span>{{ __('ছবি মুছুন') }}</span>
                                        </label>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 3. Contact & Footer Info --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
                <i class="fas fa-address-book text-cyan-600 text-xs"></i>
                <h2 class="text-xs font-bold text-slate-800">{{ __('কন্টাক্ট ও ফুটার তথ্য') }}</h2>
            </div>
            <div class="p-3 grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label for="portal_phone" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('হেল্পলাইন ফোন') }}</label>
                    <input type="text" id="portal_phone" name="portal_phone" value="{{ old('portal_phone', $setting->portal_phone) }}" placeholder="{{ $tenant->phone ?: '01XXXXXXXXX' }}" class="w-full h-[34px] px-2.5 rounded-md border @error('portal_phone') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('portal_phone') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="portal_email" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('সাপোর্ট ইমেইল') }}</label>
                    <input type="email" id="portal_email" name="portal_email" value="{{ old('portal_email', $setting->portal_email) }}" placeholder="{{ $tenant->email ?: 'support@example.com' }}" class="w-full h-[34px] px-2.5 rounded-md border @error('portal_email') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('portal_email') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="portal_address" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('অফিস ঠিকানা') }}</label>
                    <input type="text" id="portal_address" name="portal_address" value="{{ old('portal_address', $setting->portal_address) }}" placeholder="{{ $tenant->address ?: '' }}" class="w-full h-[34px] px-2.5 rounded-md border @error('portal_address') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('portal_address') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-3">
                    <label for="footer_description" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('ফুটার সংক্ষিপ্ত বিবরণ') }}</label>
                    <textarea id="footer_description" name="footer_description" rows="2" placeholder="{{ __('দ্রুতগতির ফাইবার ব্রডব্যান্ড, স্থিতিশীল সংযোগ এবং ২৪/৭ নির্ভরযোগ্য কাস্টমার সাপোর্ট।') }}" class="w-full px-2.5 py-1.5 rounded-md border @error('footer_description') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">{{ old('footer_description', $setting->footer_description) }}</textarea>
                    @error('footer_description') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- 4. Social Media & Messaging --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
                <i class="fas fa-share-nodes text-cyan-600 text-xs"></i>
                <h2 class="text-xs font-bold text-slate-800">{{ __('সোশ্যাল মিডিয়া ও মেসেজিং') }}</h2>
            </div>
            <div class="p-3 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label for="facebook_url" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Facebook Page URL') }}</label>
                    <input type="url" id="facebook_url" name="facebook_url" value="{{ old('facebook_url', $setting->facebook_url) }}" placeholder="https://facebook.com/..." class="w-full h-[34px] px-2.5 rounded-md border @error('facebook_url') border-rose-500 @else border-slate-300 @enderror text-xs font-mono focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('facebook_url') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="whatsapp_number" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('WhatsApp নম্বর') }}</label>
                    <input type="text" id="whatsapp_number" name="whatsapp_number" value="{{ old('whatsapp_number', $setting->whatsapp_number) }}" placeholder="8801XXXXXXXXX" class="w-full h-[34px] px-2.5 rounded-md border @error('whatsapp_number') border-rose-500 @else border-slate-300 @enderror text-xs font-mono focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('whatsapp_number') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="messenger_url" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Messenger লিংক') }}</label>
                    <input type="url" id="messenger_url" name="messenger_url" value="{{ old('messenger_url', $setting->messenger_url) }}" placeholder="https://m.me/..." class="w-full h-[34px] px-2.5 rounded-md border @error('messenger_url') border-rose-500 @else border-slate-300 @enderror text-xs font-mono focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('messenger_url') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="youtube_url" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('YouTube চ্যানেল লিংক') }}</label>
                    <input type="url" id="youtube_url" name="youtube_url" value="{{ old('youtube_url', $setting->youtube_url) }}" placeholder="https://youtube.com/@..." class="w-full h-[34px] px-2.5 rounded-md border @error('youtube_url') border-rose-500 @else border-slate-300 @enderror text-xs font-mono focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('youtube_url') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- 5. Location, Office Hours & Notice Bar --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
                <i class="fas fa-location-dot text-cyan-600 text-xs"></i>
                <h2 class="text-xs font-bold text-slate-800">{{ __('লোকেশন, অফিস সময় ও নোটিশ বার') }}</h2>
            </div>
            <div class="p-3 grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="md:col-span-2">
                    <label for="google_map_embed_url" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Google Map Embed URL') }}</label>
                    <input type="url" id="google_map_embed_url" name="google_map_embed_url" value="{{ old('google_map_embed_url', $setting->google_map_embed_url) }}" placeholder="https://www.google.com/maps/embed?..." class="w-full h-[34px] px-2.5 rounded-md border @error('google_map_embed_url') border-rose-500 @else border-slate-300 @enderror text-xs font-mono focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('google_map_embed_url') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="office_hours" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('অফিস খোলার সময়') }}</label>
                    <input type="text" id="office_hours" name="office_hours" value="{{ old('office_hours', $setting->office_hours) }}" placeholder="{{ __('শনি - বৃহঃ সকাল ৯টা - রাত ৯টা') }}" class="w-full h-[34px] px-2.5 rounded-md border @error('office_hours') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('office_hours') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-3 pt-2 border-t border-slate-200/80 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <div class="md:col-span-3">
                        <label class="flex items-center gap-2 h-[34px] px-3 rounded-md border border-slate-200 bg-slate-50/70 cursor-pointer hover:bg-slate-100 text-xs font-semibold text-slate-700">
                            <input type="checkbox" name="notice_enabled" value="1" {{ old('notice_enabled', $setting->notice_enabled) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                            <span>{{ __('নোটিশ বার চালু রাখুন') }}</span>
                        </label>
                    </div>
                    <div class="md:col-span-9">
                        <label for="notice_text" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('নোটিশ / অ্যানাউন্সমেন্ট টেক্সট') }}</label>
                        <input type="text" id="notice_text" name="notice_text" value="{{ old('notice_text', $setting->notice_text) }}" placeholder="{{ __('যেমন: জরুরি মেইনটেন্যান্সের কারণে রাত ২টা থেকে ৩টা পর্যন্ত সেবা সাময়িক বন্ধ থাকতে পারে।') }}" class="w-full h-[34px] px-2.5 rounded-md border @error('notice_text') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                        @error('notice_text') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- 6. SEO & Meta Settings --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
                <i class="fas fa-magnifying-glass text-cyan-600 text-xs"></i>
                <h2 class="text-xs font-bold text-slate-800">{{ __('SEO ও মেটা তথ্য') }}</h2>
            </div>
            <div class="p-3 grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="md:col-span-2">
                    <label for="meta_title" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Meta Title') }}</label>
                    <input type="text" id="meta_title" name="meta_title" value="{{ old('meta_title', $setting->meta_title) }}" placeholder="{{ __('তিথি ডিজিটাল কমিউনিকেশন — দ্রুতগতির ফাইবার ইন্টারনেট') }}" class="w-full h-[34px] px-2.5 rounded-md border @error('meta_title') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('meta_title') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="favicon" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Favicon (ICO/PNG/WebP/SVG, সর্বোচ্চ ১MB)') }}</label>
                    <input type="file" id="favicon" name="favicon" accept=".ico,image/*" class="w-full text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border file:border-slate-300 file:text-[11px] file:font-semibold file:bg-slate-50 file:text-slate-700 hover:file:bg-slate-100">
                    @error('favicon') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    @if($setting->favicon)
                        <div class="mt-2 flex items-center gap-2">
                            <img src="{{ asset('storage/' . $setting->favicon) }}" alt="Favicon" class="h-6 w-6 rounded border border-slate-200 bg-slate-50 p-0.5 object-contain">
                            <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 cursor-pointer">
                                <input type="checkbox" name="remove_favicon" value="1" class="rounded border-slate-300">
                                <span>{{ __('মুছে ফেলুন') }}</span>
                            </label>
                        </div>
                    @endif
                </div>

                <div class="md:col-span-3">
                    <label for="meta_description" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Meta Description') }}</label>
                    <textarea id="meta_description" name="meta_description" rows="2" placeholder="{{ __('সার্চ ইঞ্জিনের জন্য সাইটের সংক্ষিপ্ত বিবরণ লিখুন...') }}" class="w-full px-2.5 py-1.5 rounded-md border @error('meta_description') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">{{ old('meta_description', $setting->meta_description) }}</textarea>
                    @error('meta_description') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- 7. About Us Info --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
                <i class="fas fa-circle-info text-cyan-600 text-xs"></i>
                <h2 class="text-xs font-bold text-slate-800">{{ __('আমাদের সম্পর্কে (About Us)') }}</h2>
            </div>
            <div class="p-3 grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label for="founded_year" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('প্রতিষ্ঠার সাল') }}</label>
                    <input type="text" id="founded_year" name="founded_year" value="{{ old('founded_year', $setting->founded_year) }}" placeholder="২০০৫" class="w-full h-[34px] px-2.5 rounded-md border @error('founded_year') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('founded_year') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="about_badge" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('অ্যাবাউট ব্যাজ') }}</label>
                    <input type="text" id="about_badge" name="about_badge" value="{{ old('about_badge', $setting->about_badge) }}" placeholder="{{ __('২০০৫ সাল থেকে বিশ্বস্ত সেবা') }}" class="w-full h-[34px] px-2.5 rounded-md border @error('about_badge') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('about_badge') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="about_title" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('অ্যাবাউট শিরোনাম') }}</label>
                    <input type="text" id="about_title" name="about_title" value="{{ old('about_title', $setting->about_title) }}" placeholder="{{ __('এক ছাদের নিচে সকল ডিজিটাল সমাধান') }}" class="w-full h-[34px] px-2.5 rounded-md border @error('about_title') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('about_title') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-3">
                    <label for="about_description" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('বিস্তারিত বিবরণ') }}</label>
                    <textarea id="about_description" name="about_description" rows="3" placeholder="{{ __('প্রতিষ্ঠানের ইতিহাস, সেবা ও লক্ষ্য সম্পর্কে লিখুন...') }}" class="w-full px-2.5 py-1.5 rounded-md border @error('about_description') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">{{ old('about_description', $setting->about_description) }}</textarea>
                    @error('about_description') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- 4. FTP Server Settings --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <i class="fas fa-server text-cyan-600 text-xs"></i>
                    <h2 class="text-xs font-bold text-slate-800">{{ __('এফটিপি সার্ভার সেটিং') }}</h2>
                </div>
                <button type="button" id="addFtpRowBtn" class="h-[28px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 text-[11px] font-semibold cursor-pointer">
                    + {{ __('সার্ভার যোগ করুন') }}
                </button>
            </div>
            <div class="p-3 space-y-3">
                <div>
                    <label for="ftp_api_url" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('FTP Cards API URL (ঐচ্ছিক)') }}</label>
                    <input type="url" id="ftp_api_url" name="ftp_api_url" value="{{ old('ftp_api_url', $setting->ftp_api_url) }}" placeholder="https://ftp.flixhub.net/api/cards" class="w-full h-[34px] px-2.5 rounded-md border @error('ftp_api_url') border-rose-500 @else border-slate-300 @enderror text-xs font-mono focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                    @error('ftp_api_url') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                @php
                    $ftpRows = old('ftp_custom_servers', $setting->ftp_custom_servers ?: []);
                    if (empty($ftpRows)) {
                        $ftpRows = [['name' => '', 'url' => '', 'category' => 'ftp', 'badge' => '']];
                    }
                @endphp
                <div id="ftpRowsWrap" class="space-y-2">
                    @foreach($ftpRows as $i => $row)
                        <div class="ftp-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                            <input type="text" name="ftp_custom_servers[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}" placeholder="{{ __('সার্ভারের নাম') }}" class="sm:col-span-3 h-[34px] px-2.5 rounded-md border border-slate-300 text-xs">
                            <input type="url" name="ftp_custom_servers[{{ $i }}][url]" value="{{ $row['url'] ?? '' }}" placeholder="https://..." class="sm:col-span-5 h-[34px] px-2.5 rounded-md border border-slate-300 text-xs font-mono">
                            <select name="ftp_custom_servers[{{ $i }}][category]" class="sm:col-span-2 h-[34px] px-2 rounded-md border border-slate-300 text-xs bg-white">
                                <option value="ftp" {{ ($row['category'] ?? 'ftp') === 'ftp' ? 'selected' : '' }}>FTP</option>
                                <option value="tv" {{ ($row['category'] ?? '') === 'tv' ? 'selected' : '' }}>LIVE TV</option>
                            </select>
                            <div class="sm:col-span-2 flex items-center gap-1.5">
                                <input type="text" name="ftp_custom_servers[{{ $i }}][badge]" value="{{ $row['badge'] ?? '' }}" placeholder="FTP" class="flex-1 min-w-0 h-[34px] px-2 rounded-md border border-slate-300 text-xs">
                                <button type="button" class="remove-row-btn h-[34px] w-[34px] rounded-md border border-rose-200 bg-rose-50 text-rose-600 text-xs cursor-pointer flex-shrink-0">&times;</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 5. Live TV & Islamic Video Settings --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <i class="fas fa-tv text-cyan-600 text-xs"></i>
                    <h2 class="text-xs font-bold text-slate-800">{{ __('লাইভ টিভি সার্ভার ও ইসলামী ভিডিও') }}</h2>
                </div>
                <button type="button" id="addTvRowBtn" class="h-[28px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 text-[11px] font-semibold cursor-pointer">
                    + {{ __('টিভি সার্ভার যোগ করুন') }}
                </button>
            </div>
            <div class="p-3 space-y-3">
                @php
                    $tvRows = old('live_tv_servers', $setting->live_tv_servers ?: []);
                    if (empty($tvRows)) {
                        $tvRows = [['label' => '', 'base_url' => '']];
                    }
                @endphp
                <div id="tvRowsWrap" class="space-y-2">
                    @foreach($tvRows as $i => $row)
                        <div class="tv-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                            <input type="text" name="live_tv_servers[{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" placeholder="Server 1" class="sm:col-span-4 h-[34px] px-2.5 rounded-md border border-slate-300 text-xs">
                            <div class="sm:col-span-8 flex items-center gap-1.5">
                                <input type="url" name="live_tv_servers[{{ $i }}][base_url]" value="{{ $row['base_url'] ?? '' }}" placeholder="http://10.99.99.99" class="flex-1 h-[34px] px-2.5 rounded-md border border-slate-300 text-xs font-mono">
                                <button type="button" class="remove-row-btn h-[34px] w-[34px] rounded-md border border-rose-200 bg-rose-50 text-rose-600 text-xs cursor-pointer flex-shrink-0">&times;</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-3 border-t border-slate-200 grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label for="youtube_channel_name" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('YouTube চ্যানেলের নাম') }}</label>
                        <input type="text" id="youtube_channel_name" name="youtube_channel_name" value="{{ old('youtube_channel_name', $setting->youtube_channel_name) }}" placeholder="Hezbut Tawheed" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 text-xs">
                    </div>
                    <div>
                        <label for="youtube_channel_url" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('YouTube চ্যানেল URL') }}</label>
                        <input type="url" id="youtube_channel_url" name="youtube_channel_url" value="{{ old('youtube_channel_url', $setting->youtube_channel_url) }}" placeholder="https://www.youtube.com/@..." class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 text-xs font-mono">
                    </div>
                    <div>
                        <label for="youtube_playlist_id" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('YouTube Upload Playlist ID') }}</label>
                        <input type="text" id="youtube_playlist_id" name="youtube_playlist_id" value="{{ old('youtube_playlist_id', $setting->youtube_playlist_id) }}" placeholder="UUSCJ8zB-CPD0H5P3R67HzCw" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 text-xs font-mono">
                    </div>
                </div>
            </div>
        </div>

        {{-- 6. Digital Services Visibility --}}
        <div class="bg-white rounded-md border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-3 py-2 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
                <i class="fas fa-toggle-on text-cyan-600 text-xs"></i>
                <h2 class="text-xs font-bold text-slate-800">{{ __('ডিজিটাল সেবা চালু / বন্ধ') }}</h2>
            </div>
            <div class="p-3 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2.5 text-xs">
                @foreach([
                    'show_ftp' => __('এফটিপি সার্ভার'),
                    'show_live_tv' => __('লাইভ টিভি'),
                    'show_music' => __('গান ও মিউজিক'),
                    'show_newspaper' => __('খবরের কাগজ'),
                    'show_islamic_video' => __('ইসলামী ভিডিও'),
                    'show_islamic_books' => __('ইসলামী বই'),
                ] as $field => $label)
                    <label class="flex items-center gap-2 p-2 rounded-md border border-slate-200 bg-slate-50/50 cursor-pointer hover:bg-slate-50">
                        <input type="checkbox" name="{{ $field }}" value="1" {{ old($field, $setting->{$field}) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                        <span class="font-semibold text-slate-700 truncate">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const picker = document.getElementById('accent_color_picker');
    const textInput = document.getElementById('accent_color');
    if (picker && textInput) {
        picker.addEventListener('input', () => { textInput.value = picker.value; });
        textInput.addEventListener('input', () => {
            if (/^#[0-9a-fA-F]{6}$/.test(textInput.value.trim())) {
                picker.value = textInput.value.trim();
            }
        });
    }

    const ftpWrap = document.getElementById('ftpRowsWrap');
    const addFtpBtn = document.getElementById('addFtpRowBtn');
    if (ftpWrap && addFtpBtn) {
        addFtpBtn.addEventListener('click', function () {
            const idx = ftpWrap.querySelectorAll('.ftp-row').length;
            const row = document.createElement('div');
            row.className = 'ftp-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-center';
            row.innerHTML =
                `<input type="text" name="ftp_custom_servers[${idx}][name]" placeholder="সার্ভারের নাম" class="sm:col-span-3 h-[34px] px-2.5 rounded-md border border-slate-300 text-xs">` +
                `<input type="url" name="ftp_custom_servers[${idx}][url]" placeholder="https://..." class="sm:col-span-5 h-[34px] px-2.5 rounded-md border border-slate-300 text-xs font-mono">` +
                `<select name="ftp_custom_servers[${idx}][category]" class="sm:col-span-2 h-[34px] px-2 rounded-md border border-slate-300 text-xs bg-white"><option value="ftp">FTP</option><option value="tv">LIVE TV</option></select>` +
                `<div class="sm:col-span-2 flex items-center gap-1.5"><input type="text" name="ftp_custom_servers[${idx}][badge]" placeholder="FTP" class="flex-1 min-w-0 h-[34px] px-2 rounded-md border border-slate-300 text-xs"><button type="button" class="remove-row-btn h-[34px] w-[34px] rounded-md border border-rose-200 bg-rose-50 text-rose-600 text-xs cursor-pointer flex-shrink-0">&times;</button></div>`;
            ftpWrap.appendChild(row);
        });
    }

    const tvWrap = document.getElementById('tvRowsWrap');
    const addTvBtn = document.getElementById('addTvRowBtn');
    if (tvWrap && addTvBtn) {
        addTvBtn.addEventListener('click', function () {
            const idx = tvWrap.querySelectorAll('.tv-row').length;
            const row = document.createElement('div');
            row.className = 'tv-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-center';
            row.innerHTML =
                `<input type="text" name="live_tv_servers[${idx}][label]" placeholder="Server ${idx + 1}" class="sm:col-span-4 h-[34px] px-2.5 rounded-md border border-slate-300 text-xs">` +
                `<div class="sm:col-span-8 flex items-center gap-1.5"><input type="url" name="live_tv_servers[${idx}][base_url]" placeholder="http://10.99.99.99" class="flex-1 h-[34px] px-2.5 rounded-md border border-slate-300 text-xs font-mono"><button type="button" class="remove-row-btn h-[34px] w-[34px] rounded-md border border-rose-200 bg-rose-50 text-rose-600 text-xs cursor-pointer flex-shrink-0">&times;</button></div>`;
            tvWrap.appendChild(row);
        });
    }

    const slidesWrap = document.getElementById('heroSlidesWrap');
    const addSlideBtn = document.getElementById('addSlideRowBtn');
    const reindexSlides = () => {
        if (!slidesWrap) return;
        slidesWrap.querySelectorAll('.slide-row').forEach((row, idx) => {
            const label = row.querySelector('.slide-number');
            if (label) label.textContent = 'স্লাইড #' + (idx + 1);
            row.querySelectorAll('[name]').forEach((el) => {
                el.name = el.name.replace(/^hero_slides\[\d+\]/, `hero_slides[${idx}]`);
            });
        });
    };

    if (slidesWrap && addSlideBtn) {
        addSlideBtn.addEventListener('click', function () {
            const idx = slidesWrap.querySelectorAll('.slide-row').length;
            if (idx >= 10) return;
            const row = document.createElement('div');
            row.className = 'slide-row p-3 rounded-md border border-slate-200 bg-slate-50/40 space-y-2.5';
            row.innerHTML =
                `<div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200/80">` +
                    `<span class="slide-number text-[11px] font-bold text-slate-700">স্লাইড #${idx + 1}</span>` +
                    `<div class="flex items-center gap-3">` +
                        `<label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 cursor-pointer"><input type="checkbox" name="hero_slides[${idx}][is_active]" value="1" checked class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500"><span>সক্রিয়</span></label>` +
                        `<button type="button" class="remove-slide-btn h-[26px] px-2 rounded-md border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 text-[11px] font-semibold cursor-pointer">মুছুন</button>` +
                    `</div>` +
                `</div>` +
                `<div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">` +
                    `<div><label class="block text-[11px] font-semibold text-slate-700 mb-1">ব্যাজ টেক্সট</label><input type="text" name="hero_slides[${idx}][badge]" placeholder="যেমন: রেফারেল অফার" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 bg-white text-xs"></div>` +
                    `<div><label class="block text-[11px] font-semibold text-slate-700 mb-1">শিরোনাম (১ম লাইন)</label><input type="text" name="hero_slides[${idx}][title_line1]" placeholder="যেমন: বন্ধুদের রেফার করুন" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 bg-white text-xs"></div>` +
                    `<div><label class="block text-[11px] font-semibold text-slate-700 mb-1">হাইলাইট শিরোনাম (রঙিন লাইন)</label><input type="text" name="hero_slides[${idx}][title_highlight]" placeholder="যেমন: ২০০ টাকা ক্যাশ পান" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 bg-white text-xs"></div>` +
                `</div>` +
                `<div><label class="block text-[11px] font-semibold text-slate-700 mb-1">সংক্ষিপ্ত বিবরণ</label><textarea name="hero_slides[${idx}][description]" rows="2" placeholder="স্লাইডের সংক্ষিপ্ত বিবরণ লিখুন..." class="w-full px-2.5 py-1.5 rounded-md border border-slate-300 bg-white text-xs"></textarea></div>` +
                `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">` +
                    `<div><label class="block text-[11px] font-semibold text-slate-700 mb-1">প্রাইমারি বাটন টেক্সট</label><input type="text" name="hero_slides[${idx}][primary_btn_text]" placeholder="যেমন: সংযোগ নিন" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 bg-white text-xs"></div>` +
                    `<div><label class="block text-[11px] font-semibold text-slate-700 mb-1">প্রাইমারি বাটন লিংক</label><input type="text" name="hero_slides[${idx}][primary_btn_url]" placeholder="/new-connection" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 bg-white text-xs font-mono"></div>` +
                    `<div><label class="block text-[11px] font-semibold text-slate-700 mb-1">সেকেন্ডারি বাটন টেক্সট</label><input type="text" name="hero_slides[${idx}][secondary_btn_text]" placeholder="ঐচ্ছিক" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 bg-white text-xs"></div>` +
                    `<div><label class="block text-[11px] font-semibold text-slate-700 mb-1">সেকেন্ডারি বাটন লিংক</label><input type="text" name="hero_slides[${idx}][secondary_btn_url]" placeholder="/packages" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300 bg-white text-xs font-mono"></div>` +
                `</div>` +
                `<div><label class="block text-[11px] font-semibold text-slate-700 mb-1">স্লাইড ছবি (JPG/PNG/WebP, সর্বোচ্চ ৪MB)</label><input type="file" name="hero_slides[${idx}][image]" accept="image/*" class="w-full text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border file:border-slate-300 file:text-[11px] file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100"><input type="hidden" name="hero_slides[${idx}][existing_image]" value=""></div>`;
            slidesWrap.appendChild(row);
        });
    }

    document.addEventListener('click', function (e) {
        const slideBtn = e.target.closest('.remove-slide-btn');
        if (slideBtn) {
            const slideRow = slideBtn.closest('.slide-row');
            if (slideRow && slideRow.parentElement && slideRow.parentElement.children.length > 1) {
                slideRow.remove();
                reindexSlides();
            }
            return;
        }
        const btn = e.target.closest('.remove-row-btn');
        if (!btn) return;
        const row = btn.closest('.ftp-row, .tv-row');
        if (row && row.parentElement && row.parentElement.children.length > 1) {
            row.remove();
        }
    });
});
</script>
@endpush
