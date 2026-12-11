<?php

namespace App\Http\Controllers\Tenant\Reseller;

use App\Http\Controllers\Controller;
use App\Models\TenantReseller;
use App\Models\TenantResellerWalletTransaction;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResellerLedgerController extends Controller
{
    private function isResellerPortal(): bool
    {
        abort_if(Auth::user()?->isResellerCollector(), 403, __('Unauthorized.'));

        return Auth::user()?->reseller_id !== null || request()->routeIs('reseller.*');
    }

    /**
     * Resolve the active authenticated Reseller and Tenant for reseller portal actions.
     */
    private function getResellerData(): array
    {
        $user = Auth::user();
        $reseller = $user?->reseller;
        $tenant = $user?->tenant;
        abort_unless($reseller && $tenant && (int) $reseller->tenant_id === (int) $tenant->id, 403);

        return [$user, $reseller, $tenant];
    }

    /**
     * Display Recharge & Adjustment Ledger page.
     */
    public function index(Request $request): View
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalIndex($request);
        }

        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(404, __('Tenant record not found.'));
        }

        $search = $request->input('search');
        $selectedResellerId = $request->input('reseller_id');
        $type = $request->input('type'); // CREDIT or DEBIT
        $paymentMethod = $request->input('payment_method');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $perPage = (int) $request->input('per_page', 20);
        if ($perPage <= 0 || $perPage > 500) {
            $perPage = 20;
        }

        // All Resellers for filter dropdown
        $allResellers = TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get();

        // Query Transactions
        $query = TenantResellerWalletTransaction::where('tenant_id', $tenant->id)
            ->with(['reseller', 'creator']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('trx_id', 'like', "%{$search}%")
                  ->orWhere('reference_no', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('reseller', function ($rq) use ($search) {
                      $rq->where('name', 'like', "%{$search}%")
                         ->orWhere('code', 'like', "%{$search}%")
                         ->orWhere('prefix', 'like', "%{$search}%");
                  });
            });
        }

        if ($selectedResellerId) {
            $query->where('reseller_id', $selectedResellerId);
        }

        if ($type) {
            $query->where('type', $type);
        }

        if ($paymentMethod) {
            $query->where('payment_method', $paymentMethod);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', Carbon::parse($dateFrom)->startOfDay());
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', Carbon::parse($dateTo)->endOfDay());
        }

        $transactions = $query->latest('id')->paginate($perPage)->withQueryString();

        // 2-Tier Filter State
        $activeMoreCount = 0;
        if (!empty($paymentMethod)) $activeMoreCount++;
        if (!empty($dateFrom)) $activeMoreCount++;
        if (!empty($dateTo)) $activeMoreCount++;
        $isMoreOpen = $activeMoreCount > 0;

        // 6 KPI Metric Calculations
        $baseTrx = TenantResellerWalletTransaction::where('tenant_id', $tenant->id);
        $totalCreditRecharges = (float) (clone $baseTrx)->where('type', 'CREDIT')->sum('amount');
        $totalDebits = (float) (clone $baseTrx)->where('type', 'DEBIT')->sum('amount');
        $totalTransactionsCount = (clone $baseTrx)->count();
        $creditCount = (clone $baseTrx)->where('type', 'CREDIT')->count();
        $debitCount = (clone $baseTrx)->where('type', 'DEBIT')->count();

        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();
        $thisMonthVolume = (float) (clone $baseTrx)
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        // Distinct payment methods used for filter
        $availableMethods = TenantResellerWalletTransaction::where('tenant_id', $tenant->id)
            ->whereNotNull('payment_method')
            ->distinct()
            ->pluck('payment_method');

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.resellers.wallets.ledger', compact(
            'tenant',
            'transactions',
            'allResellers',
            'availableMethods',
            'totalCreditRecharges',
            'totalDebits',
            'thisMonthVolume',
            'totalTransactionsCount',
            'creditCount',
            'debitCount',
            'activeMoreCount',
            'isMoreOpen',
            'search',
            'selectedResellerId',
            'type',
            'paymentMethod',
            'dateFrom',
            'dateTo',
            'perPage',
            'currencySymbol'
        ));
    }

    private function filteredWalletRecords(Request $request, int $tenantId, int $resellerId): array
    {
        $search = trim($request->string('search')->toString());
        $type = strtoupper($request->string('type', 'all')->toString());
        $type = $type === 'ALL' ? 'all' : $type;
        $method = strtoupper($request->string('payment_method', 'all')->toString());
        $method = $method === 'ALL' ? 'all' : $method;
        $month = $request->string('month', 'all')->toString();
        $dates = $request->validate(['date_from' => 'nullable|date_format:Y-m-d', 'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from']);

        $query = TenantResellerWalletTransaction::where('tenant_id', $tenantId)->where('reseller_id', $resellerId);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('trx_id', 'like', "%{$search}%")
                  ->orWhere('reference_no', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($type !== 'all') {
            $query->where('type', $type);
        }
        if ($method !== 'all') {
            $query->where('payment_method', $method);
        }
        if (preg_match('/^\d{4}-(?:0[1-9]|1[0-2])$/', $month)) {
            $startOfMonth = Carbon::createFromFormat('!Y-m', $month);
            $query->whereBetween('created_at', [$startOfMonth, $startOfMonth->copy()->endOfMonth()]);
        }
        if (!empty($dates['date_from'])) {
            $query->where('created_at', '>=', Carbon::parse($dates['date_from'])->startOfDay());
        }
        if (!empty($dates['date_to'])) {
            $query->where('created_at', '<=', Carbon::parse($dates['date_to'])->endOfDay());
        }

        return [$query, $search, $type, $method, $month];
    }

    private function resellerPortalIndex(Request $request): View
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        $resellerId = $reseller->id;
        $tenantId = $tenant->id;

        [$query, $search, $type, $method, $month] = $this->filteredWalletRecords($request, $tenantId, $resellerId);
        $pageSizes = [10, 15, 20, 30, 50, 100, 250, 500];
        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, $pageSizes, true)) {
            $perPage = 20;
        }

        $filteredTotals = clone $query;
        $transactions = $query->with(['creator'])->latest('id')->paginate($perPage)->withQueryString();

        $walletBalance = (float) ($reseller->wallet_balance ?? 0);
        $creditLimit = (float) ($reseller->credit_limit ?? 0);
        $totalAvailable = (float) ($reseller->total_available_balance ?? ($walletBalance + $creditLimit));

        $stats = [
            'wallet_balance' => $walletBalance,
            'credit_limit' => $creditLimit,
            'total_available' => $totalAvailable,
            'total_credits' => (float) (clone $filteredTotals)->where('type', 'CREDIT')->sum('amount'),
            'total_debits' => (float) (clone $filteredTotals)->where('type', 'DEBIT')->sum('amount'),
            'total_count' => (int) (clone $filteredTotals)->count(),
        ];

        $availableMonths = TenantResellerWalletTransaction::where('tenant_id', $tenantId)
            ->where('reseller_id', $resellerId)
            ->selectRaw((new TenantResellerWalletTransaction)->getConnection()->getDriverName() === 'sqlite'
                ? "DISTINCT strftime('%Y-%m', created_at) as m"
                : "DISTINCT DATE_FORMAT(created_at, '%Y-%m') as m")
            ->orderByDesc('m')
            ->pluck('m')
            ->filter()
            ->values();

        $availableMethods = TenantResellerWalletTransaction::where('tenant_id', $tenantId)
            ->where('reseller_id', $resellerId)
            ->whereNotNull('payment_method')
            ->distinct()
            ->pluck('payment_method')
            ->filter()
            ->values();

        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $isResellerPortal = true;
        $allResellers = collect([$reseller]);
        $totalCreditRecharges = (float) ($stats['total_credit'] ?? 0);
        $totalDebits = (float) ($stats['total_debit'] ?? 0);
        $thisMonthVolume = (float) ($stats['month_volume'] ?? 0);
        $totalTransactionsCount = (int) ($stats['total_count'] ?? 0);
        $creditCount = (int) ($stats['credit_count'] ?? 0);
        $debitCount = (int) ($stats['debit_count'] ?? 0);
        $selectedResellerId = $resellerId;
        $paymentMethod = $method;
        $dateFrom = $request->input('date_from', '');
        $dateTo = $request->input('date_to', '');
        $activeMoreCount = ($paymentMethod !== '' ? 1 : 0) + ($dateFrom !== '' ? 1 : 0) + ($dateTo !== '' ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        return view('tenant.resellers.wallets.ledger', compact(
            'authUser',
            'reseller',
            'allResellers',
            'tenant',
            'transactions',
            'stats',
            'totalCreditRecharges',
            'totalDebits',
            'thisMonthVolume',
            'totalTransactionsCount',
            'creditCount',
            'debitCount',
            'activeMoreCount',
            'isMoreOpen',
            'search',
            'selectedResellerId',
            'type',
            'paymentMethod',
            'method',
            'dateFrom',
            'dateTo',
            'month',
            'perPage',
            'pageSizes',
            'availableMonths',
            'availableMethods',
            'currencySymbol',
            'isResellerPortal'
        ));
    }

    public function show(int $id): JsonResponse
    {
        if ($this->isResellerPortal()) {
            [$authUser, $reseller, $tenant] = $this->getResellerData();
            $trx = TenantResellerWalletTransaction::where('tenant_id', $tenant->id)
                ->where('reseller_id', $reseller->id)
                ->with(['creator', 'reseller'])
                ->findOrFail($id);
        } else {
            $tenant = Auth::user()?->tenant;
            abort_unless($tenant, 404, __('Tenant record not found.'));
            $trx = TenantResellerWalletTransaction::where('tenant_id', $tenant->id)
                ->with(['creator', 'reseller'])
                ->findOrFail($id);
            $reseller = $trx->reseller;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $trx->id,
                'trx_id' => $trx->trx_id,
                'type' => $trx->type,
                'type_badge' => $trx->type_badge,
                'amount' => (float) $trx->amount,
                'balance_before' => (float) $trx->balance_before,
                'balance_after' => (float) $trx->balance_after,
                'payment_method' => $trx->payment_method,
                'reference_no' => $trx->reference_no,
                'description' => $trx->description,
                'created_at' => $trx->created_at ? $trx->created_at->format('d M Y, h:i:s A') : 'N/A',
                'created_by' => $trx->creator?->name ?? 'System Automated',
                'reseller_name' => $reseller?->name ?? 'N/A',
                'reseller_code' => $reseller?->code ?? 'N/A',
                'tenant_name' => $tenant->company_name ?? $tenant->name,
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        if ($this->isResellerPortal()) {
            [$authUser, $reseller, $tenant] = $this->getResellerData();
            [$query] = $this->filteredWalletRecords($request, $tenant->id, $reseller->id);
            $filename = 'wallet_ledger_' . ($reseller->code ?? 'RES') . '_' . now()->format('Ymd_His') . '.csv';
        } else {
            $tenant = Auth::user()?->tenant;
            abort_unless($tenant, 404, __('Tenant record not found.'));
            $query = TenantResellerWalletTransaction::where('tenant_id', $tenant->id)->with(['reseller', 'creator']);
            if ($search = $request->input('search')) {
                $query->where(function ($q) use ($search) {
                    $q->where('trx_id', 'like', "%{$search}%")
                      ->orWhere('reference_no', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%")
                      ->orWhereHas('reseller', fn ($rq) => $rq->where('name', 'like', "%{$search}%"));
                });
            }
            if ($type = $request->input('type')) {
                $query->where('type', strtoupper($type));
            }
            if ($dateFrom = $request->input('date_from')) {
                $query->whereDate('created_at', '>=', $dateFrom);
            }
            if ($dateTo = $request->input('date_to')) {
                $query->whereDate('created_at', '<=', $dateTo);
            }
            $filename = 'wallet_ledger_all_' . now()->format('Ymd_His') . '.csv';
        }

        $transactions = $query->latest('id')->get();

        return response()->streamDownload(function () use ($transactions) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['#', 'Trx ID', 'Type', 'Amount', 'Balance Before', 'Balance After', 'Method', 'Reference No', 'Description', 'Date & Time']);
            foreach ($transactions as $idx => $t) {
                fputcsv($handle, [
                    $idx + 1,
                    $t->trx_id,
                    $t->type,
                    $t->amount,
                    $t->balance_before,
                    $t->balance_after,
                    $t->payment_method ?? 'N/A',
                    $t->reference_no ?? 'N/A',
                    $t->description ?? '',
                    $t->created_at ? $t->created_at->format('Y-m-d H:i:s') : 'N/A',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function printReport(Request $request): View
    {
        if ($this->isResellerPortal()) {
            [$authUser, $reseller, $tenant] = $this->getResellerData();
            [$query, $search, $type, $method, $month] = $this->filteredWalletRecords($request, $tenant->id, $reseller->id);
        } else {
            $authUser = Auth::user();
            $tenant = $authUser?->tenant;
            abort_unless($tenant, 404, __('Tenant record not found.'));
            $reseller = null;
            $type = $request->input('type', 'all');
            $method = $request->input('payment_method', 'all');
            $month = $request->input('month', 'all');
            $query = TenantResellerWalletTransaction::where('tenant_id', $tenant->id)->with(['reseller', 'creator']);
            if ($search = $request->input('search')) {
                $query->where(function ($q) use ($search) {
                    $q->where('trx_id', 'like', "%{$search}%")
                      ->orWhere('reference_no', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }
            if ($type && $type !== 'all') {
                $query->where('type', strtoupper($type));
            }
            if ($dateFrom = $request->input('date_from')) {
                $query->whereDate('created_at', '>=', $dateFrom);
            }
            if ($dateTo = $request->input('date_to')) {
                $query->whereDate('created_at', '<=', $dateTo);
            }
        }

        $transactions = $query->with(['creator'])->latest('id')->get();
        $totalCredits = $transactions->where('type', 'CREDIT')->sum('amount');
        $totalDebits = $transactions->where('type', 'DEBIT')->sum('amount');
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.resellers.portal.portal_ledger_print', compact(
            'authUser',
            'reseller',
            'tenant',
            'transactions',
            'totalCredits',
            'totalDebits',
            'currencySymbol',
            'month',
            'type',
            'method'
        ));
    }

    /**
     * Print a single Reseller Wallet Transaction Voucher in a new tab.
     */
    public function printVoucher(int $id): View
    {
        if ($this->isResellerPortal()) {
            [$authUser, $reseller, $tenant] = $this->getResellerData();
            $trx = TenantResellerWalletTransaction::where('tenant_id', $tenant->id)
                ->where('reseller_id', $reseller->id)
                ->with(['reseller', 'creator'])
                ->findOrFail($id);
        } else {
            $user = Auth::user();
            $tenant = $user?->tenant ?? Tenant::find($user?->tenant_id ?? session('tenant_id'));
            abort_unless($tenant, 403);
            $trx = TenantResellerWalletTransaction::where('tenant_id', $tenant->id)
                ->with(['reseller', 'creator'])
                ->findOrFail($id);
            $reseller = $trx->reseller;
        }

        $isCredit = strtoupper((string) $trx->type) === 'CREDIT';

        return view('tenant.finance.document_voucher_print', [
            'tenant' => $tenant,
            'doc' => [
                'title' => __('Transaction Voucher') . ' #' . ($trx->trx_id ?: $trx->id),
                'print_label' => __('Print Transaction Voucher'),
                'subtitle' => __('Reseller Wallet Ledger Voucher'),
                'doc_title' => __('Transaction Voucher'),
                'doc_no' => $trx->trx_id ?: ('TRX-' . $trx->id),
                'doc_sub' => $trx->reference_no ? (__('Ref:') . ' ' . $trx->reference_no) : null,
                'doc_date' => $trx->created_at,
                'status_label' => $isCredit ? __('CREDIT (+)') : __('DEBIT (-)'),
                'status_class' => $isCredit ? '' : 'warn',
                'left_title' => __('Partner Details'),
                'left_rows' => [
                    ['label' => __('Partner'), 'value' => $reseller?->name ?? '—'],
                    ['label' => __('Partner Code'), 'value' => $reseller?->code ?? '—', 'mono' => true],
                    ['label' => __('Mobile'), 'value' => $reseller?->mobile ?? '—', 'mono' => true],
                ],
                'right_title' => __('Transaction Info'),
                'right_rows' => [
                    ['label' => __('Method'), 'value' => strtoupper((string) ($trx->payment_method ?: 'WALLET'))],
                    ['label' => __('Processed By'), 'value' => $trx->creator?->name ?? __('System')],
                    ['label' => __('Reference'), 'value' => $trx->reference_no ?: '—', 'mono' => true],
                ],
                'columns' => [
                    ['label' => '#', 'align' => 'ctr'],
                    ['label' => __('Description'), 'align' => ''],
                    ['label' => __('Before'), 'align' => 'num'],
                    ['label' => __('Amount'), 'align' => 'num'],
                    ['label' => __('After'), 'align' => 'num'],
                ],
                'items' => [[
                    ['value' => '1', 'align' => 'ctr'],
                    ['value' => $trx->description ?: __('Reseller Wallet Adjustment')],
                    ['value' => (float) ($trx->balance_before ?? 0), 'currency' => true, 'align' => 'num'],
                    ['value' => (float) $trx->amount, 'currency' => true, 'align' => 'num', 'style' => 'font-weight:700;color:' . ($isCredit ? '#047857' : '#b91c1c') . ';'],
                    ['value' => (float) ($trx->balance_after ?? 0), 'currency' => true, 'align' => 'num'],
                ]],
                'summary_rows' => [
                    ['label' => __('Balance Before'), 'value' => (float) ($trx->balance_before ?? 0), 'currency' => true],
                    ['label' => $isCredit ? __('Credited Amount') : __('Debited Amount'), 'value' => (float) $trx->amount, 'currency' => true, 'total' => true],
                    ['label' => __('Balance After'), 'value' => (float) ($trx->balance_after ?? 0), 'currency' => true],
                ],
                'notes' => $trx->description,
                'signatures' => [__('Prepared By'), __('Partner / Authorized')],
            ],
        ]);
    }
}
