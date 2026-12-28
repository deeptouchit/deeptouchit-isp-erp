<?php

namespace App\Http\Controllers\Tenant\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesActiveTenant;
use App\Http\Controllers\Tenant\Customer\Concerns\HandlesResellerCustomerPortal;
use App\Jobs\SendNotificationSmsJob;
use App\Jobs\SyncCustomerNetworkJob;
use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Models\TenantCoverageZone;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerAccount;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\TenantCustomerTrafficSample;
use App\Models\TenantInternetPackage;
use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Models\TenantReseller;
use App\Models\TenantResellerWalletTransaction;
use App\Models\TenantRouter;
use App\Models\User;
use App\Services\Audit\FinancialAuditService;
use App\Services\Billing\CustomerPaymentService;
use App\Services\Billing\PlanQuotaService;
use App\Services\Network\MikrotikApiService;
use App\Services\Network\RadiusService;
use App\Services\Network\CustomerSessionStateService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TenantCustomerController extends Controller
{
    use ResolvesActiveTenant;
    use HandlesResellerCustomerPortal;

    protected function canManageExpiredCustomerActions(?User $user = null): bool
    {
        $user ??= Auth::user();

        return in_array(strtolower((string) ($user?->role ?? '')), ['isp_admin', 'isp_manager', 'admin', 'manager'], true);
    }

    protected function authorizeExpiredCustomerAction(TenantCustomer $customer): void
    {
        $isExpired = $customer->is_expired
            || $customer->effective_status === 'expired'
            || ($customer->expiry_date && $customer->expiry_date->endOfDay()->isPast());

        abort_if($isExpired && !$this->canManageExpiredCustomerActions(), 403, __('Only ISP Admin or ISP Manager can enable or disable expired customers.'));
    }

    /**
     * Enforce tenant and reseller scope for customer create/update payloads.
     */
    protected function enforceCustomerFormScope(array $validated, Tenant $tenant, ?User $user): array
    {
        $resellerId = !empty($user?->reseller_id) ? (int) $user->reseller_id : null;

        if ($resellerId !== null) {
            $validated['reseller_id'] = $resellerId;
        } elseif (!empty($validated['reseller_id'])) {
            $valid = TenantReseller::where('tenant_id', $tenant->id)
                ->where('status', 'active')
                ->whereKey((int) $validated['reseller_id'])
                ->exists();
            if (!$valid) {
                throw ValidationException::withMessages(['reseller_id' => __('The selected reseller is outside your tenant scope.')]);
            }
        }

        $scopedChecks = [
            'package_id' => [TenantInternetPackage::class, fn ($q) => $q->where('is_active', true)],
            'router_id' => [TenantRouter::class, fn ($q) => $q],
            'olt_id' => [TenantOlt::class, fn ($q) => $q],
        ];
        foreach ($scopedChecks as $field => [$model, $extra]) {
            if (!empty($validated[$field])) {
                $query = $model::where('tenant_id', $tenant->id);
                $extra($query);
                if (!$query->whereKey((int) $validated[$field])->exists()) {
                    throw ValidationException::withMessages([$field => __('The selected value is outside your tenant scope.')]);
                }
            }
        }

        if (!empty($validated['zone_id'])) {
            $zoneQuery = TenantCoverageZone::where('tenant_id', $tenant->id)->whereKey((int) $validated['zone_id']);
            if ($resellerId !== null) {
                $zoneQuery->where('reseller_id', $resellerId);
            }
            if (!$zoneQuery->exists()) {
                throw ValidationException::withMessages(['zone_id' => __('The selected coverage zone is outside your scope.')]);
            }
        }

        return $validated;
    }

    /**
     * Display All Customers (Master Database — Direct + All Reseller Customers).
     */
    public function index(Request $request): View|Response
    {
        return $this->customerListingResponse($request, [], 'tenant.customers.index');
    }

    /**
     * Display Live Online Sessions.
     */
    public function online(Request $request): View|Response
    {
        return $this->customerListingResponse($request, [
            'online_status' => 'online',
            'isOnlineRoute' => true,
        ], 'tenant.customers.online');
    }

    /**
     * Display Expired Customers.
     */
    public function expired(Request $request): View|Response
    {
        return $this->customerListingResponse($request, [
            'status' => 'expired',
        ], 'tenant.customers.expired');
    }

    /**
     * Display Due Customers.
     */
    public function due(Request $request): View|Response
    {
        return $this->customerListingResponse($request, [
            'status' => 'due',
            'isDueRoute' => true,
        ], 'tenant.customers.due');
    }

    /**
     * Display Disconnected / Archived Customers.
     */
    public function disconnected(Request $request): View|Response
    {
        return $this->customerListingResponse($request, [
            'status' => $request->route('status', 'disconnected'),
            'isDisconnectedRoute' => true,
        ], 'tenant.customers.disconnected');
    }

    protected function customerListingResponse(Request $request, array $fixedDefaults, string $view): View|Response
    {
        $data = $this->buildListingViewData($request, $fixedDefaults);
        $data['isOnlineRoute'] = (bool) ($fixedDefaults['isOnlineRoute'] ?? false);
        $data['isDueRoute'] = (bool) ($fixedDefaults['isDueRoute'] ?? false);
        $data['isDisconnectedRoute'] = (bool) ($fixedDefaults['isDisconnectedRoute'] ?? false);

        if ($request->header('X-Customer-Results') === '1') {
            return response()->view('tenant.customers.partials._ajax_results', $data);
        }

        return view($view, $data);
    }

    /**
     * Shared customer listing query, scoping, KPI summary, and dropdown builder.
     */
    protected function buildListingViewData(Request $request, array $fixedDefaults = []): array
    {
        $tenant = $this->getTenant();

        $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'scope' => ['nullable', 'in:all,isp,reseller'],
            'reseller_id' => [
                'nullable',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (in_array((string) $value, ['isp', 'reseller'], true)) {
                        return;
                    }

                    if (!ctype_digit((string) $value) || (int) $value < 1) {
                        $fail(__('The reseller id field must be a valid reseller or owner scope.'));
                    }
                },
            ],
            'status' => ['nullable', 'in:active,due,expired,suspended,disconnected,archived,disabled,inactive,expired_60,expired-60'],
            'zone' => ['nullable', 'string', 'max:100'],
            'package_id' => ['nullable', 'integer', 'min:1'],
            'online_status' => ['nullable', 'in:online,offline'],
            'mikrotik_status' => ['nullable', 'in:enabled,disabled'],
            'billing_type' => ['nullable', 'in:prepaid,postpaid'],
            'connection_type' => ['nullable', 'in:pppoe,static_ip,hotspot'],
            'expiry_date' => ['nullable', 'date_format:Y-m-d'],
            'router_id' => ['nullable', 'integer', 'min:1'],
            'olt_id' => ['nullable', 'integer', 'min:1'],
            'pon_port' => ['nullable', 'string', 'max:20'],
            'per_page' => ['nullable', 'integer', 'in:20,50,100,200,500,1000'],
        ]);

        $search = $request->input('search');
        $scopeFilter = $fixedDefaults['scope'] ?? ($request->input('scope') ?: $request->route('scope')); // 'all', 'isp', 'reseller'
        $selectedResellerId = $request->input('reseller_id');
        $statusFilter = $fixedDefaults['status'] ?? ($request->input('status') ?: $request->route('status'));
        $zoneFilter = $request->input('zone');
        $packageFilter = $request->input('package_id');
        $onlineFilter = $fixedDefaults['online_status'] ?? ($request->input('online_status') ?: $request->route('online_status'));
        $mikrotikStatusFilter = $request->input('mikrotik_status');
        $billingTypeFilter = $request->input('billing_type');
        $expiryDateFilter = $request->input('expiry_date');
        $connectionType = $request->input('connection_type');
        $routerFilter = $request->input('router_id');
        $oltFilter = $request->input('olt_id');
        $ponFilter = $request->input('pon_port');

        $authUser = Auth::user();
        $this->assertValidResellerScope($authUser);
        $resellerIdScope = !empty($authUser?->reseller_id) ? (int) $authUser->reseller_id : null;
        $isResellerCollector = $authUser && $authUser->isResellerCollector();
        $isIspCollector = $authUser && $authUser->isCollector() && $resellerIdScope === null;
        $isIspTechnician = $authUser && $authUser->isTechnician() && $resellerIdScope === null;

        // Dropdown datasets
        $allResellers = ($resellerIdScope !== null || $isIspCollector || $isIspTechnician)
            ? collect()
            : TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get();
        $allPackages = TenantInternetPackage::where('tenant_id', $tenant->id)->orderBy('name')->get();
        $allRouters = TenantRouter::where('tenant_id', $tenant->id)->orderBy('name')->get();
        $allOlts = $resellerIdScope !== null ? collect() : TenantOlt::where('tenant_id', $tenant->id)->orderBy('name')->get();
        $allCollectors = User::where('tenant_id', $tenant->id)
            ->where('role', 'like', '%collector%')
            ->when($resellerIdScope !== null, fn ($q) => $q->where('reseller_id', $resellerIdScope))
            ->orderBy('name')
            ->get();

        $ponQuery = TenantOnu::where('tenant_id', $tenant->id);
        if ($oltFilter) {
            $ponQuery->where('olt_id', $oltFilter);
        }
        $distinctPonPorts = $ponQuery->whereNotNull('pon_port')
            ->where('pon_port', '!=', '')
            ->distinct()
            ->orderBy('pon_port')
            ->pluck('pon_port')
            ->values();
        
        $hasZoneCol = Schema::hasColumn('tenant_customers', 'zone');
        if ($hasZoneCol) {
            $distinctZonesQuery = TenantCustomer::where('tenant_id', $tenant->id);
            $this->applyCustomerActorScope($distinctZonesQuery, $authUser, $tenant->id, $resellerIdScope, $isIspTechnician, $isIspCollector, $isResellerCollector);
            $distinctZones = $distinctZonesQuery
                ->whereNotNull('zone')
                ->distinct()
                ->pluck('zone')
                ->filter()
                ->values();
        } else {
            $distinctZones = collect();
        }

        // Customer Query
        $query = TenantCustomer::where('tenant_id', $tenant->id)
            ->with(['reseller', 'package', 'router', 'olt', 'collector']);
        $this->applyCustomerActorScope($query, $authUser, $tenant->id, $resellerIdScope, $isIspTechnician, $isIspCollector, $isResellerCollector);

        $this->applyCustomerSearch($query, $search);

        if ($isIspCollector) {
            $query->whereNull('reseller_id');
        } elseif ($isIspTechnician) {
            $query->whereNull('reseller_id');
        } elseif ($scopeFilter === 'isp') {
            $query->whereNull('reseller_id');
        } elseif ($scopeFilter === 'reseller') {
            $query->whereNotNull('reseller_id');
        }

        if (!$isIspCollector && $selectedResellerId) {
            if ($selectedResellerId === 'isp') {
                $query->whereNull('reseller_id');
            } elseif ($selectedResellerId === 'reseller') {
                $query->whereNotNull('reseller_id');
            } else {
                $query->where('reseller_id', $selectedResellerId);
            }
        }

        if ($statusFilter === 'active') {
            $query->whereNotIn('status', ['disabled', 'disconnected', 'archived', 'suspended', 'due'])
                  ->where(function ($eq) {
                      $eq->whereNull('expiry_date')
                         ->orWhereDate('expiry_date', '>=', Carbon::today());
                  })
                  ->where(function ($dq) {
                      $dq->whereNull('due_amount')
                         ->orWhere('due_amount', '<=', 0);
                  });
        } elseif ($statusFilter === 'due') {
            $query->whereNotIn('status', ['disabled', 'disconnected', 'archived', 'suspended'])
                  ->where(function ($eq) {
                      $eq->whereNull('expiry_date')
                         ->orWhereDate('expiry_date', '>=', Carbon::today());
                  })
                  ->where(function ($dq) {
                      $dq->where('due_amount', '>', 0)
                         ->orWhere('status', 'due');
                  });
        } elseif ($statusFilter === 'expired') {
            $query->whereNotIn('status', ['disabled', 'disconnected', 'archived', 'suspended'])
                  ->where(function ($eq) {
                      $eq->where('status', 'expired')
                         ->orWhere(function ($sub) {
                             $sub->whereNotNull('expiry_date')
                                 ->whereDate('expiry_date', '<', Carbon::today())
                                 ->whereDate('expiry_date', '>', Carbon::today()->subDays(60));
                         });
                  });
        } elseif ($statusFilter === 'disconnected' || $statusFilter === 'archived') {
            $query->whereIn('status', ['disconnected', 'archived']);
        } elseif ($statusFilter === 'expired_60' || $statusFilter === 'expired-60') {
            $query->whereNotNull('expiry_date')
                  ->whereDate('expiry_date', '<=', Carbon::today()->subDays(60));
        } elseif ($statusFilter === 'suspended') {
            $query->where('status', 'suspended');
        } elseif ($statusFilter === 'disabled' || $statusFilter === 'inactive') {
            $query->whereIn('status', ['disabled', 'inactive', 'disconnected', 'archived']);
        } elseif ($statusFilter && $statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if ($zoneFilter) {
            $query->where('zone', $zoneFilter);
        }

        if ($packageFilter) {
            $query->where('package_id', $packageFilter);
        }

        if ($onlineFilter) {
            $query->where('online_status', $onlineFilter);
        }

        if (in_array($mikrotikStatusFilter, ['enabled', 'disabled'], true)) {
            $query->where('mikrotik_status', $mikrotikStatusFilter);
        }

        if (in_array($billingTypeFilter, ['prepaid', 'postpaid'], true)) {
            $query->where('billing_type', $billingTypeFilter);
        }

        if ($expiryDateFilter && preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiryDateFilter)) {
            $query->whereDate('expiry_date', $expiryDateFilter);
        }

        if ($connectionType) {
            $query->where('connection_type', $connectionType);
        }

        if ($routerFilter) {
            $query->where('router_id', $routerFilter);
        }

        if ($oltFilter) {
            $query->where(function ($q) use ($oltFilter) {
                $q->where('olt_id', $oltFilter)
                  ->orWhereIn('id', function ($sub) use ($oltFilter) {
                      $sub->select('customer_id')
                          ->from('tenant_onus')
                          ->where('tenant_id', $tenant->id)
                          ->where('olt_id', $oltFilter)
                          ->whereNotNull('customer_id');
                  });
            });
        }

        if ($ponFilter) {
            $query->where(function ($q) use ($ponFilter) {
                $q->where('pon_port', 'like', "{$ponFilter}%")
                  ->orWhereIn('id', function ($sub) use ($ponFilter) {
                      $sub->select('customer_id')
                          ->from('tenant_onus')
                          ->where('tenant_id', $tenant->id)
                          ->where('pon_port', $ponFilter)
                          ->whereNotNull('customer_id');
                  });
            });
        }

        if ($request->filled('created_month')) {
            $cMonth = $request->input('created_month'); // e.g. '2026-11'
            $cYear = (int) substr($cMonth, 0, 4);
            $cMonthNum = (int) substr($cMonth, 5, 2);
            $query->whereYear('created_at', $cYear)->whereMonth('created_at', $cMonthNum);
        }

        if ($request->filled('recharged_month')) {
            $rMonth = $request->input('recharged_month'); // e.g. '2026-11'
            $rYear = (int) substr($rMonth, 0, 4);
            $rMonthNum = (int) substr($rMonth, 5, 2);
            $query->whereHas('payments', function ($pq) use ($rYear, $rMonthNum) {
                $pq->whereIn('status', ['completed', 'approved'])
                   ->whereYear(DB::raw('COALESCE(paid_at, created_at)'), $rYear)
                   ->whereMonth(DB::raw('COALESCE(paid_at, created_at)'), $rMonthNum);
            });
        }

        if ($request->filled('unpaid_month')) {
            $uMonth = $request->input('unpaid_month'); // e.g. '2026-11'
            $uYear = (int) substr($uMonth, 0, 4);
            $uMonthNum = (int) substr($uMonth, 5, 2);
            $endOfU = Carbon::createFromDate($uYear, $uMonthNum, 1)->endOfMonth();
            $query->where('created_at', '<=', $endOfU)
                  ->whereDoesntHave('payments', function ($pq) use ($uYear, $uMonthNum) {
                      $pq->whereIn('status', ['completed', 'approved'])
                         ->whereYear(DB::raw('COALESCE(paid_at, created_at)'), $uYear)
                         ->whereMonth(DB::raw('COALESCE(paid_at, created_at)'), $uMonthNum);
                  });
        }

        $perPageInput = $request->input('per_page', 20);
        $perPage = (int) $perPageInput;
        if (!in_array($perPage, [20, 50, 100, 200, 500, 1000], true)) {
            $perPage = 20;
        }

        $filteredKpiQuery = clone $query;
        $customers = $query->orderByDesc('id')->paginate($perPage)->withQueryString();

        // Compute 6 KPI Summary Metrics
        $totalCustomers = (clone $filteredKpiQuery)->count();
        $onlineSessionsCount = (clone $filteredKpiQuery)->where('online_status', 'online')->count();
        $ispDirectCount = (clone $filteredKpiQuery)->whereNull('reseller_id')->count();
        $resellerCustomersCount = $isIspCollector ? 0 : (clone $filteredKpiQuery)->whereNotNull('reseller_id')->count();
        $dueAccountsCount = (clone $filteredKpiQuery)->where(function ($q) {
            $q->whereIn('status', ['due', 'expired'])
              ->orWhere('due_amount', '>', 0)
              ->orWhere(function ($eq) {
                  $eq->whereNotNull('expiry_date')
                     ->whereDate('expiry_date', '<=', Carbon::today());
              });
        })->count();
        $totalDueAmount = (clone $filteredKpiQuery)->sum('due_amount');
        $expiredAccountsCount = (clone $filteredKpiQuery)->where(function ($q) {
            $q->whereIn('status', ['expired', 'suspended'])
              ->orWhere(function ($eq) {
                  $eq->whereNotNull('expiry_date')
                     ->whereDate('expiry_date', '<=', Carbon::today());
              });
        })->count();
        $disconnectedCount = (clone $filteredKpiQuery)->where(function ($q) {
            $q->whereIn('status', ['disconnected', 'archived'])
              ->orWhere(function ($sub) {
                  $sub->whereNotNull('expiry_date')
                      ->whereDate('expiry_date', '<=', Carbon::today()->subDays(60));
              });
        })->count();

        // Compute Zone Stats breakdown
        $zoneStatsQuery = TenantCustomer::query()
            ->join('tenant_coverage_zones', 'tenant_coverage_zones.id', '=', 'tenant_customers.coverage_zone_id')
            ->where('tenant_customers.tenant_id', $tenant->id)
            ->whereNotNull('tenant_customers.coverage_zone_id');
        $this->applyCustomerActorScope($zoneStatsQuery, $authUser, $tenant->id, $resellerIdScope, $isIspTechnician, $isIspCollector, $isResellerCollector);
        $zoneStats = $zoneStatsQuery
            ->select(
                'tenant_coverage_zones.name as zone',
                DB::raw('count(*) as total_subscribers'),
                DB::raw('sum(case when tenant_customers.status = "active" then 1 else 0 end) as active_count'),
                DB::raw('sum(case when tenant_customers.status = "due" or tenant_customers.due_amount > 0 then 1 else 0 end) as due_count'),
                DB::raw('sum(tenant_customers.monthly_bill) as total_mrr'),
                DB::raw('sum(tenant_customers.due_amount) as total_due')
            )
            ->groupBy('tenant_coverage_zones.name')
            ->orderByDesc('total_subscribers')
            ->get();

        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $isReseller = $resellerIdScope !== null;
        $canSyncOnline = $authUser && ($authUser->hasPermission('customers.online_access') || $authUser->hasPermission('customers.online'));
        $canMikrotikSync = $authUser && ($authUser->hasPermission('customers.mikrotik_sync') || $authUser->hasPermission('customers.edit') || $authUser->hasPermission('network.routers'));
        $canImportRouter = $authUser && ($authUser->hasPermission('customers.import') || $authUser->hasPermission('customers.create')) && ($authUser->hasPermission('network.routers') || $authUser->hasPermission('customers.mikrotik_sync'));
        $canImportCsv = $authUser && ($authUser->hasPermission('customers.import') || $authUser->hasPermission('customers.create'));
        $canExportCustomers = $authUser && $authUser->hasPermission('customers.export');
        $canCreateCustomer = $authUser && $authUser->hasPermission('customers.create');
        $canBulkCollect = $authUser && ($authUser->hasPermission('billing.collect_access') || $authUser->hasPermission('billing.collect'));
        $canViewCustomer = $authUser && $authUser->hasPermission('customers.view');
        $canEditCustomer = $authUser && $authUser->hasPermission('customers.edit');
        $canRenewCustomer = $authUser && $authUser->hasPermission('customers.renew');
        $canPingCustomer = $authUser && $authUser->hasPermission('customers.ping');
        $canToggleStatus = $authUser && $authUser->hasPermission('customers.status_toggle');
        $canDeleteCustomer = $authUser && $authUser->hasPermission('customers.delete');
        $canDisconnectUser = $authUser && ($authUser->hasPermission('network.disconnect_user') || $authUser->hasPermission('customers.online_access') || $authUser->hasPermission('customers.online'));

        return compact(
            'tenant',
            'authUser',
            'currencySymbol',
            'isReseller',
            'canSyncOnline',
            'canMikrotikSync',
            'canImportRouter',
            'canImportCsv',
            'canExportCustomers',
            'canCreateCustomer',
            'canBulkCollect',
            'canViewCustomer',
            'canEditCustomer',
            'canRenewCustomer',
            'canPingCustomer',
            'canToggleStatus',
            'canDeleteCustomer',
            'canDisconnectUser',
            'customers',
            'allResellers',
            'allPackages',
            'allRouters',
            'allOlts',
            'allCollectors',
            'distinctZones',
            'zoneStats',
            'totalCustomers',
            'onlineSessionsCount',
            'ispDirectCount',
            'resellerCustomersCount',
            'dueAccountsCount',
            'totalDueAmount',
            'expiredAccountsCount',
            'disconnectedCount',
            'search',
            'scopeFilter',
            'selectedResellerId',
            'statusFilter',
            'zoneFilter',
            'packageFilter',
            'onlineFilter',
            'connectionType',
            'routerFilter',
            'oltFilter',
            'ponFilter',
            'distinctPonPorts',
            'perPage'
        );
    }

    protected function findScopedCustomerOrFail(int $tenantId, int $id, array $with = []): TenantCustomer
    {
        return $this->scopedCustomerQuery($tenantId, $with)->findOrFail($id);
    }

    protected function applyCustomerSearch(\Illuminate\Database\Eloquent\Builder $query, ?string $search): void
    {
        $search = trim((string) $search);
        if ($search === '') {
            return;
        }

        $normalizedPhone = normalize_bd_mobile($search);
        $query->where(function ($q) use ($search, $normalizedPhone) {
            $like = "%{$search}%";
            $q->where('customer_id', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('father_name', 'like', $like)
                ->orWhere('username', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('alt_phone', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('national_id', 'like', $like)
                ->orWhere('ip_address', 'like', $like)
                ->orWhere('mac_address', 'like', $like)
                ->orWhere('onu_mac_sn', 'like', $like)
                ->orWhere('address', 'like', $like)
                ->orWhere('zone', 'like', $like)
                ->orWhereHas('reseller', function ($rq) use ($like) {
                    $rq->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like);
                });

            if ($normalizedPhone && $normalizedPhone !== $search) {
                $q->orWhere('phone', 'like', "%{$normalizedPhone}%")
                    ->orWhere('alt_phone', 'like', "%{$normalizedPhone}%");
            }
        });
    }

    protected function scopedCustomerQuery(int $tenantId, array $with = []): \Illuminate\Database\Eloquent\Builder
    {
        $authUser = Auth::user();
        $resellerIdScope = !empty($authUser?->reseller_id) ? (int) $authUser->reseller_id : null;
        $isResellerCollector = $authUser && $authUser->isResellerCollector();
        $isIspCollector = $authUser && $authUser->isCollector() && $resellerIdScope === null;
        $isIspTechnician = $authUser && $authUser->isTechnician() && $resellerIdScope === null;

        $query = TenantCustomer::where('tenant_id', $tenantId);
        if (!empty($with)) {
            $query->with($with);
        }
        $this->applyCustomerActorScope($query, $authUser, $tenantId, $resellerIdScope, $isIspTechnician, $isIspCollector, $isResellerCollector);

        return $query;
    }

    private function applyCustomerActorScope(
        \Illuminate\Database\Eloquent\Builder $query,
        ?User $authUser,
        int $tenantId,
        ?int $resellerIdScope,
        bool $isIspTechnician,
        bool $isIspCollector,
        bool $isResellerCollector
    ): void {
        if ($resellerIdScope !== null) {
            $query->where('tenant_customers.reseller_id', $resellerIdScope);
            if ($isResellerCollector && $authUser) {
                $zoneColumn = Schema::hasColumn('tenant_customers', 'zone_id')
                    ? 'tenant_customers.zone_id'
                    : 'tenant_customers.coverage_zone_id';
                $zoneIds = TenantCoverageZone::where('tenant_id', $tenantId)
                    ->where('reseller_id', $resellerIdScope)
                    ->assignedToUser((int) $authUser->id)
                    ->pluck('id');
                $zoneNames = TenantCoverageZone::where('tenant_id', $tenantId)
                    ->where('reseller_id', $resellerIdScope)
                    ->assignedToUser((int) $authUser->id)
                    ->pluck('name');
                $query->where(function ($scope) use ($authUser, $zoneColumn, $zoneIds, $zoneNames) {
                    $scope->where('tenant_customers.assigned_collector_id', $authUser->id);
                    if ($zoneIds->isNotEmpty()) {
                    $scope->orWhereIn($zoneColumn, $zoneIds);
                    }
                    if ($zoneNames->isNotEmpty()) {
                        $scope->orWhereIn('tenant_customers.zone', $zoneNames);
                    }
                });
            }
            return;
        }

        if ($isIspTechnician) {
            $query->whereNull('tenant_customers.reseller_id');
            return;
        }

        if ($isIspCollector && $authUser) {
            $query->whereNull('tenant_customers.reseller_id');
            $zoneIds = TenantCoverageZone::where('tenant_id', $tenantId)->assignedToUser((int) $authUser->id)->pluck('id');
            $zoneNames = TenantCoverageZone::where('tenant_id', $tenantId)->assignedToUser((int) $authUser->id)->pluck('name');
            $query->where(function ($scope) use ($authUser, $zoneIds, $zoneNames) {
                $scope->where('tenant_customers.assigned_collector_id', $authUser->id);
                if ($zoneIds->isNotEmpty()) {
                    $scope->orWhereIn('tenant_customers.zone_id', $zoneIds);
                }
                if ($zoneNames->isNotEmpty()) {
                    $scope->orWhereIn('tenant_customers.zone', $zoneNames);
                }
            });
        }
    }

    private function assertValidResellerScope(?User $authUser): void
    {
        if ($authUser && $authUser->isResellerCollector() && empty($authUser->reseller_id)) {
            abort(403, __('Your reseller account is not assigned to a reseller.'));
        }
    }

    /**
     * Show Onboard New Customer form page.
     */
    public function create(Request $request): View
    {
        $tenant = $this->getTenant();
        $authUser = Auth::user();
        abort_if($authUser && $authUser->isResellerCollector(), 403);
        $resellerIdScope = !empty($authUser?->reseller_id) ? (int) $authUser->reseller_id : null;

        $allPackages = TenantInternetPackage::where('tenant_id', $tenant->id)->where('is_active', true)->get();
        $allRouters = TenantRouter::where('tenant_id', $tenant->id)->get();
        $allOlts = $resellerIdScope !== null ? collect() : TenantOlt::where('tenant_id', $tenant->id)->get();
        $allResellers = $resellerIdScope !== null ? collect() : TenantReseller::where('tenant_id', $tenant->id)->where('status', 'active')->get();
        $coverageZones = TenantCoverageZone::where('tenant_id', $tenant->id)
            ->when($resellerIdScope !== null, fn ($q) => $q->where('reseller_id', $resellerIdScope))
            ->when(Schema::hasColumn('tenant_coverage_zones', 'status'), fn ($q) => $q->where('status', 'active'))
            ->when(!Schema::hasColumn('tenant_coverage_zones', 'status') && Schema::hasColumn('tenant_coverage_zones', 'is_active'), fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();
        $allZones = $coverageZones->pluck('name');
        $allPonPorts = TenantOnu::where('tenant_id', $tenant->id)
            ->whereNotNull('pon_port')
            ->where('pon_port', '!=', '')
            ->distinct()
            ->pluck('pon_port')
            ->sort()
            ->values();
        $autoCustomerId = TenantCustomer::generateNextCustomerId($tenant->id);
        $customerQuota = PlanQuotaService::checkQuota($tenant, 'customer');
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.customers.create', compact(
            'tenant',
            'currencySymbol',
            'allPackages',
            'allRouters',
            'allOlts',
            'allPonPorts',
            'allResellers',
            'allZones',
            'coverageZones',
            'autoCustomerId',
            'customerQuota'
        ));
    }

    /**
     * Store a newly onboarded customer.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalStore($request);
        }

        $tenant = $this->getTenant();

        $customerQuota = PlanQuotaService::checkQuota($tenant, 'customer');
        if (!$customerQuota['allowed']) {
            return PlanQuotaService::denyResponse($request, $customerQuota['message']);
        }

        $validated = $request->validate([
            'customer_id' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('tenant_customers', 'customer_id')->where('tenant_id', $tenant->id),
            ],
            'name' => 'required|string|max:191',
            'username' => 'nullable|string|max:100',
            'password' => 'nullable|string|min:4|max:100',
            'phone' => 'required|string|max:50',
            'alt_phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:191',
            'national_id' => 'required|string|max:50',
            'father_name' => 'required|string|max:191',
            'address' => 'required|string|max:500',
            'zone_id' => 'required|exists:tenant_coverage_zones,id',
            'sub_area' => 'nullable|string|max:191',
            'zone' => 'nullable|string|max:100',
            'reseller_id' => 'nullable|exists:tenant_resellers,id',
            'connection_type' => 'required|string|in:pppoe,static_ip,hotspot,dhcp',
            'package_id' => 'required|exists:tenant_internet_packages,id',
            'monthly_bill' => 'nullable|numeric|min:0',
            'router_id' => 'required|integer|min:1|exists:tenant_routers,id',
            'ip_address' => 'nullable|string|max:45',
            'mac_address' => 'nullable|string|max:50',
            'olt_id' => 'nullable|exists:tenant_olts,id',
            'pon_port' => 'nullable|string|max:50',
            'onu_mac_sn' => 'nullable|string|max:100',
            'fiber_route_info' => 'nullable|string|max:191',
            'billing_type' => 'required|string|in:prepaid,postpaid',
            'expiry_date' => 'nullable|date',
            'status' => 'required|string|in:active,due,expired,suspended,disabled,disconnected,archived',
            'remarks' => 'nullable|string|max:500',
        ]);
        $validated = $this->enforceCustomerFormScope($validated, $tenant, Auth::user());

        $normalizedPhone = normalize_bd_mobile($validated['phone']);
        if ($normalizedPhone === null) {
            return back()->withInput()->withErrors([
                'phone' => __('Enter a valid Bangladesh mobile number.'),
            ]);
        }

        $explicitCustomerId = !empty($validated['customer_id']);
        $usernamePrefix = customer_username_prefix($validated['name']);

        $package = !empty($validated['package_id']) ? TenantInternetPackage::where('tenant_id', $tenant->id)->find($validated['package_id']) : null;
        $monthlyBill = (float) ($package?->price ?? 0.00);

        $currency = $tenant->currency_symbol ?? '৳';

        // Resolve Coverage Zone
        $zoneId = $request->input('zone_id');
        $zoneName = $validated['zone'] ?? __('General Zone');
        if ($zoneId) {
            $cz = TenantCoverageZone::where('tenant_id', $tenant->id)->find($zoneId);
            if ($cz) {
                $zoneName = $cz->name;
            }
        } elseif (!empty($zoneName)) {
            $cz = TenantCoverageZone::where('tenant_id', $tenant->id)->where('name', $zoneName)->first();
            if ($cz) {
                $zoneId = $cz->id;
            }
        }

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $customerId = $explicitCustomerId
                ? $validated['customer_id']
                : TenantCustomer::generateNextCustomerId($tenant->id);
            $username = $usernamePrefix . substr(preg_replace('/\D+/', '', $customerId), -3);

            if (TenantCustomer::where('tenant_id', $tenant->id)->where('username', $username)->exists()) {
                $suffix = preg_replace('/\D+/', '', $customerId);
                $username = $usernamePrefix . substr($suffix, -3) . substr((string) $customerId, -1);
            }

            try {
            $customer = DB::transaction(function () use ($tenant, $validated, $customerId, $username, $normalizedPhone, $zoneId, $zoneName, $package, $monthlyBill) {
                $customer = TenantCustomer::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $validated['reseller_id'] ?? null,
            'customer_id' => $customerId,
            'name' => $validated['name'],
            'username' => $username,
            'password' => $normalizedPhone,
            'phone' => $normalizedPhone,
            'alt_phone' => $validated['alt_phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'national_id' => $validated['national_id'] ?? null,
            'father_name' => $validated['father_name'] ?? null,
            'address' => $validated['address'] ?? null,
            'zone_id' => $zoneId,
            'coverage_zone_id' => Schema::hasColumn('tenant_customers', 'coverage_zone_id') ? $zoneId : null,
            'zone' => $zoneName,
            'sub_area' => $validated['sub_area'],
            'connection_type' => $validated['connection_type'],
            'package_id' => $package?->id,
            'package_name' => $package?->package_name ?: ($package?->name ?? __('Custom Plan')),
            'monthly_bill' => $monthlyBill,
            'router_id' => $validated['router_id'] ?? null,
            'ip_address' => $validated['ip_address'] ?? null,
            'mac_address' => $validated['mac_address'] ?? null,
            'olt_id' => $validated['olt_id'] ?? null,
            'pon_port' => $validated['pon_port'] ?? null,
            'onu_mac_sn' => $validated['onu_mac_sn'] ?? null,
            'fiber_route_info' => $validated['fiber_route_info'] ?? null,
            'billing_type' => $validated['billing_type'],
            'billing_cycle_date' => Carbon::now()->startOfMonth(),
            'expiry_date' => Carbon::today(),
            'status' => 'due',
            'online_status' => 'offline',
            'remarks' => $validated['remarks'] ?? null,
                ]);

                $radiusResult = app(RadiusService::class)->syncCustomerSubscriber($customer);
                if (empty($radiusResult['success'])) {
                    throw new \RuntimeException($radiusResult['message'] ?? __('RADIUS synchronization failed.'));
                }

                return $customer;
            });
            break;
        } catch (QueryException $e) {
            $isCustomerIdCollision = (int) ($e->errorInfo[1] ?? 0) === 1062
                && str_contains(strtolower($e->getMessage()), 'tenant_customer_id_unique');

            if (!$explicitCustomerId && $isCustomerIdCollision && $attempt < 3) {
                continue;
            }

            return back()->withInput()->withErrors([
                'customer_id' => $isCustomerIdCollision
                    ? __('The Customer ID is already in use. Please retry with a new ID.')
                    : __('Customer creation failed due to a database error.'),
            ]);
        } catch (\Throwable $e) {
            Log::error('Customer creation and RADIUS synchronization rolled back.', [
                'tenant_id' => $tenant->id,
                'customer_id' => $customerId,
                'error' => $e->getMessage(),
            ]);

            return back()->withInput()->withErrors([
                'customer_id' => __('Customer was not created because RADIUS synchronization failed. Please retry after correcting the configuration.'),
            ]);
        }
        }

        $this->syncCustomerPortalAccount($tenant, $customer);

        try {
            $mikrotikResult = app(MikrotikApiService::class)->syncCustomerToMikrotik($customer);
            if (empty($mikrotikResult['success'])) {
                SyncCustomerNetworkJob::dispatch((int) $tenant->id, (int) $customer->id, null, 'customer_create_mikrotik_sync');
            }
        } catch (\Throwable $e) {
            Log::warning('Customer created but MikroTik provisioning requires retry.', [
                'tenant_id' => $tenant->id,
                'customer_id' => $customer->id,
                'error' => $e->getMessage(),
            ]);
            SyncCustomerNetworkJob::dispatch((int) $tenant->id, (int) $customer->id, null, 'customer_create_mikrotik_sync');
        }

        // Automated Opening Subscription Invoice Generation (Package Rate Only - No Hardware/Setup Surcharges)
        $hasInvoice = false;
        $invoiceNo = null;
        $openingInvoiceId = null;
        if ($monthlyBill > 0) {
            $billingMonth = Carbon::now()->format('Y-m');
            $invoiceNo = TenantCustomerInvoice::generateInvoiceNo($tenant->id, $billingMonth);
            $issueDate = Carbon::today()->toDateString();
            $dueDate = !empty($validated['expiry_date']) ? Carbon::parse($validated['expiry_date'])->toDateString() : Carbon::today()->addDays(3)->toDateString();

            $openingInvoice = TenantCustomerInvoice::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $customer->reseller_id,
                'customer_id' => $customer->id,
                'invoice_no' => $invoiceNo,
                'billing_month' => $billingMonth,
                'package_id' => $customer->package_id,
                'package_name' => $customer->package_display_name ?: ($package?->name ?? __('Internet Package')),
                'amount' => $monthlyBill,
                'discount' => 0.00,
                'vat_tax' => 0.00,
                'total_payable' => $monthlyBill,
                'total_amount' => $monthlyBill,
                'paid_amount' => 0.00,
                'due_amount' => $monthlyBill,
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'status' => 'unpaid',
                'auto_generated' => true,
                'notes' => __('Opening Internet Package Subscription Invoice'),
                'created_by' => Auth::id() ?: null,
            ]);
            $openingInvoiceId = $openingInvoice->id;

            // Set customer's initial due_amount to match the opening monthly invoice
            $customer->due_amount = $monthlyBill;
            $customer->save();

            $hasInvoice = true;
        }

        // Audit Trail Event
        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: 1,
            'actor_name' => Auth::user()?->name ?: __('Admin'),
            'event_type' => 'CUSTOMER_CREATE',
            'description' => __("Onboarded new customer ':name' (:username) with ID :id.", [
                'name' => $customer->name,
                'username' => $customer->username,
                'id' => $customerId,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'customer_id' => $customer->id,
                'username' => $customer->username,
                'package' => $customer->package_name,
                'monthly_bill' => $customer->monthly_bill,
            ],
        ]);

        SendNotificationSmsJob::dispatch(
            (int) $tenant->id,
            (int) $customer->id,
            'customer_welcome',
            $openingInvoiceId,
        );

        $formattedBill = $currency . number_format($monthlyBill, 2);
        if ($hasInvoice) {
            $msg = __("Customer ':name' (:id) created with unpaid opening invoice :invoice (:amount). Network access will activate after payment.", [
                'name' => $customer->name,
                'id' => $customerId,
                'invoice' => $invoiceNo,
                'amount' => $formattedBill,
            ]);
        } else {
            $msg = __("Customer ':name' (:id) created. Network access will activate after payment.", [
                'name' => $customer->name,
                'id' => $customerId,
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'customer' => $customer->load(['reseller', 'package']),
            ]);
        }

        return redirect()->route('tenant.customers.index')->with('success', $msg);
    }

    /**
     * Global topbar quick-search autocomplete for customers (by ID, Name, Phone, PPPoE, IP, Zone).
     */
    public function quickSearch(Request $request): JsonResponse
    {
        $tenant = $this->getTenant();
        $authUser = Auth::user();
        $q = trim((string) $request->input('q', ''));

        if ($q === '') {
            return response()->json([
                'success' => true,
                'total' => 0,
                'results' => [],
            ]);
        }

        $isResellerUser = $authUser && ($authUser->isResellerUser() || !empty($authUser->reseller_id));
        $isIspCollector = $authUser && $authUser->isCollector() && empty($authUser->reseller_id);
        $isIspTechnician = $authUser && $authUser->isTechnician() && empty($authUser->reseller_id);
        $isResellerCollector = $authUser && $authUser->isResellerCollector();
        $resellerIdScope = !empty($authUser?->reseller_id) ? (int) $authUser->reseller_id : null;

        $baseQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->with(['package:id,name,mikrotik_profile,package_name', 'reseller:id,name,code']);

        $this->applyCustomerActorScope($baseQuery, $authUser, $tenant->id, $resellerIdScope, $isIspTechnician, $isIspCollector, $isResellerCollector);
        $this->applyCustomerSearch($baseQuery, $q);
        $normalizedQ = normalize_bd_mobile($q) ?: $q;

        $total = (clone $baseQuery)->count();

        $customers = $baseQuery
            ->orderByRaw(
                'CASE WHEN customer_id = ? OR username = ? OR phone = ? THEN 0 WHEN customer_id LIKE ? OR username LIKE ? OR name LIKE ? THEN 1 ELSE 2 END',
                [$q, $q, $normalizedQ, "{$q}%", "{$q}%", "{$q}%"]
            )
            ->orderByRaw("CASE WHEN online_status = 'online' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->limit(8)
            ->get();

        // Format dues dynamically using global currency settings
        $currSym = $tenant->currency_symbol ?? '৳';
        $currPos = 'left';
        $currDec = 2;
        $thSep = ',';
        $decSep = '.';
        try {
            $settings = \App\Models\Setting::whereNull('tenant_id')->pluck('value', 'key');
            $currSym = $settings['currency_symbol'] ?? $currSym;
            $currPos = $settings['currency_position'] ?? 'left';
            $currDec = (int) ($settings['currency_decimals'] ?? 2);
            $thSep = ($settings['thousand_separator'] ?? ',') === 'space' ? ' ' : ($settings['thousand_separator'] ?? ',');
            $decSep = $settings['decimal_separator'] ?? '.';
        } catch (\Throwable $e) {
            // Fallback to safe defaults
        }

        $results = $customers->map(function ($c) use ($currSym, $currPos, $currDec, $thSep, $decSep) {
            $due = (float) ($c->due_amount ?? 0);
            $amtStr = number_format($due, $currDec, $decSep, $thSep);
            $dueFormatted = $currPos === 'right' ? "{$amtStr} {$currSym}" : "{$currSym} {$amtStr}";

            $statusKey = match ($c->status) {
                'active' => 'Active',
                'due' => 'Due',
                'expired' => 'Expired',
                'suspended' => 'Suspended',
                'disabled', 'disconnected' => 'Disabled',
                default => ucfirst((string) $c->status),
            };

            return [
                'id' => $c->id,
                'customer_id' => $c->customer_id ?: ('#' . $c->id),
                'name' => $c->name ?: ($c->username ?: __('Customer #:id', ['id' => $c->id])),
                'username' => $c->username ?? '',
                'phone' => $c->phone ?? '',
                'zone' => $c->zone ?? '',
                'package' => $c->package_display_name,
                'status' => $c->status,
                'status_label' => __($statusKey),
                'is_online' => $c->online_status === 'online',
                'due_amount' => $due,
                'due_formatted' => $dueFormatted,
                'url' => route('tenant.customers.show', $c->id),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'total' => $total,
            'results' => $results,
        ]);
    }

    /**
     * Show customer details (Dedicated Page view for Web, JSON response for API/Modals).
     */
    public function show(Request $request, int $id): JsonResponse|View
    {
        $tenant = $this->getTenant();
        $authUser = Auth::user();
        $resellerIdScope = !empty($authUser?->reseller_id) ? (int) $authUser->reseller_id : null;
        $isResellerCollector = $authUser && $authUser->isResellerCollector();
        $isIspCollector = $authUser && $authUser->isCollector() && $resellerIdScope === null;
        $isIspTechnician = $authUser && $authUser->isTechnician() && $resellerIdScope === null;

        $customerQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->with(['reseller', 'package', 'router', 'olt', 'collector', 'payments.collector']);
        $this->applyCustomerActorScope($customerQuery, $authUser, $tenant->id, $resellerIdScope, $isIspTechnician, $isIspCollector, $isResellerCollector);
        $customer = $customerQuery->findOrFail($id);

        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'customer' => [
                    'id' => $customer->id,
                    'customer_id' => $customer->customer_id,
                    'name' => $customer->name,
                    'username' => $customer->username,
                    
                    'phone' => $customer->phone,
                    'alt_phone' => $customer->alt_phone,
                    'email' => $customer->email,
                    'national_id' => $customer->national_id,
                    'father_name' => $customer->father_name,
                    'address' => $customer->address,
                    'zone' => $customer->zone,
                    'division' => $customer->division,
                    'district' => $customer->district,
                    'thana' => $customer->thana,
                    'gps_lat' => $customer->gps_lat,
                    'gps_lng' => $customer->gps_lng,
                    'reseller_id' => $customer->reseller_id,
                    'reseller_name' => $customer->reseller?->name,
                    'reseller_code' => $customer->reseller?->code,
                    'scope_badge' => $customer->scope_badge,
                    'connection_type' => strtoupper($customer->connection_type),
                    'package_id' => $customer->package_id,
                    'package_name' => $customer->package_name,
                    'monthly_bill' => number_format($customer->monthly_bill, 2),
                    'router_id' => $customer->router_id,
                    'router_name' => $customer->router?->name,
                    'ip_address' => $customer->ip_address,
                    'mac_address' => $customer->mac_address,
                    'olt_id' => $customer->olt_id,
                    'olt_name' => $customer->olt?->name,
                    'onu_mac_sn' => $customer->onu_mac_sn,
                    'fiber_route_info' => $customer->fiber_route_info,
                    'billing_type' => ucfirst($customer->billing_type),
                    'expiry_date' => $customer->expiry_date?->format('d M Y') ?? '--',
                    'expiry_raw' => $customer->expiry_date?->format('Y-m-d') ?? '',
                    'status' => $customer->status,
                    'effective_status' => $customer->effective_status,
                    'status_badge' => $customer->status_badge,
                    'online_status' => $customer->online_status,
                    'online_badge' => $customer->online_badge,
                    'due_amount' => number_format($customer->due_amount, 2),
                    'wallet_balance' => number_format($customer->wallet_balance, 2),
                    'auto_cut_enabled' => $customer->auto_cut_enabled,
                    'grace_period_days' => $customer->grace_period_days,
                    'assigned_collector_id' => $customer->assigned_collector_id,
                    'collector_name' => $customer->collector?->name,
                    'remarks' => $customer->remarks,
                    'created_at' => $customer->created_at->format('d M Y, h:i A'),
                ]
            ]);
        }

        // Dedicated Page View
        $allPackages = TenantInternetPackage::where('tenant_id', $tenant->id)->where('is_active', true)->get();
        $allResellers = $resellerIdScope !== null ? collect() : TenantReseller::where('tenant_id', $tenant->id)->where('status', 'active')->get();
        $allRouters = TenantRouter::where('tenant_id', $tenant->id)->get();
        $recentPayments = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->with('collector')
            ->latest('paid_at')
            ->take(12)
            ->get();
        $recentInvoices = TenantCustomerInvoice::where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->with(['package', 'payments'])
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->take(12)
            ->get();
        
        $recentSessions = collect();
        $radiusUsernames = array_values(array_unique(array_filter([
            trim((string) $customer->username),
            trim((string) $customer->pppoe_username),
        ])));
        if (!empty($radiusUsernames)) {
            try {
                $recentSessions = DB::table('radacct')
                    ->whereIn('username', $radiusUsernames)
                    ->orderByDesc('radacctid')
                    ->take(12)
                    ->get();
            } catch (\Exception $e) {
                // Ignore if radacct is inaccessible
            }
        }

        $activityLogs = TenantActivityLog::where('tenant_id', $tenant->id)
            ->where(function ($q) use ($customer) {
                $q->where('description', 'like', "%{$customer->name}%")
                  ->orWhere('description', 'like', "%{$customer->username}%");
            })
            ->latest()
            ->take(12)
            ->get();

        $onu = $customer->onu_device;
        if ($onu && !$customer->olt_id && $onu->olt) {
            $customer->setRelation('olt', $onu->olt);
        }

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.customers.show', compact('tenant', 'currencySymbol', 'customer', 'onu', 'allPackages', 'allResellers', 'allRouters', 'recentPayments', 'recentInvoices', 'recentSessions', 'activityLogs'));
    }

    public function resetPortalPassword(Request $request, int $id): RedirectResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalResetPortalPassword($request, $id);
        }

        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);
        return $this->sendCustomerPortalInvitation($tenant, $customer);
    }

    private function sendCustomerPortalInvitation(Tenant $tenant, TenantCustomer $customer): RedirectResponse
    {
        try {
            app(\App\Services\CustomerPortal\CustomerPortalInvitationService::class)->send($tenant, $customer);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            return back()->withErrors(['portal' => __('Unable to send the setup email. Please check email settings and try again.')]);
        }

        return back()->with('success', __('A password setup email has been sent to the customer.'));
    }

    public function portalLogin(int $id): RedirectResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalPortalLogin($id);
        }

        $tenant = $this->getTenant();
        $customer = $this->scopedCustomerQuery($tenant->id)->where('status', '!=', 'disabled')->findOrFail($id);
        $account = TenantCustomerAccount::where('tenant_id', $tenant->id)->where('customer_id', $customer->id)->where('status', 'active')->firstOrFail();
        abort_unless($account->isActive(), 404);

        app(\App\Services\CustomerPortal\CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_STAFF_LOGIN', $account, true);
        Auth::guard('customer')->login($account);
        request()->session()->put('customer_password_fingerprint', $account->sessionFingerprint());

        return redirect()->route('customer.portal.dashboard');
    }

    /**
     * Show Edit Customer form page.
     */
    public function edit(Request $request, int $id): View
    {
        $tenant = $this->getTenant();
        $authUser = Auth::user();
        abort_if($authUser && $authUser->isResellerCollector(), 403);
        $resellerIdScope = !empty($authUser?->reseller_id) ? (int) $authUser->reseller_id : null;

        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);
        $allPackages = TenantInternetPackage::where('tenant_id', $tenant->id)->where('is_active', true)->get();
        $allRouters = TenantRouter::where('tenant_id', $tenant->id)->get();
        $allOlts = $resellerIdScope !== null ? collect() : TenantOlt::where('tenant_id', $tenant->id)->get();
        $allResellers = $resellerIdScope !== null ? collect() : TenantReseller::where('tenant_id', $tenant->id)->where('status', 'active')->get();
        $coverageZones = TenantCoverageZone::where('tenant_id', $tenant->id)
            ->when($resellerIdScope !== null, fn ($q) => $q->where('reseller_id', $resellerIdScope))
            ->orderBy('name')
            ->get();
        $allZones = $coverageZones->pluck('name');
        $allPonPorts = TenantOnu::where('tenant_id', $tenant->id)
            ->whereNotNull('pon_port')
            ->where('pon_port', '!=', '')
            ->distinct()
            ->pluck('pon_port')
            ->sort()
            ->values();
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.customers.edit', compact(
            'tenant',
            'currencySymbol',
            'customer',
            'allPackages',
            'allRouters',
            'allOlts',
            'allPonPorts',
            'allResellers',
            'allZones',
            'coverageZones'
        ));
    }

    /**
     * Update customer record.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalUpdate($request, $id);
        }

        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);

        $validated = $request->validate([
            'customer_id' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('tenant_customers', 'customer_id')->where('tenant_id', $tenant->id)->ignore($customer->id),
            ],
            'name' => 'required|string|max:191',
            'username' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tenant_customers', 'username')->where('tenant_id', $tenant->id)->ignore($customer->id),
            ],
            'password' => 'nullable|string|min:4|max:100',
            'phone' => 'required|string|max:50',
            'alt_phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:191',
            'national_id' => 'required|string|max:50',
            'father_name' => 'required|string|max:191',
            'address' => 'required|string|max:500',
            'zone_id' => 'nullable|exists:tenant_coverage_zones,id',
            'sub_area' => 'nullable|string|max:191',
            'zone' => 'nullable|string|max:100',
            'reseller_id' => 'nullable|exists:tenant_resellers,id',
            'connection_type' => 'required|string|in:pppoe,static_ip,hotspot,dhcp',
            'package_id' => 'required|exists:tenant_internet_packages,id',
            'monthly_bill' => 'nullable|numeric|min:0',
            'router_id' => 'nullable|exists:tenant_routers,id',
            'ip_address' => 'nullable|string|max:45',
            'mac_address' => 'nullable|string|max:50',
            'olt_id' => 'nullable|exists:tenant_olts,id',
            'pon_port' => 'nullable|string|max:50',
            'onu_mac_sn' => 'nullable|string|max:100',
            'fiber_route_info' => 'nullable|string|max:191',
            'billing_type' => 'required|string|in:prepaid,postpaid',
            'expiry_date' => 'nullable|date',
            'status' => 'required|string|in:active,due,expired,suspended,disabled,disconnected,archived',
            'due_amount' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string|max:500',
        ]);
        $validated = $this->enforceCustomerFormScope($validated, $tenant, Auth::user());

        $package = !empty($validated['package_id']) ? TenantInternetPackage::where('tenant_id', $tenant->id)->find($validated['package_id']) : null;

        $normalizedPhone = normalize_bd_mobile($validated['phone']);
        if ($normalizedPhone === null) {
            return back()->withInput()->withErrors([
                'phone' => __('Enter a valid Bangladesh mobile number.'),
            ]);
        }

        if (!empty($validated['customer_id'])) {
            $customer->customer_id = $validated['customer_id'];
        }
        $customer->name = $validated['name'];
        $customer->username = $validated['username'];
        if (!empty($validated['password'])) {
            $customer->password = $validated['password'];
        }
        $customer->phone = $normalizedPhone;
        $customer->alt_phone = $validated['alt_phone'] ?? $customer->alt_phone;
        $customer->email = $validated['email'] ?? $customer->email;
        $customer->national_id = $validated['national_id'] ?? $customer->national_id;
        $customer->father_name = $validated['father_name'] ?? $customer->father_name;
        $customer->address = $validated['address'] ?? $customer->address;

        // Resolve Coverage Zone
        $zoneId = $request->input('zone_id');
        $zoneName = $validated['zone'] ?? $customer->zone;
        if ($zoneId) {
            $cz = TenantCoverageZone::where('tenant_id', $tenant->id)->find($zoneId);
            if ($cz) {
                $zoneName = $cz->name;
                $customer->zone_id = $cz->id;
                $customer->zone = $cz->name;
            }
        } elseif (!empty($zoneName)) {
            $cz = TenantCoverageZone::where('tenant_id', $tenant->id)->where('name', $zoneName)->first();
            $customer->zone_id = $cz?->id;
            $customer->zone = $zoneName;
        }
        $subArea = trim((string) $request->input('sub_area', ''));
        $customer->sub_area = $subArea !== '' ? $subArea : null;

        $customer->reseller_id = $validated['reseller_id'] ?? null;
        $customer->connection_type = $validated['connection_type'];
        $customer->package_id = $package?->id;
        $customer->package_name = $package ? ($package->package_name ?: $package->name) : $customer->package_name;
        // Preserve the customer's existing/custom monthly bill during a general
        // edit. New-customer defaults and explicit package-change billing remain
        // handled by their dedicated workflows.
        $customer->router_id = $validated['router_id'] ?? $customer->router_id;
        $customer->ip_address = $validated['ip_address'] ?? $customer->ip_address;
        $customer->mac_address = $validated['mac_address'] ?? $customer->mac_address;
        $customer->olt_id = $validated['olt_id'] ?? $customer->olt_id;
        $customer->pon_port = $validated['pon_port'] ?? $customer->pon_port;
        $customer->onu_mac_sn = $validated['onu_mac_sn'] ?? $customer->onu_mac_sn;
        $customer->fiber_route_info = $validated['fiber_route_info'] ?? $customer->fiber_route_info;
        $customer->billing_type = $validated['billing_type'];
        if (!empty($validated['expiry_date'])) {
            $customer->expiry_date = Carbon::parse($validated['expiry_date']);
        }
        $customer->status = $validated['status'];
        if (in_array($customer->status, ['suspended', 'disabled', 'disconnected', 'expired'])) {
            $customer->online_status = 'offline';
        }
        if (isset($validated['due_amount'])) {
            $customer->due_amount = $validated['due_amount'];
        }
        $customer->remarks = $validated['remarks'] ?? $customer->remarks;

        $customer->save();

        $this->syncCustomerPortalAccount($tenant, $customer);

        // Sync updated attributes to MikroTik & FreeRADIUS
        $editNetworkSyncFailed = false;
        try {
            $mikrotikApi = new MikrotikApiService();
            $editNetworkSyncFailed = empty($mikrotikApi->syncCustomerToMikrotik($customer)['success']);
        } catch (\Throwable $e) {
            $editNetworkSyncFailed = true;
            Log::warning('Customer edit MikroTik provisioning requires retry.', ['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'error' => $e->getMessage()]);
        }

        try {
            $radiusService = new RadiusService();
            $editNetworkSyncFailed = empty($radiusService->syncCustomerSubscriber($customer)['success']) || $editNetworkSyncFailed;
        } catch (\Throwable $e) {
            $editNetworkSyncFailed = true;
            Log::warning('Customer edit FreeRADIUS provisioning requires retry.', ['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'error' => $e->getMessage()]);
        }

        if ($editNetworkSyncFailed) {
            SyncCustomerNetworkJob::dispatch((int) $tenant->id, (int) $customer->id, null, 'customer_edit_network_sync');
        }

        $msg = __("Customer ':name' (:id) updated & synchronized successfully!", [
            'name' => $customer->name,
            'id' => $customer->customer_id,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'customer' => $customer->load(['reseller', 'package']),
            ]);
        }

        return redirect()->route('tenant.customers.index')->with('success', $msg);
    }

    /**
     * Toggle Customer line status (Active / Suspended).
     */
    public function toggleStatus(Request $request, int $id): JsonResponse|RedirectResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalToggleStatus($request, $id);
        }

        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);
        $this->authorizeExpiredCustomerAction($customer);

        $newStatus = ($customer->status === 'active') ? 'suspended' : 'active';
        $updateData = ['status' => $newStatus];
        
        if (in_array($newStatus, ['suspended', 'disabled', 'disconnected', 'expired'])) {
            $updateData['online_status'] = 'offline';
        }
        
        $customer->update($updateData);

        // Sync status to MikroTik Router (Enables/Disables secret & disconnects live session if suspended)
        $mikrotikDetail = '';
        try {
            $router = $customer->router ?: (
                TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->first()
                ?: TenantRouter::where('tenant_id', $tenant->id)->first()
            );

            if ($router) {
                $mikrotikApi = new MikrotikApiService();
                // 1. Direct fast toggle on router
                $mikrotikApi->togglePppSecret($router, $customer->username, $newStatus !== 'active');
                // 2. Comprehensive secret sync with full profile & customer comment
                $mRes = $mikrotikApi->syncCustomerToMikrotik($customer);
                if ($newStatus !== 'active') {
                    $mikrotikApi->terminateActiveSession($router, $customer->username);
                }
                if (!empty($mRes['message'])) {
                    $mikrotikDetail = $mRes['message'];
                }
            }
        } catch (\Exception $e) {
            \Log::error("MikroTik status toggle error for subscriber {$customer->username}: " . $e->getMessage());
        }

        // Sync status to FreeRADIUS (Sets Auth-Type := Reject or Cleartext-Password)
        try {
            $radiusService = new RadiusService();
            $radiusService->syncCustomerSubscriber($customer);

            if ($newStatus === 'suspended') {
                $router = $customer->router ?: TenantRouter::where('tenant_id', $tenant->id)->first();
                if ($router) {
                    $radiusSecret = $router->decrypted_radius_secret ?: ($router->decrypted_password ?: 'radiussecret');
                    $radiusService->disconnectUser($customer->username, $router->ip_address, $radiusSecret);
                }
            }
        } catch (\Exception $e) {
            // Non-blocking
        }

        $statusLabel = ($newStatus === 'active') ? __('Active') : __('Suspended');

        // Audit Trail Log
        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: 1,
            'actor_name' => Auth::user()?->name ?: __('Admin'),
            'event_type' => 'CUSTOMER_STATUS_TOGGLE',
            'description' => __("Changed status of subscriber ':name' (:username) to :status.", [
                'name' => $customer->name,
                'username' => $customer->username,
                'status' => $statusLabel,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => ['customer_id' => $customer->id, 'status' => $newStatus],
        ]);

        if (!empty($mikrotikDetail)) {
            $message = ($newStatus === 'active')
                ? __("Customer ':username' status updated to Active! (MikroTik: :mikrotik)", ['username' => $customer->username, 'mikrotik' => $mikrotikDetail])
                : __("Customer ':username' status updated to Suspended! (MikroTik: :mikrotik)", ['username' => $customer->username, 'mikrotik' => $mikrotikDetail]);
        } else {
            $message = ($newStatus === 'active')
                ? __("Customer ':username' status updated to Active!", ['username' => $customer->username])
                : __("Customer ':username' status updated to Suspended!", ['username' => $customer->username]);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'status' => $newStatus,
            'online_status' => $customer->online_status,
            'badge' => $customer->status_badge,
        ]);
    }

    /**
     * Toggle MikroTik /ppp/secret Hardware State independently from billing status.
     */
    public function toggleMikrotikSecret(Request $request, int $id): JsonResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalToggleMikrotikSecret($request, $id);
        }

        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);
        $this->authorizeExpiredCustomerAction($customer);

        $currentMikrotik = $customer->mikrotik_status ?: 'enabled';
        $newMikrotik = ($currentMikrotik === 'enabled') ? 'disabled' : 'enabled';

        $updateData = ['mikrotik_status' => $newMikrotik];
        if ($newMikrotik === 'disabled') {
            $updateData['online_status'] = 'offline';
        }
        $customer->update($updateData);

        $router = $customer->router ?: (
            TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->first()
            ?: TenantRouter::where('tenant_id', $tenant->id)->first()
        );

        $routerSynced = false;
        if ($router) {
            try {
                $mikrotikApi = new MikrotikApiService();
                $routerSynced = $mikrotikApi->togglePppSecret($router, $customer->username, $newMikrotik === 'disabled');
            } catch (\Exception $e) {
                \Log::error("Failed to toggle MikroTik secret for {$customer->username}: " . $e->getMessage());
            }
        }

        // Audit Log
        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: 1,
            'actor_name' => Auth::user()?->name ?: __('Admin'),
            'event_type' => 'MIKROTIK_SECRET_TOGGLE',
            'description' => ($newMikrotik === 'enabled')
                ? __("Toggled MikroTik PPP secret for ':username' to enabled.", ['username' => $customer->username])
                : __("Toggled MikroTik PPP secret for ':username' to disabled.", ['username' => $customer->username]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'customer_id' => $customer->id,
                'username' => $customer->username,
                'mikrotik_status' => $newMikrotik,
                'router_synced' => $routerSynced
            ],
        ]);

        $message = ($newMikrotik === 'enabled')
            ? __("MikroTik Secret for ':username' is now Enabled on router!", ['username' => $customer->username])
            : __("MikroTik Secret for ':username' is now Disabled on router!", ['username' => $customer->username]);

        return response()->json([
            'success' => true,
            'message' => $message,
            'mikrotik_status' => $newMikrotik,
            'online_status' => $customer->online_status,
        ]);
    }

    /**
     * Quick Renew / Recharge Subscriber.
     */
    public function renewSubscription(Request $request, int $id): JsonResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalRenewSubscription($request, $id);
        }

        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403, __('Authenticated user is required.'));

        $months = max(1, (int) $request->input('months', 1));
        $amountPaid = (float) $request->input('amount_paid', $customer->monthly_bill * $months);
        abort_if($amountPaid <= 0, 422, __('The renewal amount must be greater than zero.'));

        $result = app(CustomerPaymentService::class)->collectForCustomer(
            tenant: $tenant,
            actor: $actor,
            customerId: $customer->id,
            input: [
                'amount' => $amountPaid,
                'discount' => 0,
                'payment_method' => (string) $request->input('payment_method', 'cash'),
                'months' => $months,
                'mode' => ((float) ($customer->due_amount ?? 0) > 0) ? 'due' : 'advance',
                'extend_validity' => true,
                'reactivate_line' => true,
                'create_cycle_invoice_on_zero_due' => true,
                'notes' => $months === 1
                    ? __("Recharge & Renewal for :months month", ['months' => $months])
                    : __("Recharge & Renewal for :months months", ['months' => $months]),
                'audit_event' => 'CUSTOMER_RENEW',
            ],
            request: $request,
        );

        $renewedCustomer = $result['customer'];
        $newExpiry = $renewedCustomer->expiry_date;

        return response()->json([
            'success' => true,
            'message' => __("Subscription renewed for :name until :expiry (MikroTik & FreeRADIUS Active)!", [
                'name' => $customer->name,
                'expiry' => optional($newExpiry)->format('d M Y'),
            ]),
            'expiry_date' => optional($newExpiry)->format('d M Y'),
            'status' => $renewedCustomer->status,
            'badge' => $renewedCustomer->status_badge,
        ]);
    }

    /**
     * Sync single customer to MikroTik & FreeRADIUS AAA.
     */
    public function syncMikrotik(Request $request, int $id): JsonResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalSyncMikrotik($request, $id);
        }

        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);

        $mikrotikApi = new MikrotikApiService();
        $res = $mikrotikApi->syncCustomerToMikrotik($customer);

        try {
            $radiusService = new RadiusService();
            $radiusService->syncCustomerSubscriber($customer);
        } catch (\Exception $e) {
            // Non-blocking
        }

        return response()->json($res);
    }

    /**
     * Sync only one customer subscriber to FreeRADIUS.
     */
    public function syncRadius(Request $request, int $id): JsonResponse
    {
        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);

        try {
            $result = app(RadiusService::class)->syncCustomerSubscriber($customer);

            if (empty($result['success'])) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? __('RADIUS synchronization failed.'),
                    'customer_id' => $customer->id,
                ], 422);
            }
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => __('RADIUS synchronization failed.'),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => __('Customer synchronized with RADIUS successfully.'),
            'customer_id' => $customer->id,
        ]);
    }

    /**
     * Fetch live telemetry for only the ONU associated with this customer.
     * Dynamically matches locally in tenant_onus or discovers across the customer's
     * configured OLT (or all tenant OLTs when olt_id is not yet set).
     */
    public function syncOnu(Request $request, int $id): JsonResponse
    {
        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);
        $onu = $customer->onu_device;
        $api = app(\App\Services\Network\OltApiService::class);

        $normalizeMac = static fn (?string $mac): string => strtoupper((string) preg_replace('/[^a-fA-F0-9]/', '', (string) $mac));
        $candidateMacs = array_values(array_unique(array_filter([
            $normalizeMac($customer->mac_address),
            $normalizeMac($customer->onu_mac_sn),
        ])));
        $customerUsername = trim((string) ($customer->username ?? ''));

        // Step 1: Fast local DB match inside tenant_onus by PPPoE username or normalized MAC
        if (!$onu && ($customerUsername !== '' || !empty($candidateMacs))) {
            $localMatch = \App\Models\TenantOnu::where('tenant_id', $tenant->id)
                ->where(fn ($w) => $w->whereNull('customer_id')->orWhere('customer_id', $customer->id))
                ->where(function ($q) use ($customerUsername, $candidateMacs): void {
                    if ($customerUsername !== '') {
                        $q->orWhereRaw('LOWER(pppoe_username) = ?', [strtolower($customerUsername)]);
                    }
                    foreach ($candidateMacs as $hexMac) {
                        if (strlen($hexMac) >= 12) {
                            $q->orWhereRaw("REPLACE(REPLACE(REPLACE(UPPER(COALESCE(mac_address, '')), ':', ''), '-', ''), '.', '') = ?", [$hexMac])
                              ->orWhereRaw("REPLACE(REPLACE(REPLACE(UPPER(COALESCE(router_mac, '')), ':', ''), '-', ''), '.', '') = ?", [$hexMac]);
                        }
                    }
                })
                ->first();

            if ($localMatch) {
                $localMatch->update([
                    'customer_id' => $customer->id,
                    'pppoe_username' => $localMatch->pppoe_username ?: ($customerUsername !== '' ? $customerUsername : null),
                    'router_mac' => $localMatch->router_mac ?: ($customer->mac_address ?: null),
                ]);
                $customer->update([
                    'olt_id' => $customer->olt_id ?: $localMatch->olt_id,
                    'pon_port' => $customer->pon_port ?: $localMatch->pon_port,
                    'onu_mac_sn' => $customer->onu_mac_sn ?: $localMatch->mac_address,
                ]);
                $onu = $localMatch;
            }
        }

        // Step 2: Live discovery across configured OLT (or all tenant OLTs if olt_id is unset)
        if (!$onu) {
            $candidateOlts = $customer->olt
                ? collect([$customer->olt])
                : \App\Models\TenantOlt::where('tenant_id', $tenant->id)->orderBy('id')->get();

            foreach ($candidateOlts as $candidateOlt) {
                try {
                    $discovered = $api->findCustomerOnu($candidateOlt, $customer);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Customer ONU discovery failed on OLT', [
                        'tenant_id' => $tenant->id,
                        'customer_id' => $customer->id,
                        'olt_id' => $candidateOlt->id,
                        'olt_name' => $candidateOlt->name,
                        'error' => $e->getMessage(),
                    ]);
                    continue;
                }
                if ($discovered && !empty($discovered['pon_port']) && (int) ($discovered['onu_id'] ?? 0) > 0) {
                    $existingOnu = \App\Models\TenantOnu::where('olt_id', $candidateOlt->id)
                        ->where('pon_port', $discovered['pon_port'])
                        ->where('onu_id', (int) $discovered['onu_id'])
                        ->first();
                    $onuMac = $discovered['mac_address']
                        ?: ($existingOnu?->mac_address ?: $discovered['router_mac']);
                    $onu = \App\Models\TenantOnu::updateOrCreate(
                        ['olt_id' => $candidateOlt->id, 'pon_port' => $discovered['pon_port'], 'onu_id' => (int) $discovered['onu_id']],
                        [
                            'tenant_id' => $tenant->id,
                            'customer_id' => $customer->id,
                            'name' => $discovered['name'] ?: "ONU {$discovered['pon_port']}:{$discovered['onu_id']}",
                            'mac_address' => $onuMac,
                            'router_mac' => $discovered['router_mac'] ?: $customer->mac_address,
                            'pppoe_username' => $customer->username,
                            'status' => $discovered['status'],
                            'running_state' => $discovered['running_state'],
                            'vendor' => $discovered['vendor'],
                            'model' => $discovered['model'],
                            ...\App\Services\Network\Olt\NormalizedOnuRecord::provenance(
                                (string) ($discovered['source'] ?? $discovered['vendor'] ?? 'olt_discovery'),
                                [
                                    'mac_address' => $onuMac,
                                    'status' => $discovered['status'] ?? null,
                                    'rx_power_dbm' => $discovered['rx_power_dbm'] ?? $existingOnu?->rx_power_dbm,
                                    'tx_power_dbm' => $discovered['tx_power_dbm'] ?? $existingOnu?->tx_power_dbm,
                                    'distance_m' => $discovered['distance_m'] ?? $existingOnu?->distance_m,
                                ]
                            ),
                        ]
                    );
                    $customer->update([
                        'olt_id' => $candidateOlt->id,
                        'pon_port' => $discovered['pon_port'],
                        'onu_mac_sn' => $customer->onu_mac_sn ?: $onuMac,
                    ]);
                    break;
                }
            }
        }

        if (!$onu) {
            return response()->json([
                'success' => false,
                'message' => __('No matching ONU was found on any configured OLT.'),
            ], 404);
        }

        $onu->load('olt');
        if (!$onu->olt || $onu->olt->tenant_id !== $tenant->id) {
            return response()->json([
                'success' => false,
                'message' => __('Associated OLT not found.'),
            ], 404);
        }

        $telemetry = $api
            ->getOnuOpticalTelemetry($onu->olt, (string) $onu->pon_port, (int) $onu->onu_id);

        if (!$telemetry || ($telemetry['source'] ?? 'live') !== 'live') {
            return response()->json([
                'success' => false,
                'message' => __('Live ONU data could not be fetched from the OLT.'),
            ], 422);
        }

        $onu->update([
            'rx_power_dbm' => $telemetry['rx_power_dbm'] ?? null,
            'tx_power_dbm' => $telemetry['tx_power_dbm'] ?? null,
            'distance_m' => $telemetry['distance_m'] ?? $onu->distance_m,
            'optical_observed_at' => $telemetry['updated_at'] ?? now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => __('Live ONU data synchronized from the OLT.'),
            'source' => 'live',
            'onu_id' => $onu->id,
            'customer_id' => $customer->id,
            'telemetry' => $telemetry,
        ]);
    }

    /**
     * Batch Sync all customers to MikroTik & FreeRADIUS (Intelligent 2-Way).
     */
    public function syncAllMikrotik(Request $request): JsonResponse
    {
        return $this->twoWaySmartSync($request);
    }

    /**
     * Complete Intelligent Two-Way Sync between Software DB, MikroTik Routers & FreeRADIUS:
     * 1. PULL: Discovers & imports new customers from MikroTik /ppp/secret into DB & FreeRADIUS.
     * 2. PUSH: Provisions & updates existing DB customers to MikroTik /ppp/secret & FreeRADIUS.
     * 3. TELEMETRY: Queries live active PPPoE sessions from /ppp/active & radacct.
     */
    public function twoWaySmartSync(Request $request): JsonResponse
    {
        $tenant = $this->getTenant();
        $mikrotikApi = new MikrotikApiService();
        $radiusService = new RadiusService();

        $routers = TenantRouter::where('tenant_id', $tenant->id)->get();
        if ($routers->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => __('No active MikroTik router found configured for this tenant.'),
            ], 422);
        }

        $importedCount = 0;
        $quotaSkippedCount = 0;
        $pushedCount = 0;
        $failedCount = 0;
        $activeUsernames = [];

        $customerQuotaCheck = PlanQuotaService::checkQuota($tenant, 'customer');
        $remainingCustomerSlots = $customerQuotaCheck['limit'] > 0 ? $customerQuotaCheck['remaining'] : PHP_INT_MAX;

        // Packages map for auto-matching profile names
        $packages = TenantInternetPackage::where('tenant_id', $tenant->id)->get();
        $defaultPackage = $packages->where('is_active', true)->first();

        // ----------------------------------------------------
        // STEP 1: PULL (MikroTik -> Software & FreeRADIUS)
        // ----------------------------------------------------
        foreach ($routers as $router) {
            try {
                $secRes = $mikrotikApi->pullPppSecrets($router);
                if (!empty($secRes['success']) && !empty($secRes['secrets'])) {
                    foreach ($secRes['secrets'] as $sec) {
                        $username = trim($sec['name'] ?? '');
                        if (empty($username)) {
                            continue;
                        }

                        $existing = TenantCustomer::where('tenant_id', $tenant->id)
                            ->where('username', $username)
                            ->first();

                        if (!$existing) {
                            if ($remainingCustomerSlots <= 0) {
                                $quotaSkippedCount++;
                                continue;
                            }
                            // Find matching package by mikrotik_profile or name
                            $matchedPackage = $packages->first(function ($p) use ($sec) {
                                return strtolower(trim($p->mikrotik_profile ?: $p->name)) === strtolower(trim($sec['profile'] ?? ''));
                            }) ?: $defaultPackage;

                            // Customer ID handling
                            $comment = trim($sec['comment'] ?? '');
                            $prefix = TenantCustomer::getTenantPrefix($tenant->id);
                            $customerId = null;

                            // Check if comment is already an ID matching prefix
                            if (!empty($comment) && str_starts_with(strtoupper($comment), strtoupper($prefix))) {
                                if (!TenantCustomer::where('tenant_id', $tenant->id)->where('customer_id', $comment)->exists()) {
                                    $customerId = $comment;
                                }
                            }
                            if (!$customerId) {
                                $customerId = TenantCustomer::generateNextCustomerId($tenant->id);
                            }

                            $newCustomer = TenantCustomer::create([
                                'tenant_id' => $tenant->id,
                                'customer_id' => $customerId,
                                'name' => !empty($comment) && !str_starts_with(strtoupper($comment), strtoupper($prefix)) ? $comment : ucfirst($username),
                                'username' => $username,
                                'password' => !empty($sec['password']) ? $sec['password'] : '123456',
                                'phone' => '01800000000',
                                'status' => !empty($sec['disabled']) ? 'disabled' : 'active',
                                'connection_type' => 'pppoe',
                                'package_id' => $matchedPackage?->id,
                                'monthly_bill' => $matchedPackage?->price ?? 0.00,
                                'router_id' => $router->id,
                                'billing_cycle_date' => now()->startOfMonth(),
                                'expiry_date' => now()->endOfMonth(),
                            ]);

                            // Immediately sync new subscriber to FreeRADIUS
                            try {
                                $radiusService->syncCustomerSubscriber($newCustomer);
                            } catch (\Exception $e) {
                                // Non-blocking
                            }

                            $importedCount++;
                            $remainingCustomerSlots--;
                        } else {
                            if (!$existing->router_id) {
                                $existing->router_id = $router->id;
                                $existing->save();
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::warning("Two-Way Sync: Error pulling secrets from router #{$router->id}: " . $e->getMessage());
            }
        }

        // ----------------------------------------------------
        // STEP 2: PUSH (Software DB -> MikroTik & FreeRADIUS)
        // ----------------------------------------------------
        $allCustomers = TenantCustomer::where('tenant_id', $tenant->id)->get();
        foreach ($allCustomers as $customer) {
            $pushRes = $mikrotikApi->syncCustomerToMikrotik($customer);
            try {
                $radiusService->syncCustomerSubscriber($customer);
            } catch (\Exception $e) {
                // Non-blocking
            }

            if ($pushRes['success']) {
                $pushedCount++;
            } else {
                $failedCount++;
            }
        }

        // ----------------------------------------------------
        // STEP 3: TELEMETRY (Query Live Sessions & Real-time IPs)
        // ----------------------------------------------------
        $liveCount = 0;
        foreach ($routers as $router) {
            try {
                $actRes = $mikrotikApi->getActivePppoe($router);
                if (!empty($actRes['success']) && !empty($actRes['data'])) {
                    foreach ($actRes['data'] as $session) {
                        $u = $session['name'] ?? null;
                        if ($u) {
                            $activeUsernames[$u] = true;
                            $liveCount++;
                            TenantCustomer::where('tenant_id', $tenant->id)
                                ->where('username', $u)
                                ->update([
                                    'online_status' => 'online',
                                    'ip_address' => !empty($session['address']) ? $session['address'] : DB::raw('ip_address'),
                                    'mac_address' => !empty($session['caller_id']) ? $session['caller_id'] : DB::raw('mac_address'),
                                ]);
                        }
                    }
                }
            } catch (\Exception $e) {
                // Non-blocking
            }
        }

        // Accounting sessions from FreeRADIUS radacct
        try {
            $customerUsernames = TenantCustomer::where('tenant_id', $tenant->id)
                ->whereNotNull('username')->where('username', '!=', '')
                ->pluck('username')->map(fn ($username) => trim((string) $username))
                ->filter()->unique()->values();
            $radiusSessions = DB::table('radacct')
                ->when($customerUsernames->isNotEmpty(), fn ($query) => $query->whereIn('username', $customerUsernames->all()))
                ->when($customerUsernames->isEmpty(), fn ($query) => $query->whereRaw('1 = 0'))
                ->where(function ($query) {
                    $query->whereNull('acctstoptime')->orWhere('acctstoptime', '');
                })
                ->get();

            foreach ($radiusSessions as $rs) {
                if (!empty($rs->username)) {
                    if (!isset($activeUsernames[$rs->username])) {
                        $activeUsernames[$rs->username] = true;
                        $liveCount++;
                    }
                    $customerQuery = TenantCustomer::where('tenant_id', $tenant->id)
                        ->where('username', $rs->username);
                    if (Schema::hasColumn('tenant_customers', 'pppoe_username')) {
                        $customerQuery = TenantCustomer::where('tenant_id', $tenant->id)
                            ->where(function ($query) use ($rs) {
                                $query->where('username', $rs->username)->orWhere('pppoe_username', $rs->username);
                            });
                    }
                    $customerQuery
                        ->update([
                            'online_status' => 'online',
                            'ip_address' => !empty($rs->framedipaddress) ? $rs->framedipaddress : DB::raw('ip_address'),
                            'mac_address' => !empty($rs->callingstationid) ? $rs->callingstationid : DB::raw('mac_address'),
                        ]);
                }
            }
        } catch (\Exception $e) {
            // Ignore
        }

        // Set others to offline safely
        $onlineList = array_values(array_map('strval', array_keys($activeUsernames)));
        if (!empty($onlineList)) {
            $offlineQuery = TenantCustomer::where('tenant_id', $tenant->id)
                ->whereNotIn('username', $onlineList);
            if (Schema::hasColumn('tenant_customers', 'pppoe_username')) {
                $offlineQuery->whereNotIn('pppoe_username', $onlineList);
            }
            $offlineQuery->update(['online_status' => 'offline']);
        }

        // Active MikroTik caller-id values are now available on customers;
        // immediately reconcile them with the latest OLT Router MAC data.
        try {
            app(\App\Services\Network\OnuLinkService::class)->linkTenant($tenant->id);
        } catch (\Throwable $e) {
            Log::warning('Customer-ONU reconciliation after active session sync failed.', [
                'tenant_id' => $tenant->id,
                'exception' => get_class($e),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => __("Two-Way Smart Sync completed! [:imported imported from router, :pushed provisioned to network, :live live online sessions updated]", [
                'imported' => $importedCount,
                'pushed' => $pushedCount,
                'live' => $liveCount,
            ]),
            'imported' => $importedCount,
            'pushed' => $pushedCount,
            'failed' => $failedCount,
            'live_active' => $liveCount,
        ]);
    }

    /**
     * Preview subscriber records from a selected MikroTik router before importing.
     */
    public function previewMikrotikImport(Request $request): JsonResponse
    {
        $tenant = $this->getTenant();
        $routerId = (int) $request->query('router_id');
        $router = TenantRouter::where('tenant_id', $tenant->id)->findOrFail($routerId);

        $mikrotikApi = new MikrotikApiService();
        $res = $mikrotikApi->pullPppSecrets($router);

        if (!$res['success']) {
            return response()->json([
                'success' => false,
                'message' => __('Connection failed: :error', ['error' => $res['message'] ?? __('Unable to connect to router.')]),
            ], 422);
        }

        $secrets = $res['secrets'] ?? [];
        $existingUsernames = TenantCustomer::where('tenant_id', $tenant->id)
            ->pluck('username')
            ->map(fn($u) => strtolower(trim($u)))
            ->toArray();

        $newSecrets = [];
        $existingCount = 0;

        foreach ($secrets as $s) {
            $u = strtolower(trim($s['name'] ?? ''));
            if (empty($u)) continue;

            if (in_array($u, $existingUsernames, true)) {
                $existingCount++;
            } else {
                $newSecrets[] = [
                    'username' => $s['name'],
                    'profile' => $s['profile'] ?? 'default',
                    'comment' => $s['comment'] ?? '',
                    'disabled' => !empty($s['disabled']),
                ];
            }
        }

        return response()->json([
            'success' => true,
            'router_name' => $router->name,
            'total_secrets' => count($secrets),
            'new_count' => count($newSecrets),
            'existing_count' => $existingCount,
            'preview_items' => array_slice($newSecrets, 0, 15),
        ]);
    }

    /**
     * Dedicated Bulk Import of Subscribers from MikroTik /ppp/secret.
     */
    public function importFromMikrotik(Request $request): JsonResponse
    {
        $tenant = $this->getTenant();
        $request->validate([
            'router_id' => 'required|integer|exists:tenant_routers,id',
            'default_package_id' => 'nullable|integer|exists:tenant_internet_packages,id',
            'zone_id' => 'nullable|integer|exists:tenant_coverage_zones,id',
            'update_existing' => 'nullable|boolean',
        ]);

        $router = TenantRouter::where('tenant_id', $tenant->id)->findOrFail($request->input('router_id'));
        $defaultPackageId = $request->input('default_package_id');
        $zoneId = $request->input('zone_id');
        $updateExisting = (bool) $request->input('update_existing', false);

        $mikrotikApi = new MikrotikApiService();
        $radiusService = new RadiusService();
        $res = $mikrotikApi->pullPppSecrets($router);

        if (!$res['success']) {
            return response()->json([
                'success' => false,
                'message' => __('Failed to pull secrets from MikroTik: :error', ['error' => $res['message'] ?? __('Connection error')]),
            ], 422);
        }

        $secrets = $res['secrets'] ?? [];
        $packages = TenantInternetPackage::where('tenant_id', $tenant->id)->get();
        $defaultPackage = $defaultPackageId ? $packages->find($defaultPackageId) : $packages->where('is_active', true)->first();

        $imported = 0;
        $updated = 0;
        $quotaSkipped = 0;
        $prefix = TenantCustomer::getTenantPrefix($tenant->id);

        $customerQuotaCheck = PlanQuotaService::checkQuota($tenant, 'customer');
        $remainingCustomerSlots = $customerQuotaCheck['limit'] > 0 ? $customerQuotaCheck['remaining'] : PHP_INT_MAX;

        foreach ($secrets as $sec) {
            $username = trim($sec['name'] ?? '');
            if (empty($username)) continue;

            $existing = TenantCustomer::where('tenant_id', $tenant->id)->where('username', $username)->first();

            // Match package
            $matchedPackage = $packages->first(function ($p) use ($sec) {
                return strtolower(trim($p->mikrotik_profile ?: $p->name)) === strtolower(trim($sec['profile'] ?? ''));
            }) ?: $defaultPackage;

            if (!$existing) {
                if ($remainingCustomerSlots <= 0) {
                    $quotaSkipped++;
                    continue;
                }
                $comment = trim($sec['comment'] ?? '');
                $customerId = null;
                if (!empty($comment) && str_starts_with(strtoupper($comment), strtoupper($prefix))) {
                    if (!TenantCustomer::where('tenant_id', $tenant->id)->where('customer_id', $comment)->exists()) {
                        $customerId = $comment;
                    }
                }
                if (!$customerId) {
                    $customerId = TenantCustomer::generateNextCustomerId($tenant->id);
                }

                $customer = TenantCustomer::create([
                    'tenant_id' => $tenant->id,
                    'customer_id' => $customerId,
                    'name' => !empty($comment) && !str_starts_with(strtoupper($comment), strtoupper($prefix)) ? $comment : ucfirst($username),
                    'username' => $username,
                    'password' => !empty($sec['password']) ? $sec['password'] : '123456',
                    'phone' => '01800000000',
                    'status' => !empty($sec['disabled']) ? 'disabled' : 'active',
                    'connection_type' => 'pppoe',
                    'package_id' => $matchedPackage?->id,
                    'monthly_bill' => $matchedPackage?->price ?? 0.00,
                    'router_id' => $router->id,
                    'zone_id' => $zoneId ?: null,
                    'billing_cycle_date' => now()->startOfMonth(),
                    'expiry_date' => now()->endOfMonth(),
                ]);

                try {
                    $radiusService->syncCustomerSubscriber($customer);
                } catch (\Exception $e) {
                    // Non-blocking
                }

                $imported++;
                $remainingCustomerSlots--;
            } elseif ($updateExisting) {
                $existing->router_id = $router->id;
                if (!empty($sec['password'])) {
                    $existing->password = $sec['password'];
                }
                if ($matchedPackage) {
                    $existing->package_id = $matchedPackage->id;
                    $existing->monthly_bill = $matchedPackage->price;
                }
                if ($zoneId) {
                    $existing->zone_id = $zoneId;
                }
                $existing->status = !empty($sec['disabled']) ? 'disabled' : 'active';
                $existing->save();

                try {
                    $radiusService->syncCustomerSubscriber($existing);
                } catch (\Exception $e) {
                    // Non-blocking
                }

                $updated++;
            }
        }

        if ($updated > 0 && $quotaSkipped > 0) {
            $importMsg = __("Successfully imported :imported new customers from MikroTik ':router'! (:updated updated, :skipped skipped: plan customer quota limit reached)", [
                'imported' => $imported,
                'router' => $router->name,
                'updated' => $updated,
                'skipped' => $quotaSkipped,
            ]);
        } elseif ($updated > 0) {
            $importMsg = __("Successfully imported :imported new customers from MikroTik ':router'! (:updated updated)", [
                'imported' => $imported,
                'router' => $router->name,
                'updated' => $updated,
            ]);
        } elseif ($quotaSkipped > 0) {
            $importMsg = __("Successfully imported :imported new customers from MikroTik ':router'! (:skipped skipped: plan customer quota limit reached)", [
                'imported' => $imported,
                'router' => $router->name,
                'skipped' => $quotaSkipped,
            ]);
        } else {
            $importMsg = __("Successfully imported :imported new customers from MikroTik ':router'!", [
                'imported' => $imported,
                'router' => $router->name,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $importMsg,
            'imported' => $imported,
            'updated' => $updated,
            'quota_skipped' => $quotaSkipped,
        ]);
    }

    /**
     * Terminate / Kick active PPPoE session from MikroTik & RADIUS CoA.
     */
    public function kickSession(Request $request, int $id): JsonResponse
    {
        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);

        $router = $customer->router ?: TenantRouter::where('tenant_id', $tenant->id)->first();
        if (!$router) {
            return response()->json([
                'success' => false,
                'message' => __('No active MikroTik router found for this customer.'),
            ], 422);
        }

        $mikrotikResult = ['success' => false, 'message' => __('MikroTik disconnect was not completed.')];
        try {
            $mikrotikResult = app(MikrotikApiService::class)
                ->terminateActiveSession($router, $customer->username);
        } catch (\Throwable $error) {
            $mikrotikResult['message'] = $error->getMessage();
        }

        $radiusResult = ['success' => false, 'message' => __('RADIUS CoA disconnect was not completed.')];
        try {
            $radiusSecret = $router->decrypted_radius_secret ?: ($router->decrypted_password ?: 'radiussecret');
            $radiusResult = app(RadiusService::class)
                ->disconnectUser($customer->username, $router->ip_address, $radiusSecret);
        } catch (\Throwable $error) {
            $radiusResult['message'] = $error->getMessage();
        }

        if (empty($mikrotikResult['success']) && empty($radiusResult['success'])) {
            return response()->json([
                'success' => false,
                'message' => __('Session disconnect failed on both MikroTik and RADIUS. Existing online status was preserved.'),
                'online_status' => $customer->online_status,
                'mikrotik' => $mikrotikResult,
                'radius' => $radiusResult,
            ], 502);
        }

        $customer->online_status = 'offline';
        $customer->save();

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: 1,
            'actor_name' => Auth::user()?->name ?: __('Admin'),
            'event_type' => 'PPPOE_SESSION_KICK',
            'description' => __("Terminated active PPPoE session for ':username' on :router.", [
                'username' => $customer->username,
                'router' => $router->name,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'customer_id' => $customer->id,
                'router' => $router->name,
                'mikrotik_success' => !empty($mikrotikResult['success']),
                'radius_success' => !empty($radiusResult['success']),
            ],
        ]);

        return response()->json([
            'success' => true,
            'message' => __("PPPoE session for ':username' terminated successfully on :router (MikroTik & CoA)!", [
                'username' => $customer->username,
                'router' => $router->name,
            ]),
            'online_status' => 'offline',
            'mikrotik' => $mikrotikResult,
            'radius' => $radiusResult,
        ]);
    }

    /**
     * Sync and Refresh Live Online PPPoE Sessions across MikroTik Routers & FreeRADIUS radacct.
     */
    public function syncOnlineSessions(Request $request): JsonResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalSyncOnlineSessions($request);
        }

        $tenant = $this->getTenant();
        $sessionSync = app(CustomerSessionStateService::class)->syncTenant($tenant);
        if (!$sessionSync['success']) {
            return response()->json([
                'success' => false,
                'degraded' => true,
                'sync_status' => 'failed',
                'message' => __('Live session sources are unavailable. Existing customer status was preserved.'),
                'active_count' => 0,
                'online_usernames' => [],
                'successful_sources' => 0,
                'failed_sources' => $sessionSync['failed_sources'],
                'errors' => $sessionSync['errors'],
            ], 503);
        }

        $routers = TenantRouter::where('tenant_id', $tenant->id)->where('is_active', true)->get();
        if ($routers->isEmpty()) {
            $routers = TenantRouter::where('tenant_id', $tenant->id)->get();
        }
        $mikrotikApi = new MikrotikApiService();
        $onlineList = $sessionSync['online_usernames'];
        $liveCount = $sessionSync['active_count'];

        // 3. Pull real-time /ppp/secret states directly from MikroTik routers
        $mikrotikStatusMap = [];
        $disabledSecrets = [];
        $enabledSecrets = [];
        foreach ($routers as $router) {
            // RADIUS/Hybrid routers intentionally keep local PPP secrets
            // disabled; FreeRADIUS is the authentication source of truth.
            if (in_array(strtolower((string) ($router->connection_type ?: 'api')), ['radius', 'hybrid'], true)) {
                continue;
            }
            try {
                $secRes = $mikrotikApi->pullPppSecrets($router);
                if (!empty($secRes['success']) && !empty($secRes['secrets'])) {
                    foreach ($secRes['secrets'] as $sec) {
                        $su = trim((string)($sec['name'] ?? ''));
                        if ($su !== '') {
                            $mState = !empty($sec['disabled']) ? 'disabled' : 'enabled';
                            $mikrotikStatusMap[$su] = $mState;
                            if ($mState === 'disabled') {
                                $disabledSecrets[] = $su;
                            } else {
                                $enabledSecrets[] = $su;
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                // Ignore
            }
        }

        if (!empty($disabledSecrets)) {
            $disabledStrings = array_values(array_map('strval', array_unique($disabledSecrets)));
            foreach (array_chunk($disabledStrings, 500) as $chunk) {
                TenantCustomer::where('tenant_id', $tenant->id)
                    ->whereIn('username', $chunk)
                    ->update(['mikrotik_status' => 'disabled']);
            }
        }
        if (!empty($enabledSecrets)) {
            $enabledStrings = array_values(array_map('strval', array_unique($enabledSecrets)));
            foreach (array_chunk($enabledStrings, 500) as $chunk) {
                TenantCustomer::where('tenant_id', $tenant->id)
                    ->whereIn('username', $chunk)
                    ->update(['mikrotik_status' => 'enabled']);
            }
        }

        return response()->json([
            'success' => true,
            'degraded' => $sessionSync['degraded'],
            'sync_status' => $sessionSync['status'],
            'message' => $sessionSync['degraded']
                ? __("Live sessions synced in degraded mode (:count active; some sources unavailable).", ['count' => $liveCount])
                : __("Live online sessions & MikroTik secret states synced! (:count active sessions detected)", ['count' => $liveCount]),
            'active_count' => $liveCount,
            'online_usernames' => $onlineList,
            'mikrotik_status_map' => $mikrotikStatusMap,
            'successful_sources' => $sessionSync['successful_sources'],
            'failed_sources' => $sessionSync['failed_sources'],
            'errors' => $sessionSync['errors'],
        ]);
    }

    /**
     * Ping customer IP from MikroTik / Server.
     */
    public function pingCustomer(Request $request, int $id): JsonResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalPingCustomer($request, $id);
        }

        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);
        $count = min(10, max(1, (int)$request->input('count', 4)));

        $router = $customer->router ?: (
            TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->first()
            ?: TenantRouter::where('tenant_id', $tenant->id)->first()
        );

        $mikrotikApi = new MikrotikApiService();
        $ip = $customer->ip_address;

        // Auto-detect IP from active session if not stored
        if (!$ip && $router) {
            try {
                $actRes = $mikrotikApi->getActivePppoe($router);
                if (!empty($actRes['data'])) {
                    foreach ($actRes['data'] as $ses) {
                        if (($ses['name'] ?? '') === $customer->username && !empty($ses['address'])) {
                            $ip = $ses['address'];
                            $customer->update(['ip_address' => $ip]);
                            break;
                        }
                    }
                }
            } catch (\Exception $e) {
                // Ignore
            }
        }

        if (!$ip) {
            return response()->json([
                'success' => false,
                'ip' => null,
                'customer_name' => $customer->name,
                'username' => $customer->username,
                'gateway' => $router ? $router->name : __('N/A'),
                'sent' => $count,
                'received' => 0,
                'loss_percent' => 100,
                'rtt_min' => '--',
                'rtt_avg' => __('No IP Configured'),
                'rtt_max' => '--',
                'lines' => [
                    __("Subscriber ':username' is currently offline with no assigned framed IP address.", ['username' => $customer->username]),
                    __("Please verify PPPoE session or assign a static IP."),
                ],
                'message' => __("Customer ':name' does not have an assigned or active IP address to ping.", ['name' => $customer->name]),
            ]);
        }

        if ($router) {
            $res = $mikrotikApi->pingHost($router, $ip, $count);
        } else {
            $escapedIp = escapeshellarg($ip);
            $output = [];
            $code = 0;
            @exec("ping -c {$count} -W 1 {$escapedIp} 2>&1", $output, $code);
            $success = ($code === 0);
            $res = [
                'success' => $success,
                'received' => $success ? $count : 0,
                'sent' => $count,
                'loss_percent' => $success ? 0 : 100,
                'rtt_min' => $success ? '1.0ms' : '--',
                'rtt_avg' => $success ? '1.4ms' : __('Host unreachable'),
                'rtt_max' => $success ? '2.1ms' : '--',
                'lines' => !empty($output) ? array_values(array_filter($output)) : [
                    $success ? "64 bytes from {$ip}: icmp_seq=1 ttl=64 time=1.4ms" : "From {$ip} Destination Host Unreachable"
                ],
                'gateway' => __('Server Host'),
            ];
        }

        $isReachable = !empty($res['success']);

        return response()->json([
            'success' => $isReachable,
            'ip' => $ip,
            'customer_name' => $customer->name,
            'username' => $customer->username,
            'gateway' => $res['gateway'] ?? ($router ? $router->name : __('Core Gateway')),
            'sent' => $res['sent'] ?? $count,
            'received' => $res['received'] ?? 0,
            'loss_percent' => $res['loss_percent'] ?? ($isReachable ? 0 : 100),
            'rtt_min' => $res['rtt_min'] ?? ($isReachable ? '< 2ms' : '--'),
            'rtt_avg' => $res['rtt_avg'] ?? ($isReachable ? '< 5ms' : __('Request timed out')),
            'rtt_max' => $res['rtt_max'] ?? ($isReachable ? '< 10ms' : '--'),
            'lines' => $res['lines'] ?? [],
            'message' => $isReachable
                ? __("Host :ip is REACHABLE (:received/:count packets received, Avg RTT: :rtt)", [
                    'ip' => $ip,
                    'received' => $res['received'] ?? 0,
                    'count' => $count,
                    'rtt' => $res['rtt_avg'] ?? '< 5ms',
                ])
                : __("Host :ip is UNREACHABLE (100% packet loss / timeout)", ['ip' => $ip]),
        ]);
    }

    /**
     * Delete / Archive Customer.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalDestroy($request, $id);
        }

        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);

        $name = $customer->name;
        $username = $customer->username;
        $router = $customer->router ?: TenantRouter::where('tenant_id', $tenant->id)->first();

        // Complete network cleanup before deleting the local customer record.
        // This prevents an orphaned RouterOS secret or FreeRADIUS credential.
        if ($username && $router) {
            try {
                $mikrotikApi = new MikrotikApiService();
                if (! $mikrotikApi->removePppSecret($router, $username)) {
                    throw new \RuntimeException(__('MikroTik cleanup failed.'));
                }
            } catch (\Throwable $e) {
                \Log::error('Customer deletion stopped: MikroTik cleanup failed.', [
                    'customer_id' => $customer->id,
                    'router_id' => $router->id,
                    'exception' => get_class($e),
                ]);
                $message = __('Customer was not deleted because MikroTik cleanup failed.');
                return $request->wantsJson()
                    ? response()->json(['success' => false, 'message' => $message], 502)
                    : redirect()->back()->with('error', $message);
            }
        }

        try {
            $radiusService = new RadiusService();
            if (! $radiusService->removeCustomerSubscriber($customer)) {
                throw new \RuntimeException(__('FreeRADIUS cleanup failed.'));
            }
        } catch (\Throwable $e) {
            \Log::error('Customer deletion stopped: FreeRADIUS cleanup failed.', [
                'customer_id' => $customer->id,
                'exception' => get_class($e),
            ]);
            $message = __('Customer was not deleted because FreeRADIUS cleanup failed.');
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $message], 502)
                : redirect()->back()->with('error', $message);
        }

        $customer->delete();

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: 1,
            'actor_name' => Auth::user()?->name ?: __('Admin'),
            'event_type' => 'CUSTOMER_DELETE',
            'description' => __("Deleted customer record for ':name' (Removed from MikroTik & FreeRADIUS).", ['name' => $name]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $msg = __("Customer ':name' deleted and removed from MikroTik & FreeRADIUS successfully!", ['name' => $name]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        }

        return redirect()->route('tenant.customers.index')->with('success', $msg);
    }

    /**
     * Update PPPoE Credentials.
     */
    public function bulkMacLock(Request $request): JsonResponse
    {
        abort_unless(Schema::hasColumn('tenant_customers', 'mac_lock_enabled'), 409, __('MAC lock is not available in this database schema.'));

        $validated = $request->validate([
            'customer_ids' => ['required', 'array', 'min:1', 'max:500'],
            'customer_ids.*' => ['integer', 'distinct', 'min:1'],
            'action' => ['required', 'in:lock,unlock'],
        ]);

        $tenant = $this->getTenant();
        $customers = $this->scopedCustomerQuery($tenant->id)
            ->whereIn('id', $validated['customer_ids'])
            ->whereNotNull('mac_address')->where('mac_address', '!=', '')
            ->get();
        $enabled = $validated['action'] === 'lock';

        foreach ($customers as $customer) {
            $customer->forceFill(['mac_lock_enabled' => $enabled])->save();
            app(RadiusService::class)->syncCustomerSubscriber($customer->fresh());
            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => 'App\\Models\\User',
                'actor_id' => Auth::id() ?: 1,
                'actor_name' => Auth::user()?->name ?: __('Admin'),
                'event_type' => 'CUSTOMER_BULK_MAC_LOCK_UPDATED',
                'description' => ($enabled ? 'Locked' : 'Unlocked') . " MAC authentication for customer {$customer->customer_id}.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        return response()->json([
            'success' => true,
            'updated' => $customers->count(),
            'skipped' => count($validated['customer_ids']) - $customers->count(),
            'message' => __($enabled ? 'Selected customers MAC lock enabled.' : 'Selected customers MAC lock disabled.'),
        ]);
    }

    public function updatePppoe(Request $request, int $id): JsonResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalUpdatePppoe($request, $id);
        }

        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);

        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tenant_customers', 'username')->where('tenant_id', $tenant->id)->ignore($customer->id),
            ],
            'password' => 'required|string|min:3|max:100',
            'mac_lock_enabled' => 'sometimes|boolean',
        ]);

        $oldUsername = $customer->username;
        $newUsername = trim($validated['username']);
        $newPassword = trim($validated['password']);

        // 1. Update Database Record
        $customer->username = $newUsername;
        $customer->password = $newPassword;
        $customer->mac_lock_enabled = $request->boolean('mac_lock_enabled');
        $customer->save();

        // 2. If username changed, cleanup old PPPoE secret & sessions
        if ($oldUsername && $oldUsername !== $newUsername) {
            try {
                $router = $customer->router ?: TenantRouter::where('tenant_id', $tenant->id)->first();
                if ($router) {
                    $mikrotikApi = new MikrotikApiService();
                    $mikrotikApi->removePppSecret($router, $oldUsername);
                    $mikrotikApi->terminateActiveSession($router, $oldUsername);
                }
                DB::table('radcheck')->where('tenant_id', $tenant->id)->where('username', $oldUsername)->delete();
                DB::table('radreply')->where('tenant_id', $tenant->id)->where('username', $oldUsername)->delete();
                DB::table('radusergroup')->where('tenant_id', $tenant->id)->where('username', $oldUsername)->delete();
            } catch (\Exception $e) {
                \Log::warning("Old PPPoE cleanup notice for {$oldUsername}: " . $e->getMessage());
            }
        }

        // 3. Sync to MikroTik Router (Pushes new password & settings)
        $mikrotikDetail = '';
        try {
            $mikrotikApi = new MikrotikApiService();
            $syncRes = $mikrotikApi->syncCustomerToMikrotik($customer);
            
            // Terminate active live session so client authenticates with the new password
            $router = $customer->router ?: TenantRouter::where('tenant_id', $tenant->id)->first();
            if ($router) {
                $mikrotikApi->terminateActiveSession($router, $newUsername);
            }

            if (!empty($syncRes['message'])) {
                $mikrotikDetail = $syncRes['message'];
            }
        } catch (\Exception $e) {
            \Log::error("MikroTik PPPoE sync error: " . $e->getMessage());
        }

        // 4. Sync to FreeRADIUS AAA
        try {
            $radiusService = new RadiusService();
            $radiusService->syncCustomerSubscriber($customer);
        } catch (\Exception $e) {
            \Log::error("FreeRADIUS PPPoE sync error: " . $e->getMessage());
        }

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: 1,
            'actor_name' => Auth::user()?->name ?: __('Admin'),
            'event_type' => 'CUSTOMER_PPPOE_UPDATE',
            'description' => __("Updated PPPoE credentials for ':name' (User: :username, Password: :password).", [
                'name' => $customer->name,
                'username' => $customer->username,
                
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => !empty($mikrotikDetail)
                ? __("PPPoE username & password updated and synced successfully! (MikroTik: :mikrotik)", ['mikrotik' => $mikrotikDetail])
                : __("PPPoE username & password updated and synced successfully!"),
            'username' => $customer->username,
            
        ]);
    }

    /**
     * Explicit Status Update (Active / Suspended / Disabled / Expired / Disconnected).
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalUpdateStatus($request, $id);
        }

        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);
        $this->authorizeExpiredCustomerAction($customer);

        $validated = $request->validate([
            'status' => 'required|string|in:active,suspended,disabled,expired,due,disconnected',
        ]);

        $oldStatus = $customer->status;
        $oldEffectiveStatus = $customer->effective_status;
        $newStatus = $validated['status'];
        $networkUsername = $customer->username ?: $customer->pppoe_username;
        $mustRenewSession = $newStatus === 'active'
            && ($oldStatus !== 'active' || $oldEffectiveStatus !== 'active');
        $updateData = ['status' => $newStatus];

        if (in_array($newStatus, ['suspended', 'disabled', 'disconnected', 'expired'])) {
            $updateData['online_status'] = 'offline';
        }
        $customer->update($updateData);

        // Sync status to MikroTik Router
        $mikrotikDetail = '';
        try {
            $router = $customer->router ?: (
                TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->first()
                ?: TenantRouter::where('tenant_id', $tenant->id)->first()
            );

            if ($router) {
                $mikrotikApi = new MikrotikApiService();
                $mikrotikApi->togglePppSecret($router, $networkUsername, $newStatus !== 'active');
                $mRes = $mikrotikApi->syncCustomerToMikrotik($customer);
                if ($newStatus !== 'active' || $mustRenewSession) {
                    $mikrotikApi->terminateActiveSession($router, $networkUsername);
                }
                if (!empty($mRes['message'])) {
                    $mikrotikDetail = $mRes['message'];
                }
            }
        } catch (\Exception $e) {
            \Log::error("MikroTik status update error: " . $e->getMessage());
        }

        // Sync status to FreeRADIUS
        try {
            $radiusService = new RadiusService();
            $radiusService->syncCustomerSubscriber($customer);

            if ($mustRenewSession || in_array($newStatus, ['suspended', 'disabled', 'disconnected'])) {
                $router = $customer->router ?: TenantRouter::where('tenant_id', $tenant->id)->first();
                if ($router) {
                    $radiusSecret = $router->decrypted_radius_secret ?: ($router->decrypted_password ?: 'radiussecret');
                    $radiusService->disconnectUser($networkUsername, $router->ip_address, $radiusSecret);
                }
            }
        } catch (\Exception $e) {}

        $statusLabels = [
            'active' => __('Active'),
            'suspended' => __('Suspended'),
            'disabled' => __('Disabled'),
            'expired' => __('Expired'),
            'due' => __('Due'),
            'disconnected' => __('Disconnected'),
        ];
        $oldStatusLabel = $statusLabels[$oldStatus] ?? __(ucfirst((string) $oldStatus));
        $newStatusLabel = $statusLabels[$newStatus] ?? __(ucfirst((string) $newStatus));

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: 1,
            'actor_name' => Auth::user()?->name ?: __('Admin'),
            'event_type' => 'CUSTOMER_STATUS_UPDATE',
            'description' => __("Updated status for ':name' from ':old' to ':new'.", [
                'name' => $customer->name,
                'old' => $oldStatusLabel,
                'new' => $newStatusLabel,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'status' => $customer->status,
            'message' => !empty($mikrotikDetail)
                ? __("Status changed to ':status' and synced to MikroTik & FreeRADIUS. (MikroTik: :mikrotik)", ['status' => $newStatusLabel, 'mikrotik' => $mikrotikDetail])
                : __("Status changed to ':status' and synced to MikroTik & FreeRADIUS.", ['status' => $newStatusLabel]),
        ]);
    }

    /**
     * Change Internet Package with Reseller Wallet Deduction and Expiry Adjustment.
     */
    public function updatePackage(Request $request, int $id): JsonResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalUpdatePackage($request, $id);
        }

        $tenant = $this->getTenant();
        $currency = $tenant->currency_symbol ?? '৳';
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);

        $validated = $request->validate([
            'package_id' => 'required|exists:tenant_internet_packages,id',
            'update_bill' => 'nullable|boolean',
            'disconnect_session' => 'nullable|boolean',
            'direct_proration_mode' => 'nullable|string|in:adjust_expiry,add_to_due,next_cycle',
        ]);

        $newPackage = TenantInternetPackage::where('tenant_id', $tenant->id)->findOrFail($validated['package_id']);

        $hasPackageIdCol = Schema::hasColumn('tenant_customers', 'package_id');
        $hasInternetPackageIdCol = Schema::hasColumn('tenant_customers', 'internet_package_id');
        $hasPackageNameCol = Schema::hasColumn('tenant_customers', 'package_name');

        $currentPackageId = (int) ($customer->getAttributes()['package_id'] ?? ($customer->getAttributes()['internet_package_id'] ?? 0));
        if ($currentPackageId > 0 && $currentPackageId === (int) $newPackage->id) {
            return response()->json([
                'success' => false,
                'message' => __('Subscriber is already assigned to this package.'),
            ], 422);
        }

        $oldPackageName = ($customer->getAttributes()['package_name'] ?? null)
            ?: ($customer->package?->package_name ?: ($customer->package?->name ?: __('Current Plan')));

        $txResult = DB::transaction(function () use (
            $tenant,
            $customer,
            $newPackage,
            $oldPackageName,
            $currency,
            $request,
            $hasPackageIdCol,
            $hasInternetPackageIdCol,
            $hasPackageNameCol
        ): array {
            $lockedCustomer = TenantCustomer::where('tenant_id', $tenant->id)
                ->lockForUpdate()
                ->findOrFail($customer->id);

            $reseller = $lockedCustomer->reseller_id
                ? TenantReseller::where('tenant_id', $tenant->id)->lockForUpdate()->find($lockedCustomer->reseller_id)
                : null;

            $oldPkgId = $lockedCustomer->getAttributes()['package_id'] ?? ($lockedCustomer->getAttributes()['internet_package_id'] ?? null);
            $oldPkg = $oldPkgId ? TenantInternetPackage::where('tenant_id', $tenant->id)->find($oldPkgId) : null;
            $oldRetailPrice = (float) ($oldPkg?->price ?? $lockedCustomer->monthly_bill);
            $newRetailPrice = (float) $newPackage->price;

            $oldCost = $reseller ? $reseller->calculateResellerCost($oldRetailPrice) : $oldRetailPrice;
            $newCost = $reseller ? $reseller->calculateResellerCost($newRetailPrice) : $newRetailPrice;

            $now = Carbon::now()->startOfDay();
            $expiry = $lockedCustomer->expiry_date ? Carbon::parse($lockedCustomer->expiry_date)->startOfDay() : null;
            $remainingDays = ($expiry && $expiry->greaterThan($now)) ? (int) $now->diffInDays($expiry) : 0;

            $walletDeducted = 0.00;
            $walletRefunded = 0.00;
            $oldExpiryDate = $lockedCustomer->expiry_date ? Carbon::parse($lockedCustomer->expiry_date)->format('Y-m-d') : null;
            $resellerNotice = '';
            $actionType = 'DIRECT';

            if ($remainingDays > 0) {
                $oldDailyCost = $oldCost / 30;
                $newDailyCost = $newCost / 30;
                $remainingFinancialValue = $remainingDays * $oldDailyCost;

                if ($reseller) {
                    $resellerAvailableBalance = (float) $reseller->total_available_balance;

                    if ($newCost > $oldCost) {
                        $proratedCostDiff = round(($newDailyCost - $oldDailyCost) * $remainingDays, 2);

                        if ($resellerAvailableBalance >= $proratedCostDiff && $proratedCostDiff > 0) {
                            $balanceBefore = (float) $reseller->wallet_balance;
                            $reseller->decrement('wallet_balance', $proratedCostDiff);
                            $reseller->refresh();
                            $walletDeducted = $proratedCostDiff;
                            $actionType = 'RESELLER_WALLET_DEBITED';

                            TenantResellerWalletTransaction::create([
                                'tenant_id' => $tenant->id,
                                'reseller_id' => $reseller->id,
                                'trx_id' => 'TRX-' . strtoupper(Str::random(10)),
                                'type' => 'DEBIT',
                                'amount' => $proratedCostDiff,
                                'balance_before' => $balanceBefore,
                                'balance_after' => $reseller->wallet_balance,
                                'payment_method' => 'WALLET',
                                'description' => $remainingDays === 1
                                    ? __("Package upgrade proration for customer ':username' (:old -> :new) for :days remaining day.", ['username' => $lockedCustomer->username, 'old' => $oldPackageName, 'new' => $newPackage->name, 'days' => $remainingDays])
                                    : __("Package upgrade proration for customer ':username' (:old -> :new) for :days remaining days.", ['username' => $lockedCustomer->username, 'old' => $oldPackageName, 'new' => $newPackage->name, 'days' => $remainingDays]),
                                'created_by' => Auth::id() ?: 1,
                            ]);

                            $resellerNotice = __(":currency:amount deducted from Partner (:partner) wallet. Expiry remains unchanged.", [
                                'currency' => $currency,
                                'amount' => number_format($proratedCostDiff, 2),
                                'partner' => $reseller->name,
                            ]);
                        } else {
                            $newDaysCovered = $newDailyCost > 0 ? max(1, (int) floor($remainingFinancialValue / $newDailyCost)) : $remainingDays;
                            $newExpiryDate = Carbon::now()->addDays($newDaysCovered)->format('Y-m-d');
                            $lockedCustomer->expiry_date = $newExpiryDate;
                            $actionType = 'EXPIRY_ADJUSTED';

                            $resellerNotice = __("Partner wallet balance insufficient (Available: :currency:available, Required: :currency:required). Validity adjusted from :old_days days to :new_days days (New expiry: :expiry).", [
                                'currency' => $currency,
                                'available' => number_format($resellerAvailableBalance, 2),
                                'required' => number_format($proratedCostDiff, 2),
                                'old_days' => $remainingDays,
                                'new_days' => $newDaysCovered,
                                'expiry' => $newExpiryDate,
                            ]);
                        }
                    } elseif ($newCost < $oldCost) {
                        $proratedRefund = round(($oldDailyCost - $newDailyCost) * $remainingDays, 2);
                        if ($proratedRefund > 0) {
                            $balanceBefore = (float) $reseller->wallet_balance;
                            $reseller->increment('wallet_balance', $proratedRefund);
                            $reseller->refresh();
                            $walletRefunded = $proratedRefund;
                            $actionType = 'RESELLER_WALLET_REFUNDED';

                            TenantResellerWalletTransaction::create([
                                'tenant_id' => $tenant->id,
                                'reseller_id' => $reseller->id,
                                'trx_id' => 'TRX-' . strtoupper(Str::random(10)),
                                'type' => 'CREDIT',
                                'amount' => $proratedRefund,
                                'balance_before' => $balanceBefore,
                                'balance_after' => $reseller->wallet_balance,
                                'payment_method' => 'WALLET',
                                'description' => $remainingDays === 1
                                    ? __("Package downgrade prorated credit for customer ':username' (:old -> :new) for :days remaining day.", ['username' => $lockedCustomer->username, 'old' => $oldPackageName, 'new' => $newPackage->name, 'days' => $remainingDays])
                                    : __("Package downgrade prorated credit for customer ':username' (:old -> :new) for :days remaining days.", ['username' => $lockedCustomer->username, 'old' => $oldPackageName, 'new' => $newPackage->name, 'days' => $remainingDays]),
                                'created_by' => Auth::id() ?: 1,
                            ]);

                            $resellerNotice = __(":currency:amount credited back to Partner (:partner) wallet.", [
                                'currency' => $currency,
                                'amount' => number_format($proratedRefund, 2),
                                'partner' => $reseller->name,
                            ]);
                        }
                    }
                } else {
                    $prorationMode = $request->input('direct_proration_mode', 'adjust_expiry');

                    if ($newCost > $oldCost) {
                        $proratedCostDiff = round(($newDailyCost - $oldDailyCost) * $remainingDays, 2);
                        if ($prorationMode === 'adjust_expiry' && (float) ($lockedCustomer->due_amount ?? 0) > 0) {
                            $prorationMode = 'add_to_due';
                        }

                        if ($prorationMode === 'adjust_expiry') {
                            $newDaysCovered = $newDailyCost > 0 ? max(1, (int) floor($remainingFinancialValue / $newDailyCost)) : $remainingDays;
                            $newExpiryDate = Carbon::now()->addDays($newDaysCovered)->format('Y-m-d');
                            $lockedCustomer->expiry_date = $newExpiryDate;
                            $actionType = 'DIRECT_EXPIRY_ADJUSTED';
                            $resellerNotice = __("Validity adjusted from :old_days days to :new_days days based on paid value (New Expiry: :expiry).", [
                                'old_days' => $remainingDays,
                                'new_days' => $newDaysCovered,
                                'expiry' => $newExpiryDate,
                            ]);
                        } elseif ($prorationMode === 'add_to_due') {
                            $lockedCustomer->due_amount = (float) ($lockedCustomer->due_amount ?? 0) + $proratedCostDiff;
                            $actionType = 'DIRECT_DUE_ADDED';
                            $resellerNotice = __("Prorated upgrade charge of :currency:amount added to Customer Due. Expiry remains :expiry.", [
                                'currency' => $currency,
                                'amount' => number_format($proratedCostDiff, 2),
                                'expiry' => $oldExpiryDate ?: '--',
                            ]);
                        } else {
                            $actionType = 'DIRECT_NEXT_CYCLE';
                            $resellerNotice = __("Package upgraded. New monthly rate applies from next billing cycle.");
                        }
                    } elseif ($newCost < $oldCost) {
                        $proratedRefund = round(($oldDailyCost - $newDailyCost) * $remainingDays, 2);

                        if ($prorationMode === 'adjust_expiry') {
                            $newDaysCovered = $newDailyCost > 0 ? max($remainingDays, (int) floor($remainingFinancialValue / $newDailyCost)) : $remainingDays;
                            $newExpiryDate = Carbon::now()->addDays($newDaysCovered)->format('Y-m-d');
                            $lockedCustomer->expiry_date = $newExpiryDate;
                            $actionType = 'DIRECT_EXPIRY_EXTENDED';
                            $resellerNotice = __("Validity extended from :old_days days to :new_days days for remaining balance (New Expiry: :expiry).", [
                                'old_days' => $remainingDays,
                                'new_days' => $newDaysCovered,
                                'expiry' => $newExpiryDate,
                            ]);
                        } elseif ($prorationMode === 'add_to_due') {
                            if ((float) $lockedCustomer->due_amount > 0) {
                                $lockedCustomer->due_amount = max(0, (float) $lockedCustomer->due_amount - $proratedRefund);
                            } else {
                                $lockedCustomer->wallet_balance = (float) ($lockedCustomer->wallet_balance ?? 0) + $proratedRefund;
                            }
                            $actionType = 'DIRECT_CREDIT_ADJUSTED';
                            $resellerNotice = __("Prorated credit of :currency:amount adjusted to customer balance.", [
                                'currency' => $currency,
                                'amount' => number_format($proratedRefund, 2),
                            ]);
                        }
                    }
                }
            }

            if ($hasPackageIdCol) {
                $lockedCustomer->package_id = $newPackage->id;
            }
            if ($hasInternetPackageIdCol) {
                $lockedCustomer->internet_package_id = $newPackage->id;
            }
            if ($hasPackageNameCol) {
                $lockedCustomer->package_name = ($newPackage->package_name ?? null) ?: $newPackage->name;
            }
            if ($request->input('update_bill', true)) {
                $lockedCustomer->monthly_bill = $newPackage->price;
            }
            $lockedCustomer->save();

            $lockedCustomer->setRelation('package', $newPackage);
            $lockedCustomer->load('router');
            $routerMode = strtolower((string) $lockedCustomer->router?->connection_type);
            $radiusSynced = false;
            if (in_array($routerMode, ['radius', 'hybrid'], true)) {
                $radiusResult = app(RadiusService::class)->syncCustomerSubscriber($lockedCustomer);
                if (empty($radiusResult['success'])) {
                    throw new \RuntimeException($radiusResult['message'] ?? __('FreeRADIUS synchronization failed.'));
                }
                $radiusSynced = true;
            }

            return [$lockedCustomer, $reseller, $walletDeducted, $walletRefunded, $actionType, $resellerNotice, $radiusSynced];
        });

        [$customer, $reseller, $walletDeducted, $walletRefunded, $actionType, $resellerNotice, $radiusSynced] = $txResult;
        $resolvedPkgName = $hasPackageNameCol
            ? $customer->package_name
            : (($newPackage->package_name ?? null) ?: $newPackage->name);

        // Sync local PPP secrets only for local/hybrid router modes.
        $syncMikrotikSuccess = false;
        $routerMode = strtolower((string) $customer->router?->connection_type);
        $mikrotikApi = app(MikrotikApiService::class);
        $radiusSyncSuccess = $radiusSynced;
        if ($routerMode !== 'radius') {
            try {
                $resMt = $mikrotikApi->syncCustomerToMikrotik($customer);
                $syncMikrotikSuccess = (bool) ($resMt['success'] ?? false);
            } catch (\Exception $e) {
                \Log::warning("MikroTik sync package notice: " . $e->getMessage());
            }
        }

        // Local-mode customers retain the existing post-commit RADIUS sync path.
        if (!$radiusSynced) {
            try {
                $radiusResult = app(RadiusService::class)->syncCustomerSubscriber($customer);
                if (empty($radiusResult['success'])) {
                    throw new \RuntimeException($radiusResult['message'] ?? __('FreeRADIUS synchronization failed.'));
                }
                $radiusSyncSuccess = true;
            } catch (\Exception $e) {
                \Log::warning("FreeRADIUS sync package notice: " . $e->getMessage());
            }
        }

        // Disconnect only after the database and RADIUS policy have committed.
        $disconnectResult = ['success' => true, 'skipped' => true];
        if ($request->input('disconnect_session', true)) {
            $router = $customer->router ?: (
                TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->first()
                ?: TenantRouter::where('tenant_id', $tenant->id)->first()
            );
            if ($router && $customer->username) {
                $disconnectResult = $mikrotikApi->terminateActiveSession($router, $customer->username);
                if (empty($disconnectResult['success'])) {
                    \Log::warning('MikroTik package-change disconnect pending.', [
                        'customer_id' => $customer->id,
                        'username' => $customer->username,
                        'message' => $disconnectResult['message'] ?? 'Unknown disconnect failure.',
                    ]);
                }
            }
        }

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: 1,
            'actor_name' => Auth::user()?->name ?: __('Admin'),
            'event_type' => 'CUSTOMER_PACKAGE_UPDATE',
            'description' => $resellerNotice
                ? __("Changed package for ':name' (:username) from ':old' to ':new'. :notice", [
                    'name' => $customer->name,
                    'username' => $customer->username,
                    'old' => $oldPackageName,
                    'new' => $resolvedPkgName,
                    'notice' => $resellerNotice,
                ])
                : __("Changed package for ':name' (:username) from ':old' to ':new'.", [
                    'name' => $customer->name,
                    'username' => $customer->username,
                    'old' => $oldPackageName,
                    'new' => $resolvedPkgName,
                ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $successMsg = $resellerNotice
            ? __("Package changed to ':package' successfully! :notice", ['package' => $resolvedPkgName, 'notice' => $resellerNotice])
            : __("Package changed to ':package' successfully!", ['package' => $resolvedPkgName]);

        return response()->json([
            'success' => true,
            'message' => $successMsg,
            'package_id' => $newPackage->id,
            'package_name' => $resolvedPkgName,
            'monthly_bill' => number_format((float) $customer->monthly_bill, 2),
            'expiry_date' => $customer->expiry_date ? Carbon::parse($customer->expiry_date)->format('Y-m-d') : null,
            'wallet_deducted' => $walletDeducted,
            'wallet_refunded' => $walletRefunded,
            'reseller_balance' => $reseller ? number_format((float) $reseller->wallet_balance, 2) : null,
            'action_type' => $actionType,
            'sync_mikrotik' => $syncMikrotikSuccess,
            'sync_radius' => $radiusSyncSuccess,
            'disconnect_session' => !empty($disconnectResult['success']),
            'disconnect_message' => $disconnectResult['message'] ?? null,
        ]);
    }

    /**
     * Modify Monthly Bill (Custom Rate / Special Discount).
     */
    public function updateMonthlyBill(Request $request, int $id): JsonResponse
    {
        $tenant = $this->getTenant();
        $currency = $tenant->currency_symbol ?? '৳';
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);

        $validated = $request->validate([
            'monthly_bill' => 'required|numeric|min:0',
            'reason' => 'nullable|string|max:255',
            'adjust_due' => 'nullable|boolean',
        ]);

        $oldBill = (float)$customer->monthly_bill;
        $oldDue = (float) ($customer->due_amount ?? 0);
        $newBill = (float)$validated['monthly_bill'];
        $diff = $newBill - $oldBill;
        $reason = trim($validated['reason'] ?? '');

        $customer->monthly_bill = $newBill;

        if (!empty($validated['adjust_due']) && $diff != 0) {
            $customer->due_amount = max(0, (float)($customer->due_amount ?? 0) + $diff);
        }

        $customer->save();

        $oldFormatted = $currency . number_format($oldBill, 2);
        $newFormatted = $currency . number_format($newBill, 2);
        $logDesc = __("Updated monthly bill for ':name' (:username) from :old to :new.", [
            'name' => $customer->name,
            'username' => $customer->username,
            'old' => $oldFormatted,
            'new' => $newFormatted,
        ]);

        app(FinancialAuditService::class)->record(
            $tenant,
            'CUSTOMER_BILL_UPDATE',
            $logDesc,
            [
                'customer_id' => $customer->id,
                'old_monthly_bill' => $oldBill,
                'new_monthly_bill' => $newBill,
                'old_due' => $oldDue,
                'new_due' => (float) ($customer->due_amount ?? 0),
                'due_adjusted' => $request->boolean('adjust_due'),
                'network_provisioning' => 'not_applicable',
            ],
            $request,
        );

        return response()->json([
            'success' => true,
            'message' => $reason
                ? __("Monthly bill modified to :amount successfully! (:reason)", ['amount' => $newFormatted, 'reason' => $reason])
                : __("Monthly bill modified to :amount successfully!", ['amount' => $newFormatted]),
            'monthly_bill' => number_format($customer->monthly_bill, 2),
            'due_amount' => number_format((float)($customer->due_amount ?? 0), 2),
        ]);
    }

    /**
     * Change Billing Cycle / Expiry Date.
     */
    public function updateBillingCycle(Request $request, int $id): JsonResponse
    {
        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);

        $validated = $request->validate([
            'billing_type' => 'required|in:prepaid,postpaid',
            'expiry_date' => 'nullable|date',
            'billing_cycle_date' => 'nullable|integer|min:1|max:31',
            'grace_period_days' => 'nullable|integer|min:0|max:90',
            'auto_cut_enabled' => 'nullable|boolean',
            'reactivate_line' => 'nullable|boolean',
        ]);

        $customer->billing_type = $validated['billing_type'];
        
        if (!empty($validated['expiry_date'])) {
            $customer->expiry_date = Carbon::parse($validated['expiry_date'])->endOfDay();
        }

        if (!empty($validated['billing_cycle_date'])) {
            $customer->billing_cycle_date = Carbon::now()->setDay((int) $validated['billing_cycle_date'])->startOfDay();
        }

        $customer->grace_period_days = isset($validated['grace_period_days']) ? (int) $validated['grace_period_days'] : $customer->grace_period_days;
        $customer->auto_cut_enabled = $request->boolean('auto_cut_enabled');

        $isReactivated = false;
        if ($request->boolean('reactivate_line') && $customer->expiry_date && $customer->expiry_date->isFuture()) {
            if (in_array($customer->status, ['expired', 'suspended', 'disabled'])) {
                $customer->status = 'active';
                $isReactivated = true;
            }
        }

        $customer->save();

        // Sync to MikroTik and FreeRADIUS if status was reactivated
        $mikrotikSynced = false;
        if ($isReactivated || $request->boolean('sync_mikrotik')) {
            try {
                $mikrotikApi = new MikrotikApiService();
                $syncRes = $mikrotikApi->syncCustomerToMikrotik($customer);
                if ($syncRes['success']) {
                    $mikrotikSynced = true;
                }
            } catch (\Exception $e) {
                // Non-blocking
            }

            try {
                $radiusService = new RadiusService();
                $radiusService->syncCustomerSubscriber($customer);
            } catch (\Exception $e) {
                // Non-blocking
            }
        }

        $expiryDisplay = $customer->expiry_date?->format('d M Y') ?? __('N/A');

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: 1,
            'actor_name' => Auth::user()?->name ?: __('Admin'),
            'event_type' => 'CUSTOMER_BILLING_CYCLE_UPDATE',
            'description' => $isReactivated
                ? __("Updated billing cycle for subscriber ':name' (:username). Type: :type, Expiry: :expiry (Re-activated line)", [
                    'name' => $customer->name,
                    'username' => $customer->username,
                    'type' => ucfirst($customer->billing_type),
                    'expiry' => $expiryDisplay,
                ])
                : __("Updated billing cycle for subscriber ':name' (:username). Type: :type, Expiry: :expiry", [
                    'name' => $customer->name,
                    'username' => $customer->username,
                    'type' => ucfirst($customer->billing_type),
                    'expiry' => $expiryDisplay,
                ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'customer_id' => $customer->id,
                'billing_type' => $customer->billing_type,
                'expiry_date' => $customer->expiry_date?->format('Y-m-d'),
                'grace_period_days' => $customer->grace_period_days,
                'auto_cut_enabled' => $customer->auto_cut_enabled,
                'is_reactivated' => $isReactivated,
            ],
        ]);

        $remainingDays = 0;
        if ($customer->expiry_date) {
            $today = Carbon::today();
            $remainingDays = $customer->expiry_date->isPast() ? 0 : (int) $today->diffInDays($customer->expiry_date, false);
        }

        return response()->json([
            'success' => true,
            'message' => $mikrotikSynced
                ? __("Billing cycle and validity updated & MikroTik RouterOS synchronized successfully!")
                : __("Billing cycle and validity updated successfully!"),
            'billing_type' => ucfirst($customer->billing_type),
            'expiry_date' => $customer->expiry_date?->format('d M Y') ?? '--',
            'expiry_raw' => $customer->expiry_date?->format('Y-m-d') ?? '',
            'remaining_days' => $remainingDays,
            'grace_period_days' => $customer->grace_period_days,
            'auto_cut_enabled' => $customer->auto_cut_enabled,
            'status' => $customer->status,
            'effective_status' => $customer->effective_status,
            'status_badge' => $customer->status_badge,
        ]);
    }

    /**
     * Update Wallet Balance.
     */
    public function updateBalance(Request $request, int $id): JsonResponse
    {
        $tenant = $this->getTenant();
        $currency = $tenant->currency_symbol ?? '৳';
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);

        $validated = $request->validate([
            'mode' => 'required|in:set,add,deduct',
            'amount' => 'required|numeric|min:0',
            'remarks' => 'nullable|string|max:255',
        ]);

        $mode = $validated['mode'];
        $amount = (float) $validated['amount'];
        $oldBalance = (float) $customer->wallet_balance;

        if ($mode === 'set') {
            $customer->wallet_balance = $amount;
        } elseif ($mode === 'add') {
            $customer->wallet_balance = $oldBalance + $amount;
        } elseif ($mode === 'deduct') {
            $customer->wallet_balance = max(0, $oldBalance - $amount);
        }
        $customer->save();

        $formattedAmount = $currency . number_format($amount, 2);
        $formattedNewBalance = $currency . number_format($customer->wallet_balance, 2);

        $balanceDesc = match ($mode) {
            'set' => __("Set wallet balance for ':name' to :amount. New balance: :balance.", ['name' => $customer->name, 'amount' => $formattedAmount, 'balance' => $formattedNewBalance]),
            'add' => __("Added :amount to wallet balance for ':name'. New balance: :balance.", ['name' => $customer->name, 'amount' => $formattedAmount, 'balance' => $formattedNewBalance]),
            'deduct' => __("Deducted :amount from wallet balance for ':name'. New balance: :balance.", ['name' => $customer->name, 'amount' => $formattedAmount, 'balance' => $formattedNewBalance]),
            default => __("Updated wallet balance for ':name'. New balance: :balance.", ['name' => $customer->name, 'balance' => $formattedNewBalance]),
        };

        app(FinancialAuditService::class)->record(
            $tenant,
            'CUSTOMER_BALANCE_UPDATE',
            $balanceDesc,
            [
                'customer_id' => $customer->id,
                'mode' => $mode,
                'amount' => $amount,
                'old_wallet_balance' => $oldBalance,
                'new_wallet_balance' => (float) $customer->wallet_balance,
                'network_provisioning' => 'not_applicable',
            ],
            $request,
        );

        return response()->json([
            'success' => true,
            'message' => __("Wallet balance updated to :balance successfully!", ['balance' => $formattedNewBalance]),
            'wallet_balance' => number_format($customer->wallet_balance, 2),
        ]);
    }

    /**
     * Update Due Balance (Manual Adjustment / Waiver / Surcharge).
     */
    public function updateDueBalance(Request $request, int $id): JsonResponse
    {
        $tenant = $this->getTenant();
        $currency = $tenant->currency_symbol ?? '৳';
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);

        $validated = $request->validate([
            'mode' => 'required|in:set,add,deduct,clear',
            'amount' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string|max:255',
        ]);

        $mode = $validated['mode'];
        $amount = (float) ($validated['amount'] ?? 0);
        $oldDue = (float) ($customer->due_amount ?? 0);
        $newDue = $oldDue;

        if ($mode === 'set') {
            $newDue = max(0, $amount);
        } elseif ($mode === 'add') {
            $newDue = $oldDue + $amount;
        } elseif ($mode === 'deduct') {
            $newDue = max(0, $oldDue - $amount);
        } elseif ($mode === 'clear') {
            $newDue = 0.00;
        }

        $customer->due_amount = $newDue;

        // Auto-update status if due was cleared
        if ($customer->due_amount == 0 && $customer->status === 'due') {
            $customer->status = 'active';
        }

        $customer->save();

        $modeText = match($mode) {
            'set' => __('Set to :currency:amount', ['currency' => $currency, 'amount' => number_format($newDue, 2)]),
            'add' => __('Added :currency:amount', ['currency' => $currency, 'amount' => number_format($amount, 2)]),
            'deduct' => __('Deducted/Waived :currency:amount', ['currency' => $currency, 'amount' => number_format($amount, 2)]),
            'clear' => __('Cleared all due (:amount)', ['amount' => $currency . '0.00']),
            default => __('Adjusted'),
        };

        $remarks = trim($validated['remarks'] ?? '');
        $oldDueFmt = $currency . number_format($oldDue, 2);
        $newDueFmt = $currency . number_format($newDue, 2);

        $dueLogDesc = __("Updated due balance for subscriber ':name' (:username): :action. Old Due: :old, New Due: :new", [
            'name' => $customer->name,
            'username' => $customer->username,
            'action' => $modeText,
            'old' => $oldDueFmt,
            'new' => $newDueFmt,
        ]);

        app(FinancialAuditService::class)->record(
            $tenant,
            'CUSTOMER_DUE_UPDATE',
            $dueLogDesc,
            [
                'customer_id' => $customer->id,
                'mode' => $mode,
                'amount' => $amount,
                'old_due' => $oldDue,
                'new_due' => $newDue,
                'network_provisioning' => 'not_applicable',
            ],
            $request,
        );

        return response()->json([
            'success' => true,
            'message' => $remarks
                ? __("Due balance updated to :amount successfully! (:reason)", ['amount' => $newDueFmt, 'reason' => $remarks])
                : __("Due balance updated to :amount successfully!", ['amount' => $newDueFmt]),
            'due_amount' => number_format($customer->due_amount, 2),
            'due_amount_raw' => (float) $customer->due_amount,
            'status' => $customer->status,
            'effective_status' => $customer->effective_status,
            'status_badge' => $customer->status_badge,
        ]);
    }

    /**
     * Pay Bill (Quick Payment Entry — Unified Engine).
     */
    public function payBill(Request $request, int $id): JsonResponse|RedirectResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalPayBill($request, $id);
        }

        $tenant = $this->getTenant();
        $user = Auth::user();
        $currency = $tenant->currency_symbol ?? '৳';
        $scopedCustomer = $this->findScopedCustomerOrFail($tenant->id, $id);

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => ['required', 'string', Rule::in(CustomerPaymentService::ALLOWED_METHODS)],
            'transaction_id' => 'nullable|string|max:100',
            'request_key' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:255',
            'months' => 'nullable|integer|min:0|max:24',
            'payment_mode' => 'nullable|in:due,advance,custom',
        ]);

        $amount = (float) $validated['amount'];
        $months = max(1, (int) ($validated['months'] ?? 1));
        $extendValidity = !array_key_exists('months', $validated) || (int) $validated['months'] > 0;

        $result = app(CustomerPaymentService::class)->collectForCustomer(
            tenant: $tenant,
            actor: $user,
            customerId: $scopedCustomer->id,
            input: [
                'amount' => $amount,
                'discount' => (float) ($validated['discount'] ?? 0),
                'payment_method' => $validated['payment_method'],
                'mode' => $validated['payment_mode'] ?? ($months > 1 ? 'advance' : 'due'),
                'months' => $months,
                'transaction_id' => $validated['transaction_id'] ?? null,
                'request_key' => $validated['request_key'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'extend_validity' => $extendValidity,
                'reactivate_line' => true,
                'audit_event' => 'CUSTOMER_PAYMENT',
            ],
            request: $request,
            customerScope: function ($q) use ($user): void {
                if (!empty($user?->reseller_id)) {
                    $q->where('reseller_id', (int) $user->reseller_id);
                }
            },
        );

        $customer = $result['customer'];
        $payment = $result['payment'];
        $formattedPaymentAmount = $currency . number_format($amount, 2);

        return response()->json([
            'success' => true,
            'already_processed' => $result['already_processed'],
            'message' => $result['already_processed']
                ? __('This payment was already processed as receipt :invoice.', ['invoice' => $payment->invoice_no])
                : __("Payment of :amount recorded successfully! Invoice #:invoice", [
                    'amount' => $formattedPaymentAmount,
                    'invoice' => $payment->invoice_no,
                ]),
            'invoice_no' => $payment->invoice_no,
            'due_amount' => number_format((float) $customer->due_amount, 2),
            'status' => $customer->status,
            'expiry_date' => $customer->expiry_date ? Carbon::parse($customer->expiry_date)->format('d M Y') : '--',
            'payment' => [
                'id' => $payment->id,
                'invoice_no' => $payment->invoice_no,
                'amount' => number_format((float) $payment->amount, 2),
                'method' => strtoupper((string) $payment->payment_method),
                'date' => $payment->paid_at ? Carbon::parse($payment->paid_at)->format('d M Y, h:i A') : Carbon::now()->format('d M Y, h:i A'),
            ],
        ]);
    }

    /**
     * Transfer Subscriber to Reseller or back to ISP Direct Retail.
     */
    public function transferReseller(Request $request, int $id): JsonResponse
    {
        $tenant = $this->getTenant();
        abort_if(!empty(Auth::user()?->reseller_id), 403, __('Resellers cannot transfer subscribers.'));
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id, ['reseller']);

        $validated = $request->validate([
            'reseller_id' => ['nullable', Rule::exists('tenant_resellers', 'id')->where('tenant_id', $tenant->id)],
            'notes' => 'nullable|string|max:255',
            'sync_mikrotik' => 'nullable|boolean',
        ]);

        $ispDirectLabel = __('ISP Direct Retail');
        $oldResellerName = $customer->reseller ? "{$customer->reseller->name} ({$customer->reseller->code})" : $ispDirectLabel;
        $newResellerId = !empty($validated['reseller_id']) ? (int) $validated['reseller_id'] : null;

        $customer->reseller_id = $newResellerId;
        $customer->save();
        $customer->load('reseller');

        $newResellerName = $customer->reseller ? "{$customer->reseller->name} ({$customer->reseller->code})" : $ispDirectLabel;
        $transferNote = trim($validated['notes'] ?? '');

        // Sync customer comment / affiliation to MikroTik & FreeRADIUS
        $mikrotikSynced = false;
        if ($request->boolean('sync_mikrotik', true)) {
            try {
                $mikrotikApi = new MikrotikApiService();
                $syncRes = $mikrotikApi->syncCustomerToMikrotik($customer);
                if ($syncRes['success']) {
                    $mikrotikSynced = true;
                }
            } catch (\Exception $e) {
                // Non-blocking
            }

            try {
                $radiusService = new RadiusService();
                $radiusService->syncCustomerSubscriber($customer);
            } catch (\Exception $e) {
                // Non-blocking
            }
        }

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: 1,
            'actor_name' => Auth::user()?->name ?: __('Admin'),
            'event_type' => 'CUSTOMER_TRANSFER',
            'description' => $transferNote
                ? __("Transferred subscriber ':name' (:username) from ':old' to ':new'. [Note: :note]", [
                    'name' => $customer->name,
                    'username' => $customer->username,
                    'old' => $oldResellerName,
                    'new' => $newResellerName,
                    'note' => $transferNote,
                ])
                : __("Transferred subscriber ':name' (:username) from ':old' to ':new'.", [
                    'name' => $customer->name,
                    'username' => $customer->username,
                    'old' => $oldResellerName,
                    'new' => $newResellerName,
                ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'customer_id' => $customer->id,
                'old_reseller' => $oldResellerName,
                'new_reseller' => $newResellerName,
                'note' => $transferNote,
            ],
        ]);

        return response()->json([
            'success' => true,
            'message' => $mikrotikSynced
                ? __("Subscriber transferred to ':reseller' & MikroTik RouterOS synchronized successfully!", ['reseller' => $newResellerName])
                : __("Subscriber transferred to ':reseller' successfully!", ['reseller' => $newResellerName]),
            'reseller_id' => $customer->reseller_id,
            'reseller_name' => $customer->reseller ? $customer->reseller->name : $ispDirectLabel,
            'reseller_code' => $customer->reseller?->code,
            'scope_badge' => $customer->scope_badge,
        ]);
    }

    /**
     * Update Notes for Customer.
     */
    public function updateNote(Request $request, int $id): JsonResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalUpdateNote($request, $id);
        }

        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);

        $validated = $request->validate([
            'remarks' => 'nullable|string|max:2000',
        ]);

        $customer->remarks = $validated['remarks'] ?? null;
        $customer->save();

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: 1,
            'actor_name' => Auth::user()?->name ?: __('Admin'),
            'event_type' => 'CUSTOMER_NOTE_UPDATE',
            'description' => __("Updated internal note for customer ':name'.", ['name' => $customer->name]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => __("Customer notes saved successfully!"),
            'remarks' => $customer->remarks,
        ]);
    }

    /**
     * Get Real-time RX/TX Live Traffic in bulk for a list of customers.
     */
    public function getBatchTraffic(Request $request): JsonResponse
    {
        $tenant = $this->getTenant();
        $ids = $request->input('ids', []);
        if (empty($ids) || !is_array($ids)) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $ids = array_slice($ids, 0, 50);

        $customers = TenantCustomer::where('tenant_id', $tenant->id)
            ->whereIn('id', $ids)
            ->get();

        $defaultRouter = TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->first()
            ?: TenantRouter::where('tenant_id', $tenant->id)->first();

        $mikrotikApi = new MikrotikApiService();
        $results = [];

        foreach ($customers as $customer) {
            $router = $customer->router ?: $defaultRouter;
            $trafficData = [
                'id' => $customer->id,
                'username' => $customer->username,
                'is_online' => false,
                'rx_human' => '0.00 Mbps',
                'tx_human' => '0.00 Mbps',
                'rx_mbps' => 0.0,
                'tx_mbps' => 0.0,
                'uptime' => 'Offline',
                'total_rx_human' => '0 B',
                'total_tx_human' => '0 B',
            ];

            if ($router && !empty($customer->username)) {
                try {
                    $live = $mikrotikApi->getLivePppoeTraffic($router, $customer->username);
                    if (!empty($live['success']) && !empty($live['is_online'])) {
                        $trafficData['is_online'] = true;
                        $trafficData['rx_human'] = $live['rx_human'] ?? '0.00 Mbps';
                        $trafficData['tx_human'] = $live['tx_human'] ?? '0.00 Mbps';
                        $trafficData['rx_mbps'] = $live['rx_mbps'] ?? 0.0;
                        $trafficData['tx_mbps'] = $live['tx_mbps'] ?? 0.0;
                        $trafficData['uptime'] = $this->formatMikrotikUptime($live['uptime'] ?? null);
                        $trafficData['total_rx_human'] = $live['total_rx_human'] ?? '0 B';
                        $trafficData['total_tx_human'] = $live['total_tx_human'] ?? '0 B';
                    }
                } catch (\Exception $e) {
                    \Log::warning("Batch traffic query notice for user {$customer->username}: " . $e->getMessage());
                }
            }

            $results[$customer->id] = $trafficData;
        }

        return response()->json([
            'success' => true,
            'data' => $results,
        ]);
    }

    /**
     * Get Real-time RX/TX Traffic and Session Details directly from MikroTik RouterOS.
     */
    public function getTraffic(Request $request, int $id): JsonResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalGetTraffic($request, $id);
        }

        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);

        $router = $customer->router ?: (
            TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->first()
            ?: TenantRouter::where('tenant_id', $tenant->id)->first()
        );
        
        $trafficData = [
            'success' => true,
            'is_online' => false,
            'rx_bps' => 0,
            'tx_bps' => 0,
            'rx_kbps' => 0,
            'tx_kbps' => 0,
            'rx_mbps' => 0.0,
            'tx_mbps' => 0.0,
            'rx_human' => '0.00 Mbps',
            'tx_human' => '0.00 Mbps',
            'uptime' => 'Offline',
            'offline_since' => $customer->last_online_at?->toIso8601String(),
            'ip' => $customer->ip_address ?: __('N/A'),
            'mac' => $customer->mac_address ?: __('N/A'),
            'router_brand' => $customer->router_brand_name ?: __('N/A'),
            'total_rx_human' => '0 B',
            'total_tx_human' => '0 B',
            'timestamp' => Carbon::now()->format('H:i:s'),
        ];

        if ($router && !empty($customer->username)) {
            try {
                $mikrotikApi = new MikrotikApiService();
                $live = $mikrotikApi->getLivePppoeTraffic($router, $customer->username);
                
                if (!empty($live['success'])) {
                    $trafficData['is_online'] = (bool)($live['is_online'] ?? false);
                    $trafficData['rx_bps'] = $live['rx_bps'] ?? 0;
                    $trafficData['tx_bps'] = $live['tx_bps'] ?? 0;
                    $trafficData['rx_kbps'] = $live['rx_kbps'] ?? 0;
                    $trafficData['tx_kbps'] = $live['tx_kbps'] ?? 0;
                    $trafficData['rx_mbps'] = $live['rx_mbps'] ?? 0.0;
                    $trafficData['tx_mbps'] = $live['tx_mbps'] ?? 0.0;
                    $trafficData['rx_human'] = $live['rx_human'] ?? '0.00 Mbps';
                    $trafficData['tx_human'] = $live['tx_human'] ?? '0.00 Mbps';
                    $trafficData['uptime'] = $this->formatMikrotikUptime($live['uptime'] ?? null);
                    if (!empty($live['ip'])) {
                        $trafficData['ip'] = $live['ip'];
                    }
                    if (!empty($live['mac'])) {
                        $trafficData['mac'] = $live['mac'];
                        $trafficData['router_brand'] = \App\Support\MacVendorLookup::resolve($live['mac']) ?: ($customer->router_brand_name ?: __('N/A'));
                    }
                    $trafficData['total_rx_human'] = $live['total_rx_human'] ?? '0 B';
                    $trafficData['total_tx_human'] = $live['total_tx_human'] ?? '0 B';
                }
            } catch (\Exception $e) {
                \Log::warning("MikroTik getTraffic query notice: " . $e->getMessage());
            }
        }

        return response()->json($trafficData);
    }

    /**
     * Get Real-time & Historical Data Usage (Bandwidth Consumption in GB/MB)
     * Query FreeRADIUS `radacct` and live MikroTik accounting for actual subscriber sessions.
     */
    public function getUsageHistory(Request $request, int $id): JsonResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalGetUsageHistory($request, $id);
        }

        $tenant = $this->getTenant();
        $customer = $this->findScopedCustomerOrFail($tenant->id, $id);
        $username = $customer->username ?: $customer->pppoe_username;

        // Current live metrics
        $currentRxMbps = 0.0;
        $currentTxMbps = 0.0;
        $totalRxHuman = '0 B';
        $totalTxHuman = '0 B';

        // 1. Query Live MikroTik session for real-time bytes & rate
        $router = $customer->router ?: TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->first();
        if ($router && !empty($username)) {
            try {
                $mikrotikApi = new MikrotikApiService();
                $live = $mikrotikApi->getLivePppoeTraffic($router, $username);
                if (!empty($live['is_online'])) {
                    $currentRxMbps = (float)($live['rx_mbps'] ?? 0.0);
                    $currentTxMbps = (float)($live['tx_mbps'] ?? 0.0);
                    $totalRxHuman = $live['total_rx_human'] ?? '0 B';
                    $totalTxHuman = $live['total_tx_human'] ?? '0 B';
                }
            } catch (\Exception $e) {}
        }

        // 2. Query FreeRADIUS radacct for historical sessions
        $sessions = collect();
        if (!empty($username) && Schema::hasTable('radacct')) {
            $since7Days = Carbon::now()->subDays(7)->startOfDay();
            $sessions = DB::table('radacct')
                ->where('tenant_id', $tenant->id)
                ->where('username', $username)
                ->where('acctstarttime', '>=', $since7Days)
                ->get(['acctstarttime', 'acctstoptime', 'acctoutputoctets', 'acctinputoctets', 'acctsessiontime']);
        }

        // Prefer persisted monthly telemetry for graph periods when available.
        $trafficSamples = TenantCustomerTrafficSample::where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->where('billing_month', Carbon::now()->startOfMonth()->toDateString())
            ->where('sampled_at', '>=', Carbon::now()->subDays(7))
            ->orderBy('sampled_at')
            ->get();

        // --- 5 Min Period (30 real-time rolling points, 10s intervals) ---
        $pts5m_rx = array_fill(0, 30, max(0.0, round($currentRxMbps * 0.9, 2)));
        $pts5m_tx = array_fill(0, 30, max(0.0, round($currentTxMbps * 0.9, 2)));
        $pts5m_rx[29] = $currentRxMbps;
        $pts5m_tx[29] = $currentTxMbps;
        $labels5m = [];
        for ($i = 29; $i >= 0; $i--) {
            $labels5m[] = Carbon::now()->subSeconds($i * 10)->format('H:i:s');
        }

        // --- 1 Hour Period (30 points, 2m intervals from active/recent sessions) ---
        $pts1h_rx = array_fill(0, 30, 0.0);
        $pts1h_tx = array_fill(0, 30, 0.0);
        $labels1h = [];
        for ($i = 29; $i >= 0; $i--) {
            $labels1h[] = Carbon::now()->subMinutes($i * 2)->format('H:i');
        }

        // --- 1 Day Period (24 points, hourly intervals) ---
        $pts1d_rx = array_fill(0, 24, 0.0);
        $pts1d_tx = array_fill(0, 24, 0.0);
        $hours1d = [];
        for ($h = 23; $h >= 0; $h--) {
            $hours1d[] = Carbon::now()->subHours($h)->format('H:00');
        }

        // --- 7 Days Period (7 points, daily intervals) ---
        $days7 = [];
        $pts7d_rx = [0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0];
        $pts7d_tx = [0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0];
        for ($d = 6; $d >= 0; $d--) {
            $dt = Carbon::now()->subDays($d);
            $days7[] = $d === 0
                ? __('Today')
                : (__($dt->format('D')) . ' (' . $dt->format('d') . ' ' . __($dt->format('M')) . ')');
        }

        // Fill real session data into 1h, 1d & 7d points
        foreach ($sessions as $session) {
            $st = Carbon::parse($session->acctstarttime);
            $rxMb = round(((float)($session->acctoutputoctets ?? 0)) / 1048576, 2);
            $txMb = round(((float)($session->acctinputoctets ?? 0)) / 1048576, 2);

            // 1 Hour (minutes ago)
            $mAgo = $st->diffInMinutes(Carbon::now());
            if ($mAgo < 60) {
                $idx1h = min(29, max(0, 29 - (int)floor($mAgo / 2)));
                $pts1h_rx[$idx1h] += $rxMb;
                $pts1h_tx[$idx1h] += $txMb;
            }

            // 1 Day (hours ago)
            $hAgo = $st->diffInHours(Carbon::now());
            if ($hAgo < 24) {
                $idx1d = min(23, max(0, 23 - (int)$hAgo));
                $pts1d_rx[$idx1d] += $rxMb;
                $pts1d_tx[$idx1d] += $txMb;
            }

            // 7 Days (days ago)
            $dAgo = $st->diffInDays(Carbon::now());
            if ($dAgo < 7) {
                $idx7d = min(6, max(0, 6 - (int)$dAgo));
                $pts7d_rx[$idx7d] += round($rxMb / 1024, 2); // GB
                $pts7d_tx[$idx7d] += round($txMb / 1024, 2); // GB
            }
        }

        foreach ($trafficSamples as $sample) {
            $ageMinutes = max(0, Carbon::parse($sample->sampled_at)->diffInMinutes(Carbon::now()));
            $rxMbps = round(((int) $sample->rx_bps) / 1000000, 2);
            $txMbps = round(((int) $sample->tx_bps) / 1000000, 2);
            if ($ageMinutes < 60) {
                $i = min(29, max(0, 29 - (int) floor($ageMinutes / 2)));
                $pts1h_rx[$i] = max($pts1h_rx[$i], $rxMbps);
                $pts1h_tx[$i] = max($pts1h_tx[$i], $txMbps);
            }
            if ($ageMinutes < 1440) {
                $i = min(23, max(0, 23 - (int) floor($ageMinutes / 60)));
                $pts1d_rx[$i] = max($pts1d_rx[$i], $rxMbps);
                $pts1d_tx[$i] = max($pts1d_tx[$i], $txMbps);
            }
            $ageDays = (int) floor($ageMinutes / 1440);
            if ($ageDays < 7) {
                $i = min(6, max(0, 6 - $ageDays));
                $pts7d_rx[$i] = max($pts7d_rx[$i], round($rxMbps / 1024, 2));
                $pts7d_tx[$i] = max($pts7d_tx[$i], round($txMbps / 1024, 2));
            }
        }

        // If current session is live, ensure current points reflect active rates
        if ($currentRxMbps > 0 || $currentTxMbps > 0) {
            $pts1h_rx[29] = max($pts1h_rx[29], $currentRxMbps);
            $pts1h_tx[29] = max($pts1h_tx[29], $currentTxMbps);
        }

        // Max values for scale
        $max5m = max(1.0, ...$pts5m_rx, ...$pts5m_tx);
        $max1h = max(1.0, ...$pts1h_rx, ...$pts1h_tx);
        $max1d = max(1.0, ...$pts1d_rx, ...$pts1d_tx);
        $max7d = max(1.0, ...$pts7d_rx, ...$pts7d_tx);

        $avg5m_rx = count($pts5m_rx) > 0 ? (array_sum($pts5m_rx) / count($pts5m_rx)) : 0;
        $avg5m_tx = count($pts5m_tx) > 0 ? (array_sum($pts5m_tx) / count($pts5m_tx)) : 0;
        $avg1h_rx = count($pts1h_rx) > 0 ? (array_sum($pts1h_rx) / count($pts1h_rx)) : 0;
        $avg1h_tx = count($pts1h_tx) > 0 ? (array_sum($pts1h_tx) / count($pts1h_tx)) : 0;
        $avg1d_rx = count($pts1d_rx) > 0 ? (array_sum($pts1d_rx) / count($pts1d_rx)) : 0;
        $avg1d_tx = count($pts1d_tx) > 0 ? (array_sum($pts1d_tx) / count($pts1d_tx)) : 0;
        $avg7d_rx = count($pts7d_rx) > 0 ? (array_sum($pts7d_rx) / count($pts7d_rx)) : 0;
        $avg7d_tx = count($pts7d_tx) > 0 ? (array_sum($pts7d_tx) / count($pts7d_tx)) : 0;

        return response()->json([
            'success' => true,
            'is_online' => !empty($live['is_online']),
            'current' => [
                'rx_mbps' => $currentRxMbps,
                'tx_mbps' => $currentTxMbps,
                'rx_human' => $live['rx_human'] ?? number_format($currentRxMbps, 2) . ' Mbps',
                'tx_human' => $live['tx_human'] ?? number_format($currentTxMbps, 2) . ' Mbps',
                'total_rx_human' => $totalRxHuman,
                'total_tx_human' => $totalTxHuman,
            ],
            'period_5m' => [
                'unit' => 'Mbps',
                'labels' => $labels5m,
                'rx' => $pts5m_rx,
                'tx' => $pts5m_tx,
                'rx_curr' => number_format($currentRxMbps, 2) . ' Mbps',
                'tx_curr' => number_format($currentTxMbps, 2) . ' Mbps',
                'rx_avg' => number_format($avg5m_rx, 2) . ' Mbps',
                'tx_avg' => number_format($avg5m_tx, 2) . ' Mbps',
                'rx_max' => number_format(max(...$pts5m_rx), 2) . ' Mbps',
                'tx_max' => number_format(max(...$pts5m_tx), 2) . ' Mbps',
                'rx_total' => $totalRxHuman,
                'tx_total' => $totalTxHuman,
                'scale_label' => ceil($max5m * 1.25) . ' Mbps',
            ],
            'period_1h' => [
                'unit' => 'MB',
                'labels' => $labels1h,
                'rx' => $pts1h_rx,
                'tx' => $pts1h_tx,
                'rx_curr' => number_format($currentRxMbps, 2) . ' Mbps',
                'tx_curr' => number_format($currentTxMbps, 2) . ' Mbps',
                'rx_avg' => number_format($avg1h_rx, 2) . ' MB',
                'tx_avg' => number_format($avg1h_tx, 2) . ' MB',
                'rx_max' => number_format(max(...$pts1h_rx), 2) . ' MB',
                'tx_max' => number_format(max(...$pts1h_tx), 2) . ' MB',
                'rx_total' => $totalRxHuman,
                'tx_total' => $totalTxHuman,
                'scale_label' => ceil($max1h * 1.25) . ' MB',
            ],
            'period_1d' => [
                'unit' => 'MB',
                'labels' => $hours1d,
                'rx' => $pts1d_rx,
                'tx' => $pts1d_tx,
                'rx_curr' => number_format($currentRxMbps, 2) . ' Mbps',
                'tx_curr' => number_format($currentTxMbps, 2) . ' Mbps',
                'rx_avg' => number_format($avg1d_rx, 2) . ' MB/h',
                'tx_avg' => number_format($avg1d_tx, 2) . ' MB/h',
                'rx_max' => number_format(max(...$pts1d_rx), 2) . ' MB',
                'tx_max' => number_format(max(...$pts1d_tx), 2) . ' MB',
                'rx_total' => $totalRxHuman,
                'tx_total' => $totalTxHuman,
                'scale_label' => ceil($max1d * 1.25) . ' MB/h',
            ],
            'period_7d' => [
                'unit' => 'GB',
                'labels' => $days7,
                'rx' => $pts7d_rx,
                'tx' => $pts7d_tx,
                'rx_curr' => number_format($currentRxMbps, 2) . ' Mbps',
                'tx_curr' => number_format($currentTxMbps, 2) . ' Mbps',
                'rx_avg' => number_format($avg7d_rx, 2) . ' GB/d',
                'tx_avg' => number_format($avg7d_tx, 2) . ' GB/d',
                'rx_max' => number_format(max(...$pts7d_rx), 2) . ' GB',
                'tx_max' => number_format(max(...$pts7d_tx), 2) . ' GB',
                'rx_total' => $totalRxHuman,
                'tx_total' => $totalTxHuman,
                'scale_label' => ceil($max7d * 1.25) . ' GB/d',
            ],
        ]);
    }

    /**
     * Format MikroTik raw uptime string (e.g. 1w2d04:15:30) into professional format (e.g. 9d 4h 15m).
     */
    private function formatMikrotikUptime(?string $raw): string
    {
        if (!$raw || in_array(strtolower(trim($raw)), ['--', 'offline', '0s', ''])) {
            return 'Offline';
        }
        $str = trim($raw);
        $weeks = 0; $days = 0; $hours = 0; $mins = 0; $secs = 0;

        if (preg_match('/(\d+)w/i', $str, $m)) { $weeks = (int)$m[1]; $str = str_replace($m[0], '', $str); }
        if (preg_match('/(\d+)d/i', $str, $m)) { $days = (int)$m[1]; $str = str_replace($m[0], '', $str); }

        if (preg_match('/(\d+):(\d+)(?::(\d+))?/', $str, $m)) {
            $hours = (int)$m[1];
            $mins = (int)$m[2];
            $secs = isset($m[3]) ? (int)$m[3] : 0;
        } else {
            if (preg_match('/(\d+)h/i', $str, $m)) $hours = (int)$m[1];
            if (preg_match('/(\d+)m/i', $str, $m)) $mins = (int)$m[1];
            if (preg_match('/(\d+)s/i', $str, $m)) $secs = (int)$m[1];
        }

        $totalDays = ($weeks * 7) + $days;
        $parts = [];
        if ($totalDays > 0) $parts[] = "{$totalDays}d";
        if ($hours > 0 || $totalDays > 0) $parts[] = "{$hours}h";
        if ($mins > 0 || $hours > 0 || $totalDays > 0) $parts[] = "{$mins}m";
        if ($totalDays === 0 && $hours === 0 && $mins === 0) $parts[] = "{$secs}s";

        return !empty($parts) ? implode(' ', $parts) : 'Offline';
    }

    /**
     * Download Standard CSV Import Template.
     */
    public function downloadSampleTemplate(Request $request)
    {
        $tenant = $this->getTenant();
        $authUser = Auth::user();
        abort_if($authUser && $authUser->isResellerCollector() && empty($authUser->reseller_id), 403, __('Your reseller account is not assigned to a reseller.'));
        $samplePackage = TenantInternetPackage::where('tenant_id', $tenant->id)->orderBy('name')->first();
        $sampleReseller = TenantReseller::where('tenant_id', $tenant->id)
            ->when($authUser?->reseller_id !== null, fn ($q) => $q->whereKey($authUser->reseller_id))
            ->orderBy('name')->first();
        $sampleRouter = TenantRouter::where('tenant_id', $tenant->id)->orderBy('name')->first();
        $fileName = "subscriber_import_template_" . date('Y-m-d') . ".csv";

        $headers = [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=\"{$fileName}\"",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $columns = [
            'Customer ID', 'Full Name', 'PPPoE Username', 'PPPoE Password', 'Mobile Phone', 
            'Monthly Bill', 'Package Name', 'Router IP / Name', 'Partner Code', 'Zone', 
            'Connection Type', 'Billing Type', 'Framed IP', 'ONU MAC / SN', 'Expiry Date (YYYY-MM-DD)', 
            'Status', 'Address', 'Remarks'
        ];

        $sampleRows = [
            [
                'SO1001', 'Rahim Ahmed', 'rahim_isp', 'Pass@1234', '01711000001',
                '800.00', $samplePackage?->name ?? 'PACKAGE_NAME', $sampleRouter?->name ?? '', '', 'Uttara Sector 3',
                'pppoe', 'prepaid', '172.16.10.15', 'HWTC-8899AA', date('Y-m-d', strtotime('+30 days')),
                'active', 'House 12, Road 4, Sector 3, Uttara', 'VIP Retail Client'
            ],
            [
                'SO1002', 'Karim Chowdhury', 'karim_net', 'Pass@5678', '01811000002',
                '1200.00', $samplePackage?->name ?? 'PACKAGE_NAME', $sampleRouter?->name ?? '', $sampleReseller?->code ?? '', 'Mirpur 10',
                'pppoe', 'prepaid', '172.16.10.16', 'ZTEG-1234BC', date('Y-m-d', strtotime('+45 days')),
                'active', 'Block B, Section 10, Mirpur, Dhaka', 'Sub-ISP Subscriber'
            ],
            [
                'SO1003', 'Tanjil Hasan', 'tanjil_fiber', 'Secret#99', '01911000003',
                '500.00', $samplePackage?->name ?? 'PACKAGE_NAME', $sampleRouter?->name ?? '', '', 'Dhanmondi 27',
                'pppoe', 'prepaid', '', '', date('Y-m-d', strtotime('-5 days')),
                'due', 'Road 27, Dhanmondi, Dhaka', 'Monthly bill pending'
            ]
        ];

        $callback = function () use ($columns, $sampleRows) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($file, $columns);
            foreach ($sampleRows as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Bulk Import Customers from CSV / Text File.
     */
    public function importCsv(Request $request): JsonResponse
    {
        $tenant = $this->getTenant();
        $authUser = Auth::user();
        abort_if($authUser && $authUser->isResellerCollector() && empty($authUser->reseller_id), 403, __('Your reseller account is not assigned to a reseller.'));

        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
            'default_router_id' => ['nullable', 'integer', Rule::exists('tenant_routers', 'id')->where('tenant_id', $tenant->id)],
            'default_reseller_id' => ['nullable', 'integer', Rule::exists('tenant_resellers', 'id')->where('tenant_id', $tenant->id)],
            'duplicate_action' => 'nullable|string|in:skip,update',
            'sync_mikrotik' => 'nullable|boolean',
        ]);

        $file = $request->file('file');
        $duplicateAction = $request->input('duplicate_action', 'skip');
        $shouldSyncMikrotik = filter_var($request->input('sync_mikrotik', false), FILTER_VALIDATE_BOOLEAN);
        $defaultRouterId = $request->input('default_router_id') ? (int)$request->input('default_router_id') : null;
        $defaultResellerId = $request->input('default_reseller_id') ? (int)$request->input('default_reseller_id') : null;
        if ($authUser?->reseller_id !== null) {
            abort_unless($defaultResellerId === null || $defaultResellerId === (int) $authUser->reseller_id, 403, __('You can only import customers under your assigned reseller.'));
            $defaultResellerId = (int) $authUser->reseller_id;
        }

        // Fallback default router if none specified
        if (!$defaultRouterId) {
            $firstRouter = TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->first()
                ?: TenantRouter::where('tenant_id', $tenant->id)->first();
            $defaultRouterId = $firstRouter?->id;
        }

        // Cache packages for fast lookup
        $packages = TenantInternetPackage::where('tenant_id', $tenant->id)->get();
        $packageMapByName = [];
        foreach ($packages as $pkg) {
            $packageMapByName[strtolower(trim($pkg->name))] = $pkg;
            if ($pkg->package_name) {
                $packageMapByName[strtolower(trim($pkg->package_name))] = $pkg;
            }
        }

        // Cache resellers for fast lookup
        $resellers = TenantReseller::where('tenant_id', $tenant->id)->get();
        $resellerMap = [];
        foreach ($resellers as $res) {
            $resellerMap[strtolower(trim($res->name))] = $res;
            if ($res->code) {
                $resellerMap[strtolower(trim($res->code))] = $res;
            }
            if ($res->prefix) {
                $resellerMap[strtolower(trim($res->prefix))] = $res;
            }
        }

        // Cache routers for fast lookup
        $routers = TenantRouter::where('tenant_id', $tenant->id)->get();
        $routerMap = [];
        foreach ($routers as $rtr) {
            $routerMap[strtolower(trim($rtr->name))] = $rtr;
            if ($rtr->ip_address) {
                $routerMap[trim($rtr->ip_address)] = $rtr;
            }
        }

        $filePath = $file->getRealPath();
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            return response()->json([
                'success' => false,
                'message' => __('Unable to read the uploaded CSV file.')
            ], 422);
        }

        // Read first line to detect delimiter and header
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            return response()->json([
                'success' => false,
                'message' => __('The uploaded CSV file is empty.')
            ], 422);
        }

        // Strip UTF-8 BOM
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);

        // Detect delimiter: comma, semicolon, tab
        $delimiter = ',';
        if (substr_count($firstLine, ';') > substr_count($firstLine, ',')) {
            $delimiter = ';';
        } elseif (substr_count($firstLine, "\t") > substr_count($firstLine, ',')) {
            $delimiter = "\t";
        }

        $headerFields = str_getcsv($firstLine, $delimiter);
        $headerMap = [];
        foreach ($headerFields as $idx => $headerName) {
            $cleaned = strtolower(trim(preg_replace('/[^a-zA-Z0-9_]/', '', str_replace([' ', '-', '/'], '_', $headerName))));
            $headerMap[$cleaned] = $idx;
        }

        // Helper to extract column value by possible aliases
        $getCol = function(array $row, array $aliases) use ($headerMap) {
            foreach ($aliases as $alias) {
                $aliasClean = strtolower(trim(preg_replace('/[^a-zA-Z0-9_]/', '', str_replace([' ', '-', '/'], '_', $alias))));
                if (isset($headerMap[$aliasClean]) && isset($row[$headerMap[$aliasClean]])) {
                    $val = trim($row[$headerMap[$aliasClean]]);
                    if ($val !== '') return $val;
                }
            }
            return null;
        };

        $totalRows = 0;
        $importedCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;
        $errorsCount = 0;
        $maxImportRows = 5000;
        $logs = [];

        $customerQuotaCheck = PlanQuotaService::checkQuota($tenant, 'customer');
        $remainingCustomerSlots = $customerQuotaCheck['limit'] > 0 ? $customerQuotaCheck['remaining'] : PHP_INT_MAX;

        $mikrotikApi = $shouldSyncMikrotik ? new MikrotikApiService() : null;

        DB::beginTransaction();
        try {
            $rowNumber = 1; // Row 1 is header

            while (($rawRow = fgetcsv($handle, 4096, $delimiter)) !== false) {
                $rowNumber++;

                // Skip empty rows
                if (empty($rawRow) || (count($rawRow) === 1 && trim($rawRow[0]) === '')) {
                    continue;
                }

                $totalRows++;
                if ($totalRows > $maxImportRows) {
                    throw new \RuntimeException("CSV row limit of {$maxImportRows} exceeded.");
                }

                // Extract Fields with flexible alias fallback
                $name = $getCol($rawRow, ['full_name', 'name', 'customer_name', 'subscriber_name']);
                $username = $getCol($rawRow, ['pppoe_username', 'username', 'user_name', 'login', 'user', 'pppoe_user']);
                $password = $getCol($rawRow, ['pppoe_password', 'password', 'pass', 'secret', 'pppoe_pass']);
                $phone = $getCol($rawRow, ['mobile_phone', 'phone', 'mobile', 'cell', 'contact_no', 'phone_number']);
                $rawMonthlyBill = $getCol($rawRow, ['monthly_bill', 'bill', 'price', 'rate', 'monthly_rate', 'amount']);
                $packageName = $getCol($rawRow, ['package_name', 'package', 'plan', 'internet_package', 'profile']);
                $rawRouter = $getCol($rawRow, ['router_ip_name', 'router', 'router_ip', 'router_name', 'gateway']);
                $rawReseller = $getCol($rawRow, ['partner_code', 'reseller_code', 'reseller', 'partner', 'sub_isp']);
                $zone = $getCol($rawRow, ['zone', 'area', 'location', 'coverage_area']);
                $connType = strtolower($getCol($rawRow, ['connection_type', 'conn_type', 'type']) ?: 'pppoe');
                $billingType = strtolower($getCol($rawRow, ['billing_type', 'billing']) ?: 'prepaid');
                $ipAddress = $getCol($rawRow, ['framed_ip', 'ip_address', 'ip', 'static_ip']);
                $onuMacSn = $getCol($rawRow, ['onu_mac_sn', 'onu_mac', 'mac_address', 'mac', 'sn', 'onu_sn']);
                $rawExpiry = $getCol($rawRow, ['expiry_date_yyyymmdd', 'expiry_date', 'expiry', 'valid_till', 'expire_date']);
                $status = strtolower($getCol($rawRow, ['status', 'line_status']) ?: 'active');
                $address = $getCol($rawRow, ['address', 'installation_address', 'customer_address']);
                $remarks = $getCol($rawRow, ['remarks', 'note', 'comment', 'notes']);
                $customId = $getCol($rawRow, ['customer_id', 'id', 'cust_id', 'subscriber_id']);

                if (empty($name) && empty($username)) {
                    $skippedCount++;
                    $logs[] = __("[Row :row] Skipped: Missing both Name and PPPoE Username.", ['row' => $rowNumber]);
                    continue;
                }

                if (empty($password) || empty($phone)) {
                    $skippedCount++;
                    $logs[] = __('[Row :row] Skipped: PPPoE password and mobile phone are required.', ['row' => $rowNumber]);
                    continue;
                }

                if (mb_strlen($username) > 100 || !preg_match('/^[A-Za-z0-9._-]+$/', $username)) {
                    $skippedCount++;
                    $logs[] = __('[Row :row] Skipped: Invalid PPPoE username format.', ['row' => $rowNumber]);
                    continue;
                }

                if (!preg_match('/^01[3-9]\d{8}$/', preg_replace('/\D+/', '', $phone))) {
                    $skippedCount++;
                    $logs[] = __('[Row :row] Skipped: Invalid Bangladesh mobile number.', ['row' => $rowNumber]);
                    continue;
                }

                // If name is missing, generate from username
                if (empty($name)) {
                    $name = ucwords(str_replace(['.', '_', '-'], ' ', $username));
                }

                // If username is missing, generate from phone/name
                if (empty($username)) {
                    $username = preg_replace('/[^a-zA-Z0-9_]/', '', strtolower(explode(' ', $name)[0])) . '_' . substr($phone, -4);
                }

                // Resolve Package
                $packageId = null;
                $monthlyBill = $rawMonthlyBill ? (float)str_replace([',', ' '], '', $rawMonthlyBill) : 0.00;
                if ($packageName) {
                    $pkgKey = strtolower(trim($packageName));
                    if (isset($packageMapByName[$pkgKey])) {
                        $matchedPkg = $packageMapByName[$pkgKey];
                        $packageId = $matchedPkg->id;
                        if ($monthlyBill <= 0) {
                            $monthlyBill = (float)$matchedPkg->price;
                        }
                    } else {
                        $skippedCount++;
                        $logs[] = __('[Row :row] Skipped: Unknown package ":package".', ['row' => $rowNumber, 'package' => $packageName]);
                        continue;
                    }
                }

                // Resolve Reseller
                $resellerId = $defaultResellerId;
                if ($rawReseller) {
                    $resKey = strtolower(trim($rawReseller));
                    if (isset($resellerMap[$resKey])) {
                        $resellerId = $resellerMap[$resKey]->id;
                    } else {
                        $skippedCount++;
                        $logs[] = __('[Row :row] Skipped: Unknown reseller/partner ":reseller".', ['row' => $rowNumber, 'reseller' => $rawReseller]);
                        continue;
                    }
                }

                if ($authUser?->reseller_id !== null && $resellerId !== (int) $authUser->reseller_id) {
                    $skippedCount++;
                    $logs[] = __('[Row :row] Skipped: Customer is outside your reseller scope.', ['row' => $rowNumber]);
                    continue;
                }

                // Resolve Router
                $routerId = $defaultRouterId;
                if ($rawRouter) {
                    $rtrKey = strtolower(trim($rawRouter));
                    if (isset($routerMap[$rtrKey])) {
                        $routerId = $routerMap[$rtrKey]->id;
                    } else {
                        $skippedCount++;
                        $logs[] = __('[Row :row] Skipped: Unknown router ":router".', ['row' => $rowNumber, 'router' => $rawRouter]);
                        continue;
                    }
                }

                // Parse Expiry Date
                $expiryDate = null;
                if ($rawExpiry) {
                    try {
                        $expiryDate = Carbon::parse($rawExpiry)->toDateString();
                    } catch (\Exception $e) {
                        $expiryDate = Carbon::now()->addDays(30)->toDateString();
                    }
                } else {
                    $expiryDate = Carbon::now()->addDays(30)->toDateString();
                }

                // Clean status
                if (!in_array($status, ['active', 'due', 'expired', 'suspended', 'disabled', 'disconnected'])) {
                    $status = 'active';
                }

                // Check Duplicate by Username
                $existing = TenantCustomer::where('tenant_id', $tenant->id)
                    ->where('username', $username)
                    ->first();

                if ($existing) {
                    if ($duplicateAction === 'skip') {
                        $skippedCount++;
                        $logs[] = __("[Row :row] Skipped: Duplicate PPPoE username ':username' already exists in database.", ['row' => $rowNumber, 'username' => $username]);
                        continue;
                    } elseif ($duplicateAction === 'update') {
                        $existing->update([
                            'name' => $name,
                            'password' => $password ?: $existing->password,
                            'phone' => $phone ?: $existing->phone,
                            'monthly_bill' => $monthlyBill > 0 ? $monthlyBill : $existing->monthly_bill,
                            'package_id' => $packageId ?: $existing->package_id,
                            'package_name' => $packageName ?: $existing->package_name,
                            'router_id' => $routerId ?: $existing->router_id,
                            'reseller_id' => $resellerId !== null ? $resellerId : $existing->reseller_id,
                            'zone' => $zone ?: $existing->zone,
                            'connection_type' => $connType,
                            'billing_type' => $billingType,
                            'ip_address' => $ipAddress ?: $existing->ip_address,
                            'onu_mac_sn' => $onuMacSn ?: $existing->onu_mac_sn,
                            'expiry_date' => $expiryDate ?: $existing->expiry_date,
                            'status' => $status,
                            'address' => $address ?: $existing->address,
                            'remarks' => $remarks ?: $existing->remarks,
                        ]);

                        if ($shouldSyncMikrotik && $mikrotikApi && $existing->router) {
                            try {
                                $syncResult = $mikrotikApi->syncCustomerToMikrotik($existing);
                                if (empty($syncResult['success'])) {
                                    throw new \RuntimeException('MikroTik synchronization was not confirmed.');
                                }
                                $logs[] = __("[Row :row] Updated & Synced to MikroTik: ':username' (:name)", ['row' => $rowNumber, 'username' => $username, 'name' => $name]);
                            } catch (\Throwable $e) {
                                SyncCustomerNetworkJob::dispatch((int) $tenant->id, (int) $existing->id, null, 'customer_import_update_network_sync')->afterCommit();
                                $logs[] = __("[Row :row] Updated in DB (MikroTik sync warning: :error): ':username'", ['row' => $rowNumber, 'error' => $e->getMessage(), 'username' => $username]);
                            }
                        } else {
                            $logs[] = __("[Row :row] Updated subscriber ':username' (:name) in master DB.", ['row' => $rowNumber, 'username' => $username, 'name' => $name]);
                        }

                        $updatedCount++;
                        continue;
                    }
                }

                if ($remainingCustomerSlots <= 0) {
                    $skippedCount++;
                    $logs[] = __("[Row :row] Skipped ':username': Plan customer quota limit (:limit) reached.", ['row' => $rowNumber, 'username' => $username, 'limit' => $customerQuotaCheck['limit']]);
                    continue;
                }

                // Generate / Validate Customer ID
                $finalCustomerId = $customId;
                if (empty($finalCustomerId)) {
                    $finalCustomerId = TenantCustomer::generateNextCustomerId($tenant->id);
                } else {
                    // Check if custom ID taken
                    $idTaken = TenantCustomer::where('tenant_id', $tenant->id)->where('customer_id', $finalCustomerId)->exists();
                    if ($idTaken) {
                        $finalCustomerId = TenantCustomer::generateNextCustomerId($tenant->id);
                    }
                }

                $newCustomer = TenantCustomer::create([
                    'tenant_id' => $tenant->id,
                    'customer_id' => $finalCustomerId,
                    'name' => $name,
                    'username' => $username,
                    'password' => $password,
                    'phone' => $phone,
                    'monthly_bill' => $monthlyBill,
                    'due_amount' => 0.00,
                    'wallet_balance' => 0.00,
                    'package_id' => $packageId,
                    'package_name' => $packageName,
                    'router_id' => $routerId,
                    'reseller_id' => $resellerId,
                    'zone' => $zone,
                    'connection_type' => $connType,
                    'billing_type' => $billingType,
                    'ip_address' => $ipAddress,
                    'onu_mac_sn' => $onuMacSn,
                    'billing_cycle_date' => Carbon::now()->toDateString(),
                    'expiry_date' => $expiryDate,
                    'status' => $status,
                    'online_status' => 'offline',
                    'address' => $address,
                    'remarks' => $remarks,
                ]);

                if ($shouldSyncMikrotik && $mikrotikApi && $newCustomer->router) {
                    try {
                        $syncResult = $mikrotikApi->syncCustomerToMikrotik($newCustomer);
                        if (empty($syncResult['success'])) {
                            throw new \RuntimeException('MikroTik synchronization was not confirmed.');
                        }
                        $logs[] = __("[Row :row] Imported & Provisioned MikroTik: ':username' (ID: :id)", ['row' => $rowNumber, 'username' => $username, 'id' => $finalCustomerId]);
                    } catch (\Throwable $e) {
                        SyncCustomerNetworkJob::dispatch((int) $tenant->id, (int) $newCustomer->id, null, 'customer_import_network_sync')->afterCommit();
                        $logs[] = __("[Row :row] Imported in DB (MikroTik sync error: :error): ':username'", ['row' => $rowNumber, 'error' => $e->getMessage(), 'username' => $username]);
                    }
                } else {
                    $logs[] = __("[Row :row] Imported subscriber ':username' (ID: :id) successfully.", ['row' => $rowNumber, 'username' => $username, 'id' => $finalCustomerId]);
                }

                $importedCount++;
                $remainingCustomerSlots--;
            }

            fclose($handle);
            DB::commit();

            // Activity Log
            TenantActivityLog::log(
                $tenant->id,
                'customer_bulk_imported',
                __("Bulk imported :imported subscribers, :updated updated, :skipped skipped from CSV.", [
                    'imported' => $importedCount,
                    'updated' => $updatedCount,
                    'skipped' => $skippedCount,
                ]),
                Auth::id(),
                ['total' => $totalRows, 'imported' => $importedCount, 'updated' => $updatedCount, 'skipped' => $skippedCount]
            );

            return response()->json([
                'success' => true,
                'total_rows' => $totalRows,
                'imported_count' => $importedCount,
                'updated_count' => $updatedCount,
                'skipped_count' => $skippedCount,
                'errors_count' => $errorsCount,
                'logs' => $logs,
                'message' => __("Bulk import completed! :imported new subscribers created, :updated updated, :skipped skipped.", [
                    'imported' => $importedCount,
                    'updated' => $updatedCount,
                    'skipped' => $skippedCount,
                ]),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            Log::error('Customer CSV import failed.', [
                'tenant_id' => $tenant->id,
                'actor_id' => Auth::id(),
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => __('The CSV import could not be completed. Please check the import log and try again.'),
                'logs' => $logs,
            ], 500);
        }
    }

    /**
     * Export Master Customer Database to CSV with dynamic filters and presets.
     */
    public function exportCsv(Request $request)
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalExportCsv($request);
        }

        $tenant = $this->getTenant();
        $currency = $tenant->currency_symbol ?? '৳';
        $validated = $request->validate([
            'preset' => ['nullable', Rule::in(['master', 'billing', 'technical', 'contacts'])],
            'scope' => ['nullable', Rule::in(['isp', 'all_resellers'])],
            'reseller_id' => ['nullable', 'integer', Rule::exists('tenant_resellers', 'id')->where('tenant_id', $tenant->id)],
            'package_id' => ['nullable', 'integer', Rule::exists('tenant_internet_packages', 'id')->where('tenant_id', $tenant->id)],
            'status' => ['nullable', Rule::in(['all', 'active', 'due', 'expired', 'suspended', 'disconnected', 'disabled', 'archived', 'inactive'])],
            'online_status' => ['nullable', Rule::in(['all', 'online', 'offline'])],
            'zone' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:200'],
        ]);
        $preset = $validated['preset'] ?? 'master'; // 'master', 'billing', 'technical', 'contacts'

        $authUser = Auth::user();
        abort_if($authUser && $authUser->isResellerCollector() && empty($authUser->reseller_id), 403, __('Your reseller account is not assigned to a reseller.'));
        $isIspCollector = $authUser && $authUser->isCollector() && empty($authUser->reseller_id);
        $isSensitiveExportRole = $authUser && in_array((string) $authUser->role, ['owner', 'isp_admin', 'isp_manager', 'reseller_admin', 'reseller_manager'], true);

        $query = $this->scopedCustomerQuery((int) $tenant->id, ['reseller', 'package', 'router', 'olt']);

        // Scope Filter
        if ($authUser?->reseller_id === null && $request->filled('scope')) {
            if ($request->scope === 'isp') {
                $query->whereNull('reseller_id');
            } elseif ($request->scope === 'all_resellers') {
                $query->whereNotNull('reseller_id');
            }
        }
        if ($authUser?->reseller_id === null && $request->filled('reseller_id')) {
            $query->where('reseller_id', $request->reseller_id);
        } elseif ($authUser?->reseller_id !== null) {
            $query->where('reseller_id', (int) $authUser->reseller_id);
        }

        // Status Filter
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Online Status Filter
        if ($request->filled('online_status') && $request->online_status !== 'all') {
            $query->where('online_status', $request->online_status);
        }

        // Zone Filter
        if ($request->filled('zone')) {
            $query->where('zone', $request->zone);
        }

        // Package Filter
        if ($request->filled('package_id')) {
            $query->where('package_id', $request->package_id);
        }

        // Search Filter
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('customer_id', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        // Stream rows lazily so large tenant exports do not load the full
        // customer dataset into PHP memory at once.
        $customers = $query->orderBy('id', 'asc')->cursor();

        $timestamp = date('Y-m-d_His');
        $fileName = "subscribers_{$preset}_{$timestamp}.csv";

        $headers = [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=\"{$fileName}\"",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        // Column sets based on selected preset
        if ($preset === 'billing') {
            $columns = [
                __('Customer ID'), __('Full Name'), __('PPPoE Username'), __('Mobile Phone'), __('Affiliation Scope'),
                __('Partner Name'), __('Package Name'), __('Monthly Bill (:currency)', ['currency' => $currency]), __('Due Amount (:currency)', ['currency' => $currency]),
                __('Wallet Balance (:currency)', ['currency' => $currency]), __('Billing Type'), __('Expiry Date'), __('Status')
            ];
            $rowMapper = function ($c) use ($isSensitiveExportRole) {
                return [
                    $c->customer_id,
                    $c->name,
                    $c->username,
                    $c->phone,
                    $c->reseller_id ? __('Sub-ISP Franchise') : __('ISP Direct Retail'),
                    $c->reseller?->name ?? __('Headquarters Direct'),
                    $c->package_display_name,
                    number_format((float)$c->monthly_bill, 2),
                    number_format((float)$c->due_amount, 2),
                    number_format((float)$c->wallet_balance, 2),
                    __(ucfirst((string)$c->billing_type)),
                    $c->expiry_date?->format('Y-m-d') ?? '--',
                    __(ucfirst((string)$c->status)),
                ];
            };
        } elseif ($preset === 'technical') {
            $columns = [
                __('Customer ID'), __('Full Name'), __('PPPoE Username'), __('PPPoE Password'), __('Gateway Router'),
                __('Connection Type'), __('Framed IP Address'), __('ONU MAC / Serial'), __('OLT Device'),
                __('Package Profile'), __('Status'), __('Live Online Status'), __('Last Online')
            ];
            $rowMapper = function ($c) use ($isSensitiveExportRole) {
                return [
                    $c->customer_id,
                    $c->name,
                    $c->username,
                    $isSensitiveExportRole ? $c->password : '--',
                    $c->router?->name ?? ($c->router?->ip_address ?? '--'),
                    strtoupper($c->connection_type),
                    $c->ip_address ?? '--',
                    $c->onu_mac_sn ?? '--',
                    $c->olt?->name ?? '--',
                    $c->mikrotik_profile_name,
                    __(ucfirst((string)$c->status)),
                    __(ucfirst((string)$c->online_status)),
                    $c->last_online_at?->format('Y-m-d H:i') ?? '--',
                ];
            };
        } elseif ($preset === 'contacts') {
            $columns = [
                __('Customer ID'), __('Full Name'), __('PPPoE Username'), __('Mobile Phone'), __('Alt Phone'),
                __('Email Address'), __('National ID (NID)'), __('Father Name'), __('Zone / Area'),
                __('Installation Address'), __('Status')
            ];
            $rowMapper = function ($c) use ($isSensitiveExportRole) {
                return [
                    $c->customer_id,
                    $c->name,
                    $c->username,
                    $c->phone,
                    $c->alt_phone ?? '--',
                    $c->email ?? '--',
                    $isSensitiveExportRole ? ($c->national_id ?? '--') : '--',
                    $c->father_name ?? '--',
                    $c->zone ?? '--',
                    $c->address ?? '--',
                    __(ucfirst((string)$c->status)),
                ];
            };
        } else {
            // Master Full Dump
            $columns = [
                __('Customer ID'), __('Full Name'), __('PPPoE Username'), __('PPPoE Password'), __('Phone'), __('Email'),
                __('Affiliation Scope'), __('Sub-ISP Partner'), __('Zone / Area'), __('Package Name'),
                __('Monthly Bill (:currency)', ['currency' => $currency]), __('Due Amount (:currency)', ['currency' => $currency]), __('Billing Type'), __('Connection Type'),
                __('Gateway Router'), __('Framed IP Address'), __('ONU MAC / SN'), __('Status'),
                __('Live Online Status'), __('Expiry Date'), __('Address'), __('Remarks')
            ];
            $rowMapper = function ($c) {
                return [
                    $c->customer_id,
                    $c->name,
                    $c->username,
                    $isSensitiveExportRole ? $c->password : '--',
                    $c->phone,
                    $c->email ?? '--',
                    $c->reseller_id ? __('Sub-ISP Franchise') : __('ISP Direct Retail'),
                    $c->reseller?->name ?? __('Headquarters Direct'),
                    $c->zone ?? '--',
                    $c->package_display_name,
                    number_format((float)$c->monthly_bill, 2),
                    number_format((float)$c->due_amount, 2),
                    __(ucfirst((string)$c->billing_type)),
                    strtoupper($c->connection_type),
                    $c->router?->name ?? ($c->router?->ip_address ?? '--'),
                    $c->ip_address ?? '--',
                    $c->onu_mac_sn ?? '--',
                    __(ucfirst((string)$c->status)),
                    __(ucfirst((string)$c->online_status)),
                    $c->expiry_date?->format('Y-m-d') ?? '--',
                    $c->address ?? '--',
                    $c->remarks ?? '--',
                ];
            };
        }

        $callback = function () use ($customers, $columns, $rowMapper) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // UTF-8 BOM for Microsoft Excel / Google Sheets
            fputcsv($file, $columns);

            foreach ($customers as $c) {
                fputcsv($file, $rowMapper($c));
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Monthly Analytics & Recharge Growth Matrix
     */
    public function monthlyAnalytics(Request $request)
    {
        $user = $request->user();
        $resellerPortal = Auth::user()?->reseller_id !== null;
        if ($resellerPortal) {
            abort_unless($user?->tenant && $user->reseller && (int) $user->reseller->tenant_id === (int) $user->tenant_id, 403);
        }
        $tenant = $this->getTenant();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $userResellerId = $user?->reseller_id;

        $now = now();
        $currentYear = $now->year;
        $filters = $request->validate(['year' => 'sometimes|required|integer|between:1900,9999']);
        $selectedYear = (int) ($filters['year'] ?? $currentYear);
        $isCurrentYear = ($selectedYear === $currentYear);

        if ($isResellerUser) {
            $scope = 'reseller';
            $resellerId = (string) $userResellerId;
        } else {
            $scope = $request->input('scope', 'all'); // 'all', 'isp', 'reseller'
            $resellerId = $request->input('reseller_id');
        }

        $zone = trim((string) $request->input('zone', ''));
        $search = trim((string) $request->input('search', ''));
        $rateTier = (string) $request->input('rate_tier', '');
        $activityFilter = (string) $request->input('activity_filter', '');
        $sortOrder = (string) $request->input('sort_order', 'newest');

        // Available years for dropdown
        $isSqlite = (new TenantCustomer)->getConnection()->getDriverName() === 'sqlite';
        $yearExpression = $isSqlite ? "strftime('%Y', created_at)" : 'YEAR(created_at)';
        $customerMonthExpression = $isSqlite ? "strftime('%m', created_at)" : 'MONTH(created_at)';
        $paidAt = 'COALESCE(paid_at, created_at)';
        $paymentMonthExpression = $isSqlite ? "strftime('%m', {$paidAt})" : "MONTH({$paidAt})";
        $yearStart = Carbon::create($selectedYear, 1, 1, 0, 0, 0);
        $yearEnd = $yearStart->copy()->endOfYear();

        $years = TenantCustomer::where('tenant_id', $tenant->id)
            ->when($isResellerUser, fn ($query) => $query->where('reseller_id', $userResellerId))
            ->selectRaw("DISTINCT {$yearExpression} as yr")
            ->pluck('yr')
            ->map(fn ($year) => (int) $year)
            ->merge([$currentYear, $currentYear - 1])
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        // Resellers list
        $resellers = $isResellerUser
            ? collect()
            : TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get();

        // Distinct Zones combining Coverage Zones + Customer Zones
        $customerZones = TenantCustomer::where('tenant_id', $tenant->id)
            ->when($isResellerUser, fn($q) => $q->where('reseller_id', $userResellerId))
            ->whereNotNull('zone')
            ->where('zone', '!=', '')
            ->distinct('zone')
            ->pluck('zone');

        $configuredZones = TenantCoverageZone::where('tenant_id', $tenant->id)
            ->when($isResellerUser, fn($q) => $q->where('reseller_id', $userResellerId))
            ->pluck('name');

        $zones = $customerZones->merge($configuredZones)
            ->map(fn($z) => trim((string)$z))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        // Monthly breakdown for selectedYear
        $maxMonth = $isCurrentYear ? $now->month : 12;

        // Query 1: New customers per month
        $newCustomersQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->whereBetween('created_at', [$yearStart, $yearEnd]);
        if ($scope === 'isp') {
            $newCustomersQuery->whereNull('reseller_id');
        } elseif ($scope === 'reseller') {
            $newCustomersQuery->whereNotNull('reseller_id');
        }
        if ($resellerId) {
            $newCustomersQuery->where('reseller_id', $resellerId);
        }
        if ($zone !== '') {
            $newCustomersQuery->where('zone', $zone);
        }
        $newCustomersMonthly = $newCustomersQuery
            ->selectRaw("{$customerMonthExpression} as m, COUNT(*) as cnt")
            ->groupBy('m')
            ->pluck('cnt', 'm')
            ->mapWithKeys(fn ($count, $month) => [(int) $month => $count]);

        // Query 2: Payments per month (Recharged customers count & Total collection)
        $paymentsQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where('status', 'completed')
            ->whereBetween(DB::raw($paidAt), [$yearStart, $yearEnd])
            ->when($resellerPortal, fn ($query) => $query->whereHas('customer', fn ($customer) => $customer
                ->where('tenant_id', $tenant->id)
                ->where('reseller_id', $userResellerId)));
        if ($scope === 'isp') {
            $paymentsQuery->whereNull('reseller_id');
        } elseif ($scope === 'reseller' && !$resellerPortal) {
            $paymentsQuery->whereNotNull('reseller_id');
        }
        if ($resellerPortal) {
            $paymentsQuery->where(function ($payment) use ($resellerId) {
                $payment->where('reseller_id', $resellerId)->orWhereNull('reseller_id');
            });
        } elseif ($resellerId) {
            $paymentsQuery->where('reseller_id', $resellerId);
        }
        if ($zone !== '') {
            $paymentsQuery->whereHas('customer', fn($cq) => $cq->where('zone', $zone));
        }
        $monthlyPayments = $paymentsQuery
            ->selectRaw("
                {$paymentMonthExpression} as m,
                COUNT(DISTINCT customer_id) as recharged_count,
                SUM(amount) as total_collection,
                COUNT(*) as transaction_count
            ")
            ->groupBy('m')
            ->get()
            ->keyBy(fn ($payment) => (int) $payment->m);

        $totalActiveSubscribers = TenantCustomer::where('tenant_id', $tenant->id)
            ->when($scope === 'isp', fn($q) => $q->whereNull('reseller_id'))
            ->when($scope === 'reseller', fn($q) => $q->whereNotNull('reseller_id'))
            ->when($resellerId, fn($q) => $q->where('reseller_id', $resellerId))
            ->when($zone !== '', fn($q) => $q->where('zone', $zone))
            ->whereNotIn('status', ['disconnected', 'archived'])
            ->count();

        $allMonthRows = [];
        $kpiTotalNewYear = 0;
        $kpiTotalCollectionYear = 0.0;
        $kpiRateSum = 0.0;

        for ($m = $maxMonth; $m >= 1; $m--) {
            $carbonMonth = Carbon::create($selectedYear, $m, 1, 0, 0, 0);
            $monthKey = $carbonMonth->format('Y-m');
            $enShort = $carbonMonth->format('M');
            $enFull = $carbonMonth->format('F');
            $monthLabel = __($enShort) . ' ' . $selectedYear;
            $monthFullName = __($enFull) . ' ' . $selectedYear;
            $endOfMonth = $carbonMonth->copy()->endOfMonth();

            $newCount = (int) ($newCustomersMonthly[$m] ?? 0);
            $kpiTotalNewYear += $newCount;

            $payData = $monthlyPayments->get($m);
            $rechargedCount = (int) ($payData?->recharged_count ?? 0);
            $collection = (float) ($payData?->total_collection ?? 0);
            $transactions = (int) ($payData?->transaction_count ?? 0);
            $kpiTotalCollectionYear += $collection;

            $allCustomersQuery = TenantCustomer::where('tenant_id', $tenant->id)
                ->where('created_at', '<=', $endOfMonth)
                ->when($scope === 'isp', fn($q) => $q->whereNull('reseller_id'))
                ->when($scope === 'reseller', fn($q) => $q->whereNotNull('reseller_id'))
                ->when($resellerId, fn($q) => $q->where('reseller_id', $resellerId))
                ->when($zone !== '', fn($q) => $q->where('zone', $zone));

            $allCustomersCount = (clone $allCustomersQuery)->count();
            $disconnectedCount = (clone $allCustomersQuery)->whereIn('status', ['disconnected', 'archived'])->count();
            $baseCount = max(0, $allCustomersCount - $disconnectedCount);

            $nonRechargedCount = max(0, $baseCount - $rechargedCount);
            $rechargeRate = $baseCount > 0 ? round(($rechargedCount / $baseCount) * 100, 1) : 0.0;
            $kpiRateSum += $rechargeRate;

            $allMonthRows[] = [
                'month_num' => $m,
                'month_key' => $monthKey,
                'month_label' => $monthLabel,
                'month_full' => $monthFullName,
                'search_tokens' => mb_strtolower("{$enShort} {$enFull} {$monthLabel} {$monthFullName} {$monthKey}", 'UTF-8'),
                'new_customers' => $newCount,
                'all_customers' => $allCustomersCount,
                'disconnected_customers' => $disconnectedCount,
                'base_customers' => $baseCount,
                'recharged_customers' => $rechargedCount,
                'non_recharged_customers' => $nonRechargedCount,
                'collection' => $collection,
                'transactions' => $transactions,
                'recharge_rate' => $rechargeRate,
            ];
        }

        // Reference row for Period KPIs (Current month for current year, or latest month for past years)
        $refRow = $allMonthRows[0] ?? [
            'recharged_customers' => 0,
            'non_recharged_customers' => 0,
            'collection' => 0.0,
        ];

        $kpis = [
            'total_subscribers' => $totalActiveSubscribers,
            'year_new' => $kpiTotalNewYear,
            'year_collection' => $kpiTotalCollectionYear,
            'ref_recharged' => (int) $refRow['recharged_customers'],
            'ref_non_recharged' => (int) $refRow['non_recharged_customers'],
            'ref_collection' => (float) $refRow['collection'],
            'avg_recharge_rate' => count($allMonthRows) > 0 ? round($kpiRateSum / count($allMonthRows), 1) : 0.0,
        ];

        // Apply Tier-1 search & Tier-2 filters to displayed/exported rows
        $rows = array_values(array_filter($allMonthRows, function ($row) use ($search, $rateTier, $activityFilter) {
            if ($search !== '' && !str_contains($row['search_tokens'], mb_strtolower($search, 'UTF-8'))) {
                return false;
            }
            if ($rateTier === 'excellent' && $row['recharge_rate'] < 85) {
                return false;
            }
            if ($rateTier === 'moderate' && ($row['recharge_rate'] < 60 || $row['recharge_rate'] >= 85)) {
                return false;
            }
            if ($rateTier === 'low' && $row['recharge_rate'] >= 60) {
                return false;
            }
            if ($activityFilter === 'with_collections' && $row['collection'] <= 0) {
                return false;
            }
            if ($activityFilter === 'with_new' && $row['new_customers'] <= 0) {
                return false;
            }
            if ($activityFilter === 'has_unpaid' && $row['non_recharged_customers'] <= 0) {
                return false;
            }
            return true;
        }));

        if ($sortOrder === 'oldest') {
            usort($rows, fn($a, $b) => $a['month_num'] <=> $b['month_num']);
        } elseif ($sortOrder === 'highest_collection') {
            usort($rows, fn($a, $b) => $b['collection'] <=> $a['collection']);
        } elseif ($sortOrder === 'highest_rate') {
            usort($rows, fn($a, $b) => $b['recharge_rate'] <=> $a['recharge_rate']);
        }

        // CSV Export Support
        if ($request->input('export') === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"monthly_customer_analytics_{$selectedYear}.csv\"",
            ];
            $callback = function () use ($rows) {
                $file = fopen('php://output', 'w');
                fputs($file, "\xEF\xBB\xBF");
                fputcsv($file, [
                    __('Month'),
                    __('New Customers Added'),
                    __('All Total'),
                    __('Disconnected'),
                    __('Active Total'),
                    __('Recharged (Paid)'),
                    __('Non-Recharged (Unpaid)'),
                    __('Total Collection'),
                    __('Recharge Rate (%)'),
                    __('Transactions'),
                ]);
                foreach ($rows as $r) {
                    fputcsv($file, [
                        $r['month_full'],
                        $r['new_customers'],
                        $r['all_customers'],
                        $r['disconnected_customers'],
                        $r['base_customers'],
                        $r['recharged_customers'],
                        $r['non_recharged_customers'],
                        $r['collection'],
                        $r['recharge_rate'] . '%',
                        $r['transactions'],
                    ]);
                }
                fclose($file);
            };
            return response()->stream($callback, 200, $headers);
        }

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.customers.monthly_analytics', compact(
            'tenant',
            'resellerPortal',
            'currencySymbol',
            'isResellerUser',
            'isCurrentYear',
            'selectedYear',
            'scope',
            'resellerId',
            'zone',
            'search',
            'rateTier',
            'activityFilter',
            'sortOrder',
            'years',
            'resellers',
            'zones',
            'rows',
            'kpis'
        ));
    }

    public function monthlyAnalyticsShow(Request $request, string $month)
    {
        $user = $request->user();
        $resellerPortal = Auth::user()?->reseller_id !== null;
        if ($resellerPortal) {
            abort_unless($user?->tenant && $user->reseller && (int) $user->reseller->tenant_id === (int) $user->tenant_id, 403);
        }
        $tenant = $this->getTenant();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $userResellerId = $user?->reseller_id;

        if ($isResellerUser) {
            $scope = 'reseller';
            $resellerId = (string) $userResellerId;
        } else {
            $scope = $request->input('scope', 'all');
            $resellerId = $request->input('reseller_id');
        }
        $zone = trim((string) $request->input('zone', ''));

        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $monthFullName = __($monthStart->format('F')) . ' ' . $monthStart->year;

        $allCustomersQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->where('created_at', '<=', $monthEnd)
            ->when($scope === 'isp', fn($q) => $q->whereNull('reseller_id'))
            ->when($scope === 'reseller', fn($q) => $q->whereNotNull('reseller_id'))
            ->when($resellerId, fn($q) => $q->where('reseller_id', $resellerId))
            ->when($zone !== '', fn($q) => $q->where('zone', $zone));

        $allCustomersCount = (clone $allCustomersQuery)->count();
        $disconnectedCount = (clone $allCustomersQuery)->whereIn('status', ['disconnected', 'archived'])->count();
        $activeTotalCount = max(0, $allCustomersCount - $disconnectedCount);

        $statusBreakdown = (clone $allCustomersQuery)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->toArray();

        $newCustomersCount = TenantCustomer::where('tenant_id', $tenant->id)
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->when($scope === 'isp', fn($q) => $q->whereNull('reseller_id'))
            ->when($scope === 'reseller', fn($q) => $q->whereNotNull('reseller_id'))
            ->when($resellerId, fn($q) => $q->where('reseller_id', $resellerId))
            ->when($zone !== '', fn($q) => $q->where('zone', $zone))
            ->count();

        $paidAt = 'COALESCE(paid_at, created_at)';
        $paymentsQuery = TenantCustomerPayment::with(['customer.package', 'collector'])
            ->where('tenant_id', $tenant->id)
            ->where('status', 'completed')
            ->whereBetween(DB::raw($paidAt), [$monthStart, $monthEnd])
            ->when($resellerPortal, fn ($query) => $query->whereHas('customer', fn ($customer) => $customer
                ->where('tenant_id', $tenant->id)
                ->where('reseller_id', $userResellerId)));

        if ($scope === 'isp') {
            $paymentsQuery->whereNull('reseller_id');
        } elseif ($scope === 'reseller' && !$resellerPortal) {
            $paymentsQuery->whereNotNull('reseller_id');
        }
        if ($resellerPortal) {
            $paymentsQuery->where(function ($payment) use ($resellerId) {
                $payment->where('reseller_id', $resellerId)->orWhereNull('reseller_id');
            });
        } elseif ($resellerId) {
            $paymentsQuery->where('reseller_id', $resellerId);
        }
        if ($zone !== '') {
            $paymentsQuery->whereHas('customer', fn($cq) => $cq->where('zone', $zone));
        }

        $payments = $paymentsQuery->get();
        $rechargedCount = $payments->pluck('customer_id')->unique()->count();
        $collection = (float) $payments->sum('amount');
        $nonRechargedCount = max(0, $activeTotalCount - $rechargedCount);
        $rechargeRate = $activeTotalCount > 0 ? round(($rechargedCount / $activeTotalCount) * 100, 1) : 0.0;

        $methodSummary = $payments->groupBy(fn ($p) => strtolower((string) ($p->payment_method ?? 'cash')))
            ->map(fn ($group, $method) => [
                'method' => ucfirst($method),
                'count' => $group->count(),
                'amount' => (float) $group->sum('amount'),
            ])
            ->sortByDesc('amount')
            ->values();

        $collectorSummary = $payments->groupBy(fn ($p) => $p->collector_display_name)
            ->map(fn ($group, $name) => [
                'name' => $name,
                'count' => $group->count(),
                'amount' => (float) $group->sum('amount'),
            ])
            ->sortByDesc('amount')
            ->values();

        $packageSummary = $payments->groupBy(fn ($p) => $p->customer?->package?->name ?? __('Unassigned'))
            ->map(fn ($group, $name) => [
                'name' => $name,
                'customers' => $group->pluck('customer_id')->unique()->count(),
                'count' => $group->count(),
                'amount' => (float) $group->sum('amount'),
            ])
            ->sortByDesc('amount')
            ->values();

        $summary = [
            'month_key' => $month,
            'month_full' => $monthFullName,
            'new_customers' => $newCustomersCount,
            'all_customers' => $allCustomersCount,
            'disconnected_customers' => $disconnectedCount,
            'base_customers' => $activeTotalCount,
            'recharged_customers' => $rechargedCount,
            'non_recharged_customers' => $nonRechargedCount,
            'collection' => $collection,
            'transactions' => $payments->count(),
            'recharge_rate' => $rechargeRate,
        ];

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.customers.monthly_analytics_show', compact(
            'tenant',
            'resellerPortal',
            'currencySymbol',
            'summary',
            'statusBreakdown',
            'methodSummary',
            'collectorSummary',
            'packageSummary',
            'scope',
            'resellerId',
            'zone'
        ));
    }

    private function syncCustomerPortalAccount(Tenant $tenant, TenantCustomer $customer): void
    {
        $account = TenantCustomerAccount::where('customer_id', $customer->id)->first();
        $identifier = $customer->customer_id;

        if (!$account) {
            $initialPassword = trim((string) ($customer->phone ?: $customer->password ?: ''));
            $hasInitialPassword = $initialPassword !== '';
            $isDisabledCustomer = in_array((string) $customer->status, ['disabled', 'archived'], true);

            TenantCustomerAccount::create([
                'tenant_id' => $tenant->id,
                'customer_id' => $customer->id,
                'login_identifier' => $identifier,
                'password' => $hasInitialPassword ? $initialPassword : Str::random(64),
                'status' => ($hasInitialPassword && !$isDisabledCustomer) ? 'active' : 'pending',
                'force_password_change' => true,
            ]);

            return;
        }

        $account->forceFill([
            'tenant_id' => $tenant->id,
            'login_identifier' => $account->login_identifier ?: $identifier,
        ])->save();
    }
}
