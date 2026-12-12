<?php

namespace App\Services\Billing;

use App\Models\Tenant;
use App\Models\TenantReseller;
use App\Models\TenantResellerInvoice;
use App\Models\TenantResellerWalletTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WholesaleBillingAutomationService
{
    /**
     * Generate Monthly Wholesale Bills for a single Tenant
     */
    public function generateMonthlyBillsForTenant(
        Tenant $tenant,
        string $billingMonth,
        bool $autoDeductWallet = true,
        ?int $resellerId = null,
        ?int $userId = null,
        ?string $customDueDate = null
    ): array {
        $monthDate = Carbon::createFromFormat('Y-m', $billingMonth)->startOfMonth();
        $dueDate = $customDueDate ?: $monthDate->copy()->addDays(10)->toDateString();

        $resellerQuery = TenantReseller::where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->with(['bandwidthAllocation']);

        if (!empty($resellerId)) {
            $resellerQuery->where('id', $resellerId);
        }

        $resellers = $resellerQuery->get();
        if ($resellers->isEmpty()) {
            return [
                'success' => false,
                'message' => 'No active resellers found for billing.',
                'generated_count' => 0,
                'total_billed' => 0.0,
                'total_paid' => 0.0,
                'skipped_count' => 0,
            ];
        }

        $generatedCount = 0;
        $skippedCount = 0;
        $totalBilled = 0.0;
        $totalPaid = 0.0;

        DB::beginTransaction();
        try {
            DB::table('tenants')->where('id', $tenant->id)->lockForUpdate()->first();
            foreach ($resellers as $reseller) {
                $reseller = TenantReseller::where('tenant_id', $tenant->id)->lockForUpdate()->findOrFail($reseller->id);
                $reseller->load('bandwidthAllocation');
                // Check if wholesale bandwidth invoice already generated for this month
                $alreadyBilled = TenantResellerInvoice::where('tenant_id', $tenant->id)
                    ->where('reseller_id', $reseller->id)
                    ->where('type', 'BANDWIDTH_WHOLESALE')
                    ->whereDate('billing_month', $monthDate->toDateString())
                    ->exists();

                if ($alreadyBilled) {
                    $skippedCount++;
                    continue;
                }

                $bw = $reseller->bandwidthAllocation;
                $items = [];
                $subtotal = 0.0;

                // Snapshot the assigned capacity and contracted rates on the invoice.
                if ($bw && $bw->status === 'ACTIVE') {
                    foreach ([
                        'global' => ['mbps' => 'global_bandwidth_mbps', 'rate' => 'global_rate_per_mbps', 'label' => 'Global Internet'],
                        'cdn' => ['mbps' => 'cdn_bandwidth_mbps', 'rate' => 'cdn_rate_per_mbps', 'label' => 'CDN Cache'],
                        'bdix' => ['mbps' => 'bdix_bandwidth_mbps', 'rate' => 'bdix_rate_per_mbps', 'label' => 'BDIX'],
                        'ggc' => ['mbps' => 'ggc_bandwidth_mbps', 'rate' => 'ggc_rate_per_mbps', 'label' => 'GGC'],
                        'fna' => ['mbps' => 'fna_bandwidth_mbps', 'rate' => 'fna_rate_per_mbps', 'label' => 'FNA'],
                        'other' => ['mbps' => 'other_bandwidth_mbps', 'rate' => 'others_rate_per_mbps', 'label' => 'Other'],
                    ] as $stream) {
                        $mbps = (float) $bw->{$stream['mbps']};
                        $rate = (float) $bw->{$stream['rate']};
                        if ($mbps <= 0) {
                            continue;
                        }
                        $lineTotal = round($mbps * $rate, 2);
                        $items[] = [
                            'description' => $stream['label'] . ' bandwidth',
                            'qty' => $mbps,
                            'unit' => 'Mbps',
                            'unit_price' => $rate,
                            'total' => $lineTotal,
                            'plan_name' => $bw->bandwidthPlan?->name,
                            'router_name' => $bw->router?->name,
                            'vlan_id' => $bw->vlan_id,
                            'total_bandwidth_mbps' => (float) $bw->total_bandwidth_mbps,
                        ];
                        $subtotal += $lineTotal;
                    }
                }

                // Skip resellers without billable bandwidth.
                if (empty($items) || $subtotal <= 0) {
                    $skippedCount++;
                    continue;
                }

                $totalAmount = $subtotal;
                $invoiceNo = TenantResellerInvoice::generateInvoiceNo($tenant->id);

                // Check wallet auto debit
                $canDeduct = false;
                if ($autoDeductWallet && ((float)$reseller->wallet_balance + (float)$reseller->credit_limit) >= $totalAmount) {
                    $canDeduct = true;
                    $balBefore = (float) $reseller->wallet_balance;
                    $reseller->decrement('wallet_balance', $totalAmount);
                    $balAfter = (float) $reseller->wallet_balance;

                    TenantResellerWalletTransaction::create([
                        'tenant_id' => $tenant->id,
                        'reseller_id' => $reseller->id,
                        'trx_id' => TenantResellerWalletTransaction::generateTrxId($tenant->id),
                        'type' => 'DEBIT',
                        'amount' => $totalAmount,
                        'balance_before' => $balBefore,
                        'balance_after' => $balAfter,
                        'payment_method' => 'WALLET_DEDUCT',
                        'reference_no' => $invoiceNo,
                        'description' => "Automated monthly wholesale billing for " . $monthDate->format('F Y'),
                        'created_by' => $userId,
                    ]);
                    $totalPaid += $totalAmount;
                }

                TenantResellerInvoice::create([
                    'tenant_id' => $tenant->id,
                    'reseller_id' => $reseller->id,
                    'invoice_no' => $invoiceNo,
                    'billing_month' => $monthDate->toDateString(),
                    'billing_cycle_key' => "bandwidth:{$tenant->id}:{$reseller->id}:{$monthDate->format('Y-m')}",
                    'type' => 'BANDWIDTH_WHOLESALE',
                    'subtotal' => $subtotal,
                    'discount' => 0.00,
                    'vat_tax' => 0.00,
                    'amount' => $totalAmount,
                    'paid_amount' => $canDeduct ? $totalAmount : 0.00,
                    'due_amount' => $canDeduct ? 0.00 : $totalAmount,
                    'payment_status' => $canDeduct ? 'PAID' : 'UNPAID',
                    'payment_method' => $canDeduct ? 'WALLET_DEDUCT' : null,
                    'paid_at' => $canDeduct ? now() : null,
                    'period_start' => $monthDate->toDateString(),
                    'period_end' => $monthDate->copy()->endOfMonth()->toDateString(),
                    'due_date' => $dueDate,
                    'notes' => "Monthly wholesale bandwidth for " . $monthDate->format('F Y'),
                    'item_details' => $items,
                    'created_by' => $userId,
                ]);

                $generatedCount++;
                $totalBilled += $totalAmount;
            }

            DB::commit();

            $currency = $tenant->currency_symbol ?? '৳';
            $msg = "Generated {$generatedCount} wholesale invoices for {$monthDate->format('F Y')} (Total: {$currency}" . number_format($totalBilled, 2) . ", Auto-Deducted: {$currency}" . number_format($totalPaid, 2) . ").";

            return [
                'success' => true,
                'message' => $msg,
                'generated_count' => $generatedCount,
                'total_billed' => $totalBilled,
                'total_paid' => $totalPaid,
                'skipped_count' => $skippedCount,
            ];

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Wholesale billing generation failed.', [
                'tenant_id' => $tenant->id,
                'error_type' => $e::class,
            ]);

            return [
                'success' => false,
                'message' => __('Billing generation failed.'),
                'generated_count' => 0,
                'total_billed' => 0.0,
                'total_paid' => 0.0,
                'skipped_count' => $skippedCount,
            ];
        }
    }

    /**
     * Process Wholesale Billing for all active Tenants (Master Cron Automation)
     */
    public function generateMonthlyBillsForAllTenants(?string $billingMonth = null, bool $autoDeductWallet = true): array
    {
        $month = $billingMonth ?: now()->format('Y-m');
        $tenants = Tenant::all();

        $totalGenerated = 0;
        $totalBilled = 0.0;
        $totalPaid = 0.0;
        $totalSkipped = 0;
        $tenantReports = [];

        foreach ($tenants as $tenant) {
            $report = $this->generateMonthlyBillsForTenant($tenant, $month, $autoDeductWallet);
            $totalGenerated += $report['generated_count'];
            $totalBilled += $report['total_billed'];
            $totalPaid += $report['total_paid'];
            $totalSkipped += $report['skipped_count'];
            $tenantReports[$tenant->id] = $report;
        }

        return [
            'month' => $month,
            'tenants_count' => $tenants->count(),
            'total_generated' => $totalGenerated,
            'total_billed' => $totalBilled,
            'total_paid' => $totalPaid,
            'total_skipped' => $totalSkipped,
            'details' => $tenantReports,
        ];
    }
}

