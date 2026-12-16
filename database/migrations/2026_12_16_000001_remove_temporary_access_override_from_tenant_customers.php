<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasSubAreaIndexColumns = Schema::hasColumn('tenant_customers', 'tenant_id')
            && Schema::hasColumn('tenant_customers', 'zone_id')
            && Schema::hasColumn('tenant_customers', 'sub_area');

        foreach (['tenant_customers_tenant_id_zone_id_sub_area_index', 'tenant_customers_temporary_access_until_index', 'tenant_customers_temporary_access_granted_by_index'] as $index) {
            try {
                Schema::table('tenant_customers', function (Blueprint $table) use ($index): void {
                    $table->dropIndex($index);
                });
            } catch (Throwable) {
                // Older SQLite test schemas may not have this index.
            }
        }

        $columns = array_values(array_filter([
            Schema::hasColumn('tenant_customers', 'temporary_access_until') ? 'temporary_access_until' : null,
            Schema::hasColumn('tenant_customers', 'temporary_access_reason') ? 'temporary_access_reason' : null,
            Schema::hasColumn('tenant_customers', 'temporary_access_granted_by') ? 'temporary_access_granted_by' : null,
        ]));

        if ($columns !== []) {
            Schema::table('tenant_customers', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }

        if ($hasSubAreaIndexColumns) {
            Schema::table('tenant_customers', function (Blueprint $table): void {
                $table->index(['tenant_id', 'zone_id', 'sub_area']);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('tenant_customers', 'temporary_access_until')) {
            Schema::table('tenant_customers', function (Blueprint $table): void {
                $table->dateTime('temporary_access_until')->nullable()->index();
                $table->text('temporary_access_reason')->nullable();
                $table->unsignedBigInteger('temporary_access_granted_by')->nullable()->index();
            });
        }
    }
};
