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
                $table->string('title')->nullable()->after('event_type');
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

        DB::table('tenants')->select('id')->orderBy('id')->each(function (object $tenant): void {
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
                    ->where('event_type', $eventType)
                    ->where('channel', 'sms')
                    ->exists();

                if (! $exists) {
                    DB::table('tenant_notification_templates')->insert([
                        'tenant_id' => $tenant->id,
                        'event_type' => $eventType,
                        'title' => $default['title'],
                        'channel' => 'sms',
                        'template_content' => $default['body'],
                        'sms_body' => $default['body'],
                        'is_active' => true,
                        'send_sms' => true,
                        'send_whatsapp' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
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
