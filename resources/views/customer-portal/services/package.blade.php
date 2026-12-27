@extends('customer-portal.layouts.app')

@section('title', __('আমার ইন্টারনেট'))

@push('styles')
<style>
    .cpp-wrap {
        display: flex;
        flex-direction: column;
        gap: 12px;
        user-select: none;
    }
    .cpp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 26px -14px rgba(15, 23, 42, 0.16), 0 2px 6px -2px rgba(15, 23, 42, 0.04);
        padding: 15px;
    }
    .cpp-status-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-bottom: 12px;
        margin-bottom: 12px;
        border-bottom: 1px solid #f1f5f9;
        flex-wrap: nowrap;
    }
    .cpp-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 11px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 800;
        white-space: nowrap;
    }
    .cpp-status-dot {
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        flex-shrink: 0;
    }
    @keyframes cpp-pulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.55; transform: scale(1.2); }
    }
    .cpp-pulse {
        animation: cpp-pulse 1.8s ease-in-out infinite;
    }
    .cpp-gauge-wrap {
        position: relative;
        width: 196px;
        height: 128px;
        margin: 0 auto;
        display: flex;
        align-items: flex-end;
        justify-content: center;
    }
    .cpp-speed-strip {
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .cpp-speed-box {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        padding: 9px 10px;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        min-width: 0;
    }
    .cpp-speed-icon {
        width: 30px;
        height: 30px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        flex-shrink: 0;
    }
    .cpp-two-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .cpp-ring-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 8px 20px -14px rgba(15, 23, 42, 0.14);
        padding: 13px 12px;
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    .cpp-ring-box {
        position: relative;
        width: 52px;
        height: 52px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .cpp-month-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .cpp-month-tile {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 8px;
        text-align: center;
        min-width: 0;
    }
    .cpp-details-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }
    .cpp-detail-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        padding: 9px 11px;
        min-width: 0;
    }
    .cpp-detail-item.cpp-full {
        grid-column: span 2 / span 2;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .cpp-detail-item.cpp-highlight {
        background: #f0f9ff;
        border-color: #bae6fd;
    }
    .cpp-detail-label {
        margin: 0;
        font-size: 10.5px;
        font-weight: 600;
        color: #64748b;
        line-height: 1.25;
    }
    .cpp-detail-val {
        margin: 2px 0 0 0;
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.3;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .cpp-cta-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        height: 46px;
        border-radius: 12px;
        background: linear-gradient(135deg, #07192f 0%, #0b2c52 55%, #0284c7 100%);
        color: #ffffff;
        font-size: 14px;
        font-weight: 800;
        text-decoration: none;
        box-shadow: 0 10px 22px -8px rgba(2, 132, 199, 0.55);
        transition: transform 0.1s ease, opacity 0.15s ease;
    }
    .cpp-cta-btn:active {
        transform: scale(0.97);
    }
    @media (max-width: 390px) {
        .cpp-two-grid {
            grid-template-columns: 1fr;
        }
        .cpp-month-tile {
            padding: 9px 5px;
        }
    }
</style>
@endpush

@section('hero')
<div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 10px;">
    <div style="min-width: 0;">
        <h2 style="margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; line-height: 1.25;">{{ __('আমার ইন্টারনেট') }}</h2>
        <p style="margin: 2px 0 0 0; font-size: 11.5px; color: #bae6fd; line-height: 1.35;">{{ __('সংযোগ স্ট্যাটাস, লাইভ স্পিড ও প্যাকেজের তথ্য') }}</p>
    </div>
    <svg viewBox="0 0 88 60" style="width: 72px; height: 50px; flex-shrink: 0;" aria-hidden="true">
        <path d="M24 21a28 28 0 0 1 40 0" fill="none" stroke="#7dd3fc" stroke-width="3.2" stroke-linecap="round"/>
        <path d="M31 28a19 19 0 0 1 26 0" fill="none" stroke="#bae6fd" stroke-width="3.2" stroke-linecap="round"/>
        <path d="M38 35a10 10 0 0 1 12 0" fill="none" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round"/>
        <rect x="22" y="29" width="3.5" height="16" rx="1.75" fill="#e0f2fe"/>
        <rect x="62.5" y="29" width="3.5" height="16" rx="1.75" fill="#e0f2fe"/>
        <rect x="14" y="42" width="60" height="13" rx="6.5" fill="#ffffff"/>
        <circle cx="24" cy="48.5" r="1.8" fill="#16a34a"/>
        <circle cx="30.5" cy="48.5" r="1.8" fill="#0284c7"/>
        <circle cx="37" cy="48.5" r="1.8" fill="#38bdf8"/>
        <rect x="52" y="47.5" width="12" height="2" rx="1" fill="#0b2c52" fill-opacity="0.35"/>
    </svg>
</div>
@endsection

@section('content')
@php
    $isOnline = (bool) ($usageSummary['is_online'] ?? (strtolower((string) ($customer->online_status ?? '')) === 'online'));
    $effectiveStatus = strtolower((string) ($customer->effective_status ?? 'active'));
    $isActive = $effectiveStatus === 'active';
    $download = (int) ($customer->package?->download_speed ?? 0);
    $upload = (int) ($customer->package?->upload_speed ?? 0);
    $quotaGb = (float) ($customer->package?->data_limit_gb ?? 0);
    $daysLeft = $customer->expiry_date ? max(0, (int) \Carbon\Carbon::today()->diffInDays($customer->expiry_date, false)) : null;
    $validityPct = $daysLeft !== null ? min(100, max(0, (int) round(($daysLeft / 30) * 100))) : 0;
    $currentSpeedMbps = (float) ($usageSummary['current_speed_mbps'] ?? 0);
    $downloadHuman = (string) ($usageSummary['download_human'] ?? '0.00 Mbps');
    $uploadHuman = (string) ($usageSummary['upload_human'] ?? '0.00 Mbps');
    $needleAngle = (int) ($usageSummary['needle_angle'] ?? -120);
    $connectedSince = (string) ($usageSummary['connected_since'] ?? ($isOnline ? __('অনলাইন') : __('অফলাইন')));
    $downloadGb = (float) ($usageSummary['download_gb'] ?? 0);
    $uploadGb = (float) ($usageSummary['upload_gb'] ?? 0);
    $usedGb = (float) ($usageSummary['used_gb'] ?? 0);
    $monthStart = now()->startOfMonth()->translatedFormat('d M');
    $monthEnd = now()->endOfMonth()->translatedFormat('d M');

    $validityCirc = 2 * pi() * 21;
    $validityOffset = $validityCirc - (($validityPct / 100) * $validityCirc);

    $statusText = $isOnline ? __('অনলাইন') : ($isActive ? __('অফলাইন') : match ($effectiveStatus) {
        'suspended' => __('স্থগিত'),
        'expired' => __('মেয়াদোত্তীর্ণ'),
        'disabled' => __('নিষ্ক্রিয়'),
        default => ucfirst($effectiveStatus),
    });
    $statusBg = $isOnline ? '#dcfce7' : ($isActive ? '#fef3c7' : '#ffe4e6');
    $statusColor = $isOnline ? '#15803d' : ($isActive ? '#b45309' : '#be123c');
    $statusDot = $isOnline ? '#16a34a' : ($isActive ? '#d97706' : '#e11d48');

    $fmtData = static function (float $gb): string {
        if ($gb > 0 && $gb < 1) {
            return number_format($gb * 1024, 1) . ' MB';
        }
        return number_format($gb, 2) . ' GB';
    };

    $fmtSpeed = static function ($val): string {
        $raw = trim((string) ($val ?? ''));
        if ($raw === '' || $raw === '0') {
            return '—';
        }
        return is_numeric($raw) ? ($raw . ' Mbps') : $raw;
    };

    $pkg = $customer->package;
    $internetSpeedLabel = $download > 0
        ? ($download . ' Mbps' . ($upload > 0 ? (' / ' . $upload . ' Mbps') : ''))
        : ($customer->bandwidth ?: ($customer->package_display_name ?: __('আনলিমিটেড')));
    $fbSpeedLabel = $fmtSpeed($pkg?->facebook_speed);
    $ytSpeedLabel = $fmtSpeed($pkg?->youtube_speed);
    $bdixSpeedLabel = $fmtSpeed($pkg?->bdix_speed);
@endphp

<section class="cpp-wrap" data-live-url="{{ route('customer.portal.package.live') }}">
    {{-- 1. Real-Time Speedometer & Connection Card --}}
    <div class="cpp-card">
        <div class="cpp-status-row">
            <span id="live-status-pill" class="cpp-status-pill" style="background: {{ $statusBg }}; color: {{ $statusColor }};">
                <span id="live-status-dot" class="cpp-status-dot {{ $isOnline ? 'cpp-pulse' : '' }}" style="background: {{ $statusDot }};"></span>
                <span id="live-status-text">{{ $statusText }}</span>
            </span>
            <span style="display: inline-flex; align-items: center; gap: 5px; font-size: 11px; color: #475569; font-weight: 600; white-space: nowrap; min-width: 0; overflow: hidden; text-overflow: ellipsis;">
                <i class="far fa-clock" style="color: #0284c7;"></i>
                <span id="live-connected-since" style="color: #0f172a; font-weight: 700;">{{ $connectedSince }}</span>
            </span>
        </div>

        <div class="cpp-gauge-wrap">
            <svg viewBox="0 0 180 116" style="width: 100%; height: 100%; overflow: visible;" aria-hidden="true">
                <defs>
                    <linearGradient id="cpLiveSpeedArc" x1="0%" y1="100%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#0284c7"/>
                        <stop offset="55%" stop-color="#0ea5e9"/>
                        <stop offset="100%" stop-color="#0b2c52"/>
                    </linearGradient>
                </defs>
                <path d="M 46.8 78 A 50 50 0 1 1 133.2 78" fill="none" stroke="#e2e8f0" stroke-width="9" stroke-linecap="round"/>
                <path d="M 46.8 78 A 50 50 0 1 1 133.2 78" fill="none" stroke="url(#cpLiveSpeedArc)" stroke-width="9" stroke-linecap="round"/>
                @foreach(range(-120, 120, 20) as $deg)
                    <line x1="90" y1="10" x2="90" y2="{{ $deg % 40 === 0 ? 17 : 14 }}"
                          stroke="#0369a1" stroke-opacity="{{ $deg % 40 === 0 ? '0.8' : '0.35' }}"
                          stroke-width="{{ $deg % 40 === 0 ? '1.8' : '1.1' }}" stroke-linecap="round"
                          transform="rotate({{ $deg }} 90 53)"/>
                @endforeach
                <g id="live-speed-needle"
                   data-angle="{{ $needleAngle }}"
                   style="transform-origin: 90px 53px; transform: rotate({{ $needleAngle }}deg); transition: transform 0.8s cubic-bezier(0.22, 1, 0.36, 1);">
                    <polygon points="87.8,53 90,19 92.2,53" fill="#0b2c52"/>
                    <circle cx="90" cy="53" r="5" fill="#ffffff" stroke="#0284c7" stroke-width="2.5"/>
                </g>
            </svg>
            <div style="position: absolute; left: 0; right: 0; bottom: 0; text-align: center; pointer-events: none;">
                <p id="live-current-speed" style="margin: 0; font-size: 20px; font-weight: 800; font-family: 'Inter', monospace; color: #0b2c52; line-height: 1.05;">
                    {{ number_format($currentSpeedMbps, 2) }} Mbps
                </p>
                <p style="margin: 2px 0 0 0; font-size: 10.5px; font-weight: 600; color: #64748b;">{{ __('বর্তমান লাইভ স্পিড') }}</p>
            </div>
        </div>

        <div class="cpp-speed-strip">
            <div class="cpp-speed-box">
                <span class="cpp-speed-icon" style="background: #e0f2fe; color: #0284c7;"><i class="fas fa-arrow-down"></i></span>
                <div style="min-width: 0;">
                    <p id="live-download-speed" style="margin: 0; font-size: 12.5px; font-weight: 800; font-family: 'Inter', monospace; color: #0f172a; white-space: nowrap;">{{ $downloadHuman }}</p>
                    <p style="margin: 0; font-size: 10px; color: #64748b; font-weight: 600;">{{ __('ডাউনলোড') }}</p>
                </div>
            </div>
            <div class="cpp-speed-box">
                <span class="cpp-speed-icon" style="background: #dcfce7; color: #15803d;"><i class="fas fa-arrow-up"></i></span>
                <div style="min-width: 0;">
                    <p id="live-upload-speed" style="margin: 0; font-size: 12.5px; font-weight: 800; font-family: 'Inter', monospace; color: #0f172a; white-space: nowrap;">{{ $uploadHuman }}</p>
                    <p style="margin: 0; font-size: 10px; color: #64748b; font-weight: 600;">{{ __('আপলোড') }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Data Quota & Validity Cards --}}
    <div class="cpp-two-grid">
        <div class="cpp-ring-card">
            <div class="cpp-ring-box">
                <svg viewBox="0 0 56 56" style="width: 100%; height: 100%; transform: rotate(-90deg);" aria-hidden="true">
                    <circle cx="28" cy="28" r="21" fill="none" stroke="#e0f2fe" stroke-width="6"/>
                    <circle cx="28" cy="28" r="21" fill="none" stroke="#0284c7" stroke-width="6"/>
                </svg>
                <span style="position: absolute; font-size: {{ $quotaGb > 0 ? '10.5px' : '19px' }}; font-weight: 800; color: #0284c7; line-height: 1;">
                    {{ $quotaGb > 0 ? (number_format($quotaGb, 0) . 'G') : '∞' }}
                </span>
            </div>
            <div style="min-width: 0;">
                <p style="margin: 0; font-size: 10.5px; color: #64748b; font-weight: 600;">{{ __('ডেটা লিমিট') }}</p>
                <p style="margin: 1px 0 0 0; font-size: 14px; font-weight: 800; color: #0f172a; line-height: 1.25;">
                    {{ $quotaGb > 0 ? (number_format($quotaGb, 0) . ' GB') : __('আনলিমিটেড') }}
                </p>
                <p style="margin: 1px 0 0 0; font-size: 10px; color: #64748b;">
                    {{ $quotaGb > 0 ? __('মাসিক কোটা') : __('কোনো FUP লিমিট নেই') }}
                </p>
            </div>
        </div>

        <div class="cpp-ring-card">
            <div class="cpp-ring-box">
                <svg viewBox="0 0 56 56" style="width: 100%; height: 100%; transform: rotate(-90deg);" aria-hidden="true">
                    <circle cx="28" cy="28" r="21" fill="none" stroke="#e2e8f0" stroke-width="6"/>
                    <circle cx="28" cy="28" r="21" fill="none" stroke="{{ $daysLeft !== null && $daysLeft <= 3 ? '#e11d48' : '#059669' }}" stroke-width="6"
                            stroke-linecap="round"
                            stroke-dasharray="{{ number_format($validityCirc, 2, '.', '') }}"
                            stroke-dashoffset="{{ number_format($validityOffset, 2, '.', '') }}"/>
                </svg>
                <span style="position: absolute; font-size: 11px; font-weight: 800; font-family: 'Inter', monospace; color: #0f172a;">
                    {{ $daysLeft !== null ? $daysLeft : '—' }}
                </span>
            </div>
            <div style="min-width: 0;">
                <p style="margin: 0; font-size: 10.5px; color: #64748b; font-weight: 600;">{{ __('মেয়াদ বাকি') }}</p>
                <p style="margin: 1px 0 0 0; font-size: 14px; font-weight: 800; color: {{ $daysLeft !== null && $daysLeft <= 3 ? '#be123c' : '#0f172a' }}; line-height: 1.25;">
                    {{ $daysLeft !== null ? ($daysLeft . ' ' . __('দিন')) : __('নির্ধারিত নয়') }}
                </p>
                <p style="margin: 1px 0 0 0; font-size: 10px; color: #64748b;">{{ $customer->expiry_date?->format('d M, Y') ?? '—' }}</p>
            </div>
        </div>
    </div>

    {{-- 3. This Month's Usage (Real-Time) --}}
    <div class="cpp-card">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 11px;">
            <p style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                <i class="fas fa-chart-simple" style="color: #0284c7;"></i>
                <span>{{ __('এই মাসের ব্যবহার') }}</span>
            </p>
            <span style="border-radius: 9999px; background: #f0f9ff; border: 1px solid #bae6fd; padding: 2px 9px; font-size: 10.5px; font-weight: 700; color: #0369a1; white-space: nowrap;">
                {{ $monthStart }} – {{ $monthEnd }}
            </span>
        </div>

        <div class="cpp-month-grid">
            <div class="cpp-month-tile">
                <p style="margin: 0; font-size: 10px; font-weight: 700; color: #0284c7;">↓ {{ __('ডাউনলোড') }}</p>
                <p id="live-month-dl" style="margin: 3px 0 0 0; font-size: 12.5px; font-weight: 800; font-family: 'Inter', monospace; color: #0f172a;">{{ $fmtData($downloadGb) }}</p>
            </div>
            <div class="cpp-month-tile">
                <p style="margin: 0; font-size: 10px; font-weight: 700; color: #15803d;">↑ {{ __('আপলোড') }}</p>
                <p id="live-month-ul" style="margin: 3px 0 0 0; font-size: 12.5px; font-weight: 800; font-family: 'Inter', monospace; color: #0f172a;">{{ $fmtData($uploadGb) }}</p>
            </div>
            <div class="cpp-month-tile" style="background: #f0f9ff; border-color: #bae6fd;">
                <p style="margin: 0; font-size: 10px; font-weight: 700; color: #0b2c52;">{{ __('মোট ব্যবহৃত') }}</p>
                <p id="live-month-total" style="margin: 3px 0 0 0; font-size: 12.5px; font-weight: 800; font-family: 'Inter', monospace; color: #0b2c52;">{{ $fmtData($usedGb) }}</p>
            </div>
        </div>
    </div>

    {{-- 4. Current Package Details --}}
    <div class="cpp-card">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-bottom: 10px; margin-bottom: 11px; border-bottom: 1px solid #f1f5f9;">
            <p style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                <i class="fas fa-box" style="color: #0284c7;"></i>
                <span>{{ __('বর্তমান প্যাকেজের বিস্তারিত') }}</span>
            </p>
            <span style="padding: 2px 9px; border-radius: 9999px; font-size: 10.5px; font-weight: 800; background: {{ $isActive ? '#dcfce7' : '#ffe4e6' }}; color: {{ $isActive ? '#15803d' : '#be123c' }};">
                {{ $isActive ? __('সক্রিয়') : $statusText }}
            </span>
        </div>

        <div class="cpp-details-grid">
            <div class="cpp-detail-item cpp-highlight">
                <p class="cpp-detail-label">{{ __('প্যাকেজের নাম') }}</p>
                <p class="cpp-detail-val">{{ $customer->package_display_name ?: __('নির্ধারিত নয়') }}</p>
            </div>
            <div class="cpp-detail-item cpp-highlight">
                <p class="cpp-detail-label">{{ __('মাসিক বিল') }}</p>
                <p class="cpp-detail-val" style="font-family: 'Inter', monospace; color: #0b2c52;">@currency($customer->monthly_bill)</p>
            </div>
            <div class="cpp-detail-item">
                <p class="cpp-detail-label">{{ __('ইন্টারনেট স্পিড') }}</p>
                <p class="cpp-detail-val" style="font-family: 'Inter', monospace;">{{ $internetSpeedLabel }}</p>
            </div>
            <div class="cpp-detail-item">
                <p class="cpp-detail-label">{{ __('BDIX স্পিড') }}</p>
                <p class="cpp-detail-val" style="font-family: 'Inter', monospace;">{{ $bdixSpeedLabel }}</p>
            </div>
            <div class="cpp-detail-item">
                <p class="cpp-detail-label">{{ __('Facebook স্পিড') }}</p>
                <p class="cpp-detail-val" style="font-family: 'Inter', monospace;">{{ $fbSpeedLabel }}</p>
            </div>
            <div class="cpp-detail-item">
                <p class="cpp-detail-label">{{ __('YouTube স্পিড') }}</p>
                <p class="cpp-detail-val" style="font-family: 'Inter', monospace;">{{ $ytSpeedLabel }}</p>
            </div>
            <div class="cpp-detail-item cpp-full">
                <span class="cpp-detail-label">{{ __('কানেকশন ও ইউজারনেম') }}</span>
                <span class="cpp-detail-val" style="margin: 0; font-family: 'Inter', monospace; font-size: 12px;">
                    {{ strtoupper((string) ($customer->connection_type ?: 'PPPoE')) }} · {{ $customer->username ?: '—' }}
                </span>
            </div>
            <div class="cpp-detail-item cpp-full">
                <span class="cpp-detail-label">{{ __('জোন ও মেয়াদ শেষের তারিখ') }}</span>
                <span class="cpp-detail-val" style="margin: 0; font-size: 12px;">
                    {{ $customer->zone?->name ?? '—' }} · {{ $customer->expiry_date?->format('d M, Y') ?? __('নির্ধারিত নয়') }}
                </span>
            </div>
        </div>

        @if(!empty($pkg?->description))
            <p style="margin: 10px 0 0 0; border-radius: 10px; background: #f0f9ff; border: 1px solid #e0f2fe; padding: 9px 11px; font-size: 11.5px; color: #334155; line-height: 1.5;">
                {{ $pkg->description }}
            </p>
        @endif
    </div>

    {{-- 5. Upgrade / Change Package CTA --}}
    <a href="{{ route('customer.portal.package.change') }}" class="cpp-cta-btn">
        <i class="fas fa-rocket" aria-hidden="true"></i>
        <span>{{ __('প্যাকেজ পরিবর্তন / আপগ্রেড করুন') }}</span>
        <span aria-hidden="true">→</span>
    </a>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const section = document.querySelector('[data-live-url]');
    if (!section) return;
    const url = section.dataset.liveUrl;

    const fmtData = (gb) => {
        if (gb > 0 && gb < 1) return (gb * 1024).toFixed(1) + ' MB';
        return gb.toFixed(2) + ' GB';
    };

    const poll = async () => {
        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) return;
            const d = await res.json();
            const speedEl = document.getElementById('live-current-speed');
            const dlEl = document.getElementById('live-download-speed');
            const ulEl = document.getElementById('live-upload-speed');
            const needleEl = document.getElementById('live-speed-needle');
            const sinceEl = document.getElementById('live-connected-since');
            const mDl = document.getElementById('live-month-dl');
            const mUl = document.getElementById('live-month-ul');
            const mTot = document.getElementById('live-month-total');

            if (speedEl && typeof d.current_speed_mbps === 'number') speedEl.textContent = d.current_speed_mbps.toFixed(2) + ' Mbps';
            if (dlEl && d.download_human) dlEl.textContent = d.download_human;
            if (ulEl && d.upload_human) ulEl.textContent = d.upload_human;
            if (needleEl && typeof d.needle_angle === 'number') {
                const prev = parseFloat(needleEl.dataset.angle || '-120');
                const next = Math.round(prev * 0.45 + d.needle_angle * 0.55);
                needleEl.dataset.angle = String(next);
                needleEl.style.transform = `rotate(${next}deg)`;
            }
            if (sinceEl && d.connected_since) sinceEl.textContent = d.connected_since;
            if (mDl && typeof d.download_gb === 'number') mDl.textContent = fmtData(d.download_gb);
            if (mUl && typeof d.upload_gb === 'number') mUl.textContent = fmtData(d.upload_gb);
            if (mTot && typeof d.used_gb === 'number') mTot.textContent = fmtData(d.used_gb);
        } catch (e) {}
    };
    setInterval(poll, 4000);
});
</script>
@endpush
