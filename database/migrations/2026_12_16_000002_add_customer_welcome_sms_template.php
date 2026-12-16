<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_notification_templates') || ! Schema::hasTable('tenants')) {
            return;
        }

        $eventColumn = Schema::hasColumn('tenant_notification_templates', 'event_type')
            ? 'event_type'
            : 'event_trigger';
        $body = 'Welcome! ID:{customer_id} User:{username} Pass:{password} Due:{due_amount}. Pay to activate your internet.';

        DB::table('tenants')->select('id')->orderBy('id')->each(function (object $tenant) use ($eventColumn, $body): void {
            $exists = DB::table('tenant_notification_templates')
                ->where('tenant_id', $tenant->id)
                ->where($eventColumn, 'customer_welcome')
                ->exists();

            if ($exists) {
                return;
            }

            $row = [
                'tenant_id' => $tenant->id,
                $eventColumn => 'customer_welcome',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('tenant_notification_templates', 'title')) {
                $row['title'] = 'Customer Welcome';
            }
            if (Schema::hasColumn('tenant_notification_templates', 'sms_body')) {
                $row['sms_body'] = $body;
                $row['send_sms'] = true;
            }
            if (Schema::hasColumn('tenant_notification_templates', 'template_content')) {
                $row['template_content'] = $body;
            }
            if (Schema::hasColumn('tenant_notification_templates', 'send_whatsapp')) {
                $row['send_whatsapp'] = false;
            }

            DB::table('tenant_notification_templates')->insert($row);
        });
    }

    public function down(): void
    {
        // Keep tenant-customized templates intact during rollback.
    }
};
