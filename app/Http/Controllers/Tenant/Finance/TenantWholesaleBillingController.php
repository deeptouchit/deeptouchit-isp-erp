<?php

namespace App\Http\Controllers\Tenant\Finance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesActiveTenant;
use App\Models\Tenant;
use App\Models\TenantReseller;
use App\Models\TenantResellerBandwidth;
use App\Models\TenantResellerInvoice;
use App\Models\TenantResellerWalletTransaction;
use App\Models\TenantActivityLog;
use App\Models\User;
use App\Services\Billing\WholesaleBillingAutomationService;
use App\Services\Audit\FinancialAuditService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantWholesaleBillingController extends Controller
{
    use ResolvesActiveTenant;

    /**
     * Display listing of Reseller Wholesale Invoices & Billing
     */
    public function index(Request $request): View
    {
        $tenant = $this->getTenant();
        $user = Auth::user();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $userResellerId = $user?->reseller_id;

        // Fetch all active resellers for filter dropdowns & modal selection
        $allResellersQuery = TenantReseller::where('tenant_id', $tenant->id)
            ->with(['bandwidthAllocation']);
            
        if ($isResellerUser) {
            $allResellersQuery->where('id', $userResellerId);
        }
        
        $allResellers = $allResellersQuery->orderBy('name')->get();

        // Base Query
        $query = TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->with(['reseller.bandwidthAllocation', 'creator']);

        [$selectedResellerId, $period, $dateFrom, $dateTo, $selectedMonth, $selectedType, $selectedStatus, $search] = $this->applyWholesaleFilters($query, $request);

        // 7. Calculate 6 KPI Summary Cards (Based on Current Filter Scope)
        $kpiQuery = clone $query;
        $allMatchedInvoices = $kpiQuery->get();

        $totalInvoicedAmount = (float) $allMatchedInvoices->where('payment_status', '!=', 'CANCELLED')->sum('amount');
        $totalCollectedAmount = (float) $allMatchedInvoices->sum('paid_amount');
        $totalDueAmount = (float) $allMatchedInvoices->where('payment_status', '!=', 'CANCELLED')->sum('due_amount');
        $paidCount = $allMatchedInvoices->where('payment_status', 'PAID')->count();
        $unpaidCount = $allMatchedInvoices->whereIn('payment_status', ['UNPAID', 'PARTIAL'])->count();
        $resellersCount = $allResellers->count();

        // 8. Paginated Results
        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 20;
        }
        $invoices = $query->orderBy('id', 'desc')->paginate($perPage)->withQueryString();

        // 9. Active Secondary Filters Count (AGENTS.md Rule 2.C)
        $activeMoreCount = 0;
        if (!empty($selectedType) && $selectedType !== 'all') $activeMoreCount++;
        if (!empty($selectedMonth) && $selectedMonth !== 'all') $activeMoreCount++;
        if (!empty($period) && $period !== 'all') $activeMoreCount++;
        if (!empty($dateFrom)) $activeMoreCount++;
        if (!empty($dateTo)) $activeMoreCount++;
        $isMoreOpen = $activeMoreCount > 0;

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.finance.wholesale_billing', compact(
            'tenant',
            'currencySymbol',
            'invoices',
            'allResellers',
            'isResellerUser',
            'userResellerId',
            'selectedResellerId',
            'period',
            'dateFrom',
            'dateTo',
            'selectedMonth',
            'selectedType',
            'selectedStatus',
            'search',
            'perPage',
            'activeMoreCount',
            'isMoreOpen',
            'totalInvoicedAmount',
            'totalCollectedAmount',
            'totalDueAmount',
            'paidCount',
            'unpaidCount',
            'resellersCount'
        ));
    }

    /**
     * Create Custom Wholesale Invoice (Bandwidth Burst, Maintenance, ONU Hardware, Surcharge)
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $this->abortIfResellerActor();
        $tenant = $this->getTenant();
        $user = Auth::user();

        $validated = $request->validate([
            'reseller_id' => ['required', Rule::exists('tenant_resellers', 'id')->where('tenant_id', $tenant->id)],
            'type' => 'required|in:BANDWIDTH_WHOLESALE,PANEL_SOFTWARE_FEE,MANUAL_CHARGE',
            'billing_month' => 'required|date_format:Y-m',
            'due_date' => 'nullable|date',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.unit' => 'nullable|string|max:50',
            'items.*.unit_price' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'vat_tax' => 'nullable|numeric|min:0',
            'payment_action' => 'required|in:DUE,WALLET_DEDUCT,CASH,BANK,BKASH,NAGAD',
            'notes' => 'nullable|string|max:500',
        ]);

        $reseller = TenantReseller::where('tenant_id', $tenant->id)->findOrFail($validated['reseller_id']);

        // Calculate line item totals and subtotal
        $subtotal = 0.0;
        $formattedItems = [];

        foreach ($validated['items'] as $item) {
            $qty = (float) $item['qty'];
            $unitPrice = (float) $item['unit_price'];
            $lineTotal = round($qty * $unitPrice, 2);
            $subtotal += $lineTotal;

            $formattedItems[] = [
                'description' => trim($item['description']),
                'qty' => $qty,
                'unit' => $item['unit'] ?? __('Unit'),
                'unit_price' => $unitPrice,
                'total' => $lineTotal,
            ];
        }

        $discount = (float) ($validated['discount'] ?? 0);
        $vatTax = (float) ($validated['vat_tax'] ?? 0);
        $totalAmount = round($subtotal - $discount + $vatTax, 2);
        if ($totalAmount <= 0) {
            throw \Illuminate\Validation\ValidationException::withMessages(['discount' => __('Invoice total must be greater than zero.')]);
        }

        $paymentAction = $validated['payment_action'];
        $monthDate = Carbon::createFromFormat('Y-m', $validated['billing_month'])->startOfMonth();

        DB::beginTransaction();
        try {
            $reseller = TenantReseller::where('tenant_id', $tenant->id)->lockForUpdate()->findOrFail($reseller->id);
            if ($paymentAction === 'WALLET_DEDUCT' &&
                (float) $reseller->wallet_balance + (float) $reseller->credit_limit < $totalAmount) {
                throw \Illuminate\Validation\ValidationException::withMessages(['payment_action' => __('Insufficient reseller wallet balance.')]);
            }
            $invoiceNo = TenantResellerInvoice::generateInvoiceNo($tenant->id);
            $isPaid = ($paymentAction !== 'DUE');
            $paidAmount = $isPaid ? $totalAmount : 0.00;
            $dueAmount = $isPaid ? 0.00 : $totalAmount;
            $paymentStatus = $isPaid ? 'PAID' : 'UNPAID';

            // Deduct from wallet if applicable
            if ($paymentAction === 'WALLET_DEDUCT' && $totalAmount > 0) {
                $balBefore = (float) $reseller->wallet_balance;
                $reseller->decrement('wallet_balance', $totalAmount);
                $balAfter = (float) $reseller->wallet_balance;

                TenantResellerWalletTransaction::create([
                    'tenant_id' => $tenant->id,
                    'reseller_id' => $reseller->id,
                    'trx_id' => TenantResellerWalletTransaction::generateTrxId($tenant->id),
                    'type' => 'DEBIT',
                    'amount' => $totalAmount,
                    'balance_before' => $balBefore,
                    'balance_after' => $balAfter,
                    'payment_method' => 'WALLET_DEDUCT',
                    'reference_no' => $invoiceNo,
                    'description' => __('Auto debit for wholesale invoice :invoice_no (:type)', [
                        'invoice_no' => $invoiceNo,
                        'type' => $validated['type'],
                    ]),
                    'created_by' => $user?->id,
                ]);
            }

            $invoice = TenantResellerInvoice::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $reseller->id,
                'invoice_no' => $invoiceNo,
                'billing_month' => $monthDate->toDateString(),
                'type' => $validated['type'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'vat_tax' => $vatTax,
                'amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'payment_status' => $paymentStatus,
                'payment_method' => $isPaid ? $paymentAction : null,
                'paid_at' => $isPaid ? now() : null,
                'period_start' => $monthDate->toDateString(),
                'period_end' => $monthDate->copy()->endOfMonth()->toDateString(),
                'due_date' => !empty($validated['due_date']) ? Carbon::parse($validated['due_date'])->toDateString() : $monthDate->copy()->addDays(10)->toDateString(),
                'notes' => $validated['notes'] ?? null,
                'item_details' => $formattedItems,
                'created_by' => $user?->id,
            ]);

            app(FinancialAuditService::class)->record($tenant, 'WHOLESALE_INVOICE_CREATED', __('Wholesale invoice created.'), [
                'invoice_id' => $invoice->id, 'reseller_id' => $reseller->id,
                'amount' => $totalAmount, 'payment_action' => $paymentAction,
            ], $request);

            DB::commit();

            $msg = __('Wholesale invoice :invoice_no created successfully for :reseller.', [
                'invoice_no' => $invoiceNo,
                'reseller' => $reseller->name,
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'invoice' => $invoice,
                ]);
            }

            return redirect()->route('tenant.finance.wholesale-billing')->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof \Illuminate\Validation\ValidationException || $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                throw $e;
            }
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => __('Failed to create invoice.')], 500);
            }
            return back()->with('error', __('Failed to create invoice.'));
        }
    }

    /**
     * Batch Generate Monthly Wholesale Invoices for Sub-ISPs (Bandwidth Trunk + Panel Charges)
     */
    public function generateMonthlyBills(Request $request, WholesaleBillingAutomationService $service): JsonResponse|RedirectResponse
    {
        $this->abortIfResellerActor();
        $tenant = $this->getTenant();
        $user = Auth::user();

        $validated = $request->validate([
            'billing_month' => 'required|date_format:Y-m',
            'reseller_id' => ['required', function ($attribute, $value, $fail) use ($tenant) {
                if ($value !== 'all' && (! ctype_digit((string) $value) ||
                    ! TenantReseller::where('tenant_id', $tenant->id)->whereKey((int) $value)->exists())) {
                    $fail(__('Select a valid reseller.'));
                }
            }],
            'auto_deduct_wallet' => 'nullable|boolean',
            'due_date' => 'nullable|date',
        ]);

        $resellerId = $validated['reseller_id'] !== 'all' ? (int) $validated['reseller_id'] : null;
        $autoDeduct = !empty($validated['auto_deduct_wallet']);

        $result = $service->generateMonthlyBillsForTenant(
            $tenant,
            $validated['billing_month'],
            $autoDeduct,
            $resellerId,
            $user?->id,
            $validated['due_date'] ?? null
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => $result['success'],
                'message' => $result['message'],
                'count' => $result['generated_count'],
                'total_billed' => $result['total_billed'],
            ], $result['success'] ? 200 : 422);
        }

        return redirect()->route('tenant.finance.wholesale-billing')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Show wholesale invoice details for viewing / printing
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $tenant = $this->getTenant();
        $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->when($this->isResellerActor(), fn ($q) => $q->where('reseller_id', (int) Auth::user()?->reseller_id))
            ->with(['reseller.bandwidthAllocation', 'creator'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'invoice' => [
                'id' => $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'billing_month' => $invoice->billing_month ? Carbon::parse($invoice->billing_month)->translatedFormat('F Y') : '--',
                'type' => $invoice->type,
                'type_label' => $invoice->type_label,
                'subtotal' => (float) ($invoice->subtotal ?: $invoice->amount),
                'discount' => (float) ($invoice->discount ?: 0),
                'vat_tax' => (float) ($invoice->vat_tax ?: 0),
                'amount' => (float) $invoice->amount,
                'paid_amount' => (float) $invoice->paid_amount,
                'due_amount' => (float) $invoice->due_amount,
                'payment_status' => $invoice->payment_status,
                'payment_method' => $invoice->payment_method ?: '--',
                'paid_at' => $invoice->paid_at ? Carbon::parse($invoice->paid_at)->translatedFormat('d M, Y h:i A') : '--',
                'period_start' => $invoice->period_start ? Carbon::parse($invoice->period_start)->translatedFormat('d M, Y') : '--',
                'period_end' => $invoice->period_end ? Carbon::parse($invoice->period_end)->translatedFormat('d M, Y') : '--',
                'due_date' => $invoice->due_date ? Carbon::parse($invoice->due_date)->translatedFormat('d M, Y') : '--',
                'created_at' => $invoice->created_at->translatedFormat('d M, Y h:i A'),
                'notes' => $invoice->notes ?: '--',
                'item_details' => $invoice->item_details ?: [],
                'status_badge' => $invoice->status_badge,
                'reseller' => [
                    'id' => $invoice->reseller?->id,
                    'name' => $invoice->reseller?->name,
                    'code' => $invoice->reseller?->code,
                    'prefix' => $invoice->reseller?->prefix,
                    'contact_person' => $invoice->reseller?->contact_person ?: '--',
                    'mobile' => $invoice->reseller?->mobile ?: '--',
                    'email' => $invoice->reseller?->email ?: '--',
                    'address' => $invoice->reseller?->address ?: '--',
                    'wallet_balance' => (float) ($invoice->reseller?->wallet_balance ?: 0),
                    'credit_limit' => (float) ($invoice->reseller?->credit_limit ?: 0),
                ],
                'creator' => $invoice->creator?->name ?: __('System Administrator'),
            ],
            'tenant' => [
                'name' => $tenant->company_name ?? $tenant->name,
                'phone' => $tenant->phone ?? '--',
                'email' => $tenant->email ?? '--',
                'address' => $tenant->address ?? '--',
                'logo_url' => $tenant->logo_url ?? null,
            ],
        ]);
    }

    /**
     * Print Wholesale / Reseller Invoice in a new tab.
     */
    public function printInvoice(int $id): View
    {
        $tenant = $this->getTenant();
        $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->when($this->isResellerActor(), fn ($q) => $q->where('reseller_id', (int) Auth::user()?->reseller_id))
            ->with(['reseller', 'creator'])
            ->findOrFail($id);

        $reseller = $invoice->reseller;
        $items = $invoice->item_details ?? [];
        if (empty($items) && $invoice->type === 'PANEL_SOFTWARE_FEE'
            && ((float) $invoice->software_hosting_charge + (float) $invoice->sms_charge + (float) $invoice->service_charge) > 0) {
            $items = [
                ['item' => __('Software & Hosting Charge'), 'qty' => 1, 'rate' => (float) $invoice->software_hosting_charge, 'total' => (float) $invoice->software_hosting_charge],
                ['item' => __('SMS Charge'), 'qty' => (int) $invoice->billed_sms_count ?: 1, 'rate' => (float) ($invoice->sms_unit_price ?: $invoice->sms_charge), 'total' => (float) $invoice->sms_charge],
                ['item' => __('Service Charge'), 'qty' => 1, 'rate' => (float) $invoice->service_charge, 'total' => (float) $invoice->service_charge],
            ];
        } elseif (empty($items)) {
            $items = [[
                'item' => $invoice->type_label,
                'description' => __('Wholesale charge for :month', [
                    'month' => $invoice->billing_month ? Carbon::parse($invoice->billing_month)->translatedFormat('F Y') : __('Current Period'),
                ]),
                'qty' => 1,
                'unit' => __('Month'),
                'rate' => (float) ($invoice->subtotal ?: $invoice->amount),
                'total' => (float) ($invoice->subtotal ?: $invoice->amount),
            ]];
        }

        return view('tenant.resellers.invoices.invoice_print_single', compact('tenant', 'reseller', 'invoice', 'items'));
    }

    /**
     * Record Payment against Wholesale Invoice
     */
    public function recordPayment(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $this->abortIfResellerActor();
        $tenant = $this->getTenant();
        $currency = $tenant->currency_symbol ?? '৳';
        $user = Auth::user();

        $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)->findOrFail($id);
        $reseller = TenantReseller::where('tenant_id', $tenant->id)->findOrFail($invoice->reseller_id);

        $validated = $request->validate([
            'amount' => 'required|numeric|decimal:0,2|min:0.01',
            'payment_method' => 'required|in:WALLET_DEDUCT,CASH,BANK,BKASH,NAGAD,CHEQUE,ONLINE',
            'transaction_ref' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:255',
        ]);

        $amount = (float) $validated['amount'];
        $method = $validated['payment_method'];

        if ($invoice->payment_status === 'PAID') {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => __('This invoice is already fully paid.')], 422);
            }
            return back()->with('error', __('Invoice is already paid.'));
        }

        DB::beginTransaction();
        try {
            $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)->lockForUpdate()->findOrFail($id);
            $reseller = TenantReseller::where('tenant_id', $tenant->id)->lockForUpdate()->findOrFail($invoice->reseller_id);
            if ($invoice->payment_status === 'CANCELLED' || $invoice->payment_status === 'PAID' ||
                $amount > round((float) $invoice->due_amount, 2)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => __('Payment exceeds the outstanding balance or the invoice is closed.'),
                ]);
            }
            if ($method === 'WALLET_DEDUCT' &&
                (float) $reseller->wallet_balance + (float) $reseller->credit_limit < $amount) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => __('Insufficient reseller wallet balance.'),
                ]);
            }
            // Deduct wallet if selected
            if ($method === 'WALLET_DEDUCT' && $amount > 0) {
                $balBefore = (float) $reseller->wallet_balance;
                $reseller->decrement('wallet_balance', $amount);
                $balAfter = (float) $reseller->wallet_balance;

                TenantResellerWalletTransaction::create([
                    'tenant_id' => $tenant->id,
                    'reseller_id' => $reseller->id,
                    'trx_id' => TenantResellerWalletTransaction::generateTrxId($tenant->id),
                    'type' => 'DEBIT',
                    'amount' => $amount,
                    'balance_before' => $balBefore,
                    'balance_after' => $balAfter,
                    'payment_method' => 'WALLET_DEDUCT',
                    'reference_no' => $invoice->invoice_no,
                    'description' => __('Payment for invoice :invoice_no (:ref)', [
                        'invoice_no' => $invoice->invoice_no,
                        'ref' => $validated['transaction_ref'] ?? '',
                    ]),
                    'created_by' => $user?->id,
                ]);
            }

            $newPaid = (float)$invoice->paid_amount + $amount;
            $newDue = round((float) $invoice->due_amount - $amount, 2);
            $newStatus = ($newDue <= 0.001) ? 'PAID' : 'PARTIAL';

            $invoice->update([
                'paid_amount' => $newPaid,
                'due_amount' => $newDue,
                'payment_status' => $newStatus,
                'payment_method' => $method,
                'paid_at' => now(),
                'notes' => !empty($validated['notes']) ? ($invoice->notes ? $invoice->notes . " | " . $validated['notes'] : $validated['notes']) : $invoice->notes,
            ]);

            app(FinancialAuditService::class)->record($tenant, 'WHOLESALE_INVOICE_PAYMENT_COLLECTED', __('Wholesale invoice payment collected.'), [
                'invoice_id' => $invoice->id, 'reseller_id' => $reseller->id,
                'amount' => $amount, 'method' => $method, 'due_after' => $newDue,
            ], $request);

            DB::commit();

            $msg = __('Payment of :amount received for invoice :invoice_no. Status: :status.', [
                'amount' => $currency . number_format($amount, 2),
                'invoice_no' => $invoice->invoice_no,
                'status' => $newStatus,
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'invoice' => $invoice,
                ]);
            }

            return redirect()->route('tenant.finance.wholesale-billing')->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e instanceof \Illuminate\Validation\ValidationException || $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                throw $e;
            }
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => __('Payment recording failed.')], 500);
            }
            return back()->with('error', __('Payment recording failed.'));
        }
    }

    /**
     * Cancel / Void Wholesale Invoice
     */
    public function cancel(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $this->abortIfResellerActor();
        $tenant = $this->getTenant();
        $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)->findOrFail($id);

        if ($invoice->paid_amount > 0) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => __('Cannot cancel invoice with paid amounts. Please refund/reverse first.')], 422);
            }
            return back()->with('error', __('Cannot cancel invoice with existing payments.'));
        }

        $invoice->update([
            'payment_status' => 'CANCELLED',
            'notes' => ($invoice->notes ? $invoice->notes . " | " : '') . __('Cancelled by :user at :time', [
                'user' => Auth::user()?->name ?: __('Admin'),
                'time' => now()->translatedFormat('Y-m-d H:i:s'),
            ]),
        ]);

        $msg = __('Wholesale invoice :invoice_no has been cancelled.', ['invoice_no' => $invoice->invoice_no]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->route('tenant.finance.wholesale-billing')->with('success', $msg);
    }

    /**
     * Delete Invoice
     */
    public function destroy(int $id): JsonResponse|RedirectResponse
    {
        $this->abortIfResellerActor();
        $tenant = $this->getTenant();
        $invoice = TenantResellerInvoice::where('tenant_id', $tenant->id)->findOrFail($id);

        if ($invoice->payment_status === 'PAID') {
            return back()->with('error', __('Paid invoices cannot be deleted.'));
        }

        $invoiceNo = $invoice->invoice_no;
        $invoice->delete();

        $msg = __('Wholesale invoice :invoice_no deleted successfully.', ['invoice_no' => $invoiceNo]);

        if (request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->route('tenant.finance.wholesale-billing')->with('success', $msg);
    }

    private function isResellerActor(): bool
    {
        $user = Auth::user();

        return (bool) ($user && ($user->isResellerUser() || !empty($user->reseller_id)));
    }

    private function abortIfResellerActor(): void
    {
        abort_if($this->isResellerActor(), 403, __('Resellers cannot modify wholesale invoices.'));
    }

    /**
     * Apply shared reseller scoping and request filters to wholesale invoice queries.
     */
    private function applyWholesaleFilters($query, Request $request): array
    {
        $user = Auth::user();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $userResellerId = $user?->reseller_id;

        if ($isResellerUser) {
            $query->where('reseller_id', $userResellerId);
            $selectedResellerId = (string) $userResellerId;
        } else {
            $selectedResellerId = $request->input('reseller_id', 'all');
            if (!empty($selectedResellerId) && $selectedResellerId !== 'all') {
                $query->where('reseller_id', (int) $selectedResellerId);
            }
        }

        $period = $request->input('period', '');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        if (!empty($period) && $period !== 'custom' && $period !== 'all') {
            switch ($period) {
                case 'today':
                    $dateFrom = Carbon::today()->toDateString();
                    $dateTo = Carbon::today()->toDateString();
                    break;
                case 'yesterday':
                    $dateFrom = Carbon::yesterday()->toDateString();
                    $dateTo = Carbon::yesterday()->toDateString();
                    break;
                case 'this_week':
                    $dateFrom = Carbon::now()->startOfWeek()->toDateString();
                    $dateTo = Carbon::now()->endOfWeek()->toDateString();
                    break;
                case 'this_month':
                    $dateFrom = Carbon::now()->startOfMonth()->toDateString();
                    $dateTo = Carbon::now()->endOfMonth()->toDateString();
                    break;
                case 'last_month':
                    $dateFrom = Carbon::now()->subMonth()->startOfMonth()->toDateString();
                    $dateTo = Carbon::now()->subMonth()->endOfMonth()->toDateString();
                    break;
            }
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $selectedMonth = $request->input('month', 'all');
        if (!empty($selectedMonth) && $selectedMonth !== 'all') {
            $query->where(function ($q) use ($selectedMonth) {
                $q->whereDate('billing_month', 'like', "{$selectedMonth}%")
                  ->orWhereDate('created_at', 'like', "{$selectedMonth}%");
            });
        }

        $selectedType = $request->input('type', 'all');
        if (!empty($selectedType) && $selectedType !== 'all') {
            $query->where('type', $selectedType);
        }

        $selectedStatus = $request->input('status', 'all');
        if (!empty($selectedStatus) && $selectedStatus !== 'all') {
            $query->where('payment_status', $selectedStatus);
        }

        $search = trim((string) $request->input('search', ''));
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('reseller', function ($rq) use ($search) {
                        $rq->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%")
                            ->orWhere('prefix', 'like', "%{$search}%")
                            ->orWhere('contact_person', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%");
                    });
            });
        }

        return [$selectedResellerId, $period, $dateFrom, $dateTo, $selectedMonth, $selectedType, $selectedStatus, $search];
    }

    /**
     * Export Wholesale Invoices to CSV
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $tenant = $this->getTenant();
        $query = TenantResellerInvoice::where('tenant_id', $tenant->id)
            ->with(['reseller', 'creator']);

        $this->applyWholesaleFilters($query, $request);

        $invoices = $query->orderBy('id', 'desc')->get();
        $fileName = 'reseller_wholesale_invoices_' . date('Y_m_d_His') . '.csv';

        return response()->streamDownload(function () use ($invoices) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                __('Invoice No'),
                __('Sub-ISP Name'),
                __('Sub-ISP Code'),
                __('Billing Month'),
                __('Invoice Type'),
                __('Subtotal'),
                __('Discount'),
                __('VAT/Tax'),
                __('Total Amount'),
                __('Paid Amount'),
                __('Due Amount'),
                __('Payment Status'),
                __('Payment Method'),
                __('Due Date'),
                __('Paid At'),
                __('Created By'),
                __('Notes'),
            ]);

            foreach ($invoices as $inv) {
                fputcsv($handle, [
                    $inv->invoice_no,
                    $inv->reseller?->name ?? __('N/A'),
                    $inv->reseller?->code ?? __('N/A'),
                    $inv->billing_month ? Carbon::parse($inv->billing_month)->translatedFormat('M Y') : __('N/A'),
                    $inv->type_label,
                    $inv->subtotal,
                    $inv->discount,
                    $inv->vat_tax,
                    $inv->amount,
                    $inv->paid_amount,
                    $inv->due_amount,
                    $inv->payment_status,
                    $inv->payment_method ?? __('N/A'),
                    $inv->due_date ? Carbon::parse($inv->due_date)->format('Y-m-d') : __('N/A'),
                    $inv->paid_at ? Carbon::parse($inv->paid_at)->format('Y-m-d H:i:s') : __('N/A'),
                    $inv->creator?->name ?? __('System'),
                    $inv->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }
}
