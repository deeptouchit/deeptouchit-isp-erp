<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tenant_customers') || Schema::hasColumn('tenant_customers', 'coverage_zone_id')) {
            return;
        }

        Schema::table('tenant_customers', function (Blueprint $table): void {
            $table->foreignId('coverage_zone_id')->nullable()->after('reseller_id')
                ->constrained('tenant_coverage_zones')->nullOnDelete();
        });

        if (Schema::hasColumn('tenant_customers', 'zone_id')) {
            DB::table('tenant_customers')->whereNull('coverage_zone_id')
                ->whereNotNull('zone_id')
                ->update(['coverage_zone_id' => DB::raw('zone_id')]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_customers') && Schema::hasColumn('tenant_customers', 'coverage_zone_id')) {
            Schema::table('tenant_customers', function (Blueprint $table): void {
                $table->dropForeign(['coverage_zone_id']);
                $table->dropColumn('coverage_zone_id');
            });
        }
    }
};
