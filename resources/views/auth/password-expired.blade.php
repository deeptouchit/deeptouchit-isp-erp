@extends('layouts.base')

@section('title', __('Password Update Required'))

@section('body')
<div class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-lg border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/80 flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-md bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center shrink-0">
                <i class="fas fa-key text-sm" aria-hidden="true"></i>
            </span>
            <div>
                <h1 class="text-sm font-bold text-slate-800">{{ __('Password Expired') }}</h1>
                <p class="text-[11px] text-slate-500">{{ __('Please update your password to continue.') }}</p>
            </div>
        </div>

        <div class="p-5">
            <form action="{{ route('security.password.expired.update') }}" method="POST" novalidate class="space-y-3.5">
                @csrf

                <div>
                    <label for="current_password" class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('Current Password') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" id="current_password" name="current_password" autocomplete="current-password"
                           class="w-full h-[36px] px-3 rounded-md border @error('current_password') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-1 focus:ring-cyan-500">
                    @error('current_password')<p role="alert" class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('New Password') }} ({{ __('min :n chars', ['n' => $minLength]) }}) <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" id="password" name="password" autocomplete="new-password"
                           class="w-full h-[36px] px-3 rounded-md border @error('password') border-rose-500 @else border-slate-300 @enderror text-xs focus:outline-none focus:ring-1 focus:ring-cyan-500">
                    @error('password')<p role="alert" class="mt-1 text-[11px] text-rose-600 font-semibold">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-[11px] font-semibold text-slate-700 mb-1">
                        {{ __('Confirm New Password') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                           class="w-full h-[36px] px-3 rounded-md border border-slate-300 text-xs focus:outline-none focus:ring-1 focus:ring-cyan-500">
                </div>

                <button type="submit" class="w-full h-[38px] rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold transition cursor-pointer">
                    {{ __('Update Password & Continue') }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
