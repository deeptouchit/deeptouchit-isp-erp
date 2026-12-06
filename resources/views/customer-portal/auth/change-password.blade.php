<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Change password') }} - {{ $tenant->company_name ?? $tenant->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#fdf7fb] flex items-center justify-center p-4">
<main class="w-full max-w-sm bg-white rounded-2xl border border-pink-100 shadow-md p-5">
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-pink-50 text-[#d80e6e] flex items-center justify-center text-sm font-bold">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </span>
            <div>
                <h1 class="text-base font-extrabold text-slate-900 leading-tight">{{ __('Change password') }}</h1>
                <p class="text-[11px] text-slate-500">{{ $tenant->company_name ?? $tenant->name }}</p>
            </div>
        </div>
        @if(! (auth('customer')->user()?->must_change_password ?? false))
            <a href="{{ route('customer.portal.clean.profile', ['tenant' => $tenant->slug]) }}"
               class="inline-flex items-center gap-1 rounded-full bg-pink-50 hover:bg-pink-100 border border-pink-200/80 px-3 py-1 text-[11px] font-bold text-[#d80e6e] transition">
                <span>{{ __('Back') }}</span>
            </a>
        @endif
    </div>
    @php($hasValidEmail = !empty($customer?->email) && filter_var($customer->email, FILTER_VALIDATE_EMAIL))

    <p class="mt-2.5 text-xs text-slate-600">{{ __('Set a new portal password before continuing.') }}</p>

    @if(session('otp_status'))
        <div role="status" class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-800">
            {{ session('otp_status') }}
        </div>
    @endif

    @if($requiresOtp)
        @if(!$hasValidEmail)
            <div role="alert" class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 space-y-2">
                <p class="font-bold">{{ __('Email verification required') }}</p>
                <p>{{ __('Please add a valid email address in your profile first before changing your password.') }}</p>
                <a href="{{ route('customer.portal.clean.profile', ['tenant' => $tenant->slug]) }}"
                   class="inline-flex items-center gap-1 rounded-lg bg-[#d80e6e] hover:bg-[#b90b5d] px-3 py-1.5 text-[11px] font-bold text-white transition">
                    <span>{{ __('Update Email in Profile') }}</span>
                </a>
            </div>
        @else
            <div class="mt-3 rounded-xl border border-pink-100 bg-pink-50/50 p-3 text-xs space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-bold text-slate-800">{{ __('Check your email address') }}</p>
                        <p class="text-[11px] text-slate-600 mt-0.5">{{ __('Please confirm this email is correct before requesting an OTP:') }}</p>
                        <p class="font-mono font-bold text-[#d80e6e] truncate mt-1">{{ $customer->email }}</p>
                    </div>
                    <a href="{{ route('customer.portal.clean.profile', ['tenant' => $tenant->slug]) }}"
                       class="text-[11px] font-bold text-[#d80e6e] hover:underline whitespace-nowrap flex-shrink-0">
                        {{ __('Change Email') }}
                    </a>
                </div>
                <form method="POST" action="{{ route('customer.portal.clean.password.otp', ['tenant' => $tenant->slug]) }}">
                    @csrf
                    <button type="submit"
                            class="w-full h-9 rounded-lg bg-white hover:bg-pink-100/70 border border-pink-200 text-[#d80e6e] text-xs font-bold transition cursor-pointer">
                        {{ $otpActive ? __('Resend OTP') : __('Send OTP to Email') }}
                    </button>
                </form>
            </div>
        @endif
    @endif

    <form method="POST" action="{{ route('customer.portal.clean.password.update', ['tenant' => $tenant->slug]) }}" class="mt-4 space-y-3.5">
        @csrf
        @if($requiresOtp)
            <div>
                <label for="otp" class="block text-xs font-bold text-slate-700">{{ __('Email OTP (6 digits)') }}</label>
                <input id="otp"
                       name="otp"
                       type="text"
                       inputmode="numeric"
                       pattern="[0-9]{6}"
                       maxlength="6"
                       required
                       autocomplete="one-time-code"
                       value="{{ old('otp') }}"
                       placeholder="123456"
                       class="mt-1 w-full h-10 px-3 rounded-lg border border-slate-200 focus:border-[#d80e6e] focus:ring-2 focus:ring-pink-100 text-sm font-mono tracking-widest outline-none">
                @error('otp')<p role="alert" class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
        @endif
        <div>
            <label for="current_password" class="block text-xs font-bold text-slate-700">{{ __('Current password') }}</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="mt-1 w-full h-10 px-3 rounded-lg border border-slate-200 focus:border-[#d80e6e] focus:ring-2 focus:ring-pink-100 text-sm outline-none">
            @error('current_password')<p role="alert" class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="block text-xs font-bold text-slate-700">{{ __('New password') }}</label>
            <input id="password" name="password" type="password" required minlength="12" autocomplete="new-password" class="mt-1 w-full h-10 px-3 rounded-lg border border-slate-200 focus:border-[#d80e6e] focus:ring-2 focus:ring-pink-100 text-sm outline-none">
            <p class="mt-1 text-[11px] text-slate-500">{{ __('Use at least 12 characters.') }}</p>
            @error('password')<p role="alert" class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="block text-xs font-bold text-slate-700">{{ __('Confirm password') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="mt-1 w-full h-10 px-3 rounded-lg border border-slate-200 focus:border-[#d80e6e] focus:ring-2 focus:ring-pink-100 text-sm outline-none">
        </div>
        <button {{ ($requiresOtp && !$hasValidEmail) ? 'disabled' : '' }}
                class="w-full h-10 rounded-xl bg-[#d80e6e] hover:bg-[#b90b5d] disabled:opacity-50 text-white text-xs font-extrabold shadow-xs transition cursor-pointer">{{ __('Save password') }}</button>
    </form>
    <form method="POST" action="{{ route('customer.portal.logout', ['tenant' => $tenant->slug]) }}" class="mt-2.5">@csrf<button class="w-full h-10 rounded-xl bg-[#fdebf4] hover:bg-[#fbd8ea] text-[#d80e6e] text-xs font-extrabold transition cursor-pointer">{{ __('Sign out') }}</button></form>
</main>
</body>
</html>
