<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('saas_plans', 'sms_parts_per_cycle')) {
            Schema::table('saas_plans', function (Blueprint $table): void {
                $table->unsignedInteger('sms_parts_per_cycle')->default(50)->after('customer_limit');
            });
        }

        DB::table('saas_plans')->where('sms_parts_per_cycle', 50)->update([
            'sms_parts_per_cycle' => DB::raw('(customer_limit * 2) + 50'),
        ]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('saas_plans', 'sms_parts_per_cycle')) {
            Schema::table('saas_plans', fn (Blueprint $table) => $table->dropColumn('sms_parts_per_cycle'));
        }
    }
};
