<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SyncRechargesFromIsptdc extends Command
{
    protected $signature = 'recharges:sync-isptdc
                            {--tenant= : Target tenant ID (auto-selected if only one tenant exists)}
                            {--file=database/seeders/data/isptdc_recharges_export.json : Path to exported JSON file}
                            {--fresh : Clear existing reseller recharges and recharge wallet transactions for the tenant before importing}
                            {--dry-run : Preview counts without modifying the database}';

    protected $description = 'Migrate reseller recharges and linked wallet transactions from isptdc export';

    public function handle(): int
    {
        $filePath = (string) $this->option('file');
        if (!str_starts_with($filePath, '/') && !preg_match('/^[A-Za-z]:[\\\\\\/]/', $filePath)) {
            $filePath = base_path($filePath);
        }

        if (!is_file($filePath)) {
            $this->error("Export file not found: {$filePath}");
            return self::FAILURE;
        }

        $payload = json_decode((string) file_get_contents($filePath), true);
        if (!is_array($payload) || empty($payload['recharges'])) {
            $this->error('Invalid or empty recharges export file.');
            return self::FAILURE;
        }

        $tenantId = $this->resolveTenantId();
        if ($tenantId === null) {
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $fresh = (bool) $this->option('fresh');

        $this->info("Target Tenant ID: {$tenantId}");
        $this->info('Mode: ' . ($dryRun ? 'DRY-RUN (no DB changes)' : 'LIVE EXECUTION'));

        $validResellers = DB::table('tenant_resellers')
            ->where('tenant_id', $tenantId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $methodMap = [
            1 => 'CASH',
            2 => 'BKASH',
            3 => 'NAGAD',
            4 => 'ROCKET',
            5 => 'BANK',
            6 => 'CARD',
            7 => 'OTHER',
            8 => 'UPAY',
        ];

        $hasRefType = Schema::hasColumn('tenant_reseller_wallet_transactions', 'reference_type');
        $hasRefId = Schema::hasColumn('tenant_reseller_wallet_transactions', 'reference_id');

        $stats = [
            'recharges_inserted' => 0,
            'wallet_tx_inserted' => 0,
            'skipped_invalid_reseller' => 0,
            'skipped_existing' => 0,
        ];

        $run = function () use ($tenantId, $payload, $validResellers, $methodMap, $hasRefType, $hasRefId, $fresh, $dryRun, &$stats) {
            if ($fresh && !$dryRun) {
                DB::table('tenant_reseller_recharges')->where('tenant_id', $tenantId)->delete();
                if ($hasRefType) {
                    DB::table('tenant_reseller_wallet_transactions')
                        ->where('tenant_id', $tenantId)
                        ->where('reference_type', 'recharge')
                        ->delete();
                }
            }

            $existingNos = (!$fresh && !$dryRun)
                ? DB::table('tenant_reseller_recharges')->where('tenant_id', $tenantId)->pluck('id', 'recharge_no')->all()
                : [];

            foreach ($payload['recharges'] as $r) {
                $resellerId = (int) ($r['reseller_id'] ?? 0);
                if (!in_array($resellerId, $validResellers, true)) {
                    $stats['skipped_invalid_reseller']++;
                    continue;
                }

                $rechargeNo = trim((string) ($r['trx_id'] ?? ''));
                if ($rechargeNo === '') {
                    $rechargeNo = 'RCH-' . str_pad((string) $r['id'], 6, '0', STR_PAD_LEFT);
                }

                if (isset($existingNos[$rechargeNo])) {
                    $stats['skipped_existing']++;
                    continue;
                }

                $pmId = (int) ($r['payment_method_id'] ?? 1);
                $paymentMethod = $methodMap[$pmId] ?? 'CASH';
                $amount = (float) ($r['amount'] ?? 0);
                $netAmount = (float) ($r['net_amount'] ?? $amount);
                $postBalance = (float) ($r['post_balance'] ?? 0);
                $note = trim((string) ($r['note'] ?? ''));

                $gatewayTrxId = null;
                if ($note !== '' && preg_match('/TrxID:\s*([A-Za-z0-9_-]+)/i', $note, $m)) {
                    $gatewayTrxId = $m[1];
                }

                $depositDate = !empty($r['recharge_date'])
                    ? Carbon::parse($r['recharge_date'])->format('Y-m-d')
                    : Carbon::parse($r['created_at'] ?? now())->format('Y-m-d');

                $timePart = !empty($r['created_at']) ? Carbon::parse($r['created_at'])->format('H:i:s') : '12:00:00';
                $timestamp = $depositDate . ' ' . $timePart;

                $rawStatus = strtolower(trim((string) ($r['status'] ?? 'completed')));
                $status = match ($rawStatus) {
                    'pending' => 'PENDING',
                    'rejected', 'failed', 'cancelled' => 'REJECTED',
                    default => 'APPROVED',
                };

                if (!$dryRun) {
                    $rechargeId = DB::table('tenant_reseller_recharges')->insertGetId([
                        'tenant_id' => $tenantId,
                        'reseller_id' => $resellerId,
                        'recharge_no' => $rechargeNo,
                        'amount' => $amount,
                        'bonus_amount' => 0,
                        'total_credited' => $netAmount > 0 ? $netAmount : $amount,
                        'payment_method' => $paymentMethod,
                        'gateway_trx_id' => $gatewayTrxId,
                        'deposit_date' => $depositDate,
                        'status' => $status,
                        'approved_at' => $status === 'APPROVED' ? $timestamp : null,
                        'notes' => $note !== '' ? mb_substr($note, 0, 255) : null,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ]);

                    if ($status === 'APPROVED') {
                        $txData = [
                            'tenant_id' => $tenantId,
                            'reseller_id' => $resellerId,
                            'trx_id' => $rechargeNo,
                            'type' => 'CREDIT',
                            'amount' => $netAmount > 0 ? $netAmount : $amount,
                            'balance_before' => max(0, $postBalance - ($netAmount > 0 ? $netAmount : $amount)),
                            'balance_after' => $postBalance,
                            'payment_method' => strtolower($paymentMethod),
                            'reference_no' => $rechargeNo,
                            'description' => $note !== '' ? $note : "Wallet Recharge ({$paymentMethod})",
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ];
                        if ($hasRefId) {
                            $txData['reference_id'] = $rechargeId;
                        }
                        if ($hasRefType) {
                            $txData['reference_type'] = 'recharge';
                        }
                        DB::table('tenant_reseller_wallet_transactions')->insert($txData);
                        $stats['wallet_tx_inserted']++;
                    }
                } else {
                    if ($status === 'APPROVED') {
                        $stats['wallet_tx_inserted']++;
                    }
                }

                $stats['recharges_inserted']++;
            }

            if (!$dryRun && !empty($payload['reseller_wallets'])) {
                foreach ($payload['reseller_wallets'] as $rw) {
                    $rid = (int) ($rw['id'] ?? 0);
                    if (in_array($rid, $validResellers, true)) {
                        DB::table('tenant_resellers')
                            ->where('tenant_id', $tenantId)
                            ->where('id', $rid)
                            ->update([
                                'wallet_balance' => (float) ($rw['wallet_balance'] ?? 0),
                                'updated_at' => now(),
                            ]);
                    }
                }
            }
        };

        if ($dryRun) {
            $run();
        } else {
            DB::transaction($run);
        }

        $this->newLine();
        $this->table(['Metric', 'Count'], [
            ['Recharges Inserted', $stats['recharges_inserted']],
            ['Wallet Transactions (recharge) Inserted', $stats['wallet_tx_inserted']],
            ['Skipped (Existing)', $stats['skipped_existing']],
            ['Skipped (Invalid/Non-Reseller)', $stats['skipped_invalid_reseller']],
        ]);

        return self::SUCCESS;
    }

    private function resolveTenantId(): ?int
    {
        $opt = $this->option('tenant');
        if ($opt !== null && $opt !== '') {
            $id = (int) $opt;
            if (!DB::table('tenants')->where('id', $id)->exists()) {
                $this->error("Tenant ID {$id} not found.");
                return null;
            }
            return $id;
        }

        $tenants = DB::table('tenants')->pluck('id');
        if ($tenants->count() === 1) {
            return (int) $tenants->first();
        }

        $this->error('Multiple or zero tenants found. Pass --tenant=ID explicitly.');
        return null;
    }
}
