<?php

namespace App\Http\Controllers\TenantPortal;

use App\Http\Controllers\Controller;
use App\Models\CustomerPaymentIntent;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\TenantInternetPackage;
use App\Models\Setting;
use App\Services\Billing\CustomerPaymentService;
use App\Services\Payment\BkashPaymentService;
use App\Services\Payment\CustomerPortalGatewayCatalog;
use App\Services\SmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

        return view('tenant-portal.payment-online', [
            'tenant' => $tenant,
            'gateways' => $gateways,
            'packages' => $packages,
            'isSlugRoute' => $request->route('tenant') !== null,
        ]);
    }

    public function lookup(Request $request, ?Tenant $tenant = null): JsonResponse
    {
        $tenant = $this->resolveTenant($request, $tenant);
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:100'],
        ]);

        $ip = sha1((string) ($request->ip() ?? '0.0.0.0'));
        $notFoundKey = "pub_pay_nf_ip:{$tenant->id}:{$ip}";
        if ((int) Cache::get($notFoundKey, 0) >= 10) {
            return response()->json([
                'success' => false,
                'message' => __('অনেকবার ভুল তথ্য দিয়ে চেষ্টা করা হয়েছে। অনুগ্রহ করে ১৫ মিনিট পর আবার চেষ্টা করুন।'),
            ], 429);
        }

        $ipOtpKey = "pub_pay_otp_ip:{$tenant->id}:{$ip}";
        if ((int) Cache::get($ipOtpKey, 0) >= 8) {
            return response()->json([
                'success' => false,
                'message' => __('OTP পাঠানোর সীমা অতিক্রম করেছে। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।'),
            ], 429);
        }

        $raw = trim($data['identifier']);
        $customer = $this->findCustomerForLookup($tenant, $raw);

        if (! $customer) {
            $nfCount = (int) Cache::get($notFoundKey, 0) + 1;
            Cache::put($notFoundKey, $nfCount, now()->addMinutes(15));

            return response()->json([
                'success' => false,
                'message' => __('এই গ্রাহক আইডি বা মোবাইল নম্বরে কোনো অ্যাকাউন্ট পাওয়া যায়নি।'),
            ], 404);
        }

        if (! filter_var(Setting::get('public_payment_otp_enabled', true, $tenant->id), FILTER_VALIDATE_BOOLEAN)) {
            return $this->publicLookupWithoutOtp($tenant, $customer, app(CustomerPortalGatewayCatalog::class));
        }

        if (trim((string) $customer->phone) === '') {
            return response()->json([
                'success' => false,
                'message' => __('এই অ্যাকাউন্টের সাথে কোনো মোবাইল নম্বর যুক্ত নেই। অনুগ্রহ করে সাপোর্টে যোগাযোগ করুন।'),
            ], 422);
        }

        $cooldownKey = "pub_pay_otp_cd:{$tenant->id}:{$customer->id}";
        $cooldownUntil = (int) Cache::get($cooldownKey, 0);
        if ($cooldownUntil > time()) {
            $wait = $cooldownUntil - time();

            return response()->json([
                'success' => false,
                'retry_after' => $wait,
                'message' => __('পুনরায় OTP পাঠাতে অনুগ্রহ করে :sec সেকেন্ড অপেক্ষা করুন।', ['sec' => $wait]),
            ], 429);
        }

        $customerCapKey = "pub_pay_otp_cnt:{$tenant->id}:{$customer->id}";
        if ((int) Cache::get($customerCapKey, 0) >= 3) {
            return response()->json([
                'success' => false,
                'message' => __('এই অ্যাকাউন্টে একাধিক OTP পাঠানো হয়েছে। অনুগ্রহ করে ৩০ মিনিট পর আবার চেষ্টা করুন।'),
            ], 429);
        }

        $otp = (string) random_int(100000, 999999);
        $otpToken = Str::random(40);
        $brandName = $tenant->company_name ?: $tenant->name;
        $message = "Your {$brandName} OTP is {$otp}";

        $smsResult = SmsService::send($customer->phone, $message, tenantId: $tenant->id);
        $smsStatus = (string) ($smsResult['status'] ?? '');

        // If tenant has an active SMS-enabled subscription whose next billing cycle starts in the future,
        // allow verification OTP dispatch without blocking on future cycle dates.
        if (
            empty($smsResult['success'])
            && $smsStatus === 'blocked'
            && $tenant->platform_sms_enabled
            && in_array($tenant->activeSubscription?->status, ['active', 'trial'], true)
            && (int) ($tenant->plan?->sms_parts_per_cycle ?? 0) > 0
        ) {
            $smsResult = SmsService::send($customer->phone, $message, platform: true);
            $smsStatus = (string) ($smsResult['status'] ?? '');
        }

        if (empty($smsResult['success']) && $smsStatus !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => __('OTP SMS পাঠানো যায়নি। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।'),
            ], 503);
        }

        $cooldownSeconds = 90;
        Cache::put("pub_pay_otp:{$tenant->id}:{$otpToken}", [
            'customer_id' => $customer->id,
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
        ], now()->addMinutes(5));
        Cache::put($cooldownKey, time() + $cooldownSeconds, now()->addSeconds($cooldownSeconds));
        Cache::put($customerCapKey, (int) Cache::get($customerCapKey, 0) + 1, now()->addMinutes(30));
        Cache::put($ipOtpKey, (int) Cache::get($ipOtpKey, 0) + 1, now()->addMinutes(60));

        $maskedPhone = $this->maskPhone((string) $customer->phone);

        return response()->json([
            'success' => true,
            'otp_required' => true,
            'otp_token' => $otpToken,
            'masked_phone' => $maskedPhone,
            'expires_in' => 300,
            'retry_after' => $cooldownSeconds,
            'message' => __('আপনার নিবন্ধিত মোবাইল নম্বরে (:phone) একটি ৬ সংখ্যার OTP পাঠানো হয়েছে।', ['phone' => $maskedPhone]),
        ]);
    }

    public function verifyOtp(Request $request, CustomerPortalGatewayCatalog $catalog, ?Tenant $tenant = null): JsonResponse
    {
        $tenant = $this->resolveTenant($request, $tenant);
        $data = $request->validate([
            'otp_token' => ['required', 'string', 'max:80'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $cacheKey = "pub_pay_otp:{$tenant->id}:{$data['otp_token']}";
        $payload = Cache::get($cacheKey);

        if (! is_array($payload) || empty($payload['customer_id']) || empty($payload['otp_hash'])) {
            return response()->json([
                'success' => false,
                'message' => __('OTP-এর মেয়াদ শেষ হয়ে গেছে। অনুগ্রহ করে আবার বিল খুঁজুন।'),
            ], 422);
        }

        $attempts = (int) ($payload['attempts'] ?? 0) + 1;
        if ($attempts > 5) {
            Cache::forget($cacheKey);

            return response()->json([
                'success' => false,
                'message' => __('অনেকবার ভুল OTP দেওয়া হয়েছে। অনুগ্রহ করে নতুন OTP নিন।'),
            ], 429);
        }

        if (! Hash::check(trim($data['otp']), (string) $payload['otp_hash'])) {
            $payload['attempts'] = $attempts;
            Cache::put($cacheKey, $payload, now()->addMinutes(5));

            return response()->json([
                'success' => false,
                'message' => __('ভুল OTP দিয়েছেন। অনুগ্রহ করে সঠিক OTP দিন।'),
            ], 422);
        }

        Cache::forget($cacheKey);

        $customer = TenantCustomer::query()
            ->with('package:id,name,package_name')
            ->where('tenant_id', $tenant->id)
            ->where('status', '!=', 'archived')
            ->find((int) $payload['customer_id']);

        if (! $customer) {
            return response()->json([
                'success' => false,
                'message' => __('গ্রাহকের তথ্য পাওয়া যায়নি।'),
            ], 404);
        }

        $verifiedToken = Str::random(40);
        Cache::put("pub_pay_verified:{$tenant->id}:{$verifiedToken}", [
            'customer_id' => $customer->id,
        ], now()->addMinutes(15));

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

                $servicePeriod = ($inv->service_period_start && $inv->service_period_end)
                    ? $inv->service_period_start->format('d M Y') . ' - ' . $inv->service_period_end->format('d M Y')
                    : '—';

                return [
                    'id' => $inv->id,
                    'invoice_no' => $inv->invoice_no,
                    'billing_month' => $inv->billing_month ?: '—',
                    'billing_period_label' => $inv->billing_month ? \Carbon\Carbon::parse($inv->billing_month . '-01')->format('F Y') : '—',
                    'issue_date' => $inv->issue_date?->format('d M Y') ?? '—',
                    'due_date' => $inv->due_date?->format('d M Y') ?? '—',
                    'service_period' => $servicePeriod,
                    'package_name' => $inv->package_name ?: '—',
                    'formatted_amount' => number_format((float) ($inv->amount ?? 0), 2),
                    'formatted_total_payable' => $symbol . number_format((float) ($inv->total_payable ?? $inv->amount ?? 0), 2),
                    'formatted_discount' => $symbol . number_format((float) ($inv->discount ?? 0), 2),
                    'formatted_vat' => $symbol . number_format((float) ($inv->vat_tax ?? 0), 2),
                    'paid_amount' => round((float) ($inv->paid_amount ?? 0), 2),
                    'formatted_paid' => $symbol . number_format((float) ($inv->paid_amount ?? 0), 2),
                    'due_amount' => round((float) $inv->due_amount, 2),
                    'formatted_due' => $symbol . number_format((float) $inv->due_amount, 2),
                    'status' => strtoupper(str_replace('_', ' ', (string) $inv->status)),
                ];
            })
            ->values();

        $gateways = array_values(array_filter(
            $this->formatGateways($catalog->forTenant($tenant)),
            fn (array $gw): bool => $gw['enabled']
        ));

        return response()->json([
            'success' => true,
            'verified_token' => $verifiedToken,
            'customer' => [
                'id' => $customer->id,
                'customer_id' => $customer->customer_id,
                'username' => $customer->username ?: '—',
                'name' => $customer->name,
                'phone' => $this->maskPhone((string) $customer->phone),
                'address' => $customer->address ?: '—',
                'zone' => $customer->zone ?: ($customer->coverageZone?->name ?? '—'),
                'package_name' => $customer->package?->package_name ?: ($customer->package?->name ?? '—'),
                'monthly_bill' => round((float) ($customer->monthly_bill ?? ($customer->package?->price ?? 0)), 2),
                'currency_symbol' => $tenant->currency_symbol ?? '৳',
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
            'verified_token' => ['required', 'string', 'max:80'],
            'customer_id' => ['required', 'integer'],
            'invoice_id' => ['nullable', 'integer'],
            'months' => ['nullable', 'integer', 'min:1', 'max:12'],
            'gateway' => ['required', Rule::in(['bkash', 'nagad', 'rocket', 'card', 'bank_qr', 'sslcommerz', 'aamarpay', 'stripe'])],
            'idempotency_key' => ['required', 'string', 'max:255'],
        ]);

        $verified = Cache::get("pub_pay_verified:{$tenant->id}:{$data['verified_token']}");
        if (! is_array($verified) || (int) ($verified['customer_id'] ?? 0) !== (int) $data['customer_id']) {
            return back()->with('error', __('OTP যাচাইয়ের মেয়াদ শেষ হয়েছে। অনুগ্রহ করে আবার OTP যাচাই করুন।'));
        }

        if (! $catalog->enabledForTenant($tenant, $data['gateway'])) {
            return back()->with('error', __('The selected payment gateway is unavailable for this ISP.'));
        }

        $intent = DB::transaction(function () use ($tenant, $data): CustomerPaymentIntent {
            $existing = CustomerPaymentIntent::query()
                ->where('tenant_id', $tenant->id)
                ->where('idempotency_key', $data['idempotency_key'])
                ->lockForUpdate()
                ->first();

            if (! empty($data['invoice_id'])) {
                $invoice = TenantCustomerInvoice::query()
                    ->where('tenant_id', $tenant->id)
                    ->where('customer_id', (int) $data['customer_id'])
                    ->whereKey((int) $data['invoice_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_if(
                    in_array($invoice->status, ['paid', 'cancelled', 'non_payable'], true) || (float) $invoice->due_amount <= 0,
                    422,
                    __('This invoice is already paid or unavailable for payment.')
                );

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
                    'months' => 1,
                    'idempotency_key' => $data['idempotency_key'],
                    'amount' => $invoice->due_amount,
                    'currency' => $tenant->currency_code ?? 'BDT',
                    'gateway' => $data['gateway'],
                    'status' => 'pending',
                ]);
            }

            if ($existing && (int) $existing->customer_id === (int) $data['customer_id']) {
                return $existing;
            }

            $months = max(1, min(12, (int) ($data['months'] ?? 1)));
            $customer = TenantCustomer::query()
                ->with('package:id,name,package_name,price')
                ->where('tenant_id', $tenant->id)
                ->whereKey((int) $data['customer_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $unitPrice = round((float) ($customer->monthly_bill ?? ($customer->package?->price ?? 0)), 2);
            abort_if($unitPrice <= 0, 422, __('অ্যাডভান্স রিচার্জের জন্য প্যাকেজ মূল্য পাওয়া যায়নি।'));

            return CustomerPaymentIntent::create([
                'tenant_id' => $tenant->id,
                'customer_id' => $customer->id,
                'invoice_id' => null,
                'months' => $months,
                'idempotency_key' => $data['idempotency_key'],
                'amount' => round($unitPrice * $months, 2),
                'currency' => $tenant->currency_code ?? 'BDT',
                'gateway' => $data['gateway'],
                'status' => 'pending',
            ]);
        });

        $invoiceRef = $intent->invoice_id
            ? TenantCustomerInvoice::where('tenant_id', $tenant->id)->findOrFail($intent->invoice_id)->invoice_no
            : ('ADV-' . $intent->customer_id . '-' . $intent->id);

        if ($data['gateway'] === 'bkash') {
            $callbackUrl = $isSlugRoute
                ? route('public.payment.slug.callback', ['tenant' => $tenant->slug, 'intent' => $intent->id])
                : route('public.payment.callback', ['intent' => $intent->id]);

            $bkash = new BkashPaymentService($tenant->id);
            $session = $bkash->createGenericCheckoutSession((float) $intent->amount, $invoiceRef, $callbackUrl, 'CUS');
            $redirectUrl = $session['redirect_url'] ?? $session['bkash_url'] ?? null;

            if (! empty($session['success']) && ! empty($redirectUrl)) {
                return redirect()->away($redirectUrl);
            }

            $this->cleanupFailedAdvanceInvoice($tenant, $intent);

            return back()->with('error', $session['message'] ?? __('Unable to initiate bKash payment right now.'));
        }

        $this->cleanupFailedAdvanceInvoice($tenant, $intent);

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
            $this->cleanupFailedAdvanceInvoice($tenant, $intent);

            return redirect()->to($indexUrl)->with('error', __('Payment was cancelled or not completed.'));
        }

        $bkash = new BkashPaymentService($tenant->id);
        $exec = $bkash->executeTokenizedPayment($paymentId);

        if (empty($exec['success'])) {
            $this->cleanupFailedAdvanceInvoice($tenant, $intent);

            return redirect()->to($indexUrl)->with('error', $exec['message'] ?? __('Payment verification failed.'));
        }

        $executedAmount = (float) ($exec['amount'] ?? 0);
        if ($executedAmount > 0 && abs($executedAmount - (float) $intent->amount) > 0.01) {
            $this->cleanupFailedAdvanceInvoice($tenant, $intent);

            return redirect()->to($indexUrl)->with('error', __('Payment amount mismatch detected.'));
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
                $customer = TenantCustomer::query()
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
                    'notes' => "Public online advance recharge ({$months} month(s)).",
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

    private function publicLookupWithoutOtp(Tenant $tenant, TenantCustomer $customer, CustomerPortalGatewayCatalog $catalog): JsonResponse
    {
        $verifiedToken = Str::random(40);
        Cache::put("pub_pay_verified:{$tenant->id}:{$verifiedToken}", [
            'customer_id' => $customer->id,
        ], now()->addMinutes(15));

        $invoices = TenantCustomerInvoice::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', ['paid', 'cancelled', 'non_payable'])
            ->where('due_amount', '>', 0)
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->latest('id')
            ->get()
            ->map(function (TenantCustomerInvoice $invoice) use ($tenant): array {
                $symbol = $tenant->currency_symbol ?? '৳';
                $servicePeriod = ($invoice->service_period_start && $invoice->service_period_end)
                    ? $invoice->service_period_start->format('d M Y') . ' - ' . $invoice->service_period_end->format('d M Y')
                    : '—';

                return [
                    'id' => $invoice->id,
                    'invoice_no' => $invoice->invoice_no,
                    'billing_month' => $invoice->billing_month ?: '—',
                    'billing_period_label' => $invoice->billing_month ? \Carbon\Carbon::parse($invoice->billing_month . '-01')->format('F Y') : '—',
                    'issue_date' => $invoice->issue_date?->format('d M Y') ?? '—',
                    'due_date' => $invoice->due_date?->format('d M Y') ?? '—',
                    'service_period' => $servicePeriod,
                    'package_name' => $invoice->package_name ?: '—',
                    'formatted_amount' => number_format((float) ($invoice->amount ?? 0), 2),
                    'formatted_total_payable' => $symbol . number_format((float) ($invoice->total_payable ?? $invoice->amount ?? 0), 2),
                    'paid_amount' => round((float) ($invoice->paid_amount ?? 0), 2),
                    'formatted_paid' => $symbol . number_format((float) ($invoice->paid_amount ?? 0), 2),
                    'due_amount' => round((float) $invoice->due_amount, 2),
                    'formatted_due' => $symbol . number_format((float) $invoice->due_amount, 2),
                    'status' => strtoupper(str_replace('_', ' ', (string) $invoice->status)),
                ];
            })
            ->values();

        $gateways = array_values(array_filter(
            $this->formatGateways($catalog->forTenant($tenant)),
            fn (array $gateway): bool => $gateway['enabled']
        ));

        return response()->json([
            'success' => true,
            'otp_required' => false,
            'verified_token' => $verifiedToken,
            'customer' => [
                'id' => $customer->id,
                'customer_id' => $customer->customer_id,
                'username' => $customer->username ?: '—',
                'name' => (string) $customer->name,
                'phone' => $this->maskPhone((string) $customer->phone),
                'address' => $customer->address ?: '—',
                'zone' => $customer->zone ?: ($customer->coverageZone?->name ?? '—'),
                'package_name' => $customer->package?->package_name ?: ($customer->package?->name ?? '—'),
                'monthly_bill' => round((float) ($customer->monthly_bill ?? ($customer->package?->price ?? 0)), 2),
                'currency_symbol' => $tenant->currency_symbol ?? '৳',
                'status' => ucfirst((string) $customer->status),
            ],
            'invoices' => $invoices,
            'gateways' => $gateways,
        ]);
    }

    private function findCustomerForLookup(Tenant $tenant, string $identifier): ?TenantCustomer
    {
        $invoiceMatch = TenantCustomerInvoice::query()
            ->where('tenant_id', $tenant->id)
            ->where('invoice_no', $identifier)
            ->first();

        if ($invoiceMatch) {
            return TenantCustomer::query()
                ->with('package:id,name,package_name')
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
            ->with('package:id,name,package_name')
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

    private function cleanupFailedAdvanceInvoice(Tenant $tenant, CustomerPaymentIntent $intent): void
    {
        if ($intent->status === 'completed') {
            return;
        }

        $invoice = TenantCustomerInvoice::where('tenant_id', $tenant->id)
            ->whereKey($intent->invoice_id)
            ->first();

        if ($invoice && $invoice->invoice_type === 'advance' && $invoice->status === 'unpaid' && (float) $invoice->paid_amount <= 0 && ! $invoice->auto_generated) {
            $invoice->delete();
        }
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
