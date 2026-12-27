@extends('tenant-portal.layouts.app')

@section('title', __('এফটিপি সার্ভার') . ' - ' . $brandName)

@push('styles')
<style>
    .ftp-hero {
        border-bottom: 1px solid #fef3c7;
        background: linear-gradient(135deg, #fffdf8 0%, #fff7e2 52%, #ffffff 100%);
        padding: 36px 16px 28px 16px;
        text-align: center;
    }
    .ftp-badge {
        display: inline-flex;
        align-items: center;
        padding: 5px 14px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 700;
        color: #1e293b;
        background: #fef9c3;
        border: 1px solid #fde68a;
        margin-bottom: 10px;
    }
    .ftp-title {
        font-size: 28px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        line-height: 1.2;
    }
    @media (min-width: 640px) { .ftp-title { font-size: 36px; } }
    .ftp-sub {
        max-width: 620px;
        margin: 8px auto 0 auto;
        font-size: 14px;
        color: #475569;
        line-height: 1.6;
    }
    .ftp-wrap {
        width: 100%;
        max-width: 1280px;
        margin: 0 auto;
        padding: 24px 16px 48px 16px;
        box-sizing: border-box;
    }
    .ftp-topbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 16px;
    }
    .ftp-btn-outline {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }
    .ftp-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        border-radius: 8px;
        background: #fdbc1f;
        color: #0f172a;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 4px 12px rgba(253, 188, 31, 0.35);
    }
    .ftp-frame-card {
        border-radius: 16px;
        overflow: hidden;
        border: 1px solid #fde68a;
        background: #ffffff;
        box-shadow: 0 12px 30px -8px rgba(15, 23, 42, 0.12);
    }
    .ftp-frame-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 12px 16px;
        background: #fffdf5;
        border-bottom: 1px solid #fef3c7;
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
    }
    .ftp-iframe {
        width: 100%;
        height: 70vh;
        min-height: 460px;
        border: 0;
        display: block;
        background: #f8fafc;
    }
    .ftp-note {
        margin-top: 12px;
        padding: 10px 14px;
        border-radius: 10px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #78350f;
        font-size: 12.5px;
        text-align: center;
        line-height: 1.5;
    }
    .ftp-servers-title {
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        margin: 28px 0 14px 0;
    }
    .ftp-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 14px;
    }
    @media (min-width: 640px) { .ftp-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .ftp-card {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 18px 16px;
        border-radius: 14px;
        background: rgba(255, 253, 245, 0.94);
        border: 1px solid #fef3c7;
        text-decoration: none;
        box-shadow: 0 4px 14px -4px rgba(15, 23, 42, 0.05);
        transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .ftp-card:hover {
        transform: translateY(-4px);
        border-color: rgba(251, 191, 36, 0.75);
        box-shadow: 0 14px 28px -8px rgba(253, 188, 35, 0.25);
    }
    .ftp-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: rgba(253, 188, 31, 0.16);
        color: #d97706;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .ftp-card-name {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 2px 0;
    }
    .ftp-card-sub {
        font-size: 12px;
        color: #64748b;
        margin: 0;
        font-weight: 600;
    }
    @media (max-width: 639px) {
        .ftp-iframe { height: 60vh; min-height: 360px; }
        .ftp-topbar { flex-direction: column; align-items: stretch; }
        .ftp-btn-outline, .ftp-btn-primary { justify-content: center; }
    }
</style>
@endpush

@section('content')
<section class="ftp-hero">
    <div style="max-width: 760px; margin: 0 auto;">
        <span class="ftp-badge">{{ __('ডিজিটাল সেবা') }}</span>
        <h1 class="ftp-title">{{ __('এফটিপি সার্ভার') }}</h1>
        <p class="ftp-sub">{{ __('হাই-স্পিড ডাউনলোড — FlixHub সহ আমাদের জনপ্রিয় FTP সার্ভারসমূহ।') }}</p>
    </div>
</section>

<section class="ftp-wrap">
    <div class="ftp-topbar">
        <a href="{{ route('tenant.portal.services') }}" class="ftp-btn-outline">← {{ __('সব ডিজিটাল সেবাসমূহ') }}</a>
        <a href="https://ftp.flixhub.net/" target="_blank" rel="noopener noreferrer" class="ftp-btn-primary">
            {{ __('FlixHub নতুন ট্যাবে খুলুন') }} ↗
        </a>
    </div>

    <div class="ftp-frame-card">
        <div class="ftp-frame-head">
            <span>FlixHub FTP — ftp.flixhub.net</span>
            <a href="https://ftp.flixhub.net/" target="_blank" rel="noopener noreferrer" style="color: #d97706; text-decoration: none; font-weight: 700;">
                {{ __('সরাসরি ওপেন করুন') }} ↗
            </a>
        </div>
        <iframe src="https://ftp.flixhub.net/"
                title="FlixHub FTP Server"
                class="ftp-iframe"
                loading="lazy"
                allowfullscreen></iframe>
    </div>

    <div class="ftp-note">
        {{ __('নোট: যদি আপনার ব্রাউজারে এমবেডেড সার্ভার লোড না হয়, তবে উপরের "FlixHub নতুন ট্যাবে খুলুন ↗" বাটনে ক্লিক করে সরাসরি ব্রাউজ করুন।') }}
    </div>

    <h2 class="ftp-servers-title">{{ __('অন্যান্য এফটিপি সার্ভারসমূহ') }}</h2>
    <div class="ftp-grid">
        <a href="https://ftp.flixhub.net/" target="_blank" rel="noopener noreferrer" class="ftp-card">
            <div class="ftp-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>
            </div>
            <div>
                <h3 class="ftp-card-name">FlixHub FTP</h3>
                <p class="ftp-card-sub">Movies &amp; Series</p>
            </div>
        </a>

        <a href="https://crazyctg.com/" target="_blank" rel="noopener noreferrer" class="ftp-card">
            <div class="ftp-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="4"/><path d="M6 12h4M8 10v4M15 11h.01M18 13h.01"/></svg>
            </div>
            <div>
                <h3 class="ftp-card-name">Crazy CTG</h3>
                <p class="ftp-card-sub">Games &amp; Softwares</p>
            </div>
        </a>

        <a href="http://timepassbd.live/" target="_blank" rel="noopener noreferrer" class="ftp-card">
            <div class="ftp-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            </div>
            <div>
                <h3 class="ftp-card-name">Timepass BD</h3>
                <p class="ftp-card-sub">Movies &amp; Series</p>
            </div>
        </a>
    </div>
</section>
@endsection
