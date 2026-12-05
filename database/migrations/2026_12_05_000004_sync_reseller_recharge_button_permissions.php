<?php

use App\Models\Tenant;
use App\Models\TenantPermission;
use App\Models\TenantRole;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Tenant::query()->select('id')->chunkById(100, function ($tenants): void {
            foreach ($tenants as $tenant) {
                $tenantId = (int) $tenant->id;
                TenantPermission::syncCatalogForTenant($tenantId);
                TenantRole::syncStandardRolesForTenant($tenantId);

                TenantRole::where('tenant_id', $tenantId)
                    ->whereNotIn('name', ['isp_admin', 'isp_collector', 'reseller_collector'])
                    ->get()
                    ->each(function (TenantRole $role): void {
                        $perms = is_array($role->permissions) ? $role->permissions : [];
                        $updated = $perms;

                        if (in_array('resellers.recharge_create', $perms, true)) {
                            $updated[] = 'resellers.recharge_online';
                        }

                        if (in_array('resellers.export', $perms, true) || in_array('resellers.ledger_export', $perms, true)) {
                            $updated[] = 'resellers.recharge_print';
                            $updated[] = 'resellers.recharge_export';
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
