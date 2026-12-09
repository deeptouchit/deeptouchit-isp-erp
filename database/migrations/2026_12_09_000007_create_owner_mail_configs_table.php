<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('owner_mail_configs')) {
            Schema::create('owner_mail_configs', function (Blueprint $table): void {
                $table->id();
                $table->string('mail_mailer', 32)->default('smtp');
                $table->string('mail_host', 191);
                $table->unsignedSmallInteger('mail_port')->default(465);
                $table->string('mail_username', 191);
                $table->text('mail_password')->nullable();
                $table->string('mail_encryption', 16)->default('ssl');
                $table->string('mail_from_address', 191);
                $table->string('mail_from_name', 191)->nullable();
                $table->boolean('is_active')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_mail_configs');
    }
};
