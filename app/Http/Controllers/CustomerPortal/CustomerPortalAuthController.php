<?php

namespace App\Http\Controllers\CustomerPortal;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantCustomerAccount;
use App\Services\CustomerPortal\CustomerPortalInvitationService;
use App\Services\CustomerPortal\CustomerPortalAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;

class CustomerPortalAuthController extends Controller
{
    public function activate(Request $request, Tenant $tenant, int $account, CustomerPortalInvitationService $invitations)
    {
        $portalAccount = TenantCustomerAccount::where('tenant_id', $tenant->id)->whereKey($account)->with('customer')->firstOrFail();
        abort_unless($portalAccount->status === 'pending' && $portalAccount->customer && (int) $portalAccount->customer->tenant_id === (int) $tenant->id
            && !in_array($portalAccount->customer->status, ['disabled', 'archived'], true)
            && hash_equals($invitations->version($portalAccount, (string) $portalAccount->customer->email), (string) $request->query('version')), 403);

        if ($request->isMethod('get')) {
            return response()->view('customer-portal.auth.activate', compact('tenant'))->header('Referrer-Policy', 'no-referrer');
        }

        $data = $request->validate(['password' => ['required', 'confirmed', Password::min(12)]]);
        DB::transaction(function () use ($portalAccount, $request, $invitations, $data, $tenant): void {
            $locked = TenantCustomerAccount::where('tenant_id', $tenant->id)->whereKey($portalAccount->id)->lockForUpdate()->firstOrFail();
            $customer = $locked->customer()->where('tenant_id', $tenant->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'pending' && !in_array($customer->status, ['disabled', 'archived'], true)
                && hash_equals($invitations->version($locked, (string) $customer->email), (string) $request->query('version')), 403);
            $locked->forceFill(['password' => $data['password'], 'status' => 'active', 'force_password_change' => false, 'verified_at' => now(), 'verified_email_fingerprint' => TenantCustomerAccount::emailFingerprint((string) $customer->email), 'remember_token' => null])->save();
            app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_ACTIVATED', $locked);
        });

        return redirect()->route('customer.portal.clean.login', ['tenant' => $tenant->slug])->with('status', __('Your password has been set. Please sign in.'));
    }
    public function showLogin(Tenant $tenant)
    {
        return view('customer-portal.auth.login', compact('tenant'));
    }

    public function login(Request $request, Tenant $tenant)
    {
        $credentials = $request->validate([
            'login_identifier' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $identifier = trim($credentials['login_identifier']);
        $account = TenantCustomerAccount::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->where(function ($query) use ($identifier): void {
                $query->where('login_identifier', $identifier)
                    ->orWhereHas('customer', function ($customerQuery) use ($identifier): void {
                        $customerQuery->where('customer_id', $identifier)->orWhere('email', $identifier);
                    });
            })
            ->first();
        $guard = Auth::guard('customer');
        $authenticated = $account && Hash::check($credentials['password'], $account->password);
        if (!$authenticated || !$account || !$account->isActive()) {
            app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_LOGIN_FAILED');
            $guard->logoutCurrentDevice();
            $request->session()->forget('customer_password_fingerprint');
            throw ValidationException::withMessages([
                'login_identifier' => 'The login details are invalid for this ISP.',
            ]);
        }

        app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_LOGIN_SUCCEEDED', $account);
        $guard->login($account, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('customer_password_fingerprint', $account->sessionFingerprint());
        $account->forceFill(['last_login_at' => now()])->save();

        return redirect()->route($account->force_password_change ? 'customer.portal.clean.password.edit' : 'customer.portal.clean.dashboard', ['tenant' => $tenant->slug]);
    }

    public function editPassword(Tenant $tenant)
    {
        return view('customer-portal.auth.change-password', compact('tenant'));
    }

    public function updatePassword(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:customer'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(12)],
        ]);

        $account = Auth::guard('customer')->user();
        DB::transaction(function () use ($account, $data, $tenant): void {
            $account->forceFill(['password' => $data['password'], 'force_password_change' => false, 'remember_token' => null])->save();
            app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_PASSWORD_CHANGED', $account);
        });
        $request->session()->regenerate();
        $request->session()->put('customer_password_fingerprint', $account->sessionFingerprint());

        return redirect()->route('customer.portal.clean.dashboard', ['tenant' => $tenant->slug]);
    }

    public function logout(Request $request, Tenant $tenant)
    {
        app(CustomerPortalAuditService::class)->record($tenant, 'CUSTOMER_PORTAL_LOGOUT', Auth::guard('customer')->user());
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.portal.clean.login', ['tenant' => $tenant->slug]);
    }
}
