<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_portal_settings', function (Blueprint $table) {
            // Social & Messaging
            $table->string('facebook_url', 500)->nullable()->after('footer_description');
            $table->string('whatsapp_number', 30)->nullable()->after('facebook_url');
            $table->string('messenger_url', 500)->nullable()->after('whatsapp_number');
            $table->string('youtube_url', 500)->nullable()->after('messenger_url');

            // Location & Office Hours
            $table->text('google_map_embed_url')->nullable()->after('youtube_url');
            $table->string('office_hours', 255)->nullable()->after('google_map_embed_url');

            // Notice / Announcement Bar
            $table->boolean('notice_enabled')->default(false)->after('office_hours');
            $table->string('notice_text', 500)->nullable()->after('notice_enabled');

            // SEO & Meta
            $table->string('meta_title', 200)->nullable()->after('notice_text');
            $table->string('meta_description', 500)->nullable()->after('meta_title');
            $table->string('favicon', 255)->nullable()->after('meta_description');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_portal_settings', function (Blueprint $table) {
            $table->dropColumn([
                'facebook_url',
                'whatsapp_number',
                'messenger_url',
                'youtube_url',
                'google_map_embed_url',
                'office_hours',
                'notice_enabled',
                'notice_text',
                'meta_title',
                'meta_description',
                'favicon',
            ]);
        });
    }
};
