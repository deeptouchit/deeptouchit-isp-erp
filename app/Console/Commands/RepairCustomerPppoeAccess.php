<?php

namespace App\Console\Commands;

use App\Models\TenantActivityLog;
use App\Models\TenantCustomer;
use App\Services\Network\MikrotikApiService;
use App\Services\Network\RadiusService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RepairCustomerPppoeAccess extends Command
{
    protected $signature = 'customers:repair-pppoe-access
        {customer_ids* : Customer IDs to repair}
        {--apply : Persist password, unlock MAC, and sync network access}';

    protected $description = 'Repair selected customer PPPoE access using the customer mobile number as password.';

    public function handle(MikrotikApiService $mikrotik, RadiusService $radius): int
    {
        $ids = collect($this->argument('customer_ids'))
            ->map(fn ($id) => trim((string) $id))
            ->filter(fn ($id) => ctype_digit($id))
            ->unique()->values();

        if ($ids->isEmpty()) {
            $this->error('At least one numeric customer ID is required.');
            return self::INVALID;
        }

        $hasMacLockColumn = Schema::hasColumn('tenant_customers', 'mac_lock_enabled');
        $columns = ['id', 'tenant_id', 'customer_id', 'name', 'phone', 'username', 'status'];
        if ($hasMacLockColumn) {
            $columns[] = 'mac_lock_enabled';
        }
        $customers = TenantCustomer::whereIn('customer_id', $ids->all())->get($columns);

        $found = $customers->pluck('customer_id')->map(fn ($id) => (string) $id);
        foreach ($ids->diff($found) as $missing) {
            $this->warn("Customer not found: {$missing}");
        }

        $invalid = $customers->filter(fn ($customer) => !preg_match('/^\+?[0-9][0-9\- ]{7,14}$/', trim((string) $customer->phone)));
        foreach ($invalid as $customer) {
            $this->warn("Invalid mobile; skipped: {$customer->customer_id}");
        }

        $customers = $customers->reject(fn ($customer) => $invalid->contains('id', $customer->id));
        if (!$this->option('apply')) {
            $this->table(['Customer ID', 'Username', 'Mobile', 'MAC lock'], $customers->map(fn ($customer) => [
                $customer->customer_id,
                $customer->username ?: '-',
                $customer->phone ?: '-',
                $hasMacLockColumn ? ($customer->mac_lock_enabled ? 'locked -> unlock' : 'already unlocked') : 'column missing',
            ])->all());
            $this->info('Dry-run only. Use --apply to persist these changes and sync network access.');
            return self::SUCCESS;
        }

        if (!$hasMacLockColumn) {
            $this->warn('mac_lock_enabled column is missing. Deploy/run migrations before applying MAC unlock.');
            return self::FAILURE;
        }

        foreach ($customers as $customer) {
            $password = trim((string) $customer->phone);
            DB::transaction(function () use ($customer, $password): void {
                $customer->forceFill([
                    'password' => $password,
                    'mac_lock_enabled' => false,
                ])->save();

                TenantActivityLog::create([
                    'tenant_id' => $customer->tenant_id,
                    'actor_type' => 'App\\Console\\Commands\\RepairCustomerPppoeAccess',
                    'actor_id' => null,
                    'actor_name' => 'Production PPPoE repair command',
                    'event_type' => 'CUSTOMER_PPPOE_ACCESS_REPAIRED',
                    'description' => "Repaired PPPoE access for customer {$customer->customer_id}; password set from mobile and MAC lock removed.",
                ]);
            });

            $mikrotikResult = $mikrotik->syncCustomerToMikrotik($customer->fresh());
            $radiusResult = $radius->syncCustomerSubscriber($customer->fresh());
            $this->line(sprintf(
                '%s: MikroTik=%s, RADIUS=%s',
                $customer->customer_id,
                !empty($mikrotikResult['success']) ? 'ok' : 'failed',
                !empty($radiusResult['success']) ? 'ok' : 'failed'
            ));
        }

        $this->info('Selected PPPoE access records were repaired and network sync was attempted.');
        return self::SUCCESS;
    }
}
