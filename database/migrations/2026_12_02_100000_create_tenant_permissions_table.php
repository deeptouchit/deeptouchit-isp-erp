<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_permissions')) {
            return;
        }

        Schema::create('tenant_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('module', 60)->index();
            $table->string('group_name', 120)->index();
            $table->string('description', 255)->nullable();
            $table->string('guard_name', 32)->default('web');
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'name'], 'tenant_permissions_tenant_name_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_permissions');
    }
};
