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
            ? '<img src="' . e($logoUrl) . '" alt="' . e($companyName) . '" style="max-width:120px;max-height:36px;object-fit:contain;">'
            : '<div style="width:34px;height:34px;border-radius:6px;background:#0891b2;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;">' . e(mb_strtoupper(mb_substr($companyName, 0, 2, 'UTF-8'), 'UTF-8')) . '</div>';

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
            'doc_sub' => 'Billing Month: ' . now()->format('F Y'),
            'doc_date' => now()->format('d M Y, h:i A'),
            'status_badge' => '<span class="pt-status">PAID</span>',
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
            . '.pt-canvas-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:6px 10px;align-items:center;}'
            . '.pt-field-line{display:flex;align-items:baseline;gap:6px;flex-wrap:wrap;font-size:11.5px;}'
            . '.pt-field-lbl{color:var(--pt-muted);font-weight:600;}'
            . '.pt-header{display:flex;justify-content:space-between;align-items:center;gap:14px;border-bottom:1.5px solid var(--pt-ink);padding-bottom:10px;margin-bottom:12px;}'
            . '.pt-header.centered{flex-direction:column;text-align:center;}'
            . '.pt-brand-row{display:flex;align-items:center;gap:10px;}'
            . '.pt-header.centered .pt-brand-row{flex-direction:column;}'
            . '.pt-company{margin:0;font-size:15px;font-weight:800;text-transform:uppercase;line-height:1.2;}'
            . '.pt-meta{font-size:10.5px;color:var(--pt-muted);margin-top:2px;}'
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
     * Catalog of individual draggable elements/fields available in the Owner Studio.
     */
    public function blockCatalog(): array
    {
        return [
            // Company
            'company_logo' => ['group' => 'Company', 'label' => 'Company Logo', 'icon' => 'fa-image', 'default_width' => '25', 'default_align' => 'left', 'show_label' => false],
            'company_name' => ['group' => 'Company', 'label' => 'Company Name', 'icon' => 'fa-building', 'default_width' => '50', 'default_align' => 'left', 'show_label' => false, 'bold' => true],
            'company_address' => ['group' => 'Company', 'label' => 'Company Address', 'icon' => 'fa-location-dot', 'default_width' => '50', 'default_align' => 'left', 'show_label' => false],
            'company_phone' => ['group' => 'Company', 'label' => 'Company Phone', 'icon' => 'fa-phone', 'default_width' => '50', 'default_align' => 'left', 'show_label' => true],
            'company_email' => ['group' => 'Company', 'label' => 'Company Email', 'icon' => 'fa-envelope', 'default_width' => '50', 'default_align' => 'left', 'show_label' => false],

            // Document
            'doc_title' => ['group' => 'Document', 'label' => 'Document Title', 'icon' => 'fa-heading', 'default_width' => '50', 'default_align' => 'right', 'show_label' => false, 'bold' => true],
            'doc_no' => ['group' => 'Document', 'label' => 'Invoice / Receipt No', 'icon' => 'fa-hashtag', 'default_width' => '50', 'default_align' => 'right', 'show_label' => true, 'bold' => true],
            'status_badge' => ['group' => 'Document', 'label' => 'Status Badge', 'icon' => 'fa-circle-check', 'default_width' => '25', 'default_align' => 'right', 'show_label' => false],
            'doc_date' => ['group' => 'Document', 'label' => 'Document Date', 'icon' => 'fa-calendar', 'default_width' => '50', 'default_align' => 'right', 'show_label' => true],
            'doc_sub' => ['group' => 'Document', 'label' => 'Reference / Month', 'icon' => 'fa-bookmark', 'default_width' => '50', 'default_align' => 'right', 'show_label' => false],

            // Customer
            'customer_name' => ['group' => 'Customer', 'label' => 'Customer Name', 'icon' => 'fa-user', 'default_width' => '50', 'default_align' => 'left', 'show_label' => true, 'bold' => true],
            'customer_id' => ['group' => 'Customer', 'label' => 'Customer ID', 'icon' => 'fa-id-card', 'default_width' => '50', 'default_align' => 'left', 'show_label' => true],
            'username' => ['group' => 'Customer', 'label' => 'PPPoE Username', 'icon' => 'fa-at', 'default_width' => '50', 'default_align' => 'left', 'show_label' => true],
            'phone' => ['group' => 'Customer', 'label' => 'Customer Phone', 'icon' => 'fa-mobile-screen', 'default_width' => '50', 'default_align' => 'left', 'show_label' => true],
            'address' => ['group' => 'Customer', 'label' => 'Customer Address', 'icon' => 'fa-map-pin', 'default_width' => '50', 'default_align' => 'left', 'show_label' => true],
            'zone' => ['group' => 'Customer', 'label' => 'Area / Zone', 'icon' => 'fa-map', 'default_width' => '50', 'default_align' => 'left', 'show_label' => true],

            // Billing
            'package_name' => ['group' => 'Billing', 'label' => 'Package Name', 'icon' => 'fa-wifi', 'default_width' => '50', 'default_align' => 'left', 'show_label' => true, 'bold' => true],
            'billing_month' => ['group' => 'Billing', 'label' => 'Billing Month', 'icon' => 'fa-calendar-days', 'default_width' => '50', 'default_align' => 'left', 'show_label' => true],
            'method' => ['group' => 'Billing', 'label' => 'Payment Method', 'icon' => 'fa-credit-card', 'default_width' => '50', 'default_align' => 'left', 'show_label' => true],
            'trx_id' => ['group' => 'Billing', 'label' => 'Transaction ID', 'icon' => 'fa-receipt', 'default_width' => '50', 'default_align' => 'left', 'show_label' => true],
            'collected_by' => ['group' => 'Billing', 'label' => 'Collected By', 'icon' => 'fa-user-tie', 'default_width' => '50', 'default_align' => 'left', 'show_label' => true],

            // Items & Totals
            'items_table' => ['group' => 'Totals', 'label' => 'Items Table', 'icon' => 'fa-table', 'default_width' => '100', 'default_align' => 'left', 'show_label' => false],
            'subtotal' => ['group' => 'Totals', 'label' => 'Subtotal', 'icon' => 'fa-equals', 'default_width' => '50', 'default_align' => 'right', 'show_label' => true],
            'vat_tax' => ['group' => 'Totals', 'label' => 'VAT / Tax', 'icon' => 'fa-percent', 'default_width' => '50', 'default_align' => 'right', 'show_label' => true],
            'discount' => ['group' => 'Totals', 'label' => 'Discount', 'icon' => 'fa-tag', 'default_width' => '50', 'default_align' => 'right', 'show_label' => true],
            'total_payable' => ['group' => 'Totals', 'label' => 'Total Payable', 'icon' => 'fa-money-bill-wave', 'default_width' => '50', 'default_align' => 'right', 'show_label' => true, 'bold' => true, 'boxed' => true],
            'paid_amount' => ['group' => 'Totals', 'label' => 'Paid Amount', 'icon' => 'fa-check-double', 'default_width' => '50', 'default_align' => 'right', 'show_label' => true, 'bold' => true],
            'due_amount' => ['group' => 'Totals', 'label' => 'Due Amount', 'icon' => 'fa-scale-balanced', 'default_width' => '50', 'default_align' => 'right', 'show_label' => true, 'bold' => true],

            // Footer & Extras
            'notes' => ['group' => 'Extras', 'label' => 'Notes / Remarks', 'icon' => 'fa-note-sticky', 'default_width' => '50', 'default_align' => 'left', 'show_label' => true],
            'verify_code' => ['group' => 'Extras', 'label' => 'Verify Code', 'icon' => 'fa-shield-halved', 'default_width' => '50', 'default_align' => 'left', 'show_label' => true],
            'footer_note' => ['group' => 'Extras', 'label' => 'Footer Note', 'icon' => 'fa-comment-dots', 'default_width' => '50', 'default_align' => 'left', 'show_label' => false],
            'signature' => ['group' => 'Extras', 'label' => 'Authorized Signature', 'icon' => 'fa-signature', 'default_width' => '50', 'default_align' => 'right', 'show_label' => false],
            'custom_text' => ['group' => 'Extras', 'label' => 'Custom Text', 'icon' => 'fa-align-left', 'default_width' => '100', 'default_align' => 'center', 'show_label' => false],
            'divider' => ['group' => 'Extras', 'label' => 'Divider Line', 'icon' => 'fa-minus', 'default_width' => '100', 'default_align' => 'left', 'show_label' => false],

            // Legacy grouped block compatibility
            'company_header' => ['group' => 'Company', 'label' => 'Company Header (Grouped)', 'icon' => 'fa-building', 'default_width' => '50', 'default_align' => 'left', 'show_label' => false],
            'doc_meta' => ['group' => 'Document', 'label' => 'Document Meta (Grouped)', 'icon' => 'fa-hashtag', 'default_width' => '50', 'default_align' => 'right', 'show_label' => false],
            'subscriber_info' => ['group' => 'Customer', 'label' => 'Customer Box (Grouped)', 'icon' => 'fa-user', 'default_width' => '50', 'default_align' => 'left', 'show_label' => false],
            'billing_info' => ['group' => 'Billing', 'label' => 'Billing Box (Grouped)', 'icon' => 'fa-credit-card', 'default_width' => '50', 'default_align' => 'left', 'show_label' => false],
            'summary_totals' => ['group' => 'Totals', 'label' => 'Totals Box (Grouped)', 'icon' => 'fa-calculator', 'default_width' => '50', 'default_align' => 'right', 'show_label' => false],
            'footer_signature' => ['group' => 'Extras', 'label' => 'Footer & Sig (Grouped)', 'icon' => 'fa-signature', 'default_width' => '100', 'default_align' => 'left', 'show_label' => false],
        ];
    }

    /**
     * Default per-field ordered layout for Visual Drag & Drop Builder.
     */
    public function defaultBlocks(): array
    {
        return [
            ['id' => 'f_logo', 'type' => 'company_logo', 'label' => 'Logo', 'width' => '25', 'align' => 'left', 'visible' => true, 'show_label' => false, 'bold' => false, 'boxed' => false, 'text' => ''],
            ['id' => 'f_cname', 'type' => 'company_name', 'label' => 'Company', 'width' => '50', 'align' => 'left', 'visible' => true, 'show_label' => false, 'bold' => true, 'boxed' => false, 'text' => ''],
            ['id' => 'f_dtitle', 'type' => 'doc_title', 'label' => 'Document', 'width' => '25', 'align' => 'right', 'visible' => true, 'show_label' => false, 'bold' => true, 'boxed' => false, 'text' => ''],
            ['id' => 'f_caddr', 'type' => 'company_address', 'label' => 'Address', 'width' => '50', 'align' => 'left', 'visible' => true, 'show_label' => false, 'bold' => false, 'boxed' => false, 'text' => ''],
            ['id' => 'f_docno', 'type' => 'doc_no', 'label' => 'No', 'width' => '25', 'align' => 'right', 'visible' => true, 'show_label' => false, 'bold' => true, 'boxed' => false, 'text' => ''],
            ['id' => 'f_status', 'type' => 'status_badge', 'label' => 'Status', 'width' => '25', 'align' => 'right', 'visible' => true, 'show_label' => false, 'bold' => true, 'boxed' => false, 'text' => ''],
            ['id' => 'f_div1', 'type' => 'divider', 'label' => 'Divider', 'width' => '100', 'align' => 'left', 'visible' => true, 'show_label' => false, 'bold' => false, 'boxed' => false, 'text' => ''],
            ['id' => 'f_cust', 'type' => 'customer_name', 'label' => 'Customer', 'width' => '50', 'align' => 'left', 'visible' => true, 'show_label' => true, 'bold' => true, 'boxed' => false, 'text' => ''],
            ['id' => 'f_pkg', 'type' => 'package_name', 'label' => 'Package', 'width' => '50', 'align' => 'left', 'visible' => true, 'show_label' => true, 'bold' => true, 'boxed' => false, 'text' => ''],
            ['id' => 'f_cid', 'type' => 'customer_id', 'label' => 'Customer ID', 'width' => '50', 'align' => 'left', 'visible' => true, 'show_label' => true, 'bold' => false, 'boxed' => false, 'text' => ''],
            ['id' => 'f_month', 'type' => 'billing_month', 'label' => 'Month', 'width' => '50', 'align' => 'left', 'visible' => true, 'show_label' => true, 'bold' => false, 'boxed' => false, 'text' => ''],
            ['id' => 'f_user', 'type' => 'username', 'label' => 'Username', 'width' => '50', 'align' => 'left', 'visible' => true, 'show_label' => true, 'bold' => false, 'boxed' => false, 'text' => ''],
            ['id' => 'f_method', 'type' => 'method', 'label' => 'Method', 'width' => '50', 'align' => 'left', 'visible' => true, 'show_label' => true, 'bold' => false, 'boxed' => false, 'text' => ''],
            ['id' => 'f_phone', 'type' => 'phone', 'label' => 'Phone', 'width' => '50', 'align' => 'left', 'visible' => true, 'show_label' => true, 'bold' => false, 'boxed' => false, 'text' => ''],
            ['id' => 'f_trx', 'type' => 'trx_id', 'label' => 'TrxID', 'width' => '50', 'align' => 'left', 'visible' => true, 'show_label' => true, 'bold' => false, 'boxed' => false, 'text' => ''],
            ['id' => 'f_items', 'type' => 'items_table', 'label' => 'Items Table', 'width' => '100', 'align' => 'left', 'visible' => true, 'show_label' => false, 'bold' => false, 'boxed' => false, 'text' => ''],
            ['id' => 'f_notes', 'type' => 'notes', 'label' => 'Note', 'width' => '50', 'align' => 'left', 'visible' => true, 'show_label' => true, 'bold' => false, 'boxed' => false, 'text' => ''],
            ['id' => 'f_total', 'type' => 'total_payable', 'label' => 'Total Payable', 'width' => '50', 'align' => 'right', 'visible' => true, 'show_label' => true, 'bold' => true, 'boxed' => true, 'text' => ''],
            ['id' => 'f_vcode', 'type' => 'verify_code', 'label' => 'Verify Code', 'width' => '50', 'align' => 'left', 'visible' => true, 'show_label' => true, 'bold' => false, 'boxed' => false, 'text' => ''],
            ['id' => 'f_paid', 'type' => 'paid_amount', 'label' => 'Paid', 'width' => '25', 'align' => 'right', 'visible' => true, 'show_label' => true, 'bold' => true, 'boxed' => false, 'text' => ''],
            ['id' => 'f_due', 'type' => 'due_amount', 'label' => 'Due', 'width' => '25', 'align' => 'right', 'visible' => true, 'show_label' => true, 'bold' => true, 'boxed' => false, 'text' => ''],
            ['id' => 'f_div2', 'type' => 'divider', 'label' => 'Divider', 'width' => '100', 'align' => 'left', 'visible' => true, 'show_label' => false, 'bold' => false, 'boxed' => false, 'text' => ''],
            ['id' => 'f_fnote', 'type' => 'footer_note', 'label' => 'Footer Note', 'width' => '50', 'align' => 'left', 'visible' => true, 'show_label' => false, 'bold' => false, 'boxed' => false, 'text' => ''],
            ['id' => 'f_sig', 'type' => 'signature', 'label' => 'Signature', 'width' => '50', 'align' => 'right', 'visible' => true, 'show_label' => false, 'bold' => true, 'boxed' => false, 'text' => ''],
        ];
    }

    /**
     * Build Visual Designer HTML from theme configuration and per-field blocks.
     */
    private function buildVisualHtml(array $theme): string
    {
        $blocks = is_array($theme['blocks'] ?? null) && count($theme['blocks']) > 0
            ? $theme['blocks']
            : $this->defaultBlocks();

        $logoBlock = ! empty($theme['show_logo']) ? '{{company_logo}}' : '';
        $addressBlock = ! empty($theme['show_address'])
            ? '<div class="pt-meta">{{company_address}} &bull; Phone: {{company_phone}} &bull; {{company_email}}</div>'
            : '<div class="pt-meta">Phone: {{company_phone}}</div>';
        $verifyBlock = ! empty($theme['show_verify_code']) ? '<div class="mono muted">Verify Code: {{verify_code}}</div>' : '';
        $sigBlock = ! empty($theme['show_signature']) ? '<div class="pt-sig">Authorized Signature</div>' : '';
        $footerText = trim((string) ($theme['footer_note'] ?? '')) !== '' ? e((string) $theme['footer_note']) : '{{footer_note}}';

        $rendered = [];
        foreach ($blocks as $block) {
            if (! is_array($block) || empty($block['visible'])) {
                continue;
            }
            $type = (string) ($block['type'] ?? '');
            $widthRaw = (string) ($block['width'] ?? '100');
            $span = match ($widthRaw) {
                '25' => 3,
                '33' => 4,
                '50', 'half' => 6,
                default => 12,
            };
            $align = in_array($block['align'] ?? 'left', ['left', 'center', 'right'], true) ? $block['align'] : 'left';
            $justify = $align === 'right' ? 'flex-end' : ($align === 'center' ? 'center' : 'flex-start');
            $showLabel = ! empty($block['show_label']);
            $isBold = ! empty($block['bold']);
            $isBoxed = ! empty($block['boxed']);
            $customLabel = trim((string) ($block['label'] ?? ''));

            $fieldTokens = [
                'company_name' => '<span style="font-size:15px;font-weight:800;text-transform:uppercase;">{{company_name}}</span>',
                'company_address' => '<span class="muted">{{company_address}}</span>',
                'company_phone' => '<span class="mono muted">{{company_phone}}</span>',
                'company_email' => '<span class="muted">{{company_email}}</span>',
                'doc_title' => '<span class="pt-doc-title">{{doc_title}}</span>',
                'doc_no' => '<span class="mono" style="font-weight:800;font-size:13px;">#{{doc_no}}</span>',
                'doc_date' => '<span class="mono muted">{{doc_date}}</span>',
                'doc_sub' => '<span class="mono muted">{{doc_sub}}</span>',
                'customer_name' => '{{customer_name}}',
                'customer_id' => '<span class="mono">{{customer_id}}</span>',
                'username' => '<span class="mono">{{username}}</span>',
                'phone' => '<span class="mono">{{phone}}</span>',
                'address' => '{{address}}',
                'zone' => '{{zone}}',
                'package_name' => '{{package_name}}',
                'billing_month' => '{{billing_month}}',
                'method' => '{{method}}',
                'trx_id' => '<span class="mono">{{trx_id}}</span>',
                'collected_by' => '{{collected_by}}',
                'subtotal' => '<span class="mono">{{subtotal}}</span>',
                'vat_tax' => '<span class="mono">{{vat_tax}}</span>',
                'discount' => '<span class="mono">{{discount}}</span>',
                'total_payable' => '<span class="mono" style="color:var(--pt-brand);font-size:13px;">{{total_payable}}</span>',
                'paid_amount' => '<span class="mono" style="color:#047857;">{{paid_amount}}</span>',
                'due_amount' => '<span class="mono" style="color:#b91c1c;">{{due_amount}}</span>',
                'notes' => '<span class="muted">{{notes}}</span>',
                'verify_code' => '<span class="mono muted">{{verify_code}}</span>',
            ];

            if (array_key_exists($type, $fieldTokens)) {
                $valHtml = $fieldTokens[$type];
                if ($isBold) {
                    $valHtml = '<strong>' . $valHtml . '</strong>';
                }
                $inner = $showLabel && $customLabel !== ''
                    ? '<div class="pt-field-line" style="justify-content:' . $justify . ';"><span class="pt-field-lbl">' . e($customLabel) . ':</span> <span>' . $valHtml . '</span></div>'
                    : '<div style="text-align:' . $align . ';">' . $valHtml . '</div>';
            } else {
                $inner = match ($type) {
                    'company_logo' => '<div style="display:flex;justify-content:' . $justify . ';">' . ($logoBlock ?: '<span class="muted">—</span>') . '</div>',
                    'status_badge' => '<div style="display:flex;justify-content:' . $justify . ';">{{status_badge}}</div>',
                    'items_table' => '{{items_table}}',
                    'footer_note' => '<div class="muted" style="text-align:' . $align . ';"><strong>' . $footerText . '</strong></div>',
                    'signature' => '<div style="display:flex;justify-content:' . $justify . ';padding-top:12px;">' . ($sigBlock ?: '') . '</div>',
                    'custom_text' => '<div style="text-align:' . $align . ';font-size:11.5px;' . ($isBold ? 'font-weight:700;' : '') . '">' . nl2br(e((string) ($block['text'] ?? 'Custom Notice'))) . '</div>',
                    'divider' => '<hr style="border:none;border-top:1.5px solid var(--pt-line);margin:4px 0;">',
                    // Legacy grouped compatibility
                    'company_header' => '<div class="pt-brand-row" style="justify-content:' . $justify . ';">' . $logoBlock . '<div><h1 class="pt-company">{{company_name}}</h1>' . $addressBlock . '</div></div>',
                    'doc_meta' => '<div class="pt-doc-meta" style="text-align:' . $align . ';"><div><span class="pt-doc-title">{{doc_title}}</span> {{status_badge}}</div><p class="pt-doc-no">#{{doc_no}}</p><div class="pt-meta mono">{{doc_sub}} &bull; {{doc_date}}</div></div>',
                    'subscriber_info' => '<div class="pt-box" style="text-align:' . $align . ';"><div class="pt-box-title">Subscriber / Party</div><div class="pt-row"><span>Name</span><strong>{{customer_name}}</strong></div><div class="pt-row"><span>Customer ID</span><strong class="mono">{{customer_id}}</strong></div><div class="pt-row"><span>Username</span><strong class="mono">{{username}}</strong></div><div class="pt-row"><span>Phone</span><strong class="mono">{{phone}}</strong></div></div>',
                    'billing_info' => '<div class="pt-box" style="text-align:' . $align . ';"><div class="pt-box-title">Billing & Payment</div><div class="pt-row"><span>Package</span><strong>{{package_name}}</strong></div><div class="pt-row"><span>Month</span><strong>{{billing_month}}</strong></div><div class="pt-row"><span>Method</span><strong>{{method}}</strong></div><div class="pt-row"><span>TrxID</span><strong class="mono">{{trx_id}}</strong></div></div>',
                    'notes_verify' => '<div style="text-align:' . $align . ';"><div class="muted">{{notes}}</div>' . $verifyBlock . '</div>',
                    'summary_totals' => '<div class="pt-summary-box" style="' . ($align === 'right' ? 'margin-left:auto;' : ($align === 'center' ? 'margin:0 auto;' : '')) . '"><div class="pt-summary-line"><span>Subtotal</span><span class="mono">{{subtotal}}</span></div><div class="pt-summary-line total"><span>Total Payable</span><span class="mono">{{total_payable}}</span></div><div class="pt-summary-line"><span>Paid</span><strong class="mono">{{paid_amount}}</strong></div><div class="pt-summary-line"><span>Due</span><strong class="mono">{{due_amount}}</strong></div></div>',
                    'footer_signature' => '<footer class="pt-footer" style="text-align:' . $align . ';"><div><strong>' . $footerText . '</strong></div>' . $sigBlock . '</footer>',
                    default => '',
                };
            }

            if ($inner !== '') {
                $boxStyle = $isBoxed ? 'border:1px solid var(--pt-line);border-radius:5px;padding:5px 8px;background:var(--pt-soft);' : '';
                $rendered[] = '<div class="pt-cell pt-span-' . $span . '" style="grid-column:span ' . $span . ';text-align:' . $align . ';' . $boxStyle . '">' . $inner . '</div>';
            }
        }

        return '<div class="pt-canvas-grid">' . implode('', $rendered) . '</div>';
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
