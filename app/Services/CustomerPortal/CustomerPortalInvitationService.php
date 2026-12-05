<?php

namespace App\Services\CustomerPortal;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerPortalInvitationService
{
    public function send(Tenant $tenant, TenantCustomer $customer): void
    {
        $email = trim((string) $customer->email);
        if ((int) $customer->tenant_id !== (int) $tenant->id || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['portal' => __('A valid customer email address is required.')]);
        }
        if (in_array($customer->status, ['disabled', 'archived'], true)) {
            throw ValidationException::withMessages(['portal' => __('This customer cannot access the portal.')]);
        }
        $transport = config('mail.mailers.' . config('mail.default') . '.transport');
        if (!app()->environment('testing') && !in_array($transport, ['smtp', 'sendmail', 'ses', 'ses-v2', 'postmark', 'resend'], true)) {
            throw ValidationException::withMessages(['portal' => __('Email delivery is not configured.')]);
        }

        DB::transaction(function () use ($tenant, $customer, $email): void {
            $account = TenantCustomerAccount::where('tenant_id', $tenant->id)->where('customer_id', $customer->id)->lockForUpdate()->first();
            if ($account && $account->status === 'disabled') {
                throw ValidationException::withMessages(['portal' => __('This portal account is disabled.')]);
            }
            if (!$account) {
                $account = new TenantCustomerAccount(['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'login_identifier' => $customer->customer_id]);
            }
            $account->forceFill([
                'password' => Str::random(64),
                'status' => 'pending',
                'force_password_change' => true,
                'remember_token' => null,
                'verified_at' => null,
                'verified_email_fingerprint' => null,
            ])->save();

            $url = URL::temporarySignedRoute('customer.portal.clean.activation.show', now()->addMinutes(30), [
                'tenant' => $tenant->slug,
                'account' => $account->id,
                'version' => $this->version($account, $email),
            ]);
            $sent = Mail::raw(__('Use this link to set your customer portal password. It expires in 30 minutes:') . "\n\n" . $url, function ($message) use ($email): void {
                $message->to($email)->subject(__('Customer portal password setup'));
            });
            if ($sent === null) {
                throw new \RuntimeException('Email transport did not accept the message.');
            }
            app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_INVITATION_SENT', $account, true);
        });
    }

    public function version(TenantCustomerAccount $account, string $email): string
    {
        return hash_hmac('sha256', $account->id . '|' . $account->password . '|' . strtolower(trim($email)), (string) config('app.key'));
    }
}
