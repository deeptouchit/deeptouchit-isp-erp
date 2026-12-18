<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE tenants MODIFY COLUMN status ENUM('active', 'trial', 'suspended', 'pending', 'cancelled') NOT NULL DEFAULT 'active'");
        } else {
            Schema::table('tenants', function (Blueprint $table) {
                $table->string('status', 30)->default('active')->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::table('tenants')->where('status', 'trial')->exists()) {
            throw new \RuntimeException('Cannot rollback tenants.status ENUM while trial tenant rows exist.');
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE tenants MODIFY COLUMN status ENUM('active', 'suspended', 'pending', 'cancelled') NOT NULL DEFAULT 'active'");
        }
    }
};
