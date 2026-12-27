<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saas_plans', function (Blueprint $table) {
            $table->boolean('allow_tenant_portal')->default(false)->after('allow_customer_mobile_app');
            $table->boolean('allow_customer_portal')->default(true)->after('allow_tenant_portal');
        });
    }

    public function down(): void
    {
        Schema::table('saas_plans', function (Blueprint $table) {
            $table->dropColumn([
                'allow_tenant_portal',
                'allow_customer_portal',
            ]);
        });
    }
};
