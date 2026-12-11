@php
    $reseller = $recharge->reseller;
    $docNo = $recharge->recharge_no ?: ('RCH-' . $recharge->id);
    $docDate = $recharge->created_at ?? now();

    $rawStatus = strtoupper((string) ($recharge->status ?? 'PENDING'));
    $isVoid = in_array($rawStatus, ['REJECTED', 'CANCELLED', 'VOID'], true);
    $statusLabel = $recharge->status_badge['label'] ?? match ($rawStatus) {
        'APPROVED' => __('APPROVED'),
        'PENDING' => __('PENDING'),
        'REJECTED' => __('REJECTED'),
        default => $rawStatus,
    };

    $amount = (float) ($recharge->amount ?? 0);
    $bonusAmount = (float) ($recharge->bonus_amount ?? 0);
    $totalCredited = (float) ($recharge->total_credited ?? ($amount + $bonusAmount));
    $methodLabel = $recharge->payment_method_badge['label'] ?? strtoupper((string) ($recharge->payment_method ?? 'CASH'));

    $requestedMode = strtolower((string) request('mode', $defaultMode ?? 'standard'));
    $initialMode = $requestedMode === 'thermal' ? 'thermal' : 'standard';
    $verifyCode = strtoupper(substr(sha1(($tenant->id ?? 0) . '|' . $docNo . '|' . number_format($totalCredited, 2, '.', '')), 0, 10));
@endphp

@extends('layouts.print')

@section('title', __('Recharge Receipt Voucher') . ' #' . $docNo)
@section('doc_type', 'recharge_voucher')
@section('has_thermal', '1')
@section('initial_mode', $initialMode)
@section('print_button_label', __('Print Receipt'))

@section('content')
    @include('layouts.partials.print_header', [
        'tenant' => $tenant,
        'isVoid' => $isVoid,
        'subtitle' => $reseller ? (__('Partner:') . ' ' . $reseller->name . ($reseller->code ? " ({$reseller->code})" : '')) : null,
        'docTitle' => __('Recharge Receipt Voucher'),
        'docNo' => $docNo,
        'docSub' => null,
        'docDate' => $docDate,
        'statusLabel' => $statusLabel,
        'statusClass' => $isVoid ? 'void' : '',
    ])

    <section class="info-grid">
        <div class="info-box">
            <div class="info-label">{{ __('Reseller Details') }}</div>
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
            <div class="info-label">{{ __('Transaction Details') }}</div>
            <div class="info-row"><span>{{ __('Method') }}</span><strong>{{ $methodLabel }}</strong></div>
            @if($recharge->gateway_trx_id)
                <div class="info-row"><span>{{ __('TrxID') }}</span><strong class="mono">{{ $recharge->gateway_trx_id }}</strong></div>
            @endif
            @if($recharge->bank_name)
                <div class="info-row"><span>{{ __('Bank') }}</span><strong>{{ $recharge->bank_name }}@if($recharge->bank_branch) ({{ $recharge->bank_branch }})@endif</strong></div>
            @endif
            <div class="info-row"><span>{{ __('Prepared By') }}</span><strong>{{ $recharge->creator?->name ?? __('System') }}</strong></div>
            @if($recharge->approver?->name)
                <div class="info-row"><span>{{ __('Approved By') }}</span><strong>{{ $recharge->approver->name }}</strong></div>
            @endif
        </div>
    </section>

    <table class="amount-table">
        <thead>
            <tr>
                <th>{{ __('Description') }}</th>
                <th>{{ __('Date') }}</th>
                <th class="num">{{ __('Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>{{ __('Wallet Recharge Deposit') }}</strong>
                    <div style="color: var(--muted); font-size: 11px;">{{ __('Principal wallet top-up amount') }}</div>
                </td>
                <td>{{ $docDate->format('d M, Y') }}</td>
                <td class="num mono">@currency($amount)</td>
            </tr>
            @if($bonusAmount > 0)
                <tr>
                    <td>
                        <strong>{{ __('Promotional / Bonus Credit') }}</strong>
                        <div style="color: var(--muted); font-size: 11px;">{{ __('Additional bonus credited to reseller wallet') }}</div>
                    </td>
                    <td>{{ $docDate->format('d M, Y') }}</td>
                    <td class="num mono">+@currency($bonusAmount)</td>
                </tr>
            @endif
        </tbody>
    </table>

    <section class="summary-wrap">
        <div class="payment-meta">
            @if(!empty($recharge->notes))
                <div><strong>{{ __('Note:') }}</strong> {{ $recharge->notes }}</div>
            @endif
            <div class="mono" style="margin-top: 4px;">{{ __('Verify Code:') }} {{ $verifyCode }}</div>
        </div>

        <div class="summary-box">
            <div class="summary-line">
                <span>{{ __('Recharge Amount') }}</span>
                <span class="mono">@currency($amount)</span>
            </div>
            @if($bonusAmount > 0)
                <div class="summary-line">
                    <span>{{ __('Bonus Credit') }}</span>
                    <span class="mono">+@currency($bonusAmount)</span>
                </div>
            @endif
            <div class="summary-line total">
                <span>{{ __('Total Credited') }}</span>
                <span class="mono">@currency($totalCredited)</span>
            </div>
        </div>
    </section>
@endsection
