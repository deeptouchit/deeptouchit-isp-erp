@extends('tenant-portal.layouts.app')

@section('title', __('যোগাযোগ ও কভারেজ এরিয়া') . ' - ' . ($displayBrandBn ?? $brandName))

@push('styles')
<style>
    .ct-hero {
        border-bottom: 1px solid #fef3c7;
        background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 52%, #ffffff 100%);
        padding: 44px 16px 36px 16px;
        text-align: center;
    }
    .ct-badge {
        display: inline-flex;
        align-items: center;
        padding: 5px 15px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 700;
        color: #1e293b;
        background: #fef9c3;
        border: 1px solid #fde68a;
        margin-bottom: 12px;
    }
    .ct-title {
        font-size: 28px;
        font-weight: 800;
        line-height: 1.22;
        color: #0f172a;
        margin: 0;
    }
    @media (min-width: 640px) {
        .ct-title { font-size: 38px; }
    }
    .ct-title-accent {
        background: linear-gradient(90deg, #fdbc23, #f97316);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .ct-subtitle {
        max-width: 640px;
        margin: 10px auto 0 auto;
        font-size: 14px;
        line-height: 1.65;
        color: #475569;
        font-weight: 500;
    }
    .ct-wrap {
        width: 100%;
        max-width: 1220px;
        margin: 0 auto;
        padding: 36px 16px 52px 16px;
        box-sizing: border-box;
    }
    .ct-info-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }
    @media (min-width: 640px) {
        .ct-info-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1024px) {
        .ct-info-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }
    .ct-info-card {
        background: #ffffff;
        border: 1px solid #fde68a;
        border-radius: 14px;
        padding: 20px 18px;
        box-shadow: 0 6px 20px -10px rgba(253, 188, 35, 0.2);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        text-decoration: none;
        display: block;
    }
    .ct-info-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 26px -10px rgba(253, 188, 35, 0.3);
    }
    .ct-icon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        background: #fef3c7;
        color: #d97706;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
    }
    .ct-label {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        margin: 0 0 4px 0;
    }
    .ct-value {
        font-size: 14px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        line-height: 1.45;
        word-break: break-word;
    }
    .ct-social-row {
        margin-top: 20px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }
    .ct-social-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        color: #ffffff;
        transition: opacity 0.15s ease, transform 0.15s ease;
    }
    .ct-social-btn:hover { opacity: 0.92; transform: translateY(-1px); }

    .ct-zone-section {
        margin-top: 44px;
    }
    .ct-section-head {
        text-align: center;
        max-width: 680px;
        margin: 0 auto 24px auto;
    }
    .ct-section-title {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
    }
    @media (min-width: 640px) {
        .ct-section-title { font-size: 30px; }
    }
    .ct-zone-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }
    @media (min-width: 640px) {
        .ct-zone-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1024px) {
        .ct-zone-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    .ct-zone-card {
        background: #fffdf5;
        border: 1px solid #fef3c7;
        border-radius: 14px;
        padding: 18px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 12px;
        transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .ct-zone-card:hover {
        transform: translateY(-3px);
        border-color: #fdbc23;
        box-shadow: 0 12px 24px -10px rgba(253, 188, 35, 0.28);
    }
    .ct-zone-head {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .ct-zone-dot {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: rgba(253, 188, 31, 0.2);
        color: #b45309;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .ct-zone-name {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
    }
    .ct-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    .ct-tag {
        font-size: 11.5px;
        font-weight: 600;
        color: #475569;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        padding: 3px 9px;
        border-radius: 9999px;
    }
    .ct-zone-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 7px 14px;
        border-radius: 8px;
        background: #ffffff;
        border: 1px solid #fdbc1f;
        color: #0f172a;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none;
        align-self: flex-start;
        transition: background-color 0.15s ease;
    }
    .ct-zone-link:hover {
        background: #fdbc1f;
    }
    .ct-map-card {
        margin-top: 40px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 8px 24px -10px rgba(15, 23, 42, 0.08);
    }
</style>
@endpush

@section('content')
@php
    $phoneVal = $portalPhone ?: ($tenant->phone ?? '');
    $emailVal = $portalEmail ?: ($tenant->email ?? '');
    $addrVal = $portalAddress ?: ($tenant->address ?? '');
@endphp

{{-- Hero Header --}}
<section class="ct-hero">
    <div style="max-width: 780px; margin: 0 auto;">
        <span class="ct-badge">{{ __('২৪/৭ সাপোর্ট ও কাভারেজ তথ্য') }}</span>
        <h1 class="ct-title">
            {{ __('আমাদের সাথে') }}
            <span class="ct-title-accent">{{ __('যোগাযোগ করুন') }}</span>
        </h1>
        <p class="ct-subtitle">
            {{ __('যেকোনো সহায়তা, বিলিং তথ্য অথবা নতুন ইন্টারনেট সংযোগের জন্য নিচের মাধ্যমে যোগাযোগ করুন।') }}
        </p>
    </div>
</section>

<section class="ct-wrap">
    {{-- 4-Card Contact Info Strip --}}
    <div class="ct-info-grid">
        @if($phoneVal !== '')
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phoneVal) }}" class="ct-info-card">
                <div class="ct-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                </div>
                <p class="ct-label">{{ __('হেল্পলাইন') }}</p>
                <p class="ct-value" style="font-family: ui-monospace, monospace;">{{ $phoneVal }}</p>
            </a>
        @else
            <div class="ct-info-card">
                <div class="ct-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72"/></svg></div>
                <p class="ct-label">{{ __('হেল্পলাইন') }}</p>
                <p class="ct-value">—</p>
            </div>
        @endif

        @if($emailVal !== '')
            <a href="mailto:{{ $emailVal }}" class="ct-info-card">
                <div class="ct-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                </div>
                <p class="ct-label">{{ __('ইমেইল') }}</p>
                <p class="ct-value" style="font-size: 13px;">{{ $emailVal }}</p>
            </a>
        @else
            <div class="ct-info-card">
                <div class="ct-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
                <p class="ct-label">{{ __('ইমেইল') }}</p>
                <p class="ct-value">—</p>
            </div>
        @endif

        <div class="ct-info-card">
            <div class="ct-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            </div>
            <p class="ct-label">{{ __('অফিস ঠিকানা') }}</p>
            <p class="ct-value" style="font-size: 13px;">{{ $addrVal !== '' ? $addrVal : '—' }}</p>
        </div>

        <div class="ct-info-card">
            <div class="ct-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
            <p class="ct-label">{{ __('অফিস সময়') }}</p>
            <p class="ct-value" style="font-size: 13px;">{{ !empty($portal?->office_hours) ? $portal->office_hours : __('শনি - বৃহঃ সকাল ৯টা - রাত ৯টা') }}</p>
        </div>
    </div>

    {{-- Instant Social / Support Buttons --}}
    @if(!empty($portal?->whatsapp_number) || !empty($portal?->facebook_url) || !empty($portal?->messenger_url) || !empty($portal?->youtube_url))
        <div class="ct-social-row">
            @if(!empty($portal?->whatsapp_number))
                <a href="https://wa.me/{{ preg_replace('/\D+/', '', $portal->whatsapp_number) }}" target="_blank" rel="noopener noreferrer" class="ct-social-btn" style="background: #16a34a;">WhatsApp ↗</a>
            @endif
            @if(!empty($portal?->facebook_url))
                <a href="{{ $portal->facebook_url }}" target="_blank" rel="noopener noreferrer" class="ct-social-btn" style="background: #2563eb;">Facebook ↗</a>
            @endif
            @if(!empty($portal?->messenger_url))
                <a href="{{ $portal->messenger_url }}" target="_blank" rel="noopener noreferrer" class="ct-social-btn" style="background: #0284c7;">Messenger ↗</a>
            @endif
            @if(!empty($portal?->youtube_url))
                <a href="{{ $portal->youtube_url }}" target="_blank" rel="noopener noreferrer" class="ct-social-btn" style="background: #dc2626;">YouTube ↗</a>
            @endif
        </div>
    @endif

    {{-- Named Support & Helpline Numbers --}}
    @php
        $namedNumbers = collect($portal?->support_numbers ?? [])->filter(fn ($n) => is_array($n) && !empty($n['phone']))->values();
    @endphp
    @if($namedNumbers->isNotEmpty())
        <div class="ct-zone-section" style="margin-top: 32px;">
            <div class="ct-section-head" style="margin-bottom: 18px;">
                <span class="ct-badge">{{ __('সাপোর্ট ও হেল্পলাইন') }}</span>
                <h2 class="ct-section-title" style="font-size: 22px;">
                    {{ __('সকল') }}
                    <span class="ct-title-accent">{{ __('যোগাযোগ নম্বরসমূহ') }}</span>
                </h2>
            </div>
            <div class="ct-info-grid">
                @foreach($namedNumbers as $item)
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $item['phone']) }}" class="ct-info-card">
                        <div class="ct-icon">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        </div>
                        <p class="ct-label">{{ $item['label'] ?: __('সাপোর্ট') }}</p>
                        <p class="ct-value" style="font-family: ui-monospace, monospace;">{{ $item['phone'] }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Dynamic Coverage Areas (From Tenant Coverage Zones) --}}
    <div class="ct-zone-section">
        <div class="ct-section-head">
            <span class="ct-badge">{{ __('নেটওয়ার্ক কাভারেজ') }}</span>
            <h2 class="ct-section-title">
                {{ __('আমাদের') }}
                <span class="ct-title-accent">{{ __('কভারেজ এরিয়া') }}</span>
            </h2>
            <p class="ct-subtitle">
                {{ __('নিচের এলাকা ও জোনগুলোতে আমাদের উচ্চ-গতির ফাইবার ব্রডব্যান্ড সংযোগ চালু রয়েছে।') }}
            </p>
        </div>

        @if(isset($zones) && $zones->isNotEmpty())
            <div class="ct-zone-grid">
                @foreach($zones as $zone)
                    @php $subAreas = $zone->sub_areas_list; @endphp
                    <div class="ct-zone-card">
                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <div class="ct-zone-head">
                                <div class="ct-zone-dot">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                </div>
                                <h3 class="ct-zone-name">{{ $zone->name }}</h3>
                            </div>
                            @if(!empty($subAreas))
                                <div class="ct-tags">
                                    @foreach($subAreas as $area)
                                        <span class="ct-tag">{{ $area }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <a href="{{ route('tenant.portal.new-connection', ['area' => $zone->name]) }}" class="ct-zone-link">
                            {{ __('সংযোগ নিন') }} →
                        </a>
                    </div>
                @endforeach
            </div>
        @else
            <div style="text-align: center; padding: 28px 16px; background: #fffdf5; border: 1px dashed #fde68a; border-radius: 14px; font-size: 13.5px; color: #64748b;">
                {{ __('কাভারেজ এরিয়ার তালিকা শীঘ্রই হালনাগাদ করা হবে। নতুন সংযোগের জন্য আমাদের হেল্পলাইনে যোগাযোগ করুন।') }}
            </div>
        @endif
    </div>

    {{-- Active Resellers / Sub-ISP Support Directory --}}
    @if(isset($resellers) && $resellers->isNotEmpty())
        <div class="ct-zone-section">
            <div class="ct-section-head">
                <span class="ct-badge">{{ __('অনুমোদিত রিসেলার / শাখা') }}</span>
                <h2 class="ct-section-title">
                    {{ __('আমাদের') }}
                    <span class="ct-title-accent">{{ __('রিসেলার ও সাপোর্ট পয়েন্ট') }}</span>
                </h2>
                <p class="ct-subtitle">
                    {{ __('নিজ এলাকার অনুমোদিত রিসেলারের মাধ্যমেও সরাসরি সাপোর্ট ও নতুন সংযোগ নিতে পারবেন।') }}
                </p>
            </div>
            <div class="ct-zone-grid">
                @foreach($resellers as $reseller)
                    @php
                        $rPhone = trim((string) ($reseller->support_hotline ?: $reseller->mobile));
                    @endphp
                    <div class="ct-zone-card">
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <div class="ct-zone-head">
                                @if(!empty($reseller->logo_path))
                                    <img src="{{ asset('storage/' . ltrim($reseller->logo_path, '/')) }}" alt="{{ $reseller->name }}" style="width: 38px; height: 38px; border-radius: 10px; object-fit: contain; background: #ffffff; border: 1px solid #e2e8f0; padding: 2px; flex-shrink: 0;">
                                @else
                                    <div class="ct-zone-dot">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                    </div>
                                @endif
                                <div style="min-width: 0;">
                                    <h3 class="ct-zone-name">{{ $reseller->name }}</h3>
                                    @if(!empty($reseller->contact_person))
                                        <p style="margin: 1px 0 0 0; font-size: 12px; color: #64748b; font-weight: 600;">{{ $reseller->contact_person }}</p>
                                    @endif
                                </div>
                            </div>
                            @if(!empty($reseller->address))
                                <p style="margin: 0; font-size: 12.5px; color: #475569; line-height: 1.45;">{{ $reseller->address }}</p>
                            @endif
                        </div>
                        @if($rPhone !== '')
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $rPhone) }}" class="ct-zone-link" style="font-family: ui-monospace, monospace;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="margin-right: 5px;"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                {{ $rPhone }}
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Google Map Embed (Dynamic) --}}
    @if(!empty($portal?->google_map_embed_url))
        <div class="ct-map-card">
            <iframe src="{{ $portal->google_map_embed_url }}" style="width: 100%; height: 340px; border: 0; display: block;" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    @endif
</section>
@endsection
