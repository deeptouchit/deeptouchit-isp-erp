<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_notification_templates') || ! Schema::hasTable('tenants')) return;

        $eventColumn = Schema::hasColumn('tenant_notification_templates', 'event_type') ? 'event_type' : 'event_trigger';
        foreach (DB::table('tenants')->pluck('id') as $tenantId) {
            if (DB::table('tenant_notification_templates')->where('tenant_id', $tenantId)->where($eventColumn, 'payment_success')->exists()) continue;
            $row = ['tenant_id' => $tenantId, $eventColumn => 'payment_success', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()];
            if (Schema::hasColumn('tenant_notification_templates', 'title')) $row['title'] = 'Payment Success';
            if (Schema::hasColumn('tenant_notification_templates', 'sms_body')) {
                $row['sms_body'] = 'Dear {customer_name}, {amount} received. Due: {due_amount}. Receipt: {receipt_no}. {company_name}';
                $row['send_sms'] = true;
            }
            if (Schema::hasColumn('tenant_notification_templates', 'template_content')) $row['template_content'] = $row['sms_body'] ?? 'Payment received for {customer_name}: {amount}.';
            if (Schema::hasColumn('tenant_notification_templates', 'channel')) $row['channel'] = 'sms';
            if (Schema::hasColumn('tenant_notification_templates', 'send_whatsapp')) $row['send_whatsapp'] = false;
            DB::table('tenant_notification_templates')->insert($row);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tenant_notification_templates')) return;
        $eventColumn = Schema::hasColumn('tenant_notification_templates', 'event_type') ? 'event_type' : 'event_trigger';
        DB::table('tenant_notification_templates')->where($eventColumn, 'payment_success')->delete();
    }
};
