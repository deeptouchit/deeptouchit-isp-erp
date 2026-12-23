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

        $eventColumn = Schema::hasColumn('tenant_notification_templates', 'event_type')
            ? 'event_type'
            : 'event_trigger';

        DB::table('tenant_notification_templates')
            ->whereIn($eventColumn, ['invoice_generated', 'billing_reminder'])
            ->whereIn('sms_body', [
                'Dear {customer_name}, your bill of BDT {amount} is generated for {billing_month}. Due date: {due_date}.',
                'Dear {customer_name}, your bill of BDT {amount} is due on {due_date}. Please pay before the due date.',
            ])
            ->delete();
    }

    public function down(): void
    {
        // Do not recreate removed default notification templates.
    }
};
