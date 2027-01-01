<?php

namespace App\Http\Controllers\CustomerPortal;

use App\Http\Controllers\Controller;
use App\Models\CustomerPaymentIntent;
use App\Models\Tenant;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Services\Payment\CustomerPortalGatewayCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerPortalBillingController extends Controller
{
    public function invoices(Request $request, Tenant $tenant, CustomerPortalGatewayCatalog $catalog)
    {
        $account = Auth::guard('customer')->user();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(['paid', 'partially_paid', 'unpaid', 'overdue', 'cancelled'])],
        ]);
        $customerInvoices = TenantCustomerInvoice::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $account->customer_id);

        $invoices = (clone $customerInvoices)
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where('invoice_no', 'like', '%' . addcslashes($q, '%_') . '%'))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('issue_date')->latest('id')
            ->paginate(10)->withQueryString();

        $hasFilters = filled($filters['q'] ?? null) || filled($filters['status'] ?? null);
        $customer = $account->customer()->with('package:id,name,package_name,price')->first();
        $currentInvoice = null;
        $billingPeriod = null;
        $recentPayments = collect();
        $timelineInvoices = collect();
        $gateways = [];

        if (! $hasFilters) {
            $currentInvoice = (clone $customerInvoices)
                ->whereNotIn('status', ['paid', 'cancelled', 'non_payable'])->where('due_amount', '>', 0)
                ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_date')->latest('id')->first()
                ?? (clone $customerInvoices)->where('status', '!=', 'cancelled')->latest('issue_date')->latest('id')->first();

            if ($currentInvoice && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $currentInvoice->billing_month)) {
                $month = \Carbon\Carbon::createFromFormat('!Y-m', $currentInvoice->billing_month);
                $billingPeriod = $month->translatedFormat('d M') . ' – ' . $month->endOfMonth()->translatedFormat('d M, Y');
            }

            $timelineInvoices = (clone $customerInvoices)
                ->where('status', '!=', 'cancelled')
                ->latest('issue_date')->latest('id')
                ->limit(4)->with('payments:id,invoice_id,amount,status')->get()->reverse()->values();

            $recentPayments = TenantCustomerPayment::query()->where('tenant_id', $tenant->id)
                ->where('customer_id', $account->customer_id)->latest('paid_at')->latest('id')->limit(3)->get();
            $gateways = array_filter($catalog->forTenant($tenant), fn ($gateway) => $gateway['enabled']);
        }

        return view('customer-portal.billing.invoices', compact('tenant', 'customer', 'invoices', 'filters', 'hasFilters', 'currentInvoice', 'billingPeriod', 'timelineInvoices', 'recentPayments', 'gateways'));
    }

    public function showInvoice(Tenant $tenant, TenantCustomerInvoice $invoice)
    {
        abort_unless((int) $invoice->tenant_id === (int) $tenant->id, 404);
        abort_unless((int) $invoice->customer_id === (int) Auth::guard('customer')->user()->customer_id, 404);

        return view('customer-portal.billing.show', compact('tenant', 'invoice'));
    }

    public function receipt(Request $request, Tenant $tenant, TenantCustomerInvoice $invoice)
    {
        abort_unless((int) $invoice->tenant_id === (int) $tenant->id, 404);
        abort_unless((int) $invoice->customer_id === (int) Auth::guard('customer')->user()->customer_id, 404);
        $invoice->load(['customer.package', 'customer.coverageZone', 'reseller', 'payments.collector']);
        $payment = $invoice->payments->first();
        if (! $payment) {
            $response = response()->view('tenant.resellers.customer_invoices_print', [
                'tenant' => $tenant,
                'reseller' => $invoice->reseller,
                'invoice' => $invoice,
                'currencySymbol' => $tenant->currency_symbol ?? '৳',
            ]);
        } else {
            $response = response()->view('tenant.finance.money_receipt', [
                'tenant' => $tenant,
                'invoice' => $invoice,
                'payment' => $payment,
                'defaultMode' => 'standard',
            ]);
        }
        if ($request->boolean('download')) {
            $docNo = $payment?->invoice_no ?: $invoice->invoice_no;
            $response->header('Content-Disposition', 'attachment; filename="receipt-' . $docNo . '.html"');
        }
        return $response->header('Cache-Control', 'no-store, private');
    }

    public function createPaymentIntent(Request $request, Tenant $tenant, TenantCustomerInvoice $invoice, CustomerPortalGatewayCatalog $catalog)
    {
        $account = Auth::guard('customer')->user();
        abort_unless((int) $invoice->tenant_id === (int) $tenant->id, 404);
        abort_unless((int) $invoice->customer_id === (int) $account->customer_id, 404);

        $data = $request->validate([
            'gateway' => ['required', Rule::in(['bkash', 'nagad', 'rocket', 'card', 'bangla_qr', 'sslcommerz', 'aamarpay', 'stripe'])],
        ]);
        abort_unless($catalog->enabledForTenant($tenant, $data['gateway']), 422, __('The selected payment gateway is unavailable for this tenant.'));
        $key = trim((string) $request->header('Idempotency-Key'));
        abort_if($key === '' || strlen($key) > 255, 422, 'A valid Idempotency-Key header is required.');

        $intent = DB::transaction(function () use ($tenant, $invoice, $account, $data, $key) {
            $lockedInvoice = TenantCustomerInvoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $lockedInvoice->tenant_id === (int) $tenant->id && (int) $lockedInvoice->customer_id === (int) $account->customer_id, 404);
            abort_if(in_array($lockedInvoice->status, ['paid', 'cancelled', 'non_payable'], true) || (float) $lockedInvoice->due_amount <= 0, 422, 'This invoice is not payable.');

            $existing = CustomerPaymentIntent::where('tenant_id', $tenant->id)->where('idempotency_key', $key)->lockForUpdate()->first();
            if ($existing) {
                abort_if((int) $existing->customer_id !== (int) $account->customer_id || (int) $existing->invoice_id !== (int) $lockedInvoice->id, 409, 'Idempotency key belongs to another payment request.');
                return $existing;
            }

            return CustomerPaymentIntent::create([
                'tenant_id' => $tenant->id,
                'customer_id' => $account->customer_id,
                'invoice_id' => $lockedInvoice->id,
                'idempotency_key' => $key,
                'amount' => $lockedInvoice->due_amount,
                'currency' => $tenant->currency_code ?? 'BDT',
                'gateway' => $data['gateway'],
                'status' => 'pending',
            ]);
        });

        return response()->json([
            'success' => true,
            'status' => $intent->status,
            'intent_id' => $intent->id,
            'amount' => $intent->amount,
            'currency' => $intent->currency,
            'checkout_url' => route('customer.portal.payment.checkout', ['intent' => $intent->id]),
            'message' => __('Redirecting to payment checkout...'),
        ], 201);
    }

    public function createAdvancePaymentIntent(Request $request, Tenant $tenant, CustomerPortalGatewayCatalog $catalog)
    {
        $account = Auth::guard('customer')->user();
        $data = $request->validate([
            'gateway' => ['required', Rule::in(['bkash', 'nagad', 'rocket', 'card', 'bangla_qr', 'sslcommerz', 'aamarpay', 'stripe'])],
            'months' => ['required', 'integer', 'in:1,2,3'],
        ]);
        abort_unless($catalog->enabledForTenant($tenant, $data['gateway']), 422, __('নির্বাচিত পেমেন্ট মাধ্যমটি বর্তমানে সক্রিয় নেই।'));

        $key = trim((string) $request->header('Idempotency-Key'));
        abort_if($key === '' || strlen($key) > 255, 422, 'A valid Idempotency-Key header is required.');

        $months = (int) $data['months'];

        $intent = DB::transaction(function () use ($tenant, $account, $data, $key, $months) {
            $existing = CustomerPaymentIntent::where('tenant_id', $tenant->id)->where('idempotency_key', $key)->lockForUpdate()->first();
            if ($existing) {
                abort_if((int) $existing->customer_id !== (int) $account->customer_id, 409, 'Idempotency key belongs to another payment request.');
                return $existing;
            }

            $hasDue = TenantCustomerInvoice::query()
                ->where('tenant_id', $tenant->id)
                ->where('customer_id', $account->customer_id)
                ->whereNotIn('status', ['paid', 'cancelled', 'non_payable'])
                ->where('due_amount', '>', 0)
                ->exists();
            abort_if($hasDue, 422, __('আপনার বকেয়া বিল রয়েছে। অনুগ্রহ করে আগে বকেয়া বিল পরিশোধ করুন।'));

            $customer = \App\Models\TenantCustomer::query()
                ->with('package:id,name,package_name,price')
                ->where('tenant_id', $tenant->id)
                ->whereKey($account->customer_id)
                ->lockForUpdate()
                ->firstOrFail();

            $monthlyBill = round((float) ($customer->monthly_bill ?: ($customer->package?->price ?? 0)), 2);
            abort_if($monthlyBill <= 0, 422, __('আপনার প্যাকেজের মাসিক বিল নির্ধারিত নেই। অনুগ্রহ করে সাপোর্টে যোগাযোগ করুন।'));

            $amount = round($monthlyBill * $months, 2);

            return CustomerPaymentIntent::create([
                'tenant_id' => $tenant->id,
                'customer_id' => $account->customer_id,
                'invoice_id' => null,
                'months' => $months,
                'idempotency_key' => $key,
                'amount' => $amount,
                'currency' => $tenant->currency_code ?? 'BDT',
                'gateway' => $data['gateway'],
                'status' => 'pending',
            ]);
        });

        return response()->json([
            'success' => true,
            'status' => $intent->status,
            'intent_id' => $intent->id,
            'amount' => $intent->amount,
            'currency' => $intent->currency,
            'checkout_url' => route('customer.portal.payment.checkout', ['intent' => $intent->id]),
            'message' => __('পেমেন্ট চেকআউটে নিয়ে যাওয়া হচ্ছে...'),
        ], 201);
    }

    public function checkoutIntent(Tenant $tenant, CustomerPaymentIntent $intent, CustomerPortalGatewayCatalog $catalog)
    {
        $account = Auth::guard('customer')->user();
        abort_unless((int) $intent->tenant_id === (int) $tenant->id && (int) $intent->customer_id === (int) $account->customer_id, 404);

        if ($intent->status === 'completed') {
            return redirect()->route('customer.portal.invoices')
                ->with('success', __('এই পেমেন্টটি ইতিমধ্যে সম্পন্ন হয়েছে।'));
        }

        $invoice = null;
        if ($intent->invoice_id) {
            $invoice = TenantCustomerInvoice::where('tenant_id', $tenant->id)
                ->where('customer_id', $account->customer_id)
                ->findOrFail($intent->invoice_id);

            if ($invoice->status === 'paid') {
                return redirect()->route('customer.portal.invoices')
                    ->with('success', __('This invoice is already paid.'));
            }
        }

        $customer = $account->customer()->with(['package', 'zone', 'reseller'])->first();
        $gateways = array_filter($catalog->forTenant($tenant), fn ($gw) => ! empty($gw['enabled']));
        $gatewayInfo = $gateways[$intent->gateway] ?? ['name' => strtoupper($intent->gateway), 'logo_url' => null];
        $isAdvance = $invoice === null;
        $advanceMonths = max(1, (int) ($intent->months ?? 1));

        return view('customer-portal.billing.checkout', compact('tenant', 'customer', 'intent', 'invoice', 'gatewayInfo', 'gateways', 'isAdvance', 'advanceMonths'));
    }

    public function confirmIntent(Request $request, Tenant $tenant, CustomerPaymentIntent $intent)
    {
        $account = Auth::guard('customer')->user();
        abort_unless((int) $intent->tenant_id === (int) $tenant->id && (int) $intent->customer_id === (int) $account->customer_id, 404);

        $data = $request->validate([
            'gateway' => ['nullable', Rule::in(['bkash', 'nagad', 'rocket', 'card', 'bangla_qr', 'sslcommerz', 'aamarpay', 'stripe'])],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
        ]);

        if ($intent->status === 'completed') {
            return redirect()->route('customer.portal.invoices')
                ->with('success', __('এই পেমেন্টটি ইতিমধ্যে সম্পন্ন হয়েছে।'));
        }

        $chosenGateway = ! empty($data['gateway']) ? $data['gateway'] : $intent->gateway;
        $invoice = null;
        if ($intent->invoice_id) {
            $invoice = TenantCustomerInvoice::where('tenant_id', $tenant->id)
                ->where('customer_id', $account->customer_id)
                ->findOrFail($intent->invoice_id);

            if ($invoice->status === 'paid') {
                return redirect()->route('customer.portal.invoices')
                    ->with('success', __('This invoice is already paid.'));
            }
        }

        if ($chosenGateway === 'bkash') {
            $intent->update(['gateway' => 'bkash']);
            $callbackUrl = route('customer.portal.payment.callback', ['intent' => $intent->id]);
            $bkash = new \App\Services\Payment\BkashPaymentService($tenant->id);
            $merchantInvoiceNo = $invoice ? $invoice->invoice_no : ('ADV-' . $intent->id);
            $session = $bkash->createGenericCheckoutSession((float) $intent->amount, $merchantInvoiceNo, $callbackUrl, $invoice ? 'CUS' : 'ADV');

            $redirectUrl = $session['redirect_url'] ?? $session['bkash_url'] ?? null;
            if (! empty($session['success']) && ! empty($redirectUrl)) {
                return redirect()->away($redirectUrl);
            }

            return back()->with('error', $session['message'] ?? __('Unable to initiate bKash payment right now.'));
        }

        return back()->with('error', __('Online checkout for :gateway is not configured yet.', ['gateway' => strtoupper($chosenGateway)]));
    }

    public function paymentCallback(Request $request, Tenant $tenant, CustomerPaymentIntent $intent, \App\Services\Billing\CustomerPaymentService $paymentService)
    {
        $account = Auth::guard('customer')->user();
        abort_unless((int) $intent->tenant_id === (int) $tenant->id && (int) $intent->customer_id === (int) $account->customer_id, 404);

        if ($intent->status === 'completed') {
            return redirect()->route('customer.portal.invoices')
                ->with('success', __('This invoice is already paid.'));
        }

        $status = strtolower((string) $request->query('status', ''));
        $paymentId = trim((string) $request->query('paymentID', ''));

        if ($status !== 'success' || $paymentId === '') {
            return redirect()->route('customer.portal.payment.checkout', ['intent' => $intent->id])
                ->with('error', __('Payment was cancelled or not completed.'));
        }

        $bkash = new \App\Services\Payment\BkashPaymentService($tenant->id);
        $exec = $bkash->executeTokenizedPayment($paymentId);

        if (empty($exec['success'])) {
            return redirect()->route('customer.portal.payment.checkout', ['intent' => $intent->id])
                ->with('error', $exec['message'] ?? __('Payment verification failed.'));
        }

        $executedAmount = (float) ($exec['amount'] ?? 0);
        if ($executedAmount > 0 && abs($executedAmount - (float) $intent->amount) > 0.01) {
            return redirect()->route('customer.portal.payment.checkout', ['intent' => $intent->id])
                ->with('error', __('Payment amount mismatch detected.'));
        }

        $txId = (string) ($exec['trx_id'] ?? $paymentId);
        $invoiceId = (int) ($intent->invoice_id ?? 0);

        if ($invoiceId <= 0) {
            $invoiceId = DB::transaction(function () use ($tenant, $intent): int {
                $lockedIntent = CustomerPaymentIntent::whereKey($intent->id)->lockForUpdate()->firstOrFail();
                if ($lockedIntent->invoice_id) {
                    return (int) $lockedIntent->invoice_id;
                }

                $months = max(1, min(12, (int) ($lockedIntent->months ?? 1)));
                $customer = \App\Models\TenantCustomer::query()
                    ->with('package:id,name,package_name,price')
                    ->where('tenant_id', $tenant->id)
                    ->whereKey((int) $lockedIntent->customer_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $amount = round((float) $lockedIntent->amount, 2);
                $baseDate = ($customer->expiry_date && $customer->expiry_date->isFuture())
                    ? $customer->expiry_date->copy()->addDay()->startOfDay()
                    : now($tenant->timezone ?: config('app.timezone'))->startOfDay();
                $endDate = $baseDate->copy()->addMonthsNoOverflow($months)->subDay();
                $billingMonth = $baseDate->format('Y-m');

                $invoice = TenantCustomerInvoice::create([
                    'tenant_id' => $tenant->id,
                    'reseller_id' => $customer->reseller_id,
                    'customer_id' => $customer->id,
                    'invoice_no' => TenantCustomerInvoice::generateInvoiceNo($tenant->id, $billingMonth),
                    'billing_month' => $billingMonth,
                    'cycle_key' => 'advance-period:' . $baseDate->toDateString() . ':' . $endDate->toDateString(),
                    'service_period_start' => $baseDate->toDateString(),
                    'service_period_end' => $endDate->toDateString(),
                    'invoice_type' => 'advance',
                    'package_id' => $customer->package_id,
                    'package_name' => $customer->package?->package_name ?: ($customer->package?->name ?? 'Internet Package'),
                    'amount' => $amount,
                    'discount' => 0,
                    'vat_tax' => 0,
                    'total_payable' => $amount,
                    'total_amount' => $amount,
                    'paid_amount' => 0,
                    'due_amount' => $amount,
                    'issue_date' => now($tenant->timezone ?: config('app.timezone'))->toDateString(),
                    'due_date' => $baseDate->toDateString(),
                    'status' => 'unpaid',
                    'auto_generated' => false,
                    'notes' => "Customer portal advance recharge ({$months} month(s)).",
                    'created_by' => null,
                ]);

                $lockedIntent->update(['invoice_id' => $invoice->id]);

                return (int) $invoice->id;
            });
        }

        $gatewayPayload = is_array($exec['data'] ?? null) ? $exec['data'] : null;
        $payerAccount = null;
        if ($gatewayPayload) {
            foreach (['customerMsisdn', 'payerAccount', 'payerReference'] as $payerKey) {
                $candidate = trim((string) ($gatewayPayload[$payerKey] ?? ''));
                if ($candidate !== '') {
                    $payerAccount = $candidate;
                    break;
                }
            }
        }

        $settled = $paymentService->settleOnlinePayment(
            tenant: $tenant,
            invoiceId: $invoiceId,
            requestedAmount: (float) $intent->amount,
            gateway: (string) $intent->gateway,
            trxId: $txId,
            requestKey: 'intent:' . $intent->id,
            request: $request,
            afterInvoiceLocked: function () use ($intent): bool {
                $lockedIntent = CustomerPaymentIntent::whereKey($intent->id)->lockForUpdate()->firstOrFail();
                if ($lockedIntent->status === 'completed') {
                    return true;
                }
                $lockedIntent->update(['status' => 'completed']);

                return false;
            },
            payerAccount: $payerAccount,
            gatewayPayload: $gatewayPayload,
        );

        return redirect()
            ->route('customer.portal.invoices')
            ->with('success', __('Payment completed successfully for Invoice #:no.', ['no' => $settled['invoice']->invoice_no]));
    }
}
