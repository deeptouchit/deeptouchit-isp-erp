<?php

namespace App\Jobs;

use App\Models\Tenant;
use App\Models\TenantCustomerPayment;
use App\Services\SmsService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendPaymentSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120, 600];
    public int $timeout = 45;

    public function __construct(public int $paymentId)
    {
        $this->onQueue('sms');
    }

    public function handle(): void
    {
        $payment = TenantCustomerPayment::with(['customer', 'tenant'])->find($this->paymentId);
        if (! $payment || $payment->status !== 'completed' || $payment->sms_sent) {
            return;
        }

        $customer = $payment->customer;
        $tenant = $payment->tenant;
        if (! $customer || ! $tenant || empty($customer->phone)) {
            return;
        }

        $expiry = $customer->expiry_date ? Carbon::parse($customer->expiry_date)->format('d M Y') : 'N/A';
        $company = $tenant->company_name ?? $tenant->name ?? 'ISP Network';
        $message = "Dear {$customer->name}, Tk ".number_format((float) $payment->amount, 2)
            ." received for bill. Rem Due: Tk ".number_format((float) $customer->due_amount, 2)
            .". Expiry: {$expiry}. Thank you, {$company}";

        $result = SmsService::send($customer->phone, $message, tenantId: $tenant->id);
        if (empty($result['success'])) {
            throw new \RuntimeException('Payment SMS provider did not confirm delivery.');
        }

        $payment->forceFill([
            'sms_sent' => true,
            'sms_sent_at' => now(),
        ])->save();
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Payment SMS job failed permanently.', [
            'payment_id' => $this->paymentId,
            'error' => $exception->getMessage(),
        ]);
    }
}
