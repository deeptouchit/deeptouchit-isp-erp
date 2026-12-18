<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrialRegistration extends Model
{
    protected $guarded = ['id'];

    protected $hidden = [
        'password_hash',
        'otp_hash',
    ];

    protected $casts = [
        'otp_expires_at' => 'datetime',
        'otp_sent_at' => 'datetime',
        'verified_at' => 'datetime',
        'otp_attempts' => 'integer',
        'otp_resend_count' => 'integer',
    ];

    public function plan()
    {
        return $this->belongsTo(SaasPlan::class, 'saas_plan_id');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'provisioned_tenant_id');
    }
}
