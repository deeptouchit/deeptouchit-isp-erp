<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $existing = Schema::getColumnListing('automation_logs');

        Schema::table('automation_logs', function (Blueprint $table) use ($existing): void {
            if (!in_array('triggered_by', $existing, true)) {
                $table->string('triggered_by')->nullable();
            }
            if (!in_array('duration_ms', $existing, true)) {
                $table->unsignedBigInteger('duration_ms')->default(0);
            }
            if (!in_array('metrics', $existing, true)) {
                $table->json('metrics')->nullable();
            }
            if (!in_array('output_summary', $existing, true)) {
                $table->text('output_summary')->nullable();
            }
            if (!in_array('triggered_by', $existing, true)) {
                $table->string('status', 32)->default('success')->change();
            }
        });
    }

    public function down(): void
    {
        // Keep historical audit data and fields that may predate this migration.
    }
};
