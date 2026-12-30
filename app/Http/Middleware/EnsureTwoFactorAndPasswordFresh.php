<?php

namespace App\Http\Middleware;

use App\Services\Security\TwoFactorService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorAndPasswordFresh
{
    public function __construct(
        protected TwoFactorService $twoFactor
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return $next($request);
        }

        // Fast-path skip when neither feature is enabled in settings
        try {
            $enforce2fa = $this->twoFactor->isEnforcedForAdmins();
            $enforceExpiry = $this->twoFactor->isPasswordExpiryEnforced();
        } catch (\Throwable) {
            return $next($request);
        }

        $user = Auth::user();
        $requires2fa = ($enforce2fa && $this->twoFactor->isRequiredFor($user)) || $user->hasTwoFactorEnabled();

        if (!$requires2fa && !$enforceExpiry) {
            return $next($request);
        }

        if ($request->is(
            'security/2fa/*',
            'security/password-expired',
            'owner/login',
            'owner/logout',
            'admin/login',
            'logout',
            'locale/*',
            'up'
        )) {
            return $next($request);
        }

        if ($requires2fa) {
            if (!$this->twoFactor->isSessionVerified($user) && !$this->twoFactor->hasValidTrustedDevice($request, $user)) {
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => __('Two-factor verification is required.')], 423);
                }

                session()->put('two_factor_intended_url', $request->fullUrl());

                return redirect()->route('security.2fa.challenge');
            }
        }

        if ($enforceExpiry && $this->twoFactor->isPasswordExpired($user)) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('Your password has expired and must be updated.')], 423);
            }

            return redirect()->route('security.password.expired');
        }

        return $next($request);
    }
}
