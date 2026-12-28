<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_staff_salary_profiles')) {
            Schema::create('tenant_staff_salary_profiles', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->decimal('basic_salary', 12, 2)->default(0);
                $table->decimal('monthly_allowance', 12, 2)->default(0);
                $table->date('joining_date')->nullable();
                $table->string('payment_method', 30)->default('CASH');
                $table->string('payment_account', 100)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['tenant_id', 'user_id'], 'tssp_tenant_user_unique');
            });
        }

        if (! Schema::hasTable('tenant_staff_advances')) {
            Schema::create('tenant_staff_advances', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('voucher_no', 50)->nullable()->index();
                $table->decimal('amount', 12, 2);
                $table->date('advance_date');
                $table->string('payment_method', 30)->default('CASH');
                $table->string('reason', 255)->nullable();
                $table->string('status', 20)->default('pending'); // pending, deducted
                $table->unsignedBigInteger('deducted_payroll_id')->nullable()->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'user_id', 'status'], 'tsa_tenant_user_status_idx');
            });
        }

        if (! Schema::hasTable('tenant_staff_payrolls')) {
            Schema::create('tenant_staff_payrolls', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('salary_month', 7); // YYYY-MM
                $table->string('voucher_no', 50)->nullable()->index();
                $table->decimal('basic_salary', 12, 2)->default(0);
                $table->decimal('allowance', 12, 2)->default(0);
                $table->decimal('commission_bonus', 12, 2)->default(0);
                $table->decimal('advance_deduction', 12, 2)->default(0);
                $table->decimal('other_deduction', 12, 2)->default(0);
                $table->decimal('net_payable', 12, 2)->default(0);
                $table->decimal('paid_amount', 12, 2)->default(0);
                $table->decimal('due_amount', 12, 2)->default(0);
                $table->string('payment_method', 30)->default('CASH');
                $table->string('status', 20)->default('unpaid'); // unpaid, partial, paid
                $table->dateTime('paid_at')->nullable();
                $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('notes', 500)->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'user_id', 'salary_month'], 'tsp_tenant_user_month_unique');
                $table->index(['tenant_id', 'salary_month', 'status'], 'tsp_tenant_month_status_idx');
            });
        }

        // Hide Upstream Bill and Staff Salary from manual expense dropdowns to prevent double entries.
        // All historical transactions remain completely untouched.
        if (Schema::hasTable('tenant_expense_categories')) {
            DB::table('tenant_expense_categories')
                ->whereRaw('LOWER(type) = ?', ['expense'])
                ->whereIn('name', ['Upstream Bill', 'Staff Salary', 'Staff Salary & Allowances'])
                ->update(['is_active' => false, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_staff_payrolls');
        Schema::dropIfExists('tenant_staff_advances');
        Schema::dropIfExists('tenant_staff_salary_profiles');
    }
};
