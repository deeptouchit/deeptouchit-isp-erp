<?php

namespace App\Services\Billing;

use App\Mail\SaasInvoiceMail;
use App\Models\SaasInvoice;
use App\Services\Sms\SmsTrackerService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Models\FinancialLedgerEntry;
use App\Models\PaymentTransaction;
use App\Models\SubscriptionInvoiceItem;
use App\Models\TenantSubscription;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvoiceService
{
    /**
     * Automatically generate an invoice for a subscription cycle.
     */
    public function generateSubscriptionInvoice(TenantSubscription $subscription, ?Carbon $dueDate = null): SaasInvoice
    {
        return DB::transaction(function () use ($subscription, $dueDate) {
            $plan = $subscription->plan;
            $subtotal = (float)($plan ? $plan->monthly_price : 0);
            $tax = 0.00;
            $discount = 0.00;
            $totalAmount = $subtotal + $tax - $discount;

            $invoiceNo = SaasInvoice::generateInvoiceNo();
            $due = $dueDate ?: ($subscription->next_billing_date ? Carbon::parse($subscription->next_billing_date) : now());

            $invoice = SaasInvoice::create([
                'tenant_id' => $subscription->tenant_id,
                'tenant_subscription_id' => $subscription->id,
                'saas_plan_id' => $plan ? $plan->id : null,
                'invoice_no' => $invoiceNo,
                'amount' => $totalAmount,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'paid_amount' => 0.00,
                'credit_amount' => 0.00,
                'due_amount' => $totalAmount,
                'period_start' => $subscription->current_period_start,
                'period_end' => $subscription->current_period_end,
                'status' => 'unpaid',
                'due_date' => $due->format('Y-m-d'),
                'notes' => "Recurring Subscription for {$plan->name} ({$subscription->billing_cycle})",
            ]);

            // Create Itemized line item
            SubscriptionInvoiceItem::create([
                'saas_invoice_id' => $invoice->id,
                'description' => "SaaS Software Subscription - {$plan->name} (Max {$plan->customer_limit} Customers)",
                'quantity' => 1,
                'unit_price' => $subtotal,
                'total_price' => $subtotal,
            ]);

            return $invoice;
        });
    }

    /**
     * Record payment and settle invoice dues accurately.
     */
    public function recordPayment(SaasInvoice $invoice, float $amount, string $paymentMethod, string $trxId, ?array $gatewayResponse = null, ?string $notes = null): SaasInvoice
    {
        $invoice = DB::transaction(function () use ($invoice, $amount, $paymentMethod, $trxId, $gatewayResponse, $notes) {
            $lockedInvoice = SaasInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if (in_array($lockedInvoice->status, ['paid', 'cancelled'], true)) {
                if ($lockedInvoice->trx_id !== $trxId) {
                    \Illuminate\Support\Facades\Log::warning('Payment requires reconciliation for a closed invoice.', [
                        'invoice_id' => $lockedInvoice->id,
                        'invoice_status' => $lockedInvoice->status,
                        'transaction_id' => $trxId,
                        'amount' => $amount,
                    ]);
                }

                return $lockedInvoice;
            }

            $newPaidAmount = (float)$lockedInvoice->paid_amount + $amount;
            $totalAmount = (float)$lockedInvoice->amount;
            $creditAmount = (float)$lockedInvoice->credit_amount;

            if ($amount <= 0 || $amount > max(0, $totalAmount - (float) $lockedInvoice->paid_amount - $creditAmount)) {
                throw new \RuntimeException('Payment amount exceeds the invoice outstanding balance.');
            }

            // Strict Due Amount Formula:
            // due_amount = total_amount - paid_amount - credit_amount
            $remainingDue = max(0, $totalAmount - $newPaidAmount - $creditAmount);

            $isFullyPaid = ($remainingDue <= 0);
            // The verified production enum uses unpaid until fully settled;
            // paid_amount and due_amount retain partial-payment information.
            $newStatus = $isFullyPaid ? 'paid' : 'unpaid';

            $lockedInvoice->update([
                'paid_amount' => $newPaidAmount,
                'due_amount' => $remainingDue,
                'status' => $newStatus,
                'payment_method' => $paymentMethod,
                'trx_id' => $trxId,
                'paid_at' => $isFullyPaid ? now() : $lockedInvoice->paid_at,
                'notes' => $notes ?: $lockedInvoice->notes,
            ]);

            $paymentTransaction = PaymentTransaction::query()
                ->where('transaction_reference', $trxId)
                ->where('saas_invoice_id', $lockedInvoice->id)
                ->first();

            FinancialLedgerEntry::firstOrCreate(
                ['entry_type' => 'invoice_payment', 'reference' => $trxId],
                [
                    'tenant_id' => $lockedInvoice->tenant_id,
                    'saas_invoice_id' => $lockedInvoice->id,
                    'payment_transaction_id' => $paymentTransaction?->id,
                    'amount' => $amount,
                    'currency' => $lockedInvoice->currency ?? config('app.currency', 'BDT'),
                    'metadata' => ['payment_method' => $paymentMethod, 'gateway_response' => $gatewayResponse],
                    'created_by' => auth()->id(),
                ]
            );

            // If subscription exists and invoice is now fully settled, renew subscription!
            if ($isFullyPaid && $lockedInvoice->subscription) {
                app(RenewalService::class)->renewSubscription($lockedInvoice->subscription, $lockedInvoice);
            }

            return $lockedInvoice;
        });

        // Dispatch payment confirmation SMS & Email with logging (non-blocking)
        if ($invoice->isPaid()) {
            $invoice->loadMissing(['tenant', 'plan', 'subscription']);
            $tenant = $invoice->tenant;

            if ($tenant && !empty($tenant->phone)) {
                try {
                    $expiry = $tenant->subscription_expires_at ?: ($invoice->period_end?->format('Y-m-d') ?? '');
                    $smsMessage = "Dear {$tenant->name}, payment of BDT " . number_format((float) $amount, 2) . " for Invoice #{$invoice->invoice_no} ({$paymentMethod}, TrxID: {$trxId}) is confirmed. Subscription active" . ($expiry ? " until {$expiry}" : '') . '.';
                    app(SmsTrackerService::class)->recordSms(
                        $tenant->id,
                        $tenant->phone,
                        $smsMessage,
                        'saas_payment_confirmation',
                        $paymentMethod,
                        'sent'
                    );
                } catch (\Throwable $e) {
                    Log::warning('SaaS payment confirmation SMS log failed.', [
                        'invoice_id' => $invoice->id,
                        'tenant_id' => $tenant->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            if ($tenant && !empty($tenant->email)) {
                try {
                    Mail::to($tenant->email)->send(new SaasInvoiceMail($invoice));
                    Log::info("SaaS payment confirmation email sent for Invoice #{$invoice->invoice_no} to {$tenant->email}.");
                } catch (\Throwable $e) {
                    Log::warning('SaaS payment confirmation email failed.', [
                        'invoice_id' => $invoice->id,
                        'tenant_id' => $tenant->id,
                        'email' => $tenant->email,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return $invoice;
    }
}
