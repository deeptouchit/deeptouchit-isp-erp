<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantAutomationSetting extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'auto_billing_enabled' => 'boolean',
        'auto_send_bill_sms' => 'boolean',
        'auto_cut_enabled' => 'boolean',
        'auto_send_cut_sms' => 'boolean',
        'auto_reconnect_enabled' => 'boolean',
        'auto_send_restore_sms' => 'boolean',
        'expiry_reminders_enabled' => 'boolean',
        'reseller_invoices_enabled' => 'boolean',
        'reseller_invoice_sms_enabled' => 'boolean',
        'wholesale_billing_enabled' => 'boolean',
        'wholesale_billing_sms_enabled' => 'boolean',
        'auto_backup_enabled' => 'boolean',
        'auto_backup_email_enabled' => 'boolean',
        'min_due_threshold' => 'float',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Resolve the sanitized FreeRADIUS group name used for expired/suspended subscribers.
     */
    public function getExpireGroupName(): string
    {
        $custom = trim((string) $this->expire_profile_name);
        if ($custom !== '') {
            $clean = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($custom));
            if ($clean !== '') {
                return str_starts_with($clean, "t{$this->tenant_id}_")
                    ? $clean
                    : "t{$this->tenant_id}_{$clean}";
            }
        }

        return "t{$this->tenant_id}_expired";
    }
}
