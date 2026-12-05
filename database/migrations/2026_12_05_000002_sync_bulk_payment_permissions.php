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
                    ->whereIn('name', ['isp_manager', 'reseller_admin'])
                    ->get()
                    ->each(function (TenantRole $role): void {
                        $perms = is_array($role->permissions) ? $role->permissions : [];
                        $updated = array_values(array_unique(array_merge($perms, [
                            'customers.bulk_payments_access',
                            'customers.bulk_payments',
                        ])));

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
