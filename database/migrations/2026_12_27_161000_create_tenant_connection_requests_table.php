<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_connection_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('tenant_internet_packages')->nullOnDelete();
            $table->string('name', 150);
            $table->string('phone', 30);
            $table->string('email', 255)->nullable();
            $table->string('area', 150)->nullable();
            $table->string('address', 500);
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('pending');
            $table->string('source', 30)->default('portal');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_connection_requests');
    }
};
