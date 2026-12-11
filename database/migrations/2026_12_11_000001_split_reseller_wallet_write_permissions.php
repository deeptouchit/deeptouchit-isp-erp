<?php

use App\Models\TenantRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_roles')) {
            return;
        }

        DB::table('tenant_roles')
            ->whereIn('name', ['isp_admin', 'isp_manager'])
            ->orderBy('id')
            ->chunkById(100, function ($roles): void {
                foreach ($roles as $role) {
                    $permissions = json_decode((string) $role->permissions, true);
                    if (! is_array($permissions) || ! in_array('resellers.wallet', $permissions, true)) {
                        continue;
                    }

                    $updated = array_values(array_unique(array_merge($permissions, [
                        'resellers.wallet_adjust',
                        'resellers.wallet_credit_limit',
                    ])));

                    DB::table('tenant_roles')->where('id', $role->id)->update([
                        'permissions' => json_encode($updated, JSON_THROW_ON_ERROR),
                        'updated_at' => now(),
                    ]);
                }
            });

        TenantRole::clearPermissionCache();
    }

    public function down(): void
    {
        // Role permissions may be customized after this migration; do not revoke them on rollback.
    }
};
