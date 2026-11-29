<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sms_logs', 'status')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE sms_logs MODIFY status ENUM('sent','delivered','failed','pending') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql' && Schema::hasColumn('sms_logs', 'status')) {
            DB::statement("ALTER TABLE sms_logs MODIFY status ENUM('sent','failed','pending') NOT NULL DEFAULT 'pending'");
        }
    }
};
