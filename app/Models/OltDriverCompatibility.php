<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OltDriverCompatibility extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'match_rules' => 'array',
        'is_verified' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(OltDriver::class, 'driver_id');
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(OltDriverModel::class, 'model_id');
    }
}
