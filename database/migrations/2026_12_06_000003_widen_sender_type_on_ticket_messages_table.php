<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ticket_messages') || ! Schema::hasColumn('ticket_messages', 'sender_type')) {
            return;
        }

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `ticket_messages` MODIFY COLUMN `sender_type` VARCHAR(32) NOT NULL DEFAULT 'tenant'");
        } else {
            Schema::table('ticket_messages', function (Blueprint $table): void {
                $table->string('sender_type', 32)->default('tenant')->change();
            });
        }
    }

    public function down(): void
    {
        // Keep widened column non-destructively.
    }
};
