<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerPortalFaq extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'display_order' => 'integer',
        'show_on_dashboard' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function localizedQuestion(): string
    {
        if (app()->getLocale() === 'bn' && trim((string) $this->question_bn) !== '') {
            return $this->question_bn;
        }

        return $this->question_en;
    }

    public function localizedAnswer(): string
    {
        if (app()->getLocale() === 'bn' && trim((string) $this->answer_bn) !== '') {
            return $this->answer_bn;
        }

        return $this->answer_en;
    }
}
