<?php

namespace App\Console\Commands;

use App\Models\TenantCustomer;
use Illuminate\Console\Command;

class InspectCustomerNetworkCommand extends Command
{
    protected $signature = 'network:customer-inspect {customer : Customer ID}';
    protected $description = 'Read-only inspection of a customer network and ONU association';

    public function handle(): int
    {
        $customer = TenantCustomer::with(['onu_device.olt', 'olt', 'router'])->find((int) $this->argument('customer'));
        if (!$customer) {
            $this->error('Customer not found.');
            return self::FAILURE;
        }

        $this->table(['Field', 'Value'], [
            ['customer_id', $customer->id],
            ['tenant_id', $customer->tenant_id],
            ['username', $customer->username],
            ['mac_address', $customer->mac_address],
            ['onu_mac_sn', $customer->onu_mac_sn],
            ['customer_olt_id', $customer->olt_id],
            ['customer_pon_port', $customer->pon_port],
            ['customer_router_id', $customer->router_id],
            ['linked_onu_id', $customer->onu_device?->id],
            ['linked_onu_olt_id', $customer->onu_device?->olt_id],
            ['linked_onu_pon_port', $customer->onu_device?->pon_port],
            ['linked_onu_number', $customer->onu_device?->onu_id],
            ['linked_onu_customer_id', $customer->onu_device?->customer_id],
            ['olt_name', $customer->onu_device?->olt?->name ?: $customer->olt?->name],
            ['olt_vendor', $customer->onu_device?->olt?->vendor ?: $customer->olt?->vendor],
            ['olt_model', $customer->onu_device?->olt?->model ?: $customer->olt?->model],
            ['olt_driver_key', $customer->onu_device?->olt?->driver_key ?: $customer->olt?->driver_key],
        ]);

        return self::SUCCESS;
    }
}
