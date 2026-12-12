<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_routers') || Schema::hasColumn('tenant_routers', 'radius_host')) {
            return;
        }

        Schema::table('tenant_routers', function (Blueprint $table): void {
            $table->string('radius_host', 255)->nullable()->after('ip_address');
            $table->index(['tenant_id', 'radius_host'], 'tenant_routers_tenant_radius_host_index');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tenant_routers') || ! Schema::hasColumn('tenant_routers', 'radius_host')) {
            return;
        }

        Schema::table('tenant_routers', function (Blueprint $table): void {
            $table->dropIndex('tenant_routers_tenant_radius_host_index');
            $table->dropColumn('radius_host');
        });
    }
};
