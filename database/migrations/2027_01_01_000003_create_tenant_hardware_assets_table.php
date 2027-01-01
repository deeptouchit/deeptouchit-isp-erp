<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_hardware_assets')) {
            Schema::create('tenant_hardware_assets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('asset_code', 40)->nullable();
                $table->string('name', 150);
                $table->string('category', 40);
                $table->string('brand', 80)->nullable();
                $table->string('model', 120)->nullable();
                $table->string('serial_or_mac', 120)->nullable();
                $table->string('location', 120)->nullable();
                $table->unsignedInteger('quantity')->default(1);
                $table->decimal('unit_price', 12, 2)->nullable();
                $table->date('purchase_date')->nullable();
                $table->date('warranty_expiry')->nullable();
                $table->string('status', 24)->default('active');
                $table->string('notes', 500)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'category', 'status'], 'idx_hw_assets_tenant_cat_status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_hardware_assets');
    }
};
