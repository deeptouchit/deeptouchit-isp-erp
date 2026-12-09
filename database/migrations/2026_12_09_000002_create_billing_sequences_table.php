<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('billing_sequences')) {
            return;
        }

        Schema::create('billing_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('scope_type', 48);
            $table->unsignedBigInteger('scope_id')->default(0);
            $table->string('period', 12);
            $table->string('prefix', 24);
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['scope_type', 'scope_id', 'period'], 'billing_sequences_scope_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_sequences');
    }
};
