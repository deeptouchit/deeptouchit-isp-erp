<?php

namespace App\Http\Controllers\Tenant\Reseller;

use App\Http\Controllers\Controller;
use App\Models\TenantActivityLog;
use App\Models\TenantCustomer;
use App\Models\TenantReseller;
use App\Models\TenantResellerInvoice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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

        // 1. Fetch All Resellers for filter dropdown & KPI sums (include expiry & service charge for accurate KPIs)
        $allResellers = TenantReseller::where('tenant_id', $tenant->id)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'code',
                'status',
                'billing_type',
                'panel_billing_status',
                'panel_expiry_date',
                'monthly_panel_charge',
                'service_charge',
                'sms_per_customer',
                'sms_charge',
                'wallet_balance',
                'credit_limit',
            ]);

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

        $resellerIds = $resellers->getCollection()->pluck('id')->all();
        $customerCounts = empty($resellerIds)
            ? collect()
            : TenantCustomer::where('tenant_id', $tenant->id)
                ->whereIn('reseller_id', $resellerIds)
                ->selectRaw('reseller_id, COUNT(*) as cnt')
                ->groupBy('reseller_id')
                ->pluck('cnt', 'reseller_id');

        $panelDues = empty($resellerIds)
            ? collect()
            : TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->where('type', 'PANEL_SOFTWARE_FEE')
                ->whereIn('reseller_id', $resellerIds)
                ->selectRaw('reseller_id, SUM(due_amount) as due_total')
                ->groupBy('reseller_id')
                ->pluck('due_total', 'reseller_id');

        $resellers->getCollection()->transform(function ($r) use ($customerCounts, $panelDues) {
            $custCnt = (int) ($customerCounts->get($r->id) ?? 0);
            $smsEst = round($custCnt * (int) ($r->sms_per_customer ?? 0) * (float) ($r->sms_charge ?? 0), 2);
            $r->customers_count_live = $custCnt;
            $r->sms_charge_est = $smsEst;
            $r->monthly_total_est = round((float) $r->monthly_panel_charge + (float) ($r->service_charge ?? 0) + $smsEst, 2);
            $r->panel_due_amount = (float) ($panelDues->get($r->id) ?? 0);

            return $r;
        });

        // 3. Calculate 6-Card Metric KPIs
        $totalMonthlyMRR = (float) $allResellers->sum(fn ($r) => (float) $r->monthly_panel_charge + (float) ($r->service_charge ?? 0));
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

        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $currencyPosition = $tenant->currency_position ?? 'left';

        return view('tenant.resellers.subscriptions.subscriptions', compact(
            'tenant',
            'currencySymbol',
            'currencyPosition',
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
            'reseller_id' => ['required', Rule::exists('tenant_resellers', 'id')->where('tenant_id', $tenant->id)],
            'months' => 'required|integer|min:1|max:36',
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:WALLET_DEDUCT,CASH,BANK,BKASH,NAGAD,DUE',
            'notes' => 'nullable|string|max:255',
        ]);

        $months = (int) $validated['months'];
        $amount = round((float) $validated['amount'], 2);
        $method = $validated['payment_method'];

        DB::beginTransaction();
        try {
            $reseller = TenantReseller::where('tenant_id', $tenant->id)
                ->lockForUpdate()
                ->findOrFail($validated['reseller_id']);

            $walletBefore = round((float) $reseller->wallet_balance, 2);
            if ($method === 'WALLET_DEDUCT' && $amount > 0) {
                $available = (float) $reseller->wallet_balance + (float) $reseller->credit_limit;
                if ($available < $amount) {
                    DB::rollBack();
                    $currencySymbol = $tenant->currency_symbol ?? '৳';
                    $insufficientMsg = __('Insufficient wallet balance. Available: :available, Required: :required', [
                        'available' => $currencySymbol . number_format($available, 2),
                        'required' => $currencySymbol . number_format($amount, 2),
                    ]);
                    if ($request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $insufficientMsg], 422);
                    }
                    return back()->with('error', $insufficientMsg);
                }
                $walletAfter = round($walletBefore - $amount, 2);
                $reseller->update(['wallet_balance' => $walletAfter]);
            }

            // Calculate new expiry date without month-end overflow (e.g. Jan 31 + 1m => Feb 28)
            $currentExpiry = $reseller->panel_expiry_date ? Carbon::parse($reseller->panel_expiry_date)->startOfDay() : Carbon::today();
            $baseDate = $currentExpiry->isPast() ? Carbon::today() : $currentExpiry;
            $newExpiry = $baseDate->copy()->addMonthsNoOverflow($months);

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
            $hostingPart = round((float) $reseller->monthly_panel_charge * $months, 2);
            $servicePart = round((float) ($reseller->service_charge ?? 0) * $months, 2);

            $invoice = TenantResellerInvoice::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $reseller->id,
                'invoice_no' => $invoiceNo,
                'billing_month' => Carbon::today()->startOfMonth()->toDateString(),
                'type' => 'PANEL_SOFTWARE_FEE',
                'amount' => $amount,
                'subtotal' => $amount,
                'software_hosting_charge' => $hostingPart,
                'service_charge' => $servicePart,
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

            if ($method === 'WALLET_DEDUCT' && $amount > 0) {
                \App\Models\TenantResellerWalletTransaction::create([
                    'tenant_id' => $tenant->id,
                    'reseller_id' => $reseller->id,
                    'trx_id' => \App\Models\TenantResellerWalletTransaction::generateTrxId($tenant->id),
                    'type' => 'DEBIT',
                    'amount' => $amount,
                    'balance_before' => $walletBefore,
                    'balance_after' => round($walletBefore - $amount, 2),
                    'payment_method' => 'PREPAID_WALLET',
                    'reference_no' => $invoiceNo,
                    'reference_id' => $invoice->id,
                    'reference_type' => TenantResellerInvoice::class,
                    'description' => "Admin panel renewal wallet deduction for Invoice #{$invoiceNo} ({$months} month(s))",
                    'created_by' => Auth::id(),
                ]);
            }

            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => User::class,
                'actor_id' => Auth::id(),
                'actor_name' => Auth::user()?->name,
                'event_type' => 'reseller.subscription.renewed',
                'description' => "Renewed panel license for {$reseller->name} ({$months}m, {$invoiceNo}, amount {$amount}, {$method})",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['reseller_id' => $reseller->id, 'invoice_id' => $invoice->id, 'months' => $months, 'amount' => $amount],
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

        DB::beginTransaction();
        try {
            $resellers = TenantReseller::where('tenant_id', $tenant->id)
                ->where('status', 'active')
                ->where('monthly_panel_charge', '>', 0)
                ->when(!empty($validated['reseller_id']), fn ($q) => $q->where('id', $validated['reseller_id']))
                ->lockForUpdate()
                ->get();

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
                $billedSmsCount = $userCount * (int) $reseller->sms_per_customer;
                $smsUnitPrice = (float) $reseller->sms_charge;
                $smsCharge = round($billedSmsCount * $smsUnitPrice, 2);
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
                    'billed_sms_count' => $billedSmsCount,
                    'sms_unit_price' => $smsUnitPrice,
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

            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => User::class,
                'actor_id' => Auth::id(),
                'actor_name' => Auth::user()?->name,
                'event_type' => 'reseller.subscription.bills_generated',
                'description' => "Generated {$generatedCount} monthly panel invoices for {$monthDate->format('Y-m')} (total {$totalBilled})",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['month' => $monthDate->format('Y-m'), 'count' => $generatedCount, 'total' => $totalBilled, 'auto_deduct_wallet' => $autoDeduct],
            ]);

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
            'reseller_id' => ['required', Rule::exists('tenant_resellers', 'id')->where('tenant_id', $tenant->id)],
            'monthly_panel_charge' => 'required|numeric|min:0',
            'service_charge' => 'nullable|numeric|min:0',
            'sms_per_customer' => 'nullable|integer|min:0|max:100',
            'sms_charge' => 'nullable|numeric|min:0',
            'panel_expiry_date' => 'nullable|date',
            'panel_billing_status' => 'nullable|in:ACTIVE,EXPIRED,GRACE_PERIOD',
        ]);

        $reseller = TenantReseller::where('tenant_id', $tenant->id)->findOrFail($validated['reseller_id']);
        $reseller->update([
            'monthly_panel_charge' => $validated['monthly_panel_charge'],
            'service_charge' => $validated['service_charge'] ?? ($reseller->service_charge ?? 0),
            'sms_per_customer' => $validated['sms_per_customer'] ?? ($reseller->sms_per_customer ?? 0),
            'sms_charge' => $validated['sms_charge'] ?? ($reseller->sms_charge ?? 0),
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
     * Full subscription details and invoice history for a reseller.
     */
    public function details(int $id): JsonResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $reseller = TenantReseller::where('tenant_id', $tenant->id)->findOrFail($id);
        $customerCount = TenantCustomer::where('tenant_id', $tenant->id)
            ->where('reseller_id', $reseller->id)
            ->count();

        $invoices = TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->where('reseller_id', $reseller->id)
            ->where('type', 'PANEL_SOFTWARE_FEE')
            ->orderByDesc('billing_month')
            ->orderByDesc('id')
            ->take(25)
            ->get()
            ->map(fn ($inv) => [
                'id' => $inv->id,
                'invoice_no' => $inv->invoice_no,
                'billing_month' => $inv->billing_month ? Carbon::parse($inv->billing_month)->format('M Y') : '--',
                'amount' => (float) $inv->amount,
                'paid_amount' => (float) $inv->paid_amount,
                'due_amount' => (float) $inv->due_amount,
                'payment_status' => strtoupper((string) $inv->payment_status),
                'payment_method' => $inv->payment_method ?: '--',
                'period_end' => $inv->period_end ? Carbon::parse($inv->period_end)->format('d M, Y') : '--',
            ]);

        $totalDue = (float) TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->where('reseller_id', $reseller->id)
            ->where('type', 'PANEL_SOFTWARE_FEE')
            ->sum('due_amount');

        return response()->json([
            'success' => true,
            'customer_count' => $customerCount,
            'total_due' => $totalDue,
            'invoices' => $invoices,
        ]);
    }

    /**
     * Safely delete an UNPAID panel software fee invoice.
     */
    public function destroyInvoice(Request $request, int $id): JsonResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->where('type', 'PANEL_SOFTWARE_FEE')
            ->findOrFail($id);

        if ((float) $invoice->paid_amount > 0 || strtoupper((string) $invoice->payment_status) === 'PAID') {
            return response()->json([
                'success' => false,
                'message' => __('Cannot delete a paid or partially paid invoice.'),
            ], 422);
        }

        $invNo = $invoice->invoice_no;
        $invAmt = $invoice->amount;
        $resellerId = $invoice->reseller_id;
        $invoice->delete();

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => User::class,
            'actor_id' => Auth::id(),
            'actor_name' => Auth::user()?->name,
            'event_type' => 'reseller.subscription.invoice_deleted',
            'description' => "Deleted unpaid panel invoice {$invNo} (amount {$invAmt})",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => ['reseller_id' => $resellerId, 'invoice_no' => $invNo, 'amount' => $invAmt],
        ]);

        return response()->json([
            'success' => true,
            'message' => __('Unpaid invoice :invoice deleted.', ['invoice' => $invNo]),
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
