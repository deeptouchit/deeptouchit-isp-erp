<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('billing_sequences')) {
            return;
        }

        Artisan::call('billing:normalize-numbers', ['--apply' => true]);
    }

    public function down(): void
    {
        // One-time data normalization; legacy numbers are preserved in notes if needed.
    }
};
