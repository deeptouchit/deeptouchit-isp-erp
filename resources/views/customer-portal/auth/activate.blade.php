<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="referrer" content="no-referrer"><title>{{ __('Set portal password') }}</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
<main class="w-full max-w-sm rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
    <h1 class="text-lg font-bold">{{ __('Set portal password') }}</h1>
    <form method="POST" action="{{ request()->fullUrl() }}" class="mt-4 space-y-4">
        @csrf
        <div><label for="password" class="block text-sm font-medium">{{ __('New password') }}</label><input id="password" name="password" type="password" required minlength="12" autocomplete="new-password" class="mt-1 h-10 w-full rounded-md border border-slate-300 px-3">@error('password')<p role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="password_confirmation" class="block text-sm font-medium">{{ __('Confirm password') }}</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="mt-1 h-10 w-full rounded-md border border-slate-300 px-3"></div>
        <button class="h-10 w-full rounded-md bg-cyan-700 font-semibold text-white">{{ __('Save password') }}</button>
    </form>
</main>
</body></html>
