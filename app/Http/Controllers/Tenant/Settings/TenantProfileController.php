<?php

namespace App\Http\Controllers\Tenant\Settings;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Models\TenantCustomer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantProfileController extends Controller
{
    private function isResellerPortal(): bool
    {
        return Auth::user()?->reseller_id !== null || request()->routeIs('reseller.*');
    }

    private function getResellerData(): array
    {
        $user = Auth::user();
        $reseller = $user?->reseller;
        abort_unless($reseller && $user?->tenant_id && (int) $reseller->tenant_id === (int) $user->tenant_id, 403);

        return [$user, $reseller, $reseller->tenant];
    }
    /**
     * Get Current Active Tenant Workspace
     */
    protected function getTenant(): Tenant
    {
        $tenantId = session('tenant_id') ?? auth()->user()?->tenant_id;
        $user = auth()->user();
        $tenant = $user?->tenant;
        if (!$tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }
        $tenantId = session("tenant_id");
        if (!$tenant && $tenantId) {
            $tenant = Tenant::find($tenantId);
        }

        if (!$tenant) {
            abort(403, __('Tenant context not found. Please log in.'));
        }

        return $tenant;
    }

    /**
     * Display ISP Company Profile & Corporate Branding Settings
     */
    public function index(Request $request): View
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalIndex($request);
        }

        $tenant = $this->getTenant();
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        // 6 KPI Overview Cards for Settings Summary
        $stats = [
            'license_type' => $tenant->btrc_license_type ? __($tenant->btrc_license_type) : __('Nationwide ISP'),
            'btrc_status' => !empty($tenant->btrc_license_no) ? __('Verified') : __('Pending'),
            'subscription_status' => __(ucfirst(strtolower($tenant->status ?? 'active'))),
            'trade_license' => !empty($tenant->trade_license_no) ? __('Registered') : __('N/A'),
            'support_line' => $tenant->support_hotline ? __('Active') : __('Not Set'),
            'mail_status' => $tenant->mail_enabled ? __('Connected') : __('Disabled'),
        ];

        return view('tenant.settings.profile', compact('tenant', 'stats', 'currencySymbol'));
    }

    /**
     * Update ISP Corporate Profile & Branding Details
     */
    public function update(Request $request)
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalUpdate($request);
        }

        $tenant = $this->getTenant();

        $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'email' => 'required|email|max:255',
            'support_hotline' => 'nullable|string|max:100',
            'billing_phone' => 'nullable|string|max:50',
            'billing_email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'address' => 'required|string|max:500',
            'btrc_license_no' => 'nullable|string|max:100',
            'btrc_license_type' => 'nullable|string|max:100',
            'trade_license_no' => 'nullable|string|max:100',
            'tin_bin_no' => 'nullable|string|max:100',
            'contact_person' => 'nullable|string|max:255',
            'contact_person_designation' => 'nullable|string|max:255',
            'currency_code' => 'nullable|string|max:10',
            'currency_symbol' => 'nullable|string|max:10',
            'timezone' => 'nullable|string|max:50',
            'invoice_footer_notes' => 'nullable|string|max:2000',
            'mail_driver' => 'nullable|string|max:50',
            'mail_host' => 'nullable|string|max:255',
            'mail_port' => 'nullable|integer',
            'mail_username' => 'nullable|string|max:255',
            'mail_password' => 'nullable|string|max:255',
            'mail_encryption' => 'nullable|string|max:50',
            'mail_from_address' => 'nullable|email|max:255',
            'mail_from_name' => 'nullable|string|max:255',
            'mail_enabled' => 'nullable|boolean',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
            'favicon' => 'nullable|image|mimes:jpeg,png,ico,webp|max:1024',
        ]);

        $data = $request->only([
            'name',
            'company_name',
            'phone',
            'email',
            'support_hotline',
            'billing_phone',
            'billing_email',
            'website',
            'address',
            'btrc_license_no',
            'btrc_license_type',
            'trade_license_no',
            'tin_bin_no',
            'contact_person',
            'contact_person_designation',
            'currency_code',
            'currency_symbol',
            'timezone',
            'invoice_footer_notes',
            'mail_driver',
            'mail_host',
            'mail_port',
            'mail_username',
            'mail_encryption',
            'mail_from_address',
            'mail_from_name',
        ]);

        $data['mail_enabled'] = $request->has('mail_enabled') ? (bool) $request->mail_enabled : false;

        if ($request->filled('mail_password')) {
            $data['mail_password'] = $request->mail_password;
        }

        // Handle Logo Upload
        if ($request->hasFile('logo')) {
            if ($tenant->logo && Storage::disk('public')->exists($tenant->logo)) {
                Storage::disk('public')->delete($tenant->logo);
            }
            $logoPath = $request->file('logo')->store('tenants/logos', 'public');
            $data['logo'] = $logoPath;
        }

        // Handle Favicon Upload
        if ($request->hasFile('favicon')) {
            if ($tenant->favicon && Storage::disk('public')->exists($tenant->favicon)) {
                Storage::disk('public')->delete($tenant->favicon);
            }
            $faviconPath = $request->file('favicon')->store('tenants/favicons', 'public');
            $data['favicon'] = $faviconPath;
        }

        $tenant->update($data);

        // Record Audit Log
        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'tenant',
            'actor_id' => auth()->id() ?? 1,
            'actor_name' => auth()->user()?->name ?? __('Admin'),
            'event_type' => 'PROFILE_SETTINGS_UPDATED',
            'description' => __('Updated Company Profile & Email Gateway Settings'),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', __('Company profile and email settings updated successfully.'));
    }

    /**
     * Test SMTP Email Connection
     */
    public function testEmailConnection(Request $request, \App\Services\Email\TenantMailService $mailService)
    {
        $tenant = $this->getTenant();
        $testEmail = $request->input('test_email', $tenant->billing_email ?: $tenant->email);

        if (empty($testEmail) || !filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'success' => false,
                'message' => __('Please provide a valid test recipient email address.'),
            ], 422);
        }

        // If user submitted form values to test immediately without saving
        if ($request->filled('mail_host')) {
            $tenant->mail_host = $request->mail_host;
            $tenant->mail_port = $request->mail_port ?: 587;
            $tenant->mail_username = $request->mail_username;
            if ($request->filled('mail_password')) {
                $tenant->mail_password = $request->mail_password;
            }
            $tenant->mail_encryption = $request->mail_encryption ?: 'tls';
            $tenant->mail_from_address = $request->mail_from_address ?: $tenant->email;
            $tenant->mail_from_name = $request->mail_from_name ?: $tenant->company_name;
        }

        $result = $mailService->testConnection($tenant, $testEmail);

        return response()->json($result);
    }

    /**
     * Standalone A4 Printable Official Corporate ISP Profile Certificate
     */
    public function printCertificate(Request $request): View
    {
        if ($this->isResellerPortal()) {
            [$user, $reseller, $tenant] = $this->getResellerData();
            if (!$user->isResellerAdmin()) {
                abort(403);
            }

            return view('tenant.settings.profile_print', compact('user', 'reseller', 'tenant'));
        }

        $tenant = $this->getTenant();
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.settings.profile_print', compact('tenant', 'currencySymbol'));
    }

    /**
     * Display the Authenticated Staff / Admin Personal Profile Page (/admin/profile)
     */
    public function userProfile(Request $request): View
    {
        $tenant = $this->getTenant();
        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $user = auth()->user();

        $roleTitle = match($user->role) {
            'isp_collector', 'collector', 'reseller_collector' => __('Bill Collector'),
            'isp_technician', 'technician', 'reseller_technician' => __('Technician'),
            'isp_noc' => __('NOC Engineer'),
            'isp_lineman' => __('Lineman'),
            'isp_manager', 'manager' => __('Manager'),
            'reseller_admin' => __('Reseller Admin'),
            'reseller_operator' => __('Operator'),
            'reseller_staff', 'staff' => __('Staff'),
            'isp_admin', 'admin', 'owner' => __('ISP Administrator'),
            default => ucwords(str_replace('_', ' ', $user->role ?? __('Staff')))
        };

        $stats = [
            'staff_id' => $user->staff_id ?: ($user->employee_id ?: ($user->username ?: 'STF-' . str_pad($user->id, 4, '0', STR_PAD_LEFT))),
            'role_title' => $roleTitle,
            'mobile' => $user->mobile ?: ($user->phone ?: __('N/A')),
            'email' => $user->email,
            'joined_date' => $user->created_at ? $user->created_at->translatedFormat('d M, Y') : now()->translatedFormat('d M, Y'),
            'status' => __(ucfirst(strtolower($user->status ?? 'active'))),
        ];

        return view('tenant.profile.index', [
            'user' => $user,
            'tenant' => $tenant,
            'stats' => $stats,
            'currencySymbol' => $currencySymbol,
            'showResellerBusinessProfile' => false,
            'isResellerAdmin' => false,
        ]);
    }

    /**
     * Update Authenticated Staff / Admin Personal Profile Information (/admin/profile)
     */
    public function updateUserProfile(Request $request)
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPersonalProfileUpdate($request);
        }

        $tenant = $this->getTenant();
        $user = auth()->user();

        $validated = $request->validate([
            'user_name' => ['required', 'string', 'max:100'],
            'user_email' => ['required', 'email', 'max:100', 'unique:users,email,' . $user->id],
            'user_mobile' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        // Handle Avatar upload / removal
        if ($request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $avatarPath = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $avatarPath;
        } elseif ($request->boolean('remove_avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = null;
        }

        // Update Current User
        $user->name = $validated['user_name'];
        $user->email = $validated['user_email'];
        $user->mobile = $validated['user_mobile'];
        $user->phone = $validated['user_mobile'];
        if (isset($validated['address'])) {
            $user->address = $validated['address'];
        }
        $user->save();

        // Activity Log
        try {
            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => 'tenant',
                'actor_id' => $user->id,
                'actor_name' => $user->name,
                'event_type' => 'PROFILE_UPDATED',
                'description' => "User '{$user->name}' updated personal profile details.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Ignore log failure
        }

        return back()->with('success', __('Profile information updated successfully.'));
    }

    /**
     * Update Authenticated ISP Staff / User Account Password
     */
    public function updatePassword(Request $request)
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalUpdatePassword($request);
        }

        $tenant = $this->getTenant();
        $user = auth()->user();

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user->update([
            'password' => \Illuminate\Support\Facades\Hash::make($request->password),
        ]);

        try {
            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => 'tenant',
                'actor_id' => $user->id,
                'actor_name' => $user->name,
                'event_type' => 'PASSWORD_UPDATED',
                'description' => "User '{$user->name}' updated account password.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Ignore log failure
        }

        return back()->with('success', __('Password updated successfully.'));
    }

    private function resellerPortalIndex(Request $request): View
    {
        [$user, $reseller, $tenant] = $this->getResellerData();
        abort_unless($user->isResellerAdmin(), 403);

        $activeSubscribersCount = TenantCustomer::where('tenant_id', $reseller->tenant_id)
            ->where('reseller_id', $reseller->id)
            ->where('status', 'active')
            ->count();

        $walletBal = (float) ($reseller?->wallet_balance ?? 0);
        $creditLim = (float) ($reseller?->credit_limit ?? 0);
        $availableBalance = (float) ($reseller?->total_available_balance ?? ($walletBal + $creditLim));

        $stats = [
            'commission_rate' => (float) ($reseller?->commission_rate ?? 0),
            'billing_type' => __($reseller->billing_badge['label']),
            'active_subscribers' => $activeSubscribersCount,
            'wallet_balance' => $walletBal,
            'available_balance' => $availableBalance,
            'partner_code' => $reseller?->code ?: ($reseller?->prefix ?: __('N/A')),
            'status' => __(ucfirst($reseller->status ?? 'active')),
        ];

        return view('tenant.profile.index', [
            'user' => $user,
            'reseller' => $reseller,
            'tenant' => $tenant,
            'stats' => $stats,
            'isResellerAdmin' => true,
            'showResellerBusinessProfile' => true,
        ]);
    }

    private function resellerPersonalProfileUpdate(Request $request): RedirectResponse
    {
        [$user, $reseller, $tenant] = $this->getResellerData();

        $validated = $request->validateWithBag('profile', [
            'user_name' => ['required', 'string', 'max:100'],
            'user_email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'user_mobile' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'remove_avatar' => ['sometimes', 'boolean'],
        ]);

        $newAvatar = null;
        if ($request->hasFile('avatar')) {
            $newAvatar = $request->file('avatar')->store('avatars', 'public');
            if (!$newAvatar) {
                return back()->withInput()->withErrors(['avatar' => __('Unable to upload the profile photo.')], 'profile');
            }
        }

        try {
            $previousAvatar = DB::transaction(function () use ($user, $reseller, $validated, $newAvatar) {
                $account = User::query()->where('tenant_id', $reseller->tenant_id)->where('reseller_id', $reseller->id)
                    ->lockForUpdate()->findOrFail($user->id);

                $previous = $account->avatar;
                $account->name = $validated['user_name'];
                if ($account->email !== $validated['user_email']) {
                    $account->email = $validated['user_email'];
                    $account->email_verified_at = null;
                }
                if (array_key_exists('user_mobile', $validated)) {
                    $account->mobile = $validated['user_mobile'];
                    $account->phone = $validated['user_mobile'];
                }
                if (array_key_exists('address', $validated)) {
                    $account->address = $validated['address'];
                }
                if ($newAvatar || !empty($validated['remove_avatar'])) {
                    $account->avatar = $newAvatar;
                }
                $account->save();

                return $previous !== $account->avatar ? $previous : null;
            });
        } catch (\Throwable $exception) {
            if ($newAvatar) {
                Storage::disk('public')->delete($newAvatar);
            }
            throw $exception;
        }

        if ($previousAvatar && str_starts_with($previousAvatar, 'avatars/')) {
            Storage::disk('public')->delete($previousAvatar);
        }

        try {
            TenantActivityLog::create([
                'tenant_id' => $tenant?->id,
                'actor_type' => 'reseller',
                'actor_id' => $user->id,
                'actor_name' => $user->name,
                'event_type' => 'profile_updated',
                'description' => "User '{$user->name}' updated personal profile information.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Ignore log failure
        }

        return back()->with('success', __('Profile information updated successfully.'));
    }

    private function resellerPortalUpdate(Request $request): RedirectResponse
    {
        [$user, $reseller, $tenant] = $this->getResellerData();
        abort_unless($user->isResellerAdmin(), 403);
        $isResellerAdmin = true;

        $rules = [
            'user_name' => ['required', 'string', 'max:100'],
            'user_email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'user_mobile' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'remove_avatar' => ['sometimes', 'boolean'],
        ];
        if ($isResellerAdmin) {
            $rules += [
                'contact_person' => ['required', 'string', 'max:150'],
                'mobile' => ['required', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:100'],
                'address' => ['nullable', 'string', 'max:500'],
                'notes' => ['nullable', 'string', 'max:1000'],
            ];
        }
        $validated = $request->validateWithBag('profile', $rules);

        $newAvatar = null;
        if ($request->hasFile('avatar')) {
            $newAvatar = $request->file('avatar')->store('avatars', 'public');
            if (!$newAvatar) {
                return back()->withInput()->withErrors(['avatar' => __('Unable to upload the profile photo.')], 'profile');
            }
        }

        try {
            $previousAvatar = DB::transaction(function () use ($user, $reseller, $isResellerAdmin, $validated, $newAvatar) {
                $account = User::query()->where('tenant_id', $reseller->tenant_id)->where('reseller_id', $reseller->id)
                    ->lockForUpdate()->findOrFail($user->id);
                if ($isResellerAdmin) {
                    abort_unless($account->isResellerAdmin(), 403);
                    $reseller->update(array_intersect_key($validated, array_flip(['contact_person', 'mobile', 'email', 'address', 'notes'])));
                }

                $previous = $account->avatar;
                $account->name = $validated['user_name'];
                if ($account->email !== $validated['user_email']) {
                    $account->email = $validated['user_email'];
                    $account->email_verified_at = null;
                }
                if (array_key_exists('user_mobile', $validated)) {
                    $account->mobile = $validated['user_mobile'];
                    $account->phone = $validated['user_mobile'];
                }
                if ($newAvatar || !empty($validated['remove_avatar'])) {
                    $account->avatar = $newAvatar;
                }
                $account->save();

                return $previous !== $account->avatar ? $previous : null;
            });
        } catch (\Throwable $exception) {
            if ($newAvatar) {
                Storage::disk('public')->delete($newAvatar);
            }
            throw $exception;
        }

        if ($previousAvatar && str_starts_with($previousAvatar, 'avatars/')) {
            Storage::disk('public')->delete($previousAvatar);
        }

        try {
            TenantActivityLog::create([
                'tenant_id' => $tenant?->id,
                'actor_type' => 'reseller',
                'actor_id' => $user->id,
                'actor_name' => $user->name,
                'event_type' => 'profile_updated',
                'description' => $isResellerAdmin
                    ? "Reseller partner '{$reseller->name}' updated profile and business information."
                    : "User '{$user->name}' updated personal profile information.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Ignore log failure
        }

        return back()->with('success', __('Profile updated.'));
    }

    private function resellerPortalUpdatePassword(Request $request): RedirectResponse
    {
        [$user, $reseller] = $this->getResellerData();
        $validated = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)],
        ]);

        $account = DB::transaction(function () use ($user, $reseller, $validated) {
            $account = User::query()->where('tenant_id', $reseller->tenant_id)->where('reseller_id', $reseller->id)
                ->lockForUpdate()->findOrFail($user->id);
            if (!Hash::check($validated['current_password'], $account->password)) {
                throw ValidationException::withMessages(['current_password' => __('The current password is incorrect.')])->errorBag('password');
            }

            $account->forceFill([
                'password' => Hash::make($validated['password']),
                'remember_token' => Str::random(60),
            ])->save();

            return $account;
        });

        Auth::setUser($account);
        $request->session()->regenerate(true);

        try {
            TenantActivityLog::create([
                'tenant_id' => $user->tenant_id,
                'actor_type' => 'reseller',
                'actor_id' => $user->id,
                'actor_name' => $user->name,
                'event_type' => 'password_changed',
                'description' => "Reseller user '{$user->name}' changed account login password.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Ignore
        }

        return back()->with('success', __('Password changed.'));
    }

    public function exportProfileCsv(): StreamedResponse
    {
        [$user, $reseller, $tenant] = $this->getResellerData();

        if (!$user->isResellerAdmin()) {
            abort(403);
        }

        $fileName = 'reseller_profile_' . (Str::slug($reseller->code ?? '') ?: 'partner') . '_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($reseller, $tenant) {
            $handle = fopen('php://output', 'w');
            $write = static function (array $row) use ($handle): void {
                $row = array_map(static fn ($value) => is_string($value) && preg_match('/^(?:\s*[=+@-]|[\t\r\n])/', $value)
                    ? "'" . $value : $value, $row);
                fputcsv($handle, $row, escape: '');
            };

            $write(['ATTRIBUTE', 'VALUE']);
            $write(['Partner Name', $reseller->name ?? 'N/A']);
            $write(['Partner Code', $reseller->code ?? 'N/A']);
            $write(['Subnet Prefix', $reseller->prefix ?? 'N/A']);
            $write(['Contact Person', $reseller->contact_person ?? 'N/A']);
            $write(['Official Mobile', $reseller->mobile ?? 'N/A']);
            $write(['Official Email', $reseller->email ?? 'N/A']);
            $write(['Billing Type', $reseller->billing_type ?? 'PREPAID_WALLET']);
            $write(['Wallet Balance', number_format((float) ($reseller->wallet_balance ?? 0), 2)]);
            $write(['Credit Limit', number_format((float) ($reseller->credit_limit ?? 0), 2)]);
            $write(['Commission Rate (%)', number_format((float) ($reseller->commission_rate ?? 0), 2)]);
            $write(['Monthly Panel Charge', number_format((float) ($reseller->monthly_panel_charge ?? 0), 2)]);
            $write(['Panel Expiry Date', $reseller->panel_expiry_date ? $reseller->panel_expiry_date->format('Y-m-d') : 'N/A']);
            $write(['Status', strtoupper($reseller->status ?? 'ACTIVE')]);
            $write(['Host ISP Provider', $tenant->company_name ?? 'N/A']);
            $write(['Exported Date', now()->toDateTimeString()]);
            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }
}
