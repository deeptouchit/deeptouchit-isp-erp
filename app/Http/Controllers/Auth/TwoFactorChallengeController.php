<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Security\SecurityLogService;
use App\Services\Security\SecurityPolicyService;
use App\Services\Security\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class TwoFactorChallengeController extends Controller
{
    public function __construct(
        protected TwoFactorService $twoFactor,
        protected SecurityPolicyService $securityPolicy,
        protected SecurityLogService $securityLogService
    ) {}

    public function showChallenge(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('owner.login');
        }

        if (!$this->twoFactor->isRequiredFor($user) || $this->twoFactor->isSessionVerified($user) || $this->twoFactor->hasValidTrustedDevice($request, $user)) {
            return redirect($this->homeUrlFor($user));
        }

        $method = $this->twoFactor->methodFor($user);
        $setupSecret = null;
        $otpAuthUri = null;
        $otpMessage = null;

        if ($method === 'totp') {
            if (!$user->hasTwoFactorEnabled()) {
                $setupSecret = (string) session()->get(TwoFactorService::SESSION_PENDING_SECRET_KEY, '');
                if ($setupSecret === '') {
                    $setupSecret = $this->twoFactor->generateSecret();
                    session()->put(TwoFactorService::SESSION_PENDING_SECRET_KEY, $setupSecret);
                }
                $otpAuthUri = $this->twoFactor->getOtpAuthUri($user, $setupSecret);
            }
        } else {
            if (!session()->has(TwoFactorService::SESSION_OTP_KEY)) {
                $dispatch = $this->twoFactor->sendOtpChallenge($user, $method);
                $otpMessage = $dispatch['message'];
            }
        }

        return view('auth.two-factor-challenge', [
            'user' => $user,
            'method' => $method,
            'isSetup' => $method === 'totp' && !$user->hasTwoFactorEnabled(),
            'setupSecret' => $setupSecret,
            'otpAuthUri' => $otpAuthUri,
            'otpMessage' => $otpMessage,
            'trustedDays' => $this->twoFactor->trustedDeviceDays(),
        ]);
    }

    public function verify(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('owner.login');
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $method = $this->twoFactor->methodFor($user);
        $passed = false;

        if ($method === 'totp') {
            if ($user->hasTwoFactorEnabled()) {
                $secret = $this->twoFactor->getDecryptedSecret($user);
                $passed = $secret !== null && $this->twoFactor->verifyTotp($secret, $validated['code']);
            } else {
                $pendingSecret = (string) session()->get(TwoFactorService::SESSION_PENDING_SECRET_KEY, '');
                if ($pendingSecret !== '' && $this->twoFactor->verifyTotp($pendingSecret, $validated['code'])) {
                    $this->twoFactor->storeConfirmedSecret($user, $pendingSecret);
                    $passed = true;
                }
            }
        } else {
            $passed = $this->twoFactor->verifyOtpChallenge($user, $validated['code']);
        }

        if (!$passed) {
            try {
                $this->securityLogService->logSuspiciousAccess($request->path(), "Failed 2FA verification ({$method}) for user #{$user->id}");
            } catch (\Throwable) {
                // Non-blocking audit log.
            }

            return back()->withErrors(['code' => __('The verification code is invalid or expired.')]);
        }

        $this->twoFactor->markSessionVerified($user);

        try {
            $this->securityLogService->log(
                eventType: 'two_factor_verified',
                description: "User '{$user->email}' completed 2FA verification ({$method}).",
                severity: 'info',
                details: ['method' => $method],
                status: 'resolved'
            );
        } catch (\Throwable) {
            // Non-blocking audit log.
        }

        $target = session()->pull('two_factor_intended_url', $this->homeUrlFor($user));
        $response = redirect($target)->with('success', __('Two-factor verification completed.'));

        if ($request->boolean('trust_device')) {
            $cookie = $this->twoFactor->makeTrustedDeviceCookie($request, $user);
            if ($cookie) {
                $response->withCookie($cookie);
            }
        }

        return $response;
    }

    public function resend(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('owner.login');
        }

        $method = $this->twoFactor->methodFor($user);
        if ($method === 'totp') {
            return back()->with('status', __('Open your Authenticator app to get the current 6-digit code.'));
        }

        $dispatch = $this->twoFactor->sendOtpChallenge($user, $method);

        return back()->with($dispatch['sent'] ? 'status' : 'error', $dispatch['message']);
    }

    public function showPasswordExpired()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('owner.login');
        }

        if (!$this->twoFactor->isPasswordExpired($user)) {
            return redirect($this->homeUrlFor($user));
        }

        return view('auth.password-expired', [
            'user' => $user,
            'minLength' => $this->securityPolicy->minPasswordLength(),
        ]);
    }

    public function updateExpiredPassword(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('owner.login');
        }

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', $this->securityPolicy->passwordRule()],
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'password_changed_at' => now(),
        ])->save();

        try {
            $this->securityLogService->log(
                eventType: 'password_expired_updated',
                description: "User '{$user->email}' updated an expired password.",
                severity: 'info',
                status: 'resolved'
            );
        } catch (\Throwable) {
            // Non-blocking audit log.
        }

        return redirect($this->homeUrlFor($user))->with('success', __('Your password has been updated successfully.'));
    }

    private function homeUrlFor($user): string
    {
        if (method_exists($user, 'isOwner') && $user->isOwner()) {
            return route('owner.dashboard');
        }

        return route('tenant.dashboard');
    }
}
