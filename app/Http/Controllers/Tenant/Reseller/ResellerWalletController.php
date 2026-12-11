<?php

namespace App\Http\Controllers\Tenant\Reseller;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantReseller;
use App\Models\TenantResellerWalletTransaction;
use App\Services\Audit\FinancialAuditService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResellerWalletController extends Controller
{
    public function __construct(private readonly FinancialAuditService $audit) {}

    /**
     * Resolve the active Tenant safely.
     */
    protected function getTenant(): Tenant
    {
        $user = Auth::user();
        $tenant = $user?->tenant;
        if (!$tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }
        if (!$tenant) {
            abort(404, __('ISP Tenant record not found.'));
        }
        return $tenant;
    }

    /**
     * Display Reseller Wallets & Balances Management.
     */
    public function index(Request $request): View
    {
        $authUser = Auth::user();
        abort_if($authUser && $authUser->isResellerCollector(), 403, __('Unauthorized.'));

        $tenant = $this->getTenant();
        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $isResellerUser = (bool) ($authUser && $authUser->isResellerUser());

        $search = $request->input('search');
        $selectedResellerId = $isResellerUser ? (int) $authUser->reseller_id : $request->input('reseller_id');
        $balanceFilter = $request->input('balance_status');
        $billingType = $request->input('billing_type');
        $perPage = (int) $request->input('per_page', 20);
        if ($perPage <= 0 || $perPage > 500) {
            $perPage = 20;
        }

        // 1. Fetch All Resellers for dropdown filter (scoped for reseller users)
        $allResellers = TenantReseller::where('tenant_id', $tenant->id)
            ->when($isResellerUser, fn ($q) => $q->where('id', (int) $authUser->reseller_id))
            ->orderBy('name')
            ->get();

        // 2. Query Resellers for Wallets Grid
        $resellerQuery = TenantReseller::where('tenant_id', $tenant->id)
            ->when($isResellerUser, fn ($q) => $q->where('id', (int) $authUser->reseller_id));

        if ($search) {
            $resellerQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('prefix', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        if ($selectedResellerId) {
            $resellerQuery->where('id', $selectedResellerId);
        }

        if ($billingType) {
            $resellerQuery->where('billing_type', $billingType);
        }

        if ($balanceFilter === 'low') {
            $resellerQuery->where('wallet_balance', '>=', 0)->where('wallet_balance', '<', 1000);
        } elseif ($balanceFilter === 'healthy') {
            $resellerQuery->where('wallet_balance', '>=', 1000);
        } elseif ($balanceFilter === 'negative') {
            $resellerQuery->where('wallet_balance', '<', 0);
        }

        $resellers = $resellerQuery->orderBy('wallet_balance', 'desc')->paginate($perPage)->withQueryString();

        // 3. Calculate 6-Card Metric KPIs
        $totalWalletLiquidity = (float) $allResellers->sum('wallet_balance');
        $totalCreditLimits = (float) $allResellers->sum('credit_limit');
        $totalPurchasingPower = $totalWalletLiquidity + $totalCreditLimits;
        $lowBalanceCount = $allResellers->where('wallet_balance', '>=', 0)->where('wallet_balance', '<', 1000)->count();
        $overdrawnCount = $allResellers->where('wallet_balance', '<', 0)->count();
        $prepaidResellersCount = $allResellers->where('billing_type', 'PREPAID_WALLET')->count();

        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        $totalCreditedThisMonth = (float) TenantResellerWalletTransaction::where('tenant_id', $tenant->id)
            ->when($isResellerUser, fn ($q) => $q->where('reseller_id', (int) $authUser->reseller_id))
            ->where('type', 'CREDIT')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        // Tier-2 Secondary Filters Count (disabled when total controls <= 4)
        $activeMoreCount = 0;
        $isMoreOpen = false;

        return view('tenant.resellers.wallets.wallets', compact(
            'tenant',
            'currencySymbol',
            'resellers',
            'allResellers',
            'totalWalletLiquidity',
            'totalCreditLimits',
            'totalPurchasingPower',
            'lowBalanceCount',
            'overdrawnCount',
            'prepaidResellersCount',
            'totalCreditedThisMonth',
            'search',
            'selectedResellerId',
            'balanceFilter',
            'billingType',
            'activeMoreCount',
            'isMoreOpen',
            'perPage'
        ));
    }

    /**
     * Top-up (Credit), Deduct (Debit), or Set Exact Reseller Wallet Balance.
     */
    public function adjustBalance(Request $request): JsonResponse|RedirectResponse
    {
        $authUser = Auth::user();
        abort_if(! $authUser || $authUser->isResellerUser() || $authUser->isResellerCollector() || ! $authUser->hasPermission('resellers.wallet_adjust'), 403, __('Unauthorized.'));

        $tenant = $this->getTenant();
        $currency = $tenant->currency_symbol ?? '৳';

        $validated = $request->validate([
            'reseller_id' => 'required|exists:tenant_resellers,id',
            'type' => 'required|in:CREDIT,DEBIT,SET,credit,debit,set',
            'amount' => 'required|numeric|min:0|decimal:0,2',
            'payment_method' => 'nullable|string|max:50',
            'reference_no' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:255',
        ]);

        $inputAmount = (float) $validated['amount'];
        $type = strtoupper($validated['type']);
        TenantReseller::where('tenant_id', $tenant->id)->findOrFail($validated['reseller_id']);
        if ($type !== 'SET' && $inputAmount <= 0) {
            throw ValidationException::withMessages(['amount' => __('A positive wallet adjustment amount is required.')]);
        }

        try {
            [$reseller, $balanceAfter, $trx] = DB::transaction(function () use ($tenant, $validated, $type, $inputAmount, $currency, $request): array {
                $reseller = TenantReseller::where('tenant_id', $tenant->id)
                    ->lockForUpdate()->findOrFail($validated['reseller_id']);
                $balanceBefore = round((float) $reseller->wallet_balance, 2);
                $balanceAfter = match ($type) {
                    'CREDIT' => round($balanceBefore + $inputAmount, 2),
                    'DEBIT' => round($balanceBefore - $inputAmount, 2),
                    default => round($inputAmount, 2),
                };
                $difference = round($balanceAfter - $balanceBefore, 2);
                if ($difference === 0.0) {
                    throw ValidationException::withMessages(['amount' => __('The wallet balance is already at this amount.')]);
                }
                if ($balanceAfter < -round((float) $reseller->credit_limit, 2)) {
                    throw ValidationException::withMessages(['amount' => __('This debit exceeds the reseller wallet and approved credit limit.')]);
                }

                $txnAmount = abs($difference);
                $txnType = $difference > 0 ? 'CREDIT' : 'DEBIT';
                $defaultDescription = match ($type) {
                    'CREDIT' => __('Wallet Top-up of :currency:amount', [
                        'currency' => $currency,
                        'amount' => number_format($txnAmount, 2),
                    ]),
                    'DEBIT' => __('Wallet deduction of :currency:amount', [
                        'currency' => $currency,
                        'amount' => number_format($txnAmount, 2),
                    ]),
                    default => __('Manual balance set to :currency:amount', [
                        'currency' => $currency,
                        'amount' => number_format($balanceAfter, 2),
                    ]),
                };

                $reseller->update(['wallet_balance' => $balanceAfter]);
                $trx = TenantResellerWalletTransaction::create([
                    'tenant_id' => $tenant->id,
                    'reseller_id' => $reseller->id,
                    'trx_id' => 'WTX-' . Str::upper((string) Str::ulid()),
                    'type' => $txnType,
                    'amount' => $txnAmount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'payment_method' => ($validated['payment_method'] ?? null) ?: 'Cash',
                    'reference_no' => $validated['reference_no'] ?? null,
                    'description' => ($validated['description'] ?? null) ?: $defaultDescription,
                    'created_by' => Auth::id(),
                ]);
                $this->audit->record($tenant, 'RESELLER_WALLET_ADJUSTED', __('Reseller wallet adjusted.'), [
                    'reseller_id' => $reseller->id,
                    'transaction_id' => $trx->id,
                    'transaction_reference' => $trx->trx_id,
                    'type' => $type,
                    'amount' => $txnAmount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                ], $request);

                return [$reseller, $balanceAfter, $trx];
            }, 3);

            $formattedAmount = number_format($inputAmount, 2);
            $formattedBalance = number_format($balanceAfter, 2);

            if ($type === 'CREDIT') {
                $msg = __("Wallet for ':name' successfully recharged with :currency:amount. New Balance: :currency:balance.", [
                    'name' => $reseller->name,
                    'currency' => $currency,
                    'amount' => $formattedAmount,
                    'balance' => $formattedBalance,
                ]);
            } elseif ($type === 'DEBIT') {
                $msg = __("Wallet for ':name' successfully deducted by :currency:amount. New Balance: :currency:balance.", [
                    'name' => $reseller->name,
                    'currency' => $currency,
                    'amount' => $formattedAmount,
                    'balance' => $formattedBalance,
                ]);
            } else {
                $msg = __("Wallet for ':name' successfully adjusted to :currency:amount. New Balance: :currency:balance.", [
                    'name' => $reseller->name,
                    'currency' => $currency,
                    'amount' => $formattedAmount,
                    'balance' => $formattedBalance,
                ]);
            }

            if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'transaction' => $trx,
                    'new_balance' => $balanceAfter,
                    'wallet_balance' => $balanceAfter,
                ]);
            }

            return redirect()->route('tenant.resellers.wallets')->with('success', $msg);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Reseller wallet adjustment failed', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);
            $errorMsg = __('Transaction failed. Please try again or contact support.');
            if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
                return response()->json(['success' => false, 'message' => $errorMsg], 500);
            }
            return back()->with('error', $errorMsg);
        }
    }

    /**
     * Update Reseller Credit Limit & Overdraft Ceiling.
     */
    public function updateCreditLimit(Request $request): JsonResponse|RedirectResponse
    {
        $authUser = Auth::user();
        abort_if(! $authUser || $authUser->isResellerUser() || $authUser->isResellerCollector() || ! $authUser->hasPermission('resellers.wallet_credit_limit'), 403, __('Unauthorized.'));

        $tenant = $this->getTenant();
        $currency = $tenant->currency_symbol ?? '৳';

        $validated = $request->validate([
            'reseller_id' => 'required|exists:tenant_resellers,id',
            'credit_limit' => 'required|numeric|min:0|decimal:0,2',
        ]);

        $reseller = TenantReseller::where('tenant_id', $tenant->id)->findOrFail($validated['reseller_id']);
        DB::transaction(function () use ($tenant, $reseller, $validated, $request): void {
            $locked = TenantReseller::where('tenant_id', $tenant->id)->lockForUpdate()->findOrFail($reseller->id);
            $newLimit = round((float) $validated['credit_limit'], 2);
            if ((float) $locked->wallet_balance < -$newLimit) {
                throw ValidationException::withMessages([
                    'credit_limit' => __('The credit limit cannot be lower than the current overdraft.'),
                ]);
            }
            $oldLimit = (float) $locked->credit_limit;
            $locked->update(['credit_limit' => $newLimit]);
            $this->audit->record($tenant, 'RESELLER_WALLET_CREDIT_LIMIT_UPDATED', __('Reseller credit limit updated.'), [
                'reseller_id' => $locked->id,
                'old_limit' => $oldLimit,
                'new_limit' => $newLimit,
            ], $request);
        }, 3);

        $msg = __("Credit limit for ':name' updated to :currency:amount!", [
            'name' => $reseller->name,
            'currency' => $currency,
            'amount' => number_format((float) $validated['credit_limit'], 2),
        ]);

        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'credit_limit' => $validated['credit_limit'],
            ]);
        }

        return redirect()->route('tenant.resellers.wallets')->with('success', $msg);
    }
}
