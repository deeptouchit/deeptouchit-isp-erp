@extends('owner.layouts.app')

@section('page-title', 'My Profile')

@push('styles')
<style>
    @media (max-width: 639.98px) {
        .owner-profile-header {
            padding: 5px;
        }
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

        {{-- Right Column: Profile Info & Change Password --}}
        <div class="lg:col-span-2 space-y-3">
            {{-- Profile Information Form --}}
            <section class="bg-white border border-slate-200/90 rounded-lg shadow-2xs overflow-hidden">
                <div class="px-3.5 py-2.5 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 border border-blue-100 inline-flex items-center justify-center">
                        <i class="fas fa-id-card text-[10px]"></i>
                    </span>
                    <h2 class="text-xs font-semibold text-slate-800">Profile Information</h2>
                </div>

                <form method="POST" action="{{ route('owner.profile.update') }}" enctype="multipart/form-data" novalidate class="p-4 space-y-3">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="profile-name" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                Full Name <span class="text-rose-500">*</span>
                            </label>
                            <input id="profile-name"
                                   name="name"
                                   type="text"
                                   value="{{ old('name', $user->name) }}"
                                   required
                                   aria-required="true"
                                   class="w-full h-[34px] px-2.5 rounded-md border text-xs text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 @error('name') border-rose-500 @else border-slate-200 @enderror">
                            @error('name')
                                <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="profile-email" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                Email Address <span class="text-rose-500">*</span>
                            </label>
                            <input id="profile-email"
                                   name="email"
                                   type="email"
                                   value="{{ old('email', $user->email) }}"
                                   required
                                   aria-required="true"
                                   class="w-full h-[34px] px-2.5 rounded-md border text-xs text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 @error('email') border-rose-500 @else border-slate-200 @enderror">
                            @error('email')
                                <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="profile-phone" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                Phone Number
                            </label>
                            <input id="profile-phone"
                                   name="phone"
                                   type="text"
                                   value="{{ old('phone', $user->phone) }}"
                                   placeholder="01XXXXXXXXX"
                                   class="w-full h-[34px] px-2.5 rounded-md border text-xs font-mono text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 @error('phone') border-rose-500 @else border-slate-200 @enderror">
                            @error('phone')
                                <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="profile-avatar" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                Profile Photo
                            </label>
                            <input id="profile-avatar"
                                   name="avatar"
                                   type="file"
                                   accept="image/jpeg,image/png,image/webp"
                                   @change="onFileChange($event)"
                                   class="w-full h-[34px] px-2 py-1 rounded-md border text-[11px] text-slate-600 bg-slate-50 file:mr-2 file:py-0.5 file:px-2 file:rounded file:border-0 file:text-[10.5px] file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer @error('avatar') border-rose-500 @else border-slate-200 @enderror">
                            @error('avatar')
                                <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @if($user->avatar_url)
                        <label class="inline-flex items-center gap-2 text-[11px] text-slate-600 cursor-pointer select-none">
                            <input type="checkbox" name="remove_avatar" value="1" x-model="removeAvatar" @change="if(removeAvatar){ previewUrl = null; } else { previewUrl = initialAvatar; }" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                            <span>Remove current profile photo</span>
                        </label>
                    @endif

                    <div class="pt-2 border-t border-slate-100 flex items-center justify-end">
                        <button type="submit" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center gap-1.5">
                            <i class="fas fa-floppy-disk text-[10px]"></i>
                            <span>Save Profile</span>
                        </button>
                    </div>
                </form>
            </section>

            {{-- Change Password Form --}}
            <section class="bg-white border border-slate-200/90 rounded-lg shadow-2xs overflow-hidden">
                <div class="px-3.5 py-2.5 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 border border-amber-100 inline-flex items-center justify-center">
                        <i class="fas fa-key text-[10px]"></i>
                    </span>
                    <h2 class="text-xs font-semibold text-slate-800">Change Password</h2>
                </div>

                <form method="POST" action="{{ route('owner.profile.password') }}" novalidate class="p-4 space-y-3">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="current-password" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                Current Password <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <input id="current-password"
                                       name="current_password"
                                       :type="showCurrent ? 'text' : 'password'"
                                       autocomplete="current-password"
                                       required
                                       aria-required="true"
                                       class="w-full h-[34px] pl-2.5 pr-8 rounded-md border text-xs text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 @error('current_password') border-rose-500 @else border-slate-200 @enderror">
                                <button type="button" @click="showCurrent = !showCurrent" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600" aria-label="Toggle current password">
                                    <i class="far text-[11px]" :class="showCurrent ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                            </div>
                            @error('current_password')
                                <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="new-password" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                New Password <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <input id="new-password"
                                       name="password"
                                       :type="showNew ? 'text' : 'password'"
                                       autocomplete="new-password"
                                       required
                                       aria-required="true"
                                       class="w-full h-[34px] pl-2.5 pr-8 rounded-md border text-xs text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 @error('password') border-rose-500 @else border-slate-200 @enderror">
                                <button type="button" @click="showNew = !showNew" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600" aria-label="Toggle new password">
                                    <i class="far text-[11px]" :class="showNew ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="confirm-password" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                Confirm Password <span class="text-rose-500">*</span>
                            </label>
                            <input id="confirm-password"
                                   name="password_confirmation"
                                   :type="showNew ? 'text' : 'password'"
                                   autocomplete="new-password"
                                   required
                                   aria-required="true"
                                   class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 text-xs text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500">
                        </div>
                    </div>

                    <div class="text-[11px] text-slate-500">
                        Minimum {{ $minLength }} characters
                        @if($requireMixedCase) · upper & lower case required @endif
                        @if($requireNumbersSymbols) · numbers & symbols required @endif
                    </div>

                    <div class="pt-2 border-t border-slate-100 flex items-center justify-end">
                        <button type="submit" class="h-[34px] px-4 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold inline-flex items-center gap-1.5">
                            <i class="fas fa-lock text-[10px]"></i>
                            <span>Update Password</span>
                        </button>
                    </div>
                </form>
            </section>

            {{-- Email Verification & Two-Factor Authentication Card --}}
            <section id="security-verification" class="bg-white border border-slate-200/90 rounded-lg shadow-2xs overflow-hidden">
                <div class="px-3.5 py-2.5 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-6 h-6 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 inline-flex items-center justify-center shrink-0">
                            <i class="fas fa-shield-halved text-[10px]"></i>
                        </span>
                        <h2 class="text-xs font-semibold text-slate-800 truncate">{{ __('Email Verification & Two-Factor Auth') }}</h2>
                    </div>
                    <a href="{{ route('owner.security.index') }}" class="text-[11px] font-semibold text-cyan-700 hover:underline whitespace-nowrap">
                        {{ __('Global Policy') }}
                    </a>
                </div>

                <div class="p-4 space-y-4">
                    {{-- Email Verification Block --}}
                    <div class="p-3 rounded-md border border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                        <div class="space-y-0.5 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-semibold text-slate-800">{{ __('Email Verification') }}</span>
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
                            <p class="text-[11px] text-slate-500 truncate">
                                @if($user->email_verified_at)
                                    {{ __('Verified on :date', ['date' => $user->email_verified_at->format('d M Y, h:i A')]) }}
                                @else
                                    {{ __('Send a signed verification link to :email (valid for 60 minutes).', ['email' => $user->email]) }}
                                @endif
                            </p>
                        </div>
                        @if(!$user->email_verified_at)
                            <form method="POST" action="{{ route('owner.profile.email.verify.send') }}" class="shrink-0">
                                @csrf
                                <button type="submit" class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                                    <i class="fas fa-paper-plane text-[10px]"></i>
                                    <span>{{ __('Send Verification Link') }}</span>
                                </button>
                            </form>
                        @endif
                    </div>

                    {{-- Two-Factor Authentication Block --}}
                    <div class="p-3 rounded-md border border-slate-200 bg-white space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div class="space-y-0.5 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs font-semibold text-slate-800">{{ __('Two-Factor Authentication (TOTP)') }}</span>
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
                                <p class="text-[11px] text-slate-500">
                                    {{ __('Global policy:') }}
                                    <strong class="text-slate-700">{{ $is2faEnforced ? __('Enforced (:method)', ['method' => strtoupper($primary2faMethod)]) : __('Optional') }}</strong>
                                    @if($has2faEnabled && $user->two_factor_confirmed_at)
                                        · {{ __('Enabled on :date', ['date' => $user->two_factor_confirmed_at->format('d M Y, h:i A')]) }}
                                    @endif
                                </p>
                            </div>

                            @if(!$has2faEnabled && $pending2faSecret === '')
                                <form method="POST" action="{{ route('owner.profile.2fa.start') }}" class="shrink-0">
                                    @csrf
                                    <button type="submit" class="h-[34px] px-3 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                                        <i class="fas fa-key text-[10px]"></i>
                                        <span>{{ __('Set Up 2FA') }}</span>
                                    </button>
                                </form>
                            @endif
                        </div>

                        {{-- Pending TOTP Setup Flow --}}
                        @if(!$has2faEnabled && $pending2faSecret !== '')
                            <div class="pt-3 border-t border-slate-100 space-y-3">
                                <div class="p-3 rounded-md border border-slate-200 bg-slate-50 space-y-2">
                                    <p class="text-[11px] text-slate-700 font-medium">
                                        {{ __('Add this secret key to Google Authenticator, Authy, or Microsoft Authenticator, then enter the 6-digit code below:') }}
                                    </p>
                                    <div class="flex items-center gap-2">
                                        <code id="profile-totp-secret" class="flex-1 px-2.5 py-2 rounded-md bg-white border border-slate-300 text-xs font-mono font-bold tracking-widest text-slate-900 select-all">{{ $pending2faSecret }}</code>
                                        <button type="button"
                                                @click="copySecret()"
                                                class="h-[34px] px-3 rounded-md bg-white hover:bg-slate-100 border border-slate-300 text-[11px] font-semibold text-slate-700 whitespace-nowrap cursor-pointer">
                                            <span x-text="secretCopied ? @js(__('Copied')) : @js(__('Copy'))">{{ __('Copy') }}</span>
                                        </button>
                                    </div>
                                    @if($pending2faUri)
                                        <a href="{{ $pending2faUri }}" class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-cyan-700 hover:underline">
                                            <i class="fas fa-arrow-up-right-from-square text-[10px]"></i>
                                            {{ __('Open in Authenticator app') }}
                                        </a>
                                    @endif
                                </div>

                                <form method="POST" action="{{ route('owner.profile.2fa.confirm') }}" novalidate class="flex flex-col sm:flex-row sm:items-end gap-2">
                                    @csrf
                                    <div class="flex-1">
                                        <label for="profile-2fa-code" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                            {{ __('6-Digit Verification Code') }} <span class="text-rose-500">*</span>
                                        </label>
                                        <input id="profile-2fa-code"
                                               name="code"
                                               type="text"
                                               inputmode="numeric"
                                               autocomplete="one-time-code"
                                               maxlength="6"
                                               placeholder="000000"
                                               required
                                               aria-required="true"
                                               class="w-full h-[34px] px-2.5 rounded-md border text-xs font-mono font-bold tracking-[0.25em] text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 @error('code') border-rose-500 @else border-slate-200 @enderror">
                                        @error('code')
                                            <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="submit" class="h-[34px] px-3.5 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold whitespace-nowrap cursor-pointer">
                                            {{ __('Activate 2FA') }}
                                        </button>
                                        <button type="submit"
                                                form="cancel-2fa-form"
                                                class="h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-xs font-semibold whitespace-nowrap cursor-pointer">
                                            {{ __('Cancel') }}
                                        </button>
                                    </div>
                                </form>
                                <form id="cancel-2fa-form" method="POST" action="{{ route('owner.profile.2fa.cancel') }}" class="hidden">
                                    @csrf
                                </form>
                            </div>
                        @endif

                        {{-- Disable / Reset Flow when Enabled --}}
                        @if($has2faEnabled)
                            <form method="POST" action="{{ route('owner.profile.2fa.disable') }}" novalidate class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-end gap-2">
                                @csrf
                                <div class="flex-1">
                                    <label for="two-factor-current-password" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                        {{ __('Current Password to Disable / Reset 2FA') }} <span class="text-rose-500">*</span>
                                    </label>
                                    <input id="two-factor-current-password"
                                           name="two_factor_current_password"
                                           type="password"
                                           autocomplete="current-password"
                                           required
                                           aria-required="true"
                                           placeholder="{{ __('Enter current password') }}"
                                           class="w-full h-[34px] px-2.5 rounded-md border text-xs text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 @error('two_factor_current_password') border-rose-500 @else border-slate-200 @enderror">
                                    @error('two_factor_current_password')
                                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <button type="submit" class="h-[34px] px-3.5 rounded-md bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold whitespace-nowrap cursor-pointer">
                                    <i class="fas fa-ban text-[10px] mr-1"></i>
                                    {{ __('Disable / Reset 2FA') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </section>
        </div>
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
                return;
            }
            this.removeAvatar = false;
            const reader = new FileReader();
            reader.onload = (e) => { this.previewUrl = e.target.result; };
            reader.readAsDataURL(file);
        }
    };
}
</script>
@endpush
