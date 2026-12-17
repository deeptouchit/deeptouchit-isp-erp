<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('tenant_internet_packages', 'ip_pool_id')) {
            Schema::table('tenant_internet_packages', function (Blueprint $table): void {
                $table->foreignId('ip_pool_id')
                    ->nullable()
                    ->after('router_id')
                    ->constrained('tenant_ip_pools')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Intentionally a no-op: this column may pre-date this migration in
        // production. Never drop a pre-existing production schema object.
    }
};
