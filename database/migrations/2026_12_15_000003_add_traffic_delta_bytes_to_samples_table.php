<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_customer_traffic_samples', function (Blueprint $table): void {
            $table->unsignedBigInteger('rx_delta_bytes')->nullable()->after('tx_bytes');
            $table->unsignedBigInteger('tx_delta_bytes')->nullable()->after('rx_delta_bytes');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_customer_traffic_samples', function (Blueprint $table): void {
            $table->dropColumn(['rx_delta_bytes', 'tx_delta_bytes']);
        });
    }
};
