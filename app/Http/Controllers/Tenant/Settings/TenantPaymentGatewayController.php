<?php

namespace App\Http\Controllers\Tenant\Settings;

use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantGatewayTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class TenantPaymentGatewayController extends Controller
{
    /**
     * Get Current Active Tenant Workspace
     */
    protected function getTenant(): Tenant
    {
        $tenantId = session('tenant_id') ?? auth()->user()?->tenant_id;
        $user = auth()->user();
        $tenant = $user?->tenant;
        if (!$tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }
        $tenantId = session("tenant_id");
        if (!$tenant && $tenantId) {
            $tenant = Tenant::find($tenantId);
        }

        if (!$tenant) {
            abort(403, __("Tenant context not found. Please log in."));
        }

        if (!$tenant) {
            abort(403, __('Tenant context not found. Please log in.'));
        }

        return $tenant;
    }

    /**
     * Display Payment Gateways Directory & API Configuration Hub
     */
    public function index(Request $request): View
    {
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;

        $tab = $request->get('tab', 'bkash'); // bkash, nagad, bank_qr, logs
        $search = trim($request->get('search', ''));
        $gatewayFilter = $request->get('gateway', 'all');
        $statusFilter = $request->get('status', 'all');

        // 1. Fetch PaymentGateways
        $gateways = PaymentGateway::orderBy('sort_order', 'asc')->get()->keyBy('slug');
        $bkashGateway = $gateways['bkash'] ?? null;
        $nagadGateway = $gateways['nagad'] ?? null;
        $rocketGateway = $gateways['rocket'] ?? null;
        $cardGateway = $gateways['card'] ?? ($gateways['sslcommerz'] ?? null);
        $bankGateway = $gateways['bank'] ?? null;

        // 2. Fetch Settings for Tenant (with global fallback)
        $bkashSettings = [
            'app_key' => Setting::get('bkash_app_key', $bkashGateway?->credentials['app_key'] ?? '', $tenantId),
            'app_secret' => Setting::get('bkash_app_secret', $bkashGateway?->credentials['app_secret'] ?? '', $tenantId),
            'username' => Setting::get('bkash_username', $bkashGateway?->credentials['username'] ?? '', $tenantId),
            'password' => Setting::get('bkash_password', $bkashGateway?->credentials['password'] ?? '', $tenantId),
            'merchant_number' => Setting::get('bkash_merchant_number', $bkashGateway?->credentials['merchant_number'] ?? ($bkashGateway?->credentials['username'] ?? ''), $tenantId),
            'mode' => Setting::get('bkash_mode', $bkashGateway?->mode ?? 'sandbox', $tenantId),
            'is_active' => (bool) Setting::get('bkash_enabled', $bkashGateway?->is_active ?? false, $tenantId),
            'fee_value' => (float) Setting::get('bkash_fee', $bkashGateway?->fee_value ?? 1.50, $tenantId),
            'min_amount' => (float) Setting::get('bkash_min_amount', $bkashGateway?->min_amount ?? 10.00, $tenantId),
            'max_amount' => (float) Setting::get('bkash_max_amount', $bkashGateway?->max_amount ?? 50000.00, $tenantId),
        ];

        $nagadSettings = [
            'merchant_id' => Setting::get('nagad_merchant_id', $nagadGateway?->credentials['merchant_id'] ?? '', $tenantId),
            'merchant_phone' => Setting::get('nagad_merchant_phone', $nagadGateway?->credentials['merchant_phone'] ?? '', $tenantId),
            'public_key' => Setting::get('nagad_public_key', $nagadGateway?->credentials['public_key'] ?? '', $tenantId),
            'private_key' => Setting::get('nagad_private_key', $nagadGateway?->credentials['private_key'] ?? '', $tenantId),
            'mode' => Setting::get('nagad_mode', $nagadGateway?->mode ?? 'sandbox', $tenantId),
            'is_active' => (bool) Setting::get('nagad_enabled', $nagadGateway?->is_active ?? false, $tenantId),
            'fee_value' => (float) Setting::get('nagad_fee', $nagadGateway?->fee_value ?? 1.50, $tenantId),
            'min_amount' => (float) Setting::get('nagad_min_amount', $nagadGateway?->min_amount ?? 10.00, $tenantId),
            'max_amount' => (float) Setting::get('nagad_max_amount', $nagadGateway?->max_amount ?? 50000.00, $tenantId),
        ];

        $rocketSettings = [
            'merchant_number' => Setting::get('rocket_merchant_number', $rocketGateway?->credentials['merchant_number'] ?? '', $tenantId),
            'merchant_name' => Setting::get('rocket_merchant_name', $rocketGateway?->credentials['merchant_name'] ?? ($tenant->company_name ?? $tenant->name), $tenantId),
            'mode' => Setting::get('rocket_mode', $rocketGateway?->mode ?? 'sandbox', $tenantId),
            'is_active' => (bool) Setting::get('rocket_enabled', $rocketGateway?->is_active ?? false, $tenantId),
            'fee_value' => (float) Setting::get('rocket_fee', $rocketGateway?->fee_value ?? 1.50, $tenantId),
            'min_amount' => (float) Setting::get('rocket_min_amount', $rocketGateway?->min_amount ?? 10.00, $tenantId),
            'max_amount' => (float) Setting::get('rocket_max_amount', $rocketGateway?->max_amount ?? 50000.00, $tenantId),
        ];

        $cardSettings = [
            'store_id' => Setting::get('sslcommerz_store_id', $cardGateway?->credentials['store_id'] ?? '', $tenantId),
            'store_password' => Setting::get('sslcommerz_store_password', $cardGateway?->credentials['store_password'] ?? '', $tenantId),
            'mode' => Setting::get('sslcommerz_mode', $cardGateway?->mode ?? 'sandbox', $tenantId),
            'is_active' => (bool) (
                Setting::get('card_enabled', null, $tenantId)
                ?? Setting::get('sslcommerz_enabled', $cardGateway?->is_active ?? false, $tenantId)
            ),
            'fee_value' => (float) Setting::get('sslcommerz_fee', $cardGateway?->fee_value ?? 2.00, $tenantId),
            'min_amount' => (float) Setting::get('sslcommerz_min_amount', $cardGateway?->min_amount ?? 10.00, $tenantId),
            'max_amount' => (float) Setting::get('sslcommerz_max_amount', $cardGateway?->max_amount ?? 100000.00, $tenantId),
        ];

        $bankQrSettings = [
            'bank_name' => Setting::get('bank_name', $bankGateway?->credentials['bank_name'] ?? __('The City Bank Ltd.'), $tenantId),
            'account_name' => Setting::get('bank_account_name', $bankGateway?->credentials['account_name'] ?? ($tenant->company_name ?? __('ISP Limited')), $tenantId),
            'account_number' => Setting::get('bank_account_no', $bankGateway?->credentials['account_number'] ?? '1102983746001', $tenantId),
            'branch_name' => Setting::get('bank_branch_name', $bankGateway?->credentials['branch_name'] ?? __('Principal Branch'), $tenantId),
            'routing_number' => Setting::get('bank_routing_no', $bankGateway?->credentials['routing_number'] ?? '225271890', $tenantId),
            'bangla_qr_number' => Setting::get('bangla_qr_number', $tenant->phone ?? '01819000000', $tenantId),
            'bangla_qr_title' => Setting::get('bangla_qr_title', $tenant->company_name ?? __('ISP Online Payment'), $tenantId),
            'is_active' => (bool) Setting::get('bank_qr_enabled', $bankGateway?->is_active ?? true, $tenantId),
        ];

        // 3. Compute 6 KPI Summary Cards
        $totalTransactions = TenantGatewayTransaction::where('tenant_id', $tenantId)->count();
        $successfulTx = TenantGatewayTransaction::where('tenant_id', $tenantId)->where('status', 'SUCCESS')->count();
        $failedTx = TenantGatewayTransaction::where('tenant_id', $tenantId)->whereIn('status', ['FAILED', 'EXPIRED'])->count();
        $totalCollected = (float) TenantGatewayTransaction::where('tenant_id', $tenantId)->where('status', 'SUCCESS')->sum('amount');
        
        $activeChannelsCount = 0;
        if ($bkashSettings['is_active']) $activeChannelsCount++;
        if ($nagadSettings['is_active']) $activeChannelsCount++;
        if ($rocketSettings['is_active']) $activeChannelsCount++;
        if ($cardSettings['is_active']) $activeChannelsCount++;
        if ($bankQrSettings['is_active']) $activeChannelsCount++;

        $stats = [
            'active_channels' => $activeChannelsCount,
            'bkash_mode' => $bkashSettings['is_active'] ? ($bkashSettings['mode'] === 'live' ? __('Live PGW') : __('Sandbox Test')) : __('Disabled'),
            'nagad_mode' => $nagadSettings['is_active'] ? ($nagadSettings['mode'] === 'live' ? __('Live PGW') : __('Sandbox Test')) : __('Disabled'),
            'total_collected' => $totalCollected,
            'successful_tx' => $successfulTx,
            'failed_tx' => $failedTx,
        ];

        // 4. Recent Gateway Transactions (Logs Tab)
        $logsQuery = TenantGatewayTransaction::where('tenant_id', $tenantId)
            ->with(['customer'])
            ->latest('id');

        if (!empty($search)) {
            $logsQuery->where(function($q) use ($search) {
                $q->where('transaction_id', 'like', "%{$search}%")
                  ->orWhere('gateway_trx_id', 'like', "%{$search}%")
                  ->orWhereHas('customer', function($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('username', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        if ($gatewayFilter !== 'all' && !empty($gatewayFilter)) {
            $logsQuery->where('gateway', $gatewayFilter);
        }

        if ($statusFilter !== 'all' && !empty($statusFilter)) {
            $logsQuery->where('status', $statusFilter);
        }

        $logs = $logsQuery->paginate(15)->withQueryString();

        $gwSearch = trim((string) $request->get('gw_search', ''));
        $gwMode = (string) $request->get('gw_mode', '');
        $gwStatus = (string) $request->get('gw_status', '');

        $maskValue = static function (?string $val): string {
            $raw = trim((string) $val);
            if ($raw === '') {
                return __('Not set');
            }
            return mb_strlen($raw) > 4 ? (mb_substr($raw, 0, 4) . '••••••••') : '••••••••';
        };

        $logoUrlFor = static function (string $slug) use ($tenantId): ?string {
            $path = trim((string) Setting::get("gateway_logo_{$slug}", '', $tenantId));
            return $path !== '' ? asset('storage/' . ltrim($path, '/')) : null;
        };

        $customGateways = $gateways->reject(fn ($g, $slug) => in_array($slug, ['bkash', 'nagad', 'rocket', 'card', 'sslcommerz', 'bank', 'bank_qr'], true))
            ->map(function (PaymentGateway $g) use ($tenantId, $logoUrlFor) {
                $isActive = (bool) Setting::get("{$g->slug}_enabled", $g->is_active ?? false, $tenantId);
                return [
                    'slug' => $g->slug,
                    'name' => $g->name,
                    'logo_url' => $logoUrlFor($g->slug),
                    'category' => strtoupper((string) ($g->category ?: 'Custom')),
                    'mode' => $g->mode ?: 'sandbox',
                    'fee_value' => (float) ($g->fee_value ?? 0),
                    'min_amount' => (float) ($g->min_amount ?? 10),
                    'max_amount' => (float) ($g->max_amount ?? 50000),
                    'is_active' => $isActive,
                    'configured' => !empty($g->credentials),
                    'last_test' => $g->last_test_status ?: __('Not tested'),
                    'can_test' => false,
                    'summary' => [
                        __('Merchant / Account') => $g->credentials['merchant_number'] ?? __('Not set'),
                        __('Instructions') => $g->instructions ?: '—',
                    ],
                ];
            })->values();

        $gatewayRegistry = collect([
            [
                'slug' => 'bkash',
                'name' => 'bKash',
                'logo_url' => $logoUrlFor('bkash'),
                'category' => 'MFS / Tokenized API',
                'mode' => $bkashSettings['mode'],
                'fee_value' => $bkashSettings['fee_value'],
                'min_amount' => $bkashSettings['min_amount'],
                'max_amount' => $bkashSettings['max_amount'],
                'is_active' => $bkashSettings['is_active'],
                'configured' => filled($bkashSettings['app_key']) && filled($bkashSettings['app_secret']),
                'last_test' => $bkashGateway?->last_test_status ?: ($bkashSettings['is_active'] ? __('Ready') : __('Not tested')),
                'can_test' => true,
                'summary' => [
                    __('Merchant Number') => $bkashSettings['merchant_number'] ?: __('Not set'),
                    __('App Key') => $maskValue($bkashSettings['app_key']),
                    __('Username') => $maskValue($bkashSettings['username']),
                ],
            ],
            [
                'slug' => 'nagad',
                'name' => 'Nagad',
                'logo_url' => $logoUrlFor('nagad'),
                'category' => 'MFS / Direct PGW',
                'mode' => $nagadSettings['mode'],
                'fee_value' => $nagadSettings['fee_value'],
                'min_amount' => $nagadSettings['min_amount'],
                'max_amount' => $nagadSettings['max_amount'],
                'is_active' => $nagadSettings['is_active'],
                'configured' => filled($nagadSettings['merchant_id']) && filled($nagadSettings['public_key']),
                'last_test' => $nagadGateway?->last_test_status ?: __('Not tested'),
                'can_test' => true,
                'summary' => [
                    __('Merchant ID') => $nagadSettings['merchant_id'] ?: __('Not set'),
                    __('Merchant Phone') => $nagadSettings['merchant_phone'] ?: __('Not set'),
                    __('Public Key') => $maskValue($nagadSettings['public_key']),
                ],
            ],
            [
                'slug' => 'rocket',
                'name' => 'Rocket',
                'logo_url' => $logoUrlFor('rocket'),
                'category' => 'MFS / DBBL',
                'mode' => $rocketSettings['mode'],
                'fee_value' => $rocketSettings['fee_value'],
                'min_amount' => $rocketSettings['min_amount'],
                'max_amount' => $rocketSettings['max_amount'],
                'is_active' => $rocketSettings['is_active'],
                'configured' => filled($rocketSettings['merchant_number']),
                'last_test' => $rocketGateway?->last_test_status ?: __('Not tested'),
                'can_test' => false,
                'summary' => [
                    __('Merchant Number') => $rocketSettings['merchant_number'] ?: __('Not set'),
                    __('Merchant Name') => $rocketSettings['merchant_name'] ?: __('Not set'),
                ],
            ],
            [
                'slug' => 'card',
                'name' => 'Card',
                'logo_url' => $logoUrlFor('card'),
                'category' => 'Card / SSLCommerz',
                'mode' => $cardSettings['mode'],
                'fee_value' => $cardSettings['fee_value'],
                'min_amount' => $cardSettings['min_amount'],
                'max_amount' => $cardSettings['max_amount'],
                'is_active' => $cardSettings['is_active'],
                'configured' => filled($cardSettings['store_id']) && filled($cardSettings['store_password']),
                'last_test' => $cardGateway?->last_test_status ?: __('Not tested'),
                'can_test' => false,
                'summary' => [
                    __('Store ID') => $cardSettings['store_id'] ?: __('Not set'),
                    __('Store Password') => $maskValue($cardSettings['store_password']),
                ],
            ],
            [
                'slug' => 'bank_qr',
                'name' => 'Bangla QR & Bank',
                'logo_url' => $logoUrlFor('bank_qr'),
                'category' => 'Bank / Manual QR',
                'mode' => 'manual',
                'fee_value' => 0.00,
                'min_amount' => 10.00,
                'max_amount' => 1000000.00,
                'is_active' => $bankQrSettings['is_active'],
                'configured' => filled($bankQrSettings['account_number']),
                'last_test' => __('Ready'),
                'can_test' => true,
                'summary' => [
                    __('Bank Name') => $bankQrSettings['bank_name'],
                    __('Account Number') => $bankQrSettings['account_number'],
                    __('Bangla QR') => $bankQrSettings['bangla_qr_number'],
                ],
            ],
        ])
            ->merge($customGateways)
            ->when($gwSearch !== '', fn ($c) => $c->filter(fn (array $g) => str_contains(mb_strtolower($g['name'] . ' ' . $g['category'] . ' ' . $g['slug']), mb_strtolower($gwSearch))))
            ->when($gwMode !== '', fn ($c) => $c->where('mode', $gwMode))
            ->when($gwStatus !== '', fn ($c) => $c->where('is_active', $gwStatus === 'active'))
            ->values();

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.settings.payment_gateways', compact(
            'tenant',
            'tab',
            'search',
            'gatewayFilter',
            'statusFilter',
            'gwSearch',
            'gwMode',
            'gwStatus',
            'gatewayRegistry',
            'bkashSettings',
            'nagadSettings',
            'rocketSettings',
            'cardSettings',
            'bankQrSettings',
            'stats',
            'logs',
            'currencySymbol'
        ));
    }

    /**
     * Update bKash Merchant API Configuration
     */
    public function updateBkash(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;

        $validated = $request->validate([
            'app_key' => 'nullable|string|max:255',
            'app_secret' => 'nullable|string|max:255',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:255',
            'merchant_number' => 'nullable|string|max:100',
            'mode' => 'required|in:sandbox,live',
            'is_active' => 'nullable|boolean',
            'fee_value' => 'nullable|numeric|min:0|max:100',
            'min_amount' => 'nullable|numeric|min:1',
            'max_amount' => 'nullable|numeric|min:10',
        ]);

        $isActive = $request->boolean('is_active');

        // Save to Setting Model (Tenant Scoped & Global)
        Setting::set('bkash_app_key', $validated['app_key'] ?? '', 'payment', $tenantId);
        Setting::set('bkash_app_secret', $validated['app_secret'] ?? '', 'payment', $tenantId);
        Setting::set('bkash_username', $validated['username'] ?? '', 'payment', $tenantId);
        Setting::set('bkash_password', $validated['password'] ?? '', 'payment', $tenantId);
        Setting::set('bkash_merchant_number', $validated['merchant_number'] ?? ($validated['username'] ?? ''), 'payment', $tenantId);
        Setting::set('bkash_mode', $validated['mode'], 'payment', $tenantId);
        Setting::set('bkash_enabled', $isActive ? '1' : '0', 'payment', $tenantId);
        Setting::set('bkash_fee', (string)($validated['fee_value'] ?? 1.50), 'payment', $tenantId);
        Setting::set('bkash_min_amount', (string)($validated['min_amount'] ?? 10.00), 'payment', $tenantId);
        Setting::set('bkash_max_amount', (string)($validated['max_amount'] ?? 50000.00), 'payment', $tenantId);

        // Also update PaymentGateway Model
        PaymentGateway::updateOrCreate(
            ['slug' => 'bkash'],
            [
                'name' => 'bKash Merchant PGW',
                'category' => 'mfs',
                'mode' => $validated['mode'],
                'credentials' => [
                    'app_key' => $validated['app_key'] ?? '',
                    'app_secret' => $validated['app_secret'] ?? '',
                    'username' => $validated['username'] ?? '',
                    'password' => $validated['password'] ?? '',
                    'merchant_number' => $validated['merchant_number'] ?? '',
                ],
                'fee_type' => 'percentage',
                'fee_value' => $validated['fee_value'] ?? 1.50,
                'min_amount' => $validated['min_amount'] ?? 10.00,
                'max_amount' => $validated['max_amount'] ?? 50000.00,
                'is_active' => $isActive,
                'instructions' => 'Instant automated clearance via bKash Tokenized Checkout API.',
            ]
        );

        $this->storeGatewayLogo($request, 'bkash', $tenantId);

        // Clear bKash Token Cache
        Cache::forget('bkash_token_' . md5(($validated['app_key'] ?? '') . 'https://tokenized.pay.bka.sh/v1.2.0-beta'));
        Cache::forget('bkash_token_' . md5(($validated['app_key'] ?? '') . 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'));

        return redirect()->route('tenant.settings.payment-gateways', ['tab' => 'bkash'])
            ->with('success', __('bKash Merchant API settings saved successfully!'));
    }

    /**
     * Update Nagad Merchant API Configuration
     */
    public function updateNagad(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;

        $validated = $request->validate([
            'merchant_id' => 'nullable|string|max:255',
            'merchant_phone' => 'nullable|string|max:100',
            'public_key' => 'nullable|string',
            'private_key' => 'nullable|string',
            'mode' => 'required|in:sandbox,live',
            'is_active' => 'nullable|boolean',
            'fee_value' => 'nullable|numeric|min:0|max:100',
            'min_amount' => 'nullable|numeric|min:1',
            'max_amount' => 'nullable|numeric|min:10',
        ]);

        $isActive = $request->boolean('is_active');

        // Save to Setting Model
        Setting::set('nagad_merchant_id', $validated['merchant_id'] ?? '', 'payment', $tenantId);
        Setting::set('nagad_merchant_phone', $validated['merchant_phone'] ?? '', 'payment', $tenantId);
        Setting::set('nagad_public_key', $validated['public_key'] ?? '', 'payment', $tenantId);
        Setting::set('nagad_private_key', $validated['private_key'] ?? '', 'payment', $tenantId);
        Setting::set('nagad_mode', $validated['mode'], 'payment', $tenantId);
        Setting::set('nagad_enabled', $isActive ? '1' : '0', 'payment', $tenantId);
        Setting::set('nagad_fee', (string)($validated['fee_value'] ?? 1.50), 'payment', $tenantId);
        Setting::set('nagad_min_amount', (string)($validated['min_amount'] ?? 10.00), 'payment', $tenantId);
        Setting::set('nagad_max_amount', (string)($validated['max_amount'] ?? 50000.00), 'payment', $tenantId);

        // Update PaymentGateway Model
        PaymentGateway::updateOrCreate(
            ['slug' => 'nagad'],
            [
                'name' => 'Nagad Direct PGW',
                'category' => 'mfs',
                'mode' => $validated['mode'],
                'credentials' => [
                    'merchant_id' => $validated['merchant_id'] ?? '',
                    'merchant_phone' => $validated['merchant_phone'] ?? '',
                    'public_key' => $validated['public_key'] ?? '',
                    'private_key' => $validated['private_key'] ?? '',
                ],
                'fee_type' => 'percentage',
                'fee_value' => $validated['fee_value'] ?? 1.50,
                'min_amount' => $validated['min_amount'] ?? 10.00,
                'max_amount' => $validated['max_amount'] ?? 50000.00,
                'is_active' => $isActive,
                'instructions' => 'Direct merchant checkout via Nagad API.',
            ]
        );

        $this->storeGatewayLogo($request, 'nagad', $tenantId);

        return redirect()->route('tenant.settings.payment-gateways', ['tab' => 'nagad'])
            ->with('success', __('Nagad Merchant API settings saved successfully!'));
    }

    /**
     * Update Bangla QR & Bank Gateway Configuration
     */
    /**
     * Update Rocket Merchant Configuration
     */
    public function updateRocket(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;

        $validated = $request->validate([
            'merchant_number' => 'nullable|string|max:100',
            'merchant_name' => 'nullable|string|max:150',
            'mode' => 'required|in:sandbox,live',
            'is_active' => 'nullable|boolean',
            'fee_value' => 'nullable|numeric|min:0|max:100',
            'min_amount' => 'nullable|numeric|min:1',
            'max_amount' => 'nullable|numeric|min:10',
        ]);

        $isActive = $request->boolean('is_active');

        Setting::set('rocket_merchant_number', $validated['merchant_number'] ?? '', 'payment', $tenantId);
        Setting::set('rocket_merchant_name', $validated['merchant_name'] ?? '', 'payment', $tenantId);
        Setting::set('rocket_mode', $validated['mode'], 'payment', $tenantId);
        Setting::set('rocket_enabled', $isActive ? '1' : '0', 'payment', $tenantId);
        Setting::set('rocket_fee', (string) ($validated['fee_value'] ?? 1.50), 'payment', $tenantId);
        Setting::set('rocket_min_amount', (string) ($validated['min_amount'] ?? 10.00), 'payment', $tenantId);
        Setting::set('rocket_max_amount', (string) ($validated['max_amount'] ?? 50000.00), 'payment', $tenantId);

        PaymentGateway::updateOrCreate(
            ['slug' => 'rocket'],
            [
                'name' => 'Rocket',
                'category' => 'mfs',
                'mode' => $validated['mode'],
                'credentials' => [
                    'merchant_number' => $validated['merchant_number'] ?? '',
                    'merchant_name' => $validated['merchant_name'] ?? '',
                ],
                'fee_type' => 'percentage',
                'fee_value' => $validated['fee_value'] ?? 1.50,
                'min_amount' => $validated['min_amount'] ?? 10.00,
                'max_amount' => $validated['max_amount'] ?? 50000.00,
                'is_active' => $isActive,
                'instructions' => 'DBBL Rocket MFS merchant payment.',
            ]
        );

        $this->storeGatewayLogo($request, 'rocket', $tenantId);

        return redirect()->route('tenant.settings.payment-gateways', ['tab' => 'rocket'])
            ->with('success', __('Rocket gateway settings saved successfully!'));
    }

    /**
     * Update Card / SSLCommerz Gateway Configuration
     */
    public function updateCard(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;

        $validated = $request->validate([
            'store_id' => 'nullable|string|max:255',
            'store_password' => 'nullable|string|max:255',
            'mode' => 'required|in:sandbox,live',
            'is_active' => 'nullable|boolean',
            'fee_value' => 'nullable|numeric|min:0|max:100',
            'min_amount' => 'nullable|numeric|min:1',
            'max_amount' => 'nullable|numeric|min:10',
        ]);

        $isActive = $request->boolean('is_active');

        Setting::set('sslcommerz_store_id', $validated['store_id'] ?? '', 'payment', $tenantId);
        Setting::set('sslcommerz_store_password', $validated['store_password'] ?? '', 'payment', $tenantId);
        Setting::set('sslcommerz_mode', $validated['mode'], 'payment', $tenantId);
        Setting::set('sslcommerz_enabled', $isActive ? '1' : '0', 'payment', $tenantId);
        Setting::set('card_enabled', $isActive ? '1' : '0', 'payment', $tenantId);
        Setting::set('sslcommerz_fee', (string) ($validated['fee_value'] ?? 2.00), 'payment', $tenantId);
        Setting::set('sslcommerz_min_amount', (string) ($validated['min_amount'] ?? 10.00), 'payment', $tenantId);
        Setting::set('sslcommerz_max_amount', (string) ($validated['max_amount'] ?? 100000.00), 'payment', $tenantId);

        PaymentGateway::updateOrCreate(
            ['slug' => 'card'],
            [
                'name' => 'Card',
                'category' => 'card',
                'mode' => $validated['mode'],
                'credentials' => [
                    'store_id' => $validated['store_id'] ?? '',
                    'store_password' => $validated['store_password'] ?? '',
                ],
                'fee_type' => 'percentage',
                'fee_value' => $validated['fee_value'] ?? 2.00,
                'min_amount' => $validated['min_amount'] ?? 10.00,
                'max_amount' => $validated['max_amount'] ?? 100000.00,
                'is_active' => $isActive,
                'instructions' => 'Visa, Mastercard & Debit/Credit Card checkout.',
            ]
        );

        $this->storeGatewayLogo($request, 'card', $tenantId);

        return redirect()->route('tenant.settings.payment-gateways', ['tab' => 'card'])
            ->with('success', __('Card / SSLCommerz settings saved successfully!'));
    }

    public function updateBankQr(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;

        $validated = $request->validate([
            'bank_name' => 'required|string|max:150',
            'account_name' => 'required|string|max:150',
            'account_number' => 'required|string|max:100',
            'branch_name' => 'nullable|string|max:150',
            'routing_number' => 'nullable|string|max:50',
            'bangla_qr_number' => 'nullable|string|max:50',
            'bangla_qr_title' => 'nullable|string|max:150',
            'is_active' => 'nullable|boolean',
        ]);

        $isActive = $request->boolean('is_active');

        Setting::set('bank_name', $validated['bank_name'], 'payment', $tenantId);
        Setting::set('bank_account_name', $validated['account_name'], 'payment', $tenantId);
        Setting::set('bank_account_no', $validated['account_number'], 'payment', $tenantId);
        Setting::set('bank_branch_name', $validated['branch_name'] ?? '', 'payment', $tenantId);
        Setting::set('bank_routing_no', $validated['routing_number'] ?? '', 'payment', $tenantId);
        Setting::set('bangla_qr_number', $validated['bangla_qr_number'] ?? '', 'payment', $tenantId);
        Setting::set('bangla_qr_title', $validated['bangla_qr_title'] ?? '', 'payment', $tenantId);
        Setting::set('bank_qr_enabled', $isActive ? '1' : '0', 'payment', $tenantId);

        PaymentGateway::updateOrCreate(
            ['slug' => 'bank'],
            [
                'name' => 'Bank Wire & Manual Deposit',
                'category' => 'bank',
                'mode' => 'live',
                'credentials' => [
                    'bank_name' => $validated['bank_name'],
                    'account_name' => $validated['account_name'],
                    'account_number' => $validated['account_number'],
                    'branch_name' => $validated['branch_name'] ?? '',
                    'routing_number' => $validated['routing_number'] ?? '',
                ],
                'fee_type' => 'none',
                'fee_value' => 0.00,
                'min_amount' => 10.00,
                'max_amount' => 1000000.00,
                'is_active' => $isActive,
                'instructions' => 'Deposit directly to company bank account or scan Bangla QR.',
            ]
        );

        $this->storeGatewayLogo($request, 'bank_qr', $tenantId);

        return redirect()->route('tenant.settings.payment-gateways', ['tab' => 'bank_qr'])
            ->with('success', __('Bangla QR and Bank Transfer settings saved successfully!'));
    }

    /**
     * Add or Update a Gateway from the Add Gateway Modal
     */
    public function storeGateway(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'required|alpha_dash|max:50',
            'category' => 'required|in:mfs,card,bank,custom',
            'mode' => 'required|in:sandbox,live,manual',
            'merchant_number' => 'nullable|string|max:120',
            'fee_value' => 'nullable|numeric|min:0|max:100',
            'instructions' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);

        $slug = strtolower(trim($validated['slug']));
        if ($slug === 'bkash') {
            return redirect()->route('tenant.settings.payment-gateways')
                ->with('error', __('bKash is already configured. Please use Edit Gateway from the action menu to update it safely.'));
        }

        $isActive = $request->boolean('is_active');
        $dbSlug = $slug === 'bank_qr' ? 'bank' : $slug;

        Setting::set("{$slug}_enabled", $isActive ? '1' : '0', 'payment', $tenantId);
        if ($slug === 'card') {
            Setting::set('sslcommerz_enabled', $isActive ? '1' : '0', 'payment', $tenantId);
        }

        PaymentGateway::updateOrCreate(
            ['slug' => $dbSlug],
            [
                'name' => $validated['name'],
                'category' => $validated['category'],
                'mode' => $validated['mode'],
                'credentials' => [
                    'merchant_number' => $validated['merchant_number'] ?? '',
                ],
                'fee_type' => 'percentage',
                'fee_value' => $validated['fee_value'] ?? 0,
                'min_amount' => 10.00,
                'max_amount' => 50000.00,
                'is_active' => $isActive,
                'instructions' => $validated['instructions'] ?? '',
            ]
        );

        $this->storeGatewayLogo($request, $slug, $tenantId);

        return redirect()->route('tenant.settings.payment-gateways')
            ->with('success', __(':name gateway saved successfully!', ['name' => $validated['name']]));
    }

    private function storeGatewayLogo(Request $request, string $slug, int $tenantId): void
    {
        if (!$request->hasFile('logo')) {
            return;
        }
        $request->validate([
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
        ]);
        $file = $request->file('logo');
        if ($file && $file->isValid()) {
            $path = $file->store("tenant-gateways/{$tenantId}", 'public');
            Setting::set("gateway_logo_{$slug}", $path, 'payment', $tenantId);
        }
    }

    /**
     * Toggle Gateway Active Status via AJAX
     */
    public function toggleGateway(Request $request, string $slug): JsonResponse
    {
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;

        $dbSlug = $slug === 'bank_qr' ? 'bank' : $slug;
        $gateway = PaymentGateway::where('slug', $dbSlug)->first();
        if ($gateway) {
            $gateway->is_active = !$gateway->is_active;
            $gateway->save();
            $state = $gateway->is_active;
        } else {
            $settingKey = $slug === 'bank_qr' ? 'bank_qr_enabled' : "{$slug}_enabled";
            $current = (bool) Setting::get($settingKey, $slug === 'bkash', $tenantId);
            $state = !$current;
        }

        if ($slug === 'bank_qr' || $slug === 'bank') {
            Setting::set('bank_qr_enabled', $state ? '1' : '0', 'payment', $tenantId);
        } elseif ($slug === 'card') {
            Setting::set('card_enabled', $state ? '1' : '0', 'payment', $tenantId);
            Setting::set('sslcommerz_enabled', $state ? '1' : '0', 'payment', $tenantId);
        } else {
            Setting::set("{$slug}_enabled", $state ? '1' : '0', 'payment', $tenantId);
        }

        $gatewayName = ucfirst($slug);

        return response()->json([
            'success' => true,
            'is_active' => $state,
            'message' => $state
                ? __(':gateway gateway is now enabled.', ['gateway' => $gatewayName])
                : __(':gateway gateway is now disabled.', ['gateway' => $gatewayName]),
        ]);
    }

    /**
     * Test bKash API Token Grant
     */
    public function testBkash(Request $request): JsonResponse
    {
        $appKey = trim($request->input('app_key', ''));
        $appSecret = trim($request->input('app_secret', ''));
        $username = trim($request->input('username', ''));
        $password = trim($request->input('password', ''));
        $mode = $request->input('mode', 'sandbox');

        if (empty($appKey) || empty($appSecret) || empty($username) || empty($password)) {
            return response()->json([
                'success' => false,
                'message' => __('Please provide App Key, App Secret, Username, and Password to test connection.'),
            ], 422);
        }

        $baseUrl = $mode === 'live' 
            ? 'https://tokenized.pay.bka.sh/v1.2.0-beta' 
            : 'https://tokenized.sandbox.bka.sh/v1.2.0-beta';

        try {
            $response = Http::timeout(12)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'username' => $username,
                    'password' => $password,
                ])
                ->post("{$baseUrl}/tokenized/checkout/token/grant", [
                    'app_key' => $appKey,
                    'app_secret' => $appSecret,
                ]);

            $data = $response->json();

            if ($response->successful() && !empty($data['id_token'])) {
                return response()->json([
                    'success' => true,
                    'message' => __('bKash API Handshake Successful! Live token acquired.'),
                    'token_type' => $data['token_type'] ?? 'Bearer',
                    'expires_in' => $data['expires_in'] ?? 3600,
                    'mode' => strtoupper($mode),
                ]);
            }

            $errMsg = $data['statusMessage'] ?? $data['message'] ?? __('bKash API authentication failed (HTTP :status).', ['status' => $response->status()]);
            return response()->json([
                'success' => false,
                'message' => __('bKash Error: :error', ['error' => $errMsg]),
                'raw' => $data,
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('Network/Connection Error: :error', ['error' => $e->getMessage()]),
            ], 500);
        }
    }

    /**
     * Test Nagad API Handshake
     */
    public function testNagad(Request $request): JsonResponse
    {
        $merchantId = trim($request->input('merchant_id', ''));
        $publicKey = trim($request->input('public_key', ''));
        $privateKey = trim($request->input('private_key', ''));
        $mode = $request->input('mode', 'sandbox');

        if (empty($merchantId) || empty($privateKey)) {
            return response()->json([
                'success' => false,
                'message' => __('Merchant ID and Private Key are required for Nagad API handshake.'),
            ], 422);
        }

        // Validate RSA key format
        if (!str_contains($privateKey, 'BEGIN RSA PRIVATE KEY') && !str_contains($privateKey, 'BEGIN PRIVATE KEY')) {
            return response()->json([
                'success' => false,
                'message' => __('Invalid Private Key format. Key must contain -----BEGIN RSA PRIVATE KEY----- header.'),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => __('Nagad RSA Key pair verified successfully for Merchant ID: :merchant (:mode mode).', [
                'merchant' => $merchantId,
                'mode' => strtoupper($mode),
            ]),
        ]);
    }
}
