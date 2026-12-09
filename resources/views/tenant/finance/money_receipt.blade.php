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
    $collectorName = $payment?->collector?->name ?? __('System / Counter');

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

    $companyName = $tenant->company_name ?? $tenant->name ?? __('ISP Network');
    $companyPhone = $tenant->billing_phone ?? $tenant->phone ?? null;
    $companyEmail = $tenant->email ?? null;
    $companyAddress = $tenant->address ?? null;
    $logoUrl = $tenant->logo_url ?? null;

    $requestedMode = strtolower((string) request('mode', $defaultMode ?? 'standard'));
    $initialMode = $requestedMode === 'thermal' ? 'thermal' : 'standard';
    $verifyCode = strtoupper(substr(sha1(($tenant->id ?? 0) . '|' . $docNo . '|' . number_format($paidAmount, 2, '.', '')), 0, 10));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Money Receipt') }} #{{ $docNo }} - {{ $companyName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Da+2:wght@400..800&display=optional" rel="stylesheet">
    <style>
        :root {
            --brand: #0891b2;
            --brand-dark: #0e7490;
            --ink: #0f172a;
            --muted: #475569;
            --line: #cbd5e1;
            --soft: #f8fafc;
            --ok-bg: #ecfdf5;
            --ok-ink: #047857;
            --ok-bd: #a7f3d0;
            --void-ink: #b91c1c;
            --void-bg: #fef2f2;
            --void-bd: #fecaca;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            margin: 0;
            padding: 20px 12px 36px;
            background: #f1f5f9;
            color: var(--ink);
            font-family: "Baloo Da 2", "Hind Siliguri", "Source Sans 3", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 12px;
            line-height: 1.45;
        }

        .toolbar {
            max-width: 720px;
            margin: 0 auto 14px;
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 8px 12px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
        }

        .toolbar-group {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 32px;
            padding: 0 12px;
            border-radius: 6px;
            border: 1px solid var(--line);
            background: #ffffff;
            color: var(--ink);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
        }

        .btn:hover { background: #f8fafc; }
        .btn-primary {
            background: var(--brand);
            border-color: var(--brand-dark);
            color: #ffffff;
        }
        .btn-primary:hover { background: var(--brand-dark); }
        .btn-active {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
        }
        .btn-active:hover { background: #1e293b; }

        /* Standard A4/A5 Receipt Sheet */
        .receipt-sheet {
            position: relative;
            max-width: 720px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 24px 28px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
            overflow: hidden;
        }

        .void-stamp {
            position: absolute;
            top: 44%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-24deg);
            font-size: 46px;
            font-weight: 900;
            letter-spacing: 6px;
            color: rgba(185, 28, 28, 0.16);
            border: 5px solid rgba(185, 28, 28, 0.22);
            padding: 6px 22px;
            border-radius: 8px;
            pointer-events: none;
            z-index: 5;
            white-space: nowrap;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            border-bottom: 2px solid var(--ink);
            padding-bottom: 14px;
            margin-bottom: 16px;
        }

        .brand-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .brand-logo {
            width: 42px;
            height: 42px;
            border-radius: 8px;
            object-fit: contain;
            border: 1px solid var(--line);
            background: #fff;
        }

        .brand-monogram {
            width: 42px;
            height: 42px;
            border-radius: 8px;
            background: var(--brand);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 16px;
            flex-shrink: 0;
        }

        .company-name {
            margin: 0;
            font-size: 17px;
            font-weight: 800;
            letter-spacing: -0.2px;
            text-transform: uppercase;
        }

        .company-meta {
            margin-top: 4px;
            color: var(--muted);
            font-size: 11px;
        }

        .doc-meta {
            text-align: right;
            flex-shrink: 0;
        }

        .doc-title {
            display: inline-block;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            padding: 3px 9px;
            border-radius: 5px;
            background: var(--soft);
            border: 1px solid var(--line);
            margin-bottom: 6px;
        }

        .doc-no {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 14px;
            font-weight: 800;
            margin: 0;
        }

        .doc-sub {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 11px;
            color: var(--muted);
            margin-top: 2px;
        }

        .status-pill {
            display: inline-block;
            margin-top: 5px;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.5px;
            background: var(--ok-bg);
            color: var(--ok-ink);
            border: 1px solid var(--ok-bd);
        }

        .status-pill.void {
            background: var(--void-bg);
            color: var(--void-ink);
            border-color: var(--void-bd);
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 16px;
        }

        .info-box {
            background: var(--soft);
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 10px 12px;
        }

        .info-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--muted);
            margin-bottom: 5px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            font-size: 11.5px;
            padding: 2px 0;
        }

        .info-row span:first-child { color: var(--muted); }
        .info-row strong { text-align: right; }

        .amount-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .amount-table th {
            background: var(--soft);
            border: 1px solid var(--line);
            padding: 7px 10px;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--muted);
            text-align: left;
        }

        .amount-table th.num,
        .amount-table td.num {
            text-align: right;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }

        .amount-table td {
            border: 1px solid var(--line);
            padding: 8px 10px;
            font-size: 12px;
        }

        .summary-wrap {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            flex-wrap: wrap;
        }

        .payment-meta {
            flex: 1 1 260px;
            font-size: 11px;
            color: var(--muted);
        }

        .summary-box {
            width: 260px;
            margin-left: auto;
            border: 1px solid var(--line);
            border-radius: 6px;
            overflow: hidden;
        }

        .summary-line {
            display: flex;
            justify-content: space-between;
            padding: 6px 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 11.5px;
        }

        .summary-line:last-child { border-bottom: none; }
        .summary-line.total {
            background: var(--soft);
            font-weight: 800;
            font-size: 13px;
            color: var(--ink);
        }

        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }

        .footer {
            margin-top: 22px;
            padding-top: 12px;
            border-top: 1px dashed var(--line);
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 12px;
            font-size: 10.5px;
            color: var(--muted);
        }

        .sig-box {
            text-align: center;
            min-width: 150px;
        }

        .sig-line {
            border-top: 1px solid var(--ink);
            padding-top: 4px;
            margin-top: 24px;
            font-weight: 600;
            color: var(--ink);
        }

        /* Thermal POS (80mm / 58mm) Mode */
        body.mode-thermal .receipt-sheet {
            max-width: 310px;
            padding: 12px 10px;
            border-radius: 4px;
            font-family: "Courier New", Courier, monospace;
            font-size: 11.5px;
            line-height: 1.3;
        }

        body.mode-thermal .header {
            flex-direction: column;
            align-items: center;
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 8px;
            margin-bottom: 8px;
            gap: 6px;
        }

        body.mode-thermal .brand-row {
            flex-direction: column;
            gap: 4px;
        }

        body.mode-thermal .doc-meta {
            text-align: center;
            width: 100%;
        }

        body.mode-thermal .info-grid {
            grid-template-columns: 1fr;
            gap: 6px;
            margin-bottom: 8px;
        }

        body.mode-thermal .info-box {
            background: transparent;
            border: none;
            border-bottom: 1px dashed #000;
            border-radius: 0;
            padding: 4px 0 6px;
        }

        body.mode-thermal .amount-table th,
        body.mode-thermal .amount-table td {
            border: none;
            border-bottom: 1px dashed #94a3b8;
            padding: 4px 2px;
            font-size: 11px;
        }

        body.mode-thermal .summary-box {
            width: 100%;
            border: none;
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            border-radius: 0;
        }

        body.mode-thermal .summary-line {
            padding: 3px 0;
            border-bottom: none;
        }

        body.mode-thermal .footer {
            flex-direction: column;
            align-items: center;
            text-align: center;
            margin-top: 10px;
            padding-top: 8px;
        }

        body.mode-thermal .sig-box { display: none; }

        @media (max-width: 600px) {
            .header, .info-grid { grid-template-columns: 1fr; flex-direction: column; }
            .doc-meta { text-align: left; }
            .receipt-sheet { padding: 16px; }
        }

        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .no-print { display: none !important; }
            .receipt-sheet {
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                max-width: 100% !important;
            }
            body.mode-thermal .receipt-sheet {
                max-width: 78mm !important;
                margin: 0 auto !important;
                padding: 2mm !important;
            }
        }
    </style>
</head>
<body class="mode-{{ $initialMode }}">
    <!-- Print & Mode Control Bar -->
    <div class="toolbar no-print">
        <div class="toolbar-group">
            <button type="button" onclick="window.history.length > 1 ? window.history.back() : window.close()" class="btn">
                &larr; {{ __('Back') }}
            </button>
            <button type="button" id="btnModeStandard" onclick="setReceiptMode('standard')" class="btn {{ $initialMode === 'standard' ? 'btn-active' : '' }}">
                {{ __('A4 / Standard') }}
            </button>
            <button type="button" id="btnModeThermal" onclick="setReceiptMode('thermal')" class="btn {{ $initialMode === 'thermal' ? 'btn-active' : '' }}">
                {{ __('POS Thermal (80mm)') }}
            </button>
        </div>
        <div class="toolbar-group">
            <button type="button" onclick="window.print()" class="btn btn-primary">
                {{ __('Print Money Receipt') }}
            </button>
        </div>
    </div>

    <!-- Unified Money Receipt Sheet -->
    <main class="receipt-sheet">
        @if($isVoid)
            <div class="void-stamp">{{ __('VOID') }}</div>
        @endif

        <header class="header">
            <div>
                <div class="brand-row">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $companyName }}" class="brand-logo">
                    @else
                        <div class="brand-monogram">{{ strtoupper(substr($companyName, 0, 2)) }}</div>
                    @endif
                    <div>
                        <h1 class="company-name">{{ $companyName }}</h1>
                        <div class="company-meta">
                            @if($reseller)
                                <strong>{{ __('Partner:') }}</strong> {{ $reseller->name }}@if($reseller->code) ({{ $reseller->code }})@endif
                            @else
                                {{ __('Broadband Internet & Network Services') }}
                            @endif
                        </div>
                    </div>
                </div>
                <div class="company-meta">
                    @if($companyAddress)<span>{{ $companyAddress }}</span><br>@endif
                    @if($companyPhone)<span>{{ __('Phone:') }} {{ $companyPhone }}</span>@endif
                    @if($companyPhone && $companyEmail) &bull; @endif
                    @if($companyEmail)<span>{{ $companyEmail }}</span>@endif
                </div>
            </div>

            <div class="doc-meta">
                <span class="doc-title">{{ __('Money Receipt') }}</span>
                <p class="doc-no">#{{ $docNo }}</p>
                @if($linkedInvoiceNo && $linkedInvoiceNo !== $docNo)
                    <div class="doc-sub">{{ __('Invoice:') }} #{{ $linkedInvoiceNo }}</div>
                @endif
                <div class="doc-sub">{{ $docDate ? \Carbon\Carbon::parse($docDate)->translatedFormat('d M Y, h:i A') : '—' }}</div>
                <span class="status-pill {{ $isVoid ? 'void' : '' }}">{{ $statusLabel }}</span>
            </div>
        </header>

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
    </main>

    <script>
        function setReceiptMode(mode) {
            var isThermal = mode === 'thermal';
            document.body.classList.toggle('mode-thermal', isThermal);
            document.body.classList.toggle('mode-standard', !isThermal);

            var btnStd = document.getElementById('btnModeStandard');
            var btnThm = document.getElementById('btnModeThermal');
            if (btnStd) btnStd.classList.toggle('btn-active', !isThermal);
            if (btnThm) btnThm.classList.toggle('btn-active', isThermal);
        }
    </script>
</body>
</html>
