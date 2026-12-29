<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaasPlan extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'features' => 'array',
        'is_active' => 'boolean',
        'is_popular' => 'boolean',
        'monthly_price' => 'decimal:2',
        'yearly_price' => 'decimal:2',
        'otc_charge' => 'decimal:2',
        'premium_monthly_price' => 'decimal:2',
        'sms_parts_per_cycle' => 'integer',
        'allow_radius' => 'boolean',
        'allow_wireguard' => 'boolean',
        'allow_snmp_monitoring' => 'boolean',
        'allow_live_tv_subdomain' => 'boolean',
        'allow_admin_mobile_app' => 'boolean',
        'allow_customer_mobile_app' => 'boolean',
        'allow_tenant_portal' => 'boolean',
        'allow_customer_portal' => 'boolean',
        'allow_whatsapp_gateway' => 'boolean',
        'whatsapp_daily_limit' => 'integer',
    ];

    public function tenants()
    {
        return $this->hasMany(Tenant::class);
    }
}
