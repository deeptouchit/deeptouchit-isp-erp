<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tenant_onu_operations')) {
            Schema::create('tenant_onu_operations', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->unsignedBigInteger('olt_id')->nullable()->index();
                $table->unsignedBigInteger('onu_id')->nullable()->index();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('operation_uuid', 64)->unique();
                $table->string('operation_type', 50); // configure, sync, reboot, factory_reset
                $table->string('state', 20)->default('pending'); // pending, running, applied, partial, failed, completed
                $table->json('command_results')->nullable();
                $table->json('verification_result')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'state'], 'onu_ops_tenant_state_idx');
            });
        }

        if (Schema::hasTable('tenant_olts') && !Schema::hasColumn('tenant_olts', 'verify_tls')) {
            Schema::table('tenant_olts', function (Blueprint $table): void {
                $table->boolean('verify_tls')->default(false)->after('api_port');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_onu_operations');
        if (Schema::hasTable('tenant_olts') && Schema::hasColumn('tenant_olts', 'verify_tls')) {
            Schema::table('tenant_olts', function (Blueprint $table): void {
                $table->dropColumn('verify_tls');
            });
        }
    }
};
