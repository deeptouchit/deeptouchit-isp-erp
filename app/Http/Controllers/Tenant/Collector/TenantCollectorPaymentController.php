<?php

namespace App\Http\Controllers\Tenant\Collector;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesActiveTenant;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerPayment;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantDailyCashHandover;
use App\Services\Network\MikrotikApiService;
use App\Services\Network\RadiusService;
use App\Services\SmsService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TenantCollectorPaymentController extends Controller
{
    use ResolvesActiveTenant;

    /**
     * Collect bill from customer on field.
     */
    public function collectBill(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $tenant = $this->getTenant();
        $tenantId = $tenant?->id;

        $request->validate([
            'customer_id' => 'required|exists:tenant_customers,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|in:cash,bkash,nagad,rocket,bank,online,pos',
            'trx_id' => 'nullable|string|max:100',
            'request_key' => 'nullable|string|max:100',
            'discount' => 'nullable|numeric|min:0',
            'months' => 'nullable|integer|min:1|max:36',
            'payment_mode' => 'nullable|string|in:due,monthly,partial,advance,custom',
            'extend_validity' => 'nullable',
            'reactivate_line' => 'nullable',
            'send_sms' => 'nullable',
            'notes' => 'nullable|string|max:500',
        ]);

        $amount = round((float) $request->amount, 2);
        $discount = round((float) ($request->discount ?? 0), 2);
        $method = $request->payment_method;
        $months = (int) ($request->months ?: 1);
        $requestKey = trim((string) ($request->request_key ?? ''));
        $shouldExtendValidity = $request->has('extend_validity') ? filter_var($request->extend_validity, FILTER_VALIDATE_BOOLEAN) : true;
        $shouldReactivate = $request->has('reactivate_line') ? filter_var($request->reactivate_line, FILTER_VALIDATE_BOOLEAN) : true;
        $shouldSendSms = $request->has('send_sms') ? filter_var($request->send_sms, FILTER_VALIDATE_BOOLEAN) : true;

        DB::beginTransaction();
        try {
            $customer = TenantCustomer::where('tenant_id', $tenantId)
                ->where('id', $request->customer_id)
                ->with('package')
                ->lockForUpdate()
                ->firstOrFail();

            if ($requestKey !== '') {
                $existingPayment = TenantCustomerPayment::where('tenant_id', $tenantId)
                    ->where('request_key', $requestKey)
                    ->first();

                if ($existingPayment) {
                    DB::rollBack();
                    $msg = __('This payment was already recorded as receipt :invoice.', ['invoice' => $existingPayment->invoice_no]);
                    if ($request->wantsJson() || $request->ajax()) {
                        return response()->json([
                            'success' => true,
                            'already_processed' => true,
                            'message' => $msg,
                            'payment' => $existingPayment,
                            'customer' => $customer,
                            'receipt_url' => route('tenant.collector.receipt', $existingPayment->id),
                        ]);
                    }

                    return redirect()->route('tenant.collector.collect-page', $customer->id)
                        ->with('success', $msg)
                        ->with('payment_success_id', $existingPayment->id);
                }
            }

            // 1. Generate Invoice No
            $invoiceNo = 'REC-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
            if (method_exists(TenantCustomerPayment::class, 'generateInvoiceNo')) {
                try {
                    $invoiceNo = TenantCustomerPayment::generateInvoiceNo($tenantId);
                } catch (\Throwable $e) {}
            }

            $trxId = $request->trx_id ?: ('TRX-' . strtoupper(substr(md5(uniqid()), 0, 10)));

            // 2. Create payment record
            $paymentData = [
                'tenant_id' => $tenantId,
                'customer_id' => $customer->id,
                'reseller_id' => $customer->reseller_id ?? null,
                'invoice_no' => $invoiceNo,
                'billing_month' => Carbon::now()->format('F Y'),
                'amount' => $amount,
                'discount' => $discount,
                'payment_method' => $method,
                'transaction_id' => $trxId,
                'collected_by' => $user->id,
                'paid_at' => now(),
                'notes' => $request->notes ?: "Field collection by {$user->name}",
                'status' => 'approved',
            ];
            if ($requestKey !== '' && Schema::hasColumn('tenant_customer_payments', 'request_key')) {
                $paymentData['request_key'] = $requestKey;
            }
            $payment = TenantCustomerPayment::create($paymentData);

            // 3. Professional Accrual & Partial-Payment Accounting
            $totalRelief = round($amount + $discount, 2);
            $oldDue = max(0.0, round((float) ($customer->due_amount ?? 0), 2));
            $monthlyRate = max(0.0, round((float) ($customer->monthly_bill > 0 ? $customer->monthly_bill : ($customer->package?->price ?? 0)), 2));

            $openInvoices = class_exists(TenantCustomerInvoice::class)
                ? TenantCustomerInvoice::where('tenant_id', $tenantId)
                    ->where('customer_id', $customer->id)
                    ->whereIn('status', ['unpaid', 'partially_paid', 'due', 'overdue'])
                    ->orderBy('due_date', 'asc')
                    ->lockForUpdate()
                    ->get()
                : collect();

            $overpayment = 0.0;

            if ($oldDue <= 0 && $openInvoices->isEmpty() && $shouldExtendValidity && $monthlyRate > 0) {
                // New renewal cycle with no prior due: charge full cycle (monthlyRate * months), record shortfall as due, credit overpayment to balance
                $cycleCharge = round($monthlyRate * $months, 2);
                $payableAfterDiscount = max(0.0, round($cycleCharge - $discount, 2));
                $remainingDue = max(0.0, round($payableAfterDiscount - $amount, 2));
                $overpayment = max(0.0, round($amount - $payableAfterDiscount, 2));

                $customer->due_amount = $remainingDue;

                if (class_exists(TenantCustomerInvoice::class)) {
                    $billingMonth = Carbon::now()->format('Y-m');
                    $cycleInvoiceNo = TenantCustomerInvoice::generateInvoiceNo($tenantId, $billingMonth);
                    $paidTowardInvoice = min($amount, $payableAfterDiscount);

                    TenantCustomerInvoice::create([
                        'tenant_id' => $tenantId,
                        'customer_id' => $customer->id,
                        'reseller_id' => $customer->reseller_id,
                        'package_id' => $customer->package_id ?? $customer->internet_package_id,
                        'billing_month' => $billingMonth,
                        'invoice_no' => $cycleInvoiceNo,
                        'amount' => $cycleCharge,
                        'discount' => $discount,
                        'vat_tax' => 0.00,
                        'total_payable' => $payableAfterDiscount,
                        'paid_amount' => $paidTowardInvoice,
                        'due_amount' => $remainingDue,
                        'status' => $remainingDue > 0 ? 'partially_paid' : 'paid',
                        'issue_date' => Carbon::today(),
                        'due_date' => Carbon::today(),
                        'paid_at' => now(),
                        'payment_method' => $method,
                        'created_by' => $user->id,
                        'notes' => "POS Renewal Payment #{$payment->id} ({$trxId})",
                        'auto_generated' => false,
                    ]);
                }
            } else {
                // Settle existing due / open invoices FIFO
                $customer->due_amount = max(0.0, round($oldDue - $totalRelief, 2));
                $overpayment = max(0.0, round($totalRelief - $oldDue, 2));

                if ($openInvoices->isNotEmpty()) {
                    $remainingRelief = $totalRelief;
                    foreach ($openInvoices as $inv) {
                        if ($remainingRelief <= 0) {
                            break;
                        }
                        $invPayable = max(0.0, round((float) $inv->total_payable - (float) $inv->paid_amount, 2));
                        if ($remainingRelief >= $invPayable) {
                            $inv->paid_amount = $inv->total_payable;
                            $inv->due_amount = 0.00;
                            $inv->status = 'paid';
                            $remainingRelief = round($remainingRelief - $invPayable, 2);
                        } else {
                            $inv->paid_amount = round((float) $inv->paid_amount + $remainingRelief, 2);
                            $inv->due_amount = max(0.0, round((float) $inv->total_payable - (float) $inv->paid_amount, 2));
                            $inv->status = 'partially_paid';
                            $remainingRelief = 0.0;
                        }
                        $inv->paid_at = now();
                        $inv->payment_method = $method;
                        $inv->save();
                    }
                } elseif (class_exists(TenantCustomerInvoice::class)) {
                    $billingMonth = Carbon::now()->format('Y-m');
                    $cycleInvoiceNo = TenantCustomerInvoice::generateInvoiceNo($tenantId, $billingMonth);
                    TenantCustomerInvoice::create([
                        'tenant_id' => $tenantId,
                        'customer_id' => $customer->id,
                        'reseller_id' => $customer->reseller_id,
                        'package_id' => $customer->package_id ?? $customer->internet_package_id,
                        'billing_month' => $billingMonth,
                        'invoice_no' => $cycleInvoiceNo,
                        'amount' => $amount,
                        'discount' => $discount,
                        'vat_tax' => 0.00,
                        'total_payable' => $amount,
                        'paid_amount' => $amount,
                        'due_amount' => 0.00,
                        'status' => 'paid',
                        'issue_date' => Carbon::today(),
                        'due_date' => Carbon::today(),
                        'paid_at' => now(),
                        'payment_method' => $method,
                        'created_by' => $user->id,
                        'notes' => "POS Bill Collection Payment #{$payment->id} ({$trxId})",
                        'auto_generated' => false,
                    ]);
                }
            }

            // Credit overpayment to advance wallet balance when applicable
            if ($overpayment > 0 && $oldDue <= 0) {
                if (Schema::hasColumn('tenant_customers', 'advance_amount')) {
                    $customer->advance_amount = round((float) ($customer->advance_amount ?? 0) + $overpayment, 2);
                } elseif (Schema::hasColumn('tenant_customers', 'wallet_balance')) {
                    $customer->wallet_balance = round((float) ($customer->wallet_balance ?? 0) + $overpayment, 2);
                } elseif (Schema::hasColumn('tenant_customers', 'balance')) {
                    $customer->balance = round((float) ($customer->balance ?? 0) + $overpayment, 2);
                }
            }

            // 4. Validity Extension Logic
            if ($shouldExtendValidity && $months > 0) {
                $baseExpiry = ($customer->expiry_date && Carbon::parse($customer->expiry_date)->isFuture())
                    ? Carbon::parse($customer->expiry_date)
                    : Carbon::today();
                $customer->expiry_date = $baseExpiry->addMonths($months)->endOfDay();
            }

            // 5. Update Status to Active
            if ($shouldReactivate || $customer->due_amount <= 0) {
                $customer->status = 'active';
            }
            $customer->save();

            DB::commit();

            // 7. MikroTik RouterOS & FreeRADIUS Live Re-Activation
            if ($shouldReactivate) {
                try {
                    if (class_exists(RadiusService::class)) {
                        $radiusService = new RadiusService();
                        $radiusService->syncCustomerSubscriber($customer);
                    }
                } catch (\Throwable $rEx) {
                    Log::warning("Radius activation skipped: " . $rEx->getMessage());
                }

                try {
                    if (class_exists(MikrotikApiService::class) && $customer->router_id) {
                        $mikrotikApi = new MikrotikApiService();
                        $mikrotikApi->syncCustomerSecret($customer);
                        $mikrotikApi->enableCustomerSecret($customer);
                        $mikrotikApi->kickCustomerSession($customer);
                    }
                } catch (\Throwable $mEx) {
                    Log::warning("MikroTik activation skipped: " . $mEx->getMessage());
                }
            }

            // 8. SMS Confirmation Dispatch
            if ($shouldSendSms && !empty($customer->phone)) {
                try {
                    $companyName = $tenant->company_name ?? $tenant->name ?? 'ISP Network';
                    $expiryStr = $customer->expiry_date ? Carbon::parse($customer->expiry_date)->format('d M Y') : 'N/A';
                    $smsMsg = "Dear {$customer->name}, Tk " . number_format($amount, 2) . " received for bill. Rem Due: Tk " . number_format($customer->due_amount, 2) . ". Expiry: {$expiryStr}. Thank you, {$companyName}";
                    
                    if (class_exists(SmsService::class)) {
                        DB::afterCommit(fn () => rescue(fn () => SmsService::send($customer->phone, $smsMsg, tenantId: $tenantId)));
                    }
                } catch (\Throwable $smsEx) {
                    Log::warning("SMS dispatch failed: " . $smsEx->getMessage());
                }
            }

            $successMsg = "Payment of Tk " . number_format($amount, 2) . " collected successfully for {$customer->username}!";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMsg,
                    'payment' => $payment,
                    'customer' => $customer,
                    'receipt_url' => route('tenant.collector.receipt', $payment->id),
                ]);
            }

            return redirect()->route('tenant.collector.collect-page', $customer->id)
                ->with('success', $successMsg)
                ->with('payment_success_id', $payment->id);

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Bill collection error: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to process payment: ' . $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Failed to process payment: ' . $e->getMessage());
        }
    }
}
