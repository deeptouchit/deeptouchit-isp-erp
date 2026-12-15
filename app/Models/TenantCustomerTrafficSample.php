<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantCustomerTrafficSample extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'billing_month' => 'date',
        'sampled_at' => 'datetime',
        'rx_bps' => 'integer',
        'tx_bps' => 'integer',
        'rx_bytes' => 'integer',
        'tx_bytes' => 'integer',
        'rx_delta_bytes' => 'integer',
        'tx_delta_bytes' => 'integer',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(TenantCustomer::class, 'customer_id');
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(TenantRouter::class, 'router_id');
    }
}
