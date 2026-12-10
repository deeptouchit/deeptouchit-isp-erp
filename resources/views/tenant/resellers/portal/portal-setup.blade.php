<!doctype html>
<html lang="{{ app()->getLocale() }}">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="no-referrer">
<title>{{ __('Set reseller portal password') }}</title>
<main>
    <h1>{{ __('Set reseller portal password') }}</h1>
    <form method="POST">
        @csrf
        <p><label>{{ __('Password') }} <input type="password" name="password" autocomplete="new-password" required minlength="12"></label></p>
        <p><label>{{ __('Confirm Password') }} <input type="password" name="password_confirmation" autocomplete="new-password" required minlength="12"></label></p>
        @error('password') <p role="alert">{{ $message }}</p> @enderror
        <button type="submit">{{ __('Save Password') }}</button>
    </form>
</main>
</html>
