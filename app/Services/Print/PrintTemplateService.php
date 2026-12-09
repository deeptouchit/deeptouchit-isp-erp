<?php

namespace App\Services\Print;

use App\Models\PrintTemplate;
use App\Models\Tenant;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PrintTemplateService
{
    /**
     * Resolve the active default PrintTemplate for a document type.
     */
    public function resolveDefault(string $documentType): ?PrintTemplate
    {
        try {
            if (! Schema::hasTable('print_templates')) {
                return null;
            }

            return PrintTemplate::query()
                ->active()
                ->forDocumentType($documentType)
                ->where('is_default', true)
                ->orderByDesc('id')
                ->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Placeholder tokens exposed in the Owner Template Studio.
     */
    public function availableTokens(): array
    {
        return [
            '{{company_name}}' => 'ISP / Company Name',
            '{{company_logo}}' => 'Company Logo HTML',
            '{{company_address}}' => 'Company Address',
            '{{company_phone}}' => 'Company Phone',
            '{{company_email}}' => 'Company Email',
            '{{doc_title}}' => 'Document Title',
            '{{doc_no}}' => 'Invoice / Receipt No',
            '{{doc_sub}}' => 'Reference / Month',
            '{{doc_date}}' => 'Document Date & Time',
            '{{status_badge}}' => 'Status Pill HTML',
            '{{customer_name}}' => 'Customer Name',
            '{{customer_id}}' => 'Customer ID',
            '{{username}}' => 'PPPoE Username',
            '{{phone}}' => 'Customer Phone',
            '{{address}}' => 'Customer Address',
            '{{zone}}' => 'Area / Zone',
            '{{package_name}}' => 'Package Name',
            '{{billing_month}}' => 'Billing Month',
            '{{method}}' => 'Payment Method',
            '{{trx_id}}' => 'Transaction ID',
            '{{collected_by}}' => 'Collected By',
            '{{subtotal}}' => 'Subtotal Amount',
            '{{vat_tax}}' => 'VAT / Tax Amount',
            '{{discount}}' => 'Discount Amount',
            '{{total_payable}}' => 'Total Payable',
            '{{paid_amount}}' => 'Paid Amount',
            '{{due_amount}}' => 'Due / Balance Amount',
            '{{verify_code}}' => 'Verification Code',
            '{{items_table}}' => 'Line Items Table HTML',
            '{{notes}}' => 'Notes / Remarks',
            '{{footer_note}}' => 'Footer Note',
        ];
    }

    /**
     * Realistic sample token values for Owner Studio Live Preview.
     */
    public function sampleTokens(string $documentType, ?Tenant $tenant = null): array
    {
        $companyName = $tenant?->company_name ?? $tenant?->name ?? 'SomitySoft Broadband Ltd.';
        $companyAddress = $tenant?->address ?? 'House 42, Road 11, Banani, Dhaka-1213';
        $companyPhone = $tenant?->phone ?? '01819-001133';
        $companyEmail = $tenant?->email ?? 'billing@somitysoft.com';
        $currency = $tenant?->currency_symbol ?? 'BDT ';
        $docTitle = PrintTemplate::DOCUMENT_TYPES[$documentType] ?? 'Official Document';

        $logoUrl = null;
        $rawLogo = $tenant?->logo ?? $tenant?->favicon ?? null;
        if (! empty($rawLogo)) {
            $logoUrl = (str_starts_with($rawLogo, 'http://') || str_starts_with($rawLogo, 'https://') || str_starts_with($rawLogo, '/'))
                ? $rawLogo
                : asset('storage/' . ltrim($rawLogo, '/'));
        }

        $logoHtml = $logoUrl
            ? '<img src="' . e($logoUrl) . '" alt="' . e($companyName) . '" style="max-width:76px;max-height:34px;width:auto;height:auto;object-fit:contain;flex-shrink:0;">'
            : '<div style="width:34px;height:34px;border-radius:6px;background:#0891b2;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;flex-shrink:0;">' . e(mb_strtoupper(mb_substr($companyName, 0, 2, 'UTF-8'), 'UTF-8')) . '</div>';

        $docNo = match ($documentType) {
            'money_receipt' => 'REC-202612-1521',
            'wholesale_invoice' => 'RINV-202612-001',
            'cash_handover' => 'CHV-202612-014',
            'commission_payout' => 'COM-202612-008',
            'upstream_voucher' => 'UPV-202612-010',
            'ledger_statement' => 'LEDGER-202612',
            default => 'INV-202612-1431',
        };

        $itemsTable = '<table class="pt-table"><thead><tr><th class="ctr" style="width:40px;">#</th><th>Description</th><th class="ctr">Period</th><th class="num">Amount</th></tr></thead><tbody><tr><td class="ctr mono">1</td><td><strong>15Mbps Home Fiber</strong><div class="muted">Monthly broadband service</div></td><td class="ctr">' . e(now()->format('F Y')) . '</td><td class="num mono">' . e($currency) . '525.00</td></tr></tbody></table>';

        return [
            'company_name' => $companyName,
            'company_logo' => $logoHtml,
            'company_address' => $companyAddress,
            'company_phone' => $companyPhone,
            'company_email' => $companyEmail,
            'doc_title' => strtoupper($docTitle),
            'doc_no' => $docNo,
            'doc_sub' => $documentType === 'ledger_statement' ? ('Period: ' . now()->format('F Y')) : ('Month: ' . now()->format('F Y')),
            'doc_date' => now()->format('d M Y, h:i A'),
            'status_badge' => '<span class="pt-status">' . ($documentType === 'ledger_statement' ? 'OFFICIAL' : 'PAID') . '</span>',
            'customer_name' => 'Salina Akter',
            'customer_id' => '26000943',
            'username' => 'salina943',
            'phone' => '01357-023017',
            'address' => 'Banani, Dhaka',
            'zone' => 'Zone A - Central',
            'package_name' => '15Mbps Home Fiber',
            'billing_month' => now()->format('F Y'),
            'method' => 'bKash (MFS)',
            'trx_id' => 'P261213286',
            'collected_by' => 'Saiful Bari',
            'subtotal' => $currency . '525.00',
            'vat_tax' => $currency . '0.00',
            'discount' => $currency . '0.00',
            'total_payable' => $currency . '525.00',
            'paid_amount' => $currency . '525.00',
            'due_amount' => $currency . '0.00',
            'verify_code' => 'E71C875E50',
            'items_table' => $itemsTable,
            'notes' => 'Online Payment: bKash | TrxID: P261213286',
            'footer_note' => 'Thank you for choosing our service!',
        ];
    }

    /**
     * Render a custom HTML template if one is active & default for the document type.
     */
    public function renderIfCustomHtml(string $documentType, array $tokens): ?string
    {
        $template = $this->resolveDefault($documentType);
        if (! $template || $template->design_mode !== 'custom_html' || trim((string) $template->custom_html) === '') {
            return null;
        }

        return $this->renderTemplate($template, $tokens, true);
    }

    /**
     * Render a PrintTemplate into complete printable HTML.
     */
    public function renderTemplate(PrintTemplate $template, array $tokens, bool $includeToolbar = true): string
    {
        $theme = $template->resolvedThemeConfig();
        $accent = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) ($theme['accent_color'] ?? '')) ? $theme['accent_color'] : '#0891b2';
        $fontSize = is_numeric($theme['font_size'] ?? null) ? max(10, min(16, (float) $theme['font_size'])) : 12.5;
        $paperSize = (string) ($theme['paper_size'] ?? 'a4');
        $isThermal = in_array($paperSize, ['thermal_80', 'thermal_58'], true);
        $sheetWidth = match ($paperSize) {
            'thermal_58' => '220px',
            'thermal_80' => '310px',
            'letter' => '790px',
            default => '760px',
        };

        $rawHtmlTokens = ['company_logo', 'status_badge', 'items_table'];

        $bodyHtml = $template->design_mode === 'custom_html' && trim((string) $template->custom_html) !== ''
            ? $this->sanitizeHtml((string) $template->custom_html)
            : $this->buildVisualHtml($theme);

        foreach ($tokens as $key => $value) {
            $placeholder = '{{' . $key . '}}';
            $replacement = in_array($key, $rawHtmlTokens, true)
                ? (string) $value
                : e((string) $value);
            $bodyHtml = str_replace($placeholder, $replacement, $bodyHtml);
        }

        // Remove any unreplaced {{token}} placeholders cleanly
        $bodyHtml = preg_replace('/\{\{[a-zA-Z0-9_]+\}\}/', '—', $bodyHtml) ?? $bodyHtml;

        $customCss = $template->design_mode === 'custom_html'
            ? $this->sanitizeCss((string) ($template->custom_css ?? ''))
            : '';

        $toolbar = $includeToolbar
            ? '<div class="pt-toolbar no-print"><button type="button" class="pt-btn" onclick="window.history.length>1?window.history.back():window.close()">&larr; Back</button><button type="button" class="pt-btn pt-btn-primary" onclick="window.print()">Print Document</button></div>'
            : '';

        return '<!DOCTYPE html><html lang="' . e(str_replace('_', '-', app()->getLocale())) . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>' . e($tokens['doc_title'] ?? $template->name) . ' #' . e($tokens['doc_no'] ?? '') . '</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Baloo+Da+2:wght@400..800&display=swap" rel="stylesheet"><style>'
            . ':root{--pt-brand:' . $accent . ';--pt-ink:#0f172a;--pt-muted:#475569;--pt-line:#cbd5e1;--pt-soft:#f8fafc;}'
            . '*{box-sizing:border-box;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important;}'
            . 'body{margin:0;padding:16px 12px 32px;background:#f1f5f9;color:var(--pt-ink);font-family:"Baloo Da 2","Hind Siliguri","Source Sans 3",system-ui,-apple-system,sans-serif;font-size:' . $fontSize . 'px;line-height:1.4;}'
            . '.pt-toolbar{max-width:' . $sheetWidth . ';margin:0 auto 12px;background:#fff;border:1px solid var(--pt-line);border-radius:8px;padding:8px 12px;display:flex;justify-content:space-between;align-items:center;}'
            . '.pt-btn{display:inline-flex;align-items:center;gap:6px;height:32px;padding:0 12px;border-radius:6px;border:1px solid var(--pt-line);background:#fff;color:var(--pt-ink);font-size:12px;font-weight:700;cursor:pointer;}'
            . '.pt-btn-primary{background:var(--pt-brand);border-color:var(--pt-brand);color:#fff;}'
            . '.pt-sheet{max-width:' . $sheetWidth . ';margin:0 auto;background:#fff;border:1px solid var(--pt-line);border-radius:8px;padding:18px 20px;box-shadow:0 6px 20px rgba(15,23,42,.06);position:relative;overflow:hidden;}'
            . '.pt-preset-minimal .pt-box{background:transparent;border:none;border-bottom:1px solid #e2e8f0;border-radius:0;padding:4px 0;}'
            . '.pt-preset-boxed .pt-sheet,.pt-preset-boxed{border-top:4px solid var(--pt-brand);}'
            . '.pt-preset-boxed .pt-header{background:var(--pt-soft);padding:10px 12px;border-radius:6px;border:1px solid var(--pt-line);}'
            . '.pt-preset-compact .pt-box{padding:5px 8px;}.pt-preset-compact .pt-row{padding:1px 0;font-size:11px;}.pt-preset-compact .pt-table th,.pt-preset-compact .pt-table td{padding:4px 6px;}'
            . '.pt-header{display:flex;justify-content:space-between;align-items:center;gap:10px;border-bottom:1.5px solid var(--pt-ink);padding-bottom:9px;margin-bottom:11px;}'
            . '.pt-header.centered{flex-direction:column;text-align:center;}'
            . '.pt-brand-row{display:flex;align-items:center;gap:9px;flex:1;min-width:0;}'
            . '.pt-header.centered .pt-brand-row{flex-direction:column;}'
            . '.pt-company{margin:0;font-size:13.5px;font-weight:800;text-transform:uppercase;line-height:1.2;}'
            . '.pt-meta{font-size:10px;color:var(--pt-muted);margin-top:1.5px;line-height:1.3;}'
            . '.pt-doc-meta{text-align:right;flex-shrink:0;}'
            . '.pt-header.centered .pt-doc-meta{text-align:center;}'
            . '.pt-doc-title{display:inline-block;font-size:10px;font-weight:800;letter-spacing:.6px;padding:2px 7px;border-radius:4px;background:var(--pt-soft);border:1px solid var(--pt-line);text-transform:uppercase;}'
            . '.pt-status{display:inline-block;padding:2px 7px;border-radius:999px;font-size:9.5px;font-weight:800;background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;}'
            . '.pt-doc-no{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:13.5px;font-weight:800;margin:3px 0 0;}'
            . '.pt-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:12px;}'
            . '.pt-box{border:1px solid var(--pt-line);border-radius:6px;padding:8px 10px;background:var(--pt-soft);}'
            . '.pt-box-title{font-size:10px;font-weight:800;text-transform:uppercase;color:var(--pt-muted);margin-bottom:5px;letter-spacing:.5px;}'
            . '.pt-row{display:flex;justify-content:space-between;gap:8px;font-size:11.5px;padding:2px 0;}'
            . '.pt-table{width:100%;border-collapse:collapse;margin-bottom:12px;}'
            . '.pt-table th{background:var(--pt-soft);border:1px solid var(--pt-line);padding:6px 8px;font-size:10px;font-weight:800;text-transform:uppercase;color:var(--pt-muted);text-align:left;}'
            . '.pt-table td{border:1px solid var(--pt-line);padding:6px 8px;font-size:12px;vertical-align:top;}'
            . '.pt-table .ctr,.ctr{text-align:center;}.pt-table .num,.num{text-align:right;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;}.mono{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;}.muted{color:var(--pt-muted);font-size:11px;}'
            . '.pt-summary{display:flex;justify-content:space-between;gap:14px;align-items:flex-end;margin-bottom:14px;}'
            . '.pt-summary-box{width:240px;border:1px solid var(--pt-line);border-radius:6px;overflow:hidden;margin-left:auto;}'
            . '.pt-summary-line{display:flex;justify-content:space-between;padding:5px 9px;border-bottom:1px solid #e2e8f0;font-size:11.5px;}'
            . '.pt-summary-line:last-child{border-bottom:none;}'
            . '.pt-summary-line.total{background:var(--pt-soft);font-weight:800;font-size:13px;color:var(--pt-brand);}'
            . '.pt-footer{border-top:1px dashed var(--pt-line);padding-top:10px;display:flex;justify-content:space-between;align-items:flex-end;font-size:11px;color:var(--pt-muted);}'
            . '.pt-sig{border-top:1px solid var(--pt-ink);padding-top:3px;min-width:130px;text-align:center;font-size:10.5px;font-weight:700;color:var(--pt-ink);}'
            . '@media print{body{background:#fff;padding:0;}.no-print{display:none!important;}.pt-sheet{max-width:100%;border:none;border-radius:0;box-shadow:none;padding:0;}}'
            . ($isThermal ? '.pt-canvas-grid{grid-template-columns:1fr;gap:4px;}.pt-cell{grid-column:1 / -1!important;}.pt-sheet{padding:10px 8px;font-size:' . ($paperSize === 'thermal_58' ? '10px' : '11px') . ';}.pt-header{flex-direction:column;text-align:center;gap:6px;padding-bottom:8px;margin-bottom:8px;border-bottom:1px dashed #0f172a;}.pt-brand-row{flex-direction:column;gap:4px;}.pt-doc-meta{text-align:center;}.pt-grid{grid-template-columns:1fr;gap:6px;margin-bottom:8px;}.pt-box{padding:6px 8px;}.pt-summary{flex-direction:column;align-items:stretch;gap:8px;}.pt-summary-box{width:100%;margin-left:0;}.pt-footer{flex-direction:column;align-items:center;text-align:center;gap:6px;}.pt-sig{display:none;}.pt-table th,.pt-table td{padding:4px 5px;font-size:10.5px;}' : '')
            . $customCss
            . '</style></head><body>'
            . $toolbar
            . '<main class="pt-sheet">' . $bodyHtml . '</main>'
            . '</body></html>';
    }

    /**
     * Pro theme presets for production-grade Visual Designer.
     */
    public function presetCatalog(): array
    {
        return [
            'corporate' => ['label' => 'Corporate Split', 'desc' => 'Balanced header, 2-col info cards & lined table'],
            'minimal' => ['label' => 'Modern Minimal', 'desc' => 'Airy borderless layout with clean typography'],
            'boxed' => ['label' => 'Formal Bordered', 'desc' => 'Framed corporate sheet with tinted header'],
            'compact' => ['label' => 'Compact Receipt', 'desc' => 'High-density layout for counter & POS'],
        ];
    }

    /**
     * Catalog of sections for clean ordering.
     */
    public function defaultSectionOrder(): array
    {
        return ['parties', 'items', 'summary', 'footer'];
    }

    /**
     * Keep blockCatalog for backward-compatible controller references.
     */
    public function blockCatalog(): array
    {
        return [];
    }

    public function defaultBlocks(): array
    {
        return [];
    }

    /**
     * Build Visual Designer HTML from Pro Preset + structured toggles.
     */
    private function buildVisualHtml(array $theme): string
    {
        $preset = in_array($theme['preset'] ?? 'corporate', ['corporate', 'minimal', 'boxed', 'compact'], true)
            ? $theme['preset']
            : 'corporate';

        $headerCentered = ($theme['header_style'] ?? 'compact_split') === 'centered';
        $showLogo = $theme['show_logo'] ?? true;
        $showAddress = $theme['show_address'] ?? true;
        $showPhone = $theme['show_phone'] ?? true;
        $showZone = $theme['show_zone'] ?? true;
        $showTrxId = $theme['show_trx_id'] ?? true;
        $showCollector = $theme['show_collector'] ?? true;
        $showVerify = $theme['show_verify_code'] ?? true;
        $showSig = $theme['show_signature'] ?? true;
        $footerText = trim((string) ($theme['footer_note'] ?? '')) !== ''
            ? e((string) $theme['footer_note'])
            : '{{footer_note}}';

        $logoBlock = $showLogo ? '{{company_logo}}' : '';
        $contactParts = [];
        if ($showPhone) {
            $contactParts[] = 'Phone: {{company_phone}}';
        }
        if ($showAddress) {
            $contactParts[] = '{{company_email}}';
        }
        $addressLine = '';
        if ($showAddress) {
            $addressLine .= '<div class="pt-meta">{{company_address}}</div>';
        }
        if (count($contactParts) > 0) {
            $addressLine .= '<div class="pt-meta">' . implode(' &bull; ', $contactParts) . '</div>';
        }

        $headerHtml = '
        <header class="pt-header' . ($headerCentered ? ' centered' : '') . '">
            <div class="pt-brand-row">
                ' . $logoBlock . '
                <div>
                    <h1 class="pt-company">{{company_name}}</h1>
                    ' . $addressLine . '
                </div>
            </div>
            <div class="pt-doc-meta">
                <div><span class="pt-doc-title">{{doc_title}}</span> {{status_badge}}</div>
                <p class="pt-doc-no">#{{doc_no}}</p>
                <div class="pt-meta mono">{{doc_sub}}</div>
                <div class="pt-meta mono">{{doc_date}}</div>
            </div>
        </header>';

        $partiesHtml = '
        <section class="pt-grid">
            <div class="pt-box">
                <div class="pt-box-title">Subscriber / Party</div>
                <div class="pt-row"><span>Name</span><strong>{{customer_name}}</strong></div>
                <div class="pt-row"><span>Customer ID</span><strong class="mono">{{customer_id}}</strong></div>
                <div class="pt-row"><span>Username</span><strong class="mono">{{username}}</strong></div>
                ' . ($showPhone ? '<div class="pt-row"><span>Phone</span><strong class="mono">{{phone}}</strong></div>' : '') . '
                ' . ($showZone ? '<div class="pt-row"><span>Area / Zone</span><strong>{{zone}}</strong></div>' : '') . '
            </div>
            <div class="pt-box">
                <div class="pt-box-title">Billing & Payment</div>
                <div class="pt-row"><span>Package</span><strong>{{package_name}}</strong></div>
                <div class="pt-row"><span>Billing Month</span><strong>{{billing_month}}</strong></div>
                <div class="pt-row"><span>Method</span><strong>{{method}}</strong></div>
                ' . ($showTrxId ? '<div class="pt-row"><span>TrxID</span><strong class="mono">{{trx_id}}</strong></div>' : '') . '
                ' . ($showCollector ? '<div class="pt-row"><span>Collected By</span><strong>{{collected_by}}</strong></div>' : '') . '
            </div>
        </section>';

        $itemsHtml = '{{items_table}}';

        $verifyLine = $showVerify ? '<div class="mono muted" style="margin-top:4px;">Verify Code: {{verify_code}}</div>' : '';
        $summaryHtml = '
        <section class="pt-summary">
            <div>
                <div class="muted">{{notes}}</div>
                ' . $verifyLine . '
            </div>
            <div class="pt-summary-box">
                <div class="pt-summary-line"><span>Subtotal</span><span class="mono">{{subtotal}}</span></div>
                <div class="pt-summary-line"><span>Discount</span><span class="mono">{{discount}}</span></div>
                <div class="pt-summary-line total"><span>Total Payable</span><span class="mono">{{total_payable}}</span></div>
                <div class="pt-summary-line"><span>Paid Amount</span><strong class="mono" style="color:#047857;">{{paid_amount}}</strong></div>
                <div class="pt-summary-line"><span>Due Amount</span><strong class="mono" style="color:#b91c1c;">{{due_amount}}</strong></div>
            </div>
        </section>';

        $sigHtml = $showSig ? '<div class="pt-sig">Authorized Signature</div>' : '';
        $footerHtml = '
        <footer class="pt-footer">
            <div><strong>' . $footerText . '</strong></div>
            ' . $sigHtml . '
        </footer>';

        $sections = [
            'parties' => $partiesHtml,
            'items' => $itemsHtml,
            'summary' => $summaryHtml,
            'footer' => $footerHtml,
        ];

        $order = is_array($theme['section_order'] ?? null) ? $theme['section_order'] : $this->defaultSectionOrder();
        $orderedBody = '';
        $seen = [];
        foreach ($order as $sec) {
            if (isset($sections[$sec]) && ! isset($seen[$sec])) {
                $orderedBody .= $sections[$sec];
                $seen[$sec] = true;
            }
        }
        foreach ($sections as $key => $html) {
            if (! isset($seen[$key])) {
                $orderedBody .= $html;
            }
        }

        return '<div class="pt-preset-' . $preset . '">' . $headerHtml . $orderedBody . '</div>';
    }

    /**
     * Starter custom HTML template for Owner Custom HTML & CSS mode.
     */
    public function defaultCustomHtml(string $documentType = 'customer_invoice'): string
    {
        return $this->buildVisualHtml(PrintTemplate::DEFAULT_THEME_CONFIG);
    }

    /**
     * Seed default starter templates if table is empty.
     */
    public function seedDefaults(?int $userId = null): int
    {
        $starters = [
            [
                'name' => 'Customer Bill Invoice — Corporate Standard',
                'slug' => 'customer-bill-invoice-corporate-standard',
                'document_type' => 'customer_invoice',
                'design_mode' => 'visual',
                'theme_config' => array_merge(PrintTemplate::DEFAULT_THEME_CONFIG, [
                    'accent_color' => '#0891b2',
                    'footer_note' => 'Thank you for choosing our broadband service!',
                ]),
                'is_active' => true,
                'is_default' => false,
                'is_available_to_tenants' => true,
            ],
            [
                'name' => 'Money Receipt — Dual A4 & Thermal',
                'slug' => 'money-receipt-dual-a4-thermal',
                'document_type' => 'money_receipt',
                'design_mode' => 'visual',
                'theme_config' => array_merge(PrintTemplate::DEFAULT_THEME_CONFIG, [
                    'accent_color' => '#059669',
                    'footer_note' => 'Thank you for staying with us!',
                ]),
                'is_active' => true,
                'is_default' => false,
                'is_available_to_tenants' => true,
            ],
            [
                'name' => 'Wholesale Invoice — Partner Standard',
                'slug' => 'wholesale-invoice-partner-standard',
                'document_type' => 'wholesale_invoice',
                'design_mode' => 'visual',
                'theme_config' => array_merge(PrintTemplate::DEFAULT_THEME_CONFIG, [
                    'accent_color' => '#1d4ed8',
                    'footer_note' => 'Official Partner Wholesale Statement.',
                ]),
                'is_active' => true,
                'is_default' => false,
                'is_available_to_tenants' => true,
            ],
            [
                'name' => 'Cash Handover Voucher — Vault Slip',
                'slug' => 'cash-handover-voucher-vault-slip',
                'document_type' => 'cash_handover',
                'design_mode' => 'visual',
                'theme_config' => array_merge(PrintTemplate::DEFAULT_THEME_CONFIG, [
                    'accent_color' => '#d97706',
                    'footer_note' => 'Official Shift Closing & Vault Transfer Slip.',
                ]),
                'is_active' => true,
                'is_default' => false,
                'is_available_to_tenants' => true,
            ],
            [
                'name' => 'Commission Payout Statement — Standard',
                'slug' => 'commission-payout-statement-standard',
                'document_type' => 'commission_payout',
                'design_mode' => 'visual',
                'theme_config' => array_merge(PrintTemplate::DEFAULT_THEME_CONFIG, [
                    'accent_color' => '#7c3aed',
                    'footer_note' => 'Official Staff Commission Settlement.',
                ]),
                'is_active' => true,
                'is_default' => false,
                'is_available_to_tenants' => true,
            ],
            [
                'name' => 'Upstream Payment Voucher — Standard',
                'slug' => 'upstream-payment-voucher-standard',
                'document_type' => 'upstream_voucher',
                'design_mode' => 'visual',
                'theme_config' => array_merge(PrintTemplate::DEFAULT_THEME_CONFIG, [
                    'accent_color' => '#0f766e',
                    'footer_note' => 'Official Upstream Bandwidth Payment Voucher.',
                ]),
                'is_active' => true,
                'is_default' => false,
                'is_available_to_tenants' => true,
            ],
            [
                'name' => 'Financial Ledger Statement — Corporate A4',
                'slug' => 'financial-ledger-statement-corporate-a4',
                'document_type' => 'ledger_statement',
                'design_mode' => 'visual',
                'theme_config' => array_merge(PrintTemplate::DEFAULT_THEME_CONFIG, [
                    'accent_color' => '#0e7490',
                    'footer_note' => 'Official Financial Statement & General Ledger.',
                ]),
                'is_active' => true,
                'is_default' => false,
                'is_available_to_tenants' => true,
            ],
        ];

        $created = 0;
        foreach ($starters as $item) {
            if (! PrintTemplate::where('slug', $item['slug'])->exists()) {
                $item['custom_html'] = $this->defaultCustomHtml($item['document_type']);
                $item['created_by'] = $userId;
                PrintTemplate::create($item);
                $created++;
            }
        }

        return $created;
    }

    private function sanitizeHtml(string $html): string
    {
        $clean = preg_replace('#<(script|iframe|object|embed|form)[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $clean = preg_replace('#<(script|iframe|object|embed)[^>]*/?>#is', '', $clean) ?? $clean;
        $clean = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/javascript\s*:/i', '', $clean) ?? $clean;

        return $clean;
    }

    private function sanitizeCss(string $css): string
    {
        $clean = preg_replace('/@import\b[^;]*;/i', '', $css) ?? $css;
        $clean = preg_replace('/expression\s*\([^)]*\)/i', '', $clean) ?? $clean;
        $clean = str_ireplace('</style', '', $clean);

        return $clean;
    }
}
