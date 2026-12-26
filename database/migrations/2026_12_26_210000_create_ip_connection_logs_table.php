<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ip_connection_logs')) {
            Schema::create('ip_connection_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->unsignedBigInteger('router_id')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->string('pppoe_username', 128)->index();
                $table->string('protocol', 10)->index();
                $table->string('private_ip', 45)->index();
                $table->unsignedInteger('private_port')->nullable();
                $table->string('public_ip', 45)->index();
                $table->unsignedInteger('public_port')->nullable()->index();
                $table->string('dst_ip', 45)->index();
                $table->unsignedInteger('dst_port')->nullable()->index();
                $table->string('connection_state', 32)->nullable();
                $table->timestamp('logged_at')->index();
                $table->char('raw_hash', 64)->unique();
                $table->text('raw_message');
                $table->timestamp('created_at')->nullable();

                $table->index(['tenant_id', 'logged_at'], 'idx_iplog_tenant_time');
                $table->index(['tenant_id', 'pppoe_username', 'logged_at'], 'idx_iplog_tenant_user_time');
                $table->index(['tenant_id', 'public_ip', 'public_port', 'logged_at'], 'idx_iplog_tenant_pub_time');
                $table->index(['tenant_id', 'dst_ip', 'dst_port', 'logged_at'], 'idx_iplog_tenant_dst_time');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ip_connection_logs');
    }
};
