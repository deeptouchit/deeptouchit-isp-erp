<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureResellerUser
{
    /**
     * Handle an incoming request for Reseller Partner Portal.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('tenant.login');
        }

        $user = Auth::user();

        if ($user->status !== 'active' || (!$user->isOwner() && (!$user->tenant_id || !$user->tenant))) {
            abort(403);
        }

        // Platform Owner or ISP Admin accessing reseller route (Impersonation / Overseeing)
        if ($user->isOwner() || ($user->isIspAdmin() && !$user->reseller_id)) {
            return $next($request);
        }

        // Ensure user belongs to a Reseller
        if (!$user->reseller_id && !$user->isResellerUser()) {
            Auth::logout();
            return redirect()->route('tenant.login')->withErrors([
                'email' => 'আপনার অ্যাকাউন্টটি কোনো অনুমোদিত রিসেলার প্যানেলের সাথে যুক্ত নয়।',
            ]);
        }

        // Ensure user account is active
        if ($user->status !== 'active') {
            Auth::logout();
            return redirect()->route('tenant.login')->withErrors([
                'email' => 'আপনার ইউজার অ্যাকাউন্টটি নিষ্ক্রিয় করা আছে।',
            ]);
        }

        $reseller = $user->reseller;
        if (!$reseller || !$user->tenant_id || (int) $reseller->tenant_id !== (int) $user->tenant_id) {
            Auth::logout();
            return redirect()->route('tenant.login')->withErrors([
                'email' => 'রিসেলার পার্টনার প্রোফাইল রেকর্ড পাওয়া যায়নি।',
            ]);
        }

        if ($reseller->status === 'suspended' || $reseller->status === 'disabled' || $reseller->status === 'inactive') {
            Auth::logout();
            return redirect()->route('tenant.login')->withErrors([
                'email' => "রিসেলার পার্টনার অ্যাকাউন্টটি ({$reseller->name}) স্থগিত বা নিষ্ক্রিয় রয়েছে।",
            ]);
        }

        $panelStatus = strtoupper((string) $reseller->panel_billing_status);
        $isPastGrace = $reseller->panel_expiry_date
            && $reseller->panel_expiry_date->copy()->addDay()->endOfDay()->isPast();
        $hasUnpaidPanelInvoice = false;
        if ($isPastGrace && $panelStatus !== 'GRACE_PERIOD' && $panelStatus !== 'EXPIRED') {
            $hasUnpaidPanelInvoice = \App\Models\TenantResellerInvoice::where('tenant_id', $reseller->tenant_id)
                ->where('reseller_id', $reseller->id)
                ->where('type', 'PANEL_SOFTWARE_FEE')
                ->whereIn('payment_status', ['UNPAID', 'PARTIAL', 'PARTIALLY_PAID', 'DUE', 'OVERDUE', 'PENDING'])
                ->where('due_amount', '>', 0)
                ->exists();
        }
        $isPanelExpired = $panelStatus === 'EXPIRED'
            || ($isPastGrace && $panelStatus !== 'GRACE_PERIOD' && $hasUnpaidPanelInvoice);

        if ($isPanelExpired && !$request->routeIs('tenant.logout', 'tenant.resellers.renew*', 'tenant.resellers.invoices.pay-wallet', 'tenant.resellers.recharge*')) {
            $expiredMsg = "আপনার রিসেলার প্যানেলের ({$reseller->name}) মেয়াদ শেষ হয়ে গেছে (Expired)। পুনরায় চালু করতে ইনভয়েস পরিশোধ করুন অথবা অ্যাডমিনের সাথে যোগাযোগ করুন।";
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $expiredMsg], 403);
            }
            return redirect()->route('tenant.resellers.renew')->with('error', $expiredMsg);
        }

        if ($user->isResellerCollector()) {
            abort_unless($request->routeIs(
                'tenant.dashboard', 'tenant.dashboard', 'tenant.logout', 'tenant.notifications.*',
                'tenant.customers.index', 'tenant.customers.show', 'tenant.customers.zones', 'tenant.customers.sync-online', 'tenant.customers.pay-bill',
                'tenant.customers.payment', 'tenant.customers.export', 'tenant.customers.print',
                'tenant.finance.payments', 'tenant.finance.payments.show', 'tenant.finance.payments.export', 'tenant.finance.payments.print',
                'tenant.finance.cash-handover', 'tenant.finance.cash-handover.store',
                'tenant.finance.cash-handover.collector-cash', 'tenant.finance.cash-handover.show',
                'tenant.finance.cash-handover.export', 'tenant.tickets.*', 'tenant.profile', 'tenant.profile.update', 'tenant.profile.password',
            ), 403);
        }

        return $next($request);
    }
}
