<?php

namespace App\Http\Controllers\Tenant\Report;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerPayment;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantReseller;
use App\Models\TenantResellerInvoice;
use App\Models\TenantExpenseTransaction;
use App\Models\TenantInternetPackage;
use App\Models\TenantCoverageZone;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantCollectionReportController extends Controller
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

    protected function resolveResellerScope(Tenant $tenant): ?int
    {
        $user = request()->user();
        if (!$user || $user->reseller_id === null) {
            return null;
        }

        abort_unless(
            $user->reseller
            && (int) $user->tenant_id === (int) $tenant->id
            && (int) $user->reseller->tenant_id === (int) $tenant->id,
            403
        );

        return (int) $user->reseller_id;
    }

    protected function resolveCollectorScope(): ?int
    {
        $user = request()->user();
        if (!$user) {
            return null;
        }

        if ($user->isCollector() || $user->isResellerCollector()) {
            return (int) $user->id;
        }

        return null;
    }

    /**
     * Display the Consolidated Collection & Due Breakdown Analytics Report
     */
    public function index(Request $request): View
    {
        $tenant = $this->getTenant();
        $resellerId = $this->resolveResellerScope($tenant);
        $resellerPortal = $resellerId !== null;
        $collectorScopeId = $this->resolveCollectorScope();

        $preset = $request->get('preset', 'this_month');
        $startDate = $request->get('start_date') ?: $request->get('date_from');
        $endDate = $request->get('end_date') ?: $request->get('date_to');
        $activeTab = $request->get('tab', 'zones'); // zones, collectors, packages, resellers, gateways, customers
        if (($resellerPortal || $collectorScopeId !== null) && $activeTab === 'resellers') {
            $activeTab = 'zones';
        }
        $stream = $request->get('stream', 'all'); // all, retail, wholesale, gateway, direct
        if (($resellerPortal || $collectorScopeId !== null) && $stream === 'wholesale') {
            $stream = 'all';
        }
        $zoneId = $request->get('zone_id', 'all');
        $collectorId = $collectorScopeId !== null ? (string) $collectorScopeId : $request->get('collector_id', 'all');
        $packageId = $request->get('package_id', 'all');
        $statusFilter = $request->get('status', 'all'); // all, due, active, suspended, disconnected
        $search = trim((string) $request->get('search', ''));
        $perPage = (int) $request->get('per_page', 20);
        if (!in_array($perPage, [15, 20, 50, 100], true)) {
            $perPage = 20;
        }

        // 1. Resolve Active Date Range
        [$from, $to] = $this->resolveDateRanges($preset, $startDate, $endDate);

        // 2. Load Filter Dropdowns
        $allZones = TenantCoverageZone::where('tenant_id', $tenant->id)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
            ->orderBy('name')
            ->get();
        $allPackages = TenantInternetPackage::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $collectorIdsWithPayments = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where(function ($q) use ($from, $to): void {
                $q->whereBetween('paid_at', [$from, $to])
                    ->orWhere(function ($fallback) use ($from, $to): void {
                        $fallback->whereNull('paid_at')->whereBetween('created_at', [$from, $to]);
                    });
            })
            ->whereNotIn('status', $this->excludedPaymentStatuses())
            ->whereNotNull('collected_by')
            ->distinct()
            ->pluck('collected_by');

        $allCollectors = User::where('tenant_id', $tenant->id)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
            ->when($collectorScopeId !== null, fn ($q) => $q->where('id', $collectorScopeId))
            ->where(function($q) use ($collectorIdsWithPayments) {
                $q->where('role', 'like', '%collector%')
                  ->orWhere('role', 'like', '%manager%')
                  ->orWhere('role', 'isp_admin')
                  ->orWhere('role', 'technician')
                  ->orWhereIn('id', $collectorIdsWithPayments);
            })
            ->orderBy('name')
            ->get();

        // 3. Consolidated Multi-Stream Accounting
        // A. Retail Subscriber Invoices / Bills
        $retailInvoiceQuery = TenantCustomerInvoice::where('tenant_id', $tenant->id)
            ->whereBetween('issue_date', [$from->toDateString(), $to->toDateString()]);
        if ($resellerId !== null || $collectorScopeId !== null || ($zoneId !== 'all' && !empty($zoneId))) {
            $retailInvoiceQuery->whereHas('customer', function ($q) use ($resellerId, $collectorScopeId, $zoneId): void {
                if ($resellerId !== null) {
                    $q->where('reseller_id', $resellerId);
                }
                if ($collectorScopeId !== null) {
                    $q->where('assigned_collector_id', $collectorScopeId);
                }
                if ($zoneId !== 'all' && !empty($zoneId)) {
                    $q->where('zone_id', (int) $zoneId);
                }
            });
        }
        if ($packageId !== 'all' && !empty($packageId)) {
            $retailInvoiceQuery->where('package_id', (int)$packageId);
        }
        $retailBilled = (float) $retailInvoiceQuery->sum('total_payable');
        if ($retailBilled == 0) {
            $retailBilled = (float) TenantCustomer::where('tenant_id', $tenant->id)
                ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
                ->when($collectorScopeId !== null, fn ($q) => $q->where('assigned_collector_id', $collectorScopeId))
                ->when($zoneId !== 'all' && !empty($zoneId), fn ($q) => $q->where('zone_id', (int) $zoneId))
                ->when($packageId !== 'all' && !empty($packageId), fn ($q) => $q->where('package_id', (int) $packageId))
                ->whereIn('status', ['active', 'online', 'due'])
                ->sum('monthly_bill');
        }

        // Retail Payments
        $retailPaymentQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where(function ($q) use ($from, $to): void {
                $q->whereBetween('paid_at', [$from, $to])
                    ->orWhere(function ($fallback) use ($from, $to): void {
                        $fallback->whereNull('paid_at')->whereBetween('created_at', [$from, $to]);
                    });
            })
            ->whereNotIn('status', $this->excludedPaymentStatuses());
        if ($resellerId !== null || ($zoneId !== 'all' && !empty($zoneId)) || ($packageId !== 'all' && !empty($packageId))) {
            $retailPaymentQuery->whereHas('customer', function ($q) use ($resellerId, $zoneId, $packageId): void {
                if ($resellerId !== null) {
                    $q->where('reseller_id', $resellerId);
                }
                if ($zoneId !== 'all' && !empty($zoneId)) {
                    $q->where('zone_id', (int) $zoneId);
                }
                if ($packageId !== 'all' && !empty($packageId)) {
                    $q->where('package_id', (int) $packageId);
                }
            });
        }
        if ($collectorId !== 'all' && !empty($collectorId)) {
            $retailPaymentQuery->where('collected_by', (int)$collectorId);
        }
        $retailCollected = (float) $retailPaymentQuery->sum('amount');
        $retailDiscount = (float) $retailPaymentQuery->sum('discount');

        // Retail Outstanding Dues (prepaid rule: matches /admin/customers/due — active/non-closed with valid expiry & due_amount > 0)
        $retailDueQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId));
        $this->applyActiveDueScope($retailDueQuery);
        if ($zoneId !== 'all' && !empty($zoneId)) {
            $retailDueQuery->where('zone_id', (int)$zoneId);
        }
        if ($packageId !== 'all' && !empty($packageId)) {
            $retailDueQuery->where('package_id', (int)$packageId);
        }
        if ($collectorId !== 'all' && !empty($collectorId)) {
            $retailDueQuery->where('assigned_collector_id', (int)$collectorId);
        }
        $retailDue = (float) $retailDueQuery->sum('due_amount');
        $retailDueSubscribersCount = (int) (clone $retailDueQuery)->where('due_amount', '>', 0)->count();

        // B. Wholesale Sub-ISP Resellers Invoices & Collections (ISP HQ only)
        $wholesaleBilled = ($resellerPortal || $collectorScopeId !== null)
            ? 0.0
            : (float) TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->where(function($q) use ($from, $to) {
                    $q->whereBetween('billing_month', [$from->format('Y-m'), $to->format('Y-m')])
                      ->orWhereBetween('created_at', [$from, $to]);
                })
                ->sum('amount');

        $wholesaleCollected = ($resellerPortal || $collectorScopeId !== null)
            ? 0.0
            : (float) TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->whereIn('payment_status', ['PAID', 'PARTIAL'])
                ->whereBetween('paid_at', [$from, $to])
                ->sum('paid_amount');

        $wholesaleDue = ($resellerPortal || $collectorScopeId !== null)
            ? 0.0
            : (float) TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->where('payment_status', '!=', 'PAID')
                ->sum('due_amount');

        $wholesaleRecharges = ($resellerPortal || $collectorScopeId !== null)
            ? 0.0
            : (float) DB::table('tenant_reseller_recharges')
                ->where('tenant_id', $tenant->id)
                ->where('status', 'APPROVED')
                ->whereBetween('created_at', [$from, $to])
                ->sum('amount');

        // C. Direct Incomes
        $directIncome = $collectorScopeId !== null
            ? 0.0
            : (float) TenantExpenseTransaction::where('tenant_id', $tenant->id)
                ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
                ->where('type', 'INCOME')
                ->where('status', 'APPROVED')
                ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
                ->sum('amount');

        // D. Digital Gateway Collections (bKash, Nagad, Rocket, SSL, etc.)
        $gatewayMethods = ['bkash', 'nagad', 'rocket', 'sslcommerz', 'shurjopay', 'upay', 'aamarpay', 'stripe', 'online', 'pos', 'bkash_merchant', 'nagad_merchant', 'online_pgw'];
        $gatewayCollectedQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->whereIn(DB::raw('LOWER(payment_method)'), $gatewayMethods)
            ->whereBetween('paid_at', [$from, $to])
            ->where('status', '!=', 'void');
        if ($resellerId !== null) {
            $gatewayCollectedQuery->whereHas('customer', fn ($q) => $q->where('reseller_id', $resellerId));
        }
        if ($collectorScopeId !== null) {
            $gatewayCollectedQuery->where('collected_by', $collectorScopeId);
        }
        $gatewayCollected = (float) $gatewayCollectedQuery->sum('amount');

        // Scope Adjustments based on $stream filter
        if ($stream === 'retail') {
            $totalBilled = $retailBilled;
            $totalCollected = $retailCollected;
            $totalDue = $retailDue;
            $totalDiscount = $retailDiscount;
            $dueSubscribersCount = $retailDueSubscribersCount;
        } elseif ($stream === 'wholesale') {
            $totalBilled = $wholesaleBilled;
            $totalCollected = $wholesaleCollected + $wholesaleRecharges;
            $totalDue = $wholesaleDue;
            $totalDiscount = 0.0;
            $dueSubscribersCount = ($resellerPortal || $collectorScopeId !== null)
                ? 0
                : TenantResellerInvoice::where('tenant_id', $tenant->id)->where('payment_status', '!=', 'PAID')->distinct('reseller_id')->count('reseller_id');
        } elseif ($stream === 'gateway') {
            $totalBilled = $retailBilled;
            $totalCollected = $gatewayCollected;
            $totalDue = $retailDue;
            $totalDiscount = $retailDiscount;
            $dueSubscribersCount = $retailDueSubscribersCount;
        } elseif ($stream === 'direct') {
            $totalBilled = $directIncome;
            $totalCollected = $directIncome;
            $totalDue = 0.0;
            $totalDiscount = 0.0;
            $dueSubscribersCount = 0;
        } else {
            // Combined All Streams
            $totalBilled = $retailBilled + $wholesaleBilled + $directIncome;
            $totalCollected = $retailCollected + $wholesaleCollected + $wholesaleRecharges + $directIncome;
            $totalDue = $retailDue + $wholesaleDue;
            $totalDiscount = $retailDiscount;
            $dueSubscribersCount = $retailDueSubscribersCount;
        }

        // Collection Efficiency Rate %
        $totalReceivable = $totalCollected + $totalDue;
        $collectionEfficiency = $totalReceivable > 0 ? round(($totalCollected / $totalReceivable) * 100, 1) : 0;

        // 4. Tab 1: Zone Breakdown Matrix
        $zoneMatrix = $this->buildZoneBreakdown($tenant->id, $from, $to, $resellerId, $collectorScopeId);

        // 5. Tab 2: Collector Staff Performance Breakdown
        $collectorMatrix = $this->buildCollectorBreakdown($tenant->id, $from, $to, $resellerId, $collectorScopeId);

        // 6. Tab 3: Package Breakdown Matrix
        $packageMatrix = $this->buildPackageBreakdown($tenant->id, $from, $to, $resellerId, $collectorScopeId);

        // 7. Tab 4: Sub-ISP Wholesale Resellers Matrix
        $wholesaleMatrix = ($resellerPortal || $collectorScopeId !== null)
            ? []
            : $this->buildWholesaleBreakdown($tenant->id, $from, $to);

        // 8. Tab 5: Payment Gateways Matrix
        $gatewayMatrix = $this->buildGatewayBreakdown($tenant->id, $from, $to, $resellerId, $collectorScopeId);

        // 9. Tab 6: Customer Detailed Dues & Collection Ledger
        $customersQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
            ->with(['coverageZone', 'package', 'collector']);

        if (!empty($search)) {
            $customersQuery->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('customer_id', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($zoneId !== 'all' && !empty($zoneId)) {
            $customersQuery->where('zone_id', (int)$zoneId);
        }
        if ($packageId !== 'all' && !empty($packageId)) {
            $customersQuery->where('package_id', (int)$packageId);
        }
        if ($collectorId !== 'all' && !empty($collectorId)) {
            $customersQuery->where('assigned_collector_id', (int)$collectorId);
        }
        if ($statusFilter === 'due') {
            $customersQuery->where('due_amount', '>', 0);
        } elseif ($statusFilter !== 'all' && !empty($statusFilter)) {
            $customersQuery->where('status', $statusFilter);
        }

        $customerRecords = $customersQuery->orderByDesc('due_amount')->paginate($perPage)->withQueryString();

        // 10. Aging Dues Analysis (0-30, 31-60, 61-90, 90+ days)
        $agingAnalysis = $this->calculateAgingDues($tenant->id, $resellerId, $collectorScopeId);

        // 11. Payment Channels Breakdown
        $paymentChannelsQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->whereBetween('paid_at', [$from, $to])
            ->where('status', '!=', 'void');
        if ($resellerId !== null) {
            $paymentChannelsQuery->whereHas('customer', fn ($q) => $q->where('reseller_id', $resellerId));
        }
        if ($collectorScopeId !== null) {
            $paymentChannelsQuery->where('collected_by', $collectorScopeId);
        }
        $paymentChannels = $paymentChannelsQuery
            ->select('payment_method', DB::raw('count(*) as count'), DB::raw('sum(amount) as total'))
            ->groupBy('payment_method')
            ->orderByDesc('total')
            ->get();

        // 12. Top 5 Defaulters (active prepaid due customers only, matching /admin/customers/due)
        $topDefaultersQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
            ->when($collectorScopeId !== null, fn ($q) => $q->where('assigned_collector_id', $collectorScopeId))
            ->where('due_amount', '>', 0);
        $this->applyActiveDueScope($topDefaultersQuery);
        $topDefaulters = $topDefaultersQuery
            ->with(['coverageZone', 'package'])
            ->orderByDesc('due_amount')
            ->take(5)
            ->get();

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.reports.collection', compact(
            'tenant',
            'resellerPortal',
            'preset',
            'startDate',
            'endDate',
            'stream',
            'activeTab',
            'zoneId',
            'collectorId',
            'packageId',
            'statusFilter',
            'search',
            'perPage',
            'from',
            'to',
            'allZones',
            'allPackages',
            'allCollectors',
            'totalBilled',
            'totalCollected',
            'totalDue',
            'totalDiscount',
            'collectionEfficiency',
            'dueSubscribersCount',
            'retailCollected',
            'wholesaleCollected',
            'gatewayCollected',
            'directIncome',
            'zoneMatrix',
            'collectorMatrix',
            'packageMatrix',
            'wholesaleMatrix',
            'gatewayMatrix',
            'customerRecords',
            'agingAnalysis',
            'paymentChannels',
            'topDefaulters',
            'currencySymbol'
        ));
    }

    /**
     * Standalone Full-Page Print Statement View for Collection & Due Report
     */
    public function printReport(Request $request): View
    {
        $tenant = $this->getTenant();
        $resellerId = $this->resolveResellerScope($tenant);
        $resellerPortal = $resellerId !== null;
        $collectorScopeId = $this->resolveCollectorScope();

        $preset = $request->get('preset', 'this_month');
        $startDate = $request->get('start_date') ?: $request->get('date_from');
        $endDate = $request->get('end_date') ?: $request->get('date_to');

        [$from, $to] = $this->resolveDateRanges($preset, $startDate, $endDate);

        $retailCollectedQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->whereBetween('paid_at', [$from, $to])
            ->where('status', '!=', 'void');
        if ($resellerId !== null) {
            $retailCollectedQuery->whereHas('customer', fn ($q) => $q->where('reseller_id', $resellerId));
        }
        if ($collectorScopeId !== null) {
            $retailCollectedQuery->where('collected_by', $collectorScopeId);
        }
        $retailCollected = (float) $retailCollectedQuery->sum('amount');

        $wholesaleCollected = ($resellerPortal || $collectorScopeId !== null)
            ? 0.0
            : (float) TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->whereIn('payment_status', ['PAID', 'PARTIAL'])
                ->whereBetween('paid_at', [$from, $to])
                ->sum('paid_amount');

        $directIncome = $collectorScopeId !== null
            ? 0.0
            : (float) TenantExpenseTransaction::where('tenant_id', $tenant->id)
                ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId), fn ($q) => $q->whereNull('reseller_id'))
                ->where('type', 'INCOME')
                ->where('status', 'APPROVED')
                ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
                ->sum('amount');

        $totalCollected = $retailCollected + $wholesaleCollected + $directIncome;

        $retailDueQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
            ->when($collectorScopeId !== null, fn ($q) => $q->where('assigned_collector_id', $collectorScopeId));
        $this->applyActiveDueScope($retailDueQuery);
        $retailDue = (float) $retailDueQuery->sum('due_amount');
        $wholesaleDue = ($resellerPortal || $collectorScopeId !== null)
            ? 0.0
            : (float) TenantResellerInvoice::where('tenant_id', $tenant->id)->where('payment_status', '!=', 'PAID')->sum('due_amount');
        $totalDue = $retailDue + $wholesaleDue;

        $dueSubscribersCount = (int) TenantCustomer::where('tenant_id', $tenant->id)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
            ->when($collectorScopeId !== null, fn ($q) => $q->where('assigned_collector_id', $collectorScopeId))
            ->where('due_amount', '>', 0)
            ->count();
        $totalReceivable = $totalCollected + $totalDue;
        $collectionEfficiency = $totalReceivable > 0 ? round(($totalCollected / $totalReceivable) * 100, 1) : 0;

        $zoneMatrix = $this->buildZoneBreakdown($tenant->id, $from, $to, $resellerId, $collectorScopeId);
        $collectorMatrix = $this->buildCollectorBreakdown($tenant->id, $from, $to, $resellerId, $collectorScopeId);
        $packageMatrix = $this->buildPackageBreakdown($tenant->id, $from, $to, $resellerId, $collectorScopeId);
        $wholesaleMatrix = ($resellerPortal || $collectorScopeId !== null)
            ? []
            : $this->buildWholesaleBreakdown($tenant->id, $from, $to);
        $gatewayMatrix = $this->buildGatewayBreakdown($tenant->id, $from, $to, $resellerId, $collectorScopeId);
        $agingAnalysis = $this->calculateAgingDues($tenant->id, $resellerId, $collectorScopeId);
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.reports.collection_print', compact(
            'tenant',
            'preset',
            'from',
            'to',
            'totalCollected',
            'totalDue',
            'dueSubscribersCount',
            'collectionEfficiency',
            'zoneMatrix',
            'collectorMatrix',
            'packageMatrix',
            'wholesaleMatrix',
            'gatewayMatrix',
            'agingAnalysis',
            'currencySymbol'
        ));
    }

    /**
     * Streamed CSV / Excel Export of Collection & Due Records
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $tenant = $this->getTenant();
        $resellerId = $this->resolveResellerScope($tenant);
        $collectorScopeId = $this->resolveCollectorScope();
        $filename = 'isp_collection_due_report_' . date('Y_m_d_His') . '.csv';

        $customers = TenantCustomer::where('tenant_id', $tenant->id)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
            ->when($collectorScopeId !== null, fn ($q) => $q->where('assigned_collector_id', $collectorScopeId))
            ->with(['coverageZone', 'package', 'collector'])
            ->orderByDesc('due_amount')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($customers, $tenant) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

            // Title block
            fputcsv($handle, [__(':company - Collection & Due Audit Statement', ['company' => $tenant->name])]);
            fputcsv($handle, [__('Generated At'), now()->translatedFormat('d M Y, h:i A')]);
            fputcsv($handle, []);

            // Header row
            fputcsv($handle, [
                __('Customer ID'),
                __('Subscriber Name'),
                __('PPPoE Username'),
                __('Phone'),
                __('Coverage Zone'),
                __('Package'),
                __('Monthly Bill'),
                __('Outstanding Due'),
                __('Wallet Balance'),
                __('Status'),
                __('Assigned Collector'),
            ]);

            foreach ($customers as $c) {
                $statusLabel = match (strtolower((string) $c->status)) {
                    'active' => __('Active'),
                    'online' => __('Online'),
                    'due' => __('Due'),
                    'suspended' => __('Suspended'),
                    'disconnected' => __('Disconnected'),
                    default => __(ucfirst((string) $c->status)),
                };

                fputcsv($handle, [
                    $c->customer_id ?? ('CUST-' . $c->id),
                    $c->name,
                    $c->username,
                    $c->phone,
                    $c->coverageZone?->name ?? __('Default Area'),
                    $c->package?->name ?? $c->package_name,
                    number_format($c->monthly_bill, 2, '.', ''),
                    number_format($c->due_amount, 2, '.', ''),
                    number_format($c->wallet_balance, 2, '.', ''),
                    $statusLabel,
                    $c->collector?->name ?? __('Unassigned'),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Build Zone-wise Aggregation Matrix
     */
    protected function buildZoneBreakdown(int $tenantId, Carbon $from, Carbon $to, ?int $resellerId = null, ?int $collectorScopeId = null): array
    {
        $zones = TenantCoverageZone::where('tenant_id', $tenantId)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
            ->get();
        $matrix = [];

        foreach ($zones as $zone) {
            $customers = TenantCustomer::where('tenant_id', $tenantId)
                ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
                ->when($collectorScopeId !== null, fn ($q) => $q->where('assigned_collector_id', $collectorScopeId))
                ->where('zone_id', $zone->id)
                ->where('status', '!=', 'disconnected')
                ->get();
            $subsCount = $customers->count();
            $activeCount = $customers->whereIn('status', ['active', 'online'])->count();
            $expiredCount = $customers->where('status', 'expired')->count();
            $totalBilled = (float) $customers->sum('monthly_bill');
            $totalDue = (float) $customers->filter(fn ($c) => $this->isActiveDueCustomer($c))->sum('due_amount');

            $totalCollected = (float) TenantCustomerPayment::where('tenant_id', $tenantId)
                ->when($collectorScopeId !== null, fn ($q) => $q->where('collected_by', $collectorScopeId))
                ->whereBetween('paid_at', [$from, $to])
                ->where('status', '!=', 'void')
                ->whereHas('customer', function ($q) use ($zone, $resellerId): void {
                    $q->where('zone_id', $zone->id);
                    if ($resellerId !== null) {
                        $q->where('reseller_id', $resellerId);
                    }
                })
                ->sum('amount');

            $receivable = $totalCollected + $totalDue;
            $effRate = $receivable > 0 ? round(($totalCollected / $receivable) * 100, 1) : 0;

            $matrix[] = [
                'id' => $zone->id,
                'name' => $zone->name,
                'code' => $zone->code ?: ('Z-' . $zone->id),
                'subscribers_count' => $subsCount,
                'active_count' => $activeCount,
                'expired_count' => $expiredCount,
                'total_billed' => $totalBilled,
                'total_collected' => $totalCollected,
                'total_due' => $totalDue,
                'efficiency_pct' => $effRate,
            ];
        }

        // Sort by Due Descending
        usort($matrix, fn($a, $b) => $b['total_due'] <=> $a['total_due']);

        return $matrix;
    }

    /**
     * Build Collector Staff Aggregation Matrix
     */
    protected function buildCollectorBreakdown(int $tenantId, Carbon $from, Carbon $to, ?int $resellerId = null, ?int $collectorScopeId = null): array
    {
        $collectorIdsWithPayments = TenantCustomerPayment::where('tenant_id', $tenantId)
            ->when($resellerId !== null, fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('reseller_id', $resellerId)))
            ->whereBetween('paid_at', [$from, $to])
            ->where('status', '!=', 'void')
            ->whereNotNull('collected_by')
            ->distinct()
            ->pluck('collected_by');

        $collectors = User::where('tenant_id', $tenantId)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
            ->when($collectorScopeId !== null, fn ($q) => $q->where('id', $collectorScopeId))
            ->where(function($q) use ($collectorIdsWithPayments) {
                $q->where('role', 'like', '%collector%')
                  ->orWhere('role', 'like', '%manager%')
                  ->orWhere('role', 'isp_admin')
                  ->orWhere('role', 'technician')
                  ->orWhereIn('id', $collectorIdsWithPayments);
            })
            ->get();

        $matrix = [];

        foreach ($collectors as $user) {
            $assignedCustomers = TenantCustomer::where('tenant_id', $tenantId)
                ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
                ->where('assigned_collector_id', $user->id)
                ->get();
            $assignedCount = $assignedCustomers->count();
            $targetDue = (float) $assignedCustomers->filter(fn ($c) => $this->isActiveDueCustomer($c))->sum('due_amount');
            $targetBilled = (float) $assignedCustomers->sum('monthly_bill');

            $paymentStats = TenantCustomerPayment::where('tenant_id', $tenantId)
                ->where('collected_by', $user->id)
                ->when($resellerId !== null, fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('reseller_id', $resellerId)))
                ->whereBetween('paid_at', [$from, $to])
                ->where('status', '!=', 'void')
                ->selectRaw('COUNT(*) as txn_count, COALESCE(SUM(amount), 0) as total_amount, COALESCE(SUM(discount), 0) as total_discount')
                ->first();

            $txnCount = (int) ($paymentStats->txn_count ?? 0);
            $collected = (float) ($paymentStats->total_amount ?? 0);
            $discountTotal = (float) ($paymentStats->total_discount ?? 0);

            $targetTotal = $collected + $targetDue;
            $targetRate = $targetTotal > 0 ? round(($collected / $targetTotal) * 100, 1) : 0;

            $roleLabel = match (strtolower((string) $user->role)) {
                'isp_admin' => __('ISP Admin'),
                'collector' => __('Collector'),
                'bill_collector' => __('Bill Collector'),
                'manager' => __('Manager'),
                'branch_manager' => __('Branch Manager'),
                default => __(ucwords(str_replace('_', ' ', (string) $user->role))),
            };

            $matrix[] = [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone ?? $user->email,
                'role' => $roleLabel,
                'assigned_count' => $assignedCount,
                'txn_count' => $txnCount,
                'target_billed' => $targetBilled,
                'total_collected' => $collected,
                'total_discount' => $discountTotal,
                'outstanding_due' => $targetDue,
                'efficiency_pct' => $targetRate,
            ];
        }

        // Sort by Collected Descending
        usort($matrix, fn($a, $b) => $b['total_collected'] <=> $a['total_collected']);

        return $matrix;
    }

    /**
     * Build Package-wise Aggregation Matrix
     */
    protected function buildPackageBreakdown(int $tenantId, Carbon $from, Carbon $to, ?int $resellerId = null, ?int $collectorScopeId = null): array
    {
        $packages = TenantInternetPackage::where('tenant_id', $tenantId)->get();
        $matrix = [];

        foreach ($packages as $pkg) {
            $customers = TenantCustomer::where('tenant_id', $tenantId)
                ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
                ->when($collectorScopeId !== null, fn ($q) => $q->where('assigned_collector_id', $collectorScopeId))
                ->where('package_id', $pkg->id)
                ->get();
            $subsCount = $customers->count();
            if (($resellerId !== null || $collectorScopeId !== null) && $subsCount === 0) {
                continue;
            }
            $totalBilled = (float) $customers->sum('monthly_bill');
            $totalDue = (float) $customers->filter(fn ($c) => $this->isActiveDueCustomer($c))->sum('due_amount');

            $collected = (float) TenantCustomerPayment::where('tenant_id', $tenantId)
                ->when($collectorScopeId !== null, fn ($q) => $q->where('collected_by', $collectorScopeId))
                ->whereBetween('paid_at', [$from, $to])
                ->where('status', '!=', 'void')
                ->whereHas('customer', function ($q) use ($pkg, $resellerId): void {
                    $q->where('package_id', $pkg->id);
                    if ($resellerId !== null) {
                        $q->where('reseller_id', $resellerId);
                    }
                })
                ->sum('amount');

            $receivable = $collected + $totalDue;
            $effRate = $receivable > 0 ? round(($collected / $receivable) * 100, 1) : 0;

            $speedText = ($pkg->download_speed ? $pkg->download_speed . 'M' : '') ?: ($pkg->name ?? __('Standard'));

            $matrix[] = [
                'id' => $pkg->id,
                'name' => $pkg->package_name ?: ($pkg->name ?: __('Standard Package')),
                'speed' => $speedText,
                'price' => (float)$pkg->price,
                'subscribers_count' => $subsCount,
                'total_billed' => $totalBilled,
                'total_collected' => $collected,
                'total_due' => $totalDue,
                'efficiency_pct' => $effRate,
            ];
        }

        // Sort by Total Due Descending
        usort($matrix, fn($a, $b) => $b['total_due'] <=> $a['total_due']);

        return $matrix;
    }

    /**
     * Build Sub-ISP Wholesale Reseller Breakdown Matrix
     */
    protected function buildWholesaleBreakdown(int $tenantId, Carbon $from, Carbon $to): array
    {
        $resellers = TenantReseller::where('tenant_id', $tenantId)->get();
        $matrix = [];

        foreach ($resellers as $reseller) {
            $invoices = TenantResellerInvoice::where('tenant_id', $tenantId)->where('reseller_id', $reseller->id)->get();
            
            $periodBilled = (float) TenantResellerInvoice::where('tenant_id', $tenantId)
                ->where('reseller_id', $reseller->id)
                ->where(function($q) use ($from, $to) {
                    $q->whereBetween('billing_month', [$from->toDateString(), $to->toDateString()])
                      ->orWhereBetween('created_at', [$from, $to]);
                })
                ->sum('amount');

            $periodCollected = (float) TenantResellerInvoice::where('tenant_id', $tenantId)
                ->where('reseller_id', $reseller->id)
                ->whereBetween('paid_at', [$from, $to])
                ->whereIn('payment_status', ['PAID', 'PARTIAL'])
                ->sum('paid_amount');

            $periodRecharges = (float) DB::table('tenant_reseller_recharges')
                ->where('tenant_id', $tenantId)
                ->where('reseller_id', $reseller->id)
                ->where('status', 'APPROVED')
                ->whereBetween('created_at', [$from, $to])
                ->sum('amount');

            $totalCollected = $periodCollected + $periodRecharges;
            $outstandingDue = (float) TenantResellerInvoice::where('tenant_id', $tenantId)
                ->where('reseller_id', $reseller->id)
                ->whereNotIn('payment_status', ['PAID', 'CANCELLED'])
                ->sum('due_amount');

            $receivable = $totalCollected + $outstandingDue;
            $effRate = $receivable > 0 ? round(($totalCollected / $receivable) * 100, 1) : 0;

            $matrix[] = [
                'id' => $reseller->id,
                'name' => $reseller->name,
                'code' => $reseller->code ?: ('RES-' . $reseller->id),
                'contact_person' => $reseller->contact_person ?: $reseller->name,
                'mobile' => $reseller->mobile,
                'billing_type' => strtoupper($reseller->billing_type ?? 'PREPAID'),
                'wallet_balance' => (float) $reseller->wallet_balance,
                'credit_limit' => (float) $reseller->credit_limit,
                'period_billed' => $periodBilled,
                'period_collected' => $totalCollected,
                'outstanding_due' => $outstandingDue,
                'efficiency_pct' => $effRate,
                'status' => strtoupper($reseller->status ?? 'ACTIVE'),
            ];
        }

        usort($matrix, fn($a, $b) => $b['outstanding_due'] <=> $a['outstanding_due']);

        return $matrix;
    }

    /**
     * Build Digital Payment Gateways Breakdown Matrix
     */
    protected function buildGatewayBreakdown(int $tenantId, Carbon $from, Carbon $to, ?int $resellerId = null, ?int $collectorScopeId = null): array
    {
        $gatewayRows = TenantCustomerPayment::where('tenant_id', $tenantId)
            ->when($resellerId !== null, fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('reseller_id', $resellerId)))
            ->when($collectorScopeId !== null, fn ($q) => $q->where('collected_by', $collectorScopeId))
            ->whereBetween('paid_at', [$from, $to])
            ->where('status', '!=', 'void')
            ->select('payment_method', DB::raw('count(*) as txn_count'), DB::raw('sum(amount) as total_amount'))
            ->groupBy('payment_method')
            ->orderByDesc('total_amount')
            ->get();

        $grandTotal = (float) $gatewayRows->sum('total_amount');
        $matrix = [];

        foreach ($gatewayRows as $row) {
            $method = strtolower($row->payment_method ?? 'cash');
            $sharePct = $grandTotal > 0 ? round(($row->total_amount / $grandTotal) * 100, 1) : 0;
            $channelName = match ($method) {
                'cash' => __('Cash'),
                'bkash' => __('bKash'),
                'bkash_merchant' => __('bKash Merchant'),
                'nagad' => __('Nagad'),
                'nagad_merchant' => __('Nagad Merchant'),
                'rocket' => __('Rocket'),
                'upay' => __('Upay'),
                'sslcommerz' => __('SSLCommerz'),
                'shurjopay' => __('ShurjoPay'),
                'aamarpay' => __('AamarPay'),
                'stripe' => __('Stripe'),
                'bank' => __('Bank'),
                'online', 'online_pgw' => __('Online Payment'),
                'pos' => __('POS'),
                default => __(ucwords(str_replace('_', ' ', $row->payment_method ?: 'Cash'))),
            };

            $matrix[] = [
                'method_key' => $method,
                'channel_name' => $channelName,
                'txn_count' => (int) $row->txn_count,
                'total_amount' => (float) $row->total_amount,
                'share_pct' => $sharePct,
                'is_gateway' => in_array($method, ['bkash', 'nagad', 'rocket', 'sslcommerz', 'shurjopay', 'upay', 'aamarpay', 'stripe', 'online', 'pos', 'bkash_merchant', 'nagad_merchant', 'online_pgw']),
            ];
        }

        return $matrix;
    }

    /**
     * Calculate Aging Dues (0-30, 31-60, 61-90, 90+ days)
     */
    /**
     * Scope query to genuine prepaid due customers matching /admin/customers/due:
     * active/non-closed status, expiry_date null or >= today, and due_amount > 0.
     */
    protected function applyActiveDueScope($query): void
    {
        $query->whereNotIn('status', ['disabled', 'disconnected', 'archived', 'suspended'])
            ->where(function ($eq): void {
                $eq->whereNull('expiry_date')
                    ->orWhereDate('expiry_date', '>=', Carbon::today());
            })
            ->where('due_amount', '>', 0);
    }

    protected function isActiveDueCustomer(TenantCustomer $customer): bool
    {
        if ((float) ($customer->due_amount ?? 0) <= 0) {
            return false;
        }

        if (in_array(strtolower((string) ($customer->status ?? '')), ['disabled', 'disconnected', 'archived', 'suspended'], true)) {
            return false;
        }

        if ($customer->expiry_date && Carbon::parse($customer->expiry_date)->startOfDay()->lt(Carbon::today())) {
            return false;
        }

        return true;
    }

    protected function calculateAgingDues(int $tenantId, ?int $resellerId = null, ?int $collectorScopeId = null): array
    {
        $agingQuery = TenantCustomer::where('tenant_id', $tenantId)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
            ->when($collectorScopeId !== null, fn ($q) => $q->where('assigned_collector_id', $collectorScopeId))
            ->where('due_amount', '>', 0);
        $this->applyActiveDueScope($agingQuery);
        $customersWithDue = $agingQuery->get();

        $aging = [
            'current' => ['label' => __('0-30 Days (Current)'), 'amount' => 0.0, 'count' => 0, 'color' => 'emerald'],
            'overdue_30' => ['label' => __('31-60 Days (Overdue)'), 'amount' => 0.0, 'count' => 0, 'color' => 'amber'],
            'critical_60' => ['label' => __('61-90 Days (Critical)'), 'amount' => 0.0, 'count' => 0, 'color' => 'orange'],
            'bad_debt_90' => ['label' => __('90+ Days (High Risk)'), 'amount' => 0.0, 'count' => 0, 'color' => 'rose'],
        ];

        $now = Carbon::now();

        foreach ($customersWithDue as $cust) {
            $daysSinceBill = 15; // default estimation
            if ($cust->expiry_date) {
                $daysSinceBill = max(0, $now->diffInDays($cust->expiry_date, false) * -1);
            }

            if ($daysSinceBill <= 30) {
                $aging['current']['amount'] += (float)$cust->due_amount;
                $aging['current']['count']++;
            } elseif ($daysSinceBill <= 60) {
                $aging['overdue_30']['amount'] += (float)$cust->due_amount;
                $aging['overdue_30']['count']++;
            } elseif ($daysSinceBill <= 90) {
                $aging['critical_60']['amount'] += (float)$cust->due_amount;
                $aging['critical_60']['count']++;
            } else {
                $aging['bad_debt_90']['amount'] += (float)$cust->due_amount;
                $aging['bad_debt_90']['count']++;
            }
        }

        $totalAging = array_sum(array_column($aging, 'amount'));
        foreach ($aging as &$bracket) {
            $bracket['percentage'] = $totalAging > 0 ? round(($bracket['amount'] / $totalAging) * 100, 1) : 0;
        }

        return $aging;
    }

    /**
     * Resolve Period Range with all quick presets
     */
    protected function excludedPaymentStatuses(): array
    {
        return ['void', 'VOID', 'cancelled', 'CANCELLED', 'failed', 'FAILED', 'pending', 'PENDING'];
    }

    protected function resolveDateRanges(string $preset, ?string $customStart, ?string $customEnd): array
    {
        $now = Carbon::now();

        switch ($preset) {
            case 'today':
                $from = (clone $now)->startOfDay();
                $to = (clone $now)->endOfDay();
                break;

            case 'yesterday':
                $from = (clone $now)->subDay()->startOfDay();
                $to = (clone $now)->subDay()->endOfDay();
                break;

            case 'this_week':
                $from = (clone $now)->startOfWeek(Carbon::SATURDAY);
                $to = (clone $now)->endOfDay();
                break;

            case 'last_month':
                $from = (clone $now)->subMonth()->startOfMonth();
                $to = (clone $now)->subMonth()->endOfMonth();
                break;

            case 'this_quarter':
                $from = (clone $now)->startOfQuarter();
                $to = (clone $now)->endOfQuarter();
                break;

            case 'this_year':
                $from = (clone $now)->startOfYear();
                $to = (clone $now)->endOfYear();
                break;

            case 'last_12_months':
                $from = (clone $now)->subMonths(11)->startOfMonth();
                $to = (clone $now)->endOfMonth();
                break;

            case 'all':
                $from = Carbon::parse('2020-01-01')->startOfDay();
                $to = (clone $now)->endOfDay();
                break;

            case 'custom':
                if ($customStart && $customEnd) {
                    $from = Carbon::parse($customStart)->startOfDay();
                    $to = Carbon::parse($customEnd)->endOfDay();
                } else {
                    $from = (clone $now)->startOfMonth();
                    $to = (clone $now)->endOfMonth();
                }
                break;

            case 'this_month':
            default:
                $from = (clone $now)->startOfMonth();
                $to = (clone $now)->endOfMonth();
                break;
        }

        return [$from, $to];
    }
}
