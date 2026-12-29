<?php

namespace App\Http\Controllers\Tenant\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Services\Security\CaptchaService;
use App\Services\Security\SecurityLogService;
use App\Services\Security\SecurityPolicyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TenantAuthController extends Controller
{
    public function __construct(
        protected SecurityPolicyService $securityPolicy,
        protected SecurityLogService $securityLogService,
        protected CaptchaService $captcha
    ) {}
    /**
     * Display the Single Unified Portal Login Form.
     */
    public function showLoginForm(Request $request, ?string $slug = null)
    {
        // If already authenticated, intelligently redirect to appropriate dashboard
        if (Auth::check()) {
            $user = Auth::user();
            return redirect($this->getDashboardRedirectForUser($user));
        }

        $tenant = $request->attributes->get('resolved_tenant');
        if ($slug) {
            $tenant = Tenant::where('slug', strtolower($slug))->first();
        }
        return view('tenant.auth.login', [
            'tenant' => $tenant,
            'isTenantSpecific' => (bool) ($slug || $tenant),
        ]);
    }

    /**
     * Resolve the exact landing dashboard URL based on User Tier & Role.
     */
    public function getDashboardRedirectForUser($user): string
    {
        // 1. Platform Super Admin / Owner
        if ((method_exists($user, 'isOwner') && $user->isOwner()) || ($user->role ?? null) === 'owner') {
            return \Illuminate\Support\Facades\Route::has('owner.dashboard') ? route('owner.dashboard') : url('/owner/dashboard');
        }

        // 2. ISP & Sub-ISP Unified Portal -> https://somitysoft.com/admin/dashboard
        return \Illuminate\Support\Facades\Route::has('tenant.dashboard') ? route('tenant.dashboard') : url('/admin/dashboard');
    }

    /**
     * Handle an incoming Single Unified Portal authentication request.
     */
    public function login(Request $request, ?string $slug = null)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $captchaCheck = $this->captcha->verify($request, 'login');
        if (!$captchaCheck['ok']) {
            throw ValidationException::withMessages([$captchaCheck['field'] => $captchaCheck['message']]);
        }

        $this->ensureIsNotRateLimited($request);

        $loginInput = trim($credentials['email']);
        $password = $credentials['password'];
        $remember = $request->boolean('remember');
        $tenantScope = $request->attributes->get('resolved_tenant');

        if ($slug !== null) {
            $tenantScope = Tenant::where('slug', strtolower($slug))->firstOrFail();
        }

        $credential = static function (string $field) use ($loginInput, $password, $tenantScope): array {
            return array_filter([
                $field => $loginInput,
                'password' => $password,
                'tenant_id' => $tenantScope?->id,
            ], static fn ($value) => $value !== null);
        };

        // Multi-field credential checking (email, phone, mobile, staff_id, name)
        $authPassed = false;
        $loginField = 'email';

        if (filter_var($loginInput, FILTER_VALIDATE_EMAIL)) {
            $loginField = 'email';
            $authPassed = Auth::attempt($credential('email'), $remember);
        } else {
            // Try Phone
            if (Auth::attempt($credential('phone'), $remember)) {
                $authPassed = true;
                $loginField = 'phone';
            }
            // Try Mobile
            elseif (Auth::attempt($credential('mobile'), $remember)) {
                $authPassed = true;
                $loginField = 'mobile';
            }
            // Try Name/Username
            elseif (Auth::attempt($credential('name'), $remember)) {
                $authPassed = true;
                $loginField = 'name';
            }
            // Try Staff ID
            elseif (Auth::attempt($credential('staff_id'), $remember)) {
                $authPassed = true;
                $loginField = 'staff_id';
            }
        }

        if (!$authPassed) {
            RateLimiter::hit($this->throttleKey($request), $this->securityPolicy->lockoutDurationSeconds());
            $this->safeLogFailed($loginInput, 'Invalid tenant portal credentials');

            throw ValidationException::withMessages([
                'email' => 'আপনার দেওয়া লগইন তথ্য সঠিক নয়। ইমেইল/মোবাইল এবং পাসওয়ার্ড যাচাই করে পুনরায় চেষ্টা করুন।',
            ]);
        }

        $user = Auth::user();

        if ($tenantScope && (int) $user->tenant_id !== (int) $tenantScope->id) {
            Auth::logout();
            $this->safeLogFailed($loginInput, 'Tenant scope mismatch');
            throw ValidationException::withMessages([
                'email' => 'এই ISP-এর জন্য লগইন তথ্য সঠিক নয়।',
            ]);
        }

        // Check if user account itself is inactive
        if ($user->status !== 'active') {
            Auth::logout();
            $this->safeLogFailed($loginInput, 'Inactive user account');
            throw ValidationException::withMessages([
                'email' => 'আপনার ইউজার একাউন্টটি সাময়িকভাবে নিষ্ক্রিয় রয়েছে। অনুগ্রহ করে অ্যাডমিনের সাথে যোগাযোগ করুন।',
            ]);
        }

        $tenant = $user->tenant ?? ($user->tenant_id ? Tenant::find($user->tenant_id) : null);

        // Check if ISP Tenant Company is suspended
        if ($tenant && method_exists($tenant, 'isSuspended') && ($tenant->isSuspended() || $tenant->isSubscriptionExpired())) {
            RateLimiter::clear($this->throttleKey($request));
            $request->session()->regenerate();
            $this->securityPolicy->enforceSingleSession($user, $request->session()->getId());
            return redirect()->route('tenant.billing.suspended')->with('warning', 'আপনার আইএসপি কোম্পানির সাবস্ক্রিপশন সাময়িকভাবে স্থগিত রয়েছে। বিল পরিশোধ করুন।');
        }

        RateLimiter::clear($this->throttleKey($request));
        $request->session()->regenerate();
        $this->securityPolicy->enforceSingleSession($user, $request->session()->getId());

        // Record successful login in tenant activity logs
        try {
            if ($tenant) {
                TenantActivityLog::create([
                    'tenant_id' => $tenant->id,
                    'user_id' => $user->id,
                    'event_type' => 'user_login',
                    'description' => "User '{$user->name}' ({$user->role}) logged in successfully via single portal.",
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'metadata' => ['login_input' => $loginInput, 'login_field' => $loginField, 'role' => $user->role],
                ]);
            }
        } catch (\Throwable $e) {
            // Non-blocking log
        }

        $targetUrl = $this->getDashboardRedirectForUser($user);
        return redirect()->intended($targetUrl)->with('success', "স্বাগতম, {$user->name}!");
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('tenant.login')->with('success', 'আপনি সফলভাবে লগআউট হয়েছেন।');
    }

    /**
     * Ensure the login request is not rate limited.
     */
    protected function ensureIsNotRateLimited(Request $request): void
    {
        if (!RateLimiter::tooManyAttempts($this->throttleKey($request), $this->securityPolicy->maxLoginAttempts())) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey($request));
        $this->safeLogFailed((string) $request->input('email', ''), "Rate limited ({$seconds}s remaining)");

        throw ValidationException::withMessages([
            'email' => "অতিরিক্ত লগইন চেষ্টার কারণে সাময়িক ব্লক করা হয়েছে। অনুগ্রহ করে {$seconds} সেকেন্ড পর চেষ্টা করুন।",
        ]);
    }

    private function safeLogFailed(string $identifier, string $reason): void
    {
        try {
            $this->securityLogService->logAuthFailed($identifier, $reason);
        } catch (\Throwable) {
            // Non-blocking audit log.
        }
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    protected function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower($request->input('email')) . '|' . $request->ip());
    }
}
