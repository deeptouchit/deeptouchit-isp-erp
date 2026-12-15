<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tenant_customers', 'temporary_access_until')) {
            Schema::table('tenant_customers', function (Blueprint $table): void {
                $table->dateTime('temporary_access_until')->nullable()->index();
                $table->text('temporary_access_reason')->nullable();
                $table->unsignedBigInteger('temporary_access_granted_by')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenant_customers', 'temporary_access_until')) {
            Schema::table('tenant_customers', function (Blueprint $table): void {
                $table->dropIndex(['temporary_access_until']);
                $table->dropColumn(['temporary_access_until', 'temporary_access_reason', 'temporary_access_granted_by']);
            });
        }
    }
};
