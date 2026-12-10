<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tenants')) return;

        Schema::table('tenants', function (Blueprint $table) {
            if (!Schema::hasColumn('tenants', 'map_center_lat')) {
                $table->decimal('map_center_lat', 10, 7)->nullable()->after('id');
            }
            if (!Schema::hasColumn('tenants', 'map_center_lng')) {
                $table->decimal('map_center_lng', 10, 7)->nullable()->after('map_center_lat');
            }
            if (!Schema::hasColumn('tenants', 'map_default_zoom')) {
                $table->unsignedSmallInteger('map_default_zoom')->default(13)->after('map_center_lng');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $cols = [];
            foreach (['map_center_lat', 'map_center_lng', 'map_default_zoom'] as $c) {
                if (Schema::hasColumn('tenants', $c)) $cols[] = $c;
            }
            if ($cols) $table->dropColumn($cols);
        });
    }
};
