<?php

namespace App\Services\Billing;

use App\Models\TenantReseller;
use App\Models\TenantResellerWalletTransaction;
use App\Services\Audit\FinancialAuditService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResellerWalletService
{
    public function __construct(
        private readonly FinancialAuditService $audit
    ) {}

    /**
     * Apply a manual credit or debit while keeping the balance and immutable
     * ledger transaction in the same locked database transaction.
     *
     * @return array{reseller: TenantReseller, transaction: TenantResellerWalletTransaction}
     */
    public function adjust(TenantReseller $reseller, string $type, float $amount, ?string $description = null): array
    {
        $type = strtolower(trim($type));
        $amount = round($amount, 2);

        if (! in_array($type, ['credit', 'debit'], true) || $amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => __('A positive wallet adjustment amount is required.'),
            ]);
        }

        return DB::transaction(function () use ($reseller, $type, $amount, $description): array {
            $locked = TenantReseller::query()
                ->where('tenant_id', $reseller->tenant_id)
                ->lockForUpdate()
                ->findOrFail($reseller->id);

            $before = round((float) $locked->wallet_balance, 2);
            $after = $type === 'credit' ? $before + $amount : $before - $amount;
            $minimumBalance = -round((float) $locked->credit_limit, 2);

            if ($after < $minimumBalance) {
                throw ValidationException::withMessages([
                    'amount' => __('This debit exceeds the reseller wallet and approved credit limit.'),
                ]);
            }

            $locked->update(['wallet_balance' => $after]);

            $transaction = TenantResellerWalletTransaction::create([
                'tenant_id' => $locked->tenant_id,
                'reseller_id' => $locked->id,
                'trx_id' => 'WTX-' . Str::upper((string) Str::ulid()),
                'type' => Str::upper($type),
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'payment_method' => 'MANUAL_ADJUSTMENT',
                'reference_no' => 'MANUAL-' . Str::upper((string) Str::ulid()),
                'description' => $description ?: __('Manual reseller wallet :type.', ['type' => $type]),
                'reference_type' => TenantReseller::class,
                'reference_id' => $locked->id,
                'created_by' => Auth::id(),
            ]);

            $this->audit->record($locked->tenant_id, 'RESELLER_WALLET_ADJUSTED', __('Reseller wallet adjusted.'), [
                'reseller_id' => $locked->id,
                'transaction_id' => $transaction->id,
                'transaction_reference' => $transaction->trx_id,
                'type' => $transaction->type,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
            ]);

            return ['reseller' => $locked, 'transaction' => $transaction];
        }, 3);
    }
}
