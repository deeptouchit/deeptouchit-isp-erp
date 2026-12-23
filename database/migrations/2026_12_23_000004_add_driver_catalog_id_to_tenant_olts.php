<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('tenant_olts') && !Schema::hasColumn('tenant_olts', 'olt_driver_id')) {
            Schema::table('tenant_olts', function (Blueprint $table): void {
                $table->foreignId('olt_driver_id')->nullable()->after('driver_key')->constrained('olt_drivers')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_olts') && Schema::hasColumn('tenant_olts', 'olt_driver_id')) {
            Schema::table('tenant_olts', function (Blueprint $table): void {
                $table->dropForeign(['olt_driver_id']);
                $table->dropColumn('olt_driver_id');
            });
        }
    }
};
