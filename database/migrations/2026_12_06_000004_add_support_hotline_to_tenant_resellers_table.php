<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_resellers') && ! Schema::hasColumn('tenant_resellers', 'support_hotline')) {
            Schema::table('tenant_resellers', function (Blueprint $table): void {
                $table->string('support_hotline', 100)->nullable()->after('mobile');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_resellers') && Schema::hasColumn('tenant_resellers', 'support_hotline')) {
            Schema::table('tenant_resellers', function (Blueprint $table): void {
                $table->dropColumn('support_hotline');
            });
        }
    }
};
