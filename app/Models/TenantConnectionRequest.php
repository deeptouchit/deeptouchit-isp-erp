<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantConnectionRequest extends Model
{
    protected $table = 'tenant_connection_requests';

    protected $fillable = [
        'tenant_id',
        'package_id',
        'name',
        'phone',
        'email',
        'area',
        'address',
        'notes',
        'status',
        'source',
        'ip_address',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(TenantInternetPackage::class, 'package_id');
    }
}
