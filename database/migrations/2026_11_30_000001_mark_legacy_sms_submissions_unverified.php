<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumns('sms_logs', ['source', 'status'])) {
            DB::table('sms_logs')->where('source', 'sms_service')
                ->where('status', 'sent')->update(['status' => 'pending']);
        }
    }

    public function down(): void
    {
        // Historical submissions cannot be safely restored to Sent.
    }
};
