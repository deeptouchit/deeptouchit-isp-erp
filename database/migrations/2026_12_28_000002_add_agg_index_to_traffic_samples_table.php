<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX_NAME = 'tcts_agg_group_router_sampled_idx';

    public function up(): void
    {
        if (! Schema::hasTable('tenant_customer_traffic_samples')) {
            return;
        }

        if (Schema::hasIndex('tenant_customer_traffic_samples', self::INDEX_NAME)) {
            return;
        }

        Schema::table('tenant_customer_traffic_samples', function (Blueprint $table): void {
            $table->index(
                ['tenant_id', 'customer_id', 'billing_month', 'router_id', 'sampled_at'],
                self::INDEX_NAME
            );
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tenant_customer_traffic_samples')) {
            return;
        }

        if (! Schema::hasIndex('tenant_customer_traffic_samples', self::INDEX_NAME)) {
            return;
        }

        Schema::table('tenant_customer_traffic_samples', function (Blueprint $table): void {
            $table->dropIndex(self::INDEX_NAME);
        });
    }
};
