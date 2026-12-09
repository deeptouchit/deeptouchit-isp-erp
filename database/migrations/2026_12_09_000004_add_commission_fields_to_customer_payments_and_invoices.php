<?php

use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantReseller;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_customer_payments')) {
            Schema::table('tenant_customer_payments', function (Blueprint $table) {
                if (! Schema::hasColumn('tenant_customer_payments', 'commission_rate')) {
                    $table->decimal('commission_rate', 5, 2)->default(0.00)->after('discount');
                }
                if (! Schema::hasColumn('tenant_customer_payments', 'reseller_commission')) {
                    $table->decimal('reseller_commission', 12, 2)->default(0.00)->after('commission_rate');
                }
                if (! Schema::hasColumn('tenant_customer_payments', 'isp_net_amount')) {
                    $table->decimal('isp_net_amount', 12, 2)->default(0.00)->after('reseller_commission');
                }
            });
        }

        if (Schema::hasTable('tenant_customer_invoices')) {
            Schema::table('tenant_customer_invoices', function (Blueprint $table) {
                if (! Schema::hasColumn('tenant_customer_invoices', 'reseller_commission')) {
                    $table->decimal('reseller_commission', 12, 2)->default(0.00)->after('paid_amount');
                }
                if (! Schema::hasColumn('tenant_customer_invoices', 'isp_net_amount')) {
                    $table->decimal('isp_net_amount', 12, 2)->default(0.00)->after('reseller_commission');
                }
            });
        }

        $this->backfillExistingRecords();
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_customer_payments')) {
            Schema::table('tenant_customer_payments', function (Blueprint $table) {
                foreach (['isp_net_amount', 'reseller_commission', 'commission_rate'] as $col) {
                    if (Schema::hasColumn('tenant_customer_payments', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('tenant_customer_invoices')) {
            Schema::table('tenant_customer_invoices', function (Blueprint $table) {
                foreach (['isp_net_amount', 'reseller_commission'] as $col) {
                    if (Schema::hasColumn('tenant_customer_invoices', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }

    protected function backfillExistingRecords(): void
    {
        if (! Schema::hasTable('tenant_customer_payments') || ! Schema::hasTable('tenant_customer_invoices')) {
            return;
        }

        // 1. Direct ISP payments & invoices (fast bulk update)
        DB::table('tenant_customer_payments')
            ->whereNull('reseller_id')
            ->update([
                'commission_rate' => 0.00,
                'reseller_commission' => 0.00,
                'isp_net_amount' => DB::raw('amount'),
            ]);

        DB::table('tenant_customer_invoices')
            ->whereNull('reseller_id')
            ->update([
                'reseller_commission' => 0.00,
                'isp_net_amount' => DB::raw('paid_amount'),
            ]);

        // 2. Reseller payments
        $tenants = Tenant::all()->keyBy('id');
        $resellers = TenantReseller::all()->keyBy('id');

        DB::table('tenant_customer_payments')
            ->whereNotNull('reseller_id')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($tenants, $resellers) {
                $customerIds = $rows->pluck('customer_id')->filter()->unique()->all();
                $customers = TenantCustomer::whereIn('id', $customerIds)->get()->keyBy('id');

                foreach ($rows as $row) {
                    $amount = (float) $row->amount;
                    $reseller = $resellers->get($row->reseller_id);
                    $tenant = $tenants->get($row->tenant_id);
                    $customer = $customers->get($row->customer_id);

                    if (! $reseller) {
                        DB::table('tenant_customer_payments')
                            ->where('id', $row->id)
                            ->update([
                                'commission_rate' => 0.00,
                                'reseller_commission' => 0.00,
                                'isp_net_amount' => $amount,
                            ]);
                        continue;
                    }

                    $vatPolicy = $reseller->vatPolicyFor($tenant, $customer);
                    $breakdown = $reseller->calculateCommissionBreakdown($amount, $vatPolicy['excluded'], $vatPolicy['vat_rate']);

                    DB::table('tenant_customer_payments')
                        ->where('id', $row->id)
                        ->update([
                            'commission_rate' => (float) ($breakdown['commission_rate'] ?? 0),
                            'reseller_commission' => (float) ($breakdown['commission_amount'] ?? 0),
                            'isp_net_amount' => (float) ($breakdown['reseller_cost'] ?? $amount),
                        ]);
                }
            });

        // 3. Reseller invoices (aggregate from payments where available, otherwise compute from paid_amount)
        DB::table('tenant_customer_invoices')
            ->whereNotNull('reseller_id')
            ->where('paid_amount', '>', 0)
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($tenants, $resellers) {
                $invoiceIds = $rows->pluck('id')->all();
                $paymentSums = DB::table('tenant_customer_payments')
                    ->selectRaw('invoice_id, COALESCE(SUM(reseller_commission), 0) as sum_comm, COALESCE(SUM(isp_net_amount), 0) as sum_net, COUNT(*) as cnt')
                    ->whereIn('invoice_id', $invoiceIds)
                    ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED'])
                    ->groupBy('invoice_id')
                    ->get()
                    ->keyBy('invoice_id');

                $customerIds = $rows->pluck('customer_id')->filter()->unique()->all();
                $customers = TenantCustomer::whereIn('id', $customerIds)->get()->keyBy('id');

                foreach ($rows as $row) {
                    $paidAmount = (float) $row->paid_amount;
                    $agg = $paymentSums->get($row->id);

                    if ($agg && (int) $agg->cnt > 0) {
                        DB::table('tenant_customer_invoices')
                            ->where('id', $row->id)
                            ->update([
                                'reseller_commission' => round((float) $agg->sum_comm, 2),
                                'isp_net_amount' => round((float) $agg->sum_net, 2),
                            ]);
                        continue;
                    }

                    $reseller = $resellers->get($row->reseller_id);
                    $tenant = $tenants->get($row->tenant_id);
                    $customer = $customers->get($row->customer_id);

                    if (! $reseller) {
                        DB::table('tenant_customer_invoices')
                            ->where('id', $row->id)
                            ->update([
                                'reseller_commission' => 0.00,
                                'isp_net_amount' => $paidAmount,
                            ]);
                        continue;
                    }

                    $vatPolicy = $reseller->vatPolicyFor($tenant, $customer);
                    $breakdown = $reseller->calculateCommissionBreakdown($paidAmount, $vatPolicy['excluded'], $vatPolicy['vat_rate']);

                    DB::table('tenant_customer_invoices')
                        ->where('id', $row->id)
                        ->update([
                            'reseller_commission' => (float) ($breakdown['commission_amount'] ?? 0),
                            'isp_net_amount' => (float) ($breakdown['reseller_cost'] ?? $paidAmount),
                        ]);
                }
            });
    }
};
