<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tenant_automation_settings')) {
            return;
        }

        Schema::table('tenant_automation_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_automation_settings', 'reseller_invoices_enabled')) {
                $table->boolean('reseller_invoices_enabled')->default(true)->after('expiry_reminders_enabled');
            }
            if (!Schema::hasColumn('tenant_automation_settings', 'reseller_invoice_day')) {
                $table->unsignedTinyInteger('reseller_invoice_day')->default(1)->after('reseller_invoices_enabled');
            }
            if (!Schema::hasColumn('tenant_automation_settings', 'reseller_invoice_time')) {
                $table->string('reseller_invoice_time', 10)->default('00:15')->after('reseller_invoice_day');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('tenant_automation_settings')) {
            return;
        }

        Schema::table('tenant_automation_settings', function (Blueprint $table) {
            $cols = [];
            foreach (['reseller_invoices_enabled', 'reseller_invoice_day', 'reseller_invoice_time'] as $col) {
                if (Schema::hasColumn('tenant_automation_settings', $col)) {
                    $cols[] = $col;
                }
            }
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
