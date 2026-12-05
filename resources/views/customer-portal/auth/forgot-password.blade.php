<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('Forgot password?') }}</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
<main class="w-full max-w-sm rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
    <h1 class="text-lg font-bold">{{ __('Forgot password?') }}</h1>
    <p class="mt-2 text-sm text-slate-600">{{ __('Enter your verified email address to receive a reset link.') }}</p>
    @if(session('status'))<p role="status" class="mt-3 text-sm text-green-700">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('customer.portal.clean.recovery.send', ['tenant' => $tenant->slug]) }}" class="mt-4 space-y-4">
        @csrf
        <div><label for="email" class="block text-sm font-medium">{{ __('Email address') }}</label><input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="190" required autocomplete="email" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" aria-describedby="email_error" class="mt-1 h-10 w-full rounded-md border border-slate-300 px-3 focus:border-cyan-600 focus:outline-none focus:ring-2 focus:ring-cyan-500/30">@error('email')<p id="email_error" role="alert" class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
        <button type="submit" class="h-10 w-full rounded-md bg-cyan-700 font-semibold text-white focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2">{{ __('Send reset link') }}</button>
    </form>
    <a href="{{ route('customer.portal.clean.login', ['tenant' => $tenant->slug]) }}" class="mt-4 block text-center text-sm text-cyan-700 underline">{{ __('Back to sign in') }}</a>
</main>
</body></html>
