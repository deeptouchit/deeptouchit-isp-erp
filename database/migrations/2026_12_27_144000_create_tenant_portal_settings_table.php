<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_portal_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();

            // Branding & Appearance
            $table->string('brand_name_bn', 200)->nullable();
            $table->string('tagline', 255)->nullable();
            $table->string('accent_color', 20)->default('#fdbc1f');
            $table->string('portal_logo', 255)->nullable();
            $table->string('footer_logo', 255)->nullable();

            // Contact & Footer
            $table->string('portal_phone', 50)->nullable();
            $table->string('portal_email', 255)->nullable();
            $table->string('portal_address', 500)->nullable();
            $table->text('footer_description')->nullable();

            // About Us
            $table->string('founded_year', 20)->nullable();
            $table->string('about_badge', 255)->nullable();
            $table->string('about_title', 255)->nullable();
            $table->text('about_description')->nullable();

            // Digital Services & Media Sources
            $table->string('ftp_api_url', 500)->nullable();
            $table->json('ftp_custom_servers')->nullable();
            $table->json('live_tv_servers')->nullable();
            $table->string('youtube_channel_name', 150)->nullable();
            $table->string('youtube_channel_url', 500)->nullable();
            $table->string('youtube_playlist_id', 100)->nullable();

            // Service Visibility Toggles
            $table->boolean('show_ftp')->default(true);
            $table->boolean('show_live_tv')->default(true);
            $table->boolean('show_music')->default(true);
            $table->boolean('show_newspaper')->default(true);
            $table->boolean('show_islamic_video')->default(true);
            $table->boolean('show_islamic_books')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_portal_settings');
    }
};
