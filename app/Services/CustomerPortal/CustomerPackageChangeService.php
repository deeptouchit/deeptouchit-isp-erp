<?php

namespace App\Services\CustomerPortal;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerPayment;
use App\Models\TenantInternetPackage;
use App\Models\TenantReseller;
use App\Models\TenantResellerWalletTransaction;
use App\Services\Network\MikrotikApiService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CustomerPackageChangeService
{
    /**
     * Calculate pro-rata upgrade/downgrade options for a customer moving to a target package.
     *
     * @return array<string, mixed>
     */
    public function calculateQuote(TenantCustomer $customer, TenantInternetPackage $newPackage): array
    {
        $currentPrice = round((float) ($customer->monthly_bill ?: ($customer->package?->price ?? 0)), 2);
        $newPrice = round((float) $newPackage->price, 2);

        $today = Carbon::today();
        $expiry = $customer->expiry_date ? Carbon::parse($customer->expiry_date)->startOfDay() : null;
        $remainingDays = $expiry ? max(0, (int) $today->diffInDays($expiry, false)) : 0;

        $remainingCredit = round(($currentPrice / 30) * $remainingDays, 2);
        $newDailyRate = $newPrice > 0 ? ($newPrice / 30) : 0.0;

        if ($newPrice > $currentPrice) {
            $direction = 'upgrade';
        } elseif ($newPrice < $currentPrice) {
            $direction = 'downgrade';
        } else {
            $direction = 'same';
        }

        if ($remainingDays > 0 && $newDailyRate > 0) {
            $adjustedDays = max(1, (int) round($remainingCredit / $newDailyRate));
        } else {
            $adjustedDays = $remainingDays;
        }

        $adjustedExpiry = $today->copy()->addDays($adjustedDays);
        $keepExpiry = $remainingDays > 0 && $expiry ? $expiry->copy() : $today->copy()->addMonth();

        if ($direction === 'upgrade') {
            $upgradeDifference = $remainingDays > 0
                ? max(1.0, round((($newPrice - $currentPrice) / 30) * $remainingDays, 2))
                : max(1.0, $newPrice);
        } else {
            $upgradeDifference = 0.0;
        }

        return [
            'direction' => $direction,
            'current_price' => $currentPrice,
            'new_price' => $newPrice,
            'remaining_days' => $remainingDays,
            'remaining_credit' => $remainingCredit,
            'adjusted_days' => $adjustedDays,
            'adjusted_expiry_date' => $adjustedExpiry->toDateString(),
            'adjusted_expiry_formatted' => $adjustedExpiry->format('d M Y'),
            'keep_expiry_date' => $keepExpiry->toDateString(),
            'keep_expiry_formatted' => $keepExpiry->format('d M Y'),
            'upgrade_difference' => $upgradeDifference,
        ];
    }

    /**
     * Apply the package change and optional online payment settlement atomically.
     */
    public function applyPackageChange(
        Tenant $tenant,
        TenantCustomer $customer,
        TenantInternetPackage $newPackage,
        string $mode,
        ?string $gateway = null,
        ?string $txId = null,
        float $paidAmount = 0.0
    ): array {
        $quote = $this->calculateQuote($customer, $newPackage);

        DB::transaction(function () use ($tenant, $customer, $newPackage, $mode, $quote, $gateway, $txId, $paidAmount): void {
            $lockedCustomer = TenantCustomer::whereKey($customer->id)->lockForUpdate()->firstOrFail();

            $newExpiry = $mode === 'keep_expiry_pay'
                ? $quote['keep_expiry_date']
                : $quote['adjusted_expiry_date'];

            $bandwidth = ($newPackage->download_speed && $newPackage->upload_speed)
                ? "{$newPackage->download_speed}/{$newPackage->upload_speed} Mbps"
                : $lockedCustomer->bandwidth;

            $updates = [
                'monthly_bill' => $newPackage->price,
                'expiry_date' => $newExpiry,
            ];

            if (Schema::hasColumn('tenant_customers', 'package_id')) {
                $updates['package_id'] = $newPackage->id;
            }
            if (Schema::hasColumn('tenant_customers', 'internet_package_id')) {
                $updates['internet_package_id'] = $newPackage->id;
            }
            if (Schema::hasColumn('tenant_customers', 'bandwidth')) {
                $updates['bandwidth'] = $bandwidth;
            }

            if ($paidAmount > 0 && in_array($lockedCustomer->status, ['due', 'suspended', 'expired'], true)) {
                $updates['status'] = 'active';
            }

            $lockedCustomer->update($updates);

            if ($paidAmount > 0) {
                $commissionSplit = \App\Services\Billing\CustomerPaymentService::computeCommissionSplit($tenant, $lockedCustomer, $paidAmount);

                $payment = TenantCustomerPayment::create([
                    'tenant_id' => $tenant->id,
                    'customer_id' => $lockedCustomer->id,
                    'reseller_id' => $lockedCustomer->reseller_id,
                    'invoice_id' => null,
                    'invoice_no' => TenantCustomerPayment::generateInvoiceNo($tenant->id),
                    'amount' => $paidAmount,
                    'commission_rate' => $commissionSplit['commission_rate'],
                    'reseller_commission' => $commissionSplit['reseller_commission'],
                    'isp_net_amount' => $commissionSplit['isp_net_amount'],
                    'payment_method' => $gateway ?: 'bkash',
                    'transaction_id' => $txId ?: ('PKG-' . strtoupper(Str::random(8))),
                    'status' => 'completed',
                    'paid_at' => now(),
                ]);

                if (! empty($lockedCustomer->reseller_id)) {
                    $reseller = TenantReseller::where('tenant_id', $tenant->id)
                        ->lockForUpdate()
                        ->find($lockedCustomer->reseller_id);

                    if ($reseller) {
                        $vatPolicy = $reseller->vatPolicyFor($tenant, $lockedCustomer);
                        $breakdown = $reseller->calculateCommissionBreakdown($paidAmount, $vatPolicy['excluded'], $vatPolicy['vat_rate']);
                        $commission = round((float) ($breakdown['commission_amount'] ?? 0), 2);

                        if ($commission > 0) {
                            $balanceBefore = (float) ($reseller->wallet_balance ?? 0);
                            $balanceAfter = round($balanceBefore + $commission, 2);
                            $reseller->update(['wallet_balance' => $balanceAfter]);

                            TenantResellerWalletTransaction::create([
                                'tenant_id' => $tenant->id,
                                'reseller_id' => $reseller->id,
                                'type' => 'credit',
                                'amount' => $commission,
                                'balance_before' => $balanceBefore,
                                'balance_after' => $balanceAfter,
                                'reference_type' => TenantCustomerPayment::class,
                                'reference_id' => $payment->id,
                                'description' => 'Package upgrade commission (' . $newPackage->name . ')',
                            ]);
                        }
                    }
                }
            }
        });

        $this->syncMikrotikProfile($customer->fresh(['router']), $newPackage);

        return $quote;
    }

    private function syncMikrotikProfile(?TenantCustomer $customer, TenantInternetPackage $newPackage): void
    {
        if (! $customer || ! $customer->router || empty($customer->username) || empty($newPackage->mikrotik_profile)) {
            return;
        }

        try {
            $router = $customer->router;
            $api = new MikrotikApiService();
            if ($api->connect($router->ip_address, (int) ($router->api_port ?? 8728), $router->username, $router->password, (bool) ($router->use_ssl ?? false))) {
                $api->writeCommand('/ppp/secret/print', ['?name' => $customer->username]);
                $rows = $api->readAll();
                if (! empty($rows[0]['.id'])) {
                    $api->writeCommand('/ppp/secret/set', [
                        '.id' => $rows[0]['.id'],
                        'profile' => $newPackage->mikrotik_profile,
                    ]);
                    $api->readAll();
                }
                $api->disconnect();
            }
        } catch (\Throwable) {
            // Do not fail customer portal package change if router is temporarily unreachable.
        }
    }
}
