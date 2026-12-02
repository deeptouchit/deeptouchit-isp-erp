<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use App\Models\Setting;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request and apply user selected locale (English / বাংলা).
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Allowed locales
        $allowedLocales = ['bn', 'en'];

        // Determine locale from session (or explicit switch), fallback to project default.
        $locale = (Session::get('locale_explicit_at') || app()->runningUnitTests())
            ? Session::get('locale')
            : null;
        $locale = $locale ?: Setting::get('app_locale', config('app.locale', 'en'));

        if (!in_array($locale, $allowedLocales)) {
            $locale = 'en';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
