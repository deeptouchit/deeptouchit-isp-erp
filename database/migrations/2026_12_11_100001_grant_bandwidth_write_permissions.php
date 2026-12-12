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

        DB::table('tenant_roles')->where('name', 'isp_manager')->orderBy('id')
            ->chunkById(100, function ($roles): void {
                foreach ($roles as $role) {
                    $permissions = json_decode((string) $role->permissions, true);
                    if (! is_array($permissions)) {
                        continue;
                    }
                    $grant = [];
                    if (in_array('resellers.bandwidth_edit', $permissions, true)) {
                        $grant[] = 'resellers.bandwidth_sync';
                    }
                    if (in_array('resellers.billing_manage', $permissions, true) ||
                        in_array('resellers.billing_collect', $permissions, true)) {
                        $grant[] = 'resellers.bandwidth_bill_collect';
                    }
                    if ($grant) {
                        DB::table('tenant_roles')->where('id', $role->id)->update([
                            'permissions' => json_encode(array_values(array_unique([...$permissions, ...$grant])), JSON_THROW_ON_ERROR),
                            'updated_at' => now(),
                        ]);
                    }
                }
            });

        TenantRole::clearPermissionCache();
    }

    public function down(): void
    {
        // Role grants may have been customized after deployment.
    }
};
