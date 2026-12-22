<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_notification_templates')) return;

        $eventColumn = Schema::hasColumn('tenant_notification_templates', 'event_type') ? 'event_type' : 'event_trigger';
        $requiredEvents = [
            'invoice_generated',
            'billing_reminder',
            'payment_success',
            'customer_welcome',
            'reseller_recharge_success',
        ];

        DB::table('tenant_notification_templates')
            ->whereNotIn($eventColumn, $requiredEvents)
            ->delete();

    }

    public function down(): void
    {
        // Deleted template records are intentionally not recreated because
        // their original tenant-specific text cannot be recovered safely.
    }
};
