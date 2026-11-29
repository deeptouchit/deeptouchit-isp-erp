<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['recipient' => 'recipient_phone', 'message' => 'message_body', 'gateway' => 'gateway_name', 'response' => 'api_response'] as $legacy => $current) {
            if (Schema::hasColumn('sms_logs', $legacy) && ! Schema::hasColumn('sms_logs', $current)) {
                Schema::table('sms_logs', fn (Blueprint $table) => $table->renameColumn($legacy, $current));
            }
        }

        $columns = Schema::getColumnListing('sms_logs');
        Schema::table('sms_logs', function (Blueprint $table) use ($columns): void {
            if (! in_array('sms_type', $columns, true)) {
                $table->string('sms_type', 80)->nullable();
            }
            foreach (['character_count', 'parts_count'] as $column) {
                if (! in_array($column, $columns, true)) {
                    $table->unsignedInteger($column)->nullable();
                }
            }
            foreach (['cost_per_part', 'total_cost'] as $column) {
                if (! in_array($column, $columns, true)) {
                    $table->decimal($column, 12, 4)->nullable();
                }
            }
            if (! in_array('error_message', $columns, true)) {
                $table->text('error_message')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Keep historical SMS records and the columns used by the tracker.
    }
};
