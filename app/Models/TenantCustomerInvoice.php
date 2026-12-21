<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantCustomerInvoice extends Model
{
    use HasFactory;

    protected $table = 'tenant_customer_invoices';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:2',
        'discount' => 'decimal:2',
        'vat_tax' => 'decimal:2',
        'total_payable' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'issue_date' => 'date',
        'due_date' => 'date',
        'paid_at' => 'datetime',
        'auto_generated' => 'boolean',
        'service_period_start' => 'date',
        'service_period_end' => 'date',
        'non_payable_at' => 'datetime',
    ];

    /**
     * Tenant Relationship
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Sub-ISP / Reseller Relationship
     */
    public function reseller(): BelongsTo
    {
        return $this->belongsTo(TenantReseller::class, 'reseller_id');
    }

    /**
     * Customer Subscriber Relationship
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(TenantCustomer::class, 'customer_id');
    }

    /**
     * Package Relationship
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(TenantInternetPackage::class, 'package_id');
    }

    /**
     * Staff Creator Relationship
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Associated Payments Relationship
     */
    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TenantCustomerPayment::class, 'invoice_id')->latest('id');
    }

    /**
     * Generate Unique Serialized Invoice Number (e.g. INV-202609-1001)
     */
    public static function generateInvoiceNo(int $tenantId, ?string $billingMonth = null): string
    {
        $monthPrefix = $billingMonth ? str_replace('-', '', $billingMonth) : Carbon::now()->format('Ym');

        return \App\Services\Billing\BillingSequenceService::nextNumber(
            scopeType: 'tenant_customer_invoice',
            scopeId: $tenantId,
            prefix: 'INV-',
            period: $monthPrefix,
            startAt: 1001,
            padLength: 0,
            maxExistingFinder: fn (string $fullPrefix): int => \App\Services\Billing\BillingSequenceService::maxSuffixForTable(
                'tenant_customer_invoices',
                'invoice_no',
                $fullPrefix,
                $tenantId
            ),
            existsChecker: fn (string $candidate): bool => self::where('tenant_id', $tenantId)
                ->where('invoice_no', $candidate)
                ->exists(),
        );
    }

    /**
     * Exact MikroTik Provisioned Package / Profile Name (e.g. 10Mbps, 15Mbps)
     */
    public function getMikrotikPackageNameAttribute(): string
    {
        // Invoice package_name is the immutable snapshot captured at generation time.
        // Never fall back to the live package/customer relationship when it exists.
        if (filled($this->package_name)) {
            return (string) $this->package_name;
        }

        // Legacy invoices may have a package id but no immutable snapshot.
        // Prefer the customer's preserved package label before using the
        // linked package metadata; this is display-only and does not rewrite
        // historical invoice data.
        if (filled($this->customer?->package_name)) {
            return (string) $this->customer->package_name;
        }

        if (filled($this->package?->name)) {
            return (string) $this->package->name;
        }

        return __('Historical package unavailable');
    }

    /**
     * Formatted Month Label (e.g. September 2026)
     */
    public function getFormattedMonthAttribute(): string
    {
        if (empty($this->billing_month)) return '--';
        try {
            return Carbon::createFromFormat('Y-m', $this->billing_month)->translatedFormat('F Y');
        } catch (\Exception $e) {
            return $this->billing_month;
        }
    }

    /**
     * Status Visual Badge
     */
    public function getStatusBadgeAttribute(): array
    {
        if ($this->status === 'paid' && $this->invoice_type === 'advance') {
            return ['label' => __('Advance Paid'), 'class' => 'bg-sky-50 text-sky-700 border-sky-200', 'icon' => 'fa-forward', 'dot' => 'bg-sky-500'];
        }

        return match ($this->status) {
            'paid' => [
                'label' => __('Paid'),
                'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'icon' => 'fa-check-circle',
                'dot' => 'bg-emerald-500'
            ],
            'partially_paid', 'partial' => [
                'label' => __('Partial'),
                'class' => 'bg-amber-50 text-amber-700 border-amber-200',
                'icon' => 'fa-circle-half-stroke',
                'dot' => 'bg-amber-500'
            ],
            'unpaid' => [
                'label' => __('Unpaid'),
                'class' => 'bg-rose-50 text-rose-700 border-rose-200',
                'icon' => 'fa-clock',
                'dot' => 'bg-rose-500'
            ],
            'overdue' => [
                'label' => __('Overdue'),
                'class' => 'bg-red-50 text-red-800 border-red-200',
                'icon' => 'fa-triangle-exclamation',
                'dot' => 'bg-red-600'
            ],
            'cancelled' => [
                'label' => __('Cancelled'),
                'class' => 'bg-slate-100 text-slate-600 border-slate-200',
                'icon' => 'fa-ban',
                'dot' => 'bg-slate-400'
            ],
            'non_payable' => [
                'label' => __('Non-payable'),
                'class' => 'bg-slate-100 text-slate-600 border-slate-300',
                'icon' => 'fa-ban',
                'dot' => 'bg-slate-500',
            ],
            default => [
                'label' => __(ucfirst($this->status)),
                'class' => 'bg-slate-100 text-slate-700 border-slate-200',
                'icon' => 'fa-circle-info',
                'dot' => 'bg-slate-500'
            ],
        };
    }

    /**
     * Human-friendly payment method label
     */
    public function getPaymentMethodNameAttribute(): string
    {
        return match (strtolower($this->payment_method ?? '')) {
            'cash' => __('Cash in Hand'),
            'bkash' => __('bKash (MFS)'),
            'nagad' => __('Nagad (MFS)'),
            'rocket' => __('Rocket (MFS)'),
            'pos' => __('POS / Handheld Terminal'),
            'online' => __('Online Gateway'),
            'bank' => __('Bank Transfer / Cheque'),
            'wallet' => __('Customer Wallet Balance'),
            default => $this->payment_method ? __(ucfirst($this->payment_method)) : '--',
        };
    }
}
