<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_onus', function (Blueprint $table): void {
            if (!Schema::hasColumn('tenant_onus', 'last_seen_at')) {
                $table->timestamp('last_seen_at')->nullable()->after('last_offline_at');
            }
        });

        $sm = Schema::getConnection()->getSchemaBuilder();
        $indexes = collect($sm->getIndexes('tenant_onus'))->pluck('name')->all();

        Schema::table('tenant_onus', function (Blueprint $table) use ($indexes): void {
            if (!in_array('tenant_onus_olt_pon_onu_unique', $indexes, true)) {
                $table->unique(['olt_id', 'pon_port', 'onu_id'], 'tenant_onus_olt_pon_onu_unique');
            }
            if (!in_array('tenant_onus_tenant_olt_idx', $indexes, true)) {
                $table->index(['tenant_id', 'olt_id'], 'tenant_onus_tenant_olt_idx');
            }
            if (!in_array('tenant_onus_tenant_customer_idx', $indexes, true)) {
                $table->index(['tenant_id', 'customer_id'], 'tenant_onus_tenant_customer_idx');
            }
            if (!in_array('tenant_onus_tenant_pppoe_idx', $indexes, true)) {
                $table->index(['tenant_id', 'pppoe_username'], 'tenant_onus_tenant_pppoe_idx');
            }
            if (!in_array('tenant_onus_tenant_router_mac_idx', $indexes, true)) {
                $table->index(['tenant_id', 'router_mac'], 'tenant_onus_tenant_router_mac_idx');
            }
            if (!in_array('tenant_onus_tenant_optical_obs_idx', $indexes, true)) {
                $table->index(['tenant_id', 'optical_observed_at'], 'tenant_onus_tenant_optical_obs_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_onus', function (Blueprint $table): void {
            $table->dropUnique('tenant_onus_olt_pon_onu_unique');
            $table->dropIndex('tenant_onus_tenant_olt_idx');
            $table->dropIndex('tenant_onus_tenant_customer_idx');
            $table->dropIndex('tenant_onus_tenant_pppoe_idx');
            $table->dropIndex('tenant_onus_tenant_router_mac_idx');
            $table->dropIndex('tenant_onus_tenant_optical_obs_idx');
            if (Schema::hasColumn('tenant_onus', 'last_seen_at')) {
                $table->dropColumn('last_seen_at');
            }
        });
    }
};
