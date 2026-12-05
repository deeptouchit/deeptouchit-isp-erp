<?php

namespace App\Http\Controllers\Tenant\Reseller;

use App\Http\Controllers\Controller;
use App\Models\TenantReseller;
use App\Models\TenantInternetPackage;
use App\Models\TenantCustomer;
use App\Models\TenantCoverageZone;
use App\Models\User;
use App\Services\Billing\PlanQuotaService;
use App\Services\Billing\ResellerWalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResellerDirectoryController extends Controller
{
    use ResellerPackageReport;

    public function __construct(
        private readonly ResellerWalletService $walletService
    ) {}

    /**
     * Display a listing of Sub-ISPs / Resellers.
     */
    public function index(Request $request): View
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(404, __('Tenant record not found.'));
        }

        $search = $request->input('search');
        $billingType = $request->input('billing_type');
        $status = $request->input('status');
        $walletState = $request->input('wallet_state');
        $hasPrefix = $request->input('has_prefix');
        $perPage = (int) $request->input('per_page', 20);

        // 1. Base Query
        $query = TenantReseller::where('tenant_id', $tenant->id);

        // 2. Filters
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('prefix', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($billingType) {
            $query->where('billing_type', $billingType);
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($walletState === 'positive') {
            $query->where('wallet_balance', '>', 0);
        } elseif ($walletState === 'zero_negative') {
            $query->where('wallet_balance', '<=', 0);
        } elseif ($walletState === 'credit_exceeded') {
            $query->whereRaw('wallet_balance < -credit_limit');
        }

        if ($hasPrefix === 'yes') {
            $query->whereNotNull('prefix')->where('prefix', '!=', '');
        } elseif ($hasPrefix === 'no') {
            $query->where(function ($q) {
                $q->whereNull('prefix')->orWhere('prefix', '');
            });
        }

        $activeMoreCount = ($request->filled('wallet_state') ? 1 : 0) + ($request->filled('has_prefix') ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        // 3. Pagination
        $resellers = $query->latest('id')->paginate($perPage)->withQueryString();

        // 4. Calculate 6-Card Metric KPIs
        $allResellers = TenantReseller::where('tenant_id', $tenant->id)->get();
        
        $totalResellers = $allResellers->count();
        $activeResellers = $allResellers->where('status', 'active')->count();
        $prepaidResellers = $allResellers->where('billing_type', 'PREPAID_WALLET')->count();
        $postpaidResellers = $allResellers->whereIn('billing_type', ['POSTPAID_MONTHLY', 'BANDWIDTH_WHOLESALE'])->count();
        $totalWalletBalance = (float) $allResellers->sum('wallet_balance');
        $totalMonthlySoftwareFees = (float) $allResellers->sum('monthly_panel_charge');

        // 5. Plan Quota Resolution
        $tenant->loadMissing('plan');
        $plan = $tenant->plan;
        $resellerQuota = $plan ? (int) $plan->reseller_limit : 5;
        $quotaUsed = $totalResellers;
        $quotaRemaining = max(0, $resellerQuota - $quotaUsed);
        $isQuotaReached = ($resellerQuota > 0 && $quotaUsed >= $resellerQuota);

        // Next default code for quick add modal
        $nextCode = TenantReseller::generateNextCode($tenant->id);

        return view('tenant.resellers.index', compact(
            'tenant',
            'plan',
            'resellers',
            'totalResellers',
            'activeResellers',
            'prepaidResellers',
            'postpaidResellers',
            'totalWalletBalance',
            'totalMonthlySoftwareFees',
            'resellerQuota',
            'quotaUsed',
            'quotaRemaining',
            'isQuotaReached',
            'nextCode',
            'search',
            'billingType',
            'status',
            'walletState',
            'hasPrefix',
            'activeMoreCount',
            'isMoreOpen',
            'perPage'
        ));
    }

    /**
     * Store a newly created Reseller in storage.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        // Enforce ISP Tenant Plan Reseller Quota via PlanQuotaService
        $resellerQuotaCheck = PlanQuotaService::checkQuota($tenant, 'reseller');
        if (!$resellerQuotaCheck['allowed']) {
            return PlanQuotaService::denyResponse($request, $resellerQuotaCheck['message']);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50',
            'prefix' => 'nullable|string|max:20',
            'contact_person' => 'required|string|max:255',
            'mobile' => 'required|string|max:50',
            'email' => ['nullable', 'email', 'max:255', Rule::requiredIf($request->boolean('create_portal_user'))],
            'address' => 'nullable|string',
            'billing_type' => 'required|in:PREPAID_WALLET,POSTPAID_MONTHLY,BANDWIDTH_WHOLESALE',
            'wallet_balance' => 'nullable|numeric',
            'credit_limit' => 'nullable|numeric|min:0',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'exclude_vat_from_commission' => 'nullable|boolean',
            'monthly_panel_charge' => 'nullable|numeric|min:0',
            'panel_expiry_date' => 'nullable|date',
            'status' => 'required|in:active,inactive,suspended',
            'notes' => 'nullable|string',
            'create_portal_user' => 'nullable|boolean',
            'portal_password' => ['nullable', 'string', 'min:12', Rule::requiredIf($request->boolean('create_portal_user'))],
        ]);

        if ($request->boolean('create_portal_user')) {
            abort_unless(Auth::user()->hasPermission('resellers.portal'), 403);
        }

        // Clean prefix (alphanumeric only, lowercase)
        $prefix = !empty($validated['prefix']) ? Str::slug($validated['prefix'], '') : null;

        // Check unique code within tenant
        $exists = TenantReseller::where('tenant_id', $tenant->id)
            ->where('code', $validated['code'])
            ->exists();
        if ($exists) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('Reseller code :code already exists.', ['code' => $validated['code']]),
                ], 422);
            }
            return back()->withErrors(['code' => __('Reseller code already exists.')])->withInput();
        }

        // Check unique prefix within tenant
        if ($prefix) {
            $prefixExists = TenantReseller::where('tenant_id', $tenant->id)
                ->where('prefix', $prefix)
                ->exists();
            if ($prefixExists) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => __('Customer Username prefix :prefix is already used by another reseller.', ['prefix' => $prefix]),
                    ], 422);
                }
                return back()->withErrors(['prefix' => __('Prefix already used by another reseller.')])->withInput();
            }
        }

        DB::beginTransaction();
        try {
            $reseller = TenantReseller::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['name'],
                'code' => $validated['code'],
                'prefix' => $prefix,
                'contact_person' => $validated['contact_person'],
                'mobile' => $validated['mobile'],
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'] ?? null,
                'billing_type' => $validated['billing_type'],
                'wallet_balance' => $validated['wallet_balance'] ?? 0.00,
                'credit_limit' => $validated['credit_limit'] ?? 0.00,
                'commission_rate' => $validated['commission_rate'] ?? 0.00,
                'exclude_vat_from_commission' => $request->has('exclude_vat_from_commission') ? $request->boolean('exclude_vat_from_commission') : true,
                'monthly_panel_charge' => $validated['monthly_panel_charge'] ?? 0.00,
                'panel_expiry_date' => $validated['panel_expiry_date'] ?? null,
                'panel_billing_status' => 'ACTIVE',
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);

            // Optional portal admin user creation
            if (!empty($validated['create_portal_user']) && !empty($validated['email'])) {
                $portalUser = User::where('tenant_id', $tenant->id)
                    ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim($validated['email']))])
                    ->first();

                $password = $validated['portal_password'];
                $portalData = [
                    'tenant_id' => $tenant->id,
                    'reseller_id' => $reseller->id,
                    'name' => $validated['contact_person'] ?: $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['mobile'],
                    'role' => 'reseller_admin',
                    'status' => 'active',
                ];

                if ($portalUser && ($portalUser->reseller_id !== $reseller->id || $portalUser->role !== 'reseller_admin')) {
                    throw ValidationException::withMessages([
                        'email' => __('This email already belongs to another tenant user and cannot be converted into a reseller portal account.'),
                    ]);
                }

                if ($portalUser) {
                    $portalData['password'] = Hash::make($password);
                    $portalUser->update($portalData);
                } else {
                    $portalData['password'] = Hash::make($password);
                    User::create($portalData);
                }
            }

            DB::commit();

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => __('Reseller :name created successfully!', ['name' => $reseller->name]),
                    'reseller' => $reseller,
                ]);
            }

            return redirect()->route('tenant.resellers.index')->with('success', __('Reseller :name created successfully!', ['name' => $reseller->name]));
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof ValidationException) {
                throw $e;
            }
            report($e);
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('Failed to create reseller. Please review the information and try again.'),
                ], 500);
            }
            return back()->with('error', __('Failed to create reseller. Please review the information and try again.'))->withInput();
        }
    }

    /**
     * Display the dedicated details page of a single Reseller.
     */
    public function show(Request $request, int $id): View|JsonResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $reseller = TenantReseller::where('tenant_id', $tenant->id)
            ->with(['bandwidthAllocation'])
            ->findOrFail($id);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'reseller' => $reseller,
            ]);
        }

        // 1. Subscriber Counts and Stats
        $customersQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->where('reseller_id', $reseller->id);

        $totalCustomers = (clone $customersQuery)->count();
        $activeCustomers = (clone $customersQuery)->where('status', 'active')->count();
        $onlineCustomers = (clone $customersQuery)->where('online_status', 'online')->count();
        $dueCustomers = (clone $customersQuery)->where('due_amount', '>', 0)->count();
        $totalMonthlyRevenue = (float) (clone $customersQuery)->sum('monthly_bill');

        // 2. Staff and Operators
        $staffCount = User::where('tenant_id', $tenant->id)
            ->where('reseller_id', $reseller->id)
            ->count();
        $staffList = User::where('tenant_id', $tenant->id)
            ->where('reseller_id', $reseller->id)
            ->latest('id')
            ->take(6)
            ->get();

        // 3. Recent Wholesale Invoices
        $recentInvoices = $reseller->invoices()
            ->latest('id')
            ->take(5)
            ->get();

        // 4. Recent Subscribers Preview
        $recentCustomers = (clone $customersQuery)
            ->with('package')
            ->latest('id')
            ->take(8)
            ->get();

        // 5. Assigned Coverage Zones
        $coverageZones = TenantCoverageZone::where('tenant_id', $tenant->id)
            ->where('reseller_id', $reseller->id)
            ->get();

        // 6. Bandwidth Allocation Profile
        $bandwidth = $reseller->bandwidthAllocation;
        $totalBandwidthMbps = $bandwidth ? (float) ($bandwidth->total_bandwidth_mbps ?? 0) : 0;

        return view('tenant.resellers.show', compact(
            'tenant',
            'reseller',
            'totalCustomers',
            'activeCustomers',
            'onlineCustomers',
            'dueCustomers',
            'totalMonthlyRevenue',
            'staffCount',
            'staffList',
            'recentInvoices',
            'recentCustomers',
            'coverageZones',
            'bandwidth',
            'totalBandwidthMbps'
        ));
    }

    /**
     * Update the specified Reseller in storage.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $reseller = TenantReseller::where('tenant_id', $tenant->id)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50',
            'prefix' => 'nullable|string|max:20',
            'contact_person' => 'required|string|max:255',
            'mobile' => 'required|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'billing_type' => 'required|in:PREPAID_WALLET,POSTPAID_MONTHLY,BANDWIDTH_WHOLESALE',
            'credit_limit' => 'nullable|numeric|min:0',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'exclude_vat_from_commission' => 'nullable|boolean',
            'monthly_panel_charge' => 'nullable|numeric|min:0',
            'panel_expiry_date' => 'nullable|date',
            'panel_billing_status' => 'nullable|in:ACTIVE,EXPIRED,GRACE_PERIOD',
            'status' => 'required|in:active,inactive,suspended',
            'notes' => 'nullable|string',
        ]);

        $prefix = !empty($validated['prefix']) ? Str::slug($validated['prefix'], '') : null;

        // Check code uniqueness excluding this record
        $codeExists = TenantReseller::where('tenant_id', $tenant->id)
            ->where('code', $validated['code'])
            ->where('id', '!=', $id)
            ->exists();
        if ($codeExists) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => __('Code :code is already in use.', ['code' => $validated['code']])], 422);
            }
            return back()->withErrors(['code' => __('Code already in use.')])->withInput();
        }

        // Check prefix uniqueness excluding this record
        if ($prefix) {
            $prefixExists = TenantReseller::where('tenant_id', $tenant->id)
                ->where('prefix', $prefix)
                ->where('id', '!=', $id)
                ->exists();
            if ($prefixExists) {
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => __('Prefix :prefix is already in use.', ['prefix' => $prefix])], 422);
                }
                return back()->withErrors(['prefix' => __('Prefix already in use.')])->withInput();
            }
        }

        $reseller->update([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'prefix' => $prefix,
            'contact_person' => $validated['contact_person'],
            'mobile' => $validated['mobile'],
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'billing_type' => $validated['billing_type'],
            'credit_limit' => $validated['credit_limit'] ?? 0.00,
            'commission_rate' => $validated['commission_rate'] ?? 0.00,
            'exclude_vat_from_commission' => $request->has('exclude_vat_from_commission') ? $request->boolean('exclude_vat_from_commission') : (bool) ($reseller->exclude_vat_from_commission ?? true),
            'monthly_panel_charge' => $validated['monthly_panel_charge'] ?? 0.00,
            'panel_expiry_date' => $validated['panel_expiry_date'] ?? null,
            'panel_billing_status' => $validated['panel_billing_status'] ?? 'ACTIVE',
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Reseller :name updated successfully!', ['name' => $reseller->name]),
                'reseller' => $reseller,
            ]);
        }

        return redirect()->route('tenant.resellers.index')->with('success', __('Reseller :name updated successfully!', ['name' => $reseller->name]));
    }

    /**
     * Update tenant-wide reseller VAT exclusion policy from /admin/resellers.
     */
    public function updateVatSettings(Request $request): JsonResponse
    {
        $tenant = \App\Models\Tenant::findOrFail(Auth::user()->tenant_id);
        $validated = $request->validate([
            'reseller_vat_exclusion_enabled' => ['required', 'boolean'],
            'reseller_vat_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'reseller_vat_threshold' => ['required', 'numeric', 'min:0', 'max:100000'],
            'apply_to_all' => ['nullable', 'in:none,enable,disable'],
        ]);

        $tenant->update([
            'reseller_vat_exclusion_enabled' => (bool) $validated['reseller_vat_exclusion_enabled'],
            'reseller_vat_rate' => round((float) $validated['reseller_vat_rate'], 2),
            'reseller_vat_threshold' => round((float) $validated['reseller_vat_threshold'], 2),
        ]);

        $applyToAll = $validated['apply_to_all'] ?? 'none';
        if ($applyToAll === 'enable' || $applyToAll === 'disable') {
            TenantReseller::where('tenant_id', $tenant->id)->update([
                'exclude_vat_from_commission' => $applyToAll === 'enable',
            ]);
        }

        \App\Models\TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => User::class,
            'actor_id' => Auth::id(),
            'actor_name' => Auth::user()?->name ?: 'Admin',
            'event_type' => 'RESELLER_VAT_SETTINGS_UPDATED',
            'description' => 'Updated reseller VAT exclusion policy: '
                . ($tenant->reseller_vat_exclusion_enabled ? 'Enabled' : 'Disabled')
                . " ({$tenant->reseller_vat_rate}% above {$tenant->reseller_vat_threshold}, bulk={$applyToAll}).",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => __('VAT rule settings updated successfully.'),
        ]);
    }

    /**
     * Toggle VAT deduction rule for a single reseller.
     */
    public function toggleVat(Request $request, $id): JsonResponse
    {
        $tenant = \App\Models\Tenant::findOrFail(Auth::user()->tenant_id);
        $reseller = TenantReseller::where('tenant_id', $tenant->id)->findOrFail($id);

        $next = $request->has('exclude_vat_from_commission')
            ? $request->boolean('exclude_vat_from_commission')
            : ! (bool) ($reseller->exclude_vat_from_commission ?? true);

        $reseller->update(['exclude_vat_from_commission' => $next]);

        \App\Models\TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => User::class,
            'actor_id' => Auth::id(),
            'actor_name' => Auth::user()?->name ?: 'Admin',
            'event_type' => 'RESELLER_VAT_TOGGLED',
            'description' => ($next ? 'Enabled' : 'Disabled') . " VAT deduction on commission for reseller '{$reseller->name}'.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'exclude_vat_from_commission' => $next,
            'message' => $next
                ? __('VAT deduction enabled for :name.', ['name' => $reseller->name])
                : __('VAT deduction disabled for :name.', ['name' => $reseller->name]),
        ]);
    }

    /**
     * Create or reset a reseller partner portal login.
     */
    public function portalInvitation(Request $request, int $id): JsonResponse
    {
        $reseller = TenantReseller::where('tenant_id', Auth::user()->tenant_id)->findOrFail($id);
        abort_unless($reseller->status === 'active' && $reseller->email, 422);
        $user = User::where('tenant_id', $reseller->tenant_id)
            ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim($reseller->email))])->first();
        abort_if($user && ((int) $user->reseller_id !== $reseller->id || $user->role !== 'reseller_admin' || $user->status !== 'active'), 409);
        $user ??= User::create([
            'tenant_id' => $reseller->tenant_id, 'reseller_id' => $reseller->id,
            'email' => strtolower(trim($reseller->email)), 'name' => $reseller->contact_person ?: $reseller->name,
            'role' => 'reseller_admin', 'status' => 'active', 'password' => Hash::make(Str::random(64)),
        ]);

        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'tenant.resellers.portal.setup', now()->addMinutes(30),
            ['user' => $user->id, 'version' => $this->portalSetupVersion($user)],
        );
        try {
            $sent = \Illuminate\Support\Facades\Mail::raw(
                __('Set your reseller portal password within 30 minutes using this link:') . "\n\n" . $url,
                fn ($message) => $message->to($user->email)->subject(__('Reseller portal invitation')),
            );
            if ($sent === null) {
                throw new \RuntimeException('Mail transport did not accept reseller invitation.');
            }
        } catch (\Throwable $exception) {
            \Illuminate\Support\Facades\Log::warning('Reseller invitation delivery failed', [
                'reseller_id' => $reseller->id, 'exception' => $exception::class,
            ]);
            return response()->json(['success' => false, 'message' => __('Invitation could not be sent. Please try again.')], 503);
        }

        return response()->json(['success' => true, 'message' => __('Portal invitation sent.')]);
    }

    private function portalSetupVersion(User $user): string
    {
        return hash_hmac('sha256', $user->getAuthPassword(), (string) config('app.key'));
    }

    public function showPortalSetup(Request $request, int $user): View
    {
        return view('tenant.resellers.portal-setup');
    }

    public function completePortalSetup(Request $request, int $user): RedirectResponse
    {
        $validated = $request->validate(['password' => 'required|string|min:12|max:72|confirmed']);
        DB::transaction(function () use ($request, $user, $validated): void {
            $portal = User::where('role', 'reseller_admin')->where('status', 'active')->lockForUpdate()->findOrFail($user);
            abort_unless(TenantReseller::whereKey($portal->reseller_id)->where('tenant_id', $portal->tenant_id)
                ->where('status', 'active')->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim($portal->email))])->exists(), 403);
            abort_unless(hash_equals($this->portalSetupVersion($portal), (string) $request->query('version')), 403);
            $portal->forceFill(['password' => Hash::make($validated['password']), 'remember_token' => null])->save();
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $portal->id)->delete();
            }
        });

        return redirect()->route('tenant.login')->with('success', __('Portal password saved.'));
    }

    public function portalLogin(Request $request, int $id): JsonResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $reseller = TenantReseller::where('tenant_id', $tenant->id)->findOrFail($id);
        abort_unless($reseller->status === 'active', 422, __('The reseller must be active to manage portal access.'));
        if (!$reseller->email) {
            return response()->json([
                'success' => false,
                'message' => __('Reseller email is missing. Add an email first.'),
            ], 422);
        }

        $validated = $request->validate([
            'password' => 'required|string|min:12',
        ]);
        $password = $validated['password'];

        $portalUser = User::where('tenant_id', $tenant->id)
            ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim($reseller->email))])
            ->first();

        if ($portalUser && ($portalUser->reseller_id !== $reseller->id || $portalUser->role !== 'reseller_admin')) {
            return response()->json([
                'success' => false,
                'message' => __('This email belongs to another tenant user. Use a unique reseller portal email.'),
            ], 409);
        }

        $portalData = [
            'tenant_id' => $tenant->id,
            'reseller_id' => $reseller->id,
            'name' => $reseller->contact_person ?: $reseller->name,
            'email' => $reseller->email,
            'phone' => $reseller->mobile,
            'password' => Hash::make($password),
            'role' => 'reseller_admin',
            'status' => 'active',
        ];

        if ($portalUser) {
            DB::transaction(function () use ($portalUser, $portalData): void {
                $portalUser->forceFill($portalData + ['remember_token' => null])->save();
                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table'))
                        ->where('user_id', $portalUser->id)->delete();
                }
            });
        } else {
            User::create($portalData);
        }

        return response()->json([
            'success' => true,
            'message' => __('Portal login created/reset successfully.'),
            'email' => $reseller->email,
        ]);
    }

    /**
     * Toggle status (active/suspended/inactive).
     */
    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $reseller = TenantReseller::where('tenant_id', $tenant->id)->findOrFail($id);
        $newStatus = $request->input('status');

        if (!in_array($newStatus, ['active', 'inactive', 'suspended'])) {
            $newStatus = ($reseller->status === 'active') ? 'suspended' : 'active';
        }

        $reseller->update(['status' => $newStatus]);

        $statusMessage = match ($newStatus) {
            'active' => __('Reseller :name has been activated.', ['name' => $reseller->name]),
            'suspended' => __('Reseller :name has been suspended.', ['name' => $reseller->name]),
            'inactive' => __('Reseller :name has been deactivated.', ['name' => $reseller->name]),
            default => __('Reseller :name status updated.', ['name' => $reseller->name]),
        };

        return response()->json([
            'success' => true,
            'message' => $statusMessage,
            'new_status' => $newStatus,
        ]);
    }

    /**
     * Quick Wallet Recharge / Balance Adjustment.
     */
    public function adjustWallet(Request $request, int $id): JsonResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $reseller = TenantReseller::where('tenant_id', $tenant->id)->findOrFail($id);

        $validated = $request->validate([
            'type' => 'required|in:credit,debit',
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string|max:255',
        ]);

        $result = $this->walletService->adjust(
            $reseller,
            $validated['type'],
            (float) $validated['amount'],
            $validated['notes'] ?? null,
        );
        $newBalance = (float) $result['reseller']->wallet_balance;

        return response()->json([
            'success' => true,
            'message' => __('Wallet balance updated! New Balance: :balance', ['balance' => number_format($newBalance, 2)]),
            'new_balance' => $newBalance,
        ]);
    }

    /**
     * Delete reseller if allowed.
     */
    public function destroy(int $id): JsonResponse|RedirectResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $reseller = TenantReseller::where('tenant_id', $tenant->id)->findOrFail($id);
        $name = $reseller->name;
        $reseller->delete();

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Reseller :name deleted successfully.', ['name' => $name]),
            ]);
        }

        return redirect()->route('tenant.resellers.index')->with('success', __('Reseller :name deleted successfully.', ['name' => $name]));
    }

    /**
     * Show Excel / CSV Import Page for Resellers.
     */
    public function importView(Request $request): View
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(404, __('Tenant record not found.'));
        }

        $totalResellers = TenantReseller::where('tenant_id', $tenant->id)->count();

        return view('tenant.resellers.import', compact('tenant', 'totalResellers'));
    }

    /**
     * Download Standard CSV / Excel Template for Reseller Import.
     */
    public function downloadSampleTemplate(Request $request)
    {
        $fileName = "reseller_import_template_" . date('Y-m-d') . ".csv";

        $headers = [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=\"{$fileName}\"",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $columns = [
            'Reseller Name', 'Code', 'Prefix', 'Contact Person', 'Mobile Phone', 
            'Email', 'Address', 'Billing Type (prepaid/postpaid)', 'Commission Rate (%)', 
            'Credit Limit', 'Monthly Panel Charge', 'Initial Wallet Balance', 'Status (active/inactive)', 'Notes'
        ];

        $sampleRows = [
            [
                'SpeedNet Online Ltd', 'RES-001', 'SN', 'Md. Rahim Ahmed', '01711223344',
                'rahim@speednet.com', 'House 12, Road 4, Sector 3, Uttara, Dhaka', 'prepaid', '25.00',
                '5000.00', '500.00', '0.00', 'active', 'Primary Sub-ISP Partner'
            ],
            [
                'FastLink Fiber Network', 'RES-002', 'FL', 'Karim Chowdhury', '01811334455',
                'karim@fastlink.net', 'Agrabad Commercial Area, Chattogram', 'postpaid', '30.00',
                '10000.00', '1000.00', '0.00', 'active', 'Enterprise Franchise Partner'
            ],
            [
                'Surma Broadband', 'RES-003', 'SB', 'Tanjil Hasan', '01911445566',
                'tanjil@surmabb.com', 'Zindabazar, Sylhet', 'prepaid', '20.00',
                '3000.00', '400.00', '0.00', 'active', 'Zonal Partner'
            ]
        ];

        $callback = function () use ($columns, $sampleRows) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // UTF-8 BOM for Microsoft Excel
            fputcsv($file, $columns);
            foreach ($sampleRows as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Process Bulk Reseller Import from CSV / Excel file.
     */
    public function importProcess(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(404, __('Tenant record not found.'));
        }

        $request->validate([
            'file' => 'required|file|max:10240',
            'duplicate_action' => 'nullable|string|in:skip,update',
            'default_billing_type' => 'nullable|string|in:prepaid,postpaid',
            'default_commission_rate' => 'nullable|numeric|min:0|max:100',
            'default_status' => 'nullable|string|in:active,inactive',
        ]);

        $file = $request->file('file');
        $normalizeBillingType = function($val, $fallback = 'PREPAID_WALLET') {
            $v = strtolower(trim((string)$val));
            if (str_contains($v, 'postpaid') || str_contains($v, 'monthly')) {
                return 'POSTPAID_MONTHLY';
            }
            if (str_contains($v, 'bandwidth') || str_contains($v, 'wholesale')) {
                return 'BANDWIDTH_WHOLESALE';
            }
            if (str_contains($v, 'prepaid') || str_contains($v, 'wallet')) {
                return 'PREPAID_WALLET';
            }
            return $fallback;
        };

        $defaultBillingType = $normalizeBillingType($request->input('default_billing_type', 'PREPAID_WALLET'));
        $defaultCommission = (float) $request->input('default_commission_rate', 0);
        $defaultStatus = in_array(strtolower((string)$request->input('default_status', 'active')), ['active', 'inactive', 'suspended'])
            ? strtolower((string)$request->input('default_status', 'active'))
            : 'active';

        $path = $file->getRealPath();
        $handle = fopen($path, 'r');
        if (!$handle) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => __('Unable to read uploaded file.')], 422);
            }
            return back()->with('error', __('Unable to read uploaded file.'));
        }

        // Strip UTF-8 BOM if present
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $headerRow = fgetcsv($handle);
        if (!$headerRow) {
            fclose($handle);
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => __('The uploaded file is empty.')], 422);
            }
            return back()->with('error', __('The uploaded file is empty.'));
        }

        // Normalize headers
        $cleanHeaders = array_map(function($h) {
            $h = strtolower(trim((string)$h));
            return preg_replace('/[^a-z0-9_]/', '', str_replace([' ', '/', '-', '(', ')', '%'], '_', $h));
        }, $headerRow);

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $rowNum = 1;

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                // Skip empty row
                if (empty(array_filter($row))) {
                    continue;
                }

                $data = [];
                foreach ($cleanHeaders as $idx => $key) {
                    $data[$key] = isset($row[$idx]) ? trim($row[$idx]) : '';
                }

                // Reseller Name
                $name = '';
                foreach ($data as $k => $v) {
                    if (str_contains($k, 'name') && !str_contains($k, 'contact') && !empty($v)) {
                        $name = $v;
                        break;
                    }
                }
                if (empty($name)) {
                    $skipped++;
                    $errors[] = __('Row :row: Reseller Name is missing.', ['row' => $rowNum]);
                    continue;
                }

                $code = $data['code'] ?? ($data['reseller_code'] ?? '');
                $prefix = $data['prefix'] ?? '';
                $contactPerson = $data['contact_person'] ?? ($data['contact'] ?? '');
                $mobile = $data['mobile_phone'] ?? ($data['mobile'] ?? ($data['phone'] ?? ($data['phone_number'] ?? '')));
                $email = $data['email'] ?? '';
                $address = $data['address'] ?? '';

                // Billing Type
                $billingType = $defaultBillingType;
                foreach ($data as $k => $v) {
                    if (str_contains($k, 'billing') && !empty($v)) {
                        $billingType = $normalizeBillingType($v, $defaultBillingType);
                        break;
                    }
                }

                // Commission Rate
                $commRate = $defaultCommission;
                foreach ($data as $k => $v) {
                    if (str_starts_with($k, 'commission') && is_numeric($v)) {
                        $commRate = (float) $v;
                        break;
                    }
                }

                // Credit Limit
                $creditLimit = 0.00;
                foreach ($data as $k => $v) {
                    if (str_contains($k, 'credit') && is_numeric($v)) {
                        $creditLimit = (float) $v;
                        break;
                    }
                }

                // Monthly Panel Charge
                $panelCharge = 0.00;
                foreach ($data as $k => $v) {
                    if (str_contains($k, 'panel') && is_numeric($v)) {
                        $panelCharge = (float) $v;
                        break;
                    }
                }

                // Initial Wallet Balance
                $initialWallet = 0.00;
                foreach ($data as $k => $v) {
                    if (str_contains($k, 'wallet') && is_numeric($v)) {
                        $initialWallet = (float) $v;
                        break;
                    }
                }

                // Status
                $status = $defaultStatus;
                foreach ($data as $k => $v) {
                    if (str_starts_with($k, 'status') && !empty($v)) {
                        $st = strtolower(trim($v));
                        if (in_array($st, ['active', 'inactive', 'suspended'])) {
                            $status = $st;
                        }
                        break;
                    }
                }

                $notes = $data['notes'] ?? ($data['note'] ?? ($data['remarks'] ?? ''));

                // Generate code if missing
                if (empty($code)) {
                    $nextNum = TenantReseller::where('tenant_id', $tenant->id)->count() + $imported + 1;
                    $code = 'RES-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
                }

                if (empty($prefix)) {
                    $cleanWords = preg_replace('/[^A-Za-z0-9]/', '', $name);
                    $prefix = strtoupper(substr($cleanWords, 0, 3));
                }

                // Check duplicate by code or (name + mobile)
                $existing = TenantReseller::where('tenant_id', $tenant->id)
                    ->where(function($q) use ($code, $name, $mobile) {
                        $q->where('code', $code);
                        if (!empty($mobile)) {
                            $q->orWhere('mobile', $mobile);
                        }
                    })
                    ->first();

                if ($existing) {
                    if ($duplicateAction === 'update') {
                        $existing->update([
                            'name' => $name,
                            'prefix' => $prefix ?: $existing->prefix,
                            'contact_person' => $contactPerson ?: $existing->contact_person,
                            'mobile' => $mobile ?: $existing->mobile,
                            'email' => $email ?: $existing->email,
                            'address' => $address ?: $existing->address,
                            'billing_type' => $billingType,
                            'commission_rate' => $commRate,
                            'credit_limit' => $creditLimit ?: $existing->credit_limit,
                            'monthly_panel_charge' => $panelCharge ?: $existing->monthly_panel_charge,
                            'status' => $status,
                            'notes' => $notes ?: $existing->notes,
                        ]);
                        $updated++;
                    } else {
                        $skipped++;
                    }
                    continue;
                }

                TenantReseller::create([
                    'tenant_id' => $tenant->id,
                    'name' => $name,
                    'code' => $code,
                    'prefix' => $prefix,
                    'contact_person' => $contactPerson,
                    'mobile' => $mobile,
                    'email' => $email,
                    'address' => $address,
                    'billing_type' => $billingType,
                    'wallet_balance' => $initialWallet,
                    'credit_limit' => $creditLimit,
                    'commission_rate' => $commRate,
                    'monthly_panel_charge' => $panelCharge,
                    'status' => $status,
                    'notes' => $notes,
                ]);

                $imported++;
            }

            DB::commit();
            fclose($handle);

            $parts = [
                __('Import completed! Successfully imported :count resellers.', ['count' => $imported]),
            ];
            if ($updated > 0) {
                $parts[] = __('Updated :count existing.', ['count' => $updated]);
            }
            if ($skipped > 0) {
                $parts[] = __('Skipped :count duplicates/empty.', ['count' => $skipped]);
            }
            $msg = implode(' ', $parts);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'imported' => $imported,
                    'updated' => $updated,
                    'skipped' => $skipped,
                    'errors' => array_slice($errors, 0, 10),
                ]);
            }

            return redirect()->route('tenant.resellers.index')->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            \Illuminate\Support\Facades\Log::error("Reseller Import Error: " . $e->getMessage());

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('Import failed: :error', ['error' => $e->getMessage()])
                ], 500);
            }

            return back()->with('error', __('Import failed: :error', ['error' => $e->getMessage()]));
        }
    }

    public function marginsIndex(Request $request): View
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        [$query, $search, $serviceType, $speedTier] = $this->filteredPackages($request, $tenant->id);
        $pageSizes = self::PAGE_SIZES;
        $perPage = $request->integer('per_page', 20);
        $perPage = in_array($perPage, $pageSizes, true) ? $perPage : 20;
        $subscriberCounts = $this->subscriberMetrics($query, $reseller);
        $stats = $this->packageStats($query, $subscriberCounts, $reseller);
        $packages = $query->orderBy('price')->orderBy('id')->paginate($perPage)->withQueryString();
        $commissionRate = $stats['commission_rate'];
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.resellers.margins', compact(
            'authUser',
            'reseller',
            'tenant',
            'packages',
            'subscriberCounts',
            'commissionRate',
            'stats',
            'search',
            'serviceType',
            'speedTier',
            'perPage',
            'pageSizes',
            'currencySymbol'
        ));
    }

    public function marginsShow(int $id): JsonResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();

        $query = $this->availablePackages($tenant->id)->whereKey($id);
        $pkg = (clone $query)->firstOrFail();
        $commissionRate = (float) ($reseller->commission_rate ?? 0);
        $retailPrice = (float) $pkg->price;
        $profitMargin = $reseller->calculateCommissionAmount($retailPrice);
        $wholesaleCost = $reseller->calculateResellerCost($retailPrice);
        $metrics = $this->subscriberMetrics($query, $reseller)->get($id);
        $activeCount = (int) ($metrics?->active_subscribers ?? 0);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $pkg->id,
                'name' => $pkg->name ?: ($pkg->mikrotik_profile ?: $pkg->package_name),
                'package_name' => $pkg->name ?: ($pkg->mikrotik_profile ?: $pkg->package_name),
                'download_speed' => $pkg->download_speed,
                'upload_speed' => $pkg->upload_speed,
                'price' => $retailPrice,
                'wholesale_cost' => $wholesaleCost,
                'profit_margin' => $profitMargin,
                'commission_rate' => $commissionRate,
                'active_subscribers' => $activeCount,
                'monthly_revenue' => (float) ($metrics?->monthly_revenue ?? 0),
                'monthly_profit' => (float) ($metrics?->estimated_margin ?? 0),
            ],
        ]);
    }

    public function marginsExportCsv(Request $request): StreamedResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        [$query] = $this->filteredPackages($request, $tenant->id);
        $packages = (clone $query)->orderBy('price')->orderBy('id')->get();
        $subscriberCounts = $this->subscriberMetrics($query, $reseller);
        $commissionRate = (float) ($reseller->commission_rate ?? 0);
        $currency = $tenant->currency_code ?? config('app.currency', 'BDT');
        $filename = 'margin_rates_' . ($reseller->code ?? 'RES') . '_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($packages, $subscriberCounts, $commissionRate, $reseller, $currency) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                '#', 'MikroTik Profile', 'Retail Price (' . $currency . ')',
                'Partner Wholesale Cost (' . $currency . ')', 'Margin Per User (' . $currency . ')',
                'Commission Rate (%)', 'Active Subscribers', 'Estimated Monthly Margin (' . $currency . ')',
            ]);

            foreach ($packages as $idx => $p) {
                $retail = (float) $p->price;
                $activeSubs = $subscriberCounts->get($p->id)?->active_subscribers ?? 0;
                $totalProfit = (float) ($subscriberCounts->get($p->id)?->estimated_margin ?? 0);

                fputcsv($handle, [
                    $idx + 1,
                    $p->name ?: ($p->mikrotik_profile ?: $p->package_name),
                    $retail,
                    $reseller->calculateResellerCost($retail),
                    $reseller->calculateCommissionAmount($retail),
                    $commissionRate . '%',
                    $activeSubs,
                    $totalProfit,
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function marginsPrintReport(Request $request): View
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        [$query] = $this->filteredPackages($request, $tenant->id);
        $packages = (clone $query)->orderBy('price')->orderBy('id')->get();
        $commissionRate = (float) ($reseller->commission_rate ?? 0);
        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $subscriberCounts = $this->subscriberMetrics($query, $reseller);
        $totalSubscribers = (int) $subscriberCounts->sum('active_subscribers');
        $totalProfit = (float) $subscriberCounts->sum('estimated_margin');

        return view('tenant.resellers.margins_print', compact(
            'authUser',
            'reseller',
            'tenant',
            'packages',
            'subscriberCounts',
            'commissionRate',
            'currencySymbol',
            'totalSubscribers',
            'totalProfit'
        ));
    }
}
