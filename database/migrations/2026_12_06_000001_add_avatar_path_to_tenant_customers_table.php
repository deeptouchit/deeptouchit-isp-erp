<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tenant_customers', 'photo')) {
            Schema::table('tenant_customers', function (Blueprint $table): void {
                $table->string('photo', 255)->nullable()->after('email');
            });
        }

        if (! Schema::hasColumn('tenant_customers', 'avatar_path')) {
            Schema::table('tenant_customers', function (Blueprint $table): void {
                $table->string('avatar_path', 255)->nullable()->after('email');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenant_customers', 'avatar_path')) {
            Schema::table('tenant_customers', function (Blueprint $table): void {
                $table->dropColumn('avatar_path');
            });
        }
    }
};
