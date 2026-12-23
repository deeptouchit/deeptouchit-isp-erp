<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('olt_driver_vendors', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('country_code', 2)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('olt_drivers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->constrained('olt_driver_vendors')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('driver_key', 64)->unique();
            $table->string('driver_class', 255)->nullable();
            $table->string('management_protocol', 40);
            $table->string('olt_type', 20);
            $table->json('endpoint_patterns')->nullable();
            $table->json('capabilities')->nullable();
            $table->boolean('is_verified')->default(false)->index();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();
            $table->timestamps();
            $table->index(['vendor_id', 'management_protocol']);
        });

        Schema::create('olt_driver_models', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('driver_id')->constrained('olt_drivers')->cascadeOnDelete();
            $table->string('brand_name', 120);
            $table->string('model_name', 160);
            $table->unsignedSmallInteger('pon_port_count')->nullable();
            $table->string('pon_type', 20)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['driver_id', 'model_name']);
        });

        Schema::create('olt_driver_compatibilities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('driver_id')->constrained('olt_drivers')->cascadeOnDelete();
            $table->foreignId('model_id')->nullable()->constrained('olt_driver_models')->nullOnDelete();
            $table->string('firmware_pattern', 255)->nullable();
            $table->string('hardware_pattern', 255)->nullable();
            $table->json('match_rules')->nullable();
            $table->boolean('is_verified')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['driver_id', 'firmware_pattern']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('olt_driver_compatibilities');
        Schema::dropIfExists('olt_driver_models');
        Schema::dropIfExists('olt_drivers');
        Schema::dropIfExists('olt_driver_vendors');
    }
};
