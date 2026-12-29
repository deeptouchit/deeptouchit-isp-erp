<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\SaasPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Services\Audit\TenantAuditService;
use App\Services\Billing\RenewalService;
use App\Services\Billing\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OwnerSubscriptionController extends Controller
{
    /**
     * Display a listing of all tenant subscriptions with lifecycle states.
     */
    public function index(Request $request)
    {
        // 1. Subscription Metrics
        $totalSubscriptions = TenantSubscription::count();
        $activeCount = TenantSubscription::where('status', 'active')->count();
        $trialCount = TenantSubscription::where('status', 'trial')->count();
        $gracePeriodCount = TenantSubscription::where('status', 'grace_period')->count();
        $suspendedCount = TenantSubscription::where('status', 'suspended')->count();
        $expiredCount = TenantSubscription::where('status', 'expired')->count();
        $autoRenewCount = TenantSubscription::where('auto_renew', true)->count();

        // 2. Query Builder
        $query = TenantSubscription::with(['tenant', 'plan']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->whereHas('tenant', function ($t) use ($search) {
                $t->where('name', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->tenant_id);
        }

        if ($request->filled('plan_id')) {
            $query->where('plan_id', $request->plan_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('billing_cycle')) {
            $query->where('billing_cycle', $request->billing_cycle);
        }

        if ($request->filled('auto_renew') && in_array($request->auto_renew, ['0', '1'], true)) {
            $query->where('auto_renew', $request->auto_renew === '1');
        }

        $allowedPerPage = [15, 20, 30, 50, 100, 250, 500];
        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 15;
        $subscriptions = $query->latest()->paginate($perPage)->withQueryString();
        $tenants = Tenant::orderBy('name')->get();
        $plans = SaasPlan::where('is_active', true)->orderBy('sort_order')->get();
        $activeMoreCount = (int) $request->filled('auto_renew');

        return view('owner.subscriptions.index', compact(
            'subscriptions',
            'tenants',
            'plans',
            'totalSubscriptions',
            'activeCount',
            'trialCount',
            'gracePeriodCount',
            'suspendedCount',
            'expiredCount',
            'autoRenewCount',
            'activeMoreCount'
        ));
    }

    /**
     * Store a new subscription for a tenant.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tenant_id' => ['required', 'exists:tenants,id'],
            'plan_id' => ['required', 'exists:saas_plans,id'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:60'],
            'auto_renew' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('owner.subscriptions.index')
                ->withErrors($validator)
                ->withInput()
                ->with('subscription_modal', 'create');
        }

        $validated = $validator->validated();
        $tenant = Tenant::findOrFail($validated['tenant_id']);
        $plan = SaasPlan::findOrFail($validated['plan_id']);

        $sub = app(SubscriptionService::class)->createSubscription(
            $tenant,
            $plan,
            $validated['billing_cycle'],
            (int) $validated['duration_months']
        );

        $sub->update(['auto_renew' => $request->boolean('auto_renew')]);

        app(TenantAuditService::class)->log(
            $tenant->id,
            'subscription_created',
            "Provisioned {$validated['billing_cycle']} subscription ({$plan->name}) for '{$tenant->name}' ({$validated['duration_months']} month(s)).",
            ['subscription_id' => $sub->id, 'plan_id' => $plan->id, 'duration_months' => (int) $validated['duration_months']]
        );

        return redirect()->route('owner.subscriptions.index')->with('success', "Subscription provisioned for {$tenant->name}.");
    }

    /**
     * Manually renew a subscription by 1 period.
     */
    public function renew(TenantSubscription $subscription)
    {
        $renewed = app(RenewalService::class)->renewSubscription($subscription);
        $tenantName = $renewed->tenant?->company_name ?: ($renewed->tenant?->name ?: "Tenant #{$renewed->tenant_id}");

        app(TenantAuditService::class)->log(
            $renewed->tenant_id,
            'subscription_renewed',
            "Manually renewed subscription #{$renewed->id} for '{$tenantName}' until {$renewed->current_period_end?->format('d M, Y')}.",
            ['subscription_id' => $renewed->id, 'period_end' => $renewed->current_period_end?->toDateString()]
        );

        return back()->with('success', "Subscription for {$tenantName} renewed until {$renewed->current_period_end?->format('d M, Y')}.");
    }

    /**
     * Update status and auto-renew flag of a subscription.
     */
    public function updateStatus(Request $request, TenantSubscription $subscription)
    {
        $validator = Validator::make($request->all(), [
            'status' => ['required', 'in:trial,active,grace_period,past_due,suspended,expired,cancelled'],
            'auto_renew' => ['nullable', 'boolean'],
            'current_period_end' => ['nullable', 'date'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('owner.subscriptions.index')
                ->withErrors($validator)
                ->withInput()
                ->with('subscription_modal', 'status')
                ->with('subscription_modal_id', $subscription->id);
        }

        $validated = $validator->validated();
        $newStatus = $validated['status'];

        $updateData = [
            'status' => $newStatus,
            'auto_renew' => $request->boolean('auto_renew'),
            'suspended_at' => $newStatus === 'suspended' ? now() : null,
            'cancelled_at' => $newStatus === 'cancelled' ? ($subscription->cancelled_at ?: now()) : null,
        ];

        if ($newStatus === 'active') {
            $updateData['grace_period_ends_at'] = null;
        }

        if (! empty($validated['current_period_end'])) {
            $updateData['current_period_end'] = $validated['current_period_end'];
            $updateData['next_billing_date'] = Carbon::parse($validated['current_period_end'])->addDay()->toDateString();
        }

        $subscription->update($updateData);

        $subscription->tenant?->update([
            'status' => in_array($newStatus, ['active', 'trial', 'grace_period'], true) ? 'active' : 'suspended',
            'subscription_expires_at' => $subscription->current_period_end
                ? $subscription->current_period_end->format('Y-m-d')
                : $subscription->tenant->subscription_expires_at,
        ]);

        app(TenantAuditService::class)->log(
            $subscription->tenant_id,
            'subscription_status_updated',
            "Updated subscription #{$subscription->id} status to " . strtoupper($newStatus) . '.',
            ['subscription_id' => $subscription->id, 'status' => $newStatus, 'auto_renew' => $updateData['auto_renew']]
        );

        return back()->with('success', 'Subscription status updated to ' . strtoupper($newStatus) . '.');
    }
}
