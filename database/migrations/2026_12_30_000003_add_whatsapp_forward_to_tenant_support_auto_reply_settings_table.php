<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_support_auto_reply_settings')) {
            return;
        }

        Schema::table('tenant_support_auto_reply_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('tenant_support_auto_reply_settings', 'whatsapp_forward_enabled')) {
                $table->boolean('whatsapp_forward_enabled')->default(false)->after('stop_after_staff_reply');
            }
            if (! Schema::hasColumn('tenant_support_auto_reply_settings', 'whatsapp_forward_numbers')) {
                $table->text('whatsapp_forward_numbers')->nullable()->after('whatsapp_forward_enabled');
            }
            if (! Schema::hasColumn('tenant_support_auto_reply_settings', 'whatsapp_forward_off_hours_only')) {
                $table->boolean('whatsapp_forward_off_hours_only')->default(false)->after('whatsapp_forward_numbers');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tenant_support_auto_reply_settings')) {
            return;
        }

        Schema::table('tenant_support_auto_reply_settings', function (Blueprint $table) {
            $drop = [];
            foreach (['whatsapp_forward_enabled', 'whatsapp_forward_numbers', 'whatsapp_forward_off_hours_only'] as $col) {
                if (Schema::hasColumn('tenant_support_auto_reply_settings', $col)) {
                    $drop[] = $col;
                }
            }
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
