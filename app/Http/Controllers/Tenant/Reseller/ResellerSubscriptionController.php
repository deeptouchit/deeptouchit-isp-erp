<?php

namespace App\Http\Controllers\Tenant\Reseller;

use App\Http\Controllers\Controller;
use App\Models\TenantReseller;
use App\Models\TenantResellerInvoice;
use App\Models\OwnerSmsGateway;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ResellerSubscriptionController extends Controller
{
    /**
     * Display Reseller Panel Licenses & Subscription Status.
     */
    public function index(Request $request): View
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(404, __('Tenant record not found.'));
        }

        $search = $request->input('search');
        $selectedResellerId = $request->input('reseller_id');
        $panelStatusFilter = $request->input('panel_status');
        $billingType = $request->input('billing_type');
        $perPage = (int) $request->input('per_page', 20);

        // 1. Fetch All Resellers for filter dropdown & KPI sums (lightweight columns)
        $allResellers = TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get(['id', 'name', 'code', 'panel_billing_status', 'monthly_panel_charge']);

        // 2. Query Resellers for Licenses Grid
        $resellerQuery = TenantReseller::where('tenant_id', $tenant->id);

        if ($search) {
            $resellerQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('prefix', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        if ($selectedResellerId) {
            $resellerQuery->where('id', $selectedResellerId);
        }

        if ($billingType) {
            $resellerQuery->where('billing_type', $billingType);
        }

        $activeMoreCount = ($request->filled('reseller_id') ? 1 : 0) + ($request->filled('billing_type') ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        $today = Carbon::today();
        $soonThreshold = Carbon::today()->addDays(7);

        if ($panelStatusFilter === 'active') {
            $resellerQuery->where('panel_billing_status', 'ACTIVE')
                ->where(function ($q) use ($today) {
                    $q->whereNull('panel_expiry_date')->orWhere('panel_expiry_date', '>=', $today);
                });
        } elseif ($panelStatusFilter === 'expiring_soon') {
            $resellerQuery->where('panel_billing_status', 'ACTIVE')
                ->whereBetween('panel_expiry_date', [$today, $soonThreshold]);
        } elseif ($panelStatusFilter === 'expired') {
            $resellerQuery->where(function ($q) use ($today) {
                $q->where('panel_billing_status', 'EXPIRED')
                  ->orWhere('panel_expiry_date', '<', $today);
            });
        } elseif ($panelStatusFilter === 'grace_period') {
            $resellerQuery->where('panel_billing_status', 'GRACE_PERIOD');
        }

        $resellers = $resellerQuery->orderBy('panel_expiry_date', 'asc')->paginate($perPage)->withQueryString();

        // 3. Calculate 6-Card Metric KPIs
        $totalMonthlyMRR = (float) $allResellers->sum('monthly_panel_charge');
        $activePanelsCount = $allResellers->where('panel_billing_status', 'ACTIVE')
            ->filter(fn($r) => empty($r->panel_expiry_date) || Carbon::parse($r->panel_expiry_date)->gte($today))
            ->count();
        $expiringSoonCount = $allResellers->filter(function ($r) use ($today, $soonThreshold) {
            return $r->panel_billing_status === 'ACTIVE' &&
                   $r->panel_expiry_date &&
                   Carbon::parse($r->panel_expiry_date)->between($today, $soonThreshold);
        })->count();
        $expiredPanelsCount = $allResellers->filter(function ($r) use ($today) {
            return $r->panel_billing_status === 'EXPIRED' ||
                   ($r->panel_expiry_date && Carbon::parse($r->panel_expiry_date)->lt($today));
        })->count();
        $gracePeriodCount = $allResellers->where('panel_billing_status', 'GRACE_PERIOD')->count();
        $totalResellersCount = $allResellers->count();

        return view('tenant.resellers.subscriptions.subscriptions', compact(
            'tenant',
            'resellers',
            'allResellers',
            'totalMonthlyMRR',
            'activePanelsCount',
            'expiringSoonCount',
            'expiredPanelsCount',
            'gracePeriodCount',
            'totalResellersCount',
            'search',
            'selectedResellerId',
            'panelStatusFilter',
            'billingType',
            'activeMoreCount',
            'isMoreOpen',
            'perPage'
        ));
    }

    /**
     * Manual Renewal / Software Subscription Extension for a Reseller.
     */
    public function renew(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $validated = $request->validate([
            'reseller_id' => 'required|exists:tenant_resellers,id',
            'months' => 'required|integer|min:1|max:36',
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:WALLET_DEDUCT,CASH,BANK,BKASH,NAGAD,DUE',
            'notes' => 'nullable|string|max:255',
        ]);

        $reseller = TenantReseller::where('tenant_id', $tenant->id)
            ->findOrFail($validated['reseller_id']);

        $months = (int) $validated['months'];
        $amount = (float) $validated['amount'];
        $method = $validated['payment_method'];

        // If paying via wallet, check balance
        if ($method === 'WALLET_DEDUCT') {
            $available = (float) $reseller->wallet_balance + (float) $reseller->credit_limit;
            if ($available < $amount) {
                if ($request->wantsJson()) {
                    $currencySymbol = $tenant->currency_symbol ?? '৳';
                    return response()->json([
                        'success' => false,
                        'message' => __('Insufficient wallet balance. Available: :available, Required: :required', [
                            'available' => $currencySymbol . number_format($available, 2),
                            'required' => $currencySymbol . number_format($amount, 2),
                        ]),
                    ], 422);
                }
                return back()->with('error', __('Insufficient wallet balance for :name.', ['name' => $reseller->name]));
            }
        }

        DB::beginTransaction();
        try {
            // Deduct from wallet if applicable
            if ($method === 'WALLET_DEDUCT' && $amount > 0) {
                $reseller->decrement('wallet_balance', $amount);
            }

            // Calculate new expiry date
            $currentExpiry = $reseller->panel_expiry_date ? Carbon::parse($reseller->panel_expiry_date) : Carbon::today();
            $baseDate = $currentExpiry->isPast() ? Carbon::today() : $currentExpiry;
            $newExpiry = $baseDate->copy()->addMonths($months);

            $periodStart = $baseDate->toDateString();
            $periodEnd = $newExpiry->toDateString();

            // Update Reseller Panel Status & Expiry
            $reseller->update([
                'panel_expiry_date' => $newExpiry->toDateString(),
                'panel_billing_status' => 'ACTIVE',
            ]);

            // Create Invoice Record
            $invoiceNo = TenantResellerInvoice::generateInvoiceNo($tenant->id);
            $isPaid = ($method !== 'DUE');

            $invoice = TenantResellerInvoice::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $reseller->id,
                'invoice_no' => $invoiceNo,
                'billing_month' => Carbon::today()->startOfMonth()->toDateString(),
                'type' => 'PANEL_SOFTWARE_FEE',
                'amount' => $amount,
                'paid_amount' => $isPaid ? $amount : 0.00,
                'due_amount' => $isPaid ? 0.00 : $amount,
                'payment_status' => $isPaid ? 'PAID' : 'UNPAID',
                'payment_method' => $method,
                'paid_at' => $isPaid ? now() : null,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'notes' => $validated['notes'] ?: __('Software subscription renewed for :months month(s). Extended to :date.', [
                    'months' => $months,
                    'date' => $periodEnd,
                ]),
            ]);

            DB::commit();

            $msg = __("Software subscription renewed for ':name' until :date (Invoice: :invoice).", [
                'name' => $reseller->name,
                'date' => $newExpiry->format('d M, Y'),
                'invoice' => $invoiceNo,
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'invoice' => $invoice,
                ]);
            }

            return redirect()->route('tenant.resellers.subscriptions')->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            $errorMsg = __('Renewal failed: :error', ['error' => $e->getMessage()]);
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errorMsg], 500);
            }
            return back()->with('error', $errorMsg);
        }
    }

    /**
     * Bulk Generate Monthly Software Invoices for All Active Resellers.
     */
    public function generateMonthlyBills(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $validated = $request->validate([
            'reseller_id' => 'nullable|integer',
            'billing_month' => 'required|date_format:Y-m',
            'auto_deduct_wallet' => 'nullable|boolean',
        ]);

        $monthDate = Carbon::createFromFormat('Y-m', $validated['billing_month'])->startOfMonth();
        $autoDeduct = !empty($validated['auto_deduct_wallet']);

        $resellers = TenantReseller::where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->where('monthly_panel_charge', '>', 0)
            ->when(!empty($validated['reseller_id']), fn ($q) => $q->where('id', $validated['reseller_id']))
            ->get();

        $generatedCount = 0;
        $totalBilled = 0;

        $gateway = OwnerSmsGateway::where('is_active', true)->latest('id')->first();
        if (!$gateway || $gateway->selling_rate_per_part === null) {
            $message = __('Set a selling price on the active SMS gateway before generating invoices.');
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : back()->with('error', $message);
        }

        DB::beginTransaction();
        try {
            foreach ($resellers as $reseller) {
                // Check if already billed for this month
                $alreadyBilled = TenantResellerInvoice::where('tenant_id', $tenant->id)
                    ->where('reseller_id', $reseller->id)
                    ->where('type', 'PANEL_SOFTWARE_FEE')
                    ->whereDate('billing_month', $monthDate->toDateString())
                    ->exists();

                if ($alreadyBilled) {
                    continue;
                }

                $softwareHostingCharge = (float) $reseller->monthly_panel_charge;
                $userCount = \App\Models\TenantCustomer::where('tenant_id', $tenant->id)
                    ->where('reseller_id', $reseller->id)
                    ->count();
                $smsCharge = round($userCount * 4 * (float) $gateway->selling_rate_per_part, 2);
                $serviceCharge = (float) ($reseller->service_charge ?? 0);
                $charge = round($softwareHostingCharge + $smsCharge + $serviceCharge, 2);
                $invoiceNo = TenantResellerInvoice::generateInvoiceNo($tenant->id);

                $canDeduct = false;
                if ($autoDeduct && ((float)$reseller->wallet_balance + (float)$reseller->credit_limit) >= $charge) {
                    $canDeduct = true;
                    $reseller->decrement('wallet_balance', $charge);
                }

                TenantResellerInvoice::create([
                    'tenant_id' => $tenant->id,
                    'reseller_id' => $reseller->id,
                    'invoice_no' => $invoiceNo,
                    'billing_month' => $monthDate->toDateString(),
                    'type' => 'PANEL_SOFTWARE_FEE',
                    'amount' => $charge,
                    'subtotal' => $charge,
                    'software_hosting_charge' => $softwareHostingCharge,
                    'sms_charge' => $smsCharge,
                    'service_charge' => $serviceCharge,
                    'billed_users_count' => $userCount,
                    'paid_amount' => $canDeduct ? $charge : 0.00,
                    'due_amount' => $canDeduct ? 0.00 : $charge,
                    'payment_status' => $canDeduct ? 'PAID' : 'UNPAID',
                    'payment_method' => $canDeduct ? 'WALLET_DEDUCT' : null,
                    'paid_at' => $canDeduct ? now() : null,
                    'period_start' => $monthDate->toDateString(),
                    'period_end' => $monthDate->copy()->endOfMonth()->toDateString(),
                    'notes' => __('Monthly software panel fee for :month', ['month' => $monthDate->format('F Y')]),
                ]);

                $generatedCount++;
                $totalBilled += $charge;
            }

            DB::commit();

            $currencySymbol = $tenant->currency_symbol ?? '৳';
            $msg = __('Generated :count software invoices for :month (Total: :total).', [
                'count' => $generatedCount,
                'month' => $monthDate->format('F Y'),
                'total' => $currencySymbol . number_format($totalBilled, 2),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'count' => $generatedCount,
                ]);
            }

            return redirect()->route('tenant.resellers.subscriptions')->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            $errorMsg = __('Bulk billing failed: :error', ['error' => $e->getMessage()]);
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errorMsg], 500);
            }
            return back()->with('error', $errorMsg);
        }
    }

    /**
     * Update Monthly Software Fee or Grace Period for a Reseller.
     */
    public function updatePanelCharge(Request $request): JsonResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $validated = $request->validate([
            'reseller_id' => 'required|exists:tenant_resellers,id',
            'monthly_panel_charge' => 'required|numeric|min:0',
            'service_charge' => 'nullable|numeric|min:0',
            'panel_expiry_date' => 'nullable|date',
            'panel_billing_status' => 'nullable|in:ACTIVE,EXPIRED,GRACE_PERIOD',
        ]);

        $reseller = TenantReseller::where('tenant_id', $tenant->id)->findOrFail($validated['reseller_id']);
        $reseller->update([
            'monthly_panel_charge' => $validated['monthly_panel_charge'],
            'service_charge' => $validated['service_charge'] ?? ($reseller->service_charge ?? 0),
            'panel_expiry_date' => $validated['panel_expiry_date'] ?? $reseller->panel_expiry_date,
            'panel_billing_status' => $validated['panel_billing_status'] ?? $reseller->panel_billing_status,
        ]);

        \App\Models\TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => \App\Models\User::class,
            'actor_id' => Auth::id(),
            'actor_name' => Auth::user()?->name,
            'event_type' => 'reseller.subscription.updated',
            'description' => "Updated panel subscription settings for reseller {$reseller->name}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => ['reseller_id' => $reseller->id, 'monthly_panel_charge' => $validated['monthly_panel_charge']],
        ]);

        return response()->json([
            'success' => true,
            'message' => __("Panel subscription settings updated for ':name'!", ['name' => $reseller->name]),
        ]);
    }

    /**
     * Toggle Panel Access Status (Active, Grace Period, Expired).
     */
    public function togglePanelStatus(Request $request, int $id): JsonResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $reseller = TenantReseller::where('tenant_id', $tenant->id)->findOrFail($id);
        $newStatus = $request->input('status');

        if (!in_array($newStatus, ['ACTIVE', 'EXPIRED', 'GRACE_PERIOD'])) {
            $newStatus = ($reseller->panel_billing_status === 'ACTIVE') ? 'EXPIRED' : 'ACTIVE';
        }

        $reseller->update(['panel_billing_status' => $newStatus]);

        \App\Models\TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => \App\Models\User::class,
            'actor_id' => Auth::id(),
            'actor_name' => Auth::user()?->name,
            'event_type' => 'reseller.subscription.status_toggled',
            'description' => "Set panel billing status to {$newStatus} for reseller {$reseller->name}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => ['reseller_id' => $reseller->id, 'new_status' => $newStatus],
        ]);

        $message = match ($newStatus) {
            'ACTIVE' => __("Reseller ':name' panel status set to Active.", ['name' => $reseller->name]),
            'GRACE_PERIOD' => __("Reseller ':name' panel status set to Grace Period.", ['name' => $reseller->name]),
            default => __("Reseller ':name' panel status set to Expired.", ['name' => $reseller->name]),
        };

        return response()->json([
            'success' => true,
            'message' => $message,
            'new_status' => $newStatus,
        ]);
    }
}
