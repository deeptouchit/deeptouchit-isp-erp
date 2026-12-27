<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantPortalSetting extends Model
{
    protected $table = 'tenant_portal_settings';

    protected $fillable = [
        'tenant_id',
        'brand_name_bn',
        'tagline',
        'accent_color',
        'portal_logo',
        'footer_logo',
        'hero_slides',
        'portal_phone',
        'support_numbers',
        'portal_email',
        'portal_address',
        'footer_description',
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
        'founded_year',
        'about_badge',
        'about_title',
        'about_description',
        'ftp_api_url',
        'ftp_custom_servers',
        'live_tv_servers',
        'live_tv_portal_url',
        'live_tv_open_mode',
        'live_tv_dns_status',
        'live_tv_dns_verified_at',
        'live_tv_ip_lock_enabled',
        'live_tv_allowed_ips',
        'live_tv_blocked_message',
        'youtube_channel_name',
        'youtube_channel_url',
        'youtube_playlist_id',
        'show_ftp',
        'show_live_tv',
        'show_music',
        'show_newspaper',
        'show_islamic_video',
        'show_islamic_books',
    ];

    protected $casts = [
        'hero_slides' => 'array',
        'support_numbers' => 'array',
        'ftp_custom_servers' => 'array',
        'live_tv_servers' => 'array',
        'live_tv_dns_verified_at' => 'datetime',
        'live_tv_ip_lock_enabled' => 'boolean',
        'notice_enabled' => 'boolean',
        'show_ftp' => 'boolean',
        'show_live_tv' => 'boolean',
        'show_music' => 'boolean',
        'show_newspaper' => 'boolean',
        'show_islamic_video' => 'boolean',
        'show_islamic_books' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
