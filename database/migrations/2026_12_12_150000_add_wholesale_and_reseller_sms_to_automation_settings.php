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
            if (!Schema::hasColumn('tenant_automation_settings', 'reseller_invoice_sms_enabled')) {
                $table->boolean('reseller_invoice_sms_enabled')->default(true)->after('reseller_invoice_time');
            }
            if (!Schema::hasColumn('tenant_automation_settings', 'wholesale_billing_enabled')) {
                $table->boolean('wholesale_billing_enabled')->default(true)->after('reseller_invoice_sms_enabled');
            }
            if (!Schema::hasColumn('tenant_automation_settings', 'wholesale_billing_day')) {
                $table->unsignedTinyInteger('wholesale_billing_day')->default(1)->after('wholesale_billing_enabled');
            }
            if (!Schema::hasColumn('tenant_automation_settings', 'wholesale_billing_time')) {
                $table->string('wholesale_billing_time', 10)->default('00:25')->after('wholesale_billing_day');
            }
            if (!Schema::hasColumn('tenant_automation_settings', 'wholesale_billing_sms_enabled')) {
                $table->boolean('wholesale_billing_sms_enabled')->default(true)->after('wholesale_billing_time');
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
            foreach ([
                'reseller_invoice_sms_enabled',
                'wholesale_billing_enabled',
                'wholesale_billing_day',
                'wholesale_billing_time',
                'wholesale_billing_sms_enabled',
            ] as $col) {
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
