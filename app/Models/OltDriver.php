<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OltDriver extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'endpoint_patterns' => 'array',
        'capabilities' => 'array',
        'is_verified' => 'boolean',
        'is_active' => 'boolean',
        'verified_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(OltDriverVendor::class, 'vendor_id');
    }

    public function models(): HasMany
    {
        return $this->hasMany(OltDriverModel::class, 'driver_id');
    }

    public function compatibilities(): HasMany
    {
        return $this->hasMany(OltDriverCompatibility::class, 'driver_id');
    }

    public function tenantOlts(): HasMany
    {
        return $this->hasMany(TenantOlt::class, 'olt_driver_id');
    }
}
