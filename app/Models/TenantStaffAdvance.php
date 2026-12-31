<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TenantStaffAdvance extends Model
{
    use SoftDeletes;

    protected $table = 'tenant_staff_advances';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:2',
        'deducted_amount' => 'decimal:2',
        'advance_date' => 'date',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(TenantStaffPayroll::class, 'deducted_payroll_id');
    }

    public function remainingAmount(): float
    {
        return max(0.0, round((float) $this->amount - (float) ($this->deducted_amount ?? 0), 2));
    }

    public static function generateVoucherNo(int $tenantId): string
    {
        $prefix = 'ADV-' . date('Ym') . '-';
        $max = 0;

        foreach (self::withTrashed()->where('tenant_id', $tenantId)->where('voucher_no', 'like', $prefix . '%')->pluck('voucher_no') as $vn) {
            if (preg_match('/(\d+)$/', (string) $vn, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return $prefix . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }
}
