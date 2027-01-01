<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantUpstreamMrtgSample extends Model
{
    protected $table = 'tenant_upstream_mrtg_samples';

    protected $fillable = [
        'tenant_id',
        'upstream_link_id',
        'router_id',
        'interface_name',
        'sampled_at',
        'rx_bytes',
        'tx_bytes',
        'rx_bps',
        'tx_bps',
        'elapsed_seconds',
        'is_counter_reset',
        'source',
    ];

    protected $casts = [
        'sampled_at' => 'datetime',
        'rx_bytes' => 'integer',
        'tx_bytes' => 'integer',
        'rx_bps' => 'integer',
        'tx_bps' => 'integer',
        'elapsed_seconds' => 'integer',
        'is_counter_reset' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function upstreamLink(): BelongsTo
    {
        return $this->belongsTo(TenantUpstreamLink::class, 'upstream_link_id');
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(TenantRouter::class, 'router_id');
    }
}
