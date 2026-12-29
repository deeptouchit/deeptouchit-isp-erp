<?php

namespace App\Http\Controllers;

use App\Models\SaasPlan;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TrialRegistration;
use App\Models\User;
use App\Services\SmsService;
use App\Services\Tenant\TenantProvisioningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PublicTrialController extends Controller
{
    private const RESERVED_SLUGS = [
        'owner', 'admin', 'api', 'app', 'www', 'mail', 'billing', 'payment',
        'plans', 'login', 'register', 'support', 'customer', 'reseller',
        'webhooks', 'up', 'storage', 'assets', 'build', 'cdn', 'ftp',
        'smtp', 'cpanel', 'webmail', 'localhost', 'root', 'system',
    ];

    public function showForm(string $plan)
    {
        $planModel = $this->resolveActivePlan($plan);

        return view('plans.trial', ['plan' => $planModel]);
    }

    public function sendOtp(Request $request, string $plan)
    {
        $planModel = $this->resolveActivePlan($plan);

        $request->merge([
            'slug' => Str::lower(trim((string) $request->input('slug'))),
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $captchaCheck = app(\App\Services\Security\CaptchaService::class)->verify($request, 'register');
        if (!$captchaCheck['ok']) {
            return back()->withErrors([$captchaCheck['field'] => $captchaCheck['message']])->withInput($request->except(['password', 'password_confirmation']));
        }

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'admin_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'slug' => [
                'required',
                'string',
                'alpha_dash',
                'min:3',
                'max:50',
                Rule::notIn(self::RESERVED_SLUGS),
                'unique:tenants,slug',
            ],
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
            'password' => ['required', 'string', app(\App\Services\Security\SecurityPolicyService::class)->passwordRule(), 'confirmed'],
        ]);

        $normalizedPhone = $this->normalizePhone($validated['phone']);
        if (strlen($normalizedPhone) < 10) {
            return back()->withErrors(['phone' => 'অনুগ্রহ করে একটি সঠিক মোবাইল নম্বর দিন।'])->withInput();
        }

        if ($this->hasExistingIdentity($validated['email'], $normalizedPhone)) {
            return back()->withErrors([
                'email' => 'এই ইমেইল অথবা মোবাইল নম্বর দিয়ে ইতিমধ্যে একটি অ্যাকাউন্ট বা ফ্রি ট্রায়াল নেওয়া হয়েছে।',
            ])->withInput();
        }

        $otp = (string) random_int(100000, 999999);
        $brandName = trim((string) Setting::get('app_name', config('app.name', 'ISP Software'))) ?: 'ISP Software';

        $registration = TrialRegistration::create([
            'saas_plan_id' => $planModel->id,
            'company_name' => $validated['company_name'],
            'admin_name' => $validated['admin_name'],
            'email' => $validated['email'],
            'normalized_phone' => $normalizedPhone,
            'slug' => $validated['slug'],
            'billing_cycle' => $validated['billing_cycle'],
            'password_hash' => Hash::make($validated['password']),
            'otp_hash' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10),
            'otp_attempts' => 0,
            'otp_sent_at' => now(),
            'otp_resend_count' => 0,
            'status' => 'pending_otp',
            'ip_address' => $request->ip(),
        ]);

        SmsService::send(
            $normalizedPhone,
            "Your {$brandName} trial verification OTP is {$otp}. Valid for 10 minutes.",
            platform: true
        );

        $request->session()->put('trial_registration_id', $registration->id);

        return redirect()->route('plans.trial.otp')->with('success', 'আপনার মোবাইল নম্বরে ৬ সংখ্যার OTP পাঠানো হয়েছে।');
    }

    public function showOtpForm(Request $request)
    {
        $registrationId = $request->session()->get('trial_registration_id');
        if (!$registrationId) {
            return redirect()->route('plans.index')->with('error', 'ট্রায়াল রেজিস্ট্রেশন সেশন পাওয়া যায়নি।');
        }

        $registration = TrialRegistration::with('plan')->find($registrationId);
        if (!$registration || $registration->status !== 'pending_otp') {
            return redirect()->route('plans.index')->with('error', 'এই রেজিস্ট্রেশনটি ইতিমধ্যে সম্পন্ন বা মেয়াদোত্তীর্ণ হয়েছে।');
        }

        return view('plans.trial-otp', compact('registration'));
    }

    public function resendOtp(Request $request)
    {
        $registrationId = $request->session()->get('trial_registration_id');
        $registration = $registrationId ? TrialRegistration::find($registrationId) : null;

        if (!$registration || $registration->status !== 'pending_otp') {
            return redirect()->route('plans.index')->with('error', 'অবৈধ ট্রায়াল সেশন।');
        }

        if ($registration->otp_resend_count >= 3) {
            return back()->withErrors(['otp' => 'সর্বোচ্চ ৩ বার OTP রিসেন্ড করা যাবে।']);
        }

        if ($registration->otp_sent_at && $registration->otp_sent_at->diffInSeconds(now()) < 60) {
            return back()->withErrors(['otp' => 'অনুগ্রহ করে ৬০ সেকেন্ড পর আবার চেষ্টা করুন।']);
        }

        $otp = (string) random_int(100000, 999999);
        $brandName = trim((string) Setting::get('app_name', config('app.name', 'ISP Software'))) ?: 'ISP Software';

        $registration->update([
            'otp_hash' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10),
            'otp_sent_at' => now(),
            'otp_resend_count' => $registration->otp_resend_count + 1,
        ]);

        SmsService::send(
            $registration->normalized_phone,
            "Your {$brandName} trial verification OTP is {$otp}. Valid for 10 minutes.",
            platform: true
        );

        return back()->with('success', 'নতুন OTP পাঠানো হয়েছে।');
    }

    public function verifyOtp(Request $request, TenantProvisioningService $provisioningService)
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $registrationId = $request->session()->get('trial_registration_id');
        if (!$registrationId) {
            return redirect()->route('plans.index')->with('error', 'ট্রায়াল সেশন মেয়াদোত্তীর্ণ হয়েছে।');
        }

        $outcome = DB::transaction(function () use ($registrationId, $request, $provisioningService): array {
            $registration = TrialRegistration::where('id', $registrationId)->lockForUpdate()->first();

            if (!$registration || $registration->status !== 'pending_otp') {
                return ['ok' => false, 'redirect' => 'plans.index', 'error' => 'এই রেজিস্ট্রেশনটি ইতিমধ্যে সম্পন্ন হয়েছে।'];
            }

            if ($registration->otp_expires_at->isPast()) {
                $registration->update(['status' => 'expired']);
                return ['ok' => false, 'redirect' => 'plans.index', 'error' => 'OTP-এর মেয়াদ শেষ হয়ে গেছে। অনুগ্রহ করে আবার চেষ্টা করুন।'];
            }

            if ($registration->otp_attempts >= 5) {
                return ['ok' => false, 'error' => 'ভুল OTP দেওয়ার সর্বোচ্চ সীমা অতিক্রম হয়েছে।'];
            }

            if (!Hash::check((string) $request->input('otp'), $registration->otp_hash)) {
                $registration->increment('otp_attempts');
                return ['ok' => false, 'error' => 'OTP সঠিক নয়। অনুগ্রহ করে আবার চেষ্টা করুন।'];
            }

            if ($this->hasExistingIdentity($registration->email, $registration->normalized_phone) || Tenant::where('slug', $registration->slug)->exists()) {
                return ['ok' => false, 'redirect' => 'plans.index', 'error' => 'এই তথ্য দিয়ে ইতিমধ্যে একটি অ্যাকাউন্ট তৈরি করা হয়েছে।'];
            }

            $result = $provisioningService->provision([
                'name' => $registration->company_name,
                'company_name' => $registration->company_name,
                'slug' => $registration->slug,
                'phone' => $registration->normalized_phone,
                'email' => $registration->email,
                'saas_plan_id' => $registration->saas_plan_id,
                'admin_name' => $registration->admin_name,
                'admin_email' => $registration->email,
                'password_hash' => $registration->password_hash,
                'billing_cycle' => $registration->billing_cycle,
            ], TenantProvisioningService::MODE_TRIAL);

            $registration->update([
                'status' => 'provisioned',
                'verified_at' => now(),
                'provisioned_tenant_id' => $result['tenant']->id,
            ]);

            return ['ok' => true, 'user' => $result['user']];
        });

        if (!$outcome['ok']) {
            if (!empty($outcome['redirect'])) {
                return redirect()->route($outcome['redirect'])->with('error', $outcome['error']);
            }

            return back()->withErrors(['otp' => $outcome['error']]);
        }

        $request->session()->forget('trial_registration_id');
        Auth::login($outcome['user']);
        $request->session()->regenerate();

        return redirect()->route('tenant.dashboard')->with('success', 'স্বাগতম! আপনার ৩ দিনের ফ্রি ট্রায়াল অ্যাকাউন্ট সফলভাবে চালু হয়েছে।');
    }

    private function resolveActivePlan(string $plan): SaasPlan
    {
        return SaasPlan::where('is_active', true)
            ->where(function ($query) use ($plan) {
                $query->where('slug', $plan);
                if (is_numeric($plan)) {
                    $query->orWhere('id', (int) $plan);
                }
            })
            ->firstOrFail();
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '01') && strlen($digits) === 11) {
            return '88' . $digits;
        }

        return $digits;
    }

    private function hasExistingIdentity(string $email, string $normalizedPhone): bool
    {
        return User::where('email', $email)->exists()
            || Tenant::withTrashed()->where('email', $email)->exists()
            || Tenant::withTrashed()->where('phone', $normalizedPhone)->exists()
            || TrialRegistration::where('status', 'provisioned')
                ->where(fn ($q) => $q->where('email', $email)->orWhere('normalized_phone', $normalizedPhone))
                ->exists();
    }
}
