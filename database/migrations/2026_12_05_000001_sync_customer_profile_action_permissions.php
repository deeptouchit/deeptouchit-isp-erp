<?php

use App\Models\Tenant;
use App\Models\TenantPermission;
use App\Models\TenantRole;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $editDerivedPermissions = [
            'customers.pppoe_edit',
            'customers.package_edit',
            'customers.note_edit',
            'customers.transfer_reseller',
        ];
        $invoiceEditDerivedPermissions = [
            'customers.bill_edit',
            'customers.cycle_edit',
            'customers.due_edit',
        ];

        Tenant::query()->select('id')->chunkById(100, function ($tenants) use ($editDerivedPermissions, $invoiceEditDerivedPermissions): void {
            foreach ($tenants as $tenant) {
                $tenantId = (int) $tenant->id;
                TenantPermission::syncCatalogForTenant($tenantId);
                TenantRole::syncStandardRolesForTenant($tenantId);

                TenantRole::where('tenant_id', $tenantId)
                    ->whereNotIn('name', ['isp_admin', 'isp_collector', 'reseller_collector'])
                    ->get()
                    ->each(function (TenantRole $role) use ($editDerivedPermissions, $invoiceEditDerivedPermissions): void {
                        $perms = is_array($role->permissions) ? $role->permissions : [];
                        $updated = $perms;

                        if (in_array('customers.edit', $perms, true)) {
                            $toAdd = $editDerivedPermissions;
                            if (str_starts_with((string) $role->name, 'reseller_')) {
                                $toAdd = array_values(array_diff($toAdd, ['customers.transfer_reseller']));
                            }
                            $updated = array_merge($updated, $toAdd);
                        }

                        if (in_array('billing.invoices_edit', $perms, true)) {
                            $updated = array_merge($updated, $invoiceEditDerivedPermissions);
                        }

                        $updated = array_values(array_unique($updated));
                        if ($updated !== $perms) {
                            $role->permissions = $updated;
                            $role->save();
                        }
                    });
            }
        });
    }

    public function down(): void
    {
        // Non-destructive permission catalog sync
    }
};
