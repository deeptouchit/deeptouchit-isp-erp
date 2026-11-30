<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('nas', 'tenant_id')) {
            Schema::table('nas', function (Blueprint $table) {
                $table->unsignedBigInteger('tenant_id')->nullable();
            });
        }
        if (!Schema::hasIndex('nas', ['nasname'], 'unique')) {
            Schema::table('nas', fn (Blueprint $table) => $table->unique('nasname', 'radius_client_address_unique'));
        }
        if (Schema::getColumnType('tenant_nas', 'secret') !== 'text') {
            Schema::table('tenant_nas', fn (Blueprint $table) => $table->text('secret')->change());
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('nas', 'radius_client_address_unique')) {
            Schema::table('nas', fn (Blueprint $table) => $table->dropUnique('radius_client_address_unique'));
        }
        // Ownership may predate this migration and must survive a rollback.
    }
};
