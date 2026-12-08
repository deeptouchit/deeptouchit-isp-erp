<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_offers') || Schema::hasColumn('tenant_offers', 'thumbnail_path')) {
            return;
        }

        Schema::table('tenant_offers', function (Blueprint $table) {
            $table->string('thumbnail_path')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_offers') && Schema::hasColumn('tenant_offers', 'thumbnail_path')) {
            Schema::table('tenant_offers', function (Blueprint $table) {
                $table->dropColumn('thumbnail_path');
            });
        }
    }
};
