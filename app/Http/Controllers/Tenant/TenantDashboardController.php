<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Collector\TenantCollectorDashboardController;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\TenantFieldJob;
use App\Models\TenantInstallationTask;
use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Models\TenantReseller;
use App\Models\TenantRouter;
use App\Models\TenantUpstreamLink;
use App\Services\Network\MikrotikApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class TenantDashboardController extends Controller
{
    /**
     * Display the unified role-scoped ISP Tenant & Reseller Dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // 1. Collector Tier (Reseller Collector & ISP Collector)
        if ($user && method_exists($user, 'isResellerCollector') && $user->isResellerCollector()) {
            return app(TenantCollectorDashboardController::class)->resellerCollectorDashboard($request);
        }

        if ($user && in_array($user->role ?? '', ['isp_collector', 'collector'], true) && (
            $user->hasPermission('billing.collect')
            || $user->hasPermission('billing.collect_access')
            || $user->hasPermission('billing.cash_handover')
            || $user->hasPermission('billing.cash_handover_access')
        )) {
            return app()->make(TenantCollectorDashboardController::class)->index($request);
        }

        // 2. Resolve Tenant & Optional Reseller Scope
        $isReseller = $user && method_exists($user, 'isResellerUser') && $user->isResellerUser();
        $reseller = null;
        $resellerId = null;

        if ($isReseller) {
            $reseller = $user->reseller
                ?? ($user->reseller_id ? TenantReseller::find($user->reseller_id) : null)
                ?? ($user->tenant_id ? TenantReseller::where('tenant_id', $user->tenant_id)->first() : null);
            $resellerId = $reseller?->id;
            $tenant = $reseller?->tenant ?? $user->tenant ?? ($user->tenant_id ? Tenant::find($user->tenant_id) : null) ?? Tenant::first();
        } else {
            $tenant = $user?->tenant
                ?? ($user?->tenant_id ? Tenant::find($user->tenant_id) : null)
                ?? (session('tenant_id') ? Tenant::find(session('tenant_id')) : null);
        }

        if (!$tenant) {
            abort(404, 'ISP Tenant record not found.');
        }

        if (method_exists($tenant, 'loadMissing')) {
            $tenant->loadMissing(['plan', 'activeSubscription']);
        }

        // Period filter (real server-side date window)
        $period = in_array($request->query('period'), ['7d', '30d', 'month'], true)
            ? $request->query('period')
            : 'month';
        $periodDays = $period === '7d' ? 7 : 30;
        $periodStart = $period === 'month' ? now()->startOfMonth() : now()->subDays($periodDays)->startOfDay();
        $prevPeriodStart = $period === 'month' ? now()->subMonthNoOverflow()->startOfMonth() : (clone $periodStart)->subDays($periodDays);
        $prevPeriodEnd = (clone $periodStart)->subSecond();

        // 3. Permission Flags
        $canViewCustomers = $user && ($user->hasPermission('customers.view') || $user->hasPermission('customers.access'));
        $canViewOnline = $user && ($user->hasPermission('customers.online') || $user->hasPermission('customers.online_access'));
        $canViewBilling = $user && (
            $user->hasPermission('billing.invoices')
            || $user->hasPermission('billing.collect')
            || $user->hasPermission('billing.payments_view')
            || $user->hasPermission('billing.cash_handover')
            || $user->hasPermission('reports.collection')
        );
        $canViewRouters = !$isReseller && $user && ($user->hasPermission('network.routers') || $user->hasPermission('network.routers_access'));
        $canViewOlts = !$isReseller && $user && ($user->hasPermission('network.olts_onus') || $user->hasPermission('network.olt_access'));
        $canViewOnus = !$isReseller && $user && ($user->hasPermission('network.onu_view') || $user->hasPermission('network.onu_access') || $user->hasPermission('network.olts_onus'));
        $canViewResellers = !$isReseller && $user && ($user->hasPermission('resellers.view') || $user->hasPermission('resellers.access'));
        $canViewTickets = $user && ($user->hasPermission('support.tickets') || $user->hasPermission('support.tickets_access'));
        $canViewFieldJobs = !$isReseller && $user && ($user->hasPermission('support.field_jobs') || $user->hasPermission('support.field_jobs_access'));
        $canViewInstallations = !$isReseller && $user && ($user->hasPermission('support.installations') || $user->hasPermission('support.installations_access'));
        $canViewSubscription = !$isReseller && $user && ($user->hasPermission('subscription.view') || $user->hasPermission('subscription.access') || $user->hasPermission('subscription.invoices'));
        $canViewWallet = $isReseller && $user && ($user->hasPermission('resellers.recharge') || $user->hasPermission('resellers.wallet') || $user->hasPermission('resellers.ledger'));

        // 4. Customer Metrics & Package Breakdown
        $totalCustomers = 0;
        $activeCustomers = 0;
        $expiredCustomers = 0;
        $dueCustomers = 0;
        $onlineSessionsCount = 0;
        $totalOutstandingDue = 0.0;
        $expiredOnlyCount = 0;
        $expiredDueAmount = 0.0;
        $activeDueCount = 0;
        $activeDueAmount = 0.0;
        $customerGrowthPct = null;
        $newConnectionsThisMonth = 0;
        $recentCustomers = collect();
        $packageBreakdown = collect();

        if (($canViewCustomers || $canViewOnline || $canViewBilling) && Schema::hasTable('tenant_customers')) {
            $customerQuery = TenantCustomer::where('tenant_id', $tenant->id)
                ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId));

            if ($canViewCustomers) {
                $totalCustomers = (clone $customerQuery)->count();
                $activeCustomers = (clone $customerQuery)->where('status', 'active')->count();
                $expiredCustomers = (clone $customerQuery)->whereIn('status', ['expired', 'suspended', 'inactive', 'disconnected'])->count();
                $dueCustomers = (clone $customerQuery)->where('due_amount', '>', 0)->count();
                $recentCustomers = (clone $customerQuery)->with('package')->latest('id')->limit(5)->get();
                $newConnectionsThisMonth = (clone $customerQuery)->where('created_at', '>=', now()->startOfMonth())->count();

                $newInPeriod = (clone $customerQuery)->where('created_at', '>=', $periodStart)->count();
                $beforePeriod = max(0, $totalCustomers - $newInPeriod);
                if ($beforePeriod > 0) {
                    $customerGrowthPct = round(($newInPeriod / $beforePeriod) * 100, 1);
                }

                $palette = ['#0284c7', '#10b981', '#84cc16', '#38bdf8', '#94a3b8'];
                $packageGroups = (clone $customerQuery)
                    ->selectRaw('package_id, COUNT(*) as total')
                    ->groupBy('package_id')
                    ->orderByDesc('total')
                    ->with('package:id,name')
                    ->limit(5)
                    ->get();

                $packageBreakdown = $packageGroups->values()->map(function ($row, $idx) use ($totalCustomers, $palette) {
                    $count = (int) $row->total;
                    return [
                        'name'    => $row->package?->name ?? __('Unassigned'),
                        'count'   => $count,
                        'percent' => $totalCustomers > 0 ? round(($count / $totalCustomers) * 100, 1) : 0.0,
                        'color'   => $palette[$idx % count($palette)],
                    ];
                });
            }

            if ($canViewOnline && Schema::hasColumn('tenant_customers', 'is_online')) {
                $onlineSessionsCount = (clone $customerQuery)->where('is_online', true)->count();
            }

            if ($canViewBilling) {
                $totalOutstandingDue = (float) ((clone $customerQuery)->sum('due_amount') ?? 0);
                $expiredOnlyCount = (int) (clone $customerQuery)->where('status', 'expired')->count();
                $expiredDueAmount = (float) ((clone $customerQuery)->where('status', 'expired')->sum('due_amount') ?? 0);

                // Match exact /admin/customers/due listing scope
                $duePageQuery = (clone $customerQuery)
                    ->whereNotIn('status', ['disabled', 'disconnected', 'archived', 'suspended'])
                    ->where(function ($eq) {
                        $eq->whereNull('expiry_date')
                            ->orWhereDate('expiry_date', '>=', today());
                    })
                    ->where(function ($dq) {
                        $dq->where('due_amount', '>', 0)
                            ->orWhere('status', 'due');
                    });
                $activeDueCount = (int) (clone $duePageQuery)->count();
                $activeDueAmount = (float) ((clone $duePageQuery)->sum('due_amount') ?? 0);
            }
        }

        // 5. Financial Metrics & Daily Collection Series (100% real DB)
        $todayCollection = 0.0;
        $thisMonthCollection = 0.0;
        $monthlyRevenue = 0.0;
        $paidInvoicesTotal = 0.0;
        $dueInvoicesCount = $dueCustomers;
        $revenueGrowthPct = null;
        $collectionRate = null;
        $recentPayments = collect();
        $dailyCollectionBars = [];
        $paymentMethodBreakdown = collect();

        $isCollectorRole = $user && in_array($user->role ?? '', ['isp_collector', 'collector', 'reseller_collector'], true);
        $hasCollectedBy = Schema::hasTable('tenant_customer_payments') && Schema::hasColumn('tenant_customer_payments', 'collected_by');

        if ($canViewBilling) {
            if (Schema::hasTable('tenant_customer_payments')) {
                $hasPaidAtCol = Schema::hasColumn('tenant_customer_payments', 'paid_at');
                $hasIspNetCol = Schema::hasColumn('tenant_customer_payments', 'isp_net_amount');
                $hasResellerCommCol = Schema::hasColumn('tenant_customer_payments', 'reseller_commission');
                $payDateExpr = $hasPaidAtCol ? 'DATE(COALESCE(paid_at, created_at))' : 'DATE(created_at)';
                $netAmtExpr = $resellerId
                    ? ($hasResellerCommCol ? 'COALESCE(reseller_commission, 0)' : 'amount')
                    : ($hasIspNetCol ? 'COALESCE(isp_net_amount, amount)' : 'amount');

                $paymentQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
                    ->whereNotIn('status', ['void', 'VOID', 'cancelled', 'CANCELLED'])
                    ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId))
                    ->when($isCollectorRole && $hasCollectedBy, fn ($q) => $q->where('collected_by', $user->id));

                $todayCollection = (float) ((clone $paymentQuery)->whereRaw("{$payDateExpr} = ?", [today()->toDateString()])->selectRaw("COALESCE(SUM({$netAmtExpr}), 0) as total")->value('total') ?? 0);
                $thisMonthCollection = (float) ((clone $paymentQuery)->whereRaw("{$payDateExpr} >= ?", [now()->startOfMonth()->toDateString()])->whereRaw("{$payDateExpr} <= ?", [now()->endOfMonth()->toDateString()])->selectRaw("COALESCE(SUM({$netAmtExpr}), 0) as total")->value('total') ?? 0);
                $monthlyRevenue = (float) ((clone $paymentQuery)->whereRaw("{$payDateExpr} >= ?", [$periodStart->toDateString()])->selectRaw("COALESCE(SUM({$netAmtExpr}), 0) as total")->value('total') ?? 0);
                $prevRevenue = (float) ((clone $paymentQuery)->whereRaw("{$payDateExpr} BETWEEN ? AND ?", [$prevPeriodStart->toDateString(), $prevPeriodEnd->toDateString()])->selectRaw("COALESCE(SUM({$netAmtExpr}), 0) as total")->value('total') ?? 0);
                if ($prevRevenue > 0) {
                    $revenueGrowthPct = round((($monthlyRevenue - $prevRevenue) / $prevRevenue) * 100, 1);
                }

                $paidInvoicesTotal = $monthlyRevenue;
                $recentPayments = (clone $paymentQuery)->with('customer')->latest('id')->limit(5)->get();

                $trendDays = $period === '7d' ? 6 : ($period === 'month' ? max(0, now()->day - 1) : 29);
                $trendStart = now()->subDays($trendDays)->startOfDay();
                $dailyTotals = (clone $paymentQuery)
                    ->whereRaw("{$payDateExpr} >= ?", [$trendStart->toDateString()])
                    ->selectRaw("{$payDateExpr} as day, SUM({$netAmtExpr}) as total")
                    ->groupBy('day')
                    ->pluck('total', 'day');

                for ($d = $trendDays; $d >= 0; $d--) {
                    $dateObj = now()->subDays($d);
                    $key = $dateObj->toDateString();
                    $dailyCollectionBars[] = [
                        'label'  => $trendDays <= 7 ? $dateObj->format('D') : $dateObj->format('d'),
                        'date'   => $dateObj->format('d M'),
                        'amount' => (float) ($dailyTotals[$key] ?? 0),
                    ];
                }

                if (Schema::hasColumn('tenant_customer_payments', 'payment_method')) {
                    $paymentMethodBreakdown = (clone $paymentQuery)
                        ->whereRaw("{$payDateExpr} >= ?", [$periodStart->toDateString()])
                        ->selectRaw("COALESCE(NULLIF(payment_method, ''), 'Cash') as method, SUM({$netAmtExpr}) as total")
                        ->groupBy('method')
                        ->orderByDesc('total')
                        ->limit(4)
                        ->get()
                        ->map(fn ($r) => [
                            'method' => ucfirst((string) $r->method),
                            'total'  => (float) $r->total,
                        ]);
                }
            }

            if (class_exists(TenantCustomerInvoice::class) && Schema::hasTable('tenant_customer_invoices')) {
                $dueInvoicesCount = TenantCustomerInvoice::where('tenant_id', $tenant->id)
                    ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId))
                    ->whereIn('status', ['unpaid', 'due', 'partial', 'overdue'])
                    ->count();
            }

            $totalBilledDenominator = $paidInvoicesTotal + $totalOutstandingDue;
            if ($totalBilledDenominator > 0) {
                $collectionRate = round(($paidInvoicesTotal / $totalBilledDenominator) * 100, 1);
            }
        }

        // 6. Network & Reseller Hardware Metrics
        $routerCount = $canViewRouters && Schema::hasTable('tenant_routers') ? TenantRouter::where('tenant_id', $tenant->id)->count() : 0;
        $onlineRouters = $canViewRouters && Schema::hasTable('tenant_routers') ? TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->count() : 0;
        $offlineRouters = max(0, $routerCount - $onlineRouters);
        $lastRouterSyncAt = null;
        if ($canViewRouters && $routerCount > 0 && Schema::hasColumn('tenant_routers', 'last_synced_at')) {
            $lastRouterSyncAt = TenantRouter::where('tenant_id', $tenant->id)->max('last_synced_at');
        }
        $hasOnlineColumn = Schema::hasTable('tenant_customers') && Schema::hasColumn('tenant_customers', 'is_online');
        $oltCount = $canViewOlts && Schema::hasTable('tenant_olts') ? TenantOlt::where('tenant_id', $tenant->id)->count() : 0;
        $onuCount = $canViewOnus && Schema::hasTable('tenant_onus') ? TenantOnu::where('tenant_id', $tenant->id)->count() : 0;
        $resellerCount = $canViewResellers && Schema::hasTable('tenant_resellers') ? TenantReseller::where('tenant_id', $tenant->id)->count() : 0;

        $totalBandwidthMbps = 0.0;
        if (($canViewRouters || $canViewOnline) && class_exists(TenantUpstreamLink::class) && Schema::hasTable('tenant_upstream_links')) {
            $totalBandwidthMbps = (float) TenantUpstreamLink::where('tenant_id', $tenant->id)
                ->where('status', 'ACTIVE')
                ->sum('total_mbps');
        }
        if ($totalBandwidthMbps <= 0 && $canViewRouters && Schema::hasTable('tenant_routers') && Schema::hasColumn('tenant_routers', 'bandwidth_capacity_mbps')) {
            $totalBandwidthMbps = (float) TenantRouter::where('tenant_id', $tenant->id)->sum('bandwidth_capacity_mbps');
        }

        $cacheScope = $resellerId ? "r{$resellerId}" : 'isp';
        $cachedNetworkLive = ($canViewRouters || $canViewOnline)
            ? Cache::get("dashboard-network-live:{$tenant->id}:{$cacheScope}")
            : null;

        // 7. Support Tickets, Field Jobs & Installations
        $openTicketsCount = 0;
        $recentTickets = collect();
        if ($canViewTickets && Schema::hasTable('support_tickets')) {
            $ticketQuery = SupportTicket::where('tenant_id', $tenant->id)
                ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId));
            $openTicketsCount = (clone $ticketQuery)->whereIn('status', ['open', 'in_progress', 'pending', 'answered'])->count();
            $recentTickets = (clone $ticketQuery)->latest('id')->limit(4)->get();
        }

        $pendingFieldJobsCount = 0;
        if ($canViewFieldJobs && Schema::hasTable('tenant_field_jobs')) {
            $fieldJobQuery = TenantFieldJob::where('tenant_id', $tenant->id)->whereIn('status', ['pending', 'assigned']);
            if (in_array($user?->role ?? '', ['isp_technician', 'isp_lineman'], true) && Schema::hasColumn('tenant_field_jobs', 'assigned_to')) {
                $fieldJobQuery->where('assigned_to', $user->id);
            }
            $pendingFieldJobsCount = $fieldJobQuery->count();
        }

        $pendingInstallationsCount = 0;
        if ($canViewInstallations && Schema::hasTable('tenant_installation_tasks')) {
            $pendingInstallationsCount = TenantInstallationTask::where('tenant_id', $tenant->id)
                ->whereIn('status', ['pending', 'in_progress', 'scheduled'])
                ->count();
        }

        // 8. Unified Recent Activities Feed (100% real DB events, permission-scoped)
        $recentActivities = collect();
        foreach ($recentCustomers as $cust) {
            $recentActivities->push([
                'type'  => 'customer',
                'icon'  => 'fa-wifi',
                'bg'    => 'bg-emerald-50 text-emerald-600 border-emerald-200',
                'dot'   => 'bg-emerald-500',
                'title' => __('New connection: :name', ['name' => $cust->name ?? $cust->username ?? __('Subscriber')]),
                'href'  => route('tenant.customers.show', $cust->id),
                'time'  => $cust->created_at,
            ]);
        }
        foreach ($recentPayments as $pay) {
            $recentActivities->push([
                'type'   => 'payment',
                'icon'   => 'fa-receipt',
                'bg'     => 'bg-cyan-50 text-cyan-600 border-cyan-200',
                'dot'    => 'bg-cyan-500',
                'title'  => __('Payment received'),
                'amount' => (float) $pay->amount,
                'meta'   => $pay->customer?->name ?? $pay->invoice_no ?? ('#' . $pay->id),
                'href'   => route('tenant.finance.payments'),
                'time'   => $pay->created_at,
            ]);
        }
        foreach ($recentTickets as $tkt) {
            $isUrgent = in_array($tkt->priority ?? '', ['high', 'urgent', 'critical'], true);
            $recentActivities->push([
                'type'  => 'ticket',
                'icon'  => $isUrgent ? 'fa-triangle-exclamation' : 'fa-ticket',
                'bg'    => $isUrgent ? 'bg-amber-50 text-amber-600 border-amber-200' : 'bg-blue-50 text-blue-600 border-blue-200',
                'dot'   => $isUrgent ? 'bg-amber-500' : 'bg-sky-500',
                'title' => \Illuminate\Support\Str::limit($tkt->subject ?? __('Support Ticket'), 38),
                'href'  => route('tenant.tickets.show', $tkt->id),
                'time'  => $tkt->created_at,
            ]);
        }
        $recentActivities = $recentActivities->sortByDesc('time')->take(5)->values();

        // 9. Subscription & Wallet Balance
        $recentInvoices = collect();
        $daysRemaining = null;
        if ($canViewSubscription) {
            if (method_exists($tenant, 'invoices')) {
                $recentInvoices = $tenant->invoices()->latest()->limit(5)->get();
            }
            if ($tenant->subscription_expires_at) {
                $daysRemaining = (int) now()->diffInDays($tenant->subscription_expires_at, false);
            }
        } elseif ($isReseller && $reseller?->panel_expiry_date) {
            $daysRemaining = (int) now()->diffInDays($reseller->panel_expiry_date, false);
        }

        $availableBalance = $canViewWallet
            ? (float) ($reseller?->total_available_balance ?? (($reseller?->wallet_balance ?? 0) + ($reseller?->credit_limit ?? 0)))
            : null;

        return view('tenant.dashboard', compact(
            'tenant',
            'user',
            'reseller',
            'isReseller',
            'period',
            'availableBalance',
            'canViewCustomers',
            'canViewOnline',
            'canViewBilling',
            'canViewRouters',
            'canViewOlts',
            'canViewOnus',
            'canViewResellers',
            'canViewTickets',
            'canViewFieldJobs',
            'canViewInstallations',
            'canViewSubscription',
            'canViewWallet',
            'totalCustomers',
            'activeCustomers',
            'expiredCustomers',
            'dueCustomers',
            'dueInvoicesCount',
            'customerGrowthPct',
            'packageBreakdown',
            'onlineSessionsCount',
            'hasOnlineColumn',
            'todayCollection',
            'thisMonthCollection',
            'monthlyRevenue',
            'paidInvoicesTotal',
            'revenueGrowthPct',
            'collectionRate',
            'paymentMethodBreakdown',
            'totalOutstandingDue',
            'expiredOnlyCount',
            'expiredDueAmount',
            'activeDueCount',
            'activeDueAmount',
            'dailyCollectionBars',
            'routerCount',
            'onlineRouters',
            'offlineRouters',
            'lastRouterSyncAt',
            'oltCount',
            'onuCount',
            'resellerCount',
            'totalBandwidthMbps',
            'cachedNetworkLive',
            'openTicketsCount',
            'pendingFieldJobsCount',
            'pendingInstallationsCount',
            'newConnectionsThisMonth',
            'recentCustomers',
            'recentPayments',
            'recentActivities',
            'recentInvoices',
            'daysRemaining'
        ));
    }

    /**
     * Return the current tenant-scoped seven-day collection series for the dashboard chart.
     */
    public function collectionTrendLive(Request $request)
    {
        $user = Auth::user();
        $canViewBilling = $user && (
            $user->hasPermission('billing.invoices')
            || $user->hasPermission('billing.collect')
            || $user->hasPermission('billing.payments_view')
            || $user->hasPermission('billing.cash_handover')
            || $user->hasPermission('reports.collection')
        );

        abort_unless($canViewBilling, 403);

        $isReseller = method_exists($user, 'isResellerUser') && $user->isResellerUser();
        $reseller = $isReseller
            ? ($user->reseller
                ?? ($user->reseller_id ? TenantReseller::find($user->reseller_id) : null)
                ?? ($user->tenant_id ? TenantReseller::where('tenant_id', $user->tenant_id)->first() : null))
            : null;
        $tenant = $reseller?->tenant
            ?? $user?->tenant
            ?? ($user?->tenant_id ? Tenant::find($user->tenant_id) : null)
            ?? (session('tenant_id') ? Tenant::find(session('tenant_id')) : null);

        if (! $tenant || ! Schema::hasTable('tenant_customer_payments')) {
            return response()->json(['success' => false, 'message' => __('Collection data is unavailable.')], 404);
        }

        $isCollectorRole = in_array($user->role ?? '', ['isp_collector', 'collector', 'reseller_collector'], true);
        $hasCollectedBy = Schema::hasColumn('tenant_customer_payments', 'collected_by');
        $period = in_array($request->query('period'), ['7d', '30d', 'month'], true) ? $request->query('period') : 'month';
        $trendDays = $period === '7d' ? 6 : ($period === 'month' ? max(0, now()->day - 1) : 29);

        $paymentQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->when($reseller?->id, fn ($query) => $query->where('reseller_id', $reseller->id))
            ->when($isCollectorRole && $hasCollectedBy, fn ($query) => $query->where('collected_by', $user->id));
        $dailyTotals = (clone $paymentQuery)
            ->where('created_at', '>=', now()->subDays($trendDays)->startOfDay())
            ->selectRaw('DATE(created_at) as day, SUM(amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $bars = [];
        for ($daysAgo = $trendDays; $daysAgo >= 0; $daysAgo--) {
            $date = now()->subDays($daysAgo);
            $amount = (float) ($dailyTotals[$date->toDateString()] ?? 0);
            $bars[] = [
                'label' => $trendDays <= 7 ? $date->format('D') : $date->format('d'),
                'date' => $date->format('d M'),
                'amount' => $amount,
                'formatted' => currency($amount),
            ];
        }

        $max = max(1, collect($bars)->max('amount'));

        return response()->json([
            'success' => true,
            'bars' => $bars,
            'today_formatted' => currency((float) ((clone $paymentQuery)->whereDate('created_at', today())->sum('amount') ?? 0)),
            'axis_labels' => [currency($max), currency($max * 0.5), currency(0)],
        ]);
    }

    /**
     * Real-time cached MikroTik router & bandwidth snapshot for the dashboard Network Overview.
     */
    public function networkLive(Request $request, MikrotikApiService $apiService)
    {
        $user = Auth::user();
        $isReseller = $user && method_exists($user, 'isResellerUser') && $user->isResellerUser();
        $resellerId = $isReseller ? ($user->reseller_id ?: null) : null;

        $tenant = $user?->tenant
            ?? ($user?->tenant_id ? Tenant::find($user->tenant_id) : null)
            ?? (session('tenant_id') ? Tenant::find(session('tenant_id')) : null);

        if (!$tenant) {
            return response()->json(['success' => false, 'message' => 'Tenant not found'], 404);
        }

        $cacheScope = $resellerId ? "r{$resellerId}" : 'isp';
        $payload = Cache::remember("dashboard-network-live:{$tenant->id}:{$cacheScope}", 5, function () use ($tenant, $resellerId, $isReseller, $apiService) {
            $routers = Schema::hasTable('tenant_routers')
                ? TenantRouter::where('tenant_id', $tenant->id)->get()
                : collect();

            $scopedUsernames = [];
            if (Schema::hasTable('tenant_customers')) {
                $scopedUsernames = TenantCustomer::where('tenant_id', $tenant->id)
                    ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId))
                    ->whereNotNull('username')
                    ->pluck('username')
                    ->map(fn ($u) => strtolower(trim((string) $u)))
                    ->filter()
                    ->flip()
                    ->all();
            }

            $totalRouters = $isReseller ? 0 : $routers->count();
            $onlineRouters = $isReseller ? 0 : $routers->where('status', 'online')->count();
            $apiOnline = 0;
            $pppoeSessions = 0;
            $rxBps = 0;
            $txBps = 0;
            $hasLiveTraffic = false;

            foreach ($routers->where('is_active', true)->where('connection_type', '!=', 'radius')->take(5) as $router) {
                $sessions = $apiService->getPppoeSessionBytes($router);
                if (is_array($sessions)) {
                    $hasLiveTraffic = true;
                    foreach ($sessions as $sess) {
                        $uname = strtolower(trim((string) ($sess['username'] ?? '')));
                        if ($uname !== '' && isset($scopedUsernames[$uname])) {
                            $pppoeSessions++;
                        }
                    }
                }

                if (!$isReseller) {
                    $snap = $apiService->getOverviewSnapshot($router);
                    if (!empty($snap['success'])) {
                        $apiOnline++;
                        $hasLiveTraffic = true;
                        $rxBps += (int) ($snap['traffic']['rx_bps'] ?? 0);
                        $txBps += (int) ($snap['traffic']['tx_bps'] ?? 0);
                    }
                }
            }

            if (!$isReseller && $apiOnline > 0) {
                $onlineRouters = max($onlineRouters, $apiOnline);
            }
            if (!$hasLiveTraffic && Schema::hasTable('tenant_customers') && Schema::hasColumn('tenant_customers', 'is_online')) {
                $pppoeSessions = TenantCustomer::where('tenant_id', $tenant->id)
                    ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId))
                    ->where('is_online', true)
                    ->count();
            }

            $totalBandwidthMbps = 0.0;
            if (!$isReseller) {
                if (class_exists(TenantUpstreamLink::class) && Schema::hasTable('tenant_upstream_links')) {
                    $totalBandwidthMbps = (float) TenantUpstreamLink::where('tenant_id', $tenant->id)
                        ->where('status', 'ACTIVE')
                        ->sum('total_mbps');
                }
                if ($totalBandwidthMbps <= 0 && Schema::hasColumn('tenant_routers', 'bandwidth_capacity_mbps')) {
                    $totalBandwidthMbps = (float) $routers->sum('bandwidth_capacity_mbps');
                }
            }

            $rxMbps = round($rxBps / 1000000, 2);
            $txMbps = round($txBps / 1000000, 2);
            $currentUsageMbps = (!$isReseller && $hasLiveTraffic) ? round(max($rxMbps, $txMbps), 2) : null;
            $utilizationPercent = ($currentUsageMbps !== null && $totalBandwidthMbps > 0)
                ? min(100, (int) round(($currentUsageMbps / $totalBandwidthMbps) * 100))
                : null;

            return [
                'success' => true,
                'total_routers' => $totalRouters,
                'online_routers' => $onlineRouters,
                'pppoe_sessions' => $pppoeSessions,
                'has_live_traffic' => $hasLiveTraffic,
                'rx_mbps' => $rxMbps,
                'tx_mbps' => $txMbps,
                'current_usage_mbps' => $currentUsageMbps,
                'total_bandwidth_mbps' => $totalBandwidthMbps,
                'utilization_percent' => $utilizationPercent,
                'synced_at' => now()->format('H:i:s'),
            ];
        });

        return response()->json($payload);
    }
}
