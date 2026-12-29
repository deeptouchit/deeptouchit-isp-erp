<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantWhatsAppSetting extends Model
{
    protected $table = 'tenant_whatsapp_settings';

    protected $guarded = ['id'];

    protected $casts = [
        'is_enabled' => 'boolean',
        'daily_limit' => 'integer',
        'delay_min_sec' => 'integer',
        'delay_max_sec' => 'integer',
        'last_connected_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
