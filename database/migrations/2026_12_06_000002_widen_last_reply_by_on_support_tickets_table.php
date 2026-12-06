<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('support_tickets') || ! Schema::hasColumn('support_tickets', 'last_reply_by')) {
            return;
        }

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `support_tickets` MODIFY COLUMN `last_reply_by` VARCHAR(32) NULL');
        } else {
            Schema::table('support_tickets', function (Blueprint $table): void {
                $table->string('last_reply_by', 32)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Keep widened column non-destructively.
    }
};
