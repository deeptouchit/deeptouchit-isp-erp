<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->boolean('platform_sms_enabled')->default(false);
        });
        Schema::table('tenant_subscriptions', function (Blueprint $table): void {
            $table->date('previous_sms_cycle_start')->nullable();
            $table->date('previous_sms_cycle_end')->nullable();
        });
        Schema::create('tenant_sms_cycle_usage', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('cycle_start');
            $table->unsignedInteger('parts_used')->default(0);
            $table->primary(['tenant_id', 'cycle_start']);
        });
        DB::table('tenants')->whereNotNull('saas_plan_id')->update(['platform_sms_enabled' => true]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_sms_cycle_usage');
        Schema::table('tenant_subscriptions', fn (Blueprint $table) => $table->dropColumn(['previous_sms_cycle_start', 'previous_sms_cycle_end']));
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('platform_sms_enabled'));
    }
};
