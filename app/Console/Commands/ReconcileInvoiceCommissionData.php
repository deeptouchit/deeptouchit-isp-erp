<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantReseller;
use App\Services\Billing\CustomerPaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReconcileInvoiceCommissionData extends Command
{
    protected $signature = 'billing:reconcile-commissions
                            {--apply : Apply updates to the database (omit for dry-run preview)}';

    protected $description = 'Reconcile paid_amount, reseller_commission, and isp_net_amount on legacy invoices so Bill/Paid = Commission + ISP Net';

    public function handle(): int
    {
        if (! Schema::hasColumn('tenant_customer_invoices', 'reseller_commission')) {
            $this->error('reseller_commission column does not exist. Run migrations first.');

            return self::FAILURE;
        }

        $apply = (bool) $this->option('apply');
        $this->info($apply ? 'Running in APPLY mode...' : 'Running in DRY-RUN mode...');

        $tenants = Tenant::all()->keyBy('id');
        $resellers = TenantReseller::all()->keyBy('id');

        $fixedPaidZero = 0;
        $fixedPaidFromPayments = 0;
        $fixedCommissionSplit = 0;

        // 1. Fix invoices marked status='paid' with due_amount <= 0, paid_amount <= 0, total_payable > 0
        TenantCustomerInvoice::query()
            ->where('status', 'paid')
            ->where('due_amount', '<=', 0)
            ->where('paid_amount', '<=', 0)
            ->where('total_payable', '>', 0)
            ->orderBy('id')
            ->chunkById(200, function ($invoices) use ($apply, $tenants, $resellers, &$fixedPaidZero) {
                $customerIds = $invoices->pluck('customer_id')->filter()->unique()->all();
                $customers = TenantCustomer::whereIn('id', $customerIds)->get()->keyBy('id');

                foreach ($invoices as $inv) {
                    $paidSum = (float) DB::table('tenant_customer_payments')
                        ->where('invoice_id', $inv->id)
                        ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED'])
                        ->sum('amount');

                    $resolvedPaid = $paidSum > 0 ? round($paidSum, 2) : round((float) $inv->total_payable, 2);
                    $split = $this->computeSplit(
                        $tenants->get($inv->tenant_id),
                        $resellers->get($inv->reseller_id),
                        $customers->get($inv->customer_id),
                        $resolvedPaid
                    );

                    $fixedPaidZero++;
                    if ($apply) {
                        DB::table('tenant_customer_invoices')
                            ->where('id', $inv->id)
                            ->update([
                                'paid_amount' => $resolvedPaid,
                                'total_payable' => max((float) $inv->total_payable, $resolvedPaid),
                                'reseller_commission' => $split['reseller_commission'],
                                'isp_net_amount' => $split['isp_net_amount'],
                            ]);
                    }
                }
            });

        // 2. Fix invoices where paid_amount < linked payments sum (e.g. 375 vs 525) or (comm + net) != paid_amount
        TenantCustomerInvoice::query()
            ->where('paid_amount', '>', 0)
            ->orderBy('id')
            ->chunkById(200, function ($invoices) use ($apply, $tenants, $resellers, &$fixedPaidFromPayments, &$fixedCommissionSplit) {
                $invoiceIds = $invoices->pluck('id')->all();
                $paymentSums = DB::table('tenant_customer_payments')
                    ->selectRaw('invoice_id, COALESCE(SUM(amount), 0) as sum_amount, COALESCE(SUM(reseller_commission), 0) as sum_comm, COALESCE(SUM(isp_net_amount), 0) as sum_net, COUNT(*) as cnt')
                    ->whereIn('invoice_id', $invoiceIds)
                    ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED'])
                    ->groupBy('invoice_id')
                    ->get()
                    ->keyBy('invoice_id');

                $customerIds = $invoices->pluck('customer_id')->filter()->unique()->all();
                $customers = TenantCustomer::whereIn('id', $customerIds)->get()->keyBy('id');

                foreach ($invoices as $inv) {
                    $paidAmount = round((float) $inv->paid_amount, 2);
                    $totalPayable = round((float) $inv->total_payable, 2);
                    $agg = $paymentSums->get($inv->id);
                    $paySum = $agg ? round((float) $agg->sum_amount, 2) : 0.0;

                    $needsPaidSync = $paySum > 0 && ($paidAmount + 0.01) < $paySum && (float) ($inv->reseller_id ?? 0) > 0;
                    $targetPaid = $needsPaidSync ? $paySum : $paidAmount;
                    $targetPayable = $needsPaidSync ? max($totalPayable, $targetPaid) : $totalPayable;

                    $comm = round((float) ($inv->reseller_commission ?? 0), 2);
                    $net = round((float) ($inv->isp_net_amount ?? 0), 2);
                    $needsSplitFix = $needsPaidSync || abs(($comm + $net) - $targetPaid) > 0.05;

                    if (! $needsPaidSync && ! $needsSplitFix) {
                        continue;
                    }

                    // Legacy/system payment rows may contain zero commission/net even
                    // though the customer belongs to a reseller. In that case the
                    // ledger aggregate is not authoritative; recalculate from the
                    // current reseller/VAT policy instead of persisting the zeros.
                    $paymentSplitIsUsable = $agg
                        && (int) $agg->cnt > 0
                        && abs($paySum - $targetPaid) <= 0.05
                        && abs(((float) $agg->sum_comm + (float) $agg->sum_net) - $targetPaid) <= 0.05;

                    if ($paymentSplitIsUsable) {
                        $newComm = round((float) $agg->sum_comm, 2);
                        $newNet = round((float) $agg->sum_net, 2);
                    } else {
                        $split = $this->computeSplit(
                            $tenants->get($inv->tenant_id),
                            $resellers->get($inv->reseller_id),
                            $customers->get($inv->customer_id),
                            $targetPaid
                        );
                        $newComm = $split['reseller_commission'];
                        $newNet = $split['isp_net_amount'];
                    }

                    if ($needsPaidSync) {
                        $fixedPaidFromPayments++;
                    } else {
                        $fixedCommissionSplit++;
                    }

                    if ($apply) {
                        if (! $paymentSplitIsUsable && $agg && (int) $agg->cnt > 0) {
                            DB::table('tenant_customer_payments')
                                ->where('invoice_id', $inv->id)
                                ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED'])
                                ->orderBy('id')
                                ->get(['id', 'amount'])
                                ->each(function ($payment) use ($tenants, $resellers, $customers, $inv) {
                                    $split = $this->computeSplit(
                                        $tenants->get($inv->tenant_id),
                                        $resellers->get($inv->reseller_id),
                                        $customers->get($inv->customer_id),
                                        (float) $payment->amount
                                    );

                                    DB::table('tenant_customer_payments')
                                        ->where('id', $payment->id)
                                        ->update([
                                            'commission_rate' => $resellers->get($inv->reseller_id)?->commission_rate ?? 0,
                                            'reseller_commission' => $split['reseller_commission'],
                                            'isp_net_amount' => $split['isp_net_amount'],
                                        ]);
                                });
                        }

                        DB::table('tenant_customer_invoices')
                            ->where('id', $inv->id)
                            ->update([
                                'total_payable' => $targetPayable,
                                'paid_amount' => $targetPaid,
                                'reseller_commission' => $newComm,
                                'isp_net_amount' => $newNet,
                            ]);
                    }
                }
            });

        $this->table(
            ['Category', 'Count'],
            [
                ['Paid status with 0 paid_amount fixed', $fixedPaidZero],
                ['Invoice paid_amount synced from linked payments (e.g. 375 -> 525)', $fixedPaidFromPayments],
                ['Invoice commission+net split reconciled to paid_amount', $fixedCommissionSplit],
            ]
        );

        return self::SUCCESS;
    }

    /**
     * @return array{reseller_commission: float, isp_net_amount: float}
     */
    protected function computeSplit(?Tenant $tenant, ?TenantReseller $reseller, ?TenantCustomer $customer, float $amount): array
    {
        $amount = round(max(0.0, $amount), 2);
        if (! $reseller || $amount <= 0) {
            return [
                'reseller_commission' => 0.0,
                'isp_net_amount' => $amount,
            ];
        }

        if ($tenant && $customer) {
            $split = CustomerPaymentService::computeCommissionSplit($tenant, $customer, $amount);

            return [
                'reseller_commission' => $split['reseller_commission'],
                'isp_net_amount' => $split['isp_net_amount'],
            ];
        }

        $vatPolicy = $reseller->vatPolicyFor($tenant, $customer);
        $breakdown = $reseller->calculateCommissionBreakdown($amount, $vatPolicy['excluded'], $vatPolicy['vat_rate']);

        return [
            'reseller_commission' => (float) ($breakdown['commission_amount'] ?? 0.0),
            'isp_net_amount' => (float) ($breakdown['reseller_cost'] ?? $amount),
        ];
    }
}
