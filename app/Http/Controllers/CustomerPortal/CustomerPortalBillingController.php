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
                ->limit(4)->get()->reverse()->values();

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
        $invoice->load(['customer', 'payments']);
        $response = response()->view('customer-portal.billing.receipt', compact('tenant', 'invoice'));
        if ($request->boolean('download')) {
            $response->header('Content-Disposition', 'attachment; filename="invoice-' . $invoice->invoice_no . '.html"');
        }
        return $response->header('Cache-Control', 'no-store, private');
    }

    public function createPaymentIntent(Request $request, Tenant $tenant, TenantCustomerInvoice $invoice, CustomerPortalGatewayCatalog $catalog)
    {
        $account = Auth::guard('customer')->user();
        abort_unless((int) $invoice->tenant_id === (int) $tenant->id, 404);
        abort_unless((int) $invoice->customer_id === (int) $account->customer_id, 404);

        $data = $request->validate([
            'gateway' => ['required', Rule::in(['bkash', 'nagad', 'sslcommerz', 'aamarpay', 'stripe'])],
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
            'message' => 'Payment intent created. Gateway checkout will be connected in the payment adapter phase.',
        ], 201);
    }
}
