<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_resellers')) {
            Schema::table('tenant_resellers', function (Blueprint $table) {
                if (!Schema::hasColumn('tenant_resellers', 'nid_card_path')) {
                    $table->string('nid_card_path')->nullable()->after('address');
                }
                if (!Schema::hasColumn('tenant_resellers', 'logo_path')) {
                    $table->string('logo_path')->nullable()->after('nid_card_path');
                }
                if (!Schema::hasColumn('tenant_resellers', 'profile_photo_path')) {
                    $table->string('profile_photo_path')->nullable()->after('logo_path');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_resellers')) {
            Schema::table('tenant_resellers', function (Blueprint $table) {
                $cols = [];
                foreach (['nid_card_path', 'logo_path', 'profile_photo_path'] as $col) {
                    if (Schema::hasColumn('tenant_resellers', $col)) {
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
