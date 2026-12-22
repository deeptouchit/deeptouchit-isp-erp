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

        // Remove legacy payment naming if the same tenant already has the
        // canonical payment_success template; otherwise preserve it for review.
        DB::table('tenant_notification_templates as legacy')
            ->where($eventColumn, 'payment_confirmation')
            ->whereExists(function ($query) use ($eventColumn): void {
                $query->select(DB::raw(1))
                    ->from('tenant_notification_templates as current')
                    ->whereColumn('current.tenant_id', 'legacy.tenant_id')
                    ->where($eventColumn, 'payment_success');
            })
            ->delete();
    }

    public function down(): void
    {
        // Deleted template records are intentionally not recreated because
        // their original tenant-specific text cannot be recovered safely.
    }
};
