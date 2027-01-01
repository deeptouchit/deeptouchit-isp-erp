<?php

namespace App\Http\Controllers\Tenant\Reseller;

use App\Http\Controllers\Controller;
use App\Jobs\SendResellerRechargeSmsJob;
use App\Models\PaymentTransaction;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantReseller;
use App\Models\TenantResellerRecharge;
use App\Models\TenantResellerWalletTransaction;
use App\Models\User;
use App\Notifications\ResellerRechargePendingNotification;
use App\Notifications\ResellerRechargeStatusNotification;
use App\Services\NotificationScopeService;
use App\Services\Payment\BkashPaymentService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResellerRechargeController extends Controller
{
    public const ONLINE_RECHARGE_FEE = 5.00;

    private function normaliseDate(mixed $value): ?Carbon
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function isResellerPortal(): bool
    {
        abort_if(Auth::user()?->isResellerCollector(), 403, __('Unauthorized.'));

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
     * Display Reseller Recharge History & Approval Management.
     */
    public function index(Request $request): View
    {
        $isResellerPortal = $this->isResellerPortal();
        if ($isResellerPortal) {
            [$authUser, $scopedReseller, $tenant] = $this->getResellerData();
            $scopedResellerId = (int) $scopedReseller->id;
        } else {
            $tenant = Auth::user()?->tenant;
            if (!$tenant) {
                abort(404, __('Tenant record not found.'));
            }
            $scopedResellerId = null;
        }

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        $search = trim((string) $request->input('search', ''));
        $selectedResellerId = $isResellerPortal ? (string) $scopedResellerId : $request->input('reseller_id');
        if (!$isResellerPortal && $selectedResellerId !== null && $selectedResellerId !== '' && !ctype_digit((string) $selectedResellerId)) {
            $selectedResellerId = null;
        }
        $statusFilter = strtoupper((string) $request->input('status', ''));
        $statusFilter = in_array($statusFilter, ['PENDING', 'APPROVED', 'REJECTED'], true) ? $statusFilter : '';
        $methodFilter = strtoupper(trim((string) $request->input('payment_method', '')));
        $dateFrom = $this->normaliseDate($request->input('date_from'));
        $dateTo = $this->normaliseDate($request->input('date_to'));
        if ($dateFrom && $dateTo && $dateFrom->gt($dateTo)) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }
        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [15, 20, 50, 100], true)) {
            $perPage = 20;
        }

        // 1. Fetch Resellers for filter dropdown & modal (scoped for reseller portal)
        $allResellers = TenantReseller::where('tenant_id', $tenant->id)
            ->when($isResellerPortal, fn ($q) => $q->where('id', $scopedResellerId))
            ->orderBy('name')
            ->get();

        // 2. Query Recharges
        $query = TenantResellerRecharge::where('tenant_id', $tenant->id)
            ->with(['reseller', 'approver', 'creator']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('recharge_no', 'like', "%{$search}%")
                  ->orWhere('gateway_trx_id', 'like', "%{$search}%")
                  ->orWhere('payer_account', 'like', "%{$search}%")
                  ->orWhere('bank_name', 'like', "%{$search}%")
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

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        if ($methodFilter) {
            $query->where('payment_method', $methodFilter);
        }

        if ($dateFrom) {
            $query->where('created_at', '>=', $dateFrom->startOfDay());
        }

        if ($dateTo) {
            $query->where('created_at', '<=', $dateTo->endOfDay());
        }

        $recharges = $query->latest('id')->paginate($perPage)->withQueryString();

        // 2-Tier Filter State
        $activeMoreCount = 0;
        if (!empty($methodFilter)) $activeMoreCount++;
        if ($dateFrom) $activeMoreCount++;
        if ($dateTo) $activeMoreCount++;
        $isMoreOpen = $activeMoreCount > 0;

        // Distinct payment methods for filter
        $availableMethods = TenantResellerRecharge::where('tenant_id', $tenant->id)
            ->when($isResellerPortal, fn ($q) => $q->where('reseller_id', $scopedResellerId))
            ->whereNotNull('payment_method')
            ->distinct()
            ->pluck('payment_method');

        // 3. Compute 6-Card Metric KPIs
        $approvedQuery = TenantResellerRecharge::where('tenant_id', $tenant->id)
            ->when($isResellerPortal, fn ($q) => $q->where('reseller_id', $scopedResellerId))
            ->where('status', 'APPROVED');
        $totalRechargedEver = (float) (clone $approvedQuery)->sum('amount');

        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();
        $totalRechargedThisMonth = (float) (clone $approvedQuery)
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $startOfDay = Carbon::today()->startOfDay();
        $endOfDay = Carbon::today()->endOfDay();
        $totalRechargedToday = (float) (clone $approvedQuery)
            ->whereBetween('created_at', [$startOfDay, $endOfDay])
            ->sum('amount');

        $pendingQuery = TenantResellerRecharge::where('tenant_id', $tenant->id)
            ->when($isResellerPortal, fn ($q) => $q->where('reseller_id', $scopedResellerId))
            ->where('status', 'PENDING');
        $pendingCount = $pendingQuery->count();
        $pendingAmount = (float) $pendingQuery->sum('amount');

        $onlinePgwCount = (clone $approvedQuery)
            ->whereIn('payment_method', ['BKASH', 'BKASH_MERCHANT', 'NAGAD', 'NAGAD_MERCHANT', 'ROCKET', 'ROCKET_MERCHANT', 'UPAY', 'UPAY_MERCHANT', 'SHURJOPAY', 'AAMARPAY', 'SSLCOMMERZ', 'ONLINE_GATEWAY', 'ONLINE', 'CARD'])
            ->count();

        $bankAndCashCount = (clone $approvedQuery)
            ->whereIn('payment_method', ['BANK', 'BANK_TRANSFER', 'CASH', 'CHEQUE'])
            ->count();

        return view('tenant.resellers.wallets.recharge', compact(
            'tenant',
            'isResellerPortal',
            'currencySymbol',
            'recharges',
            'allResellers',
            'totalRechargedEver',
            'totalRechargedThisMonth',
            'totalRechargedToday',
            'pendingCount',
            'pendingAmount',
            'onlinePgwCount',
            'bankAndCashCount',
            'availableMethods',
            'activeMoreCount',
            'isMoreOpen',
            'search',
            'selectedResellerId',
            'statusFilter',
            'methodFilter',
            'dateFrom',
            'dateTo',
            'perPage'
        ));
    }

    /**
     * Store a new recharge record (Direct Approved or Pending Approval).
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalStore($request);
        }

        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $currency = $tenant->currency_symbol ?? '৳';

        $validated = $request->validate([
            'reseller_id' => 'required|exists:tenant_resellers,id',
            'amount' => 'required|numeric|min:1',
            'bonus_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|string|max:50',
            'gateway_trx_id' => 'nullable|string|max:100',
            'bank_name' => 'nullable|string|max:100',
            'bank_branch' => 'nullable|string|max:100',
            'bank_account_no' => 'nullable|string|max:100',
            'deposit_date' => 'nullable|date',
            'status' => 'required|in:APPROVED,PENDING',
            'notes' => 'nullable|string|max:255',
        ]);

        $amount = (float) $validated['amount'];
        $bonusAmount = (float) ($validated['bonus_amount'] ?? 0);
        $totalCredited = $amount + $bonusAmount;
        $status = $validated['status'];

        DB::beginTransaction();
        try {
            // Serialize wallet credits and transaction-number generation per tenant.
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $reseller = TenantReseller::where('tenant_id', $tenant->id)
                ->lockForUpdate()
                ->findOrFail($validated['reseller_id']);
            $rechargeNo = TenantResellerRecharge::generateRechargeNo($tenant->id);

            $recharge = TenantResellerRecharge::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $reseller->id,
                'recharge_no' => $rechargeNo,
                'amount' => $amount,
                'bonus_amount' => $bonusAmount,
                'total_credited' => $totalCredited,
                'payment_method' => $validated['payment_method'],
                'gateway_trx_id' => $validated['gateway_trx_id'] ?? null,
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_branch' => $validated['bank_branch'] ?? null,
                'bank_account_no' => $validated['bank_account_no'] ?? null,
                'deposit_date' => $validated['deposit_date'] ?? null,
                'status' => $status,
                'approved_by' => $status === 'APPROVED' ? Auth::id() : null,
                'approved_at' => $status === 'APPROVED' ? now() : null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            // If Approved immediately, credit wallet and record wallet transaction
            if ($status === 'APPROVED') {
                $balanceBefore = (float) $reseller->wallet_balance;
                $balanceAfter = $balanceBefore + $totalCredited;
                $reseller->update(['wallet_balance' => $balanceAfter]);

                $wtxId = TenantResellerWalletTransaction::generateTrxId($tenant->id);
                $description = $bonusAmount > 0
                    ? __('Recharge #:recharge_no (incl. :currency:bonus bonus)', [
                        'recharge_no' => $rechargeNo,
                        'currency' => $currency,
                        'bonus' => number_format($bonusAmount, 2),
                    ])
                    : __('Recharge #:recharge_no', ['recharge_no' => $rechargeNo]);

                TenantResellerWalletTransaction::create([
                    'tenant_id' => $tenant->id,
                    'reseller_id' => $reseller->id,
                    'trx_id' => $wtxId,
                    'type' => 'CREDIT',
                    'amount' => $totalCredited,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'payment_method' => $validated['payment_method'],
                    'reference_no' => $rechargeNo,
                    'reference_id' => $recharge->id,
                    'reference_type' => 'recharge',
                    'description' => $description,
                    'created_by' => Auth::id(),
                ]);
            }

            DB::commit();

            if ($status === 'APPROVED') {
                SendResellerRechargeSmsJob::dispatch((int) $tenant->id, (int) $recharge->id);
            }

            $msg = $status === 'APPROVED'
                ? __('Recharge #:recharge_no of :currency:amount successfully credited to :reseller!', [
                    'recharge_no' => $rechargeNo,
                    'currency' => $currency,
                    'amount' => number_format($totalCredited, 2),
                    'reseller' => $reseller->name,
                ])
                : __('Recharge request #:recharge_no of :currency:amount submitted for approval.', [
                    'recharge_no' => $rechargeNo,
                    'currency' => $currency,
                    'amount' => number_format($amount, 2),
                ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'recharge' => $recharge,
                ]);
            }

            return redirect()->route('tenant.resellers.recharge')->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            $errMsg = __('Failed to save recharge: :message', ['message' => $e->getMessage()]);
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errMsg], 500);
            }
            return back()->with('error', $errMsg);
        }
    }

    /**
     * Approve a pending recharge request.
     */
    public function approve(Request $request, int $id): JsonResponse
    {
        $tenant = Auth::user()?->tenant;
        abort_unless($tenant && !Auth::user()->isResellerUser(), 403, __('Unauthorized.'));

        $currency = $tenant->currency_symbol ?? '৳';

        DB::beginTransaction();
        try {
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $recharge = TenantResellerRecharge::where('tenant_id', $tenant->id)->lockForUpdate()->findOrFail($id);

            if ($recharge->status !== 'PENDING') {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => __('This recharge has already been processed.')], 422);
            }

            $reference = strtoupper(trim((string) $recharge->gateway_trx_id));
            if ($reference !== '' && TenantResellerRecharge::where('tenant_id', $tenant->id)
                ->whereKeyNot($recharge->id)
                ->whereRaw('UPPER(status) = ?', ['APPROVED'])
                ->whereRaw('UPPER(TRIM(gateway_trx_id)) = ?', [$reference])->exists()) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => __('This payment reference has already been credited.')], 422);
            }

            $reseller = TenantReseller::where('tenant_id', $tenant->id)->lockForUpdate()->findOrFail($recharge->reseller_id);
            $totalCredited = (float) $recharge->amount + (float) $recharge->bonus_amount;

            // Protect against retries or legacy partial commits that could credit twice.
            $existingCredit = TenantResellerWalletTransaction::where('tenant_id', $tenant->id)
                ->where('reseller_id', $reseller->id)
                ->where('type', 'CREDIT')
                ->where('reference_type', 'recharge')
                ->where('reference_id', $recharge->id)
                ->lockForUpdate()
                ->first();
            if ($existingCredit) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => __('This recharge has already been credited to the ledger.')], 422);
            }

            $balanceBefore = (float) $reseller->wallet_balance;
            $balanceAfter = $balanceBefore + $totalCredited;

            $reseller->update(['wallet_balance' => $balanceAfter]);

            $wtxId = TenantResellerWalletTransaction::generateTrxId($tenant->id);
            $description = $recharge->bonus_amount > 0
                ? __('Approved Recharge #:recharge_no (incl. :currency:bonus bonus)', [
                    'recharge_no' => $recharge->recharge_no,
                    'currency' => $currency,
                    'bonus' => number_format((float) $recharge->bonus_amount, 2),
                ])
                : __('Approved Recharge #:recharge_no', ['recharge_no' => $recharge->recharge_no]);

            TenantResellerWalletTransaction::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $reseller->id,
                'trx_id' => $wtxId,
                'type' => 'CREDIT',
                'amount' => $totalCredited,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'payment_method' => $recharge->payment_method,
                'reference_no' => $recharge->recharge_no,
                'reference_id' => $recharge->id,
                'reference_type' => 'recharge',
                'description' => $description,
                'created_by' => Auth::id(),
            ]);

            $recharge->update([
                'status' => 'APPROVED',
                'total_credited' => $totalCredited,
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            DB::commit();

            SendResellerRechargeSmsJob::dispatch((int) $tenant->id, (int) $recharge->id);

            // Notify Reseller Users
            try {
                $resellerUsers = User::where('tenant_id', $tenant->id)
                    ->where('reseller_id', $reseller->id)
                    ->get();

                if ($resellerUsers->isNotEmpty()) {
                    Notification::send($resellerUsers, new ResellerRechargeStatusNotification(
                        $recharge,
                        $reseller,
                        'APPROVED'
                    ));
                }
            } catch (\Throwable $e) {
                // Non-blocking notification fallback
            }

            return response()->json([
                'success' => true,
                'message' => __('Recharge #:recharge_no approved! :currency:amount credited to :reseller.', [
                    'recharge_no' => $recharge->recharge_no,
                    'currency' => $currency,
                    'amount' => number_format($totalCredited, 2),
                    'reseller' => $reseller->name,
                ]),
                'new_balance' => $balanceAfter,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return response()->json(['success' => false, 'message' => __('Recharge approval failed.')], 500);
        }
    }

    /**
     * Reject a pending recharge request.
     */
    public function reject(Request $request, int $id): JsonResponse
    {
        $tenant = Auth::user()?->tenant;
        abort_unless($tenant && !Auth::user()->isResellerUser(), 403, __('Unauthorized.'));

        $validated = $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        $recharge = TenantResellerRecharge::where('tenant_id', $tenant->id)->findOrFail($id);

        if ($recharge->status !== 'PENDING') {
            $statusMessage = match ($recharge->status) {
                'APPROVED' => __('This recharge has already been approved.'),
                'REJECTED' => __('This recharge has already been rejected.'),
                default => __('This recharge has already been processed.'),
            };

            return response()->json(['success' => false, 'message' => $statusMessage], 422);
        }

        $updated = TenantResellerRecharge::where('tenant_id', $tenant->id)
            ->whereKey($recharge->id)->where('status', 'PENDING')->update([
            'status' => 'REJECTED',
            'rejection_reason' => $validated['reason'],
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);
        if (!$updated) {
            return response()->json(['success' => false, 'message' => __('This recharge has already been processed.')], 422);
        }

        // Notify Reseller Users
        try {
            $reseller = $recharge->reseller;
            if ($reseller) {
                $resellerUsers = User::where('tenant_id', $tenant->id)
                    ->where('reseller_id', $reseller->id)
                    ->get();

                if ($resellerUsers->isNotEmpty()) {
                    Notification::send($resellerUsers, new ResellerRechargeStatusNotification(
                        $recharge,
                        $reseller,
                        'REJECTED',
                        $validated['reason']
                    ));
                }
            }
        } catch (\Throwable $e) {
            // Non-blocking notification fallback
        }

        return response()->json([
            'success' => true,
            'message' => __('Recharge #:recharge_no has been rejected.', ['recharge_no' => $recharge->recharge_no]),
        ]);
    }

    /**
     * Get Printable Receipt Payload.
     */
    public function receipt(int $id): JsonResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalReceipt($id);
        }

        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $recharge = TenantResellerRecharge::where('tenant_id', $tenant->id)
            ->with(['reseller', 'approver', 'creator', 'tenant'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'receipt' => [
                'id' => $recharge->id,
                'currency_symbol' => $tenant->currency_symbol ?? '৳',
                'recharge_no' => $recharge->recharge_no,
                'date' => $recharge->created_at->format('d M, Y h:i A'),
                'reseller_name' => $recharge->reseller?->name,
                'reseller_code' => $recharge->reseller?->code,
                'reseller_mobile' => $recharge->reseller?->mobile,
                'reseller_address' => $recharge->reseller?->address,
                'amount' => (float) $recharge->amount,
                'bonus_amount' => (float) $recharge->bonus_amount,
                'total_credited' => (float) $recharge->total_credited,
                'payment_method' => $recharge->payment_method_badge['label'],
                'gateway_trx_id' => $recharge->gateway_trx_id,
                'payer_account' => $recharge->payer_account,
                'bank_details' => $recharge->bank_name ? "{$recharge->bank_name} ({$recharge->bank_branch})" : null,
                'status' => $recharge->status,
                'status_badge' => $recharge->status_badge,
                'notes' => $recharge->notes,
                'approved_by_name' => $recharge->approver?->name,
                'tenant_name' => $tenant->company_name ?? $tenant->name,
                'tenant_phone' => $tenant->phone ?? '',
                'tenant_email' => $tenant->email ?? '',
                'tenant_address' => $tenant->address ?? '',
            ],
        ]);
    }

    /**
     * Dedicated Printable Recharge Receipt Voucher View.
     */
    public function printReceipt(int $id): View
    {
        if ($this->isResellerPortal()) {
            [$authUser, $reseller, $tenant] = $this->getResellerData();
            $query = TenantResellerRecharge::where('tenant_id', $tenant->id)
                ->where('reseller_id', $reseller->id)
                ->with(['reseller', 'approver', 'creator', 'tenant']);
        } else {
            $tenant = Auth::user()?->tenant;
            if (!$tenant) {
                abort(403, __('Unauthorized.'));
            }
            $query = TenantResellerRecharge::where('tenant_id', $tenant->id)
                ->with(['reseller', 'approver', 'creator', 'tenant']);
        }

        $recharge = $query->findOrFail($id);

        return view('tenant.resellers.wallets.recharge_print', compact('recharge', 'tenant'));
    }

    /**
     * Dedicated Online Wallet Recharge Page with active payment gateways.
     */
    public function onlineRechargePage(): View
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        $paymentSettings = Setting::getGroup('payment', $tenant->id);
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        $logoUrlFor = static function (string $slug) use ($tenant): ?string {
            $path = trim((string) Setting::get("gateway_logo_{$slug}", '', $tenant->id));
            return $path !== '' ? asset('storage/' . ltrim($path, '/')) : null;
        };

        $builtInGateways = [
            [
                'key' => 'bkash',
                'name' => 'bKash',
                'subtitle' => __('MFS / Tokenized API'),
                'icon' => 'fas fa-mobile-screen',
                'badge' => __('Instant'),
                'logo_url' => $logoUrlFor('bkash'),
                'enabled' => ($paymentSettings['bkash_enabled'] ?? '0') == '1',
            ],
            [
                'key' => 'nagad',
                'name' => 'Nagad',
                'subtitle' => __('MFS / Direct PGW'),
                'icon' => 'fas fa-wallet',
                'badge' => __('MFS'),
                'logo_url' => $logoUrlFor('nagad'),
                'enabled' => ($paymentSettings['nagad_enabled'] ?? '0') == '1',
            ],
            [
                'key' => 'rocket',
                'name' => 'Rocket',
                'subtitle' => __('MFS / DBBL'),
                'icon' => 'fas fa-rocket',
                'badge' => __('MFS'),
                'logo_url' => $logoUrlFor('rocket'),
                'enabled' => ($paymentSettings['rocket_enabled'] ?? '0') == '1',
            ],
            [
                'key' => 'card',
                'name' => 'Card / SSLCommerz',
                'subtitle' => __('Cards, Mobile & Net Banking'),
                'icon' => 'fas fa-credit-card',
                'badge' => __('PGW'),
                'logo_url' => $logoUrlFor('card'),
                'enabled' => ($paymentSettings['card_enabled'] ?? '0') == '1' || ($paymentSettings['sslcommerz_enabled'] ?? '0') == '1',
            ],
            [
                'key' => 'bank_qr',
                'name' => 'Bangla QR & Bank',
                'subtitle' => __('QR & Bank Transfer'),
                'icon' => 'fas fa-qrcode',
                'badge' => __('QR / Bank'),
                'logo_url' => $logoUrlFor('bank_qr'),
                'enabled' => ($paymentSettings['bank_qr_enabled'] ?? '0') == '1',
            ],
        ];

        $builtInSlugs = ['bkash', 'nagad', 'rocket', 'card', 'bank_qr'];
        $customGateways = \App\Models\PaymentGateway::query()
            ->whereNotIn('slug', $builtInSlugs)
            ->get()
            ->map(function ($g) use ($tenant, $logoUrlFor) {
                $isActive = (bool) Setting::get("{$g->slug}_enabled", $g->is_active ?? false, $tenant->id);
                return [
                    'key' => $g->slug,
                    'name' => $g->name,
                    'subtitle' => strtoupper((string) ($g->category ?: 'Custom Gateway')),
                    'icon' => 'fas fa-building-columns',
                    'badge' => __('PGW'),
                    'logo_url' => $logoUrlFor($g->slug),
                    'enabled' => $isActive,
                ];
            })
            ->toArray();

        $activeGateways = array_values(array_filter(
            array_merge($builtInGateways, $customGateways),
            fn (array $gw) => !empty($gw['enabled'])
        ));

        return view('tenant.resellers.wallets.online_recharge', compact(
            'authUser',
            'reseller',
            'tenant',
            'activeGateways',
            'currencySymbol'
        ));
    }

    /**
     * Delete a pending or rejected recharge request.
     */
    public function destroy(int $id): JsonResponse
    {
        if ($this->isResellerPortal()) {
            abort(403, __('Unauthorized.'));
        }

        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(403, __('Unauthorized.'));
        }

        $recharge = TenantResellerRecharge::where('tenant_id', $tenant->id)->findOrFail($id);

        if ($recharge->status === 'APPROVED') {
            return response()->json([
                'success' => false,
                'message' => __('Approved recharge cannot be deleted. Please use wallet adjustment if needed.'),
            ], 422);
        }

        $recharge->delete();

        return response()->json([
            'success' => true,
            'message' => __('Recharge record deleted successfully.'),
        ]);
    }

    private function filteredWalletRecords(Request $request, int $tenantId, int $resellerId): array
    {
        $search = trim($request->string('search')->toString());
        $status = strtoupper($request->string('status', 'all')->toString());
        $status = $status === 'ALL' ? 'all' : $status;
        $method = strtoupper($request->string('payment_method', 'all')->toString());
        $method = $method === 'ALL' ? 'all' : $method;
        $month = $request->string('month', 'all')->toString();
        $dates = $request->validate(['date_from' => 'nullable|date_format:Y-m-d', 'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from']);

        $query = TenantResellerRecharge::where('tenant_id', $tenantId)->where('reseller_id', $resellerId);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('recharge_no', 'like', "%{$search}%")
                  ->orWhere('gateway_trx_id', 'like', "%{$search}%")
                  ->orWhere('bank_name', 'like', "%{$search}%")
                  ->orWhere('bank_account_no', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($method !== 'all') {
            $query->where('payment_method', $method);
        }
        if (preg_match('/^\d{4}-(?:0[1-9]|1[0-2])$/', $month)) {
            $startOfMonth = Carbon::createFromFormat('!Y-m', $month);
            $query->whereBetween('created_at', [$startOfMonth, $startOfMonth->copy()->endOfMonth()]);
        }
        if (!empty($dates['date_from'])) {
            $query->where('created_at', '>=', Carbon::parse($dates['date_from'])->startOfDay());
        }
        if (!empty($dates['date_to'])) {
            $query->where('created_at', '<=', Carbon::parse($dates['date_to'])->endOfDay());
        }

        return [$query, $search, $status, $method, $month];
    }

    private function resellerPortalIndex(Request $request): View
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        $resellerId = $reseller->id;
        $tenantId = $tenant->id;

        [$query, $search, $status, $method, $month] = $this->filteredWalletRecords($request, $tenantId, $resellerId);
        $pageSizes = [10, 15, 20, 30, 50, 100, 250, 500];
        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, $pageSizes, true)) {
            $perPage = 20;
        }

        $filteredTotals = clone $query;
        $recharges = $query->with(['approver', 'creator'])->latest('id')->paginate($perPage)->withQueryString();

        $walletBalance = (float) ($reseller->wallet_balance ?? 0);
        $creditLimit = (float) ($reseller->credit_limit ?? 0);
        $totalAvailable = (float) ($reseller->total_available_balance ?? ($walletBalance + $creditLimit));

        $stats = [
            'wallet_balance' => $walletBalance,
            'credit_limit' => $creditLimit,
            'total_available' => $totalAvailable,
            'approved_amount' => (float) (clone $filteredTotals)->where('status', 'APPROVED')->sum('total_credited'),
            'pending_amount' => (float) (clone $filteredTotals)->where('status', 'PENDING')->sum('amount'),
            'total_count' => (int) (clone $filteredTotals)->count(),
        ];

        $availableMonths = TenantResellerRecharge::where('tenant_id', $tenantId)
            ->where('reseller_id', $resellerId)
            ->selectRaw((new TenantResellerRecharge)->getConnection()->getDriverName() === 'sqlite'
                ? "DISTINCT strftime('%Y-%m', created_at) as m"
                : "DISTINCT DATE_FORMAT(created_at, '%Y-%m') as m")
            ->orderByDesc('m')
            ->pluck('m')
            ->filter()
            ->values();

        $availableMethods = TenantResellerRecharge::where('tenant_id', $tenantId)
            ->where('reseller_id', $resellerId)
            ->whereNotNull('payment_method')
            ->distinct()
            ->pluck('payment_method')
            ->filter()
            ->values();

        $pendingCheckouts = PaymentTransaction::where('tenant_id', $tenantId)
            ->where('gateway', 'bkash')->where('payment_method', 'reseller_wallet')
            ->where('gateway_response->reseller_id', $resellerId)
            ->where('status', 'pending')->latest('id')->limit(10)->get();

        $paymentSettings = Setting::getGroup('payment', $tenantId);
        $bkashApiEnabled = !empty($paymentSettings['bkash_app_key']) && !empty($paymentSettings['bkash_app_secret']) && ($paymentSettings['bkash_enabled'] ?? '1') == '1';

        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $isResellerPortal = true;
        $allResellers = collect([$reseller]);

        $approvedResellerQuery = TenantResellerRecharge::where('tenant_id', $tenantId)
            ->where('reseller_id', $resellerId)
            ->where('status', 'APPROVED');
        $totalRechargedEver = (float) (clone $approvedResellerQuery)->sum('amount');
        $totalRechargedThisMonth = (float) (clone $approvedResellerQuery)
            ->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
            ->sum('amount');
        $totalRechargedToday = (float) (clone $approvedResellerQuery)
            ->whereDate('created_at', Carbon::today())
            ->sum('amount');

        $pendingResellerQuery = TenantResellerRecharge::where('tenant_id', $tenantId)
            ->where('reseller_id', $resellerId)
            ->where('status', 'PENDING');
        $pendingCount = (int) (clone $pendingResellerQuery)->count();
        $pendingAmount = (float) (clone $pendingResellerQuery)->sum('amount');

        $onlinePgwCount = (int) TenantResellerRecharge::where('tenant_id', $tenantId)
            ->where('reseller_id', $resellerId)
            ->whereIn('payment_method', ['BKASH', 'BKASH_MERCHANT', 'NAGAD', 'NAGAD_MERCHANT', 'SSLCOMMERZ', 'ROCKET', 'ROCKET_MERCHANT', 'UPAY', 'UPAY_MERCHANT', 'SHURJOPAY', 'AAMARPAY', 'ONLINE_GATEWAY', 'ONLINE', 'CARD'])
            ->count();
        $bankAndCashCount = (int) TenantResellerRecharge::where('tenant_id', $tenantId)
            ->where('reseller_id', $resellerId)
            ->whereIn('payment_method', ['BANK', 'BANK_TRANSFER', 'CASH'])
            ->count();
        $selectedResellerId = $resellerId;
        $statusFilter = $status;
        $methodFilter = $method;
        $dateFrom = $request->input('date_from', '');
        $dateTo = $request->input('date_to', '');
        $activeMoreCount = ($methodFilter !== '' ? 1 : 0) + ($dateFrom !== '' ? 1 : 0) + ($dateTo !== '' ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        return view('tenant.resellers.wallets.recharge', compact(
            'authUser',
            'reseller',
            'allResellers',
            'tenant',
            'recharges',
            'stats',
            'totalRechargedEver',
            'totalRechargedThisMonth',
            'totalRechargedToday',
            'pendingCount',
            'pendingAmount',
            'onlinePgwCount',
            'bankAndCashCount',
            'availableMethods',
            'activeMoreCount',
            'isMoreOpen',
            'search',
            'selectedResellerId',
            'status',
            'statusFilter',
            'method',
            'methodFilter',
            'dateFrom',
            'dateTo',
            'month',
            'perPage',
            'pageSizes',
            'availableMonths',
            'bkashApiEnabled',
            'pendingCheckouts',
            'currencySymbol',
            'isResellerPortal'
        ));
    }

    private function resellerPortalStore(Request $request): JsonResponse|RedirectResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();

        $validated = $request->validate([
            'amount' => 'required|numeric|decimal:0,2|min:10|max:9999999999.99',
            'payment_method' => 'required|string|in:BKASH,NAGAD,ROCKET,BANK_TRANSFER,CASH,CARD,ONLINE_GATEWAY,BANGLA_QR',
            'gateway_trx_id' => 'nullable|string|max:100',
            'bank_name' => 'nullable|string|max:100',
            'bank_branch' => 'nullable|string|max:100',
            'bank_account_no' => 'nullable|string|max:100',
            'deposit_date' => 'nullable|date',
            'slip' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'notes' => 'nullable|string|max:500',
        ]);

        $reference = isset($validated['gateway_trx_id']) ? strtoupper(trim($validated['gateway_trx_id'])) : null;
        $validated['gateway_trx_id'] = $reference ?: null;

        if ($validated['payment_method'] !== 'CASH' && !$reference && !$request->hasFile('slip')) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'gateway_trx_id' => __('Enter the payment reference or attach a deposit slip.'),
            ]);
        }

        $recharge = DB::transaction(function () use ($request, $validated, $tenant, $reseller) {
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();

            if ($validated['gateway_trx_id'] && TenantResellerRecharge::where('tenant_id', $tenant->id)
                ->whereRaw('UPPER(TRIM(gateway_trx_id)) = ?', [$validated['gateway_trx_id']])->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'gateway_trx_id' => __('This payment reference has already been submitted.'),
                ]);
            }

            $slipPath = $request->hasFile('slip')
                ? $request->file('slip')->store("recharges/{$tenant->id}", 'public')
                : null;

            return TenantResellerRecharge::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $reseller->id,
                'recharge_no' => TenantResellerRecharge::generateRechargeNo($tenant->id),
                'amount' => (float) $validated['amount'],
                'bonus_amount' => 0.00,
                'total_credited' => 0,
                'payment_method' => $validated['payment_method'],
                'gateway_trx_id' => $validated['gateway_trx_id'] ?? null,
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_branch' => $validated['bank_branch'] ?? null,
                'bank_account_no' => $validated['bank_account_no'] ?? null,
                'deposit_date' => $validated['deposit_date'] ?? now()->toDateString(),
                'slip_path' => $slipPath,
                'status' => 'PENDING',
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);
        });

        $amount = (float) $recharge->amount;
        $rechargeNo = $recharge->recharge_no;

        try {
            $tenantAdmins = User::where('tenant_id', $tenant->id)->whereNull('reseller_id')->get();
            $tenantAdmins = app(NotificationScopeService::class)->filterRecipients($tenantAdmins, 'reseller_recharge_pending');
            if ($tenantAdmins->isNotEmpty()) {
                Notification::send($tenantAdmins, new ResellerRechargePendingNotification(
                    $recharge,
                    $reseller,
                    $amount,
                    $validated['payment_method'],
                    $validated['gateway_trx_id'] ?? null
                ));
            }
        } catch (\Throwable $e) {
            // Non-blocking notification fallback
        }

        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $successMsg = "Recharge request #{$rechargeNo} for {$currencySymbol}" . number_format($amount, 2) . ' submitted successfully! Please allow some time for approval.';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'recharge' => $recharge,
            ]);
        }

        return redirect()->route('tenant.resellers.recharge')->with('success', $successMsg);
    }

    private function resellerPortalReceipt(int $id): JsonResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();

        $recharge = TenantResellerRecharge::where('tenant_id', $tenant->id)
            ->where('reseller_id', $reseller->id)
            ->with(['approver', 'creator', 'tenant'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $recharge->id,
                'recharge_no' => $recharge->recharge_no,
                'amount' => (float) $recharge->amount,
                'bonus_amount' => (float) $recharge->bonus_amount,
                'total_credited' => (float) $recharge->total_credited,
                'payment_method' => $recharge->payment_method,
                'payment_method_label' => $recharge->payment_method_badge['label'] ?? $recharge->payment_method,
                'payment_method_badge' => $recharge->payment_method_badge,
                'gateway_trx_id' => $recharge->gateway_trx_id,
                'payer_account' => $recharge->payer_account,
                'bank_name' => $recharge->bank_name,
                'bank_branch' => $recharge->bank_branch,
                'bank_account_no' => $recharge->bank_account_no,
                'deposit_date' => $recharge->deposit_date ? $recharge->deposit_date->format('d M Y') : null,
                'slip_url' => $recharge->slip_path ? Storage::url($recharge->slip_path) : null,
                'status' => $recharge->status,
                'status_badge' => $recharge->status_badge,
                'rejection_reason' => $recharge->rejection_reason,
                'approved_by' => $recharge->approver?->name,
                'approved_at' => $recharge->approved_at ? $recharge->approved_at->format('d M Y, h:i A') : null,
                'notes' => $recharge->notes,
                'created_at' => $recharge->created_at ? $recharge->created_at->format('d M Y, h:i A') : null,
                'reseller_name' => $reseller->name,
                'reseller_code' => $reseller->code,
                'tenant_name' => $tenant->company_name ?? $tenant->name,
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        if ($this->isResellerPortal()) {
            [$authUser, $reseller, $tenant] = $this->getResellerData();
            [$query] = $this->filteredWalletRecords($request, $tenant->id, $reseller->id);
            $filename = 'wallet_recharges_' . ($reseller->code ?? 'RES') . '_' . now()->format('Ymd_His') . '.csv';
        } else {
            $tenant = Auth::user()?->tenant;
            abort_unless($tenant, 404, __('Tenant record not found.'));
            $query = TenantResellerRecharge::where('tenant_id', $tenant->id)->with('reseller');
            if ($search = $request->input('search')) {
                $query->where(function ($q) use ($search) {
                    $q->where('recharge_no', 'like', "%{$search}%")
                      ->orWhere('gateway_trx_id', 'like', "%{$search}%")
                      ->orWhere('payer_account', 'like', "%{$search}%")
                      ->orWhere('payment_method', 'like', "%{$search}%")
                      ->orWhereHas('reseller', fn ($rq) => $rq->where('name', 'like', "%{$search}%"));
                });
            }
            if (($resellerId = $request->input('reseller_id')) && ctype_digit((string) $resellerId)) {
                $query->where('reseller_id', (int) $resellerId);
            }
            if ($paymentMethod = strtoupper(trim((string) $request->input('payment_method', '')))) {
                if ($paymentMethod !== 'ALL') {
                    $query->where('payment_method', $paymentMethod);
                }
            }
            if ($status = $request->input('status')) {
                if (strtoupper($status) !== 'ALL') {
                    $query->where('status', strtoupper($status));
                }
            }
            if ($dateFrom = $request->input('date_from')) {
                $query->whereDate('created_at', '>=', $dateFrom);
            }
            if ($dateTo = $request->input('date_to')) {
                $query->whereDate('created_at', '<=', $dateTo);
            }
            $filename = 'wallet_recharges_all_' . now()->format('Ymd_His') . '.csv';
        }

        $recharges = $query->latest('id')->get();

        return response()->streamDownload(function () use ($recharges) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['#', 'Recharge No', 'Method', 'Transaction ID / Cheque', 'Payer Account', 'Bank / Branch', 'Amount', 'Bonus', 'Total Credited', 'Status', 'Deposit Date', 'Approved At', 'Requested At', 'Notes']);
            foreach ($recharges as $idx => $r) {
                fputcsv($handle, [
                    $idx + 1,
                    $r->recharge_no,
                    $r->payment_method,
                    $r->gateway_trx_id ?? 'N/A',
                    $r->payer_account ?? 'N/A',
                    $r->bank_name ? ($r->bank_name . ' (' . $r->bank_branch . ')') : 'N/A',
                    $r->amount,
                    $r->bonus_amount,
                    $r->total_credited,
                    $r->status,
                    $r->deposit_date ? $r->deposit_date->format('Y-m-d') : 'N/A',
                    $r->approved_at ? $r->approved_at->format('Y-m-d H:i') : 'N/A',
                    $r->created_at ? $r->created_at->format('Y-m-d H:i') : 'N/A',
                    $r->notes ?? '',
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
        if ($this->isResellerPortal()) {
            [$authUser, $reseller, $tenant] = $this->getResellerData();
            [$query, $search, $status, $method, $month] = $this->filteredWalletRecords($request, $tenant->id, $reseller->id);
        } else {
            $authUser = Auth::user();
            $tenant = $authUser?->tenant;
            abort_unless($tenant, 404, __('Tenant record not found.'));
            $reseller = null;
            $status = $request->input('status', 'all');
            $method = $request->input('payment_method', 'all');
            $month = $request->input('month', 'all');
            $query = TenantResellerRecharge::where('tenant_id', $tenant->id)->with('reseller');
            if ($search = $request->input('search')) {
                $query->where(function ($q) use ($search) {
                    $q->where('recharge_no', 'like', "%{$search}%")
                      ->orWhere('gateway_trx_id', 'like', "%{$search}%")
                      ->orWhere('payer_account', 'like', "%{$search}%")
                      ->orWhere('payment_method', 'like', "%{$search}%")
                      ->orWhereHas('reseller', fn ($rq) => $rq->where('name', 'like', "%{$search}%"));
                });
            }
            if (($resellerId = $request->input('reseller_id')) && ctype_digit((string) $resellerId)) {
                $query->where('reseller_id', (int) $resellerId);
            }
            if ($method && strtoupper($method) !== 'ALL') {
                $query->where('payment_method', strtoupper($method));
            }
            if ($status && $status !== 'all') {
                $query->where('status', strtoupper($status));
            }
            if ($dateFrom = $request->input('date_from')) {
                $query->whereDate('created_at', '>=', $dateFrom);
            }
            if ($dateTo = $request->input('date_to')) {
                $query->whereDate('created_at', '<=', $dateTo);
            }
        }

        $recharges = $query->with(['approver', 'creator'])->latest('id')->get();
        $totalApproved = $recharges->where('status', 'APPROVED')->sum('total_credited');
        $totalPending = $recharges->where('status', 'PENDING')->sum('amount');
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.resellers.wallets.recharge_statement_print', compact(
            'authUser',
            'reseller',
            'tenant',
            'recharges',
            'totalApproved',
            'totalPending',
            'currencySymbol',
            'month',
            'status',
            'method'
        ));
    }

    public function onlineRecharge(Request $request): JsonResponse|RedirectResponse
    {
        $this->getResellerData();

        $validated = $request->validate([
            'amount' => 'required|numeric|decimal:0,2|min:10|max:9999999999.99',
            'gateway_channel' => 'required|string|in:BKASH_MERCHANT,BANGLA_QR,BANK_GATEWAY,CARD,ONLINE_GATEWAY',
            'trx_id' => 'required|string|min:3|max:100',
            'bank_name' => 'nullable|string|max:100',
            'bank_account_no' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $walletCreditAmount = round((float) $validated['amount'], 2);
        $payableAmount = round($walletCreditAmount + self::ONLINE_RECHARGE_FEE, 2);
        $feeNote = 'Online Fee: ' . number_format(self::ONLINE_RECHARGE_FEE, 2) . ' | Total Payable: ' . number_format($payableAmount, 2);
        $combinedNotes = trim((string) ($validated['notes'] ?? ''));
        $combinedNotes = $combinedNotes !== '' ? "{$combinedNotes} ({$feeNote})" : $feeNote;

        $request->merge([
            'payment_method' => match ($validated['gateway_channel']) {
                'BKASH_MERCHANT' => 'BKASH',
                'BANK_GATEWAY' => 'BANK_TRANSFER',
                default => $validated['gateway_channel'],
            },
            'gateway_trx_id' => $validated['trx_id'],
            'notes' => $combinedNotes,
        ]);

        return $this->resellerPortalStore($request);
    }

    public function initiateBkashCheckout(Request $request): JsonResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();

        $validated = $request->validate([
            'amount' => 'required|numeric|decimal:0,2|min:10|max:99999999.99',
        ]);

        $walletCreditAmount = round((float) $validated['amount'], 2);
        $payableAmount = round($walletCreditAmount + self::ONLINE_RECHARGE_FEE, 2);
        $callbackUrl = route('tenant.resellers.recharge.bkash.callback');
        $result = BkashPaymentService::forTenant($tenant->id)->createResellerCheckoutSession(
            $payableAmount,
            (string) ($reseller->code ?? ('RES-' . $reseller->id)),
            $callbackUrl,
            $tenant->id
        );

        if ($result['success'] ?? false) {
            $paymentId = $result['payment_id'];

            PaymentTransaction::create([
                'tenant_id' => $tenant->id,
                'payment_method' => 'reseller_wallet',
                'gateway' => 'bkash',
                'transaction_reference' => 'reseller-bkash:' . $paymentId,
                'amount' => $payableAmount,
                'currency' => 'BDT',
                'status' => 'pending',
                'initiated_at' => now(),
                'gateway_response' => [
                    'reseller_id' => $reseller->id,
                    'payment_id' => $paymentId,
                    'merchant_invoice' => $result['merchant_invoice'],
                    'wallet_credit_amount' => $walletCreditAmount,
                    'gateway_fee' => self::ONLINE_RECHARGE_FEE,
                    'created_by' => $authUser->id,
                ],
            ]);

            return response()->json([
                'success' => true,
                'redirect_url' => $result['redirect_url'],
                'payment_id' => $paymentId,
                'wallet_credit_amount' => $walletCreditAmount,
                'gateway_fee' => self::ONLINE_RECHARGE_FEE,
                'payable_amount' => $payableAmount,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $result['message'] ?? 'Failed to initialize bKash gateway session. Please verify API credentials in Admin Settings.',
        ], 422);
    }

    public function handleBkashCallback(Request $request): RedirectResponse
    {
        [$authUser, $reseller, $tenant] = $this->getResellerData();
        $paymentId = trim($request->string('paymentID')->toString());
        if ($paymentId === '' || strlen($paymentId) > 200) {
            return redirect()->route('tenant.resellers.recharge')->with('error', __('Invalid bKash payment reference.'));
        }

        $session = PaymentTransaction::where('tenant_id', $tenant->id)
            ->where('transaction_reference', 'reseller-bkash:' . $paymentId)
            ->where('payment_method', 'reseller_wallet')
            ->where('gateway', 'bkash')
            ->first();
        if (!$session) {
            $legacyRecharge = TenantResellerRecharge::where('tenant_id', $tenant->id)
                ->where('reseller_id', $reseller->id)->where('status', 'APPROVED')
                ->where('payment_method', 'BKASH_MERCHANT')
                ->where('notes', 'like', 'Instant bKash API Checkout Clearance (PaymentID: ' . addcslashes($paymentId, '%_\\\\') . ', TrxID: %')
                ->first();
            if ($legacyRecharge) {
                return redirect()->route('tenant.resellers.recharge')->with('success', __('This recharge was already credited.'));
            }

            $legacy = Cache::get("bkash_reseller_session_{$paymentId}");
            abort_unless($legacy && (int) ($legacy['tenant_id'] ?? 0) === (int) $tenant->id
                && (int) ($legacy['reseller_id'] ?? 0) === (int) $reseller->id, 404);

            $session = PaymentTransaction::firstOrCreate(
                ['transaction_reference' => 'reseller-bkash:' . $paymentId],
                [
                    'tenant_id' => $tenant->id, 'payment_method' => 'reseller_wallet', 'gateway' => 'bkash',
                    'amount' => $legacy['amount'], 'currency' => 'BDT', 'status' => 'pending',
                    'initiated_at' => now(), 'gateway_response' => $legacy + ['payment_id' => $paymentId],
                ]
            );
        }

        abort_unless((int) $session->tenant_id === (int) $tenant->id
            && (int) ($session->gateway_response['reseller_id'] ?? 0) === (int) $reseller->id, 404);

        if ($session->status !== 'successful' && in_array($request->input('status'), ['cancel', 'failure'], true)) {
            return redirect()->route('tenant.resellers.recharge')->with('error', __('The checkout was cancelled or failed. You can check the payment status again.'));
        }

        $result = BkashPaymentService::forTenant($tenant->id)->executeResellerPayment($paymentId, $session, $request->input('status') === 'success');
        if ($result['success'] ?? false) {
            Cache::forget("bkash_reseller_session_{$paymentId}");
            $amount = number_format((float) ($result['recharge']->amount ?? $session->amount), 2);
            $trxId = $result['trx_id'] ?? $paymentId;
            $newBalance = number_format((float) ($result['new_balance'] ?? 0), 2);
            $rechargeNo = $result['recharge']->recharge_no ?? '';
            if (empty($result['already_processed']) && !empty($result['recharge']?->id)) {
                SendResellerRechargeSmsJob::dispatch((int) $tenant->id, (int) $result['recharge']->id);
            }
            $currencySymbol = $tenant->currency_symbol ?? '৳';
            return redirect()->route('tenant.resellers.recharge')->with('success', "Payment successful! Wallet credited with {$currencySymbol}{$amount} via bKash. Voucher #{$rechargeNo} generated (TrxID: {$trxId}). Updated Balance: {$currencySymbol}{$newBalance}");
        }

        return redirect()->route('tenant.resellers.recharge')->with('error', $result['message'] ?? 'Failed to complete bKash payment.');
    }
}
