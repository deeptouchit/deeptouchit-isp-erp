<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected $hidden = [
        'mail_password',
        'custom_log_api_token',
        'domain_verification_token',
    ];

    protected $casts = [
        'mail_enabled' => 'boolean',
        'platform_sms_enabled' => 'boolean',
        'ip_log_enabled' => 'boolean',
        'subscription_expires_at' => 'datetime',
        'domain_verified_at' => 'datetime',
        'ssl_expires_at' => 'datetime',
        'wallet_balance' => 'float',
        'reseller_vat_exclusion_enabled' => 'boolean',
        'reseller_vat_rate' => 'float',
        'reseller_vat_threshold' => 'float',
        'map_center_lat' => 'float',
        'map_center_lng' => 'float',
        'map_default_zoom' => 'integer',
    ];

    public function plan()
    {
        return $this->belongsTo(SaasPlan::class, 'saas_plan_id');
    }

    public function customers()
    {
        return $this->hasMany(TenantCustomer::class, 'tenant_id');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(TenantSubscription::class);
    }

    public function activeSubscription()
    {
        return $this->hasOne(TenantSubscription::class)->latestOfMany();
    }

    public function trialRegistration()
    {
        return $this->hasOne(TrialRegistration::class, 'provisioned_tenant_id');
    }

    public function invoices()
    {
        return $this->hasMany(SaasInvoice::class);
    }

    public function payments()
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function wallet()
    {
        return $this->hasOne(TenantWallet::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(TenantActivityLog::class)->latest();
    }

    public function smsLogs()
    {
        return $this->hasMany(SmsLog::class)->latest();
    }

    public function tickets()
    {
        return $this->hasMany(SupportTicket::class)->latest();
    }

    public function portalSetting()
    {
        return $this->hasOne(TenantPortalSetting::class, 'tenant_id');
    }

    public function getTotalSmsCountAttribute(): int
    {
        return $this->smsLogs()->count();
    }

    public function getTotalSmsCostAttribute(): float
    {
        return (float) $this->smsLogs()->where('status', '!=', 'failed')->sum('total_cost');
    }

    public function getAdminUserAttribute()
    {
        return $this->users()->where('role', 'isp_admin')->first();
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isSubscriptionExpired(): bool
    {
        return $this->subscription_expires_at !== null
            && $this->subscription_expires_at->isPast();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Get 2-4 uppercase letter company short code / initials (e.g. TDC for Tithi Digital Communication)
     */
    public function getCompanyCodeAttribute(): string
    {
        $name = trim($this->company_name ?: ($this->name ?: 'ISP'));
        $words = preg_split('/[\s\-_]+/', $name);
        if (count($words) >= 2) {
            $code = '';
            foreach ($words as $w) {
                if (!empty($w)) {
                    $code .= strtoupper(substr($w, 0, 1));
                }
            }
            if (strlen($code) >= 2 && strlen($code) <= 5) {
                return $code;
            }
        }

        $clean = preg_replace('/[^a-zA-Z0-9]/', '', $name);
        return strtoupper(substr($clean, 0, 4));
    }
}
