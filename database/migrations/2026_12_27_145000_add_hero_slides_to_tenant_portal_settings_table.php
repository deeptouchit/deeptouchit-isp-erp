<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_portal_settings', function (Blueprint $table) {
            $table->json('hero_slides')->nullable()->after('footer_logo');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_portal_settings', function (Blueprint $table) {
            $table->dropColumn('hero_slides');
        });
    }
};
