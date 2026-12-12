@php
    $payment = $payment ?? null;
    $invoice = $invoice ?? ($payment?->invoice ?? null);
    $customer = $payment?->customer ?? $invoice?->customer ?? null;
    $reseller = $reseller ?? $payment?->reseller ?? $invoice?->reseller ?? null;

    $docNo = $payment?->invoice_no ?: ($invoice?->invoice_no ?: ('REC-' . ($payment?->id ?? $invoice?->id ?? '0')));
    $linkedInvoiceNo = $invoice?->invoice_no;
    $docDate = $payment?->paid_at ?? $payment?->created_at ?? $invoice?->paid_at ?? $invoice?->issue_date ?? now();

    $rawStatus = strtolower((string) ($payment?->status ?? $invoice?->status ?? 'completed'));
    $isVoid = in_array($rawStatus, ['void', 'cancelled', 'canceled', 'rejected'], true);
    $statusLabel = match ($rawStatus) {
        'paid', 'completed', 'approved' => __('PAID'),
        'partially_paid', 'partial' => __('PARTIAL'),
        'pending' => __('PENDING'),
        'void', 'cancelled', 'canceled', 'rejected' => __('VOID / CANCELLED'),
        default => strtoupper($rawStatus),
    };

    $paidAmount = (float) ($payment?->amount ?? $invoice?->paid_amount ?? 0);
    $discountAmount = (float) ($payment?->discount ?? $invoice?->discount ?? 0);
    $grossAmount = $paidAmount + $discountAmount;
    $remainingDue = (float) ($customer?->due_amount ?? $invoice?->due_amount ?? 0);

    $methodLabel = $payment?->payment_method_name
        ?? strtoupper((string) ($payment?->payment_method ?? $invoice?->payment_method ?? 'CASH'));
    $trxId = $payment?->transaction_id ?: ($invoice?->transaction_id ?? null);
    $collectorName = $payment?->collector_display_name ?? __('System / Counter');

    $packageName = $invoice?->mikrotik_package_name
        ?? $customer?->package?->name
        ?? $customer?->mikrotik_profile_name
        ?? $customer?->package_name
        ?? __('Internet Service');

    $billingMonthRaw = $payment?->billing_month ?? $invoice?->billing_month ?? null;
    $billingMonthLabel = $billingMonthRaw ?: '—';
    if (is_string($billingMonthRaw) && preg_match('/^\d{4}-\d{2}$/', $billingMonthRaw)) {
        try {
            $billingMonthLabel = \Carbon\Carbon::createFromFormat('Y-m', $billingMonthRaw)->translatedFormat('F Y');
        } catch (\Throwable $e) {
            $billingMonthLabel = $billingMonthRaw;
        }
    }

    $zoneName = is_object($customer?->zone)
        ? ($customer->zone->name ?? '')
        : ($customer?->zone ?: ($customer?->coverageZone?->name ?? ''));

    $requestedMode = strtolower((string) request('mode', $defaultMode ?? 'standard'));
    $initialMode = $requestedMode === 'thermal' ? 'thermal' : 'standard';
    $verifyCode = strtoupper(substr(sha1(($tenant->id ?? 0) . '|' . $docNo . '|' . number_format($paidAmount, 2, '.', '')), 0, 10));
@endphp

@extends('layouts.print')

@section('title', __('Money Receipt') . ' #' . $docNo)
@section('doc_type', 'money_receipt')
@section('has_thermal', '1')
@section('initial_mode', $initialMode)
@section('print_button_label', __('Print Money Receipt'))

@section('content')
    @include('layouts.partials.print_header', [
        'tenant' => $tenant,
        'isVoid' => $isVoid,
        'subtitle' => $reseller ? (__('Partner:') . ' ' . $reseller->name . ($reseller->code ? " ({$reseller->code})" : '')) : null,
        'docTitle' => __('Money Receipt'),
        'docNo' => $docNo,
        'docSub' => ($linkedInvoiceNo && $linkedInvoiceNo !== $docNo) ? (__('Invoice:') . ' #' . $linkedInvoiceNo) : null,
        'docDate' => $docDate,
        'statusLabel' => $statusLabel,
        'statusClass' => $isVoid ? 'void' : '',
    ])

    <section class="info-grid">
        <div class="info-box">
            <div class="info-label">{{ __('Subscriber Details') }}</div>
            <div class="info-row"><span>{{ __('Name') }}</span><strong>{{ $customer?->name ?? __('Subscriber') }}</strong></div>
            <div class="info-row"><span>{{ __('Customer ID') }}</span><strong class="mono">{{ $customer?->customer_id ?? '—' }}</strong></div>
            <div class="info-row"><span>{{ __('Username') }}</span><strong class="mono">{{ $customer?->username ?? '—' }}</strong></div>
            @if($customer?->phone)
                <div class="info-row"><span>{{ __('Phone') }}</span><strong class="mono">{{ $customer->phone }}</strong></div>
            @endif
            @if($zoneName !== '')
                <div class="info-row"><span>{{ __('Area / Zone') }}</span><strong>{{ $zoneName }}</strong></div>
            @endif
        </div>

        <div class="info-box">
            <div class="info-label">{{ __('Billing & Payment') }}</div>
            <div class="info-row"><span>{{ __('Package') }}</span><strong>{{ $packageName }}</strong></div>
            <div class="info-row"><span>{{ __('Billing Month') }}</span><strong>{{ $billingMonthLabel }}</strong></div>
            <div class="info-row"><span>{{ __('Method') }}</span><strong>{{ $methodLabel }}</strong></div>
            @if($trxId)
                <div class="info-row"><span>{{ __('TrxID') }}</span><strong class="mono">{{ $trxId }}</strong></div>
            @endif
            <div class="info-row"><span>{{ __('Collected By') }}</span><strong>{{ $collectorName }}</strong></div>
        </div>
    </section>

    <table class="amount-table">
        <thead>
            <tr>
                <th>{{ __('Description') }}</th>
                <th>{{ __('Period') }}</th>
                <th class="num">{{ __('Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>{{ __('Internet Service Bill Payment') }}</strong>
                    @if($packageName)
                        <div style="color: var(--muted); font-size: 11px;">{{ $packageName }}</div>
                    @endif
                </td>
                <td>{{ $billingMonthLabel }}</td>
                <td class="num">@currency($grossAmount)</td>
            </tr>
        </tbody>
    </table>

    <section class="summary-wrap">
        <div class="payment-meta">
            @if(!empty($payment?->notes))
                <div><strong>{{ __('Note:') }}</strong> {{ $payment->notes }}</div>
            @endif
            <div class="mono" style="margin-top: 4px;">{{ __('Verify Code:') }} {{ $verifyCode }}</div>
        </div>

        <div class="summary-box">
            @if($discountAmount > 0)
                <div class="summary-line">
                    <span>{{ __('Bill / Gross') }}</span>
                    <span class="mono">@currency($grossAmount)</span>
                </div>
                <div class="summary-line">
                    <span>{{ __('Discount / Waiver') }}</span>
                    <span class="mono">-@currency($discountAmount)</span>
                </div>
            @endif
            <div class="summary-line total">
                <span>{{ __('Total Paid') }}</span>
                <span class="mono">@currency($paidAmount)</span>
            </div>
            <div class="summary-line">
                <span>{{ __('Current Due') }}</span>
                <span class="mono" style="font-weight: 700; color: {{ $remainingDue > 0 ? '#b91c1c' : '#047857' }};">@currency($remainingDue)</span>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div>
            <div><strong>{{ __('Thank you for staying with us!') }}</strong></div>
            <div>{{ __('This is a computer-generated money receipt.') }}</div>
        </div>
        <div class="sig-box">
            <div class="sig-line">{{ __('Authorized Signature') }}</div>
        </div>
    </footer>
@endsection
