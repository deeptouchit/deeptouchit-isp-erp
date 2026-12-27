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
        $tenant = $request->attributes->get('resolved_tenant');

        if (!$tenant instanceof Tenant) {
            $routeTenant = $request->route('tenant');
            if ($routeTenant instanceof Tenant) {
                $tenant = $routeTenant;
            } elseif (is_string($routeTenant) && $routeTenant !== '') {
                $tenant = Tenant::where('slug', $routeTenant)->firstOrFail();
            } elseif ($account && $account->tenant_id) {
                $tenant = Tenant::find($account->tenant_id);
            } else {
                $host = strtolower(trim((string) $request->getHost()));
                $ownerHost = strtolower(trim((string) config('app.owner_domain')));
                if ($ownerHost === '' || $host !== $ownerHost) {
                    $tenant = Tenant::query()
                        ->where(function ($query) use ($host): void {
                            $query->whereRaw('LOWER(custom_domain) = ?', [$host])
                                ->orWhereRaw('LOWER(domain) = ?', [$host]);
                        })->first()
                        ?: Tenant::query()->where('status', 'active')->first();
                }
            }
        }

        if (!$account || !$account->isActive()) {
            if ($account) {
                Auth::guard('customer')->logoutCurrentDevice();
                $request->session()->forget('customer_password_fingerprint');
            }
            return redirect()->route('customer.portal.login');
        }

        abort_unless(!$tenant || (int) $account->tenant_id === (int) $tenant->id, 403);

        $fingerprint = $account->sessionFingerprint();
        $storedFingerprint = $request->session()->get('customer_password_fingerprint');
        if ($storedFingerprint === null && Auth::guard('customer')->viaRemember()) {
            $request->session()->put('customer_password_fingerprint', $fingerprint);
        } elseif (!is_string($storedFingerprint) || !hash_equals($fingerprint, $storedFingerprint)) {
            Auth::guard('customer')->logoutCurrentDevice();
            $request->session()->forget('customer_password_fingerprint');
            return redirect()->route('customer.portal.login');
        }

        if ($account->force_password_change && !$request->routeIs('customer.portal.password.*', 'customer.portal.logout', 'customer.portal.clean.password.*', 'customer.portal.clean.logout')) {
            return redirect()->route('customer.portal.password.edit');
        }

        if (!app()->runningUnitTests() && !$request->session()->has('locale_explicit_at')) {
            app()->setLocale('bn');
        }

        return $next($request);
    }
}
