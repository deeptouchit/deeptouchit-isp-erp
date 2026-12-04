<?php

namespace App\Http\Controllers\CustomerPortal;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantCustomerAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;

class CustomerPortalAuthController extends Controller
{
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
        if ($authenticated) {
            $guard->login($account, $request->boolean('remember'));
        }

        if (!$authenticated || !$account || !$account->isActive()) {
            $guard->logout();
            throw ValidationException::withMessages([
                'login_identifier' => 'The login details are invalid for this ISP.',
            ]);
        }

        $request->session()->regenerate();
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
        $account->forceFill(['password' => $data['password'], 'force_password_change' => false, 'remember_token' => null])->save();
        $request->session()->regenerate();

        return redirect()->route('customer.portal.clean.dashboard', ['tenant' => $tenant->slug]);
    }

    public function logout(Request $request, Tenant $tenant)
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.portal.clean.login', ['tenant' => $tenant->slug]);
    }
}
