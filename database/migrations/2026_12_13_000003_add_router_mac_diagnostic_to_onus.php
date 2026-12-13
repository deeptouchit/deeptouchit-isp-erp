<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_onus') && !Schema::hasColumn('tenant_onus', 'router_mac_diagnostic')) {
            Schema::table('tenant_onus', function (Blueprint $table): void {
                $table->string('router_mac_diagnostic', 120)->nullable()->after('router_mac_source');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_onus') && Schema::hasColumn('tenant_onus', 'router_mac_diagnostic')) {
            Schema::table('tenant_onus', function (Blueprint $table): void {
                $table->dropColumn('router_mac_diagnostic');
            });
        }
    }
};
