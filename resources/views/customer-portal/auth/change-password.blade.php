@extends('customer-portal.layouts.app')

@section('title', __('পাসওয়ার্ড পরিবর্তন'))

@push('styles')
<style>
    .cpw-wrap {
        max-width: 520px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .cpw-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 10px 28px -12px rgba(15, 23, 42, 0.14);
        overflow: hidden;
    }
    .cpw-card-head {
        background: linear-gradient(135deg, #07192f 0%, #0b2c52 60%, #0e4376 100%);
        color: #ffffff;
        padding: 16px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .cpw-card-title {
        margin: 0;
        font-size: 17px;
        font-weight: 800;
        line-height: 1.3;
        color: #ffffff;
    }
    .cpw-card-sub {
        margin: 2px 0 0 0;
        font-size: 12px;
        line-height: 1.4;
        color: #cbd5e1;
    }
    .cpw-head-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.24);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        color: #bae6fd;
    }
    .cpw-body {
        padding: 18px;
    }
    .cpw-notice-first {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 11px 13px;
        margin-bottom: 16px;
        border-radius: 10px;
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        color: #0c4a6e;
        font-size: 12.5px;
        line-height: 1.5;
    }
    .cpw-alert-ok {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 13px;
        border-radius: 10px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
        font-size: 12.5px;
        font-weight: 600;
    }
    .cpw-alert-warn {
        padding: 14px;
        border-radius: 12px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #78350f;
        font-size: 12.5px;
        line-height: 1.5;
    }
    .cpw-otp-box {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .cpw-otp-btn {
        width: 100%;
        height: 40px;
        border: 1px solid #bae6fd;
        border-radius: 10px;
        background: #f0f9ff;
        color: #0369a1;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        transition: background-color 0.15s ease;
    }
    .cpw-otp-btn:hover {
        background: #e0f2fe;
    }
    .cpw-field {
        margin-bottom: 14px;
    }
    .cpw-label {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 5px;
    }
    .cpw-req {
        color: #e11d48;
        margin-left: 2px;
    }
    .cpw-input-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }
    .cpw-icon-left {
        position: absolute;
        left: 12px;
        color: #64748b;
        display: flex;
        align-items: center;
        pointer-events: none;
    }
    .cpw-input {
        width: 100%;
        height: 44px;
        padding: 0 42px 0 38px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #0f172a;
        font-size: 14.5px;
        outline: none;
        transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }
    .cpw-input:focus {
        background: #ffffff;
        border-color: #0284c7;
        box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
    }
    .cpw-input.is-invalid {
        border-color: #e11d48;
        background: #fff1f2;
    }
    .cpw-input.is-invalid:focus {
        border-color: #e11d48;
        box-shadow: 0 0 0 3px rgba(225, 29, 72, 0.14);
    }
    .cpw-toggle-btn {
        position: absolute;
        right: 6px;
        width: 32px;
        height: 32px;
        border: 0;
        background: transparent;
        color: #64748b;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .cpw-toggle-btn:hover {
        color: #0f172a;
        background: #e2e8f0;
    }
    .cpw-error {
        margin: 4px 0 0 0;
        font-size: 12px;
        font-weight: 600;
        color: #e11d48;
        line-height: 1.4;
    }
    .cpw-hint {
        margin: 4px 0 0 0;
        font-size: 11.5px;
        color: #64748b;
    }
    .cpw-submit {
        width: 100%;
        height: 45px;
        border: 0;
        border-radius: 10px;
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
        color: #ffffff;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 8px 18px -6px rgba(2, 132, 199, 0.5);
        transition: opacity 0.15s ease;
        margin-top: 4px;
    }
    .cpw-submit:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    .cpw-spinner {
        display: none;
        width: 16px;
        height: 16px;
        border: 2px solid rgba(255, 255, 255, 0.35);
        border-top-color: #ffffff;
        border-radius: 9999px;
        animation: cpw-spin 0.7s linear infinite;
    }
    .cpw-submit.is-loading .cpw-spinner {
        display: inline-block;
    }
    @keyframes cpw-spin {
        to { transform: rotate(360deg); }
    }
    .cpw-footer-actions {
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .cpw-link-btn {
        font-size: 12.5px;
        font-weight: 700;
        color: #475569;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: transparent;
        border: 0;
        padding: 4px 2px;
        cursor: pointer;
    }
    .cpw-link-btn:hover {
        color: #0369a1;
    }
    .cpw-link-danger:hover {
        color: #e11d48;
    }
    @media (max-width: 640px) {
        .cpw-input {
            font-size: 16px;
        }
        .cpw-body {
            padding: 15px;
        }
        .cpw-card-head {
            padding: 14px 15px;
        }
    }
</style>
@endpush

@section('hero')
@php
    $isFirstLogin = (bool) (auth('customer')->user()?->force_password_change ?? false);
@endphp
<div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-bottom: 4px;">
    <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
        @if(! $isFirstLogin)
            <a href="{{ route('customer.portal.profile') }}"
               aria-label="{{ __('ফিরে যান') }}"
               style="width: 34px; height: 34px; border-radius: 9999px; background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.28); color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; text-decoration: none;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            </a>
        @endif
        <div style="min-width: 0;">
            <h2 style="margin: 0; font-size: 19px; font-weight: 800; color: #ffffff; line-height: 1.3;">{{ __('পাসওয়ার্ড পরিবর্তন') }}</h2>
            <p style="margin: 2px 0 0 0; font-size: 12px; color: rgba(255,255,255,0.88); line-height: 1.35;">
                {{ $isFirstLogin ? __('প্রথমবার লগইন: আপনার নতুন পাসওয়ার্ড সেট করুন') : __('আপনার অ্যাকাউন্টের পাসওয়ার্ড নিরাপদে আপডেট করুন') }}
            </p>
        </div>
    </div>
    <div class="cpw-head-icon" aria-hidden="true">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="11" width="18" height="11" rx="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
        </svg>
    </div>
</div>
@endsection

@section('content')
@php
    $isFirstLogin = (bool) (auth('customer')->user()?->force_password_change ?? false);
    $hasValidEmail = !empty($customer?->email) && filter_var($customer->email, FILTER_VALIDATE_EMAIL);
    $hasOtpErr = $errors->has('otp');
    $hasCurrentErr = $errors->has('current_password');
    $hasNewErr = $errors->has('password');
@endphp

<section class="cpw-wrap">
    @if(session('otp_status'))
        <div role="status" class="cpw-alert-ok">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <span>{{ session('otp_status') }}</span>
        </div>
    @endif

    @if($requiresOtp)
        @if(!$hasValidEmail)
            <div role="alert" class="cpw-alert-warn">
                <p style="margin: 0 0 4px 0; font-weight: 800;">{{ __('ইমেইল যাচাইকরণ প্রয়োজন') }}</p>
                <p style="margin: 0 0 10px 0;">{{ __('পাসওয়ার্ড পরিবর্তন করতে হলে আগে প্রোফাইলে আপনার একটি বৈধ ইমেইল ঠিকানা যুক্ত করুন।') }}</p>
                <a href="{{ route('customer.portal.profile') }}"
                   style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 8px; background: #0284c7; color: #ffffff; font-size: 12px; font-weight: 700; text-decoration: none;">
                    {{ __('প্রোফাইলে ইমেইল যোগ করুন') }}
                </a>
            </div>
        @else
            <div class="cpw-otp-box">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 10px;">
                    <div style="min-width: 0;">
                        <p style="margin: 0; font-size: 13px; font-weight: 800; color: #0f172a;">{{ __('ইমেইলে OTP পাঠান') }}</p>
                        <p style="margin: 2px 0 0 0; font-size: 12px; color: #475569; word-break: break-all;">{{ $customer->email }}</p>
                    </div>
                    <a href="{{ route('customer.portal.profile') }}"
                       style="font-size: 11.5px; font-weight: 700; color: #0369a1; text-decoration: none; white-space: nowrap;">
                        {{ __('ইমেইল বদলান') }}
                    </a>
                </div>
                <form method="POST" action="{{ route('customer.portal.password.otp') }}" novalidate>
                    @csrf
                    <button type="submit" class="cpw-otp-btn">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                        <span>{{ $otpActive ? __('পুনরায় OTP পাঠান') : __('ইমেইলে OTP পাঠান') }}</span>
                    </button>
                </form>
            </div>
        @endif
    @endif

    <div class="cpw-card">
        <div class="cpw-card-head">
            <div style="min-width: 0;">
                <h3 class="cpw-card-title">{{ __('নতুন পাসওয়ার্ড সেট করুন') }}</h3>
                <p class="cpw-card-sub">
                    {{ $isFirstLogin ? __('প্রথমবার লগইন সম্পন্ন করতে নতুন পাসওয়ার্ড দিন') : __('নিরাপদ একটি নতুন পাসওয়ার্ড নির্বাচন করুন') }}
                </p>
            </div>
            <div class="cpw-head-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
            </div>
        </div>

        <div class="cpw-body">
            @if($isFirstLogin)
                <div class="cpw-notice-first">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0; margin-top: 1px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    <span>{{ __('নিরাপত্তার জন্য আপনার মোবাইল নম্বর পরিবর্তন করে কমপক্ষে ৬ অক্ষরের নতুন একটি পাসওয়ার্ড দিন। এই ধাপে কোনো OTP লাগবে না।') }}</span>
                </div>
            @endif

            <form id="changePasswordForm" method="POST" action="{{ route('customer.portal.password.update') }}" autocomplete="off" novalidate>
                @csrf

                @if($requiresOtp)
                    <div class="cpw-field">
                        <label for="otp" class="cpw-label">
                            {{ __('ইমেইল OTP (৬ ডিজিট)') }}<span class="cpw-req" aria-hidden="true">*</span>
                        </label>
                        <div class="cpw-input-wrap">
                            <span class="cpw-icon-left" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            </span>
                            <input id="otp"
                                   name="otp"
                                   type="text"
                                   inputmode="numeric"
                                   maxlength="6"
                                   autocomplete="off"
                                   value="{{ old('otp') }}"
                                   placeholder="••••••"
                                   aria-required="true"
                                   aria-invalid="{{ $hasOtpErr ? 'true' : 'false' }}"
                                   @if($hasOtpErr) aria-describedby="otp_error" @endif
                                   style="font-family: monospace; letter-spacing: 0.25em;"
                                   class="cpw-input @if($hasOtpErr) is-invalid @endif">
                        </div>
                        @error('otp')
                            <p id="otp_error" role="alert" class="cpw-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="cpw-field">
                    <label for="current_password" class="cpw-label">
                        {{ $isFirstLogin ? __('বর্তমান পাসওয়ার্ড (আপনার মোবাইল নম্বর)') : __('বর্তমান পাসওয়ার্ড') }}<span class="cpw-req" aria-hidden="true">*</span>
                    </label>
                    <div class="cpw-input-wrap">
                        <span class="cpw-icon-left" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </span>
                        <input id="current_password"
                               name="current_password"
                               type="password"
                               autocomplete="current-password"
                               placeholder="{{ $isFirstLogin ? __('আপনার নিবন্ধিত মোবাইল নম্বর লিখুন') : __('বর্তমান পাসওয়ার্ড লিখুন') }}"
                               aria-required="true"
                               aria-invalid="{{ $hasCurrentErr ? 'true' : 'false' }}"
                               @if($hasCurrentErr) aria-describedby="current_password_error" @endif
                               class="cpw-input @if($hasCurrentErr) is-invalid @endif">
                        <button type="button" class="cpw-toggle-btn" data-toggle-pw="current_password" aria-label="{{ __('পাসওয়ার্ড দেখুন') }}">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    @error('current_password')
                        <p id="current_password_error" role="alert" class="cpw-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="cpw-field">
                    <label for="password" class="cpw-label">
                        {{ __('নতুন পাসওয়ার্ড') }}<span class="cpw-req" aria-hidden="true">*</span>
                    </label>
                    <div class="cpw-input-wrap">
                        <span class="cpw-icon-left" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
                        </span>
                        <input id="password"
                               name="password"
                               type="password"
                               autocomplete="new-password"
                               placeholder="{{ __('কমপক্ষে ৬ অক্ষরের নতুন পাসওয়ার্ড দিন') }}"
                               aria-required="true"
                               aria-invalid="{{ $hasNewErr ? 'true' : 'false' }}"
                               @if($hasNewErr) aria-describedby="password_error" @endif
                               class="cpw-input @if($hasNewErr) is-invalid @endif">
                        <button type="button" class="cpw-toggle-btn" data-toggle-pw="password" aria-label="{{ __('পাসওয়ার্ড দেখুন') }}">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <p class="cpw-hint">{{ __('কমপক্ষে ৬ অক্ষর ব্যবহার করুন এবং বর্তমান পাসওয়ার্ড থেকে আলাদা রাখুন।') }}</p>
                    @error('password')
                        <p id="password_error" role="alert" class="cpw-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="cpw-field">
                    <label for="password_confirmation" class="cpw-label">
                        {{ __('নতুন পাসওয়ার্ড নিশ্চিত করুন') }}<span class="cpw-req" aria-hidden="true">*</span>
                    </label>
                    <div class="cpw-input-wrap">
                        <span class="cpw-icon-left" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        </span>
                        <input id="password_confirmation"
                               name="password_confirmation"
                               type="password"
                               autocomplete="new-password"
                               placeholder="{{ __('নতুন পাসওয়ার্ডটি আবার লিখুন') }}"
                               aria-required="true"
                               class="cpw-input">
                        <button type="button" class="cpw-toggle-btn" data-toggle-pw="password_confirmation" aria-label="{{ __('পাসওয়ার্ড দেখুন') }}">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit"
                        id="cpwSubmitBtn"
                        {{ ($requiresOtp && !$hasValidEmail) ? 'disabled' : '' }}
                        class="cpw-submit">
                    <span class="cpw-spinner" aria-hidden="true"></span>
                    <span id="cpwSubmitText">{{ __('পাসওয়ার্ড সংরক্ষণ করুন') }}</span>
                </button>
            </form>

            <div class="cpw-footer-actions">
                @if(! $isFirstLogin)
                    <a href="{{ route('customer.portal.profile') }}" class="cpw-link-btn">
                        ← {{ __('প্রোফাইলে ফিরে যান') }}
                    </a>
                @else
                    <span style="font-size: 11.5px; color: #64748b;">{{ __('ভুল অ্যাকাউন্টে ঢুকেছেন?') }}</span>
                @endif

                <form method="POST" action="{{ route('customer.portal.logout') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" class="cpw-link-btn cpw-link-danger">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>{{ __('লগআউট') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.getAttribute('data-toggle-pw'));
            if (!input) return;
            const isPw = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPw ? 'text' : 'password');
            btn.setAttribute('aria-label', isPw ? @js(__('পাসওয়ার্ড লুকান')) : @js(__('পাসওয়ার্ড দেখুন')));
        });
    });

    const form = document.getElementById('changePasswordForm');
    if (form) {
        const firstInvalid = form.querySelector('.is-invalid');
        if (firstInvalid) {
            firstInvalid.focus();
        }

        form.querySelectorAll('.cpw-input').forEach(function (input) {
            input.addEventListener('input', function () {
                if (input.classList.contains('is-invalid')) {
                    input.classList.remove('is-invalid');
                    input.setAttribute('aria-invalid', 'false');
                    const errId = input.getAttribute('aria-describedby');
                    if (errId) {
                        const errEl = document.getElementById(errId);
                        if (errEl) errEl.remove();
                        input.removeAttribute('aria-describedby');
                    }
                }
            });
        });

        form.addEventListener('submit', function () {
            const btn = document.getElementById('cpwSubmitBtn');
            const label = document.getElementById('cpwSubmitText');
            if (btn && !btn.disabled) {
                btn.disabled = true;
                btn.classList.add('is-loading');
            }
            if (label) {
                label.textContent = @js(__('সংরক্ষণ হচ্ছে...'));
            }
        });
    }
})();
</script>
@endpush
