<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX = 'tenant_customer_id_unique';

    public function up(): void
    {
        if (! Schema::hasTable('tenant_customers')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('tenant_customers'));
        $equivalent = $indexes->contains(function (array $index): bool {
            return (bool) ($index['unique'] ?? false)
                && ($index['columns'] ?? []) === ['tenant_id', 'customer_id'];
        });

        if ($equivalent || $indexes->contains(fn (array $index): bool => ($index['name'] ?? '') === self::INDEX)) {
            return;
        }

        Schema::table('tenant_customers', function (Blueprint $table): void {
            $table->unique(['tenant_id', 'customer_id'], self::INDEX);
        });
    }

    public function down(): void
    {
        // Intentionally non-destructive: the constraint may predate this migration.
    }
};
