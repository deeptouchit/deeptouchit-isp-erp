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

        Schema::table('tenant_notification_templates', function (Blueprint $table): void {
            try {
                $table->dropUnique('tenant_notification_templates_event_trigger_unique');
            } catch (\Throwable) {
                // The index may already be scoped or may not exist on older installs.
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
