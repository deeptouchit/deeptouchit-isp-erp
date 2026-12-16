<?php

namespace App\Jobs;

use App\Models\TenantActivityLog;
use App\Models\TenantNotificationTemplate;
use App\Models\TenantResellerRecharge;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SendResellerRechargeSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public array $backoff = [30, 120, 600, 1800];
    public int $timeout = 45;

    public function __construct(public int $tenantId, public int $rechargeId)
    {
        $this->onQueue('sms');
    }

    public function handle(): void
    {
        $recharge = TenantResellerRecharge::where('tenant_id', $this->tenantId)
            ->where('status', 'APPROVED')->with(['reseller', 'tenant'])->find($this->rechargeId);
        if (! $recharge || ! $recharge->reseller?->mobile) return;

        $eventColumn = Schema::hasColumn('tenant_notification_templates', 'event_type') ? 'event_type' : 'event_trigger';
        $template = TenantNotificationTemplate::where('tenant_id', $this->tenantId)
            ->where($eventColumn, 'reseller_recharge_success')->where('is_active', true)->first();
        if (! $template || (isset($template->send_sms) && ! $template->send_sms)) return;

        $reseller = $recharge->reseller;
        $message = trim(strtr((string) ($template->sms_body ?? $template->template_content ?? ''), [
            '{reseller_name}' => $reseller->name ?? '', '{reseller_code}' => $reseller->code ?? '',
            '{amount}' => number_format((float) $recharge->amount, 2),
            '{bonus_amount}' => number_format((float) $recharge->bonus_amount, 2),
            '{total_credited}' => number_format((float) $recharge->total_credited, 2),
            '{balance}' => number_format((float) $reseller->wallet_balance, 2),
            '{recharge_no}' => $recharge->recharge_no ?? '', '{reference}' => $recharge->gateway_trx_id ?? '',
            '{payment_method}' => $recharge->payment_method ?? '',
            '{company_name}' => $recharge->tenant?->company_name ?? $recharge->tenant?->name ?? 'ISP Network',
        ]));
        if ($message === '') return;

        $result = SmsService::send($reseller->mobile, $message, tenantId: $this->tenantId);
        if (empty($result['success'])) throw new \RuntimeException('Reseller recharge SMS provider did not confirm delivery.');
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Reseller recharge SMS job failed permanently.', ['tenant_id' => $this->tenantId, 'recharge_id' => $this->rechargeId, 'error' => $exception->getMessage()]);
        TenantActivityLog::create(['tenant_id' => $this->tenantId, 'actor_type' => self::class, 'actor_name' => 'SMS Notification Worker', 'event_type' => 'RESELLER_RECHARGE_SMS_FAILED', 'description' => 'Reseller recharge success SMS failed permanently.', 'metadata' => ['recharge_id' => $this->rechargeId, 'error' => $exception->getMessage()]]);
    }
}
