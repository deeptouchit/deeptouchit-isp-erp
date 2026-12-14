<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_notification_templates')) {
            return;
        }

        Schema::table('tenant_notification_templates', function (Blueprint $table): void {
            if (! Schema::hasColumn('tenant_notification_templates', 'title')) {
                $table->string('title')->nullable()->after(Schema::hasColumn('tenant_notification_templates', 'event_trigger') ? 'event_trigger' : 'event_type');
            }
            if (! Schema::hasColumn('tenant_notification_templates', 'sms_body')) {
                $table->text('sms_body')->nullable()->after('template_content');
            }
            if (! Schema::hasColumn('tenant_notification_templates', 'send_sms')) {
                $table->boolean('send_sms')->default(true)->after('is_active');
            }
            if (! Schema::hasColumn('tenant_notification_templates', 'whatsapp_body')) {
                $table->text('whatsapp_body')->nullable()->after('sms_body');
            }
            if (! Schema::hasColumn('tenant_notification_templates', 'send_whatsapp')) {
                $table->boolean('send_whatsapp')->default(false)->after('send_sms');
            }
        });

        $eventColumn = Schema::hasColumn('tenant_notification_templates', 'event_type') ? 'event_type' : 'event_trigger';

        DB::table('tenants')->select('id')->orderBy('id')->each(function (object $tenant) use ($eventColumn): void {
            $defaults = [
                'invoice_generated' => [
                    'title' => 'Invoice Generated',
                    'body' => 'Dear {customer_name}, your bill of BDT {amount} is generated for {billing_month}. Due date: {due_date}.',
                ],
                'billing_reminder' => [
                    'title' => 'Billing Reminder',
                    'body' => 'Dear {customer_name}, your bill of BDT {amount} is due on {due_date}. Please pay before the due date.',
                ],
            ];

            foreach ($defaults as $eventType => $default) {
                $exists = DB::table('tenant_notification_templates')
                    ->where('tenant_id', $tenant->id)
                    ->where($eventColumn, $eventType)
                    ->exists();

                if (! $exists) {
                    $row = [
                        'tenant_id' => $tenant->id,
                        $eventColumn => $eventType,
                        'title' => $default['title'],
                        'sms_body' => $default['body'],
                        'is_active' => true,
                        'send_sms' => true,
                        'send_whatsapp' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    if (Schema::hasColumn('tenant_notification_templates', 'template_content')) {
                        $row['template_content'] = $default['body'];
                    }
                    DB::table('tenant_notification_templates')->insert($row);
                }
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tenant_notification_templates')) {
            return;
        }

        Schema::table('tenant_notification_templates', function (Blueprint $table): void {
            foreach (['title', 'sms_body', 'send_sms', 'whatsapp_body', 'send_whatsapp'] as $column) {
                if (Schema::hasColumn('tenant_notification_templates', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
