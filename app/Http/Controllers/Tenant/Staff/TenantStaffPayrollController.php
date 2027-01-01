<?php

namespace App\Http\Controllers\Tenant\Staff;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Models\TenantStaffAdvance;
use App\Models\TenantStaffPayroll;
use App\Models\TenantStaffPayrollPayment;
use App\Models\TenantStaffSalaryProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    private function activeResellerId(): ?int
    {
        $resellerId = Auth::user()?->reseller_id;

        return $resellerId !== null ? (int) $resellerId : null;
    }

    private function scopeByUser($query, int $tenantId)
    {
        $resellerId = $this->activeResellerId();

        return $query->whereHas('user', function ($uq) use ($tenantId, $resellerId): void {
            $uq->where('tenant_id', $tenantId);
            if ($resellerId !== null) {
                $uq->where('reseller_id', $resellerId);
            } else {
                $uq->whereNull('reseller_id');
            }
        });
    }

    private function payrollPermissions(): array
    {
        $user = Auth::user();

        return [
            'canView' => (bool) ($user && ($user->hasPermission('staff.payroll_access') || $user->hasPermission('staff.payroll'))),
            'canManage' => (bool) ($user && $user->hasPermission('staff.payroll_manage')),
            'canPay' => (bool) ($user && $user->hasPermission('staff.payroll_pay')),
            'canDelete' => (bool) ($user && $user->hasPermission('staff.payroll_delete')),
            'canExport' => (bool) ($user && $user->hasPermission('staff.payroll_export')),
        ];
    }

    private function eligibleStaffQuery(int $tenantId)
    {
        $resellerId = $this->activeResellerId();

        return User::query()
            ->where('tenant_id', $tenantId)
            ->when(
                $resellerId !== null,
                fn ($q) => $q->where('reseller_id', $resellerId),
                fn ($q) => $q->whereNull('reseller_id')
            )
            ->where(function ($q): void {
                $q->whereNull('role')->orWhereNotIn('role', ['owner', 'super_admin']);
            });
    }

    public function index(Request $request): View
    {
        $tenant = $this->getTenant();
        $payrollPermissions = $this->payrollPermissions();
        $selectedMonth = (string) $request->input('month', Carbon::now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $selectedMonth = Carbon::now()->format('Y-m');
        }
        $statusFilter = strtolower((string) $request->input('status', 'all'));
        $search = trim((string) $request->input('search', ''));
        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [15, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $staffList = $this->eligibleStaffQuery($tenant->id)
            ->orderBy('name')
            ->get(['id', 'staff_id', 'name', 'role', 'designation', 'phone', 'status']);

        $profiles = $this->scopeByUser(TenantStaffSalaryProfile::where('tenant_id', $tenant->id), $tenant->id)
            ->get()
            ->keyBy('user_id');

        $pendingAdvancesByUser = $this->scopeByUser(TenantStaffAdvance::where('tenant_id', $tenant->id), $tenant->id)
            ->where('status', 'pending')
            ->selectRaw('user_id, SUM(GREATEST(0, amount - deducted_amount)) as total_advance')
            ->groupBy('user_id')
            ->pluck('total_advance', 'user_id');

        $staffPresetMap = $payrollPermissions['canManage']
            ? $staffList->mapWithKeys(function ($staff) use ($profiles, $pendingAdvancesByUser): array {
                $prof = $profiles->get($staff->id);

                return [
                    $staff->id => [
                        'basic_salary' => (float) ($prof?->basic_salary ?? 0),
                        'monthly_allowance' => (float) ($prof?->monthly_allowance ?? 0),
                        'pending_advance' => (float) ($pendingAdvancesByUser->get($staff->id) ?? 0),
                        'payment_method' => $prof?->payment_method ?: 'CASH',
                        'status' => $staff->status,
                    ],
                ];
            })
            : collect();

        $payrollQuery = $this->scopeByUser(
            TenantStaffPayroll::with(['user:id,staff_id,name,role,designation,phone', 'payer:id,name'])
                ->where('tenant_id', $tenant->id)
                ->where('salary_month', $selectedMonth),
            $tenant->id
        );

        if (in_array($statusFilter, ['unpaid', 'partial', 'paid'], true)) {
            $payrollQuery->where('status', $statusFilter);
        }

        if ($search !== '') {
            $payrollQuery->where(function ($q) use ($search): void {
                $q->where('voucher_no', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")->orWhere('staff_id', 'like', "%{$search}%"));
            });
        }

        $payrolls = $payrollQuery->orderBy('id', 'desc')->paginate($perPage)->withQueryString();

        $allMonthPayrolls = $this->scopeByUser(
            TenantStaffPayroll::where('tenant_id', $tenant->id)
                ->where('salary_month', $selectedMonth),
            $tenant->id
        )->get();

        $stats = [
            'staff_count' => $staffList->where('status', 'active')->count(),
            'total_net' => (float) $allMonthPayrolls->sum('net_payable'),
            'total_paid' => (float) $allMonthPayrolls->sum('paid_amount'),
            'total_due' => (float) $allMonthPayrolls->sum('due_amount'),
            'total_advance_deducted' => (float) $allMonthPayrolls->sum('advance_deduction'),
            'pending_advances' => (float) $this->scopeByUser(
                TenantStaffAdvance::where('tenant_id', $tenant->id)->where('status', 'pending'),
                $tenant->id
            )->selectRaw('SUM(GREATEST(0, amount - deducted_amount)) as total')->value('total'),
        ];

        $advanceSearch = trim((string) $request->input('adv_search', ''));
        $advanceStatus = strtolower((string) $request->input('adv_status', 'all'));
        $advQuery = $this->scopeByUser(
            TenantStaffAdvance::with(['user:id,name,designation', 'creator:id,name'])
                ->where('tenant_id', $tenant->id),
            $tenant->id
        );
        if (in_array($advanceStatus, ['pending', 'deducted'], true)) {
            $advQuery->where('status', $advanceStatus);
        }
        if ($advanceSearch !== '') {
            $advQuery->where(function ($q) use ($advanceSearch): void {
                $q->where('voucher_no', 'like', "%{$advanceSearch}%")
                    ->orWhere('reason', 'like', "%{$advanceSearch}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$advanceSearch}%"));
            });
        }
        $recentAdvances = $advQuery
            ->orderByDesc('advance_date')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'adv_page')
            ->withQueryString();

        return view('tenant.staff.payroll', compact(
            'tenant',
            'selectedMonth',
            'statusFilter',
            'search',
            'perPage',
            'staffList',
            'profiles',
            'pendingAdvancesByUser',
            'staffPresetMap',
            'payrolls',
            'stats',
            'recentAdvances',
            'advanceSearch',
            'advanceStatus',
            'payrollPermissions'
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
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();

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
                    ->orderBy('advance_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $remainingCapacity = $gross;
                $advanceDeduction = 0.0;
                $deductionPlan = [];

                foreach ($pendingAdvances as $adv) {
                    if ($remainingCapacity <= 0.009) {
                        break;
                    }
                    $advRemaining = max(0.0, round((float) $adv->amount - (float) ($adv->deducted_amount ?? 0), 2));
                    if ($advRemaining <= 0.009) {
                        continue;
                    }
                    $take = min($advRemaining, $remainingCapacity);
                    $advanceDeduction = round($advanceDeduction + $take, 2);
                    $remainingCapacity = round($remainingCapacity - $take, 2);
                    $deductionPlan[] = ['advance' => $adv, 'take' => $take];
                }

                $netPayable = max(0, round($gross - $advanceDeduction, 2));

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

                foreach ($deductionPlan as $row) {
                    $adv = $row['advance'];
                    $newDeducted = round((float) ($adv->deducted_amount ?? 0) + $row['take'], 2);
                    $isFullyDeducted = $newDeducted + 0.009 >= (float) $adv->amount;
                    $adv->update([
                        'deducted_amount' => min((float) $adv->amount, $newDeducted),
                        'status' => $isFullyDeducted ? 'deducted' : 'pending',
                        'deducted_payroll_id' => $payroll->id,
                    ]);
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
        if ($staff->status !== 'active') {
            $err = __('Cannot issue advance to an inactive staff member.');
            return $request->wantsJson() ? response()->json(['success' => false, 'message' => $err], 422) : back()->with('error', $err);
        }

        $advance = DB::transaction(function () use ($tenant, $staff, $validated) {
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();

            return TenantStaffAdvance::create([
                'tenant_id' => $tenant->id,
                'user_id' => $staff->id,
                'voucher_no' => TenantStaffAdvance::generateVoucherNo($tenant->id),
                'amount' => $validated['amount'],
                'deducted_amount' => 0,
                'advance_date' => $validated['advance_date'],
                'payment_method' => $validated['payment_method'],
                'reason' => $validated['reason'] ?? null,
                'status' => 'pending',
                'created_by' => Auth::id(),
            ]);
        });

        $this->logActivity($tenant->id, 'staff_advance_issued', "Issued advance {$advance->voucher_no} ({$advance->amount}) to {$staff->name}", $request);

        $msg = __('Advance :voucher recorded for :name.', ['voucher' => $advance->voucher_no, 'name' => $staff->name]);
        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg, 'advance' => $advance]);
        }

        return back()->with('success', $msg);
    }

    public function updateAdvance(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'amount' => 'required|numeric|min:0.01',
            'advance_date' => 'required|date',
            'payment_method' => 'required|in:CASH,BKASH,NAGAD,BANK',
            'reason' => 'nullable|string|max:255',
        ]);

        $advance = $this->scopeByUser(TenantStaffAdvance::where('tenant_id', $tenant->id), $tenant->id)->findOrFail($id);
        if ($advance->status === 'deducted' || (float) ($advance->deducted_amount ?? 0) > 0) {
            $err = __('Cannot edit an advance that has already been deducted from payroll.');
            return $request->wantsJson() ? response()->json(['success' => false, 'message' => $err], 422) : back()->with('error', $err);
        }

        $staff = $this->eligibleStaffQuery($tenant->id)->findOrFail($validated['user_id']);

        $advance->update([
            'user_id' => $staff->id,
            'amount' => $validated['amount'],
            'advance_date' => $validated['advance_date'],
            'payment_method' => $validated['payment_method'],
            'reason' => $validated['reason'] ?? null,
        ]);

        $this->logActivity($tenant->id, 'staff_advance_updated', "Updated advance {$advance->voucher_no} ({$advance->amount}) for {$staff->name}", $request);

        $msg = __('Advance :voucher updated.', ['voucher' => $advance->voucher_no]);
        return $request->wantsJson() ? response()->json(['success' => true, 'message' => $msg, 'advance' => $advance->fresh()]) : back()->with('success', $msg);
    }

    public function destroyAdvance(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $advance = $this->scopeByUser(TenantStaffAdvance::where('tenant_id', $tenant->id), $tenant->id)->findOrFail($id);
        if ($advance->status === 'deducted' || (float) ($advance->deducted_amount ?? 0) > 0) {
            $err = __('Cannot delete an advance that has already been deducted from payroll.');
            return $request->wantsJson() ? response()->json(['success' => false, 'message' => $err], 422) : back()->with('error', $err);
        }

        $voucher = $advance->voucher_no;
        $advance->delete();

        $this->logActivity($tenant->id, 'staff_advance_deleted', "Deleted advance {$voucher}", $request);

        $msg = __('Advance :voucher deleted.', ['voucher' => $voucher]);
        return $request->wantsJson() ? response()->json(['success' => true, 'message' => $msg]) : back()->with('success', $msg);
    }

    public function storePayroll(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'salary_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'basic_salary' => 'required|numeric|min:0',
            'allowance' => 'nullable|numeric|min:0',
            'commission_bonus' => 'nullable|numeric|min:0',
            'advance_deduction' => 'nullable|numeric|min:0',
            'other_deduction' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_date' => 'nullable|date',
            'payment_method' => 'required|in:CASH,BKASH,NAGAD,BANK',
            'notes' => 'nullable|string|max:500',
        ]);

        $staff = $this->eligibleStaffQuery($tenant->id)->findOrFail($validated['user_id']);
        $exists = TenantStaffPayroll::where('tenant_id', $tenant->id)
            ->where('user_id', $staff->id)
            ->where('salary_month', $validated['salary_month'])
            ->exists();

        if ($exists) {
            $err = __('A payroll sheet already exists for this staff member and month.');
            return $request->wantsJson() ? response()->json(['success' => false, 'message' => $err], 422) : back()->with('error', $err);
        }

        $basic = (float) $validated['basic_salary'];
        $allowance = (float) ($validated['allowance'] ?? 0);
        $bonus = (float) ($validated['commission_bonus'] ?? 0);
        $advDeduct = (float) ($validated['advance_deduction'] ?? 0);
        $otherDeduct = (float) ($validated['other_deduction'] ?? 0);
        $net = max(0, round($basic + $allowance + $bonus - $advDeduct - $otherDeduct, 2));
        $paid = round((float) ($validated['paid_amount'] ?? 0), 2);
        if ($paid > $net + 0.009) {
            $err = __('Paid amount cannot exceed net payable amount.');
            return $request->wantsJson() ? response()->json(['success' => false, 'message' => $err, 'errors' => ['paid_amount' => [$err]]], 422) : back()->withErrors(['paid_amount' => $err])->withInput();
        }
        $due = max(0, round($net - $paid, 2));
        $status = $due <= 0.009 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');
        $paymentDate = $validated['payment_date'] ?? Carbon::today()->toDateString();

        $payroll = DB::transaction(function () use ($tenant, $staff, $validated, $basic, $allowance, $bonus, $advDeduct, $otherDeduct, $net, $paid, $due, $status, $paymentDate) {
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();

            $payroll = TenantStaffPayroll::create([
                'tenant_id' => $tenant->id,
                'user_id' => $staff->id,
                'salary_month' => $validated['salary_month'],
                'voucher_no' => TenantStaffPayroll::generateVoucherNo($tenant->id),
                'basic_salary' => $basic,
                'allowance' => $allowance,
                'commission_bonus' => $bonus,
                'advance_deduction' => $advDeduct,
                'other_deduction' => $otherDeduct,
                'net_payable' => $net,
                'paid_amount' => $paid,
                'due_amount' => $due,
                'payment_method' => $validated['payment_method'],
                'status' => $status,
                'paid_at' => $paid > 0 ? Carbon::parse($paymentDate) : null,
                'paid_by' => $paid > 0 ? Auth::id() : null,
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($paid > 0) {
                TenantStaffPayrollPayment::create([
                    'tenant_id' => $tenant->id,
                    'payroll_id' => $payroll->id,
                    'user_id' => $staff->id,
                    'voucher_no' => TenantStaffPayrollPayment::generateVoucherNo($tenant->id, $payroll->voucher_no),
                    'amount' => $paid,
                    'payment_date' => $paymentDate,
                    'payment_method' => $validated['payment_method'],
                    'notes' => $validated['notes'] ?? null,
                    'paid_by' => Auth::id(),
                ]);
            }

            return $payroll;
        });

        $this->logActivity($tenant->id, 'staff_payroll_created', "Manually created payroll {$payroll->voucher_no} for {$staff->name} ({$validated['salary_month']})", $request);

        $msg = __('Payroll sheet created for :name (:voucher).', ['name' => $staff->name, 'voucher' => $payroll->voucher_no]);
        return $request->wantsJson() ? response()->json(['success' => true, 'message' => $msg, 'payroll' => $payroll]) : back()->with('success', $msg);
    }

    public function updatePayroll(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $validated = $request->validate([
            'basic_salary' => 'required|numeric|min:0',
            'allowance' => 'nullable|numeric|min:0',
            'commission_bonus' => 'nullable|numeric|min:0',
            'advance_deduction' => 'nullable|numeric|min:0',
            'other_deduction' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:CASH,BKASH,NAGAD,BANK',
            'notes' => 'nullable|string|max:500',
        ]);

        $payroll = $this->scopeByUser(TenantStaffPayroll::with('user')->where('tenant_id', $tenant->id), $tenant->id)->findOrFail($id);

        $basic = (float) $validated['basic_salary'];
        $allowance = (float) ($validated['allowance'] ?? 0);
        $bonus = (float) ($validated['commission_bonus'] ?? 0);
        $advDeduct = (float) ($validated['advance_deduction'] ?? 0);
        $otherDeduct = (float) ($validated['other_deduction'] ?? 0);
        $net = max(0, round($basic + $allowance + $bonus - $advDeduct - $otherDeduct, 2));
        $alreadyPaid = round((float) $payroll->paid_amount, 2);
        if ($alreadyPaid > 0 && $net + 0.009 < $alreadyPaid) {
            $err = __('Net payable cannot be reduced below the already paid amount.');
            return $request->wantsJson() ? response()->json(['success' => false, 'message' => $err], 422) : back()->with('error', $err);
        }
        $paid = $alreadyPaid;
        $due = max(0, round($net - $paid, 2));
        $status = $due <= 0.009 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');

        $payroll->update([
            'basic_salary' => $basic,
            'allowance' => $allowance,
            'commission_bonus' => $bonus,
            'advance_deduction' => $advDeduct,
            'other_deduction' => $otherDeduct,
            'net_payable' => $net,
            'paid_amount' => $paid,
            'due_amount' => $due,
            'payment_method' => $validated['payment_method'],
            'status' => $status,
            'paid_at' => $paid > 0 ? ($payroll->paid_at ?? now()) : null,
            'paid_by' => $paid > 0 ? ($payroll->paid_by ?? Auth::id()) : null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->logActivity($tenant->id, 'staff_payroll_updated', "Updated payroll {$payroll->voucher_no} ({$payroll->user?->name})", $request);

        $msg = __('Payroll :voucher updated.', ['voucher' => $payroll->voucher_no]);
        return $request->wantsJson() ? response()->json(['success' => true, 'message' => $msg, 'payroll' => $payroll->fresh()]) : back()->with('success', $msg);
    }

    public function destroyPayroll(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $payroll = $this->scopeByUser(TenantStaffPayroll::where('tenant_id', $tenant->id), $tenant->id)->findOrFail($id);
        if ((float) $payroll->paid_amount > 0) {
            $err = __('Cannot delete a payroll sheet that already has payments recorded.');
            return $request->wantsJson() ? response()->json(['success' => false, 'message' => $err], 422) : back()->with('error', $err);
        }

        DB::transaction(function () use ($tenant, $payroll): void {
            // Restore any advances linked to this payroll back to pending
            TenantStaffAdvance::where('tenant_id', $tenant->id)
                ->where('deducted_payroll_id', $payroll->id)
                ->update(['status' => 'pending', 'deducted_amount' => 0, 'deducted_payroll_id' => null]);

            $payroll->delete();
        });

        $this->logActivity($tenant->id, 'staff_payroll_deleted', "Deleted payroll {$payroll->voucher_no}", $request);

        $msg = __('Payroll :voucher deleted.', ['voucher' => $payroll->voucher_no]);
        return $request->wantsJson() ? response()->json(['success' => true, 'message' => $msg]) : back()->with('success', $msg);
    }

    public function pay(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'nullable|date',
            'payment_method' => 'required|in:CASH,BKASH,NAGAD,BANK',
            'reference_no' => 'nullable|string|max:100',
            'commission_bonus' => 'nullable|numeric|min:0',
            'other_deduction' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $paymentDate = $validated['payment_date'] ?? Carbon::today()->toDateString();

        DB::beginTransaction();
        try {
            $payroll = $this->scopeByUser(
                TenantStaffPayroll::with('user')
                    ->where('tenant_id', $tenant->id)
                    ->lockForUpdate(),
                $tenant->id
            )->findOrFail($id);

            $commissionBonus = isset($validated['commission_bonus']) ? (float) $validated['commission_bonus'] : (float) $payroll->commission_bonus;
            $otherDeduction = isset($validated['other_deduction']) ? (float) $validated['other_deduction'] : (float) $payroll->other_deduction;

            $netPayable = max(0, round((float) $payroll->basic_salary + (float) $payroll->allowance + $commissionBonus - (float) $payroll->advance_deduction - $otherDeduction, 2));
            $currentDue = max(0, round($netPayable - (float) $payroll->paid_amount, 2));
            $payAmount = round((float) $validated['amount'], 2);

            if ($payAmount > $currentDue + 0.009) {
                DB::rollBack();
                $err = __('Payment amount cannot exceed the due amount (:due).', ['due' => number_format($currentDue, 2)]);
                return $request->wantsJson()
                    ? response()->json(['success' => false, 'message' => $err, 'errors' => ['amount' => [$err]]], 422)
                    : back()->withErrors(['amount' => $err])->withInput();
            }

            $newPaid = round((float) $payroll->paid_amount + $payAmount, 2);
            $newDue = max(0, round($netPayable - $newPaid, 2));
            $status = $newDue <= 0.009 ? 'paid' : ($newPaid > 0 ? 'partial' : 'unpaid');

            $payment = TenantStaffPayrollPayment::create([
                'tenant_id' => $tenant->id,
                'payroll_id' => $payroll->id,
                'user_id' => $payroll->user_id,
                'voucher_no' => TenantStaffPayrollPayment::generateVoucherNo($tenant->id, $payroll->voucher_no),
                'amount' => $payAmount,
                'payment_date' => $paymentDate,
                'payment_method' => $validated['payment_method'],
                'reference_no' => $validated['reference_no'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'paid_by' => Auth::id(),
            ]);

            $payroll->update([
                'commission_bonus' => $commissionBonus,
                'other_deduction' => $otherDeduction,
                'net_payable' => $netPayable,
                'paid_amount' => $newPaid,
                'due_amount' => $newDue,
                'payment_method' => $validated['payment_method'],
                'status' => $status,
                'paid_at' => Carbon::parse($paymentDate),
                'paid_by' => Auth::id(),
                'notes' => $validated['notes'] ?? $payroll->notes,
            ]);

            $this->logActivity($tenant->id, 'staff_salary_paid', "Paid {$payAmount} ({$payment->voucher_no}) on payroll {$payroll->voucher_no} ({$payroll->user?->name})", $request);

            DB::commit();

            $msg = __('Salary payment recorded for :name (:voucher).', ['name' => $payroll->user?->name ?? __('Staff'), 'voucher' => $payment->voucher_no]);
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $msg, 'payroll' => $payroll->fresh('payments'), 'payment' => $payment]);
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

    public function exportCsv(Request $request): StreamedResponse
    {
        $tenant = $this->getTenant();
        $payrollPermissions = $this->payrollPermissions();
        $selectedMonth = (string) $request->input('month', Carbon::now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $selectedMonth = Carbon::now()->format('Y-m');
        }
        $statusFilter = strtolower((string) $request->input('status', 'all'));
        $search = trim((string) $request->input('search', ''));

        $query = $this->scopeByUser(
            TenantStaffPayroll::with('user:id,staff_id,name,designation,phone')
                ->where('tenant_id', $tenant->id)
                ->where('salary_month', $selectedMonth),
            $tenant->id
        );

        if (in_array($statusFilter, ['unpaid', 'partial', 'paid'], true)) {
            $query->where('status', $statusFilter);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('voucher_no', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
            });
        }

        $rows = $query->orderBy('id', 'asc')->get();
        $fileName = 'staff_payroll_' . $selectedMonth . '.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                __('Voucher'),
                __('Staff ID'),
                __('Staff Name'),
                __('Designation'),
                __('Month'),
                __('Basic Salary'),
                __('Allowance'),
                __('Bonus'),
                __('Advance Deducted'),
                __('Other Deduction'),
                __('Net Payable'),
                __('Paid Amount'),
                __('Due Amount'),
                __('Payment Method'),
                __('Status'),
            ]);
            foreach ($rows as $p) {
                fputcsv($out, [
                    $p->voucher_no,
                    $p->user?->staff_id ?? '',
                    $p->user?->name ?? '',
                    $p->user?->designation ?? '',
                    $p->salary_month,
                    $p->basic_salary,
                    $p->allowance,
                    $p->commission_bonus,
                    $p->advance_deduction,
                    $p->other_deduction,
                    $p->net_payable,
                    $p->paid_amount,
                    $p->due_amount,
                    $p->payment_method,
                    strtoupper($p->status),
                ]);
            }
            fclose($out);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function payslip(int $id): View
    {
        $tenant = $this->getTenant();
        $payroll = $this->scopeByUser(
            TenantStaffPayroll::with(['user:id,staff_id,name,designation,role,phone,email', 'payer:id,name', 'payments.payer:id,name'])
                ->where('tenant_id', $tenant->id),
            $tenant->id
        )->findOrFail($id);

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
