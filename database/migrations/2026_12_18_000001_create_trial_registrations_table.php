<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trial_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('saas_plan_id')->constrained('saas_plans')->cascadeOnDelete();
            $table->string('company_name');
            $table->string('admin_name');
            $table->string('email')->index();
            $table->string('normalized_phone', 30)->index();
            $table->string('slug', 60)->index();
            $table->enum('billing_cycle', ['monthly', 'yearly'])->default('monthly');
            $table->string('password_hash');
            $table->string('otp_hash');
            $table->timestamp('otp_expires_at');
            $table->unsignedTinyInteger('otp_attempts')->default(0);
            $table->timestamp('otp_sent_at')->nullable();
            $table->unsignedTinyInteger('otp_resend_count')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('provisioned_tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('status', 30)->default('pending_otp')->index();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trial_registrations');
    }
};
