<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tenant_customer_traffic_monthly', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('tenant_customers')->cascadeOnDelete();
            $table->date('billing_month');
            $table->unsignedBigInteger('rx_bytes')->default(0);
            $table->unsignedBigInteger('tx_bytes')->default(0);
            $table->unsignedBigInteger('peak_rx_bps')->default(0);
            $table->unsignedBigInteger('peak_tx_bps')->default(0);
            $table->unsignedInteger('sample_count')->default(0);
            $table->dateTime('aggregated_at')->nullable();
            $table->timestamps();
            $table->unique(['customer_id', 'billing_month']);
            $table->index(['tenant_id', 'billing_month']);
        });
    }

    public function down(): void { Schema::dropIfExists('tenant_customer_traffic_monthly'); }
};
