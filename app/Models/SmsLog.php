<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsLog extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'cost_per_part' => 'float',
        'total_cost' => 'float',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function scopeAccepted(Builder $query): Builder
    {
        return $query->whereIn('status', ['sent', 'delivered']);
    }
}
