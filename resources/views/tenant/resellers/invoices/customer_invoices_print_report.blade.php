@php
    $sumPayable = 0;
    $sumPaid = 0;
    $sumDue = 0;
@endphp

@extends('layouts.print')

@section('title', __('Customer Invoices Summary Report') . ' - ' . ($reseller->name ?? ($tenant->company_name ?? $tenant->name)))
@section('print_width', '960px')
@section('print_button_label', __('Print Report'))

@push('styles')
<style>
    @page {
        size: A4 landscape;
        margin: 10mm;
    }

    .report-sign-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px;
        margin-top: 24px;
    }

    .report-sign-box {
        text-align: center;
        font-size: 11px;
    }

    .report-sign-line {
        border-top: 1px solid #475569;
        width: 200px;
        margin: 0 auto 5px;
        padding-top: 4px;
        font-weight: 700;
        color: var(--ink);
    }

    .report-sign-role {
        font-size: 10px;
        color: var(--muted);
    }
</style>
@endpush

@section('content')
    @include('layouts.partials.print_header', [
        'tenant' => $tenant,
        'subtitle' => $reseller ? (__('Partner:') . ' ' . $reseller->name . ($reseller->code ? " ({$reseller->code})" : '')) : null,
        'docTitle' => __('Customer Invoices Summary Report'),
        'docNo' => count($invoices) . ' ' . __('INVOICES'),
        'docSub' => !empty($month) ? (__('Month:') . ' ' . $month) : __('All Months'),
        'docDate' => now(),
        'statusLabel' => strtoupper($status ?: __('ALL')),
        'statusClass' => '',
    ])

    <table class="amount-table">
        <thead>
            <tr>
                <th class="ctr" style="width: 34px;">#</th>
                <th style="width: 115px;">{{ __('Invoice No') }}</th>
                <th>{{ __('Customer Name') }}</th>
                <th class="ctr" style="width: 95px;">{{ __('Customer ID') }}</th>
                <th class="ctr" style="width: 85px;">{{ __('Month') }}</th>
                <th style="width: 115px;">{{ __('Package') }}</th>
                <th class="num" style="width: 95px;">{{ __('Payable') }}</th>
                <th class="num" style="width: 95px;">{{ __('Paid') }}</th>
                <th class="num" style="width: 95px;">{{ __('Due') }}</th>
                <th class="ctr" style="width: 80px;">{{ __('Status') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invoices as $idx => $inv)
                @php
                    $sumPayable += (float) $inv->total_payable;
                    $sumPaid += (float) $inv->paid_amount;
                    $sumDue += (float) $inv->due_amount;
                    $rawStatus = strtolower((string) ($inv->status ?? 'unpaid'));
                    $badgeBg = $rawStatus === 'paid' ? 'var(--ok-bg)' : 'var(--void-bg)';
                    $badgeInk = $rawStatus === 'paid' ? 'var(--ok-ink)' : 'var(--void-ink)';
                    $badgeBd = $rawStatus === 'paid' ? 'var(--ok-bd)' : 'var(--void-bd)';
                @endphp
                <tr>
                    <td class="ctr mono" style="color: var(--muted);">{{ $idx + 1 }}</td>
                    <td class="mono" style="font-weight: 700; color: var(--brand-dark);">{{ $inv->invoice_no }}</td>
                    <td style="font-weight: 600;">{{ $inv->customer?->name ?? __('N/A') }}</td>
                    <td class="ctr mono">{{ $inv->customer?->customer_id ?? __('N/A') }}</td>
                    <td class="ctr mono">{{ $inv->billing_month ? \Carbon\Carbon::parse($inv->billing_month . '-01')->translatedFormat('M Y') : __('N/A') }}</td>
                    <td>{{ $inv->customer?->package_display_name ?? $inv->package?->name ?? ($inv->package_name ?? __('N/A')) }}</td>
                    <td class="num" style="font-weight: 700;">@currency($inv->total_payable)</td>
                    <td class="num" style="font-weight: 700; color: #047857;">@currency($inv->paid_amount)</td>
                    <td class="num" style="font-weight: 700; color: {{ $inv->due_amount > 0 ? '#be123c' : 'var(--muted)' }};">@currency($inv->due_amount)</td>
                    <td class="ctr">
                        <span style="display: inline-block; padding: 2px 6px; border-radius: 999px; font-size: 9.5px; font-weight: 700; text-transform: uppercase; background: {{ $badgeBg }}; color: {{ $badgeInk }}; border: 1px solid {{ $badgeBd }};">
                            {{ strtoupper($inv->status) }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="ctr" style="padding: 20px; color: var(--muted);">
                        {{ __('No customer invoice records found.') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background: var(--soft); font-weight: 800; border-top: 2px solid var(--line);">
                <td colspan="6" class="num">{{ __('Total Sum:') }}</td>
                <td class="num">@currency($sumPayable)</td>
                <td class="num" style="color: #047857;">@currency($sumPaid)</td>
                <td class="num" style="color: #be123c;">@currency($sumDue)</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="report-sign-grid">
        <div class="report-sign-box">
            <div class="report-sign-line">{{ __('Prepared By') }}</div>
            <div class="report-sign-role">{{ $authUser->name }} ({{ __('Staff') }})</div>
        </div>
        <div class="report-sign-box">
            <div class="report-sign-line">{{ __('Authorized Signature') }}</div>
            <div class="report-sign-role">{{ $tenant->company_name ?? $tenant->name ?? __('ISP Management') }}</div>
        </div>
    </div>
@endsection
