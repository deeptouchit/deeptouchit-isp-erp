<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tenant_automation_settings')) {
            return;
        }

        Schema::table('tenant_automation_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('tenant_automation_settings', 'expire_profile_name')) {
                $table->string('expire_profile_name', 64)->nullable()->after('auto_cut_action');
            }
            if (!Schema::hasColumn('tenant_automation_settings', 'expire_rate_limit')) {
                $table->string('expire_rate_limit', 64)->nullable()->default('64k/64k')->after('expire_profile_name');
            }
            if (!Schema::hasColumn('tenant_automation_settings', 'expire_ip_pool')) {
                $table->string('expire_ip_pool', 64)->nullable()->after('expire_rate_limit');
            }
            if (!Schema::hasColumn('tenant_automation_settings', 'expire_address_list')) {
                $table->string('expire_address_list', 64)->nullable()->default('expired_users')->after('expire_ip_pool');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('tenant_automation_settings')) {
            return;
        }

        Schema::table('tenant_automation_settings', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('tenant_automation_settings', 'expire_profile_name') ? 'expire_profile_name' : null,
                Schema::hasColumn('tenant_automation_settings', 'expire_rate_limit') ? 'expire_rate_limit' : null,
                Schema::hasColumn('tenant_automation_settings', 'expire_ip_pool') ? 'expire_ip_pool' : null,
                Schema::hasColumn('tenant_automation_settings', 'expire_address_list') ? 'expire_address_list' : null,
            ]);

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
