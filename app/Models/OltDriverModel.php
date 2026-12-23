<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OltDriverModel extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'pon_port_count' => 'integer',
        'is_active' => 'boolean',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(OltDriver::class, 'driver_id');
    }

    public function compatibilities(): HasMany
    {
        return $this->hasMany(OltDriverCompatibility::class, 'model_id');
    }
}
