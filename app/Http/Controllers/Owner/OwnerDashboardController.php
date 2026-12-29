<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\SaasInvoice;
use App\Models\SaasPlan;
use App\Models\SecurityAuditLog;
use App\Models\Setting;
use App\Models\SmsLog;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantWallet;
use App\Services\SmsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OwnerDashboardController extends Controller
{
    public function index()
    {
        // 1. Tenant Overview Metrics
        $totalTenants = Tenant::count();
        $activeTenants = Tenant::where('status', 'active')->count();
        $suspendedTenants = Tenant::where('status', 'suspended')->count();
        $expiringSoonTenants = Tenant::where('status', 'active')
            ->whereNotNull('subscription_expires_at')
            ->whereBetween('subscription_expires_at', [now(), now()->addDays(7)])
            ->count();

        $totalCustomers = Schema::hasTable('tenant_customers')
            ? (int) DB::table('tenant_customers')->count()
            : 0;

        // 2. Financial & Revenue Metrics (real values, zero fake fallbacks)
        $mrr = (float) Tenant::where('tenants.status', 'active')
            ->join('saas_plans', 'tenants.saas_plan_id', '=', 'saas_plans.id')
            ->sum('saas_plans.monthly_price');

        $collectedThisMonth = (float) SaasInvoice::where('status', 'paid')
            ->whereBetween(DB::raw('COALESCE(paid_at, updated_at)'), [now()->startOfMonth(), now()->endOfMonth()])
            ->sum(DB::raw('CASE WHEN paid_amount > 0 THEN paid_amount ELSE amount END'));

        $totalRevenue = (float) SaasInvoice::where('status', 'paid')
            ->sum(DB::raw('CASE WHEN paid_amount > 0 THEN paid_amount ELSE amount END'));

        $pendingInvoicesQuery = SaasInvoice::whereIn('status', ['unpaid', 'overdue', 'partially_paid']);
        $pendingInvoicesCount = (int) (clone $pendingInvoicesQuery)->count();
        $pendingInvoicesAmount = (float) (clone $pendingInvoicesQuery)
            ->sum(DB::raw('GREATEST(COALESCE(due_amount, amount - COALESCE(paid_amount, 0) - COALESCE(credit_amount, 0)), 0)'));

        // 3. Support Tickets Metrics
        $openTicketsCount = SupportTicket::whereIn('status', ['open', 'in_progress', 'answered'])->count();
        $urgentTicketsCount = SupportTicket::whereIn('status', ['open', 'in_progress'])
            ->where('priority', 'urgent')
            ->count();
        $recentTickets = SupportTicket::with(['tenant', 'user'])
            ->whereIn('status', ['open', 'in_progress', 'answered'])
            ->latest('last_reply_at')
            ->take(5)
            ->get();

        // 4. Plans Summary
        $totalPlans = SaasPlan::count();
        $activePlans = SaasPlan::where('is_active', true)->count();

        // 5. Real System, Gateway & Security Health
        $totalWalletBalance = (float) (TenantWallet::sum('balance') ?? 0);
        $totalSmsSent = Schema::hasTable('sms_logs') ? (int) SmsLog::accepted()->count() : 0;
        $smsSentToday = Schema::hasTable('sms_logs') ? (int) SmsLog::whereDate('created_at', today())->count() : 0;
        $smsBalanceInfo = Cache::remember('owner.dashboard.sms_balance', 120, fn () => SmsService::getBalance());

        $totalPaymentGateways = Schema::hasTable('payment_gateways')
            ? (int) DB::table('payment_gateways')->count()
            : 0;
        $activePaymentGateways = Schema::hasTable('payment_gateways')
            ? (int) DB::table('payment_gateways')->where('is_active', 1)->count()
            : 0;

        $failedJobsCount = Schema::hasTable('failed_jobs')
            ? (int) DB::table('failed_jobs')->count()
            : 0;

        $failedLogins24h = Schema::hasTable('security_audit_logs')
            ? (int) SecurityAuditLog::where('event_type', 'auth_failed')
                ->where('created_at', '>=', now()->subDay())
                ->count()
            : 0;

        // 6. Recent Tenants & SaaS Invoices
        $recentTenants = Tenant::with(['plan'])->latest()->take(6)->get();
        $recentInvoices = SaasInvoice::with(['tenant', 'plan'])->latest()->take(6)->get();

        // 7. Currency & Platform Host (dynamic settings, no hardcoded legacy domain)
        $currencySymbol = (string) (Setting::get('currency_symbol', null, null) ?: Setting::get('currency_code', null, null) ?: '');
        $currencyCode = (string) (Setting::get('currency_code', null, null) ?: $currencySymbol);
        $platformDomain = parse_url((string) config('app.url'), PHP_URL_HOST) ?: request()->getHost();

        // 8. Last 6 Months Revenue (paid_amount by paid_at) & Tenant Growth
        $chartLabels = [];
        $chartRevenue = [];
        $chartTenants = [];

        $chartStart = now()->subMonths(5)->startOfMonth();
        $chartInvoices = SaasInvoice::where('status', 'paid')
            ->whereRaw('COALESCE(paid_at, updated_at) >= ?', [$chartStart])
            ->get(['paid_at', 'updated_at', 'paid_amount', 'amount']);

        $chartTenantRows = Tenant::where('created_at', '>=', $chartStart)
            ->get(['created_at']);
        $runningTenantCount = Tenant::where('created_at', '<', $chartStart)->count();

        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $chartLabels[] = $month->format('M Y');

            $rev = $chartInvoices
                ->filter(function ($invoice) use ($month) {
                    $effectiveDate = $invoice->paid_at ?? $invoice->updated_at;
                    return $effectiveDate && $effectiveDate->isSameMonth($month);
                })
                ->sum(fn ($invoice) => (float) ($invoice->paid_amount > 0 ? $invoice->paid_amount : $invoice->amount));
            $chartRevenue[] = round((float) $rev, 2);

            $runningTenantCount += $chartTenantRows
                ->filter(fn ($tenant) => $tenant->created_at && $tenant->created_at->isSameMonth($month))
                ->count();
            $chartTenants[] = $runningTenantCount;
        }

        $hasRevenueHistory = collect($chartRevenue)->sum() > 0;

        return view('owner.dashboard', compact(
            'totalTenants',
            'activeTenants',
            'suspendedTenants',
            'expiringSoonTenants',
            'totalCustomers',
            'mrr',
            'collectedThisMonth',
            'totalRevenue',
            'pendingInvoicesCount',
            'pendingInvoicesAmount',
            'openTicketsCount',
            'urgentTicketsCount',
            'recentTickets',
            'totalPlans',
            'activePlans',
            'totalWalletBalance',
            'totalSmsSent',
            'smsSentToday',
            'smsBalanceInfo',
            'totalPaymentGateways',
            'activePaymentGateways',
            'failedJobsCount',
            'failedLogins24h',
            'recentTenants',
            'recentInvoices',
            'currencySymbol',
            'currencyCode',
            'platformDomain',
            'chartLabels',
            'chartRevenue',
            'chartTenants',
            'hasRevenueHistory'
        ));
    }
}
