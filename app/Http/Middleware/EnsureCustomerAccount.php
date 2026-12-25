<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureCustomerAccount
{
    public function handle(Request $request, Closure $next)
    {
        $account = Auth::guard('customer')->user();
        $tenant = $request->route('tenant');

        if (is_string($tenant)) {
            $tenant = Tenant::where('slug', $tenant)->firstOrFail();
        }

        if (!$account || !$account->isActive()) {
            if ($account) {
                Auth::guard('customer')->logoutCurrentDevice();
                $request->session()->forget('customer_password_fingerprint');
            }
            return redirect()->route('customer.portal.clean.login', ['tenant' => $tenant?->slug]);
        }

        abort_unless(!$tenant || (int) $account->tenant_id === (int) $tenant->id, 403);

        $fingerprint = $account->sessionFingerprint();
        $storedFingerprint = $request->session()->get('customer_password_fingerprint');
        if ($storedFingerprint === null && Auth::guard('customer')->viaRemember()) {
            $request->session()->put('customer_password_fingerprint', $fingerprint);
        } elseif (!is_string($storedFingerprint) || !hash_equals($fingerprint, $storedFingerprint)) {
            Auth::guard('customer')->logoutCurrentDevice();
            $request->session()->forget('customer_password_fingerprint');
            return redirect()->route('customer.portal.clean.login', ['tenant' => $tenant->slug]);
        }

        if ($account->force_password_change && !$request->routeIs('customer.portal.clean.password.*', 'customer.portal.clean.logout')) {
            return redirect()->route('customer.portal.clean.password.edit', ['tenant' => $tenant->slug]);
        }

        if (!app()->runningUnitTests() && !$request->session()->has('locale_explicit_at')) {
            app()->setLocale('bn');
        }

        return $next($request);
    }
}
