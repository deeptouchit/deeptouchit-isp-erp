@php
    $methodBadge = $payment->method_badge;
    $methodLabel = __($methodBadge['label'] ?? str_replace('_', ' ', $payment->payment_method));
    $rawStatus = strtolower((string) ($payment->status ?? 'completed'));
    $isVoid = in_array($rawStatus, ['void', 'reversed', 'cancelled', 'canceled'], true);
    $statusLabel = $isVoid ? __('REVERSED / VOID') : __('DISBURSED');
    $billingMonth = $payment->invoice && $payment->invoice->billing_month
        ? $payment->invoice->billing_month->translatedFormat('F Y')
        : now()->translatedFormat('F Y');
@endphp

@extends('layouts.print')

@section('title', __('Payment Voucher') . ' #' . $payment->voucher_no)
@section('print_button_label', __('Print Payment Voucher'))

@section('content')
    @include('layouts.partials.print_header', [
        'tenant' => $tenant,
        'isVoid' => $isVoid,
        'docTitle' => __('Payment Disbursement Voucher'),
        'docNo' => $payment->voucher_no,
        'docSub' => $payment->invoice ? (__('Invoice:') . ' #' . $payment->invoice->invoice_no) : null,
        'docDate' => $payment->paid_at ?? $payment->created_at,
        'statusLabel' => $statusLabel,
        'statusClass' => $isVoid ? 'void' : '',
    ])

    <section class="info-grid">
        <div class="info-box">
            <div class="info-label">{{ __('Paid To (Carrier / Payee)') }}</div>
            <div class="info-row"><span>{{ __('Provider') }}</span><strong>{{ $payment->provider->name ?? '—' }}</strong></div>
            <div class="info-row"><span>{{ __('Type') }}</span><strong>{{ __($payment->provider->carrier_type ?? 'Upstream Carrier') }}</strong></div>
            @if($payment->provider?->contact_person)
                <div class="info-row"><span>{{ __('Contact') }}</span><strong>{{ $payment->provider->contact_person }}</strong></div>
            @endif
            @if($payment->provider?->phone)
                <div class="info-row"><span>{{ __('Phone') }}</span><strong class="mono">{{ $payment->provider->phone }}</strong></div>
            @endif
        </div>

        <div class="info-box">
            <div class="info-label">{{ __('Bank & Disbursement Method') }}</div>
            <div class="info-row"><span>{{ __('Method') }}</span><strong>{{ $methodLabel }}</strong></div>
            @if($payment->bank_name)
                <div class="info-row"><span>{{ __('Bank') }}</span><strong>{{ $payment->bank_name }}</strong></div>
            @endif
            @if($payment->cheque_no)
                <div class="info-row"><span>{{ __('Cheque / Trx No') }}</span><strong class="mono">{{ $payment->cheque_no }}</strong></div>
            @elseif($payment->transaction_ref)
                <div class="info-row"><span>{{ __('Transaction Ref') }}</span><strong class="mono">{{ $payment->transaction_ref }}</strong></div>
            @endif
            <div class="info-row"><span>{{ __('Prepared By') }}</span><strong>{{ $payment->creator->name ?? __('Accounts Officer') }}</strong></div>
        </div>
    </section>

    <table class="amount-table">
        <thead>
            <tr>
                <th class="ctr" style="width: 44px;">#</th>
                <th>{{ __('Description / Bill Reference') }}</th>
                <th class="ctr">{{ __('Billing Month') }}</th>
                <th class="num">{{ __('Invoice Amount') }}</th>
                <th class="num">{{ __('Disbursed Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="ctr mono">1</td>
                <td>
                    <strong>{{ __('Carrier Monthly Bandwidth & Transmission Settlement') }}</strong>
                    @if($payment->invoice)
                        <div style="color: var(--muted); font-size: 11px;" class="mono">{{ __('Invoice #:no', ['no' => $payment->invoice->invoice_no]) }}</div>
                    @endif
                </td>
                <td class="ctr">{{ $billingMonth }}</td>
                <td class="num">
                    @if($payment->invoice)
                        @currency($payment->invoice->total_amount)
                    @else
                        —
                    @endif
                </td>
                <td class="num" style="font-weight: 700; color: #047857;">@currency($payment->amount)</td>
            </tr>
        </tbody>
    </table>

    <section class="summary-wrap">
        <div class="payment-meta">
            @if($payment->notes)
                <div><strong>{{ __('Remarks:') }}</strong> {{ $payment->notes }}</div>
            @endif
            <div class="mono" style="margin-top: 4px;">{{ __('Generated at') }}: {{ now()->format('Y-m-d H:i:s') }}</div>
        </div>

        <div class="summary-box">
            <div class="summary-line total">
                <span>{{ __('Total Disbursed') }}</span>
                <span class="mono">@currency($payment->amount)</span>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div>
            <div><strong>{{ __('System Generated Electronic Voucher') }}</strong></div>
            <div>{{ $tenant->company_name ?? $tenant->name }}</div>
        </div>
        <div class="sig-row">
            <div class="sig-box"><div class="sig-line">{{ __('Prepared By') }}</div></div>
            <div class="sig-box"><div class="sig-line">{{ __('Approved By') }}</div></div>
            <div class="sig-box"><div class="sig-line">{{ __('Received By') }}</div></div>
        </div>
    </footer>
@endsection
