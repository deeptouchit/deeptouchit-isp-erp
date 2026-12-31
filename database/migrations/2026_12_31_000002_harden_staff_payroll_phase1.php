<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_staff_payroll_payments')) {
            Schema::create('tenant_staff_payroll_payments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('payroll_id')->constrained('tenant_staff_payrolls')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('voucher_no', 50)->nullable();
                $table->decimal('amount', 12, 2);
                $table->date('payment_date');
                $table->string('payment_method', 30)->default('CASH');
                $table->string('reference_no', 100)->nullable();
                $table->string('notes', 500)->nullable();
                $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['tenant_id', 'voucher_no'], 'tspp_tenant_voucher_unique');
                $table->index(['tenant_id', 'payment_date'], 'tspp_tenant_date_idx');
                $table->index(['payroll_id', 'payment_date'], 'tspp_payroll_date_idx');
            });
        }

        Schema::table('tenant_staff_advances', function (Blueprint $table): void {
            if (! Schema::hasColumn('tenant_staff_advances', 'deducted_amount')) {
                $table->decimal('deducted_amount', 12, 2)->default(0)->after('amount');
            }
            if (! Schema::hasColumn('tenant_staff_advances', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        Schema::table('tenant_staff_payrolls', function (Blueprint $table): void {
            if (! Schema::hasColumn('tenant_staff_payrolls', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // Backfill deducted_amount for already deducted advances.
        if (Schema::hasTable('tenant_staff_advances') && Schema::hasColumn('tenant_staff_advances', 'deducted_amount')) {
            DB::table('tenant_staff_advances')
                ->where('status', 'deducted')
                ->where('deducted_amount', '<=', 0)
                ->update(['deducted_amount' => DB::raw('amount')]);
        }

        // Backfill existing paid payroll rows into payment ledger (once, only when empty).
        if (Schema::hasTable('tenant_staff_payrolls') && Schema::hasTable('tenant_staff_payroll_payments')) {
            $paidPayrolls = DB::table('tenant_staff_payrolls')
                ->where('paid_amount', '>', 0)
                ->get();

            foreach ($paidPayrolls as $p) {
                $hasPayment = DB::table('tenant_staff_payroll_payments')
                    ->where('payroll_id', $p->id)
                    ->exists();
                if ($hasPayment) {
                    continue;
                }

                $paymentDate = $p->paid_at ? date('Y-m-d', strtotime((string) $p->paid_at)) : date('Y-m-d');
                DB::table('tenant_staff_payroll_payments')->insert([
                    'tenant_id' => $p->tenant_id,
                    'payroll_id' => $p->id,
                    'user_id' => $p->user_id,
                    'voucher_no' => ($p->voucher_no ?: ('SAL-' . $p->id)) . '-P1',
                    'amount' => $p->paid_amount,
                    'payment_date' => $paymentDate,
                    'payment_method' => $p->payment_method ?: 'CASH',
                    'reference_no' => null,
                    'notes' => $p->notes,
                    'paid_by' => $p->paid_by,
                    'created_at' => $p->paid_at ?: $p->created_at ?: now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_staff_payroll_payments');

        Schema::table('tenant_staff_advances', function (Blueprint $table): void {
            if (Schema::hasColumn('tenant_staff_advances', 'deducted_amount')) {
                $table->dropColumn('deducted_amount');
            }
            if (Schema::hasColumn('tenant_staff_advances', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        Schema::table('tenant_staff_payrolls', function (Blueprint $table): void {
            if (Schema::hasColumn('tenant_staff_payrolls', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};
