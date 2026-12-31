<?php

namespace App\Http\Controllers\Tenant\Finance;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantCustomerPayment;
use App\Models\TenantExpenseCategory;
use App\Models\TenantExpenseTransaction;
use App\Models\TenantReseller;
use App\Models\TenantResellerInvoice;
use App\Models\TenantStaffAdvance;
use App\Models\TenantStaffPayroll;
use App\Models\TenantStaffPayrollPayment;
use App\Models\TenantUpstreamPayment;
use App\Models\TenantActivityLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantExpenseAccountController extends Controller
{
    /**
     * Get active tenant
     */
    use ScopesResellerAccounts;

    protected function getTenant(): Tenant
    {
        $user = Auth::user();
        if ($this->resellerAccountPortal()) {
            abort_unless($user?->tenant, 403);
            $this->accountReseller($user->tenant);

            return $user->tenant;
        }
        $tenant = $user?->tenant;
        if (!$tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }

        return $tenant ?? abort($user?->tenant_id ? 404 : 403, __('No active tenant found.'));
    }

    /**
     * Display listing of Unified Income & Expense Accounts
     */
    private function expenseRoute(): string
    {
        return 'tenant.finance.expenses';
    }

    public function index(Request $request): View
    {
        return view('tenant.finance.expenses', $this->expenseReport($request));
    }

    private function expenseReport(Request $request): array
    {
        $tenant = $this->getTenant();
        $resellerPortal = $this->resellerAccountPortal();
        $expenseRoute = $this->expenseRoute();

        $allCategories = $this->accountQuery(TenantExpenseCategory::class, $tenant->id)
            ->withCount('transactions')
            ->where('is_active', true)
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        // 1. Transaction Type Filter
        $selectedType = strtoupper((string) $request->input('type', 'all'));
        if (! in_array($selectedType, ['ALL', 'EXPENSE', 'INCOME', 'DIRECT_INCOME', 'CUSTOMER_COLLECTION', 'WHOLESALE'], true)) {
            $selectedType = 'ALL';
        }
        $selectedType = $selectedType === 'ALL' ? 'all' : $selectedType;

        // 2. Category Filter
        $selectedCategory = $request->input('category_id', 'all');
        if ($selectedCategory !== 'all' && (! ctype_digit((string) $selectedCategory)
            || ! $allCategories->contains('id', (int) $selectedCategory))) {
            $selectedCategory = 'all';
        }

        // 3. Payment Method Filter
        $selectedMethod = strtolower((string) $request->input('method', $request->input('payment_method', 'all')));

        // 4. Status Filter
        $selectedStatus = strtoupper((string) $request->input('status', 'all'));
        if (! in_array($selectedStatus, ['ALL', 'DRAFT', 'PENDING', 'APPROVED', 'REJECTED', 'PAID', 'CANCELLED'], true)) {
            $selectedStatus = 'ALL';
        }
        $selectedStatus = $selectedStatus === 'ALL' ? 'all' : $selectedStatus;
        $selectedResellerId = $request->input('reseller_id', 'all');
        $allResellers = $resellerPortal
            ? collect()
            : TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get(['id', 'name', 'code']);
        if (! $resellerPortal && $selectedResellerId !== 'all' && $selectedResellerId !== 'direct'
            && (! ctype_digit((string) $selectedResellerId)
                || ! $allResellers->contains('id', (int) $selectedResellerId))) {
            $selectedResellerId = 'all';
        }

        // 5. Period, Month, Year & Date Range Filter (defaults to current month & year)
        $period = $request->input('period', '');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $currentMonthNum = Carbon::now()->format('m');
        $currentYearNum = Carbon::now()->format('Y');
        $selectedMonthNum = $request->has('month') ? (string) $request->input('month') : $currentMonthNum;
        $selectedYear = $request->has('year') ? (string) $request->input('year') : $currentYearNum;
        $selectedMonth = $selectedMonthNum;
        $minExpenseYear = (int) (TenantExpenseTransaction::where('tenant_id', $tenant->id)
            ->min(DB::raw('YEAR(transaction_date)')) ?: $currentYearNum);
        $availableYears = range((int) $currentYearNum, min($minExpenseYear, (int) $currentYearNum));

        if (!empty($dateFrom) || !empty($dateTo)) {
            // Explicit custom date_from / date_to takes priority
        } elseif (!empty($period) && $period !== 'custom' && $period !== 'all') {
            switch ($period) {
                case 'today':
                    $dateFrom = Carbon::today()->toDateString();
                    $dateTo = Carbon::today()->toDateString();
                    break;
                case 'yesterday':
                    $dateFrom = Carbon::yesterday()->toDateString();
                    $dateTo = Carbon::yesterday()->toDateString();
                    break;
                case 'this_week':
                    $dateFrom = Carbon::now()->startOfWeek()->toDateString();
                    $dateTo = Carbon::now()->endOfWeek()->toDateString();
                    break;
                case 'this_month':
                    $dateFrom = Carbon::now()->startOfMonth()->toDateString();
                    $dateTo = Carbon::now()->endOfMonth()->toDateString();
                    break;
                case 'last_month':
                    $dateFrom = Carbon::now()->subMonthNoOverflow()->startOfMonth()->toDateString();
                    $dateTo = Carbon::now()->subMonthNoOverflow()->endOfMonth()->toDateString();
                    break;
            }
        } elseif ($selectedYear !== 'all' && $selectedMonthNum !== 'all') {
            try {
                $monthCarbon = Carbon::createFromDate((int) $selectedYear, (int) $selectedMonthNum, 1);
                $dateFrom = $monthCarbon->copy()->startOfMonth()->toDateString();
                $dateTo = $monthCarbon->copy()->endOfMonth()->toDateString();
            } catch (\Throwable $e) {}
        } elseif ($selectedYear !== 'all' && $selectedMonthNum === 'all') {
            try {
                $yearCarbon = Carbon::createFromDate((int) $selectedYear, 1, 1);
                $dateFrom = $yearCarbon->copy()->startOfYear()->toDateString();
                $dateTo = $yearCarbon->copy()->endOfYear()->toDateString();
            } catch (\Throwable $e) {}
        }

        // 6. Search Bar Filter
        $search = trim($request->input('search', ''));

        // 7. Build Unified Stream for the Master Table (KPI cards computed dynamically from filtered entries below)
        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [15, 20, 50, 100, 250, 500], true)) {
            $perPage = 20;
        }
        $page = (int) $request->input('page', 1);

        $entries = collect();

        // Stream A: Manual Vouchers (Expense & Direct Income)
        $needVouchers = in_array($selectedType, ['all', 'EXPENSE', 'INCOME', 'DIRECT_INCOME']);
        if ($needVouchers) {
            $vQ = $this->accountQuery(TenantExpenseTransaction::class, $tenant->id)
                ->with(['category', 'creator', 'approver']);
            if ($selectedType === 'EXPENSE') $vQ->where('type', 'EXPENSE');
            if (in_array($selectedType, ['INCOME', 'DIRECT_INCOME'], true)) $vQ->where('type', 'INCOME');
            if ($selectedCategory !== 'all') $vQ->where('category_id', (int) $selectedCategory);
            if ($selectedMethod !== 'all') $vQ->where('payment_method', strtoupper($selectedMethod));
            if ($selectedStatus !== 'all') $vQ->where('status', strtoupper($selectedStatus));
            if ($dateFrom) $vQ->whereDate('transaction_date', '>=', $dateFrom);
            if ($dateTo) $vQ->whereDate('transaction_date', '<=', $dateTo);
            if ($selectedResellerId === 'direct') {
                $vQ->whereNull('reseller_id');
            } elseif ($selectedResellerId !== 'all' && $selectedResellerId !== '') {
                $vQ->where('reseller_id', (int) $selectedResellerId);
            }
            if ($search) {
                $vQ->where(function ($q) use ($search) {
                    $q->where('voucher_no', 'like', "%{$search}%")
                      ->orWhere('title', 'like', "%{$search}%")
                      ->orWhere('payee_payer', 'like', "%{$search}%")
                      ->orWhere('reference_no', 'like', "%{$search}%")
                      ->orWhereHas('category', fn($cq) => $cq->where('name', 'like', "%{$search}%"));
                });
            }

            foreach ($vQ->get() as $v) {
                $isExp = strtoupper($v->type) === 'EXPENSE';
                $entries->push((object)[
                    'id' => $v->id,
                    'raw_id' => $v->id,
                    'source' => 'voucher',
                    'voucher_no' => $v->voucher_no,
                    'type' => $v->type,
                    'category_name' => $v->category?->name ?? ($isExp ? __('Operational Expense') : __('Direct Income')),
                    'title' => $v->title . ($v->payee_payer ? ' (' . $v->payee_payer . ')' : ''),
                    'amount' => (float) $v->amount,
                    'payment_method' => $v->payment_method,
                    'status' => $v->status,
                    'status_badge' => $v->status_badge,
                    'transaction_date' => $v->transaction_date ? Carbon::parse($v->transaction_date)->format('Y-m-d') : null,
                    'created_at_formatted' => $v->created_at ? $v->created_at->format('d M Y, h:i A') : ($v->transaction_date ? Carbon::parse($v->transaction_date)->format('d M Y') : '—'),
                    'sort_timestamp' => $v->created_at ? $v->created_at->timestamp : ($v->transaction_date ? Carbon::parse($v->transaction_date)->timestamp : 0),
                    'is_voucher' => true,
                    'original' => $v,
                ]);
            }
        }

        // Stream B: Retail Customer Subscription Collections
        $needCustomer = in_array($selectedType, ['all', 'INCOME', 'CUSTOMER_COLLECTION']) && ($selectedCategory === 'all');
        if ($needCustomer) {
            $pQ = $this->accountQuery(TenantCustomerPayment::class, $tenant->id)->with(['customer.package', 'customer.reseller', 'collector', 'reseller', 'invoice'])
                ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED']);
            if ($dateFrom) {
                $pQ->where(function ($q) use ($dateFrom) {
                    $q->whereDate('paid_at', '>=', $dateFrom)
                      ->orWhere(function ($sub) use ($dateFrom) {
                          $sub->whereNull('paid_at')->whereDate('created_at', '>=', $dateFrom);
                      });
                });
            }
            if ($dateTo) {
                $pQ->where(function ($q) use ($dateTo) {
                    $q->whereDate('paid_at', '<=', $dateTo)
                      ->orWhere(function ($sub) use ($dateTo) {
                          $sub->whereNull('paid_at')->whereDate('created_at', '<=', $dateTo);
                      });
                });
            }
            if ($selectedMethod !== 'all') {
                $pQ->whereRaw('LOWER(payment_method) = ?', [strtolower($selectedMethod)]);
            }
            if ($selectedResellerId === 'direct') {
                $pQ->whereNull('reseller_id')->whereHas('customer', fn ($cq) => $cq->whereNull('reseller_id'));
            } elseif ($selectedResellerId !== 'all' && $selectedResellerId !== '') {
                $pQ->where(function ($rq) use ($selectedResellerId) {
                    $rq->where('reseller_id', $selectedResellerId)
                       ->orWhereHas('customer', fn ($cq) => $cq->where('reseller_id', $selectedResellerId));
                });
            }
            if ($search) {
                $pQ->where(function ($q) use ($search) {
                    $q->where('invoice_no', 'like', "%{$search}%")
                      ->orWhere('transaction_id', 'like', "%{$search}%")
                      ->orWhereHas('customer', function ($cq) use ($search) {
                          $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                      });
                });
            }

            $isResellerScope = Auth::user()?->isResellerUser() || Auth::user()?->reseller_id !== null;
            foreach ($pQ->get() as $p) {
                $custName = $p->customer->name ?? __('Customer');
                $pkgName = $p->customer?->package?->name ?? '';
                $desc = __('Monthly Subscription - :customer', ['customer' => $custName]) . ($pkgName ? ' [' . $pkgName . ']' : '') . ($p->billing_month ? ' (' . $p->billing_month . ')' : '');
                $dateObj = $p->paid_at ?? $p->created_at;

                $scopedAmount = $this->resolveScopedCustomerPaymentAmount($p, $isResellerScope);

                $entries->push((object)[
                    'id' => $p->id,
                    'raw_id' => $p->id,
                    'source' => 'customer_payment',
                    'voucher_no' => $p->invoice_no ?: ('REC-' . $p->id),
                    'type' => 'INCOME',
                    'category_name' => __('Customer Subscription'),
                    'title' => $desc,
                    'amount' => $scopedAmount,
                    'payment_method' => strtoupper($p->payment_method ?: 'CASH'),
                    'status' => strtoupper($p->status ?: 'PAID'),
                    'status_badge' => [
                        'label' => __('Paid'),
                        'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'icon' => 'fa-check-circle',
                    ],
                    'transaction_date' => $dateObj ? $dateObj->format('Y-m-d') : null,
                    'sort_timestamp' => $dateObj ? $dateObj->timestamp : 0,
                    'is_voucher' => false,
                    'original' => $p,
                ]);
            }
        }

        // Stream C: Reseller / Sub-ISP Wholesale Collections
        $needWholesale = in_array($selectedType, $resellerPortal ? ['all', 'EXPENSE', 'WHOLESALE'] : ['all', 'INCOME', 'WHOLESALE'], true) && ($selectedCategory === 'all') && $selectedResellerId !== 'direct';
        if ($needWholesale) {
            $wQ = $this->accountQuery(TenantResellerInvoice::class, $tenant->id)->with('reseller')
                ->where('paid_amount', '>', 0)
                ->whereNotIn('payment_status', ['cancelled', 'CANCELLED']);
            if ($selectedResellerId !== 'all' && $selectedResellerId !== '') {
                $wQ->where('reseller_id', (int) $selectedResellerId);
            }
            if ($dateFrom) {
                $wQ->where(function ($q) use ($dateFrom) {
                    $q->whereDate('paid_at', '>=', $dateFrom)
                      ->orWhere(function ($sub) use ($dateFrom) {
                          $sub->whereNull('paid_at')->whereDate('created_at', '>=', $dateFrom);
                      });
                });
            }
            if ($dateTo) {
                $wQ->where(function ($q) use ($dateTo) {
                    $q->whereDate('paid_at', '<=', $dateTo)
                      ->orWhere(function ($sub) use ($dateTo) {
                          $sub->whereNull('paid_at')->whereDate('created_at', '<=', $dateTo);
                      });
                });
            }
            if ($selectedMethod !== 'all') {
                $wQ->whereRaw('LOWER(payment_method) = ?', [strtolower($selectedMethod)]);
            }
            if ($search) {
                $wQ->where(function ($q) use ($search) {
                    $q->where('invoice_no', 'like', "%{$search}%")
                      ->orWhereHas('reseller', fn($rq) => $rq->where('name', 'like', "%{$search}%"));
                });
            }

            foreach ($wQ->get() as $w) {
                $resName = $w->reseller->name ?? __('Sub-ISP Partner');
                $monthStr = $w->billing_month ? (is_string($w->billing_month) ? $w->billing_month : $w->billing_month->translatedFormat('M Y')) : __('Trunk');
                $dateObj = $w->paid_at ?? $w->created_at;

                $entries->push((object)[
                    'id' => $w->id,
                    'raw_id' => $w->id,
                    'source' => 'wholesale',
                    'voucher_no' => $w->invoice_no ?: ('WS-' . $w->id),
                    'type' => $resellerPortal ? 'EXPENSE' : 'INCOME',
                    'category_name' => $resellerPortal ? __('Wholesale Payments') : __('Reseller Wholesale'),
                    'title' => __('Wholesale Bandwidth - :reseller (:period)', ['reseller' => $resName, 'period' => $monthStr]),
                    'amount' => (float) $w->paid_amount,
                    'payment_method' => strtoupper($w->payment_method ?: 'BANK'),
                    'status' => strtoupper($w->payment_status ?: 'PAID'),
                    'status_badge' => [
                        'label' => __('Paid'),
                        'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'icon' => 'fa-check-circle',
                    ],
                    'transaction_date' => $dateObj ? (is_string($dateObj) ? Carbon::parse($dateObj)->format('Y-m-d') : $dateObj->format('Y-m-d')) : null,
                    'sort_timestamp' => $dateObj ? (is_string($dateObj) ? Carbon::parse($dateObj)->timestamp : $dateObj->timestamp) : 0,
                    'is_voucher' => false,
                    'original' => $w,
                ]);
            }
        }

        // Stream D: Upstream Bandwidth & Carrier Disbursements (COGS Expense)
        $isResellerFiltered = $selectedResellerId !== 'all' && $selectedResellerId !== '' && $selectedResellerId !== 'direct';
        $needUpstream = in_array($selectedType, ['all', 'EXPENSE']) && ($selectedCategory === 'all') && !$isResellerFiltered;
        if ($needUpstream) {
            $uQ = $this->accountQuery(TenantUpstreamPayment::class, $tenant->id)->with('provider');
            if ($dateFrom) $uQ->whereDate('paid_at', '>=', $dateFrom);
            if ($dateTo) $uQ->whereDate('paid_at', '<=', $dateTo);
            if ($selectedMethod !== 'all') $uQ->whereRaw('LOWER(payment_method) = ?', [strtolower($selectedMethod)]);
            if ($search) {
                $uQ->where(function ($q) use ($search) {
                    $q->where('voucher_no', 'like', "%{$search}%")
                      ->orWhereHas('provider', fn($pq) => $pq->where('name', 'like', "%{$search}%"));
                });
            }

            foreach ($uQ->get() as $u) {
                $carrierName = $u->provider->name ?? __('Upstream Carrier');
                $dateObj = $u->paid_at ? Carbon::parse($u->paid_at) : $u->created_at;

                $entries->push((object)[
                    'id' => $u->id,
                    'raw_id' => $u->id,
                    'source' => 'upstream_payment',
                    'voucher_no' => $u->voucher_no ?: ('UPV-' . $u->id),
                    'type' => 'EXPENSE',
                    'category_name' => __('Upstream Bandwidth & NTTN'),
                    'title' => $u->cheque_no
                        ? __('Upstream Carrier Payment - :carrier (Cheque: :cheque)', ['carrier' => $carrierName, 'cheque' => $u->cheque_no])
                        : __('Upstream Carrier Payment - :carrier', ['carrier' => $carrierName]),
                    'amount' => (float) $u->amount,
                    'payment_method' => strtoupper($u->payment_method ?: 'BANK'),
                    'status' => 'PAID',
                    'status_badge' => [
                        'label' => __('Paid'),
                        'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'icon' => 'fa-check-circle',
                    ],
                    'transaction_date' => $dateObj ? $dateObj->format('Y-m-d') : null,
                    'sort_timestamp' => $dateObj ? $dateObj->timestamp : 0,
                    'is_voucher' => false,
                    'original' => $u,
                ]);
            }
        }

        // Stream E: Staff Salary Payroll & Advance Disbursements (Auto-Synced Expense)
        $needStaffPayroll = !$resellerPortal && in_array($selectedType, ['all', 'EXPENSE']) && ($selectedCategory === 'all') && !$isResellerFiltered;
        if ($needStaffPayroll && Schema::hasTable('tenant_staff_payroll_payments')) {
            $sppQ = TenantStaffPayrollPayment::with(['user', 'payroll'])
                ->where('tenant_id', $tenant->id)
                ->where('amount', '>', 0);
            if ($dateFrom) $sppQ->whereDate('payment_date', '>=', $dateFrom);
            if ($dateTo) $sppQ->whereDate('payment_date', '<=', $dateTo);
            if ($selectedMethod !== 'all') $sppQ->whereRaw('LOWER(payment_method) = ?', [strtolower($selectedMethod)]);
            if ($search) {
                $sppQ->where(function ($q) use ($search) {
                    $q->where('voucher_no', 'like', "%{$search}%")
                        ->orWhere('reference_no', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                });
            }

            foreach ($sppQ->get() as $spp) {
                $dateObj = $spp->payment_date ? Carbon::parse($spp->payment_date) : $spp->created_at;
                $salaryMonth = $spp->payroll?->salary_month ?? ($dateObj ? $dateObj->format('Y-m') : '');
                $entries->push((object)[
                    'id' => $spp->id,
                    'raw_id' => $spp->payroll_id,
                    'source' => 'staff_payroll',
                    'voucher_no' => $spp->voucher_no ?: ('SAL-' . $spp->payroll_id),
                    'type' => 'EXPENSE',
                    'category_name' => __('Staff Salary'),
                    'title' => __('Salary Payment - :name (:month)', ['name' => $spp->user?->name ?? __('Staff'), 'month' => $salaryMonth]),
                    'amount' => (float) $spp->amount,
                    'payment_method' => strtoupper($spp->payment_method ?: 'CASH'),
                    'status' => strtoupper($spp->payroll?->status ?: 'PAID'),
                    'status_badge' => [
                        'label' => ($spp->payroll?->status ?? 'paid') === 'paid' ? __('Paid') : __('Partial'),
                        'class' => ($spp->payroll?->status ?? 'paid') === 'paid' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200',
                        'icon' => ($spp->payroll?->status ?? 'paid') === 'paid' ? 'fa-check-circle' : 'fa-clock',
                    ],
                    'transaction_date' => $dateObj ? $dateObj->format('Y-m-d') : null,
                    'sort_timestamp' => $spp->created_at ? $spp->created_at->timestamp : ($dateObj ? $dateObj->timestamp : 0),
                    'is_voucher' => false,
                    'original' => $spp,
                ]);
            }
        } elseif ($needStaffPayroll && Schema::hasTable('tenant_staff_payrolls')) {
            $spQ = TenantStaffPayroll::with('user')
                ->where('tenant_id', $tenant->id)
                ->where('paid_amount', '>', 0);
            if ($dateFrom) {
                $spQ->where(function ($q) use ($dateFrom) {
                    $q->whereDate('paid_at', '>=', $dateFrom)
                        ->orWhere(fn ($sub) => $sub->whereNull('paid_at')->whereDate('updated_at', '>=', $dateFrom));
                });
            }
            if ($dateTo) {
                $spQ->where(function ($q) use ($dateTo) {
                    $q->whereDate('paid_at', '<=', $dateTo)
                        ->orWhere(fn ($sub) => $sub->whereNull('paid_at')->whereDate('updated_at', '<=', $dateTo));
                });
            }
            if ($selectedMethod !== 'all') {
                $spQ->whereRaw('LOWER(payment_method) = ?', [strtolower($selectedMethod)]);
            }
            if ($search) {
                $spQ->where(function ($q) use ($search) {
                    $q->where('voucher_no', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                });
            }

            foreach ($spQ->get() as $sp) {
                $dateObj = $sp->paid_at ? Carbon::parse($sp->paid_at) : $sp->updated_at;
                $entries->push((object)[
                    'id' => $sp->id,
                    'raw_id' => $sp->id,
                    'source' => 'staff_payroll',
                    'voucher_no' => $sp->voucher_no ?: ('SAL-' . $sp->id),
                    'type' => 'EXPENSE',
                    'category_name' => __('Staff Salary'),
                    'title' => __('Salary Payment - :name (:month)', ['name' => $sp->user?->name ?? __('Staff'), 'month' => $sp->salary_month]),
                    'amount' => (float) $sp->paid_amount,
                    'payment_method' => strtoupper($sp->payment_method ?: 'CASH'),
                    'status' => strtoupper($sp->status ?: 'PAID'),
                    'status_badge' => [
                        'label' => $sp->status === 'paid' ? __('Paid') : __('Partial'),
                        'class' => $sp->status === 'paid' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200',
                        'icon' => $sp->status === 'paid' ? 'fa-check-circle' : 'fa-clock',
                    ],
                    'transaction_date' => $dateObj ? $dateObj->format('Y-m-d') : null,
                    'sort_timestamp' => $dateObj ? $dateObj->timestamp : 0,
                    'is_voucher' => false,
                    'original' => $sp,
                ]);
            }
        }

        if ($needStaffPayroll && Schema::hasTable('tenant_staff_advances')) {
            $saQ = TenantStaffAdvance::with('user')
                ->where('tenant_id', $tenant->id);
            if ($dateFrom) $saQ->whereDate('advance_date', '>=', $dateFrom);
            if ($dateTo) $saQ->whereDate('advance_date', '<=', $dateTo);
            if ($selectedMethod !== 'all') $saQ->whereRaw('LOWER(payment_method) = ?', [strtolower($selectedMethod)]);
            if ($search) {
                $saQ->where(function ($q) use ($search) {
                    $q->where('voucher_no', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                });
            }

            foreach ($saQ->get() as $sa) {
                $dateObj = $sa->advance_date ? Carbon::parse($sa->advance_date) : $sa->created_at;
                $entries->push((object)[
                    'id' => $sa->id,
                    'raw_id' => $sa->id,
                    'source' => 'staff_advance',
                    'voucher_no' => $sa->voucher_no ?: ('ADV-' . $sa->id),
                    'type' => 'EXPENSE',
                    'category_name' => __('Staff Advance'),
                    'title' => __('Staff Advance - :name', ['name' => $sa->user?->name ?? __('Staff')]) . ($sa->reason ? ' (' . $sa->reason . ')' : ''),
                    'amount' => (float) $sa->amount,
                    'payment_method' => strtoupper($sa->payment_method ?: 'CASH'),
                    'status' => 'PAID',
                    'status_badge' => [
                        'label' => $sa->status === 'deducted' ? __('Deducted') : __('Paid'),
                        'class' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'icon' => 'fa-hand-holding-dollar',
                    ],
                    'transaction_date' => $dateObj ? $dateObj->format('Y-m-d') : null,
                    'sort_timestamp' => $dateObj ? $dateObj->timestamp : 0,
                    'is_voucher' => false,
                    'original' => $sa,
                ]);
            }
        }

        if (empty($dateFrom) && empty($dateTo) && $selectedYear === 'all' && $selectedMonthNum !== 'all') {
            $targetMonthInt = (int) $selectedMonthNum;
            $entries = $entries->filter(function ($e) use ($targetMonthInt) {
                if (empty($e->transaction_date)) {
                    return false;
                }
                try {
                    return Carbon::parse($e->transaction_date)->month === $targetMonthInt;
                } catch (\Throwable $ex) {
                    return false;
                }
            });
        }

        if ($selectedStatus !== 'all' && $selectedStatus !== '') {
            $statusTarget = strtoupper($selectedStatus);
            $entries = $entries->filter(function ($e) use ($statusTarget) {
                $st = strtoupper((string) ($e->status ?? ''));
                if ($statusTarget === 'PAID') {
                    return in_array($st, ['PAID', 'APPROVED', 'COMPLETED'], true);
                }
                if ($statusTarget === 'CANCELLED') {
                    return in_array($st, ['CANCELLED', 'CANCELED', 'REJECTED', 'VOID'], true);
                }
                return $st === $statusTarget;
            });
        }

        // Sort unified stream: newest first
        $sortedEntries = $entries->sortByDesc('sort_timestamp')->values();

        // Calculate 6 Core KPI Summary Cards dynamically from filtered entries
        $totalExpenses = (float) $sortedEntries->where('type', 'EXPENSE')->sum('amount');
        $customerCollections = (float) $sortedEntries->where('source', 'customer_payment')->sum('amount');
        $wholesaleAndDirect = (float) $sortedEntries->whereIn('source', ['wholesale', 'voucher'])->where('type', 'INCOME')->sum('amount');
        $grossTotalIncome = $customerCollections + $wholesaleAndDirect;
        $realNetCashFlow = $grossTotalIncome - $totalExpenses;
        $categoriesCount = $allCategories->count();

        // Paginate using LengthAwarePaginator
        $totalItems = $sortedEntries->count();
        $slice = $sortedEntries->slice(($page - 1) * $perPage, $perPage)->values();
        $vouchers = new LengthAwarePaginator(
            $slice,
            $totalItems,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return compact(
            'resellerPortal',
            'expenseRoute',
            'tenant',
            'currencySymbol',
            'vouchers',
            'sortedEntries',
            'allCategories',
            'allResellers',
            'selectedResellerId',
            'selectedType',
            'selectedCategory',
            'selectedMethod',
            'selectedStatus',
            'period',
            'dateFrom',
            'dateTo',
            'selectedMonth',
            'selectedMonthNum',
            'selectedYear',
            'availableYears',
            'search',
            'perPage',
            'totalExpenses',
            'customerCollections',
            'wholesaleAndDirect',
            'grossTotalIncome',
            'realNetCashFlow',
            'categoriesCount'
        );
    }

    /**
     * Store Expense or Income Voucher
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $user = Auth::user();

        $validated = $request->validate([
            'type' => 'required|in:EXPENSE,INCOME',
            'category_id' => 'required|exists:tenant_expense_categories,id',
            'title' => 'required|string|max:200',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:CASH,BANK,BKASH,NAGAD,CHEQUE,PETTY_CASH',
            'account_name' => 'nullable|string|max:100',
            'payee_payer' => 'nullable|string|max:150',
            'reference_no' => 'nullable|string|max:100',
            'transaction_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $this->accountQuery(TenantExpenseCategory::class, $tenant->id)
            ->where('is_active', true)
            ->whereRaw('UPPER(type) = ?', [$validated['type']])
            ->findOrFail($validated['category_id']);

        DB::beginTransaction();
        try {
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $voucherNo = TenantExpenseTransaction::generateVoucherNo($tenant->id, $validated['type']);

            $voucher = TenantExpenseTransaction::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $this->resellerAccountPortal() ? $this->accountReseller($tenant) : null,
                'category_id' => $validated['category_id'],
                'voucher_no' => $voucherNo,
                'type' => $validated['type'],
                'title' => $validated['title'],
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'account_name' => $validated['account_name'] ?? null,
                'payee_payer' => $validated['payee_payer'] ?? null,
                'reference_no' => $validated['reference_no'] ?? null,
                'transaction_date' => $validated['transaction_date'],
                'status' => 'APPROVED',
                'created_by' => $user?->id,
                'approved_by' => $user?->id,
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->logVoucherActivity(
                $tenant->id,
                $user,
                'expense_voucher_created',
                "Created {$validated['type']} voucher {$voucherNo} ({$validated['amount']}) - {$validated['title']}",
                $request
            );

            DB::commit();

            $currency = $tenant->currency_symbol ?? '৳';
            $amountStr = $currency . number_format($validated['amount'], 2);
            $msg = $validated['type'] === 'INCOME'
                ? __('Income Voucher :voucher (:amount) posted successfully.', ['voucher' => $voucherNo, 'amount' => $amountStr])
                : __('Expense Voucher :voucher (:amount) posted successfully.', ['voucher' => $voucherNo, 'amount' => $amountStr]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'voucher' => $voucher,
                ]);
            }

            return redirect()->route($this->expenseRoute())->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => __('Failed to save voucher: :error', ['error' => $e->getMessage()])], 500);
            }
            return back()->with('error', __('Failed to save voucher: :error', ['error' => $e->getMessage()]));
        }
    }

    /**
     * Update Manual Expense or Income Voucher
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $voucher = $this->accountQuery(TenantExpenseTransaction::class, $tenant->id)->findOrFail($id);

        $validated = $request->validate([
            'type' => 'required|in:EXPENSE,INCOME',
            'category_id' => 'required|exists:tenant_expense_categories,id',
            'title' => 'required|string|max:200',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:CASH,BANK,BKASH,NAGAD,CHEQUE,PETTY_CASH',
            'account_name' => 'nullable|string|max:100',
            'payee_payer' => 'nullable|string|max:150',
            'reference_no' => 'nullable|string|max:100',
            'transaction_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $this->accountQuery(TenantExpenseCategory::class, $tenant->id)
            ->where('is_active', true)
            ->whereRaw('UPPER(type) = ?', [$validated['type']])
            ->findOrFail($validated['category_id']);

        DB::beginTransaction();
        try {
            $voucher->update([
                'category_id' => $validated['category_id'],
                'type' => $validated['type'],
                'title' => $validated['title'],
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'account_name' => $validated['account_name'] ?? null,
                'payee_payer' => $validated['payee_payer'] ?? null,
                'reference_no' => $validated['reference_no'] ?? null,
                'transaction_date' => $validated['transaction_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->logVoucherActivity(
                $tenant->id,
                Auth::user(),
                'expense_voucher_updated',
                "Updated {$validated['type']} voucher {$voucher->voucher_no} ({$validated['amount']}) - {$validated['title']}",
                $request
            );

            DB::commit();

            $currency = $tenant->currency_symbol ?? '৳';
            $amountStr = $currency . number_format($validated['amount'], 2);
            $msg = __('Voucher :voucher (:amount) updated successfully.', ['voucher' => $voucher->voucher_no, 'amount' => $amountStr]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'voucher' => $voucher->fresh('category'),
                ]);
            }

            return redirect()->route($this->expenseRoute())->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => __('Failed to update voucher: :error', ['error' => $e->getMessage()])], 500);
            }
            return back()->with('error', __('Failed to update voucher: :error', ['error' => $e->getMessage()]));
        }
    }

    /**
     * Store new Chart of Accounts Category
     */
    public function storeCategory(Request $request): JsonResponse
    {
        $tenant = $this->getTenant();
        $resellerId = $this->resellerAccountPortal() ? $this->accountReseller($tenant) : null;

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:EXPENSE,INCOME',
            'code' => 'nullable|string|max:30',
            'monthly_budget' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:255',
        ]);

        $cleanName = trim($validated['name']);
        $duplicate = TenantExpenseCategory::query()
            ->where('tenant_id', $tenant->id)
            ->when($resellerId === null, fn ($q) => $q->whereNull('reseller_id'), fn ($q) => $q->where('reseller_id', $resellerId))
            ->whereRaw('UPPER(type) = ?', [$validated['type']])
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)])
            ->exists();

        if ($duplicate) {
            return response()->json([
                'success' => false,
                'message' => __('This account head already exists.'),
                'errors' => ['name' => [__('This account head already exists.')]],
            ], 422);
        }

        $category = TenantExpenseCategory::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $resellerId,
            'name' => $cleanName,
            'type' => $validated['type'],
            'code' => ($validated['code'] ?? null) ?: TenantExpenseCategory::nextCode($tenant->id, $validated['type'], $resellerId),
            'monthly_budget' => $validated['monthly_budget'] ?? 0.00,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => __("Account category ':name' created successfully.", ['name' => $category->name]),
            'category' => $category,
        ]);
    }

    public function updateCategory(Request $request, int $id): JsonResponse
    {
        $tenant = $this->getTenant();
        $category = $this->accountQuery(TenantExpenseCategory::class, $tenant->id)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:EXPENSE,INCOME',
        ]);

        $cleanName = trim($validated['name']);
        $duplicate = TenantExpenseCategory::query()
            ->where('tenant_id', $tenant->id)
            ->where('id', '!=', $category->id)
            ->when($category->reseller_id === null, fn ($q) => $q->whereNull('reseller_id'), fn ($q) => $q->where('reseller_id', $category->reseller_id))
            ->whereRaw('UPPER(type) = ?', [$validated['type']])
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)])
            ->exists();

        if ($duplicate) {
            return response()->json([
                'success' => false,
                'message' => __('This account head already exists.'),
                'errors' => ['name' => [__('This account head already exists.')]],
            ], 422);
        }

        $category->update([
            'name' => $cleanName,
            'type' => $validated['type'],
        ]);

        return response()->json([
            'success' => true,
            'message' => __("Account category ':name' updated successfully.", ['name' => $category->name]),
            'category' => $category,
        ]);
    }

    public function destroyCategory(int $id): JsonResponse
    {
        $tenant = $this->getTenant();
        $category = $this->accountQuery(TenantExpenseCategory::class, $tenant->id)->findOrFail($id);

        if (TenantExpenseTransaction::where('tenant_id', $tenant->id)->where('category_id', $category->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => __('Cannot delete a category that already has transactions.'),
            ], 422);
        }

        $category->delete();

        return response()->json([
            'success' => true,
            'message' => __('Account category deleted successfully.'),
        ]);
    }

    /**
     * Show voucher/receipt details for print modal & audit
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $tenant = $this->getTenant();
        $source = $request->input('source', 'voucher');

        // Case A: Retail Customer Payment Receipt
        if ($source === 'customer_payment') {
            $payment = $this->accountQuery(TenantCustomerPayment::class, $tenant->id)
                ->with(['customer.package', 'customer.reseller', 'collector', 'reseller', 'invoice'])
                ->findOrFail($id);
            $isResellerScope = Auth::user()?->isResellerUser() || Auth::user()?->reseller_id !== null;
            $rawAmount = (float) $payment->amount;
            $scopedAmount = $this->resolveScopedCustomerPaymentAmount($payment, $isResellerScope);
            $commissionAmount = max(0, round($rawAmount - $scopedAmount, 2));
            $resellerObj = $payment->reseller ?? $payment->customer?->reseller;

            return response()->json([
                'success' => true,
                'voucher' => [
                    'id' => $payment->id,
                    'source' => 'customer_payment',
                    'voucher_no' => $payment->invoice_no ?: ('REC-' . $payment->id),
                    'type' => 'INCOME',
                    'type_badge' => ['label' => __('Customer Bill'), 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'icon' => 'fa-users'],
                    'category_name' => __('Retail Customer Subscription'),
                    'category_code' => 'SUB-REV',
                    'title' => __('Internet Bill Collection - :customer', ['customer' => $payment->customer?->name ?? __('Customer')]) . ($payment->billing_month ? ' (' . $payment->billing_month . ')' : ''),
                    'amount' => $scopedAmount,
                    'gross_amount' => $rawAmount,
                    'commission_amount' => $commissionAmount,
                    'customer_id_code' => $payment->customer?->customer_id,
                    'customer_username' => $payment->customer?->username,
                    'package_name' => $payment->customer?->package?->name,
                    'billing_month' => $payment->billing_month,
                    'reseller_name' => $resellerObj?->name,
                    'payment_method' => strtoupper($payment->payment_method ?: 'CASH'),
                    'account_name' => __('Customer Collection Counter'),
                    'payee_payer' => $payment->customer?->name ?? __('Customer'),
                    'reference_no' => $payment->transaction_id ?: ($payment->customer?->username ?? '--'),
                    'transaction_date' => $payment->paid_at ? $payment->paid_at->translatedFormat('d M, Y') : ($payment->created_at ? $payment->created_at->translatedFormat('d M, Y') : '--'),
                    'status' => strtoupper($payment->status ?: 'PAID'),
                    'status_badge' => ['label' => __('Paid'), 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'icon' => 'fa-check-circle'],
                    'creator_name' => $payment->collector?->name ?: __('Billing Counter'),
                    'approver_name' => __('Auto-Verified'),
                    'notes' => __('Subscription Collection for Package: :package', ['package' => $payment->customer?->package?->name ?? __('Internet Service')]),
                    'created_at' => $payment->created_at ? $payment->created_at->translatedFormat('d M, Y h:i A') : '--',
                ],
                'tenant' => [
                    'name' => $tenant->company_name ?? $tenant->name,
                    'phone' => $tenant->phone ?? '--',
                    'email' => $tenant->email ?? '--',
                    'address' => $tenant->address ?? '--',
                ],
            ]);
        }

        // Case B: Sub-ISP Wholesale Invoice
        if ($source === 'wholesale') {
            $invoice = $this->accountQuery(TenantResellerInvoice::class, $tenant->id)
                ->with('reseller')
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'voucher' => [
                    'id' => $invoice->id,
                    'source' => 'wholesale',
                    'voucher_no' => $invoice->invoice_no ?: ('WS-' . $invoice->id),
                    'type' => 'INCOME',
                    'type_badge' => ['label' => __('Wholesale Billing'), 'class' => 'bg-cyan-50 text-cyan-700 border-cyan-200', 'icon' => 'fa-network-wired'],
                    'category_name' => __('Sub-ISP Wholesale Billing'),
                    'category_code' => 'WS-REV',
                    'title' => __('Wholesale Bandwidth Revenue - :reseller', ['reseller' => $invoice->reseller?->name ?? __('Reseller')]),
                    'amount' => (float) ($invoice->paid_amount ?: $invoice->total_amount),
                    'payment_method' => strtoupper($invoice->payment_method ?: 'BANK'),
                    'account_name' => __('Corporate Bank Vault'),
                    'payee_payer' => $invoice->reseller?->name ?? __('Sub-ISP Partner'),
                    'reference_no' => $invoice->invoice_no ?? '--',
                    'transaction_date' => $invoice->paid_at ? Carbon::parse($invoice->paid_at)->translatedFormat('d M, Y') : ($invoice->created_at ? $invoice->created_at->translatedFormat('d M, Y') : '--'),
                    'status' => strtoupper($invoice->payment_status ?: 'PAID'),
                    'status_badge' => ['label' => __('Paid'), 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'icon' => 'fa-check-circle'],
                    'creator_name' => __('Automated Billing Engine'),
                    'approver_name' => __('Finance Dept'),
                    'notes' => __('Wholesale monthly settlement invoice'),
                    'created_at' => $invoice->created_at ? $invoice->created_at->translatedFormat('d M, Y h:i A') : '--',
                ],
                'tenant' => [
                    'name' => $tenant->company_name ?? $tenant->name,
                    'phone' => $tenant->phone ?? '--',
                    'email' => $tenant->email ?? '--',
                    'address' => $tenant->address ?? '--',
                ],
            ]);
        }

        // Case C: Upstream Carrier Disbursement
        if ($source === 'upstream_payment') {
            $up = $this->accountQuery(TenantUpstreamPayment::class, $tenant->id)
                ->with('provider')
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'voucher' => [
                    'id' => $up->id,
                    'source' => 'upstream_payment',
                    'voucher_no' => $up->voucher_no ?: ('UPV-' . $up->id),
                    'type' => 'EXPENSE',
                    'type_badge' => ['label' => __('Upstream COGS'), 'class' => 'bg-rose-50 text-rose-700 border-rose-200', 'icon' => 'fa-network-wired'],
                    'category_name' => __('Upstream Bandwidth & NTTN'),
                    'category_code' => 'COGS-01',
                    'title' => __('Upstream Carrier Payment - :carrier', ['carrier' => $up->provider?->name ?? __('Carrier')]),
                    'amount' => (float) $up->amount,
                    'payment_method' => strtoupper($up->payment_method ?: 'BANK'),
                    'account_name' => __('Corporate Bank Vault'),
                    'payee_payer' => $up->provider?->name ?? __('Carrier'),
                    'reference_no' => $up->cheque_no ?: '--',
                    'transaction_date' => $up->paid_at ? Carbon::parse($up->paid_at)->translatedFormat('d M, Y') : ($up->created_at ? $up->created_at->translatedFormat('d M, Y') : '--'),
                    'status' => 'PAID',
                    'status_badge' => ['label' => __('Paid'), 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'icon' => 'fa-check-circle'],
                    'creator_name' => __('Finance Dept'),
                    'approver_name' => __('Management'),
                    'notes' => __('Carrier bandwidth trunk settlement'),
                    'created_at' => $up->created_at ? $up->created_at->translatedFormat('d M, Y h:i A') : '--',
                ],
                'tenant' => [
                    'name' => $tenant->company_name ?? $tenant->name,
                    'phone' => $tenant->phone ?? '--',
                    'email' => $tenant->email ?? '--',
                    'address' => $tenant->address ?? '--',
                ],
            ]);
        }

        // Case D: Staff Salary Payroll Payment
        if ($source === 'staff_payroll') {
            $sp = TenantStaffPayroll::with(['user', 'payer'])
                ->where('tenant_id', $tenant->id)
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'voucher' => [
                    'id' => $sp->id,
                    'source' => 'staff_payroll',
                    'voucher_no' => $sp->voucher_no ?: ('SAL-' . $sp->id),
                    'type' => 'EXPENSE',
                    'type_badge' => ['label' => __('Staff Salary'), 'class' => 'bg-rose-50 text-rose-700 border-rose-200', 'icon' => 'fa-money-check-dollar'],
                    'category_name' => __('Staff Salary'),
                    'category_code' => 'PAYROLL',
                    'title' => __('Salary Payment - :name (:month)', ['name' => $sp->user?->name ?? __('Staff'), 'month' => $sp->salary_month]),
                    'amount' => (float) $sp->paid_amount,
                    'payment_method' => strtoupper($sp->payment_method ?: 'CASH'),
                    'account_name' => __('HRM Payroll'),
                    'payee_payer' => $sp->user?->name ?? __('Staff'),
                    'reference_no' => $sp->voucher_no ?: '--',
                    'transaction_date' => $sp->paid_at ? Carbon::parse($sp->paid_at)->translatedFormat('d M, Y') : '--',
                    'status' => strtoupper($sp->status ?: 'PAID'),
                    'status_badge' => ['label' => __('Paid'), 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'icon' => 'fa-check-circle'],
                    'creator_name' => $sp->payer?->name ?: __('HR / Admin'),
                    'approver_name' => __('Auto-Synced'),
                    'notes' => $sp->notes ?: __('Auto-synced from Staff Salary & Payroll module'),
                    'created_at' => $sp->created_at ? $sp->created_at->translatedFormat('d M, Y h:i A') : '--',
                ],
                'tenant' => [
                    'name' => $tenant->company_name ?? $tenant->name,
                    'phone' => $tenant->phone ?? '--',
                    'email' => $tenant->email ?? '--',
                    'address' => $tenant->address ?? '--',
                ],
            ]);
        }

        // Case E: Staff Advance Disbursement
        if ($source === 'staff_advance') {
            $sa = TenantStaffAdvance::with(['user', 'creator'])
                ->where('tenant_id', $tenant->id)
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'voucher' => [
                    'id' => $sa->id,
                    'source' => 'staff_advance',
                    'voucher_no' => $sa->voucher_no ?: ('ADV-' . $sa->id),
                    'type' => 'EXPENSE',
                    'type_badge' => ['label' => __('Staff Advance'), 'class' => 'bg-amber-50 text-amber-700 border-amber-200', 'icon' => 'fa-hand-holding-dollar'],
                    'category_name' => __('Staff Advance'),
                    'category_code' => 'ADVANCE',
                    'title' => __('Staff Advance - :name', ['name' => $sa->user?->name ?? __('Staff')]),
                    'amount' => (float) $sa->amount,
                    'payment_method' => strtoupper($sa->payment_method ?: 'CASH'),
                    'account_name' => __('HRM Payroll'),
                    'payee_payer' => $sa->user?->name ?? __('Staff'),
                    'reference_no' => $sa->voucher_no ?: '--',
                    'transaction_date' => $sa->advance_date ? Carbon::parse($sa->advance_date)->translatedFormat('d M, Y') : '--',
                    'status' => strtoupper($sa->status ?: 'PENDING'),
                    'status_badge' => ['label' => __('Paid'), 'class' => 'bg-amber-50 text-amber-700 border-amber-200', 'icon' => 'fa-hand-holding-dollar'],
                    'creator_name' => $sa->creator?->name ?: __('HR / Admin'),
                    'approver_name' => __('Auto-Synced'),
                    'notes' => $sa->reason ?: __('Auto-synced from Staff Salary & Payroll module'),
                    'created_at' => $sa->created_at ? $sa->created_at->translatedFormat('d M, Y h:i A') : '--',
                ],
                'tenant' => [
                    'name' => $tenant->company_name ?? $tenant->name,
                    'phone' => $tenant->phone ?? '--',
                    'email' => $tenant->email ?? '--',
                    'address' => $tenant->address ?? '--',
                ],
            ]);
        }

        // Default Case: Operating Expense / Direct Income Voucher
        $voucher = $this->accountQuery(TenantExpenseTransaction::class, $tenant->id)
            ->with(['category', 'creator', 'approver'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'voucher' => [
                'id' => $voucher->id,
                'source' => 'voucher',
                'voucher_no' => $voucher->voucher_no,
                'type' => $voucher->type,
                'type_badge' => $voucher->type_badge,
                'category_name' => $voucher->category?->name ?? __('General'),
                'category_code' => $voucher->category?->code ?? '--',
                'title' => $voucher->title,
                'amount' => (float) $voucher->amount,
                'payment_method' => $voucher->payment_method,
                'account_name' => $voucher->account_name ?: '--',
                'payee_payer' => $voucher->payee_payer ?: '--',
                'reference_no' => $voucher->reference_no ?: '--',
                'transaction_date' => $voucher->transaction_date ? Carbon::parse($voucher->transaction_date)->translatedFormat('d M, Y') : '--',
                'status' => $voucher->status,
                'status_badge' => $voucher->status_badge,
                'creator_name' => $voucher->creator?->name ?: __('Administrator'),
                'approver_name' => $voucher->approver?->name ?: ($voucher->status === 'APPROVED' ? __('Administrator') : '--'),
                'notes' => $voucher->notes ?: '--',
                'created_at' => $voucher->created_at ? $voucher->created_at->translatedFormat('d M, Y h:i A') : '--',
            ],
            'tenant' => [
                'name' => $tenant->company_name ?? $tenant->name,
                'phone' => $tenant->phone ?? '--',
                'email' => $tenant->email ?? '--',
                'address' => $tenant->address ?? '--',
            ],
        ]);
    }

    /**
     * Approve Pending Voucher
     */
    public function approve(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $voucher = $this->accountQuery(TenantExpenseTransaction::class, $tenant->id)->findOrFail($id);

        $voucher->update([
            'status' => 'APPROVED',
            'approved_by' => Auth::id(),
        ]);

        $this->logVoucherActivity($tenant->id, Auth::user(), 'expense_voucher_approved', "Approved voucher {$voucher->voucher_no}", $request);

        $msg = __('Voucher :voucher has been approved.', ['voucher' => $voucher->voucher_no]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->route($this->expenseRoute())->with('success', $msg);
    }

    /**
     * Reject Voucher
     */
    public function reject(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $voucher = $this->accountQuery(TenantExpenseTransaction::class, $tenant->id)->findOrFail($id);

        $voucher->update([
            'status' => 'REJECTED',
            'approved_by' => Auth::id(),
        ]);

        $this->logVoucherActivity($tenant->id, Auth::user(), 'expense_voucher_rejected', "Rejected voucher {$voucher->voucher_no}", $request);

        $msg = __('Voucher :voucher has been rejected.', ['voucher' => $voucher->voucher_no]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->route($this->expenseRoute())->with('success', $msg);
    }

    /**
     * Delete Voucher
     */
    public function destroy(int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $voucher = $this->accountQuery(TenantExpenseTransaction::class, $tenant->id)->findOrFail($id);

        $vNo = $voucher->voucher_no;
        $vAmount = $voucher->amount;
        $vTitle = $voucher->title;
        $voucher->delete();

        $this->logVoucherActivity($tenant->id, Auth::user(), 'expense_voucher_deleted', "Deleted voucher {$vNo} ({$vAmount}) - {$vTitle}", request());

        $msg = __('Voucher :voucher deleted successfully.', ['voucher' => $vNo]);

        if (request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->route($this->expenseRoute())->with('success', $msg);
    }

    /**
     * Export Expenses & Incomes to CSV
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        if ($this->resellerAccountPortal()) {
            $entries = $this->expenseReport($request)['sortedEntries'];

            return response()->streamDownload(function () use ($entries) {
                $file = fopen('php://output', 'w');
                fputcsv($file, [__('Voucher No'), __('Date'), __('Type'), __('Category'), __('Description'), __('Amount'), __('Payment Method'), __('Status')]);
                foreach ($entries as $entry) {
                    fputcsv($file, [$entry->voucher_no, $entry->transaction_date, $entry->type, $entry->category_name,
                        $entry->title, $entry->amount, $entry->payment_method, $entry->status]);
                }
                fclose($file);
            }, 'income_expense_' . now()->format('Ymd_His') . '.csv');
        }

        $tenant = $this->getTenant();

        $query = $this->accountQuery(TenantExpenseTransaction::class, $tenant->id)
            ->with(['category', 'creator', 'approver']);

        $type = $request->input('type');
        if (!empty($type) && $type !== 'all' && in_array(strtoupper($type), ['EXPENSE', 'INCOME'])) {
            $query->where('type', strtoupper($type));
        }

        $categoryId = $request->input('category_id');
        if (!empty($categoryId) && $categoryId !== 'all') {
            $query->where('category_id', (int) $categoryId);
        }

        $method = $request->input('method', $request->input('payment_method'));
        if (!empty($method) && $method !== 'all') {
            $query->where('payment_method', strtoupper($method));
        }

        $status = strtoupper((string) $request->input('status', 'all'));
        if ($status !== 'ALL' && in_array($status, ['DRAFT', 'PENDING', 'APPROVED', 'REJECTED', 'PAID', 'CANCELLED'], true)) {
            $query->where('status', $status);
        }

        $resellerId = $request->input('reseller_id', 'all');
        if ($resellerId === 'direct') {
            $query->whereNull('reseller_id');
        } elseif ($resellerId !== 'all' && $resellerId !== '' && ctype_digit((string) $resellerId)) {
            $query->where('reseller_id', (int) $resellerId);
        }

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('voucher_no', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('payee_payer', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $period = $request->input('period', '');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $selectedMonthNum = $request->has('month') ? (string) $request->input('month') : '';
        $selectedYear = $request->has('year') ? (string) $request->input('year') : '';

        if (!empty($dateFrom) || !empty($dateTo)) {
            // Use explicit date range
        } elseif (!empty($period) && $period !== 'custom' && $period !== 'all') {
            switch ($period) {
                case 'today':
                    $dateFrom = Carbon::today()->toDateString();
                    $dateTo = Carbon::today()->toDateString();
                    break;
                case 'yesterday':
                    $dateFrom = Carbon::yesterday()->toDateString();
                    $dateTo = Carbon::yesterday()->toDateString();
                    break;
                case 'this_week':
                    $dateFrom = Carbon::now()->startOfWeek()->toDateString();
                    $dateTo = Carbon::now()->endOfWeek()->toDateString();
                    break;
                case 'this_month':
                    $dateFrom = Carbon::now()->startOfMonth()->toDateString();
                    $dateTo = Carbon::now()->endOfMonth()->toDateString();
                    break;
                case 'last_month':
                    $dateFrom = Carbon::now()->subMonthNoOverflow()->startOfMonth()->toDateString();
                    $dateTo = Carbon::now()->subMonthNoOverflow()->endOfMonth()->toDateString();
                    break;
            }
        } elseif ($selectedYear !== '' && $selectedYear !== 'all' && $selectedMonthNum !== '' && $selectedMonthNum !== 'all') {
            try {
                $monthCarbon = Carbon::createFromDate((int) $selectedYear, (int) $selectedMonthNum, 1);
                $dateFrom = $monthCarbon->copy()->startOfMonth()->toDateString();
                $dateTo = $monthCarbon->copy()->endOfMonth()->toDateString();
            } catch (\Throwable) {}
        } elseif ($selectedYear !== '' && $selectedYear !== 'all' && $selectedMonthNum === 'all') {
            try {
                $yearCarbon = Carbon::createFromDate((int) $selectedYear, 1, 1);
                $dateFrom = $yearCarbon->copy()->startOfYear()->toDateString();
                $dateTo = $yearCarbon->copy()->endOfYear()->toDateString();
            } catch (\Throwable) {}
        }

        if ($dateFrom) $query->whereDate('transaction_date', '>=', $dateFrom);
        if ($dateTo) $query->whereDate('transaction_date', '<=', $dateTo);

        $vouchers = $query->orderBy('transaction_date', 'desc')->get();
        $fileName = 'income_expense_vouchers_' . date('Y_m_d_His') . '.csv';
        $currency = $tenant->currency_symbol ?? '৳';

        return response()->streamDownload(function () use ($vouchers, $currency) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                __('Voucher No'),
                __('Type'),
                __('Date'),
                __('Category'),
                __('Account / Head'),
                __('Description / Title'),
                __('Payee / Payer'),
                __('Amount (:currency)', ['currency' => $currency]),
                __('Payment Method'),
                __('Account Name'),
                __('Reference No'),
                __('Status'),
                __('Created By'),
                __('Approved By'),
                __('Notes'),
            ]);

            foreach ($vouchers as $v) {
                fputcsv($handle, [
                    $v->voucher_no,
                    $v->type === 'INCOME' ? __('Income') : __('Expense'),
                    $v->transaction_date ? Carbon::parse($v->transaction_date)->format('Y-m-d') : '',
                    $v->category?->name ?? __('General'),
                    $v->category?->code ?? '',
                    $v->title,
                    $v->payee_payer ?? '',
                    $v->amount,
                    $v->payment_method,
                    $v->account_name ?? '',
                    $v->reference_no ?? '',
                    $v->status,
                    $v->creator?->name ?? __('System'),
                    $v->approver?->name ?? '',
                    $v->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    private function resolveScopedCustomerPaymentAmount(TenantCustomerPayment $payment, bool $isResellerScope): float
    {
        $rawAmount = (float) $payment->amount;
        $reseller = $payment->reseller ?? $payment->customer?->reseller;

        // 1. Trust authoritative commission split stored directly on the payment row.
        if ($payment->isp_net_amount !== null && ((float) $payment->isp_net_amount > 0 || (float) $payment->reseller_commission > 0)) {
            return $isResellerScope
                ? (float) ($payment->reseller_commission ?? 0)
                : (float) $payment->isp_net_amount;
        }

        // 2. Fallback to invoice commission ratio if payment split wasn't populated.
        $invoice = $payment->invoice;
        if ($invoice && (float) ($invoice->reseller_commission ?? 0) > 0) {
            $invoiceTotal = (float) ($invoice->amount ?: $rawAmount);
            $ratio = $invoiceTotal > 0 ? min(1, $rawAmount / $invoiceTotal) : 1;
            $resellerShare = round((float) $invoice->reseller_commission * $ratio, 2);
            $adminShare = round(max(0, $rawAmount - $resellerShare), 2);
            return $isResellerScope ? $resellerShare : $adminShare;
        }

        // 3. Fallback to reseller commission_rate.
        if ($reseller) {
            $commPct = (float) ($reseller->commission_rate ?? 0);
            if ($commPct > 0) {
                $resellerShare = round($rawAmount * ($commPct / 100), 2);
                $adminShare = round($rawAmount - $resellerShare, 2);
                return $isResellerScope ? $resellerShare : $adminShare;
            }
        }

        return $isResellerScope ? 0.0 : $rawAmount;
    }

    private function logVoucherActivity(int $tenantId, ?User $user, string $eventType, string $description, Request $request): void
    {
        try {
            TenantActivityLog::create([
                'tenant_id' => $tenantId,
                'actor_type' => $this->resellerAccountPortal() ? 'reseller' : 'admin',
                'actor_id' => $user?->id,
                'actor_name' => $user?->name ?? 'System',
                'event_type' => $eventType,
                'description' => $description,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (\Throwable) {
            // Do not break accounting flow if activity log write fails.
        }
    }
}
