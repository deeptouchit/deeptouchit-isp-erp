@extends('customer-portal.layouts.app')

@section('title', __('হোম'))

@push('styles')
<style>
    .cpd-wrap {
        display: flex;
        flex-direction: column;
        gap: 12px;
        user-select: none;
    }
    .cpd-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 26px -14px rgba(15, 23, 42, 0.16), 0 2px 6px -2px rgba(15, 23, 42, 0.04);
        padding: 15px;
    }
    .cpd-btn-primary:active,
    .cpd-btn-outline:active,
    .cpd-quick-item:active,
    .cpd-list-row:active {
        transform: scale(0.95);
    }
    .cpd-top-status-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: nowrap;
        margin-top: 12px;
        padding-top: 11px;
        border-top: 1px solid #f1f5f9;
    }
    .cpd-btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        width: 100%;
        height: 42px;
        padding: 0 16px;
        border-radius: 10px;
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        box-shadow: 0 6px 14px -5px rgba(2, 132, 199, 0.5);
    }
    .cpd-btn-outline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 100%;
        height: 38px;
        padding: 0 14px;
        border-radius: 9px;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.4);
        color: #ffffff;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }
    /* bKash/Fintech-style Unified Quick Links Card */
    .cpd-quick-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 26px -14px rgba(15, 23, 42, 0.16), 0 2px 6px -2px rgba(15, 23, 42, 0.04);
        padding: 13px 10px 14px 10px;
    }
    .cpd-quick-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 0 4px 11px 4px;
        margin-bottom: 6px;
        border-bottom: 1px solid #f1f5f9;
    }
    .cpd-quick-title {
        margin: 0;
        font-size: 13.5px;
        font-weight: 800;
        color: #0f172a;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        line-height: 1.4;
    }
    .cpd-quick-count {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        border-radius: 9999px;
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        color: #0369a1;
        font-size: 10.5px;
        font-weight: 700;
        line-height: 1.4;
        white-space: nowrap;
    }
    .cpd-quick-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 6px 2px;
    }
    .cpd-quick-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-start;
        gap: 6px;
        padding: 8px 3px 6px 3px;
        border-radius: 13px;
        text-align: center;
        text-decoration: none;
        color: #1e293b;
        background: transparent;
        transition: background-color 0.14s ease, transform 0.1s ease;
    }
    .cpd-quick-item:hover {
        background: #f8fafc;
    }
    .cpd-quick-icon {
        width: 46px;
        height: 46px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
        transition: transform 0.14s ease, box-shadow 0.14s ease;
    }
    .cpd-quick-item:hover .cpd-quick-icon {
        transform: translateY(-2px);
        box-shadow: 0 6px 14px -6px rgba(15, 23, 42, 0.22);
    }
    .cpd-quick-label {
        font-size: 11px;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.32;
        padding: 0 2px;
        max-width: 100%;
        word-break: keep-all;
    }
    @media (min-width: 540px) {
        .cpd-quick-card {
            padding: 14px 14px 16px 14px;
        }
        .cpd-quick-grid {
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 10px 4px;
        }
        .cpd-quick-icon {
            width: 48px;
            height: 48px;
            border-radius: 17px;
            font-size: 19px;
        }
        .cpd-quick-label {
            font-size: 11.5px;
        }
    }
    .cpd-usage-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 12px;
    }
    .cpd-usage-grid {
        display: grid;
        grid-template-columns: auto 1fr auto;
        gap: 14px;
        align-items: center;
    }
    .cpd-usage-total {
        padding-left: 12px;
        border-left: 1px solid #e2e8f0;
        text-align: right;
    }
    .cpd-pkg-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px;
    }
    .cpd-pkg-card {
        background: linear-gradient(145deg, #07192f 0%, #0b2c52 60%, #0e4376 100%);
        color: #ffffff;
        border-radius: 14px;
        padding: 14px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 10px;
        box-shadow: 0 6px 18px -8px rgba(7, 25, 47, 0.45);
        min-width: 0;
    }
    .cpd-due-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 14px;
        padding: 14px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 10px;
        box-shadow: 0 4px 14px -6px rgba(15, 23, 42, 0.08);
        min-width: 0;
    }
    .cpd-list-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-bottom: 9px;
        margin-bottom: 8px;
        border-bottom: 1px solid #f1f5f9;
    }
    .cpd-list-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 0;
        border-bottom: 1px dashed #e2e8f0;
        text-decoration: none;
        color: inherit;
    }
    .cpd-list-row:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }
    .cpd-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 9999px;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }
    .cpd-empty {
        padding: 10px 0 4px 0;
        text-align: center;
        font-size: 12px;
        color: #64748b;
    }
    @media (max-width: 420px) {
        .cpd-usage-grid {
            grid-template-columns: auto 1fr;
        }
        .cpd-usage-total {
            grid-column: span 2 / span 2;
            padding-left: 0;
            padding-top: 10px;
            border-left: 0;
            border-top: 1px solid #e2e8f0;
            text-align: left;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
    }
</style>
@endpush

@section('hero')
<div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 10px;">
    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
        <div style="width: 48px; height: 48px; border-radius: 9999px; background: linear-gradient(135deg, rgba(56,189,248,0.32), rgba(255,255,255,0.16)); border: 2px solid rgba(255,255,255,0.75); color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 19px; flex-shrink: 0; box-shadow: 0 6px 16px rgba(0,0,0,0.18);">
            {{ mb_strtoupper(mb_substr($customer->name ?? 'C', 0, 1, 'UTF-8'), 'UTF-8') }}
        </div>
        <div style="min-width: 0;">
            <p style="margin: 0; font-size: 11.5px; color: #bae6fd; line-height: 1.25;">{{ __('স্বাগতম,') }}</p>
            <h2 id="dashboard-title" style="margin: 0; font-size: 18.5px; font-weight: 800; color: #ffffff; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $customer->name }}</h2>
            <p style="margin: 1px 0 0 0; font-size: 11.5px; color: #cbd5e1; font-family: 'Inter', monospace;">ID: {{ $customer->customer_id }}</p>
        </div>
    </div>
    <span style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 9999px; background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.22); font-size: 11px; font-weight: 700; color: #e0f2fe; flex-shrink: 0;">
        <span style="width: 7px; height: 7px; border-radius: 9999px; background: {{ (isset($usageSummary['is_online']) ? (bool) $usageSummary['is_online'] : strtolower((string) ($customer->online_status ?? '')) === 'online') ? '#4ade80' : '#94a3b8' }};"></span>
        <span>{{ (isset($usageSummary['is_online']) ? (bool) $usageSummary['is_online'] : strtolower((string) ($customer->online_status ?? '')) === 'online') ? __('অনলাইন') : __('অফলাইন') }}</span>
    </span>
</div>
@endsection

@section('content')
@php
    $isOnline = isset($usageSummary['is_online'])
        ? (bool) $usageSummary['is_online']
        : strtolower((string) ($customer->online_status ?? '')) === 'online';
    $effectiveStatus = strtolower((string) ($customer->effective_status ?? 'active'));
    $isActiveStatus = $effectiveStatus === 'active';
    $statusLabel = match ($effectiveStatus) {
        'active' => __('সক্রিয়'),
        'suspended' => __('স্থগিত'),
        'expired' => __('মেয়াদোত্তীর্ণ'),
        'disabled' => __('নিষ্ক্রিয়'),
        default => ucfirst($effectiveStatus),
    };

    $downloadMbps = (int) ($customer->package?->download_speed ?? 0);
    $quotaGb = (float) ($customer->package?->data_limit_gb ?? 0);
    $quotaLabel = $quotaGb > 0 ? (number_format($quotaGb, 0) . ' GB') : __('আনলিমিটেড');
    $pkgSubline = $downloadMbps > 0
        ? ($downloadMbps . ' Mbps · ' . $quotaLabel)
        : (!empty($customer->bandwidth) ? ($customer->bandwidth . ' · ' . $quotaLabel) : $quotaLabel);

    $monthStart = now()->startOfMonth()->translatedFormat('d M');
    $monthEnd = now()->endOfMonth()->translatedFormat('d M');
    $usedBytes = (int) ($usageSummary['used_bytes'] ?? 0);
    $usedGb = isset($usageSummary['used_gb'])
        ? (float) $usageSummary['used_gb']
        : round((float) (($customer->used_mb ?? 0) / 1024), 2);
    $downloadGb = isset($usageSummary['download_gb']) ? (float) $usageSummary['download_gb'] : $usedGb;
    $uploadGb = isset($usageSummary['upload_gb']) ? (float) $usageSummary['upload_gb'] : 0.0;

    $formatData = static function (float $gb): string {
        if ($gb > 0 && $gb < 1) {
            return number_format($gb * 1024, 1) . ' MB';
        }
        return number_format($gb, 2) . ' GB';
    };

    $usedPct = $quotaGb > 0
        ? min(100, max(0, (int) round(($usedGb / $quotaGb) * 100)))
        : ($usedGb > 0 ? (int) ($usageSummary['download_pct'] ?? 0) : 0);
    $remainingGb = $quotaGb > 0 ? max(0, round($quotaGb - $usedGb, 2)) : null;

    $ringCircumference = 2 * pi() * 34;
    $ringOffset = $ringCircumference - (($usedPct / 100) * $ringCircumference);

    $dueAmount = (float) ($customer->due_amount ?? 0);
    $invoiceDueAmount = (float) ($nextInvoice?->due_amount ?? 0);
    $effectiveDue = $dueAmount > 0 ? $dueAmount : $invoiceDueAmount;
    $hasDue = $effectiveDue > 0 || $nextInvoice !== null;

    $dueDateObj = $nextInvoice?->due_date;
    $dateLabel = $dueDateObj ? __('পরিশোধের শেষ তারিখ') : __('মেয়াদ শেষের তারিখ');
    $dateValue = $dueDateObj
        ? $dueDateObj->format('d M, Y')
        : ($customer->expiry_date?->format('d M, Y') ?? __('নির্ধারিত নয়'));
@endphp

<section class="cpd-wrap" aria-labelledby="dashboard-title">
    {{-- 1. Full-Width Billing Status & Single-Row Connection/Usage Bar --}}
    <div class="cpd-card">
        @if($hasDue)
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px;">
                <div style="min-width: 0;">
                    <p style="margin: 0; font-size: 11.5px; font-weight: 700; color: #64748b;">{{ __('বকেয়া বিল') }}</p>
                    <p style="margin: 2px 0 0 0; font-size: 24px; font-weight: 800; font-family: 'Inter', monospace; color: #be123c; line-height: 1.15;">@currency($effectiveDue)</p>
                </div>
                <span style="display: inline-flex; align-items: center; gap: 5px; padding: 5px 11px; border-radius: 9999px; background: #ffe4e6; color: #be123c; font-size: 11.5px; font-weight: 800; white-space: nowrap;">
                    <i class="fas fa-circle-exclamation"></i>
                    <span>{{ __('অপরিশোধিত') }}</span>
                </span>
            </div>
            <p style="margin: 0 0 12px 0; font-size: 12px; color: #475569; line-height: 1.35;">{{ __('সংযোগ সচল রাখতে বকেয়া বিল পরিশোধ করুন।') }}</p>
            <a href="{{ route('customer.portal.invoices') }}" class="cpd-btn-primary">
                <span>{{ __('বিল পরিশোধ করুন') }}</span>
                <span aria-hidden="true">→</span>
            </a>
        @else
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 8px;">
                <div style="min-width: 0;">
                    <p style="margin: 0; font-size: 11.5px; font-weight: 700; color: #64748b;">{{ __('এই মাসের বিল') }}</p>
                    <p style="margin: 2px 0 0 0; font-size: 21px; font-weight: 800; color: #15803d; line-height: 1.25; display: flex; align-items: center; gap: 6px;">
                        <i class="fas fa-circle-check" style="font-size: 18px;"></i>
                        <span>{{ __('পরিশোধিত') }}</span>
                    </p>
                </div>
                <div style="text-align: right; flex-shrink: 0;">
                    <p style="margin: 0; font-size: 10.5px; color: #64748b; font-weight: 600;">{{ __('মাসিক বিল') }}</p>
                    <p style="margin: 1px 0 0 0; font-size: 15px; font-weight: 800; font-family: 'Inter', monospace; color: #0b2c52;">@currency($customer->monthly_bill ?? 0)</p>
                </div>
            </div>
            <p style="margin: 0 0 12px 0; font-size: 11.5px; color: #475569;">
                {{ __('মেয়াদ শেষের তারিখ') }}: <strong style="color: #0f172a;">{{ $customer->expiry_date?->format('d M, Y') ?? __('নির্ধারিত নয়') }}</strong>
            </p>
            <a href="{{ route('customer.portal.invoices') }}" class="cpd-btn-primary" style="background: linear-gradient(135deg, #059669 0%, #047857 100%); box-shadow: 0 6px 14px -5px rgba(5, 150, 105, 0.5);">
                <span>{{ __('অ্যাডভান্স পেমেন্ট করুন') }}</span>
                <span aria-hidden="true">→</span>
            </a>
        @endif

        <div class="cpd-top-status-row">
            <div style="display: inline-flex; align-items: center; gap: 7px; min-width: 0; white-space: nowrap;">
                <span style="width: 28px; height: 28px; border-radius: 8px; background: {{ $isActiveStatus ? '#dcfce7' : '#ffe4e6' }}; color: {{ $isActiveStatus ? '#15803d' : '#be123c' }}; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 12px;">
                    <i class="fas fa-wifi"></i>
                </span>
                <span style="font-size: 12px; font-weight: 800; color: #0f172a;">
                    {{ __('সংযোগ:') }}
                    <span style="color: {{ $isActiveStatus ? '#15803d' : '#be123c' }};">{{ $statusLabel }}</span>
                </span>
            </div>
            <div style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 9999px; background: #f0f9ff; border: 1px solid #bae6fd; white-space: nowrap; flex-shrink: 0;">
                <span style="font-size: 11px; font-weight: 600; color: #475569;">{{ __('মাসিক ব্যবহার:') }}</span>
                <span style="font-size: 12px; font-weight: 800; font-family: 'Inter', monospace; color: #0369a1;">{{ $formatData($usedGb) }}</span>
            </div>
        </div>
    </div>

    {{-- 2. Unified Quick Links Card (bKash/Fintech Mobile App Style) --}}
    <div class="cpd-quick-card">
        <div class="cpd-quick-head">
            <h3 class="cpd-quick-title">
                <i class="fas fa-grip" style="color: #0284c7;"></i>
                <span>{{ __('কুইক লিংক') }}</span>
            </h3>
            <span class="cpd-quick-count">{{ __('১৪টি সেবা') }}</span>
        </div>
        <div class="cpd-quick-grid">
            <a href="{{ route('customer.portal.invoices') }}" class="cpd-quick-item">
                <span class="cpd-quick-icon" style="background: #e0f2fe; color: #0284c7;"><i class="fas fa-file-invoice-dollar"></i></span>
                <span class="cpd-quick-label">{{ __('বিল পেমেন্ট') }}</span>
            </a>
            <a href="{{ route('customer.portal.package') }}" class="cpd-quick-item">
                <span class="cpd-quick-icon" style="background: #dcfce7; color: #16a34a;"><i class="fas fa-gauge-high"></i></span>
                <span class="cpd-quick-label">{{ __('ইন্টারনেট') }}</span>
            </a>
            <a href="{{ route('customer.portal.package.change') }}" class="cpd-quick-item">
                <span class="cpd-quick-icon" style="background: #cffafe; color: #0891b2;"><i class="fas fa-arrow-up-right-dots"></i></span>
                <span class="cpd-quick-label">{{ __('প্যাকেজ বদল') }}</span>
            </a>
            <a href="{{ route('customer.portal.payments') }}" class="cpd-quick-item">
                <span class="cpd-quick-icon" style="background: #ede9fe; color: #7c3aed;"><i class="fas fa-receipt"></i></span>
                <span class="cpd-quick-label">{{ __('পেমেন্ট') }}</span>
            </a>
            <a href="{{ route('customer.portal.tickets') }}" class="cpd-quick-item">
                <span class="cpd-quick-icon" style="background: #fef3c7; color: #d97706;"><i class="fas fa-headset"></i></span>
                <span class="cpd-quick-label">{{ __('সাপোর্ট') }}</span>
            </a>
            <a href="{{ route('customer.portal.live-chat') }}" class="cpd-quick-item">
                <span class="cpd-quick-icon" style="background: #d1fae5; color: #059669;"><i class="fas fa-comments"></i></span>
                <span class="cpd-quick-label">{{ __('লাইভ চ্যাট') }}</span>
            </a>
            <a href="{{ route('customer.portal.offers') }}" class="cpd-quick-item">
                <span class="cpd-quick-icon" style="background: #ffedd5; color: #ea580c;"><i class="fas fa-gift"></i></span>
                <span class="cpd-quick-label">{{ __('অফারসমূহ') }}</span>
            </a>
            <a href="{{ route('customer.portal.faq') }}" class="cpd-quick-item">
                <span class="cpd-quick-icon" style="background: #e0f2fe; color: #0369a1;"><i class="fas fa-circle-question"></i></span>
                <span class="cpd-quick-label">{{ __('প্রশ্নোত্তর') }}</span>
            </a>
            <a href="{{ route('customer.portal.notifications') }}" class="cpd-quick-item">
                <span class="cpd-quick-icon" style="background: #dbeafe; color: #2563eb;"><i class="fas fa-bell"></i></span>
                <span class="cpd-quick-label">{{ __('নোটিফিকেশন') }}</span>
            </a>
            <a href="{{ route('customer.portal.messages') }}" class="cpd-quick-item">
                <span class="cpd-quick-icon" style="background: #ccfbf1; color: #0d9488;"><i class="fas fa-comment-dots"></i></span>
                <span class="cpd-quick-label">{{ __('মেসেজ') }}</span>
            </a>
            <a href="{{ route('customer.portal.router-login') }}" class="cpd-quick-item">
                <span class="cpd-quick-icon" style="background: #e0e7ff; color: #4f46e5;"><i class="fas fa-wifi"></i></span>
                <span class="cpd-quick-label">{{ __('রাউটার') }}</span>
            </a>
            <a href="{{ route('customer.portal.profile') }}" class="cpd-quick-item">
                <span class="cpd-quick-icon" style="background: #f1f5f9; color: #334155;"><i class="fas fa-user"></i></span>
                <span class="cpd-quick-label">{{ __('প্রোফাইল') }}</span>
            </a>
            <a href="{{ route('customer.portal.password.edit') }}" class="cpd-quick-item">
                <span class="cpd-quick-icon" style="background: #fee2e2; color: #dc2626;"><i class="fas fa-key"></i></span>
                <span class="cpd-quick-label">{{ __('পাসওয়ার্ড') }}</span>
            </a>
            <a href="{{ route('customer.portal.about') }}" class="cpd-quick-item">
                <span class="cpd-quick-icon" style="background: #f1f5f9; color: #0b2c52;"><i class="fas fa-circle-info"></i></span>
                <span class="cpd-quick-label">{{ __('আমাদের তথ্য') }}</span>
            </a>
        </div>
    </div>

    {{-- 3. Monthly Internet Usage Card (100% Real Data, Zero Fake Ring Fallback) --}}
    <div id="dashboard-usage" class="cpd-card">
        <div class="cpd-usage-head">
            <p style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                <i class="fas fa-chart-simple" style="color: #0284c7;"></i>
                <span>{{ __('মাসিক ইন্টারনেট ব্যবহার') }}</span>
            </p>
            <span style="border-radius: 9999px; background: #f0f9ff; border: 1px solid #bae6fd; padding: 2px 9px; font-size: 10.5px; font-weight: 700; color: #0369a1; white-space: nowrap;">
                {{ $monthStart }} – {{ $monthEnd }}
            </span>
        </div>

        <div class="cpd-usage-grid">
            <div style="position: relative; width: 82px; height: 82px; display: flex; align-items: center; justify-content: center;">
                <svg viewBox="0 0 84 84" style="width: 100%; height: 100%; transform: rotate(-90deg);" aria-hidden="true">
                    <circle cx="42" cy="42" r="34" fill="none" stroke="#e2e8f0" stroke-width="8" />
                    <circle cx="42" cy="42" r="34" fill="none" stroke="#0284c7" stroke-width="8"
                            stroke-linecap="round"
                            stroke-dasharray="{{ number_format($ringCircumference, 2, '.', '') }}"
                            stroke-dashoffset="{{ number_format($ringOffset, 2, '.', '') }}" />
                </svg>
                <div style="position: absolute; text-align: center;">
                    <p style="margin: 0; font-size: 15px; font-weight: 800; font-family: monospace; color: #0f172a; line-height: 1;">{{ $usedPct }}%</p>
                    <p style="margin: 2px 0 0 0; font-size: 9.5px; font-weight: 600; color: #64748b;">{{ $quotaGb > 0 ? __('ব্যবহৃত') : __('ডাউনলোড') }}</p>
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 9px; min-width: 0;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="width: 10px; height: 10px; border-radius: 9999px; background: #0284c7; flex-shrink: 0;"></span>
                    <div>
                        <p style="margin: 0; font-size: 10.5px; color: #64748b; line-height: 1.1;">{{ $quotaGb > 0 ? __('ব্যবহৃত ডেটা') : __('ডাউনলোড') }}</p>
                        <p style="margin: 2px 0 0 0; font-size: 13px; font-weight: 800; font-family: monospace; color: #0f172a;">{{ $formatData($quotaGb > 0 ? $usedGb : $downloadGb) }}</p>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="width: 10px; height: 10px; border-radius: 9999px; background: #94a3b8; flex-shrink: 0;"></span>
                    <div>
                        <p style="margin: 0; font-size: 10.5px; color: #64748b; line-height: 1.1;">{{ $quotaGb > 0 ? __('বাকি ডেটা') : __('আপলোড') }}</p>
                        <p style="margin: 2px 0 0 0; font-size: 13px; font-weight: 800; font-family: monospace; color: #0f172a;">{{ $quotaGb > 0 ? $formatData((float) $remainingGb) : $formatData($uploadGb) }}</p>
                    </div>
                </div>
            </div>

            <div class="cpd-usage-total">
                <p style="margin: 0; font-size: 10.5px; color: #64748b; font-weight: 600;">{{ $quotaGb > 0 ? __('মোট কোটা') : __('মোট ব্যবহৃত') }}</p>
                <p style="margin: 2px 0 0 0; font-size: 16px; font-weight: 800; font-family: monospace; color: #0b2c52;">{{ $quotaGb > 0 ? number_format($quotaGb, 0) . ' GB' : $formatData($usedGb) }}</p>
                @if($quotaGb > 0)
                    <p style="margin: 2px 0 0 0; font-size: 10px; color: #64748b;">{{ __('ব্যবহৃত') }}: {{ $formatData($usedGb) }}</p>
                @endif
            </div>
        </div>
    </div>

    {{-- 4. Current Package & Due Bill --}}
    <div class="cpd-pkg-grid">
        <div class="cpd-pkg-card">
            <div>
                <p style="margin: 0; font-size: 11px; color: #bae6fd; font-weight: 600; display: flex; align-items: center; gap: 6px;">
                    <i class="fas fa-box"></i>
                    <span>{{ __('বর্তমান প্যাকেজ') }}</span>
                </p>
                <h3 style="margin: 6px 0 2px 0; font-size: 16px; font-weight: 800; line-height: 1.25; color: #ffffff;">{{ $customer->package_display_name ?: __('নির্ধারিত নয়') }}</h3>
                <p style="margin: 0; font-size: 11.5px; color: #cbd5e1;">{{ $pkgSubline }}</p>
            </div>
            <a href="{{ route('customer.portal.package') }}" class="cpd-btn-outline">
                <span>{{ __('বিস্তারিত দেখুন') }}</span>
                <span aria-hidden="true">→</span>
            </a>
        </div>

        <div class="cpd-due-card">
            <div>
                <p style="margin: 0; font-size: 11px; color: #475569; font-weight: 700; display: flex; align-items: center; gap: 6px;">
                    <i class="fas fa-file-invoice" style="color: #0284c7;"></i>
                    <span>{{ __('বকেয়া বিল') }}</span>
                </p>
                <p style="margin: 5px 0 4px 0; font-size: 20px; font-weight: 800; font-family: monospace; color: {{ (float) ($customer->due_amount ?? 0) > 0 ? '#be123c' : '#15803d' }}; line-height: 1.15;">@currency($customer->due_amount ?? 0)</p>
                <p style="margin: 0; font-size: 10.5px; color: #64748b; line-height: 1.3;">
                    {{ $dateLabel }}: <strong style="color: #1e293b;">{{ $dateValue }}</strong>
                </p>
            </div>
            <a href="{{ route('customer.portal.invoices') }}" class="cpd-btn-primary">
                <span>{{ __('এখনই পরিশোধ করুন') }}</span>
                <span aria-hidden="true">→</span>
            </a>
        </div>
    </div>

    {{-- 5. Recent Payments (Real DB Query) --}}
    <div class="cpd-card">
        <div class="cpd-list-head">
            <h3 style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                <i class="fas fa-receipt" style="color: #0284c7;"></i>
                <span>{{ __('সাম্প্রতিক পেমেন্ট') }}</span>
            </h3>
            <a href="{{ route('customer.portal.payments') }}" style="font-size: 11.5px; font-weight: 700; color: #0369a1; text-decoration: none;">{{ __('সব দেখুন') }} →</a>
        </div>
        @if(isset($recentPayments) && $recentPayments->isNotEmpty())
            <div>
                @foreach($recentPayments as $payment)
                    <a href="{{ route('customer.portal.payment', ['payment' => $payment->id]) }}" class="cpd-list-row">
                        <div style="min-width: 0;">
                            <p style="margin: 0; font-size: 12.5px; font-weight: 700; color: #0f172a;">
                                {{ strtoupper((string) ($payment->method ?: $payment->payment_method ?: 'Payment')) }}
                            </p>
                            <p style="margin: 1px 0 0 0; font-size: 11px; color: #64748b;">
                                {{ $payment->paid_at ? \Carbon\Carbon::parse($payment->paid_at)->format('d M, Y h:i A') : $payment->created_at?->format('d M, Y') }}
                            </p>
                        </div>
                        <span style="font-size: 13px; font-weight: 800; font-family: monospace; color: #15803d; white-space: nowrap;">
                            @currency($payment->amount ?? 0)
                        </span>
                    </a>
                @endforeach
            </div>
        @else
            <p class="cpd-empty">{{ __('এখনো কোনো পেমেন্ট রেকর্ড পাওয়া যায়নি।') }}</p>
        @endif
    </div>

    {{-- 6. Recent Support Tickets (Real DB Query) --}}
    <div class="cpd-card">
        <div class="cpd-list-head">
            <h3 style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                <i class="fas fa-headset" style="color: #0284c7;"></i>
                <span>{{ __('সাম্প্রতিক সাপোর্ট টিকিট') }}</span>
            </h3>
            <a href="{{ route('customer.portal.tickets') }}" style="font-size: 11.5px; font-weight: 700; color: #0369a1; text-decoration: none;">{{ __('সব দেখুন') }} →</a>
        </div>
        @if(isset($recentTickets) && $recentTickets->isNotEmpty())
            <div>
                @foreach($recentTickets as $ticket)
                    @php
                        $tkStatus = strtolower((string) ($ticket->status ?? 'open'));
                        $tkBadgeBg = in_array($tkStatus, ['resolved', 'closed'], true) ? '#dcfce7' : ($tkStatus === 'pending' ? '#fef3c7' : '#e0f2fe');
                        $tkBadgeColor = in_array($tkStatus, ['resolved', 'closed'], true) ? '#15803d' : ($tkStatus === 'pending' ? '#b45309' : '#0369a1');
                    @endphp
                    <a href="{{ route('customer.portal.ticket', ['ticket' => $ticket->id]) }}" class="cpd-list-row">
                        <div style="min-width: 0;">
                            <p style="margin: 0; font-size: 12.5px; font-weight: 700; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 220px;">
                                {{ $ticket->subject ?? __('সাপোর্ট টিকিট') }}
                            </p>
                            <p style="margin: 1px 0 0 0; font-size: 11px; color: #64748b;">
                                {{ $ticket->updated_at?->format('d M, Y h:i A') }}
                            </p>
                        </div>
                        <span class="cpd-badge" style="background: {{ $tkBadgeBg }}; color: {{ $tkBadgeColor }};">
                            {{ ucfirst($tkStatus) }}
                        </span>
                    </a>
                @endforeach
            </div>
        @else
            <p class="cpd-empty">{{ __('কোনো সাপোর্ট টিকিট নেই। প্রয়োজনে "সাপোর্ট" থেকে টিকিট করুন।') }}</p>
        @endif
    </div>
</section>
@endsection
