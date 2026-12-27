@extends('tenant-portal.layouts.app')

@section('title', __('যোগাযোগ ও কভারেজ এরিয়া') . ' - ' . ($displayBrandBn ?? $brandName))

@push('styles')
<style>
    .ct-page {
        background: #f8fafc;
        overflow-x: hidden;
    }
    .ct-hero {
        border-bottom: 1px solid #fde68a;
        background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 55%, #ffffff 100%);
        padding: 40px 16px 34px 16px;
        text-align: center;
    }
    .ct-hero-inner {
        max-width: 780px;
        margin: 0 auto;
    }
    .ct-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 14px;
        border-radius: 9999px;
        font-size: 11.5px;
        font-weight: 700;
        color: #92400e;
        background: #fef3c7;
        border: 1px solid #fde68a;
        margin-bottom: 12px;
    }
    .ct-title {
        font-size: 26px;
        font-weight: 800;
        line-height: 1.24;
        color: #0f172a;
        margin: 0;
    }
    @media (min-width: 640px) {
        .ct-hero { padding: 52px 24px 44px 24px; }
        .ct-title { font-size: 40px; }
    }
    .ct-title-accent {
        background: linear-gradient(90deg, #f59e0b, #ea580c);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .ct-subtitle {
        max-width: 620px;
        margin: 10px auto 0 auto;
        font-size: 13.5px;
        line-height: 1.65;
        color: #475569;
        font-weight: 500;
    }
    @media (min-width: 640px) {
        .ct-subtitle { font-size: 15px; }
    }
    .ct-hero-actions {
        margin-top: 20px;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        max-width: 360px;
        margin-left: auto;
        margin-right: auto;
    }
    @media (min-width: 640px) {
        .ct-hero-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            max-width: none;
            gap: 12px;
        }
    }
    .ct-btn-primary,
    .ct-btn-outline {
        height: 40px;
        padding: 0 18px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        text-decoration: none;
        white-space: nowrap;
        transition: transform 0.16s ease, box-shadow 0.16s ease, background-color 0.16s ease;
    }
    .ct-btn-primary {
        background: linear-gradient(90deg, #fdbc23, #f97316);
        color: #0f172a;
        box-shadow: 0 8px 20px -8px rgba(249, 115, 22, 0.55);
    }
    .ct-btn-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 12px 24px -8px rgba(249, 115, 22, 0.65);
    }
    .ct-btn-outline {
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #cbd5e1;
    }
    .ct-btn-outline:hover {
        border-color: #f59e0b;
        background: #fffbeb;
    }

    /* Container & Section Headers */
    .ct-wrap {
        width: 100%;
        max-width: 1240px;
        margin: 0 auto;
        padding: 28px 14px 48px 14px;
        box-sizing: border-box;
    }
    @media (min-width: 640px) {
        .ct-wrap { padding: 36px 24px 56px 24px; }
    }
    .ct-section {
        margin-top: 38px;
    }
    @media (min-width: 640px) {
        .ct-section { margin-top: 48px; }
    }
    .ct-section-head {
        text-align: center;
        max-width: 660px;
        margin: 0 auto 20px auto;
    }
    .ct-section-title {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        line-height: 1.28;
    }
    @media (min-width: 640px) {
        .ct-section-title { font-size: 30px; }
    }

    /* Primary 4-Card Info Strip */
    .ct-info-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px;
    }
    @media (min-width: 640px) {
        .ct-info-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }
    }
    @media (min-width: 1024px) {
        .ct-info-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }
    .ct-info-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        text-decoration: none;
        box-shadow: 0 4px 14px -8px rgba(15, 23, 42, 0.08);
        transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
        min-width: 0;
    }
    .ct-info-card:hover {
        transform: translateY(-2px);
        border-color: #fdbc23;
        box-shadow: 0 12px 24px -10px rgba(253, 188, 35, 0.3);
    }
    .ct-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #d97706;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .ct-info-body {
        min-width: 0;
        flex: 1;
    }
    .ct-label {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
        margin: 0 0 3px 0;
    }
    .ct-value {
        font-size: 13.5px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        line-height: 1.45;
        word-break: break-word;
    }

    /* Named Support Numbers Grid */
    .ct-num-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 10px;
    }
    @media (min-width: 640px) {
        .ct-num-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    }
    @media (min-width: 1024px) {
        .ct-num-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }
    .ct-num-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 13px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        text-decoration: none;
        transition: border-color 0.16s ease, box-shadow 0.16s ease, transform 0.16s ease;
    }
    .ct-num-card:hover {
        border-color: #fdbc23;
        transform: translateY(-2px);
        box-shadow: 0 10px 22px -10px rgba(253, 188, 35, 0.28);
    }
    .ct-call-pill {
        width: 34px;
        height: 34px;
        border-radius: 9999px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #059669;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    /* Social Support Bar */
    .ct-social-row {
        margin-top: 18px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .ct-social-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 36px;
        padding: 0 15px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none;
        color: #ffffff;
        transition: opacity 0.15s ease, transform 0.15s ease;
    }
    .ct-social-btn:hover { opacity: 0.92; transform: translateY(-1px); }

    /* Coverage Zones Grid */
    .ct-zone-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px;
    }
    @media (min-width: 640px) {
        .ct-zone-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    }
    @media (min-width: 1024px) {
        .ct-zone-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    .ct-zone-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: 3px solid #fde68a;
        border-radius: 14px;
        padding: 18px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 14px;
        box-shadow: 0 4px 14px -8px rgba(15, 23, 42, 0.07);
        transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
    }
    .ct-zone-card:hover {
        transform: translateY(-3px);
        border-color: #fdbc23;
        border-top-color: #f59e0b;
        box-shadow: 0 14px 26px -12px rgba(253, 188, 35, 0.35);
    }
    .ct-zone-head {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    .ct-zone-dot {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #fffbeb;
        border: 1px solid #fde68a;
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
        line-height: 1.3;
    }
    .ct-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    .ct-tag {
        font-size: 11px;
        font-weight: 600;
        color: #475569;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 3px 9px;
        border-radius: 9999px;
    }
    .ct-card-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 36px;
        padding: 0 14px;
        border-radius: 8px;
        background: #fffbeb;
        border: 1px solid #fdbc1f;
        color: #0f172a;
        font-size: 12.5px;
        font-weight: 800;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }
    .ct-card-btn:hover {
        background: #fdbc1f;
    }

    /* Reseller Cards */
    .ct-reseller-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 14px;
        box-shadow: 0 4px 14px -8px rgba(15, 23, 42, 0.08);
        transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
    }
    .ct-reseller-card:hover {
        transform: translateY(-3px);
        border-color: #fdbc23;
        box-shadow: 0 14px 26px -12px rgba(253, 188, 35, 0.32);
    }
    .ct-reseller-logo {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        object-fit: contain;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        padding: 3px;
        flex-shrink: 0;
    }
    .ct-reseller-call {
        width: 100%;
        height: 38px;
        border-radius: 8px;
        background: #0f172a;
        color: #ffffff;
        font-family: ui-monospace, SFMono-Regular, monospace;
        font-size: 13px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }
    .ct-reseller-call:hover {
        background: #1e293b;
        color: #fdbc1f;
    }

    /* Map Card */
    .ct-map-card {
        margin-top: 40px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 8px 24px -12px rgba(15, 23, 42, 0.1);
    }
    .ct-map-head {
        padding: 12px 18px;
        background: #fffdf5;
        border-bottom: 1px solid #fef3c7;
        font-size: 13.5px;
        font-weight: 800;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 8px;
    }
</style>
@endpush

@section('content')
@php
    $phoneVal = $portalPhone ?: ($tenant->phone ?? '');
    $emailVal = $portalEmail ?: ($tenant->email ?? '');
    $addrVal = $portalAddress ?: ($tenant->address ?? '');
    $namedNumbers = collect($portal?->support_numbers ?? [])->filter(fn ($n) => is_array($n) && !empty($n['phone']))->values();
@endphp

<div class="ct-page">
    {{-- Hero Header --}}
    <section class="ct-hero">
        <div class="ct-hero-inner">
            <span class="ct-badge">{{ __('২৪/৭ সাপোর্ট ও কাভারেজ তথ্য') }}</span>
            <h1 class="ct-title">
                {{ __('আমাদের সাথে') }}
                <span class="ct-title-accent">{{ __('যোগাযোগ করুন') }}</span>
            </h1>
            <p class="ct-subtitle">
                {{ __('যেকোনো কারিগরি সহায়তা, বিলিং তথ্য অথবা নতুন ফাইবার ইন্টারনেট সংযোগের জন্য সরাসরি আমাদের সাথে যোগাযোগ করুন।') }}
            </p>
            <div class="ct-hero-actions">
                @if($phoneVal !== '')
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phoneVal) }}" class="ct-btn-primary">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        <span>{{ __('কল করুন') }}</span>
                    </a>
                @endif
                <a href="{{ route('tenant.portal.new-connection') }}" class="ct-btn-outline">
                    <span>{{ __('নতুন সংযোগ') }} →</span>
                </a>
            </div>
        </div>
    </section>

    <section class="ct-wrap">
        {{-- 4-Card Primary Contact Strip --}}
        <div class="ct-info-grid">
            <a @if($phoneVal !== '') href="tel:{{ preg_replace('/[^0-9+]/', '', $phoneVal) }}" @endif class="ct-info-card">
                <div class="ct-icon">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                </div>
                <div class="ct-info-body">
                    <p class="ct-label">{{ __('হেল্পলাইন') }}</p>
                    <p class="ct-value" style="font-family: ui-monospace, monospace;">{{ $phoneVal !== '' ? $phoneVal : '—' }}</p>
                </div>
            </a>

            <a @if($emailVal !== '') href="mailto:{{ $emailVal }}" @endif class="ct-info-card">
                <div class="ct-icon">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                </div>
                <div class="ct-info-body">
                    <p class="ct-label">{{ __('ইমেইল') }}</p>
                    <p class="ct-value" style="font-size: 12.5px;">{{ $emailVal !== '' ? $emailVal : '—' }}</p>
                </div>
            </a>

            <div class="ct-info-card">
                <div class="ct-icon">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </div>
                <div class="ct-info-body">
                    <p class="ct-label">{{ __('অফিস ঠিকানা') }}</p>
                    <p class="ct-value" style="font-size: 12.5px;">{{ $addrVal !== '' ? $addrVal : '—' }}</p>
                </div>
            </div>

            <div class="ct-info-card">
                <div class="ct-icon">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <div class="ct-info-body">
                    <p class="ct-label">{{ __('অফিস সময়') }}</p>
                    <p class="ct-value" style="font-size: 12.5px;">{{ !empty($portal?->office_hours) ? $portal->office_hours : __('শনি - বৃহঃ সকাল ৯টা - রাত ৯টা') }}</p>
                </div>
            </div>
        </div>

        {{-- Instant Social Support Buttons --}}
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
        @if($namedNumbers->isNotEmpty())
            <div class="ct-section">
                <div class="ct-section-head">
                    <span class="ct-badge">{{ __('সাপোর্ট ও হেল্পলাইন') }}</span>
                    <h2 class="ct-section-title">
                        {{ __('সকল') }}
                        <span class="ct-title-accent">{{ __('যোগাযোগ নম্বরসমূহ') }}</span>
                    </h2>
                </div>
                <div class="ct-num-grid">
                    @foreach($namedNumbers as $item)
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $item['phone']) }}" class="ct-num-card">
                            <div class="ct-info-body">
                                <p class="ct-label">{{ $item['label'] ?: __('সাপোর্ট') }}</p>
                                <p class="ct-value" style="font-family: ui-monospace, monospace;">{{ $item['phone'] }}</p>
                            </div>
                            <span class="ct-call-pill" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Active Resellers / Support Points --}}
        @if(isset($resellers) && $resellers->isNotEmpty())
            <div class="ct-section">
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
                        <div class="ct-reseller-card">
                            <div style="display: flex; flex-direction: column; gap: 10px;">
                                <div class="ct-zone-head">
                                    @if(!empty($reseller->logo_path))
                                        <img src="{{ asset('storage/' . ltrim($reseller->logo_path, '/')) }}" alt="{{ $reseller->name }}" class="ct-reseller-logo">
                                    @else
                                        <div class="ct-zone-dot" style="width: 44px; height: 44px;">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                        </div>
                                    @endif
                                    <div style="min-width: 0;">
                                        <h3 class="ct-zone-name">{{ $reseller->name }}</h3>
                                        @if(!empty($reseller->contact_person))
                                            <p style="margin: 2px 0 0 0; font-size: 12px; color: #64748b; font-weight: 600;">{{ $reseller->contact_person }}</p>
                                        @endif
                                    </div>
                                </div>
                                @if(!empty($reseller->address))
                                    <p style="margin: 0; font-size: 12.5px; color: #475569; line-height: 1.5; display: flex; align-items: flex-start; gap: 6px;">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" style="flex-shrink: 0; margin-top: 2px;"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                        <span>{{ $reseller->address }}</span>
                                    </p>
                                @endif
                            </div>
                            @if($rPhone !== '')
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $rPhone) }}" class="ct-reseller-call">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                    <span>{{ $rPhone }}</span>
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Dynamic Coverage Areas --}}
        <div class="ct-section">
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
                            <a href="{{ route('tenant.portal.new-connection', ['area' => $zone->name]) }}" class="ct-card-btn" style="align-self: flex-start;">
                                <span>{{ __('সংযোগ নিন') }}</span>
                                <span>→</span>
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <div style="text-align: center; padding: 26px 16px; background: #ffffff; border: 1px dashed #fde68a; border-radius: 14px; font-size: 13.5px; color: #64748b;">
                    {{ __('কাভারেজ এরিয়ার তালিকা শীঘ্রই হালনাগাদ করা হবে। নতুন সংযোগের জন্য আমাদের হেল্পলাইনে যোগাযোগ করুন।') }}
                </div>
            @endif
        </div>

        {{-- Google Map Embed --}}
        @if(!empty($portal?->google_map_embed_url))
            <div class="ct-map-card">
                <div class="ct-map-head">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2.2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span>{{ __('আমাদের অফিসের অবস্থান') }}</span>
                </div>
                <iframe src="{{ $portal->google_map_embed_url }}" style="width: 100%; height: 340px; border: 0; display: block;" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        @endif
    </section>
</div>
@endsection
