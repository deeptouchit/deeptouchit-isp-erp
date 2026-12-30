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
        $payment->loadMissing(['customer.tenant', 'invoice']);
        $customer = $payment->customer;
        $tenant = $customer?->tenant;
        if (! $customer || ! $tenant) return null;

        $eventColumn = Schema::hasColumn('tenant_notification_templates', 'event_type') ? 'event_type' : 'event_trigger';
        $template = TenantNotificationTemplate::where('tenant_id', $tenant->id)
            ->where($eventColumn, 'payment_success')
            ->where('is_active', true)
            ->first();
        if (! $template || (isset($template->send_sms) && ! $template->send_sms)) return null;

        $billingMonthRaw = $payment->invoice?->billing_month;
        try {
            $billingMonth = $billingMonthRaw
                ? Carbon::parse(strlen((string) $billingMonthRaw) === 7 ? $billingMonthRaw . '-01' : $billingMonthRaw)->format('M-Y')
                : ($payment->paid_at ? Carbon::parse($payment->paid_at)->format('M-Y') : now()->format('M-Y'));
        } catch (\Throwable) {
            $billingMonth = (string) ($billingMonthRaw ?: now()->format('M-Y'));
        }

        $rawPortalHost = trim((string) ($tenant->custom_domain ?: $tenant->domain ?: parse_url((string) config('app.url'), PHP_URL_HOST) ?: ''));
        $portalUrl = rtrim(preg_replace('#^https?://#i', '', $rawPortalHost) ?? '', '/');

        $amountValue = (float) $payment->amount;
        $formattedAmount = fmod($amountValue, 1.0) === 0.0
            ? number_format($amountValue, 0, '.', '')
            : number_format($amountValue, 2, '.', '');

        $receiptNo = trim((string) ($payment->receipt_no ?: $payment->invoice?->invoice_no ?: ('PAY-' . $payment->id)));

        $body = (string) ($template->sms_body ?? $template->template_content ?? '');
        $tokens = [
            '{customer_name}' => $customer->name ?? '',
            '{customer_id}' => $customer->customer_id ?? '',
            '{username}' => $customer->username ?? '',
            '{amount}' => $formattedAmount,
            '{billing_month}' => $billingMonth,
            '{due_amount}' => number_format((float) $customer->due_amount, 2),
            '{balance}' => number_format((float) $customer->wallet_balance, 2),
            '{payment_method}' => $payment->payment_method_name ?? $payment->payment_method ?? '',
            '{receipt_no}' => $receiptNo,
            '{company_name}' => $tenant->company_name ?? $tenant->name ?? '',
            '{portal_url}' => $portalUrl,
            '{helpline}' => $tenant->phone ?? '',
            '{due_date}' => $customer->expiry_date ? Carbon::parse($customer->expiry_date)->format('d-m-Y') : '',
        ];

        return trim(strtr($body, $tokens));
    }

    public function renderWhatsAppPayment(TenantCustomerPayment $payment): ?string
    {
        $payment->loadMissing(['customer.tenant', 'invoice']);
        $customer = $payment->customer;
        $tenant = $customer?->tenant;
        if (! $customer || ! $tenant) {
            return null;
        }

        $eventColumn = Schema::hasColumn('tenant_notification_templates', 'event_type') ? 'event_type' : 'event_trigger';
        $template = TenantNotificationTemplate::where('tenant_id', $tenant->id)
            ->where($eventColumn, 'payment_success')
            ->where('is_active', true)
            ->first();

        if (! $template || empty($template->send_whatsapp)) {
            return null;
        }

        $billingMonthRaw = $payment->invoice?->billing_month;
        try {
            $billingMonth = $billingMonthRaw
                ? Carbon::parse(strlen((string) $billingMonthRaw) === 7 ? $billingMonthRaw . '-01' : $billingMonthRaw)->format('M-Y')
                : ($payment->paid_at ? Carbon::parse($payment->paid_at)->format('M-Y') : now()->format('M-Y'));
        } catch (\Throwable) {
            $billingMonth = (string) ($billingMonthRaw ?: now()->format('M-Y'));
        }

        $rawPortalHost = trim((string) ($tenant->custom_domain ?: $tenant->domain ?: parse_url((string) config('app.url'), PHP_URL_HOST) ?: ''));
        $portalUrl = rtrim(preg_replace('#^https?://#i', '', $rawPortalHost) ?? '', '/');

        $amountValue = (float) $payment->amount;
        $formattedAmount = fmod($amountValue, 1.0) === 0.0
            ? number_format($amountValue, 0, '.', '')
            : number_format($amountValue, 2, '.', '');

        $body = trim((string) ($template->whatsapp_body ?? ''));
        if ($body === '') {
            $body = (string) ($template->sms_body ?? $template->template_content ?? '');
        }
        if ($body === '') {
            return null;
        }

        $receiptNo = trim((string) ($payment->receipt_no ?: $payment->invoice?->invoice_no ?: ('PAY-' . $payment->id)));

        $tokens = [
            '{customer_name}' => $customer->name ?? '',
            '{customer_id}' => $customer->customer_id ?? '',
            '{username}' => $customer->username ?? '',
            '{amount}' => $formattedAmount,
            '{billing_month}' => $billingMonth,
            '{due_amount}' => number_format((float) $customer->due_amount, 2),
            '{balance}' => number_format((float) $customer->wallet_balance, 2),
            '{payment_method}' => $payment->payment_method_name ?? $payment->payment_method ?? '',
            '{receipt_no}' => $receiptNo,
            '{company_name}' => $tenant->company_name ?? $tenant->name ?? '',
            '{portal_url}' => $portalUrl,
            '{helpline}' => $tenant->phone ?? '',
            '{due_date}' => $customer->expiry_date ? Carbon::parse($customer->expiry_date)->format('d-m-Y') : '',
        ];

        return trim(strtr($body, $tokens));
    }
}
