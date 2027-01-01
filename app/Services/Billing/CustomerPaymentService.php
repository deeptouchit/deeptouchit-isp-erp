<?php

namespace App\Services\Billing;

use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\TenantGatewayTransaction;
use App\Models\TenantReseller;
use App\Models\TenantResellerWalletTransaction;
use App\Jobs\SendPaymentSmsJob;
use App\Jobs\SyncCustomerNetworkJob;
use App\Models\User;
use App\Services\Audit\FinancialAuditService;
use App\Services\Billing\ExpiryBillingService;
use App\Services\Network\MikrotikApiService;
use App\Services\Network\RadiusService;
use App\Services\SmsService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerPaymentService
{
    public function recordStandalonePayment(
        Tenant $tenant,
        TenantCustomer $customer,
        float $amount,
        string $method,
        ?string $transactionId = null,
        ?string $notes = null,
        ?string $requestKey = null,
        ?int $collectedBy = null,
    ): TenantCustomerPayment {
        $amount = round(max(0.0, $amount), 2);
        abort_if($amount <= 0, 422, __('Payment amount must be greater than zero.'));
        $split = self::computeCommissionSplit($tenant, $customer, $amount);

        $data = [
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'reseller_id' => $customer->reseller_id,
            'invoice_id' => null,
            'invoice_no' => TenantCustomerPayment::generateInvoiceNo($tenant->id),
            'amount' => $amount,
            'payment_method' => $this->normalizeMethod($method),
            'collected_by' => $collectedBy,
            'transaction_id' => $transactionId,
            'status' => 'completed',
            'paid_at' => now(),
            'notes' => $notes,
        ];
        if ($requestKey !== null && $requestKey !== '' && Schema::hasColumn('tenant_customer_payments', 'request_key')) {
            $data['request_key'] = $requestKey;
        }
        if (Schema::hasColumn('tenant_customer_payments', 'commission_rate')) {
            $data['commission_rate'] = $split['commission_rate'];
            $data['reseller_commission'] = $split['reseller_commission'];
            $data['isp_net_amount'] = $split['isp_net_amount'];
        }

        return TenantCustomerPayment::create($data);
    }

    public const ALLOWED_METHODS = [
        'cash',
        'bkash',
        'nagad',
        'rocket',
        'bank',
        'bank_transfer',
        'pos',
        'online',
        'wallet',
        'other',
    ];

    public function __construct(
        private readonly CustomerPaymentPolicy $policy,
        private readonly FinancialAuditService $audit,
    ) {}

    /**
     * Normalize payment channel alias into canonical storage key.
     */
    public function normalizeMethod(string $method): string
    {
        $clean = strtolower(trim($method));

        return match ($clean) {
            'bank_transfer', 'cheque' => 'bank',
            '' => 'cash',
            default => $clean,
        };
    }

    /**
     * Normalize billing month string to canonical YYYY-MM format.
     */
    public function normalizeBillingMonth(?string $month, ?Carbon $fallbackDate = null): string
    {
        $raw = trim((string) $month);
        if (preg_match('/^\d{4}-\d{2}$/', $raw)) {
            return $raw;
        }

        if ($raw !== '') {
            try {
                return Carbon::parse($raw)->format('Y-m');
            } catch (\Throwable) {
                // Fall back to reference date
            }
        }

        return ($fallbackDate ?? Carbon::now())->format('Y-m');
    }

    /**
     * Record an atomic, idempotent payment against a specific customer invoice.
     *
     * @param  array{amount: float, discount?: float, payment_method: string, transaction_id?: ?string, request_key?: ?string, notes?: ?string, paid_at?: mixed, send_sms?: bool}  $input
     * @param  callable|null  $invoiceScope  Optional closure(Builder $query) for actor/reseller isolation
     * @return array{already_processed: bool, invoice: TenantCustomerInvoice, customer: TenantCustomer, payment: TenantCustomerPayment, receipt_no: string, reactivated: bool, mikrotik_synced: bool, radius_synced: bool}
     */
    public function collectForInvoice(
        Tenant $tenant,
        User $actor,
        int $invoiceId,
        array $input,
        ?Request $request = null,
        ?callable $invoiceScope = null,
    ): array {
        $amount = round((float) $input['amount'], 2);
        $discount = round((float) ($input['discount'] ?? 0), 2);
        $method = $this->normalizeMethod((string) $input['payment_method']);
        $requestKey = trim((string) ($input['request_key'] ?? ''));
        $paidAt = ! empty($input['paid_at']) ? Carbon::parse($input['paid_at']) : Carbon::now();
        $useOriginalExpiry = array_key_exists('use_original_expiry', $input) ? (bool) $input['use_original_expiry'] : true;
        $currency = $tenant->currency_symbol ?? '৳';

        $result = DB::transaction(function () use (
            $tenant, $actor, $invoiceId, $amount, $discount, $method,
            $requestKey, $paidAt, $input, $request, $invoiceScope, $currency, $useOriginalExpiry
        ): array {
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();

            $invoiceQuery = TenantCustomerInvoice::where('tenant_id', $tenant->id);
            if ($invoiceScope !== null) {
                $invoiceScope($invoiceQuery);
            }
            $invoice = $invoiceQuery->whereKey($invoiceId)->lockForUpdate()->firstOrFail();

            $customer = TenantCustomer::where('tenant_id', $tenant->id)
                ->whereKey($invoice->customer_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($requestKey !== '' && Schema::hasColumn('tenant_customer_payments', 'request_key')) {
                $existing = TenantCustomerPayment::where('tenant_id', $tenant->id)
                    ->where('request_key', $requestKey)
                    ->first();
                if ($existing) {
                    $same = (int) $existing->invoice_id === (int) $invoice->id
                        && round((float) $existing->amount, 2) === $amount
                        && round((float) $existing->discount, 2) === $discount
                        && $this->normalizeMethod((string) $existing->payment_method) === $method;
                    if (! $same) {
                        $conflictMsg = __('This payment request key was already used for a different transaction.');
                        if ($request?->wantsJson() || $request?->expectsJson()) {
                            throw new HttpResponseException(response()->json([
                                'success' => false,
                                'message' => $conflictMsg,
                            ], 409));
                        }
                        abort(409, $conflictMsg);
                    }

                    return [
                        'already_processed' => true,
                        'invoice' => $invoice,
                        'customer' => $customer,
                        'payment' => $existing,
                        'receipt_no' => $existing->invoice_no,
                        'reactivated' => false,
                    ];
                }
            }

            abort_if(in_array($invoice->status, ['paid', 'cancelled'], true), 422, __('This invoice is already paid or unavailable for payment.'));

            $recordedPaid = round((float) TenantCustomerPayment::where('tenant_id', $tenant->id)
                ->where('invoice_id', $invoice->id)->where('status', 'completed')->sum('amount'), 2);
            $recordedDiscount = round((float) TenantCustomerPayment::where('tenant_id', $tenant->id)
                ->where('invoice_id', $invoice->id)->where('status', 'completed')->sum('discount'), 2);
            $invoiceAmount = round((float) $invoice->amount, 2);
            $currentDue = $invoiceAmount > 0
                ? max(0, round($invoiceAmount - $recordedPaid - $recordedDiscount, 2))
                : round((float) $invoice->due_amount, 2);
            abort_if($currentDue <= 0, 422, __('This invoice is already paid or unavailable for payment.'));
            $coverage = round($amount + $discount, 2);
            abort_if($coverage > $currentDue, 422, __('Payment and discount cannot exceed the invoice due amount.'));

            $commissionSplit = self::computeCommissionSplit($tenant, $customer, $amount);

            $invoice->paid_amount = round($recordedPaid + $amount, 2);
            $invoice->discount = round($recordedDiscount + $discount, 2);
            $invoice->due_amount = max(0, round($currentDue - $coverage, 2));
            if (Schema::hasColumn('tenant_customer_invoices', 'reseller_commission')) {
                $invoice->reseller_commission = round((float) ($invoice->reseller_commission ?? 0) + $commissionSplit['reseller_commission'], 2);
                $invoice->isp_net_amount = round((float) ($invoice->isp_net_amount ?? 0) + $commissionSplit['isp_net_amount'], 2);
            }
            $invoice->paid_at = $invoice->due_amount <= 0 ? $paidAt : null;
            $invoice->payment_method = $method;
            $invoice->status = $invoice->due_amount <= 0 ? 'paid' : 'partially_paid';
            $invoice->save();

            $oldDue = (float) ($customer->due_amount ?? 0);
            $oldExpiry = $customer->expiry_date ? Carbon::parse($customer->expiry_date) : null;
            $invoicePayable = (float) ($invoice->total_payable ?? $invoice->total_amount ?? 0);
            $monthlyBill = ($invoice->due_amount <= 0 && $invoicePayable > 0)
                ? $invoicePayable
                : (float) ($customer->monthly_bill ?? 0);

            $policyResult = $this->policy->calculate(
                oldDue: $oldDue,
                oldExpiry: $oldExpiry,
                monthlyBill: $monthlyBill,
                mode: 'due',
                amountPaid: $amount,
                discount: $discount,
                months: 1,
                extendValidity: true,
                reactivateRequested: true,
                now: $paidAt,
                useOriginalExpiry: $useOriginalExpiry,
            );

            $customer->due_amount = $policyResult['new_due'];
            $resolvedExpiry = $this->ensureExpiryCoversPaidInvoicePeriod($policyResult['new_expiry'], $invoice);
            if ($resolvedExpiry) {
                $customer->expiry_date = $resolvedExpiry;
            }

            $reactivated = false;
            if (($policyResult['can_reactivate'] || ($customer->due_amount <= 0 && $resolvedExpiry && $resolvedExpiry->greaterThan($paidAt))) && in_array($customer->status, ['due', 'expired', 'suspended'], true)) {
                $customer->status = 'active';
                $customer->online_status = 'offline';
                $reactivated = true;
            }
            $customer->save();

            $receiptNo = TenantCustomerPayment::generateInvoiceNo($tenant->id);
            $billingMonth = $this->normalizeBillingMonth($invoice->billing_month, $paidAt);
            $trxId = trim((string) ($input['transaction_id'] ?? '')) ?: null;
            $extraNote = trim((string) ($input['notes'] ?? ''));

            $paymentData = [
                'tenant_id' => $tenant->id,
                'reseller_id' => $customer->reseller_id,
                'customer_id' => $customer->id,
                'invoice_id' => $invoice->id,
                'invoice_no' => $receiptNo,
                'billing_month' => $billingMonth,
                'amount' => $amount,
                'discount' => $discount,
                'payment_method' => $method,
                'transaction_id' => $trxId,
                'collected_by' => $actor->id,
                'status' => 'completed',
                'notes' => __('Payment for Invoice #:invoice.', ['invoice' => $invoice->invoice_no])
                    . ($extraNote !== '' ? ' '.$extraNote : ''),
                'paid_at' => $paidAt,
            ];
            if (Schema::hasColumn('tenant_customer_payments', 'reseller_commission')) {
                $paymentData['commission_rate'] = $commissionSplit['commission_rate'];
                $paymentData['reseller_commission'] = $commissionSplit['reseller_commission'];
                $paymentData['isp_net_amount'] = $commissionSplit['isp_net_amount'];
            }
            if ($requestKey !== '' && Schema::hasColumn('tenant_customer_payments', 'request_key')) {
                $paymentData['request_key'] = $requestKey;
            }

            $payment = TenantCustomerPayment::create($paymentData);

            $this->recordAllocation($tenant->id, $payment->id, $invoice->id, $amount, $discount);
            $this->settleResellerWallet($tenant, $actor, $customer, $payment, $amount, $method, $receiptNo);
            $this->recordGatewayTransaction($tenant, $customer, $payment, $method, 'CUSTOMER_BILL', $request);

            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => User::class,
                'actor_id' => $actor->id,
                'actor_name' => $actor->name ?: __('Admin'),
                'event_type' => 'INVOICE_PAYMENT_COLLECTED',
                'description' => __("Collected payment of :currency:amount for invoice ':invoice' from :customer.", [
                    'currency' => $currency,
                    'amount' => $amount,
                    'invoice' => $invoice->invoice_no,
                    'customer' => $customer->name,
                ]),
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'metadata' => [
                    'invoice_id' => $invoice->id,
                    'invoice_no' => $invoice->invoice_no,
                    'amount' => $amount,
                    'discount' => $discount,
                    'payment_method' => $method,
                    'receipt_no' => $receiptNo,
                    'request_key' => $requestKey !== '' ? $requestKey : null,
                ],
            ]);

            return [
                'already_processed' => false,
                'invoice' => $invoice,
                'customer' => $customer,
                'payment' => $payment,
                'receipt_no' => $receiptNo,
                'reactivated' => $reactivated,
            ];
        });

        $mikrotikSynced = false;
        $radiusSynced = false;

        if (! $result['already_processed']) {
            if ($result['reactivated']) {
                [$mikrotikSynced, $radiusSynced] = $this->syncCustomerNetwork($tenant->id, $result['customer'], $result['payment']->id);
            }

            if (! empty($input['send_sms'])) {
                $this->dispatchPaymentSms($tenant, $result['customer'], $result['payment'], $amount);
            }
        }

        return [
            ...$result,
            'mikrotik_synced' => $mikrotikSynced,
            'radius_synced' => $radiusSynced,
        ];
    }

    /**
     * Atomically reverse all collected payments on a specific invoice,
     * restoring invoice due/status, customer due/expiry, reseller wallet,
     * gateway transaction state, and recording full financial & activity audits.
     *
     * @param  callable|null  $invoiceScope  Optional closure(Builder $query) for actor/reseller isolation
     * @return array{invoice: TenantCustomerInvoice, customer: TenantCustomer, reversed_amount: float, reversed_discount: float, reversed_payment_ids: array<int, int>, wallet_reversed: bool}
     */
    public function reverseInvoicePayments(
        Tenant $tenant,
        User $actor,
        int $invoiceId,
        string $reason,
        ?Request $request = null,
        ?callable $invoiceScope = null,
    ): array {
        $reason = trim($reason) !== '' ? trim($reason) : __('Payment reversed by admin');
        $currency = $tenant->currency_symbol ?? '৳';

        $result = DB::transaction(function () use (
            $tenant, $actor, $invoiceId, $reason, $request, $invoiceScope, $currency
        ): array {
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();

            $invoiceQuery = TenantCustomerInvoice::where('tenant_id', $tenant->id);
            if ($invoiceScope !== null) {
                $invoiceScope($invoiceQuery);
            }
            $invoice = $invoiceQuery->whereKey($invoiceId)->lockForUpdate()->firstOrFail();

            abort_if(
                $invoice->status === 'cancelled',
                422,
                __('Cancelled invoices cannot have payments reversed.')
            );

            $activePayments = TenantCustomerPayment::where('tenant_id', $tenant->id)
                ->where('invoice_id', $invoice->id)
                ->whereNotIn('status', ['void', 'refunded', 'reversed'])
                ->lockForUpdate()
                ->get();

            $reversedPaid = round((float) $invoice->paid_amount, 2);
            $reversedDiscount = round((float) $invoice->discount, 2);

            abort_if(
                $reversedPaid <= 0 && $activePayments->isEmpty() && ! in_array($invoice->status, ['paid', 'partially_paid'], true),
                422,
                __('This invoice has no collected payment to reverse.')
            );

            $customer = TenantCustomer::where('tenant_id', $tenant->id)
                ->whereKey($invoice->customer_id)
                ->lockForUpdate()
                ->firstOrFail();

            $reversedPaymentIds = [];
            $walletReversed = false;

            foreach ($activePayments as $payment) {
                $reversedPaymentIds[] = (int) $payment->id;

                if ($this->reverseResellerWalletForPayment($tenant, $actor, $customer, $payment, $invoice, $reason)) {
                    $walletReversed = true;
                }

                if (class_exists(TenantGatewayTransaction::class) && Schema::hasTable('tenant_gateway_transactions')) {
                    $gatewayUpdate = ['status' => 'REVERSED'];
                    if (Schema::hasColumn('tenant_gateway_transactions', 'status_message')) {
                        $gatewayUpdate['status_message'] = Str::limit(__('Reversed: :reason', ['reason' => $reason]), 250);
                    }
                    TenantGatewayTransaction::where('tenant_id', $tenant->id)
                        ->where('transaction_id', 'PGW-CUST-' . $payment->id)
                        ->update($gatewayUpdate);
                }

                if (Schema::hasTable('tenant_customer_payment_allocations')) {
                    DB::table('tenant_customer_payment_allocations')
                        ->where('tenant_id', $tenant->id)
                        ->where('payment_id', $payment->id)
                        ->where('invoice_id', $invoice->id)
                        ->delete();
                }

                $payment->status = 'void';
                $payment->notes = trim(($payment->notes ? $payment->notes . ' | ' : '') . __('REVERSED: :reason', ['reason' => $reason]));
                $payment->save();
            }

            if ($reversedPaid <= 0 && $activePayments->isNotEmpty()) {
                $reversedPaid = round((float) $activePayments->sum('amount'), 2);
                $reversedDiscount = round((float) $activePayments->sum('discount'), 2);
            }

            $oldInvoiceStatus = $invoice->status;
            $invoice->total_payable = round((float) $invoice->total_payable + $reversedDiscount, 2);
            $invoice->paid_amount = 0.00;
            $invoice->discount = 0.00;
            $invoice->due_amount = max(0.0, round((float) $invoice->total_payable, 2));
            if (Schema::hasColumn('tenant_customer_invoices', 'reseller_commission')) {
                $invoice->reseller_commission = 0.00;
                $invoice->isp_net_amount = 0.00;
            }
            $invoice->paid_at = null;
            $invoice->payment_method = null;
            $invoice->status = ($invoice->due_date && Carbon::parse($invoice->due_date)->lt(Carbon::today()))
                ? 'overdue'
                : 'unpaid';
            $invoice->save();

            $oldCustomerDue = round((float) ($customer->due_amount ?? 0), 2);
            $oldCustomerStatus = $customer->status;
            $oldCustomerExpiry = $customer->expiry_date ? Carbon::parse($customer->expiry_date)->toDateString() : null;

            $customer->due_amount = round($oldCustomerDue + $reversedPaid + $reversedDiscount, 2);
            $monthlyBill = (float) ($customer->monthly_bill ?? 0);
            $statusDeactivated = false;

            if ($monthlyBill > 0 && $reversedPaid >= $monthlyBill && $customer->expiry_date) {
                $currentExpiry = Carbon::parse($customer->expiry_date);
                if ($currentExpiry->gt(Carbon::now())) {
                    $revertedExpiry = $currentExpiry->copy()->subMonth()->endOfDay();
                    $customer->expiry_date = $revertedExpiry;
                    if ($revertedExpiry->lte(Carbon::now()) && $customer->status === 'active') {
                        $customer->status = 'due';
                        $statusDeactivated = true;
                    }
                }
            } elseif ($customer->due_amount > 0 && $customer->status === 'active' && $customer->expiry_date && Carbon::parse($customer->expiry_date)->lte(Carbon::now())) {
                $customer->status = 'due';
                $statusDeactivated = true;
            }

            $customer->save();

            $auditDescription = __("Reversed payment of :currency:amount for invoice ':invoice' (:customer). Reason: :reason", [
                'currency' => $currency,
                'amount' => number_format($reversedPaid, 2),
                'invoice' => $invoice->invoice_no,
                'customer' => $customer->name,
                'reason' => $reason,
            ]);

            $auditMeta = [
                'invoice_id' => $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'customer_id' => $customer->id,
                'reversed_amount' => $reversedPaid,
                'reversed_discount' => $reversedDiscount,
                'reversed_payment_ids' => $reversedPaymentIds,
                'old_invoice_status' => $oldInvoiceStatus,
                'new_invoice_status' => $invoice->status,
                'old_customer_due' => $oldCustomerDue,
                'new_customer_due' => (float) $customer->due_amount,
                'old_customer_status' => $oldCustomerStatus,
                'new_customer_status' => $customer->status,
                'old_customer_expiry' => $oldCustomerExpiry,
                'new_customer_expiry' => $customer->expiry_date ? Carbon::parse($customer->expiry_date)->toDateString() : null,
                'wallet_reversed' => $walletReversed,
                'reason' => $reason,
            ];

            $this->audit->record($tenant, 'INVOICE_PAYMENT_REVERSED', $auditDescription, $auditMeta, $request);

            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => User::class,
                'actor_id' => $actor->id,
                'actor_name' => $actor->name ?: __('Admin'),
                'event_type' => 'INVOICE_PAYMENT_REVERSED',
                'description' => $auditDescription,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'metadata' => $auditMeta,
            ]);

            return [
                'invoice' => $invoice,
                'customer' => $customer,
                'reversed_amount' => $reversedPaid,
                'reversed_discount' => $reversedDiscount,
                'reversed_payment_ids' => $reversedPaymentIds,
                'wallet_reversed' => $walletReversed,
                'status_deactivated' => $statusDeactivated,
            ];
        });

        if (! empty($result['status_deactivated'])) {
            $this->syncCustomerNetwork($tenant->id, $result['customer'], 0);
        }

        return [
            'invoice' => $result['invoice'],
            'customer' => $result['customer'],
            'reversed_amount' => $result['reversed_amount'],
            'reversed_discount' => $result['reversed_discount'],
            'reversed_payment_ids' => $result['reversed_payment_ids'],
            'wallet_reversed' => $result['wallet_reversed'],
        ];
    }

    private function reverseResellerWalletForPayment(
        Tenant $tenant,
        User $actor,
        TenantCustomer $customer,
        TenantCustomerPayment $payment,
        TenantCustomerInvoice $invoice,
        string $reason,
    ): bool {
        if (! Schema::hasTable('tenant_reseller_wallet_transactions')) {
            return false;
        }

        $walletTxs = TenantResellerWalletTransaction::where('tenant_id', $tenant->id)
            ->where('reference_type', TenantCustomerPayment::class)
            ->where('reference_id', $payment->id)
            ->lockForUpdate()
            ->get();

        if ($walletTxs->isEmpty()) {
            return false;
        }

        $currency = $tenant->currency_symbol ?: '৳';
        $reversedAny = false;

        foreach ($walletTxs as $tx) {
            $amount = round((float) $tx->amount, 2);
            if ($amount <= 0) {
                continue;
            }

            $reseller = TenantReseller::where('tenant_id', $tenant->id)
                ->lockForUpdate()
                ->find($tx->reseller_id);

            if (! $reseller) {
                continue;
            }

            $balanceBefore = (float) $reseller->wallet_balance;
            $reverseType = strtoupper((string) $tx->type) === 'DEBIT' ? 'CREDIT' : 'DEBIT';

            if ($reverseType === 'CREDIT') {
                $reseller->increment('wallet_balance', $amount);
            } else {
                $reseller->decrement('wallet_balance', $amount);
            }
            $reseller->refresh();

            TenantResellerWalletTransaction::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $reseller->id,
                'trx_id' => 'TRX-' . strtoupper(Str::random(12)),
                'type' => $reverseType,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $reseller->wallet_balance,
                'payment_method' => strtoupper((string) ($payment->payment_method ?: 'REVERSAL')),
                'reference_no' => $payment->invoice_no,
                'reference_id' => $payment->id,
                'reference_type' => TenantCustomerPayment::class,
                'description' => "Payment reversal for '{$customer->username}' ({$customer->name}), Invoice #{$invoice->invoice_no}, Receipt {$payment->invoice_no}: {$currency}" . number_format($amount, 2) . ". Reason: {$reason}",
                'created_by' => $actor->id,
            ]);

            $reversedAny = true;
        }

        return $reversedAny;
    }

    /**
     * Record an atomic, idempotent payment against a customer's account across all channels
     * (Finance Receipts, Customer Quick Pay, Collector POS Terminal).
     *
     * @param  array{
     *   amount: float,
     *   discount?: float,
     *   payment_method: string,
     *   mode?: string,
     *   months?: int,
     *   billing_month?: ?string,
     *   transaction_id?: ?string,
     *   request_key?: ?string,
     *   notes?: ?string,
     *   paid_at?: mixed,
     *   extend_validity?: bool,
     *   reactivate_line?: bool,
     *   send_sms?: bool,
     *   create_cycle_invoice_on_zero_due?: bool,
     *   sync_network_always?: bool,
     *   audit_event?: string,
     * }  $input
     * @param  callable|null  $customerScope  Optional closure(Builder $query) for actor/reseller isolation
     * @return array{already_processed: bool, customer: TenantCustomer, payment: TenantCustomerPayment, receipt_no: string, reactivated: bool, mikrotik_synced: bool, radius_synced: bool, remaining_days: int}
     */
    public function collectForCustomer(
        Tenant $tenant,
        User $actor,
        int $customerId,
        array $input,
        ?Request $request = null,
        ?callable $customerScope = null,
    ): array {
        $amount = round((float) $input['amount'], 2);
        $discount = round((float) ($input['discount'] ?? 0), 2);
        $method = $this->normalizeMethod((string) $input['payment_method']);
        $mode = in_array(($input['mode'] ?? 'due'), ['due', 'advance', 'custom'], true) ? $input['mode'] : 'due';
        $months = max(1, (int) ($input['months'] ?? 1));
        $requestKey = trim((string) ($input['request_key'] ?? ''));
        $paidAt = ! empty($input['paid_at']) ? Carbon::parse($input['paid_at']) : Carbon::now();
        $billingMonth = $this->normalizeBillingMonth($input['billing_month'] ?? null, $paidAt);
        $extendValidity = array_key_exists('extend_validity', $input) ? (bool) $input['extend_validity'] : true;
        $reactivateRequested = array_key_exists('reactivate_line', $input) ? (bool) $input['reactivate_line'] : true;
        $createCycleOnZeroDue = (bool) ($input['create_cycle_invoice_on_zero_due'] ?? false);
        $useOriginalExpiry = array_key_exists('use_original_expiry', $input) ? (bool) $input['use_original_expiry'] : true;
        $syncNetworkAlways = (bool) ($input['sync_network_always'] ?? false);
        $currency = $tenant->currency_symbol ?? '৳';

        $result = DB::transaction(function () use (
            $tenant, $actor, $customerId, $amount, $discount, $method, $mode, $months,
            $requestKey, $paidAt, $billingMonth, $extendValidity, $reactivateRequested,
            $createCycleOnZeroDue, $input, $request, $customerScope, $currency, $useOriginalExpiry
        ): array {
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();

            $customerQuery = TenantCustomer::where('tenant_id', $tenant->id)->with('package');
            if ($customerScope !== null) {
                $customerScope($customerQuery);
            }
            $customer = $customerQuery->whereKey($customerId)->lockForUpdate()->firstOrFail();

            if ($requestKey !== '' && Schema::hasColumn('tenant_customer_payments', 'request_key')) {
                $existing = TenantCustomerPayment::where('tenant_id', $tenant->id)
                    ->where('request_key', $requestKey)
                    ->first();

                if ($existing) {
                    $same = (int) $existing->customer_id === (int) $customer->id
                        && round((float) $existing->amount, 2) === $amount
                        && round((float) $existing->discount, 2) === $discount
                        && $this->normalizeMethod((string) $existing->payment_method) === $method;
                    if (! $same) {
                        $conflictMsg = __('This payment request key was already used for a different transaction.');
                        if ($request?->wantsJson() || $request?->expectsJson()) {
                            throw new HttpResponseException(response()->json([
                                'success' => false,
                                'message' => $conflictMsg,
                            ], 409));
                        }
                        abort(409, $conflictMsg);
                    }

                    return [
                        'already_processed' => true,
                        'customer' => $customer,
                        'payment' => $existing,
                        'receipt_no' => $existing->invoice_no,
                        'reactivated' => false,
                    ];
                }
            }

            $oldDue = max(0.0, round((float) ($customer->due_amount ?? 0), 2));
            $oldExpiry = $customer->expiry_date ? Carbon::parse($customer->expiry_date) : null;
            $monthlyBill = max(0.0, round((float) ($customer->monthly_bill ?? 0), 2));

            $priorityInvoiceId = null;
            if (config('billing.expiry_engine.enabled', false) && $monthlyBill > 0) {
                $expiryBilling = app(ExpiryBillingService::class);
                if ($oldExpiry && $oldExpiry->isPast() && in_array($mode, ['due', 'advance'], true)) {
                    $renewal = $expiryBilling->createRenewalInvoiceForLockedCustomer($tenant, $customer, CarbonImmutable::instance($paidAt));
                    $priorityInvoiceId = $renewal->id;
                    if ($mode === 'advance' && $months > 1 && $renewal->service_period_end) {
                        $expiryBilling->createAdvanceInvoices($tenant, $customer, CarbonImmutable::parse($renewal->service_period_end), $months - 1);
                    }
                } elseif ($mode === 'advance' && $oldExpiry) {
                    $expiryBilling->createAdvanceInvoices($tenant, $customer, CarbonImmutable::instance($oldExpiry), $months);
                }
            }

            $openInvoices = TenantCustomerInvoice::where('tenant_id', $tenant->id)
                ->where('customer_id', $customer->id)
                ->whereIn('status', ['unpaid', 'partial', 'partially_paid', 'due', 'overdue'])
                ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$priorityInvoiceId ?: 0])
                ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $trxId = trim((string) ($input['transaction_id'] ?? ''))
                ?: ('TRX-'.strtoupper(substr(md5(uniqid((string) $customer->id, true)), 0, 10)));
            $receiptNo = TenantCustomerPayment::generateInvoiceNo($tenant->id);
            $rawNote = trim((string) ($input['notes'] ?? ''));

            $commissionSplit = self::computeCommissionSplit($tenant, $customer, $amount);

            $paymentData = [
                'tenant_id' => $tenant->id,
                'reseller_id' => $customer->reseller_id,
                'customer_id' => $customer->id,
                'invoice_no' => $receiptNo,
                'billing_month' => $billingMonth,
                'amount' => $amount,
                'discount' => $discount,
                'payment_method' => $method,
                'collected_by' => $actor->id,
                'status' => 'completed',
                'paid_at' => $paidAt,
                'transaction_id' => $trxId,
                'notes' => $rawNote !== '' ? $rawNote : ($mode === 'advance'
                    ? ($months === 1
                        ? __('Advance recharge for :count month', ['count' => $months])
                        : __('Advance recharge for :count months', ['count' => $months]))
                    : __('Bill payment for :month', ['month' => $billingMonth])),
                'sms_sent' => false,
            ];
            if (Schema::hasColumn('tenant_customer_payments', 'reseller_commission')) {
                $paymentData['commission_rate'] = $commissionSplit['commission_rate'];
                $paymentData['reseller_commission'] = $commissionSplit['reseller_commission'];
                $paymentData['isp_net_amount'] = $commissionSplit['isp_net_amount'];
            }
            if (Schema::hasColumn('tenant_customer_payments', 'reseller_commission')) {
                $paymentData['commission_rate'] = $commissionSplit['commission_rate'];
                $paymentData['reseller_commission'] = $commissionSplit['reseller_commission'];
                $paymentData['isp_net_amount'] = $commissionSplit['isp_net_amount'];
            }
            if ($requestKey !== '' && Schema::hasColumn('tenant_customer_payments', 'request_key')) {
                $paymentData['request_key'] = $requestKey;
            }

            $payment = TenantCustomerPayment::create($paymentData);
            $reactivated = false;

            if ($createCycleOnZeroDue && $oldDue <= 0 && $openInvoices->isEmpty() && $extendValidity && $monthlyBill > 0) {
                // Accrual new-cycle renewal (POS terminal zero-due flow)
                $cycleCharge = round($monthlyBill * $months, 2);
                $payableAfterDiscount = max(0.0, round($cycleCharge - $discount, 2));
                $remainingDue = max(0.0, round($payableAfterDiscount - $amount, 2));
                $overpayment = max(0.0, round($amount - $payableAfterDiscount, 2));

                $customer->due_amount = $remainingDue;

                $cyclePaid = min($amount, $payableAfterDiscount);
                $cycleSplit = self::computeCommissionSplit($tenant, $customer, $cyclePaid);

                $cycleInvoice = TenantCustomerInvoice::create([
                    'tenant_id' => $tenant->id,
                    'customer_id' => $customer->id,
                    'reseller_id' => $customer->reseller_id,
                    'package_id' => $customer->package_id ?? $customer->internet_package_id,
                    'billing_month' => $billingMonth,
                    'invoice_no' => TenantCustomerInvoice::generateInvoiceNo($tenant->id, $billingMonth),
                    'amount' => $cycleCharge,
                    'discount' => $discount,
                    'vat_tax' => 0.00,
                    'total_payable' => $payableAfterDiscount,
                    'paid_amount' => $cyclePaid,
                    'reseller_commission' => $cycleSplit['reseller_commission'],
                    'isp_net_amount' => $cycleSplit['isp_net_amount'],
                    'due_amount' => $remainingDue,
                    'status' => $remainingDue > 0 ? 'partially_paid' : 'paid',
                    'issue_date' => $paidAt->copy()->startOfDay(),
                    'due_date' => $paidAt->copy()->startOfDay(),
                    'paid_at' => $paidAt,
                    'payment_method' => $method,
                    'created_by' => $actor->id,
                    'notes' => "Renewal Payment #{$payment->id} ({$trxId})",
                    'auto_generated' => false,
                ]);

                $payment->invoice_id = $cycleInvoice->id;
                $payment->save();

                $this->recordAllocation($tenant->id, $payment->id, $cycleInvoice->id, min($amount, $payableAfterDiscount), $discount);

                if ($overpayment > 0) {
                    $this->creditAdvanceBalance($customer, $overpayment);
                }

                $baseExpiry = ($useOriginalExpiry && $oldExpiry)
                    ? $oldExpiry->copy()
                    : (($oldExpiry && $oldExpiry->isFuture()) ? $oldExpiry->copy() : $paidAt->copy()->startOfDay());
                $customer->expiry_date = $baseExpiry->addMonths($months)->endOfDay();

                if ($reactivateRequested || $remainingDue <= 0) {
                    if ($customer->status !== 'active') {
                        $reactivated = true;
                    }
                    $customer->status = 'active';
                }
                $customer->save();
            } else {
                // Policy-driven due/advance/custom settlement + FIFO invoice allocation
                $policyResult = $this->policy->calculate(
                    oldDue: $oldDue,
                    oldExpiry: $oldExpiry,
                    monthlyBill: $monthlyBill,
                    mode: $mode,
                    amountPaid: $amount,
                    discount: $discount,
                    months: $months,
                    extendValidity: $extendValidity,
                    reactivateRequested: $reactivateRequested,
                    now: $paidAt,
                    useOriginalExpiry: $useOriginalExpiry,
                );

                $customer->due_amount = $policyResult['new_due'];
                if ($policyResult['new_expiry']) {
                    $customer->expiry_date = $policyResult['new_expiry'];
                }

                if ($policyResult['can_reactivate']) {
                    $customer->status = 'active';
                    $reactivated = true;
                }

                $overpayment = ($oldDue > 0 && $amount + $discount > $oldDue)
                    ? max(0.0, round($amount - max(0.0, $oldDue - $discount), 2))
                    : 0.0;
                if ($overpayment > 0 && $mode === 'due') {
                    $this->creditAdvanceBalance($customer, $overpayment);
                }

                $customer->save();

                $firstInvoiceId = $this->allocateAcrossOpenInvoices($tenant, $customer, $payment->id, $openInvoices, $amount, $discount, $method, $paidAt);
                $allocationCount = Schema::hasTable('tenant_customer_payment_allocations')
                    ? DB::table('tenant_customer_payment_allocations')->where('payment_id', $payment->id)->count()
                    : ($firstInvoiceId === null ? 0 : 1);
                if ($allocationCount === 1 && $firstInvoiceId !== null) {
                    $payment->invoice_id = $firstInvoiceId;
                } else {
                    $payment->invoice_id = null;
                }
                $payment->save();
            }

            $this->settleResellerWallet($tenant, $actor, $customer, $payment, $amount, $method, $receiptNo);
            $this->recordGatewayTransaction($tenant, $customer, $payment, $method, $mode === 'advance' ? 'CUSTOMER_RECHARGE' : 'CUSTOMER_BILL', $request);

            return [
                'already_processed' => false,
                'customer' => $customer,
                'payment' => $payment,
                'receipt_no' => $receiptNo,
                'reactivated' => $reactivated,
                'old_due' => $oldDue,
                'old_expiry' => $oldExpiry,
            ];
        });

        $mikrotikSynced = false;
        $radiusSynced = false;

        if (! $result['already_processed']) {
            $customer = $result['customer'];
            $payment = $result['payment'];

            if ($result['reactivated'] || $syncNetworkAlways) {
                [$mikrotikSynced, $radiusSynced] = $this->syncCustomerNetwork($tenant->id, $customer, $payment->id);
            }

            if (! empty($input['send_sms']) && ! empty($customer->phone)) {
                $this->dispatchPaymentSms($tenant, $customer, $payment, $amount);
            }

            $auditEvent = (string) ($input['audit_event'] ?? 'CUSTOMER_PAYMENT_COLLECTED');
            $this->audit->record(
                $tenant,
                $auditEvent,
                __("Collected :currency:amount from subscriber ':name' (:username) via :method. Receipt: :receipt.", [
                    'currency' => $currency,
                    'amount' => number_format($amount, 2),
                    'name' => $customer->name,
                    'username' => $customer->username,
                    'method' => $payment->payment_method_name,
                    'receipt' => $result['receipt_no'],
                ]),
                [
                    'payment_id' => $payment->id,
                    'receipt_no' => $result['receipt_no'],
                    'customer_id' => $customer->id,
                    'amount' => $amount,
                    'discount' => $discount,
                    'old_due' => $result['old_due'] ?? null,
                    'new_due' => (float) $customer->due_amount,
                    'old_expiry' => isset($result['old_expiry']) && $result['old_expiry'] ? $result['old_expiry']->format('Y-m-d') : null,
                    'new_expiry' => $customer->expiry_date ? Carbon::parse($customer->expiry_date)->format('Y-m-d') : null,
                    'is_reactivated' => $result['reactivated'],
                    'network_provisioning' => [
                        'mikrotik' => $mikrotikSynced ? 'success' : 'pending_retry',
                        'radius' => $radiusSynced ? 'success' : 'pending_retry',
                    ],
                ],
                $request,
            );
        }

        $remainingDays = 0;
        if ($result['customer']->expiry_date) {
            $exp = Carbon::parse($result['customer']->expiry_date);
            $remainingDays = $exp->isPast() ? 0 : (int) Carbon::today()->diffInDays($exp, false);
        }

        return [
            'already_processed' => $result['already_processed'],
            'customer' => $result['customer'],
            'payment' => $result['payment'],
            'receipt_no' => $result['receipt_no'],
            'reactivated' => $result['reactivated'],
            'mikrotik_synced' => $mikrotikSynced,
            'radius_synced' => $radiusSynced,
            'remaining_days' => $remainingDays,
        ];
    }

    private function allocateAcrossOpenInvoices(
        Tenant $tenant,
        TenantCustomer $customer,
        int $paymentId,
        iterable $openInvoices,
        float $amount,
        float $discount,
        string $method,
        Carbon $paidAt,
    ): ?int {
        $remainingCash = $amount;
        $remainingDiscount = $discount;
        $firstInvoiceId = null;

        foreach ($openInvoices as $invoice) {
            if ($remainingCash <= 0 && $remainingDiscount <= 0) {
                break;
            }

            $currentDue = max(0.0, round((float) $invoice->due_amount, 2));
            if ($currentDue <= 0) {
                continue;
            }

            $cashApplied = min($remainingCash, $currentDue);
            $discountApplied = min($remainingDiscount, max(0.0, round($currentDue - $cashApplied, 2)));
            $coverage = round($cashApplied + $discountApplied, 2);
            if ($coverage <= 0) {
                continue;
            }

            $invoice->paid_amount = round((float) $invoice->paid_amount + $cashApplied, 2);
            $invoice->discount = round((float) $invoice->discount + $discountApplied, 2);
            $invoice->due_amount = max(0.0, round($currentDue - $coverage, 2));
            $invoice->status = $invoice->due_amount <= 0 ? 'paid' : 'partially_paid';
            $invoice->paid_at = $invoice->due_amount <= 0 ? $paidAt : null;
            $invoice->payment_method = $method;
            $invoiceSplit = self::computeCommissionSplit($tenant, $customer, $cashApplied);
            if (Schema::hasColumn('tenant_customer_invoices', 'reseller_commission')) {
                $invoice->reseller_commission = round(
                    (float) ($invoice->reseller_commission ?? 0) + $invoiceSplit['reseller_commission'],
                    2,
                );
                $invoice->isp_net_amount = round(
                    (float) ($invoice->isp_net_amount ?? 0) + $invoiceSplit['isp_net_amount'],
                    2,
                );
            }
            $invoice->save();

            $this->recordAllocation($tenant->id, $paymentId, $invoice->id, $cashApplied, $discountApplied);

            $firstInvoiceId ??= $invoice->id;
            $remainingCash = round($remainingCash - $cashApplied, 2);
            $remainingDiscount = round($remainingDiscount - $discountApplied, 2);
        }

        return $firstInvoiceId;
    }

    private function recordAllocation(int $tenantId, int $paymentId, int $invoiceId, float $amount, float $discount): void
    {
        if (! Schema::hasTable('tenant_customer_payment_allocations')) {
            return;
        }

        DB::table('tenant_customer_payment_allocations')->insert([
            'tenant_id' => $tenantId,
            'payment_id' => $paymentId,
            'invoice_id' => $invoiceId,
            'amount' => round($amount, 2),
            'discount' => round($discount, 2),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function syncCustomerCollectibleDue(TenantCustomer $customer): void
    {
        $customer->due_amount = round((float) TenantCustomerInvoice::where('tenant_id', $customer->tenant_id)
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', ['cancelled', 'non_payable'])
            ->whereIn('status', ['unpaid', 'partially_paid', 'partial', 'due', 'overdue'])
            ->sum('due_amount'), 2);
        $customer->save();
    }

    private function creditAdvanceBalance(TenantCustomer $customer, float $overpayment): void
    {
        // Business model rule (validity/invoice-based ISP billing):
        // Do NOT park payments in a stranded one-way tenant_customers.wallet_balance bucket.
        // Only record in advance_amount if that dedicated column explicitly exists.
        if ($overpayment <= 0) {
            return;
        }

        if (Schema::hasColumn('tenant_customers', 'advance_amount')) {
            $customer->advance_amount = round((float) ($customer->advance_amount ?? 0) + $overpayment, 2);
        }
    }

    /**
     * Compute reseller commission split for a payment amount.
     *
     * @return array{commission_rate: float, reseller_commission: float, isp_net_amount: float}
     */
    public static function computeCommissionSplit(Tenant $tenant, ?TenantCustomer $customer, float $amount): array
    {
        $amount = round(max(0.0, $amount), 2);
        if (! $customer || empty($customer->reseller_id) || $amount <= 0) {
            return [
                'commission_rate' => 0.0,
                'reseller_commission' => 0.0,
                'isp_net_amount' => $amount,
            ];
        }

        $reseller = TenantReseller::where('tenant_id', $tenant->id)->find($customer->reseller_id);
        if (! $reseller) {
            return [
                'commission_rate' => 0.0,
                'reseller_commission' => 0.0,
                'isp_net_amount' => $amount,
            ];
        }

        $vatPolicy = $reseller->vatPolicyFor($tenant, $customer);
        $breakdown = $reseller->calculateCommissionBreakdown($amount, $vatPolicy['excluded'], $vatPolicy['vat_rate']);

        return [
            'commission_rate' => (float) ($breakdown['commission_rate'] ?? 0.0),
            'reseller_commission' => (float) ($breakdown['commission_amount'] ?? 0.0),
            'isp_net_amount' => (float) ($breakdown['reseller_cost'] ?? $amount),
        ];
    }

    /**
     * Apply reseller wallet rules for reseller-owned subscribers:
     * - Reseller / reseller collector: verify available balance and DEBIT net cost (excluding 5% VAT when monthly rate > 500).
     * - ISP admin / staff collecting directly: CREDIT VAT-excluded commission to reseller wallet with audit record.
     */
    private function settleResellerWallet(
        Tenant $tenant,
        User $actor,
        TenantCustomer $customer,
        TenantCustomerPayment $payment,
        float $amount,
        string $method,
        string $receiptNo,
    ): void {
        if (empty($customer->reseller_id)) {
            return;
        }

        $reseller = TenantReseller::where('tenant_id', $tenant->id)
            ->lockForUpdate()
            ->find($customer->reseller_id);

        if (! $reseller) {
            return;
        }

        $freshTenant = Tenant::find($tenant->id) ?? $tenant;
        $vatPolicy = $reseller->vatPolicyFor($freshTenant, $customer);
        $breakdown = $reseller->calculateCommissionBreakdown($amount, $vatPolicy['excluded'], $vatPolicy['vat_rate']);
        $currency = $tenant->currency_symbol ?: '৳';
        $vatSuffix = $breakdown['vat_excluded']
            ? " ({$breakdown['vat_rate']}% VAT excluded: {$currency}" . number_format($breakdown['vat_amount'], 2) . ", Commissionable: {$currency}" . number_format($breakdown['commissionable_amount'], 2) . ')'
            : '';

        if (! empty($actor->reseller_id)) {
            if ((int) $actor->reseller_id !== (int) $reseller->id) {
                throw ValidationException::withMessages([
                    'amount' => __('Unauthorized reseller wallet operation.'),
                ]);
            }

            $resellerCost = $breakdown['reseller_cost'];
            $available = (float) $reseller->total_available_balance;
            if ($available < $resellerCost) {
                throw ValidationException::withMessages([
                    'amount' => __('Partner Wallet balance insufficient. Required: :currency:required, Available: :currency:available. Please recharge wallet first.', [
                        'currency' => $currency,
                        'required' => number_format($resellerCost, 2),
                        'available' => number_format($available, 2),
                    ]),
                ]);
            }

            if ($resellerCost > 0) {
                $balanceBefore = (float) $reseller->wallet_balance;
                $reseller->decrement('wallet_balance', $resellerCost);
                $reseller->refresh();

                TenantResellerWalletTransaction::create([
                    'tenant_id' => $tenant->id,
                    'reseller_id' => $reseller->id,
                    'trx_id' => 'TRX-' . strtoupper(Str::random(12)),
                    'type' => 'DEBIT',
                    'amount' => $resellerCost,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $reseller->wallet_balance,
                    'payment_method' => strtoupper($method),
                    'reference_no' => $receiptNo,
                    'reference_id' => $payment->id,
                    'reference_type' => TenantCustomerPayment::class,
                    'description' => "Bill collection for '{$customer->username}' ({$customer->name}). Collected: {$currency}" . number_format($amount, 2) . ", Net Cost: {$currency}" . number_format($resellerCost, 2) . " (Commission {$breakdown['commission_rate']}%{$vatSuffix}).",
                    'created_by' => $actor->id,
                ]);
            }

            return;
        }

        // ISP admin/staff collected directly from a reseller's subscriber: credit reseller commission without debiting wallet.
        $this->creditResellerCommission(
            tenant: $tenant,
            reseller: $reseller,
            customer: $customer,
            payment: $payment,
            breakdown: $breakdown,
            amount: $amount,
            method: $method,
            receiptNo: $receiptNo,
            vatSuffix: $vatSuffix,
            descriptionPrefix: "Direct ISP collection commission for '{$customer->username}' ({$customer->name}) collected by {$actor->name}.",
            actorId: $actor->id,
        );
    }

    /**
     * Credit reseller wallet with VAT-excluded commission and record an audit ledger entry.
     *
     * @param  array<string, mixed>  $breakdown
     */
    private function creditResellerCommission(
        Tenant $tenant,
        TenantReseller $reseller,
        TenantCustomer $customer,
        TenantCustomerPayment $payment,
        array $breakdown,
        float $amount,
        string $method,
        string $receiptNo,
        string $vatSuffix,
        string $descriptionPrefix,
        ?int $actorId = null,
    ): void {
        $commission = (float) ($breakdown['commission_amount'] ?? 0);
        if ($commission <= 0) {
            return;
        }

        $currency = $tenant->currency_symbol ?: '৳';
        $balanceBefore = (float) $reseller->wallet_balance;
        $reseller->increment('wallet_balance', $commission);
        $reseller->refresh();

        TenantResellerWalletTransaction::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'trx_id' => 'TRX-' . strtoupper(Str::random(12)),
            'type' => 'CREDIT',
            'amount' => $commission,
            'balance_before' => $balanceBefore,
            'balance_after' => $reseller->wallet_balance,
            'payment_method' => strtoupper($method),
            'reference_no' => $receiptNo,
            'reference_id' => $payment->id,
            'reference_type' => TenantCustomerPayment::class,
            'description' => "{$descriptionPrefix} Bill: {$currency}" . number_format($amount, 2) . ", Commission ({$breakdown['commission_rate']}%): {$currency}" . number_format($commission, 2) . "{$vatSuffix}.",
            'created_by' => $actorId,
        ]);
    }

    private function recordGatewayTransaction(
        Tenant $tenant,
        TenantCustomer $customer,
        TenantCustomerPayment $payment,
        string $method,
        string $purpose,
        ?Request $request,
        ?string $payerAccount = null,
        ?array $gatewayPayload = null,
    ): void {
        if (! in_array(strtolower($method), ['bkash', 'nagad', 'rocket', 'sslcommerz', 'shurjopay', 'upay', 'aamarpay', 'stripe', 'online', 'pos'], true)) {
            return;
        }

        if (! class_exists(TenantGatewayTransaction::class) || ! Schema::hasTable('tenant_gateway_transactions')) {
            return;
        }

        try {
            $gwSlug = strtolower(str_replace(['_merchant', '_pgw'], '', $method));
            if ($gwSlug === 'online' || $gwSlug === 'pos') {
                $gwSlug = 'sslcommerz';
            }

            $sanitizedPayload = $this->sanitizeGatewayPayload($gatewayPayload);
            $resolvedPayerAccount = $this->resolvePayerAccount($payerAccount, $sanitizedPayload);

            $data = [
                'gateway_trx_id' => $payment->transaction_id ?: null,
                'gateway' => $gwSlug,
                'purpose' => $purpose,
                'customer_id' => $customer->id,
                'reseller_id' => $customer->reseller_id,
                'user_id' => $payment->collected_by ?: null,
                'reference_id' => $payment->invoice_no,
                'amount' => $payment->amount,
                'fee_amount' => 0.00,
                'net_amount' => $payment->amount,
                'currency' => $tenant->currency_code ?? 'BDT',
                'payer_account' => $resolvedPayerAccount,
                'payer_name' => $customer->name,
                'status' => 'SUCCESS',
                'status_message' => __('Cleared via Customer Payment Engine'),
                'ip_address' => $request?->ip(),
                'initiated_at' => Carbon::now(),
                'completed_at' => Carbon::now(),
            ];

            if ($sanitizedPayload !== null) {
                $data['gateway_payload'] = $sanitizedPayload;
            }

            TenantGatewayTransaction::updateOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'transaction_id' => 'PGW-CUST-'.$payment->id,
                ],
                $data
            );
        } catch (\Throwable $e) {
            Log::warning('Gateway transaction log skipped: '.$e->getMessage());
        }
    }

    private function resolvePayerAccount(?string $payerAccount, ?array $payload): ?string
    {
        $direct = trim((string) ($payerAccount ?? ''));
        if ($direct !== '') {
            return $direct;
        }

        if (! is_array($payload)) {
            return null;
        }

        foreach (['customerMsisdn', 'customer_msisdn', 'payerAccount', 'payer_account', 'payerReference', 'payer_reference', 'card_no', 'sender_number', 'sender'] as $key) {
            $value = trim((string) ($payload[$key] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function sanitizeGatewayPayload(?array $payload): ?array
    {
        if (! is_array($payload) || empty($payload)) {
            return null;
        }

        $sensitiveKeys = ['id_token', 'refresh_token', 'password', 'app_secret', 'app_key', 'secret', 'token', 'authorization', 'store_passwd'];
        $clean = [];
        foreach ($payload as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), $sensitiveKeys, true)) {
                continue;
            }
            $clean[$key] = is_array($value) ? $this->sanitizeGatewayPayload($value) : $value;
        }

        return empty($clean) ? null : $clean;
    }

    /**
     * @return array{0: bool, 1: bool} [mikrotikSynced, radiusSynced]
     */
    private function syncCustomerNetwork(int $tenantId, TenantCustomer $customer, int $paymentId): array
    {
        $mikrotikSynced = false;
        $radiusSynced = false;

        try {
            if (class_exists(RadiusService::class)) {
                $res = (new RadiusService())->syncCustomerSubscriber($customer);
                $radiusSynced = ! empty($res['success']);
            }
        } catch (\Throwable $e) {
            Log::warning('Customer payment RADIUS provisioning requires retry.', [
                'tenant_id' => $tenantId,
                'customer_id' => $customer->id,
                'payment_id' => $paymentId,
                'error' => $e->getMessage(),
            ]);
        }

        try {
            if (class_exists(MikrotikApiService::class)) {
                $api = new MikrotikApiService();
                $res = $api->syncCustomerToMikrotik($customer);
                $mikrotikSynced = ! empty($res['success']);
                if ($customer->router_id && method_exists($api, 'kickCustomerSession')) {
                    $api->kickCustomerSession($customer);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Customer payment MikroTik provisioning requires retry.', [
                'tenant_id' => $tenantId,
                'customer_id' => $customer->id,
                'payment_id' => $paymentId,
                'error' => $e->getMessage(),
            ]);
        }

        if (! $mikrotikSynced || ! $radiusSynced) {
            SyncCustomerNetworkJob::dispatch(
                tenantId: $tenantId,
                customerId: (int) $customer->id,
                paymentId: $paymentId > 0 ? $paymentId : null,
                reason: 'payment_network_sync',
            )->afterCommit();
        }

        return [$mikrotikSynced, $radiusSynced];
    }

    private function dispatchPaymentSms(Tenant $tenant, TenantCustomer $customer, TenantCustomerPayment $payment, float $amount): void
    {
        if (empty($customer->phone)) {
            return;
        }

        SendPaymentSmsJob::dispatch((int) $payment->id)->afterCommit();
    }

    /**
     * Atomically settle a verified online gateway payment (portal or public QR checkout),
     * including reseller commission credit, policy-based expiry extension, MikroTik/RADIUS sync,
     * gateway transaction logging, and payment confirmation SMS.
     *
     * @return array{already_processed: bool, invoice: TenantCustomerInvoice, customer: TenantCustomer, payment: ?TenantCustomerPayment, reactivated: bool, mikrotik_synced: bool, radius_synced: bool}
     */
    public function settleOnlinePayment(
        Tenant $tenant,
        int $invoiceId,
        float $requestedAmount,
        string $gateway,
        string $trxId,
        ?string $requestKey = null,
        ?Request $request = null,
        ?callable $afterInvoiceLocked = null,
        ?string $payerAccount = null,
        ?array $gatewayPayload = null,
    ): array {
        $method = $this->normalizeMethod($gateway);
        $paidAt = Carbon::now();
        $currency = $tenant->currency_symbol ?: '৳';

        $result = DB::transaction(function () use (
            $tenant, $invoiceId, $requestedAmount, $method, $trxId, $requestKey, $request, $afterInvoiceLocked, $paidAt, $currency, $payerAccount, $gatewayPayload
        ): array {
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();

            $invoice = TenantCustomerInvoice::where('tenant_id', $tenant->id)
                ->whereKey($invoiceId)
                ->lockForUpdate()
                ->firstOrFail();

            $customer = TenantCustomer::where('tenant_id', $tenant->id)
                ->whereKey($invoice->customer_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($afterInvoiceLocked !== null) {
                $shouldSkip = $afterInvoiceLocked($invoice, $customer);
                if ($shouldSkip === true) {
                    $existingPayment = TenantCustomerPayment::where('tenant_id', $tenant->id)
                        ->where('invoice_id', $invoice->id)
                        ->where('status', 'completed')
                        ->latest('id')
                        ->first();

                    return [
                        'already_processed' => true,
                        'invoice' => $invoice,
                        'customer' => $customer,
                        'payment' => $existingPayment,
                        'reactivated' => false,
                    ];
                }
            }

            if ($requestKey !== null && $requestKey !== '' && Schema::hasColumn('tenant_customer_payments', 'request_key')) {
                $existing = TenantCustomerPayment::where('tenant_id', $tenant->id)
                    ->where('request_key', $requestKey)
                    ->first();
                if ($existing) {
                    return [
                        'already_processed' => true,
                        'invoice' => $invoice,
                        'customer' => $customer,
                        'payment' => $existing,
                        'reactivated' => false,
                    ];
                }
            }

            if (in_array($invoice->status, ['paid', 'cancelled', 'non_payable'], true) || (float) $invoice->due_amount <= 0) {
                $existingPayment = TenantCustomerPayment::where('tenant_id', $tenant->id)
                    ->where('invoice_id', $invoice->id)
                    ->where('status', 'completed')
                    ->latest('id')
                    ->first();

                return [
                    'already_processed' => true,
                    'invoice' => $invoice,
                    'customer' => $customer,
                    'payment' => $existingPayment,
                    'reactivated' => false,
                ];
            }

            if (abs(round($requestedAmount, 2) - round((float) $invoice->due_amount, 2)) > 0.01) {
                throw new \RuntimeException(__('Payment amount mismatch detected.'));
            }
            $payAmount = round($requestedAmount, 2);
            if ($payAmount <= 0) {
                return [
                    'already_processed' => true,
                    'invoice' => $invoice,
                    'customer' => $customer,
                    'payment' => null,
                    'reactivated' => false,
                ];
            }

            $commissionSplit = self::computeCommissionSplit($tenant, $customer, $payAmount);

            $newPaid = round((float) ($invoice->paid_amount ?? 0) + $payAmount, 2);
            $newDue = max(0.0, round((float) $invoice->due_amount - $payAmount, 2));

            $invoice->paid_amount = $newPaid;
            $invoice->due_amount = $newDue;
            $invoice->payment_method = $method;
            $invoice->status = $newDue <= 0 ? 'paid' : 'partially_paid';
            $invoice->paid_at = $newDue <= 0 ? $paidAt : $invoice->paid_at;
            if (Schema::hasColumn('tenant_customer_invoices', 'reseller_commission')) {
                $invoice->reseller_commission = round((float) ($invoice->reseller_commission ?? 0) + $commissionSplit['reseller_commission'], 2);
                $invoice->isp_net_amount = round((float) ($invoice->isp_net_amount ?? 0) + $commissionSplit['isp_net_amount'], 2);
            }
            $invoice->save();

            $oldDue = (float) ($customer->due_amount ?? 0);
            $oldExpiry = $customer->expiry_date ? Carbon::parse($customer->expiry_date) : null;
            $invoicePayable = (float) ($invoice->total_payable ?? $invoice->total_amount ?? 0);
            $monthlyBill = ($newDue <= 0 && $invoicePayable > 0)
                ? $invoicePayable
                : (float) ($customer->monthly_bill ?? 0);

            $policyResult = $this->policy->calculate(
                oldDue: $oldDue,
                oldExpiry: $oldExpiry,
                monthlyBill: $monthlyBill,
                mode: 'due',
                amountPaid: $payAmount,
                discount: 0.0,
                months: 1,
                extendValidity: true,
                reactivateRequested: true,
                now: $paidAt,
                useOriginalExpiry: true,
            );

            $customer->due_amount = $policyResult['new_due'];
            $resolvedExpiry = $this->ensureExpiryCoversPaidInvoicePeriod($policyResult['new_expiry'], $invoice);
            if ($resolvedExpiry) {
                $customer->expiry_date = $resolvedExpiry;
            }

            $reactivated = false;
            if (($policyResult['can_reactivate'] || ($customer->due_amount <= 0 && $resolvedExpiry && $resolvedExpiry->greaterThan($paidAt))) && in_array($customer->status, ['due', 'expired', 'suspended'], true)) {
                $customer->status = 'active';
                $customer->online_status = 'offline';
                $reactivated = true;
            }
            $customer->save();

            $receiptNo = TenantCustomerPayment::generateInvoiceNo($tenant->id);
            $billingMonth = $this->normalizeBillingMonth($invoice->billing_month, $paidAt);

            $paymentData = [
                'tenant_id' => $tenant->id,
                'reseller_id' => $customer->reseller_id,
                'customer_id' => $customer->id,
                'invoice_id' => $invoice->id,
                'invoice_no' => $receiptNo,
                'billing_month' => $billingMonth,
                'amount' => $payAmount,
                'discount' => 0.00,
                'payment_method' => $method,
                'transaction_id' => $trxId,
                'collected_by' => null,
                'status' => 'completed',
                'notes' => __('Online payment for Invoice #:invoice via :gateway.', [
                    'invoice' => $invoice->invoice_no,
                    'gateway' => strtoupper($method),
                ]),
                'paid_at' => $paidAt,
            ];
            if (Schema::hasColumn('tenant_customer_payments', 'reseller_commission')) {
                $paymentData['commission_rate'] = $commissionSplit['commission_rate'];
                $paymentData['reseller_commission'] = $commissionSplit['reseller_commission'];
                $paymentData['isp_net_amount'] = $commissionSplit['isp_net_amount'];
            }
            if ($requestKey !== null && $requestKey !== '' && Schema::hasColumn('tenant_customer_payments', 'request_key')) {
                $paymentData['request_key'] = $requestKey;
            }

            $payment = TenantCustomerPayment::create($paymentData);

            $this->recordAllocation($tenant->id, $payment->id, $invoice->id, $payAmount, 0.0);
            $this->syncCustomerCollectibleDue($customer);

            if (! empty($customer->reseller_id)) {
                $reseller = TenantReseller::where('tenant_id', $tenant->id)
                    ->lockForUpdate()
                    ->find($customer->reseller_id);

                if ($reseller) {
                    $freshTenant = Tenant::find($tenant->id) ?? $tenant;
                    $vatPolicy = $reseller->vatPolicyFor($freshTenant, $customer);
                    $breakdown = $reseller->calculateCommissionBreakdown($payAmount, $vatPolicy['excluded'], $vatPolicy['vat_rate']);
                    $vatSuffix = $breakdown['vat_excluded']
                        ? " ({$breakdown['vat_rate']}% VAT excluded: {$currency}" . number_format($breakdown['vat_amount'], 2) . ", Commissionable: {$currency}" . number_format($breakdown['commissionable_amount'], 2) . ')'
                        : '';

                    $this->creditResellerCommission(
                        tenant: $tenant,
                        reseller: $reseller,
                        customer: $customer,
                        payment: $payment,
                        breakdown: $breakdown,
                        amount: $payAmount,
                        method: $method,
                        receiptNo: $receiptNo,
                        vatSuffix: $vatSuffix,
                        descriptionPrefix: "Online payment commission for '{$customer->username}' ({$customer->name}) on Invoice #{$invoice->invoice_no}.",
                        actorId: null,
                    );
                }
            }

            $this->recordGatewayTransaction($tenant, $customer, $payment, $method, 'CUSTOMER_ONLINE_BILL', $request, $payerAccount, $gatewayPayload);

            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => TenantCustomer::class,
                'actor_id' => $customer->id,
                'actor_name' => ($customer->name ?: $customer->customer_id) . ' (Online)',
                'event_type' => 'ONLINE_PAYMENT_COLLECTED',
                'description' => __("Online payment of :currency:amount for invoice ':invoice' from :customer via :gateway.", [
                    'currency' => $currency,
                    'amount' => $payAmount,
                    'invoice' => $invoice->invoice_no,
                    'customer' => $customer->name,
                    'gateway' => strtoupper($method),
                ]),
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'metadata' => [
                    'invoice_id' => $invoice->id,
                    'invoice_no' => $invoice->invoice_no,
                    'amount' => $payAmount,
                    'payment_method' => $method,
                    'transaction_id' => $trxId,
                    'receipt_no' => $receiptNo,
                ],
            ]);

            return [
                'already_processed' => false,
                'invoice' => $invoice,
                'customer' => $customer,
                'payment' => $payment,
                'reactivated' => $reactivated,
            ];
        });

        $mikrotikSynced = false;
        $radiusSynced = false;

        if (! $result['already_processed'] && $result['payment']) {
            if ($result['reactivated']) {
                [$mikrotikSynced, $radiusSynced] = $this->syncCustomerNetwork($tenant->id, $result['customer'], $result['payment']->id);
            }

            $this->dispatchPaymentSms($tenant, $result['customer'], $result['payment'], (float) $result['payment']->amount);
        }

        return [
            ...$result,
            'mikrotik_synced' => $mikrotikSynced,
            'radius_synced' => $radiusSynced,
        ];
    }

    /**
     * Guarantee a fully paid invoice never leaves the customer's expiry date
     * earlier than the invoice's billed service_period_end.
     */
    private function ensureExpiryCoversPaidInvoicePeriod(?Carbon $calculatedExpiry, TenantCustomerInvoice $invoice): ?Carbon
    {
        if ((float) ($invoice->due_amount ?? 0) > 0 || empty($invoice->service_period_end)) {
            return $calculatedExpiry;
        }

        $periodEnd = Carbon::parse($invoice->service_period_end)->endOfDay();
        if (! $calculatedExpiry || $periodEnd->greaterThan($calculatedExpiry)) {
            return $periodEnd;
        }

        return $calculatedExpiry;
    }
}
