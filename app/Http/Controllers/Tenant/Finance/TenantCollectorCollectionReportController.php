<?php

namespace App\Http\Controllers\Tenant\Finance;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantCustomerPayment;
use App\Models\TenantReseller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantCollectorCollectionReportController extends Controller
{
    /**
     * Get Current Active Tenant Workspace
     */
    protected function getTenant(): Tenant
    {
        $user = auth()->user();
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
     * Display Collector-Wise Collection Summary Report
     * Adheres strictly to AGENTS.md Rules (2.A, 2.B, 2.C, 2.D)
     */
    protected function resolveReportScope(?User $authUser): array
    {
        $isResellerUser = $authUser && ($authUser->isResellerUser() || !empty($authUser->reseller_id));
        $scopedResellerId = $isResellerUser ? (int) ($authUser->reseller_id ?? 0) : null;
        $isCollector = $authUser && $authUser->isCollector();

        return [$isResellerUser, $scopedResellerId, $isCollector];
    }

    protected function applyCollectionSummaryFilters($query, string $alias, string $partnerFilter, string $collectorFilter, string $search, ?Carbon $startDate, ?Carbon $endDate): void
    {
        $prefix = $alias !== '' ? $alias . '.' : '';

        if ($startDate && $endDate) {
            $query->whereBetween(DB::raw("COALESCE({$prefix}paid_at, {$prefix}created_at)"), [$startDate, $endDate]);
        }

        if ($partnerFilter === 'direct') {
            $query->whereNull($prefix . 'reseller_id');
        } elseif ($partnerFilter !== 'all' && !empty($partnerFilter)) {
            $query->where($prefix . 'reseller_id', (int) $partnerFilter);
        }

        if ($collectorFilter !== 'all' && !empty($collectorFilter)) {
            if ($collectorFilter === 'direct') {
                $query->whereNull($prefix . 'collected_by');
            } else {
                $query->where($prefix . 'collected_by', (int) $collectorFilter);
            }
        }

        if ($alias === 'p' && !empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('u.name', 'like', "%{$search}%")
                  ->orWhere('u.phone', 'like', "%{$search}%")
                  ->orWhere('u.email', 'like', "%{$search}%")
                  ->orWhere('r.name', 'like', "%{$search}%")
                  ->orWhere('r.code', 'like', "%{$search}%")
                  ->orWhere('p.invoice_no', 'like', "%{$search}%")
                  ->orWhere('c.name', 'like', "%{$search}%")
                  ->orWhere('c.username', 'like', "%{$search}%")
                  ->orWhere('c.customer_id', 'like', "%{$search}%")
                  ->orWhere('c.phone', 'like', "%{$search}%");
            });
        }
    }

    public function index(Request $request): View
    {
        $tenant = $this->getTenant();
        $authUser = Auth::user();
        [$isResellerUser, $scopedResellerId, $isCollector] = $this->resolveReportScope($authUser);

        // 1. Filter Parameters
        $period = $request->get('period', 'monthly'); // daily, monthly, yearly, all
        $partnerFilter = $isResellerUser ? (string) $scopedResellerId : (string) $request->get('partner_id', 'all');
        $collectorFilter = $isCollector ? (string) $authUser->id : (string) $request->get('collector_id', 'all');
        $search = trim($request->get('search', ''));
        $dateFrom = $request->get('date_from', '');
        $dateTo = $request->get('date_to', '');
        $selectedMonth = $request->get('month', Carbon::now()->format('Y-m'));
        $selectedYear = $request->get('year', Carbon::now()->format('Y'));
        $perPage = (int) $request->get('per_page', 20);
        if (!in_array($perPage, [10, 15, 20, 30, 50, 100, 250, 500])) {
            $perPage = 20;
        }

        // 2. Resolve Date Range based on Period
        [$startDate, $endDate, $periodLabel] = $this->resolveDateWindow($period, $selectedMonth, $selectedYear, $dateFrom, $dateTo);

        // 3. Overall KPI Metrics (Rule 2.B: Strictly 6 Cards)
        $todayStart = Carbon::today()->startOfDay();
        $todayEnd = Carbon::today()->endOfDay();
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();

        $todayCollectionsQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->whereBetween('paid_at', [$todayStart, $todayEnd])
            ->where('status', 'completed');
        $thisMonthCollectionsQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->where('status', 'completed');
        if ($isResellerUser) {
            $todayCollectionsQuery->where('reseller_id', $scopedResellerId);
            $thisMonthCollectionsQuery->where('reseller_id', $scopedResellerId);
        }
        if ($isCollector) {
            $todayCollectionsQuery->where('collected_by', $authUser->id);
            $thisMonthCollectionsQuery->where('collected_by', $authUser->id);
        }
        $todayCollections = (float) $todayCollectionsQuery->sum('amount');

        $thisMonthCollections = (float) $thisMonthCollectionsQuery->sum('amount');

        // Filtered Scope Query
        $baseQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where('status', 'completed');
        $this->applyCollectionSummaryFilters($baseQuery, '', $partnerFilter, $collectorFilter, '', $startDate, $endDate);
        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($customerQuery) use ($search) {
                        $customerQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('customer_id', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })
                    ->orWhereHas('collector', fn ($collectorQuery) => $collectorQuery->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('reseller', fn ($resellerQuery) => $resellerQuery->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            });
        }

        $filteredTotalAmount = (float) (clone $baseQuery)->sum('amount');
        $filteredTotalCount = (int) (clone $baseQuery)->count();
        $filteredCashAmount = (float) (clone $baseQuery)->where('payment_method', 'cash')->sum('amount');
        $filteredDigitalAmount = (float) (clone $baseQuery)->where('payment_method', '!=', 'cash')->sum('amount');
        $activeCollectorsCount = (int) (clone $baseQuery)->distinct('collected_by')->count('collected_by');

        // 4. Build Collector-Wise Aggregation Matrix
        $query = $this->buildSummaryBaseQuery($tenant->id, $partnerFilter, $collectorFilter, $search, $startDate, $endDate);
        $rows = $query->paginate($perPage)->withQueryString();

        $rows->getCollection()->transform(function ($row) {
            if ((string) $row->collector_id === 'online') {
                $row->collector_name = __('Online / Self');
            } elseif ((string) $row->collector_id === '0' || (int) $row->collector_id === 0) {
                $row->collector_name = __('Direct / Office (Unassigned)');
            }
            return $row;
        });

        // 6. Load Dropdown Options (role-scoped)
        $resellers = TenantReseller::where('tenant_id', $tenant->id)
            ->when($isResellerUser, fn ($q) => $q->where('id', $scopedResellerId))
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $allCollectors = User::where('tenant_id', $tenant->id)
            ->when($isResellerUser, fn ($q) => $q->where('reseller_id', $scopedResellerId))
            ->when($isCollector, fn ($q) => $q->where('id', $authUser->id))
            ->where(function ($q) {
                $q->where('role', 'like', '%collector%')
                  ->orWhere('role', 'like', '%manager%')
                  ->orWhere('role', 'isp_admin')
                  ->orWhere('role', 'admin');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'role']);

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.finance.collector_collections', compact(
            'tenant',
            'currencySymbol',
            'rows',
            'period',
            'periodLabel',
            'partnerFilter',
            'collectorFilter',
            'search',
            'dateFrom',
            'dateTo',
            'selectedMonth',
            'selectedYear',
            'perPage',
            'todayCollections',
            'thisMonthCollections',
            'filteredTotalAmount',
            'filteredTotalCount',
            'filteredCashAmount',
            'filteredDigitalAmount',
            'activeCollectorsCount',
            'resellers',
            'allCollectors'
        ));
    }

    /**
     * Display Itemized Collection Receipts Full Page for a Specific Collector & Partner
     * (কালেক্টর আদায় বিস্তারিত তালিকা - Dedicated Full Page View)
     */
    public function showDetails(Request $request, $collectorId): View
    {
        $tenant = $this->getTenant();
        $authUser = Auth::user();
        [$isResellerUser, $scopedResellerId, $isCollector] = $this->resolveReportScope($authUser);
        if ($isCollector) {
            $collectorId = (string) $authUser->id;
        }
        $resellerId = $isResellerUser ? (string) $scopedResellerId : (string) $request->get('reseller_id', 'all');
        $period = $request->get('period', 'monthly');
        $selectedMonth = $request->get('month', Carbon::now()->format('Y-m'));
        $selectedYear = $request->get('year', Carbon::now()->format('Y'));
        $dateFrom = $request->get('date_from', '');
        $dateTo = $request->get('date_to', '');
        $paymentMethod = $request->get('payment_method', 'all');
        $zoneId = $request->get('zone_id', 'all');
        $packageId = $request->get('package_id', 'all');
        $search = trim($request->get('search', ''));
        $perPage = (int) $request->get('per_page', 20);
        if (!in_array($perPage, [10, 15, 20, 30, 50, 100, 250, 500])) {
            $perPage = 20;
        }

        // 1. Resolve Date Range
        [$startDate, $endDate, $periodLabel] = $this->resolveDateWindow($period, $selectedMonth, $selectedYear, $dateFrom, $dateTo);

        // 2. Resolve Collector & Partner Identity
        $collector = null;
        $collectorName = $collectorId === 'online'
            ? __('Online / Self')
            : __('Direct / Office (Unassigned)');
        $collectorPhone = '';
        $collectorRole = $collectorId === 'online' ? __('Online Gateway') : __('Unassigned');
        if ($collectorId !== 'online' && $collectorId !== '0' && $collectorId !== 'direct' && !empty($collectorId)) {
            $collector = User::where('tenant_id', $tenant->id)
                ->when($isResellerUser, fn ($q) => $q->where('reseller_id', $scopedResellerId))
                ->find($collectorId);
            if ($collector) {
                $collectorName = $collector->name;
                $collectorPhone = $collector->phone ?? '';
                $collectorRole = __(ucwords(str_replace('_', ' ', $collector->role ?? 'Collector')));
            }
        }

        $partner = null;
        $partnerName = __('Direct HQ');
        if ($resellerId !== '0' && $resellerId !== 'direct' && !empty($resellerId)) {
            $partner = TenantReseller::where('tenant_id', $tenant->id)->find($resellerId);
            if ($partner) {
                $partnerName = $partner->name . ($partner->code ? " ({$partner->code})" : '');
            }
        }

        // 3. Base Payments Query for this Collector & Scope
        $baseQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where('status', 'completed');

        $onlineMethods = ['bkash', 'nagad', 'rocket', 'upay', 'sslcommerz', 'aamarpay', 'shurjopay', 'piprapay', 'uddoktapay', 'online', 'mfs', 'gateway'];

        if ($collectorId === 'online') {
            $baseQuery->whereNull('collected_by')
                      ->whereIn(DB::raw("LOWER(COALESCE(payment_method, ''))"), $onlineMethods);
        } elseif ($collectorId === '0' || $collectorId === 'direct') {
            $baseQuery->whereNull('collected_by')
                      ->whereNotIn(DB::raw("LOWER(COALESCE(payment_method, ''))"), $onlineMethods);
        } else {
            $baseQuery->where('collected_by', (int) $collectorId)
                      ->whereNotIn(DB::raw("LOWER(COALESCE(payment_method, ''))"), $onlineMethods);
        }

        if ($resellerId === '0' || $resellerId === 'direct') {
            $baseQuery->whereNull('reseller_id');
        } elseif (!empty($resellerId) && $resellerId !== 'all') {
            $baseQuery->where('reseller_id', (int) $resellerId);
        }

        if ($startDate && $endDate) {
            $baseQuery->whereBetween(DB::raw('COALESCE(paid_at, created_at)'), [$startDate, $endDate]);
        }

        // KPI metrics for this collector's session
        $totalAmount = (float) (clone $baseQuery)->sum('amount');
        $totalCount = (int) (clone $baseQuery)->count();
        $cashAmount = (float) (clone $baseQuery)->where('payment_method', 'cash')->sum('amount');
        $digitalAmount = (float) (clone $baseQuery)->where('payment_method', '!=', 'cash')->sum('amount');
        $uniqueCustomersCount = (int) (clone $baseQuery)->distinct('customer_id')->count('customer_id');
        $avgAmount = $totalCount > 0 ? round($totalAmount / $totalCount, 2) : 0;

        // 4. Filtered Paginated Query
        $paymentsQuery = (clone $baseQuery)
            ->with([
                'customer:id,customer_id,username,name,father_name,zone_id,address,package_id,reseller_id,phone',
                'customer.zone:id,name',
                'customer.package:id,name,package_name,mikrotik_profile',
                'customer.reseller:id,name,code',
                'invoice:id,invoice_no,total_payable,paid_amount,status,paid_at',
                'reseller:id,name,code',
                'collector:id,name,phone'
            ]);

        if ($paymentMethod !== 'all' && !empty($paymentMethod)) {
            $paymentsQuery->where('payment_method', $paymentMethod);
        }

        if ($zoneId !== 'all' && !empty($zoneId)) {
            $paymentsQuery->whereHas('customer', fn ($cq) => $cq->where('zone_id', (int) $zoneId));
        }

        if ($packageId !== 'all' && !empty($packageId)) {
            $paymentsQuery->whereHas('customer', fn ($cq) => $cq->where('package_id', (int) $packageId));
        }

        if (!empty($dateFrom)) {
            $paymentsQuery->whereDate(DB::raw('COALESCE(paid_at, created_at)'), '>=', $dateFrom);
        }

        if (!empty($dateTo)) {
            $paymentsQuery->whereDate(DB::raw('COALESCE(paid_at, created_at)'), '<=', $dateTo);
        }

        if (!empty($search)) {
            $paymentsQuery->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('username', 'like', "%{$search}%")
                         ->orWhere('customer_id', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $payments = $paymentsQuery->orderByDesc('paid_at')->paginate($perPage)->withQueryString();
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        $zones = \App\Models\TenantCoverageZone::where('tenant_id', $tenant->id)
            ->when($collectorId !== '0' && $collectorId !== 'direct' && !empty($collectorId), function ($q) use ($collectorId) {
                $q->where(function ($sub) use ($collectorId) {
                    $sub->assignedToUser((int) $collectorId)
                        ->orWhereIn('id', \App\Models\TenantCustomer::where('assigned_collector_id', (int) $collectorId)->whereNotNull('zone_id')->pluck('zone_id'));
                });
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        $packages = \App\Models\TenantInternetPackage::where('tenant_id', $tenant->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('tenant.finance.collector_collection_details', compact(
            'tenant',
            'currencySymbol',
            'collectorId',
            'collector',
            'collectorName',
            'collectorPhone',
            'collectorRole',
            'resellerId',
            'partner',
            'partnerName',
            'period',
            'periodLabel',
            'selectedMonth',
            'selectedYear',
            'dateFrom',
            'dateTo',
            'paymentMethod',
            'zoneId',
            'packageId',
            'zones',
            'packages',
            'search',
            'perPage',
            'totalAmount',
            'totalCount',
            'cashAmount',
            'digitalAmount',
            'uniqueCustomersCount',
            'avgAmount',
            'payments'
        ));
    }

    /**
     * Build shared collector-wise summary aggregation query.
     */
    protected function buildSummaryBaseQuery(
        int $tenantId,
        string $partnerFilter,
        string $collectorFilter,
        string $search,
        ?Carbon $startDate,
        ?Carbon $endDate
    ) {
        $query = DB::table('tenant_customer_payments as p')
            ->leftJoin('users as u', 'p.collected_by', '=', 'u.id')
            ->leftJoin('tenant_resellers as r', 'p.reseller_id', '=', 'r.id')
            ->leftJoin('tenant_customers as c', 'p.customer_id', '=', 'c.id')
            ->where('p.tenant_id', $tenantId)
            ->where('p.status', 'completed');
        $this->applyCollectionSummaryFilters($query, 'p', $partnerFilter, $collectorFilter, $search, $startDate, $endDate);

        $onlineMethodsSql = "('bkash','nagad','rocket','upay','sslcommerz','aamarpay','shurjopay','piprapay','uddoktapay','online','mfs','gateway')";
        $collectorIdExpr = "CASE WHEN p.collected_by IS NULL AND LOWER(COALESCE(p.payment_method, '')) IN {$onlineMethodsSql} THEN 'online' WHEN p.collected_by IS NULL THEN '0' ELSE CAST(p.collected_by AS CHAR) END";
        $collectorCodeExpr = "CASE WHEN p.collected_by IS NULL AND LOWER(COALESCE(p.payment_method, '')) IN {$onlineMethodsSql} THEN 'ONLINE' WHEN p.collected_by IS NULL THEN 'DIRECT' ELSE COALESCE(u.staff_id, CONCAT('COL-', LPAD(p.collected_by, 4, '0'))) END";
        $collectorNameExpr = "CASE WHEN p.collected_by IS NULL AND LOWER(COALESCE(p.payment_method, '')) IN {$onlineMethodsSql} THEN 'Online / Self' WHEN p.collected_by IS NULL THEN 'Direct / Office (Unassigned)' ELSE u.name END";

        return $query->select(
            DB::raw("{$collectorIdExpr} as collector_id"),
            DB::raw("DATE_FORMAT(COALESCE(p.paid_at, p.created_at), '%Y-%m') as collection_month"),
            DB::raw("{$collectorCodeExpr} as collector_code"),
            DB::raw("{$collectorNameExpr} as collector_name"),
            DB::raw('u.phone as collector_phone'),
            DB::raw('u.role as collector_role'),
            DB::raw('NULL as reseller_id'),
            DB::raw("GROUP_CONCAT(DISTINCT COALESCE(r.code, 'Direct HQ') ORDER BY COALESCE(r.code, 'Direct HQ') SEPARATOR ', ') as partner_name"),
            DB::raw('NULL as partner_code'),
            DB::raw('COUNT(p.id) as total_count'),
            DB::raw('COUNT(DISTINCT p.customer_id) as unique_customers_count'),
            DB::raw('SUM(p.amount) as total_amount'),
            DB::raw('SUM(CASE WHEN p.payment_method = "cash" THEN p.amount ELSE 0 END) as cash_amount'),
            DB::raw('SUM(CASE WHEN p.payment_method != "cash" THEN p.amount ELSE 0 END) as digital_amount'),
            DB::raw('MIN(p.paid_at) as first_payment_at'),
            DB::raw('MAX(p.paid_at) as last_payment_at')
        )
        ->groupBy(
            DB::raw($collectorIdExpr),
            DB::raw("DATE_FORMAT(COALESCE(p.paid_at, p.created_at), '%Y-%m')"),
            DB::raw($collectorCodeExpr),
            DB::raw($collectorNameExpr),
            'u.phone',
            'u.role'
        )
        ->orderByDesc('collection_month')
        ->orderByDesc('total_amount');
    }

    /**
     * Build collector assigned coverage area count map.
     */
    protected function buildAssignedAreasMap(int $tenantId): array
    {
        return DB::table(DB::raw('(
            SELECT staff_id as user_id, id as zone_id 
            FROM tenant_coverage_zones 
            WHERE tenant_id = ' . $tenantId . ' AND staff_id IS NOT NULL
            UNION
            SELECT assigned_collector_id as user_id, zone_id 
            FROM tenant_customers 
            WHERE tenant_id = ' . $tenantId . ' AND assigned_collector_id IS NOT NULL AND zone_id IS NOT NULL
        ) as u_zones'))
        ->groupBy('user_id')
        ->pluck(DB::raw('COUNT(DISTINCT zone_id)'), 'user_id')
        ->toArray();
    }

    /**
     * Export Collector Collections Summary as CSV
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $tenant = $this->getTenant();
        $authUser = Auth::user();
        [$isResellerUser, $scopedResellerId, $isCollector] = $this->resolveReportScope($authUser);
        $period = $request->get('period', 'monthly');
        $partnerFilter = $isResellerUser ? (string) $scopedResellerId : (string) $request->get('partner_id', 'all');
        $collectorFilter = $isCollector ? (string) $authUser->id : (string) $request->get('collector_id', 'all');
        $search = trim($request->get('search', ''));
        $dateFrom = $request->get('date_from', '');
        $dateTo = $request->get('date_to', '');
        $selectedMonth = $request->get('month', Carbon::now()->format('Y-m'));
        $selectedYear = $request->get('year', Carbon::now()->format('Y'));

        [$startDate, $endDate, $periodLabel] = $this->resolveDateWindow($period, $selectedMonth, $selectedYear, $dateFrom, $dateTo);

        $rows = $this->buildSummaryBaseQuery($tenant->id, $partnerFilter, $collectorFilter, $search, $startDate, $endDate)->get();
        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $filename = 'collector_collections_' . date('Y_m_d_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->stream(function () use ($rows, $periodLabel, $currencySymbol) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM
            fputcsv($handle, [
                __('#'),
                __('Collection Month'),
                __('Collector Code'),
                __('Collector Name'),
                __('Mobile'),
                __('Customers'),
                __('Partner'),
                __('Total Receipts'),
                __('Total Collected (:currency)', ['currency' => $currencySymbol]),
            ]);

            foreach ($rows as $idx => $r) {
                $monthStr = $r->collection_month ? Carbon::parse($r->collection_month . '-01')->translatedFormat('F Y') : $periodLabel;
                $colName = (string) $r->collector_id === 'online'
                    ? __('Online / Self')
                    : (((string) $r->collector_id === '0' || (int) $r->collector_id === 0)
                        ? __('Direct / Office (Unassigned)')
                        : $r->collector_name);
                $partName = ($r->partner_name === 'Direct HQ') ? __('Direct HQ') : $r->partner_name;
                fputcsv($handle, [
                    $idx + 1,
                    $monthStr,
                    $r->collector_code,
                    $colName,
                    $r->collector_phone ?? '—',
                    $r->unique_customers_count,
                    $partName,
                    $r->total_count,
                    number_format($r->total_amount, 2, '.', ''),
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Resolve Date Range Window based on Period
     */
    protected function resolveDateWindow(string $period, string $selectedMonth, string $selectedYear, ?string $dateFrom, ?string $dateTo): array
    {
        switch ($period) {
            case 'daily':
                if (!empty($dateFrom)) {
                    $day = Carbon::parse($dateFrom);
                } else {
                    $day = Carbon::today();
                }
                $startDate = $day->copy()->startOfDay();
                $endDate = $day->copy()->endOfDay();
                $label = $day->translatedFormat('d M Y');
                break;

            case 'yearly':
                $year = !empty($selectedYear) ? (int) $selectedYear : Carbon::now()->year;
                $startDate = Carbon::createFromDate($year, 1, 1)->startOfDay();
                $endDate = Carbon::createFromDate($year, 12, 31)->endOfDay();
                $label = __('Year :year', ['year' => $year]);
                break;

            case 'all':
                $startDate = null;
                $endDate = null;
                $label = __('All Time');
                break;

            case 'custom':
                if (!empty($dateFrom) && !empty($dateTo)) {
                    $startDate = Carbon::parse($dateFrom)->startOfDay();
                    $endDate = Carbon::parse($dateTo)->endOfDay();
                    $label = $startDate->translatedFormat('d M Y') . ' - ' . $endDate->translatedFormat('d M Y');
                } else {
                    $startDate = Carbon::now()->startOfMonth();
                    $endDate = Carbon::now()->endOfMonth();
                    $label = $startDate->translatedFormat('F Y');
                }
                break;

            case 'monthly':
            default:
                if (!empty($selectedMonth)) {
                    $m = Carbon::parse($selectedMonth . '-01');
                } else {
                    $m = Carbon::now();
                }
                $startDate = $m->copy()->startOfMonth();
                $endDate = $m->copy()->endOfMonth();
                $label = $m->translatedFormat('F Y');
                break;
        }

        return [$startDate, $endDate, $label];
    }
}

