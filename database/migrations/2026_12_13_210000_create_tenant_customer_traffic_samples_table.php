<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_customer_traffic_samples', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('tenant_customers')->cascadeOnDelete();
            $table->foreignId('router_id')->nullable()->constrained('tenant_routers')->nullOnDelete();
            $table->date('billing_month');
            $table->dateTime('sampled_at');
            $table->unsignedBigInteger('rx_bps')->default(0);
            $table->unsignedBigInteger('tx_bps')->default(0);
            $table->unsignedBigInteger('rx_bytes')->default(0);
            $table->unsignedBigInteger('tx_bytes')->default(0);
            $table->string('source', 30)->default('mikrotik');
            $table->string('status', 20)->default('online');
            $table->timestamps();

            $table->unique(['customer_id', 'sampled_at']);
            $table->index(['tenant_id', 'billing_month', 'sampled_at'], 'tcts_tenant_month_sampled_idx');
            $table->index(['customer_id', 'billing_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_customer_traffic_samples');
    }
};
