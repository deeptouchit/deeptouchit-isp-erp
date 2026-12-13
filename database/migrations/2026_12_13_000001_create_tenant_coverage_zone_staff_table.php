<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tenant_coverage_zone_staff')) {
            Schema::create('tenant_coverage_zone_staff', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_coverage_zone_id')->constrained('tenant_coverage_zones')->cascadeOnDelete();
                $table->foreignId('staff_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['tenant_coverage_zone_id', 'staff_id'], 'zone_staff_unique');
                $table->index(['staff_id', 'tenant_coverage_zone_id'], 'zone_staff_lookup');
            });
        } else {
            $indexes = collect(Schema::getIndexes('tenant_coverage_zone_staff'))->pluck('name');
            if (!$indexes->contains('zone_staff_unique')) {
                Schema::table('tenant_coverage_zone_staff', fn (Blueprint $table) => $table->unique(['tenant_coverage_zone_id', 'staff_id'], 'zone_staff_unique'));
            }
        }

        DB::table('tenant_coverage_zones')->whereNotNull('staff_id')->orderBy('id')->eachById(function ($zone) {
            DB::table('tenant_coverage_zone_staff')->insertOrIgnore([
                'tenant_coverage_zone_id' => $zone->id,
                'staff_id' => $zone->staff_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_coverage_zone_staff');
    }
};
