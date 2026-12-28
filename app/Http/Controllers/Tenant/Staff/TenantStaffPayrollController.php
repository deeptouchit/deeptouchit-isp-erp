<?php

namespace App\Http\Controllers\Tenant\Staff;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Models\TenantStaffAdvance;
use App\Models\TenantStaffPayroll;
use App\Models\TenantStaffSalaryProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TenantStaffPayrollController extends Controller
{
    private function getTenant(): Tenant
    {
        $user = Auth::user();
        $tenant = $user?->tenant;
        if (! $tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }

        return $tenant ?? abort(403, __('No active tenant found.'));
    }

    private function eligibleStaffQuery(int $tenantId)
    {
        return User::query()
            ->where('tenant_id', $tenantId)
            ->whereNull('reseller_id')
            ->where(function ($q): void {
                $q->whereNull('role')->orWhereNotIn('role', ['owner', 'super_admin']);
            });
    }

    public function index(Request $request): View
    {
        $tenant = $this->getTenant();
        $selectedMonth = (string) $request->input('month', Carbon::now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $selectedMonth = Carbon::now()->format('Y-m');
        }
        $statusFilter = strtolower((string) $request->input('status', 'all'));
        $search = trim((string) $request->input('search', ''));

        $staffList = $this->eligibleStaffQuery($tenant->id)
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'designation', 'phone', 'status']);

        $profiles = TenantStaffSalaryProfile::where('tenant_id', $tenant->id)
            ->get()
            ->keyBy('user_id');

        $pendingAdvancesByUser = TenantStaffAdvance::where('tenant_id', $tenant->id)
            ->where('status', 'pending')
            ->selectRaw('user_id, SUM(amount) as total_advance')
            ->groupBy('user_id')
            ->pluck('total_advance', 'user_id');

        $payrollQuery = TenantStaffPayroll::with(['user:id,name,role,designation,phone', 'payer:id,name'])
            ->where('tenant_id', $tenant->id)
            ->where('salary_month', $selectedMonth);

        if (in_array($statusFilter, ['unpaid', 'partial', 'paid'], true)) {
            $payrollQuery->where('status', $statusFilter);
        }

        if ($search !== '') {
            $payrollQuery->where(function ($q) use ($search): void {
                $q->where('voucher_no', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
            });
        }

        $payrolls = $payrollQuery->orderBy('id', 'desc')->get();

        $allMonthPayrolls = TenantStaffPayroll::where('tenant_id', $tenant->id)
            ->where('salary_month', $selectedMonth)
            ->get();

        $stats = [
            'staff_count' => $staffList->where('status', 'active')->count(),
            'total_net' => (float) $allMonthPayrolls->sum('net_payable'),
            'total_paid' => (float) $allMonthPayrolls->sum('paid_amount'),
            'total_due' => (float) $allMonthPayrolls->sum('due_amount'),
            'total_advance_deducted' => (float) $allMonthPayrolls->sum('advance_deduction'),
            'pending_advances' => (float) TenantStaffAdvance::where('tenant_id', $tenant->id)->where('status', 'pending')->sum('amount'),
        ];

        $recentAdvances = TenantStaffAdvance::with(['user:id,name,designation', 'creator:id,name'])
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('advance_date')
            ->orderByDesc('id')
            ->take(20)
            ->get();

        return view('tenant.staff.payroll', compact(
            'tenant',
            'selectedMonth',
            'statusFilter',
            'search',
            'staffList',
            'profiles',
            'pendingAdvancesByUser',
            'payrolls',
            'stats',
            'recentAdvances'
        ));
    }

    public function saveSalaryProfile(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'basic_salary' => 'required|numeric|min:0',
            'monthly_allowance' => 'nullable|numeric|min:0',
            'joining_date' => 'nullable|date',
            'payment_method' => 'required|in:CASH,BKASH,NAGAD,BANK',
            'payment_account' => 'nullable|string|max:100',
        ]);

        $staff = $this->eligibleStaffQuery($tenant->id)->findOrFail($validated['user_id']);

        $profile = TenantStaffSalaryProfile::updateOrCreate(
            ['tenant_id' => $tenant->id, 'user_id' => $staff->id],
            [
                'basic_salary' => $validated['basic_salary'],
                'monthly_allowance' => $validated['monthly_allowance'] ?? 0,
                'joining_date' => $validated['joining_date'] ?? null,
                'payment_method' => $validated['payment_method'],
                'payment_account' => $validated['payment_account'] ?? null,
                'is_active' => true,
            ]
        );

        $this->logActivity($tenant->id, 'staff_salary_profile_updated', "Updated salary profile for {$staff->name} (Basic: {$profile->basic_salary})", $request);

        $msg = __('Salary profile saved for :name.', ['name' => $staff->name]);
        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg, 'profile' => $profile]);
        }

        return back()->with('success', $msg);
    }

    public function generate(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $validated = $request->validate([
            'salary_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $month = $validated['salary_month'];
        $staffMembers = $this->eligibleStaffQuery($tenant->id)->where('status', 'active')->get();
        $profiles = TenantStaffSalaryProfile::where('tenant_id', $tenant->id)->where('is_active', true)->get()->keyBy('user_id');

        $created = 0;

        DB::transaction(function () use ($tenant, $month, $staffMembers, $profiles, &$created): void {
            foreach ($staffMembers as $staff) {
                $profile = $profiles->get($staff->id);
                if (! $profile) {
                    continue;
                }

                $exists = TenantStaffPayroll::where('tenant_id', $tenant->id)
                    ->where('user_id', $staff->id)
                    ->where('salary_month', $month)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $basic = (float) $profile->basic_salary;
                $allowance = (float) $profile->monthly_allowance;
                $gross = $basic + $allowance;

                $pendingAdvances = TenantStaffAdvance::where('tenant_id', $tenant->id)
                    ->where('user_id', $staff->id)
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->get();

                $advanceTotal = (float) $pendingAdvances->sum('amount');
                $advanceDeduction = min($gross, $advanceTotal);
                $netPayable = max(0, $gross - $advanceDeduction);

                $payroll = TenantStaffPayroll::create([
                    'tenant_id' => $tenant->id,
                    'user_id' => $staff->id,
                    'salary_month' => $month,
                    'voucher_no' => TenantStaffPayroll::generateVoucherNo($tenant->id),
                    'basic_salary' => $basic,
                    'allowance' => $allowance,
                    'commission_bonus' => 0,
                    'advance_deduction' => $advanceDeduction,
                    'other_deduction' => 0,
                    'net_payable' => $netPayable,
                    'paid_amount' => 0,
                    'due_amount' => $netPayable,
                    'payment_method' => $profile->payment_method ?: 'CASH',
                    'status' => $netPayable <= 0 ? 'paid' : 'unpaid',
                    'paid_at' => $netPayable <= 0 ? now() : null,
                    'paid_by' => $netPayable <= 0 ? Auth::id() : null,
                ]);

                if ($advanceDeduction > 0 && $advanceTotal <= $gross) {
                    TenantStaffAdvance::whereIn('id', $pendingAdvances->pluck('id'))
                        ->update(['status' => 'deducted', 'deducted_payroll_id' => $payroll->id]);
                }

                $created++;
            }
        });

        $this->logActivity($tenant->id, 'staff_payroll_generated', "Generated {$created} payroll sheets for {$month}", $request);

        $msg = $created > 0
            ? __(':count payroll sheets generated for :month.', ['count' => $created, 'month' => $month])
            : __('No new payroll sheets to generate (set salary profiles first or sheets already exist).');

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg, 'created' => $created]);
        }

        return back()->with($created > 0 ? 'success' : 'info', $msg);
    }

    public function storeAdvance(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'amount' => 'required|numeric|min:0.01',
            'advance_date' => 'required|date',
            'payment_method' => 'required|in:CASH,BKASH,NAGAD,BANK',
            'reason' => 'nullable|string|max:255',
        ]);

        $staff = $this->eligibleStaffQuery($tenant->id)->findOrFail($validated['user_id']);

        $advance = TenantStaffAdvance::create([
            'tenant_id' => $tenant->id,
            'user_id' => $staff->id,
            'voucher_no' => TenantStaffAdvance::generateVoucherNo($tenant->id),
            'amount' => $validated['amount'],
            'advance_date' => $validated['advance_date'],
            'payment_method' => $validated['payment_method'],
            'reason' => $validated['reason'] ?? null,
            'status' => 'pending',
            'created_by' => Auth::id(),
        ]);

        $this->logActivity($tenant->id, 'staff_advance_issued', "Issued advance {$advance->voucher_no} ({$advance->amount}) to {$staff->name}", $request);

        $msg = __('Advance :voucher recorded for :name.', ['voucher' => $advance->voucher_no, 'name' => $staff->name]);
        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg, 'advance' => $advance]);
        }

        return back()->with('success', $msg);
    }

    public function pay(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:CASH,BKASH,NAGAD,BANK',
            'commission_bonus' => 'nullable|numeric|min:0',
            'other_deduction' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            $payroll = TenantStaffPayroll::with('user')
                ->where('tenant_id', $tenant->id)
                ->lockForUpdate()
                ->findOrFail($id);

            $commissionBonus = isset($validated['commission_bonus']) ? (float) $validated['commission_bonus'] : (float) $payroll->commission_bonus;
            $otherDeduction = isset($validated['other_deduction']) ? (float) $validated['other_deduction'] : (float) $payroll->other_deduction;

            $netPayable = max(0, (float) $payroll->basic_salary + (float) $payroll->allowance + $commissionBonus - (float) $payroll->advance_deduction - $otherDeduction);
            $newPaid = min($netPayable, (float) $payroll->paid_amount + (float) $validated['amount']);
            $newDue = max(0, $netPayable - $newPaid);

            $status = $newDue <= 0.009 ? 'paid' : ($newPaid > 0 ? 'partial' : 'unpaid');

            $payroll->update([
                'commission_bonus' => $commissionBonus,
                'other_deduction' => $otherDeduction,
                'net_payable' => $netPayable,
                'paid_amount' => $newPaid,
                'due_amount' => $newDue,
                'payment_method' => $validated['payment_method'],
                'status' => $status,
                'paid_at' => now(),
                'paid_by' => Auth::id(),
                'notes' => $validated['notes'] ?? $payroll->notes,
            ]);

            $this->logActivity($tenant->id, 'staff_salary_paid', "Paid {$validated['amount']} on payroll {$payroll->voucher_no} ({$payroll->user?->name})", $request);

            DB::commit();

            $msg = __('Salary payment recorded for :name (:voucher).', ['name' => $payroll->user?->name ?? __('Staff'), 'voucher' => $payroll->voucher_no]);
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $msg, 'payroll' => $payroll->fresh()]);
            }

            return back()->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    public function payslip(int $id): View
    {
        $tenant = $this->getTenant();
        $payroll = TenantStaffPayroll::with(['user', 'payer'])
            ->where('tenant_id', $tenant->id)
            ->findOrFail($id);

        return view('tenant.staff.payroll_payslip', compact('tenant', 'payroll'));
    }

    private function logActivity(int $tenantId, string $eventType, string $description, Request $request): void
    {
        try {
            TenantActivityLog::create([
                'tenant_id' => $tenantId,
                'actor_type' => 'admin',
                'actor_id' => Auth::id(),
                'actor_name' => Auth::user()?->name ?? 'System',
                'event_type' => $eventType,
                'description' => $description,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (\Throwable) {
            // Non-blocking audit log.
        }
    }
}
