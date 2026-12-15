<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_notification_templates') || ! Schema::hasColumn('tenant_notification_templates', 'tenant_id')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('tenant_notification_templates'));
        if ($indexes->contains('name', 'tenant_notification_templates_tenant_event_unique')) {
            return;
        }

        Schema::table('tenant_notification_templates', function (Blueprint $table) use ($indexes): void {
            if ($indexes->contains('name', 'tenant_notification_templates_event_trigger_unique')) {
                $table->dropUnique('tenant_notification_templates_event_trigger_unique');
            }
            $eventColumn = Schema::hasColumn('tenant_notification_templates', 'event_type') ? 'event_type' : 'event_trigger';
            $table->unique(['tenant_id', $eventColumn], 'tenant_notification_templates_tenant_event_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tenant_notification_templates')) {
            return;
        }

        Schema::table('tenant_notification_templates', function (Blueprint $table): void {
            try {
                $table->dropUnique('tenant_notification_templates_tenant_event_unique');
            } catch (\Throwable) {
            }
        });
    }
};
