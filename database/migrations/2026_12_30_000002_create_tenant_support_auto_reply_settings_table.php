<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_support_auto_reply_settings')) {
            return;
        }

        Schema::create('tenant_support_auto_reply_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();

            // Master switch
            $table->boolean('is_enabled')->default(false);

            // Welcome & Office Hours
            $table->boolean('welcome_enabled')->default(true);
            $table->text('welcome_message')->nullable();
            $table->boolean('off_hours_enabled')->default(false);
            $table->string('office_start', 10)->default('09:00');
            $table->string('office_end', 10)->default('21:00');
            $table->text('off_hours_message')->nullable();

            // Keyword / FAQ rules (zero API cost)
            $table->boolean('keyword_enabled')->default(true);
            $table->json('keyword_rules')->nullable();

            // AI Auto-Reply (Gemini / Groq Free Tier)
            $table->boolean('ai_enabled')->default(false);
            $table->string('ai_provider', 32)->default('gemini');
            $table->string('ai_model', 64)->nullable();
            $table->text('ai_api_key')->nullable();
            $table->text('ai_system_prompt')->nullable();
            $table->unsignedInteger('ai_daily_limit')->default(200);
            $table->unsignedInteger('ai_requests_today')->default(0);
            $table->date('ai_requests_date')->nullable();

            // Safety controls
            $table->boolean('stop_after_staff_reply')->default(true);
            $table->text('fallback_message')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_support_auto_reply_settings');
    }
};
