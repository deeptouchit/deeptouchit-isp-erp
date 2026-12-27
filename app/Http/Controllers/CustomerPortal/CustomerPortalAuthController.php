<?php

namespace App\Http\Controllers\CustomerPortal;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantCustomerAccount;
use App\Services\CustomerPortal\CustomerPortalInvitationService;
use App\Services\CustomerPortal\CustomerPortalAuditService;
use App\Services\Email\TenantMailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;

class CustomerPortalAuthController extends Controller
{
    public function activate(Request $request, Tenant $tenant, int $account, CustomerPortalInvitationService $invitations)
    {
        $portalAccount = TenantCustomerAccount::where('tenant_id', $tenant->id)->whereKey($account)->with('customer')->firstOrFail();
        abort_unless($portalAccount->status === 'pending' && $portalAccount->customer && (int) $portalAccount->customer->tenant_id === (int) $tenant->id
            && !in_array($portalAccount->customer->status, ['disabled', 'archived'], true)
            && hash_equals($invitations->version($portalAccount, (string) $portalAccount->customer->email), (string) $request->query('version')), 403);

        if ($request->isMethod('get')) {
            return response()->view('customer-portal.auth.activate', compact('tenant'))->header('Referrer-Policy', 'no-referrer');
        }

        $data = $request->validate(['password' => ['required', 'confirmed', Password::min(12)]]);
        DB::transaction(function () use ($portalAccount, $request, $invitations, $data, $tenant): void {
            $locked = TenantCustomerAccount::where('tenant_id', $tenant->id)->whereKey($portalAccount->id)->lockForUpdate()->firstOrFail();
            $customer = $locked->customer()->where('tenant_id', $tenant->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'pending' && !in_array($customer->status, ['disabled', 'archived'], true)
                && hash_equals($invitations->version($locked, (string) $customer->email), (string) $request->query('version')), 403);
            $locked->forceFill(['password' => $data['password'], 'status' => 'active', 'force_password_change' => false, 'verified_at' => now(), 'verified_email_fingerprint' => TenantCustomerAccount::emailFingerprint((string) $customer->email), 'remember_token' => null])->save();
            app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_ACTIVATED', $locked);
        });

        return redirect()->route('customer.portal.login')->with('status', __('Your password has been set. Please sign in.'));
    }
    public function showLogin(Tenant $tenant)
    {
        return view('customer-portal.auth.login', compact('tenant'));
    }

    public function login(Request $request, Tenant $tenant)
    {
        $credentials = $request->validate([
            'login_identifier' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'login_identifier.required' => __('কাস্টমার আইডি অথবা ইমেইল লিখুন।'),
            'login_identifier.max' => __('কাস্টমার আইডি অথবা ইমেইলটি অতিরিক্ত বড়।'),
            'password.required' => __('পাসওয়ার্ড লিখুন।'),
        ]);

        $identifier = trim($credentials['login_identifier']);
        $account = TenantCustomerAccount::query()
            ->where('tenant_id', $tenant->id)
            ->where(function ($query) use ($identifier): void {
                $query->where('login_identifier', $identifier)
                    ->orWhereHas('customer', function ($customerQuery) use ($identifier): void {
                        $customerQuery->where('customer_id', $identifier)->orWhere('email', $identifier);
                    });
            })
            ->first();

        $guard = Auth::guard('customer');

        if (! $account) {
            app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_LOGIN_FAILED');
            $guard->logoutCurrentDevice();
            $request->session()->forget('customer_password_fingerprint');
            throw ValidationException::withMessages([
                'login_identifier' => __('এই কাস্টমার আইডি অথবা ইমেইলটি পাওয়া যায়নি। সঠিক তথ্য দিয়ে আবার চেষ্টা করুন।'),
            ]);
        }

        if ($account->status === 'disabled') {
            app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_LOGIN_FAILED', $account);
            $guard->logoutCurrentDevice();
            $request->session()->forget('customer_password_fingerprint');
            throw ValidationException::withMessages([
                'login_identifier' => __('আপনার পোর্টাল অ্যাকাউন্টটি নিষ্ক্রিয় করা হয়েছে। অনুগ্রহ করে সাপোর্টে যোগাযোগ করুন।'),
            ]);
        }

        if (! $account->isActive()) {
            app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_LOGIN_FAILED', $account);
            $guard->logoutCurrentDevice();
            $request->session()->forget('customer_password_fingerprint');
            throw ValidationException::withMessages([
                'login_identifier' => __('আপনার পোর্টাল অ্যাকাউন্টটি এখনো সক্রিয় করা হয়নি। অনুগ্রহ করে সাপোর্টে যোগাযোগ করুন।'),
            ]);
        }

        if (! Hash::check($credentials['password'], $account->password)) {
            app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_LOGIN_FAILED', $account);
            $guard->logoutCurrentDevice();
            $request->session()->forget('customer_password_fingerprint');
            throw ValidationException::withMessages([
                'password' => $account->force_password_change
                    ? __('পাসওয়ার্ডটি সঠিক নয়। প্রথমবার লগইন করলে আপনার নিবন্ধিত মোবাইল নম্বরটি পাসওয়ার্ড হিসেবে ব্যবহার করুন।')
                    : __('পাসওয়ার্ডটি সঠিক নয়। সঠিক পাসওয়ার্ড দিন অথবা "পাসওয়ার্ড ভুলে গেছেন?" থেকে রিসেট করুন।'),
            ]);
        }

        app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_LOGIN_SUCCEEDED', $account);
        $guard->login($account, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('customer_password_fingerprint', $account->sessionFingerprint());
        $account->forceFill(['last_login_at' => now()])->save();

        return redirect()->route($account->force_password_change ? 'customer.portal.password.edit' : 'customer.portal.dashboard');
    }

    public function editPassword(Tenant $tenant)
    {
        $account = Auth::guard('customer')->user();
        $customer = $account->customer()->firstOrFail();
        $requiresOtp = ! (bool) $account->force_password_change;
        $otpSession = session($this->passwordOtpSessionKey($account->id));
        $otpActive = is_array($otpSession) && ((int) ($otpSession['expires_at'] ?? 0) > now()->timestamp);

        return view('customer-portal.auth.change-password', [
            'tenant' => $tenant,
            'customer' => $customer,
            'requiresOtp' => $requiresOtp,
            'otpActive' => $otpActive,
            'otpEmail' => $otpActive ? ($otpSession['email'] ?? $customer->email) : $customer->email,
        ]);
    }

    public function sendPasswordOtp(Request $request, Tenant $tenant)
    {
        $account = Auth::guard('customer')->user();
        $customer = $account->customer()->firstOrFail();
        abort_unless((int) $customer->tenant_id === (int) $tenant->id, 404);

        $email = trim((string) ($customer->email ?? ''));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors([
                'otp' => __('Please add a valid email address in your profile before requesting an OTP.'),
            ]);
        }

        $otp = (string) random_int(100000, 999999);
        $request->session()->put($this->passwordOtpSessionKey($account->id), [
            'hash' => Hash::make($otp),
            'email' => $email,
            'expires_at' => now()->addMinutes(10)->timestamp,
            'attempts' => 0,
        ]);

        $brand = $tenant->company_name ?? $tenant->name;
        $body = __("Hello :name,\n\nYour 6-digit OTP to change your :brand portal password is: :otp\n\nThis code will expire in 10 minutes. If you did not request this, please ignore this email.", [
            'name' => $customer->name ?: __('Customer'),
            'brand' => $brand,
            'otp' => $otp,
        ]);

        $sent = false;
        $lastError = null;

        if (! app()->environment('testing')) {
            if (trim((string) ($tenant->mail_host ?? '')) !== '') {
                try {
                    app(TenantMailService::class)->sendRawText(
                        $tenant,
                        $email,
                        __('Password Change OTP') . ' - ' . $brand,
                        $body
                    );
                    $sent = true;
                } catch (\Throwable $e) {
                    $lastError = $e;
                    Log::warning('Customer portal password OTP tenant SMTP failed', [
                        'tenant_id' => $tenant->id,
                        'customer_id' => $customer->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            if (! $sent) {
                $smtpCandidates = [];
                try {
                    $globalSmtp = Setting::getGroup('smtp');
                    if (trim((string) ($globalSmtp['mail_host'] ?? '')) !== '') {
                        $smtpCandidates[] = $globalSmtp;
                    }
                } catch (\Throwable) {
                }

                foreach ($smtpCandidates as $smtp) {
                try {
                    $dbHost = trim((string) ($smtp['mail_host'] ?? ''));
                    $dbMailer = trim((string) ($smtp['mail_mailer'] ?? ''));
                    if ($dbHost !== '' && ($dbMailer === '' || $dbMailer === 'smtp')) {
                        $encryption = (string) ($smtp['mail_encryption'] ?? 'ssl');
                        $connectHost = in_array(strtolower($dbHost), ['mail.somitysoft.com', 'somitysoft.com', 'localhost', '127.0.0.1', '103.59.177.138', '103.59.177.139'], true)
                            ? 'deeptouchcloud'
                            : $dbHost;
                        $fromAddress = trim((string) ($smtp['mail_from_address'] ?? $smtp['billing_email'] ?? config('mail.from.address', 'noreply@somitysoft.com')));
                        $fromName = trim((string) ($smtp['mail_from_name'] ?? $brand));

                        $mailer = Mail::build([
                            'transport' => 'smtp',
                            'scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
                            'host' => $connectHost,
                            'port' => (int) ($smtp['mail_port'] ?? 465),
                            'username' => ($smtp['mail_username'] ?? '') !== '' ? $smtp['mail_username'] : null,
                            'password' => ($smtp['mail_password'] ?? '') !== '' ? $smtp['mail_password'] : null,
                            'timeout' => max(1, min(120, (int) ($smtp['mail_timeout'] ?? 15))),
                            'verify_peer' => ($smtp['mail_verify_peer'] ?? '1') === '1',
                            'auto_tls' => $encryption !== 'none',
                            'require_tls' => $encryption === 'tls',
                        ]);
                        $mailer->alwaysFrom($fromAddress, $fromName);
                        $sent = $mailer->raw($body, function ($message) use ($email, $brand): void {
                            $message->to($email)->subject(__('Password Change OTP') . ' - ' . $brand);
                        }) !== null;

                        if ($sent) {
                            break;
                        }
                    }
                } catch (\Throwable $e) {
                    $lastError = $e;
                    Log::warning('Customer portal password OTP SMTP candidate failed', [
                        'tenant_id' => $tenant->id,
                        'customer_id' => $customer->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
            }
        }

        if (! $sent) {
            $defaultMailer = (string) config('mail.default');
            if (! app()->environment('testing') && ! in_array($defaultMailer, ['smtp', 'sendmail', 'ses', 'ses-v2', 'postmark', 'resend'], true)) {
                $request->session()->forget($this->passwordOtpSessionKey($account->id));
                $reason = $lastError ? ' (' . Str::limit(trim($lastError->getMessage()), 160) . ')' : '';

                return back()->withErrors([
                    'otp' => $lastError
                        ? __('Unable to send OTP email right now. Please try again shortly.') . $reason
                        : __('Email service is not configured on this server. Please configure SMTP in Owner Mail Settings or .env.'),
                ]);
            }

            try {
                Mail::raw($body, function ($message) use ($email, $brand): void {
                    $message->to($email)->subject(__('Password Change OTP') . ' - ' . $brand);
                });
            } catch (\Throwable $e) {
                $request->session()->forget($this->passwordOtpSessionKey($account->id));
                Log::warning('Customer portal password OTP default mailer failed', [
                    'tenant_id' => $tenant->id,
                    'customer_id' => $customer->id,
                    'error' => $e->getMessage(),
                ]);

                return back()->withErrors([
                    'otp' => __('Unable to send OTP email right now. Please try again shortly.') . ' (' . Str::limit(trim($e->getMessage()), 160) . ')',
                ]);
            }
        }

        return back()->with('otp_status', __('A 6-digit OTP has been sent to :email. Valid for 10 minutes.', ['email' => $email]));
    }

    public function updatePassword(Request $request, Tenant $tenant)
    {
        $account = Auth::guard('customer')->user();
        $customer = $account->customer()->firstOrFail();
        $requiresOtp = ! (bool) $account->force_password_change;

        $rules = [
            'current_password' => ['required', 'current_password:customer'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(6)],
        ];
        if ($requiresOtp) {
            $rules['otp'] = ['required', 'digits:6'];
        }

        $data = $request->validate($rules, [
            'current_password.required' => __('বর্তমান পাসওয়ার্ড লিখুন।'),
            'current_password.current_password' => __('বর্তমান পাসওয়ার্ডটি সঠিক নয়। প্রথমবার হলে আপনার নিবন্ধিত মোবাইল নম্বরটি দিন।'),
            'password.required' => __('নতুন পাসওয়ার্ড লিখুন।'),
            'password.confirmed' => __('নতুন পাসওয়ার্ড ও নিশ্চিত পাসওয়ার্ড এক হয়নি।'),
            'password.different' => __('নতুন পাসওয়ার্ডটি অবশ্যই বর্তমান পাসওয়ার্ড থেকে আলাদা হতে হবে।'),
            'password.min' => __('নতুন পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।'),
            'otp.required' => __('ইমেইলে পাঠানো ৬-ডিজিটের OTP কোডটি লিখুন।'),
            'otp.digits' => __('OTP কোডটি অবশ্যই ৬-ডিজিটের সংখ্যা হতে হবে।'),
        ]);

        if ($requiresOtp) {
            $sessionKey = $this->passwordOtpSessionKey($account->id);
            $otpSession = $request->session()->get($sessionKey);
            $email = trim((string) ($customer->email ?? ''));

            if (! is_array($otpSession) || (int) ($otpSession['expires_at'] ?? 0) < now()->timestamp) {
                $request->session()->forget($sessionKey);
                throw ValidationException::withMessages([
                    'otp' => __('OTP-এর মেয়াদ শেষ হয়েছে অথবা অনুরোধ করা হয়নি। অনুগ্রহ করে নতুন OTP পাঠান।'),
                ]);
            }

            if (mb_strtolower((string) ($otpSession['email'] ?? '')) !== mb_strtolower($email)) {
                $request->session()->forget($sessionKey);
                throw ValidationException::withMessages([
                    'otp' => __('আপনার ইমেইল ঠিকানা পরিবর্তন হয়েছে। অনুগ্রহ করে নতুন OTP পাঠান।'),
                ]);
            }

            $attempts = (int) ($otpSession['attempts'] ?? 0);
            if ($attempts >= 5) {
                $request->session()->forget($sessionKey);
                throw ValidationException::withMessages([
                    'otp' => __('অনেকবার ভুল OTP দেওয়া হয়েছে। অনুগ্রহ করে নতুন OTP পাঠান।'),
                ]);
            }

            if (! Hash::check((string) $data['otp'], (string) ($otpSession['hash'] ?? ''))) {
                $otpSession['attempts'] = $attempts + 1;
                $request->session()->put($sessionKey, $otpSession);
                throw ValidationException::withMessages([
                    'otp' => __('OTP কোডটি সঠিক নয়। ইমেইল দেখে আবার চেষ্টা করুন।'),
                ]);
            }

            $request->session()->forget($sessionKey);
        }

        DB::transaction(function () use ($account, $data, $tenant): void {
            $account->forceFill(['password' => $data['password'], 'force_password_change' => false, 'remember_token' => null])->save();
            app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_PASSWORD_CHANGED', $account);
        });
        $request->session()->regenerate();
        $request->session()->put('customer_password_fingerprint', $account->sessionFingerprint());

        return redirect()->route('customer.portal.dashboard');
    }

    private function passwordOtpSessionKey(int $accountId): string
    {
        return 'customer_password_otp_' . $accountId;
    }

    public function logout(Request $request, Tenant $tenant)
    {
        app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_LOGOUT', Auth::guard('customer')->user());
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.portal.login');
    }
}
