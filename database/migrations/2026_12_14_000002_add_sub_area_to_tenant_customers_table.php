<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('tenant_customers', 'sub_area')) {
            Schema::table('tenant_customers', function (Blueprint $table): void {
                $table->string('sub_area', 191)->nullable();
                if (Schema::hasColumn('tenant_customers', 'zone_id')) {
                    $table->index(['tenant_id', 'zone_id', 'sub_area']);
                } else {
                    $table->index(['tenant_id', 'sub_area']);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenant_customers', 'sub_area')) {
            Schema::table('tenant_customers', function (Blueprint $table): void {
                $table->dropIndex(['tenant_customers_tenant_id_zone_id_sub_area_index']);
                $table->dropColumn('sub_area');
            });
        }
    }
};
