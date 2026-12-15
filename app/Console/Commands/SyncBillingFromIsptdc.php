<?php

namespace App\Console\Commands;

use App\Models\TenantCustomerPayment;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncBillingFromIsptdc extends Command
{
    protected $signature = 'billing:sync-isptdc
                            {--tenant= : Target tenant ID (auto-selected if only one tenant exists)}
                            {--file=database/seeders/data/isptdc_billing_export.json.gz : Path to exported JSON/GZ file}
                            {--dry-run : Preview counts without modifying the database}';

    protected $description = 'Safely import audited bills (invoices) and payments from isptdc export into tenant_customer_invoices and tenant_customer_payments';

    public function handle(): int
    {
        $filePath = $this->option('file');
        if (!str_starts_with($filePath, '/') && !preg_match('/^[A-Za-z]:[\\\\\\/]/', $filePath)) {
            $filePath = base_path($filePath);
        }

        if (!is_file($filePath)) {
            $this->error("Export file not found: {$filePath}");
            return self::FAILURE;
        }

        $raw = file_get_contents($filePath);
        if (str_ends_with($filePath, '.gz')) {
            $raw = gzdecode($raw);
        }

        $payload = json_decode((string) $raw, true);
        if (!is_array($payload) || empty($payload['bills'])) {
            $this->error('Invalid or empty billing export file.');
            return self::FAILURE;
        }

        $tenantId = $this->resolveTenantId();
        if ($tenantId === null) {
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $this->info("Target Tenant ID: {$tenantId}");
        $this->info('Mode: ' . ($dryRun ? 'DRY-RUN (no DB changes)' : 'LIVE EXECUTION'));

        // Preload customers
        $custByUsername = [];
        $custByCode = [];
        foreach (DB::table('tenant_customers')->where('tenant_id', $tenantId)->select('id', 'username', 'customer_id', 'package_id', 'package_name')->get() as $c) {
            $info = [
                'id' => (int) $c->id,
                'package_id' => $c->package_id ? (int) $c->package_id : null,
                'package_name' => $c->package_name,
            ];
            if (!empty($c->username)) {
                $custByUsername[mb_strtolower(trim((string) $c->username))] = $info;
            }
            if (!empty($c->customer_id)) {
                $custByCode[trim((string) $c->customer_id)] = $info;
            }
        }

        // Valid resellers
        $validResellers = DB::table('tenant_resellers')->where('tenant_id', $tenantId)->pluck('id')->map(fn ($id) => (int) $id)->all();

        // Collector mapping by reseller
        $validUserIds = DB::table('users')->where('tenant_id', $tenantId)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $ispCollector = in_array(41, $validUserIds, true) ? 41 : (in_array(2, $validUserIds, true) ? 2 : null);
        $resellerCollectors = [
            1 => in_array(52, $validUserIds, true) ? 52 : $ispCollector,
            2 => in_array(49, $validUserIds, true) ? 49 : $ispCollector,
        ];

        $methodMap = [
            1 => 'cash',
            2 => 'bkash',
            3 => 'nagad',
            4 => 'rocket',
            5 => 'bank_transfer',
            6 => 'card',
            7 => 'other',
            8 => 'upay',
            9 => 'surecash',
            10 => 'mcash',
        ];

        // Existing invoice_no and customer_id|billing_month maps for idempotency + update
        $existingInvoices = DB::table('tenant_customer_invoices')
            ->where('tenant_id', $tenantId)
            ->select('id', 'customer_id', 'invoice_no', 'billing_month', 'total_payable', 'paid_amount', 'due_amount', 'status')
            ->get();

        $existingByInvNo = $existingInvoices->keyBy('invoice_no');
        $existingByCustMonth = [];
        foreach ($existingInvoices as $ex) {
            if (!empty($ex->billing_month)) {
                $existingByCustMonth[$ex->customer_id . '|' . $ex->billing_month] = $ex;
            }
        }

        $existingPayKeys = DB::table('tenant_customer_payments')
            ->where('tenant_id', $tenantId)
            ->whereNotNull('request_key')
            ->pluck('id', 'request_key')
            ->all();

        $stats = [
            'invoices_inserted' => 0,
            'invoices_updated' => 0,
            'invoices_skipped_existing' => 0,
            'invoices_skipped_no_customer' => 0,
            'payments_inserted' => 0,
            'payments_skipped_existing' => 0,
            'payments_skipped_no_customer' => 0,
        ];

        $billIdToInvoice = [];
        $invoiceBatch = [];
        $seenCycles = [];
        foreach (DB::table('tenant_customer_invoices')->where('tenant_id', $tenantId)->select('customer_id', 'cycle_key')->get() as $ex) {
            $seenCycles[$ex->customer_id . '|' . $ex->cycle_key] = true;
        }

        // Preload latest payment timestamp per source bill_id
        $billLatestPaymentAt = [];
        foreach ($payload['payments'] ?? [] as $payRow) {
            $sBillId = isset($payRow['bill_id']) ? (int) $payRow['bill_id'] : 0;
            if ($sBillId <= 0) {
                continue;
            }
            $payTs = $this->resolvePaymentPaidAt($payRow['payment_date'] ?? null, $payRow['created_at'] ?? null);
            if (!isset($billLatestPaymentAt[$sBillId]) || $payTs > $billLatestPaymentAt[$sBillId]) {
                $billLatestPaymentAt[$sBillId] = $payTs;
            }
        }

        foreach ($payload['bills'] as $b) {
            $uname = mb_strtolower(trim((string) ($b['pppoe_name'] ?? '')));
            $ccode = trim((string) ($b['customer_code'] ?? ''));
            $cust = ($uname !== '' && isset($custByUsername[$uname])) ? $custByUsername[$uname] : (($ccode !== '' && isset($custByCode[$ccode])) ? $custByCode[$ccode] : null);

            if ($cust === null) {
                $stats['invoices_skipped_no_customer']++;
                continue;
            }

            $invNo = trim((string) $b['invoice_no']);
            $billingMonth = $this->resolveBillingMonth($b['billing_month'] ?? null, $b['billing_date'] ?? null);
            $amount = (float) ($b['amount'] ?? 0);
            $discount = (float) ($b['discount'] ?? 0);
            $totalPayable = (float) ($b['total_payable'] ?? max(0, $amount - $discount));
            $paidAmount = (float) ($b['paid_amount'] ?? 0);
            $rawStatus = strtolower(trim((string) ($b['status'] ?? '')));
            $dueAmount = (float) ($b['due_amount'] ?? 0);

            if ($rawStatus === 'unpaid' && $paidAmount <= 0) {
                $status = 'unpaid';
                $dueAmount = $totalPayable;
            } elseif ($rawStatus === 'paid') {
                $status = 'paid';
            } elseif ($rawStatus === 'partial') {
                $status = 'partial';
                if ($dueAmount <= 0 && $totalPayable > $paidAmount) {
                    $dueAmount = max(0, $totalPayable - $paidAmount);
                }
            } else {
                $status = $dueAmount <= 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid');
            }

            $paidAt = ($status === 'paid')
                ? ($billLatestPaymentAt[(int) $b['id']] ?? $b['billing_date'] ?? $b['created_at'] ?? now())
                : null;

            $exInv = $existingByInvNo[$invNo] ?? ($existingByCustMonth[$cust['id'] . '|' . $billingMonth] ?? null);

            if ($exInv !== null) {
                $billIdToInvoice[(int) $b['id']] = [
                    'id' => (int) $exInv->id,
                    'invoice_no' => $exInv->invoice_no,
                    'billing_month' => $billingMonth,
                ];

                $changed = round((float) $exInv->paid_amount, 2) !== round($paidAmount, 2)
                    || round((float) $exInv->due_amount, 2) !== round($dueAmount, 2)
                    || strtolower((string) $exInv->status) !== $status;

                if ($changed) {
                    if (!$dryRun) {
                        DB::table('tenant_customer_invoices')->where('id', $exInv->id)->update([
                            'amount' => $amount,
                            'discount' => $discount,
                            'total_payable' => $totalPayable,
                            'paid_amount' => $paidAmount,
                            'due_amount' => $dueAmount,
                            'status' => $status,
                            'paid_at' => $paidAt,
                            'updated_at' => now(),
                        ]);
                    }
                    $stats['invoices_updated']++;
                } else {
                    $stats['invoices_skipped_existing']++;
                }
                continue;
            }

            $resellerId = isset($b['reseller_id']) ? (int) $b['reseller_id'] : null;
            $mappedReseller = ($resellerId && in_array($resellerId, $validResellers, true)) ? $resellerId : null;

            $cycleKey = $billingMonth;
            $cycleSuffix = 2;
            while (isset($seenCycles[$cust['id'] . '|' . $cycleKey])) {
                $cycleKey = $billingMonth . '-' . $cycleSuffix;
                $cycleSuffix++;
            }
            $seenCycles[$cust['id'] . '|' . $cycleKey] = true;

            $invoiceBatch[] = [
                'src_bill_id' => (int) $b['id'],
                'row' => [
                    'tenant_id' => $tenantId,
                    'reseller_id' => $mappedReseller,
                    'customer_id' => $cust['id'],
                    'invoice_no' => $invNo,
                    'billing_month' => $billingMonth,
                    'cycle_key' => $cycleKey,
                    'package_id' => $cust['package_id'],
                    'package_name' => $cust['package_name'],
                    'amount' => $amount,
                    'discount' => $discount,
                    'vat_tax' => 0,
                    'total_payable' => $totalPayable,
                    'paid_amount' => $paidAmount,
                    'due_amount' => $dueAmount,
                    'issue_date' => $b['billing_date'] ?: null,
                    'due_date' => $b['due_date'] ?: null,
                    'paid_at' => $paidAt,
                    'status' => $status,
                    'auto_generated' => 1,
                    'created_at' => $b['created_at'] ?? now(),
                    'updated_at' => $b['updated_at'] ?? now(),
                ],
            ];
            $stats['invoices_inserted']++;
        }

        if (!$dryRun && !empty($invoiceBatch)) {
            DB::transaction(function () use ($invoiceBatch, &$billIdToInvoice) {
                foreach (array_chunk($invoiceBatch, 500) as $chunk) {
                    $rows = array_column($chunk, 'row');
                    DB::table('tenant_customer_invoices')->insert($rows);
                }
            });

            $allInvMap = DB::table('tenant_customer_invoices')
                ->where('tenant_id', $tenantId)
                ->select('id', 'invoice_no', 'billing_month')
                ->get()
                ->keyBy('invoice_no');

            foreach ($invoiceBatch as $item) {
                $invNo = $item['row']['invoice_no'];
                if (isset($allInvMap[$invNo])) {
                    $inv = $allInvMap[$invNo];
                    $billIdToInvoice[$item['src_bill_id']] = [
                        'id' => (int) $inv->id,
                        'invoice_no' => $invNo,
                        'billing_month' => $inv->billing_month,
                    ];
                }
            }
        } elseif ($dryRun) {
            foreach ($invoiceBatch as $item) {
                $billIdToInvoice[$item['src_bill_id']] = [
                    'id' => 0,
                    'invoice_no' => $item['row']['invoice_no'],
                    'billing_month' => $item['row']['billing_month'],
                ];
            }
        }

        $paymentRows = [];
        foreach ($payload['payments'] as $p) {
            $uname = mb_strtolower(trim((string) ($p['pppoe_name'] ?? '')));
            $ccode = trim((string) ($p['customer_code'] ?? ''));
            $cust = ($uname !== '' && isset($custByUsername[$uname])) ? $custByUsername[$uname] : (($ccode !== '' && isset($custByCode[$ccode])) ? $custByCode[$ccode] : null);

            if ($cust === null) {
                $stats['payments_skipped_no_customer']++;
                continue;
            }

            $reqKey = 'isptdc_pay_' . (int) $p['id'];
            if (isset($existingPayKeys[$reqKey])) {
                $stats['payments_skipped_existing']++;
                continue;
            }

            $srcBillId = isset($p['bill_id']) ? (int) $p['bill_id'] : 0;
            $invInfo = ($srcBillId > 0 && isset($billIdToInvoice[$srcBillId])) ? $billIdToInvoice[$srcBillId] : null;

            $resellerId = isset($p['reseller_id']) ? (int) $p['reseller_id'] : null;
            $mappedReseller = ($resellerId && in_array($resellerId, $validResellers, true)) ? $resellerId : null;
            $pmId = isset($p['payment_method_id']) ? (int) $p['payment_method_id'] : 1;
            $paymentMethod = $methodMap[$pmId] ?? 'cash';

            $mfsMethods = ['bkash', 'nagad', 'rocket', 'upay', 'surecash', 'mcash'];
            $collectedBy = in_array($paymentMethod, $mfsMethods, true)
                ? null
                : ($mappedReseller ? ($resellerCollectors[$mappedReseller] ?? $ispCollector) : $ispCollector);

            $paidAt = $this->resolvePaymentPaidAt($p['payment_date'] ?? null, $p['created_at'] ?? null);
            $billingMonth = $invInfo['billing_month'] ?? ($p['payment_date'] ? substr((string) $p['payment_date'], 0, 7) : null);

            $paymentRows[] = [
                'tenant_id' => $tenantId,
                'reseller_id' => $mappedReseller,
                'customer_id' => $cust['id'],
                'invoice_id' => $invInfo['id'] ?? null,
                'invoice_no' => $invInfo['invoice_no'] ?? (!empty($p['transaction_id']) ? trim((string) $p['transaction_id']) : ('PAY-' . (int) $p['id'])),
                'billing_month' => $billingMonth,
                'amount' => (float) ($p['amount'] ?? 0),
                'discount' => 0,
                'payment_method' => $paymentMethod,
                'collected_by' => $collectedBy,
                'status' => 'completed',
                'paid_at' => $paidAt,
                'transaction_id' => !empty($p['transaction_id']) ? trim((string) $p['transaction_id']) : null,
                'request_key' => $reqKey,
                'notes' => !empty($p['note']) ? trim((string) $p['note']) : null,
                'sms_sent' => 0,
                'created_at' => $p['created_at'] ?? now(),
                'updated_at' => $p['updated_at'] ?? now(),
            ];
            $stats['payments_inserted']++;
        }

        if (!$dryRun && !empty($paymentRows)) {
            DB::transaction(function () use ($paymentRows) {
                foreach ($paymentRows as $paymentRow) {
                    TenantCustomerPayment::create($paymentRow);
                }
            });
        }

        $this->newLine();
        $this->table(
            ['Metric', 'Count'],
            [
                ['Invoices Inserted', $stats['invoices_inserted']],
                ['Invoices Updated', $stats['invoices_updated']],
                ['Invoices Skipped (Unchanged)', $stats['invoices_skipped_existing']],
                ['Invoices Skipped (No Customer)', $stats['invoices_skipped_no_customer']],
                ['Payments Inserted', $stats['payments_inserted']],
                ['Payments Skipped (Existing)', $stats['payments_skipped_existing']],
                ['Payments Skipped (No Customer)', $stats['payments_skipped_no_customer']],
            ]
        );

        return self::SUCCESS;
    }

    private function resolvePaymentPaidAt(?string $paymentDate, ?string $createdAt): string
    {
        $pDate = trim((string) $paymentDate);
        if ($pDate !== '') {
            $timePart = '12:00:00';
            if (!empty($createdAt)) {
                try {
                    $timePart = Carbon::parse($createdAt)->format('H:i:s');
                } catch (\Throwable $e) {
                    $timePart = '12:00:00';
                }
            }
            try {
                return Carbon::parse($pDate)->format('Y-m-d') . ' ' . $timePart;
            } catch (\Throwable $e) {
                // fallback below
            }
        }

        return !empty($createdAt) ? (string) $createdAt : now()->toDateTimeString();
    }

    private function resolveBillingMonth(?string $rawMonth, ?string $rawDate): string
    {
        $candidate = trim((string) $rawMonth);
        if ($candidate !== '') {
            try {
                $dt = Carbon::parse($candidate);
                if ($dt->year >= 2024) {
                    return $dt->format('Y-m');
                }
            } catch (\Throwable $e) {
            }
        }

        $fallback = trim((string) $rawDate);
        if ($fallback !== '') {
            try {
                return Carbon::parse($fallback)->format('Y-m');
            } catch (\Throwable $e) {
            }
        }

        return Carbon::now()->format('Y-m');
    }

    private function resolveTenantId(): ?int
    {
        $opt = $this->option('tenant');
        if ($opt !== null && $opt !== '') {
            $exists = DB::table('tenants')->where('id', (int) $opt)->exists();
            if (!$exists) {
                $this->error("Tenant ID {$opt} not found.");
                return null;
            }
            return (int) $opt;
        }

        $tenants = DB::table('tenants')->select('id', 'name')->get();
        if ($tenants->count() === 1) {
            return (int) $tenants->first()->id;
        }

        if ($tenants->isEmpty()) {
            $this->error('No tenants found in `tenants` table.');
            return null;
        }

        $this->error('Multiple tenants found. Please pass --tenant=<id>:');
        foreach ($tenants as $t) {
            $this->line("  {$t->id}: {$t->name}");
        }
        return null;
    }
}
