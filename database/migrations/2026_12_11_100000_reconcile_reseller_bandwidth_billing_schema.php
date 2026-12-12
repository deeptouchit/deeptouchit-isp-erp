<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_reseller_bandwidth') && ! Schema::hasColumn('tenant_reseller_bandwidth', 'mikrotik_queue_target')) {
            Schema::table('tenant_reseller_bandwidth', fn (Blueprint $table) => $table->string('mikrotik_queue_target', 50)->nullable());
        }
        if (Schema::hasTable('tenant_reseller_bandwidth') && ! Schema::hasColumn('tenant_reseller_bandwidth', 'last_traffic_at')) {
            Schema::table('tenant_reseller_bandwidth', fn (Blueprint $table) => $table->timestamp('last_traffic_at')->nullable());
        }

        if (Schema::hasTable('tenant_bandwidth_plans')) {
            $columns = [
                'min_bandwidth_mbps', 'max_bandwidth_mbps', 'global_rate_per_mbps',
                'cdn_rate_per_mbps', 'bdix_rate_per_mbps', 'ggc_rate_per_mbps',
                'fna_rate_per_mbps', 'others_rate_per_mbps', 'flat_rate_per_mbps', 'bundle_price',
            ];
            Schema::table('tenant_bandwidth_plans', function (Blueprint $table) use ($columns): void {
                foreach ($columns as $column) {
                    if (! Schema::hasColumn('tenant_bandwidth_plans', $column)) {
                        $table->decimal($column, 12, 2)->nullable();
                    }
                }
                if (! Schema::hasColumn('tenant_bandwidth_plans', 'is_active')) {
                    $table->boolean('is_active')->nullable();
                }
                if (! Schema::hasColumn('tenant_bandwidth_plans', 'notes')) {
                    $table->string('notes')->nullable();
                }
            });
            if (Schema::hasColumn('tenant_bandwidth_plans', 'base_rate_per_mbps')) {
                DB::table('tenant_bandwidth_plans')->whereNull('global_rate_per_mbps')
                    ->update(['global_rate_per_mbps' => DB::raw('base_rate_per_mbps')]);
            }
            if (Schema::hasColumn('tenant_bandwidth_plans', 'status')) {
                DB::table('tenant_bandwidth_plans')->whereNull('is_active')
                    ->update(['is_active' => DB::raw("CASE WHEN status = 'active' THEN 1 ELSE 0 END")]);
            }
            if (! Schema::hasIndex('tenant_bandwidth_plans', 'tenant_bandwidth_plans_tenant_code_unique')) {
                Schema::table('tenant_bandwidth_plans', fn (Blueprint $table) =>
                    $table->unique(['tenant_id', 'code'], 'tenant_bandwidth_plans_tenant_code_unique'));
            }
        }

        if (Schema::hasTable('tenant_reseller_invoices')) {
            $money = ['amount', 'vat_tax', 'software_hosting_charge', 'sms_charge', 'service_charge', 'sms_unit_price'];
            Schema::table('tenant_reseller_invoices', function (Blueprint $table) use ($money): void {
                foreach ($money as $column) {
                    if (! Schema::hasColumn('tenant_reseller_invoices', $column)) {
                        $table->decimal($column, 12, $column === 'sms_unit_price' ? 4 : 2)->nullable();
                    }
                }
                foreach (['type', 'payment_method'] as $column) {
                    if (! Schema::hasColumn('tenant_reseller_invoices', $column)) {
                        $table->string($column, 40)->nullable();
                    }
                }
                foreach (['period_start', 'period_end'] as $column) {
                    if (! Schema::hasColumn('tenant_reseller_invoices', $column)) {
                        $table->date($column)->nullable();
                    }
                }
                if (! Schema::hasColumn('tenant_reseller_invoices', 'item_details')) {
                    $table->json('item_details')->nullable();
                }
                if (! Schema::hasColumn('tenant_reseller_invoices', 'created_by')) {
                    $table->unsignedBigInteger('created_by')->nullable();
                }
                if (! Schema::hasColumn('tenant_reseller_invoices', 'billing_cycle_key')) {
                    $table->string('billing_cycle_key', 100)->nullable()->unique();
                }
                foreach (['billed_users_count', 'billed_sms_count'] as $column) {
                    if (! Schema::hasColumn('tenant_reseller_invoices', $column)) {
                        $table->unsignedInteger($column)->nullable();
                    }
                }
            });
            if (Schema::hasColumn('tenant_reseller_invoices', 'total_amount')) {
                DB::table('tenant_reseller_invoices')->whereNull('amount')->update(['amount' => DB::raw('total_amount')]);
            }
            Schema::table('tenant_reseller_invoices', function (Blueprint $table): void {
                $table->string('payment_status', 20)->default('UNPAID')->change();
            });
            DB::table('tenant_reseller_invoices')->whereNotNull('payment_status')
                ->update(['payment_status' => DB::raw('UPPER(payment_status)')]);
        }
    }

    public function down(): void
    {
        // Additive reconciliation preserves historical billing data.
    }
};
