<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_customer_bandwidth_schedules')) {
            return;
        }

        Schema::create('tenant_customer_bandwidth_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('reseller_id')->nullable()->constrained('tenant_resellers')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('tenant_customers')->cascadeOnDelete();
            $table->foreignId('peak_package_id')->constrained('tenant_internet_packages')->restrictOnDelete();
            $table->foreignId('off_peak_package_id')->constrained('tenant_internet_packages')->restrictOnDelete();
            $table->time('peak_start_time');
            $table->time('peak_end_time');
            $table->json('days_of_week')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('current_mode', 20)->nullable();
            $table->string('applied_pool', 100)->nullable();
            $table->timestamp('last_applied_at')->nullable();
            $table->text('last_error')->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'customer_id'], 'uniq_tenant_customer_bw_schedule');
            $table->index(['tenant_id', 'is_active', 'reseller_id'], 'idx_bw_schedule_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_customer_bandwidth_schedules');
    }
};
