<?php

namespace App\Http\Controllers\Tenant\Collector;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesActiveTenant;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerPayment;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantDailyCashHandover;
use App\Services\Billing\CustomerPaymentService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class TenantCollectorPaymentController extends Controller
{
    use ResolvesActiveTenant;

    /**
     * Collect bill from customer on field (Unified Engine).
     */
    public function collectBill(Request $request, CustomerPaymentService $paymentService): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $tenant = $this->getTenant();
        $tenantId = $tenant?->id;
        $canSetCustomPaymentDate = $user?->isSuperAdmin() === true;
        $canEditCollectionAmount = $user?->isIspAdmin() === true || in_array($user?->role, ['isp_manager'], true);
        $canEditDiscount = $canEditCollectionAmount;

        $request->validate([
            'customer_id' => 'required|exists:tenant_customers,id',
            'invoice_id' => 'nullable|integer|exists:tenant_customer_invoices,id',
            'return_to' => 'nullable|string|max:30',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => ['required', 'string', Rule::in(CustomerPaymentService::ALLOWED_METHODS)],
            'trx_id' => 'nullable|string|max:100',
            'request_key' => 'nullable|uuid',
            'discount' => 'nullable|numeric|min:0',
            'months' => 'nullable|integer|min:1|max:36',
            'payment_mode' => 'nullable|string|in:due,monthly,partial,advance,custom',
            'use_original_expiry' => 'nullable',
            'extend_validity' => 'nullable',
            'reactivate_line' => 'nullable',
            'send_sms' => 'nullable',
            'notes' => 'nullable|string|max:500',
            'payment_date' => 'nullable|date_format:Y-m-d|before_or_equal:today',
        ]);

        if ($request->input('payment_method') !== 'cash') {
            throw ValidationException::withMessages([
                'payment_method' => __('Collector payments must use Cash in Hand.'),
            ]);
        }

        if ($request->filled('payment_date') && ! $canSetCustomPaymentDate) {
            abort(403, __('Only an administrator can set a custom payment date.'));
        }

        $amount = round((float) $request->amount, 2);
        $discount = round((float) ($request->discount ?? 0), 2);
        if (! $canEditDiscount) {
            $discount = 0.0;
        }
        $months = (int) ($request->months ?: 1);
        $requestKey = trim((string) ($request->request_key ?? ''));
        $invoiceId = $request->integer('invoice_id');
        if ($invoiceId > 0 && $requestKey === '') {
            throw ValidationException::withMessages([
                'request_key' => __('A unique payment request key is required for invoice collection.'),
            ]);
        }
        $amountCustomer = TenantCustomer::where('tenant_id', $tenant->id)
            ->with('package')
            ->whereKey((int) $request->customer_id)
            ->firstOrFail();
        $isResellerCustomer = ! empty($amountCustomer->reseller_id);
        $useOriginalExpiry = $request->has('use_original_expiry')
            ? filter_var($request->use_original_expiry, FILTER_VALIDATE_BOOLEAN)
            : true;
        if (! $canEditCollectionAmount || $isResellerCustomer) {
            $amount = $invoiceId > 0
                ? (float) (TenantCustomerInvoice::where('tenant_id', $tenant->id)->where('customer_id', $amountCustomer->id)->whereKey($invoiceId)->value('due_amount') ?? 0)
                : (float) ($amountCustomer->due_amount > 0 ? $amountCustomer->due_amount : ($amountCustomer->monthly_bill ?: ($amountCustomer->package?->price ?? 0)));
            abort_if($amount <= 0, 422, __('No payable amount is available for this customer.'));
        }
        if ($isResellerCustomer) {
            $discount = 0.0;
        }
        $returnTo = trim((string) ($request->input('return_to') ?? ''));
        $shouldExtendValidity = $request->has('extend_validity') ? filter_var($request->extend_validity, FILTER_VALIDATE_BOOLEAN) : true;
        $shouldReactivate = $request->has('reactivate_line') ? filter_var($request->reactivate_line, FILTER_VALIDATE_BOOLEAN) : true;
        $shouldSendSms = $request->has('send_sms') ? filter_var($request->send_sms, FILTER_VALIDATE_BOOLEAN) : true;
        $customPaymentDate = $request->filled('payment_date')
            ? $request->input('payment_date') . ' ' . now()->format('H:i:s')
            : null;
        $rawMode = (string) ($request->payment_mode ?? 'due');
        $policyMode = in_array($rawMode, ['due', 'advance', 'custom'], true) ? $rawMode : 'due';

        try {
            if ($invoiceId > 0) {
                $result = $paymentService->collectForInvoice(
                    tenant: $tenant,
                    actor: $user,
                    invoiceId: $invoiceId,
                    input: [
                        'amount' => $amount,
                        'discount' => $discount,
                        'payment_method' => $request->payment_method,
                        'transaction_id' => $request->trx_id ?: null,
                        'request_key' => $requestKey,
                        'notes' => $request->notes ?: null,
                        'send_sms' => $shouldSendSms,
                        'paid_at' => $customPaymentDate,
                        'use_original_expiry' => $useOriginalExpiry,
                    ],
                    request: $request,
                    invoiceScope: function ($q) use ($user, $request): void {
                        $q->where('customer_id', (int) $request->customer_id);
                        if (!empty($user?->reseller_id)) {
                            $q->where('reseller_id', (int) $user->reseller_id);
                        }
                    },
                );
            } else {
                $result = $paymentService->collectForCustomer(
                    tenant: $tenant,
                    actor: $user,
                    customerId: (int) $request->customer_id,
                    input: [
                        'amount' => $amount,
                        'discount' => $discount,
                        'payment_method' => $request->payment_method,
                        'mode' => $policyMode,
                        'months' => $months,
                        'transaction_id' => $request->trx_id ?: null,
                        'request_key' => $requestKey,
                        'notes' => $request->notes ?: "Field collection by {$user->name}",
                        'extend_validity' => $shouldExtendValidity,
                        'use_original_expiry' => $useOriginalExpiry,
                        'reactivate_line' => $shouldReactivate,
                        'send_sms' => $shouldSendSms,
                        'create_cycle_invoice_on_zero_due' => true,
                        'sync_network_always' => $shouldReactivate,
                        'audit_event' => 'COLLECTOR_BILL_COLLECTED',
                    ],
                    request: $request,
                    customerScope: function ($q) use ($user): void {
                        if (!empty($user?->reseller_id)) {
                            $q->where('reseller_id', (int) $user->reseller_id);
                        }
                    },
                );
            }

            $payment = $result['payment'];
            $customer = $result['customer'];

            $successMsg = $result['already_processed']
                ? __('This payment was already recorded as receipt :invoice.', ['invoice' => $payment->invoice_no])
                : "Payment of Tk " . number_format($amount, 2) . " collected successfully for {$customer->username}!";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'already_processed' => $result['already_processed'],
                    'message' => $successMsg,
                    'payment' => $payment,
                    'customer' => $customer,
                    'receipt_url' => route('tenant.collector.receipt', $payment->id),
                ]);
            }

            $redirectParams = ['customer' => $customer->id];
            if ($returnTo !== '') {
                $redirectParams['return_to'] = $returnTo;
            }

            return redirect()->route('tenant.collector.collect-page', $redirectParams)
                ->with('success', $successMsg)
                ->with('payment_success_id', $payment->id);

        } catch (ValidationException | ModelNotFoundException | HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error("Bill collection error: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => __('Unable to process the payment right now. Please try again or contact an administrator.'),
                ], 500);
            }

            return back()->with('error', __('Unable to process the payment right now. Please try again or contact an administrator.'));
        }
    }
}
