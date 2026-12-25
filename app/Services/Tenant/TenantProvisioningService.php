<?php

namespace App\Services\Tenant;

use App\Models\SaasInvoice;
use App\Models\SaasPlan;
use App\Models\Setting;
use App\Models\SubscriptionInvoiceItem;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Services\Audit\TenantAuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantProvisioningService
{
    public const MODE_OWNER = 'owner';
    public const MODE_TRIAL = 'trial';

    public function __construct(
        protected TenantAuditService $auditService
    ) {}

    /**
     * Atomically provision a new Tenant, its first ISP Admin user, and its initial subscription.
     *
     * @param  array<string, mixed>  $data
     * @return array{tenant: Tenant, user: User, subscription: TenantSubscription, invoice: ?SaasInvoice}
     */
    public function provision(array $data, string $mode = self::MODE_OWNER): array
    {
        return DB::transaction(function () use ($data, $mode): array {
            $plan = SaasPlan::findOrFail($data['saas_plan_id']);
            $now = now();

            if ($mode === self::MODE_TRIAL) {
                $trialDays = 3;
                $expiresAt = $now->copy()->addDays($trialDays);
                $initialStatus = 'trial';
                $billingCycle = in_array(($data['billing_cycle'] ?? 'monthly'), ['monthly', 'yearly'], true)
                    ? $data['billing_cycle']
                    : 'monthly';
                $periodEnd = $expiresAt->copy();
                $nextBillingDate = $expiresAt->copy();
                $domainStatus = 'verified';
                $customDomain = null;
            } else {
                $isTrial = (($data['duration_months'] ?? null) === 'trial');
                $trialDays = (int) Setting::get('default_trial_days', 14);
                $durationMonths = $isTrial ? 1 : (int) ($data['duration_months'] ?? 1);
                $expiresAt = $isTrial ? $now->copy()->addDays($trialDays) : $now->copy()->addMonths($durationMonths);
                $initialStatus = $isTrial ? 'trial' : 'active';
                $billingCycle = 'monthly';
                $periodEnd = $isTrial ? $now->copy()->addDays($trialDays) : $now->copy()->addMonths($durationMonths)->subDay();
                $nextBillingDate = $periodEnd->copy()->addDay();
                $customDomain = $data['custom_domain'] ?? $data['domain'] ?? null;
                $domainStatus = !empty($data['custom_domain']) ? 'pending' : 'not_configured';
            }

            $tenant = Tenant::create([
                'name' => $data['name'],
                'company_name' => $data['company_name'],
                'slug' => ! empty($data['slug'])
                    ? Str::lower(trim((string) $data['slug']))
                    : Str::slug((string) ($data['name'] ?? 'tenant')) . '-' . Str::lower(Str::random(4)),
                'domain' => $customDomain ? Str::lower(trim((string) $customDomain)) : null,
                'custom_domain' => $customDomain ? Str::lower(trim((string) $customDomain)) : null,
                'domain_mode' => $data['domain_mode'] ?? 'platform',
                'primary_domain' => $data['primary_domain'] ?? 'platform',
                'domain_status' => $domainStatus,
                'phone' => $data['phone'],
                'alt_phone' => $data['alt_phone'] ?? null,
                'email' => Str::lower(trim((string) $data['email'])),
                'address' => $data['address'] ?? null,
                'saas_plan_id' => $plan->id,
                'status' => $initialStatus,
                'subscription_expires_at' => $expiresAt,
                'wallet_balance' => 0.00,
                'platform_sms_enabled' => (bool) ($data['platform_sms_enabled'] ?? ($mode === self::MODE_TRIAL)),
            ]);

            $passwordHash = !empty($data['password_hash'])
                ? (string) $data['password_hash']
                : Hash::make((string) $data['admin_password']);

            $user = User::create([
                'tenant_id' => $tenant->id,
                'name' => $data['admin_name'],
                'email' => Str::lower(trim((string) $data['admin_email'])),
                'phone' => $data['phone'],
                'alt_phone' => $data['alt_phone'] ?? null,
                'password' => $passwordHash,
                'role' => 'isp_admin',
                'status' => 'active',
            ]);

            $subscription = TenantSubscription::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'billing_cycle' => $billingCycle,
                'started_at' => $now,
                'current_period_start' => $now->format('Y-m-d'),
                'current_period_end' => $periodEnd->format('Y-m-d'),
                'next_billing_date' => $nextBillingDate->format('Y-m-d'),
                'status' => $initialStatus,
                'auto_renew' => $mode !== self::MODE_TRIAL,
            ]);

            $invoice = null;
            if ($mode === self::MODE_OWNER) {
                $isTrial = (($data['duration_months'] ?? null) === 'trial');
                $trialDays = (int) Setting::get('default_trial_days', 14);
                $durationMonths = $isTrial ? 1 : (int) ($data['duration_months'] ?? 1);
                $invoiceAmount = $isTrial ? 0.00 : (($plan->monthly_price * $durationMonths) + ($plan->otc_charge ?? 0));

                $invoice = SaasInvoice::create([
                    'tenant_id' => $tenant->id,
                    'tenant_subscription_id' => $subscription->id,
                    'saas_plan_id' => $plan->id,
                    'invoice_no' => SaasInvoice::generateInvoiceNo(),
                    'amount' => $invoiceAmount,
                    'subtotal' => $invoiceAmount,
                    'paid_amount' => $invoiceAmount,
                    'due_amount' => 0.00,
                    'period_start' => $now->format('Y-m-d'),
                    'period_end' => $periodEnd->format('Y-m-d'),
                    'status' => 'paid',
                    'payment_method' => $isTrial ? 'Trial Provision' : 'Online',
                    'trx_id' => 'INIT-' . strtoupper(Str::random(8)),
                    'due_date' => $now->format('Y-m-d'),
                    'paid_at' => $now,
                ]);

                SubscriptionInvoiceItem::create([
                    'saas_invoice_id' => $invoice->id,
                    'description' => $isTrial
                        ? "Free Trial Activation ({$trialDays} Days) - {$plan->name}"
                        : "Initial Onboarding Subscription - {$plan->name} ({$durationMonths} Mo)",
                    'quantity' => 1,
                    'unit_price' => $invoiceAmount,
                    'total_price' => $invoiceAmount,
                ]);

                $this->auditService->log(
                    $tenant,
                    'tenant_created',
                    "Provisioned new ISP organization '{$tenant->name}' on plan '{$plan->name}' for {$durationMonths} months.",
                    ['plan' => $plan->name, 'duration_months' => $durationMonths, 'admin_email' => $user->email]
                );
            } else {
                $this->auditService->log(
                    $tenant,
                    'trial_provisioned',
                    "Provisioned 3-day free trial ISP organization '{$tenant->name}' on plan '{$plan->name}'.",
                    ['plan' => $plan->name, 'billing_cycle' => $billingCycle, 'expires_at' => $expiresAt->toIso8601String()]
                );
            }

            return [
                'tenant' => $tenant,
                'user' => $user,
                'subscription' => $subscription,
                'invoice' => $invoice,
            ];
        });
    }
}
