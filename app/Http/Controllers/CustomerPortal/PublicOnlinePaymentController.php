<?php

namespace App\Http\Controllers\CustomerPortal;

use App\Http\Controllers\Controller;
use App\Models\CustomerPaymentIntent;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\TenantInternetPackage;
use App\Services\Billing\CustomerPaymentService;
use App\Services\Payment\BkashPaymentService;
use App\Services\Payment\CustomerPortalGatewayCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicOnlinePaymentController extends Controller
{
    public function index(Request $request, CustomerPortalGatewayCatalog $catalog, ?Tenant $tenant = null): View
    {
        $tenant = $this->resolveTenant($request, $tenant);
        $gateways = array_values(array_filter(
            $this->formatGateways($catalog->forTenant($tenant)),
            fn (array $gw): bool => $gw['enabled']
        ));

        $packages = TenantInternetPackage::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderBy('price')
            ->get(['id', 'name', 'package_name', 'download_speed', 'upload_speed', 'price']);

        return view('customer-portal.public-payment.index', [
            'tenant' => $tenant,
            'gateways' => $gateways,
            'packages' => $packages,
            'isSlugRoute' => $request->route('tenant') !== null,
        ]);
    }

    public function lookup(Request $request, CustomerPortalGatewayCatalog $catalog, ?Tenant $tenant = null): JsonResponse
    {
        $tenant = $this->resolveTenant($request, $tenant);
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:100'],
        ]);

        $raw = trim($data['identifier']);
        $customer = $this->findCustomerForLookup($tenant, $raw);

        if (! $customer) {
            return response()->json([
                'success' => false,
                'message' => __('No customer found with this ID, Username, Mobile, or Invoice No.'),
            ], 404);
        }

        $invoices = TenantCustomerInvoice::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->where('due_amount', '>', 0)
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->latest('id')
            ->get()
            ->map(function (TenantCustomerInvoice $inv) use ($tenant): array {
                $symbol = $tenant->currency_symbol ?? '৳';

                return [
                    'id' => $inv->id,
                    'invoice_no' => $inv->invoice_no,
                    'billing_month' => $inv->billing_month ?: '—',
                    'due_date' => $inv->due_date?->format('d M Y') ?? '—',
                    'due_amount' => round((float) $inv->due_amount, 2),
                    'formatted_due' => $symbol . number_format((float) $inv->due_amount, 2),
                    'status' => ucfirst(str_replace('_', ' ', (string) $inv->status)),
                ];
            })
            ->values();

        $gateways = array_values(array_filter(
            $this->formatGateways($catalog->forTenant($tenant)),
            fn (array $gw): bool => $gw['enabled']
        ));

        return response()->json([
            'success' => true,
            'customer' => [
                'id' => $customer->id,
                'customer_id' => $customer->customer_id,
                'masked_name' => $this->maskName((string) $customer->name),
                'masked_phone' => $this->maskPhone((string) $customer->phone),
                'package_name' => $customer->package?->name ?? '—',
                'status' => ucfirst((string) $customer->status),
            ],
            'invoices' => $invoices,
            'gateways' => $gateways,
        ]);
    }

    public function checkout(Request $request, CustomerPortalGatewayCatalog $catalog, ?Tenant $tenant = null): RedirectResponse
    {
        $tenant = $this->resolveTenant($request, $tenant);
        $isSlugRoute = $request->route('tenant') !== null;

        $data = $request->validate([
            'customer_id' => ['required', 'integer'],
            'invoice_id' => ['required', 'integer'],
            'gateway' => ['required', Rule::in(['bkash', 'nagad', 'rocket', 'card', 'bank_qr', 'sslcommerz', 'aamarpay', 'stripe'])],
            'idempotency_key' => ['required', 'string', 'max:255'],
        ]);

        if (! $catalog->enabledForTenant($tenant, $data['gateway'])) {
            return back()->with('error', __('The selected payment gateway is unavailable for this ISP.'));
        }

        $intent = DB::transaction(function () use ($tenant, $data): CustomerPaymentIntent {
            $invoice = TenantCustomerInvoice::query()
                ->where('tenant_id', $tenant->id)
                ->where('customer_id', (int) $data['customer_id'])
                ->whereKey((int) $data['invoice_id'])
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                in_array($invoice->status, ['paid', 'cancelled'], true) || (float) $invoice->due_amount <= 0,
                422,
                __('This invoice is already paid or unavailable for payment.')
            );

            $existing = CustomerPaymentIntent::query()
                ->where('tenant_id', $tenant->id)
                ->where('idempotency_key', $data['idempotency_key'])
                ->lockForUpdate()
                ->first();

            if ($existing) {
                abort_if(
                    (int) $existing->customer_id !== (int) $invoice->customer_id
                    || (int) $existing->invoice_id !== (int) $invoice->id,
                    409,
                    __('Duplicate payment request conflict.')
                );

                return $existing;
            }

            return CustomerPaymentIntent::create([
                'tenant_id' => $tenant->id,
                'customer_id' => $invoice->customer_id,
                'invoice_id' => $invoice->id,
                'idempotency_key' => $data['idempotency_key'],
                'amount' => $invoice->due_amount,
                'currency' => $tenant->currency_code ?? 'BDT',
                'gateway' => $data['gateway'],
                'status' => 'pending',
            ]);
        });

        $invoice = TenantCustomerInvoice::where('tenant_id', $tenant->id)->findOrFail($intent->invoice_id);

        if ($data['gateway'] === 'bkash') {
            $callbackUrl = $isSlugRoute
                ? route('public.payment.slug.callback', ['tenant' => $tenant->slug, 'intent' => $intent->id])
                : route('public.payment.callback', ['intent' => $intent->id]);

            $bkash = new BkashPaymentService($tenant->id);
            $session = $bkash->createGenericCheckoutSession((float) $intent->amount, $invoice->invoice_no, $callbackUrl, 'CUS');
            $redirectUrl = $session['redirect_url'] ?? $session['bkash_url'] ?? null;

            if (! empty($session['success']) && ! empty($redirectUrl)) {
                return redirect()->away($redirectUrl);
            }

            return back()->with('error', $session['message'] ?? __('Unable to initiate bKash payment right now.'));
        }

        return back()->with('error', __('Online checkout for :gateway is not configured yet.', ['gateway' => strtoupper($data['gateway'])]));
    }

    public function callback(Request $request, CustomerPaymentService $paymentService, ?Tenant $tenant = null, ?CustomerPaymentIntent $intent = null): RedirectResponse
    {
        // Route parameters may bind ($tenant, $intent) or ($intent) depending on host vs slug route.
        if ($intent === null && $request->route('intent') instanceof CustomerPaymentIntent) {
            $intent = $request->route('intent');
        }
        $tenant = $this->resolveTenant($request, $tenant);
        $isSlugRoute = $request->route('tenant') !== null;
        $indexUrl = $isSlugRoute
            ? route('public.payment.slug.index', ['tenant' => $tenant->slug])
            : route('public.payment.index');

        abort_unless($intent && (int) $intent->tenant_id === (int) $tenant->id, 404);

        if ($intent->status === 'completed') {
            $existingPayment = TenantCustomerPayment::where('tenant_id', $tenant->id)
                ->where('invoice_id', $intent->invoice_id)
                ->where('status', 'completed')
                ->latest('id')
                ->first();

            if ($existingPayment) {
                return redirect()->to($this->signedReceiptUrl($tenant, $existingPayment, $isSlugRoute));
            }

            return redirect()->to($indexUrl)->with('success', __('This invoice is already paid.'));
        }

        $status = strtolower((string) $request->query('status', ''));
        $paymentId = trim((string) $request->query('paymentID', ''));

        if ($status !== 'success' || $paymentId === '') {
            return redirect()->to($indexUrl)->with('error', __('Payment was cancelled or not completed.'));
        }

        $bkash = new BkashPaymentService($tenant->id);
        $exec = $bkash->executeTokenizedPayment($paymentId);

        if (empty($exec['success'])) {
            return redirect()->to($indexUrl)->with('error', $exec['message'] ?? __('Payment verification failed.'));
        }

        $executedAmount = (float) ($exec['amount'] ?? 0);
        if ($executedAmount > 0 && abs($executedAmount - (float) $intent->amount) > 0.01) {
            return redirect()->to($indexUrl)->with('error', __('Payment amount mismatch detected.'));
        }

        $txId = (string) ($exec['trx_id'] ?? $paymentId);

        $settled = $paymentService->settleOnlinePayment(
            tenant: $tenant,
            invoiceId: (int) $intent->invoice_id,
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
        );

        if ($settled['payment']) {
            return redirect()->to($this->signedReceiptUrl($tenant, $settled['payment'], $isSlugRoute))
                ->with('success', __('Payment completed successfully for Invoice #:no.', ['no' => $settled['invoice']->invoice_no]));
        }

        return redirect()->to($indexUrl)
            ->with('success', __('Payment completed successfully for Invoice #:no.', ['no' => $settled['invoice']->invoice_no]));
    }

    public function receipt(Request $request, ?Tenant $tenant = null, ?TenantCustomerPayment $payment = null): View
    {
        if ($payment === null && $request->route('payment') instanceof TenantCustomerPayment) {
            $payment = $request->route('payment');
        }
        $tenant = $this->resolveTenant($request, $tenant);
        abort_unless($payment && (int) $payment->tenant_id === (int) $tenant->id, 404);

        $payment->load(['invoice', 'customer.package']);

        return view('customer-portal.public-payment.receipt', [
            'tenant' => $tenant,
            'payment' => $payment,
            'isSlugRoute' => $request->route('tenant') !== null,
        ]);
    }

    private function resolveTenant(Request $request, ?Tenant $routeTenant = null): Tenant
    {
        $tenant = $routeTenant ?: $request->attributes->get('resolved_tenant');

        if (! $tenant instanceof Tenant) {
            $host = Str::lower(trim((string) $request->getHost()));
            $baseHost = Str::lower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

            if ($host !== '' && ($host === $baseHost || $host === 'www.' . $baseHost)) {
                $activeTenants = Tenant::query()->where('status', 'active')->limit(2)->get();
                if ($activeTenants->count() === 1) {
                    $tenant = $activeTenants->first();
                }
            }
        }

        abort_unless($tenant instanceof Tenant && $tenant->status === 'active', 404);

        return $tenant;
    }

    private function findCustomerForLookup(Tenant $tenant, string $identifier): ?TenantCustomer
    {
        $invoiceMatch = TenantCustomerInvoice::query()
            ->where('tenant_id', $tenant->id)
            ->where('invoice_no', $identifier)
            ->first();

        if ($invoiceMatch) {
            return TenantCustomer::query()
                ->with('package:id,name')
                ->where('tenant_id', $tenant->id)
                ->where('status', '!=', 'archived')
                ->find($invoiceMatch->customer_id);
        }

        $digits = preg_replace('/\D+/', '', $identifier) ?? '';
        $bdLocalPhone = null;
        if (strlen($digits) === 13 && str_starts_with($digits, '880')) {
            $bdLocalPhone = '0' . substr($digits, 3);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            $bdLocalPhone = '0' . $digits;
        }

        return TenantCustomer::query()
            ->with('package:id,name')
            ->where('tenant_id', $tenant->id)
            ->where('status', '!=', 'archived')
            ->where(function ($query) use ($identifier, $bdLocalPhone): void {
                $query->where('customer_id', $identifier)
                    ->orWhere('username', $identifier)
                    ->orWhere('phone', $identifier);

                if ($bdLocalPhone !== null) {
                    $query->orWhere('phone', $bdLocalPhone);
                }
            })
            ->first();
    }

    /**
     * @param  array<string, array{name:string, enabled:bool, adapter:bool, logo_url:?string}>  $catalog
     * @return array<int, array{slug:string, name:string, enabled:bool, adapter:bool, logo_url:?string}>
     */
    private function formatGateways(array $catalog): array
    {
        $items = [];
        foreach ($catalog as $slug => $gw) {
            $items[] = [
                'slug' => $slug,
                'name' => $gw['name'],
                'enabled' => (bool) $gw['enabled'],
                'adapter' => (bool) $gw['adapter'],
                'logo_url' => $gw['logo_url'] ?? null,
            ];
        }

        return $items;
    }

    private function signedReceiptUrl(Tenant $tenant, TenantCustomerPayment $payment, bool $isSlugRoute): string
    {
        if ($isSlugRoute) {
            return URL::signedRoute('public.payment.slug.receipt', [
                'tenant' => $tenant->slug,
                'payment' => $payment->id,
            ], absolute: false);
        }

        return URL::signedRoute('public.payment.receipt', [
            'payment' => $payment->id,
        ], absolute: false);
    }

    private function maskName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $masked = array_map(function (string $part): string {
            $len = mb_strlen($part);
            if ($len <= 2) {
                return mb_substr($part, 0, 1) . '*';
            }

            return mb_substr($part, 0, 2) . str_repeat('*', min(4, $len - 2)) . mb_substr($part, -1);
        }, array_filter($parts));

        return implode(' ', $masked) ?: '—';
    }

    private function maskPhone(string $phone): string
    {
        $clean = trim($phone);
        if ($clean === '') {
            return '—';
        }
        $len = strlen($clean);
        if ($len <= 6) {
            return substr($clean, 0, 2) . '***';
        }

        return substr($clean, 0, 3) . str_repeat('*', $len - 6) . substr($clean, -3);
    }
}
