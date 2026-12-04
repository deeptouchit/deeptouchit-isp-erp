<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_customer_accounts', function (Blueprint $table): void {
            $table->string('verified_email_fingerprint', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenant_customer_accounts', function (Blueprint $table): void {
            $table->dropColumn('verified_email_fingerprint');
        });
    }
};
