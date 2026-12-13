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
        $customer = $account->customer()->first();
        $currentInvoice = null;
        $billingPeriod = null;
        $recentPayments = collect();
        $timelineInvoices = collect();
        $gateways = [];

        if (! $hasFilters) {
            $currentInvoice = (clone $customerInvoices)
                ->whereNotIn('status', ['paid', 'cancelled'])->where('due_amount', '>', 0)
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
            abort_if(in_array($lockedInvoice->status, ['paid', 'cancelled'], true) || (float) $lockedInvoice->due_amount <= 0, 422, 'This invoice is not payable.');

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
            'checkout_url' => route('customer.portal.payment.checkout', ['tenant' => $tenant->slug, 'intent' => $intent->id]),
            'message' => __('Redirecting to payment checkout...'),
        ], 201);
    }

    public function checkoutIntent(Tenant $tenant, CustomerPaymentIntent $intent, CustomerPortalGatewayCatalog $catalog)
    {
        $account = Auth::guard('customer')->user();
        abort_unless((int) $intent->tenant_id === (int) $tenant->id && (int) $intent->customer_id === (int) $account->customer_id, 404);

        $invoice = TenantCustomerInvoice::where('tenant_id', $tenant->id)
            ->where('customer_id', $account->customer_id)
            ->findOrFail($intent->invoice_id);

        if ($intent->status === 'completed' || $invoice->status === 'paid') {
            return redirect()->route('customer.portal.invoices', ['tenant' => $tenant->slug])
                ->with('success', __('This invoice is already paid.'));
        }

        $customer = $account->customer()->with(['package', 'zone', 'reseller'])->first();
        $gateways = array_filter($catalog->forTenant($tenant), fn ($gw) => ! empty($gw['enabled']));
        $gatewayInfo = $gateways[$intent->gateway] ?? ['name' => strtoupper($intent->gateway), 'logo_url' => null];

        return view('customer-portal.billing.checkout', compact('tenant', 'customer', 'intent', 'invoice', 'gatewayInfo', 'gateways'));
    }

    public function confirmIntent(Request $request, Tenant $tenant, CustomerPaymentIntent $intent)
    {
        $account = Auth::guard('customer')->user();
        abort_unless((int) $intent->tenant_id === (int) $tenant->id && (int) $intent->customer_id === (int) $account->customer_id, 404);

        $data = $request->validate([
            'gateway' => ['nullable', Rule::in(['bkash', 'nagad', 'rocket', 'card', 'bangla_qr', 'sslcommerz', 'aamarpay', 'stripe'])],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $chosenGateway = ! empty($data['gateway']) ? $data['gateway'] : $intent->gateway;
        $invoice = TenantCustomerInvoice::where('tenant_id', $tenant->id)
            ->where('customer_id', $account->customer_id)
            ->findOrFail($intent->invoice_id);

        if ($intent->status === 'completed' || $invoice->status === 'paid') {
            return redirect()->route('customer.portal.invoices', ['tenant' => $tenant->slug])
                ->with('success', __('This invoice is already paid.'));
        }

        if ($chosenGateway === 'bkash') {
            $intent->update(['gateway' => 'bkash']);
            $callbackUrl = route('customer.portal.payment.callback', ['tenant' => $tenant->slug, 'intent' => $intent->id]);
            $bkash = new \App\Services\Payment\BkashPaymentService($tenant->id);
            $session = $bkash->createGenericCheckoutSession((float) $intent->amount, $invoice->invoice_no, $callbackUrl, 'CUS');

            $redirectUrl = $session['redirect_url'] ?? $session['bkash_url'] ?? null;
            if (! empty($session['success']) && ! empty($redirectUrl)) {
                return redirect()->away($redirectUrl);
            }

            return back()->with('error', $session['message'] ?? __('Unable to initiate bKash payment right now.'));
        }

        return back()->with('error', __('Online checkout for :gateway is not configured yet.', ['gateway' => strtoupper($chosenGateway)]));
    }

    public function paymentCallback(Request $request, Tenant $tenant, CustomerPaymentIntent $intent)
    {
        $account = Auth::guard('customer')->user();
        abort_unless((int) $intent->tenant_id === (int) $tenant->id && (int) $intent->customer_id === (int) $account->customer_id, 404);

        if ($intent->status === 'completed') {
            return redirect()->route('customer.portal.invoices', ['tenant' => $tenant->slug])
                ->with('success', __('This invoice is already paid.'));
        }

        $status = strtolower((string) $request->query('status', ''));
        $paymentId = trim((string) $request->query('paymentID', ''));

        if ($status !== 'success' || $paymentId === '') {
            return redirect()->route('customer.portal.payment.checkout', ['tenant' => $tenant->slug, 'intent' => $intent->id])
                ->with('error', __('Payment was cancelled or not completed.'));
        }

        $bkash = new \App\Services\Payment\BkashPaymentService($tenant->id);
        $exec = $bkash->executeTokenizedPayment($paymentId);

        if (empty($exec['success'])) {
            return redirect()->route('customer.portal.payment.checkout', ['tenant' => $tenant->slug, 'intent' => $intent->id])
                ->with('error', $exec['message'] ?? __('Payment verification failed.'));
        }

        $txId = (string) ($exec['trx_id'] ?? $paymentId);

        $invoice = DB::transaction(function () use ($tenant, $intent, $account, $txId) {
            $lockedIntent = CustomerPaymentIntent::whereKey($intent->id)->lockForUpdate()->firstOrFail();
            $lockedInvoice = TenantCustomerInvoice::whereKey($lockedIntent->invoice_id)->lockForUpdate()->firstOrFail();

            if ($lockedIntent->status === 'completed' || $lockedInvoice->status === 'paid') {
                return $lockedInvoice;
            }

            $payAmount = min((float) $lockedIntent->amount, (float) $lockedInvoice->due_amount);
            if ($payAmount > 0) {
                $customer = $account->customer()->lockForUpdate()->first();
                $commissionSplit = \App\Services\Billing\CustomerPaymentService::computeCommissionSplit($tenant, $customer, $payAmount);

                $payment = TenantCustomerPayment::create([
                    'tenant_id' => $tenant->id,
                    'customer_id' => $account->customer_id,
                    'reseller_id' => $customer?->reseller_id,
                    'invoice_id' => $lockedInvoice->id,
                    'invoice_no' => TenantCustomerPayment::generateInvoiceNo($tenant->id),
                    'amount' => $payAmount,
                    'commission_rate' => $commissionSplit['commission_rate'],
                    'reseller_commission' => $commissionSplit['reseller_commission'],
                    'isp_net_amount' => $commissionSplit['isp_net_amount'],
                    'payment_method' => $lockedIntent->gateway,
                    'transaction_id' => $txId,
                    'status' => 'completed',
                    'paid_at' => now(),
                ]);

                $newPaid = (float) ($lockedInvoice->paid_amount ?? 0) + $payAmount;
                $newDue = max(0, (float) $lockedInvoice->due_amount - $payAmount);

                $lockedInvoice->update([
                    'paid_amount' => $newPaid,
                    'reseller_commission' => round((float) ($lockedInvoice->reseller_commission ?? 0) + $commissionSplit['reseller_commission'], 2),
                    'isp_net_amount' => round((float) ($lockedInvoice->isp_net_amount ?? 0) + $commissionSplit['isp_net_amount'], 2),
                    'due_amount' => $newDue,
                    'status' => $newDue <= 0 ? 'paid' : 'partially_paid',
                    'paid_at' => $newDue <= 0 ? now() : $lockedInvoice->paid_at,
                ]);

                if ($customer) {
                    $customerUpdates = [
                        'due_amount' => max(0, (float) ($customer->due_amount ?? 0) - $payAmount),
                    ];
                    if ($newDue <= 0 && in_array($customer->status, ['due', 'suspended', 'expired'], true)) {
                        $customerUpdates['status'] = 'active';
                    }
                    if ($newDue <= 0 && (! $customer->expiry_date || $customer->expiry_date->isPast())) {
                        $customerUpdates['expiry_date'] = now()->addMonth()->toDateString();
                    }
                    $customer->update($customerUpdates);

                    if (! empty($customer->reseller_id)) {
                        $reseller = \App\Models\TenantReseller::where('tenant_id', $tenant->id)
                            ->lockForUpdate()
                            ->find($customer->reseller_id);

                        if ($reseller) {
                            $vatPolicy = $reseller->vatPolicyFor($tenant, $customer);
                            $breakdown = $reseller->calculateCommissionBreakdown($payAmount, $vatPolicy['excluded'], $vatPolicy['vat_rate']);
                            $commission = round((float) ($breakdown['commission_amount'] ?? 0), 2);

                            if ($commission > 0) {
                                $balanceBefore = (float) ($reseller->wallet_balance ?? 0);
                                $balanceAfter = round($balanceBefore + $commission, 2);
                                $reseller->update(['wallet_balance' => $balanceAfter]);

                                \App\Models\TenantResellerWalletTransaction::create([
                                    'tenant_id' => $tenant->id,
                                    'reseller_id' => $reseller->id,
                                    'type' => 'credit',
                                    'amount' => $commission,
                                    'balance_before' => $balanceBefore,
                                    'balance_after' => $balanceAfter,
                                    'reference_type' => TenantCustomerPayment::class,
                                    'reference_id' => $payment->id,
                                    'description' => 'Online payment commission for Invoice #' . $lockedInvoice->invoice_no,
                                ]);
                            }
                        }
                    }
                }
            }

            $lockedIntent->update(['status' => 'completed']);

            return $lockedInvoice;
        });

        return redirect()
            ->route('customer.portal.invoices', ['tenant' => $tenant->slug])
            ->with('success', __('Payment completed successfully for Invoice #:no.', ['no' => $invoice->invoice_no]));
    }
}
