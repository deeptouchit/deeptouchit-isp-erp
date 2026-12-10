@php
    $reseller = $reseller ?? $invoice->reseller;
    $rawStatus = strtolower((string) ($invoice->status ?? 'unpaid'));
    $isVoid = in_array($rawStatus, ['cancelled', 'canceled', 'void'], true);
    $statusLabel = match ($rawStatus) {
        'paid' => __('PAID'),
        'partially_paid', 'partial' => __('PARTIAL'),
        'overdue' => __('OVERDUE'),
        'cancelled', 'canceled', 'void' => __('CANCELLED'),
        default => __('UNPAID'),
    };
    $statusClass = $isVoid ? 'void' : ($rawStatus === 'paid' ? '' : 'warn');

    $billingMonthLabel = '—';
    if (!empty($invoice->billing_month)) {
        try {
            $billingMonthLabel = \Carbon\Carbon::parse($invoice->billing_month . '-01')->translatedFormat('F Y');
        } catch (\Throwable $e) {
            $billingMonthLabel = $invoice->billing_month;
        }
    }

    $zoneName = is_object($invoice->customer?->zone)
        ? ($invoice->customer->zone->name ?? '')
        : ($invoice->customer?->zone ?: ($invoice->customer?->coverageZone?->name ?? __('Default Zone')));

    $packageName = $invoice->mikrotik_package_name ?: ($invoice->package?->name ?? ($invoice->package_name ?? __('Broadband Internet')));
    $latestPayment = $invoice->relationLoaded('payments') ? $invoice->payments->first() : null;
    $methodLabel = $latestPayment?->payment_method_name
        ?? strtoupper((string) ($latestPayment?->payment_method ?? $invoice->payment_method ?? 'CASH'));
    $trxId = $latestPayment?->transaction_id ?: ($invoice->transaction_id ?? null);
    $verifyCode = strtoupper(substr(sha1(($tenant->id ?? 0) . '|' . $invoice->invoice_no . '|' . number_format((float) $invoice->total_payable, 2, '.', '')), 0, 10));
@endphp

@extends('layouts.print')

@section('title', __('Customer Invoice') . ' #' . $invoice->invoice_no)
@section('doc_type', 'customer_invoice')
@section('has_thermal', '1')
@section('initial_mode', strtolower((string) request('mode', 'standard')) === 'thermal' ? 'thermal' : 'standard')
@section('print_button_label', __('Print Invoice'))

@section('content')
    @include('layouts.partials.print_header', [
        'tenant' => $tenant,
        'isVoid' => $isVoid,
        'subtitle' => $reseller ? (__('Partner:') . ' ' . $reseller->name . ($reseller->code ? " ({$reseller->code})" : '')) : null,
        'docTitle' => __('Customer Bill Invoice'),
        'docNo' => $invoice->invoice_no,
        'docSub' => __('Billing Month:') . ' ' . $billingMonthLabel,
        'docDate' => $invoice->issue_date ?? $invoice->created_at,
        'statusLabel' => $statusLabel,
        'statusClass' => $statusClass,
    ])

    <section class="info-grid">
        <div class="info-box">
            <div class="info-label">{{ __('Bill To Customer') }}</div>
            <div class="info-row"><span>{{ __('Name') }}</span><strong>{{ $invoice->customer?->name ?? __('Customer') }}</strong></div>
            <div class="info-row"><span>{{ __('Customer ID') }}</span><strong class="mono">{{ $invoice->customer?->customer_id ?? '—' }}</strong></div>
            <div class="info-row"><span>{{ __('Username') }}</span><strong class="mono">{{ $invoice->customer?->username ?? '—' }}</strong></div>
            @if($invoice->customer?->phone)
                <div class="info-row"><span>{{ __('Phone') }}</span><strong class="mono">{{ $invoice->customer->phone }}</strong></div>
            @endif
            @if($invoice->customer?->address)
                <div class="info-row"><span>{{ __('Address') }}</span><strong>{{ $invoice->customer->address }}</strong></div>
            @endif
        </div>

        <div class="info-box">
            <div class="info-label">{{ __('Subscription & Billing') }}</div>
            <div class="info-row"><span>{{ __('Package') }}</span><strong>{{ $packageName }}</strong></div>
            <div class="info-row"><span>{{ __('Area / Zone') }}</span><strong>{{ $zoneName }}</strong></div>
            <div class="info-row"><span>{{ __('Due Date') }}</span><strong class="mono">{{ $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->translatedFormat('d M Y') : '—' }}</strong></div>
            <div class="info-row"><span>{{ __('Method') }}</span><strong>{{ $methodLabel }}</strong></div>
            @if($trxId)
                <div class="info-row"><span>{{ __('TrxID') }}</span><strong class="mono">{{ $trxId }}</strong></div>
            @endif
            @if($reseller)
                <div class="info-row"><span>{{ __('Partner') }}</span><strong>{{ $reseller->name }}</strong></div>
            @endif
        </div>
    </section>

    <table class="amount-table">
        <thead>
            <tr>
                <th class="ctr" style="width: 44px;">#</th>
                <th>{{ __('Description / Service Item') }}</th>
                <th class="ctr">{{ __('Billing Month') }}</th>
                <th class="num">{{ __('Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="ctr mono">1</td>
                <td>
                    <strong>{{ $packageName }}</strong>
                    <div style="color: var(--muted); font-size: 11px;">{{ __('Broadband internet service for :month', ['month' => $billingMonthLabel]) }}</div>
                </td>
                <td class="ctr">{{ $billingMonthLabel }}</td>
                <td class="num">@currency($invoice->amount)</td>
            </tr>
        </tbody>
    </table>

    <section class="summary-wrap">
        <div class="payment-meta">
            @if($invoice->notes)
                <div><strong>{{ __('Note:') }}</strong> {{ $invoice->notes }}</div>
            @endif
            <div class="mono" style="margin-top: 4px;">{{ __('Verify Code:') }} {{ $verifyCode }}</div>
            <div class="mono" style="margin-top: 2px;">{{ __('Generated at') }}: {{ now()->format('d M Y, h:i A') }}</div>
        </div>

        <div class="summary-box">
            <div class="summary-line">
                <span>{{ __('Subtotal') }}</span>
                <span class="mono">@currency($invoice->amount)</span>
            </div>
            @if(($invoice->vat_tax ?? 0) > 0)
                <div class="summary-line">
                    <span>{{ __('VAT / Tax') }}</span>
                    <span class="mono">+@currency($invoice->vat_tax)</span>
                </div>
            @endif
            @if(($invoice->discount ?? 0) > 0)
                <div class="summary-line">
                    <span>{{ __('Discount') }}</span>
                    <span class="mono">-@currency($invoice->discount)</span>
                </div>
            @endif
            <div class="summary-line total">
                <span>{{ __('Total Payable') }}</span>
                <span class="mono">@currency($invoice->total_payable)</span>
            </div>
            <div class="summary-line">
                <span>{{ __('Paid Amount') }}</span>
                <span class="mono" style="font-weight: 700; color: #047857;">@currency($invoice->paid_amount)</span>
            </div>
            <div class="summary-line">
                <span>{{ __('Due Amount') }}</span>
                <span class="mono" style="font-weight: 700; color: {{ $invoice->due_amount > 0 ? '#b91c1c' : '#047857' }};">@currency($invoice->due_amount)</span>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div>
            <div><strong>{{ __('Thank you for choosing our broadband service!') }}</strong></div>
            <div>{{ __('This is a computer-generated invoice.') }}</div>
        </div>
        <div class="sig-box">
            <div class="sig-line">{{ __('Authorized Signature') }}</div>
        </div>
    </footer>
@endsection
