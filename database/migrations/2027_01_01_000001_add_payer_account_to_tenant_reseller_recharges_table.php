<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_reseller_recharges') && ! Schema::hasColumn('tenant_reseller_recharges', 'payer_account')) {
            Schema::table('tenant_reseller_recharges', function (Blueprint $table) {
                $table->string('payer_account', 64)->nullable()->after('gateway_trx_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_reseller_recharges') && Schema::hasColumn('tenant_reseller_recharges', 'payer_account')) {
            Schema::table('tenant_reseller_recharges', function (Blueprint $table) {
                $table->dropColumn('payer_account');
            });
        }
    }
};
