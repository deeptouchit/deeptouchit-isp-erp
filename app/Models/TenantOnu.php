<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantOnu extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $hidden = ['pppoe_password', 'wifi_password', 'config_payload', 'customer', 'olt', 'tenant'];

    protected $casts = [
        'onu_id' => 'integer',
        'running_state' => 'integer',
        'control_flag' => 'integer',
        'rx_power_dbm' => 'float',
        'tx_power_dbm' => 'float',
        'distance_m' => 'integer',
        'last_online_at' => 'datetime',
        'last_offline_at' => 'datetime',
        'optical_observed_at' => 'datetime',
        'router_mac_observed_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'pppoe_password' => 'encrypted',
        'wifi_password' => 'encrypted',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function setMacAddressAttribute($value): void
    {
        $this->attributes['mac_address'] = $this->canonicalMac($value);
    }

    public function setRouterMacAttribute($value): void
    {
        $this->attributes['router_mac'] = $this->canonicalMac($value);
    }

    private function canonicalMac($value): ?string
    {
        $value = trim((string) $value);
        $hex = preg_replace('/[^a-fA-F0-9]/', '', $value);

        if (strlen($hex) !== 12 || !ctype_xdigit($hex)) {
            return $value !== '' ? strtoupper($value) : null;
        }

        return strtoupper(implode(':', str_split($hex, 2)));
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function olt(): BelongsTo
    {
        return $this->belongsTo(TenantOlt::class, 'olt_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(TenantCustomer::class, 'customer_id');
    }

    /**
     * Get display router MAC address (dedicated or fallback to auto_router_mac / linked customer)
     */
    public function getDisplayRouterMacAttribute(): ?string
    {
        if (!empty($this->router_mac)) {
            return $this->router_mac;
        }

        if (!empty($this->auto_router_mac)) {
            return $this->auto_router_mac;
        }

        if ($this->relationLoaded('customer') && $this->customer && !empty($this->customer->mac_address)) {
            return $this->customer->mac_address;
        }

        return null;
    }

    /**
     * Get Signal Quality label and color
     * 0 dBm to -20 dBm: Green
     * -21 dBm to -26 dBm: Yellow (Amber)
     * -27 dBm to -32 dBm: Red (Rose)
     */
    public function getSignalQualityAttribute(): array
    {
        $rx = $this->rx_power_dbm;
        if ($rx === null || $rx == 0) {
            return [
                'status' => 'unknown',
                'label' => 'N/A',
                'badge' => 'bg-slate-100 text-slate-600 border-slate-200',
                'color' => 'text-slate-500'
            ];
        }

        // 0 dBm to -20 dBm (Green)
        if ($rx >= config('onu.signal.good_min_dbm')) {
            return [
                'status' => 'good',
                'label' => 'Good',
                'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'color' => 'text-emerald-600'
            ];
        }

        // -21 dBm to -26 dBm (Yellow / Amber)
        if ($rx >= config('onu.signal.warning_min_dbm')) {
            return [
                'status' => 'warning',
                'label' => 'Warning',
                'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
                'color' => 'text-amber-600'
            ];
        }

        // -27 dBm to -32 dBm and below (Red / Rose)
        return [
            'status' => 'critical',
            'label' => 'Critical',
            'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
            'color' => 'text-rose-600'
        ];
    }
}
