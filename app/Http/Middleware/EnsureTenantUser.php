<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\Tenancy\TenantContext;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantUser
{
    /**
     * Handle an incoming request for ISP Tenant Portal.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('tenant.login');
        }

        $user = Auth::user();

        // Never infer membership from the first company in the database.
        if ($user->status !== 'active' || !$user->tenant_id || !$user->tenant) {
            abort(403);
        }

        // Enforce active reseller & panel expiry checks for Sub-ISP Reseller users inside unified portal
        if (!empty($user->reseller_id)) {
            $reseller = $user->reseller;
            if (!$reseller || (int) $reseller->tenant_id !== (int) $user->tenant_id) {
                Auth::logout();
                return redirect()->route('tenant.login')->withErrors([
                    'email' => 'রিসেলার পার্টনার প্রোফাইল রেকর্ড পাওয়া যায়নি।',
                ]);
            }

            if (in_array($reseller->status, ['suspended', 'disabled', 'inactive'], true)) {
                Auth::logout();
                return redirect()->route('tenant.login')->withErrors([
                    'email' => "রিসেলার পার্টনার অ্যাকাউন্টটি ({$reseller->name}) স্থগিত বা নিষ্ক্রিয় রয়েছে।",
                ]);
            }

            $isPanelExpired = strtoupper((string) $reseller->panel_billing_status) === 'EXPIRED'
                || ($reseller->panel_expiry_date && $reseller->panel_expiry_date->endOfDay()->isPast()
                    && strtoupper((string) $reseller->panel_billing_status) !== 'GRACE_PERIOD');

            if ($isPanelExpired && !$request->routeIs('tenant.logout', 'reseller.logout', 'reseller.invoices.*', 'reseller.recharge.*')) {
                $expiredMsg = "আপনার রিসেলার প্যানেলের ({$reseller->name}) মেয়াদ শেষ হয়ে গেছে (Expired)। পুনরায় চালু করতে ইনভয়েস পরিশোধ করুন অথবা অ্যাডমিনের সাথে যোগাযোগ করুন।";
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $expiredMsg], 403);
                }
                Auth::logout();
                return redirect()->route('tenant.login')->withErrors(['email' => $expiredMsg]);
            }
        }
        $tenant = $user->tenant;

        // If Tenant is suspended, only allow access to billing settlement routes and logout
        if ($tenant->isSuspended() || $tenant->isSubscriptionExpired()) {
            if (!$request->routeIs('tenant.billing.*') && !$request->routeIs('tenant.logout')) {
                return redirect()->route('tenant.billing.suspended');
            }
        }

        $previousTenant = TenantContext::getTenant();
        TenantContext::setTenant($tenant);
        try {
            return $next($request);
        } finally {
            TenantContext::setTenant($previousTenant);
        }
    }
}
