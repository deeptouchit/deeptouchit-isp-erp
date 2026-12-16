<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_notification_templates') || ! Schema::hasTable('tenants')) return;
        $eventColumn = Schema::hasColumn('tenant_notification_templates', 'event_type') ? 'event_type' : 'event_trigger';
        $body = 'Recharge successful! Reseller:{reseller_name} Amount:BDT {total_credited} Balance:BDT {balance} Ref:{recharge_no}.';
        DB::table('tenants')->select('id')->orderBy('id')->each(function (object $tenant) use ($eventColumn, $body): void {
            if (DB::table('tenant_notification_templates')->where('tenant_id', $tenant->id)->where($eventColumn, 'reseller_recharge_success')->exists()) return;
            $row = ['tenant_id' => $tenant->id, $eventColumn => 'reseller_recharge_success', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()];
            if (Schema::hasColumn('tenant_notification_templates', 'title')) $row['title'] = 'Reseller Recharge Success';
            if (Schema::hasColumn('tenant_notification_templates', 'sms_body')) { $row['sms_body'] = $body; $row['send_sms'] = true; }
            if (Schema::hasColumn('tenant_notification_templates', 'template_content')) $row['template_content'] = $body;
            if (Schema::hasColumn('tenant_notification_templates', 'send_whatsapp')) $row['send_whatsapp'] = false;
            DB::table('tenant_notification_templates')->insert($row);
        });
    }
    public function down(): void {}
};
