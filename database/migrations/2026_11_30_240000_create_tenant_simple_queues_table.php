<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_simple_queues', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('router_id')->nullable()->index();
            $table->unsignedBigInteger('ip_pool_id')->nullable()->index();

            // Queue identity
            $table->string('name', 100);                    // Queue name on MikroTik
            $table->string('target', 200)->nullable();      // e.g. 10.10.0.0/16 or 192.168.1.5/32
            $table->string('queue_type', 50)->default('default'); // pcq-upload-default etc.

            // Bandwidth limits (stored in Kbps; 0 = unlimited)
            $table->unsignedBigInteger('upload_limit_kbps')->default(0);
            $table->unsignedBigInteger('download_limit_kbps')->default(0);

            // Burst
            $table->unsignedBigInteger('burst_limit_up_kbps')->default(0);
            $table->unsignedBigInteger('burst_limit_down_kbps')->default(0);
            $table->unsignedBigInteger('burst_threshold_up_kbps')->default(0);
            $table->unsignedBigInteger('burst_threshold_down_kbps')->default(0);
            $table->unsignedSmallInteger('burst_time_seconds')->default(0);

            // Priority & parent
            $table->tinyInteger('priority')->default(8);    // 1–8
            $table->string('parent_queue', 100)->nullable();
            $table->string('comment', 255)->nullable();

            // Sync state
            $table->boolean('is_active')->default(true);
            $table->boolean('is_disabled_on_mikrotik')->default(false);
            $table->boolean('is_sync_mikrotik')->default(false);
            $table->string('mikrotik_id', 50)->nullable(); // .id from RouterOS

            // Traffic stats (pulled from MikroTik, not stored permanently)
            $table->unsignedBigInteger('bytes_up')->default(0);
            $table->unsignedBigInteger('bytes_down')->default(0);
            $table->timestamp('stats_refreshed_at')->nullable();

            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('router_id')->references('id')->on('tenant_routers')->onDelete('set null');
            $table->unique(['tenant_id', 'router_id', 'name'], 'unique_tenant_router_queue');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_simple_queues');
    }
};
