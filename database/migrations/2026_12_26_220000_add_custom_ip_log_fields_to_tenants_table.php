<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'ip_log_mode')) {
                $table->string('ip_log_mode', 20)->default('platform')->after('ip_log_enabled');
            }
            if (! Schema::hasColumn('tenants', 'custom_log_api_url')) {
                $table->string('custom_log_api_url', 255)->nullable()->after('ip_log_mode');
            }
            if (! Schema::hasColumn('tenants', 'custom_log_api_token')) {
                $table->text('custom_log_api_token')->nullable()->after('custom_log_api_url');
            }
            if (! Schema::hasColumn('tenants', 'custom_syslog_target')) {
                $table->string('custom_syslog_target', 100)->nullable()->after('custom_log_api_token');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('tenants', 'ip_log_mode') ? 'ip_log_mode' : null,
                Schema::hasColumn('tenants', 'custom_log_api_url') ? 'custom_log_api_url' : null,
                Schema::hasColumn('tenants', 'custom_log_api_token') ? 'custom_log_api_token' : null,
                Schema::hasColumn('tenants', 'custom_syslog_target') ? 'custom_syslog_target' : null,
            ]);
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
