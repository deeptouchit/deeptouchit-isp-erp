<?php

namespace App\Services\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class ExpiryBillingService
{
    public function __construct(private readonly ServicePeriodCalculator $periods)
    {
    }

    public function generateForCustomer(Tenant $tenant, int $customerId, CarbonImmutable $today): ?TenantCustomerInvoice
    {
        return DB::transaction(function () use ($tenant, $customerId, $today): ?TenantCustomerInvoice {
            $customer = TenantCustomer::where('tenant_id', $tenant->id)
                ->whereKey($customerId)
                ->lockForUpdate()
                ->with('package')
                ->firstOrFail();

            if (! $customer->expiry_date || (float) $customer->monthly_bill <= 0) {
                return null;
            }

            $expiry = CarbonImmutable::parse($customer->expiry_date, $tenant->timezone ?: config('app.timezone'))->startOfDay();
            $period = $this->periods->nextPeriod($expiry->addDay(), 1);
            $cycleKey = 'expiry-period:' . $period['start']->toDateString() . ':' . $period['end']->toDateString();

            if ($this->periodAlreadyCovered($tenant->id, $customer->id, $period['start'], $period['end'])) {
                return null;
            }

            $amount = (float) $customer->monthly_bill;
            return TenantCustomerInvoice::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $customer->reseller_id,
                'customer_id' => $customer->id,
                'invoice_no' => TenantCustomerInvoice::generateInvoiceNo($tenant->id, $period['start']->format('Y-m')),
                'billing_month' => $period['start']->format('Y-m'),
                'cycle_key' => $cycleKey,
                'service_period_start' => $period['start']->toDateString(),
                'service_period_end' => $period['end']->toDateString(),
                'invoice_type' => InvoiceType::Automatic->value,
                'package_id' => $customer->package_id,
                'package_name' => $customer->package_display_name ?: ($customer->package?->name ?? 'Internet Package'),
                'amount' => $amount,
                'discount' => 0,
                'vat_tax' => 0,
                'total_payable' => $amount,
                'total_amount' => $amount,
                'paid_amount' => 0,
                'due_amount' => $amount,
                'issue_date' => $today->toDateString(),
                'due_date' => $period['start']->toDateString(),
                'status' => InvoiceStatus::Unpaid->value,
                'auto_generated' => true,
                'created_by' => null,
            ]);
        });
    }

    public function createRenewalInvoice(Tenant $tenant, int $customerId, CarbonImmutable $settledAt): TenantCustomerInvoice
    {
        return DB::transaction(function () use ($tenant, $customerId, $settledAt): TenantCustomerInvoice {
            $customer = TenantCustomer::where('tenant_id', $tenant->id)
                ->whereKey($customerId)
                ->lockForUpdate()
                ->with('package')
                ->firstOrFail();
            return $this->createRenewalInvoiceForLockedCustomer($tenant, $customer, $settledAt);
        });
    }

    public function createRenewalInvoiceForLockedCustomer(Tenant $tenant, TenantCustomer $customer, CarbonImmutable $settledAt): TenantCustomerInvoice
    {
            $period = $this->periods->expiredRenewal($settledAt, 1);

            $existing = TenantCustomerInvoice::where('tenant_id', $tenant->id)
                ->where('customer_id', $customer->id)
                ->where('invoice_type', InvoiceType::Renewal->value)
                ->whereDate('service_period_start', $period['start']->toDateString())
                ->lockForUpdate()
                ->first();
            if ($existing) {
                return $existing;
            }

            TenantCustomerInvoice::where('tenant_id', $tenant->id)
                ->where('customer_id', $customer->id)
                ->where('invoice_type', InvoiceType::Renewal->value)
                ->whereIn('status', [InvoiceStatus::Unpaid->value, 'overdue'])
                ->where('paid_amount', '<=', 0)
                ->whereDate('service_period_end', '<', $period['start']->toDateString())
                ->update([
                    'status' => InvoiceStatus::NonPayable->value,
                    'non_payable_reason' => 'Expired unused renewal invoice superseded by a new renewal period.',
                    'non_payable_at' => now(),
                ]);

            // Legacy expiry-cycle invoices have no service-period columns, but
            // are safely identifiable by their generated expiry cycle key.
            // Only zero-paid, unpaid legacy cycles are superseded; genuine
            // historical dues remain collectible.
            TenantCustomerInvoice::where('tenant_id', $tenant->id)
                ->where('customer_id', $customer->id)
                ->where('auto_generated', true)
                ->where('cycle_key', 'like', 'expiry:%')
                ->where('paid_amount', '<=', 0)
                ->whereIn('status', [InvoiceStatus::Unpaid->value, 'overdue', 'due'])
                ->whereDate('due_date', '<', $period['start']->toDateString())
                ->update([
                    'status' => InvoiceStatus::NonPayable->value,
                    'non_payable_reason' => 'Expired unused expiry-cycle invoice superseded by a new renewal period.',
                    'non_payable_at' => now(),
                ]);

            // Zero-paid automatic expiry-period invoices superseded by a new renewal.
            TenantCustomerInvoice::where('tenant_id', $tenant->id)
                ->where('customer_id', $customer->id)
                ->where('auto_generated', true)
                ->where('cycle_key', 'like', 'expiry-period:%')
                ->where('paid_amount', '<=', 0)
                ->whereIn('status', [InvoiceStatus::Unpaid->value, 'overdue', 'due'])
                ->whereDate('service_period_end', '<', $period['start']->toDateString())
                ->update([
                    'status' => InvoiceStatus::NonPayable->value,
                    'non_payable_reason' => 'Expired unused expiry-period invoice superseded by a new renewal period.',
                    'non_payable_at' => now(),
                ]);

            $amount = (float) $customer->monthly_bill;
            return TenantCustomerInvoice::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $customer->reseller_id,
                'customer_id' => $customer->id,
                'invoice_no' => TenantCustomerInvoice::generateInvoiceNo($tenant->id, $period['start']->format('Y-m')),
                'billing_month' => $period['start']->format('Y-m'),
                'cycle_key' => 'renewal-period:' . $period['start']->toDateString() . ':' . $period['end']->toDateString(),
                'service_period_start' => $period['start']->toDateString(),
                'service_period_end' => $period['end']->toDateString(),
                'invoice_type' => InvoiceType::Renewal->value,
                'package_id' => $customer->package_id,
                'package_name' => $customer->package_display_name ?: ($customer->package?->name ?? 'Internet Package'),
                'amount' => $amount,
                'discount' => 0,
                'vat_tax' => 0,
                'total_payable' => $amount,
                'total_amount' => $amount,
                'paid_amount' => 0,
                'due_amount' => $amount,
                'issue_date' => $settledAt->toDateString(),
                'due_date' => $settledAt->toDateString(),
                'status' => InvoiceStatus::Unpaid->value,
                'auto_generated' => true,
                'created_by' => null,
            ]);
    }

    public function createAdvanceInvoices(Tenant $tenant, TenantCustomer $customer, CarbonImmutable $currentExpiry, int $months): void
    {
        $start = $currentExpiry->addDay();
        $amount = (float) $customer->monthly_bill;
        for ($sequence = 1; $sequence <= max(1, $months); $sequence++) {
            $period = $this->periods->nextPeriod($start, 1);
            if (! $this->periodAlreadyCovered($tenant->id, $customer->id, $period['start'], $period['end'])) {
                TenantCustomerInvoice::create([
                    'tenant_id' => $tenant->id,
                    'reseller_id' => $customer->reseller_id,
                    'customer_id' => $customer->id,
                    'invoice_no' => TenantCustomerInvoice::generateInvoiceNo($tenant->id, $period['start']->format('Y-m')),
                    'billing_month' => $period['start']->format('Y-m'),
                    'cycle_key' => 'advance-period:' . $period['start']->toDateString() . ':' . $period['end']->toDateString(),
                    'service_period_start' => $period['start']->toDateString(),
                    'service_period_end' => $period['end']->toDateString(),
                    'period_sequence' => $sequence,
                    'invoice_type' => InvoiceType::Advance->value,
                    'package_id' => $customer->package_id,
                    'package_name' => $customer->package_display_name ?: ($customer->package?->name ?? 'Internet Package'),
                    'amount' => $amount,
                    'discount' => 0,
                    'vat_tax' => 0,
                    'total_payable' => $amount,
                    'total_amount' => $amount,
                    'paid_amount' => 0,
                    'due_amount' => $amount,
                    'issue_date' => $period['start']->toDateString(),
                    'due_date' => $period['start']->toDateString(),
                    'status' => InvoiceStatus::Unpaid->value,
                    'auto_generated' => false,
                    'created_by' => null,
                ]);
            }
            $start = $period['end']->addDay();
        }
    }

    private function periodAlreadyCovered(int $tenantId, int $customerId, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        return TenantCustomerInvoice::where('tenant_id', $tenantId)
            ->where('customer_id', $customerId)
            ->whereNotIn('status', [InvoiceStatus::NonPayable->value, InvoiceStatus::Cancelled->value])
            ->whereDate('service_period_start', '<=', $end->toDateString())
            ->whereDate('service_period_end', '>=', $start->toDateString())
            ->exists();
    }
}
