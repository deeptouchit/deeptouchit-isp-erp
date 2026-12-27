<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_portal_settings', function (Blueprint $table) {
            $table->boolean('live_tv_ip_lock_enabled')->default(false)->after('live_tv_dns_verified_at');
            $table->text('live_tv_allowed_ips')->nullable()->after('live_tv_ip_lock_enabled');
            $table->string('live_tv_blocked_message', 500)->nullable()->after('live_tv_allowed_ips');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_portal_settings', function (Blueprint $table) {
            $table->dropColumn([
                'live_tv_ip_lock_enabled',
                'live_tv_allowed_ips',
                'live_tv_blocked_message',
            ]);
        });
    }
};
