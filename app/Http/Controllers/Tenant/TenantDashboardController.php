<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Collector\TenantCollectorDashboardController;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerPayment;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantFieldJob;
use App\Models\TenantInstallationTask;
use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Models\TenantReseller;
use App\Models\TenantRouter;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class TenantDashboardController extends Controller
{
    /**
     * Display the ISP Tenant Landing Dashboard
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // 1. Reseller Sub-ISP Partner Tier -> render reseller-scoped dashboard in unified controller
        if ($user && method_exists($user, 'isResellerUser') && $user->isResellerUser()) {
            return $this->resellerDashboard($request, $user);
        }

        // 2. ISP Core Collector Tier -> Render Collector Hub at /admin/dashboard only if permitted
        if ($user && ((method_exists($user, 'isResellerCollector') && $user->isResellerCollector()) || in_array($user->role ?? '', ['isp_collector', 'collector'], true)) && ($user->hasPermission('billing.collect') || $user->hasPermission('billing.cash_handover'))) {
            return app()->make(TenantCollectorDashboardController::class)->index($request);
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
            abort(404, 'ISP Tenant record not found.');
        }

        if (method_exists($tenant, 'loadMissing')) {
            $tenant->loadMissing(['plan', 'activeSubscription']);
        }

        $canViewCustomers = $user && ($user->hasPermission('customers.view') || $user->hasPermission('customers.access'));
        $canViewOnline = $user && ($user->hasPermission('customers.online') || $user->hasPermission('customers.online_access'));
        $canViewBilling = $user && (
            $user->hasPermission('billing.invoices')
            || $user->hasPermission('billing.collect')
            || $user->hasPermission('billing.payments_view')
            || $user->hasPermission('billing.cash_handover')
            || $user->hasPermission('reports.collection')
        );
        $canViewRouters = $user && ($user->hasPermission('network.routers') || $user->hasPermission('network.routers_access'));
        $canViewOlts = $user && ($user->hasPermission('network.olts_onus') || $user->hasPermission('network.olt_access'));
        $canViewOnus = $user && ($user->hasPermission('network.onu_view') || $user->hasPermission('network.onu_access') || $user->hasPermission('network.olts_onus'));
        $canViewResellers = $user && ($user->hasPermission('resellers.view') || $user->hasPermission('resellers.access'));
        $canViewTickets = $user && ($user->hasPermission('support.tickets') || $user->hasPermission('support.tickets_access'));
        $canViewFieldJobs = $user && ($user->hasPermission('support.field_jobs') || $user->hasPermission('support.field_jobs_access'));
        $canViewInstallations = $user && ($user->hasPermission('support.installations') || $user->hasPermission('support.installations_access'));
        $canViewSubscription = $user && ($user->hasPermission('subscription.view') || $user->hasPermission('subscription.access') || $user->hasPermission('subscription.invoices'));

        // Customer Metrics (only when permitted)
        $totalCustomers = 0;
        $activeCustomers = 0;
        $expiredCustomers = 0;
        $dueCustomers = 0;
        $onlineSessionsCount = 0;
        $recentCustomers = collect();

        if (($canViewCustomers || $canViewOnline) && class_exists(TenantCustomer::class) && Schema::hasTable('tenant_customers')) {
            $customerQuery = TenantCustomer::where('tenant_id', $tenant->id);
            if ($canViewCustomers) {
                $totalCustomers = (clone $customerQuery)->count();
                $activeCustomers = (clone $customerQuery)->where('status', 'active')->count();
                $expiredCustomers = (clone $customerQuery)->whereIn('status', ['expired', 'suspended', 'inactive'])->count();
                $dueCustomers = (clone $customerQuery)->where('due_amount', '>', 0)->count();
                $recentCustomers = (clone $customerQuery)->latest()->limit(5)->get();
            }
            if ($canViewOnline && Schema::hasColumn('tenant_customers', 'is_online')) {
                $onlineSessionsCount = (clone $customerQuery)->where('is_online', true)->count();
            }
        }

        // Financial Metrics (only when permitted)
        $todayCollection = 0;
        $monthlyRevenue = 0;
        $totalOutstandingDue = 0;
        $recentPayments = collect();

        if ($canViewBilling) {
            if (class_exists(TenantCustomerPayment::class) && Schema::hasTable('tenant_customer_payments')) {
                $todayCollection = TenantCustomerPayment::where('tenant_id', $tenant->id)
                    ->whereDate('created_at', today())
                    ->sum('amount') ?? 0;

                $monthlyRevenue = TenantCustomerPayment::where('tenant_id', $tenant->id)
                    ->whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->sum('amount') ?? 0;

                $recentPayments = TenantCustomerPayment::where('tenant_id', $tenant->id)
                    ->with('customer')
                    ->latest()
                    ->limit(5)
                    ->get();
            }

            if (class_exists(TenantCustomer::class) && Schema::hasTable('tenant_customers')) {
                $totalOutstandingDue = TenantCustomer::where('tenant_id', $tenant->id)->sum('due_amount') ?? 0;
            }
        }

        // Network & Reseller metrics (only when permitted)
        $routerCount = 0;
        $onlineRouters = 0;
        $oltCount = 0;
        $onuCount = 0;
        $resellerCount = 0;

        if ($canViewRouters && class_exists(TenantRouter::class) && Schema::hasTable('tenant_routers')) {
            $routerCount = TenantRouter::where('tenant_id', $tenant->id)->count();
            $onlineRouters = TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->count();
        }
        if ($canViewOlts && class_exists(TenantOlt::class) && Schema::hasTable('tenant_olts')) {
            $oltCount = TenantOlt::where('tenant_id', $tenant->id)->count();
        }
        if ($canViewOnus && class_exists(TenantOnu::class) && Schema::hasTable('tenant_onus')) {
            $onuCount = TenantOnu::where('tenant_id', $tenant->id)->count();
        }
        if ($canViewResellers && class_exists(TenantReseller::class) && Schema::hasTable('tenant_resellers')) {
            $resellerCount = TenantReseller::where('tenant_id', $tenant->id)->count();
        }

        // Support tickets, Field jobs & Installations (only when permitted)
        $openTicketsCount = 0;
        if ($canViewTickets && method_exists($tenant, 'tickets')) {
            $openTicketsCount = $tenant->tickets()->whereIn('status', ['open', 'in_progress', 'pending'])->count();
        }

        $pendingFieldJobsCount = 0;
        if ($canViewFieldJobs && class_exists(TenantFieldJob::class) && Schema::hasTable('tenant_field_jobs')) {
            $fieldJobQuery = TenantFieldJob::where('tenant_id', $tenant->id)->whereIn('status', ['pending', 'assigned']);
            if (in_array($user?->role ?? '', ['isp_technician', 'isp_lineman'], true) && Schema::hasColumn('tenant_field_jobs', 'assigned_to')) {
                $fieldJobQuery->where('assigned_to', $user->id);
            }
            $pendingFieldJobsCount = $fieldJobQuery->count();
        }

        $pendingInstallationsCount = 0;
        if ($canViewInstallations && class_exists(TenantInstallationTask::class) && Schema::hasTable('tenant_installation_tasks')) {
            $pendingInstallationsCount = TenantInstallationTask::where('tenant_id', $tenant->id)
                ->whereIn('status', ['pending', 'in_progress', 'scheduled'])
                ->count();
        }

        // Recent SaaS Invoices & Subscription expiry (only when permitted)
        $recentInvoices = collect();
        $daysRemaining = null;
        if ($canViewSubscription) {
            if (method_exists($tenant, 'invoices')) {
                $recentInvoices = $tenant->invoices()->latest()->limit(5)->get();
            }
            if ($tenant->subscription_expires_at) {
                $daysRemaining = (int) now()->diffInDays($tenant->subscription_expires_at, false);
            }
        }

        return view('tenant.dashboard', compact(
            'tenant',
            'user',
            'totalCustomers',
            'activeCustomers',
            'expiredCustomers',
            'dueCustomers',
            'onlineSessionsCount',
            'todayCollection',
            'monthlyRevenue',
            'totalOutstandingDue',
            'routerCount',
            'onlineRouters',
            'oltCount',
            'onuCount',
            'resellerCount',
            'openTicketsCount',
            'pendingFieldJobsCount',
            'pendingInstallationsCount',
            'recentCustomers',
            'recentPayments',
            'recentInvoices',
            'daysRemaining'
        ));
    }

    /**
     * Render unified dashboard for Sub-ISP Reseller Partners & Reseller Collectors.
     */
    private function resellerDashboard(Request $request, User $authUser)
    {
        if ($authUser->isResellerCollector()) {
            return app(TenantCollectorDashboardController::class)->resellerCollectorDashboard($request);
        }

        $reseller = $authUser->reseller;
        if (!$reseller && $authUser->reseller_id) {
            $reseller = TenantReseller::find($authUser->reseller_id);
        }
        if (!$reseller && $authUser->tenant_id) {
            $reseller = TenantReseller::where('tenant_id', $authUser->tenant_id)->first();
        }
        $tenant = $reseller?->tenant ?? ($authUser->tenant ?? Tenant::first());
        $resellerId = $reseller?->id;
        $tenantId = $tenant?->id;

        $canViewCustomers = $authUser->hasPermission('customers.view') || $authUser->hasPermission('customers.access');
        $canViewOnline = $authUser->hasPermission('customers.online') || $authUser->hasPermission('customers.online_access');
        $canViewBilling = $authUser->hasPermission('billing.invoices')
            || $authUser->hasPermission('billing.collect')
            || $authUser->hasPermission('billing.payments_view')
            || $authUser->hasPermission('billing.cash_handover')
            || $authUser->hasPermission('reports.collection');
        $canViewTickets = $authUser->hasPermission('support.tickets') || $authUser->hasPermission('support.tickets_access');
        $canViewWallet = $authUser->hasPermission('resellers.recharge')
            || $authUser->hasPermission('resellers.wallet')
            || $authUser->hasPermission('resellers.ledger');

        $totalCustomers = 0;
        $activeCustomers = 0;
        $dueCustomers = 0;
        $expiredCustomers = 0;
        $onlineSessionsCount = 0;
        $totalOutstandingDue = 0.0;
        $recentCustomers = collect();

        if ($canViewCustomers || $canViewOnline || $canViewBilling) {
            $customerQuery = TenantCustomer::where('tenant_id', $tenantId)->where('reseller_id', $resellerId);
            if ($canViewCustomers) {
                $totalCustomers = (clone $customerQuery)->count();
                $activeCustomers = (clone $customerQuery)->where('status', 'active')->count();
                $dueCustomers = (clone $customerQuery)->where('due_amount', '>', 0)->count();
                $expiredCustomers = (clone $customerQuery)->whereIn('status', ['expired', 'suspended', 'inactive'])->count();
                $recentCustomers = (clone $customerQuery)->with('package')->latest('id')->limit(5)->get();
            }
            if ($canViewOnline && Schema::hasColumn('tenant_customers', 'is_online')) {
                $onlineSessionsCount = (clone $customerQuery)->where('is_online', true)->count();
            }
            if ($canViewBilling) {
                $totalOutstandingDue = (float) (clone $customerQuery)->sum('due_amount');
            }
        }

        $todayCollection = 0.0;
        $monthlyRevenue = 0.0;
        $recentPayments = collect();
        $recentInvoices = collect();

        if ($canViewBilling) {
            $todayCollection = (float) TenantCustomerPayment::where('tenant_id', $tenantId)
                ->where('reseller_id', $resellerId)
                ->whereDate('created_at', now()->toDateString())
                ->sum('amount');

            $monthlyRevenue = (float) TenantCustomerPayment::where('tenant_id', $tenantId)
                ->where('reseller_id', $resellerId)
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->sum('amount');

            $recentPayments = TenantCustomerPayment::with('customer')
                ->where('tenant_id', $tenantId)
                ->where('reseller_id', $resellerId)
                ->latest('id')
                ->limit(5)
                ->get();

            $recentInvoices = TenantCustomerInvoice::with('customer')
                ->where('tenant_id', $tenantId)
                ->where('reseller_id', $resellerId)
                ->latest('id')
                ->limit(5)
                ->get();
        }

        $openTicketsCount = $canViewTickets
            ? SupportTicket::where('tenant_id', $tenantId)
                ->where('reseller_id', $resellerId)
                ->whereIn('status', ['open', 'in_progress', 'answered'])
                ->count()
            : 0;

        $routerCount = 0;
        $onlineRouters = 0;
        $oltCount = 0;
        $onuCount = 0;
        $resellerCount = 0;
        $pendingFieldJobsCount = 0;
        $pendingInstallationsCount = 0;
        $daysRemaining = $reseller?->panel_expiry_date
            ? (int) now()->diffInDays($reseller->panel_expiry_date, false)
            : null;
        $user = $authUser;
        $availableBalance = $canViewWallet
            ? (float) ($reseller?->total_available_balance ?? (($reseller?->wallet_balance ?? 0) + ($reseller?->credit_limit ?? 0)))
            : null;

        return view('tenant.dashboard', compact(
            'tenant',
            'user',
            'reseller',
            'availableBalance',
            'totalCustomers',
            'activeCustomers',
            'expiredCustomers',
            'dueCustomers',
            'onlineSessionsCount',
            'todayCollection',
            'monthlyRevenue',
            'totalOutstandingDue',
            'routerCount',
            'onlineRouters',
            'oltCount',
            'onuCount',
            'resellerCount',
            'openTicketsCount',
            'pendingFieldJobsCount',
            'pendingInstallationsCount',
            'recentCustomers',
            'recentPayments',
            'recentInvoices',
            'daysRemaining'
        ));
    }
}
