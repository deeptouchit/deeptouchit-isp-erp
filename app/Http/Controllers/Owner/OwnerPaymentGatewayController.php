<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\SaasInvoice;
use App\Models\PaymentTransaction;
use App\Models\PaymentGateway;
use App\Models\Setting;
use App\Services\Audit\TenantAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class OwnerPaymentGatewayController extends Controller
{
    public function index(Request $request)
    {
        $settings = Setting::getGroup('payment_gateways');

        // Calculate dynamic payment statistics (from real gateway records)
        $allGatewayRegistry = PaymentGateway::query()->orderBy('sort_order')->get()->map(function (PaymentGateway $gateway) use ($settings) {
            $statusKey = $gateway->slug === 'sslcommerz' ? 'ssl_status' : ($gateway->slug === 'bank_qr' ? 'bank_status' : $gateway->slug . '_status');
            $isActive = ($settings[$statusKey] ?? ($gateway->is_active ? '1' : '0')) === '1';

            return [
                'key' => $gateway->slug,
                'name' => $gateway->name,
                'logo_url' => $gateway->logo_path ? asset('storage/' . ltrim($gateway->logo_path, '/')) : null,
                'mode' => $gateway->mode,
                'fee' => (float) $gateway->fee_value,
                'is_active' => $isActive,
                'category' => $gateway->category ?: 'MFS / Online',
                'last_test_status' => $gateway->last_test_status,
                'last_tested_at' => $gateway->last_tested_at,
                'api_url' => $gateway->api_url,
                'webhook_url' => $gateway->webhook_url,
            ];
        });

        $activeGatewaysCount = $allGatewayRegistry->where('is_active', true)->count();
        $liveCount = $allGatewayRegistry->where('mode', 'live')->count();
        $sandboxCount = $allGatewayRegistry->whereIn('mode', ['sandbox', 'test'])->count();

        foreach (config('secure_settings.keys', []) as $secureKey) {
            if (array_key_exists($secureKey, $settings) && $settings[$secureKey] !== '') {
                $settings[$secureKey] = '••••••••••••';
            }
        }

        // Paid Invoices Stats
        $paidInvoicesTotal = SaasInvoice::where('status', 'paid')->sum('amount');
        $paidInvoicesCount = SaasInvoice::where('status', 'paid')->count();

        $gatewayRegistry = $allGatewayRegistry;
        $gatewayCount = $allGatewayRegistry->count();
        $configuredCount = $allGatewayRegistry->filter(fn (array $gateway) => filled($gateway['api_url'] ?? null) || filled($gateway['webhook_url'] ?? null))->count();

        if ($request->filled('search')) {
            $search = mb_strtolower(trim($request->input('search')));
            $gatewayRegistry = $gatewayRegistry->filter(fn (array $gateway) => str_contains(mb_strtolower($gateway['name']), $search) || str_contains(mb_strtolower($gateway['key']), $search));
        }
        if ($request->filled('mode')) {
            $gatewayRegistry = $gatewayRegistry->where('mode', $request->input('mode'));
        }
        if ($request->filled('status')) {
            $isActive = $request->input('status') === 'active';
            $gatewayRegistry = $gatewayRegistry->where('is_active', $isActive);
        }
        $gatewayRegistry = $gatewayRegistry->values();

        // Real gateway transaction audit data; never show fabricated production records.
        $auditLogs = PaymentTransaction::withoutWalletCheckouts()
            ->with(['tenant', 'invoice.plan'])
            ->latest()
            ->limit(10)
            ->get()
            ->map(function (PaymentTransaction $transaction) {
                $fee = (float) data_get($transaction->gateway_response, 'fee', 0);
                return [
                    'trx_id' => $transaction->transaction_reference,
                    'tenant' => $transaction->tenant?->company_name ?? $transaction->tenant?->name ?? '—',
                    'plan' => $transaction->invoice?->plan?->name ?? '—',
                    'gateway' => $transaction->gateway ?: 'Online',
                    'gateway_code' => strtolower((string) $transaction->gateway),
                    'amount' => (float) $transaction->amount,
                    'fee' => $fee,
                    'net' => max(0, (float) $transaction->amount - $fee),
                    'currency' => $settings['currency_code'] ?? 'BDT',
                    'status' => $transaction->status,
                    'mode' => data_get($transaction->gateway_response, 'mode', 'live'),
                    'timestamp' => optional($transaction->created_at)->format('M d, Y - h:i A'),
                ];
            })
            ->values()
            ->all();

        $settings = array_filter($settings, fn (string $key): bool => !$this->isGatewayCredential($key), ARRAY_FILTER_USE_KEY);

        return view('owner.payment-gateways.index', compact(
            'settings',
            'activeGatewaysCount',
            'liveCount',
            'sandboxCount',
            'paidInvoicesTotal',
            'paidInvoicesCount',
            'auditLogs'
            , 'gatewayRegistry',
            'gatewayCount',
            'configuredCount'
        ));
    }

    public function update(Request $request)
    {
        $allowedKeys = [
            'bkash_mode', 'bkash_status', 'bkash_app_key', 'bkash_app_secret', 'bkash_username', 'bkash_password', 'bkash_fee_percent',
            'nagad_mode', 'nagad_status', 'nagad_merchant_id', 'nagad_public_key', 'nagad_private_key', 'nagad_fee_percent',
            'ssl_mode', 'ssl_status', 'ssl_store_id', 'ssl_store_password', 'ssl_fee_percent',
            'aamarpay_mode', 'aamarpay_status', 'aamarpay_store_id', 'aamarpay_signature_key', 'aamarpay_fee_percent',
            'shurjopay_mode', 'shurjopay_status', 'shurjopay_username', 'shurjopay_password', 'shurjopay_prefix', 'shurjopay_fee_percent',
            'stripe_mode', 'stripe_status', 'stripe_publishable_key', 'stripe_secret_key', 'stripe_webhook_secret', 'stripe_currency', 'stripe_fee_percent',
            'bank_status', 'bank_name', 'bank_account_name', 'bank_account_number', 'bank_routing_number', 'bank_instructions',
            'mfs_manual_status', 'mfs_bkash_personal', 'mfs_nagad_personal', 'mfs_rocket_personal', 'mfs_upay_personal',
            'currency_code', 'currency_symbol', 'pgw_grace_period_days', 'pgw_auto_activate_license', 'pgw_pass_fee_to_tenant',
            'pgw_email_receipt_tenant', 'pgw_sms_receipt_tenant', 'pgw_sandbox_mode',
        ];
        $inputs = $request->only($allowedKeys);
        $request->validate([
            'bkash_mode' => ['nullable', Rule::in(['sandbox', 'live'])],
            'nagad_mode' => ['nullable', Rule::in(['sandbox', 'live'])],
            'ssl_mode' => ['nullable', Rule::in(['sandbox', 'live'])],
            'aamarpay_mode' => ['nullable', Rule::in(['sandbox', 'live'])],
            'shurjopay_mode' => ['nullable', Rule::in(['sandbox', 'live'])],
            'stripe_mode' => ['nullable', Rule::in(['test', 'live'])],
            'bkash_fee_percent' => ['nullable', 'numeric', 'between:0,100'],
            'nagad_fee_percent' => ['nullable', 'numeric', 'between:0,100'],
            'ssl_fee_percent' => ['nullable', 'numeric', 'between:0,100'],
            'aamarpay_fee_percent' => ['nullable', 'numeric', 'between:0,100'],
            'shurjopay_fee_percent' => ['nullable', 'numeric', 'between:0,100'],
            'stripe_fee_percent' => ['nullable', 'numeric', 'between:0,100'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'currency_symbol' => ['nullable', 'string', 'max:8'],
            'pgw_grace_period_days' => ['nullable', 'integer', 'between:0,365'],
        ]);

        // Checkbox states to handle
        $checkboxes = [
            'bkash_status',
            'nagad_status',
            'ssl_status',
            'aamarpay_status',
            'shurjopay_status',
            'stripe_status',
            'bank_status',
            'mfs_manual_status',
            'pgw_auto_activate_license',
            'pgw_pass_fee_to_tenant',
            'pgw_sandbox_mode',
            'pgw_email_receipt_tenant',
            'pgw_sms_receipt_tenant',
        ];

        foreach ($checkboxes as $cb) {
            $inputs[$cb] = $request->has($cb) ? '1' : '0';
        }

        foreach ($inputs as $key => $value) {
            if ($this->isGatewayCredential($key) && blank($value)) {
                unset($inputs[$key]);
                continue;
            }
            Setting::set($key, (string)$value, 'payment_gateways', null);
        }

        // Keep payment_gateways table active flags synced with settings statuses
        $statusToSlug = [
            'bkash_status' => 'bkash',
            'nagad_status' => 'nagad',
            'ssl_status' => 'sslcommerz',
            'aamarpay_status' => 'aamarpay',
            'shurjopay_status' => 'shurjopay',
            'stripe_status' => 'stripe',
            'bank_status' => 'bank_qr',
        ];
        foreach ($statusToSlug as $statusKey => $slug) {
            if (array_key_exists($statusKey, $inputs)) {
                PaymentGateway::where('slug', $slug)->update(['is_active' => $inputs[$statusKey] === '1']);
            }
        }

        app(TenantAuditService::class)->log(
            null,
            'owner_payment_gateways_updated',
            'Owner updated payment gateway configurations and policies.',
            ['keys_updated' => array_keys($inputs)]
        );

        return back()->with('success', 'Payment gateway configurations and policies saved successfully.');
    }

    private function isGatewayCredential(string $key): bool
    {
        return Setting::isSecureKey($key) || in_array($key, [
            'bkash_app_key', 'bkash_username', 'nagad_merchant_id', 'ssl_store_id',
            'aamarpay_store_id', 'shurjopay_username',
        ], true);
    }

    public function saveRegistryGateway(Request $request)
    {
        $data = $request->validate([
            'gateway' => ['nullable', 'string', 'max:40'],
            'slug' => ['required_without:gateway', 'nullable', 'string', 'max:40', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', 'max:60'],
            'mode' => ['required', Rule::in(['sandbox', 'test', 'live', 'manual'])],
            'fee' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'merchant_no' => ['nullable', 'string', 'max:80'],
            'instructions' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'api_url' => ['nullable', 'url:http,https', 'max:1000'],
            'callback_url' => ['nullable', 'url:http,https', 'max:1000'],
            'success_url' => ['nullable', 'url:http,https', 'max:1000'],
            'fail_url' => ['nullable', 'url:http,https', 'max:1000'],
            'cancel_url' => ['nullable', 'url:http,https', 'max:1000'],
            'webhook_url' => ['nullable', 'url:http,https', 'max:1000'],
        ]);
        $rawSlug = $data['slug'] ?: ($data['gateway'] ?: \Illuminate\Support\Str::slug($data['name'], '_'));
        $key = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', $rawSlug));
        $prefix = $key === 'sslcommerz' ? 'ssl' : ($key === 'bank_qr' ? 'bank' : $key);
        $isActive = $request->boolean('is_active');
        $isNew = ! PaymentGateway::where('slug', $key)->exists();

        $credentialKeys = ['app_key', 'app_secret', 'username', 'password', 'merchant_id', 'public_key', 'private_key', 'store_id', 'store_password', 'signature_key', 'prefix', 'publishable_key', 'secret_key', 'webhook_secret', 'account_name', 'account_number', 'instructions'];
        $credentialRules = array_fill_keys($credentialKeys, ['nullable', 'string', 'max:10000']);
        $credentials = array_filter($request->validate($credentialRules), fn ($value) => filled($value));
        if (! empty($data['merchant_no'])) {
            $credentials['merchant_number'] = $data['merchant_no'];
        }

        $gateway = PaymentGateway::firstOrNew(['slug' => $key]);
        if ($request->hasFile('logo')) {
            $gateway->logo_path = $request->file('logo')->store('payment-gateways', 'public');
        }
        $gateway->fill([
            'name' => ($data['name'] ?? null) ?: ($gateway->name ?: ucfirst($key)),
            'category' => $data['category'] ?? ($gateway->category ?: 'MFS (Mobile Banking)'),
            'mode' => $data['mode'] ?? ($gateway->mode ?: 'sandbox'),
            'fee_type' => 'percentage',
            'fee_value' => $data['fee'] ?? ($gateway->fee_value ?? 0),
            'is_active' => $isActive,
            'credentials' => array_merge($gateway->credentials ?? [], $credentials),
            'api_url' => $data['api_url'] ?? $gateway->api_url,
            'callback_url' => $data['callback_url'] ?? $gateway->callback_url,
            'success_url' => $data['success_url'] ?? $gateway->success_url,
            'fail_url' => $data['fail_url'] ?? $gateway->fail_url,
            'cancel_url' => $data['cancel_url'] ?? $gateway->cancel_url,
            'webhook_url' => $data['webhook_url'] ?? $gateway->webhook_url,
        ]);
        $gateway->save();
        Setting::set($prefix . '_status', $isActive ? '1' : '0', 'payment_gateways', null);
        if (! in_array($key, ['bank', 'mfs_manual'], true)) {
            Setting::set($prefix . '_mode', $data['mode'] ?? 'sandbox', 'payment_gateways', null);
            Setting::set($prefix . '_fee_percent', (string) ($data['fee'] ?? 0), 'payment_gateways', null);
        }

        app(TenantAuditService::class)->log(
            null,
            $isNew ? 'owner_payment_gateway_created' : 'owner_payment_gateway_updated',
            $gateway->name . ' payment gateway ' . ($isNew ? 'created' : 'updated') . '.',
            ['gateway' => $key, 'mode' => $gateway->mode, 'is_active' => $isActive]
        );

        return back()->with('success', $gateway->name . ' payment gateway saved successfully.');
    }

    public function toggleRegistryGateway(string $gateway)
    {
        $allowed = ['bkash', 'nagad', 'rocket', 'card', 'sslcommerz', 'aamarpay', 'shurjopay', 'stripe', 'bank', 'bank_qr', 'mfs_manual'];
        abort_unless(in_array($gateway, $allowed, true), 404);
        $prefix = $gateway === 'sslcommerz' ? 'ssl' : ($gateway === 'bank_qr' ? 'bank' : $gateway);
        $settings = Setting::getGroup('payment_gateways');
        $active = ($settings[$prefix . '_status'] ?? '0') === '1';
        $newActive = ! $active;

        Setting::set($prefix . '_status', $newActive ? '1' : '0', 'payment_gateways', null);
        PaymentGateway::where('slug', $gateway)->update(['is_active' => $newActive]);

        app(TenantAuditService::class)->log(
            null,
            'owner_payment_gateway_toggled',
            ucfirst($gateway) . ' payment gateway ' . ($newActive ? 'enabled' : 'disabled') . '.',
            ['gateway' => $gateway, 'is_active' => $newActive]
        );

        return back()->with('success', ucfirst($gateway) . ' gateway ' . ($newActive ? 'enabled.' : 'disabled.'));
    }

    public function deleteRegistryGateway(string $gateway)
    {
        $record = PaymentGateway::where('slug', $gateway)->first();
        $allowed = ['bkash', 'nagad', 'rocket', 'card', 'sslcommerz', 'aamarpay', 'shurjopay', 'stripe', 'bank', 'bank_qr', 'mfs_manual'];
        abort_unless($record || in_array($gateway, $allowed, true), 404);

        if ($record) {
            if ($record->logo_path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($record->logo_path);
            }
            $record->delete();
        }

        $prefix = $gateway === 'sslcommerz' ? 'ssl' : ($gateway === 'bank_qr' ? 'bank' : $gateway);
        Setting::set($prefix . '_status', '0', 'payment_gateways', null);

        app(TenantAuditService::class)->log(
            null,
            'owner_payment_gateway_deleted',
            ucfirst($gateway) . ' payment gateway deleted.',
            ['gateway' => $gateway]
        );

        return back()->with('success', ucfirst($gateway) . ' gateway deleted successfully.');
    }

    public function test(Request $request)
    {
        $request->validate([
            'gateway' => ['required', Rule::in(['bkash', 'nagad', 'sslcommerz', 'aamarpay', 'shurjopay', 'stripe'])],
            'amount' => ['required', 'numeric', 'min:1', 'max:999999999.99'],
        ]);

        $gateway = $request->input('gateway');
        $amount = (float)$request->input('amount');
        $settings = Setting::getGroup('payment_gateways');

        $startTime = microtime(true);
        $result = [
            'success' => true,
            'gateway' => $gateway,
            'amount' => $amount,
            'currency' => $settings['currency_code'] ?? 'BDT',
            'status_code' => 200,
            'latency_ms' => 0,
            'endpoint' => '',
            'mode' => 'sandbox',
            'details' => [],
            'message' => '',
        ];

        try {
            switch ($gateway) {
                case 'bkash':
                    $mode = $settings['bkash_mode'] ?? 'sandbox';
                    $url = $mode === 'live' 
                        ? 'https://tokenized.pay.bka.sh/v1.2.0-beta/tokenized/checkout/token/grant' 
                        : 'https://tokenized.sandbox.bka.sh/v1.2.0-beta/tokenized/checkout/token/grant';
                    
                    $appKey = $settings['bkash_app_key'] ?? '';
                    $appSecret = $settings['bkash_app_secret'] ?? '';

                    $result['endpoint'] = $url;
                    $result['mode'] = $mode;

                    if (empty($appKey) || empty($appSecret)) {
                        $result['success'] = false;
                        $result['status_code'] = 422;
                        $result['message'] = 'bKash credentials are not configured; no live test was performed.';
                    } else {
                        $response = Http::timeout(10)->withHeaders([
                            'username' => $settings['bkash_username'] ?? '',
                            'password' => $settings['bkash_password'] ?? '',
                        ])->post($url, [
                            'app_key' => $appKey,
                            'app_secret' => $appSecret,
                        ]);

                        $result['status_code'] = $response->status();
                        $result['details'] = $response->json() ?: $response->body();
                        $result['success'] = $response->successful();
                        $result['message'] = $response->successful() ? 'bKash Token Grant Successful' : 'bKash Handshake Failed';
                    }
                    break;

                case 'nagad':
                    $mode = $settings['nagad_mode'] ?? 'sandbox';
                    $url = $mode === 'live'
                        ? 'https://api.mynagad.com/api/dfs/check-out/initialize/'
                        : 'http://sandbox.mynagad.com:10080/remote-payment-gateway-1.0/api/dfs/check-out/initialize/';
                    
                    $result['endpoint'] = $url;
                    $result['mode'] = $mode;
                    $result['success'] = false;
                    $result['status_code'] = 501;
                    $result['message'] = 'Nagad live verification is not configured; no successful handshake was recorded.';
                    break;

                case 'sslcommerz':
                    $mode = $settings['ssl_mode'] ?? 'sandbox';
                    $url = $mode === 'live'
                        ? 'https://securepay.sslcommerz.com/gwprocess/v4/api.php'
                        : 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php';
                    
                    $storeId = $settings['ssl_store_id'] ?? '';
                    $storePass = $settings['ssl_store_password'] ?? '';

                    $result['endpoint'] = $url;
                    $result['mode'] = $mode;

                    if (empty($storeId) || empty($storePass)) {
                        $result['success'] = false;
                        $result['status_code'] = 422;
                        $result['message'] = 'SSLCommerz credentials are not configured; no live test was performed.';
                    } else {
                        $postData = [
                            'store_id' => $storeId,
                            'store_passwd' => $storePass,
                            'total_amount' => $amount,
                            'currency' => 'BDT',
                            'tran_id' => 'TEST_' . uniqid(),
                            'success_url' => url('/api/payment/sslcommerz/success'),
                            'fail_url' => url('/api/payment/sslcommerz/fail'),
                            'cancel_url' => url('/api/payment/sslcommerz/cancel'),
                            'cus_name' => 'SomitySoft Test ISP',
                            'cus_email' => 'tenant@somitysoft.com',
                            'cus_add1' => 'Dhaka',
                            'cus_phone' => '01700000000',
                            'shipping_method' => 'NO',
                            'product_name' => 'SaaS Subscription Plan',
                            'product_category' => 'Software',
                            'product_profile' => 'non-physical-goods',
                        ];

                        $response = Http::asForm()->timeout(10)->post($url, $postData);
                        $resData = $response->json();
                        $result['status_code'] = $response->status();
                        $result['details'] = $resData ?: $response->body();
                        $result['success'] = isset($resData['status']) && $resData['status'] === 'SUCCESS';
                        $result['message'] = $result['success'] ? 'SSLCommerz Session Initialized' : 'SSLCommerz Initialization Failed';
                    }
                    break;

                case 'aamarpay':
                    $mode = $settings['aamarpay_mode'] ?? 'sandbox';
                    $url = $mode === 'live'
                        ? 'https://secure.aamarpay.com/jsonpost.php'
                        : 'https://sandbox.aamarpay.com/jsonpost.php';
                    
                    $result['endpoint'] = $url;
                    $result['mode'] = $mode;
                    $result['success'] = false;
                    $result['status_code'] = 501;
                    $result['message'] = 'AamarPay live verification is not configured; no payment request was generated.';
                    break;

                case 'stripe':
                    $mode = $settings['stripe_mode'] ?? 'test';
                    $result['endpoint'] = 'https://api.stripe.com/v1/payment_intents';
                    $result['mode'] = $mode;
                    $result['success'] = false;
                    $result['status_code'] = 501;
                    $result['message'] = 'Stripe live verification is not configured; no PaymentIntent was created.';
                    break;

                default:
                    $result['success'] = false;
                    $result['message'] = 'Unsupported gateway provider selected.';
                    break;
            }
        } catch (\Throwable $e) {
            $result['success'] = false;
            $result['status_code'] = 500;
            report($e);
            $result['message'] = 'Gateway test failed. Check the server logs for details.';
            $result['details'] = [];
        }

        $result['latency_ms'] = round((microtime(true) - $startTime) * 1000);

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        if ($result['success']) {
            return back()->with('test_result', $result)->with('success', 'Test Handshake Completed: ' . $result['message']);
        } else {
            return back()->with('test_result', $result)->with('error', 'Test Handshake Failed: ' . $result['message']);
        }
    }
}
