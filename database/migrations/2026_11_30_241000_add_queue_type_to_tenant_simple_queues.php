<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('tenant_simple_queues', 'queue_type')) {
            Schema::table('tenant_simple_queues', function (Blueprint $table): void {
                $table->string('queue_type', 100)->nullable()->after('parent_queue');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenant_simple_queues', 'queue_type')) {
            Schema::table('tenant_simple_queues', function (Blueprint $table): void {
                $table->dropColumn('queue_type');
            });
        }
    }
};
