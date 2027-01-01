@extends('tenant.layouts.app')

@section('title', __('Tenant Portal Settings') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
<style>
    .portal-upload-card {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        padding: 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }
    .portal-upload-preview {
        width: 84px;
        height: 64px;
        border-radius: 8px;
        border: 1px dashed #cbd5e1;
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
        padding: 4px;
    }
    .portal-upload-preview.is-dark {
        background: #0f172a;
        border-color: #334155;
    }
    .portal-upload-preview.is-square {
        width: 64px;
        height: 64px;
    }
    .portal-upload-preview.is-slide {
        width: 148px;
        height: 86px;
    }
    .portal-upload-preview img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        display: block;
    }
    .portal-file-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 30px;
        padding: 0 11px;
        border-radius: 6px;
        border: 1px solid #0891b2;
        background: #ecfeff;
        color: #0e7490;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .portal-file-btn:hover {
        background: #cffafe;
    }
    .portal-file-input {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        border: 0;
    }
</style>
@endpush

@section('content')
@php
    $heroSlidesData = old('hero_slides', $setting->hero_slides ?: []);
    if (empty($heroSlidesData)) {
        $heroSlidesData = [[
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

    $ftpRows = old('ftp_custom_servers', $setting->ftp_custom_servers ?: []);
    if (empty($ftpRows)) {
        $ftpRows = [['name' => '', 'url' => '', 'category' => 'ftp', 'badge' => '']];
    }

    $tvRows = old('live_tv_servers', $setting->live_tv_servers ?: []);
    if (empty($tvRows)) {
        $tvRows = [['label' => '', 'base_url' => '']];
    }

    $supportNumberRows = old('support_numbers', $setting->support_numbers ?: []);
    if (empty($supportNumberRows)) {
        $supportNumberRows = [['label' => '', 'phone' => '']];
    }

    $activeSlideCount = collect($setting->hero_slides ?? [])->filter(fn ($s) => is_array($s) && !empty($s['is_active']))->count();
    $ftpCount = collect($setting->ftp_custom_servers ?? [])->filter(fn ($r) => is_array($r) && !empty($r['url']))->count();
    $tvCount = collect($setting->live_tv_servers ?? [])->filter(fn ($r) => is_array($r) && !empty($r['base_url']))->count();
    $activeServiceCount = collect([
        $setting->show_ftp,
        $setting->show_live_tv,
        $setting->show_music,
        $setting->show_newspaper,
        $setting->show_islamic_video,
        $setting->show_islamic_books,
    ])->filter()->count();

    // Auto-select tab that contains validation errors
    $initialTab = 'branding';
    if ($errors->any()) {
        $keys = $errors->keys();
        foreach ($keys as $key) {
            if (str_starts_with($key, 'hero_slides')) {
                $initialTab = 'slider';
                break;
            }
            if (in_array($key, ['portal_phone', 'portal_email', 'portal_address', 'footer_description', 'facebook_url', 'whatsapp_number', 'messenger_url', 'youtube_url', 'google_map_embed_url', 'office_hours'], true) || str_starts_with($key, 'support_numbers')) {
                $initialTab = 'contact';
                break;
            }
            if (in_array($key, ['founded_year', 'about_badge', 'about_title', 'about_description', 'notice_enabled', 'notice_text', 'meta_title', 'meta_description'], true)) {
                $initialTab = 'about';
                break;
            }
            if (str_starts_with($key, 'ftp_') || str_starts_with($key, 'live_tv_') || str_starts_with($key, 'youtube_')) {
                $initialTab = 'services';
                break;
            }
        }
    }
@endphp

<div class="space-y-3" x-data="{ activeTab: @js($initialTab) }">

    {{-- 1. TOP HEADER BAR (AGENTS.md Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm flex-shrink-0">
                <i class="fas fa-globe"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Tenant Portal Settings') }}</h1>
        </div>
        <div class="grid {{ ($canEditPortal ?? false) ? 'grid-cols-2' : 'grid-cols-1' }} sm:flex sm:items-center gap-1.5">
            <a href="{{ url('/') }}" target="_blank" rel="noopener noreferrer" class="h-[32px] sm:h-[34px] py-0 px-2.5 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-external-link-alt text-slate-500 text-[11px]"></i>
                <span class="truncate">{{ __('View Portal') }}</span>
            </a>
            @if($canEditPortal ?? false)
                <button type="submit" form="portalSettingsForm" class="h-[32px] sm:h-[34px] py-0 px-3 sm:px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-floppy-disk text-[11px]"></i>
                    <span class="truncate">{{ __('Save Settings') }}</span>
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="px-3 py-2 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold flex items-center gap-2">
            <i class="fas fa-check-circle"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- 2. KPI SUMMARY STRIP (6 Cards - AGENTS.md Rule) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Hero Slides') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 leading-tight block">{{ $activeSlideCount }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-images"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Header Logo') }}</span>
                <span class="text-[13px] font-bold font-mono {{ $setting->portal_logo ? 'text-emerald-600' : 'text-amber-600' }} leading-tight block truncate">
                    {{ $setting->portal_logo ? __('Uploaded') : __('Default') }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border {{ $setting->portal_logo ? 'border-emerald-200 bg-emerald-50 text-emerald-600' : 'border-amber-200 bg-amber-50 text-amber-600' }} flex items-center justify-center flex-shrink-0">
                <i class="fas fa-image"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('FTP Servers') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-800 leading-tight block">{{ $ftpCount > 0 ? $ftpCount : ($setting->ftp_api_url ? 'API' : '0') }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-server"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Live TV Sources') }}</span>
                <span class="text-[13px] font-bold font-mono text-blue-700 leading-tight block">{{ $tvCount }}</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-blue-200 bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-tv"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Active Services') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 leading-tight block">{{ $activeServiceCount }}/6</span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-toggle-on"></i>
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Notice Bar') }}</span>
                <span class="text-[13px] font-bold font-mono {{ $setting->notice_enabled ? 'text-emerald-600' : 'text-slate-500' }} leading-tight block">
                    {{ $setting->notice_enabled ? __('Active') : __('Off') }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border {{ $setting->notice_enabled ? 'border-emerald-200 bg-emerald-50 text-emerald-600' : 'border-slate-200 bg-slate-50 text-slate-400' }} flex items-center justify-center flex-shrink-0">
                <i class="fas fa-bullhorn"></i>
            </div>
        </div>
    </div>

    {{-- 3. NAVIGATION TABS (Matches Company Profile) --}}
    <div class="flex items-center gap-1 border-b border-slate-200 bg-white px-3 pt-2 rounded-t-xl overflow-x-auto">
        <button type="button" @click="activeTab = 'branding'"
                class="h-[36px] px-3.5 text-xs font-semibold rounded-t-lg transition border-b-2 cursor-pointer flex items-center gap-1.5 whitespace-nowrap"
                :class="activeTab === 'branding' ? 'border-cyan-600 text-cyan-700 bg-cyan-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50'">
            <i class="fas fa-palette text-xs"></i>
            <span>{{ __('1. Branding & Logos') }}</span>
        </button>
        <button type="button" @click="activeTab = 'slider'"
                class="h-[36px] px-3.5 text-xs font-semibold rounded-t-lg transition border-b-2 cursor-pointer flex items-center gap-1.5 whitespace-nowrap"
                :class="activeTab === 'slider' ? 'border-cyan-600 text-cyan-700 bg-cyan-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50'">
            <i class="fas fa-images text-xs"></i>
            <span>{{ __('2. Hero Slider') }}</span>
        </button>
        <button type="button" @click="activeTab = 'contact'"
                class="h-[36px] px-3.5 text-xs font-semibold rounded-t-lg transition border-b-2 cursor-pointer flex items-center gap-1.5 whitespace-nowrap"
                :class="activeTab === 'contact' ? 'border-cyan-600 text-cyan-700 bg-cyan-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50'">
            <i class="fas fa-address-book text-xs"></i>
            <span>{{ __('3. Contact, Social & Map') }}</span>
        </button>
        <button type="button" @click="activeTab = 'about'"
                class="h-[36px] px-3.5 text-xs font-semibold rounded-t-lg transition border-b-2 cursor-pointer flex items-center gap-1.5 whitespace-nowrap"
                :class="activeTab === 'about' ? 'border-cyan-600 text-cyan-700 bg-cyan-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50'">
            <i class="fas fa-circle-info text-xs"></i>
            <span>{{ __('4. About Us & SEO') }}</span>
        </button>
        <button type="button" @click="activeTab = 'services'"
                class="h-[36px] px-3.5 text-xs font-semibold rounded-t-lg transition border-b-2 cursor-pointer flex items-center gap-1.5 whitespace-nowrap"
                :class="activeTab === 'services' ? 'border-cyan-600 text-cyan-700 bg-cyan-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50'">
            <i class="fas fa-server text-xs"></i>
            <span>{{ __('5. Services & Media') }}</span>
        </button>
    </div>

    {{-- 4. MAIN FORM --}}
    <form id="portalSettingsForm" action="{{ route('tenant.settings.portal.update') }}" method="POST" enctype="multipart/form-data" novalidate class="space-y-0">
        @csrf
        <fieldset @disabled(!($canEditPortal ?? false)) class="space-y-0">

        {{-- TAB 1: BRANDING & LOGOS --}}
        <div x-show="activeTab === 'branding'" x-cloak class="bg-white p-4 sm:p-5 rounded-b-xl border border-t-0 border-slate-200 shadow-xs space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="brand_name_bn" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Bengali Brand Name') }}</label>
                    <input type="text" id="brand_name_bn" name="brand_name_bn" value="{{ old('brand_name_bn', $setting->brand_name_bn) }}" placeholder="{{ __('e.g. Tithi Digital Communication') }}" class="h-[34px] w-full bg-slate-50 border @error('brand_name_bn') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Displayed in portal headings, hero text, and footer.') }}</span>
                    @error('brand_name_bn') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tagline" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Portal Tagline') }}</label>
                    <input type="text" id="tagline" name="tagline" value="{{ old('tagline', $setting->tagline) }}" placeholder="{{ __('High-speed fiber broadband internet') }}" class="h-[34px] w-full bg-slate-50 border @error('tagline') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Short slogan displayed across the public portal.') }}</span>
                    @error('tagline') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="accent_color" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Primary Accent Color') }}</label>
                    <div class="flex items-center gap-2">
                        <input type="color" id="accent_color_picker" value="{{ old('accent_color', $setting->accent_color ?: '#fdbc1f') }}" class="h-[34px] w-11 p-0.5 rounded-lg border border-slate-200 bg-white cursor-pointer flex-shrink-0">
                        <input type="text" id="accent_color" name="accent_color" value="{{ old('accent_color', $setting->accent_color ?: '#fdbc1f') }}" placeholder="#fdbc1f" class="flex-1 h-[34px] bg-slate-50 border @error('accent_color') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    </div>
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Used for buttons, badges, and highlights.') }}</span>
                    @error('accent_color') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Clear Framed Upload Cards --}}
            <div class="pt-4 border-t border-slate-100 grid grid-cols-1 lg:grid-cols-3 gap-4">
                {{-- Header / Bengali Logo --}}
                <div class="portal-upload-card">
                    <div class="portal-upload-preview" data-preview-box="portal_logo">
                        @if($setting->portal_logo)
                            <img src="{{ asset('storage/' . $setting->portal_logo) }}" alt="{{ __('Header Logo') }}" data-preview-img>
                        @else
                            <div class="text-center text-slate-400" data-preview-empty>
                                <i class="fas fa-image text-lg block mb-0.5"></i>
                                <span class="text-[9px] font-bold uppercase">{{ __('No Image') }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <span class="text-xs font-bold text-slate-800 block">{{ __('Header / Bengali Logo') }}</span>
                        <span class="text-[10px] text-slate-500 block leading-snug">{{ __('Transparent PNG, JPG, WebP, or SVG (Max 2MB).') }}</span>
                        <div class="flex flex-wrap items-center gap-2 pt-0.5">
                            <label class="portal-file-btn">
                                <i class="fas fa-upload text-[10px]"></i>
                                <span>{{ __('Choose File') }}</span>
                                <input type="file" id="portal_logo" name="portal_logo" accept="image/*" class="portal-file-input" data-preview-target="portal_logo">
                            </label>
                            @if($setting->portal_logo)
                                <label class="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-600 cursor-pointer">
                                    <input type="checkbox" name="remove_portal_logo" value="1" class="rounded border-slate-300">
                                    <span>{{ __('Remove') }}</span>
                                </label>
                            @endif
                        </div>
                        <span class="text-[10px] text-slate-400 font-mono truncate block" data-file-name="portal_logo"></span>
                        @error('portal_logo') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Footer Logo --}}
                <div class="portal-upload-card">
                    <div class="portal-upload-preview is-dark" data-preview-box="footer_logo">
                        @if($setting->footer_logo)
                            <img src="{{ asset('storage/' . $setting->footer_logo) }}" alt="{{ __('Footer Logo') }}" data-preview-img>
                        @else
                            <div class="text-center text-slate-400" data-preview-empty>
                                <i class="fas fa-image text-lg block mb-0.5"></i>
                                <span class="text-[9px] font-bold uppercase">{{ __('No Image') }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <span class="text-xs font-bold text-slate-800 block">{{ __('Footer Logo') }}</span>
                        <span class="text-[10px] text-slate-500 block leading-snug">{{ __('Dark-background friendly logo (Max 2MB).') }}</span>
                        <div class="flex flex-wrap items-center gap-2 pt-0.5">
                            <label class="portal-file-btn">
                                <i class="fas fa-upload text-[10px]"></i>
                                <span>{{ __('Choose File') }}</span>
                                <input type="file" id="footer_logo" name="footer_logo" accept="image/*" class="portal-file-input" data-preview-target="footer_logo">
                            </label>
                            @if($setting->footer_logo)
                                <label class="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-600 cursor-pointer">
                                    <input type="checkbox" name="remove_footer_logo" value="1" class="rounded border-slate-300">
                                    <span>{{ __('Remove') }}</span>
                                </label>
                            @endif
                        </div>
                        <span class="text-[10px] text-slate-400 font-mono truncate block" data-file-name="footer_logo"></span>
                        @error('footer_logo') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Browser Favicon --}}
                <div class="portal-upload-card">
                    <div class="portal-upload-preview is-square" data-preview-box="favicon">
                        @if($setting->favicon)
                            <img src="{{ asset('storage/' . $setting->favicon) }}" alt="{{ __('Browser Favicon') }}" data-preview-img>
                        @else
                            <div class="text-center text-slate-400" data-preview-empty>
                                <i class="fas fa-globe text-lg block mb-0.5"></i>
                                <span class="text-[9px] font-bold uppercase">{{ __('No Image') }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <span class="text-xs font-bold text-slate-800 block">{{ __('Browser Favicon') }}</span>
                        <span class="text-[10px] text-slate-500 block leading-snug">{{ __('Square ICO, PNG, WebP, or SVG (Max 1MB).') }}</span>
                        <div class="flex flex-wrap items-center gap-2 pt-0.5">
                            <label class="portal-file-btn">
                                <i class="fas fa-upload text-[10px]"></i>
                                <span>{{ __('Choose File') }}</span>
                                <input type="file" id="favicon" name="favicon" accept=".ico,image/*" class="portal-file-input" data-preview-target="favicon">
                            </label>
                            @if($setting->favicon)
                                <label class="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-600 cursor-pointer">
                                    <input type="checkbox" name="remove_favicon" value="1" class="rounded border-slate-300">
                                    <span>{{ __('Remove') }}</span>
                                </label>
                            @endif
                        </div>
                        <span class="text-[10px] text-slate-400 font-mono truncate block" data-file-name="favicon"></span>
                        @error('favicon') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 2: HERO SLIDER --}}
        <div x-show="activeTab === 'slider'" x-cloak class="bg-white p-4 sm:p-5 rounded-b-xl border border-t-0 border-slate-200 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-xs font-bold text-slate-800">{{ __('Homepage Hero Slides') }}</h2>
                    <p class="text-[11px] text-slate-500">{{ __('Add up to 10 slides for the homepage carousel.') }}</p>
                </div>
                <button type="button" id="addSlideRowBtn" class="h-[32px] px-3 rounded-lg bg-cyan-50 hover:bg-cyan-100 border border-cyan-200 text-cyan-700 text-xs font-semibold cursor-pointer inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i class="fas fa-plus text-[10px]"></i>
                    <span>{{ __('Add Slide') }}</span>
                </button>
            </div>

            <div id="heroSlidesWrap" class="space-y-3">
                @foreach($heroSlidesData as $i => $slide)
                    @php
                        $slideImage = $slide['image'] ?? ($slide['existing_image'] ?? '');
                    @endphp
                    <div class="slide-row p-3.5 rounded-lg border border-slate-200 bg-slate-50/50 space-y-3">
                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200/80">
                            <span class="slide-number text-xs font-bold text-slate-800">{{ __('Slide') }} #{{ $i + 1 }}</span>
                            <div class="flex items-center gap-3">
                                <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="hero_slides[{{ $i }}][is_active]" value="1" {{ !isset($slide['is_active']) || $slide['is_active'] ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                                    <span>{{ __('Active') }}</span>
                                </label>
                                <button type="button" class="remove-slide-btn h-[28px] px-2.5 rounded-md border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 text-[11px] font-semibold cursor-pointer">
                                    <i class="fas fa-trash-alt text-[10px] mr-1"></i>{{ __('Remove') }}
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Badge Text') }}</label>
                                <input type="text" name="hero_slides[{{ $i }}][badge]" value="{{ $slide['badge'] ?? '' }}" placeholder="{{ __('e.g. Referral Offer') }}" class="h-[34px] w-full bg-white border border-slate-200 rounded-lg text-xs px-3 focus:border-cyan-500 focus:outline-hidden">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Title (Line 1)') }}</label>
                                <input type="text" name="hero_slides[{{ $i }}][title_line1]" value="{{ $slide['title_line1'] ?? '' }}" placeholder="{{ __('e.g. Refer your friends') }}" class="h-[34px] w-full bg-white border border-slate-200 rounded-lg text-xs px-3 focus:border-cyan-500 focus:outline-hidden">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Highlight Title (Colored)') }}</label>
                                <input type="text" name="hero_slides[{{ $i }}][title_highlight]" value="{{ $slide['title_highlight'] ?? '' }}" placeholder="{{ __('e.g. Earn 200 Tk Cash') }}" class="h-[34px] w-full bg-white border border-slate-200 rounded-lg text-xs px-3 focus:border-cyan-500 focus:outline-hidden">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Short Description') }}</label>
                            <textarea name="hero_slides[{{ $i }}][description]" rows="2" placeholder="{{ __('Write a short description for this slide...') }}" class="w-full bg-white border border-slate-200 rounded-lg text-xs px-3 py-2 focus:border-cyan-500 focus:outline-hidden">{{ $slide['description'] ?? '' }}</textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Primary Button Text') }}</label>
                                <input type="text" name="hero_slides[{{ $i }}][primary_btn_text]" value="{{ $slide['primary_btn_text'] ?? '' }}" placeholder="{{ __('e.g. Get Connection') }}" class="h-[34px] w-full bg-white border border-slate-200 rounded-lg text-xs px-3 focus:border-cyan-500 focus:outline-hidden">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Primary Button URL') }}</label>
                                <input type="text" name="hero_slides[{{ $i }}][primary_btn_url]" value="{{ $slide['primary_btn_url'] ?? '' }}" placeholder="/new-connection" class="h-[34px] w-full bg-white border border-slate-200 rounded-lg text-xs font-mono px-3 focus:border-cyan-500 focus:outline-hidden">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Secondary Button Text') }}</label>
                                <input type="text" name="hero_slides[{{ $i }}][secondary_btn_text]" value="{{ $slide['secondary_btn_text'] ?? '' }}" placeholder="{{ __('Optional') }}" class="h-[34px] w-full bg-white border border-slate-200 rounded-lg text-xs px-3 focus:border-cyan-500 focus:outline-hidden">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Secondary Button URL') }}</label>
                                <input type="text" name="hero_slides[{{ $i }}][secondary_btn_url]" value="{{ $slide['secondary_btn_url'] ?? '' }}" placeholder="/packages" class="h-[34px] w-full bg-white border border-slate-200 rounded-lg text-xs font-mono px-3 focus:border-cyan-500 focus:outline-hidden">
                            </div>
                        </div>

                        <div class="portal-upload-card bg-white">
                            <div class="portal-upload-preview is-slide" data-preview-box="slide_{{ $i }}">
                                @if(!empty($slideImage))
                                    <img src="{{ asset('storage/' . $slideImage) }}" alt="{{ __('Slide') }} {{ $i + 1 }}" data-preview-img>
                                @else
                                    <div class="text-center text-slate-400" data-preview-empty>
                                        <i class="fas fa-image text-xl block mb-0.5"></i>
                                        <span class="text-[9px] font-bold uppercase">{{ __('No Image') }}</span>
                                    </div>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0 space-y-1.5">
                                <span class="text-xs font-bold text-slate-800 block">{{ __('Slide Image') }}</span>
                                <span class="text-[10px] text-slate-500 block">{{ __('JPG, PNG, or WebP recommended (Max 4MB).') }}</span>
                                <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                    <label class="portal-file-btn">
                                        <i class="fas fa-upload text-[10px]"></i>
                                        <span>{{ __('Choose File') }}</span>
                                        <input type="file" name="hero_slides[{{ $i }}][image]" accept="image/*" class="portal-file-input" data-preview-target="slide_{{ $i }}">
                                    </label>
                                    <input type="hidden" name="hero_slides[{{ $i }}][existing_image]" value="{{ $slideImage }}">
                                    @if(!empty($slideImage))
                                        <label class="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-600 cursor-pointer">
                                            <input type="checkbox" name="hero_slides[{{ $i }}][remove_image]" value="1" class="rounded border-slate-300">
                                            <span>{{ __('Remove Image') }}</span>
                                        </label>
                                    @endif
                                </div>
                                <span class="text-[10px] text-slate-400 font-mono truncate block" data-file-name="slide_{{ $i }}"></span>
                                @error("hero_slides.$i.image") <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- TAB 3: CONTACT, SOCIAL & MAP --}}
        <div x-show="activeTab === 'contact'" x-cloak class="bg-white p-4 sm:p-5 rounded-b-xl border border-t-0 border-slate-200 shadow-xs space-y-5">
            <div>
                <h2 class="text-xs font-bold text-slate-800 mb-3">{{ __('Contact & Footer Information') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="portal_phone" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Helpline Phone') }}</label>
                        <input type="text" id="portal_phone" name="portal_phone" value="{{ old('portal_phone', $setting->portal_phone) }}" placeholder="{{ $tenant->phone ?: '01XXXXXXXXX' }}" class="h-[34px] w-full bg-slate-50 border @error('portal_phone') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('portal_phone') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="portal_email" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Support Email') }}</label>
                        <input type="email" id="portal_email" name="portal_email" value="{{ old('portal_email', $setting->portal_email) }}" placeholder="{{ $tenant->email ?: 'support@example.com' }}" class="h-[34px] w-full bg-slate-50 border @error('portal_email') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('portal_email') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="portal_address" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Office Address') }}</label>
                        <input type="text" id="portal_address" name="portal_address" value="{{ old('portal_address', $setting->portal_address) }}" placeholder="{{ $tenant->address ?: '' }}" class="h-[34px] w-full bg-slate-50 border @error('portal_address') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('portal_address') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-3">
                        <label for="footer_description" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Footer Short Description') }}</label>
                        <textarea id="footer_description" name="footer_description" rows="2" placeholder="{{ __('Fast fiber broadband, stable connection, and 24/7 reliable support.') }}" class="w-full bg-slate-50 border @error('footer_description') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 py-2 focus:bg-white focus:border-cyan-500 focus:outline-hidden">{{ old('footer_description', $setting->footer_description) }}</textarea>
                        @error('footer_description') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-xs font-bold text-slate-800">{{ __('Support & Helpline Numbers') }}</h2>
                        <p class="text-[11px] text-slate-500">{{ __('Add multiple named numbers for support, billing, sales, and complaints.') }}</p>
                    </div>
                    <button type="button" id="addSupportNumBtn" class="h-[30px] px-3 rounded-lg bg-cyan-50 hover:bg-cyan-100 border border-cyan-200 text-cyan-700 text-[11px] font-semibold cursor-pointer">
                        + {{ __('Add Number') }}
                    </button>
                </div>
                <div id="supportNumbersWrap" class="space-y-2">
                    @foreach($supportNumberRows as $i => $row)
                        <div class="support-num-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                            <input type="text" name="support_numbers[{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" placeholder="{{ __('e.g. Billing / Support / Sales') }}" class="sm:col-span-5 h-[34px] bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <div class="sm:col-span-7 flex items-center gap-1.5">
                                <input type="text" name="support_numbers[{{ $i }}][phone]" value="{{ $row['phone'] ?? '' }}" placeholder="01XXXXXXXXX" class="flex-1 h-[34px] bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                <button type="button" class="remove-row-btn h-[34px] w-[34px] rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 text-sm cursor-pointer flex-shrink-0">&times;</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <h2 class="text-xs font-bold text-slate-800 mb-3">{{ __('Social Media & Messaging') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label for="facebook_url" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Facebook Page URL') }}</label>
                        <input type="url" id="facebook_url" name="facebook_url" value="{{ old('facebook_url', $setting->facebook_url) }}" placeholder="https://facebook.com/..." class="h-[34px] w-full bg-slate-50 border @error('facebook_url') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('facebook_url') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="whatsapp_number" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('WhatsApp Number') }}</label>
                        <input type="text" id="whatsapp_number" name="whatsapp_number" value="{{ old('whatsapp_number', $setting->whatsapp_number) }}" placeholder="8801XXXXXXXXX" class="h-[34px] w-full bg-slate-50 border @error('whatsapp_number') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('whatsapp_number') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="messenger_url" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Messenger Link') }}</label>
                        <input type="url" id="messenger_url" name="messenger_url" value="{{ old('messenger_url', $setting->messenger_url) }}" placeholder="https://m.me/..." class="h-[34px] w-full bg-slate-50 border @error('messenger_url') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('messenger_url') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="youtube_url" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('YouTube Channel Link') }}</label>
                        <input type="url" id="youtube_url" name="youtube_url" value="{{ old('youtube_url', $setting->youtube_url) }}" placeholder="https://youtube.com/@..." class="h-[34px] w-full bg-slate-50 border @error('youtube_url') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('youtube_url') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <h2 class="text-xs font-bold text-slate-800 mb-3">{{ __('Location & Office Hours') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label for="google_map_embed_url" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Google Map Embed URL') }}</label>
                        <input type="url" id="google_map_embed_url" name="google_map_embed_url" value="{{ old('google_map_embed_url', $setting->google_map_embed_url) }}" placeholder="https://www.google.com/maps/embed?..." class="h-[34px] w-full bg-slate-50 border @error('google_map_embed_url') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('google_map_embed_url') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="office_hours" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Office Hours') }}</label>
                        <input type="text" id="office_hours" name="office_hours" value="{{ old('office_hours', $setting->office_hours) }}" placeholder="{{ __('e.g. Sat - Thu, 9 AM - 9 PM') }}" class="h-[34px] w-full bg-slate-50 border @error('office_hours') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('office_hours') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 4: ABOUT US & SEO --}}
        <div x-show="activeTab === 'about'" x-cloak class="bg-white p-4 sm:p-5 rounded-b-xl border border-t-0 border-slate-200 shadow-xs space-y-5">
            <div>
                <h2 class="text-xs font-bold text-slate-800 mb-3">{{ __('About Us Page') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="founded_year" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Founded Year') }}</label>
                        <input type="text" id="founded_year" name="founded_year" value="{{ old('founded_year', $setting->founded_year) }}" placeholder="2005" class="h-[34px] w-full bg-slate-50 border @error('founded_year') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('founded_year') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="about_badge" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('About Badge') }}</label>
                        <input type="text" id="about_badge" name="about_badge" value="{{ old('about_badge', $setting->about_badge) }}" placeholder="{{ __('e.g. Trusted service since 2005') }}" class="h-[34px] w-full bg-slate-50 border @error('about_badge') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('about_badge') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="about_title" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('About Title') }}</label>
                        <input type="text" id="about_title" name="about_title" value="{{ old('about_title', $setting->about_title) }}" placeholder="{{ __('e.g. All digital solutions under one roof') }}" class="h-[34px] w-full bg-slate-50 border @error('about_title') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('about_title') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-3">
                        <label for="about_description" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('About Description') }}</label>
                        <textarea id="about_description" name="about_description" rows="3" placeholder="{{ __('Write your company history, services, and mission...') }}" class="w-full bg-slate-50 border @error('about_description') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 py-2 focus:bg-white focus:border-cyan-500 focus:outline-hidden">{{ old('about_description', $setting->about_description) }}</textarea>
                        @error('about_description') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <h2 class="text-xs font-bold text-slate-800 mb-3">{{ __('Announcement / Notice Bar') }}</h2>
                <div style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; width: 100%;">
                    <div style="flex: 0 0 210px;">
                        <label class="flex items-center gap-2 h-[34px] px-3 rounded-lg border border-slate-200 bg-slate-50 cursor-pointer hover:bg-slate-100 text-xs font-semibold text-slate-700 whitespace-nowrap">
                            <input type="checkbox" name="notice_enabled" value="1" {{ old('notice_enabled', $setting->notice_enabled) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                            <span>{{ __('Enable Notice Bar') }}</span>
                        </label>
                    </div>
                    <div style="flex: 1 1 320px; min-width: 0;">
                        <label for="notice_text" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Notice Text') }}</label>
                        <input type="text" id="notice_text" name="notice_text" value="{{ old('notice_text', $setting->notice_text) }}" placeholder="{{ __('e.g. Scheduled maintenance tonight from 2 AM to 3 AM.') }}" style="width: 100%;" class="h-[34px] bg-slate-50 border @error('notice_text') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('notice_text') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <h2 class="text-xs font-bold text-slate-800 mb-3">{{ __('SEO & Meta Information') }}</h2>
                <div class="space-y-3">
                    <div>
                        <label for="meta_title" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Meta Title') }}</label>
                        <input type="text" id="meta_title" name="meta_title" value="{{ old('meta_title', $setting->meta_title) }}" placeholder="{{ __('e.g. Tithi Digital Communication') }}" class="h-[34px] w-full bg-slate-50 border @error('meta_title') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('meta_title') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="meta_description" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Meta Description') }}</label>
                        <textarea id="meta_description" name="meta_description" rows="2" placeholder="{{ __('Short description for search engines...') }}" class="w-full bg-slate-50 border @error('meta_description') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 py-2 focus:bg-white focus:border-cyan-500 focus:outline-hidden">{{ old('meta_description', $setting->meta_description) }}</textarea>
                        @error('meta_description') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 5: DIGITAL SERVICES & MEDIA --}}
        <div x-show="activeTab === 'services'" x-cloak class="bg-white p-4 sm:p-5 rounded-b-xl border border-t-0 border-slate-200 shadow-xs space-y-5">
            {{-- FTP Servers --}}
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h2 class="text-xs font-bold text-slate-800">{{ __('FTP Server Settings') }}</h2>
                    <button type="button" id="addFtpRowBtn" class="h-[30px] px-3 rounded-lg bg-cyan-50 hover:bg-cyan-100 border border-cyan-200 text-cyan-700 text-[11px] font-semibold cursor-pointer">
                        + {{ __('Add Server') }}
                    </button>
                </div>
                <div class="space-y-3">
                    <div>
                        <label for="ftp_api_url" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('FTP Cards API URL (Optional)') }}</label>
                        <input type="url" id="ftp_api_url" name="ftp_api_url" value="{{ old('ftp_api_url', $setting->ftp_api_url) }}" placeholder="https://ftp.flixhub.net/api/cards" class="h-[34px] w-full bg-slate-50 border @error('ftp_api_url') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs font-mono px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                        @error('ftp_api_url') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <span class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">{{ __('Custom FTP / Media Servers') }}</span>
                        <div id="ftpRowsWrap" class="space-y-2">
                            @foreach($ftpRows as $i => $row)
                                <div class="ftp-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                    <input type="text" name="ftp_custom_servers[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}" placeholder="{{ __('Server Name') }}" class="sm:col-span-3 h-[34px] bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                    <input type="url" name="ftp_custom_servers[{{ $i }}][url]" value="{{ $row['url'] ?? '' }}" placeholder="https://..." class="sm:col-span-5 h-[34px] bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                    <select name="ftp_custom_servers[{{ $i }}][category]" class="sm:col-span-2 h-[34px] bg-slate-50 px-2 rounded-lg border border-slate-200 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                        <option value="ftp" {{ ($row['category'] ?? 'ftp') === 'ftp' ? 'selected' : '' }}>{{ __('FTP Server') }}</option>
                                        <option value="tv" {{ ($row['category'] ?? '') === 'tv' ? 'selected' : '' }}>{{ __('Live TV') }}</option>
                                    </select>
                                    <div class="sm:col-span-2 flex items-center gap-1.5">
                                        <input type="text" name="ftp_custom_servers[{{ $i }}][badge]" value="{{ $row['badge'] ?? '' }}" placeholder="{{ __('Badge') }}" class="flex-1 min-w-0 h-[34px] bg-slate-50 px-2.5 rounded-lg border border-slate-200 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                        <button type="button" class="remove-row-btn h-[34px] w-[34px] rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 text-sm cursor-pointer flex-shrink-0">&times;</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Live TV & YouTube --}}
            <div class="pt-4 border-t border-slate-100 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-xs font-bold text-slate-800">{{ __('Live TV & Islamic Video') }}</h2>
                    <button type="button" id="addTvRowBtn" class="h-[30px] px-3 rounded-lg bg-cyan-50 hover:bg-cyan-100 border border-cyan-200 text-cyan-700 text-[11px] font-semibold cursor-pointer">
                        + {{ __('Add TV Server') }}
                    </button>
                </div>
                <div id="tvRowsWrap" class="space-y-2">
                    @foreach($tvRows as $i => $row)
                        <div class="tv-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                            <input type="text" name="live_tv_servers[{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" placeholder="{{ __('Server Label') }}" class="sm:col-span-4 h-[34px] bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <div class="sm:col-span-8 flex items-center gap-1.5">
                                <input type="url" name="live_tv_servers[{{ $i }}][base_url]" value="{{ $row['base_url'] ?? '' }}" placeholder="{{ __('Base URL') }} (http://10.99.99.99)" class="flex-1 h-[34px] bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                <button type="button" class="remove-row-btn h-[34px] w-[34px] rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 text-sm cursor-pointer flex-shrink-0">&times;</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                    <div>
                        <label for="youtube_channel_name" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('YouTube Channel Name') }}</label>
                        <input type="text" id="youtube_channel_name" name="youtube_channel_name" value="{{ old('youtube_channel_name', $setting->youtube_channel_name) }}" placeholder="Hezbut Tawheed" class="h-[34px] w-full bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    </div>
                    <div>
                        <label for="youtube_channel_url" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('YouTube Channel URL') }}</label>
                        <input type="url" id="youtube_channel_url" name="youtube_channel_url" value="{{ old('youtube_channel_url', $setting->youtube_channel_url) }}" placeholder="https://www.youtube.com/@..." class="h-[34px] w-full bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    </div>
                    <div>
                        <label for="youtube_playlist_id" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('YouTube Upload Playlist ID') }}</label>
                        <input type="text" id="youtube_playlist_id" name="youtube_playlist_id" value="{{ old('youtube_playlist_id', $setting->youtube_playlist_id) }}" placeholder="UUSCJ8zB-CPD0H5P3R67HzCw" class="h-[34px] w-full bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                    </div>
                </div>
            </div>

            {{-- Dedicated BDIX Live TV Subdomain --}}
            <div class="pt-4 border-t border-slate-100 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-xs font-bold text-slate-800">{{ __('Dedicated BDIX Live TV Subdomain') }}</h2>
                    @if(!$canUseTvSubdomain)
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">{{ __('Plan Locked') }}</span>
                    @elseif($setting->live_tv_dns_status === 'verified')
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">{{ __('DNS Verified (Direct BDIX)') }}</span>
                    @elseif($setting->live_tv_dns_status === 'proxied')
                        <span class="px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-bold">{{ __('DNS Proxied! Switch to Grey Cloud') }}</span>
                    @elseif($setting->live_tv_dns_status === 'mismatch')
                        <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-bold">{{ __('DNS Mismatch') }}</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-[10px] font-bold">{{ __('DNS Pending Verification') }}</span>
                    @endif
                </div>

                @if(!$canUseTvSubdomain)
                    <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-800">
                        <i class="fas fa-lock mr-1.5"></i>{{ $tvSubdomainLockedMsg }}
                    </div>
                @else
                    <div class="p-2.5 rounded-lg bg-cyan-50/70 border border-cyan-200 text-[11px] text-cyan-900 flex flex-wrap items-center gap-2">
                        <i class="fas fa-circle-info text-cyan-600"></i>
                        <span>{{ __('Point this DNS A record (Proxy: DNS Only / Grey Cloud) for 0% Cloudflare bandwidth:') }}</span>
                        <span class="font-mono bg-white border border-cyan-200 rounded px-1.5 py-0.5">Name: <strong>tv</strong> &rarr; IP: <strong>{{ $serverIp }}</strong></span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-700 flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold flex items-center gap-1.5">
                            <i class="fas fa-shield-halved text-indigo-600"></i>
                            {{ __('Network IP Access Lock (Managed by Platform Owner)') }}
                        </span>
                        @if($setting->live_tv_ip_lock_enabled)
                            <span class="px-2 py-0.5 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-700 text-[10px] font-bold">{{ __('Active') }}</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-[10px] font-bold">{{ __('Not Enabled') }}</span>
                        @endif
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="live_tv_open_mode" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Live TV Opening Mode') }}</label>
                            <select id="live_tv_open_mode" name="live_tv_open_mode" class="h-[34px] w-full bg-slate-50 px-3 rounded-lg border @error('live_tv_open_mode') border-rose-500 @else border-slate-200 @enderror text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                <option value="portal" {{ old('live_tv_open_mode', $setting->live_tv_open_mode ?: 'portal') === 'portal' ? 'selected' : '' }}>{{ __('Portal Page (/services/live-tv)') }}</option>
                                <option value="subdomain" {{ old('live_tv_open_mode', $setting->live_tv_open_mode) === 'subdomain' ? 'selected' : '' }}>{{ __('Dedicated HTTP Subdomain (BDIX)') }}</option>
                            </select>
                            @error('live_tv_open_mode') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label for="live_tv_portal_url" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Live TV Subdomain URL') }}</label>
                            <input type="url" id="live_tv_portal_url" name="live_tv_portal_url" value="{{ old('live_tv_portal_url', $setting->live_tv_portal_url) }}" placeholder="http://tv.tithidigital.com" class="h-[34px] w-full bg-slate-50 px-3 rounded-lg border @error('live_tv_portal_url') border-rose-500 @else border-slate-200 @enderror text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                            <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Use http:// (not https://) for direct BDIX playback without mixed-content blocking.') }}</span>
                            @error('live_tv_portal_url') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif
            </div>

            {{-- Service Toggles --}}
            <div class="pt-4 border-t border-slate-100">
                <h2 class="text-xs font-bold text-slate-800 mb-3">{{ __('Digital Services Visibility') }}</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2.5 text-xs">
                    @foreach([
                        'show_ftp' => __('FTP Server'),
                        'show_live_tv' => __('Live TV'),
                        'show_music' => __('Music & Audio'),
                        'show_newspaper' => __('Newspaper'),
                        'show_islamic_video' => __('Islamic Video'),
                        'show_islamic_books' => __('Islamic Books'),
                    ] as $field => $label)
                        <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 bg-slate-50 cursor-pointer hover:bg-slate-100 transition">
                            <input type="checkbox" name="{{ $field }}" value="1" {{ old($field, $setting->{$field}) ? 'checked' : '' }} class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                            <span class="font-semibold text-slate-700 truncate">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
        </fieldset>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const i18n = @js([
        'slide' => __('Slide'),
        'active' => __('Active'),
        'remove' => __('Remove'),
        'badgeText' => __('Badge Text'),
        'badgePh' => __('e.g. Referral Offer'),
        'title1' => __('Title (Line 1)'),
        'title1Ph' => __('e.g. Refer your friends'),
        'titleHl' => __('Highlight Title (Colored)'),
        'titleHlPh' => __('e.g. Earn 200 Tk Cash'),
        'desc' => __('Short Description'),
        'descPh' => __('Write a short description for this slide...'),
        'btn1Text' => __('Primary Button Text'),
        'btn1Ph' => __('e.g. Get Connection'),
        'btn1Url' => __('Primary Button URL'),
        'btn2Text' => __('Secondary Button Text'),
        'optional' => __('Optional'),
        'btn2Url' => __('Secondary Button URL'),
        'slideImage' => __('Slide Image'),
        'slideImageHint' => __('JPG, PNG, or WebP recommended (Max 4MB).'),
        'chooseFile' => __('Choose File'),
        'noImage' => __('No Image'),
        'serverName' => __('Server Name'),
        'ftpLabel' => __('FTP Server'),
        'tvLabel' => __('Live TV'),
        'badge' => __('Badge'),
        'serverLabel' => __('Server Label'),
        'baseUrl' => __('Base URL'),
        'supportLabelPh' => __('e.g. Billing / Support / Sales'),
        'phonePh' => __('Phone Number'),
    ]);

    // Accent color picker sync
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

    // Live image preview for all file inputs
    document.addEventListener('change', function (e) {
        const input = e.target.closest('input[type="file"][data-preview-target]');
        if (!input || !input.files || !input.files[0]) return;
        const file = input.files[0];
        const key = input.dataset.previewTarget;
        const box = document.querySelector(`[data-preview-box="${key}"]`);
        const nameEl = document.querySelector(`[data-file-name="${key}"]`);
        if (nameEl) nameEl.textContent = file.name;
        if (!box) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
            box.innerHTML = '';
            const img = document.createElement('img');
            img.src = ev.target.result;
            img.alt = file.name;
            box.appendChild(img);
        };
        reader.readAsDataURL(file);
    });

    // Dynamic Hero Slide rows
    const slidesWrap = document.getElementById('heroSlidesWrap');
    const addSlideBtn = document.getElementById('addSlideRowBtn');
    const reindexSlides = () => {
        if (!slidesWrap) return;
        slidesWrap.querySelectorAll('.slide-row').forEach((row, idx) => {
            const label = row.querySelector('.slide-number');
            if (label) label.textContent = `${i18n.slide} #${idx + 1}`;
            row.querySelectorAll('[name]').forEach((el) => {
                el.name = el.name.replace(/^hero_slides\[\d+\]/, `hero_slides[${idx}]`);
            });
            const pBox = row.querySelector('[data-preview-box]');
            const fInput = row.querySelector('input[type="file"][data-preview-target]');
            const fName = row.querySelector('[data-file-name]');
            if (pBox) pBox.dataset.previewBox = `slide_${idx}`;
            if (fInput) fInput.dataset.previewTarget = `slide_${idx}`;
            if (fName) fName.dataset.fileName = `slide_${idx}`;
        });
    };

    if (slidesWrap && addSlideBtn) {
        addSlideBtn.addEventListener('click', function () {
            const idx = slidesWrap.querySelectorAll('.slide-row').length;
            if (idx >= 10) return;
            const row = document.createElement('div');
            row.className = 'slide-row p-3.5 rounded-lg border border-slate-200 bg-slate-50/50 space-y-3';
            row.innerHTML =
                `<div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200/80">` +
                    `<span class="slide-number text-xs font-bold text-slate-800">${i18n.slide} #${idx + 1}</span>` +
                    `<div class="flex items-center gap-3">` +
                        `<label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 cursor-pointer"><input type="checkbox" name="hero_slides[${idx}][is_active]" value="1" checked class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500"><span>${i18n.active}</span></label>` +
                        `<button type="button" class="remove-slide-btn h-[28px] px-2.5 rounded-md border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 text-[11px] font-semibold cursor-pointer"><i class="fas fa-trash-alt text-[10px] mr-1"></i>${i18n.remove}</button>` +
                    `</div>` +
                `</div>` +
                `<div class="grid grid-cols-1 md:grid-cols-3 gap-3">` +
                    `<div><label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">${i18n.badgeText}</label><input type="text" name="hero_slides[${idx}][badge]" placeholder="${i18n.badgePh}" class="h-[34px] w-full bg-white border border-slate-200 rounded-lg text-xs px-3 focus:border-cyan-500 focus:outline-hidden"></div>` +
                    `<div><label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">${i18n.title1}</label><input type="text" name="hero_slides[${idx}][title_line1]" placeholder="${i18n.title1Ph}" class="h-[34px] w-full bg-white border border-slate-200 rounded-lg text-xs px-3 focus:border-cyan-500 focus:outline-hidden"></div>` +
                    `<div><label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">${i18n.titleHl}</label><input type="text" name="hero_slides[${idx}][title_highlight]" placeholder="${i18n.titleHlPh}" class="h-[34px] w-full bg-white border border-slate-200 rounded-lg text-xs px-3 focus:border-cyan-500 focus:outline-hidden"></div>` +
                `</div>` +
                `<div><label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">${i18n.desc}</label><textarea name="hero_slides[${idx}][description]" rows="2" placeholder="${i18n.descPh}" class="w-full bg-white border border-slate-200 rounded-lg text-xs px-3 py-2 focus:border-cyan-500 focus:outline-hidden"></textarea></div>` +
                `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">` +
                    `<div><label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">${i18n.btn1Text}</label><input type="text" name="hero_slides[${idx}][primary_btn_text]" placeholder="${i18n.btn1Ph}" class="h-[34px] w-full bg-white border border-slate-200 rounded-lg text-xs px-3 focus:border-cyan-500 focus:outline-hidden"></div>` +
                    `<div><label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">${i18n.btn1Url}</label><input type="text" name="hero_slides[${idx}][primary_btn_url]" placeholder="/new-connection" class="h-[34px] w-full bg-white border border-slate-200 rounded-lg text-xs font-mono px-3 focus:border-cyan-500 focus:outline-hidden"></div>` +
                    `<div><label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">${i18n.btn2Text}</label><input type="text" name="hero_slides[${idx}][secondary_btn_text]" placeholder="${i18n.optional}" class="h-[34px] w-full bg-white border border-slate-200 rounded-lg text-xs px-3 focus:border-cyan-500 focus:outline-hidden"></div>` +
                    `<div><label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">${i18n.btn2Url}</label><input type="text" name="hero_slides[${idx}][secondary_btn_url]" placeholder="/packages" class="h-[34px] w-full bg-white border border-slate-200 rounded-lg text-xs font-mono px-3 focus:border-cyan-500 focus:outline-hidden"></div>` +
                `</div>` +
                `<div class="portal-upload-card bg-white">` +
                    `<div class="portal-upload-preview is-slide" data-preview-box="slide_${idx}"><div class="text-center text-slate-400" data-preview-empty><i class="fas fa-image text-xl block mb-0.5"></i><span class="text-[9px] font-bold uppercase">${i18n.noImage}</span></div></div>` +
                    `<div class="flex-1 min-w-0 space-y-1.5">` +
                        `<span class="text-xs font-bold text-slate-800 block">${i18n.slideImage}</span>` +
                        `<span class="text-[10px] text-slate-500 block">${i18n.slideImageHint}</span>` +
                        `<div class="flex flex-wrap items-center gap-2 pt-0.5">` +
                            `<label class="portal-file-btn"><i class="fas fa-upload text-[10px]"></i><span>${i18n.chooseFile}</span><input type="file" name="hero_slides[${idx}][image]" accept="image/*" class="portal-file-input" data-preview-target="slide_${idx}"></label>` +
                            `<input type="hidden" name="hero_slides[${idx}][existing_image]" value="">` +
                        `</div>` +
                        `<span class="text-[10px] text-slate-400 font-mono truncate block" data-file-name="slide_${idx}"></span>` +
                    `</div>` +
                `</div>`;
            slidesWrap.appendChild(row);
        });
    }

    // Dynamic Support Number rows
    const supWrap = document.getElementById('supportNumbersWrap');
    const addSupBtn = document.getElementById('addSupportNumBtn');
    if (supWrap && addSupBtn) {
        addSupBtn.addEventListener('click', function () {
            const idx = supWrap.querySelectorAll('.support-num-row').length;
            if (idx >= 15) return;
            const row = document.createElement('div');
            row.className = 'support-num-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-center';
            row.innerHTML =
                `<input type="text" name="support_numbers[${idx}][label]" placeholder="${i18n.supportLabelPh}" class="sm:col-span-5 h-[34px] bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">` +
                `<div class="sm:col-span-7 flex items-center gap-1.5"><input type="text" name="support_numbers[${idx}][phone]" placeholder="01XXXXXXXXX" class="flex-1 h-[34px] bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden"><button type="button" class="remove-row-btn h-[34px] w-[34px] rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 text-sm cursor-pointer flex-shrink-0">&times;</button></div>`;
            supWrap.appendChild(row);
        });
    }

    // Dynamic FTP rows
    const ftpWrap = document.getElementById('ftpRowsWrap');
    const addFtpBtn = document.getElementById('addFtpRowBtn');
    if (ftpWrap && addFtpBtn) {
        addFtpBtn.addEventListener('click', function () {
            const idx = ftpWrap.querySelectorAll('.ftp-row').length;
            const row = document.createElement('div');
            row.className = 'ftp-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-center';
            row.innerHTML =
                `<input type="text" name="ftp_custom_servers[${idx}][name]" placeholder="${i18n.serverName}" class="sm:col-span-3 h-[34px] bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">` +
                `<input type="url" name="ftp_custom_servers[${idx}][url]" placeholder="https://..." class="sm:col-span-5 h-[34px] bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden">` +
                `<select name="ftp_custom_servers[${idx}][category]" class="sm:col-span-2 h-[34px] bg-slate-50 px-2 rounded-lg border border-slate-200 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden"><option value="ftp">${i18n.ftpLabel}</option><option value="tv">${i18n.tvLabel}</option></select>` +
                `<div class="sm:col-span-2 flex items-center gap-1.5"><input type="text" name="ftp_custom_servers[${idx}][badge]" placeholder="${i18n.badge}" class="flex-1 min-w-0 h-[34px] bg-slate-50 px-2.5 rounded-lg border border-slate-200 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden"><button type="button" class="remove-row-btn h-[34px] w-[34px] rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 text-sm cursor-pointer flex-shrink-0">&times;</button></div>`;
            ftpWrap.appendChild(row);
        });
    }

    // Dynamic TV rows
    const tvWrap = document.getElementById('tvRowsWrap');
    const addTvBtn = document.getElementById('addTvRowBtn');
    if (tvWrap && addTvBtn) {
        addTvBtn.addEventListener('click', function () {
            const idx = tvWrap.querySelectorAll('.tv-row').length;
            const row = document.createElement('div');
            row.className = 'tv-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-center';
            row.innerHTML =
                `<input type="text" name="live_tv_servers[${idx}][label]" placeholder="${i18n.serverLabel}" class="sm:col-span-4 h-[34px] bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs focus:bg-white focus:border-cyan-500 focus:outline-hidden">` +
                `<div class="sm:col-span-8 flex items-center gap-1.5"><input type="url" name="live_tv_servers[${idx}][base_url]" placeholder="${i18n.baseUrl} (http://10.99.99.99)" class="flex-1 h-[34px] bg-slate-50 px-3 rounded-lg border border-slate-200 text-xs font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden"><button type="button" class="remove-row-btn h-[34px] w-[34px] rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 text-sm cursor-pointer flex-shrink-0">&times;</button></div>`;
            tvWrap.appendChild(row);
        });
    }

    // Remove row handlers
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
        const row = btn.closest('.ftp-row, .tv-row, .support-num-row');
        if (row && row.parentElement && row.parentElement.children.length > 1) {
            row.remove();
        }
    });

    // Clear inline error border on input
    document.querySelectorAll('#portalSettingsForm input, #portalSettingsForm textarea, #portalSettingsForm select').forEach((el) => {
        el.addEventListener('input', () => {
            el.classList.remove('border-rose-500');
        });
    });

    // Focus first invalid field if validation errors exist
    const firstInvalid = document.querySelector('#portalSettingsForm .border-rose-500');
    if (firstInvalid) {
        firstInvalid.focus();
    }
});
</script>
@endpush
