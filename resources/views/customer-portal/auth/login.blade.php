<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('Customer Login') }} - {{ $tenant->company_name ?? $tenant->name }}</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
<main class="w-full max-w-sm bg-white rounded-2xl border border-slate-200 shadow-xl p-5">
    @if(session('status'))<p role="status" class="mb-3 text-sm text-green-700">{{ session('status') }}</p>@endif
    <div class="text-center mb-5"><h1 class="text-lg font-bold text-slate-900">{{ $tenant->company_name ?? $tenant->name }}</h1><p class="text-xs text-slate-500">Customer Portal</p></div>
    <form method="POST" action="{{ route('customer.portal.clean.login.submit', ['tenant' => $tenant->slug]) }}" class="space-y-3">
        @csrf
        <div><label for="login_identifier" class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Customer ID or Email') }}</label><input id="login_identifier" name="login_identifier" value="{{ old('login_identifier') }}" required autocomplete="username" aria-invalid="{{ $errors->has('login_identifier') ? 'true' : 'false' }}" aria-describedby="login_identifier_error" class="w-full h-10 px-3 rounded-lg border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-500/30"></div>
        <div><label for="password" class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Portal Password') }}</label><input id="password" type="password" name="password" required autocomplete="current-password" class="w-full h-10 px-3 rounded-lg border border-slate-200 bg-slate-50 text-sm focus:bg-white focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-500/30"></div>
        @error('login_identifier')<p id="login_identifier_error" role="alert" class="text-xs text-rose-700">{{ $message }}</p>@enderror
        <button type="submit" class="w-full h-10 rounded-lg bg-cyan-700 hover:bg-cyan-800 text-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2">{{ __('Sign in') }}</button>
    </form>
    <a href="{{ route('customer.portal.clean.recovery.request', ['tenant' => $tenant->slug]) }}" class="mt-4 block text-center text-sm text-cyan-700 underline">{{ __('Forgot password?') }}</a>
</main>
</body></html>
