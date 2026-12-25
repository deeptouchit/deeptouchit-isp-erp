<?php

namespace App\Http\Controllers\Tenant\Collector;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesActiveTenant;
use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Models\TenantCoverageZone;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\TenantDailyCashHandover;
use App\Models\TenantInternetPackage;
use App\Models\TenantReseller;
use App\Models\TenantResellerWalletTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantCollectorDashboardController extends Controller
{
    use ResolvesActiveTenant;

    protected function applyAssignedAreaScope(Builder $query, User $user, int $tenantId): Builder
    {
        $zones = TenantCoverageZone::where('tenant_id', $tenantId)
            ->assignedToUser((int) $user->id)
            ->get(['id', 'name']);

        $zoneIds = $zones->pluck('id')->filter();
        $zoneNames = $zones->pluck('name')->filter();

        return $query->where(function (Builder $scope) use ($user, $zoneIds, $zoneNames) {
            $scope->where('assigned_collector_id', $user->id);
            if ($zoneIds->isNotEmpty()) {
                $zoneCol = \Illuminate\Support\Facades\Schema::hasColumn('tenant_customers', 'zone_id') ? 'zone_id' : 'coverage_zone_id';
                $scope->orWhereIn($zoneCol, $zoneIds);
            }
            if ($zoneNames->isNotEmpty()) {
                $scope->orWhereIn('zone', $zoneNames);
            }
        });
    }

    /**
     * Display the ISP Bill Collector Hub Dashboard (Unified with Reseller Collector schema).
     */
    public function index(Request $request): View
    {
        $authUser = Auth::user();
        $tenant = $this->getTenant();
        $tenantId = (int) ($tenant?->id ?? 0);
        $collectorId = (int) $authUser->id;

        // 1. Area/Collector-scoped retail customers (ISP collector excludes reseller tenants unless assigned)
        $customerQuery = TenantCustomer::where('tenant_id', $tenantId);
        if ($authUser->isCollector()) {
            if (empty($authUser->reseller_id)) {
                $customerQuery->whereNull('reseller_id');
            }
            $customerQuery = $this->applyAssignedAreaScope($customerQuery, $authUser, $tenantId);
        }

        $totalCustomers = (clone $customerQuery)->count();
        $activeCustomers = (clone $customerQuery)->where('status', 'active')->count();
        $dueQuery = (clone $customerQuery)->where(function ($q) {
            $q->where('due_amount', '>', 0)->orWhere('status', 'due');
        });
        $dueCustomers = (clone $dueQuery)->count();
        $totalDueAmount = (float) (clone $customerQuery)->sum('due_amount');

        $onlineCustomers = 0;
        if (Schema::hasColumn('tenant_customers', 'online_status')) {
            $onlineCustomers = (clone $customerQuery)->where('online_status', 'online')->count();
        } elseif (Schema::hasColumn('tenant_customers', 'is_online')) {
            $onlineCustomers = (clone $customerQuery)->where('is_online', true)->count();
        }

        // 2. Collector's own valid collections (COALESCE paid_at, created_at)
        $validPayments = TenantCustomerPayment::where('tenant_id', $tenantId)
            ->where('collected_by', $collectorId)
            ->whereNotIn('status', ['void', 'refunded', 'cancelled']);

        $todayQuery = (clone $validPayments)->whereDate(DB::raw('COALESCE(paid_at, created_at)'), today());
        $monthQuery = (clone $validPayments)->whereDate(DB::raw('COALESCE(paid_at, created_at)'), '>=', now()->startOfMonth()->toDateString());

        $todayCollections = (float) (clone $todayQuery)->sum('amount');
        $todayCashCollections = (float) (clone $todayQuery)->where('payment_method', 'cash')->sum('amount');
        $todayOnlineCollections = (float) (clone $todayQuery)->where('payment_method', '!=', 'cash')->sum('amount');
        $todayReceiptsCount = (int) (clone $todayQuery)->count();
        $thisMonthCollections = (float) (clone $monthQuery)->sum('amount');
        $monthCashCollections = (float) (clone $monthQuery)->where('payment_method', 'cash')->sum('amount');
        $monthOnlineCollections = (float) (clone $monthQuery)->where('payment_method', '!=', 'cash')->sum('amount');

        // 3. Un-handed cash in hand & pending cash handovers
        $hasHandoverCol = Schema::hasColumn('tenant_customer_payments', 'handover_id');
        $cashInHand = (float) (clone $validPayments)
            ->when($hasHandoverCol, fn ($q) => $q->whereNull('handover_id'))
            ->where('payment_method', 'cash')
            ->sum('amount');

        $pendingHandovers = TenantDailyCashHandover::where('tenant_id', $tenantId)
            ->where('collector_id', $collectorId)
            ->where('status', 'pending')
            ->count();

        // 4. Priority due customers (with package & zone eager-loaded, searchable & paginated)
        $search = trim((string) $request->input('search', ''));
        $zoneFilter = trim((string) $request->input('zone', ''));

        $dueZoneIds = (clone $dueQuery)
            ->whereNotNull('coverage_zone_id')
            ->distinct()
            ->pluck('coverage_zone_id');
        $dueZones = TenantCoverageZone::whereIn('id', $dueZoneIds)
            ->orderBy('name')
            ->pluck('name')
            ->values();

        $filteredDueQuery = (clone $dueQuery)->with(['package', 'zone']);
        if ($search !== '') {
            $filteredDueQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('customer_id', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }
        if ($zoneFilter !== '' && $zoneFilter !== 'all') {
            $filteredDueQuery->whereHas('coverageZone', function ($zoneQuery) use ($zoneFilter): void {
                $zoneQuery->where('name', $zoneFilter);
            });
        }

        $customers = $filteredDueQuery
            ->orderByDesc('due_amount')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $recentPayments = TenantCustomerPayment::with(['customer.package'])
            ->where('tenant_id', $tenantId)
            ->where('collected_by', $collectorId)
            ->whereNotIn('status', ['void', 'refunded', 'cancelled'])
            ->latest('id')
            ->limit(6)
            ->get();

        $collectionTarget = max($todayCollections + $totalDueAmount, $todayCollections, 1);
        $todayProgress = $collectionTarget > 0 ? min(100, (int) round(($todayCollections / $collectionTarget) * 100)) : 0;

        $stats = [
            'customers' => $totalCustomers,
            'due' => $dueCustomers,
            'online' => $onlineCustomers,
            'today' => $todayCollections,
            'today_cash' => $todayCashCollections,
            'today_online' => $todayOnlineCollections,
            'today_target' => $collectionTarget,
            'today_progress' => $todayProgress,
            'receipts' => $todayReceiptsCount,
            'cash' => $cashInHand,
            'handovers' => $pendingHandovers,
            'this_month' => $thisMonthCollections,
            'month_cash' => $monthCashCollections,
            'month_online' => $monthOnlineCollections,
            'total_due_amount' => $totalDueAmount,
            'active_customers' => $activeCustomers,
        ];

        $currencySymbol = $tenant?->currency_symbol ?? '৳';
        $isResellerCollector = false;

        return view('tenant.collector.dashboard', compact(
            'tenant',
            'authUser',
            'stats',
            'customers',
            'dueZones',
            'recentPayments',
            'currencySymbol',
            'isResellerCollector'
        ));
    }

    /**
     * Display Area Due Customers for Collector & Management.
     */
    protected function buildDueCustomersQuery(Request $request, User $authUser, int $tenantId): array
    {
        $isResellerUser = $authUser->isResellerUser() || !empty($authUser->reseller_id);
        $scopedResellerId = $isResellerUser ? (int) $authUser->reseller_id : null;
        $isCollector = $authUser->isCollector();

        if ($isCollector && $authUser->isResellerCollector() && empty($scopedResellerId)) {
            abort(403, __('This reseller collector account is not linked to a reseller.'));
        }

        $isDirectCollector = $isCollector && ! $isResellerUser;

        $search = trim($request->input('search', ''));
        $zoneFilter = $request->input('zone_id', 'all');
        $packageFilter = $request->input('package_id', 'all');
        $dueStatusFilter = $request->input('due_status', 'all_due');
        $collectorFilter = $isCollector ? (string) $authUser->id : $request->input('collector_id', 'all');
        $resellerFilter = $isResellerUser ? (string) $scopedResellerId : $request->input('reseller_id', 'all');

        $isExpiredClosure = function ($q) {
            $q->whereIn('status', ['expired', 'suspended'])
              ->orWhere(function ($sub) {
                  $sub->whereNotNull('expiry_date')
                      ->whereDate('expiry_date', '<=', Carbon::today());
              });
        };

        $isDueClosure = function ($q) {
            $q->where('due_amount', '>', 0)
              ->orWhere('status', 'due');
        };

        $isDueOrExpiredClosure = function ($q) use ($isDueClosure, $isExpiredClosure) {
            $q->where($isDueClosure)
              ->orWhere($isExpiredClosure);
        };

        $query = TenantCustomer::where('tenant_id', $tenantId)
            ->whereNotIn('status', ['disconnected', 'archived'])
            ->where($isDueOrExpiredClosure)
            ->with(['package', 'zone', 'reseller']);

        if ($isResellerUser) {
            $query->where('reseller_id', $scopedResellerId);
        } elseif ($isDirectCollector) {
            $query->whereNull('reseller_id');
        } elseif ($resellerFilter === 'direct') {
            $query->whereNull('reseller_id');
        } elseif ($resellerFilter !== 'all' && !empty($resellerFilter)) {
            $query->where('reseller_id', (int) $resellerFilter);
        }

        if ($isCollector) {
            $query = $this->applyAssignedAreaScope($query, $authUser, $tenantId);
        } elseif ($collectorFilter !== 'all' && !empty($collectorFilter)) {
            $query->where('assigned_collector_id', (int) $collectorFilter);
        }

        if ($zoneFilter !== 'all' && !empty($zoneFilter)) {
            $query->where('zone_id', $zoneFilter);
        }

        if ($packageFilter !== 'all' && !empty($packageFilter)) {
            $query->where('internet_package_id', $packageFilter);
        }

        if ($dueStatusFilter === 'expired_only') {
            $query->where($isExpiredClosure);
        } elseif ($dueStatusFilter === 'due_only') {
            $query->where($isDueClosure)->where(function ($q) {
                $q->whereNotIn('status', ['expired', 'suspended'])
                  ->where(function ($sub) {
                      $sub->whereNull('expiry_date')
                          ->orWhereDate('expiry_date', '>', Carbon::today());
                  });
            });
        } elseif ($dueStatusFilter === 'high_due') {
            $query->where('due_amount', '>=', 1000);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('customer_id', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        return [
            $query,
            $isResellerUser,
            $scopedResellerId,
            $isCollector,
            $search,
            $zoneFilter,
            $packageFilter,
            $dueStatusFilter,
            $collectorFilter,
            $resellerFilter,
            $isExpiredClosure,
            $isDueClosure,
            $isDueOrExpiredClosure,
        ];
    }

    public function dueCustomers(Request $request): View
    {
        $authUser = Auth::user();
        $tenant = $this->getTenant();
        $tenantId = (int) $tenant?->id;
        $collectorId = $authUser->id;
        $perPage = $request->input('per_page', 20);

        [
            $query,
            $isResellerUser,
            $scopedResellerId,
            $isCollector,
            $search,
            $zoneFilter,
            $packageFilter,
            $dueStatusFilter,
            $collectorFilter,
            $resellerFilter,
            $isExpiredClosure,
            $isDueClosure,
            $isDueOrExpiredClosure,
        ] = $this->buildDueCustomersQuery($request, $authUser, $tenantId);
        $isDirectCollector = $isCollector && ! $isResellerUser;

        // 3. Smart Sorting: Positive Dues first, then Expired with 0 dues
        $query->orderByRaw("CASE WHEN due_amount > 0 THEN 0 ELSE 1 END, due_amount DESC, expiry_date ASC");
        if ($perPage === 'all') {
            $count = (clone $query)->count();
            $customers = $query->paginate($count > 0 ? $count : 20)->withQueryString();
        } else {
            $perPageInt = in_array((int)$perPage, [10, 15, 20, 30, 50, 100, 250, 500], true) ? (int)$perPage : 20;
            $customers = $query->paginate($perPageInt)->withQueryString();
        }

        // 4. Auxiliary Lists for Filters (role & reseller scoped)
        $zones = TenantCoverageZone::where('tenant_id', $tenantId)
            ->when($isResellerUser, fn ($q) => $q->where('reseller_id', $scopedResellerId))
            ->when($isDirectCollector, fn ($q) => $q->whereNull('reseller_id'))
            ->orderBy('name')
            ->get();
        $packages = TenantInternetPackage::where('tenant_id', $tenantId)->orderBy('price')->get();
        $collectors = $isCollector
            ? collect()
            : User::where('tenant_id', $tenantId)
                ->whereIn('role', ['isp_collector', 'collector', 'reseller_collector'])
                ->when($isResellerUser, fn ($q) => $q->where('reseller_id', $scopedResellerId))
                ->orderBy('name')
                ->get();
        $resellers = ($isResellerUser || $isCollector)
            ? collect()
            : TenantReseller::where('tenant_id', $tenantId)->orderBy('name')->get();

        // 5. High-Performance KPI Strip (role & reseller scoped)
        $baseCustomers = TenantCustomer::where('tenant_id', $tenantId)
            ->whereNotIn('status', ['disconnected', 'archived'])
            ->when($isResellerUser, fn ($q) => $q->where('reseller_id', $scopedResellerId));
        if ($isDirectCollector) {
            $baseCustomers->whereNull('reseller_id');
        }
        if ($isCollector) {
            $baseCustomers = $this->applyAssignedAreaScope($baseCustomers, $authUser, $tenantId);
        }

        $totalDueCustomers = (clone $baseCustomers)->where($isDueOrExpiredClosure)->count();
        $totalDueAmount = (float) (clone $baseCustomers)->sum('due_amount');

        // Today collected
        $todayPaymentQuery = TenantCustomerPayment::where('tenant_id', $tenantId)
            ->when($isResellerUser, fn ($q) => $q->where('reseller_id', $scopedResellerId))
            ->whereDate('created_at', today());
        if ($isDirectCollector) {
            $todayPaymentQuery->whereNull('reseller_id');
        }
        if ($isCollector) {
            $todayPaymentQuery->where('collected_by', $collectorId);
        }
        $todayCollected = (float) $todayPaymentQuery->sum('amount');

        // Cash In Hand Calculation (un-handed cash)
        $cashPaymentQuery = TenantCustomerPayment::where('tenant_id', $tenantId)
            ->when($isResellerUser, fn ($q) => $q->where('reseller_id', $scopedResellerId))
            ->where('payment_method', 'cash');
        if ($isDirectCollector) {
            $cashPaymentQuery->whereNull('reseller_id');
        }
        if ($isCollector) {
            $cashPaymentQuery->where('collected_by', $collectorId);
        }
        $totalCashCollected = (float) $cashPaymentQuery->sum('amount');

        $handoverQuery = TenantDailyCashHandover::where('tenant_id', $tenantId)
            ->when($isResellerUser, fn ($q) => $q->where('reseller_id', $scopedResellerId))
            ->whereIn('status', ['approved', 'verified']);
        if ($isDirectCollector) {
            $handoverQuery->whereNull('reseller_id');
        }
        if ($isCollector) {
            $handoverQuery->where('collector_id', $collectorId);
        }
        $totalApprovedHandovers = (float) $handoverQuery->sum('handed_over_amount');
        $cashInHand = max(0, $totalCashCollected - $totalApprovedHandovers);

        $expiredCustomers = (clone $baseCustomers)->where($isExpiredClosure)->count();
        $activeSubscribers = (clone $baseCustomers)->where($isDueClosure)->where(function ($q) {
            $q->whereNotIn('status', ['expired', 'suspended'])
              ->where(function ($sub) {
                  $sub->whereNull('expiry_date')
                      ->orWhereDate('expiry_date', '>', Carbon::today());
              });
        })->count();

        $stats = [
            'total_due_customers' => $totalDueCustomers,
            'total_due_amount' => $totalDueAmount,
            'today_collected' => $todayCollected,
            'cash_in_hand' => $cashInHand,
            'expired_customers' => $expiredCustomers,
            'active_subscribers' => $activeSubscribers,
        ];

        $currencySymbol = $tenant?->currency_symbol ?? '৳';

        return view('tenant.collector.due_customers', compact(
            'tenant',
            'authUser',
            'customers',
            'zones',
            'packages',
            'collectors',
            'resellers',
            'stats',
            'search',
            'zoneFilter',
            'packageFilter',
            'dueStatusFilter',
            'collectorFilter',
            'resellerFilter',
            'perPage',
            'currencySymbol',
            'isCollector'
        ));
    }

    /**
     * Print Printable Field Due Sheet for Collector.
     */
    public function printDueSheet(Request $request): View
    {
        $authUser = Auth::user();
        $tenant = $this->getTenant();
        $tenantId = (int) $tenant?->id;

        [
            $query,
            $isResellerUser,
            $scopedResellerId,
            $isCollector,
            $search,
            $zoneFilter,
            $packageFilter,
            $dueStatusFilter,
            $collectorFilter,
            $resellerFilter,
        ] = $this->buildDueCustomersQuery($request, $authUser, $tenantId);

        $customers = $query->orderByRaw("CASE WHEN due_amount > 0 THEN 0 ELSE 1 END, due_amount DESC, expiry_date ASC")->get();
        $totalDue = $customers->sum('due_amount');

        $activeZone = $zoneFilter !== 'all'
            ? TenantCoverageZone::where('tenant_id', $tenantId)->find($zoneFilter)
            : null;
        $activeCollector = ($collectorFilter !== 'all' && !empty($collectorFilter))
            ? User::where('tenant_id', $tenantId)->find($collectorFilter)
            : ($isCollector ? $authUser : null);
        $currencySymbol = $tenant?->currency_symbol ?? '৳';

        return view('tenant.collector.due_customers_print', compact(
            'tenant',
            'authUser',
            'customers',
            'totalDue',
            'activeZone',
            'activeCollector',
            'search',
            'dueStatusFilter',
            'currencySymbol'
        ));
    }

    /**
     * Display Daily Cash Handover for Collector / Admin Hub.
     */
    public function handover(Request $request): View
    {
        $authUser = Auth::user();
        $tenant = $this->getTenant();
        $tenantId = $tenant?->id;
        $isAdmin = $authUser && ($authUser->isOwner() || $authUser->isIspAdmin());

        $allCollectors = User::where('tenant_id', $tenantId)->orderBy('name')->get(['id', 'name', 'email', 'role']);
        $allResellers = TenantReseller::where('tenant_id', $tenantId)->orderBy('name')->get(['id', 'name']);

        $query = TenantDailyCashHandover::where('tenant_id', $tenantId)
            ->with(['collector.reseller', 'verifier']);

        // 1. Collector Scope / Filter
        $collectorFilter = $request->input('collector_id', $isAdmin ? 'all' : (string) $authUser->id);
        if (!$isAdmin) {
            $collectorFilter = (string) $authUser->id;
            $query->where('collector_id', $authUser->id);
        } elseif ($collectorFilter !== 'all' && !empty($collectorFilter)) {
            $query->where('collector_id', (int) $collectorFilter);
        }

        // 1b. Partner / Reseller Filter
        $partnerFilter = $request->input('partner_id', 'all');
        if (!empty($partnerFilter) && $partnerFilter !== 'all') {
            if ($partnerFilter === 'hq') {
                $query->whereHas('collector', fn($cq) => $cq->whereNull('reseller_id'));
            } else {
                $query->whereHas('collector', fn($cq) => $cq->where('reseller_id', (int) $partnerFilter));
            }
        }

        // 2. Status Filter
        $statusFilter = $request->input('status', 'all');
        if (!empty($statusFilter) && $statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        // 3. Shift Filter
        $shiftFilter = $request->input('shift', 'all');
        if (!empty($shiftFilter) && $shiftFilter !== 'all') {
            $query->where('shift_type', $shiftFilter);
        }

        // 4. Period & Date Filters
        $period = $request->input('period', '');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        if (!empty($period) && $period !== 'custom' && $period !== 'all') {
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
                    $dateFrom = Carbon::now()->subMonth()->startOfMonth()->toDateString();
                    $dateTo = Carbon::now()->subMonth()->endOfMonth()->toDateString();
                    break;
            }
        }

        if ($dateFrom) {
            $query->whereDate('handover_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('handover_date', '<=', $dateTo);
        }

        // 5. Intelligent Search Filter
        $search = trim($request->input('search', ''));
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('handover_no', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhere('manager_remarks', 'like', "%{$search}%")
                  ->orWhereHas('collector', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $handovers = $query->orderByDesc('id')->paginate($perPage)->withQueryString();

        // 6. Active More Filters Count
        $activeMoreCount = 0;
        if (!empty($partnerFilter) && $partnerFilter !== 'all') $activeMoreCount++;
        if (!empty($period) && $period !== 'all') $activeMoreCount++;
        if (!empty($dateFrom)) $activeMoreCount++;
        if (!empty($dateTo)) $activeMoreCount++;
        if (!empty($shiftFilter) && $shiftFilter !== 'all') $activeMoreCount++;

        // 7. Calculate actual Un-handed Cash in Hand
        $hasHandoverCol = Schema::hasColumn('tenant_customer_payments', 'handover_id');

        $unhandedCashQuery = TenantCustomerPayment::where('tenant_id', $tenantId)
            ->when($hasHandoverCol, fn($q) => $q->whereNull('handover_id'))
            ->where('payment_method', 'cash')
            ->whereNotIn('status', ['void', 'refunded', 'cancelled']);

        if (!$isAdmin) {
            $unhandedCashQuery->where('collected_by', $authUser->id);
        } elseif ($collectorFilter !== 'all' && !empty($collectorFilter)) {
            $unhandedCashQuery->where('collected_by', (int) $collectorFilter);
        }

        $availableCashInHand = (float) $unhandedCashQuery->sum('amount');

        // Stats Query
        $statsBaseQuery = clone $query;
        $allStatsHandovers = $statsBaseQuery->get();

        $pendingApproval = (float) $allStatsHandovers->where('status', 'pending')->sum('handed_over_amount');
        $approvedHanded = (float) $allStatsHandovers->where('status', 'approved')->sum('handed_over_amount');
        $totalCash = $pendingApproval + $approvedHanded;
        $totalHandoversCount = $allStatsHandovers->count();

        // Today collected cash in system
        $todayCollected = (float) TenantCustomerPayment::where('tenant_id', $tenantId)
            ->when(!$isAdmin, fn($q) => $q->where('collected_by', $authUser->id))
            ->whereDate('paid_at', today())
            ->whereNotIn('status', ['void', 'refunded', 'cancelled'])
            ->sum('amount');

        $stats = [
            'available_cash_in_hand' => $availableCashInHand,
            'pending_approval' => $pendingApproval,
            'total_approved_handed' => $approvedHanded,
            'total_cash_collected' => $totalCash,
            'total_handovers_count' => $totalHandoversCount,
            'today_collected' => $todayCollected,
        ];

        $currencySymbol = $tenant?->currency_symbol ?? '৳';

        return view('tenant.collector.handover', compact(
            'tenant',
            'authUser',
            'handovers',
            'stats',
            'availableCashInHand',
            'perPage',
            'currencySymbol',
            'isAdmin',
            'allCollectors',
            'allResellers',
            'partnerFilter',
            'collectorFilter',
            'statusFilter',
            'shiftFilter',
            'period',
            'dateFrom',
            'dateTo',
            'search',
            'activeMoreCount'
        ));
    }

    /**
     * Submit Daily Cash Handover.
     */
    public function submitHandover(Request $request): RedirectResponse
    {
        $authUser = Auth::user();
        $tenant = $this->getTenant();

        $request->validate([
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string|max:500',
        ]);

        $handedOverAmount = (float) $request->amount;
        $handoverDate = now()->toDateString();
        $hasHandoverCol = Schema::hasColumn('tenant_customer_payments', 'handover_id');

        // Admin/Owner cash collections are auto-vaulted (Directly Approved into Vault)
        $isAdminUser = $authUser && ($authUser->isOwner() || $authUser->isIspAdmin());
        $status = $isAdminUser ? 'approved' : 'pending';

        DB::beginTransaction();
        try {
            // Retrieve all un-handed cash payments for this collector
            $cashPayments = TenantCustomerPayment::where('tenant_id', $tenant->id)
                ->where('collected_by', $authUser->id)
                ->when($hasHandoverCol, fn($q) => $q->whereNull('handover_id'))
                ->where('payment_method', 'cash')
                ->whereNotIn('status', ['void', 'refunded', 'cancelled'])
                ->get();

            $systemCash = (float) $cashPayments->sum('amount');
            $shortage = max(0, $systemCash - $handedOverAmount);
            $excess = max(0, $handedOverAmount - $systemCash);

            $handoverNo = TenantDailyCashHandover::generateHandoverNo($tenant->id, $handoverDate);
            $currencySymbol = $tenant?->currency_symbol ?? '৳';
            $formattedAmount = $currencySymbol . number_format($handedOverAmount, 2);

            $handover = TenantDailyCashHandover::create([
                'tenant_id' => $tenant->id,
                'handover_no' => $handoverNo,
                'collector_id' => $authUser->id,
                'handover_date' => $handoverDate,
                'shift_type' => 'daily',
                'system_collected_amount' => $systemCash,
                'handed_over_amount' => $handedOverAmount,
                'shortage_amount' => $shortage,
                'excess_amount' => $excess,
                'total_receipts_count' => $cashPayments->count(),
                'notes' => $request->notes ?: ($isAdminUser
                    ? __('Admin direct office vault cash closing by :name', ['name' => $authUser->name])
                    : __('HQ cash handover submitted by :name', ['name' => $authUser->name])),
                'status' => $status,
                'verified_by' => $isAdminUser ? $authUser->id : null,
                'verified_at' => $isAdminUser ? now() : null,
                'manager_remarks' => $isAdminUser ? __('Auto-approved Admin direct vault cash closing') : null,
            ]);

            // Lock constituent payments to prevent double-counting
            if ($hasHandoverCol && $cashPayments->isNotEmpty()) {
                TenantCustomerPayment::whereIn('id', $cashPayments->pluck('id'))
                    ->update(['handover_id' => $handover->id]);
            }

            // Audit Log
            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => 'App\Models\User',
                'actor_id' => $authUser->id,
                'actor_name' => $authUser->name,
                'event_type' => $isAdminUser ? 'CASH_HANDOVER_APPROVED' : 'CASH_HANDOVER_SUBMITTED',
                'description' => $isAdminUser
                    ? __("Admin ':name' closed and auto-approved cash voucher :no (:amount) directly into vault. Locked :count cash receipt(s).", [
                        'name' => $authUser->name,
                        'no' => $handoverNo,
                        'amount' => $formattedAmount,
                        'count' => $cashPayments->count(),
                    ])
                    : __("Collector ':name' submitted cash handover :no (:amount). Locked :count cash receipt(s).", [
                        'name' => $authUser->name,
                        'no' => $handoverNo,
                        'amount' => $formattedAmount,
                        'count' => $cashPayments->count(),
                    ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => [
                    'handover_id' => $handover->id,
                    'handover_no' => $handoverNo,
                    'handed_over_amount' => $handedOverAmount,
                    'system_collected_amount' => $systemCash,
                    'shortage_amount' => $shortage,
                    'excess_amount' => $excess,
                    'status' => $status,
                    'locked_receipts_count' => $cashPayments->count(),
                ],
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $currencySymbol = $tenant?->currency_symbol ?? '৳';
        $formattedAmount = $currencySymbol . number_format($handedOverAmount, 2);
        $successMsg = $isAdminUser
            ? __('Admin cash handover voucher :no (:amount) has been approved and transferred directly into the vault.', [
                'no' => $handoverNo,
                'amount' => $formattedAmount,
            ])
            : __('Cash handover voucher :no (:amount) submitted successfully and awaiting manager verification.', [
                'no' => $handoverNo,
                'amount' => $formattedAmount,
            ]);

        return back()->with('success', $successMsg);
    }

    /**
     * Show / Fetch single Cash Handover Voucher details for Modal & Print
     */
    public function showHandover(Request $request, int $id): JsonResponse
    {
        $tenant = $this->getTenant();
        $handover = TenantDailyCashHandover::where('tenant_id', $tenant->id)
            ->with(['collector.reseller', 'verifier'])
            ->findOrFail($id);

        $currencySymbol = $tenant?->currency_symbol ?? '৳';

        $hasHandoverCol = Schema::hasColumn('tenant_customer_payments', 'handover_id');
        $payments = collect();
        if ($hasHandoverCol) {
            $payments = TenantCustomerPayment::where('tenant_id', $tenant->id)
                ->where('handover_id', $handover->id)
                ->with('customer:id,customer_id,name,username,phone')
                ->get();
        }

        if ($payments->isEmpty()) {
            $payments = TenantCustomerPayment::where('tenant_id', $tenant->id)
                ->where('collected_by', $handover->collector_id)
                ->whereDate('paid_at', $handover->handover_date->toDateString())
                ->where('payment_method', 'cash')
                ->whereNotIn('status', ['void', 'refunded', 'cancelled'])
                ->with('customer:id,customer_id,name,username,phone')
                ->get();
        }

        $voucherData = [
            'id' => $handover->id,
            'handover_no' => $handover->handover_no,
            'handover_date' => $handover->handover_date->translatedFormat('d M Y'),
            'created_at_formatted' => $handover->created_at ? $handover->created_at->translatedFormat('d M Y, h:i A') : $handover->handover_date->translatedFormat('d M Y'),
            'shift_type' => $handover->shift_type,
            'shift_label' => $handover->shift_label,
            'system_collected_amount' => (float) $handover->system_collected_amount,
            'system_collected_formatted' => $currencySymbol . number_format($handover->system_collected_amount, 2),
            'handed_over_amount' => (float) $handover->handed_over_amount,
            'handed_over_formatted' => $currencySymbol . number_format($handover->handed_over_amount, 2),
            'remaining_amount' => max(0, (float) ($handover->system_collected_amount > 0 ? $handover->system_collected_amount : $handover->handed_over_amount) - (float) $handover->handed_over_amount),
            'remaining_formatted' => $currencySymbol . number_format(max(0, (float) ($handover->system_collected_amount > 0 ? $handover->system_collected_amount : $handover->handed_over_amount) - (float) $handover->handed_over_amount), 2),
            'shortage_amount' => (float) $handover->shortage_amount,
            'shortage_formatted' => $currencySymbol . number_format($handover->shortage_amount, 2),
            'excess_amount' => (float) $handover->excess_amount,
            'excess_formatted' => $currencySymbol . number_format($handover->excess_amount, 2),
            'digital_collected_amount' => (float) $handover->digital_collected_amount,
            'digital_collected_formatted' => $currencySymbol . number_format($handover->digital_collected_amount, 2),
            'total_receipts_count' => (int) $handover->total_receipts_count,
            'status' => $handover->status,
            'status_badge' => $handover->status_badge,
            'discrepancy_badge' => $handover->discrepancy_badge,
            'notes' => $handover->notes ?: __('Daily collection closing handover'),
            'manager_remarks' => $handover->manager_remarks,
            'verified_at' => $handover->verified_at ? $handover->verified_at->translatedFormat('d M Y, h:i A') : null,
            'collector' => [
                'id' => $handover->collector?->id,
                'name' => $handover->collector?->name ?? __('Staff Collector'),
                'email' => $handover->collector?->email ?? '--',
                'partner_name' => $handover->collector?->reseller?->name ?? __('ISP Core (HQ)'),
            ],
            'partner_name' => $handover->collector?->reseller?->name ?? __('ISP Core (HQ)'),
            'verifier' => $handover->verifier ? [
                'id' => $handover->verifier->id,
                'name' => $handover->verifier->name,
                'email' => $handover->verifier->email,
            ] : null,
            'company' => [
                'name' => $tenant->company_name ?: ($tenant->name ?? __('ISP Management Portal')),
                'phone' => $tenant->phone ?: ($tenant->support_phone ?? '01700-000000'),
                'address' => $tenant->address ?: __('Head Office, Internet Service Provider'),
            ],
            'receipts' => $payments->map(function ($p) use ($currencySymbol) {
                return [
                    'id' => $p->id,
                    'invoice_no' => $p->invoice_no,
                    'customer_name' => $p->customer?->name ?? __('N/A'),
                    'customer_code' => $p->customer?->customer_id ?? 'SO1000',
                    'amount' => (float) $p->amount,
                    'amount_formatted' => $currencySymbol . number_format($p->amount, 2),
                    'payment_method' => $p->payment_method,
                    'paid_time' => $p->paid_at ? $p->paid_at->translatedFormat('h:i A') : '--',
                ];
            })->values(),
        ];

        return response()->json([
            'success' => true,
            'handover' => $voucherData,
        ]);
    }

    /**
     * Verify and Approve Handover Voucher into Vault.
     */
    public function approveHandover(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $authUser = Auth::user();
        if (!$authUser->isOwner() && !$authUser->isIspAdmin()) {
            abort(403, __('Unauthorized. Only admins can approve handovers.'));
        }

        $tenant = $this->getTenant();
        $handover = TenantDailyCashHandover::where('tenant_id', $tenant->id)->findOrFail($id);

        if ($handover->status === 'approved') {
            return $request->wantsJson() 
                ? response()->json(['success' => false, 'message' => __('Voucher already approved.')], 422)
                : back()->with('error', __('Voucher already approved.'));
        }

        $remarks = $request->input('manager_remarks', __('Verified physical cash and approved into vault.'));
        $currencySymbol = $tenant?->currency_symbol ?? '৳';
        $formattedAmount = $currencySymbol . number_format($handover->handed_over_amount, 2);

        DB::beginTransaction();
        try {
            $handover->status = 'approved';
            $handover->verified_by = $authUser->id;
            $handover->verified_at = Carbon::now();
            $handover->manager_remarks = $remarks;
            $handover->save();

            // Ensure constituent payments are locked
            if (Schema::hasColumn('tenant_customer_payments', 'handover_id') && $handover->payments()->count() === 0) {
                TenantCustomerPayment::where('tenant_id', $tenant->id)
                    ->where('collected_by', $handover->collector_id)
                    ->whereDate('paid_at', $handover->handover_date->toDateString())
                    ->where('payment_method', 'cash')
                    ->whereNull('handover_id')
                    ->whereNotIn('status', ['void', 'refunded', 'cancelled'])
                    ->update(['handover_id' => $handover->id]);
            }

            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => 'App\Models\User',
                'actor_id' => $authUser->id,
                'actor_name' => $authUser->name,
                'event_type' => 'CASH_HANDOVER_APPROVED',
                'description' => __("Approved cash handover voucher :no (:amount) for collector ':name'.", [
                    'no' => $handover->handover_no,
                    'amount' => $formattedAmount,
                    'name' => $handover->collector?->name ?? __('Staff Collector'),
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => [
                    'handover_id' => $handover->id,
                    'handover_no' => $handover->handover_no,
                    'collector_id' => $handover->collector_id,
                    'handed_over_amount' => (float) $handover->handed_over_amount,
                ],
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $msg = __('Cash handover voucher :no (:amount) approved successfully and transferred into vault.', [
            'no' => $handover->handover_no,
            'amount' => $formattedAmount,
        ]);

        return $request->wantsJson() 
            ? response()->json(['success' => true, 'message' => $msg])
            : back()->with('success', $msg);
    }

    /**
     * Edit / Update Handover Voucher details.
     */
    public function updateHandover(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $authUser = Auth::user();
        $isAdmin = $authUser->isOwner() || $authUser->isIspAdmin();
        $tenant = $this->getTenant();
        $handover = TenantDailyCashHandover::where('tenant_id', $tenant->id)->findOrFail($id);

        if (!$isAdmin && $handover->collector_id !== $authUser->id) {
            abort(403, __('Unauthorized to edit this handover.'));
        }

        $validated = $request->validate([
            'handed_over_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
            'shift_type' => 'nullable|string|in:daily,morning,evening,night,full_day',
        ]);

        $newAmount = (float) $validated['handed_over_amount'];
        $systemCash = (float) $handover->system_collected_amount;
        $shortage = max(0, $systemCash - $newAmount);
        $excess = max(0, $newAmount - $systemCash);

        $handover->handed_over_amount = $newAmount;
        $handover->shortage_amount = $shortage;
        $handover->excess_amount = $excess;
        if (isset($validated['notes'])) {
            $handover->notes = $validated['notes'];
        }
        if (!empty($validated['shift_type'])) {
            $handover->shift_type = $validated['shift_type'];
        }
        $handover->save();

        $currencySymbol = $tenant?->currency_symbol ?? '৳';
        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => $authUser->id,
            'actor_name' => $authUser->name,
            'event_type' => 'CASH_HANDOVER_UPDATED',
            'description' => __('Updated cash handover voucher :no amount to :amount', [
                'no' => $handover->handover_no,
                'amount' => $currencySymbol . number_format($newAmount, 2),
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'handover_id' => $handover->id,
                'handed_over_amount' => $newAmount,
                'shortage_amount' => $shortage,
                'excess_amount' => $excess,
            ],
        ]);

        $msg = __('Cash handover voucher :no updated successfully.', ['no' => $handover->handover_no]);
        return $request->wantsJson() 
            ? response()->json(['success' => true, 'message' => $msg])
            : back()->with('success', $msg);
    }

    /**
     * Delete / Cancel Handover Voucher and unlock constituent payments.
     */
    public function deleteHandover(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $authUser = Auth::user();
        if (!$authUser->isOwner() && !$authUser->isIspAdmin()) {
            abort(403, __('Unauthorized. Only admins can delete handover records.'));
        }

        $tenant = $this->getTenant();
        $handover = TenantDailyCashHandover::where('tenant_id', $tenant->id)->findOrFail($id);

        DB::beginTransaction();
        try {
            // Unlock constituent payments
            if (Schema::hasColumn('tenant_customer_payments', 'handover_id')) {
                TenantCustomerPayment::where('handover_id', $handover->id)
                    ->update(['handover_id' => null]);
            }

            $handoverNo = $handover->handover_no;
            $handover->delete();

            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => 'App\Models\User',
                'actor_id' => $authUser->id,
                'actor_name' => $authUser->name,
                'event_type' => 'CASH_HANDOVER_DELETED',
                'description' => __('Deleted cash handover voucher :no and unlocked constituent cash payments.', ['no' => $handoverNo]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $msg = __('Cash handover voucher :no deleted successfully and payments unlocked.', ['no' => $handoverNo]);
        return $request->wantsJson() 
            ? response()->json(['success' => true, 'message' => $msg])
            : back()->with('success', $msg);
    }

    /**
     * Resolve safe return link & label when entering the unified collection terminal from another module.
     *
     * @return array{key: string, url: string, label: string}
     */
    protected function resolveCollectReturnInfo(Request $request, ?int $customerId = null): array
    {
        $key = strtolower(trim((string) $request->input('return_to', '')));

        return match ($key) {
            'dashboard' => [
                'key' => 'dashboard',
                'url' => route('tenant.dashboard'),
                'label' => __('Dashboard'),
            ],
            'invoices' => [
                'key' => 'invoices',
                'url' => route('tenant.finance.invoices', ['status' => 'due']),
                'label' => __('Due Invoices'),
            ],
            'payments' => [
                'key' => 'payments',
                'url' => route('tenant.finance.payments'),
                'label' => __('Payment Receipts'),
            ],
            'customers' => [
                'key' => 'customers',
                'url' => route('tenant.customers.index'),
                'label' => __('Customers'),
            ],
            'customer' => [
                'key' => $customerId ? 'customer' : 'customers',
                'url' => $customerId ? route('tenant.customers.show', $customerId) : route('tenant.customers.index'),
                'label' => $customerId ? __('Customer Profile') : __('Customers'),
            ],
            default => [
                'key' => 'due-customers',
                'url' => route('tenant.collector.due-customers'),
                'label' => __('Due List'),
            ],
        };
    }

    /**
     * Show Unified POS Subscriber Picker when /admin/collector/collect is opened without a customer ID.
     */
    public function showCollectIndex(Request $request): View
    {
        $tenant = $this->getTenant();
        $authUser = Auth::user();
        $isResellerUser = $authUser->isResellerUser() || !empty($authUser->reseller_id);
        $currencySymbol = $tenant?->currency_symbol ?? '৳';
        $returnInfo = $this->resolveCollectReturnInfo($request);
        $search = trim((string) $request->input('search', ''));
        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $hasPackageId = Schema::hasColumn('tenant_customers', 'package_id');
        $hasInternetPackageId = Schema::hasColumn('tenant_customers', 'internet_package_id');
        $hasPackageName = Schema::hasColumn('tenant_customers', 'package_name');
        $hasZoneId = Schema::hasColumn('tenant_customers', 'zone_id');
        $hasCoverageZoneId = Schema::hasColumn('tenant_customers', 'coverage_zone_id');
        $hasZoneCol = Schema::hasColumn('tenant_customers', 'zone');

        $customerQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->when($isResellerUser, fn ($q) => $q->where('reseller_id', (int) $authUser->reseller_id));

        if ($authUser->isCollector()) {
            if (empty($authUser->reseller_id)) {
                $customerQuery->whereNull('reseller_id');
            }
            $customerQuery = $this->applyAssignedAreaScope($customerQuery, $authUser, (int) $tenant->id);
        }

        $zoneLookup = TenantCoverageZone::where('tenant_id', $tenant->id)->pluck('name', 'id');
        $packageCols = ['id', 'name', 'price'];
        if (Schema::hasColumn('tenant_internet_packages', 'package_name')) {
            $packageCols[] = 'package_name';
        }
        $packageLookup = TenantInternetPackage::where('tenant_id', $tenant->id)
            ->get($packageCols)
            ->keyBy('id');

        if ($search !== '') {
            $like = '%' . $search . '%';
            $matchingZoneIds = $zoneLookup
                ->filter(fn ($name) => stripos((string) $name, $search) !== false)
                ->keys()
                ->all();
            $matchingPackageIds = $packageLookup
                ->filter(fn ($pkg) => stripos((string) ($pkg->name ?? ''), $search) !== false
                    || stripos((string) ($pkg->package_name ?? ''), $search) !== false)
                ->keys()
                ->all();

            $customerQuery->where(function (Builder $q) use (
                $like,
                $hasZoneCol,
                $hasPackageName,
                $hasZoneId,
                $hasCoverageZoneId,
                $hasPackageId,
                $hasInternetPackageId,
                $matchingZoneIds,
                $matchingPackageIds
            ): void {
                $q->where('name', 'like', $like)
                    ->orWhere('customer_id', 'like', $like)
                    ->orWhere('username', 'like', $like)
                    ->orWhere('phone', 'like', $like);

                if ($hasZoneCol) {
                    $q->orWhere('zone', 'like', $like);
                }
                if ($hasPackageName) {
                    $q->orWhere('package_name', 'like', $like);
                }
                if (!empty($matchingZoneIds)) {
                    if ($hasZoneId) {
                        $q->orWhereIn('zone_id', $matchingZoneIds);
                    }
                    if ($hasCoverageZoneId) {
                        $q->orWhereIn('coverage_zone_id', $matchingZoneIds);
                    }
                }
                if (!empty($matchingPackageIds)) {
                    if ($hasPackageId) {
                        $q->orWhereIn('package_id', $matchingPackageIds);
                    }
                    if ($hasInternetPackageId) {
                        $q->orWhereIn('internet_package_id', $matchingPackageIds);
                    }
                }
            });
        }

        $selectCols = array_values(array_filter([
            'id',
            'customer_id',
            'name',
            'username',
            'phone',
            'monthly_bill',
            'due_amount',
            'status',
            $hasPackageId ? 'package_id' : null,
            $hasInternetPackageId ? 'internet_package_id' : null,
            $hasPackageName ? 'package_name' : null,
            $hasZoneId ? 'zone_id' : null,
            $hasCoverageZoneId ? 'coverage_zone_id' : null,
            $hasZoneCol ? 'zone' : null,
        ]));

        $customers = $customerQuery
            ->orderByDesc('due_amount')
            ->orderBy('name')
            ->paginate($perPage, $selectCols)
            ->withQueryString();

        $customers->getCollection()->transform(function (TenantCustomer $c) use ($zoneLookup, $packageLookup): TenantCustomer {
            $attrs = $c->getAttributes();
            $zoneKey = $attrs['zone_id'] ?? ($attrs['coverage_zone_id'] ?? null);
            $rawZone = $attrs['zone'] ?? null;
            $areaName = ($zoneKey && isset($zoneLookup[$zoneKey]))
                ? $zoneLookup[$zoneKey]
                : ($rawZone ?: '—');

            $pkgKey = $attrs['package_id'] ?? ($attrs['internet_package_id'] ?? null);
            $pkg = $pkgKey ? ($packageLookup[$pkgKey] ?? null) : null;
            $pkgName = $pkg
                ? ($pkg->name ?: ($pkg->package_name ?? '—'))
                : (!empty($attrs['package_name']) ? $attrs['package_name'] : '—');

            $dueAmt = (float) ($c->due_amount ?? 0);
            $displayAmt = $dueAmt > 0 ? $dueAmt : (float) ($c->monthly_bill ?: ($pkg?->price ?? 0));

            $c->setAttribute('display_area', $areaName);
            $c->setAttribute('display_package', $pkgName);
            $c->setAttribute('display_amount', $displayAmt);

            return $c;
        });

        return view('tenant.collector.collect', compact(
            'tenant',
            'authUser',
            'customers',
            'search',
            'perPage',
            'currencySymbol',
            'returnInfo'
        ));
    }

    /**
     * Show Dedicated Full-Page POS Billing & Payment Counter for a Subscriber.
     */
    public function showCollectPage(Request $request, $customerId): View
    {
        $tenant = $this->getTenant();
        $authUser = Auth::user();
        $isResellerUser = $authUser->isResellerUser() || !empty($authUser->reseller_id);

        $customerQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->when($isResellerUser, fn ($q) => $q->where('reseller_id', (int) $authUser->reseller_id))
            ->with(['package', 'router', 'coverageZone', 'zone']);
        if ($authUser->isCollector()) {
            $customerQuery = $this->applyAssignedAreaScope($customerQuery, $authUser, (int) $tenant->id);
        }
        $customer = $customerQuery->findOrFail($customerId);

        // Recent payment history for this customer (latest 5)
        $recentPayments = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->with('collector')
            ->latest('id')
            ->limit(5)
            ->get();

        // Recent unpaid/due invoices
        $unpaidInvoices = collect();
        $targetInvoice = null;
        if (class_exists('App\Models\TenantCustomerInvoice')) {
            $unpaidInvoices = \App\Models\TenantCustomerInvoice::where('tenant_id', $tenant->id)
                ->where('customer_id', $customer->id)
                ->whereIn('status', ['unpaid', 'partially_paid', 'partial', 'due', 'overdue'])
                ->orderBy('due_date', 'asc')
                ->limit(6)
                ->get();

            $requestedInvoiceId = $request->integer('invoice_id');
            if ($requestedInvoiceId > 0) {
                $targetInvoice = \App\Models\TenantCustomerInvoice::where('tenant_id', $tenant->id)
                    ->where('customer_id', $customer->id)
                    ->whereKey($requestedInvoiceId)
                    ->whereNotIn('status', ['paid', 'cancelled'])
                    ->where('due_amount', '>', 0)
                    ->first();
            }

            if (! $targetInvoice) {
                $currentMonthStart = Carbon::now($tenant->timezone ?: config('app.timezone'))->startOfMonth()->toDateString();
                $targetInvoice = $unpaidInvoices
                    ->sortByDesc('id')
                    ->first(function ($inv) use ($currentMonthStart): bool {
                        if ((float) ($inv->due_amount ?? 0) <= 0) {
                            return false;
                        }

                        $periodDate = $inv->service_period_start ?: $inv->due_date;

                        return $periodDate && Carbon::parse($periodDate)->toDateString() >= $currentMonthStart;
                    });
            }
        }

        // Live MikroTik Session Check (defensive)
        $isOnline = false;
        try {
            if ($customer->router_id && !empty($customer->username) && class_exists('App\Services\Network\MikrotikApiService')) {
                // Quick check if customer is marked online
                $isOnline = $customer->status === 'active' && ($customer->last_online_at && Carbon::parse($customer->last_online_at)->diffInMinutes(now()) < 15);
            }
        } catch (\Throwable $e) {}

        $currencySymbol = $tenant?->currency_symbol ?? '৳';
        $canSetCustomPaymentDate = $authUser?->isSuperAdmin() === true;
        $canEditCollectionAmount = $authUser?->isIspAdmin() === true || in_array($authUser?->role, ['isp_manager'], true);
        $canEditDiscount = $canEditCollectionAmount;
        $returnInfo = $this->resolveCollectReturnInfo($request, $customer->id);

        $resellerSummary = null;
        if (!empty($customer->reseller_id)) {
            $reseller = \App\Models\TenantReseller::where('tenant_id', $tenant->id)->find($customer->reseller_id);
            if ($reseller) {
                $vatPolicy = $reseller->vatPolicyFor($tenant, $customer);
                $sampleAmount = (float) ($targetInvoice?->due_amount ?: ($customer->due_amount > 0 ? $customer->due_amount : ($customer->monthly_bill ?: ($customer->package?->price ?? 0))));
                $breakdown = $reseller->calculateCommissionBreakdown($sampleAmount, $vatPolicy['excluded'], $vatPolicy['vat_rate']);
                $resellerSummary = [
                    'name' => $reseller->company_name ?: $reseller->name,
                    'commission_rate' => (float) ($reseller->commission_rate ?? 0),
                    'wallet_balance' => (float) $reseller->wallet_balance,
                    'credit_limit' => (float) $reseller->credit_limit,
                    'available_balance' => (float) $reseller->total_available_balance,
                    'vat_excluded' => $vatPolicy['excluded'],
                    'vat_rate' => $vatPolicy['vat_rate'],
                    'actor_is_reseller' => $isResellerUser,
                    'sample_amount' => $sampleAmount,
                    'sample_commission' => $breakdown['commission_amount'],
                    'sample_reseller_cost' => $breakdown['reseller_cost'],
                    'sample_vat' => $breakdown['vat_amount'],
                ];
            }
        }

        return view('tenant.collector.collect', compact(
            'tenant',
            'authUser',
            'customer',
            'recentPayments',
            'unpaidInvoices',
            'targetInvoice',
            'isOnline',
            'currencySymbol',
            'canSetCustomPaymentDate',
            'canEditCollectionAmount',
            'canEditDiscount',
            'returnInfo',
            'resellerSummary'
        ));
    }

    /**
     * Show Dedicated 58mm / 80mm POS Thermal Receipt Slip.
     */
    public function showThermalReceipt(Request $request, $paymentId): View
    {
        $tenant = $this->getTenant();
        $authUser = Auth::user();
        $isResellerUser = $authUser && ($authUser->isResellerUser() || !empty($authUser->reseller_id));

        $payment = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->when($isResellerUser, fn ($q) => $q->where('reseller_id', (int) $authUser->reseller_id))
            ->when($authUser && $authUser->isCollector(), fn ($q) => $q->where('collected_by', $authUser->id))
            ->with(['customer.package', 'customer.coverageZone', 'reseller', 'invoice', 'collector'])
            ->findOrFail($paymentId);

        $currencySymbol = $tenant?->currency_symbol ?? '৳';

        return view('tenant.finance.money_receipt', [
            'tenant' => $tenant,
            'payment' => $payment,
            'currencySymbol' => $currencySymbol,
            'defaultMode' => 'thermal',
        ]);
    }

    private function resellerCollectorCustomers(User $collector): Builder
    {
        $zoneColumn = Schema::hasColumn('tenant_customers', 'zone_id')
            ? 'tenant_customers.zone_id'
            : 'tenant_customers.coverage_zone_id';

        return TenantCustomer::where('tenant_id', $collector->tenant_id)
            ->where('reseller_id', $collector->reseller_id)
            ->where(function (Builder $query) use ($collector, $zoneColumn) {
                $query->where('assigned_collector_id', $collector->id)
                    ->orWhereExists(function ($zone) use ($collector, $zoneColumn) {
                        $zone->selectRaw('1')
                            ->from('tenant_coverage_zones')
                            ->whereColumn('tenant_coverage_zones.id', $zoneColumn)
                            ->where('tenant_coverage_zones.tenant_id', $collector->tenant_id)
                            ->where('tenant_coverage_zones.reseller_id', $collector->reseller_id)
                            ->where('tenant_coverage_zones.staff_id', $collector->id);
                    });
            });
    }

    private function resellerCollectorFilteredCustomers(Request $request, array &$filters): Builder
    {
        $collector = $request->user();
        $search = $request->query('search');
        $status = $request->query('status');
        $minimum = $request->query('minimum_due');
        $connection = $request->query('connection_type');
        $filters = [
            'search' => is_string($search) ? mb_substr(trim($search), 0, 100) : '',
            'status' => in_array($status, ['due', 'active', 'expired'], true) ? $status : 'all',
            'minimum_due' => is_scalar($minimum) && is_numeric($minimum) && $minimum >= 0 ? (float) $minimum : null,
            'connection_type' => in_array($connection, ['pppoe', 'static_ip', 'hotspot'], true) ? $connection : null,
        ];

        return $this->resellerCollectorCustomers($collector)
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $term = '%' . $filters['search'] . '%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('customer_id', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->when($filters['status'] !== 'all', fn ($query) => $filters['status'] === 'due'
                ? $query->where('due_amount', '>', 0) : $query->where('status', $filters['status']))
            ->when($filters['minimum_due'] !== null, fn ($query) => $query->where('due_amount', '>=', $filters['minimum_due']))
            ->when($filters['connection_type'], fn ($query, $value) => $query->where('connection_type', $value))
            ->orderBy('name')->orderBy('id');
    }

    private function resellerCollectorPayments(User $collector): Builder
    {
        return TenantCustomerPayment::where('tenant_id', $collector->tenant_id)
            ->where('reseller_id', $collector->reseller_id)->where('collected_by', $collector->id);
    }

    private function resellerCollectorInvoices(TenantCustomer $customer): Builder
    {
        return TenantCustomerInvoice::where('tenant_id', $customer->tenant_id)->where('customer_id', $customer->id)
            ->whereIn('status', ['unpaid', 'partial', 'overdue', 'partially_paid'])
            ->where('due_amount', '>', 0)->orderBy('due_date')->orderBy('id');
    }

    public function resellerCollectorDashboard(Request $request): View
    {
        $collector = $request->user();
        $tenant = $this->getTenant();
        $assigned = $this->resellerCollectorCustomers($collector);
        $paid = $this->resellerCollectorPayments($collector)->whereIn('status', ['paid', 'completed', 'approved', 'active']);
        $today = (clone $paid)->whereDate(DB::raw('COALESCE(paid_at, created_at)'), today());
        $thisMonth = (clone $paid)->whereDate(DB::raw('COALESCE(paid_at, created_at)'), '>=', now()->startOfMonth()->toDateString());
        $due = (clone $assigned)->where('due_amount', '>', 0);
        $hasHandoverCol = Schema::hasColumn('tenant_customer_payments', 'handover_id');

        $stats = [
            'customers' => (clone $assigned)->count(),
            'due' => (clone $due)->count(),
            'online' => (clone $assigned)->where('online_status', 'online')->count(),
            'today' => (float) (clone $today)->sum('amount'),
            'receipts' => (clone $today)->count(),
            'cash' => (float) (clone $paid)->where('payment_method', 'cash')->when($hasHandoverCol, fn ($q) => $q->whereNull('handover_id'))->sum('amount'),
            'handovers' => TenantDailyCashHandover::where('tenant_id', $collector->tenant_id)
                ->where('reseller_id', $collector->reseller_id)->where('collector_id', $collector->id)
                ->where('status', 'pending')->count(),
            'this_month' => (float) (clone $thisMonth)->sum('amount'),
            'total_due_amount' => (float) (clone $assigned)->sum('due_amount'),
            'active_customers' => (clone $assigned)->where('status', 'active')->count(),
        ];

        $customers = $due->with(['package', 'zone'])->orderByDesc('due_amount')->orderBy('id')->limit(6)->get();
        $recentPayments = (clone $paid)->with(['customer.package'])->latest('id')->limit(6)->get();
        $currencySymbol = $tenant?->currency_symbol ?? '৳';
        $isResellerCollector = true;

        return view('tenant.collector.dashboard', compact(
            'tenant',
            'stats',
            'customers',
            'recentPayments',
            'currencySymbol',
            'isResellerCollector'
        ));
    }

    public function resellerCollectorIndex(Request $request): View
    {
        $filters = [];
        $query = $this->resellerCollectorFilteredCustomers($request, $filters);
        $pageSizes = [15, 20, 30, 50, 100, 250, 500];
        $perPage = $request->integer('per_page', 20);
        $perPage = in_array($perPage, $pageSizes, true) ? $perPage : 20;
        $customers = $query->with('package')->paginate($perPage)->withQueryString();
        $pool = $this->resellerCollectorCustomers($request->user());
        $stats = [
            'customers' => (clone $pool)->count(),
            'due' => (clone $pool)->where('due_amount', '>', 0)->count(),
            'active' => (clone $pool)->where('status', 'active')->count(),
            'expired' => (clone $pool)->where('status', 'expired')->count(),
            'outstanding' => (clone $pool)->sum('due_amount'),
            'matches' => $customers->total(),
        ];

        return view('tenant.collector.due_customers', compact('customers', 'filters', 'pageSizes', 'perPage', 'stats'));
    }

    public function resellerCollectorShow(Request $request, int $id): View|JsonResponse
    {
        $customer = $this->resellerCollectorCustomers($request->user())->with('package')->findOrFail($id);
        $due = max(0, (float) $customer->due_amount, (float) $this->resellerCollectorInvoices($customer)->sum('due_amount'));
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'customer' => [
                'id' => $customer->id, 'name' => $customer->name, 'customer_id' => $customer->customer_id,
                'phone' => $customer->phone, 'due_amount' => $due, 'status' => $customer->status,
            ]]);
        }

        $requestKey = (string) Str::uuid();

        return view('tenant.collector.collect', compact('customer', 'due', 'requestKey'));
    }

    public function resellerCollectorCollect(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $collector = $request->user();
        $this->resellerCollectorCustomers($collector)->findOrFail($id);
        $input = $request->validate([
            'request_key' => ['required', 'uuid'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'payment_method' => ['sometimes', 'in:cash'],
        ]);
        $amount = (float) $input['amount'];
        $key = hash('sha256', implode(':', ['collector-cash', $collector->id, $id, $input['request_key']]));

        $payment = DB::transaction(function () use ($collector, $id, $amount, $key) {
            $reseller = TenantReseller::where('tenant_id', $collector->tenant_id)->lockForUpdate()->findOrFail($collector->reseller_id);
            $customer = $this->resellerCollectorCustomers($collector)->lockForUpdate()->findOrFail($id);
            $existing = $this->resellerCollectorPayments($collector)->where('request_key', $key)->first();
            if ($existing) {
                if ((float) $existing->amount !== $amount) {
                    throw ValidationException::withMessages(['amount' => __('This payment request was already used with a different amount.')]);
                }

                return $existing;
            }

            $invoices = $this->resellerCollectorInvoices($customer)->lockForUpdate()->get();
            $outstanding = max(0, (float) $customer->due_amount, (float) $invoices->sum('due_amount'));
            if ($amount > $outstanding) {
                throw ValidationException::withMessages(['amount' => __('The amount exceeds the outstanding balance.')]);
            }

            $tenantModel = \App\Models\Tenant::find($collector->tenant_id);
            $vatPolicy = $reseller->vatPolicyFor($tenantModel, $customer);
            $cost = round($reseller->calculateResellerCost($amount, $vatPolicy['excluded'], $vatPolicy['vat_rate']), 2);
            if ($cost > (float) $reseller->total_available_balance) {
                throw ValidationException::withMessages(['amount' => __('The reseller wallet has insufficient available balance.')]);
            }

            $commissionSplit = \App\Services\Billing\CustomerPaymentService::computeCommissionSplit($collector->tenant, $customer, $amount);
            $receipt = TenantCustomerPayment::generateInvoiceNo($collector->tenant_id);
            $payment = $this->resellerCollectorPayments($collector)->create([
                'tenant_id' => $collector->tenant_id, 'reseller_id' => $reseller->id,
                'customer_id' => $customer->id, 'invoice_id' => $invoices->count() === 1 ? $invoices->first()->id : null,
                'invoice_no' => $receipt, 'billing_month' => now()->format('Y-m'),
                'request_key' => $key, 'amount' => $amount, 'discount' => 0,
                'commission_rate' => $commissionSplit['commission_rate'],
                'reseller_commission' => $commissionSplit['reseller_commission'],
                'isp_net_amount' => $commissionSplit['isp_net_amount'],
                'payment_method' => 'cash', 'collected_by' => $collector->id, 'status' => 'paid', 'paid_at' => now(),
            ]);

            $remaining = $amount;
            foreach ($invoices as $invoice) {
                if ($remaining <= 0) {
                    break;
                }
                $applied = min($remaining, (float) $invoice->due_amount);
                $left = round((float) $invoice->due_amount - $applied, 2);
                $invoiceData = [
                    'paid_amount' => round((float) $invoice->paid_amount + $applied, 2),
                    'due_amount' => $left, 'status' => $left > 0 ? 'partial' : 'paid',
                    'paid_at' => now(), 'payment_method' => 'cash',
                ];

                // Keep invoice-level commission/net figures synchronized with the
                // payment record, including partial and multi-invoice collections.
                $invoiceSplit = \App\Services\Billing\CustomerPaymentService::computeCommissionSplit(
                    $tenantModel,
                    $customer,
                    (float) $applied,
                );
                if (Schema::hasColumn('tenant_customer_invoices', 'reseller_commission')) {
                    $invoiceData['reseller_commission'] = round(
                        (float) ($invoice->reseller_commission ?? 0) + $invoiceSplit['reseller_commission'],
                        2,
                    );
                }
                if (Schema::hasColumn('tenant_customer_invoices', 'isp_net_amount')) {
                    $invoiceData['isp_net_amount'] = round(
                        (float) ($invoice->isp_net_amount ?? 0) + $invoiceSplit['isp_net_amount'],
                        2,
                    );
                }

                // Use the query builder here so the invoice-level financial split
                // cannot be dropped by model-level guards/casts in collector flows.
                DB::table('tenant_customer_invoices')
                    ->where('id', $invoice->id)
                    ->update($invoiceData);
                $remaining = round($remaining - $applied, 2);
            }

            $customer->update(['due_amount' => round($outstanding - $amount, 2)]);
            if ($cost > 0) {
                $before = (float) $reseller->wallet_balance;
                $reseller->decrement('wallet_balance', $cost);
                TenantResellerWalletTransaction::create([
                    'tenant_id' => $collector->tenant_id, 'reseller_id' => $reseller->id,
                    'trx_id' => 'TRX-' . strtoupper(Str::random(16)), 'type' => 'DEBIT', 'amount' => $cost,
                    'balance_before' => $before, 'balance_after' => $reseller->wallet_balance,
                    'payment_method' => 'CASH', 'reference_no' => $receipt, 'reference_id' => $payment->id,
                    'reference_type' => TenantCustomerPayment::class, 'created_by' => $collector->id,
                ]);
            }

            TenantActivityLog::create([
                'tenant_id' => $collector->tenant_id, 'actor_type' => 'reseller', 'actor_id' => $collector->id,
                'actor_name' => $collector->name, 'event_type' => 'collector_cash_payment',
                'description' => "Cash payment recorded. Receipt {$receipt}.",
            ]);

            return $payment;
        }, 3);

        $receiptUrl = route('tenant.finance.payments.show', $payment->id);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'invoice_no' => $payment->invoice_no, 'receipt_url' => $receiptUrl])
            : redirect($receiptUrl)->with('success', __('Cash payment recorded.'));
    }

    public function resellerCollectorExport(Request $request): StreamedResponse
    {
        $filters = [];
        $customers = $this->resellerCollectorFilteredCustomers($request, $filters)->cursor();

        return response()->streamDownload(function () use ($customers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['#', 'Customer ID', 'Customer', 'Phone', 'Due Amount', 'Status'], escape: '');
            foreach ($customers as $index => $customer) {
                $row = [$index + 1, $customer->customer_id, $customer->name, $customer->phone, (float) $customer->due_amount, $customer->status];
                $row = array_map(fn ($value) => is_string($value) && preg_match('/^(?:\s*[=+@-]|[\t\r\n])/', $value) ? "'" . $value : $value, $row);
                fputcsv($handle, $row, escape: '');
            }
            fclose($handle);
        }, 'assigned-customers-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function resellerCollectorPrint(Request $request): View
    {
        $filters = [];
        $customers = $this->resellerCollectorFilteredCustomers($request, $filters)->get();

        return view('tenant.collector.due_customers_print', compact('customers'));
    }
}
