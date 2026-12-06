@extends('customer-portal.layouts.app')

@section('title', __('Change password'))

@section('hero')
<div class="flex items-center justify-between gap-3 pb-1">
    <div class="min-w-0">
        <div class="flex items-center gap-2">
            @if(! (auth('customer')->user()?->force_password_change ?? false))
                <a href="{{ route('customer.portal.clean.profile', ['tenant' => $tenant->slug]) }}"
                   aria-label="{{ __('Back') }}"
                   class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 border border-white/25 text-white flex items-center justify-center transition flex-shrink-0">
                    <i class="fas fa-arrow-left text-xs"></i>
                </a>
            @endif
            <div class="min-w-0">
                <h2 class="text-lg sm:text-xl font-extrabold text-white tracking-tight truncate">{{ __('Change password') }}</h2>
                <p class="text-[11px] text-pink-100/95 truncate">{{ __('Password, 2FA and login activity') }}</p>
            </div>
        </div>
    </div>
    <div class="w-11 h-11 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center text-white flex-shrink-0 shadow-xs">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="11" width="18" height="11" rx="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
        </svg>
    </div>
</div>
@endsection

@section('content')
@php($hasValidEmail = !empty($customer?->email) && filter_var($customer->email, FILTER_VALIDATE_EMAIL))

<section class="space-y-3.5">
    @if(session('otp_status'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 shadow-xs flex items-center gap-2">
            <i class="fas fa-circle-check text-emerald-600"></i>
            <span>{{ session('otp_status') }}</span>
        </div>
    @endif

    @error('otp')
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-800 shadow-xs flex items-center gap-2">
            <i class="fas fa-circle-exclamation text-rose-600"></i>
            <span>{{ $message }}</span>
        </div>
    @enderror

    @if($requiresOtp)
        @if(!$hasValidEmail)
            <div role="alert" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 shadow-sm space-y-2.5">
                <div class="flex items-start gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-envelope-open-text text-xs"></i>
                    </span>
                    <div>
                        <p class="font-extrabold text-amber-950">{{ __('Email verification required') }}</p>
                        <p class="mt-0.5 text-[11.5px] leading-relaxed">{{ __('Please add a valid email address in your profile first before changing your password.') }}</p>
                    </div>
                </div>
                <a href="{{ route('customer.portal.clean.profile', ['tenant' => $tenant->slug]) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-[#d80e6e] hover:bg-[#b90b5d] px-3.5 py-2 text-xs font-bold text-white shadow-xs transition">
                    <i class="fas fa-user-pen text-[11px]"></i>
                    <span>{{ __('Update Email in Profile') }}</span>
                </a>
            </div>
        @else
            <div class="rounded-2xl bg-white border border-pink-100/90 p-4 shadow-md space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-pink-50 text-[#d80e6e] flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-envelope-circle-check text-sm"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-slate-900">{{ __('Check your email address') }}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ __('Please confirm this email is correct before requesting an OTP:') }}</p>
                            <p class="font-mono text-xs font-bold text-[#d80e6e] truncate mt-1">{{ $customer->email }}</p>
                        </div>
                    </div>
                    <a href="{{ route('customer.portal.clean.profile', ['tenant' => $tenant->slug]) }}"
                       class="rounded-full bg-pink-50 hover:bg-pink-100 border border-pink-200/80 px-2.5 py-1 text-[11px] font-bold text-[#d80e6e] whitespace-nowrap flex-shrink-0 transition">
                        {{ __('Change Email') }}
                    </a>
                </div>

                <form method="POST" action="{{ route('customer.portal.clean.password.otp', ['tenant' => $tenant->slug]) }}">
                    @csrf
                    <button type="submit"
                            class="w-full h-10 rounded-xl bg-[#fdebf4] hover:bg-[#fbd8ea] text-[#d80e6e] text-xs font-extrabold flex items-center justify-center gap-2 transition cursor-pointer">
                        <i class="fas fa-paper-plane text-[11px]"></i>
                        <span>{{ $otpActive ? __('Resend OTP') : __('Send OTP to Email') }}</span>
                    </button>
                </form>
            </div>
        @endif
    @endif

    <div class="rounded-2xl bg-white border border-pink-100/80 p-4 sm:p-5 shadow-sm">
        <div class="flex items-center gap-2 pb-3 mb-3.5 border-b border-pink-100/80">
            <span class="w-7 h-7 rounded-lg bg-pink-50 text-[#d80e6e] flex items-center justify-center text-xs">
                <i class="fas fa-key"></i>
            </span>
            <div>
                <h3 class="text-xs font-extrabold text-slate-900">{{ __('Change password') }}</h3>
                <p class="text-[10.5px] text-slate-500">{{ __('Set a new portal password before continuing.') }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('customer.portal.clean.password.update', ['tenant' => $tenant->slug]) }}" autocomplete="off" class="space-y-3">
            @csrf

            @if($requiresOtp)
                <div>
                    <label for="otp" class="block text-xs font-bold text-slate-700 mb-1">{{ __('Email OTP (6 digits)') }}</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                            <i class="fas fa-shield-halved text-xs"></i>
                        </span>
                        <input id="otp"
                               name="otp"
                               type="text"
                               inputmode="numeric"
                               pattern="[0-9]{6}"
                               maxlength="6"
                               required
                               readonly
                               onfocus="this.removeAttribute('readonly')"
                               autocomplete="off"
                               data-lpignore="true"
                               value="{{ old('otp') }}"
                               placeholder="••••••"
                               class="w-full h-10 pl-9 pr-3 rounded-xl border border-slate-200 bg-white focus:border-[#d80e6e] focus:ring-2 focus:ring-pink-100 text-sm font-mono tracking-[0.3em] text-slate-900 outline-none" />
                    </div>
                    @error('otp')<p role="alert" class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
            @endif

            <div>
                <label for="current_password" class="block text-xs font-bold text-slate-700 mb-1">{{ __('Current password') }}</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                        <i class="fas fa-lock text-xs"></i>
                    </span>
                    <input id="current_password"
                           name="current_password"
                           type="password"
                           required
                           autocomplete="current-password"
                           class="w-full h-10 pl-9 pr-10 rounded-xl border border-slate-200 bg-white focus:border-[#d80e6e] focus:ring-2 focus:ring-pink-100 text-sm text-slate-900 outline-none" />
                    <button type="button"
                            data-toggle-password="current_password"
                            aria-label="{{ __('Show password') }}"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#d80e6e] transition cursor-pointer">
                        <i class="fas fa-eye text-xs" data-eye-icon></i>
                    </button>
                </div>
                @error('current_password')<p role="alert" class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-slate-700 mb-1">{{ __('New password') }}</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                        <i class="fas fa-key text-xs"></i>
                    </span>
                    <input id="password"
                           name="password"
                           type="password"
                           required
                           minlength="6"
                           autocomplete="new-password"
                           class="w-full h-10 pl-9 pr-10 rounded-xl border border-slate-200 bg-white focus:border-[#d80e6e] focus:ring-2 focus:ring-pink-100 text-sm text-slate-900 outline-none" />
                    <button type="button"
                            data-toggle-password="password"
                            aria-label="{{ __('Show password') }}"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#d80e6e] transition cursor-pointer">
                        <i class="fas fa-eye text-xs" data-eye-icon></i>
                    </button>
                </div>
                <p class="mt-1 text-[11px] text-slate-500">{{ __('Use at least 6 characters.') }}</p>
                @error('password')<p role="alert" class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1">{{ __('Confirm password') }}</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                        <i class="fas fa-check-double text-xs"></i>
                    </span>
                    <input id="password_confirmation"
                           name="password_confirmation"
                           type="password"
                           required
                           minlength="6"
                           autocomplete="new-password"
                           class="w-full h-10 pl-9 pr-10 rounded-xl border border-slate-200 bg-white focus:border-[#d80e6e] focus:ring-2 focus:ring-pink-100 text-sm text-slate-900 outline-none" />
                    <button type="button"
                            data-toggle-password="password_confirmation"
                            aria-label="{{ __('Show password') }}"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#d80e6e] transition cursor-pointer">
                        <i class="fas fa-eye text-xs" data-eye-icon></i>
                    </button>
                </div>
            </div>

            <button type="submit"
                    {{ ($requiresOtp && !$hasValidEmail) ? 'disabled' : '' }}
                    class="w-full h-11 rounded-xl bg-gradient-to-r from-[#d80e6e] to-[#a9106b] hover:opacity-95 disabled:opacity-50 text-white text-xs font-extrabold shadow-sm transition cursor-pointer">
                {{ __('Save password') }}
            </button>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
            button.addEventListener('click', function () {
                var targetId = button.getAttribute('data-toggle-password');
                var input = document.getElementById(targetId);
                if (!input) return;

                var isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';

                var icon = button.querySelector('[data-eye-icon]');
                if (icon) {
                    icon.classList.toggle('fa-eye', !isPassword);
                    icon.classList.toggle('fa-eye-slash', isPassword);
                }
                button.setAttribute('aria-label', isPassword ? @json(__('Hide password')) : @json(__('Show password')));
            });
        });
    });
</script>
@endpush
