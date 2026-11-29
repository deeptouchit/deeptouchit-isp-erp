<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumns('sms_logs', ['source', 'sms_type', 'api_response', 'total_cost', 'error_message'])) {
            return;
        }

        DB::transaction(function (): void {
            DB::table('sms_logs')->where('status', 'delivered')
                ->where('source', 'sms_service')->update(['status' => 'sent']);

            $failed = [
                'status' => 'failed',
                'total_cost' => 0,
                'error_message' => 'No SMS gateway request was made.',
            ];

            DB::table('sms_logs')->where('status', 'delivered')
                ->where('source', 'tracker')->whereNull('api_response')
                ->whereIn('sms_type', ['billing_reminder', 'due_notice'])->update($failed);

            DB::table('sms_logs')->where('status', 'delivered')->whereNull('source')
                ->whereIn('sms_type', ['test_sms', 'whatsapp'])
                ->where('api_response', 'like', '{"status":"SUCCESS","message_id":"MSG-%')
                ->update($failed);
        });
    }

    public function down(): void
    {
        // Historical corrections must not be reverted to unverified deliveries.
    }
};
