@extends('customer-portal.layouts.app')

@section('title', __('আমার অ্যাকাউন্ট'))

@push('styles')
<style>
    .cpa-wrap {
        display: flex;
        flex-direction: column;
        gap: 12px;
        user-select: none;
    }
    .cpa-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 26px -14px rgba(15, 23, 42, 0.16), 0 2px 6px -2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .cpa-summary {
        padding: 15px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .cpa-avatar {
        width: 56px;
        height: 56px;
        border-radius: 9999px;
        border: 2px solid #0284c7;
        background: #e0f2fe;
        color: #0b2c52;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
        font-weight: 800;
        overflow: hidden;
        flex-shrink: 0;
    }
    .cpa-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .cpa-edit-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 34px;
        padding: 0 13px;
        border-radius: 9999px;
        border: 1px solid #bae6fd;
        background: #f0f9ff;
        color: #0369a1;
        font-size: 12px;
        font-weight: 800;
        font-family: inherit;
        cursor: pointer;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .cpa-edit-btn:active,
    .cpa-logout-btn:active,
    .cpa-menu-row:active {
        transform: scale(0.97);
    }
    .cpa-card-head {
        padding: 11px 15px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
    }
    .cpa-head-icon {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        background: #e0f2fe;
        color: #0284c7;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        flex-shrink: 0;
    }
    .cpa-dl {
        margin: 0;
        padding: 0 15px;
    }
    .cpa-dl-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 0;
        border-bottom: 1px dashed #e2e8f0;
        font-size: 12.5px;
    }
    .cpa-dl-row:last-child {
        border-bottom: 0;
    }
    .cpa-dt {
        color: #64748b;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .cpa-dt i {
        width: 14px;
        text-align: center;
        color: #0284c7;
        font-size: 11.5px;
    }
    .cpa-dd {
        margin: 0;
        font-weight: 700;
        color: #0f172a;
        text-align: right;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .cpa-menu-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 15px;
        text-decoration: none;
        color: inherit;
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.12s ease;
    }
    .cpa-menu-row:last-child {
        border-bottom: 0;
    }
    .cpa-menu-row:hover {
        background: #f8fafc;
    }
    .cpa-lang-pills {
        display: inline-flex;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 9999px;
        padding: 2px;
        gap: 2px;
        flex-shrink: 0;
    }
    .cpa-lang-pill {
        padding: 4px 10px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 800;
        text-decoration: none;
        color: #475569;
        white-space: nowrap;
    }
    .cpa-lang-pill.active {
        background: #0284c7;
        color: #ffffff;
    }
    .cpa-logout-btn {
        width: 100%;
        height: 44px;
        border-radius: 12px;
        border: 1px solid #fecdd3;
        background: #fff1f2;
        color: #be123c;
        font-size: 13.5px;
        font-weight: 800;
        font-family: inherit;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
    }
    /* Modal */
    .cpa-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 70;
        background: rgba(7, 25, 47, 0.54);
        backdrop-filter: blur(2px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .cpa-modal-backdrop.open {
        display: flex;
    }
    .cpa-modal {
        width: 100%;
        max-width: 440px;
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 24px 50px -12px rgba(7, 25, 47, 0.35);
        overflow: hidden;
    }
    .cpa-modal-head {
        padding: 13px 16px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .cpa-field {
        margin-bottom: 12px;
    }
    .cpa-label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 4px;
    }
    .cpa-input {
        width: 100%;
        height: 42px;
        padding: 0 12px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #0f172a;
        font-size: 14px;
        font-family: inherit;
        outline: none;
    }
    .cpa-input:focus {
        background: #ffffff;
        border-color: #0284c7;
        box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.14);
    }
    .cpa-error {
        margin: 4px 0 0 0;
        font-size: 11.5px;
        font-weight: 600;
        color: #e11d48;
    }
    .hidden {
        display: none !important;
    }
    @media (max-width: 640px) {
        .cpa-input {
            font-size: 16px;
        }
    }
</style>
@endpush

@section('hero')
<div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 10px;">
    <div style="min-width: 0;">
        <h2 id="profile-title" style="margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; line-height: 1.25;">{{ __('আমার অ্যাকাউন্ট') }}</h2>
        <p style="margin: 2px 0 0 0; font-size: 11.5px; color: #bae6fd; line-height: 1.35;">{{ __('প্রোফাইল তথ্য, ভাষা ও নিরাপত্তা সেটিংস') }}</p>
    </div>
    <div style="width: 48px; height: 48px; border-radius: 14px; background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.26); display: flex; align-items: center; justify-content: center; color: #bae6fd; flex-shrink: 0;">
        <i class="fas fa-circle-user" style="font-size: 22px;"></i>
    </div>
</div>
@endsection

@section('content')
@php
    $effectiveStatus = strtolower((string) ($customer->effective_status ?? 'active'));
    $isActiveStatus = $effectiveStatus === 'active';
    $statusLabel = match ($effectiveStatus) {
        'active' => __('সক্রিয়'),
        'suspended' => __('স্থগিত'),
        'expired' => __('মেয়াদোত্তীর্ণ'),
        'disabled' => __('নিষ্ক্রিয়'),
        default => ucfirst($effectiveStatus),
    };
    $avatarInitial = mb_strtoupper(mb_substr(trim((string) ($customer->name ?: 'C')), 0, 1, 'UTF-8'), 'UTF-8');
    $zoneName = $customer->zone?->name
        ?? (is_string($customer->getRawOriginal('zone')) && $customer->getRawOriginal('zone') !== '' ? $customer->getRawOriginal('zone') : '—');
    $subAreaName = $customer->thana ?: ($customer->sub_zone ?: '—');
    $bandwidthDisplay = ($customer->package && ($customer->package->download_speed || $customer->package->upload_speed))
        ? ($customer->package->download_speed . '/' . $customer->package->upload_speed . ' Mbps')
        : ($customer->bandwidth ?: '—');
    $monthlyFee = $customer->monthly_bill ?? ($customer->package?->price ?? 0);
    $graceDays = (int) ($customer->grace_period_days ?? 0);
    $graceLabel = $graceDays . ' ' . __('দিন');
    $hasProfileErrors = $errors->hasAny(['name', 'email', 'phone', 'avatar']);
@endphp

<section class="cpa-wrap" aria-labelledby="profile-title">
    {{-- 1. Profile Summary Card --}}
    <div class="cpa-card">
        <div class="cpa-summary">
            <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                <div class="cpa-avatar">
                    @if($customer->avatar_url)
                        <img src="{{ $customer->avatar_url }}" alt="{{ $customer->name }}">
                    @else
                        {{ $avatarInitial }}
                    @endif
                </div>
                <div style="min-width: 0;">
                    <h3 style="margin: 0; font-size: 16px; font-weight: 800; color: #0f172a; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $customer->name }}</h3>
                    <p style="margin: 1px 0 0 0; font-size: 11.5px; color: #64748b; font-family: 'Inter', monospace;">ID: {{ $customer->customer_id }}</p>
                    <span style="margin-top: 5px; display: inline-flex; align-items: center; gap: 5px; padding: 2px 9px; border-radius: 9999px; font-size: 10.5px; font-weight: 800; background: {{ $isActiveStatus ? '#dcfce7' : '#ffe4e6' }}; color: {{ $isActiveStatus ? '#15803d' : '#be123c' }};">
                        <span style="width: 6px; height: 6px; border-radius: 9999px; background: {{ $isActiveStatus ? '#16a34a' : '#e11d48' }};"></span>
                        <span>{{ $statusLabel }}</span>
                    </span>
                </div>
            </div>

            <button type="button" id="open-profile-edit-modal" class="cpa-edit-btn">
                <i class="fas fa-pen" style="font-size: 10px;"></i>
                <span>{{ __('এডিট') }}</span>
            </button>
        </div>
    </div>

    {{-- 2. Account Details Card --}}
    <div class="cpa-card">
        <div class="cpa-card-head">
            <span class="cpa-head-icon"><i class="fas fa-id-card"></i></span>
            <span>{{ __('অ্যাকাউন্টের বিস্তারিত') }}</span>
        </div>
        <dl class="cpa-dl">
            <div class="cpa-dl-row">
                <dt class="cpa-dt"><i class="fas fa-user-shield"></i><span>{{ __('অভিভাবক') }}</span></dt>
                <dd class="cpa-dd">{{ $customer->father_name ?: '—' }}</dd>
            </div>
            <div class="cpa-dl-row">
                <dt class="cpa-dt"><i class="fas fa-mobile-screen"></i><span>{{ __('মোবাইল নম্বর') }}</span></dt>
                <dd class="cpa-dd" style="font-family: 'Inter', monospace;">
                    @if($customer->phone)
                        <a href="tel:{{ $customer->phone }}" style="color: #0369a1; text-decoration: none;">{{ $customer->phone }}</a>
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div class="cpa-dl-row">
                <dt class="cpa-dt"><i class="fas fa-id-badge"></i><span>{{ __('পোর্টাল লগইন') }}</span></dt>
                <dd class="cpa-dd" style="font-family: 'Inter', monospace; color: #0b2c52;">{{ $customer->email ?: $customer->customer_id }}</dd>
            </div>
            <div class="cpa-dl-row">
                <dt class="cpa-dt"><i class="fas fa-store"></i><span>{{ __('রিসেলার / শাখা') }}</span></dt>
                <dd class="cpa-dd">{{ $customer->reseller?->name ?? __('ডাইরেক্ট ISP') }}</dd>
            </div>
            <div class="cpa-dl-row">
                <dt class="cpa-dt"><i class="fas fa-map-location-dot"></i><span>{{ __('এরিয়া / জোন') }}</span></dt>
                <dd class="cpa-dd">{{ $zoneName }}</dd>
            </div>
            <div class="cpa-dl-row">
                <dt class="cpa-dt"><i class="fas fa-map-signs"></i><span>{{ __('সাব-এরিয়া') }}</span></dt>
                <dd class="cpa-dd">{{ $subAreaName }}</dd>
            </div>
            <div class="cpa-dl-row">
                <dt class="cpa-dt"><i class="fas fa-gauge-high"></i><span>{{ __('ব্যান্ডউইথ') }}</span></dt>
                <dd class="cpa-dd" style="font-family: 'Inter', monospace;">{{ $bandwidthDisplay }}</dd>
            </div>
            <div class="cpa-dl-row">
                <dt class="cpa-dt"><i class="fas fa-money-bill-wave"></i><span>{{ __('মাসিক বিল') }}</span></dt>
                <dd class="cpa-dd" style="font-family: 'Inter', monospace; color: #15803d;">@currency($monthlyFee)</dd>
            </div>
            <div class="cpa-dl-row">
                <dt class="cpa-dt"><i class="fas fa-credit-card"></i><span>{{ __('বিলিং ধরন') }}</span></dt>
                <dd class="cpa-dd" style="text-transform: capitalize;">{{ $customer->billing_type ?: 'prepaid' }}</dd>
            </div>
            <div class="cpa-dl-row">
                <dt class="cpa-dt"><i class="fas fa-calendar-xmark"></i><span>{{ __('মেয়াদ শেষের তারিখ') }}</span></dt>
                <dd class="cpa-dd" style="font-family: 'Inter', monospace;">{{ $customer->expiry_date?->format('d M, Y') ?? '—' }}</dd>
            </div>
            <div class="cpa-dl-row">
                <dt class="cpa-dt"><i class="fas fa-hourglass-half"></i><span>{{ __('গ্রেস পিরিয়ড') }}</span></dt>
                <dd class="cpa-dd">{{ $graceLabel }}</dd>
            </div>
            <div class="cpa-dl-row">
                <dt class="cpa-dt"><i class="fas fa-shield-halved"></i><span>{{ __('অটো-কাট') }}</span></dt>
                <dd class="cpa-dd">
                    <span style="padding: 2px 8px; border-radius: 6px; font-size: 10px; font-weight: 800; background: {{ $customer->auto_cut_enabled ? '#dcfce7' : '#ffe4e6' }}; color: {{ $customer->auto_cut_enabled ? '#15803d' : '#be123c' }};">
                        {{ $customer->auto_cut_enabled ? __('চালু') : __('বন্ধ') }}
                    </span>
                </dd>
            </div>
        </dl>
    </div>

    {{-- 3. Language & Security Card --}}
    <div class="cpa-card">
        <div class="cpa-menu-row">
            <div style="display: flex; align-items: center; gap: 11px; min-width: 0;">
                <span style="width: 34px; height: 34px; border-radius: 10px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i class="fas fa-language"></i>
                </span>
                <div style="min-width: 0;">
                    <p style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a;">{{ __('ভাষা') }}</p>
                    <p style="margin: 0; font-size: 11px; color: #64748b;">বাংলা / English</p>
                </div>
            </div>
            <div class="cpa-lang-pills">
                <a href="{{ route('locale.switch', ['lang' => 'bn']) }}" class="cpa-lang-pill {{ app()->getLocale() === 'bn' ? 'active' : '' }}">বাংলা</a>
                <a href="{{ route('locale.switch', ['lang' => 'en']) }}" class="cpa-lang-pill {{ app()->getLocale() !== 'bn' ? 'active' : '' }}">EN</a>
            </div>
        </div>

        <a href="{{ route('customer.portal.password.edit') }}" class="cpa-menu-row">
            <div style="display: flex; align-items: center; gap: 11px; min-width: 0;">
                <span style="width: 34px; height: 34px; border-radius: 10px; background: #fef3c7; color: #b45309; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i class="fas fa-key"></i>
                </span>
                <div style="min-width: 0;">
                    <p style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a;">{{ __('পাসওয়ার্ড পরিবর্তন') }}</p>
                    <p style="margin: 0; font-size: 11px; color: #64748b;">{{ __('আপনার পোর্টাল পাসওয়ার্ড আপডেট করুন') }}</p>
                </div>
            </div>
            <i class="fas fa-chevron-right" style="font-size: 12px; color: #94a3b8; flex-shrink: 0;"></i>
        </a>
    </div>

    {{-- 4. Logout Button --}}
    <form method="POST" action="{{ route('customer.portal.logout') }}" style="margin: 0;">
        @csrf
        <button type="submit" class="cpa-logout-btn">
            <i class="fas fa-arrow-right-from-bracket"></i>
            <span>{{ __('লগআউট') }}</span>
        </button>
    </form>
</section>

{{-- Edit Profile Modal --}}
<div id="profile-edit-modal" role="dialog" aria-modal="true" aria-labelledby="profile-edit-modal-title" class="cpa-modal-backdrop {{ $hasProfileErrors ? 'open' : '' }}">
    <div class="cpa-modal">
        <div class="cpa-modal-head">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span class="cpa-head-icon"><i class="fas fa-user-pen"></i></span>
                <h3 id="profile-edit-modal-title" style="margin: 0; font-size: 14.5px; font-weight: 800; color: #0f172a;">{{ __('প্রোফাইল এডিট করুন') }}</h3>
            </div>
            <button type="button" id="close-profile-edit-modal" aria-label="{{ __('বন্ধ করুন') }}" style="width: 30px; height: 30px; border: 0; border-radius: 8px; background: #e2e8f0; color: #334155; cursor: pointer;">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('customer.portal.profile.update') }}" enctype="multipart/form-data" novalidate style="padding: 16px;">
            @csrf

            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 14px;">
                <div class="cpa-avatar" style="width: 58px; height: 58px;">
                    <img id="avatar-preview-img" src="{{ $customer->avatar_url ?: '' }}" alt="{{ $customer->name }}" class="{{ $customer->avatar_url ? '' : 'hidden' }}">
                    <span id="avatar-preview-initial" class="{{ $customer->avatar_url ? 'hidden' : '' }}">{{ $avatarInitial }}</span>
                </div>
                <div style="min-width: 0; flex: 1;">
                    <label for="profile-avatar-input" class="cpa-edit-btn" style="display: inline-flex;">
                        <i class="fas fa-camera" style="font-size: 11px;"></i>
                        <span>{{ __('ছবি পরিবর্তন') }}</span>
                    </label>
                    <input id="profile-avatar-input" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="hidden">
                    <p style="margin: 4px 0 0 0; font-size: 10.5px; color: #64748b;">{{ __('JPG, PNG বা WEBP (সর্বোচ্চ 2MB)') }}</p>
                    @error('avatar')<p class="cpa-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="cpa-field">
                <label for="profile-name-input" class="cpa-label">{{ __('নাম') }}<span style="color: #e11d48; margin-left: 2px;">*</span></label>
                <input id="profile-name-input" name="name" type="text" maxlength="120" value="{{ old('name', $customer->name) }}" class="cpa-input" @error('name') style="border-color: #e11d48; background: #fff1f2;" @enderror>
                @error('name')<p class="cpa-error">{{ $message }}</p>@enderror
            </div>

            <div class="cpa-field">
                <label for="profile-phone-input" class="cpa-label">{{ __('মোবাইল নম্বর') }}<span style="color: #e11d48; margin-left: 2px;">*</span></label>
                <input id="profile-phone-input" name="phone" type="text" maxlength="30" value="{{ old('phone', $customer->phone) }}" class="cpa-input" style="font-family: 'Inter', monospace;" @error('phone') style="border-color: #e11d48; background: #fff1f2; font-family: 'Inter', monospace;" @enderror>
                @error('phone')<p class="cpa-error">{{ $message }}</p>@enderror
            </div>

            <div class="cpa-field">
                <label for="profile-email-input" class="cpa-label">{{ __('ইমেইল ঠিকানা') }}</label>
                <input id="profile-email-input" name="email" type="email" maxlength="150" value="{{ old('email', $customer->email) }}" placeholder="name@example.com" class="cpa-input" @error('email') style="border-color: #e11d48; background: #fff1f2;" @enderror>
                @error('email')<p class="cpa-error">{{ $message }}</p>@enderror
            </div>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 8px; padding-top: 10px; border-top: 1px solid #f1f5f9;">
                <button type="button" id="cancel-profile-edit-modal" style="height: 38px; padding: 0 14px; border-radius: 9px; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; font-size: 12.5px; font-weight: 700; cursor: pointer;">{{ __('বাতিল') }}</button>
                <button type="submit" style="height: 38px; padding: 0 16px; border: 0; border-radius: 9px; background: #0284c7; color: #ffffff; font-size: 12.5px; font-weight: 800; cursor: pointer;">{{ __('সংরক্ষণ করুন') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('profile-edit-modal');
    const openBtn = document.getElementById('open-profile-edit-modal');
    const closeBtn = document.getElementById('close-profile-edit-modal');
    const cancelBtn = document.getElementById('cancel-profile-edit-modal');
    const avatarInput = document.getElementById('profile-avatar-input');
    const previewImg = document.getElementById('avatar-preview-img');
    const previewInit = document.getElementById('avatar-preview-initial');

    const openModal = () => { if (modal) modal.classList.add('open'); };
    const closeModal = () => { if (modal) modal.classList.remove('open'); };

    if (openBtn) openBtn.addEventListener('click', openModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (modal) modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });

    if (avatarInput && previewImg && previewInit) {
        avatarInput.addEventListener('change', (e) => {
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (ev) => {
                previewImg.src = ev.target.result;
                previewImg.classList.remove('hidden');
                previewInit.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeModal();
    });
});
</script>
@endpush
