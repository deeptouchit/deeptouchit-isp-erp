<?php

namespace App\Console\Commands;

use App\Models\TenantCustomer;
use App\Models\TenantOnu;
use Illuminate\Console\Command;

class InspectCustomerNetworkCommand extends Command
{
    protected $signature = 'network:customer-inspect {customer : Customer ID}';
    protected $description = 'Read-only inspection of a customer network and ONU association';

    public function handle(): int
    {
        $customer = TenantCustomer::with(['olt', 'router'])->find((int) $this->argument('customer'));
        if (!$customer) {
            $this->error('Customer not found.');
            return self::FAILURE;
        }

        $onu = $customer->onu_device;
        $onu?->load('olt');
        $candidates = TenantOnu::with('olt')->where('tenant_id', $customer->tenant_id)
            ->where(function ($query) use ($customer): void {
                $query->where('customer_id', $customer->id)
                    ->orWhere('pppoe_username', $customer->username);
                if ($customer->mac_address) {
                    $query->orWhere('router_mac', $customer->mac_address)
                        ->orWhere('mac_address', $customer->mac_address);
                }
            })->get();

        $this->table(['Field', 'Value'], [
            ['customer_id', $customer->id],
            ['tenant_id', $customer->tenant_id],
            ['username', $customer->username],
            ['mac_address', $customer->mac_address],
            ['onu_mac_sn', $customer->onu_mac_sn],
            ['customer_olt_id', $customer->olt_id],
            ['customer_pon_port', $customer->pon_port],
            ['customer_router_id', $customer->router_id],
            ['linked_onu_id', $onu?->id],
            ['linked_onu_olt_id', $onu?->olt_id],
            ['linked_onu_pon_port', $onu?->pon_port],
            ['linked_onu_number', $onu?->onu_id],
            ['linked_onu_customer_id', $onu?->customer_id],
            ['olt_name', $onu?->olt?->name ?: $customer->olt?->name],
            ['olt_vendor', $onu?->olt?->vendor ?: $customer->olt?->vendor],
            ['olt_model', $onu?->olt?->model ?: $customer->olt?->model],
            ['olt_driver_key', $onu?->olt?->driver_key ?: $customer->olt?->driver_key],
        ]);

        $this->table(['ONU ID', 'OLT', 'PON', 'ONU No', 'Customer ID', 'PPPoE', 'Router MAC', 'ONU MAC'], $candidates->map(fn (TenantOnu $candidate): array => [
            $candidate->id, $candidate->olt?->name, $candidate->pon_port, $candidate->onu_id,
            $candidate->customer_id, $candidate->pppoe_username, $candidate->router_mac, $candidate->mac_address,
        ])->all());

        return self::SUCCESS;
    }
}
