<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_customers', function (Blueprint $table): void {
            $table->boolean('mac_lock_enabled')->default(true)->after('mac_address');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_customers', function (Blueprint $table): void {
            $table->dropColumn('mac_lock_enabled');
        });
    }
};
