<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\FinancialLedgerEntry;
use App\Models\SaasInvoice;
use App\Models\SaasPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\Setting;
use App\Services\Audit\TenantAuditService;
use App\Services\Billing\InvoiceSettlementService;
use App\Services\Billing\RenewalService;
use App\Services\Security\IdempotencyService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Mail\SaasInvoiceMail;

class OwnerBillingController extends Controller
{
    /**
     * Display comprehensive platform financials, subscriptions, invoices, payment transactions & wallets.
     */
    public function index(Request $request)
    {
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();
        $activeTab = $request->get('tab', 'invoices');

        // 1. Calculate Financial Key Metrics
        $totalRevenue = (float) SaasInvoice::where('status', 'paid')->sum('amount');
        
        $thisMonthRevenue = (float) SaasInvoice::where('status', 'paid')
            ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                $q->whereBetween('paid_at', [$startOfMonth, $endOfMonth])
                  ->orWhere(function ($sub) use ($startOfMonth, $endOfMonth) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$startOfMonth, $endOfMonth]);
                  });
            })
            ->sum('amount');

        $pendingRevenue = (float) SaasInvoice::where('status', 'unpaid')->sum('amount');

        $overdueCount = SaasInvoice::where('status', 'unpaid')
            ->whereNotNull('due_date')
            ->where('due_date', '<', $today->toDateString())
            ->count();

        $totalInvoicesCount = SaasInvoice::count();

        $estimatedMrr = (float) Tenant::where('tenants.status', 'active')
            ->join('saas_plans', 'tenants.saas_plan_id', '=', 'saas_plans.id')
            ->sum('saas_plans.monthly_price');

        // Subscription lifecycle metrics
        $activeSubsCount = TenantSubscription::where('status', 'active')->count();
        $gracePeriodCount = TenantSubscription::where('status', 'grace_period')->count();
        $suspendedSubsCount = TenantSubscription::where('status', 'suspended')->count();
        $trialSubsCount = TenantSubscription::where('status', 'trial')->count();
        $autoRenewCount = TenantSubscription::where('auto_renew', true)->count();

        // 2. Query Builder for Invoices
        $query = SaasInvoice::with(['tenant', 'plan', 'items']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                  ->orWhere('trx_id', 'like', "%{$search}%")
                  ->orWhere('payment_method', 'like', "%{$search}%")
                  ->orWhereHas('tenant', function ($t) use ($search) {
                      $t->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->tenant_id);
        }

        if ($request->filled('status')) {
            if ($request->status === 'overdue') {
                $query->where('status', 'unpaid')
                      ->whereNotNull('due_date')
                      ->where('due_date', '<', $today->toDateString());
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('payment_method')) {
            $pm = strtolower(trim((string) $request->payment_method));
            $query->whereRaw('LOWER(COALESCE(payment_method, "")) LIKE ?', ["%{$pm}%"]);
        }

        // Date Filtering
        if ($request->filled('date_preset')) {
            switch ($request->date_preset) {
                case 'today':
                    $query->whereDate('created_at', Carbon::today());
                    break;
                case 'this_month':
                    $query->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()]);
                    break;
                case 'last_month':
                    $query->whereBetween('created_at', [Carbon::now()->subMonth()->startOfMonth(), Carbon::now()->subMonth()->endOfMonth()]);
                    break;
                case 'this_year':
                    $query->whereBetween('created_at', [Carbon::now()->startOfYear(), Carbon::now()->endOfYear()]);
                    break;
            }
        } elseif ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('created_at', [
                Carbon::parse($request->from_date)->startOfDay(),
                Carbon::parse($request->to_date)->endOfDay(),
            ]);
        }

        $sort = $request->get('sort', 'latest');
        switch ($sort) {
            case 'oldest':
                $query->oldest();
                break;
            case 'amount_high':
                $query->orderBy('amount', 'desc');
                break;
            case 'amount_low':
                $query->orderBy('amount', 'asc');
                break;
            case 'due_date_asc':
                $query->orderByRaw('due_date IS NULL, due_date ASC');
                break;
            case 'latest':
            default:
                $query->latest();
                break;
        }

        $requestedPerPage = (int) $request->get('per_page', 15);
        $perPage = in_array($requestedPerPage, [15, 20, 30, 50, 100, 250, 500], true) ? $requestedPerPage : 15;
        $invoices = $query->paginate($perPage, ['*'], 'invoices_page')->withQueryString();

        $tenants = Tenant::with(['plan', 'activeSubscription.plan'])->orderBy('name')->get();
        $plans = SaasPlan::where('is_active', true)->orderBy('sort_order')->get();

        $tenantBillingMeta = $tenants->mapWithKeys(function ($t) {
            $sub = $t->activeSubscription;
            $plan = $sub?->plan ?? $t->plan;
            $cycle = strtolower((string) ($sub?->billing_cycle ?? 'monthly')) === 'yearly' ? 'yearly' : 'monthly';
            $monthlyPrice = (float) ($plan?->monthly_price ?? 0);
            $yearlyPrice = (float) ($plan?->yearly_price ?? ($monthlyPrice * 12));

            return [
                $t->id => [
                    'id' => $t->id,
                    'name' => $t->name,
                    'plan_id' => $plan?->id,
                    'plan_name' => $plan?->name ?? 'Standard',
                    'billing_cycle' => $cycle,
                    'monthly_price' => $monthlyPrice,
                    'yearly_price' => $yearlyPrice,
                    'custom_price' => $sub?->price ? (float) $sub->price : null,
                    'expires_at' => $t->subscription_expires_at ? Carbon::parse($t->subscription_expires_at)->format('d M Y') : 'N/A',
                    'status' => ucfirst((string) ($t->status ?? 'active')),
                ],
            ];
        });

        $planBillingMeta = $plans->mapWithKeys(function ($p) {
            return [
                $p->id => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'monthly_price' => (float) $p->monthly_price,
                    'yearly_price' => (float) ($p->yearly_price ?? ($p->monthly_price * 12)),
                ],
            ];
        });

        return view('owner.billing.index', compact(
            'activeTab',
            'invoices',
            'tenants',
            'plans',
            'tenantBillingMeta',
            'planBillingMeta',
            'totalRevenue',
            'thisMonthRevenue',
            'pendingRevenue',
            'overdueCount',
            'totalInvoicesCount',
            'estimatedMrr',
            'activeSubsCount',
            'gracePeriodCount',
            'suspendedSubsCount',
            'trialSubsCount',
            'autoRenewCount'
        ));
    }

    /**
     * Store a newly created invoice in storage.
     */
    public function store(Request $request)
    {
        $idempotency = app(IdempotencyService::class);
        $idempotencyScope = 'owner.billing.invoice.create';
        if ($previous = $idempotency->begin($request, $idempotencyScope)) {
            return redirect()->route('owner.billing.index', ['tab' => 'invoices'])
                ->with('success', $previous->response_body['message'] ?? 'Invoice request already processed.');
        }

        $validator = Validator::make($request->all(), [
            'tenant_id' => ['required', 'exists:tenants,id'],
            'saas_plan_id' => ['nullable', 'exists:saas_plans,id'],
            'billing_cycle' => ['nullable', 'in:monthly,yearly'],
            'amount' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('owner.billing.index', ['tab' => 'invoices'])
                ->withErrors($validator)
                ->withInput()
                ->with('billing_modal', 'create');
        }

        $validated = $validator->validated();

        $tenant = Tenant::with(['plan', 'activeSubscription.plan'])->findOrFail($validated['tenant_id']);
        $planId = $validated['saas_plan_id'] ?: ($tenant->activeSubscription?->saas_plan_id ?: $tenant->saas_plan_id);
        $plan = SaasPlan::find($planId);
        $billingCycle = $validated['billing_cycle'] ?: (strtolower((string) ($tenant->activeSubscription?->billing_cycle ?? 'monthly')) === 'yearly' ? 'yearly' : 'monthly');
        $discount = (float) ($validated['discount'] ?? 0);
        $netAmount = max(0, (float) $validated['amount']);
        $subtotal = $netAmount + $discount;

        // Generate Unique Invoice Number (Always starts as unpaid/pending)
        $invoiceNo = SaasInvoice::generateInvoiceNo();
        $periodStart = now()->toDateString();
        $periodEnd = $billingCycle === 'yearly' ? now()->addYear()->toDateString() : now()->addMonth()->toDateString();

        $invoice = DB::transaction(function () use ($tenant, $planId, $invoiceNo, $validated, $plan, $billingCycle, $discount, $netAmount, $subtotal, $periodStart, $periodEnd) {
            $invoice = SaasInvoice::create([
                'tenant_id' => $tenant->id,
                'saas_plan_id' => $planId,
                'tenant_subscription_id' => $tenant->activeSubscription?->id,
                'invoice_no' => $invoiceNo,
                'amount' => $netAmount,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'paid_amount' => 0,
                'due_amount' => $netAmount,
                'status' => 'unpaid',
                'payment_method' => null,
                'trx_id' => null,
                'due_date' => $validated['due_date'] ?? now()->addDays(7)->format('Y-m-d'),
                'paid_at' => null,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'notes' => $validated['notes'] ?? null,
            ]);

            $invoice->items()->create([
                'description' => ($plan?->name ?? 'Standard Plan') . ' Subscription (' . ucfirst($billingCycle) . ')',
                'quantity' => 1,
                'unit_price' => $subtotal,
                'total_price' => $netAmount,
            ]);

            return $invoice;
        });

        $message = "Invoice #{$invoice->invoice_no} created successfully.";
        app(TenantAuditService::class)->log(
            $tenant->id,
            'billing_invoice_created',
            $message,
            ['invoice_id' => $invoice->id, 'amount' => $netAmount, 'discount' => $discount]
        );
        $idempotency->complete($request, $idempotencyScope, ['invoice_id' => $invoice->id, 'message' => $message], 302);
        return redirect()->route('owner.billing.index', ['tab' => 'invoices'])->with('success', $message);
    }

    /**
     * Manually renew a tenant subscription.
     */
    public function renewSubscription(Request $request, TenantSubscription $subscription)
    {
        $renewed = app(RenewalService::class)->renewSubscription($subscription);

        return back()->with('success', "Subscription for {$subscription->tenant->name} renewed until {$renewed->current_period_end->format('d M, Y')}.");
    }

    /**
     * Update status of a tenant subscription.
     */
    public function updateSubscriptionStatus(Request $request, TenantSubscription $subscription)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:trial,active,grace_period,past_due,suspended,expired,cancelled'],
            'auto_renew' => ['nullable', 'boolean'],
        ]);

        $subscription->update([
            'status' => $validated['status'],
            'auto_renew' => $request->has('auto_renew'),
            'suspended_at' => $validated['status'] === 'suspended' ? now() : null,
        ]);

        if ($subscription->tenant) {
            $subscription->tenant->update([
                'status' => in_array($validated['status'], ['active', 'trial', 'grace_period']) ? 'active' : 'suspended',
            ]);
        }

        return back()->with('success', "Subscription status updated to " . strtoupper($validated['status']) . ".");
    }

    /**
     * Toggle the paid/unpaid status of an invoice.
     */
    public function toggleStatus(SaasInvoice $invoice)
    {
        if ($invoice->status === 'paid') {
            DB::transaction(function () use ($invoice): void {
                $invoice = SaasInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
                $settlementEntries = FinancialLedgerEntry::query()
                    ->where('saas_invoice_id', $invoice->id)
                    ->where('entry_type', 'invoice_settlement')
                    ->get();

                if ($settlementEntries->isNotEmpty()) {
                    PaymentTransaction::query()
                        ->whereIn('id', $settlementEntries->pluck('payment_transaction_id')->filter())
                        ->where('gateway', 'owner_manual')
                        ->where('status', PaymentTransaction::STATUS_SUCCESSFUL)
                        ->update(['status' => PaymentTransaction::STATUS_REVERSED]);

                    FinancialLedgerEntry::create([
                        'tenant_id' => $invoice->tenant_id,
                        'saas_invoice_id' => $invoice->id,
                        'payment_transaction_id' => null,
                        'entry_type' => 'invoice_settlement_reversal',
                        'amount' => -1 * (float) $invoice->amount,
                        'currency' => $invoice->currency ?? config('app.currency', 'BDT'),
                        'reference' => 'REVERSAL-' . $invoice->id . '-' . Str::upper(Str::random(10)),
                        'metadata' => ['source' => 'owner_invoice_toggle'],
                        'created_by' => auth()->id(),
                    ]);
                }

                $invoice->update([
                    'status' => 'unpaid',
                    'paid_at' => null,
                    'paid_amount' => 0,
                    'due_amount' => $invoice->amount,
                    'trx_id' => null,
                    'payment_method' => null,
                ]);
            });

            return back()->with('success', "Invoice #{$invoice->invoice_no} has been marked unpaid.");
        }

        $invoice = app(InvoiceSettlementService::class)->settle($invoice, auth()->id());
        return back()->with('success', "Invoice #{$invoice->invoice_no} has been settled and recorded in the ledger.");
    }

    /**
     * Remove the specified invoice from storage (guards paid/ledger-linked invoices).
     */
    public function destroy(SaasInvoice $invoice)
    {
        $hasLedger = FinancialLedgerEntry::where('saas_invoice_id', $invoice->id)->exists();
        if ($invoice->status === 'paid' || $hasLedger) {
            return back()->with('error', "Invoice #{$invoice->invoice_no} cannot be deleted because it is paid or linked to accounting ledger entries.");
        }

        $invoiceNo = $invoice->invoice_no;
        $tenantId = $invoice->tenant_id;
        $invoiceId = $invoice->id;
        $invoice->delete();

        app(TenantAuditService::class)->log(
            $tenantId,
            'billing_invoice_deleted',
            "Deleted unpaid invoice #{$invoiceNo}.",
            ['invoice_id' => $invoiceId, 'invoice_no' => $invoiceNo]
        );

        return redirect()->route('owner.billing.index', ['tab' => 'invoices'])->with('success', "Invoice #{$invoiceNo} deleted successfully.");
    }

    /**
     * Update the specified invoice in storage.
     */
    public function update(Request $request, SaasInvoice $invoice)
    {
        $validator = Validator::make($request->all(), [
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:paid,unpaid,cancelled'],
            'due_date' => ['nullable', 'date'],
            'paid_at' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'trx_id' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('owner.billing.index', ['tab' => 'invoices'])
                ->withErrors($validator)
                ->withInput()
                ->with('billing_modal', 'edit')
                ->with('billing_modal_id', $invoice->id);
        }

        $validated = $validator->validated();
        $wasPaid = $invoice->status === 'paid';
        $isPaid = $validated['status'] === 'paid';
        $amount = (float) $validated['amount'];
        $discount = max(0.0, (float) ($invoice->discount ?? 0));
        $paidAt = $isPaid ? (! empty($validated['paid_at']) ? Carbon::parse($validated['paid_at']) : ($invoice->paid_at ?: now())) : null;

        DB::transaction(function () use ($invoice, $validated, $isPaid, $amount, $discount, $paidAt) {
            $invoice = SaasInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $invoice->update([
                'amount' => $amount,
                'subtotal' => $amount + $discount,
                'status' => $isPaid && $invoice->status !== 'paid' ? $invoice->status : $validated['status'],
                'due_date' => ! empty($validated['due_date']) ? Carbon::parse($validated['due_date'])->toDateString() : $invoice->due_date,
                'paid_at' => $isPaid ? $paidAt : null,
                'payment_method' => $validated['payment_method'] ?? $invoice->payment_method,
                'trx_id' => $validated['trx_id'] ?? $invoice->trx_id,
                'paid_amount' => $isPaid ? $amount : 0,
                'due_amount' => $isPaid ? 0 : $amount,
            ]);
        });

        // Properly settle through InvoiceSettlementService when transitioning to paid
        if (! $wasPaid && $isPaid) {
            $invoice = app(InvoiceSettlementService::class)->settle($invoice->fresh(), auth()->id());
            if (! empty($validated['payment_method']) || ! empty($validated['trx_id']) || ! empty($validated['paid_at'])) {
                $invoice->update([
                    'payment_method' => $validated['payment_method'] ?? $invoice->payment_method,
                    'trx_id' => $validated['trx_id'] ?? $invoice->trx_id,
                    'paid_at' => $paidAt,
                ]);
            }
        }

        app(TenantAuditService::class)->log(
            $invoice->tenant_id,
            'billing_invoice_updated',
            "Updated invoice #{$invoice->invoice_no} (status: {$invoice->status}, amount: {$amount}).",
            ['invoice_id' => $invoice->id, 'status' => $invoice->status, 'amount' => $amount]
        );

        if ($request->input('redirect_to') === 'show') {
            return redirect()->route('owner.invoices.show', $invoice)
                ->with('success', "Invoice #{$invoice->invoice_no} updated successfully.");
        }

        return redirect()->route('owner.billing.index', ['tab' => 'invoices'])
            ->with('success', "Invoice #{$invoice->invoice_no} updated successfully.");
    }

    /**
     * Display dedicated full-page details of a specific SaaS invoice.
     */
    public function show(SaasInvoice $invoice)
    {
        $invoice->load(['tenant.plan', 'tenant.users', 'plan', 'subscription', 'items', 'payments']);
        $amountInWords = $this->numberToWords((float)$invoice->amount);

        return view('owner.invoices.show', compact('invoice', 'amountInWords'));
    }

    /**
     * Display a professional, enterprise-grade A4 printable invoice voucher.
     */
    public function printInvoice(SaasInvoice $invoice)
    {
        $invoice->load(['tenant', 'plan', 'subscription', 'items', 'payments']);
        $amountInWords = $this->numberToWords((float)$invoice->amount);

        return view('owner.invoices.print', compact('invoice', 'amountInWords'));
    }

    /**
     * Convert numeric currency amount to words (South Asian / Bangladeshi Taka standard).
     */
    private function numberToWords(float $number): string
    {
        $no = (int) floor($number);
        $decimal = (int) round(($number - $no) * 100);
        if ($no == 0 && $decimal == 0) {
            return 'Zero Taka Only';
        }

        $words = [
            0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
            6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
            11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen',
            16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen', 20 => 'Twenty',
            30 => 'Thirty', 40 => 'Forty', 50 => 'Fifty', 60 => 'Sixty', 70 => 'Seventy',
            80 => 'Eighty', 90 => 'Ninety'
        ];

        $convertBelowHundred = function ($n) use ($words) {
            if ($n < 20) return $words[$n];
            return trim($words[((int)($n / 10)) * 10] . ' ' . $words[$n % 10]);
        };

        $convertBelowThousand = function ($n) use ($convertBelowHundred, $words) {
            $h = (int)($n / 100);
            $rem = $n % 100;
            $res = '';
            if ($h > 0) {
                $res .= $words[$h] . ' Hundred';
                if ($rem > 0) $res .= ' ';
            }
            if ($rem > 0) {
                $res .= $convertBelowHundred($rem);
            }
            return trim($res);
        };

        $parts = [];

        // Crores (1,00,00,000)
        $crore = (int)($no / 10000000);
        $no %= 10000000;
        if ($crore > 0) {
            $parts[] = $convertBelowThousand($crore) . ' Crore';
        }

        // Lakhs (1,00,000)
        $lakh = (int)($no / 100000);
        $no %= 100000;
        if ($lakh > 0) {
            $parts[] = $convertBelowHundred($lakh) . ' Lakh';
        }

        // Thousands (1,000)
        $thousand = (int)($no / 1000);
        $no %= 1000;
        if ($thousand > 0) {
            $parts[] = $convertBelowHundred($thousand) . ' Thousand';
        }

        // Hundreds and remaining
        if ($no > 0) {
            $parts[] = $convertBelowThousand($no);
        }

        $result = implode(' ', array_filter($parts)) . ' Taka';

        if ($decimal > 0) {
            $result .= ' and ' . $convertBelowHundred($decimal) . ' Paisa';
        }

        return trim($result . ' Only');
    }

    /**
     * Send official SaaS invoice email to tenant client.
     */
    public function sendInvoiceEmail(Request $request, SaasInvoice $invoice)
    {
        $invoice->load(['tenant.users', 'plan', 'subscription', 'items', 'payments']);

        $tenant = $invoice->tenant;
        if (!$tenant) {
            return back()->with('error', 'Unable to send email: Associated tenant record was not found.');
        }

        // Determine recipient email (official tenant email first, fallback to admin user account)
        $recipientEmail = $tenant->email;
        if (empty($recipientEmail) || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            $admin = $tenant->users()->where('role', 'isp_admin')->first()
                ?? $tenant->users()->where('role', 'admin')->first()
                ?? $tenant->users()->first();
            $recipientEmail = $admin?->email;
        }

        if (empty($recipientEmail) || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', "No valid recipient email address found for tenant '{$tenant->name}'. Please update client contact info.");
        }

        // Retrieve billing email & platform settings dynamically (no hardcoded domains or loopback hosts)
        $settings = Setting::whereNull('tenant_id')->pluck('value', 'key')->toArray();
        $billingEmail = trim((string) ($settings['billing_email'] ?? $settings['mail_from_address'] ?? $settings['company_email'] ?? config('mail.from.address', '')));
        if ($billingEmail === '' || ! filter_var($billingEmail, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'Billing sender email is not configured. Please update Mail Settings first.');
        }

        $appName = trim((string) ($settings['app_name'] ?? config('app.name', 'ISP Platform')));

        $mailer = (string) ($settings['mail_mailer'] ?? config('mail.default', 'smtp'));
        $host = trim((string) ($settings['mail_host'] ?? config('mail.mailers.smtp.host', '')));
        if ($mailer === 'smtp' && $host === '') {
            return back()->with('error', 'SMTP mail host is not configured. Please update Mail Settings first.');
        }

        $port = (int) ($settings['mail_port'] ?? config('mail.mailers.smtp.port', 587));
        $encryption = (string) ($settings['mail_encryption'] ?? config('mail.mailers.smtp.encryption', 'tls'));
        $username = (string) ($settings['mail_username'] ?? config('mail.mailers.smtp.username', ''));
        $rawPassword = (string) ($settings['mail_password'] ?? config('mail.mailers.smtp.password', ''));
        $password = $rawPassword;
        if ($rawPassword !== '' && str_starts_with($rawPassword, 'eyJ')) {
            try {
                $password = Crypt::decryptString($rawPassword);
            } catch (\Throwable) {
                $password = $rawPassword;
            }
        }
        $timeout = (int) ($settings['mail_timeout'] ?? 15);

        Config::set('mail.default', $mailer);
        Config::set('mail.mailers.smtp.host', $host);
        Config::set('mail.mailers.smtp.port', $port);
        Config::set('mail.mailers.smtp.encryption', $encryption === 'none' ? null : $encryption);
        Config::set('mail.mailers.smtp.username', $username);
        Config::set('mail.mailers.smtp.password', $password);
        Config::set('mail.mailers.smtp.timeout', $timeout);
        Config::set('mail.mailers.smtp.stream', [
            'ssl' => [
                'allow_self_signed' => false,
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);
        Config::set('mail.from.address', $billingEmail);
        Config::set('mail.from.name', $appName . ' Billing');

        try {
            Mail::to($recipientEmail)->send(new SaasInvoiceMail($invoice, $billingEmail, $settings));

            return back()->with('success', "Invoice #{$invoice->invoice_no} has been successfully sent to {$recipientEmail} from {$billingEmail}.");
        } catch (\Throwable $e) {
            Log::error("Invoice email delivery failed for #{$invoice->invoice_no}: " . $e->getMessage());
            return back()->with('error', "Failed to dispatch email from {$billingEmail}: " . $e->getMessage());
        }
    }
}
