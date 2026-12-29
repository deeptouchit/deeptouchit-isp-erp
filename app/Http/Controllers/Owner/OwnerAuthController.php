<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\Security\CaptchaService;
use App\Services\Security\SecurityLogService;
use App\Services\Security\SecurityPolicyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OwnerAuthController extends Controller
{
    public function __construct(
        protected SecurityPolicyService $securityPolicy,
        protected SecurityLogService $securityLogService,
        protected CaptchaService $captcha
    ) {}

    public function showLoginForm()
    {
        if (Auth::check() && Auth::user()->isOwner()) {
            return redirect()->route('owner.dashboard');
        }
        return view('owner.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $captchaCheck = $this->captcha->verify($request, 'login');
        if (!$captchaCheck['ok']) {
            return back()->withErrors([$captchaCheck['field'] => $captchaCheck['message']])->onlyInput('email');
        }

        $credentials['email'] = Str::lower(trim($credentials['email']));

        $key = 'owner-login:'.$credentials['email'].'|'.$request->ip();
        $maxAttempts = $this->securityPolicy->maxLoginAttempts();
        $decaySeconds = $this->securityPolicy->lockoutDurationSeconds();

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($key);
            $this->safeLogFailed($credentials['email'], "Rate limited ({$seconds}s remaining)");
            throw ValidationException::withMessages(['email' => __('auth.throttle', ['seconds' => $seconds, 'minutes' => (int) ceil($seconds / 60)])]);
        }
        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();
            if (!$user->isOwner() || $user->status !== 'active') {
                RateLimiter::hit($key, $decaySeconds);
                $this->safeLogFailed($credentials['email'], 'Insufficient role or inactive account');
                Auth::logout();
                return back()->withErrors([
                    'email' => 'Access denied. You do not have SaaS Platform Owner permissions.',
                ])->onlyInput('email');
            }

            RateLimiter::clear($key);
            $request->session()->regenerate();
            $this->securityPolicy->enforceSingleSession($user, $request->session()->getId());

            return redirect()->intended(route('owner.dashboard'))->with('success', 'Welcome! Successfully logged in to the SaaS Owner Console.');
        }

        RateLimiter::hit($key, $decaySeconds);
        $this->safeLogFailed($credentials['email'], 'Invalid credentials');

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    private function safeLogFailed(string $email, string $reason): void
    {
        try {
            $this->securityLogService->logAuthFailed($email, $reason);
        } catch (\Throwable) {
            // Non-blocking audit log.
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('owner.login')->with('success', 'You have been logged out successfully.');
    }
}
