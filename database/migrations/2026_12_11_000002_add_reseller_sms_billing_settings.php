<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_resellers', function (Blueprint $table) {
            $table->decimal('sms_charge', 12, 4)->default(0)->change();
            $table->unsignedInteger('sms_per_customer')->default(4)->after('sms_charge');
        });

        Schema::table('tenant_reseller_invoices', function (Blueprint $table) {
            $table->unsignedInteger('billed_sms_count')->default(0)->after('billed_users_count');
            $table->decimal('sms_unit_price', 12, 4)->default(0)->after('billed_sms_count');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_reseller_invoices', function (Blueprint $table) {
            $table->dropColumn(['billed_sms_count', 'sms_unit_price']);
        });

        Schema::table('tenant_resellers', function (Blueprint $table) {
            $table->dropColumn('sms_per_customer');
            $table->decimal('sms_charge', 12, 2)->default(0)->change();
        });
    }
};
