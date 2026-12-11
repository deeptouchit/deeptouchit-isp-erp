@php
    $reseller = $reseller ?? $invoice->reseller;
    $rawStatus = strtolower((string) ($invoice->payment_status ?? 'unpaid'));
    $isVoid = in_array($rawStatus, ['cancelled', 'canceled', 'void'], true);
    $statusLabel = $invoice->status_badge['label'] ?? strtoupper($rawStatus);
    $statusClass = $isVoid ? 'void' : ($rawStatus === 'paid' ? '' : 'warn');
    $billingMonthLabel = $invoice->billing_month ? $invoice->billing_month->translatedFormat('F Y') : __('Current');
@endphp

@extends('layouts.print')

@section('title', __('Wholesale / Subscription Invoice') . ' #' . $invoice->invoice_no)
@section('print_button_label', __('Print Invoice'))

@section('content')
    @include('layouts.partials.print_header', [
        'tenant' => $tenant,
        'isVoid' => $isVoid,
        'docTitle' => __('Wholesale / Subscription Invoice'),
        'docNo' => $invoice->invoice_no,
        'docSub' => __('Billing Month:') . ' ' . $billingMonthLabel,
        'docDate' => $invoice->created_at,
        'statusLabel' => $statusLabel,
        'statusClass' => $statusClass,
    ])

    <section class="info-grid">
        <div class="info-box">
            <div class="info-label">{{ __('Invoice To (Client / Partner)') }}</div>
            <div class="info-row"><span>{{ __('Partner Name') }}</span><strong>{{ $reseller?->name ?? '—' }}</strong></div>
            <div class="info-row"><span>{{ __('Partner Code') }}</span><strong class="mono">{{ $reseller?->code ?? '—' }}</strong></div>
            @if($reseller?->contact_person)
                <div class="info-row"><span>{{ __('Contact') }}</span><strong>{{ $reseller->contact_person }}</strong></div>
            @endif
            @if($reseller?->mobile)
                <div class="info-row"><span>{{ __('Mobile') }}</span><strong class="mono">{{ $reseller->mobile }}</strong></div>
            @endif
            @if($reseller?->address)
                <div class="info-row"><span>{{ __('Address') }}</span><strong>{{ $reseller->address }}</strong></div>
            @endif
        </div>

        <div class="info-box">
            <div class="info-label">{{ __('Billing Information') }}</div>
            <div class="info-row"><span>{{ __('Invoice Type') }}</span><strong>{{ $invoice->type_label }}</strong></div>
            <div class="info-row"><span>{{ __('Billing Month') }}</span><strong>{{ $billingMonthLabel }}</strong></div>
            <div class="info-row"><span>{{ __('Due Date') }}</span><strong class="mono">{{ $invoice->due_date ? $invoice->due_date->translatedFormat('d M Y') : __('Immediate') }}</strong></div>
            @if($invoice->paid_at)
                <div class="info-row"><span>{{ __('Paid On') }}</span><strong class="mono">{{ $invoice->paid_at->translatedFormat('d M Y, h:i A') }}</strong></div>
            @endif
        </div>
    </section>

    <table class="amount-table">
        <thead>
            <tr>
                <th class="ctr" style="width: 44px;">#</th>
                <th>{{ __('Service Item / Description') }}</th>
                <th class="ctr">{{ __('Qty') }}</th>
                <th class="num">{{ __('Unit Rate') }}</th>
                <th class="num">{{ __('Total Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $idx => $item)
                <tr>
                    <td class="ctr mono">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $item['item'] ?? __('Wholesale Service') }}</strong>
                        @if(!empty($item['description']))
                            <div style="color: var(--muted); font-size: 11px;">{{ $item['description'] }}</div>
                        @endif
                    </td>
                    <td class="ctr mono">{{ $item['qty'] ?? 1 }} {{ $item['unit'] ?? '' }}</td>
                    <td class="num">@currency($item['rate'] ?? 0)</td>
                    <td class="num" style="font-weight: 700;">@currency($item['total'] ?? 0)</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <section class="summary-wrap">
        <div class="payment-meta">
            @if($invoice->notes)
                <div><strong>{{ __('Notes & Terms:') }}</strong> {{ $invoice->notes }}</div>
            @endif
        </div>

        <div class="summary-box">
            <div class="summary-line">
                <span>{{ __('Subtotal') }}</span>
                <span class="mono">@currency($invoice->subtotal)</span>
            </div>
            @if(($invoice->discount ?? 0) > 0)
                <div class="summary-line">
                    <span>{{ __('Discount') }}</span>
                    <span class="mono">-@currency($invoice->discount)</span>
                </div>
            @endif
            @if(($invoice->vat_tax ?? 0) > 0)
                <div class="summary-line">
                    <span>{{ __('VAT / Tax') }}</span>
                    <span class="mono">+@currency($invoice->vat_tax)</span>
                </div>
            @endif
            <div class="summary-line total">
                <span>{{ __('Grand Total') }}</span>
                <span class="mono">@currency($invoice->amount)</span>
            </div>
            <div class="summary-line">
                <span>{{ __('Total Paid') }}</span>
                <span class="mono" style="font-weight: 700; color: #047857;">@currency($invoice->paid_amount)</span>
            </div>
            <div class="summary-line">
                <span>{{ __('Due Balance') }}</span>
                <span class="mono" style="font-weight: 700; color: {{ $invoice->due_amount > 0 ? '#b91c1c' : '#047857' }};">@currency($invoice->due_amount)</span>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div>
            <div><strong>{{ __('Official Wholesale / Subscription Invoice') }}</strong></div>
            <div>{{ $tenant->company_name ?? $tenant->name }}</div>
        </div>
        <div class="sig-row">
            <div class="sig-box"><div class="sig-line">{{ __('Partner Signature') }}</div></div>
            <div class="sig-box"><div class="sig-line">{{ __('Authorized Finance Seal') }}</div></div>
        </div>
    </footer>
@endsection
