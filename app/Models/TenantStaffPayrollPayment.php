<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantStaffPayrollPayment extends Model
{
    protected $table = 'tenant_staff_payroll_payments';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(TenantStaffPayroll::class, 'payroll_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public static function generateVoucherNo(int $tenantId, ?string $payrollVoucher = null): string
    {
        $base = $payrollVoucher ?: ('SALP-' . date('Ym'));
        $prefix = $base . '-P';
        $max = 0;

        foreach (self::where('tenant_id', $tenantId)->where('voucher_no', 'like', $prefix . '%')->pluck('voucher_no') as $vn) {
            if (preg_match('/-P(\d+)$/', (string) $vn, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return $prefix . ($max + 1);
    }
}
