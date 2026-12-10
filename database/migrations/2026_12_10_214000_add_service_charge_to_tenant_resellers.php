<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_resellers') && !Schema::hasColumn('tenant_resellers', 'service_charge')) {
            Schema::table('tenant_resellers', function (Blueprint $table) {
                $table->decimal('service_charge', 12, 2)->default(0)->after('monthly_panel_charge');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_resellers') && Schema::hasColumn('tenant_resellers', 'service_charge')) {
            Schema::table('tenant_resellers', function (Blueprint $table) {
                $table->dropColumn('service_charge');
            });
        }
    }
};
