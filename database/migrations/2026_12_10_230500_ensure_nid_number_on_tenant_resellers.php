<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_resellers') && !Schema::hasColumn('tenant_resellers', 'nid_number')) {
            Schema::table('tenant_resellers', function (Blueprint $table) {
                $table->string('nid_number', 50)->nullable()->after('address');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_resellers') && Schema::hasColumn('tenant_resellers', 'nid_number')) {
            Schema::table('tenant_resellers', function (Blueprint $table) {
                $table->dropColumn('nid_number');
            });
        }
    }
};
