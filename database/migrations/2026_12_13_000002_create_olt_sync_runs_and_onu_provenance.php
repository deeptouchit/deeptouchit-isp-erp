<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tenant_olt_sync_runs')) {
            Schema::create('tenant_olt_sync_runs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('olt_id')->nullable()->constrained('tenant_olts')->nullOnDelete();
                $table->uuid('operation_uuid')->unique();
                $table->string('trigger', 30)->default('scheduled');
                $table->string('status', 20)->default('running');
                $table->string('source', 40)->nullable();
                $table->boolean('inventory_complete')->nullable();
                $table->unsignedInteger('onus_seen')->default(0);
                $table->unsignedInteger('onus_online')->default(0);
                $table->unsignedInteger('router_macs_seen')->default(0);
                $table->unsignedInteger('duration_ms')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->text('error_summary')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->index(['tenant_id', 'status']);
                $table->index(['olt_id', 'started_at']);
            });
        }

        if (Schema::hasTable('tenant_onus')) {
            Schema::table('tenant_onus', function (Blueprint $table): void {
                if (!Schema::hasColumn('tenant_onus', 'data_source')) {
                    $table->string('data_source', 40)->nullable();
                }
                if (!Schema::hasColumn('tenant_onus', 'data_confidence')) {
                    $table->string('data_confidence', 20)->nullable();
                }
                if (!Schema::hasColumn('tenant_onus', 'router_mac_source')) {
                    $table->string('router_mac_source', 40)->nullable();
                }
                if (!Schema::hasColumn('tenant_onus', 'router_mac_observed_at')) {
                    $table->timestamp('router_mac_observed_at')->nullable();
                }
                if (!Schema::hasColumn('tenant_onus', 'last_seen_at')) {
                    $table->timestamp('last_seen_at')->nullable();
                }
                if (!Schema::hasColumn('tenant_onus', 'sync_run_id')) {
                    $table->foreignId('sync_run_id')->nullable()->constrained('tenant_olt_sync_runs')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_onus') && Schema::hasColumn('tenant_onus', 'sync_run_id')) {
            Schema::table('tenant_onus', function (Blueprint $table): void {
                $table->dropForeign(['sync_run_id']);
                $table->dropColumn(['sync_run_id', 'data_source', 'data_confidence', 'router_mac_source', 'router_mac_observed_at', 'last_seen_at']);
            });
        }

        Schema::dropIfExists('tenant_olt_sync_runs');
    }
};
