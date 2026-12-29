<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_whatsapp_settings')) {
            Schema::create('tenant_whatsapp_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
                $table->boolean('is_enabled')->default(false);
                $table->string('status', 30)->default('disconnected');
                $table->string('connected_phone', 30)->nullable();
                $table->unsignedInteger('daily_limit')->default(60);
                $table->unsignedInteger('delay_min_sec')->default(4);
                $table->unsignedInteger('delay_max_sec')->default(10);
                $table->timestamp('last_connected_at')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('whatsapp_logs')) {
            Schema::create('whatsapp_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->index()->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->string('phone', 25);
                $table->string('event_type', 60)->default('general')->index();
                $table->text('message');
                $table->string('status', 20)->default('queued')->index();
                $table->string('provider_message_id', 120)->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('tenant_customers') && ! Schema::hasColumn('tenant_customers', 'whatsapp_number')) {
            Schema::table('tenant_customers', function (Blueprint $table) {
                $table->string('whatsapp_number', 25)->nullable()->after('phone');
            });
        }

        if (Schema::hasTable('saas_plans')) {
            Schema::table('saas_plans', function (Blueprint $table) {
                if (! Schema::hasColumn('saas_plans', 'allow_whatsapp_gateway')) {
                    $table->boolean('allow_whatsapp_gateway')->default(false)->after('allow_customer_portal');
                }
                if (! Schema::hasColumn('saas_plans', 'whatsapp_daily_limit')) {
                    $table->unsignedInteger('whatsapp_daily_limit')->default(0)->after('allow_whatsapp_gateway');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('saas_plans')) {
            Schema::table('saas_plans', function (Blueprint $table) {
                if (Schema::hasColumn('saas_plans', 'whatsapp_daily_limit')) {
                    $table->dropColumn('whatsapp_daily_limit');
                }
                if (Schema::hasColumn('saas_plans', 'allow_whatsapp_gateway')) {
                    $table->dropColumn('allow_whatsapp_gateway');
                }
            });
        }

        if (Schema::hasTable('tenant_customers') && Schema::hasColumn('tenant_customers', 'whatsapp_number')) {
            Schema::table('tenant_customers', function (Blueprint $table) {
                $table->dropColumn('whatsapp_number');
            });
        }

        Schema::dropIfExists('whatsapp_logs');
        Schema::dropIfExists('tenant_whatsapp_settings');
    }
};
