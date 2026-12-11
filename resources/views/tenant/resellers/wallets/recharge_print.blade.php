<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Recharge Receipt Voucher') }} - {{ $recharge->recharge_no }}</title>
    <style>
        :root {
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e2e8f0;
            --soft: #f8fafc;
            --accent: #0891b2;
            --emerald: #047857;
            --emerald-bg: #ecfdf5;
            --amber: #b45309;
            --amber-bg: #fffbeb;
            --rose: #be123c;
            --rose-bg: #fff1f2;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px 16px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f1f5f9;
            color: var(--ink);
            font-size: 13px;
            line-height: 1.5;
        }
        .toolbar {
            max-width: 780px;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .toolbar-title {
            font-size: 13px;
            font-weight: 600;
            color: #475569;
        }
        .toolbar-actions {
            display: flex;
            gap: 8px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 36px;
            padding: 0 16px;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink);
            text-decoration: none;
        }
        .btn-primary {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        .voucher {
            max-width: 780px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
        }
        .voucher-header {
            padding: 24px 28px;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
        }
        .company-name {
            margin: 0 0 4px;
            font-size: 19px;
            font-weight: 700;
            color: var(--ink);
        }
        .company-meta {
            margin: 0;
            font-size: 12px;
            color: var(--muted);
        }
        .voucher-badge-wrap {
            text-align: right;
        }
        .voucher-title {
            margin: 0 0 6px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--accent);
        }
        .voucher-no {
            margin: 0 0 8px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 15px;
            font-weight: 700;
            color: var(--ink);
        }
        .status-pill {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .status-approved { background: var(--emerald-bg); color: var(--emerald); border: 1px solid #a7f3d0; }
        .status-pending { background: var(--amber-bg); color: var(--amber); border: 1px solid #fde68a; }
        .status-rejected { background: var(--rose-bg); color: var(--rose); border: 1px solid #fecdd3; }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            padding: 20px 28px;
            background: var(--soft);
            border-bottom: 1px solid var(--line);
        }
        .info-label {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
            margin-bottom: 4px;
        }
        .info-value {
            font-size: 13.5px;
            font-weight: 600;
            color: var(--ink);
        }
        .info-sub {
            font-size: 12px;
            color: var(--muted);
            margin-top: 2px;
        }
        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }
        .table-wrap {
            padding: 22px 28px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--muted);
            padding: 10px 12px;
            background: var(--soft);
            border-top: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
        }
        th.num, td.num {
            text-align: right;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid var(--line);
            vertical-align: top;
        }
        .summary-row td {
            border-bottom: none;
            padding: 8px 12px;
        }
        .summary-total td {
            border-top: 2px solid var(--ink);
            border-bottom: 1px solid var(--line);
            padding: 12px;
            font-size: 15px;
            font-weight: 700;
            background: var(--soft);
        }
        .notes-box {
            margin: 0 28px 20px;
            padding: 10px 14px;
            background: var(--soft);
            border: 1px solid var(--line);
            border-radius: 6px;
            font-size: 12px;
            color: #475569;
        }
        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            padding: 28px 28px 24px;
            border-top: 1px dashed var(--line);
        }
        .sig-line {
            border-top: 1px solid #94a3b8;
            padding-top: 6px;
            font-size: 11.5px;
            color: var(--muted);
            text-align: center;
        }
        .voucher-footer {
            padding: 12px 28px;
            background: var(--soft);
            border-top: 1px solid var(--line);
            font-size: 11px;
            color: var(--muted);
            display: flex;
            justify-content: space-between;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .toolbar {
                display: none !important;
            }
            .voucher {
                border: none;
                box-shadow: none;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    @php
        $statusClass = match ($recharge->status) {
            'APPROVED' => 'status-approved',
            'PENDING' => 'status-pending',
            default => 'status-rejected',
        };
    @endphp

    <div class="toolbar">
        <div class="toolbar-title">{{ __('Recharge Receipt Voucher') }} — <span class="mono">{{ $recharge->recharge_no }}</span></div>
        <div class="toolbar-actions">
            <button type="button" class="btn" onclick="window.close()">{{ __('Close') }}</button>
            <button type="button" class="btn btn-primary" onclick="window.print()">{{ __('Print Receipt') }}</button>
        </div>
    </div>

    <div class="voucher">
        <div class="voucher-header">
            <div>
                <h1 class="company-name">{{ $tenant->company_name ?? $tenant->name }}</h1>
                @if(!empty($tenant->address))
                    <p class="company-meta">{{ $tenant->address }}</p>
                @endif
                <p class="company-meta">
                    @if(!empty($tenant->phone)) {{ __('Phone') }}: {{ $tenant->phone }} @endif
                    @if(!empty($tenant->phone) && !empty($tenant->email)) &nbsp;|&nbsp; @endif
                    @if(!empty($tenant->email)) {{ __('Email') }}: {{ $tenant->email }} @endif
                </p>
            </div>
            <div class="voucher-badge-wrap">
                <p class="voucher-title">{{ __('Recharge Receipt Voucher') }}</p>
                <p class="voucher-no">{{ $recharge->recharge_no }}</p>
                <span class="status-pill {{ $statusClass }}">
                    {{ $recharge->status_badge['label'] ?? $recharge->status }}
                </span>
            </div>
        </div>

        <div class="info-grid">
            <div>
                <div class="info-label">{{ __('Received From (Reseller)') }}</div>
                <div class="info-value">{{ $recharge->reseller?->name ?? __('Unknown Reseller') }}</div>
                <div class="info-sub">
                    {{ __('Code') }}: <span class="mono">{{ $recharge->reseller?->code ?? '—' }}</span>
                    @if($recharge->reseller?->mobile)
                        &nbsp;|&nbsp; {{ $recharge->reseller->mobile }}
                    @endif
                </div>
                @if($recharge->reseller?->address)
                    <div class="info-sub">{{ $recharge->reseller->address }}</div>
                @endif
            </div>
            <div style="text-align: right;">
                <div class="info-label">{{ __('Transaction Details') }}</div>
                <div class="info-value">{{ $recharge->created_at?->format('d M, Y h:i A') }}</div>
                <div class="info-sub">{{ __('Method') }}: {{ $recharge->payment_method_badge['label'] ?? $recharge->payment_method }}</div>
                @if($recharge->gateway_trx_id)
                    <div class="info-sub">{{ __('TrxID') }}: <span class="mono">{{ $recharge->gateway_trx_id }}</span></div>
                @endif
                @if($recharge->bank_name)
                    <div class="info-sub">{{ $recharge->bank_name }}@if($recharge->bank_branch) ({{ $recharge->bank_branch }})@endif</div>
                @endif
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Description') }}</th>
                        <th class="num">{{ __('Amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong>{{ __('Wallet Recharge Deposit') }}</strong>
                            <div class="info-sub">{{ __('Principal wallet top-up amount') }}</div>
                        </td>
                        <td class="num mono">@currency($recharge->amount)</td>
                    </tr>
                    @if((float) $recharge->bonus_amount > 0)
                        <tr>
                            <td>
                                <strong>{{ __('Promotional / Bonus Credit') }}</strong>
                                <div class="info-sub">{{ __('Additional bonus credited to reseller wallet') }}</div>
                            </td>
                            <td class="num mono">+@currency($recharge->bonus_amount)</td>
                        </tr>
                    @endif
                    <tr class="summary-total">
                        <td>{{ __('Total Wallet Credited') }}</td>
                        <td class="num mono">@currency($recharge->total_credited)</td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if($recharge->notes)
            <div class="notes-box">
                <strong>{{ __('Notes') }}:</strong> {{ $recharge->notes }}
            </div>
        @endif

        <div class="signatures">
            <div class="sig-line">
                {{ __('Prepared By') }}: {{ $recharge->creator?->name ?? __('System') }}
            </div>
            <div class="sig-line">
                {{ __('Authorized / Approved By') }}: {{ $recharge->approver?->name ?? '________________' }}
            </div>
        </div>

        <div class="voucher-footer">
            <span>{{ __('Generated on') }}: {{ now()->format('d M, Y h:i A') }}</span>
            <span>{{ __('Computer-generated official recharge voucher') }}</span>
        </div>
    </div>
</body>
</html>
