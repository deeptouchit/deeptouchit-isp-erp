<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tenants', 'alt_phone')) {
            Schema::table('tenants', function (Blueprint $table): void {
                $table->string('alt_phone', 20)->nullable()->after('phone');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenants', 'alt_phone')) {
            Schema::table('tenants', function (Blueprint $table): void {
                $table->dropColumn('alt_phone');
            });
        }
    }
};
