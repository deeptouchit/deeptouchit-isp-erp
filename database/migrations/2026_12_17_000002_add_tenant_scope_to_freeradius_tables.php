<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['radcheck', 'radreply', 'radusergroup', 'radgroupreply', 'radgroupcheck'] as $tableName) {
            if (!Schema::hasColumn($tableName, 'tenant_id')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->unsignedBigInteger('tenant_id')->nullable()->index();
                });
            }
        }
    }

    public function down(): void
    {
        // Intentionally a no-op: tenant_id may pre-date this migration in
        // production. Never drop a pre-existing production schema object.
    }
};
