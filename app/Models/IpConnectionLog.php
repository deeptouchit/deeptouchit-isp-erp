<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IpConnectionLog extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'logged_at' => 'datetime',
        'created_at' => 'datetime',
        'private_port' => 'integer',
        'public_port' => 'integer',
        'dst_port' => 'integer',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function router()
    {
        return $this->belongsTo(TenantRouter::class, 'router_id');
    }
}
