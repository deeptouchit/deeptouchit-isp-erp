@extends('layouts.base')

@section('title', __('Two-Factor Verification'))

@section('body')
<div class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-lg border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/80 flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-md bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center shrink-0">
                <i class="fas fa-shield-halved text-sm" aria-hidden="true"></i>
            </span>
            <div>
                <h1 class="text-sm font-bold text-slate-800">{{ $isSetup ? __('Set Up Authenticator App') : __('Two-Factor Verification') }}</h1>
                <p class="text-[11px] text-slate-500">{{ $user->email }}</p>
            </div>
        </div>

        <div class="p-5 space-y-4">
            @if(!empty($otpMessage) || session('status'))
                <div role="status" class="p-2.5 rounded-md border border-cyan-200 bg-cyan-50 text-cyan-800 text-xs">
                    {{ session('status') ?: $otpMessage }}
                </div>
            @endif
            @if(session('error'))
                <div role="alert" class="p-2.5 rounded-md border border-rose-200 bg-rose-50 text-rose-700 text-xs">
                    {{ session('error') }}
                </div>
            @endif

            @if($isSetup && $setupSecret)
                <div class="space-y-2 p-3 rounded-md border border-slate-200 bg-slate-50">
                    <p class="text-[11px] text-slate-700 font-medium">
                        {{ __('Add this secret key to Google Authenticator, Authy, or Microsoft Authenticator, then enter the 6-digit code below:') }}
                    </p>
                    <div class="flex items-center gap-2">
                        <code id="totp-secret-val" class="flex-1 px-2.5 py-2 rounded-md bg-white border border-slate-300 text-xs font-mono font-bold tracking-widest text-slate-900 select-all">{{ $setupSecret }}</code>
                        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('totp-secret-val').textContent.trim())" class="h-[34px] px-2.5 rounded-md bg-white hover:bg-slate-100 border border-slate-300 text-[11px] font-semibold text-slate-700 cursor-pointer">
                            {{ __('Copy') }}
                        </button>
                    </div>
                    @if($otpAuthUri)
                        <a href="{{ $otpAuthUri }}" class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-cyan-700 hover:underline">
                            <i class="fas fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i>
                            {{ __('Open in Authenticator app') }}
                        </a>
                    @endif
                </div>
            @else
                <p class="text-xs text-slate-600">
                    @if($method === 'totp')
                        {{ __('Enter the 6-digit code from your Authenticator app to continue.') }}
                    @elseif($method === 'sms')
                        {{ __('Enter the 6-digit verification code sent to your mobile number.') }}
                    @else
                        {{ __('Enter the 6-digit verification code sent to your email address.') }}
                    @endif
                </p>
            @endif

            <form action="{{ route('security.2fa.verify') }}" method="POST" novalidate class="space-y-3.5">
                @csrf
                <div>
                    <label for="code" class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('6-Digit Verification Code') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           id="code"
                           name="code"
                           inputmode="numeric"
                           autocomplete="one-time-code"
                           maxlength="6"
                           autofocus
                           placeholder="000000"
                           class="w-full h-[40px] px-3 rounded-md border @error('code') border-rose-500 bg-rose-50/30 @else border-slate-300 bg-white @enderror text-center text-base font-mono font-bold tracking-[0.35em] text-slate-900 focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500">
                    @error('code')
                        <p role="alert" class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p>
                    @enderror
                </div>

                @if(($trustedDays ?? 0) > 0)
                    <label class="flex items-center gap-2 cursor-pointer text-[11px] text-slate-600">
                        <input type="checkbox" name="trust_device" value="1" class="rounded-sm border-slate-300 text-cyan-600 focus:ring-cyan-500">
                        <span>{{ __('Trust this device for :days days', ['days' => $trustedDays]) }}</span>
                    </label>
                @endif

                <button type="submit" class="w-full h-[38px] rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold transition cursor-pointer">
                    {{ $isSetup ? __('Activate & Continue') : __('Verify & Continue') }}
                </button>
            </form>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-[11px]">
                @if($method !== 'totp')
                    <form action="{{ route('security.2fa.resend') }}" method="POST">
                        @csrf
                        <button type="submit" class="font-semibold text-cyan-700 hover:underline cursor-pointer">{{ __('Resend Code') }}</button>
                    </form>
                @else
                    <span class="text-slate-400">{{ __('TOTP (RFC 6238)') }}</span>
                @endif

                <form action="{{ method_exists($user, 'isOwner') && $user->isOwner() ? route('owner.logout') : route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="font-semibold text-slate-500 hover:text-rose-600 cursor-pointer">{{ __('Sign out') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
