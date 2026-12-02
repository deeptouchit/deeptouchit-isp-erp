<?php

use App\Models\Tenant;
use App\Models\TenantPermission;
use App\Models\TenantRole;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Tenant::query()->select('id')->chunkById(100, function ($tenants) {
            foreach ($tenants as $tenant) {
                $tenantId = (int) $tenant->id;
                TenantPermission::syncCatalogForTenant($tenantId);
                TenantRole::syncStandardRolesForTenant($tenantId);
            }
        });
    }

    public function down(): void
    {
        // Non-destructive catalog synchronization
    }
};
