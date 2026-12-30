<?php

namespace App\Http\Controllers\Tenant\Report;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerPayment;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantResellerInvoice;
use App\Models\TenantReseller;
use App\Models\TenantExpenseTransaction;
use App\Models\TenantInternetPackage;
use App\Models\TenantCoverageZone;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantRevenueReportController extends Controller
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

    /**
     * Display the Executive Revenue & Business Growth Analytics Report
     */
    public function index(Request $request): View
    {
        $tenant = $this->getTenant();
        $resellerId = $this->resolveResellerScope($tenant);
        $resellerPortalUser = $resellerId !== null;
        $sourceFilter = $resellerPortalUser ? (string) $resellerId : (string) $request->get('reseller_id', 'all');
        $directSource = !$resellerPortalUser && $sourceFilter === 'direct';
        if ($resellerId === null && $request->filled('reseller_id')) {
            if (is_numeric($sourceFilter)) {
                $resellerId = TenantReseller::where('tenant_id', $tenant->id)
                    ->whereKey((int) $sourceFilter)
                    ->value('id');
            }
        }
        if ($resellerId === null && !$directSource) {
            $sourceFilter = 'all';
        }
        $resellerPortal = $resellerId !== null;

        $preset = $request->get('preset', 'this_month');
        $startDate = $request->get('start_date') ?: $request->get('date_from');
        $endDate = $request->get('end_date') ?: $request->get('date_to');
        $stream = $request->get('stream', 'all'); // all, retail, wholesale, recharge, gateway, direct
        if ($resellerPortal && in_array($stream, ['wholesale', 'recharge'], true)) {
            $stream = 'all';
        }
        $zoneId = $request->get('zone_id', 'all');
        $packageId = $request->get('package_id', 'all');
        $search = trim((string) $request->get('search', ''));

        // 1. Resolve Active Date Range
        [$from, $to, $prevFrom, $prevTo] = $this->resolveDateRanges($preset, $startDate, $endDate);

        // 2. Load Filter Dropdowns
        $allZones = TenantCoverageZone::where('tenant_id', $tenant->id)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
            ->orderBy('name')
            ->get();
        $allPackages = TenantInternetPackage::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $allResellers = TenantReseller::where('tenant_id', $tenant->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        $scopeCustomerFilter = function ($query) use ($tenant, $resellerId, $directSource, $zoneId, $packageId): void {
            if ($resellerId !== null) {
                $query->whereHas('customer', function ($q) use ($tenant, $resellerId, $zoneId, $packageId): void {
                    $q->where('tenant_id', $tenant->id)->where('reseller_id', $resellerId);
                    if ($zoneId !== 'all' && !empty($zoneId)) {
                        $q->where('zone_id', (int) $zoneId);
                    }
                    if ($packageId !== 'all' && !empty($packageId)) {
                        $q->where('package_id', (int) $packageId);
                    }
                });

                return;
            }

            if ($directSource) {
                $query->whereHas('customer', function ($q) use ($tenant, $zoneId, $packageId): void {
                    $q->where('tenant_id', $tenant->id)->whereNull('reseller_id');
                    if ($zoneId !== 'all' && !empty($zoneId)) $q->where('zone_id', (int) $zoneId);
                    if ($packageId !== 'all' && !empty($packageId)) $q->where('package_id', (int) $packageId);
                });
                return;
            }

            if (($zoneId !== 'all' && !empty($zoneId)) || ($packageId !== 'all' && !empty($packageId))) {
                $query->whereHas('customer', function ($q) use ($zoneId, $packageId): void {
                    if ($zoneId !== 'all' && !empty($zoneId)) {
                        $q->where('zone_id', (int) $zoneId);
                    }
                    if ($packageId !== 'all' && !empty($packageId)) {
                        $q->where('package_id', (int) $packageId);
                    }
                });
            }
        };

        // 3. Calculate Period Revenue Streams
        // A. Retail Subscriber Payments
        $retailQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where(function ($q) use ($from, $to): void {
                $q->whereBetween('paid_at', [$from, $to])
                    ->orWhere(function ($fallback) use ($from, $to): void {
                        $fallback->whereNull('paid_at')->whereBetween('created_at', [$from, $to]);
                    });
            })
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED', 'failed', 'FAILED', 'pending', 'PENDING']);
        $scopeCustomerFilter($retailQuery);
        $periodRetailRevenue = (float) $retailQuery->sum('amount');
        $periodResellerCommission = Schema::hasColumn('tenant_customer_payments', 'reseller_commission')
            ? (float) (clone $retailQuery)->sum('reseller_commission')
            : 0.0;

        // B. Wholesale Sub-ISP Invoices Paid (ISP HQ only)
        $periodWholesaleRevenue = $resellerPortal
            ? 0.0
            : (float) TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->whereIn('payment_status', ['PAID', 'PARTIAL'])
                ->whereBetween('paid_at', [$from, $to])
                ->sum('paid_amount');

        // C. Reseller Wallet Recharges (ISP HQ only)
        $periodRechargeRevenue = $resellerPortal
            ? 0.0
            : (float) DB::table('tenant_reseller_recharges')
                ->where('tenant_id', $tenant->id)
                ->where('status', 'APPROVED')
                ->whereBetween('created_at', [$from, $to])
                ->sum('amount');

        // D. Digital Gateway Channels Revenue
        $gatewayMethods = ['bkash', 'nagad', 'rocket', 'sslcommerz', 'shurjopay', 'upay', 'aamarpay', 'stripe', 'online', 'pos', 'bkash_merchant', 'nagad_merchant', 'online_pgw'];
        $gatewayQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->whereIn(DB::raw('LOWER(payment_method)'), $gatewayMethods)
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED', 'failed', 'FAILED', 'pending', 'PENDING'])
            ->whereBetween('paid_at', [$from, $to]);
        $scopeCustomerFilter($gatewayQuery);
        $periodGatewayRevenue = (float) $gatewayQuery->sum('amount');

        // E. Direct Revenues / Incomes
        $directIncomeQuery = TenantExpenseTransaction::where('tenant_id', $tenant->id)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId), fn ($q) => $q->whereNull('reseller_id'))
            ->where('type', 'INCOME')
            ->where('status', 'APPROVED')
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()]);
        $periodDirectIncome = (float) $directIncomeQuery->sum('amount');

        // Total Gross Revenue for Selected Scope
        if ($stream === 'retail') {
            $totalRevenue = $periodRetailRevenue;
        } elseif ($stream === 'wholesale') {
            $totalRevenue = $periodWholesaleRevenue;
        } elseif ($stream === 'recharge') {
            $totalRevenue = $periodRechargeRevenue;
        } elseif ($stream === 'gateway') {
            $totalRevenue = $periodGatewayRevenue;
        } elseif ($stream === 'direct') {
            $totalRevenue = $periodDirectIncome;
        } else {
            $totalRevenue = $periodRetailRevenue + $periodWholesaleRevenue + $periodDirectIncome;
        }

        // 4. Calculate Operating OPEX / Expenses in Period (matching Finance Expenses: General OPEX + Upstream + Staff Payroll/Advance)
        $expenseBreakdown = $this->calculateOperatingExpenses($tenant->id, $from, $to, $resellerId, $directSource);
        $periodGeneralExpenses = $expenseBreakdown['general'];
        $periodCarrierCost = $expenseBreakdown['upstream'];
        $periodExpenses = $expenseBreakdown['total'];

        // Net Operating Profit (Gross Revenue - Reseller Commission - Operating OPEX)
        $netProfit = $totalRevenue - $periodResellerCommission - $periodExpenses;
        $profitMarginPct = $totalRevenue > 0 ? ($netProfit / $totalRevenue) * 100 : 0;

        // 5. Calculate Previous Period for MoM Growth Rate
        $prevRetailQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where(function ($q) use ($prevFrom, $prevTo): void {
                $q->whereBetween('paid_at', [$prevFrom, $prevTo])
                    ->orWhere(function ($fallback) use ($prevFrom, $prevTo): void {
                        $fallback->whereNull('paid_at')->whereBetween('created_at', [$prevFrom, $prevTo]);
                    });
            })
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED', 'failed', 'FAILED', 'pending', 'PENDING']);
        $scopeCustomerFilter($prevRetailQuery);
        $prevRetail = (float) $prevRetailQuery->sum('amount');
        $prevWholesale = $resellerPortal
            ? 0.0
            : (float) TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->whereIn('payment_status', ['PAID', 'PARTIAL'])
                ->whereBetween('paid_at', [$prevFrom, $prevTo])
                ->sum('paid_amount');
        $prevDirect = (float) TenantExpenseTransaction::where('tenant_id', $tenant->id)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId), fn ($q) => $q->whereNull('reseller_id'))
            ->where('type', 'INCOME')
            ->where('status', 'APPROVED')
            ->whereBetween('transaction_date', [$prevFrom->toDateString(), $prevTo->toDateString()])
            ->sum('amount');

        $prevTotalRevenue = $prevRetail + $prevWholesale + $prevDirect;
        $growthRatePct = $prevTotalRevenue > 0 ? (($totalRevenue - $prevTotalRevenue) / $prevTotalRevenue) * 100 : 0;

        // 6. Contracted MRR & ARPU
        $customerBaseQuery = fn () => TenantCustomer::where('tenant_id', $tenant->id)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
            ->when($directSource, fn ($q) => $q->whereNull('reseller_id'))
            ->when($zoneId !== 'all' && !empty($zoneId), fn ($q) => $q->where('zone_id', (int) $zoneId))
            ->when($packageId !== 'all' && !empty($packageId), fn ($q) => $q->where('package_id', (int) $packageId));

        $activeSubscribersCount = $customerBaseQuery()
            ->whereIn('status', ['active', 'online'])
            ->count();
        $totalSubscribersCount = $customerBaseQuery()->count();

        $contractedRetailMrr = (float) $customerBaseQuery()
            ->whereIn('status', ['active', 'online', 'due'])
            ->sum('monthly_bill');

        $contractedWholesaleMrr = $resellerPortal
            ? 0.0
            : (float) TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->where('billing_month', 'like', Carbon::now()->format('Y-m') . '%')
                ->where('payment_status', '!=', 'CANCELLED')
                ->sum('amount');

        $totalMrr = $contractedRetailMrr + $contractedWholesaleMrr;
        $arpu = $activeSubscribersCount > 0 ? ($contractedRetailMrr / $activeSubscribersCount) : 0;

        // 7. Subscriber Growth Metrics in Period
        $newSubscribersCount = $customerBaseQuery()
            ->whereBetween('created_at', [$from, $to])
            ->count();

        $churnedSubscribersCount = $customerBaseQuery()
            ->where('status', 'disconnected')
            ->whereBetween('updated_at', [$from, $to])
            ->count();

        $netSubscriberGrowth = $newSubscribersCount - $churnedSubscribersCount;

        // 8. Total Outstanding Receivables (Dues)
        $customerDues = (float) $customerBaseQuery()->sum('due_amount');
        $wholesaleDues = $resellerPortal
            ? 0.0
            : (float) TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->where('payment_status', '!=', 'PAID')
                ->where('payment_status', '!=', 'CANCELLED')
                ->sum('due_amount');
        $totalOutstandingDue = $customerDues + $wholesaleDues;

        // 9. Generate 12-Month Historical Growth Comparison Matrix
        $monthlyMatrix = $this->build12MonthMatrix($tenant->id, $resellerId);
        if ($search !== '') {
            $monthlyMatrix = array_values(array_filter($monthlyMatrix, function (array $row) use ($search): bool {
                return stripos($row['month_label'], $search) !== false
                    || stripos($row['month_key'], $search) !== false;
            }));
        }

        // 10. Top Revenue Generating Internet Packages
        $topPackages = TenantInternetPackage::where('tenant_id', $tenant->id)
            ->withCount(['customers' => function ($q) use ($resellerId, $zoneId) {
                $q->whereIn('status', ['active', 'online']);
                if ($resellerId !== null) {
                    $q->where('reseller_id', $resellerId);
                }
                if ($zoneId !== 'all' && !empty($zoneId)) {
                    $q->where('zone_id', (int) $zoneId);
                }
            }])
            ->get()
            ->map(function($pkg) use ($contractedRetailMrr) {
                $pkgRevenue = (float) ($pkg->price * $pkg->customers_count);
                $sharePct = $contractedRetailMrr > 0 ? ($pkgRevenue / $contractedRetailMrr) * 100 : 0;
                $speedText = ($pkg->download_speed ? $pkg->download_speed . 'M' : '') ?: ($pkg->name ?? __('Standard'));
                return [
                    'id' => $pkg->id,
                    'name' => $pkg->package_name ?: ($pkg->name ?: __('Standard Package')),
                    'speed' => $speedText,
                    'price' => (float)$pkg->price,
                    'subscribers_count' => $pkg->customers_count,
                    'monthly_revenue' => $pkgRevenue,
                    'share_pct' => round($sharePct, 1),
                ];
            })
            ->filter(fn ($pkg) => $resellerId === null || $pkg['subscribers_count'] > 0)
            ->sortByDesc('monthly_revenue')
            ->values()
            ->take(6);

        // 11. Payment Channels Share
        $paymentChannelsQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->whereBetween('paid_at', [$from, $to]);
        $scopeCustomerFilter($paymentChannelsQuery);
        $paymentChannels = $paymentChannelsQuery
            ->select('payment_method', DB::raw('count(*) as count'), DB::raw('sum(amount) as total'))
            ->groupBy('payment_method')
            ->orderByDesc('total')
            ->get();

        // 12. Top Revenue Zones
        $topZones = DB::table('tenant_coverage_zones')
            ->where('tenant_coverage_zones.tenant_id', $tenant->id)
            ->when($resellerId !== null, fn ($q) => $q->where('tenant_coverage_zones.reseller_id', $resellerId))
            ->leftJoin('tenant_customers', function ($join) use ($resellerId): void {
                $join->on('tenant_coverage_zones.id', '=', 'tenant_customers.zone_id');
                if ($resellerId !== null) {
                    $join->where('tenant_customers.reseller_id', '=', $resellerId);
                }
            })
            ->select('tenant_coverage_zones.name', DB::raw('count(tenant_customers.id) as customers_count'), DB::raw('sum(tenant_customers.monthly_bill) as total_mrr'))
            ->groupBy('tenant_coverage_zones.id', 'tenant_coverage_zones.name')
            ->orderByDesc('total_mrr')
            ->take(5)
            ->get();

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.reports.revenue', compact(
            'tenant',
            'resellerPortal',
            'resellerPortalUser',
            'sourceFilter',
            'preset',
            'startDate',
            'endDate',
            'stream',
            'zoneId',
            'packageId',
            'from',
            'to',
            'allZones',
            'allPackages',
            'allResellers',
            'totalRevenue',
            'periodRetailRevenue',
            'periodResellerCommission',
            'periodWholesaleRevenue',
            'periodRechargeRevenue',
            'periodGatewayRevenue',
            'periodDirectIncome',
            'periodCarrierCost',
            'periodExpenses',
            'netProfit',
            'profitMarginPct',
            'totalMrr',
            'arpu',
            'growthRatePct',
            'activeSubscribersCount',
            'totalSubscribersCount',
            'newSubscribersCount',
            'churnedSubscribersCount',
            'netSubscriberGrowth',
            'totalOutstandingDue',
            'monthlyMatrix',
            'topPackages',
            'paymentChannels',
            'topZones',
            'currencySymbol'
        ));
    }

    /**
     * Standalone Full-Page Print Statement View
     */
    public function printReport(Request $request): View
    {
        $tenant = $this->getTenant();
        $resellerId = $this->resolveResellerScope($tenant);
        if ($resellerId === null && $request->filled('reseller_id')) {
            $resellerId = TenantReseller::where('tenant_id', $tenant->id)
                ->whereKey((int) $request->input('reseller_id'))
                ->value('id');
        }
        $resellerPortal = $resellerId !== null;
        $preset = $request->get('preset', 'last_12_months');
        $startDate = $request->get('start_date') ?: $request->get('date_from');
        $endDate = $request->get('end_date') ?: $request->get('date_to');

        [$from, $to] = $this->resolveDateRanges($preset, $startDate, $endDate);

        $periodRetailQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where(function ($q) use ($from, $to): void {
                $q->whereBetween('paid_at', [$from, $to])
                    ->orWhere(function ($fallback) use ($from, $to): void {
                        $fallback->whereNull('paid_at')->whereBetween('created_at', [$from, $to]);
                    });
            })
            ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED', 'failed', 'FAILED', 'pending', 'PENDING']);
        if ($resellerId !== null) {
            $periodRetailQuery->whereHas('customer', fn ($q) => $q->where('tenant_id', $tenant->id)->where('reseller_id', $resellerId));
        }
        $periodRetailRevenue = (float) $periodRetailQuery->sum('amount');
        $periodResellerCommission = Schema::hasColumn('tenant_customer_payments', 'reseller_commission')
            ? (float) (clone $periodRetailQuery)->sum('reseller_commission')
            : 0.0;
        $periodWholesaleRevenue = $resellerPortal
            ? 0.0
            : (float) TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->whereIn('payment_status', ['PAID', 'PARTIAL'])
                ->whereBetween('paid_at', [$from, $to])
                ->sum('paid_amount');
        $periodDirectIncome = (float) TenantExpenseTransaction::where('tenant_id', $tenant->id)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId), fn ($q) => $q->whereNull('reseller_id'))
            ->where('type', 'INCOME')
            ->where('status', 'APPROVED')
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');

        $totalRevenue = $periodRetailRevenue + $periodWholesaleRevenue + $periodDirectIncome;
        $expenseBreakdown = $this->calculateOperatingExpenses($tenant->id, $from, $to, $resellerId, false);
        $periodExpenses = $expenseBreakdown['total'];

        $netProfit = $totalRevenue - $periodResellerCommission - $periodExpenses;
        $monthlyMatrix = $this->build12MonthMatrix($tenant->id, $resellerId);
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.reports.revenue_print', compact(
            'tenant',
            'preset',
            'from',
            'to',
            'totalRevenue',
            'periodRetailRevenue',
            'periodWholesaleRevenue',
            'periodDirectIncome',
            'periodExpenses',
            'periodResellerCommission',
            'netProfit',
            'monthlyMatrix',
            'currencySymbol'
        ));
    }

    /**
     * Streamed CSV / Excel Export of Historical Growth Analytics
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $tenant = $this->getTenant();
        $resellerId = $this->resolveResellerScope($tenant);
        if ($resellerId === null && $request->filled('reseller_id')) {
            $resellerId = TenantReseller::where('tenant_id', $tenant->id)
                ->whereKey((int) $request->input('reseller_id'))
                ->value('id');
        }
        $matrix = $this->build12MonthMatrix($tenant->id, $resellerId);
        $filename = 'isp_revenue_growth_analytics_' . date('Y_m_d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($matrix, $tenant) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM

            // Title block
            fputcsv($handle, [__(':tenant - Monthly Revenue & Business Growth Analytics', ['tenant' => $tenant->name])]);
            fputcsv($handle, [__('Generated At'), now()->translatedFormat('d M Y, h:i A')]);
            fputcsv($handle, []);

            // Header row
            fputcsv($handle, [
                __('Month'),
                __('Retail Revenue'),
                __('Wholesale Revenue'),
                __('Direct Incomes'),
                __('Total Revenue'),
                __('Reseller Comm.'),
                __('Operating OPEX'),
                __('Net Profit'),
                __('Profit Margin %'),
                __('MoM Growth %'),
                __('Active Subscribers'),
                __('ARPU'),
            ]);

            foreach ($matrix as $row) {
                fputcsv($handle, [
                    $row['month_label'],
                    $row['retail_revenue'],
                    $row['wholesale_revenue'],
                    $row['direct_revenue'],
                    $row['total_revenue'],
                    $row['reseller_commission'],
                    $row['total_expenses'],
                    $row['net_profit'],
                    $row['profit_margin_pct'] . '%',
                    $row['growth_rate_pct'] . '%',
                    $row['active_subscribers'],
                    $row['arpu'],
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Build 12-Month Continuous Growth & Comparative Matrix
     */
    protected function build12MonthMatrix(int $tenantId, ?int $resellerId = null): array
    {
        $matrix = [];
        $now = Carbon::now();

        for ($i = 11; $i >= 0; $i--) {
            $targetMonth = (clone $now)->subMonths($i);
            $monthStart = (clone $targetMonth)->startOfMonth();
            $monthEnd = (clone $targetMonth)->endOfMonth();
            $monthKey = $targetMonth->format('Y-m');
            $monthLabel = $targetMonth->translatedFormat('M Y');

            // Retail Revenue in Month
            $retailQuery = TenantCustomerPayment::where('tenant_id', $tenantId)
                ->where(function ($q) use ($monthStart, $monthEnd): void {
                    $q->whereBetween('paid_at', [$monthStart, $monthEnd])
                        ->orWhere(function ($fallback) use ($monthStart, $monthEnd): void {
                            $fallback->whereNull('paid_at')->whereBetween('created_at', [$monthStart, $monthEnd]);
                        });
                })
                ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED', 'failed', 'FAILED', 'pending', 'PENDING']);
            if ($resellerId !== null) {
                $retailQuery->whereHas('customer', fn ($q) => $q->where('tenant_id', $tenantId)->where('reseller_id', $resellerId));
            }
            $retail = (float) $retailQuery->sum('amount');
            $commission = Schema::hasColumn('tenant_customer_payments', 'reseller_commission')
                ? (float) (clone $retailQuery)->sum('reseller_commission')
                : 0.0;

            // Wholesale Revenue in Month (ISP HQ only)
            $wholesale = $resellerId !== null
                ? 0.0
                : (float) TenantResellerInvoice::where('tenant_id', $tenantId)
                    ->whereIn('payment_status', ['PAID', 'PARTIAL'])
                    ->whereBetween('paid_at', [$monthStart, $monthEnd])
                    ->sum('paid_amount');

            // Direct Revenue in Month
            $direct = (float) TenantExpenseTransaction::where('tenant_id', $tenantId)
                ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId), fn ($q) => $q->whereNull('reseller_id'))
                ->where('type', 'INCOME')
                ->where('status', 'APPROVED')
                ->whereBetween('transaction_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->sum('amount');

            $totalRev = $retail + $wholesale + $direct;

            // Operating OPEX in Month (General OPEX + Upstream Bandwidth + Staff Payroll/Advance; commission kept separate)
            $expenseBreakdown = $this->calculateOperatingExpenses($tenantId, $monthStart, $monthEnd, $resellerId, false);
            $expenses = $expenseBreakdown['total'];

            $netProf = $totalRev - $commission - $expenses;
            $marginPct = $totalRev > 0 ? round(($netProf / $totalRev) * 100, 1) : 0;

            // Active subscriber base in month
            $activeSubs = TenantCustomer::where('tenant_id', $tenantId)
                ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId))
                ->where('created_at', '<=', $monthEnd)
                ->where(function($q) use ($monthEnd) {
                    $q->where('status', '!=', 'disconnected')
                      ->orWhere('updated_at', '>', $monthEnd);
                })
                ->count();
            $arpuVal = $activeSubs > 0 ? round($retail / $activeSubs, 2) : 0;

            $matrix[$monthKey] = [
                'month_key' => $monthKey,
                'month_label' => $monthLabel,
                'retail_revenue' => $retail,
                'wholesale_revenue' => $wholesale,
                'direct_revenue' => $direct,
                'total_revenue' => $totalRev,
                'total_expenses' => $expenses,
                'reseller_commission' => $commission,
                'net_profit' => $netProf,
                'profit_margin_pct' => $marginPct,
                'growth_rate_pct' => 0.0, // calculated next
                'active_subscribers' => $activeSubs,
                'arpu' => $arpuVal,
            ];
        }

        // Compute MoM Growth %
        $prevRev = 0;
        foreach ($matrix as $key => &$data) {
            if ($prevRev > 0) {
                $data['growth_rate_pct'] = round((($data['total_revenue'] - $prevRev) / $prevRev) * 100, 1);
            } else {
                $data['growth_rate_pct'] = 0.0;
            }
            $prevRev = $data['total_revenue'];
        }

        return array_reverse(array_values($matrix));
    }

    /**
     * Calculate Operating Expenses matching /admin/finance/expenses:
     * General approved OPEX + Upstream Bandwidth payments + Staff Payroll/Advances (excluding reseller commission).
     *
     * @return array{general: float, upstream: float, payroll: float, total: float}
     */
    protected function calculateOperatingExpenses(
        int $tenantId,
        Carbon $from,
        Carbon $to,
        ?int $resellerId = null,
        bool $directSource = false
    ): array {
        $general = (float) TenantExpenseTransaction::where('tenant_id', $tenantId)
            ->when($resellerId !== null, fn ($q) => $q->where('reseller_id', $resellerId), fn ($q) => $q->whereNull('reseller_id'))
            ->where('type', 'EXPENSE')
            ->where('status', 'APPROVED')
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');

        $upstream = 0.0;
        $payroll = 0.0;

        if ($resellerId === null) {
            if (Schema::hasTable('tenant_upstream_payments')) {
                $upstream += (float) DB::table('tenant_upstream_payments')
                    ->where('tenant_id', $tenantId)
                    ->whereBetween('paid_at', [$from, $to])
                    ->sum('amount');
            } elseif (Schema::hasTable('tenant_carrier_payments')) {
                $upstream += (float) DB::table('tenant_carrier_payments')
                    ->where('tenant_id', $tenantId)
                    ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
                    ->sum('amount');
            }

            if (Schema::hasTable('tenant_staff_payrolls')) {
                $payroll += (float) DB::table('tenant_staff_payrolls')
                    ->where('tenant_id', $tenantId)
                    ->where('paid_amount', '>', 0)
                    ->where(function ($q) use ($from, $to): void {
                        $q->whereBetween('paid_at', [$from, $to])
                            ->orWhere(fn ($sub) => $sub->whereNull('paid_at')->whereBetween('updated_at', [$from, $to]));
                    })
                    ->sum('paid_amount');
            }

            if (Schema::hasTable('tenant_staff_advances')) {
                $payroll += (float) DB::table('tenant_staff_advances')
                    ->where('tenant_id', $tenantId)
                    ->whereBetween('advance_date', [$from->toDateString(), $to->toDateString()])
                    ->sum('amount');
            }
        }

        return [
            'general' => $general,
            'upstream' => $upstream,
            'payroll' => $payroll,
            'total' => $general + $upstream + $payroll,
        ];
    }

    /**
     * Resolve Period Range & Previous Comparison Range
     */
    protected function resolveDateRanges(string $preset, ?string $customStart, ?string $customEnd): array
    {
        $now = Carbon::now();

        switch ($preset) {
            case 'today':
                $from = (clone $now)->startOfDay();
                $to = (clone $now)->endOfDay();
                $prevFrom = (clone $now)->subDay()->startOfDay();
                $prevTo = (clone $now)->subDay()->endOfDay();
                break;

            case 'yesterday':
                $from = (clone $now)->subDay()->startOfDay();
                $to = (clone $now)->subDay()->endOfDay();
                $prevFrom = (clone $now)->subDays(2)->startOfDay();
                $prevTo = (clone $now)->subDays(2)->endOfDay();
                break;

            case 'this_week':
                $from = (clone $now)->startOfWeek()->startOfDay();
                $to = (clone $now)->endOfWeek()->endOfDay();
                $prevFrom = (clone $from)->subWeek()->startOfWeek()->startOfDay();
                $prevTo = (clone $from)->subWeek()->endOfWeek()->endOfDay();
                break;

            case 'last_month':
                $from = (clone $now)->subMonth()->startOfMonth();
                $to = (clone $now)->subMonth()->endOfMonth();
                $prevFrom = (clone $now)->subMonths(2)->startOfMonth();
                $prevTo = (clone $now)->subMonths(2)->endOfMonth();
                break;

            case 'this_quarter':
                $from = (clone $now)->startOfQuarter();
                $to = (clone $now)->endOfQuarter();
                $prevFrom = (clone $from)->subQuarter()->startOfQuarter();
                $prevTo = (clone $from)->subQuarter()->endOfQuarter();
                break;

            case 'this_year':
                $from = (clone $now)->startOfYear();
                $to = (clone $now)->endOfYear();
                $prevFrom = (clone $now)->subYear()->startOfYear();
                $prevTo = (clone $now)->subYear()->endOfYear();
                break;

            case 'last_12_months':
                $from = (clone $now)->subMonths(11)->startOfMonth();
                $to = (clone $now)->endOfMonth();
                $prevFrom = (clone $from)->subMonths(12)->startOfMonth();
                $prevTo = (clone $from)->subDay()->endOfDay();
                break;

            case 'all':
                $from = Carbon::create(2020, 1, 1)->startOfDay();
                $to = (clone $now)->addYear()->endOfDay();
                $prevFrom = Carbon::create(2019, 1, 1)->startOfDay();
                $prevTo = Carbon::create(2019, 12, 31)->endOfDay();
                break;

            case 'custom':
                if ($customStart && $customEnd) {
                    $from = Carbon::parse($customStart)->startOfDay();
                    $to = Carbon::parse($customEnd)->endOfDay();
                    $daysDiff = max(1, $from->diffInDays($to));
                    $prevFrom = (clone $from)->subDays($daysDiff)->startOfDay();
                    $prevTo = (clone $from)->subSecond();
                } else {
                    $from = (clone $now)->startOfMonth();
                    $to = (clone $now)->endOfMonth();
                    $prevFrom = (clone $now)->subMonth()->startOfMonth();
                    $prevTo = (clone $now)->subMonth()->endOfMonth();
                }
                break;

            case 'this_month':
            default:
                $from = (clone $now)->startOfMonth();
                $to = (clone $now)->endOfMonth();
                $prevFrom = (clone $now)->subMonth()->startOfMonth();
                $prevTo = (clone $now)->subMonth()->endOfMonth();
                break;
        }

        return [$from, $to, $prevFrom, $prevTo];
    }
}
