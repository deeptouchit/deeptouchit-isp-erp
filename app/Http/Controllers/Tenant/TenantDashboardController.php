<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Collector\TenantCollectorDashboardController;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerPayment;
use App\Models\TenantFieldJob;
use App\Models\TenantInstallationTask;
use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Models\TenantReseller;
use App\Models\TenantRouter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        if ($user && in_array($user->role ?? '', ['isp_collector', 'collector'], true) && ($user->hasPermission('billing.collect') || $user->hasPermission('billing.cash_handover'))) {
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

        // 4. Customer Metrics
        $totalCustomers = 0;
        $activeCustomers = 0;
        $expiredCustomers = 0;
        $dueCustomers = 0;
        $onlineSessionsCount = 0;
        $totalOutstandingDue = 0;
        $recentCustomers = collect();

        if (($canViewCustomers || $canViewOnline || $canViewBilling) && Schema::hasTable('tenant_customers')) {
            $customerQuery = TenantCustomer::where('tenant_id', $tenant->id)
                ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId));

            if ($canViewCustomers) {
                $totalCustomers = (clone $customerQuery)->count();
                $activeCustomers = (clone $customerQuery)->where('status', 'active')->count();
                $expiredCustomers = (clone $customerQuery)->whereIn('status', ['expired', 'suspended', 'inactive'])->count();
                $dueCustomers = (clone $customerQuery)->where('due_amount', '>', 0)->count();
                $recentCustomers = (clone $customerQuery)->with('package')->latest('id')->limit(5)->get();
            }
            if ($canViewOnline && Schema::hasColumn('tenant_customers', 'is_online')) {
                $onlineSessionsCount = (clone $customerQuery)->where('is_online', true)->count();
            }
            if ($canViewBilling) {
                $totalOutstandingDue = (float) ((clone $customerQuery)->sum('due_amount') ?? 0);
            }
        }

        // 5. Financial Metrics
        $todayCollection = 0;
        $monthlyRevenue = 0;
        $recentPayments = collect();

        if ($canViewBilling && Schema::hasTable('tenant_customer_payments')) {
            $paymentQuery = TenantCustomerPayment::where('tenant_id', $tenant->id)
                ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId));

            $todayCollection = (float) ((clone $paymentQuery)->whereDate('created_at', today())->sum('amount') ?? 0);
            $monthlyRevenue = (float) ((clone $paymentQuery)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->sum('amount') ?? 0);
            $recentPayments = (clone $paymentQuery)->with('customer')->latest('id')->limit(5)->get();
        }

        // 6. Network & Reseller Hardware Metrics
        $routerCount = $canViewRouters && Schema::hasTable('tenant_routers') ? TenantRouter::where('tenant_id', $tenant->id)->count() : 0;
        $onlineRouters = $canViewRouters && Schema::hasTable('tenant_routers') ? TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->count() : 0;
        $oltCount = $canViewOlts && Schema::hasTable('tenant_olts') ? TenantOlt::where('tenant_id', $tenant->id)->count() : 0;
        $onuCount = $canViewOnus && Schema::hasTable('tenant_onus') ? TenantOnu::where('tenant_id', $tenant->id)->count() : 0;
        $resellerCount = $canViewResellers && Schema::hasTable('tenant_resellers') ? TenantReseller::where('tenant_id', $tenant->id)->count() : 0;

        // 7. Support Tickets, Field Jobs & Installations
        $openTicketsCount = 0;
        if ($canViewTickets && Schema::hasTable('support_tickets')) {
            $openTicketsCount = SupportTicket::where('tenant_id', $tenant->id)
                ->when($resellerId, fn ($q) => $q->where('reseller_id', $resellerId))
                ->whereIn('status', ['open', 'in_progress', 'pending', 'answered'])
                ->count();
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

        // 8. Subscription & Wallet Balance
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
