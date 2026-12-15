<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_automation_settings')) {
            return;
        }

        Schema::table('tenant_automation_settings', function (Blueprint $table): void {
            $table->time('billing_generation_time')->nullable()->default(null)->change();
            $table->time('auto_cut_time')->nullable()->default(null)->change();
            $table->time('reminder_dispatch_time')->nullable()->default(null)->change();
            $table->time('backup_time')->nullable()->default(null)->change();
            $table->string('backup_frequency', 20)->nullable()->default(null)->change();
            $table->unsignedTinyInteger('reseller_invoice_day')->nullable()->default(null)->change();
            $table->string('reseller_invoice_time', 10)->nullable()->default(null)->change();
            $table->unsignedTinyInteger('wholesale_billing_day')->nullable()->default(null)->change();
            $table->string('wholesale_billing_time', 10)->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tenant_automation_settings')) {
            return;
        }

        Schema::table('tenant_automation_settings', function (Blueprint $table): void {
            $table->time('billing_generation_time')->default('00:05')->change();
            $table->time('auto_cut_time')->default('02:00')->change();
            $table->time('reminder_dispatch_time')->default('10:00')->change();
            $table->time('backup_time')->default('03:00')->change();
            $table->string('backup_frequency', 20)->default('daily')->change();
            $table->unsignedTinyInteger('reseller_invoice_day')->default(1)->change();
            $table->string('reseller_invoice_time', 10)->default('00:15')->change();
            $table->unsignedTinyInteger('wholesale_billing_day')->default(1)->change();
            $table->string('wholesale_billing_time', 10)->default('00:25')->change();
        });
    }
};
