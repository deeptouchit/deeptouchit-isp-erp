@extends('customer-portal.layouts.app')

@section('title', __('আমাদের সম্পর্কে'))

@push('styles')
<style>
    .cpab-wrap {
        display: flex;
        flex-direction: column;
        gap: 12px;
        user-select: none;
    }
    .cpab-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 26px -14px rgba(15, 23, 42, 0.16), 0 2px 6px -2px rgba(15, 23, 42, 0.04);
        padding: 15px;
    }
    .cpab-head {
        display: flex;
        align-items: center;
        gap: 8px;
        padding-bottom: 10px;
        margin-bottom: 10px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
    }
    .cpab-head-icon {
        width: 28px;
        height: 28px;
        border-radius: 9px;
        background: #e0f2fe;
        color: #0284c7;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12.5px;
        flex-shrink: 0;
    }
    .cpab-logo-box {
        width: 56px;
        height: 56px;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 6px;
        flex-shrink: 0;
    }
    .cpab-logo-box img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
    .cpab-contact-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 0;
        border-bottom: 1px dashed #e2e8f0;
        font-size: 12.5px;
    }
    .cpab-contact-row:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }
    .cpab-social-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 12px;
        padding-top: 10px;
        border-top: 1px solid #f1f5f9;
    }
    .cpab-social-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 34px;
        padding: 0 12px;
        border-radius: 9999px;
        font-size: 11.5px;
        font-weight: 700;
        text-decoration: none;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #1e293b;
    }
    .cpab-service-item {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        font-size: 12.5px;
        color: #334155;
        line-height: 1.5;
    }
    .cpab-app-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }
    .cpab-app-tile {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        padding: 10px 11px;
    }
</style>
@endpush

@section('hero')
@php
    $portal = $tenant->portalSetting ?? null;
    $brandName = trim((string) ($portal?->brand_name_bn ?? '')) ?: ($tenant->company_name ?? $tenant->name);
@endphp
<div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 10px;">
    <div style="min-width: 0;">
        <h2 id="about-title" style="margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; line-height: 1.25;">{{ __('আমাদের সম্পর্কে') }}</h2>
        <p style="margin: 2px 0 0 0; font-size: 11.5px; color: #bae6fd; line-height: 1.35;">{{ $brandName }}</p>
    </div>
    <div style="width: 48px; height: 48px; border-radius: 14px; background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.26); display: flex; align-items: center; justify-content: center; color: #bae6fd; flex-shrink: 0;">
        <i class="fas fa-circle-info" style="font-size: 22px;"></i>
    </div>
</div>
@endsection

@section('content')
@php
    $portal = $tenant->portalSetting ?? null;
    $brandName = trim((string) ($portal?->brand_name_bn ?? '')) ?: ($tenant->company_name ?? $tenant->name);
    $tagline = trim((string) ($portal?->tagline ?? '')) ?: __('দ্রুতগতির ফাইবার ব্রডব্যান্ড ও নির্ভরযোগ্য ইন্টারনেট সেবা');
    $portalLogoPath = trim((string) ($portal?->portal_logo ?? ''));
    $fallbackLogoPath = trim((string) ($tenant->logo ?? ''));
    $logoUrl = $portalLogoPath !== ''
        ? asset('storage/' . ltrim($portalLogoPath, '/'))
        : ($fallbackLogoPath !== '' ? \Illuminate\Support\Facades\Storage::disk('public')->url($fallbackLogoPath) : null);
    $rawAccent = trim((string) ($portal?->accent_color ?? ''));
    $accentColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', $rawAccent) ? $rawAccent : '#0b2c52';
    $aboutDesc = trim((string) ($portal?->about_description ?? ''));
    $phone = trim((string) ($portal?->portal_phone ?: ($tenant->phone ?? '')));
    $email = trim((string) ($portal?->portal_email ?: ($tenant->email ?? '')));
    $address = trim((string) ($portal?->portal_address ?: ($tenant->address ?? '')));
    $supportNumbers = collect($portal?->support_numbers ?? [])->filter(fn ($n) => is_array($n) && !empty($n['phone']))->values();
    $appVersion = $globalSettings['app_version'] ?? 'v3.2 Enterprise';
    $developedBy = $globalSettings['footer_developed_by'] ?? 'DeepTouch IT';
    $developerUrl = $globalSettings['footer_developer_url'] ?? 'https://www.deeptouchit.com';
@endphp

<section class="cpab-wrap" aria-labelledby="about-title">
    {{-- 1. ISP Brand & About Card --}}
    <div class="cpab-card">
        <div style="display: flex; align-items: center; gap: 12px;">
            <div class="cpab-logo-box">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $brandName }}">
                @else
                    <i class="fas fa-wifi" style="font-size: 22px; color: #0284c7;"></i>
                @endif
            </div>
            <div style="min-width: 0;">
                <h3 style="margin: 0; font-size: 16.5px; font-weight: 800; color: {{ $accentColor }}; line-height: 1.35;">{{ $brandName }}</h3>
                <p style="margin: 2px 0 0 0; font-size: 12px; color: #475569; line-height: 1.4;">{{ $tagline }}</p>
                @if(!empty($portal?->founded_year))
                    <span style="display: inline-flex; margin-top: 5px; padding: 2px 8px; border-radius: 9999px; background: #e0f2fe; color: #0369a1; font-size: 10px; font-weight: 800;">
                        {{ __('প্রতিষ্ঠিত:') }} {{ $portal->founded_year }}
                    </span>
                @endif
            </div>
        </div>

        @if($aboutDesc !== '')
            <p style="margin: 12px 0 0 0; padding-top: 10px; border-top: 1px solid #f1f5f9; font-size: 12.5px; color: #334155; line-height: 1.65;">
                {{ $aboutDesc }}
            </p>
        @endif
    </div>

    {{-- 2. Contact & Support Information Card --}}
    @if($phone !== '' || $email !== '' || $address !== '' || $supportNumbers->isNotEmpty() || !empty($portal?->office_hours))
    <div class="cpab-card">
        <div class="cpab-head">
            <span class="cpab-head-icon"><i class="fas fa-headset"></i></span>
            <span>{{ __('যোগাযোগ ও সহায়তা') }}</span>
        </div>

        <div>
            @if($phone !== '')
                <div class="cpab-contact-row">
                    <span style="color: #64748b; white-space: nowrap;">{{ __('হেল্পলাইন') }}</span>
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" style="font-weight: 800; font-family: 'Inter', monospace; color: #0369a1; text-decoration: none;">{{ $phone }}</a>
                </div>
            @endif

            @foreach($supportNumbers as $sup)
                <div class="cpab-contact-row">
                    <span style="color: #64748b; white-space: nowrap;">{{ $sup['label'] ?: __('সাপোর্ট') }}</span>
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', (string) $sup['phone']) }}" style="font-weight: 800; font-family: 'Inter', monospace; color: #0369a1; text-decoration: none;">{{ $sup['phone'] }}</a>
                </div>
            @endforeach

            @if($email !== '')
                <div class="cpab-contact-row">
                    <span style="color: #64748b; white-space: nowrap;">{{ __('ইমেইল') }}</span>
                    <a href="mailto:{{ $email }}" style="font-weight: 700; font-family: 'Inter', sans-serif; color: #0f172a; text-decoration: none; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $email }}</a>
                </div>
            @endif

            @if($address !== '')
                <div class="cpab-contact-row" style="align-items: flex-start;">
                    <span style="color: #64748b; white-space: nowrap;">{{ __('ঠিকানা') }}</span>
                    <span style="font-weight: 600; color: #1e293b; text-align: right; line-height: 1.45;">{{ $address }}</span>
                </div>
            @endif

            @if(!empty($portal?->office_hours))
                <div class="cpab-contact-row">
                    <span style="color: #64748b; white-space: nowrap;">{{ __('অফিস সময়') }}</span>
                    <span style="font-weight: 600; color: #1e293b; text-align: right;">{{ $portal->office_hours }}</span>
                </div>
            @endif
        </div>

        @if(!empty($portal?->facebook_url) || !empty($portal?->whatsapp_number) || !empty($portal?->messenger_url) || !empty($portal?->youtube_url))
            <div class="cpab-social-grid">
                @if(!empty($portal?->facebook_url))
                    <a href="{{ $portal->facebook_url }}" target="_blank" rel="noopener noreferrer" class="cpab-social-btn" style="color: #1d4ed8; border-color: #bfdbfe; background: #eff6ff;">
                        <i class="fab fa-facebook"></i> Facebook
                    </a>
                @endif
                @if(!empty($portal?->whatsapp_number))
                    <a href="https://wa.me/{{ preg_replace('/\D+/', '', $portal->whatsapp_number) }}" target="_blank" rel="noopener noreferrer" class="cpab-social-btn" style="color: #15803d; border-color: #bbf7d0; background: #f0fdf4;">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </a>
                @endif
                @if(!empty($portal?->messenger_url))
                    <a href="{{ $portal->messenger_url }}" target="_blank" rel="noopener noreferrer" class="cpab-social-btn" style="color: #0369a1; border-color: #bae6fd; background: #f0f9ff;">
                        <i class="fab fa-facebook-messenger"></i> Messenger
                    </a>
                @endif
                @if(!empty($portal?->youtube_url))
                    <a href="{{ $portal->youtube_url }}" target="_blank" rel="noopener noreferrer" class="cpab-social-btn" style="color: #be123c; border-color: #fecdd3; background: #fff1f2;">
                        <i class="fab fa-youtube"></i> YouTube
                    </a>
                @endif
            </div>
        @endif
    </div>
    @endif

    {{-- 3. Available Portal Services --}}
    <div class="cpab-card">
        <div class="cpab-head">
            <span class="cpab-head-icon"><i class="fas fa-bolt"></i></span>
            <span>{{ __('গ্রাহক পোর্টালের সুবিধাসমূহ') }}</span>
        </div>
        <div style="display: flex; flex-direction: column; gap: 9px;">
            <div class="cpab-service-item">
                <i class="fas fa-circle-check" style="color: #16a34a; margin-top: 3px; font-size: 13px;"></i>
                <span>{{ __('অনলাইন বিল পরিশোধ, ইনভয়েস ডাউনলোড ও পেমেন্ট হিস্ট্রি ট্র্যাকিং।') }}</span>
            </div>
            <div class="cpab-service-item">
                <i class="fas fa-circle-check" style="color: #16a34a; margin-top: 3px; font-size: 13px;"></i>
                <span>{{ __('তাৎক্ষণিক প্যাকেজ আপগ্রেড/পরিবর্তন ও মেয়াদের স্বয়ংক্রিয় হিসাব।') }}</span>
            </div>
            <div class="cpab-service-item">
                <i class="fas fa-circle-check" style="color: #16a34a; margin-top: 3px; font-size: 13px;"></i>
                <span>{{ __('মাসিক ইন্টারনেট ব্যবহার, রাউটার লগইন শর্টকাট ও ২৪/৭ সাপোর্ট টিকিট।') }}</span>
            </div>
        </div>
    </div>

    {{-- 4. Application Info --}}
    <div class="cpab-card">
        <div class="cpab-app-grid">
            <div class="cpab-app-tile">
                <p style="margin: 0; font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase;">{{ __('ভার্সন') }}</p>
                <p style="margin: 2px 0 0 0; font-size: 12.5px; font-weight: 800; font-family: 'Inter', monospace; color: #0f172a;">{{ $appVersion }}</p>
            </div>
            <div class="cpab-app-tile">
                <p style="margin: 0; font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase;">{{ __('ডেভেলপার') }}</p>
                <a href="{{ $developerUrl }}" target="_blank" rel="noopener noreferrer" data-external-link="true" style="display: inline-block; margin-top: 2px; font-size: 12.5px; font-weight: 800; color: #0369a1; text-decoration: none;">
                    {{ $developedBy }}
                </a>
            </div>
        </div>
        <p style="margin: 10px 0 0 0; text-align: center; font-size: 11px; color: #64748b;">
            &copy; {{ date('Y') }} {{ $brandName }}
        </p>
    </div>
</section>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.cpab-social-btn, [data-external-link="true"]').forEach(function (link) {
        link.addEventListener('click', function (e) {
            if (window.AppBridge && window.AppBridge.isNative()) {
                e.preventDefault();
                window.AppBridge.openExternal(link.href);
            }
        });
    });
});
</script>
@endpush
@endsection
