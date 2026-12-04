<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RemediateCustomerPortalCredentials extends Command
{
    protected $signature = 'customers:remediate-portal-credentials {tenant : Tenant ID} {--apply : Rotate confirmed matching credentials}';

    protected $description = 'Find and remediate active customer portal passwords matching the current mobile suffix';

    public function handle(): int
    {
        $tenantId = filter_var($this->argument('tenant'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$tenantId || !Tenant::whereKey($tenantId)->exists()) {
            $this->error('A valid existing tenant ID is required.');
            return self::FAILURE;
        }

        $apply = (bool) $this->option('apply');
        if ($apply && (!$this->input->isInteractive() || !$this->confirm("Rotate confirmed matching credentials for tenant {$tenantId}? Customers must activate by email.", false))) {
            $this->error('No changes made: interactive confirmation is required.');
            return self::FAILURE;
        }

        $counts = ['scanned' => 0, 'matched' => 0, 'uncheckable' => 0, 'changed' => 0];
        TenantCustomerAccount::where('tenant_id', $tenantId)->where('status', 'active')
            ->select(['id', 'tenant_id', 'customer_id', 'password', 'status'])
            ->chunkById(100, function ($accounts) use ($tenantId, $apply, &$counts): void {
                foreach ($accounts as $account) {
                    $counts['scanned']++;
                    $customer = TenantCustomer::where('tenant_id', $tenantId)->find($account->customer_id);
                    $match = $this->matchesLegacyPassword($account, $customer);
                    if ($match === null) {
                        $counts['uncheckable']++;
                        continue;
                    }
                    if (!$match) {
                        continue;
                    }
                    $counts['matched']++;
                    if ($apply && $this->rotate($tenantId, $account->id)) {
                        $counts['changed']++;
                    }
                }
            });

        $this->info('Active accounts scanned: ' . $counts['scanned']);
        $this->info('Confirmed mobile-suffix matches: ' . $counts['matched']);
        $this->info('Not checkable with current customer phone: ' . $counts['uncheckable']);
        if ($apply) {
            $this->info('Accounts moved to pending activation: ' . $counts['changed']);
        } else {
            $this->info('Dry run only; no accounts changed.');
        }
        $this->warn('Other weak passwords and previously changed phone numbers cannot be identified by this check.');
        return self::SUCCESS;
    }

    private function matchesLegacyPassword(TenantCustomerAccount $account, ?TenantCustomer $customer): ?bool
    {
        if (!$customer || (int) $customer->tenant_id !== (int) $account->tenant_id) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', (string) $customer->phone);
        if (strlen($digits) < 6) {
            return null;
        }
        return password_verify(substr($digits, -6), $account->password);
    }

    private function rotate(int $tenantId, int $accountId): bool
    {
        return DB::transaction(function () use ($tenantId, $accountId): bool {
            $account = TenantCustomerAccount::where('tenant_id', $tenantId)->where('status', 'active')->lockForUpdate()->find($accountId);
            if (!$account) {
                return false;
            }
            $customer = TenantCustomer::where('tenant_id', $tenantId)->lockForUpdate()->find($account->customer_id);
            if ($this->matchesLegacyPassword($account, $customer) !== true) {
                return false;
            }
            $account->forceFill([
                'password' => Str::random(64),
                'status' => 'pending',
                'force_password_change' => true,
                'remember_token' => null,
                'verified_at' => null,
            ])->save();
            TenantActivityLog::create([
                'tenant_id' => $tenantId,
                'actor_type' => 'system',
                'actor_name' => 'Customer portal remediation',
                'event_type' => 'CUSTOMER_PORTAL_CREDENTIAL_REMEDIATED',
                'description' => 'Customer portal account moved to pending email activation.',
                'metadata' => ['customer_id' => $account->customer_id, 'account_id' => $account->id],
            ]);
            return true;
        });
    }
}
