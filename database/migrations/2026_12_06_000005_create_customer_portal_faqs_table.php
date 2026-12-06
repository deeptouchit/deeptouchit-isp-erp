<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customer_portal_faqs')) {
            Schema::create('customer_portal_faqs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
                $table->string('category', 80)->index();
                $table->string('question_en', 255);
                $table->string('question_bn', 255);
                $table->text('answer_en');
                $table->text('answer_bn');
                $table->unsignedInteger('display_order')->default(0);
                $table->boolean('show_on_dashboard')->default(false)->index();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();

                $table->index(['tenant_id', 'is_active', 'display_order'], 'cpf_tenant_active_order_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_portal_faqs');
    }
};
