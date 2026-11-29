<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_nas')) {
            return;
        }

        Schema::table('tenant_nas', function (Blueprint $table): void {
            if (! Schema::hasColumn('tenant_nas', 'coa_port')) {
                $table->unsignedSmallInteger('coa_port')->nullable()->after('ports');
            }
            if (! Schema::hasColumn('tenant_nas', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('status');
            }
            if (! Schema::hasColumn('tenant_nas', 'last_auth_at')) {
                $table->timestamp('last_auth_at')->nullable();
            }
            if (! Schema::hasColumn('tenant_nas', 'last_accounting_at')) {
                $table->timestamp('last_accounting_at')->nullable();
            }
        });

        if (Schema::hasColumn('tenant_nas', 'status')) {
            Schema::table('tenant_nas', function (Blueprint $table): void {
                $table->string('status', 20)->default('active')->change();
            });
        }
    }

    public function down(): void
    {
        // Preserve live NAS data; this compatibility migration is intentionally non-destructive.
    }
};
