<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TenantStaffPayroll extends Model
{
    use SoftDeletes;

    protected $table = 'tenant_staff_payrolls';

    protected $guarded = ['id'];

    protected $casts = [
        'basic_salary' => 'decimal:2',
        'allowance' => 'decimal:2',
        'commission_bonus' => 'decimal:2',
        'advance_deduction' => 'decimal:2',
        'other_deduction' => 'decimal:2',
        'net_payable' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TenantStaffPayrollPayment::class, 'payroll_id')->orderBy('payment_date')->orderBy('id');
    }

    public static function generateVoucherNo(int $tenantId): string
    {
        $prefix = 'SAL-' . date('Ym') . '-';
        $max = 0;

        foreach (self::withTrashed()->where('tenant_id', $tenantId)->where('voucher_no', 'like', $prefix . '%')->pluck('voucher_no') as $vn) {
            if (preg_match('/(\d+)$/', (string) $vn, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return $prefix . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }
}
