<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_portal_settings', function (Blueprint $table) {
            $table->string('live_tv_portal_url', 500)->nullable()->after('live_tv_servers');
            $table->string('live_tv_open_mode', 20)->default('portal')->after('live_tv_portal_url');
            $table->string('live_tv_dns_status', 20)->default('pending')->after('live_tv_open_mode');
            $table->timestamp('live_tv_dns_verified_at')->nullable()->after('live_tv_dns_status');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_portal_settings', function (Blueprint $table) {
            $table->dropColumn([
                'live_tv_portal_url',
                'live_tv_open_mode',
                'live_tv_dns_status',
                'live_tv_dns_verified_at',
            ]);
        });
    }
};
