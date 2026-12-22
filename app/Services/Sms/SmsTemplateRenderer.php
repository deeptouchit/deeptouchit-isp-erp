<?php

namespace App\Services\Sms;

use App\Models\TenantCustomer;
use App\Models\TenantCustomerPayment;
use App\Models\TenantNotificationTemplate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class SmsTemplateRenderer
{
    public function renderPayment(TenantCustomerPayment $payment): ?string
    {
        $payment->loadMissing(['customer.tenant']);
        $customer = $payment->customer;
        $tenant = $customer?->tenant;
        if (! $customer || ! $tenant) return null;

        $eventColumn = Schema::hasColumn('tenant_notification_templates', 'event_type') ? 'event_type' : 'event_trigger';
        $template = TenantNotificationTemplate::where('tenant_id', $tenant->id)
            ->where($eventColumn, 'payment_success')
            ->where('is_active', true)
            ->first();
        if (! $template || (isset($template->send_sms) && ! $template->send_sms)) return null;

        $body = (string) ($template->sms_body ?? $template->template_content ?? '');
        $tokens = [
            '{customer_name}' => $customer->name ?? '',
            '{customer_id}' => $customer->customer_id ?? '',
            '{username}' => $customer->username ?? '',
            '{amount}' => number_format((float) $payment->amount, 2),
            '{due_amount}' => number_format((float) $customer->due_amount, 2),
            '{balance}' => number_format((float) $customer->wallet_balance, 2),
            '{payment_method}' => $payment->payment_method_name ?? $payment->payment_method ?? '',
            '{receipt_no}' => $payment->receipt_no ?? '',
            '{company_name}' => $tenant->company_name ?? $tenant->name ?? '',
            '{helpline}' => $tenant->phone ?? '',
            '{due_date}' => $customer->expiry_date ? Carbon::parse($customer->expiry_date)->format('d-m-Y') : '',
        ];

        return trim(strtr($body, $tokens));
    }
}
