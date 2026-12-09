<?php

namespace App\Services\Billing;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BillingSequenceService
{
    /**
     * Generate the next concurrency-safe sequential number for an invoice or receipt.
     *
     * @param  callable(string): int|null  $maxExistingFinder  Receives the full prefix (e.g. INV-202612-) and returns the highest existing numeric suffix.
     * @param  callable(string): bool|null  $existsChecker  Receives a candidate formatted number and returns true if already taken.
     */
    public static function nextNumber(
        string $scopeType,
        int $scopeId,
        string $prefix,
        string $period,
        int $startAt = 1001,
        int $padLength = 0,
        ?callable $maxExistingFinder = null,
        ?callable $existsChecker = null,
    ): string {
        $fullPrefix = "{$prefix}{$period}-";

        if (! Schema::hasTable('billing_sequences')) {
            return self::fallbackNextNumber($fullPrefix, $startAt, $padLength, $maxExistingFinder, $existsChecker);
        }

        return DB::transaction(function () use (
            $scopeType,
            $scopeId,
            $period,
            $fullPrefix,
            $startAt,
            $padLength,
            $maxExistingFinder,
            $existsChecker
        ) {
            $row = DB::table('billing_sequences')
                ->where('scope_type', $scopeType)
                ->where('scope_id', $scopeId)
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            if (! $row) {
                $seedNumber = max($startAt - 1, $maxExistingFinder ? (int) $maxExistingFinder($fullPrefix) : 0);

                try {
                    DB::table('billing_sequences')->insert([
                        'scope_type' => $scopeType,
                        'scope_id' => $scopeId,
                        'period' => $period,
                        'prefix' => $fullPrefix,
                        'last_number' => $seedNumber,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (QueryException $e) {
                    // Concurrent insert won the race; re-fetch with lock below.
                }

                $row = DB::table('billing_sequences')
                    ->where('scope_type', $scopeType)
                    ->where('scope_id', $scopeId)
                    ->where('period', $period)
                    ->lockForUpdate()
                    ->first();
            }

            $nextSeq = max($startAt, ((int) ($row->last_number ?? 0)) + 1);

            if ($existsChecker) {
                while ($existsChecker(self::formatNumber($fullPrefix, $nextSeq, $padLength))) {
                    $nextSeq++;
                }
            }

            DB::table('billing_sequences')
                ->where('id', $row->id)
                ->update([
                    'prefix' => $fullPrefix,
                    'last_number' => $nextSeq,
                    'updated_at' => now(),
                ]);

            return self::formatNumber($fullPrefix, $nextSeq, $padLength);
        }, 3);
    }

    /**
     * Find the highest numeric suffix matching "{$fullPrefix}1234" in a table.
     */
    public static function maxSuffixForTable(string $table, string $column, string $fullPrefix, ?int $tenantId = null): int
    {
        $query = DB::table($table)->where($column, 'LIKE', "{$fullPrefix}%");
        if ($tenantId !== null) {
            $query->where('tenant_id', $tenantId);
        }

        $max = 0;
        $pattern = '/^' . preg_quote($fullPrefix, '/') . '(\d+)$/i';

        foreach ($query->pluck($column) as $value) {
            if (is_string($value) && preg_match($pattern, $value, $matches)) {
                $num = (int) $matches[1];
                if ($num > $max) {
                    $max = $num;
                }
            }
        }

        return $max;
    }

    protected static function fallbackNextNumber(
        string $fullPrefix,
        int $startAt,
        int $padLength,
        ?callable $maxExistingFinder,
        ?callable $existsChecker,
    ): string {
        $nextSeq = max($startAt, ($maxExistingFinder ? (int) $maxExistingFinder($fullPrefix) : 0) + 1);

        if ($existsChecker) {
            while ($existsChecker(self::formatNumber($fullPrefix, $nextSeq, $padLength))) {
                $nextSeq++;
            }
        }

        return self::formatNumber($fullPrefix, $nextSeq, $padLength);
    }

    protected static function formatNumber(string $fullPrefix, int $seq, int $padLength): string
    {
        $suffix = $padLength > 0 ? str_pad((string) $seq, $padLength, '0', STR_PAD_LEFT) : (string) $seq;

        return "{$fullPrefix}{$suffix}";
    }
}
