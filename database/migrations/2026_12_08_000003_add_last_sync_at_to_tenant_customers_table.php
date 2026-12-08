<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_customers') || Schema::hasColumn('tenant_customers', 'last_sync_at')) {
            return;
        }

        Schema::table('tenant_customers', function (Blueprint $table) {
            $table->timestamp('last_sync_at')->nullable()->after('last_online_at');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_customers') && Schema::hasColumn('tenant_customers', 'last_sync_at')) {
            Schema::table('tenant_customers', function (Blueprint $table) {
                $table->dropColumn('last_sync_at');
            });
        }
    }
};
