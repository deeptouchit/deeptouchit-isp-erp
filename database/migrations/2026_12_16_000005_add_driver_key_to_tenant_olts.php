<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('tenant_olts') && !Schema::hasColumn('tenant_olts', 'driver_key')) {
            Schema::table('tenant_olts', function (Blueprint $table): void {
                $table->string('driver_key', 40)->nullable()->after('model')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_olts') && Schema::hasColumn('tenant_olts', 'driver_key')) {
            Schema::table('tenant_olts', fn (Blueprint $table) => $table->dropColumn('driver_key'));
        }
    }
};
