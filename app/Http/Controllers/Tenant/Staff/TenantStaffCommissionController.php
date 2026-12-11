<?php

namespace App\Http\Controllers\Tenant\Staff;

use App\Models\TenantCustomerPayment;
use App\Models\TenantReseller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TenantStaffCommissionController extends TenantStaffController
{
    public function commissions(Request $request): View
    {
        $authUser = Auth::user();
        $tenant = $this->getTenant();

        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $search = trim((string) $request->input('search', ''));
        $scopeFilter = $request->input('scope', '');
        $selectedResellerId = $request->input('reseller_id', '');
        $roleFilter = $request->input('role', '');
        $commissionRate = (float) $request->input('rate', 2.5);
        if ($commissionRate < 0 || $commissionRate > 100) {
            $commissionRate = 2.5;
        }

        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [15, 20, 30, 50, 100])) {
            $perPage = 20;
        }

        try {
            $monthCarbon = Carbon::createFromFormat('Y-m', $selectedMonth);
        } catch (\Throwable $e) {
            $selectedMonth = Carbon::now()->format('Y-m');
            $monthCarbon = Carbon::now();
        }
        $monthStart = (clone $monthCarbon)->startOfMonth();
        $monthEnd = (clone $monthCarbon)->endOfMonth();
        $periodLabel = $monthCarbon->locale(app()->getLocale() === 'bn' ? 'bn' : 'en')->translatedFormat('F Y');

        $canManageCommissions = $authUser->hasPermission('staff.commissions_manage')
            || $authUser->hasPermission('staff.edit')
            || $authUser->isOwner()
            || $authUser->isIspAdmin()
            || $authUser->isResellerAdmin();

        $allResellers = TenantReseller::where('tenant_id', $tenant->id)
            ->when($authUser->isResellerUser(), fn ($q) => $q->where('id', (int) ($authUser->reseller_id ?? 0)))
            ->orderBy('name')
            ->get();

        if ($authUser->isResellerUser()) {
            $scopeFilter = 'reseller';
            $selectedResellerId = (string) ($authUser->reseller_id ?? '');
        }

        $query = $this->scopedDirectoryStaffQuery($authUser, $tenant->id, $canManageCommissions || $authUser->hasPermission('staff.commissions'))
            ->with(['reseller']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('staff_id', 'like', "%{$search}%")
                  ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        if ($scopeFilter === 'isp') {
            $query->whereNull('reseller_id');
        } elseif ($scopeFilter === 'reseller') {
            $query->whereNotNull('reseller_id');
        }

        if ($selectedResellerId !== '') {
            $query->where('reseller_id', $selectedResellerId);
        }

        if ($roleFilter !== '') {
            $query->where('role', $roleFilter);
        }

        $allMatchedStaff = (clone $query)->get();
        $staffIds = $allMatchedStaff->pluck('id')->all();

        // Assigned Portfolio Target MRR per staff
        $targetsByStaff = \App\Models\TenantCustomer::where('tenant_id', $tenant->id)
            ->whereIn('assigned_collector_id', $staffIds ?: [0])
            ->whereIn('status', ['active', 'expired', 'due'])
            ->selectRaw('assigned_collector_id, COUNT(*) as assigned_count, COALESCE(SUM(monthly_bill), 0) as target_amount')
            ->groupBy('assigned_collector_id')
            ->get()
            ->keyBy('assigned_collector_id');

        // Actual Month Collections per staff
        $collectionsByStaff = \App\Models\TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->whereIn('collected_by', $staffIds ?: [0])
            ->where('status', '!=', 'void')
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->selectRaw('collected_by, COUNT(*) as receipts_count, COALESCE(SUM(amount), 0) as collected_amount')
            ->groupBy('collected_by')
            ->get()
            ->keyBy('collected_by');

        // Compute 6-Card Global KPI Metrics for matched scope
        $totalStaffCount = $allMatchedStaff->count();
        $totalTargetAmount = (float) $targetsByStaff->sum('target_amount');
        $totalCollectedAmount = (float) $collectionsByStaff->sum('collected_amount');
        $totalReceiptsCount = (int) $collectionsByStaff->sum('receipts_count');
        $avgAchievementRate = $totalTargetAmount > 0 ? round(($totalCollectedAmount / $totalTargetAmount) * 100, 1) : 0.0;
        $totalCommissionAmount = round(($totalCollectedAmount * $commissionRate) / 100, 2);

        $employees = $query->orderBy('name')->paginate($perPage)->withQueryString();

        // Attach computed metrics to paginated items
        $employees->getCollection()->transform(function ($emp) use ($targetsByStaff, $collectionsByStaff, $commissionRate) {
            $tRow = $targetsByStaff->get($emp->id);
            $cRow = $collectionsByStaff->get($emp->id);

            $targetAmt = (float) ($tRow->target_amount ?? 0);
            $assignedCnt = (int) ($tRow->assigned_count ?? 0);
            $collectedAmt = (float) ($cRow->collected_amount ?? 0);
            $receiptsCnt = (int) ($cRow->receipts_count ?? 0);
            $achievePct = $targetAmt > 0 ? round(($collectedAmt / $targetAmt) * 100, 1) : ($collectedAmt > 0 ? 100.0 : 0.0);
            $earnedComm = round(($collectedAmt * $commissionRate) / 100, 2);

            $emp->setAttribute('assigned_customers_count', $assignedCnt);
            $emp->setAttribute('target_amount', $targetAmt);
            $emp->setAttribute('collected_amount', $collectedAmt);
            $emp->setAttribute('receipts_count', $receiptsCnt);
            $emp->setAttribute('achievement_pct', $achievePct);
            $emp->setAttribute('earned_commission', $earnedComm);
            $emp->setAttribute('commission_rate', $commissionRate);

            return $emp;
        });

        $activeMoreCount = ($selectedResellerId !== '' && !$authUser->isResellerUser() ? 1 : 0)
            + ($request->has('rate') && (float) $request->input('rate') !== 2.5 ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.staff.commissions', compact(
            'tenant',
            'employees',
            'allResellers',
            'selectedMonth',
            'periodLabel',
            'search',
            'scopeFilter',
            'selectedResellerId',
            'roleFilter',
            'commissionRate',
            'perPage',
            'totalStaffCount',
            'totalTargetAmount',
            'totalCollectedAmount',
            'totalReceiptsCount',
            'avgAchievementRate',
            'totalCommissionAmount',
            'activeMoreCount',
            'isMoreOpen',
            'currencySymbol'
        ));
    }

    /**
     * Print Staff Commission Payout Statement in a new tab.
     */
    public function printCommissionStatement(Request $request, int $id): View
    {
        $authUser = Auth::user();
        $tenant = $this->getTenant();
        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $commissionRate = (float) $request->input('rate', 2.5);
        if ($commissionRate < 0 || $commissionRate > 100) {
            $commissionRate = 2.5;
        }

        $empQuery = User::where('tenant_id', $tenant->id);
        if ($authUser->isResellerUser()) {
            $empQuery->where('reseller_id', (int) $authUser->reseller_id);
        }
        $emp = $empQuery->findOrFail($id);

        $periodLabel = __('All Time');
        $paymentQuery = \App\Models\TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where('collected_by', $emp->id)
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED', 'rejected', 'REJECTED']);

        if (preg_match('/^\d{4}-(?:0[1-9]|1[0-2])$/', (string) $selectedMonth)) {
            $start = Carbon::createFromFormat('!Y-m', $selectedMonth)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $periodLabel = $start->translatedFormat('F Y');
            $paymentQuery->where(function ($q) use ($start, $end) {
                $q->whereBetween('paid_at', [$start, $end])
                  ->orWhere(function ($sub) use ($start, $end) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$start, $end]);
                  });
            });
        }

        $collectedAmount = (float) $paymentQuery->sum('amount');
        $receiptsCount = (int) $paymentQuery->count();
        $targetAmount = (float) \App\Models\TenantCustomer::where('tenant_id', $tenant->id)
            ->where('assigned_collector_id', $emp->id)
            ->whereIn('status', ['active', 'due'])
            ->sum('monthly_bill');
        $achievePct = $targetAmount > 0 ? round(($collectedAmount / $targetAmount) * 100, 1) : ($collectedAmount > 0 ? 100.0 : 0.0);
        $earnedComm = round(($collectedAmount * $commissionRate) / 100, 2);

        return view('tenant.finance.document_voucher_print', [
            'tenant' => $tenant,
            'doc' => [
                'title' => __('Commission Payout Statement') . ' - ' . $emp->name,
                'print_label' => __('Print Payout Statement'),
                'subtitle' => __('Staff Collection & Commission Statement'),
                'doc_title' => __('Commission Payout Statement'),
                'doc_no' => 'COM-' . str_replace('-', '', (string) $selectedMonth) . '-' . str_pad((string) $emp->id, 3, '0', STR_PAD_LEFT),
                'doc_sub' => __('Period:') . ' ' . $periodLabel,
                'doc_date' => now(),
                'status_label' => $achievePct >= 100 ? __('TARGET ACHIEVED') : __('IN PROGRESS'),
                'status_class' => $achievePct >= 100 ? '' : 'warn',
                'left_title' => __('Staff / Collector'),
                'left_rows' => [
                    ['label' => __('Name'), 'value' => $emp->name],
                    ['label' => __('Role'), 'value' => ucwords(str_replace('_', ' ', (string) $emp->role))],
                    ['label' => __('Phone'), 'value' => $emp->phone ?? '—', 'mono' => true],
                ],
                'right_title' => __('Performance Metrics'),
                'right_rows' => [
                    ['label' => __('Period'), 'value' => $periodLabel],
                    ['label' => __('Total Receipts'), 'value' => number_format($receiptsCount), 'mono' => true],
                    ['label' => __('Achievement'), 'value' => $achievePct . '%', 'mono' => true],
                ],
                'columns' => [
                    ['label' => '#', 'align' => 'ctr'],
                    ['label' => __('Component'), 'align' => ''],
                    ['label' => __('Rate / Count'), 'align' => 'ctr'],
                    ['label' => __('Amount'), 'align' => 'num'],
                ],
                'items' => [
                    [
                        ['value' => '1', 'align' => 'ctr'],
                        ['value' => __('Assigned Portfolio Monthly Target')],
                        ['value' => '—', 'align' => 'ctr'],
                        ['value' => $targetAmount, 'currency' => true, 'align' => 'num'],
                    ],
                    [
                        ['value' => '2', 'align' => 'ctr'],
                        ['value' => __('Verified Bill Collection (:count receipts)', ['count' => $receiptsCount])],
                        ['value' => $achievePct . '%', 'align' => 'ctr'],
                        ['value' => $collectedAmount, 'currency' => true, 'align' => 'num'],
                    ],
                    [
                        ['value' => '3', 'align' => 'ctr'],
                        ['value' => __('Earned Staff Commission')],
                        ['value' => $commissionRate . '%', 'align' => 'ctr'],
                        ['value' => $earnedComm, 'currency' => true, 'align' => 'num', 'style' => 'font-weight:700;color:#047857;'],
                    ],
                ],
                'summary_rows' => [
                    ['label' => __('Total Collected'), 'value' => $collectedAmount, 'currency' => true],
                    ['label' => __('Commission Rate'), 'value' => $commissionRate . '%'],
                    ['label' => __('Net Commission Payable'), 'value' => $earnedComm, 'currency' => true, 'total' => true],
                ],
                'signatures' => [__('Staff / Collector'), __('Accounts / HR'), __('Approved By')],
            ],
        ]);
    }

    /**
     * Store a newly onboarded employee/staff user.
     */
}
