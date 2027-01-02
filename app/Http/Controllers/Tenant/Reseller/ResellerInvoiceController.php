<?php

namespace App\Http\Controllers\Tenant\Reseller;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantReseller;
use App\Models\TenantResellerInvoice;
use App\Models\TenantResellerWalletTransaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResellerInvoiceController extends Controller
{
    private function isResellerPortal(): bool
    {
        return Auth::user()?->reseller_id !== null || request()->routeIs('reseller.*');
    }

    private function getResellerData(): array
    {
        $user = Auth::user();
        $reseller = $user?->reseller;
        $tenant = $user?->tenant;
        abort_unless($reseller && $tenant && (int) $reseller->tenant_id === (int) $tenant->id, 403);

        return [$user, $reseller, $tenant];
    }

    /**
     * Activate reseller panel and compute expiry date only when all PANEL_SOFTWARE_FEE dues are cleared.
     */
    private function activateResellerPanelIfSettled(int $tenantId, TenantReseller $reseller, TenantResellerInvoice $invoice): bool
    {
        $hasOtherUnpaid = TenantResellerInvoice::where('tenant_id', $tenantId)
            ->where('reseller_id', $reseller->id)
            ->where('type', 'PANEL_SOFTWARE_FEE')
            ->where('id', '!=', $invoice->id)
            ->whereIn('payment_status', ['UNPAID', 'PARTIAL', 'PARTIALLY_PAID', 'DUE', 'OVERDUE', 'PENDING'])
            ->where('due_amount', '>', 0)
            ->exists();

        if ($hasOtherUnpaid) {
            return false;
        }

        $currentExpiry = $reseller->panel_expiry_date
            ? Carbon::parse($reseller->panel_expiry_date)->startOfDay()
            : null;
        $invoicePeriodEnd = $invoice->period_end
            ? Carbon::parse($invoice->period_end)->startOfDay()
            : null;

        if ($invoicePeriodEnd && $invoicePeriodEnd->endOfDay()->isFuture()) {
            $newExpiry = ($currentExpiry && $currentExpiry->gt($invoicePeriodEnd))
                ? $currentExpiry
                : $invoicePeriodEnd;
        } else {
            $baseDate = ($currentExpiry && $currentExpiry->isFuture())
                ? $currentExpiry->copy()
                : Carbon::today();
            $newExpiry = $baseDate->addMonthNoOverflow();
        }

        $reseller->update([
            'panel_billing_status' => 'ACTIVE',
            'panel_expiry_date' => $newExpiry->toDateString(),
            'status' => 'active',
        ]);

        return true;
    }

    /**
     * Dedicated Renewal / Expired Gate Page for Resellers.
     */
    public function renewPage(Request $request)
    {
        if (!$this->isResellerPortal()) {
            return redirect()->route('tenant.dashboard');
        }

        [$authUser, $reseller, $tenant] = $this->getResellerData();

        $panelStatus = strtoupper((string) $reseller->panel_billing_status);
        $isPastGrace = $reseller->panel_expiry_date
            && $reseller->panel_expiry_date->copy()->addDay()->endOfDay()->isPast();
        $isPanelExpired = $panelStatus === 'EXPIRED'
            || ($isPastGrace && $panelStatus !== 'GRACE_PERIOD');

        $unpaidInvoices = TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->where('reseller_id', $reseller->id)
            ->whereIn('payment_status', ['UNPAID', 'PARTIAL', 'PARTIALLY_PAID', 'DUE', 'OVERDUE', 'PENDING'])
            ->where('due_amount', '>', 0)
            ->orderByDesc('id')
            ->get();

        if (!$isPanelExpired && $unpaidInvoices->isEmpty()) {
            return redirect()->route('tenant.dashboard');
        }

        $totalDue = round((float) $unpaidInvoices->sum('due_amount'), 2);
        $walletBalance = max(0, round((float) $reseller->wallet_balance, 2));
        $walletUsable = round(min($walletBalance, $totalDue), 2);
        $onlineShortfall = round(max(0, $totalDue - $walletUsable), 2);
        $remainingWallet = round(max(0, $walletBalance - $walletUsable), 2);
        $hasFullWallet = $totalDue > 0 && $walletBalance >= $totalDue;

        $activeGateways = collect();
        if (class_exists(\App\Models\PaymentGateway::class)) {
            $activeGateways = \App\Models\PaymentGateway::orderBy('sort_order', 'asc')
                ->get()
                ->filter(function ($gw) use ($tenant): bool {
                    $slug = strtolower(trim((string) $gw->slug));
                    $enabled = \App\Models\Setting::get("{$slug}_enabled", null, $tenant->id);
                    if ($enabled === null && $slug === 'card') {
                        $enabled = \App\Models\Setting::get('sslcommerz_enabled', null, $tenant->id);
                    }
                    if ($enabled === null) {
                        return (bool) $gw->is_active;
                    }

                    return filter_var($enabled, FILTER_VALIDATE_BOOLEAN);
                })
                ->values();
        }

        return view('tenant.resellers.subscriptions.renew', compact(
            'reseller',
            'tenant',
            'unpaidInvoices',
            'totalDue',
            'walletBalance',
            'walletUsable',
            'onlineShortfall',
            'remainingWallet',
            'hasFullWallet',
            'activeGateways'
        ));
    }

    /**
     * Initiate Online Payment Gateway Checkout for Expired Reseller Renewal.
     */
    public function initiateOnlineRenewal(Request $request): JsonResponse
    {
        if (!$this->isResellerPortal()) {
            return response()->json(['success' => false, 'message' => __('Unauthorized.')], 403);
        }

        [$authUser, $reseller, $tenant] = $this->getResellerData();

        $validated = $request->validate([
            'gateway' => 'required|string|max:50',
            'invoice_id' => 'nullable|integer',
        ]);

        $invoiceQuery = TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->where('reseller_id', $reseller->id)
            ->whereIn('payment_status', ['UNPAID', 'PARTIAL', 'PARTIALLY_PAID', 'DUE', 'OVERDUE', 'PENDING'])
            ->where('due_amount', '>', 0);

        if (!empty($validated['invoice_id'])) {
            $invoiceQuery->where('id', (int) $validated['invoice_id']);
        }

        $invoice = $invoiceQuery->orderByDesc('id')->first();
        if (!$invoice) {
            return response()->json(['success' => false, 'message' => __('No due invoice found to pay.')], 422);
        }

        $gatewaySlug = strtolower(trim($validated['gateway']));
        $enabledSetting = \App\Models\Setting::get("{$gatewaySlug}_enabled", null, $tenant->id);
        if ($enabledSetting === null && $gatewaySlug === 'card') {
            $enabledSetting = \App\Models\Setting::get('sslcommerz_enabled', null, $tenant->id);
        }
        $gwRecord = class_exists(\App\Models\PaymentGateway::class)
            ? \App\Models\PaymentGateway::where('slug', $gatewaySlug)->first()
            : null;
        $isGatewayEnabled = $enabledSetting !== null
            ? filter_var($enabledSetting, FILTER_VALIDATE_BOOLEAN)
            : (bool) ($gwRecord?->is_active ?? false);

        if (!$isGatewayEnabled) {
            return response()->json([
                'success' => false,
                'message' => __(':gateway payment gateway is currently disabled.', ['gateway' => strtoupper($gatewaySlug)]),
            ], 422);
        }

        $dueAmount = round((float) $invoice->due_amount, 2);
        $walletBalance = max(0, round((float) $reseller->wallet_balance, 2));
        $walletToUse = round(min($walletBalance, $dueAmount), 2);
        $onlinePayable = round(max(0, $dueAmount - $walletToUse), 2);

        if ($onlinePayable <= 0) {
            return response()->json([
                'success' => false,
                'message' => __('Your wallet balance covers the full invoice amount. Please use Pay & Renew from Wallet.'),
            ], 422);
        }

        if ($gatewaySlug === 'bkash') {
            $callbackUrl = route('tenant.resellers.renew.bkash.callback');
            $result = \App\Services\Payment\BkashPaymentService::forTenant($tenant->id)
                ->createResellerCheckoutSession(
                    $onlinePayable,
                    (string) $invoice->invoice_no,
                    $callbackUrl,
                    $tenant->id
                );

            if ($result['success'] ?? false) {
                $paymentId = $result['payment_id'];
                \App\Models\PaymentTransaction::create([
                    'tenant_id' => $tenant->id,
                    'payment_method' => 'reseller_invoice',
                    'gateway' => 'bkash',
                    'transaction_reference' => 'reseller-renew-bkash:' . $paymentId,
                    'amount' => $onlinePayable,
                    'currency' => 'BDT',
                    'status' => 'pending',
                    'initiated_at' => now(),
                    'gateway_response' => [
                        'reseller_id' => $reseller->id,
                        'invoice_id' => $invoice->id,
                        'payment_id' => $paymentId,
                        'invoice_due' => $dueAmount,
                        'wallet_to_use' => $walletToUse,
                        'online_payable' => $onlinePayable,
                        'merchant_invoice' => $result['merchant_invoice'] ?? $invoice->invoice_no,
                        'created_by' => $authUser->id,
                    ],
                ]);

                return response()->json([
                    'success' => true,
                    'redirect_url' => $result['redirect_url'],
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? __('Failed to initialize bKash gateway session. Please verify API credentials in Admin Settings.'),
            ], 422);
        }

        return response()->json([
            'success' => false,
            'message' => __(':gateway online checkout is not configured yet. Please select bKash or use Wallet payment.', ['gateway' => strtoupper($gatewaySlug)]),
        ], 422);
    }

    /**
     * Handle bKash Callback for Expired Reseller Renewal.
     */
    public function handleBkashRenewalCallback(Request $request): RedirectResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        $paymentId = trim($request->string('paymentID')->toString());

        if ($paymentId === '' || strlen($paymentId) > 200) {
            return redirect()->route('tenant.resellers.renew')->with('error', __('Invalid bKash payment reference.'));
        }

        $session = \App\Models\PaymentTransaction::where('tenant_id', $tenant->id)
            ->where('transaction_reference', 'reseller-renew-bkash:' . $paymentId)
            ->where('payment_method', 'reseller_invoice')
            ->where('gateway', 'bkash')
            ->first();

        if (!$session || (int) ($session->gateway_response['reseller_id'] ?? 0) !== (int) $reseller->id) {
            return redirect()->route('tenant.resellers.renew')->with('error', __('Payment session not found.'));
        }

        if ($session->status !== 'successful' && in_array($request->input('status'), ['cancel', 'failure'], true)) {
            return redirect()->route('tenant.resellers.renew')->with('error', __('The checkout was cancelled or failed. Please try again.'));
        }

        $exec = \App\Services\Payment\BkashPaymentService::forTenant($tenant->id)->executeTokenizedPayment($paymentId);
        if (!($exec['success'] ?? false)) {
            return redirect()->route('tenant.resellers.renew')->with('error', $exec['message'] ?? __('bKash payment verification failed.'));
        }

        $executedAmount = round((float) ($exec['amount'] ?? 0), 2);
        $expectedAmount = round((float) $session->amount, 2);
        if ($executedAmount > 0 && abs($executedAmount - $expectedAmount) > 0.01) {
            return redirect()->route('tenant.resellers.renew')->with('error', __('bKash payment amount mismatch. Please contact the ISP administrator.'));
        }

        $reactivated = false;
        DB::transaction(function () use ($tenant, $reseller, $session, $exec, $authUser, &$reactivated) {
            $lockedSession = \App\Models\PaymentTransaction::whereKey($session->id)->lockForUpdate()->first();
            if (!$lockedSession || $lockedSession->status === 'successful') {
                return;
            }

            $lockedReseller = TenantReseller::where('tenant_id', $tenant->id)
                ->lockForUpdate()
                ->findOrFail($reseller->id);

            $lockedSession->update([
                'status' => 'successful',
                'completed_at' => now(),
                'gateway_response' => array_merge($lockedSession->gateway_response ?? [], ['execute' => $exec]),
            ]);

            $invoiceId = (int) ($lockedSession->gateway_response['invoice_id'] ?? 0);
            $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->where('reseller_id', $lockedReseller->id)
                ->lockForUpdate()
                ->find($invoiceId);

            $onlinePaid = round((float) $lockedSession->amount, 2);
            $walletToUse = max(0, round((float) ($lockedSession->gateway_response['wallet_to_use'] ?? 0), 2));
            $walletDeducted = 0.00;
            $invoiceSettled = false;

            if ($invoice && (float) $invoice->due_amount > 0) {
                $invoiceDue = round((float) $invoice->due_amount, 2);

                if ($walletToUse > 0) {
                    $availableBalance = max(0, round((float) $lockedReseller->wallet_balance, 2));
                    $maxWalletNeeded = max(0, round($invoiceDue - $onlinePaid, 2));
                    $walletDeducted = round(min($walletToUse, $availableBalance, $maxWalletNeeded), 2);

                    if ($walletDeducted > 0) {
                        $balanceBefore = round((float) $lockedReseller->wallet_balance, 2);
                        $balanceAfter = round($balanceBefore - $walletDeducted, 2);
                        $lockedReseller->update(['wallet_balance' => $balanceAfter]);

                        TenantResellerWalletTransaction::create([
                            'tenant_id' => $tenant->id,
                            'reseller_id' => $lockedReseller->id,
                            'trx_id' => TenantResellerWalletTransaction::generateTrxId($tenant->id),
                            'type' => 'DEBIT',
                            'amount' => $walletDeducted,
                            'balance_before' => $balanceBefore,
                            'balance_after' => $balanceAfter,
                            'payment_method' => 'PREPAID_WALLET',
                            'reference_no' => $invoice->invoice_no,
                            'reference_id' => $invoice->id,
                            'reference_type' => TenantResellerInvoice::class,
                            'description' => "Split renewal wallet deduction for Invoice #{$invoice->invoice_no} (Online paid: {$onlinePaid})",
                            'created_by' => $authUser->id,
                        ]);
                    }
                }

                $totalApplied = round($onlinePaid + $walletDeducted, 2);
                $newDue = round(max(0, $invoiceDue - $totalApplied), 2);
                $invoiceSettled = $newDue <= 0.0;

                $invoice->update([
                    'paid_amount' => round((float) $invoice->paid_amount + min($totalApplied, $invoiceDue), 2),
                    'due_amount' => $newDue,
                    'payment_status' => $invoiceSettled ? 'PAID' : 'PARTIAL',
                    'payment_method' => $walletDeducted > 0 ? 'WALLET+BKASH' : 'BKASH',
                    'paid_at' => $invoiceSettled ? now() : $invoice->paid_at,
                ]);
            }

            if ($invoiceSettled) {
                $reactivated = $this->activateResellerPanelIfSettled($tenant->id, $lockedReseller, $invoice);

                \App\Models\TenantActivityLog::create([
                    'tenant_id' => $tenant->id,
                    'actor_type' => 'reseller',
                    'actor_id' => $authUser->id,
                    'actor_name' => $authUser->name,
                    'event_type' => 'reseller.subscription.renewed_split_online',
                    'description' => "Reseller {$lockedReseller->name} manually renewed panel invoice {$invoice->invoice_no} (Wallet: {$walletDeducted}, bKash: {$onlinePaid})",
                    'metadata' => [
                        'reseller_id' => $lockedReseller->id,
                        'invoice_id' => $invoice->id,
                        'wallet_deducted' => $walletDeducted,
                        'online_paid' => $onlinePaid,
                        'reactivated' => $reactivated,
                        'new_expiry' => $lockedReseller->panel_expiry_date?->toDateString(),
                    ],
                ]);
            }
        });

        if (!$reactivated) {
            return redirect()->route('tenant.resellers.renew')->with('error', __('Payment was received, but another unpaid panel invoice is still pending. Please settle all due invoices to reactivate your panel.'));
        }

        return redirect()->route('tenant.dashboard')->with('success', __('Payment successful! Your reseller panel has been reactivated.'));
    }

    /**
     * Display Subscription Invoices & Receipts.
     */
    public function index(Request $request): View
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalIndex($request);
        }

        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(404, __('Tenant record not found.'));
        }

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        $search = $request->input('search');
        $selectedResellerId = $request->input('reseller_id');
        $paymentStatus = $request->input('payment_status');
        $billingMonth = $request->input('billing_month');
        $invoiceType = $request->input('type');
        $perPage = (int) $request->input('per_page', 20);

        // 1. Resellers for filter dropdown
        $allResellers = TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get();

        // 2. Query Invoices
        $query = TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->with(['reseller']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhereHas('reseller', function ($rq) use ($search) {
                      $rq->where('name', 'like', "%{$search}%")
                         ->orWhere('code', 'like', "%{$search}%")
                         ->orWhere('prefix', 'like', "%{$search}%")
                         ->orWhere('mobile', 'like', "%{$search}%");
                  });
            });
        }

        if ($selectedResellerId) {
            $query->where('reseller_id', $selectedResellerId);
        }

        if ($paymentStatus) {
            $query->where('payment_status', $paymentStatus);
        }

        if ($billingMonth) {
            $monthDate = Carbon::createFromFormat('Y-m', $billingMonth)->startOfMonth();
            $query->whereDate('billing_month', $monthDate->toDateString());
        }

        if ($invoiceType) {
            $query->where('type', $invoiceType);
        }

        // Tier-2 Secondary Filters Count
        $activeMoreCount = 0;
        if (!empty($billingMonth)) $activeMoreCount++;
        if (!empty($invoiceType)) $activeMoreCount++;
        $isMoreOpen = $activeMoreCount > 0;

        $invoices = $query->latest('id')->paginate($perPage)->withQueryString();

        // 3. Calculate 6-Card Metric KPIs
        $baseInvoices = TenantResellerInvoice::where('tenant_id', $tenant->id);
        
        $totalInvoiced = (float) $baseInvoices->sum('amount');
        $totalPaid = (float) $baseInvoices->sum('paid_amount');
        $totalDue = (float) $baseInvoices->sum('due_amount');
        $paidCount = TenantResellerInvoice::where('tenant_id', $tenant->id)->where('payment_status', 'PAID')->count();
        $dueCount = TenantResellerInvoice::where('tenant_id', $tenant->id)->whereIn('payment_status', ['UNPAID', 'PARTIAL'])->count();

        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();
        $thisMonthBilled = (float) TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->whereBetween('billing_month', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        return view('tenant.resellers.invoices.invoices', compact(
            'tenant',
            'currencySymbol',
            'invoices',
            'allResellers',
            'totalInvoiced',
            'totalPaid',
            'totalDue',
            'paidCount',
            'dueCount',
            'thisMonthBilled',
            'search',
            'selectedResellerId',
            'paymentStatus',
            'billingMonth',
            'invoiceType',
            'activeMoreCount',
            'isMoreOpen',
            'perPage'
        ));
    }

    /**
     * Record payment collection for an invoice.
     */
    public function recordPayment(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:WALLET_DEDUCT,CASH,BANK,BKASH,NAGAD,ONLINE',
            'notes' => 'nullable|string|max:255',
        ]);

        $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->with('reseller')
            ->findOrFail($id);

        $payAmount = (float) $validated['amount'];
        $method = $validated['payment_method'];

        if ($invoice->payment_status === 'PAID') {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => __('Invoice is already fully paid.')], 422);
            }
            return back()->with('error', __('Invoice is already fully paid.'));
        }

        if ($payAmount > (float) $invoice->due_amount) {
            $payAmount = (float) $invoice->due_amount;
        }

        $reseller = $invoice->reseller;

        // Wallet deduction check
        if ($method === 'WALLET_DEDUCT' && $reseller) {
            $available = (float) $reseller->wallet_balance + (float) $reseller->credit_limit;
            if ($available < $payAmount) {
                $currency = $tenant->currency_symbol ?? '৳';
                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => __('Insufficient wallet balance. Available: :available, Required: :required', [
                            'available' => $currency . number_format($available, 2),
                            'required' => $currency . number_format($payAmount, 2),
                        ]),
                    ], 422);
                }
                return back()->with('error', __('Insufficient wallet balance for :name.', ['name' => $reseller->name]));
            }
        }

        DB::beginTransaction();
        try {
            if ($method === 'WALLET_DEDUCT' && $reseller) {
                $reseller->decrement('wallet_balance', $payAmount);
            }

            $newPaid = (float) $invoice->paid_amount + $payAmount;
            $newDue = max(0, (float) $invoice->amount - $newPaid);
            $newStatus = ($newDue <= 0.001) ? 'PAID' : 'PARTIAL';

            $invoice->update([
                'paid_amount' => $newPaid,
                'due_amount' => $newDue,
                'payment_status' => $newStatus,
                'payment_method' => $method,
                'paid_at' => now(),
                'notes' => $validated['notes'] ? ($invoice->notes . " | " . $validated['notes']) : $invoice->notes,
            ]);

            DB::commit();

            $currency = $tenant->currency_symbol ?? '৳';
            $msg = __('Payment of :currency:amount received for Invoice #:invoice.', [
                'currency' => $currency,
                'amount' => number_format($payAmount, 2),
                'invoice' => $invoice->invoice_no,
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'invoice' => $invoice->fresh(),
                ]);
            }

            return redirect()->route('tenant.resellers.invoices')->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            $errorMsg = __('Payment failed: :error', ['error' => $e->getMessage()]);
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errorMsg], 500);
            }
            return back()->with('error', $errorMsg);
        }
    }

    /**
     * Delete an invoice.
     */
    /**
     * Update Wholesale / Reseller Invoice (Admin CRUD).
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        if ($this->isResellerPortal()) {
            abort(403, __('Unauthorized.'));
        }

        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)->findOrFail($id);

        $validated = $request->validate([
            'software_hosting_charge' => 'nullable|numeric|min:0',
            'sms_charge' => 'nullable|numeric|min:0',
            'service_charge' => 'nullable|numeric|min:0',
            'subtotal' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'vat_tax' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $discount = round((float) ($validated['discount'] ?? $invoice->discount ?? 0), 2);
        $vatTax = round((float) ($validated['vat_tax'] ?? $invoice->vat_tax ?? 0), 2);

        if ($invoice->type === 'PANEL_SOFTWARE_FEE') {
            $sw = round((float) ($validated['software_hosting_charge'] ?? $invoice->software_hosting_charge ?? 0), 2);
            $sms = round((float) ($validated['sms_charge'] ?? $invoice->sms_charge ?? 0), 2);
            $svc = round((float) ($validated['service_charge'] ?? $invoice->service_charge ?? 0), 2);
            $subtotal = round($sw + $sms + $svc, 2);
        } else {
            $sw = (float) ($invoice->software_hosting_charge ?? 0);
            $sms = (float) ($invoice->sms_charge ?? 0);
            $svc = (float) ($invoice->service_charge ?? 0);
            $subtotal = round((float) ($validated['subtotal'] ?? $invoice->subtotal ?? $invoice->amount ?? 0), 2);
        }

        $total = max(0, round($subtotal - $discount + $vatTax, 2));
        $paid = round((float) $invoice->paid_amount, 2);
        $due = max(0, round($total - $paid, 2));
        $status = $due <= 0 ? 'PAID' : ($paid > 0 ? 'PARTIAL' : 'UNPAID');

        $invoice->update([
            'software_hosting_charge' => $sw,
            'sms_charge' => $sms,
            'service_charge' => $svc,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'vat_tax' => $vatTax,
            'amount' => $total,
            'due_amount' => $due,
            'due_date' => $validated['due_date'] ?? $invoice->due_date,
            'payment_status' => $status,
            'notes' => $validated['notes'] ?? $invoice->notes,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('Invoice updated successfully.'),
                'invoice' => $invoice->fresh(),
            ]);
        }

        return redirect()->route('tenant.resellers.invoices')->with('success', __('Invoice updated successfully.'));
    }

    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)->findOrFail($id);
        $invNo = $invoice->invoice_no;
        $invoice->delete();

        $msg = __("Invoice ':invoice' deleted successfully.", ['invoice' => $invNo]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        }

        return redirect()->route('tenant.resellers.invoices')->with('success', $msg);
    }

    private function filteredPortalInvoices(Request $request, int $tenantId, int $resellerId): array
    {
        $search = trim($request->input('search', ''));
        $status = $request->input('status', 'all');
        $month = $request->input('month', 'all');
        $type = $request->input('type', 'all');

        $query = TenantResellerInvoice::query()
            ->where('tenant_id', $tenantId)
            ->where('reseller_id', $resellerId);

        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('invoice_no', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }
        if ($status !== 'all' && !empty($status)) {
            $query->where('payment_status', strtoupper($status));
        }
        if ($month !== 'all' && !empty($month) && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $query->whereRaw("DATE_FORMAT(billing_month, '%Y-%m') = ?", [$month]);
        }
        if ($type !== 'all' && !empty($type)) {
            $query->where('type', strtoupper($type));
        }

        return [$query, $search, $status, $month, $type];
    }

    private function resellerPortalIndex(Request $request): View
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        $resellerId = $reseller->id;
        $tenantId = $tenant->id;

        [$query, $search, $status, $month, $type] = $this->filteredPortalInvoices($request, $tenantId, $resellerId);
        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $kpiBaseQuery = clone $query;
        $invoices = $query->latest('id')->paginate($perPage)->withQueryString();

        $paidCount = (int) (clone $kpiBaseQuery)->where('payment_status', 'PAID')->count();
        $dueCount = (int) (clone $kpiBaseQuery)->whereIn('payment_status', ['UNPAID', 'PARTIAL', 'OVERDUE'])->count();
        $stats = [
            'total_invoiced' => (float) (clone $kpiBaseQuery)->sum('amount'),
            'total_paid' => (float) (clone $kpiBaseQuery)->sum('paid_amount'),
            'total_due' => (float) (clone $kpiBaseQuery)->sum('due_amount'),
            'this_month_billed' => (float) (clone $kpiBaseQuery)
                ->whereBetween('billing_month', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
                ->sum('amount'),
            'paid_count' => $paidCount,
            'due_count' => $dueCount,
            'unpaid_count' => $dueCount,
        ];

        $availableMonths = TenantResellerInvoice::where('tenant_id', $tenantId)
            ->where('reseller_id', $resellerId)
            ->whereNotNull('billing_month')
            ->selectRaw("DISTINCT DATE_FORMAT(billing_month, '%Y-%m') as m")
            ->orderByDesc('m')
            ->pluck('m')
            ->filter()
            ->values();

        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $isResellerPortal = true;
        $allResellers = collect([$reseller]);
        $totalInvoiced = (float) ($stats['total_invoiced'] ?? 0);
        $totalPaid = (float) ($stats['total_paid'] ?? 0);
        $totalDue = (float) ($stats['total_due'] ?? 0);
        $paidCount = (int) ($stats['paid_count'] ?? 0);
        $dueCount = (int) ($stats['unpaid_count'] ?? 0);
        $thisMonthBilled = (float) ($stats['this_month_billed'] ?? 0);
        $selectedResellerId = $reseller->id;
        $paymentStatus = $status;
        $billingMonth = $month;
        $invoiceType = $type;
        $activeMoreCount = ($billingMonth !== '' ? 1 : 0) + ($invoiceType !== '' ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        return view('tenant.resellers.invoices.invoices', compact(
            'authUser',
            'reseller',
            'allResellers',
            'tenant',
            'invoices',
            'stats',
            'totalInvoiced',
            'totalPaid',
            'totalDue',
            'paidCount',
            'dueCount',
            'thisMonthBilled',
            'search',
            'selectedResellerId',
            'paymentStatus',
            'status',
            'billingMonth',
            'month',
            'invoiceType',
            'type',
            'activeMoreCount',
            'isMoreOpen',
            'perPage',
            'availableMonths',
            'currencySymbol',
            'isResellerPortal'
        ));
    }

    public function show(int $id): JsonResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();

        $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->where('reseller_id', $reseller->id)
            ->with(['creator'])
            ->findOrFail($id);

        $items = $invoice->item_details ?? [];
        if (empty($items)) {
            $items = [[
                'item' => $invoice->type_label,
                'description' => 'Wholesale monthly service fee for ' . ($invoice->billing_month ? $invoice->billing_month->format('F Y') : 'Current Period'),
                'qty' => 1,
                'unit' => 'Month',
                'rate' => (float) $invoice->subtotal,
                'total' => (float) $invoice->subtotal,
            ]];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'billing_month' => $invoice->billing_month ? $invoice->billing_month->format('F Y') : 'N/A',
                'type' => $invoice->type,
                'type_label' => $invoice->type_label,
                'subtotal' => (float) $invoice->subtotal,
                'software_hosting_charge' => (float) ($invoice->software_hosting_charge ?? 0),
                'sms_charge' => (float) ($invoice->sms_charge ?? 0),
                'service_charge' => (float) ($invoice->service_charge ?? 0),
                'billed_users_count' => (int) ($invoice->billed_users_count ?? 0),
                'discount' => (float) $invoice->discount,
                'vat_tax' => (float) $invoice->vat_tax,
                'amount' => (float) $invoice->amount,
                'paid_amount' => (float) $invoice->paid_amount,
                'due_amount' => (float) $invoice->due_amount,
                'payment_status' => $invoice->payment_status,
                'payment_status_label' => $invoice->status_badge['label'] ?? $invoice->payment_status,
                'status_badge' => $invoice->status_badge,
                'payment_method' => $invoice->payment_method,
                'paid_at' => $invoice->paid_at ? $invoice->paid_at->format('d M Y, h:i A') : null,
                'period_start' => $invoice->period_start ? $invoice->period_start->format('d M Y') : null,
                'period_end' => $invoice->period_end ? $invoice->period_end->format('d M Y') : null,
                'due_date' => $invoice->due_date ? $invoice->due_date->format('d M Y') : null,
                'notes' => $invoice->notes,
                'items' => $items,
                'reseller_name' => $reseller->name,
                'reseller_code' => $reseller->code,
                'wallet_balance' => (float) $reseller->wallet_balance,
                'total_available' => (float) ($reseller->wallet_balance + $reseller->credit_limit),
                'tenant_name' => $tenant->company_name ?? $tenant->name,
                'tenant_phone' => $tenant->phone ?? $tenant->mobile ?? '',
                'tenant_email' => $tenant->email ?? '',
                'tenant_address' => $tenant->address ?? '',
            ],
        ]);
    }

    public function payWithWallet(Request $request, int $id): JsonResponse|RedirectResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();

        DB::beginTransaction();
        try {
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $reseller = TenantReseller::where('tenant_id', $tenant->id)->lockForUpdate()->findOrFail($reseller->id);
            $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->where('reseller_id', $reseller->id)->lockForUpdate()->findOrFail($id);

            $status = strtoupper((string) $invoice->payment_status);
            if ($status === 'PAID' || $invoice->due_amount <= 0) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => __('This invoice is already fully paid.')], 422);
            }

            $dueCents = (int) round((float) $invoice->due_amount * 100);
            $balanceCents = (int) round((float) $reseller->wallet_balance * 100);
            $isPanelFee = strtoupper((string) $invoice->type) === 'PANEL_SOFTWARE_FEE';
            $limitCents = $isPanelFee ? 0 : (int) round((float) $reseller->credit_limit * 100);
            if (!in_array($status, ['UNPAID', 'PARTIAL', 'PARTIALLY_PAID', 'DUE', 'OVERDUE', 'PENDING'], true)
                || $dueCents <= 0 || $balanceCents + $limitCents < $dueCents) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => __('This invoice cannot be paid with the available wallet balance.')], 422);
            }
            $dueToPay = $dueCents / 100;
            $balanceBefore = $balanceCents / 100;
            $balanceAfter = ($balanceCents - $dueCents) / 100;
            $reseller->update(['wallet_balance' => $balanceAfter]);

            TenantResellerWalletTransaction::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $reseller->id,
                'trx_id' => TenantResellerWalletTransaction::generateTrxId($tenant->id),
                'type' => 'DEBIT',
                'amount' => $dueToPay,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'payment_method' => 'PREPAID_WALLET',
                'reference_no' => $invoice->invoice_no,
                'reference_id' => $invoice->id,
                'reference_type' => TenantResellerInvoice::class,
                'description' => "Settlement of Wholesale Invoice #{$invoice->invoice_no}",
                'created_by' => Auth::id(),
            ]);

            $invoice->update([
                'paid_amount' => (float) $invoice->paid_amount + $dueToPay,
                'due_amount' => 0.00,
                'payment_status' => 'PAID',
                'payment_method' => 'PREPAID_WALLET',
                'paid_at' => now(),
            ]);

            $reactivated = false;
            if (strtoupper((string) $invoice->type) === 'PANEL_SOFTWARE_FEE') {
                $reactivated = $this->activateResellerPanelIfSettled($tenant->id, $reseller, $invoice);

                \App\Models\TenantActivityLog::create([
                    'tenant_id' => $tenant->id,
                    'actor_type' => 'reseller',
                    'actor_id' => $authUser->id,
                    'actor_name' => $authUser->name,
                    'event_type' => 'reseller.subscription.renewed_wallet',
                    'description' => "Reseller {$reseller->name} manually renewed panel invoice {$invoice->invoice_no} from wallet ({$dueToPay})",
                    'metadata' => [
                        'reseller_id' => $reseller->id,
                        'invoice_id' => $invoice->id,
                        'wallet_deducted' => $dueToPay,
                        'reactivated' => $reactivated,
                        'new_expiry' => $reseller->panel_expiry_date?->toDateString(),
                    ],
                ]);
            }

            DB::commit();

            $msg = __('Invoice :invoice was paid from the wallet.', ['invoice' => $invoice->invoice_no]);
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'invoice' => $invoice,
                    'new_wallet_balance' => $balanceAfter,
                ]);
            }

            return redirect()->route('tenant.resellers.invoices')->with('success', $msg);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return response()->json(['success' => false, 'message' => __('Wallet payment failed.')], 500);
        }
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        [$query] = $this->filteredPortalInvoices($request, $tenant->id, $reseller->id);

        $invoices = $query->latest('id')->get();
        $filename = 'wholesale_invoices_' . ($reseller->code ?? 'RES') . '_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($invoices) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['#', 'Invoice No', 'Billing Month', 'Type', 'Subtotal', 'Discount', 'Vat / Tax', 'Total Amount', 'Paid Amount', 'Due Amount', 'Payment Status', 'Payment Method', 'Paid At', 'Due Date', 'Notes']);
            foreach ($invoices as $idx => $inv) {
                fputcsv($handle, [
                    $idx + 1,
                    $inv->invoice_no,
                    $inv->billing_month ? $inv->billing_month->format('F Y') : 'N/A',
                    $inv->type_label,
                    $inv->subtotal,
                    $inv->discount,
                    $inv->vat_tax,
                    $inv->amount,
                    $inv->paid_amount,
                    $inv->due_amount,
                    $inv->payment_status,
                    $inv->payment_method ?? 'N/A',
                    $inv->paid_at ? $inv->paid_at->format('Y-m-d H:i') : 'N/A',
                    $inv->due_date ? $inv->due_date->format('Y-m-d') : 'N/A',
                    $inv->notes ?? '',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function printReport(Request $request): View
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        [$query, $search, $status, $month, $type] = $this->filteredPortalInvoices($request, $tenant->id, $reseller->id);

        $invoices = $query->latest('id')->get();
        $totalInvoiced = $invoices->sum('amount');
        $totalPaid = $invoices->sum('paid_amount');
        $totalDue = $invoices->sum('due_amount');
        $currencySymbol = '৳';

        return view('tenant.resellers.invoices.invoices_print_statement', compact(
            'authUser',
            'reseller',
            'tenant',
            'invoices',
            'totalInvoiced',
            'totalPaid',
            'totalDue',
            'currencySymbol',
            'month',
            'status',
            'type'
        ));
    }

    public function printInvoice(int $id): View
    {
        if ($this->isResellerPortal()) {
            [$authUser, $reseller, $tenant] = $this->getResellerData();
            $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->where('reseller_id', $reseller->id)
                ->with(['reseller', 'creator'])
                ->findOrFail($id);
        } else {
            $authUser = Auth::user();
            $tenant = $authUser?->tenant;
            if (!$tenant) {
                abort(403, __('Unauthorized.'));
            }
            $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)
                ->with(['reseller', 'creator'])
                ->findOrFail($id);
            $reseller = $invoice->reseller;
        }

        $items = $invoice->item_details ?? [];
        if (empty($items)) {
            $items = [[
                'item' => $invoice->type_label,
                'description' => 'Wholesale monthly charge for ' . ($invoice->billing_month ? $invoice->billing_month->format('F Y') : 'Current Period'),
                'qty' => 1,
                'unit' => 'Month',
                'rate' => (float) $invoice->subtotal,
                'total' => (float) $invoice->subtotal,
            ]];
        }

        $currencySymbol = '৳';

        return view('tenant.resellers.invoices.invoice_print_single', compact(
            'authUser',
            'reseller',
            'tenant',
            'invoice',
            'items',
            'currencySymbol'
        ));
    }
}
