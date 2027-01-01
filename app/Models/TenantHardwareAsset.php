<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantHardwareAsset extends Model
{
    protected $table = 'tenant_hardware_assets';

    public const CATEGORIES = [
        'router' => 'Router',
        'olt' => 'OLT',
        'ont' => 'ONT',
        'switch' => 'Switch',
        'server' => 'Server',
        'ups' => 'UPS / IPS',
        'sfp' => 'SFP Module',
        'rack' => 'Rack / Panel',
        'media_converter' => 'Media Converter',
        'other' => 'Other',
    ];

    public const STATUSES = [
        'active' => 'Active',
        'spare' => 'Spare',
        'faulty' => 'Faulty',
        'retired' => 'Retired',
    ];

    protected $fillable = [
        'tenant_id',
        'asset_code',
        'name',
        'category',
        'brand',
        'model',
        'serial_or_mac',
        'location',
        'quantity',
        'unit_price',
        'purchase_date',
        'warranty_expiry',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'purchase_date' => 'date',
        'warranty_expiry' => 'date',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }
}
