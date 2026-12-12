<?php

namespace App\Http\Controllers\Tenant\Finance;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantCustomerPayment;
use App\Models\TenantDailyCashHandover;
use App\Models\TenantResellerInvoice;
use App\Models\TenantUpstreamPayment;
use App\Models\TenantExpenseTransaction;
use App\Models\TenantExpenseCategory;
use App\Models\TenantReseller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TenantFinancialLedgerController extends Controller
{
    /**
     * Resolve the active Tenant.
     */
    use ScopesResellerAccounts;

    protected function getTenant(): Tenant
    {
        $user = auth()->user();
        if ($this->resellerAccountPortal()) {
            abort_unless($user?->tenant, 403);
            $this->accountReseller($user->tenant);

            return $user->tenant;
        }
        $tenant = $user?->tenant;
        if (!$tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }
        $tenantId = session('tenant_id');
        if (!$tenant && $tenantId) {
            $tenant = Tenant::find($tenantId);
        }

        if (!$tenant) {
            abort(403, __('Tenant context not found. Please log in.'));
        }

        return $tenant;
    }

    /**
     * Display Financial Statements & General Ledger.
     */
    public function index(Request $request)
    {
        $tenant = $this->getTenant();
        $resellerPortal = $this->resellerAccountPortal();
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        // 1. Resolve Date Range Filters
        $period = $request->get('period', 'this_month');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $tab = $request->get('tab', 'ledger'); // ledger, pnl, cashbook, heads
        $method = $request->get('method', 'all');
        $type = $request->get('type', 'all');
        $resellerId = $resellerPortal ? 'all' : $request->get('reseller_id', 'all');
        $search = trim($request->get('search', ''));

        [$startDate, $endDate, $periodLabel] = $this->resolveDateRange($period, $dateFrom, $dateTo);

        // 2. Compute Opening Balances (Prior to $startDate)
        $openingBalance = $this->computeBalanceBefore($tenant->id, $startDate, $resellerId);

        // 3. Fetch Unified Ledger Entries within the Date Range
        $entries = $this->fetchUnifiedLedgerEntries($tenant->id, $startDate, $endDate, $method, $search, $type, $resellerId);

        $allResellers = $resellerPortal
            ? collect()
            : TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get(['id', 'name', 'code']);

        // 4. Calculate Running Balances
        $runningBalance = $openingBalance['net'];
        foreach ($entries as &$entry) {
            if ($entry['type'] === 'credit') {
                $runningBalance += $entry['amount'];
            } else {
                $runningBalance -= $entry['amount'];
            }
            $entry['running_balance'] = $runningBalance;
        }
        unset($entry);

        // 5. Compute KPI Summary Cards (Dynamic with active filters)
        $kpi = $this->computeKpiSummary($tenant->id, $startDate, $endDate, $entries);

        // Running balances are calculated chronologically above. Present the
        // ledger page newest-first so the latest financial activity is visible
        // without changing the balance calculation or export order.
        $entries = array_reverse($entries);

        // 6. Compute Statements Breakdown
        $pnl = $this->computeProfitAndLossStatement($tenant->id, $startDate, $endDate, $resellerId);
        $cashbook = $this->computeCashAndBankSummary($tenant->id, $startDate, $endDate, $openingBalance, $resellerId);
        $headSummary = $this->computeHeadWiseSummary($tenant->id, $startDate, $endDate, $resellerId);

        // 7. Paginate or Slice Ledger for Web Table
        $perPage = (int) $request->get('per_page', 20);
        $currentPage = (int) $request->get('page', 1);
        $totalEntries = count($entries);
        
        $paginatedData = array_slice($entries, ($currentPage - 1) * $perPage, $perPage);
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $paginatedData,
            $totalEntries,
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('tenant.finance.ledger', compact(
            'resellerPortal',
            'tenant',
            'currencySymbol',
            'period',
            'periodLabel',
            'startDate',
            'endDate',
            'dateFrom',
            'dateTo',
            'tab',
            'method',
            'type',
            'resellerId',
            'allResellers',
            'search',
            'openingBalance',
            'paginator',
            'kpi',
            'pnl',
            'cashbook',
            'headSummary'
        ));
    }

    /**
     * Export Statement / Ledger as CSV.
     */
    public function exportCsv(Request $request)
    {
        $tenant = $this->getTenant();
        $period = $request->get('period', 'this_month');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $method = $request->get('method', 'all');
        $type = $request->get('type', 'all');
        $resellerId = $this->resellerAccountPortal() ? 'all' : $request->get('reseller_id', 'all');
        $search = trim($request->get('search', ''));

        [$startDate, $endDate, $periodLabel] = $this->resolveDateRange($period, $dateFrom, $dateTo);
        $openingBalance = $this->computeBalanceBefore($tenant->id, $startDate, $resellerId);
        $entries = $this->fetchUnifiedLedgerEntries($tenant->id, $startDate, $endDate, $method, $search, $type, $resellerId);

        $filename = 'financial_ledger_' . strtolower(str_replace(' ', '_', $tenant->name)) . '_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($entries, $openingBalance, $tenant, $periodLabel) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [$tenant->company_name ?? $tenant->name, __('FINANCIAL STATEMENT & GENERAL LEDGER')]);
            fputcsv($file, [__('Reporting Period'), $periodLabel]);
            fputcsv($file, [__('Opening Balance'), number_format($openingBalance['net'], 2)]);
            fputcsv($file, []);
            fputcsv($file, ['#', __('Date & Time'), __('Voucher / Ref No'), __('Account Head'), __('Particulars / Narrative'), __('Channel'), __('Debit (Expense)'), __('Credit (Revenue)'), __('Running Balance'), __('Status')]);

            $index = 1;
            $currentRun = $openingBalance['net'];
            foreach ($entries as $e) {
                $debit = $e['type'] === 'debit' ? $e['amount'] : 0;
                $credit = $e['type'] === 'credit' ? $e['amount'] : 0;
                $currentRun += ($credit - $debit);

                fputcsv($file, [
                    $index++,
                    $e['date'],
                    $e['ref_no'],
                    $e['category'],
                    $e['description'],
                    strtoupper($e['payment_method']),
                    $debit > 0 ? number_format($debit, 2) : '-',
                    $credit > 0 ? number_format($credit, 2) : '-',
                    number_format($currentRun, 2),
                    ucfirst($e['status']),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Display Dedicated Full Page Print View for Financial Statements & Ledger.
     */
    public function printStatement(Request $request)
    {
        $tenant = $this->getTenant();
        $resellerPortal = $this->resellerAccountPortal();
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        $period = $request->get('period', 'this_month');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $tab = $request->get('tab', 'ledger');
        $method = $request->get('method', 'all');
        $type = $request->get('type', 'all');
        $resellerId = $resellerPortal ? 'all' : $request->get('reseller_id', 'all');
        $search = trim($request->get('search', ''));

        [$startDate, $endDate, $periodLabel] = $this->resolveDateRange($period, $dateFrom, $dateTo);
        $openingBalance = $this->computeBalanceBefore($tenant->id, $startDate, $resellerId);
        $entries = $this->fetchUnifiedLedgerEntries($tenant->id, $startDate, $endDate, $method, $search, $type, $resellerId);
        $allResellers = $resellerPortal
            ? collect()
            : TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get(['id', 'name', 'code']);

        $runningBalance = $openingBalance['net'];
        foreach ($entries as &$entry) {
            if ($entry['type'] === 'credit') {
                $runningBalance += $entry['amount'];
            } else {
                $runningBalance -= $entry['amount'];
            }
            $entry['running_balance'] = $runningBalance;
        }
        unset($entry);

        $kpi = $this->computeKpiSummary($tenant->id, $startDate, $endDate, $entries);
        $pnl = $this->computeProfitAndLossStatement($tenant->id, $startDate, $endDate, $resellerId);
        $cashbook = $this->computeCashAndBankSummary($tenant->id, $startDate, $endDate, $openingBalance, $resellerId);
        $headSummary = $this->computeHeadWiseSummary($tenant->id, $startDate, $endDate, $resellerId);

        return view('tenant.finance.ledger-print', compact(
            'resellerPortal',
            'tenant',
            'currencySymbol',
            'period',
            'periodLabel',
            'startDate',
            'endDate',
            'tab',
            'method',
            'type',
            'resellerId',
            'allResellers',
            'search',
            'openingBalance',
            'entries',
            'kpi',
            'pnl',
            'cashbook',
            'headSummary'
        ));
    }

    /**
     * Resolve Date Range and Friendly Label.
     */
    protected function resolveDateRange($period, $dateFrom = null, $dateTo = null)
    {
        $now = Carbon::now();

        if (!empty($dateFrom) || !empty($dateTo)) {
            $period = 'custom';
        }

        switch ($period) {
            case 'today':
                $start = $now->copy()->startOfDay();
                $end = $now->copy()->endOfDay();
                $label = __('Today (:date)', ['date' => $now->translatedFormat('d M, Y')]);
                break;

            case 'yesterday':
                $start = $now->copy()->subDay()->startOfDay();
                $end = $now->copy()->subDay()->endOfDay();
                $label = __('Yesterday (:date)', ['date' => $start->translatedFormat('d M, Y')]);
                break;

            case 'this_week':
                $start = $now->copy()->startOfWeek()->startOfDay();
                $end = $now->copy()->endOfWeek()->endOfDay();
                $label = __('This Week (:start - :end)', ['start' => $start->translatedFormat('d M'), 'end' => $end->translatedFormat('d M, Y')]);
                break;

            case 'last_month':
                $start = $now->copy()->subMonth()->startOfMonth();
                $end = $now->copy()->subMonth()->endOfMonth();
                $label = __('Last Month (:month)', ['month' => $start->translatedFormat('F Y')]);
                break;

            case 'this_quarter':
                $start = $now->copy()->firstOfQuarter()->startOfDay();
                $end = $now->copy()->lastOfQuarter()->endOfDay();
                $label = __('This Quarter (:start - :end)', ['start' => $start->translatedFormat('M Y'), 'end' => $end->translatedFormat('M Y')]);
                break;

            case 'this_year':
                $start = $now->copy()->startOfYear();
                $end = $now->copy()->endOfYear();
                $label = __('This Fiscal Year (:year)', ['year' => $start->translatedFormat('Y')]);
                break;

            case 'custom':
                $start = $dateFrom ? Carbon::parse($dateFrom)->startOfDay() : $now->copy()->startOfMonth();
                $end = $dateTo ? Carbon::parse($dateTo)->endOfDay() : $now->copy()->endOfDay();
                $label = __('Custom Period (:start to :end)', ['start' => $start->translatedFormat('d M Y'), 'end' => $end->translatedFormat('d M Y')]);
                break;

            case 'all':
                $start = Carbon::create(2020, 1, 1)->startOfDay();
                $end = $now->copy()->addYear()->endOfDay();
                $label = __('All Time History');
                break;

            case 'this_month':
            default:
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfMonth();
                $label = __('This Month (:month)', ['month' => $now->translatedFormat('F Y')]);
                break;
        }

        return [$start, $end, $label];
    }

    /**
     * Compute cumulative balances prior to a given date.
     */
    protected function applyCustomerResellerFilter($query, string $resellerId): void
    {
        if ($this->resellerAccountPortal() || $resellerId === 'all' || $resellerId === '') {
            return;
        }
        if ($resellerId === 'direct') {
            $query->whereNull('reseller_id')
                ->whereHas('customer', fn ($q) => $q->whereNull('reseller_id'));
        } elseif (is_numeric($resellerId)) {
            $rid = (int) $resellerId;
            $query->where(function ($q) use ($rid) {
                $q->where('reseller_id', $rid)
                  ->orWhereHas('customer', fn ($cq) => $cq->where('reseller_id', $rid));
            });
        }
    }

    protected function computeBalanceBefore($tenantId, Carbon $startDate, string $resellerId = 'all')
    {
        $startStr = $startDate->toDateTimeString();

        // 1. Prior Customer Payments (Credits)
        $customerQuery = $this->accountQuery(TenantCustomerPayment::class, $tenantId)
            ->where(function ($q) use ($startStr) {
                $q->where('paid_at', '<', $startStr)
                  ->orWhere(function ($sub) use ($startStr) {
                      $sub->whereNull('paid_at')->where('created_at', '<', $startStr);
                  });
            })
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED', 'failed', 'FAILED', 'pending', 'PENDING']);
        $this->applyCustomerResellerFilter($customerQuery, $resellerId);
        $customerCredits = (float) $customerQuery->sum('amount');

        // 2. Prior Reseller Wholesale (Credits for ISP, Debits for Reseller)
        $wholesaleCredits = 0.0;
        if ($this->resellerAccountPortal() || $resellerId !== 'direct') {
            $wsQuery = $this->accountQuery(TenantResellerInvoice::class, $tenantId)
                ->where(function ($q) use ($startStr) {
                    $q->where('paid_at', '<', $startStr)
                      ->orWhere(function ($sub) use ($startStr) {
                          $sub->whereNull('paid_at')->where('created_at', '<', $startStr);
                      });
                })
                ->where('paid_amount', '>', 0)
                ->whereNotIn('payment_status', ['cancelled', 'CANCELLED']);
            if (!$this->resellerAccountPortal() && is_numeric($resellerId)) {
                $wsQuery->where('reseller_id', (int) $resellerId);
            }
            $wholesaleCredits = (float) $wsQuery->sum('paid_amount');
        }

        $isSpecificReseller = !$this->resellerAccountPortal() && is_numeric($resellerId);

        // 3. Prior Direct Expenses & Incomes
        $expenseDebits = 0.0;
        $directIncomeCredits = 0.0;
        if (!$isSpecificReseller) {
            $priorExpenseTransactions = $this->accountQuery(TenantExpenseTransaction::class, $tenantId)
                ->where('transaction_date', '<', $startDate->toDateString())
                ->whereIn('status', ['approved', 'APPROVED'])
                ->get(['type', 'amount', 'payment_method']);

            $expenseDebits = $priorExpenseTransactions->filter(fn($t) => strtolower($t->type) === 'expense')->sum('amount');
            $directIncomeCredits = $priorExpenseTransactions->filter(fn($t) => strtolower($t->type) === 'income')->sum('amount');
        }

        // 4. Prior Upstream Carrier Disbursements (Debits - COGS)
        $upstreamDebits = $isSpecificReseller ? 0.0 : (float) $this->accountQuery(TenantUpstreamPayment::class, $tenantId)
            ->where('paid_at', '<', $startStr)
            ->sum('amount');

        $totalCredits = $customerCredits + $directIncomeCredits + ($this->resellerAccountPortal() ? 0 : $wholesaleCredits);
        $totalDebits = $expenseDebits + $upstreamDebits + ($this->resellerAccountPortal() ? $wholesaleCredits : 0);

        return [
            'credits' => (float) $totalCredits,
            'debits' => (float) $totalDebits,
            'net' => (float) ($totalCredits - $totalDebits),
        ];
    }

    /**
     * Fetch and merge all unified ledger entries.
     */
    protected function fetchUnifiedLedgerEntries($tenantId, Carbon $startDate, Carbon $endDate, $method = 'all', $search = '', $type = 'all', $resellerId = 'all')
    {
        $startStr = $startDate->toDateTimeString();
        $endStr = $endDate->toDateTimeString();
        $entries = [];
        $resellerPortal = $this->resellerAccountPortal();

        $applyMethodFilter = function ($query) use ($method) {
            if ($method === 'all' || empty($method)) {
                return;
            }
            $m = strtolower($method);
            if ($m === 'bank_transfer' || $m === 'bank') {
                $query->whereIn(DB::raw('LOWER(payment_method)'), ['bank', 'bank_transfer']);
            } else {
                $query->whereRaw('LOWER(payment_method) = ?', [$m]);
            }
        };

        // 1. Customer Bill Payments (Credits)
        $paymentQuery = $this->accountQuery(TenantCustomerPayment::class, $tenantId)->with(['customer.package', 'customer.reseller', 'reseller', 'invoice'])
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('paid_at', [$startStr, $endStr])
                  ->orWhere(function ($sub) use ($startStr, $endStr) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$startStr, $endStr]);
                  });
            })
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED', 'failed', 'FAILED', 'pending', 'PENDING']);

        $applyMethodFilter($paymentQuery);

        if (!$resellerPortal && $resellerId !== 'all') {
            if ($resellerId === 'direct') {
                $paymentQuery->whereNull('reseller_id')
                    ->whereHas('customer', fn ($q) => $q->whereNull('reseller_id'));
            } elseif (is_numeric($resellerId)) {
                $rid = (int) $resellerId;
                $paymentQuery->where(function ($q) use ($rid) {
                    $q->where('reseller_id', $rid)
                      ->orWhereHas('customer', fn ($cq) => $cq->where('reseller_id', $rid));
                });
            }
        }

        $isResellerScope = Auth::user()?->isResellerUser() || Auth::user()?->reseller_id !== null;
        $payments = $paymentQuery->get();
        foreach ($payments as $p) {
            $custName = $p->customer->name ?? __('Customer');
            $pkgName = $p->customer?->package?->name ?? '';
            $rawAmount = (float) $p->amount;
            $scopedAmount = $rawAmount;
            $invoice = $p->invoice;
            $reseller = $p->reseller ?? $p->customer?->reseller;
            $splitNote = '';

            if ($invoice && (float) ($invoice->reseller_commission ?? 0) > 0) {
                $invoiceTotal = (float) ($invoice->amount ?: $rawAmount);
                $ratio = $invoiceTotal > 0 ? min(1, $rawAmount / $invoiceTotal) : 1;
                $resellerShare = round((float) $invoice->reseller_commission * $ratio, 2);
                $adminShare = round(max(0, $rawAmount - $resellerShare), 2);
                $scopedAmount = $isResellerScope ? $resellerShare : $adminShare;
                $splitNote = " [Gross: {$rawAmount} | ISP Net: {$adminShare} | Reseller: {$resellerShare}]";
            } elseif ($reseller) {
                $commPct = (float) ($reseller->commission_percent ?? 0);
                if ($commPct > 0) {
                    $resellerShare = round($rawAmount * ($commPct / 100), 2);
                    $adminShare = round($rawAmount - $resellerShare, 2);
                    $scopedAmount = $isResellerScope ? $resellerShare : $adminShare;
                    $splitNote = " [Gross: {$rawAmount} | ISP Net: {$adminShare} | Reseller: {$resellerShare}]";
                }
            }

            $desc = __('Customer Bill Collection - :customer', ['customer' => $custName])
                . ($pkgName ? ' [' . $pkgName . ']' : '')
                . ($p->billing_month ? ' (' . $p->billing_month . ')' : '')
                . $splitNote;
            
            if ($search && !str_contains(strtolower($desc . ' ' . $p->invoice_no . ' ' . $p->transaction_id . ' ' . ($p->customer?->username ?? '') . ' ' . ($reseller?->name ?? '')), strtolower($search))) {
                continue;
            }

            $dateObj = $p->paid_at ?? $p->created_at;

            $entries[] = [
                'id' => 'PAY-' . $p->id,
                'raw_id' => $p->id,
                'source' => 'customer_payment',
                'type' => 'credit',
                'date' => $dateObj ? $dateObj->format('Y-m-d H:i') : now()->format('Y-m-d H:i'),
                'sort_timestamp' => $dateObj ? $dateObj->timestamp : now()->timestamp,
                'ref_no' => $p->invoice_no ?? ('REC-' . str_pad($p->id, 5, '0', STR_PAD_LEFT)),
                'category' => __('Customer Subscriptions'),
                'description' => $desc,
                'party' => $custName,
                'amount' => $scopedAmount,
                'payment_method' => $p->payment_method ?? 'cash',
                'status' => $p->status ?? 'paid',
                'channel_badge' => $this->getChannelBadge($p->payment_method),
            ];
        }

        // 2. Reseller Wholesale Billing Payments (Credits)
        if ($resellerPortal || $resellerId !== 'direct') {
            $wholesaleQuery = $this->accountQuery(TenantResellerInvoice::class, $tenantId)->with('reseller')
                ->where(function ($q) use ($startStr, $endStr) {
                    $q->whereBetween('paid_at', [$startStr, $endStr])
                      ->orWhere(function ($sub) use ($startStr, $endStr) {
                          $sub->whereNull('paid_at')->whereBetween('created_at', [$startStr, $endStr]);
                      });
                })
                ->where('paid_amount', '>', 0)
                ->whereNotIn('payment_status', ['cancelled', 'CANCELLED']);

            if (!$resellerPortal && is_numeric($resellerId)) {
                $wholesaleQuery->where('reseller_id', (int) $resellerId);
            }

            $applyMethodFilter($wholesaleQuery);

            $wholesales = $wholesaleQuery->get();
        foreach ($wholesales as $w) {
            $resellerName = $w->reseller->name ?? __('Sub-ISP Partner');
            $monthStr = $w->billing_month ? (is_string($w->billing_month) ? $w->billing_month : $w->billing_month->translatedFormat('M Y')) : __('Trunk');
            $desc = __($this->resellerAccountPortal() ? 'Wholesale Payment to ISP - :reseller (:period)' : 'Wholesale Reseller Revenue - :reseller (:period)', ['reseller' => $resellerName, 'period' => $monthStr]);

            if ($search && !str_contains(strtolower($desc . ' ' . $w->invoice_no), strtolower($search))) {
                continue;
            }

            $dateObj = $w->paid_at ?? $w->created_at;

            $entries[] = [
                'id' => 'WS-' . $w->id,
                'raw_id' => $w->id,
                'source' => 'wholesale_billing',
                'type' => $this->resellerAccountPortal() ? 'debit' : 'credit',
                'date' => $dateObj ? $dateObj->format('Y-m-d H:i') : now()->format('Y-m-d H:i'),
                'sort_timestamp' => $dateObj ? $dateObj->timestamp : now()->timestamp,
                'ref_no' => $w->invoice_no ?? ('WS-' . str_pad($w->id, 5, '0', STR_PAD_LEFT)),
                'category' => $this->resellerAccountPortal() ? __('Wholesale Payments') : __('Reseller Wholesale'),
                'description' => $desc,
                'party' => $resellerName,
                'amount' => (float) $w->paid_amount,
                'payment_method' => $w->payment_method ?? 'bank',
                'status' => 'paid',
                'channel_badge' => $this->getChannelBadge($w->payment_method ?? 'bank'),
            ];
        }
        }

        // 3. Upstream Carrier Bandwidth & NTTN Disbursements (Debits - COGS)
        if ($resellerPortal || !is_numeric($resellerId)) {
            $upstreamQuery = $this->accountQuery(TenantUpstreamPayment::class, $tenantId)->with('provider')
                ->whereBetween('paid_at', [$startStr, $endStr]);

            $applyMethodFilter($upstreamQuery);

            $upstreamPayments = $upstreamQuery->get();
        foreach ($upstreamPayments as $up) {
            $carrierName = $up->provider->name ?? __('Upstream Carrier');
            $desc = $up->cheque_no
                ? __('Upstream Bandwidth & NTTN Disbursement - :carrier (Cheque: :cheque)', ['carrier' => $carrierName, 'cheque' => $up->cheque_no])
                : __('Upstream Bandwidth & NTTN Disbursement - :carrier', ['carrier' => $carrierName]);

            if ($search && !str_contains(strtolower($desc . ' ' . $up->voucher_no . ' ' . $carrierName), strtolower($search))) {
                continue;
            }

            $dateObj = $up->paid_at ? Carbon::parse($up->paid_at) : $up->created_at;

            $entries[] = [
                'id' => 'UPV-' . $up->id,
                'raw_id' => $up->id,
                'source' => 'upstream_payment',
                'type' => 'debit',
                'date' => $dateObj->format('Y-m-d H:i'),
                'sort_timestamp' => $dateObj->timestamp,
                'ref_no' => $up->voucher_no ?? ('UPV-' . str_pad($up->id, 5, '0', STR_PAD_LEFT)),
                'category' => __('Upstream Bandwidth & NTTN (COGS)'),
                'description' => $desc,
                'party' => $carrierName,
                'amount' => (float) $up->amount,
                'payment_method' => strtolower($up->payment_method ?? 'bank'),
                'status' => 'paid',
                'channel_badge' => $this->getChannelBadge($up->payment_method),
            ];
        }
        }

        // 4. Operational Expenses & Direct Incomes (Debits & Credits)
        $expenseQuery = $this->accountQuery(TenantExpenseTransaction::class, $tenantId)->with('category')
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->whereNotIn('status', ['rejected', 'REJECTED', 'cancelled', 'CANCELLED'])
            ->when($this->resellerAccountPortal(), fn ($query) => $query->whereIn('status', ['approved', 'APPROVED']));

        if (!$resellerPortal && $resellerId !== 'all') {
            if ($resellerId === 'direct') {
                $expenseQuery->whereNull('reseller_id');
            } elseif (is_numeric($resellerId)) {
                $expenseQuery->where('reseller_id', (int) $resellerId);
            }
        }

        $applyMethodFilter($expenseQuery);

        $expenses = $expenseQuery->get();
        foreach ($expenses as $e) {
            $isExpense = strtolower($e->type) === 'expense';
            $catName = $e->category->name ?? ($isExpense ? __('Operational Expense') : __('Direct Income'));
            $desc = $e->title . ($e->payee_payer ? ' (' . $e->payee_payer . ')' : '');

            if ($search && !str_contains(strtolower($desc . ' ' . $e->voucher_no . ' ' . $catName), strtolower($search))) {
                continue;
            }

            $dateObj = Carbon::parse($e->transaction_date);

            $entries[] = [
                'id' => 'EXP-' . $e->id,
                'raw_id' => $e->id,
                'source' => 'expense_voucher',
                'type' => $isExpense ? 'debit' : 'credit',
                'date' => $dateObj->format('Y-m-d H:i'),
                'sort_timestamp' => $dateObj->timestamp,
                'ref_no' => $e->voucher_no ?? ('VOU-' . str_pad($e->id, 5, '0', STR_PAD_LEFT)),
                'category' => $catName,
                'description' => $desc,
                'party' => $e->payee_payer ?? __('Self/Company'),
                'amount' => (float) $e->amount,
                'payment_method' => strtolower($e->payment_method ?? 'cash'),
                'status' => strtolower($e->status ?? 'approved'),
                'channel_badge' => $this->getChannelBadge($e->payment_method),
            ];
        }

        if (in_array($type, ['credit', 'debit'], true)) {
            $entries = array_values(array_filter($entries, fn ($e) => ($e['type'] ?? '') === $type));
        }

        // Sort chronological (Oldest to newest for running ledger)
        usort($entries, function ($a, $b) {
            return $a['sort_timestamp'] <=> $b['sort_timestamp'];
        });

        return $entries;
    }

    /**
     * Compute 6 KPI Summary Cards.
     */
    private function wholesaleCashAmount(int $tenantId, string $start, string $end): float
    {
        return (float) $this->accountQuery(TenantResellerInvoice::class, $tenantId)
            ->whereBetween(DB::raw('COALESCE(paid_at, created_at)'), [$start, $end])
            ->whereNotIn('payment_status', ['cancelled', 'CANCELLED'])
            ->where('paid_amount', '>', 0)
            ->whereRaw('LOWER(payment_method) = ?', ['cash'])
            ->sum('paid_amount');
    }

    protected function computeKpiSummary($tenantId, Carbon $startDate, Carbon $endDate, ?array $entries = null)
    {
        if ($entries !== null) {
            $customerCollections = 0.0;
            $wholesaleCollections = 0.0;
            $directIncomes = 0.0;
            $operatingExpenses = 0.0;
            $upstreamDisbursements = 0.0;
            $cashIn = 0.0;
            $cashOut = 0.0;
            $bankIn = 0.0;
            $bankOut = 0.0;

            foreach ($entries as $entry) {
                $amount = (float) ($entry['amount'] ?? 0);
                $source = $entry['source'] ?? '';
                $type = $entry['type'] ?? '';
                $isCash = strtolower((string) ($entry['payment_method'] ?? 'cash')) === 'cash';

                if ($type === 'credit') {
                    if ($isCash) {
                        $cashIn += $amount;
                    } else {
                        $bankIn += $amount;
                    }
                } else {
                    if ($isCash) {
                        $cashOut += $amount;
                    } else {
                        $bankOut += $amount;
                    }
                }

                if ($source === 'customer_payment') {
                    $customerCollections += $amount;
                } elseif ($source === 'wholesale_billing') {
                    if ($type === 'credit') {
                        $wholesaleCollections += $amount;
                    } else {
                        $upstreamDisbursements += $amount;
                    }
                } elseif ($source === 'upstream_payment') {
                    $upstreamDisbursements += $amount;
                } elseif ($source === 'expense_voucher') {
                    if ($type === 'credit') {
                        $directIncomes += $amount;
                    } else {
                        $operatingExpenses += $amount;
                    }
                }
            }

            $grossRevenue = $customerCollections + $wholesaleCollections + $directIncomes;
            $totalOutflow = $operatingExpenses + $upstreamDisbursements;
            $netProfit = $grossRevenue - $totalOutflow;
            $profitMargin = $grossRevenue > 0 ? round(($netProfit / $grossRevenue) * 100, 1) : 0;
            $grossMargin = $grossRevenue > 0 ? round((($grossRevenue - $upstreamDisbursements) / $grossRevenue) * 100, 1) : 0;
            $cashNet = $cashIn - $cashOut;
            $bankNet = $bankIn - $bankOut;

            $pendingApprovals = $this->accountQuery(TenantExpenseTransaction::class, $tenantId)
                ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->whereIn('status', ['pending', 'PENDING'])
                ->count();

            return [
                'gross_revenue' => $grossRevenue,
                'upstream_cogs' => $upstreamDisbursements,
                'operating_expenses' => $operatingExpenses,
                'total_outflow' => $totalOutflow,
                'net_profit' => $netProfit,
                'profit_margin' => $profitMargin,
                'gross_margin' => $grossMargin,
                'cash_net' => $cashNet,
                'bank_net' => $bankNet,
                'pending_approvals' => $pendingApprovals,
            ];
        }

        $startStr = $startDate->toDateTimeString();
        $endStr = $endDate->toDateTimeString();

        // 1. Total Customer Collections
        $customerCollections = (float) $this->accountQuery(TenantCustomerPayment::class, $tenantId)
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('paid_at', [$startStr, $endStr])
                  ->orWhere(function ($sub) use ($startStr, $endStr) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$startStr, $endStr]);
                  });
            })
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED'])
            ->sum('amount');

        // 2. Total Wholesale Collections
        $wholesaleCollections = (float) $this->accountQuery(TenantResellerInvoice::class, $tenantId)
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('paid_at', [$startStr, $endStr])
                  ->orWhere(function ($sub) use ($startStr, $endStr) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$startStr, $endStr]);
                  });
            })
            ->where('paid_amount', '>', 0)
            ->whereNotIn('payment_status', ['cancelled', 'CANCELLED'])
            ->sum('paid_amount');

        // 3. Direct Incomes & Operating Expenses
        $expTransactions = $this->accountQuery(TenantExpenseTransaction::class, $tenantId)
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->whereIn('status', ['approved', 'APPROVED'])
            ->get(['type', 'amount', 'payment_method']);

        $directIncomes = (float) $expTransactions->filter(fn($t) => strtolower($t->type) === 'income')->sum('amount');
        $operatingExpenses = (float) $expTransactions->filter(fn($t) => strtolower($t->type) === 'expense')->sum('amount');

        // 4. Upstream Carrier Bandwidth Disbursements (COGS)
        $upstreamDisbursements = (float) $this->accountQuery(TenantUpstreamPayment::class, $tenantId)
            ->whereBetween('paid_at', [$startStr, $endStr])
            ->sum('amount');

        $wholesaleCashOut = 0.0;
        $wholesaleBankOut = 0.0;
        if ($this->resellerAccountPortal()) {
            $upstreamDisbursements += $wholesaleCollections;
            $wholesaleCashOut = $this->wholesaleCashAmount($tenantId, $startStr, $endStr);
            $wholesaleBankOut = $wholesaleCollections - $wholesaleCashOut;
            $wholesaleCollections = 0.0;
        }

        $resellerCommissionExpense = $this->resellerCommissionExpenseAmount($tenantId, $startStr, $endStr);
        $grossRevenue = $customerCollections + $wholesaleCollections + $directIncomes;
        $totalOutflow = $operatingExpenses + $upstreamDisbursements + $resellerCommissionExpense;
        $netProfit = $grossRevenue - $totalOutflow;
        $profitMargin = $grossRevenue > 0 ? round(($netProfit / $grossRevenue) * 100, 1) : 0;
        $grossMargin = $grossRevenue > 0 ? round((($grossRevenue - ($upstreamDisbursements + $resellerCommissionExpense)) / $grossRevenue) * 100, 1) : 0;

        // Cash vs Bank Inflow/Outflow
        $cashCustIn = (float) $this->accountQuery(TenantCustomerPayment::class, $tenantId)
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('paid_at', [$startStr, $endStr])
                  ->orWhere(function ($sub) use ($startStr, $endStr) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$startStr, $endStr]);
                  });
            })
            ->whereRaw('LOWER(payment_method) = ?', ['cash'])
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED'])
            ->sum('amount');

        $cashInc = (float) $expTransactions->filter(fn($t) => strtolower($t->type) === 'income' && strtolower($t->payment_method) === 'cash')->sum('amount');
        $cashIn = $cashCustIn + $cashInc;

        $cashExpOut = (float) $expTransactions->filter(fn($t) => strtolower($t->type) === 'expense' && strtolower($t->payment_method) === 'cash')->sum('amount');
        $cashUpstreamOut = (float) $this->accountQuery(TenantUpstreamPayment::class, $tenantId)
            ->whereBetween('paid_at', [$startStr, $endStr])
            ->whereRaw('LOWER(payment_method) = ?', ['cash'])
            ->sum('amount');
        $cashOut = $cashExpOut + $cashUpstreamOut + $wholesaleCashOut;
        $cashNet = $cashIn - $cashOut;

        $bankIn = ($grossRevenue - $cashIn);
        $bankExpOut = (float) $expTransactions->filter(fn($t) => strtolower($t->type) === 'expense' && strtolower($t->payment_method) !== 'cash')->sum('amount');
        $bankUpstreamOut = (float) $this->accountQuery(TenantUpstreamPayment::class, $tenantId)
            ->whereBetween('paid_at', [$startStr, $endStr])
            ->whereRaw('LOWER(payment_method) != ?', ['cash'])
            ->sum('amount');
        $bankOut = $bankExpOut + $bankUpstreamOut + $wholesaleBankOut;
        $bankNet = $bankIn - $bankOut;

        $pendingApprovals = $this->accountQuery(TenantExpenseTransaction::class, $tenantId)
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->whereIn('status', ['pending', 'PENDING'])
            ->count();

        return [
            'gross_revenue' => $grossRevenue,
            'upstream_cogs' => $upstreamDisbursements,
            'operating_expenses' => $operatingExpenses,
            'total_outflow' => $totalOutflow,
            'net_profit' => $netProfit,
            'profit_margin' => $profitMargin,
            'gross_margin' => $grossMargin,
            'cash_net' => $cashNet,
            'bank_net' => $bankNet,
            'pending_approvals' => $pendingApprovals,
        ];
    }

    /**
     * Compute Statement of Profit & Loss (Income Statement with ISP COGS).
     */
    protected function computeProfitAndLossStatement($tenantId, Carbon $startDate, Carbon $endDate, string $resellerId = 'all')
    {
        $startStr = $startDate->toDateTimeString();
        $endStr = $endDate->toDateTimeString();
        $isSpecificReseller = !$this->resellerAccountPortal() && is_numeric($resellerId);

        // 1. Revenue Streams
        $retailQuery = $this->accountQuery(TenantCustomerPayment::class, $tenantId)
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('paid_at', [$startStr, $endStr])
                  ->orWhere(function ($sub) use ($startStr, $endStr) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$startStr, $endStr]);
                  });
            })
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED', 'failed', 'FAILED', 'pending', 'PENDING']);
        $this->applyCustomerResellerFilter($retailQuery, $resellerId);
        $retailRevenue = (float) $retailQuery->sum('amount');

        $wholesaleRevenue = 0.0;
        if ($this->resellerAccountPortal() || $resellerId !== 'direct') {
            $wsQuery = $this->accountQuery(TenantResellerInvoice::class, $tenantId)
                ->where(function ($q) use ($startStr, $endStr) {
                    $q->whereBetween('paid_at', [$startStr, $endStr])
                      ->orWhere(function ($sub) use ($startStr, $endStr) {
                          $sub->whereNull('paid_at')->whereBetween('created_at', [$startStr, $endStr]);
                      });
                })
                ->where('paid_amount', '>', 0)
                ->whereNotIn('payment_status', ['cancelled', 'CANCELLED']);
            if ($isSpecificReseller) {
                $wsQuery->where('reseller_id', (int) $resellerId);
            }
            $wholesaleRevenue = (float) $wsQuery->sum('paid_amount');
        }

        $directIncomes = $this->accountQuery(TenantExpenseTransaction::class, $tenantId)->with('category')
            ->whereIn('type', ['income', 'INCOME'])
            ->whereIn('status', ['approved', 'APPROVED'])
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get();

        $directIncomeGroups = [];
        $totalDirectIncome = 0;
        foreach ($directIncomes as $inc) {
            $name = $inc->category->name ?? __('Other Operating Revenue');
            $directIncomeGroups[$name] = ($directIncomeGroups[$name] ?? 0) + (float) $inc->amount;
            $totalDirectIncome += (float) $inc->amount;
        }

        $wholesaleCost = $this->resellerAccountPortal() ? $wholesaleRevenue : 0.0;
        $wholesaleRevenue -= $wholesaleCost;
        $totalGrossRevenue = $retailRevenue + $wholesaleRevenue + $totalDirectIncome;

        // 2. Cost of Goods Sold (COGS - Upstream Bandwidth & Transmission)
        $upstreamPayments = $this->accountQuery(TenantUpstreamPayment::class, $tenantId)->with('provider')
            ->whereBetween('paid_at', [$startStr, $endStr])
            ->get();

        $cogsGroups = $wholesaleCost > 0 ? [__('Wholesale Payments') => $wholesaleCost] : [];
        $totalCogs = $wholesaleCost;
        $resellerCommissionExpense = $this->resellerCommissionExpenseAmount($tenantId, $startStr, $endStr);
        if ($resellerCommissionExpense > 0) {
            $cogsGroups[__('Reseller Partner Commission')] = $resellerCommissionExpense;
            $totalCogs += $resellerCommissionExpense;
        }
        foreach ($upstreamPayments as $up) {
            $cName = $up->provider->name ?? __('Upstream Bandwidth');
            $cogsGroups[$cName] = ($cogsGroups[$cName] ?? 0) + (float) $up->amount;
            $totalCogs += (float) $up->amount;
        }

        $grossProfit = $totalGrossRevenue - $totalCogs;
        $grossMarginPercent = $totalGrossRevenue > 0 ? round(($grossProfit / $totalGrossRevenue) * 100, 1) : 0;

        // 3. Operating Expenses Streams (OPEX)
        $expenses = $this->accountQuery(TenantExpenseTransaction::class, $tenantId)->with('category')
            ->whereIn('type', ['expense', 'EXPENSE'])
            ->whereIn('status', ['approved', 'APPROVED'])
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get();

        $expenseGroups = [];
        $totalExpenses = 0;
        foreach ($expenses as $exp) {
            $name = $exp->category->name ?? __('General & Admin Expense');
            $expenseGroups[$name] = ($expenseGroups[$name] ?? 0) + (float) $exp->amount;
            $totalExpenses += (float) $exp->amount;
        }

        $netOperatingProfit = $grossProfit - $totalExpenses;
        $netProfitMargin = $totalGrossRevenue > 0 ? round(($netOperatingProfit / $totalGrossRevenue) * 100, 1) : 0;

        return [
            'retail_revenue' => $retailRevenue,
            'wholesale_revenue' => $wholesaleRevenue,
            'direct_income_groups' => $directIncomeGroups,
            'total_direct_income' => $totalDirectIncome,
            'total_gross_revenue' => $totalGrossRevenue,
            'cogs_groups' => $cogsGroups,
            'total_cogs' => $totalCogs,
            'gross_profit' => $grossProfit,
            'gross_margin' => $grossMarginPercent,
            'expense_groups' => $expenseGroups,
            'total_expenses' => $totalExpenses,
            'net_profit' => $netOperatingProfit,
            'profit_margin' => $netProfitMargin,
        ];
    }

    /**
     * Sum reseller commissions on customer payments for ISP Admin P&L and KPIs.
     */
    protected function resellerCommissionExpenseAmount(int $tenantId, string $startStr, string $endStr): float
    {
        if ($this->resellerAccountPortal() || ! \Illuminate\Support\Facades\Schema::hasColumn('tenant_customer_payments', 'reseller_commission')) {
            return 0.0;
        }

        return (float) $this->accountQuery(TenantCustomerPayment::class, $tenantId)
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('paid_at', [$startStr, $endStr])
                  ->orWhere(function ($sub) use ($startStr, $endStr) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$startStr, $endStr]);
                  });
            })
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED'])
            ->sum('reseller_commission');
    }

    /**
     * Compute Cashbook and Bank Summary.
     */
    protected function computeCashAndBankSummary($tenantId, Carbon $startDate, Carbon $endDate, $openingBalance, string $resellerId = 'all')
    {
        $startStr = $startDate->toDateTimeString();
        $endStr = $endDate->toDateTimeString();

        // 1. Cash Inflows & Outflows
        $cashInQuery = $this->accountQuery(TenantCustomerPayment::class, $tenantId)
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('paid_at', [$startStr, $endStr])
                  ->orWhere(function ($sub) use ($startStr, $endStr) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$startStr, $endStr]);
                  });
            })
            ->whereRaw('LOWER(payment_method) = ?', ['cash'])
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED', 'failed', 'FAILED', 'pending', 'PENDING']);
        $this->applyCustomerResellerFilter($cashInQuery, $resellerId);
        $cashIn = (float) $cashInQuery->sum('amount');

        $cashIncome = (float) $this->accountQuery(TenantExpenseTransaction::class, $tenantId)
            ->whereIn('type', ['income', 'INCOME'])
            ->whereRaw('LOWER(payment_method) = ?', ['cash'])
            ->whereIn('status', ['approved', 'APPROVED'])
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        $totalCashIn = $cashIn + $cashIncome;

        $cashExpOut = (float) $this->accountQuery(TenantExpenseTransaction::class, $tenantId)
            ->whereIn('type', ['expense', 'EXPENSE'])
            ->whereRaw('LOWER(payment_method) = ?', ['cash'])
            ->whereIn('status', ['approved', 'APPROVED'])
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        $cashUpstreamOut = (float) $this->accountQuery(TenantUpstreamPayment::class, $tenantId)
            ->whereBetween('paid_at', [$startStr, $endStr])
            ->whereRaw('LOWER(payment_method) = ?', ['cash'])
            ->sum('amount');

        $totalCashOut = $cashExpOut + $cashUpstreamOut;

        // 2. Bank & Digital MFS Inflows & Outflows
        $bankInQuery = $this->accountQuery(TenantCustomerPayment::class, $tenantId)
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('paid_at', [$startStr, $endStr])
                  ->orWhere(function ($sub) use ($startStr, $endStr) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$startStr, $endStr]);
                  });
            })
            ->whereRaw('LOWER(payment_method) != ?', ['cash'])
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED', 'failed', 'FAILED', 'pending', 'PENDING']);
        $this->applyCustomerResellerFilter($bankInQuery, $resellerId);
        $bankIn = (float) $bankInQuery->sum('amount') + (float) $this->accountQuery(TenantExpenseTransaction::class, $tenantId)
            ->whereIn('type', ['income', 'INCOME'])
            ->whereRaw('LOWER(payment_method) != ?', ['cash'])
            ->whereIn('status', ['approved', 'APPROVED'])
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        $bankExpOut = (float) $this->accountQuery(TenantExpenseTransaction::class, $tenantId)
            ->whereIn('type', ['expense', 'EXPENSE'])
            ->whereRaw('LOWER(payment_method) != ?', ['cash'])
            ->whereIn('status', ['approved', 'APPROVED'])
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        $bankUpstreamOut = (float) $this->accountQuery(TenantUpstreamPayment::class, $tenantId)
            ->whereBetween('paid_at', [$startStr, $endStr])
            ->whereRaw('LOWER(payment_method) != ?', ['cash'])
            ->sum('amount');

        $wholesalePaid = (float) $this->accountQuery(TenantResellerInvoice::class, $tenantId)
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('paid_at', [$startStr, $endStr])
                  ->orWhere(function ($sub) use ($startStr, $endStr) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$startStr, $endStr]);
                  });
            })
            ->where('paid_amount', '>', 0)
            ->whereNotIn('payment_status', ['cancelled', 'CANCELLED'])
            ->sum('paid_amount');
        $totalBankOut = $bankExpOut + $bankUpstreamOut;
        if ($this->resellerAccountPortal()) {
            $wholesaleCash = $this->wholesaleCashAmount($tenantId, $startStr, $endStr);
            $totalCashOut += $wholesaleCash;
            $totalBankOut += $wholesalePaid - $wholesaleCash;
        } else {
            $bankIn += $wholesalePaid;
        }

        $approvedHandovers = $this->resellerAccountPortal()
            ? (float) TenantDailyCashHandover::where('tenant_id', $tenantId)
                ->where('reseller_id', request()->user()->reseller_id)
                ->where('status', 'approved')
                ->whereBetween('handover_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->sum('handed_over_amount')
            : 0.0;

        return [
            'approved_handovers' => $approvedHandovers,
            'cash_in' => $totalCashIn,
            'cash_out' => $totalCashOut,
            'cash_net' => $totalCashIn - $totalCashOut,
            'bank_in' => $bankIn,
            'bank_out' => $totalBankOut,
            'bank_net' => $bankIn - $totalBankOut,
            'total_net' => ($totalCashIn + $bankIn) - ($totalCashOut + $totalBankOut),
        ];
    }

    /**
     * Compute Chart of Accounts Head-wise summary.
     */
    protected function computeHeadWiseSummary($tenantId, Carbon $startDate, Carbon $endDate, string $resellerId = 'all')
    {
        $startStr = $startDate->toDateTimeString();
        $endStr = $endDate->toDateTimeString();

        $heads = [];

        // 1. Customer Subscriptions Head
        $subQuery = $this->accountQuery(TenantCustomerPayment::class, $tenantId)
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('paid_at', [$startStr, $endStr])
                  ->orWhere(function ($sub) use ($startStr, $endStr) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$startStr, $endStr]);
                  });
            })
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED', 'failed', 'FAILED', 'pending', 'PENDING']);
        $this->applyCustomerResellerFilter($subQuery, $resellerId);
        $subSum = (float) $subQuery->sum('amount');

        $heads[] = [
            'code' => 'INC-RETAIL',
            'name' => __('Customer Retail Subscriptions'),
            'type' => 'income',
            'debit' => 0,
            'credit' => $subSum,
            'net' => $subSum,
        ];

        // 2. Wholesale Billing Head
        $wsSum = (float) $this->accountQuery(TenantResellerInvoice::class, $tenantId)
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('paid_at', [$startStr, $endStr])
                  ->orWhere(function ($sub) use ($startStr, $endStr) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$startStr, $endStr]);
                  });
            })
            ->where('paid_amount', '>', 0)
            ->whereNotIn('payment_status', ['cancelled', 'CANCELLED'])
            ->sum('paid_amount');

        $heads[] = [
            'code' => $this->resellerAccountPortal() ? 'EXP-WHOLESALE' : 'INC-WHOLESALE',
            'name' => $this->resellerAccountPortal() ? __('Wholesale Payments') : __('Reseller Wholesale Billing'),
            'type' => $this->resellerAccountPortal() ? 'expense' : 'income',
            'debit' => $this->resellerAccountPortal() ? $wsSum : 0,
            'credit' => $this->resellerAccountPortal() ? 0 : $wsSum,
            'net' => $this->resellerAccountPortal() ? -$wsSum : $wsSum,
        ];

        // 3. Upstream Bandwidth COGS Head
        $upstreamSum = (float) $this->accountQuery(TenantUpstreamPayment::class, $tenantId)
            ->whereBetween('paid_at', [$startStr, $endStr])
            ->sum('amount');

        if ($upstreamSum > 0) {
            $heads[] = [
                'code' => 'EXP-UPSTREAM-COGS',
                'name' => __('Upstream Bandwidth & Transmission (COGS)'),
                'type' => 'expense',
                'debit' => $upstreamSum,
                'credit' => 0,
                'net' => -$upstreamSum,
            ];
        }

        // 4. Category heads from Expense Transactions
        $categories = $this->accountQuery(TenantExpenseCategory::class, $tenantId)->get();

        foreach ($categories as $cat) {
            $txns = $this->accountQuery(TenantExpenseTransaction::class, $tenantId)
                ->where('category_id', $cat->id)
                ->whereIn('status', ['approved', 'APPROVED'])
                ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->get();

            if ($txns->isEmpty()) {
                continue;
            }

            $isExpense = strtolower($cat->type) === 'expense';
            $debit = $isExpense ? (float) $txns->sum('amount') : 0;
            $credit = !$isExpense ? (float) $txns->sum('amount') : 0;

            $heads[] = [
                'code' => $cat->code ?? ('ACC-' . $cat->id),
                'name' => $cat->name,
                'type' => strtolower($cat->type),
                'debit' => $debit,
                'credit' => $credit,
                'net' => $credit - $debit,
            ];
        }

        return $heads;
    }

    /**
     * Resolve badge styling for payment channels.
     */
    protected function getChannelBadge($method)
    {
        $map = [
            'cash' => ['label' => __('Cash'), 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'icon' => 'fas fa-money-bill-wave'],
            'bank' => ['label' => __('Bank Trf'), 'class' => 'bg-cyan-50 text-cyan-700 border-cyan-200', 'icon' => 'fas fa-building-columns'],
            'bkash' => ['label' => __('bKash'), 'class' => 'bg-pink-50 text-pink-700 border-pink-200', 'icon' => 'fas fa-mobile-screen'],
            'nagad' => ['label' => __('Nagad'), 'class' => 'bg-amber-50 text-amber-700 border-amber-200', 'icon' => 'fas fa-mobile-screen'],
            'rocket' => ['label' => __('Rocket'), 'class' => 'bg-purple-50 text-purple-700 border-purple-200', 'icon' => 'fas fa-mobile-screen'],
            'cheque' => ['label' => __('Cheque'), 'class' => 'bg-blue-50 text-blue-700 border-blue-200', 'icon' => 'fas fa-money-check'],
            'online' => ['label' => __('Online PGW'), 'class' => 'bg-violet-50 text-violet-700 border-violet-200', 'icon' => 'fas fa-globe'],
        ];

        return $map[strtolower($method ?? 'cash')] ?? ['label' => __(ucfirst($method ?? 'Cash')), 'class' => 'bg-slate-100 text-slate-700 border-slate-200', 'icon' => 'fas fa-wallet'];
    }
}
