@extends('owner.layouts.app')

@section('page-title', 'Security Settings')

@section('content')
<div class="space-y-2.5">
    {{-- Compact Header Card (AGENTS.md §3) --}}
    <div class="bg-white rounded-md border border-slate-200/90 shadow-xs p-[5px] sm:px-3.5 sm:py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-7 h-7 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-shield-halved text-xs" aria-hidden="true"></i>
            </span>
            <h1 class="text-sm font-bold text-slate-800 whitespace-nowrap truncate">{{ __('Security Settings') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            <a href="{{ route('owner.security.audit-logs') }}" class="h-[32px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/80 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-list-check text-[10px]" aria-hidden="true"></i>
                <span>{{ __('Audit Logs') }}</span>
            </a>
            <a href="{{ route('owner.backup.index') }}" class="h-[32px] px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/80 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-database text-[10px]" aria-hidden="true"></i>
                <span>{{ __('Backups') }}</span>
            </a>
        </div>
    </div>

    {{-- Global KPI Cards (6 Dynamic Metrics, AGENTS.md §4) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        <x-owner.kpi-card title="SSL / HTTPS" :value="request()->isSecure() ? 'Encrypted' : 'HTTP'" icon="fa-lock" :theme="request()->isSecure() ? 'emerald' : 'amber'" value-class="!font-sans !text-[11px] !font-semibold" />
        <x-owner.kpi-card title="Rate Limiter" :value="($settings['max_login_attempts'] ?? '5') . ' / ' . ($settings['lockout_duration_minutes'] ?? '15') . 'm'" icon="fa-fire" theme="blue" />
        <x-owner.kpi-card title="2FA Policy" :value="($settings['enforce_2fa_admins'] ?? '0') === '1' ? 'Enforced' : 'Optional'" icon="fa-key" theme="cyan" value-class="!font-sans !text-[11px] !font-semibold" />
        <x-owner.kpi-card title="Audit Events" :value="number_format($totalLogsCount)" icon="fa-shield-halved" theme="slate" />
        <x-owner.kpi-card title="Warnings" :value="number_format($warningCount)" icon="fa-triangle-exclamation" theme="amber" />
        <x-owner.kpi-card title="Blocked" :value="number_format($blockedCount)" icon="fa-ban" theme="rose" />
    </div>

    <form action="{{ route('owner.security-backup.update') }}" method="POST" novalidate class="space-y-2.5">
        @csrf

        {{-- Row 1: Firewall & IP Access Policy --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-2.5">
            <div class="bg-white rounded-md border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-3.5 py-2 flex items-center justify-between bg-slate-50/70 border-b border-slate-200">
                    <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fas fa-ban text-rose-600 text-[11px]" aria-hidden="true"></i>
                        Brute-Force Protection
                    </span>
                    <span class="text-[10px] text-slate-400">Rate Limiting</span>
                </div>
                <div class="p-3.5 space-y-3 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Max Failed Attempts <span class="text-rose-500">*</span></label>
                            <input type="number" name="max_login_attempts" value="{{ old('max_login_attempts', $settings['max_login_attempts'] ?? '5') }}" aria-required="true" class="w-full h-[34px] px-2.5 rounded-md border @error('max_login_attempts') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs focus:ring-1 focus:ring-cyan-500 font-mono">
                            @error('max_login_attempts')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Lockout Duration (Min) <span class="text-rose-500">*</span></label>
                            <input type="number" name="lockout_duration_minutes" value="{{ old('lockout_duration_minutes', $settings['lockout_duration_minutes'] ?? '15') }}" aria-required="true" class="w-full h-[34px] px-2.5 rounded-md border @error('lockout_duration_minutes') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs focus:ring-1 focus:ring-cyan-500 font-mono">
                            @error('lockout_duration_minutes')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Session Timeout <span class="text-rose-500">*</span></label>
                            <select name="session_lifetime_minutes" aria-required="true" class="w-full h-[34px] px-2.5 rounded-md border @error('session_lifetime_minutes') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs focus:ring-1 focus:ring-cyan-500">
                                <option value="15" @selected((string) old('session_lifetime_minutes', $settings['session_lifetime_minutes'] ?? '120') === '15')>15 Minutes</option>
                                <option value="30" @selected((string) old('session_lifetime_minutes', $settings['session_lifetime_minutes'] ?? '120') === '30')>30 Minutes</option>
                                <option value="60" @selected((string) old('session_lifetime_minutes', $settings['session_lifetime_minutes'] ?? '120') === '60')>60 Minutes</option>
                                <option value="120" @selected((string) old('session_lifetime_minutes', $settings['session_lifetime_minutes'] ?? '120') === '120')>120 Minutes</option>
                            </select>
                            @error('session_lifetime_minutes')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Concurrent Session <span class="text-rose-500">*</span></label>
                            <select name="single_session_enforce" aria-required="true" class="w-full h-[34px] px-2.5 rounded-md border @error('single_session_enforce') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs focus:ring-1 focus:ring-cyan-500">
                                <option value="1" @selected((string) old('single_session_enforce', $settings['single_session_enforce'] ?? '0') === '1')>Single Session Only</option>
                                <option value="0" @selected((string) old('single_session_enforce', $settings['single_session_enforce'] ?? '0') === '0')>Multiple Sessions Allowed</option>
                            </select>
                            @error('single_session_enforce')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-md border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-3.5 py-2 flex items-center justify-between bg-slate-50/70 border-b border-slate-200">
                    <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fas fa-network-wired text-cyan-600 text-[11px]" aria-hidden="true"></i>
                        IP Whitelist &amp; Blacklist
                    </span>
                    <span class="text-[10px] text-cyan-700 font-mono">IP: {{ request()->ip() }}</span>
                </div>
                <div class="p-3.5 space-y-3 text-xs">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Allowed Owner IPs (Whitelist)</label>
                        <textarea name="owner_ip_whitelist" rows="2" placeholder="One IP/CIDR per line (leave blank to allow all)" class="w-full px-2.5 py-1.5 rounded-md border @error('owner_ip_whitelist') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-[11px] focus:ring-1 focus:ring-cyan-500 font-mono">{{ old('owner_ip_whitelist', $settings['owner_ip_whitelist'] ?? '') }}</textarea>
                        @error('owner_ip_whitelist')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Blocked IPs (Blacklist)</label>
                        <textarea name="banned_ip_list" rows="2" placeholder="One IP per line" class="w-full px-2.5 py-1.5 rounded-md border @error('banned_ip_list') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-[11px] focus:ring-1 focus:ring-rose-500 font-mono text-rose-700">{{ old('banned_ip_list', $settings['banned_ip_list'] ?? '') }}</textarea>
                        @error('banned_ip_list')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Row 2: 2FA & Password Policy --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-2.5">
            <div class="bg-white rounded-md border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-3.5 py-2 flex items-center justify-between bg-slate-50/70 border-b border-slate-200">
                    <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fas fa-key text-indigo-600 text-[11px]" aria-hidden="true"></i>
                        Two-Factor Authentication (2FA)
                    </span>
                    @if(($settings['enforce_2fa_admins'] ?? '0') === '1')
                        <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded-sm">Enforced: {{ strtoupper($settings['primary_2fa_method'] ?? 'totp') }}</span>
                    @else
                        <span class="text-[10px] font-semibold text-slate-500 bg-slate-100 border border-slate-200 px-1.5 py-0.5 rounded-sm">Optional</span>
                    @endif
                </div>
                <div class="p-3.5 space-y-3 text-xs">
                    <label class="flex items-start gap-2.5 p-2.5 bg-indigo-50/60 rounded-md border border-indigo-200 cursor-pointer">
                        <input type="checkbox" name="enforce_2fa_admins" value="1" @checked(old('enforce_2fa_admins', $settings['enforce_2fa_admins'] ?? '0') == '1') class="rounded-sm border-slate-300 text-indigo-600 focus:ring-indigo-500 mt-0.5">
                        <span class="font-semibold text-slate-800 text-[11px]">Enforce 2FA for Owner &amp; Admin Accounts</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Primary 2FA Method <span class="text-rose-500">*</span></label>
                            <select name="primary_2fa_method" aria-required="true" class="w-full h-[34px] px-2.5 rounded-md border @error('primary_2fa_method') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs focus:ring-1 focus:ring-cyan-500">
                                <option value="totp" @selected(old('primary_2fa_method', $settings['primary_2fa_method'] ?? 'totp') === 'totp')>Authenticator App (TOTP)</option>
                                <option value="sms" @selected(old('primary_2fa_method', $settings['primary_2fa_method'] ?? 'totp') === 'sms')>SMS OTP</option>
                                <option value="email" @selected(old('primary_2fa_method', $settings['primary_2fa_method'] ?? 'totp') === 'email')>Email Code</option>
                            </select>
                            @error('primary_2fa_method')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Trusted Device (Days) <span class="text-rose-500">*</span></label>
                            <input type="number" name="trusted_device_days" value="{{ old('trusted_device_days', $settings['trusted_device_days'] ?? '30') }}" aria-required="true" class="w-full h-[34px] px-2.5 rounded-md border @error('trusted_device_days') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs focus:ring-1 focus:ring-cyan-500 font-mono">
                            @error('trusted_device_days')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="pt-2 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-[11px] text-slate-500">
                        <span>{{ __('For personal 2FA setup or email verification, manage it from your profile.') }}</span>
                        <a href="{{ route('owner.profile.edit') }}#security-verification" class="font-semibold text-cyan-700 hover:underline whitespace-nowrap">
                            {{ __('My Profile Security') }} &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-md border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-3.5 py-2 flex items-center justify-between bg-slate-50/70 border-b border-slate-200">
                    <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fas fa-lock text-emerald-600 text-[11px]" aria-hidden="true"></i>
                        Password Policy
                    </span>
                    <span class="text-[10px] text-slate-400">Complexity Rules</span>
                </div>
                <div class="p-3.5 space-y-3 text-xs">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Minimum Password Length <span class="text-rose-500">*</span></label>
                        <select name="min_password_length" aria-required="true" class="w-full h-[34px] px-2.5 rounded-md border @error('min_password_length') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs focus:ring-1 focus:ring-cyan-500 font-mono">
                            <option value="8" @selected((string) old('min_password_length', $settings['min_password_length'] ?? '8') === '8')>8 Characters</option>
                            <option value="10" @selected((string) old('min_password_length', $settings['min_password_length'] ?? '8') === '10')>10 Characters</option>
                            <option value="12" @selected((string) old('min_password_length', $settings['min_password_length'] ?? '8') === '12')>12 Characters</option>
                        </select>
                        @error('min_password_length')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="space-y-2 pt-2 border-t border-slate-100">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="require_mixed_case" value="1" @checked(old('require_mixed_case', $settings['require_mixed_case'] ?? '1') == '1') class="rounded-sm border-slate-300 text-cyan-600 focus:ring-cyan-500">
                            <span class="text-[11px] text-slate-700 font-medium">Require uppercase and lowercase letters</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="require_numbers_symbols" value="1" @checked(old('require_numbers_symbols', $settings['require_numbers_symbols'] ?? '1') == '1') class="rounded-sm border-slate-300 text-cyan-600 focus:ring-cyan-500">
                            <span class="text-[11px] text-slate-700 font-medium">Require numbers and special symbols</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="force_password_expiry" value="1" @checked(old('force_password_expiry', $settings['force_password_expiry'] ?? '0') == '1') class="rounded-sm border-slate-300 text-cyan-600 focus:ring-cyan-500">
                            <span class="text-[11px] text-slate-700 font-medium">Prompt users to change password every 90 days</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        {{-- Row 3: Bot Defense --}}
        <div class="bg-white rounded-md border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-3.5 py-2 flex items-center justify-between bg-slate-50/70 border-b border-slate-200">
                <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fas fa-robot text-purple-600 text-[11px]" aria-hidden="true"></i>
                    Bot Defense (reCAPTCHA / Turnstile)
                </span>
                @php $captchaProvider = $settings['captcha_provider'] ?? 'disabled'; @endphp
                @if($captchaProvider === 'disabled')
                    <span class="text-[10px] font-semibold text-slate-500 bg-slate-100 border border-slate-200 px-1.5 py-0.5 rounded-sm">Disabled</span>
                @else
                    <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded-sm">Active: {{ str_replace('_', ' ', ucfirst($captchaProvider)) }}</span>
                @endif
            </div>
            <div class="p-3.5 space-y-3 text-xs">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Captcha Provider <span class="text-rose-500">*</span></label>
                        <select name="captcha_provider" aria-required="true" class="w-full h-[34px] px-2.5 rounded-md border @error('captcha_provider') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs focus:ring-1 focus:ring-cyan-500">
                            <option value="disabled" @selected(old('captcha_provider', $settings['captcha_provider'] ?? 'disabled') === 'disabled')>Disabled</option>
                            <option value="recaptcha_v3" @selected(old('captcha_provider', $settings['captcha_provider'] ?? 'disabled') === 'recaptcha_v3')>Google reCAPTCHA v3</option>
                            <option value="cloudflare_turnstile" @selected(old('captcha_provider', $settings['captcha_provider'] ?? 'disabled') === 'cloudflare_turnstile')>Cloudflare Turnstile</option>
                            <option value="internal_math" @selected(old('captcha_provider', $settings['captcha_provider'] ?? 'disabled') === 'internal_math')>Internal Math Challenge</option>
                        </select>
                        @error('captcha_provider')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Minimum Score <span class="text-rose-500">*</span></label>
                        <select name="recaptcha_min_score" aria-required="true" class="w-full h-[34px] px-2.5 rounded-md border @error('recaptcha_min_score') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs focus:ring-1 focus:ring-cyan-500 font-mono">
                            <option value="0.3" @selected((string) old('recaptcha_min_score', $settings['recaptcha_min_score'] ?? '0.5') === '0.3')>0.3 (Relaxed)</option>
                            <option value="0.5" @selected((string) old('recaptcha_min_score', $settings['recaptcha_min_score'] ?? '0.5') === '0.5')>0.5 (Standard)</option>
                            <option value="0.7" @selected((string) old('recaptcha_min_score', $settings['recaptcha_min_score'] ?? '0.5') === '0.7')>0.7 (Strict)</option>
                        </select>
                        @error('recaptcha_min_score')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Site Key (Public)</label>
                        <input type="text" name="recaptcha_site_key" value="{{ old('recaptcha_site_key', $settings['recaptcha_site_key'] ?? '') }}" placeholder="Public site key" class="w-full h-[34px] px-2.5 rounded-md border @error('recaptcha_site_key') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs focus:ring-1 focus:ring-cyan-500 font-mono">
                        @error('recaptcha_site_key')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Secret Key (Private)</label>
                        <input type="password" name="recaptcha_secret_key" value="" autocomplete="new-password" placeholder="Leave blank to keep saved" class="w-full h-[34px] px-2.5 rounded-md border @error('recaptcha_secret_key') border-rose-500 @else border-slate-200 @enderror bg-slate-50 focus:bg-white text-xs focus:ring-1 focus:ring-cyan-500 font-mono">
                        @error('recaptcha_secret_key')<p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-2 border-t border-slate-100 text-[11px] text-slate-600">
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="captcha_on_login" value="1" @checked(old('captcha_on_login', $settings['captcha_on_login'] ?? '1') == '1') class="rounded-sm text-cyan-600">
                        <span>Owner &amp; Admin Login</span>
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="captcha_on_register" value="1" @checked(old('captcha_on_register', $settings['captcha_on_register'] ?? '1') == '1') class="rounded-sm text-cyan-600">
                        <span>New Tenant Sign-Up</span>
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="captcha_on_password_reset" value="1" @checked(old('captcha_on_password_reset', $settings['captcha_on_password_reset'] ?? '1') == '1') class="rounded-sm text-cyan-600">
                        <span>Password Reset Forms</span>
                    </label>
                </div>
            </div>
        </div>

        {{-- Unified Footer Save Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white px-3.5 py-2.5 rounded-md border border-slate-200/90 shadow-xs">
            <span class="text-[11px] text-slate-500">
                <i class="fas fa-circle-info text-cyan-600 mr-1" aria-hidden="true"></i>
                Leave secret keys blank to keep existing saved credentials.
            </span>
            <button type="submit" class="h-[34px] px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-md text-xs font-semibold shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                <i class="fas fa-save text-[11px]" aria-hidden="true"></i>
                <span>Save Security Settings</span>
            </button>
        </div>
    </form>
</div>
@endsection
