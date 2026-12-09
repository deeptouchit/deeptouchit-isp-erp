<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payment_gateways') && ! Schema::hasColumn('payment_gateways', 'logo_path')) {
            Schema::table('payment_gateways', function (Blueprint $table): void {
                $table->string('logo_path', 255)->nullable()->after('category');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payment_gateways') && Schema::hasColumn('payment_gateways', 'logo_path')) {
            Schema::table('payment_gateways', function (Blueprint $table): void {
                $table->dropColumn('logo_path');
            });
        }
    }
};
