<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('owner_sms_gateways', function (Blueprint $table) {
            $table->decimal('selling_rate_per_part', 10, 4)->nullable()->after('rate_per_part');
        });
    }

    public function down(): void
    {
        Schema::table('owner_sms_gateways', function (Blueprint $table) {
            $table->dropColumn('selling_rate_per_part');
        });
    }
};
