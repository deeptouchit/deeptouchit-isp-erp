<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_upstream_mrtg_samples')) {
            Schema::create('tenant_upstream_mrtg_samples', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('upstream_link_id')->nullable()->constrained('tenant_upstream_links')->cascadeOnDelete();
                $table->foreignId('router_id')->constrained('tenant_routers')->cascadeOnDelete();
                $table->string('interface_name', 120);
                $table->timestamp('sampled_at');
                $table->unsignedBigInteger('rx_bytes')->default(0);
                $table->unsignedBigInteger('tx_bytes')->default(0);
                $table->unsignedBigInteger('rx_bps')->default(0);
                $table->unsignedBigInteger('tx_bps')->default(0);
                $table->unsignedInteger('elapsed_seconds')->nullable();
                $table->boolean('is_counter_reset')->default(false);
                $table->string('source', 24)->default('mikrotik');
                $table->timestamps();

                $table->index(['tenant_id', 'router_id', 'interface_name', 'sampled_at'], 'idx_upstream_mrtg_target_time');
                $table->index(['upstream_link_id', 'sampled_at'], 'idx_upstream_mrtg_link_time');
                $table->index(['sampled_at'], 'idx_upstream_mrtg_sampled_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_upstream_mrtg_samples');
    }
};
