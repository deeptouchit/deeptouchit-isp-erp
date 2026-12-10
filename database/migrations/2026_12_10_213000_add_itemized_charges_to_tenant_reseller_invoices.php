<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_reseller_invoices')) {
            Schema::table('tenant_reseller_invoices', function (Blueprint $table) {
                if (!Schema::hasColumn('tenant_reseller_invoices', 'software_hosting_charge')) {
                    $table->decimal('software_hosting_charge', 12, 2)->default(0)->after('amount');
                }
                if (!Schema::hasColumn('tenant_reseller_invoices', 'sms_charge')) {
                    $table->decimal('sms_charge', 12, 2)->default(0)->after('software_hosting_charge');
                }
                if (!Schema::hasColumn('tenant_reseller_invoices', 'service_charge')) {
                    $table->decimal('service_charge', 12, 2)->default(0)->after('sms_charge');
                }
                if (!Schema::hasColumn('tenant_reseller_invoices', 'billed_users_count')) {
                    $table->unsignedInteger('billed_users_count')->default(0)->after('service_charge');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_reseller_invoices')) {
            Schema::table('tenant_reseller_invoices', function (Blueprint $table) {
                $cols = [];
                foreach (['software_hosting_charge', 'sms_charge', 'service_charge', 'billed_users_count'] as $col) {
                    if (Schema::hasColumn('tenant_reseller_invoices', $col)) {
                        $cols[] = $col;
                    }
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
