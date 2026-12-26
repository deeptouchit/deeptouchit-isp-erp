<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\SaasInvoice;
use App\Models\SaasPlan;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantOlt;
use App\Models\TenantOnu;
use App\Models\TenantRouter;
use App\Models\User;
use App\Models\Setting;
use App\Services\Audit\TenantAuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OwnerTenantController extends Controller
{
    protected TenantAuditService $auditService;

    public function __construct(TenantAuditService $auditService)
    {
        $this->auditService = $auditService;
    }
    /**
     * Display a listing of the ISP Tenants with advanced metrics and filtering.
     */
    public function index(Request $request)
    {
        // 1. Compute Top Enterprise Platform Metrics
        $totalTenants = Tenant::count();
        $today = Carbon::today();

        $activeTenants = Tenant::where('status', 'active')
            ->where(function ($q) use ($today) {
                $q->whereNull('subscription_expires_at')
                  ->orWhere('subscription_expires_at', '>=', $today);
            })
            ->count();

        $suspendedTenants = Tenant::where('status', 'suspended')->count();

        $expiredTenants = Tenant::whereNotNull('subscription_expires_at')
            ->where('subscription_expires_at', '<', $today)
            ->count();

        // Estimated Monthly Recurring Revenue (MRR) from active tenants
        $estimatedMrr = Tenant::where('tenants.status', 'active')
            ->join('saas_plans', 'tenants.saas_plan_id', '=', 'saas_plans.id')
            ->sum('saas_plans.monthly_price');

        // 2. Query Builder with Search and Dynamic Filtering
        $query = Tenant::with(['plan', 'users'])->withCount('customers');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%")
                  ->orWhere('domain', 'like', "%{$search}%");
            });
        }

        if ($request->filled('plan_id')) {
            $query->where('saas_plan_id', $request->plan_id);
        }

        if ($request->filled('status')) {
            if ($request->status === 'expired') {
                $query->whereNotNull('subscription_expires_at')
                      ->where('subscription_expires_at', '<', $today);
            } elseif ($request->status === 'expiring_soon') {
                $query->whereNotNull('subscription_expires_at')
                      ->where('subscription_expires_at', '>=', $today)
                      ->where('subscription_expires_at', '<=', $today->copy()->addDays(7));
            } else {
                $query->where('status', $request->status);
            }
        }

        // 3. Sorting logic
        $sort = $request->get('sort', 'latest');
        switch ($sort) {
            case 'oldest':
                $query->oldest();
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            case 'expiry_asc':
                $query->orderByRaw('subscription_expires_at IS NULL, subscription_expires_at ASC');
                break;
            case 'expiry_desc':
                $query->orderByRaw('subscription_expires_at IS NULL, subscription_expires_at DESC');
                break;
            case 'latest':
            default:
                $query->latest();
                break;
        }

        $perPage = in_array((int)$request->get('per_page', 15), [10, 15, 25, 50, 100]) ? (int)$request->get('per_page', 15) : 15;
        $tenants = $query->paginate($perPage)->withQueryString();

        $plans = SaasPlan::where('is_active', true)->orderBy('sort_order')->get();

        return view('owner.tenants.index', compact(
            'tenants',
            'plans',
            'totalTenants',
            'activeTenants',
            'suspendedTenants',
            'expiredTenants',
            'estimatedMrr'
        ));
    }

    /**
     * Display Trial Tenants management list (Active, Expired, Converted).
     */
    public function trials(Request $request)
    {
        $statusFilter = $request->get('status', 'all');

        $query = Tenant::with(['plan', 'activeSubscription'])
            ->where(function ($q) {
                $q->where('status', 'trial')
                    ->orWhereHas('trialRegistration', fn ($tr) => $tr->where('status', 'provisioned'));
            });

        if ($statusFilter === 'active') {
            $query->where('status', 'trial')
                ->where(fn ($q) => $q->whereNull('subscription_expires_at')->orWhere('subscription_expires_at', '>', now()));
        } elseif ($statusFilter === 'expired') {
            $query->where('status', 'trial')
                ->whereNotNull('subscription_expires_at')
                ->where('subscription_expires_at', '<=', now());
        } elseif ($statusFilter === 'converted') {
            $query->where('status', 'active')
                ->whereHas('trialRegistration', fn ($tr) => $tr->where('status', 'provisioned'));
        }

        $trials = $query->latest()->paginate(15)->withQueryString();

        $metrics = [
            'active' => Tenant::where('status', 'trial')
                ->where(fn ($q) => $q->whereNull('subscription_expires_at')->orWhere('subscription_expires_at', '>', now()))
                ->count(),
            'expiring_soon' => Tenant::where('status', 'trial')
                ->whereBetween('subscription_expires_at', [now(), now()->addDay()])
                ->count(),
            'expired' => Tenant::where('status', 'trial')
                ->whereNotNull('subscription_expires_at')
                ->where('subscription_expires_at', '<=', now())
                ->count(),
            'converted' => Tenant::where('status', 'active')
                ->whereHas('trialRegistration', fn ($tr) => $tr->where('status', 'provisioned'))
                ->count(),
        ];

        return view('owner.tenants.trials', compact('trials', 'metrics', 'statusFilter'));
    }

    /**
     * Show the form for creating a new ISP Tenant.
     */
    public function create()
    {
        $plans = SaasPlan::where('is_active', true)->orderBy('sort_order')->get();
        return view('owner.tenants.create', compact('plans'));
    }

    /**
     * Store a newly created ISP Tenant in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['required', 'string', 'max:255'],
            'slug' => ['required_if:domain_mode,platform', 'nullable', 'string', 'alpha_dash', 'max:50', 'unique:tenants,slug'],
            'domain' => ['nullable', 'string', 'max:255', 'unique:tenants,domain'],
            'custom_domain' => ['required_if:domain_mode,custom', 'nullable', 'string', 'max:255', 'unique:tenants,custom_domain', 'regex:/^[a-z0-9.-]+$/i'],
            'domain_mode' => ['required', 'in:platform,custom,both'],
            'primary_domain' => ['nullable', 'in:platform,custom'],
            'phone' => ['required', 'string', 'max:20'],
            'alt_phone' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255', 'unique:tenants,email'],
            'address' => ['required', 'string', 'max:500'],
            'saas_plan_id' => ['required', 'exists:saas_plans,id'],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'min:6'],
            'duration_months' => ['required', 'in:trial,1,3,6,12'],
            'platform_sms_enabled' => ['nullable', 'boolean'],
        ]);

        $data = $validated;
        $data['duration_months'] = $request->duration_months;
        $data['platform_sms_enabled'] = $request->boolean('platform_sms_enabled');

        app(\App\Services\Tenant\TenantProvisioningService::class)->provision(
            $data,
            \App\Services\Tenant\TenantProvisioningService::MODE_OWNER
        );

        return redirect()->route('owner.tenants.index')->with('success', "ISP Organization '{$validated['name']}' has been provisioned successfully.");
    }

    /**
     * Display the specified ISP Tenant details.
     */
    public function show(Tenant $tenant)
    {
        $tenant->load([
            'plan', 
            'users', 
            'subscriptions' => fn($q) => $q->with('plan')->latest(),
            'invoices' => fn($q) => $q->with('items')->latest()->limit(15),
            'payments' => fn($q) => $q->latest()->limit(15),
            'wallet.transactions' => fn($q) => $q->latest()->limit(10),
            'smsLogs' => fn($q) => $q->latest()->limit(25),
        ]);
        $customerCount = TenantCustomer::where('tenant_id', $tenant->id)->count();
        $totalRouters = TenantRouter::where('tenant_id', $tenant->id)->count();
        $onlineRouters = TenantRouter::where('tenant_id', $tenant->id)->where('status', 'online')->count();
        $totalOlts = TenantOlt::where('tenant_id', $tenant->id)->count();
        $totalOnus = TenantOnu::where('tenant_id', $tenant->id)->count();
        $plans = SaasPlan::where('is_active', true)->orderBy('sort_order')->get();

        $smsQuota = app(\App\Services\Sms\TenantSmsQuota::class)->snapshot($tenant);

        return view('owner.tenants.show', compact(
            'tenant',
            'smsQuota',
            'plans',
            'customerCount',
            'totalRouters',
            'onlineRouters',
            'totalOlts',
            'totalOnus'
        ));
    }

    /**
     * Show the form for editing the specified ISP Tenant.
     */
    public function edit(Tenant $tenant)
    {
        $tenant->load(['plan', 'users', 'subscriptions' => fn ($q) => $q->latest('id')]);
        $plans = SaasPlan::where('is_active', true)->orderBy('sort_order')->get();
        return view('owner.tenants.edit', compact('tenant', 'plans'));
    }

    /**
     * Update the specified ISP Tenant in storage.
     */
    public function update(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['required', 'string', 'max:255'],
            'slug' => ['required_if:domain_mode,platform', 'nullable', 'string', 'alpha_dash', 'max:50', 'unique:tenants,slug,' . $tenant->id],
            'domain' => ['nullable', 'string', 'max:255', 'unique:tenants,domain,' . $tenant->id],
            'custom_domain' => ['required_if:domain_mode,custom', 'nullable', 'string', 'max:255', 'unique:tenants,custom_domain,' . $tenant->id, 'regex:/^[a-z0-9.-]+$/i'],
            'domain_mode' => ['required', 'in:platform,custom,both'],
            'primary_domain' => ['nullable', 'in:platform,custom'],
            'phone' => ['required', 'string', 'max:20'],
            'alt_phone' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255', 'unique:tenants,email,' . $tenant->id],
            'address' => ['required', 'string', 'max:500'],
            'saas_plan_id' => ['required', 'exists:saas_plans,id'],
            'status' => ['required', 'in:active,suspended,pending,cancelled'],
            'duration_months' => ['nullable', 'in:trial,1,3,6,12'],
            'platform_sms_enabled' => ['sometimes', 'boolean'],
            'subscription_expires_at' => ['nullable', 'date'],
            'next_billing_date' => ['nullable', 'date'],
            'grace_period_ends_at' => ['nullable', 'date'],
            'auto_renew' => ['sometimes', 'boolean'],
            'wallet_balance' => ['nullable', 'numeric', 'min:0'],
        ]);

        $oldStatus = $tenant->status;
        $oldPlanId = $tenant->saas_plan_id;
        $oldSmsAccess = (bool) $tenant->platform_sms_enabled;
        $customDomain = $validated['custom_domain'] ?? $validated['domain'] ?? null;

        $expiresAt = $validated['subscription_expires_at'] ?? $tenant->subscription_expires_at;
        if ($request->filled('duration_months')) {
            $dur = $request->input('duration_months');
            $expiresAt = $dur === 'trial'
                ? now()->addDays((int) \App\Models\Setting::get('default_trial_days', 14))
                : now()->addMonthsNoOverflow((int) $dur);
        }

        $before = $tenant->only(['name', 'company_name', 'slug', 'domain', 'custom_domain', 'domain_mode', 'primary_domain', 'domain_status', 'status', 'saas_plan_id', 'subscription_expires_at', 'platform_sms_enabled']);

        $tenant->update([
            'name' => $validated['name'],
            'company_name' => $validated['company_name'],
            'slug' => strtolower($validated['slug'] ?? $tenant->slug),
            'domain' => $customDomain ? strtolower(trim($customDomain)) : null,
            'custom_domain' => $customDomain ? strtolower(trim($customDomain)) : null,
            'domain_mode' => $validated['domain_mode'] ?? 'platform',
            'primary_domain' => $validated['primary_domain'] ?? 'platform',
            'domain_status' => $customDomain ? ($tenant->custom_domain === $customDomain ? $tenant->domain_status : 'pending') : 'not_configured',
            'phone' => $validated['phone'],
            'alt_phone' => $validated['alt_phone'],
            'email' => $validated['email'],
            'address' => $validated['address'] ?? null,
            'saas_plan_id' => $validated['saas_plan_id'],
            'status' => $validated['status'],
            'subscription_expires_at' => $expiresAt,
            'wallet_balance' => $validated['wallet_balance'] ?? $tenant->wallet_balance,
            'platform_sms_enabled' => $request->boolean('platform_sms_enabled'),
        ]);

        $activeSub = $tenant->subscriptions()->latest('id')->first();
        if ($activeSub) {
            $periodEnd = $expiresAt ? \Carbon\Carbon::parse($expiresAt) : $activeSub->current_period_end;
            $nextBilling = !empty($validated['next_billing_date'])
                ? \Carbon\Carbon::parse($validated['next_billing_date'])->toDateString()
                : ($periodEnd ? $periodEnd->copy()->addDay()->toDateString() : $activeSub->next_billing_date);

            $activeSub->update([
                'plan_id' => $validated['saas_plan_id'],
                'current_period_end' => $periodEnd ? $periodEnd->toDateString() : null,
                'next_billing_date' => $nextBilling,
                'grace_period_ends_at' => $validated['grace_period_ends_at'] ?? null,
                'auto_renew' => $request->boolean('auto_renew'),
            ]);
        }

        if ($oldSmsAccess !== (bool) $tenant->platform_sms_enabled) {
            $this->auditService->log($tenant, 'tenant_sms_access_updated', 'Platform SMS access updated.', [
                'enabled' => (bool) $tenant->platform_sms_enabled,
            ]);
        }

        // Record Audit Log
        $this->auditService->log(
            $tenant,
            'tenant_updated',
            "Updated profile information for '{$tenant->name}'.",
            ['before' => $before, 'after' => $tenant->only(['name', 'company_name', 'slug', 'domain', 'custom_domain', 'domain_mode', 'primary_domain', 'domain_status', 'status', 'saas_plan_id', 'subscription_expires_at', 'platform_sms_enabled']), 'old_status' => $oldStatus, 'new_status' => $validated['status'], 'plan_changed' => ($oldPlanId != $validated['saas_plan_id'])]
        );

        return redirect()->route('owner.tenants.index')->with('success', "Tenant '{$tenant->name}' profile updated successfully.");
    }

    public function verifyDomain(Tenant $tenant)
    {
        $domain = strtolower(trim((string) ($tenant->custom_domain ?: $tenant->domain)));
        if (!$domain) {
            return back()->with('error', 'No custom domain is configured for this tenant.');
        }

        $resolved = gethostbynamel($domain) ?: [];
        $expectedIp = (string) config('app.server_ip', env('APP_SERVER_IP', request()->server('SERVER_ADDR', '')));
        $verified = $expectedIp !== '' && in_array($expectedIp, $resolved, true);

        $tenant->update([
            'domain_status' => $verified ? 'verified' : 'pending',
            'domain_verified_at' => $verified ? now() : null,
        ]);

        $this->auditService->log(
            $tenant,
            $verified ? 'domain_verified' : 'domain_verification_failed',
            "Custom domain '{$domain}' DNS verification " . ($verified ? 'succeeded.' : 'failed.'),
            ['domain' => $domain, 'resolved_ips' => $resolved, 'expected_ip' => $expectedIp, 'result' => $verified ? 'verified' : 'pending']
        );

        return back()->with($verified ? 'success' : 'error', $verified ? 'Custom domain verified successfully.' : 'DNS does not point to the configured application server yet.');
    }

    /**
     * Extend or adjust the subscription validity for a tenant.
     */
    public function extendSubscription(Request $request, Tenant $tenant)
    {
        $before = $tenant->only(['status', 'subscription_expires_at']);
        $request->validate([
            'extension_type' => ['required', 'in:1_month,3_months,6_months,1_year,custom_date'],
            'custom_date' => ['nullable', 'date', 'required_if:extension_type,custom_date'],
            'reactivate_if_suspended' => ['nullable', 'boolean'],
        ]);

        $currentExpiry = $tenant->subscription_expires_at ? Carbon::parse($tenant->subscription_expires_at) : now();
        $baseDate = $currentExpiry->isPast() ? now() : $currentExpiry;

        switch ($request->extension_type) {
            case '1_month':
                $newExpiry = $baseDate->copy()->addMonth();
                break;
            case '3_months':
                $newExpiry = $baseDate->copy()->addMonths(3);
                break;
            case '6_months':
                $newExpiry = $baseDate->copy()->addMonths(6);
                break;
            case '1_year':
                $newExpiry = $baseDate->copy()->addYear();
                break;
            case 'custom_date':
                $newExpiry = Carbon::parse($request->custom_date);
                break;
            default:
                $newExpiry = $baseDate->copy()->addMonth();
                break;
        }

        $updateData = [
            'subscription_expires_at' => $newExpiry->format('Y-m-d'),
        ];

        if ($request->filled('reactivate_if_suspended') || $tenant->status !== 'active') {
            $updateData['status'] = 'active';
        }

        $tenant->update($updateData);

        // Record Audit Log
        $this->auditService->log(
            $tenant,
            'subscription_extended',
            "Extended subscription validity until " . $newExpiry->format('d M, Y') . " ({$request->extension_type}).",
            ['before' => $before, 'after' => ['status' => $tenant->status, 'subscription_expires_at' => $newExpiry->toDateString()]]
        );

        return back()->with('success', "Subscription for '{$tenant->name}' extended until " . $newExpiry->format('d M, Y') . '.');
    }

    /**
     * Remove the specified ISP Tenant from storage.
     */
    public function destroy(Tenant $tenant)
    {
        $activeUsers = $tenant->users()->where('status', 'active')->count();
        $invoiceCount = $tenant->invoices()->count();

        if ($activeUsers > 0 || $invoiceCount > 0) {
            return back()->with('error', "Tenant '{$tenant->name}' cannot be deleted while it has {$activeUsers} active user(s) and {$invoiceCount} invoice(s). Suspend or archive dependencies first.");
        }

        $tenantName = $tenant->name;
        $before = $tenant->only(['id', 'name', 'company_name', 'status', 'saas_plan_id', 'subscription_expires_at']);
        
        // Log prior to deletion
        $this->auditService->log(
            $tenant->id,
            'tenant_deleted',
            "Permanently removed ISP Tenant '{$tenantName}' and all associated records."
            , ['before' => $before, 'result' => 'soft_deleted']
        );

        DB::transaction(function () use ($tenant) {
            $tenant->delete();
        });

        return redirect()->route('owner.tenants.index')->with('success', "ISP Tenant '{$tenantName}' and associated records removed successfully.");
    }

    /**
     * Toggle active/suspended status of a tenant.
     */
    public function toggleStatus(Tenant $tenant)
    {
        $before = $tenant->only(['status']);
        $newStatus = $tenant->status === 'active' ? 'suspended' : 'active';
        $tenant->update(['status' => $newStatus]);

        $this->auditService->log(
            $tenant,
            'status_toggled',
            "Changed tenant status from '{$before['status']}' to '{$newStatus}'.",
            ['before' => $before, 'after' => ['status' => $newStatus]]
        );

        $msg = $newStatus === 'active' ? "Tenant '{$tenant->name}' is now active." : "Tenant '{$tenant->name}' has been suspended.";
        return back()->with('success', $msg);
    }

    public function toggleSmsAccess(Tenant $tenant)
    {
        $previous = (bool) $tenant->platform_sms_enabled;
        $tenant->update(['platform_sms_enabled' => ! $previous]);
        $this->auditService->log($tenant, 'tenant_sms_access_toggled', 'Platform SMS service access toggled.', [
            'previous_enabled' => $previous,
            'enabled' => (bool) $tenant->fresh()->platform_sms_enabled,
        ]);

        return back()->with('success', $tenant->platform_sms_enabled
            ? "SMS service enabled for '{$tenant->name}'."
            : "SMS service disabled for '{$tenant->name}'.");
    }

    public function toggleIpLog(Tenant $tenant)
    {
        $previous = (bool) $tenant->ip_log_enabled;
        $tenant->update(['ip_log_enabled' => ! $previous]);
        $this->auditService->log($tenant, 'tenant_ip_log_toggled', 'IP/CGNAT logging access toggled.', [
            'previous_enabled' => $previous,
            'enabled' => (bool) $tenant->fresh()->ip_log_enabled,
        ]);

        return back()->with('success', $tenant->ip_log_enabled
            ? "IP logging enabled for '{$tenant->name}'."
            : "IP logging disabled for '{$tenant->name}'.");
    }

    public function updateIpLogSettings(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'ip_log_mode' => ['required', 'in:platform,custom_api'],
            'custom_log_api_url' => ['nullable', 'required_if:ip_log_mode,custom_api', 'url', 'max:255'],
            'custom_log_api_token' => ['nullable', 'string', 'max:500'],
            'custom_syslog_target' => ['nullable', 'string', 'max:100'],
        ]);

        $data = [
            'ip_log_mode' => $validated['ip_log_mode'],
            'custom_log_api_url' => $validated['ip_log_mode'] === 'custom_api' ? ($validated['custom_log_api_url'] ?? null) : null,
            'custom_syslog_target' => $validated['ip_log_mode'] === 'custom_api' ? ($validated['custom_syslog_target'] ?? null) : null,
        ];

        if ($validated['ip_log_mode'] === 'custom_api' && ! empty($validated['custom_log_api_token'])) {
            $data['custom_log_api_token'] = \Illuminate\Support\Facades\Crypt::encryptString($validated['custom_log_api_token']);
        } elseif ($validated['ip_log_mode'] === 'platform') {
            $data['custom_log_api_token'] = null;
        }

        $tenant->update($data);
        $this->auditService->log($tenant, 'tenant_ip_log_settings_updated', 'IP log server mode updated.', [
            'ip_log_mode' => $tenant->ip_log_mode,
            'has_custom_api_url' => ! empty($tenant->custom_log_api_url),
        ]);

        return back()->with('success', __('IP log server settings updated.'));
    }

    /**
     * Impersonate tenant admin to access their ISP dashboard.
     */
    public function impersonate(Tenant $tenant)
    {
        if (session()->has('impersonator_id')) {
            session()->forget([
                'impersonator_id',
                'impersonation_initiator_id',
                'impersonated_tenant_id',
                'impersonated_tenant_name',
                'impersonated_target_id',
                'impersonated_target_type',
                'impersonation_type',
                'impersonation_started_at',
                'impersonation_ip',
                'impersonation_user_agent',
            ]);
        }

        $adminUser = $tenant->users()->where('role', 'isp_admin')->first() ?? $tenant->users()->first();
        if (!$adminUser) {
            return back()->with('error', 'No ISP administrator user found for this tenant.');
        }

        // Record Audit Log
        $this->auditService->log(
            $tenant,
            'impersonated',
            "Super Admin impersonated ISP Administrator '{$adminUser->name}' ({$adminUser->email}).",
            ['admin_user_id' => $adminUser->id]
        );

        // Rotate the session before switching identities to prevent session fixation.
        session()->regenerate();

        // Store owner session info for quick reversal and expiry/audit controls.
        session([
            'impersonator_id' => Auth::id(),
            'impersonation_initiator_id' => Auth::id(),
            'impersonated_tenant_id' => $tenant->id,
            'impersonated_tenant_name' => $tenant->company_name ?: $tenant->name,
            'impersonated_target_id' => $adminUser->id,
            'impersonated_target_type' => 'user',
            'impersonation_type' => 'tenant',
            'impersonation_started_at' => now()->toIso8601String(),
            'impersonation_ip' => request()->ip(),
            'impersonation_user_agent' => request()->userAgent(),
        ]);

        Auth::login($adminUser);

        $targetHost = null;
        if (($tenant->domain_mode === 'custom' || $tenant->domain_mode === 'both') && !empty($tenant->custom_domain)) {
            $targetHost = preg_replace('#^https?://#i', '', trim($tenant->custom_domain));
        } elseif (!empty($tenant->slug) && config('app.owner_domain')) {
            $ownerHost = preg_replace('#^https?://#i', '', trim((string) config('app.owner_domain')));
            if (!filter_var($ownerHost, FILTER_VALIDATE_IP)) {
                $targetHost = $tenant->slug . '.' . $ownerHost;
            }
        }

        if ($targetHost) {
            $scheme = request()->isSecure() ? 'https' : 'http';
            return redirect()->away($scheme . '://' . $targetHost . '/admin/dashboard')
                ->with('success', "Logged in as administrator for '{$tenant->name}'.");
        }

        return redirect()->route('tenant.dashboard')->with('success', "Logged in as administrator for '{$tenant->name}'.");
    }

    /**
     * Leave impersonation and return to SaaS owner console.
     */
    public function leaveImpersonation()
    {
        if (session()->has('impersonator_id')) {
            $ownerId = session('impersonator_id');
            $tenant = session('impersonated_tenant_id')
                ? Tenant::find(session('impersonated_tenant_id'))
                : null;
            $owner = User::find($ownerId);

            if ($tenant) {
                $this->auditService->log(
                    $tenant,
                    'impersonation_ended',
                    "Owner ended impersonation session for target user ID " . (string) session('impersonated_target_id', 'unknown') . ".",
                    [
                        'initiator_id' => session('impersonation_initiator_id', $ownerId),
                        'target_id' => session('impersonated_target_id'),
                        'target_type' => session('impersonated_target_type'),
                        'started_at' => session('impersonation_started_at'),
                        'ip' => session('impersonation_ip'),
                        'user_agent' => session('impersonation_user_agent'),
                        'ended_at' => now()->toIso8601String(),
                    ]
                );
            }

            session()->forget([
                'impersonator_id',
                'impersonation_initiator_id',
                'impersonated_tenant_id',
                'impersonated_tenant_name',
                'impersonated_user_id',
                'impersonated_user_name',
                'impersonated_target_id',
                'impersonated_target_type',
                'impersonation_type',
                'impersonation_started_at',
                'impersonation_ip',
                'impersonation_user_agent',
            ]);

            if ($owner) {
                Auth::login($owner);
                return redirect()->route('owner.dashboard')->with('success', 'Returned to SaaS Owner Console.');
            }
        }
        return redirect()->route('owner.login');
    }
}
