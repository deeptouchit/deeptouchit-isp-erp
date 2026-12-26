<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tenants', 'ip_log_enabled')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->boolean('ip_log_enabled')->default(false)->after('platform_sms_enabled');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenants', 'ip_log_enabled')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->dropColumn('ip_log_enabled');
            });
        }
    }
};
