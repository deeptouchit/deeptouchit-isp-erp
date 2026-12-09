<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PrintTemplate extends Model
{
    public const DOCUMENT_TYPES = [
        'customer_invoice' => 'Customer Bill Invoice',
        'money_receipt' => 'Customer Money Receipt',
        'wholesale_invoice' => 'Wholesale / Reseller Invoice',
        'cash_handover' => 'Cash Handover Voucher',
        'commission_payout' => 'Commission Payout Statement',
        'upstream_voucher' => 'Upstream Payment Voucher',
        'ledger_statement' => 'Financial Ledger Statement',
    ];

    public const DESIGN_MODES = [
        'visual' => 'Visual Designer',
        'custom_html' => 'Custom HTML & CSS',
    ];

    public const DEFAULT_THEME_CONFIG = [
        'accent_color' => '#0891b2',
        'header_style' => 'compact_split',
        'paper_size' => 'a4',
        'font_size' => '12.5',
        'show_logo' => true,
        'show_address' => true,
        'show_verify_code' => true,
        'show_signature' => true,
        'show_watermark' => true,
        'footer_note' => 'Thank you for choosing our service!',
    ];

    protected $fillable = [
        'name',
        'slug',
        'document_type',
        'design_mode',
        'theme_config',
        'custom_html',
        'custom_css',
        'is_active',
        'is_default',
        'is_available_to_tenants',
        'created_by',
    ];

    protected $casts = [
        'theme_config' => 'array',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'is_available_to_tenants' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForDocumentType(Builder $query, string $type): Builder
    {
        return $query->where('document_type', $type);
    }

    public function resolvedThemeConfig(): array
    {
        return array_merge(self::DEFAULT_THEME_CONFIG, is_array($this->theme_config) ? $this->theme_config : []);
    }

    public function getDocumentTypeLabelAttribute(): string
    {
        return self::DOCUMENT_TYPES[$this->document_type] ?? ucfirst(str_replace('_', ' ', (string) $this->document_type));
    }

    public function getDesignModeLabelAttribute(): string
    {
        return self::DESIGN_MODES[$this->design_mode] ?? ucfirst((string) $this->design_mode);
    }
}
