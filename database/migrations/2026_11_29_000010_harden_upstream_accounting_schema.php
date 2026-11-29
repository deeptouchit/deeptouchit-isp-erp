<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_upstream_payments')) {
            Schema::table('tenant_upstream_payments', function (Blueprint $table): void {
                if (! Schema::hasColumn('tenant_upstream_payments', 'voucher_no')) {
                    $table->string('voucher_no', 100)->nullable()->index();
                }
                if (! Schema::hasColumn('tenant_upstream_payments', 'bank_name')) {
                    $table->string('bank_name')->nullable();
                }
                if (! Schema::hasColumn('tenant_upstream_payments', 'cheque_no')) {
                    $table->string('cheque_no', 100)->nullable();
                }
                if (! Schema::hasColumn('tenant_upstream_payments', 'transaction_ref')) {
                    $table->string('transaction_ref', 100)->nullable()->index();
                }
                if (! Schema::hasColumn('tenant_upstream_payments', 'paid_at')) {
                    $table->timestamp('paid_at')->nullable()->index();
                }
                if (! Schema::hasColumn('tenant_upstream_payments', 'receipt_attachment')) {
                    $table->string('receipt_attachment')->nullable();
                }
            });
        }

        if (Schema::hasTable('tenant_upstream_invoices')) {
            Schema::table('tenant_upstream_invoices', function (Blueprint $table): void {
                if (! Schema::hasColumn('tenant_upstream_invoices', 'link_id')) {
                    $table->unsignedBigInteger('link_id')->nullable()->index();
                }
                if (! Schema::hasColumn('tenant_upstream_invoices', 'bandwidth_cost')) {
                    $table->decimal('bandwidth_cost', 12, 2)->default(0);
                }
                if (! Schema::hasColumn('tenant_upstream_invoices', 'transmission_cost')) {
                    $table->decimal('transmission_cost', 12, 2)->default(0);
                }
                if (! Schema::hasColumn('tenant_upstream_invoices', 'vat_tax')) {
                    $table->decimal('vat_tax', 12, 2)->default(0);
                }
                if (! Schema::hasColumn('tenant_upstream_invoices', 'other_charges')) {
                    $table->decimal('other_charges', 12, 2)->default(0);
                }
                if (! Schema::hasColumn('tenant_upstream_invoices', 'payment_status')) {
                    $table->string('payment_status', 20)->default('UNPAID')->index();
                }
                if (! Schema::hasColumn('tenant_upstream_invoices', 'item_breakdown')) {
                    $table->json('item_breakdown')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Keep this migration non-destructive for live accounting data.
    }
};
