<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Change password') }} - {{ $tenant->company_name ?? $tenant->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
<main class="w-full max-w-sm bg-white rounded-lg border border-slate-200 shadow-sm p-5">
    <h1 class="text-lg font-bold text-slate-900">{{ __('Change password') }}</h1>
    <p class="mt-1 text-sm text-slate-600">{{ __('Set a new portal password before continuing.') }}</p>
    <form method="POST" action="{{ route('customer.portal.clean.password.update', ['tenant' => $tenant->slug]) }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <label for="current_password" class="block text-sm font-medium">{{ __('Current password') }}</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="mt-1 w-full h-10 px-3 rounded-md border border-slate-300">
            @error('current_password')<p role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="block text-sm font-medium">{{ __('New password') }}</label>
            <input id="password" name="password" type="password" required minlength="12" autocomplete="new-password" class="mt-1 w-full h-10 px-3 rounded-md border border-slate-300">
            <p class="mt-1 text-xs text-slate-600">{{ __('Use at least 12 characters.') }}</p>
            @error('password')<p role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-medium">{{ __('Confirm password') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="mt-1 w-full h-10 px-3 rounded-md border border-slate-300">
        </div>
        <button class="w-full h-10 rounded-md bg-cyan-700 text-white font-semibold">{{ __('Save password') }}</button>
    </form>
    <form method="POST" action="{{ route('customer.portal.logout', ['tenant' => $tenant->slug]) }}" class="mt-3">@csrf<button class="w-full h-10 rounded-md border border-slate-300">{{ __('Sign out') }}</button></form>
</main>
</body>
</html>
