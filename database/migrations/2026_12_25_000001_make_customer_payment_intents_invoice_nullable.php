<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('ALTER TABLE customer_payment_intents MODIFY invoice_id BIGINT UNSIGNED NULL');
        } else {
            Schema::table('customer_payment_intents', function (Blueprint $table): void {
                $table->unsignedBigInteger('invoice_id')->nullable()->change();
            });
        }

        if (! Schema::hasColumn('customer_payment_intents', 'months')) {
            Schema::table('customer_payment_intents', function (Blueprint $table): void {
                $table->unsignedTinyInteger('months')->default(1)->after('invoice_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('customer_payment_intents', 'months')) {
            Schema::table('customer_payment_intents', function (Blueprint $table): void {
                $table->dropColumn('months');
            });
        }
    }
};
