@php
    $docNo = $invoice->invoice_no ?: ('RINV-' . $invoice->id);
    $docDate = $invoice->issue_date ?? $invoice->created_at ?? now();
    $rawStatus = strtoupper((string) ($invoice->payment_status ?? 'UNPAID'));
    $isVoid = in_array($rawStatus, ['CANCELLED', 'VOID'], true);
    $statusLabel = match ($rawStatus) {
        'PAID' => __('PAID'),
        'PARTIAL' => __('PARTIAL'),
        'UNPAID' => __('UNPAID'),
        'CANCELLED' => __('CANCELLED'),
        default => $rawStatus,
    };

    $subtotal = (float) ($invoice->subtotal ?? 0);
    $discount = (float) ($invoice->discount ?? 0);
    $paidAmount = (float) ($invoice->paid_amount ?? 0);
    $dueAmount = (float) ($invoice->due_amount ?? 0);
    $totalAmount = $paidAmount + $dueAmount;

    $requestedMode = strtolower((string) request('mode', $defaultMode ?? 'standard'));
    $initialMode = $requestedMode === 'thermal' ? 'thermal' : 'standard';
    $verifyCode = strtoupper(substr(sha1(($tenant->id ?? 0) . '|' . $docNo . '|' . number_format($totalAmount, 2, '.', '')), 0, 10));
@endphp

@extends('layouts.print')

@section('title', __('Reseller Invoice') . ' #' . $docNo)
@section('doc_type', 'reseller_invoice')
@section('has_thermal', '1')
@section('initial_mode', $initialMode)
@section('print_button_label', __('Print Invoice'))

@section('content')
    @include('layouts.partials.print_header', [
        'tenant' => $tenant,
        'isVoid' => $isVoid,
        'subtitle' => $reseller ? (__('Partner:') . ' ' . $reseller->name . ($reseller->code ? " ({$reseller->code})" : '')) : null,
        'docTitle' => __('Reseller Invoice'),
        'docNo' => $docNo,
        'docSub' => $invoice->billing_month ? $invoice->billing_month->format('F Y') : null,
        'docDate' => $docDate,
        'statusLabel' => $statusLabel,
        'statusClass' => $isVoid ? 'void' : '',
    ])

    <section class="info-grid">
        <div class="info-box">
            <div class="info-label">{{ __('Billed To (Reseller)') }}</div>
            <div class="info-row"><span>{{ __('Name') }}</span><strong>{{ $reseller?->name ?? __('Unknown Reseller') }}</strong></div>
            <div class="info-row"><span>{{ __('Code') }}</span><strong class="mono">{{ $reseller?->code ?? '—' }}</strong></div>
            @if($reseller?->mobile)
                <div class="info-row"><span>{{ __('Phone') }}</span><strong class="mono">{{ $reseller->mobile }}</strong></div>
            @endif
            @if($reseller?->address)
                <div class="info-row"><span>{{ __('Address') }}</span><strong>{{ $reseller->address }}</strong></div>
            @endif
        </div>

        <div class="info-box">
            <div class="info-label">{{ __('Invoice Details') }}</div>
            <div class="info-row"><span>{{ __('Type') }}</span><strong>{{ $invoice->type_label ?? $invoice->invoice_type }}</strong></div>
            <div class="info-row"><span>{{ __('Billing Month') }}</span><strong>{{ $invoice->billing_month ? $invoice->billing_month->format('F Y') : '—' }}</strong></div>
            @if($invoice->due_date)
                <div class="info-row"><span>{{ __('Due Date') }}</span><strong class="mono">{{ $invoice->due_date->format('d M, Y') }}</strong></div>
            @endif
            <div class="info-row"><span>{{ __('Prepared By') }}</span><strong>{{ $invoice->creator?->name ?? __('System') }}</strong></div>
        </div>
    </section>

    <table class="amount-table">
        <thead>
            <tr>
                <th>{{ __('Description') }}</th>
                <th class="num">{{ __('Qty') }}</th>
                <th class="num">{{ __('Rate') }}</th>
                <th class="num">{{ __('Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
                <tr>
                    <td>
                        <strong>{{ $item['item'] ?? $item['description'] ?? ($invoice->type_label ?? __('Charge')) }}</strong>
                        @if(!empty($item['description']) && !empty($item['item']))
                            <div style="color: var(--muted); font-size: 11px;">{{ $item['description'] }}</div>
                        @endif
                    </td>
                    <td class="num mono">{{ $item['qty'] ?? 1 }} {{ $item['unit'] ?? '' }}</td>
                    <td class="num mono">@currency($item['rate'] ?? $item['unit_price'] ?? ($item['total'] ?? 0))</td>
                    <td class="num mono">@currency($item['total'] ?? 0)</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <section class="summary-wrap">
        <div class="payment-meta">
            @if(!empty($invoice->notes))
                <div><strong>{{ __('Note:') }}</strong> {{ $invoice->notes }}</div>
            @endif
            <div class="mono" style="margin-top: 4px;">{{ __('Verify Code:') }} {{ $verifyCode }}</div>
        </div>

        <div class="summary-box">
            @if($discount > 0)
                <div class="summary-line">
                    <span>{{ __('Subtotal') }}</span>
                    <span class="mono">@currency($subtotal)</span>
                </div>
                <div class="summary-line">
                    <span>{{ __('Discount') }}</span>
                    <span class="mono">-@currency($discount)</span>
                </div>
            @endif
            <div class="summary-line total">
                <span>{{ __('Total Invoiced') }}</span>
                <span class="mono">@currency($totalAmount)</span>
            </div>
            <div class="summary-line">
                <span>{{ __('Paid Amount') }}</span>
                <span class="mono" style="color: #047857; font-weight: 700;">@currency($paidAmount)</span>
            </div>
            <div class="summary-line">
                <span>{{ __('Due Balance') }}</span>
                <span class="mono" style="font-weight: 700; color: {{ $dueAmount > 0 ? '#b91c1c' : '#047857' }};">@currency($dueAmount)</span>
            </div>
        </div>
    </section>
@endsection
