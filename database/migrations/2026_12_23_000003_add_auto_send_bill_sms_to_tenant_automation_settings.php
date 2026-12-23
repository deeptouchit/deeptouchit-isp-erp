<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_automation_settings')
            || Schema::hasColumn('tenant_automation_settings', 'auto_send_bill_sms')) {
            return;
        }

        Schema::table('tenant_automation_settings', function (Blueprint $table): void {
            $table->boolean('auto_send_bill_sms')->default(false)->after('billing_generation_day');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_automation_settings')
            && Schema::hasColumn('tenant_automation_settings', 'auto_send_bill_sms')) {
            Schema::table('tenant_automation_settings', function (Blueprint $table): void {
                $table->dropColumn('auto_send_bill_sms');
            });
        }
    }
};
