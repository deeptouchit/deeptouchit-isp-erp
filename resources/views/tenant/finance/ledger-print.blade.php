@php
    $statementTitle = match ($tab) {
        'pnl' => __('Statement of Profit & Loss'),
        'cashbook' => __('Cash & Bank Summary'),
        'heads' => __('Chart of Accounts Head Summary'),
        default => __('Official Financial Statement & General Ledger'),
    };
@endphp

@extends('layouts.print')

@section('title', $statementTitle . ' - ' . ($tenant->company_name ?? $tenant->name))
@section('doc_type', 'ledger_statement')
@section('print_width', '960px')
@section('print_button_label', __('Print Document'))

@push('styles')
<style>
    @page {
        size: A4 landscape;
        margin: 10mm;
    }

    .ledger-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 16px;
    }

    .ledger-kpi-card {
        border: 1px solid var(--line);
        background: var(--soft);
        border-radius: 6px;
        padding: 9px 11px;
    }

    .ledger-kpi-label {
        display: block;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--muted);
        margin-bottom: 2px;
    }

    .ledger-kpi-value {
        display: block;
        font-size: 14px;
        font-weight: 800;
        color: var(--ink);
    }

    .text-green { color: #047857; }
    .text-rose { color: #be123c; }
    .text-cyan { color: #0e7490; }

    .pnl-container {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }

    .pnl-card {
        border: 1px solid var(--line);
        border-radius: 6px;
        overflow: hidden;
        background: #ffffff;
    }

    .pnl-card-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 11px;
        font-size: 11.5px;
        font-weight: 700;
        border-bottom: 1px solid var(--line);
    }

    .pnl-green-head { background: #ecfdf5; color: #065f46; border-bottom-color: #a7f3d0; }
    .pnl-amber-head { background: #fffbeb; color: #92400e; border-bottom-color: #fde68a; }
    .pnl-rose-head { background: #fff1f2; color: #9f1239; border-bottom-color: #fecdd3; }
    .pnl-sky-head { background: #f0f9ff; color: #0369a1; border-bottom-color: #bae6fd; }

    .pnl-row,
    .pnl-total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        padding: 6px 11px;
        font-size: 11.5px;
        border-bottom: 1px dashed #e2e8f0;
    }

    .pnl-total-row {
        border-bottom: none;
        font-weight: 800;
        border-top: 1px solid var(--line);
    }

    .pnl-highlight {
        background: var(--soft);
        border: 1px solid var(--line);
        border-radius: 6px;
        padding: 12px 16px;
        margin-bottom: 16px;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .ledger-meta-strip {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 11px;
        color: var(--muted);
        margin-bottom: 8px;
    }

    .ledger-sign-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-top: 26px;
    }

    .ledger-sign-box {
        text-align: center;
        font-size: 11px;
    }

    .ledger-sign-line {
        border-top: 1px solid #475569;
        margin-bottom: 5px;
        padding-top: 4px;
        font-weight: 700;
        color: var(--ink);
    }

    .ledger-sign-role {
        font-size: 10px;
        color: var(--muted);
    }
</style>
@endpush

@section('content')
    @include('layouts.partials.print_header', [
        'tenant' => $tenant,
        'subtitle' => $resellerPortal ? __('Partner Accounting Operations') : __('Central NOC & Financial Accounting Operations'),
        'docTitle' => $statementTitle,
        'docNo' => strtoupper($tab ?: 'LEDGER'),
        'docSub' => __('Period:') . ' ' . $periodLabel,
        'docDate' => now(),
        'statusLabel' => __('OFFICIAL STATEMENT'),
        'statusClass' => '',
    ])

    <div class="ledger-kpi-grid">
        <div class="ledger-kpi-card">
            <span class="ledger-kpi-label">{{ __('Gross Revenue') }}</span>
            <span class="ledger-kpi-value mono text-green">@currency($kpi['gross_revenue'])</span>
        </div>
        <div class="ledger-kpi-card">
            <span class="ledger-kpi-label">{{ __($resellerPortal ? 'Wholesale Cost' : 'Upstream COGS') }}</span>
            <span class="ledger-kpi-value mono text-rose">@currency($kpi['upstream_cogs'] ?? $kpi['cogs_upstream'] ?? 0)</span>
        </div>
        <div class="ledger-kpi-card">
            <span class="ledger-kpi-label">{{ __('Gross Margin') }}</span>
            <span class="ledger-kpi-value mono text-cyan">
                @currency($pnl['gross_profit'] ?? $pnl['gross_operating_margin'] ?? (($kpi['gross_revenue'] ?? 0) - ($kpi['upstream_cogs'] ?? 0)))
                <span style="font-size: 10.5px; font-weight: 600; color: var(--muted);">({{ $pnl['gross_margin'] ?? $kpi['gross_margin'] ?? 0 }}%)</span>
            </span>
        </div>
        <div class="ledger-kpi-card">
            <span class="ledger-kpi-label">{{ __('Net Operating Profit') }}</span>
            <span class="ledger-kpi-value mono {{ $kpi['net_profit'] >= 0 ? 'text-cyan' : 'text-rose' }}">
                @currency($kpi['net_profit'])
                <span style="font-size: 10.5px; font-weight: 600; color: var(--muted);">({{ $kpi['profit_margin'] }}%)</span>
            </span>
        </div>
    </div>

    @if($tab === 'pnl')
        <div class="pnl-container" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
            <div class="pnl-card">
                <div class="pnl-card-head pnl-green-head">
                    <span>{{ __('A. Revenue & Incomes') }}</span>
                    <span class="mono">@currency($pnl['total_gross_revenue'])</span>
                </div>
                <div>
                    <div class="pnl-row">
                        <span>{{ __('1. Customer Retail') }}</span>
                        <span class="mono" style="font-weight: 700;">@currency($pnl['retail_revenue'])</span>
                    </div>
                    @unless($resellerPortal)
                        <div class="pnl-row">
                            <span>{{ __('2. Reseller Wholesale') }}</span>
                            <span class="mono" style="font-weight: 700;">@currency($pnl['wholesale_revenue'])</span>
                        </div>
                    @endunless
                    @foreach($pnl['direct_income_groups'] as $headName => $amount)
                        <div class="pnl-row">
                            <span>{{ $headName }}</span>
                            <span class="mono" style="font-weight: 700;">@currency($amount)</span>
                        </div>
                    @endforeach
                    <div class="pnl-total-row pnl-green-head">
                        <span>{{ __('Gross Revenue (A):') }}</span>
                        <span class="mono">@currency($pnl['total_gross_revenue'])</span>
                    </div>
                </div>
            </div>

            <div class="pnl-card">
                <div class="pnl-card-head pnl-amber-head">
                    <span>{{ __($resellerPortal ? 'B. Wholesale Cost' : 'B. Upstream COGS') }}</span>
                    <span class="mono">@currency($pnl['total_cogs'] ?? $pnl['total_upstream_cogs'] ?? 0)</span>
                </div>
                <div>
                    @forelse(($pnl['cogs_groups'] ?? $pnl['upstream_cogs_groups'] ?? []) as $headName => $amount)
                        <div class="pnl-row">
                            <span>{{ $headName }}</span>
                            <span class="mono text-rose" style="font-weight: 700;">@currency($amount)</span>
                        </div>
                    @empty
                        <div style="padding: 12px; text-align: center; color: var(--muted);">{{ __($resellerPortal ? 'No wholesale payments.' : 'No upstream carrier payments.') }}</div>
                    @endforelse
                    <div class="pnl-total-row pnl-amber-head">
                        <span>{{ __($resellerPortal ? 'Total Wholesale Cost (B):' : 'Total Upstream (B):') }}</span>
                        <span class="mono">@currency($pnl['total_cogs'] ?? $pnl['total_upstream_cogs'] ?? 0)</span>
                    </div>
                </div>
            </div>

            <div class="pnl-card">
                <div class="pnl-card-head pnl-rose-head">
                    <span>{{ __('C. Operating OPEX') }}</span>
                    <span class="mono">@currency($pnl['total_expenses'])</span>
                </div>
                <div>
                    @forelse($pnl['expense_groups'] as $headName => $amount)
                        <div class="pnl-row">
                            <span>{{ $headName }}</span>
                            <span class="mono text-rose" style="font-weight: 700;">@currency($amount)</span>
                        </div>
                    @empty
                        <div style="padding: 12px; text-align: center; color: var(--muted);">{{ __('No OPEX transactions.') }}</div>
                    @endforelse
                    <div class="pnl-total-row pnl-rose-head">
                        <span>{{ __('Total OPEX (C):') }}</span>
                        <span class="mono">@currency($pnl['total_expenses'])</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="pnl-highlight">
            <div style="border-right: 1px solid var(--line); padding-right: 16px;">
                <span class="ledger-kpi-label">{{ __('Gross Operating Profit (A - B)') }}</span>
                <div class="mono text-cyan" style="font-size: 16px; font-weight: 800; margin-top: 2px;">
                    @currency($pnl['gross_profit'] ?? $pnl['gross_operating_margin'] ?? 0)
                </div>
                <span style="font-size: 11px; color: var(--muted);">{{ __('Gross Margin:') }} <strong class="text-green">{{ $pnl['gross_margin'] ?? $pnl['gross_margin_pct'] ?? 0 }}%</strong></span>
            </div>
            <div>
                <span class="ledger-kpi-label">{{ __('Net Operating Profit (Gross Profit - OPEX)') }}</span>
                <div class="mono {{ $pnl['net_profit'] >= 0 ? 'text-cyan' : 'text-rose' }}" style="font-size: 16px; font-weight: 800; margin-top: 2px;">
                    @currency($pnl['net_profit'])
                </div>
                <span style="font-size: 11px; color: var(--muted);">{{ __('Net Operating Margin:') }} <strong class="text-green">{{ $pnl['profit_margin'] }}%</strong></span>
            </div>
        </div>
    @elseif($tab === 'cashbook')
        <div class="pnl-container">
            <div class="pnl-card">
                <div class="pnl-card-head pnl-amber-head">
                    <span>{{ __('Physical Cash In Hand Book') }}</span>
                    <span class="mono">@currency($cashbook['cash_net'])</span>
                </div>
                <div>
                    <div class="pnl-row">
                        <span>{{ __('Total Cash Inflows') }}</span>
                        <span class="mono text-green">+@currency($cashbook['cash_in'])</span>
                    </div>
                    @if($resellerPortal)
                        <div class="pnl-row">
                            <span>{{ __('Approved Cash Handovers (Internal Transfer)') }}</span>
                            <span class="mono">@currency($cashbook['approved_handovers'])</span>
                        </div>
                    @endif
                    <div class="pnl-row">
                        <span>{{ __('Total Cash Outflows (Disbursed)') }}</span>
                        <span class="mono text-rose">-@currency($cashbook['cash_out'])</span>
                    </div>
                    <div class="pnl-total-row pnl-amber-head">
                        <span>{{ __('Net Cash in Hand:') }}</span>
                        <span class="mono">@currency($cashbook['cash_net'])</span>
                    </div>
                </div>
            </div>

            <div class="pnl-card">
                <div class="pnl-card-head pnl-sky-head">
                    <span>{{ __('Bank & Digital MFS Accounts Book') }}</span>
                    <span class="mono">@currency($cashbook['bank_net'])</span>
                </div>
                <div>
                    <div class="pnl-row">
                        <span>{{ __('Total Bank & MFS Deposits') }}</span>
                        <span class="mono text-green">+@currency($cashbook['bank_in'])</span>
                    </div>
                    <div class="pnl-row">
                        <span>{{ __('Total Bank Disbursements') }}</span>
                        <span class="mono text-rose">-@currency($cashbook['bank_out'])</span>
                    </div>
                    <div class="pnl-total-row pnl-sky-head">
                        <span>{{ __('Net Bank & MFS Position:') }}</span>
                        <span class="mono">@currency($cashbook['bank_net'])</span>
                    </div>
                </div>
            </div>
        </div>
    @elseif($tab === 'heads')
        <table class="amount-table">
            <thead>
                <tr>
                    <th class="ctr" style="width: 38px;">#</th>
                    <th style="width: 110px;">{{ __('Head Code') }}</th>
                    <th>{{ __('Account Head Title') }}</th>
                    <th class="ctr" style="width: 90px;">{{ __('Type') }}</th>
                    <th class="num" style="width: 120px;">{{ __('Debit (Expense)') }}</th>
                    <th class="num" style="width: 120px;">{{ __('Credit (Revenue)') }}</th>
                    <th class="num" style="width: 130px;">{{ __('Net Balance') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($headSummary as $i => $h)
                    <tr>
                        <td class="ctr mono" style="color: var(--muted);">{{ $i + 1 }}</td>
                        <td class="mono" style="font-weight: 700;">{{ $h['code'] }}</td>
                        <td style="font-weight: 600;">{{ $h['name'] }}</td>
                        <td class="ctr" style="font-size: 10px; font-weight: 700; text-transform: uppercase;">
                            {{ $h['type'] === 'income' ? __('Income') : __('Expense') }}
                        </td>
                        <td class="num text-rose">{{ $h['debit'] > 0 ? number_format($h['debit'], 2) : '—' }}</td>
                        <td class="num text-green">{{ $h['credit'] > 0 ? number_format($h['credit'], 2) : '—' }}</td>
                        <td class="num" style="font-weight: 700;">{{ number_format($h['net'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="ledger-meta-strip">
            <span><strong>{{ __('Opening Balance:') }}</strong> <span class="mono">@currency($openingBalance['net'])</span></span>
            <span><strong>{{ __('Total Transactions:') }}</strong> <span class="mono">{{ count($entries) }}</span></span>
        </div>

        <table class="amount-table">
            <thead>
                <tr>
                    <th class="ctr" style="width: 36px;">#</th>
                    <th style="width: 118px;">{{ __('Date & Time') }}</th>
                    <th style="width: 120px;">{{ __('Voucher / Ref') }}</th>
                    <th style="width: 145px;">{{ __('Account Head') }}</th>
                    <th>{{ __('Narrative / Particulars') }}</th>
                    <th class="num" style="width: 96px;">{{ __('Debit (-)') }}</th>
                    <th class="num" style="width: 96px;">{{ __('Credit (+)') }}</th>
                    <th class="num" style="width: 112px;">{{ __('Balance') }}</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $printRunning = $openingBalance['net'];
                @endphp
                @forelse($entries as $i => $item)
                    @php
                        $deb = $item['type'] === 'debit' ? $item['amount'] : 0;
                        $crd = $item['type'] === 'credit' ? $item['amount'] : 0;
                        $printRunning += ($crd - $deb);
                    @endphp
                    <tr>
                        <td class="ctr mono" style="color: var(--muted);">{{ $i + 1 }}</td>
                        <td class="mono">{{ $item['date'] }}</td>
                        <td class="mono" style="font-weight: 700; color: var(--brand-dark);">{{ $item['ref_no'] }}</td>
                        <td style="font-weight: 600;">{{ $item['category'] }}</td>
                        <td style="color: var(--muted);">{{ $item['description'] }}</td>
                        <td class="num text-rose">{{ $deb > 0 ? '-' . number_format($deb, 2) : '—' }}</td>
                        <td class="num text-green">{{ $crd > 0 ? '+' . number_format($crd, 2) : '—' }}</td>
                        <td class="num" style="font-weight: 700; color: {{ $printRunning >= 0 ? 'var(--ink)' : '#be123c' }};">
                            {{ number_format($printRunning, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="ctr" style="padding: 20px; color: var(--muted);">
                            {{ __('No financial ledger records found for this period.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <div class="ledger-sign-grid">
        <div class="ledger-sign-box">
            <div class="ledger-sign-line">{{ __('Prepared By') }}</div>
            <div class="ledger-sign-role">{{ __('Accounts Officer') }}</div>
        </div>
        <div class="ledger-sign-box">
            <div class="ledger-sign-line">{{ __('Verified By') }}</div>
            <div class="ledger-sign-role">{{ __('Finance Manager') }}</div>
        </div>
        <div class="ledger-sign-box">
            <div class="ledger-sign-line">{{ __('Internal Auditor') }}</div>
            <div class="ledger-sign-role">{{ __('Audit & Compliance') }}</div>
        </div>
        <div class="ledger-sign-box">
            <div class="ledger-sign-line">{{ __('Approved By') }}</div>
            <div class="ledger-sign-role">{{ __('Managing Director / CEO') }}</div>
        </div>
    </div>
@endsection
