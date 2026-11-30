<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TenantOnuOperation extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'command_results' => 'array',
        'verification_result' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];
}
