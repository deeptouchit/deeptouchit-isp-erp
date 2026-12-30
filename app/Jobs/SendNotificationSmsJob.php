<?php

namespace App\Jobs;

use App\Models\TenantActivityLog;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantNotificationTemplate;
use App\Services\SmsService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SendNotificationSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public array $backoff = [30, 120, 600, 1800];
    public int $timeout = 45;

    public function __construct(public int $tenantId, public int $customerId, public string $eventType, public ?int $invoiceId = null)
    {
        $this->onQueue('sms');
    }

    public function handle(): void
    {
        $customer = TenantCustomer::where('tenant_id', $this->tenantId)->find($this->customerId);
        if (! $customer || ! $customer->phone) {
            return;
        }

        $invoice = $this->invoiceId ? TenantCustomerInvoice::where('tenant_id', $this->tenantId)->find($this->invoiceId) : null;
        $eventColumn = Schema::hasColumn('tenant_notification_templates', 'event_type') ? 'event_type' : 'event_trigger';
        $template = TenantNotificationTemplate::where('tenant_id', $this->tenantId)
            ->where($eventColumn, $this->eventType)
            ->where('is_active', true)
            ->first();

        if (! $template || (isset($template->send_sms) && ! $template->send_sms)) {
            return;
        }

        $body = (string) ($template->sms_body ?? $template->template_content ?? '');
        $tenant = $customer->tenant;
        $rawPortalHost = trim((string) ($tenant?->custom_domain ?: $tenant?->domain ?: parse_url((string) config('app.url'), PHP_URL_HOST) ?: ''));
        $portalUrl = rtrim(preg_replace('#^https?://#i', '', $rawPortalHost) ?? '', '/');

        $tokens = [
            '{customer_name}' => $customer->name,
            '{customer_id}' => $customer->customer_id,
            '{username}' => $customer->username ?? '',
            '{password}' => $customer->password ?? '',
            '{amount}' => number_format((float) ($invoice?->due_amount ?? $customer->monthly_bill ?? 0), 2),
            '{due_amount}' => number_format((float) ($invoice?->due_amount ?? $customer->due_amount ?? $customer->monthly_bill ?? 0), 2),
            '{due_date}' => $invoice?->due_date?->format('d-m-Y') ?? $customer->expiry_date?->format('d-m-Y') ?? '',
            '{billing_month}' => $invoice?->billing_month ?? Carbon::now()->format('F Y'),
            '{receipt_no}' => $invoice?->invoice_no ?? '',
            '{company_name}' => $tenant?->company_name ?? $tenant?->name ?? 'ISP Network',
            '{portal_url}' => $portalUrl,
            '{helpline}' => $tenant?->phone ?? '',
        ];
        $message = trim(strtr($body, $tokens));
        if ($message === '') {
            return;
        }

        $result = SmsService::send($customer->phone, $message, tenantId: $this->tenantId);
        if (empty($result['success'])) {
            throw new \RuntimeException('Notification SMS provider did not confirm delivery.');
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Notification SMS job failed permanently.', ['tenant_id' => $this->tenantId, 'customer_id' => $this->customerId, 'event_type' => $this->eventType, 'invoice_id' => $this->invoiceId, 'error' => $exception->getMessage()]);
        TenantActivityLog::create([
            'tenant_id' => $this->tenantId,
            'actor_type' => self::class,
            'actor_name' => 'SMS Notification Worker',
            'event_type' => 'NOTIFICATION_SMS_FAILED',
            'description' => "Notification SMS failed permanently for {$this->eventType}.",
            'metadata' => ['customer_id' => $this->customerId, 'invoice_id' => $this->invoiceId, 'notification_event' => $this->eventType, 'error' => $exception->getMessage()],
        ]);
    }
}
