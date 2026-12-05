<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'reseller_vat_exclusion_enabled')) {
                $table->boolean('reseller_vat_exclusion_enabled')->default(true)->after('status');
            }
            if (! Schema::hasColumn('tenants', 'reseller_vat_rate')) {
                $table->decimal('reseller_vat_rate', 5, 2)->default(5.00)->after('reseller_vat_exclusion_enabled');
            }
            if (! Schema::hasColumn('tenants', 'reseller_vat_threshold')) {
                $table->decimal('reseller_vat_threshold', 10, 2)->default(500.00)->after('reseller_vat_rate');
            }
        });

        Schema::table('tenant_resellers', function (Blueprint $table) {
            if (! Schema::hasColumn('tenant_resellers', 'exclude_vat_from_commission')) {
                $table->boolean('exclude_vat_from_commission')->default(true)->after('commission_rate');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_resellers', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_resellers', 'exclude_vat_from_commission')) {
                $table->dropColumn('exclude_vat_from_commission');
            }
        });

        Schema::table('tenants', function (Blueprint $table) {
            $dropCols = array_values(array_filter([
                Schema::hasColumn('tenants', 'reseller_vat_exclusion_enabled') ? 'reseller_vat_exclusion_enabled' : null,
                Schema::hasColumn('tenants', 'reseller_vat_rate') ? 'reseller_vat_rate' : null,
                Schema::hasColumn('tenants', 'reseller_vat_threshold') ? 'reseller_vat_threshold' : null,
            ]));
            if (! empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
