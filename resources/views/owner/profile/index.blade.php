@extends('owner.layouts.app')

@section('page-title', 'My Profile')

@push('styles')
<style>
    @media (max-width: 639.98px) {
        .owner-profile-header {
            padding: 5px;
        }
    }
    .owner-profile-input {
        width: 100%;
        height: 38px;
        padding: 0 12px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background-color: #f8fafc;
        color: #0f172a;
        font-size: 13px;
        line-height: 1.4;
        transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }
    .owner-profile-input:hover {
        border-color: #94a3b8;
    }
    .owner-profile-input:focus {
        outline: none;
        background-color: #ffffff;
        border-color: #0891b2;
        box-shadow: 0 0 0 3px rgba(8, 145, 178, 0.12);
    }
    .owner-profile-input.is-invalid {
        border-color: #e11d48;
        background-color: #fff1f2;
    }
    .owner-profile-input.is-invalid:focus {
        box-shadow: 0 0 0 3px rgba(225, 29, 72, 0.12);
    }
    .owner-profile-input.has-icon-right {
        padding-right: 38px;
    }
    .owner-profile-file-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 34px;
        padding: 0 12px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        color: #1e293b;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .owner-profile-file-btn:hover {
        background-color: #f1f5f9;
        border-color: #94a3b8;
    }
    .owner-profile-section-title {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
    }
    .owner-profile-label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 6px;
    }
    .owner-profile-btn {
        height: 38px;
        padding: 0 16px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .owner-profile-secret-box {
        height: 38px;
        padding: 0 12px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        color: #0f172a;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.14em;
        display: flex;
        align-items: center;
        user-select: all;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .owner-profile-btn-outline {
        height: 38px;
        padding: 0 14px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        color: #1e293b;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .owner-profile-btn-outline:hover {
        background-color: #f1f5f9;
        border-color: #94a3b8;
    }
</style>
@endpush

@section('content')
@php
    $userInitial = strtoupper(mb_substr(trim((string) ($user->name ?? 'O')), 0, 1)) ?: 'O';
@endphp
<div class="space-y-3" x-data="ownerProfilePage()">
    {{-- Compact Header Card --}}
    <div class="owner-profile-header bg-white border border-slate-200/90 rounded-lg shadow-2xs sm:px-3 sm:py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-blue-50 text-blue-600 border border-blue-100 inline-flex items-center justify-center flex-shrink-0">
                <i class="fas fa-user-gear text-[11px]"></i>
            </span>
            <h1 class="text-sm font-semibold text-slate-800 truncate whitespace-nowrap">My Profile</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('owner.security.index') }}" class="h-[34px] px-3 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-shield-halved text-[10px]"></i><span>Security</span>
            </a>
            <a href="{{ route('owner.dashboard') }}" class="h-[34px] px-3 rounded-md border border-slate-200 bg-slate-100 hover:bg-slate-200/70 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <i class="fas fa-arrow-left text-[10px]"></i><span>Dashboard</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3 items-stretch">
        {{-- Left Summary Card --}}
        <section class="bg-white border border-slate-200/90 rounded-lg shadow-2xs p-4 h-full flex flex-col">
            <div class="text-center space-y-2.5 pb-3.5 border-b border-slate-100">
                <div class="mx-auto w-24 h-24 rounded-lg border border-slate-200 bg-slate-900 text-white overflow-hidden flex items-center justify-center shadow-xs">
                    <template x-if="previewUrl">
                        <img :src="previewUrl" alt="{{ __('Profile Photo') }}" class="w-full h-full object-cover">
                    </template>
                    <template x-if="!previewUrl">
                        <span class="text-3xl font-bold">{{ $userInitial }}</span>
                    </template>
                </div>

                <div class="space-y-0.5 min-w-0">
                    <div class="text-sm font-semibold text-slate-800 truncate">{{ $user->name }}</div>
                    <div class="text-[11px] font-mono text-slate-500 truncate">{{ $user->email }}</div>
                </div>

                <div class="flex items-center justify-center flex-wrap gap-1.5 pt-0.5">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[4px] bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-semibold uppercase">
                        <i class="fas fa-crown text-[9px] text-amber-500"></i>
                        {{ __('Platform Owner') }}
                    </span>
                    @php
                        $accountStatus = strtolower((string) ($user->status ?? 'active'));
                        $statusClasses = match ($accountStatus) {
                            'active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'suspended', 'banned' => 'bg-rose-50 text-rose-700 border-rose-200',
                            default => 'bg-slate-100 text-slate-600 border-slate-200',
                        };
                    @endphp
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[10px] font-semibold uppercase {{ $statusClasses }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $accountStatus === 'active' ? 'bg-emerald-500' : ($accountStatus === 'inactive' ? 'bg-slate-400' : 'bg-rose-500') }}"></span>
                        {{ __(ucfirst($accountStatus)) }}
                    </span>
                </div>
            </div>

            <div class="py-3.5 space-y-2 text-[11px] flex-1">
                <div class="flex items-center justify-between gap-2 py-0.5 border-b border-slate-50">
                    <span class="text-slate-500 inline-flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fas fa-hashtag text-[9px] text-slate-400 w-3 text-center"></i>
                        {{ __('Account ID') }}
                    </span>
                    <span class="font-mono font-medium text-slate-700 whitespace-nowrap">#{{ $user->id }}</span>
                </div>
                <div class="flex items-center justify-between gap-2 py-0.5 border-b border-slate-50">
                    <span class="text-slate-500 inline-flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fas fa-phone text-[9px] text-slate-400 w-3 text-center"></i>
                        {{ __('Phone') }}
                    </span>
                    <span class="font-mono text-slate-700 whitespace-nowrap">{{ $user->phone ?: '—' }}</span>
                </div>
                <div class="flex items-center justify-between gap-2 py-0.5 border-b border-slate-50">
                    <span class="text-slate-500 inline-flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fas fa-user-shield text-[9px] text-slate-400 w-3 text-center"></i>
                        {{ __('Role') }}
                    </span>
                    <span class="font-medium text-slate-700 truncate max-w-[55%] text-right">{{ $user->designation ?: ($user->admin_role ?: __('Platform Owner')) }}</span>
                </div>
                <div class="flex items-center justify-between gap-2 py-0.5 border-b border-slate-50">
                    <span class="text-slate-500 inline-flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fas fa-envelope-circle-check text-[9px] text-slate-400 w-3 text-center"></i>
                        {{ __('Email Verified') }}
                    </span>
                    <span class="font-semibold whitespace-nowrap {{ $user->email_verified_at ? 'text-emerald-700' : 'text-amber-600' }}">
                        {{ $user->email_verified_at ? __('Verified') : __('Unverified') }}
                    </span>
                </div>
                <div class="flex items-center justify-between gap-2 py-0.5 border-b border-slate-50">
                    <span class="text-slate-500 inline-flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fas fa-shield-halved text-[9px] text-slate-400 w-3 text-center"></i>
                        {{ __('2FA Status') }}
                    </span>
                    <span class="font-semibold whitespace-nowrap {{ $user->hasTwoFactorEnabled() ? 'text-emerald-700' : 'text-amber-600' }}">
                        {{ $user->hasTwoFactorEnabled() ? __('Enabled') : __('Disabled') }}
                    </span>
                </div>
                <div class="flex items-center justify-between gap-2 py-0.5 border-b border-slate-50">
                    <span class="text-slate-500 inline-flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fas fa-key text-[9px] text-slate-400 w-3 text-center"></i>
                        {{ __('Password Updated') }}
                    </span>
                    <span class="font-mono text-slate-700 whitespace-nowrap">{{ $user->password_changed_at ? $user->password_changed_at->format('d M Y') : '—' }}</span>
                </div>
                <div class="flex items-center justify-between gap-2 py-0.5 border-b border-slate-50">
                    <span class="text-slate-500 inline-flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fas fa-calendar-check text-[9px] text-slate-400 w-3 text-center"></i>
                        {{ __('Member Since') }}
                    </span>
                    <span class="font-mono text-slate-700 whitespace-nowrap">{{ $user->created_at ? $user->created_at->format('d M Y') : '—' }}</span>
                </div>
                <div class="flex items-center justify-between gap-2 py-0.5 border-b border-slate-50">
                    <span class="text-slate-500 inline-flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fas fa-clock-rotate-left text-[9px] text-slate-400 w-3 text-center"></i>
                        {{ __('Last Updated') }}
                    </span>
                    <span class="font-mono text-slate-700 whitespace-nowrap">{{ $user->updated_at ? $user->updated_at->diffForHumans() : '—' }}</span>
                </div>
                <div class="flex items-center justify-between gap-2 py-0.5">
                    <span class="text-slate-500 inline-flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fas fa-network-wired text-[9px] text-slate-400 w-3 text-center"></i>
                        {{ __('Current IP') }}
                    </span>
                    <span class="font-mono text-slate-700 whitespace-nowrap">{{ request()->ip() ?: '—' }}</span>
                </div>
            </div>

            <div class="mt-auto pt-3 border-t border-slate-100 grid grid-cols-2 gap-1.5">
                <a href="{{ route('owner.security.index') }}" class="h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i class="fas fa-shield-halved text-[10px] text-slate-500"></i>
                    <span>{{ __('Security') }}</span>
                </a>
                <a href="{{ route('owner.activity-logs.index') }}" class="h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i class="fas fa-list-check text-[10px] text-slate-500"></i>
                    <span>{{ __('Activity Logs') }}</span>
                </a>
            </div>
        </section>

        {{-- Right Column: Unified Account Settings Card --}}
        <section class="lg:col-span-2 bg-white border border-slate-200/90 rounded-lg shadow-2xs overflow-hidden h-full flex flex-col">
            {{-- Section 1: Profile Information --}}
            <form method="POST" action="{{ route('owner.profile.update') }}" enctype="multipart/form-data" novalidate class="p-4 sm:p-5 space-y-4">
                @csrf
                @method('PUT')

                <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-7 h-7 rounded-md bg-blue-50 text-blue-600 border border-blue-100 inline-flex items-center justify-center shrink-0">
                            <i class="fas fa-id-card text-[11px]"></i>
                        </span>
                        <h2 class="owner-profile-section-title truncate">{{ __('Profile Information') }}</h2>
                    </div>
                </div>

                {{-- Comfortable Photo Picker Row --}}
                <div class="flex flex-col sm:flex-row sm:items-center gap-3.5 p-3 rounded-lg border border-slate-200/80 bg-slate-50/70">
                    <div class="w-16 h-16 rounded-lg border border-slate-200 bg-slate-900 text-white overflow-hidden flex items-center justify-center shrink-0 shadow-xs">
                        <template x-if="previewUrl">
                            <img :src="previewUrl" alt="{{ __('Profile Photo') }}" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!previewUrl">
                            <span class="text-xl font-bold">{{ $userInitial }}</span>
                        </template>
                    </div>
                    <div class="flex-1 min-w-0 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <label for="profile-avatar" class="owner-profile-file-btn">
                                <i class="fas fa-camera text-[11px] text-cyan-600"></i>
                                <span>{{ __('Choose Photo') }}</span>
                            </label>
                            <input id="profile-avatar"
                                   name="avatar"
                                   type="file"
                                   accept="image/jpeg,image/png,image/webp"
                                   @change="onFileChange($event)"
                                   class="sr-only">

                            @if($user->avatar_url)
                                <label class="inline-flex items-center gap-1.5 h-[34px] px-2.5 rounded-md border border-slate-200 bg-white hover:bg-rose-50 hover:border-rose-200 text-[12px] font-medium text-slate-600 hover:text-rose-700 cursor-pointer select-none whitespace-nowrap transition">
                                    <input type="checkbox" name="remove_avatar" value="1" x-model="removeAvatar" @change="if(removeAvatar){ previewUrl = null; selectedFileName = ''; } else { previewUrl = initialAvatar; }" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                    <span>{{ __('Remove') }}</span>
                                </label>
                            @endif
                        </div>
                        <div class="text-[11px] text-slate-500 truncate">
                            <span x-show="selectedFileName" x-text="selectedFileName" class="font-medium text-slate-700"></span>
                            <span x-show="!selectedFileName">{{ __('JPG, PNG or WebP · Max 2 MB') }}</span>
                        </div>
                        @error('avatar')
                            <p class="text-[11px] text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Basic Account Inputs --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="profile-name" class="owner-profile-label">
                            {{ __('Full Name') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="profile-name"
                               name="name"
                               type="text"
                               value="{{ old('name', $user->name) }}"
                               required
                               aria-required="true"
                               class="owner-profile-input @error('name') is-invalid @enderror">
                        @error('name')
                            <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="profile-phone" class="owner-profile-label">
                            {{ __('Phone Number') }}
                        </label>
                        <input id="profile-phone"
                               name="phone"
                               type="text"
                               value="{{ old('phone', $user->phone) }}"
                               placeholder="01XXXXXXXXX"
                               class="owner-profile-input font-mono @error('phone') is-invalid @enderror">
                        @error('phone')
                            <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="profile-email" class="owner-profile-label">
                            {{ __('Email Address') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="profile-email"
                               name="email"
                               type="email"
                               value="{{ old('email', $user->email) }}"
                               required
                               aria-required="true"
                               class="owner-profile-input @error('email') is-invalid @enderror">
                        @error('email')
                            <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end pt-1">
                    <button type="submit" class="owner-profile-btn bg-cyan-600 hover:bg-cyan-700 text-white">
                        <i class="fas fa-floppy-disk text-[11px]"></i>
                        <span>{{ __('Save Profile') }}</span>
                    </button>
                </div>
            </form>

            {{-- Section 2: Change Password --}}
            <form method="POST" action="{{ route('owner.profile.password') }}" novalidate class="p-4 sm:p-5 border-t border-slate-200/80 space-y-4">
                @csrf
                @method('PUT')

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-7 h-7 rounded-md bg-amber-50 text-amber-600 border border-amber-100 inline-flex items-center justify-center shrink-0">
                            <i class="fas fa-key text-[11px]"></i>
                        </span>
                        <h2 class="owner-profile-section-title truncate">{{ __('Change Password') }}</h2>
                    </div>
                    <span class="text-[11px] text-slate-500">
                        {{ __('Min :len chars', ['len' => $minLength]) }}@if($requireMixedCase) · A-Z/a-z @endif @if($requireNumbersSymbols) · 0-9/#$@ @endif
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="current-password" class="owner-profile-label">
                            {{ __('Current Password') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input id="current-password"
                                   name="current_password"
                                   :type="showCurrent ? 'text' : 'password'"
                                   autocomplete="current-password"
                                   required
                                   aria-required="true"
                                   class="owner-profile-input has-icon-right @error('current_password') is-invalid @enderror">
                            <button type="button" @click="showCurrent = !showCurrent" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer" aria-label="Toggle current password">
                                <i class="far text-xs" :class="showCurrent ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                        @error('current_password')
                            <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="new-password" class="owner-profile-label">
                            {{ __('New Password') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input id="new-password"
                                   name="password"
                                   :type="showNew ? 'text' : 'password'"
                                   autocomplete="new-password"
                                   required
                                   aria-required="true"
                                   class="owner-profile-input has-icon-right @error('password') is-invalid @enderror">
                            <button type="button" @click="showNew = !showNew" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer" aria-label="Toggle new password">
                                <i class="far text-xs" :class="showNew ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="confirm-password" class="owner-profile-label">
                            {{ __('Confirm Password') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="confirm-password"
                               name="password_confirmation"
                               :type="showNew ? 'text' : 'password'"
                               autocomplete="new-password"
                               required
                               aria-required="true"
                               class="owner-profile-input">
                    </div>
                </div>

                <div class="flex items-center justify-end pt-1">
                    <button type="submit" class="owner-profile-btn bg-slate-900 hover:bg-slate-800 text-white">
                        <i class="fas fa-lock text-[11px]"></i>
                        <span>{{ __('Update Password') }}</span>
                    </button>
                </div>
            </form>

            {{-- Section 3: Email Verification & Two-Factor Authentication --}}
            <div id="security-verification" class="p-4 sm:p-5 border-t border-slate-200/80 space-y-4">
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 inline-flex items-center justify-center shrink-0">
                            <i class="fas fa-shield-halved text-[11px]"></i>
                        </span>
                        <h2 class="owner-profile-section-title truncate">{{ __('Email Verification & Two-Factor Auth') }}</h2>
                    </div>
                    <a href="{{ route('owner.security.index') }}" class="text-[12px] font-semibold text-cyan-700 hover:underline whitespace-nowrap">
                        {{ __('Global Policy') }}
                    </a>
                </div>

                {{-- Email Verification Row --}}
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 py-2 border-b border-slate-100">
                    <div class="space-y-0.5 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-[13px] font-semibold text-slate-800">{{ __('Email Verification') }}</span>
                            @if($user->email_verified_at)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    {{ __('Verified') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    {{ __('Unverified') }}
                                </span>
                            @endif
                        </div>
                        <p class="text-[12px] text-slate-500 truncate">
                            @if($user->email_verified_at)
                                {{ __('Verified on :date', ['date' => $user->email_verified_at->format('d M Y, h:i A')]) }}
                            @else
                                {{ $user->email }}
                            @endif
                        </p>
                    </div>
                    @if(!$user->email_verified_at)
                        <form method="POST" action="{{ route('owner.profile.email.verify.send') }}" class="shrink-0">
                            @csrf
                            <button type="submit" class="owner-profile-btn bg-cyan-600 hover:bg-cyan-700 text-white">
                                <i class="fas fa-paper-plane text-[11px]"></i>
                                <span>{{ __('Send Verification Link') }}</span>
                            </button>
                        </form>
                    @endif
                </div>

                {{-- Two-Factor Authentication Row --}}
                <div class="space-y-3 pt-1">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="space-y-0.5 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-[13px] font-semibold text-slate-800">{{ __('Two-Factor Authentication (TOTP)') }}</span>
                                @if($has2faEnabled)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        {{ __('Enabled') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        {{ __('Disabled') }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-[12px] text-slate-500">
                                {{ __('Global policy:') }}
                                <strong class="text-slate-700">{{ $is2faEnforced ? __('Enforced (:method)', ['method' => strtoupper($primary2faMethod)]) : __('Optional') }}</strong>
                                @if($has2faEnabled && $user->two_factor_confirmed_at)
                                    · {{ $user->two_factor_confirmed_at->format('d M Y, h:i A') }}
                                @endif
                            </p>
                        </div>

                        @if(!$has2faEnabled && $pending2faSecret === '')
                            <form method="POST" action="{{ route('owner.profile.2fa.start') }}" class="shrink-0">
                                @csrf
                                <button type="submit" class="owner-profile-btn bg-slate-900 hover:bg-slate-800 text-white">
                                    <i class="fas fa-key text-[11px]"></i>
                                    <span>{{ __('Set Up 2FA') }}</span>
                                </button>
                            </form>
                        @endif
                    </div>

                    @if(!$has2faEnabled && $pending2faSecret !== '')
                        <div class="p-4 rounded-lg border border-slate-200 bg-slate-50/80 space-y-4">
                            {{-- Step 1: Secret Key --}}
                            <div class="space-y-1.5">
                                <label class="owner-profile-label mb-0">
                                    1. {{ __('Add this key to Google Authenticator, Authy, or Microsoft Authenticator') }}
                                </label>
                                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                    <code id="profile-totp-secret" class="owner-profile-secret-box flex-1 font-mono">{{ $pending2faSecret }}</code>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button type="button" @click="copySecret()" class="owner-profile-btn-outline">
                                            <i class="far fa-copy text-[11px]"></i>
                                            <span x-text="secretCopied ? @js(__('Copied')) : @js(__('Copy'))">{{ __('Copy') }}</span>
                                        </button>
                                        @if($pending2faUri)
                                            <a href="{{ $pending2faUri }}" class="owner-profile-btn-outline text-cyan-700">
                                                <i class="fas fa-arrow-up-right-from-square text-[10px]"></i>
                                                <span>{{ __('Open App') }}</span>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Step 2: Verify Code --}}
                            <form method="POST" action="{{ route('owner.profile.2fa.confirm') }}" novalidate class="space-y-1.5 pt-3 border-t border-slate-200/80">
                                @csrf
                                <label for="profile-2fa-code" class="owner-profile-label mb-0">
                                    2. {{ __('Enter the 6-digit code from your app') }} <span class="text-rose-500">*</span>
                                </label>
                                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                    <input id="profile-2fa-code"
                                           name="code"
                                           type="text"
                                           inputmode="numeric"
                                           autocomplete="one-time-code"
                                           maxlength="6"
                                           placeholder="000000"
                                           required
                                           aria-required="true"
                                           class="owner-profile-input flex-1 font-mono font-bold tracking-[0.25em] bg-white @error('code') is-invalid @enderror">
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button type="submit" class="owner-profile-btn bg-cyan-600 hover:bg-cyan-700 text-white">
                                            <i class="fas fa-check text-[11px]"></i>
                                            <span>{{ __('Activate 2FA') }}</span>
                                        </button>
                                        <button type="submit" form="cancel-2fa-form" class="owner-profile-btn-outline">
                                            {{ __('Cancel') }}
                                        </button>
                                    </div>
                                </div>
                                @error('code')
                                    <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                                @enderror
                            </form>
                            <form id="cancel-2fa-form" method="POST" action="{{ route('owner.profile.2fa.cancel') }}" class="hidden">
                                @csrf
                            </form>
                        </div>
                    @endif

                    @if($has2faEnabled)
                        <form method="POST" action="{{ route('owner.profile.2fa.disable') }}" novalidate class="flex flex-col sm:flex-row sm:items-end gap-3 p-3.5 rounded-lg border border-rose-200/70 bg-rose-50/40">
                            @csrf
                            <div class="flex-1">
                                <label for="two-factor-current-password" class="owner-profile-label">
                                    {{ __('Current Password to Disable / Reset 2FA') }} <span class="text-rose-500">*</span>
                                </label>
                                <input id="two-factor-current-password"
                                       name="two_factor_current_password"
                                       type="password"
                                       autocomplete="current-password"
                                       required
                                       aria-required="true"
                                       placeholder="{{ __('Enter current password') }}"
                                       class="owner-profile-input bg-white @error('two_factor_current_password') is-invalid @enderror">
                                @error('two_factor_current_password')
                                    <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit" class="owner-profile-btn bg-rose-600 hover:bg-rose-700 text-white">
                                <i class="fas fa-ban text-[11px]"></i>
                                <span>{{ __('Disable / Reset 2FA') }}</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
function ownerProfilePage() {
    return {
        initialAvatar: @js($user->avatar_url),
        previewUrl: @js($user->avatar_url),
        removeAvatar: false,
        showCurrent: false,
        showNew: false,
        secretCopied: false,
        selectedFileName: '',
        copySecret() {
            const el = document.getElementById('profile-totp-secret');
            if (!el) return;
            navigator.clipboard?.writeText(el.textContent.trim()).then(() => {
                this.secretCopied = true;
                setTimeout(() => { this.secretCopied = false; }, 2000);
            });
        },
        onFileChange(event) {
            const file = event.target.files?.[0];
            if (!file) {
                this.previewUrl = this.removeAvatar ? null : this.initialAvatar;
                this.selectedFileName = '';
                return;
            }
            this.removeAvatar = false;
            this.selectedFileName = file.name;
            const reader = new FileReader();
            reader.onload = (e) => { this.previewUrl = e.target.result; };
            reader.readAsDataURL(file);
        }
    };
}
</script>
@endpush
