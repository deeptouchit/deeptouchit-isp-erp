<?php

namespace App\Http\Controllers\CustomerPortal;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantCustomerAccount;
use App\Services\CustomerPortal\CustomerPortalAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password;

class CustomerPortalRecoveryController extends Controller
{
    public function requestForm(Tenant $tenant)
    {
        return view('customer-portal.auth.forgot-password', compact('tenant'));
    }

    public function send(Request $request, Tenant $tenant)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);

        $captchaCheck = app(\App\Services\Security\CaptchaService::class)->verify($request, 'password_reset');
        if (!$captchaCheck['ok']) {
            return back()->withErrors([$captchaCheck['field'] => $captchaCheck['message']])->onlyInput('email');
        }
        app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_RECOVERY_REQUESTED');
        $email = mb_strtolower(trim($data['email']));
        $accounts = TenantCustomerAccount::where('tenant_id', $tenant->id)->where('status', 'active')
            ->whereNotNull('verified_at')->whereNotNull('verified_email_fingerprint')
            ->where('verified_email_fingerprint', TenantCustomerAccount::emailFingerprint($email))
            ->with('customer')->limit(2)->get();

        if ($accounts->count() === 1) {
            $account = $accounts->first();
            if ($account->isActive() && $account->hasVerifiedRecoveryEmail((string) $account->customer->email)
                && hash_equals(TenantCustomerAccount::emailFingerprint((string) $account->customer->email), TenantCustomerAccount::emailFingerprint($email))) {
                try {
                    $transport = config('mail.mailers.' . config('mail.default') . '.transport');
                    if (!app()->environment('testing') && !in_array($transport, ['smtp', 'sendmail', 'ses', 'ses-v2', 'postmark', 'resend'], true)) {
                        throw new \RuntimeException('Email delivery is not configured.');
                    }
                    $appUrl = rtrim((string) config('app.url'), '/');
                    if (!filter_var($appUrl, FILTER_VALIDATE_URL) || (!app()->environment('testing') && parse_url($appUrl, PHP_URL_SCHEME) !== 'https')) {
                        throw new \RuntimeException('A valid HTTPS application URL is required.');
                    }
                    $path = URL::temporarySignedRoute('customer.portal.recovery.reset', now()->addMinutes(30), [
                        'account' => $account->id, 'version' => $this->version($account),
                    ], absolute: false);
                    $url = $appUrl . $path;
                    $sent = Mail::raw(__('Use this link to reset your customer portal password. It expires in 30 minutes:') . "\n\n" . $url,
                        fn ($message) => $message->to($email)->subject(__('Customer portal password recovery')));
                    if ($sent === null) {
                        throw new \RuntimeException('Email transport did not accept the message.');
                    }
                } catch (\Throwable $exception) {
                    Log::warning('Customer portal recovery email delivery failed.', ['tenant_id' => $tenant->id]);
                    app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_RECOVERY_DELIVERY_FAILED');
                }
            }
        }

        return back()->with('status', __('If the email is eligible, a password reset link will be sent.'));
    }

    public function reset(Request $request, Tenant $tenant, int $account)
    {
        $portalAccount = TenantCustomerAccount::where('tenant_id', $tenant->id)->whereKey($account)->with('customer')->firstOrFail();
        $this->assertValid($portalAccount, $request);

        if ($request->isMethod('get')) {
            return response()->view('customer-portal.auth.reset-password', compact('tenant'))->header('Referrer-Policy', 'no-referrer');
        }
        $data = $request->validate(['password' => ['required', 'confirmed', Password::min(12)]]);
        DB::transaction(function () use ($tenant, $account, $request, $data): void {
            $locked = TenantCustomerAccount::where('tenant_id', $tenant->id)->whereKey($account)->lockForUpdate()->firstOrFail();
            $customer = $locked->customer()->where('tenant_id', $tenant->id)->lockForUpdate()->firstOrFail();
            $locked->setRelation('customer', $customer);
            $this->assertValid($locked, $request);
            $locked->forceFill(['password' => $data['password'], 'force_password_change' => false, 'remember_token' => null])->save();
            app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_PASSWORD_RESET', $locked);
        });

        return redirect()->route('customer.portal.login')->with('status', __('Your password has been reset. Please sign in.'));
    }

    private function version(TenantCustomerAccount $account): string
    {
        return hash_hmac('sha256', $account->id . '|' . $account->sessionFingerprint() . '|' . $account->verified_email_fingerprint, (string) config('app.key'));
    }

    private function assertValid(TenantCustomerAccount $account, Request $request): void
    {
        abort_unless($account->isActive() && $account->hasVerifiedRecoveryEmail((string) $account->customer?->email)
            && hash_equals($this->version($account), (string) $request->query('version')), 403);
    }
}
