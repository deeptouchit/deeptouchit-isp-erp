<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_customer_invoices')) {
            Schema::table('tenant_customer_invoices', function (Blueprint $table): void {
                if (! Schema::hasColumn('tenant_customer_invoices', 'service_period_start')) {
                    $table->date('service_period_start')->nullable()->after('billing_month');
                }
                if (! Schema::hasColumn('tenant_customer_invoices', 'service_period_end')) {
                    $table->date('service_period_end')->nullable()->after('service_period_start');
                }
                if (! Schema::hasColumn('tenant_customer_invoices', 'invoice_type')) {
                    $table->string('invoice_type', 30)->nullable()->after('service_period_end');
                }
                if (! Schema::hasColumn('tenant_customer_invoices', 'non_payable_reason')) {
                    $table->string('non_payable_reason', 255)->nullable()->after('invoice_type');
                }
                if (! Schema::hasColumn('tenant_customer_invoices', 'non_payable_at')) {
                    $table->timestamp('non_payable_at')->nullable()->after('non_payable_reason');
                }
                if (! Schema::hasColumn('tenant_customer_invoices', 'source_invoice_id')) {
                    $table->foreignId('source_invoice_id')->nullable()->after('non_payable_at')->constrained('tenant_customer_invoices')->nullOnDelete();
                }
                if (! Schema::hasColumn('tenant_customer_invoices', 'period_sequence')) {
                    $table->unsignedSmallInteger('period_sequence')->nullable()->after('source_invoice_id');
                }
                if (! Schema::hasIndex('tenant_customer_invoices', 'customer_invoice_service_period_idx')) {
                    $table->index(['tenant_id', 'customer_id', 'service_period_start', 'service_period_end'], 'customer_invoice_service_period_idx');
                }
                if (! Schema::hasIndex('tenant_customer_invoices', 'customer_invoice_lifecycle_idx')) {
                    $table->index(['tenant_id', 'invoice_type', 'status'], 'customer_invoice_lifecycle_idx');
                }
            });
        }

        if (Schema::hasTable('tenant_customer_payments')) {
            Schema::table('tenant_customer_payments', function (Blueprint $table): void {
                if (! Schema::hasColumn('tenant_customer_payments', 'payment_mode')) {
                    $table->string('payment_mode', 30)->nullable()->after('payment_method');
                }
                if (! Schema::hasColumn('tenant_customer_payments', 'allocation_status')) {
                    $table->string('allocation_status', 20)->nullable()->after('payment_mode');
                }
                if (! Schema::hasIndex('tenant_customer_payments', 'customer_payment_mode_idx')) {
                    $table->index(['tenant_id', 'payment_mode', 'allocation_status'], 'customer_payment_mode_idx');
                }
            });
        }

        if (Schema::hasTable('tenant_customer_payment_allocations')) {
            Schema::table('tenant_customer_payment_allocations', function (Blueprint $table): void {
                if (! Schema::hasColumn('tenant_customer_payment_allocations', 'allocation_type')) {
                    $table->string('allocation_type', 20)->nullable()->after('discount');
                }
                if (! Schema::hasColumn('tenant_customer_payment_allocations', 'service_period_start')) {
                    $table->date('service_period_start')->nullable()->after('allocation_type');
                }
                if (! Schema::hasColumn('tenant_customer_payment_allocations', 'service_period_end')) {
                    $table->date('service_period_end')->nullable()->after('service_period_start');
                }
                if (! Schema::hasColumn('tenant_customer_payment_allocations', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->after('service_period_end')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasIndex('tenant_customer_payment_allocations', 'customer_allocation_type_idx')) {
                    $table->index(['tenant_id', 'allocation_type'], 'customer_allocation_type_idx');
                }
            });
        }
    }

    public function down(): void
    {
        // Non-destructive compatibility migration; rollback is handled by a reviewed follow-up migration.
    }
};
