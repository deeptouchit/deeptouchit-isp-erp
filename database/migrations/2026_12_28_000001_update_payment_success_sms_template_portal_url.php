<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_notification_templates')) {
            return;
        }

        $eventColumn = Schema::hasColumn('tenant_notification_templates', 'event_type') ? 'event_type' : 'event_trigger';
        $newBody = 'Dear Customer, {billing_month} BDT {amount} received. Receipt: {receipt_no}. Thank you, {portal_url}';

        $update = [
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('tenant_notification_templates', 'sms_body')) {
            $update['sms_body'] = $newBody;
        }
        if (Schema::hasColumn('tenant_notification_templates', 'template_content')) {
            $update['template_content'] = $newBody;
        }

        DB::table('tenant_notification_templates')
            ->where($eventColumn, 'payment_success')
            ->update($update);
    }

    public function down(): void
    {
        // Intentionally left non-destructive so custom tenant templates are preserved.
    }
};
