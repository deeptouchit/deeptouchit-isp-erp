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
                TenantPermission::ensureDefaultPermissionsForTenant((int) $tenant->id);
                TenantRole::syncStandardRolesForTenant((int) $tenant->id);
            }
        });
    }

    public function down(): void
    {
        // Non-destructive role label standardization
    }
};
