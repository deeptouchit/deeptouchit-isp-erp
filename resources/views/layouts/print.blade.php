@php
    $docType = trim($__env->yieldContent('doc_type', ''));
    $activeTemplate = $docType !== '' ? app(\App\Services\Print\PrintTemplateService::class)->resolveDefault($docType) : null;
    $tplTheme = $activeTemplate ? $activeTemplate->resolvedThemeConfig() : [];
    $brandAccent = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) ($tplTheme['accent_color'] ?? '')) ? $tplTheme['accent_color'] : '#0891b2';
    $tplFontSize = is_numeric($tplTheme['font_size'] ?? null) ? max(10, min(16, (float) $tplTheme['font_size'])) : 12.5;
    $tplHeaderStyle = $tplTheme['header_style'] ?? 'compact_split';
    $tplPaperDefault = ($tplTheme['paper_size'] ?? 'a4') === 'thermal_80' ? 'thermal' : 'standard';

    $printWidth = trim($__env->yieldContent('print_width', ($tplTheme['paper_size'] ?? 'a4') === 'letter' ? '790px' : '760px'));
    $initialMode = strtolower(trim($__env->yieldContent('initial_mode', $tplPaperDefault))) === 'thermal' ? 'thermal' : 'standard';
    $hasThermal = trim($__env->yieldContent('has_thermal', '0')) === '1';
    $printBtnLabel = trim($__env->yieldContent('print_button_label', __('Print Document')));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', __('Print Document'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Da+2:wght@400..800&display=optional" rel="stylesheet">
    <style>
        :root {
            --brand: {{ $brandAccent }};
            --brand-dark: {{ $brandAccent }};
            --ink: #0f172a;
            --muted: #475569;
            --line: #cbd5e1;
            --soft: #f8fafc;
            --ok-bg: #ecfdf5;
            --ok-ink: #047857;
            --ok-bd: #a7f3d0;
            --warn-bg: #fffbeb;
            --warn-ink: #b45309;
            --warn-bd: #fde68a;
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
            padding: 18px 12px 36px;
            background: #f1f5f9;
            color: var(--ink);
            font-family: "Baloo Da 2", "Hind Siliguri", "Source Sans 3", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: {{ $tplFontSize }}px;
            line-height: 1.45;
        }

        .toolbar {
            max-width: {{ $printWidth }};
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
            font-family: inherit;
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

        .receipt-sheet {
            position: relative;
            max-width: {{ $printWidth }};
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
            align-items: center;
            gap: 14px;
            border-bottom: 1.5px solid var(--ink);
            padding-bottom: 10px;
            margin-bottom: 12px;
        }

        .brand-block {
            min-width: 0;
            flex: 1;
        }

        .brand-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .brand-logo {
            max-width: 120px;
            max-height: 36px;
            width: auto;
            height: auto;
            border-radius: 5px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .brand-monogram {
            width: 34px;
            height: 34px;
            border-radius: 6px;
            background: var(--brand);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 13px;
            flex-shrink: 0;
        }

        .brand-text {
            min-width: 0;
        }

        .company-name {
            margin: 0;
            font-size: 15px;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -0.2px;
            text-transform: uppercase;
        }

        .company-sub {
            margin-top: 1px;
            color: var(--brand-dark);
            font-size: 10.5px;
            font-weight: 700;
        }

        .company-meta {
            margin-top: 2px;
            color: var(--muted);
            font-size: 10.5px;
            line-height: 1.3;
        }

        .doc-meta {
            text-align: right;
            flex-shrink: 0;
        }

        .doc-badges {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            margin-bottom: 3px;
        }

        .doc-title {
            display: inline-block;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            padding: 2px 7px;
            border-radius: 4px;
            background: var(--soft);
            border: 1px solid var(--line);
        }

        .doc-no {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 13.5px;
            font-weight: 800;
            line-height: 1.2;
            margin: 0;
        }

        .doc-sub {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 10.5px;
            color: var(--muted);
            margin-top: 2px;
        }

        .status-pill {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 9.5px;
            font-weight: 800;
            letter-spacing: 0.4px;
            background: var(--ok-bg);
            color: var(--ok-ink);
            border: 1px solid var(--ok-bd);
        }

        .status-pill.warn {
            background: var(--warn-bg);
            color: var(--warn-ink);
            border-color: var(--warn-bd);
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

        .amount-table th.ctr,
        .amount-table td.ctr {
            text-align: center;
        }

        .amount-table td {
            border: 1px solid var(--line);
            padding: 7px 10px;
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
            width: 280px;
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

        .sig-row {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
        }

        .sig-box {
            text-align: center;
            min-width: 140px;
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
            font-family: "Baloo Da 2", "Hind Siliguri", "Source Sans 3", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 11.5px;
            line-height: 1.35;
        }

        body.mode-thermal .mono {
            font-family: inherit;
            font-variant-numeric: tabular-nums;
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

        @media (max-width: 640px) {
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
                padding: 4mm !important;
            }
            body.mode-thermal .receipt-sheet {
                max-width: 78mm !important;
                margin: 0 auto !important;
                padding: 2mm !important;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="mode-{{ $initialMode }}">
    <div class="toolbar no-print">
        <div class="toolbar-group">
            <button type="button" onclick="window.history.length > 1 ? window.history.back() : window.close()" class="btn">
                &larr; {{ __('Back') }}
            </button>
            @if($hasThermal)
                <button type="button" id="btnModeStandard" onclick="setReceiptMode('standard')" class="btn {{ $initialMode === 'standard' ? 'btn-active' : '' }}">
                    {{ __('A4 / Standard') }}
                </button>
                <button type="button" id="btnModeThermal" onclick="setReceiptMode('thermal')" class="btn {{ $initialMode === 'thermal' ? 'btn-active' : '' }}">
                    {{ __('POS Thermal (80mm)') }}
                </button>
            @endif
        </div>
        <div class="toolbar-group">
            <button type="button" onclick="window.print()" class="btn btn-primary">
                {{ $printBtnLabel }}
            </button>
        </div>
    </div>

    <main class="receipt-sheet">
        @yield('content')
    </main>

    @if($hasThermal)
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
    @endif
    @stack('scripts')
</body>
</html>
