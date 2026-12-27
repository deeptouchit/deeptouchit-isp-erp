<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saas_plans', function (Blueprint $table) {
            $table->boolean('allow_admin_mobile_app')->default(false)->after('allow_live_tv_subdomain');
            $table->boolean('allow_customer_mobile_app')->default(false)->after('allow_admin_mobile_app');
        });
    }

    public function down(): void
    {
        Schema::table('saas_plans', function (Blueprint $table) {
            $table->dropColumn([
                'allow_admin_mobile_app',
                'allow_customer_mobile_app',
            ]);
        });
    }
};
