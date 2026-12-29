<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentTransaction extends Model
{
    use HasFactory;

    public const STATUS_INITIATED = 'initiated';
    public const STATUS_PENDING = 'pending';
    public const STATUS_SUCCESSFUL = 'successful';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REVERSED = 'reversed';

    protected $guarded = ['id'];

    protected $casts = [
        'gateway_response' => 'array',
        'initiated_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function scopeWithoutWalletCheckouts(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereNull('payment_method')
              ->orWhere('payment_method', '!=', 'reseller_wallet');
        });
    }

    public function scopeSuccessful(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SUCCESSFUL);
    }

    public function scopeConfirmedSettlements(Builder $query): Builder
    {
        return $query->successful()->where(function (Builder $query): void {
            $query->where('gateway', '!=', 'owner_manual')
                ->orWhereNull('gateway')
                ->orWhereHas('invoice', fn (Builder $invoice) => $invoice->where('status', 'paid'));
        });
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function invoice()
    {
        return $this->belongsTo(SaasInvoice::class, 'saas_invoice_id');
    }

    public function isSuccessful(): bool
    {
        return $this->status === self::STATUS_SUCCESSFUL;
    }

    public function getPaidAtAttribute()
    {
        return $this->completed_at;
    }

    public function getTrxIdAttribute(): ?string
    {
        return $this->transaction_reference;
    }
}
