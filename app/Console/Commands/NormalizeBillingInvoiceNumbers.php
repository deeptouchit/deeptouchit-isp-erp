<?php

namespace App\Console\Commands;

use App\Models\SaasInvoice;
use App\Models\Setting;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\TenantResellerInvoice;
use App\Services\Billing\BillingSequenceService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NormalizeBillingInvoiceNumbers extends Command
{
    protected $signature = 'billing:normalize-numbers
                            {--apply : Apply updates to the database (omit for dry-run preview)}
                            {--tenant= : Only normalize records for a specific tenant ID}';

    protected $description = 'Normalize legacy/non-standard invoice and receipt numbers into unified sequential formats and sync billing_sequences';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $tenantFilter = $this->option('tenant') ? (int) $this->option('tenant') : null;

        $this->info($apply ? 'Running in APPLY mode (updating database)...' : 'Running in DRY-RUN mode (preview only; pass --apply to save)...');

        $summary = [
            'tenant_customer_invoices' => $this->normalizeTenantCustomerInvoices($apply, $tenantFilter),
            'tenant_customer_payments' => $this->normalizeTenantCustomerPayments($apply, $tenantFilter),
            'tenant_reseller_invoices' => $this->normalizeTenantResellerInvoices($apply, $tenantFilter),
            'saas_invoices' => $tenantFilter ? 0 : $this->normalizeSaasInvoices($apply),
        ];

        $this->newLine();
        $this->table(
            ['Table', 'Normalized Count'],
            collect($summary)->map(fn ($count, $table) => [$table, $count])->values()->all()
        );

        if (! $apply) {
            $this->comment('Dry-run complete. Run `php artisan billing:normalize-numbers --apply` to commit these changes.');
        } else {
            $this->info('All non-standard invoice/receipt numbers normalized and billing_sequences synced.');
        }

        return self::SUCCESS;
    }

    protected function normalizeTenantCustomerInvoices(bool $apply, ?int $tenantFilter): int
    {
        if (! Schema::hasTable('tenant_customer_invoices')) {
            return 0;
        }

        $query = TenantCustomerInvoice::query()->orderBy('id');
        if ($tenantFilter) {
            $query->where('tenant_id', $tenantFilter);
        }

        $updated = 0;
        $hasNotes = Schema::hasColumn('tenant_customer_invoices', 'notes');

        foreach ($query->cursor() as $invoice) {
            $period = $this->resolvePeriod($invoice->billing_month, $invoice->issue_date ?? $invoice->created_at);
            $expectedPattern = '/^INV-' . preg_quote($period, '/') . '-\d+$/i';

            if (is_string($invoice->invoice_no) && preg_match($expectedPattern, $invoice->invoice_no)) {
                continue;
            }

            $oldNo = (string) ($invoice->invoice_no ?? '');
            $updated++;

            if (! $apply) {
                $this->line("  [CustomerInvoice #{$invoice->id}] {$oldNo} -> INV-{$period}-<next>");
                continue;
            }

            DB::transaction(function () use ($invoice, $period, $oldNo, $hasNotes) {
                $newNo = TenantCustomerInvoice::generateInvoiceNo((int) $invoice->tenant_id, $period);
                $payload = ['invoice_no' => $newNo];

                if ($hasNotes && $oldNo !== '') {
                    $payload['notes'] = $this->appendLegacyRef($invoice->notes, $oldNo);
                }

                DB::table('tenant_customer_invoices')->where('id', $invoice->id)->update($payload);
            });
        }

        return $updated;
    }

    protected function normalizeTenantCustomerPayments(bool $apply, ?int $tenantFilter): int
    {
        if (! Schema::hasTable('tenant_customer_payments')) {
            return 0;
        }

        $query = TenantCustomerPayment::query()->orderBy('id');
        if ($tenantFilter) {
            $query->where('tenant_id', $tenantFilter);
        }

        $updated = 0;
        $hasNotes = Schema::hasColumn('tenant_customer_payments', 'notes');

        foreach ($query->cursor() as $payment) {
            $period = $this->resolvePeriod(null, $payment->paid_at ?? $payment->created_at);
            $expectedPattern = '/^REC-' . preg_quote($period, '/') . '-\d+$/i';

            if (is_string($payment->invoice_no) && preg_match($expectedPattern, $payment->invoice_no)) {
                continue;
            }

            $oldNo = (string) ($payment->invoice_no ?? '');
            $updated++;

            if (! $apply) {
                $this->line("  [CustomerPayment #{$payment->id}] {$oldNo} -> REC-{$period}-<next>");
                continue;
            }

            DB::transaction(function () use ($payment, $period, $oldNo, $hasNotes) {
                $newNo = BillingSequenceService::nextNumber(
                    scopeType: 'tenant_customer_payment',
                    scopeId: (int) $payment->tenant_id,
                    prefix: 'REC-',
                    period: $period,
                    startAt: 1001,
                    padLength: 0,
                    maxExistingFinder: fn (string $fullPrefix): int => BillingSequenceService::maxSuffixForTable(
                        'tenant_customer_payments',
                        'invoice_no',
                        $fullPrefix,
                        (int) $payment->tenant_id
                    ),
                    existsChecker: fn (string $candidate): bool => TenantCustomerPayment::where('tenant_id', $payment->tenant_id)
                        ->where('invoice_no', $candidate)
                        ->exists(),
                );

                $payload = ['invoice_no' => $newNo];
                if ($hasNotes && $oldNo !== '') {
                    $payload['notes'] = $this->appendLegacyRef($payment->notes, $oldNo);
                }

                DB::table('tenant_customer_payments')->where('id', $payment->id)->update($payload);
            });
        }

        return $updated;
    }

    protected function normalizeTenantResellerInvoices(bool $apply, ?int $tenantFilter): int
    {
        if (! Schema::hasTable('tenant_reseller_invoices')) {
            return 0;
        }

        $query = TenantResellerInvoice::query()->orderBy('id');
        if ($tenantFilter) {
            $query->where('tenant_id', $tenantFilter);
        }

        $updated = 0;
        $hasNotes = Schema::hasColumn('tenant_reseller_invoices', 'notes');

        foreach ($query->cursor() as $invoice) {
            $period = $this->resolvePeriod($invoice->billing_month, $invoice->created_at);
            $expectedPattern = '/^RINV-' . preg_quote($period, '/') . '-\d{3,}$/i';

            if (is_string($invoice->invoice_no) && preg_match($expectedPattern, $invoice->invoice_no)) {
                continue;
            }

            $oldNo = (string) ($invoice->invoice_no ?? '');
            $updated++;

            if (! $apply) {
                $this->line("  [ResellerInvoice #{$invoice->id}] {$oldNo} -> RINV-{$period}-<next>");
                continue;
            }

            DB::transaction(function () use ($invoice, $period, $oldNo, $hasNotes) {
                $newNo = BillingSequenceService::nextNumber(
                    scopeType: 'tenant_reseller_invoice',
                    scopeId: (int) $invoice->tenant_id,
                    prefix: 'RINV-',
                    period: $period,
                    startAt: 1,
                    padLength: 3,
                    maxExistingFinder: fn (string $fullPrefix): int => BillingSequenceService::maxSuffixForTable(
                        'tenant_reseller_invoices',
                        'invoice_no',
                        $fullPrefix,
                        (int) $invoice->tenant_id
                    ),
                    existsChecker: fn (string $candidate): bool => TenantResellerInvoice::where('tenant_id', $invoice->tenant_id)
                        ->where('invoice_no', $candidate)
                        ->exists(),
                );

                $payload = ['invoice_no' => $newNo];
                if ($hasNotes && $oldNo !== '') {
                    $payload['notes'] = $this->appendLegacyRef($invoice->notes, $oldNo);
                }

                DB::table('tenant_reseller_invoices')->where('id', $invoice->id)->update($payload);
            });
        }

        return $updated;
    }

    protected function normalizeSaasInvoices(bool $apply): int
    {
        if (! Schema::hasTable('saas_invoices')) {
            return 0;
        }

        $prefix = (string) Setting::get('invoice_prefix', 'INV-');
        $updated = 0;
        $hasNotes = Schema::hasColumn('saas_invoices', 'notes');

        foreach (SaasInvoice::query()->orderBy('id')->cursor() as $invoice) {
            $period = $this->resolvePeriod(null, $invoice->period_start ?? $invoice->created_at);
            $expectedPattern = '/^' . preg_quote($prefix, '/') . preg_quote($period, '/') . '-\d+$/i';

            if (is_string($invoice->invoice_no) && preg_match($expectedPattern, $invoice->invoice_no)) {
                continue;
            }

            $oldNo = (string) ($invoice->invoice_no ?? '');
            $updated++;

            if (! $apply) {
                $this->line("  [SaasInvoice #{$invoice->id}] {$oldNo} -> {$prefix}{$period}-<next>");
                continue;
            }

            DB::transaction(function () use ($invoice, $prefix, $period, $oldNo, $hasNotes) {
                $newNo = BillingSequenceService::nextNumber(
                    scopeType: 'saas_invoice',
                    scopeId: 0,
                    prefix: $prefix,
                    period: $period,
                    startAt: 1001,
                    padLength: 0,
                    maxExistingFinder: fn (string $fullPrefix): int => BillingSequenceService::maxSuffixForTable(
                        'saas_invoices',
                        'invoice_no',
                        $fullPrefix
                    ),
                    existsChecker: fn (string $candidate): bool => SaasInvoice::where('invoice_no', $candidate)->exists(),
                );

                $payload = ['invoice_no' => $newNo];
                if ($hasNotes && $oldNo !== '') {
                    $payload['notes'] = $this->appendLegacyRef($invoice->notes, $oldNo);
                }

                DB::table('saas_invoices')->where('id', $invoice->id)->update($payload);
            });
        }

        return $updated;
    }

    protected function resolvePeriod(mixed $billingMonth, mixed $fallbackDate): string
    {
        if ($billingMonth instanceof Carbon) {
            return $billingMonth->format('Ym');
        }

        if (is_string($billingMonth) && preg_match('/^(\d{4})-(\d{2})/', trim($billingMonth), $m)) {
            return $m[1] . $m[2];
        }

        if ($fallbackDate) {
            try {
                return Carbon::parse($fallbackDate)->format('Ym');
            } catch (\Throwable $e) {
                // Fall back to current month below.
            }
        }

        return Carbon::now()->format('Ym');
    }

    protected function appendLegacyRef(?string $existingNotes, string $oldNo): string
    {
        $tag = "[Legacy Ref: {$oldNo}]";
        $existing = trim((string) $existingNotes);

        if ($existing === '') {
            return $tag;
        }

        if (str_contains($existing, $tag)) {
            return $existing;
        }

        return "{$existing}\n{$tag}";
    }
}
